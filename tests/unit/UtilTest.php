<?php

require_once __DIR__ . "/../../model/util.php";

class UtilTest extends TestCase
{

    public function testStrictEmpty()
    {
        $this->assertTrue(Util::strictEmpty(NULL));
        $this->assertTrue(Util::strictEmpty(""));
        $this->assertTrue(Util::strictEmpty("  \n\t"));
        $this->assertFalse(Util::strictEmpty("0"));
        $this->assertFalse(Util::strictEmpty(" a "));
    }

    public function testQueryParamReturnsStringsOnly()
    {
        $_GET = array("name" => "sport", "list" => array("a"), "empty" => "");
        $this->assertSame("sport", Util::queryParam("name"));
        $this->assertSame("", Util::queryParam("empty"));
        $this->assertNull(Util::queryParam("list"), "?list[]=a is not a string");
        $this->assertNull(Util::queryParam("missing"));
    }

    public function testStartsWith()
    {
        $this->assertTrue(Util::startsWith("ledobur", "led"));
        $this->assertFalse(Util::startsWith("ledobur", "bur"));
        $this->assertTrue(Util::startsWith("a", ""));
    }

    public function testDeclOfNum()
    {
        $titles = array("отзыв", "отзыва", "отзывов");
        $forms = array(1 => "отзыв", 2 => "отзыва", 4 => "отзыва", 5 => "отзывов", 11 => "отзывов", 12 => "отзывов", 21 => "отзыв", 22 => "отзыва", 25 => "отзывов", 101 => "отзыв", 111 => "отзывов", 0 => "отзывов");
        foreach ($forms as $number => $word) {
            $this->assertSame($word, Util::declOfNum($number, $titles), (string) $number);
        }
        $this->assertSame("9 моделей", Util::declOfNum(9, array("%d модель", "%d модели", "%d моделей")));
    }

    public function testCleanText()
    {
        $this->assertSame("Ножи «Тонар» и «Неро»", Util::cleanText('Ножи &#34;Тонар&#34; и &quot;Неро&quot;'));
        $this->assertSame("Текст без тегов", Util::cleanText("<b>Текст</b>   без\r\nтегов"));
        $this->assertSame("Незакрытая кавычка", Util::cleanText('Незакрытая "кавычка'));
        $this->assertSame("", Util::cleanText(NULL));
    }

    public function testFormatPrice()
    {
        $this->assertSame("21 800", Util::formatPrice(21800));
        $this->assertSame("999", Util::formatPrice(999));
        $this->assertSame("1 000 000", Util::formatPrice("1000000"));
    }

    public function testLowerFirstOnlyTouchesCyrillicCapitals()
    {
        $this->assertSame("правое вращение", Util::lowerFirst("Правое вращение"));
        $this->assertSame("Mora Nova System", Util::lowerFirst("Mora Nova System"));
        $this->assertSame("«Тонар»", Util::lowerFirst("«Тонар»"));
    }

    public function testXmlEscapesQuotesAndAmpersands()
    {
        $this->assertSame("Тонар &amp; Неро &quot;x&quot; &lt;b&gt;", Util::xml('Тонар & Неро "x" <b>'));
        $this->assertSame("", Util::xml(NULL));
    }

    public function testContainsLinkSharedFixtures()
    {
        // Те же примеры проверяет tests/js/app.test.js: правило в PHP и в JS не должно расходиться.
        foreach (json_decode(file_get_contents($this->fixture("links.json")), true) as $case) {
            $this->assertSame($case["link"], Util::containsLink($case["text"]), $case["text"]);
        }
    }

    public function testContainsLinkHandlesNonStrings()
    {
        $this->assertFalse(Util::containsLink(NULL));
        $this->assertFalse(Util::containsLink(12.5));
    }
}
