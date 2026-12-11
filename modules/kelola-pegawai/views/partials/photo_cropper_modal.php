<?php
/**
 * Reusable Interactive Photo Cropper Modal (Zero External CDN, PJAX & Touch Friendly)
 * Digunakan untuk crop & penyesuaian foto pegawai sebelum upload pada:
 * - Tambah Pegawai (create.php)
 * - Edit Pegawai (edit.php)
 * - Profil Saya (profil_saya.php)
 */
?>
<div id="bip-photo-cropper-modal" class="fixed inset-0 z-[120] hidden [&:not(.hidden)]:flex items-center justify-center p-3 sm:p-5 bg-slate-950/80 backdrop-blur-sm">
    <div class="bg-white rounded-3xl w-full max-w-3xl overflow-hidden shadow-2xl border border-slate-200 flex flex-col max-h-[94vh]">
        <!-- Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/90 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-2xl bg-primary-100 text-primary-700 flex items-center justify-center text-base font-bold shrink-0">✂️</div>
                <div class="min-w-0">
                    <h3 class="font-extrabold text-slate-900 text-sm leading-tight truncate">Sesuaikan &amp; Crop Foto Pegawai</h3>
                    <p class="text-[11px] text-slate-500 truncate">Geser foto dengan mouse/jari, atur zoom, putar, atau pilih rasio pas foto.</p>
                </div>
            </div>
            <button type="button" id="bip-crop-btn-close" class="w-8 h-8 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-500 font-bold text-base flex items-center justify-center cursor-pointer shrink-0">&times;</button>
        </div>

        <!-- Body -->
        <div class="p-4 sm:p-5 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-4 items-start bg-slate-50/50">
            <!-- Canvas Stage -->
            <div class="md:col-span-8 flex flex-col items-center gap-3">
                <div id="bip-crop-stage-wrap" class="relative w-full bg-slate-900 rounded-2xl overflow-hidden shadow-inner flex items-center justify-center select-none touch-none" style="height: 340px;">
                    <canvas id="bip-crop-canvas" class="max-w-full max-h-full cursor-grab active:cursor-grabbing touch-none"></canvas>
                    <div class="pointer-events-none absolute bottom-2.5 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-black/60 text-white/90 text-[10px] font-semibold backdrop-blur-xs whitespace-nowrap">
                        ✋ Geser foto &bull; Scroll / slider untuk Zoom
                    </div>
                </div>

                <!-- Zoom & Transform Controls -->
                <div class="w-full bg-white rounded-2xl border border-slate-200 p-3 space-y-2.5">
                    <div class="flex items-center gap-2.5">
                        <span class="text-[11px] font-bold text-slate-600 shrink-0">Zoom</span>
                        <button type="button" id="bip-crop-zoom-out" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold text-sm cursor-pointer shrink-0">&minus;</button>
                        <input type="range" id="bip-crop-zoom-slider" min="1" max="4" step="0.01" value="1" class="flex-1 accent-primary-600 cursor-pointer">
                        <button type="button" id="bip-crop-zoom-in" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold text-sm cursor-pointer shrink-0">+</button>
                        <span id="bip-crop-zoom-label" class="text-[11px] font-mono font-bold text-primary-700 w-10 text-right shrink-0">100%</span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-100">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" id="bip-crop-rot-left" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer" title="Putar Kiri 90°">↺ -90°</button>
                            <button type="button" id="bip-crop-rot-right" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer" title="Putar Kanan 90°">↻ +90°</button>
                            <button type="button" id="bip-crop-flip-x" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer" title="Balik Horizontal">⇄ Balik</button>
                            <button type="button" id="bip-crop-reset" class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer" title="Reset Posisi">⟲ Reset</button>
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" id="bip-crop-grid-toggle" checked class="rounded border-slate-300 text-primary-600">
                            <span>Grid</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Right Panel: Ratio + Live Preview -->
            <div class="md:col-span-4 space-y-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 space-y-2">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pilih Rasio Foto</div>
                    <div class="grid grid-cols-3 gap-1.5" id="bip-crop-ratio-group">
                        <button type="button" data-ratio="1" class="bip-ratio-btn px-2 py-2 rounded-xl text-[11px] font-extrabold border bg-primary-600 text-white border-primary-600 cursor-pointer transition-all">
                            1:1<span class="block text-[9px] font-medium opacity-80">Profil</span>
                        </button>
                        <button type="button" data-ratio="0.75" class="bip-ratio-btn px-2 py-2 rounded-xl text-[11px] font-extrabold border bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 cursor-pointer transition-all">
                            3:4<span class="block text-[9px] font-medium opacity-75">Pas Foto</span>
                        </button>
                        <button type="button" data-ratio="0.6667" class="bip-ratio-btn px-2 py-2 rounded-xl text-[11px] font-extrabold border bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 cursor-pointer transition-all">
                            4:6<span class="block text-[9px] font-medium opacity-75">Pas Foto</span>
                        </button>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 space-y-2.5 text-center">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Pratinjau Hasil</div>
                    <div class="flex items-center justify-center gap-3 py-1">
                        <div class="space-y-1">
                            <div class="w-24 h-24 mx-auto rounded-2xl border-2 border-slate-200 overflow-hidden bg-slate-100 flex items-center justify-center shadow-xs">
                                <canvas id="bip-crop-preview-rect" class="max-w-full max-h-full"></canvas>
                            </div>
                            <span class="text-[10px] font-semibold text-slate-400">Kartu / CV</span>
                        </div>
                        <div class="space-y-1">
                            <div class="w-16 h-16 mx-auto rounded-full border-2 border-primary-200 overflow-hidden bg-slate-100 flex items-center justify-center shadow-xs">
                                <canvas id="bip-crop-preview-circle" class="w-full h-full object-cover"></canvas>
                            </div>
                            <span class="text-[10px] font-semibold text-slate-400">Avatar</span>
                        </div>
                    </div>
                    <div id="bip-crop-dim-info" class="text-[10px] font-mono text-slate-500 bg-slate-50 rounded-lg py-1 px-2">Output: 600 × 600 px (JPEG)</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-between gap-3 bg-white shrink-0">
            <span class="text-[11px] text-slate-400 hidden sm:inline">Foto akan dioptimalkan otomatis sebelum disimpan ke server.</span>
            <div class="flex items-center gap-2 ml-auto">
                <button type="button" id="bip-crop-btn-cancel" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer transition-colors">Batal</button>
                <button type="button" id="bip-crop-btn-apply" class="px-5 py-2 text-xs font-extrabold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-md shadow-primary-600/20 cursor-pointer transition-colors">
                    ✓ Terapkan Foto
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.BipPhotoCropper && window.BipPhotoCropper._boundModal === document.getElementById('bip-photo-cropper-modal')) {
        return;
    }

    const modal      = document.getElementById('bip-photo-cropper-modal');
    const stageWrap  = document.getElementById('bip-crop-stage-wrap');
    const canvas     = document.getElementById('bip-crop-canvas');
    const ctx        = canvas ? canvas.getContext('2d') : null;
    const prevRect   = document.getElementById('bip-crop-preview-rect');
    const prevCircle = document.getElementById('bip-crop-preview-circle');
    const zoomSlider = document.getElementById('bip-crop-zoom-slider');
    const zoomLabel  = document.getElementById('bip-crop-zoom-label');
    const dimInfo    = document.getElementById('bip-crop-dim-info');
    const gridToggle = document.getElementById('bip-crop-grid-toggle');

    if (!modal || !canvas || !ctx) return;

    const state = {
        img: null,
        sourceUrl: null,
        sourceFile: null,
        targetInput: null,
        onCropped: null,
        ratio: 1,         // width / height
        zoom: 1,
        minZoom: 1,
        rotation: 0,      // degrees: 0, 90, 180, 270
        flipX: 1,
        offsetX: 0,
        offsetY: 0,
        dragging: false,
        lastX: 0,
        lastY: 0,
        stageW: 480,
        stageH: 340,
        cropRect: { x: 0, y: 0, w: 260, h: 260 },
        lastCroppedFile: null,
        lastOriginalFile: null,
    };

    function getRotatedImageDims() {
        if (!state.img) return { w: 1, h: 1 };
        const rad = ((state.rotation % 360) + 360) % 360;
        if (rad === 90 || rad === 270) {
            return { w: state.img.naturalHeight, h: state.img.naturalWidth };
        }
        return { w: state.img.naturalWidth, h: state.img.naturalHeight };
    }

    function computeLayout(resetTransform) {
        const rect = stageWrap.getBoundingClientRect();
        state.stageW = Math.max(280, Math.floor(rect.width || 480));
        state.stageH = Math.max(260, Math.floor(rect.height || 340));

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = state.stageW * dpr;
        canvas.height = state.stageH * dpr;
        canvas.style.width = state.stageW + 'px';
        canvas.style.height = state.stageH + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const pad = 28;
        const maxW = state.stageW - pad * 2;
        const maxH = state.stageH - pad * 2;
        let cw = maxW;
        let ch = cw / state.ratio;
        if (ch > maxH) {
            ch = maxH;
            cw = ch * state.ratio;
        }
        state.cropRect = {
            x: Math.round((state.stageW - cw) / 2),
            y: Math.round((state.stageH - ch) / 2),
            w: Math.round(cw),
            h: Math.round(ch),
        };

        if (state.img) {
            const dims = getRotatedImageDims();
            // Scale minimum agar foto selalu menutup penuh kotak crop
            state.minZoom = Math.max(state.cropRect.w / dims.w, state.cropRect.h / dims.h);
            const maxZoom = state.minZoom * 4;
            zoomSlider.min = String(state.minZoom);
            zoomSlider.max = String(maxZoom);
            zoomSlider.step = String((maxZoom - state.minZoom) / 300);

            if (resetTransform || state.zoom < state.minZoom) {
                state.zoom = state.minZoom;
                state.offsetX = 0;
                state.offsetY = 0;
            }
            zoomSlider.value = String(state.zoom);
            updateZoomLabel();
            clampOffsets();
            updateDimInfo();
        }
        render();
    }

    function updateZoomLabel() {
        const pct = state.minZoom > 0 ? Math.round((state.zoom / state.minZoom) * 100) : 100;
        if (zoomLabel) zoomLabel.textContent = pct + '%';
    }

    function getOutputDims() {
        if (Math.abs(state.ratio - 1) < 0.01) return { w: 600, h: 600 };
        if (Math.abs(state.ratio - 0.75) < 0.02) return { w: 600, h: 800 };
        return { w: 600, h: 900 };
    }

    function updateDimInfo() {
        const out = getOutputDims();
        if (dimInfo) dimInfo.textContent = `Output: ${out.w} × ${out.h} px (JPEG)`;
    }

    function clampOffsets() {
        if (!state.img) return;
        const dims = getRotatedImageDims();
        const drawnW = dims.w * state.zoom;
        const drawnH = dims.h * state.zoom;
        const maxOffsetX = Math.max(0, (drawnW - state.cropRect.w) / 2);
        const maxOffsetY = Math.max(0, (drawnH - state.cropRect.h) / 2);
        state.offsetX = Math.max(-maxOffsetX, Math.min(maxOffsetX, state.offsetX));
        state.offsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, state.offsetY));
    }

    function drawTransformedImage(targetCtx, cx, cy, scale) {
        targetCtx.save();
        targetCtx.translate(cx, cy);
        targetCtx.rotate((state.rotation * Math.PI) / 180);
        targetCtx.scale(state.flipX * scale, scale);
        targetCtx.imageSmoothingEnabled = true;
        targetCtx.imageSmoothingQuality = 'high';
        targetCtx.drawImage(
            state.img,
            -state.img.naturalWidth / 2,
            -state.img.naturalHeight / 2
        );
        targetCtx.restore();
    }

    function render() {
        ctx.clearRect(0, 0, state.stageW, state.stageH);
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, state.stageW, state.stageH);

        if (!state.img) return;

        const cx = state.stageW / 2 + state.offsetX;
        const cy = state.stageH / 2 + state.offsetY;
        drawTransformedImage(ctx, cx, cy, state.zoom);

        // Dark vignette mask outside cropRect
        const cr = state.cropRect;
        ctx.save();
        ctx.fillStyle = 'rgba(2, 6, 23, 0.62)';
        ctx.beginPath();
        ctx.rect(0, 0, state.stageW, state.stageH);
        ctx.rect(cr.x, cr.y, cr.w, cr.h);
        ctx.fill('evenodd');

        // Crisp crop border
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 2;
        ctx.strokeRect(cr.x + 0.5, cr.y + 0.5, cr.w - 1, cr.h - 1);

        // Rule-of-thirds guides
        if (!gridToggle || gridToggle.checked) {
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.35)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(cr.x + cr.w / 3, cr.y);
            ctx.lineTo(cr.x + cr.w / 3, cr.y + cr.h);
            ctx.moveTo(cr.x + (cr.w * 2) / 3, cr.y);
            ctx.lineTo(cr.x + (cr.w * 2) / 3, cr.y + cr.h);
            ctx.moveTo(cr.x, cr.y + cr.h / 3);
            ctx.lineTo(cr.x + cr.w, cr.y + cr.h / 3);
            ctx.moveTo(cr.x, cr.y + (cr.h * 2) / 3);
            ctx.lineTo(cr.x + cr.w, cr.y + (cr.h * 2) / 3);
            ctx.stroke();
        }

        // Corner accent brackets
        const bLen = 16;
        ctx.strokeStyle = '#38bdf8';
        ctx.lineWidth = 3;
        const corners = [
            [cr.x, cr.y, 1, 1],
            [cr.x + cr.w, cr.y, -1, 1],
            [cr.x, cr.y + cr.h, 1, -1],
            [cr.x + cr.w, cr.y + cr.h, -1, -1],
        ];
        corners.forEach(([x, y, dx, dy]) => {
            ctx.beginPath();
            ctx.moveTo(x + dx * bLen, y);
            ctx.lineTo(x, y);
            ctx.lineTo(x, y + dy * bLen);
            ctx.stroke();
        });
        ctx.restore();

        renderPreviews();
    }

    function exportCroppedCanvas(outW, outH) {
        const out = document.createElement('canvas');
        out.width = outW;
        out.height = outH;
        const oCtx = out.getContext('2d');
        oCtx.fillStyle = '#ffffff';
        oCtx.fillRect(0, 0, outW, outH);

        const cr = state.cropRect;
        const scaleFactor = outW / cr.w;
        const relCx = (state.stageW / 2 + state.offsetX - cr.x) * scaleFactor;
        const relCy = (state.stageH / 2 + state.offsetY - cr.y) * scaleFactor;
        drawTransformedImage(oCtx, relCx, relCy, state.zoom * scaleFactor);
        return out;
    }

    function renderPreviews() {
        if (!state.img) return;
        const out = getOutputDims();
        const pH = 96;
        const pW = Math.round(pH * (out.w / out.h));
        const sample = exportCroppedCanvas(pW * 2, pH * 2);

        if (prevRect) {
            prevRect.width = pW;
            prevRect.height = pH;
            const rCtx = prevRect.getContext('2d');
            rCtx.clearRect(0, 0, pW, pH);
            rCtx.drawImage(sample, 0, 0, pW, pH);
        }
        if (prevCircle) {
            prevCircle.width = 64;
            prevCircle.height = 64;
            const cCtx = prevCircle.getContext('2d');
            cCtx.clearRect(0, 0, 64, 64);
            const minSide = Math.min(sample.width, sample.height);
            const sx = (sample.width - minSide) / 2;
            const sy = 0; // fokus bagian atas (wajah) untuk avatar bulat
            cCtx.drawImage(sample, sx, sy, minSide, minSide, 0, 0, 64, 64);
        }
    }

    function setRatio(r) {
        state.ratio = r;
        document.querySelectorAll('#bip-crop-ratio-group .bip-ratio-btn').forEach(btn => {
            const br = parseFloat(btn.getAttribute('data-ratio') || '1');
            const active = Math.abs(br - r) < 0.02;
            btn.className = active
                ? 'bip-ratio-btn px-2 py-2 rounded-xl text-[11px] font-extrabold border bg-primary-600 text-white border-primary-600 cursor-pointer transition-all'
                : 'bip-ratio-btn px-2 py-2 rounded-xl text-[11px] font-extrabold border bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 cursor-pointer transition-all';
        });
        computeLayout(true);
    }

    function openWithFile(file, inputEl, onCropped, defaultRatio) {
        if (!file) return;
        if (!/^image\/(jpeg|jpg|png|webp)$/i.test(file.type || '')) {
            alert('Format file harus berupa gambar JPG, PNG, atau WEBP.');
            if (inputEl) inputEl.value = '';
            return;
        }
        if (state.sourceUrl) {
            try { URL.revokeObjectURL(state.sourceUrl); } catch (_) {}
        }
        state.sourceFile = file;
        state.lastOriginalFile = file;
        state.targetInput = inputEl;
        state.onCropped = onCropped;
        state.rotation = 0;
        state.flipX = 1;
        state.offsetX = 0;
        state.offsetY = 0;
        state.ratio = defaultRatio || 1;

        const img = new Image();
        state.sourceUrl = URL.createObjectURL(file);
        img.onload = function () {
            state.img = img;
            modal.classList.remove('hidden');
            requestAnimationFrame(() => setRatio(state.ratio));
        };
        img.onerror = function () {
            alert('Gagal membaca file gambar. Silakan pilih file foto yang valid.');
            if (inputEl) inputEl.value = '';
        };
        img.src = state.sourceUrl;
    }

    function closeModal(resetInputIfUncropped) {
        modal.classList.add('hidden');
        if (resetInputIfUncropped && state.targetInput) {
            // Jika user membatalkan sebelum menerapkan, kembalikan file terakhir yang sudah dicrop (atau kosongkan)
            if (state.lastCroppedFile && state.targetInput._bipCroppedFile) {
                const dt = new DataTransfer();
                dt.items.add(state.targetInput._bipCroppedFile);
                state.targetInput.files = dt.files;
            } else {
                state.targetInput.value = '';
            }
        }
    }

    // Pointer / Touch Drag Events
    canvas.addEventListener('pointerdown', (e) => {
        state.dragging = true;
        state.lastX = e.clientX;
        state.lastY = e.clientY;
        try { canvas.setPointerCapture(e.pointerId); } catch (_) {}
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!state.dragging) return;
        const dx = e.clientX - state.lastX;
        const dy = e.clientY - state.lastY;
        state.lastX = e.clientX;
        state.lastY = e.clientY;
        state.offsetX += dx;
        state.offsetY += dy;
        clampOffsets();
        render();
    });
    const stopDrag = () => { state.dragging = false; };
    canvas.addEventListener('pointerup', stopDrag);
    canvas.addEventListener('pointercancel', stopDrag);

    // Wheel Zoom
    stageWrap.addEventListener('wheel', (e) => {
        if (modal.classList.contains('hidden') || !state.img) return;
        e.preventDefault();
        const factor = e.deltaY < 0 ? 1.08 : 0.92;
        const maxZ = state.minZoom * 4;
        state.zoom = Math.max(state.minZoom, Math.min(maxZ, state.zoom * factor));
        zoomSlider.value = String(state.zoom);
        updateZoomLabel();
        clampOffsets();
        render();
    }, { passive: false });

    zoomSlider?.addEventListener('input', () => {
        state.zoom = Math.max(state.minZoom, parseFloat(zoomSlider.value || String(state.minZoom)));
        updateZoomLabel();
        clampOffsets();
        render();
    });
    document.getElementById('bip-crop-zoom-in')?.addEventListener('click', () => {
        const maxZ = state.minZoom * 4;
        state.zoom = Math.min(maxZ, state.zoom + (maxZ - state.minZoom) * 0.12);
        zoomSlider.value = String(state.zoom);
        updateZoomLabel();
        clampOffsets();
        render();
    });
    document.getElementById('bip-crop-zoom-out')?.addEventListener('click', () => {
        const maxZ = state.minZoom * 4;
        state.zoom = Math.max(state.minZoom, state.zoom - (maxZ - state.minZoom) * 0.12);
        zoomSlider.value = String(state.zoom);
        updateZoomLabel();
        clampOffsets();
        render();
    });
    document.getElementById('bip-crop-rot-left')?.addEventListener('click', () => {
        state.rotation = (state.rotation - 90) % 360;
        computeLayout(true);
    });
    document.getElementById('bip-crop-rot-right')?.addEventListener('click', () => {
        state.rotation = (state.rotation + 90) % 360;
        computeLayout(true);
    });
    document.getElementById('bip-crop-flip-x')?.addEventListener('click', () => {
        state.flipX = state.flipX * -1;
        render();
    });
    document.getElementById('bip-crop-reset')?.addEventListener('click', () => {
        state.rotation = 0;
        state.flipX = 1;
        state.offsetX = 0;
        state.offsetY = 0;
        computeLayout(true);
    });
    gridToggle?.addEventListener('change', render);

    document.querySelectorAll('#bip-crop-ratio-group .bip-ratio-btn').forEach(btn => {
        btn.addEventListener('click', () => setRatio(parseFloat(btn.getAttribute('data-ratio') || '1')));
    });

    document.getElementById('bip-crop-btn-close')?.addEventListener('click', () => closeModal(true));
    document.getElementById('bip-crop-btn-cancel')?.addEventListener('click', () => closeModal(true));

    document.getElementById('bip-crop-btn-apply')?.addEventListener('click', () => {
        if (!state.img || !state.targetInput) return;
        const out = getOutputDims();
        const resultCanvas = exportCroppedCanvas(out.w, out.h);
        const dataUrl = resultCanvas.toDataURL('image/jpeg', 0.92);

        resultCanvas.toBlob((blob) => {
            if (!blob) return;
            const croppedFile = new File([blob], 'foto_pegawai.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now(),
            });
            const dt = new DataTransfer();
            dt.items.add(croppedFile);
            state.targetInput.files = dt.files;
            state.targetInput._bipCroppedFile = croppedFile;
            state.targetInput._bipOriginalFile = state.lastOriginalFile;
            state.lastCroppedFile = croppedFile;

            if (typeof state.onCropped === 'function') {
                state.onCropped(dataUrl, croppedFile, out);
            }
            closeModal(false);
        }, 'image/jpeg', 0.92);
    });

    window.addEventListener('resize', () => {
        if (!modal.classList.contains('hidden')) {
            computeLayout(false);
        }
    });

    window.BipPhotoCropper = {
        _boundModal: modal,
        attach: function ({ inputId, onCropped, defaultRatio = 1, recropBtnId = null }) {
            const inputEl = document.getElementById(inputId);
            if (!inputEl) return;
            inputEl.addEventListener('change', function (e) {
                const f = e.target.files && e.target.files[0];
                if (!f) return;
                openWithFile(f, inputEl, (dataUrl, file, dims) => {
                    if (recropBtnId) {
                        document.getElementById(recropBtnId)?.classList.remove('hidden');
                    }
                    if (typeof onCropped === 'function') onCropped(dataUrl, file, dims);
                }, defaultRatio);
            });
            if (recropBtnId) {
                const recropBtn = document.getElementById(recropBtnId);
                if (recropBtn) {
                    recropBtn.addEventListener('click', function () {
                        const orig = inputEl._bipOriginalFile || (inputEl.files && inputEl.files[0]);
                        if (orig) {
                            openWithFile(orig, inputEl, onCropped, defaultRatio);
                        }
                    });
                }
            }
        }
    };
})();
</script>
