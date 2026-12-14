<?php
include_once "header/head.php";
include_once "header/logo.php";
include_once __DIR__ . "/../model/videoService.php";

include_once __DIR__ . "/../model/structuredData.php";

use model\VideoService as VideoService;
use model\ShopConfig as ShopConfig;
use model\StructuredData as StructuredData;

$videoService = new VideoService();
$structuredDataNodes = array(StructuredData::breadcrumb(array(
    array("Главная", ShopConfig::get()->url("/")),
    array("Видео", NULL)
)));
?>
<nav aria-label="breadcrumb" class="container pl-0">
    <ol class="breadcrumb bg-white">
        <li class="breadcrumb-item"><a href="/">Главная</a></li>
        <li class="breadcrumb-item active" aria-current="page">Видео</li>
    </ol>
</nav>
<div class="container my-5">
    <h1 class="h2 text-center mb-3">Видео покупателей</h1>
    <div class=" d-flex justify-content-center flex-wrap position-relative">
        <?php
        foreach ($videoService->videos as $item) {
            // Одно окно на все ширины экрана (раньше было два, для телефона и компьютера, и оба грузились).
            // srcdoc показывает только превью: плеер YouTube загружается по нажатию.
            $videoId = rawurlencode((string) $item->url);
            $videoTitle = seoEscape($item->title);
            $videoEmbed = "https://www.youtube.com/embed/" . $videoId;
            $videoSrcdoc = "<style>*{padding:0;margin:0;overflow:hidden}html,body{height:100%}img,span{position:absolute;width:100%;top:0;bottom:0;margin:auto}span{height:1.5em;text-align:center;font:48px/1.5 sans-serif;color:white;text-shadow:0 0 0.5em black}</style>"
                . "<a href=\"" . $videoEmbed . "?autoplay=1\"><img src=\"https://img.youtube.com/vi/" . $videoId . "/hqdefault.jpg\" alt=\"" . $videoTitle . "\"><span>▶</span></a>";
        ?>
            <figure class="figure video-frame my-3 mx-md-4">
                <iframe src="<?php echo $videoEmbed; ?>" srcdoc="<?php echo seoEscape($videoSrcdoc); ?>" width="500" height="281" loading="lazy" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen title="<?php echo $videoTitle; ?>"></iframe>
                <figcaption class="figure-caption">
                    <noindex>
                        <a href="https://www.youtube.com/<?php echo seoEscape($item->source); ?>" rel="nofollow">
                            <?php echo seoEscape($item->sourceName); ?>
                        </a>: <?php echo $videoTitle; ?>
                    </noindex>
                </figcaption>
            </figure>
        <?php
        }
        ?>
    </div>
</div>
<?php
include_once "contactsComponent.html";
include_once "footer.html";
?>