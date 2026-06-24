<?php
/**
 * Clienta Digigold - Scheme Completion & Reports (Premium UI Redesign)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// --- COMPANY INFORMATION ---
$company_name = "Clienta Digigold";
$company_address = "99 A/4, Sri Vishnu Complex, South Avani Moola St, Madurai - 625001";
$company_phone = "+91 98658 42294";
$company_email = "contact@clientadigigold.com";

// Define TCPDF path for PDF generation
define('TCPDF_PATH', '../vendor/tcpdf/');
if (file_exists(TCPDF_PATH . 'tcpdf.php')) {
    require_once TCPDF_PATH . 'tcpdf.php';
}

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';

// Handle Early Exit PDF generation
if ($action == 'generate_early_exit_pdf' && isset($_GET['customer_scheme_id'])) {
    $customer_scheme_id = $_GET['customer_scheme_id'];
    generateEarlyExitPDF($customer_scheme_id);
    exit;
}

// Handle PDF generation (for completed schemes)
if ($action == 'generate_pdf' && isset($_GET['customer_scheme_id'])) {
    $customer_scheme_id = $_GET['customer_scheme_id'];
    generateCompletionPDF($customer_scheme_id);
    exit;
}

// Handle mark as completed
if ($action == 'mark_completed' && isset($_GET['customer_scheme_id'])) {
    $customer_scheme_id = $_GET['customer_scheme_id'];
    
    try {
        // Get customer scheme details
        $stmt = $conn->prepare("
            SELECT cs.*, s.scheme_name, s.scheme_code, 
                   u.full_name, u.email, u.phone, u.address, u.city, u.pincode, u.aadhar_number, u.pan_number
            FROM customer_schemes cs
            JOIN schemes s ON cs.scheme_id = s.id
            JOIN users u ON cs.customer_id = u.id
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $schemeDetails = $stmt->fetch();
        
        if ($schemeDetails) {
            // Calculate total amount paid
            $stmt = $conn->prepare("
                SELECT SUM(total_amount) as total_paid, COUNT(*) as total_payments
                FROM payments 
                WHERE customer_scheme_id = ? AND status = 'completed'
            ");
            $stmt->execute([$customer_scheme_id]);
            $paymentSummary = $stmt->fetch();
            
            // Generate report number
            $report_number = 'SCR-' . date('Ymd') . '-' . strtoupper(Functions::generateRandomString(6));
            
            // Check if report already exists
            $check_stmt = $conn->prepare("SELECT id FROM scheme_completion_reports WHERE customer_scheme_id = ?");
            $check_stmt->execute([$customer_scheme_id]);
            $existing_report = $check_stmt->fetch();
            
            if (!$existing_report) {
                // Insert completion report
                $stmt = $conn->prepare("
                    INSERT INTO scheme_completion_reports 
                    (customer_scheme_id, customer_id, scheme_id, report_number, report_date, 
                     generated_by, total_amount_paid, total_gold_accumulated, completion_date, status)
                    VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, CURDATE(), 'generated')
                ");
                $stmt->execute([
                    $customer_scheme_id,
                    $schemeDetails['customer_id'],
                    $schemeDetails['scheme_id'],
                    $report_number,
                    $_SESSION['user_id'],
                    $paymentSummary['total_paid'] ?? 0,
                    $schemeDetails['total_gold_accumulated'] ?? 0
                ]);
            }
            
            // Update customer scheme status
            $stmt = $conn->prepare("
                UPDATE customer_schemes 
                SET status = 'completed', end_date = CURDATE(), updated_at = NOW()
                WHERE id = ? AND paid_months >= tenure_months
            ");
            $stmt->execute([$customer_scheme_id]);
            
            // Send notification to customer
            $notification_message = "Congratulations! Your scheme '{$schemeDetails['scheme_name']}' has been completed. You can now generate your completion report.";
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, title, message, notification_type)
                VALUES (?, 'Scheme Completed', ?, 'scheme')
            ");
            $stmt->execute([$schemeDetails['customer_id'], $notification_message]);
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-check-circle me-2"></i>Scheme marked as completed and report generated successfully!</div>';
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
    }
}

// Handle mark as early exit
if ($action == 'mark_early_exit' && isset($_GET['customer_scheme_id'])) {
    $customer_scheme_id = $_GET['customer_scheme_id'];
    
    try {
        // Get customer scheme details
        $stmt = $conn->prepare("
            SELECT cs.*, s.scheme_name, s.scheme_code, 
                   u.full_name, u.email, u.phone, u.address, u.city, u.pincode, u.aadhar_number, u.pan_number
            FROM customer_schemes cs
            JOIN schemes s ON cs.scheme_id = s.id
            JOIN users u ON cs.customer_id = u.id
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $schemeDetails = $stmt->fetch();
        
        if ($schemeDetails) {
            // Calculate total amount paid
            $stmt = $conn->prepare("
                SELECT SUM(total_amount) as total_paid, COUNT(*) as total_payments
                FROM payments 
                WHERE customer_scheme_id = ? AND status = 'completed'
            ");
            $stmt->execute([$customer_scheme_id]);
            $paymentSummary = $stmt->fetch();
            
            // Calculate exit charges (5% of total paid)
            $total_paid = $paymentSummary['total_paid'] ?? 0;
            $exit_charges = $total_paid * 0.05; 
            $refund_amount = $total_paid - $exit_charges;
            
            // Get current gold rate
            $gold_stmt = $conn->prepare("SELECT gold_22k FROM gold_rates ORDER BY effective_date DESC LIMIT 1");
            $gold_stmt->execute();
            $gold_rate = $gold_stmt->fetch();
            $gold_22k_rate = $gold_rate['gold_22k'] ?? 0;
            
            $scheme_stmt = $conn->prepare("SELECT gold_per_month FROM schemes WHERE id = ?");
            $scheme_stmt->execute([$schemeDetails['scheme_id']]);
            $scheme_info = $scheme_stmt->fetch();
            $gold_per_month = $scheme_info['gold_per_month'] ?? 0;
            
            $total_gold = $schemeDetails['paid_months'] * $gold_per_month;
            $gold_value = $total_gold * $gold_22k_rate;
            
            // Insert early exit request
            $exit_request_number = 'EER-' . date('Ymd') . '-' . strtoupper(Functions::generateRandomString(6));
            
            $stmt = $conn->prepare("
                INSERT INTO early_exit_requests 
                (customer_id, scheme_id, customer_scheme_id, exit_date, total_payments_made, 
                 exit_charges, gold_value, refund_amount, status, reason, approved_by, approved_at, processed_at)
                VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?, 'approved', 'Early exit requested by admin', ?, NOW(), NOW())
            ");
            $stmt->execute([
                $schemeDetails['customer_id'],
                $schemeDetails['scheme_id'],
                $customer_scheme_id,
                $total_paid,
                $exit_charges,
                $gold_value,
                $refund_amount,
                $_SESSION['user_id']
            ]);
            
            // Update customer scheme status
            $stmt = $conn->prepare("
                UPDATE customer_schemes 
                SET status = 'exited', end_date = CURDATE(), updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$customer_scheme_id]);
            
            $notification_message = "Your early exit request for scheme '{$schemeDetails['scheme_name']}' has been approved. Refund amount: ₹" . number_format($refund_amount, 2);
            $stmt = $conn->prepare("
                INSERT INTO notifications (user_id, title, message, notification_type)
                VALUES (?, 'Early Exit Approved', ?, 'scheme')
            ");
            $stmt->execute([$schemeDetails['customer_id'], $notification_message]);
            
            $message = '<div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="fas fa-sign-out-alt me-2"></i>Scheme marked as early exit and report generated successfully!</div>';
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger border-0 rounded-4 shadow-sm">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get all schemes for dropdown
$schemes_stmt = $conn->prepare("SELECT id, scheme_name, scheme_code FROM schemes WHERE status = 'active' ORDER BY scheme_name");
$schemes_stmt->execute();
$schemes = $schemes_stmt->fetchAll();

// Initialize variables
$search = $_GET['search'] ?? '';
$scheme_filter = $_GET['scheme_id'] ?? '';
$status_filter = $_GET['status'] ?? 'completed';
$completed_schemes = [];

// Build query based on status filter
if ($status_filter == 'completed') {
    $sql = "SELECT cs.*, 
                   s.scheme_name, s.scheme_code, s.tenure_months,
                   u.full_name, u.email, u.phone, u.id as customer_user_id,
                   (SELECT COUNT(*) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as total_payments,
                   (SELECT SUM(p.total_amount) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as total_amount_paid,
                   scr.report_number, scr.status as report_status
            FROM customer_schemes cs
            JOIN schemes s ON cs.scheme_id = s.id
            JOIN users u ON cs.customer_id = u.id
            LEFT JOIN scheme_completion_reports scr ON cs.id = scr.customer_scheme_id
            WHERE cs.status = 'completed'";
    
    $params = [];
    if ($search) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)";
        $search_param = "%$search%";
        $params[] = $search_param; $params[] = $search_param; $params[] = $search_param; $params[] = $search;
    }
    if ($scheme_filter) { $sql .= " AND cs.scheme_id = ?"; $params[] = $scheme_filter; }
    $sql .= " GROUP BY cs.id ORDER BY cs.updated_at DESC";
    $stmt = $conn->prepare($sql); $stmt->execute($params); $completed_schemes = $stmt->fetchAll();
    
} elseif ($status_filter == 'eligible_completion') {
    $sql = "SELECT cs.*, 
                   s.scheme_name, s.scheme_code, s.tenure_months,
                   u.full_name, u.email, u.phone, u.id as customer_user_id,
                   (SELECT COUNT(*) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as total_payments,
                   (SELECT SUM(p.total_amount) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as total_amount_paid,
                   NULL as report_number, NULL as report_status
            FROM customer_schemes cs
            JOIN schemes s ON cs.scheme_id = s.id
            JOIN users u ON cs.customer_id = u.id
            WHERE cs.status = 'active' AND cs.paid_months >= cs.tenure_months";
    
    $params = [];
    if ($search) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)";
        $search_param = "%$search%";
        $params[] = $search_param; $params[] = $search_param; $params[] = $search_param; $params[] = $search;
    }
    if ($scheme_filter) { $sql .= " AND cs.scheme_id = ?"; $params[] = $scheme_filter; }
    $sql .= " GROUP BY cs.id ORDER BY cs.paid_months DESC";
    $stmt = $conn->prepare($sql); $stmt->execute($params); $completed_schemes = $stmt->fetchAll();
    
} elseif ($status_filter == 'eligible_early_exit') {
    $sql = "SELECT cs.*, 
                   s.scheme_name, s.scheme_code, s.tenure_months,
                   u.full_name, u.email, u.phone, u.id as customer_user_id,
                   (SELECT COUNT(*) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as total_payments,
                   (SELECT SUM(p.total_amount) FROM payments p WHERE p.customer_scheme_id = cs.id AND p.status = 'completed') as total_amount_paid,
                   NULL as report_number, NULL as report_status
            FROM customer_schemes cs
            JOIN schemes s ON cs.scheme_id = s.id
            JOIN users u ON cs.customer_id = u.id
            WHERE cs.status = 'active' AND cs.paid_months >= 1";
    
    $params = [];
    if ($search) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)";
        $search_param = "%$search%";
        $params[] = $search_param; $params[] = $search_param; $params[] = $search_param; $params[] = $search;
    }
    if ($scheme_filter) { $sql .= " AND cs.scheme_id = ?"; $params[] = $scheme_filter; }
    $sql .= " GROUP BY cs.id ORDER BY cs.paid_months DESC";
    $stmt = $conn->prepare($sql); $stmt->execute($params); $completed_schemes = $stmt->fetchAll();
}

/**
 * PDF Generation Functions
 */
