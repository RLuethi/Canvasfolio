<?php

/**

 * @package     Joomla.Administrator

 * @subpackage  com_canvasfolio

 */



defined('_JEXEC') or die;



use Joomla\CMS\Language\Text;

use Joomla\CMS\Router\Route;

use Joomla\CMS\Uri\Uri;



$mediaBase = Uri::root(true) . '/media/com_canvasfolio/images/';

$logo      = $mediaBase . 'canvasfolio_logo.webp';



$sections = [

    [

        'image'       => 'categories.webp',

        'title'       => 'COM_CANVASFOLIO_CATEGORIES',

        'description' => 'COM_CANVASFOLIO_DASHBOARD_CATEGORIES_INFO',

        'url'         => Route::_('index.php?option=com_canvasfolio&view=categories', false),

        'active'      => true,

    ],

    [

        'image'       => 'projects.webp',

        'title'       => 'COM_CANVASFOLIO_PROJECTS',

        'description' => 'COM_CANVASFOLIO_DASHBOARD_PROJECTS_INFO',

        'url'         => Route::_('index.php?option=com_canvasfolio&view=projects', false),

        'active'      => true,

    ],

    [

        'image'       => 'images.webp',

        'title'       => 'COM_CANVASFOLIO_IMAGES',

        'description' => 'COM_CANVASFOLIO_DASHBOARD_IMAGES_INFO',

        'url'         => Route::_('index.php?option=com_canvasfolio&view=images', false),

        'active'      => true,

    ],

    [

        'image'       => 'config.webp',

        'title'       => 'COM_CANVASFOLIO_CONFIGURATION',

        'description' => 'COM_CANVASFOLIO_DASHBOARD_CONFIGURATION_INFO',

        'url'         => Route::_('index.php?option=com_config&view=component&component=com_canvasfolio', false),

        'active'      => true,

    ],

];

?>

<div class="container-fluid canvasfolio-cpanel">

    <div class="row align-items-center mb-4">

        <div class="col-12">

            <img

                src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>"

                alt="<?php echo Text::_('COM_CANVASFOLIO_LOGO_ALT'); ?>"

                class="img-fluid"

                style="max-width: 260px; height: auto;"

            >

        </div>

    </div>



    <div class="row mb-4">

        <div class="col-12">

            <h1 class="h2 mb-0"><?php echo Text::_('COM_CANVASFOLIO_DASHBOARD_TITLE'); ?></h1>

        </div>

    </div>



    <div class="row g-4">

        <?php foreach ($sections as $section) : ?>

            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card h-100 shadow-sm canvasfolio-cpanel-card">

                    <div class="card-body d-flex flex-column align-items-center text-center p-4">

                        <img

                            src="<?php echo htmlspecialchars($mediaBase . $section['image'], ENT_QUOTES, 'UTF-8'); ?>"

                            alt="<?php echo Text::_($section['title']); ?>"

                            width="140"

                            height="140"

                            class="img-fluid mb-3"

                            style="width: 140px; height: 140px; object-fit: contain;"

                        >

                        <h2 class="h4 card-title"><?php echo Text::_($section['title']); ?></h2>

                        <p class="card-text mb-0"><?php echo Text::_($section['description']); ?></p>



                        <?php if ($section['active']) : ?>

                            <a class="btn btn-outline-primary mt-4"

                               href="<?php echo htmlspecialchars($section['url'], ENT_QUOTES, 'UTF-8'); ?>">

                                <?php echo Text::_('COM_CANVASFOLIO_DASHBOARD_OPEN'); ?>

                            </a>

                        <?php else : ?>

                            <span class="badge bg-secondary mt-4">

                                <?php echo Text::_('COM_CANVASFOLIO_DASHBOARD_IN_DEVELOPMENT'); ?>

                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</div>

