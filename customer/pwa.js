// PWA Installation Manager
class PWAManager {
  constructor() {
    this.deferredPrompt = null;
    this.isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    this.isStandalone = window.matchMedia('(display-mode: standalone)').matches || 
                       window.navigator.standalone === true;
    
    this.init();
  }
  
  init() {
    console.log('PWA Manager initialized');
    console.log('Is iOS:', this.isIOS);
    console.log('Is standalone:', this.isStandalone);
    
    // Don't show if already installed
    if (this.isStandalone || localStorage.getItem('pwa_installed') === 'true') {
      console.log('PWA already installed or in standalone mode');
      this.hideInstallPrompt();
      return;
    }
    
    // Listen for install prompt
    window.addEventListener('beforeinstallprompt', (e) => {
      console.log('beforeinstallprompt event fired');
      e.preventDefault();
      this.deferredPrompt = e;
      
      // Show install prompt after a delay
      setTimeout(() => {
        this.showInstallPrompt();
      }, 3000);
    });
    
    // Listen for app installed
    window.addEventListener('appinstalled', () => {
      console.log('PWA installed successfully');
      localStorage.setItem('pwa_installed', 'true');
      this.hideInstallPrompt();
      this.showInstallSuccess();
    });
    
    // Check if already dismissed
    if (localStorage.getItem('pwa_dismissed') === 'true') {
      console.log('PWA prompt was previously dismissed');
      return;
    }
    
    // Register service worker
    this.registerServiceWorker();
    
    // For iOS, show custom prompt
    if (this.isIOS && !this.isStandalone) {
      setTimeout(() => {
        this.showIOSPrompt();
      }, 5000);
    }
  }
  
