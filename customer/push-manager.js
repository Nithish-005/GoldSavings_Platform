class PushNotificationManager {
    constructor() {
        this.publicVapidKey = 'BL09DzM68pJl_QlOqB-wtihk-djhE0lBNnP3E6ge_mAZ5aDLm00Ttn3J7u5-qK-jUYPGJxI1MT5Q7CojsXey8UY';
        this.swRegistration = null;
        this.subscription = null;
        this.userId = document.querySelector('meta[name="user-id"]')?.content;
        
        this.initialize();
    }
    
    async initialize() {
        // Check browser support
        if (!this.isSupported()) {
            console.log('Push notifications not supported');
            return;
        }
        
        try {
            // Register service worker
            this.swRegistration = await navigator.serviceWorker.register('service-worker.js');
            console.log('Service Worker registered:', this.swRegistration);
            
            // Check existing subscription
            this.subscription = await this.swRegistration.pushManager.getSubscription();
            
            // Request notification permission
            const permission = await Notification.requestPermission();
            
            if (permission === 'granted') {
                await this.subscribe();
            } else {
                console.log('Notification permission denied:', permission);
                this.showPermissionPrompt();
            }
            
            // Listen for subscription changes
            this.listenForSubscriptionChanges();
            
        } catch (error) {
            console.error('Push notification initialization failed:', error);
        }
    }
    
    isSupported() {
        return 'serviceWorker' in navigator && 'PushManager' in window;
    }
    
    async subscribe() {
        try {
            if (this.subscription) {
                await this.sendSubscriptionToServer(this.subscription);
                return this.subscription;
            }
            
            // Create new subscription
            const subscription = await this.swRegistration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: this.urlBase64ToUint8Array(this.publicVapidKey)
            });
            
            this.subscription = subscription;
            await this.sendSubscriptionToServer(subscription);
            
            console.log('Push subscription successful:', subscription);
            return subscription;
            
        } catch (error) {
            console.error('Failed to subscribe to push notifications:', error);
            
            if (error.name === 'NotAllowedError') {
                this.showPermissionPrompt();
            }
        }
    }
    
    async unsubscribe() {
        try {
            if (this.subscription) {
                const success = await this.subscription.unsubscribe();
                if (success) {
                    await this.removeSubscriptionFromServer(this.subscription.endpoint);
                    this.subscription = null;
                    console.log('Unsubscribed from push notifications');
                }
            }
        } catch (error) {
            console.error('Failed to unsubscribe:', error);
        }
    }
    
    async sendSubscriptionToServer(subscription) {
        try {
            const response = await fetch('../api/notifications.php?action=subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    subscription: subscription,
                    user_id: this.userId
                })
            });
            
            const result = await response.json();
            console.log('Subscription saved to server:', result);
            
            // Show success message
            this.showNotification('Notifications Enabled', 'You will now receive push notifications about your schemes and payments.');
            
            return result;
        } catch (error) {
            console.error('Failed to send subscription to server:', error);
        }
    }
    
    async removeSubscriptionFromServer(endpoint) {
        try {
            const response = await fetch('../api/notifications.php?action=unsubscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    endpoint: endpoint
                })
            });
            
            return await response.json();
        } catch (error) {
            console.error('Failed to remove subscription from server:', error);
        }
    }
    
    urlBase64ToUint8Array(base64String) {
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
    
    showPermissionPrompt() {
        // Create a custom permission prompt
        const prompt = document.createElement('div');
        prompt.className = 'notification-permission-prompt';
        prompt.innerHTML = `
            <div class="prompt-content">
                <h5><i class="fas fa-bell text-warning me-2"></i>Enable Notifications</h5>
                <p>Get instant updates about your schemes, payments, and gold rates.</p>
                <div class="prompt-actions">
                    <button class="btn btn-sm btn-primary enable-btn">Enable</button>
                    <button class="btn btn-sm btn-outline-secondary dismiss-btn">Not Now</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(prompt);
        
        // Add styles
        const style = document.createElement('style');
        style.textContent = `
            .notification-permission-prompt {
                position: fixed;
                bottom: 80px;
                left: 20px;
                right: 20px;
                background: white;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.15);
                padding: 20px;
                z-index: 10000;
                animation: slideUp 0.3s ease-out;
                border: 2px solid #F59E0B;
            }
            @keyframes slideUp {
                from {
                    transform: translateY(100px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }
            .prompt-content h5 {
                color: #333;
                margin-bottom: 10px;
            }
            .prompt-content p {
                color: #666;
                font-size: 0.9rem;
                margin-bottom: 15px;
            }
            .prompt-actions {
                display: flex;
                gap: 10px;
            }
            .prompt-actions .btn {
                flex: 1;
                padding: 8px 15px;
            }
        `;
        document.head.appendChild(style);
        
        // Add event listeners
        prompt.querySelector('.enable-btn').addEventListener('click', async () => {
            prompt.remove();
            await this.requestPermission();
        });
        
        prompt.querySelector('.dismiss-btn').addEventListener('click', () => {
            prompt.remove();
            localStorage.setItem('notificationPromptDismissed', 'true');
        });
    }
    
    async requestPermission() {
        const permission = await Notification.requestPermission();
        if (permission === 'granted') {
            await this.subscribe();
        }
    }
    
    showNotification(title, body) {
        // Show in-app notification if push is not available
        if (!this.subscription) {
            const notificationDiv = document.createElement('div');
            notificationDiv.className = 'in-app-notification';
            notificationDiv.innerHTML = `
                <div class="notification-content">
                    <i class="fas fa-bell text-warning me-2"></i>
                    <div>
                        <strong>${title}</strong>
                        <p>${body}</p>
                    </div>
                    <button class="close-notification">&times;</button>
                </div>
            `;
            
            document.body.appendChild(notificationDiv);
            
            // Add styles
            if (!document.querySelector('#inAppNotificationStyles')) {
                const style = document.createElement('style');
                style.id = 'inAppNotificationStyles';
                style.textContent = `
                    .in-app-notification {
                        position: fixed;
                        top: 80px;
                        right: 20px;
                        background: white;
                        border-radius: 8px;
                        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                        padding: 15px;
                        z-index: 9999;
                        max-width: 350px;
                        animation: slideInRight 0.3s ease-out;
                        border-left: 4px solid #F59E0B;
                    }
                    @keyframes slideInRight {
                        from {
                            transform: translateX(100%);
                            opacity: 0;
                        }
                        to {
                            transform: translateX(0);
                            opacity: 1;
                        }
                    }
                    .notification-content {
                        display: flex;
                        align-items: flex-start;
                        gap: 10px;
                    }
                    .notification-content i {
                        font-size: 1.2rem;
                        margin-top: 2px;
                    }
                    .notification-content div {
                        flex: 1;
                    }
                    .notification-content strong {
                        color: #333;
                        display: block;
                        margin-bottom: 5px;
                    }
                    .notification-content p {
                        color: #666;
                        font-size: 0.9rem;
                        margin: 0;
                    }
                    .close-notification {
                        background: none;
                        border: none;
                        font-size: 1.5rem;
                        color: #999;
                        cursor: pointer;
                        line-height: 1;
                        padding: 0;
                        margin-left: 5px;
                    }
                `;
                document.head.appendChild(style);
            }
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                if (notificationDiv.parentNode) {
                    notificationDiv.style.animation = 'slideOutRight 0.3s ease-out';
                    setTimeout(() => notificationDiv.remove(), 300);
                }
            }, 5000);
            
            // Close button
            notificationDiv.querySelector('.close-notification').addEventListener('click', () => {
                notificationDiv.remove();
            });
        }
    }
    
    listenForSubscriptionChanges() {
        navigator.serviceWorker.addEventListener('message', (event) => {
            if (event.data && event.data.type === 'SUBSCRIPTION_UPDATE') {
                console.log('Subscription update received:', event.data);
                // Handle subscription update if needed
            }
        });
    }
    
    // Test notification function (for debugging)
    async sendTestNotification() {
        if (!this.subscription) {
            console.log('No subscription found');
            return;
        }
        
        try {
            const response = await fetch('../api/notifications.php?action=send', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    subscription: this.subscription,
                    title: 'Test Notification',
                    body: 'This is a test notification from GoldSavings!',
                    icon: './icons/icon-192x192.png'
                })
            });
            
            const result = await response.json();
            console.log('Test notification sent:', result);
        } catch (error) {
            console.error('Failed to send test notification:', error);
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Only initialize if user is logged in (customer)
    const userId = document.querySelector('meta[name="user-id"]')?.content;
    if (userId && userId !== '') {
        const pushManager = new PushNotificationManager();
        
        // Make it available globally for testing
        window.pushManager = pushManager;
        
        // Add notification toggle button to dashboard
        setTimeout(() => {
            addNotificationControls(pushManager);
        }, 1000);
    }
});

function addNotificationControls(pushManager) {
    // Check if controls already exist
    if (document.querySelector('.notification-controls')) return;
    
    // Add notification controls to top bar
    const topBar = document.querySelector('.top-bar-content');
    if (topBar) {
        const controls = document.createElement('div');
        controls.className = 'notification-controls';
        controls.innerHTML = `
            <button id="notificationToggle" class="btn btn-sm btn-outline-light">
                <i class="fas fa-bell"></i>
            </button>
        `;
        topBar.appendChild(controls);
        
        // Add styles
        const style = document.createElement('style');
        style.textContent = `
            .notification-controls {
                margin-left: 15px;
            }
            #notificationToggle {
                padding: 6px 12px;
                border-radius: 20px;
                position: relative;
            }
            #notificationToggle.has-notifications::after {
                content: '';
                position: absolute;
                top: 5px;
                right: 5px;
                width: 8px;
                height: 8px;
                background-color: #FCD34D;
                border-radius: 50%;
                animation: pulse 2s infinite;
            }
            @keyframes pulse {
                0% { opacity: 1; }
                50% { opacity: 0.5; }
                100% { opacity: 1; }
            }
        `;
        document.head.appendChild(style);
        
        // Add event listener
        document.getElementById('notificationToggle').addEventListener('click', () => {
            if (pushManager.subscription) {
                if (confirm('Disable push notifications?')) {
                    pushManager.unsubscribe();
                }
            } else {
                pushManager.requestPermission();
            }
        });
        
        // Update button state
        if (pushManager.subscription) {
            document.getElementById('notificationToggle').classList.add('has-notifications');
        }
    }
}