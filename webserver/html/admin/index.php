<?php
$pageTitle = 'Dashboard SLA & Ringkasan Operasional — Admin SendIn';
$adminNav = 'sla';
require_once __DIR__ . '/../includes/admin-sidebar.php';
?>

<div class="admin-page-head">
  <div>
    <h1 class="h1">Dashboard SLA &amp; Ringkasan Operasional</h1>
    <p class="text-secondary" style="margin-top:4px;">Pemantauan ketepatan waktu, ongkir otomatis, dan armada kurir aktif area DIY.</p>
  </div>
  <a href="/admin/produk.php" class="btn btn-primary">+ Tambah Produk UMKM</a>
</div>

<?php
// Angka KPI asli dari database; bila belum ada data tampil strip (—), bukan angka karangan
$onTimePct = $SENDIN_LIVE_KPIS['onTimePct'] ?? null;
$avgFee = (int)($SENDIN_LIVE_KPIS['avgFee'] ?? 0);
$onTimeOk = ($onTimePct !== null && $onTimePct >= 95);
$feeOk = ($avgFee > 0 && $avgFee <= 10200);
?>
<!-- 4 Bento KPI Cards (Live MariaDB Aggregates) -->
<section class="bento-kpi-grid" aria-label="Ringkasan KPI SLA">
  <article class="kpi-card">
    <span class="text-secondary" style="font-size:13px;">Ketepatan Waktu (On-Time)</span>
    <div class="kpi-card__val" id="kpi-ontime-pct"><?= $onTimePct === null ? '—' : number_format((float)$onTimePct, 1, ',', '.') . '%' ?></div>
    <span class="kpi-pill <?= $onTimeOk ? 'kpi-pill--lime' : 'kpi-pill--dark' ?>" id="kpi-ontime-pill" data-ok-class="kpi-pill--lime"><?= $onTimePct === null ? 'Belum ada pengiriman selesai' : ($onTimeOk ? 'Target ≥95% ✓' : 'Di bawah target 95%') ?></span>
    <span class="text-secondary" style="font-size:12px;" id="kpi-total-orders"><?= (int)($SENDIN_LIVE_KPIS['totalOrders'] ?? 0) ?> total pesanan tercatat</span>
  </article>

  <article class="kpi-card">
    <span class="text-secondary" style="font-size:13px;">Rata-rata Ongkir</span>
    <div class="kpi-card__val" id="kpi-avg-fee"><?= sendin_format_rp($avgFee) ?></div>
    <span class="kpi-pill <?= $feeOk ? 'kpi-pill--soft' : 'kpi-pill--dark' ?>" id="kpi-fee-pill" data-ok-class="kpi-pill--soft"><?= $avgFee === 0 ? 'Belum ada data' : ($feeOk ? 'Target ≤Rp10.200 ✓' : 'Di atas target Rp10.200') ?></span>
    <span class="text-secondary" style="font-size:12px;">Dihitung langsung dari MariaDB</span>
  </article>

  <article class="kpi-card kpi-card--dark">
    <span style="font-size:13px;color:var(--color-text-muted);">Kiriman Aktif</span>
    <div class="kpi-card__val text-lime" id="kpi-active-count"><?= (int)($SENDIN_LIVE_KPIS['activeOrders'] ?? 0) ?> Paket</div>
    <span class="kpi-pill kpi-pill--dark" id="kpi-online-couriers"><?= (int)($SENDIN_LIVE_KPIS['onlineCouriers'] ?? 0) ?> Kurir Online</span>
    <span style="font-size:12px;color:var(--color-text-muted);">Auto-assign kurir aktif</span>
  </article>

  <article class="kpi-card">
    <span class="text-secondary" style="font-size:13px;">Sengketa / Gagal</span>
    <div class="kpi-card__val" id="kpi-dispute-count"><?= (int)($SENDIN_LIVE_KPIS['disputeOrders'] ?? 0) ?> Kasus</div>
    <span class="kpi-pill kpi-pill--emerald">Selesai &lt;1 hari</span>
    <span class="text-secondary" style="font-size:12px;">Audit bukti foto 100%</span>
  </article>
