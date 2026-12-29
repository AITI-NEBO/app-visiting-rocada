<?php
/**
 * options.php — Страница настроек модуля rocada.visits
 * URL: /bitrix/admin/settings.php?mid=rocada.visits&lang=ru
 */

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;

define('ADMIN_MODULE_NAME', 'rocada.visits');

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

Loc::loadMessages(__FILE__);
Loader::includeModule('crm');
Loader::includeModule('iblock');
Loader::includeModule('highloadblock');
Loader::includeModule('rocada.visits');

$moduleId = ADMIN_MODULE_NAME;

// ── UF-поля сущностей ──────────────────────────────────────────────────────
function pwaGetUfFields(string $entityId = 'CRM_DEAL'): array
{
    $fields = [];
    $ute    = new CUserTypeEntity();
    $rs     = $ute->GetList([], ['ENTITY_ID' => $entityId]);
    while ($f = $rs->Fetch()) {
        $code  = $f['FIELD_NAME'];
        $label = '';
        $full  = $ute->GetByID($f['ID']);
        if ($full) {
            $label = $full['EDIT_FORM_LABEL']['ru']
                  ?? $full['LIST_FILTER_LABEL']['ru']
                  ?? $full['LIST_COLUMN_LABEL']['ru']
                  ?? '';
        }
        if (empty($label)) {
            $label = $f['XML_ID'] ?? '';
        }
        $fields[$code] = $label ? "$label ($code)" : $code;
    }
    return $fields;
}

function getPwaDealUfFields(): array { return pwaGetUfFields('CRM_DEAL'); }

// Только файловые UF-поля сделки (для фото входной группы)
function getPwaDealFileFieldCodes(): array
{
    $codes = [];
    $rs = \CUserTypeEntity::GetList([], ['ENTITY_ID' => 'CRM_DEAL', 'USER_TYPE_ID' => 'file']);
    while ($f = $rs->Fetch()) {
        $codes[] = $f['FIELD_NAME'];
    }
    return $codes;
}

// ── Инфоблоки и HL-блоки (для таба «Инфоповоды») ──────────────────────────
function pwaGetIblocks(): array
{
    $iblocks = [];
    $rs = \CIBlock::GetList(['IBLOCK_TYPE' => 'ASC', 'NAME' => 'ASC'], ['ACTIVE' => 'Y']);
    while ($ib = $rs->Fetch()) {
        $iblocks[(int)$ib['ID']] = "[{$ib['ID']}] {$ib['NAME']} ({$ib['IBLOCK_TYPE_ID']})";
    }
    return $iblocks;
}

function pwaGetHlBlocks(): array
{
    $blocks = [];
    $rs = \Bitrix\Highloadblock\HighloadBlockTable::getList([
        'select' => ['ID', 'NAME', 'TABLE_NAME'],
        'order'  => ['ID' => 'ASC'],
    ]);
    while ($row = $rs->fetch()) {
        $blocks[(int)$row['ID']] = "[{$row['ID']}] {$row['NAME']} ({$row['TABLE_NAME']})";
    }
    return $blocks;
}

// ── Активные пользователи ──────────────────────────────────────────────────
function pwaGetActiveUsers(): array
{
    $users = [];
    $rs    = \Bitrix\Main\UserTable::getList([
        'filter' => ['=ACTIVE' => 'Y'],
        'select' => ['ID', 'NAME', 'LAST_NAME', 'WORK_POSITION'],
        'order'  => ['LAST_NAME' => 'ASC', 'NAME' => 'ASC'],
    ]);
    while ($row = $rs->fetch()) {
        $label = trim(($row['LAST_NAME'] ?? '') . ' ' . ($row['NAME'] ?? ''));
        if ($row['WORK_POSITION']) {
            $label .= ' (' . $row['WORK_POSITION'] . ')';
        }
        $users[(int)$row['ID']] = $label;
    }
    return $users;
}

// ── Воронки и стадии CRM ───────────────────────────────────────────────────
function getPwaCrmCategories(): array
{
    $cats = [];
    foreach (\Bitrix\Crm\Category\DealCategory::getAll(true) as $cat) {
        $cats[] = ['id' => (int)$cat['ID'], 'name' => $cat['NAME'] ?? 'Основная'];
    }
    return $cats;
}

function getPwaCrmStages(): array
{
    $stages = [];
    foreach (\Bitrix\Crm\Category\DealCategory::getAll(true) as $cat) {
        $catId      = (int)$cat['ID'];
        $catName    = $cat['NAME'] ?? 'Основная';
        $statusType = $catId === 0 ? 'DEAL_STAGE' : 'DEAL_STAGE_' . $catId;
        foreach (\CCrmStatus::GetStatusList($statusType) as $id => $name) {
            $stages[] = [
                'id'          => $id,
                'name'        => $name,
                'category_id' => $catId,
                'label'       => "[$catName] $name",
            ];
        }
    }
    return $stages;
}

// ── Android-приложение: выгрузка Журнала (CSV) ─────────────────────────────
if (($_GET['app_log_export'] ?? '') === 'Y' && check_bitrix_sessid()) {
    if (!$USER->IsAdmin() && $APPLICATION->GetGroupRight($moduleId) < 'W') {
        $APPLICATION->AuthForm('Нет доступа');
    }
    require_once __DIR__ . '/lib/helpers/app.php';
    $from = MakeTimeStamp((string)($_GET['from'] ?? ''), 'YYYY-MM-DD') ?: strtotime('-7 days');
    $to   = MakeTimeStamp((string)($_GET['to'] ?? ''), 'YYYY-MM-DD') ?: time();
    $filter = [
        '>=UF_TS' => \Bitrix\Main\Type\DateTime::createFromTimestamp(strtotime(date('Y-m-d 00:00:00', $from))),
        '<=UF_TS' => \Bitrix\Main\Type\DateTime::createFromTimestamp(strtotime(date('Y-m-d 23:59:59', $to))),
    ];
    if ((int)($_GET['user'] ?? 0) > 0) {
        $filter['=UF_USER'] = (int)$_GET['user'];
    }
    $users = pwaGetActiveUsersForLog();
    $logCls = pwaAppHl('RocadaAppLog');
    $rows = $logCls::getList(['filter' => $filter, 'order' => ['UF_TS' => 'ASC', 'ID' => 'ASC'], 'limit' => 50000]);

    $APPLICATION->RestartBuffer();
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rocadamed-log-' . date('Ymd', $from) . '-' . date('Ymd', $to) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Время', 'Сотрудник', 'Уровень', 'Тип', 'Сообщение', 'Сделка', 'Данные', 'Версия приложения', 'Телефон', 'Android', 'Получено сервером'], ';');
    while ($r = $rows->fetch()) {
        fputcsv($out, [
            $r['UF_TS'] ? $r['UF_TS']->format('d.m.Y H:i:s') : '',
            ($users[(int)$r['UF_USER']] ?? '') . ' [' . (int)$r['UF_USER'] . ']',
            $r['UF_LEVEL'], $r['UF_TYPE'], $r['UF_MESSAGE'],
            $r['UF_DEAL'] ?: '', $r['UF_DATA'], $r['UF_APP'], $r['UF_DEVICE'], $r['UF_ANDROID'],
            $r['UF_RECEIVED'] ? $r['UF_RECEIVED']->format('d.m.Y H:i:s') : '',
        ], ';');
    }
    fclose($out);
    die();
}

function pwaGetActiveUsersForLog(): array
{
    $list = [];
    $rs = \Bitrix\Main\UserTable::getList(['select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN']]);
    while ($u = $rs->fetch()) {
        $list[(int)$u['ID']] = trim($u['LAST_NAME'] . ' ' . $u['NAME']) ?: $u['LOGIN'];
    }
    return $list;
}

