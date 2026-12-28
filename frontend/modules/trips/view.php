<?php
$base   = '../../../';
$title  = 'Trip Details';
$portal = 'agency';
$active = 'trips';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="pageintro between">
  <div>
    <div class="eyebrow">TRIP DETAILS</div>
    <h2 id="tripHeading">Loading Trip...</h2>
  </div>
  <a class="btn soft" href="list.php">Back to Trips</a>
</div>

<div class="stack">
  <section class="cols3">
    <div class="card kpi"><span class="eyebrow">Trip Status</span><strong id="kpiStatus" style="font-size:20px">-</strong><span class="tiny" id="kpiStarted">-</span></div>
    <div class="card kpi"><span class="eyebrow">Driver &amp; Vehicle</span><strong id="kpiDriver" style="font-size:18px">-</strong><span class="tiny" id="kpiVehicle">-</span></div>
    <div class="card kpi"><span class="eyebrow">Actual Distance</span><strong id="kpiDist">-</strong><span class="tiny" id="kpiOdo">-</span></div>
  </section>

  <div class="cols2">
    <section class="card pad">
      <h3 class="panel-title">Route Playback Map</h3>
      <hr class="divider">
      <div id="tripMap" style="height:340px;border-radius:12px;border:1px solid var(--line)"></div>
    </section>

    <section class="card pad">
      <h3 class="panel-title">Status Timeline</h3>
      <hr class="divider">
      <div class="tablewrap">
        <table>
          <thead><tr><th>Status</th><th>Time</th><th>Notes</th></tr></thead>
          <tbody id="logsBody"><tr><td colspan="3" class="muted">Loading...</td></tr></tbody>
        </table>
      </div>
    </section>
  </div>

  <section class="card pad" data-perm="trips.edit">
    <h3 class="panel-title">Admin Trip Correction</h3>
    <hr class="divider">
    <form id="correctForm" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="fieldgrid">
        <label><span class="lbl">Status</span>
          <select name="status">
            <option value="Assigned">Assigned</option>
            <option value="Reached Pickup">Reached Pickup</option>
            <option value="In Progress">In Progress</option>
            <option value="Paused">Paused</option>
            <option value="Completed">Completed</option>
            <option value="Cancelled">Cancelled</option>
          </select>
        </label>
        <label><span class="lbl">Reason <span class="req">*</span></span>
          <input type="text" name="reason" placeholder="Mandatory audit reason" required>
        </label>
        <label><span class="lbl">Start Odometer</span>
          <input type="number" name="start_odometer" min="0">
        </label>
        <label><span class="lbl">End Odometer</span>
          <input type="number" name="end_odometer" min="0">
        </label>
      </div>
      <div class="form-actions">
        <button type="submit" class="primary">Save Correction</button>
      </div>
    </form>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  var map = L.map('tripMap').setView([15.4909, 73.8278], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);
  var routeLayer = L.layerGroup().addTo(map);

  var form = document.getElementById('correctForm');

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }

  function loadTrip() {
    VaahanApi.get('admin/trips/' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok || !res.data) { Vaahan.toast('Trip not found', 'error'); return; }
      var t = res.data.trip || {};
      var b = res.data.booking || {};
      var d = res.data.driver || {};
      var v = res.data.vehicle || {};

      document.getElementById('tripHeading').textContent = (b.booking_number || 'Trip #' + t.id) + ' · ' + (b.customer_name || '');
      document.getElementById('kpiStatus').innerHTML = Vaahan.pill(t.status);
      document.getElementById('kpiStarted').textContent = 'Started: ' + Vaahan.formatDate(t.started_at);
      document.getElementById('kpiDriver').textContent = d.full_name || '-';
      document.getElementById('kpiVehicle').textContent = (v.registration_number || '-') + ' · ' + (v.make || '');
      document.getElementById('kpiDist').textContent = t.actual_distance_km != null ? (t.actual_distance_km + ' km') : '-';
      document.getElementById('kpiOdo').textContent = 'Odo: ' + (t.start_odometer != null ? t.start_odometer : '-') + ' → ' + (t.end_odometer != null ? t.end_odometer : '-');

      setSel(form.status, t.status || 'Assigned');
      form.start_odometer.value = t.start_odometer != null ? t.start_odometer : '';
      form.end_odometer.value = t.end_odometer != null ? t.end_odometer : '';

      var logs = res.data.status_logs || [];
      document.getElementById('logsBody').innerHTML = logs.length === 0
        ? '<tr><td colspan="3" class="empty">No status events yet.</td></tr>'
        : logs.map(function (l) {
            return '<tr><td>' + Vaahan.pill(l.status) + '</td><td>' + Vaahan.formatDate(l.recorded_at) + '</td><td>' + Vaahan.esc(l.notes || '-') + '</td></tr>';
          }).join('');
    });

    VaahanApi.get('admin/trips/' + encodeURIComponent(id) + '/locations').then(function (res) {
      routeLayer.clearLayers();
      var pts = (res.ok && Array.isArray(res.data)) ? res.data : [];
      if (pts.length === 0) return;
      var latlngs = pts.map(function (p) { return [p.lat, p.lng]; });
      var poly = L.polyline(latlngs, { color: '#078f82', weight: 4 }).addTo(routeLayer);
      L.marker(latlngs[0]).bindPopup('Start').addTo(routeLayer);
      L.marker(latlngs[latlngs.length - 1]).bindPopup('Last Position').addTo(routeLayer);
      map.fitBounds(poly.getBounds(), { padding: [24, 24] });
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, { reason: { required: true, label: 'Reason' } })) return;
    VaahanApi.post('admin/trips/' + encodeURIComponent(id) + '/correct', {
      status: form.status.value,
      start_odometer: form.start_odometer.value,
      end_odometer: form.end_odometer.value,
      reason: form.reason.value.trim()
    }).then(function (res) {
      if (!res.ok) { VaahanValidate.showErrors(form, res.errors, res.message || 'Correction failed'); return; }
      form.reason.value = '';
      Vaahan.toast('Trip corrected', 'success');
      loadTrip();
    });
  });

  loadTrip();
})();
</script>

