<?php

require_once __DIR__ . "/../../model/shopConfig.php";

use model\ShopConfig;

class ShopConfigTest extends TestCase
{

    protected function tearDown()
    {
        ShopConfig::override(NULL);
    }

    private function full()
    {
        return ShopConfig::fromArray(array(
            "baseUrl" => "https://example.test/",
            "brand" => "Бренд",
            "siteName" => "Сайт",
            "legalName" => "ООО «Бренд»",
            "phone" => "+70000000000",
            "email" => "info@example.test",
            "address" => array("city" => "Ижевск"),
            "leadTimeDays" => array("min" => 10, "max" => 20),
            "shipping" => array("countries" => array("RU"), "costRub" => 500, "transitDays" => array("min" => 2, "max" => 7)),
            "pickup" => array("enabled" => true, "costRub" => 0),
            "returns" => array("days" => 14, "buyerPaysShipping" => true),
            "metricaId" => 123,
            "ga4MeasurementId" => "  G-ABC  ",
            "timezone" => "Asia/Yekaterinburg",
            "orders" => array("to" => "orders@example.test", "cc" => array("a@example.test", 5, "b@example.test")),
            "reviews" => array("to" => "reviews@example.test"),
            "turnstile" => array("siteKey" => "site-key"),
            "features" => array("aggregateRating" => true, "pages" => array("o-kompanii" => true))
        ));
    }

    public function testReadsConfiguredValues()
    {
        $shop = $this->full();
        $this->assertSame("https://example.test", $shop->baseUrl());
        $this->assertSame("https://example.test/product?name=x", $shop->url("/product?name=x"));
        $this->assertSame("https://example.test/", $shop->url());
        $this->assertSame("Бренд", $shop->brand());
        $this->assertSame("Сайт", $shop->siteName());
        $this->assertSame("ООО «Бренд»", $shop->legalName());
        $this->assertSame("+70000000000", $shop->phone());
        $this->assertSame("info@example.test", $shop->email());
        $this->assertSame("Ижевск", $shop->address()["city"]);
        $this->assertSame(123, $shop->metricaId());
        $this->assertSame("site-key", $shop->turnstileSiteKey());
        $this->assertSame("Asia/Yekaterinburg", $shop->timezone());
        $this->assertSame("G-ABC", $shop->ga4MeasurementId());
        $this->assertSame(array("RU"), $shop->shippingCountries());
        $this->assertSame(500, $shop->shippingCost());
    }

    public function testRecipients()
    {
        $shop = $this->full();
        $this->assertSame(array("to" => "orders@example.test", "cc" => array("a@example.test", "b@example.test")), $shop->orderRecipients());
        $this->assertSame(array("to" => "reviews@example.test", "cc" => array()), $shop->reviewRecipients());
        $this->assertSame(array("to" => NULL, "cc" => array()), ShopConfig::fromArray(array())->orderRecipients());
    }

    public function testFeaturesAndPages()
    {
        $shop = $this->full();
        $this->assertTrue($shop->feature("aggregateRating"));
        $this->assertFalse($shop->feature("unknown"));
        $this->assertTrue($shop->pageEnabled("o-kompanii"));
        $this->assertFalse($shop->pageEnabled("dostavka-i-oplata"));
    }

    public function testOptionalFactsAreOnlyAvailableWhenComplete()
    {
        $shop = $this->full();
        $this->assertTrue($shop->hasLeadTime());
        $this->assertTrue($shop->hasShipping());
        $this->assertTrue($shop->hasReturns());
        $this->assertTrue($shop->pickupEnabled());
        $this->assertSame(14, $shop->returnDays());
        $this->assertTrue($shop->returnBuyerPaysShipping());
        $this->assertSame(10, $shop->leadTimeMin());
        $this->assertSame(20, $shop->leadTimeMax());
        $this->assertSame(2, $shop->transitMin());
        $this->assertSame(7, $shop->transitMax());

        $partial = ShopConfig::fromArray(array("leadTimeDays" => array("min" => 5, "max" => NULL), "shipping" => array("countries" => array("RU"), "costRub" => NULL), "returns" => array("days" => 14, "buyerPaysShipping" => NULL)));
        $this->assertFalse($partial->hasLeadTime());
        $this->assertFalse($partial->hasShipping());
        $this->assertFalse($partial->hasReturns());
        $this->assertFalse($partial->pickupEnabled());
    }

    public function testDefaultsForAnEmptyConfig()
    {
        $shop = ShopConfig::fromArray(array());
        $this->assertSame("https://ledobur.com", $shop->baseUrl());
        $this->assertSame("", $shop->brand());
        $this->assertSame("Europe/Samara", $shop->timezone());
        $this->assertNull($shop->phone());
        $this->assertNull($shop->inn());
        $this->assertNull($shop->ogrn());
        $this->assertNull($shop->director());
        $this->assertNull($shop->googleProductCategory());
        $this->assertNull($shop->ga4MeasurementId());
        $this->assertNull($shop->turnstileSiteKey());
        $this->assertSame(array(), $shop->shippingCountries());
        $this->assertSame(0, $shop->pickupCost());
    }

    public function testBlankGa4IdIsIgnored()
    {
        $this->assertNull(ShopConfig::fromArray(array("ga4MeasurementId" => "   "))->ga4MeasurementId());
    }

    public function testOverrideReplacesTheSharedInstance()
    {
        ShopConfig::override($this->full());
        $this->assertSame("Бренд", ShopConfig::get()->brand());
        ShopConfig::override(NULL);
        $this->assertSame("Титан-М", ShopConfig::get()->brand(), "back to shop.json");
    }

    public function testRealShopJsonIsComplete()
    {
        $shop = ShopConfig::get();
        $this->assertNotNull($shop->phone());
        $this->assertNotNull($shop->email());
        $this->assertNotNull($shop->metricaId());
        $this->assertNotNull($shop->turnstileSiteKey());
        $this->assertNotNull($shop->orderRecipients()["to"]);
        $this->assertNotNull($shop->reviewRecipients()["to"]);
        $this->assertTrue(in_array($shop->timezone(), timezone_identifiers_list(), true));
    }
}
