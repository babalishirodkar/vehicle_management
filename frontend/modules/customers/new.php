<?php
$base   = '../../../';
$title  = 'New Customer';
$portal = 'agency';
$active = 'customers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">MASTERS</div>
    <h2>Create Customer</h2>
  </div>
  <a class="btn soft" href="list.php">Back to List</a>
</div>

<section class="card pad">
  <form id="newCustomerForm" novalidate>
    <div class="form-alert" data-form-alert hidden></div>

    <div class="fieldgrid">
      <label><span class="lbl">Customer Name <span class="req">*</span></span>
        <input type="text" name="name" placeholder="Person or company name" required>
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
      <label><span class="lbl">GSTIN (optional)</span>
        <input type="text" name="gstin" maxlength="15" placeholder="15-char GSTIN">
      </label>
    </div>

    <hr class="divider">
    <div class="between" style="margin-bottom:10px">
      <h3 class="panel-title" style="margin:0">Primary Contact</h3>
      <button type="button" class="soft small" id="addExtraContactBtn">+ Add Additional Contact</button>
    </div>

    <div class="contact-primary-box">
      <div class="fieldgrid">
        <label><span class="lbl">Contact Name <span class="req">*</span></span>
          <input type="text" name="contact_name" placeholder="Primary contact person" required>
        </label>
        <label><span class="lbl">Designation</span>
          <input type="text" name="contact_designation" placeholder="e.g. Owner, Manager, Spouse">
        </label>
        <label><span class="lbl">Mobile <span class="req">*</span></span>
          <input type="text" name="contact_mobile" placeholder="10-digit mobile" required>
        </label>
        <label><span class="lbl">Alternate Mobile</span>
          <input type="text" name="contact_alt_mobile" placeholder="Optional">
        </label>
        <label><span class="lbl">Email</span>
          <input type="email" name="contact_email" placeholder="contact@example.com">
        </label>
      </div>
    </div>

    <div id="extraContactsWrap"></div>

    <hr class="divider">
    <h3 class="panel-title">Primary Address (optional)</h3>
    <div class="fieldgrid">
      <label><span class="lbl">Address Line 1</span>
        <input type="text" name="addr_line1" placeholder="Street / building">
      </label>
      <label><span class="lbl">City</span>
        <input type="text" name="addr_city" placeholder="e.g. Panaji">
      </label>
      <label><span class="lbl">State</span>
        <input type="text" name="addr_state" placeholder="e.g. Goa">
      </label>
      <label><span class="lbl">Pincode</span>
        <input type="text" name="addr_pincode" placeholder="e.g. 403001">
      </label>
    </div>

    <label><span class="lbl">Notes</span>
      <textarea name="notes" placeholder="Optional customer notes"></textarea>
    </label>

    <div class="form-actions">
      <a class="btn soft" href="list.php">Cancel</a>
      <button type="submit" class="primary">Create Customer</button>
    </div>
  </form>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var form = document.getElementById('newCustomerForm');
  var extraWrap = document.getElementById('extraContactsWrap');
  var extraSeq = 1;

  function renumberExtraContacts() {
    var items = extraWrap.querySelectorAll('.contact-accordion');
    items.forEach(function (det, idx) {
      var numEl = det.querySelector('.js-ct-num');
      if (numEl) numEl.textContent = '#' + (idx + 2);
    });
  }

  document.getElementById('addExtraContactBtn').addEventListener('click', function () {
    extraWrap.querySelectorAll('.contact-accordion[open]').forEach(function (d) {
      d.removeAttribute('open');
    });

    extraSeq += 1;
    var det = document.createElement('details');
    det.className = 'contact-accordion';
    det.setAttribute('open', '');
    det.innerHTML =
      '<summary>' +
        '<span class="ct-summary-left">' +
          '<span class="ct-chevron">&#9654;</span>' +
          '<span>Additional Contact <span class="js-ct-num">#' + extraSeq + '</span> &mdash; <span class="js-ct-title muted">New Contact</span></span>' +
        '</span>' +
        '<button type="button" class="soft sm danger js-remove-ct">Remove</button>' +
      '</summary>' +
      '<div class="contact-accordion-body">' +
        '<div class="fieldgrid">' +
          '<label><span class="lbl">Contact Name <span class="req">*</span></span>' +
            '<input type="text" class="js-ct-name" placeholder="Contact person name" required>' +
          '</label>' +
          '<label><span class="lbl">Designation</span>' +
            '<input type="text" class="js-ct-designation" placeholder="e.g. Assistant, Family">' +
          '</label>' +
          '<label><span class="lbl">Mobile <span class="req">*</span></span>' +
            '<input type="text" class="js-ct-mobile" placeholder="10-digit mobile" required>' +
          '</label>' +
          '<label><span class="lbl">Alternate Mobile</span>' +
            '<input type="text" class="js-ct-alt" placeholder="Optional">' +
          '</label>' +
          '<label><span class="lbl">Email</span>' +
            '<input type="email" class="js-ct-email" placeholder="contact@example.com">' +
          '</label>' +
        '</div>' +
      '</div>';

    var nameInput = det.querySelector('.js-ct-name');
    var titleEl = det.querySelector('.js-ct-title');
    nameInput.addEventListener('input', function () {
      var val = nameInput.value.trim();
      titleEl.textContent = val || 'New Contact';
      titleEl.classList.toggle('muted', !val);
    });

    det.querySelector('.js-remove-ct').addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      det.remove();
      renumberExtraContacts();
    });

    extraWrap.appendChild(det);
    renumberExtraContacts();
    nameInput.focus();
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = VaahanValidate.checkForm(form, {
      name: { required: true, label: 'Customer Name' },
      contact_name: { required: true, label: 'Contact Name' },
      contact_mobile: { required: true, mobile: true, label: 'Mobile' },
      contact_email: { email: true, label: 'Email' }
    });
    if (!ok) return;

    var contacts = [{
      name: form.contact_name.value.trim(),
      designation: form.contact_designation.value.trim(),
      mobile: form.contact_mobile.value.trim(),
      alternate_mobile: form.contact_alt_mobile.value.trim(),
      email: form.contact_email.value.trim(),
      is_primary: true
    }];

    var extraItems = extraWrap.querySelectorAll('.contact-accordion');
    for (var i = 0; i < extraItems.length; i++) {
      var box = extraItems[i];
      var ctName = box.querySelector('.js-ct-name').value.trim();
      var ctMobile = box.querySelector('.js-ct-mobile').value.trim();
      if (!ctName || !ctMobile) {
        box.setAttribute('open', '');
        Vaahan.toast('Please enter Contact Name and Mobile for Additional Contact #' + (i + 2), 'warning');
        return;
      }
      contacts.push({
        name: ctName,
        designation: box.querySelector('.js-ct-designation').value.trim(),
        mobile: ctMobile,
        alternate_mobile: box.querySelector('.js-ct-alt').value.trim(),
        email: box.querySelector('.js-ct-email').value.trim(),
        is_primary: false
      });
    }

    var payload = {
      name: form.name.value.trim(),
      customer_type: form.customer_type.value,
      source: form.source.value,
      gstin: form.gstin.value.trim(),
      notes: form.notes.value.trim(),
      contacts: contacts,
      addresses: []
    };

    if (form.addr_line1.value.trim() !== '' && form.addr_city.value.trim() !== '') {
      payload.addresses.push({
        address_type: 'billing',
        line1: form.addr_line1.value.trim(),
        city: form.addr_city.value.trim(),
        state: form.addr_state.value.trim(),
        country: 'India',
        pincode: form.addr_pincode.value.trim(),
        is_primary: true
      });
    }

    VaahanApi.post('customers', payload).then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(form, res.errors, res.message || 'Could not create customer');
        return;
      }
      Vaahan.toast('Customer created', 'success');
      setTimeout(function () { location.href = 'view.php?id=' + res.data.id; }, 900);
    });
  });
})();
</script>
