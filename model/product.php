<?php

namespace model;

class Product
{

	public $name;
	public $displayName;
	public $isNew;
	public $shortDescription;
	public $description;
	public $productConfig;

	function __construct($name, $displayName, $shortDescription, $productConfig, $isNew, $description = "")
	{
		$this->name = $name;
		$this->displayName = $displayName;
		$this->isNew = $isNew;
		$this->shortDescription = $shortDescription;
		$this->productConfig = $productConfig;
		$this->description = $description;
	}

	function getMinPriceConfig()
	{
		$minPrice = new ProductConfig(PHP_INT_MAX, NULL, NULL, NULL);
		foreach ($this->productConfig as $config) {
			if ($config->price < $minPrice->price) {
				$minPrice = $config;
			}
		}
		return $minPrice;
	}

	function getPreferredConfig()
	{
		foreach ($this->productConfig as $config) {
			if ($config->preferred) {
				return $config;
			}
		}
		return $this->getMinPriceConfig();
	}

	function getImageUrl($size = NULL)
	{
		return "../images/product-" . $this->name . (isset($size) ? "-" . $size : "");
	}

	function hasLarge()
	{
		return file_exists(__DIR__ . "/../images/product-" . $this->name . "-lrg.jpg");
	}

	function hasGallery()
	{
		return is_dir(__DIR__ . "/../images/product-" . $this->name);
	}

	function getGalleryFilenames()
	{
		$result = array();
		$folder = __DIR__ . "/../images/product-" . $this->name;
		$files = scandir($folder);
		for ($i = 0; $i < count($files); $i++) {
			$filename = pathinfo($files[$i])["filename"];
			$extension = pathinfo($files[$i])["extension"];
			if ($files[$i] !== ".." && $files[$i] !== "." && $files[$i] !== ".DS_Store" && $extension === "jpg") {
				$sizeArray = getimagesize($folder . DIRECTORY_SEPARATOR . $files[$i]);
				array_push($result, new ImageInfo($filename, $sizeArray));
			}
		}
		return $result;
	}

	function getGalleryFilename($name, $extension, $sub = NULL)
	{
		return "/images/product-" . $this->name . (isset($sub) ? "/" . $sub . "/" : "/") . $name . "." . $extension;
	}
}

class ImageInfo
{
	public $url;
	public $sizeString;

	function __construct($url, $sizeArray)
	{
		$this->url = $url;
		$this->sizeString = $sizeArray[0] . "x" . $sizeArray[1];
	}
}