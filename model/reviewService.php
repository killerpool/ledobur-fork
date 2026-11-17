<?php

namespace model;

include_once __DIR__ . "/productService.php";
include_once __DIR__ . "/review.php";
include_once __DIR__ . "/util.php";

use Util as Util;
use model\ProductService as ProductService;

class ReviewService
{

    public $reviews;
    private $productService;

    function __construct()
    {
        $this->productService = new ProductService();
        $reviewsString = file_get_contents(__DIR__ . "/review.json");
        $reviewsJson = json_decode($reviewsString, true);
        $this->reviews = array();
        foreach ($reviewsJson as $item) {
            if (isset($item["text"]) && !Util::strictEmpty($item["text"])) {
                $author = isset($item["author"]) && !Util::strictEmpty($item["author"])
                    ? $item["author"]
                    : "Покупатель";
                $isHome = isset($item["home"]) && $item["home"] === true;
                $id = $item["id"];
                $product = "standard";
                if (isset($item["product"]) && !Util::strictEmpty($item["product"])) {
                    $product = $item["product"];
                } else if ($id % 7 == 0) {
                    $product = "heinola";
                } else if ($id % 8 == 0) {
                    $product = "novasystem";
                }
                $review = new Review($id, $author, strtotime($item["date"]), $item["text"], (int) $item["rating"], $isHome, $product);
                array_push($this->reviews, $review);
            }
        }
    }

    function getReviews($ratingMin, $isHome = false, $product = NULL)
    {
        $result = array();
        foreach ($this->reviews as $review) {
            if (
                $review->rating >= $ratingMin &&
                (!$isHome || $review->isHome && !$review->isSeller()) &&
                (is_null($product) || Util::strictEmpty($product) || $product === $review->product)
            ) {
                array_push($result, $review);
            }
        }
        // if ($isHome) {
        //     shuffle($result);
        // } else {
            
        // }
        usort($result, function ($first, $second) {
            $firstTime = (int) $first->date;
            $secondTime = (int) $second->date;
            if ($firstTime > $secondTime) {
                return -1;
            } elseif ($firstTime < $secondTime) {
                return 1;
            } else {
                return 0;
            }
        });
        return $result;
    }

    function compareReviewsByDate($a, $b)
    {
        return strcmp($a->name, $b->name);
    }

    function getMenu($ratingMin, $productName = NULL)
    {
        $count = 0;
        $result = array();
        foreach ($this->reviews as $review) {
            if ($review->rating >= $ratingMin) {
                if (!isset($result[$review->product])) {
                    $result[$review->product] = 1;
                    $count++;
                } else if (!$review->isSeller()) {
                    $count++;
                    $result[$review->product]++;
                }
            }
        }
        $menu = Util::strictEmpty($productName)
            ? "<span class='p-1'>Все отзывы (" . $count . ")</span>"
            : "<span class='p-1'><a href='/review'>Все отзывы</a> (" . $count . ")</span>";
        foreach (array_keys($result) as $key) {
            $displayName = $this->productService->getProduct($key)->displayName;
            if ($key !==  $productName) {
                $menu .= "<span product='" . $productName . "' class='p-1'><a href='/review?product=" . $key . "'>" . $displayName . "</a> (" . $result[$key] . ")</span>";
            } else {
                $menu .= "<span class='p-1'>" . $displayName . " (" . $result[$key] . ")</span>";
            }
        }
        return $menu;
    }

    function getReviewRating($ratingMin, $productName = NULL)
    {
        $count = 0;
        $summedRating = 0;
        foreach ($this->reviews as $review) {
            if ($review->rating >= $ratingMin && $review->product === $productName) {
                $count++;
                $summedRating += $review->rating;
            }
        }
        if ($count === 0) {
            return NULL;
        }
        $rating = $summedRating / $count;
        $ratingElement = "";
        $ratingElementCount = 0;
        for ($i = 0; $i < $ratingMin; $i++) {
            $ratingElement .= '<ion-icon class="align-self-center" name="star"></ion-icon>';
            $ratingElementCount++;
        }
        $add = 0;
        while ($ratingMin + $add <= 5) {
            if (($rating > $ratingMin + $add + 0.5) && ($rating < $ratingMin + $add + 1)) {
                $ratingElement .= '<ion-icon class="align-self-center" name="star-half-outline"></ion-icon>';
                $ratingElementCount++;
            } else if ($rating >= $ratingMin + $add + 1) {
                $ratingElement .= '<ion-icon class="align-self-center" name="star"></ion-icon>';
                $ratingElementCount++;
            }
            $add++;
        }
        while ($ratingElementCount < 5) {
            $ratingElement .= '<ion-icon class="align-self-center" name="star-outline"></ion-icon>';
            $ratingElementCount++;
        }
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
