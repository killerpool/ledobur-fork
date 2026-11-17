<?php

require_once __DIR__ . "/../../model/reviewSubmission.php";

use model\ProductService;
use model\ReviewSubmission;
use model\ShopConfig;
use model\Turnstile;

class ReviewSubmissionTest extends TestCase
{

    private $sent = array();
    private $mailResult = true;

    protected function setUp()
    {
        $this->sent = array();
        $this->mailResult = true;
    }

    private function submission($captchaOk = true, $recipients = array("to" => "owner@example.test", "cc" => array("cc@example.test")))
    {
        $turnstile = new Turnstile("secret", "https://verify.test/", function () use ($captchaOk) {
            return json_encode(array("success" => $captchaOk));
        });
        return new ReviewSubmission(new ProductService($this->fixture("products.json")), $turnstile, ShopConfig::fromArray(array("reviews" => $recipients)), function ($to, $subject, $message, $headers) {
            $this->sent[] = compact("to", "subject", "message", "headers");
            return $this->mailResult;
        });
    }

    private function post(array $override = array())
    {
        return array_merge(array(
            "modalReviewName" => "Пётр",
            "modalReviewProduct" => "sport",
            "modalReviewValue" => "5",
            "modalReviewComment" => "Отличный ледобур",
            "cf-turnstile-response" => "token"
        ), $override);
    }

    public function testValidReviewIsSent()
    {
        $this->assertNull($this->submission()->handle($this->post(), "203.0.113.5"));
        $this->assertCount(1, $this->sent);
        $mail = $this->sent[0];
        $this->assertSame("owner@example.test", $mail["to"]);
        $this->assertSame("Отзыв с сайта ledobur.com на Ледобур титановый «Спорт»", $mail["subject"]);
        $this->assertContains("Имя: Пётр", $mail["message"]);
        $this->assertContains("Оценка: 5", $mail["message"]);
        $this->assertContains("Комментарий: Отличный ледобур", $mail["message"]);
        $this->assertContains("Cc: cc@example.test", $mail["headers"]);
    }

    public function testNoTokenMeansNothingIsSent()
    {
        $post = $this->post();
        unset($post["cf-turnstile-response"]);
        $this->assertContains("Проверка не пройдена", $this->submission()->handle($post));
        $this->assertContains("Проверка не пройдена", $this->submission(false)->handle($this->post()));
        $this->assertCount(0, $this->sent);
    }

    public function testHtmlArrivesAsText()
    {
        $this->assertNull($this->submission()->handle($this->post(array("modalReviewComment" => "<b>x</b>", "modalReviewName" => "<i>Пётр</i>"))));
        $message = $this->sent[0]["message"];
        $this->assertContains("&lt;b&gt;x&lt;/b&gt;", $message);
        $this->assertContains("&lt;i&gt;Пётр&lt;/i&gt;", $message);
        $this->assertNotContains("<b>x</b>", $message);
    }

    public function testProductMustExist()
    {
        foreach (array("nope", "", array("sport")) as $product) {
            $this->assertNotNull($this->submission()->handle($this->post(array("modalReviewProduct" => $product))));
        }
        $this->assertCount(0, $this->sent);
    }

    public function testRatingMustBeOneToFive()
    {
        foreach (array("0", "6", "abc", "", "-1", "4.5") as $rating) {
            $this->assertNotNull($this->submission()->handle($this->post(array("modalReviewValue" => $rating))), $rating);
        }
        foreach (array("1", "2", "3", "4", "5") as $rating) {
            $this->assertNull($this->submission()->handle($this->post(array("modalReviewValue" => $rating))), $rating);
        }
    }

    public function testEmptyCommentAndLinksAreRejected()
    {
        $this->assertContains("текст", $this->submission()->handle($this->post(array("modalReviewComment" => "  "))));
        $this->assertContains("ссылок", $this->submission()->handle($this->post(array("modalReviewComment" => "заходи на www.spam.ru"))));
        $this->assertContains("ссылок", $this->submission()->handle($this->post(array("modalReviewName" => "http://x.ru"))));
        $this->assertNull($this->submission()->handle($this->post(array("modalReviewComment" => "Длина 1.5 м, пишите ivan@mail.ru"))));
    }

    public function testMailProblemsAreReported()
    {
        $this->assertNotNull($this->submission(true, array("to" => NULL, "cc" => array()))->handle($this->post()));
        $this->mailResult = false;
        $this->assertContains("Не удалось", $this->submission()->handle($this->post()));
    }

    public function testNameIsOptionalAndLengthIsLimited()
    {
        $this->assertNull($this->submission()->handle($this->post(array("modalReviewName" => "", "modalReviewComment" => str_repeat("я", 4000)))));
        $message = $this->sent[0]["message"];
        $this->assertNotContains("Имя:", $message);
        $this->assertContains(str_repeat("я", 3000), $message);
        $this->assertNotContains(str_repeat("я", 3001), $message);
    }

    public function testSubjectCannotInjectHeaders()
    {
        $mail = ReviewSubmission::buildMail("Ледобур\r\nBcc: x@y.ru", "", 5, "t", array("a@b.ru\r\nBcc: z@y.ru"));
        $this->assertNotContains("\n", $mail["subject"]);
        $this->assertNotContains("\r\nBcc", $mail["headers"], "an address cannot start a new header line");
        $this->assertSame(1, substr_count($mail["headers"], "Cc:"));
    }

    public function testCreateWiresTheRealCollaborators()
    {
        $this->assertTrue(ReviewSubmission::create(new ProductService($this->fixture("products.json"))) instanceof ReviewSubmission);
    }
}
