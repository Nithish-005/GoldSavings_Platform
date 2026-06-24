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
            $username = filter_var($data['username'], FILTER_SANITIZE_STRING);
            $email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
            $password = password_hash($data['password'], PASSWORD_DEFAULT);
            $user_type = 'customer';
            $full_name = filter_var($data['full_name'], FILTER_SANITIZE_STRING);
            $phone = filter_var($data['phone'], FILTER_SANITIZE_STRING);
            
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
            $stmt = $this->conn->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                
                // Update last login
                $updateStmt = $this->conn->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
                $updateStmt->execute([$user['id']]);
                
                return ['success' => true, 'user_type' => $user['user_type']];
            } else {
                return ['success' => false, 'error' => 'Invalid credentials'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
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