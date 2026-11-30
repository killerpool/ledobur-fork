<?php
// Сравнение моделей — одна таблица со всеми товарами (ответ на «какой ледобур выбрать / сколько стоит»).
require_once __DIR__ . "/../model/answers.php";
?>
<section class="section section--alt" aria-labelledby="compareTitle">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Сравнение</span>
                <h2 class="section-title" id="compareTitle">Сравнение моделей</h2>
            </div>
        </div>
        <div class="table-scroll">
            <table class="compare-table">
                <thead>
                    <tr><th scope="col">Модель</th><th scope="col">Тип</th><th scope="col">Диаметр лунки</th><th scope="col">Длина шнека</th><th scope="col">Цена</th><th scope="col">Отзывы</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($productService->products as $compareItem) {
                        $compareRange = $compareItem->hasHoleDiameter() ? $compareItem->getDiameterRange() : NULL;
                        $compareRating = $reviewService->getDisplayRating($compareItem->name); ?>
                        <tr>
                            <th scope="row"><a href="<?php echo $compareItem->getUrlPath(); ?>"><?php echo ui_e($compareItem->getSeoName()); ?></a></th>
                            <td><?php echo ui_e($compareItem->getCategoryLabel()); ?></td>
                            <td class="text-nowrap"><?php echo is_null($compareRange) ? "—" : ($compareRange[0] === $compareRange[1] ? $compareRange[0] : $compareRange[0] . "–" . $compareRange[1]) . " мм"; ?></td>
                            <td class="text-nowrap"><?php echo is_null($compareItem->getSpec("augerLengthMm")) ? "—" : $compareItem->getSpec("augerLengthMm") . " мм"; ?></td>
                            <td class="text-nowrap"><?php echo ui_e(model\Answers::priceRange($compareItem) ?? "—"); ?></td>
                            <td class="text-nowrap"><?php echo is_null($compareRating) ? "—" : number_format($compareRating->rating, 1, ",", "") . " (" . $compareRating->count . ")"; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <p class="table-note">Цена — от самой доступной до самой дорогой конфигурации; дополнительные опции по согласованию рассчитываются отдельно.</p>
    </div>
</section>
