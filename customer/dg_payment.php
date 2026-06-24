<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$enrollment_id = $_GET['id'] ?? 0;

if (!$enrollment_id) {
    header('Location: dg_scheme_list.php');
    exit;
}

$enrollment = dg_get_enrollment_by_id($conn, $enrollment_id, $customer_id);
if (!$enrollment) {
    header('Location: dg_scheme_list.php');
    exit;
}

if ($enrollment['status'] !== 'active') {
    header('Location: dg_scheme_detail.php?id=' . $enrollment_id);
    exit;
}

$scheme = dg_get_scheme_by_id($conn, $enrollment['scheme_id']);
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) $gold_rate = 5000;

$day_number = dg_calculate_day_number($enrollment['enrollment_date'], $enrollment['total_days']);
$is_matured = dg_check_maturity($enrollment);
$scheme_completed = $day_number >= $enrollment['total_days'];

$tier = dg_get_benefit_tier($scheme, $day_number);

$message = '';

if ($scheme_completed) {
    $message = 'This scheme has been completed. You can no longer make payments.';
} elseif ($is_matured) {
    $message = 'Scheme has reached maturity. Please proceed to redemption.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay'])) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $now = time();
    if (!isset($_SESSION['dg_payment_attempts'])) { $_SESSION['dg_payment_attempts'] = []; }
    $_SESSION['dg_payment_attempts'] = array_filter($_SESSION['dg_payment_attempts'], function($t) use ($now) { return ($now - $t) < 300; });
    if (count($_SESSION['dg_payment_attempts']) >= 5) {
        $message = 'Too many payment attempts. Please try again later.';
    } else {
        $_SESSION['dg_payment_attempts'][] = $now;

        csrf_verify();
        
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
        
        if (!$amount || $amount < $scheme['min_amount']) {
            $message = 'Minimum amount is Rs. ' . number_format($scheme['min_amount']);
        } else {
            try {
                $today = date('Y-m-d');
                $gold_grams = dg_calculate_gold_grams($amount, $gold_rate);
                $benefit_grams = dg_calculate_benefit_grams($gold_grams, $tier['pct']);
                
                $order_id = 'DG-' . $enrollment_id . '-' . time();
                
                $stmt = $conn->prepare("INSERT INTO dg_payments (enrollment_id, user_id, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, benefit_grams, transaction_id, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'success')");
                $stmt->execute([$enrollment_id, $customer_id, $today, $day_number, $amount, $gold_rate, $gold_grams, $tier['tier'], $tier['pct'], $benefit_grams, $order_id, 'online']);
                
                $new_payment_id = $conn->lastInsertId();
                
                dg_update_enrollment_totals($conn, $enrollment_id);
                dg_log_action($conn, $customer_id, 'customer', 'payment_made', 'dg_payments', $enrollment_id, 'Amount: Rs. ' . $amount);
                
                require_once '../includes/email.php';
                $emailService = new EmailService();
                $stmtUser = $conn->prepare("SELECT email, full_name FROM users WHERE id = ?");
                $stmtUser->execute([$customer_id]);
                $userInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);
                if ($userInfo) {
                    $emailService->sendPaymentReceived($userInfo['email'], $userInfo['full_name'], $order_id, $amount, $scheme['scheme_name']);
                }
                header('Location: dg_scheme_detail.php?id=' . $enrollment_id . '&success=1&payment_id=' . $new_payment_id);
                exit;
                
            } catch (PDOException $e) {
                $message = 'Error: ' . $e->getMessage();
            }
        }
    }
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment | <?php echo APP_NAME; ?></title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .num-value { font-family: 'Inter', sans-serif !important; }
        
        .top-bar { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 15px 0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.1); color: white; }
        .top-bar h5, .top-bar h6 { color: white !important; }
        .avatar-circle { width: 40px; height: 40px; border-radius: 50%; background: white; color: var(--primary-red); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; }
        
        .rate-box { border-radius: 12px; padding: 15px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08); border: 1px solid rgba(0,0,0,0.05); }
        .rate-box.gold { background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-left: 5px solid var(--primary-gold); color: #92400E; }
        
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 20px; overflow: hidden; }
        .card-header-premium { background: #fff; padding: 15px 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .card-title-premium { font-size: 1rem; font-weight: 700; margin: 0; color: var(--deep-black); }
        
        .stat-card { background: white; border-radius: 12px; padding: 15px; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .stat-card .stat-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; font-size: 1.1rem; }
        
        .benefit-tier { display: flex; border-radius: 8px; overflow: hidden; height: 32px; }
        .benefit-tier .tier { flex: 1; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.7rem; font-weight: 700; }
        .tier-1 { background: #059669; }
        .tier-2 { background: #D97706; }
        .tier-3 { background: #EA580C; }
        .tier-4 { background: #DC2626; }
        .tier-active { border: 3px solid var(--primary-red); background: #059669; }
        
        .btn-gold { background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold)); color: white; border: none; font-weight: 600; padding: 12px 25px; border-radius: 10px; }
        .btn-gold:hover { background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold)); color: white; }
        
        .preview-card { background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-radius: 12px; padding: 15px; border: 2px solid var(--primary-gold); }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <a href="dg_scheme_detail.php?id=<?php echo $enrollment_id; ?>" class="btn btn-sm btn-outline-light me-2"><i class="fas fa-arrow-left"></i></a>
                    <div>
                        <h5 class="mb-0 fw-bold text-white">Add Money</h5>
                    </div>
                </div>
                <div class="avatar-circle"><?php echo strtoupper(substr($user['full_name'], 0, 2)); ?></div>
            </div>
        </div>
    </div>

    <div class="container mt-3">
        <!-- Gold Rate -->
        <div class="rate-box gold mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="fw-bold text-uppercase" style="font-size: 0.6rem; opacity: 0.8;">Gold Rate 22K</small>
                    <h4 class="fw-bold mb-0 num-value">₹<?php echo number_format($gold_rate, 2); ?>/g</h4>
                </div>
                <span class="badge bg-success-subtle text-success-emphasis px-2 py-1 rounded-pill">
                    <span class="spinner-grow spinner-grow-sm" role="status" style="width: 6px; height: 6px;"></span> Live
                </span>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Scheme Info -->
        <div class="premium-card">
            <div class="card-body p-3">
                <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                
                <!-- Current Stats -->
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-icon bg-primary-subtle text-primary">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <small class="text-muted d-block">Day</small>
                            <strong class="num-value"><?php echo $day_number; ?>/<?php echo $scheme['total_days']; ?></strong>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-icon bg-warning-subtle text-warning">
                                <i class="fas fa-coins"></i>
                            </div>
                            <small class="text-muted d-block">Gold</small>
                            <strong class="num-value"><?php echo dg_format_grams($enrollment['total_gold_grams']); ?>g</strong>
                        </div>
                    </div>
                </div>
                
                <div class="row g-2">
                    <div class="col-6">
                        <small class="text-muted d-block">Total Invested</small>
                        <strong class="num-value">₹<?php echo number_format($enrollment['total_invested_inr']); ?></strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Today's Benefit</small>
                        <strong class="text-success num-value"><?php echo $tier['pct']; ?>%</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Benefit Tiers -->
        <div class="premium-card" style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-left: 5px solid var(--primary-gold);">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 fw-bold" style="color: #92400E;">Today's Benefit</h5>
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold"><?php echo $tier['pct']; ?>%</span>
                </div>
                <div class="benefit-tier">
                    <div class="tier <?php echo $tier['tier'] == 1 ? 'tier-active' : 'tier-1'; ?>">5%</div>
                    <div class="tier <?php echo $tier['tier'] == 2 ? 'tier-active' : 'tier-2'; ?>">3.75%</div>
                    <div class="tier <?php echo $tier['tier'] == 3 ? 'tier-active' : 'tier-3'; ?>">2%</div>
                    <div class="tier <?php echo $tier['tier'] == 4 ? 'tier-active' : 'tier-4'; ?>">0.75%</div>
                </div>
                <div class="row text-center mt-2 small">
                    <div class="col-3"><small class="text-muted fw-bold">1-75</small></div>
                    <div class="col-3"><small class="text-muted fw-bold">76-150</small></div>
                    <div class="col-3"><small class="text-muted fw-bold">151-225</small></div>
                    <div class="col-3"><small class="text-muted fw-bold">226-330</small></div>
                </div>
            </div>
        </div>

        <!-- Payment Form -->
        <div class="premium-card">
            <div class="card-body p-3">
                <h5 class="fw-bold mb-3">Add Money</h5>
                
                <form method="POST" id="payForm">
                    <?php echo csrf_input(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount (₹)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white">₹</span>
                            <input type="number" name="amount" id="payAmount" class="form-control" placeholder="Enter amount" min="<?php echo $scheme['min_amount']; ?>" required oninput="calculatePreview()">
                        </div>
                        <small class="text-muted">Min: ₹<?php echo number_format($scheme['min_amount']); ?></small>
                    </div>

                    <div class="preview-card d-none mb-3" id="previewBox">
                        <div class="row text-center">
                            <div class="col-4">
                                <small class="text-muted d-block">You get</small>
                                <strong class="num-value" id="previewGold">0.0000</strong>
                                <small class="text-muted">grams</small>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Bonus</small>
                                <strong class="text-success num-value" id="previewBenefit">+0.0000</strong>
                                <small class="text-muted">grams</small>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Total</small>
                                <strong class="num-value text-warning" id="previewTotal">0.0000</strong>
                                <small class="text-muted">grams</small>
                            </div>
                        </div>
                    </div>

<button type="submit" name="pay" id="payBtn" class="btn btn-gold w-100" <?php echo $scheme_completed ? 'disabled' : ''; ?>>
                        <i class="fas fa-credit-card me-2"></i> <?php echo $scheme_completed ? 'Scheme Completed' : 'Pay Now'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
    <script>
        var goldRate = <?php echo floatval($gold_rate); ?>;
        var minAmt = <?php echo floatval($scheme['min_amount']); ?>;
        var currentBenefitPct = <?php echo floatval($tier['pct']); ?>;

        function calculatePreview() {
            var amount = parseFloat(document.getElementById('payAmount').value);
            var btn = document.getElementById('payBtn');
            var box = document.getElementById('previewBox');

            if (!amount || amount < minAmt || !goldRate) {
                box.classList.add('d-none');
                btn.disabled = true;
                return;
            }

            var goldGrams = amount / goldRate;
            var benefitGrams = goldGrams * (currentBenefitPct / 100);
            var totalGold = goldGrams + benefitGrams;

            document.getElementById('previewGold').textContent = goldGrams.toFixed(4);
            document.getElementById('previewBenefit').textContent = '+' + benefitGrams.toFixed(4);
            document.getElementById('previewTotal').textContent = totalGold.toFixed(4);

            box.classList.remove('d-none');
            btn.disabled = false;
        }
    </script>
</body>
</html>