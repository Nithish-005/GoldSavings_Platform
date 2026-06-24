<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$enrollments = dg_get_user_enrollments($conn, $customer_id);
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) {
    $gold_rate = 5000;
}
?>

<div class="premium-card">
    <div class="card-header-premium">
        <h5 class="card-title-premium"><i class="fas fa-coins me-2 text-warning"></i>My DigiGold Savings</h5>
        <a href="dg_scheme_list.php" class="btn btn-sm btn-warning rounded-pill px-3" style="font-size: 0.75rem;">
            <i class="fas fa-plus me-1"></i>View All
        </a>
    </div>
    <div class="card-body p-4">
        <?php if (empty($enrollments)): ?>
        <div class="text-center py-3">
            <i class="fas fa-coins fa-3x text-warning mb-3 opacity-25"></i>
            <p class="text-muted mb-3">Start your DigiGold journey today!</p>
            <a href="dg_scheme_list.php" class="btn btn-gold">Explore Schemes</a>
        </div>
        <?php else: ?>
        <div class="row">
            <?php foreach ($enrollments as $enroll): 
                $day = dg_calculate_day_number($enroll['enrollment_date'], $enroll['total_days']);
                $estimated = $enroll['total_gold_grams'] * $gold_rate;
            ?>
            <div class="col-md-6 mb-3">
                <div class="scheme-item">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0 premium-font text-dark"><?php echo htmlspecialchars($enroll['scheme_name']); ?></h6>
                        <span class="badge bg-<?php echo $enroll['status'] == 'active' ? 'success' : 'secondary'; ?>-subtle text-<?php echo $enroll['status'] == 'active' ? 'success' : 'secondary'; ?>-emphasis px-3 rounded-pill">
                            <?php echo ucfirst($enroll['status']); ?>
                        </span>
                    </div>
                    <div class="row text-center small mt-3">
                        <div class="col-4">
                            <small class="text-muted d-block">Day</small>
                            <strong class="num-value"><?php echo $day; ?>/<?php echo $enroll['total_days']; ?></strong>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block">Invested</small>
                            <strong class="num-value"><span class="currency-symbol">₹</span><?php echo number_format($enroll['total_invested_inr']); ?></strong>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block">Gold</small>
                            <strong class="num-value"><?php echo dg_format_grams($enroll['total_gold_grams']); ?>g</strong>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                        <small class="text-muted">
                            <i class="fas fa-chart-line text-warning me-2"></i>
                            <span>Est. Value: <span class="currency-symbol">₹</span><?php echo number_format($estimated); ?></span>
                        </small>
                        <a href="dg_scheme_detail.php?id=<?php echo $enroll['id']; ?>" class="btn btn-sm btn-outline-warning px-3">Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>