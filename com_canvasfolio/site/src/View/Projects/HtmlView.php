<?php
namespace RolandLuthi\Component\Canvasfolio\Site\View\Projects;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

class HtmlView extends BaseHtmlView
{
    public $item = null;
    public $componentParams;
    public function display($tpl = null): void
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->useStyle('com_canvasfolio.site');
        $this->item = $this->getModel()->getItem();
        if (!$this->item) { throw new \RuntimeException(Text::_('COM_CANVASFOLIO_PROJECT_NOT_FOUND'), 404); }
        $this->componentParams = \Joomla\CMS\Component\ComponentHelper::getParams('com_canvasfolio');
        parent::display($tpl);
    }
}
