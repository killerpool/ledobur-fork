<?php
require_once __DIR__ . "/../model/adminSession.php";

model\AdminSession::resume();
model\AdminSession::logout();
header('Location: /');
