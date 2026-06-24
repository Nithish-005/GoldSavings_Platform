<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/lang.php'; // Multi-language support

// Add these headers AFTER session_start() or require_once statements
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Also add a unique version parameter to CSS/JS
$version = time(); 
// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get all available schemes
$stmt = $conn->query("SELECT * FROM schemes WHERE status = 'active' ORDER BY scheme_name");
$available_schemes = $stmt->fetchAll();

// Get customer schemes
$customer_schemes = $functions->getCustomerSchemes($customer_id);

// Get user details for the header
$stmt_user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$customer_id]);
$user = $stmt_user->fetch();

// Handle join scheme request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_scheme'])) {
    $scheme_id = $_POST['scheme_id'];
    $auto_debit = isset($_POST['auto_debit']) ? 1 : 0;
    
    // Get scheme details
    $scheme = $functions->getScheme($scheme_id);
    
    if ($scheme) {
        // Check if already enrolled
        $check_stmt = $conn->prepare("SELECT * FROM customer_schemes WHERE customer_id = ? AND scheme_id = ?");
        $check_stmt->execute([$customer_id, $scheme_id]);
        
        if ($check_stmt->rowCount() == 0) {
            // Enroll customer in scheme
            $stmt = $conn->prepare("
                INSERT INTO customer_schemes 
                (customer_id, scheme_id, enrollment_date, start_date, monthly_amount, tenure_months, auto_debit, next_payment_date, status) 
                VALUES (?, ?, CURDATE(), CURDATE(), ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'active')
            ");
            $stmt->execute([
                $customer_id, 
                $scheme_id,
                $scheme['monthly_amount'],
                $scheme['tenure_months'],
                $auto_debit,
            ]);
            
            // Send notification
            $functions->sendNotification(
                $customer_id, 
                'Scheme Enrollment', 
                "You have successfully enrolled in {$scheme['scheme_name']} scheme."
            );
            
            Session::setFlash('success', $lang['enroll_success'] ?? 'Successfully enrolled in scheme!');
            header('Location: schemes.php');
            exit();
        } else {
            $error = $lang['already_enrolled'] ?? 'You are already enrolled in this scheme';
        }
    } else {
        $error = $lang['scheme_not_found'] ?? 'Scheme not found';
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $lang['my_active_schemes']; ?> | THANGA ROJA JEWELLERS</title>
    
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
        }

        body {
            font-family: 'Inter', sans-serif;
            color: #1E293B;
            background-color: var(--soft-white);
            padding-bottom: 90px;
        }

        h1, h2, h3, h4, h5, .premium-font {
            font-family: 'Playfair Display', serif;
        }

        /* Clarity for Numbers and Symbols */
        .currency-symbol, .num-value, .progress-text {
            font-family: 'Inter', sans-serif !important;
            font-weight: 600;
        }

        /* --- Header --- */
        .top-bar {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-gold));
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            color: white;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            opacity: 0.9;
            transition: 0.3s;
        }

        .back-btn:hover { opacity: 1; transform: translateX(-3px); color: white; }

        .avatar-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            color: var(--primary-red);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            border: 2px solid rgba(255,255,255,0.5);
        }

        /* --- Tabs --- */
        .nav-pills-premium {
            background: #f1f5f9;
            padding: 5px;
            border-radius: 50px;
            margin-bottom: 30px;
        }

        .nav-pills-premium .nav-link {
            border-radius: 50px;
            color: #64748B;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 10px 20px;
            transition: 0.3s;
        }

        .nav-pills-premium .nav-link.active {
            background-color: white;
            color: var(--primary-red);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        /* --- Cards --- */
        .premium-card {
            background: white;
            border-radius: 15px;
            border: 1px solid rgba(180, 148, 31, 0.1);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .premium-card:hover { transform: translateY(-5px); }

        .card-header-gradient {
            background: linear-gradient(135deg, var(--primary-red), #be123c);
            padding: 20px 25px;
            color: white;
        }

        .progress-premium {
            height: 8px;
            background-color: #f1f5f9;
            border-radius: 10px;
            margin: 15px 0;
            overflow: hidden;
        }

        .progress-bar-premium {
            background: linear-gradient(to right, var(--primary-gold), var(--accent-gold));
            border-radius: 10px;
        }

        .btn-gold {
            background: linear-gradient(135deg, #B4941F 0%, #E5C766 50%, #B4941F 100%);
            background-size: 200% auto;
            color: white;
            border: none;
            padding: 12px;
            font-weight: 700;
            border-radius: 8px;
            text-transform: uppercase;
            font-size: 0.8rem;
            transition: 0.5s;
        }

        .btn-gold:hover { background-position: right center; color: white; }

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
        }

        .pwa-nav-item i { display: block; font-size: 1.3rem; margin-bottom: 4px; }
        .pwa-nav-item.active { color: var(--primary-red); }

        .lang-switch {
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            border: 1px solid white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="dashboard.php" class="back-btn">
                    <i class="fas fa-chevron-left me-2"></i> Dashboard
                </a>
                
                <!-- Added Logo & Title -->
                <div class="d-flex align-items-center">
                    <img src="../assets/images/logo.png" alt="Logo" height="30" class="me-2">
                    <h5 class="mb-0 fw-bold d-none d-sm-block"><?php echo $lang['schemes'] ?? 'Schemes'; ?></h5>
                </div>

                <div class="d-flex align-items-center">
                    <a href="?lang=<?php echo $current_lang == 'en' ? 'ta' : 'en'; ?>" class="lang-switch me-3">
                        <?php echo $current_lang == 'en' ? 'தமிழ்' : 'English'; ?>
                    </a>
                    
                    <!-- Added Logout Icon in Header -->
                    <a href="../logout.php" class="text-white me-3" title="<?php echo $lang['logout'] ?? 'Logout'; ?>">
                        <i class="fas fa-power-off"></i>
                    </a>

                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php Session::displayFlash(); ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Premium Tabs -->
        <ul class="nav nav-pills nav-pills-premium nav-fill" id="schemesTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="my-schemes-tab" data-bs-toggle="tab" data-bs-target="#my-schemes" type="button">
                    <i class="fas fa-gem me-2"></i><?php echo $lang['my_active_schemes']; ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="available-schemes-tab" data-bs-toggle="tab" data-bs-target="#available-schemes" type="button">
                    <i class="fas fa-plus-circle me-2"></i><?php echo $lang['available_schemes'] ?? 'Explore New'; ?>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="schemesTabContent">
            <!-- My Active Schemes -->
            <div class="tab-pane fade show active" id="my-schemes">
                <?php if (empty($customer_schemes)): ?>
                    <div class="text-center py-5">
                        <div class="bg-light d-inline-flex p-4 rounded-circle mb-3">
                            <i class="fas fa-gem fa-3x text-muted opacity-25"></i>
                        </div>
                        <h4 class="premium-font"><?php echo $lang['no_schemes_yet'] ?? 'No Active Savings'; ?></h4>
                        <p class="text-muted small px-4">Start your gold legacy today by exploring our hand-picked savings plans.</p>
                        <button class="btn btn-danger rounded-pill px-4 mt-2" onclick="document.getElementById('available-schemes-tab').click();">
                            <?php echo $lang['view_all']; ?>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($customer_schemes as $scheme): 
                            $progress = $functions->calculateSchemeProgress($scheme['id']);
                        ?>
                        <div class="col-md-6">
                            <div class="premium-card">
                                <div class="card-header-gradient d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-0 fw-bold premium-font"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                                        <small class="opacity-75"><?php echo $scheme['scheme_code']; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="mb-0 num-value"><span class="currency-symbol">₹</span><?php echo number_format($scheme['monthly_amount'], 0); ?></h5>
                                        <small class="opacity-75">/ month</small>
                                    </div>
                                </div>
                                <div class="card-body p-4">
                                    <div class="row g-3 mb-4">
                                        <div class="col-6">
                                            <small class="text-muted text-uppercase fw-bold ls-1" style="font-size: 0.6rem;">Total Duration</small>
                                            <div class="fw-bold text-dark num-value"><?php echo $scheme['tenure_months']; ?> Months</div>
                                        </div>
                                        <div class="col-6 text-end">
                                            <small class="text-muted text-uppercase fw-bold ls-1" style="font-size: 0.6rem;">Completed</small>
                                            <div class="fw-bold text-success num-value"><?php echo $scheme['paid_months']; ?> Months</div>
                                        </div>
                                    </div>
                                    
                                    <div class="progress-premium">
                                        <div class="progress-bar-premium h-100" style="width: <?php echo $progress; ?>%"></div>
                                    </div>
                                    <div class="d-flex justify-content-between mb-4">
                                        <small class="text-muted progress-text"><?php echo $progress; ?>% Completed</small>
                                        <small class="text-muted num-value"><?php echo $scheme['paid_months']; ?>/<?php echo $scheme['tenure_months']; ?></small>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                        <div>
                                            <small class="text-muted d-block" style="font-size: 0.65rem;">NEXT PAYMENT DUE</small>
                                            <span class="small fw-bold text-danger num-value"><?php echo $scheme['next_payment_date'] ? Functions::formatDate($scheme['next_payment_date']) : 'Matured'; ?></span>
                                        </div>
                                        <?php if ($scheme['status'] == 'active'): ?>
                                            <a href="payments.php?scheme=<?php echo $scheme['id']; ?>" class="btn btn-gold px-4 shadow-sm"><?php echo $lang['pay_now']; ?></a>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success-emphasis rounded-pill px-3 py-2">Matured</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Available Schemes -->
            <div class="tab-pane fade" id="available-schemes">
                <?php if (empty($available_schemes)): ?>
                    <div class="alert alert-info border-0 rounded-4">New collection of schemes is coming soon.</div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($available_schemes as $scheme): 
                            $check_stmt = $conn->prepare("SELECT * FROM customer_schemes WHERE customer_id = ? AND scheme_id = ?");
                            $check_stmt->execute([$customer_id, $scheme['id']]);
                            $is_enrolled = $check_stmt->rowCount() > 0;
                        ?>
                        <div class="col-md-6">
                            <div class="premium-card">
                                <div class="p-4 bg-light border-bottom d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold premium-font text-dark"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                                    <span class="badge bg-warning text-dark rounded-pill px-3">Active Now</span>
                                </div>
                                <div class="card-body p-4">
                                    <p class="text-muted small mb-4"><?php echo htmlspecialchars($scheme['description']); ?></p>
                                    
                                    <div class="row mb-4">
                                        <div class="col-6">
                                            <div class="p-3 bg-light rounded-4 text-center">
                                                <small class="text-muted d-block mb-1">Duration</small>
                                                <span class="fw-bold text-dark num-value"><?php echo $scheme['tenure_months']; ?> Months</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 bg-light rounded-4 text-center">
                                                <small class="text-muted d-block mb-1">Monthly</small>
                                                <span class="fw-bold text-danger num-value"><span class="currency-symbol">₹</span><?php echo number_format($scheme['monthly_amount'], 0); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <ul class="list-unstyled mb-4 small">
                                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Purity Guaranteed (BIS Hallmark)</li>
                                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Zero Making Charges on Maturity</li>
                                        <li class="mb-0"><i class="fas fa-check-circle text-success me-2"></i> <?php echo $scheme['gold_per_month']; ?>g Monthly Weight Credit</li>
                                    </ul>

                                    <?php if ($is_enrolled): ?>
                                        <button class="btn btn-secondary w-100 rounded-pill py-2" disabled>
                                            <i class="fas fa-check-circle me-2"></i>Already Enrolled
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-gold w-100 rounded-pill py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#joinModal<?php echo $scheme['id']; ?>">
                                            <i class="fas fa-plus-circle me-2"></i>Enroll Now
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Join Modal -->
                        <div class="modal fade" id="joinModal<?php echo $scheme['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                    <div class="modal-header bg-dark text-white border-0 py-3">
                                        <h5 class="modal-title premium-font">Confirm Enrollment</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body p-4">
                                            <p class="text-muted">You are about to start a new legacy with <strong><?php echo htmlspecialchars($scheme['scheme_name']); ?></strong>.</p>
                                            <div class="bg-light p-3 rounded-4 mb-4">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <small class="text-muted">Monthly Commitment</small>
                                                    <span class="fw-bold num-value">₹<?php echo number_format($scheme['monthly_amount'], 2); ?></span>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <small class="text-muted">Total Tenure</small>
                                                    <span class="fw-bold num-value"><?php echo $scheme['tenure_months']; ?> Months</span>
                                                </div>
                                            </div>
                                            <div class="form-check custom-check">
                                                <input class="form-check-input" type="checkbox" name="auto_debit" id="autoDebit<?php echo $scheme['id']; ?>" checked>
                                                <label class="form-check-label small text-muted" for="autoDebit<?php echo $scheme['id']; ?>">
                                                    Enable seamless auto-debit for monthly savings
                                                </label>
                                            </div>
                                            <input type="hidden" name="scheme_id" value="<?php echo $scheme['id']; ?>">
                                        </div>
                                        <div class="modal-footer border-0 p-4 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="join_scheme" class="btn btn-gold rounded-pill px-4">Accept & Join</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php include 'footer.php'; ?>