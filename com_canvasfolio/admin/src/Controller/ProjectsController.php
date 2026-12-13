<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;

class ProjectsController extends AdminController
{
    protected $text_prefix = 'COM_CANVASFOLIO_PROJECTS';


    public function trash()
    {
        $cid = (array) $this->input->get('cid', [], 'array');
        $cid = array_values(array_filter(array_map('intval', $cid)));

        if (!$cid) {
            $this->setMessage(Text::_('JERROR_NO_ITEMS_SELECTED'), 'warning');
        } else {
            $model = $this->getModel();
            if ($model->publish($cid, -2)) {
                $this->setMessage(Text::sprintf('COM_CANVASFOLIO_PROJECTS_N_ITEMS_TRASHED', count($cid)));
            } else {
                $this->setMessage($model->getError(), 'error');
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_canvasfolio&view=projects', false));
    }

    public function getModel($name = 'Project', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
