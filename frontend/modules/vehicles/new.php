<?php
$base   = '../../../';
$title  = 'New Vehicle';
$portal = 'agency';
$active = 'vehicles';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">FLEET MASTERS</div>
    <h2>Add Vehicle</h2>
  </div>
  <a class="btn soft" href="list.php">Back to List</a>
</div>

<section class="card pad">
  <form id="newVehicleForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Registration Number <span class="req">*</span></span>
        <input type="text" name="registration_number" placeholder="e.g. GA-03-AB-1234" required>
      </label>
      <label><span class="lbl">Vehicle Category <span class="req">*</span></span>
        <select name="category_id" id="categorySelect" required>
          <option value="">Loading categories...</option>
        </select>
      </label>
      <label><span class="lbl">Make <span class="req">*</span></span>
        <input type="text" name="make" placeholder="e.g. Maruti Suzuki" required>
      </label>
      <label><span class="lbl">Model <span class="req">*</span></span>
        <input type="text" name="model" placeholder="e.g. Ertiga" required>
      </label>
      <label><span class="lbl">Year</span>
        <input type="number" name="year" min="1990" max="2099" placeholder="e.g. 2024">
      </label>
      <label><span class="lbl">Fuel Type <span class="req">*</span></span>
        <select name="fuel_type" required>
          <option value="diesel">Diesel</option>
          <option value="petrol">Petrol</option>
          <option value="cng">CNG</option>
          <option value="electric">Electric</option>
          <option value="hybrid">Hybrid</option>
        </select>
      </label>
      <label><span class="lbl">Seating Capacity <span class="req">*</span></span>
        <input type="number" name="seating_capacity" min="1" value="4" required>
      </label>
      <label><span class="lbl">Luggage Capacity</span>
        <input type="number" name="luggage_capacity" min="0" value="2">
      </label>
      <label><span class="lbl">Colour</span>
        <input type="text" name="colour" placeholder="e.g. White">
      </label>
      <label><span class="lbl">Current Odometer (km)</span>
        <input type="number" name="odometer" min="0" value="0">
      </label>
      <label><span class="lbl">Base Location</span>
        <input type="text" name="base_location" placeholder="e.g. Panaji">
      </label>
      <label><span class="lbl">Status</span>
        <select name="status">
          <option value="available">Available</option>
          <option value="under_maintenance">Under Maintenance</option>
          <option value="unavailable">Unavailable</option>
          <option value="retired">Retired</option>
          <option value="inactive">Inactive</option>
        </select>
      </label>
    </div>

    <div class="form-actions">
      <a class="btn soft" href="list.php">Cancel</a>
      <button type="submit" class="primary">Add Vehicle</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('newVehicleForm');
  var catSel = document.getElementById('categorySelect');

  VaahanApi.get('vehicle-categories?page=1&per_page=100').then(function (res) {
    if (!res.ok || !Array.isArray(res.data)) {
      catSel.innerHTML = '<option value="">No categories found</option>';
      return;
    }
    catSel.innerHTML = '<option value="">Select category...</option>' + res.data.map(function (c) {
      return '<option value="' + c.id + '">' + Vaahan.esc(c.name) + ' (' + c.seating_capacity + ' seats)</option>';
    }).join('');
    if (window.jQuery && jQuery.fn.select2) jQuery(catSel).trigger('change.select2');
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, {
      registration_number: { required: true, label: 'Registration Number' },
      category_id: { required: true, label: 'Category' },
      make: { required: true, label: 'Make' },
      model: { required: true, label: 'Model' },
      seating_capacity: { required: true, label: 'Seating Capacity' }
    })) return;

    VaahanApi.post('vehicles', {
      registration_number: form.registration_number.value.trim(),
      category_id: form.category_id.value,
      make: form.make.value.trim(),
      model: form.model.value.trim(),
      year: form.year.value || null,
      fuel_type: form.fuel_type.value,
      seating_capacity: form.seating_capacity.value,
      luggage_capacity: form.luggage_capacity.value || 0,
      colour: form.colour.value.trim(),
      odometer: form.odometer.value || 0,
      base_location: form.base_location.value.trim(),
      status: form.status.value
    }).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not add vehicle');
        return;
      }
      Vaahan.toast('Vehicle added', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + res.data.id; }, 900);
    });
  });
})();
</script>

