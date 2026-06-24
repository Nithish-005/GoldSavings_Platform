<?php
require_once 'config.php';

class CacheManager {
    private $cache_dir;
    private $conn;
    
    public function __construct($conn) {
        $this->cache_dir = APP_PATH . '/cache';
        $this->conn = $conn;
        
        // Create cache directory if it doesn't exist
        if (!is_dir($this->cache_dir)) {
            mkdir($this->cache_dir, 0755, true);
        }
    }
    
    // Cache data with expiration
    public function set($key, $data, $expiration = 3600) {
        $cache_file = $this->cache_dir . '/' . md5($key) . '.cache';
        $cache_data = [
            'data' => $data,
            'expires' => time() + $expiration
        ];
        
        return file_put_contents($cache_file, serialize($cache_data));
    }
    
    // Get cached data
    public function get($key) {
        $cache_file = $this->cache_dir . '/' . md5($key) . '.cache';
        
        if (!file_exists($cache_file)) {
            return null;
        }
        
        $cache_data = unserialize(file_get_contents($cache_file));
        
        // Check if cache has expired
        if ($cache_data['expires'] < time()) {
            unlink($cache_file);
            return null;
        }
        
        return $cache_data['data'];
    }
    
    // Delete specific cache
    public function delete($key) {
        $cache_file = $this->cache_dir . '/' . md5($key) . '.cache';
        
        if (file_exists($cache_file)) {
            return unlink($cache_file);
        }
        
        return false;
    }
    
    // Clear all cache
    public function clearAll() {
        $files = glob($this->cache_dir . '/*.cache');
        $count = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $count++;
            }
        }
        
        return $count;
    }
    
    // Get cache statistics
    public function getStats() {
        $files = glob($this->cache_dir . '/*.cache');
        $stats = [
            'total_files' => count($files),
            'total_size' => 0,
            'oldest' => null,
            'newest' => null
        ];
        
        foreach ($files as $file) {
            $stats['total_size'] += filesize($file);
            
            $mtime = filemtime($file);
            if (!$stats['oldest'] || $mtime < $stats['oldest']) {
                $stats['oldest'] = $mtime;
            }
            if (!$stats['newest'] || $mtime > $stats['newest']) {
                $stats['newest'] = $mtime;
            }
        }
        
        $stats['total_size_formatted'] = $this->formatBytes($stats['total_size']);
        $stats['oldest_formatted'] = $stats['oldest'] ? date('Y-m-d H:i:s', $stats['oldest']) : 'N/A';
        $stats['newest_formatted'] = $stats['newest'] ? date('Y-m-d H:i:s', $stats['newest']) : 'N/A';
        
        return $stats;
    }
    
    // Format bytes to human readable format
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
    
    // Cache database queries
    public function cacheQuery($key, $query, $params = [], $expiration = 3600) {
        // Try to get from cache first
        $cached = $this->get($key);
        
        if ($cached !== null) {
            return $cached;
        }
        
        // Execute query if not in cache
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetchAll();
            
            // Cache the result
            $this->set($key, $result, $expiration);
            
            return $result;
        } catch (Exception $e) {
            return null;
        }
    }
    
    // Clear cache by pattern
    public function clearByPattern($pattern) {
        $files = glob($this->cache_dir . '/' . $pattern . '*.cache');
        $count = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $count++;
            }
        }
        
        return $count;
    }
}

// Initialize cache manager
$cacheManager = new CacheManager($conn);

// Helper function to get cached gold rates
function getCachedGoldRates($force_refresh = false) {
    global $cacheManager, $conn;
    
    $cache_key = 'gold_rates_' . date('Y-m-d');
    
    if ($force_refresh) {
        $cacheManager->delete($cache_key);
    }
    
    $rates = $cacheManager->cacheQuery($cache_key, 
        "SELECT * FROM gold_rates ORDER BY effective_date DESC LIMIT 1",
        [], 3600); // Cache for 1 hour
    
    return $rates ? $rates[0] : null;
}

// Helper function to get cached schemes
function getCachedSchemes($force_refresh = false) {
    global $cacheManager, $conn;
    
    $cache_key = 'active_schemes';
    
    if ($force_refresh) {
        $cacheManager->delete($cache_key);
    }
    
    $schemes = $cacheManager->cacheQuery($cache_key,
        "SELECT * FROM schemes WHERE status = 'active' ORDER BY created_at DESC",
        [], 1800); // Cache for 30 minutes
    
    return $schemes;
}
?>