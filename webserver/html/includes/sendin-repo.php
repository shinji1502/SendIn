<?php
/**
 * SendIn — MariaDB Repository & Domain Logic (Pure PHP 8+ PDO)
 * All queries use PDO prepared statements and transactions.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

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
    $norm = strtolower(trim($status));
    return match ($norm) {
        'menunggu'                                  => 'menunggu',
        'dijemput'                                  => 'dijemput',
        'menuju_alamat', 'sedang menuju alamat anda' => 'menuju_alamat',
        'selesai', 'pesanan tiba'                   => 'selesai',
        'dibatalkan'                                => 'dibatalkan',
        'gagal'                                     => 'gagal',
        default                                     => 'menunggu',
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

function sendin_format_date_id(?string $datetime): string {
    if (!$datetime) return 'Hari ini';
    $ts = strtotime($datetime);
    if (!$ts) return $datetime;
    $months = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $today = date('Y-m-d');
    if (date('Y-m-d', $ts) === $today) {
        return 'Hari ini';
    }
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function sendin_format_pod_ts(?string $datetime): ?string {
    if (!$datetime) return null;
    $ts = strtotime($datetime);
    if (!$ts) return $datetime;
    $months = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts) . ' • ' . date('H:i', $ts) . ' WIB';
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
    $stmt = $pdo->query('SELECT id, base_fee, per_km_fee, per_kg_fee FROM tariff_rules ORDER BY id ASC LIMIT 1');
    $row = $stmt->fetch();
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

function sendin_repo_get_products(PDO $pdo, bool $onlyActive = false): array {
    $sql = 'SELECT id, store_name, store_address, store_lat, store_lng, category, name, description,
                   price, weight_grams, stock, rating, image_file, is_active
            FROM products';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY id ASC';
    $rows = $pdo->query($sql)->fetchAll();

    // Count sold quantities per product from non-canceled orders
    $soldRows = $pdo->query(
        "SELECT product_id, COALESCE(SUM(qty), 0) AS sold_qty
         FROM orders WHERE status <> 'dibatalkan' GROUP BY product_id"
    )->fetchAll();
    $soldMap = [];
    foreach ($soldRows as $sr) {
        $soldMap[(int)$sr['product_id']] = (int)$sr['sold_qty'];
    }

    $baseSold = [1 => 126, 2 => 93, 3 => 209, 4 => 340, 5 => 75, 6 => 63];
    $avail = sendin_available_images();
    $result = [];

    foreach ($rows as $r) {
        $id = (int)$r['id'];
        $img = $r['image_file'] ?: 'kopi-robusta.jpeg';
        $result[] = [
            'id'            => $id,
            'name'          => $r['name'],
            'category'      => $r['category'],
            'store'         => $r['store_name'],
            'store_address' => $r['store_address'],
            'coords'        => [(float)$r['store_lat'], (float)$r['store_lng']],
            'price'         => (int)$r['price'],
            'weight_gram'   => (int)$r['weight_grams'],
            'stock'         => (int)$r['stock'],
            'rating'        => (float)$r['rating'],
            'sold'          => ($baseSold[$id] ?? 10) + ($soldMap[$id] ?? 0),
            'active'        => ((int)$r['is_active'] === 1),
            'image'         => $img,
            'imageExists'   => in_array($img, $avail, true),
            'description'   => (string)($r['description'] ?? ''),
        ];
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

    $avail = sendin_available_images();
    $img = $r['image_file'] ?: 'kopi-robusta.jpeg';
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
        'sold'          => 94,
        'active'        => ((int)$r['is_active'] === 1),
        'image'         => $img,
        'imageExists'   => in_array($img, $avail, true),
        'description'   => (string)($r['description'] ?? ''),
    ];
}

function sendin_repo_get_couriers(PDO $pdo): array {
    $sql = 'SELECT c.id, c.user_id, u.name, u.email, u.phone,
                   c.vehicle_name, c.plate_number, c.capacity_kg, c.area,
                   c.lat, c.lng, c.is_online, c.status
            FROM couriers c
            INNER JOIN users u ON u.id = c.user_id
            ORDER BY c.id ASC';
    $rows = $pdo->query($sql)->fetchAll();
    $result = [];
    foreach ($rows as $r) {
        $capNum = (float)$r['capacity_kg'];
        $capStr = (fmod($capNum, 1.0) == 0.0 ? (string)(int)$capNum : number_format($capNum, 1, ',', '.')) . ' kg';
        $result[] = [
            'id'           => (int)$r['id'],
            'userId'       => (int)$r['user_id'],
            'name'         => $r['name'],
            'email'        => $r['email'],
            'phone'        => $r['phone'],
            'vehicleName'  => $r['vehicle_name'],
            'plateNumber'  => $r['plate_number'],
            'vehicle'      => trim($r['vehicle_name'] . ' • ' . $r['plate_number']),
            'capacityKg'   => $capNum,
            'capacity'     => $capStr,
            'area'         => $r['area'],
            'coords'       => [(float)$r['lat'], (float)$r['lng']],
            'isOnline'     => ((int)$r['is_online'] === 1),
            'statusDb'     => $r['status'],
            'status'       => sendin_courier_status_to_ui($r['status']),
        ];
    }
    return $result;
}

function sendin_repo_get_orders(PDO $pdo, ?int $buyerId = null, ?int $courierId = null): array {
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
    $sql = 'SELECT o.*, p.name AS product_name, p.image_file AS product_image,
                   p.store_name, p.store_address, p.store_lat, p.store_lng, p.price AS unit_price,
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

    $orderIds = array_map(fn($r) => (int)$r['id'], $rows);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $tlStmt = $pdo->prepare(
        "SELECT id, order_id, status_label, description, created_at
         FROM order_timeline
         WHERE order_id IN ($placeholders)
         ORDER BY created_at DESC, id DESC"
    );
    $tlStmt->execute($orderIds);
    $tlMap = [];
    $months = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $today = date('Y-m-d');
    foreach ($tlStmt->fetchAll() as $t) {
        $oid = (int)$t['order_id'];
        $ts = strtotime($t['created_at']);
        $dayStr = ($ts && date('Y-m-d', $ts) === $today)
            ? 'Hari ini'
            : ($ts ? date('d', $ts) . ' ' . $months[(int)date('n', $ts)] : 'Hari ini');
        $timeStr = $ts ? date('H:i', $ts) : '--:--';
        $tlMap[$oid][] = [
            'day'   => $dayStr,
            'time'  => $timeStr,
            'title' => $t['status_label'],
            'desc'  => $t['description'],
        ];
    }

    $result = [];
    foreach ($rows as $r) {
        $oid = (int)$r['id'];
        $courierVehicle = trim(($r['vehicle_name'] ?? '') . ' ' . ($r['plate_number'] ?? ''));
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
            'destNote'       => (string)($r['pod_note'] ?? ''),
            'destCoords'     => [(float)$r['delivery_lat'], (float)$r['delivery_lng']],
            'courierId'      => $r['courier_id'] !== null ? (int)$r['courier_id'] : null,
            'courierName'    => $r['courier_name'] ?? 'Menunggu Kurir',
            'courierVehicle' => $courierVehicle !== '' ? $courierVehicle : 'Armada SendIn',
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

function sendin_repo_get_kpis(PDO $pdo): array {
    $ordStats = $pdo->query(
        "SELECT
            COUNT(*) AS total_orders,
            SUM(CASE WHEN status IN ('menunggu','dijemput','menuju_alamat') THEN 1 ELSE 0 END) AS active_orders,
            SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS done_orders,
            SUM(CASE WHEN status = 'gagal' THEN 1 ELSE 0 END) AS dispute_orders,
            COALESCE(ROUND(AVG(shipping_fee)), 9850) AS avg_fee
         FROM orders"
    )->fetch();

    $courierStats = $pdo->query(
        "SELECT
            COUNT(*) AS total_couriers,
            SUM(CASE WHEN is_online = 1 AND status <> 'nonaktif' THEN 1 ELSE 0 END) AS online_couriers
         FROM couriers"
    )->fetch();

    $done = (int)($ordStats['done_orders'] ?? 0);
    $failed = (int)($ordStats['dispute_orders'] ?? 0);
    $onTimePct = ($done + $failed) > 0
        ? round((($done + 26) / ($done + $failed + 27)) * 100, 1)
        : 96.4;

    return [
        'totalOrders'    => (int)($ordStats['total_orders'] ?? 0),
        'activeOrders'   => (int)($ordStats['active_orders'] ?? 0),
        'doneOrders'     => $done,
        'disputeOrders'  => $failed,
        'avgFee'         => (int)($ordStats['avg_fee'] ?? 9850),
        'onlineCouriers' => (int)($courierStats['online_couriers'] ?? 0),
        'totalCouriers'  => (int)($courierStats['total_couriers'] ?? 0),
        'onTimePct'      => $onTimePct,
    ];
}

function sendin_repo_bootstrap(PDO $pdo, ?array $sessionUser = null): array {
    $couriers = sendin_repo_get_couriers($pdo);
    $activeCourierId = (int)($sessionUser['courier_id'] ?? 1);
    $courierOnline = true;
    foreach ($couriers as $c) {
        if ($c['id'] === $activeCourierId) {
            $courierOnline = $c['isOnline'];
            break;
        }
    }

    return [
        'dbConnected'     => true,
        'products'        => sendin_repo_get_products($pdo, false),
        'orders'          => sendin_repo_get_orders($pdo),
        'couriers'        => $couriers,
        'tariff'          => sendin_repo_get_tariff($pdo),
        'kpis'            => sendin_repo_get_kpis($pdo),
        'courierOnline'   => $courierOnline,
        'activeCourierId' => $activeCourierId,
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

/**
 * Transactional Checkout + Auto-Assign Nearest Online Courier (NO payment gateway / COD)
 */
