<?php
/**
 * Clienta Digigold - Scheme Detailed View Redesign
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Initialize functions
$functions = new Functions($conn);

// Check admin access
Session::requireAdmin();

// Check if scheme ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: schemes.php');
    exit();
}

$scheme_id = $_GET['id'];

// Get scheme details with analytics
$stmt = $conn->prepare("
    SELECT s.*, 
           (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.scheme_id = s.id AND cs.status = 'active') as active_customers,
           (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.scheme_id = s.id AND cs.status = 'completed') as completed_customers,
           (SELECT COUNT(*) FROM customer_schemes cs WHERE cs.scheme_id = s.id) as total_customers,
           (SELECT SUM(cs.monthly_amount) FROM customer_schemes cs WHERE cs.scheme_id = s.id AND cs.status = 'active') as monthly_revenue,
           (SELECT SUM(p.amount) FROM payments p WHERE p.scheme_id = s.id AND p.status = 'completed') as total_revenue,
           u.full_name as created_by_name
    FROM schemes s 
    LEFT JOIN users u ON s.created_by = u.id
    WHERE s.id = ?
");
$stmt->execute([$scheme_id]);
$scheme = $stmt->fetch();

if (!$scheme) {
    header('Location: schemes.php');
    exit();
}

// Get enrolled customers for this scheme
$customers_stmt = $conn->prepare("
    SELECT cs.*, 
           u.full_name, u.phone, u.email,
           (SELECT COUNT(*) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as payments_made,
           (SELECT MAX(p.payment_date) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as last_payment_date
    FROM customer_schemes cs
    JOIN users u ON cs.customer_id = u.id
    WHERE cs.scheme_id = ?
    ORDER BY cs.enrollment_date DESC
");
$customers_stmt->execute([$scheme_id]);
$enrolled_customers = $customers_stmt->fetchAll();

// Get recent payments for this scheme
$payments_stmt = $conn->prepare("
    SELECT p.*, u.full_name, u.phone
    FROM payments p
    JOIN users u ON p.customer_id = u.id
    WHERE p.scheme_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 10
");
$payments_stmt->execute([$scheme_id]);
$recent_payments = $payments_stmt->fetchAll();

$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_scheme_status'])) {
    try {
        $update_stmt = $conn->prepare("UPDATE schemes SET status = ?, updated_at = NOW() WHERE id = ?");
        $update_stmt->execute([$_POST['status'], $scheme_id]);
        $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Status updated successfully.</div>';
        $stmt->execute([$scheme_id]);
        $scheme = $stmt->fetch();
    } catch(PDOException $e) { $message = '<div class="alert alert-danger">Error updating status.</div>'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheme Analysis | CLIENTA DIGIGOLD</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --sidebar-bg: #1F2937;
            --sidebar-active: #313D4F;
            --accent-orange: #F59E0B;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1E293B;
            overflow-x: hidden;
        }

        /* Number visibility font fix */
        .currency, .number-display, .table td, .stat-value {
            font-family: 'Inter', system-ui, sans-serif !important;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

        /* Sidebar Styling */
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
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-brand {
            font-size: 1rem; /* Smaller font as requested */
            font-weight: 700;
            color: white;
            text-decoration: none;
            text-transform: uppercase;
            white-space: nowrap;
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
            background: var(--sidebar-active);
            border-left-color: var(--accent-orange);
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1rem; }

        /* Main Content Area */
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

        /* Stat Cards */
        .stat-card {
            border-radius: 20px;
            padding: 25px;
            color: white;
            border: none;
            transition: 0.3s;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .card-red { background: linear-gradient(135deg, #881337 0%, #be123c 100%); }
        .card-gold { background: linear-gradient(135deg, #B4941F 0%, #d4af37 100%); }
        .card-purple { background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%); }
        .card-blue { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); }

        .stat-icon {
            font-size: 1.5rem;
            margin-bottom: 15px;
            opacity: 0.8;
            background: rgba(255,255,255,0.2);
            width: 45px; height: 45px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 10px;
        }

        .stat-value { font-size: 1.6rem; font-weight: 700; margin-bottom: 2px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.9; }

        /* Detail Section Card */
        .card-premium {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            overflow: hidden;
        }
        .card-header-premium {
            background-color: #F8FAFC;
            padding: 15px 25px;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }

        .info-label { color: #64748B; font-weight: 600; font-size: 0.85rem; padding-bottom: 10px; }
        .info-value { color: #0F172A; font-weight: 700; font-size: 1rem; padding-bottom: 10px; }

        /* Action Buttons Group */
        .action-btn-group {
            display: flex;
            gap: 0;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            overflow: hidden;
            width: fit-content;
        }
        .action-btn {
            background: white;
            border: none;
            padding: 5px 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            border-right: 1px solid #E2E8F0;
            text-decoration: none;
        }
        .action-btn:last-child { border-right: none; }
        .btn-edit { color: #2563EB; }
        .btn-archive { color: #DC2626; }
        .btn-view { color: #0891B2; }
        .action-btn:hover { background-color: #F8FAFC; }

        /* Dropdown styling */
        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.12);
            border-radius: 12px;
            padding: 10px;
        }
        .dropdown-item {
            border-radius: 8px;
            padding: 10px 15px;
            font-size: 0.88rem;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        .dropdown-item i { width: 20px; margin-right: 12px; }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 20px;
            border: none;
        }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: scale(1.02); }

        .badge-status { padding: 5px 12px; border-radius: 20px; font-weight: 700; font-size: 0.7rem; text-transform: uppercase; }
        .bg-active { background-color: #166534; color: white; }
        .bg-inactive { background-color: #F59E0B; color: white; }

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
                <a href="schemes.php" class="btn btn-light border btn-sm me-3 px-3"><i class="fas fa-arrow-left me-2"></i>Back</a>
                <h4 class="fw-bold m-0 text-dark">Scheme Intelligence</h4>
            </div>
            <div class="dropdown">
                <button class="btn btn-gold dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0">
                    <li>
                        <a class="dropdown-item" href="schemes.php?action=edit&id=<?php echo $scheme_id; ?>">
                            <i class="fas fa-edit text-primary"></i> Edit Plan Config
                        </a>
                    </li>
                    <li>
                        <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#changeStatusModal">
                            <i class="fas fa-exchange-alt text-warning"></i> Change Status
                        </button>
                    </li>
                    <li>
                        <a class="dropdown-item" href="reports.php?type=scheme&id=<?php echo $scheme_id; ?>">
                            <i class="fas fa-file-pdf text-info"></i> Export Analytics
                        </a>
                    </li>
                    <li><hr class="dropdown-divider opacity-50"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="schemes.php?action=delete&id=<?php echo $scheme_id; ?>" 
                           onclick="return confirm('Archive this scheme? Registry will be hidden.')">
                            <i class="fas fa-archive"></i> Archive Scheme
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-red shadow-sm">
                    <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                    <div class="stat-value number-display"><?php echo $scheme['active_customers']; ?></div>
                    <div class="stat-label">Active Users</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-gold shadow-sm">
                    <div class="stat-icon"><i class="fas fa-indian-rupee-sign"></i></div>
                    <div class="stat-value number-display">₹<?php echo number_format($scheme['monthly_revenue'] ?? 0, 0); ?></div>
                    <div class="stat-label">Projected Monthly</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-purple shadow-sm">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value number-display">₹<?php echo number_format($scheme['total_revenue'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Collection</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue shadow-sm">
                    <div class="stat-icon"><i class="fas fa-flag-checkered"></i></div>
                    <div class="stat-value number-display"><?php echo $scheme['completed_customers']; ?></div>
                    <div class="stat-label">Total Matured</div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card-premium h-100 shadow-sm">
                    <div class="card-header-premium">Plan Configuration</div>
                    <div class="p-4">
                        <div class="mb-4 text-center">
                            <h2 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($scheme['scheme_name']); ?></h2>
                            <span class="badge-status bg-active mt-2"><?php echo htmlspecialchars($scheme['scheme_code']); ?></span>
                        </div>
                        <div class="row border-top pt-4">
                            <div class="col-6 info-label">Investment Amount</div>
                            <div class="col-6 info-value currency text-end">₹<?php echo number_format($scheme['monthly_amount'], 2); ?></div>
                            <div class="col-6 info-label">Plan Tenure</div>
                            <div class="col-6 info-value text-end"><?php echo $scheme['tenure_months']; ?> Months</div>
                            <div class="col-6 info-label">Weight Credit (Monthly)</div>
                            <div class="col-6 info-value text-end"><?php echo number_format($scheme['gold_per_month'], 3); ?>g</div>
                            <div class="col-6 info-label">Plan Status</div>
                            <div class="col-6 text-end">
                                <span class="badge-status <?php echo $scheme['status'] == 'active' ? 'bg-active' : 'bg-inactive'; ?>">
                                    <?php echo ucfirst($scheme['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card-premium shadow-sm">
                    <div class="card-header-premium d-flex justify-content-between align-items-center">
                        <span>Customer Registry</span>
                        <span class="badge bg-white text-dark border small"><?php echo count($enrolled_customers); ?> Enrolled</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Progress</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enrolled_customers as $c): 
                                    $progress = ($c['paid_months'] / $c['tenure_months']) * 100;
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark small"><?php echo htmlspecialchars($c['full_name']); ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?php echo htmlspecialchars($c['phone']); ?></div>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 6px; border-radius: 10px;">
                                            <div class="progress-bar" style="width: <?php echo $progress; ?>%; background: var(--primary-gold);"></div>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.7rem;"><?php echo $c['paid_months']; ?>/<?php echo $c['tenure_months']; ?> Mos</div>
                                    </td>
                                    <td class="text-end">
                                        <div class="action-btn-group">
                                            <a href="customer_details.php?id=<?php echo $c['customer_id']; ?>&action=edit" class="action-btn edit"><i class="fas fa-edit"></i></a>
                                            <a href="#" class="action-btn archive" onclick="return confirm('Suspend user enrollment?')"><i class="fas fa-trash-alt"></i></a>
                                            <a href="customer_details.php?id=<?php echo $c['customer_id']; ?>" class="action-btn view"><i class="fas fa-eye"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($enrolled_customers)): ?>
                                    <tr><td colspan="3" class="text-center py-5 text-muted small">No active enrollments.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="changeStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <form method="POST">
                    <div class="modal-header bg-dark text-white border-0 p-4">
                        <h5 class="modal-title fw-bold"><i class="fas fa-exchange-alt me-2"></i>Change Scheme Status</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <label class="form-label fw-bold small text-muted text-uppercase">New Status</label>
                        <select class="form-select border-2 p-3 fw-bold rounded-3" name="status">
                            <option value="active" <?php echo $scheme['status'] == 'active' ? 'selected' : ''; ?>>Active (Visible)</option>
                            <option value="inactive" <?php echo $scheme['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                            <option value="archived" <?php echo $scheme['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
                        </select>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_scheme_status" class="btn btn-dark px-5">Apply Change</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>