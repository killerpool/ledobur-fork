<?php

require_once __DIR__ . "/../../model/structuredData.php";
require_once __DIR__ . "/../../model/reviewService.php";

use model\ProductService;
use model\ReviewService;
use model\ShopConfig;
use model\StructuredData;

class StructuredDataTest extends TestCase
{

    private function shop(array $override = array())
    {
        ShopConfig::override(ShopConfig::fromArray(array_replace_recursive(array(
            "baseUrl" => "https://example.test",
            "brand" => "Бренд",
            "legalName" => "ООО «Бренд»",
            "phone" => "+70000000000",
            "email" => "info@example.test",
            "address" => array("street" => "ул. Пушкинская, 268", "city" => "Ижевск", "postalCode" => "426008", "country" => "RU"),
            "features" => array("aggregateRating" => false)
        ), $override)));
    }

    protected function tearDown()
    {
        ShopConfig::override(NULL);
    }

    private function product($name = "sport")
    {
        return (new ProductService($this->fixture("products.json")))->getProduct($name);
    }

    public function testOrganizationOmitsUnknownFacts()
    {
        $this->shop();
        $org = StructuredData::organization();
        $this->assertSame("Organization", $org["@type"]);
        $this->assertSame("https://example.test/#org", $org["@id"]);
        $this->assertSame("Ижевск", $org["address"]["addressLocality"]);
        $this->assertFalse(isset($org["taxID"]));
        $this->assertFalse(isset($org["hasMerchantReturnPolicy"]));
        $this->shop(array("inn" => "1831000000", "returns" => array("days" => 14, "buyerPaysShipping" => false)));
        $org = StructuredData::organization();
        $this->assertSame("1831000000", $org["taxID"]);
        $this->assertSame(array("@id" => "https://example.test/#returns"), $org["hasMerchantReturnPolicy"]);
    }

    public function testReturnPolicyOnlyWhenTheOwnerGaveTerms()
    {
        $this->shop();
        $this->assertNull(StructuredData::returnPolicy());
        $this->shop(array("returns" => array("days" => 14, "buyerPaysShipping" => true)));
        $policy = StructuredData::returnPolicy();
        $this->assertSame(14, $policy["merchantReturnDays"]);
        $this->assertContains("ReturnShippingFees", $policy["returnFees"]);
        $this->shop(array("returns" => array("days" => 14, "buyerPaysShipping" => false)));
        $this->assertContains("FreeReturn", StructuredData::returnPolicy()["returnFees"]);
    }

    public function testBreadcrumb()
    {
        $crumbs = StructuredData::breadcrumb(array(array("Главная", "https://example.test/"), array("Каталог", NULL)));
        $this->assertSame(1, $crumbs["itemListElement"][0]["position"]);
        $this->assertSame("https://example.test/", $crumbs["itemListElement"][0]["item"]);
        $this->assertSame(2, $crumbs["itemListElement"][1]["position"]);
        $this->assertFalse(isset($crumbs["itemListElement"][1]["item"]), "the last item has no url");
    }

    public function testProductGroupHasAVariantPerConfiguration()
    {
        $this->shop();
        $group = StructuredData::productGroup($this->product());
        $this->assertSame("ProductGroup", $group["@type"]);
        $this->assertSame("https://example.test/product?name=sport", $group["url"]);
        $this->assertCount(4, $group["hasVariant"]);
        $variant = $group["hasVariant"][0];
        $this->assertSame("SPT-130", $variant["sku"]);
        $this->assertSame(20000, $variant["offers"]["price"]);
        $this->assertSame("RUB", $variant["offers"]["priceCurrency"]);
        $this->assertSame(1.2, $variant["weight"]["value"]);
        $this->assertSame("Диаметр лунки", $variant["additionalProperty"][0]["name"]);
        $this->assertFalse(isset($group["aggregateRating"]));
        $this->assertFalse(isset($variant["offers"]["shippingDetails"]), "no shipping facts, no shippingDetails");
        $this->assertFalse(isset($variant["offers"]["hasMerchantReturnPolicy"]));
        $this->assertSame(array("https://schema.org/size"), $group["variesBy"]);
    }

