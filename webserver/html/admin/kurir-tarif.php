<?php
$pageTitle = 'Manajemen Kurir & Pengaturan Tarif — Admin SendIn';
$adminNav = 'kurir';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div class="admin-page-head">
  <div>
    <h1 class="h1">Manajemen Kurir &amp; Pengaturan Tarif</h1>
    <p class="text-secondary" style="margin-top:4px;">Kelola ketersediaan armada kurir mitra untuk auto-assign dan atur rumus tarif otomatis.</p>
  </div>
  <button type="button" id="add-courier-btn" class="btn btn-primary">+ Tambah Kurir</button>
</div>

<!-- 2-Tab Navigation -->
<div style="display:inline-flex;gap:6px;padding:5px;background:var(--color-bg-canvas);border:1px solid var(--color-border-default);border-radius:12px;align-self:flex-start;">
  <button type="button" class="filter-tab is-active" data-kt-tab="armada" style="border:none;">Armada &amp; Kurir Mitra</button>
  <button type="button" class="filter-tab" data-kt-tab="tarif" style="border:none;">Pengaturan Tarif Otomatis</button>
</div>

<!-- Tab 1: Armada & Kurir Mitra -->
<section class="card" data-kt-panel="armada">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Kurir</th>
          <th>Kendaraan &amp; Plat</th>
          <th>Kapasitas</th>
          <th>Wilayah</th>
          <th>Ketersediaan (Klik ubah)</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="admin-couriers-tbody"></tbody>
    </table>
  </div>
</section>

<!-- Tab 2: Pengaturan Tarif Otomatis + Live Simulator -->
<section data-kt-panel="tarif" style="display:none;">
  <div class="tarif-grid">
    <form id="tariff-form" class="card" style="display:flex;flex-direction:column;gap:16px;">
      <div>
        <h2 class="h3">Parameter Rumus Tarif Otomatis</h2>
        <p class="text-secondary" style="font-size:12px;margin-top:4px;">Mengacu pada tabel tarif (jarak &amp; berat). Perubahan langsung berlaku saat pembeli checkout.</p>
      </div>

      <div class="form-group">
        <label class="form-label" for="t-base">Tarif Dasar (0 – 2 km pertama) — Rp</label>
        <input class="form-input" id="t-base" type="number" min="0" step="100" value="4300" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="t-per-km">Tarif per Kilometer (tarif_per_km) — Rp/km</label>
        <input class="form-input" id="t-per-km" type="number" min="0" step="100" value="2000" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="t-per-kg">Tarif per Kilogram (tarif_per_kg) — Rp/kg</label>
        <input class="form-input" id="t-per-kg" type="number" min="0" step="100" value="1000" required>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-full">Simpan Pengaturan Tarif ✓</button>
    </form>

    <div class="tariff-card" style="padding:24px;border-radius:var(--radius-xl);gap:14px;">
      <span class="overline overline--lime">SIMULASI HITUNG TARIF</span>
      <h2 class="h2">Preview Ongkir Pembeli</h2>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label class="form-label" for="sim-km" style="color:var(--color-text-muted);">Jarak Simulasi (km)</label>
          <input class="form-input" id="sim-km" type="number" step="0.1" min="0.5" value="4.2" style="background:var(--color-bg-dark-elevated);border-color:var(--color-border-dark);color:#FFFFFF;">
        </div>
        <div class="form-group">
          <label class="form-label" for="sim-kg" style="color:var(--color-text-muted);">Berat Paket (kg)</label>
          <input class="form-input" id="sim-kg" type="number" step="0.1" min="0.1" value="0.8" style="background:var(--color-bg-dark-elevated);border-color:var(--color-border-dark);color:#FFFFFF;">
        </div>
      </div>

      <div class="tariff-row">
        <span style="color:var(--color-text-muted);">Tarif Dasar (0–2 km)</span>
        <strong id="sim-base-fee">Rp4.300</strong>
      </div>
      <div class="tariff-row">
        <span style="color:var(--color-text-muted);" id="sim-dist-label">Tambahan Jarak (2,2 km × Rp2.000)</span>
        <strong id="sim-dist-fee">Rp4.400</strong>
      </div>
      <div class="tariff-row">
        <span style="color:var(--color-text-muted);" id="sim-weight-label">Biaya Berat (0,8 kg × Rp1.000)</span>
        <strong id="sim-weight-fee">Rp800</strong>
      </div>

      <div class="tariff-row" style="padding-top:12px;border-top:1px solid var(--color-border-dark);">
        <strong style="font-size:14px;">Estimasi Ongkir Otomatis</strong>
        <strong id="sim-total" style="font-family:var(--font-display);font-size:28px;color:var(--color-accent-lime-bright);">Rp9.500</strong>
      </div>

      <div class="auto-assign-banner" id="sim-sla-check">✓ Sesuai target rata-rata ongkir ≤Rp10.200</div>
    </div>
  </div>
</section>

<!-- Modal Tambah / Edit Kurir -->
<dialog id="courier-modal" class="sendin-modal" aria-labelledby="courier-modal-title">
  <form id="courier-form" class="sendin-modal__inner">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h2 id="courier-modal-title" class="h3">Tambah Kurir Mitra</h2>
      <button type="button" data-close-dialog style="font-size:18px;padding:4px 8px;">✕</button>
    </div>
    <input type="hidden" id="c-id">
    <div class="form-group">
      <label class="form-label" for="c-name">Nama Kurir</label>
      <input class="form-input" id="c-name" required placeholder="Contoh: Hendra Wijaya">
    </div>
    <div class="form-group">
      <label class="form-label" for="c-vehicle">Kendaraan &amp; Plat Nomor</label>
      <input class="form-input" id="c-vehicle" required placeholder="Honda Beat • AB 1234 CD">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div class="form-group">
        <label class="form-label" for="c-capacity">Kapasitas</label>
        <input class="form-input" id="c-capacity" required value="20 kg">
      </div>
      <div class="form-group">
        <label class="form-label" for="c-area">Wilayah</label>
        <input class="form-input" id="c-area" required placeholder="Sleman Selatan">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label" for="c-status">Status Ketersediaan</label>
      <select class="form-select" id="c-status">
        <option value="Tersedia">Tersedia</option>
        <option value="Mengantar">Mengantar</option>
        <option value="Nonaktif">Nonaktif</option>
      </select>
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
      <button type="button" class="btn btn-outline btn-sm" data-close-dialog style="border-color:var(--color-border-default);">Batal</button>
      <button type="submit" class="btn btn-primary btn-sm">Simpan Kurir ✓</button>
    </div>
  </form>
</dialog>

</main>
</div>

<nav class="admin-mobile-bottomnav" aria-label="Navigasi Admin Mobile">
  <a href="/admin/index.php"><span class="admin-mobile-bottomnav__pill">📊</span><span>SLA</span></a>
  <a href="/admin/pantau.php"><span class="admin-mobile-bottomnav__pill">📍</span><span>Pantau</span></a>
  <a href="/admin/produk.php"><span class="admin-mobile-bottomnav__pill">📦</span><span>Produk</span></a>
  <a href="/admin/kurir-tarif.php" class="is-active"><span class="admin-mobile-bottomnav__pill">🛵</span><span>Kurir</span></a>
</nav>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
