<?php
// category.php - Halaman kategori dengan filter dan pagination
require_once 'auth.php';

// Function to get valid product image
function getProductImageUrl($image_url, $product_name, $category_name = '') {
    if (empty($image_url)) {
        return 'https://placehold.co/400x300/3b82f6/white?text=' . urlencode(substr($product_name, 0, 25));
    }
    return $image_url;
}

// Get category slug from URL
$category_slug = $_GET['slug'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$condition = $_GET['condition'] ?? '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get current category info
$current_category = null;
if ($category_slug) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
    $stmt->execute([$category_slug]);
    $current_category = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all categories for sidebar
$categories = [];
$stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build query for products
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_active = 1";

$count_sql = "SELECT COUNT(*) FROM products p WHERE p.is_active = 1";
$params = [];

// Apply category filter
if ($current_category) {
    $sql .= " AND p.category_id = ?";
    $count_sql .= " AND p.category_id = ?";
    $params[] = $current_category['id'];
}

// Apply search filter
if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Apply price filter
if ($min_price !== '' && is_numeric($min_price) && $min_price > 0) {
    $sql .= " AND p.price >= ?";
    $count_sql .= " AND p.price >= ?";
    $params[] = (float)$min_price;
}
if ($max_price !== '' && is_numeric($max_price) && $max_price > 0) {
    $sql .= " AND p.price <= ?";
    $count_sql .= " AND p.price <= ?";
    $params[] = (float)$max_price;
}

// Apply condition filter
if ($condition && in_array($condition, ['baru', 'bekas'])) {
    $sql .= " AND p.condition = ?";
    $count_sql .= " AND p.condition = ?";
    $params[] = $condition;
}

// Apply sorting
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY p.name DESC";
        break;
    case 'oldest':
        $sql .= " ORDER BY p.created_at ASC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Add pagination
$sql .= " LIMIT " . (int)$per_page . " OFFSET " . (int)$offset;

// Get total products count
try {
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_products = $stmt->fetchColumn();
} catch (Exception $e) {
    $total_products = 0;
}

$total_pages = $total_products > 0 ? ceil($total_products / $per_page) : 1;

// Get products
$products = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $products = [];
}