    public function testForkVariantDescribesDimensions()
    {
        $this->shop();
        $variant = StructuredData::productGroup($this->product("fork"))["hasVariant"][0];
        $this->assertSame("Размеры", $variant["additionalProperty"][0]["name"]);
        $this->assertSame(1, count($variant["additionalProperty"]));
        $this->assertFalse(isset(StructuredData::productGroup($this->product("fork"))["variesBy"]));
    }

    public function testModificationAppearsAsAProperty()
    {
        $this->shop();
        $variant = StructuredData::productGroup($this->product())["hasVariant"][2];
        $names = array_column($variant["additionalProperty"], "name");
        $this->assertSame(array("Диаметр лунки", "Модификация"), $names);
    }

    public function testShippingAndReturnsAppearWhenKnown()
    {
        $this->shop(array(
            "leadTimeDays" => array("min" => 10, "max" => 20),
            "shipping" => array("countries" => array("RU"), "costRub" => 500, "transitDays" => array("min" => 2, "max" => 7)),
            "returns" => array("days" => 14, "buyerPaysShipping" => true)
        ));
        $offer = StructuredData::productGroup($this->product())["hasVariant"][0]["offers"];
        $this->assertSame("OfferShippingDetails", $offer["shippingDetails"]["@type"]);
        $this->assertSame(500, $offer["shippingDetails"]["shippingRate"]["value"]);
        $this->assertSame(10, $offer["shippingDetails"]["deliveryTime"]["handlingTime"]["minValue"]);
        $this->assertSame("RU", $offer["shippingDetails"]["shippingDestination"][0]["addressCountry"]);
        $this->assertSame(array("@id" => "https://example.test/#returns"), $offer["hasMerchantReturnPolicy"]);
    }

    public function testAggregateRatingFollowsTheFeatureFlag()
    {
        $products = new ProductService($this->fixture("products.json"));
        $rating = (new ReviewService($products, $this->fixture("reviews.json")))->getMarkupRating("sport");
        $this->shop();
        $this->assertFalse(isset(StructuredData::productGroup($this->product(), $rating)["aggregateRating"]));
        $this->shop(array("features" => array("aggregateRating" => true)));
        $aggregate = StructuredData::productGroup($this->product(), $rating)["aggregateRating"];
        $this->assertSame(1, $aggregate["reviewCount"]);
        $this->assertSame(5.0, (float) $aggregate["ratingValue"]);
        $this->assertFalse(isset(StructuredData::productGroup($this->product(), NULL)["aggregateRating"]));
    }

    public function testRenderPrunesEmptyValuesAndEscapesTags()
    {
        $html = StructuredData::render(array(
            array("@type" => "Thing", "name" => "A </script> B", "empty" => "", "none" => NULL, "list" => array(), "kept" => 0),
            NULL,
            array()
        ));
        $this->assertContains('<script type="application/ld+json">', $html);
        $this->assertNotContains("</script> B", $html, "tags are escaped inside the JSON");
        $json = json_decode(substr($html, strlen('<script type="application/ld+json">'), -strlen("</script>")), true);
        $this->assertSame("https://schema.org", $json["@context"]);
        $this->assertCount(1, $json["@graph"]);
        $this->assertSame(array("@type" => "Thing", "name" => "A </script> B", "kept" => 0), $json["@graph"][0]);
    }

    public function testNothingIsEverRenderedAsAPlaceholder()
    {
        ShopConfig::override(NULL);
        $products = new ProductService();
        foreach ($products->products as $product) {
            $json = json_encode(StructuredData::productGroup($product), JSON_UNESCAPED_UNICODE);
            $this->assertNotContains("{{", $json);
            $this->assertNotContains("TODO", $json);
        }
    }
}
