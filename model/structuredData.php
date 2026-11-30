<?php

namespace model;

require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/product.php";
require_once __DIR__ . "/util.php";

use Util as Util;

class StructuredData
{

	public static function organization()
	{
		$shop = ShopConfig::get();
		$address = $shop->address();
		$org = array(
			"@type" => "Organization",
			"@id" => $shop->url("/#org"),
			"name" => $shop->brand(),
			"legalName" => $shop->legalName(),
			"url" => $shop->url("/"),
			"logo" => $shop->url("/images/favicon/favicon-270.png"),
			"telephone" => $shop->phone(),
			"email" => $shop->email(),
			"address" => array(
				"@type" => "PostalAddress",
				"streetAddress" => $address["street"] ?? NULL,
				"addressLocality" => $address["city"] ?? NULL,
				"postalCode" => $address["postalCode"] ?? NULL,
				"addressCountry" => $address["country"] ?? NULL
			)
		);
		// Для поисковиков и ИИ-ассистентов: кто это, что производит, где работает, как связаться.
		$org["description"] = "Производитель титановых ледобуров, шнеков и садового инструмента из титана; основан в середине 90-х годов в Ижевске.";
		$org["knowsAbout"] = array("титановые ледобуры", "шнеки для ледобуров", "зимняя рыбалка", "изделия из титана");
		$org["contactPoint"] = array("@type" => "ContactPoint", "contactType" => "sales", "telephone" => $shop->phone(), "email" => $shop->email(), "availableLanguage" => "ru");
		if (count($shop->shippingCountries()) > 0) {
			$org["areaServed"] = array_map(function ($country) { return array("@type" => "Country", "name" => $country); }, $shop->shippingCountries());
		}
		if (!Util::strictEmpty($shop->director())) {
			$org["founder"] = array("@type" => "Person", "name" => $shop->director(), "jobTitle" => "Генеральный директор");
		}
		if (!Util::strictEmpty($shop->inn())) {
			$org["taxID"] = $shop->inn();
		}
		if ($shop->hasReturns()) {
			$org["hasMerchantReturnPolicy"] = array("@id" => $shop->url("/#returns"));
		}
		return $org;
	}

	public static function website()
	{
		$shop = ShopConfig::get();
		return array(
			"@type" => "WebSite",
			"@id" => $shop->url("/#website"),
			"url" => $shop->url("/"),
			"name" => $shop->siteName(),
			"inLanguage" => "ru",
			"publisher" => array("@id" => $shop->url("/#org"))
		);
	}

	// Видео на странице: $video = name, description, thumbnail, content (пути от корня), duration (ISO 8601), uploadDate.
	public static function video(array $video)
	{
		$shop = ShopConfig::get();
		return array(
			"@type" => "VideoObject",
			"name" => $video["name"],
			"description" => $video["description"],
			"thumbnailUrl" => $shop->url($video["thumbnail"]),
			"contentUrl" => $shop->url($video["content"]),
			"duration" => $video["duration"],
			"uploadDate" => $video["uploadDate"],
			"inLanguage" => "ru",
			"publisher" => array("@id" => $shop->url("/#org"))
		);
	}

	// NULL, пока владелец не передал условия возврата.
	public static function returnPolicy()
	{
		$shop = ShopConfig::get();
		if (!$shop->hasReturns()) {
			return NULL;
		}
		$policy = array(
			"@type" => "MerchantReturnPolicy",
			"@id" => $shop->url("/#returns"),
			"applicableCountry" => "RU",
			"returnPolicyCategory" => "https://schema.org/MerchantReturnFiniteReturnWindow",
			"merchantReturnDays" => (int) $shop->returnDays(),
			"returnMethod" => "https://schema.org/ReturnByMail",
			"returnFees" => $shop->returnBuyerPaysShipping() ? "https://schema.org/ReturnShippingFees" : "https://schema.org/FreeReturn"
		);
		return $policy;
	}

	// $items: array(array(название, абсолютный URL или NULL для последнего элемента)).
	public static function breadcrumb(array $items)
	{
		$list = array();
		foreach ($items as $index => $item) {
			$entry = array("@type" => "ListItem", "position" => $index + 1, "name" => $item[0]);
			if (!is_null($item[1])) {
				$entry["item"] = $item[1];
			}
			array_push($list, $entry);
		}
		return array("@type" => "BreadcrumbList", "itemListElement" => $list);
	}

