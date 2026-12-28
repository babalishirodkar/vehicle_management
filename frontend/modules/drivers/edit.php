<?php
$base   = '../../../';
$title  = 'Edit Driver';
$portal = 'agency';
$active = 'drivers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">FLEET MASTERS</div>
    <h2 id="editHeading">Edit Driver</h2>
  </div>
  <div class="flex">
    <a class="btn soft small" id="viewLink" href="list.php">View Driver</a>
    <a class="btn outline small" href="list.php">Back to List</a>
  </div>
</div>

<section class="card pad">
  <form id="editDriverForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Full Name <span class="req">*</span></span>
        <input type="text" name="full_name" required>
      </label>
      <label><span class="lbl">Mobile <span class="req">*</span></span>
        <input type="text" name="mobile" required>
      </label>
      <label><span class="lbl">Email</span>
        <input type="email" name="email">
      </label>
      <label><span class="lbl">Employment Type</span>
        <select name="employment_type">
          <option value="employee">Team Driver (Employee)</option>
          <option value="contract">Freelance Driver (Contract)</option>
        </select>
      </label>
      <label><span class="lbl">Licence Number <span class="req">*</span></span>
        <input type="text" name="licence_number" required>
      </label>
      <label><span class="lbl">Licence Class <span class="req">*</span></span>
        <input type="text" name="licence_class" required>
      </label>
      <label><span class="lbl">Licence Issue Date</span>
        <input type="date" name="licence_issue">
      </label>
      <label><span class="lbl">Licence Expiry Date <span class="req">*</span></span>
        <input type="date" name="licence_expiry" required>
      </label>
      <label><span class="lbl">Joining Date</span>
        <input type="date" name="joining_date">
      </label>
      <label><span class="lbl">Status</span>
        <select name="status">
          <option value="available">Available</option>
          <option value="on_leave">On Leave</option>
          <option value="unavailable">Unavailable</option>
          <option value="suspended">Suspended</option>
          <option value="inactive">Inactive</option>
        </select>
      </label>
      <label><span class="lbl">Emergency Contact Name</span>
        <input type="text" name="emergency_name">
      </label>
      <label><span class="lbl">Emergency Contact Mobile</span>
        <input type="text" name="emergency_mobile">
      </label>
      <label><span class="lbl">Reset App Password (optional)</span>
        <input type="password" name="password" placeholder="Leave blank to keep existing">
      </label>
    </div>

    <label><span class="lbl">Address</span>
      <textarea name="address"></textarea>
    </label>

    <div class="form-actions">
      <a class="btn soft" id="cancelLink" href="list.php">Cancel</a>
      <button type="submit" class="primary">Save Changes</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewLink').href = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('cancelLink').href = 'view.php?id=' + encodeURIComponent(id);
  var form = document.getElementById('editDriverForm');

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }
  function setDate(inp, val) {
    if (inp._flatpickr) inp._flatpickr.setDate(val || '', false);
    else inp.value = val || '';
  }

  VaahanApi.get('drivers/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) { Vaahan.toast('Driver not found', 'error'); return; }
    var d = res.data;
    document.getElementById('editHeading').textContent = 'Edit · ' + d.full_name;
    form.full_name.value = d.full_name || '';
    form.mobile.value = d.mobile || '';
    form.email.value = d.email || '';
    setSel(form.employment_type, d.employment_type || 'employee');
    form.licence_number.value = d.licence_number || '';
    form.licence_class.value = d.licence_class || '';
    setDate(form.licence_issue, d.licence_issue);
    setDate(form.licence_expiry, d.licence_expiry);
    setDate(form.joining_date, d.joining_date);
    setSel(form.status, d.status || 'available');
    form.emergency_name.value = d.emergency_name || '';
    form.emergency_mobile.value = d.emergency_mobile || '';
    form.address.value = d.address || '';
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var rules = {
      full_name: { required: true, label: 'Full Name' },
      mobile: { required: true, mobile: true, label: 'Mobile' },
      email: { email: true, label: 'Email' },
      licence_number: { required: true, label: 'Licence Number' },
      licence_class: { required: true, label: 'Licence Class' },
      licence_expiry: { required: true, label: 'Licence Expiry Date' }
    };
    if (form.password.value !== '') rules.password = { minLength: 8, label: 'Password' };
    if (!VaahanValidate.checkForm(form, rules)) return;

    var payload = {
      full_name: form.full_name.value.trim(),
      mobile: form.mobile.value.trim(),
      email: form.email.value.trim(),
      employment_type: form.employment_type.value,
      licence_number: form.licence_number.value.trim(),
      licence_class: form.licence_class.value.trim(),
      licence_issue: form.licence_issue.value,
      licence_expiry: form.licence_expiry.value,
      joining_date: form.joining_date.value,
      status: form.status.value,
      emergency_name: form.emergency_name.value.trim(),
      emergency_mobile: form.emergency_mobile.value.trim(),
      address: form.address.value.trim()
    };
    if (form.password.value !== '') payload.password = form.password.value;

    VaahanApi.put('drivers/' + encodeURIComponent(id), payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Update failed');
        return;
      }
      Vaahan.toast('Driver updated', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + encodeURIComponent(id); }, 900);
    });
  });
})();
</script>

