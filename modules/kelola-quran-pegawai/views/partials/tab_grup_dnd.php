<?php
/**
 * Partial Tab Pengaturan Grup Qur'an Pegawai (Drag & Drop Ketua & Anggota)
 * Mengharapkan: $grupList, $pegawaiAll, $unitOptions, $canUpdate
 */
$csrfTokenValue = class_exists('CSRF') ? CSRF::token() : '';
$pegawaiPoolData = [];
foreach ($pegawaiAll as $pa) {
    $pegawaiPoolData[] = [
        'id'          => (int)$pa['id'],
        'nama'        => (string)$pa['nama_tampil'],
        'unit_tugas'  => (string)($pa['unit_tugas'] ?? '-'),
        'jabatan'     => (string)($pa['jabatan'] ?? '-'),
        'status_norm' => (string)($pa['status_norm'] ?? 'Tetap'),
    ];
}
?>
<div class="space-y-5">
    <!-- Info Banner + Buat Grup -->
    <div class="bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white border border-emerald-200 rounded-3xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div class="space-y-1 text-xs">
            <div class="font-extrabold text-emerald-950 text-sm flex items-center gap-2">
                <span>👑</span> Pengaturan Grup Qur'an Pegawai
            </div>
            <p class="text-emerald-900/80">
                Buat grup baru dengan memilih <strong>Ketua Grup</strong>, lalu masukkan nama pegawai ke dalam daftar <strong>Anggota Grup</strong> (bisa tarik langsung atau klik tombol <strong>&times;</strong> untuk mengeluarkan).
                Ketua yang ditunjuk otomatis dapat menginput setoran hafalan seluruh anggotanya melalui <strong>Portal Mobile</strong>.
            </p>
        </div>
        <?php if ($canUpdate): ?>
            <button type="button" onclick="openModalGrupForm()"
                    class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 cursor-pointer">
                <span>+</span> Buat Grup Qur'an Baru
            </button>
        <?php endif; ?>
    </div>

    <!-- MAIN 2-COLUMN DRAG & DROP WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- KIRI (4 kolom): DAFTAR PEGAWAI (POOL + DROP ZONE KELUARKAN) -->
        <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden lg:sticky lg:top-20"
             id="qpPoolDropZone"
             ondragover="qpOnPoolDragOver(event)"
             ondragleave="qpOnPoolDragLeave(event)"
             ondrop="qpOnPoolDrop(event)">
            <div class="px-4 py-3.5 bg-slate-50 border-b border-slate-200 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-800">Daftar Pegawai</h3>
                    <span id="qpPoolCountBadge" class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold">0</span>
                </div>

                <input type="text" id="qpPoolSearch" oninput="qpRenderPool()"
                       placeholder="Cari nama pegawai atau unit..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500">

                <div class="flex items-center gap-1.5 text-[11px]">
                    <button type="button" id="qpPoolModeUnassigned" onclick="qpSetPoolMode('unassigned')" class="flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white cursor-pointer">Belum Masuk Grup</button>
                    <button type="button" id="qpPoolModeAll" onclick="qpSetPoolMode('all')" class="flex-1 py-1.5 rounded-xl font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer">Semua Pegawai</button>
                </div>

                <!-- Drop-to-remove hint banner (appears while dragging a member/ketua out of a group) -->
                <div id="qpPoolRemoveBanner" class="hidden p-3 rounded-2xl border-2 border-dashed border-rose-400 bg-rose-50 text-rose-700 text-center text-xs font-extrabold">
                    🗑️ Lepas di sini untuk membatalkan / mengeluarkan dari grup
                </div>
            </div>

            <div id="qpPoolList" class="p-3 space-y-2 max-h-[65vh] overflow-y-auto custom-scrollbar"></div>
        </div>

        <!-- KANAN (8 kolom): KARTU-KARTU GRUP QUR'AN -->
        <div class="lg:col-span-8 space-y-4" id="qpGroupsGrid"></div>
    </div>
</div>

<!-- Toast Feedback -->
<div id="qpDndToast" class="hidden fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl bg-slate-900 text-white text-xs font-bold shadow-xl flex items-center gap-2"></div>

