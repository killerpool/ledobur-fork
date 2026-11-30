<?php

namespace model;

// Факты о товарах и ответы на частые вопросы — один источник для страницы (таблицы, FAQ),
// разметки schema.org (FAQPage, ItemList) и /llms.txt. Всё берётся из product.json и shop.json,
// поэтому ответы для поисковиков и ИИ-ассистентов совпадают с тем, что видит покупатель.

require_once __DIR__ . "/productService.php";
require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/util.php";

use Util as Util;

class Answers
{
    private static function rub($price)
    {
        return Util::formatPrice($price) . " ₽";
    }

    private static function range($range, $unit)
    {
        return $range[0] === $range[1] ? $range[0] . " " . $unit : $range[0] . "–" . $range[1] . " " . $unit;
    }

    public static function priceRange(Product $product)
    {
        $prices = array_map(function ($config) { return (int) $config->price; }, $product->productConfig);
        if (count($prices) === 0) {
            return NULL;
        }
        return min($prices) === max($prices) ? self::rub(min($prices)) : "от " . self::rub(min($prices)) . " до " . self::rub(max($prices));
    }

    public static function modifications(Product $product)
    {
        $mods = array();
        foreach ($product->productConfig as $config) {
            $mode = trim(Util::cleanText((string) $config->mode));
            if ($mode !== "" && !in_array($mode, $mods, true)) {
                array_push($mods, $mode);
            }
        }
        return $mods;
    }

    // Характеристики товара: array(array(название, значение), ...).
    public static function productFacts(Product $product)
    {
        $shop = ShopConfig::get();
        $facts = array(array("Тип", Util::cleanText($product->getCategoryLabel() === "Ледобуры" ? "Ледобур" : ($product->getCategoryLabel() === "Шнеки" ? "Шнек" : "Садовые вилы"))));
        array_push($facts, array("Материал", "Титановый сплав"));
        if ($product->hasHoleDiameter() && !is_null($product->getDiameterRange())) {
            array_push($facts, array("Диаметр лунки", self::range($product->getDiameterRange(), "мм")));
        }
        foreach (array("augerLengthMm" => "Длина шнековой части с головкой", "flightLengthMm" => "Длина спирали шнека") as $key => $label) {
            if (!is_null($product->getSpec($key))) {
                array_push($facts, array($label, $product->getSpec($key) . " мм"));
            }
        }
        if (!is_null($product->getSpec("head"))) {
            array_push($facts, array("Режущая головка", Util::cleanText($product->getSpec("head"))));
        }
        if (!is_null($product->getSpec("knives"))) {
            array_push($facts, array("Ножи", Util::cleanText($product->getSpec("knives"))));
        }
        $mods = self::modifications($product);
        if (count($mods) > 0) {
            array_push($facts, array($product->hasHoleDiameter() ? "Модификации" : "Параметры", implode("; ", $mods)));
        }
        if (!is_null(self::priceRange($product))) {
            array_push($facts, array("Цена", self::priceRange($product)));
        }
        array_push($facts, array("Производитель", $shop->legalName() . ", " . $shop->address()["city"]));
        array_push($facts, array("Изготовление", "под заказ" . ($shop->hasLeadTime() ? ", " . $shop->leadTimeMin() . "–" . $shop->leadTimeMax() . " дней" : "")));
        array_push($facts, array("Доставка", "по России и СНГ"));
        return $facts;
    }

