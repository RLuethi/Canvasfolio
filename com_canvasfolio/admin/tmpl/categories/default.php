<?php
\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$listOrder = $this->state->get('list.ordering', 'a.lft');
$listDirn  = $this->state->get('list.direction', 'ASC');
?>
<form action="<?php echo Route::_('index.php?option=com_canvasfolio&view=categories'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="input-group">
                <input type="text" name="filter_search" id="filter_search" value="<?php echo htmlspecialchars((string) $this->state->get('filter.search', ''), ENT_QUOTES, 'UTF-8'); ?>" class="form-control" placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>">
                <button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
                <a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_canvasfolio&view=categories'); ?>"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></a>
            </div>
        </div>
        <div class="col-md-3">
            <select name="filter_published" class="form-select" onchange="this.form.submit()">
                <option value=""><?php echo Text::_('JOPTION_SELECT_PUBLISHED'); ?></option>
                <option value="1" <?php echo (string) $this->state->get('filter.published') === '1' ? 'selected' : ''; ?>><?php echo Text::_('JPUBLISHED'); ?></option>
                <option value="0" <?php echo (string) $this->state->get('filter.published') === '0' ? 'selected' : ''; ?>><?php echo Text::_('JUNPUBLISHED'); ?></option>
                <option value="-2" <?php echo (string) $this->state->get('filter.published') === '-2' ? 'selected' : ''; ?>><?php echo Text::_('JTRASHED'); ?></option>
            </select>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th style="width:1%"><input type="checkbox" name="checkall-toggle" value="" title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)"></th>
                    <th><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                    <th><?php echo Text::_('JSTATUS'); ?></th>
                    <th><?php echo Text::_('JGRID_HEADING_ACCESS'); ?></th>
                    <th><?php echo Text::_('JGRID_HEADING_LANGUAGE'); ?></th>
                    <th class="text-end"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$this->items) : ?>
                <tr><td colspan="6" class="text-center"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></td></tr>
            <?php else : ?>
                <?php foreach ($this->items as $i => $item) :
                    $editUrl = Route::_('index.php?option=com_canvasfolio&task=category.edit&id=' . (int) $item->id);
                    $level = max(0, (int) $item->level - 1);
                    $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $level);
                ?>
                    <tr>
                        <td><input type="checkbox" id="cb<?php echo $i; ?>" name="cid[]" value="<?php echo (int) $item->id; ?>" onclick="Joomla.isChecked(this.checked)"></td>
                        <td><?php echo $indent; ?><a href="<?php echo $editUrl; ?>"><strong><?php echo htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8'); ?></strong></a><div class="small text-muted"><?php echo htmlspecialchars($item->path, ENT_QUOTES, 'UTF-8'); ?></div></td>
                        <td><?php echo (int) $item->published === 1 ? Text::_('JPUBLISHED') : ((int) $item->published === -2 ? Text::_('JTRASHED') : Text::_('JUNPUBLISHED')); ?></td>
                        <td><?php echo (int) $item->access; ?></td>
                        <td><?php echo htmlspecialchars($item->language, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-end"><?php echo (int) $item->id; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?php echo $this->pagination->getListFooter(); ?></div>
    <input type="hidden" name="option" value="com_canvasfolio">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
