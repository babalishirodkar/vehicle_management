<?php
$base   = '../../../';
$title  = 'Edit Customer';
$portal = 'agency';
$active = 'customers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">MASTERS</div>
    <h2 id="editHeading">Edit Customer</h2>
  </div>
  <div class="flex">
    <a class="btn soft small" id="viewLink" href="list.php">View Customer</a>
    <a class="btn outline small" href="list.php">Back to List</a>
  </div>
</div>

<section class="card pad">
  <form id="editCustomerForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>
    <div class="fieldgrid">
      <label><span class="lbl">Customer Name <span class="req">*</span></span>
        <input type="text" name="name" required>
      </label>
      <label><span class="lbl">Customer Type <span class="req">*</span></span>
        <select name="customer_type" required>
          <option value="individual">Individual</option>
          <option value="corporate">Corporate</option>
        </select>
      </label>
      <label><span class="lbl">Source</span>
        <select name="source">
          <option value="phone">Phone</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="email">Email</option>
          <option value="website">Website</option>
          <option value="walk_in">Walk-in</option>
          <option value="other">Other</option>
        </select>
      </label>
      <label><span class="lbl">Status</span>
        <select name="status">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </label>
      <label><span class="lbl">GSTIN</span>
        <input type="text" name="gstin" maxlength="15">
      </label>
    </div>

    <label><span class="lbl">Notes</span>
      <textarea name="notes"></textarea>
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
  var form = document.getElementById('editCustomerForm');

  function setSel(sel, val) {
    sel.value = val;
    if (window.jQuery && jQuery.fn.select2) jQuery(sel).trigger('change.select2');
  }

  VaahanApi.get('customers/' + encodeURIComponent(id)).then(function (res) {
    if (!res.ok || !res.data) {
      Vaahan.toast(res.message || 'Customer not found', 'error');
      return;
    }
    var c = res.data;
    document.getElementById('editHeading').textContent = 'Edit · ' + c.name;
    form.name.value = c.name || '';
    setSel(form.customer_type, c.customer_type || 'individual');
    setSel(form.source, c.source || 'phone');
    setSel(form.status, c.status || 'active');
    form.gstin.value = c.gstin || '';
    form.notes.value = c.notes || '';
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!VaahanValidate.checkForm(form, { name: { required: true, label: 'Customer Name' } })) return;

    VaahanApi.put('customers/' + encodeURIComponent(id), {
      name: form.name.value.trim(),
      customer_type: form.customer_type.value,
      source: form.source.value,
      status: form.status.value,
      gstin: form.gstin.value.trim(),
      notes: form.notes.value.trim()
    }).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Update failed');
        return;
      }
      Vaahan.toast('Customer updated', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + encodeURIComponent(id); }, 900);
    });
  });
})();
</script>

