<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated', 'code' => 401]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$authUserId = (int) $_SESSION['user_id'];
$rupeeAmount = (float) ($_POST['amount'] ?? 0);
$goldRate = (float) ($_POST['gold_rate'] ?? 0);
$isDemo = ($_POST['demo'] ?? 'false') === 'true';

if ($rupeeAmount < 10) {
    echo json_encode(['success' => false, 'message' => 'Minimum investment is ₹10']);
    exit;
}

// Get current gold rate
$stmt = $conn->query("SELECT gold_24k FROM gold_rates ORDER BY id DESC LIMIT 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$serverRate = (float) ($row['gold_24k'] ?? 6500);

if ($goldRate <= 0) {
    $goldRate = $serverRate;
}

$goldGrams = round($rupeeAmount / $goldRate, 4);

// Insert investment record with completed status (demo mode)
$orderId = 'DG' . time();
$paymentRef = 'DEMO_' . $orderId;

$stmt = $conn->prepare("INSERT INTO gold_investments (user_id, rupee_amount, gold_rate_per_gram, gold_grams_credited, payment_status, payment_order_id, payment_ref) VALUES (?, ?, ?, ?, 'completed', ?, ?)");
$stmt->execute([$authUserId, $rupeeAmount, $goldRate, $goldGrams, $orderId, $paymentRef]);
$investmentId = $conn->lastInsertId();

// Update user gold balance
$stmt = $conn->prepare("UPDATE users SET gold_balance = gold_balance + ?, total_invested = total_invested + ? WHERE id = ?");
$stmt->execute([$goldGrams, $rupeeAmount, $authUserId]);

echo json_encode([
    'success' => true,
    'investment_id' => $investmentId,
    'gold_grams' => $goldGrams,
    'amount' => $rupeeAmount,
    'gold_rate' => $goldRate,
    'order_id' => $orderId,
    'message' => 'Investment successful'
]);