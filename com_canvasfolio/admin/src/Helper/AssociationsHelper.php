<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 *
 * @copyright   (C) 2026 Roland Lüthi
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace RolandLuthi\Component\Canvasfolio\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Association\AssociationExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use RolandLuthi\Component\Canvasfolio\Administrator\Table\CategoryTable;
use RolandLuthi\Component\Canvasfolio\Administrator\Table\ProjectTable;

/**
 * Association integration for Canvasfolio categories and projects.
 *
 * Associations are stored in Joomla's #__associations table.
 * Image records are linked directly via entry_id and language without #__associations.
 */
class AssociationsHelper extends AssociationExtensionHelper
{
    protected $extension = 'com_canvasfolio';

    protected $itemTypes = ['category', 'project'];

    protected $associationsSupport = true;

    public function getAssociationsForItem($id = 0, $view = null)
    {
        $view = $view ?: Factory::getApplication()->getInput()->getCmd('view');
        $id   = (int) ($id ?: Factory::getApplication()->getInput()->getInt('id'));

        if ($id < 1) {
            return [];
        }

        if ($view === 'category' || $view === 'categories') {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName('extension'))
                    ->from($db->quoteName('#__categories'))
                    ->where($db->quoteName('id') . ' = ' . $id)
            );

            if ($db->loadResult() !== $this->extension) {
                return [];
            }

            $items = Associations::getAssociations(
                $this->extension,
                '#__categories',
                'com_categories.item',
                $id,
                'id',
                'title',
                ''
            );

            $links = [];
            foreach ($items as $tag => $item) {
                if ((string) ($item->extension ?? $this->extension) === $this->extension) {
                    $links[$tag] = Route::_('index.php?option=com_canvasfolio&view=category&layout=edit&id=' . (int) $item->id);
                }
            }

            return $links;
        }

        if ($view === 'project' || $view === 'projects') {
            $items = Associations::getAssociations(
                $this->extension,
                '#__canvasfolio_entries',
                'com_canvasfolio.project',
                $id,
                'id',
                'title',
                'catid'
            );

            $links = [];
            foreach ($items as $tag => $item) {
                $links[$tag] = Route::_('index.php?option=com_canvasfolio&view=project&layout=edit&id=' . (int) $item->id);
            }

            return $links;
        }

        return [];
    }

    public function getAssociations($typeName, $id, $ge = false)
    {
        $type = $this->getType($typeName);

        if (empty($type['tables']['a']) || (int) $id < 1) {
            return [];
        }

        $context    = 'com_canvasfolio.' . $typeName;
        $titleField = 'title';
        $catidField = 'catid';

        if ($typeName === 'category') {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName('extension'))
                    ->from($db->quoteName('#__categories'))
                    ->where($db->quoteName('id') . ' = ' . (int) $id)
            );

            if ($db->loadResult() !== $this->extension) {
                return [];
            }

            $context    = 'com_categories.item';
            $catidField = '';
        }

        $items = Associations::getAssociations(
            $this->extension,
            $type['tables']['a'],
            $context,
            (int) $id,
            'id',
            $titleField,
            $catidField
        );

        if ($typeName === 'category') {
            foreach ($items as $tag => $item) {
                if (isset($item->extension) && $item->extension !== $this->extension) {
                    unset($items[$tag]);
                }
            }
        }

        return $items;
    }

    public function getItem($typeName, $id)
    {
        if ((int) $id < 1) {
            return null;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);

        switch ($typeName) {
            case 'category':
                $table = new CategoryTable($db);
                if (!$table->load((int) $id) || (string) $table->extension !== $this->extension) {
                    return null;
                }
                return $table;

            case 'project':
                $table = new ProjectTable($db);
                return $table->load((int) $id) ? $table : null;

            default:
                return null;
        }
    }

    public function getType($typeName = '')
    {
        $fields  = $this->getFieldsTemplate();
        $support = $this->getSupportTemplate();
        $tables  = [];
        $title   = '';

        switch ($typeName) {
            case 'category':
                $title                     = 'category';
                $tables                    = ['a' => '#__categories'];
                $fields['title']           = 'a.title';
                $fields['alias']           = 'a.alias';
                $fields['state']           = 'a.published';
                $fields['catid']           = '';
                $fields['language']        = 'a.language';
                $fields['access']          = 'a.access';
                $fields['ordering']        = 'a.lft';
                $fields['level']           = 'a.level';
                $fields['created_user_id'] = 'a.created_user_id';
                $support['state']          = true;
                $support['acl']            = true;
                $support['checkout']       = true;
                $support['save2copy']      = true;
                break;

            case 'project':
                $title                     = 'project';
                $tables                    = ['a' => '#__canvasfolio_entries'];
                $fields['title']           = 'a.title';
                $fields['alias']           = 'a.alias';
                $fields['state']           = 'a.state';
                $fields['catid']           = 'a.catid';
                $fields['language']        = 'a.language';
                $fields['access']          = 'a.access';
                $fields['ordering']        = 'a.ordering';
                $fields['created_user_id'] = 'a.created_by';
                $support['state']          = true;
                $support['acl']            = true;
                $support['checkout']       = true;
                $support['category']       = true;
                $support['save2copy']      = true;
                break;
        }

        return [
            'fields'     => $fields,
            'support'    => $support,
            'tables'     => $tables,
            'joins'      => [],
            'title'      => $title,
            'urlOptions' => [],
        ];
    }
}