    // Частые вопросы для главной и каталога: array(array(вопрос, ответ), ...). Ответы — обычный текст.
    public static function faq(ProductService $productService)
    {
        $shop = ShopConfig::get();
        $prices = array();
        foreach ($productService->products as $product) {
            if ($product->hasHoleDiameter() && !is_null($product->getMinPrice())) {
                array_push($prices, (int) $product->getMinPrice());
            }
        }
        $diameters = $productService->getDiameterRange();
        $heads = array();
        $augers = array();
        foreach ($productService->products as $product) {
            $head = $product->getSpec("head");
            if (!is_null($head) && !in_array(Util::cleanText($head), $heads, true)) {
                array_push($heads, Util::cleanText($head));
            }
            if ($product->getCategoryLabel() === "Ледобуры") {
                array_push($augers, Util::cleanText($product->displayName));
            }
        }
        // Ледобуры, названные по головке (Heinola, Mora Nova System), уже попадают в список головок.
        $augers = array_values(array_unique(array_diff($augers, $heads)));
        $faq = array(
            array(
                "Чем титановый ледобур лучше стального?",
                "Титановый ледобур заметно легче стального при сохранении нужной прочности и не подвержен коррозии ни в пресной, ни в морской воде. "
                . "У ледобуров Мусеева удобная компоновка, оптимальные углы резания и дополнительные опции — скосы на режущей головке и лепесток на шнеке."
            ),
            array(
                "Сколько стоит титановый ледобур?",
                "Цены на титановые ледобуры и шнеки — от " . self::rub(min($prices)) . "; итоговая цена зависит от модели, диаметра и модификации. "
                . "Дополнительные опции по согласованию с покупателем рассчитываются отдельно. Актуальные цены всех конфигураций указаны в каталоге: " . $shop->url("/product") . "."
            ),
            array(
                "Какие диаметры и модели есть?",
                "Ледобуры и шнеки изготавливаются для лунок диаметром от " . $diameters[0] . " до " . $diameters[1] . " мм, левого и правого вращения. "
                . "Модели: " . implode(", ", $augers) . ", а также ледобуры и шнеки под режущие головки " . implode(", ", $heads) . "."
            ),
            array(
                "Можно ли использовать шнек с шуруповёртом или мотобуром?",
                "Да. Ледобуры или отдельно изготовленные шнеки для работы с шуруповёртом (мотобуром) оснащаются адаптерами со страховочным диском или ручкой."
            ),
            array(
                "Как заказать и оплатить ледобур?",
                "Оформите заказ на сайте кнопкой «Оформить заказ» на странице товара, по телефону " . $shop->phone() . " или по электронной почте " . $shop->email() . ". "
                . "После заказа с вами свяжутся для уточнения деталей и оплаты. Каждый элемент ледобура можно оговорить индивидуально."
            ),
            array(
                "Сколько времени занимает изготовление и куда вы доставляете?",
                "Ледобуры изготавливаются под заказ" . ($shop->hasLeadTime() ? " за " . $shop->leadTimeMin() . "–" . $shop->leadTimeMax() . " дней" : ", срок согласовывается при оформлении") . ". "
                . "Доставка осуществляется по всей России и СНГ."
            ),
            array(
                "Кто производит ледобуры Мусеева?",
                $shop->legalName() . " (ранее ИП «Мусеев И.М.»), Ижевск. Предприятие основано в середине 90-х годов и уже более 25 лет производит титановые ледобуры; "
                . "генеральный директор — " . $shop->director() . "."
            ),
        );
        return $faq;
    }

    public static function faqSchema(array $faq)
    {
        $items = array();
        foreach ($faq as $qa) {
            array_push($items, array("@type" => "Question", "name" => $qa[0], "acceptedAnswer" => array("@type" => "Answer", "text" => $qa[1])));
        }
        return array("@type" => "FAQPage", "mainEntity" => $items);
    }

    public static function itemListSchema(ProductService $productService)
    {
        $shop = ShopConfig::get();
        $items = array();
        foreach ($productService->products as $index => $product) {
            array_push($items, array("@type" => "ListItem", "position" => $index + 1, "url" => $shop->url($product->getUrlPath()), "name" => $product->getSeoName()));
        }
        return array("@type" => "ItemList", "name" => "Каталог титановых ледобуров и шнеков", "numberOfItems" => count($items), "itemListElement" => $items);
    }
}
