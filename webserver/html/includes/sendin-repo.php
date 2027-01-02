<?php
/**
 * SendIn — Repository & logika bisnis MariaDB (Pure PHP 8+ PDO).
 * Semua query memakai prepared statement; operasi multi-tabel memakai transaksi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/** Dilempar saat akun login mencoba mengubah data milik akun lain (jadi HTTP 403). */
class SendinForbiddenException extends RuntimeException {}

/** Pengiriman dianggap tepat waktu bila foto bukti diunggah maksimal sekian menit setelah pesanan dibuat. */
const SENDIN_SLA_MENIT = 120;

function sendin_status_to_ui(string $dbStatus): string {
    return match ($dbStatus) {
        'menunggu'      => 'Menunggu',
        'dijemput'      => 'Dijemput',
        'menuju_alamat' => 'Sedang Menuju Alamat Anda',
        'selesai'       => 'Pesanan Tiba',
        'dibatalkan'    => 'Dibatalkan',
        'gagal'         => 'Gagal',
        default         => 'Menunggu',
    };
}

function sendin_status_to_db(string $status): string {
    return match (strtolower(trim($status))) {
        'menunggu'                                   => 'menunggu',
        'dijemput'                                   => 'dijemput',
        'menuju_alamat', 'sedang menuju alamat anda' => 'menuju_alamat',
        'selesai', 'pesanan tiba'                    => 'selesai',
        'dibatalkan'                                 => 'dibatalkan',
        'gagal'                                      => 'gagal',
        default                                      => 'menunggu',
    };
}

function sendin_courier_status_to_ui(string $dbStatus): string {
    return match (strtolower($dbStatus)) {
        'tersedia'  => 'Tersedia',
        'mengantar' => 'Mengantar',
        'nonaktif'  => 'Nonaktif',
        default     => 'Tersedia',
    };
}

function sendin_courier_status_to_db(string $status): string {
    return match (strtolower(trim($status))) {
        'tersedia'  => 'tersedia',
        'mengantar' => 'mengantar',
        'nonaktif'  => 'nonaktif',
        default     => 'tersedia',
    };
}

function sendin_bulan_id(int $n): string {
    static $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $bulan[$n] ?? '';
}

function sendin_format_date_id(?string $datetime): string {
    if (!$datetime) return 'Hari ini';
    $ts = strtotime($datetime);
    if (!$ts) return $datetime;
    if (date('Y-m-d', $ts) === date('Y-m-d')) {
        return 'Hari ini';
    }
    return date('d', $ts) . ' ' . sendin_bulan_id((int)date('n', $ts)) . ' ' . date('Y', $ts);
}

function sendin_format_pod_ts(?string $datetime): ?string {
    if (!$datetime) return null;
    $ts = strtotime($datetime);
    if (!$ts) return $datetime;
    return date('d', $ts) . ' ' . sendin_bulan_id((int)date('n', $ts)) . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts) . ' WIB';
}

/** Jarak jalan perkiraan (Haversine x 1,22) — rumus sama dengan SendInMap.calcDistanceKm di map.js. */
function sendin_distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    $straight = 2 * 6371.0 * asin(sqrt($h));
    return max(0.8, round($straight * 1.22, 1));
}

function sendin_calc_tariff(float $distanceKm, int $weightGrams, array $tariff): array {
    $baseFee = (int)($tariff['base'] ?? $tariff['base_fee'] ?? 4300);
    $baseKm = (float)($tariff['baseKm'] ?? 2);
    $perKm = (int)($tariff['perKm'] ?? $tariff['per_km_fee'] ?? 2000);
    $perKg = (int)($tariff['perKg'] ?? $tariff['per_kg_fee'] ?? 1000);

    $extraKm = max(0.0, $distanceKm - $baseKm);
    $weightKg = max(0.1, $weightGrams / 1000.0);
    $distFee = (int)round($extraKm * $perKm);
    $weightFee = (int)round($weightKg * $perKg);
    $total = (int)(round(($baseFee + $distFee + $weightFee) / 100) * 100);

    return [
        'distanceKm' => round($distanceKm, 2),
        'weightKg'   => round($weightKg, 2),
        'baseFee'    => $baseFee,
        'distFee'    => $distFee,
        'weightFee'  => $weightFee,
        'total'      => $total,
    ];
}

function sendin_available_images(): array {
    return array_values(array_map(
        'basename',
        glob(__DIR__ . '/../assets/images/*.{jpeg,jpg,png,webp}', GLOB_BRACE) ?: []
    ));
}

function sendin_repo_get_tariff(PDO $pdo): array {
    $row = $pdo->query('SELECT base_fee, per_km_fee, per_kg_fee FROM tariff_rules ORDER BY id ASC LIMIT 1')->fetch();
    if (!$row) {
        return ['base' => 4300, 'baseKm' => 2, 'perKm' => 2000, 'perKg' => 1000];
    }
    return [
        'base'   => (int)$row['base_fee'],
        'baseKm' => 2,
        'perKm'  => (int)$row['per_km_fee'],
        'perKg'  => (int)$row['per_kg_fee'],
    ];
}

/** Total qty terjual per produk (pesanan batal/gagal tidak dihitung). */
function sendin_repo_sold_map(PDO $pdo): array {
    $rows = $pdo->query(
        "SELECT product_id, COALESCE(SUM(qty), 0) AS sold_qty
         FROM orders WHERE status NOT IN ('dibatalkan', 'gagal') GROUP BY product_id"
    )->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[(int)$r['product_id']] = (int)$r['sold_qty'];
    }
    return $map;
}

