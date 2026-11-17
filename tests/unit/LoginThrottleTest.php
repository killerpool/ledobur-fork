<?php

require_once __DIR__ . "/../../model/loginThrottle.php";

use model\LoginThrottle;

class LoginThrottleTest extends TestCase
{

    private $now = 1000;

    private function throttle($file = NULL)
    {
        return new LoginThrottle($file ?? $this->tmpDir() . "/throttle.json", 5, 300, function () {
            return $this->now;
        });
    }

    public function testNotLockedInitially()
    {
        $this->assertFalse($this->throttle()->isLocked("1.2.3.4"));
    }

    public function testLocksAfterFiveFailures()
    {
        $throttle = $this->throttle();
        for ($i = 0; $i < 4; $i++) {
            $throttle->recordFailure("1.2.3.4");
        }
        $this->assertFalse($throttle->isLocked("1.2.3.4"), "four failures are allowed");
        $throttle->recordFailure("1.2.3.4");
        $this->assertTrue($throttle->isLocked("1.2.3.4"));
    }

    public function testLockExpiresAfterFiveMinutes()
    {
        $throttle = $this->throttle();
        for ($i = 0; $i < 5; $i++) {
            $throttle->recordFailure("ip");
        }
        $this->now += 299;
        $this->assertTrue($throttle->isLocked("ip"));
        $this->now += 2;
        $this->assertFalse($throttle->isLocked("ip"));
    }

    public function testAddressesAreIndependent()
    {
        $throttle = $this->throttle();
        for ($i = 0; $i < 5; $i++) {
            $throttle->recordFailure("bad");
        }
        $this->assertTrue($throttle->isLocked("bad"));
        $this->assertFalse($throttle->isLocked("good"));
    }

    public function testResetForgetsFailures()
    {
        $throttle = $this->throttle();
        for ($i = 0; $i < 4; $i++) {
            $throttle->recordFailure("ip");
        }
        $throttle->reset("ip");
        $throttle->recordFailure("ip");
        $this->assertFalse($throttle->isLocked("ip"));
    }

    public function testStateIsSharedThroughTheFile()
    {
        $file = $this->tmpDir() . "/throttle.json";
        $first = $this->throttle($file);
        for ($i = 0; $i < 5; $i++) {
            $first->recordFailure("ip");
        }
        $this->assertTrue($this->throttle($file)->isLocked("ip"));
    }

    public function testStaleEntriesAreForgotten()
    {
        $file = $this->tmpDir() . "/throttle.json";
        $throttle = $this->throttle($file);
        $throttle->recordFailure("old");
        $this->now += 1000;
        $throttle->recordFailure("new");
        $this->assertSame(array("new"), array_keys(json_decode(file_get_contents($file), true)));
    }

    public function testUnwritableFileDoesNotLockAnyoneOut()
    {
        $throttle = new LoginThrottle($this->tmpDir() . "/missing-dir/throttle.json");
        $this->assertFalse(@$throttle->isLocked("ip"));
    }
}
