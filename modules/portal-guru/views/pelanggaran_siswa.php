<?php
/**
 * Pencatatan Pelanggaran Siswa View (Mobile PWA - Portal Guru)
 * Terhubung langsung secara real-time dengan Modul Kelola Pelanggaran Siswa di Portal Web.
 */
$myPegawaiId = (int)($myPegawaiId ?? 0);
$teacherUnit = (string)($teacherUnit ?? '');
$classesList = is_array($classes ?? null) ? $classes : [];
$presetsJson = json_encode(PelanggaranSiswaModel::JENIS_PRESETS, JSON_UNESCAPED_UNICODE);
$lokasiJson  = json_encode(PelanggaranSiswaModel::LOKASI_PRESETS, JSON_UNESCAPED_UNICODE);
$tindakanJson = json_encode(PelanggaranSiswaModel::TINDAKAN_PRESETS, JSON_UNESCAPED_UNICODE);
?>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="font-black text-slate-900 text-base leading-tight">Pelanggaran Siswa</h2>
            <p class="text-[10px] text-slate-400 font-medium">Terhubung ke Kelola Pelanggaran<?= $teacherUnit ? ' • Unit ' . e($teacherUnit) : '' ?></p>
        </div>
    </div>

    <button type="button" onclick="openTambahPelanggaranModal()" class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center press-bounce shadow-xs cursor-pointer" title="Catat Pelanggaran">
        <i data-lucide="plus" class="w-5 h-5"></i>
    </button>
</div>

