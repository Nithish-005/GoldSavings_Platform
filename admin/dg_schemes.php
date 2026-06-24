<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireAdmin();

$message = '';
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

if ($action == 'delete' && isset($_GET['id'])) {
    $scheme_id = $_GET['id'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM dg_enrollments WHERE scheme_id = ? AND status = 'active'");
    $stmt->execute([$scheme_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['cnt'] > 0) {
        $message = '<div class="alert alert-warning">Cannot archive scheme with ' . $result['cnt'] . ' active customers</div>';
    } else {
        $stmt = $conn->prepare("UPDATE dg_schemes SET status = 'archived' WHERE id = ?");
        $stmt->execute([$scheme_id]);
        $message = '<div class="alert alert-success">Scheme archived successfully!</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action == 'add') {
        csrf_verify();
        
        $scheme_code = 'DG-' . strtoupper(substr(md5(time()), 0, 6));
        $scheme_name = $_POST['scheme_name'];
        $total_days = $_POST['total_days'] ?? 330;
        $min_amount = $_POST['min_amount'];
        $max_amount = $_POST['max_amount'];
        $lock_in_days = $_POST['lock_in_days'] ?? 30;
        $redemption_window_days = $_POST['redemption_window_days'] ?? 35;
        $tier1_days = $_POST['tier1_days'] ?? 75;
        $tier1_benefit_pct = $_POST['tier1_benefit_pct'] ?? 5.00;
        $tier2_days = $_POST['tier2_days'] ?? 75;
        $tier2_benefit_pct = $_POST['tier2_benefit_pct'] ?? 3.75;
        $tier3_days = $_POST['tier3_days'] ?? 75;
        $tier3_benefit_pct = $_POST['tier3_benefit_pct'] ?? 2.00;
        $tier4_days = $_POST['tier4_days'] ?? 75;
        $tier4_benefit_pct = $_POST['tier4_benefit_pct'] ?? 0.75;
$no_benefit_start_day = $_POST['no_benefit_start_day'] ?? 301;
        $description = $_POST['description'] ?? '';
        
        try {
            $stmt = $conn->prepare("INSERT INTO dg_schemes SET 
                scheme_name = :scheme_name,
                scheme_code = :scheme_code,
                total_days = :total_days,
                min_amount = :min_amount,
                max_amount = :max_amount,
                lock_in_days = :lock_in_days,
                redemption_window_days = :redemption_window_days,
                tier1_days = :tier1_days,
                tier1_benefit_pct = :tier1_benefit_pct,
                tier2_days = :tier2_days,
                tier2_benefit_pct = :tier2_benefit_pct,
                tier3_days = :tier3_days,
                tier3_benefit_pct = :tier3_benefit_pct,
                tier4_days = :tier4_days,
                tier4_benefit_pct = :tier4_benefit_pct,
                no_benefit_start_day = :no_benefit_start_day,
                description = :description,
                status = 'active'");
            $stmt->execute([
                ':scheme_name' => $scheme_name,
                ':scheme_code' => $scheme_code,
                ':total_days' => $total_days,
                ':min_amount' => $min_amount,
                ':max_amount' => $max_amount,
                ':lock_in_days' => $lock_in_days,
                ':redemption_window_days' => $redemption_window_days,
                ':tier1_days' => $tier1_days,
                ':tier1_benefit_pct' => $tier1_benefit_pct,
                ':tier2_days' => $tier2_days,
                ':tier2_benefit_pct' => $tier2_benefit_pct,
                ':tier3_days' => $tier3_days,
                ':tier3_benefit_pct' => $tier3_benefit_pct,
                ':tier4_days' => $tier4_days,
                ':tier4_benefit_pct' => $tier4_benefit_pct,
                ':no_benefit_start_day' => $no_benefit_start_day,
                ':description' => $description
            ]);
            
            $message = '<div class="alert alert-success">Scheme added successfully!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif ($action == 'edit' && isset($_POST['id'])) {
        csrf_verify();
        
        $scheme_id = $_POST['id'];
        $scheme_name = $_POST['scheme_name'];
        $total_days = $_POST['total_days'];
        $min_amount = $_POST['min_amount'];
        $max_amount = $_POST['max_amount'];
        $lock_in_days = $_POST['lock_in_days'];
        $redemption_window_days = isset($_POST['redemption_window_days']) ? $_POST['redemption_window_days'] : 35;
        $description = $_POST['description'] ?? '';
        
        try {
            $stmt = $conn->prepare("UPDATE dg_schemes SET scheme_name = ?, total_days = ?, min_amount = ?, max_amount = ?, lock_in_days = ?, redemption_window_days = ?, description = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$scheme_name, $total_days, $min_amount, $max_amount, $lock_in_days, $redemption_window_days, $description, $scheme_id]);
            
            $message = '<div class="alert alert-success">Scheme updated successfully!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

$schemes = dg_get_active_schemes($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Schemes | CLIENTA DIGIGOLD</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #881337;
            --primary-gold: #B4941F;
            --deep-black: #111827;
            --soft-white: #FDFCFB;
            --accent-gold: #D4AF37;
            --sidebar-width: 280px;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: #1E293B;
            background-color: #F8FAFC;
            overflow-x: hidden;
        }

        .currency, .number-display, .stat-value {
            font-family: 'Inter', system-ui, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand {
            font-family: 'Playfair Display', serif;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: #1F2937;
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
            transition: 0.3s;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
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

        .sidebar-nav { padding-top: 10px; }

        .nav-link {
            color: #D1D5DB !important;
            padding: 15px 25px;
            font-weight: 500;
            transition: 0.2s;
            display: flex;
            align-items: center;
            border-left: 5px solid transparent;
            font-size: 0.95rem;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: #374151;
            border-left-color: #F59E0B;
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1.1rem; }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
            transition: 0.3s;
        }

        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .card-table {
            padding: 25px;
        }

        .btn-gold {
            background: linear-gradient(135deg, var(--primary-gold), var(--accent-gold));
            color: white;
            border: none;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
        }
        .btn-gold:hover {
            background: linear-gradient(135deg, var(--accent-gold), var(--primary-gold));
            color: white;
        }

        .badge-premium {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        .bg-success-subtle { background: #D1FAE5; color: #065F46; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none" onclick="toggleSidebar()">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <h4 class="fw-bold m-0 text-dark">DigiGold Schemes</h4>
            </div>
            <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addSchemeModal">
                <i class="fas fa-plus me-2"></i>Add New Scheme
            </button>
        </div>

        <?php echo $message; ?>

        <div class="card card-table">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr class="text-uppercase small text-muted">
                            <th>Code</th>
                            <th>Name</th>
                            <th>Days</th>
                            <th>Min</th>
                            <th>Max</th>
                            <th>Benefit Tiers</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schemes as $scheme): ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($scheme['scheme_code']); ?></td>
                            <td><?php echo htmlspecialchars($scheme['scheme_name']); ?></td>
                            <td><?php echo $scheme['total_days']; ?></td>
                            <td>₹<?php echo number_format($scheme['min_amount']); ?></td>
                            <td>₹<?php echo number_format($scheme['max_amount']); ?></td>
                            <td>
                                <small>
                                    <?php echo $scheme['tier1_benefit_pct']; ?>% /
                                    <?php echo $scheme['tier2_benefit_pct']; ?>% /
                                    <?php echo $scheme['tier3_benefit_pct']; ?>% /
                                    <?php echo $scheme['tier4_benefit_pct']; ?>%
                                </small>
                            </td>
                            <td><span class="badge-premium bg-success-subtle"><?php echo ucfirst($scheme['status']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSchemeModal<?php echo $scheme['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?action=delete&id=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Archive this scheme?')">
                                    <i class="fas fa-archive"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addSchemeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="dg_schemes.php">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header" style="background: var(--deep-black); color: white;">
                        <h5 class="modal-title text-white">Add DigiGold Scheme</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Scheme Name *</label>
                                <input type="text" class="form-control" name="scheme_name" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-semibold">Total Days *</label>
                                <input type="number" class="form-control" name="total_days" value="330" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-semibold">Lock-in Days</label>
                                <input type="number" class="form-control" name="lock_in_days" value="30">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Min Amount (Rs.) *</label>
                                <input type="number" class="form-control" name="min_amount" value="100" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Max Amount (Rs.)</label>
                                <input type="number" class="form-control" name="max_amount" value="1750000">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea class="form-control" name="description" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold">Add Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Scheme Modals -->
    <?php foreach ($schemes as $scheme): ?>
    <div class="modal fade" id="editSchemeModal<?php echo $scheme['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="dg_schemes.php">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $scheme['id']; ?>">
                    <div class="modal-header" style="background: var(--deep-black); color: white;">
                        <h5 class="modal-title text-white">Edit Scheme: <?php echo htmlspecialchars($scheme['scheme_name']); ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Scheme Name *</label>
                                <input type="text" class="form-control" name="scheme_name" value="<?php echo htmlspecialchars($scheme['scheme_name']); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-semibold">Total Days *</label>
                                <input type="number" class="form-control" name="total_days" value="<?php echo $scheme['total_days']; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-semibold">Lock-in Days</label>
                                <input type="number" class="form-control" name="lock_in_days" value="<?php echo $scheme['lock_in_days']; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Min Amount (Rs.) *</label>
                                <input type="number" class="form-control" name="min_amount" value="<?php echo $scheme['min_amount']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Max Amount (Rs.)</label>
                                <input type="number" class="form-control" name="max_amount" value="<?php echo $scheme['max_amount']; ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($scheme['description'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gold">Update Scheme</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>