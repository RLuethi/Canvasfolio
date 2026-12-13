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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

/**
 * Canvasfolio Categories List Model (backed by #__categories with extension = 'com_canvasfolio').
 */
class CategoriesModel extends ListModel
{
    /**
     * Constructor.
     *
     * @param   array                     $config   An optional associative array of configuration settings.
     * @param   MVCFactoryInterface|null  $factory  The factory.
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'alias', 'a.alias',
                'published', 'a.published',
                'access', 'a.access', 'access_level',
                'language', 'a.language', 'language_title',
                'checked_out', 'a.checked_out',
                'checked_out_time', 'a.checked_out_time',
                'created_time', 'a.created_time',
                'created_user_id', 'a.created_user_id',
                'lft', 'a.lft',
                'rgt', 'a.rgt',
                'level', 'a.level',
                'path', 'a.path',
                'tag',
                'level',
            ];

            if (Associations::isEnabled()) {
                $config['filter_fields'][] = 'association';
            }
        }

        parent::__construct($config, $factory);
    }

    /**
     * Method to auto-populate the model state.
     *
     * @param   string  $ordering   An optional ordering field.
     * @param   string  $direction  An optional direction (asc|desc).
     *
     * @return  void
     */
    protected function populateState($ordering = 'a.lft', $direction = 'asc')
    {
        $app = Factory::getApplication();

        $forcedLanguage = $app->getInput()->get('forcedLanguage', '', 'cmd');

        if ($forcedLanguage) {
            $this->context .= '.' . $forcedLanguage;
        }

        $this->setState('filter.extension', 'com_canvasfolio');

        $params = ComponentHelper::getParams('com_canvasfolio');
        $this->setState('params', $params);

        parent::populateState($ordering, $direction);

        if ($forcedLanguage) {
            $this->setState('filter.language', $forcedLanguage);
        }
    }

