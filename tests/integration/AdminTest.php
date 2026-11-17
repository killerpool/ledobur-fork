<?php

require_once __DIR__ . "/../support/Http.php";

// Вход и админка: сессия, куки, CSRF, ограничение попыток.
class AdminTest extends TestCase
{

    private $site;

    protected function setUp()
    {
        $this->site = TestSite::start();
    }

    protected function tearDown()
    {
        $this->site->stop();
    }

    private function login($password = "correct horse")
    {
        return $this->site->post("/login", array("username" => "admin", "password" => $password, "submit" => "1"));
    }

    private function csrf($html)
    {
        preg_match('/name="csrf" value="([0-9a-f]{64})"/', $html, $match);
        return $match[1] ?? NULL;
    }

    private function price($sku)
    {
        foreach (json_decode(file_get_contents($this->site->root . "/model/product.json"), true) as $product) {
            foreach ($product["configs"] as $config) {
                if ($config["sku"] === $sku) {
                    return $config["price"];
                }
            }
        }
        return NULL;
    }

    private function saveForm($name, $csrf, $price)
    {
        $products = json_decode(file_get_contents($this->site->root . "/model/product.json"), true);
        $form = array("hiveProductName" => $name);
        foreach ($products as $product) {
            if ($product["name"] === $name) {
                $form["hiveDisplayName-" . $name] = $product["displayName"];
                $form["hiveShortDescription-" . $name] = $product["shortDescription"];
                $form["hiveDescription-" . $name] = $product["description"];
                foreach ($product["configs"] as $index => $config) {
                    $form["hiveConfigPrice-" . $name][$index] = $index === 0 ? $price : $config["price"];
                }
            }
        }
        if (!is_null($csrf)) {
            $form["csrf"] = $csrf;
        }
        return $form;
    }

    public function testHiveRequiresLogin()
    {
        $response = $this->site->get("/hive");
        $this->assertSame(302, $response[0]);
        $this->assertSame("/login", $response[1]["location"][0]);
    }

    public function testWrongPasswordShowsTheErrorInsideThePage()
    {
        $response = $this->login("wrong");
        $this->assertSame(200, $response[0]);
        $this->assertContains("Пароль и имя введены неправильно", $response[2]);
        $this->assertMatches('/<body.*Пароль и имя введены неправильно/s', $response[2], "the banner is inside <body>");
        $this->assertTrue(strpos($response[2], "<!doctype html>") < strpos($response[2], "Пароль и имя"), "nothing is printed before the doctype");
    }

    public function testLoginIssuesANewSessionIdAndHardenedCookie()
    {
        $this->site->get("/login");
        $before = $this->site->cookie("PHPSESSID");
        $this->assertNotNull($before);
        $response = $this->login();
        $this->assertSame(302, $response[0]);
        $this->assertSame("/hive", $response[1]["location"][0]);
        $after = $this->site->cookie("PHPSESSID");
        $this->assertNotSame($before, $after, "session fixation: the id changes on login");
        $cookie = implode(" ", $response[1]["set-cookie"]);
        $this->assertContains("HttpOnly", $cookie);
        $this->assertContains("SameSite=Strict", $cookie);
        $this->assertSame(200, $this->site->get("/hive")[0]);
    }

    public function testLoggedInAdminSeesTheEditLinkAndAnonymousDoesNot()
    {
        $this->assertNotContains("Редактировать", $this->site->get("/product?name=sport")[2]);
        $this->login();
        $body = $this->site->get("/product?name=sport")[2];
        $this->assertContains('href="/hive#sport"', $body);
        $this->assertNotContains('href="/hive#sport"', $this->site->get("/product?name=%3Cscript%3E")[2]);
        $weird = $this->site->get("/review?x=1")[2];
        $this->assertContains('href="/hive"', $weird);
    }

    public function testSaveWithoutATokenChangesNothing()
    {
        $this->login();
        $before = $this->price("SPT-90");
        $response = $this->site->post("/hive", $this->saveForm("sport", NULL, 1));
        $this->assertContains("Форма устарела", $response[2]);
        $this->assertSame($before, $this->price("SPT-90"));
        $wrong = $this->site->post("/hive", $this->saveForm("sport", str_repeat("a", 64), 1));
        $this->assertContains("Форма устарела", $wrong[2]);
        $this->assertSame($before, $this->price("SPT-90"));
    }

