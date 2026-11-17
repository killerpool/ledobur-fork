<article class="container my-5">
    <h2 class="text-center mb-3 text-dark">Оцените наше качество</h2>
    <!-- mobile -->
    <div class="d-block d-md-none swiper-container product-container">
        <div class="swiper-wrapper">
            <?php include_once "pageQualityMobile.php" ?>
        </div>
        <div class="swiper-button-next product-button-next"></div>
        <div class="swiper-button-prev product-button-prev"></div>
    </div>
    <!-- desktop -->
    <div class="justify-content-around d-none d-md-flex flex-wrap">
        <?php include_once "pageQualityDesktop.php" ?>
    </div>
</article>