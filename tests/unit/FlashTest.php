<?php

require_once __DIR__ . "/../../model/flash.php";

use model\Flash;

class FlashTest extends TestCase
{

    protected function setUp()
    {
        ini_set("session.save_path", $this->tmpDir());
        $_SESSION = array();
        $_COOKIE = array();
    }

    protected function tearDown()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public function testMessageIsReadOnce()
    {
        Flash::set("order", array("email" => "a@b.ru"));
        $this->assertSame(array("email" => "a@b.ru"), Flash::pull("order"));
        $this->assertNull(Flash::pull("order"), "second read is empty");
    }

    public function testKeysAreIndependent()
    {
        Flash::set("order", array("x" => 1));
        Flash::set("review", array("y" => 2));
        $this->assertSame(array("y" => 2), Flash::pull("review"));
        $this->assertSame(array("x" => 1), Flash::pull("order"));
    }

    public function testPullWithoutASessionStaysAnonymous()
    {
        $this->assertNull(Flash::pull("order"));
        $this->assertSame(PHP_SESSION_NONE, session_status(), "no cookie, so no session was started");
    }
}
