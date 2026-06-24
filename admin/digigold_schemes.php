<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';

Session::requireAdmin();

$message = '';

// Handle add scheme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_scheme'])) {
    try {
        $stmt = $conn->prepare("INSERT INTO gold_schemes (scheme_name, total_days, min_monthly_amount, max_monthly_amount, benefit_tier_1_pct, benefit_tier_2_pct, benefit_tier_3_pct, benefit_tier_4_pct, benefit_tier_5_pct, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            $_POST['scheme_name'],
            $_POST['total_days'],
            $_POST['min_monthly_amount'],
            $_POST['max_monthly_amount'],
            $_POST['benefit_tier_1_pct'],
            $_POST['benefit_tier_2_pct'],
            $_POST['benefit_tier_3_pct'],
            $_POST['benefit_tier_4_pct'],
            $_POST['benefit_tier_5_pct']
        ]);
        $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Scheme created successfully!</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Error: ' . $e->getMessage() . '</div>';
    }
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = $conn->prepare("UPDATE gold_schemes SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: digigold_schemes.php');
    exit;
}

// Handle edit scheme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_scheme'])) {
    try {
        $stmt = $conn->prepare("UPDATE gold_schemes SET scheme_name=?, total_days=?, min_monthly_amount=?, max_monthly_amount=?, benefit_tier_1_pct=?, benefit_tier_2_pct=?, benefit_tier_3_pct=?, benefit_tier_4_pct=?, benefit_tier_5_pct=? WHERE id=?");
        $stmt->execute([
            $_POST['scheme_name'],
            $_POST['total_days'],
            $_POST['min_monthly_amount'],
            $_POST['max_monthly_amount'],
            $_POST['benefit_tier_1_pct'],
            $_POST['benefit_tier_2_pct'],
            $_POST['benefit_tier_3_pct'],
            $_POST['benefit_tier_4_pct'],
            $_POST['benefit_tier_5_pct'],
            $_POST['scheme_id']
        ]);
        $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Scheme updated successfully!</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Error: ' . $e->getMessage() . '</div>';
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM gold_schemes WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: digigold_schemes.php');
    exit;
}

$schemes = $conn->query("SELECT * FROM gold_schemes ORDER BY id DESC")->fetchAll();
$stats = get_scheme_stats($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Schemes | Admin</title>
    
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
                <h4 class="fw-bold m-0 text-dark">DigiGold Schemes</h4>
            </div>
            <button class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addSchemeModal">
                <i class="fas fa-plus me-2"></i>Add Scheme
            </button>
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
                    <div class="stat-value currency"><?php echo $stats['total_enrollments']; ?></div>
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

        <!-- Schemes Table -->
        <div class="card-table">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Scheme Name</th>
                            <th>Duration</th>
                            <th>Min - Max Amount</th>
                            <th>Benefit Tiers</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="currency">
                        <?php foreach ($schemes as $scheme): ?>
                        <tr>
                            <td>#<?php echo $scheme['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($scheme['scheme_name']); ?></strong></td>
                            <td><?php echo $scheme['total_days']; ?> days</td>
                            <td>₹<?php echo number_format($scheme['min_monthly_amount']); ?> - ₹<?php echo number_format($scheme['max_monthly_amount']); ?></td>
                            <td>
                                <span class="badge-premium bg-success-subtle text-success"><?php echo $scheme['benefit_tier_1_pct']; ?>%</span>
                                <span class="badge-premium bg-success-subtle text-success"><?php echo $scheme['benefit_tier_2_pct']; ?>%</span>
                                <span class="badge-premium bg-success-subtle text-success"><?php echo $scheme['benefit_tier_3_pct']; ?>%</span>
                                <span class="badge-premium bg-secondary-subtle"><?php echo $scheme['benefit_tier_4_pct']; ?>%</span>
                            </td>
                            <td><span class="badge-premium bg-<?php echo $scheme['is_active'] ? 'success' : 'secondary'; ?>-subtle text-<?php echo $scheme['is_active'] ? 'success' : 'secondary'; ?>"><?php echo $scheme['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSchemeModal<?php echo $scheme['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?toggle=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-<?php echo $scheme['is_active'] ? 'warning' : 'success'; ?>">
                                    <i class="fas fa-toggle-<?php echo $scheme['is_active'] ? 'on' : 'off'; ?>"></i>
                                </a>
                                <a href="?delete=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete scheme?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Scheme Modals -->
    <?php foreach ($schemes as $scheme): ?>
    <div class="modal fade" id="editSchemeModal<?php echo $scheme['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4">
                <form method="POST">
                    <input type="hidden" name="scheme_id" value="<?php echo $scheme['id']; ?>">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold">Edit Scheme</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Scheme Name *</label>
                                <input type="text" class="form-control" name="scheme_name" required value="<?php echo htmlspecialchars($scheme['scheme_name']); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Duration (Days)</label>
                                <input type="number" class="form-control" name="total_days" value="<?php echo $scheme['total_days']; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select">
                                    <option value="1" <?php echo $scheme['is_active'] ? 'selected' : ''; ?>>Active</option>
                                    <option value="0" <?php echo !$scheme['is_active'] ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Minimum Monthly (₹)</label>
                                <input type="number" class="form-control" name="min_monthly_amount" required value="<?php echo $scheme['min_monthly_amount']; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Maximum Monthly (₹)</label>
                                <input type="number" class="form-control" name="max_monthly_amount" required value="<?php echo $scheme['max_monthly_amount']; ?>">
                            </div>
                            <div class="col-12"><hr></div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 1 % (Days 1-75)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_1_pct" value="<?php echo $scheme['benefit_tier_1_pct']; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 2 % (Days 76-150)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_2_pct" value="<?php echo $scheme['benefit_tier_2_pct']; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 3 % (Days 151-225)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_3_pct" value="<?php echo $scheme['benefit_tier_3_pct']; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 4 % (Days 226-300)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_4_pct" value="<?php echo $scheme['benefit_tier_4_pct']; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 5 % (Days 301-330)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_5_pct" value="<?php echo $scheme['benefit_tier_5_pct']; ?>">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_scheme" class="btn btn-gold px-5">Update Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Add Scheme Modal -->
    <div class="modal fade" id="addSchemeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 rounded-4">
                <form method="POST">
                    <div class="modal-header bg-light rounded-top-4">
                        <h5 class="modal-title fw-bold">Create New Scheme</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Scheme Name *</label>
                                <input type="text" class="form-control" name="scheme_name" required placeholder="e.g., Monthly Gold Plan">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Duration (Days)</label>
                                <input type="number" class="form-control" name="total_days" value="330">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" disabled><option value="1">Active</option></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Minimum Monthly (₹)</label>
                                <input type="number" class="form-control" name="min_monthly_amount" required value="1000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Maximum Monthly (₹)</label>
                                <input type="number" class="form-control" name="max_monthly_amount" required value="50000">
                            </div>
                            <div class="col-12"><hr></div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 1 % (Days 1-75)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_1_pct" value="5.00">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 2 % (Days 76-150)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_2_pct" value="3.75">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 3 % (Days 151-225)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_3_pct" value="2.00">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 4 % (Days 226-300)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_4_pct" value="0.75">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tier 5 % (Days 301-330)</label>
                                <input type="number" step="0.01" class="form-control" name="benefit_tier_5_pct" value="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_scheme" class="btn btn-gold px-5">Create Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>