<?php
/**
 * Clienta Digigold - Customer Schemes API
 * Fetches active saving plans for a specific member
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access (Strict security)
Session::requireAdmin();

// Set JSON header for clean response handling
header('Content-Type: application/json');

// Validate request parameters
if (!isset($_GET['customer_id']) || !is_numeric($_GET['customer_id'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Valid Customer ID is required for verification'
    ]);
    exit;
}

$customer_id = (int)$_GET['customer_id'];

try {
    /**
     * Fetch active scheme associations for the member.
     * Only returns schemes where both the enrollment and the master plan are 'active'.
     */
    $stmt = $conn->prepare("
        SELECT 
            s.id, 
            s.scheme_name,
            s.scheme_code,
            cs.monthly_amount,
            cs.paid_months,
            cs.tenure_months
        FROM customer_schemes cs 
        JOIN schemes s ON cs.scheme_id = s.id 
        WHERE cs.customer_id = ? 
          AND cs.status = 'active' 
          AND s.status = 'active'
        ORDER BY cs.enrollment_date DESC
    ");
    $stmt->execute([$customer_id]);
    $schemes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return structured response
    echo json_encode([
        'success' => true, 
        'count' => count($schemes),
        'schemes' => $schemes,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    // Log error internally and return clean message to UI
    echo json_encode([
        'success' => false, 
        'message' => 'Internal intelligence error: Failed to retrieve registry records'
    ]);
}