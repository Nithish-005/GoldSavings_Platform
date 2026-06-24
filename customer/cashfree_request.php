<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Only logged in customers
Session::requireCustomer();

$customer_id = $_SESSION['user_id'];

// Get POST data
$scheme_id          = $_POST['scheme_id'] ?? 0;
$customer_scheme_id = $_POST['customer_scheme_id'] ?? 0;
$amount             = $_POST['amount'] ?? 0;
$payment_date       = $_POST['payment_date'] ?? date('Y-m-d');

// Basic validation
if (!$scheme_id || !$customer_scheme_id || !$amount) {
    $_SESSION['error'] = "Invalid payment request.";
    header("Location: payments.php");
    exit;
}

// Fetch customer scheme details and verify ownership
$stmt = $conn->prepare("
    SELECT cs.*, s.scheme_name, u.full_name, u.email, u.phone
    FROM customer_schemes cs
    JOIN schemes s ON cs.scheme_id = s.id
    JOIN users u ON cs.customer_id = u.id
    WHERE cs.id = ? AND cs.customer_id = ? AND cs.status = 'active'
");
$stmt->execute([$customer_scheme_id, $customer_id]);
$scheme = $stmt->fetch();

if (!$scheme) {
    $_SESSION['error'] = "Scheme not found or not active.";
    header("Location: payments.php");
    exit;
}

// Verify amount matches the monthly amount
if (round($amount, 2) != round($scheme['monthly_amount'], 2)) {
    $_SESSION['error'] = "Amount mismatch.";
    header("Location: payments.php");
    exit;
}

// Check if payment is allowed
if (!$functions->canMakePayment($scheme['id'])) {
    $_SESSION['error'] = "Payment already made for this month.";
    header("Location: payments.php");
    exit;
}

// Calculate GST (3% as per note)
$gst_percent = 0.00;
$gst_amount   = round($amount * $gst_percent / 100, 2);
$total_amount = $amount + $gst_amount;

// Generate unique transaction ID
$txn_id = 'TXN' . date('Ymd') . strtoupper(substr(uniqid(), -6));

// Insert pending payment record
$due_date = $scheme['next_payment_date'];
$stmt = $conn->prepare("
    INSERT INTO payments
    (transaction_id, customer_id, scheme_id, customer_scheme_id, amount, payment_date, due_date, payment_method, status, gst_amount, total_amount)
    VALUES (?, ?, ?, ?, ?, ?, ?, 'cashfree', 'pending', ?, ?)
");
$stmt->execute([$txn_id, $customer_id, $scheme_id, $customer_scheme_id, $amount, $payment_date, $due_date, $gst_amount, $total_amount]);

// Prepare data for Cashfree order creation
$order_id = $txn_id;
$customer_name = $scheme['full_name'];
$customer_email = $scheme['email'];
$customer_phone = $scheme['phone'];

// Cashfree API endpoint based on mode
$api_url = (CASHFREE_MODE == 'PROD')
    ? 'https://api.cashfree.com/pg/orders'
    : 'https://sandbox.cashfree.com/pg/orders';

// Build request payload
$postData = [
    'order_id'          => $order_id,
    'order_amount'      => $total_amount,
    'order_currency'    => 'INR',
    'customer_details'  => [
        'customer_id'       => 'cust_' . $customer_id,
        'customer_name'     => $customer_name,
        'customer_email'    => $customer_email,
        'customer_phone'    => $customer_phone
    ],
    'order_meta'        => [
        'return_url'        => CASHFREE_RETURN_URL . '?order_id=' . $order_id,
        'notify_url'        => CASHFREE_NOTIFY_URL
    ]
];

// Call Cashfree API
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => $api_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'POST',
    CURLOPT_POSTFIELDS => json_encode($postData),
    CURLOPT_HTTPHEADER => [
        'X-Client-Secret: ' . CASHFREE_SECRET_KEY,
        'X-Client-Id: ' . CASHFREE_APP_ID,
        'Content-Type: application/json',
        'x-api-version: 2023-08-01'
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);

if ($err) {
    error_log("Cashfree cURL Error: " . $err);
    $_SESSION['error'] = "Payment gateway error. Please try again.";
    header("Location: payments.php");
    exit;
}

$result = json_decode($response, true);

if (isset($result['payment_session_id'])) {
    $payment_session_id = $result['payment_session_id'];
    $cf_order_id = $result['cf_order_id'] ?? $order_id;

    // Store Cashfree order ID in phonepe_transaction_id column
    $stmt = $conn->prepare("UPDATE payments SET phonepe_transaction_id = ? WHERE transaction_id = ?");
    $stmt->execute([$cf_order_id, $txn_id]);

    // Instead of auto-submitting a form, show a page with Cashfree JS SDK
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Redirecting to Cashfree...</title>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: #f8fafc;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .loader-container {
                text-align: center;
                background: white;
                padding: 40px;
                border-radius: 16px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.05);
                max-width: 400px;
            }
            .loader {
                border: 4px solid #f3f3f3;
                border-top: 4px solid #B4941F;
                border-radius: 50%;
                width: 50px;
                height: 50px;
                animation: spin 1s linear infinite;
                margin: 0 auto 20px;
            }
            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            p { color: #64748B; margin: 5px 0; }
            .btn {
                background: #B4941F;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 600;
                cursor: pointer;
                margin-top: 20px;
                display: none;
            }
            .btn:hover { background: #9a7e1a; }
        </style>
        <!-- Load Cashfree JS SDK -->
        <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    </head>
    <body>
        <div class="loader-container">
            <div class="loader" id="loader"></div>
            <h3>Preparing secure checkout...</h3>
            <p>You will be redirected to the payment page shortly.</p>
            <button class="btn" id="retryBtn" onclick="initiateCheckout()">Click here if not redirected</button>
        </div>

        <script>
            // Initialize the Cashfree object with your mode
            const cashfree = new Cashfree({
                mode: "<?php echo (CASHFREE_MODE == 'PROD' ? 'production' : 'sandbox'); ?>" // "production" or "sandbox"
            });

            function initiateCheckout() {
                let paymentSessionId = "<?php echo $payment_session_id; ?>";
                
                // Use the Cashfree JS SDK to render the checkout
                cashfree.checkout({
                    paymentSessionId: paymentSessionId,
                    redirectTarget: "_self" // or "_blank" to open in new tab
                });
            }

            // Automatically trigger checkout when page loads
            window.onload = function() {
                // Small delay to ensure everything is loaded
                setTimeout(initiateCheckout, 500);
            };
        </script>
    </body>
    </html>
    <?php
    exit;
} else {
    // Log the error
    error_log("Cashfree Order Creation Failed: " . print_r($result, true));
    $_SESSION['error'] = "Unable to initiate payment. Please contact support.";
    header("Location: payments.php");
    exit;
}