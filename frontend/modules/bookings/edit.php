<?php
$base   = '../../../';
$title  = 'Edit Booking';
$portal = 'agency';
$active = 'bookings';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">OPERATIONS</div>
    <h2 id="editHeading">Edit Booking</h2>
  </div>
  <div class="flex">
    <a class="btn soft small" id="viewLink" href="list.php">View Booking</a>
    <a class="btn outline small" href="list.php">Back to List</a>
  </div>
</div>

<section class="card pad">
  <form id="editBookingForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Customer <span class="req">*</span></span>
        <select name="customer_id" id="customerSelect" required></select>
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
        <select name="trip_type_id" id="tripTypeSelect" required></select>
      </label>
      <label><span class="lbl">Vehicle Category <span class="req">*</span></span>
        <select name="category_id" id="categorySelect" required></select>
      </label>
      <label><span class="lbl">Pickup Date <span class="req">*</span></span>
        <input type="date" name="pickup_date" required>
      </label>
      <label><span class="lbl">Pickup Time <span class="req">*</span></span>
        <input type="time" name="pickup_time" required>
      </label>
      <label><span class="lbl">Return Date</span>
        <input type="date" name="return_date">
      </label>
      <label><span class="lbl">Return Time</span>
        <input type="time" name="return_time">
      </label>
      <label><span class="lbl">Pickup Address <span class="req">*</span></span>
        <input type="text" name="pickup_address" required>
      </label>
      <label><span class="lbl">Destination Address <span class="req">*</span></span>
        <input type="text" name="destination_address" required>
      </label>
      <label><span class="lbl">Passengers</span>
        <input type="number" name="passenger_count" min="1">
      </label>
      <label><span class="lbl">Luggage Details</span>
        <input type="text" name="luggage_details">
      </label>
      <label><span class="lbl">Est. Distance (km)</span>
        <input type="number" name="estimated_distance_km" step="0.1" min="0">
      </label>
      <label><span class="lbl">Est. Duration (minutes)</span>
        <input type="number" name="estimated_duration_min" min="0">
      </label>
      <label><span class="lbl">Agreed Fare (₹)</span>
        <input type="number" name="fare_amount" step="0.01" min="0">
      </label>
      <label><span class="lbl">Discount (₹)</span>
        <input type="number" name="discount_amount" step="0.01" min="0">
      </label>
    </div>

    <label><span class="lbl">Customer Instructions</span>
      <textarea name="customer_instructions"></textarea>
    </label>

    <div class="form-actions">
      <a class="btn soft" id="cancelLink" href="list.php">Cancel</a>
      <button type="submit" class="primary">Save Changes</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('viewLink').href = 'view.php?id=' + encodeURIComponent(id);
  document.getElementById('cancelLink').href = 'view.php?id=' + encodeURIComponent(id);
  var form = document.getElementById('editBookingForm');

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }
  function setDateAndTime(dateInp, timeInp, utcVal) {
    var istVal = Vaahan.utcToIstForInput(utcVal);
    var dPart = istVal ? istVal.slice(0, 10) : '';
    var tPart = istVal ? istVal.slice(11, 16) : '';
    if (dateInp._flatpickr) dateInp._flatpickr.setDate(dPart, false);
    else dateInp.value = dPart;
    if (timeInp._flatpickr) timeInp._flatpickr.setDate(tPart, false);
    else timeInp.value = tPart;
  }

  Promise.all([
    VaahanApi.get('customers?page=1&per_page=100'),
    VaahanApi.get('lookups/trip-types?page=1&per_page=100'),
    VaahanApi.get('vehicle-categories?page=1&per_page=100'),
    VaahanApi.get('bookings/' + encodeURIComponent(id))
  ]).then(function (res) {
    if (res[0].ok && Array.isArray(res[0].data)) {
      form.customer_id.innerHTML = res[0].data.map(function (c) { return '<option value="' + c.id + '">' + Vaahan.esc(c.name) + '</option>'; }).join('');
    }
    if (res[1].ok && Array.isArray(res[1].data)) {
      form.trip_type_id.innerHTML = res[1].data.map(function (t) { return '<option value="' + t.id + '">' + Vaahan.esc(t.name) + '</option>'; }).join('');
    }
    if (res[2].ok && Array.isArray(res[2].data)) {
      form.category_id.innerHTML = res[2].data.map(function (c) { return '<option value="' + c.id + '">' + Vaahan.esc(c.name) + '</option>'; }).join('');
    }
    if (!res[3].ok || !res[3].data) {
      Vaahan.toast('Booking not found', 'error');
      return;
    }
    var b = res[3].data;
    document.getElementById('editHeading').textContent = 'Edit · ' + b.booking_number;
    setSel(form.customer_id, String(b.customer_id));
    setSel(form.booking_source, b.booking_source || 'phone');
    setSel(form.trip_type_id, String(b.trip_type_id));
    setSel(form.category_id, String(b.category_id));
    setDateAndTime(form.pickup_date, form.pickup_time, b.pickup_datetime);
    setDateAndTime(form.return_date, form.return_time, b.return_datetime);
    form.pickup_address.value = b.pickup_address || '';
    form.destination_address.value = b.destination_address || '';
    form.passenger_count.value = b.passenger_count || 1;
    form.luggage_details.value = b.luggage_details || '';
    form.estimated_distance_km.value = b.estimated_distance_km || 0;
    form.estimated_duration_min.value = b.estimated_duration_min || 0;
    form.fare_amount.value = b.estimated_fare || 0;
    form.discount_amount.value = b.discount_amount || 0;
    form.customer_instructions.value = b.customer_instructions || '';
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, {
      customer_id: { required: true, label: 'Customer' },
      trip_type_id: { required: true, label: 'Trip Type' },
      category_id: { required: true, label: 'Category' },
      pickup_date: { required: true, label: 'Pickup Date' },
      pickup_time: { required: true, label: 'Pickup Time' },
      pickup_address: { required: true, label: 'Pickup Address' },
      destination_address: { required: true, label: 'Destination Address' }
    })) return;

    var pickupIst = form.pickup_date.value + ' ' + (form.pickup_time.value || '00:00') + ':00';
    var returnIst = form.return_date.value ? (form.return_date.value + ' ' + (form.return_time.value || '00:00') + ':00') : '';

    VaahanApi.put('bookings/' + encodeURIComponent(id), {
      customer_id: form.customer_id.value,
      booking_source: form.booking_source.value,
      trip_type_id: form.trip_type_id.value,
      category_id: form.category_id.value,
      pickup_datetime: Vaahan.istToUtc(pickupIst),
      return_datetime: returnIst ? Vaahan.istToUtc(returnIst) : '',
      pickup_address: form.pickup_address.value.trim(),
      destination_address: form.destination_address.value.trim(),
      passenger_count: form.passenger_count.value || 1,
      luggage_details: form.luggage_details.value.trim(),
      estimated_distance_km: form.estimated_distance_km.value,
      estimated_duration_min: form.estimated_duration_min.value,
      fare_amount: form.fare_amount.value || 0,
      discount_amount: form.discount_amount.value || 0,
      customer_instructions: form.customer_instructions.value.trim()
    }).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Update failed');
        return;
      }
      Vaahan.toast('Booking updated', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + encodeURIComponent(id); }, 900);
    });
  });
})();
</script>

