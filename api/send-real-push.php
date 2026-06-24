<?php
require_once '../includes/config.php';
require_once '../vendor/autoload.php'; // Make sure web-push is installed

use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit;
}

$user_id = $input['user_id'];
$title = $input['title'] ?? 'GoldSavings Notification';
$message = $input['message'] ?? 'You have a new notification';

// Get subscription from database
$stmt = $conn->prepare("SELECT * FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$user_id]);
$subscriptionData = $stmt->fetch();

if (!$subscriptionData) {
    echo json_encode(['success' => false, 'message' => 'No subscription found for user']);
    exit;
}

// YOUR REAL VAPID KEYS - Generate these at: https://web-push-codelab.glitch.me/
$vapidKeys = [
    'publicKey' => 'BL09DzM68pJl_QlOqB-wtihk-djhE0lBNnP3E6ge_mAZ5aDLm00Ttn3J7u5-qK-jUYPGJxI1MT5Q7CojsXey8UY',
    'privateKey' => 'YOUR_PRIVATE_KEY_HERE' // REPLACE THIS!
];

try {
    // Create subscription object
    $subscription = Subscription::create([
        'endpoint' => $subscriptionData['endpoint'],
        'publicKey' => $subscriptionData['p256dh'],
        'authToken' => $subscriptionData['auth']
    ]);
    
    // Prepare web push
    $auth = [
        'VAPID' => [
            'subject' => 'mailto:admin@clintadigigold.com',
            'publicKey' => $vapidKeys['publicKey'],
            'privateKey' => $vapidKeys['privateKey'],
        ],
    ];
    
    $webPush = new WebPush($auth);
    
    // Send notification
    $report = $webPush->sendOneNotification(
        $subscription,
        json_encode([
            'title' => $title,
            'body' => $message,
            'icon' => 'https://clientagold.dreamyoursinfotech.com/customer/icons/icon-192x192.png',
            'badge' => 'https://clientagold.dreamyoursinfotech.com/customer/icons/icon-96x96.png',
            'data' => [
                'url' => 'https://clientagold.dreamyoursinfotech.com/customer/dashboard.php',
                'timestamp' => time()
            ]
        ])
    );
    
    // Check result
    $result = $report->isSuccess();
    
    if ($result) {
        // Also save to notifications table
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, notification_type) VALUES (?, ?, ?, 'system')");
        $stmt->execute([$user_id, $title, $message]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Push notification sent successfully!'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send push notification',
            'error' => $report->getReason()
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error sending push notification',
        'error' => $e->getMessage()
    ]);
}
?>