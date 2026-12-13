<?php

namespace RolandLuthi\Component\Canvasfolio\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\MVC\Model\AdminModel;
use RolandLuthi\Component\Canvasfolio\Administrator\Table\ProjectTable;

class ProjectModel extends AdminModel
{
    protected $text_prefix = 'COM_CANVASFOLIO_PROJECT';

    protected $associationsContext = 'com_canvasfolio.project';

    public $typeAlias = 'com_canvasfolio.project';

    public function getTable($name = 'Project', $prefix = 'Administrator\\Table', $options = [])
    {
        return new ProjectTable($this->getDatabase());
    }

    public function getForm($data = [], $loadData = true)
    {
        FormHelper::addFormPath(JPATH_ADMINISTRATOR . '/components/com_canvasfolio/forms');

        $form = $this->loadForm(
            'com_canvasfolio.project',
            'project',
            [
                'control'   => 'jform',
                'load_data' => $loadData,
            ]
        );

        return $form ?: false;
    }

    protected function preprocessForm(Form $form, $data, $group = 'content')
    {
        if (Associations::isEnabled()) {
            $languages = LanguageHelper::getContentLanguages(false, true, null, 'ordering', 'asc');

            if (count($languages) > 1) {
                $addform  = new \SimpleXMLElement('<form />');
                $fields   = $addform->addChild('fields');
                $fields->addAttribute('name', 'associations');
                $fieldset = $fields->addChild('fieldset');
                $fieldset->addAttribute('name', 'item_associations');

                foreach ($languages as $language) {
                    $field = $fieldset->addChild('field');
                    $field->addAttribute('name', $language->lang_code);
                    $field->addAttribute('type', 'text');
                    $field->addAttribute('language', $language->lang_code);
                    $field->addAttribute('label', $language->title);
                    $field->addAttribute('translate_label', 'false');
                }

                $form->load($addform, false);
            }
        }

        parent::preprocessForm($form, $data, $group);
    }

    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item && Associations::isEnabled()) {
            $item->associations = [];

            if (!empty($item->id)) {
                $associations = Associations::getAssociations(
                    'com_canvasfolio',
                    '#__canvasfolio_entries',
                    'com_canvasfolio.project',
                    (int) $item->id,
                    'id',
                    'alias',
                    'catid'
                );

                foreach ($associations as $tag => $association) {
                    $item->associations[$tag] = (int) $association->id;
                }
            }
        }

        return $item;
    }

    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_canvasfolio.edit.project.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        return $data;
    }

    public function save($data)
    {
        $data['title'] = trim((string) ($data['title'] ?? ''));
        $data['catid'] = (int) ($data['catid'] ?? 0);

        if ($data['title'] === '') {
            $this->setError('A project title is required.');
            return false;
        }

        if ($data['catid'] > 0) {
            $db        = $this->getDatabase();
            $catid     = (int) $data['catid'];
            $extension = $db->quote('com_canvasfolio');

            $query = $db->getQuery(true)
                ->select($db->quoteName('language'))
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' = ' . $catid)
                ->where($db->quoteName('extension') . ' = ' . $extension);

            $db->setQuery($query);
            $categoryLanguage = $db->loadResult();

            if ($categoryLanguage === null) {
                $this->setError('The selected category does not belong to Canvasfolio.');
                return false;
            }

            $projectLanguage = trim((string) ($data['language'] ?? '*'));
            $isSave2Copy     = Factory::getApplication()->getInput()->getCmd('task') === 'save2copy';

            if (!$isSave2Copy && $categoryLanguage !== $projectLanguage && $categoryLanguage !== '*') {
                $this->setError('The selected category must belong to the same language as the project.');
                return false;
            }
        }

        foreach (['publish_up', 'publish_down'] as $field) {
            if (array_key_exists($field, $data) && trim((string) $data[$field]) === '') {
                $data[$field] = null;
            }
        }

        $input     = Factory::getApplication()->getInput();
        $jformPost = $input->post->get('jform', [], 'array');
        $jformReq  = $input->get('jform', [], 'array');

        $rawAssoc = [];
        if (isset($data['associations']) && is_array($data['associations'])) {
            $rawAssoc = $data['associations'];
        } elseif (!empty($jformPost['associations']) && is_array($jformPost['associations'])) {
            $rawAssoc = $jformPost['associations'];
        } elseif (!empty($jformReq['associations']) && is_array($jformReq['associations'])) {
            $rawAssoc = $jformReq['associations'];
        }

        $lang = trim((string) ($data['language'] ?? '*'));
        if ($lang === '*') {
            $rawAssoc = [];
        }

        $id     = (int) ($data['id'] ?? 0);
        $result = parent::save($data);

        if ($result && Associations::isEnabled()) {
            $savedId = (int) $this->getState($this->getName() . '.id')
                ?: (int) $this->getState('com_canvasfolio.edit.project.id')
                ?: $id;

            $this->syncAssociations('com_canvasfolio.project', $savedId, $lang, $rawAssoc);
        }

        return $result;
    }

    protected function syncAssociations(string $context, int $savedId, string $lang, array $assocInput): void
    {
        if ($savedId <= 0) {
            return;
        }

        $db = $this->getDatabase();

        if ($lang === '' || $lang === '*') {
            $delSelf = $db->getQuery(true)
                ->delete($db->quoteName('#__associations'))
                ->where($db->quoteName('context') . ' = ' . $db->quote($context))
                ->where($db->quoteName('id') . ' = ' . $savedId);
            $db->setQuery($delSelf)->execute();
            return;
        }

        $associations = [];
        foreach ($assocInput as $tag => $assocId) {
            $tagStr  = trim((string) $tag);
            $assocId = (int) $assocId;
            if ($tagStr !== '' && $tagStr !== '*' && $assocId > 0 && $assocId !== $savedId) {
                $associations[$tagStr] = $assocId;
            }
        }

        $associations[$lang] = $savedId;
        ksort($associations);

        $ids = array_values(array_unique(array_map('intval', $associations)));

        // Alte Zuordnungen dieses Eintrags immer zuerst entfernen
        $delCurrent = $db->getQuery(true)
            ->delete($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = ' . $db->quote($context))
            ->where($db->quoteName('id') . ' = ' . $savedId);
        $db->setQuery($delCurrent)->execute();

        if (count($ids) < 2) {
            return;
        }

        $key = md5(json_encode($associations));

        $delGroup = $db->getQuery(true)
            ->delete($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = ' . $db->quote($context))
            ->whereIn($db->quoteName('id'), $ids);
        $db->setQuery($delGroup)->execute();

        $insQuery = $db->getQuery(true)
            ->insert($db->quoteName('#__associations'))
            ->columns([$db->quoteName('id'), $db->quoteName('context'), $db->quoteName('key')]);

        foreach ($ids as $assocId) {
            $insQuery->values((int) $assocId . ', ' . $db->quote($context) . ', ' . $db->quote($key));
        }

        $db->setQuery($insQuery)->execute();
    }
}