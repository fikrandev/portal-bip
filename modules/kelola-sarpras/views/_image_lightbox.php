<?php
/**
 * Universal Image Lightbox Modal untuk Modul e-Sarpras (Web & Mobile)
 * Otomatis membuat setiap gambar data di e-Sarpras dapat diklik untuk tampil besar dalam modal
 * lengkap dengan dukungan multi-foto (Prev/Next + Thumbnail), Zoom, dan Buka Tab Baru.
 */
?>
<style>
    main img:not([data-no-lightbox]):not(.no-lightbox):not([src*="qrserver.com"]):not([src*="favicon"]),
    .sarpras-zoomable-img {
        cursor: zoom-in !important;
        transition: transform 0.18s ease, box-shadow 0.18s ease, opacity 0.18s ease;
    }
    main img:not([data-no-lightbox]):not(.no-lightbox):not([src*="qrserver.com"]):not([src*="favicon"]):hover,
    .sarpras-zoomable-img:hover {
        transform: scale(1.03);
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.16);
    }
    #sarprasGlobalLightbox {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: none;
        flex-direction: column;
        background: rgba(2, 6, 23, 0.88);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
    }
    #sarprasGlobalLightbox.is-open {
        display: flex;
    }
    #sarprasGlobalLightbox img.slb-main-img {
        cursor: zoom-in !important;
        transition: transform 0.2s ease;
        user-select: none;
        -webkit-user-drag: none;
    }
    #sarprasGlobalLightbox img.slb-main-img.is-zoomed {
        cursor: zoom-out !important;
    }
</style>

<div id="sarprasGlobalLightbox" role="dialog" aria-modal="true" aria-label="Preview Gambar Sarpras" data-no-lightbox>
    <!-- Header Bar -->
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 18px;background:rgba(15,23,42,0.85);border-bottom:1px solid rgba(255,255,255,0.1);color:#f8fafc;flex-shrink:0;">
        <div style="min-width:0;display:flex;align-items:center;gap:10px;">
            <span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:10px;background:rgba(14,165,233,0.2);color:#38bdf8;font-size:16px;flex-shrink:0;">🖼️</span>
            <div style="min-width:0;">
                <div id="slbCaption" style="font-size:13.5px;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:52vw;">Preview Gambar</div>
                <div id="slbCounter" style="font-size:11px;color:#94a3b8;display:none;">Foto 1 dari 1</div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
            <button type="button" onclick="sarprasLightboxZoom(-0.25)" title="Perkecil"
                    style="width:34px;height:34px;border-radius:10px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.08);color:#fff;font-size:16px;font-weight:700;cursor:pointer;">−</button>
            <button type="button" id="slbZoomLabel" onclick="sarprasLightboxResetZoom()" title="Reset Zoom"
                    style="height:34px;padding:0 10px;border-radius:10px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.08);color:#e2e8f0;font-size:11.5px;font-weight:700;cursor:pointer;">100%</button>
            <button type="button" onclick="sarprasLightboxZoom(0.25)" title="Perbesar"
                    style="width:34px;height:34px;border-radius:10px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.08);color:#fff;font-size:16px;font-weight:700;cursor:pointer;">+</button>
            <a id="slbOpenNew" href="#" target="_blank" rel="noopener" title="Buka di Tab Baru"
               style="display:inline-flex;align-items:center;gap:4px;height:34px;padding:0 12px;border-radius:10px;border:1px solid rgba(56,189,248,0.35);background:rgba(14,165,233,0.18);color:#7dd3fc;font-size:12px;font-weight:700;text-decoration:none;">
                ↗ <span class="hidden sm:inline">Buka Asli</span>
            </a>
            <button type="button" onclick="closeSarprasLightbox()" title="Tutup (Esc)"
                    style="width:34px;height:34px;border-radius:10px;border:1px solid rgba(244,63,94,0.4);background:rgba(225,29,72,0.25);color:#fda4af;font-size:16px;font-weight:800;cursor:pointer;">✕</button>
        </div>
    </div>

    <!-- Main Stage -->
    <div id="slbStage" onclick="if(event.target === this) closeSarprasLightbox()"
         style="flex:1;position:relative;display:flex;align-items:center;justify-content:center;overflow:auto;padding:16px;">
        <button type="button" id="slbPrevBtn" onclick="sarprasLightboxStep(-1)" title="Foto Sebelumnya (←)"
                style="display:none;position:fixed;left:16px;top:50%;transform:translateY(-50%);z-index:10;width:44px;height:44px;border-radius:999px;border:1px solid rgba(255,255,255,0.22);background:rgba(15,23,42,0.75);color:#fff;font-size:24px;font-weight:700;cursor:pointer;line-height:1;">‹</button>

        <img id="slbMainImg" src="" alt="Preview" class="slb-main-img" data-no-lightbox
             onclick="sarprasLightboxToggleQuickZoom()"
             style="max-height:76vh;max-width:90vw;object-fit:contain;border-radius:14px;box-shadow:0 20px 50px rgba(0,0,0,0.55);background:#0f172a;">

        <button type="button" id="slbNextBtn" onclick="sarprasLightboxStep(1)" title="Foto Berikutnya (→)"
                style="display:none;position:fixed;right:16px;top:50%;transform:translateY(-50%);z-index:10;width:44px;height:44px;border-radius:999px;border:1px solid rgba(255,255,255,0.22);background:rgba(15,23,42,0.75);color:#fff;font-size:24px;font-weight:700;cursor:pointer;line-height:1;">›</button>
    </div>

    <!-- Thumbnail Strip (for multi-photo) -->
    <div id="slbThumbs" style="display:none;align-items:center;justify-content:center;gap:8px;padding:10px 16px;background:rgba(15,23,42,0.85);border-top:1px solid rgba(255,255,255,0.1);overflow-x:auto;flex-shrink:0;"></div>
