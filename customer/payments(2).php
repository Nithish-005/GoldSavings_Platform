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

// Handle payment request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['make_payment'])) {
    $scheme_id = $_POST['scheme_id'];
    $customer_scheme_id = $_POST['customer_scheme_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $payment_date = $_POST['payment_date'];
    
    // Validate if payment can be made
    $can_pay = $functions->canMakePayment($customer_scheme_id);
    if (!$can_pay) {
        Session::setFlash('error', 'Payment cannot be made. This month\'s payment is already completed.');
        header('Location: payments.php');
        exit();
    }
    
    // Generate transaction ID
    $transaction_id = Functions::generateTransactionId();
    
    // Check if scheme is in maturity period
    $is_maturity = $functions->isMaturityPeriod($customer_scheme_id);
    
    // Calculate GST (3%)
    $gst = $amount * 0.03;
    $total_amount = $amount + $gst;
    
    try {
        $conn->beginTransaction();
        
        if ($is_maturity) {
            // Maturity period - paying missed installments
            // Get all missed payments
            $missed_stmt = $conn->prepare("
                SELECT * FROM missed_payments 
                WHERE customer_scheme_id = ? AND status = 'missed'
                ORDER BY installment_month ASC
            ");
            $missed_stmt->execute([$customer_scheme_id]);
            $missed_payments = $missed_stmt->fetchAll();
            
            $cleared_count = 0;
            foreach ($missed_payments as $missed) {
                // Mark each missed payment as cleared
                $clear_stmt = $conn->prepare("
                    UPDATE missed_payments 
                    SET status = 'cleared', cleared_date = ?
                    WHERE id = ?
                ");
                $clear_stmt->execute([$payment_date, $missed['id']]);
                $cleared_count++;
            }
            
            // Update customer scheme
            $update_stmt = $conn->prepare("
                UPDATE customer_schemes 
                SET paid_months = paid_months + ?,
                    missed_months = missed_months - ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $update_stmt->execute([$cleared_count, $cleared_count, $customer_scheme_id]);
            
            // Check if all missed payments are cleared
            $check_stmt = $conn->prepare("
                SELECT COUNT(*) as remaining_missed 
                FROM missed_payments 
                WHERE customer_scheme_id = ? AND status = 'missed'
            ");
            $check_stmt->execute([$customer_scheme_id]);
            $remaining = $check_stmt->fetch()['remaining_missed'];
            
            if ($remaining == 0) {
                // Mark scheme as completed
                $complete_stmt = $conn->prepare("
                    UPDATE customer_schemes 
                    SET scheme_status = 'completed', 
                        end_date = CURDATE(),
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $complete_stmt->execute([$customer_scheme_id]);
            }
            
        } else {
            // Regular payment - current month only
            // Get due date (next payment date from customer_schemes)
            $stmt = $conn->prepare("SELECT next_payment_date FROM customer_schemes WHERE id = ?");
            $stmt->execute([$customer_scheme_id]);
            $scheme = $stmt->fetch();
            $due_date = $scheme['next_payment_date'];
            
            // Check if payment is late
            $status = 'completed';
            $late_fee = 0;
            if (strtotime($payment_date) > strtotime($due_date)) {
                $late_fee = $amount * 0.02; // 2% late fee
                $total_amount += $late_fee;
            }
            
            // Insert payment
            $stmt = $conn->prepare("
                INSERT INTO payments 
                (transaction_id, customer_id, scheme_id, customer_scheme_id, amount, payment_date, due_date, 
                 payment_method, status, late_fee, gst_amount, total_amount) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $transaction_id,
                $customer_id,
                $scheme_id,
                $customer_scheme_id,
                $amount,
                $payment_date,
                $due_date,
                $payment_method,
                $status,
                $late_fee,
                $gst,
                $total_amount
            ]);
            
            // Update customer scheme
            $update_stmt = $conn->prepare("
                UPDATE customer_schemes 
                SET paid_months = paid_months + 1, 
                    next_payment_date = DATE_ADD(next_payment_date, INTERVAL 1 MONTH),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $update_stmt->execute([$customer_scheme_id]);
            
            // Check for missed payments (this will run the new logic)
            $functions->checkMissedPayments($customer_scheme_id);
        }
        
        // Send notification
        $functions->sendNotification(
            $customer_id,
            'Payment Successful',
            "Payment of ₹" . number_format($total_amount, 2) . " for scheme completed. Transaction ID: $transaction_id"
        );
        
        $conn->commit();
        
        Session::setFlash('success', 'Payment successful! Transaction ID: ' . $transaction_id);
        header('Location: payments.php');
        exit();
        
    } catch(PDOException $e) {
        $conn->rollBack();
        $error = 'Payment failed: ' . $e->getMessage();
    }
}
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
        
        .payment-method:hover, .payment-method.selected {
            border-color: var(--primary-red);
            background-color: rgba(220, 38, 38, 0.05);
        }
        
        
        
        
        /* Chrome, Edge */
.no-calendar::-webkit-calendar-picker-indicator {
    display: none;
    -webkit-appearance: none;
}

/* Firefox */
.no-calendar {
    -moz-appearance: textfield;
}

.scheme-disabled {
    opacity: 0.6;
    pointer-events: none;
    background-color: #f8f9fa;
}

.scheme-disabled .badge {
    background-color: #6c757d !important;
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
            <h4 class="mb-0">My Payments</h4>
        </div>
    </nav>

    <div class="container mt-4">
        <?php Session::displayFlash(); ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Tabs -->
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

        <!-- Tab Content -->
        <div class="tab-content" id="paymentsTabContent">
            <!-- Make Payment Tab -->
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
                                    
                                    <!-- Add this after scheme selection -->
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
                                    
                                    <form method="POST" id="paymentForm">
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
                                                <div class="payment-method" data-method="upi">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="payment_method" value="upi" id="upi" required>
                                                        <label class="form-check-label w-100" for="upi">
                                                            <i class="fas fa-mobile-alt me-2"></i>UPI
                                                        </label>
                                                    </div>
                                                </div>
                                                
                                                <div class="payment-method" data-method="bank_transfer">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="payment_method" value="bank_transfer" id="bank_transfer">
                                                        <label class="form-check-label w-100" for="bank_transfer">
                                                            <i class="fas fa-university me-2"></i>Bank Transfer
                                                        </label>
                                                    </div>
                                                </div>
                                                
                                                <div class="payment-method" data-method="card">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="payment_method" value="card" id="card">
                                                        <label class="form-check-label w-100" for="card">
                                                            <i class="fas fa-credit-card me-2"></i>Credit/Debit Card
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                       <div class="mb-3">
                                            <label for="payment_date" class="form-label">Payment Date</label>
                                            <input type="date"
                                                   class="form-control no-calendar"
                                                   id="payment_date"
                                                   name="payment_date"
                                                   value="<?php echo date('Y-m-d'); ?>"
                                                   readonly
                                                   required>
                                        </div>

                                        
                                        <input type="hidden" id="scheme_id" name="scheme_id">
                                        <input type="hidden" id="customer_scheme_id" name="customer_scheme_id">
                                        
                                        <div class="alert alert-info">
                                            <h6><i class="fas fa-info-circle me-2"></i>Note:</h6>
                                            <ul class="mb-0 small">
                                                <!--<li>3% GST will be added to the payment</li>-->
                                                <li>Any unpaid amount for the current month will be carried forward to the next month</li>
                                                <li>Receipt will be generated after successful payment</li>
                                            </ul>
                                        </div>
                                        
                                        <button type="submit" name="make_payment" class="btn btn-primary btn-lg w-100">
                                            <i class="fas fa-lock me-2"></i>Pay Now
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Payment History Tab -->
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

    <!-- Bottom Navigation -->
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Select scheme for payment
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
                            payButton.innerHTML = '<i class="fas fa-lock me-2"></i>Pay Now';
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
        alert('Downloading receipt for transaction: ' + transactionId);
        // In real implementation, you would generate and download PDF
        window.open('receipt.php?txn=' + transactionId, '_blank');
    }
    
    // Set minimum date to today
    document.getElementById('payment_date').min = new Date().toISOString().split('T')[0];
</script>
</body>
</html>