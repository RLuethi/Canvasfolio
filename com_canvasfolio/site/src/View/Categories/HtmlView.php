<?php
namespace RolandLuthi\Component\Canvasfolio\Site\View\Categories;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public $items = [];
    public function display($tpl = null): void
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->useStyle('com_canvasfolio.site');
        $this->items = $this->getModel()->getItems();
        parent::display($tpl);
    }
}
