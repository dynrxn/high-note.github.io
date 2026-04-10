<?php
// index.php - Halaman utama dengan desain modern dan banner slider
require_once 'auth.php';
require_once 'image_helper.php';


$promo_message = '';
$promo_type = '';
$claimed_code = '';

if (isset($_POST['claim_promo'])) {
    $promo_code = strtoupper(trim($_POST['promo_code'] ?? ''));
    
    // Daftar kode promo yang valid
    $valid_promos = [
        'HIGHTUNE' => [
            'discount' => 30,
            'type' => 'percentage',
            'min_purchase' => 100000,
            'expiry' => '2026-12-31',
            'description' => 'Diskon 30% untuk pembelian pertama'
        ],
        'WELCOME20' => [
            'discount' => 20,
            'type' => 'percentage',
            'min_purchase' => 50000,
            'expiry' => '2026-12-31',
            'description' => 'Diskon 20% untuk member baru'
        ],
        'FREESHIP' => [
            'discount' => 0,
            'type' => 'freeshipping',
            'min_purchase' => 200000,
            'expiry' => '2026-12-31',
            'description' => 'Gratis ongkir minimal belanja Rp 200.000'
        ],
        'HARBIES10' => [
            'discount' => 10,
            'type' => 'percentage',
            'min_purchase' => 0,
            'expiry' => '2026-12-31',
            'description' => 'Diskon 10% untuk semua produk'
        ]
    ];
    
    if (isset($valid_promos[$promo_code])) {
        $promo = $valid_promos[$promo_code];
        $today = date('Y-m-d');
        
        if ($today <= $promo['expiry']) {
            // Simpan kode promo ke session
            $_SESSION['promo_code'] = $promo_code;
            $_SESSION['promo_discount'] = $promo['discount'];
            $_SESSION['promo_type'] = $promo['type'];
            $_SESSION['promo_min_purchase'] = $promo['min_purchase'];
            
            $claimed_code = $promo_code;
            $promo_message = $promo['description'];
            $promo_type = 'success';
        } else {
            $promo_message = 'Kode promo sudah kadaluarsa!';
            $promo_type = 'error';
        }
    } else {
        $promo_message = 'Kode promo tidak valid!';
        $promo_type = 'error';
    }
}

// Clear promo code
if (isset($_GET['clear_promo'])) {
    unset($_SESSION['promo_code']);
    unset($_SESSION['promo_discount']);
    unset($_SESSION['promo_type']);
    unset($_SESSION['promo_min_purchase']);
    header('Location: index.php');
    exit;
}

// Get active promo from session
$active_promo = null;
if (isset($_SESSION['promo_code'])) {
    $active_promo = [
        'code' => $_SESSION['promo_code'],
        'discount' => $_SESSION['promo_discount'],
        'type' => $_SESSION['promo_type'],
        'min_purchase' => $_SESSION['promo_min_purchase']
    ];
}

// ... rest of existing code (fetch categories, products, etc.)

// Fetch categories
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categories = [];
}

// Fetch products with category names
$products = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_active = 1 
        ORDER BY p.created_at DESC
        LIMIT 12
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $products = [];
}

// Fetch featured products
$featured_products = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_active = 1 AND p.is_featured = 1 
        ORDER BY p.created_at DESC
        LIMIT 4
    ");
    $featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $featured_products = [];
}