<div class="p-4 space-y-3.5">

    <!-- 1. Metric Summary Cards (3 Columns) -->
    <div class="grid grid-cols-3 gap-2.5">
        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm text-center">
            <span id="stat-plg-today" class="text-xl font-black text-amber-600 block leading-none"><?= (int)($summary['todayCount'] ?? 0) ?></span>
            <span class="text-[10px] font-bold text-slate-700 mt-1 block">Hari Ini</span>
            <span class="text-[9px] text-slate-400">Catatan Baru</span>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm text-center">
            <span id="stat-plg-month" class="text-xl font-black text-orange-600 block leading-none"><?= (int)($summary['monthCount'] ?? 0) ?></span>
            <span class="text-[10px] font-bold text-slate-700 mt-1 block">Bulan Ini</span>
            <span class="text-[9px] text-slate-400">Total Kasus</span>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-sm text-center">
            <span id="stat-plg-poin" class="text-xl font-black text-rose-600 block leading-none"><?= (int)($summary['monthPoin'] ?? 0) ?></span>
            <span class="text-[10px] font-bold text-slate-700 mt-1 block">Total Poin</span>
            <span class="text-[9px] text-slate-400">Bulan Ini</span>
        </div>
    </div>

    <!-- 2. Primary Action Button -->
    <button type="button" onclick="openTambahPelanggaranModal()" class="w-full py-3.5 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-2xl shadow-lg shadow-amber-600/30 flex items-center justify-center gap-2 press-bounce cursor-pointer">
        <i data-lucide="shield-alert" class="w-4 h-4"></i>
        + Catat Pelanggaran Siswa
    </button>

    <!-- 3. Search & Filter Bar -->
    <div class="space-y-2">
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input type="text"
                   id="search-pelanggaran"
                   oninput="filterPelanggaranMobile()"
                   placeholder="Cari nama siswa, NISN, kelas, atau pelanggaran..."
                   class="w-full pl-10 pr-4 py-2.5 bg-white text-xs rounded-2xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-sm font-medium">
        </div>

        <!-- Kategori Filter Chips -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            <button type="button" onclick="setPlgKatFilter('all')" id="chip-kat-all" class="chip-kat px-3 py-1 rounded-full text-[11px] font-bold bg-amber-600 text-white shadow-xs shrink-0 cursor-pointer">Semua</button>
            <button type="button" onclick="setPlgKatFilter('Ringan')" id="chip-kat-Ringan" class="chip-kat px-3 py-1 rounded-full text-[11px] font-bold bg-white text-amber-700 border border-amber-200 shrink-0 cursor-pointer">Ringan</button>
            <button type="button" onclick="setPlgKatFilter('Sedang')" id="chip-kat-Sedang" class="chip-kat px-3 py-1 rounded-full text-[11px] font-bold bg-white text-orange-700 border border-orange-200 shrink-0 cursor-pointer">Sedang</button>
            <button type="button" onclick="setPlgKatFilter('Berat')" id="chip-kat-Berat" class="chip-kat px-3 py-1 rounded-full text-[11px] font-bold bg-white text-rose-700 border border-rose-200 shrink-0 cursor-pointer">Berat</button>
        </div>

        <!-- Class Filter Chips -->
        <?php if (!empty($classesList)): ?>
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1">
            <button type="button" onclick="setPlgKelasFilter('all')" id="chip-plgkls-all" class="chip-plgkls px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-slate-800 text-white shrink-0 cursor-pointer">Semua Kelas</button>
            <?php foreach ($classesList as $cls):
                $slugCls = preg_replace('/[^a-z0-9]/', '', strtolower($cls));
            ?>
                <button type="button" onclick="setPlgKelasFilter('<?= e($cls) ?>')" id="chip-plgkls-<?= e($slugCls) ?>" class="chip-plgkls px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">
                    <?= e($cls) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- 4. Records List -->
    <div class="space-y-2.5 pt-1">
        <div class="flex items-center justify-between px-1 text-xs">
            <h3 class="font-bold text-slate-800 text-xs">Riwayat Pelanggaran (Real-Time)</h3>
            <span id="plg-records-count-text" class="text-[10px] text-slate-400 font-semibold"><?= count($records) ?> Catatan</span>
        </div>

        <div id="pelanggaran-list-container" class="space-y-2.5">
            <?php if (empty($records)): ?>
                <div id="pelanggaran-empty-state" class="bg-white rounded-3xl p-8 text-center shadow-sm border border-slate-100">
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center mx-auto mb-3 text-xl">⚠️</div>
                    <h4 class="font-bold text-sm text-slate-800">Belum Ada Catatan Pelanggaran</h4>
                    <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>+ Catat Pelanggaran Siswa</strong> di atas. Data akan otomatis masuk ke Modul Kelola Pelanggaran Siswa di Portal Web.</p>
                </div>
            <?php else: ?>
                <?php foreach ($records as $r):
                    $slugCls = preg_replace('/[^a-z0-9]/', '', strtolower($r['class'] ?? ''));
                    $katBadge = $r['kategori'] === 'Berat'
                        ? 'bg-rose-100 text-rose-800 border-rose-200'
                        : ($r['kategori'] === 'Sedang'
                            ? 'bg-orange-100 text-orange-800 border-orange-200'
                            : 'bg-amber-50 text-amber-800 border-amber-200');
                    $stBadge = $r['status'] === 'Panggilan Ortu'
                        ? 'bg-rose-100 text-rose-800 border-rose-200'
                        : ($r['status'] === 'Selesai Dibina'
                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                            : 'bg-sky-50 text-sky-700 border-sky-200');
                    $canDel = ($myPegawaiId > 0 && (int)($r['recordedById'] ?? 0) === $myPegawaiId);
                ?>
                    <div class="plg-record-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2.5 transition-all"
                         data-id="<?= (int)$r['id'] ?>"
                         data-kat="<?= e($r['kategori']) ?>"
                         data-class="<?= e($slugCls) ?>"
                         data-search="<?= e(strtolower(($r['studentName'] ?? '') . ' ' . ($r['nisn'] ?? '') . ' ' . ($r['class'] ?? '') . ' ' . ($r['jenis'] ?? '') . ' ' . ($r['lokasi'] ?? ''))) ?>">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm shrink-0 border border-amber-100">
                                    ⚠️
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-black text-slate-900 text-xs truncate leading-tight"><?= e($r['studentName']) ?></h4>
                                    <p class="text-[10px] text-slate-400 font-semibold truncate mt-0.5">
                                        <span class="text-amber-700 font-bold"><?= e($r['class']) ?></span> • NISN: <?= e($r['nisn']) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-black border <?= $katBadge ?>"><?= e($r['kategori']) ?></span>
                                <div class="text-[10.5px] font-black text-rose-700 mt-0.5">+<?= (int)$r['poin'] ?> Poin</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold border <?= $stBadge ?>"><?= e($r['status']) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold <?= ($r['sumber'] ?? '') === 'portal_guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' ?>">
                                <?= ($r['sumber'] ?? '') === 'portal_guru' ? '📱 Portal Guru' : '🖥️ Admin Web' ?>
                            </span>
                            <?php if (!empty($r['lokasi'])): ?>
                                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-semibold bg-slate-100 text-slate-600">📍 <?= e($r['lokasi']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-xs">
                            <div class="font-bold text-slate-900"><?= e($r['jenis']) ?></div>
                            <div class="flex items-start gap-1.5 text-slate-700">
                                <span class="text-[11px] font-bold text-slate-400 shrink-0">Tindakan:</span>
                                <span class="font-bold text-primary-800"><?= e($r['tindakan']) ?></span>
                            </div>
                            <?php if (!empty($r['kronologi'])): ?>
                                <div class="flex items-start gap-1.5 text-slate-600 text-[11px]">
                                    <span class="font-bold text-slate-400 shrink-0">Kronologi:</span>
                                    <span class="italic"><?= e($r['kronologi']) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($r['fotoBukti'])): ?>
                                <div class="pt-1">
                                    <a href="<?= e($r['fotoBukti']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                        📷 Lihat Foto Bukti &nearr;
                                    </a>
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
                                    <button type="button" onclick="deleteMobilePelanggaran(<?= (int)$r['id'] ?>, this)" class="text-rose-500 hover:text-rose-700 font-bold cursor-pointer" title="Hapus">✕</button>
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
const PLG_MOB_CLASSES   = <?= json_encode($classesList, JSON_UNESCAPED_UNICODE) ?>;
const PLG_MOB_UNIT      = <?= json_encode($teacherUnit) ?>;
const PLG_MOB_PRESETS   = <?= $presetsJson ?>;
const PLG_MOB_LOKASI    = <?= $lokasiJson ?>;
const PLG_MOB_TINDAKAN  = <?= $tindakanJson ?>;
const PLG_MOB_SEARCH_URL = <?= json_encode(url('mobile/pelanggaran-siswa/search-siswa')) ?>;
const PLG_MOB_SUBMIT_URL = <?= json_encode(url('mobile/pelanggaran-siswa/submit')) ?>;
const PLG_MOB_DELETE_URL = <?= json_encode(url('mobile/pelanggaran-siswa/delete')) ?>;

