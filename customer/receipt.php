<?php
// Start output buffering to prevent "Headers already sent" errors
ob_start();

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

Session::requireCustomer();

$transaction_id = $_GET['txn'] ?? '';
$customer_id = $_SESSION['user_id'];

if (empty($transaction_id)) {
    header('Location: payments.php');
    exit;
}

// Get payment details
$stmt = $conn->prepare("
    SELECT p.*, u.full_name, u.phone, u.address, u.city, u.pincode, 
           s.scheme_name, s.scheme_code 
    FROM payments p 
    JOIN users u ON p.customer_id = u.id 
    JOIN schemes s ON p.scheme_id = s.id 
    WHERE p.transaction_id = ? AND p.customer_id = ? AND p.status = 'completed'
");
$stmt->execute([$transaction_id, $customer_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: payments.php');
    exit;
}

// Generate PDF receipt
define('TCPDF_PATH', '../vendor/tcpdf/');
if (file_exists(TCPDF_PATH . 'tcpdf.php')) {
    require_once TCPDF_PATH . 'tcpdf.php';
} else {
    die("TCPDF library not found. Please install it in " . TCPDF_PATH);
}

// Create new PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Thanga Roja Jewellers');
$pdf->SetAuthor('Thanga Roja Jewellers');
$pdf->SetTitle('Payment Receipt - ' . $transaction_id);

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 15);

// Add a page
$pdf->AddPage();

// Brand Colors
$primaryRed = '#881337';
$primaryGold = '#B4941F';
$softGray = '#F1F5F9';
$darkText = '#1E293B';
$mutedText = '#64748B';

// Enhanced Design using HTML - Fixed null-safe variables
$html = '
<style>
    .header-table { width: 100%; border-bottom: 2px solid ' . $primaryGold . '; padding-bottom: 20px; }
    .company-name { font-size: 20pt; font-weight: bold; color: ' . $primaryRed . '; line-height: 1.2; }
    .tagline { font-size: 8pt; color: ' . $mutedText . '; text-transform: uppercase; letter-spacing: 1px; }
    
    .title-box { text-align: right; vertical-align: middle; }
    .receipt-label { font-size: 18pt; font-weight: bold; color: ' . $primaryGold . '; }
    .txn-id { font-size: 10pt; color: ' . $mutedText . '; }

    .info-section { width: 100%; margin-top: 30px; }
    .section-title { font-size: 11pt; font-weight: bold; color: ' . $primaryRed . '; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px; }
    
    .details-table { width: 100%; margin-top: 5px; }
    .details-table td { padding: 5px 0; font-size: 10pt; }
    .label { color: ' . $mutedText . '; width: 30%; }
    .value { color: ' . $darkText . '; width: 70%; font-weight: bold; }

    .summary-table { width: 100%; margin-top: 40px; border: 1px solid #e2e8f0; border-collapse: collapse; }
    .summary-header { background-color: ' . $primaryRed . '; color: #ffffff; font-weight: bold; text-align: center; }
    .summary-header td { padding: 10px; font-size: 11pt; }
    .summary-row td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 10pt; text-align: center; }
    
    .total-box { margin-top: 20px; text-align: right; }
    .total-label { font-size: 12pt; color: ' . $mutedText . '; }
    .total-amount { font-size: 18pt; color: ' . $primaryRed . '; font-weight: bold; }

    .footer { text-align: center; margin-top: 60px; color: ' . $mutedText . '; font-size: 8pt; border-top: 1px solid #f1f5f9; padding-top: 20px; }
</style>

<table class="header-table">
    <tr>
        <td width="60%" style="vertical-align: middle;">
            <span class="company-name">THANGA ROJA JEWELLERS</span><br />
            <span class="tagline">Legendary Purity Since 1994 • BIS Hallmark Licensed</span>
        </td>
        <td width="40%" class="title-box">
            <span class="receipt-label">RECEIPT</span><br />
            <span class="txn-id">#' . $transaction_id . '</span>
        </td>
    </tr>
</table>

<table class="info-section">
    <tr>
        <td width="48%">
            <div class="section-title">CUSTOMER DETAILS</div>
            <table class="details-table">
                <tr>
                    <td class="label">Name</td>
                    <td class="value">' . htmlspecialchars($payment['full_name'] ?? '') . '</td>
                </tr>
                <tr>
                    <td class="label">Phone</td>
                    <td class="value">' . htmlspecialchars($payment['phone'] ?? '') . '</td>
                </tr>
                <tr>
                    <td class="label">Location</td>
                    <td class="value">' . htmlspecialchars($payment['city'] ?? '') . '</td>
                </tr>
            </table>
        </td>
        <td width="4%"></td>
        <td width="48%">
            <div class="section-title">PAYMENT DETAILS</div>
            <table class="details-table">
                <tr>
                    <td class="label">Date</td>
                    <td class="value">' . date('d M Y, h:i A', strtotime($payment['payment_date'] ?? 'now')) . '</td>
                </tr>
                <tr>
                    <td class="label">Method</td>
                    <td class="value">' . strtoupper($payment['payment_method'] ?? 'N/A') . '</td>
                </tr>
                <tr>
                    <td class="label">Status</td>
                    <td class="value" style="color: #10B981;">COMPLETED</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table class="summary-table">
    <tr class="summary-header">
        <td width="50%">Investment Scheme</td>
        <td width="20%">Scheme Code</td>
        <td width="30%">Amount</td>
    </tr>
    <tr class="summary-row">
        <td>' . htmlspecialchars($payment['scheme_name'] ?? 'N/A') . '</td>
        <td>' . ($payment['scheme_code'] ?? 'N/A') . '</td>
        <td>Rs. ' . number_format(($payment['amount'] ?? 0), 2) . '</td>
    </tr>
</table>

<div class="total-box">
    <span class="total-label">Total Amount Paid:</span><br />
    <span class="total-amount">Rs. ' . number_format(($payment['total_amount'] ?? 0), 2) . '</span>
</div>

<br /><br />

<div class="footer">
    <p>This is a computer-generated digital receipt and does not require a physical signature.</p>
    <p>For any queries, please email us at <strong>trjmadurai@gmail.com</strong> or visit our store.</p>
    <p><strong>Store:</strong> 99 A/4, Sri Vishnu Complex, South Avani Moola St, Madurai - 625001</p>
</div>';

// Set Standard Font for readability of Numbers and symbols
$pdf->SetFont('helvetica', '', 10);

// Clear buffer and write PDF
ob_end_clean();
$pdf->writeHTML($html, true, false, true, false, '');

// Output the PDF
$pdf->Output('TRJ_Receipt_' . $transaction_id . '.pdf', 'D');
?>