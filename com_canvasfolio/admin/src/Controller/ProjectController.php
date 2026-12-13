<?php

namespace RolandLuthi\Component\Canvasfolio\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class ProjectController extends FormController
{
    protected $view_list = 'projects';

    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
    {
        $append = parent::getRedirectToItemAppend($recordId, $urlVar);

        if ($this->input->getCmd('tmpl') === 'component') {
            $append .= '&tmpl=component';
        }

        return $append;
    }

    protected function getRedirectToListAppend()
    {
        $append = parent::getRedirectToListAppend();

        if ($this->input->getCmd('tmpl') === 'component') {
            $append .= '&tmpl=component';
        }

        return $append;
    }

    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        parent::postSaveHook($model, $validData);

        if ($this->input->getCmd('task') === 'save2copy') {
            $sourceId = $this->input->getInt('id');
            $newId    = (int) $model->getState($model->getName() . '.id')
                ?: (int) $model->getState('com_canvasfolio.edit.project.id');
            $lang     = trim((string) ($validData['language'] ?? ''));

            if ($sourceId > 0 && $newId > 0 && $sourceId !== $newId && $lang !== '' && $lang !== '*' && method_exists($model, 'linkAssociationFromSource')) {
                $model->linkAssociationFromSource($sourceId, $newId, $lang);
            }
        }
    }
}