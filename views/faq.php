<?php
// Частые вопросы: видимый блок (<details> — ответ есть в HTML и без JS) + разметка FAQPage.
// Ожидает $productService; добавляет узел в $structuredDataNodes (его выводит footer.html).
require_once __DIR__ . "/../model/answers.php";
$faqItems = model\Answers::faq($productService);
$structuredDataNodes = $structuredDataNodes ?? array();
array_push($structuredDataNodes, model\Answers::faqSchema($faqItems));
?>
<section class="section" aria-labelledby="faqTitle">
    <div class="container container--narrow">
        <div class="section-head section-head--center">
            <div>
                <span class="eyebrow">Вопросы и ответы</span>
                <h2 class="section-title" id="faqTitle">Частые вопросы о титановых ледобурах</h2>
            </div>
        </div>
        <div class="faq">
            <?php foreach ($faqItems as $faqIndex => $faqItem) { ?>
                <details class="faq__item"<?php echo $faqIndex === 0 ? " open" : ""; ?>>
                    <summary><h3 class="faq__q"><?php echo ui_e($faqItem[0]); ?></h3><?php echo ui_icon("chevron-down"); ?></summary>
                    <p class="faq__a"><?php echo ui_linkify($faqItem[1]); ?></p>
                </details>
            <?php } ?>
        </div>
    </div>
</section>
