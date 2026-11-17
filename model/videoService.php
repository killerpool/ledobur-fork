<?php

namespace model;

include_once __DIR__ . "/dataFile.php";
include_once __DIR__ . "/video.php";
include_once __DIR__ . "/util.php";

class VideoService
{

    public $videos = array();

    function __construct($file = NULL)
    {
        foreach (DataFile::read($file ?? __DIR__ . "/video.json") as $item) {
            if (!is_array($item) || !isset($item["url"], $item["type"], $item["source"], $item["title"], $item["sourceName"])) {
                error_log("VideoService: skipped a malformed video");
                continue;
            }
            $priority = isset($item["priority"]);
            array_push($this->videos, new Video($item["url"], $item["type"], $item["source"], $item["title"], $item["sourceName"], $priority));
        }
    }
}
