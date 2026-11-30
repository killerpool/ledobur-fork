<?php
include_once "header/head.php";
include_once "header/logo.php";
?>
<div class="container empty-state">
    <span class="empty-state__code">404</span>
    <h1 class="page-title">Страница не найдена</h1>
    <p class="page-lead">Возможно, ссылка устарела. Начните с каталога или главной страницы.</p>
    <div class="empty-state__actions">
        <a class="btn btn-primary btn-lg" href="/product">Каталог</a>
        <a class="btn btn-ghost btn-lg" href="/">На главную</a>
    </div>
</div>

<?php include_once "footer.html"; ?>