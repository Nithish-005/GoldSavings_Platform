<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/session.php';
require_once '../includes/digigold_helper.php';

Session::requireCustomer();

$enrollment_id = $_GET['enrollment_id'] ?? 0;
$status = $_GET['status'] ?? '';

if ($enrollment_id) {
    $stmt = $conn->prepare("SELECT e.*, s.scheme_name FROM dg_enrollments e JOIN dg_schemes s ON e.scheme_id = s.id WHERE e.id = ? AND e.user_id = ?");
    $stmt->execute([$enrollment_id, $_SESSION['user_id']]);
    $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
}

$success = ($status === 'success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Response | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .result-card { max-width: 500px; background: white; border-radius: 12px; padding: 40px; text-align: center; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <?php if ($success && $enrollment): ?>
    <div class="result-card">
        <div class="text-success mb-4">
            <i class="fas fa-check-circle" style="font-size: 4rem;"></i>
        </div>
        <h3>Payment Successful!</h3>
        <p class="text-muted">Your payment has been processed successfully.</p>
        <hr>
        <div class="text-start">
            <p><strong>Scheme:</strong> <?php echo htmlspecialchars($enrollment['scheme_name']); ?></p>
            <p><strong>Amount:</strong> Rs. <?php echo number_format($_GET['amount'] ?? 0); ?></p>
        </div>
        <a href="dg_scheme_detail.php?id=<?php echo $enrollment_id; ?>" class="btn btn-success w-100 mt-3">View My Scheme</a>
        <a href="dg_scheme_list.php" class="btn btn-outline-secondary w-100 mt-2">Back to Schemes</a>
    </div>
    <?php else: ?>
    <div class="result-card">
        <div class="text-danger mb-4">
            <i class="fas fa-times-circle" style="font-size: 4rem;"></i>
        </div>
        <h3>Payment Failed</h3>
        <p class="text-muted">Your payment could not be processed. Please try again.</p>
        <?php if ($enrollment_id): ?>
        <a href="dg_payment.php?id=<?php echo $enrollment_id; ?>" class="btn btn-primary w-100 mt-3">Try Again</a>
        <?php endif; ?>
        <a href="dg_scheme_list.php" class="btn btn-outline-secondary w-100 mt-2">Back to Schemes</a>
    </div>
    <?php endif; ?>
</body>
</html>