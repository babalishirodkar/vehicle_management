<?php
$base   = '../../../';
$title  = 'Customer Details';
$portal = 'agency';
$active = 'customers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">CUSTOMER DETAILS</div>
    <h2 id="custHeading">Loading Customer...</h2>
  </div>
  <div class="flex">
    <a class="btn teal small" data-perm="customers.edit" id="editLink" href="#">Edit Customer</a>
    <button type="button" class="danger small" data-perm="customers.delete" id="deleteBtn">Delete</button>
    <a class="btn soft small" href="list.php">Back to List</a>
  </div>
</div>

<div class="stack">
  <section class="card pad">
    <h3 class="panel-title">Customer Profile</h3>
    <hr class="divider">
    <div class="tablewrap">
      <table>
        <thead><tr><th>Property</th><th>Value</th></tr></thead>
        <tbody id="profileBody"><tr><td colspan="2" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>

  <section class="card pad">
    <div class="between" style="margin-bottom:12px">
      <h3 class="panel-title" style="margin:0">Contacts</h3>
      <button type="button" class="btn primary small" data-perm="customers.edit" id="addContactBtn">+ Add Contact</button>
    </div>
    <div id="contactsWrap" class="muted">Loading...</div>
  </section>

  <section class="card">
    <div class="pad">
      <h3 class="panel-title">Addresses</h3>
    </div>
    <div class="tablewrap">
      <table>
        <thead><tr><th>Type</th><th>Address</th><th>City</th><th>State</th><th>Pincode</th></tr></thead>
        <tbody id="addressesBody"><tr><td colspan="5" class="muted">Loading...</td></tr></tbody>
      </table>
    </div>
  </section>
</div>

