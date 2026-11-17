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

    public function __construct($price, $diameter, $mode, $preferred)
    {
        $this->price = $price;
        $this->diameter = $diameter;
        $this->mode = $mode;
        $this->preferred = $preferred;
    }

    public function getPriceFormatted()
    {
        return number_format($this->price, 0, ".", " ");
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

    public static function fromCode($code)
    {
        $parts = explode("&", $code);
        return new ProductConfig($parts[0], $parts[1], $parts[2], false);
    }
}
