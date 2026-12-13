<?php
namespace RolandLuthi\Component\Canvasfolio\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Frontend entry point for Canvasfolio.
 * The Categories view is the default view for the component.
 */
class DisplayController extends BaseController
{
    protected $default_view = 'categories';
}
