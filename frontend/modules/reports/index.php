<?php
$base   = '../../../';
$title  = 'Reports';
$portal = 'agency';
$active = 'reports';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">ANALYTICS &amp; EXPORTS</div>
    <h2 id="reportHeading">Bookings Report</h2>
  </div>
  <button type="button" class="teal small" id="exportCsvBtn">Export CSV</button>
</div>

<section class="card">
  <div class="filterbar">
    <select id="reportType" style="min-width:190px">
      <option value="bookings">Bookings Report</option>
      <option value="trips">Trips Report</option>
      <option value="drivers">Drivers Report</option>
      <option value="vehicles">Vehicles Report</option>
    </select>
    <input type="date" id="dateFrom" value="<?= gmdate('Y-m-01') ?>" style="max-width:165px">
    <input type="date" id="dateTo" value="<?= gmdate('Y-m-d') ?>" style="max-width:165px">
    <span id="statusFilterWrap">
      <select id="statusFilter" style="min-width:170px">
        <option value="">All Statuses</option>
      </select>
    </span>
    <button type="button" class="soft" id="filterBtn">Apply</button>
  </div>

  <div class="tablewrap">
    <table>
      <thead id="reportHead"></thead>
      <tbody id="reportBody">
        <tr><td class="muted">Loading...</td></tr>
      </tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var reportTypeEl     = document.getElementById('reportType');
  var dateFromEl       = document.getElementById('dateFrom');
  var dateToEl         = document.getElementById('dateTo');
  var statusFilterEl   = document.getElementById('statusFilter');
  var statusFilterWrap = document.getElementById('statusFilterWrap');
  var reportHeadingEl  = document.getElementById('reportHeading');
  var reportHeadEl     = document.getElementById('reportHead');
  var reportBodyEl     = document.getElementById('reportBody');

  var REPORTS = {
    bookings: {
      title: 'Bookings Report',
      endpoint: 'reports/bookings',
      statuses: ['Confirmed', 'Awaiting Assignment', 'Assigned', 'In Progress', 'Completed', 'Cancelled'],
      headers: ['Booking #', 'Customer', 'Pickup Time', 'Route', 'Category', 'Est. KM', 'Fare', 'Status'],
      renderRow: function (b) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(b.booking_number) + '</strong><div class="tiny">' + Vaahan.esc(b.trip_type || '') + '</div></td>' +
          '<td>' + Vaahan.esc(b.customer_name) + '</td>' +
          '<td>' + Vaahan.formatDate(b.pickup_datetime) + '</td>' +
          '<td>' + Vaahan.esc(b.pickup_address) + '<div class="tiny">&rarr; ' + Vaahan.esc(b.destination_address) + '</div></td>' +
          '<td>' + Vaahan.esc(b.category_name) + '</td>' +
          '<td>' + Vaahan.esc(b.estimated_distance_km != null ? b.estimated_distance_km : '-') + '</td>' +
          '<td>&#8377;' + Vaahan.esc(b.final_quoted_fare != null ? b.final_quoted_fare : '0') + '</td>' +
          '<td>' + Vaahan.pill(b.status) + '</td>' +
        '</tr>';
      }
    },
    trips: {
      title: 'Trips Report',
      endpoint: 'reports/trips',
      statuses: ['Assigned', 'Reached Pickup', 'In Progress', 'Paused', 'Completed', 'Cancelled'],
      headers: ['Booking #', 'Driver', 'Vehicle', 'Pickup Time', 'Start &rarr; End Odo', 'Actual KM', 'Status'],
      renderRow: function (t) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(t.booking_number) + '</strong><div class="tiny">' + Vaahan.esc(t.customer_name || '') + '</div></td>' +
          '<td>' + Vaahan.esc(t.driver_name) + '</td>' +
          '<td>' + Vaahan.esc(t.registration_number) + '</td>' +
          '<td>' + Vaahan.formatDate(t.pickup_datetime) + '</td>' +
          '<td>' + (t.start_odometer != null ? t.start_odometer : '-') + ' &rarr; ' + (t.end_odometer != null ? t.end_odometer : '-') + '</td>' +
          '<td>' + (t.actual_distance_km != null ? t.actual_distance_km + ' km' : '-') + '</td>' +
          '<td>' + Vaahan.pill(t.status) + '</td>' +
        '</tr>';
      }
    },
    drivers: {
      title: 'Drivers Report',
      endpoint: 'reports/drivers',
      statuses: null,
      headers: ['Driver', 'Type', 'Assignments', 'Accepted / Rejected', 'Completed / Cancelled', 'Total KM', 'Status'],
      renderRow: function (d) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(d.full_name) + '</strong><div class="tiny">' + Vaahan.esc(d.mobile || '') + '</div></td>' +
          '<td>' + (d.employment_type === 'contract' ? 'Freelance' : 'Team') + '</td>' +
          '<td>' + (d.total_assignments || 0) + '</td>' +
          '<td>' + (d.accepted_count || 0) + ' / ' + (d.rejected_count || 0) + '</td>' +
          '<td>' + (d.completed_trips || 0) + ' / ' + (d.cancelled_trips || 0) + '</td>' +
          '<td>' + (d.total_distance_km || 0) + ' km</td>' +
          '<td>' + Vaahan.pill(d.status) + '</td>' +
        '</tr>';
      }
    },
    vehicles: {
      title: 'Vehicles Report',
      endpoint: 'reports/vehicles',
      statuses: null,
      headers: ['Registration #', 'Vehicle', 'Category', 'Total Trips', 'Completed Trips', 'Total KM', 'Odometer', 'Status'],
      renderRow: function (v) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(v.registration_number) + '</strong></td>' +
          '<td>' + Vaahan.esc((v.make || '') + ' ' + (v.model || '')) + '</td>' +
          '<td>' + Vaahan.esc(v.category_name) + '</td>' +
          '<td>' + (v.total_trips || 0) + '</td>' +
          '<td>' + (v.completed_trips || 0) + '</td>' +
          '<td>' + (v.total_distance_km || 0) + ' km</td>' +
          '<td>' + (v.odometer != null ? v.odometer + ' km' : '-') + '</td>' +
          '<td>' + Vaahan.pill(v.status) + '</td>' +
        '</tr>';
      }
    }
  };

  function syncReportUI() {
    var cfg = REPORTS[reportTypeEl.value] || REPORTS.bookings;
    reportHeadingEl.textContent = cfg.title;
    reportHeadEl.innerHTML = '<tr>' + cfg.headers.map(function (h) {
      return '<th>' + h + '</th>';
    }).join('') + '</tr>';

    if (Array.isArray(cfg.statuses)) {
      statusFilterWrap.style.display = '';
      statusFilterEl.innerHTML = '<option value="">All Statuses</option>' + cfg.statuses.map(function (s) {
        return '<option value="' + Vaahan.esc(s) + '">' + Vaahan.esc(s) + '</option>';
      }).join('');
      statusFilterEl.value = '';
      if (window.jQuery && jQuery.fn.select2) {
        jQuery(statusFilterEl).trigger('change.select2');
      }
    } else {
      statusFilterWrap.style.display = 'none';
      statusFilterEl.value = '';
    }
  }

  function buildQuery() {
    var cfg = REPORTS[reportTypeEl.value] || REPORTS.bookings;
    var q = [];
    if (dateFromEl.value) q.push('date_from=' + encodeURIComponent(dateFromEl.value));
    if (dateToEl.value) q.push('date_to=' + encodeURIComponent(dateToEl.value));
    if (Array.isArray(cfg.statuses) && statusFilterEl.value) {
      q.push('status=' + encodeURIComponent(statusFilterEl.value));
    }
    return cfg.endpoint + (q.length ? '?' + q.join('&') : '');
  }

  function loadReport() {
    var cfg = REPORTS[reportTypeEl.value] || REPORTS.bookings;
    var cols = cfg.headers.length;
    reportBodyEl.innerHTML = '<tr><td colspan="' + cols + '" class="muted">Loading...</td></tr>';

    VaahanApi.get(buildQuery()).then(function (res) {
      if (!res.ok) {
        reportBodyEl.innerHTML = '<tr><td colspan="' + cols + '" class="empty">' + Vaahan.esc(res.message || 'Failed to load report') + '</td></tr>';
        return;
      }
      var list = Array.isArray(res.data) ? res.data : [];
      if (list.length === 0) {
        reportBodyEl.innerHTML = '<tr><td colspan="' + cols + '" class="empty">No records for selected filters.</td></tr>';
        return;
      }
      reportBodyEl.innerHTML = list.map(cfg.renderRow).join('');
    });
  }

  reportTypeEl.addEventListener('change', function () {
    syncReportUI();
    loadReport();
  });
  if (window.jQuery) {
    jQuery(reportTypeEl).on('change', function () {
      syncReportUI();
      loadReport();
    });
  }

  document.getElementById('filterBtn').addEventListener('click', loadReport);
  document.getElementById('exportCsvBtn').addEventListener('click', function () {
    var type = reportTypeEl.value || 'bookings';
    var ep = buildQuery();
    ep += (ep.indexOf('?') === -1 ? '?' : '&') + 'export=csv';
    fetch(VaahanApi.buildUrl(ep), {
      headers: { 'Authorization': 'Bearer ' + VaahanAuth.getToken() }
    }).then(function (r) {
      if (!r.ok) throw new Error('Export failed');
      return r.blob();
    }).then(function (blob) {
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = type + '-report.csv';
      a.click();
    }).catch(function () {
      Vaahan.toast('Could not export CSV', 'error');
    });
  });

  syncReportUI();
  loadReport();
})();
</script>

