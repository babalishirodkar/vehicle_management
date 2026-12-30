<?php
// In-app notifications and Firebase Cloud Messaging (HTTP v1) helper

function notify_user($organization_id, $user_id, $event_key, $title, $body, $ref_type = null, $ref_id = null, $send_inapp = true, $send_push = true)
{
    $org_id = (int)$organization_id;
    $uid = (int)$user_id;
    if ($uid <= 0 || (!$send_inapp && !$send_push)) {
        return;
    }

    if ($send_inapp) {
        db_execute(
            'INSERT INTO notifications (organization_id, user_id, event_key, title, body, ref_type, ref_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'iissssi',
            array(
                $org_id,
                $uid,
                mb_substr((string)$event_key, 0, 80),
                mb_substr((string)$title, 0, 180),
                mb_substr((string)$body, 0, 500),
                $ref_type !== null ? mb_substr((string)$ref_type, 0, 50) : null,
                $ref_id !== null ? (int)$ref_id : null,
            )
        );
    }

    if ($send_push) {
        $token_rows = db_fetch_all(
            'SELECT fcm_token FROM user_device_tokens WHERE user_id = ?',
            'i',
            array($uid)
        );
        if (count($token_rows) > 0) {
            $tokens = array_column($token_rows, 'fcm_token');
            fcm_send_to_tokens($tokens, $title, $body, array(
                'event_key' => (string)$event_key,
                'ref_type' => (string)($ref_type ?? ''),
                'ref_id' => (string)($ref_id ?? ''),
            ));
        }
    }
}

function notification_settings_defaults()
{
    return array(
        array('booking.assigned', 'New Trip Assigned (Driver)', 'driver', 'New Trip Request: {booking_number}', '{pickup_address} -> {destination_address}', '{booking_number}, {pickup_address}, {destination_address}'),
        array('assignment.cancelled', 'Trip / Assignment Cancelled (Driver)', 'driver', 'Trip Cancelled: {booking_number}', '{reason}', '{booking_number}, {reason}'),
        array('availability.approved', 'Leave Approved (Driver)', 'driver', 'Leave Request Approved', 'Your {type} request was approved.', '{type}'),
        array('availability.rejected', 'Leave Rejected (Driver)', 'driver', 'Leave Request Rejected', 'Your {type} request was rejected.', '{type}'),
        array('assignment.accepted', 'Trip Accepted by Driver (Admin)', 'admin', 'Trip Accepted: {booking_number}', '{driver_name} accepted the trip assignment.', '{booking_number}, {driver_name}'),
        array('assignment.rejected', 'Trip Declined by Driver (Admin)', 'admin', 'Trip Declined: {booking_number}', '{driver_name} declined: {reason}', '{booking_number}, {driver_name}, {reason}'),
        array('availability.requested', 'Leave Requested by Driver (Admin)', 'admin', 'Leave Request: {driver_name}', '{reason}', '{driver_name}, {reason}'),
        array('trip.reached_pickup', 'Driver Reached Pickup (Admin)', 'admin', 'Driver Reached Pickup ({booking_number})', '{driver_name} arrived at pickup location.', '{booking_number}, {driver_name}'),
        array('trip.completed', 'Trip Completed (Admin)', 'admin', 'Trip Completed ({booking_number})', '{driver_name} completed the trip ({distance_km} km).', '{booking_number}, {driver_name}, {distance_km}'),
        array('trip.cancelled', 'Trip Cancelled by Driver (Admin)', 'admin', 'Trip Cancelled by Driver ({booking_number})', '{driver_name}: {reason}', '{booking_number}, {driver_name}, {reason}'),
    );
}

function notification_settings_seed_defaults($organization_id = 0)
{
    $org_id = (int)$organization_id;
    foreach (notification_settings_defaults() as $def) {
        db_execute(
            'INSERT IGNORE INTO notification_settings
             (organization_id, event_key, event_name, audience, is_inapp_enabled, is_push_enabled, title_template, body_template, placeholders_hint)
             VALUES (?, ?, ?, ?, 1, 1, ?, ?, ?)',
            'issssss',
            array($org_id, $def[0], $def[1], $def[2], $def[3], $def[4], $def[5])
        );
    }
}

function notification_interpolate($template, $vars)
{
    $out = (string)$template;
    foreach ($vars as $k => $v) {
        $out = str_replace('{' . $k . '}', (string)$v, $out);
    }
    return $out;
}

function notification_resolve_template($organization_id, $event_key, $vars, $fallback_title, $fallback_body)
{
    // Global Super Admin templates live under organization_id = 0
    notification_settings_seed_defaults(0);
    $row = db_fetch_one(
        'SELECT is_inapp_enabled, is_push_enabled, title_template, body_template
         FROM notification_settings WHERE organization_id = 0 AND event_key = ?',
        's',
        array((string)$event_key)
    );
    if (!$row) {
        return array(true, true, notification_interpolate($fallback_title, $vars), notification_interpolate($fallback_body, $vars));
    }
    $title = notification_interpolate($row['title_template'] !== '' ? $row['title_template'] : $fallback_title, $vars);
    $body = notification_interpolate($row['body_template'] !== '' ? $row['body_template'] : $fallback_body, $vars);
    return array((bool)$row['is_inapp_enabled'], (bool)$row['is_push_enabled'], $title, $body);
}

