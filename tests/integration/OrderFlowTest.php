<?php

require_once __DIR__ . "/../support/Http.php";

// Заказ и отзыв целиком: капча, письма, Post/Redirect/Get, повторная загрузка страницы.
class OrderFlowTest extends TestCase
{

    private static $site;

    protected function setUp()
    {
        if (is_null(self::$site)) {
            self::$site = TestSite::start();
            register_shutdown_function(function () {
                self::$site->stop();
            });
        }
        self::$site->clearCookies();
        @unlink(self::$site->mailLog);
    }

    private function order(array $override = array())
    {
        return array_merge(array(
            "modalOrderName" => "Иван Иванов",
            "modalOrderEmail" => "ivan@mail.ru",
            "modalOrderPhone" => "+7 912 857 17 28",
            "modalOrderAmount" => "1",
            "modalOrderComment" => "",
            "modalOrderProduct" => "Ледобур титановый на 130 мм - Спорт",
            "modalOrderPrice" => "21800",
            "modalOrderSku" => "SPT-130",
            "cf-turnstile-response" => "good-token"
        ), $override);
    }

    public function testSuccessfulOrderRedirectsAndShowsTheBannerOnce()
    {
        $response = self::$site->post("/product?name=sport", $this->order());
        $this->assertSame(303, $response[0]);
        $location = $response[1]["location"][0];
        $this->assertMatches('~^/product\?name=sport&d=\d+(&mod=[^&]+)?&ordered=1$~', $location);
        $this->assertCount(1, self::$site->sentMail());

        $page = self::$site->get($location);
        $this->assertSame(200, $page[0]);
        $this->assertContains("Спасибо за заказ!", $page[2]);
        $this->assertContains("ivan@mail.ru", $page[2]);
        $this->assertContains('"purchase"', $page[2], "the purchase event fires on the confirmation page");

        $reload = self::$site->get($location);
        $this->assertNotContains("Спасибо за заказ!", $reload[2], "F5 does not repeat the banner");
        $this->assertNotContains('"purchase"', $reload[2], "F5 does not repeat the analytics event");
        $this->assertNotContains("Проверка не пройдена", $reload[2], "F5 does not ask for a new captcha");
        $this->assertCount(1, self::$site->sentMail(), "F5 does not resend the order");
    }

    public function testTheOrderEmailHasTheDocumentedShape()
    {
        self::$site->post("/product?name=sport", $this->order(array("modalOrderComment" => "Длина шнека 1.5 м")));
        $mail = self::$site->sentMail()[0];
        $this->assertSame("imuseev@mail.ru", $mail["to"]);
        $this->assertSame("Заказ с сайта ledobur.com на Ледобур титановый на 130 мм - Спорт", $mail["subject"]);
        $this->assertContains("<strong>Почта заказчика:</strong> <a href='mailto:ivan@mail.ru'>ivan@mail.ru</a>", $mail["message"]);
        $this->assertContains("<strong>Комментарий:</strong> Длина шнека 1.5 м", $mail["message"]);
        $this->assertContains("Cc: faithfulbug@gmail.com,n.museeva@gmail.com", $mail["headers"]);
    }

    public function testOrderWithoutAValidEmailIsNeverConfirmed()
    {
        foreach (array("", "not-an-email") as $email) {
            $response = self::$site->post("/product?name=sport", $this->order(array("modalOrderEmail" => $email)));
            $this->assertSame(200, $response[0]);
            $this->assertContains("Заказ не отправлен", $response[2]);
            $this->assertNotContains("Спасибо за заказ", $response[2]);
        }
        $this->assertCount(0, self::$site->sentMail());
    }

    public function testRejectedOrderKeepsWhatTheCustomerTyped()
    {
        $response = self::$site->post("/product?name=sport", $this->order(array("modalOrderComment" => "http://spam.ru", "modalOrderName" => "Пётр Первый")));
        $this->assertContains("не должны содержать ссылок", $response[2]);
        $this->assertContains('value="Пётр Первый"', $response[2]);
        $this->assertContains("http://spam.ru</textarea>", $response[2]);
        $this->assertContains('$("#modalOrder").modal("show")', $response[2], "the form is reopened");
        $this->assertCount(0, self::$site->sentMail());
    }

