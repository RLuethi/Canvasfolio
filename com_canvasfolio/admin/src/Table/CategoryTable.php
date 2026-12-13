<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 *
 * @copyright   (C) 2026 Roland Lüthi
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace RolandLuthi\Component\Canvasfolio\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Nested;
use Joomla\CMS\Tag\TaggableTableInterface;
use Joomla\CMS\Tag\TaggableTableTrait;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * Canvasfolio Category Table class mapped onto #__categories (extension = com_canvasfolio).
 */
class CategoryTable extends Nested implements TaggableTableInterface
{
    use TaggableTableTrait;

    /**
     * Constructor
     *
     * @param   DatabaseDriver  $db  Database connector object
     */
    public function __construct(DatabaseDriver $db)
    {
        $this->typeAlias = 'com_canvasfolio.category';

        parent::__construct('#__categories', 'id', $db);
    }

    /**
     * Overloaded check method to ensure data integrity within extension = com_canvasfolio.
     *
     * @return  boolean  True on success.
     */
    public function check()
    {
        if (empty($this->extension)) {
            $this->extension = 'com_canvasfolio';
        }

        if (trim($this->title) === '') {
            $this->setError(Text::_('COM_CATEGORIES_WARNING_PROVIDE_VALID_NAME'));

            return false;
        }

        if (empty($this->alias)) {
            $this->alias = $this->title;
        }

        $this->alias = ApplicationHelper::stringURLSafe($this->alias, $this->language ?? '');

        if (trim(str_replace('-', '', $this->alias)) === '') {
            $this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }

        $table = new self($this->getDbo());

        if ($table->load([
            'alias'     => $this->alias,
            'parent_id' => (int) $this->parent_id,
            'extension' => $this->extension,
        ]) && ($table->id != $this->id || (int) $this->id === 0)) {
            $this->setError(Text::_('JLIB_DATABASE_ERROR_CATEGORY_UNIQUE_ALIAS'));

            return false;
        }

        if ($this->params === null) {
            $this->params = '{}';
        }

        if ($this->metadata === null) {
            $this->metadata = '{}';
        }

        if ($this->description === null) {
            $this->description = '';
        }

        if ($this->metadesc === null) {
            $this->metadesc = '';
        }

        if ($this->metakey === null) {
            $this->metakey = '';
        }

        if ($this->note === null) {
            $this->note = '';
        }

        return true;
    }

    /**
     * Overloaded bind function.
     *
     * @param   array   $array   Named array
     * @param   string  $ignore  An optional array or space separated list of properties to ignore while binding.
     *
     * @return  boolean  True on success.
     */
    public function bind($array, $ignore = '')
    {
        if (isset($array['params']) && \is_array($array['params'])) {
            $registry = new Registry($array['params']);
            $array['params'] = (string) $registry;
        }

        if (isset($array['metadata']) && \is_array($array['metadata'])) {
            $registry = new Registry($array['metadata']);
            $array['metadata'] = (string) $registry;
        }

        if (isset($array['rules']) && \is_array($array['rules'])) {
            $rules = new Rules($array['rules']);
            $this->setRules($rules);
        }

        return parent::bind($array, $ignore);
    }

    /**
     * Method to store a node in the database table.
     *
     * @param   boolean  $updateNulls  True to update null values as well.
     *
     * @return  boolean  True on success.
     */
    public function store($updateNulls = false)
    {
        $date = Factory::getDate()->toSql();
        $user = Factory::getApplication()->getIdentity();

        if (empty($this->extension)) {
            $this->extension = 'com_canvasfolio';
        }

        if (!(int) $this->created_time) {
            $this->created_time = $date;
        }

        if ($this->id) {
            $this->modified_user_id = (int) $user->id;
            $this->modified_time    = $date;
        } else {
            if (!(int) $this->modified_time) {
                $this->modified_time = $this->created_time;
            }

            if (empty($this->created_user_id)) {
                $this->created_user_id = (int) $user->id;
            }

            if (empty($this->modified_user_id)) {
                $this->modified_user_id = (int) $this->created_user_id;
            }
        }

        return parent::store($updateNulls);
    }

    /**
     * Method to compute the default name of the asset.
     *
     * @return  string
     */
    protected function _getAssetName()
    {
        $k = $this->_tbl_key;

        return 'com_canvasfolio.category.' . (int) $this->$k;
    }

    /**
     * Method to return the title to use for the asset table.
     *
     * @return  string
     */
    protected function _getAssetTitle()
    {
        return $this->title;
    }

    /**
     * Get the parent asset id for the current category.
     *
     * @param   \Joomla\CMS\Table\Table|null  $table  A Table object for the asset parent.
     * @param   integer|null                    $id     Id to look up.
     *
     * @return  integer  The parent asset id for the category.
     */
    protected function _getAssetParentId(?\Joomla\CMS\Table\Table $table = null, $id = null)
    {
        $assetId   = null;
        $rootId    = (int) $this->getRootId();
        $extension = 'com_canvasfolio';
        $db        = $this->getDbo();

        if ($rootId > 0 && (int) $this->parent_id !== $rootId) {
            $query = $db->getQuery(true)
                ->select($db->quoteName('asset_id'))
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' = :parentId')
                ->where($db->quoteName('extension') . ' = :extension')
                ->bind(':parentId', $this->parent_id, ParameterType::INTEGER)
                ->bind(':extension', $extension);

            $db->setQuery($query);

            if ($result = $db->loadResult()) {
                $assetId = (int) $result;
            }
        }

        if ($assetId === null) {
            $query = $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__assets'))
                ->where($db->quoteName('name') . ' = :extension')
                ->bind(':extension', $extension);

            $db->setQuery($query);

            if ($result = $db->loadResult()) {
                $assetId = (int) $result;
            }
        }

        if ($assetId) {
            return $assetId;
        }

        return parent::_getAssetParentId($table, $id);
    }

    /**
     * Get the type alias for the history table.
     *
     * @return  string
     */
    public function getTypeAlias()
    {
        return 'com_canvasfolio.category';
    }
}