</div>

<script>
(function () {
    // Pindahkan modal ke document.body agar tidak terpotong z-index / overflow sidebar
    function ensureLightboxInBody() {
        var existing = document.querySelectorAll('#sarprasGlobalLightbox');
        if (existing.length > 1) {
            for (var i = 1; i < existing.length; i++) {
                existing[i].remove();
            }
        }
        var lb = document.getElementById('sarprasGlobalLightbox');
        if (lb && lb.parentElement !== document.body) {
            document.body.appendChild(lb);
        }
        return lb;
    }

    var state = {
        photos: [],
        index: 0,
        zoom: 1,
        caption: ''
    };

    function applyZoom() {
        var img = document.getElementById('slbMainImg');
        var lbl = document.getElementById('slbZoomLabel');
        if (img) {
            img.style.transform = 'scale(' + state.zoom + ')';
            img.classList.toggle('is-zoomed', state.zoom > 1);
        }
        if (lbl) lbl.textContent = Math.round(state.zoom * 100) + '%';
    }

    function renderLightbox() {
        var img = document.getElementById('slbMainImg');
        var cap = document.getElementById('slbCaption');
        var cnt = document.getElementById('slbCounter');
        var openA = document.getElementById('slbOpenNew');
        var prevB = document.getElementById('slbPrevBtn');
        var nextB = document.getElementById('slbNextBtn');
        var thumbs = document.getElementById('slbThumbs');
        if (!img || !state.photos.length) return;

        var currentUrl = state.photos[state.index] || state.photos[0];
        img.src = currentUrl;
        if (openA) openA.href = currentUrl;
        if (cap) cap.textContent = state.caption || 'Preview Gambar Sarpras';

        var multi = state.photos.length > 1;
        if (cnt) {
            cnt.style.display = multi ? 'block' : 'none';
            cnt.textContent = 'Foto ' + (state.index + 1) + ' dari ' + state.photos.length;
        }
        if (prevB) prevB.style.display = multi ? 'block' : 'none';
        if (nextB) nextB.style.display = multi ? 'block' : 'none';

        if (thumbs) {
            thumbs.innerHTML = '';
            thumbs.style.display = multi ? 'flex' : 'none';
            if (multi) {
                state.photos.forEach(function (u, idx) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.style.cssText = 'width:52px;height:52px;padding:0;border-radius:10px;overflow:hidden;flex-shrink:0;cursor:pointer;border:2px solid ' + (idx === state.index ? '#38bdf8' : 'rgba(255,255,255,0.2)') + ';opacity:' + (idx === state.index ? '1' : '0.6') + ';background:#0f172a;';
                    b.onclick = function () {
                        state.index = idx;
                        state.zoom = 1;
                        renderLightbox();
                    };
                    var ti = document.createElement('img');
                    ti.src = u;
                    ti.setAttribute('data-no-lightbox', '1');
                    ti.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block;';
                    b.appendChild(ti);
                    thumbs.appendChild(b);
                });
            }
        }
        state.zoom = 1;
        applyZoom();
    }

    window.openSarprasLightbox = function (photos, startIndex, caption) {
        var lb = ensureLightboxInBody();
        if (!lb) return;
        var list = Array.isArray(photos) ? photos.filter(Boolean) : (photos ? [String(photos)] : []);
        if (!list.length) return;
        state.photos = list;
        state.index = Math.max(0, Math.min(list.length - 1, parseInt(startIndex || 0, 10) || 0));
        state.caption = caption || 'Preview Gambar Sarpras';
        renderLightbox();
        lb.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    };

    window.closeSarprasLightbox = function () {
        var lb = document.getElementById('sarprasGlobalLightbox');
        if (lb) lb.classList.remove('is-open');
        document.body.style.overflow = '';
    };

    window.sarprasLightboxStep = function (delta) {
        if (state.photos.length <= 1) return;
        state.index = (state.index + delta + state.photos.length) % state.photos.length;
        renderLightbox();
    };

    window.sarprasLightboxZoom = function (delta) {
        state.zoom = Math.max(0.5, Math.min(3.5, Math.round((state.zoom + delta) * 100) / 100));
        applyZoom();
    };

    window.sarprasLightboxResetZoom = function () {
        state.zoom = 1;
        applyZoom();
    };

    window.sarprasLightboxToggleQuickZoom = function () {
        state.zoom = state.zoom > 1 ? 1 : 1.75;
        applyZoom();
    };

    function guessCaptionFromImg(img) {
        var explicit = img.getAttribute('data-sarpras-caption');
        if (explicit && explicit.trim()) return explicit.trim();

        var alt = (img.getAttribute('alt') || '').trim();
        if (alt && !/^(foto|image|gambar|preview|thumbnail|thumb|img)$/i.test(alt)) {
            return alt;
        }
        var tr = img.closest('tr');
        if (tr) {
            var titleEl = tr.querySelector('.font-bold, .font-extrabold, h3, h4, strong');
            if (titleEl && titleEl.textContent.trim()) return titleEl.textContent.trim();
        }
        var card = img.closest('.rounded-2xl, .rounded-3xl, .bg-white');
        if (card) {
            var cTitle = card.querySelector('h2, h3, h4, .font-bold, .font-extrabold');
            if (cTitle && cTitle.textContent.trim()) return cTitle.textContent.trim();
        }
        return 'Preview Gambar Sarpras';
    }

    function isEligibleSarprasImg(img) {
        if (!img || img.tagName !== 'IMG') return false;
        var src = (img.getAttribute('src') || '').trim();
        if (!src || src === '#') return false;
        if (img.hasAttribute('data-no-lightbox') || img.classList.contains('no-lightbox')) return false;
        if (img.closest('#sarprasGlobalLightbox, #sidebar, aside, header, nav, [data-no-lightbox], .no-lightbox')) return false;
        // Abaikan QR code / favicon / logo kecil / avatar navbar
        if (/qrserver\.com|favicon|\/icons\/|avatar/i.test(src)) return false;
        if (img.naturalWidth > 0 && img.naturalWidth <= 20 && img.naturalHeight <= 20) return false;
        // Hormati wrapper yang sudah memiliki galeri khusus (mis. openFotoGallery di barang/index.php)
        var ownHandler = img.closest('[onclick*="openFotoGallery"], [onclick*="openGalleryModal"]');
        if (ownHandler) return false;
        return true;
    }

    ensureLightboxInBody();

    if (!window.__sarprasGlobalLightboxBound) {
        window.__sarprasGlobalLightboxBound = true;

        document.addEventListener('click', function (e) {
            // Hanya aktif saat halaman memiliki modal lightbox Sarpras
            var lb = document.getElementById('sarprasGlobalLightbox');
            if (!lb) return;
            var path = window.location.pathname || '';
            if (path.indexOf('sarpras') === -1) return;

            var img = e.target && e.target.closest ? e.target.closest('img') : null;
            if (!img || !isEligibleSarprasImg(img)) return;

            // Cek jika ada daftar multi-foto di atribut data-sarpras-photos
            var photos = [img.currentSrc || img.src];
            var startIdx = 0;
            var rawPhotos = img.getAttribute('data-sarpras-photos');
            if (rawPhotos) {
                try {
                    var parsed = JSON.parse(rawPhotos);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        photos = parsed;
                        var idxAttr = parseInt(img.getAttribute('data-sarpras-index') || '0', 10);
                        if (!isNaN(idxAttr) && idxAttr >= 0 && idxAttr < photos.length) {
                            startIdx = idxAttr;
                        }
                    }
                } catch (err) {}
            }

            e.preventDefault();
            e.stopPropagation();
            window.openSarprasLightbox(photos, startIdx, guessCaptionFromImg(img));
        }, true);

        document.addEventListener('keydown', function (e) {
            var lb = document.getElementById('sarprasGlobalLightbox');
            if (!lb || !lb.classList.contains('is-open')) return;
            if (e.key === 'Escape') {
                window.closeSarprasLightbox();
            } else if (e.key === 'ArrowLeft') {
                window.sarprasLightboxStep(-1);
            } else if (e.key === 'ArrowRight') {
                window.sarprasLightboxStep(1);
            } else if (e.key === '+' || e.key === '=') {
                window.sarprasLightboxZoom(0.25);
            } else if (e.key === '-') {
                window.sarprasLightboxZoom(-0.25);
            }
        });
    }
})();
</script>
