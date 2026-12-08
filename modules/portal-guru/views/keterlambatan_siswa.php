<?php
/**
 * Pencatatan Keterlambatan Siswa View (Mobile PWA - Portal Guru)
 * Terhubung langsung secara real-time dengan Modul Kelola Keterlambatan Siswa di Portal Web.
 */
$myPegawaiId = (int)($myPegawaiId ?? 0);
$teacherUnit = (string)($teacherUnit ?? '');
$classesList = is_array($classes ?? null) ? $classes : [];
?>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="font-black text-slate-900 text-base leading-tight">Keterlambatan Siswa</h2>
            <p class="text-[10px] text-slate-400 font-medium">Terhubung ke Kelola Keterlambatan<?= $teacherUnit ? ' • Unit ' . e($teacherUnit) : '' ?></p>
        </div>
    </div>

    <!-- Quick Add Button -->
    <button type="button" onclick="openTambahKeterlambatanModal()" class="w-9 h-9 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center press-bounce shadow-xs cursor-pointer" title="Catat Keterlambatan">
        <i data-lucide="plus" class="w-5 h-5"></i>
    </button>
</div>

<div class="p-4 space-y-3.5">

    <!-- 1. Metric Summary Cards (3 Columns) -->
    <div class="grid grid-cols-3 gap-2.5">
        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm text-center">
            <span id="stat-total-hari-ini" class="text-xl font-black text-rose-600 block leading-none"><?= (int)($summary['todayCount'] ?? 0) ?></span>
            <span class="text-[10px] font-bold text-slate-700 mt-1 block">Hari Ini</span>
            <span class="text-[9px] text-slate-400">Siswa Terlambat</span>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm text-center">
            <span id="stat-avg-menit" class="text-xl font-black text-amber-600 block leading-none"><?= (int)($summary['avgMinutes'] ?? 0) ?><span class="text-xs">m</span></span>
            <span class="text-[10px] font-bold text-slate-700 mt-1 block">Rata-Rata</span>
            <span class="text-[9px] text-slate-400">Waktu Telat</span>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm text-center">
            <span id="stat-most-class" class="text-xs font-black text-slate-800 block truncate leading-tight"><?= e($summary['mostClass'] ?? '-') ?></span>
            <span class="text-[10px] font-bold text-slate-700 mt-1 block">Terbanyak</span>
            <span class="text-[9px] text-slate-400">Frekuensi</span>
        </div>
    </div>

    <!-- 2. Primary Action Button -->
    <button type="button" onclick="openTambahKeterlambatanModal()" class="w-full py-3.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-2xl shadow-lg shadow-rose-600/30 flex items-center justify-center gap-2 press-bounce cursor-pointer">
        <i data-lucide="user-x" class="w-4 h-4"></i>
        + Catat Keterlambatan Siswa
    </button>

    <!-- 3. Search & Filter Bar -->
    <div class="space-y-2">
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input type="text"
                   id="search-keterlambatan"
                   oninput="filterKeterlambatan()"
                   placeholder="Cari nama siswa, NISN, kelas, atau alasan..."
                   class="w-full pl-10 pr-4 py-2.5 bg-white text-xs rounded-2xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-rose-500 shadow-sm font-medium">
        </div>

        <!-- Class Filter Chips -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1">
            <button type="button" onclick="setKelasFilter('all')" id="chip-kelas-all" class="chip-kelas px-3 py-1 rounded-full text-[11px] font-bold bg-rose-600 text-white shadow-xs shrink-0 cursor-pointer">Semua</button>
            <?php foreach ($classesList as $cls):
                $slugCls = preg_replace('/[^a-z0-9]/', '', strtolower($cls));
            ?>
                <button type="button" onclick="setKelasFilter('<?= e($cls) ?>')" id="chip-kelas-<?= e($slugCls) ?>" class="chip-kelas px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">
                    <?= e($cls) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 4. Records List -->
    <div class="space-y-2.5 pt-1">
        <div class="flex items-center justify-between px-1 text-xs">
            <h3 class="font-bold text-slate-800 text-xs">Riwayat Keterlambatan (Real-Time)</h3>
            <span id="records-count-text" class="text-[10px] text-slate-400 font-semibold"><?= count($records) ?> Catatan</span>
        </div>

        <div id="keterlambatan-list-container" class="space-y-2.5">
            <?php if (empty($records)): ?>
                <div id="keterlambatan-empty-state" class="bg-white rounded-3xl p-8 text-center shadow-sm border border-slate-100">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-xl">⏱️</div>
                    <h4 class="font-bold text-sm text-slate-800">Belum Ada Catatan Keterlambatan</h4>
                    <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>+ Catat Keterlambatan Siswa</strong> di atas. Data akan otomatis masuk ke Modul Kelola Keterlambatan Siswa.</p>
                </div>
            <?php else: ?>
                <?php foreach ($records as $r):
                    $slugCls = preg_replace('/[^a-z0-9]/', '', strtolower($r['class'] ?? ''));
                    $stBadge = ($r['status'] === 'Panggilan Ortu')
                        ? 'bg-rose-100 text-rose-800 border-rose-200'
                        : (($r['status'] === 'Peringatan')
                            ? 'bg-amber-100 text-amber-800 border-amber-200'
                            : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                    $canDel = ($myPegawaiId > 0 && (int)($r['recordedById'] ?? 0) === $myPegawaiId);
                ?>
                    <div class="record-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2.5 transition-all"
                         data-id="<?= (int)$r['id'] ?>"
                         data-class="<?= e($slugCls) ?>"
                         data-search="<?= e(strtolower(($r['studentName'] ?? '') . ' ' . ($r['nisn'] ?? '') . ' ' . ($r['class'] ?? '') . ' ' . ($r['reason'] ?? ''))) ?>">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-sm shrink-0 border border-rose-100">
                                    ⏳
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-black text-slate-900 text-xs truncate leading-tight"><?= e($r['studentName']) ?></h4>
                                    <p class="text-[10px] text-slate-400 font-semibold truncate mt-0.5">
                                        <span class="text-rose-700 font-bold"><?= e($r['class']) ?></span> • NISN: <?= e($r['nisn']) ?>
                                    </p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl text-[10px] font-black bg-rose-100 text-rose-800 shrink-0 border border-rose-200">
                                +<?= (int)$r['minutesLate'] ?> Menit
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold border <?= $stBadge ?>"><?= e($r['status']) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold <?= ($r['sumber'] ?? '') === 'portal_guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' ?>">
                                <?= ($r['sumber'] ?? '') === 'portal_guru' ? '📱 Portal Guru' : '🖥️ Admin Web' ?>
                            </span>
                        </div>

                        <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-xs">
                            <div class="flex items-start gap-1.5 text-slate-700">
                                <span class="text-[11px] font-bold text-slate-400 shrink-0">Alasan:</span>
                                <span class="font-medium"><?= e($r['reason']) ?></span>
                            </div>
                            <div class="flex items-start gap-1.5 text-slate-700">
                                <span class="text-[11px] font-bold text-slate-400 shrink-0">Tindakan:</span>
                                <span class="font-bold text-primary-800"><?= e($r['action']) ?></span>
                            </div>
                            <?php if (!empty($r['notes'])): ?>
                                <div class="flex items-start gap-1.5 text-slate-600 text-[11px]">
                                    <span class="font-bold text-slate-400 shrink-0">Catatan:</span>
                                    <span class="italic"><?= e($r['notes']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-50">
                            <span class="flex items-center gap-1 truncate">
                                <i data-lucide="user-check" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                <span class="truncate">Oleh: <?= e($r['recordedBy']) ?></span>
                            </span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="font-semibold text-slate-500"><?= e($r['date']) ?>, <?= e($r['time']) ?></span>
                                <?php if ($canDel): ?>
                                    <button type="button" onclick="deleteMobileKeterlambatan(<?= (int)$r['id'] ?>, this)" class="text-rose-500 hover:text-rose-700 font-bold cursor-pointer" title="Hapus">✕</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
const KS_MOB_CLASSES = <?= json_encode($classesList, JSON_UNESCAPED_UNICODE) ?>;
const KS_MOB_UNIT = <?= json_encode($teacherUnit) ?>;
const KS_MOB_SEARCH_URL = <?= json_encode(url('mobile/keterlambatan-siswa/search-siswa')) ?>;
const KS_MOB_SUBMIT_URL = <?= json_encode(url('mobile/keterlambatan-siswa/submit')) ?>;
const KS_MOB_DELETE_URL = <?= json_encode(url('mobile/keterlambatan-siswa/delete')) ?>;

let activeKelasFilter = 'all';
let mobKsSearchTimer = null;
let mobKsSearchResults = [];
let mobKsSearchSeq = 0;

function mobKsEsc(str) {
    return String(str || '').replace(/[&<>"']/g, function (s) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
    });
}

function setKelasFilter(cls) {
    activeKelasFilter = cls;
    document.querySelectorAll('.chip-kelas').forEach(b => {
        b.className = 'chip-kelas px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer';
    });

    const slug = cls === 'all' ? 'all' : cls.toLowerCase().replace(/[^a-z0-9]/g, '');
    const activeEl = document.getElementById(`chip-kelas-${slug}`);
    if (activeEl) {
        activeEl.className = 'chip-kelas px-3 py-1 rounded-full text-[11px] font-bold bg-rose-600 text-white shadow-xs shrink-0 cursor-pointer';
    }
    filterKeterlambatan();
}

function filterKeterlambatan() {
    const q = (document.getElementById('search-keterlambatan')?.value || '').toLowerCase().trim();
    const targetClass = activeKelasFilter === 'all' ? 'all' : activeKelasFilter.toLowerCase().replace(/[^a-z0-9]/g, '');

    let visibleCount = 0;
    document.querySelectorAll('.record-card').forEach(card => {
        const cardClass = card.getAttribute('data-class') || '';
        const cardSearch = card.getAttribute('data-search') || '';
        const matchesClass = (targetClass === 'all' || cardClass === targetClass);
        const matchesQuery = (!q || cardSearch.includes(q));
        if (matchesClass && matchesQuery) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const countText = document.getElementById('records-count-text');
    if (countText) countText.textContent = `${visibleCount} Catatan`;
}

function openTambahKeterlambatanModal() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    const nowTime = `${hh}:${mm}`;
    const totalMin = (now.getHours() * 60) + now.getMinutes();
    const defaultLate = totalMin > (7 * 60 + 15) ? Math.min(240, totalMin - (7 * 60 + 15)) : 15;

    const classOpts = ['<option value="">Semua Kelas</option>'].concat(
        KS_MOB_CLASSES.map(c => `<option value="${mobKsEsc(c)}">${mobKsEsc(c)}</option>`)
    ).join('');

    AndroidUI.bottomSheet({
        title: 'Catat Keterlambatan Siswa',
        subtitle: 'Tersimpan langsung ke Kelola Keterlambatan Siswa',
        icon: '⏱️',
        iconBg: 'bg-rose-100 text-rose-600',
        content: `
            <div class="space-y-3 pt-1 text-left">
                <input type="hidden" id="input-late-siswa-id" value="">
                <input type="hidden" id="input-late-nisn" value="">
                <input type="hidden" id="input-late-unit" value="${mobKsEsc(KS_MOB_UNIT)}">

                <!-- Filter Kelas & Live Search Siswa Real DB -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Filter Kelas (Opsional)</label>
                    <select id="input-late-class-filter" onchange="triggerMobKsSearch(true)" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800">
                        ${classOpts}
                    </select>
                </div>

                <div class="relative">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Cari &amp; Pilih Siswa <span class="text-rose-500">*</span></label>
                    <input type="text" id="input-late-student" autocomplete="off"
                           onfocus="triggerMobKsSearch(true)" oninput="onMobKsStudentTyped()"
                           placeholder="Ketik nama siswa atau NISN..."
                           class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    <div id="mob-ks-siswa-dropdown" class="hidden mt-1 bg-white border border-slate-200 rounded-2xl shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100"></div>
                    <div id="mob-ks-selected-pill" class="hidden mt-1 text-[10.5px] font-bold text-emerald-700"></div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelas Siswa (Otomatis dari Data Siswa) <span class="text-rose-500">*</span></label>
                    <input type="text" id="input-late-class" readonly placeholder="Otomatis terisi saat pilih siswa dari daftar..."
                           class="w-full px-3.5 py-2 text-xs bg-slate-100 rounded-2xl border border-slate-200 font-bold text-slate-600 cursor-not-allowed">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jam Datang</label>
                        <input type="time" id="input-late-time" value="${nowTime}" oninput="autoCalcMobMenit()"
                               class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-mono font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Menit Telat <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="number" id="input-late-minutes" value="${defaultLate}" min="1" max="360"
                                   class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-rose-700">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">mnt</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" onclick="setMinutesQuick(10)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 cursor-pointer">+10m</button>
                    <button type="button" onclick="setMinutesQuick(15)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 cursor-pointer">+15m</button>
                    <button type="button" onclick="setMinutesQuick(20)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 cursor-pointer">+20m</button>
                    <button type="button" onclick="setMinutesQuick(30)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 cursor-pointer">+30m</button>
                    <button type="button" onclick="setMinutesQuick(45)" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 cursor-pointer">+45m</button>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Terlambat <span class="text-rose-500">*</span></label>
                    <select id="input-late-reason" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800">
                        <option value="Macet Lalu Lintas">Macet Lalu Lintas</option>
                        <option value="Bangun Kesiangan">Bangun Kesiangan</option>
                        <option value="Hujan Deras di Perjalanan">Hujan Deras di Perjalanan</option>
                        <option value="Kendaraan Mogok / Ban Bocor">Kendaraan Mogok / Ban Bocor</option>
                        <option value="Urusan Keluarga Mendesak">Urusan Keluarga Mendesak</option>
                        <option value="Antar Jemput Terlambat">Antar Jemput Terlambat</option>
                        <option value="Lainnya / Tanpa Alasan Jelas">Lainnya / Tanpa Alasan Jelas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tindakan / Pembinaan</label>
                    <select id="input-late-action" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800">
                        <option value="Teguran Lisan & Pembacaan Doa">Teguran Lisan & Pembacaan Doa</option>
                        <option value="Pencatatan di Buku Piket">Pencatatan di Buku Piket</option>
                        <option value="Tugas Tambahan / Piket Kebersihan">Tugas Tambahan / Piket Kebersihan</option>
                        <option value="Hafalan Surat Pendek (Juz 30)">Hafalan Surat Pendek (Juz 30)</option>
                        <option value="Pembinaan Guru BK / Wali Kelas">Pembinaan Guru BK / Wali Kelas</option>
                        <option value="Pemberitahuan / Panggilan Orang Tua">Pemberitahuan / Panggilan Orang Tua</option>
                        <option value="Pencatatan Poin Pelanggaran">Pencatatan Poin Pelanggaran</option>
                        <option value="Diizinkan Langsung Masuk Kelas">Diizinkan Langsung Masuk Kelas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembinaan</label>
                    <select id="input-late-status" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800">
                        <option value="Selesai Dibina">Selesai Dibina</option>
                        <option value="Peringatan">Peringatan</option>
                        <option value="Panggilan Ortu">Panggilan Ortu</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea id="input-late-notes" rows="2" maxlength="200" placeholder="Keterangan singkat..." class="w-full px-3.5 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800 resize-none"></textarea>
                </div>
            </div>
        `,
        actions: [
            {
                text: 'Batal',
                className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
            },
            {
                text: 'Simpan Catatan',
                className: 'flex-1 py-3 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce',
                autoClose: false,
                onClick: (e, btn) => {
                    submitKeterlambatan(btn);
                }
            }
        ]
    });

    setTimeout(() => {
        const studentInput = document.getElementById('input-late-student');
        if (studentInput) studentInput.focus();
    }, 300);
}

function setMinutesQuick(val) {
    const inp = document.getElementById('input-late-minutes');
    if (inp) inp.value = val;
}

function autoCalcMobMenit() {
    const jam = document.getElementById('input-late-time')?.value || '';
    const p = jam.split(':');
    if (p.length < 2) return;
    const total = parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
    const batas = 7 * 60 + 15;
    if (total > batas) {
        document.getElementById('input-late-minutes').value = String(total - batas);
    }
}

function onMobKsStudentTyped() {
    const sidEl = document.getElementById('input-late-siswa-id');
    if (sidEl) sidEl.value = '';
    const clsEl = document.getElementById('input-late-class');
    if (clsEl) clsEl.value = '';
    const nisnEl = document.getElementById('input-late-nisn');
    if (nisnEl) nisnEl.value = '';
    const pill = document.getElementById('mob-ks-selected-pill');
    if (pill) pill.classList.add('hidden');
    triggerMobKsSearch(false);
}

function triggerMobKsSearch(immediate) {
    if (mobKsSearchTimer) clearTimeout(mobKsSearchTimer);
    mobKsSearchTimer = setTimeout(runMobKsSearch, immediate ? 40 : 220);
}

async function runMobKsSearch() {
    const q = (document.getElementById('input-late-student')?.value || '').trim();
    const kelas = (document.getElementById('input-late-class-filter')?.value || '').trim();
    const dd = document.getElementById('mob-ks-siswa-dropdown');
    if (!dd) return;

    const seq = ++mobKsSearchSeq;
    dd.innerHTML = '<div class="px-3 py-2 text-[11px] text-slate-400">Mencari siswa...</div>';
    dd.classList.remove('hidden');

    try {
        const qs = `q=${encodeURIComponent(q)}&kelas=${encodeURIComponent(kelas)}&unit=${encodeURIComponent(KS_MOB_UNIT)}`;
        const res = await fetch(`${KS_MOB_SEARCH_URL}?${qs}`, { cache: 'no-store' });
        const json = await res.json();
        if (seq !== mobKsSearchSeq) return;
        const items = (json && json.success && Array.isArray(json.items)) ? json.items : [];
        mobKsSearchResults = items;
        if (!items.length) {
            dd.innerHTML = '<div class="px-3 py-2 text-[11px] text-slate-500">Siswa tidak ditemukan di database.</div>';
            return;
        }
        dd.innerHTML = items.map((it, idx) => `
            <button type="button" onclick="selectMobKsSiswa(${idx})" class="w-full text-left px-3 py-2 hover:bg-rose-50 cursor-pointer block">
                <div class="font-extrabold text-[11.5px] text-slate-900">${mobKsEsc(it.nama_siswa)}</div>
                <div class="text-[10px] text-slate-500">${mobKsEsc(it.unit)} • <strong class="text-rose-700">${mobKsEsc(it.kelas)}</strong> • NISN: ${mobKsEsc(it.nisn || '-')}</div>
            </button>
        `).join('');
    } catch (err) {
        if (seq !== mobKsSearchSeq) return;
        dd.innerHTML = '<div class="px-3 py-2 text-[11px] text-rose-600">Gagal memuat data siswa.</div>';
    }
}

function selectMobKsSiswa(idx) {
    const it = mobKsSearchResults[idx];
    if (!it) return;
    document.getElementById('mob-ks-siswa-dropdown')?.classList.add('hidden');
    document.getElementById('input-late-siswa-id').value = it.id || '';
    document.getElementById('input-late-student').value = it.nama_siswa || '';
    document.getElementById('input-late-class').value = it.kelas || '';
    document.getElementById('input-late-nisn').value = it.nisn || '';
    if (it.unit) document.getElementById('input-late-unit').value = it.unit;

    const pill = document.getElementById('mob-ks-selected-pill');
    if (pill) {
        pill.classList.remove('hidden');
        pill.textContent = `✓ Terpilih: ${it.nama_siswa} (${it.kelas})`;
    }
}

async function submitKeterlambatan(btn) {
    const siswaId = document.getElementById('input-late-siswa-id')?.value || '';
    const studentName = document.getElementById('input-late-student')?.value.trim();
    const className = document.getElementById('input-late-class')?.value.trim() || document.getElementById('input-late-class-filter')?.value.trim();
    const nisn = document.getElementById('input-late-nisn')?.value.trim() || '';
    const unit = document.getElementById('input-late-unit')?.value.trim() || KS_MOB_UNIT;
    const jam = document.getElementById('input-late-time')?.value || '';
    const minutes = document.getElementById('input-late-minutes')?.value || 15;
    const reason = document.getElementById('input-late-reason')?.value || 'Terlambat Datang';
    const action = document.getElementById('input-late-action')?.value || 'Teguran Lisan & Pembacaan Doa';
    const status = document.getElementById('input-late-status')?.value || 'Selesai Dibina';
    const notes = document.getElementById('input-late-notes')?.value.trim() || '';

    if (!siswaId || parseInt(siswaId, 10) <= 0) {
        AndroidUI.toast('Mohon cari dan klik nama siswa dari daftar Data Siswa terlebih dahulu!', 'warning');
        document.getElementById('input-late-student')?.focus();
        return;
    }
    if (!studentName) {
        AndroidUI.toast('Mohon pilih nama siswa dari daftar Data Siswa!', 'warning');
        return;
    }
    if (!className) {
        AndroidUI.toast('Kelas siswa pada Data Siswa belum terisi!', 'warning');
        return;
    }

    AndroidUI.setButtonLoading(btn, 'Menyimpan...');

    try {
        const fd = new FormData();
        fd.append('siswa_id', siswaId);
        fd.append('nama_siswa', studentName);
        fd.append('nisn', nisn);
        fd.append('kelas', className);
        fd.append('unit', unit);
        fd.append('jam_kedatangan', jam);
        fd.append('menit_terlambat', minutes);
        fd.append('alasan', reason);
        fd.append('tindakan_pembinaan', action);
        fd.append('status', status);
        fd.append('catatan', notes);

        const res = await fetch(KS_MOB_SUBMIT_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success || !json.record) {
            AndroidUI.resetButton(btn);
            AndroidUI.toast(json.message || 'Gagal menyimpan catatan.', 'error');
            return;
        }

        AndroidUI.resetButton(btn);
        AndroidUI.closeBottomSheet();

        const rec = json.record;
        if (json.summary) {
            const elToday = document.getElementById('stat-total-hari-ini');
            const elAvg = document.getElementById('stat-avg-menit');
            const elMost = document.getElementById('stat-most-class');
            if (elToday) elToday.textContent = String(json.summary.todayCount ?? 0);
            if (elAvg) elAvg.innerHTML = `${json.summary.avgMinutes ?? 0}<span class="text-xs">m</span>`;
            if (elMost) elMost.textContent = json.summary.mostClass || '-';
        }

        document.getElementById('keterlambatan-empty-state')?.remove();
        const container = document.getElementById('keterlambatan-list-container');
        if (container) {
            const slugCls = (rec.class || '').toLowerCase().replace(/[^a-z0-9]/g, '');
            const stBadge = rec.status === 'Panggilan Ortu'
                ? 'bg-rose-100 text-rose-800 border-rose-200'
                : (rec.status === 'Peringatan'
                    ? 'bg-amber-100 text-amber-800 border-amber-200'
                    : 'bg-emerald-50 text-emerald-700 border-emerald-200');
            const card = document.createElement('div');
            card.className = 'record-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2.5 transition-all';
            card.setAttribute('data-id', String(rec.id));
            card.setAttribute('data-class', slugCls);
            card.setAttribute('data-search', `${rec.studentName} ${rec.nisn} ${rec.class} ${rec.reason}`.toLowerCase());
            card.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-sm shrink-0 border border-rose-100">⏳</div>
                        <div class="min-w-0">
                            <h4 class="font-black text-slate-900 text-xs truncate leading-tight">${mobKsEsc(rec.studentName)}</h4>
                            <p class="text-[10px] text-slate-400 font-semibold truncate mt-0.5">
                                <span class="text-rose-700 font-bold">${mobKsEsc(rec.class)}</span> • NISN: ${mobKsEsc(rec.nisn)}
                            </p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl text-[10px] font-black bg-rose-100 text-rose-800 shrink-0 border border-rose-200">+${rec.minutesLate} Menit</span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold border ${stBadge}">${mobKsEsc(rec.status)}</span>
                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-sky-50 text-sky-700 border border-sky-200">📱 Portal Guru</span>
                </div>
                <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-xs">
                    <div class="flex items-start gap-1.5 text-slate-700"><span class="text-[11px] font-bold text-slate-400 shrink-0">Alasan:</span><span class="font-medium">${mobKsEsc(rec.reason)}</span></div>
                    <div class="flex items-start gap-1.5 text-slate-700"><span class="text-[11px] font-bold text-slate-400 shrink-0">Tindakan:</span><span class="font-bold text-primary-800">${mobKsEsc(rec.action)}</span></div>
                    ${rec.notes ? `<div class="flex items-start gap-1.5 text-slate-600 text-[11px]"><span class="font-bold text-slate-400 shrink-0">Catatan:</span><span class="italic">${mobKsEsc(rec.notes)}</span></div>` : ''}
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-50">
                    <span class="truncate">Oleh: ${mobKsEsc(rec.recordedBy)}</span>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="font-semibold text-slate-500">${mobKsEsc(rec.date)}, ${mobKsEsc(rec.time)}</span>
                        <button type="button" onclick="deleteMobileKeterlambatan(${rec.id}, this)" class="text-rose-500 font-bold cursor-pointer">✕</button>
                    </div>
                </div>
            `;
            container.prepend(card);
            filterKeterlambatan();
            if (window.lucide) window.lucide.createIcons();
        }

        AndroidUI.success({
            title: 'Tercatat Berhasil! ⏳✓',
            subtitle: 'Tersinkron ke Kelola Keterlambatan Siswa',
            message: `Keterlambatan <strong>${mobKsEsc(rec.studentName)}</strong> (${mobKsEsc(rec.class)}, +${rec.minutesLate} menit) tersimpan ke database & langsung muncul di Portal Web.`,
            buttonText: 'Tutup'
        });
    } catch (err) {
        AndroidUI.resetButton(btn);
        AndroidUI.toast('Kesalahan jaringan: ' + err.message, 'error');
    }
}

async function deleteMobileKeterlambatan(id, btnEl) {
    if (!confirm('Hapus catatan keterlambatan ini?')) return;
    try {
        const fd = new FormData();
        fd.append('id', String(id));
        const res = await fetch(KS_MOB_DELETE_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success) {
            AndroidUI.toast(json.message || 'Gagal menghapus catatan.', 'error');
            return;
        }
        btnEl?.closest('.record-card')?.remove();
        filterKeterlambatan();
        AndroidUI.toast('Catatan keterlambatan dihapus.', 'success');
    } catch (err) {
        AndroidUI.toast('Gagal menghapus: ' + err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();
});
</script>
