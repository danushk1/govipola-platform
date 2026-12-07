import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('bidCalculator', (availableKg, minKg, sellingMode, unitPrice = 0, basePrice = 0, initialQty = 0) => ({
    price: unitPrice > 0 ? unitPrice : '',
    qty: sellingMode === 'full_only' ? availableKg : (initialQty > 0 ? initialQty : minKg),
    availableKg,
    minKg,
    sellingMode,
    basePrice: parseFloat(basePrice) || 0,
    showConfirmModal: false,
    confirmedHighPrice: false,
    get total() {
        const p = parseFloat(this.price) || 0;
        const q = parseFloat(this.qty) || 0;
        return (p * q).toFixed(2);
    },
    get isHighPrice() {
        const p = parseFloat(this.price) || 0;
        return this.basePrice > 0 && p > (this.basePrice * 3);
    },
    get validQty() {
        const q = parseFloat(this.qty) || 0;
        if (this.sellingMode === 'full_only') {
            return q === parseFloat(this.availableKg);
        }
        return q >= parseFloat(this.minKg) && q <= parseFloat(this.availableKg);
    },
    handleSubmit(e) {
        if (this.isHighPrice && !this.confirmedHighPrice) {
            e.preventDefault();
            this.showConfirmModal = true;
            return false;
        }
    },
    confirmAndSubmit() {
        this.confirmedHighPrice = true;
        this.showConfirmModal = false;
        this.$nextTick(() => {
            this.$refs.bidForm.submit();
        });
    }
}));

Alpine.data('imagePreview', () => ({
    preview: null,
    onFile(e) {
        const file = e.target.files?.[0];
        if (!file) {
            this.preview = null;
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            this.preview = ev.target.result;
        };
        reader.readAsDataURL(file);
    },
}));

Alpine.data('multiImagePreview', () => ({
    previews: [],
    onFiles(e) {
        this.previews = [];
        const files = Array.from(e.target.files || []).slice(0, 5);
        files.forEach(file => {
            const reader = new FileReader();
            reader.onload = (ev) => {
                this.previews.push(ev.target.result);
            };
            reader.readAsDataURL(file);
        });
    },
}));

