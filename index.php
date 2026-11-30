<?php
require_once __DIR__ . '/model/bootstrap.php';

$request_uri = explode('?', $_SERVER['REQUEST_URI'], 2);

// Расширение проверяем у пути, а не у всего адреса: ?x=a.css не делает страницу файлом.
// /llms.txt собирается из данных (описание сайта для ИИ-ассистентов), поэтому идёт раньше проверки расширения.
if ($request_uri[0] === '/llms.txt') {
	require './views/llms.php';
} elseif (preg_match('/\.(?:png|jpe?g|gif|webp|svg|ico|css|js|mjs|map|woff2?|eot|ttf|otf|mp4|webm|ogg|ogv|mov|m4v|mp3|wav|vtt|txt)$/i', $request_uri[0])) {
	if (PHP_SAPI === 'cli-server') {
		return false;    // встроенный сервер сам отдаёт файл (или свой 404).
	}
	// Под Apache существующие файлы отдаются без PHP, сюда доходят только отсутствующие.
	http_response_code(404);
	header('Content-Type: text/plain; charset=utf-8');
	echo 'Not found';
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
		case '/sitemap.xml':
			require './views/sitemap.php';
			break;
		case '/feeds/yandex.yml':
			require './views/feedYml.php';
			break;
		case '/feeds/google.xml':
			require './views/feedGoogle.php';
			break;
		case '/dostavka-i-oplata/':
			require './views/pageDelivery.php';
			break;
		case '/o-kompanii/':
			require './views/pageAbout.php';
			break;
		case '/dostavka-i-oplata':
		case '/o-kompanii':
			// Те же адреса без слэша ведут на версию со слэшем; выключенные страницы отдают 404.
			require_once './model/shopConfig.php';
			if (model\ShopConfig::get()->pageEnabled(ltrim($request_uri[0], '/'))) {
				header('Location: ' . $request_uri[0] . '/', true, 301);
			} else {
				header('HTTP/1.0 404 Not Found');
				require './views/404.php';
			}
			break;
		default:
			header('HTTP/1.0 404 Not Found');
			require './views/404.php';
			break;
	}
}