<!-- Add / Edit Contact Modal -->
<div class="modal-backdrop" id="contactModal" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="contactModalTitle">
    <div class="between" style="margin-bottom:12px">
      <h3 id="contactModalTitle" style="margin:0">Add Contact</h3>
      <button type="button" class="soft sm" id="closeContactModal">&times;</button>
    </div>
    <form id="contactModalForm" novalidate>
      <div class="form-alert" data-form-alert hidden></div>
      <input type="hidden" name="contact_id" value="">
      <div class="fieldgrid">
        <label><span class="lbl">Contact Name <span class="req">*</span></span>
          <input type="text" name="name" required>
        </label>
        <label><span class="lbl">Designation</span>
          <input type="text" name="designation" placeholder="e.g. Manager, Spouse">
        </label>
        <label><span class="lbl">Mobile <span class="req">*</span></span>
          <input type="text" name="mobile" required>
        </label>
        <label><span class="lbl">Alternate Mobile</span>
          <input type="text" name="alternate_mobile">
        </label>
        <label><span class="lbl">Email</span>
          <input type="email" name="email">
        </label>
      </div>
      <label class="inline-check" style="display:flex;align-items:center;gap:8px;margin-top:8px;font-size:13.5px;font-weight:600">
        <input type="checkbox" name="is_primary" style="width:auto;height:auto">
        <span>Set as Primary Contact</span>
      </label>
      <div class="form-actions">
        <button type="button" class="soft" id="cancelContactModal">Cancel</button>
        <button type="submit" class="primary">Save Contact</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var params = new URLSearchParams(location.search);
  var id = params.get('id');
  if (!id) { location.href = 'list.php'; return; }

  document.getElementById('editLink').href = 'edit.php?id=' + encodeURIComponent(id);

  var contactsWrap  = document.getElementById('contactsWrap');
  var modal         = document.getElementById('contactModal');
  var modalTitle    = document.getElementById('contactModalTitle');
  var modalForm     = document.getElementById('contactModalForm');
  var loadedContacts = [];

  function openContactModal(ct) {
    modalForm.reset();
    var alertBox = modalForm.querySelector('[data-form-alert]');
    if (alertBox) alertBox.hidden = true;

    if (ct) {
      modalTitle.textContent = 'Edit Contact';
      modalForm.contact_id.value = ct.id;
      modalForm.name.value = ct.name || '';
      modalForm.designation.value = ct.designation || '';
      modalForm.mobile.value = ct.mobile || '';
      modalForm.alternate_mobile.value = ct.alternate_mobile || '';
      modalForm.email.value = ct.email || '';
      modalForm.is_primary.checked = !!ct.is_primary;
    } else {
      modalTitle.textContent = 'Add Contact';
      modalForm.contact_id.value = '';
      modalForm.is_primary.checked = loadedContacts.length === 0;
    }
    modal.hidden = false;
    modalForm.name.focus();
  }

  function closeModal() {
    modal.hidden = true;
  }

  document.getElementById('addContactBtn').addEventListener('click', function () { openContactModal(null); });
  document.getElementById('closeContactModal').addEventListener('click', closeModal);
  document.getElementById('cancelContactModal').addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });

  function renderContacts(contacts) {
    loadedContacts = contacts;
    if (contacts.length === 0) {
      contactsWrap.innerHTML = '<div class="empty">No contacts recorded.</div>';
      return;
    }

    var canEdit = VaahanAuth.can('customers', 'edit');
    var primary = contacts.find(function (c) { return c.is_primary; }) || contacts[0];
    var others  = contacts.filter(function (c) { return c.id !== primary.id; });

    var html =
      '<div class="contact-primary-box">' +
        '<div class="between" style="margin-bottom:10px">' +
          '<div class="flex">' +
            '<strong>' + Vaahan.esc(primary.name) + '</strong>' +
            (primary.designation ? '<span class="muted">(' + Vaahan.esc(primary.designation) + ')</span>' : '') +
            Vaahan.pill('Primary') +
          '</div>' +
          (canEdit ? '<button type="button" class="soft sm js-edit-ct" data-id="' + primary.id + '">Edit</button>' : '') +
        '</div>' +
        '<div class="fieldgrid">' +
          '<div><div class="tiny muted">Mobile</div><strong>' + Vaahan.esc(primary.mobile) + '</strong></div>' +
          '<div><div class="tiny muted">Alternate Mobile</div><strong>' + Vaahan.esc(primary.alternate_mobile || '-') + '</strong></div>' +
          '<div><div class="tiny muted">Email</div><strong>' + Vaahan.esc(primary.email || '-') + '</strong></div>' +
        '</div>' +
      '</div>';

    if (others.length > 0) {
      html += '<div class="tiny muted" style="margin:12px 0 8px;font-weight:700;text-transform:uppercase;letter-spacing:.05em">Other Contacts (' + others.length + ')</div>';
      html += others.map(function (ct) {
        var subtitle = [ct.designation, ct.mobile].filter(Boolean).join(' · ');
        var btns = '';
        if (canEdit) {
          btns =
            '<div class="inline-actions" style="margin-top:12px">' +
              '<button type="button" class="soft sm js-primary-ct" data-id="' + ct.id + '">Set as Primary</button>' +
              '<button type="button" class="soft sm js-edit-ct" data-id="' + ct.id + '">Edit</button>' +
              '<button type="button" class="soft sm danger js-del-ct" data-id="' + ct.id + '" data-name="' + Vaahan.esc(ct.name) + '">Delete</button>' +
            '</div>';
        }
        return '<details class="contact-accordion">' +
          '<summary>' +
            '<span class="ct-summary-left">' +
              '<span class="ct-chevron">&#9654;</span>' +
              '<span>' + Vaahan.esc(ct.name) + '</span>' +
              (subtitle ? '<span class="muted" style="font-weight:500">&mdash; ' + Vaahan.esc(subtitle) + '</span>' : '') +
            '</span>' +
          '</summary>' +
          '<div class="contact-accordion-body">' +
            '<div class="fieldgrid">' +
              '<div><div class="tiny muted">Name</div><strong>' + Vaahan.esc(ct.name) + '</strong></div>' +
              '<div><div class="tiny muted">Designation</div><strong>' + Vaahan.esc(ct.designation || '-') + '</strong></div>' +
              '<div><div class="tiny muted">Mobile</div><strong>' + Vaahan.esc(ct.mobile) + '</strong></div>' +
              '<div><div class="tiny muted">Alternate Mobile</div><strong>' + Vaahan.esc(ct.alternate_mobile || '-') + '</strong></div>' +
              '<div><div class="tiny muted">Email</div><strong>' + Vaahan.esc(ct.email || '-') + '</strong></div>' +
            '</div>' +
            btns +
          '</div>' +
        '</details>';
      }).join('');
    }

    contactsWrap.innerHTML = html;
  }

  function loadCustomer() {
    VaahanApi.get('customers/' + encodeURIComponent(id)).then(function (res) {
      if (!res.ok || !res.data) {
        Vaahan.toast(res.message || 'Customer not found', 'error');
        return;
      }
      var c = res.data;
      document.getElementById('custHeading').textContent = c.name + ' (' + c.customer_code + ')';

      var props = [
        ['Customer Code', c.customer_code],
        ['Name', c.name],
        ['Type', c.customer_type],
        ['Source', c.source || '-'],
        ['GSTIN', c.gstin || '-'],
        ['Status', c.status],
        ['Notes', c.notes || '-']
      ];
      document.getElementById('profileBody').innerHTML = props.map(function (r) {
        return '<tr><td><strong>' + Vaahan.esc(r[0]) + '</strong></td><td>' + Vaahan.esc(r[1]) + '</td></tr>';
      }).join('');

      renderContacts(Array.isArray(c.contacts) ? c.contacts : []);

      var addrs = Array.isArray(c.addresses) ? c.addresses : [];
      document.getElementById('addressesBody').innerHTML = addrs.length === 0
        ? '<tr><td colspan="5" class="empty">No addresses recorded.</td></tr>'
        : addrs.map(function (a) {
            return '<tr><td>' + Vaahan.esc(a.address_type) + '</td><td>' + Vaahan.esc(a.line1) + '</td><td>' + Vaahan.esc(a.city) + '</td><td>' + Vaahan.esc(a.state || '-') + '</td><td>' + Vaahan.esc(a.pincode || '-') + '</td></tr>';
          }).join('');
    });
  }

  contactsWrap.addEventListener('click', function (e) {
    var editBtn = e.target.closest('.js-edit-ct');
    if (editBtn) {
      var ctId = parseInt(editBtn.getAttribute('data-id'), 10);
      var ct = loadedContacts.find(function (item) { return item.id === ctId; });
      if (ct) openContactModal(ct);
      return;
    }

    var primaryBtn = e.target.closest('.js-primary-ct');
    if (primaryBtn) {
      var pId = parseInt(primaryBtn.getAttribute('data-id'), 10);
      var pCt = loadedContacts.find(function (item) { return item.id === pId; });
      if (!pCt) return;
      VaahanApi.put('customers/' + encodeURIComponent(id) + '/contacts/' + pId, {
        name: pCt.name,
        designation: pCt.designation || '',
        mobile: pCt.mobile,
        alternate_mobile: pCt.alternate_mobile || '',
        email: pCt.email || '',
        is_primary: true
      }).then(function (res) {
        if (!res.ok) { Vaahan.toast(res.message || 'Could not update primary contact', 'error'); return; }
        Vaahan.toast('Primary contact updated', 'success');
        loadCustomer();
      });
      return;
    }

    var delBtn = e.target.closest('.js-del-ct');
    if (delBtn) {
      var dId = parseInt(delBtn.getAttribute('data-id'), 10);
      var dName = delBtn.getAttribute('data-name');
      Vaahan.confirmAction('Delete Contact?', 'Remove "' + dName + '" from this customer?').then(function (yes) {
        if (!yes) return;
        VaahanApi.del('customers/' + encodeURIComponent(id) + '/contacts/' + dId).then(function (res) {
          if (!res.ok) { Vaahan.toast(res.message || 'Cannot delete contact', 'error'); return; }
          Vaahan.toast('Contact deleted', 'success');
          loadCustomer();
        });
      });
    }
  });

  modalForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var ok = VaahanValidate.checkForm(modalForm, {
      name: { required: true, label: 'Contact Name' },
      mobile: { required: true, mobile: true, label: 'Mobile' },
      email: { email: true, label: 'Email' }
    });
    if (!ok) return;

    var contactId = modalForm.contact_id.value;
    var payload = {
      name: modalForm.name.value.trim(),
      designation: modalForm.designation.value.trim(),
      mobile: modalForm.mobile.value.trim(),
      alternate_mobile: modalForm.alternate_mobile.value.trim(),
      email: modalForm.email.value.trim(),
      is_primary: modalForm.is_primary.checked
    };

    var req = contactId
      ? VaahanApi.put('customers/' + encodeURIComponent(id) + '/contacts/' + encodeURIComponent(contactId), payload)
      : VaahanApi.post('customers/' + encodeURIComponent(id) + '/contacts', payload);

    req.then(function (res) {
      if (!res.ok) {
        VaahanValidate.showErrors(modalForm, res.errors, res.message || 'Could not save contact');
        return;
      }
      closeModal();
      Vaahan.toast(contactId ? 'Contact updated' : 'Contact added', 'success');
      loadCustomer();
    });
  });

  document.getElementById('deleteBtn').addEventListener('click', function () {
    Vaahan.confirmAction('Delete this customer?', 'Existing bookings will remain preserved.').then(function (yes) {
      if (!yes) return;
      VaahanApi.del('customers/' + encodeURIComponent(id)).then(function (res) {
        if (!res.ok) { Vaahan.toast(res.message || 'Cannot delete', 'error'); return; }
        Vaahan.toast('Customer deleted', 'success');
        setTimeout(function () { location.href = 'list.php'; }, 900);
      });
    });
  });

  loadCustomer();
})();
</script>
