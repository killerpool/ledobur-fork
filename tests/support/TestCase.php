<?php

// Минимальный TestCase без Composer и PHPUnit. Тест — метод test*(); setUp()/tearDown() вызываются вокруг каждого.
class AssertionFailed extends Exception
{
}

abstract class TestCase
{

    public $assertions = 0;
    private $tmpDirs = array();

    protected function setUp()
    {
    }

    protected function tearDown()
    {
    }

    public function runTest($method)
    {
        $this->setUp();
        try {
            $this->$method();
        } finally {
            $this->tearDown();
            foreach ($this->tmpDirs as $dir) {
                self::removeTree($dir);
            }
            $this->tmpDirs = array();
        }
    }

    // Пустая временная папка, удаляется после теста.
    protected function tmpDir()
    {
        $dir = sys_get_temp_dir() . "/ledobur-test-" . bin2hex(random_bytes(6));
        mkdir($dir, 0777, true);
        $this->tmpDirs[] = $dir;
        return $dir;
    }

    public static function removeTree($path)
    {
        if (is_file($path) || is_link($path)) {
            @unlink($path);
            return;
        }
        if (is_dir($path)) {
            foreach (scandir($path) as $item) {
                if ($item !== "." && $item !== "..") {
                    self::removeTree($path . "/" . $item);
                }
            }
            @rmdir($path);
        }
    }

    protected function fixture($name)
    {
        return __DIR__ . "/../fixtures/" . $name;
    }

    protected function fail($message)
    {
        throw new AssertionFailed($message);
    }

    private static function show($value)
    {
        return is_string($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : var_export($value, true);
    }

    protected function assertTrue($value, $message = "")
    {
        $this->assertions++;
        if ($value !== true) {
            $this->fail(($message !== "" ? $message . ": " : "") . "expected true, got " . self::show($value));
        }
    }

    protected function assertFalse($value, $message = "")
    {
        $this->assertions++;
        if ($value !== false) {
            $this->fail(($message !== "" ? $message . ": " : "") . "expected false, got " . self::show($value));
        }
    }

    protected function assertNull($value, $message = "")
    {
        $this->assertions++;
        if ($value !== NULL) {
            $this->fail(($message !== "" ? $message . ": " : "") . "expected null, got " . self::show($value));
        }
    }

    protected function assertNotNull($value, $message = "")
    {
        $this->assertions++;
        if ($value === NULL) {
            $this->fail(($message !== "" ? $message . ": " : "") . "expected a value, got null");
        }
    }

    protected function assertSame($expected, $actual, $message = "")
    {
        $this->assertions++;
        if ($expected !== $actual) {
            $this->fail(($message !== "" ? $message . ": " : "") . "expected " . self::show($expected) . ", got " . self::show($actual));
        }
    }

    protected function assertNotSame($unexpected, $actual, $message = "")
    {
        $this->assertions++;
        if ($unexpected === $actual) {
            $this->fail(($message !== "" ? $message . ": " : "") . "did not expect " . self::show($actual));
        }
    }

    protected function assertCount($expected, $collection, $message = "")
    {
        $this->assertSame($expected, count($collection), $message !== "" ? $message : "count");
    }

    protected function assertContains($needle, $haystack, $message = "")
    {
        $this->assertions++;
        if (is_array($haystack) ? !in_array($needle, $haystack, true) : !str_contains((string) $haystack, (string) $needle)) {
            $shown = is_string($haystack) ? mb_substr($haystack, 0, 300) : self::show($haystack);
            $this->fail(($message !== "" ? $message . ": " : "") . "expected to contain " . self::show($needle) . " in " . $shown);
        }
    }

    protected function assertNotContains($needle, $haystack, $message = "")
    {
        $this->assertions++;
        if (is_array($haystack) ? in_array($needle, $haystack, true) : str_contains((string) $haystack, (string) $needle)) {
            $this->fail(($message !== "" ? $message . ": " : "") . "did not expect " . self::show($needle) . " in the value");
        }
    }

    protected function assertMatches($pattern, $value, $message = "")
    {
        $this->assertions++;
        if (preg_match($pattern, (string) $value) !== 1) {
            $this->fail(($message !== "" ? $message . ": " : "") . $pattern . " does not match " . self::show(is_string($value) ? mb_substr($value, 0, 300) : $value));
        }
    }

    protected function assertFileContains($file, $needle)
    {
        $this->assertTrue(is_file($file), "file exists: " . $file);
        $this->assertContains($needle, (string) file_get_contents($file));
    }

    protected function assertWellFormedXml($xml, $message = "XML")
    {
        $this->assertions++;
        $previous = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($doc === false) {
            $this->fail($message . " is not well-formed: " . (isset($errors[0]) ? trim($errors[0]->message) : "unknown error"));
        }
        return $doc;
    }

    // Запускает $callback и возвращает всё, что он вывел.
    protected function capture($callback)
    {
        ob_start();
        try {
            $callback();
        } finally {
            $output = ob_get_clean();
        }
        return $output;
    }
}
