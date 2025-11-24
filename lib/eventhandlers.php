<?php

namespace SmartProcessAutoMail;

use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\Mail\Event;

class EventHandlers
{
    /**
     * Обработчик добавления элемента смарт-процесса
     * 
     * @param \Bitrix\Main\Event $event
     */
    public static function onAfterItemAdd(\Bitrix\Main\Event $event)
    {
        try
        {
            $parameters = $event->getParameters();
            $item = $parameters['ITEM'] ?? null;
            
            if (!$item)
            {
                return;
            }

            // Получаем ID типа нашего смарт-процесса
            $moduleSmartProcessId = Option::get(
                'smartprocess.automail',
                'smart_process_entity_type_id'
            );

            // Проверяем, что элемент относится к нашему смарт-процессу
            if ($item->getEntityTypeId() != $moduleSmartProcessId)
            {
                return;
            }

            Loader::includeModule('crm');

            // Получаем данные элемента
            $title = $item->getTitle();
            $itemId = $item->getId();
            $entityTypeId = $item->getEntityTypeId();

            // Получаем пользовательские поля
            $ufPriority = $item->get('UF_PRIORITY');
            
            // Если это ID значения списка, получаем текстовое значение
            $priorityText = '';
            if ($ufPriority)
            {
                $enumField = \CUserFieldEnum::GetList([], [
                    'ID' => $ufPriority
                ])->Fetch();
                
                if ($enumField)
                {
                    $priorityText = $enumField['VALUE'];
                }
            }

            // Формируем ссылку на элемент в CRM
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $itemUrl = $protocol . '://' . $domain . '/crm/type/' . $entityTypeId . '/details/' . $itemId . '/';

            // Получаем email пользователя с ID=1
            $user = \CUser::GetByID(1)->Fetch();
            if (!$user || empty($user['EMAIL']))
            {
                AddMessage2Log('Пользователь с ID=1 не найден или у него не указан email', 'smartprocess.automail');
                return;
            }

            $toEmail = $user['EMAIL'];

            // Формируем письмо
            $arFields = [
                'EMAIL_TO' => $toEmail,
                'ITEM_TITLE' => $title,
                'ITEM_PRIORITY' => $priorityText ?: 'Не указан',
                'ITEM_URL' => $itemUrl,
                'ITEM_ID' => $itemId,
            ];

            // Отправляем через почтовое событие Битрикс24
            Event::send([
                'EVENT_NAME' => 'SMART_PROCESS_ITEM_ADDED',
                'LID' => SITE_ID,
                'C_FIELDS' => $arFields,
                'MESSAGE_ID' => null,
            ]);

            // Также создаем почтовый шаблон если его нет
            self::createMailTemplate();

        }
        catch (\Exception $e)
        {
            AddMessage2Log('Ошибка в обработчике onAfterItemAdd: ' . $e->getMessage(), 'smartprocess.automail');
        }
    }

    /**
     * Создает почтовый шаблон для уведомления
     */
    private static function createMailTemplate()
    {
        // Проверяем, существует ли тип события
        $eventType = \CEventType::GetList([
            'TYPE_ID' => 'SMART_PROCESS_ITEM_ADDED'
        ])->Fetch();

        if (!$eventType)
        {
            // Создаем тип почтового события
            $obEventType = new \CEventType;
            $obEventType->Add([
                'LID' => 'ru',
                'EVENT_NAME' => 'SMART_PROCESS_ITEM_ADDED',
                'NAME' => 'Добавлен новый элемент смарт-процесса',
                'DESCRIPTION' => "#EMAIL_TO# - Email получателя\n" .
                                "#ITEM_TITLE# - Название элемента\n" .
                                "#ITEM_PRIORITY# - Приоритет\n" .
                                "#ITEM_URL# - Ссылка на элемент\n" .
                                "#ITEM_ID# - ID элемента",
            ]);
        }

        // Проверяем, существует ли шаблон
        $template = \CEventMessage::GetList($by = 'id', $order = 'desc', [
            'EVENT_NAME' => 'SMART_PROCESS_ITEM_ADDED'
        ])->Fetch();

        if (!$template)
        {
            // Создаем почтовый шаблон
            $obEventMessage = new \CEventMessage;
            $obEventMessage->Add([
                'ACTIVE' => 'Y',
                'EVENT_NAME' => 'SMART_PROCESS_ITEM_ADDED',
                'LID' => [SITE_ID],
                'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
                'EMAIL_TO' => '#EMAIL_TO#',
                'SUBJECT' => 'Новый элемент: #ITEM_TITLE#',
                'MESSAGE' => "Добавлен новый элемент в смарт-процесс\n\n" .
                            "Название: #ITEM_TITLE#\n" .
                            "Приоритет: #ITEM_PRIORITY#\n" .
                            "ID элемента: #ITEM_ID#\n\n" .
                            "Ссылка на элемент:\n#ITEM_URL#\n\n" .
                            "---\n" .
                            "Автоматическое уведомление из CRM",
                'BODY_TYPE' => 'text',
            ]);
        }
    }
}

