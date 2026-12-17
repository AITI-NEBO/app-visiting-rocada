<?php
/**
 * Android-приложение RocadaMed (ТЗ № 20)
 * rocada.visits / lib/api/app.php
 *
 * POST /api/app/token       — обмен кода входа Битрикс24 на токен (секрет — только на сервере)
 * GET  /api/app/version     — текущая версия приложения и интерфейса (автообновление)
 * GET  /api/app/config      — настройки приложения: геозоны, рабочее время
 * GET  /api/app/geofences   — точки визитов на сегодня для геозон
 * POST /api/app/geo-event   — вход в геозону / выход из неё → приход, уход, длительность
 * POST /api/app/wifi        — Wi-Fi-сверка точки визита
 * POST /api/app/device      — регистрация телефона для push
 * POST /api/app/device-off  — телефон больше не получает push (выход из аккаунта)
 * POST /api/app/log         — записи Журнала
 *
 * Маршруты новые: существующие маршруты PWA не меняются.
 */

use Bitrix\Main\Config\Option;
use Bitrix\Main\Type\DateTime as BxDateTime;
use Bitrix\Crm\DealTable;

require_once __DIR__ . '/../helpers/app.php';

function handleApp(array $params): void
{
    $mid    = $params['moduleId'];
    $method = $params['method'];
    $action = $params['action'];

    // Без входа: обмен кода и проверка версии
    if ($action === 'token') {
        $method === 'POST' ? appToken($params['body'], $mid) : pwaSendError('Method Not Allowed', 405);
        return;
    }
    if ($action === 'version') {
        pwaSendJson(pwaAppVersionInfo($mid));
    }

    $userId = requireAuth();

    switch ($action) {
        case 'config':
            $s = pwaAppSettings($mid);
            pwaSendJson([
                'geo' => [
                    'enabled'   => $s['geo_enabled'],
                    'radius'    => $s['geo_radius'],
                    'work_days' => $s['work_days'],
                    'work_from' => $s['work_from'],
                    'work_to'   => $s['work_to'],
                ],
                'push'     => pwaAppFcmAccount($mid) !== null,
                'server_time' => date('c'),
            ]);
            break;

        case 'geofences':
            appGeofences($userId, $mid);
            break;

        case 'geo-event':
            $method === 'POST' ? appGeoEvent($userId, $params['body'], $mid) : pwaSendError('Method Not Allowed', 405);
            break;

        case 'wifi':
            $method === 'POST' ? appWifi($userId, $params['body'], $mid) : pwaSendError('Method Not Allowed', 405);
            break;

        case 'device':
            $method === 'POST' ? appDevice($userId, $params['body']) : pwaSendError('Method Not Allowed', 405);
            break;

        case 'device-off':
            $method === 'POST' ? appDeviceOff($userId, $params['body']) : pwaSendError('Method Not Allowed', 405);
            break;

        case 'log':
            $method === 'POST' ? appLog($userId, $params['body'], $mid) : pwaSendError('Method Not Allowed', 405);
            break;

        default:
            pwaSendError('Not Found', 404);
    }
}

// ── Вход ─────────────────────────────────────────────────────────────────────

/**
 * Код входа → access_token Битрикс24. Секрет приложения хранится в настройках модуля,
 * в Android-приложении его нет (п. 5.2 ТЗ). refresh_token не отдаём: по требованию
 * Заказчика после окончания срока токена сотрудник входит заново.
 */
function appToken(array $body, string $mid): void
{
    $code        = trim((string)($body['code'] ?? ''));
    $redirectUri = trim((string)($body['redirect_uri'] ?? ''));
    $clientId    = trim((string)($body['client_id'] ?? ''));
    if ($code === '') {
        pwaSendError('Нет кода входа', 422);
    }

    // Отдельное приложение Б24 для Android; если не задано — то же, что у PWA
    $appId     = Option::get($mid, 'app_oauth_client_id', '');
    $appSecret = Option::get($mid, 'app_oauth_client_secret', '');
    if ($appId === '' || $appSecret === '') {
        $appId     = Option::get($mid, 'oauth_client_id', '');
        $appSecret = Option::get($mid, 'oauth_client_secret', '');
    }
    if ($appId === '' || $appSecret === '') {
        pwaSendError('Вход не настроен: укажите код и ключ приложения Битрикс24 в настройках модуля (вкладка «Android-приложение»)', 500);
    }
    if ($clientId !== '' && $clientId !== $appId) {
        pwaSendError('Вход не настроен: код приложения в настройках модуля не совпадает с приложением на телефоне', 500);
    }

    $query = http_build_query([
        'grant_type'    => 'authorization_code',
        'client_id'     => $appId,
        'client_secret' => $appSecret,
        'code'          => $code,
        'redirect_uri'  => $redirectUri,
    ]);
    try {
        [$httpCode, $resp] = pwaAppHttp('GET', 'https://oauth.bitrix.info/oauth/token/?' . $query);
    } catch (\RuntimeException $e) {
        pwaSendError('Сервер не смог связаться с Битрикс24: ' . $e->getMessage(), 502);
    }
    $data = json_decode($resp, true);
    if (!is_array($data) || empty($data['access_token'])) {
        $err = is_array($data) ? ($data['error_description'] ?? $data['error'] ?? '') : '';
        pwaSendError('Битрикс24 не выдал доступ' . ($err ? ': ' . $err : " (HTTP $httpCode)"), 401);
    }

    pwaSendJson([
        'access_token' => $data['access_token'],
        'expires_in'   => (int)($data['expires_in'] ?? 3600),
        'user_id'      => (int)($data['user_id'] ?? 0),
    ]);
}

