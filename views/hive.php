<?php
header('X-Robots-Tag: noindex, nofollow');
require_once __DIR__ . "/../model/adminSession.php";

use model\AdminSession as AdminSession;
use model\ProductService as ProductService;

AdminSession::start();
if (!AdminSession::isLoggedIn()) {
    header('Location: /login');
    exit;
}

if (!isset($productService)) {
    require_once __DIR__ . "/../model/productService.php";
    $productService = new ProductService();
}

function hiveEscape($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

$hiveErrors = array();
$hiveSaved = NULL;
$productName = is_string($_POST["hiveProductName"] ?? NULL) ? $_POST["hiveProductName"] : NULL;
if (!is_null($productName) && !AdminSession::verifyCsrf($_POST["csrf"] ?? NULL)) {
    // Без токена формы ничего не меняем: так чужая страница не сможет отправить форму от имени администратора.
    array_push($hiveErrors, "Форма устарела или отправлена с другой страницы. Откройте админку заново и повторите.");
} elseif (!is_null($productName)) {
    $displayName = isset($_POST["hiveDisplayName-" . $productName]) ? $_POST["hiveDisplayName-" . $productName] : NULL;
    $shortDescription = isset($_POST["hiveShortDescription-" . $productName]) ? $_POST["hiveShortDescription-" . $productName] : NULL;
    $description = isset($_POST["hiveDescription-" . $productName]) ? $_POST["hiveDescription-" . $productName] : NULL;
    $prices = is_array($_POST["hiveConfigPrice-" . $productName] ?? NULL) ? $_POST["hiveConfigPrice-" . $productName] : array();
    $weights = is_array($_POST["hiveConfigWeight-" . $productName] ?? NULL) ? $_POST["hiveConfigWeight-" . $productName] : array();
    $existing = $productService->getProduct($productName);
    if (!is_null($existing)) {
        // Сначала проверяем все значения, и только потом меняем товар и сохраняем.
        $newPrices = array();
        $newWeights = array();
        foreach ($existing->productConfig as $index => $config) {
            $label = $config->toDisplay();
            if (isset($prices[$index])) {
                $price = filter_var(trim($prices[$index]), FILTER_VALIDATE_INT);
                if ($price === false || $price <= 0) {
                    array_push($hiveErrors, "Цена должна быть целым числом больше нуля: " . $label);
                } else {
                    $newPrices[$index] = $price;
                }
            }
            if (isset($weights[$index])) {
                $weight = str_replace(",", ".", trim($weights[$index]));
                if ($weight === "") {
                    $newWeights[$index] = NULL;
                } else if (is_numeric($weight) && (float) $weight > 0) {
                    $newWeights[$index] = (float) $weight;
                } else {
                    array_push($hiveErrors, "Вес должен быть числом больше нуля или пустым: " . $label);
                }
            }
        }
        if (count($hiveErrors) === 0) {
            $existing->displayName = trim(strip_tags($displayName ?? ""));
            $existing->shortDescription = trim(strip_tags($shortDescription ?? ""));
            $existing->description = trim(strip_tags($description ?? ""));
            foreach ($newPrices as $index => $price) {
                $existing->productConfig[$index]->price = $price;
            }
            foreach ($newWeights as $index => $weight) {
                $existing->productConfig[$index]->weightKg = $weight;
            }
            $existing->updatedAt = date("c");
            $hiveSaved = $productService->save() ? $existing->displayName : NULL;
            if (is_null($hiveSaved)) {
                array_push($hiveErrors, "Не удалось сохранить файл product.json");
            }
        }
    }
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
<?php if (count($hiveErrors) > 0) { ?>
    <div class="container mt-3">
        <div class="alert alert-danger" role="alert">
            Изменения не сохранены:
            <ul class="mb-0">
                <?php foreach ($hiveErrors as $hiveError) { ?>
                    <li><?php echo hiveEscape($hiveError); ?></li>
                <?php } ?>
            </ul>
        </div>
    </div>
<?php } else if (!is_null($hiveSaved)) { ?>
    <div class="container mt-3">
        <div class="alert alert-success" role="alert">Сохранено: <?php echo hiveEscape($hiveSaved); ?></div>
    </div>
<?php } ?>
<div class="container d-flex flex-wrap flex-row">
    <?php
    foreach ($productService->products as $product) {
    ?>
        <form class="my-5 w-100" method="POST" id="<?php echo hiveEscape($product->name); ?>">
            <h3 class="text-center p-3"><?php echo hiveEscape($product->displayName); ?></h3>
            <div class="form-row">
                <div class="form-group col-md-4" id="hiveForm-<?php echo hiveEscape($product->name); ?>" method="POST" novalidate>
                    <label for="hiveDisplayName">Заголовок на главной странице</label>
                    <input value="<?php echo hiveEscape($product->displayName); ?>" type="text" class="form-control" id="hiveDisplayName" aria-describedby="hiveDisplayName" name="hiveDisplayName-<?php echo hiveEscape($product->name); ?>">
                </div>
                <div class="form-group col-md-8">
                    <label for="hiveShortDescription">Заголовок на странице товара</label>
                    <input value="<?php echo hiveEscape($product->shortDescription); ?>" type="text" class="form-control" id="hiveShortDescription" aria-describedby="hiveShortDescription" name="hiveShortDescription-<?php echo hiveEscape($product->name); ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="hiveDescription">Описание</label>
                <textarea class="form-control" id="hiveDescription" rows="6" name="hiveDescription-<?php echo hiveEscape($product->name); ?>"><?php echo hiveEscape($product->description); ?></textarea>
                <small id="hiveDescriptionHelp" class="form-text text-muted">Каждую характеристику вводить в отдельную строку</small>
            </div>
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th scope="col">Диаметр</th>
                        <th scope="col">Модификация</th>
                        <th scope="col">Цена, ₽</th>
                        <th scope="col">Вес, кг</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($product->productConfig as $index => $config) { ?>
                        <tr>
                            <td class="align-middle"><?php echo hiveEscape($config->diameter); ?> мм</td>
                            <td class="align-middle"><?php echo hiveEscape($config->mode); ?></td>
                            <td><input type="number" min="1" step="1" required class="form-control form-control-sm" value="<?php echo hiveEscape($config->price); ?>" name="hiveConfigPrice-<?php echo hiveEscape($product->name); ?>[<?php echo $index; ?>]"></td>
                            <td><input type="text" inputmode="decimal" class="form-control form-control-sm" value="<?php echo hiveEscape($config->weightKg); ?>" name="hiveConfigWeight-<?php echo hiveEscape($product->name); ?>[<?php echo $index; ?>]"></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <input type="hidden" name="hiveProductName" value="<?php echo hiveEscape($product->name); ?>" />
            <?php echo AdminSession::csrfField(); ?>
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="/hive" class="btn btn-secondary">Отменить</a>
            <a href="/product?name=<?php echo hiveEscape($product->name); ?>" class="btn btn-info">Посмотреть</a>
        </form>
    <?php
    } ?>
</div>
<?php
include_once "footer.html";
?>
