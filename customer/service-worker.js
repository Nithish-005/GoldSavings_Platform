// Service Worker for GoldSavings PWA
const CACHE_NAME = 'goldsavings-cache-v2';
const OFFLINE_URL = 'dashboard.php';
const VAPID_PUBLIC_KEY = 'BL09DzM68pJl_QlOqB-wtihk-djhE0lBNnP3E6ge_mAZ5aDLm00Ttn3J7u5-qK-jUYPGJxI1MT5Q7CojsXey8UY';

// Install event
// Install event - Only cache static assets
self.addEventListener('install', (event) => {
    console.log('Service Worker: Installing...');
    
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                console.log('Service Worker: Caching static assets only');
                // REMOVE dashboard.php from cache list
                return cache.addAll([
                    // Only static assets, NO PHP pages
                    './manifest.json',
                    './icons/icon-192x192.png',
                    './icons/icon-512x512.png',
                    '../assets/css/style.css',
                    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css',
                    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
                ]);
            })
            .then(() => self.skipWaiting())
    );
});

// Activate event
self.addEventListener('activate', (event) => {
    console.log('Service Worker: Activating...');
    
    // Remove old caches
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        console.log('Service Worker: Clearing old cache:', cache);
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
    
    // Notify all clients that service worker is active
    self.clients.matchAll().then((clients) => {
        clients.forEach((client) => {
            client.postMessage({
                type: 'SW_ACTIVATED',
                message: 'Service Worker is active'
            });
        });
    });
});

// Fetch event - Cache with network fallback
// Fetch event - Modified to NOT cache PHP pages
self.addEventListener('fetch', (event) => {
    // Skip non-GET requests
    if (event.request.method !== 'GET') return;
    
    // Skip Chrome extensions
    if (event.request.url.startsWith('chrome-extension://')) return;
    
    const url = new URL(event.request.url);
    const requestUrl = event.request.url;
    
    // List of PHP pages that should NEVER be cached (dynamic content)
    const noCachePages = [
        'dashboard.php',
        'schemes.php', 
        'payments.php',
        'profile.php',
        'notifications.php',
        'support.php'
    ];
    
    // Check if this is a dynamic PHP page that should not be cached
    const isDynamicPage = noCachePages.some(page => url.pathname.includes(page));
    
    // For API requests and dynamic PHP pages: Network only, no caching
    if (url.pathname.includes('/api/') || isDynamicPage) {
        event.respondWith(
            fetch(event.request)
                .catch(() => {
                    return new Response(JSON.stringify({ 
                        error: 'You are offline. Please check your connection.' 
                    }), {
                        headers: { 'Content-Type': 'application/json' }
                    });
                })
        );
        return;
    }
    
    // For static assets (CSS, JS, images): Cache first with network fallback
    event.respondWith(
        caches.match(event.request)
            .then((response) => {
                // Return cached response if found
                if (response) {
                    return response;
                }
                
                // Clone the request
                const fetchRequest = event.request.clone();
                
                return fetch(fetchRequest)
                    .then((response) => {
                        // Don't cache non-200 responses
                        if (!response || response.status !== 200) {
                            return response;
                        }
                        
                        // Only cache static assets (not PHP pages)
                        if (!url.pathname.endsWith('.php')) {
                            const responseToCache = response.clone();
                            caches.open(CACHE_NAME)
                                .then((cache) => {
                                    cache.put(event.request, responseToCache);
                                });
                        }
                        
                        return response;
                    })
                    .catch(() => {
                        // If offline and requesting HTML, show offline page
                        if (event.request.headers.get('accept').includes('text/html')) {
                            return caches.match(OFFLINE_URL);
                        }
                        return new Response('Offline', {
                            status: 503,
                            statusText: 'Service Unavailable'
                        });
                    });
            })
    );
});

// Push notification event
self.addEventListener('push', (event) => {
    console.log('Push notification received:', event);
    
    let data = {
        title: 'GoldSavings',
        body: 'You have a new notification',
        icon: './icons/icon-192x192.png',
        badge: './icons/icon-96x96.png',
        tag: 'goldsavings-notification',
        data: {
            url: './dashboard.php',
            timestamp: Date.now()
        }
    };
    
    // Try to parse push data
    if (event.data) {
        try {
            const parsedData = event.data.json();
            data = { ...data, ...parsedData };
        } catch (e) {
            data.body = event.data.text() || data.body;
        }
    }
    
    // Show notification
    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: data.icon,
            badge: data.badge,
            tag: data.tag,
            data: data.data,
            vibrate: [200, 100, 200],
            actions: [
                {
                    action: 'open',
                    title: 'Open App'
                },
                {
                    action: 'close',
                    title: 'Dismiss'
                }
            ]
        })
    );
});

// Notification click event
self.addEventListener('notificationclick', (event) => {
    console.log('Notification clicked:', event.notification.tag);
    
    event.notification.close();
    
    const urlToOpen = event.notification.data?.url || './dashboard.php';
    
    event.waitUntil(
        clients.matchAll({
            type: 'window',
            includeUncontrolled: true
        })
        .then((windowClients) => {
            // Check if there's already a window/tab open
            for (const client of windowClients) {
                if (client.url.includes(urlToOpen) && 'focus' in client) {
                    return client.focus();
                }
            }
            
            // If no window is open, open a new one
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});

// Handle notification actions
self.addEventListener('notificationclose', (event) => {
    console.log('Notification closed:', event.notification.tag);
});

// Handle messages from client
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});