<?php

require_once __DIR__ . "/../../model/adminSession.php";

use model\AdminSession;

class AdminSessionTest extends TestCase
{

    protected function setUp()
    {
        $_SESSION = array();
        $_COOKIE = array();
    }

    public function testCsrfTokenIsStableWithinASession()
    {
        $token = AdminSession::csrfToken();
        $this->assertMatches('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, AdminSession::csrfToken());
    }

    public function testVerifyCsrf()
    {
        $token = AdminSession::csrfToken();
        $this->assertTrue(AdminSession::verifyCsrf($token));
        $this->assertFalse(AdminSession::verifyCsrf("wrong"));
        $this->assertFalse(AdminSession::verifyCsrf(""));
        $this->assertFalse(AdminSession::verifyCsrf(NULL));
        $this->assertFalse(AdminSession::verifyCsrf(array($token)));
    }

    public function testVerifyCsrfWithoutAnIssuedToken()
    {
        $this->assertFalse(AdminSession::verifyCsrf("anything"));
        $this->assertFalse(AdminSession::verifyCsrf(""));
    }

    public function testCsrfFieldContainsTheToken()
    {
        $field = AdminSession::csrfField();
        $this->assertContains('name="csrf"', $field);
        $this->assertContains(AdminSession::csrfToken(), $field);
    }

    public function testLoginMarksSessionAndDropsOldCsrfToken()
    {
        $old = AdminSession::csrfToken();
        $this->assertFalse(AdminSession::isLoggedIn());
        AdminSession::login();
        $this->assertTrue(AdminSession::isLoggedIn());
        $this->assertNotSame($old, AdminSession::csrfToken(), "a new token after login");
    }

    public function testLogoutClearsSessionData()
    {
        AdminSession::login();
        AdminSession::logout();
        $this->assertFalse(AdminSession::isLoggedIn());
        $this->assertSame(array(), $_SESSION);
    }

    public function testResumeDoesNotStartASessionForAnonymousVisitors()
    {
        AdminSession::resume();
        $this->assertSame(PHP_SESSION_NONE, session_status());
    }

    public function testStartOpensASessionWithHardenedCookie()
    {
        ini_set("session.save_path", $this->tmpDir());
        AdminSession::start();
        $this->assertSame(PHP_SESSION_ACTIVE, session_status());
        $params = session_get_cookie_params();
        $this->assertTrue($params["httponly"]);
        $this->assertSame("Strict", $params["samesite"]);
        $this->assertFalse($params["secure"], "plain HTTP in tests");
        session_write_close();
    }

    public function testResumeStartsASessionWhenTheCookieIsPresent()
    {
        ini_set("session.save_path", $this->tmpDir());
        $_COOKIE[session_name()] = "abcdef0123456789abcdef0123456789";
        AdminSession::resume();
        $this->assertSame(PHP_SESSION_ACTIVE, session_status());
        session_write_close();
    }

    public function testSecureCookieOnHttps()
    {
        ini_set("session.save_path", $this->tmpDir());
        $_SERVER["HTTP_X_FORWARDED_PROTO"] = "https";
        try {
            AdminSession::start();
            $this->assertTrue(session_get_cookie_params()["secure"]);
        } finally {
            unset($_SERVER["HTTP_X_FORWARDED_PROTO"]);
            session_write_close();
        }
    }
}
