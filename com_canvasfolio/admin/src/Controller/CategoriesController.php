<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;

class CategoriesController extends AdminController
{
    protected $text_prefix = 'COM_CANVASFOLIO_CATEGORIES';

    public function getModel($name = 'Category', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
