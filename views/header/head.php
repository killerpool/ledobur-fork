<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="yandex-verification" content="a49cecc8c70f7957" />
    <?php
    require_once __DIR__ . "/../../model/productService.php";
    require_once __DIR__ . "/../../model/reviewService.php";
    require_once __DIR__ . "/../../model/pageMeta.php";
    require_once __DIR__ . "/../../model/util.php";

    use model\ProductService as ProductService;
    use model\PageMeta as PageMeta;
    use Util as Util;

    $productService = new ProductService();
    $pageName = $_SERVER["REQUEST_URI"];
    $pageMeta = new PageMeta('Ледобуры из титана', 'ООО "Титан-М", г. Ижевск. Официальный сайт. Ледобуры из титана Ильяса Мусеева производятся уже более 25 лет, модельный ряд составляет 15 разновидностей титановых ледобуров, доставка осуществляется по всей России и СНГ. Предприятие постоянно находится на связи с рыбаками, которые с удовольствием тестируют полученные изделия, делятся опытом эксплуатации, дают отзывы и предложения, и мы с учетом этого постоянно совершенствуем свою продукцию.');
    if (Util::startsWith($pageName, "/product?name=")) {
        $pageMeta = $productService->getPageMeta();
    } else if (Util::startsWith($pageName, "/review")) {
        $pageMeta = new PageMeta('Отзывы покупателей о титановых ледобурах Ильяса Мусеева', 'Более 70 отзывов покупателей на титановые ледобуры Ильяса Мусеева (ООО "Титан-М").');
    } else if (Util::startsWith($pageName, "/video")) {
        $pageMeta = new PageMeta('Видео титановых ледобуров опубликованные покупателями', 'Видео, которое сняли покупатели, пользующиеся титановыми ледобурами Ильяса Мусеева (ООО "Титан-М").');
    }
    ?>
    <title>ООО "Титан-М" - <?php echo $pageMeta->title; ?></title>
    <meta name="description" content="<?php echo $pageMeta->description; ?>">
    <link rel="preload" as="image" href="../images/header-bur.webp" fetchpriority="high">
    <link rel="preload" as="image" href="../images/bur-cover.jpg" fetchpriority="high">
    <link rel="preload" as="image" href="../images/schneck-cover.jpg" fetchpriority="high">
    <script src="/js/lqip-posters.js" defer></script>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600&family=Oswald&family=Rubik+Mono+One&display=swap" rel="stylesheet" async>
    <link rel="stylesheet" href="../static/swiper.min.css" async>
    <link rel="stylesheet" href="../static/plyr.css" async>
    <link rel="stylesheet" href="../static/styles.css">
    <link rel="icon" href="../../images/favicon/favicon-32.png" sizes="32x32">
    <link rel="icon" href="../../images/favicon/favicon-192.png" sizes="192x192">
    <link rel="apple-touch-icon" href="../../images/favicon/favicon-180.png">
    <meta name="msapplication-TileImage" content="../../images/favicon/favicon-270.png">
    <script type="module" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule="" src="https://unpkg.com/ionicons@5.0.0/dist/ionicons/ionicons.js"></script>
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=UA-162528404-1"></script>
</head>

<body>