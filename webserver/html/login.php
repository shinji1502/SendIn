<?php
require_once __DIR__ . '/includes/mock-data.php';

$demoAccounts = [
    'pembeli' => ['name' => 'Rina Wijaya', 'email' => 'rina.wijaya@email.com', 'role' => 'pembeli', 'redirect' => '/index.php'],
    'kurir'   => ['name' => 'Budi Santoso', 'email' => 'budi@kurir.id', 'role' => 'kurir', 'redirect' => '/kurir/index.php'],
    'admin'   => ['name' => 'Admin SendIn', 'email' => 'admin@sendin.id', 'role' => 'admin', 'redirect' => '/admin/index.php'],
];

// Handle quick Demo Login via GET or POST
$demoRole = $_GET['demo'] ?? ($_POST['demo'] ?? null);
if ($demoRole && isset($demoAccounts[$demoRole])) {
    $_SESSION['sendin_user'] = $demoAccounts[$demoRole];
    header('Location: ' . $demoAccounts[$demoRole]['redirect']);
    exit;
}

// Handle standard Masuk / Daftar form submit (demo session)
$authMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim((string)$_POST['email']);
    $name = trim((string)($_POST['nama'] ?? '')) ?: 'Rina Wijaya';
    if (str_contains($email, 'kurir')) {
        $_SESSION['sendin_user'] = $demoAccounts['kurir'];
        header('Location: /kurir/index.php');
        exit;
    } elseif (str_contains($email, 'admin')) {
        $_SESSION['sendin_user'] = $demoAccounts['admin'];
        header('Location: /admin/index.php');
        exit;
    } else {
        $_SESSION['sendin_user'] = ['name' => $name, 'email' => $email ?: 'rina.wijaya@email.com', 'role' => 'pembeli'];
        header('Location: /index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk / Daftar — SendIn</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/tokens.css">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="auth-split">
  <!-- Left Jet Black Branding Panel -->
  <section class="auth-brand">
    <img src="/assets/images/bg-login.jpg" alt="" class="auth-brand__bg" onerror="this.style.display='none';">
    <a href="/index.php" aria-label="Beranda SendIn">
      <?= sendin_render_logo('dark', '38px') ?>
    </a>

    <div>
      <div class="hero__pill" style="margin-bottom:18px;">
        <span class="overline overline--lime">UMKM STOREFRONT &amp; FLEET MANAGEMENT</span>
      </div>
      <h1 class="hero__title" style="margin-bottom:14px;">
        BELANJA UMKM,
        <span>ANTAR INSTAN.</span>
      </h1>
      <p style="color:var(--color-text-muted);font-size:15px;max-width:460px;">
        Satu akun terintegrasi untuk Pembeli, Kurir Mitra, dan Admin UMKM Yogyakarta. Tanpa biaya tersembunyi, kurir langsung ditugaskan otomatis.
      </p>

      <ul class="auth-points">
        <li><span class="auth-points__check">✓</span> Kurir terdekat langsung ditugaskan saat checkout</li>
        <li><span class="auth-points__check">✓</span> Tarif otomatis berdasarkan jarak (km) &amp; berat (kg)</li>
        <li><span class="auth-points__check">✓</span> Lacak real-time lengkap dengan foto bukti terima</li>
      </ul>
    </div>

    <div class="auth-sla-box">
      <div>
        <div style="color:var(--color-accent-lime-bright);font-weight:700;font-size:14px;">96,4% Ketepatan Waktu SLA</div>
        <div style="color:var(--color-text-muted);font-size:12px;">Rata-rata ongkir Rp9.850 area DIY</div>
      </div>
      <span style="font-size:12px;font-weight:700;">6 Kurir Online</span>
    </div>
  </section>

  <!-- Right Clean White Auth Form -->
  <section class="auth-form-area">
    <div class="auth-card">
      <div>
        <h2 class="h2">Selamat Datang di SendIn</h2>
        <p class="text-secondary" style="margin-top:4px;">Masuk ke akun Anda untuk berbelanja atau memantau kiriman.</p>
      </div>

      <div class="segmented-tabs" role="tablist">
        <button type="button" class="segmented-tabs__btn is-active" id="tab-masuk" role="tab" aria-selected="true">Masuk</button>
        <button type="button" class="segmented-tabs__btn" id="tab-daftar" role="tab" aria-selected="false">Daftar</button>
      </div>

      <form method="post" action="/login.php" style="display:flex;flex-direction:column;gap:16px;">
        <div class="form-group" id="register-name-group" style="display:none;">
          <label class="form-label" for="auth-nama">Nama Lengkap</label>
          <input class="form-input" id="auth-nama" name="nama" type="text" placeholder="Rina Wijaya">
        </div>

        <div class="form-group">
          <label class="form-label" for="auth-email">Email</label>
          <input class="form-input" id="auth-email" name="email" type="email" value="rina.wijaya@email.com" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="auth-pass">Kata Sandi</label>
          <input class="form-input" id="auth-pass" name="password" type="password" value="••••••••••••" required>
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg" id="auth-submit-btn">Masuk →</button>
      </form>

      <div class="demo-box">
        <div>
          <strong style="font-size:13px;">Masuk Cepat dengan Akun Demo</strong>
          <p class="text-secondary" style="font-size:12px;margin-top:2px;">Pilih peran untuk langsung mencoba alur SendIn tanpa registrasi.</p>
        </div>
        <div class="demo-pills">
          <a href="/login.php?demo=pembeli" class="demo-pill">👤 Demo Pembeli</a>
          <a href="/login.php?demo=kurir" class="demo-pill">🛵 Demo Kurir</a>
          <a href="/login.php?demo=admin" class="demo-pill">🛡️ Demo Admin UMKM</a>
        </div>
      </div>

      <div style="text-align:center;">
        <a href="/index.php" class="text-secondary" style="font-size:12px;">← Kembali ke Beranda Storefront</a>
      </div>
    </div>
  </section>
</div>

<script>
  const tabMasuk = document.getElementById('tab-masuk');
  const tabDaftar = document.getElementById('tab-daftar');
  const nameGroup = document.getElementById('register-name-group');
  const submitBtn = document.getElementById('auth-submit-btn');

  tabMasuk.addEventListener('click', () => {
    tabMasuk.classList.add('is-active');
    tabDaftar.classList.remove('is-active');
    nameGroup.style.display = 'none';
    submitBtn.textContent = 'Masuk →';
  });

  tabDaftar.addEventListener('click', () => {
    tabDaftar.classList.add('is-active');
    tabMasuk.classList.remove('is-active');
    nameGroup.style.display = 'flex';
    submitBtn.textContent = 'Daftar & Mulai Belanja →';
  });
</script>
</body>
</html>
