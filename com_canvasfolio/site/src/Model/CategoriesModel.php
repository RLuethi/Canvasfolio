<?php
namespace RolandLuthi\Component\Canvasfolio\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;

class CategoriesModel extends ListModel
{
    public function getItems()
    {
        $db = $this->getDatabase();
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        $levels = array_map('intval', $user->getAuthorisedViewLevels());
        $language = $app->getLanguage()->getTag();

        $query = $db->getQuery(true)
            ->select(['c.id', 'c.title', 'c.alias', 'c.description', 'c.params', 'c.language', 'c.access'])
            ->from($db->quoteName('#__categories', 'c'))
            ->where('c.extension = ' . $db->quote('com_canvasfolio'))
            ->where('c.published = 1')
            ->where('c.access IN (' . implode(',', $levels ?: [1]) . ')')
            ->where('c.language IN (' . $db->quote($language) . ', ' . $db->quote('*') . ')')
            ->order('c.lft ASC');

        $db->setQuery($query);
        return $db->loadObjectList();
    }
}
