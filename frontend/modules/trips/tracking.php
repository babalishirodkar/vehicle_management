<?php
$base     = '../../../';
$title    = 'Live Tracking';
$portal   = 'agency';
$active   = 'tracking';
$extraCss = array('frontend/assets/css/tracking.css');
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="pageintro between">
  <div>
    <div class="eyebrow">LIVE FLEET MAP</div>
    <h2>Active Trips Tracking</h2>
  </div>
  <div class="flex">
    <span class="tiny" id="lastRefreshLabel">Auto-refresh: 15s</span>
    <button type="button" class="btn soft small" id="refreshNowBtn">Refresh Now</button>
  </div>
</div>

<div class="cols2" style="grid-template-columns:340px minmax(0,1fr)">
  <section class="card pad" style="max-height:600px;overflow:auto">
    <h3 class="panel-title" style="margin-bottom:10px">Active Vehicles (<span id="activeCount">0</span>)</h3>
    <div id="activeList" class="stack">
      <p class="muted">Loading active trips...</p>
    </div>
  </section>

  <section class="card" style="overflow:hidden">
    <div id="liveMap" style="height:600px;width:100%"></div>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var map = L.map('liveMap').setView([15.4909, 73.8278], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);
  var markersLayer = L.layerGroup().addTo(map);
  var markerByTrip = {};
  var firstFit = true;

  function loadActive() {
    VaahanApi.get('admin/active-trips').then(function (res) {
      if (!res.ok || !res.data) return;
      var trips = res.data.active_trips || [];
      document.getElementById('activeCount').textContent = trips.length;
      document.getElementById('lastRefreshLabel').textContent = 'Updated: ' + new Date().toLocaleTimeString();

      markersLayer.clearLayers();
      markerByTrip = {};

      var listEl = document.getElementById('activeList');
      if (trips.length === 0) {
        listEl.innerHTML = '<p class="empty">No active trips on the road right now.</p>';
        return;
      }

      var bounds = [];
      listEl.innerHTML = trips.map(function (t) {
        var staleTag = t.is_gps_stale ? '<span class="badge warn">GPS Stale</span>' : '<span class="badge">Live</span>';
        if (t.last_lat !== null && t.last_lng !== null) {
          var pos = [t.last_lat, t.last_lng];
          bounds.push(pos);
          var marker = L.marker(pos).bindPopup(
            '<strong>' + Vaahan.esc(t.booking_number) + '</strong><br>' +
            Vaahan.esc(t.driver_name) + ' (' + Vaahan.esc(t.registration_number) + ')<br>' +
            'Status: ' + Vaahan.esc(t.status) + '<br>' +
            'Last fix: ' + Vaahan.formatDate(t.last_location_at)
          ).addTo(markersLayer);
          markerByTrip[t.id] = marker;
        }
        return '<div class="listitem js-trip-item" data-id="' + t.id + '" style="cursor:pointer">' +
          '<div class="between"><strong>' + Vaahan.esc(t.booking_number) + '</strong>' + staleTag + '</div>' +
          '<div class="tiny">' + Vaahan.esc(t.driver_name) + ' · ' + Vaahan.esc(t.registration_number) + '</div>' +
          '<div class="tiny">' + Vaahan.esc(t.pickup_address) + ' → ' + Vaahan.esc(t.destination_address) + '</div>' +
          '<div class="between" style="margin-top:6px">' + Vaahan.pill(t.status) + '<a class="link" href="view.php?id=' + t.id + '">Details →</a></div>' +
        '</div>';
      }).join('');

      if (firstFit && bounds.length > 0) {
        firstFit = false;
        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
      }
    });
  }

  document.getElementById('activeList').addEventListener('click', function (e) {
    var item = e.target.closest('.js-trip-item');
    if (!item || e.target.tagName === 'A') return;
    var m = markerByTrip[item.getAttribute('data-id')];
    if (m) {
      map.setView(m.getLatLng(), 15);
      m.openPopup();
    } else {
      Vaahan.toast('No GPS fix received yet for this trip', 'info');
    }
  });

  document.getElementById('refreshNowBtn').addEventListener('click', loadActive);
  loadActive();
  setInterval(loadActive, 15000);
})();
</script>

