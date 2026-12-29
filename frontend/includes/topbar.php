<?php if (empty($public)): ?>
  <div class="flex">
    <?php if (($portal ?? 'agency') !== 'superadmin'): ?>
      <div class="notif-wrap" id="notifWrap">
        <button type="button" class="btn soft small notif-btn" id="notifBellBtn" title="Notifications" aria-label="Notifications">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span class="notif-badge" id="notifBadge" hidden>0</span>
        </button>
        <div class="notif-dropdown" id="notifDropdown" hidden>
          <div class="notif-head">
            <strong>Notifications</strong>
            <button type="button" class="link tiny" id="notifReadAllBtn" style="background:none;padding:0">Mark all read</button>
          </div>
          <div class="notif-list" id="notifList">
            <div class="tiny muted" style="padding:14px">Loading...</div>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <a class="btn soft small" href="<?= $base ?>frontend/profile.php" id="headerUserBadge">Account</a>
    <button type="button" class="btn outline small" id="headerLogoutBtn">Logout</button>
  </div>
</header>
<?php if (($portal ?? 'agency') !== 'superadmin'): ?>
<script>
(function () {
  var wrap = document.getElementById('notifWrap');
  var btn  = document.getElementById('notifBellBtn');
  var drop = document.getElementById('notifDropdown');
  var badge = document.getElementById('notifBadge');
  var list = document.getElementById('notifList');
  if (!wrap || !btn) return;

  var base = document.body.getAttribute('data-base') || '';

  function linkFor(item) {
    if (!item.ref_id) return null;
    if (item.ref_type === 'trip') return base + 'frontend/modules/trips/view.php?id=' + item.ref_id;
    if (item.ref_type === 'booking') return base + 'frontend/modules/bookings/view.php?id=' + item.ref_id;
    if (item.ref_type === 'driver') return base + 'frontend/modules/drivers/view.php?id=' + item.ref_id;
    return null;
  }

  function renderNotifs(data) {
    var count = (data && data.unread_count) ? parseInt(data.unread_count, 10) : 0;
    if (count > 0) {
      badge.textContent = count > 99 ? '99+' : String(count);
      badge.hidden = false;
    } else {
      badge.hidden = true;
    }

    var items = (data && Array.isArray(data.items)) ? data.items : [];
    if (items.length === 0) {
      list.innerHTML = '<div class="tiny muted" style="padding:16px;text-align:center">No notifications yet.</div>';
      return;
    }
    list.innerHTML = items.map(function (it) {
      return '<div class="notif-item ' + (it.is_read ? '' : 'unread') + '" data-id="' + it.id + '" data-url="' + (linkFor(it) || '') + '">' +
        '<div class="notif-title">' + Vaahan.esc(it.title) + '</div>' +
        '<div class="tiny muted">' + Vaahan.esc(it.body) + '</div>' +
        '<div class="tiny muted" style="margin-top:3px">' + Vaahan.formatDate(it.created_at) + '</div>' +
      '</div>';
    }).join('');
  }

  function loadNotifs() {
    if (!window.VaahanApi || !window.VaahanAuth || !VaahanAuth.getToken()) return;
    VaahanApi.get('notifications?limit=15').then(function (res) {
      if (res.ok && res.data) renderNotifs(res.data);
    });
  }

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    drop.hidden = !drop.hidden;
    if (!drop.hidden) loadNotifs();
  });

  document.addEventListener('click', function (e) {
    if (!wrap.contains(e.target)) drop.hidden = true;
  });

  document.getElementById('notifReadAllBtn').addEventListener('click', function () {
    VaahanApi.post('notifications/read-all', {}).then(function () { loadNotifs(); });
  });

  list.addEventListener('click', function (e) {
    var row = e.target.closest('.notif-item');
    if (!row) return;
    var nid = row.getAttribute('data-id');
    var url = row.getAttribute('data-url');
    VaahanApi.post('notifications/' + nid + '/read', {}).then(function () {
      if (url) { window.location.href = url; } else { loadNotifs(); }
    });
  });

  document.addEventListener('DOMContentLoaded', function () {
    loadNotifs();
    setInterval(loadNotifs, 30000);
  });
})();
</script>
<?php endif; ?>
<main>
  <?php
    $heroEyebrow = (($portal ?? 'agency') === 'superadmin') ? 'VAAHAN · INFIPRE OPERATIONS' : 'VAAHAN · AGENCY OPERATIONS';
    $heroTitle = $title ?? 'Vaahan';
    $heroDesc = $bannerDesc ?? ((($portal ?? 'agency') === 'superadmin')
      ? 'Manage agencies, driver seat licenses, subscriptions, and role permissions.'
      : 'Manage bookings, customers, drivers, vehicles, and live trips.');
  ?>
  <section class="hero" style="margin-bottom:20px">
    <div style="position:relative;z-index:1">
      <div class="eyebrow" style="color:#f3c36b"><?= htmlspecialchars($heroEyebrow) ?></div>
      <h1><?= htmlspecialchars($heroTitle) ?></h1>
      <p><?= htmlspecialchars($heroDesc) ?></p>
    </div>
    <img src="<?= $base ?>frontend/assets/images/banner.svg" alt="Vaahan Fleet" style="width:220px;height:100px;border-radius:13px;object-fit:cover">
  </section>
<?php endif; ?>
