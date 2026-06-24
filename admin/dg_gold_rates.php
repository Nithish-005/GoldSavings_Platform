<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireAdmin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rate'])) {
    csrf_verify();
    
    $rate_22k = filter_input(INPUT_POST, 'rate_22k', FILTER_VALIDATE_FLOAT);
    $rate_24k = filter_input(INPUT_POST, 'rate_24k', FILTER_VALIDATE_FLOAT);
    $effective_date = filter_input(INPUT_POST, 'effective_date');
    
    if (!$rate_22k || !$effective_date) {
        $message = '<div class="alert alert-danger">Please fill all required fields</div>';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO dg_gold_rates (rate_22k, rate_24k, effective_date, created_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE rate_22k = VALUES(rate_22k), rate_24k = VALUES(rate_24k)");
            $stmt->execute([$rate_22k, $rate_24k ?: $rate_22k * 1.08, $effective_date, $_SESSION['user_id']]);
            
            $message = '<div class="alert alert-success">Gold rate added successfully!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

$stmt = $conn->query("SELECT r.*, u.username as created_by_name FROM dg_gold_rates r LEFT JOIN users u ON r.created_by = u.id ORDER BY r.effective_date DESC LIMIT 50");
$rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DigiGold Gold Rates | <?php echo APP_NAME; ?></title>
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
                <h4 class="fw-bold m-0 text-dark">Gold Rates Management</h4>
            </div>
            <button class="btn btn-gold" data-bs-toggle="modal" data-bs-target="#addRateModal">
                <i class="fas fa-plus me-2"></i>Add New Rate
            </button>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="ratesTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>22K Rate</th>
                                <th>24K Rate</th>
                                <th>Updated By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rates as $rate): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($rate['effective_date'])); ?></td>
                                <td>₹<?php echo number_format($rate['rate_22k']); ?>/g</td>
                                <td>₹<?php echo number_format($rate['rate_24k']); ?>/g</td>
                                <td><?php echo htmlspecialchars($rate['created_by_name']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRateModal<?php echo $rate['id']; ?>">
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

    <div class="modal fade" id="addRateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <?php echo csrf_input(); ?>
                    <div class="modal-header">
                        <h5 class="modal-title">Add Gold Rate</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Effective Date *</label>
                            <input type="date" class="form-control" name="effective_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">22K Rate (Rs./g) *</label>
                            <input type="number" class="form-control" name="rate_22k" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">24K Rate (Rs./g)</label>
                            <input type="number" class="form-control" name="rate_24k" step="0.01">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_rate" class="btn btn-primary">Save Rate</button>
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
            $('#ratesTable').DataTable({ pageLength: 25, ordering: true });
        });
    </script>
</body>
</html>