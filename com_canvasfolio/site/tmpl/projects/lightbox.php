<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

$wa = Factory::getApplication()->getDocument()->getWebAssetManager();
$wa->useScript('com_canvasfolio.lightbox');
?>
<article class="com-canvasfolio-project">
    <header class="mb-4"><h1><?php echo htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1></header>
    <?php if (trim(strip_tags((string) $this->item->description)) !== '') : ?><div class="com-canvasfolio-description mb-4"><?php echo $this->item->description; ?></div><?php endif; ?>
    <?php if (!$this->item->images) : ?>
        <p class="com-canvasfolio-empty"><?php echo Text::_('COM_CANVASFOLIO_NO_IMAGES'); ?></p>
    <?php else : ?>
    <div class="row row-cols-2 row-cols-md-4 g-3 com-canvasfolio-lightbox-grid com-canvasfolio-grid">
        <?php foreach ($this->item->images as $index => $image) : ?>
            <div class="col com-canvasfolio-lightbox-grid__item">
                <a href="<?php echo htmlspecialchars($image->image, ENT_QUOTES, 'UTF-8'); ?>" class="com-canvasfolio-lightbox__trigger" data-cf-lightbox data-index="<?php echo (int) $index; ?>" data-caption="<?php echo htmlspecialchars($image->caption ?: $image->title, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars(Text::_('COM_CANVASFOLIO_OPEN_IMAGE') . ': ' . ($image->alt ?: $image->title ?: ($index + 1)), ENT_QUOTES, 'UTF-8'); ?>">
                    <img class="img-fluid w-100 com-canvasfolio-card__image" src="<?php echo htmlspecialchars($image->image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($image->alt, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    <dialog class="com-canvasfolio-lightbox" data-cf-dialog aria-label="<?php echo Text::_('COM_CANVASFOLIO_LIGHTBOX_DIALOG'); ?>">
        <div class="com-canvasfolio-lightbox__toolbar">
            <button type="button" data-cf-close aria-label="<?php echo Text::_('JCLOSE'); ?>">×</button>
        </div>
        <button type="button" data-cf-previous aria-label="<?php echo Text::_('JPREV'); ?>">‹</button>
        <figure class="com-canvasfolio-lightbox__figure">
            <img data-cf-dialog-image src="" alt="">
            <figcaption data-cf-dialog-caption></figcaption>
        </figure>
        <button type="button" data-cf-next aria-label="<?php echo Text::_('JNEXT'); ?>">›</button>
    </dialog>
    <?php endif; ?>
</article>
