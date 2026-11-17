<?php

namespace model;

require_once __DIR__ . "/product.php";
require_once __DIR__ . "/pageMeta.php";
require_once __DIR__ . "/productConfig.php";

use model\PageMeta as PageMeta;
use model\ProductConfig as ProductConfig;

class ProductService
{

    public $products = array();

    public function __construct()
    {
        $dataString = file_get_contents(__DIR__ . "/product.json");
        $dataJson = $dataString !== false ? json_decode($dataString, true) : null;
        if (!is_array($dataJson)) {
            $dataJson = array();
        }
        foreach ($dataJson as $item) {
            $configs = array();
            $isNew = isset($item["isNew"]) ? $item["isNew"] : false;
            foreach ($item["configs"] as $configJson) {
                $mode = isset($configJson["mode"]) ? $configJson["mode"] : NULL;
                $preferred = isset($configJson["preferred"]) ? $configJson["preferred"] : NULL;
                array_push($configs, new ProductConfig($configJson["price"], $configJson["diameter"], $mode, $preferred));
            }
            $product = new Product($item["name"], $item["displayName"], $item["shortDescription"], $configs, $isNew, $item["description"]);
            array_push($this->products, $product);
        }
    }

    public function save()
    {
        file_put_contents(__DIR__ . "/product.json", json_encode($this->products, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function hasProduct($name)
    {
        foreach ($this->products as $product) {
            if ($product->name === $name) {
                return true;
            }
        }
        return false;
    }

    public function &getProduct($name)
    {
        foreach ($this->products as $product) {
            if ($product->name === $name) {
                return $product;
            }
        }
        return NULL;
    }

    public function getProductFromUrl()
    {
        $request_par = explode("&", $_SERVER["QUERY_STRING"] ?? "");
        foreach ($request_par as $param) {
            $paramParts = explode("=", $param);
            if (count($paramParts) > 1 && $paramParts[0] === "name" && $this->hasProduct($paramParts[1])) {
                return $this->getProduct($paramParts[1]);
            }
        }
    }

    public function getPageMeta()
    {
        $product = $this->getProductFromUrl();
        if (!is_null($product) && isset($product->shortDescription) && isset($product->description)) {
            return new PageMeta($product->shortDescription, $product->description);
        }
        return new PageMeta('Титановые ледобуры Ильяса Мусеева', "Ледобуры из титана Ильяса Мусеева производятся уже более 25 лет, модельный ряд составляет 15 разновидностей титановых ледобуров, доставка осуществляется по всей России и СНГ. Предприятие постоянно находится на связи с рыбаками, которые с удовольствием тестируют полученные изделия, делятся опытом эксплуатации, дают отзывы и предложения, и мы с учетом этого постоянно совершенствуем свою продукцию.");
    }
}
