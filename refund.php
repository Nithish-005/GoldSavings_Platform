<?php
/**
 * Clienta Digigold - Cancellation & Refund Policy
 */
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (!defined('SHOP_NAME')) define('SHOP_NAME', 'Clienta Digigold');
if (!defined('SHOP_PHONE')) define('SHOP_PHONE', '8903448052');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancellation & Refund Policy | Clienta Digigold</title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="assets/images/logo.png?v=1.1" type="image/png">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --deep-black: #0F172A;
            --soft-white: #F8FAFC;
            --text-slate: #334155;
            --text-muted: #64748B;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--text-slate);
            background-color: var(--soft-white);
            line-height: 1.7;
        }

        h1, h2, h3, h4, .brand-title, .card-header-premium {
            font-family: 'Playfair Display', serif;
        }

        /* Currency & Number Font Fix */
        .currency, .number-display {
            font-family: 'Inter', sans-serif !important;
            font-weight: 700;
        }

        /* --- Navigation --- */
        .navbar {
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            background: rgba(255, 255, 255, 0.95);
            border-bottom: 1px solid #E2E8F0;
            z-index: 1100;
            padding-top: 15px;
            padding-bottom: 15px;
        }

        .brand-title {
            font-weight: 700;
            color: #111827;
            font-size: 1.4rem;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .brand-title span { color: var(--primary-gold); }
        .brand-logo { height: 35px; object-fit: contain; margin-right: 10px; }

        /* --- Page Header --- */
        .page-header {
            padding: 140px 0 60px;
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.03) 0%, rgba(245, 158, 11, 0.05) 100%);
            border-bottom: 1px solid #E2E8F0;
            text-align: center;
        }

        .header-title {
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--primary-red);
            margin-bottom: 15px;
        }

        /* --- Content Cards --- */
        .card-premium {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.03);
            margin-bottom: 30px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card-premium:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 45px rgba(0,0,0,0.06);
        }

        .card-header-premium {
            background-color: #F8FAFC;
            padding: 20px 30px;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 700;
            font-size: 1.25rem;
            color: var(--primary-red);
            display: flex;
            align-items: center;
        }

        .card-header-premium i {
            color: var(--primary-gold);
            margin-right: 15px;
            font-size: 1.2rem;
        }

        .card-body {
            padding: 35px 30px;
        }

        .card-body p {
            margin-bottom: 1.5rem;
            color: var(--text-slate);
        }

        .custom-list {
            padding-left: 0;
            list-style: none;
        }

        .custom-list li {
            margin-bottom: 15px;
            position: relative;
            padding-left: 35px;
            line-height: 1.6;
        }

        .custom-list li::before {
            content: "\f058";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 0;
            top: 2px;
            color: var(--primary-gold);
            font-size: 1.1rem;
        }

        /* --- Warning Box --- */
        .warning-box {
            background-color: #FEF3C7;
            border: 1px solid #FDE68A;
            border-left: 5px solid #F59E0B;
            padding: 25px;
            border-radius: 12px;
            color: #92400E;
        }

        .warning-box h5 {
            color: #92400E;
            font-weight: 700;
            margin-bottom: 15px;
            font-family: 'Inter', sans-serif;
            font-size: 1.1rem;
        }
        
        .warning-box .custom-list li::before {
            color: #D97706;
        }

        /* --- Buttons --- */
        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 24px;
            border: none;
            transition: 0.3s;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .btn-gold:hover {
            background: #9a7d1a;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(180, 148, 31, 0.2);
        }

        /* --- Footer --- */
        .footer-dark {
            background-color: #111827;
            color: white;
            padding-top: 80px;
            padding-bottom: 40px;
        }

        .footer-link {
            transition: 0.3s;
            color: #94A3B8 !important;
            text-decoration: none;
        }
        .footer-link:hover { 
            color: var(--primary-gold) !important; 
            padding-left: 5px; 
        }

        .contact-info-list li {
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
            color: #94A3B8;
        }
        .contact-info-list i {
            color: var(--primary-gold);
            margin-top: 5px;
            margin-right: 15px;
            width: 20px;
            text-align: center;
        }
        
        .social-icon {
            width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.1); color: #fff; transition: 0.3s; text-decoration: none;
        }
        .social-icon:hover { background: var(--primary-gold); transform: translateY(-3px); color: white; }

        /* Footer Policy Buttons */
        .footer-btn {
            border: 1px solid rgba(255,255,255,0.15);
            color: #94A3B8;
            border-radius: 20px;
            padding: 6px 16px;
            font-size: 0.8rem;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
            background: rgba(255,255,255,0.02);
        }
        .footer-btn:hover {
            border-color: var(--primary-gold);
            color: var(--primary-gold);
            background: rgba(180, 148, 31, 0.05);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .header-title { font-size: 2.5rem; }
            .page-header { padding: 120px 0 40px; }
            .card-body { padding: 25px 20px; }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg fixed-top shadow-sm">
        <div class="container">
            <a class="brand-title" href="index.php">
                <img src="assets/images/logo.png" alt="TRJ Logo" class="brand-logo" onerror="this.style.display='none';">
                THANGA&nbsp;<span>ROJA</span>&nbsp;JEWELLERS
            </a>
            <div class="ms-auto">
                <a href="index.php" class="btn btn-gold btn-sm px-4 rounded-pill">
                    <i class="fas fa-arrow-left me-2"></i>Back to Home
                </a>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <header class="page-header">
        <div class="container">
            <h1 class="header-title">Cancellation & Refund</h1>
            <p class="text-muted mb-0 fs-5">Transparency and trust in every digital gold transaction</p>
        </div>
    </header>

    <!-- Main Content -->
    <main class="py-5">
        <div class="container py-4">
            <div class="row">
                <div class="col-lg-9 mx-auto">
                    
                    <div class="text-center mb-5">
                        <span class="badge bg-light text-dark border px-3 py-2 fw-bold text-uppercase tracking-wider">
                            Effective Date: <span class="number-display ms-1">April 01, 2026</span>
                        </span>
                    </div>

                    <!-- Overview Card -->
                    <div class="card-premium">
                        <div class="card-header-premium">
                            <i class="fas fa-handshake"></i> Our Policy Overview
                        </div>
                        <div class="card-body">
                            <p class="mb-0">
                                <strong class="text-dark"><?php echo SHOP_NAME; ?></strong> believes in helping its customers as far as possible, and has therefore adopted a liberal cancellation and refund policy designed to strictly protect your interests and investments.
                            </p>
                        </div>
                    </div>

                    <!-- Order Cancellation -->
                    <div class="card-premium">
                        <div class="card-header-premium">
                            <i class="fas fa-times-circle"></i> Order Cancellation Policy
                        </div>
                        <div class="card-body">
                            <ul class="custom-list">
                                <li>Cancellation requests will be considered only if made immediately after placing the order or digital payment.</li>
                                <li>Requests may not be entertained if the digital gold allocation or physical shipping process has already been definitively initiated.</li>
                                <li><strong class="text-dark">Perishable Items:</strong> Cancellation is not applicable for items like flowers or custom eatables if ordered via our specialized gifting services.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Refund & Replacement -->
                    <div class="card-premium">
                        <div class="card-header-premium">
                            <i class="fas fa-undo"></i> Refund & Replacement Policy
                        </div>
                        <div class="card-body">
                            <ul class="custom-list">
                                <li>In case of damaged or defective physical products, the issue must be reported directly to our showroom team within <strong class="text-dark number-display">2</strong> days of receipt.</li>
                                <li>If the product received does not strictly meet expectations based on website displays, formal notifications must be sent within <strong class="text-dark number-display">2</strong> days.</li>
                                <li>Requests are entertained exclusively after our certified gemologists verify and confirm the cited issue regarding purity or structural damage.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Processing -->
                    <div class="card-premium">
                        <div class="card-header-premium">
                            <i class="fas fa-shield-alt"></i> Warranty & Refund Processing
                        </div>
                        <div class="card-body">
                            <ul class="custom-list mb-4">
                                <li>For specific products under manufacturer warranty, customers are requested to contact the respective manufacturer for direct and authorized service.</li>
                                <li>Approved refunds are securely processed within <strong class="text-dark number-display">3–5</strong> business days, returning exclusively to the original digital payment source.</li>
                            </ul>
                            
                            <div class="warning-box shadow-sm">
                                <h5><i class="fas fa-info-circle me-2"></i> Important Timeline Note</h5>
                                <p class="mb-0 text-dark">Refund settlement timelines may vary slightly based on distinct banking channels, public holidays, and third-party digital payment gateways.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Info -->
                    <div class="mt-5 pt-4 border-top text-center">
                        <div class="text-muted small">
                            <h5 class="brand-title justify-content-center mb-3" style="font-size: 1.2rem;">THANGA <span>ROJA</span> JEWELLERS</h5>
                            <p class="mb-1">99 A/4, Sri Vishnu Complex, South Avani Moola Street,</p>
                            <p class="mb-3">Madurai, Tamil Nadu, India <span class="number-display">625001</span></p>
                            <p class="mb-0 fw-bold text-dark"><i class="fas fa-phone-alt me-2" style="color: var(--primary-gold);"></i> Help Desk: <span class="number-display">+91 8903448052</span></p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer-dark">
        <div class="container">
            <div class="row justify-content-between g-4 mb-5">
                <div class="col-lg-5 mb-4 pe-lg-5">
                    <div class="d-flex align-items-center mb-4">
                        <img src="assets/images/logo.png" alt="TRJ Logo" style="height: 45px; margin-right: 15px; object-fit: contain;">
                        <h3 class="brand-title text-white mb-0" style="font-size: 1.5rem;">
                            THANGA <span style="color: var(--primary-gold);">ROJA</span> JEWELLERS
                        </h3>
                    </div>
                    <p class="text-secondary small" style="line-height: 1.8;">Building trust since 2000. Making premium gold savings accessible, secure, and highly convenient through our digital innovation platform.</p>
                    
                    <div class="social-links mt-4 d-flex gap-3">
                        <a href="https://www.instagram.com/thangaroja_jewellers/" class="social-icon" target="_blank"><i class="fab fa-instagram"></i></a>
                        <a href="https://wa.me/919865842294" class="social-icon" target="_blank"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-5 mb-4">
                    <h6 class="fw-bold text-uppercase text-white mb-4" style="letter-spacing: 1px; font-size: 0.9rem;">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php#home" class="footer-link small">Home</a></li>
                        <li class="mb-2"><a href="index.php#rates" class="footer-link small">Live Gold Rates</a></li>
                        <li><a href="index.php#contact" class="footer-link small">Contact Support</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-4 col-md-7 mb-4">
                    <h6 class="fw-bold text-uppercase text-white mb-4" style="letter-spacing: 1px; font-size: 0.9rem;">Store Info</h6>
                    <ul class="list-unstyled contact-info-list small">
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <span>99 A/4, Sri Vishnu Complex, South Avani Moola St, Madurai - 625001</span>
                        </li>
                        <li>
                            <i class="fas fa-phone"></i>
                            <span class="number-display">+91 8903448052</span>
                        </li>
                         <li>
                            <i class="fas fa-envelope"></i>
                            <span class="number-display">thangarojajewellers@gmail.com</span>
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            <span>Mon-Sat: 10AM-9PM<br>Sun: 10AM-2PM</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="border-secondary opacity-25 mb-4">
            
            <div class="row align-items-center text-center text-md-start">
                <div class="col-md-6">
                    <p class="small text-secondary m-0">&copy; <?php echo date('Y'); ?> Clienta Digigold. BIS Hallmark Licensed.</p>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0 d-flex justify-content-center justify-content-md-end gap-2">
                    <a href="privacy.php" class="footer-btn">Privacy Policy</a>
                    <a href="term.php" class="footer-btn">Terms & Conditions</a>
                    <a href="refund.php" class="footer-btn" style="border-color: var(--primary-gold); color: var(--primary-gold); background: rgba(180, 148, 31, 0.05);">Refund Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>