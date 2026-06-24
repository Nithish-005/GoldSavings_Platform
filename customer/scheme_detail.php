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

$summary = get_enrollment_summary($conn, $enrollment_id);
$installments = get_enrollment_installments($conn, $enrollment_id);
$gold_rate = get_scheme_gold_rate($conn);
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
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .premium-header { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 20px 25px; color: white; }
        .premium-body { padding: 25px; }
        .stat-card { border-radius: 12px; padding: 20px; color: white; }
        .card-blue { background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); }
        .card-green { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .card-gold { background: linear-gradient(135deg, #B4941F 0%, #D4AF37 100%); }
        .card-purple { background: linear-gradient(135deg, #7c3aed 0%, #a78bfa 100%); }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 10px; padding: 12px 30px; border: none; transition: 0.3s; }
        .btn-gold:hover { background: #9a7d1a; color: white; }
        .badge-success { background: #059669; }
        .badge-warning { background: #d97706; }
        .main-content { margin-left: 260px; padding: 25px; padding-bottom: 100px; }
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
                <h2 class="premium-font mb-1"><?php echo htmlspecialchars($enrollment['scheme_name']); ?></h2>
                <p class="text-muted mb-0">Enrollment #<?php echo $enrollment_id; ?></p>
            </div>
            <?php if ($enrollment['status'] == 'active'): ?>
            <a href="scheme_pay.php?id=<?php echo $enrollment_id; ?>" class="btn btn-gold">
                <i class="fas fa-credit-card me-2"></i>Pay Installment
            </a>
            <?php elseif ($enrollment['status'] == 'matured'): ?>
            <a href="scheme_redeem.php?id=<?php echo $enrollment_id; ?>" class="btn btn-gold">
                <i class="fas fa-gem me-2"></i>Redeem Now
            </a>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card card-blue">
                    <small>Total Paid</small>
                    <h4 class="mb-0">₹<?php echo number_format($summary['total_paid_inr']); ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-green">
                    <small>Base Gold</small>
                    <h4 class="mb-0"><?php echo format_grams($summary['total_gold_grams']); ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-gold">
                    <small>Benefit Gold</small>
                    <h4 class="mb-0"><?php echo format_grams($summary['benefit_gold_grams']); ?></h4>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-purple">
                    <small>Status</small>
                    <h4 class="mb-0 text-uppercase"><?php echo $summary['status']; ?></h4>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="premium-card">
                    <div class="premium-header">
                        <h5 class="premium-font mb-0"><i class="fas fa-list me-2"></i>Installments History</h5>
                    </div>
                    <div class="premium-body p-0">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Gold Rate</th>
                                    <th>Gold Credited</th>
                                    <th>Day</th>
                                    <th>Benefit %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($installments as $inst): ?>
                                <tr>
                                    <td><?php echo $inst['installment_number']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($inst['payment_date'])); ?></td>
                                    <td>₹<?php echo number_format($inst['rupee_amount']); ?></td>
                                    <td>₹<?php echo number_format($inst['gold_rate_per_gram']); ?>/g</td>
                                    <td><?php echo format_grams($inst['gold_grams_credited']); ?></td>
                                    <td>Day <?php echo $inst['day_number']; ?></td>
                                    <td><?php echo $inst['benefit_pct']; ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="premium-card">
                    <div class="premium-header">
                        <h5 class="premium-font mb-0">Scheme Details</h5>
                    </div>
                    <div class="premium-body">
                        <div class="mb-3">
                            <small class="text-muted d-block">Start Date</small>
                            <strong><?php echo date('d M Y', strtotime($enrollment['enrollment_date'])); ?></strong>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted d-block">Maturity Date</small>
                            <strong><?php echo date('d M Y', strtotime($enrollment['maturity_date'])); ?></strong>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted d-block">Monthly Amount</small>
                            <strong>₹<?php echo number_format($enrollment['monthly_amount']); ?></strong>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted d-block">Current Day</small>
                            <strong>Day <?php echo $summary['current_day']; ?> of 330</strong>
                            
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo ($summary['current_day']/330)*100; ?>%"></div>
                            </div>
                        </div>
                        
                        <?php if ($summary['is_mature']): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Scheme Matured!</strong><br>
                            <small>You can now redeem with full benefits.</small>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-clock me-2"></i>
                            <small>Matures in <strong><?php echo 330 - $summary['current_day']; ?> days</strong></small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>