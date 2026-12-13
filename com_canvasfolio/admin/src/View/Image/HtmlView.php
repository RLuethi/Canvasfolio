<?php

namespace RolandLuthi\Component\Canvasfolio\Administrator\View\Image;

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
            Text::_($isNew ? 'COM_CANVASFOLIO_IMAGE_NEW' : 'COM_CANVASFOLIO_IMAGE_EDIT'),
            'images'
        );
        ToolbarHelper::apply('image.apply');
        ToolbarHelper::save('image.save');
        ToolbarHelper::save2new('image.save2new');
        if (!$isNew) {
            ToolbarHelper::save2copy('image.save2copy');
        }
        ToolbarHelper::cancel('image.cancel', 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
