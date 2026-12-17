<?php
/**
 * Android-приложение RocadaMed: общие функции (ТЗ № 20)
 * rocada.visits / lib/helpers/app.php
 *
 * Настройки приложения, хранилища (HL-блоки, создаются сами при первом обращении),
 * Журнал, Wi-Fi-отпечатки, push (Firebase Cloud Messaging).
 *
 * Файл подключается только маршрутами api/app/*, страницей настроек модуля
 * и роботом «Отправить push в приложение». Работу PWA он не затрагивает.
 */

use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime as BxDateTime;
use Bitrix\Highloadblock\HighloadBlockTable;

const PWA_APP_MODULE = 'rocada.visits';

// ── Настройки ────────────────────────────────────────────────────────────────

/** Настройки приложения с умолчаниями ТЗ */
function pwaAppSettings(string $mid = PWA_APP_MODULE): array
{
    $days = array_values(array_filter(array_map('intval', explode(',', Option::get($mid, 'app_work_days', '1,2,3,4,5')))));
    return [
        'geo_enabled'   => Option::get($mid, 'app_geo_enabled', 'N') === 'Y',
        'geo_radius'    => max(50, min(500, (int)Option::get($mid, 'app_geo_radius', '150') ?: 150)),
        'work_days'     => $days ?: [1, 2, 3, 4, 5],
        'work_from'     => pwaAppTime(Option::get($mid, 'app_work_from', '08:00'), '08:00'),
        'work_to'       => pwaAppTime(Option::get($mid, 'app_work_to', '20:00'), '20:00'),
        'field_arrival'   => Option::get($mid, 'app_field_arrival', ''),
        'field_departure' => Option::get($mid, 'app_field_departure', ''),
        'field_duration'  => Option::get($mid, 'app_field_duration', ''),
        'field_wifi'      => Option::get($mid, 'app_field_wifi', ''),
        'field_wifi_fp'   => Option::get($mid, 'app_field_wifi_fp', ''),
        'log_days'      => max(1, (int)Option::get($mid, 'app_log_days', '90') ?: 90),
    ];
}

function pwaAppTime($value, string $default): string
{
    return preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', trim((string)$value)) ? str_pad(trim((string)$value), 5, '0', STR_PAD_LEFT) : $default;
}

/** Сведения о текущей версии приложения (для автообновления) */
function pwaAppVersionInfo(string $mid = PWA_APP_MODULE): array
{
    return [
        'version_code' => (int)Option::get($mid, 'app_version_code', '0'),
        'version_name' => Option::get($mid, 'app_version_name', ''),
        'apk_url'      => Option::get($mid, 'app_apk_url', ''),
        'notes'        => Option::get($mid, 'app_version_notes', ''),
        'web' => [
            'version'    => Option::get($mid, 'app_web_version', ''),
            'url'        => Option::get($mid, 'app_web_url', ''),
            'min_native' => (int)Option::get($mid, 'app_web_min_native', '0'),
        ],
    ];
}

// ── HL-блоки приложения ──────────────────────────────────────────────────────

const PWA_APP_HL = [
    'RocadaAppLog' => [
        'table'  => 'rocada_app_log',
        'fields' => [
            'UF_TS'      => ['datetime', 'Время события'],
            'UF_RECEIVED'=> ['datetime', 'Получено сервером'],
            'UF_USER'    => ['integer', 'Сотрудник'],
            'UF_LEVEL'   => ['string', 'Уровень'],
            'UF_TYPE'    => ['string', 'Тип'],
            'UF_MESSAGE' => ['string', 'Сообщение'],
            'UF_DATA'    => ['string', 'Данные'],
            'UF_DEAL'    => ['integer', 'Сделка'],
            'UF_APP'     => ['string', 'Версия приложения'],
            'UF_DEVICE'  => ['string', 'Телефон'],
            'UF_ANDROID' => ['string', 'Android'],
        ],
    ],
    'RocadaAppDevice' => [
        'table'  => 'rocada_app_device',
        'fields' => [
            'UF_USER'    => ['integer', 'Сотрудник'],
            'UF_TOKEN'   => ['string', 'Токен push'],
            'UF_PLATFORM'=> ['string', 'Сервис push'],
            'UF_APP'     => ['string', 'Версия приложения'],
            'UF_DEVICE'  => ['string', 'Телефон'],
            'UF_UPDATED' => ['datetime', 'Обновлено'],
        ],
    ],
    'RocadaAppWifi' => [
        'table'  => 'rocada_app_wifi',
        'fields' => [
            'UF_COMPANY' => ['integer', 'Компания'],
            'UF_BSSID'   => ['string', 'BSSID'],
            'UF_SSID'    => ['string', 'Имя сети'],
            'UF_FIRST'   => ['datetime', 'Впервые'],
            'UF_LAST'    => ['datetime', 'Последний раз'],
            'UF_HITS'    => ['integer', 'Подтверждений'],
        ],
    ],
];

