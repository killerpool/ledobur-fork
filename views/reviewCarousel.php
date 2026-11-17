<?php
include_once __DIR__ . "/../model/reviewService.php";

use model\ReviewService as ReviewService;

$reviewService = $reviewService ?? new ReviewService();
?>
<div class="swiper-wrapper">
    <?php
    $reviews = $reviewService->getReviews(4, true);
    foreach ($reviews as $review) {
    ?>
        <div class="card swiper-slide border-0 bg-light">
            <a href="/review#review-<?php echo $review->id; ?>" class="nounderline text-dark">
                <div class="card-body rating p-5">
                    <p class="card-text text-left"><?php echo $review->text; ?></p>
                    <div class="text-center">
                        <span class="product__rating">
                            <?php echo $review->getRatingElement(false); ?>
                        </span>
                        <div class="font-weight-bold"><?php echo $review->author; ?></div>
                        <sub><?php echo $review->getDate(); ?></sub>
                    </div>
                </div>
            </a>
        </div>
    <?php
    }
    ?>
</div>
<div class="swiper-button-next review-button-next"></div>
<div class="swiper-button-prev review-button-prev"></div>