<?php
/**
 * Partial Form Lampiran Media Digital RPP:
 * - Link Video YouTube
 * - Upload Gambar Media Pembelajaran
 * - Link / Tautan Lainnya (Canva, Google Drive, Wordwall, Quizizz, dll.)
 *
 * Menggunakan variabel $konten (array) dari create.php / edit.php
 */
$mediaYoutube = isset($konten['media_youtube']) && is_array($konten['media_youtube']) ? $konten['media_youtube'] : [];
$mediaImages  = isset($konten['media_images']) && is_array($konten['media_images']) ? $konten['media_images'] : [];
$mediaLinks   = isset($konten['media_links']) && is_array($konten['media_links']) ? $konten['media_links'] : [];
?>
<div class="pt-4 border-t border-slate-100 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                <span>📎</span> Lampiran Media Digital (YouTube, Gambar &amp; Tautan Lainnya)
            </h3>
            <p class="text-[11px] text-slate-500 mt-0.5">
                Opsional — tambahkan link video YouTube, upload gambar bahan ajar, atau tautan sumber belajar (Canva, Google Drive, Wordwall, Quizizz, dll.).
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- 1. LINK VIDEO YOUTUBE -->
        <div class="p-4 rounded-2xl border border-rose-200/80 bg-rose-50/30 space-y-3 flex flex-col">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-xl bg-rose-600 text-white flex items-center justify-center text-xs font-bold shadow-sm">▶</span>
                    <div>
                        <div class="text-xs font-bold text-rose-950">Link YouTube</div>
                        <div class="text-[10px] text-rose-700/80">Video pembelajaran / stimulus</div>
                    </div>
                </div>
                <button type="button" onclick="rppAddYoutubeRow()" class="px-2.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold transition-colors shadow-sm">
                    + YouTube
                </button>
            </div>

            <div id="rppYoutubeList" class="space-y-2.5 flex-1">
                <?php if (empty($mediaYoutube)): ?>
                    <div class="rpp-yt-row p-2.5 rounded-xl bg-white border border-rose-100 space-y-2">
                        <div class="flex items-center gap-1.5">
                            <input type="text" name="media_youtube_judul[]" value="" placeholder="Judul video (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-rose-500">
                            <button type="button" onclick="rppRemoveMediaRow(this, 'rppYoutubeList', '.rpp-yt-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
                        </div>
                        <input type="text" name="media_youtube_url[]" value="" oninput="rppUpdateYoutubePreview(this)" placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-rose-500">
                        <div class="rpp-yt-preview hidden"></div>
                    </div>
                <?php else: ?>
                    <?php foreach ($mediaYoutube as $yt):
                        $ytUrl = (string)($yt['url'] ?? '');
                        $ytJudul = (string)($yt['judul'] ?? '');
                        $ytId = (string)($yt['video_id'] ?? PerangkatModel::extractYoutubeId($ytUrl));
                    ?>
                        <div class="rpp-yt-row p-2.5 rounded-xl bg-white border border-rose-100 space-y-2">
                            <div class="flex items-center gap-1.5">
                                <input type="text" name="media_youtube_judul[]" value="<?= e($ytJudul) ?>" placeholder="Judul video (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-rose-500">
                                <button type="button" onclick="rppRemoveMediaRow(this, 'rppYoutubeList', '.rpp-yt-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
                            </div>
                            <input type="text" name="media_youtube_url[]" value="<?= e($ytUrl) ?>" oninput="rppUpdateYoutubePreview(this)" placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-rose-500">
                            <div class="rpp-yt-preview <?= $ytId ? '' : 'hidden' ?>">
                                <?php if ($ytId): ?>
                                    <div class="flex items-center gap-2 p-1.5 rounded-lg bg-rose-50/70 border border-rose-100">
                                        <img src="https://img.youtube.com/vi/<?= e($ytId) ?>/mqdefault.jpg" alt="Thumbnail YouTube" class="w-16 h-10 object-cover rounded-md shrink-0 bg-slate-200">
                                        <div class="min-w-0">
                                            <div class="text-[10px] font-bold text-rose-700">Video YouTube terdeteksi</div>
                                            <a href="<?= e($ytUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-[10px] text-slate-500 hover:text-rose-600 underline truncate block">Buka video &nearr;</a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. UPLOAD GAMBAR MEDIA -->
        <div class="p-4 rounded-2xl border border-emerald-200/80 bg-emerald-50/30 space-y-3 flex flex-col">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shadow-sm">🖼</span>
                    <div>
                        <div class="text-xs font-bold text-emerald-950">Upload Gambar</div>
                        <div class="text-[10px] text-emerald-700/80">JPG, PNG, WEBP, GIF (Maks 5MB)</div>
                    </div>
                </div>
                <button type="button" onclick="rppAddImageRow()" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors shadow-sm">
                    + Gambar
                </button>
            </div>

            <?php if (!empty($mediaImages)): ?>
                <div class="space-y-2" id="rppExistingImages">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Gambar Tersimpan (<?= count($mediaImages) ?>)</div>
                    <?php foreach ($mediaImages as $img):
                        $imgPath = (string)($img['path'] ?? '');
                        if ($imgPath === '') continue;
                        $imgCaption = (string)($img['caption'] ?? '');
                    ?>
                        <div class="rpp-existing-img-row p-2 rounded-xl bg-white border border-emerald-200/80 flex items-center gap-2.5">
                            <input type="hidden" name="media_existing_image_path[]" value="<?= e($imgPath) ?>">
                            <a href="<?= url($imgPath) ?>" target="_blank" rel="noopener noreferrer" class="shrink-0">
                                <img src="<?= url($imgPath) ?>" alt="<?= e($imgCaption ?: 'Gambar Media') ?>" class="w-14 h-14 object-cover rounded-lg border border-slate-200 bg-slate-100">
                            </a>
                            <div class="flex-1 min-w-0 space-y-1">
                                <input type="text" name="media_existing_image_caption[]" value="<?= e($imgCaption) ?>" placeholder="Keterangan gambar (opsional)" class="w-full px-2.5 py-1 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                <div class="text-[10px] text-slate-400 truncate"><?= e($img['original_name'] ?? basename($imgPath)) ?></div>
                            </div>
                            <button type="button" onclick="this.closest('.rpp-existing-img-row').remove()" title="Hapus gambar ini" class="px-2 py-1 rounded-lg text-[10px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 shrink-0">
                                Hapus
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div id="rppImageUploadList" class="space-y-2.5 flex-1">
                <div class="rpp-img-row p-2.5 rounded-xl bg-white border border-emerald-100 space-y-2">
                    <div class="flex items-center gap-1.5">
                        <input type="file" name="media_images[]" accept="image/jpeg,image/png,image/webp,image/gif" onchange="rppPreviewImageFile(this)" class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                        <button type="button" onclick="rppRemoveMediaRow(this, 'rppImageUploadList', '.rpp-img-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
                    </div>
                    <input type="text" name="media_image_caption[]" value="" placeholder="Keterangan gambar (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    <div class="rpp-img-preview hidden"></div>
                </div>
            </div>
        </div>

        <!-- 3. LINK / TAUTAN LAINNYA -->
        <div class="p-4 rounded-2xl border border-sky-200/80 bg-sky-50/30 space-y-3 flex flex-col">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-xl bg-sky-600 text-white flex items-center justify-center text-xs font-bold shadow-sm">🔗</span>
                    <div>
                        <div class="text-xs font-bold text-sky-950">Link Lainnya</div>
                        <div class="text-[10px] text-sky-700/80">Canva, Drive, Wordwall, Quizizz, Web</div>
                    </div>
                </div>
                <button type="button" onclick="rppAddLinkRow()" class="px-2.5 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold transition-colors shadow-sm">
                    + Tautan
                </button>
            </div>

            <div id="rppLinkList" class="space-y-2.5 flex-1">
                <?php if (empty($mediaLinks)): ?>
                    <div class="rpp-link-row p-2.5 rounded-xl bg-white border border-sky-100 space-y-2">
                        <div class="flex items-center gap-1.5">
                            <input type="text" name="media_link_judul[]" value="" placeholder="Nama tautan (mis: Slide Canva / LKPD)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-sky-500">
                            <button type="button" onclick="rppRemoveMediaRow(this, 'rppLinkList', '.rpp-link-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
                        </div>
                        <input type="text" name="media_link_url[]" value="" placeholder="https://drive.google.com/... atau link lainnya" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-sky-500">
                    </div>
                <?php else: ?>
                    <?php foreach ($mediaLinks as $lnk): ?>
                        <div class="rpp-link-row p-2.5 rounded-xl bg-white border border-sky-100 space-y-2">
                            <div class="flex items-center gap-1.5">
                                <input type="text" name="media_link_judul[]" value="<?= e($lnk['judul'] ?? '') ?>" placeholder="Nama tautan (mis: Slide Canva / LKPD)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-sky-500">
                                <button type="button" onclick="rppRemoveMediaRow(this, 'rppLinkList', '.rpp-link-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
                            </div>
                            <input type="text" name="media_link_url[]" value="<?= e($lnk['url'] ?? '') ?>" placeholder="https://drive.google.com/... atau link lainnya" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-sky-500">
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function rppExtractYoutubeId(url) {
    if (!url) return null;
    const match = url.trim().match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/))([A-Za-z0-9_-]{11})/i);
    return match ? match[1] : null;
}

