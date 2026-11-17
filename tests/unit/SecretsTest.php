<?php

require_once __DIR__ . "/../../model/secrets.php";

use model\Secrets;

class SecretsTest extends TestCase
{

    protected function tearDown()
    {
        Secrets::override(NULL);
        putenv("LEDOBUR_SECRETS");
    }

    public function testVerifyAdminWithPasswordHash()
    {
        $secrets = new Secrets(array("username" => "admin", "passwordHash" => password_hash("s3cret", PASSWORD_DEFAULT)));
        $this->assertTrue($secrets->verifyAdmin("admin", "s3cret"));
        $this->assertFalse($secrets->verifyAdmin("admin", "wrong"));
        $this->assertFalse($secrets->verifyAdmin("other", "s3cret"));
        $this->assertFalse($secrets->verifyAdmin(NULL, NULL));
    }

    public function testVerifyAdminAcceptsLegacyPlainPassword()
    {
        $secrets = new Secrets(array("username" => "admin", "password" => "plain"));
        $this->assertTrue($secrets->verifyAdmin("admin", "plain"));
        $this->assertFalse($secrets->verifyAdmin("admin", "Plain"));
    }

    public function testHashWinsOverPlainPassword()
    {
        $secrets = new Secrets(array("username" => "admin", "password" => "old", "passwordHash" => password_hash("new", PASSWORD_DEFAULT)));
        $this->assertTrue($secrets->verifyAdmin("admin", "new"));
        $this->assertFalse($secrets->verifyAdmin("admin", "old"));
    }

    public function testNoCredentialsMeansNobodyCanLogIn()
    {
        $this->assertFalse((new Secrets(array()))->verifyAdmin("", ""));
        $this->assertFalse((new Secrets(array("username" => "admin")))->verifyAdmin("admin", ""));
        $this->assertFalse((new Secrets(array("username" => "", "password" => "")))->verifyAdmin("", ""));
    }

    public function testSecretsFileOverridesFallbackKeyByKey()
    {
        $dir = $this->tmpDir();
        file_put_contents($dir . "/config.json", json_encode(array("username" => "admin", "password" => "plain", "turnstileSecret" => "from-config")));
        file_put_contents($dir . "/secrets.php", '<?php return array("passwordHash" => password_hash("hashed", PASSWORD_DEFAULT), "turnstileSecret" => "from-file");');
        $secrets = Secrets::fromFiles($dir . "/secrets.php", $dir . "/config.json");
        $this->assertSame("from-file", $secrets->turnstileSecret());
        $this->assertTrue($secrets->verifyAdmin("admin", "hashed"), "hash from the secrets file wins");
        $this->assertFalse($secrets->verifyAdmin("admin", "plain"));
    }

    public function testFallsBackToConfigJsonWhenSecretsFileIsMissing()
    {
        $dir = $this->tmpDir();
        file_put_contents($dir . "/config.json", json_encode(array("username" => "admin", "password" => "plain")));
        $secrets = Secrets::fromFiles($dir . "/missing.php", $dir . "/config.json");
        $this->assertTrue($secrets->verifyAdmin("admin", "plain"));
        $this->assertNull($secrets->turnstileSecret());
    }

    public function testNothingConfiguredAtAll()
    {
        $secrets = Secrets::fromFiles("/nonexistent/a.php", "/nonexistent/b.json");
        $this->assertFalse($secrets->verifyAdmin("a", "b"));
        $this->assertNull($secrets->turnstileSecret());
        $this->assertNull($secrets->mailLogFile());
    }

    public function testDefaultsAndOverrides()
    {
        $secrets = new Secrets(array());
        $this->assertSame("https://challenges.cloudflare.com/turnstile/v0/siteverify", $secrets->turnstileVerifyUrl());
        $custom = new Secrets(array("turnstileVerifyUrl" => "http://127.0.0.1:9/verify", "mailLogFile" => "/tmp/mail.log"));
        $this->assertSame("http://127.0.0.1:9/verify", $custom->turnstileVerifyUrl());
        $this->assertSame("/tmp/mail.log", $custom->mailLogFile());
    }

    public function testGetReadsPathFromEnvironmentAndCachesIt()
    {
        $dir = $this->tmpDir();
        file_put_contents($dir . "/secrets.php", '<?php return array("turnstileSecret" => "env-secret");');
        putenv("LEDOBUR_SECRETS=" . $dir . "/secrets.php");
        Secrets::override(NULL);
        $first = Secrets::get();
        $this->assertSame("env-secret", $first->turnstileSecret());
        $this->assertSame($first, Secrets::get());
    }

    public function testSecretsFileThatDoesNotReturnAnArrayIsIgnored()
    {
        $dir = $this->tmpDir();
        file_put_contents($dir . "/secrets.php", '<?php // forgot to return');
        $secrets = Secrets::fromFiles($dir . "/secrets.php", $dir . "/none.json");
        $this->assertNull($secrets->turnstileSecret());
    }
}
