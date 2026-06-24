<?php
require_once __DIR__ . '/../api/auth_guard.php';
require_once __DIR__ . '/../includes/config.php';

// Fetch the latest gold rate
$stmt = $conn->prepare("
    SELECT gold_24k, effective_date 
    FROM gold_rates 
    ORDER BY effective_date DESC 
    LIMIT 1
");
$stmt->execute();
$rate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rate) {
    http_response_code(503);
    echo json_encode(['error' => 'Gold rate unavailable']);
    exit;
}

echo json_encode([
    'rate_per_gram' => (float) $rate['gold_24k'],
    'effective_date' => $rate['effective_date'],
    'currency' => 'INR',
    'unit' => 'gram',
]);