/**
 * Класс данных HL-блока приложения. Блок и поля создаются при первом обращении.
 * @return string|\Bitrix\Main\ORM\Data\DataManager
 */
function pwaAppHl(string $name): string
{
    static $cache = [];
    if (isset($cache[$name])) {
        return $cache[$name];
    }
    Loader::includeModule('highloadblock');
    $def = PWA_APP_HL[$name];

    $hl = HighloadBlockTable::getList(['filter' => ['=NAME' => $name]])->fetch();
    if (!$hl) {
        $res = HighloadBlockTable::add(['NAME' => $name, 'TABLE_NAME' => $def['table']]);
        if (!$res->isSuccess()) {
            throw new \RuntimeException('HL-блок ' . $name . ': ' . implode(', ', $res->getErrorMessages()));
        }
        $hl = HighloadBlockTable::getById($res->getId())->fetch();
    }

    // Недостающие поля (в том числе добавленные в новых версиях модуля)
    $entityId = 'HLBLOCK_' . $hl['ID'];
    $existing = [];
    $rs = \CUserTypeEntity::GetList([], ['ENTITY_ID' => $entityId]);
    while ($f = $rs->Fetch()) {
        $existing[$f['FIELD_NAME']] = true;
    }
    foreach ($def['fields'] as $code => [$type, $label]) {
        if (isset($existing[$code])) continue;
        (new \CUserTypeEntity())->Add([
            'ENTITY_ID'       => $entityId,
            'FIELD_NAME'      => $code,
            'USER_TYPE_ID'    => $type,
            'XML_ID'          => $code,
            'MULTIPLE'        => 'N',
            'MANDATORY'       => 'N',
            'SHOW_FILTER'     => 'I',
            'EDIT_FORM_LABEL' => ['ru' => $label],
            'LIST_COLUMN_LABEL' => ['ru' => $label],
            'LIST_FILTER_LABEL' => ['ru' => $label],
        ]);
    }

    $entity = HighloadBlockTable::compileEntity($hl);
    return $cache[$name] = $entity->getDataClass();
}

// ── Ключи повторной отправки ─────────────────────────────────────────────────

function pwaAppUidSeen(string $option, string $uid, int $dealId, string $mid = PWA_APP_MODULE): bool
{
    $store = json_decode((string)Option::get($mid, $option, ''), true);
    $entry = is_array($store) ? ($store[$uid] ?? null) : null;
    return is_array($entry) && (int)($entry[0] ?? 0) === $dealId;
}

function pwaAppUidRemember(string $option, string $uid, int $dealId, string $mid = PWA_APP_MODULE): void
{
    $store = json_decode((string)Option::get($mid, $option, ''), true);
    $store = is_array($store) ? $store : [];
    $now   = time();
    foreach ($store as $k => $entry) {
        if (!is_array($entry) || (int)($entry[1] ?? 0) < $now - 7 * 86400) {
            unset($store[$k]);
        }
    }
    $store[$uid] = [$dealId, $now];
    if (count($store) > 1500) {
        $store = array_slice($store, -1500, null, true);
    }
    Option::set($mid, $option, json_encode($store));
}

function pwaAppValidUid($value): string
{
    return preg_match('/^[A-Za-z0-9-]{8,64}$/', (string)$value) ? (string)$value : '';
}

// ── Журнал ───────────────────────────────────────────────────────────────────

/** Ключи данных, которые в Журнал не попадают (п. 4.3 ТЗ) */
const PWA_APP_LOG_DENY = ['token', 'access_token', 'refresh_token', 'auth', 'authorization', 'photo', 'file', 'files', 'comment', 'comments', 'data_base64', 'password', 'client_secret'];

function pwaAppLogClean($data, int $depth = 0)
{
    if (!is_array($data)) {
        return is_string($data) ? mb_substr($data, 0, 2000) : $data;
    }
    if ($depth > 4) return '…';
    $out = [];
    foreach ($data as $k => $v) {
        if (is_string($k) && in_array(mb_strtolower($k), PWA_APP_LOG_DENY, true)) continue;
        $out[$k] = pwaAppLogClean($v, $depth + 1);
    }
    return $out;
}

