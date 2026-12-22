<?php
require_once __DIR__ . '/mock-data.php';
sendin_require_page_role('kurir'); // hanya akun kurir yang boleh membuka portal ini

$pageTitle = $pageTitle ?? 'Portal Kurir Mitra — SendIn';
$kurirNav = $kurirNav ?? 'tugas';
$includeLeaflet = $includeLeaflet ?? false;
$compactHeader = $compactHeader ?? false;

$loggedUser = sendin_current_user();
$activeCourierId = (int)($loggedUser['courier_id'] ?? 1);
$activeCourier = $SENDIN_MOCK_COURIERS[0] ?? [
    'id' => 1, 'name' => 'Budi Santoso', 'vehicle' => 'Honda Vario • AB 4123 XY', 'area' => 'Sleman Selatan'
];
foreach ($SENDIN_MOCK_COURIERS as $cItem) {
    if ((int)$cItem['id'] === $activeCourierId) {
        $activeCourier = $cItem;
        break;
    }
}
$initials = '';
foreach (preg_split('/\s+/', trim($activeCourier['name'])) as $w) {
    if ($w !== '') $initials .= strtoupper(substr($w, 0, 1));
    if (strlen($initials) >= 2) break;
}
$initials = $initials ?: 'BS';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sendin_h($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <?php if ($includeLeaflet): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <?php endif; ?>
  <link rel="stylesheet" href="/assets/css/tokens.css">
  <link rel="stylesheet" href="/assets/css/style.css">
  <link rel="stylesheet" href="/assets/css/kurir.css">
</head>
<body class="bg-surface <?= $compactHeader ? '' : 'has-bottom-nav' ?>">

<?php if (!$compactHeader): ?>
<header class="kurir-header">
  <div class="container">
    <div class="kurir-nav">
      <div class="kurir-nav__left" style="justify-content:space-between;width:auto;">
        <div style="display:flex;align-items:center;gap:12px;">
          <a href="/kurir/index.php" aria-label="Beranda Kurir">
            <?= sendin_render_logo('dark', '34px') ?>
          </a>
          <span class="kurir-badge">KURIR MITRA</span>
        </div>

        <nav class="kurir-nav__links" aria-label="Menu Kurir">
          <a href="/kurir/index.php" class="kurir-nav__link <?= $kurirNav === 'tugas' ? 'is-active' : '' ?>">Tugas Aktif</a>
          <a href="/kurir/rute.php" class="kurir-nav__link <?= $kurirNav === 'rute' ? 'is-active' : '' ?>">Peta Rute</a>
          <a href="/kurir/bukti.php" class="kurir-nav__link <?= $kurirNav === 'bukti' ? 'is-active' : '' ?>">Foto Bukti</a>
          <a href="/index.php" class="kurir-nav__link">Storefront</a>
        </nav>
      </div>

      <div class="kurir-nav__right">
        <button type="button" class="online-toggle" data-online-toggle>
          <span style="display:inline-flex;align-items:center;gap:8px;">
            <span style="width:9px;height:9px;border-radius:50%;background:currentColor;"></span>
            <span data-online-label>Siap Terima Tugas (Online)</span>
          </span>
          <span class="online-toggle__switch"><span class="online-toggle__knob"></span></span>
        </button>

        <a href="/logout.php" class="kurir-profile-pill" title="Keluar sesi Kurir">
          <span class="kurir-avatar"><?= sendin_h($initials) ?></span>
          <div style="line-height:1.25;">
            <div style="font-size:12px;font-weight:700;"><?= sendin_h($activeCourier['name']) ?></div>
            <div style="font-size:11px;color:var(--color-text-muted);"><?= sendin_h($activeCourier['vehicle']) ?></div>
          </div>
        </a>
      </div>
    </div>
  </div>
</header>
<?php endif; ?>
