<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

Session::requireAdmin();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    csrf_verify();
    
    $invId = (int) $_POST['investment_id'];
    $newStatus = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE gold_investments SET payment_status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newStatus, $invId]);
    
    if ($newStatus === 'completed') {
        // Get investment details
        $stmt = $conn->prepare("SELECT * FROM gold_investments WHERE id = ?");
        $stmt->execute([$invId]);
        $inv = $stmt->fetch();
        
        if ($inv) {
            // Update user gold balance
            $upd = $conn->prepare("UPDATE users SET gold_balance = gold_balance + ?, total_invested = total_invested + ? WHERE id = ?");
            $upd->execute([$inv['gold_grams_credited'], $inv['rupee_amount'], $inv['user_id']]);
        }
    }
    
    $success = "Investment status updated successfully!";
}

// Get all investments
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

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
    <title>DigiGold Investments | Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
        }
        body { background: #f8f9fa; }
        .sidebar { width: 260px; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000; }
        .sidebar-brand { font-size: 1.3rem; font-weight: 700; color: white; }
        .sidebar-brand span { color: var(--primary-gold); }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); padding: 12px 20px; border-radius: 8px; margin: 2px 8px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(180, 148, 31, 0.2); color: white; }
        .sidebar .nav-link i { width: 25px; }
        .main-content { margin-left: 260px; padding: 20px; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table-card { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0"><i class="fas fa-coins me-2 text-warning"></i>DigiGold Investments</h4>
            <a href="settings.php" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-cog"></i>
            </a>
        </div>
        
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-muted small">Total Investments</div>
                    <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-muted small">Completed</div>
                    <h3 class="mb-0 text-success"><?php echo $stats['completed']; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-muted small">Pending</div>
                    <h3 class="mb-0 text-warning"><?php echo $stats['pending']; ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="text-muted small">Total Amount</div>
                    <h3 class="mb-0">₹<?php echo number_format($stats['total_amount'] ?? 0, 2); ?></h3>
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
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>