	public static function productGroup(Product $product, $rating = NULL)
	{
		$shop = ShopConfig::get();
		$canonical = $shop->url($product->getUrlPath());
		$image = $shop->url($product->getImagePath());
		if (is_file(__DIR__ . "/../images/product-" . $product->name . "@2x.webp")) {
			$image = array($shop->url("/images/product-" . $product->name . "@2x.webp"), $image);
		}
		$group = array(
			"@type" => "ProductGroup",
			"@id" => $canonical . "#group",
			"name" => $product->getSeoName(),
			"description" => $product->getCleanDescription(),
			"url" => $canonical,
			"image" => $image,
			"brand" => array("@type" => "Brand", "name" => $shop->brand()),
			"manufacturer" => array("@id" => $shop->url("/#org")),
			"material" => "Титановый сплав",
			"productGroupID" => $product->code
		);
		if ($product->hasHoleDiameter()) {
			$group["variesBy"] = array("https://schema.org/size");
		}
		if ($shop->feature("aggregateRating") && !is_null($rating) && $rating->count > 0) {
			$group["aggregateRating"] = array(
				"@type" => "AggregateRating",
				"ratingValue" => round($rating->rating, 1),
				"reviewCount" => $rating->count,
				"bestRating" => 5,
				"worstRating" => 1
			);
		}
		$variants = array();
		foreach ($product->productConfig as $config) {
			array_push($variants, self::variant($product, $config, $image));
		}
		$group["hasVariant"] = $variants;
		return $group;
	}

	private static function variant(Product $product, ProductConfig $config, $image)
	{
		$shop = ShopConfig::get();
		$variant = array(
			"@type" => "Product",
			"sku" => $config->sku,
			"mpn" => $config->sku,
			"name" => $config->variantName($product),
			"size" => $config->sizeLabel($product),
			"image" => $image
		);
		if (is_numeric($config->weightKg)) {
			$variant["weight"] = array("@type" => "QuantitativeValue", "value" => (float) $config->weightKg, "unitCode" => "KGM");
		}
		$properties = array();
		if ($product->hasHoleDiameter()) {
			array_push($properties, array("@type" => "PropertyValue", "name" => "Диаметр лунки", "value" => (int) $config->diameter, "unitCode" => "MMT"));
		}
		if (!$config->isBase() && !Util::strictEmpty($config->mode)) {
			array_push($properties, array("@type" => "PropertyValue", "name" => "Модификация", "value" => Util::cleanText($config->mode)));
		}
		if (!is_null($config->getDimensions())) {
			array_push($properties, array("@type" => "PropertyValue", "name" => "Размеры", "value" => $config->getDimensions()));
		}
		$variant["additionalProperty"] = $properties;
		$offer = array(
			"@type" => "Offer",
			"url" => $shop->url($product->getUrlPath($config)),
			"price" => $config->price,
			"priceCurrency" => "RUB",
			"availability" => "https://schema.org/InStock",
			"itemCondition" => "https://schema.org/NewCondition",
			"seller" => array("@id" => $shop->url("/#org"))
		);
		if ($shop->hasReturns()) {
			$offer["hasMerchantReturnPolicy"] = array("@id" => $shop->url("/#returns"));
		}
		if ($shop->hasShipping() && $shop->hasLeadTime()) {
			$destinations = array();
			foreach ($shop->shippingCountries() as $country) {
				array_push($destinations, array("@type" => "DefinedRegion", "addressCountry" => $country));
			}
			$offer["shippingDetails"] = array(
				"@type" => "OfferShippingDetails",
				"shippingRate" => array("@type" => "MonetaryAmount", "value" => $shop->shippingCost(), "currency" => "RUB"),
				"shippingDestination" => $destinations,
				"deliveryTime" => array(
					"@type" => "ShippingDeliveryTime",
					"handlingTime" => array("@type" => "QuantitativeValue", "minValue" => $shop->leadTimeMin(), "maxValue" => $shop->leadTimeMax(), "unitCode" => "DAY"),
					"transitTime" => array("@type" => "QuantitativeValue", "minValue" => $shop->transitMin(), "maxValue" => $shop->transitMax(), "unitCode" => "DAY")
				)
			);
		}
		$variant["offers"] = $offer;
		return $variant;
	}

	// Убирает NULL, пустые строки и пустые массивы: в разметке не должно быть пустых значений.
	private static function prune($node)
	{
		if (!is_array($node)) {
			return $node;
		}
		$result = array();
		foreach ($node as $key => $value) {
			$value = self::prune($value);
			if (is_null($value) || $value === "" || $value === array()) {
				continue;
			}
			$result[$key] = $value;
		}
		return array_is_list($node) ? array_values($result) : $result;
	}

	public static function render(array $graphNodes)
	{
		$nodes = array();
		foreach ($graphNodes as $node) {
			$node = self::prune($node);
			if (is_array($node) && count($node) > 0) {
				array_push($nodes, $node);
			}
		}
		$json = json_encode(array("@context" => "https://schema.org", "@graph" => $nodes), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
		return '<script type="application/ld+json">' . $json . '</script>';
	}
}
