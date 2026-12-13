<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class ProjectTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__canvasfolio_entries', 'id', $db);
    }

    public function check()
    {
        $this->title = trim((string) $this->title);

        if ($this->title === '') {
            $this->setError('A project title is required.');
            return false;
        }

        $this->alias = trim((string) $this->alias);

        if ($this->alias === '') {
            $this->alias = ApplicationHelper::stringURLSafe($this->title);
        } else {
            $this->alias = ApplicationHelper::stringURLSafe($this->alias);
        }

        if ($this->alias === '') {
            $this->alias = (string) time();
        }

        return parent::check();
    }

    public function store($updateNulls = false)
    {
        $date = Factory::getDate()->toSql();
        $user = Factory::getApplication()->getIdentity();

        if (!(int) $this->id) {
            if (empty($this->created)) {
                $this->created = $date;
            }

            if (!(int) $this->created_by) {
                $this->created_by = (int) $user->id;
            }
        } else {
            $this->modified = $date;
            $this->modified_by = (int) $user->id;
        }

        return parent::store($updateNulls);
    }
}
