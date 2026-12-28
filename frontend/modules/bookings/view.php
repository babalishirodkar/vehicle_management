<?php
$base   = '../../../';
$title  = 'Booking Details';
$portal = 'agency';
$active = 'bookings';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">BOOKING DETAILS</div>
    <h2 id="bkgHeading">Loading Booking...</h2>
  </div>
  <div class="flex">
    <a class="btn teal small" data-perm="bookings.edit" id="editLink" href="#">Edit Booking</a>
    <button type="button" class="outline small" data-perm="bookings.create" id="dupBtn">Duplicate</button>
    <button type="button" class="danger small" data-perm="bookings.delete" id="cancelOpenBtn" hidden>Cancel Booking</button>
    <a class="btn soft small" href="list.php">Back to List</a>
  </div>
</div>

<div class="stack">
  <section class="cols3">
    <div class="card kpi"><span class="eyebrow">Status</span><strong id="kpiStatus" style="font-size:20px">-</strong><span class="tiny" id="kpiPickup">-</span></div>
    <div class="card kpi"><span class="eyebrow">Customer</span><strong id="kpiCustomer" style="font-size:18px">-</strong><span class="tiny" id="kpiCustMobile">-</span></div>
    <div class="card kpi"><span class="eyebrow">Quoted Fare</span><strong id="kpiFare">-</strong><span class="tiny" id="kpiDist">-</span></div>
  </section>

  <section class="card pad">
    <h3 class="panel-title">Journey &amp; Booking Details</h3>
    <hr class="divider">
    <div class="tablewrap">
      <table>
        <thead><tr><th>Property</th><th>Value</th></tr></thead>
        <tbody id="detailBody"><tr><td colspan="2" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>

  <section class="card pad" id="assignSection" data-perm="assignments.create">
    <div class="between">
      <div>
        <h3 class="panel-title">Driver &amp; Vehicle Assignment</h3>
        <div class="tiny" id="assignSub">Check availability &amp; smart nearby-drop matches</div>
      </div>
      <button type="button" class="btn soft small" id="refreshAvailBtn">Refresh Availability</button>
    </div>
    <hr class="divider">

    <div id="currentAssignBox" style="margin-bottom:14px"></div>

    <div id="smartMatchesWrap" style="margin-bottom:16px" hidden>
      <h4 class="panel-title" style="margin-bottom:8px">Smart Nearby-Drop Matches</h4>
      <div class="tablewrap">
        <table>
          <thead><tr><th>Driver</th><th>Vehicle</th><th>Current Drop</th><th>Distance to Pickup</th><th>Free Before</th><th>Action</th></tr></thead>
          <tbody id="smartMatchesBody"></tbody>
        </table>
      </div>
    </div>

    <form id="assignForm" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="fieldgrid">
        <label><span class="lbl">Available Driver <span class="req">*</span></span>
          <select name="driver_id" id="availDriverSelect" required>
            <option value="">Loading...</option>
          </select>
        </label>
        <label><span class="lbl">Available Vehicle <span class="req">*</span></span>
          <select name="vehicle_id" id="availVehicleSelect" required>
            <option value="">Loading...</option>
          </select>
        </label>
        <label><span class="lbl">Agreed Driver Amount (₹, optional)</span>
          <input type="number" name="driver_fixed_amount" step="0.01" min="0" value="0">
        </label>
        <label id="reassignReasonWrap" hidden><span class="lbl">Reassignment Reason <span class="req">*</span></span>
          <input type="text" name="reason" placeholder="Reason for reassignment">
        </label>
      </div>
      <div class="form-actions">
        <button type="button" class="danger small" id="unassignBtn" hidden>Cancel Assignment</button>
        <button type="submit" class="primary" id="assignSubmitBtn">Assign Driver &amp; Vehicle</button>
      </div>
    </form>
  </section>

  <section class="card pad" id="cancelBox" hidden>
    <h3 class="panel-title">Cancel Booking</h3>
    <hr class="divider">
    <form id="cancelForm" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <div class="fieldgrid">
        <label><span class="lbl">Cancellation Reason <span class="req">*</span></span>
          <select name="cancellation_reason_id" id="cancelReasonSelect" required></select>
        </label>
        <label><span class="lbl">Notes</span>
          <input type="text" name="cancellation_notes" placeholder="Optional details">
        </label>
      </div>
      <div class="form-actions">
        <button type="button" class="soft" id="cancelCloseBtn">Close</button>
        <button type="submit" class="danger">Confirm Cancellation</button>
      </div>
    </form>
  </section>

  <section class="card">
    <div class="pad"><h3 class="panel-title">Assignment History</h3></div>
    <div class="tablewrap">
      <table>
        <thead><tr><th>Driver</th><th>Vehicle</th><th>Amount</th><th>Status</th><th>Assigned At</th><th>Notes</th></tr></thead>
        <tbody id="assignHistBody"><tr><td colspan="6" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editLink').href = 'edit.php?id=' + encodeURIComponent(id);
  var hasActiveAssignment = false;

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }

  function loadAvailability() {
    VaahanApi.get('availability?booking_id=' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok || !res.data) return;
      var d = res.data;

      var drvSel = document.getElementById('availDriverSelect');
      drvSel.innerHTML = '<option value="">Select driver...</option>' + (d.available_drivers || []).map(function (x) {
        return '<option value="' + x.id + '">' + Vaahan.esc(x.full_name) + ' (' + Vaahan.esc(x.mobile) + ')</option>';
      }).join('');

      var vehSel = document.getElementById('availVehicleSelect');
      vehSel.innerHTML = '<option value="">Select vehicle...</option>' + (d.available_vehicles || []).map(function (v) {
        return '<option value="' + v.id + '">' + Vaahan.esc(v.registration_number) + ' · ' + Vaahan.esc(v.make + ' ' + v.model) + '</option>';
      }).join('');

      if (window.jQuery && jQuery.fn.select2) jQuery('#availDriverSelect, #availVehicleSelect').trigger('change.select2');

      var matches = d.smart_matches || [];
      var wrap = document.getElementById('smartMatchesWrap');
      if (matches.length > 0) {
        wrap.hidden = false;
        document.getElementById('smartMatchesBody').innerHTML = matches.map(function (m) {
          return '<tr>' +
            '<td><strong>' + Vaahan.esc(m.full_name) + '</strong><div class="tiny">' + Vaahan.esc(m.current_booking_number) + '</div></td>' +
            '<td>' + Vaahan.esc(m.registration_number) + ' (' + Vaahan.esc(m.category_name) + ')</td>' +
            '<td>' + Vaahan.esc(m.drop_address || '-') + '</td>' +
            '<td><strong>' + m.distance_to_pickup_km + ' km</strong></td>' +
            '<td>' + m.minutes_before_pickup + ' min early</td>' +
            '<td><button type="button" class="btn teal small js-pick-match" data-drv="' + m.driver_id + '" data-veh="' + m.vehicle_id + '">Select</button></td>' +
          '</tr>';
        }).join('');
      } else {
        wrap.hidden = true;
      }
    });
  }

  function loadBooking() {
    VaahanApi.get('bookings/' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok || !res.data) { Vaahan.toast('Booking not found', 'error'); return; }
      var b = res.data;
      var c = b.customer || {};
      document.getElementById('bkgHeading').textContent = b.booking_number;
      document.getElementById('kpiStatus').innerHTML = Vaahan.pill(b.status);
      document.getElementById('kpiPickup').textContent = 'Pickup: ' + Vaahan.formatDate(b.pickup_datetime);
      document.getElementById('kpiCustomer').textContent = c.name || '-';
      document.getElementById('kpiCustMobile').textContent = c.mobile || c.customer_code || '';
      document.getElementById('kpiFare').textContent = '₹' + (b.final_quoted_fare || 0);
      document.getElementById('kpiDist').textContent = (b.estimated_distance_km || 0) + ' km · ' + (b.estimated_duration_min || 0) + ' min';

      var locked = /In Progress|Completed|Cancelled/.test(b.status);
      document.getElementById('editLink').style.display = locked ? 'none' : '';
      document.getElementById('cancelOpenBtn').hidden = /Completed|Cancelled/.test(b.status);
      document.getElementById('assignSection').style.display = locked ? 'none' : '';

      var stopsText = (b.stops || []).map(function (s) { return s.stop_order + '. ' + s.stop_address; }).join(' | ') || '-';
      var rows = [
        ['Booking #', b.booking_number],
        ['Source', b.booking_source],
        ['Pickup', b.pickup_address],
        ['Destination', b.destination_address],
        ['Stops', stopsText],
        ['Pickup Time', Vaahan.formatDate(b.pickup_datetime)],
        ['Return Time', Vaahan.formatDate(b.return_datetime)],
        ['Passengers / Luggage', b.passenger_count + ' / ' + (b.luggage_details || '-')],
        ['Instructions', b.customer_instructions || '-']
      ];
      document.getElementById('detailBody').innerHTML = rows.map(function (r) {
        return '<tr><td><strong>' + Vaahan.esc(r[0]) + '</strong></td><td>' + Vaahan.esc(r[1]) + '</td></tr>';
      }).join('');
    });

    VaahanApi.get('bookings/' + encodeURIComponent(id) + '/assignments').then(function (res) {
      var list = (res.ok && Array.isArray(res.data)) ? res.data : [];
      var active = list.find(function (a) { return a.status === 'Pending' || a.status === 'Accepted'; });
      hasActiveAssignment = !!active;

      document.getElementById('reassignReasonWrap').hidden = !hasActiveAssignment;
      document.getElementById('unassignBtn').hidden = !hasActiveAssignment;
      document.getElementById('assignSubmitBtn').textContent = hasActiveAssignment ? 'Reassign Driver & Vehicle' : 'Assign Driver & Vehicle';

      document.getElementById('currentAssignBox').innerHTML = active
        ? '<div class="form-alert success">Current Assignment: <strong>' + Vaahan.esc(active.driver_name) + '</strong> (' + Vaahan.esc(active.registration_number) + ') · ' + Vaahan.pill(active.status) + '</div>'
        : '<div class="tiny">No active driver assigned yet.</div>';

      document.getElementById('assignHistBody').innerHTML = list.length === 0
        ? '<tr><td colspan="6" class="empty">No assignments yet.</td></tr>'
        : list.map(function (a) {
            return '<tr><td>' + Vaahan.esc(a.driver_name) + '</td><td>' + Vaahan.esc(a.registration_number) + '</td><td>₹' + Vaahan.esc(a.driver_fixed_amount) + '</td><td>' + Vaahan.pill(a.status) + '</td><td>' + Vaahan.formatDate(a.assigned_at) + '</td><td>' + Vaahan.esc(a.rejection_reason || a.cancel_reason || '-') + '</td></tr>';
          }).join('');
    });

    loadAvailability();
  }

  document.getElementById('smartMatchesBody').addEventListener('click', function (e) {
    var btn = e.target.closest('.js-pick-match');
    if (!btn) return;
    setSel(document.getElementById('availDriverSelect'), btn.getAttribute('data-drv'));
    setSel(document.getElementById('availVehicleSelect'), btn.getAttribute('data-veh'));
    Vaahan.toast('Smart match selected — click Assign to confirm', 'info');
  });

  document.getElementById('refreshAvailBtn').addEventListener('click', loadAvailability);

  document.getElementById('assignForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = this;
    var rules = { driver_id: { required: true, label: 'Driver' }, vehicle_id: { required: true, label: 'Vehicle' } };
    if (hasActiveAssignment) rules.reason = { required: true, label: 'Reason' };
    if (!VaahanValidate.checkForm(f, rules)) return;

    var endpoint = 'bookings/' + encodeURIComponent(id) + (hasActiveAssignment ? '/reassign' : '/assign');
    VaahanApi.post(endpoint, {
      driver_id: f.driver_id.value,
      vehicle_id: f.vehicle_id.value,
      driver_fixed_amount: f.driver_fixed_amount.value || 0,
      reason: f.reason.value.trim()
    }).then(function (res) {
      if (!res.ok) { VaahanValidate.showErrors(f, res.errors, res.message || 'Assignment failed'); return; }
      Vaahan.toast(hasActiveAssignment ? 'Reassigned successfully' : 'Driver assigned', 'success');
      loadBooking();
    });
  });

  document.getElementById('unassignBtn').addEventListener('click', function () {
    Vaahan.confirmAction('Cancel active assignment?', 'The booking will return to Confirmed status.').then(function (yes) {
      if (!yes) return;
      VaahanApi.post('bookings/' + encodeURIComponent(id) + '/cancel-assignment', { reason: 'Cancelled by Agency Admin' }).then(function (res) {
        if (res.ok) { Vaahan.toast('Assignment cancelled', 'success'); loadBooking(); }
      });
    });
  });

  document.getElementById('dupBtn').addEventListener('click', function () {
    VaahanApi.post('bookings/' + encodeURIComponent(id) + '/duplicate', {}).then(function (res) {
      if (res.ok && res.data) {
        Vaahan.toast('Booking duplicated', 'success');
        setTimeout(function () { location.href = 'view.php?id=' + res.data.id; }, 800);
      }
    });
  });

  document.getElementById('cancelOpenBtn').addEventListener('click', function () {
    document.getElementById('cancelBox').hidden = false;
    VaahanApi.get('lookups/cancellation-reasons?page=1&per_page=100').then(function (res) {
      if (res.ok && Array.isArray(res.data)) {
        var sel = document.getElementById('cancelReasonSelect');
        sel.innerHTML = res.data.map(function (r) { return '<option value="' + r.id + '">' + Vaahan.esc(r.name) + '</option>'; }).join('');
        if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
      }
    });
  });
  document.getElementById('cancelCloseBtn').addEventListener('click', function () {
    document.getElementById('cancelBox').hidden = true;
  });

  document.getElementById('cancelForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = this;
    if (!VaahanValidate.checkForm(f, { cancellation_reason_id: { required: true, label: 'Reason' } })) return;
    VaahanApi.post('bookings/' + encodeURIComponent(id) + '/cancel', {
      cancellation_reason_id: f.cancellation_reason_id.value,
      cancellation_notes: f.cancellation_notes.value.trim()
    }).then(function (res) {
      if (!res.ok) { VaahanValidate.showErrors(f, res.errors, res.message || 'Cancel failed'); return; }
      Vaahan.toast('Booking cancelled', 'success');
      document.getElementById('cancelBox').hidden = true;
      loadBooking();
    });
  });

  loadBooking();
})();
</script>