// Handle add to cart
$alert_message = '';
$alert_type = '';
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
    <title><?php echo $current_category ? htmlspecialchars($current_category['name']) : ($search ? 'Hasil Pencarian: ' . htmlspecialchars($search) : 'Kategori Produk'); ?> - High Note</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        /* Navbar Styles */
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
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -5px;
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

        .cart-icon {
            position: relative;
            font-size: 1.3rem;
            color: #475569;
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

        /* Category Page Layout */
        .category-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Dark Mode Sort Select */
.dark-mode .sort-select {
    background: #334155 !important;
    border: 1px solid #475569 !important;
    color: #f1f5f9 !important;
    border-radius: 10px;
    padding: 0.5rem 2rem 0.5rem 1rem;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23cbd5e1'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 1rem;
}

.dark-mode .sort-select:hover {
    border-color: #60a5fa !important;
}

.dark-mode .sort-select:focus {
    outline: none !important;
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
}

.dark-mode .sort-select option {
    background: #1e293b !important;
    color: #f1f5f9 !important;
}

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            color: #64748b;
            font-size: 0.9rem;
            flex-wrap: wrap;
        }

        .breadcrumb a {
            color: #3b82f6;
            text-decoration: none;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.5rem;
        }

        /* Layout Grid */
        .category-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
        }

        /* Sidebar Filters */
        .filters-sidebar {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 100px;
            height: fit-content;
        }

        .filter-section {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .filter-section:last-child {
            border-bottom: none;
        }

        .filter-title {
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #1e293b;
        }

        .filter-title i {
            color: #3b82f6;
        }

        .category-list {
            list-style: none;
        }

        .category-list li {
            margin-bottom: 0.75rem;
        }

        .category-list a {
            text-decoration: none;
            color: #475569;
            display: block;
            transition: all 0.3s;
        }

        .category-list a:hover,
        .category-list a.active {
            color: #3b82f6;
            font-weight: 600;
        }

        /* Price Range - Fix overflow */
.price-range {
    display: flex;
    gap: 0.5rem;
    align-items: center;
    width: 100%;
}

.price-input {
    flex: 1;
    min-width: 0;
    width: auto;
    padding: 0.5rem;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.85rem;
    box-sizing: border-box;
}

/* Dark mode fix */
.dark-mode .price-input {
    background: #334155;
    border-color: #475569;
    color: #f1f5f9;
}

.dark-mode .price-range span {
    color: #94a3b8;
}

        .condition-options {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .condition-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .filter-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-filter, .btn-reset {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }

        .btn-filter {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
        }

        .btn-reset {
            background: #f1f5f9;
            color: #475569;
        }

        /* Products Section */
        .products-section {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .sorting-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .result-count {
            color: #64748b;
        }

        .sort-select {
            padding: 0.5rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: white;
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .product-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 30px rgba(0, 0, 0, 0.1);
        }
        /* Product Cards - Fix white outline in dark mode */
.dark-mode .product-card {
    background: #1e293b !important;
    border: 1px solid #334155 !important;
    border-radius: 16px;
    transition: all 0.3s;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2) !important;
}

.dark-mode .product-card:hover {
    transform: translateY(-5px);
    border-color: #3b82f6 !important;
    box-shadow: 0 20px 30px rgba(0, 0, 0, 0.3) !important;
}

/* Remove any white outline */
.dark-mode .product-card:focus,
.dark-mode .product-card:active {
    outline: none !important;
}

/* Product image container */
.dark-mode .product-image {
    background: #0f172a !important;
    border-bottom: 1px solid #334155 !important;
}

/* Product info section */
.dark-mode .product-info {
    background: #1e293b !important;
}

/* Product category */
.dark-mode .product-category {
    color: #60a5fa !important;
}

/* Product name */
.dark-mode .product-name {
    color: #f1f5f9 !important;
}

/* Product price */
.dark-mode .product-price {
    color: #60a5fa !important;
}

/* Product meta */
.dark-mode .product-meta {
    color: #94a3b8 !important;
}

/* Condition badges */
.dark-mode .product-condition.condition-baru {
    background: #064e3b !important;
    color: #34d399 !important;
    border: none !important;
}

.dark-mode .product-condition.condition-bekas {
    background: #451a03 !important;
    color: #fbbf24 !important;
    border: none !important;
}

/* Stock info */
.dark-mode .product-stock {
    color: #94a3b8 !important;
}

/* Add to cart button */
.dark-mode .btn-add-cart {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    color: white !important;
    border: none !important;
}

.dark-mode .btn-add-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
}

.dark-mode .btn-add-cart:disabled {
    opacity: 0.5;
    background: #475569 !important;
}

        .product-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 600;
            z-index: 1;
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
            transition: transform 0.5s;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-info {
            padding: 1rem;
        }

        .product-category {
            color: #3b82f6;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .product-name {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .product-price {
            font-size: 1.25rem;
            font-weight: 800;
            color: #3b82f6;
            margin-bottom: 0.5rem;
        }

        .product-meta {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .product-condition {
            padding: 0.2rem 0.5rem;
            border-radius: 100px;
            font-size: 0.7rem;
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
            font-size: 0.75rem;
        }

        .btn-add-cart {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-add-cart:hover {
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            color: #475569;
            transition: all 0.3s;
        }

        .pagination a:hover, .pagination a.active {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            border-color: transparent;
        }

        /* Footer */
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

        .copyright {
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
        }

        /* Alert */
        .alert {
            position: fixed;
            top: 100px;
            right: 20px;
            background: white;
            padding: 1rem 2rem;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            border-left: 4px solid #10b981;
        }

        /* Dark Mode */
        .dark-mode body {
            background: #0f172a;
        }

        .dark-mode .filters-sidebar,
        .dark-mode .products-section,
        .dark-mode .product-card {
            background: #1e293b;
        }

        .dark-mode .product-name {
            color: #f1f5f9;
        }

        .dark-mode .filter-title,
        .dark-mode .category-list a {
            color: #cbd5e1;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .category-layout {
                grid-template-columns: 1fr;
            }
            .filters-sidebar {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
            }
            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }
            .category-container {
                padding: 0 1rem;
            }
            .products-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Reset Button Dark Mode */
.dark-mode .btn-reset {
    background: #334155 !important;
    color: #cbd5e1 !important;
    border: 1px solid #475569 !important;
    transition: all 0.3s ease;
}

.dark-mode .btn-reset:hover {
    background: #475569 !important;
    color: #f1f5f9 !important;
    border-color: #60a5fa !important;
    transform: translateY(-2px);
}

.dark-mode .btn-reset:active {
    transform: translateY(0);
}

/* Filter Button juga sekalian */
.dark-mode .btn-filter {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    color: white !important;
    border: none !important;
}

.dark-mode .btn-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
}

/* Filter Actions Container */
.dark-mode .filter-actions {
    display: flex;
    gap: 0.75rem;
    margin-top: 1rem;
}

.dark-mode .filter-actions .btn-filter,
.dark-mode .filter-actions .btn-reset {
    flex: 1;
    padding: 0.75rem 1rem;
    border-radius: 10px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.dark-mode .filter-actions .btn-reset i,
.dark-mode .filter-actions .btn-filter i {
    font-size: 0.85rem;
}

/* Dark Mode - Page Header */
.dark-mode .page-header h1 {
    background: linear-gradient(135deg, #ffffff, #93c5fd) !important;
    -webkit-background-clip: text !important;
    background-clip: text !important;
    color: transparent !important;
    font-weight: 800;
}

/* Alternatif dengan warna solid lebih terang */
.dark-mode .page-header h1 {
    color: #f8fafc !important;
    background: none !important;
    -webkit-background-clip: unset !important;
    background-clip: unset !important;
}

.dark-mode .page-header p {
    color: #cbd5e1 !important;
}

/* Hilangkan spinner di semua browser */
.price-input[type="number"] {
    -moz-appearance: textfield; /* Firefox */
    appearance: textfield;
}

.price-input[type="number"]::-webkit-inner-spin-button,
.price-input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    display: none;
    margin: 0;
}

/* Styling Radio Button */
.condition-option {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    position: relative;
    padding: 0.25rem 0;
}

.condition-option input[type="radio"] {
    appearance: none;
    -webkit-appearance: none;
    width: 18px;
    height: 18px;
    border: 2px solid #cbd5e1;
    border-radius: 50%;
    margin: 0;
    position: relative;
    cursor: pointer;
    transition: all 0.2s ease;
}

.condition-option input[type="radio"]:checked {
    border-color: #3b82f6;
    background-color: #3b82f6;
    box-shadow: inset 0 0 0 3px white;
}

.condition-option input[type="radio"]:hover {
    border-color: #60a5fa;
}

.condition-option label {
    color: #475569;
    font-size: 0.9rem;
    cursor: pointer;
    transition: color 0.2s;
}

.condition-option:hover label {
    color: #3b82f6;
}

/* Dark Mode - Radio Button */
.dark-mode .condition-option input[type="radio"] {
    border-color: #64748b;
    background-color: #334155;
}

.dark-mode .condition-option input[type="radio"]:checked {
    border-color: #60a5fa;
    background-color: #60a5fa;
    box-shadow: inset 0 0 0 3px #1e293b;
}

.dark-mode .condition-option input[type="radio"]:hover {
    border-color: #93c5fd;
}

.dark-mode .condition-option label {
    color: #cbd5e1;
}

.dark-mode .condition-option:hover label {
    color: #60a5fa;
}

/* Product Modal Styles */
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

.modal-image {
    background: #f1f5f9;
    border-radius: 16px;
    overflow: hidden;
    position: sticky;
    top: 0;
    height: 220px;
}

.modal-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.modal-image:hover img {
    transform: scale(1.05);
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

.dark-mode .modal-image {
    background: #0f172a;
}

@media (max-width: 640px) {
    .modal-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .modal-image {
        position: static;
        height: 200px;
        max-width: 100%;
        margin: 0 auto;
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
                    <a href="index.php">Home</a>
                    <a href="category.php" class="active">Kategori</a>
                    <a href="about.php">Tentang</a>
                    <a href="contact.php">Kontak</a>
                </div>
                <?php if (isLoggedIn()): ?>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?php echo getCartCount(); ?></span>
                </a>
                <?php endif; ?>
                
                <button type="button" id="darkModeToggle" class="dark-mode-toggle">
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

    <!-- Main Content -->
    <div class="category-container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <i class="fas fa-chevron-right"></i>
            <?php if ($current_category): ?>
                <a href="category.php">Kategori</a>
                <i class="fas fa-chevron-right"></i>
                <span><?php echo htmlspecialchars($current_category['name']); ?></span>
            <?php elseif ($search): ?>
                <span>Pencarian: <?php echo htmlspecialchars($search); ?></span>
            <?php else: ?>
                <span>Semua Produk</span>
            <?php endif; ?>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <?php if ($current_category): ?>
                    <?php echo htmlspecialchars($current_category['name']); ?>
                <?php elseif ($search): ?>
                    Hasil Pencarian: "<?php echo htmlspecialchars($search); ?>"
                <?php else: ?>
                    Semua Produk
                <?php endif; ?>
            </h1>
            <p>Temukan berbagai alat musik berkualitas dengan harga terbaik</p>
        </div>

        <!-- Category Layout -->
        <div class="category-layout">
            <!-- Sidebar Filters -->
            <aside class="filters-sidebar">
                <form method="GET" id="filterForm">
                    <?php if ($category_slug): ?>
                        <input type="hidden" name="slug" value="<?php echo htmlspecialchars($category_slug); ?>">
                    <?php endif; ?>
                    
                    <div class="filter-section">
                        <div class="filter-title"><i class="fas fa-tags"></i> Kategori</div>
                        <ul class="category-list">
                            <li><a href="category.php" <?php echo !$current_category && !$search ? 'class="active"' : ''; ?>>Semua Produk</a></li>
                            <?php foreach ($categories as $cat): ?>
                            <li><a href="category.php?slug=<?php echo urlencode($cat['slug']); ?>" <?php echo ($current_category && $current_category['id'] == $cat['id']) ? 'class="active"' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <div class="filter-section">
                        <div class="filter-title"><i class="fas fa-dollar-sign"></i> Rentang Harga</div>
                        <div class="price-range">
                            <input type="number" name="min_price" class="price-input" placeholder="Min" value="<?php echo htmlspecialchars($min_price); ?>">
                            <span>-</span>
                            <input type="number" name="max_price" class="price-input" placeholder="Max" value="<?php echo htmlspecialchars($max_price); ?>">
                        </div>
                    </div>
                    
                    <div class="filter-section">
                        <div class="filter-title"><i class="fas fa-check-circle"></i> Kondisi</div>
                        <div class="condition-options">
                            <label class="condition-option"><input type="radio" name="condition" value="baru" <?php echo $condition == 'baru' ? 'checked' : ''; ?>> Baru</label>
                            <label class="condition-option"><input type="radio" name="condition" value="bekas" <?php echo $condition == 'bekas' ? 'checked' : ''; ?>> Bekas</label>
                            <label class="condition-option"><input type="radio" name="condition" value="" <?php echo !$condition ? 'checked' : ''; ?>> Semua</label>
                        </div>
                    </div>
                    
                    <?php if ($search): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
                        <a href="category.php<?php echo $category_slug ? '?slug=' . urlencode($category_slug) : ''; ?>" class="btn-reset"><i class="fas fa-undo"></i> Reset</a>
                    </div>
                </form>
            </aside>

            <!-- Products Section -->
            <div class="products-section">
                <div class="sorting-bar">
                    <div class="result-count">Menampilkan <strong><?php echo count($products); ?></strong> dari <strong><?php echo $total_products; ?></strong> produk</div>
                    <select class="sort-select" id="sortSelect">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                        <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Terlama</option>
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Harga Terendah</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Harga Tertinggi</option>
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Nama A-Z</option>
                        <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Nama Z-A</option>
                    </select>
                </div>

                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>Tidak ada produk ditemukan</h3>
                        <p>Coba filter lain atau lihat semua produk</p>
                        <a href="category.php" class="btn-filter" style="display: inline-block; text-decoration: none;">Lihat Semua Produk</a>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="<?php echo getProductImageUrl($product['image_url'] ?? '', $product['name'] ?? 'Product'); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name'] ?? 'Product'); ?>"
                                     onerror="this.src='https://placehold.co/400x300/3b82f6/white?text=No+Image'">
                            </div>
                            <div class="product-info">
                                <div class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></div>
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name'] ?? 'No Name'); ?></h3>
                                <div class="product-price">Rp <?php echo isset($product['price']) ? number_format($product['price'], 0, ',', '.') : '0'; ?></div>
                                <div class="product-meta">
                                    <span class="product-condition condition-<?php echo $product['condition'] ?? 'baru'; ?>"><?php echo ($product['condition'] ?? 'baru') == 'baru' ? 'Baru' : 'Bekas'; ?></span>
                                    <span class="product-stock"><i class="fas fa-box"></i> Stok: <?php echo $product['stock'] ?? 0; ?></span>
                                </div>
                                <?php if (isLoggedIn()): ?>
                                <form method="POST">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" name="add_to_cart" class="btn-add-cart" <?php echo ($product['stock'] ?? 0) < 1 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-cart-plus"></i> <?php echo ($product['stock'] ?? 0) < 1 ? 'Stok Habis' : 'Tambah ke Keranjang'; ?>
                                    </button>
                                </form>
                                <?php else: ?>
                                <a href="login.php" class="btn-add-cart" style="text-decoration: none;">Login untuk Membeli</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>"><i class="fas fa-chevron-left"></i></a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>"><i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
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

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Tentang High Note</h3>
                <p><i class="fas fa-music"></i> Marketplace alat musik terpercaya</p>
                <p><i class="fas fa-check-circle"></i> 100% Produk Original</p>
            </div>
            <div class="footer-section">
                <h3>Kontak</h3>
                <p><i class="fas fa-phone"></i> +62 1234-5678</p>
                <p><i class="fas fa-envelope"></i> support@highnote.com</p>
            </div>
        </div>
        <div class="copyright">&copy; 2026 High Note Marketplace. All rights reserved.</div>
    </footer>

    <?php if ($alert_message): ?>
    <div class="alert" id="alertMessage">
        <i class="fas fa-check-circle"></i> <?php echo $alert_message; ?>
    </div>
    <script>setTimeout(() => { document.getElementById('alertMessage')?.remove(); }, 3000);</script>
    <?php endif; ?>

    <script>
        // Dark Mode Toggle
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.documentElement.classList.add('dark-mode');
            document.getElementById('darkModeToggle').innerHTML = '<i class="fas fa-sun"></i>';
        }
        document.getElementById('darkModeToggle').addEventListener('click', function() {
            if (document.documentElement.classList.contains('dark-mode')) {
                document.documentElement.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'disabled');
                this.innerHTML = '<i class="fas fa-moon"></i>';
            } else {
                document.documentElement.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'enabled');
                this.innerHTML = '<i class="fas fa-sun"></i>';
            }
        });

        // Sort functionality
        document.getElementById('sortSelect').addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', this.value);
            url.searchParams.delete('page');
            window.location.href = url.toString();
        });

        // Product Modal Functionality for Category Page (SAME AS INDEX.PHP)
