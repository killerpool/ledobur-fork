<?php
$request_uri = explode('?', $_SERVER['REQUEST_URI'], 2);

if (preg_match('/\.(?:png|jpe?g|gif|webp|svg|ico|css|js|mjs|map|woff2?|eot|ttf|otf|mp4|webm|ogg|ogv|mov|m4v|mp3|wav|vtt)$/i', $_SERVER["REQUEST_URI"])) {
	return false;    // сервер возвращает файлы напрямую.
} else {
	switch ($request_uri[0]) {
		case '/':
			require './views/pageHome.php';
			break;
		case '/product':
			require './views/pageProduct.php';
			break;
		case '/review':
			require './views/pageReview.php';
			break;
		case '/video':
			require './views/pageVideo.php';
			break;
		case '/hive':
			require './views/hive.php';
			break;
		case '/login':
			require './views/login.php';
			break;
		case '/logout':
			require './views/logout.php';
			break;
		default:
			header('HTTP/1.0 404 Not Found');
			require './views/404.php';
			break;
	}
}
