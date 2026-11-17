<?php

namespace model;

require_once __DIR__ . "/dataFile.php";

// Логин администратора и ключи сервисов. Лежат вне публичной папки: ../ledobur-secrets.php (возвращает массив).
// Пока файла нет, читаем config.json в корне сайта, чтобы порядок выкладки не имел значения.
// Путь можно задать переменной окружения LEDOBUR_SECRETS.
class Secrets
{

    private static $instance = NULL;
    private $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function get()
    {
        if (is_null(self::$instance)) {
            $path = getenv("LEDOBUR_SECRETS");
            self::$instance = self::fromFiles($path !== false && $path !== "" ? $path : dirname(__DIR__, 2) . "/ledobur-secrets.php", dirname(__DIR__) . "/config.json");
        }
        return self::$instance;
    }

    public static function override(?Secrets $secrets)
    {
        self::$instance = $secrets;
    }

    public static function fromFiles($secretsPath, $fallbackPath)
    {
        $data = is_file($fallbackPath) ? DataFile::read($fallbackPath) : array();
        if (is_file($secretsPath)) {
            $loaded = include $secretsPath;
            if (is_array($loaded)) {
                $data = array_merge($data, $loaded);
            }
        }
        return new Secrets($data);
    }

    private function string($key)
    {
        $value = $this->data[$key] ?? NULL;
        return is_string($value) && $value !== "" ? $value : NULL;
    }

    // Хэш пароля (password_hash); для старого config.json допускается открытый пароль.
    public function verifyAdmin($username, $password)
    {
        $expectedName = $this->string("username");
        $hash = $this->string("passwordHash");
        $plain = $this->string("password");
        if (is_null($expectedName) || (is_null($hash) && is_null($plain))) {
            return false;
        }
        $username = (string) $username;
        $password = (string) $password;
        $nameOk = hash_equals($expectedName, $username);
        $passwordOk = !is_null($hash) ? password_verify($password, $hash) : hash_equals($plain, $password);
        return $nameOk && $passwordOk;
    }

    public function turnstileSecret()
    {
        return $this->string("turnstileSecret");
    }

    // Адрес проверки токенов; по умолчанию Cloudflare. Меняется только для тестов.
    public function turnstileVerifyUrl()
    {
        return $this->string("turnstileVerifyUrl") ?? "https://challenges.cloudflare.com/turnstile/v0/siteverify";
    }

    // Если задан, письма дописываются в этот файл вместо отправки через mail() (локальная разработка и тесты).
    public function mailLogFile()
    {
        return $this->string("mailLogFile");
    }
}