function sendin_repo_map_product(array $r, int $sold, array $avail): array {
    $img = (string)($r['image_file'] ?: 'kopi-robusta.jpeg');
    // Foto bisa berasal dari folder assets/images/ atau hasil upload di uploads/produk/
    if (str_starts_with($img, '/uploads/produk/') || str_starts_with($img, 'uploads/produk/')) {
        $img = '/' . ltrim($img, '/');
        $imgExists = is_file(__DIR__ . '/..' . $img);
    } else {
        $imgExists = in_array($img, $avail, true);
    }
    return [
        'id'            => (int)$r['id'],
        'name'          => $r['name'],
        'category'      => $r['category'],
        'store'         => $r['store_name'],
        'store_address' => $r['store_address'],
        'coords'        => [(float)$r['store_lat'], (float)$r['store_lng']],
        'price'         => (int)$r['price'],
        'weight_gram'   => (int)$r['weight_grams'],
        'stock'         => (int)$r['stock'],
        'rating'        => (float)$r['rating'],
        'sold'          => $sold,
        'active'        => ((int)$r['is_active'] === 1),
        'image'         => $img,
        'imageExists'   => $imgExists,
        'description'   => (string)($r['description'] ?? ''),
    ];
}

function sendin_repo_get_products(PDO $pdo, bool $onlyActive = false): array {
    $sql = 'SELECT id, store_name, store_address, store_lat, store_lng, category, name, description,
                   price, weight_grams, stock, rating, image_file, is_active
            FROM products';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY id ASC';

    $rows = $pdo->query($sql)->fetchAll();
    $soldMap = sendin_repo_sold_map($pdo);
    $avail = sendin_available_images();

    $result = [];
    foreach ($rows as $r) {
        $result[] = sendin_repo_map_product($r, $soldMap[(int)$r['id']] ?? 0, $avail);
    }
    return $result;
}

function sendin_repo_get_product(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare(
        'SELECT id, store_name, store_address, store_lat, store_lng, category, name, description,
                price, weight_grams, stock, rating, image_file, is_active
         FROM products WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if (!$r) return null;

    $soldStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(qty), 0) FROM orders WHERE product_id = ? AND status NOT IN ('dibatalkan', 'gagal')"
    );
    $soldStmt->execute([$id]);

    return sendin_repo_map_product($r, (int)$soldStmt->fetchColumn(), sendin_available_images());
}

function sendin_repo_get_couriers(PDO $pdo, ?int $onlyId = null): array {
    $sql = 'SELECT c.id, c.user_id, u.name, u.email, u.phone,
                   c.vehicle_name, c.plate_number, c.capacity_kg, c.area,
                   c.lat, c.lng, c.is_online, c.status
            FROM couriers c
            INNER JOIN users u ON u.id = c.user_id';
    $params = [];
    if ($onlyId !== null) {
        $sql .= ' WHERE c.id = ?';
        $params[] = $onlyId;
    }
    $sql .= ' ORDER BY c.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $result = [];
    foreach ($stmt->fetchAll() as $r) {
        $capNum = (float)$r['capacity_kg'];
        $capStr = (fmod($capNum, 1.0) == 0.0 ? (string)(int)$capNum : number_format($capNum, 1, ',', '.')) . ' kg';
        $result[] = [
            'id'          => (int)$r['id'],
            'userId'      => (int)$r['user_id'],
            'name'        => $r['name'],
            'email'       => $r['email'],
            'phone'       => $r['phone'],
            'vehicleName' => $r['vehicle_name'],
            'plateNumber' => $r['plate_number'],
            'vehicle'     => trim($r['vehicle_name'] . ' • ' . $r['plate_number']),
            'capacityKg'  => $capNum,
            'capacity'    => $capStr,
            'area'        => $r['area'],
            'coords'      => [(float)$r['lat'], (float)$r['lng']],
            'isOnline'    => ((int)$r['is_online'] === 1),
            'statusDb'    => $r['status'],
            'status'      => sendin_courier_status_to_ui($r['status']),
        ];
    }
    return $result;
}

/**
 * Daftar pesanan. Filter $buyerId (pembeli) / $courierId (kurir) / $orderId (satu pesanan).
 * Tanpa filter = semua pesanan (hanya untuk admin).
 */
