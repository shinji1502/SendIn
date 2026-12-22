<?php
require_once __DIR__ . '/includes/mock-data.php';
sendin_require_page_role('pembeli'); // pelacakan hanya untuk pembeli yang sudah login
$pageTitle = 'Pelacakan Kiriman Real-Time — SendIn';
$activeNav = 'lacak';
$bodyClass = 'bg-surface has-bottom-nav';
require_once __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:28px;">
  <div class="container-narrow" id="tracking-root" style="display:flex;flex-direction:column;gap:16px;">
    <!-- Top Tracking Status Bar -->
    <div class="tracking-header-bar">
      <div style="display:flex;align-items:center;gap:12px;">
        <a href="/pesanan.php" aria-label="Kembali ke Pesanan Saya" style="display:inline-flex;padding:4px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0F1115" stroke-width="2" stroke-linecap="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </a>
        <h1 class="h3 text-accent" id="track-status-heading">Sedang Menuju Alamat Anda</h1>
      </div>
      <a href="/kurir/rute.php" id="track-courier-link" class="text-secondary" style="font-size:12px;font-weight:600;" title="Simulasi aksi kurir">Buka Portal Kurir ↗</a>
    </div>

    <!-- Estimasi Tiba Card + 3-Step Horizontal Stepper -->
    <section class="card" style="display:flex;flex-direction:column;gap:18px;">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
          <div class="overline">ESTIMASI TIBA</div>
          <div class="h2" id="track-eta-text" style="margin-top:2px;">Estimasi tiba: Hari ini, 14:30 – 15:00</div>
        </div>
        <span id="track-status-badge" class="status-badge status-badge--transit">Sedang Menuju Alamat Anda</span>
      </div>

      <div class="stepper" aria-label="Progres Pengiriman">
        <div class="stepper__track"><div class="stepper__fill" id="stepper-fill" style="width:50%;"></div></div>

        <div class="stepper__step is-done">
          <span class="stepper__circle" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
          </span>
          <span class="stepper__label">1. Sedang Diproses</span>
        </div>

        <div class="stepper__step is-active">
          <span class="stepper__circle" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2M15 18H9M19 18h2a1 1 0 0 0 1-1v-3.65l-3.48-4.35H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
          </span>
          <span class="stepper__label">2. Sedang Menuju Alamat Anda</span>
        </div>

        <div class="stepper__step">
          <span class="stepper__circle" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
          </span>
          <span class="stepper__label">3. Pesanan Tiba</span>
        </div>
      </div>
    </section>

    <!-- SLA Info Banner -->
    <div class="sla-banner">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
      <span>Jaminan Ketepatan Waktu SendIn • Status otomatis sinkron dari kurir</span>
    </div>

    <!-- Order & Courier Card -->
    <section class="card" style="display:flex;flex-direction:column;gap:14px;">
      <div style="display:flex;align-items:center;gap:14px;">
        <div class="order-card__thumb" id="track-thumb" style="width:62px;height:62px;"></div>
        <div style="flex:1;min-width:0;">
          <strong id="track-item-title">Sepatu Batik Lokal (1× • 800g)</strong>
          <div class="text-secondary" id="track-courier-info" style="font-size:13px;">Kurir: Budi Santoso • Vario AB 4123 XY</div>
          <div class="text-muted" id="track-route-info" style="font-size:12px;">Andi Footwear → Jl. Pogung Baru No. 10 • Ongkir Rp9.500</div>
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <button type="button" id="copy-resi-btn" class="resi-copy-chip">
          <span>Resi: <strong id="track-resi-value">SND-20261211-0042</strong></span>
          <span class="text-accent" style="font-size:12px;">Salin</span>
        </button>
        <a href="/pesanan.php" class="btn btn-secondary btn-sm">Rincian Pesanan</a>
      </div>
    </section>

    <!-- Vertical Chronological Timeline -->
    <section class="card" style="display:flex;flex-direction:column;gap:16px;">
      <h2 class="h3">Riwayat Status Pengiriman</h2>
      <div id="track-timeline" class="timeline"></div>
    </section>

    <!-- Completed Order Photo Proof of Delivery (PHOTO ONLY — NO SIGNATURE) -->
    <section class="card" id="bukti-foto" style="display:flex;flex-direction:column;gap:14px;">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <h2 class="h3">Lihat Foto Bukti Terima</h2>
        <span style="padding:4px 10px;border-radius:99px;background:var(--color-bg-surface);color:var(--color-text-secondary);font-size:11px;font-weight:600;">Foto Saja • Tanpa TTD</span>
      </div>

      <div class="pod-preview">
        <div class="pod-preview__img">
          <img id="track-pod-img" src="" alt="Foto bukti serah terima paket">
          <span class="pod-preview__ts" id="track-pod-ts">11 Des • 14:42</span>
        </div>
        <div>
          <strong id="track-pod-title">Tersedia otomatis saat status "Pesanan Tiba"</strong>
          <p class="text-secondary" id="track-pod-desc" style="font-size:13px;margin-top:4px;"></p>
        </div>
      </div>
    </section>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
