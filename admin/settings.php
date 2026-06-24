<?php
/**
 * Clienta Digigold - System Settings (Clean UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Handle Database Backup (Logic preserved)
if (isset($_GET['action']) && $_GET['action'] == 'backup_db') {
    backupDatabase();
    exit;
}

$message = '';

// Handle automated rate scraping (Logic preserved)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['scrape_rates'])) {
    try {
        $scraper_path = dirname(dirname(__FILE__)) . '/scrape_rates.php';
        if (file_exists($scraper_path)) {
            include_once $scraper_path;
            $scraped_rates = getCachedRates();
            
            if (isset($scraped_rates['gold']) && isset($scraped_rates['silver'])) {
                $gold_22k = floatval($scraped_rates['gold']);
                $silver_rate = floatval($scraped_rates['silver']);
                $making_charges = $_POST['making_charges'] ?? '3.00';
                $gst_percent = $_POST['gst_percent'] ?? '3.00';
                
                $check_stmt = $conn->prepare("SELECT id FROM gold_rates WHERE effective_date = CURDATE()");
                $check_stmt->execute();
                
                if ($check_stmt->rowCount() > 0) {
                    $stmt = $conn->prepare("UPDATE gold_rates SET gold_22k = ?, silver_rate = ?, making_charges_percent = ?, gst_percent = ?, updated_by = ? WHERE effective_date = CURDATE()");
                    $stmt->execute([$gold_22k, $silver_rate, $making_charges, $gst_percent, $_SESSION['user_id']]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO gold_rates (gold_22k, silver_rate, making_charges_percent, gst_percent, effective_date, updated_by) VALUES (?, ?, ?, ?, CURDATE(), ?)");
                    $stmt->execute([$gold_22k, $silver_rate, $making_charges, $gst_percent, $_SESSION['user_id']]);
                }
                $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Automated rates applied! Gold: ₹' . number_format($gold_22k, 2) . '</div>';
            } else {
                $message = '<div class="alert alert-warning border-0 rounded-4 shadow-sm">Scraper unavailable. Fallback rates applied.</div>';
            }
        }
    } catch(Exception $e) { $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Scraper Error: ' . $e->getMessage() . '</div>'; }
}

// Handle manual rates update (Logic preserved)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_rates'])) {
    $gold_22k = $_POST['gold_22k'];
    $silver_rate = $_POST['silver_rate'];
    $making_charges = $_POST['making_charges'];
    $gst_percent = $_POST['gst_percent'];
    try {
        $check_stmt = $conn->prepare("SELECT id FROM gold_rates WHERE effective_date = CURDATE()");
        $check_stmt->execute();
        if ($check_stmt->rowCount() > 0) {
            $stmt = $conn->prepare("UPDATE gold_rates SET gold_22k = ?, silver_rate = ?, making_charges_percent = ?, gst_percent = ?, updated_by = ? WHERE effective_date = CURDATE()");
            $stmt->execute([$gold_22k, $silver_rate, $making_charges, $gst_percent, $_SESSION['user_id']]);
        } else {
            $stmt = $conn->prepare("INSERT INTO gold_rates (gold_22k, silver_rate, making_charges_percent, gst_percent, effective_date, updated_by) VALUES (?, ?, ?, ?, CURDATE(), ?)");
            $stmt->execute([$gold_22k, $silver_rate, $making_charges, $gst_percent, $_SESSION['user_id']]);
        }
        $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Rates updated manually!</div>';
    } catch(PDOException $e) { $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>'; }
}

// Handle system settings update (Logic preserved)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    $settings = [
        'company_name' => $_POST['company_name'] ?? '',
        'payment_reminder_days' => $_POST['payment_reminder_days'] ?? '3',
        'late_payment_grace_period' => $_POST['late_payment_grace_period'] ?? '7',
        'exit_charge_percent' => $_POST['exit_charge_percent'] ?? '0.00',
        'auto_archive_schemes' => isset($_POST['auto_archive_schemes']) ? 'true' : 'false',
        'email_notifications' => isset($_POST['email_notifications']) ? 'true' : 'false',
        'sms_notifications' => isset($_POST['sms_notifications']) ? 'true' : 'false',
        'auto_update_rates' => isset($_POST['auto_update_rates']) ? 'true' : 'false',
        'auto_update_time' => $_POST['auto_update_time'] ?? '09:00'
    ];
    try {
        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $value, $value]);
        }
        $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>System configuration saved!</div>';
    } catch(PDOException $e) { $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>'; }
}

// Fetch Data
$current_rate = $conn->query("SELECT * FROM gold_rates ORDER BY effective_date DESC LIMIT 1")->fetch();
$rate_history = $conn->query("SELECT gr.*, u.full_name FROM gold_rates gr LEFT JOIN users u ON gr.updated_by = u.id ORDER BY gr.effective_date DESC LIMIT 10")->fetchAll();
$settings_data = $conn->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings | CLIENTA DIGIGOLD</title>
    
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

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1E293B;
            overflow-x: hidden;
        }

        .currency, .number-display, .table td, .stat-value {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
        }

        h1, h2, h3, h4, .page-title { font-family: 'Inter', sans-serif; }
        .sidebar-brand { font-family: 'Playfair Display', serif; }

        /* Sidebar Styling */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            position: fixed;
            top: 0; left: 0; height: 100vh;
            z-index: 1100;
            box-shadow: 4px 0 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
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

        .nav-link {
            color: #D1D5DB !important;
            padding: 15px 25px;
            font-weight: 500;
            transition: 0.2s;
            display: flex;
            align-items: center;
            border-left: 5px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: var(--sidebar-active);
            border-left-color: var(--accent-orange);
        }

        .nav-link i { margin-right: 15px; width: 24px; text-align: center; font-size: 1.1rem; }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
        }

        /* Top Bar Clean Design */
        .top-bar-clean {
            background: white;
            padding: 25px 35px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #E2E8F0;
        }
        
        .page-title {
            color: #4b5563;
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }

        /* Clean Card Design */
        .card-clean {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            margin-bottom: 25px;
        }

        /* Stat Cards Redesign for Rates */
        .stat-card {
            border-radius: 16px;
            padding: 25px;
            color: white;
            border: none;
            transition: 0.3s;
            height: 100%;
            position: relative;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            overflow: hidden;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .stat-card.gold { background: linear-gradient(135deg, #B4941F 0%, #d4af37 100%); }
        .stat-card.silver { background: linear-gradient(135deg, #64748b 0%, #94a3b8 100%); }

        .stat-value { font-size: 2.2rem; font-weight: 700; margin-bottom: 2px; }
        .stat-label { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.9; }

        /* Buttons */
        .btn-orange-gradient {
            background: linear-gradient(to right, #ea4335, #f97316);
            color: white;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            transition: 0.3s;
        }
        .btn-orange-gradient:hover {
            background: linear-gradient(to right, #d33c2f, #ea580c);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(234, 67, 53, 0.2);
        }

        .btn-dark-premium {
            background: #1F2937;
            color: white;
            font-weight: 600;
            border-radius: 8px;
            padding: 10px 20px;
            border: none;
        }
        .btn-dark-premium:hover { background: #111827; color: white; }

        /* Table Design */
        .table-clean thead th {
            background-color: #f8f9fa;
            color: #4b5563;
            font-weight: 600;
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.85rem;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .table-clean tbody td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.9rem;
        }

        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-block;
        }

        /* Inputs */
        .form-control, .form-select { 
            border: 1px solid #e5e7eb; 
            border-radius: 8px; 
            padding: 10px 15px; 
            font-size: 0.95rem; 
            color: #4b5563;
            background-color: #f8fafe;
        }
        .form-control:focus, .form-select:focus { 
            border-color: #ea4335; 
            box-shadow: 0 0 0 0.2rem rgba(234, 67, 53, 0.1); 
            background-color: #ffffff;
        }

        .automation-indicator { padding-left: 15px; border-left: 4px solid #E2E8F0; }
        .status-on { border-left-color: #10B981; }
        .status-off { border-left-color: #EF4444; }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .top-bar-clean { flex-direction: column; align-items: flex-start; gap: 10px; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        
        <div class="top-bar-clean">
            <div class="d-flex align-items-center">
                <button class="btn btn-link text-dark me-3 d-lg-none p-0" onclick="toggleSidebar()">
                    <i class="fas fa-bars fa-lg"></i>
                </button>
                <h2 class="page-title">Administrative Control Center</h2>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="send-notification.php" class="btn btn-dark-premium btn-sm rounded-pill px-3 fw-bold">
                    <i class="fas fa-paper-plane me-1"></i> Notification Center
                </a>
                <span class="text-muted d-none d-md-block" style="font-size: 0.95rem;">
                    <?php echo date('l, F j, Y'); ?>
                </span>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="stat-card gold">
                    <div>
                        <div class="stat-value currency">₹<?php echo number_format($current_rate['gold_22k'] ?? 0, 2); ?></div>
                        <div class="stat-label">Gold 22K / 1G</div>
                    </div>
                    <i class="fas fa-gem fa-3x opacity-25 text-white"></i>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card silver">
                    <div>
                        <div class="stat-value currency">₹<?php echo number_format($current_rate['silver_rate'] ?? 0, 2); ?></div>
                        <div class="stat-label">Pure Silver / 1G</div>
                    </div>
                    <i class="fas fa-ring fa-3x opacity-25 text-white"></i>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card-clean h-100 d-flex flex-column">
                    <div class="p-4 flex-grow-1 border-bottom">
                        <h5 class="fw-bold mb-4" style="color: #4b5563;">Manual Rate Override</h5>
                        <form method="POST">
                            <div class="row g-3 mb-4">
                                <div class="col-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Gold Rate (₹)</label>
                                    <input type="number" step="0.01" class="form-control" name="gold_22k" value="<?php echo $current_rate['gold_22k'] ?? ''; ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Silver Rate (₹)</label>
                                    <input type="number" step="0.01" class="form-control" name="silver_rate" value="<?php echo $current_rate['silver_rate'] ?? ''; ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Making %</label>
                                    <input type="number" step="0.01" class="form-control" name="making_charges" value="<?php echo $current_rate['making_charges_percent'] ?? '3.00'; ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">GST %</label>
                                    <input type="number" step="0.01" class="form-control" name="gst_percent" value="<?php echo $current_rate['gst_percent'] ?? '3.00'; ?>">
                                </div>
                            </div>
                            <button type="submit" name="update_rates" class="btn-orange-gradient w-100">
                                <i class="fas fa-save me-2"></i>Apply Market Overrides
                            </button>
                        </form>
                    </div>
                    
                    <div class="p-4 bg-light" style="border-radius: 0 0 12px 12px;">
                        <h5 class="fw-bold mb-3" style="color: #4b5563;">Market Scraper Intelligence</h5>
                        <?php $is_auto = ($settings_data['auto_update_rates'] ?? 'false') == 'true'; ?>
                        <div class="automation-indicator <?php echo $is_auto ? 'status-on' : 'status-off'; ?> mb-4 bg-white p-3 rounded-3 shadow-sm border">
                            <h6 class="fw-bold m-0" style="color: #4b5563;"><?php echo $is_auto ? 'AUTOMATED SYNC: ACTIVE' : 'AUTOMATED SYNC: PAUSED'; ?></h6>
                            <p class="small text-muted mb-0">Market source: MJBMA Online Gateway</p>
                        </div>
                        <div class="d-flex gap-2">
                            <form method="POST" class="flex-grow-1">
                                <input type="hidden" name="making_charges" value="<?php echo $current_rate['making_charges_percent'] ?? '3.00'; ?>">
                                <input type="hidden" name="gst_percent" value="<?php echo $current_rate['gst_percent'] ?? '3.00'; ?>">
                                <button type="submit" name="scrape_rates" class="btn-dark-premium w-100">
                                    <i class="fas fa-sync-alt me-2"></i>Sync Market Now
                                </button>
                            </form>
                            <button class="btn btn-outline-secondary px-3" onclick="testScraper()" title="Test Connection"><i class="fas fa-vial"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card-clean h-100">
                    <div class="p-4">
                        <h5 class="fw-bold mb-4" style="color: #4b5563;">System Master Configuration</h5>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Showroom Business Identity</label>
                                <input type="text" class="form-control fw-bold" name="company_name" value="<?php echo htmlspecialchars($settings_data['company_name'] ?? APP_NAME); ?>">
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Reminder Cycle (Days)</label>
                                    <input type="number" class="form-control" name="payment_reminder_days" value="<?php echo $settings_data['payment_reminder_days'] ?? '3'; ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Penalty Grace (Days)</label>
                                    <input type="number" class="form-control" name="late_payment_grace_period" value="<?php echo $settings_data['late_payment_grace_period'] ?? '7'; ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold text-uppercase">Early Exit Penalty (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" class="form-control" name="exit_charge_percent" value="<?php echo $settings_data['exit_charge_percent'] ?? '5.00'; ?>">
                                    <span class="input-group-text bg-light text-muted fw-bold border-1 border-start-0">%</span>
                                </div>
                            </div>
                            
                            <hr class="my-4 border-light">
                            
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="auto_update_rates" <?php echo $is_auto ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold small text-dark">Automated Market Pulse Discovery</label>
                            </div>
                            <div class="mb-4 ps-4">
                                <label class="form-label text-muted small fw-bold text-uppercase">Daily Execution Slot</label>
                                <input type="time" class="form-control w-50" name="auto_update_time" value="<?php echo $settings_data['auto_update_time'] ?? '09:00'; ?>">
                            </div>
                            
                            <div class="bg-light p-3 rounded-3 mb-4 border">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="email_notifications" <?php echo ($settings_data['email_notifications'] ?? 'true') == 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label small fw-bold text-secondary">Email Transaction Alerts</label>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="sms_notifications" <?php echo ($settings_data['sms_notifications'] ?? 'true') == 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label small fw-bold text-secondary">WhatsApp/SMS Gateway Integration</label>
                                </div>
                                <a href="send-notification.php" class="btn btn-dark-premium w-100 btn-sm">
                                    <i class="fas fa-bullhorn me-2"></i>Open Manual Notification Gateway
                                </a>
                            </div>

                            <button type="submit" name="update_settings" class="btn-orange-gradient w-100">
                                <i class="fas fa-check-double me-2"></i>Commit Configuration Changes
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-clean mt-4">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center bg-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="fw-bold m-0" style="color: #4b5563;">Recent Rate History Ledger</h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-success btn-sm rounded-pill px-3 fw-bold" onclick="downloadRateHistory()">
                        <i class="fas fa-file-download me-1"></i> Export
                    </button>
                    <button class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" onclick="backupDatabase()">
                        <i class="fas fa-database me-1"></i> Cloud Backup
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-clean mb-0" id="rateHistoryTable">
                    <thead>
                        <tr>
                            <th class="ps-4">Effective Date</th>
                            <th>Gold (22K)</th>
                            <th>Silver (1G)</th>
                            <th>Charges %</th>
                            <th class="pe-4">Updated By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rate_history as $rate): ?>
                        <tr>
                            <td class="ps-4 number-display fw-bold text-muted"><?php echo date('d M, Y', strtotime($rate['effective_date'])); ?></td>
                            <td class="fw-bold text-dark currency">₹<?php echo number_format($rate['gold_22k'], 2); ?></td>
                            <td class="fw-bold text-secondary currency">₹<?php echo number_format($rate['silver_rate'], 2); ?></td>
                            <td><span class="badge-status bg-light text-dark border"><?php echo $rate['making_charges_percent']; ?>%</span></td>
                            <td class="pe-4 small fw-bold text-primary"><?php echo htmlspecialchars($rate['full_name'] ?? 'Automated'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }

        function testScraper() {
            fetch('../scrape_rates.php?action=get_rates')
                .then(r => r.json())
                .then(data => {
                    let msg = `Scraper Connectivity Check:\nGold: ₹${data.gold}\nSilver: ₹${data.silver}\nSource: ${data.source}`;
                    alert(msg);
                }).catch(() => alert('Network error or scraper endpoint blocked.'));
        }

        function backupDatabase() {
            if (confirm('Create full database backup ledger? This will download a SQL image.')) {
                window.location.href = 'settings.php?action=backup_db';
            }
        }

        /**
         * Function to export table data to CSV
         */
        function downloadRateHistory() {
            const table = document.getElementById("rateHistoryTable");
            let rows = Array.from(table.rows);
            let csvContent = "";
            
            rows.forEach(row => {
                let cols = Array.from(row.cells).map(cell => {
                    // Clean text: remove currency symbols, percentage signs and extra whitespace
                    let text = cell.innerText.replace('₹', '').replace('%', '').trim();
                    // Handle commas in content (for CSV formatting)
                    return '"' + text + '"';
                });
                csvContent += cols.join(",") + "\r\n";
            });

            // Create blob and download link
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement("a");
            
            const timestamp = new Date().toISOString().split('T')[0];
            link.setAttribute("href", url);
            link.setAttribute("download", "Rate_History_" + timestamp + ".csv");
            link.style.visibility = 'hidden';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>