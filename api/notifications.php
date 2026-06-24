<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once __DIR__ . '/auth_guard.php';

// Get action
$action = $_GET['action'] ?? '';

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

switch ($action) {
    case 'subscribe':
        handleSubscription($input);
        break;
    case 'unsubscribe':
        handleUnsubscription($input);
        break;
    case 'send':
        sendNotification($input);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleSubscription($data) {
    global $conn;
    
    if (!isset($data['subscription']) || !isset($data['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Missing data']);
        return;
    }
    
    $subscription = $data['subscription'];
    $user_id = $data['user_id'];
    $endpoint = $subscription['endpoint'];
    $p256dh = $subscription['keys']['p256dh'];
    $auth = $subscription['keys']['auth'];
    
    try {
        // Check if subscription already exists
        $stmt = $conn->prepare("SELECT id FROM push_subscriptions WHERE endpoint = ? OR user_id = ?");
        $stmt->execute([$endpoint, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            // Update existing subscription
            $stmt = $conn->prepare("UPDATE push_subscriptions SET endpoint = ?, p256dh = ?, auth = ? WHERE user_id = ?");
            $stmt->execute([$endpoint, $p256dh, $auth, $user_id]);
        } else {
            // Insert new subscription
            $stmt = $conn->prepare("INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $endpoint, $p256dh, $auth]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Subscription saved']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleUnsubscription($data) {
    global $conn;
    
    if (!isset($data['endpoint'])) {
        echo json_encode(['success' => false, 'message' => 'Missing endpoint']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("DELETE FROM push_subscriptions WHERE endpoint = ?");
        $stmt->execute([$data['endpoint']]);
        
        echo json_encode(['success' => true, 'message' => 'Subscription removed']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function sendNotification($data) {
    // This function would be called by your admin panel
    // For now, it's a placeholder
    echo json_encode(['success' => true, 'message' => 'Notification sent']);
}
?>