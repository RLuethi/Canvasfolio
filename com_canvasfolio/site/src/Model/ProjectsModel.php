<?php
namespace RolandLuthi\Component\Canvasfolio\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ItemModel;

class ProjectsModel extends ItemModel
{
    public function getItem($pk = null)
    {
        $app = Factory::getApplication();
        $id = (int) ($pk ?: $app->input->getInt('id'));
        if (!$id) {
            return null;
        }

        $db = $this->getDatabase();
        $levels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
        $language = $app->getLanguage()->getTag();
        $now = $db->quote(Factory::getDate()->toSql());

        $query = $db->getQuery(true)
            ->select(['e.*', 'c.title AS category_title', 'c.alias AS category_alias'])
            ->from($db->quoteName('#__canvasfolio_entries', 'e'))
            ->join('INNER', $db->quoteName('#__categories', 'c') . ' ON c.id = e.catid AND c.extension = ' . $db->quote('com_canvasfolio'))
            ->where('e.id = ' . $id)
            ->where('e.state = 1')
            ->where('e.access IN (' . implode(',', $levels ?: [1]) . ')')
            ->where('e.language IN (' . $db->quote($language) . ', ' . $db->quote('*') . ')')
            ->where('c.published = 1')
            ->where('c.access IN (' . implode(',', $levels ?: [1]) . ')')
            ->where('c.language IN (' . $db->quote($language) . ', ' . $db->quote('*') . ')')
            ->where('(e.publish_up IS NULL OR e.publish_up <= ' . $now . ')')
            ->where('(e.publish_down IS NULL OR e.publish_down >= ' . $now . ')');

        $db->setQuery($query);
        $item = $db->loadObject();
        if (!$item) {
            return null;
        }

        $imagesQuery = $db->getQuery(true)
            ->select(['id', 'image', 'alt', 'title', 'caption', 'ordering'])
            ->from($db->quoteName('#__canvasfolio_images'))
            ->where('entry_id = ' . $id)
            ->where('state = 1')
            ->where('(language = ' . $db->quote($item->language) . ' OR language = ' . $db->quote('*') . ')')
            ->order('(language = ' . $db->quote($item->language) . ') DESC, ordering ASC, id ASC');

        $db->setQuery($imagesQuery);
        $item->images = $db->loadObjectList();

        return $item;
    }
}
