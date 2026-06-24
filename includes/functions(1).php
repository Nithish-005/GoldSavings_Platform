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