<?php

require_once __DIR__ . "/../support/Http.php";

// Маршруты, статусы и заголовки на встроенном сервере PHP (то, что делает check.sh из code-review-handoff.md).
class RoutesTest extends TestCase
{

    private static $site;

    protected function setUp()
    {
        if (is_null(self::$site)) {
            self::$site = TestSite::start();
            register_shutdown_function(function () {
                self::$site->stop();
            });
        }
        self::$site->clearCookies();
    }

    public function testStatuses()
    {
        $expected = array(
            "/" => 200, "/product" => 200, "/product?name=sport" => 200, "/product?name=nope" => 404,
            "/review" => 200, "/review?product=sport" => 200, "/review?product=nope" => 404, "/video" => 200,
            "/sitemap.xml" => 200, "/feeds/yandex.yml" => 200, "/feeds/google.xml" => 200,
            "/hive" => 302, "/login" => 200, "/logout" => 302, "/nope" => 404,
            "/static/app.js" => 200, "/static/missing.css" => 404, "/nope?x=a.css" => 404,
            // Страницы доверия выключены в shop.json, пока владелец не передал факты.
            "/dostavka-i-oplata/" => 404, "/o-kompanii/" => 404, "/dostavka-i-oplata" => 404
        );
        foreach ($expected as $path => $status) {
            $this->assertSame($status, self::$site->get($path)[0], $path);
        }
    }

    public function testXmlOutputsAreWellFormed()
    {
        foreach (array("/sitemap.xml", "/feeds/yandex.yml", "/feeds/google.xml") as $path) {
            $this->assertWellFormedXml(self::$site->get($path)[2], $path);
        }
    }

    public function testYmlFeedHasEveryOfferInAKnownCategory()
    {
        $doc = $this->assertWellFormedXml(self::$site->get("/feeds/yandex.yml")[2]);
        $categories = array();
        foreach ($doc->shop->categories->category as $category) {
            $categories[(string) $category["id"]] = true;
        }
        $this->assertSame(10 > 0, count($doc->shop->offers->offer) > 0);
        foreach ($doc->shop->offers->offer as $offer) {
            $this->assertTrue(isset($categories[(string) $offer->categoryId]), (string) $offer["id"]);
        }
    }

    public function testAnonymousVisitorsGetNoCookie()
    {
        foreach (array("/", "/product", "/product?name=sport", "/review", "/video") as $path) {
            $this->assertFalse(isset(self::$site->get($path)[1]["set-cookie"]), $path . " must be cacheable");
        }
    }

    public function testNoPhpWarningsOnAnyPage()
    {
        foreach (array("/", "/product?name=sport", "/product?name=schnecke-mora", "/product?name=fork", "/review", "/review?product=sport", "/video", "/nope") as $path) {
            $body = self::$site->get($path)[2];
            $this->assertNotContains("Warning:", $body, $path);
            $this->assertNotContains("Notice:", $body, $path);
            $this->assertNotContains("Deprecated:", $body, $path);
            $this->assertNotContains("Fatal error", $body, $path);
        }
    }

    public function testQueryStringWithAnAssetExtensionStillRendersThePage()
    {
        $response = self::$site->get("/product?name=sport&x=a.css");
        $this->assertSame(200, $response[0]);
        $this->assertContains("<h1", $response[2]);
    }

    public function testRepliesAppearUnderTheirReviewOnTheReviewPage()
    {
        $body = self::$site->get("/review?product=sport")[2];
        preg_match_all('/id="review-(\d+)"/', $body, $matches);
        $ids = $matches[1];
        $this->assertSame("126", $ids[array_search("127", $ids, true) + 1], "reply 126 directly under review 127");
        $this->assertSame("128", $ids[array_search("127", $ids, true) - 1], "review 128 is not followed by the reply");
    }

