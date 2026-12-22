<?php
require_once __DIR__ . '/mock-data.php';

$pageTitle = $pageTitle ?? 'SendIn — Storefront UMKM & Last-Mile Delivery';
$activeNav = $activeNav ?? 'beranda';
$bodyClass = $bodyClass ?? 'has-bottom-nav';
$includeLeaflet = $includeLeaflet ?? false;
$user = sendin_current_user();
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
</head>
<body class="<?= sendin_h($bodyClass) ?>">

<div class="announcement-bar">
  <span class="announcement-bar__dot" aria-hidden="true"></span>
  <span>Pengiriman UMKM Lokal DIY • Kurir Terdekat Ditugaskan Otomatis • Lacak Real-Time &amp; Bukti Foto</span>
</div>

<header class="site-header">
  <div class="container">
    <nav class="navbar" aria-label="Navigasi Utama">
      <div class="navbar__left">
        <button type="button" class="mobile-menu-btn" id="mobile-menu-toggle" aria-label="Buka menu">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <a href="/index.php" aria-label="Beranda SendIn">
          <?= sendin_render_logo('light', '36px') ?>
        </a>
        <div class="navbar__links">
          <a href="/index.php#kategori" class="navbar__link <?= $activeNav === 'kategori' ? 'is-active' : '' ?>">Kategori</a>
          <a href="/index.php#katalog" class="navbar__link <?= $activeNav === 'beranda' ? 'is-active' : '' ?>">Katalog</a>
          <a href="/pesanan.php" class="navbar__link <?= $activeNav === 'pesanan' ? 'is-active' : '' ?>">Pesanan Saya</a>
          <a href="/lacak.php" class="navbar__link <?= $activeNav === 'lacak' ? 'is-active' : '' ?>">Lacak</a>
        </div>
      </div>

      <form class="navbar__search" action="/index.php#kategori" method="get" role="search" data-search-form>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3" stroke-linecap="round"/></svg>
        <input type="search" name="q" placeholder="Cari produk UMKM lokal..." data-catalog-search aria-label="Cari produk UMKM">
      </form>

      <div class="navbar__actions">
        <a href="/kurir/index.php" class="portal-switcher" title="Buka Portal Kurir">Portal Kurir</a>
        <a href="/admin/index.php" class="portal-switcher" title="Buka Portal Admin">Admin</a>
        <a href="/pesanan.php" class="icon-btn" aria-label="Pesanan Aktif">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
          <span class="cart-count" data-active-order-count>2</span>
        </a>
        <?php if ($user): ?>
          <a href="/logout.php" class="btn btn-secondary btn-sm navbar__login-btn" title="Keluar akun"><?= sendin_h($user['name']) ?> (Keluar)</a>
        <?php else: ?>
          <a href="/login.php" class="btn btn-secondary btn-sm navbar__login-btn">Masuk</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>

  <?php if ($activeNav === 'beranda'): ?>
  <div class="mobile-search-bar">
    <form class="navbar__search" action="/index.php#kategori" method="get" role="search" data-search-form style="max-width:none;border-radius:12px;">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3" stroke-linecap="round"/></svg>
      <input type="search" name="q" placeholder="Cari kopi, batik, sambal UMKM..." data-catalog-search aria-label="Cari produk UMKM">
    </form>
  </div>
  <?php endif; ?>
</header>

<dialog id="mobile-nav-dialog" class="sendin-modal" aria-label="Menu Navigasi">
  <div class="sendin-modal__inner">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <?= sendin_render_logo('light', '30px') ?>
      <button type="button" data-close-dialog aria-label="Tutup menu" style="font-size:20px;padding:4px 8px;">✕</button>
    </div>
    <div style="display:flex;flex-direction:column;gap:8px;">
      <a href="/index.php" class="btn btn-outline btn-full" style="border-color:var(--color-border-default);">Beranda &amp; Katalog UMKM</a>
      <a href="/pesanan.php" class="btn btn-outline btn-full" style="border-color:var(--color-border-default);">Daftar Pesanan Saya</a>
      <a href="/lacak.php" class="btn btn-outline btn-full" style="border-color:var(--color-border-default);">Pelacakan Kiriman Real-Time</a>
      <hr style="border:none;border-top:1px solid var(--color-border-default);margin:4px 0;">
      <a href="/kurir/index.php" class="btn btn-secondary btn-full">Buka Portal Kurir Mitra</a>
      <a href="/admin/index.php" class="btn btn-secondary btn-full">Buka Portal Admin UMKM</a>
      <a href="/login.php" class="btn btn-primary btn-full">Masuk / Akun Demo →</a>
    </div>
  </div>
</dialog>
