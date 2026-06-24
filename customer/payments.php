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
$version = time(); // Use timestamp to force cache busting

// Check customer access
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get user details for header
$stmt_user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$customer_id]);
$user = $stmt_user->fetch();

// Get active schemes for payment
$stmt = $conn->prepare("
    SELECT cs.*, s.scheme_name, s.scheme_code 
    FROM customer_schemes cs 
    JOIN schemes s ON cs.scheme_id = s.id 
    WHERE cs.customer_id = ? AND cs.status = 'active' 
    ORDER BY cs.next_payment_date
");
$stmt->execute([$customer_id]);
$active_schemes = $stmt->fetchAll();

// Check for maturity period
$is_maturity_period = false;
foreach ($active_schemes as $scheme_item) {
    if ($functions->isMaturityPeriod($scheme_item['id'])) {
        $is_maturity_period = true;
        break;
    }
}

// Get payment history
$stmt = $conn->prepare("
    SELECT p.*, s.scheme_name, s.scheme_code 
    FROM payments p 
    JOIN schemes s ON p.scheme_id = s.id 
    WHERE p.customer_id = ? 
    ORDER BY p.payment_date DESC 
    LIMIT 50
");
$stmt->execute([$customer_id]);
$payment_history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments | <?php echo APP_NAME; ?></title>
    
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
            --success-green: #10B981;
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

        /* Normal font override for numbers and currency symbols */
        .currency-symbol, .num-value, .amount-display, table td {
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
        }
        .back-btn:hover { opacity: 1; color: white; transform: translateX(-3px); transition: 0.3s; }

        /* --- Custom Tabs --- */
        .nav-pills-premium {
            background: #f1f5f9;
            padding: 5px;
            border-radius: 50px;
            margin-bottom: 25px;
        }
        .nav-pills-premium .nav-link {
            border-radius: 50px;
            color: #64748B;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 10px 20px;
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
            margin-bottom: 20px;
            overflow: hidden;
        }
        .card-header-premium {
            background: #fff;
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        /* --- List Group Selection --- */
        .select-scheme {
            border: 1px solid #f1f5f9;
            border-radius: 12px !important;
            margin-bottom: 10px;
            padding: 15px;
            transition: 0.3s;
        }
        .select-scheme.active {
            border-color: var(--primary-gold) !important;
            background-color: #fffcf0 !important;
            color: var(--deep-black) !important;
            box-shadow: 0 4px 12px rgba(180, 148, 31, 0.1);
        }
        .select-scheme.scheme-disabled {
            opacity: 0.5;
            background: #f8fafc;
            cursor: not-allowed;
        }

        /* --- Form Styling --- */
        .form-label-premium {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
            color: #64748B;
            margin-bottom: 8px;
        }
        .form-control-premium {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
        }

        .btn-gold {
            background: linear-gradient(135deg, #B4941F 0%, #E5C766 50%, #B4941F 100%);
            background-size: 200% auto;
            color: white;
            border: none;
            padding: 15px;
            font-weight: 700;
            border-radius: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.5s;
        }
        .btn-gold:hover { background-position: right center; color: white; transform: translateY(-2px); }

        /* --- Success Modal --- */
        .success-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .success-overlay.active { display: flex; animation: fadeIn 0.3s ease; }
        .success-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            text-align: center;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        .checkmark-circle {
            width: 80px; height: 80px;
            background: var(--success-green);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 40px;
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
        }

        /* --- PWA Nav --- */
        .pwa-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(180, 148, 31, 0.15);
            display: flex; padding: 12px 0; z-index: 2000;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.05);
        }
        .pwa-nav-item { flex: 1; text-align: center; color: #94A3B8; text-decoration: none; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; }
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

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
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
                    <h5 class="mb-0 fw-bold d-none d-sm-block">Manage Payments</h5>
                </div>

                <div class="d-flex align-items-center">
                    <a href="?lang=<?php echo $current_lang == 'en' ? 'ta' : 'en'; ?>" class="lang-switch me-3">
                        <?php echo $current_lang == 'en' ? 'தமிழ்' : 'English'; ?>
                    </a>
                    
                    <!-- Added Logout Icon in Header -->
                    <a href="../logout.php" class="text-white me-3" title="<?php echo $lang['logout'] ?? 'Logout'; ?>">
                        <i class="fas fa-power-off"></i>
                    </a>

                    <div class="text-end me-3 d-none d-md-block">
                        <span class="fw-bold small"><?php echo htmlspecialchars($user['full_name']); ?></span>
                    </div>
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; color: var(--primary-red); font-weight: 700; font-size: 0.8rem;">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <div id="flash-message-container">
            <?php Session::displayFlash(); ?>
        </div>
        
        <ul class="nav nav-pills nav-pills-premium nav-fill" id="paymentsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="make-payment-tab" data-bs-toggle="tab" data-bs-target="#make-payment" type="button">
                    <i class="fas fa-wallet me-2"></i>Make Payment
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button">
                    <i class="fas fa-history me-2"></i>Payment History
                </button>
            </li>
        </ul>

        <div class="tab-content" id="paymentsTabContent">
            <!-- Make Payment Tab -->
            <div class="tab-pane fade show active" id="make-payment">
                <?php if (empty($active_schemes)): ?>
                    <div class="text-center py-5">
                        <div class="bg-light d-inline-flex p-4 rounded-circle mb-3">
                            <i class="fas fa-gem fa-3x text-muted opacity-25"></i>
                        </div>
                        <h4 class="premium-font">No Active Schemes</h4>
                        <p class="text-muted small">You don't have any pending installments to pay at this moment.</p>
                        <a href="schemes.php" class="btn btn-danger rounded-pill px-4 mt-2">Browse Schemes</a>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <!-- Scheme Selection -->
                        <div class="col-lg-6">
                            <div class="premium-card">
                                <div class="card-header-premium">
                                    <h6 class="mb-0 fw-bold text-dark">Select Installment</h6>
                                </div>
                                <div class="card-body p-3">
                                    <?php if ($is_maturity_period): ?>
                                    <div class="alert alert-warning border-0 small mb-3">
                                        <i class="fas fa-info-circle me-2"></i><strong>Maturity Window Open:</strong> You can now clear any missed installments.
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($active_schemes as $scheme): 
                                            $can_pay = $functions->canMakePayment($scheme['id']);
                                            $disabled_class = !$can_pay ? 'scheme-disabled' : '';
                                        ?>
                                        <a href="#" class="list-group-item select-scheme <?php echo $disabled_class; ?>" 
                                           data-scheme-id="<?php echo $scheme['scheme_id']; ?>"
                                           data-customer-scheme-id="<?php echo $scheme['id']; ?>"
                                           data-amount="<?php echo $scheme['monthly_amount']; ?>"
                                           data-scheme-name="<?php echo htmlspecialchars($scheme['scheme_name']); ?>">
                                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                                <span class="fw-bold text-dark premium-font"><?php echo htmlspecialchars($scheme['scheme_name']); ?></span>
                                                <span class="num-value text-danger"><span class="currency-symbol">₹</span><?php echo number_format($scheme['monthly_amount'], 0); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between small opacity-75">
                                                <span>Code: <?php echo $scheme['scheme_code']; ?></span>
                                                <span class="num-value">Due: <?php echo Functions::formatDate($scheme['next_payment_date']); ?></span>
                                            </div>
                                            <?php if (!$can_pay): ?>
                                            <div class="mt-2 text-success small fw-bold">
                                                <i class="fas fa-check-circle me-1"></i>Monthly Installment Paid
                                            </div>
                                            <?php endif; ?>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Checkout Form -->
                        <div class="col-lg-6">
                            <div class="premium-card">
                                <div class="card-header-premium">
                                    <h6 class="mb-0 fw-bold text-dark">Checkout Summary</h6>
                                </div>
                                <div class="card-body p-4">
                                    <form method="POST" id="paymentForm" action="cashfree_request.php">
                                        <?php echo csrf_input(); ?>
                                        <div class="mb-4">
                                            <label class="form-label-premium">Plan Details</label>
                                            <input type="text" class="form-control-premium w-100" id="selectedScheme" readonly placeholder="Pick a scheme to continue">
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="form-label-premium">Installment Amount</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0 text-muted"><span class="currency-symbol">₹</span></span>
                                                <input type="number" class="form-control-premium border-start-0 w-100" id="amount" name="amount" readonly required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="form-label-premium">Gateway</label>
                                            <div class="p-3 border rounded-3 bg-light d-flex align-items-center">
                                                <i class="fas fa-shield-halved text-success me-3 fs-4"></i>
                                                <div>
                                                    <p class="mb-0 small fw-bold">Secure Cashfree Checkout</p>
                                                    <p class="mb-0 text-muted" style="font-size: 0.65rem;">UPI, Cards & Net Banking Supported</p>
                                                </div>
                                            </div>
                                            <input type="hidden" name="payment_method" value="cashfree">
                                        </div>
                                        
                                        <input type="hidden" id="scheme_id" name="scheme_id">
                                        <input type="hidden" id="customer_scheme_id" name="customer_scheme_id">
                                        <input type="hidden" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>">
                                        
                                        <div class="bg-light p-3 rounded-3 mb-4 small text-muted">
                                            <i class="fas fa-info-circle me-2 text-primary"></i> 3% GST will be applied at the gateway. Receipt will be generated instantly upon success.
                                        </div>
                                        
                                        <button type="submit" name="make_payment" class="btn btn-gold w-100 shadow-sm">
                                            Proceed to Pay <i class="fas fa-lock ms-2"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- History Tab -->
            <div class="tab-pane fade" id="history">
                <div class="premium-card">
                    <div class="card-body p-0">
                        <?php if (empty($payment_history)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-history fa-4x text-muted mb-3 opacity-25"></i>
                                <h5 class="premium-font">No Transactions Found</h5>
                                <p class="text-muted small">Your payment history will appear here once you start saving.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="min-width: 800px;">
                                    <thead class="bg-light">
                                        <tr class="text-uppercase small fw-bold text-muted">
                                            <th class="ps-4 py-3">Date</th>
                                            <th>Scheme Name</th>
                                            <th>Transaction ID</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th class="pe-4 text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($payment_history as $payment): ?>
                                        <tr>
                                            <td class="ps-4 num-value small"><?php echo Functions::formatDate($payment['payment_date']); ?></td>
                                            <td class="premium-font fw-bold"><?php echo htmlspecialchars($payment['scheme_name']); ?></td>
                                            <td><code class="small text-muted"><?php echo $payment['transaction_id']; ?></code></td>
                                            <td class="num-value"><span class="currency-symbol">₹</span><?php echo number_format($payment['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="badge rounded-pill px-3 py-2 bg-<?php 
                                                    echo $payment['status'] == 'completed' ? 'success' : 
                                                         ($payment['status'] == 'pending' ? 'warning' : 'danger'); 
                                                ?>-subtle text-<?php echo $payment['status'] == 'completed' ? 'success' : 'dark'; ?> fw-bold small">
                                                    <?php echo strtoupper($payment['status']); ?>
                                                </span>
                                            </td>
                                            <td class="pe-4 text-end">
                                                <?php if ($payment['status'] == 'completed'): ?>
                                                <button class="btn btn-sm btn-outline-danger rounded-circle p-2" onclick="downloadReceipt('<?php echo $payment['transaction_id']; ?>')" title="Download Receipt">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="success-overlay" id="successOverlay">
        <div class="success-card">
            <div class="checkmark-circle"><i class="fas fa-check"></i></div>
            <h3 class="premium-font text-dark mb-2">Payment Confirmed!</h3>
            <p class="text-muted mb-4 small">Your installment has been successfully received and your gold weight updated.</p>
            <div class="bg-light p-3 rounded-3 mb-4 d-flex justify-content-between">
                <span class="small text-muted">Ref ID:</span>
                <span class="small fw-bold num-value" id="modalRefId">--</span>
            </div>
            <button class="btn btn-gold w-100 rounded-pill" onclick="closeSuccessModal()">Return to Home</button>
        </div>
    </div>

    <script>
        function showSuccessModal(refId) {
            document.getElementById('modalRefId').textContent = refId || 'N/A';
            document.getElementById('successOverlay').classList.add('active');
        }

        function closeSuccessModal() {
            document.getElementById('successOverlay').classList.remove('active');
            window.location.href = 'dashboard.php';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const successAlert = document.querySelector('.alert-success');
            if (successAlert) {
                const refMatch = successAlert.innerText.match(/(?:Ref|ID|txn)[\s:-]*([A-Za-z0-9]+)/i);
                successAlert.style.display = 'none';
                showSuccessModal(refMatch ? refMatch[1] : 'SUCCESS');
            }

            const firstScheme = document.querySelector('.select-scheme:not(.scheme-disabled)');
            if (firstScheme) firstScheme.click();
        });

        document.querySelectorAll('.select-scheme').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.select-scheme').forEach(i => i.classList.remove('active'));
                this.classList.add('active');
                
                document.getElementById('selectedScheme').value = this.dataset.schemeName;
                document.getElementById('scheme_id').value = this.dataset.schemeId;
                document.getElementById('customer_scheme_id').value = this.dataset.customerSchemeId;
                document.getElementById('amount').value = this.dataset.amount;
            });
        });

        function downloadReceipt(transactionId) {
            window.open('receipt.php?txn=' + transactionId, '_blank');
        }
    </script>
<?php include 'footer.php'; ?>