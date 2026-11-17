<?php

require_once __DIR__ . "/../../model/analytics.php";
require_once __DIR__ . "/../../model/productService.php";

use model\Analytics;
use model\ProductService;
use model\ShopConfig;

class AnalyticsTest extends TestCase
{

    protected function setUp()
    {
        $this->shop(NULL);
    }

    protected function tearDown()
    {
        ShopConfig::override(NULL);
    }

    private function shop($ga4)
    {
        ShopConfig::override(ShopConfig::fromArray(array("brand" => "Бренд", "ga4MeasurementId" => $ga4)));
    }

    private function sport()
    {
        return (new ProductService($this->fixture("products.json")))->getProduct("sport");
    }

    public function testItem()
    {
        $sport = $this->sport();
        $item = Analytics::item($sport, $sport->getConfig("130", "left"), 2);
        $this->assertSame(array(
            "id" => "SPT-130-L",
            "name" => "Ледобур титановый «Спорт» 130 мм, левое вращение",
            "price" => 21000,
            "brand" => "Бренд",
            "category" => "Ледобуры",
            "variant" => "130 мм, Левое вращение",
            "quantity" => 2
        ), $item);
        $this->assertFalse(isset(Analytics::item($sport, $sport->getConfig("110"))["quantity"]));
    }

    public function testDetailScriptHasNoGa4WithoutAMeasurementId()
    {
        $sport = $this->sport();
        $script = Analytics::detailScript($sport, $sport->getConfig("110"));
        $this->assertContains("dataLayer.push(", $script);
        $this->assertContains('"detail"', $script);
        $this->assertContains('"SPT-110"', $script);
        $this->assertNotContains("gtag(", $script);
    }

    public function testDetailScriptSendsViewItemToGa4WhenConfigured()
    {
        $this->shop("G-TEST");
        $sport = $this->sport();
        $script = Analytics::detailScript($sport, $sport->getConfig("110"));
        $this->assertContains('gtag("event", "view_item"', $script);
        $this->assertContains('"item_id":"SPT-110"', $script);
    }

    public function testPurchaseScript()
    {
        $this->shop("G-TEST");
        $sport = $this->sport();
        $script = Analytics::purchaseScript($sport, $sport->getConfig("110"), 3);
        $this->assertContains('"purchase"', $script);
        $this->assertMatches('/"id":"\d{14}-\d{4}"/', $script);
        $this->assertContains('"quantity":3', $script);
        $this->assertContains('"value":54000', $script);
        $this->assertContains('gtag("event", "purchase"', $script);
    }

    public function testScriptsCannotBreakOutOfTheScriptTag()
    {
        $sport = $this->sport();
        $sport->getConfig("110")->sku = '</script><script>alert(1)</script>';
        $script = Analytics::detailScript($sport, $sport->getConfig("110"));
        $this->assertSame(1, substr_count($script, "</script>"), "only the closing tag of the block itself");
    }

    public function testResolveOrderConfig()
    {
        $sport = $this->sport();
        $this->assertSame("SPT-110", Analytics::resolveOrderConfig($sport, "SPT-110", "999")->sku);
        $this->assertSame("SPT-110", Analytics::resolveOrderConfig($sport, "", "18000")->sku);
        $this->assertSame("SPT-110", Analytics::resolveOrderConfig($sport, "unknown", "18000")->sku);
        $this->assertSame("SPT-130", Analytics::resolveOrderConfig($sport, NULL, NULL)->sku);
        $this->assertSame("SPT-130", Analytics::resolveOrderConfig($sport, array("x"), "abc")->sku);
        $this->assertSame("SPT-130", Analytics::resolveOrderConfig($sport, "", "-5")->sku);
    }
}
