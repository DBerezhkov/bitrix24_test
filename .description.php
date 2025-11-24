<?php

$arModuleVersion = [];
include(__DIR__ . '/install/version.php');

$module_id = 'smartprocess.automail';

$arModuleDescription = [
    'MODULE_ID' => $module_id,
    'MODULE_VERSION' => $arModuleVersion['VERSION'],
    'MODULE_VERSION_DATE' => $arModuleVersion['VERSION_DATE'],
    'MODULE_NAME' => 'Смарт-процесс с автоотправкой почты',
    'MODULE_DESCRIPTION' => 'Модуль автоматически создает смарт-процесс с полями и настраивает отправку email-уведомлений при добавлении новых элементов',
    'PARTNER_NAME' => 'Developer',
    'PARTNER_URI' => '',
];

