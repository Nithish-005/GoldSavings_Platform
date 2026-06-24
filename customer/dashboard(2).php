<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';


// Force clear cache for this user's data
if (isset($cacheManager)) {
    $cacheManager->delete('customer_schemes_' . $customer_id);
    $cacheManager->delete('customer_stats_' . $customer_id);
    $cacheManager->delete('customer_payments_' . $customer_id);
}



// Add these headers AFTER session_start() or require_once statements
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Also add a unique version parameter to CSS/JS
$version = time(); // Use timestamp to force cache busting







// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get customer stats
$stats = $functions->getCustomerStats($customer_id);

// Get customer schemes
$schemes = $functions->getCustomerSchemes($customer_id);

// Get customer payments
$payments = $functions->getCustomerPayments($customer_id, 5);

// Get notifications
$notifications = $functions->getUserNotifications($customer_id, true, 5);

// Get gold rate
$gold_rate = $functions->getGoldRate();

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | <?php echo APP_NAME; ?></title>
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json">
    
    <!-- iOS Meta Tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="GoldSavings">
    <link rel="apple-touch-icon" href="icons/icon-152x152.png">
    
    <!-- Android Meta Tags -->
    <meta name="theme-color" content="#DC2626">
    <meta name="mobile-web-app-capable" content="yes">
    
    <!-- User ID for push notifications -->
    <meta name="user-id" content="<?php echo $customer_id; ?>">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- PWA Script -->
<script src="pwa.js"></script>
<!-- Add push notification manager -->
<script src="push-manager.js"></script>

<script>



