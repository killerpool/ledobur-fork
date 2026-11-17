<?php

namespace model;

require_once __DIR__ . "/secrets.php";

// Проверка токена Cloudflare Turnstile. Общая для форм заказа и отзыва.
class Turnstile
{

    private $secret;
    private $url;
    private $transport;

    // $transport: function ($url, $payload) -> тело ответа или false; по умолчанию curl или потоки PHP.
    public function __construct($secret, $url, $transport = NULL)
    {
        $this->secret = $secret;
        $this->url = $url;
        $this->transport = $transport ?? array($this, "post");
    }

    public static function fromSecrets(?Secrets $secrets = NULL)
    {
        $secrets = $secrets ?? Secrets::get();
        return new Turnstile($secrets->turnstileSecret(), $secrets->turnstileVerifyUrl());
    }

    public function verify($token, $remoteIp = "")
    {
        if (!is_string($token) || trim($token) === "" || is_null($this->secret)) {
            return false;
        }
        $payload = http_build_query(array(
            "secret" => $this->secret,
            "response" => trim($token),
            "remoteip" => $remoteIp
        ));
        $body = call_user_func($this->transport, $this->url, $payload);
        if ($body === false || $body === NULL) {
            return false;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) && ($decoded["success"] ?? NULL) === true;
    }

    private function post($url, $payload)
    {
        if (function_exists("curl_init")) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $body = curl_exec($ch);
            return $body;
        }
        $context = stream_context_create(array(
            "http" => array(
                "method" => "POST",
                "header" => "Content-type: application/x-www-form-urlencoded\r\n",
                "content" => $payload,
                "timeout" => 10
            )
        ));
        return @file_get_contents($url, false, $context);
    }
}