Alpine.data('listingBumpWidget', (cfg) => ({
    bumpUrl: cfg.bumpUrl,
    pointsUrl: cfg.pointsUrl,
    isBumpable: Boolean(cfg.isBumpable),
    freeReady: Boolean(cfg.freeReady),
    nextFreeMs: cfg.nextFreeMs ? Number(cfg.nextFreeMs) : null,
    serverOffsetMs: (Number(cfg.serverNowMs) || Date.now()) - Date.now(),
    remainingSeconds: Number(cfg.remainingSeconds) || 0,
    paidCost: Number(cfg.paidCost) || 3,
    paidCapReached: Boolean(cfg.paidCapReached),
    pointsBalance: Number(cfg.pointsBalance) || 0,
    bumpCount: Number(cfg.bumpCount) || 0,
    position: cfg.position ? Number(cfg.position) : null,
    cooldownTemplate: cfg.cooldownTemplate || 'Next free bump in :time',
    positionTemplate: cfg.positionTemplate || 'Your listing is now at #:rank',
    rateLimitedText: cfg.rateLimitedText || 'Rate limit reached',
    genericErrorText: cfg.genericErrorText || 'Unable to bump',
    submitting: false,
    showPaidModal: false,
    paidIdempotencyKey: '',
    toastType: 'success',
    toastMessage: '',
    _timer: null,
    _toastTimer: null,

    init() {
        this.updateRemaining();
        this._timer = setInterval(() => this.updateRemaining(), 1000);
    },

    destroy() {
        if (this._timer) clearInterval(this._timer);
        if (this._toastTimer) clearTimeout(this._toastTimer);
    },

    get hasEnoughPoints() {
        return this.pointsBalance >= this.paidCost;
    },

    get needsPoints() {
        return !this.hasEnoughPoints;
    },

    get canFreeBump() {
        return this.freeReady && this.isBumpable;
    },

    get isOnCooldown() {
        return !this.freeReady && this.isBumpable;
    },

    get canPaidBump() {
        return !this.paidCapReached;
    },

    get notSubmitting() {
        return !this.submitting;
    },

    get costText() {
        return this.paidCost + ' Points';
    },

    get balanceText() {
        return this.pointsBalance + ' Points';
    },

    get balanceClass() {
        return this.hasEnoughPoints
            ? 'text-emerald-700 dark:text-emerald-400'
            : 'text-rose-600 dark:text-rose-400';
    },

    get toastClass() {
        return this.toastType === 'success'
            ? 'bg-emerald-600 text-white border-emerald-500'
            : 'bg-rose-600 text-white border-rose-500';
    },

    dismissToast() {
        this.toastMessage = '';
    },

    get formattedRemaining() {
        const total = Math.max(0, Math.floor(this.remainingSeconds));
        const hours = Math.floor(total / 3600);
        const mins = Math.floor((total % 3600) / 60);
        const secs = total % 60;
        if (hours > 0) {
            return `${hours}h ${mins}m`;
        }
        if (mins > 0) {
            return `${mins}m ${secs}s`;
        }
        return `${secs}s`;
    },

    get cooldownLabel() {
        return this.cooldownTemplate.replace(':time', this.formattedRemaining);
    },

    get positionText() {
        if (!this.position) return '';
        return this.positionTemplate.replace(':rank', String(this.position));
    },

    updateRemaining() {
        if (!this.isBumpable) {
            this.freeReady = false;
            this.remainingSeconds = 0;
            return;
        }
        if (!this.nextFreeMs) {
            this.freeReady = true;
            this.remainingSeconds = 0;
            return;
        }
        const serverNow = Date.now() + this.serverOffsetMs;
        const diffSec = Math.ceil((this.nextFreeMs - serverNow) / 1000);
        if (diffSec <= 0) {
            this.remainingSeconds = 0;
            this.freeReady = true;
        } else {
            this.remainingSeconds = diffSec;
            this.freeReady = false;
        }
    },

    makeKey() {
        if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
            return crypto.randomUUID();
        }
        return 'bump_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
    },

    showToast(type, message) {
        this.toastType = type;
        this.toastMessage = message;
        if (this._toastTimer) clearTimeout(this._toastTimer);
        this._toastTimer = setTimeout(() => {
            this.toastMessage = '';
        }, 6000);
    },

    applyServerState(state) {
        if (!state) return;
        this.isBumpable = Boolean(state.is_bumpable);
        this.serverOffsetMs = (Number(state.server_now_ms) || Date.now()) - Date.now();
        this.nextFreeMs = state.next_free_ms ? Number(state.next_free_ms) : null;
        this.paidCost = Number(state.paid_cost) || this.paidCost;
        this.paidCapReached = Boolean(state.paid_cap_reached);
        this.pointsBalance = Number(state.points_balance) || 0;
        this.bumpCount = Number(state.bump_count) || this.bumpCount;
        this.position = state.position ? Number(state.position) : this.position;
        this.freeReady = Boolean(state.free_ready);
        this.remainingSeconds = Number(state.remaining_seconds) || 0;
        this.updateRemaining();
    },

    async submitFreeBump() {
        if (this.submitting || !this.freeReady || !this.isBumpable) return;
        await this.sendBump('free', this.makeKey());
    },

    openPaidModal() {
        if (!this.isBumpable) return;
        this.paidIdempotencyKey = this.makeKey();
        this.showPaidModal = true;
    },

    closePaidModal() {
        this.showPaidModal = false;
    },

    async confirmPaidBump() {
        if (this.submitting || !this.hasEnoughPoints || !this.isBumpable) return;
        const ok = await this.sendBump('paid', this.paidIdempotencyKey || this.makeKey());
        if (ok) {
            this.showPaidModal = false;
        }
    },

    async sendBump(mode, idempotencyKey) {
        this.submitting = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(this.bumpUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Idempotency-Key': idempotencyKey,
                },
                body: JSON.stringify({
                    mode,
                    idempotency_key: idempotencyKey,
                }),
            });

            if (res.status === 429) {
                this.showToast('error', this.rateLimitedText);
                return false;
            }

            let data = null;
            try {
                data = await res.json();
            } catch (_) {
                data = null;
            }

            if (data && data.state) {
                this.applyServerState(data.state);
            }

            if (res.ok && data && data.ok) {
                this.showToast('success', data.message || 'Bumped!');
                return true;
            }

            this.showToast('error', (data && data.message) ? data.message : this.genericErrorText);
            return false;
        } catch (_) {
            this.showToast('error', this.genericErrorText);
            return false;
        } finally {
            this.submitting = false;
        }
    },
}));

