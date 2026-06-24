<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Optional: customer may not be logged in at this point (they come from Cashfree)
// So we don't require login, but we'll verify order ownership later.

$order_id = $_GET['order_id'] ?? '';

if (!$order_id) {
    $_SESSION['error'] = "Invalid response from payment gateway.";
    header("Location: payments.php");
    exit;
}

// Fetch the payment record
$stmt = $conn->prepare("SELECT * FROM payments WHERE transaction_id = ?");
$stmt->execute([$order_id]);
$payment = $stmt->fetch();

if (!$payment) {
    $_SESSION['error'] = "Payment record not found.";
    header("Location: payments.php");
    exit;
}

// If already completed, just redirect
if ($payment['status'] === 'completed') {
    $_SESSION['success'] = "Payment already completed.";
    header("Location: payments.php");
    exit;
}

// Verify payment status with Cashfree API
$api_url = (CASHFREE_MODE == 'PROD')
    ? "https://api.cashfree.com/pg/orders/{$order_id}"
    : "https://sandbox.cashfree.com/pg/orders/{$order_id}";

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $api_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
    CURLOPT_HTTPHEADER => [
        'X-Client-Secret: ' . CASHFREE_SECRET_KEY,
        'X-Client-Id: ' . CASHFREE_APP_ID,
        'Content-Type: application/json',
        'x-api-version: 2023-08-01'
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);

if ($err) {
    error_log("Cashfree Verification Error: " . $err);
    $_SESSION['error'] = "Could not verify payment status. Please check your payment history.";
    header("Location: payments.php");
    exit;
}

$orderData = json_decode($response, true);
$orderStatus = $orderData['order_status'] ?? '';

if ($orderStatus === 'PAID') {
    // Payment successful – update our database
    $conn->beginTransaction();
    try {
        // Update payment record
        $stmt = $conn->prepare("UPDATE payments SET status = 'completed' WHERE transaction_id = ?");
        $stmt->execute([$order_id]);

        // Update customer_scheme
        $customer_scheme_id = $payment['customer_scheme_id'];
        $scheme_amount = $payment['amount'];

        // Increment paid_months, update next_payment_date, add gold (if applicable)
        // You may have a function for this in functions.php
        $functions->processSuccessfulPayment($customer_scheme_id, $scheme_amount, $order_id);

        // Create notification
        $title = "Payment Successful";
        $message = "Payment of ₹{$payment['total_amount']} for scheme completed. Transaction ID: {$order_id}";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, notification_type) VALUES (?, ?, ?, 'payment')");
        $stmt->execute([$payment['customer_id'], $title, $message]);

        $conn->commit();

        $_SESSION['success'] = "Payment completed successfully!";
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Payment update error: " . $e->getMessage());
        $_SESSION['error'] = "Payment was successful but failed to update records. Contact support with transaction ID: {$order_id}";
    }
} else {
    // Payment not successful – update status to failed
    $stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE transaction_id = ?");
    $stmt->execute([$order_id]);
    $_SESSION['error'] = "Payment failed or was cancelled.";
}

header("Location: payments.php");
exit;