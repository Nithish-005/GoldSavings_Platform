<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireAdmin();

$report = $_GET['report'] ?? 'summary';

$summary = [];
$enrollments = dg_get_all_enrollments_admin($conn, []);

$summary['total_enrollments'] = count($enrollments);
$summary['active'] = count(array_filter($enrollments, function($e) { return $e['status'] === 'active'; }));
$summary['matured'] = count(array_filter($enrollments, function($e) { return $e['status'] === 'matured'; }));
$summary['redeemed'] = count(array_filter($enrollments, function($e) { return in_array($e['status'], ['redeemed', 'early_exit']); }));

$total_invested = array_sum(array_column($enrollments, 'total_invested_inr'));
$total_gold = array_sum(array_column($enrollments, 'total_gold_grams'));

$summary['total_invested'] = $total_invested;
$summary['total_gold'] = $total_gold;

$stmt = $conn->query("SELECT COUNT(*) as cnt, SUM(rupee_amount) as amount FROM dg_payments WHERE status = 'success'");
$payment_summary = $stmt->fetch(PDO::FETCH_ASSOC);
$summary['total_payments'] = $payment_summary['cnt'];
$summary['total_payment_amount'] = $payment_summary['amount'] ?? 0;

$stmt = $conn->query("SELECT CURDATE() + INTERVAL 30 DAY as upcoming");
$upcoming = $stmt->fetch(PDO::FETCH_ASSOC);
$summary['upcoming_maturities'] = count(array_filter($enrollments, function($e) use ($upcoming) {
    return $e['status'] === 'active' && strtotime($e['maturity_date']) <= strtotime($upcoming['upcoming']);
}));

if ($_GET['export'] ?? '' === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="digigold_report_' . date('Ymd') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Customer', 'Scheme', 'Enrolled', 'Maturity', 'Invested', 'Gold', 'Status']);
    
    foreach ($enrollments as $e) {
        fputcsv($output, [
            $e['full_name'] ?? $e['username'],
            $e['scheme_name'],
            $e['enrollment_date'],
            $e['maturity_date'],
            $e['total_invested_inr'],
            $e['total_gold_grams'],
            $e['status']
        ]);
    }
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Reports | CLIENTA DIGIGOLD</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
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

        body {
            font-family: 'Inter', sans-serif;
            color: #1E293B;
            background-color: #F8FAFC;
            overflow-x: hidden;
        }

        .currency, .number-display, .stat-value {
            font-family: 'Inter', system-ui, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand {
            font-family: 'Playfair Display', serif;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: #1F2937;
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
            transition: 0.3s;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 25px 20px;
            background: #111827;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-brand {
            font-size: 1rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            white-space: nowrap;
        }
        .sidebar-brand span { color: var(--primary-gold); }

        .sidebar-nav { padding-top: 10px; }

        .nav-link {
            color: #D1D5DB !important;
            padding: 15px 25px;
            font-weight: 500;
            transition: 0.2s;
            display: flex;
            align-items: center;
            border-left: 5px solid transparent;
            font-size: 0.95rem;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: #374151;
            border-left-color: #F59E0B;
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1.1rem; }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
            transition: 0.3s;
        }

        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .card-table {
            padding: 25px;
        }

        .btn-gold {
            background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold));
            color: white;
            border: none;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
        }
        .btn-gold:hover {
            background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold));
            color: white;
        }

        .stat-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        .stat-box h3 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .badge-premium {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        .bg-success-subtle { background: #D1FAE5; color: #065F46; }
        .bg-warning-subtle { background: #FEF3C7; color: #92400E; }
        .bg-info-subtle { background: #DBEAFE; color: #1E40AF; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <h4 class="fw-bold m-0 text-dark">DigiGold Reports</h4>
            </div>
            <a href="?export=csv" class="btn btn-gold">
                <i class="fas fa-download me-2"></i>Export CSV
            </a>
        </div>

        <!-- Stats Row 1 -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-box text-center">
                    <h3 class="text-primary"><?php echo $summary['total_enrollments']; ?></h3>
                    <p class="text-muted mb-0">Total Enrollments</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-box text-center">
                    <h3 class="text-success">₹<?php echo number_format($summary['total_invested']); ?></h3>
                    <p class="text-muted mb-0">Total Invested</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-box text-center">
                    <h3 class="text-warning"><?php echo dg_format_grams($summary['total_gold']); ?>g</h3>
                    <p class="text-muted mb-0">Total Gold</p>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-box text-center">
                    <h3><?php echo $summary['total_payments']; ?></h3>
                    <p class="text-muted mb-0">Total Payments</p>
                </div>
            </div>
        </div>

        <!-- Stats Row 2 -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-box">
                    <small class="text-muted d-block">Active</small>
                    <h4 class="text-success mb-0"><?php echo $summary['active']; ?></h4>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-box">
                    <small class="text-muted d-block">Matured</small>
                    <h4 class="text-warning mb-0"><?php echo $summary['matured']; ?></h4>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-box">
                    <small class="text-muted d-block">Redeemed</small>
                    <h4 class="text-info mb-0"><?php echo $summary['redeemed']; ?></h4>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-box">
                    <small class="text-muted d-block">Upcoming Maturities (30d)</small>
                    <h4 class="text-danger mb-0"><?php echo $summary['upcoming_maturities']; ?></h4>
                </div>
            </div>
        </div>

        <!-- Recent Enrollments Table -->
        <div class="card card-table">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0">Recent Enrollments</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr class="text-uppercase small text-muted">
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Enrolled</th>
                            <th>Invested</th>
                            <th>Gold</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($enrollments, 0, 20) as $e): ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($e['full_name'] ?? $e['username']); ?></td>
                            <td><?php echo htmlspecialchars($e['scheme_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($e['enrollment_date'])); ?></td>
                            <td>₹<?php echo number_format($e['total_invested_inr']); ?></td>
                            <td><?php echo dg_format_grams($e['total_gold_grams']); ?></td>
                            <td>
                                <?php if($e['status'] === 'active'): ?>
                                    <span class="badge-premium bg-success-subtle">Active</span>
                                <?php elseif($e['status'] === 'matured'): ?>
                                    <span class="badge-premium bg-warning-subtle">Matured</span>
                                <?php else: ?>
                                    <span class="badge-premium bg-info-subtle"><?php echo ucfirst($e['status']); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>