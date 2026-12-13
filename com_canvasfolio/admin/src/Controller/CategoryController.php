<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 *
 * @copyright   (C) 2026 Roland Lüthi
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace RolandLuthi\Component\Canvasfolio\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

/**
 * Controller for editing a single Canvasfolio category.
 */
class CategoryController extends FormController
{
    /**
     * The prefix to use with controller messages.
     *
     * @var  string
     */
    protected $text_prefix = 'COM_CANVASFOLIO';

    /**
     * The list view name.
     *
     * @var  string
     */
    protected $view_list = 'categories';

    /**
     * Append tmpl=component to item redirects when inside a component/modal popup.
     *
     * @param   integer|null  $recordId  The primary key id for the item.
     * @param   string        $urlVar    The name of the URL variable for the id.
     *
     * @return  string
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
    {
        $append = parent::getRedirectToItemAppend($recordId, $urlVar);

        if ($this->input->getCmd('tmpl') === 'component') {
            $append .= '&tmpl=component';
        }

        return $append;
    }

    /**
     * Append tmpl=component to list redirects when inside a component/modal popup.
     *
     * @return  string
     */
    protected function getRedirectToListAppend()
    {
        $append = parent::getRedirectToListAppend();

        if ($this->input->getCmd('tmpl') === 'component') {
            $append .= '&tmpl=component';
        }

        return $append;
    }
}
