<?php

namespace model;

include_once __DIR__ . "/video.php";
include_once __DIR__ . "/util.php";

class VideoService
{

    public $videos = array();

    function __construct()
    {
        $dataString = file_get_contents(__DIR__ . "/video.json");
        $dataJson = json_decode($dataString, true);
        foreach ($dataJson as $item) {
            $priority = isset($item["priority"]);
            array_push($this->videos, new Video($item["url"], $item["type"], $item["source"], $item["title"], $item["sourceName"], $priority));
        }
    }
}
