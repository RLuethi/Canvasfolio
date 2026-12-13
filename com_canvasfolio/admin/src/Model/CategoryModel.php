<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 *
 * @copyright   (C) 2026 Roland Lüthi
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace RolandLuthi\Component\Canvasfolio\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\TagsHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Table;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use Joomla\String\StringHelper;
use Joomla\Utilities\ArrayHelper;

/**
 * Canvasfolio Category Model (backed by #__categories with extension = 'com_canvasfolio').
 */
class CategoryModel extends AdminModel
{
    /**
     * The prefix to use with controller messages.
     *
     * @var  string
     */
    protected $text_prefix = 'COM_CANVASFOLIO';

    /**
     * The type alias for this content type.
     *
     * @var  string
     */
    public $typeAlias = 'com_canvasfolio.category';

    /**
     * Context in #__associations (not com_categories.item).
     *
     * @var  string
     */
    protected $associationsContext = 'com_canvasfolio.category.item';

    /**
     * Method to test whether a record can be deleted.
     *
     * @param   object  $record  A record object.
     *
     * @return  boolean
     */
    protected function canDelete($record)
    {
        if (empty($record->id)) {
            return false;
        }

        return Factory::getApplication()->getIdentity()->authorise(
            'core.delete',
            'com_canvasfolio.category.' . (int) $record->id
        );
    }

