<?php
/**
 * Clienta Digigold - System Logs (Clean UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';

// Handle log actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'clear_logs') {
        $log_type = $_POST['log_type'] ?? 'all';
        $days = intval($_POST['days'] ?? 0);
        
        try {
            $where_conditions = [];
            $params = [];
            
            if ($log_type != 'all') {
                $where_conditions[] = "log_type = ?";
                $params[] = $log_type;
            }
            
            if ($days > 0) {
                $where_conditions[] = "created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
                $params[] = $days;
            }
            
            $sql = "DELETE FROM system_logs";
            if (!empty($where_conditions)) {
                $sql .= " WHERE " . implode(" AND ", $where_conditions);
            }
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $deleted_rows = $stmt->rowCount();
            
            // Log the action
            logAction('system', "Cleared $deleted_rows logs (Type: $log_type, Older than: $days days)");
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Successfully cleared ' . $deleted_rows . ' log entries!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i>Error: ' . $e->getMessage() . '</div>';
        }
    } elseif ($action == 'export_logs') {
        // Export logs to CSV
        $log_type = $_POST['export_type'] ?? 'all';
        $export_format = $_POST['export_format'] ?? 'csv';
        
        try {
            $where_conditions = [];
            $params = [];
            
            if ($log_type != 'all') {
                $where_conditions[] = "log_type = ?";
                $params[] = $log_type;
            }
            
            $sql = "SELECT sl.*, u.full_name, u.username 
                    FROM system_logs sl 
                    LEFT JOIN users u ON sl.user_id = u.id";
            if (!empty($where_conditions)) {
                $sql .= " WHERE " . implode(" AND ", $where_conditions);
            }
            $sql .= " ORDER BY sl.created_at DESC";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $logs = $stmt->fetchAll();
            
            if ($export_format == 'csv') {
                // Set headers for CSV download
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=system_logs_' . date('Y-m-d_H-i-s') . '.csv');
                
                $output = fopen('php://output', 'w');
                
                // Add CSV headers
                fputcsv($output, [
                    'ID', 'Timestamp', 'Log Type', 'User', 'Username', 
                    'Action', 'Details', 'IP Address', 'User Agent'
                ]);
                
                // Add data rows
                foreach ($logs as $log) {
                    fputcsv($output, [
                        $log['id'],
                        $log['created_at'],
                        $log['log_type'],
                        $log['full_name'] ?: 'System',
                        $log['username'] ?: 'System',
                        $log['action'],
                        $log['details'],
                        $log['ip_address'],
                        $log['user_agent']
                    ]);
                }
                
                fclose($output);
                exit;
            }
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Logs exported successfully!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i>Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get filter parameters
$log_type = $_GET['type'] ?? 'all';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search = $_GET['search'] ?? '';
$user_id = $_GET['user_id'] ?? '';

// Build base SQL query
$sql = "SELECT sl.*, u.full_name, u.username 
        FROM system_logs sl 
        LEFT JOIN users u ON sl.user_id = u.id 
        WHERE 1=1";

$params = [];

if ($log_type != 'all') {
    $sql .= " AND sl.log_type = ?";
    $params[] = $log_type;
}

if ($start_date) {
    $sql .= " AND DATE(sl.created_at) >= ?";
    $params[] = $start_date;
}

if ($end_date) {
    $sql .= " AND DATE(sl.created_at) <= ?";
    $params[] = $end_date;
}

if ($search) {
    $sql .= " AND (sl.action LIKE ? OR sl.details LIKE ? OR u.full_name LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($user_id) {
    $sql .= " AND sl.user_id = ?";
    $params[] = $user_id;
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM (" . $sql . ") as count_table";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->execute($params);
$total_logs = $count_stmt->fetch()['total'];

// Pagination
$per_page = 50;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$total_pages = ceil($total_logs / $per_page);
$offset = ($current_page - 1) * $per_page;

$sql .= " ORDER BY sl.created_at DESC LIMIT $per_page OFFSET $offset";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get unique log types
$types_stmt = $conn->query("SELECT DISTINCT log_type FROM system_logs ORDER BY log_type");
$log_types = $types_stmt->fetchAll();

// Get users for filter
$users_stmt = $conn->query("SELECT id, username, full_name FROM users WHERE status = 'active' ORDER BY full_name");
$users = $users_stmt->fetchAll();

// Get statistics
$stats_sql = "SELECT 
                COUNT(*) as total_logs,
                SUM(CASE WHEN log_type = 'login' THEN 1 ELSE 0 END) as login_logs,
                SUM(CASE WHEN log_type = 'payment' THEN 1 ELSE 0 END) as payment_logs,
                SUM(CASE WHEN log_type = 'user' THEN 1 ELSE 0 END) as user_logs,
                SUM(CASE WHEN log_type = 'scheme' THEN 1 ELSE 0 END) as scheme_logs,
                SUM(CASE WHEN log_type = 'system' THEN 1 ELSE 0 END) as system_logs,
                SUM(CASE WHEN log_type = 'error' THEN 1 ELSE 0 END) as error_logs,
                MIN(created_at) as oldest_log
              FROM system_logs";
$stats_stmt = $conn->query($stats_sql);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs | CLIENTA DIGIGOLD</title>
    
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

        /* Stat Cards Redesign */
        .stat-card {
            border-radius: 16px;
            padding: 20px;
            color: white;
            border: none;
            transition: 0.3s;
            height: 100%;
            position: relative;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .stat-card.total { background: linear-gradient(135deg, #475569 0%, #1e293b 100%); }
        .stat-card.login { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
        .stat-card.payment { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); }
        .stat-card.system { background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); }
        .stat-card.error { background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); }
        .stat-card.oldest { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }

        .stat-value { font-size: 1.6rem; font-weight: 700; margin-bottom: 2px; }
        .stat-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.85; }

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

        .log-type-badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .log-type-login { background-color: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .log-type-payment { background-color: #DBEAFE; color: #1E40AF; border: 1px solid #BFDBFE; }
        .log-type-user { background-color: #F3E8FF; color: #6B21A8; border: 1px solid #E9D5FF; }
        .log-type-scheme { background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .log-type-system { background-color: #F1F5F9; color: #475569; border: 1px solid #E2E8F0; }
        .log-type-error { background-color: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }

        .log-details {
            max-width: 250px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
            color: #64748B;
        }
        .log-details:hover {
            white-space: normal;
            overflow: visible;
            position: absolute;
            background: white;
            padding: 15px;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            z-index: 1000;
            min-width: 300px;
            color: #1E293B;
        }

        /* Inputs */
        .form-control, .form-select { 
            border: 1px solid #e5e7eb; 
            border-radius: 8px; 
            padding: 10px 15px; 
            font-size: 0.95rem; 
            color: #4b5563;
        }
        .form-control:focus, .form-select:focus { 
            border-color: #ea4335; 
            box-shadow: 0 0 0 0.2rem rgba(234, 67, 53, 0.1); 
        }

        /* Pagination */
        .pagination .page-link { color: #4b5563; border-color: #e5e7eb; padding: 8px 16px; margin: 0 2px; border-radius: 6px; }
        .pagination .page-item.active .page-link { background-color: #1F2937; border-color: #1F2937; color: white; }
        .pagination .page-link:hover { background-color: #f3f4f6; }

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
                <a href="settings.php" class="btn btn-light border btn-sm px-3 me-3 rounded-pill"><i class="fas fa-arrow-left me-2"></i>Settings</a>
                <h2 class="page-title">System Activity Logs</h2>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted d-none d-md-block" style="font-size: 0.95rem;">
                    <?php echo date('l, F j, Y'); ?>
                </span>
                <button class="btn btn-dark-premium btn-sm" data-bs-toggle="modal" data-bs-target="#exportModal">
                    <i class="fas fa-download me-2"></i>Export
                </button>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="row g-3 mb-4">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card total">
                    <div class="stat-value number-display"><?php echo number_format($stats['total_logs'] ?? 0); ?></div>
                    <div class="stat-label">Total Logs</div>
                    <i class="fas fa-clipboard-list position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card login">
                    <div class="stat-value number-display"><?php echo number_format($stats['login_logs'] ?? 0); ?></div>
                    <div class="stat-label">Access Logs</div>
                    <i class="fas fa-sign-in-alt position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card payment">
                    <div class="stat-value number-display"><?php echo number_format($stats['payment_logs'] ?? 0); ?></div>
                    <div class="stat-label">Financials</div>
                    <i class="fas fa-rupee-sign position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card system">
                    <div class="stat-value number-display"><?php echo number_format($stats['system_logs'] ?? 0); ?></div>
                    <div class="stat-label">System Tasks</div>
                    <i class="fas fa-cog position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card error">
                    <div class="stat-value number-display"><?php echo number_format($stats['error_logs'] ?? 0); ?></div>
                    <div class="stat-label">Errors/Flags</div>
                    <i class="fas fa-exclamation-triangle position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card oldest">
                    <div class="stat-value number-display" style="font-size: 1.2rem; margin-top: 5px;">
                        <?php echo $stats['oldest_log'] ? Functions::formatDate($stats['oldest_log'], 'M d, Y') : 'N/A'; ?>
                    </div>
                    <div class="stat-label mt-1">Oldest Record</div>
                    <i class="fas fa-calendar position-absolute end-0 bottom-0 m-3 opacity-25 fa-2x"></i>
                </div>
            </div>
        </div>

        <div class="card-clean">
            <div class="p-3">
                <form method="GET" class="row g-3 align-items-center">
                    <div class="col-md-2">
                        <select class="form-select" name="type">
                            <option value="all" <?php echo $log_type == 'all' ? 'selected' : ''; ?>>All Log Types</option>
                            <?php foreach ($log_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type['log_type']); ?>" 
                                        <?php echo $log_type == $type['log_type'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($type['log_type']); ?> Logs
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="user_id">
                            <option value="">All Users</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" 
                                        <?php echo $user_id == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control text-muted" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" title="Start Date">
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control text-muted" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" title="End Date">
                    </div>
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="search" placeholder="Search events..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn-orange-gradient w-100">Filter Data</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
            <div class="text-muted small">
                Showing <span class="fw-bold number-display text-dark"><?php echo ($current_page - 1) * $per_page + 1; ?></span> to 
                <span class="fw-bold number-display text-dark"><?php echo min($current_page * $per_page, $total_logs); ?></span> of 
                <span class="fw-bold number-display text-dark"><?php echo number_format($total_logs); ?></span> records
            </div>
            <div class="d-flex gap-2">
                <a href="system_logs.php" class="btn btn-light border btn-sm rounded-pill px-3">
                    <i class="fas fa-redo me-1"></i> Reset
                </a>
                <button class="btn btn-outline-danger btn-sm rounded-pill px-3 border-opacity-25" data-bs-toggle="modal" data-bs-target="#clearLogsModal">
                    <i class="fas fa-trash-alt me-1"></i> Clear Logs
                </button>
            </div>
        </div>

        <div class="card-clean">
            <div class="table-responsive">
                <table class="table table-clean mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Timestamp</th>
                            <th>Category</th>
                            <th>User Profile</th>
                            <th>Event Action</th>
                            <th>Details Summary</th>
                            <th>Network IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No log entries found matching criteria</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-muted number-display small">#<?php echo str_pad($log['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div class="fw-bold text-dark small number-display"><?php echo Functions::formatDate($log['created_at'], 'M d, Y'); ?></div>
                                    <div class="text-muted number-display" style="font-size: 0.75rem;"><?php echo Functions::formatDate($log['created_at'], 'h:i:s A'); ?></div>
                                </td>
                                <td>
                                    <span class="badge-status log-type-badge log-type-<?php echo $log['log_type']; ?>">
                                        <?php echo ucfirst($log['log_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($log['user_id']): ?>
                                        <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?php echo htmlspecialchars($log['full_name']); ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">@<?php echo htmlspecialchars($log['username']); ?></div>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic small">System Automated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark small"><?php echo htmlspecialchars($log['action']); ?></span>
                                </td>
                                <td>
                                    <div class="log-details small" title="<?php echo htmlspecialchars($log['details']); ?>">
                                        <?php echo htmlspecialchars(mb_strimwidth($log['details'], 0, 45, '...')); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-muted number-display" style="font-size: 0.85rem;"><?php echo htmlspecialchars($log['ip_address'] ?: 'N/A'); ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <div class="p-3 border-top bg-light bg-opacity-50" style="border-radius: 0 0 12px 12px;">
                <nav aria-label="Logs pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <li class="page-item <?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == 1 || $i == $total_pages || ($i >= $current_page - 2 && $i <= $current_page + 2)): ?>
                                <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                                    <a class="page-link number-display" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php elseif ($i == 2 || $i == $total_pages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="clearLogsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <form method="POST" action="system_logs.php?action=clear_logs">
                    <div class="modal-header bg-light border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold" style="color: #4b5563;">Clear System Logs</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert bg-danger-subtle text-danger border border-danger border-opacity-25 rounded-3 small mb-4">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> This action permanently deletes logs and cannot be undone.
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Log Category</label>
                            <select class="form-select" id="log_type" name="log_type">
                                <option value="all">All Categories</option>
                                <?php foreach ($log_types as $type): ?>
                                    <option value="<?php echo htmlspecialchars($type['log_type']); ?>">
                                        <?php echo ucfirst($type['log_type']); ?> Logs
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Timeframe</label>
                            <select class="form-select" id="days" name="days">
                                <option value="0">All Time (Destroy Everything)</option>
                                <option value="30">Older than 30 Days</option>
                                <option value="90">Older than 90 Days</option>
                                <option value="180">Older than 6 Months</option>
                                <option value="365">Older than 1 Year</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger rounded-3 px-4">
                            <i class="fas fa-trash-alt me-2"></i>Confirm Purge
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <form method="POST" action="system_logs.php?action=export_logs">
                    <div class="modal-header bg-light border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold" style="color: #4b5563;">Export System Data</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">Target Category</label>
                            <select class="form-select" id="export_type" name="export_type">
                                <option value="all">Complete Database Extract</option>
                                <?php foreach ($log_types as $type): ?>
                                    <option value="<?php echo htmlspecialchars($type['log_type']); ?>">
                                        <?php echo ucfirst($type['log_type']); ?> Only
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold text-uppercase">File Format</label>
                            <select class="form-select" id="export_format" name="export_format">
                                <option value="csv">CSV Spreadsheet (.csv)</option>
                                <option value="json" disabled>JSON Object (.json) - Pro Feature</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dark-premium rounded-3 px-4">
                            <i class="fas fa-download me-2"></i>Download File
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }

        // Clear Logs Confirmation Intercept
        document.querySelector('form[action*="clear_logs"]').addEventListener('submit', function(e) {
            const logType = document.getElementById('log_type').value;
            const days = document.getElementById('days').value;
            
            let message = 'Are you sure you want to clear ';
            
            if (logType === 'all' && days === '0') {
                message += 'ALL system logs?';
            } else {
                message += 'logs';
                if (logType !== 'all') message += ' of type "' + logType + '"';
                if (days !== '0') message += ' older than ' + days + ' days';
                message += '?';
            }
            message += '\n\nThis action cannot be undone!';
            
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
            return true;
        });
    </script>
</body>
</html>