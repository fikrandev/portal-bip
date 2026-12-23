<?php
/**
 * Partial Tab Pengaturan Kelompok UPA (Drag & Drop Pembina & Anggota - Seperti Grup Mengaji)
 * Mengharapkan: $kelompokList, $pegawaiAll, $unitOptions, $canUpdate, $canCreate, $canDelete
 */
$csrfTokenValue = class_exists('CSRF') ? CSRF::token() : '';
$canEditUpa = !empty($canUpdate) || !empty($canCreate);
$pegawaiPoolData = [];
foreach ($pegawaiAll as $pa) {
    $pegawaiPoolData[] = [
        'id'         => (int)$pa['id'],
        'nama'       => (string)$pa['nama_tampil'],
        'unit_tugas' => (string)($pa['unit_tugas'] ?? 'Yayasan'),
        'jabatan'    => (string)($pa['jabatan'] ?? 'Pegawai'),
        'niy'        => (string)($pa['niy'] ?? ''),
    ];
}
?>
<div class="space-y-5">
    <!-- Info Banner + Tombol Buat Kelompok UPA -->
    <div class="bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white border border-emerald-200 rounded-3xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="space-y-1 text-xs">
            <div class="font-extrabold text-emerald-950 text-sm flex items-center gap-2">
                <span>🕌</span> Pengaturan Kelompok UPA (Drag &amp; Drop)
            </div>
            <p class="text-emerald-900/85">
                Tarik (<strong>drag &amp; drop</strong>) nama guru/pegawai dari daftar sebelah kiri ke kotak <strong>Ketua Kelompok UPA</strong> atau <strong>Anggota UPA</strong> di sebelah kanan.
                Untuk nama <strong>Pembina / Murabbi</strong> dapat ditulis manual melalui form Buat/Edit Kelompok UPA.
                Untuk mengeluarkan atau membatalkan, cukup <strong>tarik kembali ke panel kiri</strong> atau klik tombol <strong>&times;</strong>.
            </p>
        </div>
        <?php if ($canEditUpa): ?>
            <button type="button" onclick="openModalUpaForm(null)"
                    class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md shadow-emerald-600/20 cursor-pointer">
                <span>+</span> Buat Kelompok UPA Baru
            </button>
        <?php endif; ?>
    </div>

    <!-- MAIN 2-COLUMN DRAG & DROP WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- KIRI (4 kolom): DAFTAR GURU / PEGAWAI (POOL + DROP ZONE KELUARKAN) -->
        <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden lg:sticky lg:top-20"
             id="bpiPoolDropZone"
             ondragover="bpiOnPoolDragOver(event)"
             ondragleave="bpiOnPoolDragLeave(event)"
             ondrop="bpiOnPoolDrop(event)">
            <div class="px-4 py-3.5 bg-slate-50 border-b border-slate-200 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">Daftar Guru &amp; Pegawai</h3>
                    <span id="bpiPoolCountBadge" class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold">0</span>
                </div>

                <input type="text" id="bpiPoolSearch" oninput="bpiRenderPool()"
                       placeholder="🔍 Cari nama guru, NIY, atau unit..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">

                <select id="bpiPoolUnit" onchange="bpiRenderPool()" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-[11px] font-semibold text-slate-700">
                    <option value="">Semua Unit Tugas</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>"><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="flex items-center gap-1.5 text-[11px]">
                    <button type="button" id="bpiPoolModeUnassigned" onclick="bpiSetPoolMode('unassigned')" class="flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white cursor-pointer">Belum Masuk UPA</button>
                    <button type="button" id="bpiPoolModeAll" onclick="bpiSetPoolMode('all')" class="flex-1 py-1.5 rounded-xl font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer">Semua Pegawai</button>
                </div>

                <!-- Drop-to-remove hint banner -->
                <div id="bpiPoolRemoveBanner" class="hidden p-3 rounded-2xl border-2 border-dashed border-rose-400 bg-rose-50 text-rose-700 text-center text-xs font-extrabold">
                    🗑️ Lepas di sini untuk mengeluarkan dari Kelompok UPA
                </div>
            </div>

            <div id="bpiPoolList" class="p-3 space-y-2 max-h-[65vh] overflow-y-auto custom-scrollbar"></div>
        </div>

        <!-- KANAN (8 kolom): KARTU-KARTU KELOMPOK UPA -->
        <div class="lg:col-span-8 space-y-4" id="bpiGroupsGrid"></div>
    </div>
