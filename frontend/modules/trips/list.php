<?php
$base   = '../../../';
$title  = 'Trips';
$portal = 'agency';
$active = 'trips';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">OPERATIONS</div>
    <h2>Trips</h2>
  </div>
  <a class="btn teal" href="tracking.php">Open Live Tracking Map</a>
</div>

<section class="card">
  <div class="filterbar">
    <input type="search" id="searchInput" placeholder="Search booking #, driver, vehicle...">
    <select id="statusFilter">
      <option value="">All Statuses</option>
      <option value="Assigned">Assigned</option>
      <option value="Reached Pickup">Reached Pickup</option>
      <option value="In Progress">In Progress</option>
      <option value="Paused">Paused</option>
      <option value="Completed">Completed</option>
      <option value="Cancelled">Cancelled</option>
    </select>
    <input type="date" id="dateFrom" placeholder="From Date" style="max-width:155px">
    <input type="date" id="dateTo" placeholder="To Date" style="max-width:155px">
    <button type="button" class="soft" id="searchBtn">Filter</button>
  </div>

  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Booking #</th>
          <th>Driver</th>
          <th>Vehicle</th>
          <th>Pickup Time</th>
          <th>Odometer (Start → End)</th>
          <th>Actual KM</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody id="tripsBody">
        <tr><td colspan="8" class="muted">Loading...</td></tr>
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
  var dateFrom = document.getElementById('dateFrom');
  var dateTo = document.getElementById('dateTo');

  function loadTrips(page) {
    var p = page || 1;
    var query = 'admin/trips?page=' + p + '&per_page=10';
    if (searchInput.value.trim() !== '') query += '&search=' + encodeURIComponent(searchInput.value.trim());
    if (statusFilter.value !== '') query += '&status=' + encodeURIComponent(statusFilter.value);
    if (dateFrom.value !== '') query += '&date_from=' + encodeURIComponent(dateFrom.value);
    if (dateTo.value !== '') query += '&date_to=' + encodeURIComponent(dateTo.value);

    var tbody = document.getElementById('tripsBody');
    tbody.innerHTML = '<tr><td colspan="8" class="muted">Loading...</td></tr>';

    VaahanApi.get(query).then(function (res) {
      if (!res.ok) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
        return;
      }
      var list = Array.isArray(res.data) ? res.data : [];
      if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty">No matching trips found.</td></tr>';
        Vaahan.renderPagination('#pagination', null, loadTrips);
        return;
      }
      tbody.innerHTML = list.map(function (t) {
        var odo = (t.start_odometer != null ? t.start_odometer : '-') + ' → ' + (t.end_odometer != null ? t.end_odometer : '-');
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(t.booking_number) + '</strong><div class="tiny">' + Vaahan.esc(t.customer_name) + '</div></td>' +
          '<td>' + Vaahan.esc(t.driver_name) + '</td>' +
          '<td>' + Vaahan.esc(t.registration_number) + '</td>' +
          '<td>' + Vaahan.formatDate(t.pickup_datetime) + '</td>' +
          '<td>' + Vaahan.esc(odo) + '</td>' +
          '<td>' + (t.actual_distance_km != null ? t.actual_distance_km + ' km' : '-') + '</td>' +
          '<td>' + Vaahan.pill(t.status) + '</td>' +
          '<td><a class="btn soft small" href="view.php?id=' + t.id + '">View</a></td>' +
        '</tr>';
      }).join('');
      Vaahan.renderPagination('#pagination', res.meta, loadTrips);
    });
  }

  document.getElementById('searchBtn').addEventListener('click', function () { loadTrips(1); });
  jQuery('#statusFilter').on('change', function () { loadTrips(1); });
  searchInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') loadTrips(1); });

  loadTrips(1);
})();
</script>

