<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
include_once "header/head.php";
include_once "header/logo.php";
include_once __DIR__ . "/../model/productService.php";
require_once __DIR__ . "/../model/reviewService.php";

use model\ProductService as ProductService;
use model\ReviewService as ReviewService;

$reviewService = new ReviewService();
$productService = new ProductService();
$product = $productService->getProductFromUrl();

$orderName = isset($_POST["modalOrderName"]) ? htmlspecialchars($_POST["modalOrderName"], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') : NULL;
$orderEmail = isset($_POST["modalOrderEmail"]) ? filter_var($_POST["modalOrderEmail"], FILTER_VALIDATE_EMAIL) : NULL;

// Дополнительная защита от email header injection
if ($orderEmail && (strpos($orderEmail, "\n") !== false || strpos($orderEmail, "\r") !== false)) {
	$orderEmail = NULL;
}
$orderComment = isset($_POST["modalOrderComment"]) ? htmlspecialchars(substr($_POST["modalOrderComment"], 0, 1000), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') : NULL;
$orderProduct = isset($_POST["modalOrderProduct"]) ? htmlspecialchars(substr($_POST["modalOrderProduct"], 0, 200), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') : NULL;
$orderPhone = isset($_POST["modalOrderPhone"]) ? htmlspecialchars(substr($_POST["modalOrderPhone"], 0, 20), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') : NULL;
$orderAmount = isset($_POST["modalOrderAmount"]) ? htmlspecialchars($_POST["modalOrderAmount"], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8') : 1;
$turnstileToken = isset($_POST["cf-turnstile-response"]) ? trim($_POST["cf-turnstile-response"]) : "";

function verifyTurnstileToken($token)
{
	if (!isset($token) || trim($token) === '') {
		return false;
	}

	$secretKey = "0x4AAAAAACngWI491AToHqKLlJHZkQPid7Y";
	$payload = http_build_query(array(
		"secret" => $secretKey,
		"response" => $token,
		"remoteip" => $_SERVER["REMOTE_ADDR"] ?? ""
	));

	$responseBody = false;
	if (function_exists("curl_init")) {
		$ch = curl_init("https://challenges.cloudflare.com/turnstile/v0/siteverify");
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		$responseBody = curl_exec($ch);
		curl_close($ch);
	} else {
		$context = stream_context_create(array(
			"http" => array(
				"method" => "POST",
				"header" => "Content-type: application/x-www-form-urlencoded\r\n",
				"content" => $payload,
				"timeout" => 10
			)
		));
		$responseBody = @file_get_contents("https://challenges.cloudflare.com/turnstile/v0/siteverify", false, $context);
	}

	if ($responseBody === false) {
		return false;
	}

	$decoded = json_decode($responseBody, true);
	return is_array($decoded) && isset($decoded["success"]) && $decoded["success"] === true;
}

function strictEmpty($var)
{
	$var = trim($var ?? '');
	return isset($var) === true && $var === '';
}

if (!(strictEmpty($orderName) && strictEmpty($orderEmail) && strictEmpty($orderComment) && strictEmpty($orderProduct))) {
	if (!verifyTurnstileToken($turnstileToken)) {
		echo '<div class="container">
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<strong>Проверка не пройдена.</strong> Подтвердите, что вы не робот, и попробуйте снова.
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
				</button>
			</div>
		</div>';
	} else {
	$to = "imuseev@mail.ru";
	$subject = str_ireplace(array("\r", "\n", '%0A', '%0D'), '', "Заказ с сайта ledobur.com на " . $orderProduct);
	$messageHeader = "<html><head><title>Заказ на " . $orderProduct . "</title></head><body>";
	$messageHeader .= "<p>/// НОВЫЙ ЗАКАЗ С САЙТА LEDOBUR.COM<br/>/// ОТВЕЧАТЬ НА ПОЧТУ ЗАКАЗЧИКА (указано ниже)</p>";
	$messageHeader .= "<p>Заказ: <strong>" . $orderProduct . "</strong></p>";
	$messages = array($messageHeader);
	if (!strictEmpty($orderName)) {
		array_push($messages, "<strong>Имя:</strong> " . $orderName);
	}
	if (!strictEmpty($orderEmail)) {
		array_push($messages, "<strong>Почта заказчика:</strong> " . "<a href='mailto:" . $orderEmail . "'>" . $orderEmail . "</a>");
	}
	array_push($messages, "<strong>Количество:</strong> " . $orderAmount . " шт.");
	if (!strictEmpty($orderPhone)) {
		array_push($messages, "<strong>Телефон:</strong> " . $orderPhone);
	}
	if (!strictEmpty($orderComment)) {
		array_push($messages, "<strong>Комментарий:</strong> " . $orderComment);
	}
	$messageFooter = "</body></html>";
	$headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: <info@ledobur.com>\r\n";
	$headers .= "Cc: faithfulbug@gmail.com,n.museeva@gmail.com\r\n";
	$message = str_replace("\n.", "\n..", implode("<br/>", $messages) . $messageFooter);

	$regexpProtocol = "/https?:\/\/(www\.)?[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b([-a-zA-Z0-9()@:%_\+.~#?&\/=]*)/i";
    $regexpNoProtocol = "/[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b([-a-zA-Z0-9()@:%_\+.~#?&\/=]*)/i";
	if (preg_match($regexpProtocol, $orderName) +
		preg_match($regexpNoProtocol, $orderName) +
		preg_match($regexpProtocol, $orderComment) +
		preg_match($regexpNoProtocol, $orderComment) +
		preg_match($regexpProtocol, $orderPhone) +
		preg_match($regexpNoProtocol, $orderPhone) == 0) {
		mail($to, $subject, $message, $headers);
	}

	echo '<div class="container">
		<div class="alert alert-success alert-dismissible fade show" role="alert">
				<strong>Спасибо за заказ!</strong> Мы свяжемся с Вами по указанному адресу ' . htmlspecialchars($orderEmail, ENT_QUOTES, 'UTF-8') . '
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
	</div>';
	}
}

?>
<div class="container border-bottom p-3" style="color:#fd7e14">Ледобуры изготавливаются под заказ.</div>
<nav aria-label="breadcrumb" class="container pl-0">
	<ol class="breadcrumb bg-white">
		<li class="breadcrumb-item"><a href="/">Главная</a></li>
		<li class="breadcrumb-item active" aria-current="page">Ледобуры</li>
	</ol>
</nav>
<?php
if (is_null($product)) {
	include_once "productOfferView.php";
} else {
?>
	<div class="container my-3 d-flex flex-column" itemprop="itemReviewed" itemscope itemtype="http://schema.org/Offer">
		<?php if (strpos($product->displayName, 'Шнек') !== false || strpos($product->displayName, 'вилы') !== false) { ?>
		    <h2 class="mt-4 mb-2 font-weight-bold" itemprop="name"><?php echo $product->displayName; ?></h2>
		<?php } else { ?>
		    <h2 class="mt-4 mb-2 font-weight-bold" itemprop="name">Ледобур титановый - <?php echo $product->displayName; ?></h2>
		<?php } ?>
		<div class="d-flex mb-3 py-2">
			<a href="/review?product=<?php echo $product->name; ?>" class="product__rating nounderline d-flex flex-row" itemprop="reviews" itemscope itemtype="http://schema.org/AggregateRating">
				<?php
				$ratingInfo = $reviewService->getReviewRating(4, $product->name);
				echo $ratingInfo?->element;
				?>&nbsp;
				<meta itemprop="ratingValue" content="<?php echo number_format((float) ($ratingInfo?->rating ?? 0), 1, '.', ''); ?>" />
				<meta itemprop="bestRating" content="5" />
				<span class="align-self-center text-dark ml-1" itemprop="ratingCount">
					<?php echo $ratingInfo?->count; ?>
				</span>
				<span class="text-dark">&nbsp;<?php echo $ratingInfo?->declination ?></span>
			</a>
		</div>
		<div class="d-flex flex-row flex-wrap">
			<meta itemprop="image" content="<?php echo $product->getImageUrl(); ?>.png">
			</meta>
			<?php $modal = $product->hasLarge() ? 'style="cursor:zoom-in;" data-toggle="modal" data-target=".bd-picture-modal-xl"' : ''; ?>
			<div class="card mr-5 mb-5 d-none d-md-flex text-center" id="productPageThumbs" style="flex:1 1 0px;flex-direction:row">
				<img <?php echo $modal; ?> src="<?php echo $product->getImageUrl(); ?>.png" class="mx-auto my-3 align-self-center card-img-top product__image align-self-center" alt="<?php echo $product->shortDescription; ?> Ильяса Мусеева" title="<?php echo $product->shortDescription; ?> Ильяса Мусеева">
			</div>
			<div class="card mb-5 d-flex d-md-none w-100 text-center" id="productPageThumbs" style="flex-direction: row">
				<img <?php echo $modal; ?> src="<?php echo $product->getImageUrl(); ?>.png" class="mx-auto my-3 align-self-center card-img-top product__image align-self-center" alt="<?php echo $product->shortDescription; ?> Ильяса Мусеева" title="<?php echo $product->shortDescription; ?> Ильяса Мусеева">
			</div>
			<div style="flex:1 1 0px;">
				<h5>Описание:</h5>
				<div class="mb-5 mt-3">
					<ul>
						<?php foreach (explode("\r\n", $product->description) as $item) { ?>
							<li><?php echo $item; ?></li>
						<?php } ?>
					</ul>
				</div>
				<h5>Конфигурация:</h5>
				<div class="dropdown">
					<button class="btn dropdown-toggle rounded-0" style="border-bottom: 1px solid #2c69b0" type="button" id="productConfigDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
						Выбрать
					</button>
					<div class="dropdown-menu shadow">
						<form class="px-4 py-3">
							<h5 class="pb-3">Конфигурация</h5>
							<div class="form-group mb-0">
								<table class="table table-hover mb-0" id="productConfigTable">
									<thead>
										<tr>
											<th scope="col" class="text-right">Диаметр</th>
											<th scope="col">Модификация</th>
											<th scope="col">Цена</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($product->productConfig as $config) { ?>
											<tr data-value="<?php echo $config->toCode(); ?>">
												<th scope="row" class="text-right"><?php echo $config->diameter; ?> мм</th>
												<td><?php echo $config->mode; ?></td>
												<td><?php echo $config->price; ?> руб.</td>
											</tr>
										<?php } ?>
									</tbody>
								</table>
							</div>
						</form>
						<div class="dropdown-divider"></div>
						<div class="p-3 text-primary"><small>Цена за конфигурацию. Не является публичной офертой. Фактическая цена варьируется в зависимости от уточнений и комплектации, и обговаривается с заказчиком индивидуально.</small></div>
					</div>
				</div>
				<?php include_once __DIR__ . "/../views/buttonOrder.php"; ?>
			</div>
		</div>
		<div>
			<?php include_once "products/" . $product->name . "-bottom.php"; ?>
		</div>

	</div> <!-- container -->

	<div class="modal fade bd-picture-modal-xl" tabindex="-1" role="dialog" aria-labelledby="myExtraLargeModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<img src="<?php echo $product->getImageUrl("lrg"); ?>.jpg" style="max-width:100%;" class="mx-auto my-3 align-self-center" alt="<?php echo $product->shortDescription; ?> Ильяса Мусеева" title="<?php echo $product->shortDescription; ?> Ильяса Мусеева">
			</div>
		</div>
	</div>

<?php
}
include_once "contactsComponent.html";
include_once "footer.html";
?>