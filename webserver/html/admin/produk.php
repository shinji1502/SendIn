<?php
$pageTitle = 'Kelola Produk Katalog UMKM — Admin SendIn';
$adminNav = 'produk';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div class="admin-page-head">
  <div>
    <h1 class="h1">Kelola Produk Katalog UMKM</h1>
    <p class="text-secondary" style="margin-top:4px;">Atur harga, stok, dan berat produk (gram) sebagai dasar kalkulasi ongkir otomatis.</p>
  </div>
  <button type="button" id="add-product-btn" class="btn btn-primary">+ Tambah Produk</button>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
  <input class="form-input" id="admin-prod-search" type="search" placeholder="Cari nama produk atau gerai UMKM..." style="max-width:360px;background:var(--color-bg-canvas);">
  <div class="filter-tabs">
    <button type="button" class="filter-tab is-active" data-prod-cat="Semua">Semua</button>
    <button type="button" class="filter-tab" data-prod-cat="Kuliner">Kuliner</button>
    <button type="button" class="filter-tab" data-prod-cat="Fashion">Fashion</button>
    <button type="button" class="filter-tab" data-prod-cat="Kerajinan">Kerajinan</button>
    <button type="button" class="filter-tab" data-prod-cat="Rumah Tangga">Rumah Tangga</button>
  </div>
</div>

<section class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Produk UMKM</th>
          <th>Kategori</th>
          <th>Harga</th>
          <th>Berat (gram)</th>
          <th>Stok</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="admin-products-tbody"></tbody>
    </table>
  </div>
</section>

<!-- Side Drawer / Modal Tambah / Edit Produk -->
<dialog id="product-drawer-modal" class="sendin-modal" aria-labelledby="prod-modal-title">
  <form id="product-form" class="sendin-modal__inner">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h2 id="prod-modal-title" class="h3">Tambah / Edit Produk UMKM</h2>
      <button type="button" data-close-dialog style="font-size:18px;padding:4px 8px;">✕</button>
    </div>

    <input type="hidden" id="p-id">

    <div class="form-group">
      <label class="form-label" for="p-image">File Foto Produk (di assets/images/)</label>
      <input class="form-input" id="p-image" type="text" value="kopi-robusta.jpeg" placeholder="kopi-robusta.jpeg">
    </div>

    <div class="form-group">
      <label class="form-label" for="p-name">Nama Produk</label>
      <input class="form-input" id="p-name" type="text" required placeholder="Kopi Robusta Nusantara 250g">
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div class="form-group">
        <label class="form-label" for="p-cat">Kategori UMKM</label>
        <select class="form-select" id="p-cat">
          <option value="Kuliner">Kuliner</option>
          <option value="Fashion">Fashion</option>
          <option value="Kerajinan">Kerajinan</option>
          <option value="Rumah Tangga">Rumah Tangga</option>
          <option value="Minuman">Minuman</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="p-stock">Stok</label>
        <input class="form-input" id="p-stock" type="number" min="0" value="20" required>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div class="form-group">
        <label class="form-label" for="p-price">Harga (Rp)</label>
        <input class="form-input" id="p-price" type="number" min="1000" step="500" required placeholder="45000">
      </div>
      <div class="form-group">
        <label class="form-label" for="p-weight">Berat (gram)</label>
        <input class="form-input" id="p-weight" type="number" min="50" step="50" required placeholder="300">
      </div>
    </div>
    <p class="text-accent" style="font-size:11px;font-weight:600;margin-top:-8px;">⚡ Berat (gram) dipakai otomatis untuk menghitung ongkir SendIn saat checkout.</p>

    <div class="form-group">
      <label class="form-label" for="p-desc">Deskripsi Produk</label>
      <textarea class="form-textarea" id="p-desc" rows="2" placeholder="Deskripsi singkat produk UMKM lokal..."></textarea>
    </div>

    <div style="display:flex;gap:10px;justify-content:flex-end;">
      <button type="button" class="btn btn-outline btn-sm" data-close-dialog style="border-color:var(--color-border-default);">Batal</button>
      <button type="submit" class="btn btn-primary btn-sm">Simpan Produk ✓</button>
    </div>
  </form>
</dialog>

</main>
</div>

<nav class="admin-mobile-bottomnav" aria-label="Navigasi Admin Mobile">
  <a href="/admin/index.php"><span class="admin-mobile-bottomnav__pill">📊</span><span>SLA</span></a>
  <a href="/admin/pantau.php"><span class="admin-mobile-bottomnav__pill">📍</span><span>Pantau</span></a>
  <a href="/admin/produk.php" class="is-active"><span class="admin-mobile-bottomnav__pill">📦</span><span>Produk</span></a>
  <a href="/admin/kurir-tarif.php"><span class="admin-mobile-bottomnav__pill">🛵</span><span>Kurir</span></a>
</nav>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