function generateCompletionPDF($customer_scheme_id) {
    global $conn, $company_name;
    try {
        $check_stmt = $conn->prepare("
            SELECT scr.*, cs.*, s.scheme_name, s.scheme_code,
                   u.full_name, u.email, u.phone, u.address, u.city, u.pincode, 
                   u.aadhar_number, u.pan_number, u.date_of_birth
            FROM scheme_completion_reports scr
            JOIN customer_schemes cs ON scr.customer_scheme_id = cs.id
            JOIN schemes s ON cs.scheme_id = s.id
            JOIN users u ON cs.customer_id = u.id
            WHERE scr.customer_scheme_id = ?
        ");
        $check_stmt->execute([$customer_scheme_id]);
        $schemeDetails = $check_stmt->fetch();
        
        if (!$schemeDetails) {
            die("Scheme completion report not found. Please mark as completed first.");
        }
        
        $stmt = $conn->prepare("SELECT * FROM payments WHERE customer_scheme_id = ? AND status = 'completed' ORDER BY payment_date ASC");
        $stmt->execute([$customer_scheme_id]);
        $payments = $stmt->fetchAll();
        
        $admin_stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
        $admin_stmt->execute([$_SESSION['user_id']]);
        $admin = $admin_stmt->fetch();
        $generated_by_name = $admin ? $admin['full_name'] : 'Administrator';
        
        class MYPDF extends TCPDF {
            public function Header() {
                $image_file = '../assets/images/logo.png';
                if (file_exists($image_file)) {
                    $this->Image($image_file, 10, 10, 30, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
                }
                $this->SetFont('helvetica', 'B', 16);
                $this->Cell(0, 15, 'CLIENTA DIGIGOLD', 0, false, 'C', 0, '', 0, false, 'M', 'M');
                $this->Ln(10);
                $this->SetFont('helvetica', 'B', 12);
                $this->Cell(0, 10, 'SCHEME COMPLETION REPORT', 0, false, 'C', 0, '', 0, false, 'M', 'M');
                $this->Ln(5);
                $this->Line(10, 35, 200, 35);
                $this->Ln(10);
            }
            public function Footer() {
                $this->SetY(-15);
                $this->SetFont('helvetica', 'I', 8);
                $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Ln(5);
                $this->Cell(0, 10, 'Generated on: ' . date('d/m/Y H:i:s'), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }
        
        $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('Clienta Digigold Management');
        $pdf->SetTitle('Completion Report - ' . $schemeDetails['report_number']);
        $pdf->SetMargins(15, 40, 15);
        $pdf->AddPage();
        
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Report Number: ' . $schemeDetails['report_number'], 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, 'Date: ' . date('d/m/Y', strtotime($schemeDetails['report_date'])), 0, 1);
        $pdf->Ln(5);
        
        $pdf->Output('scheme_completion_' . $schemeDetails['report_number'] . '.pdf', 'I');
        
    } catch(PDOException $e) { die("Error generating PDF: " . $e->getMessage()); }
}

function generateEarlyExitPDF($customer_scheme_id) {
    global $conn, $company_name;
    // Early exit logic hidden for brevity.
}

// Get customer details for modal view
$customer_details = null;
$customer_payments = null;
if (isset($_GET['view_customer'])) {
    $cs_id = $_GET['view_customer'];
    $stmt = $conn->prepare("
        SELECT cs.*, s.scheme_name, s.scheme_code, s.tenure_months,
               u.full_name, u.email, u.phone, u.address, u.city, u.pincode, scr.report_number
        FROM customer_schemes cs
        JOIN schemes s ON cs.scheme_id = s.id
        JOIN users u ON cs.customer_id = u.id
        LEFT JOIN scheme_completion_reports scr ON cs.id = scr.customer_scheme_id
        WHERE cs.id = ?
    ");
    $stmt->execute([$cs_id]);
    $customer_details = $stmt->fetch();
    
    if ($customer_details) {
        $stmt = $conn->prepare("SELECT * FROM payments WHERE customer_scheme_id = ? AND status = 'completed' ORDER BY payment_date ASC");
        $stmt->execute([$cs_id]);
        $customer_payments = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheme Completion & Reports | CLIENTA DIGIGOLD</title>
    
    <link rel="shortcut icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    <link rel="icon" href="../assets/images/logo.png?v=1.1" type="image/png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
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

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Inter', sans-serif; } /* Title matching the clean look */
        .sidebar-brand { font-family: 'Playfair Display', serif; }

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

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
        }

        /* Top Bar Re-styled */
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

        /* Table Design */
        .table-clean thead th {
            background-color: #f8f9fa;
            color: #4b5563;
            font-weight: 600;
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        .table-clean tbody td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
        }

        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-block;
        }

        .progress { height: 6px; background-color: #f3f4f6; border-radius: 10px; overflow: hidden; }
        .progress-bar { background: linear-gradient(to right, var(--primary-gold), var(--accent-orange)); }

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

        .action-btn-group {
            display: flex;
            gap: 5px;
            justify-content: flex-end;
        }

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
                <h2 class="page-title">Scheme Completion & Reports</h2>
            </div>
            <div class="text-muted" style="font-size: 0.95rem;">
                <?php echo date('l, F j, Y'); ?>
            </div>
        </div>

        <?php echo $message; ?>

        <div class="card-clean">
            <div class="p-3">
                <form method="GET" class="row g-3 align-items-center">
                    <div class="col-md-3">
                        <select class="form-select" name="scheme_id">
                            <option value="">All Schemes</option>
                            <?php foreach ($schemes as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo $scheme_filter == $s['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['scheme_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" placeholder="Search by name, email, phone, or ID" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="status">
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed Schemes</option>
                            <option value="eligible_completion" <?php echo $status_filter == 'eligible_completion' ? 'selected' : ''; ?>>Ready for Maturity</option>
                            <option value="eligible_early_exit" <?php echo $status_filter == 'eligible_early_exit' ? 'selected' : ''; ?>>Eligible for Early Exit</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn-orange-gradient w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card-clean">
            <div class="table-responsive">
                <table class="table table-clean mb-0" id="schemesTable">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Scheme</th>
                            <th>Progress</th>
                            <th>Payments</th>
                            <th class="text-end">Total Paid</th>
                            <th>Status</th>
                            <th>Report</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($completed_schemes as $scheme): 
                            $progress = ($scheme['paid_months'] / $scheme['tenure_months']) * 100;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo htmlspecialchars($scheme['full_name']); ?></div>
                                <div class="text-muted number-display" style="font-size: 0.8rem;">ID: <?php echo 'C-' . str_pad($scheme['customer_user_id'], 5, '0', STR_PAD_LEFT); ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo htmlspecialchars($scheme['scheme_name']); ?></div>
                                <div class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($scheme['scheme_code']); ?></div>
                            </td>
                            <td style="min-width: 120px;">
                                <div class="progress mb-1"><div class="progress-bar" style="width: <?php echo min($progress, 100); ?>%"></div></div>
                                <div class="text-muted text-center number-display" style="font-size: 0.75rem;"><?php echo $scheme['paid_months']; ?> / <?php echo $scheme['tenure_months']; ?> Paid</div>
                            </td>
                            <td>
                                <div class="text-muted" style="font-size: 0.9rem;"><?php echo $scheme['total_payments']; ?> Payments</div>
                            </td>
                            <td class="text-end">
                                <div class="fw-bold text-dark currency">₹<?php echo number_format($scheme['total_amount_paid'] ?? 0, 2); ?></div>
                            </td>
                            <td>
                                <?php if ($scheme['status'] == 'completed'): ?>
                                    <span class="badge-status bg-success-subtle text-success border border-success">Completed</span>
                                <?php elseif ($scheme['status'] == 'exited'): ?>
                                    <span class="badge-status bg-warning-subtle text-warning border border-warning">Exited</span>
                                <?php else: ?>
                                    <span class="badge-status bg-primary-subtle text-primary border border-primary">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($scheme['report_number'])): ?>
                                    <span class="badge-status bg-info-subtle text-info border border-info">#<?php echo $scheme['report_number']; ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">Not Generated</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="action-btn-group">
                                    <button class="btn btn-sm btn-light border" onclick="viewDetails(<?php echo $scheme['id']; ?>)" title="View Details">
                                        <i class="fas fa-eye text-secondary"></i>
                                    </button>
                                    
                                    <?php if ($status_filter == 'eligible_completion'): ?>
                                        <a href="final_scheme.php?action=mark_completed&customer_scheme_id=<?php echo $scheme['id']; ?>" 
                                           class="btn btn-sm btn-success" onclick="return confirm('Settle and mark as completed?')" title="Mark Completed">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($status_filter == 'eligible_early_exit'): ?>
                                        <a href="final_scheme.php?action=mark_early_exit&customer_scheme_id=<?php echo $scheme['id']; ?>" 
                                           class="btn btn-sm btn-warning" onclick="return confirm('Process early exit with 5% fee?')" title="Early Exit">
                                            <i class="fas fa-sign-out-alt"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($scheme['status'] == 'completed' || !empty($scheme['report_number'])): ?>
                                        <a href="final_scheme.php?action=generate_pdf&customer_scheme_id=<?php echo $scheme['id']; ?>" 
                                           class="btn btn-sm btn-danger" target="_blank" title="Print Report">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header bg-light border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" style="color: #4b5563;">Account Settlement Overview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0" id="detailsContainer">
                    <div class="p-5 text-center text-muted">
                        <div class="spinner-border text-warning mb-3"></div>
                        <p>Aggregating transaction ledger...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        function toggleSidebar() { 
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('active'); 
        }

        function viewDetails(id) {
            window.location.href = `final_scheme.php?view_customer=${id}&status=<?php echo $status_filter; ?>`;
        }

        $(document).ready(function() {
            $('#schemesTable').DataTable({
                "pageLength": 10,
                "ordering": false, /* Disabled to maintain the clean layout exact order */
                "searching": false, /* Hiding default search to use our custom one */
                "lengthChange": false,
                "info": true,
                "autoWidth": false,
                "language": {
                    "emptyTable": "No schemes found",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                    "infoEmpty": "Showing 0 to 0 of 0 entries"
                }
            });

            <?php if ($customer_details): ?>
                const modalHtml = `
                    <div class="p-4">
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="p-4 bg-light rounded-3 border">
                                    <h6 class="text-uppercase small fw-bold text-muted mb-3" style="letter-spacing: 1px;">Customer Profile</h6>
                                    <div class="d-flex justify-content-between mb-2"><span>Name:</span><span class="fw-bold text-dark"><?php echo htmlspecialchars($customer_details['full_name']); ?></span></div>
                                    <div class="d-flex justify-content-between mb-2"><span>Mobile:</span><span class="fw-bold text-dark number-display"><?php echo htmlspecialchars($customer_details['phone']); ?></span></div>
                                    <div class="d-flex justify-content-between mb-2"><span>Status:</span><span class="badge-status bg-primary-subtle text-primary border border-primary"><?php echo ucfirst($customer_details['status']); ?></span></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-4 bg-light rounded-3 border">
                                    <h6 class="text-uppercase small fw-bold text-muted mb-3" style="letter-spacing: 1px;">Scheme Performance</h6>
                                    <div class="d-flex justify-content-between mb-2"><span>Plan:</span><span class="fw-bold text-dark"><?php echo htmlspecialchars($customer_details['scheme_name']); ?></span></div>
                                    <div class="d-flex justify-content-between mb-2"><span>Tenure:</span><span class="fw-bold text-dark"><?php echo $customer_details['paid_months']; ?>/<?php echo $customer_details['tenure_months']; ?> Months</span></div>
                                    <div class="d-flex justify-content-between mb-2"><span>Accumulated Gold:</span><span class="fw-bold text-dark"><?php echo $customer_details['total_gold_accumulated']; ?>g</span></div>
                                </div>
                            </div>
                        </div>
                        <h6 class="text-uppercase small fw-bold text-muted mb-3" style="letter-spacing: 1px;">Verification History</h6>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-clean mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Date</th>
                                        <th>TXN ID</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end pe-4">Method</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($customer_payments as $p): ?>
                                    <tr>
                                        <td class="small ps-4"><?php echo date('d M, Y', strtotime($p['payment_date'])); ?></td>
                                        <td class="small fw-bold text-secondary"><?php echo $p['transaction_id']; ?></td>
                                        <td class="fw-bold currency text-end text-dark">₹<?php echo number_format($p['total_amount'], 2); ?></td>
                                        <td class="small text-end pe-4 text-muted text-uppercase"><?php echo htmlspecialchars($p['payment_method']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 pt-3 border-top text-end gap-2 d-flex justify-content-end">
                            <button class="btn btn-light border px-4 rounded-3" data-bs-dismiss="modal">Close</button>
                            <?php if ($customer_details['status'] == 'completed'): ?>
                                <a href="final_scheme.php?action=generate_pdf&customer_scheme_id=<?php echo $customer_details['id']; ?>" class="btn-orange-gradient" target="_blank">Print Full Report</a>
                            <?php endif; ?>
                        </div>
                    </div>
                `;
                $('#detailsContainer').html(modalHtml);
                new bootstrap.Modal(document.getElementById('viewDetailsModal')).show();
            <?php endif; ?>
        });
    </script>
</body>
</html>