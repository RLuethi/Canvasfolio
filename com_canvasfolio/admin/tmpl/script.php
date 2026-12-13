<?php
/**
 * @package     Joomla.Site
 * @subpackage  com_canvasfolio
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\File;
use Joomla\Database\DatabaseInterface;

/**
 * Canvasfolio installer script.
 *
 * The image relation migration is performed here instead of in SQL with
 * PREPARE/EXECUTE, because Joomla's SQL installer uses prepared statements.
 */
class com_canvasfolioInstallerScript
{
    public function postflight($type, $parent): void
    {
        if (!in_array($type, ['install', 'update'], true)) {
            return;
        }

        // Remove the obsolete prefixed manifest left by earlier packages.
        // The canonical component manifest is canvasfolio.xml and must remain
        // in administrator/components/com_canvasfolio/.
        $legacyManifest = JPATH_ADMINISTRATOR . '/components/com_canvasfolio/com_canvasfolio.xml';
        if (is_file($legacyManifest)) {
            File::delete($legacyManifest);
        }

        // Remove the legacy Projects menu-item definition left by versions
        // that exposed the project detail view as a selectable menu item.
        // Keep default.php: the Projects view remains available internally.
        $legacyMenuDefinition = JPATH_ROOT . '/components/com_canvasfolio/tmpl/projects/default.xml';
        if (is_file($legacyMenuDefinition)) {
            File::delete($legacyMenuDefinition);
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = $db->replacePrefix('#__canvasfolio_images');
        $columns = $db->getTableColumns($table, false);

        if (!$columns) {
            return;
        }

        if (isset($columns['project_id']) && !isset($columns['entry_id'])) {
            $query = 'ALTER TABLE ' . $db->quoteName($table)
                . ' CHANGE COLUMN ' . $db->quoteName('project_id')
                . ' ' . $db->quoteName('entry_id') . ' int unsigned NOT NULL';
            $db->setQuery($query)->execute();
        }

        // Refresh the column metadata after a possible rename.
        $columns = $db->getTableColumns($table, false);
        if (!isset($columns['entry_id'])) {
            throw new RuntimeException('Canvasfolio: The image relation column entry_id is missing.');
        }

        $db->setQuery('SHOW INDEX FROM ' . $db->quoteName($table));
        $indexRows = $db->loadAssocList();
        $indexes = [];

        foreach ($indexRows as $row) {
            $indexes[$row['Key_name']] = true;
        }

        foreach ([
            'idx_canvasfolio_images_project_id',
            'idx_canvasfolio_images_project_ordering',
        ] as $oldIndex) {
            if (isset($indexes[$oldIndex])) {
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName($table)
                    . ' DROP INDEX ' . $db->quoteName($oldIndex)
                )->execute();
                unset($indexes[$oldIndex]);
            }
        }

        if (!isset($indexes['idx_canvasfolio_images_entry_id'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD INDEX ' . $db->quoteName('idx_canvasfolio_images_entry_id')
                . ' (' . $db->quoteName('entry_id') . ')'
            )->execute();
        }

        if (!isset($indexes['idx_canvasfolio_images_ordering'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD INDEX ' . $db->quoteName('idx_canvasfolio_images_ordering')
                . ' (' . $db->quoteName('entry_id') . ', ' . $db->quoteName('ordering') . ')'
            )->execute();
        }
    }
}
