/**
 * Portal BIP - Reusable Modal & Confirmation Helper JS
 * Memberikan antarmuka dialog modal konfirmasi custom yang seragam, elegan,
 * dan terproteksi dari error karakter entitas HTML (&amp;, &#039;, dll).
 */

(function(window, document) {
    'use strict';

    // Helper pembersih & decoding entitas HTML secara menyeluruh (mencegah #&, &#039;, &amp;)
    function cleanHtmlText(str) {
        if (str === null || str === undefined) return '';
        if (typeof str !== 'string') str = String(str);

        // Decode entitas standar menggunakan textarea
        var txt = document.createElement('textarea');
        txt.innerHTML = str;
        var decoded = txt.value;

        // Antisipasi double-encoding (misal: &amp;#039; atau &amp;amp;)
        if (decoded.indexOf('&amp;') !== -1 || decoded.indexOf('&#') !== -1 || decoded.indexOf('&quot;') !== -1 || decoded.indexOf('&lt;') !== -1) {
            txt.innerHTML = decoded;
            decoded = txt.value;
        }

        // Antisipasi sisa entitas umum
        decoded = decoded
            .replace(/&#039;/g, "'")
            .replace(/&apos;/g, "'")
            .replace(/&quot;/g, '"')
            .replace(/&amp;/g, '&')
            .replace(/&lt;/g, '<')
            .replace(/&gt;/g, '>');

        return decoded;
    }

    // Pastikan styling swal2 selalu berada di atas semua modal lain (termasuk loading modal)
    function ensureSwalStyle() {
        if (document.getElementById('portal-swal-custom-style')) return;
        var st = document.createElement('style');
        st.id = 'portal-swal-custom-style';
        st.textContent = `
            .swal2-container {
                z-index: 10000000 !important;
            }
            .portal-swal-popup {
                border-radius: 1.5rem !important;
                padding: 1.75rem !important;
                border: 1px solid #f1f5f9 !important;
                box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25) !important;
            }
            .portal-swal-title {
                font-size: 1.15rem !important;
                font-weight: 800 !important;
                color: #1e293b !important;
                padding: 0 !important;
                margin-top: 0.5rem !important;
            }
            .portal-swal-html {
                font-size: 0.875rem !important;
                color: #64748b !important;
                margin-top: 0.5rem !important;
                line-height: 1.5 !important;
            }
            .portal-swal-actions {
                margin-top: 1.5rem !important;
                gap: 0.75rem !important;
                width: 100% !important;
            }
        `;
        document.head.appendChild(st);
    }

    // Pastikan animasi spinner tombol selalu bekerja bahkan sebelum/tanpa Tailwind CDN compile
    function ensureButtonLoaderStyle() {
        if (document.getElementById('portal-btn-loader-style')) return;
        var st = document.createElement('style');
        st.id = 'portal-btn-loader-style';
        st.textContent =
            '@keyframes portalBtnSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }' +
            '.portal-btn-spinner { width: 1rem; height: 1rem; flex-shrink: 0; display: inline-block; animation: portalBtnSpin 0.75s linear infinite; }';
        document.head.appendChild(st);
    }

    // Track tombol terakhir yang diklik agar AJAX / modal konfirmasi bisa menampilkan loading pada tombol pemicu
    window.__lastActionBtn = null;
    window.__lastActionBtnAt = 0;
    document.addEventListener('click', function(e) {
        var btn = e.target && e.target.closest
            ? e.target.closest('button, input[type="submit"], input[type="button"], a[role="button"], [data-loading-btn]')
            : null;
        if (btn && !btn.closest('.swal2-container')) {
            window.__lastActionBtn = btn;
            window.__lastActionBtnAt = Date.now();
        }
    }, true);

    function isConnectedNonSwal(el) {
        return !!(el && document.body.contains(el) && (!el.closest || !el.closest('.swal2-container')));
    }

    function escapeCssId(id) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(id);
        }
        return String(id).replace(/([^\w-])/g, '\\$1');
    }

    // Universal Button Loading Helper (Simpan / Update / Hapus)
    var ButtonLoader = {
        clearLastActionBtn: function() {
            window.__lastActionBtn = null;
            window.__lastActionBtnAt = 0;
        },

        resolveFormButton: function(form, submitter) {
            if (isConnectedNonSwal(submitter)) {
                return submitter;
            }
            if (form && isConnectedNonSwal(form._pjaxTriggerBtn)) {
                return form._pjaxTriggerBtn;
            }

            var lastBtn = window.__lastActionBtn;
            var lastAge = Date.now() - (window.__lastActionBtnAt || 0);
            if (form && isConnectedNonSwal(lastBtn)) {
                var belongsToForm = form.contains(lastBtn)
                    || lastBtn.form === form
                    || (form.id && lastBtn.getAttribute('form') === form.id);
                if (belongsToForm) {
                    return lastBtn;
                }
                // Tombol toolbar eksternal (misal: onclick="document.getElementById('formX').submit()" atau setAllHadir())
                if (lastAge >= 0 && lastAge <= 600) {
                    var onclickStr = String(lastBtn.getAttribute('onclick') || '');
                    if (onclickStr.indexOf('.submit(') !== -1
                        || (form.id && onclickStr.indexOf(form.id) !== -1)
                        || lastBtn.hasAttribute('data-submit-form')) {
                        return lastBtn;
                    }
                }
            }

            if (form && form.id) {
                try {
                    var escId = escapeCssId(form.id);
                    var extSubmit = document.querySelector(
                        'button[type="submit"][form="' + escId + '"], ' +
                        'input[type="submit"][form="' + escId + '"], ' +
                        'button[form="' + escId + '"]:not([type="button"]):not([type="reset"])'
                    );
                    if (isConnectedNonSwal(extSubmit)) {
                        return extSubmit;
                    }
                } catch (e) {}
            }

            if (form && typeof form.querySelector === 'function') {
                var innerSubmit = form.querySelector(
                    'button[type="submit"], input[type="submit"], button:not([type="button"]):not([type="reset"])'
                );
                if (isConnectedNonSwal(innerSubmit)) {
                    return innerSubmit;
                }
                var taggedBtn = form.querySelector('[data-loading-btn]');
                if (isConnectedNonSwal(taggedBtn)) {
                    return taggedBtn;
                }
            }

            return null;
        },

        guessText: function(btn, actionUrl) {
            if (btn && btn.getAttribute('data-loading-text')) {
                return btn.getAttribute('data-loading-text');
            }
            var txt = '';
            if (btn) {
                txt = (btn.tagName === 'INPUT' ? btn.value : btn.textContent) || '';
            }
            var combined = (txt + ' ' + (actionUrl || '')).toLowerCase();

            if (/hapus|delete|destroy|reset|tolak|nonaktif|keluar|batalkan/.test(combined)) {
                return 'Menghapus...';
            }
            if (/update|perbarui|ubah|edit|simpan perubahan/.test(combined)) {
                return 'Memperbarui...';
            }
            if (/import|upload|unggah/.test(combined)) {
                return 'Mengunggah...';
            }
            if (/sync|sinkron/.test(combined)) {
                return 'Menyinkronkan...';
            }
            if (/proses|verifikasi|terima|setuju|approve|kirim/.test(combined)) {
                return 'Memproses...';
            }
            return 'Menyimpan...';
        },

        start: function(btn, customText, actionUrl) {
            if (!btn || !document.body.contains(btn)) return btn;
            if (btn.getAttribute('data-btn-loading') === '1') return btn;

            // Jangan timpa tombol yang sudah diberi spinner manual oleh script view
            if (btn.disabled && btn.tagName !== 'INPUT' && /animate-spin|portal-btn-spinner/.test(btn.innerHTML || '')) {
                return btn;
            }

            ensureButtonLoaderStyle();

            var label = customText || this.guessText(btn, actionUrl);
            btn.setAttribute('data-btn-loading', '1');

            if (btn.tagName === 'INPUT') {
                btn.setAttribute('data-original-value', btn.value);
                btn.value = label;
                btn.disabled = true;
                btn.classList.add('opacity-80', 'cursor-not-allowed');
                return btn;
            }

            var rawText = String(btn.textContent || '').trim();
            var isCompactIconOnly = (rawText === '' && btn.offsetWidth > 0 && btn.offsetWidth <= 48);

            btn.setAttribute('data-original-html', btn.innerHTML);
            if (!isCompactIconOnly && btn.offsetWidth > 0) {
                btn.style.minWidth = Math.max(btn.offsetWidth, 80) + 'px';
            }
            btn.disabled = true;
            btn.classList.add('opacity-80', 'cursor-not-allowed');

            var spinnerSvg =
                '<svg class="portal-btn-spinner animate-spin h-4 w-4 text-current shrink-0 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                    '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                    '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>' +
                '</svg>';

            if (isCompactIconOnly) {
                btn.innerHTML = '<span class="inline-flex items-center justify-center">' + spinnerSvg + '</span>';
            } else {
                btn.innerHTML =
                    '<span class="inline-flex items-center justify-center gap-1.5">' +
                        spinnerSvg +
                        '<span>' + cleanHtmlText(label) + '</span>' +
                    '</span>';
            }
            return btn;
        },

        stop: function(btn) {
            if (!btn) return;
            if (btn.getAttribute('data-btn-loading') !== '1') return;

            if (btn.tagName === 'INPUT') {
                var origVal = btn.getAttribute('data-original-value');
                if (origVal !== null) {
                    btn.value = origVal;
                    btn.removeAttribute('data-original-value');
                }
            } else {
                var origHtml = btn.getAttribute('data-original-html');
                if (origHtml !== null) {
                    btn.innerHTML = origHtml;
                    btn.removeAttribute('data-original-html');
                }
                btn.style.minWidth = '';
            }

            btn.removeAttribute('data-btn-loading');
            btn.disabled = false;
            btn.classList.remove('opacity-80', 'cursor-not-allowed');
        },

        stopAll: function() {
            var self = this;
            document.querySelectorAll('[data-btn-loading="1"]').forEach(function(btn) {
                self.stop(btn);
            });
        }
    };

    var ModalHelper = {
        /**
         * Pembersih teks dari entitas HTML (menghindari &#039;, &amp;, dll)
         */
        cleanText: cleanHtmlText,
        setButtonLoading: function(btn, customText, actionUrl) {
            return ButtonLoader.start(btn, customText, actionUrl);
        },
        resetButton: function(btn) {
            return ButtonLoader.stop(btn);
        },

        /**
         * Membuka modal biasa berdasarkan ID elemen
         */
        open: function(id) {
            var modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('opacity-0', 'pointer-events-none', 'hidden');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            var content = modal.querySelector('.portal-modal-content');
            if (content) {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }
            document.body.style.overflow = 'hidden';
        },

        /**
         * Menutup modal biasa berdasarkan ID elemen
         */
        close: function(id) {
            var modal = document.getElementById(id);
            if (!modal) return;
            modal.classList.remove('opacity-100', 'pointer-events-auto');
            modal.classList.add('opacity-0', 'pointer-events-none');
            var content = modal.querySelector('.portal-modal-content');
            if (content) {
                content.classList.remove('scale-100');
                content.classList.add('scale-95');
            }
            document.body.style.overflow = '';
            if (window.LoadingModal && typeof window.LoadingModal.hide === 'function') {
                window.LoadingModal.hide();
            }
        },

        /**
         * Helper Konfirmasi Modal Custom yang Seragam
         */
        confirm: function(arg1, arg2, arg3, arg4, arg5) {
            ensureSwalStyle();

            // Sembunyikan loading modal jika sedang terbuka agar tidak menutupi dialog konfirmasi
            if (window.LoadingModal && typeof window.LoadingModal.hide === 'function') {
                window.LoadingModal.hide();
            }

            var eventObj = null;
            var formElement = null;
            var title = 'Konfirmasi Tindakan';
            var message = 'Data yang dihapus tidak dapat dikembalikan!';
            var type = 'danger';
            var confirmText = '';
            var cancelText = 'Batal';
            var onConfirmCb = null;

            // Deteksi parameter
            // Case 1: confirm(event, form, title, message, type)
            if (arg1 && typeof arg1.preventDefault === 'function') {
                eventObj = arg1;
                eventObj.preventDefault();
                formElement = arg2;
                if (arg3) title = arg3;
                if (arg4) message = arg4;
                if (arg5) type = arg5;
            }
            // Case 2: confirm(form, title, message, type)
            else if (arg1 && (arg1.nodeName === 'FORM' || typeof arg1.submit === 'function')) {
                formElement = arg1;
                if (arg2) title = arg2;
                if (arg3) message = arg3;
                if (arg4) type = arg4;
            }
            // Case 3: confirm({ title, message, type, ... })
            else if (typeof arg1 === 'object' && arg1 !== null) {
                if (arg1.event && typeof arg1.event.preventDefault === 'function') {
                    arg1.event.preventDefault();
                }
                formElement = arg1.form || null;
                title = arg1.title || title;
                message = arg1.message || message;
                type = arg1.type || type;
                confirmText = arg1.confirmText || '';
                cancelText = arg1.cancelText || 'Batal';
                onConfirmCb = arg1.onConfirm || null;
            }
            // Case 4: confirm(title, message, type)
            else if (typeof arg1 === 'string') {
                title = arg1;
                if (arg2) message = arg2;
                if (arg3) type = arg3;
            }

            // Bersihkan entitas HTML
            title = cleanHtmlText(title);
            message = cleanHtmlText(message);

            var submitterBtn = (eventObj && eventObj.submitter) ? eventObj.submitter : null;
            var triggerBtn = formElement
                ? ButtonLoader.resolveFormButton(formElement, submitterBtn)
                : ((eventObj && eventObj.target && eventObj.target.closest ? eventObj.target.closest('button, input[type="submit"], a') : null)
                    || (eventObj && eventObj.currentTarget && eventObj.currentTarget.nodeName !== 'FORM' ? eventObj.currentTarget : null)
                    || (isConnectedNonSwal(window.__lastActionBtn) ? window.__lastActionBtn : null));

            if (!confirmText) {
                confirmText = type === 'danger' ? 'Ya, Hapus Data' : 'Ya, Lanjutkan';
            }

            // Tentukan ikon & warna sesuai tipe
            var iconType = 'warning';
            var iconColor = '#f59e0b';
            var btnConfirmClass = 'px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl transition-colors cursor-pointer w-full sm:w-auto shadow-md shadow-rose-600/20';

            if (type === 'danger') {
                iconType = 'warning';
                iconColor = '#e11d48';
                btnConfirmClass = 'px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl transition-colors cursor-pointer w-full sm:w-auto shadow-md shadow-rose-600/20';
            } else if (type === 'warning') {
                iconType = 'warning';
                iconColor = '#d97706';
                btnConfirmClass = 'px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl transition-colors cursor-pointer w-full sm:w-auto shadow-md shadow-amber-600/20';
            } else if (type === 'success') {
                iconType = 'success';
                iconColor = '#059669';
                btnConfirmClass = 'px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition-colors cursor-pointer w-full sm:w-auto shadow-md shadow-emerald-600/20';
            } else {
                iconType = 'info';
                iconColor = '#2563eb';
                btnConfirmClass = 'px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl transition-colors cursor-pointer w-full sm:w-auto shadow-md shadow-primary-600/20';
            }

            // Jika SweetAlert2 tersedia (standar Portal BIP)
            if (typeof Swal !== 'undefined') {
                return new Promise(function(resolve) {
                    Swal.fire({
                        title: title,
                        text: message,
                        icon: iconType,
                        iconColor: iconColor,
                        showCancelButton: true,
                        confirmButtonText: confirmText,
                        cancelButtonText: cancelText,
                        reverseButtons: true,
                        buttonsStyling: false,
                        focusCancel: true,
                        customClass: {
                            popup: 'portal-swal-popup',
                            title: 'portal-swal-title',
                            htmlContainer: 'portal-swal-html',
                            actions: 'portal-swal-actions',
                            confirmButton: btnConfirmClass,
                            cancelButton: 'px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-colors cursor-pointer w-full sm:w-auto'
                        }
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            var btnText = type === 'danger' ? 'Menghapus...' : 'Memproses...';
                            if (triggerBtn && window.ButtonLoader) {
                                window.ButtonLoader.start(triggerBtn, btnText);
                            }
                            if (formElement) {
                                formElement._pjaxTriggerBtn = triggerBtn;
                            }

                            if (typeof onConfirmCb === 'function') {
                                onConfirmCb();
                            } else if (formElement && typeof formElement.submit === 'function') {
                                formElement.submit();
                            }
                            resolve(true);
                        } else {
                            if (window.LoadingModal && typeof window.LoadingModal.hide === 'function') {
                                window.LoadingModal.hide();
                            }
                            resolve(false);
                        }
                    });
                });
            }

            // Fallback native confirm jika Swal belum terload
            var confirmed = window.confirm(title + '\n\n' + message);
            if (confirmed) {
                var btnTextFallback = type === 'danger' ? 'Menghapus...' : 'Memproses...';
                if (triggerBtn && window.ButtonLoader) {
                    window.ButtonLoader.start(triggerBtn, btnTextFallback);
                }
                if (formElement) {
                    formElement._pjaxTriggerBtn = triggerBtn;
                }
                if (typeof onConfirmCb === 'function') {
                    onConfirmCb();
                } else if (formElement && typeof formElement.submit === 'function') {
                    formElement.submit();
                }
                return true;
            }
            if (window.LoadingModal && typeof window.LoadingModal.hide === 'function') {
                window.LoadingModal.hide();
            }
            return false;
        },

        alert: function(title, message, type) {
            title = cleanHtmlText(title || 'Informasi');
            message = cleanHtmlText(message || '');
            if (typeof Swal !== 'undefined') {
                return Swal.fire({
                    title: title,
                    text: message,
                    icon: type || 'info',
                    confirmButtonText: 'Oke',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'portal-swal-popup',
                        title: 'portal-swal-title',
                        htmlContainer: 'portal-swal-html',
                        confirmButton: 'px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl transition-colors cursor-pointer'
                    }
                });
            }
            window.alert(title + '\n\n' + message);
        },

        onFileSelected: function(input) {
            if (!input || !input.files || input.files.length === 0) return;
            var file = input.files[0];
            var container = input.closest('.portal-dropzone');
            if (!container) return;

            var defaultView = container.querySelector('.portal-dropzone-default');
            var previewView = container.querySelector('.portal-dropzone-preview');
            var nameLabel = container.querySelector('.portal-file-name');
            var sizeLabel = container.querySelector('.portal-file-size');

            if (nameLabel) nameLabel.textContent = file.name;
            if (sizeLabel) {
                var sizeKb = (file.size / 1024).toFixed(1);
                sizeLabel.textContent = sizeKb > 1024 ? (sizeKb / 1024).toFixed(2) + ' MB' : sizeKb + ' KB';
            }

            if (defaultView) defaultView.classList.add('hidden');
            if (previewView) previewView.classList.remove('hidden');
        },

        onSubmit: function(form, event) {
            var btn = form ? form.querySelector('.btn-submit-import') : null;
            if (btn) {
                ButtonLoader.start(btn, 'Memproses Import...', form.getAttribute('action') || '');
            }
        }
    };

    // Global Listeners for ESC and Backdrop Click on portal-modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.portal-modal.opacity-100').forEach(function(m) {
                ModalHelper.close(m.id);
            });
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('portal-modal')) {
            ModalHelper.close(e.target.id);
        }
    });

    // Expose ke global window
    window.ButtonLoader = ButtonLoader;
    window.ModalHelper = ModalHelper;

})(window, document);