Alpine.data('mobileFilters', (hasActive = false) => ({
    open: Boolean(hasActive),
    toggle() {
        this.open = !this.open;
    },
    get panelClass() {
        return this.open ? 'grid' : 'hidden md:grid';
    },
    get toggleLabel() {
        return this.open ? '▲' : '▼';
    },
}));

window.govipolaApp = () => ({
    mobileMenu: false,
    darkMode: document.documentElement.classList.contains('dark'),
    canInstallApp: !!window.deferredPwaPrompt,
    isStandalone: window.matchMedia('(display-mode: standalone)').matches
        || window.matchMedia('(display-mode: window-controls-overlay)').matches
        || window.matchMedia('(display-mode: minimal-ui)').matches
        || window.navigator.standalone === true,
    isIos: /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1),
    isIosChrome: /CriOS/.test(navigator.userAgent),
    isMac: /Mac/i.test(navigator.platform || navigator.userAgent) && !(/iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)),
    isWindows: /Win/i.test(navigator.platform || navigator.userAgent),
    isAndroid: /Android/i.test(navigator.userAgent),
    iosBannerDismissed: localStorage.getItem('govipola_ios_banner_dismissed') === '1',
    get canNativeInstall() {
        return !this.isStandalone && (
            this.canInstallApp
            || typeof navigator.install === 'function'
            || ((this.isIos || this.isMac) && typeof navigator.share === 'function')
        );
    },
    init() {
        window.addEventListener('theme-changed', (e) => {
            this.darkMode = e.detail.dark;
        });
        if (window.deferredPwaPrompt) {
            this.canInstallApp = true;
        }
        window.addEventListener('pwa-install-available', () => {
            this.canInstallApp = true;
        });
        window.addEventListener('appinstalled', () => {
            window.deferredPwaPrompt = null;
            this.canInstallApp = false;
            this.isStandalone = true;
        });
    },
    dismissIosBanner() {
        this.iosBannerDismissed = true;
        localStorage.setItem('govipola_ios_banner_dismissed', '1');
    },
    toggleTheme() {
        this.darkMode = window.toggleSiteTheme();
    },
    async triggerInstallApp() {
        // 1. Native Chrome/Edge/Android beforeinstallprompt event
        if (window.deferredPwaPrompt) {
            try {
                const promptEvent = window.deferredPwaPrompt;
                window.deferredPwaPrompt = null;
                this.canInstallApp = false;
                const promptResult = await promptEvent.prompt();
                const choice = promptResult && typeof promptResult.outcome === 'string'
                    ? promptResult
                    : await promptEvent.userChoice;
                if (choice && choice.outcome === 'accepted') {
                    this.isStandalone = true;
                }
                return;
            } catch (err) {
                // Fall through to Web Install API if prompt event was stale
            }
        }

        // 2. W3C Web Install API (Chrome 157+/158+ & Edge) — works even without beforeinstallprompt
        if (typeof navigator.install === 'function') {
            try {
                await navigator.install();
                this.canInstallApp = false;
                this.isStandalone = true;
                return;
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
            }
        }

        // 3. iOS / iPadOS / macOS Safari — open native OS Share Sheet ("Add to Home Screen" / "Add to Dock")
        const isSafari = /^((?!chrome|android|crios|fxios|edg).)*safari/i.test(navigator.userAgent);
        if ((this.isIos || (this.isMac && isSafari)) && typeof navigator.share === 'function') {
            try {
                await navigator.share({
                    title: 'Govipola',
                    text: 'Govipola — Sri Lanka Agricultural Bidding Market',
                    url: window.location.origin + '/',
                });
                return;
            } catch (err) {
                if (err && err.name === 'AbortError') return;
            }
        }

        // 4. Clear fallback guidance when native install prompt is unavailable (e.g. HTTP without SSL, iOS Safari, or already dismissed)
        const isSi = document.documentElement.lang === 'si';
        if (!window.isSecureContext) {
            window.alert(
                isSi
                    ? 'App එක Install කිරීමට වෙබ් අඩවිය HTTPS (SSL) හරහා විවෘත කළ යුතුය.'
                    : 'Installing the app requires a secure HTTPS (SSL) connection. Please open this site over https://.'
            );
            return;
        }

        if (this.isIos) {
            window.alert(
                isSi
                    ? 'iPhone / iPad හි Install කිරීමට: Safari Share බොත්තම ඔබා "Add to Home Screen" තෝරන්න.'
                    : 'To install on iPhone / iPad: tap the Share button in Safari, then choose "Add to Home Screen".'
            );
            return;
        }

        window.alert(
            isSi
                ? 'App එක Install කිරීමට: ඔබේ Browser Menu (⋮) විවෘත කර "Install App" හෝ "Add to Home Screen" තෝරන්න.'
                : 'To install Govipola: open your browser menu (⋮) and select "Install App" or "Add to Home Screen".'
        );
    }
});

