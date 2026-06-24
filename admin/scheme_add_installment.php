<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';

Session::requireAdmin();

$message = '';
$stats = get_scheme_stats($conn);

$customers = $conn->query("SELECT id, full_name, phone FROM users WHERE user_type = 'customer' ORDER BY full_name")->fetchAll();

// Handle add installment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_installment'])) {
    $enrollment_id = (int)$_POST['enrollment_id'];
    $amount = (float)$_POST['amount'];
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    
    $enrollment = get_enrollment_by_id($conn, $enrollment_id);
    if (!$enrollment) {
        $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Enrollment not found</div>';
    } else {
        $gold_rate = get_scheme_gold_rate($conn);
        $gold_grams = round($amount / $gold_rate, 4);
        $day_number = get_current_day_number($conn, $enrollment_id);
        $benefit = get_benefit_tier($day_number);
        $order_id = 'SCH-ADM-' . time();
        
        try {
            $stmt = $conn->prepare("SELECT COALESCE(MAX(installment_number), 0) + 1 FROM scheme_installments WHERE enrollment_id = ?");
            $stmt->execute([$enrollment_id]);
            $inst_number = $stmt->fetchColumn();
            
            $stmt = $conn->prepare("INSERT INTO scheme_installments (enrollment_id, user_id, installment_number, payment_date, day_number, rupee_amount, gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, payment_status, payment_order_id, payment_ref, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?, ?, 'manual')");
            $stmt->execute([$enrollment_id, $enrollment['user_id'], $inst_number, $payment_date, $day_number, $amount, $gold_rate, $gold_grams, $benefit['tier'], $benefit['pct'], $order_id, 'ADMIN_' . $order_id]);
            
            $stmt = $conn->prepare("UPDATE user_scheme_enrollments SET total_paid_inr = total_paid_inr + ?, total_gold_grams = total_gold_grams + ? WHERE id = ?");
            $stmt->execute([$amount, $gold_grams, $enrollment_id]);
            
            $stmt = $conn->prepare("UPDATE users SET scheme_gold_balance = scheme_gold_balance + ?, total_scheme_invested = total_scheme_invested + ? WHERE id = ?");
            $stmt->execute([$gold_grams, $amount, $enrollment['user_id']]);
            
            $message = '<div class="alert alert-success border-0 shadow-sm rounded-4"><i class="fas fa-check-circle me-2"></i>Installment added successfully! Gold credited: ' . format_grams($gold_grams) . '</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger border-0 shadow-sm rounded-4">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get enrollments for dropdown
$enrollments = $conn->query("
    SELECT ue.id, ue.user_id, gs.scheme_name, u.full_name, u.phone, ue.monthly_amount
    FROM user_scheme_enrollments ue
    JOIN gold_schemes gs ON ue.scheme_id = gs.id
    JOIN users u ON ue.user_id = u.id
    WHERE ue.status IN ('active', 'matured')
    ORDER BY ue.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Installment | Admin</title>
    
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
        .btn-gold:hover { background: #9a7d1a; color: white; }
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
                <h4 class="fw-bold m-0 text-dark">Add Manual Installment</h4>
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

        <!-- Add Installment Form -->
        <div class="card-table">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">Select Enrollment *</label>
                            <select class="form-select" name="enrollment_id" required onchange="updateAmount(this.value)">
                                <option value="">Select enrollment...</option>
                                <?php foreach ($enrollments as $en): ?>
                                <option value="<?php echo $en['id']; ?>" data-amount="<?php echo $en['monthly_amount']; ?>">
                                    <?php echo htmlspecialchars($en['full_name']); ?> (<?php echo $en['phone']; ?>) - <?php echo htmlspecialchars($en['scheme_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Amount (₹) *</label>
                            <input type="number" class="form-control" name="amount" required step="0.01" placeholder="Enter amount">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Payment Date</label>
                            <input type="date" class="form-control" name="payment_date" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-12">
                            <hr>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">Gold Rate: ₹<?php echo number_format(get_scheme_gold_rate($conn), 2); ?>/g</label>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" name="add_installment" class="btn btn-gold px-5">
                                <i class="fas fa-plus me-2"></i>Add Installment
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Recent Enrollments -->
        <?php if (!empty($enrollments)): ?>
        <div class="card-table mt-4">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Monthly Amount</th>
                            <th>Status</th>
                            <th>Enrolled On</th>
                        </tr>
                    </thead>
                    <tbody class="currency">
                        <?php foreach (array_slice($enrollments, 0, 10) as $en): ?>
                        <tr>
                            <td>#<?php echo $en['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($en['full_name']); ?></strong><br><small class="text-muted"><?php echo $en['phone']; ?></small></td>
                            <td><?php echo htmlspecialchars($en['scheme_name']); ?></td>
                            <td>₹<?php echo number_format($en['monthly_amount']); ?></td>
                            <td><span class="badge-premium bg-success-subtle text-success">Active</span></td>
                            <td><?php echo date('d M Y'); ?></td>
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
        function updateAmount(enrollmentId) {
            const select = document.querySelector('select[name="enrollment_id"]');
            const option = select.options[select.selectedIndex];
            const amount = option ? option.dataset.amount : null;
            if (amount) {
                document.querySelector('input[name="amount"]').value = amount;
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>