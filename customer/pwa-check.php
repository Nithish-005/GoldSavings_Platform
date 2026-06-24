<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

Session::requireCustomer();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PWA Status Check | <?php echo APP_NAME; ?></title>
    <link rel="manifest" href="manifest.json">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .status { padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .warning { background: #fff3cd; color: #856404; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <h1>PWA Status Check</h1>
    
    <div id="statusResults">
        <div class="status info">Checking PWA capabilities...</div>
    </div>
    
    <div class="mt-4">
        <h3>Quick Test:</h3>
        <button onclick="checkPWAStatus()" class="btn btn-primary">Check PWA Status</button>
        <button onclick="clearPWAStorage()" class="btn btn-warning">Clear PWA Storage</button>
    </div>
    
    <div class="mt-4">
        <a href="dashboard.php" class="btn btn-success">Back to Dashboard</a>
    </div>
    
    <script>
        function checkPWAStatus() {
            const results = document.getElementById('statusResults');
            let html = '<h3>PWA Status Report:</h3>';
            
            // HTTPS check
            const isHTTPS = window.location.protocol === 'https:';
            html += `<div class="status ${isHTTPS ? 'success' : 'error'}">
                <strong>HTTPS:</strong> ${isHTTPS ? '✓ Secure connection' : '✗ Not secure (PWA requires HTTPS)'}
            </div>`;
            
            // Service Worker support
            const hasSW = 'serviceWorker' in navigator;
            html += `<div class="status ${hasSW ? 'success' : 'warning'}">
                <strong>Service Worker:</strong> ${hasSW ? '✓ Supported' : '✗ Not supported'}
            </div>`;
            
            // Manifest support
            const hasManifest = document.querySelector('link[rel="manifest"]') !== null;
            html += `<div class="status ${hasManifest ? 'success' : 'warning'}">
                <strong>Web App Manifest:</strong> ${hasManifest ? '✓ Found' : '✗ Not found'}
            </div>`;
            
            // Install prompt support
            const hasInstallPrompt = 'BeforeInstallPromptEvent' in window;
            html += `<div class="status ${hasInstallPrompt ? 'success' : 'info'}">
                <strong>Install Prompt:</strong> ${hasInstallPrompt ? '✓ Available' : '✗ May require manual install'}
            </div>`;
            
            // Standalone mode check
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches;
            html += `<div class="status ${isStandalone ? 'success' : 'info'}">
                <strong>Display Mode:</strong> ${isStandalone ? '✓ Running as standalone app' : 'Running in browser'}
            </div>`;
            
            // LocalStorage check
            const isInstalled = localStorage.getItem('pwa_installed') === 'true';
            const isDismissed = localStorage.getItem('pwa_dismissed') === 'true';
            html += `<div class="status info">
                <strong>LocalStorage:</strong> 
                Installed: ${isInstalled ? 'Yes' : 'No'}, 
                Dismissed: ${isDismissed ? 'Yes' : 'No'}
            </div>`;
            
            // iOS check
            const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
            html += `<div class="status info">
                <strong>Device:</strong> ${isIOS ? 'iOS Device' : 'Other'}
            </div>`;
            
            results.innerHTML = html;
            
            // Register service worker if available
            if (hasSW && isHTTPS) {
                navigator.serviceWorker.register('service-worker.js')
                    .then(reg => {
                        console.log('Service Worker registered:', reg);
                        html += `<div class="status success">
                            <strong>Service Worker Registration:</strong> ✓ Successful
                        </div>`;
                        results.innerHTML = html;
                    })
                    .catch(err => {
                        console.error('Service Worker registration failed:', err);
                        html += `<div class="status error">
                            <strong>Service Worker Registration:</strong> ✗ Failed: ${err.message}
                        </div>`;
                        results.innerHTML = html;
                    });
            }
        }
        
        function clearPWAStorage() {
            localStorage.removeItem('pwa_installed');
            localStorage.removeItem('pwa_dismissed');
            alert('PWA storage cleared! Refresh the page.');
        }
        
        // Auto-check on page load
        setTimeout(checkPWAStatus, 1000);
    </script>
</body>
</html>