</script>


    <style>
        :root {
            --primary-red: #DC2626;
            --primary-amber: #F59E0B;
            --primary-yellow: #FCD34D;
            --light-gray: #F9FAFB;
            --medium-gray: #E5E7EB;
            --text-gray: #4B5563;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-gray);
            background-color: #ffffff;
            padding-bottom: 70px;
        }

        .gradient-bg {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            color: white;
        }

        /* Top Bar */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            color: white;
            padding: 15px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .top-bar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top-bar h1 {
            font-size: 1.5rem;
            margin: 0;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: white;
            color: var(--primary-red);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 10px;
            font-weight: bold;
        }

        /* Cards */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .card-header {
            background-color: white;
            border-bottom: 2px solid var(--medium-gray);
            padding: 15px;
            border-radius: 12px 12px 0 0 !important;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Progress bars */
        .progress {
            height: 10px;
            border-radius: 5px;
            background-color: var(--medium-gray);
        }

        .progress-bar {
            background: linear-gradient(135deg, var(--primary-amber), var(--primary-yellow));
            border-radius: 5px;
        }

        /* Gold rate display */
        .gold-rate-card {
            background: linear-gradient(135deg, #1f2937, #111827);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .gold-rate-card h3 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            font-weight: 700;
        }

        /* Bottom Navigation */
        .pwa-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: white;
            box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
        }

        .pwa-nav-item {
            text-align: center;
            color: var(--text-gray);
            text-decoration: none;
            flex: 1;
            padding: 8px 0;
            transition: all 0.3s ease;
        }

        .pwa-nav-item.active {
            color: var(--primary-red);
        }

        .pwa-nav-item i {
            font-size: 1.2rem;
            display: block;
            margin-bottom: 4px;
        }

        .pwa-nav-item span {
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Scheme cards */
        .scheme-card {
            border-left: 4px solid;
            padding-left: 15px;
            margin-bottom: 15px;
        }

        .scheme-card.gold {
            border-left-color: var(--primary-amber);
        }

        .scheme-card.silver {
            border-left-color: #9ca3af;
        }

        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--medium-gray);
        }

        .payment-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-completed {
            background-color: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .status-pending {
            background-color: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid var(--medium-gray);
        }

        .notification-item.unread {
            background-color: rgba(245, 158, 11, 0.05);
            border-left: 3px solid var(--primary-amber);
        }
        
        /* PWA Install Prompt */
        .pwa-install-prompt {
            position: fixed;
            bottom: 80px;
            left: 15px;
            right: 15px;
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            color: white;
            padding: 15px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            display: none;
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .pwa-install-prompt .install-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .pwa-install-prompt .app-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--primary-red);
            font-weight: bold;
        }

        .pwa-install-prompt .install-text {
            flex: 1;
        }

        .pwa-install-prompt .install-text h5 {
            margin: 0 0 5px 0;
            font-weight: 600;
        }

        .pwa-install-prompt .install-text p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .pwa-install-prompt .install-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .pwa-install-prompt .btn-install {
            background: white;
            color: var(--primary-red);
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            flex: 1;
            transition: all 0.3s;
        }

        .pwa-install-prompt .btn-install:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .pwa-install-prompt .btn-dismiss {
            background: transparent;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 20px;
            border-radius: 25px;
            cursor: pointer;
            flex: 1;
        }

        .pwa-install-prompt .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            opacity: 0.7;
        }

        .pwa-install-prompt .close-btn:hover {
            opacity: 1;
        }
        
        /* Manual Install Guide */
        .install-guide {
            margin-top: 20px;
        }
        
        .install-guide ol {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .install-guide li {
            margin-bottom: 5px;
        }
        
        /* PWA Offline Indicator */
.offline-indicator {
    position: fixed;
    top: 70px;
    right: 15px;
    background: #f59e0b;
    color: white;
    padding: 10px 15px;
    border-radius: 8px;
    z-index: 9999;
    display: none;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* App Installed Toast */
.pwa-toast {
    position: fixed;
    top: 70px;
    left: 50%;
    transform: translateX(-50%);
    background: #10b981;
    color: white;
    padding: 15px 20px;
    border-radius: 10px;
    z-index: 9999;
    display: none;
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
    text-align: center;
    min-width: 300px;
}

/* Update existing PWA install prompt styles */
.pwa-install-prompt {
    position: fixed;
    bottom: 80px;
    left: 15px;
    right: 15px;
    background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
    color: white;
    padding: 15px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    z-index: 10000;
    display: none;
    animation: slideUp 0.3s ease-out;
    border: 2px solid white;
}

@keyframes slideUp {
    from {
        transform: translateY(100px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

/* Add vibration animation for attention */
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.btn-install {
    animation: pulse 2s infinite;
}

/* Network status indicator */
.network-status {
    position: fixed;
    bottom: 140px;
    right: 15px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    z-index: 9999;
}

.network-online {
    background-color: #10b981;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.3);
}

.network-offline {
    background-color: #ef4444;
    box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.3);
}
    </style>
</head>
<body>
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="top-bar-content">
            <div>
                <h1><i class="fas fa-gem me-2"></i>My Gold Savings</h1>
                <small><?php echo date('l, F j, Y'); ?></small>
            </div>
            <div class="user-info">
                <div class="text-end">
                    <small>Welcome,</small>
                    <div><?php echo htmlspecialchars($user['full_name']); ?></div>
                </div>
                <div class="avatar">
                    <?php 
                    $initials = strtoupper(substr($user['full_name'], 0, 2));
                    echo $initials;
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container mt-3">
        <!-- Gold Rates -->
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="gold-rate-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="opacity-75">GOLD (22K)</small>
                            <h3>₹<?php echo number_format($gold_rate['gold_22k'], 2); ?></h3>
                            <div class="opacity-75">
                                <i class="fas fa-gem me-1"></i>Per gram
                            </div>
                        </div>
                        <i class="fas fa-gem fa-3x opacity-25"></i>
                    </div>
                    <small class="opacity-75">Updated: <?php echo date('h:i A'); ?></small>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="gold-rate-card" style="background: linear-gradient(135deg, #4b5563, #374151);">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="opacity-75">SILVER</small>
                            <h3>₹<?php echo number_format($gold_rate['silver_rate'], 2); ?></h3>
                            <div class="opacity-75">
                                <i class="fas fa-ring me-1"></i>Per gram
                            </div>
                        </div>
                        <i class="fas fa-ring fa-3x opacity-25"></i>
                    </div>
                    <small class="opacity-75">Updated: <?php echo date('h:i A'); ?></small>
                </div>
            </div>
        </div>
        
        <!-- Personal Details Card -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">My Account</h5>
                <a href="profile.php" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-edit me-1"></i>Edit
                </a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-warning rounded-circle p-2 me-3">
                                <i class="fas fa-user text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($user['full_name']); ?></h6>
                                <small class="text-muted">Customer ID: <?php echo strtoupper(substr($user['username'], 0, 5)) . $user['id']; ?></small>
                            </div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Email</small>
                            <div><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Phone</small>
                            <div><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="mb-3">
                            <small class="text-muted">Total Investment</small>
                            <h4>₹<?php echo number_format($stats['total_investment'], 2); ?></h4>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted">Active Schemes</small>
                            <h4><?php echo $stats['active_schemes']; ?></h4>
                        </div>
                        <?php if ($stats['next_payment']): ?>
                        
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Active Schemes -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">My Active Schemes</h5>
                <a href="schemes.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus me-1"></i>Add Scheme
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($schemes)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-gem fa-3x text-muted mb-3"></i>
                        <p>No active schemes found</p>
                        <a href="schemes.php" class="btn btn-primary">Browse Schemes</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($schemes as $scheme): 
                        $progress = $functions->calculateSchemeProgress($scheme['id']);
                    ?>
                    <div class="scheme-card <?php echo $scheme['scheme_type'] == 'silver' ? 'silver' : 'gold'; ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h6>
                                <small class="text-muted">₹<?php echo number_format($scheme['monthly_amount'], 2); ?>/month</small>
                            </div>
                            <span class="badge bg-<?php echo $scheme['status'] == 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($scheme['status']); ?></span>
                        </div>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <small>Progress: <?php echo $progress; ?>%</small>
                                <small><?php echo $scheme['paid_months']; ?> / <?php echo $scheme['tenure_months']; ?> months</small>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <small><i class="fas fa-calendar-alt me-1"></i>Next: <?php echo $scheme['next_payment_date'] ? Functions::formatDate($scheme['next_payment_date']) : 'Completed'; ?></small>
                            <?php if ($scheme['status'] == 'active'): ?>
                            <a href="payments.php?scheme=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-primary">Pay Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="schemes.php" class="btn btn-outline-primary">
                        <i class="fas fa-eye me-1"></i>View All Schemes
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="bg-danger rounded-circle p-3 mb-3 d-inline-block">
                            <i class="fas fa-rupee-sign fa-2x text-white"></i>
                        </div>
                        <h5 class="card-title">Make Payment</h5>
                        <p class="card-text text-muted small">Pay your scheme installment</p>
                        <a href="payments.php" class="btn btn-primary w-100">Pay Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="bg-warning rounded-circle p-3 mb-3 d-inline-block">
                            <i class="fas fa-file-invoice fa-2x text-white"></i>
                        </div>
                        <h5 class="card-title">Download Receipt</h5>
                        <p class="card-text text-muted small">Get payment receipt</p>
                        <a href="payments.php?action=receipts" class="btn btn-primary w-100">View Receipts</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <div class="bg-amber rounded-circle p-3 mb-3 d-inline-block">
                            <i class="fas fa-headset fa-2x text-white"></i>
                        </div>
                        <h5 class="card-title">Support</h5>
                        <p class="card-text text-muted small">Need help? Contact our team</p>
                        <a href="support.php" class="btn btn-primary w-100">Get Help</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Notifications & Payment History Row -->
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Notifications</h5>
                        <a href="notifications.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-4">
                                <p class="text-muted">No new notifications</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notification): ?>
                            <div class="notification-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><i class="fas fa-bell text-warning me-2"></i><?php echo htmlspecialchars($notification['title']); ?></h6>
                                    <small><?php echo Functions::formatDate($notification['created_at'], 'h:i A'); ?></small>
                                </div>
                                <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                <?php if (!$notification['is_read']): ?>
                                <small><a href="#" onclick="markNotificationRead(<?php echo $notification['id']; ?>)">Mark as read</a></small>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Payments</h5>
                        <a href="payments.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($payments)): ?>
                            <div class="text-center py-4">
                                <p class="text-muted">No payment history</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                            <div class="payment-item">
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($payment['scheme_name']); ?></div>
                                    <small class="text-muted"><?php echo Functions::formatDate($payment['payment_date']); ?></small>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">₹<?php echo number_format($payment['amount'], 2); ?></div>
                                    <span class="payment-status status-<?php echo $payment['status']; ?>"><?php echo ucfirst($payment['status']); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Manual Installation Guide (Always Visible) 
        <div class="card install-guide">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-mobile-alt me-2"></i>Install as App</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fab fa-android me-2 text-success"></i>Android (Chrome)</h6>
                        <ol class="small">
                            <li>Tap ⋮ (menu) in top right</li>
                            <li>Select "Install app" or "Add to Home screen"</li>
                            <li>Confirm installation</li>
                        </ol>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fab fa-apple me-2 text-secondary"></i>iPhone (Safari)</h6>
                        <ol class="small">
                            <li>Tap ⎙ (share) button</li>
                            <li>Scroll down, tap "Add to Home Screen"</li>
                            <li>Tap "Add" in top right</li>
                        </ol>
                    </div>
                </div>
                <div class="alert alert-info mt-3 mb-0 small">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Note:</strong> Make sure you're using <strong>https://</strong> (not http://) for PWA installation to work.
                </div>
            </div>
        </div>-->
    </div>
    
    <!-- Bottom Navigation -->
    <div class="pwa-nav">
        <a href="dashboard.php" class="pwa-nav-item active">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="schemes.php" class="pwa-nav-item">
            <i class="fas fa-gem"></i>
            <span>Schemes</span>
        </a>
        <a href="payments.php" class="pwa-nav-item">
            <i class="fas fa-rupee-sign"></i>
            <span>Pay</span>
        </a>
        <a href="profile.php" class="pwa-nav-item">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
        <a href="../logout.php" class="pwa-nav-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
    
    <!-- PWA Install Prompt -->
    <div id="pwaInstallPrompt" class="pwa-install-prompt">
        <div class="install-content">
            <div class="app-icon">
                <i class="fas fa-gem"></i>
            </div>
            <div class="install-text">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Install GoldSavings App</h5>
                        <p>Get app-like experience & notifications</p>
                    </div>
                    <button class="close-btn" id="closeInstallBtn">&times;</button>
                </div>
                <div class="install-buttons">
                    <button class="btn-install" id="installAppBtn">
                        <i class="fas fa-download me-1"></i> Install
                    </button>
                    <button class="btn-dismiss" id="dismissInstallBtn">
                        Maybe Later
                    </button>
                </div>
            </div>
        </div>
    </div>
<!-- Simple PWA Install Script -->
<script>
// Debug info
console.log('PWA Status Check:');
console.log('URL:', window.location.href);
console.log('HTTPS:', window.location.protocol === 'https:');
console.log('Service Worker Support:', 'serviceWorker' in navigator);
console.log('BeforeInstallPrompt Support:', 'BeforeInstallPromptEvent' in window);

// Simple service worker registration
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('service-worker.js')
            .then(function(registration) {
                console.log('ServiceWorker registration successful:', registration.scope);
                
                // Force the beforeinstallprompt event (if possible)
                setTimeout(() => {
                    // Try to trigger PWA install prompt
                    triggerPWAInstallPrompt();
                }, 2000);
            })
            .catch(function(error) {
                console.log('ServiceWorker registration failed:', error);
            });
    });
}

