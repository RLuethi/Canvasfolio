<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Table;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

class ImageTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__canvasfolio_images', 'id', $db);
    }

    public function check()
    {
        $this->entry_id = (int) $this->entry_id;
        $this->image = trim((string) $this->image);
        $this->alt = trim((string) $this->alt);
        $this->title = trim((string) $this->title);

        if ($this->entry_id < 1) {
            $this->setError('A project must be selected.');
            return false;
        }

        if ($this->image === '') {
            $this->setError('An image must be selected.');
            return false;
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