function notify_event($organization_id, $user_id, $event_key, $vars, $fallback_title, $fallback_body, $ref_type = null, $ref_id = null)
{
    list($inapp, $push, $title, $body) = notification_resolve_template($organization_id, $event_key, $vars, $fallback_title, $fallback_body);
    notify_user($organization_id, $user_id, $event_key, $title, $body, $ref_type, $ref_id, $inapp, $push);
}

function notify_org_admins_event($organization_id, $event_key, $vars, $fallback_title, $fallback_body, $ref_type = null, $ref_id = null)
{
    list($inapp, $push, $title, $body) = notification_resolve_template($organization_id, $event_key, $vars, $fallback_title, $fallback_body);
    notify_org_admins($organization_id, $event_key, $title, $body, $ref_type, $ref_id, $inapp, $push);
}

function notify_org_admins($organization_id, $event_key, $title, $body, $ref_type = null, $ref_id = null, $send_inapp = true, $send_push = true)
{
    $org_id = (int)$organization_id;
    if ($org_id <= 0 || (!$send_inapp && !$send_push)) {
        return;
    }

    $admins = db_fetch_all(
        "SELECT u.id
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.organization_id = ?
           AND u.status = 1
           AND r.code NOT IN ('driver', 'saas_admin')",
        'i',
        array($org_id)
    );

    foreach ($admins as $adm) {
        notify_user($org_id, (int)$adm['id'], $event_key, $title, $body, $ref_type, $ref_id, $send_inapp, $send_push);
    }
}

function fcm_base64url($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function fcm_get_access_token(&$project_id_out = null)
{
    $env_json = getenv('FIREBASE_CREDENTIALS_JSON');
    if (is_string($env_json) && trim($env_json) !== '') {
        $sa = json_decode($env_json, true);
    } else {
        $sa_path = __DIR__ . '/../config/firebase-service-account.json';
        if (!is_file($sa_path)) {
            return null;
        }
        $sa = json_decode((string)file_get_contents($sa_path), true);
    }
    if (!is_array($sa) || empty($sa['project_id']) || empty($sa['client_email']) || empty($sa['private_key'])) {
        return null;
    }
    $project_id_out = $sa['project_id'];

    if (!empty($GLOBALS['_fcm_cached_token']) && !empty($GLOBALS['_fcm_cached_exp']) && time() < $GLOBALS['_fcm_cached_exp']) {
        return $GLOBALS['_fcm_cached_token'];
    }
    if (!function_exists('openssl_sign') || !function_exists('curl_init')) {
        return null;
    }

    $now = time();
    $header = fcm_base64url(json_encode(array('alg' => 'RS256', 'typ' => 'JWT')));
    $claims = fcm_base64url(json_encode(array(
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    )));
    $unsigned = $header . '.' . $claims;
    $signature = '';
    if (!openssl_sign($unsigned, $signature, $sa['private_key'], 'SHA256')) {
        return null;
    }
    $jwt = $unsigned . '.' . fcm_base64url($signature);

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, array(
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
        CURLOPT_POSTFIELDS => http_build_query(array(
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        )),
    ));
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code !== 200 || !$resp) {
        return null;
    }
    $json = json_decode($resp, true);
    if (empty($json['access_token'])) {
        return null;
    }

    $GLOBALS['_fcm_cached_token'] = $json['access_token'];
    $GLOBALS['_fcm_cached_exp'] = $now + 3000;
    return $json['access_token'];
}

function fcm_send_to_tokens($tokens, $title, $body, $data = array())
{
    $project_id = null;
    $access_token = fcm_get_access_token($project_id);
    if (!$access_token || !$project_id) {
        return;
    }

    $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($project_id) . '/messages:send';
    foreach ($tokens as $token) {
        if (!$token) {
            continue;
        }
        $payload = array(
            'message' => array(
                'token' => (string)$token,
                'notification' => array(
                    'title' => (string)$title,
                    'body' => (string)$body,
                ),
                'data' => array_map('strval', $data),
                'android' => array(
                    'priority' => 'high',
                    'notification' => array(
                        'channel_id' => 'vaahan_driver_alerts',
                        'sound' => 'default',
                    ),
                ),
            ),
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json',
            ),
            CURLOPT_POSTFIELDS => json_encode($payload),
        ));
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Remove unregistered/stale tokens automatically
        if ($code === 404 || ($code === 400 && is_string($resp) && strpos($resp, 'UNREGISTERED') !== false)) {
            db_execute('DELETE FROM user_device_tokens WHERE fcm_token = ?', 's', array((string)$token));
        }
    }
}

