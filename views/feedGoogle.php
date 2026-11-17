<?php
require_once __DIR__ . "/../model/productService.php";
require_once __DIR__ . "/../model/shopConfig.php";
require_once __DIR__ . "/../model/util.php";

use model\ProductService as ProductService;
use model\ShopConfig as ShopConfig;
use Util as Util;

$productService = new ProductService();
$shop = ShopConfig::get();

function googleDetail($name, $value)
{
    return '<g:product_detail><g:section_name>Характеристики</g:section_name><g:attribute_name>' . Util::xml($name)
        . '</g:attribute_name><g:attribute_value>' . Util::xml($value) . '</g:attribute_value></g:product_detail>';
}

header("Content-Type: application/xml; charset=utf-8");
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
    <channel>
        <title><?php echo Util::xml($shop->siteName()); ?></title>
        <link><?php echo Util::xml($shop->url("/")); ?></link>
        <description><?php echo Util::xml("Титановые ледобуры и шнеки от производителя " . $shop->legalName()); ?></description>
<?php
foreach ($productService->products as $product) {
    $description = mb_substr($product->getCleanDescription(), 0, 5000);
    $productType = $product->getCategoryLabel();
    if ($product->getSubcategoryLabel() !== "") {
        $productType .= " > " . $product->getSubcategoryLabel() . " > " . Util::cleanText($product->displayName);
    }
    foreach ($product->productConfig as $config) {
        $link = $shop->url($product->getUrlPath($config)) . "&utm_source=google&utm_medium=free_listing";
        $size = count($product->productConfig) > 1 ? $config->sizeLabel($product) : NULL;
?>
        <item>
            <g:id><?php echo Util::xml($config->sku); ?></g:id>
<?php if (count($product->productConfig) > 1) { ?>
            <g:item_group_id><?php echo Util::xml($product->code); ?></g:item_group_id>
<?php } ?>
            <g:title><?php echo Util::xml(mb_substr($config->variantName($product), 0, 150)); ?></g:title>
            <g:description><?php echo Util::xml($description); ?></g:description>
            <g:link><?php echo Util::xml($link); ?></g:link>
            <g:image_link><?php echo Util::xml($shop->url($product->getImagePath())); ?></g:image_link>
            <g:availability>in_stock</g:availability>
            <g:price><?php echo (int) $config->price; ?>.00 RUB</g:price>
            <g:brand><?php echo Util::xml($shop->brand()); ?></g:brand>
            <g:mpn><?php echo Util::xml($config->sku); ?></g:mpn>
            <g:condition>new</g:condition>
<?php if (!is_null($size)) { ?>
            <g:size><?php echo Util::xml($size); ?></g:size>
<?php } ?>
            <g:material>титан</g:material>
            <g:product_type><?php echo Util::xml($productType); ?></g:product_type>
<?php if (!is_null($shop->googleProductCategory())) { ?>
            <g:google_product_category><?php echo Util::xml($shop->googleProductCategory()); ?></g:google_product_category>
<?php } ?>
<?php if ($product->hasHoleDiameter()) { ?>
            <?php echo googleDetail("Диаметр лунки", $config->diameter . " мм"), "\n"; ?>
<?php } ?>
<?php if (!is_null($config->getDimensions())) { ?>
            <?php echo googleDetail("Размеры", $config->getDimensions()), "\n"; ?>
<?php } ?>
<?php if (!is_null($product->getSpec("augerLengthMm"))) { ?>
            <?php echo googleDetail("Длина шнековой части", $product->getSpec("augerLengthMm") . " мм"), "\n"; ?>
<?php } ?>
<?php if (!is_null($product->getSpec("flightLengthMm"))) { ?>
            <?php echo googleDetail("Длина навивки шнека", $product->getSpec("flightLengthMm") . " мм"), "\n"; ?>
<?php } ?>
<?php if (!is_null($product->getSpec("knives"))) { ?>
            <?php echo googleDetail("Ножи", $product->getSpec("knives")), "\n"; ?>
<?php } ?>
<?php if (is_numeric($config->weightKg)) { ?>
            <g:shipping_weight><?php echo (float) $config->weightKg; ?> kg</g:shipping_weight>
<?php } ?>
<?php if ($shop->hasLeadTime()) { ?>
            <g:min_handling_time><?php echo (int) $shop->leadTimeMin(); ?></g:min_handling_time>
            <g:max_handling_time><?php echo (int) $shop->leadTimeMax(); ?></g:max_handling_time>
<?php } ?>
        </item>
<?php
    }
}
?>
    </channel>
</rss>