    public function testBadCaptchaSendsNothing()
    {
        $response = self::$site->post("/product?name=sport", $this->order(array("cf-turnstile-response" => "forged")));
        $this->assertContains("Проверка не пройдена", $response[2]);
        $this->assertNotContains("Спасибо за заказ", $response[2]);
        $missing = $this->order();
        unset($missing["cf-turnstile-response"]);
        $this->assertContains("Проверка не пройдена", self::$site->post("/product?name=sport", $missing)[2]);
        $this->assertCount(0, self::$site->sentMail());
    }

    public function testOrderOnTheCatalogPageIsRejected()
    {
        $response = self::$site->post("/product", $this->order());
        $this->assertSame(200, $response[0]);
        $this->assertContains("Заказ не отправлен", $response[2]);
        $this->assertCount(0, self::$site->sentMail());
    }

    public function testConfirmationBannerCannotBeForgedWithTheUrlAlone()
    {
        $page = self::$site->get("/product?name=sport&ordered=1");
        $this->assertNotContains("Спасибо за заказ!", $page[2]);
        $this->assertNotContains('"purchase"', $page[2]);
    }

    public function testBannerEscapesTheEmail()
    {
        $response = self::$site->post("/product?name=sport", $this->order(array("modalOrderEmail" => "o'brien@mail.ru")));
        $this->assertSame(303, $response[0]);
        $page = self::$site->get($response[1]["location"][0]);
        $this->assertContains("o&#039;brien@mail.ru", $page[2]);
        $this->assertNotContains("o'brien@mail.ru</", $page[2]);
    }

    public function testReviewWithoutATokenSendsNothing()
    {
        $response = self::$site->post("/review", array("modalReviewName" => "Пётр", "modalReviewProduct" => "sport", "modalReviewValue" => "5", "modalReviewComment" => "Хорошо"));
        $this->assertSame(200, $response[0]);
        $this->assertContains("Отзыв не отправлен", $response[2]);
        $this->assertContains("Проверка не пройдена", $response[2]);
        $this->assertContains("Хорошо</textarea>", $response[2], "the text is not lost");
        $this->assertCount(0, self::$site->sentMail());
    }

    public function testReviewIsEscapedRedirectedAndShownOnce()
    {
        $form = array("modalReviewName" => "Пётр", "modalReviewProduct" => "sport", "modalReviewValue" => "4", "modalReviewComment" => "<b>x</b>", "cf-turnstile-response" => "good-token");
        $response = self::$site->post("/review?product=sport", $form);
        $this->assertSame(303, $response[0]);
        $this->assertSame("/review?product=sport&reviewed=1", $response[1]["location"][0]);
        $mail = self::$site->sentMail();
        $this->assertCount(1, $mail);
        $this->assertContains("&lt;b&gt;x&lt;/b&gt;", $mail[0]["message"]);
        $this->assertNotContains("<b>x</b>", $mail[0]["message"]);

        $page = self::$site->get($response[1]["location"][0]);
        $this->assertContains("Ваш отзыв будет принят", $page[2]);
        $this->assertNotContains("Ваш отзыв будет принят", self::$site->get($response[1]["location"][0])[2], "F5 shows nothing");
        $this->assertCount(1, self::$site->sentMail());
    }

    public function testReviewWithAnUnknownProductOrRatingIsRejected()
    {
        $base = array("modalReviewName" => "П", "modalReviewComment" => "ok", "cf-turnstile-response" => "good-token");
        $this->assertContains("Отзыв не отправлен", self::$site->post("/review", $base + array("modalReviewProduct" => "nope", "modalReviewValue" => "5"))[2]);
        $this->assertContains("Отзыв не отправлен", self::$site->post("/review", $base + array("modalReviewProduct" => "sport", "modalReviewValue" => "9"))[2]);
        $this->assertCount(0, self::$site->sentMail());
    }
}
