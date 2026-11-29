<?php
include "header/head.php";
$heroEmail = htmlspecialchars($shopConfig->email(), ENT_QUOTES, 'UTF-8');
?>
<header>
    <?php include "header/logo.php"; ?>
    <div class="d-block d-md-none">
        <div class="h4 p-3 mb-2 bg-light text-dark hero-note">
            <p class="mb-2"><small>Изготовим ваши изделия из высокопрочного титана</small></p><small>Подробнее здесь: <a href="mailto:<?php echo $heroEmail; ?>"><?php echo $heroEmail; ?></a></small></div>
    </div>
    <div class="image-text d-none d-md-flex hero-bg" style="background-image: url('/images/header-bur.jpg'); background-image: image-set(url('/images/header-bur.webp') type('image/webp'), url('/images/header-bur.jpg') type('image/jpeg')); background-size: cover; background-position: center; height: 75vh;">
        <div class="container align-self-start py-5">
            <div class="h3 p-3 mt-3 mb-2 text-dark w-50" style="background-color: rgba(248, 249, 250, 0.85);">
                <p><small>Изготовим ваши изделия из высокопрочного титана</small></p><small>Подробнее здесь: <a href="mailto:<?php echo $heroEmail; ?>"><?php echo $heroEmail; ?></a></small></div>
            <p><a href="/product" class="btn btn-purple mt-4">Продукция</a></p>
        </div>
    </div>
</header>
<main>