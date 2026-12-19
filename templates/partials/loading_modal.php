<!-- Global Loading Modal Indicator (Lightweight GPU-friendly, zero backdrop-blur jank) -->
<div id="global-loading-modal" 
     class="fixed inset-0 z-[999999] flex items-center justify-center bg-slate-950/35 transition-opacity duration-150 opacity-0 pointer-events-none cursor-pointer"
     role="status" 
     aria-live="polite" 
     aria-hidden="true"
     title="Klik di luar untuk menutup loading jika macet">
    
    <div class="loading-modal-card relative w-[90%] max-w-[330px] bg-white rounded-[24px] p-6 text-center shadow-2xl shadow-slate-950/20 border border-slate-100 transform scale-95 transition-transform duration-150 cursor-default" onclick="event.stopPropagation();">
        
        <!-- Subtle Cancel/Close Button -->
        <button type="button" 
                id="global-loading-cancel-btn" 
                onclick="window.LoadingModal && window.LoadingModal.hide()" 
                class="absolute top-3.5 right-3.5 p-1.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition-colors cursor-pointer" 
                title="Batal / Tutup Loading (Esc)">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <!-- Clean Lightweight Spinner (Paused when hidden -> 0% idle GPU usage) -->
        <div class="relative w-14 h-14 mx-auto mb-3.5 flex items-center justify-center">
            <div class="loading-modal-spinner w-14 h-14 rounded-full border-4 border-slate-100 border-t-primary-600 border-r-indigo-500 animate-spin"></div>
            
            <!-- Center Brand Icon -->
            <div class="absolute inset-0 flex items-center justify-center">
                <div class="w-7 h-7 rounded-full bg-white flex items-center justify-center text-primary-600 overflow-hidden">
                    <?php if (defined('SYS_APP_FAVICON') && SYS_APP_FAVICON): ?>
                        <img src="<?= url(ltrim(SYS_APP_FAVICON, '/')) ?>" alt="Loading" loading="lazy" decoding="async" class="w-5 h-5 object-contain">
                    <?php else: ?>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Text Section -->
        <h3 id="global-loading-title" class="text-base font-extrabold text-slate-800 tracking-tight">
            Memuat Data...
        </h3>
        <p id="global-loading-sub" class="text-xs text-slate-500 mt-1 font-medium leading-relaxed">
            Mohon tunggu sebentar, sistem sedang memproses...
        </p>

        <!-- Shimmering Animated Progress Bar -->
        <div class="mt-4 w-full h-1.5 bg-slate-100 rounded-full overflow-hidden relative">
            <div class="loading-shimmer-bar h-full bg-gradient-to-r from-primary-600 via-indigo-500 to-sky-400 rounded-full"></div>
        </div>

        <!-- Helper hint -->
        <p class="text-[10px] text-slate-400 mt-3 font-normal">
            Tekan <kbd class="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[9px] text-slate-600 font-mono">Esc</kbd> atau klik di luar untuk membatalkan
        </p>

    </div>
</div>

<style>
/* Pastikan SweetAlert2 SELALU berada di layer paling atas melebihi loading modal & backdrop apapun */
.swal2-container {
    z-index: 100000000 !important;
}
#global-loading-modal {
    visibility: hidden;
    contain: layout style paint;
}
#global-loading-modal.is-active {
    visibility: visible;
    opacity: 1 !important;
    pointer-events: auto !important;
}
#global-loading-modal:not(.is-active) .loading-modal-spinner,
#global-loading-modal:not(.is-active) .loading-shimmer-bar {
    animation: none !important;
}
#global-loading-modal.is-active .loading-modal-card {
    transform: scale(1) !important;
}
.loading-shimmer-bar {
    width: 50%;
    animation: loadingBarMove 1.4s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}
@keyframes loadingBarMove {
    0% {
        transform: translateX(-100%);
    }
    50% {
        transform: translateX(100%);
    }
    100% {
        transform: translateX(250%);
    }
}
</style>

