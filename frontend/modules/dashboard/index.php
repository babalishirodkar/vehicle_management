<?php
$base   = '../../../';
$title  = 'Agency Dashboard';
$portal = 'agency';
$active = 'dashboard';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="stack">
  <div id="dashHeading" hidden></div>
  <section class="cols4">
    <div class="card kpi"><span class="eyebrow">Today's Bookings</span><strong id="kpiBookings">-</strong><span class="tiny" id="kpiConfirmed">-</span></div>
    <div class="card kpi"><span class="eyebrow">Awaiting Assignment</span><strong id="kpiUnassigned">-</strong><span class="tiny">Needs driver &amp; vehicle</span></div>
    <div class="card kpi"><span class="eyebrow">Active Road Trips</span><strong id="kpiActiveTrips">-</strong><span class="tiny">Reached Pickup / In Progress</span></div>
    <div class="card kpi"><span class="eyebrow">Available Fleet</span><strong id="kpiFleet">-</strong><span class="tiny" id="kpiDriversNote">-</span></div>
  </section>

  <div class="cols2">
    <section class="card">
      <div class="pad between">
        <div>
          <h3 class="panel-title">Unassigned Bookings</h3>
          <div class="tiny">Confirmed bookings waiting for driver assignment</div>
        </div>
        <a class="btn soft small" href="../bookings/list.php">All Bookings</a>
      </div>
      <div class="tablewrap">
        <table>
          <thead><tr><th>Booking #</th><th>Customer</th><th>Pickup Time</th><th>Action</th></tr></thead>
          <tbody id="unassignedBody"><tr><td colspan="4" class="muted">Loading...</td></tr></tbody>
        </table>
      </div>
    </section>

    <section class="card">
      <div class="pad between">
        <div>
          <h3 class="panel-title">Pending Leave Requests</h3>
          <div class="tiny">Driver unavailability awaiting approval</div>
        </div>
        <a class="btn soft small" href="../drivers/list.php">All Drivers</a>
      </div>
      <div class="tablewrap">
        <table>
          <thead><tr><th>Driver</th><th>Type</th><th>Period</th><th>Action</th></tr></thead>
          <tbody id="leavesBody"><tr><td colspan="4" class="muted">Loading...</td></tr></tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="cols2">
    <section class="card">
      <div class="pad">
        <h3 class="panel-title">Stale GPS &amp; Pending Driver Offers</h3>
      </div>
      <div class="tablewrap">
        <table>
          <thead><tr><th>Type</th><th>Reference</th><th>Driver</th><th>Detail</th></tr></thead>
          <tbody id="opsAlertsBody"><tr><td colspan="4" class="muted">Loading...</td></tr></tbody>
        </table>
      </div>
    </section>

    <section class="card">
      <div class="pad">
        <h3 class="panel-title">Expiring Documents &amp; Licences (30 Days)</h3>
      </div>
      <div class="tablewrap">
        <table>
          <thead><tr><th>Entity</th><th>Document</th><th>Expiry Date</th><th>Action</th></tr></thead>
          <tbody id="docsBody"><tr><td colspan="4" class="muted">Loading...</td></tr></tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var user = VaahanAuth.getUser();
  if (user && user.organization_name) {
    document.getElementById('dashHeading').textContent = user.organization_name;
  }

  VaahanApi.get('admin/dashboard').then(function (res) {
    if (!res.ok || !res.data) {
      Vaahan.toast(res.message || 'Failed to load dashboard', 'error');
      return;
    }
    var k = res.data.kpis || {};
    var a = res.data.alerts || {};

    document.getElementById('kpiBookings').textContent = k.total_bookings || 0;
    document.getElementById('kpiConfirmed').textContent = (k.confirmed || 0) + ' confirmed · ' + (k.completed || 0) + ' completed';
    document.getElementById('kpiUnassigned').textContent = (k.confirmed || 0) + (k.awaiting_assignment || 0);
    document.getElementById('kpiActiveTrips').textContent = k.active_trips || 0;
    document.getElementById('kpiFleet').textContent = (k.available_vehicles || 0) + ' / ' + (k.total_vehicles || 0);
    document.getElementById('kpiDriversNote').textContent = (k.available_drivers || 0) + ' of ' + (k.total_drivers || 0) + ' drivers available';

    var unBody = document.getElementById('unassignedBody');
    var unList = a.unassigned_bookings || [];
    unBody.innerHTML = unList.length === 0
      ? '<tr><td colspan="4" class="empty">All bookings assigned.</td></tr>'
      : unList.map(function (b) {
          return '<tr><td><strong>' + Vaahan.esc(b.booking_number) + '</strong></td>' +
            '<td>' + Vaahan.esc(b.customer_name) + '</td>' +
            '<td>' + Vaahan.formatDate(b.pickup_datetime) + '</td>' +
            '<td><a class="btn soft small" href="../bookings/view.php?id=' + b.id + '">Assign</a></td></tr>';
        }).join('');

    var lvBody = document.getElementById('leavesBody');
    var lvList = a.pending_leave_requests || [];
    lvBody.innerHTML = lvList.length === 0
      ? '<tr><td colspan="4" class="empty">No pending leave requests.</td></tr>'
      : lvList.map(function (l) {
          return '<tr><td><strong>' + Vaahan.esc(l.driver_name) + '</strong></td>' +
            '<td>' + Vaahan.pill(l.type) + '</td>' +
            '<td>' + Vaahan.formatDate(l.start_datetime) + ' → ' + Vaahan.formatDate(l.end_datetime) + '</td>' +
            '<td><a class="btn soft small" href="../drivers/view.php?id=' + l.driver_id + '">Review</a></td></tr>';
        }).join('');

    var opsRows = [];
    (a.stale_gps_trips || []).forEach(function (s) {
      opsRows.push('<tr><td>' + Vaahan.pill('Stale GPS') + '</td><td>' + Vaahan.esc(s.booking_number) + '</td><td>' + Vaahan.esc(s.driver_name) + '</td><td>' + Vaahan.esc(s.registration_number) + '</td></tr>');
    });
    (a.pending_driver_responses || []).forEach(function (p) {
      opsRows.push('<tr><td>' + Vaahan.pill('Pending Offer') + '</td><td>' + Vaahan.esc(p.booking_number) + '</td><td>' + Vaahan.esc(p.driver_name) + '</td><td>' + Vaahan.formatDate(p.pickup_datetime) + '</td></tr>');
    });
    document.getElementById('opsAlertsBody').innerHTML = opsRows.length ? opsRows.join('') : '<tr><td colspan="4" class="empty">No operational alerts.</td></tr>';

    var docRows = [];
    (a.expiring_driver_licences || []).forEach(function (d) {
      docRows.push('<tr><td>' + Vaahan.esc(d.full_name) + '</td><td>Driving Licence</td><td>' + Vaahan.formatDate(d.licence_expiry) + '</td><td><a class="btn soft small" href="../drivers/view.php?id=' + d.id + '">View</a></td></tr>');
    });
    (a.expiring_vehicle_documents || []).forEach(function (v) {
      docRows.push('<tr><td>' + Vaahan.esc(v.registration_number) + '</td><td>' + Vaahan.esc(v.document_type) + '</td><td>' + Vaahan.formatDate(v.expiry_date) + '</td><td><a class="btn soft small" href="../vehicles/view.php?id=' + v.vehicle_id + '">View</a></td></tr>');
    });
    document.getElementById('docsBody').innerHTML = docRows.length ? docRows.join('') : '<tr><td colspan="4" class="empty">No expiring documents.</td></tr>';
  });
})();
</script>

