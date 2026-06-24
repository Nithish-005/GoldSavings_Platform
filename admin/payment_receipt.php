<?php
/**
 * Clienta Digigold - Premium Payment Receipt Redesign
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

// Check if payment ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: payments.php');
    exit();
}

$payment_id = $_GET['id'];

// Get payment details with customer and scheme information
$stmt = $conn->prepare("
    SELECT p.*, 
           u.full_name as customer_name, u.email as customer_email, u.phone as customer_phone,
           u.address as customer_address, u.city as customer_city, u.pincode as customer_pincode,
           u.aadhar_number as customer_aadhar, u.pan_number as customer_pan,
           s.scheme_name, s.scheme_code, s.tenure_months, s.gold_per_month,
           cs.enrollment_date, cs.paid_months
    FROM payments p
    JOIN users u ON p.customer_id = u.id
    JOIN schemes s ON p.scheme_id = s.id
    JOIN customer_schemes cs ON p.customer_scheme_id = cs.id
    WHERE p.id = ?
");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: payments.php');
    exit();
}

// Get current admin user's name from session
$admin_id = $_SESSION['user_id'] ?? 0;
$admin_stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
$admin_stmt->execute([$admin_id]);
$admin_user = $admin_stmt->fetch();
$payment['generated_by_name'] = $admin_user ? $admin_user['full_name'] : 'Administrator';

// Handle PDF generation
if (isset($_GET['action']) && $_GET['action'] == 'generate_pdf' && class_exists('TCPDF')) {
    generateReceiptPDF($payment_id, $payment);
    exit();
}

/**
 * Function to generate PDF receipt using TCPDF
 */