let activePlgKatFilter = 'all';
let activePlgKelasFilter = 'all';
let mobPlgSearchTimer = null;
let mobPlgSearchResults = [];
let mobPlgSearchSeq = 0;

function mobPlgEsc(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[s]));
}

function setPlgKatFilter(kat) {
    activePlgKatFilter = kat;
    document.querySelectorAll('.chip-kat').forEach(b => {
        b.className = 'chip-kat px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer';
    });
    const el = document.getElementById('chip-kat-' + kat);
    if (el) {
        const activeCls = kat === 'Berat' ? 'bg-rose-600 text-white' : (kat === 'Sedang' ? 'bg-orange-500 text-white' : 'bg-amber-600 text-white');
        el.className = 'chip-kat px-3 py-1 rounded-full text-[11px] font-bold shadow-xs shrink-0 cursor-pointer ' + activeCls;
    }
    filterPelanggaranMobile();
}

function setPlgKelasFilter(cls) {
    activePlgKelasFilter = cls;
    document.querySelectorAll('.chip-plgkls').forEach(b => {
        b.className = 'chip-plgkls px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer';
    });
    const slug = cls === 'all' ? 'all' : cls.toLowerCase().replace(/[^a-z0-9]/g, '');
    const el = document.getElementById('chip-plgkls-' + slug);
    if (el) {
        el.className = 'chip-plgkls px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-slate-800 text-white shrink-0 cursor-pointer';
    }
    filterPelanggaranMobile();
}

