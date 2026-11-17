<?php
// Отзыв покупателя и ответы продавца под ним. Ожидает $review; $reviewItemClass задаёт отступы,
// $reviewItemIds включает id для якорей (/review#review-ID).
$reviewItemIds = $reviewItemIds ?? false;
?>
<div class="media <?php echo $reviewItemClass; ?>"<?php echo $reviewItemIds ? ' id="review-' . (int) $review->id . '"' : ''; ?>>
    <div class="media-body">
        <h5><?php echo $review->author; ?></h5>
        <div class="text-secondary font-weight-light"><small><?php echo $review->getDate(); ?></small></div>
        <div class="product__rating d-flex align-items-center mb-1">
            <?php echo $review->getRatingElement(); ?>
        </div>
        <?php echo $review->text; ?>
    </div>
</div>
<?php foreach ($review->replies as $reply) { ?>
    <div class="media my-0 pl-3 ml-5 border-left"<?php echo $reviewItemIds ? ' id="review-' . (int) $reply->id . '"' : ''; ?>>
        <div class="media-body">
            <h5><span class='text-primary'>Ильяс Мусеев</span></h5>
            <?php echo $reply->text; ?>
        </div>
    </div>
<?php } ?>
