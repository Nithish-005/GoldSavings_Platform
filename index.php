<?php
/**
 * Clienta Digigold - Premium Landing Page
 */
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Redirect to login if already logged in
if (Auth::isLoggedIn()) {
    if (Auth::isAdmin()) {
        header('Location: admin/');
    } else {
        header('Location: customer/dashboard.php');
    }
    exit();
}

// Initialize functions class using the DB connection
// Ensure $conn exists from config.php before passing
if (isset($conn)) {
    $functions = new Functions($conn);
    $rates = $functions->getGoldRate();
} else {
    $rates = false;
}

// Fallback rates if DB is empty or connection failed to prevent UI break
if (!$rates) {
    $rates = [
        'gold_22k' => 0.00,
        'prev_gold' => 0.00,
        'silver_rate' => 0.00,
        'prev_silver' => 0.00
    ];
}

// Fixed: Use null coalescing to prevent "Undefined array key" warnings
$gold_current = $rates['gold_22k'] ?? 0;
$gold_prev = $rates['prev_gold'] ?? 0;
$gold_diff = $gold_current - $gold_prev;

// Prevent DivisionByZeroError
$gold_percent = ($gold_prev > 0) ? round(($gold_diff / $gold_prev) * 100, 2) : 0;

$silver_current = $rates['silver_rate'] ?? 0;
$silver_prev = $rates['prev_silver'] ?? 0;
$silver_diff = $silver_current - $silver_prev;

