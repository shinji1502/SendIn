<?php
$activeNav = $activeNav ?? 'beranda';
$hideBottomNav = $hideBottomNav ?? false;
$includeLeaflet = $includeLeaflet ?? false;
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div style="display:flex;flex-direction:column;gap:12px;">
        <a href="/index.php" aria-label="SendIn">
          <?= sendin_render_logo('dark', '38px') ?>
        </a>
        <p style="font-size:13px;color:var(--color-text-muted);max-width:260px;">
          Platform Storefront UMKM &amp; Last-Mile Delivery real-time untuk wilayah Yogyakarta &amp; sekitarnya.
        </p>
      </div>

      <div>
        <div class="footer-col__title">BELANJA</div>
        <div class="footer-col__links">
          <a href="/index.php#katalog">Kuliner Lokal</a>
          <a href="/index.php#katalog">Fashion &amp; Batik</a>
          <a href="/index.php#katalog">Kerajinan Jogja</a>
          <a href="/index.php#katalog">Kebutuhan Rumah</a>
        </div>
      </div>

      <div>
        <div class="footer-col__title">LAYANAN</div>
        <div class="footer-col__links">
          <a href="/lacak.php">Lacak Kiriman</a>
          <a href="/produk.php?id=2">Cek Tarif Otomatis</a>
          <a href="/kurir/index.php">Portal Kurir Mitra</a>
          <a href="/admin/index.php">Portal Admin UMKM</a>
        </div>
      </div>

      <div>
        <div class="footer-col__title">BANTUAN</div>
        <div class="footer-col__links">
          <a href="/admin/index.php">Jaminan SLA ≥95%</a>
          <a href="/lacak.php#bukti-foto">Bukti Foto Terima</a>
          <a href="/login.php">Akun Demo</a>
        </div>
      </div>

      <div>
        <div class="footer-col__title">LACAK RESI CEPAT</div>
        <p style="font-size:12px;color:var(--color-text-muted);">Pantau status kiriman SendIn secara real-time.</p>
        <form class="footer-track-form" action="/lacak.php" method="get">
          <input type="text" name="resi" placeholder="SND-20261211-0042" value="SND-20261211-0042" aria-label="Nomor Resi">
          <button type="submit" class="btn btn-primary btn-sm" style="padding-inline:14px;">→</button>
        </form>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© 2026 SendIn — UMKM Storefront &amp; Last-Mile Delivery Fleet Management (DIY Yogyakarta)</span>
      <span>Tanpa Payment Gateway/COD • Khusus Foto Bukti Terima</span>
    </div>
  </div>
</footer>

<?php if (!$hideBottomNav): ?>
<nav class="mobile-bottom-nav" aria-label="Navigasi Mobile">
  <a href="/index.php" class="mobile-bottom-nav__item <?= $activeNav === 'beranda' ? 'is-active' : '' ?>">
    <span class="mobile-bottom-nav__pill">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
    </span>
    <span>Beranda</span>
  </a>
  <a href="/index.php#katalog" class="mobile-bottom-nav__item <?= $activeNav === 'kategori' ? 'is-active' : '' ?>">
    <span class="mobile-bottom-nav__pill">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
    </span>
    <span>Katalog</span>
  </a>
  <a href="/pesanan.php" class="mobile-bottom-nav__item <?= ($activeNav === 'pesanan' || $activeNav === 'lacak') ? 'is-active' : '' ?>">
    <span class="mobile-bottom-nav__pill">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
    </span>
    <span>Pesanan</span>
  </a>
  <a href="/login.php" class="mobile-bottom-nav__item <?= $activeNav === 'akun' ? 'is-active' : '' ?>">
    <span class="mobile-bottom-nav__pill">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    </span>
    <span>Akun</span>
  </a>
</nav>
<?php endif; ?>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<?php if ($includeLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<?php endif; ?>
<script src="/assets/js/store.js"></script>
<?php if ($includeLeaflet): ?>
<script src="/assets/js/map.js"></script>
<?php endif; ?>
<script src="/assets/js/app.js"></script>
</body>
</html>
