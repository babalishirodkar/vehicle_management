<?php
// Super Admin global notification templates:
// GET  /superadmin/notifications
// PUT  /superadmin/notifications/{id}
// POST /superadmin/notifications/reset

function superadmin_notifications_handle($request_method, $record_id = null, $action = '')
{
    $user = auth_require();
    if ($user['role'] !== 'saas_admin') {
        fail(403, 'Infipre Super Admin only');
    }
    notification_settings_seed_defaults(0);

    if ($request_method === 'GET' && $record_id === null && $action === '') {
        $rows = db_fetch_all(
            'SELECT id, event_key, event_name, audience, is_inapp_enabled, is_push_enabled,
                    title_template, body_template, placeholders_hint, updated_at
             FROM notification_settings
             WHERE organization_id = 0
             ORDER BY audience ASC, id ASC'
        );
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['is_inapp_enabled'] = (bool)$r['is_inapp_enabled'];
            $r['is_push_enabled'] = (bool)$r['is_push_enabled'];
        }
        ok($rows);
    }

    if ($request_method === 'POST' && $record_id === null && $action === 'reset') {
        db_execute('DELETE FROM notification_settings WHERE organization_id = 0');
        notification_settings_seed_defaults(0);
        ok(null, 'Notification templates reset to defaults');
    }

    if (($request_method === 'PUT' || $request_method === 'PATCH') && $record_id !== null && $action === '') {
        $existing = db_fetch_one(
            'SELECT * FROM notification_settings WHERE id = ? AND organization_id = 0',
            'i',
            array((int)$record_id)
        );
        if (!$existing) {
            fail(404, 'Notification template not found');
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
             WHERE id = ? AND organization_id = 0',
            'iissi',
            array((int)$inapp, (int)$push, $title, $body, (int)$record_id)
        );
        audit_log('superadmin_update_notification_template', 'notification_settings', (int)$record_id);
        $updated = db_fetch_one('SELECT * FROM notification_settings WHERE id = ?', 'i', array((int)$record_id));
        $updated['id'] = (int)$updated['id'];
        $updated['is_inapp_enabled'] = (bool)$updated['is_inapp_enabled'];
        $updated['is_push_enabled'] = (bool)$updated['is_push_enabled'];
        ok($updated, 'Notification template updated');
    }

    fail(405, 'Method not allowed');
}
