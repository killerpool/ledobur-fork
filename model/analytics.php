<?php

namespace model;

require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/product.php";
require_once __DIR__ . "/productConfig.php";

class Analytics
{

	private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

	// Позиция для e-commerce Метрики.
	public static function item(Product $product, ProductConfig $config, $quantity = NULL)
	{
		$item = array(
			"id" => $config->sku,
			"name" => $config->variantName($product),
			"price" => $config->price,
			"brand" => ShopConfig::get()->brand(),
			"category" => $product->getCategoryLabel(),
			"variant" => $config->toDisplay()
		);
		if (!is_null($quantity)) {
			$item["quantity"] = $quantity;
		}
		return $item;
	}

	private static function push($data)
	{
		return "window.dataLayer = window.dataLayer || [];\ndataLayer.push(" . json_encode($data, self::JSON_FLAGS) . ");\n";
	}

	// GA4-событие; вызывается после загрузки страницы, когда gtag уже определён.
	private static function ga4($event, $params)
	{
		if (is_null(ShopConfig::get()->ga4MeasurementId())) {
			return "";
		}
		return "window.addEventListener(\"load\", function () { if (typeof gtag === \"function\") { gtag(\"event\", "
			. json_encode($event) . ", " . json_encode($params, self::JSON_FLAGS) . "); } });\n";
	}

	private static function ga4Item(array $item)
	{
		return array(
			"item_id" => $item["id"],
			"item_name" => $item["name"],
			"price" => $item["price"],
			"item_brand" => $item["brand"],
			"item_category" => $item["category"],
			"item_variant" => $item["variant"],
			"quantity" => $item["quantity"] ?? 1
		);
	}

	public static function detailScript(Product $product, ProductConfig $config)
	{
		$item = self::item($product, $config);
		$script = self::push(array("ecommerce" => array("currencyCode" => "RUB", "detail" => array("products" => array($item)))));
		$script .= self::ga4("view_item", array("currency" => "RUB", "value" => $config->price, "items" => array(self::ga4Item($item))));
		return "<script>\n" . $script . "</script>";
	}

	public static function purchaseScript(Product $product, ProductConfig $config, $quantity)
	{
		$orderId = date("YmdHis") . "-" . random_int(1000, 9999);
		$item = self::item($product, $config, $quantity);
		$script = self::push(array("ecommerce" => array("currencyCode" => "RUB", "purchase" => array(
			"actionField" => array("id" => $orderId),
			"products" => array($item)
		))));
		$script .= self::ga4("purchase", array(
			"transaction_id" => $orderId,
			"currency" => "RUB",
			"value" => $config->price * $quantity,
			"items" => array(self::ga4Item($item))
		));
		return "<script>\n" . $script . "</script>";
	}

	// Конфигурация, на которую оформлен заказ: по артикулу, затем по цене, иначе предпочтительная.
	public static function resolveOrderConfig(Product $product, $sku, $price)
	{
		if (is_string($sku) && $sku !== "") {
			foreach ($product->productConfig as $config) {
				if ($config->sku === $sku) {
					return $config;
				}
			}
		}
		$price = filter_var($price, FILTER_VALIDATE_INT);
		if ($price !== false && $price > 0) {
			foreach ($product->productConfig as $config) {
				if ((int) $config->price === $price) {
					return $config;
				}
			}
		}
		return $product->getPreferredConfig();
	}
}
