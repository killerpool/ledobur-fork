<?php
// Хэш пароля администратора для ledobur-secrets.php или config.json: php tools/hash-password.php
if (PHP_SAPI !== 'cli') {
    exit;
}
fwrite(STDERR, "Пароль: ");
$password = trim((string) fgets(STDIN));
if ($password === "") {
    fwrite(STDERR, "Пустой пароль\n");
    exit(1);
}
echo password_hash($password, PASSWORD_DEFAULT), "\n";
