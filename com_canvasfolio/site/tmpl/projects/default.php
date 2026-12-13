<?php
\defined('_JEXEC') or die;

$mode = (string) $this->componentParams->get('project_display_mode', 'slider');
if (!in_array($mode, ['slider', 'lightbox'], true)) {
    $mode = 'slider';
}
require __DIR__ . '/' . $mode . '.php';
