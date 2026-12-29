<?php
$base   = '../../../';
$title  = 'Notification Templates';
$portal = 'superadmin';
$active = 'notifications';
$bannerDesc = 'Configure global in-app and Firebase push notification templates for all agencies and drivers.';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">ADMINISTRATION</div>
    <h2>Notification Templates</h2>
  </div>
  <div class="flex">
    <button type="button" class="btn soft small" id="resetDefaultsBtn">Reset Defaults</button>
  </div>
</div>

<div class="cols3" style="margin-bottom:16px">
  <section class="card kpi">
    <span class="eyebrow">Total Events</span>
    <strong id="kpiTotal">0</strong>
    <span class="tiny">Configured system triggers</span>
  </section>
  <section class="card kpi">
    <span class="eyebrow">In-App Enabled</span>
    <strong id="kpiInapp">0</strong>
    <span class="tiny">Bell &amp; mobile feed alerts</span>
  </section>
  <section class="card kpi">
    <span class="eyebrow">Push Enabled</span>
    <strong id="kpiPush">0</strong>
    <span class="tiny">Firebase mobile push alerts</span>
  </section>
</div>

<section class="card">
  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Event</th>
          <th>Audience</th>
          <th>In-App</th>
          <th>Push</th>
          <th>Template Preview</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody id="matrixBody">
        <tr><td colspan="6" class="muted">Loading notification templates...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<!-- Edit Template Modal -->
