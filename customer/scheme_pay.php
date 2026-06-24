<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$enrollment_id = $_GET['id'] ?? 0;

if (!$enrollment_id) {
    header('Location: scheme_list.php');
    exit;
}

$enrollment = get_enrollment_by_id($conn, $enrollment_id);
if (!$enrollment || $enrollment['user_id'] != $customer_id) {
    header('Location: scheme_list.php');
    exit;
}

// Check if already paid this month
if (is_current_month_installment_paid($conn, $enrollment_id)) {
    header('Location: scheme_detail.php?id=' . $enrollment_id);
    exit;
}

$message = '';
$gold_rate = get_scheme_gold_rate($conn);

// Handle payment (demo mode - direct complete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay'])) {
    $today = date('Y-m-d');
    $day_number = get_current_day_number($conn, $enrollment_id);
    $monthly_amount = $enrollment['monthly_amount'];
    $gold_grams = round($monthly_amount / $gold_rate, 4);
    $benefit = get_benefit_tier($day_number);
    $order_id = 'SCH-' . time();
    
    try {
        // Get next installment number
        $stmt = $conn->prepare("SELECT COALESCE(MAX(installment_number), 0) + 1 FROM scheme_installments WHERE enrollment_id = ?");
        $stmt->execute([$enrollment_id]);
        $inst_number = $stmt->fetchColumn();
        
        $stmt = $conn->prepare("INSERT INTO scheme_installments (enrollment_id, user_id, installment_number, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, payment_status, payment_order_id, payment_ref, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?, ?, 'manual')");
        $stmt->execute([$enrollment_id, $customer_id, $inst_number, $today, $day_number, $monthly_amount, $gold_rate, $gold_grams, $benefit['tier'], $benefit['pct'], $order_id, 'PAY_' . $order_id]);
        
        // Update totals
        $stmt = $conn->prepare("UPDATE user_scheme_enrollments SET total_paid_inr = total_paid_inr + ?, total_gold_grams = total_gold_grams + ? WHERE id = ?");
        $stmt->execute([$monthly_amount, $gold_grams, $enrollment_id]);
        
        // Update user balance
        $stmt = $conn->prepare("UPDATE users SET scheme_gold_balance = scheme_gold_balance + ?, total_scheme_invested = total_scheme_invested + ? WHERE id = ?");
        $stmt->execute([$gold_grams, $monthly_amount, $customer_id]);
        
        // Check maturity
        if ($day_number >= 330) {
            $stmt = $conn->prepare("UPDATE user_scheme_enrollments SET status = 'matured' WHERE id = ?");
            $stmt->execute([$enrollment_id]);
        }
        
        header('Location: scheme_detail.php?id=' . $enrollment_id);
        exit;
        
    } catch (PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Installment | <?php echo APP_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --soft-white: #FDFCFB; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .premium-card { background: white; border-radius: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 10px; padding: 12px 30px; border: none; }
        .main-content { margin-left: 260px; padding: 25px; }
        .form-control { border: 2px solid #E2E8F0; border-radius: 10px; padding: 12px 15px; }
        .form-control:focus { border-color: var(--primary-gold); box-shadow: none; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="scheme_detail.php?id=<?php echo $enrollment_id; ?>" class="text-decoration-none text-muted mb-2 d-block">
                    <i class="fas fa-arrow-left me-2"></i>Back to Scheme
                </a>
                <h2 class="premium-font mb-1">Pay Monthly Installment</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($enrollment['scheme_name']); ?></p>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-6">
                <div class="premium-card p-4">
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label">Monthly Amount (₹)</label>
                            <div class="form-control" style="background: #F8FAFC; font-size: 1.5rem; font-weight: 700;">
                                ₹<?php echo number_format($enrollment['monthly_amount']); ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Current Gold Rate (₹/g)</label>
                            <div class="form-control" style="background: #F8FAFC;"><?php echo number_format($gold_rate, 0); ?>/g</div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Gold to be Credited</label>
                            <?php $grams = round($enrollment['monthly_amount'] / $gold_rate, 4); ?>
                            <div class="form-control" style="background: #F8FAFC; font-weight: 600; color: var(--primary-gold);">
                                <?php echo format_grams($grams); ?>
                            </div>
                        </div>
                        
                        <button type="submit" name="pay" class="btn btn-gold w-100">
                            <i class="fas fa-check-circle me-2"></i>Pay Now (Demo)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>