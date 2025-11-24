<?php
if (!check_bitrix_sessid()) return;
?>
<form action="<?= $APPLICATION->GetCurPage() ?>">
    <?= bitrix_sessid_post() ?>
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
    <input type="hidden" name="id" value="smartprocess.automail">
    <input type="hidden" name="install" value="Y">
    <input type="hidden" name="step" value="2">
    <p><?= GetMessage('MOD_INST_OK') ?></p>
    <p>Смарт-процесс "Автоматические задачи" успешно создан.</p>
    <p>При добавлении новых элементов пользователю с ID=1 будет отправляться уведомление на email.</p>
    <input type="submit" name="inst" value="<?= GetMessage('MOD_BACK') ?>">
</form>

