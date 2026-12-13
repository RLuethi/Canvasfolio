<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\View\Projects;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $state;
    protected $filterForm;

    public function display($tpl = null)
    {
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->state = $this->get('State');
        $this->filterForm = $this->get('FilterForm');

        ToolbarHelper::title(Text::_('COM_CANVASFOLIO_PROJECTS'), 'images');
        ToolbarHelper::addNew('project.add');
        ToolbarHelper::editList('project.edit');
        ToolbarHelper::publish('projects.publish');
        ToolbarHelper::unpublish('projects.unpublish');
        ToolbarHelper::trash('projects.trash');
        ToolbarHelper::divider();
        ToolbarHelper::back('COM_CANVASFOLIO_DASHBOARD', 'index.php?option=com_canvasfolio');

        parent::display($tpl);
    }
}
