<?php
/**
 * View Utama Modul Kelola BPI Guru (Group: Kepegawaian)
 * Tabs: Dashboard | Data Absen BPI (Filter Tanggal Mulai - Selesai + Persentase) | Kelompok UPA (Drag & Drop)
 */
$canCreate = !empty($access['can_create']);
$canUpdate = !empty($access['can_update']);
$canDelete = !empty($access['can_delete']);
$canCetak  = !empty($access['can_cetak']);
$canInputAbsen = $canCreate || $canUpdate;

$startDate  = $filters['start_date'] ?? date('Y-m-01');
$endDate    = $filters['end_date'] ?? date('Y-m-t');
$kelompokId = (int)($filters['kelompok_id'] ?? 0);
$unitFilter = $filters['unit'] ?? '';
$qFilter    = $filters['q'] ?? '';

$dashSum    = $dashboardData['summary_absen'] ?? ['persen_hadir' => 0, 'hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'total_peserta' => 0];
$rekapRows  = $rekapAbsen['rows'] ?? [];
$rekapSum   = $rekapAbsen['summary'] ?? $dashSum;

$pctColor = static function (float $pct): array {
    if ($pct >= 80.0) {
        return ['bar' => 'bg-emerald-500', 'text' => 'text-emerald-700', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200'];
    }
    if ($pct >= 60.0) {
        return ['bar' => 'bg-amber-500', 'text' => 'text-amber-700', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200'];
    }
    return ['bar' => 'bg-rose-500', 'text' => 'text-rose-700', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200'];
};
?>

<div class="space-y-5">
    <!-- Top Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center shadow-lg shadow-emerald-500/25 text-xl shrink-0">
                🕌
            </div>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight truncate">Kelola BPI Guru</h1>
                <p class="text-xs text-slate-500">
                    Dashboard pembinaan BPI, data absensi &amp; persentase kehadiran berdasarkan periode tanggal, serta pengaturan <strong>Kelompok UPA (Drag &amp; Drop)</strong>.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <?php if ($canInputAbsen): ?>
                <button type="button" onclick="openModalInputAbsenBpi(null, <?= $kelompokId ?>)"
                        class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md shadow-emerald-500/20 cursor-pointer">
                    + Input Absen BPI
                </button>
            <?php endif; ?>
            <a href="<?= url('kelola-bpi-guru?tab=upa') ?>"
               class="px-3.5 py-2.5 rounded-xl <?= $tab === 'upa' ? 'bg-teal-600 text-white' : 'bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200' ?> text-xs font-bold">
                👥 Kelompok UPA
            </a>
            <?php if ($canCetak): ?>
                <a href="<?= url('kelola-bpi-guru/export?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '&kelompok_id=' . $kelompokId . '&unit=' . urlencode($unitFilter) . '&q=' . urlencode($qFilter)) ?>"
                   data-no-pjax
                   class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                    📥 Export Excel
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($tab === 'dashboard'): ?>
        <!-- ==================== TAB 1: DASHBOARD BPI GURU ==================== -->
        <form method="GET" action="<?= url('kelola-bpi-guru') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-end gap-3 text-xs">
            <input type="hidden" name="tab" value="dashboard">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= e($startDate) ?>" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Tanggal Selesai</label>
                <input type="date" name="end_date" value="<?= e($endDate) ?>" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Unit</label>
                <select name="unit" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Unit</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>" <?= $unitFilter === $uo ? 'selected' : '' ?>><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">Terapkan Filter</button>
            <div class="ml-auto text-right hidden sm:block">
                <div class="text-[10.5px] font-bold text-slate-400 uppercase">Periode Ditampilkan</div>
                <div class="font-extrabold text-slate-800"><?= e(BpiGuruModel::formatTanggalIndo($startDate)) ?> – <?= e(BpiGuruModel::formatTanggalIndo($endDate)) ?></div>
            </div>
        </form>

        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Kelompok UPA Aktif</div>
                <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)$dashboardData['total_kelompok'] ?> Kelompok</div>
                <div class="text-[11px] text-slate-500 mt-0.5">
                    <strong class="text-emerald-700"><?= (int)$dashboardData['total_masuk_upa'] ?></strong> masuk UPA &bull;
                    <strong class="text-amber-700"><?= (int)$dashboardData['belum_masuk_upa'] ?></strong> belum masuk
                </div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-teal-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-teal-700 uppercase">Total Pertemuan BPI</div>
                <div class="text-2xl font-black text-teal-800 mt-1"><?= (int)$dashboardData['total_pertemuan'] ?> Sesi</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Dalam rentang tanggal terpilih</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-emerald-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-emerald-700 uppercase">Persentase Kehadiran</div>
                <div class="text-2xl font-black text-emerald-700 mt-1 font-mono"><?= number_format((float)$dashSum['persen_hadir'], 1) ?>%</div>
                <div class="w-full h-1.5 rounded-full bg-emerald-100 mt-1.5 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-500" style="width: <?= min(100, max(0, (float)$dashSum['persen_hadir'])) ?>%"></div>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-indigo-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-indigo-700 uppercase">Rekap Status Hadir</div>
                <div class="flex flex-wrap items-center gap-1.5 mt-2 text-[11px] font-extrabold">
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800">H: <?= (int)$dashSum['hadir'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-sky-100 text-sky-800">I: <?= (int)$dashSum['izin'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800">S: <?= (int)$dashSum['sakit'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-800">A: <?= (int)$dashSum['alpa'] ?></span>
                </div>
                <div class="text-[10.5px] text-slate-400 mt-1">Total tercatat: <?= (int)$dashSum['total_tercatat'] ?> entri</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Grafik Persentase Kehadiran per Kelompok UPA -->
            <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">📊 Persentase Kehadiran per Kelompok UPA</h2>
                        <p class="text-xs text-slate-500">Perbandingan keaktifan dan kehadiran setiap Kelompok UPA pada periode terpilih.</p>
                    </div>
                    <a href="<?= url('kelola-bpi-guru?tab=upa') ?>" class="text-xs font-bold text-emerald-700 hover:underline shrink-0">Kelola UPA &rarr;</a>
                </div>

                <?php if (empty($dashboardData['per_kelompok'])): ?>
                    <div class="py-10 text-center rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500 space-y-2">
                        <div class="text-2xl">🕌</div>
                        <div class="font-bold text-slate-700">Belum ada Kelompok UPA</div>
                        <p>Buka tab <strong>Kelompok UPA</strong> untuk membuat kelompok dan menyusun anggotanya secara drag &amp; drop.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($dashboardData['per_kelompok'] as $pk):
                            $c = $pctColor((float)$pk['persen_hadir']);
                        ?>
                            <div class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <a href="<?= url('kelola-bpi-guru?tab=absen&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '&kelompok_id=' . (int)$pk['id']) ?>"
                                               class="font-extrabold text-xs text-slate-900 hover:text-emerald-700"><?= e($pk['nama_kelompok']) ?></a>
                                            <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-600"><?= e($pk['unit']) ?></span>
                                        </div>
                                        <div class="text-[10.5px] text-slate-500 mt-0.5">
                                            🕌 Pembina: <?= e($pk['pembina_display']) ?> &bull; 👑 Ketua: <?= e($pk['ketua_display'] ?? 'Belum ditentukan') ?> &bull; 👥 <?= (int)$pk['jumlah_anggota'] ?> anggota &bull; 🗓️ <?= (int)$pk['total_pertemuan'] ?> pertemuan
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full border text-xs font-mono font-black shrink-0 <?= $c['badge'] ?>">
                                        <?= number_format((float)$pk['persen_hadir'], 1) ?>%
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full rounded-full <?= $c['bar'] ?>" style="width: <?= min(100, max(0, (float)$pk['persen_hadir'])) ?>%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[10.5px] text-slate-500">
                                    <span>H: <strong class="text-emerald-700"><?= (int)$pk['hadir'] ?></strong> &bull; I: <strong class="text-sky-700"><?= (int)$pk['izin'] ?></strong> &bull; S: <strong class="text-amber-700"><?= (int)$pk['sakit'] ?></strong> &bull; A: <strong class="text-rose-700"><?= (int)$pk['alpa'] ?></strong></span>
                                    <?php if ($canInputAbsen): ?>
                                        <button type="button" onclick="openModalInputAbsenBpi(null, <?= (int)$pk['id'] ?>)" class="font-bold text-teal-700 hover:underline cursor-pointer">+ Input Absen</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pertemuan BPI Terbaru -->
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">🗓️ Pertemuan BPI Terbaru</h2>
                        <p class="text-xs text-slate-500">Catatan liqo / pertemuan terakhir dalam periode.</p>
                    </div>
                    <a href="<?= url('kelola-bpi-guru?tab=absen&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="text-xs font-bold text-emerald-700 hover:underline shrink-0">Lihat Semua &rarr;</a>
                </div>

                <?php if (empty($dashboardData['recent_pertemuan'])): ?>
                    <div class="py-10 text-center rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-400">
                        Belum ada pertemuan BPI yang diinput pada periode ini.
                    </div>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($dashboardData['recent_pertemuan'] as $rp):
                            $rpJson = htmlspecialchars(json_encode($rp, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            $rc = $pctColor((float)$rp['persen_hadir']);
                        ?>
                            <div class="p-3 rounded-2xl border border-slate-200/80 bg-slate-50/50 space-y-1.5 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-extrabold text-slate-900 truncate"><?= e($rp['nama_kelompok']) ?></div>
                                        <div class="text-[10.5px] text-slate-500">📅 <?= e(BpiGuruModel::formatTanggalIndo($rp['tanggal'])) ?><?= !empty($rp['materi']) ? ' • ' . e($rp['materi']) : '' ?></div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full border text-[10.5px] font-mono font-extrabold shrink-0 <?= $rc['badge'] ?>">
                                        <?= number_format((float)$rp['persen_hadir'], 1) ?>%
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-[10.5px]">
                                    <span class="font-mono text-slate-500">H: <?= (int)$rp['hadir_cnt'] ?> • I: <?= (int)$rp['izin_cnt'] ?> • S: <?= (int)$rp['sakit_cnt'] ?> • A: <?= (int)$rp['alpa_cnt'] ?></span>
                                    <?php if ($canInputAbsen): ?>
                                        <button type="button" onclick="openModalInputAbsenBpi(<?= $rpJson ?>, <?= (int)$rp['kelompok_id'] ?>)" class="font-bold text-amber-700 hover:underline cursor-pointer">✏️ Edit</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($tab === 'absen'): ?>
        <!-- ==================== TAB 2: DATA ABSEN BPI (FILTER TANGGAL MULAI - SELESAI + PERSENTASE) ==================== -->
        <form method="GET" action="<?= url('kelola-bpi-guru') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs">
            <input type="hidden" name="tab" value="absen">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= e($startDate) ?>" class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50/30 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Tanggal Selesai</label>
                <input type="date" name="end_date" value="<?= e($endDate) ?>" class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50/30 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Kelompok UPA</label>
                <select name="kelompok_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="0">Semua Kelompok UPA</option>
                    <?php foreach ($kelompokList as $kl): ?>
                        <option value="<?= (int)$kl['id'] ?>" <?= $kelompokId === (int)$kl['id'] ? 'selected' : '' ?>><?= e($kl['nama_kelompok']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Unit</label>
                <select name="unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Unit</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>" <?= $unitFilter === $uo ? 'selected' : '' ?>><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Cari Guru / UPA</label>
                <input type="text" name="q" value="<?= e($qFilter) ?>" placeholder="Nama guru / NIY..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
            </div>
            <div class="flex items-end gap-1.5">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">Filter</button>
                <a href="<?= url('kelola-bpi-guru?tab=absen') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold" title="Reset Filter">↺</a>
            </div>
        </form>

        <!-- Banner Ringkasan Persentase Kehadiran Periode -->
        <?php $sumCol = $pctColor((float)$rekapSum['persen_hadir']); ?>
        <div class="bg-gradient-to-r from-emerald-50 via-white to-teal-50/70 rounded-3xl border border-emerald-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">
                    📅 Periode: <?= e(BpiGuruModel::formatTanggalIndo($startDate)) ?> s.d. <?= e(BpiGuruModel::formatTanggalIndo($endDate)) ?>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="font-bold text-slate-700">👥 <?= (int)$rekapSum['total_peserta'] ?> Peserta UPA</span>
                    <span class="font-bold text-teal-800">🗓️ <?= count($pertemuanList) ?> Pertemuan</span>
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold">Hadir: <?= (int)$rekapSum['hadir'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-sky-100 text-sky-800 font-bold">Izin: <?= (int)$rekapSum['izin'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 font-bold">Sakit: <?= (int)$rekapSum['sakit'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-800 font-bold">Alpa: <?= (int)$rekapSum['alpa'] ?></span>
                </div>
            </div>
            <div class="flex items-center gap-4 shrink-0">
                <div class="text-right">
                    <div class="text-[10.5px] font-bold text-slate-500 uppercase">Persentase Kehadiran</div>
                    <div class="text-2xl font-black font-mono <?= $sumCol['text'] ?>"><?= number_format((float)$rekapSum['persen_hadir'], 1) ?>%</div>
                </div>
                <div class="w-28 h-3 rounded-full bg-slate-200 overflow-hidden hidden sm:block">
                    <div class="h-full rounded-full <?= $sumCol['bar'] ?>" style="width: <?= min(100, max(0, (float)$rekapSum['persen_hadir'])) ?>%"></div>
                </div>
            </div>
        </div>

        <!-- TABEL 1: REKAP PERSENTASE KEHADIRAN PER GURU / PEGAWAI -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">📈 Rekap &amp; Persentase Kehadiran BPI per Guru</h2>
                    <p class="text-xs text-slate-500">Dihitung otomatis dari seluruh pertemuan Kelompok UPA dalam rentang tanggal mulai – tanggal selesai.</p>
                </div>
                <?php if ($canInputAbsen): ?>
                    <button type="button" onclick="openModalInputAbsenBpi(null, <?= $kelompokId ?>)"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">
                        + Input Absen Pertemuan Baru
                    </button>
                <?php endif; ?>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold text-slate-600 uppercase">
                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                            <th class="py-2.5 px-3">Nama Guru / Pegawai</th>
                            <th class="py-2.5 px-3">Kelompok UPA, Pembina &amp; Ketua</th>
                            <th class="py-2.5 px-3 text-center">Pertemuan</th>
                            <th class="py-2.5 px-3 text-center">Hadir</th>
                            <th class="py-2.5 px-3 text-center">Izin</th>
                            <th class="py-2.5 px-3 text-center">Sakit</th>
                            <th class="py-2.5 px-3 text-center">Alpa</th>
                            <th class="py-2.5 px-3 min-w-[170px]">Persentase Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($rekapRows)): ?>
                            <tr>
                                <td colspan="9" class="py-10 text-center text-slate-400">
                                    Belum ada data peserta UPA pada filter ini. Silakan atur anggota di tab <a href="<?= url('kelola-bpi-guru?tab=upa') ?>" class="text-emerald-700 font-bold underline">Kelompok UPA</a> terlebih dahulu.
                                </td>
                            </tr>
                        <?php else: foreach ($rekapRows as $i => $r):
                            $rc = $pctColor((float)$r['persen_hadir']);
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3 text-center font-bold text-slate-400"><?= $i + 1 ?></td>
                                <td class="py-2.5 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($r['nama']) ?></div>
                                    <div class="text-[10.5px] text-slate-500"><?= e($r['unit_tugas']) ?><?= !empty($r['niy']) ? ' • ' . e($r['niy']) : '' ?></div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-800"><?= e($r['nama_kelompok']) ?></div>
                                    <div class="text-[10.5px] text-slate-500">🕌 <?= e($r['pembina_display']) ?></div>
                                    <div class="text-[10.5px] text-emerald-700">👑 Ketua: <?= e($r['ketua_display'] ?? 'Belum ditentukan') ?></div>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-700"><?= (int)$r['total_pertemuan'] ?></td>
                                <td class="py-2.5 px-3 text-center font-mono font-extrabold text-emerald-700"><?= (int)$r['hadir'] ?></td>
                                <td class="py-2.5 px-3 text-center font-mono text-sky-700"><?= (int)$r['izin'] ?></td>
                                <td class="py-2.5 px-3 text-center font-mono text-amber-700"><?= (int)$r['sakit'] ?></td>
                                <td class="py-2.5 px-3 text-center font-mono text-rose-700"><?= (int)$r['alpa'] ?></td>
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center justify-between text-[11px] font-extrabold mb-1">
                                        <span class="<?= $rc['text'] ?>"><?= (int)$r['hadir'] ?>/<?= (int)$r['total_pertemuan'] ?> sesi</span>
                                        <span class="font-mono <?= $rc['text'] ?>"><?= number_format((float)$r['persen_hadir'], 1) ?>%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full <?= $rc['bar'] ?>" style="width: <?= min(100, max(0, (float)$r['persen_hadir'])) ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TABEL 2: DAFTAR RIWAYAT PERTEMUAN BPI PADA PERIODE -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">🗓️ Daftar Pertemuan &amp; Log Absensi BPI (<?= count($pertemuanList) ?> Pertemuan)</h2>
                <p class="text-xs text-slate-500">Klik <strong>Edit Absensi</strong> untuk memperbarui kehadiran anggota pada pertemuan tertentu.</p>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold text-slate-600 uppercase">
                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">Tanggal</th>
                            <th class="py-2.5 px-3">Kelompok UPA</th>
                            <th class="py-2.5 px-3">Materi / Pemateri</th>
                            <th class="py-2.5 px-3 text-center">H / I / S / A</th>
                            <th class="py-2.5 px-3 text-center">Kehadiran</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($pertemuanList)): ?>
                            <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada pertemuan BPI tercatat pada periode tanggal ini.</td></tr>
                        <?php else: foreach ($pertemuanList as $idx => $pt):
                            $ptJson = htmlspecialchars(json_encode($pt, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            $pc = $pctColor((float)$pt['persen_hadir']);
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="py-2.5 px-3 whitespace-nowrap font-bold text-slate-800"><?= e(BpiGuruModel::formatTanggalIndo($pt['tanggal'])) ?></td>
                                <td class="py-2.5 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($pt['nama_kelompok']) ?></div>
                                    <div class="text-[10.5px] text-slate-500">🕌 <?= e($pt['pembina_display']) ?></div>
                                    <div class="text-[10.5px] text-emerald-700">👑 Ketua: <?= e($pt['ketua_display'] ?? '-') ?></div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-slate-800"><?= e($pt['materi'] ?: '-') ?></div>
                                    <?php if (!empty($pt['pemateri']) || !empty($pt['lokasi'])): ?>
                                        <div class="text-[10.5px] text-slate-500"><?= e(trim(($pt['pemateri'] ? 'Pemateri: ' . $pt['pemateri'] : '') . ($pt['lokasi'] ? ' • 📍 ' . $pt['lokasi'] : ''), ' •')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono whitespace-nowrap">
                                    <span class="font-bold text-emerald-700"><?= (int)$pt['hadir_cnt'] ?></span> /
                                    <span class="text-sky-700"><?= (int)$pt['izin_cnt'] ?></span> /
                                    <span class="text-amber-700"><?= (int)$pt['sakit_cnt'] ?></span> /
                                    <span class="text-rose-700"><?= (int)$pt['alpa_cnt'] ?></span>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full border font-mono font-extrabold text-[11px] <?= $pc['badge'] ?>">
                                        <?= number_format((float)$pt['persen_hadir'], 1) ?>%
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                    <?php if ($canInputAbsen): ?>
                                        <button type="button" onclick="openModalInputAbsenBpi(<?= $ptJson ?>, <?= (int)$pt['kelompok_id'] ?>)"
                                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer">✏️ Edit Absensi</button>
                                    <?php endif; ?>
                                    <?php if ($canDelete || $canUpdate): ?>
                                        <form method="POST" action="<?= url('kelola-bpi-guru/absen/delete') ?>" onsubmit="return confirm('Hapus pertemuan BPI ini beserta seluruh absensinya?')" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$pt['id'] ?>">
                                            <input type="hidden" name="start_date" value="<?= e($startDate) ?>">
                                            <input type="hidden" name="end_date" value="<?= e($endDate) ?>">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold cursor-pointer">🗑️</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'upa'): ?>
        <!-- ==================== TAB 3: KELOMPOK UPA (DRAG & DROP) ==================== -->
        <?php include MODULES_PATH . '/kelola-bpi-guru/views/partials/tab_upa_dnd.php'; ?>
    <?php endif; ?>
</div>

<!-- ==================== MODAL INPUT / EDIT ABSENSI PERTEMUAN BPI ==================== -->
<?php if ($canInputAbsen): ?>
<div id="modalInputAbsenBpi" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-100 flex items-center justify-between shrink-0">
            <div>
                <h3 id="mab_title" class="text-sm font-extrabold text-slate-900">✅ Input Absensi Pertemuan BPI</h3>
                <p class="text-[11px] text-slate-500">Pilih Kelompok UPA dan tanggal pertemuan, lalu tandai kehadiran setiap anggota.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalInputAbsenBpi').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-bpi-guru/absen/store') ?>" class="p-6 space-y-4 text-xs overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="mab_id" value="">
            <input type="hidden" name="return_tab" value="<?= e($tab === 'dashboard' ? 'dashboard' : 'absen') ?>">
            <input type="hidden" name="start_date" value="<?= e($startDate) ?>">
            <input type="hidden" name="end_date" value="<?= e($endDate) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelompok UPA <span class="text-rose-500">*</span></label>
                    <select name="kelompok_id" id="mab_kelompok" required onchange="renderModalAbsenMembers()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/40 font-bold text-slate-900">
                        <option value="">— Pilih Kelompok UPA —</option>
                        <?php foreach ($kelompokList as $kl): ?>
                            <option value="<?= (int)$kl['id'] ?>"><?= e($kl['nama_kelompok']) ?> (<?= (int)$kl['jumlah_anggota'] ?> anggota)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Pertemuan <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal" id="mab_tanggal" value="<?= date('Y-m-d') ?>" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Materi / Tema BPI (Opsional)</label>
                    <input type="text" name="materi" id="mab_materi" placeholder="Contoh: Tafsir QS. Luqman / Tarbiyah Ruhiyah"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pemateri / Pembina</label>
                        <input type="text" name="pemateri" id="mab_pemateri" placeholder="Nama pembina..."
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Lokasi</label>
                        <input type="text" name="lokasi" id="mab_lokasi" placeholder="Masjid / Ruang..."
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                    </div>
                </div>
            </div>

            <!-- Daftar Anggota untuk Diabsen -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-extrabold text-slate-800">👥 Daftar Hadir Anggota Kelompok UPA</div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="bpiSetAllModalStatus('Hadir')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold cursor-pointer">✓ Hadir Semua</button>
                        <button type="button" onclick="bpiSetAllModalStatus('Alpa')" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold cursor-pointer">Alpa Semua</button>
                    </div>
                </div>
                <div id="mab_members_wrap" class="border border-slate-200 rounded-2xl overflow-hidden">
                    <div class="p-6 text-center text-slate-400">Pilih Kelompok UPA terlebih dahulu untuk menampilkan daftar anggotanya.</div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalInputAbsenBpi').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">💾 Simpan Absensi BPI</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
window.BPI_KELOMPOK_DATA = <?= json_encode($kelompokList, JSON_UNESCAPED_UNICODE) ?>;
let bpiCurrentAbsensiMap = {};

function bpiEscHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function openModalInputAbsenBpi(existingPert, presetKelompokId) {
    const m = document.getElementById('modalInputAbsenBpi');
    if (!m) return;

    document.getElementById('mab_title').textContent = existingPert ? '✏️ Edit Pertemuan & Absensi BPI' : '✅ Input Absensi Pertemuan BPI';
    document.getElementById('mab_id').value = existingPert ? (existingPert.id || '') : '';
    document.getElementById('mab_tanggal').value = existingPert ? (existingPert.tanggal || new Date().toISOString().slice(0, 10)) : new Date().toISOString().slice(0, 10);
    document.getElementById('mab_materi').value = existingPert ? (existingPert.materi || '') : '';
    document.getElementById('mab_pemateri').value = existingPert ? (existingPert.pemateri || '') : '';
    document.getElementById('mab_lokasi').value = existingPert ? (existingPert.lokasi || '') : '';

    bpiCurrentAbsensiMap = (existingPert && existingPert.absensi_map) ? existingPert.absensi_map : {};

    const sel = document.getElementById('mab_kelompok');
    const targetKelId = existingPert ? Number(existingPert.kelompok_id) : (Number(presetKelompokId) || (window.BPI_KELOMPOK_DATA.length ? Number(window.BPI_KELOMPOK_DATA[0].id) : 0));
    if (sel) {
        // Refresh options jika BPI_KELOMPOK_DATA baru di-update dari drag & drop
        sel.innerHTML = '<option value="">— Pilih Kelompok UPA —</option>' + window.BPI_KELOMPOK_DATA.map(k =>
            `<option value="${k.id}">${bpiEscHtml(k.nama_kelompok)} (${(k.anggota || []).length} anggota)</option>`
        ).join('');
        sel.value = targetKelId > 0 ? String(targetKelId) : '';
    }

    renderModalAbsenMembers(!existingPert);
    m.classList.remove('hidden');
}

function renderModalAbsenMembers(fillDefaultMeta) {
    const wrap = document.getElementById('mab_members_wrap');
    const kid = Number(document.getElementById('mab_kelompok')?.value || 0);
    if (!wrap) return;

    const kel = window.BPI_KELOMPOK_DATA.find(k => Number(k.id) === kid);
    if (!kel) {
        wrap.innerHTML = '<div class="p-6 text-center text-slate-400">Pilih Kelompok UPA terlebih dahulu untuk menampilkan daftar anggotanya.</div>';
        return;
    }

    if (fillDefaultMeta) {
        const pemEl = document.getElementById('mab_pemateri');
        const lokEl = document.getElementById('mab_lokasi');
        if (pemEl && !pemEl.value) {
            if (kel.pembina_display && kel.pembina_display !== 'Belum ditentukan') {
                pemEl.value = kel.pembina_display;
            } else if (kel.ketua_display && kel.ketua_display !== 'Belum ditentukan') {
                pemEl.value = kel.ketua_display;
            }
        }
        if (lokEl && !lokEl.value && kel.lokasi) {
            lokEl.value = kel.lokasi;
        }
    }

    const anggota = kel.anggota || [];
    if (!anggota.length) {
        wrap.innerHTML = '<div class="p-6 text-center text-amber-700 bg-amber-50/50">Kelompok UPA ini belum memiliki anggota. Tambahkan anggota terlebih dahulu di tab <strong>Kelompok UPA</strong>.</div>';
        return;
    }

    const btnStyles = {
        Hadir: 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-700',
        Izin:  'peer-checked:bg-sky-600 peer-checked:text-white peer-checked:border-sky-700',
        Sakit: 'peer-checked:bg-amber-600 peer-checked:text-white peer-checked:border-amber-700',
        Alpa:  'peer-checked:bg-rose-600 peer-checked:text-white peer-checked:border-rose-700',
    };

    const rowsHtml = anggota.map((a, idx) => {
        const rec = bpiCurrentAbsensiMap[a.pegawai_id] || bpiCurrentAbsensiMap[String(a.pegawai_id)] || null;
        const curSt = rec ? rec.status : 'Hadir';
        const curCat = rec ? (rec.catatan || '') : '';
        const pills = Object.entries(btnStyles).map(([st, cls]) => `
            <label class="cursor-pointer">
                <input type="radio" name="absen_status[${a.pegawai_id}]" value="${st}" class="sr-only peer bpi-modal-absen-radio" ${curSt === st ? 'checked' : ''}>
                <span class="inline-block px-2 py-1 rounded-lg border text-[10.5px] font-extrabold border-slate-200 bg-white text-slate-600 hover:bg-slate-50 ${cls}">${st}</span>
            </label>
        `).join('');

        return `
            <tr class="hover:bg-slate-50/70">
                <td class="py-2 px-2.5 text-center font-bold text-slate-400">${idx + 1}</td>
                <td class="py-2 px-2.5">
                    <div class="font-extrabold text-slate-900">${bpiEscHtml(a.nama)}</div>
                    <div class="text-[10px] text-slate-500">${bpiEscHtml(a.unit_tugas)}</div>
                </td>
                <td class="py-2 px-2.5"><div class="flex items-center justify-center gap-1 flex-wrap">${pills}</div></td>
                <td class="py-2 px-2.5">
                    <input type="text" name="absen_catatan[${a.pegawai_id}]" value="${bpiEscHtml(curCat)}" placeholder="Catatan..."
                           class="w-full px-2 py-1 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white text-[11px]">
                </td>
            </tr>
        `;
    }).join('');

    wrap.innerHTML = `
        <div class="overflow-x-auto max-h-72 overflow-y-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold text-slate-600 uppercase sticky top-0">
                        <th class="py-2 px-2.5 w-8 text-center">No</th>
                        <th class="py-2 px-2.5">Nama Anggota</th>
                        <th class="py-2 px-2.5 text-center">Kehadiran</th>
                        <th class="py-2 px-2.5">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">${rowsHtml}</tbody>
            </table>
        </div>
    `;
}

function bpiSetAllModalStatus(st) {
    document.querySelectorAll('.bpi-modal-absen-radio').forEach(r => {
        if (r.value === st) r.checked = true;
    });
}
</script>
