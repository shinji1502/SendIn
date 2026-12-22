<?php
require_once __DIR__ . '/mock-data.php';
sendin_require_page_role('admin'); // hanya akun admin yang boleh membuka portal ini

$pageTitle = $pageTitle ?? 'Portal Admin UMKM — SendIn';
$adminNav = $adminNav ?? 'sla';
$includeLeaflet = $includeLeaflet ?? false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sendin_h($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <?php if ($includeLeaflet): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <?php endif; ?>
  <link rel="stylesheet" href="/assets/css/tokens.css">
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="bg-surface">

<!-- Mobile Admin Top Header -->
<header class="admin-mobile-topbar">
  <div style="display:flex;align-items:center;gap:10px;">
    <a href="/admin/index.php"><?= sendin_render_logo('dark', '26px') ?></a>
    <span class="kurir-badge">ADMIN</span>
  </div>
  <div style="display:flex;align-items:center;gap:10px;">
    <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:99px;background:var(--color-bg-dark-elevated);border:1px solid var(--color-border-dark);font-size:11px;font-weight:600;">
      <span style="width:7px;height:7px;border-radius:50%;background:var(--color-accent-lime-bright);"></span>
      <span data-online-couriers-short><?= (int)($SENDIN_LIVE_KPIS['onlineCouriers'] ?? 0) ?> Online</span>
    </span>
    <a href="/index.php" style="font-size:12px;color:var(--color-text-muted);">Toko</a>
  </div>
</header>

<div class="admin-shell">
  <!-- Desktop Jet Black Admin Sidebar -->
  <aside class="admin-sidebar" aria-label="Menu Portal Admin">
    <div>
      <div class="admin-sidebar__brand">
        <a href="/admin/index.php"><?= sendin_render_logo('dark', '36px') ?></a>
        <span class="overline overline--lime">PORTAL ADMIN UMKM</span>
      </div>

      <nav class="admin-sidebar__nav">
        <a href="/admin/index.php" class="admin-nav-item <?= $adminNav === 'sla' ? 'is-active' : '' ?>">
          <span class="admin-nav-item__left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
            <span>Dashboard SLA</span>
          </span>
        </a>
        <a href="/admin/pantau.php" class="admin-nav-item <?= $adminNav === 'pantau' ? 'is-active' : '' ?>">
          <span class="admin-nav-item__left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            <span>Pantau Pengiriman</span>
          </span>
          <span class="admin-nav-badge" data-active-order-count><?= (int)($SENDIN_LIVE_KPIS['activeOrders'] ?? 0) ?></span>
        </a>
        <a href="/admin/produk.php" class="admin-nav-item <?= $adminNav === 'produk' ? 'is-active' : '' ?>">
          <span class="admin-nav-item__left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
            <span>Kelola Produk UMKM</span>
          </span>
        </a>
        <a href="/admin/kurir-tarif.php" class="admin-nav-item <?= $adminNav === 'kurir' ? 'is-active' : '' ?>">
          <span class="admin-nav-item__left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2M15 18H9M19 18h2a1 1 0 0 0 1-1v-3.65l-3.48-4.35H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
            <span>Kurir &amp; Tarif</span>
          </span>
        </a>
      </nav>

      <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--color-border-dark);display:flex;flex-direction:column;gap:6px;">
        <a href="/index.php" class="admin-nav-item" style="font-size:13px;">↗ Lihat Storefront Pembeli</a>
        <a href="/kurir/index.php" class="admin-nav-item" style="font-size:13px;">↗ Lihat Portal Kurir</a>
      </div>
    </div>

    <div class="admin-sidebar__profile">
      <div style="display:flex;align-items:center;gap:10px;">
        <span class="kurir-avatar">AS</span>
        <div style="line-height:1.25;">
          <div style="font-size:13px;font-weight:700;">Admin SendIn</div>
          <div style="font-size:11px;color:var(--color-text-muted);">admin@sendin.id</div>
        </div>
      </div>
      <a href="/logout.php" style="font-size:11px;color:var(--color-text-muted);" title="Keluar">Keluar</a>
    </div>
  </aside>

  <main class="admin-main">
