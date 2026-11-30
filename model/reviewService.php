<?php

namespace model;

include_once __DIR__ . "/dataFile.php";
include_once __DIR__ . "/productService.php";
include_once __DIR__ . "/shopConfig.php";
include_once __DIR__ . "/review.php";
include_once __DIR__ . "/util.php";

use Util as Util;
use model\ProductService as ProductService;

class ReviewService
{

    public $reviews;
    private $productService;

    function __construct(?ProductService $productService = NULL, $file = NULL)
    {
        $this->productService = $productService ?? new ProductService();
        $this->reviews = array();
        foreach (DataFile::read($file ?? __DIR__ . "/review.json") as $item) {
            $review = self::parseReview($item);
            if (!is_null($review)) {
                array_push($this->reviews, $review);
            }
        }
        $this->attachReplies();
    }

    // Отзыв из записи JSON; NULL для записей без текста, id, даты или оценки.
    private static function parseReview($item)
    {
        if (!is_array($item) || !isset($item["text"], $item["id"], $item["date"], $item["rating"]) || Util::strictEmpty($item["text"])) {
            return NULL;
        }
        $date = strtotime($item["date"]);
        if ($date === false) {
            error_log("ReviewService: skipped review " . $item["id"] . " with a bad date");
            return NULL;
        }
        $author = isset($item["author"]) && !Util::strictEmpty($item["author"]) ? $item["author"] : "Покупатель";
        $isHome = isset($item["home"]) && $item["home"] === true;
        $product = isset($item["product"]) && !Util::strictEmpty($item["product"]) ? $item["product"] : NULL;
        $source = isset($item["source"]) && !Util::strictEmpty($item["source"]) ? $item["source"] : NULL;
        $replyTo = isset($item["replyTo"]) ? $item["replyTo"] : NULL;
        return new Review($item["id"], $author, $date, $item["text"], (int) $item["rating"], $isHome, $product, $source, $replyTo);
    }

    // Ответы продавца кладём в $review->replies родителя (в порядке файла). Ответ без найденного родителя не показывается.
    private function attachReplies()
    {
        $parents = array();
        foreach ($this->reviews as $review) {
            if (!$review->isSeller()) {
                $parents[$review->id] = $review;
            }
        }
        foreach ($this->reviews as $review) {
            if ($review->isSeller() && !is_null($review->replyTo) && isset($parents[$review->replyTo])) {
                array_push($parents[$review->replyTo]->replies, $review);
            }
        }
    }

    // Отзывы покупателей, новые сверху; у каждого в ->replies ответы продавца. Сами ответы в список не входят.
    function getReviews($ratingMin, $isHome = false, $product = NULL)
    {
        $result = array();
        foreach ($this->reviews as $review) {
            if (
                !$review->isSeller() &&
                $review->rating >= $ratingMin &&
                (!$isHome || $review->isHome) &&
                (is_null($product) || Util::strictEmpty($product) || $product === $review->product)
            ) {
                array_push($result, $review);
            }
        }
        usort($result, function ($first, $second) {
            return (int) $second->date <=> (int) $first->date;
        });
        return $result;
    }

    // Число отзывов без ответов продавца; $product = NULL считает все.
    function getReviewCount($product = NULL)
    {
        $count = 0;
        foreach ($this->reviews as $review) {
            if (!$review->isSeller() && (is_null($product) || $review->product === $product)) {
                $count++;
            }
        }
        return $count;
    }

    // Меню по товарам: «Все отзывы» и только те товары, у которых есть отзывы с привязкой к товару.
    function getMenu($ratingMin, $productName = NULL)
    {
        $count = 0;
        $result = array();
        foreach ($this->reviews as $review) {
            if ($review->rating >= $ratingMin && !$review->isSeller()) {
                $count++;
                if (!is_null($review->product)) {
                    $result[$review->product] = ($result[$review->product] ?? 0) + 1;
                }
            }
        }
        $menu = Util::strictEmpty($productName)
            ? "<span class='p-1'>Все отзывы (" . $count . ")</span>"
            : "<span class='p-1'><a href='/review'>Все отзывы</a> (" . $count . ")</span>";
        foreach ($this->productService->products as $product) {
            if (!isset($result[$product->name])) {
                continue;
            }
            $key = $product->name;
            $displayName = htmlspecialchars($product->displayName, ENT_QUOTES, 'UTF-8');
            if ($key !== $productName) {
                $menu .= "<span class='p-1'><a href='/review?product=" . $key . "'>" . $displayName . "</a> (" . $result[$key] . ")</span>";
            } else {
                $menu .= "<span class='p-1'>" . $displayName . " (" . $result[$key] . ")</span>";
            }
        }
        return $menu;
    }

    // Рейтинг для отображения: все оценки 1-5 по товару, без ответов продавца.
    function getReviewRating($productName = NULL)
    {
        return $this->buildRating(false, $productName);
    }

    // Рейтинг для разметки aggregateRating: только отзывы, оставленные на этом сайте.
    function getMarkupRating($productName = NULL)
    {
        return $this->buildRating(true, $productName);
    }

    // То, что показываем посетителю: при включённой разметке совпадает с ней.
    function getDisplayRating($productName = NULL)
    {
        return ShopConfig::get()->feature("aggregateRating")
            ? $this->getMarkupRating($productName)
            : $this->getReviewRating($productName);
    }

    // Звезда из спрайта static/icons.svg; data-name совпадает с прежним именем иконки.
    static function star($name)
    {
        $symbol = array("star" => "star", "star-half-outline" => "star-half", "star-outline" => "star-outline")[$name];
        return '<svg class="star-icon" data-name="' . $name . '" aria-hidden="true" focusable="false"><use href="/static/icons.svg?v=1#' . $symbol . '"></use></svg>';
    }

    private function buildRating($onSiteOnly, $productName)
    {
        $count = 0;
        $summedRating = 0;
        foreach ($this->reviews as $review) {
            if (
                $review->rating >= 1 && $review->rating <= 5 && !$review->isSeller()
                && $review->product === $productName && (!$onSiteOnly || $review->isOnSite())
            ) {
                $count++;
                $summedRating += $review->rating;
            }
        }
        if ($count === 0) {
            return NULL;
        }
        $rating = $summedRating / $count;
        // Шкала 0-5: целые звёзды, половинка при дробной части от 0.25 до 0.75.
        $rounded = round($rating * 2) / 2;
        $full = (int) floor($rounded);
        $half = $rounded - $full >= 0.5 ? 1 : 0;
        $ratingElement = '<span class="stars" role="img" aria-label="Рейтинг ' . number_format($rating, 1, ',', '') . ' из 5">'
            . str_repeat(self::star("star"), $full)
            . str_repeat(self::star("star-half-outline"), $half)
            . str_repeat(self::star("star-outline"), 5 - $full - $half)
            . '</span>';
        $declination = Util::declOfNum($count, array("отзыв", "отзыва", "отзывов"));
        return new ReviewRating($ratingElement, $count, $rating, $declination);
    }
}

class ReviewRating
{
    public $element;
    public $count;
    public $rating;
    public $declination;

    function __construct($element, $count, $rating, $declination)
    {
        $this->element = $element;
        $this->count = $count;
        $this->rating = $rating;
        $this->declination = $declination;
    }
}
