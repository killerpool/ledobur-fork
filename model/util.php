<?php

class Util
{
    public static function strictEmpty($var)
    {
        $var = trim($var ?? '');
        return isset($var) === true && $var === '';
    }

    public static function getFromUrl($key)
    {
        $request_par = explode("&", $_SERVER["QUERY_STRING"] ?? "");
        foreach ($request_par as $param) {
            $paramParts = explode("=", $param);
            if (count($paramParts) > 1 && $paramParts[0] === $key) {
                return $paramParts[1];
            }
        }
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
}
