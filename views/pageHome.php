<?php
include_once "header.php";
require_once __DIR__ . "/../model/structuredData.php";
// Разметка для поисковиков и ИИ-ассистентов: сайт и видео (FAQ добавляет views/faq.php).
$structuredDataNodes = array(
    model\StructuredData::website(),
    model\StructuredData::video(array(
        "name" => "Титановый ледобур Мусеева в работе на льду",
        "description" => "Обзор титанового ледобура Ильяса Мусеева на рыбалке от канала «Рыбалка с Олегом».",
        "thumbnail" => "/images/video-01-cover.jpg",
        "content" => "/images/video-01.mp4",
        "duration" => "PT7M43S",
        "uploadDate" => "2026-11-17"
    ))
);
?>
    <?php $offerLayout = "rail"; $offerTitle = "Наша продукция"; include_once "productOfferView.php"; ?>

    <?php include_once "pageQuality.php" ?>

    <!-- Почему титан -->
    <section class="section" aria-labelledby="whyTitle">
        <div class="container">
            <div class="section-head section-head--center">
                <div>
                    <span class="eyebrow">Преимущества</span>
                    <h2 class="section-title" id="whyTitle">Почему титановый ледобур</h2>
                </div>
            </div>
            <ul class="features">
                <li class="feature">
                    <span class="feature__icon"><?php echo ui_icon("snowflake"); ?></span>
                    <h3 class="feature__title">Не боится коррозии</h3>
                    <p>Титан — прочный, коррозионно-стойкий металл: не ржавеет ни в пресной, ни в морской воде.</p>
                </li>
                <li class="feature">
                    <span class="feature__icon"><?php echo ui_icon("feather"); ?></span>
                    <h3 class="feature__title">Лёгкий и прочный</h3>
                    <p>Лёгкое высокопрочное изделие — удобно для ходовой рыбалки.</p>
                </li>
                <li class="feature">
                    <span class="feature__icon"><?php echo ui_icon("shield-check"); ?></span>
                    <h3 class="feature__title">Прослужит долгие годы</h3>
                    <p>Титан не подвержен коррозии и очень долговечен.</p>
                </li>
                <li class="feature">
                    <span class="feature__icon"><?php echo ui_icon("wrench"); ?></span>
                    <h3 class="feature__title">Под ваш заказ</h3>
                    <p>Каждый элемент ледобура оговаривается с клиентом индивидуально.</p>
                </li>
            </ul>
        </div>
    </section>

    <!-- Отзывы покупателей -->
    <section class="section section--alt" aria-labelledby="reviewsTitle">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Отзывы</span>
                    <h2 class="section-title" id="reviewsTitle">Что говорят покупатели</h2>
                </div>
                <a class="link-arrow" href="/review">Все отзывы <?php echo ui_icon("arrow-right"); ?></a>
            </div>
            <div class="rail rail--reviews">
                <?php foreach (array_slice($reviewService->getReviews(4, true), 0, 6) as $review) {
                    include __DIR__ . "/reviewCard.php";
                } ?>
            </div>
        </div>
    </section>

    <!-- Видео -->
    <section class="section" aria-labelledby="videoTitle">
        <div class="container">
            <div class="section-head">
                <div>
                    <span class="eyebrow">Видео</span>
                    <h2 class="section-title" id="videoTitle">Оцените ледобур в деле</h2>
                </div>
                <a class="link-arrow" href="/video">Видеогалерея <?php echo ui_icon("arrow-right"); ?></a>
            </div>
            <div class="video-showcase">
                <figure class="video-player" id="videoPlayer">
                    <video id="video" playsinline controls preload="metadata" poster="/images/video-01-cover.webp" aria-label="Титановый ледобур Мусеева на рыбалке — видео канала «Рыбалка с Олегом»">
                        <source src="/images/video-01.mp4" type="video/mp4">
                        <p>Ваш браузер не поддерживает воспроизведение видео. <a href="/images/video-01.mp4">Скачать видео</a>.</p>
                    </video>
                    <span class="video-player__badge" aria-hidden="true"><?php echo ui_icon("play"); ?> 7:43</span>
                </figure>
                <div class="video-aside">
                    <span class="tag">Видео покупателя</span>
                    <h3 class="video-aside__title">Титановый ледобур в работе на льду</h3>
                    <p>Обзор от канала
                        <noindex><a href="https://www.youtube.com/channel/UCdPZE3WEhYMynP162XuPEFQ" rel="nofollow">«Рыбалка с Олегом»</a></noindex>:
                        как ледобур Мусеева ведёт себя на настоящей рыбалке.</p>
                    <ul class="video-aside__meta">
                        <li><?php echo ui_icon("clock"); ?> 7 мин 43 с</li>
                        <li><?php echo ui_icon("snowflake"); ?> Бурение лунок на льду</li>
                    </ul>
                    <a class="btn btn-outline-primary" href="/video"><?php echo ui_icon("play"); ?> Все видео покупателей</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Индивидуальный заказ -->
    <section class="section section--tight">
        <div class="container">
            <div class="cta-band">
                <div class="cta-band__text">
                    <span class="eyebrow eyebrow--light">Индивидуальный заказ</span>
                    <h2 class="cta-band__title">Соберём ледобур под вас</h2>
                    <p>Каждый элемент ледобура оговаривается с клиентом <strong>индивидуально</strong>. Благодаря этому вы получаете ледобур <strong>под себя</strong>, который прослужит <strong>долгие годы</strong>.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn-light btn-lg" href="tel:<?php echo ui_e($shopConfig->phone()); ?>"><?php echo ui_icon("phone"); ?> <?php echo ui_e(ui_phone($shopConfig->phone())); ?></a>
                    <a class="btn btn-glass btn-lg" href="mailto:<?php echo ui_e($shopConfig->email()); ?>"><?php echo ui_icon("mail"); ?> Написать</a>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . "/faq.php"; ?>

    <!-- О компании -->
    <section class="section" aria-labelledby="aboutTitle">
        <div class="container container--narrow">
            <span class="eyebrow">С середины 90-х</span>
            <h2 class="section-title mb-4" id="aboutTitle">О компании</h2>
            <div class="prose">
                <?php $companyHistoryCollapsible = true; include "companyHistory.php"; ?>
            </div>
        </div>
    </section>
<?php include_once "footer.html"; ?>
