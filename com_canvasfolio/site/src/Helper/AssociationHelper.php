<?php
namespace RolandLuthi\Component\Canvasfolio\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Router\Route;

/**
 * Frontend language-switcher links for Canvasfolio categories and projects.
 */
abstract class AssociationHelper
{
    public static function getAssociations($id = 0, $view = null)
    {
        $app = Factory::getApplication();
        $view = $view ?: $app->input->getCmd('view');
        $id = (int) ($id ?: $app->input->getInt('id'));

        if ($id < 1) {
            return [];
        }

        if ($view === 'category' || $view === 'categories') {
            $items = Associations::getAssociations(
                'com_canvasfolio',
                '#__categories',
                'com_categories.item',
                $id,
                'id',
                'alias',
                ''
            );

            $result = [];
            foreach ($items as $tag => $item) {
                $result[$tag] = Route::_(
                    'index.php?option=com_canvasfolio&view=category&id=' . (int) $item->id
                );
            }

            return $result;
        }

        if ($view === 'projects' || $view === 'project') {
            $items = Associations::getAssociations(
                'com_canvasfolio',
                '#__canvasfolio_entries',
                'com_canvasfolio.project',
                $id,
                'id',
                'alias',
                'catid'
            );

            $result = [];
            foreach ($items as $tag => $item) {
                $result[$tag] = Route::_(
                    'index.php?option=com_canvasfolio&view=projects&id=' . (int) $item->id
                );
            }

            return $result;
        }

        // Image associations are administered independently and do not have
        // a public-facing route of their own.
        return [];
    }
}
