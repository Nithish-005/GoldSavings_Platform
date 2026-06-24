<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';

Session::requireAdmin();

$stats = get_scheme_stats($conn);

// Get monthly data
$monthly = $conn->query("
    SELECT DATE_FORMAT(si.payment_date, '%Y-%m') as month, 
           SUM(si.rupee_amount) as total_amount, 
           COUNT(*) as total_installments,
           SUM(si.gold_grams_credited) as total_gold
    FROM scheme_installments si
    WHERE si.payment_status = 'completed'
    GROUP BY DATE_FORMAT(si.payment_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scheme Reports | Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --deep-black: #111827;
            --soft-white: #FDFCFB;
            --accent-gold: #D4AF37;
            --sidebar-width: 280px;
        }
        body { font-family: 'Inter', sans-serif; color: #1E293B; background-color: #F8FAFC; overflow-x: hidden; }
        .currency, .number-display { font-family: 'Inter', system-ui, sans-serif !important; font-weight: 700; }
        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }
        .sidebar { width: var(--sidebar-width); background: #1F2937; color: white; position: fixed; top: 0; left: 0; height: 100vh; z-index: 1100; transition: 0.3s; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 25px 20px; background: #111827; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; }
        .sidebar-brand { font-size: 1rem; font-weight: 700; color: white; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; white-space: nowrap; }
        .sidebar-brand span { color: var(--primary-gold); }
        .sidebar-nav { padding-top: 10px; }
        .nav-link { color: #D1D5DB !important; padding: 15px 25px; font-weight: 500; transition: 0.2s; display: flex; align-items: center; border-left: 5px solid transparent; font-size: 0.95rem; }
        .nav-link:hover, .nav-link.active { color: white !important; background: #374151; border-left-color: #F59E0B; }
        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1.1rem; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; min-height: 100vh; transition: 0.3s; }
        .top-bar { background: white; padding: 15px 30px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .card { background: white; border: none; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .card-table { padding: 25px; }
        .btn-gold { background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold)); color: white; border: none; font-weight: 600; padding: 10px 20px; border-radius: 8px; }
        .btn-gold:hover { background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold)); color: white; }
        .badge-premium { padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.75rem; }
        .bg-success-subtle { background: #D1FAE5; color: #065F46; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <h4 class="fw-bold m-0 text-dark">Scheme Reports</h4>
            </div>
        </div>
        
        <!-- Summary Stats -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card card-blue">
                    <div class="h3 mb-0"><?php echo $stats['total_enrollments']; ?></div>
                    <small>Total Enrollments</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-green">
                    <div class="h3 mb-0">₹<?php echo number_format($stats['total_collection'] ?? 0, 0); ?></div>
                    <small>Total Collection</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-orange">
                    <div class="h3 mb-0"><?php echo number_format($stats['total_gold'] ?? 0, 4); ?> g</div>
                    <small>Total Gold Credited</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card card-purple">
                    <div class="h3 mb-0"><?php echo $stats['matured']; ?></div>
                    <small>Matured Schemes</small>
                </div>
            </div>
        </div>

        <!-- Monthly Table -->
        <div class="card-table">
            <table class="table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Installments</th>
                        <th>Collection (₹)</th>
                        <th>Gold Credited (g)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly as $m): ?>
                    <tr>
                        <td><?php echo date('M Y', strtotime($m['month'] . '-01')); ?></td>
                        <td><?php echo $m['total_installments']; ?></td>
                        <td>₹<?php echo number_format($m['total_amount']); ?></td>
                        <td><?php echo number_format($m['total_gold'], 4); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>