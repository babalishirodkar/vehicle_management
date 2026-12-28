<?php
$base   = '../../../';
$title  = 'Vehicle Categories';
$portal = 'agency';
$active = 'vehicles';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">MASTERS</div>
    <h2>Vehicle Categories</h2>
  </div>
  <a class="btn soft" href="list.php">Back to Vehicles</a>
</div>

<div class="cols2">
  <section class="card pad">
    <h3 class="panel-title" id="catFormTitle">Add Category</h3>
    <hr class="divider">
    <form id="catForm" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <input type="hidden" name="id" value="">
      <label><span class="lbl">Category Name <span class="req">*</span></span>
        <input type="text" name="name" placeholder="e.g. Sedan, SUV, Tempo Traveller" required>
      </label>
      <div class="fieldgrid">
        <label><span class="lbl">Seating Capacity <span class="req">*</span></span>
          <input type="number" name="seating_capacity" min="1" value="4" required>
        </label>
        <label><span class="lbl">Luggage Capacity</span>
          <input type="number" name="luggage_capacity" min="0" value="2">
        </label>
      </div>
      <label><span class="lbl">Active</span>
        <select name="is_active">
          <option value="1">Yes</option>
          <option value="0">No</option>
        </select>
      </label>
      <div class="form-actions">
        <button type="button" class="soft" id="catResetBtn" hidden>Cancel Edit</button>
        <button type="submit" class="primary">Save Category</button>
      </div>
    </form>
  </section>

  <section class="card">
    <div class="pad">
      <h3 class="panel-title">Existing Categories</h3>
    </div>
    <div class="tablewrap">
      <table>
        <thead><tr><th>Name</th><th>Seats</th><th>Luggage</th><th>Status</th><th>Action</th></tr></thead>
        <tbody id="catBody"><tr><td colspan="5" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
    <div id="pagination"></div>
  </section>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('catForm');
  var resetBtn = document.getElementById('catResetBtn');

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }

  function resetForm() {
    form.reset();
    form.id.value = '';
    setSel(form.is_active, '1');
    document.getElementById('catFormTitle').textContent = 'Add Category';
    resetBtn.hidden = true;
    VaahanValidate.clearErrors(form);
  }

  function loadCategories(page) {
    var p = page || 1;
    VaahanApi.get('vehicle-categories?page=' + p + '&per_page=10').then(function (res) {
      var tbody = document.getElementById('catBody');
      if (!res.ok || !Array.isArray(res.data) || res.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty">No categories yet.</td></tr>';
        Vaahan.renderPagination('#pagination', null, loadCategories);
        return;
      }
      tbody.innerHTML = res.data.map(function (c) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(c.name) + '</strong></td>' +
          '<td>' + c.seating_capacity + '</td>' +
          '<td>' + (c.luggage_capacity || 0) + '</td>' +
          '<td>' + Vaahan.pill(c.is_active ? 'Active' : 'Inactive') + '</td>' +
          '<td><button type="button" class="btn outline small js-edit" data-item="' + Vaahan.esc(JSON.stringify(c)) + '">Edit</button></td>' +
        '</tr>';
      }).join('');
      Vaahan.renderPagination('#pagination', res.meta, loadCategories);
    });
  }

  document.getElementById('catBody').addEventListener('click', function (e) {
    var btn = e.target.closest('.js-edit');
    if (!btn) return;
    var c = JSON.parse(btn.getAttribute('data-item'));
    form.id.value = c.id;
    form.name.value = c.name;
    form.seating_capacity.value = c.seating_capacity;
    form.luggage_capacity.value = c.luggage_capacity || 0;
    setSel(form.is_active, c.is_active ? '1' : '0');
    document.getElementById('catFormTitle').textContent = 'Edit · ' + c.name;
    resetBtn.hidden = false;
  });

  resetBtn.addEventListener('click', resetForm);

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, {
      name: { required: true, label: 'Category Name' },
      seating_capacity: { required: true, label: 'Seating Capacity' }
    })) return;

    var payload = {
      name: form.name.value.trim(),
      seating_capacity: form.seating_capacity.value,
      luggage_capacity: form.luggage_capacity.value || 0,
      is_active: form.is_active.value
    };
    var id = form.id.value;
    var req = id ? VaahanApi.put('vehicle-categories/' + encodeURIComponent(id), payload) : VaahanApi.post('vehicle-categories', payload);
    req.then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Save failed');
        return;
      }
      Vaahan.toast(id ? 'Category updated' : 'Category created', 'success');
      resetForm();
      loadCategories(1);
    });
  });

  loadCategories(1);
})();
</script>

