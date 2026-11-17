<?php

namespace model;

class Video
{

	public $url;
	public $type;
	public $source;
	public $sourceName;
	public $title;
	public $priority;

	function __construct($url, $type, $source, $title, $sourceName, $priority)
	{
		$this->url = $url;
		$this->type = $type;
		$this->source = $source;
		$this->title = $title;
		$this->sourceName = $sourceName;
		$this->priority = $priority;
	}
}
