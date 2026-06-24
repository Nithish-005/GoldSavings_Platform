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

// Add this variable at the top of the file after getting active_schemes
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-red: #DC2626;
            --primary-amber: #F59E0B;
            --success-green: #10B981;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-bottom: 70px;
            background-color: #f8f9fa;
        }
        
        .payment-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            background: white;
            transition: transform 0.2s;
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
        
        .payment-method {
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover, .payment-method.selected {
            border-color: var(--primary-red);
            background-color: rgba(220, 38, 38, 0.05);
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
        
        /* Scheme States */
        .scheme-disabled {
            opacity: 0.6;
            pointer-events: none;
            background-color: #f8f9fa;
        }

        .scheme-disabled .badge {
            background-color: #6c757d !important;
        }

        /* --- NEW SAAS SUCCESS STYLES --- */
        .success-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: none; /* Hidden by default */
            align-items: center;
            justify-content: center;
            padding: 20px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .success-overlay.active {
            display: flex;
            opacity: 1;
        }

        .success-card {
            background: white;
            width: 100%;
            max-width: 420px;
            border-radius: 24px;
            padding: 40px 30px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            transform: translateY(20px);
            opacity: 0;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .success-overlay.active .success-card {
            transform: translateY(0);
            opacity: 1;
        }

        .checkmark-circle {
            width: 80px;
            height: 80px;
            background: var(--success-green);
            border-radius: 50%;
            margin: 0 auto 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.4);
            animation: scaleIn 0.5s 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) both;
        }

        .checkmark-circle i {
            color: white;
            font-size: 40px;
        }

        .success-title {
            color: #111827;
            font-weight: 800;
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .success-msg {
            color: #6B7280;
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 25px;
        }

        .ref-box {
            background: #F3F4F6;
            border: 1px dashed #D1D5DB;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 30px;
            display: inline-block;
            width: 100%;
        }

        .ref-label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #9CA3AF;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .ref-id {
            font-family: 'Courier New', monospace;
            font-weight: 700;
            color: #374151;
            font-size: 1.1rem;
            word-break: break-all;
        }

        .btn-success-close {
            background: #111827;
            color: white;
            width: 100%;
            padding: 14px;
            border-radius: 14px;
            font-weight: 600;
            border: none;
            transition: transform 0.2s;
        }

        .btn-success-close:hover {
            transform: translateY(-2px);
            background: #000;
            color: white;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        /* Hide the default bootstrap alert if we are showing the fancy modal */
        .alert-success.d-none-custom {
            display: none !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
            <h4 class="mb-0">My Payments</h4>
        </div>
    </nav>

    <div class="container mt-4">
        <div id="flash-message-container">
            <?php Session::displayFlash(); ?>
        </div>
        
        <ul class="nav nav-tabs mb-4" id="paymentsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="make-payment-tab" data-bs-toggle="tab" data-bs-target="#make-payment" type="button">
                    Make Payment
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button">
                    Payment History
                </button>
            </li>
        </ul>

        <div class="tab-content" id="paymentsTabContent">
            <div class="tab-pane fade show active" id="make-payment">
                <?php if (empty($active_schemes)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-gem fa-4x text-muted mb-3"></i>
                        <h4>No Active Schemes</h4>
                        <p class="text-muted">You don't have any active schemes to make payments for.</p>
                        <a href="schemes.php" class="btn btn-primary">Browse Schemes</a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="payment-card">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">Select Scheme to Pay</h5>
                                    
                                    <?php if ($is_maturity_period): ?>
                                    <div class="alert alert-warning mb-3">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Maturity Period:</strong> Some schemes have completed their tenure. 
                                        You can now pay any missed installments from the scheme period.
                                    </div>
                                    <?php endif; ?>
                                    
                                   <div class="list-group">
                                        <?php foreach ($active_schemes as $scheme): 
                                            // Check if current month is already paid
                                            $can_pay = $functions->canMakePayment($scheme['id']);
                                            $disabled_class = !$can_pay ? 'scheme-disabled' : '';
                                        ?>
                                        <a href="#" class="list-group-item list-group-item-action select-scheme <?php echo $disabled_class; ?>" 
                                           data-scheme-id="<?php echo $scheme['scheme_id']; ?>"
                                           data-customer-scheme-id="<?php echo $scheme['id']; ?>"
                                           data-amount="<?php echo $scheme['monthly_amount']; ?>"
                                           data-scheme-name="<?php echo htmlspecialchars($scheme['scheme_name']); ?>">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h6>
                                                <span class="badge bg-primary">₹<?php echo number_format($scheme['monthly_amount'], 2); ?></span>
                                            </div>
                                            <small class="text-muted">
                                                Due: <?php echo Functions::formatDate($scheme['next_payment_date']); ?> | 
                                                Code: <?php echo $scheme['scheme_code']; ?>
                                            </small>
                                            <?php if (!$can_pay): ?>
                                            <div class="mt-1">
                                                <small><i class="fas fa-check-circle text-success me-1"></i>This month paid</small>
                                            </div>
                                            <?php endif; ?>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6 mb-4">
                            <div class="payment-card">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">Payment Details</h5>
                                    
                                    <form method="POST" id="paymentForm" action="cashfree_request.php">
                                        <div class="mb-3">
                                            <label class="form-label">Selected Scheme</label>
                                            <input type="text" class="form-control" id="selectedScheme" readonly placeholder="Select a scheme from the list">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Amount (₹)</label>
                                            <input type="number" class="form-control" id="amount" name="amount" readonly required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Payment Method</label>
                                            <div class="payment-methods">
                                                <div class="payment-method" data-method="cashfree">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="payment_method" value="cashfree" id="cashfree" required checked>
                                                        <label class="form-check-label w-100" for="cashfree">
                                                            <i class="fas fa-credit-card me-2"></i>Cashfree (UPI/Cards/Net Banking)
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <input type="hidden" id="scheme_id" name="scheme_id">
                                        <input type="hidden" id="customer_scheme_id" name="customer_scheme_id">
                                        <input type="hidden" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>">
                                        
                                        <div class="alert alert-info">
                                            <h6><i class="fas fa-info-circle me-2"></i>Note:</h6>
                                            <ul class="mb-0 small">
                                                <li>You will be redirected to Cashfree secure payment gateway</li>
                                                <li>GST of 3% will be added to all payments</li>
                                                <li>Late payments may attract additional charges</li>
                                                <li>Receipt will be generated after successful payment</li>
                                            </ul>
                                        </div>
                                        
                                        <button type="submit" name="make_payment" class="btn btn-primary btn-lg w-100">
                                            <i class="fas fa-lock me-2"></i>Proceed to Payment
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="history">
                <?php if (empty($payment_history)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-4x text-muted mb-3"></i>
                        <h4>No Payment History</h4>
                        <p class="text-muted">You haven't made any payments yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Scheme</th>
                                    <th>Transaction ID</th>
                                    <th>Bank Reference</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payment_history as $payment): ?>
                                <tr>
                                    <td><?php echo Functions::formatDate($payment['payment_date']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['scheme_name']); ?></td>
                                    <td><small><?php echo $payment['transaction_id']; ?></small></td>
                                    <td>
                                        <?php if (!empty($payment['phonepe_transaction_id'])): ?>
                                            <small><?php echo $payment['phonepe_transaction_id']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold">₹<?php echo number_format($payment['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-info text-capitalize"><?php echo $payment['payment_method']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $payment['status'] == 'completed' ? 'success' : 
                                                   ($payment['status'] == 'pending' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($payment['status'] == 'completed'): ?>
                                        <button class="btn btn-sm btn-outline-primary" onclick="downloadReceipt('<?php echo $payment['transaction_id']; ?>')">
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

    <div class="pwa-nav">
        <a href="dashboard.php" class="pwa-nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="schemes.php" class="pwa-nav-item">
            <i class="fas fa-gem"></i>
            <span>Schemes</span>
        </a>
        <a href="payments.php" class="pwa-nav-item active">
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

    <div class="success-overlay" id="successOverlay">
        <div class="success-card">
            <div class="checkmark-circle">
                <i class="fas fa-check"></i>
            </div>
            <h2 class="success-title">Payment Successful!</h2>
            <p class="success-msg">Your payment has been securely processed.</p>
            
            <div class="ref-box">
                <span class="ref-label">Transaction Reference</span>
                <span class="ref-id" id="modalRefId">--</span>
            </div>
            
            <button class="btn-success-close" onclick="closeSuccessModal()">
                Back to Dashboard
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- 1. SAAS SUCCESS MODAL LOGIC ---
        
        function showSuccessModal(refId) {
            // Set the reference ID
            document.getElementById('modalRefId').textContent = refId || 'N/A';
            // Show the overlay
            const overlay = document.getElementById('successOverlay');
            overlay.classList.add('active');
            
            // Add Confetti logic here if desired later
        }

        function closeSuccessModal() {
            document.getElementById('successOverlay').classList.remove('active');
            // Optional: Reload page to clear URL params
             window.location.href = 'dashboard.php';
        }

        // AUTO DETECT SUCCESS: Check if Session::displayFlash() outputted a success alert
        document.addEventListener('DOMContentLoaded', function() {
            // Look for Bootstrap alert-success
            const successAlert = document.querySelector('.alert-success');
            
            if (successAlert) {
                // Get the text from the alert
                const alertText = successAlert.innerText;
                
                // Hide the boring default alert
                successAlert.classList.add('d-none-custom');
                successAlert.style.display = 'none';
                
                // Extract Reference ID if it exists in the text (simple regex)
                // Looks for "Ref" or "ID" followed by numbers/letters
                let refId = 'Processed';
                // Try to find a reference ID in the text if your backend sends it
                // Example regex for finding reference IDs in text
                const refMatch = alertText.match(/(?:Ref|ID|txn|Transaction)[\s:-]*([A-Za-z0-9]+)/i);
                if (refMatch && refMatch[1]) {
                    refId = refMatch[1];
                } else {
                    // Fallback: Generate a timestamp ref just for visuals if none provided
                    // refId = 'TXN' + Date.now().toString().slice(-8); 
                    // Better: Use the text from alert as reference if short, otherwise standard msg
                    refId = 'COMPLETED';
                }

                // Show the Fancy Modal
                showSuccessModal(refId);
            }
        });

        // --- 2. EXISTING LOGIC (UNCHANGED) ---

        // Select scheme for payment
        document.querySelectorAll('.select-scheme').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all
                document.querySelectorAll('.select-scheme').forEach(i => {
                    i.classList.remove('active');
                });
                
                // Add active class to clicked
                this.classList.add('active');
                
                // Fill form fields
                document.getElementById('selectedScheme').value = this.dataset.schemeName;
                
                // Get the correct amount based on maturity period
                const customerSchemeId = this.dataset.customerSchemeId;
                
                // Make an AJAX call to get the correct amount and payment eligibility
                fetch(`../includes/get_next_payment.php?customer_scheme_id=${customerSchemeId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('amount').value = data.amount;
                            
                            // Enable/disable pay button based on can_pay status
                            const payButton = document.querySelector('button[name="make_payment"]');
                            if (data.can_pay) {
                                payButton.disabled = false;
                                payButton.innerHTML = '<i class="fas fa-lock me-2"></i>Proceed to Payment';
                                payButton.classList.remove('btn-secondary');
                                payButton.classList.add('btn-primary');
                                
                                // Remove warning message if exists
                                const existingWarning = document.querySelector('.payment-warning');
                                if (existingWarning) {
                                    existingWarning.remove();
                                }
                            } else {
                                payButton.disabled = true;
                                payButton.innerHTML = '<i class="fas fa-check me-2"></i>Already Paid';
                                payButton.classList.remove('btn-primary');
                                payButton.classList.add('btn-secondary');
                                
                                // Add warning message
                                const existingWarning = document.querySelector('.payment-warning');
                                if (!existingWarning) {
                                    const warningDiv = document.createElement('div');
                                    warningDiv.className = 'alert alert-warning mt-3 payment-warning';
                                    warningDiv.innerHTML = '<i class="fas fa-info-circle me-2"></i>This month\'s payment has already been made. Next payment will be available when due.';
                                    document.querySelector('#paymentForm').appendChild(warningDiv);
                                }
                            }
                        } else {
                            document.getElementById('amount').value = this.dataset.amount;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('amount').value = this.dataset.amount;
                    });
                
                document.getElementById('scheme_id').value = this.dataset.schemeId;
                document.getElementById('customer_scheme_id').value = customerSchemeId;
            });
        });
        
        // Select payment method
        document.querySelectorAll('.payment-method').forEach(item => {
            item.addEventListener('click', function() {
                // Remove selected class from all
                document.querySelectorAll('.payment-method').forEach(i => {
                    i.classList.remove('selected');
                });
                
                // Add selected class to clicked
                this.classList.add('selected');
                
                // Check the radio button
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
            });
        });
        
        // Download receipt
        function downloadReceipt(transactionId) {
            // alert('Downloading receipt for transaction: ' + transactionId);
            // In real implementation, you would generate and download PDF
            window.open('receipt.php?txn=' + transactionId, '_blank');
        }
        
        // Auto-select first scheme if available
        document.addEventListener('DOMContentLoaded', function() {
            const firstScheme = document.querySelector('.select-scheme:not(.scheme-disabled)');
            if (firstScheme) {
                firstScheme.click();
            }
        });
    </script>
</body>
</html>