<?php 
require_once 'auth.php';
require_once 'image_helper.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $cart_id = $_POST['cart_id'] ?? 0;

        switch ($_POST['action']) {
            case 'update':
                $quantity = max(1, (int)($_POST['quantity'] ?? 1));
                $stmt = $pdo->prepare("UPDATE carts SET quantity = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
                break;

            case 'remove':
                $stmt = $pdo->prepare("DELETE FROM carts WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $_SESSION['user_id']]);
                break;

            case 'checkout':
                header('Location: checkout.php');
                exit;
        }
    }
}

$cart_items = [];
$total_price = 0;
$total_items = 0;

try {
    $stmt = $pdo->prepare("SELECT c.id as cart_id, c.quantity, p.id, p.name, p.slug, p.price, p.condition, p.stock, p.image_url, c.created_at
    FROM carts c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cart_items as $item) {
        $total_price += $item['price'] * $item['quantity'];
        $total_items += $item['quantity'];
    }
} catch (Exception $e) {
    $cart_items = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - High Note</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dark-mode.css">
    <style>
        /* Your existing styles here */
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
            transition: background-color 0.3s ease, color 0.3s ease;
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
            transition: all 0.3s ease;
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
            transition: all 0.3s ease;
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
            transition: color 0.3s;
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

        .btn-logout {
            color: #ef4444;
            text-decoration: none;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 100px;
        }

        /* Cart Container */
        .cart-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-title i {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .cart-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
        }

        .cart-items {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .cart-header {
            display: grid;
            grid-template-columns: 3fr 1fr 1fr 0.5fr;
            padding: 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 700;
            color: #475569;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 3fr 1fr 1fr 0.5fr;
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            align-items: center;
            transition: all 0.3s;
        }

        .product-info {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .product-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            overflow: hidden;
            background: #f1f5f9;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-details h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .product-price {
            font-weight: 700;
            color: #3b82f6;
            font-size: 1.1rem;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            width: 32px;
            height: 32px;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .quantity-btn:hover {
            background: #3b82f6;
            color: white;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 0.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .item-total {
            font-weight: 800;
            font-size: 1.1rem;
            color: #1e293b;
        }

        .remove-btn {
            background: none;
            border: none;
            color: #ef4444;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
        }

        .cart-summary {
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 100px;
            transition: all 0.3s ease;
        }

        .summary-title {
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            color: #475569;
        }

        .summary-row.total {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid #e2e8f0;
            font-size: 1.25rem;
            font-weight: 800;
            color: #1e293b;
        }

        .checkout-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 1.5rem;
        }

        .empty-cart {
            background: white;
            border-radius: 24px;
            padding: 4rem;
            text-align: center;
        }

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

        @media (max-width: 768px) {
            .cart-grid {
                grid-template-columns: 1fr;
            }
            
            .cart-header {
                display: none;
            }
            
            .cart-item {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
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

.copyright {
    text-align: center;
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    color: #94a3b8;
}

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

/* Dark Mode Toggle Button */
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

@media (max-width: 768px) {
    .dark-mode-toggle {
        width: 35px;
        height: 35px;
        font-size: 1rem;
    }
}

/* Dark Mode Styles for Cart */
.dark-mode body {
    background: #0f172a;
    color: #f1f5f9;
}

.dark-mode .navbar {
    background: rgba(15, 23, 42, 0.95);
    border-bottom-color: #334155;
}

.dark-mode .nav-links a {
    color: #cbd5e1;
}

.dark-mode .nav-links a.active {
    color: #f1f5f9;
}

.dark-mode .username {
    background: #334155;
    color: #f1f5f9;
}

.dark-mode .cart-items,
.dark-mode .cart-summary,
.dark-mode .empty-cart {
    background: #1e293b !important;
}

.dark-mode .cart-header {
    background: #334155 !important;
    color: #cbd5e1 !important;
}

.dark-mode .cart-item {
    border-bottom-color: #334155;
}

.dark-mode .product-details h3 {
    color: #f1f5f9;
}

.dark-mode .item-total {
    color: #f1f5f9;
}

.dark-mode .quantity-btn {
    background: #334155 !important;
    border-color: #475569 !important;
    color: #f1f5f9 !important;
}

.dark-mode .quantity-input {
    background: #334155;
    border-color: #475569;
    color: #f1f5f9;
}

.dark-mode .remove-btn {
    color: #f87171;
}

.dark-mode .remove-btn:hover {
    background: #7f1d1d;
}

.dark-mode .summary-title {
    border-bottom-color: #334155;
    color: #f1f5f9;
}

.dark-mode .summary-row {
    color: #94a3b8;
}

.dark-mode .summary-row.total {
    border-top-color: #334155;
    color: #f1f5f9;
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
    position: relative;
    z-index: 9999 !important;
    pointer-events: auto !important;
}

.dark-mode-toggle:hover {
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    color: white;
    transform: scale(1.05);
}

.dark-mode .logo i {
    color: #60a5fa;
}

.dark-mode .logo h1 {
    color: #ffffff !important;
    background: none !important;
    -webkit-background-clip: unset !important;
    background-clip: unset !important;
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
                    <a href="category.php">Kategori</a>
                    <a href="about.php">Tentang</a>
                    <a href="contact.php">Kontak</a>
                </div>
                <a href="cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?php echo getCartCount(); ?></span>
                </a>
                
                <!-- Dark Mode Toggle Button -->
                <button id="darkModeToggle" class="dark-mode-toggle">
                    <i class="fas fa-moon"></i>
                </button>
                
                <div class="user-menu">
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
                </div>
            </div>
        </div>
    </nav>

    <div class="cart-container">
        <div class="page-title">
            <i class="fas fa-shopping-cart"></i>
            Keranjang Belanja
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Keranjang belanjamu kosong</h3>
                <p>Yuk, mulai belanja alat musik impianmu!</p>
                <a href="index.php" class="checkout-btn" style="display: inline-block; text-decoration: none;">
                    <i class="fas fa-music"></i> Belanja Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="cart-grid">
                <div class="cart-items">
                    <div class="cart-header">
                        <span>Produk</span>
                        <span>Harga</span>
                        <span>Jumlah</span>
                        <span>Total</span>
                    </div>
                    
                    <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="product-info">
                            <div class="product-image">
    <img src="<?php echo getProductImage($item['image_url'], $item['name']); ?>" 
         alt="<?php echo htmlspecialchars($item['name']); ?>"
         onerror="this.onerror=null; this.src='https://placehold.co/400x400/3b82f6/white?text=' + encodeURIComponent('<?php echo htmlspecialchars($item['name']); ?>')">
</div>
                            <div class="product-details">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <small><?php echo $item['condition'] == 'baru' ? 'Baru' : 'Bekas'; ?></small>
                            </div>
                        </div>
                        <div class="product-price">
                            Rp <?php echo number_format($item['price'], 0, ',', '.'); ?>
                        </div>
                        <div class="quantity-control">
                            <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['cart_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" class="quantity-input" id="qty_<?php echo $item['cart_id']; ?>" 
                                   value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>"
                                   onchange="updateQuantity(<?php echo $item['cart_id']; ?>, this.value)">
                            <button class="quantity-btn" onclick="updateQuantity(<?php echo $item['cart_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div class="item-total">
                            Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>
                        </div>
                        <button class="remove-btn" onclick="removeFromCart(<?php echo $item['cart_id']; ?>)">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-title">Ringkasan Belanja</div>
                    <div class="summary-row">
                        <span>Total Barang (<?php echo $total_items; ?>)</span>
                        <span>Rp <?php echo number_format($total_price, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Belanja</span>
                        <span>Rp <?php echo number_format($total_price, 0, ',', '.'); ?></span>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="checkout">
                        <button type="submit" class="checkout-btn">
                            <i class="fas fa-credit-card"></i> Lanjut ke Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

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

    <script src="dark-mode.js"></script>
    <script>
        function updateQuantity(cartId, newQuantity) {
            newQuantity = parseInt(newQuantity);
            if (isNaN(newQuantity) || newQuantity < 1) return;
            
            const formData = new FormData();
            formData.append('action', 'update');
            formData.append('cart_id', cartId);
            formData.append('quantity', newQuantity);
            
            fetch('cart.php', {
                method: 'POST',
                body: formData
            }).then(() => location.reload());
        }
        
        function removeFromCart(cartId) {
            if (confirm('Hapus produk ini dari keranjang?')) {
                const formData = new FormData();
                formData.append('action', 'remove');
                formData.append('cart_id', cartId);
                
                fetch('cart.php', {
                    method: 'POST',
                    body: formData
                }).then(() => location.reload());
            }
        }
    </script>
    <script>
    // Dark Mode Toggle - FIXED
    (function() {
        // Function to set dark mode
        function setDarkMode(isDark) {
            if (isDark) {
                document.documentElement.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                document.documentElement.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'disabled');
            }
        }
        
        // Function to update button icon
        function updateButtonIcon(btn, isDark) {
            if (btn) {
                if (isDark) {
                    btn.innerHTML = '<i class="fas fa-sun"></i>';
                } else {
                    btn.innerHTML = '<i class="fas fa-moon"></i>';
                }
            }
        }
        
        // Load saved preference
        const savedMode = localStorage.getItem('darkMode');
        const isDarkMode = savedMode === 'enabled';
        setDarkMode(isDarkMode);
        
        // Get button and update icon
        const toggleBtn = document.getElementById('darkModeToggle');
        updateButtonIcon(toggleBtn, isDarkMode);
        
        // Add click event
        if (toggleBtn) {
            // Remove any existing event listeners
            const newBtn = toggleBtn.cloneNode(true);
            toggleBtn.parentNode.replaceChild(newBtn, toggleBtn);
            
            newBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const isCurrentlyDark = document.documentElement.classList.contains('dark-mode');
                
                if (isCurrentlyDark) {
                    setDarkMode(false);
                    updateButtonIcon(this, false);
                } else {
                    setDarkMode(true);
                    updateButtonIcon(this, true);
                }
                
                console.log('Dark mode toggled:', !isCurrentlyDark);
            });
            
            // Make sure button is clickable
            newBtn.style.cursor = 'pointer';
            newBtn.style.pointerEvents = 'auto';
        } else {
            console.log('Dark mode toggle button not found!');
        }
    })();
</script>
</body>
</html>