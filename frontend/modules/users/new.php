<?php
$base   = '../../../';
$title  = 'New User';
$portal = 'agency';
$active = 'users';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">ACCESS &amp; STAFF</div>
    <h2>Add Agency User</h2>
  </div>
  <a class="btn soft" href="list.php">Back to List</a>
</div>

<section class="card pad">
  <form id="newUserForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Full Name <span class="req">*</span></span>
        <input type="text" name="name" placeholder="e.g. Priya Sharma" required>
      </label>
      <label><span class="lbl">Mobile <span class="req">*</span></span>
        <input type="text" name="mobile" placeholder="10-digit mobile" required>
      </label>
      <label><span class="lbl">Email</span>
        <input type="email" name="email" placeholder="user@agency.com">
      </label>
      <label><span class="lbl">Role <span class="req">*</span></span>
        <select name="role_id" id="roleSelect" required>
          <option value="">Loading roles...</option>
        </select>
      </label>
      <label><span class="lbl">Status</span>
        <select name="status">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </label>
      <label><span class="lbl">Password <span class="req">*</span></span>
        <input type="password" name="password" placeholder="Min 8 characters" required>
      </label>
    </div>

    <div class="form-actions">
      <a class="btn soft" href="list.php">Cancel</a>
      <button type="submit" class="primary">Create User</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('newUserForm');
  var roleSelect = document.getElementById('roleSelect');

  VaahanApi.get('roles').then(function (res) {
    if (!res.ok || !Array.isArray(res.data)) {
      roleSelect.innerHTML = '<option value="">Failed to load roles</option>';
      return;
    }
    var agencyRoles = res.data.filter(function (r) {
      return r.code !== 'super_admin' && r.code !== 'saas_admin' && r.code !== 'driver';
    });
    roleSelect.innerHTML = agencyRoles.map(function (r) {
      return '<option value="' + r.id + '">' + Vaahan.esc(r.name) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) {
      jQuery(roleSelect).trigger('change');
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var rules = {
      name:     { required: true, label: 'Full Name' },
      mobile:   { required: true, phone: true, label: 'Mobile' },
      email:    { email: true, label: 'Email' },
      role_id:  { required: true, label: 'Role' },
      password: { required: true, minLength: 8, label: 'Password' }
    };
    var check = VaahanValidate.checkForm(form, rules);
    if (!check.ok) {
      VaahanValidate.showErrors(form, check.errors, 'Please fix the highlighted fields.');
      return;
    }

    var payload = {
      name:     form.name.value.trim(),
      mobile:   form.mobile.value.trim(),
      email:    form.email.value.trim(),
      role_id:  parseInt(form.role_id.value, 10),
      status:   parseInt(form.status.value, 10),
      password: form.password.value
    };

    VaahanApi.post('users', payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not create user');
        return;
      }
      Vaahan.toast('User created successfully', 'success');
      window.location.href = 'list.php';
    });
  });
})();
</script>

