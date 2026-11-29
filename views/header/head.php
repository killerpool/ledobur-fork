<?php
require_once __DIR__ . "/../../model/adminSession.php";
require_once __DIR__ . "/../../model/productService.php";
require_once __DIR__ . "/../../model/reviewService.php";
require_once __DIR__ . "/../../model/seoMeta.php";
require_once __DIR__ . "/../../model/shopConfig.php";

use model\ProductService as ProductService;
use model\ReviewService as ReviewService;
use model\SeoMeta as SeoMeta;
use model\ShopConfig as ShopConfig;

// Сессию открываем только тем, у кого она уже есть (администратор): публичные страницы не выдают куку каждому.
model\AdminSession::resume();
if (!isset($productService)) {
    $productService = new ProductService();
}
if (!isset($reviewService)) {
    $reviewService = new ReviewService($productService);
}
$shopConfig = ShopConfig::get();
// Имя товара для ссылки «Редактировать» (только у администратора); NULL, если ссылку показывать не нужно.
$editProductName = model\AdminSession::isLoggedIn() ? (Util::queryParam("name") ?? "") : NULL;
$pageMeta = SeoMeta::forRequest($productService, $reviewService);
$isHomePage = strtok($_SERVER["REQUEST_URI"] ?? "/", "?") === "/";
if (!function_exists("seoEscape")) {
    function seoEscape($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!doctype html>
<html lang="ru">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="yandex-verification" content="a49cecc8c70f7957" />
    <title><?php echo seoEscape($pageMeta->title); ?></title>
    <?php if (!empty($pageMeta->description)) { ?>
    <meta name="description" content="<?php echo seoEscape($pageMeta->description); ?>">
    <?php } ?>
    <?php if (!empty($pageMeta->canonical)) { ?>
    <link rel="canonical" href="<?php echo seoEscape($pageMeta->canonical); ?>">
    <?php } ?>
    <?php if ($pageMeta->robots !== "index, follow") { ?>
    <meta name="robots" content="<?php echo seoEscape($pageMeta->robots); ?>">
    <?php } ?>
    <?php if (!empty($pageMeta->canonical)) { ?>
    <meta property="og:type" content="<?php echo seoEscape($pageMeta->ogType); ?>">
    <meta property="og:title" content="<?php echo seoEscape($pageMeta->title); ?>">
    <?php if (!empty($pageMeta->description)) { ?>
    <meta property="og:description" content="<?php echo seoEscape($pageMeta->description); ?>">
    <?php } ?>
    <meta property="og:url" content="<?php echo seoEscape($pageMeta->canonical); ?>">
    <?php if (!empty($pageMeta->ogImage)) { ?>
    <meta property="og:image" content="<?php echo seoEscape($pageMeta->ogImage); ?>">
    <?php } ?>
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?php echo seoEscape($shopConfig->siteName()); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <?php } ?>
    <?php if ($isHomePage) { /* Большой баннер виден только с 768px (d-md-flex), телефону он не нужен. */ ?>
    <link rel="preload" as="image" href="/images/header-bur.webp" type="image/webp" media="(min-width: 768px)" fetchpriority="high">
    <!-- На телефоне первым видно видео «Оцените наше качество»: его постер нужен сразу. -->
    <link rel="preload" as="image" href="/images/bur-cover.webp" type="image/webp" media="(max-width: 767px)" fetchpriority="high">
    <?php } ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600&family=Oswald&family=Rubik+Mono+One&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/static/swiper.min.css">
    <link rel="stylesheet" href="/static/plyr.css">
    <link rel="stylesheet" href="/static/styles.css?v=20261129c">
    <link rel="icon" href="/images/favicon/favicon-32.png" sizes="32x32">
    <link rel="icon" href="/images/favicon/favicon-192.png" sizes="192x192">
    <link rel="apple-touch-icon" href="/images/favicon/favicon-180.png">
    <meta name="msapplication-TileImage" content="/images/favicon/favicon-270.png">
    <script type="module" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule="" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.js"></script>
</head>

<body>