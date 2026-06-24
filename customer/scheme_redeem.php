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

if ($enrollment['status'] == 'redeemed') {
    header('Location: scheme_detail.php?id=' . $enrollment_id);
    exit;
}

$summary = get_enrollment_summary($conn, $enrollment_id);
$gold_rate = get_scheme_gold_rate($conn);
$message = '';

// Handle redemption request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem'])) {
    $type = $_POST['redemption_type'];
    
    try {
        $totalGold = $summary['total_gold_with_benefit'];
        $benefitGold = $summary['is_mature'] ? $summary['benefit_gold_grams'] : 0;
        
        $stmt = $conn->prepare("INSERT INTO scheme_redemptions (enrollment_id, user_id, total_gold_grams, benefit_gold_grams, total_gold_with_benefit, gold_rate_at_redemption, redemption_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$enrollment_id, $customer_id, $summary['total_gold_grams'], $benefitGold, $totalGold, $gold_rate, $type]);
        
        $stmt = $conn->prepare("UPDATE user_scheme_enrollments SET status = 'redeemed', redeemed_at = NOW(), redemption_type = ? WHERE id = ?");
        $stmt->execute([$type, $enrollment_id]);
        
        header('Location: scheme_dashboard.php');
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
    <title>Redeem Scheme | <?php echo APP_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --soft-white: #FDFCFB; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .premium-card { background: white; border-radius: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 10px; padding: 12px 30px; border: none; }
        .btn-gold:hover { background: #9a7d1a; color: white; }
        .main-content { margin-left: 260px; padding: 25px; }
        .form-check-input:checked { background-color: var(--primary-gold); border-color: var(--primary-gold); }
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
                <h2 class="premium-font mb-1">Redeem Your Gold</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($enrollment['scheme_name']); ?></p>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!$summary['is_mature']): ?>
        <div class="alert alert-warning mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Early Redemption</strong> - Your scheme is not yet mature. 
            You will lose the benefit gold (<?php echo format_grams($summary['benefit_gold_grams']); ?>) and receive only base gold.
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-6">
                <div class="premium-card p-4">
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label">Base Gold</label>
                            <div class="form-control" style="background: #F8FAFC; font-size: 1.5rem; font-weight: 700;">
                                <?php echo format_grams($summary['total_gold_grams']); ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Benefit Gold <?php echo $summary['is_mature'] ? '(Unlocked)' : '(Locked)'; ?></label>
                            <div class="form-control" style="background: #F8FAFC; font-size: 1.5rem; font-weight: 700; color: <?php echo $summary['is_mature'] ? '#059669' : '#6b7280'; ?>;">
                                <?php echo format_grams($summary['benefit_gold_grams']); ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Total Gold</label>
                            <div class="form-control" style="background: linear-gradient(135deg, #B4941F, #D4AF37); color: white; font-size: 1.5rem; font-weight: 700;">
                                <?php echo format_grams($summary['total_gold_with_benefit']); ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Equivalent Value at ₹<?php echo number_format($gold_rate, 0); ?>/g</label>
                            <div class="form-control" style="background: #F8FAFC; font-size: 1.5rem; font-weight: 700;">
                                ₹<?php echo number_format($summary['total_gold_with_benefit'] * $gold_rate); ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Redeem As</label>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="redemption_type" value="jewellery" id="jewellery" required>
                                <label class="form-check-label" for="jewellery">
                                    <i class="fas fa-gem me-2"></i><strong>Jewellery</strong>
                                    <small class="d-block text-muted">Convert gold to jewellery at our store</small>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="redemption_type" value="cash" id="cash" required>
                                <label class="form-check-label" for="cash">
                                    <i class="fas fa-rupee-sign me-2"></i><strong>Cash</strong>
                                    <small class="d-block text-muted">Receive cash equivalent to current gold rate</small>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" name="redeem" class="btn btn-gold w-100">
                            <i class="fas fa-check-circle me-2"></i>Submit Redemption Request
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>