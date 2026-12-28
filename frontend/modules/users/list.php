<?php
$base   = '../../../';
$title  = 'Users';
$portal = 'agency';
$active = 'users';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">ACCESS &amp; STAFF</div>
    <h2>Agency Users</h2>
  </div>
  <a class="btn primary" data-perm="users.create" href="new.php">+ New User</a>
</div>

<section class="card">
  <div class="filterbar">
    <input type="search" id="searchInput" placeholder="Search name, mobile, email...">
    <select id="statusFilter">
      <option value="">All Statuses</option>
      <option value="1">Active</option>
      <option value="0">Inactive</option>
    </select>
    <button type="button" class="soft" id="searchBtn">Filter</button>
  </div>

  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Mobile</th>
          <th>Email</th>
          <th>Role</th>
          <th>Last Login</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="usersBody">
        <tr>
          <td colspan="7" class="muted">Loading...</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div id="pagination"></div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var searchInput = document.getElementById('searchInput');
  var statusFilter = document.getElementById('statusFilter');
  var roleMap = {};

  function loadRoles() {
    return VaahanApi.get('roles').then(function (res) {
      if (res.ok && Array.isArray(res.data)) {
        res.data.forEach(function (r) {
          roleMap[r.id] = r.name || r.code;
        });
      }
    });
  }

  function loadUsers(page) {
    var p = page || 1;
    var query = 'users?page=' + p + '&per_page=10';
    if (searchInput.value.trim() !== '') query += '&search=' + encodeURIComponent(searchInput.value.trim());
    if (statusFilter.value !== '') query += '&status=' + encodeURIComponent(statusFilter.value);

    var tbody = document.getElementById('usersBody');
    tbody.innerHTML = '<tr><td colspan="7" class="muted">Loading...</td></tr>';

    VaahanApi.get(query).then(function (res) {
      if (!res.ok) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">' + Vaahan.esc(res.message || 'Failed to load users') + '</td></tr>';
        return;
      }
      var list = Array.isArray(res.data) ? res.data : [];
      if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">No matching users found.</td></tr>';
        Vaahan.renderPagination('#pagination', null, loadUsers);
        return;
      }
      var canEdit = VaahanAuth.can('users', 'edit');
      var canDelete = VaahanAuth.can('users', 'delete');

      tbody.innerHTML = list.map(function (u) {
        var statusPill = u.status ? Vaahan.pill('active') : Vaahan.pill('inactive');
        var roleName = roleMap[u.role_id] || ('Role #' + u.role_id);
        var actions = '<a class="btn soft sm" href="view.php?id=' + u.id + '">View</a>';
        if (canEdit) {
          actions += ' <a class="btn soft sm" href="edit.php?id=' + u.id + '">Edit</a>';
        }
        if (canDelete) {
          actions += ' <button type="button" class="soft sm danger js-del-user" data-id="' + u.id + '" data-name="' + Vaahan.esc(u.name) + '">Delete</button>';
        }
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(u.name) + '</strong></td>' +
          '<td>' + Vaahan.esc(u.mobile) + '</td>' +
          '<td>' + Vaahan.esc(u.email || '-') + '</td>' +
          '<td>' + Vaahan.esc(roleName) + '</td>' +
          '<td>' + (u.last_login_at ? Vaahan.formatDate(u.last_login_at) : '<span class="muted">Never</span>') + '</td>' +
          '<td>' + statusPill + '</td>' +
          '<td class="actions-cell">' + actions + '</td>' +
        '</tr>';
      }).join('');

      Vaahan.renderPagination('#pagination', res.meta, loadUsers);
    });
  }

  document.getElementById('usersBody').addEventListener('click', function (e) {
    var btn = e.target.closest('.js-del-user');
    if (!btn) return;
    var id = btn.getAttribute('data-id');
    var name = btn.getAttribute('data-name');
    Vaahan.confirmAction('Delete User?', 'Remove "' + name + '" from your agency?').then(function (confirmed) {
      if (!confirmed) return;
      VaahanApi.del('users/' + id).then(function (res) {
        if (!res.ok) {
          Vaahan.toast(res.message || 'Could not delete user', 'error');
          return;
        }
        Vaahan.toast('User deleted', 'success');
        loadUsers(1);
      });
    });
  });

  document.getElementById('searchBtn').addEventListener('click', function () { loadUsers(1); });
  searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); loadUsers(1); }
  });
  statusFilter.addEventListener('change', function () { loadUsers(1); });

  loadRoles().then(function () { loadUsers(1); });
})();
</script>