// Handle add to cart
if (isset($_POST['add_to_cart']) && isLoggedIn()) {
    $product_id = $_POST['product_id'];
    if (addToCart($product_id)) {
        $alert_message = 'Produk ditambahkan ke keranjang!';
        $alert_type = 'success';
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>High Note - Marketplace Alat Musik Modern</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link rel="stylesheet" href="dark_mode.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #1e293b;
            line-height: 1.5;
        }

        /* Modern Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo i {
            font-size: 2rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo h1 {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.5px;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
        }

        .nav-links a {
            text-decoration: none;
            color: #475569;
            font-weight: 500;
            transition: all 0.3s;
            position: relative;
            padding: 0.5rem 0;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            transition: width 0.3s;
        }

        .nav-links a:hover::after,
        .nav-links a.active::after {
            width: 100%;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #1e293b;
        }

        .cart-icon {
            position: relative;
            font-size: 1.3rem;
            color: #475569;
            transition: color 0.3s;
        }

        .cart-icon:hover {
            color: #3b82f6;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(239, 68, 68, 0.3);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .username {
            font-weight: 600;
            color: #1e293b;
            background: #f1f5f9;
            padding: 0.5rem 1rem;
            border-radius: 100px;
            font-size: 0.9rem;
        }

        .btn-login {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            padding: 0.6rem 1.5rem;
            border-radius: 100px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .btn-register {
            background: transparent;
            color: #3b82f6;
            padding: 0.6rem 1.5rem;
            border-radius: 100px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            border: 2px solid #3b82f6;
            transition: all 0.3s;
        }

        .btn-register:hover {
            background: #3b82f6;
            color: white;
            transform: translateY(-2px);
        }

        .btn-logout {
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 100px;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: #fee2e2;
        }

        /* Hero Banner Slider */
        .hero-slider {
            position: relative;
            height: 600px;
            overflow: hidden;
        }

        .swiper {
            width: 100%;
            height: 100%;
        }

        .swiper-slide {
            position: relative;
            overflow: hidden;
        }

        .slide-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            transition: transform 6s ease;
        }

        .swiper-slide-active .slide-bg {
            transform: scale(1.1);
        }

        .slide-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.2) 100%);
        }

        .slide-content {
            position: relative;
            z-index: 2;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
        }

        .slide-subtitle {
            font-size: 1.2rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 1rem;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards 0.3s;
            color: #ffd700;
        }

        .slide-title {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            max-width: 800px;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards 0.6s;
        }

        .slide-description {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            max-width: 600px;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards 0.9s;
        }

        .slide-buttons {
            display: flex;
            gap: 1rem;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards 1.2s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: transparent;
            color: white;
            padding: 1rem 2.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
            border: 2px solid rgba(255,255,255,0.3);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary:hover {
            border-color: white;
            background: rgba(255,255,255,0.1);
            transform: translateY(-3px);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Swiper Navigation */
        .swiper-button-next,
        .swiper-button-prev {
            color: white;
            background: rgba(255,255,255,0.2);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            transition: all 0.3s;
        }

        .swiper-button-next:hover,
        .swiper-button-prev:hover {
            background: rgba(255,255,255,0.3);
        }

        .swiper-button-next:after,
        .swiper-button-prev:after {
            font-size: 1.5rem;
        }

        .swiper-pagination-bullet {
            width: 12px;
            height: 12px;
            background: white;
            opacity: 0.5;
        }

        .swiper-pagination-bullet-active {
            opacity: 1;
            background: #3b82f6;
        }

        /* Featured Categories */
        .featured-categories {
            max-width: 1400px;
            margin: -80px auto 4rem;
            padding: 0 2rem;
            position: relative;
            z-index: 10;
        }

        .category-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .category-card {
            background: white;
            border-radius: 20px;
            padding: 2rem 1.5rem;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: #1e293b;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.15);
        }

        .category-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .category-icon i {
            font-size: 2.5rem;
            color: white;
        }

        .category-card h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        /* Category description text - bigger and better contrast */
.category-card p {
    color: #64748b;
    font-size: 0.95rem; /* Diperbesar dari 0.9rem */
    font-weight: 500;
    line-height: 1.5;
    margin-top: 0.5rem;
}

/* Dark mode */
.dark-mode .category-card p {
    color: #a0aec0; /* Warna lebih terang */
    font-size: 0.95rem;
    font-weight: 500;
}

/* Hover di dark mode */
.dark-mode .category-card:hover p {
    color: #cbd5e1;
}

        /* Search Section */
        /* Search Box - Light Mode */
        /* Search Section - Batasi lebar */
.search-section {
    max-width: 600px; /* Diperkecil dari 800px */
    margin: 2rem auto 3rem;
    padding: 0 2rem;
}

/* Atau bisa juga */
.search-section {
    width: 100%;
    max-width: 550px;
    margin: 2rem auto 3rem;
    padding: 0 1rem;
}
.search-box {
    background: white;
    border-radius: 100px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    padding: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.search-box i {
    color: #94a3b8;
    margin-left: 1rem;
    font-size: 1.1rem;
}

.search-box input {
    flex: 1;
    padding: 1rem 0.5rem;
    border: none;
    font-size: 1rem;
    background: transparent;
    outline: none;
}

.search-box input::placeholder {
    color: #94a3b8;
    font-weight: 400;
}

.search-box button {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 100px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.search-box button:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
}

/* Dark Mode - Search Box */
.dark-mode .search-box {
    background: #1e293b !important;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3) !important;
    border: 1px solid #334155;
}

.dark-mode .search-box i {
    color: #64748b;
}

.dark-mode .search-box input {
    background: transparent !important;
    color: #f1f5f9 !important;
}

.dark-mode .search-box input::placeholder {
    color: #64748b !important;
    font-weight: 400;
}

.dark-mode .search-box input:focus {
    outline: none;
}

.dark-mode .search-box button {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    color: white;
    font-weight: 600;
    padding: 1rem 2rem;
    border-radius: 100px;
    border: none;
    cursor: pointer;
    transition: all 0.3s;
}

.dark-mode .search-box button:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4);
}

.dark-mode .search-box button i {
    color: white;
    margin-left: 0;
}

        /* Categories Filter */
        .categories-section {
            max-width: 1400px;
            margin: 0 auto 3rem;
            padding: 0 2rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.5px;
        }

        .section-title span {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .categories-grid {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .category-btn {
    padding: 0.75rem 1.5rem;
    border: 2px solid #e2e8f0;
    border-radius: 100px;
    background: white;
    color: #475569;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 0.95rem;
    text-decoration: none;
    display: inline-block;
}

.category-btn:hover {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    border-color: transparent;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.2);
}

.category-btn.active {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    border-color: transparent;
    color: white;
}

/* Dark mode */
.dark-mode .category-btn {
    background: #1e293b;
    border-color: #334155;
    color: #cbd5e1;
}

.dark-mode .category-btn:hover,
.dark-mode .category-btn.active {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    color: white;
}

        /* Featured Products */
        .featured-products {
            max-width: 1400px;
            margin: 4rem auto;
            padding: 0 2rem;
        }

        .featured-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .featured-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
        }

        .featured-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 40px rgba(0, 0, 0, 0.1);
        }

        .featured-image {
            height: 200px;
            overflow: hidden;
            position: relative;
        }

        .featured-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .featured-card:hover .featured-image img {
            transform: scale(1.1);
        }

        .featured-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: #ffd700;
            color: #1e293b;
            padding: 0.25rem 0.75rem;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .featured-info {
            padding: 1.5rem;
        }

        .featured-info h3 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .featured-price {
            color: #3b82f6;
            font-weight: 700;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }

        /* Products Grid */
        .products-section {
            max-width: 1400px;
            margin: 0 auto 4rem;
            padding: 0 2rem;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }

        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 40px rgba(0, 0, 0, 0.1);
        }

        .product-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 1;
        }

        .product-image {
            height: 250px;
            overflow: hidden;
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.1);
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-category {
            color: #3b82f6;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .product-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: 800;
            color: #3b82f6;
            margin-bottom: 1rem;
        }

        .product-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .product-condition {
            padding: 0.25rem 0.75rem;
            border-radius: 100px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .condition-baru {
            background: #dcfce7;
            color: #166534;
        }

        .condition-bekas {
            background: #fff3cd;
            color: #856404;
        }

        .product-stock {
            color: #64748b;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .btn-add-cart {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-size: 1rem;
        }

        .btn-add-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
        }

        .btn-add-cart:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Promo Banner */
        /* Promo Banner Styles */
.promo-content {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 30px;
    padding: 3rem;
    text-align: center;
    color: white;
    position: relative;
    overflow: hidden;
}

.promo-content::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: rotate 20s linear infinite;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.promo-content h2 {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    position: relative;
}

.promo-content > p {
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
    opacity: 0.9;
    position: relative;
}

/* Promo Form */
.promo-form {
    position: relative;
    max-width: 500px;
    margin: 0 auto;
}

.promo-input-group {
    display: flex;
    gap: 0.5rem;
    background: white;
    border-radius: 50px;
    padding: 0.25rem;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
}

.promo-input {
    flex: 1;
    padding: 1rem 1.5rem;
    border: none;
    border-radius: 50px;
    font-size: 1rem;
    background: transparent;
}

.promo-input:focus {
    outline: none;
}

.promo-btn {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    border: none;
    padding: 0.75rem 2rem;
    border-radius: 50px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 1rem;
}

.promo-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3);
}

.promo-hints {
    margin-top: 1rem;
    font-size: 0.8rem;
    opacity: 0.8;
}

.promo-hints small {
    background: rgba(255,255,255,0.2);
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
}

/* Active Promo Display */
.active-promo {
    background: rgba(255,255,255,0.15);
    border-radius: 20px;
    padding: 1.5rem;
    margin-top: 1rem;
    backdrop-filter: blur(10px);
}

.promo-badge {
    display: inline-block;
    background: #10b981;
    padding: 0.25rem 1rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-bottom: 1rem;
}

.promo-code-display {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 0.5rem;
}

.promo-code-label {
    font-size: 0.9rem;
    opacity: 0.8;
}

.promo-code-value {
    background: white;
    color: #1e293b;
    padding: 0.5rem 1.5rem;
    border-radius: 50px;
    font-size: 1.5rem;
    font-weight: 800;
    letter-spacing: 2px;
}

.promo-discount {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-size: 0.9rem;
    font-weight: 700;
}

.promo-min-purchase {
    font-size: 0.85rem;
    opacity: 0.8;
    margin-bottom: 1rem;
}

.promo-clear-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: rgba(255,255,255,0.2);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    text-decoration: none;
    font-size: 0.85rem;
    transition: all 0.3s;
}

.promo-clear-btn:hover {
    background: rgba(255,255,255,0.3);
}

/* Promo Message */
.promo-message {
    margin-top: 1rem;
    padding: 0.75rem;
    border-radius: 50px;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    animation: fadeInUp 0.3s ease;
}

.promo-success {
    background: rgba(16, 185, 129, 0.9);
    color: white;
}

