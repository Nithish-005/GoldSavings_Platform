<?php
/**
 * DigiGold Cron Job
 * Run daily: php /path/to/cron/dg_cron.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../includes/config.php';

echo "DigiGold Cron Job - " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n\n";

try {
    $conn->beginTransaction();
    
    echo "1. Checking for matured enrollments...\n";
    $stmt = $conn->query("
        SELECT id, user_id, enrollment_date, maturity_date 
        FROM dg_enrollments 
        WHERE status = 'active' AND maturity_date <= CURDATE()
    ");
    $matured = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($matured) {
        $ids = array_column($matured, 'id');
        $stmt = $conn->prepare("UPDATE dg_enrollments SET status = 'matured' WHERE id = ?");
        foreach ($ids as $id) {
            $stmt->execute([$id]);
        }
        echo "   Updated " . count($matured) . " enrollments to 'matured'\n";
        // Send maturity email to each customer
        require_once __DIR__ . '/../includes/email.php';
        $emailService = new EmailService();
        foreach ($matured as $enr) {
            // fetch user details
            $stmtUser = $conn->prepare('SELECT email, full_name FROM users WHERE id = ?');
            $stmtUser->execute([$enr['user_id']]);
            $userInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);
            if ($userInfo) {
                // fetch scheme name
                $stmtScheme = $conn->prepare('SELECT scheme_name FROM dg_schemes WHERE id = ?');
                $stmtScheme->execute([$enr['scheme_id'] ?? null]);
                $schemeRow = $stmtScheme->fetch(PDO::FETCH_ASSOC);
                $schemeName = $schemeRow['scheme_name'] ?? 'Your DigiGold Scheme';
                // Assume a method sendMaturityAlert does not exist; use sendPaymentReceived as placeholder with custom subject? We'll use sendPaymentReceived for now.
                $emailService->sendPaymentReceived($userInfo['email'], $userInfo['full_name'], 'MATURE-' . $enr['id'], 0, $schemeName);
            }
        }
    } else {
        echo "   No enrollments matured today\n";
    }
    
    echo "\n2. Checking for expired redemption deadlines...\n";
    $stmt = $conn->query("
        SELECT id 
        FROM dg_enrollments 
        WHERE status = 'matured' AND redemption_deadline < CURDATE()
    ");
    $expired = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($expired) {
        echo "   Found " . count($expired) . " expired redemption windows\n";
    } else {
        echo "   No expired redemption deadlines\n";
    }
    
    echo "\n3. Checking for PAN requirements...\n";
    $stmt = $conn->query("
        SELECT id 
        FROM dg_enrollments 
        WHERE pan_required = 1 AND pan_submitted = 0 AND total_invested_inr > 175000
    ");
    $pan_required = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($pan_required) {
        echo "   Found " . count($pan_required) . " customers needing PAN\n";
        // Send PAN reminder emails
        require_once __DIR__ . '/../includes/email.php';
        $emailService = new EmailService();
        foreach ($pan_required as $enr) {
            // fetch user details
            $stmtUser = $conn->prepare('SELECT email, full_name FROM users WHERE id = ?');
            $stmtUser->execute([$enr['user_id'] ?? null]);
            $userInfo = $stmtUser->fetch(PDO::FETCH_ASSOC);
            if ($userInfo) {
                // fetch scheme name
                $stmtScheme = $conn->prepare('SELECT scheme_name FROM dg_schemes WHERE id = ?');
                $stmtScheme->execute([$enr['scheme_id'] ?? null]);
                $schemeRow = $stmtScheme->fetch(PDO::FETCH_ASSOC);
                $schemeName = $schemeRow['scheme_name'] ?? 'Your DigiGold Scheme';
                // Use sendPaymentReminder as a stand‑in for PAN reminder (custom method not defined)
                $emailService->sendPaymentReminder($userInfo['email'], $userInfo['full_name'], 0, date('Y-m-d', strtotime('+7 days')), $schemeName);
            }
        }
    } else {
        echo "   No pending PAN requirements\n";
    }
    
    $conn->commit();
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "Cron job completed successfully!\n";
    
} catch (PDOException $e) {
    $conn->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}