function filterPelanggaranMobile() {
    const q = (document.getElementById('search-pelanggaran')?.value || '').toLowerCase().trim();
    const targetCls = activePlgKelasFilter === 'all' ? 'all' : activePlgKelasFilter.toLowerCase().replace(/[^a-z0-9]/g, '');
    let visible = 0;

    document.querySelectorAll('.plg-record-card').forEach(card => {
        const cKat = card.getAttribute('data-kat') || '';
        const cCls = card.getAttribute('data-class') || '';
        const cSearch = card.getAttribute('data-search') || '';
        const okKat = (activePlgKatFilter === 'all' || cKat === activePlgKatFilter);
        const okCls = (targetCls === 'all' || cCls === targetCls);
        const okQ   = (!q || cSearch.includes(q));
        if (okKat && okCls && okQ) {
            card.classList.remove('hidden');
            visible++;
        } else {
            card.classList.add('hidden');
        }
    });

    const cntEl = document.getElementById('plg-records-count-text');
    if (cntEl) cntEl.textContent = `${visible} Catatan`;
}

function openTambahPelanggaranModal() {
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    const nowTime = `${hh}:${mm}`;

    const classOpts = '<option value="">Semua Kelas</option>' + PLG_MOB_CLASSES.map(c => `<option value="${mobPlgEsc(c)}">${mobPlgEsc(c)}</option>`).join('');
    const lokasiOpts = '<option value="">-- Pilih Lokasi (Opsional) --</option>' + PLG_MOB_LOKASI.map(l => `<option value="${mobPlgEsc(l)}">${mobPlgEsc(l)}</option>`).join('');
    const tindakanOpts = PLG_MOB_TINDAKAN.map(t => `<option value="${mobPlgEsc(t)}">${mobPlgEsc(t)}</option>`).join('');

    AndroidUI.openBottomSheet({
        title: 'Catat Pelanggaran Siswa',
        subtitle: 'Data real siswa & langsung sinkron ke Portal Web',
        icon: '⚠️',
        iconBg: 'bg-amber-100 text-amber-700',
        content: `
            <div class="space-y-3 pt-1 text-left">
                <input type="hidden" id="mob-plg-siswa-id" value="">
                <input type="hidden" id="mob-plg-nisn" value="">
                <input type="hidden" id="mob-plg-unit" value="${mobPlgEsc(PLG_MOB_UNIT)}">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Filter Kelas (Opsional)</label>
                    <select id="mob-plg-class-filter" onchange="triggerMobPlgSearch(true)" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800">
                        ${classOpts}
                    </select>
                </div>

                <div class="relative">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Cari &amp; Pilih Siswa <span class="text-rose-500">*</span></label>
                    <input type="text" id="mob-plg-student" autocomplete="off"
                           onfocus="triggerMobPlgSearch(true)" oninput="onMobPlgStudentTyped()"
                           placeholder="Ketik nama siswa atau NISN..."
                           class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <div id="mob-plg-siswa-dropdown" class="hidden mt-1 bg-white border border-slate-200 rounded-2xl shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100"></div>
                    <div id="mob-plg-selected-pill" class="hidden mt-1 text-[10.5px] font-bold text-emerald-700"></div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kelas (Otomatis)</label>
                        <input type="text" id="mob-plg-class" readonly placeholder="Pilih siswa..."
                               class="w-full px-3 py-2 text-xs bg-slate-100 rounded-2xl border border-slate-200 font-bold text-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Waktu Kejadian</label>
                        <input type="time" id="mob-plg-time" value="${nowTime}"
                               class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-mono font-bold text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Pelanggaran <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button type="button" onclick="selectMobPlgKat('Ringan')" id="mob-kat-btn-Ringan" class="mob-kat-btn py-2 rounded-xl text-xs font-bold border border-amber-500 bg-amber-600 text-white cursor-pointer">Ringan</button>
                        <button type="button" onclick="selectMobPlgKat('Sedang')" id="mob-kat-btn-Sedang" class="mob-kat-btn py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-600 cursor-pointer">Sedang</button>
                        <button type="button" onclick="selectMobPlgKat('Berat')"  id="mob-kat-btn-Berat"  class="mob-kat-btn py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-600 cursor-pointer">Berat</button>
                    </div>
                    <input type="hidden" id="mob-plg-kategori" value="Ringan">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Preset Pelanggaran</label>
                    <select id="mob-plg-preset" onchange="onMobPlgPresetChange()" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800"></select>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pelanggaran <span class="text-rose-500">*</span></label>
                        <input type="text" id="mob-plg-jenis" placeholder="Ketik jenis pelanggaran..."
                               class="w-full px-3 py-2 text-xs bg-white rounded-2xl border border-slate-200 font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Poin <span class="text-rose-500">*</span></label>
                        <input type="number" id="mob-plg-poin" value="5" min="1" max="200"
                               class="w-full px-3 py-2 text-xs bg-rose-50 rounded-2xl border border-rose-200 font-black text-rose-700 text-center">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Kejadian</label>
                    <select id="mob-plg-lokasi" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800">
                        ${lokasiOpts}
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tindakan / Pembinaan</label>
                    <select id="mob-plg-tindakan" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800">
                        ${tindakanOpts}
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembinaan</label>
                    <select id="mob-plg-status" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-slate-800">
                        <option value="Baru Dicatat">Baru Dicatat</option>
                        <option value="Dalam Pembinaan" selected>Dalam Pembinaan</option>
                        <option value="Selesai Dibina">Selesai Dibina</option>
                        <option value="Panggilan Ortu">Panggilan Ortu</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kronologi Singkat (Opsional)</label>
                    <textarea id="mob-plg-kronologi" rows="2" placeholder="Ceritakan singkat kejadian atau catatan pembinaan..."
                              class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 text-slate-800"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Foto Bukti (Opsional)</label>
                    <input type="file" id="mob-plg-foto" accept="image/jpeg,image/png,image/webp" capture="environment"
                           class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-amber-50 file:text-amber-800">
                </div>

                <button type="button" id="btn-submit-mob-plg" onclick="submitMobilePelanggaran(this)"
                        class="w-full py-3.5 bg-amber-600 hover:bg-amber-700 text-white font-black text-xs rounded-2xl shadow-lg shadow-amber-600/30 cursor-pointer">
                    Simpan Catatan Pelanggaran
                </button>
            </div>
        `
    });

    setTimeout(() => selectMobPlgKat('Ringan'), 40);
}