<!-- MODAL BUAT / EDIT GRUP QUR'AN -->
<?php if ($canUpdate): ?>
<div id="modalQpGrupForm" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-md shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between">
            <h3 id="modalQpGrupTitle" class="text-sm font-extrabold text-slate-900">Buat Grup Qur'an Baru</h3>
            <button type="button" onclick="document.getElementById('modalQpGrupForm').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="<?= url('kelola-quran-pegawai/grup/store') ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="qpGrupFormId" value="">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Grup / Halaqoh <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_grup" id="qpGrupFormNama" required placeholder="Contoh: Halaqoh Ikhwan 1 / Grup Tahfidz SDIT"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Ketua Grup (Penginput Setoran Portal Mobile) <span class="text-rose-500">*</span></label>
                <input type="text" id="qpGrupKetuaFilter" oninput="qpFilterKetuaSelect(this.value)" placeholder="Cari nama calon ketua..."
                       class="w-full px-3 py-1.5 mb-1.5 rounded-xl border border-slate-200 bg-white text-[11px] focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <select name="ketua_pegawai_id" id="qpGrupFormKetua" required
                        class="w-full px-3 py-2.5 rounded-xl border border-amber-300 bg-amber-50/60 font-bold text-slate-900">
                    <option value="">-- Pilih Ketua Grup --</option>
                    <?php foreach ($pegawaiAll as $pa): ?>
                        <option value="<?= (int)$pa['id'] ?>"><?= e($pa['nama_tampil']) ?> — <?= e($pa['unit_tugas'] ?? '-') ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="text-[10.5px] text-amber-800 mt-1">
                    👑 Hanya Ketua Grup yang dipilih yang dapat menginput setoran hafalan anggota grupnya di akun Portal Mobile.
                </p>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Unit (Opsional)</label>
                <select name="unit" id="qpGrupFormUnit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Lintas Unit / Yayasan</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>"><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan / Jadwal Setoran (Opsional)</label>
                <input type="text" name="keterangan" id="qpGrupFormKet" placeholder="Contoh: Setoran setiap Selasa & Kamis ba'da Ashar"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalQpGrupForm').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Simpan Grup</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const QP_CSRF_TOKEN  = <?= json_encode($csrfTokenValue) ?>;
const QP_ASSIGN_URL  = <?= json_encode(url('kelola-quran-pegawai/grup/assign')) ?>;
const QP_DELETE_URL  = <?= json_encode(url('kelola-quran-pegawai/grup/delete')) ?>;
const QP_CAN_UPDATE  = <?= $canUpdate ? 'true' : 'false' ?>;
const QP_POOL_ALL    = <?= json_encode($pegawaiPoolData, JSON_UNESCAPED_UNICODE) ?>;
let QP_GROUPS        = <?= json_encode($grupList, JSON_UNESCAPED_UNICODE) ?>;
let qpPoolMode       = 'unassigned';
let qpDragPayload    = null;

