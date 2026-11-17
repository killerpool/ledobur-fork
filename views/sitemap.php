<?php
require_once __DIR__ . "/../model/productService.php";
require_once __DIR__ . "/../model/shopConfig.php";

use model\ProductService as ProductService;
use model\ShopConfig as ShopConfig;

$productService = new ProductService();
$shop = ShopConfig::get();

function sitemapEscape($text)
{
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$productsTime = $productService->getUpdatedAt();
$urls = array(
    array($shop->url("/"), $productsTime),
    array($shop->url("/product"), $productsTime)
);
foreach ($productService->products as $product) {
    array_push($urls, array($shop->url($product->getUrlPath()), $productService->getUpdatedAt($product)));
}
array_push($urls, array($shop->url("/review"), filemtime(__DIR__ . "/../model/review.json")));
array_push($urls, array($shop->url("/video"), filemtime(__DIR__ . "/../model/video.json")));
$trustPages = array(
    "dostavka-i-oplata" => "pageDelivery.php",
    "o-kompanii" => "pageAbout.php"
);
foreach ($trustPages as $slug => $file) {
    if ($shop->pageEnabled($slug)) {
        array_push($urls, array($shop->url("/" . $slug . "/"), max(filemtime(__DIR__ . "/" . $file), filemtime(__DIR__ . "/../model/shop.json"))));
    }
}

header("Content-Type: application/xml; charset=utf-8");
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url) { ?>
    <url>
        <loc><?php echo sitemapEscape($url[0]); ?></loc>
        <lastmod><?php echo date("c", $url[1]); ?></lastmod>
    </url>
<?php } ?>
</urlset>
