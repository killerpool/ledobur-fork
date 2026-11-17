<?php
include_once "header/head.php";
include_once "header/logo.php";
include_once __DIR__ . "/../model/reviewService.php";
include_once __DIR__ . "/../model/util.php";

use Util as Util;
use model\ReviewService as ReviewService;

$reviewService = new ReviewService();
$product = Util::getFromUrl("product");

$reviewName = isset($_POST["modalReviewName"]) ? $_POST["modalReviewName"] : NULL;
$reviewComment = isset($_POST["modalReviewComment"]) ? $_POST["modalReviewComment"] : NULL;
$reviewProduct = isset($_POST["modalReviewProduct"]) ? $_POST["modalReviewProduct"] : NULL;
$reviewValue = isset($_POST["modalReviewValue"]) ? $_POST["modalReviewValue"] : NULL;

function strictEmpty($var)
{
    $var = trim($var ?? '');
    return isset($var) === true && $var === '';
}

if (!strictEmpty($reviewComment) && !str_contains($reviewComment, 'http')) {
    $to = "faithfulbug@gmail.com";
    $subject = str_ireplace(array("\r", "\n", '%0A', '%0D'), '', "Отзыв с сайта ledobur.com на " . $reviewProduct);
    $messageHeader = "<html><head><title>Отзыв на " . $reviewProduct . "</title></head><body>";
    $messageHeader .= "<p>/// ЭТО ПИСЬМО ОТПРАВЛЕННО С САЙТА LEDOBUR.COM АВТОМАТИЧЕСКИ<br/>/// НЕ ОТВЕЧАТЬ</p>";
    $messageHeader .= "<p>Ледобур: <strong>" . $reviewProduct . "</strong></p>";
    $messages = array($messageHeader);
    if (!strictEmpty($reviewName)) {
        array_push($messages, "Имя: " . $reviewName);
    }
    if (!strictEmpty($reviewValue)) {
        array_push($messages, "Оценка: " . $reviewValue);
    }
    if (!strictEmpty($reviewComment)) {
        array_push($messages, "Комментарий: " . $reviewComment);
    }
    $messageFooter = "</body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: <info@ledobur.com>\r\n";
    $headers .= "Cc: n.museeva@gmail.com\r\n";
    $message = str_replace("\n.", "\n..", implode("<br/>", $messages) . $messageFooter);
    mail($to, $subject, $message, $headers);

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
        <li class="breadcrumb-item active" aria-current="page">Отзывы</li>
    </ol>
</nav>
<div class="container my-5 border-bottom">
    <h2 class="text-center mb-5">Отзывы покупателей</h2>
    <div class="d-flex flex-row justify-content-center flex-wrap">
        <a href="#" class="btn btn-primary btn-order-fill m-2" data-toggle="modal" data-target="#modalReview">Написать отзыв</a>
        <a href="product" class="btn btn-primary m-2">Каталог ледобуров</a>
    </div>
    <div class="d-flex flex-row justify-content-between flex-wrap my-3">
        <?php echo $reviewService->getMenu(4, $product); ?>
    </div>
    <?php
    $reviews = $reviewService->getReviews(4, false, $product);
    foreach ($reviews as $review) {
        $class = "media my-5 py-3";
        $author = $review->author;
        $ratingElement  = $review->getRatingElement();
        $date = $review->getDate();
        if ($review->isSeller()) {
            $class = "media my-0 pl-3 ml-5 border-left";
            $author = "<span class='text-primary'>Ильяс Мусеев</span>";
            $ratingElement = NULL;
            $date = NULL;
        }
    ?>
        <div class="<?php echo $class; ?>" id="review-<?php echo $review->id; ?>">
            <div class="media-body">
                <h5><?php echo $author; ?></h5>
                <div class="text-secondary font-weight-light"><small><?php echo $date; ?></small></div>
                <div class="product__rating d-flex align-items-center mb-1">
                    <?php echo $ratingElement; ?>
                </div>
                <?php echo $review->text; ?>
            </div>
        </div>

    <?php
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
                        <input type="text" class="form-control" name="modalReviewName" id="modalReviewName">
                    </div>
                    <div class="form-group">
                        <label for="modalReviewProduct">Ледобур</label>
                        <select class="form-control" id="modalReviewProduct" name="modalReviewProduct">
                            <option value="standard">Стандартный</option>
                            <option value="sport">Спортивный</option>
                            <option value="arctica">Арктика</option>
                            <option value="telescopic">Телескопический</option>
                            <option value="novasystem">Mora Nova System</option>
                            <option value="heinola">Heinola</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modalReviewValue">Оценка</label>
                        <select class="form-control" id="modalReviewValue" name="modalReviewValue">
                            <option value="5">Отлично</option>
                            <option value="4">Хорошо</option>
                            <option value="3">Удовлетворительно</option>
                            <option value="2">Плохо</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modalReviewComment">Отзыв</label>
                        <textarea class="form-control" name="modalReviewComment" id="modalReviewComment" rows="5"></textarea>
                        <div class="invalid-feedback">
                            Отзыв не должен содержать ссылок
                        </div>
                        <small id="modalReviewComment" class="form-text text-muted">Нажимая кнопку <b>Отправить</b>, я соглашаюсь на публикацию на сайте персональных данных, указанных в поле <b>Имя</b> и <b>Отзыв</b></small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" id="modalReviewCancel">Отменить</button>
                <button type="button" class="btn btn-primary" id="modalReviewSubmit">Отправить</button>
            </div>
        </div>
    </div>
</div>
<?php include_once "contactsComponent.html"; ?>
<?php include_once "footer.html"; ?>