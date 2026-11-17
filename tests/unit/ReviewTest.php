<?php

require_once __DIR__ . "/../../model/review.php";

use model\Review;

class ReviewTest extends TestCase
{

    public function testRatingElementStarsAndLabel()
    {
        $review = new Review(1, "A", mktime(0, 0, 0, 3, 5, 2021), "t", 4, false, NULL);
        $html = $review->getRatingElement();
        $this->assertSame(4, substr_count($html, 'name="star"'));
        $this->assertSame(1, substr_count($html, 'name="star-outline"'));
        $this->assertContains("Хорошо", $html);
        $this->assertNotContains("Хорошо", $review->getRatingElement(false));
    }

    public function testRatingLabels()
    {
        $labels = array(5 => "Отлично", 4 => "Хорошо", 3 => "Удовлетворительно", 2 => "Плохо", 1 => "Очень плохо");
        foreach ($labels as $rating => $label) {
            $this->assertContains($label, (new Review(1, "A", 0, "t", $rating, false, NULL))->getRatingElement());
        }
        $this->assertNotContains("<span", (new Review(1, "A", 0, "t", 0, false, NULL))->getRatingElement());
    }

    public function testDateIsFormattedInTheShopTimezone()
    {
        $review = new Review(1, "A", strtotime("2021-03-05T00:00:00"), "t", 5, false, NULL);
        $this->assertSame("05.03.2021", $review->getDate());
    }

    public function testSourceAndSellerFlags()
    {
        $this->assertTrue((new Review(1, "A", 0, "t", 5, false, NULL, "site"))->isOnSite());
        $this->assertFalse((new Review(1, "A", 0, "t", 5, false, NULL, "tiu"))->isOnSite());
        $this->assertFalse((new Review(1, "A", 0, "t", 5, false, NULL))->isOnSite());
        $this->assertTrue((new Review(1, "Комментарий продавца", 0, "t", 5, false, NULL))->isSeller());
        $this->assertFalse((new Review(1, "Иван", 0, "t", 5, false, NULL))->isSeller());
    }

    public function testRepliesStartEmpty()
    {
        $review = new Review(1, "A", 0, "t", 5, false, NULL, NULL, 7);
        $this->assertSame(array(), $review->replies);
        $this->assertSame(7, $review->replyTo);
    }
}
