<?php
// Endpoint API JSON dan upload foto SendIn (terhubung ke MariaDB lewat PDO)

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/includes/sendin-repo.php';

function sendin_json(array $payload, int $statusCode = 200): never {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Cek sesi dan role; kembalikan 401 jika belum login atau 403 jika tidak berhak
function sendin_auth(?array $user, string $role): array {
    if (!$user) {
        sendin_json(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.'], 401);
    }
    if ($role === 'login') {
        return $user;
    }
    $allowedRoles = ($role === 'kurir_atau_admin') ? ['kurir', 'admin'] : [$role];
    if (!in_array((string)($user['role'] ?? ''), $allowedRoles, true)) {
        sendin_json(['ok' => false, 'error' => 'Akun Anda tidak memiliki izin untuk aksi ini.'], 403);
    }
    return $user;
}

function sendin_role_redirect_html(string $role): string {
    return match ($role) {
        'kurir' => '/kurir/index.html',
        'admin' => '/admin/index.html',
        default => '/index.html',
    };
}

// Pastikan redirect ?next hanya menuju path lokal yang sesuai role
function sendin_safe_next_html(string $next, string $role): string {
    if ($next === '' || !preg_match('#^/[A-Za-z0-9_\-./?=&%]*$#', $next) || str_starts_with($next, '//')) {
        return '';
    }
    $isAdminPath = str_starts_with($next, '/admin/');
    $isKurirPath = str_starts_with($next, '/kurir/');
    if ($role === 'admin') return $isAdminPath ? $next : '';
    if ($role === 'kurir') return $isKurirPath ? $next : '';
    return ($isAdminPath || $isKurirPath) ? '' : $next;
}

function sendin_set_user_session(PDO $pdo, array $userRow, string $next = ''): array {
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

    $sessionData = [
        'id'         => (int)$userRow['id'],
        'name'       => $userRow['name'],
        'email'      => $userRow['email'],
        'phone'      => (string)($userRow['phone'] ?? ''),
        'role'       => $userRow['role'],
        'courier_id' => $courierId,
    ];
    $_SESSION['sendin_user'] = $sessionData;

    $redirect = sendin_safe_next_html($next, $userRow['role']) ?: sendin_role_redirect_html($userRow['role']);
    return ['user' => $sessionData, 'redirect' => $redirect];
}

// Peta aksi → role yang diizinkan ('publik' = boleh tanpa login)
const SENDIN_AKSI_ROLE = [
    'me'                    => 'publik',
    'bootstrap'             => 'publik',
    'login'                 => 'publik',
    'register'              => 'publik',
    'demo_login'            => 'publik',
    'logout'                => 'publik',
    'update_profile'        => 'login',
    'create_order'          => 'pembeli',
    'update_address'        => 'pembeli',
    'cancel_order'          => 'pembeli',
    'update_order_status'   => 'kurir',
    'mark_order_failed'     => 'kurir_atau_admin',
    'upload_pod'            => 'kurir',
    'toggle_courier_online' => 'kurir',
    'save_tariff'           => 'admin',
    'save_courier'          => 'admin',
    'cycle_courier_status'  => 'admin',
    'save_product'          => 'admin',
    'upload_product_image'  => 'admin',
    'toggle_product'        => 'admin',
    'delete_product'        => 'admin',
    'get_users'             => 'admin',
    'delete_user'           => 'admin',
];

const SENDIN_GET_ACTIONS = ['me', 'bootstrap', 'get_users'];

$action = (string)($_GET['action'] ?? $_POST['action'] ?? '');
$rawBody = file_get_contents('php://input');
$jsonBody = ($rawBody !== false && trim($rawBody) !== '') ? json_decode($rawBody, true) : null;
$data = is_array($jsonBody) ? $jsonBody : $_POST;
if ($action === '' && isset($data['action'])) {
    $action = (string)$data['action'];
}

if (!isset(SENDIN_AKSI_ROLE[$action])) {
    sendin_json(['ok' => false, 'error' => 'Aksi API tidak dikenali.'], 400);
}
if (!in_array($action, SENDIN_GET_ACTIONS, true) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    sendin_json(['ok' => false, 'error' => 'Aksi ini hanya menerima metode POST.'], 405);
}

$sessionUser = $_SESSION['sendin_user'] ?? null;

// Endpoint sesi ringan: tidak memerlukan koneksi database
if ($action === 'me') {
    sendin_json([
        'ok'            => true,
        'authenticated' => $sessionUser !== null,
        'user'          => $sessionUser,
    ]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    sendin_json(['ok' => true, 'redirect' => '/login.html']);
}

$requiredRole = SENDIN_AKSI_ROLE[$action];
$user = $requiredRole === 'publik' ? $sessionUser : sendin_auth($sessionUser, $requiredRole);

try {
    $pdo = getDB();
} catch (Throwable $e) {
    error_log('[SendIn] Koneksi database gagal: ' . $e->getMessage());
    sendin_json(['ok' => false, 'error' => 'Database belum siap. Pastikan sendin_web.sql sudah di-import.'], 503);
}

try {
    switch ($action) {
        case 'bootstrap':
            sendin_json([
                'ok'    => true,
                'user'  => $user,
                'state' => sendin_repo_bootstrap($pdo, $user),
            ]);

        case 'login':
            $email = strtolower(trim((string)($data['email'] ?? '')));
            $password = (string)($data['password'] ?? '');
            $next = (string)($data['next'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                sendin_json(['ok' => false, 'error' => 'Email dan kata sandi wajib diisi dengan benar.'], 400);
            }
            $stmt = $pdo->prepare('SELECT id, name, email, phone, role, password_hash FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $userRow = $stmt->fetch();
            if (!$userRow || !password_verify($password, (string)$userRow['password_hash'])) {
                sendin_json(['ok' => false, 'error' => 'Email atau kata sandi tidak cocok. Untuk akun demo, gunakan kata sandi: demo123'], 401);
            }
            $res = sendin_set_user_session($pdo, $userRow, $next);
            sendin_json(['ok' => true, 'user' => $res['user'], 'redirect' => $res['redirect']]);

        case 'register':
            $nama = trim((string)($data['nama'] ?? $data['name'] ?? ''));
            $phone = trim((string)($data['phone'] ?? '')) ?: '0812-0000-0000';
            $email = strtolower(trim((string)($data['email'] ?? '')));
            $password = (string)($data['password'] ?? '');
            $next = (string)($data['next'] ?? '');

            if ($nama === '') {
                sendin_json(['ok' => false, 'error' => 'Nama lengkap wajib diisi untuk mendaftar.'], 400);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                sendin_json(['ok' => false, 'error' => 'Format alamat email tidak valid.'], 400);
            }
            if (strlen($password) < 4) {
                sendin_json(['ok' => false, 'error' => 'Kata sandi minimal 4 karakter.'], 400);
            }

            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                sendin_json(['ok' => false, 'error' => 'Email sudah terdaftar. Silakan masuk menggunakan akun Anda.'], 409);
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'pembeli')");
            $ins->execute([$nama, $email, $hash, $phone]);
            $res = sendin_set_user_session($pdo, [
                'id'    => (int)$pdo->lastInsertId(),
                'name'  => $nama,
                'email' => $email,
                'phone' => $phone,
                'role'  => 'pembeli',
            ], $next);
            sendin_json(['ok' => true, 'user' => $res['user'], 'redirect' => $res['redirect']], 201);

        case 'demo_login':
            $role = strtolower(trim((string)($data['role'] ?? '')));
            $next = (string)($data['next'] ?? '');
            $demoEmailMap = [
                'pembeli' => 'rina.wijaya@email.com',
                'kurir'   => 'budi.kurir@sendin.id',
                'admin'   => 'admin@sendin.id',
            ];
            if (!isset($demoEmailMap[$role])) {
                sendin_json(['ok' => false, 'error' => 'Peran demo tidak valid.'], 400);
            }
            $stmt = $pdo->prepare('SELECT id, name, email, phone, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$demoEmailMap[$role]]);
            $demoUser = $stmt->fetch();
            if (!$demoUser) {
                sendin_json(['ok' => false, 'error' => 'Akun demo belum tersedia di database. Pastikan sendin_web.sql sudah di-import.'], 404);
            }
            $res = sendin_set_user_session($pdo, $demoUser, $next);
            sendin_json(['ok' => true, 'user' => $res['user'], 'redirect' => $res['redirect']]);

        case 'update_profile':
            $updated = sendin_repo_update_profile(
                $pdo,
                (int)$user['id'],
                (string)($data['name'] ?? ''),
                (string)($data['phone'] ?? ''),
                (string)($data['oldPassword'] ?? ''),
                (string)($data['newPassword'] ?? '')
            );
            // Sinkronkan nama & no HP terbaru ke sesi login saat ini
            $_SESSION['sendin_user']['name'] = $updated['name'];
            $_SESSION['sendin_user']['phone'] = $updated['phone'];
            $freshUser = $_SESSION['sendin_user'];
            sendin_json([
                'ok'    => true,
                'user'  => $freshUser,
                'state' => sendin_repo_bootstrap($pdo, $freshUser),
            ]);

        case 'create_order':
            $order = sendin_repo_create_order($pdo, $data, $user);
            sendin_json(['ok' => true, 'order' => $order, 'state' => sendin_repo_bootstrap($pdo, $user)], 201);

        case 'update_address':
            $ok = sendin_repo_update_address(
                $pdo,
                (string)($data['resi'] ?? ''),
                (string)($data['address'] ?? ''),
                (string)($data['note'] ?? ''),
                (int)$user['id']
            );
            if (!$ok) {
                sendin_json(['ok' => false, 'error' => 'Alamat hanya dapat diubah saat status masih Menunggu.'], 400);
            }
            sendin_json(['ok' => true, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'cancel_order':
            $ok = sendin_repo_cancel_order($pdo, (string)($data['resi'] ?? ''), (int)$user['id']);
            if (!$ok) {
                sendin_json(['ok' => false, 'error' => 'Pesanan hanya dapat dibatalkan saat status masih Menunggu.'], 400);
            }
            sendin_json(['ok' => true, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'update_order_status':
            $courierId = (int)($user['courier_id'] ?? 0);
            $resi = trim((string)($data['resi'] ?? ''));
            $next = trim((string)($data['status'] ?? ''));
            if ($courierId <= 0) {
                sendin_json(['ok' => false, 'error' => 'Akun kurir ini belum terhubung ke data armada.'], 403);
            }
            if ($resi === '' || $next === '') {
                sendin_json(['ok' => false, 'error' => 'Resi dan status baru wajib diisi.'], 400);
            }
            if (sendin_status_to_db($next) === 'selesai') {
                sendin_json(['ok' => false, 'error' => 'Gunakan unggah foto bukti terima untuk menyelesaikan pengiriman.'], 400);
            }
            $order = sendin_repo_update_order_status($pdo, $resi, $next, $courierId);
            sendin_json(['ok' => true, 'order' => $order, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'mark_order_failed':
            $resi = trim((string)($data['resi'] ?? ''));
            $alasan = trim((string)($data['alasan'] ?? ''));
            if ($resi === '') {
                sendin_json(['ok' => false, 'error' => 'Nomor resi wajib diisi.'], 400);
            }
            // Kurir hanya bisa melaporkan tugas miliknya; admin boleh menandai pesanan aktif mana pun
            $courierFilter = null;
            if ($user['role'] === 'kurir') {
                $courierFilter = (int)($user['courier_id'] ?? 0);
                if ($courierFilter <= 0) {
                    sendin_json(['ok' => false, 'error' => 'Akun kurir ini belum terhubung ke data armada.'], 403);
                }
            }
            $order = sendin_repo_mark_order_failed($pdo, $resi, $alasan, $courierFilter);
            sendin_json(['ok' => true, 'order' => $order, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'upload_pod':
            $courierId = (int)($user['courier_id'] ?? 0);
            $resi = trim((string)($_POST['resi'] ?? ''));
            $note = trim((string)($_POST['note'] ?? 'Diterima langsung oleh penerima'));
            if ($courierId <= 0) {
                sendin_json(['ok' => false, 'error' => 'Akun kurir ini belum terhubung ke data armada.'], 403);
            }
            if ($resi === '') {
                sendin_json(['ok' => false, 'error' => 'Nomor resi tidak valid.'], 400);
            }
            // Cek kepemilikan tugas dulu sebelum file apa pun disimpan ke disk
            sendin_repo_assert_courier_owns($pdo, $resi, $courierId);

            if (!isset($_FILES['pod_photo']) || !is_array($_FILES['pod_photo'])) {
                sendin_json(['ok' => false, 'error' => 'Foto bukti serah terima wajib diunggah (Photo Only).'], 400);
            }
            $file = $_FILES['pod_photo'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                sendin_json(['ok' => false, 'error' => 'Gagal menerima berkas foto (kode: ' . (int)$file['error'] . ').'], 400);
            }
            if ((int)$file['size'] <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
                sendin_json(['ok' => false, 'error' => 'Ukuran foto harus antara 1 KB hingga maksimal 5 MB.'], 400);
            }

            // Validasi MIME asli berkas, bukan ekstensi kiriman browser
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime])) {
                sendin_json(['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'], 400);
            }

            $uploadDir = __DIR__ . '/uploads/pod';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                sendin_json(['ok' => false, 'error' => 'Folder unggahan uploads/pod tidak dapat dibuat.'], 500);
            }

            $safeResi = preg_replace('/[^A-Za-z0-9_-]/', '', $resi);
            $fileName = sprintf('pod_%s_%s_%s.%s', $safeResi, date('YmdHis'), bin2hex(random_bytes(3)), $allowed[$mime]);
            $destPath = $uploadDir . '/' . $fileName;
            if (!move_uploaded_file((string)$file['tmp_name'], $destPath)) {
                sendin_json(['ok' => false, 'error' => 'Gagal menyimpan foto. Pastikan folder uploads/pod bisa ditulis.'], 500);
            }

            try {
                $order = sendin_repo_update_order_status($pdo, $resi, 'selesai', $courierId, '/uploads/pod/' . $fileName, $note);
            } catch (Throwable $e) {
                // Status gagal diubah: hapus foto agar tidak jadi file yatim
                @unlink($destPath);
                throw $e;
            }
            sendin_json([
                'ok'    => true,
                'order' => $order,
                'photo' => '/uploads/pod/' . $fileName,
                'state' => sendin_repo_bootstrap($pdo, $user),
            ]);

        case 'toggle_courier_online':
            $courierId = (int)($user['courier_id'] ?? 0);
            if ($courierId <= 0) {
                sendin_json(['ok' => false, 'error' => 'Akun kurir ini belum terhubung ke data armada.'], 403);
            }
            $isOnline = sendin_repo_toggle_courier_online($pdo, $courierId);
            sendin_json(['ok' => true, 'isOnline' => $isOnline, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'save_tariff':
            $tariff = sendin_repo_save_tariff($pdo, (int)($data['base'] ?? 4300), (int)($data['perKm'] ?? 2000), (int)($data['perKg'] ?? 1000));
            sendin_json(['ok' => true, 'tariff' => $tariff, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'save_courier':
            $couriers = sendin_repo_save_courier($pdo, $data);
            sendin_json(['ok' => true, 'couriers' => $couriers, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'cycle_courier_status':
            $updated = sendin_repo_cycle_courier_status($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'courier' => $updated, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'save_product':
            $products = sendin_repo_save_product($pdo, $data);
            sendin_json(['ok' => true, 'products' => $products, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'upload_product_image':
            if (!isset($_FILES['product_image']) || !is_array($_FILES['product_image'])) {
                sendin_json(['ok' => false, 'error' => 'Pilih file gambar produk terlebih dahulu.'], 400);
            }
            $file = $_FILES['product_image'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                sendin_json(['ok' => false, 'error' => 'Gagal menerima berkas gambar produk.'], 400);
            }
            if ((int)$file['size'] <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
                sendin_json(['ok' => false, 'error' => 'Ukuran foto produk harus 1 KB hingga maksimal 5 MB.'], 400);
            }

            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime])) {
                sendin_json(['ok' => false, 'error' => 'Format foto produk harus JPG, PNG, atau WEBP.'], 400);
            }

            $uploadDir = __DIR__ . '/uploads/produk';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                sendin_json(['ok' => false, 'error' => 'Folder unggahan uploads/produk tidak dapat dibuat.'], 500);
            }

            $fileName = sprintf('prod_%s_%s.%s', date('YmdHis'), bin2hex(random_bytes(3)), $allowed[$mime]);
            $destPath = $uploadDir . '/' . $fileName;
            if (!move_uploaded_file((string)$file['tmp_name'], $destPath)) {
                sendin_json(['ok' => false, 'error' => 'Gagal menyimpan foto produk. Pastikan folder uploads/produk bisa ditulis.'], 500);
            }
            sendin_json(['ok' => true, 'image' => '/uploads/produk/' . $fileName]);

        case 'toggle_product':
            $updated = sendin_repo_toggle_product($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'product' => $updated, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'delete_product':
            $res = sendin_repo_delete_product($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'result' => $res, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'get_users':
            $mod = sendin_repo_get_users_moderation($pdo);
            sendin_json(['ok' => true, 'summary' => $mod['summary'], 'users' => $mod['users']]);

        case 'delete_user':
            $mod = sendin_repo_delete_user($pdo, (int)($data['id'] ?? 0), (int)$user['id']);
            sendin_json(['ok' => true, 'summary' => $mod['summary'], 'users' => $mod['users']]);
    }
} catch (SendinForbiddenException $e) {
    sendin_json(['ok' => false, 'error' => $e->getMessage()], 403);
} catch (PDOException $e) {
    // PDOException ditangkap sebelum RuntimeException agar detail SQL tidak bocor ke klien
    error_log('[SendIn] Error database: ' . $e->getMessage());
    sendin_json(['ok' => false, 'error' => 'Terjadi kesalahan pada database.'], 500);
} catch (InvalidArgumentException | RuntimeException $e) {
    sendin_json(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[SendIn] API error: ' . $e->getMessage());
    sendin_json(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
