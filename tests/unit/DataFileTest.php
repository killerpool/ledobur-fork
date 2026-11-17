<?php

require_once __DIR__ . "/../../model/dataFile.php";

use model\DataFile;

class DataFileTest extends TestCase
{

    public function testReadsValidJson()
    {
        $file = $this->tmpDir() . "/data.json";
        file_put_contents($file, '{"a": [1, 2]}');
        $this->assertSame(array("a" => array(1, 2)), DataFile::read($file));
    }

    public function testMissingFileGivesEmptyArray()
    {
        $this->assertSame(array(), DataFile::read($this->tmpDir() . "/nope.json"));
    }

    public function testBrokenJsonGivesEmptyArrayAndIsLogged()
    {
        $file = $this->tmpDir() . "/broken.json";
        file_put_contents($file, '{"a": ');
        $this->assertSame(array(), DataFile::read($file));
        $this->assertContains("invalid JSON", (string) file_get_contents(ini_get("error_log")));
    }

    public function testScalarJsonGivesEmptyArray()
    {
        $file = $this->tmpDir() . "/scalar.json";
        file_put_contents($file, '"just a string"');
        $this->assertSame(array(), DataFile::read($file));
    }
}