function selectMobPlgKat(kat) {
    const inp = document.getElementById('mob-plg-kategori');
    if (inp) inp.value = kat;

    ['Ringan', 'Sedang', 'Berat'].forEach(k => {
        const b = document.getElementById('mob-kat-btn-' + k);
        if (!b) return;
        if (k === kat) {
            const cls = k === 'Berat' ? 'border-rose-600 bg-rose-600 text-white' : (k === 'Sedang' ? 'border-orange-500 bg-orange-500 text-white' : 'border-amber-600 bg-amber-600 text-white');
            b.className = 'mob-kat-btn py-2 rounded-xl text-xs font-bold border cursor-pointer ' + cls;
        } else {
            b.className = 'mob-kat-btn py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-600 cursor-pointer';
        }
    });

    const list = PLG_MOB_PRESETS[kat] || [];
    const sel = document.getElementById('mob-plg-preset');
    if (sel) {
        sel.innerHTML = '<option value="">-- Pilih Preset / Ketik Sendiri --</option>' + list.map((it, idx) =>
            `<option value="${idx}">${mobPlgEsc(it.label)} (+${it.poin} poin)</option>`
        ).join('');
    }
    const jenisEl = document.getElementById('mob-plg-jenis');
    const poinEl = document.getElementById('mob-plg-poin');
    if (list.length > 0) {
        if (jenisEl) jenisEl.value = list[0].label;
        if (poinEl) poinEl.value = list[0].poin;
    }
}