// Prevent DivisionByZeroError
$silver_percent = ($silver_prev > 0) ? round(($silver_diff / $silver_prev) * 100, 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Clienta Digigold | DigiGold, Jewellery & Gold Saving Schemes</title>
    <meta name="description" content="Join Clienta Digigold (TRJ) Digigold. Start your digital gold saving scheme today. Buy 100% BIS Hallmarked jewellery in Madurai with flexible daily and monthly plans.">
    <meta name="keywords" content="Thanga Roja, TRJ, Clienta Digigold, Digigold, Gold Saving Scheme, Buy Gold Online, Jewellery, Madurai Gold, Thanga Roja Digigold, Gold Investment">
    <meta name="author" content="Clienta Digigold">
    <meta name="robots" content="index, follow">

    <meta property="og:title" content="Clienta Digigold (TRJ) | DigiGold & Saving Schemes">
    <meta property="og:description" content="Start your gold saving journey with Thanga Roja Digigold. Flexible schemes, daily/monthly savings, and 100% BIS Hallmarked purity.">
    <meta property="og:type" content="website">

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "JewelryStore",
      "name": "Clienta Digigold",
      "alternateName": ["TRJ", "Thanga Roja", "Thanga Roja Digigold"],
      "description": "Premium jewellery store in Madurai offering Digigold, luxury jewellery, and flexible gold saving schemes.",
      "telephone": "+919865842294",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "Dreamyours Infotech Consulting Services, Pottapalayam",
        "addressLocality": "Madurai",
        "postalCode": "625001",
        "addressRegion": "Tamil Nadu",
        "addressCountry": "IN"
      }
    }
    </script>
    
    <link rel="shortcut icon" href="assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="assets/images/logo.png?v=1.1" type="image/png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --deep-black: #0F172A;
            --soft-white: #FDFCFB;
            --accent-gold: #D4AF37;
            --trend-up: #10B981;
            --trend-down: #EF4444;
            --silver-color: #94A3B8;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #1E293B;
            background-color: var(--soft-white);
            overflow-x: hidden;
            scroll-behavior: smooth;
        }

        .currency, .number-display, .currency-symbol {
            font-family: 'Inter', 'Arial', sans-serif !important;
            font-weight: 600;
        }

        h1, h2, h3, h4, .navbar-brand {
            font-family: 'Playfair Display', serif;
        }

        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        /* --- Header / Navbar Updates --- */
        .navbar {
            background-color: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            padding: 12px 0;
            transition: all 0.4s ease;
            z-index: 1100;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .navbar-brand img {
            height: 35px;
            margin-right: 12px;
        }

        .navbar-brand .brand-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary-red);
            letter-spacing: 0.5px;
            margin-bottom: 0;
            text-transform: uppercase;
        }

        .nav-link {
            font-weight: 600;
            color: #334155 !important;
            font-size: 0.95rem;
            padding: 10px 18px !important;
            transition: color 0.3s;
        }

        .nav-link:hover {
            color: var(--primary-red) !important;
        }
        
        /* Action Buttons Container */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Language Toggle Button */
        .lang-btn {
            background: transparent;
            border: 1px solid #e2e8f0;
            color: #334155;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        
        .lang-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .lang-btn.dropdown-toggle::after {
            margin-left: 5px;
            vertical-align: middle;
        }

        /* Primary Action Buttons */
        .btn-header-action {
            border-radius: 6px;
            font-weight: 600 !important;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            border: none !important;
            padding: 9px 24px !important;
            text-decoration: none;
        }

        .btn-nav-login {
            background-color: var(--primary-red) !important;
            color: white !important;
        }
        .btn-nav-login:hover {
            background-color: #6a0f2b !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(136, 19, 55, 0.2);
        }

        .btn-nav-register {
            background-color: var(--primary-gold) !important;
            color: white !important;
        }
        .btn-nav-register:hover {
            background-color: #9a7d1a !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(180, 148, 31, 0.2);
        }

        /* Generic Gold Button */
        .btn-gold {
            background-color: var(--primary-gold);
            color: white !important;
            font-weight: 600;
            border-radius: 6px;
            padding: 10px 25px !important;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-gold:hover {
            background-color: #9a7d1a;
            transform: translateY(-2px);
        }

        /* --- Hero Section --- */
        .hero-viewport {
            height: 85vh;
            min-height: 600px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            background: linear-gradient(rgba(15, 23, 42, 0.7), rgba(15, 23, 42, 0.7)), 
                        url('https://images.unsplash.com/photo-1601121141461-9d6647bca1ed?auto=format&fit=crop&q=80&w=2070');
            background-size: cover;
            background-position: center;
            color: white;
        }

        .hero-title {
            font-size: clamp(2.2rem, 5vw, 4.5rem);
            line-height: 1.1;
            margin-bottom: 1.5rem;
        }

        .gold-text { color: var(--primary-gold); }

        /* --- Dashboard --- */
        .dashboard-card {
            background: white;
            border: 1px solid rgba(180, 148, 31, 0.1);
            padding: 25px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border-radius: 16px;
            margin-top: -60px;
            position: relative;
            z-index: 10;
        }

        .rate-box {
            padding: 20px;
            border-radius: 12px;
            transition: all 0.3s ease;
            border: 1px solid #F1F5F9;
            height: 100%;
        }

        .rate-box.gold-theme {
            background: linear-gradient(135deg, #FFFDF5 0%, #FFF9E6 100%);
            border-left: 5px solid var(--primary-gold);
        }

        .rate-box.silver-theme {
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            border-left: 5px solid var(--silver-color);
        }

        /* --- About Section --- */
        .about-image-wrapper {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .about-experience-badge {
            position: absolute;
            bottom: 0;
            right: 0;
            background: white;
            padding: 20px 30px;
            border-top-left-radius: 20px;
            box-shadow: -10px -10px 30px rgba(0,0,0,0.05);
            text-align: center;
        }

        /* --- Why Choose Us --- */
        .wcu-container {
            background: #fff;
            border-radius: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.05);
            overflow: hidden;
            border: 1px solid #f1f5f9;
        }
        .wcu-graphic-side {
            background: linear-gradient(180deg, #FDFCFB 0%, #f7f3f0 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 40px;
            position: relative;
        }
        .wcu-big-q {
            font-size: 10rem;
            font-family: 'Playfair Display', serif;
            color: var(--primary-red);
            line-height: 1;
            margin-bottom: -30px;
            opacity: 0.1;
            position: absolute;
            top: 20px;
            left: 40px;
        }
        .wcu-feature-icon {
            color: #10B981;
            font-size: 1.25rem;
            margin-top: 5px;
        }

        /* --- Process Steps (Linear Arrow) --- */
        .process-title-line {
            width: 80px;
            height: 3px;
            background: var(--primary-gold);
            margin: 15px auto;
            position: relative;
        }
        .process-title-line::after {
            content: '';
            position: absolute; right: 0; top: 0; width: 40%; height: 100%; background: var(--primary-red);
        }

        .step-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .step-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
        }
        
        .arrow-separator {
            position: absolute;
            top: 50%;
            right: -12px;
            transform: translateY(-50%);
            z-index: 5;
            opacity: 0.5;
        }
        
        .review-card {
            background: white; border-radius: 20px; border: 1px solid #f1f5f9; padding: 35px; height: 100%; transition: 0.4s;
        }
        .review-card:hover { transform: translateY(-10px); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08); }

        .whatsapp-float {
            position: fixed; bottom: 30px; right: 30px; background: #25D366; width: 60px; height: 60px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; color: white; font-size: 30px; z-index: 1000; box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .social-links {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .social-icon {
            width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.1); color: #fff; transition: 0.3s; text-decoration: none;
        }
        .social-icon:hover { background: var(--primary-gold); transform: translateY(-3px); color: white; }
        
        /* --- Schemes Slider Styles --- */
        .schemes-scroll-wrapper {
            overflow-x: auto;
            scroll-behavior: smooth;
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
            padding-left: 5px;
            padding-right: 5px;
        }
        .schemes-scroll-wrapper::-webkit-scrollbar {
            display: none;
        }
        .scheme-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            color: var(--primary-gold);
            transition: all 0.3s;
        }
        .scheme-nav-btn:hover {
            background: var(--primary-gold);
            color: white;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        .scheme-nav-prev { left: -15px; }
        .scheme-nav-next { right: -15px; }
        
        @media (max-width: 992px) {
            .scheme-nav-prev { left: -5px; }
            .scheme-nav-next { right: -5px; }
        }
    </style>
</head>
<body>

    <a href="https://wa.me/919865842294" class="whatsapp-float" target="_blank">
        <i class="fab fa-whatsapp"></i>
    </a>

    <nav class="navbar navbar-expand-xl sticky-top">
        <div class="container-fluid px-lg-5">
            <a class="navbar-brand" href="index.php">
                <img src="assets/images/logo.png" alt="Clienta Logo">
                <h1 class="brand-text">CLIENTA DIGIGOLD</h1>
            </a>
            
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fas fa-bars fa-lg text-dark"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="#home" data-i18n="nav_home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about" data-i18n="nav_about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#rates" data-i18n="nav_rates">Gold Rates</a></li>
                    <li class="nav-item"><a class="nav-link" href="#schemes" data-i18n="nav_schemes">Schemes</a></li>
                    <li class="nav-item"><a class="nav-link" href="#reviews" data-i18n="nav_reviews">Testimonials</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact" data-i18n="nav_contact">Contact</a></li>
                </ul>
                
                <div class="header-actions mt-3 mt-xl-0">
                    
                    <div class="dropdown">
                        <button class="lang-btn dropdown-toggle" type="button" id="langDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-globe"></i> 
                            <span id="currentLangLabel">Eng</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="langDropdown">
                            <li><a class="dropdown-item" href="#" onclick="changeLanguage('en')">English</a></li>
                            <li><a class="dropdown-item" href="#" onclick="changeLanguage('ta')">தமிழ் (Tamil)</a></li>
                        </ul>
                    </div>

                    <?php if (!Auth::isLoggedIn()): ?>
                        <a href="login.php" class="btn btn-header-action btn-nav-login">
                            <i class="fas fa-sign-in-alt me-2"></i><span data-i18n="nav_login">Login</span>
                        </a>
                        <a href="register.php" class="btn btn-header-action btn-nav-register">
                            <i class="fas fa-user-plus me-2"></i><span data-i18n="nav_register">Register</span>
                        </a>
                    <?php else: ?>
                        <a href="dashboard.php" class="btn btn-header-action btn-nav-login">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <section id="home" class="hero-viewport">
        <div class="container">
            <div class="row">
                <div class="col-lg-7 reveal">
                    <span class="text-warning fw-bold text-uppercase mb-3 d-block ls-2" data-i18n="hero_badge">100% BIS Hallmarked Purity</span>
                    <h1 class="hero-title" data-i18n="hero_title">Crafting Your <span class="gold-text">Golden Future</span> Gram by Gram</h1>
                    <p class="fs-5 opacity-75 mb-5" data-i18n="hero_subtitle">Experience Madurai's most trusted digital gold saving platform. Secure, transparent, and profitable.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="#schemes" class="btn btn-gold btn-lg px-5" data-i18n="hero_cta_1">Start Saving</a>
                        <a href="#contact" class="btn btn-outline-light btn-lg px-5 border-2" data-i18n="hero_cta_2">Contact Us</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="rates" class="container">
        <div class="dashboard-card reveal">
            <div class="row align-items-center g-4">
                <div class="col-lg-3 border-end text-center text-lg-start">
                    <div class="d-flex align-items-center justify-content-center justify-content-lg-start mb-1">
                        <span class="badge bg-danger animate-pulse me-2" data-i18n="dash_live">LIVE</span>
                        <span class="text-uppercase fw-bold small text-muted" data-i18n="dash_label">Market Rates</span>
                    </div>
                    <h4 class="fw-bold m-0" data-i18n="dash_metals">Gold & Silver</h4>
                    <p class="text-muted small mb-0 currency"><?php echo date('d M, H:i'); ?> IST</p>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="rate-box gold-theme d-flex justify-content-between align-items-center shadow-sm">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase" style="color: var(--primary-gold) !important;" data-i18n="dash_gold">Gold 22K / 1G</span>
                            <h3 class="m-0 currency">₹<?php echo number_format($gold_current, 2); ?></h3>
                        </div>
                        <div class="text-end">
                            <span class="badge <?php echo $gold_diff >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?> rounded-pill">
                                <i class="fas <?php echo $gold_diff >= 0 ? 'fa-caret-up' : 'fa-caret-down'; ?> me-1"></i>
                                <?php echo abs($gold_percent); ?>%
                            </span>
                            <div class="small text-muted currency">₹<?php echo abs($gold_diff); ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="rate-box silver-theme d-flex justify-content-between align-items-center shadow-sm">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase" style="color: var(--silver-color) !important;" data-i18n="dash_silver">Silver / 1G</span>
                            <h3 class="m-0 currency">₹<?php echo number_format($silver_current, 2); ?></h3>
                        </div>
                        <div class="text-end">
                            <span class="badge <?php echo $silver_diff >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?> rounded-pill">
                                <i class="fas <?php echo $silver_diff >= 0 ? 'fa-caret-up' : 'fa-caret-down'; ?> me-1"></i>
                                <?php echo abs($silver_percent); ?>%
                            </span>
                            <div class="small text-muted currency">₹<?php echo abs($silver_diff); ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-1 text-center">
                    <button class="btn btn-light rounded-circle p-2" onclick="location.reload()" title="Refresh Rates"><i class="fas fa-sync-alt"></i></button>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="py-5 bg-white mt-4">
        <div class="container py-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 reveal">
                    <div class="about-image-wrapper">
                        <img src="https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&q=80&w=1000" alt="Clienta Digigold - Digigold and Jewellery Saving Schemes" class="img-fluid w-100 object-fit-cover" style="height: 500px;">
                        <div class="about-experience-badge">
                            <h2 class="fw-bold text-danger mb-0 display-5">25+</h2>
                            <p class="text-muted mb-0 fw-medium text-uppercase small" data-i18n="about_exp">Years of Trust</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 reveal ps-lg-5">
                    <span class="text-danger fw-bold text-uppercase small mb-2 d-block" data-i18n="nav_about">About Us</span>
                    <h2 class="display-5 fw-bold mb-4" data-i18n="about_title">A Legacy of <span class="gold-text">Purity & Trust</span></h2>
                    <p class="text-muted mb-4 fs-5" data-i18n="about_desc1">Since 2000, Clienta Digigold has been a symbol of purity, exceptional craftsmanship, and unwavering trust in Madurai.</p>
                    <p class="text-muted mb-4" data-i18n="about_desc2">We believe that buying gold is not just an investment, but a tradition passed down through generations. With our new digital gold platform, we are making it easier than ever for you to save and invest in 100% BIS Hallmarked gold with complete transparency and security.</p>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3 d-flex align-items-center"><i class="fas fa-certificate text-warning me-3 fs-5"></i> <span class="fw-medium text-dark" data-i18n="about_point1">100% BIS Hallmarked Jewellery</span></li>
                        <li class="mb-3 d-flex align-items-center"><i class="fas fa-scale-balanced text-warning me-3 fs-5"></i> <span class="fw-medium text-dark" data-i18n="about_point2">Transparent & Fair Pricing</span></li>
                        <li class="d-flex align-items-center"><i class="fas fa-users text-warning me-3 fs-5"></i> <span class="fw-medium text-dark" data-i18n="about_point3">Trusted by Thousands of Families</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="why-choose-us" class="py-5 bg-light">
        <div class="container py-5">
            <div class="wcu-container reveal bg-white">
                <div class="row g-0">
                    <div class="col-lg-4 wcu-graphic-side text-center">
                        <div class="wcu-big-q">?</div>
                        <div class="mb-4">
                            <h2 class="fw-bold mb-0" style="font-size: 3rem;" data-i18n="wcu_why">Why</h2>
                            <h2 class="fw-bold text-danger mb-4" style="font-size: 2.5rem; letter-spacing: -1px;" data-i18n="wcu_choose">Choose us</h2>
                        </div>
                        <div class="bg-white p-3 rounded-4 shadow-sm border mt-auto">
                            <div class="small fw-bold text-uppercase text-danger mb-1" data-i18n="wcu_brand">Clienta Digi Gold</div>
                            <div class="small text-muted" data-i18n="wcu_tagline">India's Flexible Gold Saving App</div>
                        </div>
                    </div>
                    <div class="col-lg-8 p-5">
                        <h3 class="fw-bold mb-2" data-i18n="wcu_title">Why Choose us</h3>
                        <p class="text-muted mb-5" data-i18n="wcu_subtitle">Why the Clienta Digigold App?</p>
                        
                        <div class="row g-4">
                            <div class="col-md-6 d-flex gap-3">
                                <i class="fas fa-mobile-screen wcu-feature-icon"></i>
                                <div>
                                    <h6 class="wcu-feature-title" data-i18n="feat_1_title">Easy gold savings:</h6>
                                    <p class="wcu-feature-text" data-i18n="feat_1_desc">Saving gold digitally is so easy with our app at your fingertips. Start saving 22-karat gold safely with a few taps.</p>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex gap-3">
                                <i class="fas fa-hand-holding-dollar wcu-feature-icon"></i>
                                <div>
                                    <h6 class="wcu-feature-title" data-i18n="feat_2_title">Flexibility and ease:</h6>
                                    <p class="wcu-feature-text" data-i18n="feat_2_desc">Save as little as Rs. 100 or as much as you want. Our app is customized to your lifestyle for ease of use.</p>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex gap-3">
                                <i class="fas fa-shield-halved wcu-feature-icon"></i>
                                <div>
                                    <h6 class="wcu-feature-title" data-i18n="feat_3_title">Reliability and Safety:</h6>
                                    <p class="wcu-feature-text" data-i18n="feat_3_desc">Easy availability, uninterrupted accessibility, and safety are our main objectives.</p>
                                </div>
                            </div>
                            <div class="col-md-6 d-flex gap-3">
                                <i class="fas fa-chart-line wcu-feature-icon"></i>
                                <div>
                                    <h6 class="wcu-feature-title" data-i18n="feat_4_title">Real-time tracking:</h6>
                                    <p class="wcu-feature-text" data-i18n="feat_4_desc">Ensures real-time gold price updates for you to track your savings instantly.</p>
                                </div>
                            </div>
                            <div class="col-md-12 d-flex gap-3">
                                <i class="fas fa-gift wcu-feature-icon"></i>
                                <div>
                                    <h6 class="wcu-feature-title" data-i18n="feat_5_title">Redeem at your convenience:</h6>
                                    <p class="wcu-feature-text" data-i18n="feat_5_desc">Convert digital gold into dream jewellery in the middle of the plan or after 330 days at our showrooms.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="process" class="py-5 bg-white">
        <div class="container py-5 text-center">
            <div class="reveal">
                <h2 class="fw-bold display-6" data-i18n="proc_title">Process to Login</h2>
                <div class="process-title-line"></div>
                <p class="text-muted mb-5 col-lg-10 mx-auto" data-i18n="proc_subtitle">Unlock the power of gold savings! Simply download the app, register with your KYC details, choose your preferred gold scheme, and start building your wealth today.</p>
            </div>

            <div class="row g-4 mt-4 justify-content-center position-relative">
                
                <div class="col-lg-3 col-md-6 reveal position-relative">
                    <div class="step-card p-4 h-100 bg-light rounded-4 shadow-sm border-0 d-flex flex-column align-items-center">
                         <div class="mb-3 text-danger">
                            <i class="fas fa-download fa-3x"></i>
                        </div>
                        <h5 class="fw-bold mb-2" data-i18n="step_1_title">Download App</h5>
                        <p class="small text-muted mb-4" data-i18n="step_1_desc">Play Store / App Store</p>
                        <div class="mt-auto bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-weight: bold;">1</div>
                    </div>
                    <div class="d-none d-lg-block arrow-separator">
                        <i class="fas fa-chevron-right text-warning fa-2x"></i>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 reveal position-relative">
                     <div class="step-card p-4 h-100 bg-light rounded-4 shadow-sm border-0 d-flex flex-column align-items-center">
                         <div class="mb-3 text-warning">
                            <i class="fas fa-id-card-clip fa-3x"></i>
                        </div>
                        <h5 class="fw-bold mb-2" data-i18n="step_2_title">Easy Signup</h5>
                        <p class="small text-muted mb-4" data-i18n="step_2_desc">Register with KYC</p>
                        <div class="mt-auto bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-weight: bold;">2</div>
                    </div>
                    <div class="d-none d-lg-block arrow-separator">
                        <i class="fas fa-chevron-right text-warning fa-2x"></i>
                    </div>
                </div>

                 <div class="col-lg-3 col-md-6 reveal position-relative">
                     <div class="step-card p-4 h-100 bg-light rounded-4 shadow-sm border-0 d-flex flex-column align-items-center">
                         <div class="mb-3 text-danger">
                            <i class="fas fa-hand-pointer fa-3x"></i>
                        </div>
                        <h5 class="fw-bold mb-2" data-i18n="step_3_title">Select Scheme</h5>
                        <p class="small text-muted mb-4" data-i18n="step_3_desc">Choose your plan</p>
                        <div class="mt-auto bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-weight: bold;">3</div>
                    </div>
                    <div class="d-none d-lg-block arrow-separator">
                        <i class="fas fa-chevron-right text-warning fa-2x"></i>
                    </div>
                </div>

                 <div class="col-lg-3 col-md-6 reveal">
                     <div class="step-card p-4 h-100 bg-light rounded-4 shadow-sm border-0 d-flex flex-column align-items-center">
                         <div class="mb-3 text-warning">
                            <i class="fas fa-indian-rupee-sign fa-3x"></i>
                        </div>
                        <h5 class="fw-bold mb-2" data-i18n="step_4_title">Start Saving</h5>
                        <p class="small text-muted mb-4" data-i18n="step_4_desc">Easy UPI Payment</p>
                        <div class="mt-auto bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; font-weight: bold;">4</div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section id="schemes" class="py-5 bg-light">
        <div class="container py-5">
            <div class="text-center mb-5 reveal">
                <h2 class="display-5 fw-bold" data-i18n="scheme_title">Gold Saving Schemes</h2>
                <p class="text-muted" data-i18n="scheme_subtitle">Flexible plans tailored for your investment goals</p>
            </div>
            
            <div class="position-relative px-4">
                <button class="btn rounded-circle scheme-nav-btn scheme-nav-prev" onclick="scrollSchemes('left')">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="btn rounded-circle scheme-nav-btn scheme-nav-next" onclick="scrollSchemes('right')">
                    <i class="fas fa-chevron-right"></i>
                </button>

                <div class="d-flex gap-4 schemes-scroll-wrapper py-3" id="schemesContainer">
                    <?php
                    $schemes = [];
                    // Safer DB Fetch
                    if (isset($conn)) {
                        try {
                            // Increased limit to 6 to demonstrate scrolling functionality
                            $stmt = $conn->query("SELECT * FROM schemes WHERE status = 'active' ORDER BY monthly_amount ASC LIMIT 6");
                            $schemes = $stmt->fetchAll();
                        } catch (Exception $e) { $schemes = []; }
                    }
                    
                    // Fallback dummy data if DB fails or empty, for UI demonstration
                    if (empty($schemes)) {
                        $schemes = [
                            ['id'=>1, 'scheme_name'=>'Swarna Vruksham', 'scheme_type'=>'Monthly', 'monthly_amount'=>1000, 'tenure_months'=>11],
                            ['id'=>2, 'scheme_name'=>'Thanga Magal', 'scheme_type'=>'Flexible', 'monthly_amount'=>5000, 'tenure_months'=>11],
                            ['id'=>3, 'scheme_name'=>'Digital Gold', 'scheme_type'=>'Daily', 'monthly_amount'=>100, 'tenure_months'=>12],
                            ['id'=>4, 'scheme_name'=>'Wedding Plan', 'scheme_type'=>'Monthly', 'monthly_amount'=>2000, 'tenure_months'=>11],
                            ['id'=>5, 'scheme_name'=>'Kids Future', 'scheme_type'=>'Flexible', 'monthly_amount'=>1500, 'tenure_months'=>24]
                        ];
                    }

                    foreach ($schemes as $scheme):
                    ?>
                    <div class="flex-shrink-0 reveal" style="width: 350px; max-width: 100%;">
                        <div class="card border-0 shadow-sm p-4 h-100 d-flex flex-column rounded-4 bg-white">
                            <div class="mb-4">
                                <span class="badge bg-warning text-dark mb-2"><?php echo htmlspecialchars($scheme['scheme_type'] ?? 'Monthly'); ?></span>
                                <h4 class="fw-bold"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h4>
                            </div>
                            <h2 class="display-6 fw-bold mb-4 currency">₹<?php echo number_format($scheme['monthly_amount'], 0); ?><span class="fs-6 text-muted fw-normal" data-i18n="month_suffix">/month</span></h2>
                            <ul class="list-unstyled mb-5">
                                <li class="mb-3 d-flex align-items-center"><i class="fas fa-check-circle text-success me-2"></i> <span data-i18n="duration">Duration:</span> <?php echo $scheme['tenure_months']; ?> <span data-i18n="months">Months</span></li>
                                <li class="mb-3 d-flex align-items-center"><i class="fas fa-check-circle text-success me-2"></i> <span data-i18n="hallmark">22K Hallmarked Gold</span></li>
                                <li class="mb-3 d-flex align-items-center"><i class="fas fa-check-circle text-success me-2"></i> <span data-i18n="bonus">Bonus Available</span></li>
                            </ul>
                            <div class="mt-auto">
                                <a href="register.php?scheme=<?php echo $scheme['id']; ?>" class="btn btn-gold w-100 py-3" data-i18n="join_plan">Join This Plan</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section id="reviews" class="py-5 bg-white">
        <div class="container py-5">
            <div class="row mb-5 text-center reveal">
                <div class="col-lg-8 mx-auto">
                    <span class="text-danger fw-bold text-uppercase small mb-2 d-block" data-i18n="testi_label">Testimonials</span>
                    <h2 class="display-5 fw-bold mb-3" data-i18n="testi_title">What Our Customers Say</h2>
                </div>
            </div>
            <div class="row g-4 reveal">
                <div class="col-lg-4 col-md-6">
                    <div class="review-card">
                        <div class="star-rating mb-3"><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i></div>
                        <p class="text-muted fs-6 mb-4">"Excellent digital gold scheme. The staff at South Avani Moola street showroom are very professional."</p>
                        <h6 class="fw-bold mb-0">Muthu Kumar</h6>
                        <small class="text-muted">Madurai, TN</small>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="review-card">
                        <div class="star-rating mb-3"><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i></div>
                        <p class="text-muted fs-6 mb-4">"Trustworthy and transparent. I have been saving for my daughter's wedding through Thanga Roja for 3 years."</p>
                        <h6 class="fw-bold mb-0">Lakshmi Priya</h6>
                        <small class="text-muted">Theni, TN</small>
                    </div>
                </div>
                 <div class="col-lg-4 col-md-6">
                    <div class="review-card">
                        <div class="star-rating mb-3"><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i><i class="fas fa-star text-warning"></i></div>
                        <p class="text-muted fs-6 mb-4">"Very easy to use app. I can check rates and pay my installment from home. Best jewelry shop in Madurai."</p>
                        <h6 class="fw-bold mb-0">Karthik Raja</h6>
                        <small class="text-muted">Madurai, TN</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="contact" class="py-5 bg-light">
        <div class="container py-5">
            <div class="row g-5">
                <div class="col-lg-6 reveal">
                    <h2 class="display-6 fw-bold mb-4" data-i18n="contact_title">Visit Our <span class="gold-text">Showroom</span></h2>
                    <div class="row g-4 mb-4">
                        <div class="col-12 d-flex">
                            <i class="fas fa-location-dot text-danger mt-1 me-3 fs-5"></i>
                            <div>
                                <h6 class="fw-bold mb-1" data-i18n="addr_label">Shop Address</h6>
                                <p class="small text-muted mb-0">Dreamyours Infotech Consulting Services, Pottapalayam, near KLNCE</p>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex">
                            <i class="fas fa-phone-volume text-danger mt-1 me-3 fs-5"></i>
                            <div>
                                <h6 class="fw-bold mb-1" data-i18n="phone_label">Direct Contact</h6>
                                <p class="small text-muted mb-0 currency">+91 98658 42294</p>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex">
                            <i class="fas fa-envelope text-danger mt-1 me-3 fs-5"></i>
                            <div>
                                <h6 class="fw-bold mb-1" data-i18n="email_label">Email Us</h6>
                                <p class="small text-muted mb-0">dreamyoursinfotech@gmail.com</p>
                            </div>
                        </div>
                    </div>
                    
                    <form id="contactForm" action="https://formspree.io/f/mdalnlge" method="POST" enctype="multipart/form-data" class="bg-white p-4 rounded-4 shadow-sm border mt-4">
                        <h6 class="fw-bold mb-3" data-i18n="form_title">Send us a Message</h6>
                        <input type="hidden" name="_subject" value="New Inquiry from Thanga Roja Website">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="cName" name="name" placeholder="Name" required>
                                    <label data-i18n="lbl_name">Full Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="tel" class="form-control" id="cPhone" name="phone" placeholder="Phone" required>
                                    <label data-i18n="lbl_phone">Phone Number</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="cEmail" name="email" placeholder="name@example.com" required>
                                    <label data-i18n="lbl_email_input">Email Address</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea class="form-control" placeholder="Message" id="cMsg" name="message" style="height: 100px"></textarea>
                                    <label data-i18n="lbl_msg">Inquiry</label>
                                </div>
                            </div>
                            <div class="col-12"><button type="submit" class="btn btn-gold w-100" data-i18n="btn_send">Send Message</button></div>
                        </div>
                    </form>
                </div>
                <div class="col-lg-6 reveal">
                    <div class="rounded-4 shadow-sm overflow-hidden h-100" style="min-height: 450px; border: 1px solid #ddd;">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15724.894254477813!2d78.196947!3d9.831846!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3b00c58f00000000%3A0x0!2zOcKwNDknNTQuNiJOIDc4wrAxMSc0OS4wIkU!5e0!3m2!1sen!2sin!4v1713500000000!5m2!1sen!2sin" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-dark text-white pt-5 pb-4">
        <div class="container text-center text-md-start">
            <div class="row g-4 mb-5">
                <div class="col-lg-5">
                    <h3 class="fw-bold text-warning mb-4 d-flex align-items-center justify-content-center justify-content-md-start">
                        <img src="assets/images/logo.png" alt="Clienta Digigold Logo" height="35" class="me-2">
                        <span data-i18n="footer_brand">Clienta Digigold</span>
                    </h3>
                    <p class="text-secondary opacity-75 small mb-4" data-i18n="footer_desc">Building trust since 2000. Making gold savings accessible, secure, and convenient through digital innovation.</p>
                    <div class="social-links justify-content-center justify-content-md-start mb-4">
                        <a href="https://www.instagram.com/thangaroja_jewellers/" class="social-icon" title="Instagram" target="_blank"><i class="fab fa-instagram"></i></a>
                        <a href="https://wa.me/919865842294" class="social-icon" title="WhatsApp" target="_blank"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h6 class="fw-bold text-uppercase text-white mb-4" data-i18n="footer_links">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#home" class="footer-link small text-secondary text-decoration-none" data-i18n="nav_home">Home</a></li>
                        <li class="mb-2"><a href="#rates" class="footer-link small text-secondary text-decoration-none" data-i18n="nav_rates">Gold Rates</a></li>
                        <li><a href="#contact" class="footer-link small text-secondary text-decoration-none" data-i18n="nav_contact">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <h6 class="fw-bold text-uppercase text-white mb-4" data-i18n="footer_info">Store Info</h6>
                    <ul class="list-unstyled text-secondary small">
                        <li class="mb-3 d-flex"><i class="fas fa-map-marker-alt text-warning mt-1 me-3"></i><span>Dreamyours Infotech Consulting Services, Pottapalayam, near KLNCE</span></li>
                        <li class="mb-3 d-flex"><i class="fas fa-phone text-warning mt-1 me-3"></i><span class="currency">+91 98658 42294</span></li>
                        <li class="mb-3 d-flex"><i class="fas fa-envelope text-warning mt-1 me-3"></i><span>dreamyoursinfotech@gmail.com</span></li>
                        <li class="d-flex"><i class="fas fa-clock text-warning mt-1 me-3"></i><span>Mon-Sat: 10AM-9PM | Sun: 10AM-2PM</span></li>
                    </ul>
                </div>
            </div>
            <hr class="border-secondary opacity-25 mb-4">
            
            <div class="row align-items-center text-center text-md-start">
                <div class="col-md-6">
                    <p class="small text-secondary m-0 mb-1">© <?php echo date('Y'); ?> Clienta Digigold. BIS Hallmark Licensed.</p>
                    <p class="text-secondary m-0" style="font-size: 0.8rem;">Developed & Maintained by <a href="https://www.dreamyoursinfotech.com" target="_blank" class="text-warning text-decoration-none fw-medium">Dream Yours Infotech</a></p>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0 d-flex justify-content-center justify-content-md-end gap-2">
                    <a href="privacy.php" class="footer-btn text-secondary text-decoration-none small">Privacy Policy</a>
                    <a href="term.php" class="footer-btn text-secondary text-decoration-none small">Terms & Conditions</a>
                    <a href="refund.php" class="footer-btn text-secondary text-decoration-none small">Refund Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('active'); });
        }, { threshold: 0.1 });
        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        function scrollSchemes(direction) {
            const container = document.getElementById('schemesContainer');
            const scrollAmount = 374; 
            
            if (direction === 'left') {
                container.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            } else {
                container.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            }
        }

        const translations = {
            en: {
                brand_name: "Clienta Digigold",
                nav_home: "Home",
                nav_about: "About",
                nav_rates: "Gold Rates",
                nav_schemes: "Schemes",
                nav_reviews: "Testimonials",
                nav_contact: "Contact",
                nav_login: "Login",
                nav_register: "Register",
                hero_badge: "100% BIS Hallmarked Purity",
                hero_title: "Crafting Your <span class='gold-text'>Golden Future</span> Gram by Gram",
                hero_subtitle: "Experience Madurai's most trusted digital gold saving platform. Secure, transparent, and profitable.",
                hero_cta_1: "Start Saving",
                hero_cta_2: "Contact Us",
                dash_live: "LIVE",
                dash_label: "Market Rates",
                dash_metals: "Gold & Silver",
                dash_gold: "Gold 22K / 1G",
                dash_silver: "Silver / 1G",
                about_exp: "Years of Trust",
                about_title: "A Legacy of <span class='gold-text'>Purity & Trust</span>",
                about_desc1: "Since 2000, Clienta Digigold has been a symbol of purity, exceptional craftsmanship, and unwavering trust in Madurai.",
                about_desc2: "We believe that buying gold is not just an investment, but a tradition passed down through generations. With our new digital gold platform, we are making it easier than ever for you to save and invest in 100% BIS Hallmarked gold with complete transparency and security.",
                about_point1: "100% BIS Hallmarked Jewellery",
                about_point2: "Transparent & Fair Pricing",
                about_point3: "Trusted by Thousands of Families",
                wcu_why: "Why",
                wcu_choose: "Choose us",
                wcu_brand: "Clienta Digi Gold",
                wcu_tagline: "India's Flexible Gold Saving App",
                wcu_title: "Why Choose us",
                wcu_subtitle: "Why the Clienta Digigold App?",
                feat_1_title: "Easy gold savings:",
                feat_1_desc: "Saving gold digitally is so easy with our app at your fingertips. Start saving 22-karat gold safely with a few taps.",
                feat_2_title: "Flexibility and ease:",
                feat_2_desc: "Save as little as Rs. 100 or as much as you want. Our app is customized to your lifestyle for ease of use.",
                feat_3_title: "Reliability and Safety:",
                feat_3_desc: "Easy availability, uninterrupted accessibility, and safety are our main objectives.",
                feat_4_title: "Real-time tracking:",
                feat_4_desc: "Ensures real-time gold price updates for you to track your savings instantly.",
                feat_5_title: "Redeem at your convenience:",
                feat_5_desc: "Convert digital gold into dream jewellery in the middle of the plan or after 330 days at our showrooms.",
                proc_title: "Process to Login",
                proc_subtitle: "Unlock the power of gold savings! Simply download the app, register with your KYC details, choose your preferred gold scheme, and start building your wealth today.",
                step_1_title: "Download App",
                step_1_desc: "Play Store / App Store",
                step_2_title: "Easy Signup",
                step_2_desc: "Register with KYC",
                step_3_title: "Select Scheme",
                step_3_desc: "Choose your plan",
                step_4_title: "Start Saving",
                step_4_desc: "Easy UPI Payment",
                scheme_title: "Gold Saving Schemes",
                scheme_subtitle: "Flexible plans tailored for your investment goals",
                month_suffix: "/month",
                duration: "Duration:",
                months: "Months",
                hallmark: "22K Hallmarked Gold",
                bonus: "Bonus Available",
                join_plan: "Join This Plan",
                testi_label: "Testimonials",
                testi_title: "What Our Customers Say",
                contact_title: "Visit Our <span class='gold-text'>Showroom</span>",
                addr_label: "Shop Address",
                phone_label: "Direct Contact",
                email_label: "Email Us",
                form_title: "Send us a Message",
                lbl_name: "Full Name",
                lbl_phone: "Phone Number",
                lbl_email_input: "Email Address",
                lbl_msg: "Inquiry",
                btn_send: "Send Message",
                footer_brand: "Clienta Digigold",
                footer_desc: "Building trust since 2000. Making gold savings accessible, secure, and convenient through digital innovation.",
                footer_links: "Quick Links",
                footer_info: "Store Info"
            },
            ta: {
                brand_name: "க்ளையண்டா டிஜிகோல்ட்",
                nav_home: "முகப்பு",
                nav_about: "எங்களைப் பற்றி",
                nav_rates: "தங்க விலை",
                nav_schemes: "திட்டங்கள்",
                nav_reviews: "கருத்துகள்",
                nav_contact: "தொடர்பு",
                nav_login: "உள்நுழை",
                nav_register: "பதிவு",
                hero_badge: "100% BIS ஹால்மார்க் சுத்தம்",
                hero_title: "உங்கள் <span class='gold-text'>பொன்னான எதிர்காலத்தை</span> கிராம் கிராமாக உருவாக்குங்கள்",
                hero_subtitle: "மதுரையின் மிகவும் நம்பகமான டிஜிட்டல் தங்க சேமிப்பு தளம். பாதுகாப்பானது, வெளிப்படையானது மற்றும் லாபகரமானது.",
                hero_cta_1: "சேமிப்பைத் தொடங்குங்கள்",
                hero_cta_2: "தொடர்பு கொள்ள",
                dash_live: "நேரலை",
                dash_label: "சந்தை விலை",
                dash_metals: "தங்கம் & வெள்ளி",
                dash_gold: "தங்கம் 22K / 1 கி",
                dash_silver: "வெள்ளி / 1 கி",
                about_exp: "ஆண்டுகளின் நம்பிக்கை",
                about_title: "<span class='gold-text'>தூய்மை மற்றும் நம்பிக்கையின்</span> பாரம்பரியம்",
                about_desc1: "2000 ஆம் ஆண்டு முதல், க்ளையண்டா டிஜிகோல்ட் மதுரையில் தூய்மை, சிறந்த கைவினைத்திறன் மற்றும் அசைக்க முடியாத நம்பிக்கையின் அடையாளமாக திகழ்கிறது.",
                about_desc2: "தங்கம் வாங்குவது வெறும் முதலீடு அல்ல, அது தலைமுறை தலைமுறையாக கடத்தப்படும் பாரம்பரியம் என்று நாங்கள் நம்புகிறோம். எங்களின் புதிய டிஜிட்டல் தங்க தளத்தின் மூலம், 100% BIS ஹால்மார்க் செய்யப்பட்ட தங்கத்தை முழு வெளிப்படைத்தன்மை மற்றும் பாதுகாப்புடன் சேமிப்பதையும் முதலீடு செய்வதையும் முன்னெப்போதையும் விட எளிதாக்குகிறோம்.",
                about_point1: "100% BIS ஹால்மார்க் செய்யப்பட்ட நகைகள்",
                about_point2: "வெளிப்படையான மற்றும் நியாயமான விலை",
                about_point3: "ஆயிரக்கணக்கான குடும்பங்களின் நம்பிக்கை",
                wcu_why: "ஏன்",
                wcu_choose: "தேர்வு செய்ய",
                wcu_brand: "க்ளையண்டா டிஜி கோல்ட்",
                wcu_tagline: "இந்தியாவின் நெகிழ்வான தங்க சேமிப்பு செயலி",
                wcu_title: "ஏன் எங்களை தேர்வு செய்ய வேண்டும்",
                wcu_subtitle: "ஏன் க்ளையண்டா டிஜிகோல்ட் செயலி?",
                feat_1_title: "எளிதான தங்க சேமிப்பு:",
                feat_1_desc: "எங்கள் செயலி மூலம் டிஜிட்டல் முறையில் தங்கம் சேமிப்பது மிகவும் எளிது. பாதுகாப்பாக 22 காரட் தங்கத்தை சேமிக்கலாம்.",
                feat_2_title: "நெகிழ்வுத்தன்மை மற்றும் எளிமை:",
                feat_2_desc: "குறைந்தபட்சம் ரூ. 100 முதல் எவ்வளவு வேண்டுமானாலும் சேமிக்கலாம். உங்கள் வாழ்க்கை முறைக்கு ஏற்ப எங்கள் செயலி வடிவமைக்கப்பட்டுள்ளது.",
                feat_3_title: "நம்பகத்தன்மை மற்றும் பாதுகாப்பு:",
                feat_3_desc: "எளிதான அணுகல், தடையற்ற சேவை மற்றும் பாதுகாப்பு ஆகியவையே எங்கள் முக்கிய குறிக்கோள்கள்.",
                feat_4_title: "நிகழ்நேர கண்காணிப்பு:",
                feat_4_desc: "தங்கத்தின் விலை நிலவரத்தை உடனுக்குடன் அறிந்து உங்கள் சேமிப்பை கண்காணிக்கலாம்.",
                feat_5_title: "உங்கள் வசதிக்கேற்ப மீட்டுக்கொள்ளலாம்:",
                feat_5_desc: "திட்டத்தின் இடையில் அல்லது 330 நாட்களுக்குப் பிறகு எங்கள் ஷோரூம்களில் டிஜிட்டல் தங்கத்தை நகையாக மாற்றிக்கொள்ளலாம்.",
                proc_title: "உள்நுழையும் முறை",
                proc_subtitle: "தங்க சேமிப்பின் சக்தியைத் திறக்கவும்! செயலியை பதிவிறக்கவும், KYC விவரங்களுடன் பதிவு செய்யவும், திட்டத்தைத் தேர்வு செய்து இன்றே சேமிக்கத் தொடங்குங்கள்.",
                step_1_title: "செயலியை பதிவிறக்கவும்",
                step_1_desc: "ப்ளே ஸ்டோர் / ஆப் ஸ்டோர்",
                step_2_title: "எளிதான பதிவு",
                step_2_desc: "KYC உடன் பதிவு செய்யவும்",
                step_3_title: "திட்டத்தை தேர்வு செய்க",
                step_3_desc: "திட்டத்தை தேர்வு செய்யவும்",
                step_4_title: "சேமிப்பைத் தொடங்குங்கள்",
                step_4_desc: "எளிதான UPI கட்டணம்",
                scheme_title: "தங்க சேமிப்பு திட்டங்கள்",
                scheme_subtitle: "உங்கள் முதலீட்டு இலக்குகளுக்கான நெகிழ்வான திட்டங்கள்",
                month_suffix: "/மாதம்",
                duration: "கால அளவு:",
                months: "மாதங்கள்",
                hallmark: "22K ஹால்மார்க் தங்கம்",
                bonus: "போனஸ் கிடைக்கும்",
                join_plan: "திட்டத்தில் சேரவும்",
                testi_label: "வாடிக்கையாளர் கருத்துகள்",
                testi_title: "எங்கள் வாடிக்கையாளர்கள் கூறுவது",
                contact_title: "எங்கள் <span class='gold-text'>ஷோரூமை</span> பார்வையிடவும்",
                addr_label: "கடை முகவரி",
                phone_label: "நேரடி தொடர்பு",
                email_label: "மின்னஞ்சல்",
                form_title: "எங்களுக்கு செய்தி அனுப்புங்கள்",
                lbl_name: "முழு பெயர்",
                lbl_phone: "தொலைபேசி எண்",
                lbl_email_input: "மின்னஞ்சல் முகவரி",
                lbl_msg: "விசாரணை",
                btn_send: "செய்தி அனுப்பு",
                footer_brand: "க்ளையண்டா டிஜிகோல்ட்",
                footer_desc: "2000 முதல் நம்பிக்கையை வளர்க்கிறோம். டிஜிட்டல் கண்டுபிடிப்புகள் மூலம் தங்க சேமிப்பை அணுகக்கூடியதாகவும், பாதுகாப்பானதாகவும் மாற்றுகிறோம்.",
                footer_links: "விரைவு இணைப்புகள்",
                footer_info: "கடை விவரங்கள்"
            }
        };

        function changeLanguage(lang) {
            const elements = document.querySelectorAll('[data-i18n]');
            elements.forEach(el => {
                const key = el.getAttribute('data-i18n');
                if (translations[lang][key]) {
                    if (key.includes('hero_title') || key.includes('contact_title') || key.includes('about_title')) {
                        el.innerHTML = translations[lang][key];
                    } else {
                        el.textContent = translations[lang][key];
                    }
                }
            });
            
            document.getElementById('currentLangLabel').textContent = lang === 'en' ? 'Eng' : 'தமிழ்';
        }
    </script>
</body>
</html>