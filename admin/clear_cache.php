<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Function to clear application-specific cache
function clearApplicationCache() {
    global $conn;
    
    $stmt = $conn->prepare("UPDATE gold_rates SET updated_at = NOW() WHERE id = 1");
    $stmt->execute();
    
    return true;
}

// Function to clear browser/session cache
function clearBrowserCache() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_unset();
        session_destroy();
        session_write_close();
        setcookie(session_name(), '', 0, '/');
    }
    
    $cache_types = [
        'session' => session_save_path() . '/*',
        'browser_cache' => APP_PATH . '/tmp/*',
        'opcache' => '/tmp/opcache*'
    ];
    
    foreach ($cache_types as $pattern) {
        $files = glob($pattern);
        foreach ($files as $file) {
            if (is_file($file) && filectime($file) < time() - 3600) {
                unlink($file);
            }
        }
    }
    
    return true;
}

// Main cache clearing function
function clearCache() {
    global $conn;
    
    $messages = [];
    $success = true;
    
    try {
        clearBrowserCache();
        $messages[] = "Browser session cache cleared.";
        
        if (function_exists('opcache_reset')) {
            opcache_reset();
            $messages[] = "PHP OPcache cleared.";
        }
        
        $cache_dir = APP_PATH . '/cache';
        if (!is_dir($cache_dir)) {
            mkdir($cache_dir, 0755, true);
            $messages[] = "Cache directory created.";
        }
        
        $files = glob($cache_dir . '/*');
        $count = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $count++;
            }
        }
        $messages[] = "Cleared $count cache files.";
        
        $tmp_dir = APP_PATH . '/tmp';
        if (!is_dir($tmp_dir)) {
            mkdir($tmp_dir, 0755, true);
        }
        $tmp_files = glob($tmp_dir . '/*');
        foreach ($tmp_files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        $stmt = $conn->prepare("UPDATE gold_rates SET updated_at = NOW() WHERE id = 1");
        $stmt->execute();
        $messages[] = "Application cache cleared.";
        
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, notification_type) VALUES (?, ?, ?, 'system')");
        $admin_name = $_SESSION['full_name'] ?? 'Admin';
        $stmt->execute([
            $_SESSION['user_id'],
            'System Cache Cleared',
            "All caches were cleared by $admin_name at " . date('Y-m-d H:i:s')
        ]);
        
        $messages[] = "Cache clearing completed successfully at " . date('Y-m-d H:i:s');
        
    } catch (Exception $e) {
        $messages[] = "Error clearing cache: " . $e->getMessage();
        $success = false;
    }
    
    return [
        'success' => $success,
        'messages' => $messages
    ];
}

// Handle cache clearing request
if ($_SERVER['REQUEST_METHOD'] == 'POST' || isset($_GET['action'])) {
    $result = clearCache();
    
    $_SESSION['cache_message'] = [
        'type' => $result['success'] ? 'success' : 'error',
        'messages' => $result['messages']
    ];
    
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clear Cache | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.05), rgba(245, 158, 11, 0.05));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .cache-card {
            max-width: 600px;
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .cache-header {
            background: linear-gradient(135deg, #DC2626, #F59E0B);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .cache-body {
            padding: 40px;
            background: white;
        }
        .btn-danger {
            background: linear-gradient(135deg, #DC2626, #F59E0B);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
        }
        .cache-item {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .cache-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class="cache-card">
        <div class="cache-header">
            <h1><i class="fas fa-broom me-2"></i>Clear System Cache</h1>
            <p class="mb-0">This will clear all cached data and temporary files</p>
        </div>
        <div class="cache-body">
            <div class="mb-4">
                <h5>What will be cleared:</h5>
                <div class="cache-item">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    PHP OpCache (if enabled)
                </div>
                <div class="cache-item">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Temporary cache files
                </div>
                <div class="cache-item">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Browser cache headers
                </div>
                <div class="cache-item">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    Application cache data
                </div>
            </div>
            
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Warning:</strong> This action cannot be undone. Clearing cache may temporarily slow down the application as caches rebuild.
            </div>
            
            <form method="POST" id="clearCacheForm">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-danger btn-lg">
                        <i class="fas fa-broom me-2"></i>Clear All Cache
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary btn-lg">
                        <i class="fas fa-arrow-left me-2"></i>Cancel & Return
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('clearCacheForm').addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to clear all cache? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Clearing Cache...';
            btn.disabled = true;
            
            return true;
        });
    </script>
</body>
</html>