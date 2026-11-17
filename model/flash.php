<?php

namespace model;

require_once __DIR__ . "/adminSession.php";

// Одноразовые сообщения между запросами (Post/Redirect/Get): кладём в сессию, читаем один раз.
class Flash
{

    public static function set($key, array $data)
    {
        AdminSession::start();
        $_SESSION["flash"][$key] = $data;
    }

    public static function pull($key)
    {
        AdminSession::resume();
        $data = $_SESSION["flash"][$key] ?? NULL;
        unset($_SESSION["flash"][$key]);
        return $data;
    }
}
