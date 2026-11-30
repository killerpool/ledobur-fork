<?php
// «Оцените наше качество»: ролики товаров. Одна разметка: лента со свайпом на телефоне, три в ряд на компьютере.
$qualityItems = array(
    array("href" => "/product?name=sport", "title" => "Ледобур «Спорт»", "cat" => "Ледобур", "poster" => "/images/bur-cover.webp", "webm" => "/images/bur.webm", "mp4" => "/images/bur-sm.mp4"),
    array("href" => "/product?name=schnecke", "title" => "Шнек титановый 200 мм", "cat" => "Шнек", "poster" => "/images/schneck-cover.webp", "webm" => "/images/schneck.webm", "mp4" => "/images/schneck-sm.mp4"),
    array("href" => "/product?name=fork", "title" => "Садовые вилы", "cat" => "Вилы", "image" => "/images/fork-cover.jpg"),
);
?>
<section class="section section--alt" aria-labelledby="qualityTitle">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Ручная работа</span>
                <h2 class="section-title" id="qualityTitle">Оцените наше качество</h2>
            </div>
        </div>
        <div class="rail rail--media">
            <?php foreach ($qualityItems as $quality) { ?>
                <a class="m-card rail__item" href="<?php echo $quality["href"]; ?>">
                    <?php if (isset($quality["image"])) { ?>
                        <img src="<?php echo $quality["image"]; ?>" alt="<?php echo $quality["title"]; ?>" loading="lazy" width="328" height="582">
                    <?php } else { ?>
                        <video data-autoplay preload="none" muted loop playsinline poster="<?php echo $quality["poster"]; ?>" width="540" height="960" class="styled-video">
                            <source src="<?php echo $quality["webm"]; ?>" type="video/webm">
                            <source src="<?php echo $quality["mp4"]; ?>" type="video/mp4">
                        </video>
                    <?php } ?>
                    <span class="m-card__caption">
                        <span class="m-card__cat"><?php echo $quality["cat"]; ?></span>
                        <span class="m-card__title"><?php echo $quality["title"]; ?></span>
                        <span class="m-card__more">Подробнее <?php echo ui_icon("arrow-right"); ?></span>
                    </span>
                </a>
            <?php } ?>
        </div>
    </div>
</section>
