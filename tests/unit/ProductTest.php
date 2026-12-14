<?php

require_once __DIR__ . "/../../model/productService.php";

use model\Product;
use model\ProductConfig;
use model\ProductService;

class ProductTest extends TestCase
{

    private function products()
    {
        return new ProductService($this->fixture("products.json"));
    }

    public function testProductConfigDisplayAndNames()
    {
        $service = $this->products();
        $sport = $service->getProduct("sport");
        $left = $sport->getConfig("130", "left");
        $this->assertSame("130 мм, Левое вращение", $left->toDisplay());
        $this->assertSame("Ледобур титановый «Спорт» 130 мм, левое вращение", $left->variantName($sport));
        $this->assertSame("Ледобур титановый «Спорт» 110 мм", $sport->getConfig("110")->variantName($sport));
        $this->assertSame("130 мм · Левое вращение", $left->sizeLabel($sport));
        $this->assertSame("20 000 ₽", $sport->getConfig("130")->getPriceLabel());
        $this->assertSame("base", $sport->getConfig("130")->getMod());
        $this->assertTrue($sport->getConfig("130")->isBase());
        $this->assertFalse($left->isBase());
        $this->assertSame("20000&&130", $sport->getConfig("130")->toCode());
    }

    public function testOrderRotationDefaultsToLeftWhenRightIsNotChosen()
    {
        $configs = array(
            new ProductConfig(17900, 130, NULL, false, array("mod" => "base")),
            new ProductConfig(19900, 130, "Правое вращение", false, array("mod" => "right")),
            new ProductConfig(20900, 130, "Правое вращение «НА ОСИ»", false, array("mod" => "right-axis")),
            new ProductConfig(21900, 130, "Северный (шнек 700 мм)", false, array("mod" => "north"))
        );
        $product = new Product("sport", "\"Спорт\"", "Ледобур", $configs, false);
        $this->assertSame("левого вращения", $configs[0]->orderRotation($product));
        $this->assertSame("правого вращения", $configs[1]->orderRotation($product));
        $this->assertSame("правого вращения «НА ОСИ»", $configs[2]->orderRotation($product));
        $this->assertSame("левого вращения, северный (шнек 700 мм)", $configs[3]->orderRotation($product));

        $sport = $this->products()->getProduct("sport");
        $this->assertSame("", $sport->getConfig("130")->orderRotation($sport), "no right rotation offered: nothing to choose");
    }

    public function testForkConfigsDescribeDimensionsNotHoleDiameter()
    {
        $fork = $this->products()->getProduct("fork");
        $config = $fork->productConfig[0];
        $this->assertFalse($fork->hasHoleDiameter());
        $this->assertSame("Вилы титановые усиленные", $config->variantName($fork));
        $this->assertNull($config->sizeLabel($fork));
        $this->assertSame("Длина 230 мм. Ширина 160 мм", $config->getDimensions());
        $this->assertNull($this->products()->getProduct("sport")->getConfig("130")->getDimensions());
    }

    public function testProductConfigRoundTripKeepsUnknownKeys()
    {
        $config = new ProductConfig(100, 90, NULL, NULL, array("price" => 1, "diameter" => 1, "extra" => "keep", "mod" => "base", "sku" => "X", "weightKg" => NULL));
        $config->price = 150;
        $config->mode = "Режим";
        $array = $config->toArray();
        $this->assertSame(150, $array["price"]);
        $this->assertSame("keep", $array["extra"]);
        $this->assertSame("Режим", $array["mode"]);
        $this->assertTrue(array_key_exists("weightKg", $array));
        $config->mode = NULL;
        $this->assertFalse(array_key_exists("mode", $config->toArray()));
    }

    public function testSeoNameFallsBackToShortDescription()
    {
        $product = new Product("x", "X", 'Ледобур титановый - "Икс"', array(), false, "");
        $this->assertSame("Ледобур титановый «Икс»", $product->getSeoName());
        $named = $this->products()->getProduct("sport");
        $this->assertSame("Ледобур титановый «Спорт»", $named->getSeoName());
    }

    public function testMinPriceAndRanges()
    {
        $sport = $this->products()->getProduct("sport");
        $this->assertSame(18000, $sport->getMinPrice());
        $this->assertSame("SPT-110", $sport->getMinPriceConfig()->sku);
        $this->assertSame(array(110, 150), $sport->getDiameterRange());
        $this->assertSame(array(1.2, 1.6), $sport->getWeightRange());
        $this->assertNull($this->products()->getProduct("fork")->getWeightRange());
    }

    public function testProductWithoutConfigsDoesNotCrash()
    {
        $empty = new Product("x", "X", "X", array(), false, "");
        $this->assertNull($empty->getMinPriceConfig());
        $this->assertNull($empty->getMinPrice());
        $this->assertNull($empty->getDiameterRange());
        $this->assertNull($empty->getPreferredConfig());
    }

    public function testPreferredConfig()
    {
        $service = $this->products();
        $this->assertSame("SPT-130", $service->getProduct("sport")->getPreferredConfig()->sku);
        $this->assertSame("SCH-M-110", $service->getProduct("schnecke-mora")->getPreferredConfig()->sku, "cheapest when none is preferred");
    }

