<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 *
 * @copyright   (C) 2026 Roland Lüthi
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \RolandLuthi\Component\Canvasfolio\Administrator\View\Category\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')
   ->useScript('form.validate');

$app   = Factory::getApplication();
$input = $app->getInput();

$assoc         = Associations::isEnabled();
$assocFieldset = $this->form->getFieldset('item_associations');
$assocGroup    = $this->form->getGroup('associations');
$hasAssocData  = \array_key_exists('item_associations', $this->form->getFieldsets())
    || !empty($assocFieldset)
    || !empty($assocGroup);

// 'basic' bleibt absichtlich draußen, damit der Tab "Optionen" aus joomla.edit.params gerendert wird.
$this->ignore_fieldsets = [
    'jmetadata',
    'item_associations',
    'details',
    'publishing',
    'rules',
    'category',
    'general',
];
$this->useCoreUI        = true;

$isModal = $input->get('layout') === 'modal';
$layout  = $isModal ? 'modal' : 'edit';
$tmpl    = $isModal || $input->get('tmpl', '', 'cmd') === 'component' ? '&tmpl=component' : '';

$assocGroupMap       = [];
$associationsContext = 'com_categories.item';

if ($assoc) {
    if (!empty($this->item->associations) && \is_array($this->item->associations)) {
        foreach ($this->item->associations as $langTag => $assocId) {
            if ((int) $assocId > 0) {
                $this->form->setValue((string) $langTag, 'associations', (int) $assocId);
            }
        }
    }

    $db = Factory::getContainer()->get('DatabaseDriver');

    $idField      = $this->form->getField('id');
    $candidateIds = [];

    if (!empty($this->item->id) && (int) $this->item->id > 0) {
        $candidateIds[] = (int) $this->item->id;
    }

    if ($idField && (int) $idField->value > 0) {
        $candidateIds[] = (int) $idField->value;
    }

    foreach ((array) $assocFieldset as $field) {
        $val = (int) $field->value;

        if ($val > 0) {
            $candidateIds[] = $val;
        }
    }

    if (!empty($this->item->associations) && \is_array($this->item->associations)) {
        foreach ($this->item->associations as $assocId) {
            if ((int) $assocId > 0) {
                $candidateIds[] = (int) $assocId;
            }
        }
    }

    $candidateIds = array_values(array_unique($candidateIds));

    if (!empty($candidateIds)) {
        $query = $db->getQuery(true)
            ->select($db->quoteName('key'))
            ->from($db->quoteName('#__associations'))
            ->where($db->quoteName('context') . ' = ' . $db->quote($associationsContext))
            ->whereIn($db->quoteName('id'), $candidateIds);
        $db->setQuery($query);
        $keys = array_values(array_filter(array_unique((array) $db->loadColumn())));

        if (!empty($keys)) {
            $groupQuery = $db->getQuery(true)
                ->select([
                    $db->quoteName('a.id'),
                    $db->quoteName('a.key'),
                    $db->quoteName('c.language'),
                    $db->quoteName('c.title'),
                ])
                ->from($db->quoteName('#__associations', 'a'))
                ->innerJoin(
                    $db->quoteName('#__categories', 'c'),
                    $db->quoteName('c.id') . ' = ' . $db->quoteName('a.id')
                )
                ->where($db->quoteName('a.context') . ' = ' . $db->quote($associationsContext))
                ->whereIn($db->quoteName('a.key'), $keys)
                ->where($db->quoteName('c.extension') . ' = ' . $db->quote('com_canvasfolio'));
            $db->setQuery($groupQuery);
            $rows = $db->loadObjectList();

            $byKey = [];

            foreach ($rows as $row) {
                $lang = (string) ($row->language ?? '');

                if ($lang === '' || $lang === '*') {
                    continue;
                }

                $byKey[(string) $row->key][$lang] = [
                    'id'    => (int) $row->id,
                    'title' => (string) $row->title,
                ];
            }

            foreach ($byKey as $keyGroup) {
                foreach ($keyGroup as $entry) {
                    $assocGroupMap[(int) $entry['id']] = $keyGroup;
                }
            }
        }
    }
}

$encodedAssocMap = json_encode($assocGroupMap, JSON_UNESCAPED_UNICODE);
if ($encodedAssocMap === false) {
    $encodedAssocMap = '{}';
}
?>

