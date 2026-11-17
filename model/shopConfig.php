<?php

namespace model;

require_once __DIR__ . "/dataFile.php";

class ShopConfig
{

    private static $instance = NULL;
    private $data;

    private function __construct($data)
    {
        $this->data = $data;
    }

    public static function get()
    {
        if (is_null(self::$instance)) {
            self::$instance = new ShopConfig(DataFile::read(__DIR__ . "/shop.json"));
        }
        return self::$instance;
    }

    public static function fromArray(array $data)
    {
        return new ShopConfig($data);
    }

    // Подмена настроек (для тестов); NULL возвращает чтение из shop.json.
    public static function override(?ShopConfig $config)
    {
        self::$instance = $config;
    }

    private function value($path, $default = NULL)
    {
        $node = $this->data;
        foreach (explode(".", $path) as $key) {
            if (!is_array($node) || !array_key_exists($key, $node)) {
                return $default;
            }
            $node = $node[$key];
        }
        return $node ?? $default;
    }

    public function baseUrl()
    {
        return rtrim($this->value("baseUrl", "https://ledobur.com"), "/");
    }

    public function url($path = "/")
    {
        return $this->baseUrl() . "/" . ltrim($path, "/");
    }

    public function brand()
    {
        return $this->value("brand", "");
    }

    public function siteName()
    {
        return $this->value("siteName", "");
    }

    public function legalName()
    {
        return $this->value("legalName", "");
    }

    public function director()
    {
        return $this->value("director");
    }

    public function inn()
    {
        return $this->value("inn");
    }

    public function ogrn()
    {
        return $this->value("ogrn");
    }

    public function phone()
    {
        return $this->value("phone");
    }

    public function email()
    {
        return $this->value("email");
    }

    public function address()
    {
        return $this->value("address", array());
    }

    public function leadTimeMin()
    {
        return $this->value("leadTimeDays.min");
    }

    public function leadTimeMax()
    {
        return $this->value("leadTimeDays.max");
    }

    public function shippingCountries()
    {
        return $this->value("shipping.countries", array());
    }

    public function shippingCost()
    {
        return $this->value("shipping.costRub");
    }

    public function transitMin()
    {
        return $this->value("shipping.transitDays.min");
    }

    public function transitMax()
    {
        return $this->value("shipping.transitDays.max");
    }

    public function pickupEnabled()
    {
        return $this->value("pickup.enabled") === true;
    }

    public function pickupCost()
    {
        return $this->value("pickup.costRub", 0);
    }

    public function returnDays()
    {
        return $this->value("returns.days");
    }

    public function returnBuyerPaysShipping()
    {
        return $this->value("returns.buyerPaysShipping");
    }

    // Получатели писем: array("to" => адрес, "cc" => array(адреса)).
    public function orderRecipients()
    {
        return $this->recipients("orders");
    }

    public function reviewRecipients()
    {
        return $this->recipients("reviews");
    }

    private function recipients($key)
    {
        $cc = $this->value($key . ".cc", array());
        return array(
            "to" => $this->value($key . ".to"),
            "cc" => is_array($cc) ? array_values(array_filter($cc, "is_string")) : array()
        );
    }

    public function turnstileSiteKey()
    {
        return $this->value("turnstile.siteKey");
    }

    public function timezone()
    {
        return $this->value("timezone", "Europe/Samara");
    }

    public function metricaId()
    {
        return $this->value("metricaId");
    }

    public function ga4MeasurementId()
    {
        $id = $this->value("ga4MeasurementId");
        return is_string($id) && trim($id) !== "" ? trim($id) : NULL;
    }

    public function googleProductCategory()
    {
        return $this->value("googleProductCategory");
    }

    public function feature($name)
    {
        return $this->value("features." . $name) === true;
    }

    public function pageEnabled($slug)
    {
        return $this->value("features.pages." . $slug) === true;
    }

    public function hasLeadTime()
    {
        return is_numeric($this->leadTimeMin()) && is_numeric($this->leadTimeMax());
    }

    public function hasShipping()
    {
        return count($this->shippingCountries()) > 0
            && is_numeric($this->shippingCost())
            && is_numeric($this->transitMin())
            && is_numeric($this->transitMax());
    }

    public function hasReturns()
    {
        return is_numeric($this->returnDays()) && is_bool($this->returnBuyerPaysShipping());
    }
}
