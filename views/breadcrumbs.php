<?php
// Хлебные крошки: $crumbs = array(array("Каталог", "/product"), array("Название", NULL)); «Главная» добавляется сама.
// Разделитель рисует CSS, поэтому в тексте пунктов только названия (их сверяет тест с BreadcrumbList).
// На телефоне — та же цепочка в одну строку, длинный последний пункт обрезается многоточием.
$crumbs = array_merge(array(array("Главная", "/")), $crumbs ?? array());
?>
<nav aria-label="breadcrumb" class="crumbs container">
    <ol class="breadcrumb">
        <?php foreach ($crumbs as $crumbIndex => $crumb) {
            if (is_null($crumb[1]) || $crumbIndex === count($crumbs) - 1) { ?>
                <li class="breadcrumb-item active" aria-current="page"><?php echo ui_e($crumb[0]); ?></li>
            <?php } else { ?>
                <li class="breadcrumb-item"><a href="<?php echo ui_e($crumb[1]); ?>"><?php echo ui_e($crumb[0]); ?></a></li>
            <?php }
        } ?>
    </ol>
</nav>
