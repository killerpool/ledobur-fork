<?php

// Запуск копии сайта на встроенном сервере PHP и HTTP-клиент с куками для интеграционных тестов.
class TestSite
{

    public $root;
    public $port;
    public $secretsFile;
    public $mailLog;
    private $processes = array();
    private $cookies = array();

    // Копия сайта без картинок и документации: тесты меняют product.json и не должны трогать настоящий.
    public static function start($captchaToken = "good-token")
    {
        $site = new TestSite();
        $site->root = sys_get_temp_dir() . "/ledobur-site-" . bin2hex(random_bytes(6));
        mkdir($site->root, 0777, true);
        $source = dirname(__DIR__, 2);
        foreach (array("index.php", "model", "views", "products", "static", "robots.txt") as $item) {
            exec("cp -R " . escapeshellarg($source . "/" . $item) . " " . escapeshellarg($site->root . "/" . $item));
        }
        $captchaPort = self::freePort();
        file_put_contents($site->root . "/captcha.php", '<?php header("Content-Type: application/json"); echo json_encode(array("success" => ($_POST["response"] ?? "") === ' . var_export($captchaToken, true) . '));');
        $site->processes[] = self::spawn($captchaPort, $site->root . "/captcha.php", array(), $site->root);

        $site->mailLog = $site->root . "/mail.log";
        $site->secretsFile = $site->root . "/secrets.php";
        file_put_contents($site->secretsFile, '<?php return ' . var_export(array(
            "username" => "admin",
            "passwordHash" => password_hash("correct horse", PASSWORD_DEFAULT),
            "turnstileSecret" => "test-secret",
            "turnstileVerifyUrl" => "http://127.0.0.1:" . $captchaPort . "/",
            "mailLogFile" => $site->mailLog
        ), true) . ';');
        $site->port = self::freePort();
        $site->processes[] = self::spawn($site->port, $site->root . "/index.php", array(
            "LEDOBUR_SECRETS" => $site->secretsFile,
            "LEDOBUR_THROTTLE_FILE" => $site->root . "/throttle.json"
        ), $site->root);
        return $site;
    }

    private static function freePort()
    {
        $socket = stream_socket_server("tcp://127.0.0.1:0");
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        return (int) substr($name, strrpos($name, ":") + 1);
    }

    private static function spawn($port, $router, array $env, $cwd)
    {
        $process = proc_open(array(PHP_BINARY, "-S", "127.0.0.1:" . $port, "-t", $cwd, $router), array(array("pipe", "r"), array("file", "/dev/null", "w"), array("file", "/dev/null", "w")), $pipes, $cwd, array_merge(getenv(), $env));
        for ($i = 0; $i < 80; $i++) {
            $socket = @fsockopen("127.0.0.1", $port);
            if ($socket !== false) {
                fclose($socket);
                return $process;
            }
            usleep(100000);
        }
        throw new RuntimeException("php -S did not start on port " . $port);
    }

    public function stop()
    {
        foreach ($this->processes as $process) {
            proc_terminate($process);
            proc_close($process);
        }
        $this->processes = array();
        TestCase::removeTree($this->root);
    }

    public function clearCookies()
    {
        $this->cookies = array();
    }

    public function cookie($name)
    {
        return $this->cookies[$name] ?? NULL;
    }

    // Возвращает array(status, headers (имена в нижнем регистре, значения списком), body). Редиректы не выполняются.
    public function request($method, $path, ?array $form = NULL, array $headers = array())
    {
        $ch = curl_init("http://127.0.0.1:" . $this->port . $path);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        if (!is_null($form)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        $cookieHeader = implode("; ", array_map(function ($name, $value) {
            return $name . "=" . $value;
        }, array_keys($this->cookies), $this->cookies));
        if ($cookieHeader !== "") {
            $headers[] = "Cookie: " . $cookieHeader;
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new RuntimeException("request failed: " . curl_error($ch));
        }
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $parsed = array();
        foreach (explode("\r\n", substr($raw, 0, $headerSize)) as $line) {
            if (strpos($line, ":") !== false) {
                list($name, $value) = explode(":", $line, 2);
                $parsed[strtolower($name)][] = trim($value);
                if (strtolower($name) === "set-cookie") {
                    $pair = explode(";", $value)[0];
                    list($cookieName, $cookieValue) = array_map("trim", explode("=", $pair, 2));
                    if ($cookieValue === "deleted" || $cookieValue === "") {
                        unset($this->cookies[$cookieName]);
                    } else {
                        $this->cookies[$cookieName] = $cookieValue;
                    }
                }
            }
        }
        return array($status, $parsed, substr($raw, $headerSize));
    }

    public function get($path)
    {
        return $this->request("GET", $path);
    }

    public function post($path, array $form)
    {
        return $this->request("POST", $path, $form);
    }

    public function sentMail()
    {
        if (!is_file($this->mailLog)) {
            return array();
        }
        return array_map(function ($line) {
            return json_decode($line, true);
        }, array_filter(explode("\n", (string) file_get_contents($this->mailLog))));
    }
}
