<?php if (empty($public)): ?>
</main>
<footer class="footer">Vaahan · Driver &amp; Fleet Management SaaS</footer>
<?php endif; ?>
<div id="toast" class="toast" hidden></div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= $base ?>frontend/assets/js/api.js?v=20261228b"></script>
<script src="<?= $base ?>frontend/assets/js/validate.js?v=20261228b"></script>
<script src="<?= $base ?>frontend/assets/js/helpers.js?v=20261228b"></script>
<script>
(function () {
  if (window.jQuery && jQuery.fn.select2) {
    jQuery('select:not(.no-select2)').select2({ width: '100%' });
    jQuery(document).on('click', 'label', function (e) {
      if (e.target.closest('.select2-container')) {
        e.preventDefault();
      }
    });
  }
  if (window.flatpickr) {
    flatpickr('input[type="date"]', {
      dateFormat: 'Y-m-d',
      altInput: true,
      altFormat: 'd-M-Y',
      allowInput: true
    });
    flatpickr('input[type="time"]', {
      enableTime: true,
      noCalendar: true,
      time_24hr: false,
      dateFormat: 'H:i',
      altInput: true,
      altFormat: 'h:i K',
      allowInput: true
    });
    flatpickr('input[type="datetime-local"]', {
      enableTime: true,
      time_24hr: false,
      dateFormat: 'Y-m-d H:i:S',
      altInput: true,
      altFormat: 'd-M-Y h:i K',
      allowInput: true
    });
  }
  if (window.VaahanAuth && VaahanAuth.can) {
    var permEls = document.querySelectorAll('[data-perm]');
    for (var i = 0; i < permEls.length; i++) {
      var parts = permEls[i].getAttribute('data-perm').split('.');
      if (!VaahanAuth.can(parts[0], parts[1] || 'view')) {
        permEls[i].style.display = 'none';
      }
    }
  }
  var user = window.VaahanAuth ? VaahanAuth.getUser() : null;
  var badge = document.getElementById('headerUserBadge');
  if (badge && user) {
    var label = user.name || 'Account';
    if (user.organization_name) {
      label += ' · ' + user.organization_name;
    } else if (user.role === 'saas_admin') {
      label += ' · Infipre Admin';
    }
    badge.textContent = label;
  }
  var logoutBtn = document.getElementById('headerLogoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function () {
      VaahanAuth.logout();
    });
  }
})();
</script>
</body>
</html>