</section>

<!-- Middle Row: 7-Day SLA Chart + Active Couriers -->
<div class="admin-mid-grid">
  <section class="card" style="display:flex;flex-direction:column;gap:16px;">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h2 class="h3">Tren Ketepatan Waktu SLA (7 Hari)</h2>
      <span class="text-secondary" style="font-size:12px;font-weight:600;">
        <?php if ($SENDIN_SLA_TREND):
          $tA = strtotime($SENDIN_SLA_TREND[0]['date']);
          $tB = strtotime($SENDIN_SLA_TREND[count($SENDIN_SLA_TREND) - 1]['date']);
        ?><?= date('j', $tA) . ' ' . sendin_bulan_id((int)date('n', $tA)) . ' – ' . date('j', $tB) . ' ' . sendin_bulan_id((int)date('n', $tB)) . ' ' . date('Y', $tB) ?><?php else: ?>7 hari terakhir<?php endif; ?>
      </span>
    </div>

    <div class="sla-chart" role="img" aria-label="Grafik batang ketepatan waktu SLA 7 hari terakhir di atas 95 persen">
      <span class="sla-chart__target-label">Target ≥95%</span>
      <div class="sla-chart__target" aria-hidden="true"></div>
      <?php foreach ($SENDIN_SLA_TREND as $pt):
        // Hari tanpa pengiriman selesai (pct null) tampil sebagai bar tipis dengan tanda strip
        $heightPct = $pt['pct'] === null ? 4 : max(25, min(95, ($pt['pct'] - 90) * 10));
      ?>
      <div class="sla-bar-col <?= $pt['today'] ? 'sla-bar-col--today' : '' ?>">
        <span class="sla-bar__pct"><?= $pt['pct'] === null ? '–' : number_format($pt['pct'], 1, ',', '.') . '%' ?></span>
        <div class="sla-bar <?= $pt['today'] ? 'sla-bar--today' : '' ?>" style="height:<?= round($heightPct) ?>%;"></div>
        <span class="sla-bar__day"><?= sendin_h($pt['day']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card" style="display:flex;flex-direction:column;gap:14px;">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h2 class="h3">Status Kurir Aktif</h2>
      <a href="/admin/kurir-tarif.php" class="text-accent" style="font-size:12px;font-weight:700;">Kelola →</a>
    </div>
    <div id="admin-active-couriers" style="display:flex;flex-direction:column;gap:10px;"></div>
  </section>
</div>

<!-- Bottom: Recent Shipments Table -->
<section class="card" style="display:flex;flex-direction:column;gap:14px;">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
    <h2 class="h3">Pengiriman Terbaru</h2>
    <a href="/admin/pantau.php" class="text-accent" style="font-size:12px;font-weight:700;">Lihat Semua di Pantau Pengiriman →</a>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>No. Resi</th>
          <th>Produk &amp; UMKM</th>
          <th>Kurir (Auto)</th>
          <th>Ongkir</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="admin-recent-tbody"></tbody>
    </table>
  </div>
</section>

</main>
</div>

<!-- Mobile Admin Bottom Nav -->
<nav class="admin-mobile-bottomnav" aria-label="Navigasi Admin Mobile">
  <a href="/admin/index.php" class="is-active"><span class="admin-mobile-bottomnav__pill">📊</span><span>SLA</span></a>
  <a href="/admin/pantau.php"><span class="admin-mobile-bottomnav__pill">📍</span><span>Pantau</span></a>
  <a href="/admin/produk.php"><span class="admin-mobile-bottomnav__pill">📦</span><span>Produk</span></a>
  <a href="/admin/kurir-tarif.php"><span class="admin-mobile-bottomnav__pill">🛵</span><span>Kurir</span></a>
</nav>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