Alpine.data('heroSearchSelector', (cfg) => ({
    selectedVertical: cfg.initialVertical || 'all',
    placeholders: cfg.placeholders || {
        all: 'Search anything on Govipola...',
        produce: 'Search vegetables, fruits and harvests...',
        vehicles: 'Search tractors, lorries and vehicles...',
    },
    get currentPlaceholder() {
        return this.placeholders[this.selectedVertical] || this.placeholders.all;
    },
    setVertical(v) {
        this.selectedVertical = v;
    },
}));

Alpine.data('mobileFilterSheet', () => ({
    open: false,
    openSheet() {
        this.open = true;
    },
    closeSheet() {
        this.open = false;
    },
    submitOnChange(e) {
        if (e && e.target && e.target.form) {
            e.target.form.submit();
        }
    },
}));

Alpine.data('createListingForm', (cfg) => ({
    vertical: cfg.vertical || 'produce',
    mode: cfg.mode || 'partial_allowed',
    totalKg: cfg.totalKg || '',
    minKg: cfg.minKg || '50',
    get isProduce() {
        return this.vertical === 'produce';
    },
    get isVehicle() {
        return this.vertical === 'vehicles';
    },
    setVertical(v) {
        this.vertical = v === 'vehicles' ? 'vehicles' : 'produce';
    },
    onTotalChange() {
        if (this.mode === 'full_only') {
            this.minKg = this.totalKg;
        }
    },
    onModeChange() {
        if (this.mode === 'full_only') {
            this.minKg = this.totalKg;
        }
    },
}));

Alpine.data('vehicleBidWidget', (cfg) => ({
    asking: Number(cfg.asking) || 0,
    bidAmount: cfg.initialBid ? String(cfg.initialBid) : '',
    showConfirmModal: false,
    confirmedHighPrice: false,
    get pctOfAsking() {
        const val = parseFloat(this.bidAmount) || 0;
        if (this.asking <= 0 || val <= 0) return 0;
        return Math.round((val / this.asking) * 100);
    },
    get hasPct() {
        return this.pctOfAsking > 0;
    },
    get pctText() {
        return this.pctOfAsking + '% of asking price.';
    },
    get isHighPrice() {
        const val = parseFloat(this.bidAmount) || 0;
        return this.asking > 0 && val > (this.asking * 3);
    },
    handleSubmit(e) {
        if (this.isHighPrice && !this.confirmedHighPrice) {
            e.preventDefault();
            this.showConfirmModal = true;
            return false;
        }
    },
    confirmAndSubmit() {
        this.confirmedHighPrice = true;
        this.showConfirmModal = false;
        this.$nextTick(() => {
            this.$refs.bidForm.submit();
        });
    },
}));

Alpine.start();
