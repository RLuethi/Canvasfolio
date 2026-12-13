<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

class ProjectsModel extends ListModel
{
    protected function populateState($ordering = 'a.title', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);

        $app = Factory::getApplication();

        $this->setState(
            'filter.search',
            $app->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string')
        );
        $this->setState(
            'filter.catid',
            $app->getUserStateFromRequest($this->context . '.filter.catid', 'filter_catid', 0, 'int')
        );
        $this->setState(
            'filter.state',
            $app->getUserStateFromRequest($this->context . '.filter.state', 'filter_state', '', 'cmd')
        );
        $this->setState(
            'filter.language',
            $app->getUserStateFromRequest($this->context . '.filter.language', 'filter_language', '', 'cmd')
        );

        $order = $app->getUserStateFromRequest($this->context . '.list.ordering', 'list_fullordering', $ordering, 'cmd');
        $dir = $app->getUserStateFromRequest($this->context . '.list.direction', 'list_direction', $direction, 'cmd');

        $this->setState('list.ordering', $order);
        $this->setState('list.direction', strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC');
    }


    public function getFilterForm($data = [], $loadData = true)
    {
        FormHelper::addFormPath(JPATH_ADMINISTRATOR . '/components/com_canvasfolio/forms');

        return Form::getInstance(
            'com_canvasfolio.filter_projects',
            'filter_projects',
            ['control' => '', 'load_data' => false]
        );
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([
                'a.id', 'a.catid', 'a.title', 'a.alias', 'a.state', 'a.access',
                'a.language', 'a.created', 'a.created_by', 'a.modified',
                'a.publish_up', 'a.publish_down', 'c.title AS category_title'
            ])
            ->from($db->quoteName('#__canvasfolio_entries', 'a'))
            ->join(
                'LEFT',
                $db->quoteName('#__categories', 'c')
                . ' ON ' . $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid')
                . ' AND ' . $db->quoteName('c.extension') . ' = ' . $db->quote('com_canvasfolio')
            );

        $search = trim((string) $this->getState('filter.search'));
        if ($search !== '') {
            $search = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(
                '(' . $db->quoteName('a.title') . ' LIKE :search'
                . ' OR ' . $db->quoteName('a.alias') . ' LIKE :search)'
            )->bind(':search', $search);
        }

        $catid = (int) $this->getState('filter.catid');
        if ($catid > 0) {
            $query->where($db->quoteName('a.catid') . ' = :catid')
                ->bind(':catid', $catid, ParameterType::INTEGER);
        }

        $state = $this->getState('filter.state');
        if ($state !== '' && is_numeric($state)) {
            $query->where($db->quoteName('a.state') . ' = :state')
                ->bind(':state', (int) $state, ParameterType::INTEGER);
        }

        $language = (string) $this->getState('filter.language');
        if ($language !== '') {
            $query->where($db->quoteName('a.language') . ' = :language')
                ->bind(':language', $language);
        }

        $ordering = (string) $this->getState('list.ordering', 'a.title');
        $allowed = ['a.title', 'a.id', 'a.state', 'a.created', 'c.title', 'a.ordering'];
        if (!in_array($ordering, $allowed, true)) {
            $ordering = 'a.title';
        }

        $direction = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $query->order($db->quoteName($ordering) . ' ' . $direction);

        return $query;
    }

    public function getCategoryOptions()
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('id', 'value'),
                $db->quoteName('title', 'text')
            ])
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = ' . $db->quote('com_canvasfolio'))
            ->where($db->quoteName('published') . ' >= 0')
            ->order($db->quoteName('lft') . ' ASC');

        $db->setQuery($query);

        return $db->loadObjectList();
    }
}
