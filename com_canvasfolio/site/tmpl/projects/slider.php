<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

Factory::getApplication()->getDocument()->getWebAssetManager()->useScript('com_canvasfolio.slider');
?>
<article class="com-canvasfolio-project">
    <header class="mb-4"><h1><?php echo htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1></header>
    <?php if (trim(strip_tags((string) $this->item->description)) !== '') : ?>
        <div class="com-canvasfolio-description mb-4"><?php echo $this->item->description; ?></div>
    <?php endif; ?>
    <?php if (count($this->item->images) > 0) : ?>
        <section class="com-canvasfolio-slider" data-cf-slider aria-label="<?php echo htmlspecialchars(Text::_('COM_CANVASFOLIO_PROJECT_IMAGES'), ENT_QUOTES, 'UTF-8'); ?>">
            <div class="com-canvasfolio-slider__stage" aria-live="polite">
                <?php foreach ($this->item->images as $index => $image) : ?>
                    <figure class="com-canvasfolio-slider__slide<?php echo $index === 0 ? ' is-active' : ''; ?>" data-cf-slide<?php echo $index === 0 ? '' : ' hidden'; ?>>
                        <img src="<?php echo htmlspecialchars($image->image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($image->alt, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($image->title, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $index > 0 ? ' loading="lazy"' : ''; ?>>
                        <?php if ($image->caption !== null && trim($image->caption) !== '') : ?><figcaption><?php echo htmlspecialchars($image->caption, ENT_QUOTES, 'UTF-8'); ?></figcaption><?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php if (count($this->item->images) > 1) : ?>
                <div class="com-canvasfolio-slider__controls">
                    <button type="button" class="btn btn-outline-secondary" data-cf-prev aria-label="<?php echo Text::_('JPREV'); ?>"><?php echo Text::_('JPREV'); ?></button>
                    <span data-cf-counter aria-live="polite">1 / <?php echo count($this->item->images); ?></span>
                    <button type="button" class="btn btn-outline-secondary" data-cf-next aria-label="<?php echo Text::_('JNEXT'); ?>"><?php echo Text::_('JNEXT'); ?></button>
                </div>
            <?php endif; ?>
        </section>
    <?php else : ?>
        <p class="com-canvasfolio-empty"><?php echo Text::_('COM_CANVASFOLIO_NO_IMAGES'); ?></p>
    <?php endif; ?>
</article>
