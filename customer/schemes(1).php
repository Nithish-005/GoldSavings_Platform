<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';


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

// Get all available schemes
$stmt = $conn->query("SELECT * FROM schemes WHERE status = 'active' ORDER BY scheme_name");
$available_schemes = $stmt->fetchAll();

// Get customer schemes
$customer_schemes = $functions->getCustomerSchemes($customer_id);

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
                "You have successfully enrolled in {$scheme['scheme_name']} scheme. First payment due in 30 days."
            );
            
            Session::setFlash('success', 'Successfully enrolled in scheme!');
            header('Location: schemes.php');
            exit();
        } else {
            $error = 'You are already enrolled in this scheme';
        }
    } else {
        $error = 'Scheme not found';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schemes | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-red: #DC2626;
            --primary-amber: #F59E0B;
            --primary-yellow: #FCD34D;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 70px;
            background-color: #f8f9fa;
        }
        
        .scheme-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            height: 100%;
        }
        
        .scheme-card:hover {
            transform: translateY(-5px);
        }
        
        .scheme-header {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            color: white;
            padding: 20px;
            border-radius: 12px 12px 0 0;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #b91c1c, #d97706);
        }
        
        .nav-tabs .nav-link.active {
            border-bottom: 3px solid var(--primary-red);
            color: var(--primary-red);
        }
        
        .progress {
            height: 8px;
        }
        
        .progress-bar {
            background: linear-gradient(135deg, var(--primary-amber), var(--primary-yellow));
        }
        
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
    </style>
</head>
<body>
    <!-- Top Bar -->
    <nav class="navbar navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
            <h4 class="mb-0">My Schemes</h4>
        </div>
    </nav>

    <div class="container mt-4">
        <?php Session::displayFlash(); ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" id="schemesTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="my-schemes-tab" data-bs-toggle="tab" data-bs-target="#my-schemes" type="button">
                    My Schemes (<?php echo count($customer_schemes); ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="available-schemes-tab" data-bs-toggle="tab" data-bs-target="#available-schemes" type="button">
                    Available Schemes (<?php echo count($available_schemes); ?>)
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="schemesTabContent">
            <!-- My Schemes Tab -->
            <div class="tab-pane fade show active" id="my-schemes">
                <?php if (empty($customer_schemes)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-gem fa-4x text-muted mb-3"></i>
                        <h4>No Schemes Yet</h4>
                        <p class="text-muted">You haven't joined any gold saving schemes yet.</p>
                        <a href="#available-schemes" class="btn btn-primary" data-bs-toggle="tab">Browse Schemes</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($customer_schemes as $scheme): 
                            $progress = $functions->calculateSchemeProgress($scheme['id']);
                        ?>
                        <div class="col-md-6 mb-4">
                            <div class="scheme-card">
                                <div class="scheme-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                                        <span class="badge bg-light text-dark"><?php echo $scheme['scheme_code']; ?></span>
                                    </div>
                                    <p class="mb-0 mt-2">₹<?php echo number_format($scheme['monthly_amount'], 2); ?>/month</p>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">Tenure</small>
                                            <div class="fw-bold"><?php echo $scheme['tenure_months']; ?> months</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Paid</small>
                                            <div class="fw-bold"><?php echo $scheme['paid_months']; ?> months</div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small>Progress</small>
                                            <small><?php echo $progress; ?>%</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">Status</small>
                                            <div><span class="badge bg-<?php echo $scheme['status'] == 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($scheme['status']); ?></span></div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Next Payment</small>
                                            <div class="fw-bold"><?php echo $scheme['next_payment_date'] ? Functions::formatDate($scheme['next_payment_date']) : 'Completed'; ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if ($scheme['status'] == 'active'): ?>
                                            <a href="payments.php?scheme=<?php echo $scheme['id']; ?>" class="btn btn-primary">
                                                <i class="fas fa-rupee-sign me-1"></i>Make Payment
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-success" disabled>
                                                <i class="fas fa-check me-1"></i>Completed
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Available Schemes Tab -->
            <div class="tab-pane fade" id="available-schemes">
                <?php if (empty($available_schemes)): ?>
                    <div class="alert alert-info">No schemes available at the moment.</div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($available_schemes as $scheme): 
                            // Check if already enrolled
                            $check_stmt = $conn->prepare("SELECT * FROM customer_schemes WHERE customer_id = ? AND scheme_id = ?");
                            $check_stmt->execute([$customer_id, $scheme['id']]);
                            $is_enrolled = $check_stmt->rowCount() > 0;
                        ?>
                        <div class="col-md-6 mb-4">
                            <div class="scheme-card">
                                <div class="scheme-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                                        <span class="badge bg-light text-dark"><?php echo $scheme['scheme_code']; ?></span>
                                    </div>
                                    <p class="mb-0 mt-2">₹<?php echo number_format($scheme['monthly_amount'], 2); ?>/month</p>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <p class="text-muted mb-2"><?php echo htmlspecialchars($scheme['description']); ?></p>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">Tenure</small>
                                            <div class="fw-bold"><?php echo $scheme['tenure_months']; ?> months</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Gold/Month</small>
                                            <div class="fw-bold"><?php echo $scheme['gold_per_month']; ?>g</div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">Interest Rate</small>
                                            <div class="fw-bold"><?php echo $scheme['interest_rate']; ?>%</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Type</small>
                                            <div class="fw-bold text-capitalize"><?php echo $scheme['scheme_type']; ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if ($is_enrolled): ?>
                                            <button class="btn btn-secondary" disabled>
                                                <i class="fas fa-check-circle me-1"></i>Already Enrolled
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#joinModal<?php echo $scheme['id']; ?>">
                                                <i class="fas fa-plus-circle me-1"></i>Join Scheme
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Join Modal -->
                        <div class="modal fade" id="joinModal<?php echo $scheme['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Join <?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <p>You are about to join <strong><?php echo htmlspecialchars($scheme['scheme_name']); ?></strong></p>
                                                <div class="alert alert-info">
                                                    <h6>Scheme Details:</h6>
                                                    <ul class="mb-0">
                                                        <li>Monthly Amount: ₹<?php echo number_format($scheme['monthly_amount'], 2); ?></li>
                                                        <li>Tenure: <?php echo $scheme['tenure_months']; ?> months</li>
                                                        <li>Gold per Month: <?php echo $scheme['gold_per_month']; ?>g</li>
                                                        <li>Total Gold: <?php echo $scheme['gold_per_month'] * $scheme['tenure_months']; ?>g</li>
                                                    </ul>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="auto_debit" id="autoDebit<?php echo $scheme['id']; ?>" checked>
                                                    <label class="form-check-label" for="autoDebit<?php echo $scheme['id']; ?>">
                                                        Enable Auto-Debit
                                                    </label>
                                                </div>
                                                <small class="text-muted">Amount will be automatically deducted each month</small>
                                            </div>
                                            <input type="hidden" name="scheme_id" value="<?php echo $scheme['id']; ?>">
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="join_scheme" class="btn btn-primary">Confirm Join</button>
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

    <!-- Bottom Navigation -->
    <div class="pwa-nav">
        <a href="dashboard.php" class="pwa-nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="schemes.php" class="pwa-nav-item active">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Activate tab from URL hash
        document.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash;
            if (hash) {
                const trigger = document.querySelector(`[data-bs-target="${hash}"]`);
                if (trigger) {
                    const tab = new bootstrap.Tab(trigger);
                    tab.show();
                }
            }
        });
    </script>
</body>
</html>