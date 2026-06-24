<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/lang.php'; // Multi-language support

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

// Cache busting
$version = time(); 
if (isset($cacheManager)) {
    $cacheManager->delete('customer_schemes_' . $customer_id);
    $cacheManager->delete('customer_stats_' . $customer_id);
    $cacheManager->delete('customer_payments_' . $customer_id);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['dashboard_title']; ?> | <?php echo APP_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --deep-black: #0F172A;
            --soft-white: #FDFCFB;
            --accent-gold: #D4AF37;
            --trend-up: #10B981;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: #1E293B;
            background-color: var(--soft-white);
            padding-bottom: 90px; /* Space for PWA Nav */
        }

        /* Titles and premium headings use Serif */
        h1, h2, h5, .premium-font {
            font-family: 'Playfair Display', serif;
        }

        /* Specific override: Numbers and Symbols should always be "Normal" Sans-Serif font for clarity */
        .rate-box h4, .text-danger h3, .currency-symbol, .investment-value {
            font-family: 'Inter', sans-serif !important;
        }

        /* --- Header / Top Bar --- */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-gold));
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .top-bar h5, .top-bar h6, .top-bar .text-muted, .top-bar span {
            color: white !important;
        }

        .avatar-circle {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: white;
            color: var(--primary-red);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid rgba(255,255,255,0.5);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        /* --- Rate Dashboard --- */
        .rate-box {
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08);
            height: 100%;
            transition: transform 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .rate-box:hover { transform: translateY(-3px); }

        .rate-box.gold { 
            background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
            border-left: 5px solid var(--primary-gold);
            color: #92400E;
        }

        .rate-box.silver { 
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            border-left: 5px solid #64748B;
            color: #334155;
        }

        .currency-symbol {
            color: inherit;
            margin-right: 2px;
            font-weight: 600;
        }

        /* --- Cards --- */
        .premium-card {
            background: white;
            border-radius: 15px;
            border: 1px solid rgba(180, 148, 31, 0.1);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .card-header-premium {
            background: #fff;
            padding: 20px 25px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title-premium {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            color: var(--deep-black);
        }

        /* --- Scheme Cards --- */
        .scheme-item {
            padding: 20px;
            border: 1px solid #f1f5f9;
            border-radius: 12px;
            margin-bottom: 15px;
            transition: 0.3s;
        }
        
        .scheme-item:hover { border-color: var(--primary-gold); }

        .progress-premium {
            height: 8px;
            background-color: #f1f5f9;
            border-radius: 10px;
            margin: 12px 0;
            overflow: hidden;
        }

        .progress-bar-premium {
            background: linear-gradient(to right, var(--primary-gold), var(--accent-gold));
            border-radius: 10px;
        }

        /* --- Quick Actions --- */
        .action-icon-box {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 1.2rem;
            transition: 0.3s;
        }

        .quick-action-link:hover .action-icon-box {
            transform: scale(1.1);
        }

        /* --- PWA Nav --- */
        .pwa-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(180, 148, 31, 0.15);
            display: flex;
            padding: 12px 0;
            z-index: 2000;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.05);
        }

        .pwa-nav-item {
            flex: 1;
            text-align: center;
            color: #94A3B8;
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .pwa-nav-item i {
            display: block;
            font-size: 1.3rem;
            margin-bottom: 4px;
        }

        .pwa-nav-item.active {
            color: var(--primary-red);
        }

        /* --- Custom Styles --- */
        .lang-switch {
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            border: 1px solid white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
            transition: 0.3s;
        }

        .lang-switch:hover { background: white; color: var(--primary-red) !important; }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <!-- Updated Logo Path -->
                    <img src="../assets/images/logo.png" alt="Logo" height="40" class="me-2" onerror="this.style.display='none'">
                    <div>
                        <h5 class="mb-0 fw-bold d-none d-sm-block text-white"><?php echo $lang['dashboard_title']; ?></h5>
                        <h6 class="mb-0 fw-bold d-block d-sm-none text-white">Dashboard</h6>
                    </div>
                </div>
                
                <div class="d-flex align-items-center">
                    <a href="?lang=<?php echo $current_lang == 'en' ? 'ta' : 'en'; ?>" class="lang-switch me-3 d-none d-md-block">
                        <?php echo $current_lang == 'en' ? 'தமிழ்' : 'English'; ?>
                    </a>
                    <div class="text-end me-3 d-none d-md-block">
                        <small class="text-white d-block opacity-75" style="font-size: 0.7rem;"><?php echo $lang['welcome']; ?>,</small>
                        <span class="fw-bold small text-white"><?php echo htmlspecialchars($user['full_name']); ?></span>
                    </div>
                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Live Market Section -->
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="rate-box gold">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <small class="fw-bold text-uppercase" style="font-size: 0.65rem; opacity: 0.8;"><?php echo $lang['gold_22k']; ?></small>
                        <span class="text-success small fw-bold"><span class="spinner-grow spinner-grow-sm" role="status" style="width: 8px; height: 8px;"></span> Live</span>
                    </div>
                    <h4 class="fw-bold mb-0"><span class="currency-symbol">₹</span><?php echo number_format($gold_rate['gold_22k'], 2); ?></h4>
                    <small style="font-size: 0.7rem; opacity: 0.8;"><?php echo $lang['per_gram']; ?></small>
                </div>
            </div>
            <div class="col-6">
                <div class="rate-box silver">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <small class="fw-bold text-uppercase" style="font-size: 0.65rem; opacity: 0.8;"><?php echo $lang['silver']; ?></small>
                        <span class="text-success small fw-bold"><span class="spinner-grow spinner-grow-sm" role="status" style="width: 8px; height: 8px;"></span> Live</span>
                    </div>
                    <h4 class="fw-bold mb-0"><span class="currency-symbol">₹</span><?php echo number_format($gold_rate['silver_rate'], 2); ?></h4>
                    <small style="font-size: 0.7rem; opacity: 0.8;"><?php echo $lang['per_gram']; ?></small>
                </div>
            </div>
        </div>

        <!-- Account Summary Card -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium"><?php echo $lang['my_account']; ?></h5>
                <a href="profile.php" class="btn btn-sm btn-outline-danger rounded-pill px-3" style="font-size: 0.75rem;">
                    <i class="fas fa-edit me-1"></i><?php echo $lang['edit']; ?>
                </a>
            </div>
            <div class="card-body p-4">
                <div class="row align-items-center">
                    <div class="col-md-7 mb-4 mb-md-0 border-end-md">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-light p-3 rounded-4 me-3 text-danger shadow-sm">
                                <i class="fas fa-id-badge fa-lg"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($user['full_name']); ?></h6>
                                <p class="text-muted small mb-0"><?php echo $lang['customer_id']; ?>: TRJ-<?php echo str_pad($user['id'], 5, '0', STR_PAD_LEFT); ?></p>
                            </div>
                        </div>
                        <div class="row g-2 mt-2">
                            <div class="col-6">
                                <small class="text-muted d-block">Phone</small>
                                <span class="small fw-semibold text-dark"><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Email</small>
                                <span class="small fw-semibold text-truncate d-block text-dark"><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5 ps-md-4">
                        <div class="text-center text-md-start">
                            <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1" style="font-size: 0.65rem;"><?php echo $lang['total_investment']; ?></small>
                            <h3 class="fw-bold text-danger"><span class="currency-symbol">₹</span><?php echo number_format($stats['total_investment'], 2); ?></h3>
                            <div class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 mt-2 rounded-pill">
                                <i class="fas fa-gem me-1"></i> <?php echo $stats['active_schemes']; ?> <?php echo $lang['active_schemes']; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        

        <!-- Quick Actions Grid -->
        <div class="row g-3 mb-4">
            <div class="col-4">
                <a href="payments.php" class="text-decoration-none quick-action-link">
                    <div class="premium-card p-3 text-center mb-0">
                        <div class="action-icon-box bg-danger-subtle text-danger">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                        <span class="small fw-bold text-dark d-block"><?php echo $lang['pay_now']; ?></span>
                    </div>
                </a>
            </div>
            <div class="col-4">
                <a href="dg_scheme_list.php" class="text-decoration-none quick-action-link">
                    <div class="premium-card p-3 text-center mb-0">
                        <div class="action-icon-box bg-warning-subtle text-warning">
                            <i class="fas fa-coins"></i>
                        </div>
                        <span class="small fw-bold text-dark d-block">DigiGold</span>
                    </div>
                </a>
            </div>
            <div class="col-4">
                <a href="support.php" class="text-decoration-none quick-action-link">
                    <div class="premium-card p-3 text-center mb-0">
                        <div class="action-icon-box bg-primary-subtle text-primary">
                            <i class="fas fa-headset"></i>
                        </div>
                        <span class="small fw-bold text-dark d-block"><?php echo $lang['support']; ?></span>
                    </div>
                </a>
            </div>
        </div>

        <!-- Active Schemes -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium"><?php echo $lang['my_active_schemes']; ?></h5>
                <a href="schemes.php" class="btn btn-sm btn-danger rounded-pill px-3" style="font-size: 0.75rem;">
                    <i class="fas fa-plus me-1"></i><?php echo $lang['add_scheme']; ?>
                </a>
            </div>
            <div class="card-body p-4">
                <?php if (empty($schemes)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-gem fa-3x text-muted mb-3 opacity-25"></i>
                        <p class="text-muted">No active schemes found</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($schemes as $scheme): 
                        $progress = $functions->calculateSchemeProgress($scheme['id']);
                    ?>
                    <div class="scheme-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="fw-bold mb-1 premium-font text-dark"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h6>
                                <p class="text-muted small mb-0"><span class="currency-symbol">₹</span><?php echo number_format($scheme['monthly_amount'], 2); ?> / Month</p>
                            </div>
                            <span class="badge bg-<?php echo $scheme['status'] == 'active' ? 'success' : 'secondary'; ?>-subtle text-<?php echo $scheme['status'] == 'active' ? 'success' : 'secondary'; ?>-emphasis px-3 rounded-pill">
                                <?php echo ucfirst($scheme['status']); ?>
                            </span>
                        </div>
                        
                        <div class="progress-premium">
                            <div class="progress-bar-premium h-100" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <small class="text-muted fw-bold"><?php echo $progress; ?>% <?php echo $lang['progress']; ?></small>
                            <small class="text-muted fw-bold"><?php echo $scheme['paid_months']; ?>/<?php echo $scheme['tenure_months']; ?> Months</small>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <small class="text-muted d-flex align-items-center">
                                <i class="fas fa-calendar-alt text-danger me-2"></i>
                                <span>Next: <?php echo $scheme['next_payment_date'] ? Functions::formatDate($scheme['next_payment_date']) : 'Completed'; ?></span>
                            </small>
                            <?php if ($scheme['status'] == 'active'): ?>
                                <a href="payments.php?scheme=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-gold px-3"><?php echo $lang['pay_now']; ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- My DigiGold Savings -->
        <?php include 'dg_dashboard_widget.php'; ?>

        <!-- New Arrivals Showcase -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium"><?php echo $lang['new_arrivals']; ?></h5>
                <a href="new_arrivals.php" class="btn btn-sm btn-link text-danger text-decoration-none fw-bold" style="font-size: 0.75rem;"><?php echo $lang['view_all']; ?></a>
            </div>
            <div class="card-body p-3">
                <div class="row g-2">
                    <?php
                    $stmt = $conn->prepare("SELECT * FROM new_arrivals WHERE status = 'active' AND expires_at > NOW() ORDER BY created_at DESC LIMIT 3");
                    $stmt->execute();
                    $latest_arrivals = $stmt->fetchAll();
                    
                    if (empty($latest_arrivals)): ?>
                        <div class="col-12 text-center py-4 text-muted small">New arrivals coming soon</div>
                    <?php else: ?>
                        <?php foreach ($latest_arrivals as $item): 
                            $images = explode(',', $item['image_paths']);
                        ?>
                        <div class="col-4">
                            <div class="border rounded-3 overflow-hidden shadow-sm h-100 bg-white" onclick="viewItem(<?php echo $item['id']; ?>)" style="cursor: pointer;">
                                <img src="<?php echo '../' . $images[0]; ?>" class="img-fluid" style="height: 100px; width: 100%; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1601121141461-9d6647bca1ed?auto=format&fit=crop&q=60&w=400'">
                                <div class="p-2 text-center">
                                    <p class="mb-0 fw-bold text-truncate text-dark" style="font-size: 0.65rem;"><?php echo htmlspecialchars($item['gold_item_name']); ?></p>
                                    <small class="text-danger fw-bold" style="font-size: 0.6rem;"><span class="currency-symbol"></span><?php echo $item['weight_grams']; ?>g</small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium"><?php echo $lang['recent_payments']; ?></h5>
                <a href="payments.php" class="btn btn-sm btn-link text-danger text-decoration-none fw-bold" style="font-size: 0.75rem;"><?php echo $lang['view_all']; ?></a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($payments)): ?>
                    <div class="text-center py-4 text-muted small">No payment history</div>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                        <div>
                            <div class="small fw-bold premium-font text-dark"><?php echo htmlspecialchars($payment['scheme_name']); ?></div>
                            <small class="text-muted" style="font-size: 0.7rem;"><?php echo Functions::formatDate($payment['payment_date']); ?></small>
                        </div>
                        <div class="text-end">
                            <div class="small fw-bold text-success"><span class="currency-symbol">₹</span><?php echo number_format($payment['amount'], 2); ?></div>
                            <span class="badge bg-light text-muted border-0 p-0" style="font-size: 0.6rem;"><?php echo strtoupper($payment['status']); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- PWA Bottom Navigation Bar -->
    <div class="pwa-nav">
        <a href="dashboard.php" class="pwa-nav-item active">
            <i class="fas fa-home"></i><span><?php echo $lang['home']; ?></span>
        </a>
        <a href="schemes.php" class="pwa-nav-item">
            <i class="fas fa-gem"></i><span><?php echo $lang['schemes']; ?></span>
        </a>
        <a href="dg_scheme_list.php" class="pwa-nav-item">
            <i class="fas fa-coins"></i><span>DigiGold</span>
        </a>
        <a href="payments.php" class="pwa-nav-item">
            <i class="fas fa-wallet"></i><span><?php echo $lang['pay']; ?></span>
        </a>
        <a href="profile.php" class="pwa-nav-item">
            <i class="fas fa-user-circle"></i><span><?php echo $lang['profile']; ?></span>
        </a>
        <a href="../logout.php" class="pwa-nav-item">
            <i class="fas fa-power-off"></i><span><?php echo $lang['logout']; ?></span>
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const currentPage = window.location.pathname.split('/').pop();
        const navItems = document.querySelectorAll('.pwa-nav-item');
        navItems.forEach(item => {
            if (item.getAttribute('href') === currentPage || (currentPage === '' && item.getAttribute('href') === 'dashboard.php')) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });
    });

    function viewItem(itemId) { window.location.href = `new_arrivals.php#itemModal${itemId}`; }
    </script>
</body>
</html>