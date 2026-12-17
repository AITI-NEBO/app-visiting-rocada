<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var \Bitrix\Bizproc\Activity\PropertiesDialog $dialog */
foreach ($dialog->getMap() as $field): ?>
<tr>
    <td align="right" width="40%"><?= !empty($field['Required']) ? '<span class="adm-required-field">' : '' ?><?= htmlspecialcharsbx($field['Name']) ?>:<?= !empty($field['Required']) ? '</span>' : '' ?></td>
    <td width="60%"><?= $dialog->renderFieldControl($field, null, true, \Bitrix\Bizproc\FieldType::RENDER_MODE_DESIGNER) ?></td>
</tr>
<?php endforeach; ?>
