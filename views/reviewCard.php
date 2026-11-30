<?php
// Карточка отзыва для ленты на главной. Ожидает $review и $productService.
$cardReviewProduct = (!is_null($review->product) && $productService->hasProduct($review->product)) ? $productService->getProduct($review->product) : NULL;
?>
<a class="r-card rail__item" href="/review#review-<?php echo (int) $review->id; ?>">
    <span class="r-card__head">
        <span class="avatar" aria-hidden="true"><?php echo ui_e(ui_initial($review->author)); ?></span>
        <span>
            <span class="r-card__name"><?php echo $review->author; ?></span>
            <span class="r-card__date"><?php echo $review->getDate(); ?></span>
        </span>
    </span>
    <span class="r-card__stars product__rating"><?php echo $review->getRatingElement(false); ?></span>
    <span class="r-card__text"><?php echo $review->text; ?></span>
    <?php if (!is_null($cardReviewProduct)) { ?><span class="tag"><?php echo ui_quotes(ui_e($cardReviewProduct->displayName)); ?></span><?php } ?>
</a>
