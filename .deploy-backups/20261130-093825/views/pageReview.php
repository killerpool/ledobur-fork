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
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
	</div>';
} elseif ($reviewSent) {
    echo '<div class="container">
		<div class="alert alert-success alert-dismissible fade show" role="alert">
				<strong>Спасибо!</strong> Ваш отзыв будет принят и размещён на сайте.
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
	</div>';
}
?>
<nav aria-label="breadcrumb" class="container pl-0">
    <ol class="breadcrumb bg-white">
        <li class="breadcrumb-item"><a href="/">Главная</a></li>
        <?php if (is_null($reviewPageProduct)) { ?>
            <li class="breadcrumb-item active" aria-current="page">Отзывы</li>
        <?php } else { ?>
            <li class="breadcrumb-item"><a href="/review">Отзывы</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo seoEscape($reviewPageProduct->getSeoName()); ?></li>
        <?php } ?>
    </ol>
</nav>
<div class="container my-5 border-bottom">
    <h1 class="h2 text-center mb-5">Отзывы покупателей<?php echo is_null($reviewPageProduct) ? "" : ": " . seoEscape($reviewPageProduct->getSeoName()); ?></h1>
    <div class="d-flex flex-row justify-content-center flex-wrap">
        <a href="#" class="btn btn-primary btn-order-fill m-2" data-toggle="modal" data-target="#modalReview">Написать отзыв</a>
        <a href="/product" class="btn btn-primary m-2">Каталог ледобуров</a>
    </div>
    <div class="d-flex flex-row justify-content-between flex-wrap my-3">
        <?php echo $reviewService->getMenu(1, $product); ?>
    </div>
    <?php
    $reviewItemClass = "my-5 py-3";
    $reviewItemIds = true;
    foreach ($reviewService->getReviews(1, false, $product) as $review) {
        include __DIR__ . "/reviewItem.php";
    }
    ?>
</div>
<div class="container my-5 pb-5 border-bottom text-secondary">
    Отзывы покупателей с сайта <noindex><a href="https://museev-i-m.tiu.ru/testimonials" rel="nofollow">Товары и услуги</a></noindex>
</div>
<button type="button" class="btn btn-primary button-scroll-top">
    <ion-icon name="arrow-up-outline"></ion-icon>
</button>
<!-- Modal -->
<div class="modal fade" id="modalReview" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Написать отзыв</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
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
                <button type="button" class="btn btn-secondary" data-dismiss="modal" id="modalReviewCancel">Отменить</button>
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
<?php include_once "contactsComponent.html"; ?>
<?php include_once "footer.html"; ?>