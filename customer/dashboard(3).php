<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get customer stats
$stats = $functions->getCustomerStats($customer_id);

// Get customer schemes
$schemes = $functions->getCustomerSchemes($customer_id);

// Get customer payments
$payments = $functions->getCustomerPayments($customer_id, 5);

// Get gold rate
$gold_rate = $functions->getGoldRate();

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();

header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Also add a unique version parameter to CSS/JS
$version = time(); // Use timestamp to force cache busting
// Force clear cache for this user's data
if (isset($cacheManager)) {
    $cacheManager->delete('customer_schemes_' . $customer_id);
    $cacheManager->delete('customer_stats_' . $customer_id);
    $cacheManager->delete('customer_payments_' . $customer_id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | <?php echo APP_NAME; ?></title>
    
    <!-- Remove PWA Manifest and notification-related meta tags -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
        
        /* Quick Action Cards */
        .quick-action-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            height: 100%;
        }
        
        .quick-action-card:hover {
            transform: translateY(-5px);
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
                        <?php if (isset($stats['next_payment']) && $stats['next_payment']): ?>
                        <div class="mb-2">
                            <small class="text-muted">Next Payment Due</small>
                            <div><?php echo Functions::formatDate($stats['next_payment']); ?></div>
                        </div>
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
                <div class="card quick-action-card">
                    <div class="card-body text-center">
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
                <div class="card quick-action-card">
                    <div class="card-body text-center">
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
                <div class="card quick-action-card">
                    <div class="card-body text-center">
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
        <!-- New Arrivals -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">New Arrivals</h5>
        <a href="new_arrivals.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="card-body">
        <?php
        // Get 3 latest new arrivals
        $stmt = $conn->prepare("
            SELECT * FROM new_arrivals 
            WHERE status = 'active' AND expires_at > NOW()
            ORDER BY created_at DESC 
            LIMIT 3
        ");
        $stmt->execute();
        $latest_arrivals = $stmt->fetchAll();
        
        if (empty($latest_arrivals)): ?>
            <div class="text-center py-3">
                <i class="fas fa-gem text-muted fa-2x mb-2"></i>
                <p class="text-muted mb-0">No new arrivals at the moment</p>
                <small>Check back soon for new gold items</small>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($latest_arrivals as $item): 
                    $images = explode(',', $item['image_paths']);
                    $first_image = $images[0];
                ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?php echo '../' . $first_image; ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($item['gold_item_name']); ?>"
                             style="height: 150px; object-fit: cover; cursor: pointer;"
                             onclick="viewItem(<?php echo $item['id']; ?>)">
                        <div class="card-body p-3">
                            <h6 class="card-title mb-1"><?php echo htmlspecialchars(substr($item['gold_item_name'], 0, 20)); ?>...</h6>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-weight me-1"></i>
                                    <?php echo $item['weight_grams']; ?>g
                                </small>
                                <button class="btn btn-sm btn-outline-success" 
                                        onclick="enquireOnWhatsApp(
                                            '<?php echo $item['whatsapp_number']; ?>',
                                            '<?php echo htmlspecialchars($item['gold_item_name']); ?>',
                                            '<?php echo $item['weight_grams']; ?>'
                                        )">
                                    <i class="fab fa-whatsapp"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-3">
                <a href="new_arrivals.php" class="btn btn-outline-primary">
                    <i class="fas fa-eye me-1"></i>View All New Arrivals
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
        <!-- Payment History (Removed Notifications) -->
        <div class="card">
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
    
    <!-- Simple Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Simple script for toggling active nav items
    document.addEventListener('DOMContentLoaded', function() {
        const currentPage = window.location.pathname.split('/').pop();
        const navItems = document.querySelectorAll('.pwa-nav-item');
        
        navItems.forEach(item => {
            item.classList.remove('active');
        });
        
        // Find and activate the current page's nav item
        navItems.forEach(item => {
            if (item.getAttribute('href') === currentPage || 
                (currentPage === '' && item.getAttribute('href') === 'dashboard.php')) {
                item.classList.add('active');
            }
        });
    });
    
    
    
    
    // View item details
function viewItem(itemId) {
    window.location.href = `new_arrivals.php#itemModal${itemId}`;
}

// WhatsApp enquiry function (same as in new_arrivals.php)
function enquireOnWhatsApp(phone, itemName, weight) {
    // Clean phone number
    phone = phone.replace(/\s+/g, '').replace('+', '');
    
    // Create message
    const message = `Hello, I'm interested in this gold item:\nModel: ${itemName}\nWeight: ${weight} grams`;
    
    // Encode message for URL
    const encodedMessage = encodeURIComponent(message);
    
    // Open WhatsApp
    window.open(`https://wa.me/${phone}?text=${encodedMessage}`, '_blank');
}
    </script>
    
    
</body>
</html>