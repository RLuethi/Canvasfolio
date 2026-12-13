<?php
namespace RolandLuthi\Component\Canvasfolio\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;

class CategoryModel extends ListModel
{
    protected $category;

    public function getCategory()
    {
        if ($this->category !== null) {
            return $this->category;
        }

        $app = Factory::getApplication();
        $id = $app->input->getInt('id');
        if (!$id) {
            return null;
        }

        $db = $this->getDatabase();
        $levels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
        $language = $app->getLanguage()->getTag();
        $query = $db->getQuery(true)
            ->select(['c.id', 'c.title', 'c.alias', 'c.description', 'c.params', 'c.language', 'c.access'])
            ->from($db->quoteName('#__categories', 'c'))
            ->where('c.id = ' . (int) $id)
            ->where('c.extension = ' . $db->quote('com_canvasfolio'))
            ->where('c.published = 1')
            ->where('c.access IN (' . implode(',', $levels ?: [1]) . ')')
            ->where('c.language IN (' . $db->quote($language) . ', ' . $db->quote('*') . ')');
        $db->setQuery($query);
        $this->category = $db->loadObject() ?: null;

        return $this->category;
    }

    public function getItems()
    {
        $category = $this->getCategory();
        if (!$category) {
            return [];
        }

        $db = $this->getDatabase();
        $app = Factory::getApplication();
        $levels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
        $now = $db->quote(Factory::getDate()->toSql());
        $imageBase = $db->quoteName('#__canvasfolio_images');

        $firstImage = '(SELECT im.image FROM ' . $imageBase . ' AS im'
            . ' WHERE im.entry_id = e.id AND im.state = 1'
            . ' AND (im.language = e.language OR im.language = ' . $db->quote('*') . ')'
            . ' ORDER BY (im.language = e.language) DESC, im.ordering ASC, im.id ASC LIMIT 1)';
        $firstAlt = '(SELECT im.alt FROM ' . $imageBase . ' AS im'
            . ' WHERE im.entry_id = e.id AND im.state = 1'
            . ' AND (im.language = e.language OR im.language = ' . $db->quote('*') . ')'
            . ' ORDER BY (im.language = e.language) DESC, im.ordering ASC, im.id ASC LIMIT 1)';

        $query = $db->getQuery(true)
            ->select(['e.id', 'e.catid', 'e.title', 'e.alias', 'e.description', 'e.language', 'e.access', $firstImage . ' AS image', $firstAlt . ' AS image_alt'])
            ->from($db->quoteName('#__canvasfolio_entries', 'e'))
            ->where('e.catid = ' . (int) $category->id)
            ->where('e.state = 1')
            ->where('e.access IN (' . implode(',', $levels ?: [1]) . ')')
            ->where('e.language IN (' . $db->quote($app->getLanguage()->getTag()) . ', ' . $db->quote('*') . ')')
            ->where('(e.publish_up IS NULL OR e.publish_up <= ' . $now . ')')
            ->where('(e.publish_down IS NULL OR e.publish_down >= ' . $now . ')')
            ->order('e.ordering ASC, e.title ASC');

        $db->setQuery($query);
        return $db->loadObjectList();
    }
}
