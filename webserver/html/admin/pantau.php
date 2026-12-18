<?php
$pageTitle = 'Pantau Pengiriman & Detail Perjalanan — Admin SendIn';
$adminNav = 'pantau';
$includeLeaflet = true;
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div>
  <h1 class="h1">Pantau Pengiriman &amp; Detail Perjalanan</h1>
  <p class="text-secondary" style="margin-top:4px;">Monitoring rute kurir real-time, sinkronisasi status, dan audit foto bukti terima tanpa tanda tangan.</p>
</div>

<div class="pantau-split">
  <!-- Left: Filterable Order List -->
  <section class="card" style="display:flex;flex-direction:column;gap:14px;">
    <input class="form-input" id="pantau-search" type="search" placeholder="Cari resi, nama pembeli, atau kurir...">

    <div class="filter-tabs">
      <button type="button" class="filter-tab is-active" data-pantau-filter="Semua">Semua</button>
      <button type="button" class="filter-tab" data-pantau-filter="Sedang Menuju Alamat Anda">Menuju</button>
      <button type="button" class="filter-tab" data-pantau-filter="Dijemput">Dijemput</button>
      <button type="button" class="filter-tab" data-pantau-filter="Menunggu">Menunggu</button>
      <button type="button" class="filter-tab" data-pantau-filter="Pesanan Tiba">Tiba</button>
    </div>

    <div id="pantau-order-list" style="display:flex;flex-direction:column;gap:10px;"></div>
  </section>

  <!-- Right: Live Monitoring Detail Panel -->
  <section class="card" style="display:flex;flex-direction:column;gap:16px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
      <div style="display:flex;align-items:center;gap:12px;">
        <div id="pantau-prod-thumb" class="mini-prod-thumb"></div>
        <div>
          <h2 class="h2" id="pantau-resi">SND-20261211-0042</h2>
          <div class="text-secondary" id="pantau-meta" style="font-size:13px;">Budi Santoso (Vario AB 4123 XY) • Rina Wijaya</div>
        </div>
      </div>
      <span id="pantau-badge" class="status-badge status-badge--transit">Sedang Menuju Alamat Anda</span>
    </div>

    <div id="admin-pantau-map" class="map-box" style="height:220px;"></div>

    <div>
      <h3 class="h3" style="font-size:15px;margin-bottom:12px;">Timeline Sinkron (Pembeli &amp; Kurir)</h3>
      <div id="pantau-timeline" class="timeline"></div>
    </div>

    <div style="background:var(--color-bg-surface);border:1px solid var(--color-border-default);border-radius:16px;padding:14px;">
      <div class="pod-preview">
        <div class="pod-preview__img" style="width:124px;height:86px;">
          <img id="pantau-pod-img" src="" alt="Foto bukti terima audit">
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;">
          <strong style="font-size:14px;">Foto Bukti Terima (Audit &amp; Sengketa)</strong>
          <p class="text-secondary" id="pantau-pod-desc" style="font-size:12px;"></p>
          <span class="kpi-pill kpi-pill--emerald" id="pantau-pod-tag">Terverifikasi Sistem</span>
        </div>
      </div>
    </div>
  </section>
</div>

</main>
</div>

<nav class="admin-mobile-bottomnav" aria-label="Navigasi Admin Mobile">
  <a href="/admin/index.php"><span class="admin-mobile-bottomnav__pill">📊</span><span>SLA</span></a>
  <a href="/admin/pantau.php" class="is-active"><span class="admin-mobile-bottomnav__pill">📍</span><span>Pantau</span></a>
  <a href="/admin/produk.php"><span class="admin-mobile-bottomnav__pill">📦</span><span>Produk</span></a>
  <a href="/admin/kurir-tarif.php"><span class="admin-mobile-bottomnav__pill">🛵</span><span>Kurir</span></a>
</nav>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/map.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
