<?php
include_once __DIR__ . "/../model/flash.php";
include_once __DIR__ . "/../model/productService.php";
include_once __DIR__ . "/../model/reviewService.php";
include_once __DIR__ . "/../model/reviewSubmission.php";
include_once __DIR__ . "/../model/structuredData.php";
include_once __DIR__ . "/../model/util.php";

use Util as Util;
use model\Flash as Flash;
use model\ProductService as ProductService;
use model\ReviewService as ReviewService;
use model\ReviewSubmission as ReviewSubmission;
use model\ShopConfig as ShopConfig;
use model\StructuredData as StructuredData;

$productService = new ProductService();
$reviewService = new ReviewService($productService);
$product = Util::queryParam("product");
// Статус ответа задаём до любого вывода: head.php печатается ниже.
if (!Util::strictEmpty($product) && !$productService->hasProduct($product)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}

// Отзыв обрабатываем до вывода: при успехе переходим на страницу с ?reviewed=1 (Post/Redirect/Get), повторная отправка по F5 невозможна.
$reviewError = NULL;
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && isset($_POST["modalReviewComment"])) {
    $reviewError = ReviewSubmission::create($productService)->handle($_POST, $_SERVER["REMOTE_ADDR"] ?? "");
    if (is_null($reviewError)) {
        Flash::set("review", array("sent" => true));
        $query = Util::strictEmpty($product) ? "" : "product=" . rawurlencode($product) . "&";
        header("Location: /review?" . $query . "reviewed=1", true, 303);
        exit;
    }
}
$reviewSent = isset($_GET["reviewed"]) && !is_null(Flash::pull("review"));

include_once "header/head.php";
include_once "header/logo.php";
$reviewPageProduct = Util::strictEmpty($product) ? NULL : $productService->getProduct($product);
$shopConfig = ShopConfig::get();
$breadcrumbItems = array(array("Главная", $shopConfig->url("/")));
if (is_null($reviewPageProduct)) {
    array_push($breadcrumbItems, array("Отзывы", NULL));
} else {
    array_push($breadcrumbItems, array("Отзывы", $shopConfig->url("/review")), array($reviewPageProduct->getSeoName(), NULL));
}
$structuredDataNodes = array(StructuredData::breadcrumb($breadcrumbItems));
// Значения формы при ошибке, чтобы посетителю не пришлось вводить отзыв заново.
$reviewFormName = $reviewError !== NULL && is_string($_POST["modalReviewName"] ?? NULL) ? $_POST["modalReviewName"] : "";
$reviewFormComment = $reviewError !== NULL && is_string($_POST["modalReviewComment"] ?? NULL) ? $_POST["modalReviewComment"] : "";
$reviewFormProduct = $reviewError !== NULL ? (string) ($_POST["modalReviewProduct"] ?? "") : (is_null($reviewPageProduct) ? "" : $reviewPageProduct->name);
$reviewFormValue = $reviewError !== NULL ? (string) ($_POST["modalReviewValue"] ?? "5") : "5";

if (!is_null($reviewError)) {
    echo '<div class="container">
		<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<strong>Отзыв не отправлен.</strong> ' . seoEscape($reviewError) . '
				<button type="button" class="close" data-dismiss="alert" aria-label="Закрыть">
				' . ui_icon("x") . '
			</button>
		</div>
	</div>';
} elseif ($reviewSent) {
    echo '<div class="container">
		<div class="alert alert-success alert-dismissible fade show" role="alert">
				<strong>Спасибо!</strong> Ваш отзыв будет принят и размещён на сайте.
				<button type="button" class="close" data-dismiss="alert" aria-label="Закрыть">
				' . ui_icon("x") . '
			</button>
		</div>
	</div>';
}
?>
<?php
$crumbs = is_null($reviewPageProduct) ? array(array("Отзывы", NULL)) : array(array("Отзывы", "/review"), array($reviewPageProduct->getSeoName(), NULL));
include __DIR__ . "/breadcrumbs.php";
?>
<?php
$reviewList = $reviewService->getReviews(1, false, $product);
$reviewDistribution = array(5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0);
foreach ($reviewList as $reviewEntry) {
    if (isset($reviewDistribution[(int) $reviewEntry->rating])) {
        $reviewDistribution[(int) $reviewEntry->rating]++;
    }
}
$reviewTotal = array_sum($reviewDistribution);
$reviewAverage = $reviewTotal > 0 ? array_sum(array_map(function ($stars, $count) { return $stars * $count; }, array_keys($reviewDistribution), $reviewDistribution)) / $reviewTotal : 0;
?>
<div class="container page-head">
    <h1 class="page-title">Отзывы покупателей<?php echo is_null($reviewPageProduct) ? "" : ": " . seoEscape($reviewPageProduct->getSeoName()); ?></h1>
