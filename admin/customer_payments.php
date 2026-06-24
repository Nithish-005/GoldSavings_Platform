<?php
/**
 * Clienta Digigold - Customer Payment History Redesign
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Check if customer ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: customers.php');
    exit();
}

$customer_id = $_GET['id'];

// Initialize functions
$functions = new Functions($conn);

// Get customer details
$stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ? AND user_type = 'customer'");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: customers.php');
    exit();
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Build SQL query (Preserved from previous logic)
$sql = "SELECT p.*, s.scheme_name, s.scheme_code 
        FROM payments p 
        JOIN schemes s ON p.scheme_id = s.id 
        WHERE p.customer_id = ?";

$params = [$customer_id];

if ($status_filter != 'all') {
    $sql .= " AND p.status = ?";
    $params[] = $status_filter;
}

if ($start_date) {
    $sql .= " AND p.payment_date >= ?";
    $params[] = $start_date;
}

if ($end_date) {
    $sql .= " AND p.payment_date <= ?";
    $params[] = $end_date;
}

$sql .= " ORDER BY p.payment_date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Get payment statistics for this specific customer
$stats_sql = "SELECT 
                COUNT(*) as total_payments,
                SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as total_paid,
                SUM(CASE WHEN status = 'pending' THEN total_amount ELSE 0 END) as total_pending,
                SUM(CASE WHEN status = 'pending' AND due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_payments
              FROM payments WHERE customer_id = ?";

$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->execute([$customer_id]);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Ledger | <?php echo htmlspecialchars($customer['full_name']); ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --sidebar-bg: #242E3D;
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

        /* Number High Visibility */
        .currency, .number-display, .table td, .stat-value {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

        /* Sidebar Styling (Locked per image_711a68.png) */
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
            background: var(--sidebar-active);
            border-left-color: var(--accent-orange);
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1rem; }

        /* Main Content */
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
            height: 100%;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .card-red { background: linear-gradient(135deg, #881337 0%, #be123c 100%); }
        .card-green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .card-blue { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); }
        .card-yellow { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }

        .stat-value { font-size: 1.6rem; font-weight: 700; margin-bottom: 2px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.9; }

        /* Action Buttons Group (per image_71a24b.png) */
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
        .btn-view { color: #0891B2; }
        .action-btn:hover { background-color: #F8FAFC; }

        /* Table & Card UI */
        .card-premium {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
        }
        .table thead th {
            background-color: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
            padding: 15px 20px;
            font-weight: 600;
            font-size: 0.8rem;
            color: #475569;
            text-transform: uppercase;
        }
        .table td { padding: 15px 20px; vertical-align: middle; font-size: 0.9rem; }

        .badge-premium {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.7rem;
            text-transform: uppercase;
        }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 20px;
            border: none;
        }

        .form-control, .form-select {
            border: 2px solid #F1F5F9;
            border-radius: 10px;
            padding: 10px 15px;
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
                <a href="customer_details.php?id=<?php echo $customer_id; ?>" class="btn btn-light border btn-sm me-3 px-3">
                    <i class="fas fa-arrow-left me-2"></i>Back to Profile
                </a>
                <h4 class="fw-bold m-0 text-dark">Payment Ledger: <?php echo htmlspecialchars($customer['full_name']); ?></h4>
            </div>
            <a href="payments.php?action=add_payment&customer_id=<?php echo $customer_id; ?>" class="btn btn-gold shadow-sm">
                <i class="fas fa-plus me-2"></i>Add Record
            </a>
        </div>

        <?php if (isset($message)) echo $message; ?>

        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-green shadow-sm">
                    <div class="stat-value currency">₹<?php echo number_format($stats['total_paid'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Amount Paid</div>
                    <i class="fas fa-vault position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue shadow-sm">
                    <div class="stat-value currency">₹<?php echo number_format($stats['total_pending'] ?? 0, 0); ?></div>
                    <div class="stat-label">Pending Dues</div>
                    <i class="fas fa-hourglass-half position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-yellow shadow-sm">
                    <div class="stat-value number-display"><?php echo $stats['overdue_payments']; ?></div>
                    <div class="stat-label">Overdue Alerts</div>
                    <i class="fas fa-triangle-exclamation position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-red shadow-sm">
                    <div class="stat-value number-display"><?php echo $stats['total_payments']; ?></div>
                    <div class="stat-label">Total Transactions</div>
                    <i class="fas fa-list-ul position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
        </div>

        <div class="card p-3 mb-4 bg-white border shadow-sm rounded-4">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="id" value="<?php echo $customer_id; ?>">
                <div class="col-md-3">
                    <select class="form-select border-0 bg-light fw-bold" name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Status: All</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Verified</option>
                        <option value="failed" <?php echo $status_filter == 'failed' ? 'selected' : ''; ?>>Failed</option>
                    </select>
                </div>
                <div class="col-md-3"><input type="date" class="form-control border-0 bg-light small" name="start_date" value="<?php echo $start_date; ?>"></div>
                <div class="col-md-3"><input type="date" class="form-control border-0 bg-light small" name="end_date" value="<?php echo $end_date; ?>"></div>
                <div class="col-md-3"><button type="submit" class="btn btn-dark w-100 fw-bold rounded-3">Filter Ledger</button></div>
            </form>
        </div>

        <div class="card-premium shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>TXN ID</th>
                            <th>Scheme Linked</th>
                            <th>Amount (₹)</th>
                            <th>Payment Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="currency">
                        <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td class="small fw-bold text-muted number-display"><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                            <td class="small fw-bold text-dark"><?php echo htmlspecialchars($payment['scheme_name']); ?></td>
                            <td class="fw-bold">₹<?php echo number_format($payment['total_amount'], 2); ?></td>
                            <td class="small text-muted"><?php echo date('d M, Y', strtotime($payment['payment_date'])); ?></td>
                            <td class="small text-muted">
                                <?php echo date('d M, Y', strtotime($payment['due_date'])); ?>
                                <?php if ($payment['status'] == 'pending' && strtotime($payment['due_date']) < time()): ?>
                                    <span class="text-danger d-block smaller fw-bold mt-1"><i class="fas fa-exclamation-circle me-1"></i>OVERDUE</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($payment['status'] == 'completed'): ?>
                                    <span class="badge-premium bg-success-subtle text-success">Verified</span>
                                <?php elseif($payment['status'] == 'pending'): ?>
                                    <span class="badge-premium bg-warning-subtle text-warning">Pending</span>
                                <?php else: ?>
                                    <span class="badge-premium bg-danger-subtle text-danger">Reverted</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="action-btn-group">
                                    <button class="action-btn btn-edit" onclick='updatePaymentStatus(<?php echo json_encode($payment); ?>)' title="Update">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="payment_receipt.php?id=<?php echo $payment['id']; ?>" class="action-btn btn-view" target="_blank" title="Receipt">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted small">No transactions found in this period.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <form method="POST" id="updateStatusForm">
                    <div class="modal-header bg-dark text-white border-0 p-4">
                        <h5 class="modal-title fw-bold">Verification Control</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <label class="form-label fw-bold small text-muted">Verification Status</label>
                        <select class="form-select border-2 p-3 fw-bold rounded-3 mb-3" name="status" id="status_update" required>
                            <option value="pending">Pending Audit</option>
                            <option value="completed">Verified (Release Credit)</option>
                            <option value="failed">Rejected (Flag Record)</option>
                        </select>
                        <label class="form-label small fw-bold">Transaction Reference</label>
                        <input type="text" class="form-control border-2 mb-3" name="transaction_reference" id="transaction_reference_update">
                        <label class="form-label small fw-bold">Audit Notes</label>
                        <textarea class="form-control border-2" name="notes" id="notes" rows="3"></textarea>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dark px-5">Apply Audit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updatePaymentStatus(payment) {
            document.getElementById('status_update').value = payment.status;
            document.getElementById('transaction_reference_update').value = payment.transaction_reference || '';
            document.getElementById('notes').value = payment.notes || '';
            document.getElementById('updateStatusForm').action = `payments.php?action=update_status&id=${payment.id}`;
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }
    </script>
</body>
</html>