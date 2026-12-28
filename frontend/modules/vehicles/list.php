<?php
$base   = '../../../';
$title  = 'Vehicles';
$portal = 'agency';
$active = 'vehicles';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">FLEET MASTERS</div>
    <h2>Vehicles</h2>
  </div>
  <div class="flex">
    <a class="btn outline" href="categories.php">Categories</a>
    <a class="btn primary" data-perm="vehicles.create" href="new.php">+ New Vehicle</a>
  </div>
</div>

<section class="card">
  <div class="filterbar">
    <input type="search" id="searchInput" placeholder="Search registration #, make, model...">
    <select id="statusFilter">
      <option value="">All Statuses</option>
      <option value="available">Available</option>
      <option value="under_maintenance">Under Maintenance</option>
      <option value="unavailable">Unavailable</option>
      <option value="retired">Retired</option>
      <option value="inactive">Inactive</option>
    </select>
    <button type="button" class="soft" id="searchBtn">Filter</button>
  </div>

  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Registration #</th>
          <th>Vehicle</th>
          <th>Fuel</th>
          <th>Seats</th>
          <th>Odometer</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="vehiclesBody">
        <tr><td colspan="7" class="muted">Loading...</td></tr>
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

  function loadVehicles(page) {
    var p = page || 1;
    var query = 'vehicles?page=' + p + '&per_page=10';
    if (searchInput.value.trim() !== '') query += '&search=' + encodeURIComponent(searchInput.value.trim());
    if (statusFilter.value !== '') query += '&status=' + encodeURIComponent(statusFilter.value);

    var tbody = document.getElementById('vehiclesBody');
    tbody.innerHTML = '<tr><td colspan="7" class="muted">Loading...</td></tr>';

    VaahanApi.get(query).then(function (res) {
      if (!res.ok) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
        return;
      }
      var list = Array.isArray(res.data) ? res.data : [];
      if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty">No matching vehicles found.</td></tr>';
        Vaahan.renderPagination('#pagination', null, loadVehicles);
        return;
      }
      var canEdit = VaahanAuth.can('vehicles', 'edit');
      tbody.innerHTML = list.map(function (v) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(v.registration_number) + '</strong></td>' +
          '<td>' + Vaahan.esc(v.make + ' ' + v.model) + (v.year ? ' (' + v.year + ')' : '') + '</td>' +
          '<td>' + Vaahan.esc(v.fuel_type) + '</td>' +
          '<td>' + v.seating_capacity + '</td>' +
          '<td>' + (v.odometer != null ? v.odometer + ' km' : '-') + '</td>' +
          '<td>' + Vaahan.pill(v.status) + '</td>' +
          '<td>' +
            '<a class="btn soft small" href="view.php?id=' + v.id + '">View</a> ' +
            (canEdit ? '<a class="btn outline small" href="edit.php?id=' + v.id + '">Edit</a>' : '') +
          '</td>' +
        '</tr>';
      }).join('');
      Vaahan.renderPagination('#pagination', res.meta, loadVehicles);
    });
  }

  document.getElementById('searchBtn').addEventListener('click', function () { loadVehicles(1); });
  jQuery('#statusFilter').on('change', function () { loadVehicles(1); });
  searchInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') loadVehicles(1); });

  loadVehicles(1);
})();
</script>

