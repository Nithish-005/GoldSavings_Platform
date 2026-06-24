<?php
require_once 'config.php';

class Auth {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // User registration
    public function register($data) {
        try {
            // Updated sanitization methods for PHP 8.1+
            $username = isset($data['username']) ? htmlspecialchars($data['username'], ENT_QUOTES, 'UTF-8') : '';
            $email = isset($data['email']) ? filter_var($data['email'], FILTER_SANITIZE_EMAIL) : '';
            $password = isset($data['password']) ? $data['password'] : '';
            $user_type = 'customer';
            $full_name = isset($data['full_name']) ? htmlspecialchars($data['full_name'], ENT_QUOTES, 'UTF-8') : '';
            $phone = isset($data['phone']) ? htmlspecialchars($data['phone'], ENT_QUOTES, 'UTF-8') : '';
            
            // Validate required fields
            if (empty($username) || empty($email) || empty($password) || empty($full_name) || empty($phone)) {
                return ['success' => false, 'message' => 'All required fields must be filled'];
            }
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }

            // Check for duplicate email
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'This email address is already registered.'];
            }

            // Check for duplicate username
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'This username is already taken.'];
            }

            // Password policy enforcement
            if (strlen($password) < 8) {
                return ['success' => false, 'message' => 'Password must be at least 8 characters.'];
            }
            if (!preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
                return ['success' => false, 'message' => 'Password must contain at least one number and one special character.'];
            }

            // Hash the password after validation
            $password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $this->conn->prepare("INSERT INTO users (username, email, password, user_type, full_name, phone, status) 
                                         VALUES (?, ?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$username, $email, $password, $user_type, $full_name, $phone]);
            
            return ['success' => true, 'user_id' => $this->conn->lastInsertId()];
        } catch(PDOException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    // User login
    public function login($username, $password) {
        try {
            // Sanitize input
            $username = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $windowStart = date('Y-m-d H:i:s', strtotime('-15 minutes'));

            // Rate limiting check
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM login_attempts 
                 WHERE (identifier = ? OR ip_address = ?) AND attempted_at > ?"
            );
            $stmt->execute([$username, $ip, $windowStart]);
            $attempts = (int) $stmt->fetchColumn();

            if ($attempts >= 5) {
                return ['success' => false, 'message' => 'Too many failed attempts. Please wait 15 minutes.'];
            }
            
            $stmt = $this->conn->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Clear failed attempts on success
                $delStmt = $this->conn->prepare("DELETE FROM login_attempts WHERE identifier = ?");
                $delStmt->execute([$username]);

                // Regenerate session ID to prevent fixation
                session_regenerate_id(true);
                
                // Sanitize session data
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
                $_SESSION['user_type'] = htmlspecialchars($user['user_type'], ENT_QUOTES, 'UTF-8');
                $_SESSION['full_name'] = htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8');
                $_SESSION['email'] = filter_var($user['email'], FILTER_SANITIZE_EMAIL);
                
                // Update last login
                $updateStmt = $this->conn->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
                
                return ['success' => true, 'user_type' => $user['user_type']];
            } else {
                // Record failed attempt
                $failStmt = $this->conn->prepare("INSERT INTO login_attempts (identifier, ip_address) VALUES (?, ?)");
                $failStmt->execute([$username, $ip]);
                
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    // Check if user is logged in
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Check if user is admin
    public static function isAdmin() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
    }
    
    // Check if user is customer
    public static function isCustomer() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'customer';
    }
    
    // Logout
    public static function logout() {
        session_destroy();
        return true;
    }
    
    // Get current user info
    public static function getUser() {
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'user_type' => $_SESSION['user_type'],
                'full_name' => $_SESSION['full_name'],
                'email' => $_SESSION['email']
            ];
        }
        return null;
    }
}

// Initialize auth object
$auth = new Auth($conn);
?>