<?php

namespace model;

require_once __DIR__ . "/pageMeta.php";
require_once __DIR__ . "/productService.php";
require_once __DIR__ . "/reviewService.php";
require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/util.php";

use Util as Util;

class SeoMeta
{

	const TITLE_LIMIT = 70;

	// Мета-данные текущего запроса: заголовок, описание, canonical, robots, og:image.
	public static function forRequest(ProductService $productService, ReviewService $reviewService)
	{
		$shop = ShopConfig::get();
		$suffix = " | " . $shop->siteName();
		$path = strtok($_SERVER["REQUEST_URI"] ?? "/", "?");
		$defaultImage = $shop->url("/images/header-bur.jpg");

		if (http_response_code() === 404) {
			return new PageMeta("Страница не найдена" . $suffix, NULL, NULL, "noindex, follow");
		}

		switch ($path) {
			case "/hive":
			case "/login":
				return new PageMeta("Ледобуры из титана", NULL, NULL, "noindex, nofollow");
			case "/product":
				$product = $productService->getProductFromUrl();
				if (!is_null($product)) {
					return self::forProduct($product, $shop);
				}
				return self::forCatalog($productService, $shop, $suffix, $defaultImage);
			case "/review":
				return self::forReview($productService, $reviewService, $shop, $suffix, $defaultImage);
			case "/video":
				return new PageMeta(
					self::title("Видео титановых ледобуров Мусеева в работе", $suffix),
					"Видео покупателей: титановые ледобуры и шнеки ООО «Титан-М» на рыбалке.",
					$shop->url("/video"),
					"index, follow",
					$defaultImage
				);
			case "/dostavka-i-oplata/":
				return new PageMeta(
					self::title("Доставка и оплата титановых ледобуров", $suffix),
					"Как заказать, получить и оплатить титановые ледобуры и шнеки ООО «Титан-М»: изготовление под заказ" . ($shop->hasLeadTime() ? " за " . $shop->leadTimeMin() . "–" . $shop->leadTimeMax() . " дней" : "") . ", доставка по России и СНГ.",
					$shop->url("/dostavka-i-oplata/"),
					"index, follow",
					$defaultImage
				);
			case "/o-kompanii/":
				return new PageMeta(
					"О компании " . $shop->legalName() . " — производитель титановых ледобуров",
					$shop->legalName() . " (" . $shop->address()["city"] . ") — производитель титановых ледобуров Ильяса Мусеева: более 25 лет на рынке, доставка по России и СНГ.",
					$shop->url("/o-kompanii/"),
					"index, follow",
					$defaultImage
				);
			case "/":
			default:
				return self::forHome($productService, $shop, $defaultImage);
		}
	}

	// Если заголовок длиннее лимита, отбрасываем суффикс с названием сайта.
	private static function title($title, $suffix)
	{
		$full = $title . $suffix;
		return mb_strlen($full) > self::TITLE_LIMIT ? $title : $full;
	}

	private static function forHome(ProductService $productService, ShopConfig $shop, $image)
	{
		$range = $productService->getDiameterRange();
		$description = "Лёгкие титановые ледобуры и шнеки от производителя: " . $productService->countAugerProducts()
			. " моделей, диаметр от " . $range[0] . " до " . $range[1] . " мм, цены от "
			. Util::formatPrice($productService->getMinPrice()) . " ₽. Изготовление под заказ, доставка по России и СНГ.";
		return new PageMeta(
			"Титановые ледобуры Мусеева от производителя | " . $shop->legalName() . ", " . $shop->address()["city"],
			$description,
			$shop->url("/"),
			"index, follow",
			$image
		);
	}

	private static function forCatalog(ProductService $productService, ShopConfig $shop, $suffix, $image)
	{
		$price = Util::formatPrice($productService->getMinPrice());
		return new PageMeta(
			self::title("Каталог титановых ледобуров и шнеков — цены от " . $price . " ₽", $suffix),
			"Все модели титановых ледобуров Мусеева: «Стандарт», «Спорт», «Телескоп», «Арктика», под головки Mora и Heinola, шнеки под шуруповёрт. Цены от " . $price . " ₽.",
			$shop->url("/product"),
			"index, follow",
			$image
		);
	}

	private static function forProduct(Product $product, ShopConfig $shop)
	{
		$suffix = " | " . $shop->siteName();
		$range = $product->getDiameterRange() ?? array(NULL, NULL);
		$name = $product->getSeoName();
		$description = $name . " от производителя (" . $shop->address()["city"] . ")";
		if ($product->hasHoleDiameter()) {
			$description .= ": диаметр " . ($range[0] === $range[1] ? $range[0] : $range[0] . "–" . $range[1]) . " мм";
		}
		if (!is_null($product->getSpec("augerLengthMm"))) {
			$description .= ", длина шнека " . $product->getSpec("augerLengthMm") . " мм";
		}
		$weights = $product->getWeightRange();
		if (!is_null($weights)) {
			$description .= ", вес от " . self::number($weights[0]) . " кг";
		}
		$description .= ". Изготовление под заказ";
		if ($shop->hasLeadTime()) {
			$description .= " за " . $shop->leadTimeMin() . "–" . $shop->leadTimeMax() . " дней";
		}
		$description .= ", доставка по России и СНГ.";
		return new PageMeta(
			self::title($name . " — цена от " . Util::formatPrice($product->getMinPrice()) . " ₽", $suffix),
			$description,
			$shop->url("/product?name=" . rawurlencode($product->name)),
			"index, follow",
			$shop->url($product->getImagePath()),
			"product"
		);
	}

	private static function forReview(ProductService $productService, ReviewService $reviewService, ShopConfig $shop, $suffix, $image)
	{
		$product = Util::queryParam("product");
		$product = is_null($product) ? NULL : $productService->getProduct($product);
		if (!is_null($product)) {
			$rating = $reviewService->getReviewRating($product->name);
			$count = $reviewService->getReviewCount($product->name);
			$description = "Отзывы покупателей о товаре: " . $product->getSeoName() . " — " . $count . " "
				. Util::declOfNum($count, array("отзыв", "отзыва", "отзывов"));
			if (!is_null($rating)) {
				$description .= ", средняя оценка " . self::number(round($rating->rating, 1)) . " из 5";
			}
			return new PageMeta(
				self::title($product->getSeoName() . ": отзывы покупателей (" . $count . ")", $suffix),
				$description . ".",
				$shop->url("/review?product=" . rawurlencode($product->name)),
				$count > 0 ? "index, follow" : "noindex, follow",
				$shop->url($product->getImagePath()),
				"website"
			);
		}
		$count = $reviewService->getReviewCount();
		return new PageMeta(
			self::title("Отзывы о титановых ледобурах Мусеева — " . $count . " отзывов покупателей", $suffix),
			$count . " отзывов рыбаков о титановых ледобурах и шнеках ООО «Титан-М»: вес, бурение, надёжность.",
			$shop->url("/review"),
			"index, follow",
			$image
		);
	}

	private static function number($value)
	{
		return rtrim(rtrim(number_format($value, 1, ".", ""), "0"), ".");
	}
}
