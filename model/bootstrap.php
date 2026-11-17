<?php

// Общие настройки запроса: часовой пояс. Подключается из index.php до маршрутизации.
require_once __DIR__ . "/shopConfig.php";

date_default_timezone_set(model\ShopConfig::get()->timezone());
