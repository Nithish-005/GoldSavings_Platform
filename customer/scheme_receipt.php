<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';
require_once '../includes/scheme_helper.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$installment_id = $_GET['id'] ?? 0;

if (!$installment_id) {
    header('Location: scheme_dashboard.php');
    exit;
}

// Get installment
$stmt = $conn->prepare("
    SELECT si.*, use.enrollment_id, use.status, gs.scheme_name, u.full_name, u.phone, u.email
    FROM scheme_installments si
    JOIN user_scheme_enrollments use ON si.enrollment_id = use.id
    JOIN gold_schemes gs ON use.scheme_id = gs.id
    JOIN users u ON use.user_id = u.id
    WHERE si.id = ? AND use.user_id = ?
");
$stmt->execute([$installment_id, $customer_id]);
$inst = $stmt->fetch();

if (!$inst) {
    header('Location: scheme_dashboard.php');
    exit;
}

// Generate receipt using TCPDF
define('TCPDF_PATH', '../vendor/tcpdf/');
if (file_exists(TCPDF_PATH . 'tcpdf.php')) {
    require_once TCPDF_PATH . 'tcpdf.php';
} else {
    die("TCPDF library not found");
}

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(APP_NAME);
$pdf->SetAuthor(APP_NAME);
$pdf->SetTitle('Installment Receipt - ' . $inst['payment_order_id']);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

$primaryRed = '#881337';
$primaryGold = '#B4941F';

$html = '
<style>
    .header { border-bottom: 2px solid ' . $primaryGold . '; padding-bottom: 15px; }
    .company { font-size: 18pt; font-weight: bold; color: ' . $primaryRed . '; }
    .tagline { font-size: 8pt; color: #64748B; text-transform: uppercase; }
    .title { font-size: 14pt; font-weight: bold; color: ' . $primaryGold . '; text-align: right; }
    .row { margin: 10px 0; }
    .label { color: #64748B; width: 40%; }
    .value { font-weight: bold; }
    .amount { font-size: 18pt; color: ' . $primaryGold . '; font-weight: bold; }
    .footer { margin-top: 30px; border-top: 1px solid #f1f5f9; padding-top: 15px; font-size: 8pt; color: #64748B; text-align: center; }
</style>

<table class="header" width="100%">
    <tr>
        <td width="60%">
            <span class="company">' . APP_NAME . '</span><br>
            <span class="tagline">DigiGold Scheme</span>
        </td>
        <td width="40%" class="title">RECEIPT</td>
    </tr>
</table>

<table width="100%" class="row">
    <tr>
        <td colspan="2" style="font-weight: bold; color: #881337; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px;">Customer Details</td>
    </tr>
    <tr>
        <td class="label">Name</td>
        <td class="value">' . htmlspecialchars($inst['full_name']) . '</td>
    </tr>
    <tr>
        <td class="label">Phone</td>
        <td class="value">' . htmlspecialchars($inst['phone']) . '</td>
    </tr>
    <tr>
        <td class="label">Email</td>
        <td class="value">' . htmlspecialchars($inst['email']) . '</td>
    </tr>
</table>

<table width="100%" class="row">
    <tr>
        <td colspan="2" style="font-weight: bold; color: #881337; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px;">Payment Details</td>
    </tr>
    <tr>
        <td class="label">Scheme</td>
        <td class="value">' . htmlspecialchars($inst['scheme_name']) . '</td>
    </tr>
    <tr>
        <td class="label">Installment #</td>
        <td class="value">' . $inst['installment_number'] . '</td>
    </tr>
    <tr>
        <td class="label">Payment Date</td>
        <td class="value">' . date('d M Y', strtotime($inst['payment_date'])) . '</td>
    </tr>
    <tr>
        <td class="label">Day Number</td>
        <td class="value">Day ' . $inst['day_number'] . '</td>
    </tr>
    <tr>
        <td class="label">Amount Paid</td>
        <td class="value amount">₹' . number_format($inst['rupee_amount']) . '</td>
    </tr>
    <tr>
        <td class="label">Gold Rate (per gram)</td>
        <td class="value">₹' . number_format($inst['gold_rate_per_gram']) . '/g</td>
    </tr>
    <tr>
        <td class="label">Gold Credited</td>
        <td class="value" style="color: #B4941F; font-weight: bold;">' . format_grams($inst['gold_grams_credited']) . '</td>
    </tr>
    <tr>
        <td class="label">Benefit Tier</td>
        <td class="value">Tier ' . $inst['benefit_tier'] . ' (' . $inst['benefit_pct'] . '%)</td>
    </tr>
    <tr>
        <td class="label">Payment Status</td>
        <td class="value" style="color: #059669;">' . strtoupper($inst['payment_status']) . '</td>
    </tr>
    <tr>
        <td class="label">Order ID</td>
        <td class="value">' . $inst['payment_order_id'] . '</td>
    </tr>
</table>

<div class="footer">
    <p>This is a computer-generated receipt and does not require a signature.</p>
    <p>Thank you for investing in ' . APP_NAME . ' DigiGold Scheme!</p>
</div>
';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('Scheme_Receipt_' . $inst['payment_order_id'] . '.pdf', 'I');