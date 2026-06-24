<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$enrollments = dg_get_user_enrollments($conn, $customer_id);
$gold_rate = dg_get_current_gold_rate($conn);
if (!$gold_rate) {
    $gold_rate = 5000;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My DigiGold Schemes | <?php echo APP_NAME; ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/digigold.css">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --deep-black: #0F172A; --soft-white: #FDFCFB; --accent-gold: #D4AF37; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); padding-bottom: 90px; }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        
        .pwa-nav { position: fixed; bottom: 0; left: 0; right: 0; background: white; display: flex; justify-content: space-around; padding: 0.75rem 0; box-shadow: 0 -4px 20px rgba(0,0,0,0.08); z-index: 1000; border-top: 1px solid #f1f5f9; }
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
                <h2>My DigiGold Schemes</h2>
                <p class="text-muted mb-0">View all your enrollments</p>
            </div>
            <div class="dg-gold-rate-badge">
                <i class="fas fa-coins me-2"></i>₹<?php echo number_format($gold_rate, 0); ?>/g
            </div>
        </div>

        <?php if (empty($enrollments)): ?>
        <div class="dg-scheme-card text-center py-5">
            <i class="fas fa-gem fa-3x text-muted mb-3"></i>
            <h5>No DigiGold Enrollments</h5>
            <p class="text-muted">Start saving gold today!</p>
            <a href="dg_scheme_list.php" class="btn btn-gold">Explore Schemes</a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Scheme</th>
                        <th>Enrolled On</th>
                        <th>Maturity</th>
                        <th>Invested</th>
                        <th>Gold</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $enroll): 
                        $enroll_day = dg_calculate_day_number($enroll['enrollment_date'], $enroll['total_days']);
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($enroll['scheme_name']); ?></strong><br>
                            <small class="text-muted">Day <?php echo $enroll_day; ?>/<?php echo $enroll['total_days']; ?></small>
                        </td>
                        <td><?php echo date('d M Y', strtotime($enroll['enrollment_date'])); ?></td>
                        <td><?php echo date('d M Y', strtotime($enroll['maturity_date'])); ?></td>
                        <td>Rs. <?php echo number_format($enroll['total_invested_inr']); ?></td>
                        <td><?php echo dg_format_grams($enroll['total_gold_grams']); ?></td>
                        <td><span class="dg-status-badge dg-status-<?php echo $enroll['status']; ?>"><?php echo ucfirst($enroll['status']); ?></span></td>
                        <td>
                            <a href="dg_scheme_detail.php?id=<?php echo $enroll['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>