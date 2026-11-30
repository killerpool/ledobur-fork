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
<?php
$shopConfig = ShopConfig::get();
$structuredDataNodes = array();
$breadcrumbItems = array(array("Главная", $shopConfig->url("/")));
if (is_null($product)) {
	array_push($breadcrumbItems, array("Каталог", NULL));
	array_push($structuredDataNodes, StructuredData::breadcrumb($breadcrumbItems));
	$crumbs = array(array("Каталог", NULL));
	include __DIR__ . "/breadcrumbs.php";
?>
	<div class="container page-head">
		<h1 class="page-title">Титановые ледобуры и шнеки — каталог</h1>
		<p class="page-lead">Все модели изготавливаются под заказ: диаметр, вращение и комплектацию обсуждаем с каждым покупателем.</p>
	</div>
<?php
	$offerLayout = "grid"; $offerTitle = "";
	include_once "productOfferView.php";
	require_once __DIR__ . "/../model/answers.php";
	array_push($structuredDataNodes, model\Answers::itemListSchema($productService));
	include __DIR__ . "/catalogCompare.php";
	include __DIR__ . "/faq.php";
} else {
	$selectedConfig = $productService->getSelectedConfig($product);
	$priceConfig = $selectedConfig ?? $product->getPreferredConfig();
	$ratingInfo = $reviewService->getDisplayRating($product->name);
	array_push($breadcrumbItems, array("Каталог", $shopConfig->url("/product")), array($product->getSeoName(), NULL));
	array_push($structuredDataNodes, StructuredData::breadcrumb($breadcrumbItems), StructuredData::productGroup($product, $reviewService->getMarkupRating($product->name)));
	$crumbs = array(array("Каталог", "/product"), array($product->getSeoName(), NULL));
	include __DIR__ . "/breadcrumbs.php";
	$leadTimeText = $shopConfig->hasLeadTime() ? ": " . $shopConfig->leadTimeMin() . "–" . $shopConfig->leadTimeMax() . " дней" : "";
	$modal = $product->hasLarge() ? 'data-toggle="modal" data-target=".bd-picture-modal-xl"' : '';
?>
	<div class="container pdp">
		<div class="pdp__head">
			<span class="eyebrow"><?php echo seoEscape($product->getCategoryLabel()); ?></span>
			<h1 class="pdp__title"><?php echo seoEscape($product->getSeoName()); ?></h1>
			<?php if (!is_null($ratingInfo)) { ?>
				<a href="#productReviews" class="rating-inline rating-inline--lg product__rating">
					<?php echo $ratingInfo->element; ?>
					<span><?php echo number_format($ratingInfo->rating, 1, ",", ""); ?></span>
					<span class="text-muted"><?php echo $ratingInfo->count; ?> <?php echo $ratingInfo->declination ?></span>
				</a>
			<?php } ?>
		</div>
		<div class="pdp__gallery">
			<div class="pdp__image<?php echo $product->hasLarge() ? " is-zoomable" : ""; ?>" id="productPageThumbs" <?php echo $modal; ?>>
				<?php echo $product->getPictureHtml("pdp__img", false, "", true, "(min-width: 1200px) 600px, (min-width: 768px) 50vw, 100vw"); ?>
				<?php if ($product->hasLarge()) { ?><span class="pdp__zoom"><?php echo ui_icon("zoom-in"); ?> Увеличить</span><?php } ?>
			</div>
		</div>
		<div class="pdp__buy">
			<div class="buy-box">
				<div class="buy-box__price">
					<span id="productPriceLabel"><?php echo $priceConfig->getPriceLabel(); ?></span>
					<small>за выбранную конфигурацию</small>
				</div>
				<label class="field-label" for="productConfigDropdown">Конфигурация</label>
				<div class="dropdown config-select">
					<button class="config-select__toggle dropdown-toggle" type="button" id="productConfigDropdown" data-toggle="dropdown" data-flip="false" aria-haspopup="true" aria-expanded="false"><?php echo htmlspecialchars($selectedConfig->toDisplay(), ENT_QUOTES, 'UTF-8'); ?></button>
					<div class="dropdown-menu config-select__menu">
						<form>
							<table class="table table-hover mb-0" id="productConfigTable">
								<thead>
									<tr>
										<th scope="col" class="text-right">Диаметр</th>
										<th scope="col">Модификация</th>
										<th scope="col" class="text-right">Цена</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($product->productConfig as $config) { ?>
										<tr data-price="<?php echo seoEscape($config->price); ?>" data-mode="<?php echo seoEscape(trim((string) $config->mode)); ?>" data-diameter="<?php echo seoEscape(trim((string) $config->diameter)); ?>" data-d="<?php echo seoEscape($config->diameter); ?>" data-mod="<?php echo seoEscape($config->getMod()); ?>" data-sku="<?php echo seoEscape($config->sku); ?>" data-rotation="<?php echo seoEscape($config->orderRotation($product)); ?>" data-name="<?php echo seoEscape($config->variantName($product)); ?>"<?php echo $config === $selectedConfig ? ' class="table-active"' : ''; ?>>
											<th scope="row" class="text-right"><?php echo seoEscape($config->diameter); ?> мм</th>
											<td><?php echo seoEscape($config->mode); ?></td>
											<td class="text-right text-nowrap"><?php echo seoEscape($config->getPriceLabel()); ?></td>
										</tr>
									<?php } ?>
								</tbody>
							</table>
						</form>
						<div class="config-select__note"><?php echo ui_icon("info"); ?> Дополнительные опции по согласованию с покупателем рассчитываются отдельно.</div>
					</div>
				</div>
				<?php include_once __DIR__ . "/../views/buttonOrder.php"; ?>
				<ul class="trust-list">
					<li><?php echo ui_icon("clock"); ?> Изготовление под заказ<?php echo $leadTimeText; ?></li>
					<li><?php echo ui_icon("truck"); ?> <?php if ($shopConfig->pageEnabled("dostavka-i-oplata")) { ?><a href="/dostavka-i-oplata/">Доставка</a><?php } else { ?>Доставка<?php } ?> по России и СНГ</li>
					<li><?php echo ui_icon("factory"); ?> Напрямую от производителя</li>
				</ul>
			</div>
			<div class="spec-box">
				<h2 class="spec-box__title">Коротко о модели</h2>
				<ul class="check-list">
					<?php foreach ($product->getDescriptionLines() as $item) { ?>
						<li><?php echo ui_icon("check"); ?><span><?php echo seoEscape(Util::cleanText($item)); ?></span></li>
					<?php } ?>
				</ul>
			</div>
		</div>
	</div>

	<div class="container pdp-details">
		<div class="pdp-details__grid">
			<div class="prose">
				<h2 class="section-title">Описание</h2>
				<p class="lead-answer"><?php echo seoEscape($pageMeta->description); ?></p>
				<?php include_once "products/" . $product->name . "-bottom.php"; ?>
			</div>
			<aside class="pdp-facts">
				<h2 class="spec-box__title">Характеристики</h2>
				<?php include __DIR__ . "/productFacts.php"; ?>
				<p class="pdp-facts__updated">Информация обновлена: <time datetime="<?php echo date("Y-m-d", $productService->getUpdatedAt($product)); ?>"><?php echo date("d.m.Y", $productService->getUpdatedAt($product)); ?></time></p>
			</aside>
		</div>
	</div>
	<div class="container">
		<?php include_once "productReviews.php"; ?>
	</div>
	<?php $offerLayout = "rail"; $offerTitle = "Другие модели"; include_once "productOfferView.php"; ?>

	<div class="sticky-buy d-md-none" id="stickyBuy" aria-hidden="true">
		<div class="sticky-buy__info">
			<span class="sticky-buy__name"><?php echo ui_quotes(seoEscape($product->displayName)); ?></span>
			<strong class="sticky-buy__price" id="stickyBuyPrice"><?php echo $priceConfig->getPriceLabel(); ?></strong>
		</div>
		<button type="button" class="btn btn-primary" id="stickyBuyButton" tabindex="-1">Оформить заказ</button>
	</div>

	<?php if ($product->hasLarge()) { ?>
	<div class="modal fade bd-picture-modal-xl" tabindex="-1" role="dialog" aria-label="<?php echo seoEscape($product->getSeoName()); ?>" aria-hidden="true">
		<div class="modal-dialog modal-lg modal-dialog-centered">
			<div class="modal-content">
				<div class="modal-header">
					<h2 class="modal-title h5"><?php echo seoEscape($product->getSeoName()); ?></h2>
					<button type="button" class="close" data-dismiss="modal" aria-label="Закрыть"><?php echo ui_icon("x"); ?></button>
				</div>
				<img src="<?php echo seoEscape($product->getImageUrl("lrg")); ?>.jpg" style="max-width:100%;" class="mx-auto my-3 align-self-center" alt="<?php echo seoEscape($product->getSeoName()); ?>" loading="lazy">
			</div>
		</div>
	</div>
	<?php } ?>

<?php
	echo Analytics::detailScript($product, $selectedConfig);
}
include_once "footer.html";
?>