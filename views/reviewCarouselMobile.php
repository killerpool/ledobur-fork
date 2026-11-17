<?php
include_once __DIR__ . "/../model/reviewService.php";

use model\ReviewService as ReviewService;

$reviewService = $reviewService ?? new ReviewService();

$reviews = $reviewService->getReviews(4, true);
for ($i = 0; $i < min(3, count($reviews)); $i++) {
?>
    <div class="card border-0 my-3 bg-light">
        <a href="/review#review-<?php echo $reviews[$i]->id; ?>" class="nounderline text-dark">
            <div class="card-body rating p-5">
                <p class="card-text text-left"><?php echo $reviews[$i]->text; ?></p>
                <div class="text-center">
                    <span class="product__rating">
                        <?php echo $reviews[$i]->getRatingElement(false); ?>
                    </span>
                    <div class="font-weight-bold"><?php echo $reviews[$i]->author; ?></div>
                    <sub><?php echo $reviews[$i]->getDate(); ?></sub>
                </div>
            </div>
        </a>
    </div>
<?php
}
?>