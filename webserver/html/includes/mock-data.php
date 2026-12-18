<?php
/**
 * SendIn — Shared Session, Helpers & Live MariaDB Bootstrap Loader
 * Loads live data from MariaDB via PDO (includes/sendin-repo.php) with safe fallback if DB is not imported yet.
 */

if (session_status() === PHP_SESSION_NONE) {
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

function sendin_image_exists(?string $filename): bool {
    if (!$filename) return false;
    $clean = basename($filename);
    return is_file(__DIR__ . '/../assets/images/' . $clean);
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
    $SENDIN_DB_ERROR = $e->getMessage();
    $SENDIN_BOOTSTRAP = [
        'dbConnected'     => false,
        'dbError'         => $SENDIN_DB_ERROR,
        'products'        => [],
        'orders'          => [],
        'couriers'        => [],
        'tariff'          => ['base' => 4300, 'baseKm' => 2, 'perKm' => 2000, 'perKg' => 1000],
        'kpis'            => [
            'totalOrders'    => 0,
            'activeOrders'   => 0,
            'doneOrders'     => 0,
            'disputeOrders'  => 0,
            'avgFee'         => 9500,
            'onlineCouriers' => 0,
            'totalCouriers'  => 0,
            'onTimePct'      => 96.4,
        ],
        'courierOnline'   => true,
        'activeCourierId' => 1,
        'availableImages' => sendin_available_images(),
        'slaTrend'        => [
            ['day' => 'Sen', 'pct' => 95.2, 'today' => false],
            ['day' => 'Sel', 'pct' => 96.0, 'today' => false],
            ['day' => 'Rab', 'pct' => 95.8, 'today' => false],
            ['day' => 'Kam', 'pct' => 97.1, 'today' => false],
            ['day' => 'Jum', 'pct' => 96.5, 'today' => false],
            ['day' => 'Sab', 'pct' => 96.8, 'today' => false],
            ['day' => 'Min', 'pct' => 96.4, 'today' => true],
        ],
    ];
}

$SENDIN_MOCK_PRODUCTS = $SENDIN_BOOTSTRAP['products'];
$SENDIN_MOCK_COURIERS = $SENDIN_BOOTSTRAP['couriers'];
$SENDIN_MOCK_ORDERS   = $SENDIN_BOOTSTRAP['orders'];
$SENDIN_MOCK_TARIFF   = $SENDIN_BOOTSTRAP['tariff'];
$SENDIN_LIVE_KPIS     = $SENDIN_BOOTSTRAP['kpis'];
$SENDIN_SLA_TREND     = $SENDIN_BOOTSTRAP['slaTrend'];

$SENDIN_SEED_JSON = json_encode($SENDIN_BOOTSTRAP, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
