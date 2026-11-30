<?php
// /llms.txt — краткое описание сайта для ИИ-ассистентов и агентов (формат llmstxt.org, Markdown).
// Собирается из тех же данных, что и страницы, поэтому цены и факты всегда совпадают с сайтом.
require_once __DIR__ . "/../model/productService.php";
require_once __DIR__ . "/../model/reviewService.php";
require_once __DIR__ . "/../model/answers.php";
require_once __DIR__ . "/../model/shopConfig.php";

use model\Answers;

$productService = new model\ProductService();
$reviewService = new model\ReviewService($productService);
$shop = model\ShopConfig::get();
$address = $shop->address();
$ratings = array();
foreach ($reviewService->getReviews(1, false) as $review) {
    if ($review->rating >= 1 && $review->rating <= 5) {
        $ratings[] = $review->rating;
    }
}

header("Content-Type: text/markdown; charset=utf-8");
header("X-Robots-Tag: noindex");
$lines = array();
$lines[] = "# " . $shop->siteName();
$lines[] = "";
$lines[] = "> Титановые ледобуры, шнеки и садовые вилы от производителя " . $shop->legalName() . " (" . $address["city"] . ", Россия). "
    . "Лёгкие и высокопрочные, не подвержены коррозии. Изготовление под заказ, доставка по России и СНГ.";
$lines[] = "";
$lines[] = "- Производитель: " . $shop->legalName() . " (ранее ИП «Мусеев И.М.»), основан в середине 90-х годов, более 25 лет на рынке";
$lines[] = "- Генеральный директор: " . $shop->director();
$lines[] = "- Адрес: " . $address["postalCode"] . ", " . $address["city"] . ", " . $address["street"];
$lines[] = "- Телефон: " . $shop->phone() . "; e-mail: " . $shop->email();
$lines[] = "- Заказ: на сайте (кнопка «Оформить заказ» на странице товара), по телефону или e-mail; после заказа с покупателем связываются для уточнения деталей и оплаты";
if (count($ratings) > 0) {
    $lines[] = "- Отзывы: " . count($ratings) . ", средняя оценка " . number_format(array_sum($ratings) / count($ratings), 1, ",", "") . " из 5 — " . $shop->url("/review");
}
$lines[] = "";
$lines[] = "## Каталог";
$lines[] = "";
foreach ($productService->products as $product) {
    $facts = array();
    foreach (Answers::productFacts($product) as $fact) {
        if (!in_array($fact[0], array("Производитель", "Изготовление", "Доставка", "Материал"), true)) {
            $facts[] = mb_strtolower(mb_substr($fact[0], 0, 1)) . mb_substr($fact[0], 1) . ": " . $fact[1];
        }
    }
    $lines[] = "- [" . $product->getSeoName() . "](" . $shop->url($product->getUrlPath()) . "): " . implode("; ", $facts);
}
$lines[] = "";
$lines[] = "Цена зависит от диаметра и модификации; дополнительные опции по согласованию рассчитываются отдельно. Все изделия — из титанового сплава, изготавливаются под заказ.";
$lines[] = "";
$lines[] = "## Частые вопросы";
$lines[] = "";
foreach (Answers::faq($productService) as $qa) {
    $lines[] = "### " . $qa[0];
    $lines[] = "";
    $lines[] = $qa[1];
    $lines[] = "";
}
$lines[] = "## Страницы";
$lines[] = "";
$lines[] = "- [Каталог с ценами и сравнением моделей](" . $shop->url("/product") . ")";
$lines[] = "- [Отзывы покупателей](" . $shop->url("/review") . ")";
$lines[] = "- [Видео покупателей](" . $shop->url("/video") . ")";
foreach (array("dostavka-i-oplata" => "Доставка и оплата", "o-kompanii" => "О компании") as $slug => $title) {
    if ($shop->pageEnabled($slug)) {
        $lines[] = "- [" . $title . "](" . $shop->url("/" . $slug . "/") . ")";
    }
}
$lines[] = "";
$lines[] = "## Optional";
$lines[] = "";
$lines[] = "- [Карта сайта](" . $shop->url("/sitemap.xml") . ")";
$lines[] = "- [Товарный фид (YML)](" . $shop->url("/feeds/yandex.yml") . ")";
echo implode("\n", $lines), "\n";
