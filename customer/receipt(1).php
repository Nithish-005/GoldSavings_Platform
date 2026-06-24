<?php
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
require_once('../includes/tcpdf/tcpdf.php'); // Make sure TCPDF is installed

// Create new PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(APP_NAME);
$pdf->SetAuthor(APP_NAME);
$pdf->SetTitle('Payment Receipt - ' . $transaction_id);
$pdf->SetSubject('Payment Receipt');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// Company Header
$pdf->SetFillColor(220, 38, 38);
$pdf->Rect(0, 0, 210, 30, 'F');
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 20);
$pdf->SetXY(10, 10);
$pdf->Cell(0, 0, APP_NAME, 0, 1, 'C');

$pdf->SetFont('helvetica', 'I', 12);
$pdf->SetXY(10, 18);
$pdf->Cell(0, 0, 'Investment in Gold Schemes', 0, 1, 'C');

// Receipt Title
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetY(40);
$pdf->Cell(0, 0, 'PAYMENT RECEIPT', 0, 1, 'C');

// Receipt Details
$pdf->SetFont('helvetica', '', 10);
$pdf->SetY(50);

// Table data
$data = [
    ['Receipt No:', $transaction_id],
    ['Receipt Date:', Functions::formatDate($payment['payment_date'])],
    ['', ''],
    ['Customer Name:', htmlspecialchars($payment['full_name'])],
    ['Phone:', htmlspecialchars($payment['phone'])],
    ['Address:', htmlspecialchars($payment['address'] . ', ' . $payment['city'] . ' - ' . $payment['pincode'])],
    ['', ''],
    ['Scheme Name:', htmlspecialchars($payment['scheme_name'])],
    ['Scheme Code:', $payment['scheme_code']],
    ['Payment Date:', Functions::formatDate($payment['payment_date'])],
    ['', ''],
    ['Base Amount:', '₹' . number_format($payment['amount'], 2)],
    ['GST (3%):', '₹' . number_format($payment['gst_amount'], 2)],
    ['Late Fee:', '₹' . number_format($payment['late_fee'], 2)],
    ['Total Amount:', '₹' . number_format($payment['total_amount'], 2)],
    ['', ''],
    ['Payment Method:', ucfirst($payment['payment_method'])],
    ['Payment Status:', 'COMPLETED'],
];

// Create table
$pdf->SetFont('helvetica', '', 10);
foreach ($data as $row) {
    if ($row[0] === '' && $row[1] === '') {
        $pdf->Ln(5);
        continue;
    }
    
    $pdf->Cell(60, 7, $row[0], 0, 0, 'L');
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 7, $row[1], 0, 1, 'L');
    $pdf->SetFont('helvetica', '', 10);
}

// Footer
$pdf->SetY(180);
$pdf->SetFont('helvetica', '', 8);
$pdf->Cell(0, 5, 'This is a computer generated receipt. No signature required.', 0, 1, 'C');
$pdf->Cell(0, 5, 'For any queries, please contact: ' . COMPANY_EMAIL . ' | ' . COMPANY_PHONE, 0, 1, 'C');

// Output the PDF
$pdf->Output('receipt_' . $transaction_id . '.pdf', 'D');
?>