// Function to manually trigger PWA install
function triggerPWAInstallPrompt() {
    console.log('Attempting to trigger PWA install prompt...');
    
    // Check if we have a deferred prompt
    if (window.deferredPrompt) {
        console.log('Deferred prompt found, showing...');
        showInstallPrompt();
    } else {
        console.log('No deferred prompt found. Checking browser criteria...');
        
        // Browser might not show prompt automatically. Show manual instructions.
        showManualInstallGuide();
    }
}

// Global deferred prompt variable
let deferredPrompt;

// Listen for beforeinstallprompt event
window.addEventListener('beforeinstallprompt', (e) => {
    console.log('beforeinstallprompt event captured!');
    
    // Prevent Chrome 67 and earlier from automatically showing the prompt
    e.preventDefault();
    
    // Stash the event so it can be triggered later
    deferredPrompt = e;
    
    // Show install button/prompt
    showInstallPrompt();
    
    // Log for debugging
    console.log('PWA installation is available');
});

// Show the install prompt
function showInstallPrompt() {
    const prompt = document.getElementById('pwaInstallPrompt');
    if (prompt && deferredPrompt) {
        console.log('Showing install prompt UI');
        prompt.style.display = 'block';
    }
}

// Hide the install prompt
function hideInstallPrompt() {
    const prompt = document.getElementById('pwaInstallPrompt');
    if (prompt) {
        prompt.style.display = 'none';
    }
}

