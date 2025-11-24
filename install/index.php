<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Model\Dynamic\Type;
use Bitrix\Crm\Item;

Loc::loadMessages(__FILE__);

class smartprocess_automail extends CModule
{
    public $MODULE_ID = 'smartprocess.automail';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $PARTNER_URI;

    private $smartProcessEntityTypeId = null;

    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . '/version.php');

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = 'Смарт-процесс с автоотправкой почты';
        $this->MODULE_DESCRIPTION = 'Модуль создает смарт-процесс и настраивает автоматическую отправку писем';
        $this->PARTNER_NAME = 'Developer';
        $this->PARTNER_URI = '';
    }

    public function DoInstall()
    {
        global $APPLICATION;

        if (!Loader::includeModule('crm'))
        {
            $APPLICATION->ThrowException('Модуль CRM не установлен');
            return false;
        }

        if (!Loader::includeModule('bizproc'))
        {
            $APPLICATION->ThrowException('Модуль Бизнес-процессов не установлен');
            return false;
        }

        \Bitrix\Main\ModuleManager::registerModule($this->MODULE_ID);

        try
        {
            // Создаем смарт-процесс
            $this->createSmartProcess();
            
            // Регистрируем обработчик событий для создания бизнес-процесса
            $this->registerEventHandlers();
            
            $APPLICATION->IncludeAdminFile(
                'Установка модуля ' . $this->MODULE_NAME,
                __DIR__ . '/step.php'
            );
        }
        catch (Exception $e)
        {
            $APPLICATION->ThrowException($e->getMessage());
            \Bitrix\Main\ModuleManager::unRegisterModule($this->MODULE_ID);
            return false;
        }

        return true;
    }

    public function DoUninstall()
    {
        global $APPLICATION;

        $this->unregisterEventHandlers();

        // Удаляем смарт-процесс если нужно
        // $this->deleteSmartProcess();

        \Bitrix\Main\ModuleManager::unRegisterModule($this->MODULE_ID);

        $APPLICATION->IncludeAdminFile(
            'Удаление модуля ' . $this->MODULE_NAME,
            __DIR__ . '/unstep.php'
        );

        return true;
    }

    private function createSmartProcess()
    {
        Loader::includeModule('crm');

        $factory = Container::getInstance()->getFactory(
            \Bitrix\Crm\Service\Container::getInstance()->getRouter()->getIdentifierByClassName(
                \Bitrix\Crm\Model\Dynamic\Type::class
            )
        );

        // Создаем новый тип смарт-процесса
        $type = new \Bitrix\Crm\Model\Dynamic\Type();
        $type->setTitle('Автоматические задачи')
            ->setEntityTypeId(null)
            ->setIsClientEnabled(false)
            ->setIsUseInUserfieldEnabled(true)
            ->setIsSetOpenPermissions(true)
            ->setIsAutomationEnabled(true)
            ->setIsBizProcEnabled(true)
            ->setIsStagesEnabled(true)
            ->setIsBeginCloseDatesEnabled(true);

        $addResult = $type->save();

        if (!$addResult->isSuccess())
        {
            throw new Exception('Ошибка создания смарт-процесса: ' . implode(', ', $addResult->getErrorMessages()));
        }

        $this->smartProcessEntityTypeId = $type->getEntityTypeId();

        // Сохраняем ID в настройках модуля
        \Bitrix\Main\Config\Option::set(
            $this->MODULE_ID,
            'smart_process_entity_type_id',
            $this->smartProcessEntityTypeId
        );

        // Создаем пользовательские поля
        $this->createCustomFields($this->smartProcessEntityTypeId);

        // Создаем стадии (статусы)
        $this->createStages($this->smartProcessEntityTypeId);
    }

    private function createCustomFields($entityTypeId)
    {
        $userFieldManager = \Bitrix\Main\UserField\Types\StringType::getUserTypeId();
        $entityId = 'CRM_' . $entityTypeId;

        // Поле "Название" - уже есть по умолчанию (TITLE)

        // Поле "Описание" - текстовое
        $this->addUserField([
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => 'UF_DESCRIPTION',
            'USER_TYPE_ID' => 'string',
            'EDIT_FORM_LABEL' => ['ru' => 'Описание', 'en' => 'Description'],
            'LIST_COLUMN_LABEL' => ['ru' => 'Описание', 'en' => 'Description'],
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SETTINGS' => [
                'SIZE' => 70,
                'ROWS' => 5,
            ]
        ]);

        // Произвольное поле - "Приоритет"
        $this->addUserField([
            'ENTITY_ID' => $entityId,
            'FIELD_NAME' => 'UF_PRIORITY',
            'USER_TYPE_ID' => 'enumeration',
            'EDIT_FORM_LABEL' => ['ru' => 'Приоритет', 'en' => 'Priority'],
            'LIST_COLUMN_LABEL' => ['ru' => 'Приоритет', 'en' => 'Priority'],
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'LIST' => [
                ['VALUE' => 'Низкий', 'DEF' => 'N', 'SORT' => 100],
                ['VALUE' => 'Средний', 'DEF' => 'Y', 'SORT' => 200],
                ['VALUE' => 'Высокий', 'DEF' => 'N', 'SORT' => 300],
            ]
        ]);
    }

    private function addUserField($fieldData)
    {
        $obUserField = new CUserTypeEntity;
        $fieldId = $obUserField->Add($fieldData);
        
        if (!$fieldId)
        {
            throw new Exception('Ошибка создания поля: ' . $obUserField->LAST_ERROR);
        }

        return $fieldId;
    }

    private function createStages($entityTypeId)
    {
        $categoryId = 0; // Воронка по умолчанию
        
        $stages = [
            [
                'NAME' => 'Новый',
                'STATUS_ID' => 'NEW',
                'SORT' => 100,
                'COLOR' => '#39A8EF',
            ],
            [
                'NAME' => 'В работе',
                'STATUS_ID' => 'IN_PROCESS',
                'SORT' => 200,
                'COLOR' => '#FFA900',
            ],
            [
                'NAME' => 'Завершен',
                'STATUS_ID' => 'WON',
                'SORT' => 300,
                'COLOR' => '#7BD500',
            ],
        ];

        foreach ($stages as $stage)
        {
            $statusEntity = new \CCrmStatus('DYNAMIC_' . $entityTypeId . '_STAGE_' . $categoryId);
            $fields = [
                'STATUS_ID' => $stage['STATUS_ID'],
                'NAME' => $stage['NAME'],
                'SORT' => $stage['SORT'],
                'ENTITY_ID' => 'DYNAMIC_' . $entityTypeId . '_STAGE_' . $categoryId,
            ];

            if (isset($stage['COLOR']))
            {
                $fields['COLOR'] = $stage['COLOR'];
            }

            $statusEntity->Add($fields);
        }
    }

    private function registerEventHandlers()
    {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
        
        // Регистрируем обработчик на добавление элемента смарт-процесса
        $eventManager->registerEventHandler(
            'crm',
            'OnAfterCrmDynamicItemAdd',
            $this->MODULE_ID,
            '\SmartProcessAutoMail\EventHandlers',
            'onAfterItemAdd'
        );
    }

    private function unregisterEventHandlers()
    {
        $eventManager = \Bitrix\Main\EventManager::getInstance();
        
        $eventManager->unRegisterEventHandler(
            'crm',
            'OnAfterCrmDynamicItemAdd',
            $this->MODULE_ID,
            '\SmartProcessAutoMail\EventHandlers',
            'onAfterItemAdd'
        );
    }

    private function deleteSmartProcess()
    {
        $entityTypeId = \Bitrix\Main\Config\Option::get(
            $this->MODULE_ID,
            'smart_process_entity_type_id'
        );

        if ($entityTypeId)
        {
            $type = \Bitrix\Crm\Model\Dynamic\Type::load($entityTypeId);
            if ($type)
            {
                $type->delete();
            }
        }
    }
}

