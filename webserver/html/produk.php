<?php
require_once __DIR__ . '/includes/mock-data.php';

$reqId = isset($_GET['id']) ? (int)$_GET['id'] : 2;
$product = null;
if ($SENDIN_DB_CONNECTED) {
    try {
        $product = sendin_repo_get_product(getDB(), $reqId);
    } catch (Throwable $e) {
        $product = null;
    }
}
if (!$product) {
    foreach ($SENDIN_MOCK_PRODUCTS as $p) {
        if ((int)$p['id'] === $reqId) {
            $product = $p;
            break;
        }
    }
}
if (!$product) {
    $product = $SENDIN_MOCK_PRODUCTS[0] ?? [
        'id' => 2, 'name' => 'Sepatu Batik Lokal', 'category' => 'Fashion',
        'store' => 'Andi Footwear', 'store_address' => 'Jl. Malioboro 40, Yogyakarta',
        'coords' => [-7.7926, 110.3658], 'price' => 249000, 'weight_gram' => 800,
        'stock' => 12, 'rating' => 4.8, 'sold' => 94, 'active' => true,
        'image' => 'sepatu-batik.jpeg', 'description' => 'Sepatu kanvas motif batik buatan pengrajin lokal Yogyakarta.'
    ];
}
$loggedUser = sendin_current_user();
$defaultBuyerName = $loggedUser['name'] ?? 'Rina Wijaya';
$defaultBuyerPhone = ($loggedUser['phone'] ?? '') !== '' ? $loggedUser['phone'] : '0812-3456-7890';

$pageTitle = $product['name'] . ' — Checkout Otomatis SendIn';
$activeNav = 'beranda';
$bodyClass = 'has-sticky-cta';
$includeLeaflet = true;
$hideBottomNav = true;
require_once __DIR__ . '/includes/header.php';
?>

