<?php
require_once 'config.php';

// Database Backup Function
function backupDatabase() {
    global $conn;
    
    // Set headers for download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="clinta_digigold_backup_' . date('Y-m-d_H-i-s') . '.sql"');
    
    // Start output
    echo "-- Clinta Digi-Gold Database Backup\n";
    echo "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    echo "-- PHP Version: " . phpversion() . "\n";
    echo "-- Database: " . DB_NAME . "\n\n";
    
    // Get all tables
    $tables_query = $conn->query("SHOW TABLES");
    $tables = $tables_query->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        // Drop table if exists
        echo "DROP TABLE IF EXISTS `$table`;\n";
        
        // Get create table statement
        $create_query = $conn->query("SHOW CREATE TABLE `$table`");
        $create_stmt = $create_query->fetch(PDO::FETCH_ASSOC);
        echo $create_stmt['Create Table'] . ";\n\n";
        
        // Get table data
        $data_query = $conn->query("SELECT * FROM `$table`");
        $data = $data_query->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($data) > 0) {
            // Get column names
            $columns = array_keys($data[0]);
            
            // Start insert statement
            echo "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES \n";
            
            // Add data rows
            $row_count = count($data);
            for ($i = 0; $i < $row_count; $i++) {
                $row = $data[$i];
                $values = array_map(function($value) use ($conn) {
                    if (is_null($value)) {
                        return 'NULL';
                    } else {
                        // Escape special characters
                        return "'" . str_replace("'", "''", $value) . "'";
                    }
                }, array_values($row));
                
                echo "(" . implode(', ', $values) . ")";
                
                if ($i < $row_count - 1) {
                    echo ",\n";
                } else {
                    echo ";\n\n";
                }
            }
        }
        
        echo "\n";
    }
    
    // Add some useful statistics
    echo "\n-- Backup Statistics\n";
    echo "-- Total Tables: " . count($tables) . "\n";
    echo "-- Total Rows: ";
    
    $total_rows = 0;
    foreach ($tables as $table) {
        $count_query = $conn->query("SELECT COUNT(*) as cnt FROM `$table`");
        $count = $count_query->fetch(PDO::FETCH_ASSOC);
        $total_rows += $count['cnt'];
    }
    echo $total_rows . "\n";
    
    exit;
}

class Functions {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Format currency
    public static function formatCurrency($amount) {
        return '₹' . number_format($amount, 2);
    }
    
    // Format date
    public static function formatDate($date, $format = 'd M, Y') {
        if (empty($date)) return '';
        return date($format, strtotime($date));
    }
    
    // Generate random string
    public static function generateRandomString($length = 10) {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $randomString;
    }
    
    // Generate transaction ID
    public static function generateTransactionId() {
        return 'TXN' . date('Ymd') . self::generateRandomString(6);
    }
    
    // Get gold rate
    public function getGoldRate() {
        $stmt = $this->conn->prepare("SELECT * FROM gold_rates ORDER BY effective_date DESC LIMIT 1");
        $stmt->execute();
        return $stmt->fetch();
    }
    
