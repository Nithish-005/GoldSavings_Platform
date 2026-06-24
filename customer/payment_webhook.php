<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Disable error output – webhook must return clean JSON
ini_set('display_errors', 0);
error_reporting(0);

// Read raw POST data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Log incoming webhook (optional, for debugging)
file_put_contents('../logs/cashfree_webhook.log', date('Y-m-d H:i:s') . " - " . $input . PHP_EOL, FILE_APPEND);

if (!$data) {
    http_response_code(400);
    echo json_encode(['status' => 'invalid json']);
    exit;
}

// Verify webhook signature (Cashfree uses HMAC SHA256)
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$timestamp = $_SERVER['HTTP_X_WEBHOOK_TIMESTAMP'] ?? '';

if (empty($signature) || empty($timestamp)) {
    http_response_code(401);
    echo json_encode(['status' => 'missing signature headers']);
    exit;
}

$signedPayload = $timestamp . $input;
$computed = base64_encode(hash_hmac('sha256', $signedPayload, CASHFREE_SECRET_KEY, true));

if (!hash_equals($computed, $signature)) {
    http_response_code(401);
    echo json_encode(['status' => 'invalid signature']);
    exit;
}

$order_id = $data['data']['order']['order_id'] ?? '';
$order_status = $data['data']['order']['order_status'] ?? '';

if (!$order_id || !$order_status) {
    http_response_code(400);
    echo json_encode(['status' => 'missing data']);
    exit;
}

// Find the payment record
$stmt = $conn->prepare("SELECT * FROM payments WHERE transaction_id = ?");
$stmt->execute([$order_id]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    echo json_encode(['status' => 'payment not found']);
    exit;
}

// Avoid processing duplicate webhooks
if ($payment['status'] === 'completed' || $payment['status'] === 'failed') {
    http_response_code(200);
    echo json_encode(['status' => 'already processed']);
    exit;
}

// Update based on order status
if ($order_status === 'PAID') {
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("UPDATE payments SET status = 'completed' WHERE transaction_id = ?");
        $stmt->execute([$order_id]);

        // Update customer scheme
        $functions->processSuccessfulPayment($payment['customer_scheme_id'], $payment['amount'], $order_id);

        // Insert notification
        $title = "Payment Successful";
        $message = "Payment of ₹{$payment['total_amount']} for scheme completed. Transaction ID: {$order_id}";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, notification_type) VALUES (?, ?, ?, 'payment')");
        $stmt->execute([$payment['customer_id'], $title, $message]);

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Webhook update error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'update failed']);
        exit;
    }
} elseif (in_array($order_status, ['EXPIRED', 'FAILED', 'CANCELLED'])) {
    $stmt = $conn->prepare("UPDATE payments SET status = 'failed' WHERE transaction_id = ?");
    $stmt->execute([$order_id]);
}

http_response_code(200);
echo json_encode(['status' => 'ok']);