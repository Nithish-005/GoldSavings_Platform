<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'auth.php';

// Initialize functions
$functions = new Functions($conn);

$customer_scheme_id = $_GET['customer_scheme_id'] ?? 0;

if ($customer_scheme_id > 0) {
    $amount = $functions->getNextPaymentAmount($customer_scheme_id);
    
    // Check if current month is already paid
    $can_pay = $functions->canMakePayment($customer_scheme_id);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'amount' => $amount,
        'can_pay' => $can_pay
    ]);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'amount' => 0,
        'can_pay' => false
    ]);
}
?>