function sendin_repo_get_orders(PDO $pdo, ?int $buyerId = null, ?int $courierId = null, ?int $orderId = null): array {
    $where = [];
    $params = [];
    if ($buyerId !== null) {
        $where[] = 'o.buyer_id = ?';
        $params[] = $buyerId;
    }
    if ($courierId !== null) {
        $where[] = 'o.courier_id = ?';
        $params[] = $courierId;
    }
    if ($orderId !== null) {
        $where[] = 'o.id = ?';
        $params[] = $orderId;
    }

    $sql = 'SELECT o.*, p.name AS product_name, p.image_file AS product_image,
                   p.store_name, p.store_address, p.store_lat, p.store_lng,
                   cu.name AS courier_name, c.vehicle_name, c.plate_number
            FROM orders o
            INNER JOIN products p ON p.id = o.product_id
            LEFT JOIN couriers c ON c.id = o.courier_id
            LEFT JOIN users cu ON cu.id = c.user_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    if (!$rows) return [];

    $ids = array_map(fn($r) => (int)$r['id'], $rows);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $tlStmt = $pdo->prepare(
        "SELECT order_id, status_label, description, created_at
         FROM order_timeline WHERE order_id IN ($marks)
         ORDER BY created_at DESC, id DESC"
    );
    $tlStmt->execute($ids);

    $tlMap = [];
    $today = date('Y-m-d');
    foreach ($tlStmt->fetchAll() as $t) {
        $ts = strtotime($t['created_at']);
        $dayStr = ($ts && date('Y-m-d', $ts) === $today)
            ? 'Hari ini'
            : ($ts ? date('d', $ts) . ' ' . sendin_bulan_id((int)date('n', $ts)) : 'Hari ini');
        $tlMap[(int)$t['order_id']][] = [
            'day'   => $dayStr,
            'time'  => $ts ? date('H:i', $ts) : '--:--',
            'title' => $t['status_label'],
            'desc'  => $t['description'],
        ];
    }

    $result = [];
    foreach ($rows as $r) {
        $oid = (int)$r['id'];
        $vehicle = trim(($r['vehicle_name'] ?? '') . ' ' . ($r['plate_number'] ?? ''));
        $result[] = [
            'id'             => $oid,
            'resi'           => $r['resi_code'],
            'date'           => sendin_format_date_id($r['created_at']),
            'productId'      => (int)$r['product_id'],
            'productName'    => $r['product_name'],
            'productImage'   => $r['product_image'] ?: 'kopi-robusta.jpeg',
            'storeName'      => $r['store_name'],
            'storeAddress'   => $r['store_address'],
            'storeCoords'    => [(float)$r['store_lat'], (float)$r['store_lng']],
            'qty'            => (int)$r['qty'],
            'weightGram'     => (int)$r['weight_grams'],
            'distanceKm'     => (float)$r['distance_km'],
            'shippingFee'    => (int)$r['shipping_fee'],
            'itemTotal'      => max(0, (int)$r['total_amount'] - (int)$r['shipping_fee']),
            'grandTotal'     => (int)$r['total_amount'],
            'buyerId'        => (int)$r['buyer_id'],
            'buyerName'      => $r['recipient_name'],
            'buyerPhone'     => $r['recipient_phone'],
            'destAddress'    => $r['delivery_address'],
            'destNote'       => (string)($r['delivery_note'] ?? ''),
            'destCoords'     => [(float)$r['delivery_lat'], (float)$r['delivery_lng']],
            'courierId'      => $r['courier_id'] !== null ? (int)$r['courier_id'] : null,
            'courierName'    => $r['courier_name'] ?? 'Menunggu Kurir',
            'courierVehicle' => $vehicle !== '' ? $vehicle : 'Armada SendIn',
            'statusDb'       => $r['status'],
            'status'         => sendin_status_to_ui($r['status']),
            'etaText'        => $r['eta_text'] ?: 'Hari ini, ± 25 – 35 menit',
            'podPhoto'       => $r['pod_photo_path'] ?: null,
            'podTimestamp'   => sendin_format_pod_ts($r['pod_at']),
            'podNote'        => $r['pod_note'] ?: null,
            'timeline'       => $tlMap[$oid] ?? [],
        ];
    }
    return $result;
}

function sendin_repo_empty_kpis(): array {
    return [
        'totalOrders'    => 0,
        'activeOrders'   => 0,
        'doneOrders'     => 0,
        'disputeOrders'  => 0,
        'avgFee'         => 0,
        'onlineCouriers' => 0,
        'totalCouriers'  => 0,
        'onTimePct'      => null,
    ];
}

/** KPI dashboard admin: semua angka dihitung langsung dari tabel orders & couriers. */
function sendin_repo_get_kpis(PDO $pdo): array {
    $menit = (int)SENDIN_SLA_MENIT;
    $o = $pdo->query(
        "SELECT
            COUNT(*) AS total_orders,
            SUM(status IN ('menunggu','dijemput','menuju_alamat')) AS active_orders,
            SUM(status = 'selesai') AS done_orders,
            SUM(status = 'gagal') AS failed_orders,
            SUM(status = 'selesai' AND pod_at IS NOT NULL AND TIMESTAMPDIFF(MINUTE, created_at, pod_at) <= $menit) AS ontime_orders,
            ROUND(AVG(CASE WHEN status NOT IN ('dibatalkan','gagal') THEN shipping_fee END)) AS avg_fee
         FROM orders"
    )->fetch();

    $c = $pdo->query(
        "SELECT COUNT(*) AS total_couriers,
                SUM(is_online = 1 AND status <> 'nonaktif') AS online_couriers
         FROM couriers"
    )->fetch();

    $done = (int)($o['done_orders'] ?? 0);
    $ontime = (int)($o['ontime_orders'] ?? 0);

    return [
        'totalOrders'    => (int)($o['total_orders'] ?? 0),
        'activeOrders'   => (int)($o['active_orders'] ?? 0),
        'doneOrders'     => $done,
        'disputeOrders'  => (int)($o['failed_orders'] ?? 0),
        'avgFee'         => (int)($o['avg_fee'] ?? 0),
        'onlineCouriers' => (int)($c['online_couriers'] ?? 0),
        'totalCouriers'  => (int)($c['total_couriers'] ?? 0),
        'onTimePct'      => $done > 0 ? round($ontime / $done * 100, 1) : null,
    ];
}

/** Tren ketepatan waktu 7 hari terakhir. Hari tanpa pengiriman selesai bernilai null. */
function sendin_repo_get_sla_trend(PDO $pdo): array {
    $stmt = $pdo->prepare(
        "SELECT DATE(pod_at) AS tgl, COUNT(*) AS total,
                SUM(TIMESTAMPDIFF(MINUTE, created_at, pod_at) <= ?) AS tepat
         FROM orders
         WHERE status = 'selesai' AND pod_at IS NOT NULL AND pod_at >= (CURDATE() - INTERVAL 6 DAY)
         GROUP BY DATE(pod_at)"
    );
    $stmt->execute([SENDIN_SLA_MENIT]);
    $perHari = [];
    foreach ($stmt->fetchAll() as $r) {
        $perHari[$r['tgl']] = $r;
    }

    $namaHari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $trend = [];
    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime("-$i day");
        $tgl = date('Y-m-d', $ts);
        $row = $perHari[$tgl] ?? null;
        $total = $row ? (int)$row['total'] : 0;
        $trend[] = [
            'day'   => $namaHari[(int)date('w', $ts)],
            'date'  => $tgl,
            'total' => $total,
            'pct'   => $total > 0 ? round(((int)$row['tepat']) / $total * 100, 1) : null,
            'today' => ($i === 0),
        ];
    }
    return $trend;
}

