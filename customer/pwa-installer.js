// PWA Installer - This WILL trigger the install prompt
class PWAInstaller {
  constructor() {
    this.deferredPrompt = null;
    this.installButton = document.getElementById('installAppBtn');
    this.installPrompt = document.getElementById('pwaInstallPrompt');
    this.init();
  }

  init() {
    console.log('PWA Installer initialized');
    
    // Listen for the beforeinstallprompt event
    window.addEventListener('beforeinstallprompt', (e) => {
      console.log('beforeinstallprompt event fired');
      
      // Prevent Chrome 67 and earlier from automatically showing the prompt
      e.preventDefault();
      
      // Stash the event so it can be triggered later
      this.deferredPrompt = e;
      
      // Show our install prompt
      this.showInstallPrompt();
      
      // Update UI to notify the user they can install
      console.log('PWA install available');
    });

    // Listen for app installed event
    window.addEventListener('appinstalled', () => {
      console.log('PWA installed successfully');
      this.hideInstallPrompt();
      localStorage.setItem('pwaInstalled', 'true');
    });

    // Check if already installed
    if (this.isPWAInstalled()) {
      console.log('PWA already installed');
      this.hideInstallPrompt();
    }

    // Setup install button
    if (this.installButton) {
      this.installButton.addEventListener('click', () => {
        this.installPWA();
      });
    }
    
    // Setup dismiss button
    const dismissBtn = document.getElementById('dismissInstallBtn');
    if (dismissBtn) {
      dismissBtn.addEventListener('click', () => {
        this.hideInstallPrompt();
        localStorage.setItem('pwaDismissed', 'true');
      });
    }
    
    // Setup close button
    const closeBtn = document.getElementById('closeInstallBtn');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        this.hideInstallPrompt();
        localStorage.setItem('pwaDismissed', 'true');
      });
    }
  }

  showInstallPrompt() {
    // Don't show if already dismissed
    if (localStorage.getItem('pwaDismissed') === 'true') {
      return;
    }
    
    // Don't show if already installed
    if (this.isPWAInstalled()) {
      return;
    }
    
    // Show the prompt
    if (this.installPrompt && this.deferredPrompt) {
      console.log('Showing install prompt');
      this.installPrompt.style.display = 'block';
      
      // Auto-hide after 30 seconds
      setTimeout(() => {
        this.hideInstallPrompt();
        localStorage.setItem('pwaDismissed', 'true');
      }, 30000);
    }
  }

  hideInstallPrompt() {
    if (this.installPrompt) {
      this.installPrompt.style.display = 'none';
    }
  }

  isPWAInstalled() {
    // Check various indicators of PWA installation
    return window.matchMedia('(display-mode: standalone)').matches || 
           window.navigator.standalone === true ||
           localStorage.getItem('pwaInstalled') === 'true';
  }

  async installPWA() {
    if (!this.deferredPrompt) {
      alert('To install this app:\n\nAndroid Chrome: Tap ⋮ (menu) → "Install app"\niPhone Safari: Tap ⎙ (share) → "Add to Home Screen"');
      return;
    }

    try {
      // Show the install prompt
      this.deferredPrompt.prompt();
      
      // Wait for the user to respond to the prompt
      const { outcome } = await this.deferredPrompt.userChoice;
      
      console.log(`User response to install prompt: ${outcome}`);
      
      if (outcome === 'accepted') {
        console.log('User accepted PWA installation');
        this.hideInstallPrompt();
      } else {
        console.log('User dismissed PWA installation');
        localStorage.setItem('pwaDismissed', 'true');
        this.hideInstallPrompt();
      }
      
      // Clear the deferredPrompt variable
      this.deferredPrompt = null;
    } catch (error) {
      console.error('Installation failed:', error);
      this.showManualInstructions();
    }
  }

  showManualInstructions() {
    alert('To install this app:\n\nAndroid Chrome: Tap ⋮ (menu) → "Install app"\niPhone Safari: Tap ⎙ (share) → "Add to Home Screen"');
  }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  console.log('DOM loaded, initializing PWA installer');
  
  // Register service worker first
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('service-worker.js')
      .then(registration => {
        console.log('Service Worker registered with scope:', registration.scope);
        
        // Check for updates
        registration.update();
        
        // Now initialize PWA installer
        setTimeout(() => {
          window.pwaInstaller = new PWAInstaller();
        }, 1000);
      })
      .catch(error => {
        console.error('Service Worker registration failed:', error);
      });
  } else {
    console.log('Service Worker not supported');
  }
});