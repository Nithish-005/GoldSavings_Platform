<?php
/**
 * Clienta Digigold - Payment Tracking
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Initialize functions
$functions = new Functions($conn);

// Check admin access
Session::requireAdmin();

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'update_status' && isset($_GET['id'])) {
        $payment_id = $_GET['id'];
        $status = $_POST['status'];
        $transaction_reference = $_POST['transaction_reference'] ?? '';
        
        try {
            // FIX: Removed `notes` and `updated_at` as they likely don't exist in the DB schema
            $stmt = $conn->prepare("UPDATE payments SET status = ?, transaction_reference = ? WHERE id = ?");
            $stmt->execute([$status, $transaction_reference, $payment_id]);
            
            if ($status == 'completed') {
                $payment_stmt = $conn->prepare("SELECT customer_scheme_id FROM payments WHERE id = ?");
                $payment_stmt->execute([$payment_id]);
                $p_data = $payment_stmt->fetch();
                
                if ($p_data) {
                    $cs_id = $p_data['customer_scheme_id'];
                    // Update scheme progress (removed updated_at to prevent potential DB errors)
                    $conn->prepare("UPDATE customer_schemes SET paid_months = paid_months + 1, next_payment_date = DATE_ADD(next_payment_date, INTERVAL 1 MONTH) WHERE id = ?")->execute([$cs_id]);
                    // Update gold credit
                    $conn->prepare("UPDATE customer_schemes cs JOIN schemes s ON cs.scheme_id = s.id SET cs.total_gold_accumulated = cs.total_gold_accumulated + s.gold_per_month WHERE cs.id = ?")->execute([$cs_id]);
                }
            }
            $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Transaction status updated successfully!</div>';
        } catch(PDOException $e) { 
            // FIX: Added actual error message rendering to help debug if it fails again
            $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Update error occurred: ' . htmlspecialchars($e->getMessage()) . '</div>'; 
        }
    } elseif ($action == 'add_payment') {
        $customer_id = $_POST['customer_id'];
        $scheme_id = $_POST['scheme_id'];
        $amount = $_POST['amount'];
        
        // FIX: Added default fallback values using ?? to prevent undefined array key warnings
        $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $payment_method = $_POST['payment_method'] ?? 'cash';
        $transaction_reference = $_POST['transaction_reference'] ?? '';
        $payment_status = $_POST['status'] ?? 'completed'; // Default to completed for admin manual entries
        
        $scheme_stmt = $conn->prepare("SELECT id FROM customer_schemes WHERE customer_id = ? AND scheme_id = ? AND status = 'active'");
        $scheme_stmt->execute([$customer_id, $scheme_id]);
        $cs = $scheme_stmt->fetch();
        
        if ($cs) {
            try {
                $tid = Functions::generateTransactionId();
                $gst = $amount * 0.03;
                $stmt = $conn->prepare("INSERT INTO payments (transaction_id, customer_id, scheme_id, customer_scheme_id, amount, payment_date, due_date, payment_method, transaction_reference, status, late_fee, gst_amount, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                // FIX: Use the sanitized variables instead of direct $_POST calls
                $stmt->execute([$tid, $customer_id, $scheme_id, $cs['id'], $amount, $payment_date, $payment_date, $payment_method, $transaction_reference, $payment_status, 0, $gst, $amount + $gst]);
                
                if ($payment_status == 'completed') {
                    $conn->prepare("UPDATE customer_schemes SET paid_months = paid_months + 1, next_payment_date = DATE_ADD(next_payment_date, INTERVAL 1 MONTH) WHERE id = ?")->execute([$cs['id']]);
                }
                $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Payment recorded successfully!</div>';
            } catch(PDOException $e) { 
                $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Error recording payment: ' . htmlspecialchars($e->getMessage()) . '</div>'; 
            }
        } else { $message = '<div class="alert alert-warning border-0 shadow-sm rounded-4">Customer is not active in this scheme.</div>'; }
    }
}

// Build Query Logic
$status_filter = $_GET['status'] ?? 'all';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT p.*, u.full_name, u.phone, s.scheme_name, s.scheme_code FROM payments p JOIN users u ON p.customer_id = u.id JOIN schemes s ON p.scheme_id = s.id WHERE 1=1";
$params = [];

if ($status_filter != 'all') { $sql .= " AND p.status = ?"; $params[] = $status_filter; }
if ($start_date) { $sql .= " AND p.payment_date >= ?"; $params[] = $start_date; }
if ($end_date) { $sql .= " AND p.payment_date <= ?"; $params[] = $end_date; }
if ($search) { $sql .= " AND (u.full_name LIKE ? OR u.phone LIKE ? OR p.transaction_id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Statistics
$stats = $conn->query("SELECT COUNT(*) as total_payments, SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END) as total_revenue, SUM(CASE WHEN status = 'pending' AND due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_payments, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_payments FROM payments")->fetch();

// Dropdown data
$customers = $conn->query("SELECT id, full_name, phone FROM users WHERE user_type = 'customer' AND status = 'active'")->fetchAll();
$schemes = $conn->query("SELECT id, scheme_name FROM schemes WHERE status = 'active'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Tracking | CLIENTA DIGIGOLD</title>
    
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
            --sidebar-active: #374151;
            --accent-orange: #F59E0B;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1E293B;
            overflow-x: hidden;
        }

        .currency, .number-display, .table td, .stat-value {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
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

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1.1rem; }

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
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.1); }
        .card-red { background: linear-gradient(135deg, #881337 0%, #be123c 100%); }
        .card-green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .card-blue { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); }
        .card-yellow { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }

        .stat-value { font-size: 1.6rem; font-weight: 700; margin-bottom: 2px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.9; }

        /* Action Buttons Group */
        .action-btn-group {
            display: flex;
            gap: 0;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            overflow: hidden;
            width: fit-content;
            margin-left: auto;
        }
        .action-btn {
            background: white;
            border: none;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            border-right: 1px solid #E2E8F0;
            text-decoration: none;
        }
        .action-btn:last-child { border-right: none; }
        .action-btn:hover { background-color: #F8FAFC; }
        .btn-edit { color: #2563EB; }
        .btn-view { color: #0891B2; }

        /* Table Design */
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table thead th {
            background-color: #F8FAFC;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            color: #64748B;
            border-bottom: 2px solid #E2E8F0;
            padding: 15px;
        }
        .table tbody td { padding: 15px; vertical-align: middle; }

        .badge-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.65rem;
            text-transform: uppercase;
            display: inline-block;
        }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 20px;
            border: none;
            transition: 0.3s;
        }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: translateY(-1px); }

        .form-control, .form-select {
            border: 2px solid #F1F5F9;
            border-radius: 10px;
            padding: 10px 15px;
            font-size: 0.9rem;
        }
        .form-control:focus { border-color: var(--primary-gold); box-shadow: none; }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <h4 class="fw-bold m-0 text-dark">Payment Tracking</h4>
            </div>
            <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                <i class="fas fa-plus me-2"></i>Record New Payment
            </button>
        </div>

        <?php echo $message; ?>

        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue">
                    <div class="stat-value number-display"><?php echo number_format($stats['total_payments']); ?></div>
                    <div class="stat-label">Transactions</div>
                    <i class="fas fa-list-ul position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-green">
                    <div class="stat-value currency">₹<?php echo number_format($stats['total_revenue'] ?? 0, 0); ?></div>
                    <div class="stat-label">Collections</div>
                    <i class="fas fa-vault position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-yellow">
                    <div class="stat-value number-display"><?php echo $stats['pending_payments']; ?></div>
                    <div class="stat-label">Pending Approval</div>
                    <i class="fas fa-hourglass-half position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-red">
                    <div class="stat-value number-display"><?php echo $stats['overdue_payments']; ?></div>
                    <div class="stat-label">Overdue Alerts</div>
                    <i class="fas fa-triangle-exclamation position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
        </div>

        <div class="card card-premium shadow-sm">
            <div class="card-header-premium">
                <span>Filter Transaction Registry</span>
            </div>
            <div class="p-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label text-muted small uppercase">Status</label>
                        <select class="form-select" name="status">
                            <option value="all">All Records</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Verified</option>
                            <option value="failed" <?php echo $status_filter == 'failed' ? 'selected' : ''; ?>>Reverted</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label text-muted small uppercase">From Date</label>
                        <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label text-muted small uppercase">To Date</label>
                        <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-muted small uppercase">Search</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0 ps-0" name="search" placeholder="Customer name or transaction ID..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-dark w-100 fw-bold">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card card-premium shadow-sm">
            <div class="card-header-premium">
                <span>Transaction History Ledger</span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>TXN ID</th>
                                <th>Customer Profile</th>
                                <th>Plan Linked</th>
                                <th>Amount</th>
                                <th>Paid Date</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="currency">
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td class="fw-bold text-primary small number-display"><?php echo htmlspecialchars($payment['transaction_id']); ?></td>
                                <td>
                                    <div class="fw-bold text-dark small"><?php echo htmlspecialchars($payment['full_name']); ?></div>
                                    <div class="text-muted extra-small" style="font-size: 0.75rem"><?php echo htmlspecialchars($payment['phone']); ?></div>
                                </td>
                                <td class="small fw-bold text-dark"><?php echo htmlspecialchars($payment['scheme_name']); ?></td>
                                <td class="fw-bold">₹<?php echo number_format($payment['total_amount'], 2); ?></td>
                                <td class="small text-muted"><?php echo date('d M, Y', strtotime($payment['payment_date'])); ?></td>
                                <td>
                                    <?php if($payment['status'] == 'completed'): ?>
                                        <span class="badge-status bg-success-subtle text-success border border-success">Verified</span>
                                    <?php elseif($payment['status'] == 'pending'): ?>
                                        <span class="badge-status bg-warning-subtle text-warning border border-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge-status bg-danger-subtle text-danger border border-danger">Reverted</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="action-btn-group">
                                        <button class="action-btn btn-edit" onclick='updatePaymentStatus(<?php echo json_encode($payment); ?>)' title="Audit Record">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="payment_receipt.php?id=<?php echo $payment['id']; ?>" class="action-btn btn-view" target="_blank" title="Receipt">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($payments)): ?>
                                <tr><td colspan="7" class="text-center py-5 text-muted">No transactions found matching your selection.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addPaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" action="payments.php?action=add_payment">
                    <input type="hidden" name="status" value="completed">
                    
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Record Manual Payment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Customer Account *</label>
                                <select class="form-select border-2 fw-bold" name="customer_id" required>
                                    <option value="">Select Account...</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['full_name']); ?> (<?php echo $c['phone']; ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Linked Scheme *</label>
                                <select class="form-select border-2 fw-bold" name="scheme_id" required>
                                    <option value="">Select Plan...</option>
                                    <?php foreach ($schemes as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['scheme_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Installment (₹) *</label>
                                <input type="number" class="form-control" name="amount" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Payment Method</label>
                                <select class="form-select" name="payment_method">
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI</option>
                                    <option value="bank">Bank Transfer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Transaction Reference / Reference #</label>
                                <input type="text" class="form-control" name="transaction_reference" placeholder="UTR Number, Receipt # etc.">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold px-5">Verify & Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" id="updateStatusForm">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Payment Audit Audit</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label text-muted small uppercase">Verification Status</label>
                            <select class="form-select border-2 fw-bold" name="status" id="status_update" required>
                                <option value="pending">Pending Review</option>
                                <option value="completed">Verified (Approve & Credit Gold)</option>
                                <option value="failed">Rejected (Flag Record)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small uppercase">Transaction Reference</label>
                            <input type="text" class="form-control border-2" name="transaction_reference" id="transaction_reference_update">
                        </div>
                        <div class="p-3 bg-light rounded-3 small text-muted">
                            <i class="fas fa-info-circle me-2"></i>Marking a payment as "Verified" will automatically update the customer's scheme progress and gold accumulation.
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Discard</button>
                        <button type="submit" class="btn btn-gold px-5">Apply Changes</button>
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
            document.getElementById('updateStatusForm').action = `payments.php?action=update_status&id=${payment.id}`;
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }

        function toggleSidebar() { 
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('active'); 
        }
    </script>
</body>
</html>