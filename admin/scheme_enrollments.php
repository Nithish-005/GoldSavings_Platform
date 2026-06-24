<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';

Session::requireAdmin();

$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT ue.*, gs.scheme_name, u.full_name, u.phone, u.email 
        FROM user_scheme_enrollments ue
        JOIN gold_schemes gs ON ue.scheme_id = gs.id
        JOIN users u ON ue.user_id = u.id
        WHERE 1=1";

$params = [];
if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
    $params = array_fill(0, 3, "%$search%");
}
if ($statusFilter) {
    $sql .= " AND ue.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY ue.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$enrollments = $stmt->fetchAll();

$stats = get_scheme_stats($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheme Enrollments | Admin</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --sidebar-bg: #1F2937; --sidebar-active: #374151; --accent-orange: #F59E0B; --sidebar-width: 280px; }
        body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; color: #1E293B; }
        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }
        .sidebar { width: var(--sidebar-width); background: var(--sidebar-bg); color: white; position: fixed; top: 0; left: 0; height: 100vh; z-index: 1100; box-shadow: 4px 0 15px rgba(0,0,0,0.1); }
        .sidebar-header { padding: 25px 20px; background: #111827; text-align: center; }
        .sidebar-brand { font-size: 1rem; font-weight: 700; color: white; text-decoration: none; text-transform: uppercase; }
        .sidebar-brand span { color: var(--primary-gold); }
        .nav-link { color: #D1D5DB !important; padding: 15px 25px; font-weight: 500; transition: 0.2s; display: flex; align-items: center; border-left: 5px solid transparent; }
        .nav-link:hover, .nav-link.active { color: white !important; background: var(--sidebar-active); border-left-color: var(--accent-orange); }
        .nav-link i { margin-right: 15px; width: 24px; text-align: center; }
        .main-content { margin-left: var(--sidebar-width); padding: 30px; min-height: 100vh; }
        .top-bar { background: white; padding: 15px 30px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .stat-card { border-radius: 20px; padding: 25px; color: white; }
        .card-blue { background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); }
        .card-green { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .card-orange { background: linear-gradient(135deg, #d97706 0%, #fbbf24 100%); }
        .card-purple { background: linear-gradient(135deg, #7c3aed 0%, #a78bfa 100%); }
        .stat-value { font-size: 1.8rem; margin-bottom: 5px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; opacity: 0.9; font-weight: 600; }
        .card-table { background: white; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
        .table thead th { background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: 15px 25px; font-weight: 700; text-transform: uppercase; font-size: 0.7rem; color: #64748B; }
        .table td { padding: 15px 25px; vertical-align: middle; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 700; border-radius: 10px; padding: 10px 20px; border: none; }
        .btn-gold:hover { background: #9a7d1a; color: white; }
        @media (max-width: 992px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none" onclick="toggleSidebar()"><i class="fas fa-bars fa-lg"></i></button>
                <h4 class="fw-bold m-0 text-dark">Scheme Enrollments</h4>
            </div>
            <a href="scheme_add_installment.php" class="btn btn-gold btn-sm">
                <i class="fas fa-plus me-2"></i>Add Manual Installment
            </a>
        </div>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue">
                    <div class="stat-value number-display"><?php echo $stats['active_enrollments']; ?></div>
                    <div class="stat-label">Active</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-purple">
                    <div class="stat-value number-display"><?php echo $stats['matured']; ?></div>
                    <div class="stat-label">Matured</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-orange">
                    <div class="stat-value number-display"><?php echo $stats['redeemed']; ?></div>
                    <div class="stat-label">Redeemed</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-green">
                    <div class="stat-value currency">₹<?php echo number_format($stats['total_collection'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Collection</div>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="card-table mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search customer..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="matured" <?php echo $statusFilter === 'matured' ? 'selected' : ''; ?>>Matured</option>
                            <option value="redeemed" <?php echo $statusFilter === 'redeemed' ? 'selected' : ''; ?>>Redeemed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-gold w-100"><i class="fas fa-search"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Enrollments Table -->
        <div class="card-table">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Start Date</th>
                            <th>Monthly</th>
                            <th>Total Paid</th>
                            <th>Gold</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="currency">
                        <?php foreach ($enrollments as $en): 
                            $benefit = calculate_benefit_gold($conn, $en['id']);
                        ?>
                        <tr>
                            <td>#<?php echo $en['id']; ?></td>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($en['full_name']); ?></div>
                                <small class="text-muted"><?php echo $en['phone']; ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($en['scheme_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($en['enrollment_date'])); ?></td>
                            <td>₹<?php echo number_format($en['monthly_amount']); ?></td>
                            <td>₹<?php echo number_format($en['total_paid_inr']); ?></td>
                            <td class="text-warning"><?php echo format_grams($benefit['base_grams']); ?></td>
                            <td><span class="badge-premium bg-<?php echo $en['status'] == 'active' ? 'success' : ($en['status'] == 'matured' ? 'purple' : 'secondary'); ?>-subtle text-<?php echo $en['status'] == 'active' ? 'success' : ($en['status'] == 'matured' ? 'purple' : 'secondary'); ?>"><?php echo ucfirst($en['status']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $en['id']; ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Detail Modal -->
                        <div class="modal fade" id="viewModal<?php echo $en['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header" style="background: linear-gradient(135deg, #881337, #B4941F); color: white;">
                                        <h5 class="modal-title">Enrollment #<?php echo $en['id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>Customer</h6>
                                                <p><?php echo htmlspecialchars($en['full_name']); ?><br><?php echo $en['phone']; ?><br><?php echo $en['email']; ?></p>
                                                <h6>Scheme</h6>
                                                <p><?php echo htmlspecialchars($en['scheme_name']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6>Dates</h6>
                                                <p>Start: <?php echo date('d M Y', strtotime($en['enrollment_date'])); ?><br>Maturity: <?php echo date('d M Y', strtotime($en['maturity_date'])); ?></p>
                                                <h6>Totals</h6>
                                                <p>Paid: ₹<?php echo number_format($en['total_paid_inr']); ?><br>Gold: <?php echo format_grams($benefit['total_grams']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>