.promo-error {
    background: rgba(239, 68, 68, 0.9);
    color: white;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Dark mode promo */
.dark-mode .promo-input {
    background: transparent;
    color: white;
}

.dark-mode .promo-input::placeholder {
    color: rgba(255,255,255,0.6);
}

.dark-mode .promo-code-value {
    background: #1e293b;
    color: white;
}

/* Responsive */
@media (max-width: 768px) {
    .promo-content {
        padding: 2rem 1.5rem;
    }
    
    .promo-content h2 {
        font-size: 1.5rem;
    }
    
    .promo-input-group {
        flex-direction: column;
        background: transparent;
        gap: 0.75rem;
    }
    
    .promo-input {
        background: white;
        text-align: center;
    }
    
    .dark-mode .promo-input {
        background: #1e293b;
    }
    
    .promo-btn {
        justify-content: center;
    }
    
    .promo-code-display {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .promo-code-value {
        font-size: 1.2rem;
    }
}

.promo-btn:hover {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
}

        /* Footer Modern */
        .footer {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: white;
            padding: 4rem 2rem 2rem;
            margin-top: 4rem;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
        }

        .footer-section h3 {
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.5rem;
        }

        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 2px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        }

        .footer-section p {
            color: #94a3b8;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-section i {
            color: #3b82f6;
            width: 20px;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-links a {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .social-links a:hover {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            transform: translateY(-3px);
        }

        .copyright {
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
        }

        /* Alert Modern */
        .alert {
            position: fixed;
            top: 100px;
            right: 20px;
            background: white;
            color: #1e293b;
            padding: 1rem 2rem;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            animation: slideIn 0.3s;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-left: 4px solid #10b981;
        }

        .alert i {
            color: #10b981;
            font-size: 1.25rem;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem;
            grid-column: 1/-1;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: #64748b;
            font-size: 1.1rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .slide-title {
                font-size: 3rem;
            }
            
            .hero-slider {
                height: 500px;
            }
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .hero-slider {
                height: 400px;
            }

            .slide-title {
                font-size: 2rem;
            }

            .slide-description {
                font-size: 1rem;
            }

            .slide-buttons {
                flex-direction: column;
            }

            .btn-primary,
            .btn-secondary {
                text-align: center;
                justify-content: center;
            }

            .featured-categories {
                margin-top: -40px;
            }

            .category-cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .search-box {
                flex-direction: column;
                border-radius: 20px;
            }

            .search-box button {
                width: 100%;
            }

            .categories-grid {
                justify-content: center;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            .promo-content h2 {
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            .slide-title {
                font-size: 1.5rem;
            }

            .category-cards {
                grid-template-columns: 1fr;
            }

            .section-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .footer-content {
                grid-template-columns: 1fr;
            }
        }

        .dark-mode-toggle {
            background: #f1f5f9;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #1e293b;
            font-size: 1.2rem;
            margin: 0 0.5rem;
            pointer-events: auto !important;
            z-index: 9999;
            position: relative;
        }

        .dark-mode-toggle:hover {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            transform: scale(1.05);
        }

        @media (max-width: 68px) {
            .dark-mode-toggle {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
        }

        .dark-mode-toggle {
            background: #f1f5f9;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3 ease;
            color: #1e293b;
            font-size: 1.2rem;
            margin: 0 0.5rem;
        }

        .dark-mode-toggle:hover {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            transform: scale(1.05);
        }

        @media (max-width: 768px) {
            .dark-mode-toggle {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }
        }

        /* Promo Login Required Styles */
.promo-login-required {
    background: rgba(255,255,255,0.15);
    border-radius: 20px;
    padding: 2rem;
    text-align: center;
    backdrop-filter: blur(10px);
}

.promo-lock-icon {
    width: 60px;
    height: 60px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
}

.promo-lock-icon i {
    font-size: 2rem;
    color: #ffd700;
}

.promo-login-required h3 {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
    color: white;
}

.promo-login-required p {
    margin-bottom: 1.5rem;
    opacity: 0.9;
}

.promo-login-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.promo-login-btn,
.promo-register-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
}

.promo-login-btn {
    background: white;
    color: #667eea;
}

.promo-login-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.promo-register-btn {
    background: transparent;
    border: 2px solid white;
    color: white;
}

.promo-register-btn:hover {
    background: white;
    color: #667eea;
    transform: translateY(-2px);
}

/* Dark mode */
.dark-mode .promo-login-btn {
    background: #1e293b;
    color: white;
}

.dark-mode .promo-register-btn:hover {
    background: #1e293b;
    color: white;
}

/* Dark Mode - Featured Products Fix */
.dark-mode .featured-card {
    background: #1e293b !important;
    border: 1px solid #334155 !important;
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.3s;
}

.dark-mode .featured-card:hover {
    transform: translateY(-10px);
    border-color: #3b82f6 !important;
    box-shadow: 0 30px 40px rgba(0, 0, 0, 0.3) !important;
}

.dark-mode .featured-image {
    background: #0f172a !important;
    border-bottom: 1px solid #334155;
}

.dark-mode .featured-info {
    background: #1e293b !important;
    padding: 1.5rem;
}

.dark-mode .featured-info h3 {
    color: #f1f5f9 !important;
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.dark-mode .featured-price {
    color: #60a5fa !important;
    font-size: 1.25rem;
    font-weight: 800;
    margin-bottom: 1rem;
}

.dark-mode .featured-card .btn-add-cart {
    width: 100%;
    padding: 0.75rem;
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    color: white !important;
    border: none !important;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.dark-mode .featured-card .btn-add-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
}

.dark-mode .featured-badge {
    background: #d97706 !important;
    color: white !important;
    border: none;
}

/* Dark Mode - Section Title Fix */
.dark-mode .section-title {
    color: #f1f5f9 !important;
    font-weight: 800;
}

.dark-mode .section-title span {
    background: linear-gradient(135deg, #60a5fa, #a78bfa) !important;
    -webkit-background-clip: text !important;
    background-clip: text !important;
    color: transparent !important;
}

/* Atau alternatif dengan warna solid */
.dark-mode .section-title {
    color: #f8fafc !important;
}

.dark-mode .section-title span {
    color: #60a5fa !important;
    background: none !important;
    -webkit-background-clip: unset !important;
}

/* Dark Mode - Product Card Text Fix */
.dark-mode .product-card {
    background: #1e293b !important;
    border: 1px solid #334155 !important;
}

.dark-mode .product-info {
    background: #1e293b !important;
    padding: 1.5rem;
}

/* Product Category */
.dark-mode .product-category {
    color: #60a5fa !important;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.5rem;
}

/* Product Name */
.dark-mode .product-name {
    color: #f1f5f9 !important;
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    line-height: 1.4;
}

/* Product Price */
.dark-mode .product-price {
    color: #60a5fa !important;
    font-size: 1.25rem;
    font-weight: 800;
    margin-bottom: 0.75rem;
}

/* Product Meta Container */
.dark-mode .product-meta {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

/* Product Condition Badge */
.dark-mode .product-condition {
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.7rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}

.dark-mode .product-condition.condition-baru {
    background: #064e3b !important;
    color: #34d399 !important;
}

.dark-mode .product-condition.condition-bekas {
    background: #451a03 !important;
    color: #fbbf24 !important;
}

/* Product Stock */
.dark-mode .product-stock {
    color: #94a3b8 !important;
    font-size: 0.75rem;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}

.dark-mode .product-stock i {
    color: #60a5fa !important;
}

/* Add to Cart Button */
.dark-mode .btn-add-cart {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    color: white !important;
    border: none !important;
    border-radius: 12px;
    padding: 0.75rem;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
}

.dark-mode .btn-add-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
}

.dark-mode .btn-add-cart:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #475569 !important;
    transform: none;
    box-shadow: none;
}

.dark-mode .btn-add-cart i {
    color: white !important;
}

/* Category Cards - Fix H3 visibility */
.category-card h3 {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: #1e293b;
    transition: color 0.3s;
}

/* Dark Mode - Category Card H3 */
.dark-mode .category-card h3 {
    color: #f1f5f9 !important;
    font-weight: 700;
}

/* Hover effect */
.dark-mode .category-card:hover h3 {
    color: #60a5fa !important;
}

/* Category Card Description (P) also fix */
.dark-mode .category-card p {
    color: #94a3b8 !important;
}

.dark-mode .category-card:hover p {
    color: #cbd5e1 !important;
}

/* Modal Brand & Model */
/* Product Modal Styles */
/* Product Modal Styles - Lebih Kecil & Optimal */
.product-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    overflow-y: auto;
}

.modal-content {
    background: white;
    margin: 30px auto;
    max-width: 750px;
    width: 90%;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    animation: modalFadeIn 0.3s ease;
    overflow: hidden;
    max-height: 85vh;
    overflow-y: auto;
}

/* Custom scrollbar untuk modal content */
.modal-content::-webkit-scrollbar {
    width: 6px;
}

.modal-content::-webkit-scrollbar-track {
    background: #f1f5f9;
}

.modal-content::-webkit-scrollbar-thumb {
    background: #3b82f6;
    border-radius: 3px;
}

@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    color: white;
    position: sticky;
    top: 0;
    z-index: 10;
}

.modal-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.modal-title i {
    font-size: 1.5rem;
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.modal-title h2 {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
    color: white;
}

.modal-close {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    font-size: 1.5rem;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.modal-close:hover {
    background: #ef4444;
    transform: rotate(90deg);
}

.modal-body {
    padding: 1.25rem;
}

.modal-grid {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 1.25rem;
}

/* MODAL IMAGE - TANPA RUANG KOSONG */
.modal-image {
    background: #f1f5f9;
    border-radius: 16px;
    overflow: hidden;
    position: sticky;
    top: 0;
    width: 100%;
    height: auto;
    aspect-ratio: 1 / 1; /* Membuat kotak persegi seperti product card */
}

.modal-image img {
    width: 100%;
    height: 100%;
    object-fit: contain; /* UBAH dari cover ke contain */
    object-position: center;
    transition: transform 0.5s;
}

/* Atau alternatif dengan object-fit cover yang dipaksa */
.modal-image img {
    width: 100%;
    height: 100%;
    object-fit: cover; /* Tetap cover tapi pastikan container tepat */
    object-position: center;
    transition: transform 0.5s;
}

.modal-details {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.modal-price {
    font-size: 1.5rem;
    font-weight: 800;
    color: #3b82f6;
}

.modal-meta {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.modal-condition {
    padding: 0.25rem 0.75rem;
    border-radius: 100px;
    font-size: 0.75rem;
    font-weight: 600;
}

.modal-condition.baru {
    background: #dcfce7;
    color: #166534;
}

.modal-condition.bekas {
    background: #fff3cd;
    color: #856404;
}

.modal-stock {
    color: #64748b;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.modal-category {
    color: #3b82f6;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0;
    border-top: 1px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
}

.modal-brand-model {
    background: #f8fafc;
    padding: 0.75rem;
    border-radius: 12px;
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    font-size: 0.8rem;
}

.modal-brand-model div {
    flex: 1;
    min-width: 120px;
    color: #475569;
}

.modal-brand-model i {
    color: #3b82f6;
    width: 20px;
}

.modal-description h3,
.modal-specs h3 {
    font-size: 0.85rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.modal-description p {
    color: #475569;
    line-height: 1.5;
    font-size: 0.85rem;
    max-height: 80px;
    overflow-y: auto;
}

.modal-specs ul {
    list-style: none;
    background: #f8fafc;
    padding: 0.75rem;
    border-radius: 12px;
    max-height: 150px;
    overflow-y: auto;
}

.modal-specs li {
    padding: 0.35rem 0;
    border-bottom: 1px solid #e2e8f0;
    font-size: 0.8rem;
    color: #475569;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.modal-specs li:last-child {
    border-bottom: none;
}

.modal-specs li i {
    color: #10b981;
    width: 16px;
    font-size: 0.7rem;
}

.modal-actions {
    margin-top: 0.75rem;
    padding-top: 0.75rem;
    border-top: 1px solid #e2e8f0;
}

.quantity-selector {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.qty-btn {
    width: 30px;
    height: 30px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    transition: all 0.3s;
}

.qty-btn:hover {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
}

.quantity-selector input {
    width: 50px;
    text-align: center;
    padding: 0.35rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.85rem;
}

.btn-add-cart-modal {
    width: 100%;
    padding: 0.75rem;
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    color: white;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.btn-add-cart-modal:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
}

.modal-stock-warning {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    background: #fee2e2;
    color: #dc2626;
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 600;
}

/* Dark Mode Modal */
.dark-mode .modal-content {
    background: #1e293b;
}

.dark-mode .modal-header {
    background: linear-gradient(135deg, #0f172a, #020617);
}

.dark-mode .modal-brand-model,
.dark-mode .modal-specs ul {
    background: #334155;
}

.dark-mode .modal-brand-model div {
    color: #cbd5e1;
}

.dark-mode .modal-description p,
.dark-mode .modal-specs li {
    color: #94a3b8;
}

.dark-mode .modal-specs li {
    border-bottom-color: #475569;
}

.dark-mode .modal-category {
    border-top-color: #334155;
    border-bottom-color: #334155;
}

.dark-mode .modal-content::-webkit-scrollbar-track {
    background: #1e293b;
}

/* Responsive */
@media (max-width: 640px) {
    .modal-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    
.product-image {
    height: 220px;
    overflow: hidden;
    background: #f1f5f9;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
    
    .modal-content {
        margin: 15px auto;
        max-height: 90vh;
    }
    
    .modal-header {
        padding: 0.75rem 1rem;
    }
    
    .modal-title h2 {
        font-size: 1rem;
    }
    
    .modal-body {
        padding: 1rem;
    }
    
    .modal-brand-model {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .modal-brand-model div {
        min-width: auto;
    }
}

/* Dark Mode - Promo Input Hitam */
.dark-mode .promo-input {
    background: #0f172a !important;
    color: #ffffff !important;
    border: 1px solid #333333 !important;
}

.dark-mode .promo-input::placeholder {
    color: #888888 !important;
}

.dark-mode .promo-input:hover {
    outline: none !important;
    border-color: #8b5cf6 !important;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2) !important;
}

/* Promo input group di dark mode */
.dark-mode .promo-input-group {
    background: #0f172a !important;
    border: 1px solid #333333 !important;
    border-radius: 50px;
}

.dark-mode .promo-input-group .promo-input {
    background: transparent !important;
    border: none !important;
}

/* Tombol Claim Now tetap warna asli */
.dark-mode .promo-btn {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    color: white !important;
}

.dark-mode .promo-btn:hover {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4);
}
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-music"></i>
                <h1>HighNote</h1>
            </div>
            <div class="nav-menu">
                <div class="nav-links">
                    <a href="index.php" class="active">Home</a>
                    <a href="category.php">Kategori</a>
                    <a href="about.php">Tentang</a>
                    <a href="contact.php">Kontak</a>
                </div>
                <?php if (isLoggedIn()): ?>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?php echo getCartCount(); ?></span>
                </a>
                <?php endif; ?>
                
                <button id="darkModeToggle" class="dark-mode-toggle">
                    <i class="fas fa-moon"></i>
                </button>
                
                <div class="user-menu">
                    <?php if (isLoggedIn()): ?>
                        <span class="username">
                            <i class="fas fa-user-circle"></i>
                            <?php echo htmlspecialchars($_SESSION['full_name'] ?: $_SESSION['username']); ?>
                        </span>
                        <?php if (isAdmin()): ?>
                        <a href="admin/" class="btn-login" style="padding: 0.5rem 1rem;">
                            <i class="fas fa-cog"></i> Admin
                        </a>
                        <?php endif; ?>
                        <a href="logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn-login">Login</a>
                        <a href="register.php" class="btn-register">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Banner Slider -->
<div class="hero-slider">
    <div class="swiper heroSwiper">
        <div class="swiper-wrapper">
            <!-- Slide 1: Gitar -->
            <div class="swiper-slide">
                <div class="slide-bg" style="background-image: url('https://images.pexels.com/photos/3428498/pexels-photo-3428498.jpeg?auto=compress&cs=tinysrgb&w=1600');"></div>
                <div class="slide-overlay"></div>
                <div class="slide-content">
                    <div class="slide-subtitle">Koleksi Gitar Terlengkap</div>
                    <h2 class="slide-title">Temukan Gitar Impianmu<br>Dengan Harga Terbaik</h2>
                    <p class="slide-description">Dari gitar akustik hingga elektrik, semua merek ternama tersedia di High Note</p>
                    <div class="slide-buttons">
                        <a href="category.php?slug=gitar" class="btn-primary">
                            <i class="fas fa-guitar"></i>
                            Lihat Koleksi Gitar
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Slide 2: Drum -->
            <div class="swiper-slide">
                <div class="slide-bg" style="background-image: url('https://images.pexels.com/photos/995300/pexels-photo-995300.jpeg?auto=compress&cs=tinysrgb&w=1600');"></div>
                <div class="slide-overlay"></div>
                <div class="slide-content">
                    <div class="slide-subtitle">Drum Elektrik & Akustik</div>
                    <h2 class="slide-title">Rasakan Sensasi<br>Menjadi Drummer Profesional</h2>
                    <p class="slide-description">Drum set dari berbagai merek dengan kualitas suara terbaik</p>
                    <div class="slide-buttons">
                        <a href="category.php?slug=drum" class="btn-primary">
                            <i class="fas fa-drum"></i>
                            Lihat Koleksi Drum
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Slide 3: Keyboard & Piano -->
            <div class="swiper-slide">
                <div class="slide-bg" style="background-image: url('https://images.pexels.com/photos/164879/pexels-photo-164879.jpeg?auto=compress&cs=tinysrgb&w=1600');"></div>
                <div class="slide-overlay"></div>
                <div class="slide-content">
                    <div class="slide-subtitle">Keyboard & Piano Digital</div>
                    <h2 class="slide-title">Mainkan Melodi Indah<br>Dengan Sentuhan Jari</h2>
                    <p class="slide-description">Dari piano klasik hingga keyboard modern untuk segala genre musik</p>
                    <div class="slide-buttons">
                        <a href="category.php?slug=keyboard" class="btn-primary">
                            <i class="fas fa-piano"></i>
                            Lihat Koleksi Piano
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Slide 4: Studio Equipment -->
            <div class="swiper-slide">
                <div class="slide-bg" style="background-image: url('https://images.pexels.com/photos/4426407/pexels-photo-4426407.jpeg?auto=compress&cs=tinysrgb&w=1600');"></div>
                <div class="slide-overlay"></div>
                <div class="slide-content">
                    <div class="slide-subtitle">Peralatan Studio Profesional</div>
                    <h2 class="slide-title">Buat Studio Musikmu<br>Sendiri di Rumah</h2>
                    <p class="slide-description">Mikrofon, audio interface, monitor speaker dan aksesoris studio lainnya</p>
                    <div class="slide-buttons">
                        <a href="category.php?slug=mikrofon" class="btn-primary">
                            <i class="fas fa-microphone"></i>
                            Lihat Studio Gear
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation -->
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
        
        <!-- Pagination -->
        <div class="swiper-pagination"></div>
    </div>
</div>

    <!-- Featured Categories -->
    <div class="featured-categories">
        <div class="category-cards">
            <a href="category.php?slug=gitar" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-guitar"></i>
                </div>
                <h3>Gitar</h3>
                <p>Akustik, Elektrik & Bass</p>
            </a>
            <a href="category.php?slug=drum" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-drum"></i>
                </div>
                <h3>Drum</h3>
                <p>Akustik & Elektrik</p>
            </a>
            <a href="category.php?slug=keyboard" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-keyboard"></i>
                </div>
                <h3>Keyboard</h3>
                <p>Piano & Synthesizer</p>
            </a>
            <a href="category.php?slug=mikrofon" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-microphone"></i>
                </div>
                <h3>Mikrofon</h3>
                <p>Vokal & Instrument</p>
            </a>
            <a href="category.php?slug=aksesoris" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-headphones"></i>
                </div>
                <h3>Aksesoris</h3>
                <p>Studio & Live</p>
            </a>
        </div>
    </div>

    <!-- Search Section -->
    <div class="search-section">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Cari alat musik, merek, atau kategori...">
            <button id="searchBtn"><i class="fas fa-search"></i> Cari</button>
        </div>
    </div>

    <!-- Featured Products -->
    <?php if (!empty($featured_products)): ?>
    <div class="featured-products">
    <div class="section-header">
        <h2 class="section-title">Produk <span>Unggulan</span></h2>
        <a href="category.php" class="btn-register" style="padding: 0.75rem 2rem;">
            Lihat Semua <i class="fas fa-arrow-right"></i>
        </a>
    </div>
        
        <div class="featured-grid">
            <?php foreach ($featured_products as $product): ?>
            <div class="featured-card">
                <div class="featured-image">
                    <img src="<?php echo getProductImage($product['image_url'], $product['name']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         loading="lazy"
                         onerror="this.onerror=null; this.src='<?php echo getPlaceholderImage($product['name']); ?>'">
                    <div class="featured-badge">
                        <i class="fas fa-star"></i> Featured
                    </div>
                </div>
                <div class="featured-info">
                    <div class="product-meta">
                            <span class="product-condition condition-<?php echo $product['condition']; ?>">
                                <?php echo $product['condition'] == 'baru' ? 'Baru' : 'Bekas'; ?>
                            </span>
                            <span class="product-stock">
                                <i class="fas fa-box"></i> Stok: <?php echo $product['stock']; ?>
                            </span>
                        </div>
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <div class="featured-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
                    <?php if (isLoggedIn()): ?>
                        
                    <form method="POST">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <button type="submit" name="add_to_cart" class="btn-add-cart" style="padding: 0.75rem;">
                            <i class="fas fa-cart-plus"></i> Tambah
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Products Grid -->
    <section class="products-section">
        <div class="section-header">
            <h2 class="section-title">Produk <span>Terbaru</span></h2>
            <a href="#" class="btn-register" style="padding: 0.75rem 2rem;">Lihat Semua <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <div class="products-grid" id="productsGrid">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <p>Belum ada produk tersedia.</p>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                <div class="product-card" 
                     data-category="<?php echo htmlspecialchars($product['category_name'] ?? ''); ?>" 
                     data-name="<?php echo htmlspecialchars(strtolower($product['name'])); ?>">
                    <?php if ($product['is_featured']): ?>
                    <div class="product-badge">
                        <i class="fas fa-star"></i> Featured
                    </div>
                    <?php endif; ?>
                    <div class="product-image">
    <img src="<?php echo getProductImage($product['image_url'], $product['name']); ?>" 
         alt="<?php echo htmlspecialchars($product['name']); ?>" 
         loading="lazy"
         onerror="this.onerror=null; this.src='<?php echo getPlaceholderImage($product['name']); ?>'">
</div>
                    <div class="product-info">
                        <div class="product-category">
                            <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                        </div>
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <div class="product-price">
                            Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                        </div>
                        <div class="product-meta">
                            <span class="product-condition condition-<?php echo $product['condition']; ?>">
                                <?php echo $product['condition'] == 'baru' ? 'Baru' : 'Bekas'; ?>
                            </span>
                            <span class="product-stock">
                                <i class="fas fa-box"></i> Stok: <?php echo $product['stock']; ?>
                            </span>
                        </div>
                        
                        <?php if (isLoggedIn()): ?>
                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <button type="submit" name="add_to_cart" class="btn-add-cart" <?php echo $product['stock'] < 1 ? 'disabled' : ''; ?>>
                                <i class="fas fa-cart-plus"></i> 
                                <?php echo $product['stock'] < 1 ? 'Stok Habis' : 'Tambah ke Keranjang'; ?>
                            </button>
                        </form>
                        <?php else: ?>
                        <a href="login.php" class="btn-add-cart" style="text-decoration: none; display: block; text-align: center;">
                            <i class="fas fa-sign-in-alt"></i> Login untuk Membeli
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Product Modal Popup -->
<!-- Product Modal -->
<div id="productModal" class="product-modal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">
                <i class="fas fa-music"></i>
                <h2 id="modalProductName">Product Name</h2>
            </div>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div class="modal-grid">
                <div class="modal-image">
                    <img id="modalProductImage" src="" alt="Product Image">
                </div>
                <div class="modal-details">
                    <div class="modal-price" id="modalProductPrice"></div>
                    <div class="modal-meta">
                        <span class="modal-condition" id="modalProductCondition"></span>
                        <span class="modal-stock" id="modalProductStock"></span>
                    </div>
                    <div class="modal-stock-warning" id="modalStockWarning" style="display: none;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span id="modalStockWarningText"></span>
                    </div>
                    <div class="modal-category">
                        <i class="fas fa-tag"></i>
                        <span id="modalProductCategory"></span>
                    </div>
                    <div class="modal-brand-model">
                        <div><i class="fas fa-building"></i> Brand: <strong id="modalProductBrand"></strong></div>
                        <div><i class="fas fa-barcode"></i> Model: <strong id="modalProductModel"></strong></div>
                        <div><i class="fas fa-shield-alt"></i> Garansi: <strong id="modalProductWarranty"></strong></div>
                    </div>
                    <div class="modal-description">
                        <h3><i class="fas fa-info-circle"></i> Deskripsi Produk</h3>
                        <p id="modalProductDescription"></p>
                    </div>
                    <div class="modal-specs">
                        <h3><i class="fas fa-cogs"></i> Spesifikasi</h3>
                        <ul id="modalProductSpecsList">
                            <li><i class="fas fa-spinner fa-spin"></i> Memuat spesifikasi...</li>
                        </ul>
                    </div>
                    <div class="modal-actions">
                        <form method="POST" id="addToCartForm">
                            <input type="hidden" name="product_id" id="modalProductId">
                            <div class="quantity-selector">
                                <button type="button" class="qty-btn minus">-</button>
                                <input type="number" name="quantity" id="modalQuantity" value="1" min="1" max="10">
                                <button type="button" class="qty-btn plus">+</button>
                            </div>
                            <button type="submit" name="add_to_cart" class="btn-add-cart-modal">
                                <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Promo Banner -->
<!-- Promo Banner -->
<!-- Promo Banner -->
<div class="promo-banner">
    <div class="promo-content">
        <h2>Special Offer for Musicians!</h2>
        <p>Dapatkan diskon hingga 30% untuk pembelian pertama kamu. Gunakan kode: HIGHTUNE</p>
        
        <div id="promoContainer">
            <?php if (!isLoggedIn()): ?>
                <!-- Belum Login - Tampilkan pesan login/register -->
                <div class="promo-login-required">
                    <div class="promo-lock-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h3>Login untuk Klaim Promo!</h3>
                    <p>Dapatkan diskon spesial dengan menjadi member High Note</p>
                    <div class="promo-login-buttons">
                        <a href="login.php" class="promo-login-btn">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                        <a href="register.php" class="promo-register-btn">
                            <i class="fas fa-user-plus"></i> Daftar Sekarang
                        </a>
                    </div>
                    <div class="promo-hints">
                        <small>Sudah punya akun? Login untuk klaim kode promo HIGHTUNE, WELCOME20, FREESHIP, HARBIES10</small>
                    </div>
                </div>
            <?php elseif ($active_promo): ?>
                <!-- Active Promo Display -->
                <div class="active-promo">
                    <div class="promo-badge">
                        <i class="fas fa-ticket-alt"></i>
                        Promo Aktif!
                    </div>
                    <div class="promo-code-display">
                        <span class="promo-code-label">Kode Promo:</span>
                        <strong class="promo-code-value"><?php echo htmlspecialchars($active_promo['code']); ?></strong>
                        <?php if ($active_promo['type'] == 'percentage'): ?>
                            <span class="promo-discount"><?php echo $active_promo['discount']; ?>% OFF</span>
                        <?php elseif ($active_promo['type'] == 'freeshipping'): ?>
                            <span class="promo-discount">Gratis Ongkir</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($active_promo['min_purchase'] > 0): ?>
                        <p class="promo-min-purchase">Minimal belanja Rp <?php echo number_format($active_promo['min_purchase'], 0, ',', '.'); ?></p>
                    <?php endif; ?>
                    <button onclick="clearPromo()" class="promo-clear-btn" type="button">
                        <i class="fas fa-times"></i> Hapus Promo
                    </button>
                </div>
            <?php else: ?>
                <!-- Sudah Login - Tampilkan form claim promo -->
                <div class="promo-form">
                    <div class="promo-input-group">
                        <input type="text" id="promo_code" 
                               placeholder="Masukkan kode promo" 
                               class="promo-input"
                               autocomplete="off">
                        <button type="button" id="claimBtn" class="promo-btn">
                            <i class="fas fa-gift"></i>
                            Claim Now
                        </button>
                    </div>
                    <div class="promo-hints">
                        <small>Kode promo yang tersedia: HIGHTUNE, WELCOME20, FREESHIP, HARBIES10</small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div id="promoMessage" style="display: none;"></div>
    </div>
</div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Tentang High Note</h3>
                <p><i class="fas fa-music"></i> Marketplace alat musik terpercaya di Indonesia sejak 2026</p>
                <p><i class="fas fa-check-circle"></i> 100% Produk Original</p>
                <p><i class="fas fa-shield-alt"></i> Garansi Uang Kembali</p>
                <p><i class="fas fa-truck"></i> Pengiriman Seluruh Indonesia</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Layanan Pelanggan</h3>
                <p><i class="fas fa-phone"></i> +62 1234-5678</p>
                <p><i class="fas fa-envelope"></i> support@highnote.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Bandung, Indonesia</p>
                <p><i class="fas fa-clock"></i> Senin - Jumat, 09:00 - 17:00</p>
            </div>
            <div class="footer-section">
                <h3>Informasi</h3>
                <p><i class="fas fa-chevron-right"></i> Tentang Kami</p>
                <p><i class="fas fa-chevron-right"></i> Cara Berbelanja</p>
                <p><i class="fas fa-chevron-right"></i> Syarat & Ketentuan</p>
                <p><i class="fas fa-chevron-right"></i> Kebijakan Privasi</p>
                <p><i class="fas fa-chevron-right"></i> FAQ</p>
            </div>
        </div>
        <div class="copyright">
            &copy; 2026 High Note Marketplace. All rights reserved. 
        </div>
    </footer>

    <?php if (isset($alert_message)): ?>
    <div class="alert" id="alertMessage">
        <i class="fas fa-check-circle"></i>
        <?php echo $alert_message; ?>
    </div>
    <script>
        setTimeout(() => {
            const alert = document.getElementById('alertMessage');
            if (alert) {
                alert.style.display = 'none';
            }
        }, 3000);
    </script>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        // Initialize Swiper
        const swiper = new Swiper('.heroSwiper', {
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            effect: 'fade',
            fadeEffect: {
                crossFade: true
            },
        });

        // Filter dan search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const searchBtn = document.getElementById('searchBtn');
            const categoryBtns = document.querySelectorAll('.category-btn');
            const products = document.querySelectorAll('.product-card');
            
            function filterProducts() {
                const searchTerm = searchInput.value.toLowerCase().trim();
                const activeCategory = document.querySelector('.category-btn.active')?.dataset.category || 'all';
                
                let visibleCount = 0;
                
                products.forEach(product => {
                    const productCategory = product.dataset.category || '';
                    const productName = product.dataset.name || '';
                    
                    const matchesCategory = activeCategory === 'all' || productCategory.toLowerCase() === activeCategory.toLowerCase();
                    const matchesSearch = productName.includes(searchTerm) || searchTerm === '';
                    
                    const isVisible = matchesCategory && matchesSearch;
                    product.style.display = isVisible ? 'block' : 'none';
                    
                    if (isVisible) visibleCount++;
                });
                
                // Show empty state if no products visible
                const emptyState = document.querySelector('.empty-state');
                if (emptyState) {
                    emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
                }
            }
            
            // Search event
            searchBtn.addEventListener('click', filterProducts);
            searchInput.addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    filterProducts();
                }
            });
            
            // Category click event
            categoryBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    categoryBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    filterProducts();
                });
            });
        });

        function showPromoMessage(message, type) {
    const promoMessageDiv = document.getElementById('promoMessage');
    promoMessageDiv.style.display = 'block';
    promoMessageDiv.innerHTML = `
        <div class="promo-message promo-${type}">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
            ${message}
        </div>
    `;
    
    setTimeout(() => {
        promoMessageDiv.style.display = 'none';
    }, 4000);
}

// Function to format currency
function formatRupiah(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Function to claim promo
function claimPromo() {
    const promoInput = document.getElementById('promo_code');
    const promoCode = promoInput.value.trim().toUpperCase();
    const claimBtn = document.getElementById('claimBtn');
    const promoContainer = document.getElementById('promoContainer');
    
    if (!promoCode) {
        showPromoMessage('Masukkan kode promo terlebih dahulu!', 'error');
        return;
    }
    
    // Disable button and show loading
    const originalText = claimBtn.innerHTML;
    claimBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    claimBtn.disabled = true;
    
    // AJAX request
    fetch('ajax_claim_promo.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'promo_code=' + encodeURIComponent(promoCode)
    })
    .then(response => response.json())
    .then(data => {
        if (data.require_login) {
            // Jika perlu login, redirect ke halaman login
            showPromoMessage(data.message, 'error');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
            return;
        }
        
        if (data.success) {
            // Update container with active promo display
            promoContainer.innerHTML = `
                <div class="active-promo">
                    <div class="promo-badge">
                        <i class="fas fa-ticket-alt"></i>
                        Promo Aktif!
                    </div>
                    <div class="promo-code-display">
                        <span class="promo-code-label">Kode Promo:</span>
                        <strong class="promo-code-value">${data.promo_code}</strong>
                        ${data.discount_text}
                    </div>
                    ${data.min_purchase > 0 ? `<p class="promo-min-purchase">Minimal belanja Rp ${formatRupiah(data.min_purchase)}</p>` : ''}
                    <button onclick="clearPromo()" class="promo-clear-btn" type="button">
                        <i class="fas fa-times"></i> Hapus Promo
                    </button>
                </div>
            `;
            showPromoMessage(data.message, 'success');
        } else {
            showPromoMessage(data.message, 'error');
            claimBtn.innerHTML = originalText;
            claimBtn.disabled = false;
            promoInput.value = '';
            promoInput.focus();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showPromoMessage('Terjadi kesalahan, silakan coba lagi', 'error');
        claimBtn.innerHTML = originalText;
        claimBtn.disabled = false;
    });
}

// Function to clear promo
function clearPromo() {
    const promoContainer = document.getElementById('promoContainer');
    
    fetch('ajax_clear_promo.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.require_login) {
            window.location.href = 'login.php';
            return;
        }
        
        if (data.success) {
            // Reload halaman untuk refresh status login
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showPromoMessage('Terjadi kesalahan', 'error');
    });
}

// Attach event when page loads
document.addEventListener('DOMContentLoaded', function() {
    const claimBtn = document.getElementById('claimBtn');
    if (claimBtn) {
        claimBtn.onclick = claimPromo;
    }
    
    const promoInput = document.getElementById('promo_code');
    if (promoInput) {
        promoInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                claimPromo();
            }
        });
    }
});

    // SUPER SIMPLE DARK MODE - PASTI BERFUNGSI
    document.addEventListener('DOMContentLoaded', function() {
        const btn = document.getElementById('darkModeToggle');
        
        if (btn) {
            // Load saved preference
            if (localStorage.darkMode === 'enabled') {
                document.documentElement.classList.add('dark-mode');
                btn.innerHTML = '<i class="fas fa-sun"></i>';
            }
            
            // Toggle on click
            btn.onclick = function() {
                if (document.documentElement.classList.contains('dark-mode')) {
                    document.documentElement.classList.remove('dark-mode');
                    localStorage.darkMode = 'disabled';
                    btn.innerHTML = '<i class="fas fa-moon"></i>';
                } else {
                    document.documentElement.classList.add('dark-mode');
                    localStorage.darkMode = 'enabled';
                    btn.innerHTML = '<i class="fas fa-sun"></i>';
                }
            };
        }
    });

    // Product Modal Functionality
