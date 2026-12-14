<?php
require_once __DIR__ . "/../model/shopConfig.php";
require_once __DIR__ . "/../model/structuredData.php";
require_once __DIR__ . "/../model/util.php";

use model\ShopConfig as ShopConfig;
use model\StructuredData as StructuredData;
use Util as Util;

$shopConfig = ShopConfig::get();
// Страница доступна, только когда владелец включил её в model/shop.json (features.pages).
if (!$shopConfig->pageEnabled("o-kompanii")) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}
include_once "header/head.php";
include_once "header/logo.php";
$structuredDataNodes = array(StructuredData::breadcrumb(array(
    array("Главная", $shopConfig->url("/")),
    array("О компании", NULL)
)));
$aboutUrl = $shopConfig->url("/o-kompanii/");
array_push($structuredDataNodes, array(
    "@type" => "AboutPage",
    "@id" => $aboutUrl . "#page",
    "url" => $aboutUrl,
    "name" => "О компании " . $shopConfig->legalName(),
    "about" => array("@id" => $shopConfig->url("/#org"))
));
$aboutAddress = $shopConfig->address();
?>
<nav aria-label="breadcrumb" class="container pl-0">
    <ol class="breadcrumb bg-white">
        <li class="breadcrumb-item"><a href="/">Главная</a></li>
        <li class="breadcrumb-item active" aria-current="page">О компании</li>
    </ol>
</nav>
<div class="container my-5">
    <h1 class="h2 text-center mb-4">О компании <?php echo htmlspecialchars($shopConfig->legalName(), ENT_QUOTES, 'UTF-8'); ?></h1>
    <?php $companyHistoryCollapsible = false; include "companyHistory.php"; ?>
    <h2 class="h4 mt-5">Реквизиты</h2>
    <dl class="row">
        <dt class="col-sm-3">Организация</dt>
        <dd class="col-sm-9"><?php echo htmlspecialchars($shopConfig->legalName(), ENT_QUOTES, 'UTF-8'); ?></dd>
        <?php if (!Util::strictEmpty($shopConfig->director())) { ?>
            <dt class="col-sm-3">Генеральный директор</dt>
            <dd class="col-sm-9"><?php echo htmlspecialchars($shopConfig->director(), ENT_QUOTES, 'UTF-8'); ?></dd>
        <?php } ?>
        <?php if (!Util::strictEmpty($shopConfig->inn())) { ?>
            <dt class="col-sm-3">ИНН</dt>
            <dd class="col-sm-9"><?php echo htmlspecialchars($shopConfig->inn(), ENT_QUOTES, 'UTF-8'); ?></dd>
        <?php } ?>
        <?php if (!Util::strictEmpty($shopConfig->ogrn())) { ?>
            <dt class="col-sm-3">ОГРН</dt>
            <dd class="col-sm-9"><?php echo htmlspecialchars($shopConfig->ogrn(), ENT_QUOTES, 'UTF-8'); ?></dd>
        <?php } ?>
        <dt class="col-sm-3">Адрес</dt>
        <dd class="col-sm-9"><?php echo htmlspecialchars($aboutAddress["postalCode"] . ", " . $aboutAddress["city"] . ", " . $aboutAddress["street"], ENT_QUOTES, 'UTF-8'); ?></dd>
        <dt class="col-sm-3">Телефон</dt>
        <dd class="col-sm-9"><a href="tel:<?php echo htmlspecialchars($shopConfig->phone(), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($shopConfig->phone(), ENT_QUOTES, 'UTF-8'); ?></a></dd>
        <dt class="col-sm-3">Электронная почта</dt>
        <dd class="col-sm-9"><a href="mailto:<?php echo htmlspecialchars($shopConfig->email(), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($shopConfig->email(), ENT_QUOTES, 'UTF-8'); ?></a></dd>
    </dl>
</div>
<?php
include_once "contactsComponent.html";
include_once "footer.html";
?>