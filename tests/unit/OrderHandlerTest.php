<?php

require_once __DIR__ . "/../../model/orderHandler.php";
require_once __DIR__ . "/../../model/productService.php";

use model\OrderHandler;
use model\ProductService;
use model\ShopConfig;
use model\Turnstile;

class OrderHandlerTest extends TestCase
{

    private $sent = array();
    private $mailResult = true;

    protected function setUp()
    {
        $this->sent = array();
        $this->mailResult = true;
    }

    private function handler($captchaOk = true, $recipients = array("to" => "owner@example.test", "cc" => array("cc1@example.test", "cc2@example.test")))
    {
        $turnstile = new Turnstile("secret", "https://verify.test/", function () use ($captchaOk) {
            return json_encode(array("success" => $captchaOk));
        });
        $shop = ShopConfig::fromArray(array("orders" => $recipients));
        return new OrderHandler($turnstile, $shop, function ($to, $subject, $message, $headers) {
            $this->sent[] = compact("to", "subject", "message", "headers");
            return $this->mailResult;
        });
    }

    private function product()
    {
        return (new ProductService($this->fixture("products.json")))->getProduct("sport");
    }

    private function post(array $override = array())
    {
        return array_merge(array(
            "modalOrderName" => "Иван Иванов",
            "modalOrderEmail" => "ivan@mail.ru",
            "modalOrderPhone" => "+7 912 857 17 28",
            "modalOrderAmount" => "2",
            "modalOrderComment" => "Позвоните после 18:00",
            "modalOrderProduct" => "Ледобур титановый на 130 мм - «Спорт»",
            "modalOrderPrice" => "20000",
            "modalOrderSku" => "SPT-130",
            "cf-turnstile-response" => "token"
        ), $override);
    }

    public function testValidOrderIsSentAndDescribed()
    {
        $result = $this->handler()->handle($this->post(), $this->product(), "203.0.113.5");
        $this->assertTrue($result->ok);
        $this->assertNull($result->error);
        $this->assertSame("ivan@mail.ru", $result->email);
        $this->assertSame(2, $result->quantity);
        $this->assertSame("SPT-130", $result->config->sku);
        $this->assertCount(1, $this->sent);
        $this->assertSame("owner@example.test", $this->sent[0]["to"]);
    }

    public function testMailFormatIsUnchanged()
    {
        $this->handler()->handle($this->post(), $this->product());
        $mail = $this->sent[0];
        $this->assertSame("Заказ с сайта ledobur.com на Ледобур титановый на 130 мм - «Спорт»", $mail["subject"]);
        $this->assertSame(
            "<html><head><title>Заказ на Ледобур титановый на 130 мм - «Спорт»</title></head><body>"
            . "<p>/// НОВЫЙ ЗАКАЗ С САЙТА LEDOBUR.COM<br/>/// ОТВЕЧАТЬ НА ПОЧТУ ЗАКАЗЧИКА (указано ниже)</p>"
            . "<p>Заказ: <strong>Ледобур титановый на 130 мм - «Спорт»</strong></p>"
            . "<br/><strong>Имя:</strong> Иван Иванов"
            . "<br/><strong>Почта заказчика:</strong> <a href='mailto:ivan@mail.ru'>ivan@mail.ru</a>"
            . "<br/><strong>Количество:</strong> 2 шт."
            . "<br/><strong>Телефон:</strong> +7 912 857 17 28"
            . "<br/><strong>Комментарий:</strong> Позвоните после 18:00</body></html>",
            $mail["message"]
        );
        $this->assertSame("MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: <info@ledobur.com>\r\nCc: cc1@example.test,cc2@example.test\r\n", $mail["headers"]);
    }

    public function testQuotesAreRealCharactersNotEntities()
    {
        $this->handler()->handle($this->post(array(
            "modalOrderProduct" => 'Ледобур титановый на 130 мм - "Спорт", левого вращения',
            "modalOrderComment" => 'Ножи "Тонар" и <b>'
        )), $this->product());
        $mail = $this->sent[0];
        $this->assertSame('Заказ с сайта ledobur.com на Ледобур титановый на 130 мм - "Спорт", левого вращения', $mail["subject"]);
        $this->assertContains('<strong>Ледобур титановый на 130 мм - "Спорт", левого вращения</strong>', $mail["message"]);
        $this->assertContains('Ножи "Тонар" и &lt;b&gt;', $mail["message"]);
        $this->assertNotContains("quot", $mail["message"]);
        $this->assertNotContains("quot", $mail["subject"]);
    }

    public function testInputsThatUsedToBeRejectedAreSent()
    {
        // Регрессия B2: эти тексты раньше принимались за ссылки.
        $cases = array(
            array("modalOrderComment" => "Длина шнека 1.5 м"),
            array("modalOrderComment" => "пишите ivan@mail.ru"),
            array("modalOrderName" => "Ivanov I.I."),
            array("modalOrderPhone" => "+7 912.857.17.28")
        );
        foreach ($cases as $index => $override) {
            $result = $this->handler()->handle($this->post($override), $this->product());
            $this->assertTrue($result->ok, json_encode($override, JSON_UNESCAPED_UNICODE));
        }
        $this->assertCount(count($cases), $this->sent);
    }

