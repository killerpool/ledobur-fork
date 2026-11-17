<!-- <?php
$editProductName = isset($_SESSION['login']) ? true : NULL;
$request_par = explode("&", $_SERVER["QUERY_STRING"]);
foreach ($request_par as $param) {
    $paramParts = explode("=", $param);
    if (count($paramParts) > 1 && $paramParts[0] === "name") {
        $editProductName = isset($_SESSION['login']) ? $paramParts[1] : NULL;
        break;
    }
}
?> -->
<div class="container d-flex justify-content-start flex-wrap mb-2 py-2">
    <a class="nounderline text-primary" href="/">
        <h1 class="my-3 mr-5 align-self-center logo-title">Титан-М</h1>
    </a>
    <div class="d-flex flex-wrap">
        <div class="mx-2 d-flex align-self-center">
            <ion-icon name="call-outline" size="large" class="align-self-center pr-3 py-2 text-primary"></ion-icon>
            <a href="tel:+79128571728" class="align-self-center p-1 text-dark font-weight-bold">+79128571728</a>
        </div>
        <div class="mx-2 d-flex align-self-center">
            <ion-icon name="mail-open-outline" size="large" class="align-self-center pr-3 py-2 text-primary"></ion-icon>
            <a href="mailto:imuseev@mail.ru" class="align-self-center p-1 text-dark font-weight-bold">imuseev@mail.ru</a>
        </div>
        <?php if (isset($editProductName)) {  ?>
            <div class="mx-2 d-flex align-self-center">
                <ion-icon name="lock-open-outline" size="large" class="align-self-center pr-3 py-2 text-primary"></ion-icon>
                <a href="hive#<?php echo $editProductName; ?>" class="align-self-center p-1 text-dark font-weight-bold">Редактировать</a>
            </div>
        <?php }  ?>
    </div>
</div>