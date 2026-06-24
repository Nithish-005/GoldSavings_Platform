<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';

Session::requireAdmin();

$message = '';
$stats = get_scheme_stats($conn);

// Handle status update
if (isset($_GET['approve']) || isset($_GET['reject'])) {
    $id = (int)($_GET['approve'] ?? $_GET['reject']);
    $status = isset($_GET['approve']) ? 'approved' : 'rejected';
    
    $stmt = $conn->prepare("UPDATE scheme_redemptions SET status = ?, processed_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    if ($status === 'approved') {
        $stmt = $conn->prepare("SELECT * FROM scheme_redemptions WHERE id = ?");
        $stmt->execute([$id]);
        $redemption = $stmt->fetch();
        
        if ($redemption) {
            $stmt = $conn->prepare("UPDATE users SET scheme_gold_balance = scheme_gold_balance - ? WHERE id = ?");
            $stmt->execute([$redemption['total_gold_with_benefit'], $redemption['user_id']]);
        }
    }
    
    header('Location: scheme_redemptions.php');
    exit;
}

$redemptions = $conn->query("
    SELECT sr.*, gs.scheme_name, u.full_name, u.phone, u.email 
    FROM scheme_redemptions sr
    JOIN user_scheme_enrollments ue ON sr.enrollment_id = ue.id
    JOIN gold_schemes gs ON ue.scheme_id = gs.id
    JOIN users u ON sr.user_id = u.id
    ORDER BY sr.request_date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redemptions | Admin</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary-red: #881337; --primary-gold: #B4941F; --sidebar-bg: #1F2937; --sidebar-active: #374151; --accent-orange: #F59E0B; --sidebar-width: 280px; }
        body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; color: #1E293B; }
        .currency, .number-display, .stat-value { font-weight: 700; }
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
        .badge-premium { padding: 6px 12px; border-radius: 8px; font-weight: 700; font-size: 0.7rem; text-transform: uppercase; }
        .btn-gold { background: var(--primary-gold); color: white; font-weight: 700; border-radius: 10px; padding: 10px 20px; border: none; }
        .form-control, .form-select { border: 2px solid #F1F5F9; border-radius: 10px; padding: 10px 15px; }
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
                <h4 class="fw-bold m-0 text-dark">Redemption Requests</h4>
            </div>
        </div>

        <?php echo $message; ?>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-blue">
                    <div class="stat-value number-display"><?php echo $stats['total_schemes']; ?></div>
                    <div class="stat-label">Total Schemes</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-green">
                    <div class="stat-value number-display"><?php echo $stats['total_enrollments']; ?></div>
                    <div class="stat-label">Total Enrollments</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-orange">
                    <div class="stat-value currency">₹<?php echo number_format($stats['total_collection'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Collection</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card-purple">
                    <div class="stat-value number-display"><?php echo number_format($stats['total_gold'] ?? 0, 4); ?> g</div>
                    <div class="stat-label">Total Gold</div>
                </div>
            </div>
        </div>

        <!-- Redemptions Table -->
        <?php if (empty($redemptions)): ?>
        <div class="card-table">
            <div class="card-body text-center py-5">
                <i class="fas fa-exchange-alt text-muted" style="font-size:3rem;"></i>
                <h5 class="mt-3 text-muted">No redemption requests</h5>
                <p class="text-muted small">Redemption requests will appear here once customers request them.</p>
            </div>
        </div>
        <?php else: ?>
        <div class="card-table">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Gold (g)</th>
                            <th>Benefit (g)</th>
                            <th>Total Gold</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="currency">
                        <?php foreach ($redemptions as $r): ?>
                        <tr>
                            <td>#<?php echo $r['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($r['full_name']); ?></strong><br>
                                <small class="text-muted"><?php echo $r['phone']; ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($r['scheme_name']); ?></td>
                            <td class="text-warning"><?php echo format_grams($r['total_gold_grams']); ?></td>
                            <td class="text-success"><?php echo format_grams($r['benefit_gold_grams']); ?></td>
                            <td class="text-primary"><?php echo format_grams($r['total_gold_with_benefit']); ?></td>
                            <td><span class="badge-premium bg-secondary-subtle"><?php echo ucfirst($r['redemption_type']); ?></span></td>
                            <td><?php echo date('d M Y', strtotime($r['request_date'])); ?></td>
                            <td>
                                <span class="badge-premium bg-<?php echo $r['status'] == 'pending' ? 'warning' : ($r['status'] == 'approved' ? 'success' : 'danger'); ?>-subtle text-<?php echo $r['status'] == 'pending' ? 'warning' : ($r['status'] == 'approved' ? 'success' : 'danger'); ?>"><?php echo ucfirst($r['status']); ?></span>
                            </td>
                            <td>
                                <?php if ($r['status'] == 'pending'): ?>
                                <a href="?approve=<?php echo $r['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-check"></i></a>
                                <a href="?reject=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></a>
                                <?php elseif ($r['status'] == 'approved'): ?>
                                <span class="badge-premium bg-success-subtle text-success"><i class="fas fa-check-circle"></i> Approved</span>
                                <?php else: ?>
                                <span class="badge-premium bg-danger-subtle text-danger"><i class="fas fa-times-circle"></i> Rejected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>