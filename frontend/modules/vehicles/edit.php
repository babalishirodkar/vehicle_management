<?php
$base   = '../../../';
$title  = 'Edit Vehicle';
$portal = 'agency';
$active = 'vehicles';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">FLEET MASTERS</div>
    <h2 id="editHeading">Edit Vehicle</h2>
  </div>
  <div class="flex">
    <a class="btn soft small" id="viewLink" href="list.php">View Vehicle</a>
    <a class="btn outline small" href="list.php">Back to List</a>
  </div>
</div>

<section class="card pad">
  <form id="editVehicleForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Registration Number <span class="req">*</span></span>
        <input type="text" name="registration_number" required>
      </label>
      <label><span class="lbl">Vehicle Category <span class="req">*</span></span>
        <select name="category_id" id="categorySelect" required></select>
      </label>
      <label><span class="lbl">Make <span class="req">*</span></span>
        <input type="text" name="make" required>
      </label>
      <label><span class="lbl">Model <span class="req">*</span></span>
        <input type="text" name="model" required>
      </label>
      <label><span class="lbl">Year</span>
        <input type="number" name="year" min="1990" max="2099">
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
        <input type="number" name="seating_capacity" min="1" required>
      </label>
      <label><span class="lbl">Luggage Capacity</span>
        <input type="number" name="luggage_capacity" min="0">
      </label>
      <label><span class="lbl">Colour</span>
        <input type="text" name="colour">
      </label>
      <label><span class="lbl">Current Odometer (km)</span>
        <input type="number" name="odometer" min="0">
      </label>
      <label><span class="lbl">Base Location</span>
        <input type="text" name="base_location">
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
  var form = document.getElementById('editVehicleForm');
  var catSel = document.getElementById('categorySelect');

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }

  Promise.all([
    VaahanApi.get('vehicle-categories?page=1&per_page=100'),
    VaahanApi.get('vehicles/' + encodeURIComponent(id))
  ]).then(function (results) {
    var catRes = results[0], vehRes = results[1];
    if (catRes.ok && Array.isArray(catRes.data)) {
      catSel.innerHTML = catRes.data.map(function (c) {
        return '<option value="' + c.id + '">' + Vaahan.esc(c.name) + '</option>';
      }).join('');
    }
    if (!vehRes.ok || !vehRes.data) {
      Vaahan.toast(vehRes.message || 'Vehicle not found', 'error');
      return;
    }
    var v = vehRes.data;
    document.getElementById('editHeading').textContent = 'Edit · ' + v.registration_number;
    form.registration_number.value = v.registration_number || '';
    setSel(catSel, String(v.category_id));
    form.make.value = v.make || '';
    form.model.value = v.model || '';
    form.year.value = v.year || '';
    setSel(form.fuel_type, v.fuel_type || 'diesel');
    form.seating_capacity.value = v.seating_capacity || 4;
    form.luggage_capacity.value = v.luggage_capacity || 0;
    form.colour.value = v.colour || '';
    form.odometer.value = v.odometer != null ? v.odometer : 0;
    form.base_location.value = v.base_location || '';
    setSel(form.status, v.status || 'available');
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, {
      registration_number: { required: true, label: 'Registration Number' },
      category_id: { required: true, label: 'Category' },
      make: { required: true, label: 'Make' },
      model: { required: true, label: 'Model' }
    })) return;

    VaahanApi.put('vehicles/' + encodeURIComponent(id), {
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
        VaahanValidate.showErrors(form, res.errors, res.message || 'Update failed');
        return;
      }
      Vaahan.toast('Vehicle updated', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + encodeURIComponent(id); }, 900);
    });
  });
})();
</script>

