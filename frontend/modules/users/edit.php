<?php
$base   = '../../../';
$title  = 'Edit User';
$portal = 'agency';
$active = 'users';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">ACCESS &amp; STAFF</div>
    <h2>Edit Agency User</h2>
  </div>
  <a class="btn soft" href="list.php">Back to List</a>
</div>

<section class="card pad">
  <form id="editUserForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Full Name <span class="req">*</span></span>
        <input type="text" name="name" required>
      </label>
      <label><span class="lbl">Mobile <span class="req">*</span></span>
        <input type="text" name="mobile" required>
      </label>
      <label><span class="lbl">Email</span>
        <input type="email" name="email">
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
      <label><span class="lbl">New Password (optional)</span>
        <input type="password" name="password" placeholder="Leave blank to keep current password">
      </label>
    </div>

    <div class="form-actions">
      <a class="btn soft" id="cancelLink" href="list.php">Cancel</a>
      <button type="submit" class="primary">Save Changes</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var params = new URLSearchParams(window.location.search);
  var userId = params.get('id');
  if (!userId) {
    window.location.href = 'list.php';
    return;
  }
  document.getElementById('cancelLink').href = 'view.php?id=' + encodeURIComponent(userId);

  var form = document.getElementById('editUserForm');
  var roleSelect = document.getElementById('roleSelect');

  Promise.all([
    VaahanApi.get('roles'),
    VaahanApi.get('users/' + userId)
  ]).then(function (results) {
    var rolesRes = results[0];
    var userRes  = results[1];

    if (rolesRes.ok && Array.isArray(rolesRes.data)) {
      var agencyRoles = rolesRes.data.filter(function (r) {
        return r.code !== 'super_admin' && r.code !== 'saas_admin' && r.code !== 'driver';
      });
      roleSelect.innerHTML = agencyRoles.map(function (r) {
        return '<option value="' + r.id + '">' + Vaahan.esc(r.name) + '</option>';
      }).join('');
    }

    if (!userRes.ok || !userRes.data) {
      VaahanValidate.showErrors(form, null, userRes.message || 'User not found');
      return;
    }

    var u = userRes.data;
    form.name.value = u.name || '';
    form.mobile.value = u.mobile || '';
    form.email.value = u.email || '';
    form.role_id.value = u.role_id || '';
    form.status.value = u.status ? '1' : '0';

    if (window.jQuery && jQuery.fn.select2) {
      jQuery(form.role_id).trigger('change');
      jQuery(form.status).trigger('change');
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var rules = {
      name:    { required: true, label: 'Full Name' },
      mobile:  { required: true, phone: true, label: 'Mobile' },
      email:   { email: true, label: 'Email' },
      role_id: { required: true, label: 'Role' }
    };
    if (form.password.value !== '') {
      rules.password = { minLength: 8, label: 'New Password' };
    }
    var check = VaahanValidate.checkForm(form, rules);
    if (!check.ok) {
      VaahanValidate.showErrors(form, check.errors, 'Please fix the highlighted fields.');
      return;
    }

    var payload = {
      name:    form.name.value.trim(),
      mobile:  form.mobile.value.trim(),
      email:   form.email.value.trim(),
      role_id: parseInt(form.role_id.value, 10),
      status:  parseInt(form.status.value, 10)
    };
    if (form.password.value !== '') {
      payload.password = form.password.value;
    }

    VaahanApi.put('users/' + userId, payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not update user');
        return;
      }
      Vaahan.toast('User updated', 'success');
      window.location.href = 'view.php?id=' + encodeURIComponent(userId);
    });
  });
})();
</script>

