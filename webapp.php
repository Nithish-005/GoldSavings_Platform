<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/session.php';

// Check customer access
if (!Auth::isLoggedIn() || !Auth::isCustomer()) {
    header('Location: login.php');
    exit();
}

$customer_id = $_SESSION['user_id'];

// Get customer data
$user = Auth::getUser();
$stats = $functions->getCustomerStats($customer_id);
$schemes = $functions->getCustomerSchemes($customer_id);
$payments = $functions->getCustomerPayments($customer_id, 5);
$notifications = $functions->getUserNotifications($customer_id, true, 5);
$gold_rate = $functions->getGoldRate();

// Get full user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user_details = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> | WebApp</title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json">
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="assets/images/logo.png?v=1.1" type="image/png">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- html2pdf -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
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
            --medium-gray: #E2E8F0;
            --text-gray: #334155;
            --text-light: #64748B;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--text-gray);
            background-color: var(--soft-white);
            padding-bottom: 80px; /* Space for PWA Nav */
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, .brand-font {
            font-family: 'Playfair Display', serif;
        }

        .currency {
            font-family: 'Inter', sans-serif !important;
            font-weight: 600;
        }

        /* Top Bar */
        .top-bar {
            background: var(--primary-red);
            color: white;
            padding: 15px 20px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(136, 19, 55, 0.15);
        }

        .top-bar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top-bar h1 {
            font-size: 1.35rem;
            margin: 0;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .user-info {
            display: flex;
            align-items: center;
        }

        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 10px rgba(180, 148, 31, 0.3);
            font-family: 'Inter', sans-serif;
        }

        /* Cards */
        .card {
            background: white;
            border: 1px solid rgba(180, 148, 31, 0.1);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            margin-bottom: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid #F1F5F9;
            padding: 18px 20px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h5 {
            font-weight: 700;
            color: var(--deep-black);
        }

        /* Buttons */
        .btn-gold {
            background: var(--primary-gold);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-gold:hover {
            background: #9a7d1a;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(180, 148, 31, 0.2);
        }

        .btn-outline-gold {
            border: 1px solid var(--primary-gold);
            color: var(--primary-gold);
            background: transparent;
            border-radius: 8px;
            font-weight: 600;
            padding: 6px 15px;
            transition: all 0.3s ease;
        }

        .btn-outline-gold:hover {
            background: var(--primary-gold);
            color: white;
        }

        /* Progress bars */
        .progress {
            height: 8px;
            border-radius: 10px;
            background-color: var(--medium-gray);
            overflow: hidden;
        }

        .progress-bar {
            background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold));
            border-radius: 10px;
        }

        /* Gold/Silver rate display */
        .rate-box {
            padding: 20px;
            border-radius: 16px;
            border: 1px solid #F1F5F9;
            height: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            position: relative;
            overflow: hidden;
        }

        .rate-box.gold-theme {
            background: linear-gradient(135deg, #FFFDF5 0%, #FFF9E6 100%);
            border-left: 5px solid var(--primary-gold);
        }

        .rate-box.silver-theme {
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            border-left: 5px solid var(--silver-color);
        }
        
        .rate-icon-bg {
            position: absolute;
            right: -10px;
            bottom: -20px;
            font-size: 6rem;
            opacity: 0.05;
            transform: rotate(-15deg);
        }

        /* Bottom Navigation (PWA) */
        .pwa-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            z-index: 1000;
            display: flex;
            justify-content: space-around;
            padding: 12px 0 15px 0;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.04);
        }

        .pwa-nav-item {
            text-align: center;
            color: var(--text-light);
            text-decoration: none;
            flex: 1;
            padding: 5px 0;
            transition: all 0.3s ease;
            position: relative;
        }

        .pwa-nav-item.active {
            color: var(--primary-red);
        }

        .pwa-nav-item i {
            font-size: 1.3rem;
            display: block;
            margin-bottom: 4px;
            transition: transform 0.2s ease;
        }
        
        .pwa-nav-item.active i {
            transform: translateY(-2px);
        }

        .pwa-nav-item span {
            font-size: 0.75rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
        }

        /* Scheme cards */
        .scheme-card {
            border-left: 4px solid var(--primary-gold);
            padding: 15px 20px;
            margin-bottom: 15px;
            background: #FAFAFA;
            border-radius: 0 12px 12px 0;
            border-top: 1px solid #F1F5F9;
            border-right: 1px solid #F1F5F9;
            border-bottom: 1px solid #F1F5F9;
        }

        /* Payment history */
        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #F1F5F9;
        }
        .payment-item:last-child {
            border-bottom: none;
        }

        .payment-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-completed {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--trend-up);
        }

        /* Section management */
        .content-section {
            padding: 25px 15px;
            display: none;
            animation: fadeIn 0.4s ease forwards;
        }

        .content-section.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Quick Action Cards */
        .quick-action-card {
            border: 1px solid #F1F5F9;
            border-radius: 16px;
            padding: 20px 15px;
            text-align: center;
            background: white;
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border-color: rgba(180, 148, 31, 0.2);
        }
        
        .icon-wrapper {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px auto;
            font-size: 1.5rem;
        }

        /* Install PWA button */
        .install-pwa {
            position: fixed;
            bottom: 90px;
            right: 20px;
            z-index: 1001;
            background: var(--primary-gold);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 25px;
            box-shadow: 0 4px 15px rgba(180, 148, 31, 0.3);
            display: flex;
            align-items: center;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .install-pwa:hover {
            transform: translateY(-2px);
            background: #9a7d1a;
            box-shadow: 0 6px 20px rgba(180, 148, 31, 0.4);
        }
        
        /* Notifications */
        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid #F1F5F9;
        }
        .notification-item:last-child { border-bottom: none; }
        .notification-item.unread { background-color: #FFFDF5; border-left: 3px solid var(--primary-gold); }
    </style>
</head>
<body>
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="top-bar-content">
            <div>
                <h1 class="brand-font"><img src="assets/images/logo.png" alt="Logo" height="24" class="me-2" style="filter: brightness(0) invert(1);"><?php echo APP_NAME; ?></h1>
                <small id="currentDate" style="opacity: 0.8; font-size: 0.8rem;"><?php echo date('l, F j'); ?></small>
            </div>
            <div class="user-info">
                <div class="text-end d-none d-sm-block">
                    <small style="opacity: 0.8;">Welcome,</small>
                    <div class="fw-bold"><?php echo htmlspecialchars(explode(' ', trim($user_details['full_name']))[0]); ?></div>
                </div>
                <div class="avatar">
                    <?php 
                    $initials = strtoupper(substr($user_details['full_name'], 0, 2));
                    echo $initials;
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Dashboard Section -->
    <section id="dashboardSection" class="content-section active container">
        <!-- Gold & Silver Rates -->
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="rate-box gold-theme">
                    <small class="fw-bold text-uppercase" style="color: var(--primary-gold); letter-spacing: 0.5px;">Gold (24K)</small>
                    <h3 class="m-0 mt-1 mb-2 currency text-dark">₹<?php echo number_format($gold_rate['gold_24k'], 2); ?></h3>
                    <small class="text-muted"><i class="fas fa-weight-hanging me-1"></i>Per Gram</small>
                    <i class="fas fa-gem rate-icon-bg"></i>
                </div>
            </div>
            <div class="col-6">
                <div class="rate-box silver-theme">
                    <small class="fw-bold text-uppercase" style="color: var(--silver-color); letter-spacing: 0.5px;">Silver</small>
                    <h3 class="m-0 mt-1 mb-2 currency text-dark">₹<?php echo number_format($gold_rate['silver_rate'], 2); ?></h3>
                    <small class="text-muted"><i class="fas fa-weight-hanging me-1"></i>Per Gram</small>
                    <i class="fas fa-ring rate-icon-bg"></i>
                </div>
            </div>
        </div>
        
        <!-- Personal Details Card -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Account Summary</h5>
                <button class="btn btn-sm btn-outline-gold" onclick="showSection('profile')">
                    <i class="fas fa-edit"></i>
                </button>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center mb-4">
                            <div class="bg-light rounded-circle p-3 me-3 text-center" style="width: 50px; height: 50px; border: 1px solid #F1F5F9;">
                                <i class="fas fa-user text-secondary fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($user_details['full_name']); ?></h6>
                                <small class="text-muted">ID: <span class="fw-bold"><?php echo strtoupper(substr($user_details['username'], 0, 5)) . $user_details['id']; ?></span></small>
                            </div>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                                <small class="text-muted"><i class="fas fa-envelope me-2"></i>Email</small>
                                <small class="fw-bold text-dark"><?php echo htmlspecialchars($user_details['email']); ?></small>
                            </div>
                            <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded">
                                <small class="text-muted"><i class="fas fa-phone me-2"></i>Phone</small>
                                <small class="fw-bold text-dark"><?php echo htmlspecialchars($user_details['phone'] ?? 'Not provided'); ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stats Divider for Desktop -->
                    <div class="col-md-6 border-start-md ps-md-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 bg-light rounded-3 h-100 border" style="border-color: #F1F5F9 !important;">
                                    <small class="text-muted d-block mb-1">Total Savings</small>
                                    <h4 class="mb-0 text-dark currency">₹<?php echo number_format($stats['total_investment'], 0); ?></h4>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-light rounded-3 h-100 border" style="border-color: #F1F5F9 !important;">
                                    <small class="text-muted d-block mb-1">Active Plans</small>
                                    <h4 class="mb-0 text-dark"><?php echo $stats['active_schemes']; ?></h4>
                                </div>
                            </div>
                            <?php if ($stats['next_payment']): ?>
                            <div class="col-12">
                                <div class="p-3 bg-danger-subtle rounded-3 border border-danger-subtle d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-danger fw-bold d-block mb-1">Next Payment Due</small>
                                        <div class="text-dark fw-bold"><?php echo Functions::formatDate($stats['next_payment']); ?></div>
                                    </div>
                                    <i class="fas fa-calendar-alt text-danger fs-4 opacity-50"></i>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Active Schemes -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">My Active Schemes</h5>
                <button class="btn btn-sm btn-gold" onclick="showSection('schemes')">
                    <i class="fas fa-plus me-1"></i>New
                </button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($schemes)): ?>
                    <div class="text-center py-5">
                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-gem fa-2x text-muted opacity-50"></i>
                        </div>
                        <h6 class="text-dark fw-bold">No Active Schemes</h6>
                        <p class="text-muted small mb-4">Start your golden journey today by joining a scheme.</p>
                        <button class="btn btn-gold" onclick="showSection('schemes')">Browse Schemes</button>
                    </div>
                <?php else: ?>
                    <div class="p-3">
                    <?php foreach ($schemes as $scheme): 
                        $progress = $functions->calculateSchemeProgress($scheme['id']);
                    ?>
                    <div class="scheme-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h6>
                                <span class="badge bg-warning text-dark me-2"><?php echo ucfirst($scheme['status']); ?></span>
                                <small class="text-muted fw-bold currency">₹<?php echo number_format($scheme['monthly_amount'], 0); ?>/mo</small>
                            </div>
                            <button class="btn btn-sm btn-gold" onclick="showSection('payments')">Pay</button>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <small class="text-dark fw-bold"><?php echo $progress; ?>% Completed</small>
                                <small class="text-muted"><?php echo $scheme['paid_months']; ?> of <?php echo $scheme['tenure_months']; ?> Months</small>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                        </div>
                        <div class="pt-2 border-top border-light">
                            <small class="text-muted"><i class="fas fa-calendar-check text-success me-1"></i> Next Due: <span class="fw-bold text-dark"><?php echo $scheme['next_payment_date'] ? Functions::formatDate($scheme['next_payment_date']) : 'Completed'; ?></span></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($schemes)): ?>
                <div class="text-center p-3 bg-light border-top" style="border-color: #F1F5F9 !important;">
                    <button class="btn btn-link text-decoration-none fw-bold" style="color: var(--primary-red);" onclick="showSection('schemes')">
                        View All Schemes <i class="fas fa-arrow-right ms-1"></i>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <h5 class="fw-bold mb-3 brand-font mt-4 text-dark">Quick Actions</h5>
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="quick-action-card" onclick="showSection('payments')" style="cursor: pointer;">
                    <div class="icon-wrapper bg-danger-subtle text-danger">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.9rem;">Pay Due</h6>
                </div>
            </div>
            <div class="col-4">
                <div class="quick-action-card" onclick="generateBill()" style="cursor: pointer;">
                    <div class="icon-wrapper bg-warning-subtle" style="color: var(--primary-gold);">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.9rem;">Receipts</h6>
                </div>
            </div>
            <div class="col-4">
                <div class="quick-action-card" onclick="showSection('support')" style="cursor: pointer;">
                    <div class="icon-wrapper bg-success-subtle text-success">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.9rem;">Support</h6>
                </div>
            </div>
        </div>
        
        <!-- Notifications & Payment History Row -->
        <div class="row g-4 mb-3">
            <div class="col-lg-6">
                <div class="card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="mb-0">Notifications</h5>
                        <?php if (!empty($notifications)): ?>
                        <button class="btn btn-sm text-muted text-decoration-underline" onclick="markAllNotificationsRead()">Mark All Read</button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-5">
                                <i class="far fa-bell fa-2x text-muted opacity-25 mb-2"></i>
                                <p class="text-muted small mb-0">No new notifications</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>">
                                <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                    <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-circle text-gold me-2" style="font-size: 8px; color: var(--primary-gold);"></i><?php echo htmlspecialchars($notification['title']); ?></h6>
                                    <small class="text-muted" style="font-size: 0.75rem;"><?php echo Functions::formatDate($notification['created_at'], 'h:i A'); ?></small>
                                </div>
                                <p class="mb-2 text-muted small ms-3 ps-2"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <?php if (!$notification['is_read']): ?>
                                <div class="text-end">
                                    <button class="btn btn-sm btn-link text-decoration-none p-0 fw-bold" style="font-size: 0.75rem; color: var(--primary-red);" onclick="markNotificationRead(<?php echo $notification['id']; ?>)">Mark as read</button>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Transactions</h5>
                        <button class="btn btn-sm btn-outline-gold" onclick="showSection('payments')">View All</button>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($payments)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-receipt fa-2x text-muted opacity-25 mb-2"></i>
                                <p class="text-muted small mb-0">No payment history found</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                            <div class="payment-item">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded p-2 me-3 text-success">
                                        <i class="fas fa-arrow-down"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo htmlspecialchars($payment['scheme_name']); ?></div>
                                        <small class="text-muted"><?php echo Functions::formatDate($payment['payment_date']); ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-dark currency">₹<?php echo number_format($payment['amount'], 0); ?></div>
                                    <span class="payment-status status-completed mt-1 d-inline-block"><?php echo ucfirst($payment['status']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Schemes Section -->
    <section id="schemesSection" class="content-section container">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Scheme Management</h5>
                <button class="btn btn-sm btn-outline-gold" onclick="showSection('dashboard')">
                    <i class="fas fa-arrow-left me-1"></i>Back
                </button>
            </div>
            <div class="card-body text-center py-5">
                <i class="fas fa-gem fa-3x mb-3" style="color: var(--primary-gold);"></i>
                <h5 class="fw-bold text-dark mb-3">Explore & Manage Schemes</h5>
                <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">Browse our premium gold saving plans tailored for your future, or manage your ongoing investments.</p>
                <a href="customer/schemes.php" class="btn btn-gold px-4 py-2">
                    Open Schemes Portal <i class="fas fa-external-link-alt ms-2"></i>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Payments Section -->
    <section id="paymentsSection" class="content-section container">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payments Portal</h5>
                <button class="btn btn-sm btn-outline-gold" onclick="showSection('dashboard')">
                    <i class="fas fa-arrow-left me-1"></i>Back
                </button>
            </div>
            <div class="card-body text-center py-5">
                <i class="fas fa-rupee-sign fa-3x mb-3 text-danger"></i>
                <h5 class="fw-bold text-dark mb-3">Secure Payments</h5>
                <p class="text-muted mb-4 mx-auto" style="max-width: 400px;">Pay your monthly installments securely via UPI or Card, and instantly download your tax invoices.</p>
                <a href="customer/payments.php" class="btn btn-gold px-4 py-2">
                    Proceed to Payments <i class="fas fa-shield-alt ms-2"></i>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Profile Section -->
    <section id="profileSection" class="content-section container">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Profile Settings</h5>
                <button class="btn btn-sm btn-outline-gold" onclick="showSection('dashboard')">
                    <i class="fas fa-arrow-left me-1"></i>Back
                </button>
            </div>
            <div class="card-body text-center py-5">
                <div class="avatar mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                    <?php echo $initials; ?>
                </div>
                <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($user_details['full_name']); ?></h5>
                <p class="text-muted mb-4">Manage your personal info, KYC details, and security settings.</p>
                <a href="customer/profile.php" class="btn btn-gold px-4 py-2">
                    Edit Profile <i class="fas fa-user-edit ms-2"></i>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Support Section -->
    <section id="supportSection" class="content-section container">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Customer Support</h5>
                <button class="btn btn-sm btn-outline-gold" onclick="showSection('dashboard')">
                    <i class="fas fa-arrow-left me-1"></i>Back
                </button>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-none bg-light mb-0">
                            <div class="card-body text-center p-4">
                                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 60px; height: 60px; color: var(--primary-red);">
                                    <i class="fas fa-phone-alt fa-xl"></i>
                                </div>
                                <h6 class="fw-bold text-dark">Call Showroom</h6>
                                <p class="text-muted small">Speak with our executives</p>
                                <a href="tel:+919865842294" class="btn btn-outline-gold w-100 mt-2">
                                    <i class="fas fa-phone me-2"></i>+91 98658 42294
                                </a>
                                <small class="text-muted mt-3 d-block">Mon-Sat, 10 AM - 9 PM</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-none bg-light mb-0">
                            <div class="card-body text-center p-4">
                                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 60px; height: 60px; color: var(--primary-gold);">
                                    <i class="fab fa-whatsapp fa-xl"></i>
                                </div>
                                <h6 class="fw-bold text-dark">WhatsApp Support</h6>
                                <p class="text-muted small">Chat with us directly</p>
                                <a href="https://wa.me/919865842294" target="_blank" class="btn btn-outline-gold w-100 mt-2">
                                    <i class="fab fa-whatsapp me-2"></i>Message Us
                                </a>
                                <small class="text-muted mt-3 d-block">Fastest Response Time</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0 fw-bold">Frequently Asked Questions</h6>
            </div>
            <div class="card-body p-0">
                <div class="accordion accordion-flush" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                How can I redeem my gold?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted small">
                                You can redeem your gold after completing your scheme tenure. Visit any of our partner jewelry stores with your redemption certificate to take physical delivery, or opt for cash equivalent based on current gold rates.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                What happens if I miss a payment?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted small">
                                If you miss a payment, you'll have a 7-day grace period. After that, a late fee of 2% will be charged, and your scheme tenure will be extended to compensate for the missed installment.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Can I exit a scheme early?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted small">
                                Yes, early exit is possible with a 5% exit charge on the total payments made. The remaining amount will be refunded based on current gold value at the time of exit.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Install PWA Button (Hidden by default) -->
    <button class="install-pwa" id="installPwaButton" style="display: none;">
        <i class="fas fa-download me-2"></i>Install App
    </button>
    
    <!-- Bottom Navigation -->
    <div class="pwa-nav">
        <a href="#" class="pwa-nav-item active" onclick="showSection('dashboard')">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="#" class="pwa-nav-item" onclick="showSection('schemes')">
            <i class="fas fa-gem"></i>
            <span>Schemes</span>
        </a>
        <a href="#" class="pwa-nav-item" onclick="showSection('payments')">
            <i class="fas fa-rupee-sign"></i>
            <span>Pay</span>
        </a>
        <a href="#" class="pwa-nav-item" onclick="showSection('profile')">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
        <a href="customer/invest.php" class="pwa-nav-item">
            <i class="fas fa-coins"></i>
            <span>Invest</span>
        </a>
        <a href="#" class="pwa-nav-item" onclick="showSection('support')">
            <i class="fas fa-headset"></i>
            <span>Support</span>
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show different sections
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show selected section
            document.getElementById(sectionId + 'Section').classList.add('active');
            
            // Update bottom nav active state
            document.querySelectorAll('.pwa-nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            document.querySelector(`.pwa-nav-item[onclick="showSection('${sectionId}')"]`).classList.add('active');
            
            // Scroll to top smoothly
            window.scrollTo({top: 0, behavior: 'smooth'});
        }

        // Mark notification as read
        function markNotificationRead(notificationId) {
            fetch('api/notifications.php?action=mark_read&id=' + notificationId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        // Mark all notifications as read
        function markAllNotificationsRead() {
            fetch('api/notifications.php?action=mark_all_read')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        // Generate bill PDF
        function generateBill() {
            window.open('customer/payments.php?action=receipts', '_blank');
        }

        // Setup PWA install prompt
        let deferredPrompt;
        const installButton = document.getElementById('installPwaButton');
        
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installButton.style.display = 'flex';
            
            installButton.addEventListener('click', () => {
                installButton.style.display = 'none';
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User accepted the install prompt');
                    } else {
                        console.log('User dismissed the install prompt');
                    }
                    deferredPrompt = null;
                });
            });
        });

        // Service Worker registration for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js').then(registration => {
                    console.log('ServiceWorker registration successful with scope: ', registration.scope);
                }).catch(err => {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>
</body>
</html>