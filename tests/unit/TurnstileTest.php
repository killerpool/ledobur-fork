<?php

require_once __DIR__ . "/../../model/turnstile.php";

use model\Secrets;
use model\Turnstile;

class TurnstileTest extends TestCase
{

    private function verifier($secret, $body, &$calls = NULL)
    {
        $calls = array();
        return new Turnstile($secret, "https://verify.test/", function ($url, $payload) use ($body, &$calls) {
            $calls[] = array($url, $payload);
            return $body;
        });
    }

    public function testSuccessfulVerification()
    {
        $turnstile = $this->verifier("s", '{"success": true}', $calls);
        $this->assertTrue($turnstile->verify(" token ", "203.0.113.5"));
        $this->assertSame("https://verify.test/", $calls[0][0]);
        parse_str($calls[0][1], $sent);
        $this->assertSame(array("secret" => "s", "response" => "token", "remoteip" => "203.0.113.5"), $sent);
    }

    public function testRejectedToken()
    {
        $this->assertFalse($this->verifier("s", '{"success": false, "error-codes": ["invalid-input-response"]}')->verify("t"));
    }

    public function testEmptyOrNonStringTokenNeverCallsTheService()
    {
        $turnstile = $this->verifier("s", '{"success": true}', $calls);
        $this->assertFalse($turnstile->verify(""));
        $this->assertFalse($turnstile->verify("   "));
        $this->assertFalse($turnstile->verify(NULL));
        $this->assertFalse($turnstile->verify(array("x")));
        $this->assertCount(0, $calls);
    }

    public function testMissingSecretFailsClosed()
    {
        $turnstile = $this->verifier(NULL, '{"success": true}', $calls);
        $this->assertFalse($turnstile->verify("token"));
        $this->assertCount(0, $calls);
    }

    public function testTransportFailureAndGarbageFailClosed()
    {
        $this->assertFalse($this->verifier("s", false)->verify("t"));
        $this->assertFalse($this->verifier("s", NULL)->verify("t"));
        $this->assertFalse($this->verifier("s", "<html>502</html>")->verify("t"));
        $this->assertFalse($this->verifier("s", '{"success": "true"}')->verify("t"), "only boolean true counts");
        $this->assertFalse($this->verifier("s", '[]')->verify("t"));
    }

    public function testFromSecretsUsesConfiguredSecretAndUrl()
    {
        $turnstile = Turnstile::fromSecrets(new Secrets(array("turnstileSecret" => NULL)));
        $this->assertFalse($turnstile->verify("token"), "no secret configured");
    }

    public function testDefaultTransportReachesAnHttpEndpoint()
    {
        // Настоящий HTTP-запрос к локальному серверу-заглушке (интернет не нужен).
        $dir = $this->tmpDir();
        file_put_contents($dir . "/router.php", '<?php header("Content-Type: application/json"); echo json_encode(array("success" => ($_POST["response"] ?? "") === "good" && ($_POST["secret"] ?? "") === "s"));');
        $port = 18000 + random_int(0, 999);
        $process = proc_open(array(PHP_BINARY, "-S", "127.0.0.1:" . $port, $dir . "/router.php"), array(array("pipe", "r"), array("file", "/dev/null", "w"), array("file", "/dev/null", "w")), $pipes);
        try {
            for ($i = 0; $i < 50 && @fsockopen("127.0.0.1", $port) === false; $i++) {
                usleep(100000);
            }
            $turnstile = new Turnstile("s", "http://127.0.0.1:" . $port . "/");
            $this->assertTrue($turnstile->verify("good"));
            $this->assertFalse($turnstile->verify("bad"));
        } finally {
            proc_terminate($process);
            proc_close($process);
        }
    }
}