function onMobPlgPresetChange() {
    const kat = document.getElementById('mob-plg-kategori')?.value || 'Ringan';
    const idx = document.getElementById('mob-plg-preset')?.value ?? '';
    const list = PLG_MOB_PRESETS[kat] || [];
    if (idx !== '' && list[Number(idx)]) {
        const it = list[Number(idx)];
        const jenisEl = document.getElementById('mob-plg-jenis');
        const poinEl = document.getElementById('mob-plg-poin');
        if (jenisEl) jenisEl.value = it.label;
        if (poinEl) poinEl.value = it.poin;
    }
}

function onMobPlgStudentTyped() {
    const sid = document.getElementById('mob-plg-siswa-id');
    const kls = document.getElementById('mob-plg-class');
    const pill = document.getElementById('mob-plg-selected-pill');
    if (sid) sid.value = '';
    if (kls) kls.value = '';
    if (pill) pill.classList.add('hidden');
    clearTimeout(mobPlgSearchTimer);
    mobPlgSearchTimer = setTimeout(() => triggerMobPlgSearch(false), 200);
}

async function triggerMobPlgSearch(immediate) {
    const dd = document.getElementById('mob-plg-siswa-dropdown');
    const inp = document.getElementById('mob-plg-student');
    if (!dd || !inp) return;
    const seq = ++mobPlgSearchSeq;
    const q = inp.value.trim();
    const cls = document.getElementById('mob-plg-class-filter')?.value || '';

    dd.classList.remove('hidden');
    dd.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center">Mencari siswa...</div>';

    try {
        const url = `${PLG_MOB_SEARCH_URL}?q=${encodeURIComponent(q)}&kelas=${encodeURIComponent(cls)}&unit=${encodeURIComponent(PLG_MOB_UNIT)}`;
        const res = await fetch(url);
        const json = await res.json();
        if (seq !== mobPlgSearchSeq) return;
        mobPlgSearchResults = (json.success && Array.isArray(json.items)) ? json.items : [];
        if (mobPlgSearchResults.length === 0) {
            dd.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center">Siswa tidak ditemukan.</div>';
            return;
        }
        dd.innerHTML = mobPlgSearchResults.map((s, idx) => `
            <button type="button" onclick="pickMobPlgSiswa(${idx})" class="w-full text-left px-3 py-2.5 hover:bg-amber-50 flex items-center justify-between gap-2 cursor-pointer">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-900 truncate">${mobPlgEsc(s.nama_siswa)}</div>
                    <div class="text-[10px] text-slate-400">NISN: ${mobPlgEsc(s.nisn || '-')}</div>
                </div>
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold shrink-0">${mobPlgEsc(s.kelas)}</span>
            </button>
        `).join('');
    } catch (e) {
        dd.innerHTML = '<div class="p-3 text-xs text-rose-500 text-center">Gagal memuat siswa.</div>';
    }
}

function pickMobPlgSiswa(idx) {
    const s = mobPlgSearchResults[idx];
    if (!s) return;
    document.getElementById('mob-plg-siswa-id').value = String(s.id);
    document.getElementById('mob-plg-student').value = s.nama_siswa;
    document.getElementById('mob-plg-nisn').value = s.nisn || '';
    document.getElementById('mob-plg-class').value = s.kelas || '';
    document.getElementById('mob-plg-unit').value = s.unit || PLG_MOB_UNIT;
    const pill = document.getElementById('mob-plg-selected-pill');
    if (pill) {
        pill.textContent = `✓ Terpilih: ${s.nama_siswa} (${s.kelas})`;
        pill.classList.remove('hidden');
    }
    document.getElementById('mob-plg-siswa-dropdown')?.classList.add('hidden');
}