<div class="modal-backdrop" id="tplModal" hidden>
  <div class="modal-card" style="max-width:600px" role="dialog" aria-modal="true" aria-labelledby="tplModalTitle">
    <div class="between" style="margin-bottom:12px">
      <div>
        <h3 id="tplModalTitle" style="margin:0">Edit Template</h3>
        <div class="tiny muted" id="tplModalKey"></div>
      </div>
      <button type="button" class="soft sm" id="closeTplModal">&times;</button>
    </div>

    <form id="tplForm" novalidate>
      <input type="hidden" name="id" value="">
      <div class="flex" style="margin-bottom:8px">
        <label class="flex" style="font-size:13px;font-weight:700;margin:0">
          <input type="checkbox" name="is_inapp_enabled" style="width:auto;height:auto"> In-App Enabled
        </label>
        <label class="flex" style="font-size:13px;font-weight:700;margin:0">
          <input type="checkbox" name="is_push_enabled" style="width:auto;height:auto"> Push Enabled
        </label>
      </div>

      <label><span class="lbl">Title Template <span class="req">*</span></span>
        <input type="text" name="title_template" maxlength="180" required>
      </label>

      <label><span class="lbl">Body Template <span class="req">*</span></span>
        <textarea name="body_template" rows="3" maxlength="500" required></textarea>
      </label>

      <div>
        <div class="tiny muted" style="margin-bottom:4px">Available Placeholders (click to insert into Body):</div>
        <div class="flex" id="placeholderChips" style="flex-wrap:wrap;gap:6px"></div>
      </div>

      <div class="form-actions">
        <button type="button" class="soft" id="cancelTplModal">Cancel</button>
        <button type="submit" class="primary">Save Template</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var bodyEl = document.getElementById('matrixBody');
  var modal = document.getElementById('tplModal');
  var form = document.getElementById('tplForm');
  var chipsWrap = document.getElementById('placeholderChips');
  var items = [];

  function updateKpis() {
    document.getElementById('kpiTotal').textContent = items.length;
    document.getElementById('kpiInapp').textContent = items.filter(function (i) { return i.is_inapp_enabled; }).length;
    document.getElementById('kpiPush').textContent = items.filter(function (i) { return i.is_push_enabled; }).length;
  }

  function renderMatrix() {
    updateKpis();
    if (items.length === 0) {
      bodyEl.innerHTML = '<tr><td colspan="6" class="empty">No templates found.</td></tr>';
      return;
    }
    bodyEl.innerHTML = items.map(function (it) {
      var audBadge = it.audience === 'driver'
        ? '<span class="badge">Driver</span>'
        : '<span class="badge blue">Agency Admin</span>';
      return '<tr>' +
        '<td><strong>' + Vaahan.esc(it.event_name) + '</strong><div class="tiny muted">' + Vaahan.esc(it.event_key) + '</div></td>' +
        '<td>' + audBadge + '</td>' +
        '<td><input type="checkbox" class="js-toggle" data-field="is_inapp_enabled" data-id="' + it.id + '" style="width:18px;height:18px;accent-color:#078f82;cursor:pointer"' + (it.is_inapp_enabled ? ' checked' : '') + '></td>' +
        '<td><input type="checkbox" class="js-toggle" data-field="is_push_enabled" data-id="' + it.id + '" style="width:18px;height:18px;accent-color:#078f82;cursor:pointer"' + (it.is_push_enabled ? ' checked' : '') + '></td>' +
        '<td style="white-space:normal;min-width:240px"><strong>' + Vaahan.esc(it.title_template) + '</strong><div class="tiny muted">' + Vaahan.esc(it.body_template) + '</div></td>' +
        '<td><button type="button" class="soft sm js-edit-tpl" data-id="' + it.id + '">Edit Template</button></td>' +
      '</tr>';
    }).join('');
  }

  function loadMatrix() {
    VaahanApi.get('superadmin/notifications').then(function (res) {
      if (!res.ok) {
        bodyEl.innerHTML = '<tr><td colspan="6" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
        return;
      }
      items = Array.isArray(res.data) ? res.data : [];
      renderMatrix();
    });
  }

  function openModal(item) {
    form.id.value = item.id;
    document.getElementById('tplModalTitle').textContent = item.event_name;
    document.getElementById('tplModalKey').textContent = item.event_key + ' (' + (item.audience === 'driver' ? 'Driver' : 'Agency Admin') + ')';
    form.is_inapp_enabled.checked = !!item.is_inapp_enabled;
    form.is_push_enabled.checked = !!item.is_push_enabled;
    form.title_template.value = item.title_template || '';
    form.body_template.value = item.body_template || '';

    var tags = (item.placeholders_hint || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    chipsWrap.innerHTML = tags.length === 0
      ? '<span class="tiny muted">None</span>'
      : tags.map(function (tag) {
          return '<button type="button" class="soft sm js-insert-tag" data-tag="' + Vaahan.esc(tag) + '">' + Vaahan.esc(tag) + '</button>';
        }).join('');

    modal.hidden = false;
  }

  function closeModal() {
    modal.hidden = true;
  }

  bodyEl.addEventListener('change', function (e) {
    var cb = e.target.closest('.js-toggle');
    if (!cb) return;
    var id = parseInt(cb.getAttribute('data-id'), 10);
    var field = cb.getAttribute('data-field');
    var item = items.find(function (x) { return x.id === id; });
    if (!item) return;

    item[field] = cb.checked;
    updateKpis();

    VaahanApi.put('superadmin/notifications/' + id, {
      is_inapp_enabled: item.is_inapp_enabled ? 1 : 0,
      is_push_enabled: item.is_push_enabled ? 1 : 0,
      title_template: item.title_template,
      body_template: item.body_template
    }).then(function (res) {
      if (!res.ok) {
        Vaahan.toast(res.message || 'Update failed', 'error');
        loadMatrix();
        return;
      }
      Vaahan.toast('Updated', 'success');
    });
  });

  bodyEl.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-edit-tpl');
    if (!btn) return;
    var id = parseInt(btn.getAttribute('data-id'), 10);
    var item = items.find(function (x) { return x.id === id; });
    if (item) openModal(item);
  });

  chipsWrap.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-insert-tag');
    if (!btn) return;
    var tag = btn.getAttribute('data-tag');
    form.body_template.value = (form.body_template.value + ' ' + tag).trim();
    form.body_template.focus();
  });

  document.getElementById('closeTplModal').addEventListener('click', closeModal);
  document.getElementById('cancelTplModal').addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var id = parseInt(form.id.value, 10);
    var title = form.title_template.value.trim();
    var body = form.body_template.value.trim();
    if (!title || !body) {
      Vaahan.toast('Title and Body templates are required', 'warning');
      return;
    }

    VaahanApi.put('superadmin/notifications/' + id, {
      is_inapp_enabled: form.is_inapp_enabled.checked ? 1 : 0,
      is_push_enabled: form.is_push_enabled.checked ? 1 : 0,
      title_template: title,
      body_template: body
    }).then(function (res) {
      if (!res.ok) {
        Vaahan.toast(res.message || 'Could not save template', 'error');
        return;
      }
      closeModal();
      Vaahan.toast('Notification template saved', 'success');
      loadMatrix();
    });
  });

  document.getElementById('resetDefaultsBtn').addEventListener('click', function () {
    Vaahan.confirmAction('Reset Templates?', 'Restore all notification titles and messages to defaults?').then(function (yes) {
      if (!yes) return;
      VaahanApi.post('superadmin/notifications/reset', {}).then(function (res) {
        if (!res.ok) {
          Vaahan.toast(res.message || 'Reset failed', 'error');
          return;
        }
        Vaahan.toast('Templates reset to defaults', 'success');
        loadMatrix();
      });
    });
  });

  loadMatrix();
})();
</script>

