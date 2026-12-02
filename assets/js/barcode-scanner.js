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
            maxDelay: options.maxDelay || 100,
            autoFocus: options.autoFocus !== false,
            clearOnScan: options.clearOnScan !== false, // false ထားရင် value မပျောက်တော့ပါ
            sound: options.sound !== false,
            visual: options.visual !== false,
            placeholder: options.placeholder || 'Scan barcode...'
        };

        this.buffer = '';
        this.lastKeyTime = 0;
        this.scanTimer = null;

        if (this.input) {
            this.init();
        } else {
            console.warn(`BarcodeScanner: Input "${inputSelector}" not found`);
        }
    }

    init() {
        if (this.options.autoFocus) {
            this.input.focus();

            document.addEventListener('click', (e) => {
                if (
                    !e.target.closest('input, textarea, select, button, .modal, .swal2-container')
                ) {
                    this.input.focus();
                }
            });
        }

        if (this.options.placeholder) {
            this.input.placeholder = this.options.placeholder;
        }

        this.input.addEventListener('keydown', (e) => {
            this.handleKeyDown(e);
        });

        console.log(`BarcodeScanner initialized: ${this.input.id || this.input.name}`);
    }

    handleKeyDown(e) {
        const now = Date.now();
        const delay = now - this.lastKeyTime;
        this.lastKeyTime = now;

        if (e.key.length === 1) {
            if (delay < this.options.maxDelay) {
                this.buffer += e.key;
            } else {
                this.buffer = e.key;
            }

            clearTimeout(this.scanTimer);
            this.scanTimer = setTimeout(() => {
                if (this.buffer.length >= this.options.minLength) {
                    console.log('🔍 Scanner detected:', this.buffer);
                }
                this.buffer = '';
            }, this.options.maxDelay);
        }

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

        if (this.options.visual) {
            this.flashInput('success');
        }

        if (this.options.sound) {
            this.playSound('success');
        }

        if (typeof this.options.onScan === 'function') {
            this.options.onScan(value);
        }

        if (this.options.clearOnScan) {
            this.input.value = '';
        }
    }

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

    playSound(type = 'success') {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            const audioContext = new AudioCtx();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            if (type === 'success') {
                oscillator.frequency.value = 1200;
                oscillator.type = 'sine';
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.1);
            } else {
                oscillator.frequency.value = 400;
                oscillator.type = 'sawtooth';
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.3);
            }
        } catch (e) {
            console.warn('Sound failed:', e);
        }
    }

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

    focus() {
        this.input.focus();
    }

    clear() {
        this.input.value = '';
        this.buffer = '';
    }
}

window.initBarcodeScanner = function(selector, options) {
    return new BarcodeScanner(selector, options);
};

console.log('BarcodeScanner library loaded');