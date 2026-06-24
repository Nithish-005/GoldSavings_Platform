<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireAdmin();

$filters = [
    'status' => $_GET['status'] ?? '',
    'scheme_id' => $_GET['scheme_id'] ?? '',
    'search' => $_GET['search'] ?? ''
];

$enrollments = dg_get_all_enrollments_admin($conn, $filters);
$schemes = dg_get_active_schemes($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Enrollments | <?php echo APP_NAME; ?></title>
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
                <h4 class="fw-bold m-0 text-dark">DigiGold Enrollments</h4>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <input type="text" class="form-control" name="search" placeholder="Search customer..." value="<?php echo htmlspecialchars($filters['search']); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="scheme_id">
                            <option value="">All Schemes</option>
                            <?php foreach ($schemes as $scheme): ?>
                            <option value="<?php echo $scheme['id']; ?>" <?php echo $filters['scheme_id'] == $scheme['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($scheme['scheme_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="matured" <?php echo $filters['status'] === 'matured' ? 'selected' : ''; ?>>Matured</option>
                            <option value="redeemed" <?php echo $filters['status'] === 'redeemed' ? 'selected' : ''; ?>>Redeemed</option>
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
                    <table class="table table-hover" id="enrollmentsTable">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Scheme</th>
                                <th>Enrolled</th>
                                <th>Maturity</th>
                                <th>Invested</th>
                                <th>Gold</th>
                                <th>PAN</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $enroll): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($enroll['full_name'] ?? $enroll['username']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($enroll['email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($enroll['scheme_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($enroll['enrollment_date'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($enroll['maturity_date'])); ?></td>
                                <td>₹<?php echo number_format($enroll['total_invested_inr']); ?></td>
                                <td><?php echo dg_format_grams($enroll['total_gold_grams']); ?></td>
                                <td><?php echo $enroll['pan_required'] ? '<span class="badge bg-warning">Required</span>' : '-'; ?></td>
                                <td><span class="dg-status-badge dg-status-<?php echo $enroll['status']; ?>"><?php echo ucfirst($enroll['status']); ?></span></td>
                                <td>
                                    <a href="dg_enrollment_detail.php?id=<?php echo $enroll['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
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
    // Pagination controls
    $page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
    $queryParams = $_GET;
    $queryParams['page'] = $page - 1;
    $prevLink = $page > 1 ? '?' . http_build_query($queryParams) : null;
    $queryParams['page'] = $page + 1;
    $nextLink = count($enrollments) == 50 ? '?' . http_build_query($queryParams) : null;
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#enrollmentsTable').DataTable({ pageLength: 25 });
        });
    </script>
</body>
</html>