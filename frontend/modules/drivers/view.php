<?php
$base   = '../../../';
$title  = 'Driver Details';
$portal = 'agency';
$active = 'drivers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">DRIVER DETAILS</div>
    <h2 id="drvHeading">Loading Driver...</h2>
  </div>
  <div class="flex">
    <a class="btn teal small" data-perm="drivers.edit" id="editLink" href="#">Edit Driver</a>
    <a class="btn soft small" href="list.php">Back to List</a>
  </div>
</div>

<div class="stack">
  <section class="card pad">
    <h3 class="panel-title">Driver Profile</h3>
    <hr class="divider">
    <div class="tablewrap">
      <table>
        <thead><tr><th>Property</th><th>Value</th></tr></thead>
        <tbody id="profileBody"><tr><td colspan="2" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>

  <section class="card pad">
    <h3 class="panel-title">Documents (Licence, Identity, Badge)</h3>
    <hr class="divider">
    <form id="docForm" style="margin-bottom:18px" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="fieldgrid">
        <label><span class="lbl">Document Type <span class="req">*</span></span>
          <select name="document_type" required>
            <option value="licence">Driving Licence</option>
            <option value="aadhaar">Identity / Aadhaar</option>
            <option value="pan">PAN Card</option>
            <option value="police_verification">Police Verification</option>
            <option value="photo">Photo</option>
          </select>
        </label>
        <label><span class="lbl">Document Number</span>
          <input type="text" name="document_number" placeholder="Document number">
        </label>
        <label><span class="lbl">Issue Date</span>
          <input type="date" name="issue_date">
        </label>
        <label><span class="lbl">Expiry Date</span>
          <input type="date" name="expiry_date">
        </label>
        <label><span class="lbl">File (JPG, PNG, PDF)</span>
          <input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf">
        </label>
      </div>
      <div class="form-actions">
        <button type="submit" class="primary small">Upload Document</button>
      </div>
    </form>

    <div class="tablewrap">
      <table>
        <thead><tr><th>Type</th><th>Number</th><th>Issue Date</th><th>Expiry Date</th><th>Action</th></tr></thead>
        <tbody id="docsBody"><tr><td colspan="5" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>

  <section class="card pad">
    <h3 class="panel-title">Leave &amp; Unavailability Blocks</h3>
    <hr class="divider">
    <form id="leaveForm" style="margin-bottom:18px" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="fieldgrid">
        <label><span class="lbl">Type</span>
          <select name="type">
            <option value="leave">Leave</option>
            <option value="unavailable">Unavailable</option>
          </select>
        </label>
        <label><span class="lbl">Reason</span>
          <input type="text" name="reason" placeholder="Reason">
        </label>
        <label><span class="lbl">Start Date &amp; Time <span class="req">*</span></span>
          <input type="datetime-local" name="start_datetime" required>
        </label>
        <label><span class="lbl">End Date &amp; Time <span class="req">*</span></span>
          <input type="datetime-local" name="end_datetime" required>
        </label>
      </div>
      <div class="form-actions">
        <button type="submit" class="teal small">Add Block</button>
      </div>
    </form>

    <div class="tablewrap">
      <table>
        <thead><tr><th>Type</th><th>Start</th><th>End</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="leavesBody"><tr><td colspan="6" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editLink').href = 'edit.php?id=' + encodeURIComponent(id);

  function loadAll() {
    VaahanApi.get('drivers/' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok || !res.data) { Vaahan.toast('Driver not found', 'error'); return; }
      var d = res.data;
      document.getElementById('drvHeading').textContent = d.full_name;
      var props = [
        ['Full Name', d.full_name],
        ['Mobile', d.mobile],
        ['Email', d.email || '-'],
        ['Type', d.employment_type === 'contract' ? 'Freelance (Contract)' : 'Team (Employee)'],
        ['Licence #', d.licence_number + ' (' + d.licence_class + ')'],
        ['Licence Expiry', Vaahan.formatDate(d.licence_expiry)],
        ['Joining Date', Vaahan.formatDate(d.joining_date)],
        ['Emergency Contact', (d.emergency_name || '-') + ' ' + (d.emergency_mobile || '')],
        ['Status', d.status]
      ];
      document.getElementById('profileBody').innerHTML = props.map(function (r) {
        return '<tr><td><strong>' + Vaahan.esc(r[0]) + '</strong></td><td>' + Vaahan.esc(r[1]) + '</td></tr>';
      }).join('');
    });

    VaahanApi.get('drivers/' + encodeURIComponent(id) + '/documents').then(function (res) {
      var list = (res.ok && Array.isArray(res.data)) ? res.data : [];
      document.getElementById('docsBody').innerHTML = list.length === 0
        ? '<tr><td colspan="5" class="empty">No documents uploaded.</td></tr>'
        : list.map(function (d) {
            return '<tr><td><strong>' + Vaahan.esc(d.document_type) + '</strong></td>' +
              '<td>' + Vaahan.esc(d.document_number || '-') + '</td>' +
              '<td>' + Vaahan.formatDate(d.issue_date) + '</td>' +
              '<td>' + Vaahan.formatDate(d.expiry_date) + '</td>' +
              '<td><button type="button" class="btn danger small js-del-doc" data-doc="' + d.id + '">Delete</button></td></tr>';
          }).join('');
    });

    var canApprove = VaahanAuth.can('drivers', 'approve');
    VaahanApi.get('drivers/' + encodeURIComponent(id) + '/unavailability').then(function (res) {
      var list = (res.ok && Array.isArray(res.data)) ? res.data : [];
      document.getElementById('leavesBody').innerHTML = list.length === 0
        ? '<tr><td colspan="6" class="empty">No leave/unavailability blocks.</td></tr>'
        : list.map(function (b) {
            var actions = '';
            if (b.status === 'pending' && canApprove) {
              actions += '<button type="button" class="btn teal small js-leave-act" data-act="approve" data-blk="' + b.id + '">Approve</button> ';
              actions += '<button type="button" class="btn outline small js-leave-act" data-act="reject" data-blk="' + b.id + '">Reject</button> ';
            }
            actions += '<button type="button" class="btn danger small js-del-blk" data-blk="' + b.id + '">Delete</button>';
            return '<tr><td>' + Vaahan.pill(b.type) + '</td>' +
              '<td>' + Vaahan.formatDate(b.start_datetime) + '</td>' +
              '<td>' + Vaahan.formatDate(b.end_datetime) + '</td>' +
              '<td>' + Vaahan.esc(b.reason || '-') + '</td>' +
              '<td>' + Vaahan.pill(b.status) + '</td>' +
              '<td>' + actions + '</td></tr>';
          }).join('');
    });
  }

  document.getElementById('docForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = this;
    VaahanApi.post('drivers/' + encodeURIComponent(id) + '/documents', new FormData(f)).then(function (res) {
      if (!res.ok) { VaahanValidate.showErrors(f, res.errors, res.message || 'Upload failed'); return; }
      f.reset();
      Vaahan.toast('Document uploaded', 'success');
      loadAll();
    });
  });

  document.getElementById('leaveForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = this;
    if (!VaahanValidate.checkForm(f, {
      start_datetime: { required: true, label: 'Start Date & Time' },
      end_datetime: { required: true, label: 'End Date & Time' }
    })) return;
    VaahanApi.post('drivers/' + encodeURIComponent(id) + '/unavailability', {
      type: f.type.value,
      reason: f.reason.value.trim(),
      start_datetime: Vaahan.istToUtc(f.start_datetime.value),
      end_datetime: Vaahan.istToUtc(f.end_datetime.value)
    }).then(function (res) {
      if (!res.ok) { VaahanValidate.showErrors(f, res.errors, res.message || 'Failed'); return; }
      f.reset();
      Vaahan.toast('Block added', 'success');
      loadAll();
    });
  });

  document.getElementById('docsBody').addEventListener('click', function (e) {
    var btn = e.target.closest('.js-del-doc');
    if (!btn) return;
    VaahanApi.del('drivers/' + encodeURIComponent(id) + '/documents/' + btn.getAttribute('data-doc')).then(function (res) {
      if (res.ok) { Vaahan.toast('Document deleted', 'success'); loadAll(); }
    });
  });

  document.getElementById('leavesBody').addEventListener('click', function (e) {
    var actBtn = e.target.closest('.js-leave-act');
    if (actBtn) {
      var act = actBtn.getAttribute('data-act');
      var blkId = actBtn.getAttribute('data-blk');
      VaahanApi.post('drivers/' + encodeURIComponent(id) + '/unavailability/' + blkId + '/' + act, {}).then(function (res) {
        if (res.ok) { Vaahan.toast('Leave ' + act + 'd', 'success'); loadAll(); }
      });
      return;
    }
    var delBtn = e.target.closest('.js-del-blk');
    if (delBtn) {
      VaahanApi.del('drivers/' + encodeURIComponent(id) + '/unavailability/' + delBtn.getAttribute('data-blk')).then(function (res) {
        if (res.ok) { Vaahan.toast('Block deleted', 'success'); loadAll(); }
      });
    }
  });

  loadAll();
})();
</script>

