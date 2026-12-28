<?php
$base   = '../../../';
$title  = 'Agency Settings';
$portal = 'agency';
$active = 'settings';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">CONFIGURATION</div>
    <h2>Agency Settings &amp; Lookups</h2>
  </div>
</div>

<section class="card pad">
  <h3 class="section-title">General &amp; Operations Settings</h3>
  <form id="settingsForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Agency / Company Name <span class="req">*</span></span>
        <input type="text" name="company_name" required>
      </label>
      <label><span class="lbl">GSTIN</span>
        <input type="text" name="company_gstin" placeholder="e.g. 30ABCDE1234F1Z5">
      </label>
      <label><span class="lbl">Booking Prefix</span>
        <input type="text" name="booking_prefix" placeholder="e.g. BK">
      </label>
      <label><span class="lbl">Invoice Prefix</span>
        <input type="text" name="invoice_prefix" placeholder="e.g. INV">
      </label>
      <label><span class="lbl">Currency</span>
        <input type="text" name="currency" placeholder="INR">
      </label>
      <label><span class="lbl">Timezone</span>
        <input type="text" name="timezone" placeholder="Asia/Kolkata">
      </label>
      <label><span class="lbl">Financial Year Start</span>
        <input type="text" name="financial_year_start" placeholder="04-01">
      </label>
      <label><span class="lbl">Turnaround Buffer (Minutes)</span>
        <input type="number" name="turnaround_buffer_minutes" min="0" step="5">
      </label>
      <label><span class="lbl">GPS Interval (Seconds)</span>
        <input type="number" name="gps_interval_seconds" min="5" step="5">
      </label>
      <label><span class="lbl">GPS Stale Threshold (Minutes)</span>
        <input type="number" name="gps_stale_minutes" min="1" step="1">
      </label>
      <label><span class="lbl">Location Retention (Days)</span>
        <input type="number" name="location_retention_days" min="1" step="1">
      </label>
    </div>

    <label><span class="lbl">Company Address</span>
      <textarea name="company_address" placeholder="Registered office address"></textarea>
    </label>

    <div class="form-actions">
      <button type="submit" class="primary" data-perm="settings.edit">Save Settings</button>
    </div>
  </form>
</section>