/** Data awal untuk frontend, disesuaikan dengan role akun yang sedang login. */
function sendin_repo_bootstrap(PDO $pdo, ?array $user = null): array {
    $role = $user['role'] ?? null;
    $courierId = (int)($user['courier_id'] ?? 0);

    $orders = [];
    $couriers = [];
    $kpis = sendin_repo_empty_kpis();
    $slaTrend = [];
    $courierOnline = true;

    if ($role === 'admin') {
        $orders = sendin_repo_get_orders($pdo);
        $couriers = sendin_repo_get_couriers($pdo);
        $kpis = sendin_repo_get_kpis($pdo);
        $slaTrend = sendin_repo_get_sla_trend($pdo);
    } elseif ($role === 'pembeli') {
        $orders = sendin_repo_get_orders($pdo, (int)$user['id']);
    } elseif ($role === 'kurir' && $courierId > 0) {
        $orders = sendin_repo_get_orders($pdo, null, $courierId);
        $couriers = sendin_repo_get_couriers($pdo, $courierId);
        if ($couriers) {
            $courierOnline = $couriers[0]['isOnline'];
        }
    }

    return [
        'dbConnected'     => true,
        'role'            => $role,
        // Katalog publik hanya produk aktif; admin melihat semuanya termasuk Draft
        'products'        => sendin_repo_get_products($pdo, $role !== 'admin'),
        'orders'          => $orders,
        'couriers'        => $couriers,
        'tariff'          => sendin_repo_get_tariff($pdo),
        'kpis'            => $kpis,
        'courierOnline'   => $courierOnline,
        'activeCourierId' => $courierId,
        'availableImages' => sendin_available_images(),
        'slaTrend'        => $slaTrend,
    ];
}

/**
 * Checkout (tanpa payment gateway/COD): hitung ongkir dari tabel tarif, kurangi stok,
 * dan tugaskan otomatis kurir online terdekat — semua dalam satu transaksi.
 */
