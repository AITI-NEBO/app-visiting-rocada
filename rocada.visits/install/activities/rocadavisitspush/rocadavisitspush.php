<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Робот «Отправить push в приложение RocadaMed».
 *
 * Кому     — ответственный по сделке (по умолчанию) или выбранные сотрудники;
 * Заголовок, Текст — с подстановкой полей сделки (кнопка «…» в настройке робота);
 * Открыть  — карточку визита (по умолчанию) или список визитов на сегодня.
 * Время отправки задаётся штатной отложенной отправкой робота.
 */
class CBPRocadaVisitsPush extends CBPActivity
{
    public function __construct($name)
    {
        parent::__construct($name);
        $this->arProperties = [
            // Не «Title»: так Битрикс называет сам робот (его заголовок в списке роботов)
            'PushTitle' => '',
            'Text'  => '',
            'Users' => null,
            'Open'  => 'deal',
            'Sent'  => 0,
        ];
        $this->SetPropertiesTypes(['Sent' => ['Type' => 'int']]);
    }

    public function Execute()
    {
        $helper = \Bitrix\Main\Loader::getLocal('modules/rocada.visits/lib/helpers/app.php');
        if (!$helper) {
            $this->WriteToTrackingService('Модуль rocada.visits не найден', 0, CBPTrackingType::Error);
            return CBPActivityExecutionStatus::Closed;
        }
        require_once $helper;

        $documentId = $this->GetDocumentId();
        $dealId     = (int)preg_replace('/\D/', '', (string)($documentId[2] ?? ''));

        $users = $this->Users ? CBPHelper::ExtractUsers($this->Users, $documentId, false) : [];
        if (!$users && $dealId && \Bitrix\Main\Loader::includeModule('crm')) {
            $deal = \Bitrix\Crm\DealTable::getList(['filter' => ['=ID' => $dealId], 'select' => ['ASSIGNED_BY_ID']])->fetch();
            if ($deal) {
                $users = [(int)$deal['ASSIGNED_BY_ID']];
            }
        }

        $title = trim(CBPHelper::stringify($this->PushTitle));
        $text  = trim(CBPHelper::stringify($this->Text));
        $open  = $this->Open === 'today' ? 'today' : 'deal';
        if ($title === '' && $text === '') {
            $this->WriteToTrackingService('Пустой заголовок и текст — уведомление не отправлено', 0, CBPTrackingType::Error);
            return CBPActivityExecutionStatus::Closed;
        }

        try {
            $res = pwaAppPushSend($users, $title !== '' ? $title : 'RocadaMed', $text, [
                'open'    => $open,
                'deal_id' => $dealId,
            ]);
        } catch (\Throwable $e) {
            $res = ['sent' => 0, 'failed' => 0, 'devices' => 0, 'errors' => [$e->getMessage()]];
        }
        $this->Sent = (int)$res['sent'];

        foreach ($users as $uid) {
            try {
                pwaAppLogWrite((int)$uid, [
                    'type'    => 'push.sent',
                    'level'   => $res['sent'] ? 'info' : 'warn',
                    'deal_id' => $dealId,
                    'message' => 'Робот: «' . mb_substr($title, 0, 100) . '»',
                    'data'    => ['sent' => $res['sent'], 'failed' => $res['failed'], 'errors' => array_slice($res['errors'], 0, 5)],
                ]);
            } catch (\Throwable $e) {
                // Журнал недоступен — уведомление всё равно отправлено
            }
        }

        $this->WriteToTrackingService(
            'Push: отправлено ' . $res['sent'] . ' из ' . $res['devices']
            . ($res['errors'] ? '. ' . implode('; ', array_slice($res['errors'], 0, 3)) : ''),
            0,
            $res['sent'] ? CBPTrackingType::Report : CBPTrackingType::Error
        );
        return CBPActivityExecutionStatus::Closed;
    }

    public static function ValidateProperties($arTestProperties = [], CBPWorkflowTemplateUser $user = null)
    {
        $errors = [];
        if (trim((string)($arTestProperties['PushTitle'] ?? '')) === '' && trim((string)($arTestProperties['Text'] ?? '')) === '') {
            $errors[] = ['code' => 'NotExist', 'parameter' => 'Text', 'message' => 'Укажите заголовок или текст уведомления'];
        }
        return array_merge($errors, parent::ValidateProperties($arTestProperties, $user));
    }

    protected static function getPropertiesDialogMap(): array
    {
        return [
            'PushTitle' => [
                'Name'      => 'Заголовок',
                'FieldName' => 'push_title',
                'Type'      => 'string',
                'Default'   => 'Новый визит: {=Document:TITLE}',
            ],
            'Text' => [
                'Name'      => 'Текст',
                'FieldName' => 'text',
                'Type'      => 'text',
                'Required'  => true,
            ],
            'Users' => [
                'Name'      => 'Кому (пусто — ответственный по сделке)',
                'FieldName' => 'users',
                'Type'      => 'user',
                'Multiple'  => true,
            ],
            'Open' => [
                'Name'      => 'Что открыть по нажатию',
                'FieldName' => 'open',
                'Type'      => 'select',
                'Options'   => [
                    'deal'  => 'Карточку визита',
                    'today' => 'Список визитов на сегодня',
                ],
                'Default'   => 'deal',
            ],
        ];
    }

    public static function GetPropertiesDialog($documentType, $activityName, $arWorkflowTemplate, $arWorkflowParameters, $arWorkflowVariables, $arCurrentValues = null, $formName = '', $popupWindow = null, $siteId = '')
    {
        $dialog = new \Bitrix\Bizproc\Activity\PropertiesDialog(__FILE__, [
            'documentType'       => $documentType,
            'activityName'       => $activityName,
            'workflowTemplate'   => $arWorkflowTemplate,
            'workflowParameters' => $arWorkflowParameters,
            'workflowVariables'  => $arWorkflowVariables,
            'currentValues'      => $arCurrentValues,
            'formName'           => $formName,
            'siteId'             => $siteId,
        ]);
        $dialog->setMap(static::getPropertiesDialogMap());
        return $dialog;
    }

    public static function GetPropertiesDialogValues($documentType, $activityName, &$arWorkflowTemplate, &$arWorkflowParameters, &$arWorkflowVariables, $arCurrentValues, &$errors)
    {
        $errors = [];
        $documentService = CBPRuntime::GetRuntime()->GetService('DocumentService');
        $properties = [];
        foreach (static::getPropertiesDialogMap() as $id => $prop) {
            $field = $documentService->getFieldTypeObject($documentType, $prop);
            if (!$field) {
                continue;
            }
            $properties[$id] = $field->extractValue(['Field' => $prop['FieldName']], $arCurrentValues, $errors);
        }

        $errors = self::ValidateProperties($properties, new CBPWorkflowTemplateUser(CBPWorkflowTemplateUser::CurrentUser));
        if ($errors) {
            return false;
        }

        $current = &CBPWorkflowTemplateLoader::FindActivityByName($arWorkflowTemplate, $activityName);
        $current['Properties'] = $properties;
        return true;
    }
}
