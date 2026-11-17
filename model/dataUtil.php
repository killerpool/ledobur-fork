<?php

namespace model;

include __DIR__ . "/product.php";

class DataUtil
{

    public $products;

    function __construct()
    {
        $this->products = array(
            new Product("standard", "Стандартный", "Ледобур титановый на 130 - Стандартный", "10 400"),
            new Product("sport", "Спортивный", "Ледобур титановый на 130 - Спортивный", "10 900"),
            new Product("arctica", "Арктика", "Ледобур титановый телескопический на 130 мм - Арктика", "14 700"),
            new Product("telescopic", "Телескопический", "Ледобур титановый 130 - Телескопический", "12 900"),
            new Product("novasystem", "Mora Nova System", "Ледобур титановый на 130 – Под головку Mora Nova System", "10 700"),
            new Product("heinola", "Heinola", "Ледобур титановый на 135 - Под головку Heinola (Рапала)", "10 400")
        );
    }

    function hasProduct($name)
    {
        foreach ($this->products as $product) {
            if ($product->name === $name) {
                return true;
            }
        }
        return false;
    }

    function getProduct($name)
    {
        foreach ($this->products as $product) {
            if ($product->name === $name) {
                return $product;
            }
        }
        return NULL;
    }

    function getProductFromUrl()
    {
        $request_par = explode("&", $_SERVER["QUERY_STRING"]);
        foreach ($request_par as $param) {
            $paramParts = explode("=", $param);
            if (count($paramParts) > 1 && $paramParts[0] === "name" && $this->hasProduct($paramParts[1])) {
                return $this->getProduct($paramParts[1]);
            }
        }
    }
}
