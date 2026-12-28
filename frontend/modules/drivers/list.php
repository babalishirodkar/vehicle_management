<?php
$base = '../../../';
$title = 'Drivers';
$portal = 'agency';
$active = 'drivers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">FLEET MASTERS</div>
    <h2>Drivers</h2>
  </div>
  <a class="btn primary" data-perm="drivers.create" href="new.php">+ New Driver</a>
</div>

<section class="card">
  <div class="filterbar">
    <input type="search" id="searchInput" placeholder="Search name, mobile, licence #...">
    <select id="statusFilter">
      <option value="">All Statuses</option>
      <option value="available">Available</option>
      <option value="on_leave">On Leave</option>
      <option value="unavailable">Unavailable</option>
      <option value="suspended">Suspended</option>
      <option value="inactive">Inactive</option>
    </select>
    <button type="button" class="soft" id="searchBtn">Filter</button>
  </div>

  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Driver</th>
          <th>Mobile</th>
          <th>Type</th>
          <th>Licence </th>
          <th>Licence Expiry</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="driversBody">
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

    function loadDrivers(page) {
      var p = page || 1;
      var query = 'drivers?page=' + p + '&per_page=10';
      if (searchInput.value.trim() !== '') query += '&search=' + encodeURIComponent(searchInput.value.trim());
      if (statusFilter.value !== '') query += '&status=' + encodeURIComponent(statusFilter.value);

      var tbody = document.getElementById('driversBody');
      tbody.innerHTML = '<tr><td colspan="7" class="muted">Loading...</td></tr>';

      VaahanApi.get(query).then(function (res) {
        if (!res.ok) {
          tbody.innerHTML = '<tr><td colspan="7" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
          return;
        }
        var list = Array.isArray(res.data) ? res.data : [];
        if (list.length === 0) {
          tbody.innerHTML = '<tr><td colspan="7" class="empty">No matching drivers found.</td></tr>';
          Vaahan.renderPagination('#pagination', null, loadDrivers);
          return;
        }
        var canEdit = VaahanAuth.can('drivers', 'edit');
        tbody.innerHTML = list.map(function (d) {
          var empLabel = d.employment_type === 'contract' ? 'Freelance' : 'Team';
          return '<tr>' +
            '<td><strong>' + Vaahan.esc(d.full_name) + '</strong><div class="tiny">' + Vaahan.esc(d.email || '') + '</div></td>' +
            '<td>' + Vaahan.esc(d.mobile) + '</td>' +
            '<td>' + Vaahan.esc(empLabel) + '</td>' +
            '<td>' + Vaahan.esc(d.licence_number) + '<div class="tiny">' + Vaahan.esc(d.licence_class) + '</div></td>' +
            '<td>' + Vaahan.formatDate(d.licence_expiry) + '</td>' +
            '<td>' + Vaahan.pill(d.status) + '</td>' +
            '<td>' +
            '<a class="btn soft small" href="view.php?id=' + d.id + '">View</a> ' +
            (canEdit ? '<a class="btn outline small" href="edit.php?id=' + d.id + '">Edit</a>' : '') +
            '</td>' +
            '</tr>';
        }).join('');
        Vaahan.renderPagination('#pagination', res.meta, loadDrivers);
      });
    }

    document.getElementById('searchBtn').addEventListener('click', function () { loadDrivers(1); });
    jQuery('#statusFilter').on('change', function () { loadDrivers(1); });
    searchInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') loadDrivers(1); });

    loadDrivers(1);
  })();
</script>