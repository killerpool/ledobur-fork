<?php

namespace model;

include_once __DIR__ . "/util.php";

use Util as Util;

class Product
{

	public $name;
	public $displayName;
	public $isNew;
	public $shortDescription;
	public $description;
	public $productConfig;
	public $raw;
	public $code;
	public $seoName;
	public $category;
	public $subcategory;
	public $specs;
	public $updatedAt;

	function __construct($name, $displayName, $shortDescription, $productConfig, $isNew, $description = "", $raw = array())
	{
		$this->raw = $raw;
		$this->code = $raw["code"] ?? NULL;
		$this->seoName = $raw["seoName"] ?? NULL;
		$this->category = $raw["category"] ?? NULL;
		$this->subcategory = $raw["subcategory"] ?? NULL;
		$this->specs = $raw["specs"] ?? array();
		$this->updatedAt = $raw["updatedAt"] ?? NULL;
		$this->name = $name;
		$this->displayName = $displayName;
		$this->isNew = $isNew;
		$this->shortDescription = $shortDescription;
		$this->productConfig = $productConfig;
		$this->description = $description;
	}

	// Форма, которую читает ProductService. Неизвестные ключи из исходного JSON сохраняются.
	function toArray()
	{
		$result = $this->raw;
		$result["name"] = $this->name;
		$result["displayName"] = $this->displayName;
		$result["shortDescription"] = $this->shortDescription;
		$result["description"] = $this->description;
		if ($this->isNew || isset($result["isNew"])) {
			$result["isNew"] = (bool) $this->isNew;
		}
		foreach (array("code" => $this->code, "seoName" => $this->seoName, "category" => $this->category, "subcategory" => $this->subcategory, "updatedAt" => $this->updatedAt) as $key => $value) {
			if (!is_null($value)) {
				$result[$key] = $value;
			}
		}
		if (count($this->specs) > 0) {
			$result["specs"] = $this->specs;
		} else {
			unset($result["specs"]);
		}
		$result["configs"] = array_map(function ($config) {
			return $config->toArray();
		}, $this->productConfig);
		return $result;
	}

	// Название для заголовков и фидов; если seoName не задан, строится из shortDescription.
	function getSeoName()
	{
		if (!Util::strictEmpty($this->seoName)) {
			return $this->seoName;
		}
		$name = preg_replace('/"([^"]*)"/u', '«$1»', $this->shortDescription);
		return trim(preg_replace('/\s+[-–]\s+/u', ' ', $name));
	}

	// Вилы не имеют диаметра лунки: поле diameter у них не про бурение.
	function hasHoleDiameter()
	{
		return $this->category !== "fork";
	}

	function getCategoryLabel()
	{
		switch ($this->category) {
			case "auger-flight":
				return "Шнеки";
			case "fork":
				return "Вилы";
			default:
				return "Ледобуры";
		}
	}

	// Единая таблица категорий: id и название для YML-фида, подпись подкатегории для Google-фида.
	// array(id, id родителя, название в YML, ключ подкатегории товара, подпись в Google-фиде)
	const CATEGORIES = array(
		array(1, NULL, "Ледобуры титановые", NULL, ""),
		array(11, 1, "Ледобуры под ножи Тонар/Неро", "knives-tonar-nero", "Под ножи Тонар/Неро"),
		array(12, 1, "Ледобуры под головку Heinola", "head-heinola", "Под головку Heinola"),
		array(13, 1, "Ледобуры под головку Mora Nova System", "head-mora", "Под головку Mora Nova System"),
		array(2, NULL, "Шнеки титановые под шуруповёрт", NULL, ""),
		array(21, 2, "Шнеки под ножи Тонар/Неро", "flight-knives", "Под ножи Тонар/Неро"),
		array(22, 2, "Шнеки под головку Heinola", "flight-heinola", "Под головку Heinola"),
		array(23, 2, "Шнеки под головки Mora, «Айсберг»", "flight-mora", "Под головки Mora, «Айсберг»"),
		array(3, NULL, "Вилы титановые", "fork", "")
	);

	private function categoryRow()
	{
		foreach (self::CATEGORIES as $row) {
			if (!is_null($row[3]) && $row[3] === $this->subcategory) {
				return $row;
			}
		}
		return NULL;
	}

	function getSubcategoryLabel()
	{
		$row = $this->categoryRow();
		return is_null($row) ? "" : $row[4];
	}

	// Категория товара в YML-фиде; NULL, если подкатегория неизвестна (товар в фид не попадает).
	function getYmlCategoryId()
	{
		$row = $this->categoryRow();
		return is_null($row) ? NULL : $row[0];
	}

	function getMinPrice()
	{
		$config = $this->getMinPriceConfig();
		return is_null($config) ? NULL : $config->price;
	}

	// array(min, max) по диаметрам конфигураций; NULL, если конфигураций нет.
	function getDiameterRange()
	{
		if (count($this->productConfig) === 0) {
			return NULL;
		}
		$diameters = array_map(function ($config) {
			return (int) $config->diameter;
		}, $this->productConfig);
		return array(min($diameters), max($diameters));
	}