    // Get scheme by ID
    public function getScheme($id) {
        $stmt = $this->conn->prepare("SELECT * FROM schemes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    // Get customer schemes
    public function getCustomerSchemes($customer_id) {
        $stmt = $this->conn->prepare("
            SELECT cs.*, s.scheme_name, s.scheme_type, s.scheme_code 
            FROM customer_schemes cs 
            JOIN schemes s ON cs.scheme_id = s.id 
            WHERE cs.customer_id = ? 
            AND cs.status = 'active'
            ORDER BY cs.created_at DESC
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll();
    }
    
    // Get customer payments
    public function getCustomerPayments($customer_id, $limit = 10) {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.scheme_name 
            FROM payments p 
            JOIN schemes s ON p.scheme_id = s.id 
            WHERE p.customer_id = ? 
            ORDER BY p.payment_date DESC 
            LIMIT " . (int)$limit
        );
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll();
    }
    
    // Get dashboard stats for admin
    public function getAdminStats() {
        $stats = [];
        
        // Total customers
        $stmt = $this->conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'customer' AND status = 'active'");
        $stats['total_customers'] = $stmt->fetch()['total'];
        
        // Active schemes
        $stmt = $this->conn->query("SELECT COUNT(*) as total FROM schemes WHERE status = 'active'");
        $stats['active_schemes'] = $stmt->fetch()['total'];
        
        // Monthly revenue
        $stmt = $this->conn->query("
            SELECT SUM(total_amount) as revenue 
            FROM payments 
            WHERE status = 'completed' 
            AND MONTH(payment_date) = MONTH(CURRENT_DATE()) 
            AND YEAR(payment_date) = YEAR(CURRENT_DATE())
        ");
        $stats['monthly_revenue'] = $stmt->fetch()['revenue'] ?? 0;
        
        // Pending payments
        $stmt = $this->conn->query("SELECT COUNT(*) as total FROM payments WHERE status = 'pending' AND due_date <= CURDATE()");
        $stats['pending_payments'] = $stmt->fetch()['total'];
        
        return $stats;
    }
    
    // Get dashboard stats for customer
    public function getCustomerStats($customer_id) {
        $stats = [];
        
        // Total investment
        $stmt = $this->conn->prepare("
            SELECT COALESCE(SUM(p.total_amount), 0) as total_investment 
            FROM payments p 
            WHERE p.customer_id = ? AND p.status = 'completed'
        ");
        $stmt->execute([$customer_id]);
        $stats['total_investment'] = $stmt->fetch()['total_investment'] ?? 0;
        
        // Active schemes
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as active_schemes 
            FROM customer_schemes 
            WHERE customer_id = ? AND status = 'active'
        ");
        $stmt->execute([$customer_id]);
        $stats['active_schemes'] = $stmt->fetch()['active_schemes'] ?? 0;
        
        // Next payment
        $stmt = $this->conn->prepare("
            SELECT MIN(next_payment_date) as next_payment 
            FROM customer_schemes 
            WHERE customer_id = ? AND status = 'active'
        ");
        $stmt->execute([$customer_id]);
        $result = $stmt->fetch();
        $stats['next_payment'] = $result['next_payment'] ?? null;
        
        return $stats;
    }
    
    // Send notification
    public function sendNotification($user_id, $title, $message, $type = 'system') {
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (user_id, title, message, notification_type) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$user_id, $title, $message, $type]);
    }
    
    // Get user notifications
    public function getUserNotifications($user_id, $unread_only = false, $limit = 10) {
        $sql = "
            SELECT * FROM notifications 
            WHERE user_id = ? 
        ";
        
        if ($unread_only) {
            $sql .= " AND is_read = 0";
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT " . (int)$limit;
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }
    
    // Mark notification as read
    public function markNotificationRead($notification_id) {
        $stmt = $this->conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        return $stmt->execute([$notification_id]);
    }
    
    // Calculate scheme progress
    public function calculateSchemeProgress($customer_scheme_id) {
        $stmt = $this->conn->prepare("
            SELECT paid_months, tenure_months 
            FROM customer_schemes 
            WHERE id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $scheme = $stmt->fetch();
        
        if ($scheme && $scheme['tenure_months'] > 0) {
            return round(($scheme['paid_months'] / $scheme['tenure_months']) * 100, 2);
        }
        return 0;
    }
    
    // NEW FUNCTIONS FOR MISSED PAYMENT LOGIC
    
    // Check and mark missed payments
    public function checkMissedPayments($customer_scheme_id) {
        $stmt = $this->conn->prepare("
            SELECT cs.*, s.tenure_months 
            FROM customer_schemes cs 
            JOIN schemes s ON cs.scheme_id = s.id 
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $scheme = $stmt->fetch();
        
        if (!$scheme) return false;
        
        // Calculate expected month based on start date
        $start_date = new DateTime($scheme['start_date']);
        $current_date = new DateTime();
        $interval = $start_date->diff($current_date);
        $expected_month = ($interval->y * 12) + $interval->m + 1;
        
        // Don't exceed tenure
        if ($expected_month > $scheme['tenure_months']) {
            $expected_month = $scheme['tenure_months'];
        }
        
        // Check for missed payments (months that should have been paid but weren't)
        for ($month = $scheme['paid_months'] + 1; $month <= $expected_month; $month++) {
            // Check if already recorded as missed
            $check_stmt = $this->conn->prepare("
                SELECT id FROM missed_payments 
                WHERE customer_scheme_id = ? AND installment_month = ?
            ");
            $check_stmt->execute([$customer_scheme_id, $month]);
            
            if (!$check_stmt->fetch()) {
                // Calculate due date for this month
                $due_date = clone $start_date;
                $due_date->modify("+" . ($month - 1) . " months");
                
                // Record missed payment
                $missed_stmt = $this->conn->prepare("
                    INSERT INTO missed_payments 
                    (customer_scheme_id, installment_month, due_date, amount, status)
                    VALUES (?, ?, ?, ?, 'missed')
                ");
                $missed_stmt->execute([
                    $customer_scheme_id,
                    $month,
                    $due_date->format('Y-m-d'),
                    $scheme['monthly_amount']
                ]);
            }
        }
        
        // Update missed months count
        $count_stmt = $this->conn->prepare("
            SELECT COUNT(*) as missed_count 
            FROM missed_payments 
            WHERE customer_scheme_id = ? AND status = 'missed'
        ");
        $count_stmt->execute([$customer_scheme_id]);
        $missed_count = $count_stmt->fetch()['missed_count'];
        
        $update_stmt = $this->conn->prepare("
            UPDATE customer_schemes 
            SET missed_months = ?
            WHERE id = ?
        ");
        $update_stmt->execute([
            $missed_count,
            $customer_scheme_id
        ]);
        
        return true;
    }
    
    // Get next payment amount
    public function getNextPaymentAmount($customer_scheme_id) {
        $stmt = $this->conn->prepare("
            SELECT cs.monthly_amount, cs.paid_months, cs.missed_months,
                   s.tenure_months, cs.start_date
            FROM customer_schemes cs 
            JOIN schemes s ON cs.scheme_id = s.id 
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $scheme = $stmt->fetch();
        
        if (!$scheme) return 0;
        
        // Calculate current month based on start date
        $start_date = new DateTime($scheme['start_date']);
        $current_date = new DateTime();
        $interval = $start_date->diff($current_date);
        $current_month = ($interval->y * 12) + $interval->m + 1;
        
        // If we're in maturity period, return sum of all missed payments
        if ($current_month > $scheme['tenure_months']) {
            $missed_stmt = $this->conn->prepare("
                SELECT SUM(amount) as total_missed 
                FROM missed_payments 
                WHERE customer_scheme_id = ? AND status = 'missed'
            ");
            $missed_stmt->execute([$customer_scheme_id]);
            $missed_total = $missed_stmt->fetch()['total_missed'];
            return $missed_total ?: 0;
        }
        
        // Regular month - only current month's installment
        return $scheme['monthly_amount'];
    }
    
    // Check if scheme is in maturity period
    public function isMaturityPeriod($customer_scheme_id) {
        $stmt = $this->conn->prepare("
            SELECT cs.paid_months, s.tenure_months, cs.start_date
            FROM customer_schemes cs 
            JOIN schemes s ON cs.scheme_id = s.id 
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $scheme = $stmt->fetch();
        
        if (!$scheme) return false;
        
        $start_date = new DateTime($scheme['start_date']);
        $current_date = new DateTime();
        $interval = $start_date->diff($current_date);
        $current_month = ($interval->y * 12) + $interval->m + 1;
        
        return $current_month > $scheme['tenure_months'];
    }
    
    // Check if customer can make payment for this scheme
    public function canMakePayment($customer_scheme_id) {
        // Get scheme details
        $stmt = $this->conn->prepare("
            SELECT cs.*, s.tenure_months 
            FROM customer_schemes cs 
            JOIN schemes s ON cs.scheme_id = s.id 
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $scheme = $stmt->fetch();
        
        if (!$scheme) return false;
        
        // If scheme is completed, cancelled or exited, no payment allowed
        if (in_array($scheme['scheme_status'], ['completed', 'cancelled', 'exited'])) {
            return false;
        }
        
        // If all months are paid, no payment allowed
        if ($scheme['paid_months'] >= $scheme['tenure_months']) {
            return false;
        }
        
        // Check if in maturity period
        $start_date = new DateTime($scheme['start_date']);
        $current_date = new DateTime();
        $interval = $start_date->diff($current_date);
        $current_month = ($interval->y * 12) + $interval->m + 1;
        
        if ($current_month > $scheme['tenure_months']) {
            // Maturity period - can only pay missed payments
            $missed_stmt = $this->conn->prepare("
                SELECT COUNT(*) as missed_count 
                FROM missed_payments 
                WHERE customer_scheme_id = ? AND status = 'missed'
            ");
            $missed_stmt->execute([$customer_scheme_id]);
            $missed_count = $missed_stmt->fetch()['missed_count'];
            
            // Can pay if there are missed payments
            return $missed_count > 0;
        } else {
            // Regular period - check if current month is already paid
            // Current month should be paid_months + 1
            return ($scheme['paid_months'] + 1) <= $current_month;
        }
    }
    
    /**
     * Process a successful payment:
     * - Updates customer_scheme (paid_months, next_payment_date, gold accumulated)
     * - Handles missed payment clearing during maturity period
     * - Marks scheme as completed if all installments paid
     *
     * @param int $customer_scheme_id
     * @param float $amount (base amount, excluding GST)
     * @param string $txn_id transaction ID for reference
     * @throws Exception
     */
    public function processSuccessfulPayment($customer_scheme_id, $amount, $txn_id) {
        // Fetch scheme details
        $stmt = $this->conn->prepare("
            SELECT cs.*, s.gold_per_month, s.tenure_months, s.scheme_type
            FROM customer_schemes cs
            JOIN schemes s ON cs.scheme_id = s.id
            WHERE cs.id = ?
        ");
        $stmt->execute([$customer_scheme_id]);
        $scheme = $stmt->fetch();

        if (!$scheme) {
            throw new Exception("Customer scheme not found for ID: " . $customer_scheme_id);
        }

        // Calculate current month based on start date
        $start_date = new DateTime($scheme['start_date']);
        $current_date = new DateTime();
        $interval = $start_date->diff($current_date);
        $current_month = ($interval->y * 12) + $interval->m + 1;

        // Determine if we are in maturity period
        if ($current_month > $scheme['tenure_months']) {
            // MATURITY PERIOD: Clear one missed payment
            $stmt_missed = $this->conn->prepare("
                SELECT id, amount FROM missed_payments
                WHERE customer_scheme_id = ? AND status = 'missed'
                ORDER BY installment_month ASC
                LIMIT 1
            ");
            $stmt_missed->execute([$customer_scheme_id]);
            $missed = $stmt_missed->fetch();

            if ($missed) {
                // Mark the missed payment as cleared
                $clear_stmt = $this->conn->prepare("
                    UPDATE missed_payments SET status = 'cleared', cleared_date = CURDATE()
                    WHERE id = ?
                ");
                $clear_stmt->execute([$missed['id']]);

                // Recalculate missed_months count
                $count_stmt = $this->conn->prepare("
                    SELECT COUNT(*) as missed_count FROM missed_payments
                    WHERE customer_scheme_id = ? AND status = 'missed'
                ");
                $count_stmt->execute([$customer_scheme_id]);
                $missed_count = $count_stmt->fetch()['missed_count'];

                $update_cs = $this->conn->prepare("
                    UPDATE customer_schemes SET missed_months = ? WHERE id = ?
                ");
                $update_cs->execute([$missed_count, $customer_scheme_id]);

                // If all missed payments are cleared and paid_months already equals tenure, mark as completed
                if ($missed_count == 0 && $scheme['paid_months'] >= $scheme['tenure_months']) {
                    $complete = $this->conn->prepare("
                        UPDATE customer_schemes SET scheme_status = 'completed', status = 'completed' WHERE id = ?
                    ");
                    $complete->execute([$customer_scheme_id]);
                }
            } else {
                // No missed payment found, but payment was made – maybe it's an extra?
                // We'll simply increment paid_months if possible (but should not happen)
                error_log("processSuccessfulPayment: No missed payment found for scheme $customer_scheme_id in maturity period. Payment ignored.");
            }
        } else {
            // REGULAR PERIOD: Increment paid_months and update next_payment_date
            $new_paid = $scheme['paid_months'] + 1;
            $new_next_payment = null;
            
            if ($new_paid < $scheme['tenure_months']) {
                // Calculate next payment date: add one month to current next_payment_date
                if ($scheme['next_payment_date']) {
                    $next_date = new DateTime($scheme['next_payment_date']);
                    $next_date->modify('+1 month');
                    $new_next_payment = $next_date->format('Y-m-d');
                } else {
                    // Fallback: calculate from start date
                    $next_date = clone $start_date;
                    $next_date->modify('+' . $new_paid . ' months');
                    $new_next_payment = $next_date->format('Y-m-d');
                }
            } else {
                // All regular installments completed
                $new_next_payment = null; // No further due date
            }

            // Update customer_schemes
            $update = $this->conn->prepare("
                UPDATE customer_schemes 
                SET paid_months = ?, next_payment_date = ?
                WHERE id = ?
            ");
            $update->execute([$new_paid, $new_next_payment, $customer_scheme_id]);

            // Update gold accumulated if scheme has gold_per_month
            if (!empty($scheme['gold_per_month']) && $scheme['gold_per_month'] > 0) {
                $gold_to_add = $scheme['gold_per_month'];
                $new_gold = $scheme['total_gold_accumulated'] + $gold_to_add;
                $gold_update = $this->conn->prepare("
                    UPDATE customer_schemes SET total_gold_accumulated = ? WHERE id = ?
                ");
                $gold_update->execute([$new_gold, $customer_scheme_id]);
            }

            // If all regular installments are now paid, check if any missed payments exist
            if ($new_paid >= $scheme['tenure_months']) {
                $missed_check = $this->conn->prepare("
                    SELECT COUNT(*) as missed_count FROM missed_payments
                    WHERE customer_scheme_id = ? AND status = 'missed'
                ");
                $missed_check->execute([$customer_scheme_id]);
                $missed_count = $missed_check->fetch()['missed_count'];

                if ($missed_count == 0) {
                    // No missed payments, scheme is fully completed
                    $complete = $this->conn->prepare("
                        UPDATE customer_schemes SET scheme_status = 'completed', status = 'completed' WHERE id = ?
                    ");
                    $complete->execute([$customer_scheme_id]);
                } else {
                    // There are missed payments, so scheme enters maturity period
                    $maturity = $this->conn->prepare("
                        UPDATE customer_schemes SET scheme_status = 'maturity' WHERE id = ?
                    ");
                    $maturity->execute([$customer_scheme_id]);
                }
            }
        }

        // After processing, re-check missed payments (optional, but good practice)
        $this->checkMissedPayments($customer_scheme_id);
    }

/**
     * Process a new gold investment.
     */
    public static function processGoldInvestment(int $userId, float $rupeeAmount, float $goldRate): array {
        global $conn;

        if ($rupeeAmount < 10) {
            return ['success' => false, 'message' => 'Minimum investment is ₹10.'];
        }
        if ($rupeeAmount > 500000) {
            return ['success' => false, 'message' => 'Maximum single investment is ₹5,00,000.'];
        }
        if ($goldRate <= 0) {
            return ['success' => false, 'message' => 'Invalid gold rate. Please refresh and try again.'];
        }

        $goldGrams = round($rupeeAmount / $goldRate, 4);

        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare("
                INSERT INTO gold_investments 
                (user_id, rupee_amount, gold_rate_per_gram, gold_grams_credited, payment_status)
                VALUES (?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$userId, $rupeeAmount, $goldRate, $goldGrams]);
            $investmentId = $conn->lastInsertId();

            $conn->commit();

            return [
                'success' => true,
                'message' => 'Investment initiated.',
                'investment_id' => (int) $investmentId,
                'gold_grams' => $goldGrams,
            ];

        } catch (PDOException $e) {
            $conn->rollBack();
            error_log('processGoldInvestment error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'A database error occurred. Please try again.'];
        }
    }

    /**
     * Credit gold after successful payment.
     */
    public static function creditGoldAfterPayment(int $investmentId, string $paymentRef, string $orderId): bool {
        global $conn;

        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare("SELECT * FROM gold_investments WHERE id = ? AND payment_status = 'pending' LIMIT 1");
            $stmt->execute([$investmentId]);
            $inv = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$inv) {
                $conn->rollBack();
                return false;
            }

            $stmt = $conn->prepare("
                UPDATE gold_investments 
                SET payment_status = 'completed', payment_ref = ?, payment_order_id = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$paymentRef, $orderId, $investmentId]);

            $stmt = $conn->prepare("
                UPDATE users 
                SET gold_balance = gold_balance + ?,
                    total_invested = total_invested + ?
                WHERE id = ?
            ");
            $stmt->execute([$inv['gold_grams_credited'], $inv['rupee_amount'], $inv['user_id']]);

            // Send notification
            $notifStmt = $conn->prepare("
                INSERT INTO notifications (user_id, title, message, type, status)
                VALUES (?, ?, ?, ?, 'unread')
            ");
            $notifStmt->execute([
                $inv['user_id'],
                'Gold Credited!',
                number_format($inv['gold_grams_credited'], 4) . 'g gold added for ₹' . number_format($inv['rupee_amount'], 2),
                'gold_credit'
            ]);

            $conn->commit();
            return true;

        } catch (PDOException $e) {
            $conn->rollBack();
            error_log('creditGoldAfterPayment error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get investment history for a user.
     */
    public static function getGoldInvestments(int $userId, int $limit = 20, int $offset = 0): array {
        global $conn;
        $stmt = $conn->prepare("
            SELECT id, rupee_amount, gold_rate_per_gram, gold_grams_credited, 
                   payment_status, payment_ref, created_at
            FROM gold_investments
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get user's current gold balance in grams.
     */
    public static function getUserGoldBalance(int $userId): array {
        global $conn;
        $stmt = $conn->prepare("SELECT gold_balance, total_invested FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: ['gold_balance' => 0, 'total_invested' => 0];
    }

    } // END OF CLASS

function logAction($type, $action, $details = '', $userId = null) {
    global $conn;
    
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $conn->prepare("
            INSERT INTO system_logs (user_id, log_type, action, details, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId ?: ($_SESSION['user_id'] ?? null),
            $type,
            $action,
            $details,
            $ip_address,
            $user_agent
        ]);
        
        return true;
    } catch (Exception $e) {
        // If logging fails, don't break the application
        error_log("Failed to log action: " . $e->getMessage());
        return false;
    }
}

// Initialize functions object
$functions = new Functions($conn);
?>