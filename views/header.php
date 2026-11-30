<?php
include "header/head.php";
$heroEmail = ui_e($shopConfig->email());
// Средняя оценка по всем отзывам покупателей (без ответов продавца) для строки доверия в баннере.
$heroRatings = array();
foreach ($reviewService->getReviews(1, false) as $heroReview) {
    if (!$heroReview->isSeller() && $heroReview->rating >= 1 && $heroReview->rating <= 5) {
        $heroRatings[] = $heroReview->rating;
    }
}
$heroAverage = count($heroRatings) > 0 ? array_sum($heroRatings) / count($heroRatings) : NULL;
?>
<?php include "header/logo.php"; ?>
<section class="hero">
    <picture class="hero__media d-none d-md-block">
        <source srcset="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" media="(max-width: 767px)">
        <source srcset="/images/header-bur.webp" type="image/webp">
        <img src="/images/header-bur.jpg" alt="" width="1920" height="1080" fetchpriority="high">
    </picture>
    <div class="container hero__inner">
        <div class="hero__content">
            <span class="eyebrow eyebrow--light"><?php echo ui_icon("factory"); ?> Собственное производство в Ижевске</span>
            <h1 class="hero__title">Титановые ледобуры Ильяса Мусеева от производителя</h1>
            <p class="hero__lead">Лёгкие и высокопрочные, не подвержены коррозии ни в пресной, ни в морской воде. Изготовим и ваши изделия из высокопрочного титана — пишите на <a href="mailto:<?php echo $heroEmail; ?>"><?php echo $heroEmail; ?></a></p>
            <div class="hero__actions">
                <a href="/product" class="btn btn-primary btn-lg"><?php echo ui_icon("grid"); ?> Смотреть каталог</a>
                <a href="/review" class="btn btn-glass btn-lg">
                    <?php if (!is_null($heroAverage)) { ?><?php echo ui_icon("star", "text-accent"); ?> <?php echo number_format($heroAverage, 1, ",", ""); ?> · <?php } ?><?php echo Util::declOfNum(count($heroRatings), array("%d отзыв", "%d отзыва", "%d отзывов")); ?>
                </a>
            </div>
            <ul class="hero__facts">
                <li><strong>25 лет</strong><span>на рынке</span></li>
                <li><strong>РФ и СНГ</strong><span>доставка</span></li>
                <li><strong>Под заказ</strong><span>диаметр и комплектация</span></li>
            </ul>
        </div>
    </div>
</section>
