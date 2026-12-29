<?php
// In-app notifications & FCM device token registration:
// GET    /notifications
// GET    /notifications/settings
// PUT    /notifications/settings/{id}
// POST   /notifications/read-all
// POST   /notifications/{id}/read
// POST   /notifications/device-token
// DELETE /notifications/device-token

function notifications_handle($request_method, $record_id = null, $action = '')
{
    $user = auth_require();
    $uid = (int)$user['id'];

    if ($action === 'settings') {
        auth_require_permission($request_method === 'GET' ? 'settings.view' : 'settings.edit');
        $org_id = org_id();
        notification_settings_seed_defaults($org_id);

        if ($request_method === 'GET' && $record_id === null) {
            $rows = db_fetch_all(
                'SELECT id, event_key, event_name, audience, is_inapp_enabled, is_push_enabled,
                        title_template, body_template, placeholders_hint, updated_at
                 FROM notification_settings
                 WHERE organization_id = ?
                 ORDER BY audience ASC, id ASC',
                'i',
                array($org_id)
            );
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id'];
                $r['is_inapp_enabled'] = (bool)$r['is_inapp_enabled'];
                $r['is_push_enabled'] = (bool)$r['is_push_enabled'];
            }
            ok($rows);
        }

        if (($request_method === 'PUT' || $request_method === 'PATCH') && $record_id !== null) {
            $existing = db_fetch_one(
                'SELECT * FROM notification_settings WHERE id = ? AND organization_id = ?',
                'ii',
                array((int)$record_id, $org_id)
            );
            if (!$existing) {
                fail(404, 'Notification setting not found');
            }
            $input = get_json_input();
            $errors = array();
            $inapp = validate_yes_no($input, 'is_inapp_enabled', $existing['is_inapp_enabled'], $errors);
            $push  = validate_yes_no($input, 'is_push_enabled', $existing['is_push_enabled'], $errors);
            $title = validate_text($input, 'title_template', 180, true, $errors);
            $body  = validate_text($input, 'body_template', 500, true, $errors);
            if (count($errors) > 0) {
                validation_failed($errors);
            }

            db_execute(
                'UPDATE notification_settings
                 SET is_inapp_enabled = ?, is_push_enabled = ?, title_template = ?, body_template = ?
                 WHERE id = ? AND organization_id = ?',
                'iissii',
                array((int)$inapp, (int)$push, $title, $body, (int)$record_id, $org_id)
            );
            audit_log('update_notification_setting', 'notification_settings', (int)$record_id);
            $updated = db_fetch_one('SELECT * FROM notification_settings WHERE id = ?', 'i', array((int)$record_id));
            $updated['id'] = (int)$updated['id'];
            $updated['is_inapp_enabled'] = (bool)$updated['is_inapp_enabled'];
            $updated['is_push_enabled'] = (bool)$updated['is_push_enabled'];
            ok($updated, 'Notification template updated');
        }
        fail(405, 'Method not allowed');
    }

    if ($record_id === null && $action === 'device-token') {
        if ($request_method === 'POST') {
            $input = get_json_input();
            $token = trim((string)($input['fcm_token'] ?? ''));
            $device_type = trim((string)($input['device_type'] ?? 'android'));
            if ($token === '' || strlen($token) > 255) {
                validation_failed(array('fcm_token' => 'Valid fcm_token is required'));
            }
            if (!in_array($device_type, array('android', 'ios', 'web'), true)) {
                $device_type = 'android';
            }
            db_execute(
                'INSERT INTO user_device_tokens (user_id, fcm_token, device_type)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE device_type = VALUES(device_type), updated_at = CURRENT_TIMESTAMP',
                'iss',
                array($uid, $token, $device_type)
            );
            ok(null, 'Device token saved');
        } elseif ($request_method === 'DELETE') {
            $input = get_json_input();
            $token = trim((string)($input['fcm_token'] ?? ''));
            if ($token !== '') {
                db_execute('DELETE FROM user_device_tokens WHERE user_id = ? AND fcm_token = ?', 'is', array($uid, $token));
            } else {
                db_execute('DELETE FROM user_device_tokens WHERE user_id = ?', 'i', array($uid));
            }
            ok(null, 'Device token removed');
        }
        fail(405, 'Method not allowed');
    }

    if ($record_id === null && $action === 'read-all' && $request_method === 'POST') {
        db_execute(
            'UPDATE notifications SET is_read = 1, read_at = COALESCE(read_at, UTC_TIMESTAMP()) WHERE user_id = ? AND is_read = 0',
            'i',
            array($uid)
        );
        ok(array('unread_count' => 0), 'All notifications marked as read');
    }

    if ($record_id !== null && $action === 'read' && $request_method === 'POST') {
        db_execute(
            'UPDATE notifications SET is_read = 1, read_at = COALESCE(read_at, UTC_TIMESTAMP()) WHERE id = ? AND user_id = ?',
            'ii',
            array((int)$record_id, $uid)
        );
        $unread_row = db_fetch_one('SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0', 'i', array($uid));
        ok(array('unread_count' => (int)($unread_row['cnt'] ?? 0)), 'Marked as read');
    }

    if ($record_id === null && $action === '' && $request_method === 'GET') {
        $limit = min(50, max(1, (int)get_param('limit', '25')));
        $rows = db_fetch_all(
            'SELECT id, event_key, title, body, ref_type, ref_id, is_read, read_at, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY id DESC
             LIMIT ' . $limit,
            'i',
            array($uid)
        );
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['ref_id'] = $r['ref_id'] !== null ? (int)$r['ref_id'] : null;
            $r['is_read'] = (bool)$r['is_read'];
        }
        $unread_row = db_fetch_one('SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0', 'i', array($uid));
        ok(array(
            'items' => $rows,
            'unread_count' => (int)($unread_row['cnt'] ?? 0),
        ));
    }

    fail(404, 'Not found');
}

