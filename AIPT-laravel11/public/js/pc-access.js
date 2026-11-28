/**
 * PC Access Control - Client Side Hardware Fingerprinting
 * This script helps collect hardware information for PC registration
 */

class PcAccessControl {
    constructor() {
        this.fingerprint = null;
        this.init();
    }

    init() {
        // Collect hardware information when the page loads
        this.collectHardwareInfo();
        
        // Add hidden fields to forms that need hardware info
        this.addHiddenFieldsToForms();
    }

    collectHardwareInfo() {
        const components = [
            navigator.userAgent,
            navigator.language,
            navigator.languages ? navigator.languages.join(',') : '',
            screen.width + 'x' + screen.height,
            screen.colorDepth,
            new Date().getTimezoneOffset(),
            navigator.platform,
            navigator.hardwareConcurrency || 'unknown',
            navigator.maxTouchPoints || '0',
            window.devicePixelRatio || '1'
        ];

        // Add canvas fingerprint
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        ctx.textBaseline = 'top';
        ctx.font = '14px Arial';
        ctx.fillText('PC Access Control', 2, 2);
        components.push(canvas.toDataURL());

        // Add WebGL fingerprint
        try {
            const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            if (gl) {
                const renderer = gl.getParameter(gl.RENDERER);
                const vendor = gl.getParameter(gl.VENDOR);
                components.push(renderer + '|' + vendor);
            }
        } catch (e) {
            components.push('webgl-error');
        }

        // Generate fingerprint
        const fingerprint = components.join('|');
        this.fingerprint = this.hashString(fingerprint);
        
        // Store in session storage for the session
        sessionStorage.setItem('pc_hardware_fingerprint', this.fingerprint);
        
        return this.fingerprint;
    }

    hashString(str) {
        let hash = 0;
        if (str.length === 0) return hash.toString();
        
        for (let i = 0; i < str.length; i++) {
            const char = str.charCodeAt(i);
            hash = ((hash << 5) - hash) + char;
            hash = hash & hash; // Convert to 32-bit integer
        }
        
        return Math.abs(hash).toString(16);
    }

    addHiddenFieldsToForms() {
        // Add hardware fingerprint to PC registration form
        const registerForm = document.querySelector('form[action*="pc/register"]');
        if (registerForm && this.fingerprint) {
            let fingerprintField = registerForm.querySelector('input[name="hardware_fingerprint"]');
            if (!fingerprintField) {
                fingerprintField = document.createElement('input');
                fingerprintField.type = 'hidden';
                fingerprintField.name = 'hardware_fingerprint';
                registerForm.appendChild(fingerprintField);
            }
            fingerprintField.value = this.fingerprint;
        }

        // Add screen resolution and timezone headers for AJAX requests
        this.setupAjaxHeaders();
    }

    setupAjaxHeaders() {
        // Override XMLHttpRequest to add custom headers
        const originalOpen = XMLHttpRequest.prototype.open;
        const self = this;
        
        XMLHttpRequest.prototype.open = function(method, url, async, user, password) {
            this.addEventListener('readystatechange', function() {
                if (this.readyState === 1) { // OPENED
                    this.setRequestHeader('X-Screen-Resolution', screen.width + 'x' + screen.height);
                    this.setRequestHeader('X-Timezone', new Date().getTimezoneOffset().toString());
                    this.setRequestHeader('X-Color-Depth', screen.colorDepth.toString());
                    this.setRequestHeader('X-Platform', navigator.platform);
                    if (self.fingerprint) {
                        this.setRequestHeader('X-Hardware-Fingerprint', self.fingerprint);
                    }
                }
            });
            return originalOpen.apply(this, arguments);
        };

        // Also setup for fetch API
        const originalFetch = window.fetch;
        window.fetch = function(url, options = {}) {
            options.headers = {
                ...options.headers,
                'X-Screen-Resolution': screen.width + 'x' + screen.height,
                'X-Timezone': new Date().getTimezoneOffset().toString(),
                'X-Color-Depth': screen.colorDepth.toString(),
                'X-Platform': navigator.platform
            };
            if (self.fingerprint) {
                options.headers['X-Hardware-Fingerprint'] = self.fingerprint;
            }
            return originalFetch(url, options);
        };
    }

    getFingerprint() {
        return this.fingerprint || this.collectHardwareInfo();
    }

    getHardwareInfo() {
        return {
            fingerprint: this.getFingerprint(),
            userAgent: navigator.userAgent,
            language: navigator.language,
            platform: navigator.platform,
            screenResolution: screen.width + 'x' + screen.height,
            colorDepth: screen.colorDepth,
            timezone: new Date().getTimezoneOffset(),
            hardwareConcurrency: navigator.hardwareConcurrency || 'unknown',
            maxTouchPoints: navigator.maxTouchPoints || 0,
            devicePixelRatio: window.devicePixelRatio || 1
        };
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    window.pcAccessControl = new PcAccessControl();
    
    // Make it globally available
    window.getHardwareFingerprint = function() {
        return window.pcAccessControl.getFingerprint();
    };
    
    window.getHardwareInfo = function() {
        return window.pcAccessControl.getHardwareInfo();
    };
});

// Also initialize immediately if DOM is already loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        if (!window.pcAccessControl) {
            window.pcAccessControl = new PcAccessControl();
        }
    });
} else {
    window.pcAccessControl = new PcAccessControl();
}








