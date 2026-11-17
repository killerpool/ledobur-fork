<?php
namespace model;

class PageMeta
{

	public $title;
	public $description;
	public $canonical;
	public $robots;
	public $ogImage;
	public $ogType;

	function __construct($title, $description, $canonical = NULL, $robots = "index, follow", $ogImage = NULL, $ogType = "website")
	{
		$this->title = $title;
		$this->description = $description;
		$this->canonical = $canonical;
		$this->robots = $robots;
		$this->ogImage = $ogImage;
		$this->ogType = $ogType;
	}
}
