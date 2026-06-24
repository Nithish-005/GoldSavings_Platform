<?php
/**
 * Clienta Digigold - Reports & Analytics
 * Integrated Analytics Dashboard per image_72776a.png
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Initialize functions
$functions = new Functions($conn);

// Check admin access
Session::requireAdmin();

// Handle report generation logic
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $format = $_POST['format'];
    
    switch($report_type) {
        case 'customer':
            $title = "Customer Report";
            $sql = "SELECT u.full_name, u.email, u.phone, u.city, u.status, COUNT(DISTINCT cs.id) as total_schemes, SUM(p.amount) as total_investment FROM users u LEFT JOIN customer_schemes cs ON u.id = cs.customer_id AND cs.status = 'active' LEFT JOIN payments p ON u.id = p.customer_id AND p.status = 'completed' WHERE u.user_type = 'customer' GROUP BY u.id ORDER BY u.created_at DESC";
            break;
        case 'scheme':
            $title = "Scheme Performance Report";
            $sql = "SELECT s.scheme_name, s.scheme_type, s.monthly_amount, COUNT(DISTINCT cs.customer_id) as total_customers, SUM(cs.monthly_amount) as monthly_revenue FROM schemes s LEFT JOIN customer_schemes cs ON s.id = cs.scheme_id GROUP BY s.id ORDER BY s.created_at DESC";
            break;
        case 'financial':
            $title = "Financial Summary Report";
            $sql = "SELECT DATE_FORMAT(p.payment_date, '%Y-%m') as month, COUNT(*) as total_payments, SUM(p.amount) as total_revenue FROM payments p WHERE p.payment_date BETWEEN ? AND ? GROUP BY month ORDER BY month DESC";
            break;
        case 'payment':
            $title = "Payment Collection Report";
            $sql = "SELECT p.payment_date, COUNT(*) as total_payments, SUM(p.amount) as total_amount FROM payments p WHERE p.payment_date BETWEEN ? AND ? GROUP BY p.payment_date ORDER BY p.payment_date DESC";
            break;
        case 'gold':
            $title = "Gold Inventory Report";
            $sql = "SELECT s.scheme_name, SUM(cs.total_gold_accumulated) as total_gold, COUNT(cs.id) as active_customers FROM customer_schemes cs JOIN schemes s ON cs.scheme_id = s.id WHERE cs.status = 'active' GROUP BY cs.scheme_id ORDER BY total_gold DESC";
            break;
    }
    
    try {
        if (in_array($report_type, ['financial', 'payment'])) {
            $stmt = $conn->prepare($sql);
            $stmt->execute([$start_date, $end_date]);
        } else {
            $stmt = $conn->query($sql);
        }
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $report_name = $title . " - " . date('Y-m-d');
        $params_json = json_encode(['type' => $report_type, 'start' => $start_date, 'end' => $end_date]);
        $save_stmt = $conn->prepare("INSERT INTO reports (report_type, report_name, generated_by, parameters) VALUES (?, ?, ?, ?)");
        $save_stmt->execute([$report_type, $report_name, $_SESSION['user_id'], $params_json]);
        
    } catch(PDOException $e) {
        $error = "Generation Error: " . $e->getMessage();
    }
}

// Get recent reports
$reports_stmt = $conn->prepare("SELECT r.*, u.full_name FROM reports r LEFT JOIN users u ON r.generated_by = u.id ORDER BY r.generated_at DESC LIMIT 10");
$reports_stmt->execute();
$recent_reports = $reports_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Intelligence | CLIENTA DIGIGOLD</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --sidebar-bg: #242E3D;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1E293B;
            overflow-x: hidden;
        }

        /* Number high-visibility font */
        .currency, .number-display, .table td, .stat-value {
            font-family: 'Inter', system-ui, sans-serif !important;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

        /* Sidebar Styling (Strict per image_711a68.png) */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
        }

        .sidebar-header {
            padding: 25px 20px;
            background: #111827;
            text-align: center;
        }

        .sidebar-brand {
            font-size: 1.3rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            text-transform: uppercase;
        }
        .sidebar-brand span { color: var(--primary-gold); }

        .nav-link {
            color: #D1D5DB !important;
            padding: 15px 25px;
            font-weight: 500;
            transition: 0.2s;
            display: flex;
            align-items: center;
            border-left: 5px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: #313D4F;
            border-left-color: #F59E0B;
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1rem; }

        /* Content Area */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
        }

        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Card Styling */
        .card-premium {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
            margin-bottom: 25px;
        }

        .card-header-premium {
            background-color: #F8FAFC;
            padding: 18px 25px;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }

        /* Table Action Buttons (image_71a24b.png style) */
        .action-btn-group {
            display: flex;
            gap: 0;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            overflow: hidden;
            width: fit-content;
            margin-left: auto;
        }

        .action-btn {
            background: white;
            border: none;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            border-right: 1px solid #E2E8F0;
            text-decoration: none;
        }
        .action-btn:last-child { border-right: none; }
        .btn-blue { color: #2563EB; }
        .btn-cyan { color: #0891B2; }
        .btn-red { color: #DC2626; }
        .action-btn:hover { background-color: #F8FAFC; }

        .form-label { font-weight: 600; font-size: 0.85rem; color: #475569; }
        .form-control, .form-select {
            border: 2px solid #F1F5F9;
            border-radius: 10px;
            padding: 10px 15px;
            font-size: 0.9rem;
        }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 12px;
            padding: 12px 24px;
            border: none;
            transition: 0.3s;
        }
        .btn-gold:hover { background: #9a7d1a; color: white; }

        /* Chart Canvas Constraints */
        .chart-box { height: 260px; position: relative; }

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
                <a href="index.php" class="btn btn-light border btn-sm me-3 px-3">
                    <i class="fas fa-arrow-left me-2"></i>Back
                </a>
                <h4 class="fw-bold m-0">Business Intelligence</h4>
            </div>
            <span class="badge bg-light text-dark border px-3 py-2 number-display"><?php echo date('l, F j, Y'); ?></span>
        </div>

        <div class="card-premium p-4 shadow-sm">
            <h5 class="fw-bold mb-4 text-dark"><i class="fas fa-chart-pie me-2 text-primary"></i>Analytics Dashboard</h5>
            <div class="row g-4">
                <div class="col-lg-6">
                    <h6 class="fw-bold small text-muted text-center mb-3">Monthly Revenue</h6>
                    <div class="chart-box"><canvas id="revenueChart"></canvas></div>
                </div>
                <div class="col-lg-6">
                    <h6 class="fw-bold small text-muted text-center mb-3">Scheme Distribution</h6>
                    <div class="chart-box"><canvas id="schemeDistributionChart"></canvas></div>
                </div>
                <div class="col-lg-6">
                    <h6 class="fw-bold small text-muted text-center mb-3">Payment Status</h6>
                    <div class="chart-box"><canvas id="paymentStatusChart"></canvas></div>
                </div>
                <div class="col-lg-6">
                    <h6 class="fw-bold small text-muted text-center mb-3">Customer Growth</h6>
                    <div class="chart-box"><canvas id="customerGrowthChart"></canvas></div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="card card-premium shadow-sm h-100">
                    <div class="card-header-premium">Generation Tools</div>
                    <div class="p-4">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Report Category</label>
                                <select class="form-select" name="report_type" required>
                                    <option value="customer">Customer Registry</option>
                                    <option value="scheme">Scheme Performance</option>
                                    <option value="financial">Revenue Summary</option>
                                    <option value="payment">Collections Log</option>
                                    <option value="gold">Gold Inventory</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Period</label>
                                <div class="row g-2">
                                    <div class="col-6"><input type="date" class="form-control" name="start_date" value="<?php echo date('Y-m-01'); ?>" required></div>
                                    <div class="col-6"><input type="date" class="form-control" name="end_date" value="<?php echo date('Y-m-d'); ?>" required></div>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">File Format</label>
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="format" value="pdf" id="pdf" checked>
                                        <label class="form-check-label small fw-bold" for="pdf">PDF</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="format" value="excel" id="excel">
                                        <label class="form-check-label small fw-bold" for="excel">EXCEL</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" name="generate_report" class="btn btn-gold w-100">
                                <i class="fas fa-file-invoice me-2"></i>Generate Report
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card card-premium shadow-sm h-100">
                    <div class="card-header-premium">Recent Activity Log</div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Report Name</th>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_reports as $report): ?>
                                <tr>
                                    <td class="fw-bold text-dark small"><?php echo htmlspecialchars($report['report_name']); ?></td>
                                    <td class="number-display small text-muted"><?php echo date('d M, H:i', strtotime($report['generated_at'])); ?></td>
                                    <td><span class="badge bg-light text-dark border px-2"><?php echo ucfirst($report['report_type']); ?></span></td>
                                    <td class="text-end">
                                        <div class="action-btn-group">
                                            <a href="#" class="action-btn btn-blue" title="Download"><i class="fas fa-download"></i></a>
                                            <a href="#" class="action-btn btn-cyan" title="View"><i class="fas fa-eye"></i></a>
                                            <a href="#" class="action-btn btn-red" title="Delete"><i class="fas fa-trash-alt"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($data) && !empty($data)): ?>
        <div class="card card-premium shadow-sm border-0 bg-white p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0 text-primary"><?php echo $title; ?> Preview</h5>
                <button class="btn btn-dark btn-sm px-4" onclick="window.print()"><i class="fas fa-print me-2"></i>Print Ledger</button>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped border-light-subtle small">
                    <thead class="bg-light">
                        <tr>
                            <?php foreach (array_keys($data[0]) as $column): ?>
                                <th class="py-3"><?php echo strtoupper(str_replace('_', ' ', $column)); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="number-display">
                        <?php foreach ($data as $row): ?>
                        <tr>
                            <?php foreach ($row as $col => $value): ?>
                                <td class="py-3">
                                    <?php 
                                        if (is_numeric($value) && (strpos($col, 'amount') !== false || strpos($col, 'revenue') !== false || strpos($col, 'investment') !== false)) {
                                            echo '₹' . number_format($value, 2);
                                        } else {
                                            echo htmlspecialchars($value);
                                        }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Monthly Revenue Chart (Red Line with Area)
            new Chart(document.getElementById('revenueChart'), {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Revenue (₹)',
                        data: [320000, 350000, 380000, 420000, 450000, 480000],
                        borderColor: '#DC2626',
                        backgroundColor: 'rgba(220, 38, 38, 0.05)',
                        fill: true, tension: 0.1, pointBackgroundColor: '#DC2626', borderWidth: 2
                    }]
                },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });

            // 2. Scheme Distribution (Brand Doughnut)
            new Chart(document.getElementById('schemeDistributionChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Monthly Gold', 'Quarterly Gold', 'Custom Plans', 'Silver'],
                    datasets: [{
                        data: [45, 25, 20, 10],
                        backgroundColor: ['#DC2626', '#F59E0B', '#FCD34D', '#6B7280'],
                        borderWidth: 2
                    }]
                },
                options: { maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
            });

            // 3. Payment Status (Colored Bar)
            new Chart(document.getElementById('paymentStatusChart'), {
                type: 'bar',
                data: {
                    labels: ['Completed', 'Pending', 'Failed', 'Overdue'],
                    datasets: [{
                        data: [120, 45, 8, 12],
                        backgroundColor: ['#10B981', '#F59E0B', '#EF4444', '#DC2626'],
                        borderRadius: 5
                    }]
                },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
            });

            // 4. Customer Growth (Smooth Blue Line)
            new Chart(document.getElementById('customerGrowthChart'), {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'New Customers',
                        data: [15, 22, 18, 25, 30, 35],
                        borderColor: '#3B82F6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        fill: true, tension: 0.4, pointRadius: 4, borderWidth: 2
                    }]
                },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>