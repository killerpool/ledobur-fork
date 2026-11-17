<?php

namespace model;

require_once __DIR__ . "/dataFile.php";
require_once __DIR__ . "/product.php";
require_once __DIR__ . "/pageMeta.php";
require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/productConfig.php";

use model\ProductConfig as ProductConfig;

class ProductService
{

    public $products = array();
    private $file;

    public function __construct($file = NULL)
    {
        $this->file = $file ?? __DIR__ . "/product.json";
        foreach (DataFile::read($this->file) as $item) {
            $product = self::parseProduct($item);
            if (is_null($product)) {
                error_log("ProductService: skipped a malformed product in " . $this->file);
                continue;
            }
            array_push($this->products, $product);
        }
    }

    // Товар из записи JSON; NULL, если нет обязательных полей или ни одной корректной конфигурации.
    private static function parseProduct($item)
    {
        if (!is_array($item) || !isset($item["name"], $item["displayName"], $item["shortDescription"], $item["description"], $item["configs"])
            || !is_string($item["name"]) || $item["name"] === "" || !is_array($item["configs"])) {
            return NULL;
        }
        $configs = array();
        foreach ($item["configs"] as $configJson) {
            if (!is_array($configJson) || !isset($configJson["price"], $configJson["diameter"]) || !is_numeric($configJson["price"])) {
                error_log("ProductService: skipped a malformed config of " . $item["name"]);
                continue;
            }
            $mode = isset($configJson["mode"]) ? $configJson["mode"] : NULL;
            $preferred = isset($configJson["preferred"]) ? $configJson["preferred"] : NULL;
            array_push($configs, new ProductConfig($configJson["price"], $configJson["diameter"], $mode, $preferred, $configJson));
        }
        if (count($configs) === 0) {
            return NULL;
        }
        $isNew = isset($item["isNew"]) ? $item["isNew"] : false;
        return new Product($item["name"], $item["displayName"], $item["shortDescription"], $configs, $isNew, $item["description"], $item);
    }

    public function save()
    {
        $data = array_map(function ($product) {
            return $product->toArray();
        }, $this->products);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            return false;
        }
        // Резервная копия и атомарная запись: сбой посреди записи не должен оставить битый product.json.
        if (is_file($this->file)) {
            copy($this->file, dirname($this->file) . "/product.backup.json");
        }
        $tmp = $this->file . ".tmp";
        if (file_put_contents($tmp, $json, LOCK_EX) === false) {
            return false;
        }
        return rename($tmp, $this->file);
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

    public function getProduct($name)
    {
        foreach ($this->products as $product) {
            if ($product->name === $name) {
                return $product;
            }
        }
        return NULL;
    }

    // Товар из ?name=...; NULL, если параметра нет или такого товара нет.
    public function getProductFromUrl()
    {
        $name = $_GET["name"] ?? NULL;
        return is_string($name) ? $this->getProduct($name) : NULL;
    }

    // В запросе есть ?name=..., но такого товара нет (страница должна отдать 404).
    public function isUnknownProductRequest()
    {
        return isset($_GET["name"]) && is_null($this->getProductFromUrl());
    }

    // Конфигурация из ?d=...&mod=...; если ничего не подошло, предпочтительная.
    public function getSelectedConfig(Product $product)
    {
        $diameter = $_GET["d"] ?? NULL;
        $mod = $_GET["mod"] ?? "base";
        if (is_string($diameter) && is_string($mod)) {
            $config = $product->getConfig($diameter, $mod);
            if (!is_null($config)) {
                return $config;
            }
        }
        return $product->getPreferredConfig();
    }

    // Минимальная цена ледобура или шнека (вилы не считаются: это другой класс товара).
    public function getMinPrice()
    {
        $prices = array();
        foreach ($this->products as $product) {
            if ($product->hasHoleDiameter() && !is_null($product->getMinPrice())) {
                array_push($prices, $product->getMinPrice());
            }
        }
        return count($prices) > 0 ? min($prices) : NULL;
    }

    // Число моделей ледобуров и шнеков.
    public function countAugerProducts()
    {
        return count(array_filter($this->products, function ($product) {
            return $product->hasHoleDiameter();
        }));
    }

    // Диапазон диаметров лунки по всем ледобурам и шнекам (вилы не считаются).
    public function getDiameterRange()
    {
        $min = NULL;
        $max = NULL;
        foreach ($this->products as $product) {
            if (!$product->hasHoleDiameter()) {
                continue;
            }
            $range = $product->getDiameterRange();
            if (is_null($range)) {
                continue;
            }
            $min = is_null($min) ? $range[0] : min($min, $range[0]);
            $max = is_null($max) ? $range[1] : max($max, $range[1]);
        }
        return array($min, $max);
    }

    // Время последнего изменения данных товаров (Unix timestamp).
    public function getUpdatedAt($product = NULL)
    {
        $times = array();
        foreach ($this->products as $item) {
            if ((is_null($product) || $item->name === $product->name) && !is_null($item->updatedAt)) {
                $time = strtotime($item->updatedAt);
                if ($time !== false) {
                    array_push($times, $time);
                }
            }
        }
        return count($times) > 0 ? max($times) : filemtime($this->file);
    }
}