  registerServiceWorker() {
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('service-worker.js')
        .then(registration => {
          console.log('Service Worker registered:', registration);
          
          // Check for updates
          setInterval(() => {
            registration.update();
          }, 60 * 60 * 1000); // Check every hour
        })
        .catch(error => {
          console.error('Service Worker registration failed:', error);
        });
    }
  }
  
  showInstallPrompt() {
    // Don't show if already dismissed or installed
    if (localStorage.getItem('pwa_dismissed') === 'true' || 
        localStorage.getItem('pwa_installed') === 'true' ||
        this.isStandalone) {
      return;
    }
    
    const prompt = document.getElementById('pwaInstallPrompt');
    if (prompt) {
      console.log('Showing install prompt');
      prompt.style.display = 'block';
    }
  }
  
  hideInstallPrompt() {
    const prompt = document.getElementById('pwaInstallPrompt');
    if (prompt) {
      prompt.style.display = 'none';
    }
  }
  
  showIOSPrompt() {
    // Create iOS-specific prompt
    if (!document.getElementById('iosInstallPrompt') && 
        !localStorage.getItem('pwa_dismissed') && 
        !this.isStandalone) {
      
      const iosPrompt = document.createElement('div');
      iosPrompt.id = 'iosInstallPrompt';
      iosPrompt.className = 'pwa-install-prompt';
      iosPrompt.style.display = 'block';
      iosPrompt.style.bottom = '80px';
      iosPrompt.innerHTML = `
        <div class="install-content">
          <div class="app-icon">
            <i class="fas fa-gem"></i>
          </div>
          <div class="install-text">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h5>Add to Home Screen</h5>
                <p>Install GoldSavings for quick access</p>
              </div>
              <button class="close-btn ios-close-btn">&times;</button>
            </div>
            <div class="install-buttons">
              <button class="btn-install" id="showIOSGuide">
                <i class="fas fa-plus-square me-1"></i> How to Install
              </button>
              <button class="btn-dismiss" id="dismissIOS">
                Maybe Later
              </button>
            </div>
          </div>
        </div>
      `;
      
      document.body.appendChild(iosPrompt);
      
      // Add event listeners
      document.getElementById('showIOSGuide').addEventListener('click', () => {
        this.showIOSInstructions();
      });
      
      document.querySelector('.ios-close-btn').addEventListener('click', () => {
        iosPrompt.remove();
        localStorage.setItem('pwa_dismissed', 'true');
      });
      
      document.getElementById('dismissIOS').addEventListener('click', () => {
        iosPrompt.remove();
        localStorage.setItem('pwa_dismissed', 'true');
      });
    }
  }
  
  showIOSInstructions() {
    const instructions = `
      <div style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 10001; display: flex; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: white; border-radius: 15px; padding: 20px; max-width: 400px; width: 100%;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Install on iPhone</h5>
            <button id="closeInstructions" style="background: none; border: none; font-size: 24px; color: #666;">&times;</button>
          </div>
          <ol class="small">
            <li class="mb-2">Tap the <i class="fas fa-share-square"></i> Share button</li>
            <li class="mb-2">Scroll down and tap "Add to Home Screen"</li>
            <li class="mb-2">Tap "Add" in the top right corner</li>
            <li>The app will appear on your home screen</li>
          </ol>
          <div class="text-center mt-3">
            <img src="https://cdn-icons-png.flaticon.com/512/117/117891.png" style="width: 60px; height: 60px;" alt="Home Screen">
          </div>
          <div class="text-center mt-3">
            <button id="gotItBtn" class="btn btn-primary w-100">Got It!</button>
          </div>
        </div>
      </div>
    `;
    
    const div = document.createElement('div');
    div.innerHTML = instructions;
    document.body.appendChild(div);
    
    document.getElementById('closeInstructions').addEventListener('click', () => {
      div.remove();
    });
    
    document.getElementById('gotItBtn').addEventListener('click', () => {
      div.remove();
    });
  }
  
  async installPWA() {
    if (!this.deferredPrompt) {
      // If no deferred prompt, show manual instructions
      this.showManualInstructions();
      return;
    }
    
    try {
      // Show the install prompt
      this.deferredPrompt.prompt();
      
      // Wait for the user to respond
      const { outcome } = await this.deferredPrompt.userChoice;
      
      console.log(`User response: ${outcome}`);
      
      if (outcome === 'accepted') {
        console.log('User accepted the install');
        localStorage.setItem('pwa_installed', 'true');
        this.hideInstallPrompt();
      } else {
        console.log('User dismissed the install');
        localStorage.setItem('pwa_dismissed', 'true');
        this.hideInstallPrompt();
      }
      
      // Clear the deferred prompt
      this.deferredPrompt = null;
    } catch (error) {
      console.error('Installation failed:', error);
      this.showManualInstructions();
    }
  }
  
  showManualInstructions() {
    alert('To install this app:\n\nAndroid (Chrome):\n1. Tap ⋮ (menu) at top right\n2. Select "Install app"\n\niPhone (Safari):\n1. Tap ⎙ Share button\n2. Tap "Add to Home Screen"\n3. Tap "Add"');
  }
  
  showInstallSuccess() {
    const successMsg = document.createElement('div');
    successMsg.className = 'alert alert-success position-fixed';
    successMsg.style.cssText = 'top: 70px; right: 15px; z-index: 9999; max-width: 300px;';
    successMsg.innerHTML = `
      <div class="d-flex align-items-center">
        <i class="fas fa-check-circle me-2"></i>
        <div>
          <strong>App installed!</strong>
          <div class="small">GoldSavings added to your home screen</div>
        </div>
      </div>
    `;
    
    document.body.appendChild(successMsg);
    
    // Remove after 5 seconds
    setTimeout(() => {
      successMsg.remove();
    }, 5000);
  }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  // Initialize PWA Manager
  window.pwaManager = new PWAManager();
  
  // Setup button event listeners
  document.getElementById('installAppBtn')?.addEventListener('click', () => {
    window.pwaManager?.installPWA();
  });
  
  document.getElementById('dismissInstallBtn')?.addEventListener('click', () => {
    localStorage.setItem('pwa_dismissed', 'true');
    document.getElementById('pwaInstallPrompt').style.display = 'none';
  });
  
  document.getElementById('closeInstallBtn')?.addEventListener('click', () => {
    localStorage.setItem('pwa_dismissed', 'true');
    document.getElementById('pwaInstallPrompt').style.display = 'none';
  });
  
  // Check for PWA installation on page load
  if (window.matchMedia('(display-mode: standalone)').matches) {
    console.log('Running in standalone mode (PWA installed)');
    localStorage.setItem('pwa_installed', 'true');
  }
});