// PWA Installation Handler
class PWAHandler {
  constructor() {
    this.deferredPrompt = null;
    this.init();
  }

  init() {
    // Check if PWA is already installed
    if (this.isPWAInstalled()) {
      console.log('PWA already installed');
      return;
    }

    // Listen for install prompt
    window.addEventListener('beforeinstallprompt', (e) => {
      console.log('beforeinstallprompt event fired');
      e.preventDefault();
      this.deferredPrompt = e;
      this.showInstallPrompt();
    });

    // Listen for app installed
    window.addEventListener('appinstalled', () => {
      console.log('PWA installed successfully');
      this.hideInstallPrompt();
      localStorage.setItem('pwaInstalled', 'true');
    });

    // Register service worker
    this.registerServiceWorker();
  }

  isPWAInstalled() {
    return window.matchMedia('(display-mode: standalone)').matches || 
           window.navigator.standalone ||
           localStorage.getItem('pwaInstalled') === 'true';
  }

  async registerServiceWorker() {
    if ('serviceWorker' in navigator) {
      try {
        const registration = await navigator.serviceWorker.register('service-worker.js');
        console.log('Service Worker registered:', registration);
      } catch (error) {
        console.error('Service Worker registration failed:', error);
      }
    }
  }

  showInstallPrompt() {
    // Don't show if already dismissed
    if (localStorage.getItem('pwaDismissed') === 'true') {
      return;
    }

    // Show after 3 seconds
    setTimeout(() => {
      const prompt = document.getElementById('pwaInstallPrompt');
      if (prompt && this.deferredPrompt) {
        prompt.style.display = 'block';
      }
    }, 3000);
  }

  hideInstallPrompt() {
    const prompt = document.getElementById('pwaInstallPrompt');
    if (prompt) {
      prompt.style.display = 'none';
    }
  }

  async installPWA() {
    if (!this.deferredPrompt) {
      this.showManualInstructions();
      return;
    }

    try {
      this.deferredPrompt.prompt();
      const { outcome } = await this.deferredPrompt.userChoice;
      
      if (outcome === 'accepted') {
        console.log('User accepted PWA installation');
        this.hideInstallPrompt();
      } else {
        console.log('User dismissed PWA installation');
        localStorage.setItem('pwaDismissed', 'true');
        this.hideInstallPrompt();
      }
      
      this.deferredPrompt = null;
    } catch (error) {
      console.error('Installation failed:', error);
      this.showManualInstructions();
    }
  }

  showManualInstructions() {
    // Create manual installation guide
    const guide = `
      <div class="card mt-3">
        <div class="card-header">
          <h5 class="mb-0"><i class="fas fa-mobile-alt me-2"></i>Install as App</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6">
              <h6><i class="fab fa-android me-2 text-success"></i>Android (Chrome)</h6>
              <ol class="small">
                <li>Tap ⋮ (menu) in top right</li>
                <li>Select "Install app" or "Add to Home screen"</li>
                <li>Confirm installation</li>
              </ol>
            </div>
            <div class="col-md-6">
              <h6><i class="fab fa-apple me-2 text-secondary"></i>iPhone (Safari)</h6>
              <ol class="small">
                <li>Tap ⎙ (share) button</li>
                <li>Scroll down, tap "Add to Home Screen"</li>
                <li>Tap "Add" in top right</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    `;
    
    // Add to page
    const container = document.querySelector('.container');
    if (container) {
      container.insertAdjacentHTML('beforeend', guide);
    }
  }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', () => {
  window.pwaHandler = new PWAHandler();
  
  // Add event listeners for install buttons
  document.getElementById('installAppBtn')?.addEventListener('click', () => {
    window.pwaHandler?.installPWA();
  });
  
  document.getElementById('dismissInstallBtn')?.addEventListener('click', () => {
    localStorage.setItem('pwaDismissed', 'true');
    document.getElementById('pwaInstallPrompt').style.display = 'none';
  });
  
  document.getElementById('closeInstallBtn')?.addEventListener('click', () => {
    localStorage.setItem('pwaDismissed', 'true');
    document.getElementById('pwaInstallPrompt').style.display = 'none';
  });
});