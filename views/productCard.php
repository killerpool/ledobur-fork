<?php
// Карточка товара для каталога, главной и блока «Другие ледобуры». Ожидает $item и $reviewService.
require_once __DIR__ . "/../model/ui.php";
$cardRating = $reviewService->getDisplayRating($item->name);
$cardMinPrice = $item->getMinPrice();
$cardUrl = $item->getUrlPath();
?>
<article class="p-card">
    <div class="p-card__media">
        <?php echo $item->getPictureHtml("p-card__img", true, "", false, "(min-width: 1200px) 220px, (min-width: 768px) 30vw, 46vw"); ?>
        <?php if (!empty($item->isNew)) { ?><span class="tag tag--new">Новинка</span><?php } ?>
    </div>
    <div class="p-card__body">
        <span class="p-card__cat"><?php echo ui_e($item->getCategoryLabel()); ?></span>
        <h3 class="p-card__title"><a class="stretched-link" href="<?php echo $cardUrl; ?>"><?php echo ui_quotes(ui_e($item->displayName)); ?></a></h3>
        <div class="p-card__rating">
            <?php if (isset($cardRating)) { ?>
                <a class="rating-inline" href="/review?product=<?php echo rawurlencode($item->name); ?>"><?php echo $cardRating->element; ?><span><?php echo number_format($cardRating->rating, 1, ",", ""); ?></span><span class="text-muted">(<?php echo $cardRating->count; ?>)</span></a>
            <?php } else { ?>
                <span class="text-muted small">Пока без отзывов</span>
            <?php } ?>
        </div>
        <div class="p-card__foot">
            <?php if (!is_null($cardMinPrice)) { ?>
                <div class="p-card__price"><small>от</small> <?php echo Util::formatPrice($cardMinPrice); ?> ₽</div>
            <?php } ?>
            <span class="p-card__go" aria-hidden="true"><?php echo ui_icon("arrow-right"); ?></span>
        </div>
    </div>
</article>
