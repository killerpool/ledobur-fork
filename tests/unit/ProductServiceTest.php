<?php

require_once __DIR__ . "/../../model/productService.php";

use model\ProductService;

class ProductServiceTest extends TestCase
{

    protected function setUp()
    {
        $_GET = array();
    }

    private function service()
    {
        return new ProductService($this->fixture("products.json"));
    }

    public function testLoadsProducts()
    {
        $service = $this->service();
        $this->assertCount(3, $service->products);
        $this->assertTrue($service->hasProduct("sport"));
        $this->assertFalse($service->hasProduct("nope"));
        $this->assertNull($service->getProduct("nope"));
        $this->assertSame("sport", $service->getProduct("sport")->name);
    }

    public function testMalformedProductsAndConfigsAreSkipped()
    {
        $service = new ProductService($this->fixture("products-malformed.json"));
        $this->assertCount(1, $service->products);
        $this->assertSame("ok", $service->products[0]->name);
        $this->assertCount(1, $service->products[0]->productConfig, "the config without a price is skipped");
        $this->assertContains("skipped", (string) file_get_contents(ini_get("error_log")));
    }

    public function testMissingOrBrokenFileGivesNoProducts()
    {
        $this->assertCount(0, (new ProductService($this->tmpDir() . "/none.json"))->products);
        $file = $this->tmpDir() . "/broken.json";
        file_put_contents($file, "{{{");
        $this->assertCount(0, (new ProductService($file))->products);
    }

    public function testProductFromUrl()
    {
        $service = $this->service();
        $this->assertNull($service->getProductFromUrl());
        $this->assertFalse($service->isUnknownProductRequest());
        $_GET = array("name" => "sport");
        $this->assertSame("sport", $service->getProductFromUrl()->name);
        $this->assertFalse($service->isUnknownProductRequest());
        $_GET = array("name" => "nope");
        $this->assertNull($service->getProductFromUrl());
        $this->assertTrue($service->isUnknownProductRequest());
        $_GET = array("name" => array("sport"));
        $this->assertNull($service->getProductFromUrl(), "?name[]=sport is not a name");
        $this->assertTrue($service->isUnknownProductRequest());
    }

    public function testSelectedConfig()
    {
        $service = $this->service();
        $sport = $service->getProduct("sport");
        $this->assertSame("SPT-130", $service->getSelectedConfig($sport)->sku, "preferred by default");
        $_GET = array("d" => "110");
        $this->assertSame("SPT-110", $service->getSelectedConfig($sport)->sku);
        $_GET = array("d" => "130", "mod" => "left");
        $this->assertSame("SPT-130-L", $service->getSelectedConfig($sport)->sku);
        $_GET = array("d" => "999");
        $this->assertSame("SPT-130", $service->getSelectedConfig($sport)->sku, "unknown diameter falls back");
        $_GET = array("d" => array("1"), "mod" => array("x"));
        $this->assertSame("SPT-130", $service->getSelectedConfig($sport)->sku);
    }

    public function testCatalogAggregatesIgnoreForks()
    {
        $service = $this->service();
        $this->assertSame(8000, $service->getMinPrice(), "fork at 5900 is not an auger");
        $this->assertSame(2, $service->countAugerProducts());
        $this->assertSame(array(110, 150), $service->getDiameterRange());
        $this->assertSame(array(NULL, NULL), (new ProductService($this->tmpDir() . "/none.json"))->getDiameterRange());
        $this->assertNull((new ProductService($this->tmpDir() . "/none.json"))->getMinPrice());
    }

    public function testUpdatedAt()
    {
        $service = $this->service();
        $this->assertSame(strtotime("2026-11-17T08:33:51+01:00"), $service->getUpdatedAt());
        $this->assertSame(strtotime("2026-11-17T08:33:51+01:00"), $service->getUpdatedAt($service->getProduct("sport")));
        $this->assertSame(filemtime($this->fixture("products.json")), $service->getUpdatedAt($service->getProduct("fork")), "no updatedAt: file time");
    }

    public function testSaveWritesBackupAndKeepsData()
    {
        $dir = $this->tmpDir();
        $file = $dir . "/product.json";
        copy($this->fixture("products.json"), $file);
        $service = new ProductService($file);
        $service->getProduct("sport")->getConfig("110")->price = 18500;
        $this->assertTrue($service->save());
        $this->assertTrue(is_file($dir . "/product.backup.json"), "backup of the previous version");
        $this->assertFileContains($dir . "/product.backup.json", "18000");
        $reloaded = new ProductService($file);
        $this->assertSame(18500, $reloaded->getProduct("sport")->getConfig("110")->price);
        $this->assertSame("Тонар & Неро", $reloaded->getProduct("sport")->getConfig("150", "amp")->mode);
        $this->assertFalse(is_file($file . ".tmp"), "temporary file is gone");
    }

    public function testSaveReportsFailureWhenTheFileCannotBeWritten()
    {
        $service = new ProductService($this->tmpDir() . "/missing-dir/product.json");
        $this->assertFalse(@$service->save());
    }

    public function testRealProductDataIsConsistent()
    {
        $service = new ProductService();
        $this->assertCount(10, $service->products);
        $skus = array();
        foreach ($service->products as $product) {
            foreach ($product->productConfig as $config) {
                $this->assertNotNull($config->sku, $product->name . " config has an sku");
                $this->assertFalse(isset($skus[$config->sku]), "duplicate sku " . $config->sku);
                $skus[$config->sku] = true;
                $this->assertTrue($config->price > 0, $config->sku . " price");
            }
        }
    }
}
