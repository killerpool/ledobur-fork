<?php
// IndexNow: сообщает Яндексу (и через общий протокол — Bing, Seznam и др.) об изменённых страницах,
// чтобы новые цены и товары попадали в поиск и в ответы Нейро/Алисы быстрее, без ожидания обхода.
//
//   php tools/indexnow.php            — показать, какие адреса будут отправлены (ничего не отправляет)
//   php tools/indexnow.php --send     — отправить все адреса из sitemap.xml
//   php tools/indexnow.php --send /product?name=sport /review   — отправить выбранные адреса
//
// Ключ — файл <32 hex>.txt в корне сайта (он должен открываться по https://домен/<ключ>.txt).
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . "/../model/bootstrap.php";
require_once __DIR__ . "/../model/shopConfig.php";

$root = dirname(__DIR__);
$keys = array_values(array_filter(scandir($root), function ($file) { return preg_match('/^[a-f0-9]{32}\.txt$/', $file); }));
if (count($keys) !== 1) {
    fwrite(STDERR, "Нужен ровно один файл ключа <32 hex>.txt в корне сайта\n");
    exit(1);
}
$key = substr($keys[0], 0, 32);
$shop = model\ShopConfig::get();
$send = in_array("--send", $argv, true);
$paths = array_values(array_filter(array_slice($argv, 1), function ($arg) { return $arg[0] === "/"; }));

if (count($paths) > 0) {
    $urls = array_map(function ($path) use ($shop) { return $shop->url($path); }, $paths);
} else {
    ob_start();
    require $root . "/views/sitemap.php";
    preg_match_all('~<loc>(.*?)</loc>~', ob_get_clean(), $found);
    $urls = array_map(function ($url) { return html_entity_decode($url, ENT_QUOTES | ENT_XML1, "UTF-8"); }, $found[1]);
}
$host = parse_url($shop->url("/"), PHP_URL_HOST);
$payload = json_encode(array("host" => $host, "key" => $key, "keyLocation" => $shop->url("/" . $key . ".txt"), "urlList" => $urls), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
echo implode("\n", $urls), "\n";
if (!$send) {
    fwrite(STDERR, count($urls) . " адресов; для отправки добавьте --send\n");
    exit(0);
}
$context = stream_context_create(array("http" => array(
    "method" => "POST",
    "header" => "Content-Type: application/json; charset=utf-8\r\n",
    "content" => $payload,
    "ignore_errors" => true,
    "timeout" => 20
)));
$response = file_get_contents("https://yandex.com/indexnow", false, $context);
$headers = function_exists("http_get_last_response_headers") ? http_get_last_response_headers() : ($http_response_header ?? array());
$status = isset($headers[0]) ? $headers[0] : "нет ответа";
fwrite(STDERR, "Яндекс IndexNow: " . $status . "\n" . ($response ? $response . "\n" : ""));
exit(preg_match('~ 20[02] ~', $status) ? 0 : 1);
