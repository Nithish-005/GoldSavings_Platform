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

if ($enrollment['status'] === 'redeemed') {
    header('Location: dg_scheme_detail.php?id=' . $enrollment_id);
    exit;
}

$scheme = dg_get_scheme_by_id($conn, $enrollment['scheme_id']);
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) {
    $gold_rate = 5000;
}

$is_locked = dg_check_lock_in($enrollment);
$is_expired = dg_check_redemption_deadline($enrollment);
$is_matured = dg_check_maturity($enrollment);

$stores = dg_get_stores($conn);
$message = '';
$success = false;
$lock_days = $enrollment['lock_in_days'] ?? 30;

if ($is_locked) {
    $message = "Lock-in period active. You can redeem after {$lock_days} days from enrollment.";
} elseif ($is_expired) {
    $message = 'Redemption deadline has passed. Please contact support.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem']) && !$message) {
    csrf_verify();
    
    $store_id = filter_input(INPUT_POST, 'store_id', FILTER_VALIDATE_INT);
    $kyc_type = filter_input(INPUT_POST, 'kyc_type');
    $kyc_number = filter_input(INPUT_POST, 'kyc_number');
    $declaration = filter_input(INPUT_POST, 'declaration');
    
    if (!$store_id || !$kyc_type || !$kyc_number || !$declaration) {
        $message = 'Please fill all required fields';
    } else {
        try {
            $today = date('Y-m-d');
            $redemption_type = $is_matured ? 'maturity' : 'early';
            
            $total_grams = $enrollment['total_gold_grams'];
            $benefit_grams = 0;
            
            if ($is_matured) {
                $benefit_grams = dg_calculate_total_benefit_grams($conn, $enrollment_id);
            }
            
            $total_with_benefit = $total_grams + $benefit_grams;
            
            $stmt = $conn->prepare("INSERT INTO dg_redemptions (enrollment_id, user_id, request_date, redemption_type, gold_rate_at_redemption, total_gold_grams, benefit_gold_grams, total_with_benefit, store_id, kyc_document_type, kyc_document_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$enrollment_id, $customer_id, $today, $redemption_type, $gold_rate, $total_grams, $benefit_grams, $total_with_benefit, $store_id, $kyc_type, $kyc_number]);
            
            $stmt = $conn->prepare("UPDATE dg_enrollments SET status = 'redeemed' WHERE id = ?");
            $stmt->execute([$enrollment_id]);
            
            dg_log_action($conn, $customer_id, 'customer', 'redemption_requested', 'dg_redemptions', $enrollment_id, 'Type: ' . $redemption_type);
            
            $success = true;
            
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
    <title>Redeem DigiGold | <?php echo APP_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/digigold.css">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        
        .pwa-nav { position: fixed; bottom: 0; left: 0; right: 0; background: white; display: flex; justify-content: space-around; padding: 0.75rem 0; box-shadow: 0 -4px 20px rgba(0,0,0,0.08); z-index: 1000; border-top: 1px solid #f1f5f9; }
        .pwa-nav-item { display: flex; align-items: center; justify-content: center; text-decoration: none; color: #6B7280; padding: 8px 0; flex: 1; }
        .pwa-nav-item i { font-size: 1.4rem; }
        .pwa-nav-item.active { color: var(--primary-red); }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="dg_scheme_detail.php?id=<?php echo $enrollment_id; ?>" class="text-decoration-none text-muted mb-2 d-block">
                    <i class="fas fa-arrow-left me-2"></i>Back to Scheme
                </a>
                <h2>Redeem DigiGold</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($scheme['scheme_name']); ?></p>
            </div>
        </div>

        <?php if ($message && !$success): ?>
        <div class="alert alert-warning"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <h4>Redemption Request Submitted!</h4>
            <p>Your redemption request has been submitted successfully.</p>
            <p>You will receive a confirmation email once processed.</p>
            <a href="dg_my_schemes.php" class="btn btn-success">View My Schemes</a>
        </div>
        <?php elseif (!$message): ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="dg-scheme-card">
                    <div class="card-header bg-transparent">
                        <h5 class="mb-0">Redemption Form</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$is_matured): ?>
                        <div class="alert alert-warning mb-4">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Early Withdrawal:</strong> You will receive only your principal gold (<?php echo dg_format_grams($enrollment['total_gold_grams']); ?>) without benefit bonus.
                        </div>
                        <?php else: ?>
                        <div class="alert alert-success mb-4">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Maturity Redemption:</strong> You will receive <?php echo dg_format_grams($enrollment['total_gold_grams'] + $enrollment['benefit_gold_grams']); ?> including benefit bonus!
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <?php echo csrf_input(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Select Store *</label>
                                <select class="form-select dg-store-select" name="store_id" required>
                                    <option value="">Choose a store</option>
                                    <?php 
                                    $last_city = '';
                                    foreach ($stores as $store): 
                                        if ($store['city'] !== $last_city): 
                                            if ($last_city) echo '</optgroup>';
                                            $last_city = $store['city'];
                                    ?>
                                    <optgroup label="<?php echo htmlspecialchars($store['city']); ?>">
                                        <?php endif; ?>
                                        <option value="<?php echo $store['id']; ?>"><?php echo htmlspecialchars($store['store_name']); ?></option>
                                    <?php endforeach; ?>
                                    </optgroup>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">KYC Document Type *</label>
                                <select class="form-select" name="kyc_type" required>
                                    <option value="">Select</option>
                                    <option value="aadhaar">Aadhaar Card</option>
                                    <option value="pan">PAN Card</option>
                                    <option value="driving_license">Driving License</option>
                                    <option value="voter_id">Voter ID</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Document Number *</label>
                                <input type="text" class="form-control" name="kyc_number" required placeholder="Enter document number">
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" name="declaration" value="1" id="declaration" required>
                                <label class="form-check-label" for="declaration">
                                    I confirm that the information provided is correct and I want to redeem my gold.
                                </label>
                            </div>
                            
                            <button type="submit" name="redeem" class="btn btn-success w-100">
                                <i class="fas fa-check me-2"></i>Submit Redemption Request
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="dg-scheme-card mb-4">
                    <div class="card-body">
                        <h6 class="text-muted mb-3">Redemption Summary</h6>
                        <div class="mb-2">
                            <small class="text-muted">Principal Gold</small>
                            <div><strong><?php echo dg_format_grams($enrollment['total_gold_grams']); ?></strong></div>
                        </div>
                        <?php if ($is_matured): ?>
                        <div class="mb-2">
                            <small class="text-muted">Benefit Gold</small>
                            <div><strong class="text-success"><?php echo dg_format_grams($enrollment['benefit_gold_grams']); ?></strong></div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Total Gold</small>
                            <div><strong><?php echo dg_format_grams($enrollment['total_gold_grams'] + $enrollment['benefit_gold_grams']); ?></strong></div>
                        </div>
                        <?php endif; ?>
                        <div class="mb-2">
                            <small class="text-muted">Gold Rate</small>
                            <div><strong>Rs. <?php echo number_format($gold_rate, 0); ?>/g</strong></div>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Estimated Value</small>
                            <div><strong>Rs. <?php echo number_format(($enrollment['total_gold_grams'] + ($is_matured ? $enrollment['benefit_gold_grams'] : 0)) * $gold_rate); ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>