function rppUpdateYoutubePreview(input) {
    const row = input.closest('.rpp-yt-row');
    if (!row) return;
    const preview = row.querySelector('.rpp-yt-preview');
    if (!preview) return;
    const ytId = rppExtractYoutubeId(input.value);
    if (ytId) {
        preview.classList.remove('hidden');
        preview.innerHTML = `
            <div class="flex items-center gap-2 p-1.5 rounded-lg bg-rose-50/70 border border-rose-100">
                <img src="https://img.youtube.com/vi/${ytId}/mqdefault.jpg" alt="Thumbnail YouTube" class="w-16 h-10 object-cover rounded-md shrink-0 bg-slate-200">
                <div class="min-w-0">
                    <div class="text-[10px] font-bold text-rose-700">Video YouTube terdeteksi</div>
                    <div class="text-[10px] text-slate-500 truncate">ID: ${ytId}</div>
                </div>
            </div>
        `;
    } else {
        preview.classList.add('hidden');
        preview.innerHTML = '';
    }
}

function rppPreviewImageFile(input) {
    const row = input.closest('.rpp-img-row');
    if (!row) return;
    const preview = row.querySelector('.rpp-img-preview');
    if (!preview) return;
    const file = input.files && input.files[0];
    if (!file) {
        preview.classList.add('hidden');
        preview.innerHTML = '';
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        alert('Ukuran gambar maksimal 5 MB. Silakan pilih file yang lebih kecil.');
        input.value = '';
        preview.classList.add('hidden');
        preview.innerHTML = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function (e) {
        preview.classList.remove('hidden');
        preview.innerHTML = `
            <div class="flex items-center gap-2 p-1.5 rounded-lg bg-emerald-50/70 border border-emerald-100">
                <img src="${e.target.result}" alt="Preview" class="w-14 h-12 object-cover rounded-md shrink-0 border border-emerald-200 bg-white">
                <div class="min-w-0">
                    <div class="text-[10px] font-bold text-emerald-800 truncate">${file.name.replace(/</g, '&lt;')}</div>
                    <div class="text-[10px] text-slate-500">${(file.size / 1024).toFixed(0)} KB — siap diupload</div>
                </div>
            </div>
        `;
    };
    reader.readAsDataURL(file);
}

function rppAddYoutubeRow() {
    const list = document.getElementById('rppYoutubeList');
    const div = document.createElement('div');
    div.className = 'rpp-yt-row p-2.5 rounded-xl bg-white border border-rose-100 space-y-2';
    div.innerHTML = `
        <div class="flex items-center gap-1.5">
            <input type="text" name="media_youtube_judul[]" value="" placeholder="Judul video (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-rose-500">
            <button type="button" onclick="rppRemoveMediaRow(this, 'rppYoutubeList', '.rpp-yt-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
        </div>
        <input type="text" name="media_youtube_url[]" value="" oninput="rppUpdateYoutubePreview(this)" placeholder="https://www.youtube.com/watch?v=... atau https://youtu.be/..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-rose-500">
        <div class="rpp-yt-preview hidden"></div>
    `;
    list.appendChild(div);
}

function rppAddImageRow() {
    const list = document.getElementById('rppImageUploadList');
    const div = document.createElement('div');
    div.className = 'rpp-img-row p-2.5 rounded-xl bg-white border border-emerald-100 space-y-2';
    div.innerHTML = `
        <div class="flex items-center gap-1.5">
            <input type="file" name="media_images[]" accept="image/jpeg,image/png,image/webp,image/gif" onchange="rppPreviewImageFile(this)" class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
            <button type="button" onclick="rppRemoveMediaRow(this, 'rppImageUploadList', '.rpp-img-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
        </div>
        <input type="text" name="media_image_caption[]" value="" placeholder="Keterangan gambar (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-emerald-500">
        <div class="rpp-img-preview hidden"></div>
    `;
    list.appendChild(div);
}

function rppAddLinkRow() {
    const list = document.getElementById('rppLinkList');
    const div = document.createElement('div');
    div.className = 'rpp-link-row p-2.5 rounded-xl bg-white border border-sky-100 space-y-2';
    div.innerHTML = `
        <div class="flex items-center gap-1.5">
            <input type="text" name="media_link_judul[]" value="" placeholder="Nama tautan (mis: Slide Canva / LKPD)" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50/60 focus:outline-none focus:ring-1 focus:ring-sky-500">
            <button type="button" onclick="rppRemoveMediaRow(this, 'rppLinkList', '.rpp-link-row')" title="Hapus" class="w-7 h-7 shrink-0 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 font-bold text-base">&times;</button>
        </div>
        <input type="text" name="media_link_url[]" value="" placeholder="https://drive.google.com/... atau link lainnya" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-sky-500">
    `;
    list.appendChild(div);
}

function rppRemoveMediaRow(btn, listId, rowSelector) {
    const list = document.getElementById(listId);
    const rows = list ? list.querySelectorAll(rowSelector) : [];
    const row = btn.closest(rowSelector);
    if (!row) return;
    if (rows.length > 1) {
        row.remove();
    } else {
        row.querySelectorAll('input').forEach(inp => { inp.value = ''; });
        const prev = row.querySelector('.rpp-yt-preview, .rpp-img-preview');
        if (prev) {
            prev.classList.add('hidden');
            prev.innerHTML = '';
        }
    }
}
</script>