/**
 * Запись в Журнал.
 * $entry: ts (ISO/unix), level (info|warn|error), type, message, data (array), deal_id
 * $app:   version, device, android
 */
function pwaAppLogWrite(int $userId, array $entry, array $app = []): void
{
    $cls = pwaAppHl('RocadaAppLog');
    $ts  = $entry['ts'] ?? null;
    $tsInt = is_numeric($ts) ? (int)($ts > 1e11 ? $ts / 1000 : $ts) : (is_string($ts) ? strtotime($ts) : false);
    if (!$tsInt || $tsInt > time() + 600 || $tsInt < time() - 30 * 86400) {
        $tsInt = time();
    }
    $level = in_array($entry['level'] ?? '', ['info', 'warn', 'error'], true) ? $entry['level'] : 'info';
    $data  = pwaAppLogClean(is_array($entry['data'] ?? null) ? $entry['data'] : []);

    $cls::add([
        'UF_TS'       => BxDateTime::createFromTimestamp($tsInt),
        'UF_RECEIVED' => new BxDateTime(),
        'UF_USER'     => $userId,
        'UF_LEVEL'    => $level,
        'UF_TYPE'     => mb_substr(preg_replace('/[^\w.\-]/u', '', (string)($entry['type'] ?? 'app')), 0, 60) ?: 'app',
        'UF_MESSAGE'  => mb_substr(trim((string)($entry['message'] ?? '')), 0, 1000),
        'UF_DATA'     => $data ? mb_substr(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 8000) : '',
        'UF_DEAL'     => (int)($entry['deal_id'] ?? 0),
        'UF_APP'      => mb_substr((string)($app['version'] ?? ''), 0, 40),
        'UF_DEVICE'   => mb_substr((string)($app['device'] ?? ''), 0, 120),
        'UF_ANDROID'  => mb_substr((string)($app['android'] ?? ''), 0, 40),
    ]);
}

/** Удаление старых записей Журнала — не чаще раза в час, порциями */
function pwaAppLogCleanup(string $mid = PWA_APP_MODULE): void
{
    $last = (int)Option::get($mid, 'app_log_cleanup_at', '0');
    if (time() - $last < 3600) return;
    Option::set($mid, 'app_log_cleanup_at', (string)time());

    $cls    = pwaAppHl('RocadaAppLog');
    $border = BxDateTime::createFromTimestamp(time() - pwaAppSettings($mid)['log_days'] * 86400);
    $rows   = $cls::getList(['filter' => ['<UF_RECEIVED' => $border], 'select' => ['ID'], 'limit' => 2000]);
    while ($r = $rows->fetch()) {
        $cls::delete($r['ID']);
    }
}

// ── Wi-Fi-отпечаток ──────────────────────────────────────────────────────────

const PWA_APP_WIFI_CONFIRMED = 'Wi-Fi подтверждён';
const PWA_APP_WIFI_MISMATCH  = 'Wi-Fi не совпал';
const PWA_APP_WIFI_NO_DATA   = 'нет данных';
const PWA_APP_WIFI_FIRST     = 'Wi-Fi: отпечаток сохранён (первый визит)';

/** Нормализация списка сетей из приложения: [{bssid, ssid, level}] */
function pwaAppWifiNormalize($networks): array
{
    $out = [];
    foreach ((array)$networks as $n) {
        $bssid = strtolower(trim((string)($n['bssid'] ?? '')));
        if (!preg_match('/^([0-9a-f]{2}:){5}[0-9a-f]{2}$/', $bssid)) continue;
        // Заглушка Android без разрешения на геолокацию
        if ($bssid === '02:00:00:00:00:00' || $bssid === '00:00:00:00:00:00') continue;
        $out[$bssid] = [
            'bssid' => $bssid,
            'ssid'  => mb_substr(trim((string)($n['ssid'] ?? '')), 0, 64),
            'level' => (int)($n['level'] ?? -100),
        ];
    }
    // Самые сильные сети — ближе всего к точке
    uasort($out, fn($a, $b) => $b['level'] <=> $a['level']);
    return array_slice($out, 0, 40, true);
}

/**
 * Сверка сетей с отпечатком компании (п. 3.6 ТЗ).
 * @return array{result:string, matched:int, seen:int, known:int}
 */