function sendin_repo_create_order(PDO $pdo, array $input, array $user): array {
    $productId = (int)($input['productId'] ?? 0);
    $qty = max(1, (int)($input['qty'] ?? 1));
    $buyerName = trim((string)($input['buyerName'] ?? '')) ?: (string)$user['name'];
    $buyerPhone = trim((string)($input['buyerPhone'] ?? '')) ?: (string)($user['phone'] ?? '');
    $address = trim((string)($input['address'] ?? ''));
    $note = trim((string)($input['note'] ?? ''));
    $destLat = (float)($input['destLat'] ?? 0);
    $destLng = (float)($input['destLng'] ?? 0);

    if ($productId <= 0 || $address === '') {
        throw new InvalidArgumentException('Produk dan alamat tujuan pengantaran wajib diisi.');
    }
    if (abs($destLat) > 90 || abs($destLng) > 180 || ($destLat === 0.0 && $destLng === 0.0)) {
        // Koordinat tidak valid: pakai titik default area Sleman
        $destLat = -7.7595;
        $destLng = 110.3765;
    }

    $pdo->beginTransaction();
    try {
        $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 FOR UPDATE');
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();
        if (!$product) {
            throw new RuntimeException('Produk UMKM tidak ditemukan atau sedang nonaktif.');
        }
        if ((int)$product['stock'] < $qty) {
            throw new RuntimeException('Stok produk tidak mencukupi (tersisa ' . (int)$product['stock'] . ').');
        }

        $storeLat = (float)$product['store_lat'];
        $storeLng = (float)$product['store_lng'];

        // Jarak dihitung ulang di server dari koordinat gerai, bukan dipercaya dari browser
        $distanceKm = sendin_distance_km($storeLat, $storeLng, $destLat, $destLng);
        $weightGrams = (int)$product['weight_grams'] * $qty;
        $calc = sendin_calc_tariff($distanceKm, $weightGrams, sendin_repo_get_tariff($pdo));
        $grandTotal = (int)$product['price'] * $qty + $calc['total'];

        $cStmt = $pdo->prepare(
            "SELECT c.id, u.name, c.vehicle_name, c.plate_number,
                    (6371 * ACOS(LEAST(1.0,
                        COS(RADIANS(?)) * COS(RADIANS(c.lat)) * COS(RADIANS(c.lng) - RADIANS(?))
                        + SIN(RADIANS(?)) * SIN(RADIANS(c.lat))
                    ))) AS pickup_km
             FROM couriers c
             INNER JOIN users u ON u.id = c.user_id
             WHERE c.is_online = 1 AND c.status <> 'nonaktif'
             ORDER BY (CASE WHEN c.status = 'tersedia' THEN 0 ELSE 1 END) ASC, pickup_km ASC
             LIMIT 1"
        );
        $cStmt->execute([$storeLat, $storeLng, $storeLat]);
        $courier = $cStmt->fetch();

        $courierId = $courier ? (int)$courier['id'] : null;
        $courierName = $courier ? $courier['name'] : 'Kurir SendIn';
        $courierVeh = $courier ? trim($courier['vehicle_name'] . ' ' . $courier['plate_number']) : 'Armada SendIn';
        $pickupKm = $courier ? number_format(max(0.4, (float)$courier['pickup_km']), 1, ',', '.') : '1,1';

        $resiCode = 'SND-' . date('Ymd') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $etaMin = max(15, (int)round($distanceKm * 4 + 10));
        $etaText = sprintf('Hari ini, ± %d – %d menit', $etaMin, $etaMin + 10);

        $ins = $pdo->prepare(
            'INSERT INTO orders (
                resi_code, buyer_id, courier_id, product_id, qty, weight_grams, distance_km,
                shipping_fee, total_amount, recipient_name, recipient_phone, delivery_address,
                delivery_lat, delivery_lng, delivery_note, status, eta_text
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $resiCode, (int)$user['id'], $courierId, $productId, $qty, $weightGrams, $calc['distanceKm'],
            $calc['total'], $grandTotal, $buyerName, $buyerPhone, $address,
            $destLat, $destLng, $note !== '' ? $note : null, 'menunggu', $etaText,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$qty, $productId]);

        $tl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');
        $tl->execute([
            $orderId,
            'Pesanan dibuat oleh pembeli',
            sprintf(
                'Tarif otomatis Rp%s dikonfirmasi untuk %s km (%s kg)',
                number_format($calc['total'], 0, ',', '.'),
                number_format($calc['distanceKm'], 1, ',', '.'),
                number_format($weightGrams / 1000, 1, ',', '.')
            ),
        ]);
        $tl->execute([
            $orderId,
            sprintf('Kurir terdekat (%s) ditugaskan otomatis', $courierName),
            sprintf('%s • Menuju gerai %s (jarak jemput %s km)', $courierVeh, $product['store_name'], $pickupKm),
        ]);

        $pdo->commit();

        $list = sendin_repo_get_orders($pdo, null, null, $orderId);
        return $list[0] ?? ['id' => $orderId, 'resi' => $resiCode, 'courierName' => $courierName];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Ubah alamat: hanya pemilik pesanan dan hanya saat status 'menunggu'. */
function sendin_repo_update_address(PDO $pdo, string $resi, string $newAddress, string $newNote, int $buyerId): bool {
    $newAddress = trim($newAddress);
    if ($resi === '' || $newAddress === '') return false;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, buyer_id, status FROM orders WHERE resi_code = ? FOR UPDATE');
        $stmt->execute([$resi]);
        $ord = $stmt->fetch();
        if (!$ord) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ((int)$ord['buyer_id'] !== $buyerId) {
            throw new SendinForbiddenException('Pesanan ini bukan milik Anda.');
        }
        if ($ord['status'] !== 'menunggu') {
            $pdo->rollBack();
            return false;
        }

        $newNote = trim($newNote);
        $pdo->prepare('UPDATE orders SET delivery_address = ?, delivery_note = ? WHERE id = ?')
            ->execute([$newAddress, $newNote !== '' ? $newNote : null, (int)$ord['id']]);
        $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)')
            ->execute([(int)$ord['id'], 'Alamat pengantaran diperbarui pembeli', $newAddress]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Batalkan pesanan: hanya pemilik pesanan dan hanya saat status 'menunggu'. Stok dikembalikan. */
function sendin_repo_cancel_order(PDO $pdo, string $resi, int $buyerId): bool {
    if ($resi === '') return false;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, buyer_id, product_id, qty, status FROM orders WHERE resi_code = ? FOR UPDATE');
        $stmt->execute([$resi]);
        $ord = $stmt->fetch();
        if (!$ord) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ((int)$ord['buyer_id'] !== $buyerId) {
            throw new SendinForbiddenException('Pesanan ini bukan milik Anda.');
        }
        if ($ord['status'] !== 'menunggu') {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare("UPDATE orders SET status = 'dibatalkan' WHERE id = ?")->execute([(int)$ord['id']]);
        $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')->execute([(int)$ord['qty'], (int)$ord['product_id']]);
        $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)')
            ->execute([(int)$ord['id'], 'Pesanan dibatalkan oleh pembeli', 'Dibatalkan sebelum kurir menjemput paket di gerai UMKM']);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Pastikan tugas (resi) memang milik kurir tersebut. */
function sendin_repo_assert_courier_owns(PDO $pdo, string $resi, int $courierId): void {
    $stmt = $pdo->prepare('SELECT courier_id FROM orders WHERE resi_code = ? LIMIT 1');
    $stmt->execute([$resi]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Pesanan dengan resi tersebut tidak ditemukan.');
    }
    if ($row['courier_id'] === null || (int)$row['courier_id'] !== $courierId) {
        throw new SendinForbiddenException('Tugas pengantaran ini bukan milik Anda.');
    }
}

/**
 * Kurir mengubah status tugas miliknya: menunggu → dijemput → menuju_alamat → selesai (wajib foto).
 */
function sendin_repo_update_order_status(
    PDO $pdo,
    string $resi,
    string $nextStatus,
    int $courierId,
    ?string $podPhotoPath = null,
    ?string $podNote = null
): array {
    $dbStatus = sendin_status_to_db($nextStatus);
    // Status asal yang boleh menuju status tujuan
    $alur = [
        'dijemput'      => ['menunggu'],
        'menuju_alamat' => ['menunggu', 'dijemput'],
        'selesai'       => ['dijemput', 'menuju_alamat'],
    ];
    if (!isset($alur[$dbStatus])) {
        throw new InvalidArgumentException('Status tujuan tidak valid untuk kurir.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT o.*, p.store_name, p.store_address, cu.name AS courier_name, c.vehicle_name, c.plate_number
             FROM orders o
             INNER JOIN products p ON p.id = o.product_id
             LEFT JOIN couriers c ON c.id = o.courier_id
             LEFT JOIN users cu ON cu.id = c.user_id
             WHERE o.resi_code = ? FOR UPDATE'
        );
        $stmt->execute([$resi]);
        $ord = $stmt->fetch();
        if (!$ord) {
            throw new RuntimeException('Pesanan dengan resi tersebut tidak ditemukan.');
        }
        if ($ord['courier_id'] === null || (int)$ord['courier_id'] !== $courierId) {
            throw new SendinForbiddenException('Tugas pengantaran ini bukan milik Anda.');
        }
        if (!in_array($ord['status'], $alur[$dbStatus], true)) {
            throw new InvalidArgumentException('Status pesanan saat ini (' . sendin_status_to_ui($ord['status']) . ') tidak bisa diubah ke langkah tersebut.');
        }

        $orderId = (int)$ord['id'];
        $courierName = $ord['courier_name'] ?? 'Kurir SendIn';
        $courierVeh = trim(($ord['vehicle_name'] ?? '') . ' ' . ($ord['plate_number'] ?? ''));
        $tl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');

        if ($dbStatus === 'selesai') {
            if (!$podPhotoPath) {
                throw new InvalidArgumentException('Foto bukti terima wajib diunggah sebelum menyelesaikan pengiriman.');
            }
            $noteFinal = trim((string)$podNote) ?: 'Diterima langsung oleh penerima';
            // pod_note khusus catatan serah terima kurir; catatan lokasi pembeli ada di delivery_note
            $pdo->prepare(
                "UPDATE orders SET status = 'selesai', eta_text = 'Selesai tepat waktu',
                        pod_photo_path = ?, pod_note = ?, pod_at = NOW() WHERE id = ?"
            )->execute([$podPhotoPath, $noteFinal, $orderId]);
            $tl->execute([
                $orderId,
                'Pesanan tiba & foto bukti terima diunggah',
                $noteFinal . ' • Foto tersimpan di server (Foto Saja, Tanpa TTD)',
            ]);

            $rem = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE courier_id = ? AND status IN ('menunggu','dijemput','menuju_alamat')");
            $rem->execute([$courierId]);
            if ((int)$rem->fetchColumn() === 0) {
                $pdo->prepare("UPDATE couriers SET status = 'tersedia' WHERE id = ? AND is_online = 1")->execute([$courierId]);
            }
        } else {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$dbStatus, $orderId]);
            if ($dbStatus === 'dijemput') {
                $tl->execute([
                    $orderId,
                    'Paket dijemput dari ' . $ord['store_name'],
                    $ord['store_address'] . ' • Berat terverifikasi ' . (int)$ord['weight_grams'] . 'g',
                ]);
            } else {
                $tl->execute([
                    $orderId,
                    'Kurir ' . $courierName . ' sedang menuju alamat Anda',
                    $courierVeh . ' • Estimasi tiba ± 14 menit lagi',
                ]);
            }
            $pdo->prepare("UPDATE couriers SET status = 'mengantar', is_online = 1 WHERE id = ?")->execute([$courierId]);
        }

        $pdo->commit();

        $list = sendin_repo_get_orders($pdo, null, null, $orderId);
        return $list[0] ?? ['resi' => $resi, 'status' => sendin_status_to_ui($dbStatus)];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/**
 * Tandai pengiriman gagal (oleh kurir untuk tugas miliknya, atau admin untuk pesanan aktif).
 * Stok produk dikembalikan dan alasan dicatat di timeline.
 */
function sendin_repo_mark_order_failed(PDO $pdo, string $resi, string $alasan, ?int $courierId = null): array {
    $alasanBersih = trim($alasan);
    if ($alasanBersih === '') {
        $alasanBersih = 'Kendala pengantaran di lokasi penerima';
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, courier_id, product_id, qty, status FROM orders WHERE resi_code = ? FOR UPDATE');
        $stmt->execute([$resi]);
        $ord = $stmt->fetch();
        if (!$ord) {
            throw new RuntimeException('Pesanan dengan resi tersebut tidak ditemukan.');
        }
        if ($courierId !== null && ($ord['courier_id'] === null || (int)$ord['courier_id'] !== $courierId)) {
            throw new SendinForbiddenException('Tugas pengantaran ini bukan milik Anda.');
        }
        if (!in_array($ord['status'], ['menunggu', 'dijemput', 'menuju_alamat'], true)) {
            throw new InvalidArgumentException('Hanya pesanan aktif yang dapat ditandai gagal.');
        }

        $orderId = (int)$ord['id'];
        $pdo->prepare("UPDATE orders SET status = 'gagal', eta_text = 'Pengiriman gagal' WHERE id = ?")
            ->execute([$orderId]);
        $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')
            ->execute([(int)$ord['qty'], (int)$ord['product_id']]);
        $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)')
            ->execute([$orderId, 'Pengiriman gagal', $alasanBersih]);

        // Bebaskan status kurir jika tidak punya tugas aktif lain
        if ($ord['courier_id'] !== null) {
            $cid = (int)$ord['courier_id'];
            $rem = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE courier_id = ? AND status IN ('menunggu','dijemput','menuju_alamat')");
            $rem->execute([$cid]);
            if ((int)$rem->fetchColumn() === 0) {
                $pdo->prepare("UPDATE couriers SET status = 'tersedia' WHERE id = ? AND is_online = 1")->execute([$cid]);
            }
        }

        $pdo->commit();

        $list = sendin_repo_get_orders($pdo, null, null, $orderId);
        return $list[0] ?? ['resi' => $resi, 'status' => 'Gagal'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function sendin_repo_toggle_courier_online(PDO $pdo, int $courierId): bool {
    $stmt = $pdo->prepare('SELECT is_online FROM couriers WHERE id = ? LIMIT 1');
    $stmt->execute([$courierId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Data kurir tidak ditemukan.');
    }
    $nextOnline = ((int)$row['is_online'] === 1) ? 0 : 1;
    $nextStatus = $nextOnline === 1 ? 'tersedia' : 'nonaktif';

    if ($nextOnline === 1) {
        $act = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE courier_id = ? AND status IN ('dijemput','menuju_alamat')");
        $act->execute([$courierId]);
        if ((int)$act->fetchColumn() > 0) {
            $nextStatus = 'mengantar';
        }
    }

    $pdo->prepare('UPDATE couriers SET is_online = ?, status = ? WHERE id = ?')->execute([$nextOnline, $nextStatus, $courierId]);
    return ($nextOnline === 1);
}

function sendin_repo_save_tariff(PDO $pdo, int $baseFee, int $perKmFee, int $perKgFee): array {
    $baseFee = max(0, $baseFee);
    $perKmFee = max(0, $perKmFee);
    $perKgFee = max(0, $perKgFee);

    $existing = $pdo->query('SELECT id FROM tariff_rules ORDER BY id ASC LIMIT 1')->fetch();
    if ($existing) {
        $pdo->prepare('UPDATE tariff_rules SET base_fee = ?, per_km_fee = ?, per_kg_fee = ? WHERE id = ?')
            ->execute([$baseFee, $perKmFee, $perKgFee, (int)$existing['id']]);
    } else {
        $pdo->prepare('INSERT INTO tariff_rules (base_fee, per_km_fee, per_kg_fee) VALUES (?, ?, ?)')
            ->execute([$baseFee, $perKmFee, $perKgFee]);
    }
    return sendin_repo_get_tariff($pdo);
}

function sendin_repo_save_courier(PDO $pdo, array $data): array {
    $id = !empty($data['id']) ? (int)$data['id'] : null;
    $name = trim((string)($data['name'] ?? ''));
    $vehicleRaw = trim((string)($data['vehicle'] ?? ''));
    $capRaw = (string)($data['capacity'] ?? '20');
    $area = trim((string)($data['area'] ?? 'Sleman'));
    $statusDb = sendin_courier_status_to_db((string)($data['status'] ?? 'tersedia'));
    $isOnline = ($statusDb === 'nonaktif') ? 0 : 1;

    if ($name === '' || $vehicleRaw === '') {
        throw new InvalidArgumentException('Nama kurir dan kendaraan wajib diisi.');
    }

    // "Honda Beat • AB 1234 CD" dipecah menjadi nama kendaraan dan plat nomor
    $parts = preg_split('/\s*[•|\-]\s*/u', $vehicleRaw, 2);
    $vehicleName = trim($parts[0] ?? $vehicleRaw);
    $plateNumber = trim($parts[1] ?? '') ?: 'AB ' . random_int(1000, 9999) . ' XY';
    $capacityKg = (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', $capRaw));
    $capacityKg = max(5.0, $capacityKg ?: 20.0);

    $pdo->beginTransaction();
    try {
        if ($id) {
            $cStmt = $pdo->prepare('SELECT user_id FROM couriers WHERE id = ?');
            $cStmt->execute([$id]);
            $row = $cStmt->fetch();
            if (!$row) throw new RuntimeException('Kurir tidak ditemukan.');

            $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, (int)$row['user_id']]);
            $pdo->prepare(
                'UPDATE couriers SET vehicle_name = ?, plate_number = ?, capacity_kg = ?, area = ?, is_online = ?, status = ? WHERE id = ?'
            )->execute([$vehicleName, $plateNumber, $capacityKg, $area, $isOnline, $statusDb, $id]);
        } else {
            $slug = trim((string)preg_replace('/[^a-z0-9]+/i', '.', strtolower($name)), '.');
            $email = ($slug !== '' ? $slug : 'kurir') . '.' . random_int(100, 999) . '@sendin.id';

            $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'kurir')")
                ->execute([$name, $email, password_hash('demo123', PASSWORD_BCRYPT), '0812-' . random_int(1000, 9999) . '-' . random_int(1000, 9999)]);
            $userId = (int)$pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO couriers (user_id, vehicle_name, plate_number, capacity_kg, area, lat, lng, is_online, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$userId, $vehicleName, $plateNumber, $capacityKg, $area, -7.7720, 110.3760, $isOnline, $statusDb]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return sendin_repo_get_couriers($pdo);
}

function sendin_repo_cycle_courier_status(PDO $pdo, int $courierId): array {
    $stmt = $pdo->prepare('SELECT c.id, c.status, u.name FROM couriers c INNER JOIN users u ON u.id = c.user_id WHERE c.id = ?');
    $stmt->execute([$courierId]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('Kurir tidak ditemukan.');

    $cycle = ['tersedia', 'mengantar', 'nonaktif'];
    $idx = array_search($row['status'], $cycle, true);
    $nextDb = $cycle[($idx === false ? 0 : ($idx + 1) % count($cycle))];

    $pdo->prepare('UPDATE couriers SET status = ?, is_online = ? WHERE id = ?')
        ->execute([$nextDb, $nextDb === 'nonaktif' ? 0 : 1, $courierId]);

    return ['id' => $courierId, 'name' => $row['name'], 'status' => sendin_courier_status_to_ui($nextDb)];
}

function sendin_repo_save_product(PDO $pdo, array $data): array {
    $id = !empty($data['id']) ? (int)$data['id'] : null;
    $name = trim((string)($data['name'] ?? ''));
    $category = trim((string)($data['category'] ?? 'Kuliner'));
    $price = max(0, (int)($data['price'] ?? 0));
    $weight = max(50, (int)($data['weight_gram'] ?? $data['weight_grams'] ?? 250));
    $stock = max(0, (int)($data['stock'] ?? 10));
    $rawImage = trim((string)($data['image'] ?? ''));
    if (str_starts_with($rawImage, '/uploads/produk/') || str_starts_with($rawImage, 'uploads/produk/')) {
        $image = '/uploads/produk/' . basename($rawImage);
    } else {
        $image = basename($rawImage) ?: 'kopi-robusta.jpeg';
    }
    $desc = trim((string)($data['description'] ?? ''));

    if ($name === '' || $price <= 0) {
        throw new InvalidArgumentException('Nama produk dan harga wajib diisi dengan benar.');
    }

    if ($id) {
        $pdo->prepare(
            'UPDATE products SET name = ?, category = ?, price = ?, weight_grams = ?, stock = ?, image_file = ?, description = ? WHERE id = ?'
        )->execute([$name, $category, $price, $weight, $stock, $image, $desc, $id]);
    } else {
        $pdo->prepare(
            'INSERT INTO products (store_name, store_address, store_lat, store_lng, category, name, description, price, weight_grams, stock, rating, image_file, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        )->execute([
            'UMKM Mitra SendIn', 'Jl. Kaliurang Km 5, Sleman', -7.7525, 110.3822,
            $category, $name, $desc, $price, $weight, $stock, 4.9, $image,
        ]);
    }
    return sendin_repo_get_products($pdo, false);
}

function sendin_repo_toggle_product(PDO $pdo, int $productId): array {
    $stmt = $pdo->prepare('SELECT id, name, is_active FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('Produk tidak ditemukan.');

    $next = ((int)$row['is_active'] === 1) ? 0 : 1;
    $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?')->execute([$next, $productId]);

    return ['id' => $productId, 'name' => $row['name'], 'active' => ($next === 1)];
}

function sendin_repo_delete_product(PDO $pdo, int $productId): array {
    $chk = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE product_id = ?');
    $chk->execute([$productId]);
    if ((int)$chk->fetchColumn() > 0) {
        // Produk yang punya riwayat pesanan hanya di-Draft agar data resi tetap utuh
        $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$productId]);
        return [
            'archived' => true,
            'message'  => 'Produk memiliki riwayat pesanan, sehingga otomatis dinonaktifkan (Draft) agar data resi tetap utuh.',
            'products' => sendin_repo_get_products($pdo, false),
        ];
    }

    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
    return [
        'archived' => false,
        'message'  => 'Produk berhasil dihapus dari database.',
        'products' => sendin_repo_get_products($pdo, false),
    ];
}

/**
 * Daftar seluruh akun terdaftar untuk halaman Moderasi Akun Admin.
 * Kolom password_hash tidak pernah diseleksi agar aman dan tidak bocor ke response JSON.
 */
function sendin_repo_get_users_moderation(PDO $pdo): array {
    $sql = 'SELECT u.id, u.name, u.email, u.phone, u.role, u.created_at,
                   c.vehicle_name, c.plate_number, c.area
            FROM users u
            LEFT JOIN couriers c ON c.user_id = u.id
            ORDER BY u.created_at DESC, u.id ASC';
    $rows = $pdo->query($sql)->fetchAll();

    $summary = ['total' => 0, 'pembeli' => 0, 'kurir' => 0, 'admin' => 0];
    $users = [];

    foreach ($rows as $r) {
        $role = (string)$r['role'];
        $summary['total']++;
        if (isset($summary[$role])) {
            $summary[$role]++;
        }

        $extra = '';
        if ($role === 'kurir' && !empty($r['vehicle_name'])) {
            $extra = trim($r['vehicle_name'] . ' • ' . ($r['plate_number'] ?? ''))
                . (!empty($r['area']) ? ' (' . $r['area'] . ')' : '');
        }

        $ts = !empty($r['created_at']) ? strtotime((string)$r['created_at']) : false;
        $registeredText = $ts
            ? date('d', $ts) . ' ' . sendin_bulan_id((int)date('n', $ts)) . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts) . ' WIB'
            : '—';

        $users[] = [
            'id'             => (int)$r['id'],
            'name'           => (string)$r['name'],
            'email'          => (string)$r['email'],
            'phone'          => (string)($r['phone'] ?? ''),
            'role'           => $role,
            'roleLabel'      => match ($role) {
                'admin'   => 'Admin UMKM',
                'kurir'   => 'Kurir Mitra',
                default   => 'Pembeli',
            },
            'extraInfo'      => $extra,
            'createdAt'      => (string)($r['created_at'] ?? ''),
            'registeredText' => $registeredText,
        ];
    }

    return [
        'summary' => $summary,
        'users'   => $users,
    ];
}

/** Ubah peran (role) akun oleh admin. Admin tidak boleh mengubah perannya sendiri. */
function sendin_repo_update_user_role(PDO $pdo, int $targetId, string $newRole, int $adminId): array {
    $newRole = strtolower(trim($newRole));
    if (!in_array($newRole, ['pembeli', 'kurir', 'admin'], true)) {
        throw new InvalidArgumentException('Peran akun tidak valid.');
    }
    if ($targetId <= 0) {
        throw new InvalidArgumentException('ID akun tidak valid.');
    }
    if ($targetId === $adminId) {
        throw new InvalidArgumentException('Anda tidak dapat mengubah peran akun yang sedang digunakan.');
    }

    $chk = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
    $chk->execute([$targetId]);
    if (!$chk->fetch()) {
        throw new RuntimeException('Akun pengguna tidak ditemukan.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, $targetId]);

        // Jika dijadikan kurir dan belum punya data armada, buatkan baris dasar di tabel couriers
        if ($newRole === 'kurir') {
            $cStmt = $pdo->prepare('SELECT id FROM couriers WHERE user_id = ? LIMIT 1');
            $cStmt->execute([$targetId]);
            if (!$cStmt->fetch()) {
                $plate = 'AB ' . random_int(1000, 9999) . ' XY';
                $pdo->prepare(
                    "INSERT INTO couriers (user_id, vehicle_name, plate_number, capacity_kg, area, lat, lng, is_online, status)
                     VALUES (?, 'Motor Matic', ?, 20, 'Sleman', -7.7720, 110.3760, 1, 'tersedia')"
                )->execute([$targetId, $plate]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return sendin_repo_get_users_moderation($pdo);
}

/** Hapus akun oleh admin (hanya jika tidak sedang dipakai dan belum punya riwayat pesanan). */
function sendin_repo_delete_user(PDO $pdo, int $targetId, int $adminId): array {
    if ($targetId <= 0) {
        throw new InvalidArgumentException('ID akun tidak valid.');
    }
    if ($targetId === $adminId) {
        throw new InvalidArgumentException('Anda tidak dapat menghapus akun yang sedang digunakan.');
    }

    $chk = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
    $chk->execute([$targetId]);
    if (!$chk->fetch()) {
        throw new RuntimeException('Akun pengguna tidak ditemukan.');
    }

    // Cek riwayat pesanan sebagai pembeli
    $oBuyer = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE buyer_id = ?');
    $oBuyer->execute([$targetId]);
    if ((int)$oBuyer->fetchColumn() > 0) {
        throw new RuntimeException('Akun memiliki riwayat pesanan sehingga tidak bisa dihapus.');
    }

    // Cek riwayat pengantaran sebagai kurir
    $oKurir = $pdo->prepare(
        'SELECT COUNT(*) FROM orders o INNER JOIN couriers c ON c.id = o.courier_id WHERE c.user_id = ?'
    );
    $oKurir->execute([$targetId]);
    if ((int)$oKurir->fetchColumn() > 0) {
        throw new RuntimeException('Akun kurir ini memiliki riwayat pengantaran sehingga tidak bisa dihapus.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM couriers WHERE user_id = ?')->execute([$targetId]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return sendin_repo_get_users_moderation($pdo);
}