// ── Геозоны ──────────────────────────────────────────────────────────────────

/** Точки визитов на сегодня по всем направлениям сотрудника */
function appGeofences(int $userId, string $mid): void
{
    $s      = pwaAppSettings($mid);
    $points = [];
    foreach (getAllDirections($mid) as $dir) {
        $allowed = array_map('intval', $dir['allowed_users'] ?? []);
        if ($allowed && !in_array($userId, $allowed, true)) continue;
        $stages = array_values(array_filter($dir['stages_today'] ?? []));
        if (!$stages) continue;

        $filter = ['=ASSIGNED_BY_ID' => $userId, '@STAGE_ID' => $stages];
        $pipelines = array_values(array_filter(array_map('intval', $dir['pipelines'] ?? [])));
        if ($pipelines) {
            $filter['@CATEGORY_ID'] = $pipelines;
        }
        $latF = $dir['lat_field'] ?? '';
        $lngF = $dir['lng_field'] ?? '';
        $rows = DealTable::getList([
            'filter' => $filter,
            'select' => array_values(array_filter(['ID', 'TITLE', 'COMPANY_ID', 'UF_UNLOAD_DOCS', $latF, $lngF])),
            'limit'  => 100,
        ]);
        while ($d = $rows->fetch()) {
            $id = (int)$d['ID'];
            if (isset($points[$id])) continue;
            $pt = pwaGetUnloadPointCoords((int)($d['UF_UNLOAD_DOCS'] ?? 0));
            if (!$pt && $latF && $lngF && is_numeric($d[$latF] ?? null) && is_numeric($d[$lngF] ?? null)) {
                $pt = ['lat' => (float)$d[$latF], 'lng' => (float)$d[$lngF]];
            }
            // У точки нет координат — геозона не создаётся (Wi-Fi-сверка работает при итоге)
            if (!$pt || ($pt['lat'] == 0 && $pt['lng'] == 0)) continue;
            $points[$id] = [
                'deal_id'    => $id,
                'title'      => (string)$d['TITLE'],
                'company_id' => (int)$d['COMPANY_ID'],
                'lat'        => $pt['lat'],
                'lng'        => $pt['lng'],
                'radius'     => $s['geo_radius'],
            ];
        }
    }
    pwaSendJson([
        'enabled'   => $s['geo_enabled'],
        'radius'    => $s['geo_radius'],
        'work_days' => $s['work_days'],
        'work_from' => $s['work_from'],
        'work_to'   => $s['work_to'],
        'points'    => array_values($points),
    ]);
}

function appParseTime($value): int
{
    $ts = is_numeric($value) ? (int)($value > 1e11 ? $value / 1000 : $value) : (is_string($value) ? strtotime($value) : false);
    // Не в будущем (допуск 5 минут на расхождение часов) и не старше 3 суток
    if (!$ts || $ts > time() + 300 || $ts < time() - 3 * 86400) {
        return time();
    }
    return $ts;
}

function appDealTs($value): ?int
{
    if ($value instanceof \Bitrix\Main\Type\Date) {
        return $value->getTimestamp();
    }
    if (is_string($value) && trim($value) !== '') {
        $ts = MakeTimeStamp($value) ?: strtotime($value);
        return $ts ?: null;
    }
    return null;
}

/**
 * Вход в геозону / выход: первый приход и последний уход, длительность (п. 3.5 ТЗ).
 * Тело: client_uid, deal_id, type (enter|exit), at, lat, lng, accuracy, wifi[]
 */
