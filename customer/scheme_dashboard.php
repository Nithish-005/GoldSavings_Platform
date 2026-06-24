<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';
require_once '../includes/lang.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$enrollments = get_user_enrollments($conn, $customer_id);

$stmt = $conn->prepare("SELECT scheme_gold_balance, total_scheme_invested FROM users WHERE id = ?");
$stmt->execute([$customer_id]);
$userStats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schemes | <?php echo APP_NAME; ?></title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --soft-white: #FDFCFB; }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: var(--soft-white); }
        h1, h2, h5, .premium-font { font-family: 'Playfair Display', serif; }
        .premium-card { background: white; border-radius: 15px; border: 1px solid rgba(180, 148, 31, 0.1); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .premium-header { background: linear-gradient(135deg, var(--primary-red), var(--primary-gold)); padding: 20px 25px; color: white; }
        .premium-body { padding: 25px; }
        .stat-card { border-radius: 12px; padding: 20px; color: white; }
        .card-blue { background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); }
        .card-green { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .card-gold { background: linear-gradient(135deg, #B4941F 0%, #D4AF37 100%); }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 600; border-radius: 10px; padding: 10px 25px; border: none; }
        .btn-outline-gold { border: 2px solid var(--primary-gold); color: var(--primary-gold); background: transparent; border-radius: 10px; padding: 10px 25px; }
        .badge-active { background: #059669; }
        .badge-matured { background: #7c3aed; }
        .badge-redeemed { background: #6b7280; }
        .main-content { margin-left: 260px; padding: 25px; padding-bottom: 100px; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="premium-font mb-1">My Gold Schemes</h2>
                <p class="text-muted mb-0">Track your scheme investments</p>
            </div>
            <a href="scheme_list.php" class="btn btn-gold">
                <i class="fas fa-plus me-2"></i>New Scheme
            </a>
        </div>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card card-blue">
                    <small>Total Schemes</small>
                    <h4 class="mb-0"><?php echo count($enrollments); ?></h4>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card card-green">
                    <small>Total Invested</small>
                    <h4 class="mb-0">₹<?php echo number_format($userStats['total_scheme_invested'] ?? 0); ?></h4>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card card-gold">
                    <small>Total Scheme Gold</small>
                    <h4 class="mb-0"><?php echo format_grams($userStats['scheme_gold_balance'] ?? 0); ?></h4>
                </div>
            </div>
        </div>

        <?php if (empty($enrollments)): ?>
        <div class="premium-card">
            <div class="premium-body text-center py-5">
                <i class="fas fa-gem fa-3x text-muted mb-3"></i>
                <h5>No Schemes Yet</h5>
                <p class="text-muted mb-3">Start investing in gold schemes to build your savings.</p>
                <a href="scheme_list.php" class="btn btn-gold">Browse Schemes</a>
            </div>
        </div>
        <?php else: ?>
        
        <div class="premium-card">
            <div class="premium-header">
                <h5 class="premium-font mb-0">My Enrollments</h5>
            </div>
            <div class="premium-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Scheme</th>
                            <th>Start Date</th>
                            <th>Monthly</th>
                            <th>Total Paid</th>
                            <th>Gold</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $en): 
                            $summary = calculate_benefit_gold($conn, $en['id']);
                            $day = get_current_day_number($conn, $en['id']);
                            $statusClass = $en['status'] == 'active' ? 'badge-active' : ($en['status'] == 'matured' ? 'badge-matured' : 'badge-redeemed');
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($en['scheme_name']); ?></strong></td>
                            <td><?php echo date('d M Y', strtotime($en['enrollment_date'])); ?></td>
                            <td>₹<?php echo number_format($en['monthly_amount']); ?></td>
                            <td>₹<?php echo number_format($en['total_paid_inr']); ?></td>
                            <td><?php echo format_grams($summary['base_grams']); ?></td>
                            <td><span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($en['status']); ?></span></td>
                            <td>
                                <a href="scheme_detail.php?id=<?php echo $en['id']; ?>" class="btn btn-sm btn-outline-gold">View</a>
                                <?php if ($en['status'] == 'active'): ?>
                                    <a href="scheme_pay.php?id=<?php echo $en['id']; ?>" class="btn btn-sm btn-gold">Pay</a>
                                <?php elseif ($en['status'] == 'matured'): ?>
                                    <a href="scheme_redeem.php?id=<?php echo $en['id']; ?>" class="btn btn-sm btn-gold">Redeem</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>