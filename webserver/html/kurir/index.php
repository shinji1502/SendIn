<?php
$pageTitle = 'Beranda Tugas Kurir — SendIn';
$kurirNav = 'tugas';
require_once __DIR__ . '/../includes/kurir-header.php';
?>

<main class="section" style="padding-top:24px;">
  <div class="container">
    <div class="admin-page-head" style="margin-bottom:22px;">
      <div>
        <h1 class="h1">Beranda Tugas Kurir</h1>
        <p class="text-secondary" style="margin-top:4px;">Tugas ditugaskan otomatis berdasarkan jarak terdekat ke gerai UMKM. Konfirmasi status maksimal 3 tap.</p>
      </div>
      <span style="display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:99px;background:var(--color-bg-canvas);border:1px solid var(--color-border-default);font-size:12px;font-weight:600;">
        📍 Area Aktif: Sleman &amp; Kota Yogyakarta
      </span>
    </div>

    <!-- Bento KPI Row (2 cards Mobile / 3 cards Desktop) -->
    <div class="kurir-kpi-grid">
      <div class="kurir-kpi kurir-kpi--dark">
        <span style="font-size:13px;color:var(--color-text-muted);">Tugas Aktif Saat Ini</span>
        <div class="kurir-kpi__val text-lime" data-kpi-active>2 Paket</div>
        <span class="kpi-pill kpi-pill--dark">Auto-assign aktif</span>
      </div>

      <div class="kurir-kpi">
        <span class="text-secondary" style="font-size:13px;">Selesai Hari Ini</span>
        <div class="kurir-kpi__val" data-kpi-done>6 Paket</div>
        <span class="kpi-pill kpi-pill--emerald">100% Foto Bukti ✓</span>
      </div>

      <div class="kurir-kpi kurir-kpi--fleet">
        <span class="text-secondary" style="font-size:13px;">Status Armada &amp; Wilayah</span>
        <div class="h2">Sleman Selatan</div>
        <span class="text-accent" style="font-size:12px;font-weight:600;">Honda Vario (AB 4123 XY) • Kapasitas 20 kg</span>
      </div>
    </div>

    <div class="section-header" style="margin-bottom:16px;">
      <h2 class="h2">Tugas Auto-Assigned (Urutan Rute Terdekat)</h2>
      <span class="text-accent" style="font-size:12px;font-weight:700;">Diurutkan otomatis (estimasi rute)</span>
    </div>

    <div id="kurir-tasks-grid" class="kurir-tasks-grid" aria-live="polite"></div>
  </div>
</main>

<nav class="mobile-bottom-nav" aria-label="Navigasi Kurir Mobile">
  <a href="/kurir/index.php" class="mobile-bottom-nav__item is-active">
    <span class="mobile-bottom-nav__pill">📦</span>
    <span>Tugas</span>
  </a>
  <a href="/kurir/rute.php" class="mobile-bottom-nav__item">
    <span class="mobile-bottom-nav__pill">🗺️</span>
    <span>Peta Rute</span>
  </a>
  <a href="/kurir/bukti.php" class="mobile-bottom-nav__item">
    <span class="mobile-bottom-nav__pill">📷</span>
    <span>Foto Bukti</span>
  </a>
  <a href="/index.php" class="mobile-bottom-nav__item">
    <span class="mobile-bottom-nav__pill">🏪</span>
    <span>Toko</span>
  </a>
</nav>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