function generateReceiptPDF($payment_id, $payment_data) {
    global $conn, $company_name, $company_address, $company_phone, $company_email;
    
    $settings_stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('company_name', 'company_address', 'company_phone', 'company_email')");
    $settings_stmt->execute();
    $settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $display_name = $settings['company_name'] ?? $company_name;
    $display_address = $settings['company_address'] ?? $company_address;
    $display_phone = $settings['company_phone'] ?? $company_phone;
    $display_email = $settings['company_email'] ?? $company_email;
    
    class PAYMENT_RECEIPT_PDF extends TCPDF {
        public function Header() {
            $this->SetY(10);
            $this->SetFont('helvetica', 'B', 18);
            $this->SetTextColor(136, 19, 55); 
            $this->Cell(0, 10, 'PAYMENT RECEIPT', 0, 1, 'C');
            $this->SetDrawColor(180, 148, 31); 
            $this->Line(15, 22, 195, 22);
        }
        public function Footer() {
            $this->SetY(-20);
            $this->SetFont('helvetica', 'I', 8);
            $this->SetTextColor(100);
            $this->Cell(0, 10, 'This is a computer generated receipt. Valid only with official store verification.', 0, 1, 'C');
            $this->Cell(0, 5, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, 0, 'C');
        }
    }
    
    $pdf = new PAYMENT_RECEIPT_PDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator('Clienta Digigold Management');
    $pdf->SetTitle('Receipt - ' . $payment_data['transaction_id']);
    $pdf->SetMargins(15, 30, 15);
    $pdf->AddPage();
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetTextColor(0);
    $pdf->Cell(0, 8, strtoupper($display_name), 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, $display_address, 0, 1, 'C');
    $pdf->Cell(0, 5, 'Phone: ' . $display_phone . ' | Email: ' . $display_email, 0, 1, 'C');
    $pdf->Ln(8);
    
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(90, 8, ' TRANSACTION DETAILS', 0, 0, 'L', 1);
    $pdf->Cell(90, 8, ' CUSTOMER INFO', 0, 1, 'L', 1);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(40, 7, 'Receipt No:', 0, 0);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(50, 7, $payment_data['transaction_id'], 0, 0);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(30, 7, 'Name:', 0, 0);
    $pdf->Cell(60, 7, $payment_data['customer_name'], 0, 1);
    
    $pdf->Cell(40, 7, 'Date:', 0, 0);
    $pdf->Cell(50, 7, date('d-m-Y', strtotime($payment_data['payment_date'])), 0, 0);
    $pdf->Cell(30, 7, 'Mobile:', 0, 0);
    $pdf->Cell(60, 7, $payment_data['customer_phone'], 0, 1);
    
    $pdf->Cell(40, 7, 'Method:', 0, 0);
    $pdf->Cell(50, 7, strtoupper($payment_data['payment_method']), 0, 0);
    $pdf->Cell(30, 7, 'Scheme:', 0, 0);
    $pdf->Cell(60, 7, $payment_data['scheme_name'] . ' (' . $payment_data['scheme_code'] . ')', 0, 1);
    $pdf->Ln(8);

    $pdf->SetFillColor(136, 19, 55); 
    $pdf->SetTextColor(255);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(130, 10, ' Description', 1, 0, 'L', 1);
    $pdf->Cell(50, 10, 'Amount (Rs.) ', 1, 1, 'R', 1);
    
    $pdf->SetTextColor(0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(130, 10, ' Monthly Scheme Installment (Month '.$payment_data['paid_months'].')', 1, 0, 'L');
    $pdf->Cell(50, 10, number_format($payment_data['amount'], 2) . ' ', 1, 1, 'R');
    
    $pdf->Cell(130, 10, ' GST & Processing Charges (3%)', 1, 0, 'L');
    $pdf->Cell(50, 10, number_format($payment_data['gst_amount'], 2) . ' ', 1, 1, 'R');
    
    if($payment_data['late_fee'] > 0) {
        $pdf->Cell(130, 10, ' Late Payment Fee', 1, 0, 'L');
        $pdf->Cell(50, 10, number_format($payment_data['late_fee'], 2) . ' ', 1, 1, 'R');
    }
    
    $pdf->SetFillColor(255, 253, 245); 
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(130, 12, ' TOTAL AMOUNT PAID', 1, 0, 'L', 1);
    $pdf->SetTextColor(136, 19, 55);
    $pdf->Cell(50, 12, 'Rs. ' . number_format($payment_data['total_amount'], 2) . ' ', 1, 1, 'R', 1);
    
    $pdf->Ln(5);
    $pdf->SetTextColor(0);
    $pdf->SetFont('helvetica', 'I', 9);
    $words = numberToWords($payment_data['total_amount']);
    $pdf->Cell(0, 10, 'Amount in Words: ' . $words . ' Only', 0, 1, 'L');
    
    $pdf->Ln(20);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(90, 5, '__________________________', 0, 0, 'C');
    $pdf->Cell(90, 5, '__________________________', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(90, 5, 'Member Signature', 0, 0, 'C');
    $pdf->Cell(90, 5, 'Authorized Signatory', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(90, 5, $payment_data['customer_name'], 0, 0, 'C');
    $pdf->Cell(90, 5, $display_name, 0, 1, 'C');
    
    $pdf->Output('receipt_' . $payment_data['transaction_id'] . '.pdf', 'D');
}

/**
 * Function to convert number to words
 */
function numberToWords($num) {
    $ones = array(1 => "One", 2 => "Two", 3 => "Three", 4 => "Four", 5 => "Five", 6 => "Six", 7 => "Seven", 8 => "Eight", 9 => "Nine", 10 => "Ten", 11 => "Eleven", 12 => "Twelve", 13 => "Thirteen", 14 => "Fourteen", 15 => "Fifteen", 16 => "Sixteen", 17 => "Seventeen", 18 => "Eighteen", 19 => "Nineteen");
    $tens = array(2 => "Twenty", 3 => "Thirty", 4 => "Forty", 5 => "Fifty", 6 => "Sixty", 7 => "Seventy", 8 => "Eighty", 9 => "Ninety");
    
    $crores = floor($num / 10000000); $num -= $crores * 10000000;
    $lakhs = floor($num / 100000); $num -= $lakhs * 100000;
    $thousands = floor($num / 1000); $num -= $thousands * 1000;
    $hundreds = floor($num / 100); $num -= $hundreds * 100;
    $tens_units = (int)$num;
    $words = array();
    if ($crores > 0) $words[] = numberToWords($crores) . " Crore";
    if ($lakhs > 0) $words[] = numberToWords($lakhs) . " Lakh";
    if ($thousands > 0) $words[] = numberToWords($thousands) . " Thousand";
    if ($hundreds > 0) $words[] = numberToWords($hundreds) . " Hundred";
    if ($tens_units > 0) {
        if ($tens_units < 20) $words[] = $ones[$tens_units];
        else { $words[] = $tens[floor($tens_units / 10)]; $rem = $tens_units % 10; if ($rem > 0) $words[] = $ones[$rem]; }
    }
    $result = implode(" ", $words);
    return $result ? $result . " Rupees" : "Zero Rupees";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt | <?php echo htmlspecialchars($payment['transaction_id']); ?></title>
    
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
        }

        .currency, .number-display, .table td, .stat-value, .receipt-id {
            font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
            font-weight: 700;
        }

        h1, h2, h3, h4, .sidebar-brand { font-family: 'Playfair Display', serif; }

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

        .top-bar {
            background: white;
            padding: 15px 30px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Receipt Card Design */
        .receipt-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.05);
            max-width: 850px;
            margin: 0 auto;
            overflow: hidden;
            border: 1px solid #E2E8F0;
            position: relative;
        }

        .receipt-header-premium {
            background: linear-gradient(135deg, var(--primary-red) 0%, #be123c 100%);
            padding: 40px;
            color: white;
            text-align: center;
            position: relative;
        }

        .receipt-watermark {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 120px;
            font-weight: 900;
            color: rgba(255,255,255,0.05);
            pointer-events: none;
            text-transform: uppercase;
        }

        .receipt-body { padding: 50px; }

        .section-header {
            font-weight: 700;
            color: var(--primary-red);
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        .section-header::after { content: ''; flex: 1; height: 1px; background: #E2E8F0; margin-left: 15px; }

        .info-label { color: #64748B; font-weight: 600; font-size: 0.85rem; margin-bottom: 2px; }
        .info-value { color: #0F172A; font-weight: 700; font-size: 1rem; margin-bottom: 20px; }

        .amount-highlight-box {
            background: linear-gradient(135deg, #FFFDF5 0%, #FFF9E6 100%);
            border: 1px solid #FEF3C7;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            margin: 40px 0;
        }

        .total-amount-val { font-size: 3.2rem; color: var(--primary-red); font-weight: 800; line-height: 1; margin-bottom: 10px; }

        .table-receipt thead th {
            background-color: transparent;
            border-bottom: 2px solid #F1F5F9;
            color: #64748B;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .table-receipt td { padding: 18px 0; border-bottom: 1px solid #F1F5F9; font-weight: 600; }

        .sig-line { border-top: 1.5px solid #CBD5E1; width: 180px; margin: 60px auto 10px; }

        .btn-gold {
            background: var(--primary-gold);
            color: white;
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 24px;
            border: none;
            transition: 0.3s;
        }
        .btn-gold:hover { background: #9a7d1a; color: white; transform: translateY(-1px); }

        @media print {
            .sidebar, .top-bar, .no-print { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; }
            .receipt-card { box-shadow: none !important; border: none !important; max-width: 100% !important; border-radius: 0 !important;}
            body { background: white; }
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="top-bar no-print">
            <div class="d-flex align-items-center">
                <a href="payments.php" class="btn btn-light border btn-sm px-3 me-3 rounded-pill"><i class="fas fa-arrow-left me-2"></i>Ledger</a>
                <h5 class="fw-bold m-0 text-dark">Transaction Receipt</h5>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-gold btn-sm px-4" onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Print Receipt
                </button>
                <?php if (class_exists('TCPDF')): ?>
                <a href="?id=<?php echo $payment_id; ?>&action=generate_pdf" class="btn btn-dark btn-sm rounded-3 px-3 d-flex align-items-center">
                    <i class="fas fa-file-pdf"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="receipt-card">
            <div class="receipt-header-premium">
                <div class="receipt-watermark">PAID</div>
                <h2 class="fw-bold mb-1 text-white"><?php echo strtoupper((string)$company_name); ?></h2>
                <div class="small opacity-80 fw-medium">LICENSED BIS HALLMARKED GOLD SAVINGS</div>
                <div class="mt-3 small px-5 opacity-90">
                    <i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars((string)$company_address); ?>
                    <br><i class="fas fa-phone-alt me-1"></i> <?php echo htmlspecialchars((string)$company_phone); ?> | <i class="fas fa-envelope me-1"></i> <?php echo htmlspecialchars((string)$company_email); ?>
                </div>
            </div>

            <div class="receipt-body">
                <div class="row mb-5">
                    <div class="col-md-6">
                        <div class="info-label">Transaction Reference</div>
                        <div class="info-value receipt-id text-primary"><?php echo htmlspecialchars($payment['transaction_id']); ?></div>
                        <div class="info-label">Payment Date</div>
                        <div class="info-value number-display"><?php echo date('d F, Y', strtotime($payment['payment_date'])); ?></div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="info-label">Document Status</div>
                        <div class="mt-1">
                            <span class="badge bg-success px-4 py-2 rounded-pill fw-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Verified Record</span>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="section-header">Payer Information</div>
                        <div class="info-label">Customer Name</div>
                        <div class="info-value text-dark"><?php echo htmlspecialchars($payment['customer_name']); ?></div>
                        <div class="info-label">Mobile Number</div>
                        <div class="info-value number-display"><?php echo htmlspecialchars($payment['customer_phone']); ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="section-header">Scheme Overview</div>
                        <div class="info-label">Active Plan</div>
                        <div class="info-value text-dark"><?php echo htmlspecialchars($payment['scheme_name']); ?></div>
                        <div class="info-label">Savings Progress</div>
                        <div class="info-value number-display">Month <?php echo $payment['paid_months']; ?> of <?php echo $payment['tenure_months']; ?></div>
                    </div>
                </div>

                <div class="amount-highlight-box shadow-sm">
                    <div class="small fw-bold text-muted text-uppercase letter-spacing-2 mb-2">Total Amount Received</div>
                    <div class="total-amount-val currency">₹<?php echo number_format($payment['total_amount'], 2); ?></div>
                    <div class="text-muted fst-italic small">
                        <?php echo numberToWords($payment['total_amount']); ?> Only
                    </div>
                </div>

                <div class="section-header">Financial Breakdown</div>
                <table class="table table-borderless table-receipt mb-5">
                    <thead>
                        <tr>
                            <th class="ps-0">Description</th>
                            <th class="text-end pe-0">Amount (INR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="ps-0">Base Installment Amount</td>
                            <td class="text-end pe-0 currency">₹<?php echo number_format($payment['amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="ps-0 text-muted">GST & Processing (3%)</td>
                            <td class="text-end pe-0 text-muted currency">₹<?php echo number_format($payment['gst_amount'], 2); ?></td>
                        </tr>
                        <?php if($payment['late_fee'] > 0): ?>
                        <tr>
                            <td class="ps-0 text-danger">Late Payment Penalties</td>
                            <td class="text-end pe-0 text-danger currency">₹<?php echo number_format($payment['late_fee'], 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="border-top" style="border-width: 2px !important;">
                            <td class="ps-0 fw-bold">Total Paid Value</td>
                            <td class="text-end pe-0 fw-bold currency text-primary" style="font-size: 1.1rem;">₹<?php echo number_format($payment['total_amount'], 2); ?></td>
                        </tr>
                    </tbody>
                </table>

                <div class="row mb-5">
                    <div class="col-md-6">
                        <div class="info-label">Payment Channel</div>
                        <div class="info-value text-uppercase fw-bold text-muted"><?php echo htmlspecialchars($payment['payment_method']); ?></div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="info-label">Transaction Ref / Notes</div>
                        <div class="info-value small text-muted"><?php echo htmlspecialchars($payment['transaction_reference'] ?: 'Direct Cash Receipt'); ?></div>
                    </div>
                </div>

                <div class="row text-center mt-5">
                    <div class="col-6">
                        <div class="sig-line"></div>
                        <div class="small fw-bold text-dark">Member Acknowledgment</div>
                        <div class="smaller text-muted">Customer Identity Confirmed</div>
                    </div>
                    <div class="col-6">
                        <div class="sig-line"></div>
                        <div class="small fw-bold text-dark">Authorized Signatory</div>
                        <div class="smaller text-muted"><?php echo htmlspecialchars((string)$company_name); ?></div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-top text-center">
                    <p class="smaller text-muted mb-0" style="font-size: 0.75rem; line-height: 1.5;">
                        * This is a computer-generated digital receipt. No physical signature is required for validation. 
                        <br>For any discrepancies, please contact showroom helpdesk at <?php echo htmlspecialchars((string)$company_phone); ?> within 48 hours.
                    </p>
                </div>
            </div>
        </div>
        <div class="py-5"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() { 
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('active'); 
        }
    </script>
</body>
</html>