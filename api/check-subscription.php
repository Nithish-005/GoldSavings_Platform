<?php
require_once '../includes/config.php';
require_once __DIR__ . '/auth_guard.php';

// Error handling
error_reporting(0);
ini_set('display_errors', 0);

try {
    if (isset($_GET['user_id'])) {
        $requestedUserId = intval($_GET['user_id']);
        
        // Verify the requested user_id matches the authenticated user
        if ($requestedUserId !== $authUserId) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }
        
        $user_id = $requestedUserId;
        
        $stmt = $conn->prepare("SELECT * FROM push_subscriptions WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $subscription = $stmt->fetch();
        
        if ($subscription) {
            echo json_encode([
                'exists' => true,
                'endpoint' => $subscription['endpoint'],
                'created_at' => $subscription['created_at']
            ]);
        } else {
            echo json_encode(['exists' => false]);
        }
    } else {
        echo json_encode(['error' => 'User ID required']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>