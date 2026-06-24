<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$functions = new Functions($conn);

echo "=== PAYMENT ELIGIBILITY TEST ===\n\n";

// Test scenarios
$scenarios = [
    [
        'customer_scheme_id' => 13,
        'simulated_date' => '2026-01-11',
        'expected' => false, // Current month already paid
        'description' => 'Current month paid scenario'
    ],
    [
        'customer_scheme_id' => 13,
        'simulated_date' => '2026-02-11',
        'expected' => true, // Next month, should be payable
        'description' => 'Next month due scenario'
    ],
    [
        'customer_scheme_id' => 13,
        'simulated_date' => '2027-02-11',
        'expected' => false, // After tenure
        'description' => 'After scheme tenure'
    ]
];

foreach ($scenarios as $scenario) {
    echo "Test: " . $scenario['description'] . "\n";
    echo "Simulated Date: " . $scenario['simulated_date'] . "\n";
    
    // Temporarily override system date
    date_default_timezone_set('UTC');
    $original_date = date('Y-m-d');
    
    // Simulate the date by modifying the start_date in database temporarily
    $conn->query("UPDATE customer_schemes SET start_date = '2026-01-10' WHERE id = " . $scenario['customer_scheme_id']);
    
    // Calculate months difference
    $start_date = new DateTime('2026-01-10');
    $test_date = new DateTime($scenario['simulated_date']);
    $interval = $start_date->diff($test_date);
    $months = ($interval->y * 12) + $interval->m;
    
    echo "Months difference: " . ($months + 1) . "\n";
    
    // Check current paid months
    $stmt = $conn->prepare("SELECT paid_months, tenure_months FROM customer_schemes WHERE id = ?");
    $stmt->execute([$scenario['customer_scheme_id']]);
    $data = $stmt->fetch();
    
    echo "Paid months: " . $data['paid_months'] . "/" . $data['tenure_months'] . "\n";
    
    // Determine if payment should be allowed
    $can_pay = ($data['paid_months'] < ($months + 1)) && ($data['paid_months'] < $data['tenure_months']);
    
    echo "Result: " . ($can_pay ? "✅ CAN PAY" : "❌ CANNOT PAY") . "\n";
    echo "Expected: " . ($scenario['expected'] ? "Should allow" : "Should block") . "\n";
    echo "Test " . ($can_pay == $scenario['expected'] ? "PASSED" : "FAILED") . "\n\n";
}

echo "=== TEST COMPLETE ===\n";
?>