</div>

<!-- Toast Feedback -->
<div id="bpiDndToast" class="hidden fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl bg-slate-900 text-white text-xs font-bold shadow-xl flex items-center gap-2"></div>

<!-- MODAL BUAT / EDIT KELOMPOK UPA -->
<?php if ($canEditUpa): ?>
<div id="modalBpiUpaForm" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 bg-emerald-50/80 border-b border-emerald-100 flex items-center justify-between shrink-0">
            <div>
                <h3 id="modalBpiUpaTitle" class="text-sm font-extrabold text-slate-900">🕌 Buat Kelompok UPA Baru</h3>
                <p class="text-[11px] text-slate-500">Atur nama kelompok UPA, ketua (dari data pegawai), pembina (tulis manual), dan jadwal pertemuan BPI.</p>
            </div>
            <button type="button" onclick="closeModalUpaForm()" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-bpi-guru/upa/store') ?>" class="p-6 space-y-3.5 text-xs overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="bpiUpaFormId" value="">

            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Kelompok UPA <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_kelompok" id="bpiUpaFormNama" required placeholder="Contoh: UPA Ikhwan 1 / UPA Akhwat SDIT"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white font-bold">
            </div>

            <div class="p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-1.5">
                <label for="bpiUpaFormKetua" class="block font-extrabold text-emerald-950">👑 Ketua Kelompok UPA (Dari Data Pegawai)</label>
                <select name="ketua_pegawai_id" id="bpiUpaFormKetua"
                        class="searchable-select w-full text-xs"
                        data-size="sm"
                        data-allow-clear="true"
                        data-placeholder="— Cari &amp; pilih Ketua dari data pegawai —"
                        data-search-placeholder="Ketik nama, NIY, atau unit pegawai...">
                    <option value="">— Pilih Ketua dari Data Pegawai (Opsional) —</option>
                    <?php foreach ($pegawaiAll as $pa): ?>
                        <option value="<?= (int)$pa['id'] ?>"
                                data-unit="<?= e($pa['unit_tugas'] ?? 'Yayasan') ?>"
                                data-subtext="<?= e(($pa['jabatan'] ?? 'Pegawai') . (!empty($pa['niy']) ? ' • ' . $pa['niy'] : '')) ?>"><?= e($pa['nama_tampil']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-[10.5px] text-emerald-800/80">Opsional — bisa juga ditentukan dengan drag &amp; drop pegawai ke kotak Ketua.</p>
            </div>

            <div class="p-3.5 rounded-2xl bg-amber-50/60 border border-amber-200 space-y-1.5">
                <label for="bpiUpaFormPembinaManual" class="block font-extrabold text-amber-950">🕌 Pembina / Murabbi UPA (Tulis Manual)</label>
                <input type="text" name="pembina_nama_manual" id="bpiUpaFormPembinaManual"
                       placeholder="Tulis nama pembina, contoh: Ust. H. Ahmad, Lc."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 bg-white text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-400">
                <p class="text-[10.5px] text-amber-800/80">Ketik nama pembina/murabbi secara manual (bisa dari internal maupun eksternal).</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit (Opsional)</label>
                    <select name="unit" id="bpiUpaFormUnit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <option value="">Lintas Unit / Yayasan</option>
                        <?php foreach ($unitOptions as $uo): ?>
                            <option value="<?= e($uo) ?>"><?= e($uo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hari Rutin</label>
                    <select name="jadwal_hari" id="bpiUpaFormHari" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <option value="">— Pilih Hari —</option>
                        <?php foreach (BpiGuruModel::HARI_LIST as $hr): ?>
                            <option value="<?= e($hr) ?>"><?= e($hr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jam / Waktu</label>
                    <input type="text" name="jadwal_waktu" id="bpiUpaFormWaktu" placeholder="15:30 WITA"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lokasi / Tempat (Opsional)</label>
                    <input type="text" name="lokasi" id="bpiUpaFormLokasi" placeholder="Contoh: Masjid / Ruang Guru"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <input type="text" name="keterangan" id="bpiUpaFormKet" placeholder="Catatan kelompok UPA..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModalUpaForm()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">💾 Simpan Kelompok UPA</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const BPI_CSRF_TOKEN = <?= json_encode($csrfTokenValue) ?>;
const BPI_ASSIGN_URL = <?= json_encode(url('kelola-bpi-guru/upa/assign')) ?>;
const BPI_DELETE_URL = <?= json_encode(url('kelola-bpi-guru/upa/delete')) ?>;
const BPI_CAN_UPDATE = <?= $canEditUpa ? 'true' : 'false' ?>;
const BPI_POOL_ALL   = <?= json_encode($pegawaiPoolData, JSON_UNESCAPED_UNICODE) ?>;
let BPI_GROUPS       = <?= json_encode($kelompokList, JSON_UNESCAPED_UNICODE) ?>;
let bpiPoolMode      = 'unassigned';
let bpiDragPayload   = null;

function bpiEsc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function bpiShowToast(msg, isError) {
    const t = document.getElementById('bpiDndToast');
    if (!t) return;
    t.textContent = (isError ? '⚠️ ' : '✓ ') + msg;
    t.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl text-white text-xs font-bold shadow-xl flex items-center gap-2 ' + (isError ? 'bg-rose-600' : 'bg-emerald-700');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.add('hidden'), 2600);
}

function bpiGetRoleMap() {
    const ketuaOf = {};
    const memberOf = {};
    BPI_GROUPS.forEach(g => {
        if (g.ketua && g.ketua.pegawai_id) {
            if (!ketuaOf[g.ketua.pegawai_id]) ketuaOf[g.ketua.pegawai_id] = [];
            ketuaOf[g.ketua.pegawai_id].push(g.nama_kelompok);
        }
        (g.anggota || []).forEach(a => {
            if (!memberOf[a.pegawai_id]) memberOf[a.pegawai_id] = [];
            memberOf[a.pegawai_id].push(g.nama_kelompok);
        });
    });
    return { ketuaOf, memberOf };
}

function bpiSetPoolMode(mode) {
    bpiPoolMode = mode;
    const b1 = document.getElementById('bpiPoolModeUnassigned');
    const b2 = document.getElementById('bpiPoolModeAll');
    if (b1 && b2) {
        if (mode === 'unassigned') {
            b1.className = 'flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white cursor-pointer';
            b2.className = 'flex-1 py-1.5 rounded-xl font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer';
        } else {
            b1.className = 'flex-1 py-1.5 rounded-xl font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer';
            b2.className = 'flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white cursor-pointer';
        }
    }
    bpiRenderPool();
}

function bpiRenderPool() {
    const listEl = document.getElementById('bpiPoolList');
    const cntEl  = document.getElementById('bpiPoolCountBadge');
    const q      = (document.getElementById('bpiPoolSearch')?.value || '').toLowerCase().trim();
    const uFlt   = (document.getElementById('bpiPoolUnit')?.value || '').toLowerCase().trim();
    if (!listEl) return;

    const { ketuaOf, memberOf } = bpiGetRoleMap();
    const filtered = BPI_POOL_ALL.filter(p => {
        const isAssigned = Boolean(ketuaOf[p.id] || memberOf[p.id]);
        if (bpiPoolMode === 'unassigned' && isAssigned) return false;
        if (uFlt && !p.unit_tugas.toLowerCase().includes(uFlt)) return false;
        if (q) {
            const hay = `${p.nama} ${p.niy} ${p.unit_tugas} ${p.jabatan}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    if (cntEl) cntEl.textContent = String(filtered.length);

    if (filtered.length === 0) {
        listEl.innerHTML = `<div class="p-6 text-center text-xs text-slate-400">Tidak ada guru/pegawai pada filter ini.</div>`;
        return;
    }

    listEl.innerHTML = filtered.map(p => {
        const kBadges = (ketuaOf[p.id] || []).map(gn => `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9.5px] font-bold">👑 Ketua: ${bpiEsc(gn)}</span>`).join('');
        const mBadges = (memberOf[p.id] || []).map(gn => `<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9.5px] font-bold">👤 ${bpiEsc(gn)}</span>`).join('');
        return `
            <div draggable="${BPI_CAN_UPDATE ? 'true' : 'false'}"
                 ondragstart="bpiOnDragStart(event, { source: 'pool', pegawai_id: ${p.id}, from_kelompok_id: 0 })"
                 ondragend="bpiOnDragEnd()"
                 class="p-2.5 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-emerald-50/60 hover:border-emerald-300 transition-all flex items-center gap-2.5 ${BPI_CAN_UPDATE ? 'cursor-grab active:cursor-grabbing' : ''}">
                <span class="text-slate-400 font-bold text-sm select-none">⋮⋮</span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate">${bpiEsc(p.nama)}</div>
                    <div class="text-[10px] text-slate-500 truncate">${bpiEsc(p.unit_tugas)} • ${bpiEsc(p.jabatan)}</div>
                    ${(kBadges || mBadges) ? `<div class="flex flex-wrap gap-1 mt-1">${kBadges}${mBadges}</div>` : ''}
                </div>
            </div>
        `;
    }).join('');
}

function bpiRenderGroups() {
    const grid = document.getElementById('bpiGroupsGrid');
    if (!grid) return;

    if (BPI_GROUPS.length === 0) {
        grid.innerHTML = `
            <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-12 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">🕌</div>
                <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Kelompok UPA</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Klik <strong>+ Buat Kelompok UPA Baru</strong> di atas untuk mengisi nama Pembina secara manual, lalu pilih atau tarik (drag &amp; drop) nama guru/pegawai ke kotak <strong>Ketua</strong> dan <strong>Anggota UPA</strong>.
                </p>
            </div>
        `;
        return;
    }

    grid.innerHTML = BPI_GROUPS.map(g => {
        const pembinaInfoHtml = g.pembina_nama_manual ? `
            <div class="px-3 py-2 rounded-xl bg-amber-50/80 border border-amber-200 flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xs font-bold shrink-0">🕌</span>
                <div class="min-w-0 flex-1">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800">Pembina / Murabbi UPA</div>
                    <div class="text-xs font-extrabold text-amber-950 truncate">${bpiEsc(g.pembina_nama_manual)}</div>
                </div>
            </div>
        ` : `
            <div class="px-3 py-2 rounded-xl bg-amber-50/40 border border-dashed border-amber-200 flex items-center justify-between gap-2 text-[11px] text-amber-800/80">
                <span>🕌 <strong>Pembina / Murabbi:</strong> Belum diisi (klik <em>Edit</em> untuk menulis nama pembina)</span>
            </div>
        `;

        const ketuaHtml = g.ketua ? `
            <div draggable="${BPI_CAN_UPDATE ? 'true' : 'false'}"
                 ondragstart="bpiOnDragStart(event, { source: 'ketua', pegawai_id: ${g.ketua.pegawai_id}, from_kelompok_id: ${g.id} })"
                 ondragend="bpiOnDragEnd()"
                 class="p-2.5 rounded-xl bg-emerald-100/70 border border-emerald-300 flex items-center justify-between gap-2 ${BPI_CAN_UPDATE ? 'cursor-grab active:cursor-grabbing' : ''}">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-xs font-bold shrink-0">👑</span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-emerald-950 truncate">${bpiEsc(g.ketua.nama)}</div>
                        <div class="text-[10px] text-emerald-800 truncate">${bpiEsc(g.ketua.unit_tugas)} • Ketua Kelompok UPA</div>
                    </div>
                </div>
                ${BPI_CAN_UPDATE ? `<button type="button" onclick="bpiAssignAction('remove_ketua', ${g.id}, 0, 0)" title="Batalkan Ketua" class="w-6 h-6 rounded-lg bg-white/80 hover:bg-rose-100 text-slate-500 hover:text-rose-600 font-bold text-sm shrink-0 cursor-pointer">&times;</button>` : ''}
            </div>
        ` : `
            <div class="p-3 rounded-xl border-2 border-dashed border-emerald-300/80 bg-emerald-50/40 text-center text-[11px] font-semibold text-emerald-800/80">
                👑 Tarik nama pegawai ke sini untuk dijadikan <strong>Ketua Kelompok UPA</strong> (atau pilih lewat tombol Edit)
            </div>
        `;

        const anggotaList = g.anggota || [];
        const existingIds = new Set(anggotaList.map(a => Number(a.pegawai_id)));
        const availMemberOpts = BPI_POOL_ALL
            .filter(p => !existingIds.has(Number(p.id)))
            .map(p => `<option value="${p.id}">${bpiEsc(p.nama)} (${bpiEsc(p.unit_tugas)})</option>`)
            .join('');

        const anggotaHtml = anggotaList.length > 0 ? anggotaList.map(a => {
            const isKetua = Boolean(g.ketua && Number(a.pegawai_id) === Number(g.ketua.pegawai_id));
            return `
            <div draggable="${BPI_CAN_UPDATE ? 'true' : 'false'}"
                 ondragstart="bpiOnDragStart(event, { source: 'anggota', pegawai_id: ${a.pegawai_id}, from_kelompok_id: ${g.id} })"
                 ondragend="bpiOnDragEnd()"
                 class="px-3 py-2 rounded-xl bg-white border ${isKetua ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200'} hover:border-emerald-300 shadow-2xs flex items-center justify-between gap-2 ${BPI_CAN_UPDATE ? 'cursor-grab active:cursor-grabbing' : ''}">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-slate-300 font-bold text-xs select-none">⋮⋮</span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="text-xs font-bold text-slate-900 truncate">${bpiEsc(a.nama)}</span>
                            ${isKetua ? `<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-extrabold shrink-0">👑 Ketua</span>` : ''}
                        </div>
                        <div class="text-[10px] text-slate-400 truncate">${bpiEsc(a.unit_tugas)} • ${bpiEsc(a.jabatan)}</div>
                    </div>
                </div>
                ${BPI_CAN_UPDATE ? `<div class="flex items-center gap-1 shrink-0">
                    ${!isKetua ? `<button type="button" onclick="bpiAssignAction('set_ketua', ${g.id}, ${a.pegawai_id}, 0)" title="Jadikan Ketua UPA" class="w-6 h-6 rounded-lg bg-slate-50 hover:bg-amber-100 text-slate-400 hover:text-amber-700 font-bold text-xs cursor-pointer">👑</button>` : ''}
                    <button type="button" onclick="bpiAssignAction('remove_anggota', ${g.id}, ${a.pegawai_id}, 0)" title="Keluarkan dari UPA" class="w-6 h-6 rounded-lg bg-slate-50 hover:bg-rose-100 text-slate-400 hover:text-rose-600 font-bold text-sm cursor-pointer">&times;</button>
                </div>` : ''}
            </div>
        `;
        }).join('') : `
            <div class="col-span-full p-4 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 text-center text-[11px] font-semibold text-slate-400">
                👥 Tarik nama guru/pegawai ke sini untuk ditambahkan sebagai <strong>Anggota Kelompok UPA</strong>
            </div>
        `;

        const editPayload = JSON.stringify({
            id: g.id,
            nama_kelompok: g.nama_kelompok,
            ketua_pegawai_id: g.ketua ? g.ketua.pegawai_id : '',
            pembina_nama_manual: g.pembina_nama_manual || '',
            unit: g.unit || '',
            jadwal_hari: g.jadwal_hari || '',
            jadwal_waktu: g.jadwal_waktu || '',
            lokasi: g.lokasi || '',
            keterangan: g.keterangan || ''
        }).replace(/"/g, '&quot;');

        const jadwalStr = [g.jadwal_hari, g.jadwal_waktu, g.lokasi].filter(Boolean).join(' • ');

        return `
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-slate-900 truncate">${bpiEsc(g.nama_kelompok)}</h3>
                            ${g.unit ? `<span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-[10px] font-bold">${bpiEsc(g.unit)}</span>` : ''}
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">${anggotaList.length} Anggota</span>
                        </div>
                        ${jadwalStr ? `<p class="text-[11px] text-slate-500 mt-0.5 truncate">📅 ${bpiEsc(jadwalStr)}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        ${BPI_CAN_UPDATE ? `
                            <button type="button" onclick="openModalInputAbsenBpi(null, ${g.id})" class="px-2.5 py-1 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-[11px] font-extrabold cursor-pointer">✅ Input Absen</button>
                            <button type="button" onclick="openModalUpaForm(${editPayload})" class="px-2.5 py-1 rounded-xl bg-white hover:bg-amber-50 border border-slate-200 text-slate-600 hover:text-amber-800 text-[11px] font-bold cursor-pointer">Edit</button>
                            <form method="POST" action="${BPI_DELETE_URL}" onsubmit="return confirm('Hapus Kelompok UPA ini beserta daftar anggota dan riwayat absensinya?');" class="inline">
                                <input type="hidden" name="csrf_token" value="${bpiEsc(BPI_CSRF_TOKEN)}">
                                <input type="hidden" name="id" value="${g.id}">
                                <button type="submit" class="px-2.5 py-1 rounded-xl bg-white hover:bg-rose-50 border border-slate-200 text-rose-600 text-[11px] font-bold cursor-pointer">Hapus</button>
                            </form>
                        ` : ''}
                    </div>
                </div>

                <div class="p-4 space-y-3.5">
                    <!-- INFO PEMBINA MANUAL -->
                    ${pembinaInfoHtml}

                    <!-- DROP ZONE KETUA -->
                    <div class="rounded-2xl p-2 transition-all bpi-dropzone"
                         ondragover="bpiOnZoneDragOver(event, this, 'ketua')"
                         ondragleave="bpiOnZoneDragLeave(this)"
                         ondrop="bpiOnZoneDrop(event, this, 'ketua', ${g.id})">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800 mb-1.5">Ketua Kelompok UPA (Pegawai)</div>
                        ${ketuaHtml}
                    </div>

                    <!-- DROP ZONE ANGGOTA -->
                    <div class="rounded-2xl p-2.5 bg-slate-50/40 border border-slate-100 transition-all bpi-dropzone"
                         ondragover="bpiOnZoneDragOver(event, this, 'anggota')"
                         ondragleave="bpiOnZoneDragLeave(this)"
                         ondrop="bpiOnZoneDrop(event, this, 'anggota', ${g.id})">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Anggota Kelompok UPA (${anggotaList.length})</div>
                            ${BPI_CAN_UPDATE ? `
                            <div class="flex items-center gap-1.5">
                                <select id="bpiAddMemberSel-${g.id}" class="px-2.5 py-1 rounded-xl border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 max-w-[200px]">
                                    <option value="">+ Pilih Anggota...</option>
                                    ${availMemberOpts}
                                </select>
                                <button type="button" onclick="bpiQuickAddMember(${g.id})" class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">Tambah</button>
                            </div>` : ''}
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            ${anggotaHtml}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function bpiOnDragStart(e, payload) {
    bpiDragPayload = payload;
    e.dataTransfer.effectAllowed = 'move';
    try { e.dataTransfer.setData('text/plain', JSON.stringify(payload)); } catch (_) {}
    if (payload.source === 'ketua' || payload.source === 'anggota') {
        document.getElementById('bpiPoolRemoveBanner')?.classList.remove('hidden');
    }
}

function bpiOnDragEnd() {
    bpiDragPayload = null;
    document.getElementById('bpiPoolRemoveBanner')?.classList.add('hidden');
    document.querySelectorAll('.bpi-dropzone').forEach(el => {
        el.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/70', 'ring-emerald-500', 'bg-emerald-50/70');
    });
    document.getElementById('bpiPoolDropZone')?.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-50/40');
}

function bpiOnZoneDragOver(e, el, targetType) {
    if (!BPI_CAN_UPDATE) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    if (targetType === 'ketua') {
        el.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-50/70');
    } else {
        el.classList.add('ring-2', 'ring-emerald-500', 'bg-emerald-50/70');
    }
}

function bpiOnZoneDragLeave(el) {
    el.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/70', 'ring-emerald-400', 'ring-emerald-500', 'bg-emerald-50/70');
}

function bpiOnZoneDrop(e, el, targetType, targetKelompokId) {
    e.preventDefault();
    bpiOnZoneDragLeave(el);
    let payload = bpiDragPayload;
    if (!payload) {
        try { payload = JSON.parse(e.dataTransfer.getData('text/plain') || 'null'); } catch (_) {}
    }
    if (!payload || !payload.pegawai_id) return;

    if (targetType === 'ketua') {
        bpiAssignAction('set_ketua', targetKelompokId, payload.pegawai_id, payload.source === 'anggota' ? payload.from_kelompok_id : 0);
    } else {
        bpiAssignAction('add_anggota', targetKelompokId, payload.pegawai_id, payload.source === 'anggota' ? payload.from_kelompok_id : 0);
    }
}

function bpiOnPoolDragOver(e) {
    if (!BPI_CAN_UPDATE || !bpiDragPayload) return;
    if (bpiDragPayload.source === 'ketua' || bpiDragPayload.source === 'anggota') {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        document.getElementById('bpiPoolDropZone')?.classList.add('ring-2', 'ring-rose-500', 'bg-rose-50/40');
    }
}

function bpiOnPoolDragLeave() {
    document.getElementById('bpiPoolDropZone')?.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-50/40');
}

function bpiOnPoolDrop(e) {
    e.preventDefault();
    bpiOnPoolDragLeave();
    let payload = bpiDragPayload;
    if (!payload) {
        try { payload = JSON.parse(e.dataTransfer.getData('text/plain') || 'null'); } catch (_) {}
    }
    if (!payload || !payload.from_kelompok_id) return;

    if (payload.source === 'ketua') {
        bpiAssignAction('remove_ketua', payload.from_kelompok_id, 0, 0);
    } else if (payload.source === 'anggota') {
        bpiAssignAction('remove_anggota', payload.from_kelompok_id, payload.pegawai_id, 0);
    }
}

function bpiQuickAddMember(kelompokId) {
    const sel = document.getElementById('bpiAddMemberSel-' + kelompokId);
    const pid = sel ? Number(sel.value) : 0;
    if (!pid) {
        bpiShowToast('Pilih pegawai terlebih dahulu.', true);
        return;
    }
    bpiAssignAction('add_anggota', kelompokId, pid, 0);
}

async function bpiAssignAction(action, kelompokId, pegawaiId, fromKelompokId) {
    const fd = new FormData();
    fd.append('csrf_token', BPI_CSRF_TOKEN);
    fd.append('action', action);
    fd.append('kelompok_id', String(kelompokId || 0));
    fd.append('pegawai_id', String(pegawaiId || 0));
    fd.append('from_kelompok_id', String(fromKelompokId || 0));

    try {
        const res = await fetch(BPI_ASSIGN_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (json && json.success) {
            BPI_GROUPS = json.kelompok || BPI_GROUPS;
            if (typeof BPI_KELOMPOK_DATA !== 'undefined') {
                window.BPI_KELOMPOK_DATA = BPI_GROUPS;
            }
            bpiRenderGroups();
            bpiRenderPool();
            bpiShowToast(json.message || 'Kelompok UPA diperbarui.', false);
        } else {
            bpiShowToast((json && json.message) || 'Gagal menyimpan perubahan.', true);
        }
    } catch (err) {
        bpiShowToast('Koneksi gagal saat menyimpan perubahan UPA.', true);
    }
}

function closeModalUpaForm() {
    if (window.SearchableSelect && typeof window.SearchableSelect.closeAll === 'function') {
        window.SearchableSelect.closeAll();
    }
    const m = document.getElementById('modalBpiUpaForm');
    if (m) m.classList.add('hidden');
}

function openModalUpaForm(existing) {
    const m = document.getElementById('modalBpiUpaForm');
    if (!m) return;
    document.getElementById('modalBpiUpaTitle').textContent = existing ? '✏️ Edit Kelompok UPA' : '🕌 Buat Kelompok UPA Baru';
    document.getElementById('bpiUpaFormId').value = existing ? (existing.id || '') : '';
    document.getElementById('bpiUpaFormNama').value = existing ? (existing.nama_kelompok || '') : '';
    document.getElementById('bpiUpaFormPembinaManual').value = existing ? (existing.pembina_nama_manual || '') : '';
    document.getElementById('bpiUpaFormUnit').value = existing ? (existing.unit || '') : '';
    document.getElementById('bpiUpaFormHari').value = existing ? (existing.jadwal_hari || '') : '';
    document.getElementById('bpiUpaFormWaktu').value = existing ? (existing.jadwal_waktu || '') : '';
    document.getElementById('bpiUpaFormLokasi').value = existing ? (existing.lokasi || '') : '';
    document.getElementById('bpiUpaFormKet').value = existing ? (existing.keterangan || '') : '';
    m.classList.remove('hidden');

    const ketuaSel = document.getElementById('bpiUpaFormKetua');
    const ketuaVal = existing && existing.ketua_pegawai_id ? String(existing.ketua_pegawai_id) : '';
    if (ketuaSel) {
        if (window.SearchableSelect) {
            window.SearchableSelect.init(m);
            window.SearchableSelect.setValue(ketuaSel, ketuaVal);
        } else {
            ketuaSel.value = ketuaVal;
        }
    }
}

// Render initial Drag & Drop workspace
bpiRenderGroups();
bpiRenderPool();
</script>
