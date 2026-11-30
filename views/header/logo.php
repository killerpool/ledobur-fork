<?php
// Шапка сайта: одна разметка на все ширины экрана.
// ≥992px: логотип, меню, телефон и кнопка каталога; меньше — логотип, кнопка звонка и меню-«гамбургер».
require_once __DIR__ . "/../../model/ui.php";
require_once __DIR__ . "/../../model/shopConfig.php";

$headerShop = model\ShopConfig::get();
$headerPath = strtok($_SERVER["REQUEST_URI"] ?? "/", "?");
$headerPhone = $headerShop->phone();
$headerEmail = $headerShop->email();
$headerNav = ui_nav_links();
?>
<a class="skip-link" href="#main">Перейти к содержанию</a>
<div class="topbar d-none d-lg-block">
    <div class="container topbar__inner">
        <ul class="topbar__usp">
            <li><?php echo ui_icon("award"); ?> <?php echo isset($productService) ? Util::declOfNum($productService->countAugerProducts(), array("%d модель", "%d модели", "%d моделей")) . " титановых ледобуров и шнеков" : "Титановые ледобуры и шнеки"; ?></li>
            <li><?php echo ui_icon("factory"); ?> 25 лет на рынке</li>
            <li><?php echo ui_icon("truck"); ?> Доставка по всей России и СНГ</li>
        </ul>
        <a class="topbar__contact" href="tel:<?php echo ui_e($headerPhone); ?>"><?php echo ui_icon("phone"); ?> <?php echo ui_e(ui_phone($headerPhone)); ?></a>
    </div>
</div>
<header class="site-header" id="siteHeader">
    <div class="container site-header__inner">
        <a class="logo" href="/" aria-label="<?php echo ui_e($headerShop->brand()); ?> — на главную">
            <span class="logo__mark"><?php echo ui_e($headerShop->brand()); ?></span>
            <span class="logo__tag d-none d-sm-block">Титановые ледобуры<br>от производителя</span>
        </a>
        <nav class="main-nav d-none d-lg-block" aria-label="Основное меню">
            <ul>
                <?php foreach ($headerNav as $navHref => $navLabel) { ?>
                    <li><a href="<?php echo $navHref; ?>"<?php echo rtrim($headerPath, "/") === rtrim($navHref, "/") ? ' aria-current="page"' : ""; ?>><?php echo $navLabel; ?></a></li>
                <?php } ?>
            </ul>
        </nav>
        <div class="site-header__actions">
            <?php if (isset($editProductName)) { ?>
                <a class="btn btn-ghost btn-sm d-none d-md-inline-flex" href="/hive<?php echo $editProductName === "" ? "" : "#" . ui_e(rawurlencode($editProductName)); ?>"><?php echo ui_icon("pencil"); ?> Редактировать</a>
            <?php } ?>
            <a class="header-contact d-none d-lg-flex" href="mailto:<?php echo ui_e($headerEmail); ?>">
                <?php echo ui_icon("mail"); ?>
                <span><strong><?php echo ui_e($headerEmail); ?></strong><small>Заказ и консультация</small></span>
            </a>
            <a class="icon-btn d-lg-none" href="mailto:<?php echo ui_e($headerEmail); ?>" aria-label="Написать на <?php echo ui_e($headerEmail); ?>"><?php echo ui_icon("mail"); ?></a>
            <a class="icon-btn d-lg-none" href="tel:<?php echo ui_e($headerPhone); ?>" aria-label="Позвонить <?php echo ui_e(ui_phone($headerPhone)); ?>"><?php echo ui_icon("phone"); ?></a>
            <button class="icon-btn d-lg-none collapsed" type="button" data-toggle="collapse" data-target="#mobileNav" aria-controls="mobileNav" aria-expanded="false" aria-label="Меню">
                <?php echo ui_icon("menu", "icon-open"); ?><?php echo ui_icon("x", "icon-close"); ?>
            </button>
        </div>
    </div>
    <div class="collapse mobile-nav d-lg-none" id="mobileNav">
        <nav class="container" aria-label="Меню">
            <ul class="mobile-nav__links">
                <li><a href="/"<?php echo $headerPath === "/" ? ' aria-current="page"' : ""; ?>>Главная <?php echo ui_icon("chevron-right"); ?></a></li>
                <?php foreach ($headerNav as $navHref => $navLabel) { ?>
                    <li><a href="<?php echo $navHref; ?>"<?php echo rtrim($headerPath, "/") === rtrim($navHref, "/") ? ' aria-current="page"' : ""; ?>><?php echo $navLabel; ?> <?php echo ui_icon("chevron-right"); ?></a></li>
                <?php } ?>
            </ul>
            <div class="mobile-nav__contacts">
                <a class="btn btn-primary btn-block" href="mailto:<?php echo ui_e($headerEmail); ?>"><?php echo ui_icon("mail"); ?> <?php echo ui_e($headerEmail); ?></a>
                <a class="btn btn-outline-primary btn-block" href="tel:<?php echo ui_e($headerPhone); ?>"><?php echo ui_icon("phone"); ?> <?php echo ui_e(ui_phone($headerPhone)); ?></a>
            </div>
        </nav>
    </div>
</header>
<main id="main">
