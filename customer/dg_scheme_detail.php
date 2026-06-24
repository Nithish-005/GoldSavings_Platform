<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$enrollment_id = $_GET['id'] ?? 0;
$show_success = isset($_GET['success']) && $_GET['success'] == '1';
$last_payment_id = $_GET['payment_id'] ?? 0;

if (!$enrollment_id) {
    header('Location: dg_scheme_list.php');
    exit;
}

$enrollment = dg_get_enrollment_by_id($conn, $enrollment_id, $customer_id);
if (!$enrollment) {
    header('Location: dg_scheme_list.php');
    exit;
}

$scheme = dg_get_scheme_by_id($conn, $enrollment['scheme_id']);
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) $gold_rate = 5000;

$day_number = dg_calculate_day_number($enrollment['enrollment_date'], $enrollment['total_days']);
$is_matured = dg_check_maturity($enrollment);
$is_locked = dg_check_lock_in($enrollment);
$is_expired = dg_check_redemption_deadline($enrollment);

$payments = dg_get_enrollment_payments($conn, $enrollment_id);
$tier = dg_get_benefit_tier($scheme, $day_number);

$estimated_value = $enrollment['total_gold_grams'] * $gold_rate;

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Scheme | <?php echo APP_NAME; ?></title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .top-bar { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); border-bottom: 1px solid rgba(255, 255, 255, 0.2); padding: 15px 0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); color: white; }
        .top-bar h5, .top-bar h6, .top-bar .text-muted, .top-bar span { color: white !important; }
        .avatar-circle { width: 45px; height: 45px; border-radius: 50%; background: white; color: var(--primary-red); display: flex; align-items: center; justify-content: center; font-weight: 700; border: 2px solid rgba(255,255,255,0.5); box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .rate-box { border-radius: 12px; padding: 18px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.08); height: 100%; border: 1px solid rgba(0,0,0,0.05); }
        .rate-box.gold { background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border-left: 5px solid var(--primary-gold); color: #92400E; }
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .card-header-premium { background: #fff; padding: 20px 25px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .card-title-premium { font-size: 1.1rem; font-weight: 700; margin: 0; color: var(--deep-black); }
        .pwa-nav { position: fixed; bottom: 0; left: 0; right: 0; background: linear-gradient(180deg, #991b1b 0%, #7f1d1d 100%) !important; display: flex !important; justify-content: space-around; padding: 10px 0; box-shadow: 0 -4px 20px rgba(0,0,0,0.25); z-index: 9999; border-top: 3px solid var(--primary-gold); visibility: visible !important; opacity: 1 !important; min-height: 70px; align-items: center; }
        .pwa-nav-item { display: flex !important; flex-direction: column; align-items: center; justify-content: center; text-decoration: none; color: rgba(255,255,255,0.7) !important; padding: 4px 2px; flex: 1; visibility: visible !important; transition: color 0.2s; font-size: 0.65rem; }
        .pwa-nav-item i { font-size: 1.3rem; color: rgba(255,255,255,0.7) !important; display: block; margin-bottom: 2px; }
        .pwa-nav-item span { display: block; font-size: 0.6rem; color: rgba(255,255,255,0.7); }
        .pwa-nav-item:hover i, .pwa-nav-item:hover span, .pwa-nav-item.active i, .pwa-nav-item.active span { color: #fbbf24 !important; }
        .pwa-nav-item.active { color: #fbbf24 !important; }
        .btn-gold { background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold)); color: white; border: none; font-weight: 600; padding: 12px 25px; border-radius: 10px; }
        .btn-gold:hover { background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold)); color: white; }
        .btn-outline-gold { border: 2px solid var(--primary-gold); color: var(--primary-gold); background: transparent; font-weight: 600; border-radius: 10px; padding: 12px 25px; }
        .btn-outline-gold:hover { background: var(--primary-gold); color: white; }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <a href="dg_scheme_list.php" class="btn btn-sm btn-outline-light me-2"><i class="fas fa-arrow-left"></i></a>
                    <div>
                        <h5 class="mb-0 fw-bold text-white">My Scheme</h5>
                    </div>
                </div>
                <span class="badge bg-<?php echo $enrollment['status'] === 'active' ? 'success' : 'warning'; ?>"><?php echo ucfirst($enrollment['status']); ?></span>
            </div>
        </div>
    </div>

    <?php if ($show_success): ?>
    <div class="container mt-3">
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <div class="flex-grow-1">
                <strong>Payment Successful!</strong> Your gold has been credited.
            </div>
            <?php if ($last_payment_id): ?>
            <a href="dg_payment_receipt.php?id=<?php echo $last_payment_id; ?>" class="btn btn-sm btn-success ms-2">
                <i class="fas fa-download me-1"></i>Download Receipt
            </a>
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
    <?php endif; ?>

    <div class="container mt-4">
        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="rate-box text-center">
                    <small class="d-block text-muted">Day</small>
                    <strong><?php echo $day_number; ?>/<?php echo $enrollment['total_days']; ?></strong>
                </div>
            </div>
            <div class="col-4">
                <div class="rate-box text-center">
                    <small class="d-block text-muted">Invested</small>
                    <strong>₹<?php echo number_format($enrollment['total_invested_inr']); ?></strong>
                </div>
            </div>
            <div class="col-4">
                <div class="rate-box gold text-center">
                    <small class="d-block">Gold</small>
                    <strong><?php echo dg_format_grams($enrollment['total_gold_grams']); ?></strong>
                </div>
            </div>
        </div>

        <!-- Scheme Details -->
        <div class="premium-card mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                <div class="row">
                    <div class="col-6 mb-2">
                        <small class="text-muted d-block">Enrolled On</small>
                        <strong><?php echo date('d M Y', strtotime($enrollment['enrollment_date'])); ?></strong>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted d-block">Maturity Date</small>
                        <strong><?php echo date('d M Y', strtotime($enrollment['maturity_date'])); ?></strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Gold Rate</small>
                        <strong>₹<?php echo number_format($gold_rate, 0); ?>/g</strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Est. Value</small>
                        <strong>₹<?php echo number_format($estimated_value); ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <?php if ($enrollment['status'] === 'active'): ?>
        <div class="premium-card mb-4">
            <div class="card-body p-4">
                <a href="dg_payment.php?id=<?php echo $enrollment_id; ?>" class="btn btn-gold w-100 mb-2">
                    <i class="fas fa-plus me-2"></i>Make Payment
                </a>
                <?php if (!$is_locked && !$is_expired): ?>
                <a href="dg_redeem.php?id=<?php echo $enrollment_id; ?>" class="btn btn-outline-gold w-100">
                    <i class="fas fa-exchange-alt me-2"></i>Redeem
                </a>
                <?php else: ?>
                <small class="text-muted d-block text-center mt-2">
                    <?php if ($is_locked): ?><i class="fas fa-lock me-1"></i> Lock-in: <?php echo 30 - $day_number; ?> days remaining<?php endif; ?>
                    <?php if ($is_expired): ?><i class="fas fa-exclamation-triangle me-1"></i> Redemption deadline passed<?php endif; ?>
                </small>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($enrollment['status'] === 'matured'): ?>
        <div class="premium-card mb-4">
            <div class="card-body p-4 text-center">
                <div class="mb-3"><i class="fas fa-gift fa-3x text-success"></i></div>
                <h5>Scheme Matured!</h5>
                <p class="text-muted">You can now redeem with full benefits.</p>
                <a href="dg_redeem.php?id=<?php echo $enrollment_id; ?>" class="btn btn-success w-100">
                    <i class="fas fa-gem me-2"></i>Redeem Now
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Payment History -->
        <div class="premium-card">
            <div class="card-header-premium">
                <h5 class="card-title-premium">Payment History</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Gold</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No payments yet</td></tr>
                        <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                            <td>₹<?php echo number_format($payment['rupee_amount']); ?></td>
                            <td class="text-warning fw-bold"><?php echo dg_format_grams($payment['gold_grams_credited']); ?></td>
                            <td><span class="badge bg-<?php echo $payment['status'] === 'success' ? 'success' : 'warning'; ?>"><?php echo ucfirst($payment['status']); ?></span></td>
                            <td>
                                <?php if ($payment['status'] === 'success'): ?>
                                <a href="dg_payment_receipt.php?id=<?php echo $payment['id']; ?>" target="_blank" class="btn btn-sm btn-outline-warning" title="Download Receipt">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>