<div class="splitgrid">
  <section class="card pad">
    <h3 class="section-title">Trip Types</h3>
    <form id="addTripTypeForm" class="filterbar" novalidate>
      <input type="text" id="newTripTypeName" placeholder="e.g. Airport Transfer" required>
      <button type="submit" class="primary" data-perm="settings.edit">Add</button>
    </form>
    <div class="tablewrap">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="tripTypesBody">
          <tr><td colspan="3" class="muted">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card pad">
    <h3 class="section-title">Cancellation Reasons</h3>
    <form id="addCancelReasonForm" class="filterbar" novalidate>
      <input type="text" id="newCancelReasonName" placeholder="e.g. Customer changed plan" required>
      <button type="submit" class="primary" data-perm="settings.edit">Add</button>
    </form>
    <div class="tablewrap">
      <table>
        <thead>
          <tr>
            <th>Reason</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="cancelReasonsBody">
          <tr><td colspan="3" class="muted">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('settingsForm');
  var settingKeys = [
    'company_name', 'company_gstin', 'company_address',
    'booking_prefix', 'invoice_prefix', 'currency', 'timezone',
    'financial_year_start', 'turnaround_buffer_minutes',
    'gps_interval_seconds', 'gps_stale_minutes', 'location_retention_days'
  ];

  function loadSettings() {
    VaahanApi.get('settings').then(function (res) {
      if (!res.ok || !res.data) return;
      settingKeys.forEach(function (k) {
        if (form.elements[k] && res.data[k] !== undefined && res.data[k] !== null) {
          form.elements[k].value = res.data[k];
        }
      });
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var check = VaahanValidate.checkForm(form, {
      company_name: { required: true, label: 'Agency / Company Name' }
    });
    if (!check.ok) {
      VaahanValidate.showErrors(form, check.errors, 'Please fix the highlighted fields.');
      return;
    }

    var payload = {};
    settingKeys.forEach(function (k) {
      if (form.elements[k]) {
        payload[k] = form.elements[k].value.trim();
      }
    });

    VaahanApi.put('settings', payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not save settings');
        return;
      }
      Vaahan.toast('Settings saved', 'success');
    });
  });

  function bindLookup(opts) {
    var tbody = document.getElementById(opts.tbodyId);
    var addForm = document.getElementById(opts.formId);
    var input = document.getElementById(opts.inputId);

    function load() {
      VaahanApi.get(opts.endpoint).then(function (res) {
        if (!res.ok) {
          tbody.innerHTML = '<tr><td colspan="3" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
          return;
        }
        var items = Array.isArray(res.data) ? res.data : [];
        if (items.length === 0) {
          tbody.innerHTML = '<tr><td colspan="3" class="empty">No records yet.</td></tr>';
          return;
        }
        var canEdit = VaahanAuth.can('settings', 'edit');
        tbody.innerHTML = items.map(function (it) {
          var active = parseInt(it.is_active, 10) === 1 || it.is_active === true;
          var actions = '';
          if (canEdit) {
            actions =
              '<button type="button" class="soft sm js-toggle" data-id="' + it.id + '" data-name="' + Vaahan.esc(it.name) + '" data-active="' + (active ? '1' : '0') + '">' +
                (active ? 'Disable' : 'Enable') +
              '</button> ' +
              '<button type="button" class="soft sm danger js-del" data-id="' + it.id + '" data-name="' + Vaahan.esc(it.name) + '">Delete</button>';
          }
          return '<tr>' +
            '<td><strong>' + Vaahan.esc(it.name) + '</strong></td>' +
            '<td>' + Vaahan.pill(active ? 'active' : 'inactive') + '</td>' +
            '<td class="actions-cell">' + (actions || '<span class="muted">-</span>') + '</td>' +
          '</tr>';
        }).join('');
      });
    }

    addForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var name = input.value.trim();
      if (!name) {
        Vaahan.toast('Please enter a name', 'warning');
        return;
      }
      VaahanApi.post(opts.endpoint, { name: name, is_active: 1 }).then(function (res) {
        if (!res.ok) {
          Vaahan.toast(res.message || 'Could not add item', 'error');
          return;
        }
        input.value = '';
        Vaahan.toast('Added successfully', 'success');
        load();
      });
    });

    tbody.addEventListener('click', function (e) {
      var toggleBtn = e.target.closest('.js-toggle');
      if (toggleBtn) {
        var id = toggleBtn.getAttribute('data-id');
        var name = toggleBtn.getAttribute('data-name');
        var cur = toggleBtn.getAttribute('data-active') === '1';
        VaahanApi.put(opts.endpoint + '/' + id, { name: name, is_active: cur ? 0 : 1 }).then(function (res) {
          if (!res.ok) {
            Vaahan.toast(res.message || 'Update failed', 'error');
            return;
          }
          load();
        });
        return;
      }

      var delBtn = e.target.closest('.js-del');
      if (delBtn) {
        var delId = delBtn.getAttribute('data-id');
        var delName = delBtn.getAttribute('data-name');
        Vaahan.confirmAction('Delete Item?', 'Remove "' + delName + '"?').then(function (ok) {
          if (!ok) return;
          VaahanApi.del(opts.endpoint + '/' + delId).then(function (res) {
            if (!res.ok) {
              Vaahan.toast(res.message || 'Delete failed', 'error');
              return;
            }
            Vaahan.toast('Deleted', 'success');
            load();
          });
        });
      }
    });

    load();
  }

  loadSettings();
  bindLookup({
    endpoint: 'lookups/trip-types',
    tbodyId: 'tripTypesBody',
    formId: 'addTripTypeForm',
    inputId: 'newTripTypeName'
  });
  bindLookup({
    endpoint: 'lookups/cancellation-reasons',
    tbodyId: 'cancelReasonsBody',
    formId: 'addCancelReasonForm',
    inputId: 'newCancelReasonName'
  });
})();
</script>

