<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\View\Images;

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

        ToolbarHelper::title(Text::_('COM_CANVASFOLIO_IMAGES'), 'images');
        ToolbarHelper::addNew('image.add');
        ToolbarHelper::editList('image.edit');
        ToolbarHelper::publish('images.publish');
        ToolbarHelper::unpublish('images.unpublish');
        ToolbarHelper::trash('images.trash');
        ToolbarHelper::divider();
        ToolbarHelper::back('COM_CANVASFOLIO_DASHBOARD', 'index.php?option=com_canvasfolio');

        parent::display($tpl);
    }
}
