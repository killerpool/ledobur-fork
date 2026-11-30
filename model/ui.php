<?php
// Общие элементы интерфейса: иконки из спрайта static/icons.svg, «ёлочки», ссылки меню.
require_once __DIR__ . "/shopConfig.php";

if (!defined("UI_ICONS")) {
    define("UI_ICONS", "/static/icons.svg?v=1");
}

if (!function_exists("ui_icon")) {
    // <svg> со ссылкой на символ спрайта; декоративная (aria-hidden), подпись даёт текст рядом.
    function ui_icon($name, $class = "")
    {
        return '<svg class="icon' . ($class !== "" ? " " . $class : "") . '" aria-hidden="true" focusable="false"><use href="' . UI_ICONS . '#' . $name . '"></use></svg>';
    }

    // "Спорт" -> «Спорт»: в данных встречаются прямые кавычки, на витрине — русские.
    function ui_quotes($html)
    {
        $html = preg_replace('/&quot;(.*?)&quot;/u', '«$1»', $html);
        return preg_replace('/"([^"<>]*)"/u', '«$1»', $html);
    }

    function ui_e($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    // Разделы сайта для шапки и подвала; выключенные в shop.json страницы не показываются.
    function ui_nav_links()
    {
        $shop = model\ShopConfig::get();
        $links = array("/product" => "Каталог", "/review" => "Отзывы", "/video" => "Видео");
        foreach (array("dostavka-i-oplata" => "Доставка и оплата", "o-kompanii" => "О компании") as $slug => $title) {
            if ($shop->pageEnabled($slug)) {
                $links["/" . $slug . "/"] = $title;
            }
        }
        return $links;
    }

    // «+79128571728» -> «+7 912 857-17-28» для показа; в href остаётся исходный номер.
    function ui_phone($phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) === 11 && ($digits[0] === "7" || $digits[0] === "8")) {
            return "+7 " . substr($digits, 1, 3) . " " . substr($digits, 4, 3) . "-" . substr($digits, 7, 2) . "-" . substr($digits, 9, 2);
        }
        return (string) $phone;
    }

    // Обычный текст -> HTML: экранирует и делает ссылками адреса сайта, почту и телефон магазина.
    function ui_linkify($text)
    {
        $shop = model\ShopConfig::get();
        $html = ui_e($text);
        $html = preg_replace_callback('~https?://[^\s<>"\']*[^\s<>"\'.,;:!?)»]~u', function ($m) {
            $label = preg_replace('~^https?://~', '', $m[0]);
            return '<a href="' . $m[0] . '">' . $label . '</a>';
        }, $html);
        $html = preg_replace('~(?<![\w.@/])[\w.+-]+@[\w-]+(?:\.[\w-]+)+(?<!\.)~u', '<a href="mailto:$0">$0</a>', $html);
        $phone = ui_e($shop->phone());
        if ($phone !== "") {
            $html = str_replace($phone, '<a class="text-nowrap" href="tel:' . $phone . '">' . ui_e(ui_phone($shop->phone())) . '</a>', $html);
        }
        return $html;
    }

    // Инициалы для аватара отзыва: «Вячеслав . Архангельская область.» -> «В».
    function ui_initial($name)
    {
        $name = trim(strip_tags((string) $name));
        return $name === "" ? "?" : mb_strtoupper(mb_substr($name, 0, 1));
    }
}
