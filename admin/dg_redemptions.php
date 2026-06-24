<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireAdmin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    csrf_verify();
    
    $redemption_id = filter_input(INPUT_POST, 'redemption_id', FILTER_VALIDATE_INT);
    $new_status = filter_input(INPUT_POST, 'new_status');
    $admin_notes = filter_input(INPUT_POST, 'admin_notes');
    
    if (!$redemption_id || !$new_status) {
        $message = '<div class="alert alert-danger">Invalid request</div>';
    } else {
        try {
            $processed_at = in_array($new_status, ['approved', 'completed', 'rejected']) ? 'NOW()' : 'NULL';
            
            $stmt = $conn->prepare("UPDATE dg_redemptions SET status = ?, admin_notes = ?, processed_at = $processed_at WHERE id = ?");
            $stmt->execute([$new_status, $admin_notes, $redemption_id]);
            
            if ($new_status === 'completed') {
                $stmt = $conn->prepare("UPDATE dg_enrollments SET status = 'redeemed' WHERE id = (SELECT enrollment_id FROM dg_redemptions WHERE id = ?)");
                $stmt->execute([$redemption_id]);
            }
            
            dg_log_action($conn, $_SESSION['user_id'], 'admin', 'redemption_' . $new_status, 'dg_redemptions', $redemption_id, $admin_notes);
            
            $message = '<div class="alert alert-success">Redemption updated successfully!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

$params = [];
$sql = "SELECT r.*, e.id as enrollment_id, s.scheme_name, u.username, u.full_name, u.email, u.phone,
        COALESCE(st.store_name, 'N/A') as store_name, COALESCE(st.city, '') as store_city
        FROM dg_redemptions r 
        JOIN dg_enrollments e ON r.enrollment_id = e.id 
        JOIN dg_schemes s ON e.scheme_id = s.id 
        JOIN users u ON e.user_id = u.id 
        LEFT JOIN dg_stores st ON r.store_id = st.id 
        WHERE 1=1";

if (!empty($_GET['status'])) {
    $sql .= " AND r.status = ?";
    $params[] = $_GET['status'];
}

$sql .= " ORDER BY r.created_at DESC LIMIT 50";

$stmt = $conn->prepare($sql);
$stmt->execute($params ?? []);
$redemptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Redemptions | <?php echo APP_NAME; ?></title>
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
                <h4 class="fw-bold m-0 text-dark">DigiGold Redemptions</h4>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo ($_GET['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo ($_GET['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="completed" <?php echo ($_GET['status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="rejected" <?php echo ($_GET['status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="redemptionsTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Scheme</th>
                                <th>Type</th>
                                <th>Gold</th>
                                <th>Benefit</th>
                                <th>Total</th>
                                <th>Store</th>
                                <th>KYC</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($redemptions as $r): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($r['request_date'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($r['full_name'] ?? $r['username']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($r['phone']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($r['scheme_name']); ?></td>
                                <td><span class="badge bg-<?php echo $r['redemption_type'] === 'maturity' ? 'success' : 'warning'; ?>"><?php echo ucfirst($r['redemption_type']); ?></span></td>
                                <td><?php echo dg_format_grams($r['total_gold_grams']); ?></td>
                                <td><?php echo dg_format_grams($r['benefit_gold_grams']); ?></td>
                                <td><strong><?php echo dg_format_grams($r['total_with_benefit']); ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($r['store_name']); ?><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($r['store_city']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($r['kyc_document_type']); ?> - <?php echo htmlspecialchars($r['kyc_document_number']); ?></td>
                                <td><span class="dg-status-badge dg-status-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $r['id']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
</div>
    </div>
</div>

<?php
    // Pagination for redemptions
    $page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
    $queryParams = $_GET;
    $queryParams['page'] = $page - 1;
    $prevLink = $page > 1 ? '?' . http_build_query($queryParams) : null;
    $queryParams['page'] = $page + 1;
    $nextLink = count($redemptions) == 100 ? '?' . http_build_query($queryParams) : null; // matches LIMIT 100 above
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

    <?php foreach ($redemptions as $r): ?>
    <div class="modal fade" id="updateModal<?php echo $r['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="redemption_id" value="<?php echo $r['id']; ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Redemption</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="new_status" required>
                                <option value="pending" <?php echo $r['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $r['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="completed" <?php echo $r['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="rejected" <?php echo $r['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Admin Notes</label>
                            <textarea class="form-control" name="admin_notes" rows="3"><?php echo htmlspecialchars($r['admin_notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#redemptionsTable').DataTable({ pageLength: 25 });
        });
    </script>
</body>
</html>