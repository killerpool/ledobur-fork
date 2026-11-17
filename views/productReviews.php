<?php
// Последние отзывы о товаре; ожидает $product и $reviewService из pageProduct.php.
$latestReviews = array_slice($reviewService->getReviews(1, false, $product->name), 0, 5);
$productReviewCount = $reviewService->getReviewCount($product->name);
if (count($latestReviews) > 0) {
?>
    <section class="mb-5 border-top pt-3" id="productReviews">
        <h2 class="mt-4 mb-3">Отзывы покупателей</h2>
        <?php
        $reviewItemClass = "my-4 py-2";
        $reviewItemIds = false;
        foreach ($latestReviews as $review) {
            include __DIR__ . "/reviewItem.php";
        }
        ?>
        <a href="/review?product=<?php echo rawurlencode($product->name); ?>" class="btn btn-primary mt-3">Все отзывы (<?php echo $productReviewCount; ?>)</a>
    </section>
<?php
}
