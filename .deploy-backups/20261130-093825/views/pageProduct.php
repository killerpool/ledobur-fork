<?php
include_once __DIR__ . "/../model/adminSession.php";
include_once __DIR__ . "/../model/flash.php";
include_once __DIR__ . "/../model/productService.php";
include_once __DIR__ . "/../model/orderHandler.php";
require_once __DIR__ . "/../model/reviewService.php";
require_once __DIR__ . "/../model/structuredData.php";
require_once __DIR__ . "/../model/analytics.php";

use model\AdminSession as AdminSession;
use model\Flash as Flash;
use model\OrderHandler as OrderHandler;
use model\ProductService as ProductService;
use model\ReviewService as ReviewService;
use model\StructuredData as StructuredData;
use model\Analytics as Analytics;
use model\ShopConfig as ShopConfig;

AdminSession::resume();
$productService = new ProductService();
$reviewService = new ReviewService($productService);
// Статус ответа задаём до любого вывода: head.php печатается ниже.
if ($productService->isUnknownProductRequest()) {
	http_response_code(404);
	require __DIR__ . '/404.php';
	return;
}
$product = $productService->getProductFromUrl();

// Заказ обрабатываем до вывода: при успехе переходим на страницу с ?ordered=1 (Post/Redirect/Get),
// поэтому F5 не отправляет заказ повторно и не требует новой капчи.
$orderError = NULL;
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && isset($_POST["modalOrderProduct"])) {
	$orderResult = OrderHandler::create()->handle($_POST, $product, $_SERVER["REMOTE_ADDR"] ?? "");
	if ($orderResult->ok) {
		Flash::set("order", array(
			"email" => $orderResult->email,
			"sku" => $orderResult->config->sku,
			"price" => $orderResult->config->price,
			"quantity" => $orderResult->quantity
		));
		header("Location: " . $product->getUrlPath($orderResult->config) . "&ordered=1", true, 303);
		exit;
	}
	$orderError = $orderResult->error;
}
$orderFlash = isset($_GET["ordered"]) && !is_null($product) ? Flash::pull("order") : NULL;

include_once "header/head.php";
include_once "header/logo.php";

if (!is_null($orderError)) {
	echo '<div class="container">
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<strong>Заказ не отправлен.</strong> ' . seoEscape($orderError) . '
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
				</button>
			</div>
		</div>';
} elseif (!is_null($orderFlash)) {
	echo '<div class="container">
		<div class="alert alert-success alert-dismissible fade show" role="alert">
				<strong>Спасибо за заказ!</strong> Мы свяжемся с Вами по указанному адресу ' . seoEscape($orderFlash["email"]) . '
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
	</div>';
	// Покупка попадает в аналитику один раз: флэш-сообщение читается единожды.
	$orderQuantity = max(1, min(50, (int) $orderFlash["quantity"]));
	echo Analytics::purchaseScript($product, Analytics::resolveOrderConfig($product, $orderFlash["sku"], $orderFlash["price"]), $orderQuantity);
}

?>
<div class="container border-bottom p-3" style="color:#fd7e14">Ледобуры изготавливаются под заказ.</div>
<nav aria-label="breadcrumb" class="container pl-0">
	<ol class="breadcrumb bg-white">
		<li class="breadcrumb-item"><a href="/">Главная</a></li>
		<?php if (is_null($product)) { ?>
			<li class="breadcrumb-item active" aria-current="page">Каталог</li>
		<?php } else { ?>
			<li class="breadcrumb-item"><a href="/product">Каталог</a></li>
			<li class="breadcrumb-item active" aria-current="page"><?php echo seoEscape($product->getSeoName()); ?></li>
		<?php } ?>
	</ol>