<form action="<?php echo Route::_('index.php?option=com_canvasfolio&view=category&layout=' . $layout . $tmpl . '&id=' . (int) $this->item->id); ?>"
      method="post"
      name="adminForm"
      id="item-form"
      aria-label="<?php echo Text::_('COM_CANVASFOLIO_CATEGORY_EDIT', true); ?>"
      class="form-validate"
      data-canvasfolio-assoc-map="<?php echo htmlspecialchars($encodedAssocMap, ENT_QUOTES, 'UTF-8'); ?>">

    <?php echo LayoutHelper::render('joomla.edit.title_alias', $this); ?>

    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', ['active' => 'general', 'recall' => true, 'breakpoint' => 768]); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'general', Text::_('JCATEGORY')); ?>
        <div class="row">
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-body">
                        <?php echo $this->form->getLabel('description'); ?>
                        <?php echo $this->form->getInput('description'); ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="card">
                    <div class="card-body">
                        <?php echo LayoutHelper::render('joomla.edit.global', $this); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'publishing', Text::_('JGLOBAL_FIELDSET_PUBLISHING')); ?>
        <div class="row">
            <div class="col-12 col-lg-6">
                <fieldset id="fieldset-publishingdata" class="options-form">
                    <legend><?php echo Text::_('JGLOBAL_FIELDSET_PUBLISHING'); ?></legend>
                    <div>
                        <?php echo LayoutHelper::render('joomla.edit.publishingdata', $this); ?>
                    </div>
                </fieldset>
            </div>
            <div class="col-12 col-lg-6">
                <fieldset id="fieldset-metadata" class="options-form">
                    <legend><?php echo Text::_('JGLOBAL_FIELDSET_METADATA_OPTIONS'); ?></legend>
                    <div>
                        <?php echo LayoutHelper::render('joomla.edit.metadata', $this); ?>
                    </div>
                </fieldset>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo LayoutHelper::render('joomla.edit.params', $this); ?>

        <?php if (!$isModal && $assoc && $hasAssocData) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'associations', Text::_('JGLOBAL_FIELDSET_ASSOCIATIONS')); ?>
            <fieldset id="fieldset-associations" class="options-form">
                <legend><?php echo Text::_('JGLOBAL_FIELDSET_ASSOCIATIONS'); ?></legend>
                <div>
                    <?php echo LayoutHelper::render('joomla.edit.associations', $this); ?>
                </div>
            </fieldset>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php elseif ($isModal && $assoc && $hasAssocData) : ?>
            <div class="hidden"><?php echo LayoutHelper::render('joomla.edit.associations', $this); ?></div>
        <?php endif; ?>

        <?php if ($this->canDo->get('core.admin')) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'rules', Text::_('JGLOBAL_ACTION_PERMISSIONS_LABEL')); ?>
            <fieldset id="fieldset-rules" class="options-form">
                <legend><?php echo Text::_('JGLOBAL_ACTION_PERMISSIONS_LABEL'); ?></legend>
                <div>
                    <?php echo $this->form->getInput('rules'); ?>
                </div>
            </fieldset>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endif; ?>

        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <?php echo $this->form->getInput('extension'); ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="return" value="<?php echo $input->getBase64('return'); ?>">
    <input type="hidden" name="forcedLanguage" value="<?php echo $input->get('forcedLanguage', '', 'cmd'); ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('item-form');
    if (!form) {
        return;
    }

    let assocMap = {};
    try {
        assocMap = JSON.parse(form.getAttribute('data-canvasfolio-assoc-map') || '{}');
    } catch (e) {
        assocMap = {};
    }

    const currentLangSelect = document.getElementById('jform_language');
    const currentLang = currentLangSelect ? currentLangSelect.value : '';

    const applyGroupForSelectedId = (selectedId, sourceLang) => {
        const id = parseInt(selectedId, 10);
        if (!id || !assocMap[id]) {
            return;
        }

        const group = assocMap[id];
        Object.keys(group).forEach((langTag) => {
            if (langTag === sourceLang || langTag === currentLang) {
                return;
            }

            const entry = group[langTag];
            if (!entry || !entry.id) {
                return;
            }

            const idInput = document.getElementById('jform_associations_' + langTag.replace('-', '_'))
                || form.querySelector('[name="jform[associations][' + langTag + ']"]');
            const nameInput = document.getElementById('jform_associations_' + langTag.replace('-', '_') + '_name');

            if (idInput && !idInput.value) {
                idInput.value = String(entry.id);
                idInput.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (nameInput && !nameInput.value && entry.title) {
                nameInput.value = entry.title;
            }
        });
    };

    const assocContainer = document.getElementById('fieldset-associations');
    if (!assocContainer) {
        return;
    }

    const watchedInputs = assocContainer.querySelectorAll('input[name^="jform[associations]["]');
    watchedInputs.forEach((inputEl) => {
        const match = inputEl.name.match(/^jform\[associations\]\[([^\]]+)\]$/);
        const langTag = match ? match[1] : '';

        const handler = () => applyGroupForSelectedId(inputEl.value, langTag);
        inputEl.addEventListener('change', handler);

        const observer = new MutationObserver(handler);
        observer.observe(inputEl, { attributes: true, attributeFilter: ['value'] });
    });
});
</script>