<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');

$tmpl      = Factory::getApplication()->getInput()->getCmd('tmpl');
$actionUrl = 'index.php?option=com_canvasfolio&view=project&layout=edit&id=' . (int) ($this->item->id ?? 0)
    . ($tmpl === 'component' ? '&tmpl=component' : '');

$assocFields = $this->form->getFieldset('item_associations');

if (empty($assocFields)) {
    $assocGroup = $this->form->getGroup('associations');
    if (is_array($assocGroup)) {
        $assocFields = $assocGroup;
    }
}
?>
<form action="<?php echo Route::_($actionUrl); ?>"
      method="post" name="adminForm" id="project-form" class="form-validate">
    <div class="main-card">
        <div class="row">
            <div class="col-lg-8">
                <?php echo $this->form->renderField('title'); ?>
                <?php echo $this->form->renderField('alias'); ?>
                <?php echo $this->form->renderField('catid'); ?>
                <?php echo $this->form->renderField('description'); ?>
            </div>
            <div class="col-lg-4">
                <?php echo $this->form->renderField('state'); ?>
                <?php echo $this->form->renderField('access'); ?>
                <?php echo $this->form->renderField('language'); ?>
                <?php echo $this->form->renderField('publish_up'); ?>
                <?php echo $this->form->renderField('publish_down'); ?>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <h2 class="h4"><?php echo Text::_('JGLOBAL_FIELDSET_METADATA_OPTIONS'); ?></h2>
        <?php echo $this->form->renderField('metadesc'); ?>
        <?php echo $this->form->renderField('metakey'); ?>
    </div>

    <?php if (!empty($assocFields)) : ?>
        <div class="mt-4">
            <h2 class="h4"><?php echo Text::_('COM_CANVASFOLIO_FIELDSET_ASSOCIATIONS'); ?></h2>
            <?php foreach ($assocFields as $field) : ?>
                <?php echo $field->renderField(); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php echo $this->form->renderField('id'); ?>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>