function pwaAppWifiCheck(int $companyId, array $networks): array
{
    $networks = pwaAppWifiNormalize($networks);
    if (!$companyId || !$networks) {
        return ['result' => PWA_APP_WIFI_NO_DATA, 'matched' => 0, 'seen' => count($networks), 'known' => 0];
    }

    $cls   = pwaAppHl('RocadaAppWifi');
    $known = [];
    $rows  = $cls::getList(['filter' => ['=UF_COMPANY' => $companyId], 'select' => ['ID', 'UF_BSSID', 'UF_HITS']]);
    while ($r = $rows->fetch()) {
        $known[strtolower($r['UF_BSSID'])] = $r;
    }
    $now = new BxDateTime();

    $add = function (array $list) use ($cls, $companyId, $now) {
        foreach ($list as $n) {
            $cls::add([
                'UF_COMPANY' => $companyId, 'UF_BSSID' => $n['bssid'], 'UF_SSID' => $n['ssid'],
                'UF_FIRST' => $now, 'UF_LAST' => $now, 'UF_HITS' => 0,
            ]);
        }
    };

    // Первый визит: сохраняем отпечаток, сверять не с чем
    if (!$known) {
        $add(array_slice($networks, 0, 25, true));
        return ['result' => PWA_APP_WIFI_FIRST, 'matched' => 0, 'seen' => count($networks), 'known' => 0];
    }

    $matched = array_intersect_key($networks, $known);
    if (!$matched) {
        return ['result' => PWA_APP_WIFI_MISMATCH, 'matched' => 0, 'seen' => count($networks), 'known' => count($known)];
    }

    foreach ($matched as $bssid => $n) {
        $cls::update($known[$bssid]['ID'], ['UF_LAST' => $now, 'UF_HITS' => (int)$known[$bssid]['UF_HITS'] + 1, 'UF_SSID' => $n['ssid']]);
    }
    // Подтверждённый визит дополняет отпечаток новыми сетями (смена роутера не ломает сверку)
    $room = max(0, 100 - count($known));
    if ($room) {
        $add(array_slice(array_diff_key($networks, $known), 0, min(10, $room), true));
    }
    return ['result' => PWA_APP_WIFI_CONFIRMED, 'matched' => count($matched), 'seen' => count($networks), 'known' => count($known)];
}

/** Отпечаток компании текстом — для поля в карточке компании */
function pwaAppWifiFingerprintText(int $companyId): string
{
    $cls  = pwaAppHl('RocadaAppWifi');
    $rows = $cls::getList([
        'filter' => ['=UF_COMPANY' => $companyId],
        'select' => ['UF_BSSID', 'UF_SSID', 'UF_HITS'],
        'order'  => ['UF_HITS' => 'DESC', 'ID' => 'ASC'],
        'limit'  => 100,
    ]);
    $lines = [];
    while ($r = $rows->fetch()) {
        $lines[] = ($r['UF_SSID'] !== '' ? $r['UF_SSID'] : '(скрытая сеть)') . ' — ' . $r['UF_BSSID'];
    }
    return implode("\n", $lines);
}

/** Приоритет результатов: подтверждение не затирается более слабым результатом */
function pwaAppWifiRank(string $result): int
{
    return [PWA_APP_WIFI_CONFIRMED => 4, PWA_APP_WIFI_FIRST => 3, PWA_APP_WIFI_MISMATCH => 2, PWA_APP_WIFI_NO_DATA => 1][$result] ?? 0;
}

// ── Push: Firebase Cloud Messaging (HTTP v1) ─────────────────────────────────

function pwaAppFcmAccount(string $mid = PWA_APP_MODULE): ?array
{
    $acc = json_decode((string)Option::get($mid, 'app_fcm_service_account', ''), true);
    if (!is_array($acc) || empty($acc['project_id']) || empty($acc['client_email']) || empty($acc['private_key'])) {
        return null;
    }
    return $acc;
}

function pwaAppB64Url(string $s): string
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

