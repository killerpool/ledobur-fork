<?php
session_start();
if (!isset($_SESSION['login'])) {
    header('LOCATION:login');
    die();
}

use model\ProductService as ProductService;

if (!isset($productService)) {
    require_once __DIR__ . "/../model/productService.php";
    $productService = new ProductService();
}

function strictEmpty($var)
{
    $var = trim($var);
    return isset($var) === true && $var === '';
}

$productName = isset($_POST["hiveProductName"]) ? $_POST["hiveProductName"] : NULL;
if (!is_null($productName)) {
    $displayName = isset($_POST["hiveDisplayName-" . $productName]) ? $_POST["hiveDisplayName-" . $productName] : NULL;
    $shortDescription = isset($_POST["hiveShortDescription-" . $productName]) ? $_POST["hiveShortDescription-" . $productName] : NULL;
    $price = isset($_POST["hivePrice-" . $productName]) ? $_POST["hivePrice-" . $productName] : NULL;
    $description = isset($_POST["hiveDescription-" . $productName]) ? $_POST["hiveDescription-" . $productName] : NULL;
    $existing = $productService->getProduct($productName);
    if (!is_null($existing)) {
        $existing->displayName = filter_var($displayName, FILTER_SANITIZE_STRING);
        $existing->shortDescription = filter_var($shortDescription, FILTER_SANITIZE_STRING);
        $existing->price = filter_var($price, FILTER_SANITIZE_NUMBER_INT);
        $existing->description = filter_var($description, FILTER_SANITIZE_STRING);
    }
    $productService->save();
}

include_once "header/head.php";
?>
<div class="container">
    <h2 class="text-center p-3">Администрация</h2>
</div>

<div class="d-flex flex-row justify-content-center flex-wrap">
    <a href="/" class="btn btn-info mx-2">На сайт</a>
    <a href="logout" class="btn btn-info mx-2">Выйти</a>
</div>
<div class="container d-flex flex-wrap flex-row">
    <?php
    foreach ($productService->products as $product) {
    ?>
        <form class="my-5 w-100" method="POST" id="<?php echo $product->name; ?>">
            <h3 class="text-center p-3"><?php echo $product->displayName; ?></h3>
            <div class="form-row">
                <div class="form-group col-md-4" id="hiveForm-<?php echo $product->name; ?>" method="POST" novalidate>
                    <label for="hiveDisplayName">Заголовок на главной странице</label>
                    <input value="<?php echo $product->displayName; ?>" type="text" class="form-control" id="hiveDisplayName" aria-describedby="hiveDisplayName" name="hiveDisplayName-<?php echo $product->name; ?>">
                </div>
                <div class="form-group col-md-6">
                    <label for="hiveShortDescription">Заголовок на странице товара</label>
                    <input value="<?php echo $product->shortDescription; ?>" type="text" class="form-control" id="hiveShortDescription" aria-describedby="hiveShortDescription" name="hiveShortDescription-<?php echo $product->name; ?>">
                </div>
                <div class="form-group col-md-2">
                    <label for="hivePrice">Цена</label>
                    <input value="<?php echo $product->price; ?>" type="text" class="form-control" id="hivePrice" aria-describedby="hivePrice" name="hivePrice-<?php echo $product->name; ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="hiveDescription">Описание</label>
                <textarea class="form-control" id="hiveDescription" rows="6" name="hiveDescription-<?php echo $product->name; ?>"><?php echo $product->description; ?></textarea>
                <small id="hiveDescriptionHelp" class="form-text text-muted">Каждую характеристику вводить в отдельную строку</small>
            </div>
            <input type="hidden" name="hiveProductName" value="<?php echo $product->name; ?>" />
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="/hive" class="btn btn-secondary">Отменить</a>
            <a href="/product?name=<?php echo $product->name; ?>" class="btn btn-info">Посмотреть</a>
        </form>
    <?php
    } ?>
</div>
<?php
include_once "footer.html";
?>