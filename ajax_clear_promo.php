<?php
// ajax_clear_promo.php - Handle AJAX promo clear
session_start();

header('Content-Type: application/json');

// CEK APAKAH USER SUDAH LOGIN
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda harus login terlebih dahulu!'
    ]);
    exit;
}

unset($_SESSION['promo_code']);
unset($_SESSION['promo_discount']);
unset($_SESSION['promo_type']);
unset($_SESSION['promo_min_purchase']);

echo json_encode([
    'success' => true,
    'message' => 'Promo berhasil dihapus!'
]);
?>