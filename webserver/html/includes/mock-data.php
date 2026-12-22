<?php
/**
 * SendIn — Sesi, helper tampilan, dan loader data live dari MariaDB.
 * (Nama file dipertahankan; isinya sudah data asli dari database, bukan mock.)
 */

if (session_status() === PHP_SESSION_NONE) {
    // Cookie sesi tidak bisa dibaca JS dan tidak ikut request lintas situs
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/sendin-repo.php';

function sendin_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function sendin_format_rp(int|float $amount): string {
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function sendin_current_user(): ?array {
    return $_SESSION['sendin_user'] ?? null;
}

/**
 * Halaman khusus role tertentu: redirect ke login bila sesi belum ada atau role tidak cocok.
 */
function sendin_require_page_role(string|array $roles): array {
    $user = sendin_current_user();
    if (!$user || !in_array($user['role'] ?? '', (array)$roles, true)) {
        $next = (string)($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: /login.php?next=' . rawurlencode($next));
        exit;
    }
    return $user;
}

/**
 * Tujuan redirect setelah login: hanya path lokal yang sesuai role, selain itu kosong.
 */
function sendin_safe_next(string $next, string $role): string {
    if ($next === '' || !preg_match('#^/[A-Za-z0-9_\-./?=&%]*$#', $next) || str_starts_with($next, '//')) {
        return '';
    }
    $isAdminPath = str_starts_with($next, '/admin/');
    $isKurirPath = str_starts_with($next, '/kurir/');
    if ($role === 'admin') return $isAdminPath ? $next : '';
    if ($role === 'kurir') return $isKurirPath ? $next : '';
    return ($isAdminPath || $isKurirPath) ? '' : $next;
}

function sendin_image_exists(?string $filename): bool {
    if (!$filename) return false;
    return is_file(__DIR__ . '/../assets/images/' . basename($filename));
}

function sendin_render_logo(string $variant = 'light', string $height = '34px'): string {
    $isLight = ($variant === 'light');
    $src = $isLight ? '/assets/images/logo-light.jpeg' : '/assets/images/logo-dark.jpeg';
    $cls = $isLight ? 'brand-logo--light' : 'brand-logo--dark';
    return '<span class="brand-logo ' . $cls . '">'
        . '<img src="' . $src . '" alt="SendIn" class="brand-logo__img" style="height:' . sendin_h($height) . ';">'
        . '</span>';
}

$SENDIN_DB_CONNECTED = false;
$SENDIN_DB_ERROR = null;
$SENDIN_BOOTSTRAP = null;

try {
    $pdo = getDB();
    $SENDIN_BOOTSTRAP = sendin_repo_bootstrap($pdo, sendin_current_user());
    $SENDIN_DB_CONNECTED = true;
} catch (Throwable $e) {
    // Detail error cukup masuk log server; halaman tetap tampil dengan data kosong
    error_log('[SendIn] Gagal memuat data: ' . $e->getMessage());
    $SENDIN_DB_ERROR = $e->getMessage();
    $SENDIN_BOOTSTRAP = [
        'dbConnected'     => false,
        'dbError'         => 'Database belum siap. Pastikan sendin_web.sql sudah di-import.',
        'products'        => [],
        'orders'          => [],
        'couriers'        => [],
        'tariff'          => ['base' => 4300, 'baseKm' => 2, 'perKm' => 2000, 'perKg' => 1000],
        'kpis'            => sendin_repo_empty_kpis(),
        'courierOnline'   => true,
        'activeCourierId' => 0,
        'availableImages' => sendin_available_images(),
        'slaTrend'        => [],
    ];
}

$SENDIN_MOCK_PRODUCTS = $SENDIN_BOOTSTRAP['products'];
$SENDIN_MOCK_COURIERS = $SENDIN_BOOTSTRAP['couriers'];
$SENDIN_MOCK_ORDERS   = $SENDIN_BOOTSTRAP['orders'];
$SENDIN_MOCK_TARIFF   = $SENDIN_BOOTSTRAP['tariff'];
$SENDIN_LIVE_KPIS     = $SENDIN_BOOTSTRAP['kpis'];
$SENDIN_SLA_TREND     = $SENDIN_BOOTSTRAP['slaTrend'];

$SENDIN_SEED_JSON = json_encode($SENDIN_BOOTSTRAP, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