    /**
     * Method to test whether a record can have its state changed.
     *
     * @param   object  $record  A record object.
     *
     * @return  boolean
     */
    protected function canEditState($record)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!empty($record->id)) {
            return $user->authorise('core.edit.state', 'com_canvasfolio.category.' . (int) $record->id);
        }

        if (!empty($record->parent_id)) {
            return $user->authorise('core.edit.state', 'com_canvasfolio.category.' . (int) $record->parent_id);
        }

        return $user->authorise('core.edit.state', 'com_canvasfolio');
    }

    /**
     * Returns a reference to a Table object, always creating it.
     *
     * @param   string  $type    The table type to instantiate
     * @param   string  $prefix  A prefix for the table class name. Optional.
     * @param   array   $config  Configuration array for model. Optional.
     *
     * @return  Table
     */
    public function getTable($type = 'Category', $prefix = 'Administrator', $config = [])
    {
        return parent::getTable($type, $prefix, $config);
    }

    /**
     * Auto-populate the model state.
     *
     * @return  void
     */
    protected function populateState()
    {
        $app = Factory::getApplication();

        $parentId = $app->getInput()->getInt('parent_id');
        $this->setState('category.parent_id', $parentId);

        $pk = $app->getInput()->getInt('id');
        $this->setState($this->getName() . '.id', $pk);

        $this->setState('category.extension', 'com_canvasfolio');
        $this->setState('category.component', 'com_canvasfolio');

        $params = ComponentHelper::getParams('com_canvasfolio');
        $this->setState('params', $params);
    }

    /**
     * Method to get a category.
     *
     * @param   integer|null  $pk  An optional id of the object to get.
     *
     * @return  mixed  Category data object on success, false on failure.
     */
    public function getItem($pk = null)
    {
        $result = parent::getItem($pk);

        if (!$result) {
            return false;
        }

        if (!empty($result->id) && ($result->extension ?? '') !== 'com_canvasfolio') {
            $this->setError(Text::_('JERROR_ALERTNOAUTHOR'));

            return false;
        }

        if (empty($result->id)) {
            $result->parent_id = (int) $this->getState('category.parent_id', 1);
            $result->extension = 'com_canvasfolio';
        } else {
            $result->tags = new TagsHelper;
            $result->tags->getTagIds($result->id, 'com_canvasfolio.category');
        }

        if (isset($result->params) && \is_string($result->params)) {
            $registry = new Registry($result->params);
            $result->params = $registry->toArray();
        }

        if (isset($result->metadata) && \is_string($result->metadata)) {
            $registry = new Registry($result->metadata);
            $result->metadata = $registry->toArray();
        }

        $result->associations = [];

        if ($this->getAssoc() && !empty($result->id)) {
            $associations = Associations::getAssociations(
                'com_canvasfolio',
                '#__categories',
                $this->associationsContext,
                (int) $result->id,
                'id',
                'alias',
                ''
            );

            foreach ($associations as $tag => $association) {
                $result->associations[$tag] = (int) $association->id;
            }
        }

        return $result;
    }

    /**
     * Method to get the record form.
     *
     * @param   array    $data      Data for the form.
     * @param   boolean  $loadData  True if the form is to load its own data.
     *
     * @return  Form|boolean
     */
    public function getForm($data = [], $loadData = true)
    {
        $input = Factory::getApplication()->getInput();

        $form = $this->loadForm(
            'com_canvasfolio.category',
            'category',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (empty($form)) {
            return false;
        }

        $form->setValue('extension', null, 'com_canvasfolio');

        $user = Factory::getApplication()->getIdentity();

        if (!$user->authorise('core.edit.state', 'com_canvasfolio.category.' . $input->getInt('id'))) {
            $form->setFieldAttribute('published', 'disabled', 'true');
            $form->setFieldAttribute('published', 'filter', 'unset');
        }

        if (!$user->authorise('core.manage', 'com_users')) {
            $form->setFieldAttribute('created_user_id', 'filter', 'unset');
        }

        return $form;
    }

    /**
     * Method to determine if associations are enabled.
     *
     * @return  boolean
     */
    public function getAssoc()
    {
        static $assoc = null;

        if ($assoc !== null) {
            return $assoc;
        }

        $assoc = Associations::isEnabled();

        return $assoc;
    }

    /**
     * Method to get the data that should be injected in the form.
     *
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_canvasfolio.edit.category.data', []);

        if (empty($data)) {
            $data = $this->getItem();

            if (empty($data->extension)) {
                $data->extension = 'com_canvasfolio';
            }

            if (empty($data->id)) {
                $filters = (array) $app->getUserState('com_canvasfolio.categories.filter', []);

                $data->published = $app->getInput()->getInt(
                    'published',
                    (isset($filters['published']) && $filters['published'] !== '') ? (int) $filters['published'] : 1
                );
                $data->language = $app->getInput()->getString(
                    'language',
                    !empty($filters['language']) ? $filters['language'] : '*'
                );
                $data->access = $app->getInput()->getInt(
                    'access',
                    !empty($filters['access']) ? (int) $filters['access'] : (int) $app->get('access')
                );
            }
        }

        $this->preprocessData('com_canvasfolio.category', $data);

        return $data;
    }

    /**
     * Prepare and sanitise the table prior to saving.
     *
     * @param   Table  $table  A Table object.
     *
     * @return  void
     */
    protected function prepareTable($table)
    {
        $table->extension = 'com_canvasfolio';
        $table->title     = htmlspecialchars_decode((string) $table->title, ENT_QUOTES);
        $table->alias     = ApplicationHelper::stringURLSafe((string) $table->alias, $table->language ?? '');

        if (empty($table->alias)) {
            $table->alias = ApplicationHelper::stringURLSafe((string) $table->title, $table->language ?? '');

            if (trim(str_replace('-', '', $table->alias)) === '') {
                $table->alias = Factory::getDate()->format('Y-m-d-H-i-s');
            }
        }

        if (empty($table->params)) {
            $table->params = '{}';
        }

        if (empty($table->metadata)) {
            $table->metadata = '{}';
        }
    }

    /**
     * Dynamically add the item_associations fieldset with modal_category fields (select="true").
     *
     * @param   Form    $form   A Form object.
     * @param   mixed   $data   The data expected for the form.
     * @param   string  $group  The name of the plugin group to import.
     *
     * @return  void
     */
    protected function preprocessForm(Form $form, $data, $group = 'content')
    {
        $languages = LanguageHelper::getContentLanguages(false, true, null, 'ordering', 'asc');

        if ($this->getAssoc() && \count($languages) > 1) {
            $addform = new \SimpleXMLElement('<form />');
            $fields  = $addform->addChild('fields');
            $fields->addAttribute('name', 'associations');
            $fields->addAttribute('addfieldprefix', 'Joomla\\Component\\Categories\\Administrator\\Field');

            $fieldset = $fields->addChild('fieldset');
            $fieldset->addAttribute('name', 'item_associations');

            foreach ($languages as $language) {
                $field = $fieldset->addChild('field');
                $field->addAttribute('name', $language->lang_code);
                $field->addAttribute('type', 'modal_category');
                $field->addAttribute('extension', 'com_canvasfolio');
                $field->addAttribute('language', $language->lang_code);
                $field->addAttribute('label', $language->title);
                $field->addAttribute('translate_label', 'false');
                $field->addAttribute('select', 'true');
                $field->addAttribute('new', 'true');
                $field->addAttribute('edit', 'true');
                $field->addAttribute('clear', 'true');
                $field->addAttribute('propagate', 'true');
            }

            $form->load($addform, false);
        }

        parent::preprocessForm($form, $data, $group);
    }

    /**
     * Method to save the form data.
     *
     * @param   array  $data  The form data.
     *
     * @return  boolean  True on success.
     */
    public function save($data)
    {
        $app         = Factory::getApplication();
        $input       = $app->getInput();
        $table       = $this->getTable();
        $context     = $this->option . '.' . $this->name;
        $pk          = !empty($data['id']) ? (int) $data['id'] : (int) $this->getState($this->getName() . '.id');
        $rootId      = (int) $table->getRootId();
        $isNew       = true;
        $isSave2Copy = ($input->get('task') === 'save2copy');
        $referenceId = $isSave2Copy ? $input->getInt('id') : 0;

        PluginHelper::importPlugin('content');

        $data['extension'] = 'com_canvasfolio';
        $data['parent_id'] = isset($data['parent_id']) ? (int) $data['parent_id'] : 0;

        if ($pk > 0) {
            if (!$table->load($pk) || $table->extension !== 'com_canvasfolio') {
                $this->setError(Text::_('JERROR_ALERTNOAUTHOR'));

                return false;
            }

            $isNew = false;

            if ($data['parent_id'] === 0) {
                $data['parent_id'] = (int) $table->parent_id;
            }
        }

        if ($data['parent_id'] === 0) {
            $data['parent_id'] = $rootId > 0 ? $rootId : 1;
        }

        if ((int) $table->parent_id !== $data['parent_id'] || (int) ($data['id'] ?? 0) === 0) {
            $table->setLocation($data['parent_id'], 'last-child');
        }

        if ($isSave2Copy) {
            $origTable = clone $this->getTable();
            $origTable->load($referenceId);

            if ($data['title'] === $origTable->title) {
                [$title, $alias] = $this->generateNewTitle($data['parent_id'], $data['alias'], $data['title']);
                $data['title'] = $title;
                $data['alias'] = $alias;
            } elseif ($data['alias'] === $origTable->alias) {
                $data['alias'] = '';
            }

            $data['published'] = 0;
        }

        if (!empty($data['tags']) && $data['tags'][0] !== '') {
            $table->newTags = $data['tags'];
        }

        if (!$table->bind($data)) {
            $this->setError($table->getError());

            return false;
        }

        $this->prepareTable($table);

        if (!$table->check()) {
            $this->setError($table->getError());

            return false;
        }

        $result = $app->triggerEvent($this->event_before_save, [$context, &$table, $isNew, $data]);

        if (\in_array(false, $result, true)) {
            $this->setError($table->getError());

            return false;
        }

        if (!$table->store()) {
            $this->setError($table->getError());

            return false;
        }

        if ($this->getAssoc()) {
            if ($isSave2Copy && $referenceId > 0) {
                if (!$this->saveCopyAssociations($table, $referenceId, $data)) {
                    return false;
                }
            } elseif (!$this->saveAssociations($table, $data)) {
                return false;
            }
        }

        $app->triggerEvent($this->event_after_save, [$context, &$table, $isNew, $data]);

        if ($rootId > 0 && (int) $table->parent_id !== $rootId) {
            if (!$table->rebuildPath($table->id)) {
                $this->setError($table->getError());

                return false;
            }
        }

        $this->setState($this->getName() . '.id', (int) $table->id);
        $this->cleanCache();

        return true;
    }

    /**
     * Handle save2copy association linking directly in #__associations.
     *
     * @param   Table    $table        Newly saved copied category table.
     * @param   integer  $referenceId  Original category ID from which save2copy was triggered.
     * @param   array    $data         Submitted form data.
     *
     * @return  boolean
     */
    protected function saveCopyAssociations(Table $table, int $referenceId, array $data): bool
    {
        $newId = (int) $table->id;

        if ($newId <= 0 || $referenceId <= 0 || $newId === $referenceId) {
            return true;
        }

        if (($table->language ?? '*') === '*') {
            return true;
        }

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select($db->quoteName('key'))
            ->from($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = :context')
            ->where($db->quoteName('id') . ' = :refId')
            ->bind(':context', $this->associationsContext)
            ->bind(':refId', $referenceId, ParameterType::INTEGER);
        $db->setQuery($query);
        $existingKey = (string) $db->loadResult();

        $cleanNew = $db->getQuery(true)
            ->delete($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = :context')
            ->where($db->quoteName('id') . ' = :newId')
            ->bind(':context', $this->associationsContext)
            ->bind(':newId', $newId, ParameterType::INTEGER);
        $db->setQuery($cleanNew)->execute();

        if ($existingKey !== '') {
            $insert = $db->getQuery(true)
                ->insert($db->quoteName('#__associations'))
                ->columns([$db->quoteName('id'), $db->quoteName('context'), $db->quoteName('key')])
                ->values($newId . ', ' . $db->quote($this->associationsContext) . ', ' . $db->quote($existingKey));

            try {
                $db->setQuery($insert)->execute();
            } catch (\RuntimeException $e) {
                $this->setError($e->getMessage());

                return false;
            }

            return true;
        }

        $refTable = clone $this->getTable();

        if (!$refTable->load($referenceId) || ($refTable->language ?? '*') === '*') {
            return true;
        }

        if ($refTable->language === $table->language) {
            return true;
        }

        $newKey = md5(json_encode([
            $refTable->language => $referenceId,
            $table->language    => $newId,
        ]));

        $insertBoth = $db->getQuery(true)
            ->insert($db->quoteName('#__associations'))
            ->columns([$db->quoteName('id'), $db->quoteName('context'), $db->quoteName('key')])
            ->values($referenceId . ', ' . $db->quote($this->associationsContext) . ', ' . $db->quote($newKey))
            ->values($newId . ', ' . $db->quote($this->associationsContext) . ', ' . $db->quote($newKey));

        try {
            $db->setQuery($insertBoth)->execute();
        } catch (\RuntimeException $e) {
            $this->setError($e->getMessage());

            return false;
        }

        return true;
    }

    /**
     * Persist category language associations in #__associations.
     *
     * @param   Table  $table  Saved category table instance.
     * @param   array  $data   Submitted form data.
     *
     * @return  boolean
     */
    protected function saveAssociations(Table $table, array $data): bool
    {
        $app          = Factory::getApplication();
        $db           = $this->getDatabase();
        $associations = isset($data['associations']) && \is_array($data['associations']) ? $data['associations'] : [];
        $associations = ArrayHelper::toInteger($associations);

        foreach ($associations as $tag => $id) {
            if ($id <= 0) {
                unset($associations[$tag]);
            }
        }

        $allLanguage = ($table->language === '*');

        if ($allLanguage && !empty($associations)) {
            $app->enqueueMessage(Text::_('COM_CANVASFOLIO_ERROR_ALL_LANGUAGE_ASSOCIATED'), 'notice');
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName('key'))
            ->from($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = :context')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':context', $this->associationsContext)
            ->bind(':id', $table->id, ParameterType::INTEGER);
        $db->setQuery($query);
        $oldKey = (string) $db->loadResult();

        $deleteQuery = $db->getQuery(true)
            ->delete($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = ' . $db->quote($this->associationsContext));

        if (!empty($associations)) {
            $ids = implode(',', array_map('intval', array_values($associations)));

            if ($oldKey !== '') {
                $deleteQuery->where('(' . $db->quoteName('id') . ' IN (' . $ids . ') OR ' . $db->quoteName('key') . ' = ' . $db->quote($oldKey) . ')');
            } else {
                $deleteQuery->where($db->quoteName('id') . ' IN (' . $ids . ')');
            }
        } elseif ($oldKey !== '') {
            $deleteQuery->where($db->quoteName('key') . ' = ' . $db->quote($oldKey));
        } else {
            $deleteQuery->where($db->quoteName('id') . ' = ' . (int) $table->id);
        }

        try {
            $db->setQuery($deleteQuery)->execute();
        } catch (\RuntimeException $e) {
            $this->setError($e->getMessage());

            return false;
        }

        if (!$allLanguage) {
            $associations[$table->language] = (int) $table->id;
        }

        if (\count($associations) > 1) {
            $key         = md5(json_encode($associations));
            $insertQuery = $db->getQuery(true)
                ->insert($db->quoteName('#__associations'))
                ->columns([$db->quoteName('id'), $db->quoteName('context'), $db->quoteName('key')]);

            foreach ($associations as $id) {
                $insertQuery->values((int) $id . ', ' . $db->quote($this->associationsContext) . ', ' . $db->quote($key));
            }

            try {
                $db->setQuery($insertQuery)->execute();
            } catch (\RuntimeException $e) {
                $this->setError($e->getMessage());

                return false;
            }
        }

        return true;
    }

    /**
     * Method to change the title & alias when copying a category.
     *
     * @param   integer  $parent_id  The id of the parent.
     * @param   string   $alias      The alias.
     * @param   string   $title      The title.
     *
     * @return  array
     */
    protected function generateNewTitle($parent_id, $alias, $title)
    {
        $table = $this->getTable();

        while ($table->load(['alias' => $alias, 'parent_id' => (int) $parent_id, 'extension' => 'com_canvasfolio'])) {
            $title = StringHelper::increment($title);
            $alias = StringHelper::increment($alias, 'dash');
        }

        return [$title, $alias];
    }
}
