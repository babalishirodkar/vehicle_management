<?php
$base   = '../../../';
$title  = 'New Booking';
$portal = 'agency';
$active = 'bookings';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">OPERATIONS</div>
    <h2>Create Booking</h2>
  </div>
  <a class="btn soft" href="list.php">Back to List</a>
</div>

<section class="card pad">
  <form id="newBookingForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="fieldgrid">
      <label><span class="lbl">Customer <span class="req">*</span></span>
        <div class="flex" style="gap:8px">
          <div style="flex:1;min-width:0">
            <select name="customer_id" id="customerSelect" required>
              <option value="">Loading customers...</option>
            </select>
          </div>
          <button type="button" class="btn soft small" id="quickCustBtn" style="height:38px;white-space:nowrap">+ Quick Add</button>
        </div>
      </label>
      <label><span class="lbl">Booking Source</span>
        <select name="booking_source">
          <option value="phone">Phone</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="email">Email</option>
          <option value="walk_in">Walk-in</option>
          <option value="website">Website</option>
        </select>
      </label>
      <label><span class="lbl">Trip Type <span class="req">*</span></span>
        <select name="trip_type_id" id="tripTypeSelect" required>
          <option value="">Loading...</option>
        </select>
      </label>
      <label><span class="lbl">Vehicle Category <span class="req">*</span></span>
        <select name="category_id" id="categorySelect" required>
          <option value="">Loading...</option>
        </select>
      </label>
      <label><span class="lbl">Pickup Date <span class="req">*</span></span>
        <input type="date" name="pickup_date" value="<?= gmdate('Y-m-d') ?>" required>
      </label>
      <label><span class="lbl">Pickup Time <span class="req">*</span></span>
        <input type="time" name="pickup_time" value="09:00" required>
      </label>
      <label><span class="lbl">Return Date (Round Trip)</span>
        <input type="date" name="return_date">
      </label>
      <label><span class="lbl">Return Time (Round Trip)</span>
        <input type="time" name="return_time">
      </label>
      <label><span class="lbl">Pickup Address <span class="req">*</span></span>
        <input type="text" name="pickup_address" placeholder="e.g. Mopa Airport (GOX)" required>
      </label>
      <label><span class="lbl">Destination Address <span class="req">*</span></span>
        <input type="text" name="destination_address" placeholder="e.g. Panaji Bus Stand" required>
      </label>
      <label><span class="lbl">Pickup Lat / Lng (optional, for Smart Match)</span>
        <div class="flex">
          <input type="text" name="pickup_lat" placeholder="Lat (e.g. 15.7300)">
          <input type="text" name="pickup_lng" placeholder="Lng (e.g. 73.8600)">
        </div>
      </label>
      <label><span class="lbl">Destination Lat / Lng (optional)</span>
        <div class="flex">
          <input type="text" name="destination_lat" placeholder="Lat (e.g. 15.4909)">
          <input type="text" name="destination_lng" placeholder="Lng (e.g. 73.8278)">
        </div>
      </label>
      <label><span class="lbl">Passengers</span>
        <input type="number" name="passenger_count" min="1" value="1">
      </label>
      <label><span class="lbl">Luggage Details</span>
        <input type="text" name="luggage_details" placeholder="e.g. 2 bags">
      </label>
      <label><span class="lbl">Est. Distance (km)</span>
        <input type="number" name="estimated_distance_km" step="0.1" min="0" placeholder="Optional">
      </label>
      <label><span class="lbl">Est. Duration (minutes)</span>
        <input type="number" name="estimated_duration_min" min="0" placeholder="Optional">
      </label>
      <label><span class="lbl">Agreed Fare (₹, manual)</span>
        <input type="number" name="fare_amount" step="0.01" min="0" value="0">
      </label>
      <label><span class="lbl">Discount (₹)</span>
        <input type="number" name="discount_amount" step="0.01" min="0" value="0">
      </label>
      <label><span class="lbl">Flight / Train Number</span>
        <input type="text" name="flight_train_number" placeholder="Optional">
      </label>
      <label><span class="lbl">Emergency Contact</span>
        <input type="text" name="emergency_contact" placeholder="Optional">
      </label>
    </div>

    <div class="between" style="margin-top:6px">
      <h3 class="panel-title">Intermediate Stops (optional)</h3>
      <button type="button" class="btn soft small" id="addStopBtn">+ Add Stop</button>
    </div>
    <div id="stopsList" class="stack"></div>

    <label><span class="lbl">Customer Instructions / Special Requirements</span>
      <textarea name="customer_instructions" placeholder="Pickup instructions, child seat, AC preference..."></textarea>
    </label>

    <div class="form-actions">
      <a class="btn soft" href="list.php">Cancel</a>
      <button type="submit" class="primary">Create Confirmed Booking</button>
    </div>
  </form>
