<?php
require_once __DIR__ . "/../model/shopConfig.php";
require_once __DIR__ . "/../model/structuredData.php";
require_once __DIR__ . "/../model/util.php";

use model\ShopConfig as ShopConfig;
use model\StructuredData as StructuredData;
use Util as Util;

$shopConfig = ShopConfig::get();
// Страница доступна, только когда владелец включил её в model/shop.json (features.pages).
if (!$shopConfig->pageEnabled("dostavka-i-oplata")) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}
include_once "header/head.php";
include_once "header/logo.php";
$structuredDataNodes = array(StructuredData::breadcrumb(array(
    array("Главная", $shopConfig->url("/")),
    array("Доставка и оплата", NULL)
)));
?>
<nav aria-label="breadcrumb" class="container pl-0">
    <ol class="breadcrumb bg-white">
        <li class="breadcrumb-item"><a href="/">Главная</a></li>
        <li class="breadcrumb-item active" aria-current="page">Доставка и оплата</li>
    </ol>
</nav>
<div class="container my-5">
    <h1 class="h2 text-center mb-4">Доставка и оплата</h1>
    <h2 class="h4 mt-4">Изготовление</h2>
    <p>
        Ледобуры и шнеки изготавливаются под заказ.
        <?php if ($shopConfig->hasLeadTime()) { ?>
            Срок изготовления: <?php echo $shopConfig->leadTimeMin(); ?>–<?php echo $shopConfig->leadTimeMax(); ?> дней.
        <?php } ?>
    </p>
    <h2 class="h4 mt-4">Доставка</h2>
    <p>Доставка осуществляется по всей России и СНГ.</p>
    <?php if ($shopConfig->hasShipping()) { ?>
        <p>
            Стоимость доставки: <?php echo (int) $shopConfig->shippingCost() === 0 ? "бесплатно" : Util::formatPrice($shopConfig->shippingCost()) . " ₽"; ?>.
            Срок доставки: <?php echo $shopConfig->transitMin(); ?>–<?php echo $shopConfig->transitMax(); ?> дней.
        </p>
    <?php } ?>
    <?php if ($shopConfig->pickupEnabled()) { ?>
        <?php $deliveryAddress = $shopConfig->address(); ?>
        <p>Самовывоз: <?php echo htmlspecialchars($deliveryAddress["city"] . ", " . $deliveryAddress["street"], ENT_QUOTES, 'UTF-8'); ?>.</p>
    <?php } ?>
    <h2 class="h4 mt-4">Как заказать и оплатить</h2>
    <p>
        Оформить заказ можно на сайте, по телефону
        <a href="tel:<?php echo htmlspecialchars($shopConfig->phone(), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($shopConfig->phone(), ENT_QUOTES, 'UTF-8'); ?></a>
        или электронной почте
        <a href="mailto:<?php echo htmlspecialchars($shopConfig->email(), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($shopConfig->email(), ENT_QUOTES, 'UTF-8'); ?></a>.
        После заказа с вами свяжутся для уточнения заказа и оплаты.
    </p>
</div>
<?php
include_once "contactsComponent.html";
include_once "footer.html";
?>