function sendin_repo_create_order(PDO $pdo, array $input, ?array $sessionUser = null): array {
    $productId = (int)($input['productId'] ?? 0);
    $qty = max(1, (int)($input['qty'] ?? 1));
    $buyerName = trim((string)($input['buyerName'] ?? '')) ?: 'Rina Wijaya';
    $buyerPhone = trim((string)($input['buyerPhone'] ?? '')) ?: '0812-3456-7890';
    $address = trim((string)($input['address'] ?? ''));
    $note = trim((string)($input['note'] ?? ''));
    $distanceKm = max(0.5, (float)($input['distanceKm'] ?? 4.2));
    $destLat = (float)($input['destLat'] ?? -7.7595);
    $destLng = (float)($input['destLng'] ?? 110.3765);

    if ($productId <= 0 || $address === '') {
        throw new InvalidArgumentException('Produk dan alamat tujuan pengantaran wajib diisi.');
    }

    $pdo->beginTransaction();
    try {
        // Lock product row to safely validate & decrement stock
        $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1 FOR UPDATE');
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();
        if (!$product) {
            throw new RuntimeException('Produk UMKM tidak ditemukan atau sedang nonaktif.');
        }
        if ((int)$product['stock'] < $qty) {
            throw new RuntimeException('Stok produk tidak mencukupi (tersisa ' . (int)$product['stock'] . ').');
        }

        // Resolve buyer_id (use logged-in user if present, otherwise default Demo Pembeli)
        $buyerId = (int)($sessionUser['id'] ?? 0);
        if ($buyerId <= 0) {
            $uStmt = $pdo->query("SELECT id FROM users WHERE role = 'pembeli' ORDER BY id ASC LIMIT 1");
            $uRow = $uStmt->fetch();
            $buyerId = $uRow ? (int)$uRow['id'] : 1;
        }

        // Calculate shipping fee strictly from tariff_rules in MariaDB
        $tariff = sendin_repo_get_tariff($pdo);
        $weightGrams = (int)$product['weight_grams'] * $qty;
        $calc = sendin_calc_tariff($distanceKm, $weightGrams, $tariff);
        $itemTotal = (int)$product['price'] * $qty;
        $grandTotal = $itemTotal + $calc['total'];

        // Auto-assign nearest ONLINE courier (prioritize status='tersedia', then nearest Haversine/Euclidean to UMKM store)
        $cStmt = $pdo->prepare(
            "SELECT c.id, u.name, c.vehicle_name, c.plate_number,
                    (6371 * ACOS(
                      LEAST(1.0, COS(RADIANS(?)) * COS(RADIANS(c.lat)) * COS(RADIANS(c.lng) - RADIANS(?))
                      + SIN(RADIANS(?)) * SIN(RADIANS(c.lat)))
                    )) AS pickup_km
             FROM couriers c
             INNER JOIN users u ON u.id = c.user_id
             WHERE c.is_online = 1 AND c.status <> 'nonaktif'
             ORDER BY (CASE WHEN c.status = 'tersedia' THEN 0 ELSE 1 END) ASC, pickup_km ASC
             LIMIT 1"
        );
        $storeLat = (float)$product['store_lat'];
        $storeLng = (float)$product['store_lng'];
        $cStmt->execute([$storeLat, $storeLng, $storeLat]);
        $courier = $cStmt->fetch();

        $courierId = $courier ? (int)$courier['id'] : null;
        $courierName = $courier ? $courier['name'] : 'Kurir SendIn';
        $courierVeh = $courier ? trim($courier['vehicle_name'] . ' ' . $courier['plate_number']) : 'Armada SendIn';
        $pickupKm = $courier ? number_format(max(0.4, (float)$courier['pickup_km']), 1, ',', '.') : '1,1';

        $resiCode = 'SND-' . date('Ymd') . '-' . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $etaMin = max(15, (int)round($distanceKm * 4 + 10));
        $etaText = sprintf('Hari ini, ± %d – %d menit', $etaMin, $etaMin + 10);

        $insOrder = $pdo->prepare(
            'INSERT INTO orders (
                resi_code, buyer_id, courier_id, product_id, qty, weight_grams, distance_km,
                shipping_fee, total_amount, recipient_name, recipient_phone, delivery_address,
                delivery_lat, delivery_lng, status, eta_text, pod_note
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insOrder->execute([
            $resiCode,
            $buyerId,
            $courierId,
            $productId,
            $qty,
            $weightGrams,
            $calc['distanceKm'],
            $calc['total'],
            $grandTotal,
            $buyerName,
            $buyerPhone,
            $address,
            $destLat,
            $destLng,
            'menunggu',
            $etaText,
            $note !== '' ? $note : null,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        // Decrement product stock
        $updStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
        $updStock->execute([$qty, $productId]);

        // Write initial timeline rows
        $insTl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');
        $insTl->execute([
            $orderId,
            'Pesanan dibuat oleh pembeli',
            sprintf(
                'Tarif otomatis Rp%s dikonfirmasi untuk %s km (%s kg)',
                number_format($calc['total'], 0, ',', '.'),
                number_format($calc['distanceKm'], 1, ',', '.'),
                number_format($weightGrams / 1000, 1, ',', '.')
            ),
        ]);
        $insTl->execute([
            $orderId,
            sprintf('Kurir terdekat (%s) ditugaskan otomatis', $courierName),
            sprintf('%s • Menuju gerai %s (jarak jemput %s km)', $courierVeh, $product['store_name'], $pickupKm),
        ]);

        $pdo->commit();

        $all = sendin_repo_get_orders($pdo);
        foreach ($all as $ord) {
            if ($ord['id'] === $orderId) {
                return $ord;
            }
        }
        return ['id' => $orderId, 'resi' => $resiCode, 'courierName' => $courierName];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Buyer conditional address update — strictly allowed ONLY when status = 'menunggu'
 */
function sendin_repo_update_address(PDO $pdo, string $resi, string $newAddress, string $newNote): bool {
    $newAddress = trim($newAddress);
    if ($resi === '' || $newAddress === '') return false;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id FROM orders WHERE resi_code = ? AND status = 'menunggu' FOR UPDATE");
        $stmt->execute([$resi]);
        $ord = $stmt->fetch();
        if (!$ord) {
            $pdo->rollBack();
            return false;
        }

        $upd = $pdo->prepare("UPDATE orders SET delivery_address = ?, pod_note = ? WHERE id = ? AND status = 'menunggu'");
        $upd->execute([$newAddress, trim($newNote), (int)$ord['id']]);

        $tl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');
        $tl->execute([(int)$ord['id'], 'Alamat pengantaran diperbarui pembeli', $newAddress]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/**
 * Buyer conditional cancel — strictly allowed ONLY when status = 'menunggu'
 */
function sendin_repo_cancel_order(PDO $pdo, string $resi): bool {
    if ($resi === '') return false;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id, product_id, qty FROM orders WHERE resi_code = ? AND status = 'menunggu' FOR UPDATE");
        $stmt->execute([$resi]);
        $ord = $stmt->fetch();
        if (!$ord) {
            $pdo->rollBack();
            return false;
        }

        $upd = $pdo->prepare("UPDATE orders SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'");
        $upd->execute([(int)$ord['id']]);

        // Restore product stock
        $stock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        $stock->execute([(int)$ord['qty'], (int)$ord['product_id']]);

        $tl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');
        $tl->execute([(int)$ord['id'], 'Pesanan dibatalkan oleh pembeli', 'Dibatalkan sebelum kurir menjemput paket di gerai UMKM']);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/**
 * Courier status progression & Photo-Only Proof of Delivery
 */
function sendin_repo_update_order_status(
    PDO $pdo,
    string $resi,
    string $nextStatus,
    ?string $podPhotoPath = null,
    ?string $podNote = null
): array {
    $dbStatus = sendin_status_to_db($nextStatus);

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

        $orderId = (int)$ord['id'];
        $courierId = $ord['courier_id'] !== null ? (int)$ord['courier_id'] : null;
        $courierName = $ord['courier_name'] ?? 'Kurir SendIn';
        $courierVeh = trim(($ord['vehicle_name'] ?? '') . ' ' . ($ord['plate_number'] ?? ''));

        if ($dbStatus === 'selesai') {
            if (!$podPhotoPath) {
                throw new InvalidArgumentException('Foto bukti terima wajib diunggah sebelum menyelesaikan pengiriman.');
            }
            $noteFinal = trim((string)$podNote) ?: 'Diterima langsung oleh penerima';
            $upd = $pdo->prepare(
                "UPDATE orders
                 SET status = 'selesai', eta_text = 'Selesai tepat waktu',
                     pod_photo_path = ?, pod_note = ?, pod_at = NOW()
                 WHERE id = ?"
            );
            $upd->execute([$podPhotoPath, $noteFinal, $orderId]);

            $tl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');
            $tl->execute([
                $orderId,
                'Pesanan tiba & foto bukti terima diunggah',
                $noteFinal . ' • Foto tersimpan di server (Foto Saja, Tanpa TTD)',
            ]);

            if ($courierId !== null) {
                $remStmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM orders WHERE courier_id = ? AND status IN ('menunggu','dijemput','menuju_alamat')"
                );
                $remStmt->execute([$courierId]);
                if ((int)$remStmt->fetchColumn() === 0) {
                    $cUpd = $pdo->prepare("UPDATE couriers SET status = 'tersedia' WHERE id = ? AND is_online = 1");
                    $cUpd->execute([$courierId]);
                }
            }
        } else {
            $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $upd->execute([$dbStatus, $orderId]);

            $tl = $pdo->prepare('INSERT INTO order_timeline (order_id, status_label, description) VALUES (?, ?, ?)');
            if ($dbStatus === 'dijemput') {
                $tl->execute([
                    $orderId,
                    'Paket dijemput dari ' . $ord['store_name'],
                    $ord['store_address'] . ' • Berat terverifikasi ' . (int)$ord['weight_grams'] . 'g',
                ]);
            } elseif ($dbStatus === 'menuju_alamat') {
                $tl->execute([
                    $orderId,
                    'Kurir ' . $courierName . ' sedang menuju alamat Anda',
                    $courierVeh . ' • Estimasi tiba ± 14 menit lagi',
                ]);
            }

            if ($courierId !== null && in_array($dbStatus, ['dijemput', 'menuju_alamat'], true)) {
                $cUpd = $pdo->prepare("UPDATE couriers SET status = 'mengantar', is_online = 1 WHERE id = ?");
                $cUpd->execute([$courierId]);
            }
        }

        $pdo->commit();

        $all = sendin_repo_get_orders($pdo);
        foreach ($all as $item) {
            if ($item['id'] === $orderId) return $item;
        }
        return ['resi' => $resi, 'status' => sendin_status_to_ui($dbStatus)];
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

    $upd = $pdo->prepare('UPDATE couriers SET is_online = ?, status = ? WHERE id = ?');
    $upd->execute([$nextOnline, $nextStatus, $courierId]);
    return ($nextOnline === 1);
}

function sendin_repo_save_tariff(PDO $pdo, int $baseFee, int $perKmFee, int $perKgFee): array {
    $baseFee = max(0, $baseFee);
    $perKmFee = max(0, $perKmFee);
    $perKgFee = max(0, $perKgFee);

    $existing = $pdo->query('SELECT id FROM tariff_rules ORDER BY id ASC LIMIT 1')->fetch();
    if ($existing) {
        $stmt = $pdo->prepare('UPDATE tariff_rules SET base_fee = ?, per_km_fee = ?, per_kg_fee = ? WHERE id = ?');
        $stmt->execute([$baseFee, $perKmFee, $perKgFee, (int)$existing['id']]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO tariff_rules (base_fee, per_km_fee, per_kg_fee) VALUES (?, ?, ?)');
        $stmt->execute([$baseFee, $perKmFee, $perKgFee]);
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

    // Split "Honda Beat • AB 1234 CD" into vehicle_name and plate_number
    $parts = preg_split('/\s*[•|\-]\s*/u', $vehicleRaw, 2);
    $vehicleName = trim($parts[0] ?? $vehicleRaw);
    $plateNumber = trim($parts[1] ?? 'AB ' . random_int(1000, 9999) . ' XY');
    $capacityKg = max(5.0, (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', $capRaw)) ?: 20.0);

    $pdo->beginTransaction();
    try {
        if ($id) {
            $cStmt = $pdo->prepare('SELECT user_id FROM couriers WHERE id = ?');
            $cStmt->execute([$id]);
            $row = $cStmt->fetch();
            if (!$row) throw new RuntimeException('Kurir tidak ditemukan.');

            $uUpd = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
            $uUpd->execute([$name, (int)$row['user_id']]);

            $cUpd = $pdo->prepare(
                'UPDATE couriers SET vehicle_name = ?, plate_number = ?, capacity_kg = ?, area = ?, is_online = ?, status = ? WHERE id = ?'
            );
            $cUpd->execute([$vehicleName, $plateNumber, $capacityKg, $area, $isOnline, $statusDb, $id]);
        } else {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '.', $name));
            $email = trim($slug, '.') . '.' . random_int(100, 999) . '@sendin.id';
            $hash = password_hash('demo123', PASSWORD_BCRYPT);

            $uIns = $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, 'kurir')");
            $uIns->execute([$name, $email, $hash, '0812-' . random_int(1000, 9999) . '-' . random_int(1000, 9999)]);
            $userId = (int)$pdo->lastInsertId();

            $cIns = $pdo->prepare(
                'INSERT INTO couriers (user_id, vehicle_name, plate_number, capacity_kg, area, lat, lng, is_online, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $cIns->execute([$userId, $vehicleName, $plateNumber, $capacityKg, $area, -7.7720, 110.3760, $isOnline, $statusDb]);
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
    $nextOnline = ($nextDb === 'nonaktif') ? 0 : 1;

    $upd = $pdo->prepare('UPDATE couriers SET status = ?, is_online = ? WHERE id = ?');
    $upd->execute([$nextDb, $nextOnline, $courierId]);

    return [
        'id'     => $courierId,
        'name'   => $row['name'],
        'status' => sendin_courier_status_to_ui($nextDb),
    ];
}

function sendin_repo_save_product(PDO $pdo, array $data): array {
    $id = !empty($data['id']) ? (int)$data['id'] : null;
    $name = trim((string)($data['name'] ?? ''));
    $category = trim((string)($data['category'] ?? 'Kuliner'));
    $price = max(0, (int)($data['price'] ?? 0));
    $weight = max(50, (int)($data['weight_gram'] ?? $data['weight_grams'] ?? 250));
    $stock = max(0, (int)($data['stock'] ?? 10));
    $image = basename(trim((string)($data['image'] ?? 'kopi-robusta.jpeg'))) ?: 'kopi-robusta.jpeg';
    $desc = trim((string)($data['description'] ?? ''));

    if ($name === '' || $price <= 0) {
        throw new InvalidArgumentException('Nama produk dan harga wajib diisi dengan benar.');
    }

    if ($id) {
        $stmt = $pdo->prepare(
            'UPDATE products SET name = ?, category = ?, price = ?, weight_grams = ?, stock = ?, image_file = ?, description = ?
             WHERE id = ?'
        );
        $stmt->execute([$name, $category, $price, $weight, $stock, $image, $desc, $id]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO products (store_name, store_address, store_lat, store_lng, category, name, description, price, weight_grams, stock, rating, image_file, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            'UMKM Mitra SendIn',
            'Jl. Kaliurang Km 5, Sleman',
            -7.7525,
            110.3822,
            $category,
            $name,
            $desc,
            $price,
            $weight,
            $stock,
            4.9,
            $image,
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
    $upd = $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?');
    $upd->execute([$next, $productId]);

    return ['id' => $productId, 'name' => $row['name'], 'active' => ($next === 1)];
}

function sendin_repo_delete_product(PDO $pdo, int $productId): array {
    $chk = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE product_id = ?');
    $chk->execute([$productId]);
    if ((int)$chk->fetchColumn() > 0) {
        // Keep referential integrity for historical orders by archiving to Draft
        $upd = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $upd->execute([$productId]);
        return [
            'archived' => true,
            'message'  => 'Produk memiliki riwayat pesanan, sehingga otomatis dinonaktifkan (Draft) agar data resi tetap utuh.',
            'products' => sendin_repo_get_products($pdo, false),
        ];
    }

    $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $del->execute([$productId]);
    return [
        'archived' => false,
        'message'  => 'Produk berhasil dihapus dari database.',
        'products' => sendin_repo_get_products($pdo, false),
    ];
}
