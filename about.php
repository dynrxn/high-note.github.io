<?php
// about.php - Halaman Tentang Kami
require_once 'auth.php';

// Fetch company stats from database (optional)
$stats = [
    'products' => 0,
    'customers' => 0,
    'categories' => 0,
    'years' => 2026
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1");
    $stats['products'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
    $stats['customers'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories WHERE is_active = 1");
    $stats['categories'] = $stmt->fetchColumn();
} catch (Exception $e) {
    // Use default values if database not ready
    $stats['products'] = 50;
    $stats['customers'] = 1250;
    $stats['categories'] = 10;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang High Note - Marketplace Alat Musik Modern</title>
    <meta name="description" content="High Note adalah marketplace alat musik modern yang menyediakan berbagai alat musik berkualitas dengan harga terbaik. Temukan gitar, drum, keyboard, dan aksesoris musik lainnya.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        .dark-mode .logo h1 {
            background: linear-gradient(135deg, #e2e8f0, #94a3b8) !important;
            -webkit-background-clip: text !important;
            background-clip: text !important;
            color: transparent !important;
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
            transition: all 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .btn-register {
            background: transparent;
            color: #3b82f6;
            padding: 0.6rem 1.5rem;
            border-radius: 100px;
            text-decoration: none;
            font-weight: 600;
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

        /* Dark Mode Toggle */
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
        }

        .dark-mode-toggle:hover {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            transform: scale(1.05);
        }

        /* Main Content */
        .about-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Hero Section */
        .hero-section {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 30px;
            margin-bottom: 3rem;
            color: white;
        }

        .hero-section h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
        }

        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Stats Section */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 4rem;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* About Content */
        .about-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 4rem;
        }

        .about-text h2 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .about-text p {
            color: #475569;
            margin-bottom: 1rem;
            line-height: 1.7;
        }

        .about-image {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 30px;
            padding: 3rem;
            text-align: center;
            color: white;
        }

        .about-image i {
            font-size: 6rem;
            margin-bottom: 1rem;
        }

        .about-image h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        /* Vision Mission */
        .vision-mission {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 4rem;
        }

        .vision-card, .mission-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .vision-card h3, .mission-card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .vision-card h3 i, .mission-card h3 i {
            color: #3b82f6;
        }

        .vision-card p, .mission-card p {
            color: #475569;
            line-height: 1.7;
        }

        .mission-list {
            list-style: none;
            margin-top: 1rem;
        }

        .mission-list li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #475569;
        }

        .mission-list li i {
            color: #10b981;
            font-size: 1rem;
        }

        /* Values Section */
        .values-section {
            margin-bottom: 4rem;
        }

        .values-section h2 {
            text-align: center;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .value-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .value-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .value-icon i {
            font-size: 2rem;
            color: white;
        }

        .value-card h4 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .value-card p {
            font-size: 0.85rem;
            color: #64748b;
        }

        /* Team Section */
        .team-section {
            margin-bottom: 4rem;
        }

        .team-section h2 {
            text-align: center;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .team-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
        }

        .team-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .team-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .team-avatar i {
            font-size: 3rem;
            color: white;
        }

        .team-card h4 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .team-card .position {
            color: #3b82f6;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .team-card .bio {
            font-size: 0.8rem;
            color: #64748b;
        }

        /* Contact CTA */
        .contact-cta {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            border-radius: 30px;
            padding: 3rem;
            text-align: center;
            color: white;
        }

        .contact-cta h2 {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .contact-cta p {
            margin-bottom: 1.5rem;
            opacity: 0.9;
        }

        .contact-cta .btn-contact {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .contact-cta .btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4);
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

        /* Dark Mode */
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

        .dark-mode .dark-mode-toggle {
            background: #334155;
            color: #f1f5f9;
        }

        .dark-mode .stat-card,
        .dark-mode .vision-card,
        .dark-mode .mission-card,
        .dark-mode .value-card,
        .dark-mode .team-card {
            background: #1e293b;
        }

        .dark-mode .stat-number {
            color: #f1f5f9;
        }

        .dark-mode .stat-label,
        .dark-mode .about-text p,
        .dark-mode .vision-card p,
        .dark-mode .mission-card p,
        .dark-mode .mission-list li,
        .dark-mode .value-card p,
        .dark-mode .team-card .bio {
            color: #94a3b8;
        }

        .dark-mode .about-text h2,
        .dark-mode .values-section h2,
        .dark-mode .team-section h2 {
            background: linear-gradient(135deg, #f1f5f9, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .stats-section,
            .values-grid,
            .team-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }

            .about-content {
                grid-template-columns: 1fr;
            }

            .vision-mission {
                grid-template-columns: 1fr;
            }

            .stats-section,
            .values-grid,
            .team-grid {
                grid-template-columns: 1fr;
            }

            .hero-section h1 {
                font-size: 2rem;
            }

            .hero-section p {
                font-size: 1rem;
            }

            .about-container {
                padding: 1rem;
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
                    <a href="category.php">Kategori</a>
                    <a href="about.php" class="active">Tentang</a>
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
    <div class="about-container">
        <!-- Hero Section -->
        <div class="hero-section">
            <h1>Tentang High Note</h1>
            <p>Marketplace alat musik modern yang menghubungkan pecinta musik dengan alat musik berkualitas terbaik</p>
        </div>

        <!-- Stats Section -->
        <div class="stats-section">
            <div class="stat-card">
                <i class="fas fa-guitar"></i>
                <div class="stat-number"><?php echo number_format($stats['products']); ?>+</div>
                <div class="stat-label">Produk Tersedia</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-number"><?php echo number_format($stats['customers']); ?>+</div>
                <div class="stat-label">Pelanggan Puas</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-tags"></i>
                <div class="stat-number"><?php echo $stats['categories']; ?></div>
                <div class="stat-label">Kategori Produk</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-calendar"></i>
                <div class="stat-number">2026</div>
                <div class="stat-label">Tahun Berdiri</div>
            </div>
        </div>

        <!-- About Content -->
        <div class="about-content">
            <div class="about-text">
                <h2>Siapa Kami?</h2>
                <p>High Note adalah platform marketplace yang khusus menjual berbagai alat musik berkualitas. Didirikan pada tahun 2026 di Bandung, Indonesia, High Note hadir untuk memenuhi kebutuhan para musisi, studio musik, sekolah musik, dan kolektor alat musik di seluruh Indonesia.</p>
                <p>Kami percaya bahwa musik adalah bahasa universal yang dapat menyatukan orang dari berbagai latar belakang. Oleh karena itu, High Note berkomitmen untuk menyediakan akses mudah ke alat musik berkualitas dengan harga terbaik dan pelayanan yang memuaskan.</p>
                <p>Dengan dukungan tim yang berpengalaman di bidang musik dan e-commerce, kami terus berinovasi untuk memberikan pengalaman berbelanja yang aman, nyaman, dan menyenangkan bagi seluruh pelanggan setia High Note.</p>
            </div>
            <div class="about-image">
                <i class="fas fa-music"></i>
                <h3>Where Music Finds Its Home</h3>
                <p>Bergabunglah dengan ribuan musisi yang sudah percaya dengan High Note</p>
            </div>
        </div>

        <!-- Vision & Mission -->
        <div class="vision-mission">
            <div class="vision-card">
                <h3><i class="fas fa-eye"></i> Visi</h3>
                <p>Menjadi marketplace alat musik nomor satu di Indonesia yang terpercaya, inovatif, dan menjadi mitra utama bagi seluruh pecinta musik tanah air.</p>
            </div>
            <div class="mission-card">
                <h3><i class="fas fa-bullseye"></i> Misi</h3>
                <ul class="mission-list">
                    <li><i class="fas fa-check-circle"></i> Menyediakan berbagai pilihan alat musik berkualitas dari merek ternama</li>
                    <li><i class="fas fa-check-circle"></i> Memberikan harga terbaik dan transparan tanpa biaya tersembunyi</li>
                    <li><i class="fas fa-check-circle"></i> Memastikan 100% produk original dengan garansi resmi</li>
                    <li><i class="fas fa-check-circle"></i> Memberikan pengalaman belanja yang mudah, aman, dan menyenangkan</li>
                    <li><i class="fas fa-check-circle"></i> Mendukung perkembangan industri musik Indonesia</li>
                </ul>
            </div>
        </div>

        <!-- Core Values -->
        <div class="values-section">
            <h2>Nilai-Nilai Kami</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h4>Terpercaya</h4>
                    <p>Kami menjamin keaslian produk dan keamanan setiap transaksi</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h4>Pelayanan Terbaik</h4>
                    <p>Customer service siap membantu 24/7 dengan ramah dan profesional</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-lightbulb"></i>
                    </div>
                    <h4>Inovatif</h4>
                    <p>Terus berinovasi untuk memberikan fitur terbaik bagi pengguna</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h4>Komunitas</h4>
                    <p>Membangun komunitas musisi yang saling mendukung dan berbagi</p>
                </div>
            </div>
        </div>

        <!-- Team Section -->
        <div class="team-section">
            <h2>Tim Kami</h2>
            <div class="team-grid">
                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h4>John Doe</h4>
                    <div class="position">CEO & Founder</div>
                    <div class="bio">Pecinta musik dengan pengalaman 10+ tahun di industri musik</div>
                </div>
                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h4>Jane Doe</h4>
                    <div class="position">Head of Operations</div>
                    <div class="bio">Ahli operasional yang memastikan semua berjalan lancar</div>
                </div>
                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h4>John Wesker</h4>
                    <div class="position">Product Curator</div>
                    <div class="bio">Memastikan setiap produk yang masuk berkualitas terbaik</div>
                </div>
                <div class="team-card">
                    <div class="team-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h4>Putri Redfield</h4>
                    <div class="position">Customer Happiness</div>
                    <div class="bio">Memastikan setiap pelanggan merasa puas dan bahagia</div>
                </div>
            </div>
        </div>

        <!-- Contact CTA -->
        <div class="contact-cta">
            <h2>Siap Memulai Perjalanan Musikmu?</h2>
            <p>Bergabunglah dengan ribuan musisi yang sudah berbelanja di High Note</p>
            <a href="contact.php" class="btn-contact">
                <i class="fas fa-envelope"></i>
                Hubungi Kami
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>Tentang High Note</h3>
                <p><i class="fas fa-music"></i> Marketplace alat musik terpercaya di Indonesia</p>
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

    <script>
    // Dark Mode Toggle - FIXED for contact.php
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
        
        // Get button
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
            });
            
            // Make sure button is clickable
            newBtn.style.cursor = 'pointer';
            newBtn.style.pointerEvents = 'auto';
            newBtn.style.zIndex = '9999';
        }
    })();
</script>
</body>
</html>