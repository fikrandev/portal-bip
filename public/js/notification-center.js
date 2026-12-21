/**
 * Portal BIP Notification Center Client Engine
 * Menangani Push Notifikasi real-time + bunyi default perangkat & Popup berkala tiap N menit
 * untuk Portal Web (Laptop/Tablet/iPad) dan Portal Mobile (PWA/HP).
 */
(function () {
    if (window.__BipNotifCenterInit) {
        return;
    }
    window.__BipNotifCenterInit = true;

    const currentScript = document.currentScript || document.querySelector('script[data-notif-platform]');
    const PLATFORM = (currentScript && currentScript.getAttribute('data-notif-platform') === 'mobile') ? 'mobile' : 'web';
    const RAW_BASE = (currentScript && currentScript.getAttribute('data-base-url'))
        ? currentScript.getAttribute('data-base-url')
        : (window.APP_BASE_URL || '');

    let PATH_PREFIX = '';
    try {
        if (RAW_BASE) {
            const p = new URL(RAW_BASE, window.location.origin).pathname.replace(/\/+$/, '');
            PATH_PREFIX = (p === '/') ? '' : p;
        }
    } catch (e) {
        PATH_PREFIX = '';
    }

    function apiUrl(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        const rel = PATH_PREFIX ? `${PATH_PREFIX}/${clean}` : `/${clean}`;
        return window.location.origin + rel;
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
        });
    }

    // ── Web Audio + TTS: GrowOneNotif (Nada Grow-One Bloom + Suara "Grow One") ──
    const GrowOneNotif = {
        ctx: null,
        selectedVoice: null,

        config: {
            volume: 1.5,        // 150%
            tonePitch: 1.35,    // Pitch Nada 1.35x
            speechDelay: 150,   // Jeda Ucapan 0.15 detik (150 ms)
            speechPitch: 1.40,  // Pitch Suara 1.40
            speechRate: 1.20,   // Kecepatan Bicara 1.20
            text: 'Grow One'
        },

        init: function () {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (AudioCtx) {
                    if (!this.ctx) {
                        this.ctx = new AudioCtx();
                    }
                    if (this.ctx.state === 'suspended') {
                        this.ctx.resume().catch(function () {});
                    }
                }
            } catch (e) {}
            this.loadVoice();
        },

        // Prioritas Microsoft Zira (Windows), fallback otomatis ke suara perempuan lain di HP/Mac
        loadVoice: function () {
            if (!('speechSynthesis' in window)) return;
            const self = this;

            const pickVoice = function () {
                try {
                    const voices = window.speechSynthesis.getVoices();
                    if (!voices || !voices.length) return;

                    const priorities = [
                        'microsoft zira',
                        'google us english',
                        'samantha',
                        'aria',
                        'jenny',
                        'female',
                        'google bahasa indonesia',
                        'damayanti',
                        'gadis'
                    ];

                    for (let i = 0; i < priorities.length; i++) {
                        const keyword = priorities[i];
                        const match = voices.find(function (v) {
                            return v && v.name && v.name.toLowerCase().includes(keyword);
                        });
                        if (match) {
                            self.selectedVoice = match;
                            return;
                        }
                    }

                    self.selectedVoice =
                        voices.find(function (v) { return v && v.lang && v.lang.startsWith('en-US'); }) ||
                        voices.find(function (v) { return v && v.lang && v.lang.startsWith('en'); }) ||
                        voices[0];
                } catch (e) {}
            };

            pickVoice();
            try {
                window.speechSynthesis.onvoiceschanged = pickVoice;
            } catch (e) {}
        },

        _osc: function (freq, start, attack, decay, gainVal) {
            if (!this.ctx) return;
            const osc = this.ctx.createOscillator();
            const gainNode = this.ctx.createGain();
            const peak = Math.min(gainVal * this.config.volume, 0.32);

            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq * this.config.tonePitch, start);

            gainNode.gain.setValueAtTime(0.0001, start);
            gainNode.gain.linearRampToValueAtTime(peak, start + attack);
            gainNode.gain.exponentialRampToValueAtTime(0.0001, start + attack + decay);

            osc.connect(gainNode);
            gainNode.connect(this.ctx.destination);

            osc.start(start);
            osc.stop(start + attack + decay + 0.03);
        },

        // Putar Nada Saja (Grow-One Bloom)
        playToneOnly: function () {
            try {
                this.init();
                if (!this.ctx) return;
                const now = this.ctx.currentTime;

                // Ketukan 1 ("Grow")
                this._osc(659.25, now + 0.00, 0.02, 0.16, 0.13);
                this._osc(987.77, now + 0.01, 0.02, 0.15, 0.08);

                // Ketukan 2 ("One!")
                const beat2 = now + 0.18;
                this._osc(880.00,  beat2 + 0.000, 0.04, 0.55, 0.16);
                this._osc(1318.51, beat2 + 0.025, 0.04, 0.55, 0.14);
                this._osc(1975.53, beat2 + 0.050, 0.04, 0.55, 0.10);
            } catch (e) {}
        },

        // Putar Suara Perempuan Saja
        playVoiceOnly: function (customText) {
            try {
                if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') return;
                if (!this.selectedVoice) this.loadVoice();

                const text = (typeof customText === 'string' && customText.trim() !== '') ? customText : this.config.text;
                window.speechSynthesis.cancel();
                const utter = new SpeechSynthesisUtterance(text);
                if (this.selectedVoice) utter.voice = this.selectedVoice;
                utter.lang = 'en-US';
                utter.pitch = this.config.speechPitch;
                utter.rate = this.config.speechRate;
                utter.volume = 1.0;

                window.speechSynthesis.speak(utter);
            } catch (e) {}
        },

        // Putar Lengkap: Nada + Suara Perempuan (jeda 0.15 detik)
        play: function (customText) {
            const self = this;
            this.playToneOnly();
            setTimeout(function () {
                self.playVoiceOnly(customText);
            }, this.config.speechDelay);
        }
    };

    window.GrowOneNotif = GrowOneNotif;
    window.GrowNotif = GrowOneNotif;

    function unlockAudioContext() {
        GrowOneNotif.init();
    }

    ['click', 'touchstart', 'pointerdown', 'keydown'].forEach(function (evName) {
        document.addEventListener(evName, unlockAudioContext, { once: true, passive: true });
    });

    let lastSoundPlayedAt = 0;
    function playNotifSound(customText) {
        const nowMs = Date.now();
        if (nowMs - lastSoundPlayedAt < 900) {
            return;
        }
        lastSoundPlayedAt = nowMs;
        GrowOneNotif.play(customText);
    }

    // ── State & Storage Helpers ─────────────────────────────────────────
    let state = {
        userId: 0,
        vapidPublicKey: '',
        pushSubscribed: false,
        canManage: false,
        manageUrl: apiUrl('pusat-notifikasi'),
        iconUrl: apiUrl('public/images/pwa/icon-192.png'),
        badgeUrl: apiUrl('public/images/pwa/badge-96.png'),
        inboxItems: [],
        popupItems: [],
        unreadCount: 0,
        activePopupId: null,
        popupQueue: [],
        autoSubTried: false,
        mutationEpoch: 0,
    };

    function getSeenPushKey() {
        return `bip_push_seen_${PLATFORM}_${state.userId}`;
    }

    function getSeenPushMap() {
        try {
            const raw = localStorage.getItem(getSeenPushKey());
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function markPushSeenLocal(id) {
        try {
            const map = getSeenPushMap();
            map[String(id)] = Date.now();
            // Batasi maksimal 150 entry
            const keys = Object.keys(map);
            if (keys.length > 150) {
                keys.sort(function (a, b) { return (map[a] || 0) - (map[b] || 0); });
                keys.slice(0, keys.length - 120).forEach(function (k) { delete map[k]; });
            }
            localStorage.setItem(getSeenPushKey(), JSON.stringify(map));
        } catch (e) {
        } finally {
            feedInFlight = false;
        }
    }

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function isVapidKeyMatching(sub, expectedBase64Key) {
        try {
            if (!sub || !expectedBase64Key) return true;
            const appKey = sub.options && sub.options.applicationServerKey;
            if (!appKey) return true;
            const currentBytes = new Uint8Array(appKey);
            const expectedBytes = urlBase64ToUint8Array(expectedBase64Key);
            if (currentBytes.length !== expectedBytes.length) return false;
            for (let i = 0; i < currentBytes.length; i++) {
                if (currentBytes[i] !== expectedBytes[i]) return false;
            }
            return true;
        } catch (e) {
            return true;
        }
    }

    async function ensureSwRegistration() {
        const swFile = PLATFORM === 'mobile' ? apiUrl('sw.js') : apiUrl('sw-web.js');
        const swScope = PLATFORM === 'mobile'
            ? (PATH_PREFIX ? `${PATH_PREFIX}/mobile/` : '/mobile/')
            : (PATH_PREFIX ? `${PATH_PREFIX}/web-push/` : '/web-push/');

        let reg = await navigator.serviceWorker.getRegistration(swScope);
        if (!reg) {
            reg = await navigator.serviceWorker.register(swFile, { scope: swScope, updateViaCache: 'none' });
        } else {
            reg.update().catch(function () {});
        }
        if (reg.waiting) {
            reg.waiting.postMessage({ action: 'SKIP_WAITING' });
        }
        return await waitForSwActive(reg);
    }

    async function postJson(path, body) {
        const headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };
        const csrf = getCsrfToken();
        if (csrf) {
            headers['X-CSRF-TOKEN'] = csrf;
        }
        const res = await fetch(apiUrl(path), {
            method: 'POST',
            credentials: 'same-origin',
            headers: headers,
            body: JSON.stringify(body || {}),
        });
        return res.json();
    }

    function waitForSwActive(reg) {
        return new Promise(function (resolve, reject) {
            if (reg.active) {
                resolve(reg);
                return;
            }
            const worker = reg.installing || reg.waiting;
            if (!worker) {
                reject(new Error('Worker Service Worker tidak tersedia.'));
                return;
            }
            const timer = setTimeout(function () {
                if (reg.active) {
                    resolve(reg);
                } else {
                    reject(new Error('Aktivasi Service Worker melebihi batas waktu.'));
                }
            }, 8000);

            worker.addEventListener('statechange', function () {
                if (reg.active || worker.state === 'activated') {
                    clearTimeout(timer);
                    resolve(reg);
                } else if (worker.state === 'redundant') {
                    clearTimeout(timer);
                    reject(new Error('Service Worker menjadi redundant.'));
                }
            });
        });
    }

    // ── Browser Web Push Subscribe ──────────────────────────────────────
    async function enableBrowserPush(showFeedback) {
        try {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                if (showFeedback) {
                    alert('Browser / perangkat ini belum mendukung Push Notification web.');
                }
                return false;
            }

            let perm = Notification.permission;
            if (perm === 'default') {
                perm = await Notification.requestPermission();
            }
            if (perm !== 'granted') {
                if (showFeedback) {
                    alert('Izin notifikasi ditolak/diblokir di pengaturan browser. Silakan izinkan notifikasi terlebih dahulu.');
                }
                return false;
            }

            if (!state.vapidPublicKey) {
                await fetchFeed();
            }
            if (!state.vapidPublicKey) {
                if (showFeedback) alert('Kunci VAPID server belum tersedia.');
                return false;
            }

            const readyReg = await ensureSwRegistration();
            let sub = await readyReg.pushManager.getSubscription();
            if (sub && !isVapidKeyMatching(sub, state.vapidPublicKey)) {
                try { await sub.unsubscribe(); } catch (e) {}
                sub = null;
            }
            if (!sub) {
                sub = await readyReg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(state.vapidPublicKey),
                });
            }

            const subJson = sub.toJSON();
            const res = await postJson('api/notifikasi/push/subscribe', subJson);
            if (res && res.success) {
                state.pushSubscribed = true;
                try {
                    if (state.userId && subJson && subJson.endpoint) {
                        sessionStorage.setItem(
                            `bip_push_synced_sess_${PLATFORM}_${state.userId}`,
                            subJson.endpoint
                        );
                    }
                } catch (e) {}
                const optBanner = document.getElementById('bip-push-optin-banner');
                if (optBanner) optBanner.remove();
                renderTopbarDropdown();
                if (showFeedback) {
                    playNotifSound();
                    if (readyReg && readyReg.showNotification) {
                        readyReg.showNotification('Push Notifikasi Aktif!', {
                            body: 'Perangkat ini siap menerima notifikasi background (seperti WhatsApp) meski aplikasi ditutup.',
                            icon: state.iconUrl,
                            badge: state.badgeUrl,
                            tag: 'bip-push-activated-' + Date.now(),
                            vibrate: [200, 100, 200],
                            data: { url: PLATFORM === 'mobile' ? apiUrl('mobile/notifikasi') : apiUrl('dashboard') },
                        }).catch(function () {});
                    }
                    alert('Push Notification latar belakang aktif pada perangkat ini!');
                }
                return true;
            }
            if (showFeedback && res && res.message) {
                alert(res.message);
            }
        } catch (err) {
            if (showFeedback) {
                alert('Gagal mengaktifkan Push Notification: ' + (err.message || err));
            }
        }
        return false;
    }

    // ── Floating Push Card Renderer ─────────────────────────────────────
    const PRIORITAS_BORDER = {
        info: 'border-sky-300 bg-white',
        success: 'border-emerald-300 bg-white',
        warning: 'border-amber-300 bg-amber-50/40',
        urgent: 'border-rose-400 bg-rose-50/40',
    };

    function getPushContainer() {
        let el = document.getElementById('bip-push-toast-stack');
        if (!el) {
            el = document.createElement('div');
            el.id = 'bip-push-toast-stack';
            el.className = PLATFORM === 'mobile'
                ? 'fixed top-4 left-3 right-3 z-[9998] flex flex-col gap-2.5 max-w-md mx-auto pointer-events-none'
                : 'fixed top-20 right-5 z-[9998] flex flex-col gap-2.5 w-full max-w-sm pointer-events-none';
            document.body.appendChild(el);
        }
        return el;
    }

    function showFloatingPushCard(item) {
        const stack = getPushContainer();
        if (stack.querySelector(`[data-push-id="${item.id}"]`)) {
            return;
        }

        // Bunyikan GrowNotif saat notifikasi masuk (termasuk saat tab di background/minimized)
        if (item.pakai_suara) {
            playNotifSound();
        }
        // Fallback Notification API bila tab di background & perangkat belum berlangganan Web Push
        if (!state.pushSubscribed) {
            if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
                const notifIcon = state.iconUrl;
                const notifBadge = state.badgeUrl;
                const notifTag = 'pusat-notif-' + item.id;
                try {
                    new Notification(item.judul, { body: item.pesan, icon: notifIcon, badge: notifBadge, tag: notifTag });
                } catch (e) {}
            }
        }

        const card = document.createElement('div');
        card.setAttribute('data-push-id', String(item.id));
        const themeCls = PRIORITAS_BORDER[item.prioritas] || PRIORITAS_BORDER.info;
        card.className = `pointer-events-auto rounded-2xl border-2 shadow-2xl p-4 transition-all duration-300 ${themeCls}`;
        card.innerHTML = `
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 p-1 flex items-center justify-center shrink-0 shadow-sm overflow-hidden">
                    <img src="${escapeHtml(state.iconUrl)}" alt="Logo" class="w-full h-full object-contain">
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="font-extrabold text-slate-900 text-xs sm:text-sm leading-snug">${escapeHtml(item.judul)}</h4>
                        <button type="button" class="bip-push-close text-slate-400 hover:text-slate-700 text-xs font-bold px-1 cursor-pointer">✕</button>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 whitespace-pre-line leading-relaxed">${escapeHtml(item.pesan)}</p>
                    <div class="mt-2.5 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-semibold text-slate-400">${escapeHtml(item.created_by_name)} &bull; ${escapeHtml(item.time_ago)}</span>
                        ${item.link_url ? `<a href="${escapeHtml(item.link_url)}" data-no-pjax="1" class="bip-push-link inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-[11px] font-bold shadow-xs">${escapeHtml(item.link_label || 'Buka Tautan')} ↗</a>` : ''}
                    </div>
                </div>
            </div>
        `;

        const closeBtn = card.querySelector('.bip-push-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                postJson('api/notifikasi/read', { notifikasi_id: item.id, platform: PLATFORM }).then(function (r) {
                    if (r && typeof r.unread_count === 'number') {
                        state.unreadCount = r.unread_count;
                        updateUnreadBadges();
                    }
                }).catch(function () {});
                card.remove();
            });
        }

        const linkEl = card.querySelector('.bip-push-link');
        if (linkEl) {
            linkEl.addEventListener('click', function (ev) {
                ev.preventDefault();
                card.remove();
                navigateFromNotification(item.link_url, item.id);
            });
        }

        stack.appendChild(card);
        setTimeout(function () {
            if (card.parentNode) {
                card.style.opacity = '0';
                card.style.transform = 'translateY(-8px)';
                setTimeout(function () { if (card.parentNode) card.remove(); }, 300);
            }
        }, 12000);
    }

    // ── Popup Awalan & Berulang Tiap N Menit ────────────────────────────
    function getPopupOpenedSessionKey(id) {
        return `bip_popup_opened_${PLATFORM}_${state.userId}_${id}`;
    }

    function getPopupLastClosedKey(id) {
        return `bip_popup_last_${PLATFORM}_${state.userId}_${id}`;
    }

    function checkPopupsSchedule(isInitialLoad) {
        if (!state.userId || !state.popupItems.length) return;

        const nowMs = Date.now();
        state.popupItems.forEach(function (item) {
            const idStr = String(item.id);
            const openedInSession = sessionStorage.getItem(getPopupOpenedSessionKey(idStr));
            const lastClosedRaw = localStorage.getItem(getPopupLastClosedKey(idStr));
            const intervalMs = Math.max(1, Number(item.popup_interval_menit || 5)) * 60 * 1000;

            let shouldShow = false;
            if (!openedInSession && isInitialLoad) {
                shouldShow = true;
            } else if (!openedInSession && !lastClosedRaw) {
                shouldShow = true;
            } else if (lastClosedRaw) {
                const elapsed = nowMs - Number(lastClosedRaw);
                if (elapsed >= intervalMs) {
                    shouldShow = true;
                }
            }

            if (shouldShow && state.activePopupId !== item.id && !state.popupQueue.some(q => q.id === item.id)) {
                state.popupQueue.push(item);
            }
        });

        drainPopupQueue();
    }

    function drainPopupQueue() {
        if (state.activePopupId !== null || !state.popupQueue.length) {
            return;
        }
        const nextItem = state.popupQueue.shift();
        if (nextItem) {
            renderPopupModal(nextItem);
        }
    }

    const POPUP_HEAD_STYLES = {
        info: 'from-primary-600 to-indigo-600',
        success: 'from-emerald-600 to-teal-600',
        warning: 'from-amber-500 to-orange-500',
        urgent: 'from-rose-600 to-red-600',
    };

    function renderPopupModal(item) {
        state.activePopupId = item.id;
        sessionStorage.setItem(getPopupOpenedSessionKey(item.id), '1');

        if (item.pakai_suara) {
            playNotifSound();
        }

        const existing = document.getElementById('bip-periodic-popup-modal');
        if (existing) existing.remove();

        const grad = POPUP_HEAD_STYLES[item.prioritas] || POPUP_HEAD_STYLES.info;
        const unitLabel = (!item.target_units || item.target_units === 'ALL') ? 'Semua Unit' : `Unit ${item.target_units}`;

        const modal = document.createElement('div');
        modal.id = 'bip-periodic-popup-modal';
        modal.className = 'fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-xs';
        modal.innerHTML = `
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden animate-[fadeIn_.2s_ease-out]">
                <div class="bg-gradient-to-r ${grad} px-6 py-4 text-white flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-white p-1 flex items-center justify-center shrink-0 shadow-sm overflow-hidden">
                            <img src="${escapeHtml(state.iconUrl)}" alt="Logo" class="w-full h-full object-contain">
                        </div>
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-bold uppercase tracking-wide mb-1">
                                Pemberitahuan Penting &bull; Tiap ${Number(item.popup_interval_menit || 5)} Menit
                            </span>
                            <h3 class="text-base sm:text-lg font-extrabold leading-snug">${escapeHtml(item.judul)}</h3>
                        </div>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-2xl border border-slate-200/80 max-h-60 overflow-y-auto">${escapeHtml(item.pesan)}</div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>Dari: <strong>${escapeHtml(item.created_by_name || 'Admin')}</strong></span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 font-semibold">${escapeHtml(unitLabel)}</span>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        ${item.link_url ? `<a href="${escapeHtml(item.link_url)}" data-no-pjax="1" id="bip-popup-link-btn" class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs sm:text-sm font-bold shadow-sm">${escapeHtml(item.link_label || 'Buka Tautan')} ↗</a>` : ''}
                        <button type="button" id="bip-popup-close-btn" class="flex-1 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs sm:text-sm font-bold cursor-pointer">
                            Tutup (${Number(item.popup_interval_menit || 5)} mnt lagi)
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        function closePopup(markReadFlag) {
            localStorage.setItem(getPopupLastClosedKey(item.id), String(Date.now()));
            if (markReadFlag) {
                postJson('api/notifikasi/read', { notifikasi_id: item.id, platform: PLATFORM }).then(function (r) {
                    if (r && typeof r.unread_count === 'number') {
                        state.unreadCount = r.unread_count;
                        updateUnreadBadges();
                    }
                }).catch(function () {});
            }
            modal.remove();
            state.activePopupId = null;
            drainPopupQueue();
        }

        const closeBtn = modal.querySelector('#bip-popup-close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                closePopup(true);
            });
        }

        const linkBtn = modal.querySelector('#bip-popup-link-btn');
        if (linkBtn) {
            linkBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                localStorage.setItem(getPopupLastClosedKey(item.id), String(Date.now()));
                modal.remove();
                state.activePopupId = null;
                navigateFromNotification(item.link_url, item.id);
            });
        }
    }

    async function navigateFromNotification(rawHref, notifId) {
        if (!rawHref) return;
        const menu = document.getElementById('notif-dropdown-menu');
        if (menu) menu.classList.add('hidden');

        if (notifId > 0) {
            state.mutationEpoch++;
            const matched = state.inboxItems.find(function (x) { return Number(x.id) === notifId; });
            if (matched && !matched.is_read) {
                matched.is_read = true;
                state.unreadCount = Math.max(0, state.unreadCount - 1);
                updateUnreadBadges();
            }
            const payloadStr = JSON.stringify({ notifikasi_id: notifId, platform: PLATFORM });
            const clickUrl = apiUrl('api/notifikasi/click');
            try {
                // Pastikan request tandai-dibaca selesai sebelum pindah halaman (maks tunggu 350ms agar tetap responsif)
                const reqPromise = fetch(clickUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: true,
                    cache: 'no-store',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: payloadStr
                }).catch(function () {});
                await Promise.race([reqPromise, new Promise(function (resolve) { setTimeout(resolve, 350); })]);
            } catch (e) {
                try {
                    if (navigator.sendBeacon) {
                        navigator.sendBeacon(clickUrl, new Blob([payloadStr], { type: 'application/json' }));
                    }
                } catch (e2) {}
            }
        }

        if (window.PortalRouter && typeof window.PortalRouter.invalidateCache === 'function') {
            window.PortalRouter.invalidateCache();
        }

        try {
            const target = new URL(rawHref, window.location.origin);
            const current = new URL(window.location.href);
            if (target.origin === current.origin && target.pathname === current.pathname && target.search === current.search) {
                if (target.hash) {
                    const hashEl = document.querySelector(target.hash);
                    if (hashEl) {
                        hashEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        return;
                    }
                }
                window.location.reload();
                return;
            }
            window.location.assign(target.href);
        } catch (e) {
            window.location.assign(rawHref);
        }
    }

    // ── Unread Badges & Topbar Bell Dropdown (Web) ──────────────────────
    function updateUnreadBadges() {
        const webBadge = document.getElementById('topbar-notif-badge');
        if (webBadge) {
            if (state.unreadCount > 0) {
                webBadge.textContent = state.unreadCount > 99 ? '99+' : String(state.unreadCount);
                webBadge.classList.remove('hidden');
            } else {
                webBadge.classList.add('hidden');
            }
        }

        const mobBadge = document.getElementById('mobile-bell-badge');
        if (mobBadge) {
            if (state.unreadCount > 0) {
                if (mobBadge.hasAttribute('data-count-badge')) {
                    mobBadge.textContent = state.unreadCount > 99 ? '99+' : String(state.unreadCount);
                }
                mobBadge.classList.remove('hidden');
            } else {
                mobBadge.classList.add('hidden');
            }
        }
    }

    function renderTopbarDropdown() {
        const menu = document.getElementById('notif-dropdown-menu');
        if (!menu) return;

        const listEl = menu.querySelector('#notif-dropdown-list');
        const pushCtaEl = menu.querySelector('#notif-dropdown-push-cta');
        const manageLink = menu.querySelector('#notif-dropdown-manage-link');

        if (manageLink) {
            manageLink.classList.toggle('hidden', !state.canManage);
            manageLink.setAttribute('href', state.manageUrl || apiUrl('pusat-notifikasi'));
        }

        if (pushCtaEl) {
            const canSupportPush = ('serviceWorker' in navigator) && ('PushManager' in window) && ('Notification' in window);
            pushCtaEl.classList.toggle('hidden', !canSupportPush || state.pushSubscribed);
        }

        if (!listEl) return;
        if (!state.inboxItems.length) {
            listEl.innerHTML = '<div class="p-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</div>';
            return;
        }

        listEl.innerHTML = state.inboxItems.slice(0, 20).map(function (it) {
            const unreadCls = it.is_read ? 'bg-white' : 'bg-primary-50/50';
            const badgeTipe = it.tipe === 'popup' ? '🪟 Popup' : '🔔 Notifikasi';
            const prioTone = it.prioritas === 'success'
                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70'
                : (it.prioritas === 'warning'
                    ? 'bg-amber-50 text-amber-800 border border-amber-200/70'
                    : (it.prioritas === 'urgent'
                        ? 'bg-rose-50 text-rose-700 border border-rose-200/70'
                        : 'bg-slate-100 text-slate-600'));
            return `
                <div class="bip-dd-item p-3 border-b border-slate-100 hover:bg-slate-50 transition-colors cursor-pointer ${unreadCls}" data-item-id="${it.id}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            ${!it.is_read ? '<span class="w-2 h-2 rounded-full bg-primary-600 shrink-0" title="Belum dibaca"></span>' : ''}
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded ${prioTone}">${badgeTipe}</span>
                        </div>
                        <span class="text-[10px] text-slate-400 shrink-0">${escapeHtml(it.time_ago)}</span>
                    </div>
                    <div class="font-bold text-xs text-slate-900 mt-1">${escapeHtml(it.judul)}</div>
                    <p class="text-[11px] text-slate-600 mt-0.5 whitespace-pre-line line-clamp-3">${escapeHtml(it.pesan)}</p>
                    <div class="mt-1.5 flex items-center justify-between gap-2">
                        <span class="text-[10px] text-slate-400 truncate">${escapeHtml(it.created_by_name || 'Sistem')}</span>
                        <div class="flex items-center gap-2 shrink-0">
                            ${!it.is_read ? `<button type="button" data-mark-one-id="${it.id}" class="bip-dd-mark-one text-[10px] font-bold text-emerald-600 hover:text-emerald-700 hover:underline cursor-pointer">✓ Dibaca</button>` : ''}
                            ${it.link_url ? `<a href="${escapeHtml(it.link_url)}" data-no-pjax="1" data-click-id="${it.id}" class="bip-dd-link inline-block text-[11px] font-bold text-primary-600 hover:underline shrink-0">${escapeHtml(it.link_label || 'Buka Tautan')} ↗</a>` : ''}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        listEl.querySelectorAll('.bip-dd-mark-one').forEach(function (btnEl) {
            btnEl.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                const nid = Number(btnEl.getAttribute('data-mark-one-id') || 0);
                if (nid > 0) {
                    markOneRead(nid);
                }
            });
        });

        listEl.querySelectorAll('.bip-dd-item').forEach(function (cardEl) {
            cardEl.addEventListener('click', function (ev) {
                if (ev.target && (ev.target.closest('.bip-dd-link') || ev.target.closest('.bip-dd-mark-one'))) return;
                const nid = Number(cardEl.getAttribute('data-item-id') || 0);
                if (nid > 0) {
                    const matched = state.inboxItems.find(function (x) { return Number(x.id) === nid; });
                    if (matched && matched.link_url) {
                        navigateFromNotification(matched.link_url, nid);
                        return;
                    }
                    if (matched && !matched.is_read) {
                        markOneRead(nid);
                    }
                }
            });
        });

        listEl.querySelectorAll('.bip-dd-link').forEach(function (a) {
            a.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                const nid = Number(a.getAttribute('data-click-id') || 0);
                const href = a.getAttribute('href') || '';
                if (href) {
                    navigateFromNotification(href, nid);
                }
            });
        });
    }

    function bindTopbarBell() {
        const container = document.getElementById('notif-dropdown-container');
        const btn = document.getElementById('btn-notifications');
        const menu = document.getElementById('notif-dropdown-menu');
        if (!btn || !menu) return;

        if (!btn.dataset.notifBound) {
            btn.dataset.notifBound = '1';
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                menu.classList.toggle('hidden');
                if (!menu.classList.contains('hidden')) {
                    renderTopbarDropdown();
                    fetchFeed();
                }
            });
        }

        const markAllBtn = menu.querySelector('#notif-dropdown-mark-all');
        if (markAllBtn && !markAllBtn.dataset.notifBound) {
            markAllBtn.dataset.notifBound = '1';
            markAllBtn.addEventListener('click', function () {
                markAllRead();
            });
        }

        const enableBtn = menu.querySelector('#notif-dropdown-enable-push');
        if (enableBtn && !enableBtn.dataset.notifBound) {
            enableBtn.dataset.notifBound = '1';
            enableBtn.addEventListener('click', function () {
                enableBrowserPush(true);
            });
        }

        if (!window.__BipNotifDocClickBound) {
            window.__BipNotifDocClickBound = true;
            document.addEventListener('click', function (e) {
                const cont = document.getElementById('notif-dropdown-container');
                const m = document.getElementById('notif-dropdown-menu');
                if (cont && m && !cont.contains(e.target)) {
                    m.classList.add('hidden');
                }
            });
        }
    }

    async function markOneRead(nid) {
        const idNum = Number(nid || 0);
        if (idNum <= 0) return { success: false };
        const myEpoch = ++state.mutationEpoch;
        const matched = state.inboxItems.find(function (x) { return Number(x.id) === idNum; });
        if (matched && !matched.is_read) {
            matched.is_read = true;
            state.unreadCount = Math.max(0, state.unreadCount - 1);
            updateUnreadBadges();
            renderTopbarDropdown();
        }
        try {
            const res = await postJson('api/notifikasi/read', { notifikasi_id: idNum, platform: PLATFORM });
            if (res && res.success && myEpoch === state.mutationEpoch) {
                if (typeof res.unread_count === 'number') {
                    state.unreadCount = res.unread_count;
                }
                if (Array.isArray(res.inbox_items)) {
                    state.inboxItems = res.inbox_items;
                }
                updateUnreadBadges();
                renderTopbarDropdown();
            }
            return res;
        } catch (e) {
            return { success: false };
        }
    }

    async function markAllRead() {
        const myEpoch = ++state.mutationEpoch;
        const markAllBtn = document.getElementById('notif-dropdown-mark-all');
        const prevBtnText = markAllBtn ? markAllBtn.textContent : '';
        if (markAllBtn) {
            markAllBtn.disabled = true;
            markAllBtn.textContent = 'Menyimpan...';
        }
        // Optimistic update langsung hilangkan badge lonceng
        state.unreadCount = 0;
        state.inboxItems = state.inboxItems.map(function (it) {
            return Object.assign({}, it, { is_read: true });
        });
        updateUnreadBadges();
        renderTopbarDropdown();

        try {
            const res = await postJson('api/notifikasi/read', { all: 1, platform: PLATFORM });
            if (res && res.success && myEpoch === state.mutationEpoch) {
                state.unreadCount = typeof res.unread_count === 'number' ? res.unread_count : 0;
                if (Array.isArray(res.inbox_items)) {
                    state.inboxItems = res.inbox_items;
                }
                updateUnreadBadges();
                renderTopbarDropdown();
            }
            return res;
        } catch (e) {
            return { success: false };
        } finally {
            if (markAllBtn) {
                markAllBtn.disabled = false;
                markAllBtn.textContent = prevBtnText || 'Tandai Semua Dibaca';
            }
        }
    }

    function maybeShowPushOptInBanner() {
        if (!state.userId || state.pushSubscribed) return;
        if (document.getElementById('bip-push-optin-banner')) return;

        const isIosMobile = PLATFORM === 'mobile' && /iphone|ipad|ipod/i.test(navigator.userAgent || '');
        const isStandalone = Boolean(
            ('standalone' in window.navigator && window.navigator.standalone) ||
            (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
        );
        const dismissKey = `bip_push_optin_dismiss_${state.userId}`;
        try {
            const lastDismiss = Number(localStorage.getItem(dismissKey) || 0);
            if (lastDismiss && (Date.now() - lastDismiss) < 86400000) {
                return;
            }
        } catch (e) {}

        if (isIosMobile && !isStandalone) {
            const iosBanner = document.createElement('div');
            iosBanner.id = 'bip-push-optin-banner';
            iosBanner.className = 'fixed bottom-20 left-3 right-3 z-[9990] max-w-md mx-auto bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 p-3.5 flex items-center justify-between gap-3';
            iosBanner.innerHTML = `
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold text-white">Pasang ke Layar Utama iPhone</div>
                    <p class="text-[11px] text-slate-300 mt-0.5 leading-snug">Pasang ke Layar Utama iPhone: ketuk Share &rarr; Tambah ke Layar Utama agar notifikasi bisa berbunyi saat aplikasi ditutup.</p>
                </div>
                <button type="button" id="bip-optin-dismiss" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-[11px] font-bold text-slate-300 cursor-pointer shrink-0">
                    Mengerti
                </button>
            `;
            document.body.appendChild(iosBanner);
            const dismissIosBtn = iosBanner.querySelector('#bip-optin-dismiss');
            if (dismissIosBtn) {
                dismissIosBtn.addEventListener('click', function () {
                    try { localStorage.setItem(dismissKey, String(Date.now())); } catch (e) {}
                    iosBanner.remove();
                });
            }
            return;
        }

        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
        if (Notification.permission !== 'default') return;

        const banner = document.createElement('div');
        banner.id = 'bip-push-optin-banner';
        banner.className = PLATFORM === 'mobile'
            ? 'fixed bottom-20 left-3 right-3 z-[9990] max-w-md mx-auto bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 p-3.5 flex items-center justify-between gap-3'
            : 'fixed bottom-5 right-5 z-[9990] max-w-sm bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 p-4 flex items-center justify-between gap-3';
        banner.innerHTML = `
            <div class="min-w-0 flex-1">
                <div class="text-xs font-extrabold text-white">Aktifkan Push Notifikasi?</div>
                <p class="text-[11px] text-slate-300 mt-0.5 leading-snug">Agar pengumuman &amp; pesan penting berbunyi otomatis di perangkat ini.</p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="bip-optin-dismiss" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-[11px] font-bold text-slate-300 cursor-pointer">
                    Nanti
                </button>
                <button type="button" id="bip-optin-allow" class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-[11px] font-extrabold text-white cursor-pointer">
                    🔔 Aktifkan
                </button>
            </div>
        `;
        document.body.appendChild(banner);

        const dismissBtn = banner.querySelector('#bip-optin-dismiss');
        if (dismissBtn) {
            dismissBtn.addEventListener('click', function () {
                try { localStorage.setItem(dismissKey, String(Date.now())); } catch (e) {}
                banner.remove();
            });
        }
        const allowBtn = banner.querySelector('#bip-optin-allow');
        if (allowBtn) {
            allowBtn.addEventListener('click', function () {
                enableBrowserPush(true);
            });
        }
    }

    // ── Baca catatan push yang sudah diterima Service Worker (IndexedDB) ─────
    function readSwDeliveredKeys() {
        return new Promise(function (resolve) {
            if (typeof indexedDB === 'undefined') {
                resolve({});
                return;
            }
            try {
                const req = indexedDB.open('bip_push_delivery_db', 1);
                req.onupgradeneeded = function (e) {
                    const db = e.target.result;
                    if (!db.objectStoreNames.contains('delivered')) {
                        db.createObjectStore('delivered', { keyPath: 'key' });
                    }
                };
                req.onsuccess = function (e) {
                    try {
                        const db = e.target.result;
                        if (!db.objectStoreNames.contains('delivered')) {
                            db.close();
                            resolve({});
                            return;
                        }
                        const tx = db.transaction('delivered', 'readonly');
                        const getAllReq = tx.objectStore('delivered').getAll();
                        getAllReq.onsuccess = function () {
                            const map = {};
                            (getAllReq.result || []).forEach(function (entry) {
                                if (entry && entry.key) {
                                    map[String(entry.key)] = true;
                                }
                            });
                            db.close();
                            resolve(map);
                        };
                        getAllReq.onerror = function () { db.close(); resolve({}); };
                    } catch (err) {
                        resolve({});
                    }
                };
                req.onerror = function () { resolve({}); };
            } catch (err) {
                resolve({});
            }
        });
    }

    // ── Polling Feed Engine (Hemat bandwidth & CPU untuk banyak pengguna bersamaan) ──
    let firstFetchDone = false;
    let feedInFlight = false;
    let lastFeedAt = 0;
    async function fetchFeed(force) {
        if (!force && document.hidden) return;
        if (feedInFlight) return;
        feedInFlight = true;
        const fetchEpoch = state.mutationEpoch;
        try {
            const res = await fetch(apiUrl(`api/notifikasi/feed?platform=${encodeURIComponent(PLATFORM)}&_=${Date.now()}`), {
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || !data.success) return;
            lastFeedAt = Date.now();
            // Abaikan hasil polling lama jika user baru saja klik Tandai Dibaca saat polling sedang berlangsung
            if (fetchEpoch !== state.mutationEpoch) return;

            state.userId = Number(data.user_id || 0);
            state.vapidPublicKey = data.vapid_public_key || '';
            state.pushSubscribed = Boolean(data.push_subscribed);
            state.canManage = Boolean(data.can_manage);
            if (data.manage_url) state.manageUrl = data.manage_url;
            if (data.icon_path) state.iconUrl = apiUrl(data.icon_path);
            if (data.badge_path) state.badgeUrl = apiUrl(data.badge_path);

            state.inboxItems = Array.isArray(data.inbox_items) ? data.inbox_items : [];
            state.popupItems = Array.isArray(data.popup_items) ? data.popup_items : [];
            state.unreadCount = Number(data.unread_count || 0);

            updateUnreadBadges();
            renderTopbarDropdown();

            // Tampilkan push baru hanya jika benar-benar baru dan belum pernah dikirim ke SW
            const [seenMap, swDelivered] = [getSeenPushMap(), await readSwDeliveredKeys()];
            const pushItems = Array.isArray(data.push_items) ? data.push_items : [];
            pushItems.forEach(function (it) {
                const seenKey = String(it.id) + '_' + String(it.sent_at || '');
                const ageSec = Number(it.age_seconds || 0);
                const deliveredBySw = Boolean(swDelivered[seenKey]);
                const isStaleOnOpen = (!firstFetchDone || state.pushSubscribed) && ageSec > 45;
                if (!it.is_read && !seenMap[seenKey]) {
                    markPushSeenLocal(seenKey);
                    if (!deliveredBySw && !isStaleOnOpen) {
                        showFloatingPushCard(it);
                    }
                }
            });

            // Cek jadwal popup (awalan saat load + setiap N menit)
            checkPopupsSchedule(!firstFetchDone);
            firstFetchDone = true;

            // Verifikasi langganan Web Push KHUSUS PERANGKAT INI (bukan hanya status global akun dari perangkat lain)
            if (!state.autoSubTried) {
                state.autoSubTried = true;
                syncLocalDevicePushStatus();
            }
        } catch (e) {
        } finally {
            feedInFlight = false;
        }
    }

    async function syncLocalDevicePushStatus() {
        try {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                maybeShowPushOptInBanner();
                return;
            }

            const reg = await ensureSwRegistration();
            let localSub = (reg && reg.pushManager) ? await reg.pushManager.getSubscription() : null;

            if (localSub && state.vapidPublicKey && !isVapidKeyMatching(localSub, state.vapidPublicKey)) {
                try { await localSub.unsubscribe(); } catch (e) {}
                localSub = null;
            }

            if (!localSub) {
                // Perangkat ini belum terdaftar Web Push (atau VAPID key berubah)
                state.pushSubscribed = false;
                renderTopbarDropdown();
                if (Notification.permission === 'granted' && state.vapidPublicKey) {
                    await enableBrowserPush(false);
                } else {
                    maybeShowPushOptInBanner();
                }
                return;
            }

            // Perangkat ini sudah punya local subscription -> pastikan tersinkron tiap sesi browser/PWA ke user login saat ini
            const subJson = localSub.toJSON();
            const syncKey = `bip_push_synced_sess_${PLATFORM}_${state.userId}`;
            let needSync = !state.pushSubscribed;
            try {
                const syncedEp = sessionStorage.getItem(syncKey);
                if (!syncedEp || syncedEp !== subJson.endpoint) {
                    needSync = true;
                }
            } catch (e) {
                needSync = true;
            }

            if (needSync && subJson && subJson.endpoint) {
                const res = await postJson('api/notifikasi/push/subscribe', subJson);
                if (res && res.success) {
                    state.pushSubscribed = true;
                    try {
                        sessionStorage.setItem(syncKey, subJson.endpoint);
                    } catch (e) {}
                }
            } else {
                state.pushSubscribed = true;
            }
            renderTopbarDropdown();
        } catch (e) {
            maybeShowPushOptInBanner();
        }
    }

    window.BipNotifCenter = {
        fetchFeed: fetchFeed,
        enableBrowserPush: enableBrowserPush,
        ensureSwRegistration: ensureSwRegistration,
        isVapidKeyMatching: isVapidKeyMatching,
        markAllRead: markAllRead,
        playNotifSound: playNotifSound,
        markClick: function (id) {
            return postJson('api/notifikasi/click', { notifikasi_id: id, platform: PLATFORM });
        },
        markRead: function (id) {
            return markOneRead(id);
        },
        rebindTopbar: bindTopbarBell,
    };

    function handleIncomingSwPush(data) {
        if (!data || data.type !== 'BIP_PUSH_RECEIVED') return;
        if (data.seen_key && state.userId) {
            markPushSeenLocal(data.seen_key);
        }
        // Mainkan GrowOneNotif jika halaman aktif, atau jika di background dengan AudioContext yang sudah running (desktop/Android).
        // Pada iOS saat background, AudioContext disuspend oleh OS sehingga tidak boleh mengantrekan bunyi tunda.
        if (data.pakai_suara !== false) {
            const canPlayInBg = Boolean(GrowOneNotif.ctx && GrowOneNotif.ctx.state === 'running');
            if (!document.hidden || canPlayInBg) {
                playNotifSound();
            }
        }
        fetchFeed(true);
    }

    function init() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', function (ev) {
                handleIncomingSwPush(ev && ev.data);
            });
        }
        if (typeof BroadcastChannel !== 'undefined') {
            try {
                const pushBc = new BroadcastChannel('bip_notif_push');
                pushBc.onmessage = function (ev) {
                    handleIncomingSwPush(ev && ev.data);
                };
            } catch (e) {}
        }
        bindTopbarBell();
        // Tunda fetch notifikasi pertama 1.5 detik agar render halaman & aset utama tidak berebut bandwidth
        setTimeout(function () { fetchFeed(false); }, 1500);
        // Polling adaptif: tetap jalan ringan (60 detik) di background tab jika Web Push belum aktif agar suara tetap bunyi
        setInterval(function () {
            if (document.hidden && state.pushSubscribed) return;
            const minGap = document.hidden ? 60000 : (state.pushSubscribed ? 58000 : 42000);
            if (Date.now() - lastFeedAt >= minGap) {
                fetchFeed(true);
            }
        }, 15000);
        setInterval(function () {
            if (!document.hidden) checkPopupsSchedule(false);
        }, 30000);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible' && (Date.now() - lastFeedAt) > 20000) {
                fetchFeed(true);
            }
        });
        if (window.jQuery) {
            window.jQuery(document).on('portal:pjax:complete', function () {
                bindTopbarBell();
                updateUnreadBadges();
                renderTopbarDropdown();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
