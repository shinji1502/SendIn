<?php
$pageTitle = 'SendIn — Beranda & Katalog UMKM Lokal Yogyakarta';
$activeNav = 'beranda';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <?php if (!$SENDIN_DB_CONNECTED): ?>
  <div role="alert" style="background:#FEF3C7;color:#92400E;padding:10px 16px;font-size:13px;text-align:center;font-weight:600;">
    Database belum terhubung — katalog kosong. Import <code>database/sendin_web.sql</code> lalu muat ulang halaman.
  </div>
  <?php endif; ?>
  <!-- Hero Banner: Full-Bleed Jet Black & Electric Lime Editorial -->
  <section class="hero-banner">
    <div class="container">
      <div class="hero-banner__content">
        <h1 class="hero__title">
          KIRIM CEPAT<br>PRODUK UMKM
          <span>LOKAL.</span>
        </h1>

        <p class="hero__desc">
          Belanja kuliner, fashion, dan kerajinan asli UMKM Yogyakarta. Begitu Anda membeli, kurir terdekat langsung menjemput &amp; mengantar real-time.
        </p>

        <div class="hero__ctas">
          <a href="#katalog" class="btn btn-primary btn-lg">Belanja Sekarang →</a>
          <a href="/lacak.php" class="btn btn-outline-light btn-lg">Lacak Kiriman</a>
        </div>
      </div>
    </div>
  </section>

  <!-- 4-Column Icon Value Strip (2x2 Grid on Mobile) -->
  <section class="section" style="padding-bottom:16px;">
    <div class="container">
      <div class="value-strip">
        <div class="value-card">
          <span class="value-card__icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/></svg>
          </span>
          <div>
            <div class="value-card__title">Kurir Terdekat Otomatis</div>
            <div class="value-card__sub">Auto-assign kurir terdekat saat beli</div>
          </div>
        </div>

        <div class="value-card">
          <span class="value-card__icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8M8 10h2M14 10h2M8 14h2M14 14h2M8 18h8" stroke-linecap="round"/></svg>
          </span>
          <div>
            <div class="value-card__title">Tarif Hitung Otomatis</div>
            <div class="value-card__sub">Transparan sesuai jarak &amp; berat</div>
          </div>
        </div>

        <div class="value-card">
          <span class="value-card__icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2" stroke-linecap="round"/></svg>
          </span>
          <div>
            <div class="value-card__title">Lacak Real-Time</div>
            <div class="value-card__sub">Status sinkron langsung dari kurir</div>
          </div>
        </div>

        <div class="value-card">
          <span class="value-card__icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/></svg>
          </span>
          <div>
            <div class="value-card__title">Bukti Foto Serah Terima</div>
            <div class="value-card__sub">Foto paket sah di alamat penerima</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Kategori UMKM -->
  <section class="section" id="kategori" style="padding-bottom:16px;">
    <div class="container">
      <div class="section-header">
        <h2 class="h2">KATEGORI UMKM</h2>
        <button type="button" class="text-accent" style="font-weight:700;font-size:13px;" data-cat-filter="Semua">Lihat Semua →</button>
      </div>

      <div class="category-grid">
        <?php
        $cats = [
          ['Semua', 'Semua Produk', 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z'],
          ['Kuliner', '42 Produk', 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3v7'],
          ['Fashion', '38 Produk', 'M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z'],
          ['Kerajinan', '27 Produk', 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z M3 6h18 M16 10a4 4 0 0 1-8 0'],
          ['Rumah Tangga', '19 Produk', 'm3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M9 22V12h6v10'],
          ['Minuman', '24 Produk', 'M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z']
        ];
        // Jumlah produk aktif per kategori dihitung dari database; kategori tanpa produk (mis. Minuman) disembunyikan
        $catCounts = [];
        foreach ($SENDIN_MOCK_PRODUCTS as $prodItem) {
          if (!empty($prodItem['active'])) {
            $catCounts[$prodItem['category']] = ($catCounts[$prodItem['category']] ?? 0) + 1;
          }
        }
        $iconByName = [];
        foreach ($cats as [$iconName, , $iconPath]) {
          $iconByName[$iconName] = $iconPath;
        }
        $cats = [['Semua', array_sum($catCounts) . ' Produk', $iconByName['Semua']]];
        foreach ($catCounts as $catName => $catTotal) {
          $cats[] = [$catName, $catTotal . ' Produk', $iconByName[$catName] ?? $iconByName['Kerajinan']];
        }
        foreach ($cats as $idx => [$cName, $cCount, $cPath]):
        ?>
        <button type="button" class="category-card <?= $idx === 0 ? 'is-active' : '' ?>" data-cat-filter="<?= sendin_h($cName) ?>">
          <span class="category-card__icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0F1115" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $cPath ?>"/></svg>
          </span>
          <strong style="font-size:13px;"><?= sendin_h($cName) ?></strong>
          <span class="category-card__count text-secondary" style="font-size:11px;"><?= sendin_h($cCount) ?></span>
        </button>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Produk UMKM Pilihan -->
  <section class="section" id="katalog">
    <div class="container">
      <div class="section-header">
        <div>
          <h2 class="h2">PRODUK UMKM PILIHAN</h2>
          <p class="text-secondary" style="margin-top:4px;">Berat tercatat akurat untuk kalkulasi ongkir otomatis &amp; penjemputan kurir instan.</p>
        </div>
        <a href="/pesanan.php" class="text-accent" style="font-weight:700;font-size:13px;">Pesanan Saya →</a>
      </div>

      <div id="storefront-product-grid" class="product-grid" aria-live="polite"></div>
    </div>
  </section>

  <!-- Split Highlight Banners (Full-Bleed Backgrounds) -->
  <section class="section" style="padding-top:12px;">
    <div class="container">
      <div class="split-banners">
        <div class="promo-banner promo-banner--new">
          <div class="promo-banner__content">
            <span class="overline overline--lime">KURASI TERBARU JOGJA</span>
            <h3 class="h2">Produk Baru Minggu Ini</h3>
            <p class="promo-banner__desc">Kopi sangrai, batik kasual, hingga tas rajut handmade langsung dari gerai UMKM.</p>
            <a href="#katalog" class="btn btn-white btn-sm" style="margin-top:8px;">Jelajahi Katalog →</a>
          </div>
        </div>

        <div class="promo-banner promo-banner--kurir">
          <div class="promo-banner__content">
            <span class="overline overline--lime">AUTO-ASSIGN KURIR TERDEKAT</span>
            <h3 class="h2">Langsung Dijemput Kurir</h3>
            <p class="promo-banner__desc">Tanpa menunggu konfirmasi manual. Lacak posisi kurir &amp; terima bukti foto paket.</p>
            <a href="/produk.php?id=2" class="btn btn-primary btn-sm" style="margin-top:8px;">Belanja Sekarang →</a>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
