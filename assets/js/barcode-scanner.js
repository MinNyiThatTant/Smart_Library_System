/**
 * Barcode Scanner — Basic
 * 
 * Features:
 * - Auto-focus input
 * - Sound feedback (success/fail)
 * - Visual feedback (green/red border)
 * - Enter key auto-detect
 * - USB Scanner support (rapid input detection)
 */

class BarcodeScanner {
    constructor(inputSelector, options = {}) {
        this.input = document.querySelector(inputSelector);
        this.options = {
            onScan: options.onScan || null,
            onError: options.onError || null,
            minLength: options.minLength || 3,
            maxDelay: options.maxDelay || 100, // ms between chars
            autoFocus: options.autoFocus !== false,
            sound: options.sound !== false,
            visual: options.visual !== false,
            placeholder: options.placeholder || 'Scan barcode...'
        };

        this.buffer = '';
        this.lastKeyTime = 0;
        this.scanTimer = null;
        this.isScanning = false;

        if (this.input) {
            this.init();
        } else {
            console.warn(`⚠️ BarcodeScanner: Input "${inputSelector}" not found`);
        }
    }

    init() {
        // ✅ Auto-focus
        if (this.options.autoFocus) {
            this.input.focus();
            
            // ✅ Refocus on click anywhere (if not in another input)
            document.addEventListener('click', (e) => {
                if (!e.target.closest('input, textarea, select, button')) {
                    this.input.focus();
                }
            });
        }

        // ✅ Placeholder
        if (this.options.placeholder) {
            this.input.placeholder = this.options.placeholder;
        }

        // ✅ Keydown — detect scanner input
        this.input.addEventListener('keydown', (e) => {
            this.handleKeyDown(e);
        });

        // ✅ Enter key — manual submit
        this.input.addEventListener('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                this.processScan(this.input.value.trim());
            }
        });

        console.log(`✅ BarcodeScanner initialized: ${this.input.id || this.input.name}`);
    }

    handleKeyDown(e) {
        const now = Date.now();
        const delay = now - this.lastKeyTime;
        this.lastKeyTime = now;

        // ✅ Scanner detection: rapid input (< maxDelay between chars)
        if (e.key.length === 1) {
            if (delay < this.options.maxDelay) {
                this.buffer += e.key;
            } else {
                this.buffer = e.key;
            }

            // ✅ Clear existing timer
            clearTimeout(this.scanTimer);

            // ✅ Set new timer — if no input for maxDelay, assume manual typing
            this.scanTimer = setTimeout(() => {
                if (this.buffer.length >= this.options.minLength) {
                    // ✅ Scanner detected
                    console.log('🔍 Scanner detected:', this.buffer);
                }
                this.buffer = '';
            }, this.options.maxDelay);
        }

        // ✅ Enter — process
        if (e.key === 'Enter') {
            e.preventDefault();
            const value = this.input.value.trim();
            if (value) {
                this.processScan(value);
            }
        }
    }

    processScan(value) {
        if (!value || value.length < this.options.minLength) {
            return;
        }

        console.log('📷 Processing scan:', value);

        // ✅ Visual feedback
        if (this.options.visual) {
            this.flashInput('success');
        }

        // ✅ Sound feedback
        if (this.options.sound) {
            this.playSound('success');
        }

        // ✅ Callback
        if (typeof this.options.onScan === 'function') {
            this.options.onScan(value);
        }

        // ✅ Clear input
        this.input.value = '';
    }

    /**
     * ✅ Flash input — green/red
     */
    flashInput(type = 'success') {
        const color = type === 'success' ? '#1cc88a' : '#e74a3b';
        const originalBorder = this.input.style.borderColor;
        const originalShadow = this.input.style.boxShadow;

        this.input.style.borderColor = color;
        this.input.style.boxShadow = `0 0 0 0.2rem ${color}40`;
        this.input.style.transition = 'all 0.2s ease';

        setTimeout(() => {
            this.input.style.borderColor = originalBorder;
            this.input.style.boxShadow = originalShadow;
        }, 300);
    }

    /**
     * ✅ Play sound — Web Audio API (no files needed)
     */
    playSound(type = 'success') {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            if (type === 'success') {
                // ✅ High beep
                oscillator.frequency.value = 1200;
                oscillator.type = 'sine';
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.1);
            } else {
                // ✅ Low beep (error)
                oscillator.frequency.value = 400;
                oscillator.type = 'sawtooth';
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.3);
            }
        } catch (e) {
            console.warn('⚠️ Sound failed:', e);
        }
    }

    /**
     * ✅ Error feedback
     */
    error(message = 'Scan failed') {
        if (this.options.visual) {
            this.flashInput('error');
        }
        if (this.options.sound) {
            this.playSound('error');
        }
        if (typeof this.options.onError === 'function') {
            this.options.onError(message);
        }
    }

    /**
     * ✅ Focus input
     */
    focus() {
        this.input.focus();
    }

    /**
     * ✅ Clear input
     */
    clear() {
        this.input.value = '';
        this.buffer = '';
    }
}

// ✅ Global helper — quick init
window.initBarcodeScanner = function(selector, options) {
    return new BarcodeScanner(selector, options);
};

console.log('✅ BarcodeScanner library loaded');