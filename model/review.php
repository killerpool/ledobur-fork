<?php

namespace model;

class Review
{

	public $id;
	public $author;
	public $date;
	public $text;
	public $rating;
	public $isHome;
	public $product;

	function __construct($id, $author, $date, $text, $rating, $isHome, $product)
	{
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
			$ratingElement .= '<ion-icon name="star"></ion-icon>';
		}
		for ($i = 0; $i < 5 - $this->rating; $i++) {
			$ratingElement .= '<ion-icon name="star-outline"></ion-icon>';
		}
		$ratingString = $this->rating == 4 ? "Хорошо" : "Отлично";
		if ($hasString) {
			$ratingElement .= '<span class="mx-1 text-dark"><small>' . $ratingString . '</small></span>';
		}
		return $ratingElement;
	}

	function getDate()
	{
		return date("d.m.Y", $this->date);
	}

	function isSeller()
	{
		return $this->author === "Комментарий продавца";
	}
}
