<?php

namespace model;

require_once __DIR__ . "/secrets.php";

class Mailer
{

    // Отправка письма. Возвращает true, если письмо принято к отправке.
    public static function send($to, $subject, $message, $headers)
    {
        $logFile = Secrets::get()->mailLogFile();
        if (!is_null($logFile)) {
            $entry = json_encode(array("to" => $to, "subject" => $subject, "headers" => $headers, "message" => $message), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return file_put_contents($logFile, $entry . "\n", FILE_APPEND | LOCK_EX) !== false;
        }
        return mail($to, $subject, $message, $headers);
    }
}
