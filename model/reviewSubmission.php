<?php

namespace model;

require_once __DIR__ . "/mailer.php";
require_once __DIR__ . "/productService.php";
require_once __DIR__ . "/shopConfig.php";
require_once __DIR__ . "/turnstile.php";
require_once __DIR__ . "/util.php";

use Util as Util;

// Отзыв с формы: письмо владельцу на модерацию. Ничего не выводит.
class ReviewSubmission
{

    private $products;
    private $turnstile;
    private $shop;
    private $mailer;

    // $mailer: function ($to, $subject, $message, $headers) -> bool
    public function __construct(ProductService $products, Turnstile $turnstile, ShopConfig $shop, $mailer)
    {
        $this->products = $products;
        $this->turnstile = $turnstile;
        $this->shop = $shop;
        $this->mailer = $mailer;
    }

    public static function create(ProductService $products)
    {
        return new ReviewSubmission($products, Turnstile::fromSecrets(), ShopConfig::get(), array("model\\Mailer", "send"));
    }

    private static function escape($value, $limit)
    {
        $value = is_string($value) ? trim($value) : "";
        return htmlspecialchars(mb_substr($value, 0, $limit), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // Возвращает NULL, если письмо отправлено, иначе текст ошибки для посетителя.
    public function handle(array $post, $remoteIp = "")
    {
        if (!$this->turnstile->verify($post["cf-turnstile-response"] ?? "", $remoteIp)) {
            return "Проверка не пройдена. Подтвердите, что вы не робот, и попробуйте снова.";
        }
        $productName = $post["modalReviewProduct"] ?? NULL;
        $product = is_string($productName) ? $this->products->getProduct($productName) : NULL;
        $rating = filter_var($post["modalReviewValue"] ?? NULL, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1, "max_range" => 5)));
        if (is_null($product) || $rating === false) {
            return "Выберите ледобур и оценку из списка.";
        }
        $name = self::escape($post["modalReviewName"] ?? "", 100);
        $comment = self::escape($post["modalReviewComment"] ?? "", 3000);
        if (Util::strictEmpty($comment)) {
            return "Напишите текст отзыва.";
        }
        if (Util::containsLink($name) || Util::containsLink($comment)) {
            return "Отзыв и имя не должны содержать ссылок.";
        }
        $recipients = $this->shop->reviewRecipients();
        if (is_null($recipients["to"])) {
            error_log("ReviewSubmission: reviews.to is not set in shop.json");
            return "Не удалось отправить отзыв. Попробуйте позже.";
        }
        $mail = self::buildMail($product->getSeoName(), $name, $rating, $comment, $recipients["cc"]);
        if (!call_user_func($this->mailer, $recipients["to"], $mail["subject"], $mail["message"], $mail["headers"])) {
            error_log("ReviewSubmission: mail() failed");
            return "Не удалось отправить отзыв. Попробуйте позже.";
        }
        return NULL;
    }

    // Все значения уже экранированы, кроме названия товара: оно берётся из данных и экранируется здесь.
    public static function buildMail($productTitle, $name, $rating, $comment, array $cc)
    {
        $title = htmlspecialchars($productTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $subject = str_ireplace(array("\r", "\n", '%0A', '%0D'), '', "Отзыв с сайта ledobur.com на " . $productTitle);
        $messageHeader = "<html><head><title>Отзыв на " . $title . "</title></head><body>";
        $messageHeader .= "<p>/// ЭТО ПИСЬМО ОТПРАВЛЕННО С САЙТА LEDOBUR.COM АВТОМАТИЧЕСКИ<br/>/// НЕ ОТВЕЧАТЬ</p>";
        $messageHeader .= "<p>Ледобур: <strong>" . $title . "</strong></p>";
        $messages = array($messageHeader);
        if (!Util::strictEmpty($name)) {
            array_push($messages, "Имя: " . $name);
        }
        array_push($messages, "Оценка: " . $rating);
        array_push($messages, "Комментарий: " . $comment);
        $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: <info@ledobur.com>\r\n";
        if (count($cc) > 0) {
            $headers .= "Cc: " . str_replace(array("\r", "\n"), "", implode(",", $cc)) . "\r\n";
        }
        $message = str_replace("\n.", "\n..", implode("<br/>", $messages) . "</body></html>");
        return array("subject" => $subject, "message" => $message, "headers" => $headers);
    }
}
