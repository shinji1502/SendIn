<?php
require_once __DIR__ . '/includes/mock-data.php';

function sendin_role_redirect(string $role): string {
    return match ($role) {
        'kurir' => '/kurir/index.php',
        'admin' => '/admin/index.php',
        default => '/index.php',
    };
}

function sendin_login_user_row(PDO $pdo, array $userRow, string $next = ''): never {
    $courierId = null;
    if ($userRow['role'] === 'kurir') {
        $cStmt = $pdo->prepare('SELECT id FROM couriers WHERE user_id = ? LIMIT 1');
        $cStmt->execute([(int)$userRow['id']]);
        $cRow = $cStmt->fetch();
        $courierId = $cRow ? (int)$cRow['id'] : 1;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['sendin_user'] = [
        'id'         => (int)$userRow['id'],
        'name'       => $userRow['name'],
        'email'      => $userRow['email'],
        'phone'      => $userRow['phone'] ?? '',
        'role'       => $userRow['role'],
        'courier_id' => $courierId,
    ];

    header('Location: ' . (sendin_safe_next($next, $userRow['role']) ?: sendin_role_redirect($userRow['role'])));
    exit;
}

$authError = '';
$activeTab = 'masuk';
// Halaman tujuan setelah login (mis. dari halaman yang butuh login); divalidasi di sendin_safe_next()
$loginNext = (string)($_GET['next'] ?? $_POST['next'] ?? '');
$nextQuery = $loginNext !== '' ? '&next=' . rawurlencode($loginNext) : '';

// 1. Handle Demo Quick-Login via MariaDB seeded demo users
$demoRole = $_GET['demo'] ?? null;
$demoEmailMap = [
    'pembeli' => 'rina.wijaya@email.com',
    'kurir'   => 'budi.kurir@sendin.id',
    'admin'   => 'admin@sendin.id',
];

if ($demoRole && isset($demoEmailMap[$demoRole])) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, name, email, phone, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$demoEmailMap[$demoRole]]);
        $demoUser = $stmt->fetch();
        if ($demoUser) {
            sendin_login_user_row($pdo, $demoUser, $loginNext);
        }
        $authError = 'Akun demo belum tersedia di database. Pastikan sendin_web.sql sudah di-import.';
    } catch (Throwable $e) {
        $authError = 'Gagal terhubung ke MariaDB: ' . $e->getMessage();
    }
}

