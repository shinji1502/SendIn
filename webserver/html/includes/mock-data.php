<?php
/**
 * SendIn — Shared Session, Helpers & Mock Data (No DB connection yet)
 * Structured to mirror docs/erd/01_skema.sql so it can swap to MariaDB later.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sendin_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function sendin_format_rp(int|float $amount): string {
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function sendin_current_user(): ?array {
    return $_SESSION['sendin_user'] ?? null;
}

function sendin_render_logo(string $variant = 'light', string $height = '36px'): string {
    $isLight = ($variant === 'light');
    $src = $isLight ? '/assets/images/logo-light.png' : '/assets/images/logo-dark.png';
    $cls = $isLight ? 'brand-logo--light' : 'brand-logo--dark';
    $cubeFill = $isLight ? '#0F1115' : '#FFFFFF';
    return '<span class="brand-logo ' . $cls . '">'
        . '<span class="brand-logo__img-wrap" style="height:' . sendin_h($height) . ';">'
        . '<img src="' . $src . '" alt="SendIn" class="brand-logo__img" onerror="this.closest(\'.brand-logo\').classList.add(\'is-fallback\');">'
        . '</span>'
        . '<span class="brand-logo__fallback">'
        . '<svg width="26" height="26" viewBox="0 0 28 28" fill="none" aria-hidden="true">'
        . '<path d="M14 2L25 8.2V19.8L14 26L3 19.8V8.2L14 2Z" fill="' . $cubeFill . '"/>'
        . '<path d="M5 11.5L13.5 16L17.5 13.5L21 15.5L19.5 19.5L13.5 19.5L5 14.8V11.5Z" fill="#B8E62E"/>'
        . '</svg>'
        . '<span>SendIn</span>'
        . '</span>'
        . '</span>';
}

$SENDIN_MOCK_PRODUCTS = [
    [
        'id' => 1,
        'name' => 'Kopi Robusta Nusantara 250g',
        'category' => 'Kuliner',
        'store' => 'Kopi Raka',
        'store_address' => 'Jl. Jakal Km 9, Sleman',
        'coords' => [-7.7215, 110.3982],
        'price' => 45000,
        'weight_gram' => 300,
        'stock' => 24,
        'rating' => 4.9,
        'sold' => 128,
        'active' => true,
        'image' => 'kopi-robusta.jpg',
        'description' => 'Kopi robusta sangrai medium asli lereng Merapi, dikemas vakum 250g siap kirim cepat dari gerai UMKM.'
    ],
    [
        'id' => 2,
        'name' => 'Sepatu Batik Lokal',
        'category' => 'Fashion',
        'store' => 'Andi Footwear',
        'store_address' => 'Jl. Malioboro 40, Yogyakarta',
        'coords' => [-7.7926, 110.3658],
        'price' => 249000,
        'weight_gram' => 800,
        'stock' => 12,
        'rating' => 4.8,
        'sold' => 94,
        'active' => true,
        'image' => 'sepatu-batik.jpg',
        'description' => 'Sepatu kanvas motif batik vulkanisir buatan pengrajin lokal Yogyakarta. Sol karet anti-selip, insole empuk untuk aktivitas harian.'
    ],
    [
        'id' => 3,
        'name' => 'Tas Rajut Handmade Jogja',
        'category' => 'Kerajinan',
        'store' => 'Dewi Craft',
        'store_address' => 'Jl. Parangtritis 8, Bantul',
        'coords' => [-7.8265, 110.3652],
        'price' => 135000,
        'weight_gram' => 400,
        'stock' => 18,
        'rating' => 4.9,
        'sold' => 210,
        'active' => true,
        'image' => 'tas-rajut.jpg',
        'description' => 'Tas rajut tangan benang nilon premium karya pengrajin UMKM Bantul, kuat dan cocok untuk gaya kasual maupun santai.'
    ],
    [
        'id' => 4,
        'name' => 'Sambal Cumi Rumahan 200ml',
        'category' => 'Kuliner',
        'store' => 'Dapur Budi',
        'store_address' => 'Jl. Kaliurang Km 5, Sleman',
        'coords' => [-7.7525, 110.3822],
        'price' => 32000,
        'weight_gram' => 250,
        'stock' => 40,
        'rating' => 4.9,
        'sold' => 340,
        'active' => true,
        'image' => 'sambal-cumi.jpg',
        'description' => 'Sambal cumi asin rumahan pedas gurih dimasak segar setiap pagi tanpa pengawet, botol kaca segel rapat.'
    ],
    [
        'id' => 5,
        'name' => 'Outer Batik Casual',
        'category' => 'Fashion',
        'store' => 'Andi Batik',
        'store_address' => 'Jl. Malioboro 40, Yogyakarta',
        'coords' => [-7.7926, 110.3658],
        'price' => 175000,
        'weight_gram' => 350,
        'stock' => 9,
        'rating' => 4.8,
        'sold' => 76,
        'active' => true,
        'image' => 'outer-batik.jpg',
        'description' => 'Outer batik cap motif kontemporer berbahan katun primisima adem, nyaman dipakai kuliah maupun kerja.'
    ],
    [
        'id' => 6,
        'name' => 'Lilin Aromaterapi Kayu Manis',
        'category' => 'Rumah Tangga',
        'store' => 'Sari Home',
        'store_address' => 'Jl. Gejayan 12, Sleman',
        'coords' => [-7.7742, 110.3895],
        'price' => 58000,
        'weight_gram' => 300,
        'stock' => 15,
        'rating' => 4.7,
        'sold' => 63,
        'active' => true,
        'image' => 'lilin-aromaterapi.jpg',
        'description' => 'Lilin soy wax alami aroma kayu manis & vanila hangat, waktu bakar hingga 30 jam dalam jar keramik lokal.'
    ]
];

$SENDIN_MOCK_COURIERS = [
    ['id' => 1, 'name' => 'Budi Santoso', 'vehicle' => 'Honda Vario • AB 4123 XY', 'capacity' => '20 kg', 'area' => 'Sleman Selatan', 'status' => 'Mengantar'],
    ['id' => 2, 'name' => 'Joko Kurir', 'vehicle' => 'Motor Matic • AB 3180 KL', 'capacity' => '20 kg', 'area' => 'Sleman Utara', 'status' => 'Tersedia'],
    ['id' => 3, 'name' => 'Bagas Kurir', 'vehicle' => 'Motor Bebek • AB 2910 KD', 'capacity' => '25 kg', 'area' => 'Kota Yogyakarta', 'status' => 'Mengantar'],
    ['id' => 4, 'name' => 'Tono Kurir', 'vehicle' => 'Motor Box • AB 5512 MN', 'capacity' => '40 kg', 'area' => 'Kota Yogyakarta', 'status' => 'Tersedia'],
    ['id' => 5, 'name' => 'Dian Kurir', 'vehicle' => 'Motor Matic • AB 6021 PR', 'capacity' => '20 kg', 'area' => 'Bantul', 'status' => 'Nonaktif'],
    ['id' => 6, 'name' => 'Rizal Kurir', 'vehicle' => 'Mobil Pick Up • AB 8820 XY', 'capacity' => '300 kg', 'area' => 'Sleman Barat', 'status' => 'Tersedia']
];

$SENDIN_MOCK_ORDERS = [
    [
        'resi' => 'SND-20261211-0042',
        'date' => '11 Des 2026',
        'productId' => 2,
        'productName' => 'Sepatu Batik Lokal',
        'productImage' => 'sepatu-batik.jpg',
        'storeName' => 'Andi Footwear',
        'storeAddress' => 'Jl. Malioboro 40, Yogyakarta',
        'storeCoords' => [-7.7926, 110.3658],
        'qty' => 1,
        'weightGram' => 800,
        'distanceKm' => 4.2,
        'shippingFee' => 9500,
        'itemTotal' => 249000,
        'grandTotal' => 258500,
        'buyerName' => 'Rina Wijaya',
        'buyerPhone' => '0812-3456-7890',
        'destAddress' => 'Jl. Pogung Baru No. 10, Sinduadi, Mlati, Sleman',
        'destNote' => 'Rumah pagar hijau sebelah warung kelontong',
        'destCoords' => [-7.7595, 110.3765],
        'courierId' => 1,
        'courierName' => 'Budi Santoso',
        'courierVehicle' => 'Vario AB 4123 XY',
        'status' => 'Sedang Menuju Alamat Anda',
        'etaText' => 'Hari ini, 14:30 – 15:00',
        'podPhoto' => null,
        'podTimestamp' => null,
        'podNote' => null,
        'timeline' => [
            ['day' => 'Hari ini', 'time' => '13:45', 'title' => 'Kurir Budi Santoso sedang menuju alamat Anda', 'desc' => 'Vario AB 4123 XY • Estimasi tiba 14 menit lagi'],
            ['day' => 'Hari ini', 'time' => '13:20', 'title' => 'Paket dijemput dari Andi Footwear', 'desc' => 'Jl. Malioboro 40 • Paket terverifikasi sesuai berat 800g'],
            ['day' => 'Hari ini', 'time' => '13:05', 'title' => 'Kurir terdekat ditugaskan otomatis', 'desc' => 'Sistem SendIn memilih kurir terdekat (jarak jemput 1,1 km)'],
            ['day' => 'Hari ini', 'time' => '13:02', 'title' => 'Pesanan dibuat oleh pembeli', 'desc' => 'Tarif otomatis Rp9.500 dikonfirmasi untuk 4,2 km (0,8 kg)']
        ]
    ],
    [
        'resi' => 'SND-20261211-0045',
        'date' => '11 Des 2026',
        'productId' => 1,
        'productName' => 'Kopi Robusta Nusantara 250g',
        'productImage' => 'kopi-robusta.jpg',
        'storeName' => 'Kopi Raka',
        'storeAddress' => 'Jl. Jakal Km 9, Sleman',
        'storeCoords' => [-7.7215, 110.3982],
        'qty' => 2,
        'weightGram' => 600,
        'distanceKm' => 2.8,
        'shippingFee' => 7000,
        'itemTotal' => 90000,
        'grandTotal' => 97000,
        'buyerName' => 'Dimas Pratama',
        'buyerPhone' => '0813-2244-9900',
        'destAddress' => 'Jl. Seturan No. 22, Depok, Sleman',
        'destNote' => 'Kos putra gerbang hitam',
        'destCoords' => [-7.7685, 110.4095],
        'courierId' => 2,
        'courierName' => 'Joko Kurir',
        'courierVehicle' => 'Motor Matic AB 3180 KL',
        'status' => 'Menunggu',
        'etaText' => 'Hari ini, 15:10 – 15:35',
        'podPhoto' => null,
        'podTimestamp' => null,
        'podNote' => null,
        'timeline' => [
            ['day' => 'Hari ini', 'time' => '13:50', 'title' => 'Kurir terdekat (Joko Kurir) ditugaskan otomatis', 'desc' => 'Menuju gerai UMKM Kopi Raka (Jl. Jakal Km 9)'],
            ['day' => 'Hari ini', 'time' => '13:49', 'title' => 'Pesanan dibuat oleh pembeli', 'desc' => 'Tarif otomatis Rp7.000 dikonfirmasi untuk 2,8 km (0,6 kg)']
        ]
    ],
    [
        'resi' => 'SND-20261211-0039',
        'date' => '11 Des 2026',
        'productId' => 5,
        'productName' => 'Outer Batik Casual',
        'productImage' => 'outer-batik.jpg',
        'storeName' => 'Andi Batik',
        'storeAddress' => 'Jl. Malioboro 40, Yogyakarta',
        'storeCoords' => [-7.7926, 110.3658],
        'qty' => 1,
        'weightGram' => 350,
        'distanceKm' => 4.6,
        'shippingFee' => 10000,
        'itemTotal' => 175000,
        'grandTotal' => 185000,
        'buyerName' => 'Nadia Kusuma',
        'buyerPhone' => '0857-1122-3344',
        'destAddress' => 'Jl. Magelang Km 5, Sleman',
        'destNote' => 'Titip di resepsionis kantor',
        'destCoords' => [-7.7488, 110.3612],
        'courierId' => 3,
        'courierName' => 'Bagas Kurir',
        'courierVehicle' => 'Motor Bebek AB 2910 KD',
        'status' => 'Dijemput',
        'etaText' => 'Hari ini, 14:55 – 15:20',
        'podPhoto' => null,
        'podTimestamp' => null,
        'podNote' => null,
        'timeline' => [
            ['day' => 'Hari ini', 'time' => '13:35', 'title' => 'Paket dijemput dari Andi Batik', 'desc' => 'Jl. Malioboro 40 • Berat terverifikasi 350g'],
            ['day' => 'Hari ini', 'time' => '13:18', 'title' => 'Kurir terdekat ditugaskan otomatis', 'desc' => 'Bagas Kurir menerima tugas penjemputan']
        ]
    ],
    [
        'resi' => 'SND-20261209-0018',
        'date' => '09 Des 2026',
        'productId' => 3,
        'productName' => 'Tas Rajut Handmade Jogja',
        'productImage' => 'tas-rajut.jpg',
        'storeName' => 'Dewi Craft',
        'storeAddress' => 'Jl. Parangtritis 8, Bantul',
        'storeCoords' => [-7.8265, 110.3652],
        'qty' => 1,
        'weightGram' => 400,
        'distanceKm' => 4.0,
        'shippingFee' => 9000,
        'itemTotal' => 135000,
        'grandTotal' => 144000,
        'buyerName' => 'Rina Wijaya',
        'buyerPhone' => '0812-3456-7890',
        'destAddress' => 'Jl. Demangan Baru No. 4, Sleman',
        'destNote' => 'Diterima langsung di teras rumah',
        'destCoords' => [-7.7812, 110.3915],
        'courierId' => 3,
        'courierName' => 'Bagas Kurir',
        'courierVehicle' => 'Honda Beat AB 2910 KD',
        'status' => 'Pesanan Tiba',
        'etaText' => 'Selesai tepat waktu',
        'podPhoto' => null,
        'podTimestamp' => '09 Des 2026 • 14:42 WIB',
        'podNote' => 'Diterima langsung oleh penerima di teras rumah',
        'timeline' => [
            ['day' => '09 Des', 'time' => '14:42', 'title' => 'Pesanan tiba & foto bukti terima diunggah', 'desc' => 'Diterima langsung di teras rumah (Foto Saja, Tanpa TTD)'],
            ['day' => '09 Des', 'time' => '14:15', 'title' => 'Kurir Bagas menuju alamat Anda', 'desc' => 'Honda Beat AB 2910 KD'],
            ['day' => '09 Des', 'time' => '13:55', 'title' => 'Paket dijemput dari Dewi Craft', 'desc' => 'Jl. Parangtritis 8 • 400g']
        ]
    ]
];

$SENDIN_MOCK_TARIFF = [
    'base' => 4300,
    'baseKm' => 2,
    'perKm' => 2000,
    'perKg' => 1000
];

$SENDIN_SLA_TREND = [
    ['day' => 'Sen', 'pct' => 95.2, 'today' => false],
    ['day' => 'Sel', 'pct' => 96.0, 'today' => false],
    ['day' => 'Rab', 'pct' => 95.8, 'today' => false],
    ['day' => 'Kam', 'pct' => 97.1, 'today' => false],
    ['day' => 'Jum', 'pct' => 96.5, 'today' => false],
    ['day' => 'Sab', 'pct' => 96.8, 'today' => false],
    ['day' => 'Min', 'pct' => 96.4, 'today' => true]
];

$SENDIN_SEED_JSON = json_encode([
    'products' => $SENDIN_MOCK_PRODUCTS,
    'orders' => $SENDIN_MOCK_ORDERS,
    'couriers' => $SENDIN_MOCK_COURIERS,
    'tariff' => $SENDIN_MOCK_TARIFF,
    'slaTrend' => $SENDIN_SLA_TREND
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