<main class="section" style="padding-top:28px;">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="/index.php">Beranda</a> / <a href="/index.php#katalog"><?= sendin_h($product['category']) ?> UMKM</a> / <strong><?= sendin_h($product['name']) ?></strong>
    </nav>

    <div class="checkout-grid">
      <!-- Left: Product Gallery & Store Info -->
      <div>
        <div class="product-gallery">
          <?php if (sendin_image_exists($product['image'])): ?>
          <img src="/assets/images/<?= sendin_h($product['image']) ?>" alt="<?= sendin_h($product['name']) ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
          <div class="img-fallback" style="display:none;">
            <strong style="font-size:14px;color:var(--color-text-primary);"><?= sendin_h($product['name']) ?></strong>
            <span><?= sendin_h($product['store']) ?> • <?= sendin_h($product['category']) ?></span>
          </div>
          <?php else: ?>
          <div class="img-fallback" style="background:linear-gradient(145deg,#F5F6F8 0%,#E8ECEF 100%);">
            <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#0F1115" stroke-width="1.6" aria-hidden="true">
              <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" fill="#B8E62E"/>
              <path d="m3.3 7 8.7 5 8.7-5M12 22V12" stroke="#4D7C0F"/>
            </svg>
            <strong style="font-size:15px;color:var(--color-text-primary);margin-top:4px;"><?= sendin_h($product['name']) ?></strong>
            <span style="font-size:12px;color:var(--color-text-secondary);"><?= sendin_h($product['store']) ?> • <?= sendin_h($product['category']) ?></span>
          </div>
          <?php endif; ?>
          <div style="position:absolute;top:16px;left:16px;z-index:2;">
            <span class="pill-weight" style="padding:6px 12px;font-size:12px;">Berat Paket: <?= (int)$product['weight_gram'] ?>g (<?= number_format($product['weight_gram'] / 1000, 1, ',', '.') ?> kg)</span>
          </div>
        </div>

        <div class="card-surface" style="display:flex;flex-direction:column;gap:14px;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
            <span class="text-accent" style="font-weight:700;font-size:13px;">🏪 <?= sendin_h($product['store']) ?> • <?= sendin_h($product['store_address']) ?></span>
            <span style="font-weight:600;font-size:13px;"><span style="color:#F59E0B;">★</span> <?= sendin_h((string)$product['rating']) ?> (<?= (int)$product['sold'] ?> terjual)</span>
          </div>

          <h1 class="h1"><?= sendin_h($product['name']) ?></h1>
          <p class="text-secondary"><?= sendin_h($product['description']) ?></p>

          <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;padding-top:8px;">
            <div>
              <div class="text-secondary" style="font-size:12px;">Harga Satuan • Stok <?= (int)$product['stock'] ?></div>
              <div style="font-family:var(--font-display);font-size:30px;font-weight:800;"><?= sendin_format_rp($product['price']) ?></div>
            </div>

            <div class="qty-stepper" aria-label="Jumlah beli">
              <button type="button" id="qty-minus" aria-label="Kurangi jumlah">−</button>
              <strong id="qty-value" style="font-size:16px;min-width:20px;text-align:center;">1</strong>
              <button type="button" id="qty-plus" aria-label="Tambah jumlah">+</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Delivery Form, Leaflet Map Pin & Auto Tariff Card (NO Payment Gateway / COD) -->
      <form id="checkout-form" class="card" data-product-id="<?= (int)$product['id'] ?>" data-product="<?= sendin_h((string)json_encode($product, JSON_UNESCAPED_UNICODE)) ?>" style="display:flex;flex-direction:column;gap:16px;">
        <h2 class="h2">Checkout &amp; Pengiriman Otomatis</h2>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div class="form-group">
            <label class="form-label" for="buyer-name">Nama Penerima</label>
            <input class="form-input" id="buyer-name" type="text" value="<?= sendin_h($defaultBuyerName) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="buyer-phone">No. Telepon</label>
            <input class="form-input" id="buyer-phone" type="tel" value="<?= sendin_h($defaultBuyerPhone) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="dest-area-select">Pilih Area Tujuan Cepat (DIY)</label>
          <select class="form-select" id="dest-area-select">
            <option value="pogung" data-km="4.2" data-lat="-7.7595" data-lng="110.3765" data-address="Jl. Pogung Baru No. 10, Sinduadi, Mlati, Sleman">Pogung Baru, Sleman (4,2 km)</option>
            <option value="seturan" data-km="5.8" data-lat="-7.7685" data-lng="110.4095" data-address="Jl. Seturan No. 22, Depok, Sleman">Seturan, Sleman (5,8 km)</option>
            <option value="demangan" data-km="3.1" data-lat="-7.7812" data-lng="110.3915" data-address="Jl. Demangan Baru No. 4, Sleman">Demangan, Yogyakarta (3,1 km)</option>
            <option value="bantul" data-km="7.5" data-lat="-7.8512" data-lng="110.3540" data-address="Jl. Bantul Km 4, Sewon, Bantul">Sewon, Bantul (7,5 km)</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="dest-address">Alamat Lengkap Tujuan</label>
          <input class="form-input" id="dest-address" type="text" value="Jl. Pogung Baru No. 10, Sinduadi, Mlati, Sleman" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="dest-note">Catatan Lokasi (Opsional)</label>
          <input class="form-input" id="dest-note" type="text" value="Rumah pagar hijau sebelah warung kelontong">
        </div>

        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <span class="form-label">Pin Lokasi OpenStreetMap / Leaflet</span>
            <span class="text-secondary" style="font-size:11px;">Klik peta atau geser pin rumah untuk hitung ulang jarak</span>
          </div>
          <div id="checkout-map" class="map-box"></div>
        </div>

        <!-- Highlighted Tarif Kirim Otomatis Card -->
        <div class="tariff-card">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <span class="h3" style="font-size:16px;">Tarif Kirim Otomatis</span>
            <span style="padding:4px 10px;border-radius:99px;background:var(--color-bg-dark-elevated);color:var(--color-accent-lime-bright);font-size:11px;font-weight:700;">Jarak &amp; Berat</span>
          </div>

          <div class="tariff-row">
            <span style="color:var(--color-text-muted);">Jarak Jemput → Tujuan</span>
            <strong id="calc-distance">4,2 km</strong>
          </div>
          <div class="tariff-row">
            <span style="color:var(--color-text-muted);">Total Berat Paket</span>
            <strong id="calc-weight">0,8 kg (800g)</strong>
          </div>
          <div class="tariff-row">
            <span style="color:var(--color-text-muted);">Ongkos Kirim Otomatis</span>
            <strong id="calc-fee" style="color:var(--color-accent-lime-bright);">Rp9.500</strong>
          </div>
          <div class="tariff-row" style="padding-top:8px;border-top:1px solid var(--color-border-dark);font-size:15px;">
            <span style="color:var(--color-text-muted);">Total Pesanan (Produk + Ongkir)</span>
            <strong id="calc-grand-total" style="color:var(--color-accent-lime-bright);font-size:18px;">Rp258.500</strong>
          </div>

          <div class="auto-assign-banner">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/></svg>
            <span>Kurir terdekat otomatis ditugaskan saat membeli</span>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-full checkout-desktop-cta">
          Beli Sekarang &amp; Cari Kurir Terdekat →
        </button>
      </form>
    </div>
  </div>
</main>

<!-- Sticky Bottom Checkout Bar on Mobile -->
<div class="mobile-sticky-checkout">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
    <span class="text-secondary" style="font-size:12px;">Total + Ongkir Otomatis</span>
    <strong id="mobile-grand-total" style="font-family:var(--font-display);font-size:17px;">Rp258.500</strong>
  </div>
  <button type="button" id="mobile-checkout-btn" class="btn btn-primary btn-full">
    Beli Sekarang &amp; Cari Kurir Terdekat →
  </button>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