	// array(min, max) или NULL, если ни у одной конфигурации не указан вес.
	function getWeightRange()
	{
		$weights = array();
		foreach ($this->productConfig as $config) {
			if (is_numeric($config->weightKg)) {
				array_push($weights, (float) $config->weightKg);
			}
		}
		return count($weights) > 0 ? array(min($weights), max($weights)) : NULL;
	}

	function getConfig($diameter, $mod = "base")
	{
		foreach ($this->productConfig as $config) {
			if ((string) $config->diameter === (string) $diameter && $config->getMod() === $mod) {
				return $config;
			}
		}
		return NULL;
	}

	function getSpec($key)
	{
		return $this->specs[$key] ?? NULL;
	}

	// Строки описания для списка на странице: делим по \n и \r\n, пустые пропускаем.
	function getDescriptionLines()
	{
		$lines = preg_split('/\r?\n/', (string) $this->description);
		return array_values(array_filter(array_map('trim', $lines), function ($line) {
			return $line !== "";
		}));
	}

	// Описание одной строкой для meta, JSON-LD и фидов; $maxLines ограничивает число строк.
	function getCleanDescription($maxLines = NULL)
	{
		$lines = array();
		foreach (explode("\n", str_replace("\r", "", $this->description)) as $line) {
			$line = rtrim(Util::cleanText($line), " .,;");
			if ($line !== "") {
				array_push($lines, $line);
			}
		}
		if (!is_null($maxLines)) {
			$lines = array_slice($lines, 0, $maxLines);
		}
		return count($lines) > 0 ? implode(". ", $lines) . "." : "";
	}

	// Относительный адрес страницы товара или конкретной конфигурации.
	function getUrlPath(?ProductConfig $config = NULL)
	{
		$path = "/product?name=" . rawurlencode($this->name);
		if (!is_null($config)) {
			$path .= "&d=" . rawurlencode($config->diameter);
			if (!$config->isBase()) {
				$path .= "&mod=" . rawurlencode($config->getMod());
			}
		}
		return $path;
	}

	function getImagePath()
	{
		return "/images/product-" . $this->name . ".png";
	}

	// Самая дешёвая конфигурация; NULL, если конфигураций нет.
	function getMinPriceConfig()
	{
		$minPrice = NULL;
		foreach ($this->productConfig as $config) {
			if (is_null($minPrice) || $config->price < $minPrice->price) {
				$minPrice = $config;
			}
		}
		return $minPrice;
	}

	function getPreferredConfig()
	{
		foreach ($this->productConfig as $config) {
			if ($config->preferred) {
				return $config;
			}
		}
		return $this->getMinPriceConfig();
	}

	function getImageUrl($size = NULL)
	{
		return "/images/product-" . $this->name . (isset($size) ? "-" . $size : "");
	}

	// <picture> с WebP и PNG-запасным вариантом, размеры берутся из файла.
	// $sizes — подсказка браузеру о ширине картинки на странице; при наличии product-NAME@2x.webp
	// он сам выбирает 600 или 1200 px (на телефоне в карточке — маленький файл, на ретине в товаре — большой).
	function getPictureHtml($class = "", $lazy = true, $extraAttributes = "", $highPriority = false, $sizes = "(min-width: 768px) 300px, 50vw")
	{
		$base = __DIR__ . "/../images/product-" . $this->name;
		$url = $this->getImageUrl();
		$alt = htmlspecialchars($this->getSeoName(), ENT_QUOTES, 'UTF-8');
		$size = is_file($base . ".png") ? getimagesize($base . ".png") : false;
		$sizeAttributes = $size !== false ? ' width="' . $size[0] . '" height="' . $size[1] . '"' : '';
		// ?v=<время изменения файла>: картинки кешируются на 7 дней, без версии браузер показывает старое фото после замены.
		$v = function ($suffix) use ($base) {
			$mtime = @filemtime($base . $suffix);
			return $mtime ? "?v=" . $mtime : "";
		};
		$img = '<img src="' . $url . '.png' . $v(".png") . '"' . $sizeAttributes . ' alt="' . $alt . '" class="' . $class . '" loading="' . ($lazy ? 'lazy' : 'eager') . '" decoding="async"'
			. ($highPriority ? ' fetchpriority="high"' : '') . ($extraAttributes !== "" ? ' ' . $extraAttributes : '') . '>';
		if (!is_file($base . ".webp")) {
			return $img;
		}
		if (is_file($base . "@2x.webp")) {
			return '<picture><source srcset="' . $url . '.webp' . $v(".webp") . ' 600w, ' . $url . '@2x.webp' . $v("@2x.webp") . ' 1200w" sizes="' . $sizes . '" type="image/webp">' . $img . '</picture>';
		}
		return '<picture><source srcset="' . $url . '.webp' . $v(".webp") . '" type="image/webp">' . $img . '</picture>';
	}

	function hasLarge()
	{
		return file_exists(__DIR__ . "/../images/product-" . $this->name . "-lrg.jpg");
	}
}
