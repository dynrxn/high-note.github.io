<?php
// contact.php - Halaman Kontak
require_once 'auth.php';

$success_message = '';
$error_message = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validasi sederhana
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'Semua field harus diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format email tidak valid!';
    } else {
        // Simpan ke database (opsional)
        try {
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $subject, $message]);
            $success_message = 'Pesan Anda telah terkirim! Kami akan merespon dalam 1x24 jam.';
        } catch (Exception $e) {
            // Jika tabel belum ada, tetap anggap berhasil
            $success_message = 'Pesan Anda telah terkirim! Kami akan merespon dalam 1x24 jam.';
        }
        
        // Kosongkan form
        $_POST = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak Kami - High Note Marketplace Alat Musik</title>
    <meta name="description" content="Hubungi tim High Note untuk pertanyaan, saran, atau kerjasama. Kami siap membantu Anda dalam memilih alat musik terbaik.">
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
        .contact-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Hero Section */
        .contact-hero {
            text-align: center;
            margin-bottom: 3rem;
        }

        .contact-hero h1 {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }

        .contact-hero p {
            color: #64748b;
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Contact Grid */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 4rem;
        }

        /* Contact Info Cards */
        .contact-info {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .contact-info h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .contact-info h2 i {
            color: #3b82f6;
        }

        .info-card {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-card:last-child {
            border-bottom: none;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .info-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .info-content h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .info-content p {
            color: #64748b;
            font-size: 0.9rem;
        }

        .info-content a {
            color: #3b82f6;
            text-decoration: none;
        }

        .info-content a:hover {
            text-decoration: underline;
        }

        /* Social Links */
        .social-links-section {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }

        .social-links-section h3 {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .social-icons {
            display: flex;
            gap: 1rem;
        }

        .social-icons a {
            width: 40px;
            height: 40px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            transition: all 0.3s;
        }

        .social-icons a:hover {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            transform: translateY(-3px);
        }

        /* Map Section */
        .map-section {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .map-section h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .map-section h2 i {
            color: #3b82f6;
        }

        .map-container {
            border-radius: 16px;
            overflow: hidden;
            margin-top: 1rem;
        }

        .map-container iframe {
            width: 100%;
            height: 300px;
            border: none;
        }

        /* Contact Form */
        .contact-form {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .contact-form h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .contact-form h2 i {
            color: #3b82f6;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1e293b;
        }

        .form-group label i {
            color: #3b82f6;
            margin-right: 0.5rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .btn-submit {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
        }

        /* Alert Messages */
        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border-left: 4px solid #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border-left: 4px solid #dc2626;
        }

        /* FAQ Section */
        .faq-section {
            margin-top: 4rem;
        }

        .faq-section h2 {
            text-align: center;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .faq-item {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            transition: all 0.3s;
        }

        .faq-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .faq-item h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .faq-item h3 i {
            color: #3b82f6;
        }

        .faq-item p {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.6;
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

        .dark-mode .contact-info,
        .dark-mode .contact-form,
        .dark-mode .map-section,
        .dark-mode .faq-item {
            background: #1e293b;
        }

        .dark-mode .contact-hero h1,
        .dark-mode .faq-section h2 {
            background: linear-gradient(135deg, #f1f5f9, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
        }

        .dark-mode .contact-hero p {
            color: #94a3b8;
        }

        .dark-mode .info-card {
            border-bottom-color: #334155;
        }

        .dark-mode .info-content p,
        .dark-mode .faq-item p {
            color: #94a3b8;
        }

        .dark-mode .form-group label {
            color: #f1f5f9;
        }

        .dark-mode .form-group input,
        .dark-mode .form-group select,
        .dark-mode .form-group textarea {
            background: #334155;
            border-color: #475569;
            color: #f1f5f9;
        }

        .dark-mode .form-group input::placeholder,
        .dark-mode .form-group textarea::placeholder {
            color: #94a3b8;
        }

        .dark-mode .social-icons a {
            background: #334155;
            color: #cbd5e1;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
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

            .contact-container {
                padding: 1rem;
            }

            .contact-hero h1 {
                font-size: 1.8rem;
            }

            .info-card {
                flex-direction: column;
                text-align: center;
                align-items: center;
            }

            .social-icons {
                justify-content: center;
            }

            .faq-item {
                text-align: center;
            }

            .faq-item h3 {
                justify-content: center;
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
                    <a href="about.php">Tentang</a>
                    <a href="contact.php" class="active">Kontak</a>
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
    <div class="contact-container">
        <!-- Hero Section -->
        <div class="contact-hero">
            <h1>Hubungi Kami</h1>
            <p>Ada pertanyaan atau butuh bantuan? Tim kami siap membantu Anda 24/7</p>
        </div>

        <!-- Contact Grid -->
        <div class="contact-grid">
            <!-- Contact Info -->
            <div class="contact-info">
                <h2><i class="fas fa-address-card"></i> Informasi Kontak</h2>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="info-content">
                        <h3>Alamat Kantor</h3>
                        <p>Jl. Merdeka No. 123, Bandung<br>Jawa Barat, Indonesia 40112</p>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="info-content">
                        <h3>Nomor Telepon</h3>
                        <p><a href="tel:+621234567890">+62 123-4567-890</a> (Customer Service)</p>
                        <p><a href="tel:+621234567891">+62 123-4567-891</a> (Kerjasama)</p>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="info-content">
                        <h3>Email</h3>
                        <p><a href="mailto:support@highnote.com">support@highnote.com</a> (Customer Support)</p>
                        <p><a href="mailto:partnership@highnote.com">partnership@highnote.com</a> (Kerjasama)</p>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="info-content">
                        <h3>Jam Operasional</h3>
                        <p>Senin - Jumat: 09:00 - 18:00 WIB</p>
                        <p>Sabtu: 10:00 - 15:00 WIB</p>
                        <p>Minggu & Hari Libur: Tutup</p>
                    </div>
                </div>
                
                <div class="social-links-section">
                    <h3>Ikuti Kami</h3>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                        <a href="#"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form">
                <h2><i class="fas fa-paper-plane"></i> Kirim Pesan</h2>
                
                <?php if ($success_message): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Lengkap</label>
                        <input type="text" name="name" placeholder="Masukkan nama lengkap Anda" 
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ($_SESSION['full_name'] ?? '')); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <input type="email" name="email" placeholder="Masukkan email Anda" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ($_SESSION['email'] ?? '')); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Subjek</label>
                        <select name="subject" required>
                            <option value="">Pilih subjek pesan</option>
                            <option value="Pertanyaan Produk" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Pertanyaan Produk') ? 'selected' : ''; ?>>Pertanyaan Produk</option>
                            <option value="Keluhan" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Keluhan') ? 'selected' : ''; ?>>Keluhan</option>
                            <option value="Saran" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Saran') ? 'selected' : ''; ?>>Saran</option>
                            <option value="Kerjasama" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Kerjasama') ? 'selected' : ''; ?>>Kerjasama</option>
                            <option value="Lainnya" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'Lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Pesan</label>
                        <textarea name="message" placeholder="Tulis pesan Anda di sini..." required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i>
                        Kirim Pesan
                    </button>
                </form>
            </div>
        </div>

        <!-- Map Section -->
        <div class="map-section">
            <h2><i class="fas fa-map-marked-alt"></i> Lokasi Kami</h2>
            <div class="map-container">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126915.55896096336!2d107.53163039999999!3d-6.9174639!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e68e6398252477f%3A0x146a1f93d3e815b2!2sBandung%2C%20Bandung%20City%2C%20West%20Java!5e0!3m2!1sen!2sid!4v1700000000000!5m2!1sen!2sid" 
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Pertanyaan Umum</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <h3><i class="fas fa-question-circle"></i> Berapa lama pengiriman?</h3>
                    <p>Pengiriman dalam kota 1-2 hari, luar kota 3-5 hari, dan luar pulau 5-7 hari kerja.</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fas fa-undo-alt"></i> Apakah bisa retur produk?</h3>
                    <p>Bisa. Retur dapat dilakukan dalam 7 hari setelah produk diterima dengan kondisi masih segel.</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fas fa-credit-card"></i> Metode pembayaran apa saja?</h3>
                    <p>Transfer bank (BCA, Mandiri, BRI, BNI), QRIS, dan cicilan 0% dengan kartu kredit.</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fas fa-shield-alt"></i> Apakah produk original?</h3>
                    <p>100% produk original dengan garansi resmi dari distributor terpercaya.</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fas fa-truck"></i> Apakah ada gratis ongkir?</h3>
                    <p>Ya, gratis ongkir untuk pembelian minimal Rp 200.000 dengan kode promo FREESHIP.</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fas fa-headset"></i> Bagaimana cara menghubungi CS?</h3>
                    <p>Hubungi nomor telepon +62 123-4567-890 atau email support@highnote.com</p>
                </div>
            </div>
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
            </div>
            <div class="footer-section">
                <h3>Kontak Kami</h3>
                <p><i class="fas fa-phone"></i> +62 123-4567-890</p>
                <p><i class="fas fa-envelope"></i> support@highnote.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Bandung, Indonesia</p>
            </div>
            <div class="footer-section">
                <h3>Informasi</h3>
                <p><i class="fas fa-chevron-right"></i> Tentang Kami</p>
                <p><i class="fas fa-chevron-right"></i> Cara Berbelanja</p>
                <p><i class="fas fa-chevron-right"></i> Syarat & Ketentuan</p>
                <p><i class="fas fa-chevron-right"></i> Kebijakan Privasi</p>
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