// Product Modal Functionality for Category Page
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
                'image_url' => $product['image_url'] ?: 'https://placehold.co/400x400/3b82f6/white?text=' . urlencode(substr($product['name'], 0, 20))
            ];
        }
        echo json_encode($products_data);
    ?>;
    
    // Make products clickable
    const productCards = document.querySelectorAll('.product-card');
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
            'effects': 'Effects',
            'type': 'Type',
            'polar_pattern': 'Polar Pattern',
            'frequency_response': 'Frequency Response',
            'impedance': 'Impedance',
            'connector': 'Connector',
            'sensitivity': 'Sensitivity',
            'driver_unit': 'Driver Unit',
            'maximum_input': 'Maximum Input',
            'cable_length': 'Cable Length',
            'plug_type': 'Plug Type',
            'pickups': 'Pickups',
            'controls': 'Controls',
            'bridge': 'Bridge',
            'hardware': 'Hardware',
            'touch_sensitivity': 'Touch Sensitivity',
            'sound_generator': 'Sound Generator',
            'max_polyphony': 'Max Polyphony',
            'bluetooth': 'Bluetooth',
            'speakers': 'Speakers',
            'power_supply': 'Power Supply',
            'power_consumption': 'Power Consumption',
            'dimensions': 'Dimensions',
            'weight': 'Weight',
            'accessories': 'Accessories'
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
    const minusBtn = document.querySelector('.qty-btn.minus');
    const plusBtn = document.querySelector('.qty-btn.plus');
    const qtyInput = document.getElementById('modalQuantity');
    
    if (minusBtn && plusBtn && qtyInput) {
        minusBtn.addEventListener('click', function() {
            let val = parseInt(qtyInput.value);
            if (val > 1) {
                qtyInput.value = val - 1;
            }
        });
        
        plusBtn.addEventListener('click', function() {
            let val = parseInt(qtyInput.value);
            let max = parseInt(qtyInput.max);
            if (val < max) {
                qtyInput.value = val + 1;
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
    
    // Handle Add to Cart from Modal
    const addToCartForm = document.getElementById('addToCartForm');
    if (addToCartForm) {
        addToCartForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const productId = document.getElementById('modalProductId').value;
            const quantity = document.getElementById('modalQuantity').value;
            
            if (!productId) {
                alert('Product ID tidak ditemukan');
                return;
            }
            
            // Create form data
            const formData = new FormData();
            formData.append('add_to_cart', '1');
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            // Disable button
            const submitBtn = addToCartForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';
            submitBtn.disabled = true;
            
            // Send AJAX request to same page
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                // Show success message
                const alert = document.createElement('div');
                alert.className = 'alert';
                alert.innerHTML = '<i class="fas fa-check-circle"></i> Produk berhasil ditambahkan ke keranjang!';
                alert.style.cssText = `
                    position: fixed;
                    top: 100px;
                    right: 20px;
                    background: white;
                    padding: 1rem 2rem;
                    border-radius: 12px;
                    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
                    z-index: 10000;
                    border-left: 4px solid #10b981;
                `;
                document.body.appendChild(alert);
                
                setTimeout(() => {
                    alert.remove();
                }, 3000);
                
                // Update cart count
                const cartCountElement = document.querySelector('.cart-count');
                if (cartCountElement) {
                    location.reload();
                }
                
                // Close modal
                closeModal();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan, silakan coba lagi');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    }
});
    </script>
</body>
</html>