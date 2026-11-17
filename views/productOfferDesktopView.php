<?php

use model\ProductService as ProductService;
use model\ReviewService as ReviewService;

if (!isset($productService)) {
	require_once __DIR__ . "/../model/productService.php";
	$productService = new ProductService();
}
if (!isset($reviewService)) {
	require_once __DIR__ . "/../model/reviewService.php";
	$reviewService = new ReviewService();
}
foreach ($productService->products as $item) {
	$productSize = isset($product) ? "product-sm" : "product";
	if (!isset($product) || $item->name != $product->name) {
?>
		<div class="card <?php echo $productSize; ?> m-3">
			<a href="product?name=<?php echo $item->name ?>" class="mx-auto">
				<img src="<?php echo $item->getImageUrl(); ?>.png" class="mx-auto my-3 align-self-center card-img-top product__image py-3" alt="<?php echo $item->shortDescription; ?> Ильяса Мусеева" title="<?php echo $item->shortDescription; ?> Ильяса Мусеева">
			</a>
			<div class="card-body text-center">
				<h5 class="card-title">
					<a href="product?name=<?php echo $item->name ?>" class="text-dark nounderline">
					<?php echo $item->displayName; ?>
					<?php if ($item->isNew): ?>
						<span class="badge badge-pill badge-success">
							Новинка
						</span>
					<?php endif; ?></a>
				</h5>
				<!--<div>от <?php echo $item->getMinPriceConfig()->price; ?> руб.</div>-->
				<div class="card-text d-flex justify-content-center my-3">
					<a class="nounderline" href="/review?product=<?php echo $item->name; ?>">
						<?php $reviewRating = $reviewService->getReviewRating(4, $item->name); if (isset($reviewRating)) {?>
						<span class="product__rating d-flex flex-row">
							<?php echo $reviewRating->element; ?>&nbsp;
							<span class="align-self-center text-dark"> (<?php echo $reviewRating->count; ?>)</span>
						</span>
						<?php }?>
					</a>
				</div>
				<a href="product?name=<?php echo $item->name ?>" class="btn btn-primary">Подробнее</a>
			</div>
		</div>
<?php
	}
}
?>