// ── Обработка сохранения POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_bitrix_sessid()) {

    // ① Направления — весь массив приходит как JSON из hidden input
    $directionsJson = trim($_POST['pwa_directions_json'] ?? '');
    if ($directionsJson) {
        $decoded = json_decode($directionsJson, true);
        if (is_array($decoded)) {
            // Нормализация: убираем пустые и валидируем обязательные поля
            $normalised = [];
            foreach ($decoded as $d) {
                if (empty($d['id']) || empty($d['name'])) continue;

                    // Нормализуем динамические статусы завершения
                    $resultStatuses = [];
                    foreach ((array)($d['result_statuses'] ?? []) as $st) {
                        if (empty($st['name'])) continue;
                        $resultStatuses[] = [
                            'id'           => preg_replace('/[^\w\-]/', '', $st['id'] ?? ('rs_' . uniqid())),
                            'name'         => mb_substr(trim($st['name']), 0, 100),
                            'color'        => preg_match('/^#[0-9a-fA-F]{3,6}$/', $st['color'] ?? '') ? $st['color'] : '#0066ff',
                            'stage'        => trim($st['stage'] ?? ''),
                            'photo_fields' => array_values(array_filter((array)($st['photo_fields'] ?? []))),
                            'is_successful'=> !empty($st['is_successful']),
                            // Фото входной группы обязательно для этого итога (по умолчанию нет)
                            'photo_required' => !empty($st['photo_required']),
                        ];
                    }

                    // Хотя бы один способ добавить фото должен быть включён
                    $photoAllowCamera  = !isset($d['photo_allow_camera'])  || !empty($d['photo_allow_camera']);
                    $photoAllowGallery = !isset($d['photo_allow_gallery']) || !empty($d['photo_allow_gallery']);
                    if (!$photoAllowCamera && !$photoAllowGallery) {
                        $photoAllowCamera = $photoAllowGallery = true;
                    }

                    $normalised[] = [
                        'id'               => preg_replace('/[^\w\-]/', '', $d['id']),
                        'name'             => mb_substr(trim($d['name']), 0, 100),
                        'icon'             => $d['icon'] ?? 'briefcase',
                        'completion_type'  => in_array($d['completion_type'] ?? '', ['sales', 'service']) ? $d['completion_type'] : 'sales',
                        'map_deals_scope'  => in_array($d['map_deals_scope'] ?? '', ['all', 'assigned']) ? $d['map_deals_scope'] : 'all',
                        'pipelines'        => array_values(array_filter(array_map('intval', $d['pipelines'] ?? []))),
                        'stages_today'     => array_values(array_filter($d['stages_today']    ?? [])),
                        'stages_tomorrow'  => array_values(array_filter($d['stages_tomorrow'] ?? [])),
                    'stages_planned'   => array_values(array_filter($d['stages_planned']  ?? [])),
                    'stages_map'       => array_values(array_filter($d['stages_map']      ?? [])),
                    'lat_field'        => $d['lat_field']        ?? '',
                    'lng_field'        => $d['lng_field']        ?? '',
                    'comment_field'    => $d['comment_field']    ?? '',
                    'visit_date_field' => $d['visit_date_field'] ?? '',
                    'checkin_field'    => $d['checkin_field']    ?? '',
                    'photo_field'           => $d['photo_field'] ?? '',
                    'photo_wrong_geo_field' => $d['photo_wrong_geo_field'] ?? '',
                    'photo_max_distance'    => max(1, (int)($d['photo_max_distance'] ?? 100) ?: 100),
                    'photo_max_time_diff'   => max(0, (int)($d['photo_max_time_diff'] ?? 120)),
                    // Флаги: у старых направлений их нет — по умолчанию включены
                    'photo_required'        => !isset($d['photo_required']) || !empty($d['photo_required']),
                    'photo_allow_camera'    => $photoAllowCamera,
                    'photo_allow_gallery'   => $photoAllowGallery,
                    'photo_lat_field'       => $d['photo_lat_field'] ?? '',
                    'photo_lng_field'       => $d['photo_lng_field'] ?? '',
                    'photo_date_field'      => $d['photo_date_field'] ?? '',
                    'deal_fields'      => array_values(array_filter($d['deal_fields'] ?? [])),
                    'allowed_users'    => array_values(array_filter(array_map('intval', $d['allowed_users'] ?? []))),
                    'result_statuses'  => $resultStatuses,
                ];
            }

            Option::set($moduleId, 'pwa_directions', json_encode($normalised, JSON_UNESCAPED_UNICODE));
        }
    }

    // ② Глобальный доступ к PWA
    $pwaAllowed = array_values(array_filter(array_map('intval', (array)($_POST['pwa_allowed_users'] ?? []))));
    Option::set($moduleId, 'pwa_allowed_users', json_encode($pwaAllowed));

    // ③ Поля Компании / Контакта — глобальные
    Option::set($moduleId, 'pwa_company_fields', json_encode(array_values(array_filter((array)($_POST['company_fields'] ?? [])))));
    Option::set($moduleId, 'pwa_contact_fields', json_encode(array_values(array_filter((array)($_POST['contact_fields'] ?? [])))));

    // ④ Настройки блока «Инфоповоды»
    $infopovodKeys = [
        'infopovod_statuses_iblock_id',
        'infopovod_products_iblock_id',
        'infopovod_hlblock_id',
        'infopovod_deal_field',
        'infopovod_type_property_id',
        'infopovod_status_enum_success',
        'infopovod_status_enum_error',
        'infopovod_status_enum_potential',
        'infopovod_comment_enum_yes',
        'infopovod_hl_field_next_comm_date',
        'infopovod_hl_field_fio',
        'infopovod_hl_field_phone',
        'infopovod_hl_field_payment_type',
        'infopovod_hl_field_product',
        'infopovod_payment_types',
    ];
    foreach ($infopovodKeys as $key) {
        if (isset($_POST[$key])) {
            Option::set($moduleId, $key, trim((string)$_POST[$key]));
        }
    }

    // ⑤ Android-приложение (ТЗ № 20) — только если форма пришла с этой вкладкой
    if (($_POST['app_settings_tab'] ?? '') === 'Y') {
        require_once __DIR__ . '/lib/helpers/app.php';
        $appPlain = [
            'app_oauth_client_id', 'app_geo_radius', 'app_work_from', 'app_work_to',
            'app_field_arrival', 'app_field_departure', 'app_field_duration', 'app_field_wifi', 'app_field_wifi_fp',
            'app_version_code', 'app_version_name', 'app_apk_url', 'app_version_notes',
            'app_web_version', 'app_web_url', 'app_web_min_native', 'app_log_days',
        ];
        foreach ($appPlain as $key) {
            if (isset($_POST[$key])) {
                Option::set($moduleId, $key, trim((string)$_POST[$key]));
            }
        }
        Option::set($moduleId, 'app_geo_enabled', !empty($_POST['app_geo_enabled']) ? 'Y' : 'N');
        Option::set($moduleId, 'app_work_days', implode(',', array_values(array_filter(array_map('intval', (array)($_POST['app_work_days'] ?? [])), fn($d) => $d >= 1 && $d <= 7))));
        // Секреты: пустое поле — оставить сохранённое значение
        if (trim((string)($_POST['app_oauth_client_secret'] ?? '')) !== '') {
            Option::set($moduleId, 'app_oauth_client_secret', trim((string)$_POST['app_oauth_client_secret']));
        }
        $fcmJson = trim((string)($_POST['app_fcm_service_account'] ?? ''));
        if ($fcmJson !== '') {
            $fcmAcc = json_decode($fcmJson, true);
            if (is_array($fcmAcc) && !empty($fcmAcc['project_id']) && !empty($fcmAcc['private_key'])) {
                Option::set($moduleId, 'app_fcm_service_account', $fcmJson);
                Option::delete($moduleId, ['name' => 'app_fcm_token_cache']);
            } else {
                $appMessages[] = 'Ключ Firebase не сохранён: это не JSON-файл сервисного аккаунта';
            }
        }

        $appAction = $_POST['app_action'] ?? '';
        if ($appAction === 'create_fields') {
            $appMessages = array_merge($appMessages ?? [], pwaAppCreateFields($moduleId));
        } elseif ($appAction === 'install_robot') {
            $appMessages[] = pwaAppRobotInstall()
                ? 'Робот «Отправить push в приложение» установлен. Он доступен в роботах и бизнес-процессах CRM.'
                : 'Не удалось скопировать робота в /local/activities/custom — проверьте права на запись';
        } elseif ($appAction === 'test_push') {
            try {
                $r = pwaAppPushSend([(int)$USER->GetID()], 'Проверка уведомлений', 'Push из настроек модуля дошёл до телефона', ['open' => 'today']);
                $appMessages[] = 'Тестовый push: отправлено ' . $r['sent'] . ' из ' . $r['devices'] . ($r['errors'] ? '. ' . implode('; ', $r['errors']) : '');
            } catch (\Throwable $e) {
                $appMessages[] = 'Тестовый push не отправлен: ' . $e->getMessage();
            }
        }
        if ($appAction !== '' || !empty($appMessages)) {
            LocalRedirect($APPLICATION->GetCurPage() . '?mid=' . urlencode($moduleId) . '&lang=' . LANGUAGE_ID
                . '&tabControl_active_tab=tab_app&app_msg=' . urlencode(implode("\n", $appMessages ?? ['Настройки сохранены'])));
        }
    }

    $APPLICATION->AuthForm('Настройки сохранены');
}

