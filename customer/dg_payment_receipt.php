<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireCustomer();

$customer_id = $_SESSION['user_id'];
$payment_id = $_GET['id'] ?? 0;

if (!$payment_id) {
    header('Location: dg_scheme_list.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT p.*, e.enrollment_date, e.maturity_date,
           s.scheme_name, s.total_days, u.full_name, u.phone, u.email
    FROM dg_payments p
    JOIN dg_enrollments e ON p.enrollment_id = e.id
    JOIN dg_schemes s ON e.scheme_id = s.id
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$payment_id, $customer_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: dg_scheme_list.php');
    exit;
}

$day_number = dg_calculate_day_number($payment['enrollment_date'], $payment['total_days'] ?? 330);
$total_gold = $payment['gold_grams_credited'] + $payment['benefit_grams'];

require_once '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);

$pdf = new Dompdf($options);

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
    .gold-value { font-size: 14pt; color: ' . $primaryGold . '; font-weight: bold; }
    .footer { margin-top: 30px; border-top: 1px solid #f1f5f9; padding-top: 15px; font-size: 8pt; color: #64748B; text-align: center; }
    .section-title { font-weight: bold; color: #881337; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px; }
    .status { color: #059669; }
    .divider { border-top: 1px dashed #cbd5e1; margin: 15px 0; }
</style>

<table class="header" width="100%">
    <tr>
        <td width="60%">
            <span class="company">' . htmlspecialchars(APP_NAME) . '</span><br>
            <span class="tagline">DigiGold Investment</span>
        </td>
        <td width="40%" class="title">RECEIPT</td>
    </tr>
</table>

<table width="100%" class="row">
    <tr>
        <td colspan="2" class="section-title">Customer Details</td>
    </tr>
    <tr>
        <td class="label">Name</td>
        <td class="value">' . htmlspecialchars($payment['full_name']) . '</td>
    </tr>
    <tr>
        <td class="label">Phone</td>
        <td class="value">' . htmlspecialchars($payment['phone']) . '</td>
    </tr>
    <tr>
        <td class="label">Email</td>
        <td class="value">' . htmlspecialchars($payment['email']) . '</td>
    </tr>
</table>

<table width="100%" class="row">
    <tr>
        <td colspan="2" class="section-title">Payment Details</td>
    </tr>
    <tr>
        <td class="label">Scheme</td>
        <td class="value">' . htmlspecialchars($payment['scheme_name']) . '</td>
    </tr>
    <tr>
        <td class="label">Receipt No.</td>
        <td class="value">#' . $payment['id'] . '</td>
    </tr>
    <tr>
        <td class="label">Payment Date</td>
        <td class="value">' . date('d M Y', strtotime($payment['payment_date'])) . '</td>
    </tr>
    <tr>
        <td class="label">Day Number</td>
        <td class="value">Day ' . $day_number . ' / ' . $payment['total_days'] . '</td>
    </tr>
    <tr>
        <td class="label">Amount Paid</td>
        <td class="value amount">Rs. ' . number_format($payment['rupee_amount']) . '</td>
    </tr>
    <tr>
        <td class="label">Gold Rate (per gram)</td>
        <td class="value">Rs. ' . number_format($payment['gold_rate_per_gram'], 2) . '/g</td>
    </tr>
    <tr>
        <td class="label">Principal Gold</td>
        <td class="value gold-value">' . dg_format_grams($payment['gold_grams_credited']) . ' g</td>
    </tr>
    <tr>
        <td class="label">Bonus Benefit</td>
        <td class="value" style="color: #059669;">+' . dg_format_grams($payment['benefit_grams']) . ' g (Tier ' . $payment['benefit_tier'] . ' @ ' . $payment['benefit_pct'] . '%)</td>
    </tr>
    <tr>
        <td class="label">Total Gold Credited</td>
        <td class="value gold-value">' . dg_format_grams($total_gold) . ' g</td>
    </tr>
    <tr>
        <td class="label">Payment Status</td>
        <td class="value status">' . strtoupper($payment['status']) . '</td>
    </tr>
    <tr>
        <td class="label">Transaction ID</td>
        <td class="value">' . htmlspecialchars($payment['transaction_id']) . '</td>
    </tr>
    <tr>
        <td class="label">Payment Method</td>
        <td class="value">' . ucfirst($payment['payment_method']) . '</td>
    </tr>
</table>

<div class="divider"></div>

<table width="100%" class="row">
    <tr>
        <td colspan="2" class="section-title">Scheme Summary</td>
    </tr>
    <tr>
        <td class="label">Enrollment Date</td>
        <td class="value">' . date('d M Y', strtotime($payment['enrollment_date'])) . '</td>
    </tr>
    <tr>
        <td class="label">Maturity Date</td>
        <td class="value">' . date('d M Y', strtotime($payment['maturity_date'])) . '</td>
    </tr>
</table>

<div class="footer">
    <p>This is a computer-generated receipt and does not require a signature.</p>
    <p>Gold purity: 24K (999.9%) | Thank you for investing in ' . htmlspecialchars(APP_NAME) . ' DigiGold!</p>
</div>
';

$pdf->loadHtml($html);
$pdf->setPaper('A4', 'portrait');
$pdf->render();

$filename = 'DigiGold_Payment_Receipt_' . $payment['transaction_id'] . '.pdf';

if (isset($_GET['download']) && $_GET['download'] == '1') {
    $pdf->stream($filename, ['Attachment' => true]);
} else {
    $pdf->stream($filename, ['Attachment' => false]);
}