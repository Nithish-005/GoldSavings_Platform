<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$scheme_id = $_GET['id'] ?? 0;

if (!$scheme_id) {
    header('Location: scheme_list.php');
    exit;
}

$scheme = get_scheme_by_id($conn, $scheme_id);
if (!$scheme) {
    header('Location: scheme_list.php');
    exit;
}

// Check existing enrollment
$existing = get_user_scheme_enrollment($conn, $customer_id, $scheme_id);
if ($existing) {
    header('Location: scheme_detail.php?id=' . $existing['id']);
    exit;
}

$message = '';
$gold_rate = get_scheme_gold_rate($conn);

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    $monthly_amount = (float)$_POST['monthly_amount'];
    
    if ($monthly_amount < $scheme['min_monthly_amount'] || $monthly_amount > $scheme['max_monthly_amount']) {
        $message = 'Amount must be between ₹' . number_format($scheme['min_monthly_amount']) . ' and ₹' . number_format($scheme['max_monthly_amount']);
    } else {
        $today = date('Y-m-d');
        $maturity_date = date('Y-m-d', strtotime('+330 days'));
        
        try {
            // Create enrollment
            $stmt = $conn->prepare("INSERT INTO user_scheme_enrollments (user_id, scheme_id, enrollment_date, maturity_date, monthly_amount, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$customer_id, $scheme_id, $today, $maturity_date, $monthly_amount]);
            $enrollment_id = $conn->lastInsertId();
            
            // Record first installment (demo mode - direct complete)
            $order_id = 'SCH-' . time();
            $gold_grams = round($monthly_amount / $gold_rate, 4);
            $benefit = get_benefit_tier(1);
            
            $stmt = $conn->prepare("INSERT INTO scheme_installments (enrollment_id, user_id, installment_number, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, payment_status, payment_order_id, payment_ref, source) VALUES (?, ?, 1, ?, 1, ?, ?, ?, ?, ?, 'completed', ?, ?, 'manual')");
            $stmt->execute([$enrollment_id, $customer_id, $today, $monthly_amount, $gold_rate, $gold_grams, $benefit['tier'], $benefit['pct'], $order_id, 'ENROLL_' . $order_id]);
            
            // Update totals
            $stmt = $conn->prepare("UPDATE user_scheme_enrollments SET total_paid_inr = ?, total_gold_grams = ? WHERE id = ?");
            $stmt->execute([$monthly_amount, $gold_grams, $enrollment_id]);
            
            // Update user balance
            $stmt = $conn->prepare("UPDATE users SET scheme_gold_balance = scheme_gold_balance + ?, total_scheme_invested = total_scheme_invested + ? WHERE id = ?");
            $stmt->execute([$gold_grams, $monthly_amount, $customer_id]);
            
            header('Location: scheme_detail.php?id=' . $enrollment_id);
            exit;
            
        } catch (PDOException $e) {
            $message = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in Scheme | <?php echo APP_NAME; ?></title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .top-bar { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 15px 0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.1); color: white; }
        .top-bar h5, .top-bar h6 { color: white !important; }
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .premium-header { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 20px 25px; color: white; }
        .premium-body { padding: 25px; }
        .benefit-badge { background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white; padding: 8px 15px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 10px; padding: 12px 30px; border: none; transition: 0.3s; }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: translateY(-2px); }
        .main-content { margin-left: 260px; padding: 25px; padding-bottom: 100px; }
        .form-control { border: 2px solid #E2E8F0; border-radius: 10px; padding: 12px 15px; font-size: 1rem; }
        .form-control:focus { border-color: var(--primary-gold); box-shadow: none; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="scheme_list.php" class="text-decoration-none text-muted mb-2 d-block">
                    <i class="fas fa-arrow-left me-2"></i>Back to Schemes
                </a>
                <h2 class="premium-font mb-1"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h2>
                <p class="text-muted mb-0">Complete your enrollment</p>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <div class="premium-card">
                    <div class="premium-header">
                        <h5 class="premium-font mb-0"><i class="fas fa-gem me-2"></i>Enrollment Details</h5>
                    </div>
                    <div class="premium-body">
                        <form method="POST">
                            <div class="mb-4">
                                <label class="form-label">Monthly Investment Amount (₹) *</label>
                                <input type="number" class="form-control" name="monthly_amount" required 
                                       min="<?php echo $scheme['min_monthly_amount']; ?>" 
                                       max="<?php echo $scheme['max_monthly_amount']; ?>"
                                       placeholder="Enter amount between ₹<?php echo number_format($scheme['min_monthly_amount']); ?> and ₹<?php echo number_format($scheme['max_monthly_amount']); ?>">
                                <small class="text-muted">Minimum: ₹<?php echo number_format($scheme['min_monthly_amount']); ?> | Maximum: ₹<?php echo number_format($scheme['max_monthly_amount']); ?></small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Current Gold Rate</label>
                                <div class="form-control" style="background: #F8FAFC;">₹<?php echo number_format($gold_rate, 0); ?>/gram</div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Duration</label>
                                <div class="form-control" style="background: #F8FAFC;"><?php echo $scheme['total_days']; ?> Days (<?php echo ceil($scheme['total_days']/30); ?> months)</div>
                            </div>
                            
                            <button type="submit" name="enroll" class="btn btn-gold w-100">
                                <i class="fas fa-check-circle me-2"></i>Enroll & Start Scheme
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="premium-card">
                    <div class="premium-header" style="background: #059669;">
                        <h5 class="premium-font mb-0">Benefit Structure</h5>
                    </div>
                    <div class="premium-body">
                        <div class="mb-3">
                            <span class="benefit-badge w-100 d-block text-center">Days 1-75: +<?php echo $scheme['benefit_tier_1_pct']; ?>%</span>
                        </div>
                        <div class="mb-3">
                            <span class="benefit-badge w-100 d-block text-center">Days 76-150: +<?php echo $scheme['benefit_tier_2_pct']; ?>%</span>
                        </div>
                        <div class="mb-3">
                            <span class="benefit-badge w-100 d-block text-center">Days 151-225: +<?php echo $scheme['benefit_tier_3_pct']; ?>%</span>
                        </div>
                        <div class="mb-3">
                            <span class="benefit-badge w-100 d-block text-center" style="background: #6b7280;">Days 226-300: +<?php echo $scheme['benefit_tier_4_pct']; ?>%</span>
                        </div>
                        <div>
                            <span class="badge bg-secondary w-100 d-block text-center">Days 301-330: No benefit</span>
                        </div>
                    </div>
                </div>
                
                <div class="premium-card">
                    <div class="premium-body">
                        <small class="text-muted d-block mb-2">Important Notes</small>
                        <ul class="text-muted ps-3">
                            <li>Benefit gold is locked until maturity (330 days)</li>
                            <li>Early redemption = benefit forfeited</li>
                            <li>Pay monthly to accumulate gold</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>