    /**
     * Method to get a store id based on model configuration state.
     *
     * @param   string  $id  A prefix for the store id.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.extension');
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');
        $id .= ':' . $this->getState('filter.access');
        $id .= ':' . $this->getState('filter.language');
        $id .= ':' . $this->getState('filter.level');
        $id .= ':' . serialize($this->getState('filter.tag'));

        return parent::getStoreId($id);
    }

    /**
     * Build an SQL query to load the list data.
     *
     * @return  \Joomla\Database\DatabaseQuery
     */
    protected function getListQuery()
    {
        $db        = $this->getDatabase();
        $query     = $db->getQuery(true);
        $user      = Factory::getApplication()->getIdentity();
        $extension = 'com_canvasfolio';

        $query->select(
            $this->getState(
                'list.select',
                'a.id, a.title, a.alias, a.note, a.published, a.access'
                . ', a.checked_out, a.checked_out_time, a.created_user_id'
                . ', a.path, a.parent_id, a.level, a.lft, a.rgt'
                . ', a.language, a.params, a.metadata'
            )
        );
        $query->from($db->quoteName('#__categories', 'a'));

        $query->where($db->quoteName('a.extension') . ' = :extension')
            ->bind(':extension', $extension);

        $query->select([
            $db->quoteName('l.title', 'language_title'),
            $db->quoteName('l.image', 'language_image'),
        ])
            ->join(
                'LEFT',
                $db->quoteName('#__languages', 'l') . ' ON ' . $db->quoteName('l.lang_code') . ' = ' . $db->quoteName('a.language')
            );

        $query->select($db->quoteName('uc.name', 'editor'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'uc') . ' ON ' . $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out')
            );

        $query->select($db->quoteName('ag.title', 'access_level'))
            ->join(
                'LEFT',
                $db->quoteName('#__viewlevels', 'ag') . ' ON ' . $db->quoteName('ag.id') . ' = ' . $db->quoteName('a.access')
            );

        $query->select($db->quoteName('ua.name', 'author_name'))
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'ua') . ' ON ' . $db->quoteName('ua.id') . ' = ' . $db->quoteName('a.created_user_id')
            );

        if (Associations::isEnabled()) {
            $subQuery = $db->getQuery(true)
                ->select('COUNT(' . $db->quoteName('asso1.id') . ') > 1')
                ->from($db->quoteName('#__associations', 'asso1'))
                ->join(
                    'INNER',
                    $db->quoteName('#__associations', 'asso2')
                    . ' ON ' . $db->quoteName('asso1.key') . ' = ' . $db->quoteName('asso2.key')
                )
                ->where([
                    $db->quoteName('asso1.id') . ' = ' . $db->quoteName('a.id'),
                    $db->quoteName('asso1.context') . ' = ' . $db->quote('com_categories.item'),
                ]);

            $query->select('(' . $subQuery . ') AS ' . $db->quoteName('association'));
        }

        if ($level = (int) $this->getState('filter.level')) {
            $query->where($db->quoteName('a.level') . ' <= :level')
                ->bind(':level', $level, ParameterType::INTEGER);
        }

        if ($access = $this->getState('filter.access')) {
            if (is_numeric($access)) {
                $access = (int) $access;
                $query->where($db->quoteName('a.access') . ' = :access')
                    ->bind(':access', $access, ParameterType::INTEGER);
            } elseif (\is_array($access)) {
                $access = array_map('intval', $access);
                $query->whereIn($db->quoteName('a.access'), $access);
            }
        }

        if (!$user->authorise('core.admin')) {
            $groups = $user->getAuthorisedViewLevels();
            $query->whereIn($db->quoteName('a.access'), $groups);
        }

        $published = (string) $this->getState('filter.published');

        if (is_numeric($published)) {
            $published = (int) $published;
            $query->where($db->quoteName('a.published') . ' = :published')
                ->bind(':published', $published, ParameterType::INTEGER);
        } elseif ($published === '') {
            $query->where($db->quoteName('a.published') . ' IN (0, 1)');
        }

        $search = $this->getState('filter.search');

        if (!empty($search)) {
            if (stripos($search, 'id:') === 0) {
                $searchId = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :searchId')
                    ->bind(':searchId', $searchId, ParameterType::INTEGER);
            } else {
                $searchLike = '%' . str_replace(' ', '%', trim($search)) . '%';
                $query->where(
                    '(' . $db->quoteName('a.title') . ' LIKE :searchTitle OR '
                    . $db->quoteName('a.alias') . ' LIKE :searchAlias OR '
                    . $db->quoteName('a.note') . ' LIKE :searchNote)'
                )
                    ->bind(':searchTitle', $searchLike)
                    ->bind(':searchAlias', $searchLike)
                    ->bind(':searchNote', $searchLike);
            }
        }

        if ($language = $this->getState('filter.language')) {
            $query->where($db->quoteName('a.language') . ' = :language')
                ->bind(':language', $language);
        }

        $tag = $this->getState('filter.tag');

        if (\is_array($tag) && \count($tag) === 1 && $tag[0] !== '') {
            $tag = (int) $tag[0];
        }

        if (\is_array($tag)) {
            $tag = array_values(array_filter(array_map('intval', $tag)));

            if (!empty($tag)) {
                $subQuery = $db->getQuery(true)
                    ->select('DISTINCT ' . $db->quoteName('content_item_id'))
                    ->from($db->quoteName('#__contentitem_tag_map'))
                    ->where([
                        $db->quoteName('type_alias') . ' = ' . $db->quote('com_canvasfolio.category'),
                    ])
                    ->whereIn($db->quoteName('tag_id'), $tag);

                $query->join(
                    'INNER',
                    '(' . $subQuery . ') AS ' . $db->quoteName('tagmap')
                    . ' ON ' . $db->quoteName('tagmap.content_item_id') . ' = ' . $db->quoteName('a.id')
                );
            }
        } elseif (is_numeric($tag) && (int) $tag > 0) {
            $tag = (int) $tag;
            $query->join(
                'INNER',
                $db->quoteName('#__contentitem_tag_map', 'tagmap')
                . ' ON ' . $db->quoteName('tagmap.content_item_id') . ' = ' . $db->quoteName('a.id')
                . ' AND ' . $db->quoteName('tagmap.type_alias') . ' = ' . $db->quote('com_canvasfolio.category')
                . ' AND ' . $db->quoteName('tagmap.tag_id') . ' = :tagId'
            )
                ->bind(':tagId', $tag, ParameterType::INTEGER);
        }

        $orderCol  = $this->state->get('list.ordering', 'a.lft');
        $orderDirn = $this->state->get('list.direction', 'asc');

        $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));

        return $query;
    }
}
