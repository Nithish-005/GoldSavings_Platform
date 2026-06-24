<?php
// File: customer/test-pwa.php
?>
<!DOCTYPE html>
<html>
<head>
    <title>PWA Test</title>
    <link rel="manifest" href="manifest.json">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body>
    <h1>PWA Test Page</h1>
    <button onclick="testPWA()">Test PWA Features</button>
    <div id="result"></div>
    
    <script>
    function testPWA() {
        const tests = {
            'HTTPS': window.location.protocol === 'https:',
            'Service Worker': 'serviceWorker' in navigator,
            'Manifest': document.querySelector('link[rel="manifest"]') !== null,
            'Install Prompt': 'BeforeInstallPromptEvent' in window,
            'Standalone': window.matchMedia('(display-mode: standalone)').matches
        };
        
        let result = '<h3>Test Results:</h3><ul>';
        for (const [test, passed] of Object.entries(tests)) {
            result += `<li>${test}: ${passed ? '✅ PASS' : '❌ FAIL'}</li>`;
        }
        result += '</ul>';
        
        document.getElementById('result').innerHTML = result;
        
        // Try to register service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('service-worker.js')
                .then(reg => {
                    console.log('SW registered:', reg);
                    result += '<p>✅ Service Worker Registered</p>';
                })
                .catch(err => {
                    console.log('SW failed:', err);
                    result += `<p>❌ Service Worker Failed: ${err.message}</p>`;
                });
        }
    }
    
    // Auto-test on load
    setTimeout(testPWA, 1000);
    </script>
</body>
</html>