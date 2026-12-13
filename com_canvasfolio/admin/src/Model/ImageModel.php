<?php

namespace RolandLuthi\Component\Canvasfolio\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\MVC\Model\AdminModel;
use RolandLuthi\Component\Canvasfolio\Administrator\Table\ImageTable;

class ImageModel extends AdminModel
{
    protected $text_prefix = 'COM_CANVASFOLIO_IMAGE';

    public $typeAlias = 'com_canvasfolio.image';

    public function getTable($name = 'Image', $prefix = 'Administrator\\Table', $options = [])
    {
        return new ImageTable($this->getDatabase());
    }

    public function getForm($data = [], $loadData = true)
    {
        FormHelper::addFormPath(JPATH_ADMINISTRATOR . '/components/com_canvasfolio/forms');

        $form = $this->loadForm(
            'com_canvasfolio.image',
            'images',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        return $form ?: false;
    }

    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_canvasfolio.edit.image.data', []);

        return empty($data) ? $this->getItem() : $data;
    }

    public function save($data)
    {
        $data['entry_id'] = (int) ($data['entry_id'] ?? 0);
        $data['image']    = trim((string) ($data['image'] ?? ''));

        if ($data['entry_id'] < 1) {
            $this->setError('A project must be selected.');
            return false;
        }

        if ($data['image'] === '') {
            $this->setError('An image must be selected.');
            return false;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('language'))
            ->from($db->quoteName('#__canvasfolio_entries'))
            ->where($db->quoteName('id') . ' = :entry_id')
            ->where($db->quoteName('state') . ' != -2')
            ->bind(':entry_id', $data['entry_id']);

        $db->setQuery($query);
        $projectLanguage = $db->loadResult();

        if ($projectLanguage === null) {
            $this->setError('The selected project does not exist or is trashed.');
            return false;
        }

        $imageLanguage = trim((string) ($data['language'] ?? '*'));
        $isSave2Copy   = Factory::getApplication()->getInput()->getCmd('task') === 'save2copy';

        if (!$isSave2Copy && $imageLanguage !== $projectLanguage && $imageLanguage !== '*') {
            $this->setError('The selected image language must match the language of the selected project.');
            return false;
        }

        return parent::save($data);
    }
}
