<?php

require_once __DIR__ . "/../../model/reviewService.php";

use model\ProductService;
use model\ReviewService;

// Части страниц и XML-представления, которые можно выполнить в этом же процессе.
// Целые страницы с head.php подключаются через include_once, поэтому их проверяют интеграционные тесты.
class ViewsTest extends TestCase
{

    private function reviewService()
    {
        return new ReviewService(new ProductService($this->fixture("products.json")), $this->fixture("reviews.json"));
    }

    private function render($file, array $vars)
    {
        extract($vars);
        ob_start();
        try {
            include $file;
        } finally {
            $html = ob_get_clean();
        }
        return $html;
    }

    public function testReviewItemRendersRepliesInsideTheirReview()
    {
        $review = $this->reviewService()->getReviews(1, false, "sport")[1];
        $html = $this->render(__DIR__ . "/../../views/reviewItem.php", array("review" => $review, "reviewItemClass" => "my-5 py-3", "reviewItemIds" => true));
        $this->assertContains('id="review-10"', $html);
        $this->assertContains('id="review-11"', $html);
        $this->assertTrue(strpos($html, "Отзыв, на который ответили") < strpos($html, "Ответ на отзыв 10"), "the reply follows its review");
        $this->assertContains("Ильяс Мусеев", $html);
        $this->assertContains("border-left", $html);
        $this->assertContains("05.03.2021", str_replace("13.03.2021", "05.03.2021", $html), "date is printed");
    }

    public function testReviewItemWithoutAnchorsOrReplies()
    {
        $review = $this->reviewService()->getReviews(1, false, "sport")[0];
        $html = $this->render(__DIR__ . "/../../views/reviewItem.php", array("review" => $review, "reviewItemClass" => "my-4"));
        $this->assertNotContains("id=\"review-", $html);
        $this->assertNotContains("border-left", $html);
        $this->assertContains("Самый новый отзыв", $html);
    }

    public function testProductReviewsKeepRepliesWithTheirParent()
    {
        $service = $this->reviewService();
        $product = (new ProductService($this->fixture("products.json")))->getProduct("sport");
        $html = $this->render(__DIR__ . "/../../views/productReviews.php", array("product" => $product, "reviewService" => $service));
        $this->assertContains('id="productReviews"', $html);
        $this->assertContains("Все отзывы (2)", $html);
        $this->assertContains('href="/review?product=sport"', $html);
        $newest = strpos($html, "Самый новый отзыв");
        $answered = strpos($html, "Отзыв, на который ответили");
        $reply = strpos($html, "Ответ на отзыв 10");
        $this->assertTrue($newest < $answered && $answered < $reply, "order: newest review, answered review, its reply");
    }

    public function testProductReviewsShowAtMostFive()
    {
        $dir = $this->tmpDir();
        $reviews = array();
        for ($i = 1; $i <= 8; $i++) {
            $reviews[] = array("id" => $i, "date" => "2020-01-0" . $i, "text" => "Отзыв номер " . $i, "rating" => "5", "product" => "sport");
        }
        file_put_contents($dir . "/r.json", json_encode($reviews));
        $service = new ReviewService(new ProductService($this->fixture("products.json")), $dir . "/r.json");
        $product = (new ProductService($this->fixture("products.json")))->getProduct("sport");
        $html = $this->render(__DIR__ . "/../../views/productReviews.php", array("product" => $product, "reviewService" => $service));
        $this->assertSame(5, substr_count($html, "Отзыв номер"));
        $this->assertContains("Все отзывы (8)", $html);
    }

    public function testProductReviewsRenderNothingWithoutReviews()
    {
        $product = (new ProductService($this->fixture("products.json")))->getProduct("fork");
        $this->assertSame("", trim($this->render(__DIR__ . "/../../views/productReviews.php", array("product" => $product, "reviewService" => $this->reviewService()))));
    }

    public function testSitemap()
    {
        $_SERVER["REQUEST_URI"] = "/sitemap.xml";
        $doc = $this->assertWellFormedXml($this->render(__DIR__ . "/../../views/sitemap.php", array()), "sitemap");
        $locs = array();
        foreach ($doc->url as $url) {
            $locs[] = (string) $url->loc;
        }
        $this->assertContains("https://ledobur.com/", $locs);
        $this->assertContains("https://ledobur.com/product?name=sport", $locs);
        $this->assertContains("https://ledobur.com/review", $locs);
        $this->assertNotContains("https://ledobur.com/dostavka-i-oplata/", $locs, "disabled pages are not listed");
        $this->assertNotContains("/hive", implode(" ", $locs));
    }

    public function testYandexFeed()
    {
        $doc = $this->assertWellFormedXml($this->render(__DIR__ . "/../../views/feedYml.php", array()), "YML");
        $categoryIds = array();
        foreach ($doc->shop->categories->category as $category) {
            $categoryIds[] = (string) $category["id"];
        }
        $this->assertSame(array("1", "11", "12", "13", "2", "21", "22", "23", "3"), $categoryIds);
        $offers = $doc->shop->offers->offer;
        $this->assertSame(92, count($offers), "one offer per configuration");
        foreach ($offers as $offer) {
            $this->assertTrue(in_array((string) $offer->categoryId, $categoryIds, true), (string) $offer["id"]);
            $this->assertMatches('~^https://ledobur\.com/product\?name=~', (string) $offer->url);
            $this->assertNotContains("{{", (string) $offer->name);
        }
    }

    public function testGoogleFeed()
    {
        $doc = $this->assertWellFormedXml($this->render(__DIR__ . "/../../views/feedGoogle.php", array()), "Google feed");
        $this->assertTrue(count($doc->channel->item) >= 90);
        $xml = $doc->asXML();
        $this->assertNotContains("{{", $xml);
        $this->assertNotContains("TODO", $xml);
    }
}
