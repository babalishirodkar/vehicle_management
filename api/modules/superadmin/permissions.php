<?php
// Infipre Super Admin - Per-Agency Role Permissions Matrix:
// GET /superadmin/permissions?organization_id=&role_id=
// PUT /superadmin/permissions

function superadmin_permissions_handle($request_method, $id = null)
{
    $user = auth_require();
    if ($user['role'] !== 'saas_admin') {
        fail(403, 'Infipre Super Admin only');
    }

    if ($request_method === 'GET' && $id === null) {
        superadmin_permissions_get();
    } elseif ($request_method === 'PUT' && $id === null) {
        superadmin_permissions_save();
    }
    fail(405, 'Method not allowed');
}

function superadmin_permissions_get()
{
    $agencies = db_fetch_all(
        'SELECT id, name FROM organizations WHERE deleted_at IS NULL ORDER BY name ASC'
    );
    foreach ($agencies as &$a) {
        $a['id'] = (int)$a['id'];
    }
    unset($a);

    $org_id = (int)get_param('organization_id', '0');
    if ($org_id <= 0 && !empty($agencies)) {
        $org_id = $agencies[0]['id'];
    }

    $roles = db_fetch_all(
        "SELECT id, code, name FROM roles WHERE deleted_at IS NULL AND code IN ('admin', 'driver') ORDER BY id ASC"
    );
    foreach ($roles as &$r) {
        $r['id'] = (int)$r['id'];
    }
    unset($r);

    $role_id = (int)get_param('role_id', '0');
    $role_valid = false;
    foreach ($roles as $r) {
        if ($r['id'] === $role_id) {
            $role_valid = true;
            break;
        }
    }
    if (!$role_valid && !empty($roles)) {
        $role_id = $roles[0]['id'];
    }

    $modules = db_fetch_all(
        'SELECT id, module_code, module_name, group_name, has_approve, is_view_only
         FROM modules WHERE status = 1 ORDER BY sort_order ASC, id ASC'
    );
    foreach ($modules as &$m) {
        $m['id'] = (int)$m['id'];
        $m['has_approve'] = (int)$m['has_approve'];
        $m['is_view_only'] = (int)$m['is_view_only'];
    }
    unset($m);

    $permissions = array();
    if ($org_id > 0 && $role_id > 0) {
        $rows = db_fetch_all(
            'SELECT m.module_code, p.can_view, p.can_create, p.can_edit, p.can_delete, p.can_approve
             FROM agency_role_permissions p
             JOIN modules m ON m.id = p.module_id
             WHERE p.organization_id = ? AND p.role_id = ?',
            'ii',
            array($org_id, $role_id)
        );
        foreach ($rows as $row) {
            $permissions[$row['module_code']] = array(
                'view' => (bool)$row['can_view'],
                'create' => (bool)$row['can_create'],
                'edit' => (bool)$row['can_edit'],
                'delete' => (bool)$row['can_delete'],
                'approve' => (bool)$row['can_approve'],
            );
        }
    }

    ok(array(
        'organization_id' => $org_id,
        'role_id' => $role_id,
        'agencies' => $agencies,
        'roles' => $roles,
        'modules' => $modules,
        'permissions' => $permissions,
    ));
}

function superadmin_permissions_save()
{
    $input = get_json_input();
    $org_id = isset($input['organization_id']) ? (int)$input['organization_id'] : 0;
    $role_id = isset($input['role_id']) ? (int)$input['role_id'] : 0;
    $matrix = isset($input['permissions']) && is_array($input['permissions']) ? $input['permissions'] : null;

    if ($org_id <= 0 || !db_fetch_one('SELECT id FROM organizations WHERE id = ? AND deleted_at IS NULL', 'i', array($org_id))) {
        validation_failed(array('organization_id' => 'Select a valid agency'));
    }
    if ($role_id <= 0 || !db_fetch_one("SELECT id FROM roles WHERE id = ? AND deleted_at IS NULL AND code IN ('admin', 'driver')", 'i', array($role_id))) {
        validation_failed(array('role_id' => 'Select a valid agency role'));
    }
    if ($matrix === null) {
        validation_failed(array('permissions' => 'Permissions matrix is required'));
    }

    $modules = db_fetch_all('SELECT id, module_code, has_approve, is_view_only FROM modules WHERE status = 1');
    db_begin();
    foreach ($modules as $m) {
        $code = $m['module_code'];
        $row = isset($matrix[$code]) && is_array($matrix[$code]) ? $matrix[$code] : array();
        $view_only = (int)$m['is_view_only'] === 1;
        $has_app = (int)$m['has_approve'] === 1;

        $v = !empty($row['view']) ? 1 : 0;
        $c = (!$view_only && !empty($row['create'])) ? 1 : 0;
        $e = (!$view_only && !empty($row['edit'])) ? 1 : 0;
        $d = (!$view_only && !empty($row['delete'])) ? 1 : 0;
        $a = ($has_app && !empty($row['approve'])) ? 1 : 0;

        db_execute(
            'INSERT INTO agency_role_permissions
               (organization_id, role_id, module_id, can_view, can_create, can_edit, can_delete, can_approve)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               can_view = VALUES(can_view), can_create = VALUES(can_create), can_edit = VALUES(can_edit),
               can_delete = VALUES(can_delete), can_approve = VALUES(can_approve)',
            'iiiiiiii',
            array($org_id, $role_id, (int)$m['id'], $v, $c, $e, $d, $a)
        );
    }
    audit_log('update_agency_permissions', 'agency_role_permissions', $org_id, array('role_id' => $role_id));
    db_commit();

    ok(null, 'Permissions saved');
}

