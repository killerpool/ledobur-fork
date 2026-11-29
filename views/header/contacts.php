<?php
require_once __DIR__ . "/../../model/shopConfig.php";

$contactShop = model\ShopConfig::get();
// Ссылка «Редактировать» только у вошедшего администратора; $editProductName задаёт head.php.
?>
<div class="container d-flex justify-content-start flex-wrap mb-2 py-2">
    <a class="nounderline text-primary" href="/">
        <span class="h1 d-block my-3 mr-5 align-self-center logo-title"><?php echo htmlspecialchars($contactShop->brand(), ENT_QUOTES, 'UTF-8'); ?></span>
    </a>
    <div class="d-flex flex-wrap">
        <div class="mx-2 d-flex align-self-center">
            <ion-icon name="call-outline" size="large" class="align-self-center pr-3 py-md-2 text-primary"></ion-icon>
            <a href="tel:<?php echo htmlspecialchars($contactShop->phone(), ENT_QUOTES, 'UTF-8'); ?>" class="align-self-center p-1 text-dark font-weight-bold"><?php echo htmlspecialchars($contactShop->phone(), ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
        <div class="mx-2 d-flex align-self-center">
            <ion-icon name="mail-open-outline" size="large" class="align-self-center pr-3 py-md-2 text-primary"></ion-icon>
            <a href="mailto:<?php echo htmlspecialchars($contactShop->email(), ENT_QUOTES, 'UTF-8'); ?>" class="align-self-center p-1 text-dark font-weight-bold"><?php echo htmlspecialchars($contactShop->email(), ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
        <?php if (isset($editProductName)) {  ?>
            <div class="mx-2 d-flex align-self-center">
                <ion-icon name="lock-open-outline" size="large" class="align-self-center pr-3 py-md-2 text-primary"></ion-icon>
                <a href="/hive<?php echo $editProductName === "" ? "" : "#" . htmlspecialchars(rawurlencode($editProductName), ENT_QUOTES, 'UTF-8'); ?>" class="align-self-center p-1 text-dark font-weight-bold">Редактировать</a>
            </div>
        <?php }  ?>
    </div>
</div>