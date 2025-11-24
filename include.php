<?php

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses(
    'smartprocess.automail',
    [
        'SmartProcessAutoMail\EventHandlers' => 'lib/eventhandlers.php',
    ]
);

