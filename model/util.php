<?php

class Util
{
    public static function strictEmpty($var)
    {
        $var = trim($var ?? '');
        return isset($var) === true && $var === '';
    }

    // Параметр запроса как строка; NULL, если его нет или он передан массивом (?a[]=1).
    public static function queryParam($key)
    {
        $value = $_GET[$key] ?? NULL;
        return is_string($value) ? $value : NULL;
    }

    public static function startsWith($haystack, $needle)
    {
        $length = strlen($needle);
        return (substr($haystack, 0, $length) === $needle);
    }

    public static function declOfNum($number, $titles)
    {
        $cases = array(2, 0, 1, 1, 1, 2);
        $format = $titles[($number % 100 > 4 && $number % 100 < 20) ? 2 : $cases[min($number % 10, 5)]];
        return sprintf($format, $number);
    }

    // Текст для meta, JSON-LD и фидов: без тегов и сущностей, парные " -> «», пробелы схлопнуты.
    public static function cleanText($text)
    {
        $text = strip_tags((string) $text);
        $text = preg_replace('/&#34(?!\d);?/', '"', $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML401, 'UTF-8');
        $text = preg_replace('/"([^"]*)"/u', '«$1»', $text);
        $text = str_replace('"', '', $text);
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    public static function formatPrice($price)
    {
        return number_format($price, 0, ".", " ");
    }

    public static function lowerFirst($text)
    {
        // Латиницу (Mora, Heinola) и кавычки не трогаем, меняем только кириллическую заглавную.
        if (preg_match('/^\p{Cyrillic}/u', $text) === 1) {
            return mb_strtolower(mb_substr($text, 0, 1)) . mb_substr($text, 1);
        }
        return $text;
    }

    // Ссылка в тексте: протокол, «www.» или адрес сайта в известной зоне. Адреса e-mail и десятичные дроби не считаются.
    // Правило должно совпадать с hasUrl() в static/app.js (общие примеры лежат в tests/fixtures/links.json).
    const LINK_PATTERN = '~https?://|(?<![\p{L}\p{N}_@.-])(?:www\.|[\p{L}\p{N}-]+\.(?:ru|com|net|org|рф|su|info|biz|xyz)(?![\p{L}\p{N}_@-]))~iu';

    public static function containsLink($text)
    {
        return preg_match(self::LINK_PATTERN, (string) $text) === 1;
    }

    public static function xml($text)
    {
        return htmlspecialchars((string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
