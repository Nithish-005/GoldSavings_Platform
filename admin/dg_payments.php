<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireAdmin();

$message = '';

$sql = "SELECT p.*, e.id as enrollment_id, s.scheme_name, u.username, u.full_name, u.email 
        FROM dg_payments p 
        JOIN dg_enrollments e ON p.enrollment_id = e.id 
        JOIN dg_schemes s ON e.scheme_id = s.id 
        JOIN users u ON e.user_id = u.id 
        WHERE 1=1";
$params = [];

if (!empty($_GET['status'])) {
    $sql .= " AND p.status = ?";
    $params[] = $_GET['status'];
}
if (!empty($_GET['search'])) {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $search = "%{$_GET['search']}%";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

$perPage = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;
$sql .= " ORDER BY p.created_at DESC LIMIT {$perPage} OFFSET {$offset}";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    csrf_verify();
    
    $enrollment_id = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $payment_date = filter_input(INPUT_POST, 'payment_date');
    
    if (!$enrollment_id || !$amount || !$payment_date) {
        $message = '<div class="alert alert-danger">Please fill all required fields</div>';
    } else {
        try {
            $stmt = $conn->prepare("SELECT e.*, s.total_days FROM dg_enrollments e JOIN dg_schemes s ON e.scheme_id = s.id WHERE e.id = ?");
            $stmt->execute([$enrollment_id]);
            $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$enrollment) {
                $message = '<div class="alert alert-danger">Enrollment not found</div>';
            } else {
                $gold_rate = dg_get_current_gold_rate($conn);
                $day_number = dg_calculate_day_number($enrollment['enrollment_date'], $enrollment['total_days']);
                $scheme = dg_get_scheme_by_id($conn, $enrollment['scheme_id']);
                $tier = dg_get_benefit_tier($scheme, $day_number);
                
                $gold_grams = dg_calculate_gold_grams($amount, $gold_rate);
                $benefit_grams = dg_calculate_benefit_grams($gold_grams, $tier['pct']);
                
                $order_id = 'DG-MANUAL-' . time();
                
                $stmt = $conn->prepare("INSERT INTO dg_payments (enrollment_id, user_id, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, benefit_grams, transaction_id, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'manual', 'success')");
                $stmt->execute([$enrollment_id, $enrollment['user_id'], $payment_date, $day_number, $amount, $gold_rate, $gold_grams, $tier['tier'], $tier['pct'], $benefit_grams, $order_id]);
                
                dg_update_enrollment_totals($conn, $enrollment_id);
                
                dg_log_action($conn, $_SESSION['user_id'], 'admin', 'manual_payment_added', 'dg_payments', $enrollment_id, 'Amount: Rs. ' . $amount);
                // Send payment receipt email to customer
                require_once '../includes/email.php';
                $emailService = new EmailService();
                // Fetch customer details
                $stmtUser = $conn->prepare('SELECT email, full_name FROM users WHERE id = ?');
                $stmtUser->execute([$enrollment['user_id']]);
                $customerInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);
                if ($customerInfo) {
                    // Get scheme name
                    $stmtScheme = $conn->prepare('SELECT scheme_name FROM dg_schemes WHERE id = ?');
                    $stmtScheme->execute([$enrollment['scheme_id']]);
                    $schemeRow = $stmtScheme->fetch(PDO::FETCH_ASSOC);
                    $schemeName = $schemeRow['scheme_name'] ?? 'DigiGold Scheme';
                    $emailService->sendPaymentReceived($customerInfo['email'], $customerInfo['full_name'], $order_id, $amount, $schemeName);
                }
                
                $message = '<div class="alert alert-success">Payment added successfully!</div>';
            }
} catch (PDOException $e) {
    error_log("DigiGold manual payment error: " . $e->getMessage());
    $message = '<div class="alert alert-danger">An error occurred while processing the payment. Please try again.</div>';
}
    }
}

$enrollments = dg_get_all_enrollments_admin($conn, ['status' => 'active']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Payments | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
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
    
    <div class="main-content">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <h4 class="fw-bold m-0 text-dark">DigiGold Payments</h4>
            </div>
            <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                <i class="fas fa-plus me-2"></i>Add Manual Payment
            </button>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" placeholder="Search customer..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="success" <?php echo ($_GET['status'] ?? '') === 'success' ? 'selected' : ''; ?>>Success</option>
                            <option value="pending" <?php echo ($_GET['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo ($_GET['status'] ?? '') === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover" id="paymentsTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Scheme</th>
                                <th>Day</th>
                                <th>Amount</th>
                                <th>Gold Rate</th>
                                <th>Gold Credited</th>
                                <th>Tier</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($payment['full_name'] ?? $payment['username']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($payment['email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($payment['scheme_name']); ?></td>
                                <td><?php echo $payment['day_number']; ?></td>
                                <td>₹<?php echo number_format($payment['rupee_amount']); ?></td>
                                <td>₹<?php echo number_format($payment['gold_rate_per_gram']); ?>/g</td>
                                <td><?php echo dg_format_grams($payment['gold_grams_credited']); ?></td>
                                <td><span class="dg-tier-badge dg-tier-badge-<?php echo $payment['benefit_tier']; ?>"><?php echo $payment['benefit_pct']; ?>%</span></td>
                                <td><span class="dg-status-badge dg-status-<?php echo $payment['status']; ?>"><?php echo ucfirst($payment['status']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
</div>
    </div>
</div>

<?php
    // Pagination controls for payments
    $page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
    $queryParams = $_GET;
    $queryParams['page'] = $page - 1;
    $prevLink = $page > 1 ? '?' . http_build_query($queryParams) : null;
    $queryParams['page'] = $page + 1;
    $nextLink = count($payments) == 50 ? '?' . http_build_query($queryParams) : null;
?>
<nav aria-label="Page navigation" class="my-3">
    <ul class="pagination justify-content-center">
        <?php if ($prevLink): ?>
        <li class="page-item"><a class="page-link" href="<?php echo $prevLink; ?>">Previous</a></li>
        <?php else: ?>
        <li class="page-item disabled"><span class="page-link">Previous</span></li>
        <?php endif; ?>
        <li class="page-item active"><span class="page-link"><?php echo $page; ?></span></li>
        <?php if ($nextLink): ?>
        <li class="page-item"><a class="page-link" href="<?php echo $nextLink; ?>">Next</a></li>
        <?php else: ?>
        <li class="page-item disabled"><span class="page-link">Next</span></li>
        <?php endif; ?>
    </ul>
</nav>

<div class="modal fade" id="addPaymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <?php echo csrf_input(); ?>
                    <div class="modal-header">
                        <h5 class="modal-title">Add Manual Payment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Enrollment *</label>
                            <select class="form-select" name="enrollment_id" required>
                                <option value="">Select Enrollment</option>
                                <?php foreach ($enrollments as $e): ?>
                                <option value="<?php echo $e['id']; ?>">
                                    <?php echo htmlspecialchars(($e['full_name'] ?? $e['username']) . ' - ' . $e['scheme_name'] . ' - Rs. ' . number_format($e['total_invested_inr'])); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount (Rs.) *</label>
                            <input type="number" class="form-control" name="amount" required min="100" step="1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Date *</label>
                            <input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_payment" class="btn btn-primary">Add Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#paymentsTable').DataTable({ pageLength: 25 });
        });
    </script>
</body>
</html>