// ── Загрузка текущих значений ─────────────────────────────────────────────
$currentDirections = json_decode(Option::get($moduleId, 'pwa_directions', '[]'), true) ?? [];

// Backward compatibility: если нет структуры (старый формат) — конвертируем
if (!empty($currentDirections) && !isset($currentDirections[0]['result_stages'])) {
    foreach ($currentDirections as &$d) {
        $d['result_stages'] = $d['result_stages'] ?? [
            'order'     => Option::get($moduleId, 'deal_stage_result_order',     ''),
            'refuse'    => Option::get($moduleId, 'deal_stage_result_refuse',    ''),
            'callback'  => Option::get($moduleId, 'deal_stage_result_callback',  ''),
            'completed' => Option::get($moduleId, 'deal_stage_result_completed', ''),
        ];
        $d['pipelines']   = $d['pipelines']   ?? [];
        $d['deal_fields'] = $d['deal_fields'] ?? [];
    }
    unset($d);
}

$companyFieldsSelected = json_decode(Option::get($moduleId, 'pwa_company_fields', '[]'), true) ?? [];
$contactFieldsSelected = json_decode(Option::get($moduleId, 'pwa_contact_fields', '[]'), true) ?? [];
$pwaAllowedUsers       = json_decode(Option::get($moduleId, 'pwa_allowed_users',  '[]'), true) ?? [];

$ufFieldsDeal    = getPwaDealUfFields();
$ufFieldsCompany = pwaGetUfFields('CRM_COMPANY');
$ufFieldsContact = pwaGetUfFields('CRM_CONTACT');
$crmStages       = getPwaCrmStages();
$crmCategories   = getPwaCrmCategories();
$activeUsers     = pwaGetActiveUsers();

// ── Настройки инфоповодов (дефолты = исторический хардкод) ────────────────
$ipDefaults = [
    'infopovod_statuses_iblock_id'      => '236',
    'infopovod_products_iblock_id'      => '26',
    'infopovod_hlblock_id'              => '12',
    'infopovod_deal_field'              => 'UF_CRM_1595504443',
    'infopovod_type_property_id'        => '2183',
    'infopovod_status_enum_success'     => '3371',
    'infopovod_status_enum_error'       => '3372',
    'infopovod_status_enum_potential'   => '3524',
    'infopovod_comment_enum_yes'        => '3381',
    'infopovod_hl_field_next_comm_date' => 'UF_DATA_SLEDUYUSHCHEY_KOMMUNIKATSII',
    'infopovod_hl_field_fio'            => 'UF_FIO',
    'infopovod_hl_field_phone'          => 'UF_PHONE',
    'infopovod_hl_field_payment_type'   => 'UF_PAYMENT_TYPE',
    'infopovod_hl_field_product'        => 'UF_PRODUCT',
    'infopovod_payment_types'           => '',
];
$ipValues = [];
foreach ($ipDefaults as $key => $default) {
    $val = trim(Option::get($moduleId, $key, ''));
    $ipValues[$key] = ($val !== '') ? $val : $default;
}

$allIblocks  = pwaGetIblocks();
$allHlBlocks = pwaGetHlBlocks();
// UF-поля выбранного HL-блока — для маппинга динамических полей
$ufFieldsHl  = pwaGetUfFields('HLBLOCK_' . (int)$ipValues['infopovod_hlblock_id']);

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

$tabControl = new CAdminTabControl('tabControl', [
    ['DIV' => 'tab_directions', 'TAB' => 'Направления',    'ICON' => ''],
    ['DIV' => 'tab_fields',     'TAB' => 'Поля карточек',  'ICON' => ''],
    ['DIV' => 'tab_infopovod',  'TAB' => 'Инфоповоды',     'ICON' => ''],
    ['DIV' => 'tab_access',     'TAB' => 'Доступ',         'ICON' => ''],
    ['DIV' => 'tab_app',        'TAB' => 'Android-приложение', 'ICON' => ''],
]);