function qpEsc(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function qpShowToast(msg, isError) {
    const t = document.getElementById('qpDndToast');
    if (!t) return;
    t.textContent = (isError ? '⚠️ ' : '✓ ') + msg;
    t.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-2xl text-white text-xs font-bold shadow-xl flex items-center gap-2 ' + (isError ? 'bg-rose-600' : 'bg-emerald-700');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.add('hidden'), 2600);
}

function qpGetRoleMap() {
    const ketuaOf = {};
    const memberOf = {};
    QP_GROUPS.forEach(g => {
        if (g.ketua && g.ketua.pegawai_id) {
            if (!ketuaOf[g.ketua.pegawai_id]) ketuaOf[g.ketua.pegawai_id] = [];
            ketuaOf[g.ketua.pegawai_id].push(g.nama_grup);
        }
        (g.anggota || []).forEach(a => {
            if (!memberOf[a.pegawai_id]) memberOf[a.pegawai_id] = [];
            memberOf[a.pegawai_id].push(g.nama_grup);
        });
    });
    return { ketuaOf, memberOf };
}

function qpSetPoolMode(mode) {
    qpPoolMode = mode;
    const b1 = document.getElementById('qpPoolModeUnassigned');
    const b2 = document.getElementById('qpPoolModeAll');
    if (b1 && b2) {
        if (mode === 'unassigned') {
            b1.className = 'flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white cursor-pointer';
            b2.className = 'flex-1 py-1.5 rounded-xl font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer';
        } else {
            b1.className = 'flex-1 py-1.5 rounded-xl font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer';
            b2.className = 'flex-1 py-1.5 rounded-xl font-bold bg-emerald-600 text-white cursor-pointer';
        }
    }
    qpRenderPool();
}

function qpRenderPool() {
    const listEl = document.getElementById('qpPoolList');
    const cntEl  = document.getElementById('qpPoolCountBadge');
    const q      = (document.getElementById('qpPoolSearch')?.value || '').toLowerCase().trim();
    if (!listEl) return;

    const { ketuaOf, memberOf } = qpGetRoleMap();
    const filtered = QP_POOL_ALL.filter(p => {
        const isAssigned = Boolean(ketuaOf[p.id] || memberOf[p.id]);
        if (qpPoolMode === 'unassigned' && isAssigned) return false;
        if (q) {
            const hay = `${p.nama} ${p.unit_tugas} ${p.jabatan} ${p.status_norm}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    if (cntEl) cntEl.textContent = String(filtered.length);

    if (filtered.length === 0) {
        listEl.innerHTML = `<div class="p-6 text-center text-xs text-slate-400">Tidak ada pegawai pada filter ini.</div>`;
        return;
    }

    listEl.innerHTML = filtered.map(p => {
        const kBadges = (ketuaOf[p.id] || []).map(gn => `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9.5px] font-bold">👑 ${qpEsc(gn)}</span>`).join('');
        const mBadges = (memberOf[p.id] || []).map(gn => `<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9.5px] font-bold">👤 ${qpEsc(gn)}</span>`).join('');
        return `
            <div draggable="${QP_CAN_UPDATE ? 'true' : 'false'}"
                 ondragstart="qpOnDragStart(event, { source: 'pool', pegawai_id: ${p.id}, from_grup_id: 0 })"
                 ondragend="qpOnDragEnd()"
                 class="p-2.5 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-emerald-50/60 hover:border-emerald-300 transition-all flex items-center gap-2.5 ${QP_CAN_UPDATE ? 'cursor-grab active:cursor-grabbing' : ''}">
                <span class="text-slate-400 font-bold text-sm select-none">⋮⋮</span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate">${qpEsc(p.nama)}</div>
                    <div class="text-[10px] text-slate-500 truncate">${qpEsc(p.unit_tugas)} • ${qpEsc(p.status_norm)}</div>
                    ${(kBadges || mBadges) ? `<div class="flex flex-wrap gap-1 mt-1">${kBadges}${mBadges}</div>` : ''}
                </div>
            </div>
        `;
    }).join('');
}

function qpRenderGroups() {
    const grid = document.getElementById('qpGroupsGrid');
    if (!grid) return;

    if (QP_GROUPS.length === 0) {
        grid.innerHTML = `
            <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-12 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">🕌</div>
                <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Grup Qur'an Pegawai</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Klik <strong>+ Buat Grup Qur'an Baru</strong> di atas, pilih <strong>Ketua Grup</strong>, lalu tambahkan <strong>Anggota Grup</strong>.
                </p>
            </div>
        `;
        return;
    }

    grid.innerHTML = QP_GROUPS.map(g => {
        const ketuaHtml = g.ketua ? `
            <div draggable="${QP_CAN_UPDATE ? 'true' : 'false'}"
                 ondragstart="qpOnDragStart(event, { source: 'ketua', pegawai_id: ${g.ketua.pegawai_id}, from_grup_id: ${g.id} })"
                 ondragend="qpOnDragEnd()"
                 class="p-2.5 rounded-xl bg-amber-100/80 border border-amber-300 flex items-center justify-between gap-2 ${QP_CAN_UPDATE ? 'cursor-grab active:cursor-grabbing' : ''}">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xs font-bold shrink-0">👑</span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-amber-950 truncate">${qpEsc(g.ketua.nama)}</div>
                        <div class="text-[10px] text-amber-800 truncate">${qpEsc(g.ketua.unit_tugas)} • Penginput Hafalan Anggota</div>
                    </div>
                </div>
                ${QP_CAN_UPDATE ? `<button type="button" onclick="qpAssignAction('remove_ketua', ${g.id}, 0, 0)" title="Batalkan Ketua" class="w-6 h-6 rounded-lg bg-white/80 hover:bg-rose-100 text-slate-500 hover:text-rose-600 font-bold text-sm shrink-0 cursor-pointer">&times;</button>` : ''}
            </div>
        ` : `
            <div class="p-3 rounded-xl border-2 border-dashed border-amber-300/80 bg-amber-50/40 text-center text-[11px] font-semibold text-amber-800/80">
                👑 Tarik nama pegawai ke sini untuk dijadikan <strong>Ketua Grup</strong>
            </div>
        `;

        const anggotaList = g.anggota || [];
        const existingIds = new Set(anggotaList.map(a => Number(a.pegawai_id)));
        if (g.ketua && g.ketua.pegawai_id) existingIds.add(Number(g.ketua.pegawai_id));
        const availMemberOpts = QP_POOL_ALL
            .filter(p => !existingIds.has(Number(p.id)))
            .map(p => `<option value="${p.id}">${qpEsc(p.nama)} (${qpEsc(p.unit_tugas)})</option>`)
            .join('');

        const anggotaHtml = anggotaList.length > 0 ? anggotaList.map(a => `
            <div draggable="${QP_CAN_UPDATE ? 'true' : 'false'}"
                 ondragstart="qpOnDragStart(event, { source: 'anggota', pegawai_id: ${a.pegawai_id}, from_grup_id: ${g.id} })"
                 ondragend="qpOnDragEnd()"
                 class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-emerald-300 shadow-2xs flex items-center justify-between gap-2 ${QP_CAN_UPDATE ? 'cursor-grab active:cursor-grabbing' : ''}">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-slate-300 font-bold text-xs select-none">⋮⋮</span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">${qpEsc(a.nama)}</div>
                        <div class="text-[10px] text-slate-400 truncate">${qpEsc(a.unit_tugas)} • ${qpEsc(a.status_norm)}</div>
                    </div>
                </div>
                ${QP_CAN_UPDATE ? `<button type="button" onclick="qpAssignAction('remove_anggota', ${g.id}, ${a.pegawai_id}, 0)" title="Keluarkan dari grup" class="w-6 h-6 rounded-lg bg-slate-50 hover:bg-rose-100 text-slate-400 hover:text-rose-600 font-bold text-sm shrink-0 cursor-pointer">&times;</button>` : ''}
            </div>
        `).join('') : `
            <div class="col-span-full p-4 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 text-center text-[11px] font-semibold text-slate-400">
                👥 Tarik nama pegawai ke sini untuk ditambahkan sebagai <strong>Anggota Grup</strong>
            </div>
        `;

        const editPayload = JSON.stringify({
            id: g.id,
            nama_grup: g.nama_grup,
            ketua_pegawai_id: g.ketua ? g.ketua.pegawai_id : '',
            unit: g.unit || '',
            keterangan: g.keterangan || ''
        }).replace(/"/g, '&quot;');

        return `
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-slate-900 truncate">${qpEsc(g.nama_grup)}</h3>
                            ${g.unit ? `<span class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 text-[10px] font-bold">${qpEsc(g.unit)}</span>` : ''}
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">${anggotaList.length} Anggota</span>
                        </div>
                        ${g.keterangan ? `<p class="text-[11px] text-slate-500 mt-0.5 truncate">${qpEsc(g.keterangan)}</p>` : ''}
                    </div>
                    ${QP_CAN_UPDATE ? `
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="openModalGrupForm(${editPayload})" class="px-2.5 py-1 rounded-xl bg-white hover:bg-amber-50 border border-slate-200 text-slate-600 hover:text-amber-800 text-[11px] font-bold cursor-pointer">Edit</button>
                        <form method="POST" action="${QP_DELETE_URL}" onsubmit="return confirm('Hapus grup ini beserta daftar anggotanya?');" class="inline">
                            <input type="hidden" name="csrf_token" value="${qpEsc(QP_CSRF_TOKEN)}">
                            <input type="hidden" name="id" value="${g.id}">
                            <button type="submit" class="px-2.5 py-1 rounded-xl bg-white hover:bg-rose-50 border border-slate-200 text-rose-600 text-[11px] font-bold cursor-pointer">Hapus</button>
                        </form>
                    </div>` : ''}
                </div>

                <div class="p-4 space-y-3.5">
                    <!-- DROP ZONE KETUA -->
                    <div class="rounded-2xl p-2 transition-all qp-dropzone"
                         ondragover="qpOnZoneDragOver(event, this, 'ketua')"
                         ondragleave="qpOnZoneDragLeave(this)"
                         ondrop="qpOnZoneDrop(event, this, 'ketua', ${g.id})">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800 mb-1.5">Ketua Grup (Bisa Input Hafalan Anggota)</div>
                        ${ketuaHtml}
                    </div>

                    <!-- DROP ZONE ANGGOTA -->
                    <div class="rounded-2xl p-2.5 bg-slate-50/40 border border-slate-100 transition-all qp-dropzone"
                         ondragover="qpOnZoneDragOver(event, this, 'anggota')"
                         ondragleave="qpOnZoneDragLeave(this)"
                         ondrop="qpOnZoneDrop(event, this, 'anggota', ${g.id})">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Anggota Grup (${anggotaList.length})</div>
                            ${QP_CAN_UPDATE ? `
                            <div class="flex items-center gap-1.5">
                                <select id="qpAddMemberSel-${g.id}" class="px-2.5 py-1 rounded-xl border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 max-w-[200px]">
                                    <option value="">+ Pilih Anggota...</option>
                                    ${availMemberOpts}
                                </select>
                                <button type="button" onclick="qpQuickAddMember(${g.id})" class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">Tambah</button>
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

function qpOnDragStart(e, payload) {
    qpDragPayload = payload;
    e.dataTransfer.effectAllowed = 'move';
    try { e.dataTransfer.setData('text/plain', JSON.stringify(payload)); } catch (_) {}
    if (payload.source === 'ketua' || payload.source === 'anggota') {
        document.getElementById('qpPoolRemoveBanner')?.classList.remove('hidden');
    }
}

function qpOnDragEnd() {
    qpDragPayload = null;
    document.getElementById('qpPoolRemoveBanner')?.classList.add('hidden');
    document.querySelectorAll('.qp-dropzone').forEach(el => {
        el.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/70', 'ring-emerald-500', 'bg-emerald-50/70');
    });
    document.getElementById('qpPoolDropZone')?.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-50/40');
}

function qpOnZoneDragOver(e, el, targetType) {
    if (!QP_CAN_UPDATE) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    if (targetType === 'ketua') {
        el.classList.add('ring-2', 'ring-amber-400', 'bg-amber-50/70');
    } else {
        el.classList.add('ring-2', 'ring-emerald-500', 'bg-emerald-50/70');
    }
}

function qpOnZoneDragLeave(el) {
    el.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/70', 'ring-emerald-500', 'bg-emerald-50/70');
}

function qpOnZoneDrop(e, el, targetType, targetGrupId) {
    e.preventDefault();
    qpOnZoneDragLeave(el);
    let payload = qpDragPayload;
    if (!payload) {
        try { payload = JSON.parse(e.dataTransfer.getData('text/plain') || 'null'); } catch (_) {}
    }
    if (!payload || !payload.pegawai_id) return;

    if (targetType === 'ketua') {
        qpAssignAction('set_ketua', targetGrupId, payload.pegawai_id, payload.source === 'anggota' ? payload.from_grup_id : 0);
    } else {
        qpAssignAction('add_anggota', targetGrupId, payload.pegawai_id, payload.source === 'anggota' ? payload.from_grup_id : 0);
    }
}

function qpOnPoolDragOver(e) {
    if (!QP_CAN_UPDATE || !qpDragPayload) return;
    if (qpDragPayload.source === 'ketua' || qpDragPayload.source === 'anggota') {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        document.getElementById('qpPoolDropZone')?.classList.add('ring-2', 'ring-rose-500', 'bg-rose-50/40');
    }
}

function qpOnPoolDragLeave() {
    document.getElementById('qpPoolDropZone')?.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-50/40');
}

function qpOnPoolDrop(e) {
    e.preventDefault();
    qpOnPoolDragLeave();
    let payload = qpDragPayload;
    if (!payload) {
        try { payload = JSON.parse(e.dataTransfer.getData('text/plain') || 'null'); } catch (_) {}
    }
    if (!payload || !payload.from_grup_id) return;

    if (payload.source === 'ketua') {
        qpAssignAction('remove_ketua', payload.from_grup_id, 0, 0);
    } else if (payload.source === 'anggota') {
        qpAssignAction('remove_anggota', payload.from_grup_id, payload.pegawai_id, 0);
    }
}

async function qpAssignAction(action, grupId, pegawaiId, fromGrupId) {
    const fd = new FormData();
    fd.append('csrf_token', QP_CSRF_TOKEN);
    fd.append('action', action);
    fd.append('grup_id', String(grupId || 0));
    fd.append('pegawai_id', String(pegawaiId || 0));
    fd.append('from_grup_id', String(fromGrupId || 0));

    try {
        const res = await fetch(QP_ASSIGN_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success) {
            qpShowToast(json.message || 'Gagal memperbarui grup.', true);
            return;
        }
        QP_GROUPS = Array.isArray(json.groups) ? json.groups : QP_GROUPS;
        qpRenderGroups();
        qpRenderPool();
        qpShowToast(json.message || 'Grup berhasil diperbarui.', false);
    } catch (err) {
        qpShowToast('Kesalahan jaringan: ' + err.message, true);
    }
}

function qpQuickAddMember(grupId) {
    const sel = document.getElementById('qpAddMemberSel-' + grupId);
    const pid = sel ? parseInt(sel.value, 10) : 0;
    if (!pid) {
        qpShowToast('Pilih pegawai terlebih dahulu.', true);
        return;
    }
    qpAssignAction('add_anggota', grupId, pid, 0);
}

function qpFilterKetuaSelect(keyword) {
    const sel = document.getElementById('qpGrupFormKetua');
    if (!sel) return;
    const q = (keyword || '').toLowerCase().trim();
    Array.from(sel.options).forEach((opt, idx) => {
        if (idx === 0) return;
        const match = !q || opt.textContent.toLowerCase().includes(q) || opt.selected;
        opt.hidden = !match;
    });
}

function openModalGrupForm(existing) {
    const modal = document.getElementById('modalQpGrupForm');
    if (!modal) return;
    document.getElementById('modalQpGrupTitle').textContent = existing ? "Edit Grup Qur'an" : "Buat Grup Qur'an Baru";
    document.getElementById('qpGrupFormId').value = existing ? existing.id : '';
    document.getElementById('qpGrupFormNama').value = existing ? existing.nama_grup : '';
    document.getElementById('qpGrupFormUnit').value = existing ? (existing.unit || '') : '';
    document.getElementById('qpGrupFormKet').value = existing ? (existing.keterangan || '') : '';
    const filterEl = document.getElementById('qpGrupKetuaFilter');
    if (filterEl) filterEl.value = '';
    const ketuaSel = document.getElementById('qpGrupFormKetua');
    if (ketuaSel) {
        ketuaSel.value = existing && existing.ketua_pegawai_id ? String(existing.ketua_pegawai_id) : '';
        qpFilterKetuaSelect('');
    }
    modal.classList.remove('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    qpRenderGroups();
    qpRenderPool();
});
</script>
