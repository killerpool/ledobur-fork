<?php

namespace model;

require_once __DIR__ . "/reviewService.php";

class Review
{

	public $id;
	public $author;
	public $date;
	public $text;
	public $rating;
	public $isHome;
	public $product;
	public $source;
	public $replyTo;
	public $replies = array();

	function __construct($id, $author, $date, $text, $rating, $isHome, $product, $source = NULL, $replyTo = NULL)
	{
		$this->replyTo = $replyTo;
		$this->source = $source;
		$this->id = $id;
		$this->author = $author;
		$this->date = $date;
		$this->text = $text;
		$this->rating = $rating;
		$this->isHome = $isHome;
		$this->product = $product;
	}

	function getRatingElement($hasString = true)
	{
		$ratingElement = "";
		for ($i = 0; $i < $this->rating; $i++) {
			$ratingElement .= ReviewService::star("star");
		}
		for ($i = 0; $i < 5 - $this->rating; $i++) {
			$ratingElement .= ReviewService::star("star-outline");
		}
		$ratingStrings = array(5 => "Отлично", 4 => "Хорошо", 3 => "Удовлетворительно", 2 => "Плохо", 1 => "Очень плохо");
		$ratingString = $ratingStrings[$this->rating] ?? "";
		if ($hasString && $ratingString !== "") {
			$ratingElement .= '<span class="stars__label">' . $ratingString . '</span>';
		}
		return $ratingElement;
	}

	function getDate()
	{
		return date("d.m.Y", $this->date);
	}

	// Отзыв оставлен на этом сайте (а не перенесён, например, с tiu.ru).
	function isOnSite()
	{
		return $this->source === "site";
	}

	function isSeller()
	{
		return $this->author === "Комментарий продавца";
	}
}
