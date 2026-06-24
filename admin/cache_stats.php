<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

// Check admin access
Session::requireAdmin();

// Get cache statistics
$cache_stats = $functions->getCacheStats();

// Handle cache clearing from this page
if (isset($_POST['clear_cache'])) {
    $result = $functions->clearAllCache();
    $_SESSION['flash_message'] = "Cleared $result cache files.";
    header('Location: cache_stats.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cache Statistics | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Cache Statistics</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="clear_cache.php" class="btn btn-danger me-2">
                            <i class="fas fa-broom me-2"></i>Clear All Cache
                        </a>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['flash_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['flash_message']); ?>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Cache Information</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($cache_stats): ?>
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <tbody>
                                                <tr>
                                                    <th>Total Cache Files</th>
                                                    <td><?php echo $cache_stats['total_files']; ?></td>
                                                </tr>
                                                <tr>
                                                    <th>Total Cache Size</th>
                                                    <td><?php echo $cache_stats['total_size_formatted']; ?></td>
                                                </tr>
                                                <tr>
                                                    <th>Oldest Cache</th>
                                                    <td><?php echo $cache_stats['oldest_formatted']; ?></td>
                                                </tr>
                                                <tr>
                                                    <th>Newest Cache</th>
                                                    <td><?php echo $cache_stats['newest_formatted']; ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No cache statistics available.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Cache Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="clear_cache.php" class="btn btn-danger">
                                        <i class="fas fa-broom me-2"></i>Clear All Cache
                                    </a>
                                    <button class="btn btn-warning" onclick="clearSpecificCache()">
                                        <i class="fas fa-eraser me-2"></i>Clear Gold Rates Cache
                                    </button>
                                    <button class="btn btn-info" onclick="clearSchemesCache()">
                                        <i class="fas fa-eraser me-2"></i>Clear Schemes Cache
                                    </button>
                                </div>
                                
                                <div class="mt-4">
                                    <h6>Quick Clear Options:</h6>
                                    <form method="POST" class="d-inline">
                                        <button type="submit" name="clear_cache" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-sync-alt me-1"></i>Refresh Cache
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Cache Files</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $cache_dir = APP_PATH . '/cache';
                        $files = glob($cache_dir . '/*.cache');
                        
                        if (count($files) > 0):
                        ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Size</th>
                                        <th>Last Modified</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $file): ?>
                                    <tr>
                                        <td><?php echo basename($file); ?></td>
                                        <td><?php echo formatBytes(filesize($file)); ?></td>
                                        <td><?php echo date('Y-m-d H:i:s', filemtime($file)); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteCacheFile('<?php echo basename($file); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <p class="text-muted">No cache files found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function formatBytes(bytes, decimals = 2) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }
        
        function clearSpecificCache() {
            if (confirm('Clear gold rates cache?')) {
                fetch('../api/cache.php?action=clear_gold_rates')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            location.reload();
                        }
                    });
            }
        }
        
        function clearSchemesCache() {
            if (confirm('Clear schemes cache?')) {
                fetch('../api/cache.php?action=clear_schemes')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            location.reload();
                        }
                    });
            }
        }
        
        function deleteCacheFile(filename) {
            if (confirm('Delete this cache file?')) {
                fetch('../api/cache.php?action=delete&file=' + encodeURIComponent(filename))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            location.reload();
                        }
                    });
            }
        }
    </script>
</body>
</html>