async function submitMobilePelanggaran(btn) {
    const siswaId   = document.getElementById('mob-plg-siswa-id')?.value || '';
    const student   = document.getElementById('mob-plg-student')?.value.trim() || '';
    const nisn      = document.getElementById('mob-plg-nisn')?.value || '';
    const kelas     = document.getElementById('mob-plg-class')?.value || '';
    const unit      = document.getElementById('mob-plg-unit')?.value || '';
    const waktu     = document.getElementById('mob-plg-time')?.value || '';
    const kategori  = document.getElementById('mob-plg-kategori')?.value || 'Ringan';
    const jenis     = document.getElementById('mob-plg-jenis')?.value.trim() || '';
    const poin      = document.getElementById('mob-plg-poin')?.value || '5';
    const lokasi    = document.getElementById('mob-plg-lokasi')?.value || '';
    const tindakan  = document.getElementById('mob-plg-tindakan')?.value || '';
    const status    = document.getElementById('mob-plg-status')?.value || 'Dalam Pembinaan';
    const kronologi = document.getElementById('mob-plg-kronologi')?.value.trim() || '';
    const fotoInput = document.getElementById('mob-plg-foto');

    if (!siswaId || !kelas) {
        AndroidUI.toast('Pilih siswa terlebih dahulu dari daftar pencarian.', 'error');
        return;
    }
    if (!jenis) {
        AndroidUI.toast('Jenis pelanggaran wajib diisi.', 'error');
        return;
    }

    AndroidUI.setButtonLoading(btn, 'Menyimpan...');

    try {
        const fd = new FormData();
        fd.append('siswa_id', siswaId);
        fd.append('nama_siswa', student);
        fd.append('nisn', nisn);
        fd.append('kelas', kelas);
        fd.append('unit', unit);
        fd.append('waktu', waktu);
        fd.append('kategori', kategori);
        fd.append('jenis_pelanggaran', jenis);
        fd.append('poin', poin);
        fd.append('lokasi', lokasi);
        fd.append('tindakan_pembinaan', tindakan);
        fd.append('status', status);
        fd.append('kronologi', kronologi);
        if (fotoInput && fotoInput.files && fotoInput.files[0]) {
            fd.append('foto_bukti', fotoInput.files[0]);
        }

        const res = await fetch(PLG_MOB_SUBMIT_URL, { method: 'POST', body: fd });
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
            const elT = document.getElementById('stat-plg-today');
            const elM = document.getElementById('stat-plg-month');
            const elP = document.getElementById('stat-plg-poin');
            if (elT) elT.textContent = String(json.summary.todayCount ?? 0);
            if (elM) elM.textContent = String(json.summary.monthCount ?? 0);
            if (elP) elP.textContent = String(json.summary.monthPoin ?? 0);
        }

        document.getElementById('pelanggaran-empty-state')?.remove();
        const container = document.getElementById('pelanggaran-list-container');
        if (container) {
            const slugCls = (rec.class || '').toLowerCase().replace(/[^a-z0-9]/g, '');
            const katBadge = rec.kategori === 'Berat'
                ? 'bg-rose-100 text-rose-800 border-rose-200'
                : (rec.kategori === 'Sedang' ? 'bg-orange-100 text-orange-800 border-orange-200' : 'bg-amber-50 text-amber-800 border-amber-200');
            const stBadge = rec.status === 'Panggilan Ortu'
                ? 'bg-rose-100 text-rose-800 border-rose-200'
                : (rec.status === 'Selesai Dibina' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200');

            const card = document.createElement('div');
            card.className = 'plg-record-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2.5 transition-all';
            card.setAttribute('data-id', String(rec.id));
            card.setAttribute('data-kat', rec.kategori);
            card.setAttribute('data-class', slugCls);
            card.setAttribute('data-search', `${rec.studentName} ${rec.nisn} ${rec.class} ${rec.jenis} ${rec.lokasi}`.toLowerCase());
            card.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm shrink-0 border border-amber-100">⚠️</div>
                        <div class="min-w-0">
                            <h4 class="font-black text-slate-900 text-xs truncate leading-tight">${mobPlgEsc(rec.studentName)}</h4>
                            <p class="text-[10px] text-slate-400 font-semibold truncate mt-0.5">
                                <span class="text-amber-700 font-bold">${mobPlgEsc(rec.class)}</span> • NISN: ${mobPlgEsc(rec.nisn)}
                            </p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-black border ${katBadge}">${mobPlgEsc(rec.kategori)}</span>
                        <div class="text-[10.5px] font-black text-rose-700 mt-0.5">+${rec.poin} Poin</div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold border ${stBadge}">${mobPlgEsc(rec.status)}</span>
                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-sky-50 text-sky-700 border border-sky-200">📱 Portal Guru</span>
                    ${rec.lokasi ? `<span class="px-2 py-0.5 rounded-full text-[9.5px] font-semibold bg-slate-100 text-slate-600">📍 ${mobPlgEsc(rec.lokasi)}</span>` : ''}
                </div>
                <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-xs">
                    <div class="font-bold text-slate-900">${mobPlgEsc(rec.jenis)}</div>
                    <div class="flex items-start gap-1.5 text-slate-700"><span class="text-[11px] font-bold text-slate-400 shrink-0">Tindakan:</span><span class="font-bold text-primary-800">${mobPlgEsc(rec.tindakan)}</span></div>
                    ${rec.kronologi ? `<div class="flex items-start gap-1.5 text-slate-600 text-[11px]"><span class="font-bold text-slate-400 shrink-0">Kronologi:</span><span class="italic">${mobPlgEsc(rec.kronologi)}</span></div>` : ''}
                    ${rec.fotoBukti ? `<div class="pt-1"><a href="${mobPlgEsc(rec.fotoBukti)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">📷 Lihat Foto Bukti &nearr;</a></div>` : ''}
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-50">
                    <span class="truncate">Oleh: ${mobPlgEsc(rec.recordedBy)}</span>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="font-semibold text-slate-500">${mobPlgEsc(rec.date)}, ${mobPlgEsc(rec.time)}</span>
                        <button type="button" onclick="deleteMobilePelanggaran(${rec.id}, this)" class="text-rose-500 font-bold cursor-pointer">✕</button>
                    </div>
                </div>
            `;
            container.prepend(card);
            filterPelanggaranMobile();
            if (window.lucide) window.lucide.createIcons();
        }

        AndroidUI.success({
            title: 'Pelanggaran Tercatat! ⚠️✓',
            subtitle: 'Tersinkron ke Kelola Pelanggaran Siswa',
            message: `Pelanggaran <strong>${mobPlgEsc(rec.studentName)}</strong> (${mobPlgEsc(rec.class)}, ${mobPlgEsc(rec.kategori)} +${rec.poin} poin) berhasil disimpan & langsung muncul di Portal Web.`,
            buttonText: 'Tutup'
        });
    } catch (err) {
        AndroidUI.resetButton(btn);
        AndroidUI.toast('Kesalahan jaringan: ' + err.message, 'error');
    }
}

async function deleteMobilePelanggaran(id, btnEl) {
    if (!confirm('Hapus catatan pelanggaran ini?')) return;
    try {
        const fd = new FormData();
        fd.append('id', String(id));
        const res = await fetch(PLG_MOB_DELETE_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success) {
            AndroidUI.toast(json.message || 'Gagal menghapus catatan.', 'error');
            return;
        }
        btnEl?.closest('.plg-record-card')?.remove();
        filterPelanggaranMobile();
        AndroidUI.toast('Catatan pelanggaran dihapus.', 'success');
    } catch (err) {
        AndroidUI.toast('Gagal menghapus: ' + err.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();
});
</script>