    public function testLinksAreRejectedWithAVisibleError()
    {
        foreach (array("modalOrderName", "modalOrderComment", "modalOrderPhone") as $field) {
            $result = $this->handler()->handle($this->post(array($field => "http://x.ru")), $this->product());
            $this->assertFalse($result->ok, $field);
            $this->assertContains("ссылок", $result->error);
        }
        $this->assertCount(0, $this->sent, "nothing is sent and success is never faked");
    }

    public function testMissingOrInvalidEmailIsRejected()
    {
        foreach (array("", "   ", "not-an-email", "a@b", "ivan@mail.ru\r\nBcc: spam@x.ru") as $email) {
            $result = $this->handler()->handle($this->post(array("modalOrderEmail" => $email)), $this->product());
            $this->assertFalse($result->ok, json_encode($email));
            $this->assertContains("электронной почты", $result->error);
        }
        $post = $this->post();
        unset($post["modalOrderEmail"]);
        $this->assertFalse($this->handler()->handle($post, $this->product())->ok);
        $this->assertFalse($this->handler()->handle($this->post(array("modalOrderEmail" => array("a@b.ru"))), $this->product())->ok);
        $this->assertCount(0, $this->sent);
    }

    public function testFailedCaptchaSendsNothing()
    {
        $result = $this->handler(false)->handle($this->post(), $this->product());
        $this->assertFalse($result->ok);
        $this->assertContains("Проверка не пройдена", $result->error);
        $post = $this->post();
        unset($post["cf-turnstile-response"]);
        $this->assertFalse($this->handler()->handle($post, $this->product())->ok);
        $this->assertCount(0, $this->sent);
    }

    public function testUnknownProductIsRejected()
    {
        $result = $this->handler()->handle($this->post(), NULL);
        $this->assertFalse($result->ok);
        $this->assertCount(0, $this->sent);
    }

    public function testEmptyOrderProductIsRejected()
    {
        $this->assertFalse($this->handler()->handle($this->post(array("modalOrderProduct" => "  ")), $this->product())->ok);
        $this->assertCount(0, $this->sent);
    }

    public function testValuesAreEscapedAndLimited()
    {
        $this->handler()->handle($this->post(array(
            "modalOrderName" => "<b>Иван</b>",
            "modalOrderComment" => str_repeat("я", 1500),
            "modalOrderPhone" => str_repeat("1", 40)
        )), $this->product());
        $message = $this->sent[0]["message"];
        $this->assertContains("&lt;b&gt;Иван&lt;/b&gt;", $message);
        $this->assertNotContains("<b>Иван", $message);
        $this->assertContains(str_repeat("я", 1000), $message);
        $this->assertNotContains(str_repeat("я", 1001), $message);
        $this->assertContains(str_repeat("1", 20), $message);
        $this->assertNotContains(str_repeat("1", 21), $message);
    }

    public function testQuantityIsClamped()
    {
        foreach (array("0" => 1, "-5" => 1, "abc" => 1, "7" => 7, "500" => 50) as $input => $expected) {
            $result = $this->handler()->handle($this->post(array("modalOrderAmount" => $input)), $this->product());
            $this->assertSame($expected, $result->quantity, $input);
        }
        $post = $this->post();
        unset($post["modalOrderAmount"]);
        $this->assertSame(1, $this->handler()->handle($post, $this->product())->quantity);
    }

    public function testOptionalFieldsAreOmittedFromTheMail()
    {
        $this->handler()->handle($this->post(array("modalOrderName" => "", "modalOrderPhone" => "", "modalOrderComment" => "")), $this->product());
        $message = $this->sent[0]["message"];
        $this->assertNotContains("Имя:", $message);
        $this->assertNotContains("Телефон:", $message);
        $this->assertNotContains("Комментарий:", $message);
        $this->assertContains("Почта заказчика:", $message);
    }

    public function testSubjectCannotInjectHeaders()
    {
        $this->handler()->handle($this->post(array("modalOrderProduct" => "Ледобур\r\nBcc: spam@x.ru")), $this->product());
        $this->assertNotContains("\n", $this->sent[0]["subject"]);
        $this->assertNotContains("\r", $this->sent[0]["subject"]);
    }

    public function testNoCcHeaderWithoutRecipients()
    {
        $this->handler(true, array("to" => "owner@example.test", "cc" => array()))->handle($this->post(), $this->product());
        $this->assertNotContains("Cc:", $this->sent[0]["headers"]);
    }

    public function testMissingRecipientIsAnErrorNotAFakeSuccess()
    {
        $result = $this->handler(true, array("to" => NULL, "cc" => array()))->handle($this->post(), $this->product());
        $this->assertFalse($result->ok);
        $this->assertCount(0, $this->sent);
    }

    public function testMailFailureIsReported()
    {
        $this->mailResult = false;
        $result = $this->handler()->handle($this->post(), $this->product());
        $this->assertFalse($result->ok);
        $this->assertContains("Не удалось отправить", $result->error);
    }

    public function testOrderConfigFallsBackToPriceThenPreferred()
    {
        $byPrice = $this->handler()->handle($this->post(array("modalOrderSku" => "", "modalOrderPrice" => "18000")), $this->product());
        $this->assertSame("SPT-110", $byPrice->config->sku);
        $fallback = $this->handler()->handle($this->post(array("modalOrderSku" => "nope", "modalOrderPrice" => "1")), $this->product());
        $this->assertSame("SPT-130", $fallback->config->sku);
    }

    public function testCreateWiresTheRealCollaborators()
    {
        $this->assertTrue(OrderHandler::create() instanceof OrderHandler);
    }
}