// Install PWA
async function installPWA() {
    if (!deferredPrompt) {
        showManualInstallGuide();
        return;
    }
    
    // Show the install prompt
    deferredPrompt.prompt();
    
    // Wait for the user to respond to the prompt
    const { outcome } = await deferredPrompt.userChoice;
    
    console.log(`User response: ${outcome}`);
    
    if (outcome === 'accepted') {
        console.log('User accepted the install');
        hideInstallPrompt();
        localStorage.setItem('pwaInstalled', 'true');
    } else {
        console.log('User dismissed the install');
        localStorage.setItem('pwaDismissed', 'true');
        hideInstallPrompt();
    }
    
    // Clear the deferredPrompt variable
    deferredPrompt = null;
}

// Show manual install guide
function showManualInstallGuide() {
    alert('📱 Install App Instructions:\n\n' +
          'Android Chrome:\n' +
          '1. Tap ⋮ (menu button)\n' +
          '2. Select "Install app" or "Add to Home screen"\n' +
          '3. Tap "Install"\n\n' +
          'iPhone Safari:\n' +
          '1. Tap ⎙ (share button)\n' +
          '2. Scroll down\n' +
          '3. Tap "Add to Home Screen"\n' +
          '4. Tap "Add"');
}

// Setup button event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Install button
    const installBtn = document.getElementById('installAppBtn');
    if (installBtn) {
        installBtn.addEventListener('click', installPWA);
    }
    
    // Dismiss button
    const dismissBtn = document.getElementById('dismissInstallBtn');
    if (dismissBtn) {
        dismissBtn.addEventListener('click', function() {
            hideInstallPrompt();
            localStorage.setItem('pwaDismissed', 'true');
        });
    }
    
    // Close button
    const closeBtn = document.getElementById('closeInstallBtn');
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            hideInstallPrompt();
            localStorage.setItem('pwaDismissed', 'true');
        });
    }
    
    // Auto-show manual guide if no prompt after 5 seconds
    setTimeout(() => {
        if (!deferredPrompt && !localStorage.getItem('pwaInstalled')) {
            console.log('No auto-prompt detected. Showing manual guide.');
            // Uncomment to auto-show manual guide
            // showManualInstallGuide();
        }
    }, 5000);
});

