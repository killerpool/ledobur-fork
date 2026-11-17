<?php

namespace model;

// Сессия сайта: админка, одноразовые сообщения после заказа. Куки с HttpOnly, SameSite=Strict и Secure на HTTPS.
class AdminSession
{

    private static function isHttps()
    {
        return !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"
            || ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";
    }

    // Открывает сессию (и выдаёт куку), если она ещё не открыта.
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(array(
                "lifetime" => 0,
                "path" => "/",
                "secure" => self::isHttps(),
                "httponly" => true,
                "samesite" => "Strict"
            ));
            session_start();
        }
    }

    // Открывает сессию только у тех, у кого она уже есть, чтобы публичные страницы не выдавали куку каждому посетителю.
    public static function resume()
    {
        if (session_status() === PHP_SESSION_NONE && isset($_COOKIE[session_name()])) {
            self::start();
        }
    }

    public static function isLoggedIn()
    {
        return isset($_SESSION["login"]);
    }

    // Вход: новый идентификатор сессии (защита от фиксации) и новый CSRF-токен.
    public static function login()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION["login"] = true;
        unset($_SESSION["csrf"]);
    }

    public static function logout()
    {
        $_SESSION = array();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        if (!headers_sent()) {
            setcookie(session_name(), "", array("expires" => time() - 3600, "path" => "/", "secure" => self::isHttps(), "httponly" => true, "samesite" => "Strict"));
        }
    }

    public static function csrfToken()
    {
        if (!isset($_SESSION["csrf"]) || !is_string($_SESSION["csrf"])) {
            $_SESSION["csrf"] = bin2hex(random_bytes(32));
        }
        return $_SESSION["csrf"];
    }

    public static function verifyCsrf($token)
    {
        return is_string($token) && isset($_SESSION["csrf"]) && is_string($_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], $token);
    }

    // Скрытое поле для формы.
    public static function csrfField()
    {
        return '<input type="hidden" name="csrf" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
