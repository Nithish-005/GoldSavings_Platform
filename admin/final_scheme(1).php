<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Define TCPDF path for PDF generation
define('TCPDF_PATH', '../vendor/tcpdf/');
require_once TCPDF_PATH . 'tcpdf.php';
// Handle actions
$action = $_GET['action'] ?? '';
$message = '';

// Handle PDF generation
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
            
            $message = '<div class="alert alert-success">Scheme marked as completed and report generated successfully!</div>';
        }
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get all completed schemes
$search = $_GET['search'] ?? '';
$scheme_filter = $_GET['scheme_id'] ?? '';
$status_filter = $_GET['status'] ?? 'completed';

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
        WHERE cs.paid_months >= cs.tenure_months";

$params = [];

if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search;
}

if ($scheme_filter) {
    $sql .= " AND cs.scheme_id = ?";
    $params[] = $scheme_filter;
}

if ($status_filter == 'completed') {
    $sql .= " AND cs.status = 'completed'";
} elseif ($status_filter == 'eligible') {
    $sql .= " AND cs.status = 'active' AND cs.paid_months >= cs.tenure_months";
}

$sql .= " ORDER BY cs.updated_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$completed_schemes = $stmt->fetchAll();

// Get all schemes for dropdown
$schemes_stmt = $conn->prepare("SELECT id, scheme_name, scheme_code FROM schemes WHERE status = 'active' ORDER BY scheme_name");
$schemes_stmt->execute();
$schemes = $schemes_stmt->fetchAll();