function appGeoEvent(int $userId, array $body, string $mid): void
{
    $dealId = (int)($body['deal_id'] ?? 0);
    $type   = ($body['type'] ?? '') === 'exit' ? 'exit' : (($body['type'] ?? '') === 'enter' ? 'enter' : '');
    $uid    = pwaAppValidUid($body['client_uid'] ?? '');
    if ($dealId <= 0 || $type === '') {
        pwaSendError('deal_id и type (enter|exit) обязательны', 422);
    }

    $s = pwaAppSettings($mid);
    $select = array_values(array_filter(['ID', 'COMPANY_ID', $s['field_arrival'], $s['field_departure'], $s['field_wifi']]));
    $deal = DealTable::getList(['filter' => ['=ID' => $dealId, '=ASSIGNED_BY_ID' => $userId], 'select' => $select])->fetch();
    if (!$deal) {
        pwaSendError('Визит не найден или нет доступа', 404);
    }
    if ($uid !== '' && pwaAppUidSeen('app_geo_uids', $uid, $dealId, $mid)) {
        pwaSendJson(['duplicate' => true]);
    }

    $at     = appParseTime($body['at'] ?? null);
    $fields = [];
    $arrival   = $s['field_arrival'] ? appDealTs($deal[$s['field_arrival']] ?? null) : null;
    $departure = $s['field_departure'] ? appDealTs($deal[$s['field_departure']] ?? null) : null;

    if ($type === 'enter') {
        // Учитывается первый приход
        if ($s['field_arrival'] && (!$arrival || $at < $arrival)) {
            $fields[$s['field_arrival']] = date('c', $at); // REST принимает дату-время в ISO 8601
            $arrival = $at;
        }
    } else {
        // Учитывается последний уход
        if ($s['field_departure'] && (!$departure || $at > $departure)) {
            $fields[$s['field_departure']] = date('c', $at);
            $departure = $at;
        }
        if ($s['field_duration'] && $arrival && $departure && $departure >= $arrival) {
            $fields[$s['field_duration']] = (int)round(($departure - $arrival) / 60);
        }
    }

    // Wi-Fi-сверка при чекине
    $wifi = null;
    if (!empty($body['wifi']) || array_key_exists('wifi', $body)) {
        $wifi = pwaAppWifiCheck((int)$deal['COMPANY_ID'], (array)($body['wifi'] ?? []));
        appApplyWifi($deal, $wifi, $s, $fields);
    }

    if ($fields) {
        try {
            pwaUpdateDealViaRest($dealId, $fields);
        } catch (\RuntimeException $e) {
            pwaAppLogWrite($userId, ['level' => 'error', 'type' => 'geo.server', 'message' => 'Не удалось записать ' . ($type === 'enter' ? 'приход' : 'уход') . ': ' . $e->getMessage(), 'deal_id' => $dealId]);
            pwaSendError('Не удалось обновить сделку: ' . $e->getMessage(), 500);
        }
    }
    if ($wifi && $s['field_wifi_fp'] && $deal['COMPANY_ID']) {
        appUpdateCompanyFingerprint((int)$deal['COMPANY_ID'], $s['field_wifi_fp']);
    }
    if ($uid !== '') {
        pwaAppUidRemember('app_geo_uids', $uid, $dealId, $mid);
    }

    pwaAppLogWrite($userId, [
        'ts' => $at, 'type' => 'geo.' . $type, 'deal_id' => $dealId,
        'message' => ($type === 'enter' ? 'Вход в геозону' : 'Выход из геозоны') . ($fields ? '' : ' (сделка уже содержит более ранний приход / поздний уход)'),
        'data' => [
            'accuracy' => $body['accuracy'] ?? null,
            'distance' => $body['distance'] ?? null,
            'wifi'     => $wifi ? ['result' => $wifi['result'], 'networks' => $wifi['seen'], 'matched' => $wifi['matched']] : null,
        ],
    ], (array)($body['app'] ?? []));

    pwaSendJson([
        'arrival'   => $arrival ? date('c', $arrival) : null,
        'departure' => $departure ? date('c', $departure) : null,
        'duration'  => $fields[$s['field_duration']] ?? null,
        'wifi'      => $wifi['result'] ?? null,
    ]);
}

/** Результат Wi-Fi-сверки → поле сделки (более сильный результат не затирается) */
function appApplyWifi(array $deal, array $wifi, array $s, array &$fields): void
{
    if (!$s['field_wifi']) return;
    $current = (string)($deal[$s['field_wifi']] ?? '');
    if (pwaAppWifiRank($wifi['result']) >= pwaAppWifiRank($current)) {
        $fields[$s['field_wifi']] = $wifi['result'];
    }
}

function appUpdateCompanyFingerprint(int $companyId, string $field): void
{
    try {
        pwaCallRestAsUser('crm.company.update', ['id' => $companyId, 'fields' => [$field => pwaAppWifiFingerprintText($companyId)]]);
    } catch (\RuntimeException $e) {
        // Нет прав на компанию — отпечаток всё равно хранится в модуле
    }
}

