<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 *
 * @copyright   (C) 2026 Roland Lüthi
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace RolandLuthi\Component\Canvasfolio\Administrator\View\Category;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * View to edit a Canvasfolio category.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The Form object
     *
     * @var  \Joomla\CMS\Form\Form
     */
    protected $form;

    /**
     * The active item
     *
     * @var  object
     */
    protected $item;

    /**
     * The model state
     *
     * @var  \Joomla\Registry\Registry
     */
    protected $state;

    /**
     * The actions the user is authorised to perform
     *
     * @var  \Joomla\Registry\Registry
     */
    protected $canDo;

    /**
     * Display the view.
     *
     * @param   string|null  $tpl  The name of the template file to parse.
     *
     * @return  void
     */
    public function display($tpl = null)
    {
        /** @var \RolandLuthi\Component\Canvasfolio\Administrator\Model\CategoryModel $model */
        $model       = $this->getModel();
        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->state = $model->getState();
        $this->canDo = ContentHelper::getActions('com_canvasfolio', 'category', (int) ($this->item->id ?? 0));

        if (\count($errors = $this->get('Errors'))) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $input = Factory::getApplication()->getInput();

        if ($input->get('layout') !== 'modal') {
            $this->addToolbar();
        }

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @return  void
     */
    protected function addToolbar()
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();
        $input->set('hidemainmenu', true);

        $user       = $app->getIdentity();
        $userId     = (int) $user->id;
        $isNew      = ((int) ($this->item->id ?? 0) === 0);
        $checkedOut = !(\is_null($this->item->checked_out ?? null) || (int) $this->item->checked_out === 0 || (int) $this->item->checked_out === $userId);
        $canDo      = $this->canDo;
        $toolbar    = Toolbar::getInstance();

        ToolbarHelper::title(
            Text::_($isNew ? 'COM_CANVASFOLIO_CATEGORY_NEW' : 'COM_CANVASFOLIO_CATEGORY_EDIT'),
            'folder category-add'
        );

        if ($isNew) {
            if ($canDo->get('core.create')) {
                $toolbar->apply('category.apply');
                $toolbar->save('category.save');
                $toolbar->save2new('category.save2new');
            }

            $toolbar->cancel('category.cancel', 'JTOOLBAR_CANCEL');
        } else {
            $itemEditable = $canDo->get('core.edit')
                || ($canDo->get('core.edit.own') && (int) ($this->item->created_user_id ?? 0) === $userId);

            if (!$checkedOut && $itemEditable) {
                $toolbar->apply('category.apply');
                $toolbar->save('category.save');

                if ($canDo->get('core.create')) {
                    $toolbar->save2new('category.save2new');
                }
            }

            if ($canDo->get('core.create')) {
                $toolbar->save2copy('category.save2copy');
            }

            if (!$checkedOut && $itemEditable && Associations::isEnabled() && ($this->item->language ?? '*') !== '*') {
                $toolbar->standardButton('associations', 'JTOOLBAR_ASSOCIATIONS', 'category.editAssociations')
                    ->icon('icon-contract')
                    ->listCheck(false);
            }

            $toolbar->cancel('category.cancel', 'JTOOLBAR_CLOSE');
        }
    }
}
