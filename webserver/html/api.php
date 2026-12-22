<?php
/**
 * SendIn — API JSON & upload foto bukti (api.php)
 * Semua aksi mutasi wajib login dengan role yang sesuai; selain itu ditolak 401/403.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/sendin-repo.php';

function sendin_json(array $payload, int $statusCode = 200): never {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** 401 bila belum login, 403 bila role tidak sesuai. Mengembalikan data akun yang login. */
function sendin_auth(?array $user, string $role): array {
    if (!$user) {
        sendin_json(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.'], 401);
    }
    if (($user['role'] ?? '') !== $role) {
        sendin_json(['ok' => false, 'error' => 'Akun Anda tidak memiliki izin untuk aksi ini.'], 403);
    }
    return $user;
}

// Peta aksi → role yang diizinkan ('publik' = tanpa login)
const SENDIN_AKSI_ROLE = [
    'bootstrap'             => 'publik',
    'create_order'          => 'pembeli',
    'update_address'        => 'pembeli',
    'cancel_order'          => 'pembeli',
    'update_order_status'   => 'kurir',
    'upload_pod'            => 'kurir',
    'toggle_courier_online' => 'kurir',
    'save_tariff'           => 'admin',
    'save_courier'          => 'admin',
    'cycle_courier_status'  => 'admin',
    'save_product'          => 'admin',
    'toggle_product'        => 'admin',
    'delete_product'        => 'admin',
];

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
if ($action !== 'bootstrap' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    sendin_json(['ok' => false, 'error' => 'Aksi ini hanya menerima metode POST.'], 405);
}

$sessionUser = $_SESSION['sendin_user'] ?? null;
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
            sendin_json(['ok' => true, 'state' => sendin_repo_bootstrap($pdo, $user)]);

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
            // Cek kepemilikan tugas dulu sebelum file apa pun disimpan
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

            // Tipe file dibaca dari isinya, bukan dari ekstensi kiriman browser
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

        case 'toggle_product':
            $updated = sendin_repo_toggle_product($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'product' => $updated, 'state' => sendin_repo_bootstrap($pdo, $user)]);

        case 'delete_product':
            $res = sendin_repo_delete_product($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'result' => $res, 'state' => sendin_repo_bootstrap($pdo, $user)]);
    }
} catch (SendinForbiddenException $e) {
    sendin_json(['ok' => false, 'error' => $e->getMessage()], 403);
} catch (PDOException $e) {
    // PDOException turunan RuntimeException, jadi ditangkap lebih dulu agar detail SQL tidak bocor
    error_log('[SendIn] Error database: ' . $e->getMessage());
    sendin_json(['ok' => false, 'error' => 'Terjadi kesalahan pada database.'], 500);
} catch (InvalidArgumentException | RuntimeException $e) {
    // Error aturan bisnis (stok habis, data tidak ditemukan, dll.)
    sendin_json(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    error_log('[SendIn] API error: ' . $e->getMessage());
    sendin_json(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
