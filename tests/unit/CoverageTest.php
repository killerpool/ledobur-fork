<?php

// Отчёт о покрытии проверяем на искусственных данных: сам сбор строк требует pcov или Xdebug.
class CoverageTest extends TestCase
{

    public function testSummarizeAndTotal()
    {
        $root = $this->tmpDir();
        file_put_contents($root . "/a.php", "<?php\n\$a = 1;\n\$b = 2;\n");
        file_put_contents($root . "/b.php", "<?php\n\$c = 3;\n");
        $a = realpath($root . "/a.php");
        $b = realpath($root . "/b.php");
        $rows = Coverage::summarize(array($a => array(2 => 1, 3 => -1)), array($a, $b), realpath($root));
        $this->assertSame(array("a.php", 1, 2, 50.0), $rows[0]);
        $this->assertSame("b.php", $rows[1][0]);
        $this->assertSame(0, $rows[1][1], "a file nobody loaded counts as uncovered");
        $this->assertSame(1, $rows[1][2]);
        $this->assertSame(round(100 * 1 / 3, 1), Coverage::total($rows));
    }

    public function testEmptyFileCountsAsFullyCovered()
    {
        $root = $this->tmpDir();
        file_put_contents($root . "/empty.php", "<?php\n// nothing\n");
        $rows = Coverage::summarize(array(), array(realpath($root . "/empty.php")), realpath($root));
        $this->assertSame(100.0, $rows[0][3]);
        $this->assertSame(100.0, Coverage::total(array()));
    }

    public function testEstimateIgnoresCommentsHtmlAndDeclarations()
    {
        $file = $this->tmpDir() . "/v.php";
        file_put_contents($file, "<html>\n<?php\n// comment\n/* block */\nnamespace x;\n\$a = 1;\n?>\n<p>text</p>\n");
        $lines = Coverage::estimateExecutableLines($file);
        $this->assertSame(array(6), array_keys($lines));
    }

    public function testFormatTable()
    {
        $table = Coverage::formatTable(array(array("model/a.php", 8, 10, 80.0), array("model/b.php", 2, 10, 20.0)));
        $this->assertContains("model/a.php", $table);
        $this->assertContains("80.0%", $table);
        $this->assertContains("TOTAL", $table);
        $this->assertContains("50.0%", $table);
    }

    public function testLcov()
    {
        $lcov = Coverage::lcov(array("/x/a.php" => array(5 => -1, 3 => 1)), "/x");
        $this->assertSame("SF:/x/a.php\nDA:3,1\nDA:5,0\nLF:2\nLH:1\nend_of_record\n", $lcov);
    }

    public function testProjectFilesCoverCodeButNotTestsOrVendoredScripts()
    {
        $files = Coverage::projectFiles(dirname(__DIR__, 2));
        $names = array_map("basename", $files);
        $this->assertContains("index.php", $names);
        $this->assertContains("orderHandler.php", $names);
        $this->assertContains("pageProduct.php", $names);
        $this->assertContains("head.php", $names);
        $this->assertNotContains("run.php", $names);
        foreach ($files as $file) {
            $this->assertNotContains("/tests/", $file);
        }
    }

    public function testDriverIsNullOrAKnownName()
    {
        $driver = Coverage::driver();
        $this->assertTrue($driver === NULL || in_array($driver, array("pcov", "xdebug"), true));
    }
}
