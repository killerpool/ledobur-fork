<?php

require_once __DIR__ . "/../../model/seoMeta.php";

use model\ProductService;
use model\ReviewService;
use model\SeoMeta;
use model\ShopConfig;

class SeoMetaTest extends TestCase
{

    protected function setUp()
    {
        ShopConfig::override(ShopConfig::fromArray(array(
            "baseUrl" => "https://example.test",
            "brand" => "Бренд",
            "siteName" => "Сайт",
            "legalName" => "ООО «Бренд»",
            "address" => array("city" => "Ижевск"),
            "leadTimeDays" => array("min" => 10, "max" => 20),
            "features" => array("pages" => array("o-kompanii" => true, "dostavka-i-oplata" => true))
        )));
        $_GET = array();
        http_response_code(200);
    }

    protected function tearDown()
    {
        ShopConfig::override(NULL);
        http_response_code(200);
        unset($_SERVER["REQUEST_URI"]);
    }

    private function meta($uri)
    {
        $_SERVER["REQUEST_URI"] = $uri;
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $_GET);
        $products = new ProductService($this->fixture("products.json"));
        return SeoMeta::forRequest($products, new ReviewService($products, $this->fixture("reviews.json")));
    }

    public function testHome()
    {
        $meta = $this->meta("/");
        $this->assertContains("Титановые ледобуры Мусеева от производителя", $meta->title);
        $this->assertContains("2 моделей", $meta->description);
        $this->assertContains("диаметр от 110 до 150 мм", $meta->description);
        $this->assertContains("цены от 8 000 ₽", $meta->description);
        $this->assertSame("https://example.test/", $meta->canonical);
        $this->assertSame("index, follow", $meta->robots);
    }

    public function testCatalog()
    {
        $meta = $this->meta("/product");
        $this->assertContains("Каталог титановых ледобуров", $meta->title);
        $this->assertSame("https://example.test/product", $meta->canonical);
    }

    public function testProduct()
    {
        $meta = $this->meta("/product?name=sport&d=110");
        $this->assertContains("Ледобур титановый «Спорт» — цена от 18 000 ₽", $meta->title);
        $this->assertContains("диаметр 110–150 мм", $meta->description);
        $this->assertContains("длина шнека 1100 мм", $meta->description);
        $this->assertContains("вес от 1.2 кг", $meta->description);
        $this->assertContains("за 10–20 дней", $meta->description);
        $this->assertSame("https://example.test/product?name=sport", $meta->canonical, "canonical ignores d and mod");
        $this->assertSame("product", $meta->ogType);
        $this->assertSame("https://example.test/images/product-sport.png", $meta->ogImage);
    }

    public function testForkDescriptionHasNoDiameter()
    {
        $meta = $this->meta("/product?name=fork");
        $this->assertNotContains("диаметр", $meta->description);
    }

    public function testReviewPages()
    {
        $all = $this->meta("/review");
        $this->assertContains("4 отзывов", $all->title);
        $this->assertSame("https://example.test/review", $all->canonical);
        $sport = $this->meta("/review?product=sport");
        $this->assertContains("отзывы покупателей (2)", $sport->title);
        $this->assertContains("средняя оценка 5 из 5", $sport->description);
        $this->assertSame("index, follow", $sport->robots);
        $empty = $this->meta("/review?product=fork");
        $this->assertSame("noindex, follow", $empty->robots, "a product without reviews is not indexed");
    }

    public function testStaticPages()
    {
        $this->assertSame("https://example.test/video", $this->meta("/video")->canonical);
        $delivery = $this->meta("/dostavka-i-oplata/");
        $this->assertContains("Доставка и оплата", $delivery->title);
        $this->assertContains("за 10–20 дней", $delivery->description);
        $about = $this->meta("/o-kompanii/");
        $this->assertContains("О компании ООО «Бренд»", $about->title);
        $this->assertContains("Ижевск", $about->description);
    }

    public function testAdminPagesAreNotIndexed()
    {
        foreach (array("/hive", "/login") as $path) {
            $meta = $this->meta($path);
            $this->assertSame("noindex, nofollow", $meta->robots);
            $this->assertNull($meta->canonical);
        }
    }

    public function testNotFoundIsNotIndexed()
    {
        http_response_code(404);
        $_SERVER["REQUEST_URI"] = "/product?name=nope";
        $products = new ProductService($this->fixture("products.json"));
        $meta = SeoMeta::forRequest($products, new ReviewService($products, $this->fixture("reviews.json")));
        $this->assertSame("noindex, follow", $meta->robots);
        $this->assertNull($meta->canonical);
        $this->assertContains("Страница не найдена", $meta->title);
    }

    public function testLongTitleDropsTheSiteSuffix()
    {
        ShopConfig::override(ShopConfig::fromArray(array("siteName" => str_repeat("Длинное название ", 5), "baseUrl" => "https://example.test", "address" => array("city" => "Ижевск"))));
        $this->assertNotContains("Длинное название", $this->meta("/product")->title);
    }

    public function testRealPagesStayWithinTheTitleLimitOrDropTheSuffix()
    {
        ShopConfig::override(NULL);
        $_SERVER["REQUEST_URI"] = "/product";
        $products = new ProductService();
        foreach ($products->products as $product) {
            $_SERVER["REQUEST_URI"] = "/product?name=" . $product->name;
            $_GET = array("name" => $product->name);
            $meta = SeoMeta::forRequest($products, new ReviewService($products));
            $this->assertTrue(mb_strlen($meta->title) <= 80, $product->name . ": " . $meta->title);
            $this->assertNotNull($meta->canonical);
        }
    }
}