// App installed event
window.addEventListener('appinstalled', () => {
    console.log('PWA was installed');
    localStorage.setItem('pwaInstalled', 'true');
    hideInstallPrompt();
});
<!-- PWA Install Prompt -->
<div id="pwaInstallPrompt" class="pwa-install-prompt" style="display: none;">
    <div class="install-content">
        <div class="app-icon">
            <i class="fas fa-gem"></i>
        </div>
        <div class="install-text">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h5>Install GoldSavings App</h5>
                    <p>Get app-like experience & notifications</p>
                </div>
                <button class="close-btn" id="closeInstallBtn">&times;</button>
            </div>
            <div class="install-buttons">
                <button class="btn-install" id="installAppBtn">
                    <i class="fas fa-download me-1"></i> Install
                </button>
                <button class="btn-dismiss" id="dismissInstallBtn">
                    Maybe Later
                </button>
            </div>
        </div>
    </div>
</div>
</script>
<!-- Network Status Indicator -->
<div id="networkStatus" class="network-status"></div>

<!-- Offline Indicator -->
<div id="offlineIndicator" class="offline-indicator">
    <i class="fas fa-wifi-slash me-2"></i> You're offline
</div>

<!-- App Installed Toast -->
<div id="appInstalledToast" class="pwa-toast">
    <i class="fas fa-check-circle me-2"></i> App installed successfully!
</div>

<script>
// Network detection
window.addEventListener('online', () => {
    console.log('Network: Online');
    document.getElementById('networkStatus').className = 'network-status network-online';
    document.getElementById('offlineIndicator').style.display = 'none';
});

window.addEventListener('offline', () => {
    console.log('Network: Offline');
    document.getElementById('networkStatus').className = 'network-status network-offline';
    document.getElementById('offlineIndicator').style.display = 'block';
});

// Initial check
if (navigator.onLine) {
    document.getElementById('networkStatus').className = 'network-status network-online';
} else {
    document.getElementById('networkStatus').className = 'network-status network-offline';
    document.getElementById('offlineIndicator').style.display = 'block';
}
</script>
</body>
</html>