/** Wi-Fi-сверка при сохранении итога. Тело: client_uid, deal_id, networks[], source */
function appWifi(int $userId, array $body, string $mid): void
{
    $dealId = (int)($body['deal_id'] ?? 0);
    $uid    = pwaAppValidUid($body['client_uid'] ?? '');
    if ($dealId <= 0) {
        pwaSendError('deal_id обязателен', 422);
    }
    $s    = pwaAppSettings($mid);
    $deal = DealTable::getList([
        'filter' => ['=ID' => $dealId, '=ASSIGNED_BY_ID' => $userId],
        'select' => array_values(array_filter(['ID', 'COMPANY_ID', $s['field_wifi']])),
    ])->fetch();
    if (!$deal) {
        pwaSendError('Визит не найден или нет доступа', 404);
    }
    if ($uid !== '' && pwaAppUidSeen('app_wifi_uids', $uid, $dealId, $mid)) {
        pwaSendJson(['duplicate' => true]);
    }

    // Wi-Fi выключен или нет разрешения — «нет данных», визит сохраняется как обычно
    $wifi = pwaAppWifiCheck((int)$deal['COMPANY_ID'], (array)($body['networks'] ?? []));
    if (!empty($body['unavailable'])) {
        $wifi['result'] = PWA_APP_WIFI_NO_DATA;
    }
    $fields = [];
    appApplyWifi($deal, $wifi, $s, $fields);
    if ($fields) {
        try {
            pwaUpdateDealViaRest($dealId, $fields);
        } catch (\RuntimeException $e) {
            pwaSendError('Не удалось обновить сделку: ' . $e->getMessage(), 500);
        }
    }
    if ($s['field_wifi_fp'] && $deal['COMPANY_ID'] && $wifi['result'] !== PWA_APP_WIFI_NO_DATA && $wifi['result'] !== PWA_APP_WIFI_MISMATCH) {
        appUpdateCompanyFingerprint((int)$deal['COMPANY_ID'], $s['field_wifi_fp']);
    }
    if ($uid !== '') {
        pwaAppUidRemember('app_wifi_uids', $uid, $dealId, $mid);
    }
    pwaAppLogWrite($userId, [
        'ts' => $body['at'] ?? null, 'type' => 'wifi.check', 'deal_id' => $dealId,
        'message' => $wifi['result'],
        'data' => ['source' => $body['source'] ?? 'result', 'networks' => $wifi['seen'], 'matched' => $wifi['matched'], 'known' => $wifi['known'], 'reason' => $body['unavailable'] ?? null],
    ], (array)($body['app'] ?? []));

    pwaSendJson(['result' => $wifi['result'], 'networks' => $wifi['seen'], 'matched' => $wifi['matched']]);
}

// ── Push ─────────────────────────────────────────────────────────────────────

function appDevice(int $userId, array $body): void
{
    $token = trim((string)($body['token'] ?? ''));
    if ($token === '' || strlen($token) > 4096) {
        pwaSendError('Нет токена push', 422);
    }
    $cls = pwaAppHl('RocadaAppDevice');
    $fields = [
        'UF_USER'     => $userId,
        'UF_TOKEN'    => $token,
        'UF_PLATFORM' => preg_replace('/[^a-z]/', '', (string)($body['platform'] ?? 'fcm')) ?: 'fcm',
        'UF_APP'      => mb_substr((string)($body['app_version'] ?? ''), 0, 40),
        'UF_DEVICE'   => mb_substr((string)($body['device'] ?? ''), 0, 120),
        'UF_UPDATED'  => new BxDateTime(),
    ];
    // Один телефон — один токен; при смене сотрудника на телефоне токен переходит к нему
    $row = $cls::getList(['filter' => ['=UF_TOKEN' => $token], 'select' => ['ID']])->fetch();
    $row ? $cls::update($row['ID'], $fields) : $cls::add($fields);
    pwaSendJson(['registered' => true]);
}

function appDeviceOff(int $userId, array $body): void
{
    $token = trim((string)($body['token'] ?? ''));
    $cls   = pwaAppHl('RocadaAppDevice');
    if ($token !== '') {
        $rows = $cls::getList(['filter' => ['=UF_TOKEN' => $token, '=UF_USER' => $userId], 'select' => ['ID']]);
        while ($r = $rows->fetch()) {
            $cls::delete($r['ID']);
        }
    }
    pwaSendJson(['removed' => true]);
}

// ── Журнал ───────────────────────────────────────────────────────────────────

/** Тело: entries[{ts, level, type, message, data, deal_id}], app{version, device, android} */
function appLog(int $userId, array $body, string $mid): void
{
    $entries = array_slice((array)($body['entries'] ?? []), 0, 500);
    $app     = (array)($body['app'] ?? []);
    $saved   = 0;
    foreach ($entries as $e) {
        if (!is_array($e)) continue;
        pwaAppLogWrite($userId, $e, $app);
        $saved++;
    }
    pwaAppLogCleanup($mid);
    pwaSendJson(['saved' => $saved]);
}
