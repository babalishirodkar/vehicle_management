<?php
$base   = '../../../';
$title  = 'Bookings';
$portal = 'agency';
$active = 'bookings';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">OPERATIONS</div>
    <h2>Bookings</h2>
  </div>
  <a class="btn primary" data-perm="bookings.create" href="new.php">+ New Booking</a>
</div>

<section class="card">
  <div class="filterbar">
    <input type="search" id="searchInput" placeholder="Search booking #, customer, pickup, drop...">
    <select id="statusFilter">
      <option value="">All Statuses</option>
      <option value="Confirmed">Confirmed</option>
      <option value="Awaiting Assignment">Awaiting Assignment</option>
      <option value="Assigned">Assigned</option>
      <option value="In Progress">In Progress</option>
      <option value="Completed">Completed</option>
      <option value="Cancelled">Cancelled</option>
      <option value="New">Enquiry (New)</option>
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
          <th>Customer</th>
          <th>Pickup Time</th>
          <th>Route</th>
          <th>Category</th>
          <th>Fare</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="bookingsBody">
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

  function loadBookings(page) {
    var p = page || 1;
    var query = 'bookings?page=' + p + '&per_page=10';
    if (searchInput.value.trim() !== '') query += '&search=' + encodeURIComponent(searchInput.value.trim());
    if (statusFilter.value !== '') query += '&status=' + encodeURIComponent(statusFilter.value);
    if (dateFrom.value !== '') query += '&date_from=' + encodeURIComponent(dateFrom.value);
    if (dateTo.value !== '') query += '&date_to=' + encodeURIComponent(dateTo.value);

    var tbody = document.getElementById('bookingsBody');
    tbody.innerHTML = '<tr><td colspan="8" class="muted">Loading...</td></tr>';

    VaahanApi.get(query).then(function (res) {
      if (!res.ok) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
        return;
      }
      var list = Array.isArray(res.data) ? res.data : [];
      if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty">No matching bookings found.</td></tr>';
        Vaahan.renderPagination('#pagination', null, loadBookings);
        return;
      }
      var canEdit = VaahanAuth.can('bookings', 'edit');
      tbody.innerHTML = list.map(function (b) {
        var locked = /In Progress|Completed|Cancelled/.test(b.status);
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(b.booking_number) + '</strong><div class="tiny">' + Vaahan.esc(b.trip_type_name || '') + '</div></td>' +
          '<td><strong>' + Vaahan.esc(b.customer_name) + '</strong><div class="tiny">' + Vaahan.esc(b.customer_mobile || b.customer_code) + '</div></td>' +
          '<td>' + Vaahan.formatDate(b.pickup_datetime) + '</td>' +
          '<td>' + Vaahan.esc(b.pickup_address) + '<div class="tiny">→ ' + Vaahan.esc(b.destination_address) + '</div></td>' +
          '<td>' + Vaahan.esc(b.category_name || '-') + '</td>' +
          '<td>₹' + Vaahan.esc(b.final_quoted_fare || 0) + '</td>' +
          '<td>' + Vaahan.pill(b.status) + '</td>' +
          '<td>' +
            '<a class="btn soft small" href="view.php?id=' + b.id + '">View</a> ' +
            (canEdit && !locked ? '<a class="btn outline small" href="edit.php?id=' + b.id + '">Edit</a>' : '') +
          '</td>' +
        '</tr>';
      }).join('');
      Vaahan.renderPagination('#pagination', res.meta, loadBookings);
    });
  }

  document.getElementById('searchBtn').addEventListener('click', function () { loadBookings(1); });
  jQuery('#statusFilter').on('change', function () { loadBookings(1); });
  searchInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') loadBookings(1); });

  loadBookings(1);
})();
</script>

