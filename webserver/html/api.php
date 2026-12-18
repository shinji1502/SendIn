<?php
// API utama SendIn (koneksi frontend pembeli, kurir, admin ke MariaDB)

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/sendin-repo.php';

function sendin_json(array $payload, int $statusCode = 200): never {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = (string)($_GET['action'] ?? $_POST['action'] ?? '');
$rawBody = file_get_contents('php://input');
$jsonBody = ($rawBody !== false && trim($rawBody) !== '') ? json_decode($rawBody, true) : null;
$data = is_array($jsonBody) ? $jsonBody : $_POST;
if ($action === '' && isset($data['action'])) {
    $action = (string)$data['action'];
}

$sessionUser = $_SESSION['sendin_user'] ?? null;

try {
    $pdo = getDB();

    switch ($action) {
        case 'bootstrap':
            sendin_json(['ok' => true, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'create_order':
            $order = sendin_repo_create_order($pdo, $data, $sessionUser);
            sendin_json([
                'ok'    => true,
                'order' => $order,
                'state' => sendin_repo_bootstrap($pdo, $sessionUser),
            ], 201);

        case 'update_address':
            $ok = sendin_repo_update_address(
                $pdo,
                (string)($data['resi'] ?? ''),
                (string)($data['address'] ?? ''),
                (string)($data['note'] ?? '')
            );
            if (!$ok) {
                sendin_json(['ok' => false, 'error' => 'Alamat hanya dapat diubah saat status masih Menunggu.'], 400);
            }
            sendin_json(['ok' => true, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'cancel_order':
            $ok = sendin_repo_cancel_order($pdo, (string)($data['resi'] ?? ''));
            if (!$ok) {
                sendin_json(['ok' => false, 'error' => 'Pesanan hanya dapat dibatalkan saat status masih Menunggu.'], 400);
            }
            sendin_json(['ok' => true, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'update_order_status':
            $resi = trim((string)($data['resi'] ?? ''));
            $next = trim((string)($data['status'] ?? ''));
            if ($resi === '' || $next === '') {
                sendin_json(['ok' => false, 'error' => 'Resi dan status baru wajib diisi.'], 400);
            }
            if (sendin_status_to_db($next) === 'selesai') {
                sendin_json(['ok' => false, 'error' => 'Gunakan endpoint unggah foto bukti terima untuk menyelesaikan pengiriman.'], 400);
            }
            $order = sendin_repo_update_order_status($pdo, $resi, $next);
            sendin_json(['ok' => true, 'order' => $order, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'upload_pod':
            $resi = trim((string)($_POST['resi'] ?? ''));
            $note = trim((string)($_POST['note'] ?? 'Diterima langsung oleh penerima'));
            if ($resi === '') {
                sendin_json(['ok' => false, 'error' => 'Nomor resi tidak valid.'], 400);
            }
            if (!isset($_FILES['pod_photo']) || !is_array($_FILES['pod_photo'])) {
                sendin_json(['ok' => false, 'error' => 'Foto bukti serah terima wajib diunggah (Photo Only).'], 400);
            }

            $file = $_FILES['pod_photo'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                sendin_json(['ok' => false, 'error' => 'Gagal menerima berkas foto (kode: ' . (int)$file['error'] . ').'], 400);
            }

            $maxBytes = 5 * 1024 * 1024; // maks 5 MB
            if ((int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
                sendin_json(['ok' => false, 'error' => 'Ukuran foto harus antara 1 KB hingga maksimal 5 MB.'], 400);
            }

            // cek tipe file aslinya pake finfo biar aman
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file((string)$file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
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
                sendin_json(['ok' => false, 'error' => 'Gagal menyimpan file foto ke uploads/pod/. Pastikan izin folder writable.'], 500);
            }

            $publicPath = '/uploads/pod/' . $fileName;
            $order = sendin_repo_update_order_status($pdo, $resi, 'selesai', $publicPath, $note);
            sendin_json([
                'ok'    => true,
                'order' => $order,
                'photo' => $publicPath,
                'state' => sendin_repo_bootstrap($pdo, $sessionUser),
            ]);

        case 'toggle_courier_online':
            $courierId = (int)($data['courierId'] ?? $sessionUser['courier_id'] ?? 1);
            $isOnline = sendin_repo_toggle_courier_online($pdo, $courierId);
            sendin_json(['ok' => true, 'isOnline' => $isOnline, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'save_tariff':
            $tariff = sendin_repo_save_tariff(
                $pdo,
                (int)($data['base'] ?? 4300),
                (int)($data['perKm'] ?? 2000),
                (int)($data['perKg'] ?? 1000)
            );
            sendin_json(['ok' => true, 'tariff' => $tariff, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'save_courier':
            $couriers = sendin_repo_save_courier($pdo, $data);
            sendin_json(['ok' => true, 'couriers' => $couriers, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'cycle_courier_status':
            $updated = sendin_repo_cycle_courier_status($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'courier' => $updated, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'save_product':
            $products = sendin_repo_save_product($pdo, $data);
            sendin_json(['ok' => true, 'products' => $products, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'toggle_product':
            $updated = sendin_repo_toggle_product($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'product' => $updated, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        case 'delete_product':
            $res = sendin_repo_delete_product($pdo, (int)($data['id'] ?? 0));
            sendin_json(['ok' => true, 'result' => $res, 'state' => sendin_repo_bootstrap($pdo, $sessionUser)]);

        default:
            sendin_json(['ok' => false, 'error' => 'Aksi API tidak dikenali.'], 400);
    }
} catch (InvalidArgumentException $e) {
    sendin_json(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    sendin_json(['ok' => false, 'error' => $e->getMessage()], 500);
}