<?php

require_once __DIR__ . "/../../model/reviewService.php";

use model\Review;
use model\ReviewService;
use model\ProductService;
use model\ShopConfig;

class ReviewServiceTest extends TestCase
{

    protected function tearDown()
    {
        ShopConfig::override(NULL);
    }

    private function service()
    {
        return new ReviewService(new ProductService($this->fixture("products.json")), $this->fixture("reviews.json"));
    }

    private function ids(array $reviews)
    {
        return array_map(function ($review) {
            return $review->id;
        }, $reviews);
    }

    public function testMalformedEntriesAreSkipped()
    {
        $service = $this->service();
        // 12, 11, 10, 13, 14, 15, 16 остаются; без текста, с битой датой, без id и не-объект пропускаются.
        $this->assertSame(array(12, 11, 10, 13, 14, 15, 16), $this->ids($service->reviews));
    }

    public function testRepliesAreAttachedToTheirReviewNotToTheNeighbour()
    {
        // Регрессия B1: ответ 11 новее отзыва 10, но новее и него есть отзыв 12. Ответ обязан остаться под 10.
        $reviews = $this->service()->getReviews(1, false, "sport");
        $this->assertSame(array(12, 10), $this->ids($reviews));
        $this->assertCount(0, $reviews[0]->replies);
        $this->assertSame(array(11), $this->ids($reviews[1]->replies));
        $this->assertSame("Ответ на отзыв 10", $reviews[1]->replies[0]->text);
    }

    public function testRepliesAreNotListedAsReviews()
    {
        foreach ($this->service()->getReviews(1) as $review) {
            $this->assertFalse($review->isSeller());
        }
    }

    public function testOrphanRepliesAreDropped()
    {
        $all = $this->service()->getReviews(1);
        foreach ($all as $review) {
            $this->assertCount(0, array_filter($review->replies, function ($reply) {
                return in_array($reply->id, array(14, 15), true);
            }));
        }
    }

    public function testNewestFirst()
    {
        $this->assertSame(array(12, 10, 13, 16), $this->ids($this->service()->getReviews(1)));
    }

    public function testRatingFilter()
    {
        $this->assertSame(array(12, 10, 13), $this->ids($this->service()->getReviews(4)));
        $this->assertSame(array(12, 10), $this->ids($this->service()->getReviews(5)));
    }

    public function testHomeFilter()
    {
        $this->assertSame(array(10, 13), $this->ids($this->service()->getReviews(4, true)));
    }

    public function testProductFilterIgnoresBlankProduct()
    {
        $service = $this->service();
        $this->assertSame(array(16), $this->ids($service->getReviews(1, false, "schnecke-mora")));
        $this->assertCount(4, $service->getReviews(1, false, ""));
        $this->assertCount(0, $service->getReviews(1, false, "unknown"));
    }

    public function testReviewCountSkipsSellerReplies()
    {
        $service = $this->service();
        $this->assertSame(4, $service->getReviewCount());
        $this->assertSame(2, $service->getReviewCount("sport"));
        $this->assertSame(0, $service->getReviewCount("fork"));
    }

    public function testRatings()
    {
        $service = $this->service();
        $rating = $service->getReviewRating("sport");
        $this->assertSame(2, $rating->count);
        $this->assertSame(5.0, (float) $rating->rating);
        $this->assertSame("отзыва", $rating->declination);
        $this->assertSame(5, substr_count($rating->element, '"star"'));
        $this->assertNull($service->getReviewRating("fork"));
        $bad = $service->getReviewRating("schnecke-mora");
        $this->assertSame(2.0, (float) $bad->rating);
        $this->assertSame(2, substr_count($bad->element, 'name="star"'));
        $this->assertSame(3, substr_count($bad->element, 'name="star-outline"'));
    }

    public function testMarkupRatingCountsOnlyReviewsLeftOnTheSite()
    {
        $service = $this->service();
        $this->assertSame(1, $service->getMarkupRating("sport")->count, "only review 10 has source=site");
        $this->assertNull($service->getMarkupRating("schnecke-mora"));
    }

    public function testDisplayRatingFollowsTheAggregateRatingFeature()
    {
        $service = $this->service();
        ShopConfig::override(ShopConfig::fromArray(array("features" => array("aggregateRating" => false))));
        $this->assertSame(2, $service->getDisplayRating("sport")->count);
        ShopConfig::override(ShopConfig::fromArray(array("features" => array("aggregateRating" => true))));
        $this->assertSame(1, $service->getDisplayRating("sport")->count);
    }

    public function testHalfStarsAreRoundedToHalves()
    {
        $dir = $this->tmpDir();
        file_put_contents($dir . "/r.json", json_encode(array(
            array("id" => 1, "date" => "2020-01-01", "text" => "a", "rating" => "5", "product" => "sport"),
            array("id" => 2, "date" => "2020-01-02", "text" => "b", "rating" => "4", "product" => "sport")
        )));
        $rating = (new ReviewService(new ProductService($this->fixture("products.json")), $dir . "/r.json"))->getReviewRating("sport");
        $this->assertSame(4.5, (float) $rating->rating);
        $this->assertSame(1, substr_count($rating->element, "star-half-outline"));
    }

    public function testMenuListsProductsThatHaveReviews()
    {
        $service = $this->service();
        $menu = $service->getMenu(1);
        $this->assertContains("Все отзывы (4)", $menu);
        $this->assertContains("href='/review?product=sport'", $menu);
        $this->assertContains("(2)", $menu);
        $this->assertNotContains("Вилы", $menu, "no reviews for the fork");
        $current = $service->getMenu(1, "sport");
        $this->assertContains("<a href='/review'>Все отзывы</a>", $current);
        $this->assertNotContains("href='/review?product=sport'", $current, "the current product is not a link");
    }

    public function testBrokenReviewFileDoesNotBreakAnything()
    {
        $dir = $this->tmpDir();
        file_put_contents($dir . "/r.json", "[[[");
        $service = new ReviewService(new ProductService($this->fixture("products.json")), $dir . "/r.json");
        $this->assertSame(array(), $service->getReviews(1));
        $this->assertSame(0, $service->getReviewCount());
        $this->assertNull($service->getReviewRating("sport"));
    }

    public function testRealReviewDataIsThreaded()
    {
        $service = new ReviewService();
        $byId = array();
        foreach ($service->reviews as $review) {
            $byId[$review->id] = $review;
        }
        $replies = array_filter($service->reviews, function ($review) {
            return $review->isSeller();
        });
        $this->assertCount(18, $replies);
        foreach ($replies as $reply) {
            $this->assertNotNull($reply->replyTo, "reply " . $reply->id . " has replyTo");
            $this->assertTrue(isset($byId[$reply->replyTo]) && !$byId[$reply->replyTo]->isSeller(), "reply " . $reply->id . " points to a customer review");
        }
        // Регрессия B1 на настоящих данных: ответ 126 стоит под отзывом 127.
        $this->assertSame(array(126), $this->ids($byId[127]->replies));
        $sport = $service->getReviews(1, false, "sport");
        $this->assertCount(25, $sport);
        $shown = array_map(function ($review) {
            return $review->id;
        }, $sport);
        $this->assertTrue(array_search(127, $shown, true) !== false);
        $this->assertCount(0, $byId[128]->replies, "review 128 must not get the reply meant for 127");
    }
}
