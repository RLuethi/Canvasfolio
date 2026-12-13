<?php
\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
?>
<form action="<?php echo Route::_('index.php?option=com_canvasfolio&view=image&layout=edit&id=' . (int) ($this->item->id ?? 0)); ?>"
      method="post" name="adminForm" id="image-form" class="form-validate">
    <div class="main-card">
        <div class="row">
            <div class="col-lg-8">
                <?php echo $this->form->renderField('entry_id'); ?>
                <?php echo $this->form->renderField('image'); ?>
                <?php echo $this->form->renderField('alt'); ?>
                <?php echo $this->form->renderField('title'); ?>
                <?php echo $this->form->renderField('caption'); ?>
            </div>
            <div class="col-lg-4">
                <?php echo $this->form->renderField('state'); ?>
                <?php echo $this->form->renderField('language'); ?>
                <?php echo $this->form->renderField('ordering'); ?>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <h2 class="h4"><?php echo Text::_('JGLOBAL_FIELDSET_PUBLISHING'); ?></h2>
        <?php echo $this->form->renderField('created'); ?>
        <?php echo $this->form->renderField('created_by'); ?>
        <?php echo $this->form->renderField('modified'); ?>
        <?php echo $this->form->renderField('modified_by'); ?>
    </div>

    <?php echo $this->form->renderField('id'); ?>
    <?php echo $this->form->renderField('checked_out'); ?>
    <?php echo $this->form->renderField('checked_out_time'); ?>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
