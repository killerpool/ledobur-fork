<?php

namespace model;

include_once __DIR__ . "/util.php";

use Util as Util;

class ProductConfig
{
    public $price;
    public $diameter;
    public $mode;
    public $preferred;
    public $mod;
    public $sku;
    public $weightKg;
    public $raw;

    public function __construct($price, $diameter, $mode, $preferred, $raw = array())
    {
        $this->price = $price;
        $this->diameter = $diameter;
        $this->mode = $mode;
        $this->preferred = $preferred;
        $this->raw = $raw;
        $this->mod = $raw["mod"] ?? NULL;
        $this->sku = $raw["sku"] ?? NULL;
        $this->weightKg = $raw["weightKg"] ?? NULL;
    }

    // Форма, которую читает ProductService. Неизвестные ключи из исходного JSON сохраняются.
    public function toArray()
    {
        $result = $this->raw;
        $result["price"] = $this->price;
        $result["diameter"] = $this->diameter;
        foreach (array("mode" => $this->mode, "preferred" => $this->preferred, "mod" => $this->mod, "sku" => $this->sku) as $key => $value) {
            if (is_null($value)) {
                unset($result[$key]);
            } else {
                $result[$key] = $value;
            }
        }
        if (!is_null($this->weightKg) || array_key_exists("weightKg", $result)) {
            $result["weightKg"] = $this->weightKg;
        }
        return $result;
    }

    public function getPriceFormatted()
    {
        return Util::formatPrice($this->price);
    }

    public function getPriceLabel()
    {
        return $this->getPriceFormatted() . " ₽";
    }

    public function toCode()
    {
        return $this->price . "&" . $this->mode . "&" . $this->diameter;
    }

    public function toDisplay()
    {
        $parts = array();
        if (!Util::strictEmpty($this->diameter)) {
            array_push($parts, $this->diameter . " мм");
        }
        if (!Util::strictEmpty($this->mode)) {
            array_push($parts, $this->mode);
        }
        return implode(", ", $parts);
    }

    public function getMod()
    {
        return Util::strictEmpty($this->mod) ? "base" : $this->mod;
    }

    public function isBase()
    {
        return $this->getMod() === "base";
    }

    // Вращение для строки заказа: «левого вращения», «правого вращения». Выбор есть только у ледобуров с «правым»
    // вращением; если клиент не выбрал правое, значит левое (без mode, у «Северного» и т.п.). Иначе пусто.
    public function orderRotation(Product $product)
    {
        $hasChoice = false;
        foreach ($product->productConfig as $config) {
            if (strpos((string) $config->mod, "right") === 0) {
                $hasChoice = true;
            }
        }
        if (!$hasChoice) {
            return "";
        }
        $mode = trim((string) $this->mode);
        if (Util::startsWith($mode, "Правое вращение")) {
            return "правого вращения" . substr($mode, strlen("Правое вращение"));
        }
        return $mode === "" ? "левого вращения" : "левого вращения, " . Util::lowerFirst($mode);
    }

    // «Ледобур титановый «Спорт» 130 мм, правое вращение»; у вил только название.
    public function variantName(Product $product)
    {
        if (!$product->hasHoleDiameter()) {
            return $product->getSeoName();
        }
        $name = $product->getSeoName() . " " . $this->diameter . " мм";
        if (!$this->isBase() && !Util::strictEmpty($this->mode)) {
            $name .= ", " . Util::lowerFirst(Util::cleanText($this->mode));
        }
        return $name;
    }

    // У вил в поле mode записаны размеры, а не модификация.
    public function getDimensions()
    {
        return $this->isBase() && !Util::strictEmpty($this->mode) ? Util::cleanText($this->mode) : NULL;
    }

    // Значение размера для JSON-LD и Google-фида: «130 мм · Правое вращение».
    public function sizeLabel(Product $product)
    {
        if (!$product->hasHoleDiameter()) {
            return NULL;
        }
        $label = $this->diameter . " мм";
        if (!$this->isBase() && !Util::strictEmpty($this->mode)) {
            $label .= " · " . Util::cleanText($this->mode);
        }
        return $label;
    }
}
