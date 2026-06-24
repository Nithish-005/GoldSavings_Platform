<?php
require_once '../includes/config.php';
require_once __DIR__ . '/auth_guard.php';

$input = json_decode(file_get_contents('php://input'), true);

// Verify user_id ownership
$requestedUserId = $input['user_id'] ?? 0;
if ((int)$requestedUserId !== $authUserId) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$user_id = $authUserId;
$title = $input['title'] ?? 'Test Push Notification';
$message = $input['message'] ?? 'This is a test push notification from GoldSavings!';

// Get subscription
$stmt = $conn->prepare("SELECT * FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id]);
$subscription = $stmt->fetch();

if (!$subscription) {
    echo json_encode(['success' => false, 'message' => 'No subscription found. Click SUBSCRIBE first.']);
    exit;
}

// Save to notifications table
$stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, notification_type) VALUES (?, ?, ?, 'system')");
$stmt->execute([$user_id, $title, $message]);

// This is what we need to send to Firebase Cloud Messaging
$fcmEndpoint = $subscription['endpoint'];
$p256dh = $subscription['p256dh'];
$auth = $subscription['auth'];

echo json_encode([
    'success' => true,
    'message' => 'Test notification saved to database',
    'subscription_details' => [
        'endpoint' => substr($fcmEndpoint, 0, 100) . '...',
        'fcm_token' => substr($fcmEndpoint, strrpos($fcmEndpoint, '/') + 1),
        'has_keys' => !empty($p256dh) && !empty($auth)
    ],
    'instructions' => [
        '1' => 'Your subscription was saved successfully!',
        '2' => 'To send actual push notifications, you need to:',
        '3' => 'A) Install web-push: composer require minishlink/web-push',
        '4' => 'B) Generate VAPID keys: https://web-push-codelab.glitch.me/',
        '5' => 'C) Update the VAPID keys in your code'
    ]
]);
?>