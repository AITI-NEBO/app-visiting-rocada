<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Робот «Отправить push в приложение» (модуль rocada.visits, ТЗ № 20, п. 3.4).
 * Ставится в /local/activities/custom/rocadavisitspush кнопкой в настройках модуля.
 */
$arActivityDescription = [
    'NAME'        => 'Отправить push в приложение RocadaMed',
    'DESCRIPTION' => 'Уведомление сотруднику в RocadaMed. По нажатию открывается список визитов на сегодня. Для сделки можно выбрать карточку визита.',
    'TYPE'        => ['activity', 'robot_activity'],
    'CLASS'       => 'RocadaVisitsPush',
    'JSCLASS'     => 'BizProcActivity',
    'CATEGORY'    => ['ID' => 'other'],
    'FILTER'      => [
        'INCLUDE' => [
            ['crm', 'CCrmDocumentDeal'],
            ['crm', 'CCrmDocumentLead'],
            ['crm', 'CCrmDocumentContact'],
            ['crm', 'CCrmDocumentCompany'],
            ['crm', \Bitrix\Crm\Integration\BizProc\Document\Dynamic::class],
            ['crm', \Bitrix\Crm\Integration\BizProc\Document\Quote::class],
            ['crm', \Bitrix\Crm\Integration\BizProc\Document\SmartInvoice::class],
        ],
    ],
    'RETURN' => [
        'Sent' => ['NAME' => 'Отправлено на телефонов', 'TYPE' => 'int'],
    ],
    'ROBOT_SETTINGS' => [
        'CATEGORY'             => 'employee',
        'RESPONSIBLE_PROPERTY' => 'Users',
        'GROUP'                => ['informingEmployee'],
        'SORT'                 => 3000,
    ],
];