// Function to generate PDF
function generateCompletionPDF($customer_scheme_id) {
    global $conn;
    
    try {
        // Get complete scheme details
        $stmt = $conn->prepare("
            SELECT cs.*, 
           s.scheme_name, s.scheme_code, s.scheme_type, s.description,
           u.full_name, u.email, u.phone, u.address, u.city, u.pincode, 
           u.aadhar_number, u.pan_number, u.date_of_birth,
           gr.gold_22k, gr.gold_24k,
           scr.report_number, scr.report_date, scr.total_amount_paid,
           scr.total_gold_accumulated, scr.completion_date,
           admin_user.full_name as generated_by_name
    FROM customer_schemes cs
    JOIN schemes s ON cs.scheme_id = s.id
    JOIN users u ON cs.customer_id = u.id
    LEFT JOIN gold_rates gr ON DATE(cs.end_date) = gr.effective_date
    LEFT JOIN scheme_completion_reports scr ON cs.id = scr.customer_scheme_id
    LEFT JOIN users admin_user ON scr.generated_by = admin_user.id
    WHERE cs.id = ?
    ORDER BY gr.effective_date DESC
    LIMIT 1
        ");
        $stmt->execute([$customer_scheme_id]);
        $schemeDetails = $stmt->fetch();
        
        if (!$schemeDetails) {
            die("Scheme not found");
        }
        
        // Get all payments
        $stmt = $conn->prepare("
            SELECT p.* FROM payments p 
            WHERE p.customer_scheme_id = ? AND p.status = 'completed'
            ORDER BY p.payment_date ASC
        ");
        $stmt->execute([$customer_scheme_id]);
        $payments = $stmt->fetchAll();
        
        // Create new PDF document
        class MYPDF extends TCPDF {
            // Page header
            public function Header() {
                // Logo
                $image_file = '../assets/images/logo.png';
                if (file_exists($image_file)) {
                    $this->Image($image_file, 10, 10, 30, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
                }
                
                // Company name
                $this->SetFont('helvetica', 'B', 16);
                $this->Cell(0, 15, 'CLIENTA DIGIGOLD', 0, false, 'C', 0, '', 0, false, 'M', 'M');
                $this->Ln(10);
                
                // Title
                $this->SetFont('helvetica', 'B', 12);
                $this->Cell(0, 10, 'SCHEME COMPLETION REPORT', 0, false, 'C', 0, '', 0, false, 'M', 'M');
                $this->Ln(5);
                
                // Line break
                $this->Line(10, 35, 200, 35);
                $this->Ln(10);
            }
            
            // Page footer
            public function Footer() {
                // Position at 15 mm from bottom
                $this->SetY(-15);
                // Set font
                $this->SetFont('helvetica', 'I', 8);
                // Page number
                $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Ln(5);
                $this->Cell(0, 10, 'Generated on: ' . date('d/m/Y H:i:s'), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }
        
        // Create PDF
        $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('CLIENTA DIGIGOLD');
        $pdf->SetAuthor('CLIENTA DIGIGOLD');
        $pdf->SetTitle('Scheme Completion Report - ' . $schemeDetails['report_number']);
        $pdf->SetSubject('Scheme Completion');
        
        // Set margins
        $pdf->SetMargins(15, 40, 15);
        $pdf->SetHeaderMargin(10);
        $pdf->SetFooterMargin(10);
        
        // Add a page
        $pdf->AddPage();
        
        // Set font
        $pdf->SetFont('helvetica', '', 10);
        
        // Report header
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Report Number: ' . $schemeDetails['report_number'], 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, 'Date: ' . date('d/m/Y', strtotime($schemeDetails['report_date'])), 0, 1);
        $pdf->Ln(5);
        
        // Customer Details
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 10, 'CUSTOMER DETAILS', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $customer_details = array(
            array('Full Name', $schemeDetails['full_name']),
            array('Email', $schemeDetails['email']),
            array('Phone', $schemeDetails['phone']),
            array('Address', $schemeDetails['address']),
            array('City', $schemeDetails['city']),
            array('Pincode', $schemeDetails['pincode']),
            array('Aadhar Number', $schemeDetails['aadhar_number']),
            array('PAN Number', $schemeDetails['pan_number']),
            array('Date of Birth', $schemeDetails['date_of_birth'])
        );
        
        foreach ($customer_details as $detail) {
            $pdf->Cell(40, 6, $detail[0] . ':', 0, 0);
            $pdf->Cell(0, 6, $detail[1], 0, 1);
        }
        
        $pdf->Ln(10);
        
        // Scheme Details
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 10, 'SCHEME DETAILS', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $scheme_details = array(
            array('Scheme Name', $schemeDetails['scheme_name']),
            array('Scheme Code', $schemeDetails['scheme_code']),
            array('Scheme Type', ucfirst($schemeDetails['scheme_type'])),
            array('Monthly Amount', 'Rs.' . number_format($schemeDetails['monthly_amount'], 2)),
            array('Tenure', $schemeDetails['tenure_months'] . ' months'),
            array('Start Date', date('d/m/Y', strtotime($schemeDetails['start_date']))),
            array('Completion Date', date('d/m/Y', strtotime($schemeDetails['completion_date']))),
            array('Total Amount Paid', 'Rs.' . number_format($schemeDetails['total_amount_paid'], 2)),
            array('Total Gold Accumulated', $schemeDetails['total_gold_accumulated'] . ' grams')
        );
        
        foreach ($scheme_details as $detail) {
            $pdf->Cell(50, 6, $detail[0] . ':', 0, 0);
            $pdf->Cell(0, 6, $detail[1], 0, 1);
        }
        
        $pdf->Ln(10);
        
        // Payment History
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 10, 'PAYMENT HISTORY', 0, 1, 'L');
        
        // Create payment table header
        $pdf->SetFillColor(240, 240, 240);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(15, 8, 'Sr.No', 1, 0, 'C', 1);
        $pdf->Cell(30, 8, 'Payment Date', 1, 0, 'C', 1);
        $pdf->Cell(30, 8, 'Transaction ID', 1, 0, 'C', 1);
        $pdf->Cell(25, 8, 'Amount', 1, 0, 'C', 1);
        $pdf->Cell(30, 8, 'GST', 1, 0, 'C', 1);
        $pdf->Cell(30, 8, 'Total', 1, 0, 'C', 1);
        $pdf->Cell(30, 8, 'Payment Method', 1, 1, 'C', 1);
        
        $pdf->SetFont('helvetica', '', 9);
        $counter = 1;
        $total_amount = 0;
        
        foreach ($payments as $payment) {
            $pdf->Cell(15, 7, $counter, 1, 0, 'C');
            $pdf->Cell(30, 7, date('d/m/Y', strtotime($payment['payment_date'])), 1, 0, 'C');
            $pdf->Cell(30, 7, $payment['transaction_id'], 1, 0, 'C');
            $pdf->Cell(25, 7, 'Rs.' . number_format($payment['amount'], 2), 1, 0, 'R');
            $pdf->Cell(30, 7, 'Rs.' . number_format($payment['gst_amount'], 2), 1, 0, 'R');
            $pdf->Cell(30, 7, 'Rs.' . number_format($payment['total_amount'], 2), 1, 0, 'R');
            $pdf->Cell(30, 7, ucfirst($payment['payment_method']), 1, 1, 'C');
            
            $total_amount += $payment['total_amount'];
            $counter++;
        }
        
        // Total row
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(100, 7, 'TOTAL', 1, 0, 'R', 1);
        $pdf->Cell(30, 7, 'Rs.' . number_format($total_amount, 2), 1, 1, 'R', 1);
        
        $pdf->Ln(15);
        
        // Declaration Section
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 10, 'DECLARATION', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        
        $declaration = "I, " . $schemeDetails['full_name'] . ", hereby declare that:\n\n";
        $declaration .= "1. I have completed all payments for the scheme '" . $schemeDetails['scheme_name'] . "'.\n";
        $declaration .= "2. I have received all necessary information about the scheme completion.\n";
        $declaration .= "3. I acknowledge the receipt of the total gold accumulated: " . $schemeDetails['total_gold_accumulated'] . " grams.\n";
        $declaration .= "4. I have no further claims or dues regarding this scheme.\n\n";
        $declaration .= "This completes the scheme successfully.";
        
        $pdf->MultiCell(0, 6, $declaration, 0, 'L');
        
        $pdf->Ln(20);
        
        // Signature section
        $pdf->Cell(90, 6, '_________________________', 0, 0, 'C');
        $pdf->Cell(90, 6, '_________________________', 0, 1, 'C');
        $pdf->Cell(90, 6, 'Customer Signature', 0, 0, 'C');
        $pdf->Cell(90, 6, 'Authorized Signatory', 0, 1, 'C');
        $pdf->Cell(90, 6, $schemeDetails['full_name'], 0, 0, 'C');
        $pdf->Cell(90, 6, $schemeDetails['generated_by_name'] ?? 'Administrator', 0, 1, 'C');
        $pdf->Cell(90, 6, date('d/m/Y'), 0, 0, 'C');
        $pdf->Cell(90, 6, date('d/m/Y'), 0, 1, 'C');
        
        // Close and output PDF
        $filename = 'scheme_completion_' . $schemeDetails['report_number'] . '.pdf';
        $pdf->Output($filename, 'I');
        
    } catch(PDOException $e) {
        die("Error generating PDF: " . $e->getMessage());
    }
}

// Get customer details for modal view
$customer_details = null;
$customer_payments = null;
if (isset($_GET['view_customer']) && isset($_GET['scheme_id'])) {
    $customer_scheme_id = $_GET['view_customer'];
    
    $stmt = $conn->prepare("
        SELECT cs.*, 
               s.scheme_name, s.scheme_code, s.description, s.tenure_months,
               u.full_name, u.email, u.phone, u.address, u.city, u.pincode, 
               u.aadhar_number, u.pan_number, u.date_of_birth,
               scr.report_number, scr.report_date, scr.status as report_status
        FROM customer_schemes cs
        JOIN schemes s ON cs.scheme_id = s.id
        JOIN users u ON cs.customer_id = u.id
        LEFT JOIN scheme_completion_reports scr ON cs.id = scr.customer_scheme_id
        WHERE cs.id = ?
    ");
    $stmt->execute([$customer_scheme_id]);
    $customer_details = $stmt->fetch();
    
    if ($customer_details) {
        $stmt = $conn->prepare("
            SELECT * FROM payments 
            WHERE customer_scheme_id = ? AND status = 'completed'
            ORDER BY payment_date ASC
        ");
        $stmt->execute([$customer_scheme_id]);
        $customer_payments = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheme Completion & Reports | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary-red: #DC2626;
            --primary-amber: #F59E0B;
            --primary-yellow: #FCD34D;
            --light-gray: #F9FAFB;
            --medium-gray: #E5E7EB;
            --text-gray: #4B5563;
            --sidebar-width: 250px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-gray);
            background-color: #ffffff;
            overflow-x: hidden;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1f2937, #111827);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            transition: transform 0.3s ease;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }

        .top-bar {
            background-color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-red);
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-red), var(--primary-amber));
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #b91c1c, #d97706);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.2);
        }

        .table thead th {
            border-top: none;
            background-color: var(--light-gray);
            color: var(--text-gray);
            font-weight: 600;
            padding: 12px 16px;
            border-bottom: 2px solid var(--medium-gray);
        }

        .badge {
            padding: 6px 12px;
            font-weight: 500;
            border-radius: 20px;
        }
        
        .progress {
            height: 10px;
            margin-top: 5px;
        }
        
        .payment-table th {
            background-color: #f8f9fa;
        }
        
        .customer-info-card {
            border-left: 4px solid var(--primary-amber);
            background-color: #fff9ed;
        }
        
        .scheme-info-card {
            border-left: 4px solid var(--primary-red);
            background-color: #fef2f2;
        }
        
        .action-buttons .btn {
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
         /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1f2937, #111827);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            transition: transform 0.3s ease;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .sidebar-brand span {
            color: var(--primary-amber);
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: var(--primary-amber);
        }

        .nav-link i {
            width: 24px;
            margin-right: 10px;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'?>
    
    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1>Scheme Completion & Reports</h1>
            <div class="d-flex align-items-center">
                <span class="me-3 d-none d-md-block"><?php echo date('l, F j, Y'); ?></span>
            </div>
        </div>
        
        <?php echo $message; ?>
        
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <select class="form-select" name="scheme_id">
                            <option value="">All Schemes</option>
                            <?php foreach ($schemes as $scheme): ?>
                                <option value="<?php echo $scheme['id']; ?>" 
                                    <?php echo $scheme_filter == $scheme['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($scheme['scheme_name'] . ' (' . $scheme['scheme_code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search by name, email, phone, or ID" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed Only</option>
                            <option value="eligible" <?php echo $status_filter == 'eligible' ? 'selected' : ''; ?>>Eligible for Completion</option>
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
                    <table class="table table-hover" id="schemesTable">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Scheme</th>
                                <th>Progress</th>
                                <th>Payments</th>
                                <th>Total Paid</th>
                                <th>Status</th>
                                <th>Report</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($completed_schemes)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No completed schemes found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($completed_schemes as $scheme): 
                                    $progress_percentage = ($scheme['paid_months'] / $scheme['tenure_months']) * 100;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($scheme['full_name']); ?></strong><br>
                                        <small class="text-muted">ID: <?php echo $scheme['customer_user_id']; ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($scheme['email']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($scheme['scheme_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($scheme['scheme_code']); ?></small><br>
                                        <small class="text-muted"><?php echo $scheme['tenure_months']; ?> months</small>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between">
                                            <span><?php echo $scheme['paid_months']; ?>/<?php echo $scheme['tenure_months']; ?></span>
                                            <span><?php echo number_format($progress_percentage, 0); ?>%</span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar 
                                                <?php echo $progress_percentage == 100 ? 'bg-success' : 'bg-warning'; ?>" 
                                                 style="width: <?php echo min($progress_percentage, 100); ?>%">
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo $scheme['total_payments']; ?> payments
                                        </span>
                                    </td>
                                    <td>
                                        <strong>Rs.<?php echo number_format($scheme['total_amount_paid'] ?? 0, 2); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $scheme['status'] == 'completed' ? 'bg-success' : 
                                                   ($scheme['status'] == 'active' ? 'bg-primary' : 'bg-secondary'); 
                                        ?>">
                                            <?php echo ucfirst($scheme['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($scheme['report_number']): ?>
                                            <span class="badge bg-info">
                                                <?php echo $scheme['report_number']; ?>
                                            </span><br>
                                            <small class="text-muted"><?php echo ucfirst($scheme['report_status']); ?></small>
                                        <?php else: ?>
                                            <span class="badge bg-warning">No Report</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" data-bs-target="#viewCustomerModal"
                                                    onclick="viewCustomer(<?php echo $scheme['id']; ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            
                                            <?php if ($scheme['status'] == 'active' && $scheme['paid_months'] >= $scheme['tenure_months']): ?>
                                                <a href="final_scheme.php?action=mark_completed&customer_scheme_id=<?php echo $scheme['id']; ?>" 
                                                   class="btn btn-sm btn-success"
                                                   onclick="return confirm('Mark this scheme as completed?')">
                                                    <i class="fas fa-check-circle"></i> Complete
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($scheme['status'] == 'completed'): ?>
                                                <a href="final_scheme.php?action=generate_pdf&customer_scheme_id=<?php echo $scheme['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   target="_blank">
                                                    <i class="fas fa-file-pdf"></i> PDF
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="viewCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Customer & Scheme Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="customerDetailsContent">
                    </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }

        // View customer details
        function viewCustomer(customerSchemeId) {
            $.ajax({
                url: 'final_scheme.php',
                type: 'GET',
                data: {
                    view_customer: customerSchemeId,
                    scheme_id: <?php echo $scheme_filter ?: '""'; ?>
                },
                success: function(response) {
                    // This is a workaround since we can't directly get the data
                    // In production, you might want to create a separate endpoint
                    location.href = 'final_scheme.php?view_customer=' + customerSchemeId + 
                                    '&scheme_id=<?php echo $scheme_filter; ?>' +
                                    '&search=<?php echo urlencode($search); ?>' +
                                    '&status=<?php echo $status_filter; ?>';
                }
            });
        }

        // Initialize DataTable
        $(document).ready(function() {
            $('#schemesTable').DataTable({
                "pageLength": 10,
                "ordering": true,
                "searching": true,
                "info": true,
                "autoWidth": false
            });
            
            // If we have customer details from GET request, show modal
            <?php if ($customer_details): ?>
                showCustomerModal();
            <?php endif; ?>
        });
        
        function showCustomerModal() {
            const modal = new bootstrap.Modal(document.getElementById('viewCustomerModal'));
            
            // Build customer details HTML
            let html = `
                <div class="row">
                    <div class="col-md-6">
                        <div class="card customer-info-card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-user me-2"></i>Customer Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tr>
                                        <th width="40%">Full Name:</th>
                                        <td><?php echo htmlspecialchars($customer_details['full_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Email:</th>
                                        <td><?php echo htmlspecialchars($customer_details['email'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Phone:</th>
                                        <td><?php echo htmlspecialchars($customer_details['phone'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Address:</th>
                                        <td><?php echo htmlspecialchars($customer_details['address'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>City:</th>
                                        <td><?php echo htmlspecialchars($customer_details['city'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Aadhar:</th>
                                        <td><?php echo htmlspecialchars($customer_details['aadhar_number'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>PAN:</th>
                                        <td><?php echo htmlspecialchars($customer_details['pan_number'] ?? 'N/A'); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card scheme-info-card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>Scheme Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tr>
                                        <th width="40%">Scheme Name:</th>
                                        <td><?php echo htmlspecialchars($customer_details['scheme_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Scheme Code:</th>
                                        <td><?php echo htmlspecialchars($customer_details['scheme_code'] ?? 'N/A'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Start Date:</th>
                                        <td><?php echo date('d/m/Y', strtotime($customer_details['start_date'] ?? 'now')); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Tenure:</th>
                                        <td><?php echo $customer_details['tenure_months'] ?? 0; ?> months</td>
                                    </tr>
                                    <tr>
                                        <th>Paid Months:</th>
                                        <td><?php echo $customer_details['paid_months'] ?? 0; ?> months</td>
                                    </tr>
                                    <tr>
                                        <th>Status:</th>
                                        <td>
                                            <span class="badge ${<?php echo $customer_details['status'] == 'completed' ? 'bg-success' : 'bg-primary'; ?>}">
                                                <?php echo ucfirst($customer_details['status'] ?? 'N/A'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php if ($customer_details['report_number']): ?>
                                    <tr>
                                        <th>Report No:</th>
                                        <td><?php echo $customer_details['report_number']; ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-history me-2"></i>Payment History</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm payment-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Transaction ID</th>
                                        <th>Amount</th>
                                        <th>GST</th>
                                        <th>Total</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;
            
            <?php if ($customer_payments): 
                $counter = 1;
                $total_amount = 0;
                foreach ($customer_payments as $payment): 
                    $total_amount += $payment['total_amount'];
            ?>
                html += `
                    <tr>
                        <td><?php echo $counter++; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?></td>
                        <td><?php echo $payment['transaction_id']; ?></td>
                        <td>Rs.<?php echo number_format($payment['amount'], 2); ?></td>
                        <td>Rs.<?php echo number_format($payment['gst_amount'], 2); ?></td>
                        <td>Rs.<?php echo number_format($payment['total_amount'], 2); ?></td>
                        <td><?php echo ucfirst($payment['payment_method']); ?></td>
                        <td>
                            <span class="badge bg-success">Completed</span>
                        </td>
                    </tr>
                `;
            <?php endforeach; ?>
            
            html += `
                                </tbody>
                                <tfoot>
                                    <tr class="table-active">
                                        <th colspan="5" class="text-end">Total Paid:</th>
                                        <th colspan="3">Rs.<?php echo number_format($total_amount, 2); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="mt-3 text-center">
                    <?php if ($customer_details['status'] == 'active' && $customer_details['paid_months'] >= $customer_details['tenure_months']): ?>
                        <a href="final_scheme.php?action=mark_completed&customer_scheme_id=<?php echo $customer_details['id']; ?>" 
                           class="btn btn-success me-2"
                           onclick="return confirm('Mark this scheme as completed?')">
                            <i class="fas fa-check-circle me-1"></i> Mark as Completed
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($customer_details['status'] == 'completed'): ?>
                        <a href="final_scheme.php?action=generate_pdf&customer_scheme_id=<?php echo $customer_details['id']; ?>" 
                           class="btn btn-danger me-2"
                           target="_blank">
                            <i class="fas fa-file-pdf me-1"></i> Generate PDF Report
                        </a>
                    <?php endif; ?>
                    
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            `;
            
            <?php else: ?>
                html += `
                    <tr>
                        <td colspan="8" class="text-center">No payment records found</td>
                    </tr>
                `;
            <?php endif; ?>
            
            document.getElementById('customerDetailsContent').innerHTML = html;
            modal.show();
        }
        
        // Auto-close modal when navigating away
        document.getElementById('viewCustomerModal').addEventListener('hidden.bs.modal', function () {
            // Remove the view parameters from URL
            if (window.history.replaceState) {
                const url = new URL(window.location);
                url.searchParams.delete('view_customer');
                url.searchParams.delete('scheme_id');
                window.history.replaceState({}, '', url);
            }
        });
        
    </script>
    
</body>
</html>