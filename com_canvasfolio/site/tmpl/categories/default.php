<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
?>
<section class="com-canvasfolio-categories" aria-label="<?php echo htmlspecialchars(Text::_('COM_CANVASFOLIO_CATEGORIES'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php if (!$this->items) : ?>
        <p class="com-canvasfolio-empty"><?php echo Text::_('COM_CANVASFOLIO_NO_CATEGORIES'); ?></p>
    <?php else : ?>
        <div class="row row-cols-2 row-cols-md-4 g-4 com-canvasfolio-grid">
            <?php foreach ($this->items as $item) :
                $params = json_decode((string) $item->params);
                $image = is_object($params) ? (string) ($params->image ?? '') : '';
                $imageAlt = is_object($params) ? (string) ($params->image_alt ?? $item->title) : (string) $item->title;
                $link = Route::_('index.php?option=com_canvasfolio&view=category&id=' . (int) $item->id);
            ?>
                <div class="col">
                    <article class="card h-100 com-canvasfolio-card">
                        <a href="<?php echo $link; ?>" class="com-canvasfolio-card__link">
                            <?php if ($image !== '') : ?>
                                <img class="card-img-top img-fluid w-100 com-canvasfolio-card__image" src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($imageAlt, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                            <?php endif; ?>
                            <div class="card-body"><h2 class="card-title h5 com-canvasfolio-card__title"><?php echo htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8'); ?></h2></div>
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
