<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/session.php';

Session::requireCustomer();
$customer_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Push Notifications | <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="user-id" content="<?php echo $customer_id; ?>">
    <style>
        body { padding: 20px; background: #f8f9fa; }
        .debug-card { margin-bottom: 15px; }
        .success { color: #198754; }
        .error { color: #dc3545; }
        .warning { color: #fd7e14; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-bell me-2"></i>Push Notification Test Panel</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Current User ID:</strong> <?php echo $customer_id; ?><br>
                            <strong>Current URL:</strong> <span id="currentUrl"></span>
                        </div>

                        <!-- Debug Information -->
                        <div class="card debug-card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0">Browser Capability Check</h5>
                            </div>
                            <div class="card-body">
                                <div id="debugInfo">
                                    <p><i class="fas fa-spinner fa-spin"></i> Checking browser capabilities...</p>
                                </div>
                            </div>
                        </div>

                        <!-- Test Controls -->
                        <div class="card debug-card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0">Test Controls</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <button class="btn btn-primary w-100" onclick="checkPushSupport()">
                                            <i class="fas fa-search me-2"></i>Check Support
                                        </button>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <button class="btn btn-success w-100" onclick="requestPermission()">
                                            <i class="fas fa-key me-2"></i>Request Permission
                                        </button>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <button class="btn btn-warning w-100" onclick="subscribeToPush()">
                                            <i class="fas fa-bell me-2"></i>Subscribe
                                        </button>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <button class="btn btn-info w-100" onclick="sendTestNotification()">
                                            <i class="fas fa-paper-plane me-2"></i>Send Test
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <button class="btn btn-danger w-100" onclick="clearAllData()">
                                        <i class="fas fa-trash me-2"></i>Clear All Data & Reset
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Console Output -->
                        <div class="card debug-card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0">Console Output</h5>
                                <button class="btn btn-sm btn-outline-secondary" onclick="clearConsole()">Clear</button>
                            </div>
                            <div class="card-body">
                                <pre id="consoleOutput" style="height: 200px; overflow-y: scroll;"></pre>
                            </div>
                        </div>

                        <!-- Manual Instructions -->
                        <div class="card debug-card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0">Manual Troubleshooting</h5>
                            </div>
                            <div class="card-body">
                                <ol>
                                    <li><strong>Check HTTPS:</strong> Your site must use HTTPS for push notifications (except localhost)</li>
                                    <li><strong>Check Console:</strong> Open browser Developer Tools (F12) → Console tab</li>
                                    <li><strong>Service Worker:</strong> Go to Application tab → Service Workers</li>
                                    <li><strong>Permissions:</strong> Check browser settings for notifications permission</li>
                                    <li><strong>Database:</strong> Check push_subscriptions table in your database</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Console logging utility
        function logToConsole(message, type = 'info') {
            const consoleOutput = document.getElementById('consoleOutput');
            const timestamp = new Date().toLocaleTimeString();
            const color = type === 'error' ? 'color: #dc3545' : 
                         type === 'success' ? 'color: #198754' : 
                         type === 'warning' ? 'color: #fd7e14' : 'color: #6c757d';
            
            const logEntry = `<span style="${color}">[${timestamp}] ${message}</span>\n`;
            consoleOutput.innerHTML += logEntry;
            consoleOutput.scrollTop = consoleOutput.scrollHeight;
            
            // Also log to browser console
            if (type === 'error') console.error(message);
            else if (type === 'warning') console.warn(message);
            else console.log(message);
        }

        // Clear console
        function clearConsole() {
            document.getElementById('consoleOutput').innerHTML = '';
        }

        // Clear all data
        function clearAllData() {
            localStorage.clear();
            sessionStorage.clear();
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then(registrations => {
                    registrations.forEach(registration => registration.unregister());
                    logToConsole('Service Workers unregistered', 'success');
                });
            }
            logToConsole('All local data cleared. Reload the page.', 'success');
            setTimeout(() => location.reload(), 1000);
        }

        // Check current URL
        document.getElementById('currentUrl').textContent = window.location.href;

        // Push notification functions
        const publicVapidKey = 'BL09DzM68pJl_QlOqB-wtihk-djhE0lBNnP3E6ge_mAZ5aDLm00Ttn3J7u5-qK-jUYPGJxI1MT5Q7CojsXey8UY';
        let swRegistration = null;
        let pushSubscription = null;

        // Initialize debug info on page load
        document.addEventListener('DOMContentLoaded', function() {
            checkBrowserCapabilities();
        });

        function checkBrowserCapabilities() {
            const debugInfo = document.getElementById('debugInfo');
            let html = '<h6>Browser Capability Report:</h6>';
            
            // Check HTTPS
            const isHttps = window.location.protocol === 'https:';
            const httpsIcon = isHttps ? '✅' : '❌';
            html += `<div class="${isHttps ? 'success' : 'error'}">${httpsIcon} HTTPS: ${window.location.protocol}</div>`;
            
            // Check Service Worker support
            const hasServiceWorker = 'serviceWorker' in navigator;
            const swIcon = hasServiceWorker ? '✅' : '❌';
            html += `<div class="${hasServiceWorker ? 'success' : 'error'}">${swIcon} Service Worker Support: ${hasServiceWorker}</div>`;
            
            // Check Push Manager support
            const hasPushManager = 'PushManager' in window;
            const pushIcon = hasPushManager ? '✅' : '❌';
            html += `<div class="${hasPushManager ? 'success' : 'error'}">${pushIcon} Push Manager Support: ${hasPushManager}</div>`;
            
            // Check Notification support
            const hasNotification = 'Notification' in window;
            const notifIcon = hasNotification ? '✅' : '❌';
            html += `<div class="${hasNotification ? 'success' : 'error'}">${notifIcon} Notification Support: ${hasNotification}</div>`;
            
            // Check current permission
            const permission = Notification.permission;
            const permissionIcon = permission === 'granted' ? '✅' : (permission === 'denied' ? '❌' : '⚠️');
            html += `<div>${permissionIcon} Notification Permission: ${permission}</div>`;
            
            debugInfo.innerHTML = html;
            
            // Log to console
            logToConsole(`HTTPS: ${isHttps}`, isHttps ? 'success' : 'error');
            logToConsole(`Service Worker: ${hasServiceWorker}`, hasServiceWorker ? 'success' : 'error');
            logToConsole(`Push Manager: ${hasPushManager}`, hasPushManager ? 'success' : 'error');
            logToConsole(`Notification Permission: ${permission}`);
            
            // Auto-register service worker if supported
            if (hasServiceWorker && hasPushManager) {
                registerServiceWorker();
            }
        }

        async function registerServiceWorker() {
            try {
                logToConsole('Attempting to register service worker...');
                
                // Try different paths for service worker
                const swPaths = [
                    'service-worker.js',
                    './service-worker.js',
                    '../customer/service-worker.js',
                    'customer/service-worker.js'
                ];
                
                let registration = null;
                for (const path of swPaths) {
                    try {
                        registration = await navigator.serviceWorker.register(path);
                        logToConsole(`Service Worker registered at: ${path}`, 'success');
                        logToConsole(`Service Worker scope: ${registration.scope}`, 'success');
                        swRegistration = registration;
                        
                        // Check if service worker is active
                        if (registration.active) {
                            logToConsole('Service Worker is ACTIVE', 'success');
                        } else if (registration.installing) {
                            logToConsole('Service Worker is INSTALLING...', 'warning');
                            registration.installing.addEventListener('statechange', e => {
                                logToConsole(`Service Worker state changed to: ${e.target.state}`, 'info');
                            });
                        }
                        
                        break;
                    } catch (err) {
                        logToConsole(`Failed to register at ${path}: ${err.message}`, 'error');
                    }
                }
                
                if (!registration) {
                    logToConsole('Could not register service worker at any location!', 'error');
                    return;
                }
                
                // Check for existing subscription
                try {
                    const subscription = await swRegistration.pushManager.getSubscription();
                    if (subscription) {
                        pushSubscription = subscription;
                        logToConsole('Existing push subscription found', 'success');
                        logToConsole(`Endpoint: ${subscription.endpoint.substring(0, 100)}...`, 'info');
                    } else {
                        logToConsole('No existing push subscription', 'warning');
                    }
                } catch (err) {
                    logToConsole(`Error checking subscription: ${err.message}`, 'error');
                }
                
            } catch (error) {
                logToConsole(`Service Worker registration failed: ${error.message}`, 'error');
            }
        }

        async function checkPushSupport() {
            logToConsole('--- Checking Push Support ---', 'info');
            checkBrowserCapabilities();
        }

        async function requestPermission() {
            logToConsole('Requesting notification permission...', 'info');
            
            if (!('Notification' in window)) {
                logToConsole('This browser does not support notifications', 'error');
                return;
            }
            
            try {
                const permission = await Notification.requestPermission();
                logToConsole(`Permission result: ${permission}`, permission === 'granted' ? 'success' : 'warning');
                
                if (permission === 'granted') {
                    // Show a test notification immediately
                    showLocalNotification('Permission Granted!', 'You can now receive push notifications');
                }
                
                // Update debug info
                checkBrowserCapabilities();
                
            } catch (error) {
                logToConsole(`Permission request error: ${error.message}`, 'error');
            }
        }

        async function subscribeToPush() {
            logToConsole('--- Starting Push Subscription ---', 'info');
            
            if (!swRegistration) {
                logToConsole('Service Worker not registered. Checking support first...', 'warning');
                await registerServiceWorker();
                if (!swRegistration) {
                    logToConsole('Cannot subscribe: Service Worker registration failed', 'error');
                    return;
                }
            }
            
            // Check permission first
            if (Notification.permission !== 'granted') {
                logToConsole('Notification permission not granted. Requesting permission first...', 'warning');
                await requestPermission();
                if (Notification.permission !== 'granted') {
                    logToConsole('Cannot subscribe without permission', 'error');
                    return;
                }
            }
            
            try {
                // Check if already subscribed
                const existingSubscription = await swRegistration.pushManager.getSubscription();
                if (existingSubscription) {
                    logToConsole('Already subscribed to push notifications', 'info');
                    pushSubscription = existingSubscription;
                    
                    // Send subscription to server
                    await sendSubscriptionToServer(existingSubscription);
                    return;
                }
                
                logToConsole('Creating new push subscription...', 'info');
                
                // Convert VAPID key
                const convertedKey = urlBase64ToUint8Array(publicVapidKey);
                
                // Subscribe to push
                const subscription = await swRegistration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: convertedKey
                });
                
                pushSubscription = subscription;
                logToConsole('Push subscription created successfully!', 'success');
                
                // Log subscription details
                console.log('Subscription details:', JSON.stringify(subscription));
                logToConsole(`Endpoint: ${subscription.endpoint.substring(0, 100)}...`, 'info');
                
                // Send subscription to server
                await sendSubscriptionToServer(subscription);
                
            } catch (error) {
                logToConsole(`Subscription failed: ${error.message}`, 'error');
                console.error('Subscription error details:', error);
            }
        }

        async function sendSubscriptionToServer(subscription) {
            const userId = document.querySelector('meta[name="user-id"]').content;
            
            logToConsole('Sending subscription to server...', 'info');
            
            try {
                const response = await fetch('../api/notifications.php?action=subscribe', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        subscription: subscription,
                        user_id: userId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    logToConsole('Subscription saved to server successfully!', 'success');
                    logToConsole('Check push_subscriptions table in database', 'info');
                    
                    // Verify in database
                    await verifyDatabaseSubscription(userId);
                } else {
                    logToConsole(`Server error: ${result.message}`, 'error');
                }
                
            } catch (error) {
                logToConsole(`Failed to send to server: ${error.message}`, 'error');
            }
        }

        async function verifyDatabaseSubscription(userId) {
            try {
                const response = await fetch(`../api/check-subscription.php?user_id=${userId}`);
                const result = await response.json();
                
                if (result.exists) {
                    logToConsole('✅ Subscription verified in database', 'success');
                } else {
                    logToConsole('⚠️ Subscription not found in database', 'warning');
                }
            } catch (error) {
                logToConsole(`Database check error: ${error.message}`, 'error');
            }
        }

        async function sendTestNotification() {
            logToConsole('--- Sending Test Notification ---', 'info');
            
            if (!pushSubscription) {
                logToConsole('No push subscription found. Please subscribe first.', 'warning');
                return;
            }
            
            try {
                const userId = document.querySelector('meta[name="user-id"]').content;
                
                logToConsole('Sending test notification via API...', 'info');
                
                const response = await fetch('../api/send-test-notification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        title: 'Test Push Notification',
                        message: 'This is a test notification from GoldSavings!',
                        icon: './icons/icon-192x192.png'
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    logToConsole('✅ Test notification sent successfully!', 'success');
                    logToConsole('Check your device for the notification', 'info');
                } else {
                    logToConsole(`❌ Failed: ${result.message}`, 'error');
                }
                
            } catch (error) {
                logToConsole(`Send error: ${error.message}`, 'error');
            }
        }

        function showLocalNotification(title, body) {
            if (Notification.permission === 'granted') {
                new Notification(title, {
                    body: body,
                    icon: './icons/icon-192x192.png',
                    requireInteraction: true
                });
                logToConsole('Local notification shown', 'success');
            }
        }

        // Utility function to convert VAPID key
        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding)
                .replace(/\-/g, '+')
                .replace(/_/g, '/');
            
            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }
    </script>
</body>
</html>