<?php
$base   = '../../../';
$title  = 'User Details';
$portal = 'agency';
$active = 'users';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">ACCESS &amp; STAFF</div>
    <h2 id="userHeading">User Details</h2>
  </div>
  <div class="inline-actions">
    <a class="btn soft" href="list.php">Back to List</a>
    <a class="btn primary" id="editBtn" data-perm="users.edit" href="#">Edit User</a>
    <button type="button" class="soft danger" id="deleteBtn" data-perm="users.delete" hidden>Delete</button>
  </div>
</div>

<section class="card pad">
  <div id="userDetails" class="muted">Loading user details...</div>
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

  document.getElementById('editBtn').href = 'edit.php?id=' + encodeURIComponent(userId);

  Promise.all([
    VaahanApi.get('roles'),
    VaahanApi.get('users/' + userId)
  ]).then(function (results) {
    var rolesRes = results[0];
    var userRes  = results[1];
    var roleMap  = {};

    if (rolesRes.ok && Array.isArray(rolesRes.data)) {
      rolesRes.data.forEach(function (r) { roleMap[r.id] = r.name || r.code; });
    }

    var box = document.getElementById('userDetails');
    if (!userRes.ok || !userRes.data) {
      box.innerHTML = '<div class="empty">' + Vaahan.esc(userRes.message || 'User not found') + '</div>';
      return;
    }

    var u = userRes.data;
    document.getElementById('userHeading').textContent = u.name || 'User Details';
    if (VaahanAuth.can('users', 'delete')) {
      document.getElementById('deleteBtn').hidden = false;
    }

    box.innerHTML =
      '<div class="fieldgrid">' +
        '<div><div class="tiny muted">Full Name</div><strong>' + Vaahan.esc(u.name) + '</strong></div>' +
        '<div><div class="tiny muted">Mobile</div><strong>' + Vaahan.esc(u.mobile) + '</strong></div>' +
        '<div><div class="tiny muted">Email</div><strong>' + Vaahan.esc(u.email || '-') + '</strong></div>' +
        '<div><div class="tiny muted">Role</div><strong>' + Vaahan.esc(roleMap[u.role_id] || ('Role #' + u.role_id)) + '</strong></div>' +
        '<div><div class="tiny muted">Status</div><div>' + Vaahan.pill(u.status ? 'active' : 'inactive') + '</div></div>' +
        '<div><div class="tiny muted">Last Login</div><strong>' + (u.last_login_at ? Vaahan.formatDate(u.last_login_at) : 'Never') + '</strong></div>' +
        '<div><div class="tiny muted">Created</div><strong>' + Vaahan.formatDate(u.created_at) + '</strong></div>' +
        '<div><div class="tiny muted">Last Updated</div><strong>' + Vaahan.formatDate(u.updated_at) + '</strong></div>' +
      '</div>';

    document.getElementById('deleteBtn').addEventListener('click', function () {
      Vaahan.confirmAction('Delete User?', 'Remove "' + u.name + '" from your agency?').then(function (ok) {
        if (!ok) return;
        VaahanApi.del('users/' + userId).then(function (res) {
          if (!res.ok) {
            Vaahan.toast(res.message || 'Could not delete user', 'error');
            return;
          }
          Vaahan.toast('User deleted', 'success');
          window.location.href = 'list.php';
        });
      });
    });
  });
})();
</script>

