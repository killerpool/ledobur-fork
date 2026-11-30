<?php
// Последние отзывы о товаре; ожидает $product и $reviewService из pageProduct.php.
require_once __DIR__ . "/../model/ui.php";
$latestReviews = array_slice($reviewService->getReviews(1, false, $product->name), 0, 5);
$productReviewCount = $reviewService->getReviewCount($product->name);
if (count($latestReviews) > 0) {
?>
    <section class="pdp-reviews" id="productReviews">
        <div class="section-head">
            <h2 class="section-title">Отзывы покупателей</h2>
            <a class="link-arrow" href="/review?product=<?php echo rawurlencode($product->name); ?>">Все <?php echo $productReviewCount; ?> <?php echo ui_icon("arrow-right"); ?></a>
        </div>
        <?php
        $reviewItemClass = "my-4 py-2";
        $reviewItemIds = false;
        foreach ($latestReviews as $review) {
            include __DIR__ . "/reviewItem.php";
        }
        ?>
        <a href="/review?product=<?php echo rawurlencode($product->name); ?>" class="btn btn-outline-primary mt-2">Все отзывы (<?php echo $productReviewCount; ?>)</a>
    </section>
<?php
}
