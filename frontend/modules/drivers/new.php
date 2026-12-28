<?php
$base   = '../../../';
$title  = 'New Driver';
$portal = 'agency';
$active = 'drivers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">FLEET MASTERS</div>
    <h2>Add Driver</h2>
  </div>
  <a class="btn soft" href="list.php">Back to List</a>
</div>

<section class="card pad">
  <form id="newDriverForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Full Name <span class="req">*</span></span>
        <input type="text" name="full_name" placeholder="e.g. Mukesh Sawant" required>
      </label>
      <label><span class="lbl">Mobile <span class="req">*</span></span>
        <input type="text" name="mobile" placeholder="10-digit mobile" required>
      </label>
      <label><span class="lbl">Email</span>
        <input type="email" name="email" placeholder="driver@example.com">
      </label>
      <label><span class="lbl">Employment Type</span>
        <select name="employment_type">
          <option value="employee">Team Driver (Employee)</option>
          <option value="contract">Freelance Driver (Contract)</option>
        </select>
      </label>
      <label><span class="lbl">Licence Number <span class="req">*</span></span>
        <input type="text" name="licence_number" placeholder="e.g. GA01-2020-001234" required>
      </label>
      <label><span class="lbl">Licence Class <span class="req">*</span></span>
        <input type="text" name="licence_class" placeholder="e.g. LMV-TR" required>
      </label>
      <label><span class="lbl">Licence Issue Date</span>
        <input type="date" name="licence_issue">
      </label>
      <label><span class="lbl">Licence Expiry Date <span class="req">*</span></span>
        <input type="date" name="licence_expiry" required>
      </label>
      <label><span class="lbl">Joining Date</span>
        <input type="date" name="joining_date" value="<?= gmdate('Y-m-d') ?>">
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
      <label><span class="lbl">Mobile App Password (min 8 chars, optional)</span>
        <input type="password" name="password" placeholder="Leave blank if no app login yet">
      </label>
    </div>

    <label><span class="lbl">Address</span>
      <textarea name="address" placeholder="Driver residential address"></textarea>
    </label>

    <div class="form-actions">
      <a class="btn soft" href="list.php">Cancel</a>
      <button type="submit" class="primary">Add Driver</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('newDriverForm');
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
    if (form.password.value !== '') {
      rules.password = { minLength: 8, label: 'Password' };
    }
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
    if (form.password.value !== '') {
      payload.password = form.password.value;
    }

    VaahanApi.post('drivers', payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not add driver');
        return;
      }
      Vaahan.toast('Driver added', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + res.data.id; }, 900);
    });
  });
})();
</script>

