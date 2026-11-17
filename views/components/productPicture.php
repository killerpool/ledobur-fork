<?php
$isGallery = $product->hasGallery();
$size = "150px";
?>
<div class="my-gallery d-flex flex-wrap flex-row">
    <?php foreach ($product->getGalleryFilenames() as $file) { ?>
        <figure itemprop="associatedMedia" itemprop="itemReviewed" itemscope itemtype="http://schema.org/ImageObject">
            <a class="d-block" style="width:<?php echo $size; ?>;height:<?php echo $size; ?>;overflow:hidden;" href="<?php echo $product->getGalleryFilename($file->url, "jpg") ?>" itemprop="contentUrl" data-size="<?php echo $file->sizeString; ?>">
                <img style="max-width:<?php echo $size; ?>;" class="m-3" src="<?php echo $product->getGalleryFilename($file->url, "jpg", "sm") ?>" itemprop="thumbnail" alt="Image description" />
            </a>
        </figure>
    <?php } ?>
</div>