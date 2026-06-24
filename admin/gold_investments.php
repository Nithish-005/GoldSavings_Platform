<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

Session::requireAdmin();

$action = $_GET['action'] ?? '';
$message = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    csrf_verify();
    
    $invId = (int) $_POST['investment_id'];
    $newStatus = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE gold_investments SET payment_status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newStatus, $invId]);
    
    if ($newStatus === 'completed') {
        $stmt = $conn->prepare("SELECT * FROM gold_investments WHERE id = ?");
        $stmt->execute([$invId]);
        $inv = $stmt->fetch();
        
        if ($inv) {
            $upd = $conn->prepare("UPDATE users SET gold_balance = gold_balance + ?, total_invested = total_invested + ? WHERE id = ?");
            $upd->execute([$inv['gold_grams_credited'], $inv['rupee_amount'], $inv['user_id']]);
        }
    }
    
    $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Investment status updated successfully!</div>';
}

// Handle add investment
if ($action == 'add_investment') {
    $customer_id = $_POST['customer_id'];
    $rupee_amount = $_POST['rupee_amount'];
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $transaction_reference = $_POST['transaction_reference'] ?? '';
    $payment_status = $_POST['status'] ?? 'completed';
    
    // Get gold rate
    $rate_stmt = $conn->query("SELECT gold_22k FROM gold_rates ORDER BY effective_date DESC LIMIT 1");
    $rate_row = $rate_stmt->fetch(PDO::FETCH_ASSOC);
    $gold_rate = $rate_row['gold_22k'] ?? 5000;
    $gold_grams = $rupee_amount / $gold_rate;
    
    try {
        $order_id = 'INV-' . strtoupper(uniqid());
        $stmt = $conn->prepare("INSERT INTO gold_investments (user_id, rupee_amount, gold_rate_per_gram, gold_grams_credited, payment_status, payment_order_id, payment_ref, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$customer_id, $rupee_amount, $gold_rate, $gold_grams, $payment_status, $order_id, $transaction_reference]);
        
        if ($payment_status == 'completed') {
            $upd = $conn->prepare("UPDATE users SET gold_balance = gold_balance + ?, total_invested = total_invested + ? WHERE id = ?");
            $upd->execute([$gold_grams, $rupee_amount, $customer_id]);
        }
        
        $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Investment recorded successfully! Order ID: ' . $order_id . '</div>';
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Get all investments
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Customer list for modal
$customers = $conn->query("SELECT id, full_name, phone FROM users WHERE user_type = 'customer' AND status = 'active' ORDER BY full_name")->fetchAll();

$sql = "SELECT gi.*, u.username, u.full_name, u.phone, u.email 
        FROM gold_investments gi 
        JOIN users u ON gi.user_id = u.id 
        WHERE 1=1";

$params = [];

if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR gi.payment_order_id LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_fill(0, 4, $searchTerm);
}

if ($statusFilter) {
    $sql .= " AND gi.payment_status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY gi.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$investments = $stmt->fetchAll();

// Get stats
$stmt = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN payment_status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN payment_status = 'completed' THEN rupee_amount ELSE 0 END) as total_amount,
        SUM(CASE WHEN payment_status = 'completed' THEN gold_grams_credited ELSE 0 END) as total_gold
    FROM gold_investments
");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investments | CLIENTA DIGIGOLD</title>
    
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
body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; color: #1E293B; overflow-x: hidden; }
        .currency, .number-display, .table td, .stat-value { font-family: 'Inter', system-ui, -apple-system, sans-serif !important; font-weight: 700; }
        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }
        .sidebar { width: var(--sidebar-width); background: var(--sidebar-bg); color: white; position: fixed; top: 0; left: 0; height: 100vh; z-index: 1100; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 25px 20px; background: #111827; text-align: center; }
        .sidebar-brand { font-size: 1rem; font-weight: 700; color: white; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; }
        .sidebar-brand span { color: var(--primary-gold); }
        .nav-link { color: #D1D5DB !important; padding: 15px 25px; font-weight: 500; transition: 0.2s; display: flex; align-items: center; border-left: 5px solid transparent; }
        .nav-link:hover, .nav-link.active { color: white !important; background: var(--sidebar-active); border-left-color: var(--accent-orange); }
        .nav-link i { margin-right: 15px; width: 24px; text-align: center; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; min-height: 100vh; }
        .top-bar { background: white; padding: 15px 30px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .stat-card { border-radius: 20px; padding: 25px; color: white; border: none; transition: 0.3s; height: 100%; position: relative; overflow: hidden; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.1); }
        .card-blue { background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); }
        .card-green { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .card-orange { background: linear-gradient(135deg, #d97706 0%, #fbbf24 100%); }
        .card-purple { background: linear-gradient(135deg, #7c3aed 0%, #a78bfa 100%); }
        .stat-value { font-size: 1.8rem; margin-bottom: 5px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; opacity: 0.9; font-weight: 600; }
        .card-table { background: white; border-radius: 20px; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
        .table thead th { background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 15px 25px; font-weight: 700; text-transform: uppercase; font-size: 0.7rem; color: #64748B; }
        .table td { padding: 15px 25px; vertical-align: middle; }
        .badge-premium { padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 0.7rem; text-transform: uppercase; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 700; border-radius: 10px; padding: 10px 20px; border: none; transition: 0.3s; }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: translateY(-1px); }
        .form-control, .form-select { border: 2px solid #F1F5F9; border-radius: 10px; padding: 10px 15px; font-size: 0.9rem; }
        .form-control:focus { border-color: var(--primary-gold); box-shadow: none; }
        @media (max-width: 992px) { .sidebar { transform: translateX(-100%); } .sidebar.active { transform: translateX(0); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none" onclick="toggleSidebar()"><i class="fas fa-bars fa-lg"></i></button>
                <h4 class="fw-bold m-0 text-dark">DigiGold Investments</h4>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addInvestmentModal">
                    <i class="fas fa-plus me-2"></i>Add Investment
                </button>
                <a href="settings.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-cog"></i></a>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue">
                    <div class="stat-value number-display"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-label">Total Investments</div>
                    <i class="fas fa-list-ul position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-green">
                    <div class="stat-value currency">₹<?php echo number_format($stats['total_amount'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Collections</div>
                    <i class="fas fa-vault position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-orange">
                    <div class="stat-value number-display"><?php echo number_format($stats['completed']); ?></div>
                    <div class="stat-label">Completed</div>
                    <i class="fas fa-check-circle position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-purple">
                    <div class="stat-value number-display"><?php echo number_format($stats['pending']); ?></div>
                    <div class="stat-label">Pending</div>
                    <i class="fas fa-clock position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="table-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email, order ID..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo $statusFilter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-gold w-100"><i class="fas fa-search"></i></button>
                    </div>
                    <div class="col-md-3 text-end">
                        <a href="?export=csv" class="btn btn-success"><i class="fas fa-download me-1"></i> Export CSV</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Investments Table -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Gold Rate</th>
                            <th>Gold Credited</th>
                            <th>Status</th>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($investments)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No investments found</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($investments as $inv): ?>
                        <tr>
                            <td>#<?php echo $inv['id']; ?></td>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($inv['full_name']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($inv['username']); ?></small>
                            </td>
                            <td class="fw-bold">₹<?php echo number_format($inv['rupee_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($inv['gold_rate_per_gram'], 2); ?>/g</td>
                            <td class="text-warning fw-bold"><?php echo number_format($inv['gold_grams_credited'], 4); ?> g</td>
                            <td>
                                <?php
                                $badges = ['completed' => 'success', 'pending' => 'warning', 'failed' => 'danger'];
                                $badge = $badges[$inv['payment_status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $badge; ?>"><?php echo ucfirst($inv['payment_status']); ?></span>
                            </td>
                            <td><small><?php echo $inv['payment_order_id'] ?? '-'; ?></small></td>
                            <td><?php echo date('d M Y', strtotime($inv['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $inv['id']; ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="investment_receipt.php?id=<?php echo $inv['id']; ?>" class="btn btn-sm btn-outline-warning" target="_blank" title="Receipt">
                                    <i class="fas fa-file-invoice"></i>
                                </a>
                                <?php if ($inv['payment_status'] === 'pending'): ?>
                                <form method="POST" class="d-inline">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="investment_id" value="<?php echo $inv['id']; ?>">
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" name="update_status" class="btn btn-sm btn-success" onclick="return confirm('Mark as completed?')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <!-- View Modal -->
                        <div class="modal fade" id="viewModal<?php echo $inv['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header" style="background: linear-gradient(135deg, #881337, #B4941F); color: white;">
                                        <h5 class="modal-title">Investment Details #<?php echo $inv['id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Customer Name</div>
                                            <div class="col-7 fw-bold"><?php echo htmlspecialchars($inv['full_name']); ?></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Email</div>
                                            <div class="col-7"><?php echo htmlspecialchars($inv['email']); ?></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Phone</div>
                                            <div class="col-7"><?php echo htmlspecialchars($inv['phone']); ?></div>
                                        </div>
                                        <hr>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Amount Paid</div>
                                            <div class="col-7 fw-bold text-success">₹<?php echo number_format($inv['rupee_amount'], 2); ?></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Gold Rate</div>
                                            <div class="col-7">₹<?php echo number_format($inv['gold_rate_per_gram'], 2); ?>/g</div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Gold Credited</div>
                                            <div class="col-7 fw-bold text-warning"><?php echo number_format($inv['gold_grams_credited'], 4); ?> g</div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Status</div>
                                            <div class="col-7"><span class="badge bg-<?php echo $badge; ?>"><?php echo ucfirst($inv['payment_status']); ?></span></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Order ID</div>
                                            <div class="col-7"><small><?php echo $inv['payment_order_id'] ?? '-'; ?></small></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-5 text-muted">Payment Ref</div>
                                            <div class="col-7"><small><?php echo $inv['payment_ref'] ?? '-'; ?></small></div>
                                        </div>
                                        <div class="row">
                                            <div class="col-5 text-muted">Date</div>
                                            <div class="col-7"><?php echo date('d M Y, h:i A', strtotime($inv['created_at'])); ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Investment Modal -->
    <div class="modal fade" id="addInvestmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4">
                <form method="POST" action="gold_investments.php?action=add_investment">
                    <input type="hidden" name="status" value="completed">
                    
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold font-playfair">Record Manual Investment</h5>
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
                                <label class="form-label">Investment Amount (₹) *</label>
                                <input type="number" class="form-control" name="rupee_amount" required placeholder="Enter amount">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Method</label>
                                <select class="form-select" name="payment_method">
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="card">Card</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Transaction Reference</label>
                                <input type="text" class="form-control" name="transaction_reference" placeholder="UTR / Receipt #">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="pendingCheck" onchange="document.querySelector('#addInvestmentModal input[name=status]').value = this.checked ? 'pending' : 'completed'">
                                    <label class="form-check-label" for="pendingCheck">Mark as Pending (don't credit gold yet)</label>
                                </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>