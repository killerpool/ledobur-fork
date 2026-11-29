<?php
include_once "header.php";
?>
    <div class="container">
        <h1 class="h3 text-center mt-5 mb-0">Титановые ледобуры Ильяса Мусеева от производителя</h1>
    </div>
    <?php include_once "pageQuality.php" ?>
    <?php include_once "productOfferView.php" ?>

    <!-- Отзывы покупателей -->
    <article class="container mt-5 pt-3">
        <h2 class="text-center mb-4"><a href="/review" class="nounderline text-dark">Отзывы покупателей</a></h2>
        <div class="container d-block d-md-none">
            <?php include_once "reviewCarouselMobile.php"; ?>
        </div>
        <div class="container d-none d-md-block swiper-container review-container">
            <?php include_once "reviewCarousel.php"; ?>
        </div>
        <div class="container text-center my-3"><a class="btn btn-primary" href="/review">Перейти к отзывам</a></div>
    </article>
    <!--/ Отзывы покупателей -->

    <article class="container mt-5 pt-3">
        <h2 class="text-center mb-4"><a href="/video" class="nounderline text-dark">Оцените ледобур в деле</a></h2>
        <figure class="figure w-100">
            <video id="video" class="w-100" style="aspect-ratio:16/9;background:#000" controls playsinline preload="metadata" poster="/images/video-01-cover.webp">
                <source src="/images/video-01.mp4" type="video/mp4">
                <p>Ваш браузер не поддерживает воспроизведение видео. <a href="/images/video-01.mp4">Скачать видео</a>.</p>
            </video>
            <figcaption class="figure-caption">
                Предоставлено каналом
                <noindex>
                    <a href="https://www.youtube.com/channel/UCdPZE3WEhYMynP162XuPEFQ" rel="nofollow">Рыбалка с Олегом</a>
                </noindex>
            </figcaption>
        </figure>
        <div class="container text-center my-3"><a class="btn btn-primary" href="/video">Перейти к видео галерее</a></div>
    </article>

    <article class="container my-5 py-3" style="overflow:hidden">
        <div class="text-banner">
            <div class="text-banner__top">
                <h6 class="text-banner__text p-5">
                    Каждый элемент ледобура оговаривается с клиентом <strong>индивидуально</strong>.
                    Благодаря этому покупатель может заказать ледобур <strong>под себя</strong>,
                    который прослужит <strong>долгие годы</strong>.
                </h6>
            </div>
            <div class="text-banner__bottom">
                <h6 class="text-banner__text p-5">
                    Каждый элемент ледобура оговаривается с клиентом <strong>индивидуально</strong>.
                    Благодаря этому покупатель может заказать.
                </h6>
            </div>
        </div>
    </article>

    <article class="container d-flex justify-content-center flex-wrap my-3 py-3">
        <div class="mx-3 my-2 d-flex flex-column seo-badge">
            <ion-icon name="snow" class="seo-badge__icon my-3 mx-auto text-dark"></ion-icon>
            <div class="text-primary text-center font-weight-bold">Титан - прочный, коррозионно-стойкий металл</div>
        </div>
        <div class="mx-3 my-2 d-flex flex-column seo-badge">
            <div class="seo-badge__bg my-3 mx-auto text-dark" style="background-image:url(./assets/thumb_up-24px.svg);"></div>
            <div class="text-primary text-center font-weight-bold">Прослужит долгие годы</div>
        </div>
        <div class="mx-3 my-2 d-flex flex-column seo-badge">
            <ion-icon name="shield-checkmark" class="material-icons seo-badge__icon my-3 mx-auto text-dark"></ion-icon>
            <div class="text-primary text-center font-weight-bold">Легкое высокопрочное изделие</div>
        </div>
    </article>

    <article class="container my-5 py-3">
        <h2 class="text-center mb-4 text-dark">О Компании</h2>
        <?php $companyHistoryCollapsible = true; include "companyHistory.php"; ?>
    </article>

    <?php include_once "contactsComponent.html"; ?>

    <div class="mt-5 mb-0 alert alert-black border-0 rounded-0" role="alert">
        <div class="container">&copy; <?php echo date("Y"); ?> <?php echo htmlspecialchars($shopConfig->legalName(), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
</main>
<?php include_once "footer.html"; ?>