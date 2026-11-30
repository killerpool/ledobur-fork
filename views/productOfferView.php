<?php
// Сетка товаров. На телефоне — 2 колонки в каталоге и горизонтальная лента на главной/в «Других ледобурах».
// $offerLayout: "grid" (каталог) или "rail"; $offerTitle, $offerHeadingTag — заголовок блока; $product — исключаемый товар.
use model\ProductService as ProductService;
use model\ReviewService as ReviewService;

if (!isset($productService)) {
	require_once __DIR__ . "/../model/productService.php";
	$productService = new ProductService();
}
if (!isset($reviewService)) {
	require_once __DIR__ . "/../model/reviewService.php";
	$reviewService = new ReviewService($productService);
}
$offerLayout = $offerLayout ?? "rail";
$offerTitle = $offerTitle ?? "Наша продукция";
?>
<section class="section<?php echo $offerLayout === "grid" ? " section--tight" : ""; ?>" aria-labelledby="offerTitle">
	<div class="container">
		<?php if ($offerTitle !== "") { ?>
		<div class="section-head">
			<div>
				<span class="eyebrow">Каталог</span>
				<h2 class="section-title" id="offerTitle"><?php echo $offerTitle; ?></h2>
			</div>
			<?php if ($offerLayout !== "grid") { ?><a class="link-arrow" href="/product">Весь каталог <?php echo ui_icon("arrow-right"); ?></a><?php } ?>
		</div>
		<?php } ?>
		<div class="<?php echo $offerLayout === "grid" ? "product-grid" : "rail rail--products"; ?>">
			<?php foreach ($productService->products as $item) {
				if (isset($product) && $item->name === $product->name) {
					continue;
				}
				include __DIR__ . "/productCard.php";
			} ?>
		</div>
	</div>
</section>
