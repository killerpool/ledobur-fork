<?php
header('X-Robots-Tag: noindex, nofollow');
require_once __DIR__ . "/../model/adminSession.php";
require_once __DIR__ . "/../model/loginThrottle.php";
require_once __DIR__ . "/../model/secrets.php";

use model\AdminSession as AdminSession;
use model\LoginThrottle as LoginThrottle;
use model\Secrets as Secrets;

AdminSession::start();
if (AdminSession::isLoggedIn()) {
    header('Location: /hive');
    exit;
}
$loginError = NULL;
if (isset($_POST['submit'])) {
    // Пять неудач с одного адреса закрывают вход на пять минут.
    $throttle = new LoginThrottle(getenv("LEDOBUR_THROTTLE_FILE") ?: sys_get_temp_dir() . "/ledobur-login-throttle.json");
    $loginIp = $_SERVER['REMOTE_ADDR'] ?? "";
    if ($throttle->isLocked($loginIp)) {
        http_response_code(429);
        $loginError = "Слишком много попыток входа. Повторите через несколько минут.";
    } elseif (Secrets::get()->verifyAdmin($_POST['username'] ?? "", $_POST['password'] ?? "")) {
        $throttle->reset($loginIp);
        AdminSession::login();
        header('Location: /hive');
        exit;
    } else {
        $throttle->recordFailure($loginIp);
        $loginError = "Пароль и имя введены неправильно";
    }
}
include_once "header/head.php";
?>
<div class="container p-5">
    <h3 class="text-center">Вход</h3>
    <?php if (!is_null($loginError)) { ?>
        <div class='alert alert-danger'><?php echo seoEscape($loginError); ?></div>
    <?php } ?>
    <form action="" method="post">
        <div class="form-group">
            <label for="username">Имя:</label>
            <input type="text" class="form-control" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="pwd">Пароль:</label>
            <input type="password" class="form-control" id="pwd" name="password" required>
        </div>
        <button type="submit" name="submit" class="btn btn-primary">Войти</button>
    </form>
</div>
<?php
include_once "footer.html";
?>