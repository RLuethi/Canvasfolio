<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\View\Project;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;

    public function display($tpl = null)
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');

        if (!$this->form || !$this->item) {
            throw new \RuntimeException(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 500);
        }

        $isNew = empty($this->item->id);
        ToolbarHelper::title(
            Text::_($isNew ? 'COM_CANVASFOLIO_PROJECT_NEW' : 'COM_CANVASFOLIO_PROJECT_EDIT'),
            'images'
        );
        ToolbarHelper::apply('project.apply');
        ToolbarHelper::save('project.save');
        ToolbarHelper::save2new('project.save2new');
        ToolbarHelper::cancel('project.cancel', 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
