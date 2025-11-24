<?php
if (!check_bitrix_sessid()) return;
?>
<form action="<?= $APPLICATION->GetCurPage() ?>">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
    <input type="hidden" name="id" value="smartprocess.automail">
    <input type="hidden" name="uninstall" value="Y">
    <input type="hidden" name="step" value="2">
    <p><?= GetMessage('MOD_UNINST_OK') ?></p>
    <p>Модуль успешно удален. Смарт-процесс сохранен.</p>
    <input type="submit" name="inst" value="<?= GetMessage('MOD_BACK') ?>">
</form>