// 2. Handle standard Masuk / Daftar form submit against MariaDB
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = (string)($_POST['auth_mode'] ?? 'masuk');
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $nama = trim((string)($_POST['nama'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? '0812-0000-0000'));

    if ($mode === 'daftar') {
        $activeTab = 'daftar';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $authError = 'Format alamat email tidak valid.';
    } elseif (strlen($password) < 4) {
        $authError = 'Kata sandi minimal 4 karakter.';
    } else {
        try {
            $pdo = getDB();
            if ($mode === 'daftar') {
                if ($nama === '') {
                    $authError = 'Nama lengkap wajib diisi untuk mendaftar.';
                } else {
                    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                    $chk->execute([$email]);
                    if ($chk->fetch()) {
                        $authError = 'Email sudah terdaftar. Silakan masuk menggunakan akun Anda.';
                    } else {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'pembeli')");
                        $ins->execute([$nama, $email, $hash, $phone ?: '0812-0000-0000']);
                        $newId = (int)$pdo->lastInsertId();
                        sendin_login_user_row($pdo, [
                            'id'    => $newId,
                            'name'  => $nama,
                            'email' => $email,
                            'phone' => $phone,
                            'role'  => 'pembeli',
                        ], $loginNext);
                    }
                }
            } else {
                $stmt = $pdo->prepare('SELECT id, name, email, phone, role, password_hash FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $userRow = $stmt->fetch();
                if ($userRow && password_verify($password, (string)$userRow['password_hash'])) {
                    sendin_login_user_row($pdo, $userRow, $loginNext);
                } else {
                    $authError = 'Email atau kata sandi tidak cocok. Untuk akun demo, gunakan kata sandi: demo123';
                }
            }
        } catch (Throwable $e) {
            $authError = 'Koneksi database bermasalah: ' . $e->getMessage();
        }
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
  <!-- Left Jet Black Full-Bleed Branding Panel -->
  <section class="auth-brand">
    <a href="/index.php" aria-label="Beranda SendIn" class="auth-brand__logo">
      <?= sendin_render_logo('dark', '44px') ?>
    </a>

    <div class="auth-brand__body">
      <h1 class="hero__title" style="margin-bottom:16px;">
        BELANJA UMKM,
        <span>ANTAR INSTAN.</span>
      </h1>
      <p class="auth-brand__desc">
        Satu akun terintegrasi untuk Pembeli, Kurir Mitra, dan Admin UMKM Yogyakarta. Tanpa biaya tersembunyi, kurir langsung ditugaskan otomatis.
      </p>

      <ul class="auth-points">
        <li><span class="auth-points__check">✓</span> Kurir terdekat langsung ditugaskan saat checkout</li>
        <li><span class="auth-points__check">✓</span> Tarif otomatis berdasarkan jarak (km) &amp; berat (kg)</li>
        <li><span class="auth-points__check">✓</span> Lacak real-time lengkap dengan foto bukti terima</li>
      </ul>
    </div>
  </section>

  <!-- Right Clean White Auth Form -->
  <section class="auth-form-area">
    <div class="auth-card">
      <div>
        <h2 class="h2">Selamat Datang di SendIn</h2>
        <p class="text-secondary" style="margin-top:4px;">Masuk ke akun Anda untuk berbelanja atau memantau kiriman.</p>
      </div>

      <?php if ($authError !== ''): ?>
      <div role="alert" style="padding:12px 14px;border-radius:12px;background:#FEE2E2;color:#991B1B;font-size:13px;font-weight:500;">
        <?= sendin_h($authError) ?>
      </div>
      <?php endif; ?>

      <div class="segmented-tabs" role="tablist">
        <button type="button" class="segmented-tabs__btn <?= $activeTab === 'masuk' ? 'is-active' : '' ?>" id="tab-masuk" role="tab" aria-selected="<?= $activeTab === 'masuk' ? 'true' : 'false' ?>">Masuk</button>
        <button type="button" class="segmented-tabs__btn <?= $activeTab === 'daftar' ? 'is-active' : '' ?>" id="tab-daftar" role="tab" aria-selected="<?= $activeTab === 'daftar' ? 'true' : 'false' ?>">Daftar</button>
      </div>

      <form method="post" action="/login.php" style="display:flex;flex-direction:column;gap:16px;">
        <input type="hidden" name="auth_mode" id="auth-mode" value="<?= sendin_h($activeTab) ?>">
        <input type="hidden" name="next" value="<?= sendin_h($loginNext) ?>">

        <div class="form-group" id="register-name-group" style="display:<?= $activeTab === 'daftar' ? 'flex' : 'none' ?>;">
          <label class="form-label" for="auth-nama">Nama Lengkap</label>
          <input class="form-input" id="auth-nama" name="nama" type="text" placeholder="Rina Wijaya" value="<?= sendin_h((string)($_POST['nama'] ?? '')) ?>">
        </div>

        <div class="form-group" id="register-phone-group" style="display:<?= $activeTab === 'daftar' ? 'flex' : 'none' ?>;">
          <label class="form-label" for="auth-phone">No. Telepon</label>
          <input class="form-input" id="auth-phone" name="phone" type="tel" placeholder="0812-3456-7890" value="<?= sendin_h((string)($_POST['phone'] ?? '')) ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="auth-email">Email</label>
          <input class="form-input" id="auth-email" name="email" type="email" value="<?= sendin_h((string)($_POST['email'] ?? 'rina.wijaya@email.com')) ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="auth-pass">Kata Sandi</label>
          <input class="form-input" id="auth-pass" name="password" type="password" value="demo123" required>
        </div>

        <button type="submit" class="btn btn-primary btn-full btn-lg" id="auth-submit-btn">
          <?= $activeTab === 'daftar' ? 'Daftar & Mulai Belanja →' : 'Masuk →' ?>
        </button>
      </form>

      <div class="demo-box">
        <div>
          <strong style="font-size:13px;">Masuk Cepat dengan Akun Demo</strong>
          <p class="text-secondary" style="font-size:12px;margin-top:2px;">Terhubung langsung ke tabel <code>users</code> MariaDB (sandi demo: <code>demo123</code>).</p>
        </div>
        <div class="demo-pills">
          <a href="/login.php?demo=pembeli<?= sendin_h($nextQuery) ?>" class="demo-pill">👤 Demo Pembeli</a>
          <a href="/login.php?demo=kurir<?= sendin_h($nextQuery) ?>" class="demo-pill">🛵 Demo Kurir</a>
          <a href="/login.php?demo=admin<?= sendin_h($nextQuery) ?>" class="demo-pill">🛡️ Demo Admin UMKM</a>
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
  const modeInput = document.getElementById('auth-mode');
  const nameGroup = document.getElementById('register-name-group');
  const phoneGroup = document.getElementById('register-phone-group');
  const submitBtn = document.getElementById('auth-submit-btn');

  tabMasuk.addEventListener('click', () => {
    tabMasuk.classList.add('is-active');
    tabDaftar.classList.remove('is-active');
    modeInput.value = 'masuk';
    nameGroup.style.display = 'none';
    phoneGroup.style.display = 'none';
    submitBtn.textContent = 'Masuk →';
  });

  tabDaftar.addEventListener('click', () => {
    tabDaftar.classList.add('is-active');
    tabMasuk.classList.remove('is-active');
    modeInput.value = 'daftar';
    nameGroup.style.display = 'flex';
    phoneGroup.style.display = 'flex';
    submitBtn.textContent = 'Daftar & Mulai Belanja →';
  });
</script>
</body>
</html>