</nav>
<?php
$shopConfig = ShopConfig::get();
$structuredDataNodes = array();
$breadcrumbItems = array(array("Главная", $shopConfig->url("/")));
if (is_null($product)) {
	array_push($breadcrumbItems, array("Каталог", NULL));
	array_push($structuredDataNodes, StructuredData::breadcrumb($breadcrumbItems));
?>
	<div class="container">
		<h1 class="h2 text-center mt-4 mb-3">Титановые ледобуры и шнеки — каталог</h1>
	</div>
<?php
	include_once "productOfferView.php";
} else {
	$selectedConfig = $productService->getSelectedConfig($product);
	$ratingInfo = $reviewService->getDisplayRating($product->name);
	array_push($breadcrumbItems, array("Каталог", $shopConfig->url("/product")), array($product->getSeoName(), NULL));
	array_push($structuredDataNodes, StructuredData::breadcrumb($breadcrumbItems), StructuredData::productGroup($product, $reviewService->getMarkupRating($product->name)));
?>
	<div class="container my-3 d-flex flex-column">
		<h1 class="h2 mt-4 mb-2 font-weight-bold"><?php echo seoEscape($product->getSeoName()); ?></h1>
		<div class="d-flex mb-3 py-2">
			<?php if (!is_null($ratingInfo)) { ?>
				<a href="/review?product=<?php echo rawurlencode($product->name); ?>" class="product__rating nounderline d-flex flex-row">
					<?php echo $ratingInfo->element; ?>&nbsp;
					<span class="align-self-center text-dark ml-1">
						<?php echo $ratingInfo->count; ?>
					</span>
					<span class="text-dark">&nbsp;<?php echo $ratingInfo->declination ?></span>
				</a>
			<?php } ?>
		</div>
		<div class="d-flex flex-row flex-wrap">
			<?php $modal = $product->hasLarge() ? 'style="cursor:zoom-in;" data-toggle="modal" data-target=".bd-picture-modal-xl"' : ''; ?>
			<div class="card mr-5 mb-5 d-none d-md-flex text-center" id="productPageThumbs" style="flex:1 1 0px;flex-direction:row">
				<?php echo $product->getPictureHtml("mx-auto my-3 align-self-center card-img-top product__image align-self-center", false, $modal, true); ?>
			</div>
			<div class="card mb-5 d-flex d-md-none w-100 text-center" id="productPageThumbsMobile" style="flex-direction: row">
				<?php echo $product->getPictureHtml("mx-auto my-3 align-self-center card-img-top product__image align-self-center", false, $modal); ?>
			</div>
			<div style="flex:1 1 0px;">
				<h5>Описание:</h5>
				<div class="mb-5 mt-3">
					<ul>
						<?php foreach ($product->getDescriptionLines() as $item) { ?>
							<li><?php echo seoEscape(Util::cleanText($item)); ?></li>
						<?php } ?>
					</ul>
				</div>
				<h5>Конфигурация:</h5>
				<div class="dropdown">
					<button class="btn dropdown-toggle rounded-0" style="border-bottom: 1px solid #2c69b0" type="button" id="productConfigDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
						<?php echo htmlspecialchars($selectedConfig->toDisplay(), ENT_QUOTES, 'UTF-8'); ?>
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
											<tr data-price="<?php echo seoEscape($config->price); ?>" data-mode="<?php echo seoEscape(trim((string) $config->mode)); ?>" data-diameter="<?php echo seoEscape(trim((string) $config->diameter)); ?>" data-d="<?php echo seoEscape($config->diameter); ?>" data-mod="<?php echo seoEscape($config->getMod()); ?>" data-sku="<?php echo seoEscape($config->sku); ?>" data-rotation="<?php echo seoEscape($config->orderRotation($product)); ?>" data-name="<?php echo seoEscape($config->variantName($product)); ?>"<?php echo $config === $selectedConfig ? ' class="table-active"' : ''; ?>>
												<th scope="row" class="text-right"><?php echo seoEscape($config->diameter); ?> мм</th>
												<td><?php echo seoEscape($config->mode); ?></td>
												<td><?php echo seoEscape($config->price); ?> руб.</td>
											</tr>
										<?php } ?>
									</tbody>
								</table>
							</div>
						</form>
						<div class="dropdown-divider"></div>
						<div class="p-3 text-primary"><small>Цена указана за выбранную конфигурацию. Дополнительные опции по согласованию с покупателем рассчитываются отдельно.</small></div>
					</div>
				</div>
				<?php include_once __DIR__ . "/../views/buttonOrder.php"; ?>
				<?php
				$leadTimeText = $shopConfig->hasLeadTime() ? ": " . $shopConfig->leadTimeMin() . "–" . $shopConfig->leadTimeMax() . " дней" : "";
				?>
				<p class="text-secondary mb-4"><small>
					Изготовление под заказ<?php echo $leadTimeText; ?>.
					<?php if ($shopConfig->pageEnabled("dostavka-i-oplata")) { ?><a href="/dostavka-i-oplata/">Доставка</a><?php } else { ?>Доставка<?php } ?> по России и СНГ.
				</small></p>
			</div>
		</div>
		<div>
			<?php include_once "products/" . $product->name . "-bottom.php"; ?>
		</div>
		<?php include_once "productReviews.php"; ?>

	</div> <!-- container -->

	<?php if ($product->hasLarge()) { ?>
	<div class="modal fade bd-picture-modal-xl" tabindex="-1" role="dialog" aria-labelledby="myExtraLargeModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<img src="<?php echo seoEscape($product->getImageUrl("lrg")); ?>.jpg" style="max-width:100%;" class="mx-auto my-3 align-self-center" alt="<?php echo seoEscape($product->getSeoName()); ?>" loading="lazy">
			</div>
		</div>
	</div>
	<?php } ?>

<?php
	echo Analytics::detailScript($product, $selectedConfig);
}
include_once "contactsComponent.html";
include_once "footer.html";
?>