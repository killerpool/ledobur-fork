<?php
// Таблица характеристик товара: понятна покупателю и легко извлекается поисковиками и ИИ-ассистентами.
require_once __DIR__ . "/../model/answers.php";
?>
<table class="facts-table">
    <caption class="sr-only">Характеристики: <?php echo ui_e($product->getSeoName()); ?></caption>
    <tbody>
        <?php foreach (model\Answers::productFacts($product) as $fact) { ?>
            <tr><th scope="row"><?php echo ui_e($fact[0]); ?></th><td><?php echo ui_e($fact[1]); ?></td></tr>
        <?php } ?>
    </tbody>
</table>
