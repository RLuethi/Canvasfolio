<?php
\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$root = Uri::root();
?>
<form action="<?php echo Route::_('index.php?option=com_canvasfolio&view=images'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row g-2 mb-3 align-items-end">
        <div class="col-md-3"><?php echo $this->filterForm->renderField('filter_search'); ?></div>
        <div class="col-md-2"><?php echo $this->filterForm->renderField('filter_entry_id'); ?></div>
        <div class="col-md-2"><?php echo $this->filterForm->renderField('filter_state'); ?></div>
        <div class="col-md-2"><?php echo $this->filterForm->renderField('filter_language'); ?></div>
        <div class="col-md-2"><?php echo $this->filterForm->renderField('filter_created_by'); ?></div>
        <div class="col-md-1">
            <a class="btn btn-secondary w-100" href="<?php echo Route::_('index.php?option=com_canvasfolio&view=images'); ?>">
                <?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?>
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th style="width:1%">
                        <input type="checkbox" name="checkall-toggle" value="" title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)">
                    </th>
                    <th style="width:90px"><?php echo Text::_('COM_CANVASFOLIO_HEADING_IMAGE'); ?></th>
                    <th><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                    <th><?php echo Text::_('COM_CANVASFOLIO_HEADING_ENTRY_ID'); ?></th>
                    <th><?php echo Text::_('JSTATUS'); ?></th>
                    <th><?php echo Text::_('JFIELD_LANGUAGE_LABEL'); ?></th>
                    <th class="text-end"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$this->items) : ?>
                <tr><td colspan="7" class="text-center"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></td></tr>
            <?php else : ?>
                <?php foreach ($this->items as $i => $item) :
                    $editUrl = Route::_('index.php?option=com_canvasfolio&task=image.edit&id=' . (int) $item->id);
                    $statusLabel = [1 => 'JPUBLISHED', 0 => 'JUNPUBLISHED', 2 => 'JARCHIVED', -2 => 'JTRASHED'][(int) $item->state] ?? 'JUNPUBLISHED';
                    $imageUrl = $root . ltrim((string) $item->image, '/');
                ?>
                    <tr>
                        <td>
                            <input type="checkbox" id="cb<?php echo $i; ?>" name="cid[]" value="<?php echo (int) $item->id; ?>" onclick="Joomla.isChecked(this.checked)">
                        </td>
                        <td>
                            <?php if ($item->image !== '') : ?>
                                <img src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?php echo htmlspecialchars((string) $item->alt, ENT_QUOTES, 'UTF-8'); ?>"
                                     loading="lazy" style="width:72px;height:54px;object-fit:cover;">
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo $editUrl; ?>"><strong><?php echo htmlspecialchars((string) ($item->title ?: basename($item->image)), ENT_QUOTES, 'UTF-8'); ?></strong></a>
                            <?php if ($item->alt !== '') : ?>
                                <div class="small text-muted"><?php echo htmlspecialchars((string) $item->alt, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($item->entry_title ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo Text::_($statusLabel); ?></td>
                        <td><?php echo htmlspecialchars((string) $item->language, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-end"><?php echo (int) $item->id; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-3"><?php echo $this->pagination->getListFooter(); ?></div>
    <input type="hidden" name="option" value="com_canvasfolio">
    <input type="hidden" name="view" value="images">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
