<?php
namespace RolandLuthi\Component\Canvasfolio\Site\View\Category;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;

class HtmlView extends BaseHtmlView
{
    public $category = null;
    public $items = [];
    public function display($tpl = null): void
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->useStyle('com_canvasfolio.site');
        $model = $this->getModel();
        $this->category = $model->getCategory();
        if (!$this->category) { throw new \RuntimeException(Text::_('COM_CANVASFOLIO_CATEGORY_NOT_FOUND'), 404); }
        $this->items = $model->getItems();
        parent::display($tpl);
    }
}
