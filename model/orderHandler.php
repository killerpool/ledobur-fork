<?php

namespace model;

require_once __DIR__ . "/analytics.php";
require_once __DIR__ . "/mailer.php";
require_once __DIR__ . "/product.php";
require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/turnstile.php";
require_once __DIR__ . "/util.php";

use Util as Util;

// Заказ с формы на странице товара: проверка полей, капча, письмо владельцу. Ничего не выводит.
class OrderHandler
{

    private $turnstile;
    private $shop;
    private $mailer;

    // $mailer: function ($to, $subject, $message, $headers) -> bool
    public function __construct(Turnstile $turnstile, ShopConfig $shop, $mailer)
    {
        $this->turnstile = $turnstile;
        $this->shop = $shop;
        $this->mailer = $mailer;
    }

    public static function create()
    {
        return new OrderHandler(Turnstile::fromSecrets(), ShopConfig::get(), array("model\\Mailer", "send"));
    }

    private static function field($post, $key, $limit)
    {
        $value = $post[$key] ?? "";
        $value = is_string($value) ? trim($value) : "";
        return htmlspecialchars(mb_substr($value, 0, $limit), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');
    }

    public function handle(array $post, ?Product $product, $remoteIp = "")
    {
        $result = new OrderResult();
        $token = $post["cf-turnstile-response"] ?? "";
        if (!$this->turnstile->verify($token, $remoteIp)) {
            return $result->fail("Проверка не пройдена. Подтвердите, что вы не робот, и попробуйте снова.");
        }
        if (is_null($product)) {
            return $result->fail("Не удалось определить товар. Выберите ледобур в каталоге и повторите заказ.");
        }
        $email = is_string($post["modalOrderEmail"] ?? NULL) ? filter_var(trim($post["modalOrderEmail"]), FILTER_VALIDATE_EMAIL) : false;
        if ($email === false) {
            return $result->fail("Укажите корректный адрес электронной почты: по нему мы свяжемся с вами.");
        }
        $name = self::field($post, "modalOrderName", 200);
        $phone = self::field($post, "modalOrderPhone", 20);
        $comment = self::field($post, "modalOrderComment", 1000);
        $orderProduct = self::field($post, "modalOrderProduct", 200);
        if (Util::strictEmpty($orderProduct)) {
            return $result->fail("Не удалось определить товар. Обновите страницу и повторите заказ.");
        }
        if (Util::containsLink($name) || Util::containsLink($phone) || Util::containsLink($comment)) {
            return $result->fail("Имя, телефон и примечание не должны содержать ссылок.");
        }
        $quantity = max(1, min(50, (int) ($post["modalOrderAmount"] ?? 1)));

        $recipients = $this->shop->orderRecipients();
        if (is_null($recipients["to"])) {
            error_log("OrderHandler: orders.to is not set in shop.json");
            return $result->fail("Не удалось отправить заказ. Позвоните нам или напишите на почту, указанную на сайте.");
        }
        $mail = self::buildMail($orderProduct, $name, $email, $quantity, $phone, $comment, $recipients["cc"]);
        if (!call_user_func($this->mailer, $recipients["to"], $mail["subject"], $mail["message"], $mail["headers"])) {
            error_log("OrderHandler: mail() failed");
            return $result->fail("Не удалось отправить заказ. Попробуйте ещё раз или позвоните нам.");
        }

        $result->ok = true;
        $result->email = $email;
        $result->quantity = $quantity;
        $result->config = Analytics::resolveOrderConfig($product, $post["modalOrderSku"] ?? NULL, $post["modalOrderPrice"] ?? NULL);
        return $result;
    }

    // В тексте письма кавычки не нужно экранировать: &quot; владелец видел бы словом, а не знаком.
    private static function plainQuotes($escaped)
    {
        return str_replace(array("&quot;", "&#039;"), array('"', "'"), $escaped);
    }

    // Значения уже экранированы (htmlspecialchars). Формат письма не менять: владелец разбирает его глазами.
    public static function buildMail($orderProduct, $name, $email, $quantity, $phone, $comment, array $cc)
    {
        $orderProduct = self::plainQuotes($orderProduct);
        $name = self::plainQuotes($name);
        $phone = self::plainQuotes($phone);
        $comment = self::plainQuotes($comment);
        $subject = str_ireplace(array("\r", "\n", '%0A', '%0D'), '', "Заказ с сайта ledobur.com на " . html_entity_decode($orderProduct, ENT_QUOTES | ENT_HTML401, 'UTF-8'));
        $messageHeader = "<html><head><title>Заказ на " . $orderProduct . "</title></head><body>";
        $messageHeader .= "<p>/// НОВЫЙ ЗАКАЗ С САЙТА LEDOBUR.COM<br/>/// ОТВЕЧАТЬ НА ПОЧТУ ЗАКАЗЧИКА (указано ниже)</p>";
        $messageHeader .= "<p>Заказ: <strong>" . $orderProduct . "</strong></p>";
        $messages = array($messageHeader);
        if (!Util::strictEmpty($name)) {
            array_push($messages, "<strong>Имя:</strong> " . $name);
        }
        array_push($messages, "<strong>Почта заказчика:</strong> " . "<a href='mailto:" . $email . "'>" . $email . "</a>");
        array_push($messages, "<strong>Количество:</strong> " . $quantity . " шт.");
        if (!Util::strictEmpty($phone)) {
            array_push($messages, "<strong>Телефон:</strong> " . $phone);
        }
        if (!Util::strictEmpty($comment)) {
            array_push($messages, "<strong>Комментарий:</strong> " . $comment);
        }
        $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: <info@ledobur.com>\r\n";
        if (count($cc) > 0) {
            $headers .= "Cc: " . str_replace(array("\r", "\n"), "", implode(",", $cc)) . "\r\n";
        }
        $message = str_replace("\n.", "\n..", implode("<br/>", $messages) . "</body></html>");
        return array("subject" => $subject, "message" => $message, "headers" => $headers);
    }
}

class OrderResult
{
    public $ok = false;
    public $error = NULL;
    public $email = NULL;
    public $quantity = 1;
    public $config = NULL;

    public function fail($message)
    {
        $this->ok = false;
        $this->error = $message;
        return $this;
    }
}
