<?php
session_start();
if (isset($_SESSION['login'])) {
    header('LOCATION:hive');
    die();
}
if (isset($_POST['submit'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $configString = file_get_contents(__DIR__ . "/../config.json");
    $dataJson = json_decode($configString, true);
    if ($username === $dataJson["username"] && $password === $dataJson["password"]) {
        $_SESSION['login'] = true;
        header('LOCATION:hive');
        die();
    } {
        echo "<div class='alert alert-danger'>Пароль и имя введены неправильно</div>";
    }
}
include_once "header/head.php";
?>
<div class="container p-5">
    <h3 class="text-center">Вход</h3>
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