    public function testGetConfigMatchesDiameterAndMod()
    {
        $sport = $this->products()->getProduct("sport");
        $this->assertSame("SPT-130-L", $sport->getConfig("130", "left")->sku);
        $this->assertSame("SPT-130", $sport->getConfig(130)->sku);
        $this->assertNull($sport->getConfig("999"));
        $this->assertNull($sport->getConfig("130", "nope"));
    }

    public function testUrlPaths()
    {
        $sport = $this->products()->getProduct("sport");
        $this->assertSame("/product?name=sport", $sport->getUrlPath());
        $this->assertSame("/product?name=sport&d=110", $sport->getUrlPath($sport->getConfig("110")));
        $this->assertSame("/product?name=sport&d=130&mod=left", $sport->getUrlPath($sport->getConfig("130", "left")));
        $this->assertSame("/images/product-sport.png", $sport->getImagePath());
    }

    public function testImageUrlsAreRootAbsolute()
    {
        $sport = $this->products()->getProduct("sport");
        $this->assertSame("/images/product-sport", $sport->getImageUrl());
        $this->assertSame("/images/product-sport-lrg", $sport->getImageUrl("lrg"));
        $html = $sport->getPictureHtml("cls", true, 'data-x="1"', true);
        $this->assertMatches('#src="/images/product-sport\.png\?v=\d+"#', $html, "png carries a cache-busting version");
        $this->assertContains('fetchpriority="high"', $html);
        $this->assertContains('data-x="1"', $html);
        $this->assertContains('loading="lazy"', $html);
        $this->assertNotContains("../", $html);
    }

    public function testPictureHtmlUsesWebpWhenTheFileExists()
    {
        $real = new ProductService();
        $html = $real->getProduct("sport")->getPictureHtml();
        $this->assertMatches('#<source srcset="/images/product-sport\.webp\?v=\d+ 600w, /images/product-sport@2x\.webp\?v=\d+ 1200w" sizes="#', $html);
        $this->assertTrue($real->getProduct("sport")->hasLarge());
        $this->assertFalse($real->getProduct("standard")->hasLarge());
    }

    public function testDescriptionLinesSplitOnAnyLineBreak()
    {
        $sport = $this->products()->getProduct("sport");
        $lines = $sport->getDescriptionLines();
        $this->assertCount(3, $lines, "\\r\\n and \\n both split");
        $this->assertSame("Материал: Титановый сплав", $lines[0]);
        $this->assertSame(array(), (new Product("x", "X", "X", array(), false, " \r\n\r\n"))->getDescriptionLines());
    }

    public function testCleanDescription()
    {
        $sport = $this->products()->getProduct("sport");
        $this->assertSame("Материал: Титановый сплав. Длина шнековой части 1100 мм. Поставка с ножами «Тонар» Неро.", $sport->getCleanDescription());
        $this->assertSame("Материал: Титановый сплав.", $sport->getCleanDescription(1));
    }

    public function testCategoryTableIsTheSingleSource()
    {
        $service = $this->products();
        $this->assertSame(11, $service->getProduct("sport")->getYmlCategoryId());
        $this->assertSame(23, $service->getProduct("schnecke-mora")->getYmlCategoryId());
        $this->assertSame(3, $service->getProduct("fork")->getYmlCategoryId());
        $this->assertSame("Под ножи Тонар/Неро", $service->getProduct("sport")->getSubcategoryLabel());
        $this->assertSame("Под головки Mora, «Айсберг»", $service->getProduct("schnecke-mora")->getSubcategoryLabel());
        $this->assertSame("", $service->getProduct("fork")->getSubcategoryLabel());
        $this->assertSame("Ледобуры", $service->getProduct("sport")->getCategoryLabel());
        $this->assertSame("Шнеки", $service->getProduct("schnecke-mora")->getCategoryLabel());
        $this->assertSame("Вилы", $service->getProduct("fork")->getCategoryLabel());
        $unknown = new Product("x", "X", "X", array(), false, "", array("subcategory" => "mystery"));
        $this->assertNull($unknown->getYmlCategoryId());
        $this->assertSame("", $unknown->getSubcategoryLabel());
    }

    public function testCategoryTableIdsAreUniqueAndParentsExist()
    {
        $ids = array_column(Product::CATEGORIES, 0);
        $this->assertSame(count($ids), count(array_unique($ids)));
        foreach (Product::CATEGORIES as $row) {
            if (!is_null($row[1])) {
                $this->assertTrue(in_array($row[1], $ids, true), "parent of " . $row[0]);
            }
        }
    }

    public function testEveryRealProductHasAKnownCategory()
    {
        foreach ((new ProductService())->products as $product) {
            $this->assertNotNull($product->getYmlCategoryId(), $product->name . " would be missing from the Yandex feed");
        }
    }

    public function testSpecs()
    {
        $sport = $this->products()->getProduct("sport");
        $this->assertSame(1100, $sport->getSpec("augerLengthMm"));
        $this->assertNull($sport->getSpec("nope"));
    }

    public function testToArrayKeepsRawFieldsAndConfigs()
    {
        $array = $this->products()->getProduct("sport")->toArray();
        $this->assertSame("SPT", $array["code"]);
        $this->assertSame(1100, $array["specs"]["augerLengthMm"]);
        $this->assertCount(4, $array["configs"]);
        $this->assertSame("SPT-130-L", $array["configs"][2]["sku"]);
    }
}
