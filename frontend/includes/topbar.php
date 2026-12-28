<?php if (empty($public)): ?>
  <div class="flex">
    <a class="btn soft small" href="<?= $base ?>frontend/profile.php" id="headerUserBadge">Account</a>
    <button type="button" class="btn outline small" id="headerLogoutBtn">Logout</button>
  </div>
</header>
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