<script>
(function() {
    'use strict';

    var modal = document.getElementById('global-loading-modal');
    var titleEl = document.getElementById('global-loading-title');
    var subEl = document.getElementById('global-loading-sub');
    var autoHideTimer = null;

    /**
     * Helper deteksi URL unduhan berkas (Download / Export / PDF / Excel / CSV / Cetak file)
     */
    function isDownloadTarget(el, urlStr) {
        if (el && (el.hasAttribute('download') || el.getAttribute('data-download') === 'true')) {
            return true;
        }
        if (!urlStr) return false;
        var lower = String(urlStr).toLowerCase();
        return lower.includes('/download') ||
               lower.includes('download=') ||
               lower.includes('/export') ||
               lower.includes('export=') ||
               lower.includes('export-') ||
               lower.includes('cetak-') ||
               lower.includes('/cetak') ||
               lower.includes('download-contoh') ||
               lower.includes('unduh') ||
               lower.endsWith('.csv') || lower.includes('.csv?') ||
               lower.endsWith('.xlsx') || lower.includes('.xlsx?') ||
               lower.endsWith('.xls') || lower.includes('.xls?') ||
               lower.endsWith('.pdf') || lower.includes('.pdf?') ||
               lower.endsWith('.zip') || lower.includes('.zip?');
    }

    var LoadingModal = {
        show: function(title, sub, customTimeoutMs) {
            // Jika ada modal konfirmasi SweetAlert2 aktif dan bukan state loading, jangan tumpuk/tutupi
            if (window.Swal && typeof Swal.isVisible === 'function' && Swal.isVisible()) {
                var swalPopup = Swal.getPopup ? Swal.getPopup() : null;
                var isSwalLoading = swalPopup && (swalPopup.classList.contains('swal2-loading') || swalPopup.querySelector('.swal2-loading'));
                if (!isSwalLoading) {
                    return;
                }
            }

            if (!modal) modal = document.getElementById('global-loading-modal');
            if (!titleEl) titleEl = document.getElementById('global-loading-title');
            if (!subEl) subEl = document.getElementById('global-loading-sub');
            if (!modal) return;

            if (title && titleEl) titleEl.textContent = title;
            else if (titleEl) titleEl.textContent = 'Memuat Data...';

            if (sub && subEl) subEl.textContent = sub;
            else if (subEl) subEl.textContent = 'Mohon tunggu sebentar, sistem sedang memproses...';

            modal.classList.add('is-active');
            modal.setAttribute('aria-hidden', 'false');

            // Safety timeout: auto-hide jika respon macet atau selesai di background (default 8s, download 2s)
            if (autoHideTimer) clearTimeout(autoHideTimer);
            var timeoutDuration = customTimeoutMs && customTimeoutMs > 0 ? customTimeoutMs : 8000;
            autoHideTimer = setTimeout(function() {
                LoadingModal.hide();
            }, timeoutDuration);
        },

        showDownload: function(title, sub) {
            LoadingModal.show(
                title || 'Menyiapkan Berkas Unduhan...',
                sub || 'File sedang diunduh, mohon tunggu sebentar...',
                2000 // Otomatis hilang dalam 2 detik agar tidak macet di layar
            );
        },

        hide: function() {
            if (!modal) modal = document.getElementById('global-loading-modal');
            if (!modal) return;

            modal.classList.remove('is-active');
            modal.setAttribute('aria-hidden', 'true');
            if (autoHideTimer) {
                clearTimeout(autoHideTimer);
                autoHideTimer = null;
            }
        }
    };

    // Expose globally
    window.LoadingModal = LoadingModal;
    window.showLoading = LoadingModal.show;
    window.hideLoading = LoadingModal.hide;

    // 1. Sembunyikan saat halaman dimuat atau browser cache ditampilkan
    window.addEventListener('pageshow', function() {
        LoadingModal.hide();
    });

    document.addEventListener('DOMContentLoaded', function() {
        LoadingModal.hide();
    });

    // 2. Tombol ESC untuk menutup loading kapan saja jika macet
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            LoadingModal.hide();
        }
    });

    // 3. Klik di luar kartu modal (Backdrop) langsung menutup loading modal
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                LoadingModal.hide();
            }
        });
    }

    // 4. DETEKSI BATAL / CANCEL GLOBAL:
    // Jika user mengklik tombol Batal / Cancel / Tutup / Close di modal manapun, selalu sembunyikan loading!
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('button, a, [role="button"], input[type="button"], input[type="reset"]');
        if (!btn) return;

        var txt = (btn.textContent || btn.value || '').trim().toLowerCase();
        var cls = (btn.className || '').toLowerCase();
        var id = (btn.id || '').toLowerCase();

        var isCancelAction = txt === 'batal' || txt === 'cancel' || txt === 'tutup' || txt === 'kembali' ||
            txt.includes('batal') || txt.includes('cancel') ||
            btn.hasAttribute('data-modal-close') || btn.hasAttribute('data-dismiss') ||
            cls.includes('modal-close') || cls.includes('btn-batal') || cls.includes('btn-cancel') ||
            id.includes('batal') || id.includes('cancel') || id.includes('close');

        if (isCancelAction) {
            LoadingModal.hide();
        }
    }, true);

    // 5. INTERCEPTOR SWEETALERT2:
    // Saat dialog konfirmasi ditutup / dibatalkan / di-dismiss, otomatis sembunyikan loading
    function hookSweetAlert() {
        if (window.Swal && !window.Swal._loadingHooked) {
            window.Swal._loadingHooked = true;
            var origFire = window.Swal.fire;
            window.Swal.fire = function() {
                // Jangan tumpuk loading modal di bawah dialog konfirmasi baru
                LoadingModal.hide();
                var promise = origFire.apply(this, arguments);
                if (promise && typeof promise.then === 'function') {
                    promise.then(function(result) {
                        // Jika user klik Batal, klik di luar, atau tekan ESC
                        if (result && !result.isConfirmed) {
                            LoadingModal.hide();
                        }
                    }).catch(function() {
                        LoadingModal.hide();
                    });
                }
                return promise;
            };
            Object.assign(window.Swal.fire, origFire);
        }
    }
    hookSweetAlert();
    document.addEventListener('DOMContentLoaded', hookSweetAlert);

    // 6. DETEKSI FORM SUBMISSION:
    // Menggunakan bubble phase agar validasi form (preventDefault) dapat membatalkan loading
    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || form.nodeName !== 'FORM') return;

        // Jika event submit sudah di-cancel / preventDefault oleh validator JS
        if (e.defaultPrevented) {
            LoadingModal.hide();
            return;
        }

        // Lewati form tab baru
        if (form.getAttribute('target') === '_blank') return;
        // Lewati form yang ditandai data-no-loading
        if (form.hasAttribute('data-no-loading') || form.closest('[data-no-loading]')) return;
        // Lewati form yang ditandai data-confirm (validasi/konfirmasi kustom asinkron)
        if (form.hasAttribute('data-confirm')) return;

        var action = form.getAttribute('action') || window.location.href;
        var method = String(form.getAttribute('method') || 'GET').toUpperCase();
        var text = form.getAttribute('data-loading-text');
        var sub = form.getAttribute('data-loading-sub');

        // Jika form ditujukan untuk download/export (misal: POST export)
        if (isDownloadTarget(form, action)) {
            LoadingModal.showDownload(
                text || 'Menyiapkan Berkas Unduhan...',
                sub || 'File sedang diproses dan akan segera terunduh...'
            );
            return;
        }

        // POST non-download (Simpan / Update / Hapus): HANYA gunakan loading tombol (ButtonLoader), JANGAN tampilkan LoadingModal global!
        if (method === 'POST') {
            if (window.PortalRouter && typeof window.PortalRouter.isEligibleForm === 'function' && window.PortalRouter.isEligibleForm(form)) {
                return;
            }
            var submitBtn = (window.ButtonLoader && typeof window.ButtonLoader.resolveFormButton === 'function')
                ? window.ButtonLoader.resolveFormButton(form, e.submitter)
                : (e.submitter
                    || form._pjaxTriggerBtn
                    || form.querySelector('button[type="submit"], input[type="submit"], button:not([type="button"]):not([type="reset"])'));
            if (submitBtn && window.ButtonLoader) {
                window.ButtonLoader.start(submitBtn, text, action);
            }
            LoadingModal.hide();
            return;
        }

        // Form GET filter/search: jika ditangani PortalRouter, PortalRouter.submitForm sudah memunculkan LoadingModal
        if (window.PortalRouter && typeof window.PortalRouter.isEligibleForm === 'function' && window.PortalRouter.isEligibleForm(form)) {
            return;
        }

        // Tunda 35ms untuk memastikan tidak ada handler JS yang memanggil preventDefault() (misal validasi AJAX)
        setTimeout(function() {
            if (e.defaultPrevented) {
                LoadingModal.hide();
                return;
            }

            if (!text) {
                text = 'Memuat Data...';
                sub = 'Sedang memfilter data yang dipilih...';
            }

            LoadingModal.show(text, sub);
        }, 35);
    }, false);

    // 7. DETEKSI LINK CLICKS (Pagination, filters, navigasi internal, unduhan):
    document.addEventListener('click', function(e) {
        var link = e.target.closest('a');
        if (!link) return;

        var href = link.getAttribute('href');
        if (!href) return;

        // Lewati tautan non-navigasi
        if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('tel:') || href.startsWith('mailto:')) return;
        if (link.getAttribute('target') === '_blank') return;
        if (link.hasAttribute('data-no-loading') || link.closest('[data-no-loading]')) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.which === 2) return;

        try {
            var url = new URL(link.href, window.location.origin);
            if (url.origin !== window.location.origin) return;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        } catch(err) {
            return;
        }

        // JIKA TAUTAN MERUPAKAN UNDUHAN / EXPORT:
        // Gunakan showDownload() dengan batas waktu 2 detik sehingga loading tidak macet di layar!
        if (isDownloadTarget(link, href) || isDownloadTarget(link, link.href)) {
            var dlText = link.getAttribute('data-loading-text') || 'Menyiapkan Unduhan...';
            var dlSub = link.getAttribute('data-loading-sub') || 'Berkas sedang diunduh, mohon tunggu sebentar...';
            LoadingModal.showDownload(dlText, dlSub);

            // Saat jendela kembali mendapatkan fokus (misal dialog simpan berkas selesai), pastikan loading hilang
            window.addEventListener('focus', function onFocusOnce() {
                window.removeEventListener('focus', onFocusOnce);
                setTimeout(function() { LoadingModal.hide(); }, 300);
            });
            return;
        }

        // JIKA TAUTAN DITANGANI OLEH PORTAL PJAX ROUTER: cukup slim bar atas, tidak perlu modal blokir
        if (window.PortalRouter && typeof window.PortalRouter.isEligibleLink === 'function' && window.PortalRouter.isEligibleLink(link)) {
            return;
        }

        // UNTUK NAVIGASI BIASA:
        // Tunda 35ms untuk memastikan event tidak di-cancel (preventDefault) oleh modal atau dialog JS
        setTimeout(function() {
            if (e.defaultPrevented) {
                LoadingModal.hide();
                return;
            }

            var text = link.getAttribute('data-loading-text') || 'Memuat Halaman...';
            var sub = link.getAttribute('data-loading-sub') || 'Sedang mengambil data, mohon tunggu sebentar...';

            if (link.href.includes('filter') || link.href.includes('jenjang=') || link.href.includes('kelas=') || link.href.includes('page=')) {
                text = 'Memuat Data...';
                sub = 'Sedang memfilter data yang dipilih...';
            }

            LoadingModal.show(text, sub);
        }, 35);
    }, false);

    // 8. Auto-hide saat tab/jendela kembali aktif
    window.addEventListener('focus', function() {
        if (autoHideTimer) {
            // Jika loading sudah berjalan lebih dari 2 detik saat fokus kembali, sembunyikan
            setTimeout(function() { LoadingModal.hide(); }, 800);
        }
    });

    // 9. jQuery AJAX & Fetch Hook:
    // - Mutasi (POST/PUT/PATCH/DELETE = Simpan/Update/Hapus): HANYA pakai ButtonLoader (tombol loading), TIDAK PERNAH munculkan LoadingModal global.
    // - GET AJAX/Fetch kecil: tidak otomatis memunculkan LoadingModal (mencegah loading muncul sedikit-sedikit), kecuali diminta eksplisit via { showLoadingModal: true }.
    function getRecentActiveActionBtn() {
        var btn = window.__lastActionBtn;
        var age = Date.now() - (window.__lastActionBtnAt || 0);
        if (!btn || !document.body.contains(btn)) return null;
        if (age < 0 || age > 15000) return null;
        return btn;
    }

    function isBackgroundPollingUrl(urlStr) {
        var u = String(urlStr || '').toLowerCase();
        if (!u) return true;
        return u.includes('status-ajax') ||
               u.includes('/api/status') ||
               u.includes('/api/qr') ||
               u.includes('wa-gateway/status') ||
               u.includes('wa-gateway/qr') ||
               u.includes('pusat-notifikasi') ||
               u.includes('/notifikasi') ||
               u.includes('notif/feed') ||
               u.includes('notif/poll') ||
               u.includes('unread') ||
               u.includes('?ping') ||
               u.includes('&ping') ||
               u.includes('heartbeat') ||
               u.includes('sw.js') ||
               u.includes('manifest');
    }

    var activeDataLoadCount = 0;
    var delayedModalTimer = null;
    function beginDataLoadModal(title, sub, delayMs) {
        activeDataLoadCount++;
        if (activeDataLoadCount === 1) {
            if (delayedModalTimer) clearTimeout(delayedModalTimer);
            var wait = typeof delayMs === 'number' ? delayMs : 110;
            if (wait <= 0) {
                LoadingModal.show(title || 'Memuat Data...', sub || 'Sedang mengambil data, mohon tunggu sebentar...');
            } else {
                // Tunda sebentar agar request lokal instan (<110ms) tidak kedip; jika benar-benar tarik data server, langsung tampil mulus
                delayedModalTimer = setTimeout(function() {
                    delayedModalTimer = null;
                    if (activeDataLoadCount > 0) {
                        LoadingModal.show(title || 'Memuat Data...', sub || 'Sedang mengambil data, mohon tunggu sebentar...');
                    }
                }, wait);
            }
        }
    }
    function endDataLoadModal() {
        activeDataLoadCount = Math.max(0, activeDataLoadCount - 1);
        if (activeDataLoadCount === 0) {
            if (delayedModalTimer) {
                clearTimeout(delayedModalTimer);
                delayedModalTimer = null;
            }
            LoadingModal.hide();
        }
    }

    if (window.jQuery) {
        $(document).ajaxSend(function(_e, xhr, settings) {
            if (window.__silentAjax || window.__portalPjaxHydrating || window.__portalFlushingReady) return;
            var hdrs = settings && settings.headers ? settings.headers : {};
            if (hdrs['X-Portal-Pjax']) return;
            var urlStr = String((settings && settings.url) || '');
            if (isBackgroundPollingUrl(urlStr)) return;

            var reqType = String((settings && settings.type) || 'GET').toUpperCase();
            if (reqType !== 'GET') {
                // Simpan / Update / Hapus via $.ajax -> HANYA loading tombol, tanpa modal loading global
                xhr._loadingBtn = getRecentActiveActionBtn();
                if (xhr._loadingBtn && window.ButtonLoader) {
                    window.ButtonLoader.start(xhr._loadingBtn, null, urlStr);
                }
            } else if (settings && settings.showLoadingModal === true) {
                xhr._usesDataModal = true;
                beginDataLoadModal(
                    settings.loadingTitle || 'Memuat Data...',
                    settings.loadingSub || 'Sedang mengambil data, mohon tunggu sebentar...',
                    typeof settings.loadingDelayMs === 'number' ? settings.loadingDelayMs : 120
                );
            }
        });
        $(document).ajaxComplete(function(_e, xhr, settings) {
            if (xhr && xhr._loadingBtn && window.ButtonLoader) {
                window.ButtonLoader.stop(xhr._loadingBtn);
            }
            var hdrs = settings && settings.headers ? settings.headers : {};
            if (!hdrs['X-Portal-Pjax'] && xhr && xhr._usesDataModal) {
                endDataLoadModal();
            }
        });
    }

    if (typeof window.fetch === 'function' && !window.fetch._portalLoadingWrapped) {
        var origFetch = window.fetch.bind(window);
        var wrappedFetch = function(input, init) {
            var method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
            var urlStr = typeof input === 'string' ? input : ((input && input.url) || '');
            var isMutation = method !== 'GET' && method !== 'HEAD';
            var isPageInit = !!(window.__portalPjaxHydrating || window.__portalFlushingReady);
            var isSilent = !!window.__silentAjax || isPageInit || !!(init && (init.silent || init.silentBtn)) || isBackgroundPollingUrl(urlStr);
            var activeBtn = (isMutation && !isSilent) ? getRecentActiveActionBtn() : null;

            if (activeBtn && window.ButtonLoader) {
                window.ButtonLoader.start(activeBtn, null, urlStr);
            }

            // Fetch GET tidak otomatis memunculkan LoadingModal (mencegah popup di tiap request kecil/dropdown/check),
            // hanya tampil jika caller meminta eksplisit via { showLoadingModal: true }.
            var showFetchModal = false;
            if (!isSilent && method === 'GET' && init && init.showLoadingModal === true) {
                showFetchModal = true;
                beginDataLoadModal(
                    init.loadingTitle || 'Memuat Data...',
                    init.loadingSub || 'Sedang mengambil data, mohon tunggu sebentar...',
                    typeof init.loadingDelayMs === 'number' ? init.loadingDelayMs : 120
                );
            }

            return origFetch(input, init).then(function(res) {
                if (activeBtn && window.ButtonLoader) window.ButtonLoader.stop(activeBtn);
                if (showFetchModal) endDataLoadModal();
                return res;
            }, function(err) {
                if (activeBtn && window.ButtonLoader) window.ButtonLoader.stop(activeBtn);
                if (showFetchModal) endDataLoadModal();
                throw err;
            });
        };
        wrappedFetch._portalLoadingWrapped = true;
        window.fetch = wrappedFetch;
    }

})();
</script>
