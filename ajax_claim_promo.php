<?php
// ajax_claim_promo.php - Handle AJAX promo claim
session_start();

header('Content-Type: application/json');

// CEK APAKAH USER SUDAH LOGIN
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda harus login terlebih dahulu untuk klaim promo!',
        'require_login' => true
    ]);
    exit;
}

$promo_code = isset($_POST['promo_code']) ? strtoupper(trim($_POST['promo_code'])) : '';

// Daftar kode promo yang valid
$valid_promos = [
    'HIGHTUNE' => [
        'discount' => 30,
        'type' => 'percentage',
        'min_purchase' => 100000,
        'description' => 'Selamat! Anda mendapat diskon 30% untuk pembelian pertama!'
    ],
    'WELCOME20' => [
        'discount' => 20,
        'type' => 'percentage',
        'min_purchase' => 50000,
        'description' => 'Selamat! Anda mendapat diskon 20% untuk member baru!'
    ],
    'FREESHIP' => [
        'discount' => 0,
        'type' => 'freeshipping',
        'min_purchase' => 200000,
        'description' => 'Selamat! Anda mendapat gratis ongkir minimal belanja Rp 200.000!'
    ],
    'HARBIES10' => [
        'discount' => 10,
        'type' => 'percentage',
        'min_purchase' => 0,
        'description' => 'Selamat! Anda mendapat diskon 10% untuk semua produk!'
    ]
];

if (empty($promo_code)) {
    echo json_encode([
        'success' => false,
        'message' => 'Masukkan kode promo terlebih dahulu!'
    ]);
    exit;
}

if (isset($valid_promos[$promo_code])) {
    $promo = $valid_promos[$promo_code];
    
    $_SESSION['promo_code'] = $promo_code;
    $_SESSION['promo_discount'] = $promo['discount'];
    $_SESSION['promo_type'] = $promo['type'];
    $_SESSION['promo_min_purchase'] = $promo['min_purchase'];
    
    $discount_text = '';
    if ($promo['type'] == 'percentage') {
        $discount_text = '<span class="promo-discount">' . $promo['discount'] . '% OFF</span>';
    } elseif ($promo['type'] == 'freeshipping') {
        $discount_text = '<span class="promo-discount">Gratis Ongkir</span>';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $promo['description'],
        'promo_code' => $promo_code,
        'discount_text' => $discount_text,
        'min_purchase' => $promo['min_purchase']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Kode promo "' . $promo_code . '" tidak valid! Coba: HIGHTUNE, WELCOME20, FREESHIP, atau HARBIES10'
    ]);
}
?>