// ── Хелпер для HTML <select> (только для статичных табов) ─────────────────
function pwaSel(string $name, array $options, $selected, bool $multiple = false): string
{
    $mult = $multiple ? ' multiple size="8"' : '';
    $nm   = $multiple ? $name . '[]' : $name;
    $html = "<select name=\"$nm\" id=\"$name\"$mult>";
    if (!$multiple) {
        $html .= '<option value=""></option>';
    }
    foreach ($options as $val => $label) {
        $sel   = $multiple
            ? (in_array($val, (array)$selected) ? ' selected' : '')
            : ($val === $selected ? ' selected' : '');
        $html .= "<option value=\"" . htmlspecialchars($val) . "\"$sel>" . htmlspecialchars($label) . '</option>';
    }
    return $html . '</select>';
}
?>
<style>
.pwa-dir-card{border:1px solid #d0d0d0;border-radius:4px;margin-bottom:16px;background:#fafafa;}
.pwa-dir-head{display:flex;align-items:center;gap:8px;padding:8px 12px;background:#eee;border-radius:4px 4px 0 0;cursor:pointer;}
.pwa-dir-head h3{margin:0;flex:1;font-size:14px;}
.pwa-dir-body{padding:12px 16px;}
.pwa-dir-body table{width:100%;border-collapse:collapse;}
.pwa-dir-body td{padding:4px 6px;vertical-align:top;}
.pwa-dir-body td:first-child{width:200px;font-weight:bold;white-space:nowrap;}
.pwa-dir-body select[multiple]{width:100%;min-height:100px;}
.pwa-dir-body select:not([multiple]){width:100%;max-width:400px;}
.pwa-dir-body input[type=text]{width:100%;max-width:400px;padding:3px 6px;box-sizing:border-box;}
.pwa-dir-badge{font-size:11px;color:#888;margin-left:6px;}
.pwa-add-dir{margin:8px 0 16px;}
/* Поиск по спискам */
.pwa-sel-wrap{display:flex;flex-direction:column;gap:3px;width:100%;}
.pwa-sel-search{padding:4px 7px;border:1px solid #bbb;border-radius:3px;font-size:13px;box-sizing:border-box;width:100%;max-width:400px;}
.pwa-sel-search:focus{outline:none;border-color:#7095d3;}
</style>

<form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= $moduleId ?>&lang=<?= LANGUAGE_ID ?>">
<?php $tabControl->Begin(); ?>

<?php
// ─── ТАБ: Направления ──────────────────────────────────────────────────────
$tabControl->BeginNextTab();
?>
<tr><td colspan="2">
<input type="hidden" name="pwa_directions_json" id="pwa_directions_json" value="">

<div style="padding:8px 0 4px">
    <p style="color:#888;margin:0 0 8px">
        Каждое направление — отдельная группа сделок с собственными воронкой, стадиями, полями и доступами.<br>
        <b>Пустой список сотрудников = направление видят все.</b>
    </p>
    <button type="button" class="pwa-add-dir" id="js-add-dir" style="padding:6px 14px;">+ Добавить направление</button>
</div>

<div id="js-directions-list"></div>

<?php
// Передаём данные в JS
$jsData = [
    'directions' => $currentDirections,
    'stages'     => $crmStages,
    'categories' => $crmCategories,
    'ufFields'   => array_map(null, array_keys($ufFieldsDeal), array_values($ufFieldsDeal)),
    'users'      => array_map(fn($id, $name) => ['id' => $id, 'name' => $name], array_keys($activeUsers), array_values($activeUsers)),
];
// Конвертируем ufFields в [{id,name}]
$jsData['ufFields'] = [];
foreach ($ufFieldsDeal as $code => $label) {
    $jsData['ufFields'][] = ['id' => $code, 'name' => $label];
}
$dealFileCodes = getPwaDealFileFieldCodes();
$jsData['ufFileFields'] = array_values(array_filter(
    $jsData['ufFields'],
    fn($f) => in_array($f['id'], $dealFileCodes, true)
));
?>
<script>
(function() {
    const DATA = <?= json_encode($jsData, JSON_UNESCAPED_UNICODE) ?>;
    let directions = DATA.directions.length ? DATA.directions : [];
    const stages     = DATA.stages;
    const categories = DATA.categories;
    const ufFields   = DATA.ufFields;
    const ufFileFields = DATA.ufFileFields || [];
    const users      = DATA.users;

    const ICONS = ['briefcase','wrench','star','truck','phone','map','settings','users'];

    function uid() {
        return 'dir_' + Date.now() + '_' + Math.floor(Math.random()*1000);
    }

    function newDir() {
        return {
            id: uid(), name: 'Новое направление', icon: 'briefcase',
            completion_type: 'sales',
            map_deals_scope: 'all',
            pipelines: [], stages_today: [], stages_tomorrow: [], stages_planned: [], stages_map: [],
            lat_field: '', lng_field: '', comment_field: '', visit_date_field: '', checkin_field: '',
            photo_wrong_geo_field: '', photo_max_distance: 100, photo_max_time_diff: 120, photo_field: '',
            photo_required: true, photo_allow_camera: true, photo_allow_gallery: true,
            photo_lat_field: '', photo_lng_field: '', photo_date_field: '',
            deal_fields: [], allowed_users: [],
            result_statuses: []
        };
    }

    function escHtml(str) {
        return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Поиск по select ────────────────────────────────────────────────────
    // Оборачивает select в контейнер с текстовым поиском
    function wrapWithSearch(selectHtml, inputId, placeholder) {
        placeholder = placeholder || 'Поиск…';
        return `<div class="pwa-sel-wrap">
            <input type="text" id="${inputId}_search" class="pwa-sel-search" placeholder="${placeholder}" autocomplete="off"
                oninput="filterSelect(this, document.getElementById('${inputId}'))">
            ${selectHtml}
        </div>`;
    }

    // ── Построение <select> с необязательным поиском ───────────────────────
    function buildSelect(id, items, selected, multiple, valKey, labelKey, withSearch) {
        valKey   = valKey   || 'id';
        labelKey = labelKey || 'name';
        const mult = multiple ? ' multiple' : '';
        const size = multiple ? ' size="8"' : '';
        let html = `<select id="${id}" style="width:100%;min-width:200px"${mult}${size}>`;
        if (!multiple) html += '<option value=""></option>';
        for (const item of items) {
            const v   = item[valKey];
            const lbl = item[labelKey] ?? item.label ?? v;
            const sel = multiple
                ? (Array.isArray(selected) && (selected.includes(v) || selected.map(String).includes(String(v))))
                : (String(selected) === String(v));
            html += `<option value="${escHtml(String(v))}"${sel?' selected':''}>${escHtml(lbl)}</option>`;
        }
        html += '</select>';
        return withSearch ? wrapWithSearch(html, id, 'Поиск…') : html;
    }

    // ── Построение <select> со стадиями (с фильтром по category_id) ────────
    function buildStageSelectFiltered(id, selectedStages, multiple, filterCatIds) {
        // filterCatIds: null/[] = показать все, иначе — только из этих категорий
        const filtered = (filterCatIds && filterCatIds.length)
            ? stages.filter(s => filterCatIds.includes(s.category_id))
            : stages;

        const mult = multiple ? ' multiple' : '';
        const size = multiple ? ' size="10"' : '';
        let html = `<select id="${id}" style="width:100%;min-width:240px"${mult}${size}>`;
        if (!multiple) html += '<option value=""></option>';
        let lastCat = null;
        for (const s of filtered) {
            if (s.category_id !== lastCat) {
                if (lastCat !== null) html += '</optgroup>';
                const cat = categories.find(c => c.id === s.category_id);
                html += `<optgroup label="${escHtml(cat ? cat.name : 'Воронка ' + s.category_id)}">`;
                lastCat = s.category_id;
            }
            const sel = multiple
                ? (Array.isArray(selectedStages) && selectedStages.includes(s.id))
                : (String(selectedStages) === s.id);
            html += `<option value="${escHtml(s.id)}"${sel?' selected':''}>${escHtml(s.name)}</option>`;
        }
        if (lastCat !== null) html += '</optgroup>';
        html += '</select>';
        return wrapWithSearch(html, id, 'Поиск стадии…');
    }

    // ── Рендер строки статуса завершения ──────────────────────────────────
    function renderStatus(dirId, st, isService) {
        const sid = st.id;
        const stageHtml = buildStageSelectFiltered('st_stage_'+sid, st.stage||'', false, null);
        const photoHtml = isService
            ? `<tr><td style="padding-left:16px;font-size:12px;color:#888">Фото-поля:</td><td colspan="4">${buildSelect('st_pf_'+sid, ufFields, st.photo_fields||[], true, 'id', 'name', true)}<br><small>Куда записывать фото (Ctrl+клик)</small></td></tr>`
            : '';
        const successHtml = `<tr><td style="padding-left:16px;font-size:12px;color:#888"></td><td colspan="4"><label><input type="checkbox" class="st-success"${st.is_successful?' checked':''}> Успешный визит (требует заполнение ИНФОПОВОДА)</label></td></tr>`
            + `<tr><td style="padding-left:16px;font-size:12px;color:#888"></td><td colspan="4"><label><input type="checkbox" class="st-photo-req"${st.photo_required?' checked':''}> Фото входной группы обязательно для этого итога</label></td></tr>`;
        return `<div class="rs-row" data-sid="${sid}" style="border:1px solid #ddd;border-radius:3px;padding:8px;margin-bottom:6px;background:#fff">
          <table style="width:100%;border-collapse:collapse"><tr>
            <td style="width:24px"><button type="button" onclick="removeStatus('${dirId}','${sid}')" style="color:red;background:none;border:none;cursor:pointer;font-size:14px;padding:0">✕</button></td>
            <td style="width:180px;padding:0 4px"><input type="text" class="st-name" placeholder="Название" value="${escHtml(st.name||'')}" style="width:100%;padding:3px 5px"></td>
            <td style="width:36px;padding:0 4px"><input type="color" class="st-color" value="${st.color||'#0066ff'}" title="Цвет" style="width:32px;height:28px;padding:1px;border:1px solid #ccc;border-radius:3px;cursor:pointer"></td>
            <td style="padding:0 4px;font-size:12px;color:#666">&nbsp;Стадия:</td>
            <td>${stageHtml}</td>
          </tr>${photoHtml}${successHtml}</table>
        </div>`;
    }

    // ── Получить выбранные pipeline id из DOM карточки ────────────────────
    function getSelectedPipelines(card) {
        const sel = card.querySelector('[id^="cat_"]');
        if (!sel) return [];
        return [...sel.selectedOptions].map(o => parseInt(o.value, 10)).filter(n => !isNaN(n));
    }

    // ── Перестроить stageSelect при смене воронки ─────────────────────────
    window.onPipelineChange = function(sel, dirId) {
        const card = document.querySelector(`.pwa-dir-card[data-id="${dirId}"]`);
        if (!card) return;
        const chosen = [...sel.selectedOptions].map(o => parseInt(o.value, 10)).filter(n => !isNaN(n));

        // Запоминаем текущие выбранные значения стадий
        const todayEl    = card.querySelector('#today_'+dirId);
        const tomorrowEl = card.querySelector('#tomorrow_'+dirId);
        const plannedEl  = card.querySelector('#planned_'+dirId);
        const mapEl      = card.querySelector('#map_'+dirId);
        const curToday    = todayEl    ? [...todayEl.selectedOptions].map(o => o.value)    : [];
        const curTomorrow = tomorrowEl ? [...tomorrowEl.selectedOptions].map(o => o.value) : [];
        const curPlanned  = plannedEl  ? [...plannedEl.selectedOptions].map(o => o.value)  : [];
        const curMap      = mapEl      ? [...mapEl.selectedOptions].map(o => o.value)      : [];

        // Перестраиваем
        const todayWrap    = todayEl    ? todayEl.closest('.pwa-sel-wrap')    : null;
        const tomorrowWrap = tomorrowEl ? tomorrowEl.closest('.pwa-sel-wrap') : null;
        const plannedWrap  = plannedEl  ? plannedEl.closest('.pwa-sel-wrap')  : null;
        const mapWrap      = mapEl      ? mapEl.closest('.pwa-sel-wrap')      : null;

        const tmp = document.createElement('div');

        if (todayWrap) {
            tmp.innerHTML = buildStageSelectFiltered('today_'+dirId, curToday, true, chosen);
            todayWrap.replaceWith(tmp.firstElementChild);
        }
        if (tomorrowWrap) {
            tmp.innerHTML = buildStageSelectFiltered('tomorrow_'+dirId, curTomorrow, true, chosen);
            tomorrowWrap.replaceWith(tmp.firstElementChild);
        }
        if (plannedWrap) {
            tmp.innerHTML = buildStageSelectFiltered('planned_'+dirId, curPlanned, true, chosen);
            plannedWrap.replaceWith(tmp.firstElementChild);
        }
        if (mapWrap) {
            tmp.innerHTML = buildStageSelectFiltered('map_'+dirId, curMap, true, chosen);
            mapWrap.replaceWith(tmp.firstElementChild);
        }
    };

    // ── Live-поиск по <select> ─────────────────────────────────────────────
    window.filterSelect = function(input, selectEl) {
        if (!selectEl) return;
        const q = input.value.toLowerCase().trim();
        for (const opt of selectEl.options) {
            opt.style.display = (!q || opt.text.toLowerCase().includes(q)) ? '' : 'none';
        }
    };

    // ── Рендер одной карточки направления ─────────────────────────────────
    function renderCard(dir) {
        const isService = (dir.completion_type||'sales') === 'service';
        const statuses  = dir.result_statuses || [];

        const chosenPipelines = (dir.pipelines||[]).map(Number);

        const catsHtml     = buildSelect('cat_'+dir.id, categories, chosenPipelines, true, 'id', 'name', true);
        // Вставляем onchange через post-processing (dataset approach проще)
        const catsWrapped  = catsHtml.replace(
            `id="cat_${dir.id}"`,
            `id="cat_${dir.id}" onchange="onPipelineChange(this,'${dir.id}')"`
        );

        const todayHtml    = buildStageSelectFiltered('today_'+dir.id,    dir.stages_today    || [], true, chosenPipelines);
        const tomorrowHtml = buildStageSelectFiltered('tomorrow_'+dir.id, dir.stages_tomorrow || [], true, chosenPipelines);
        const plannedHtml  = buildStageSelectFiltered('planned_'+dir.id,  dir.stages_planned  || [], true, chosenPipelines);
        const mapHtml      = buildStageSelectFiltered('map_'+dir.id,      dir.stages_map      || [], true, chosenPipelines);

        const ufHtml    = buildSelect('uf_'+dir.id, ufFields, dir.deal_fields    || [], true, 'id', 'name', true);
        const latHtml   = buildSelect('lat_'+dir.id, ufFields, dir.lat_field    || '', false, 'id', 'name', true);
        const lngHtml   = buildSelect('lng_'+dir.id, ufFields, dir.lng_field    || '', false, 'id', 'name', true);
        const comHtml   = buildSelect('com_'+dir.id, ufFields, dir.comment_field|| '', false, 'id', 'name', true);
        const vdHtml    = buildSelect('vd_'+dir.id,  ufFields, dir.visit_date_field||'', false, 'id', 'name', true);
        const chkHtml   = buildSelect('chk_'+dir.id, ufFields, dir.checkin_field||'', false, 'id', 'name', true);
        const wgHtml    = buildSelect('wg_'+dir.id,  ufFields, dir.photo_wrong_geo_field||'', false, 'id', 'name', true);
        const phHtml    = buildSelect('ph_'+dir.id,  ufFileFields, dir.photo_field||'', false, 'id', 'name', true);
        const platHtml  = buildSelect('plat_'+dir.id, ufFields, dir.photo_lat_field||'', false, 'id', 'name', true);
        const plngHtml  = buildSelect('plng_'+dir.id, ufFields, dir.photo_lng_field||'', false, 'id', 'name', true);
        const pdtHtml   = buildSelect('pdt_'+dir.id,  ufFields, dir.photo_date_field||'', false, 'id', 'name', true);
        const usersHtml = buildSelect('usr_'+dir.id, users, (dir.allowed_users||[]).map(Number), true, 'id', 'name', true);

        const statusesHtml = statuses.map(s => renderStatus(dir.id, s, isService)).join('');

        return `<div class="pwa-dir-card" data-id="${dir.id}">
          <div class="pwa-dir-head" onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='none'?'block':'none'">
            <h3>▼ <span class="dir-title">${escHtml(dir.name)}</span></h3>
            <button type="button" style="color:red;background:none;border:none;cursor:pointer;font-size:16px" onclick="event.stopPropagation();removeDir('${dir.id}')">✕ Удалить</button>
          </div>
          <div class="pwa-dir-body"><table>
            <tr><td>Название:</td><td><input type="text" class="dir-name" value="${escHtml(dir.name)}" oninput="this.closest('.pwa-dir-card').querySelector('.dir-title').textContent=this.value"></td></tr>
            <tr><td>Иконка:</td><td><select class="dir-icon">${ICONS.map(i=>`<option value="${i}"${dir.icon===i?' selected':''}>${i}</option>`).join('')}</select></td></tr>
            <tr><td>Сделки на карте:</td><td>
              <select class="dir-mapscope" style="width:100%;max-width:300px">
                <option value="all"${(dir.map_deals_scope||'all')==='all'?' selected':''}>Брать все сделки (для планирования маршрута)</option>
                <option value="assigned"${dir.map_deals_scope==='assigned'?' selected':''}>Только свои сделки (по ответственному)</option>
              </select>
            </td></tr>
            <tr><td>Тип завершения:</td><td>
              <select class="dir-ctype" onchange="onCtypeChange(this,'${dir.id}')" style="width:100%;max-width:300px">
                <option value="sales"${!isService?' selected':''}>Продажи (статус → стадия)</option>
                <option value="service"${isService?' selected':''}>Сервис (статус + фото в поля)</option>
              </select>
              <br><small>Определяет экран завершения в PWA</small>
            </td></tr>
            <tr><td>Воронки CRM:<br><small>Пусто=все. Стадии ниже фильтруются по выбранным воронкам.</small></td><td>${catsWrapped}</td></tr>
            <tr><td colspan="2"><hr style="margin:6px 0"></td></tr>
            <tr><td>Стадии «Сегодня»:</td><td>${todayHtml}</td></tr>
            <tr><td>Стадии «Завтра»:</td><td>${tomorrowHtml}</td></tr>
            <tr><td>Стадии запланированных визитов:<br><small>Для визитов не сегодня и не завтра</small></td><td>${plannedHtml}</td></tr>
            <tr><td>Стадии на Карте:<br><small>Если пусто — выводятся все сделки</small></td><td>${mapHtml}</td></tr>
            <tr><td colspan="2"><hr style="margin:6px 0"><b>Поля сделки</b></td></tr>
            <tr><td>Доп. поля:</td><td>${ufHtml}<br><small>Ctrl+клик</small></td></tr>
            <tr><td>Поле широты:<br><small>Местоположение сотрудника в момент сохранения итога</small></td><td>${latHtml}</td></tr>
            <tr><td>Поле долготы:<br><small>Местоположение сотрудника в момент сохранения итога</small></td><td>${lngHtml}</td></tr>
            <tr><td>Поле комментария:</td><td>${comHtml}</td></tr>
            <tr><td>Поле даты визита:</td><td>${vdHtml}</td></tr>
            <tr><td>Поле даты/времени чекина:<br><small>Время сохранения итога (например UF_DATA_VREMIA_CHEKIN)</small></td><td>${chkHtml}</td></tr>
            <tr><td colspan="2"><hr style="margin:6px 0"><b>Фото входной группы</b></td></tr>
            <tr><td>Фото обязательно:<br><small>Действует, только если у направления нет итогов (или итог не выбран). Когда итоги есть — обязательность задаётся в каждом итоге ниже</small></td><td><label><input type="checkbox" class="dir-photo-req"${dir.photo_required !== false ? ' checked' : ''}> Обязательно</label></td></tr>
            <tr><td>Как можно добавить фото:<br><small>Хотя бы один способ</small></td><td>
              <label><input type="checkbox" class="dir-photo-cam"${dir.photo_allow_camera !== false ? ' checked' : ''}> Сделать фото</label><br>
              <label><input type="checkbox" class="dir-photo-gal"${dir.photo_allow_gallery !== false ? ' checked' : ''}> Выбрать из галереи</label>
            </td></tr>
            <tr><td>Поле для фото:<br><small>Файловое поле сделки. Множественное — фото добавляется к уже загруженным</small></td><td>${phHtml}</td></tr>
            <tr><td>Поле «Широта из фото»:<br><small>Место съёмки: из метаданных фото или с телефона в момент съёмки</small></td><td>${platHtml}</td></tr>
            <tr><td>Поле «Долгота из фото»:</td><td>${plngHtml}</td></tr>
            <tr><td>Поле «Дата/время из фото»:<br><small>Время съёмки: из метаданных фото или с телефона</small></td><td>${pdtHtml}</td></tr>
            <tr><td>Поле «Неверная геолокация»:<br><small>Да/Нет. «Нет» — дата и место фото подтверждены, «Да» — нет</small></td><td>${wgHtml}</td></tr>
            <tr><td>Допустимое расстояние, м:<br><small>От места съёмки до точки визита</small></td><td><input type="number" min="1" step="1" class="dir-photo-dist" value="${escHtml(dir.photo_max_distance||100)}" style="width:120px"></td></tr>
            <tr><td>Допустимое отклонение по времени, мин:<br><small>От даты и времени визита (поле даты визита) до времени съёмки, в обе стороны. 0 — сверять только дату. Если у визита не указано время — сверяется только дата</small></td><td><input type="number" min="0" step="1" class="dir-photo-time" value="${escHtml(dir.photo_max_time_diff ?? 120)}" style="width:120px"></td></tr>
            <tr><td colspan="2"><hr style="margin:6px 0">
              <b>Статусы завершения</b>
              <span style="font-weight:normal;color:#888;font-size:12px"> — видны сотруднику в PWA. Пустая стадия = не менять.</span>
            </td></tr>
            <tr><td colspan="2">
              <div id="statuses_${dir.id}">${statusesHtml}</div>
              <button type="button" onclick="addStatus('${dir.id}')" style="margin-top:4px;padding:4px 12px;cursor:pointer">➕ Добавить статус</button>
            </td></tr>
            <tr><td colspan="2"><hr style="margin:6px 0"><b>Доступ</b></td></tr>
            <tr><td>Сотрудники:<br><small>Пусто=все</small></td><td>${usersHtml}<br><small>Ctrl+клик</small></td></tr>
          </table></div>
        </div>`;
    }

    // ── Сбор данных из DOM карточки ────────────────────────────────────────
    function collectDir(card) {
        const id = card.dataset.id;
        const getMulti  = sel => [...card.querySelector(sel).selectedOptions].map(o => o.value);
        const getSingle = sel => { const el = card.querySelector(sel); return el ? el.value : ''; };
        const isService = getSingle('.dir-ctype') === 'service';
        const resultStatuses = [...card.querySelectorAll('.rs-row')].map(row => {
            const sid = row.dataset.sid;
            const st = {
                id:    sid,
                name:  (row.querySelector('.st-name')?.value || '').trim(),
                color: row.querySelector('.st-color')?.value || '#0066ff',
                stage: row.querySelector('select[id^="st_stage_"]')?.value || '',
                is_successful: row.querySelector('.st-success')?.checked || false,
                photo_required: row.querySelector('.st-photo-req')?.checked || false,
            };
            const pfEl = row.querySelector('select[id^="st_pf_"]');
            st.photo_fields = (isService && pfEl) ? [...pfEl.selectedOptions].map(o => o.value) : [];
            return st;
        }).filter(s => s.name);
        return {
            id,
            name:             getSingle('.dir-name').trim() || 'Без названия',
            icon:             getSingle('.dir-icon'),
            completion_type:  getSingle('.dir-ctype') || 'sales',
            map_deals_scope:  getSingle('.dir-mapscope') || 'all',
            pipelines:        getMulti('#cat_'+id).map(Number),
            stages_today:     getMulti('#today_'+id),
            stages_tomorrow:  getMulti('#tomorrow_'+id),
            stages_planned:   getMulti('#planned_'+id),
            stages_map:       getMulti('#map_'+id),
            deal_fields:      getMulti('#uf_'+id),
            lat_field:        getSingle('#lat_'+id),
            lng_field:        getSingle('#lng_'+id),
            comment_field:    getSingle('#com_'+id),
            visit_date_field: getSingle('#vd_'+id),
            checkin_field:    getSingle('#chk_'+id),
            photo_field:           getSingle('#ph_'+id),
            photo_wrong_geo_field: getSingle('#wg_'+id),
            photo_max_distance:    parseInt(getSingle('.dir-photo-dist'), 10) || 100,
            photo_max_time_diff:   (v => isNaN(v) ? 120 : Math.max(0, v))(parseInt(getSingle('.dir-photo-time'), 10)),
            photo_required:        !!card.querySelector('.dir-photo-req')?.checked,
            photo_allow_camera:    !!card.querySelector('.dir-photo-cam')?.checked,
            photo_allow_gallery:   !!card.querySelector('.dir-photo-gal')?.checked,
            photo_lat_field:       getSingle('#plat_'+id),
            photo_lng_field:       getSingle('#plng_'+id),
            photo_date_field:      getSingle('#pdt_'+id),
            allowed_users:    getMulti('#usr_'+id).map(Number),
            result_statuses:  resultStatuses,
        };
    }

    // ── Рендер всего списка ────────────────────────────────────────────────
    function renderAll() {
        const list = document.getElementById('js-directions-list');
        list.innerHTML = directions.map(renderCard).join('');
    }

    window.removeDir = function(id) {
        if (!confirm('Удалить направление?')) return;
        directions = directions.filter(d => d.id !== id);
        renderAll();
    };
    window.addStatus = function(dirId) {
        const card = document.querySelector(`.pwa-dir-card[data-id="${dirId}"]`);
        if (!card) return;
        const isService = card.querySelector('.dir-ctype')?.value === 'service';
        const sid = 'rs_' + Date.now();
        const tmp = document.createElement('div');
        tmp.innerHTML = renderStatus(dirId, {id:sid,name:'',color:'#0066ff',stage:'',photo_fields:[],is_successful:false}, isService);
        card.querySelector('#statuses_' + dirId).appendChild(tmp.firstElementChild);
    };
    window.removeStatus = function(dirId, sid) {
        document.querySelector(`.rs-row[data-sid="${sid}"]`)?.remove();
    };
    window.onCtypeChange = function(sel, dirId) {
        const card = document.querySelector(`.pwa-dir-card[data-id="${dirId}"]`);
        const isService = sel.value === 'service';
        const container = card.querySelector('#statuses_' + dirId);
        const current = [...container.querySelectorAll('.rs-row')].map(row => ({
            id: row.dataset.sid,
            name:  row.querySelector('.st-name')?.value || '',
            color: row.querySelector('.st-color')?.value || '#0066ff',
            stage: row.querySelector('select[id^="st_stage_"]')?.value || '',
            is_successful: row.querySelector('.st-success')?.checked || false,
            photo_required: row.querySelector('.st-photo-req')?.checked || false,
            photo_fields: [],
        }));
        container.innerHTML = current.map(s => renderStatus(dirId, s, isService)).join('');
    };

    document.getElementById('js-add-dir').addEventListener('click', function() {
        directions.push(newDir());
        renderAll();
    });

    document.querySelector('form').addEventListener('submit', function(e) {
        const cards = document.querySelectorAll('#js-directions-list .pwa-dir-card');
        const result = [];
        cards.forEach(card => result.push(collectDir(card)));
        const noPhotoWay = result.find(d => !d.photo_allow_camera && !d.photo_allow_gallery);
        if (noPhotoWay) {
            e.preventDefault();
            alert('Направление «' + noPhotoWay.name + '»: выберите хотя бы один способ добавить фото — «Сделать фото» или «Выбрать из галереи».');
            return;
        }
        document.getElementById('pwa_directions_json').value = JSON.stringify(result);
    });

    renderAll();
})();
</script>
</td></tr>

<?php
// ─── ТАБ: Поля карточек (Компания / Контакт — глобальные) ─────────────────
$tabControl->BeginNextTab();
?>
<tr>
    <td><label for="company_fields">Поля Компании</label></td>
    <td>
        <div class="pwa-sel-wrap">
            <input type="text" class="pwa-sel-search" placeholder="Поиск поля…" autocomplete="off"
                oninput="filterSelect(this, document.getElementById('company_fields'))">
            <select name="company_fields[]" id="company_fields" multiple size="10" style="width:100%;max-width:500px">
                <?php foreach ($ufFieldsCompany as $val => $lbl): ?>
                    <option value="<?= htmlspecialchars($val) ?>"<?= in_array($val, $companyFieldsSelected) ? ' selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <br><small>Поля компании, видимые в карточке (Ctrl+клик — множественный выбор)</small>
    </td>
</tr>
<tr>
    <td><label for="contact_fields">Поля Контакта</label></td>
    <td>
        <div class="pwa-sel-wrap">
            <input type="text" class="pwa-sel-search" placeholder="Поиск поля…" autocomplete="off"
                oninput="filterSelect(this, document.getElementById('contact_fields'))">
            <select name="contact_fields[]" id="contact_fields" multiple size="10" style="width:100%;max-width:500px">
                <?php foreach ($ufFieldsContact as $val => $lbl): ?>
                    <option value="<?= htmlspecialchars($val) ?>"<?= in_array($val, $contactFieldsSelected) ? ' selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <br><small>Поля контакта, видимые в карточке (Ctrl+клик — множественный выбор)</small>
    </td>
</tr>

<?php
// ─── ТАБ: Инфоповоды ───────────────────────────────────────────────────────
$tabControl->BeginNextTab();
?>
<tr><td colspan="2"><p style="color:#888;margin:8px 0">
    Настройки формы «Результаты по инфоповодам» в PWA. Значения по умолчанию соответствуют текущей
    конфигурации портала — <b>если всё работает, менять ничего не нужно</b>.<br>
    После смены HL-блока сохраните настройки — списки его полей для маппинга обновятся.
</p></td></tr>

<tr><td colspan="2"><b>Справочники</b></td></tr>
<tr>
    <td><label for="infopovod_statuses_iblock_id">Инфоблок статусов завершения</label></td>
    <td><?= pwaSel('infopovod_statuses_iblock_id', $allIblocks, (int)$ipValues['infopovod_statuses_iblock_id']) ?>
    <br><small>Элементы со свойствами TYPE_INFO, STATUS, COMMENT, PLACEHOLDER_TEXT, ADD_DATE, FIO, PHONE, PAYMENT_TYPE, LAUNCH_BP</small></td>
</tr>
<tr>
    <td><label for="infopovod_products_iblock_id">Инфоблок продуктов</label></td>
    <td><?= pwaSel('infopovod_products_iblock_id', $allIblocks, (int)$ipValues['infopovod_products_iblock_id']) ?>
    <br><small>Продукты, на которые ссылается свойство PRODUCT инфоповода</small></td>
</tr>
<tr>
    <td><label for="infopovod_hlblock_id">HL-блок результатов</label></td>
    <td><?= pwaSel('infopovod_hlblock_id', $allHlBlocks, (int)$ipValues['infopovod_hlblock_id']) ?>
    <br><small>Highload-блок «Результаты касаний с Партнером»</small></td>
</tr>
<tr>
    <td><label for="infopovod_deal_field">Поле сделки с инфоповодами</label></td>
    <td><?= pwaSel('infopovod_deal_field', $ufFieldsDeal, $ipValues['infopovod_deal_field']) ?>
    <br><small>Множественное UF-поле сделки со ссылками на элементы ИБ инфоповодов</small></td>
</tr>

<tr><td colspan="2"><hr><b>Служебные ID</b> <span style="font-weight:normal;color:#888;font-size:12px">— менять только если менялись свойства инфоблоков</span></td></tr>
<tr>
    <td><label for="infopovod_type_property_id">ID свойства TYPE_INFO (ИБ инфоповодов)</label></td>
    <td><input type="text" name="infopovod_type_property_id" id="infopovod_type_property_id" size="10"
        value="<?= htmlspecialchars($ipValues['infopovod_type_property_id']) ?>"></td>
</tr>
<tr>
    <td><label for="infopovod_status_enum_success">Enum-ID STATUS «Успех»</label></td>
    <td><input type="text" name="infopovod_status_enum_success" id="infopovod_status_enum_success" size="10"
        value="<?= htmlspecialchars($ipValues['infopovod_status_enum_success']) ?>"></td>
</tr>
<tr>
    <td><label for="infopovod_status_enum_error">Enum-ID STATUS «Неуспех»</label></td>
    <td><input type="text" name="infopovod_status_enum_error" id="infopovod_status_enum_error" size="10"
        value="<?= htmlspecialchars($ipValues['infopovod_status_enum_error']) ?>"></td>
</tr>
<tr>
    <td><label for="infopovod_status_enum_potential">Enum-ID STATUS «Потенциал»</label></td>
    <td><input type="text" name="infopovod_status_enum_potential" id="infopovod_status_enum_potential" size="10"
        value="<?= htmlspecialchars($ipValues['infopovod_status_enum_potential']) ?>"></td>
</tr>
<tr>
    <td><label for="infopovod_comment_enum_yes">Enum-ID COMMENT «Да» (комментарий обязателен)</label></td>
    <td><input type="text" name="infopovod_comment_enum_yes" id="infopovod_comment_enum_yes" size="10"
        value="<?= htmlspecialchars($ipValues['infopovod_comment_enum_yes']) ?>"></td>
</tr>

<tr><td colspan="2"><hr><b>Маппинг динамических полей → поля HL-блока</b>
    <span style="font-weight:normal;color:#888;font-size:12px">— куда сохраняются значения полей формы</span></td></tr>
<tr>
    <td><label for="infopovod_hl_field_next_comm_date">«Дата следующей коммуникации» (ADD_DATE)</label></td>
    <td><?= pwaSel('infopovod_hl_field_next_comm_date', $ufFieldsHl, $ipValues['infopovod_hl_field_next_comm_date']) ?></td>
</tr>
<tr>
    <td><label for="infopovod_hl_field_fio">«ФИО» (FIO)</label></td>
    <td><?= pwaSel('infopovod_hl_field_fio', $ufFieldsHl, $ipValues['infopovod_hl_field_fio']) ?></td>
</tr>
<tr>
    <td><label for="infopovod_hl_field_phone">«Номер телефона» (PHONE)</label></td>
    <td><?= pwaSel('infopovod_hl_field_phone', $ufFieldsHl, $ipValues['infopovod_hl_field_phone']) ?></td>
</tr>
<tr>
    <td><label for="infopovod_hl_field_payment_type">«Форма оплаты» (PAYMENT_TYPE)</label></td>
    <td><?= pwaSel('infopovod_hl_field_payment_type', $ufFieldsHl, $ipValues['infopovod_hl_field_payment_type']) ?></td>
</tr>
<tr>
    <td><label for="infopovod_hl_field_product">«Продукт» (LAUNCH_BP)</label></td>
    <td><?= pwaSel('infopovod_hl_field_product', $ufFieldsHl, $ipValues['infopovod_hl_field_product']) ?></td>
</tr>

<tr><td colspan="2"><hr><b>Форма оплаты</b></td></tr>
<tr>
    <td><label for="infopovod_payment_types">Варианты «Формы оплаты»</label></td>
    <td>
        <textarea name="infopovod_payment_types" id="infopovod_payment_types" rows="6" cols="50"
            placeholder="Бесплатно=2875&#10;За покупку товара=2876"><?= htmlspecialchars($ipValues['infopovod_payment_types']) ?></textarea>
        <br><small>По одному варианту на строку, формат: <b>Название=ID</b>. Пользователь в PWA видит название,
        в HL-блок уходит ID. Если список пуст — поле в PWA выводится как текстовое.</small>
    </td>
</tr>

<?php
// ─── ТАБ: Доступ ───────────────────────────────────────────────────────────
$tabControl->BeginNextTab();
?>
<tr>
    <td colspan="2"><p style="color:#888">
        <b>Глобальный доступ к PWA</b><br>
        Пустой список — приложение доступно всем активным сотрудникам.<br>
        Доступ к конкретным направлениям настраивается в каждом направлении отдельно.
    </p></td>
</tr>
<tr>
    <td><label for="pwa_allowed_users">Сотрудники с доступом</label></td>
    <td>
        <div class="pwa-sel-wrap">
            <input type="text" class="pwa-sel-search" placeholder="Поиск сотрудника…" autocomplete="off"
                oninput="filterSelect(this, document.getElementById('pwa_allowed_users'))">
            <?= pwaSel('pwa_allowed_users', $activeUsers, $pwaAllowedUsers, true) ?>
        </div>
        <br><small>Пусто = доступ для всех. Ctrl+клик — множественный выбор.</small>
    </td>
</tr>

<?php
// ─── ТАБ: Android-приложение (ТЗ № 20) ────────────────────────────────────
$tabControl->BeginNextTab();
require_once __DIR__ . '/lib/helpers/app.php';
$appOpt = fn(string $k, string $d = '') => Option::get($moduleId, $k, $d);
$appSet = pwaAppSettings($moduleId);
$appFcm = pwaAppFcmAccount($moduleId);
$appRobot = pwaAppRobotInstalled();
$appDayNames = [1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс'];
?>
<input type="hidden" name="app_settings_tab" value="Y">
<input type="hidden" name="app_action" id="app_action" value="">
<?php if (!empty($_GET['app_msg'])): ?>
<tr><td colspan="2">
    <div class="adm-info-message-wrap"><div class="adm-info-message"><?= nl2br(htmlspecialcharsbx($_GET['app_msg'])) ?></div></div>
</td></tr>
<?php endif; ?>

<tr class="heading"><td colspan="2">Вход через Битрикс24</td></tr>
<tr><td colspan="2" style="color:#888">Код входа меняется на токен на сервере портала: ключ приложения в телефоне не хранится.
    Если поля пустые — используются «oauth_client_id / oauth_client_secret» модуля.</td></tr>
<tr>
    <td width="40%"><label for="app_oauth_client_id">Код приложения (client_id)</label></td>
    <td><input type="text" name="app_oauth_client_id" id="app_oauth_client_id" size="50" value="<?= htmlspecialcharsbx($appOpt('app_oauth_client_id')) ?>" placeholder="local.xxxxxxxx.xxxxxxxx"></td>
</tr>
<tr>
    <td><label for="app_oauth_client_secret">Ключ приложения (client_secret)</label></td>
    <td><input type="password" name="app_oauth_client_secret" id="app_oauth_client_secret" size="50" value="" autocomplete="new-password"
        placeholder="<?= $appOpt('app_oauth_client_secret') !== '' ? 'сохранён — оставьте пустым, чтобы не менять' : '' ?>"></td>
</tr>

<tr class="heading"><td colspan="2">Геозоны: автоматический чекин и чекаут</td></tr>
<tr>
    <td><label for="app_geo_enabled">Отслеживание</label></td>
    <td><input type="checkbox" name="app_geo_enabled" id="app_geo_enabled" value="Y" <?= $appSet['geo_enabled'] ? 'checked' : '' ?>> включено</td>
</tr>
<tr>
    <td><label for="app_geo_radius">Радиус геозоны, м</label></td>
    <td><input type="number" name="app_geo_radius" id="app_geo_radius" min="50" max="500" step="10" value="<?= (int)$appSet['geo_radius'] ?>"> <small>от 50 до 500</small></td>
</tr>
<tr>
    <td>Рабочие дни</td>
    <td><?php foreach ($appDayNames as $n => $name): ?>
        <label style="margin-right:8px"><input type="checkbox" name="app_work_days[]" value="<?= $n ?>" <?= in_array($n, $appSet['work_days'], true) ? 'checked' : '' ?>> <?= $name ?></label>
    <?php endforeach; ?></td>
</tr>
<tr>
    <td>Рабочее время</td>
    <td>с <input type="time" name="app_work_from" value="<?= htmlspecialcharsbx($appSet['work_from']) ?>">
        до <input type="time" name="app_work_to" value="<?= htmlspecialcharsbx($appSet['work_to']) ?>">
        <br><small>Вне рабочего времени приложение местоположение в фоне не отслеживает</small></td>
</tr>

<tr class="heading"><td colspan="2">Поля для данных приложения</td></tr>
<tr><td>Сделка: «Время прихода»</td><td><?= pwaSel('app_field_arrival', $ufFieldsDeal, $appSet['field_arrival']) ?></td></tr>
<tr><td>Сделка: «Время ухода»</td><td><?= pwaSel('app_field_departure', $ufFieldsDeal, $appSet['field_departure']) ?></td></tr>
<tr><td>Сделка: «Длительность визита, мин»</td><td><?= pwaSel('app_field_duration', $ufFieldsDeal, $appSet['field_duration']) ?></td></tr>
<tr><td>Сделка: результат Wi-Fi-сверки</td><td><?= pwaSel('app_field_wifi', $ufFieldsDeal, $appSet['field_wifi']) ?></td></tr>
<tr><td>Компания: Wi-Fi-отпечаток точки</td><td><?= pwaSel('app_field_wifi_fp', $ufFieldsCompany, $appSet['field_wifi_fp']) ?>
    <br><small>Отпечаток хранится в модуле; поле компании — его читаемая копия</small></td></tr>
<tr><td></td><td><button type="submit" class="adm-btn" onclick="document.getElementById('app_action').value='create_fields'">Создать недостающие поля автоматически</button>
    <br><small>Создаёт поля только для пустых пунктов выше и сразу выбирает их</small></td></tr>

<tr class="heading"><td colspan="2">Push-уведомления (Firebase Cloud Messaging)</td></tr>
<tr>
    <td><label for="app_fcm_service_account">Ключ сервисного аккаунта Firebase (JSON)</label></td>
    <td>
        <?php if ($appFcm): ?>
            <div style="color:#3a7d0a;margin-bottom:4px">Ключ загружен: проект <b><?= htmlspecialcharsbx($appFcm['project_id']) ?></b>, <?= htmlspecialcharsbx($appFcm['client_email']) ?></div>
        <?php endif; ?>
        <textarea name="app_fcm_service_account" id="app_fcm_service_account" rows="4" cols="60"
            placeholder="<?= $appFcm ? 'Оставьте пустым, чтобы не менять' : 'Firebase → Настройки проекта → Сервисные аккаунты → Создать закрытый ключ; вставьте содержимое файла' ?>"></textarea>
    </td>
</tr>
<tr>
    <td>Робот «Отправить push в приложение»</td>
    <td>
        <?= $appRobot ? '<span style="color:#3a7d0a">Установлен</span>' : '<span style="color:#c00">Не установлен или устарел</span>' ?>
        <button type="submit" class="adm-btn" style="margin-left:8px" onclick="document.getElementById('app_action').value='install_robot'"><?= $appRobot ? 'Переустановить' : 'Установить' ?></button>
        <br><small>Для сделок, лидов, контактов, компаний, смарт-процессов, предложений и новых счетов. Время отправки задаётся в автоматизации CRM.</small>
    </td>
</tr>
<tr>
    <td>Проверка</td>
    <td><button type="submit" class="adm-btn" onclick="document.getElementById('app_action').value='test_push'">Отправить тестовый push себе</button>
        <br><small>Придёт на телефоны, где вы вошли в приложение под своим аккаунтом</small></td>
</tr>

<tr class="heading"><td colspan="2">Установка и обновление</td></tr>
<tr><td colspan="2" style="color:#888">Приложение при запуске сверяется с этими данными и предлагает обновиться.
    Интерфейс (веб-часть) обновляется без переустановки, если указан архив интерфейса.</td></tr>
<tr><td>Номер версии APK (versionCode)</td><td><input type="number" name="app_version_code" min="0" value="<?= (int)$appOpt('app_version_code', '0') ?>"></td></tr>
<tr><td>Название версии</td><td><input type="text" name="app_version_name" size="20" value="<?= htmlspecialcharsbx($appOpt('app_version_name')) ?>" placeholder="1.2.0"></td></tr>
<tr><td>Ссылка на APK</td><td><input type="text" name="app_apk_url" size="70" value="<?= htmlspecialcharsbx($appOpt('app_apk_url')) ?>" placeholder="https://…/RocadaMed.apk"></td></tr>
<tr><td>Что нового</td><td><textarea name="app_version_notes" rows="3" cols="60"><?= htmlspecialcharsbx($appOpt('app_version_notes')) ?></textarea></td></tr>
<tr><td>Версия интерфейса</td><td><input type="text" name="app_web_version" size="20" value="<?= htmlspecialcharsbx($appOpt('app_web_version')) ?>" placeholder="202612171532"><br><small>Только цифры — номер, который напечатал <code>npm run bundle:web</code></small></td></tr>
<tr><td>Ссылка на архив интерфейса (zip)</td><td><input type="text" name="app_web_url" size="70" value="<?= htmlspecialcharsbx($appOpt('app_web_url')) ?>" placeholder="https://…/rocadamed-web.zip"></td></tr>
<tr><td>Минимальный versionCode для этого интерфейса</td><td><input type="number" name="app_web_min_native" min="0" value="<?= (int)$appOpt('app_web_min_native', '0') ?>">
    <br><small>Телефоны со старой версией APK получат предложение обновить приложение</small></td></tr>

<tr class="heading"><td colspan="2">Журнал ошибок и событий</td></tr>
<tr><td>Хранить на сервере, дней</td><td><input type="number" name="app_log_days" min="1" max="3650" value="<?= (int)$appSet['log_days'] ?>"></td></tr>
<tr>
    <td>Выгрузка</td>
    <td>
        с <input type="date" id="app_log_from" value="<?= date('Y-m-d', strtotime('-7 days')) ?>">
        по <input type="date" id="app_log_to" value="<?= date('Y-m-d') ?>">
        <select id="app_log_user"><option value="">Все сотрудники</option>
            <?php foreach ($activeUsers as $uid => $uname): ?><option value="<?= (int)$uid ?>"><?= htmlspecialcharsbx($uname) ?></option><?php endforeach; ?>
        </select>
        <button type="button" class="adm-btn" onclick="location.href='<?= $APPLICATION->GetCurPage() ?>?mid=<?= urlencode($moduleId) ?>&lang=<?= LANGUAGE_ID ?>&<?= bitrix_sessid_get() ?>&app_log_export=Y&from='+document.getElementById('app_log_from').value+'&to='+document.getElementById('app_log_to').value+'&user='+document.getElementById('app_log_user').value">Скачать CSV</button>
    </td>
</tr>

<?php
$tabControl->Buttons([
    'btnSave'  => true,
    'btnApply' => true,
    'btnReset' => true,
]);
$tabControl->End();
?>
<?= bitrix_sessid_post() ?>
</form>
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php'; ?>