</section>

<div class="modal-backdrop" id="quickCustModal" hidden>
  <div class="modal-card">
    <div class="between" style="margin-bottom:10px">
      <h3 class="panel-title">Quick Add Customer</h3>
      <button type="button" class="btn outline small" id="quickCustCloseBtn">✕</button>
    </div>
    <hr class="divider">
    <form id="quickCustForm" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <label><span class="lbl">Customer Name <span class="req">*</span></span>
        <input type="text" name="name" placeholder="Person or company name" required>
      </label>
      <div class="fieldgrid">
        <label><span class="lbl">Customer Type</span>
          <select name="customer_type" class="no-select2">
            <option value="individual">Individual</option>
            <option value="corporate">Corporate</option>
          </select>
        </label>
        <label><span class="lbl">Source</span>
          <select name="source" class="no-select2">
            <option value="phone">Phone</option>
            <option value="whatsapp">WhatsApp</option>
            <option value="walk_in">Walk-in</option>
            <option value="email">Email</option>
            <option value="website">Website</option>
          </select>
        </label>
      </div>
      <label><span class="lbl">Mobile <span class="req">*</span></span>
        <input type="text" name="mobile" placeholder="10-digit mobile" required>
      </label>
      <label><span class="lbl">Email (optional)</span>
        <input type="email" name="email" placeholder="customer@example.com">
      </label>
      <div class="form-actions">
        <button type="button" class="soft" id="quickCustCancelBtn">Cancel</button>
        <button type="submit" class="teal">Save &amp; Select</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('newBookingForm');
  var custSel = document.getElementById('customerSelect');
  var tripSel = document.getElementById('tripTypeSelect');
  var catSel = document.getElementById('categorySelect');
  var stopsList = document.getElementById('stopsList');

  function fillSelect(sel, items, labelFn, placeholder) {
    sel.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(function (it) {
      return '<option value="' + it.id + '">' + Vaahan.esc(labelFn(it)) + '</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }

  Promise.all([
    VaahanApi.get('customers?page=1&per_page=100'),
    VaahanApi.get('lookups/trip-types?page=1&per_page=100'),
    VaahanApi.get('vehicle-categories?page=1&per_page=100')
  ]).then(function (res) {
    if (res[0].ok && Array.isArray(res[0].data)) {
      fillSelect(custSel, res[0].data, function (c) { return c.name + ' (' + c.customer_code + ')'; }, 'Select customer...');
    }
    if (res[1].ok && Array.isArray(res[1].data)) {
      fillSelect(tripSel, res[1].data, function (t) { return t.name; }, 'Select trip type...');
    }
    if (res[2].ok && Array.isArray(res[2].data)) {
      fillSelect(catSel, res[2].data, function (c) { return c.name + ' (' + c.seating_capacity + ' seats)'; }, 'Select category...');
    }
  });

  document.getElementById('addStopBtn').addEventListener('click', function () {
    var row = document.createElement('div');
    row.className = 'fieldgrid';
    row.style.padding = '10px';
    row.style.border = '1px solid var(--line)';
    row.style.borderRadius = '10px';
    row.innerHTML =
      '<label><span class="lbl">Stop Address <span class="req">*</span></span><input type="text" class="js-stop-addr" placeholder="Stop address" required></label>' +
      '<label><span class="lbl">Notes</span><div class="flex"><input type="text" class="js-stop-note" placeholder="Optional note"><button type="button" class="btn danger small js-rm-stop">Remove</button></div></label>';
    stopsList.appendChild(row);
  });

  stopsList.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-rm-stop');
    if (btn) btn.closest('.fieldgrid').remove();
  });

  // Quick Add Customer modal
  var quickModal = document.getElementById('quickCustModal');
  var quickForm = document.getElementById('quickCustForm');

  function closeQuickModal() {
    quickModal.hidden = true;
    quickForm.reset();
    VaahanValidate.clearErrors(quickForm);
  }

  document.getElementById('quickCustBtn').addEventListener('click', function () {
    quickModal.hidden = false;
    quickForm.name.focus();
  });
  document.getElementById('quickCustCloseBtn').addEventListener('click', closeQuickModal);
  document.getElementById('quickCustCancelBtn').addEventListener('click', closeQuickModal);

  quickForm.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(quickForm, {
      name: { required: true, label: 'Customer Name' },
      mobile: { required: true, mobile: true, label: 'Mobile' },
      email: { email: true, label: 'Email' }
    })) return;

    var custName = quickForm.name.value.trim();
    VaahanApi.post('customers', {
      name: custName,
      customer_type: quickForm.customer_type.value,
      source: quickForm.source.value,
      contacts: [{
        name: custName,
        mobile: quickForm.mobile.value.trim(),
        email: quickForm.email.value.trim(),
        is_primary: true
      }]
    }).then(function (res) {
      if (!res.ok || !res.data) {
        VaahanValidate.showErrors(quickForm, res.errors, res.message || 'Could not add customer');
        return;
      }
      var c = res.data;
      var opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.name + ' (' + c.customer_code + ')';
      custSel.appendChild(opt);
      custSel.value = String(c.id);
      if (window.jQuery && jQuery.fn.select2) {
        jQuery(custSel).trigger('change.select2');
      }
      closeQuickModal();
      Vaahan.toast('Customer added & selected', 'success');
    });
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, {
      customer_id: { required: true, label: 'Customer' },
      trip_type_id: { required: true, label: 'Trip Type' },
      category_id: { required: true, label: 'Vehicle Category' },
      pickup_date: { required: true, label: 'Pickup Date' },
      pickup_time: { required: true, label: 'Pickup Time' },
      pickup_address: { required: true, label: 'Pickup Address' },
      destination_address: { required: true, label: 'Destination Address' }
    })) return;

    var pickupIst = form.pickup_date.value + ' ' + (form.pickup_time.value || '00:00') + ':00';
    var returnIst = form.return_date.value ? (form.return_date.value + ' ' + (form.return_time.value || '00:00') + ':00') : '';

    var stops = [];
    var stopRows = stopsList.querySelectorAll('.fieldgrid');
    for (var i = 0; i < stopRows.length; i++) {
      var addr = stopRows[i].querySelector('.js-stop-addr').value.trim();
      var note = stopRows[i].querySelector('.js-stop-note').value.trim();
      if (addr !== '') stops.push({ stop_address: addr, notes: note });
    }

    var payload = {
      customer_id: form.customer_id.value,
      booking_source: form.booking_source.value,
      trip_type_id: form.trip_type_id.value,
      category_id: form.category_id.value,
      pickup_datetime: Vaahan.istToUtc(pickupIst),
      return_datetime: returnIst ? Vaahan.istToUtc(returnIst) : '',
      pickup_address: form.pickup_address.value.trim(),
      destination_address: form.destination_address.value.trim(),
      pickup_lat: form.pickup_lat.value.trim(),
      pickup_lng: form.pickup_lng.value.trim(),
      destination_lat: form.destination_lat.value.trim(),
      destination_lng: form.destination_lng.value.trim(),
      passenger_count: form.passenger_count.value || 1,
      luggage_details: form.luggage_details.value.trim(),
      estimated_distance_km: form.estimated_distance_km.value,
      estimated_duration_min: form.estimated_duration_min.value,
      fare_amount: form.fare_amount.value || 0,
      discount_amount: form.discount_amount.value || 0,
      flight_train_number: form.flight_train_number.value.trim(),
      emergency_contact: form.emergency_contact.value.trim(),
      customer_instructions: form.customer_instructions.value.trim(),
      stops: stops
    };

    VaahanApi.post('bookings', payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not create booking');
        return;
      }
      Vaahan.toast('Booking created', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + res.data.id; }, 900);
    });
  });
})();
</script>