    public function testReviewBreadcrumbMatchesMarkup()
    {
        $body = self::$site->get("/review?product=sport")[2];
        preg_match('/<ol class="breadcrumb[^>]*>(.*?)<\/ol>/s', $body, $visible);
        $visibleItems = array_map("trim", array_map("strip_tags", preg_split('/<\/li>/', $visible[1], -1, PREG_SPLIT_NO_EMPTY)));
        $visibleItems = array_values(array_filter($visibleItems));
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $body, $json);
        $graph = json_decode($json[1], true)["@graph"];
        $crumbs = array();
        foreach ($graph as $node) {
            if ($node["@type"] === "BreadcrumbList") {
                $crumbs = array_column($node["itemListElement"], "name");
            }
        }
        $this->assertSame($crumbs, array_map(function ($item) {
            return html_entity_decode($item, ENT_QUOTES, "UTF-8");
        }, $visibleItems));
        $this->assertCount(3, $crumbs);
    }

    public function testConfigRowsCarryDataAttributesAndNoPackedValue()
    {
        $body = self::$site->get("/product?name=sport")[2];
        $this->assertContains('data-price="', $body);
        $this->assertContains('data-mode="', $body);
        $this->assertContains('data-diameter="', $body);
        $this->assertNotContains('data-value="', $body);
    }

    public function testOrderDialogHasNoStrayCommaWithoutAMode()
    {
        $body = self::$site->get("/product?name=sport&d=100")[2];
        $this->assertMatches('~id="modalOrderConfigCode">на 100 мм</label><label id="modalOrderConfigMode"></label>~', $body);
        $withMode = self::$site->get("/product?name=heinola")[2];
        $this->assertMatches('~id="modalOrderConfigMode">, [^<]+</label>~', $withMode);
    }

    public function testAssetUrlsAreRootAbsolute()
    {
        foreach (array("/", "/product?name=sport", "/review") as $path) {
            $body = self::$site->get($path)[2];
            $this->assertNotContains('"../', $body, $path);
            $this->assertNotContains("'../", $body, $path);
            $this->assertContains('href="/static/styles.css', $body, $path);
            $this->assertContains('src="/static/app.js', $body, $path);
        }
    }

    public function testDescriptionEntitiesAreRenderedAsText()
    {
        $body = self::$site->get("/product?name=sport")[2];
        $this->assertNotContains("&amp;#34", $body);
        $this->assertContains("«Тонар»", $body);
    }

    public function testSecretsStayOutOfThePages()
    {
        foreach (array("/product?name=sport", "/review", "/login") as $path) {
            $this->assertNotContains("test-secret", self::$site->get($path)[2]);
            $this->assertNotContains("0x4AAAAAACng" . "WI4", self::$site->get($path)[2]);
        }
    }

    public function testOrderModalUsesTheSiteKeyFromShopJson()
    {
        $body = self::$site->get("/product?name=sport")[2];
        $this->assertContains('data-sitekey="0x4AAAAAACngWDOjo2dOT302"', $body);
    }

    public function testMetricaIdIsExposedToTheScript()
    {
        $this->assertContains("window.SHOP = { metricaId: 61852231 };", self::$site->get("/")[2]);
    }

    public function testHomeModelCountComesFromData()
    {
        $this->assertContains("9 моделей титановых ледобуров и шнеков", self::$site->get("/")[2]);
    }

    public function testLlmsTxtDescribesTheCatalogueFromData()
    {
        $response = self::$site->get("/llms.txt");
        $this->assertSame(200, $response[0]);
        $this->assertContains("## Каталог", $response[2]);
        $this->assertContains("/product?name=sport", $response[2]);
        $this->assertContains("## Частые вопросы", $response[2]);
        $this->assertNotContains("<html", $response[2]);
    }

    public function testFaqAndCatalogueMarkupForAnswerEngines()
    {
        $home = self::$site->get("/")[2];
        $this->assertContains('"@type":"FAQPage"', $home);
        $this->assertContains('"@type":"WebSite"', $home);
        $this->assertContains('"@type":"VideoObject"', $home);
        $this->assertContains('<details class="faq__item"', $home, "answers are in the HTML, not loaded by JS");
        $catalogue = self::$site->get("/product")[2];
        $this->assertContains('"@type":"ItemList"', $catalogue);
        $this->assertContains('class="compare-table"', $catalogue);
        $product = self::$site->get("/product?name=sport")[2];
        $this->assertContains('class="facts-table"', $product);
        $this->assertContains("Диаметр лунки", $product);
    }
}
