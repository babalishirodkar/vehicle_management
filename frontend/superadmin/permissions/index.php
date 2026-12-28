<?php
$base   = '../../../';
$title  = 'Role Permissions';
$portal = 'superadmin';
$active = 'permissions';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">INFIPRE SAAS</div>
    <h2>Role Permissions</h2>
  </div>
</div>

<section class="card">
  <div class="filterbar" style="justify-content:space-between">
    <div class="flex" style="flex-wrap:wrap;flex:1">
      <select id="permAgency" aria-label="Select agency"></select>
      <select id="permRole" aria-label="Select role"></select>
    </div>
    <div class="flex">
      <button type="button" class="soft" id="permResetBtn">Reset</button>
      <button type="button" class="primary" id="permSaveBtn">Save Permissions</button>
    </div>
  </div>

  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Module</th>
          <th style="text-align:center">View</th>
          <th style="text-align:center">Create</th>
          <th style="text-align:center">Edit</th>
          <th style="text-align:center">Delete</th>
          <th style="text-align:center">Approve</th>
          <th style="text-align:center">All</th>
        </tr>
      </thead>
      <tbody id="permRows">
        <tr><td colspan="7" class="muted">Loading permissions...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="pagination-bar">
    <div class="pagination-info" id="permCount">0 of 0 permissions granted</div>
    <div class="tiny" id="permStatus"></div>
  </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var state = { orgId: 0, roleId: 0, modules: [], permissions: {} };

  function updateCounts() {
    var granted = 0;
    var total = 0;
    var rows = document.querySelectorAll('#permRows tr[data-mod]');
    for (var i = 0; i < rows.length; i++) {
      var tr = rows[i];
      var boxes = tr.querySelectorAll('.js-perm:not(:disabled)');
      var rowChecked = 0;
      for (var j = 0; j < boxes.length; j++) {
        total++;
        if (boxes[j].checked) {
          granted++;
          rowChecked++;
        }
      }
      var allBox = tr.querySelector('.js-perm-all');
      if (allBox) {
        allBox.checked = boxes.length > 0 && rowChecked === boxes.length;
        allBox.disabled = boxes.length === 0;
      }
    }
    document.getElementById('permCount').textContent = granted + ' of ' + total + ' permissions granted';
  }

  function renderMatrix() {
    var lastGroup = '';
    var html = '';
    state.modules.forEach(function (m) {
      if (m.group_name !== lastGroup) {
        lastGroup = m.group_name;
        html += '<tr><td colspan="7" style="background:#f8fafc;color:#64748b;font-size:11px;font-weight:800;letter-spacing:.8px;padding:8px 15px;">' + Vaahan.esc(lastGroup) + '</td></tr>';
      }
      var p = state.permissions[m.module_code] || {};
      var viewOnly = Number(m.is_view_only) === 1;
      var box = function (act, checked, disabled) {
        return '<td style="text-align:center;"><input type="checkbox" class="js-perm" data-act="' + act + '"' +
          (checked ? ' checked' : '') +
          (disabled ? ' disabled title="View-only module"' : '') +
          ' style="width:16px;height:16px;cursor:pointer;"></td>';
      };
      var approveCell = Number(m.has_approve) === 1
        ? box('approve', !!p.approve, false)
        : '<td style="text-align:center;color:#94a3b8;">—</td>';

      html += '<tr data-mod="' + Vaahan.esc(m.module_code) + '">' +
        '<td><strong>' + Vaahan.esc(m.module_name) + '</strong></td>' +
        box('view', !!p.view, false) +
        box('create', !viewOnly && !!p.create, viewOnly) +
        box('edit', !viewOnly && !!p.edit, viewOnly) +
        box('delete', !viewOnly && !!p.delete, viewOnly) +
        approveCell +
        '<td style="text-align:center;"><input type="checkbox" class="js-perm-all" style="width:16px;height:16px;cursor:pointer;"></td>' +
      '</tr>';
    });

    document.getElementById('permRows').innerHTML = html || '<tr><td colspan="7" class="empty">No modules found.</td></tr>';
    updateCounts();
  }

  function loadPermissions(orgId, roleId) {
    var query = 'superadmin/permissions';
    var q = [];
    if (orgId) q.push('organization_id=' + encodeURIComponent(orgId));
    if (roleId) q.push('role_id=' + encodeURIComponent(roleId));
    if (q.length) query += '?' + q.join('&');

    document.getElementById('permStatus').textContent = 'Loading...';
    VaahanApi.get(query).then(function (res) {
      document.getElementById('permStatus').textContent = '';
      if (!res.ok || !res.data) {
        Vaahan.toast(res.message || 'Failed to load permissions', 'error');
        return;
      }
      var d = res.data;
      state.orgId = d.organization_id;
      state.roleId = d.role_id;
      state.modules = d.modules || [];
      state.permissions = d.permissions || {};

      var agencySel = document.getElementById('permAgency');
      agencySel.innerHTML = (d.agencies || []).map(function (a) {
        return '<option value="' + a.id + '">' + Vaahan.esc(a.name) + '</option>';
      }).join('');
      agencySel.value = String(state.orgId);

      var roleSel = document.getElementById('permRole');
      roleSel.innerHTML = (d.roles || []).map(function (r) {
        return '<option value="' + r.id + '">' + Vaahan.esc(r.name) + '</option>';
      }).join('');
      roleSel.value = String(state.roleId);

      if (window.jQuery && jQuery.fn.select2) {
        jQuery('#permAgency, #permRole').trigger('change.select2');
      }
      renderMatrix();
    });
  }

  document.getElementById('permRows').addEventListener('change', function (e) {
    var target = e.target;
    var tr = target.closest('tr[data-mod]');
    if (!tr) return;

    if (target.classList.contains('js-perm-all')) {
      var boxes = tr.querySelectorAll('.js-perm:not(:disabled)');
      for (var i = 0; i < boxes.length; i++) {
        boxes[i].checked = target.checked;
      }
    } else if (target.classList.contains('js-perm')) {
      var act = target.getAttribute('data-act');
      var viewBox = tr.querySelector('.js-perm[data-act="view"]');
      if (act !== 'view' && target.checked && viewBox) {
        viewBox.checked = true;
      } else if (act === 'view' && !target.checked) {
        var others = tr.querySelectorAll('.js-perm:not([data-act="view"])');
        for (var j = 0; j < others.length; j++) {
          others[j].checked = false;
        }
      }
    }
    updateCounts();
  });

  jQuery('#permAgency').on('change', function () {
    var val = Number(this.value);
    if (val && val !== state.orgId) {
      loadPermissions(val, state.roleId);
    }
  });

  jQuery('#permRole').on('change', function () {
    var val = Number(this.value);
    if (val && val !== state.roleId) {
      loadPermissions(state.orgId, val);
    }
  });

  document.getElementById('permResetBtn').addEventListener('click', function () {
    loadPermissions(state.orgId, state.roleId);
  });

  document.getElementById('permSaveBtn').addEventListener('click', function () {
    var matrix = {};
    var rows = document.querySelectorAll('#permRows tr[data-mod]');
    for (var i = 0; i < rows.length; i++) {
      var tr = rows[i];
      var mod = tr.getAttribute('data-mod');
      matrix[mod] = {
        view: !!tr.querySelector('.js-perm[data-act="view"]')?.checked,
        create: !!tr.querySelector('.js-perm[data-act="create"]')?.checked,
        edit: !!tr.querySelector('.js-perm[data-act="edit"]')?.checked,
        delete: !!tr.querySelector('.js-perm[data-act="delete"]')?.checked,
        approve: !!tr.querySelector('.js-perm[data-act="approve"]')?.checked
      };
    }

    VaahanApi.put('superadmin/permissions', {
      organization_id: state.orgId,
      role_id: state.roleId,
      permissions: matrix
    }).then(function (res) {
      if (!res.ok) {
        Vaahan.toast(res.message || 'Failed to save permissions', 'error');
        return;
      }
      Vaahan.toast('Permissions saved', 'success');
      document.getElementById('permStatus').textContent = 'Saved just now';
    });
  });

  loadPermissions(0, 0);
})();
</script>

