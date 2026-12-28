<?php
$base   = '../../../';
$title  = 'Customers';
$portal = 'agency';
$active = 'customers';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/topbar.php';
?>
<div class="pageintro between">
  <div>
    <div class="eyebrow">MASTERS</div>
    <h2>Customers</h2>
  </div>
  <a class="btn primary" data-perm="customers.create" href="new.php">+ New Customer</a>
</div>

<section class="card">
  <div class="filterbar">
    <input type="search" id="searchInput" placeholder="Search name, GSTIN, mobile, email...">
    <select id="typeFilter">
      <option value="">All Types</option>
      <option value="individual">Individual</option>
      <option value="corporate">Corporate</option>
    </select>
    <select id="statusFilter">
      <option value="">All Statuses</option>
      <option value="active">Active</option>
      <option value="inactive">Inactive</option>
    </select>
    <button type="button" class="soft" id="searchBtn">Filter</button>
  </div>

  <div class="tablewrap">
    <table>
      <thead>
        <tr>
          <th>Code</th>
          <th>Customer Name</th>
          <th>Type</th>
          <th>Source</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="customersBody">
        <tr><td colspan="6" class="muted">Loading...</td></tr>
      </tbody>
    </table>
  </div>

  <div id="pagination"></div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
<script>
(function () {
  var searchInput = document.getElementById('searchInput');
  var typeFilter = document.getElementById('typeFilter');
  var statusFilter = document.getElementById('statusFilter');

  function loadCustomers(page) {
    var p = page || 1;
    var query = 'customers?page=' + p + '&per_page=10';
    if (searchInput.value.trim() !== '') query += '&search=' + encodeURIComponent(searchInput.value.trim());
    if (typeFilter.value !== '') query += '&customer_type=' + encodeURIComponent(typeFilter.value);
    if (statusFilter.value !== '') query += '&status=' + encodeURIComponent(statusFilter.value);

    var tbody = document.getElementById('customersBody');
    tbody.innerHTML = '<tr><td colspan="6" class="muted">Loading...</td></tr>';

    VaahanApi.get(query).then(function (res) {
      if (!res.ok) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty">' + Vaahan.esc(res.message || 'Failed to load') + '</td></tr>';
        return;
      }
      var list = Array.isArray(res.data) ? res.data : [];
      if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty">No matching customers found.</td></tr>';
        Vaahan.renderPagination('#pagination', null, loadCustomers);
        return;
      }

      var canEdit = VaahanAuth.can('customers', 'edit');
      tbody.innerHTML = list.map(function (c) {
        return '<tr>' +
          '<td><strong>' + Vaahan.esc(c.customer_code) + '</strong></td>' +
          '<td><strong>' + Vaahan.esc(c.name) + '</strong>' + (c.gstin ? '<div class="tiny">GSTIN: ' + Vaahan.esc(c.gstin) + '</div>' : '') + '</td>' +
          '<td>' + Vaahan.esc(c.customer_type) + '</td>' +
          '<td>' + Vaahan.esc(c.source || '-') + '</td>' +
          '<td>' + Vaahan.pill(c.status) + '</td>' +
          '<td>' +
            '<a class="btn soft small" href="view.php?id=' + c.id + '">View</a> ' +
            (canEdit ? '<a class="btn outline small" href="edit.php?id=' + c.id + '">Edit</a>' : '') +
          '</td>' +
        '</tr>';
      }).join('');

      Vaahan.renderPagination('#pagination', res.meta, loadCustomers);
    });
  }

  document.getElementById('searchBtn').addEventListener('click', function () { loadCustomers(1); });
  jQuery('#typeFilter, #statusFilter').on('change', function () { loadCustomers(1); });
  searchInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') loadCustomers(1); });

  loadCustomers(1);
})();
</script>

