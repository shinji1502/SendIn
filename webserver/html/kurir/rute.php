<?php
$pageTitle = 'Detail Pengantaran & Peta Rute — Portal Kurir SendIn';
$kurirNav = 'rute';
$includeLeaflet = true;
$compactHeader = true;
require_once __DIR__ . '/../includes/kurir-header.php';
?>

<header class="kurir-header" style="padding:14px 24px;">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
    <div style="display:flex;align-items:center;gap:12px;">
      <a href="/kurir/index.php" aria-label="Kembali ke Beranda Kurir" style="display:inline-flex;color:#FFFFFF;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      </a>
      <strong id="rute-resi" style="font-family:var(--font-display);font-size:16px;">SND-20261211-0042</strong>
    </div>
    <span class="kpi-pill kpi-pill--lime">Menuju Pembeli</span>
  </div>
</header>

<main class="rute-split">
  <!-- Left Panel (40% Desktop / Bottom Sheet Mobile) -->
  <section class="rute-panel">
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div class="card-surface" style="padding:18px;display:flex;flex-direction:column;gap:14px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
          <div>
            <div class="overline">PENERIMA PAKET</div>
            <h1 class="h2" id="rute-buyer-name" style="margin-top:2px;">Rina Wijaya</h1>
            <div class="text-secondary" id="rute-buyer-phone" style="font-size:13px;">0812-3456-7890</div>
          </div>
          <a id="rute-call-link" href="tel:081234567890" class="btn btn-outline btn-sm" style="border-color:var(--color-border-strong);">📞 Telepon</a>
        </div>

        <div style="background:var(--color-bg-canvas);padding:12px 14px;border-radius:12px;">
          <div style="font-weight:600;font-size:13px;" id="rute-address">Jl. Pogung Baru No. 10, Sinduadi, Mlati, Sleman</div>
          <div class="text-secondary" style="font-size:12px;margin-top:3px;" id="rute-note">Catatan: Rumah pagar hijau sebelah warung kelontong</div>
        </div>
      </div>

      <div class="card" style="padding:16px 18px;box-shadow:none;display:flex;flex-direction:column;gap:8px;">
        <div class="overline text-secondary">DETAIL BARANG &amp; PENGIRIMAN</div>
        <strong class="h3" id="rute-item">1× Sepatu Batik Lokal</strong>
        <div class="text-secondary" id="rute-store" style="font-size:12px;">Gerai Jemput: Andi Footwear (Jl. Malioboro 40)</div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px;">
          <span class="pill-cat" style="background:var(--color-bg-surface);" id="rute-weight">Berat: 0,8 kg</span>
          <span class="pill-cat" style="background:var(--color-bg-surface);" id="rute-fee">Ongkir: Rp9.500</span>
          <span class="pill-cat" style="background:var(--color-bg-surface);" id="rute-dist">Jarak: 4,2 km</span>
        </div>
      </div>

      <div class="sla-banner" id="rute-status-banner">✓ Status aktif: Sedang Menuju Alamat Anda (Sinkron Live)</div>

      <div style="background:var(--color-bg-surface);padding:12px 14px;border-radius:12px;font-size:12px;display:flex;flex-direction:column;gap:6px;">
        <span class="text-secondary">1. Paket Dijemput dari UMKM ✓</span>
        <strong class="text-accent">2. Menuju Alamat Pembeli (Sedang Berlangsung)</strong>
        <span class="text-muted">3. Tiba di Lokasi &amp; Unggah Foto Bukti Terima</span>
      </div>
    </div>

    <button type="button" id="rute-primary-cta" class="btn btn-primary btn-lg btn-full">
      Tiba di Lokasi &amp; Foto Bukti →
    </button>
  </section>

  <!-- Right Panel (60% Desktop / Top 45% Mobile): Leaflet OpenStreetMap -->
  <section class="rute-map-area" aria-label="Peta Rute Pengantaran OpenStreetMap">
    <div class="rute-eta-overlay">
      <span>➤</span>
      <span id="rute-eta-pill">4,2 km • Estimasi 14 Menit (OpenStreetMap)</span>
    </div>
    <div id="kurir-route-map" class="rute-map-canvas"></div>
  </section>
</main>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/map.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
