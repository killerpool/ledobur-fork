<?php

require_once __DIR__ . "/../../model/videoService.php";

use model\VideoService;

class VideoServiceTest extends TestCase
{

    public function testLoadsVideosAndSkipsMalformedOnes()
    {
        $file = $this->tmpDir() . "/video.json";
        file_put_contents($file, json_encode(array(
            array("url" => "abc", "title" => "T", "type" => "youtube", "source" => "user/x", "sourceName" => "X", "priority" => true),
            array("url" => "no-title"),
            "junk",
            array("url" => "def", "title" => "U", "type" => "youtube", "source" => "user/y", "sourceName" => "Y")
        )));
        $service = new VideoService($file);
        $this->assertCount(2, $service->videos);
        $this->assertSame("abc", $service->videos[0]->url);
        $this->assertTrue($service->videos[0]->priority);
        $this->assertFalse($service->videos[1]->priority);
    }

    public function testBrokenFileGivesNoVideos()
    {
        $this->assertCount(0, (new VideoService($this->tmpDir() . "/none.json"))->videos);
    }

    public function testRealVideoData()
    {
        $this->assertTrue(count((new VideoService())->videos) > 0);
    }
}
