<?php
// Отзыв покупателя и ответы продавца под ним. Ожидает $review; $reviewItemClass задаёт отступы,
// $reviewItemIds включает id для якорей (/review#review-ID). Отзыв с ответами — одна группа .r-item (для постраничного вывода).
require_once __DIR__ . "/../model/ui.php";
$reviewItemIds = $reviewItemIds ?? false;
?>
<article class="r-item <?php echo $reviewItemClass; ?>">
    <div class="media"<?php echo $reviewItemIds ? ' id="review-' . (int) $review->id . '"' : ''; ?>>
        <span class="avatar" aria-hidden="true"><?php echo ui_e(ui_initial($review->author)); ?></span>
        <div class="media-body">
            <div class="r-item__head">
                <h3 class="r-item__name"><?php echo $review->author; ?></h3>
                <time class="r-item__date" datetime="<?php echo date("Y-m-d", (int) $review->date); ?>"><?php echo $review->getDate(); ?></time>
            </div>
            <div class="product__rating r-item__stars">
                <?php echo $review->getRatingElement(); ?>
            </div>
            <div class="r-item__text"><?php echo $review->text; ?></div>
        </div>
    </div>
    <?php foreach ($review->replies as $reply) { ?>
        <div class="media reply border-left"<?php echo $reviewItemIds ? ' id="review-' . (int) $reply->id . '"' : ''; ?>>
            <div class="media-body">
                <div class="reply__label"><?php echo ui_icon("factory"); ?> Ответ производителя · <span class="text-primary">Ильяс Мусеев</span></div>
                <div class="r-item__text"><?php echo $reply->text; ?></div>
            </div>
        </div>
    <?php } ?>
</article>
