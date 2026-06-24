<?php
/**
 * Clienta Digigold - Admin Dashboard Redesign
 */

// Start session first (from session_config)
require_once '../includes/session_config.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check admin auth BEFORE database connection
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header('Location: login.php');
    exit();
}

// Now load config (which includes DB connection)
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Initialize functions
$functions = new Functions($conn);

// Get admin stats
$stats = $functions->getAdminStats();

// Explicitly fetch Pending Payments to fix the display issue
$pending_stmt = $conn->prepare("SELECT COUNT(*) FROM payments WHERE status = 'pending'");
$pending_stmt->execute();
$pending_payments_count = $pending_stmt->fetchColumn();

// Get recent payments
$stmt = $conn->prepare("
    SELECT p.*, u.full_name, s.scheme_name 
    FROM payments p 
    JOIN users u ON p.customer_id = u.id 
    JOIN schemes s ON p.scheme_id = s.id 
    ORDER BY p.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_payments = $stmt->fetchAll();

// Get notifications
$notifications = $functions->getUserNotifications($_SESSION['user_id'], true, 5);

// Get gold rate
$gold_rate = $functions->getGoldRate();

// --- DYNAMIC CHART DATA FETCHING ---

// 1. Fetch dynamic data for Revenue Chart (Last 6 Months)
$rev_stmt = $conn->prepare("
    SELECT DATE_FORMAT(payment_date, '%b') as month, SUM(total_amount) as revenue
    FROM payments
    WHERE status = 'completed' 
    AND payment_date >= DATE_SUB(LAST_DAY(CURDATE()), INTERVAL 6 MONTH)
    GROUP BY YEAR(payment_date), MONTH(payment_date)
    ORDER BY YEAR(payment_date) ASC, MONTH(payment_date) ASC
");
$rev_stmt->execute();
$revenue_data = $rev_stmt->fetchAll(PDO::FETCH_ASSOC);

$rev_labels = [];
$rev_values = [];
foreach ($revenue_data as $row) {
    $rev_labels[] = $row['month'];
    $rev_values[] = $row['revenue'];
}
// Fallback if no payment data exists yet
if (empty($rev_labels)) {
    $rev_labels = [date('b')];
    $rev_values = [0];
}

// 2. Fetch dynamic data for Scheme Popularity Chart
$scheme_stmt = $conn->prepare("
    SELECT s.scheme_name, COUNT(cs.id) as user_count
    FROM customer_schemes cs
    JOIN schemes s ON cs.scheme_id = s.id
    WHERE cs.status = 'active'
    GROUP BY s.id
    ORDER BY user_count DESC
");
$scheme_stmt->execute();
$scheme_data = $scheme_stmt->fetchAll(PDO::FETCH_ASSOC);

$sch_labels = [];
$sch_values = [];
foreach ($scheme_data as $row) {
    $sch_labels[] = $row['scheme_name'];
    $sch_values[] = $row['user_count'];
}
// Fallback if no active schemes exist yet
if (empty($sch_labels)) {
    $sch_labels = ['No Active Data'];
    $sch_values = [1]; // Tiny dummy value so doughnut renders
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Clienta Digigold</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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

        /* Enforce high visibility for numbers */
        .currency, .number-display, .stat-value {
            font-family: 'Inter', system-ui, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand {
            font-family: 'Playfair Display', serif;
        }

        /* Sidebar Styling */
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

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
            transition: 0.3s;
        }

        /* Top Bar */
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

        /* Stat Cards */
        .stat-card {
            border-radius: 20px;
            padding: 25px;
            color: white;
            border: none;
            transition: 0.3s;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.1); }
        
        .card-red { background: linear-gradient(135deg, #881337 0%, #be123c 100%); }
        .card-gold { background: linear-gradient(135deg, #B4941F 0%, #d4af37 100%); }
        .card-purple { background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%); }
        .card-slate { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); }

        .stat-icon {
            font-size: 1.8rem;
            margin-bottom: 15px;
            opacity: 0.8;
            background: rgba(255,255,255,0.2);
            width: 50px; height: 50px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 12px;
        }

        .stat-value { font-size: 1.8rem; margin-bottom: 5px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; opacity: 0.9; font-weight: 600; }

        .card-table {
            background: white;
            border-radius: 20px;
            border: none;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .table thead th {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
            padding: 15px 25px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.7rem;
            color: #64748B;
        }

        .table td { padding: 15px 25px; vertical-align: middle; }

        .badge-premium {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.7rem;
            text-transform: uppercase;
        }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 8px 20px;
            border: none;
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-light d-lg-none me-3" onclick="document.getElementById('sidebar').classList.toggle('active')">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="fw-bold m-0 d-none d-md-block">Dashboard Overview</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <div class="small fw-bold"><?php echo $_SESSION['full_name']; ?></div>
                    <div class="small text-muted" style="font-size: 0.7rem; text-transform: uppercase;">Admin Access</div>
                </div>
                <button class="btn btn-white shadow-sm rounded-circle p-2 border">
                    <i class="fas fa-bell text-warning"></i>
                </button>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-red shadow-sm">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-value number-display"><?php echo number_format($stats['total_customers'] ?? 0); ?></div>
                    <div class="stat-label">Total Customers</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-gold shadow-sm">
                    <div class="stat-icon"><i class="fas fa-gem"></i></div>
                    <div class="stat-value number-display"><?php echo number_format($stats['active_schemes'] ?? 0); ?></div>
                    <div class="stat-label">Active Schemes</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-purple shadow-sm">
                    <div class="stat-icon"><i class="fas fa-coins"></i></div>
                    <div class="stat-value number-display">₹<?php echo number_format($stats['monthly_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Monthly Revenue</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-slate shadow-sm">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-value number-display"><?php echo number_format($pending_payments_count); ?></div>
                    <div class="stat-label">Pending Payments</div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card card-table h-100 p-4">
                    <h5 class="fw-bold mb-4">Revenue Growth (Last 6 Months)</h5>
                    <div style="height: 300px;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-table h-100 p-4 text-center">
                    <h5 class="fw-bold mb-4 text-start">Scheme Popularity</h5>
                    <div style="height: 250px;">
                        <canvas id="schemeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-table border-0 shadow-sm">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0">Recent Transactions</h5>
                <a href="payments.php" class="btn btn-gold btn-sm px-4">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Amount (₹)</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody class="currency">
                        <?php foreach ($recent_payments as $payment): ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($payment['full_name']); ?></td>
                            <td class="text-muted small"><?php echo htmlspecialchars($payment['scheme_name']); ?></td>
                            <td class="fw-bold">₹<?php echo number_format($payment['amount'], 2); ?></td>
                            <td>
                                <?php if($payment['status'] == 'completed'): ?>
                                    <span class="badge-premium bg-success-subtle text-success">Completed</span>
                                <?php else: ?>
                                    <span class="badge-premium bg-warning-subtle text-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?php echo date('d M, Y', strtotime($payment['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($recent_payments)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No recent transactions found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Import the dynamic PHP data mapped directly into JavaScript arrays
            const dynamicRevLabels = <?php echo json_encode($rev_labels); ?>;
            const dynamicRevData = <?php echo json_encode($rev_values); ?>;
            
            const dynamicSchLabels = <?php echo json_encode($sch_labels); ?>;
            const dynamicSchData = <?php echo json_encode($sch_values); ?>;

            // Generate an extended color palette dynamically to ensure all schemes have a color
            const colors = ['#881337', '#B4941F', '#94A3B8', '#f59e0b', '#1e40af', '#10b981', '#3b82f6', '#8b5cf6'];
            const dynamicSchColors = dynamicSchLabels.map((_, i) => colors[i % colors.length]);

            // Revenue Chart initialization with DB logic
            const revCtx = document.getElementById('revenueChart').getContext('2d');
            new Chart(revCtx, {
                type: 'line',
                data: {
                    labels: dynamicRevLabels,
                    datasets: [{
                        label: 'Collections (₹)',
                        data: dynamicRevData,
                        borderColor: '#881337',
                        backgroundColor: 'rgba(136, 19, 55, 0.05)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 3
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '₹' + context.parsed.y.toLocaleString('en-IN');
                                }
                            }
                        }
                    },
                    scales: {
                        y: { 
                            beginAtZero: true, 
                            grid: { color: '#f1f5f9' },
                            ticks: {
                                callback: function(value) {
                                    if(value >= 1000) return '₹' + (value/1000) + 'k';
                                    return '₹' + value;
                                }
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Scheme Chart initialization with DB logic
            const schCtx = document.getElementById('schemeChart').getContext('2d');
            new Chart(schCtx, {
                type: 'doughnut',
                data: {
                    labels: dynamicSchLabels,
                    datasets: [{
                        data: dynamicSchData,
                        backgroundColor: dynamicSchColors,
                        borderWidth: 0
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { 
                            position: 'bottom', 
                            labels: { boxWidth: 12, padding: 20 } 
                        } 
                    },
                    cutout: '70%'
                }
            });
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>