</div>
<div class="container reviews-layout">
    <aside class="rating-summary">
        <div class="rating-summary__score">
            <strong><?php echo number_format($reviewAverage, 1, ",", ""); ?></strong>
            <div>
                <span class="product__rating"><?php echo str_repeat(model\ReviewService::star("star"), (int) round($reviewAverage)) . str_repeat(model\ReviewService::star("star-outline"), 5 - (int) round($reviewAverage)); ?></span>
                <span class="text-muted"><?php echo Util::declOfNum($reviewTotal, array("%d отзыв", "%d отзыва", "%d отзывов")); ?></span>
            </div>
        </div>
        <ul class="rating-bars">
            <?php foreach ($reviewDistribution as $stars => $count) { ?>
                <li><span><?php echo $stars; ?> <?php echo ui_icon("star", "text-accent"); ?></span><span class="rating-bars__track"><span style="width:<?php echo $reviewTotal > 0 ? round($count / $reviewTotal * 100) : 0; ?>%"></span></span><span class="text-muted"><?php echo $count; ?></span></li>
            <?php } ?>
        </ul>
        <a href="#" class="btn btn-primary btn-block btn-order-fill" data-toggle="modal" data-target="#modalReview"><?php echo ui_icon("pencil"); ?> Написать отзыв</a>
        <a href="/product" class="btn btn-ghost btn-block">Каталог ледобуров</a>
    </aside>
    <div class="reviews-main">
        <div class="chips review-filter" aria-label="Фильтр по товару">
            <?php echo ui_quotes($reviewService->getMenu(1, $product)); ?>
        </div>
        <div class="review-list" data-paginate="10">
            <?php
            $reviewItemClass = "";
            $reviewItemIds = true;
            foreach ($reviewList as $review) {
                include __DIR__ . "/reviewItem.php";
            }
            ?>
        </div>
        <p class="source-note">
            Отзывы покупателей с сайта <noindex><a href="https://museev-i-m.tiu.ru/testimonials" rel="nofollow">Товары и услуги</a></noindex>
        </p>
    </div>
</div>
<!-- Modal -->
<div class="modal fade" id="modalReview" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Написать отзыв</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Закрыть">
                    <?php echo ui_icon("x"); ?>
                </button>
            </div>
            <div class="modal-body">
                <form id="modalReviewForm" method="POST" novalidate>
                    <div class="form-group">
                        <label for="modalReviewName">Имя</label>
                        <input type="text" class="form-control" name="modalReviewName" id="modalReviewName" value="<?php echo seoEscape($reviewFormName); ?>">
                    </div>
                    <div class="form-group">
                        <label for="modalReviewProduct">Ледобур</label>
                        <select class="form-control" id="modalReviewProduct" name="modalReviewProduct">
                            <?php foreach ($productService->products as $reviewOption) { ?>
                                <option value="<?php echo seoEscape($reviewOption->name); ?>"<?php echo $reviewOption->name === $reviewFormProduct ? " selected" : ""; ?>><?php echo seoEscape($reviewOption->getSeoName()); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modalReviewValue">Оценка</label>
                        <select class="form-control" id="modalReviewValue" name="modalReviewValue">
                            <option value="5"<?php echo $reviewFormValue === "5" ? " selected" : ""; ?>>Отлично</option>
                            <option value="4"<?php echo $reviewFormValue === "4" ? " selected" : ""; ?>>Хорошо</option>
                            <option value="3"<?php echo $reviewFormValue === "3" ? " selected" : ""; ?>>Удовлетворительно</option>
                            <option value="2"<?php echo $reviewFormValue === "2" ? " selected" : ""; ?>>Плохо</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modalReviewComment">Отзыв</label>
                        <textarea class="form-control" name="modalReviewComment" id="modalReviewComment" rows="5"><?php echo seoEscape($reviewFormComment); ?></textarea>
                        <div class="invalid-feedback">
                            Отзыв не должен содержать ссылок
                        </div>
                        <small id="modalReviewCommentHelp" class="form-text text-muted">Нажимая кнопку <b>Отправить</b>, я соглашаюсь на публикацию на сайте персональных данных, указанных в поле <b>Имя</b> и <b>Отзыв</b></small>
                    </div>
                    <input type="hidden" name="cf-turnstile-response" id="reviewTurnstileToken" value="">
                </form>
            </div>
            <div class="modal-footer">
                <div class="w-100 mb-2">
                    <div class="cf-turnstile" data-sitekey="<?php echo seoEscape($shopConfig->turnstileSiteKey()); ?>" data-theme="light" data-language="ru" data-callback="onReviewTurnstileSuccess" data-expired-callback="onReviewTurnstileExpired" data-error-callback="onReviewTurnstileExpired"></div>
                    <small id="reviewTurnstileError" class="text-danger" style="display:none;">Подтвердите, что вы не робот, чтобы отправить отзыв.</small>
                </div>
                <button type="button" class="btn btn-ghost" data-dismiss="modal" id="modalReviewCancel">Отменить</button>
                <button type="button" class="btn btn-primary" id="modalReviewSubmit">Отправить</button>
            </div>
        </div>
    </div>
</div>
<script>
    function setReviewToken(token) {
        var field = document.getElementById("reviewTurnstileToken");
        var button = document.getElementById("modalReviewSubmit");
        if (field) {
            field.value = token;
        }
        if (button) {
            button.disabled = !token;
        }
        if (token) {
            document.getElementById("reviewTurnstileError").style.display = "none";
        }
    }
    function onReviewTurnstileSuccess(token) { setReviewToken(token); }
    function onReviewTurnstileExpired() { setReviewToken(""); }
    document.addEventListener("DOMContentLoaded", function () {
        setReviewToken("");
    });
<?php if (!is_null($reviewError)) { ?>
    // После ошибки открываем форму снова с введённым текстом.
    window.addEventListener("load", function () { $("#modalReview").modal("show"); });
<?php } ?>
</script>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php include_once "footer.html"; ?>