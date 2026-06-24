<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'clear_all':
        $count = $functions->clearAllCache();
        echo json_encode(['success' => true, 'message' => "Cleared $count cache files"]);
        break;
        
    case 'clear_gold_rates':
        global $cacheManager;
        if (isset($cacheManager)) {
            $count = $cacheManager->clearByPattern('gold_rates_');
            echo json_encode(['success' => true, 'message' => "Cleared $count gold rates cache files"]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cache manager not available']);
        }
        break;
        
    case 'clear_schemes':
        global $cacheManager;
        if (isset($cacheManager)) {
            $cacheManager->delete('active_schemes');
            echo json_encode(['success' => true, 'message' => 'Schemes cache cleared']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cache manager not available']);
        }
        break;
        
    case 'delete':
        $file = $_GET['file'] ?? '';
        if ($file) {
            $cache_file = APP_PATH . '/cache/' . $file;
            if (file_exists($cache_file) && unlink($cache_file)) {
                echo json_encode(['success' => true, 'message' => 'Cache file deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete cache file']);
            }
        }
        break;
        
    case 'stats':
        $stats = $functions->getCacheStats();
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>