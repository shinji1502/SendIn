<?php
require_once __DIR__ . '/includes/mock-data.php';
sendin_require_page_role('pembeli'); // pesanan hanya untuk pembeli yang sudah login
$pageTitle = 'Daftar Pesanan Saya — SendIn';
$activeNav = 'pesanan';
$bodyClass = 'bg-surface has-bottom-nav';
require_once __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:32px;">
  <div class="container-narrow" style="display:flex;flex-direction:column;gap:22px;">
    <div>
      <h1 class="h1">Daftar Pesanan Saya</h1>
      <p class="text-secondary" style="margin-top:4px;">Pantau status kiriman real-time, ubah alamat atau batalkan sebelum kurir menjemput, dan lihat foto bukti terima.</p>
    </div>

    <div class="filter-tabs" role="tablist" aria-label="Filter Status Pesanan">
      <button type="button" class="filter-tab is-active" data-order-tab="Semua" data-label="Semua">Semua</button>
      <button type="button" class="filter-tab" data-order-tab="Menunggu" data-label="Menunggu">Menunggu</button>
      <button type="button" class="filter-tab" data-order-tab="Dijemput" data-label="Dijemput">Dijemput</button>
      <button type="button" class="filter-tab" data-order-tab="Sedang Menuju Alamat Anda" data-label="Menuju Alamat">Menuju Alamat</button>
      <button type="button" class="filter-tab" data-order-tab="Pesanan Tiba" data-label="Selesai">Selesai</button>
      <button type="button" class="filter-tab" data-order-tab="Dibatalkan" data-label="Dibatalkan">Dibatalkan</button>
    </div>

    <div id="orders-list" style="display:flex;flex-direction:column;gap:16px;" aria-live="polite"></div>
  </div>
</main>

<!-- Native <dialog> for Ubah Alamat (Active ONLY on Menunggu status) -->
<dialog id="edit-address-dialog" class="sendin-modal" aria-labelledby="edit-addr-title">
  <form id="edit-address-form" class="sendin-modal__inner">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h2 id="edit-addr-title" class="h3">Ubah Alamat Pengantaran</h2>
      <button type="button" data-close-dialog aria-label="Tutup" style="font-size:18px;padding:4px 8px;">✕</button>
    </div>
    <p class="text-secondary" style="font-size:12px;">Perubahan alamat hanya tersedia selama pesanan masih berstatus <strong>Menunggu</strong>.</p>
    <input type="hidden" id="edit-addr-resi">
    <div class="form-group">
      <label class="form-label" for="edit-addr-input">Alamat Tujuan Baru</label>
      <textarea class="form-textarea" id="edit-addr-input" rows="2" required></textarea>
    </div>
    <div class="form-group">
      <label class="form-label" for="edit-note-input">Catatan untuk Kurir</label>
      <input class="form-input" id="edit-note-input" type="text">
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
      <button type="button" class="btn btn-outline btn-sm" data-close-dialog style="border-color:var(--color-border-default);">Batal</button>
      <button type="submit" class="btn btn-primary btn-sm">Simpan Alamat ✓</button>
    </div>
  </form>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
