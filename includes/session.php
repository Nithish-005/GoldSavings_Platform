<?php
// includes/session.php
require_once 'config.php';

class Session {
    
    // Start session if not already started
    private static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Check authentication and redirect if not logged in
    public static function requireLogin() {
        self::startSession();
        if (!isset($_SESSION['user_id'])) {
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($requestUri, '/admin') !== false) {
                header('Location: login.php');
                exit();
            } else {
                header('Location: ../login.php');
                exit();
            }
        }
    }
    
    // Check admin access
    public static function requireAdmin() {
        self::requireLogin();
        if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($requestUri, '/admin') !== false) {
                header('Location: login.php');
                exit();
            } else {
                header('Location: ../login.php');
                exit();
            }
        }
    }
    
    // Check customer access
    public static function requireCustomer() {
        self::requireLogin();
        if ($_SESSION['user_type'] != 'customer') {
            header('Location: ../login.php');
            exit();
        }
    }
    
    // Set flash message
    public static function setFlash($type, $message) {
        self::startSession();
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
            'timestamp' => time()
        ];
    }
    
    // Get flash message
    public static function getFlash() {
        self::startSession();
        if (isset($_SESSION['flash'])) {
            // Check if flash is not too old (5 seconds)
            if (time() - $_SESSION['flash']['timestamp'] < 5) {
                $flash = $_SESSION['flash'];
                unset($_SESSION['flash']);
                return $flash;
            }
            unset($_SESSION['flash']);
        }
        return null;
    }
    
    // Display flash message
    public static function displayFlash() {
        $flash = self::getFlash();
        if ($flash) {
            $alertClass = 'alert-' . $flash['type'];
            $icon = '';
            
            switch($flash['type']) {
                case 'success':
                    $icon = 'fa-check-circle';
                    break;
                case 'error':
                    $icon = 'fa-exclamation-circle';
                    break;
                case 'warning':
                    $icon = 'fa-exclamation-triangle';
                    break;
                case 'info':
                    $icon = 'fa-info-circle';
                    break;
            }
            
            echo "<div class='alert $alertClass alert-dismissible fade show' role='alert'>
                    <i class='fas $icon me-2'></i>
                    {$flash['message']}
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                  </div>";
        }
    }
}
?>