<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

class ImagesModel extends ListModel
{
    protected function populateState($ordering = 'a.entry_id', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
        $app = Factory::getApplication();

        foreach (['search' => 'string', 'state' => 'cmd', 'language' => 'cmd', 'entry_id' => 'int', 'created_by' => 'int'] as $name => $filter) {
            $this->setState(
                'filter.' . $name,
                $app->getUserStateFromRequest($this->context . '.filter.' . $name, 'filter_' . $name, $name === 'entry_id' || $name === 'created_by' ? 0 : '', $filter)
            );
        }

        $order = $app->getUserStateFromRequest($this->context . '.list.ordering', 'list_fullordering', $ordering, 'cmd');
        $dir = $app->getUserStateFromRequest($this->context . '.list.direction', 'list_direction', $direction, 'cmd');
        $this->setState('list.ordering', $order);
        $this->setState('list.direction', strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC');
    }

    public function getFilterForm($data = [], $loadData = true)
    {
        FormHelper::addFormPath(JPATH_ADMINISTRATOR . '/components/com_canvasfolio/forms');

        return Form::getInstance(
            'com_canvasfolio.filter_images',
            'filter_images',
            ['control' => '', 'load_data' => false]
        );
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([
                'a.id', 'a.entry_id', 'a.image', 'a.alt', 'a.title', 'a.caption',
                'a.ordering', 'a.state', 'a.language', 'a.created', 'a.created_by',
                'e.title AS entry_title'
            ])
            ->from($db->quoteName('#__canvasfolio_images', 'a'))
            ->join('LEFT', $db->quoteName('#__canvasfolio_entries', 'e')
                . ' ON ' . $db->quoteName('e.id') . ' = ' . $db->quoteName('a.entry_id'));

        $search = trim((string) $this->getState('filter.search'));
        if ($search !== '') {
            $search = '%' . str_replace(' ', '%', $search) . '%';
            $query->where(
                '(' . $db->quoteName('a.title') . ' LIKE :search'
                . ' OR ' . $db->quoteName('a.alt') . ' LIKE :search'
                . ' OR ' . $db->quoteName('a.caption') . ' LIKE :search'
                . ' OR ' . $db->quoteName('a.id') . ' LIKE :search)'
            )->bind(':search', $search);
        }

        $entryId = (int) $this->getState('filter.entry_id');
        if ($entryId > 0) {
            $query->where($db->quoteName('a.entry_id') . ' = :entry_id')
                ->bind(':entry_id', $entryId, ParameterType::INTEGER);
        }

        $state = $this->getState('filter.state');
        if ($state !== '' && is_numeric($state)) {
            $query->where($db->quoteName('a.state') . ' = :state')
                ->bind(':state', (int) $state, ParameterType::INTEGER);
        }

        $language = (string) $this->getState('filter.language');
        if ($language !== '') {
            $query->where($db->quoteName('a.language') . ' = :language')->bind(':language', $language);
        }

        $createdBy = (int) $this->getState('filter.created_by');
        if ($createdBy > 0) {
            $query->where($db->quoteName('a.created_by') . ' = :created_by')
                ->bind(':created_by', $createdBy, ParameterType::INTEGER);
        }

        $ordering = (string) $this->getState('list.ordering', 'a.entry_id');
        $allowed = ['a.ordering', 'a.state', 'a.title', 'e.title', 'a.entry_id', 'a.language', 'a.created', 'a.id'];
        if (!in_array($ordering, $allowed, true)) {
            $ordering = 'a.entry_id';
        }

        $direction = strtoupper((string) $this->getState('list.direction', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $query->order($db->quoteName($ordering) . ' ' . $direction)
            ->order($db->quoteName('a.ordering') . ' ASC')
            ->order($db->quoteName('a.id') . ' ASC');

        return $query;
    }
}
