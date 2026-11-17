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
        ?>
            <figure class="figure my-3 mx-4 d-block d-md-none">
                <iframe width="280px" height="157px" src="https://www.youtube.com/embed/<?php echo $item->url; ?>" srcdoc="<style>*{padding:0;margin:0;overflow:hidden}html,body{height:100%}img,span{position:absolute;width:100%;top:0;bottom:0;margin:auto}span{height:1.5em;text-align:center;font:48px/1.5 sans-serif;color:white;text-shadow:0 0 0.5em black}</style><a href=https://www.youtube.com/embed/<?php echo $item->url; ?>?autoplay=1><img src='https://img.youtube.com/vi/<?php echo $item->url ?>/hqdefault.jpg' alt='<?php echo $item->title; ?>'><span>▶</span></a>" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen title="<?php echo $item->title; ?>"></iframe>
                <figcaption class="figure-caption" style="max-width:280px">
                    <noindex>
                        <a href="https://www.youtube.com/<?php echo $item->source; ?>" rel="nofollow">
                            <?php echo $item->sourceName; ?>
                        </a>: <?php echo $item->title; ?>
                    </noindex>
                </figcaption>
            </figure>
            <figure class="figure my-3 mx-4 d-none d-md-block">
                <iframe width="500px" height="280px" src="https://www.youtube.com/embed/<?php echo $item->url; ?>" srcdoc="<style>*{padding:0;margin:0;overflow:hidden}html,body{height:100%}img,span{position:absolute;width:100%;top:0;bottom:0;margin:auto}span{height:1.5em;text-align:center;font:48px/1.5 sans-serif;color:white;text-shadow:0 0 0.5em black}</style><a href=https://www.youtube.com/embed/<?php echo $item->url; ?>?autoplay=1><img src='https://img.youtube.com/vi/<?php echo $item->url ?>/hqdefault.jpg' alt='<?php echo $item->title; ?>'><span>▶</span></a>" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen title="<?php echo $item->title; ?>"></iframe>
                <figcaption class="figure-caption" style="max-width:500px">
                    <noindex>
                        <a href="https://www.youtube.com/<?php echo $item->source; ?>" rel="nofollow">
                            <?php echo $item->sourceName; ?>
                        </a>: <?php echo $item->title; ?>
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