// Product Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('productModal');
    const modalClose = document.querySelector('.modal-close');
    
    // Product data from database
    const productsData = <?php
        $products_data = [];
        foreach ($products as $product) {
            // Parse specifications if exists
            $specs = [];
            if (!empty($product['specifications'])) {
                $specs = json_decode($product['specifications'], true);
            }
            
            $products_data[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'] ?? 'Tidak tersedia',
                'model' => $product['model'] ?? 'Tidak tersedia',
                'price' => $product['price'],
                'condition' => $product['condition'],
                'stock' => $product['stock'],
                'description' => $product['description'] ?: 'Tidak ada deskripsi untuk produk ini.',
                'specifications' => $specs,
                'warranty' => $product['warranty'] ?? '1 tahun garansi resmi',
                'category_name' => $product['category_name'] ?? 'Uncategorized',
                'image_url' => getProductImage($product['image_url'], $product['name']),
                'created_at' => date('d M Y', strtotime($product['created_at']))
            ];
        }
        echo json_encode($products_data);
    ?>;
    
    // Make products clickable
    const productCards = document.querySelectorAll('.product-card, .featured-card');
    productCards.forEach(card => {
        card.style.cursor = 'pointer';
        card.addEventListener('click', function(e) {
            // Don't open modal if clicking on add to cart button or form elements
            if (e.target.closest('.btn-add-cart') || e.target.closest('form')) {
                return;
            }
            
            // Find product ID from the card
            const productId = this.querySelector('input[name="product_id"]')?.value;
            if (productId) {
                openProductModal(productId);
            }
        });
    });
    
    // Function to open modal
    window.openProductModal = function(productId) {
        const product = productsData.find(p => p.id == productId);
        if (!product) return;
        
        // Set modal content
        document.getElementById('modalProductName').textContent = product.name;
        document.getElementById('modalProductPrice').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(product.price);
        document.getElementById('modalProductImage').src = product.image_url;
        document.getElementById('modalProductDescription').textContent = product.description;
        document.getElementById('modalProductId').value = product.id;
        
        // Set brand and model
        document.getElementById('modalProductBrand').textContent = product.brand;
        document.getElementById('modalProductModel').textContent = product.model;
        
        // Set condition
        const conditionEl = document.getElementById('modalProductCondition');
        conditionEl.textContent = product.condition === 'baru' ? 'Baru' : 'Bekas';
        conditionEl.className = 'modal-condition ' + product.condition;
        
        // Set stock
        const stockEl = document.getElementById('modalProductStock');
        stockEl.innerHTML = '<i class="fas fa-box"></i> Stok: ' + product.stock;
        const stockWarning = document.getElementById('modalStockWarning');
        if (product.stock <= 5) {
            stockWarning.style.display = 'flex';
            document.getElementById('modalStockWarningText').textContent = product.stock <= 0 ? 'Stok Habis!' : 'Stok Terbatas!';
        } else {
            stockWarning.style.display = 'none';
        }
        
        // Set category
        document.getElementById('modalProductCategory').textContent = product.category_name;
        
        // Set warranty
        document.getElementById('modalProductWarranty').textContent = product.warranty;
        
        // Set specifications
        const specsContainer = document.getElementById('modalProductSpecsList');
        specsContainer.innerHTML = '';
        
        if (Object.keys(product.specifications).length > 0) {
            for (const [key, value] of Object.entries(product.specifications)) {
                const specItem = document.createElement('li');
                specItem.innerHTML = `<i class="fas fa-check-circle"></i> <strong>${formatSpecKey(key)}:</strong> ${value}`;
                specsContainer.appendChild(specItem);
            }
        } else {
            specsContainer.innerHTML = '<li><i class="fas fa-info-circle"></i> Tidak ada spesifikasi tersedia</li>';
        }
        
        // Set max quantity for input
        const qtyInput = document.getElementById('modalQuantity');
        qtyInput.max = product.stock;
        qtyInput.value = 1;
        
        // Disable add to cart if stock is 0
        const addToCartBtn = document.querySelector('.btn-add-cart-modal');
        if (product.stock <= 0) {
            addToCartBtn.disabled = true;
            addToCartBtn.innerHTML = '<i class="fas fa-times-circle"></i> Stok Habis';
        } else {
            addToCartBtn.disabled = false;
            addToCartBtn.innerHTML = '<i class="fas fa-cart-plus"></i> Tambah ke Keranjang';
        }
        
        // Show modal
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    };
    
    // Helper function to format specification keys
    function formatSpecKey(key) {
        const keyMap = {
            'body': 'Body',
            'top': 'Top Material',
            'back_sides': 'Back & Sides',
            'neck': 'Neck',
            'fingerboard': 'Fingerboard',
            'strings': 'Strings',
            'scale': 'Scale',
            'pads': 'Pads',
            'kick': 'Kick',
            'sounds': 'Sounds',
            'kits': 'Kits',
            'metronome': 'Metronome',
            'recording': 'Recording',
            'keys': 'Keys',
            'polyphony': 'Polyphony',
            'styles': 'Styles',
            'effects': 'Effects'
        };
        return keyMap[key] || key.charAt(0).toUpperCase() + key.slice(1).replace('_', ' ');
    }
    
    // Close modal function
    function closeModal() {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Close modal when clicking X
    if (modalClose) {
        modalClose.addEventListener('click', closeModal);
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeModal();
        }
    });
    
    // Quantity buttons
        // Quantity buttons for modal
    const minusBtn = document.querySelector('.qty-btn.minus');
    const plusBtn = document.querySelector('.qty-btn.plus');
    const qtyInput = document.getElementById('modalQuantity');
    
    if (minusBtn && plusBtn && qtyInput) {
        // Remove existing event listeners to avoid duplicates
        const newMinusBtn = minusBtn.cloneNode(true);
        const newPlusBtn = plusBtn.cloneNode(true);
        minusBtn.parentNode.replaceChild(newMinusBtn, minusBtn);
        plusBtn.parentNode.replaceChild(newPlusBtn, plusBtn);
        
        newMinusBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            let val = parseInt(qtyInput.value);
            if (val > 1) {
                qtyInput.value = val - 1;
                // Trigger change event
                const changeEvent = new Event('change', { bubbles: true });
                qtyInput.dispatchEvent(changeEvent);
            }
        });
        
        newPlusBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            let val = parseInt(qtyInput.value);
            let max = parseInt(qtyInput.max);
            if (val < max) {
                qtyInput.value = val + 1;
                // Trigger change event
                const changeEvent = new Event('change', { bubbles: true });
                qtyInput.dispatchEvent(changeEvent);
            }
        });
        
        qtyInput.addEventListener('change', function() {
            let val = parseInt(this.value);
            let max = parseInt(this.max);
            let min = parseInt(this.min) || 1;
            if (isNaN(val)) val = min;
            if (val < min) this.value = min;
            if (val > max) this.value = max;
        });
    }
    
    // Handle Add to Cart from Modal - FIXED
    const addToCartForm = document.getElementById('addToCartForm');
    if (addToCartForm) {
        addToCartForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const productId = document.getElementById('modalProductId').value;
            const quantity = parseInt(document.getElementById('modalQuantity').value);
            
            if (!productId) {
                showPromoMessage('Product ID tidak ditemukan', 'error');
                return;
            }
            
            // Create form data for AJAX request
            const formData = new FormData();
            formData.append('add_to_cart', '1');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            // Disable button and show loading
            const submitBtn = addToCartForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';
            submitBtn.disabled = true;
            
            // Send AJAX request
            fetch('ajax_add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showPromoMessage(data.message, 'success');
                    // Update cart count in navbar
                    const cartCountElement = document.querySelector('.cart-count');
                    if (cartCountElement && data.cart_count !== undefined) {
                        cartCountElement.textContent = data.cart_count;
                    } else {
                        // Reload to update cart count
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    }
                    // Close modal
                    const modal = document.getElementById('productModal');
                    if (modal) {
                        modal.style.display = 'none';
                        document.body.style.overflow = 'auto';
                    }
                } else {
                    showPromoMessage(data.message, 'error');
                    if (data.require_login) {
                        setTimeout(() => {
                            window.location.href = 'login.php';
                        }, 2000);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showPromoMessage('Terjadi kesalahan, silakan coba lagi', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }
    });
    </script>
</body>
</html>