    public function testSaveWithTheFormTokenWorks()
    {
        $this->login();
        $csrf = $this->csrf($this->site->get("/hive")[2]);
        $this->assertNotNull($csrf, "the hive form carries a token");
        $response = $this->site->post("/hive", $this->saveForm("sport", $csrf, 17555));
        $this->assertContains("Сохранено", $response[2]);
        $this->assertSame(17555, $this->price("SPT-90"));
        $this->assertTrue(is_file($this->site->root . "/model/product.backup.json"));
    }

    public function testSaveStillValidatesPrices()
    {
        $this->login();
        $csrf = $this->csrf($this->site->get("/hive")[2]);
        $before = $this->price("SPT-90");
        $response = $this->site->post("/hive", $this->saveForm("sport", $csrf, "abc"));
        $this->assertContains("Изменения не сохранены", $response[2]);
        $this->assertSame($before, $this->price("SPT-90"));
    }

    public function testTokenFromAnotherSessionIsRejected()
    {
        $this->login();
        $stolen = $this->csrf($this->site->get("/hive")[2]);
        $this->site->clearCookies();
        $this->login();
        $this->site->get("/hive");
        $before = $this->price("SPT-90");
        $this->assertContains("Форма устарела", $this->site->post("/hive", $this->saveForm("sport", $stolen, 1))[2]);
        $this->assertSame($before, $this->price("SPT-90"));
    }

    public function testLogoutEndsTheSession()
    {
        $this->login();
        $this->assertSame(200, $this->site->get("/hive")[0]);
        $response = $this->site->get("/logout");
        $this->assertSame(302, $response[0]);
        $this->assertSame(302, $this->site->get("/hive")[0], "logged out");
    }

    public function testRepeatedFailuresLockTheLoginForFiveMinutes()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(200, $this->login("wrong")[0]);
        }
        $locked = $this->login("correct horse");
        $this->assertSame(429, $locked[0], "even the right password is refused while locked");
        $this->assertContains("Слишком много попыток", $locked[2]);
        $this->assertSame(302, $this->site->get("/hive")[0], "and no session was granted");
    }

    public function testSuccessfulLoginResetsTheFailureCount()
    {
        for ($i = 0; $i < 4; $i++) {
            $this->login("wrong");
        }
        $this->assertSame(302, $this->login()[0]);
        $this->site->get("/logout");
        $this->site->clearCookies();
        for ($i = 0; $i < 4; $i++) {
            $this->assertSame(200, $this->login("wrong")[0]);
        }
        $this->assertSame(302, $this->login()[0], "the counter started again from zero");
    }

    public function testFallbackToConfigJsonWorksWhenNoSecretsFileExists()
    {
        // Порядок выкладки не важен: без ../ledobur-secrets.php логин читается из config.json.
        $this->site->stop();
        $root = sys_get_temp_dir() . "/ledobur-site-fallback-" . bin2hex(random_bytes(4));
        mkdir($root);
        foreach (array("index.php", "model", "views", "products", "static") as $item) {
            exec("cp -R " . escapeshellarg(dirname(__DIR__, 2) . "/" . $item) . " " . escapeshellarg($root . "/" . $item));
        }
        file_put_contents($root . "/config.json", json_encode(array("username" => "legacy", "password" => "plain-old")));
        $port = 19000 + random_int(0, 900);
        $process = proc_open(array(PHP_BINARY, "-S", "127.0.0.1:" . $port, "-t", $root, $root . "/index.php"), array(array("pipe", "r"), array("file", "/dev/null", "w"), array("file", "/dev/null", "w")), $pipes, $root, array_merge(getenv(), array("LEDOBUR_SECRETS" => $root . "/none.php", "LEDOBUR_THROTTLE_FILE" => $root . "/t.json")));
        try {
            for ($i = 0; $i < 50 && @fsockopen("127.0.0.1", $port) === false; $i++) {
                usleep(100000);
            }
            $ch = curl_init("http://127.0.0.1:" . $port . "/login");
            curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => "username=legacy&password=plain-old&submit=1", CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true));
            $raw = curl_exec($ch);
            $this->assertSame(302, curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
            $this->assertContains("Location: /hive", $raw);
        } finally {
            proc_terminate($process);
            proc_close($process);
            TestCase::removeTree($root);
            $this->site = TestSite::start();
        }
    }
}
