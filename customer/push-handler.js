class PushNotificationHandler {
  constructor() {
    this.publicVapidKey = 'BL09DzM68pJl_QlOqB-wtihk-djhE0lBNnP3E6ge_mAZ5aDLm00Ttn3J7u5-qK-jUYPGJxI1MT5Q7CojsXey8UY';
    this.isSubscribed = false;
    this.swRegistration = null;
  }

  // Initialize push notifications
  async init() {
    if ('serviceWorker' in navigator && 'PushManager' in window) {
      try {
        // Register service worker
        this.swRegistration = await navigator.serviceWorker.register('service-worker.js');
        
        // Check notification permission
        const permission = await Notification.requestPermission();
        
        if (permission === 'granted') {
          await this.subscribeToPush();
        }
        
        // Listen for changes in subscription
        navigator.serviceWorker.addEventListener('message', event => {
          if (event.data && event.data.type === 'subscriptionChange') {
            this.updateSubscription(event.data.subscription);
          }
        });
        
      } catch (error) {
        console.error('Push notification initialization failed:', error);
      }
    }
  }

  // Subscribe to push notifications
  async subscribeToPush() {
    try {
      const subscription = await this.swRegistration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: this.urlBase64ToUint8Array(this.publicVapidKey)
      });
      
      await this.sendSubscriptionToServer(subscription);
      this.isSubscribed = true;
      
      // Save subscription to localStorage
      localStorage.setItem('pushSubscription', JSON.stringify(subscription));
      
    } catch (error) {
      console.error('Failed to subscribe to push notifications:', error);
    }
  }

  // Unsubscribe from push notifications
  async unsubscribeFromPush() {
    try {
      const subscription = await this.swRegistration.pushManager.getSubscription();
      if (subscription) {
        await subscription.unsubscribe();
        await this.removeSubscriptionFromServer(subscription);
        localStorage.removeItem('pushSubscription');
        this.isSubscribed = false;
      }
    } catch (error) {
      console.error('Failed to unsubscribe from push notifications:', error);
    }
  }

  // Send subscription to server
  async sendSubscriptionToServer(subscription) {
    try {
      const response = await fetch('../api/notifications.php?action=subscribe', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          subscription: subscription,
          user_id: window.userId || document.querySelector('meta[name="user-id"]')?.content
        })
      });
      
      const data = await response.json();
      if (!data.success) {
        throw new Error(data.message || 'Failed to save subscription');
      }
    } catch (error) {
      console.error('Failed to send subscription to server:', error);
    }
  }

  // Remove subscription from server
  async removeSubscriptionFromServer(subscription) {
    try {
      await fetch('../api/notifications.php?action=unsubscribe', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          endpoint: subscription.endpoint
        })
      });
    } catch (error) {
      console.error('Failed to remove subscription from server:', error);
    }
  }

  // Update subscription on server
  async updateSubscription(subscription) {
    try {
      await fetch('../api/notifications.php?action=update', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          subscription: subscription
        })
      });
    } catch (error) {
      console.error('Failed to update subscription:', error);
    }
  }

  // Convert VAPID key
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

  // Check current subscription status
  async checkSubscription() {
    if (!this.swRegistration) return false;
    
    const subscription = await this.swRegistration.pushManager.getSubscription();
    this.isSubscribed = !(subscription === null);
    return this.isSubscribed;
  }
}

// Initialize push handler when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  const pushHandler = new PushNotificationHandler();
  
  // Check if we need to ask for permission
  const notificationPermission = localStorage.getItem('notificationPermission');
  
  if (!notificationPermission && 'Notification' in window) {
    // Show a custom prompt
    setTimeout(() => {
      if (confirm('Would you like to receive notifications about your gold schemes and payments?')) {
        pushHandler.init().then(() => {
          localStorage.setItem('notificationPermission', 'asked');
        });
      } else {
        localStorage.setItem('notificationPermission', 'denied');
      }
    }, 3000);
  } else if (notificationPermission === 'granted' || Notification.permission === 'granted') {
    pushHandler.init();
  }
});