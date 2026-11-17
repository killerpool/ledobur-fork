<?php
require_once __DIR__ . "/../model/productService.php";
require_once __DIR__ . "/../model/shopConfig.php";
require_once __DIR__ . "/../model/util.php";

use model\Product as Product;
use model\ProductService as ProductService;
use model\ShopConfig as ShopConfig;
use Util as Util;

$productService = new ProductService();
$shop = ShopConfig::get();

header("Content-Type: application/xml; charset=utf-8");
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<yml_catalog date="<?php echo date("Y-m-d\TH:iP", $productService->getUpdatedAt()); ?>">
    <shop>
        <name><?php echo Util::xml($shop->brand()); ?></name>
        <company><?php echo Util::xml($shop->legalName()); ?></company>
        <url><?php echo Util::xml($shop->url("/")); ?></url>
        <currencies>
            <currency id="RUR" rate="1"/>
        </currencies>
        <categories>
<?php foreach (Product::CATEGORIES as $category) { ?>
            <category id="<?php echo $category[0]; ?>"<?php echo is_null($category[1]) ? "" : ' parentId="' . $category[1] . '"'; ?>><?php echo Util::xml($category[2]); ?></category>
<?php } ?>
        </categories>
<?php if ($shop->hasShipping() && $shop->hasLeadTime()) { ?>
        <delivery-options>
            <option cost="<?php echo (int) $shop->shippingCost(); ?>" days="<?php echo $shop->leadTimeMin() + $shop->transitMin(); ?>-<?php echo $shop->leadTimeMax() + $shop->transitMax(); ?>"/>
        </delivery-options>
<?php } ?>
<?php if ($shop->pickupEnabled() && $shop->hasLeadTime()) { ?>
        <pickup-options>
            <option cost="<?php echo (int) $shop->pickupCost(); ?>" days="<?php echo $shop->leadTimeMin(); ?>-<?php echo $shop->leadTimeMax(); ?>"/>
        </pickup-options>
<?php } ?>
        <offers>
<?php
foreach ($productService->products as $product) {
    // Товар с неизвестной подкатегорией в фид не попадает: без категории Яндекс отклонит весь файл.
    if (is_null($product->getYmlCategoryId())) {
        error_log("feedYml: unknown subcategory of " . $product->name);
        continue;
    }
    $description = str_replace("]]>", "]]]]><![CDATA[>", mb_substr($product->getCleanDescription(3), 0, 3000));
    foreach ($product->productConfig as $config) {
        $url = $shop->url($product->getUrlPath($config)) . "&utm_source=yandex_products&utm_medium=feed";
        $salesNotes = $shop->hasLeadTime()
            ? "Изготовление " . $shop->leadTimeMin() . "–" . $shop->leadTimeMax() . " дн. Оплата после подтверждения"
            : "Изготовление под заказ";
?>
            <offer id="<?php echo Util::xml($config->sku); ?>" available="true">
                <name><?php echo Util::xml($config->variantName($product)); ?></name>
                <vendor><?php echo Util::xml($shop->brand()); ?></vendor>
                <vendorCode><?php echo Util::xml($config->sku); ?></vendorCode>
                <url><?php echo Util::xml($url); ?></url>
                <price><?php echo (int) $config->price; ?></price>
                <currencyId>RUR</currencyId>
                <categoryId><?php echo $product->getYmlCategoryId(); ?></categoryId>
                <picture><?php echo Util::xml($shop->url($product->getImagePath())); ?></picture>
                <description><![CDATA[<?php echo $description; ?>]]></description>
                <sales_notes><?php echo Util::xml(mb_substr($salesNotes, 0, 50)); ?></sales_notes>
                <country_of_origin>Россия</country_of_origin>
<?php if (is_numeric($config->weightKg)) { ?>
                <weight><?php echo (float) $config->weightKg; ?></weight>
<?php } ?>
<?php if ($product->hasHoleDiameter()) { ?>
                <param name="Диаметр лунки" unit="мм"><?php echo (int) $config->diameter; ?></param>
<?php } ?>
<?php if (!$config->isBase() && !Util::strictEmpty($config->mode)) { ?>
                <param name="Модификация"><?php echo Util::xml(Util::cleanText($config->mode)); ?></param>
<?php } ?>
<?php if (!is_null($config->getDimensions())) { ?>
                <param name="Размеры"><?php echo Util::xml($config->getDimensions()); ?></param>
<?php } ?>
                <param name="Материал">Титановый сплав</param>
<?php if (!is_null($product->getSpec("augerLengthMm"))) { ?>
                <param name="Длина шнековой части" unit="мм"><?php echo (int) $product->getSpec("augerLengthMm"); ?></param>
<?php } ?>
<?php if (!is_null($product->getSpec("flightLengthMm"))) { ?>
                <param name="Длина навивки шнека" unit="мм"><?php echo (int) $product->getSpec("flightLengthMm"); ?></param>
<?php } ?>
<?php if (!is_null($product->getSpec("knives"))) { ?>
                <param name="Ножи"><?php echo Util::xml($product->getSpec("knives")); ?></param>
<?php } ?>
<?php if (is_numeric($config->weightKg)) { ?>
                <param name="Масса" unit="кг"><?php echo (float) $config->weightKg; ?></param>
<?php } ?>
            </offer>
<?php
    }
}
?>
        </offers>
    </shop>
</yml_catalog>
