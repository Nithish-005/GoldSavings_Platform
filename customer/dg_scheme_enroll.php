<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$scheme_id = $_GET['scheme_id'] ?? 0;

if (!$scheme_id) {
    header('Location: dg_scheme_list.php');
    exit;
}

$scheme = dg_get_scheme_by_id($conn, $scheme_id);
if (!$scheme || $scheme['status'] !== 'active') {
    header('Location: dg_scheme_list.php');
    exit;
}

$existing = dg_get_enrollment($conn, $customer_id, $scheme_id);
if ($existing) {
    header('Location: dg_scheme_detail.php?id=' . $existing['id']);
    exit;
}

$message = '';
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) $gold_rate = 5000;

$today = date('Y-m-d');
$day_number = 1;
$tier = dg_get_benefit_tier($scheme, $day_number);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    // Simple rate limiting: max 5 enroll attempts per 5 minutes per IP
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $now = time();
    if (!isset($_SESSION['dg_enroll_attempts'])) { $_SESSION['dg_enroll_attempts'] = []; }
    // Keep attempts within last 300 seconds
    $_SESSION['dg_enroll_attempts'] = array_filter($_SESSION['dg_enroll_attempts'], function($t) use ($now) { return ($now - $t) < 300; });
    if (count($_SESSION['dg_enroll_attempts']) >= 5) {
        $message = 'Too many enrollment attempts. Please try again later.';
    } else {
        $_SESSION['dg_enroll_attempts'][] = $now;
        // proceed with existing logic

        csrf_verify();

        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

        if (!$amount || $amount < $scheme['min_amount'] || $amount > $scheme['max_amount']) {
            $message = 'Amount must be between Rs. ' . number_format($scheme['min_amount']) . ' and Rs. ' . number_format($scheme['max_amount']);
        } else {
            try {
                $maturity_date = date('Y-m-d', strtotime("+{$scheme['total_days']} days"));
                $redemption_deadline = date('Y-m-d', strtotime($maturity_date . " +{$scheme['redemption_window_days']} days"));

                $stmt = $conn->prepare("INSERT INTO dg_enrollments (user_id, scheme_id, enrollment_date, maturity_date, redemption_deadline, status, total_invested_inr, total_gold_grams, benefit_gold_grams) VALUES (?, ?, ?, ?, ?, 'active', 0, 0, 0)");
                $stmt->execute([$customer_id, $scheme_id, $today, $maturity_date, $redemption_deadline]);
                $enrollment_id = $conn->lastInsertId();

                $gold_grams = dg_calculate_gold_grams($amount, $gold_rate);
                $benefit_grams = dg_calculate_benefit_grams($gold_grams, $tier['pct']);

                $order_id = 'DG-' . $enrollment_id . '-' . time();

                $stmt = $conn->prepare("INSERT INTO dg_payments (enrollment_id, user_id, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, benefit_grams, transaction_id, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'online', 'success')");
                $stmt->execute([$enrollment_id, $customer_id, $today, $day_number, $amount, $gold_rate, $gold_grams, $tier['tier'], $tier['pct'], $benefit_grams, $order_id]);

                dg_update_enrollment_totals($conn, $enrollment_id);
                dg_log_action($conn, $customer_id, 'customer', 'enrollment_created', 'dg_enrollments', $enrollment_id, 'Initial enrollment with first payment');

                // Send payment receipt email
                require_once '../includes/email.php';
                $emailService = new EmailService();
                // Fetch user details for email
                $stmtUser = $conn->prepare("SELECT email, full_name FROM users WHERE id = ?");
                $stmtUser->execute([$customer_id]);
                $userInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);
                if ($userInfo) {
                    $emailService->sendPaymentReceived($userInfo['email'], $userInfo['full_name'], $order_id, $amount, $scheme['scheme_name']);
                }
                header('Location: dg_scheme_detail.php?id=' . $enrollment_id);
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
    <title>Enroll in DigiGold | <?php echo APP_NAME; ?></title>
    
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
        .avatar-circle { width: 45px; height: 45px; border-radius: 50%; background: white; color: var(--primary-red); display: flex; align-items: center; justify-content: center; font-weight: 700; border: 2px solid rgba(255,255,255,0.5); }
        .rate-box { border-radius: 12px; padding: 18px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08); height: 100%; border: 1px solid rgba(0,0,0,0.05); }
        .rate-box.gold { background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-left: 5px solid var(--primary-gold); color: #92400E; }
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .card-header-premium { background: #fff; padding: 20px 25px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .card-title-premium { font-size: 1.1rem; font-weight: 700; margin: 0; color: var(--deep-black); }
        .pwa-nav { position: fixed; bottom: 0; left: 0; right: 0; background: white; display: flex; justify-content: space-around; padding: 0.75rem 0; box-shadow: 0 -4px 20px rgba(0,0,0,0.08); z-index: 1000; border-top: 1px solid #f1f5f9; }
        .pwa-nav-item { display: flex; align-items: center; justify-content: center; text-decoration: none; color: #6B7280; padding: 8px 0; flex: 1; }
        .pwa-nav-item i { font-size: 1.4rem; }
        .pwa-nav-item.active { color: var(--primary-red); }
        .btn-gold { background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold)); color: white; border: none; font-weight: 600; padding: 12px 25px; border-radius: 10px; }
        .btn-gold:hover { background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold)); color: white; }
        .benefit-tier { display: flex; border-radius: 8px; overflow: hidden; height: 35px; }
        .benefit-tier .tier { flex: 1; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.75rem; font-weight: 600; }
        .tier-1 { background: #10B981; }
        .tier-2 { background: #F59E0B; }
        .tier-3 { background: #F97316; }
        .tier-4 { background: #EF4444; }
        .tier-none { background: #6B7280; }
        .info-box { background: #F8FAFC; border-radius: 10px; padding: 15px; border-left: 4px solid var(--primary-gold); }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <a href="dg_scheme_list.php" class="btn btn-sm btn-outline-light me-2"><i class="fas fa-arrow-left"></i></a>
                    <div>
                        <h5 class="mb-0 fw-bold text-white">Enroll in Scheme</h5>
                    </div>
                </div>
                <div class="avatar-circle"><?php echo strtoupper(substr($user['full_name'], 0, 2)); ?></div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php if ($message): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Scheme Info Card -->
        <div class="premium-card mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                <div class="row">
                    <div class="col-6 mb-3">
                        <small class="text-muted d-block">Minimum Investment</small>
                        <strong>₹<?php echo number_format($scheme['min_amount']); ?></strong>
                    </div>
                    <div class="col-6 mb-3">
                        <small class="text-muted d-block">Maximum Investment</small>
                        <strong>₹<?php echo number_format($scheme['max_amount']); ?></strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Scheme Duration</small>
                        <strong><?php echo $scheme['total_days']; ?> Days</strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Gold Rate</small>
                        <strong>₹<?php echo number_format($gold_rate, 0); ?>/g</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Enroll Form -->
        <div class="premium-card mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4">Start Your Savings</h5>
                
                <form method="POST" id="enrollForm">
                    <?php echo csrf_input(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount to Invest (₹)</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">₹</span>
                            <input type="number" name="amount" id="investAmount" class="form-control" placeholder="Enter amount" min="<?php echo $scheme['min_amount']; ?>" max="<?php echo $scheme['max_amount']; ?>" required oninput="calculatePreview()">
                        </div>
                        <div class="form-text">Minimum ₹<?php echo number_format($scheme['min_amount']); ?> • Maximum ₹<?php echo number_format($scheme['max_amount']); ?></div>
                    </div>

                    <!-- Dynamic Preview Box -->
                    <div class="alert alert-info d-none" id="previewBox">
                        <div class="row text-center">
                            <div class="col-4">
                                <small class="text-muted d-block">You will get</small>
                                <strong class="text-primary" id="previewGold">0.0000</strong>
                                <small class="text-muted">grams</small>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Bonus Benefit</small>
                                <strong class="text-success" id="previewBenefit">+0.0000</strong>
                                <small class="text-muted">grams</small>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Total Gold</small>
                                <strong class="text-warning" id="previewTotal">0.0000</strong>
                                <small class="text-muted">grams</small>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="enroll" id="investBtn" class="btn btn-gold w-100" disabled>
                        <i class="fas fa-check-circle me-2"></i>Enroll Now
                    </button>
                </form>
            </div>
        </div>

        <!-- Benefit Tiers -->
        <div class="premium-card mb-4">
            <div class="card-header-premium">
                <h5 class="card-title-premium">Benefit Structure</h5>
            </div>
            <div class="card-body p-4">
                <div class="benefit-tier mb-3">
                    <div class="tier tier-1">5%</div>
                    <div class="tier tier-2">3.75%</div>
                    <div class="tier tier-3">2%</div>
                    <div class="tier tier-4">0.75%</div>
                    <div class="tier tier-none">0%</div>
                </div>
                <div class="row text-center small">
                    <div class="col">Days 1-75</div>
                    <div class="col">Days 76-150</div>
                    <div class="col">Days 151-225</div>
                    <div class="col">Days 226-300</div>
                    <div class="col">Days 301-330</div>
                </div>
            </div>
        </div>

        <!-- Important Info -->
        <div class="info-box mb-4">
            <h6 class="fw-bold mb-2"><i class="fas fa-info-circle me-2"></i>Important Information</h6>
            <ul class="mb-0 small text-muted">
                <li>Minimum investment: ₹<?php echo number_format($scheme['min_amount']); ?></li>
                <li>Scheme duration: <?php echo $scheme['total_days']; ?> days</li>
                <li>Lock-in period: <?php echo $scheme['lock_in_days']; ?> days</li>
                <li>Current benefit: <?php echo $tier['pct']; ?>% (Day 1)</li>
                <li>Benefit gold credited only on maturity redemption</li>
            </ul>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script>
        var goldRate = <?php echo floatval($gold_rate); ?>;
        var minAmt = <?php echo floatval($scheme['min_amount']); ?>;
        var maxAmt = <?php echo floatval($scheme['max_amount']); ?>;
        var currentBenefitPct = <?php echo floatval($tier['pct']); ?>;

        function calculatePreview() {
            var amount = parseFloat(document.getElementById('investAmount').value);
            var btn = document.getElementById('investBtn');
            var box = document.getElementById('previewBox');

            if (!amount || amount < minAmt || amount > maxAmt || !goldRate) {
                box.classList.add('d-none');
                btn.disabled = true;
                return;
            }

            // Calculate gold grams (principal)
            var goldGrams = amount / goldRate;
            
            // Calculate benefit bonus (current tier percentage)
            var benefitGrams = goldGrams * (currentBenefitPct / 100);
            
            // Total gold
            var totalGold = goldGrams + benefitGrams;

            // Update preview boxes
            document.getElementById('previewGold').textContent = goldGrams.toFixed(4);
            document.getElementById('previewBenefit').textContent = '+' + benefitGrams.toFixed(4);
            document.getElementById('previewTotal').textContent = totalGold.toFixed(4);

            // Show box and enable button
            box.classList.remove('d-none');
            btn.disabled = false;
        }
    </script>
</body>
</html>