<?php
$request_uri = explode('?', $_SERVER['REQUEST_URI'], 2);
$logoClass = $request_uri[0] == '/' ? 'bg-white' : 'bg-light';
?>
<?php if ($request_uri[0] == '/') { ?>
    <div class="d-none d-md-block bg-dark text-light">
        <div class="container d-flex justify-content-between">
            <div class="my-3 d-flex">
                <svg height="10" width="10" class="align-self-center m-2">
                    <circle cx="4" cy="4" r="3" stroke="#fd7e14" fill="#fd7e14" />
                </svg>
                <span><?php echo Util::declOfNum($productService->countAugerProducts(), array("%d модель", "%d модели", "%d моделей")); ?> титановых ледобуров и шнеков</span>
            </div>
            <div class="my-3 d-flex">
                <svg height="10" width="10" class="align-self-center m-2">
                    <circle cx="4" cy="4" r="3" stroke="#fd7e14" fill="#fd7e14" />
                </svg>
                <span>25 лет на рынке</span>
            </div>
            <div class="my-3 d-flex">
                <svg height="10" width="10" class="align-self-center m-2">
                    <circle cx="4" cy="4" r="3" stroke="#fd7e14" fill="#fd7e14" />
                </svg>
                <span>Доставка по всей России и СНГ</span>
            </div>
        </div>
    </div>
<?php } ?>
<div class="d-none d-md-block <?php echo $logoClass; ?>">
    <?php include "contacts.php"; ?>
</div>
<div class="d-block d-md-none bg-dark-blue">
    <?php include "contacts.php"; ?>
</div>