<?php
/**
 * API Auth Guard
 * Include at the top of every api/ endpoint.
 * Terminates with JSON 401 if not authenticated.
 */

session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated', 'code' => 401]);
    exit;
}

// Make authenticated user ID available to the endpoint
$authUserId = (int) $_SESSION['user_id'];