/** OAuth-токен Google для FCM (кешируется в настройках на ~55 минут) */
function pwaAppFcmAccessToken(array $acc, string $mid = PWA_APP_MODULE): string
{
    $cached = json_decode((string)Option::get($mid, 'app_fcm_token_cache', ''), true);
    if (is_array($cached) && ($cached['exp'] ?? 0) > time() + 120 && ($cached['email'] ?? '') === $acc['client_email']) {
        return $cached['token'];
    }

    $now    = time();
    $header = pwaAppB64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = pwaAppB64Url(json_encode([
        'iss'   => $acc['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud'   => $acc['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    ]));
    $signature = '';
    if (!openssl_sign("$header.$claims", $signature, $acc['private_key'], 'sha256WithRSAEncryption')) {
        throw new \RuntimeException('FCM: не удалось подписать запрос ключом сервисного аккаунта');
    }
    $jwt = "$header.$claims." . pwaAppB64Url($signature);

    [$code, $resp] = pwaAppHttp('POST', $acc['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
        'Content-Type: application/x-www-form-urlencoded',
    ], http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]));
    $data = json_decode($resp, true);
    if ($code !== 200 || empty($data['access_token'])) {
        throw new \RuntimeException('FCM: Google не выдал токен (HTTP ' . $code . '): ' . mb_substr((string)$resp, 0, 300));
    }
    Option::set($mid, 'app_fcm_token_cache', json_encode([
        'token' => $data['access_token'], 'exp' => $now + (int)($data['expires_in'] ?? 3600) - 300, 'email' => $acc['client_email'],
    ]));
    return $data['access_token'];
}

/** @return array{0:int,1:string} HTTP-код и тело ответа */
function pwaAppHttp(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 15): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        throw new \RuntimeException('Нет связи с ' . parse_url($url, PHP_URL_HOST) . ': ' . $err);
    }
    return [$code, (string)$resp];
}

/**
 * Push сотрудникам на все их телефоны с приложением.
 * $data — что открыть по нажатию: ['open' => 'deal'|'today', 'deal_id' => 123]
 * @return array{sent:int, failed:int, devices:int, errors:string[]}
 */
function pwaAppPushSend(array $userIds, string $title, string $body, array $data = [], string $mid = PWA_APP_MODULE): array
{
    $result  = ['sent' => 0, 'failed' => 0, 'devices' => 0, 'errors' => []];
    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
    if (!$userIds) {
        $result['errors'][] = 'Нет получателей';
        return $result;
    }
    $acc = pwaAppFcmAccount($mid);
    if (!$acc) {
        $result['errors'][] = 'Push не настроен: в настройках модуля нет ключа Firebase';
        return $result;
    }

    $cls  = pwaAppHl('RocadaAppDevice');
    $rows = $cls::getList(['filter' => ['=UF_USER' => $userIds, '=UF_PLATFORM' => 'fcm'], 'select' => ['ID', 'UF_USER', 'UF_TOKEN']])->fetchAll();
    $result['devices'] = count($rows);
    if (!$rows) {
        $result['errors'][] = 'У сотрудников нет телефонов с приложением (или отключены уведомления)';
        return $result;
    }

    $token = pwaAppFcmAccessToken($acc, $mid);
    $url   = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($acc['project_id']) . '/messages:send';
    $strData = [];
    foreach ($data + ['title' => $title, 'body' => $body] as $k => $v) {
        $strData[(string)$k] = (string)$v;
    }

    foreach ($rows as $row) {
        $msg = ['message' => [
            'token'        => $row['UF_TOKEN'],
            'notification' => ['title' => mb_substr($title, 0, 200), 'body' => mb_substr($body, 0, 1000)],
            'data'         => $strData,
            'android'      => [
                'priority'     => 'HIGH',
                'notification' => ['channel_id' => 'push', 'sound' => 'default'],
            ],
        ]];
        try {
            [$code, $resp] = pwaAppHttp('POST', $url, [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json; charset=utf-8',
            ], json_encode($msg, JSON_UNESCAPED_UNICODE));
        } catch (\RuntimeException $e) {
            $result['failed']++;
            $result['errors'][] = $e->getMessage();
            continue;
        }
        if ($code === 200) {
            $result['sent']++;
            continue;
        }
        $result['failed']++;
        // Приложение удалено или токен устарел — телефон больше не числим
        if ($code === 404 || str_contains($resp, 'UNREGISTERED') || str_contains($resp, 'registration-token-not-registered')) {
            $cls::delete($row['ID']);
            $result['errors'][] = 'Сотрудник ' . $row['UF_USER'] . ': приложение удалено или переустановлено';
        } else {
            $result['errors'][] = 'FCM HTTP ' . $code . ': ' . mb_substr($resp, 0, 300);
        }
    }
    return $result;
}

// ── Поля сделки и компании ───────────────────────────────────────────────────

/**
 * Создаёт поля для данных приложения и записывает их в настройки (кнопка в настройках).
 * Уже выбранные поля не трогает.
 * @return string[] что сделано
 */
function pwaAppCreateFields(string $mid = PWA_APP_MODULE): array
{
    $plan = [
        'app_field_arrival'   => ['CRM_DEAL', 'UF_CRM_RV_ARRIVAL', 'datetime', 'Время прихода (приложение)'],
        'app_field_departure' => ['CRM_DEAL', 'UF_CRM_RV_DEPARTURE', 'datetime', 'Время ухода (приложение)'],
        'app_field_duration'  => ['CRM_DEAL', 'UF_CRM_RV_DURATION', 'integer', 'Длительность визита, мин'],
        'app_field_wifi'      => ['CRM_DEAL', 'UF_CRM_RV_WIFI', 'string', 'Результат Wi-Fi-сверки'],
        'app_field_wifi_fp'   => ['CRM_COMPANY', 'UF_CRM_RV_WIFI_FP', 'string', 'Wi-Fi-отпечаток точки'],
    ];
    $done = [];
    foreach ($plan as $option => [$entity, $code, $type, $label]) {
        if (Option::get($mid, $option, '') !== '') continue;
        $exists = \CUserTypeEntity::GetList([], ['ENTITY_ID' => $entity, 'FIELD_NAME' => $code])->Fetch();
        if (!$exists) {
            $id = (new \CUserTypeEntity())->Add([
                'ENTITY_ID'         => $entity,
                'FIELD_NAME'        => $code,
                'USER_TYPE_ID'      => $type,
                'XML_ID'            => $code,
                'MULTIPLE'          => 'N',
                'MANDATORY'         => 'N',
                'SHOW_FILTER'       => 'E',
                'SHOW_IN_LIST'      => 'Y',
                'EDIT_IN_LIST'      => 'N',
                'SETTINGS'          => $type === 'string' ? ['ROWS' => $code === 'UF_CRM_RV_WIFI_FP' ? 6 : 1] : [],
                'EDIT_FORM_LABEL'   => ['ru' => $label],
                'LIST_COLUMN_LABEL' => ['ru' => $label],
                'LIST_FILTER_LABEL' => ['ru' => $label],
            ]);
            if (!$id) {
                global $APPLICATION;
                $ex = $APPLICATION->GetException();
                $done[] = "Не удалось создать поле «{$label}»" . ($ex ? ': ' . $ex->GetString() : '');
                continue;
            }
            $done[] = "Создано поле «{$label}» ($code)";
        } else {
            $done[] = "Выбрано существующее поле «{$label}» ($code)";
        }
        Option::set($mid, $option, $code);
    }
    return $done ?: ['Все поля уже выбраны'];
}

// ── Робот «Отправить push в приложение» ─────────────────────────────────────

const PWA_APP_ROBOT_DIR = 'rocadavisitspush';

/** Куда ставится робот: /local/activities/custom/rocadavisitspush */
function pwaAppRobotTarget(): string
{
    return $_SERVER['DOCUMENT_ROOT'] . '/local/activities/custom/' . PWA_APP_ROBOT_DIR;
}

function pwaAppRobotSource(): string
{
    return dirname(__DIR__, 2) . '/install/activities/' . PWA_APP_ROBOT_DIR;
}

/** Файлы робота, включая .description.php (glob("*") скрытые файлы не видит) */
function pwaAppRobotFiles(string $dir): array
{
    $out = [];
    foreach (scandir($dir) ?: [] as $f) {
        if ($f !== '.' && $f !== '..' && is_file($dir . '/' . $f)) {
            $out[] = $dir . '/' . $f;
        }
    }
    return $out;
}

/** Установлен ли робот и совпадает ли с версией в модуле */
function pwaAppRobotInstalled(): bool
{
    $src = pwaAppRobotSource();
    $dst = pwaAppRobotTarget();
    foreach (pwaAppRobotFiles($src) as $file) {
        $target = $dst . '/' . basename($file);
        if (!is_file($target) || md5_file($target) !== md5_file($file)) {
            return false;
        }
    }
    return is_dir($dst);
}

/** Копирует робота в /local/activities/custom (без перезаписи чужих файлов) */
function pwaAppRobotInstall(): bool
{
    $src = pwaAppRobotSource();
    $dst = pwaAppRobotTarget();
    if (!is_dir($src)) return false;
    if (!is_dir($dst) && !mkdir($dst, defined('BX_DIR_PERMISSIONS') ? BX_DIR_PERMISSIONS : 0755, true) && !is_dir($dst)) {
        return false;
    }
    $ok = true;
    foreach (pwaAppRobotFiles($src) as $file) {
        $ok = copy($file, $dst . '/' . basename($file)) && $ok;
    }
    return $ok;
}
