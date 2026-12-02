<?php
/**
 * View Utama Modul Kelola Izin Pegawai - Portal BIP
 * Tab: dashboard (Harian) | approve (Hierarki) | pengajuan | riwayat | hierarki
 */

$canCreate  = RBAC::hasAnyPermission(['izin_guru.create', 'izin_guru.update', 'izin_guru.approve']) || Auth::isSuperAdmin();
$canApprove = RBAC::hasPermission('izin_guru.approve') || Auth::isSuperAdmin();
$canManage  = RBAC::hasAnyPermission(['izin_guru.update', 'izin_guru.approve']) || Auth::isSuperAdmin();
$canDelete  = RBAC::hasAnyPermission(['izin_guru.delete', 'izin_guru.approve']) || Auth::isSuperAdmin();

$tglPrev = date('Y-m-d', strtotime($tanggalDash . ' -1 day'));
$tglNext = date('Y-m-d', strtotime($tanggalDash . ' +1 day'));
$tglToday = date('Y-m-d');

$formatIndoDate = function (?string $d): string {
    if (empty($d)) return '-';
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ts = strtotime($d);
    if (!$ts) return $d;
    return date('d', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
};

$renderStatusBadge = function (string $status): string {
    return match ($status) {
        'Disetujui' => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Disetujui</span>',
        'Ditolak'   => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">✕ Ditolak</span>',
        default     => '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">⏳ Menunggu</span>',
    };
};

$renderSkBadge = function (array $row): string {
    $isGuru = ($row['jenis_pegawai'] ?? '') === 'Guru';
    $cls = $isGuru
        ? 'bg-sky-50 text-sky-800 border-sky-200'
        : 'bg-violet-50 text-violet-800 border-violet-200';
    $noSk = !empty($row['no_sk']) ? '<div class="text-[10px] text-slate-400 font-mono mt-0.5">SK: ' . e($row['no_sk']) . '</div>' : '';
    $atasan = !empty($row['atasan_nama'])
        ? '<div class="text-[10px] text-violet-700 font-semibold mt-0.5 truncate max-w-[180px]" title="Atasan Langsung sesuai SK">👤 Atasan: ' . e($row['atasan_nama']) . '</div>'
        : '';
    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-extrabold border ' . $cls . '">' . e($row['label_sk'] ?? '-') . '</span>'
         . '<div class="text-[11px] text-slate-500 mt-0.5 truncate max-w-[180px]">' . e($row['jabatan_sk'] ?? '-') . '</div>'
         . $atasan
         . $noSk;
};

$renderJenisIzinBadge = function (array $row): string {
    if (($row['jenis_izin'] ?? '') === 'keluar_mengajar') {
        $jam = !empty($row['jam_keluar'])
            ? (substr((string)$row['jam_keluar'], 0, 5) . (!empty($row['jam_kembali']) ? ' - ' . substr((string)$row['jam_kembali'], 0, 5) : '') . ' WITA')
            : 'Keluar Sementara';
        $extra = '';
        if (!empty($row['kelas_terdampak'])) {
            $extra .= '<div class="text-[10.5px] text-slate-500 mt-0.5">Kelas: <strong>' . e($row['kelas_terdampak']) . '</strong></div>';
        }
        if (!empty($row['guru_pengganti'])) {
            $extra .= '<div class="text-[10.5px] text-slate-500">Pengganti: <strong>' . e($row['guru_pengganti']) . '</strong></div>';
        }
        return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">🚪 Izin Keluar Kelas</span>'
             . '<div class="text-[11px] font-semibold text-indigo-800 mt-0.5">' . e($jam) . '</div>'
             . $extra;
    }
    $kat = $row['kategori'] ?: 'Izin';
    return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-bold bg-amber-50 text-amber-800 border border-amber-200">📋 Izin Tidak Masuk</span>'
         . '<div class="text-[11px] font-semibold text-slate-700 mt-0.5">' . e($kat) . ' &bull; ' . (int)($row['jumlah_hari'] ?? 1) . ' hari</div>';
};

$renderStepTrail = function (array $row): string {
    $steps = $row['steps'] ?? [];
    if (empty($steps)) {
        return '<span class="text-[11px] text-slate-400">-</span>';
    }
    $html = '<div class="flex flex-wrap items-center gap-1">';
    foreach ($steps as $st) {
        $stCls = match ($st['status'] ?? 'Pending') {
            'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'Ditolak'   => 'bg-rose-50 text-rose-700 border-rose-200',
            'Dilewati'  => 'bg-slate-100 text-slate-400 border-slate-200 line-through',
            default     => 'bg-amber-50 text-amber-800 border-amber-200',
        };
        $icon = match ($st['status'] ?? 'Pending') {
            'Disetujui' => '✓',
            'Ditolak'   => '✕',
            'Dilewati'  => '–',
            default     => '•',
        };
        $roleLbl = $st['approver_pegawai_nama'] ?: ($st['approver_role'] ?: $st['step_nama']);
        $titleAttr = 'Tahap ' . (int)$st['step_order'] . ': ' . $st['step_nama'] . ' (' . $st['status'] . (!empty($st['approved_by_name']) ? ' oleh ' . $st['approved_by_name'] : '') . ')';
        $html .= '<span title="' . e($titleAttr) . '" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold border ' . $stCls . '">'
               . $icon . ' T' . (int)$st['step_order'] . ': ' . e($roleLbl) . '</span>';
    }
    $html .= '</div>';
    return $html;
};
?>

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold">Kepegawaian</span>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">Approval Berhierarki + Notifikasi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Izin Pegawai</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pantau izin harian <strong>Guru (PAUD–SMA)</strong> &amp; <strong>Support System</strong> berdasarkan SK Penugasan, lengkap dengan persetujuan berjenjang dan notifikasi otomatis ke masing-masing penyetuju.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($canCreate): ?>
                <button type="button" onclick="openIzinCreateModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs sm:text-sm font-bold shadow-sm cursor-pointer transition-colors">
                    <span>+ Input Izin Pegawai</span>
                </button>
            <?php endif; ?>
            <a href="<?= url('kelola-izin-guru/export?tanggal=' . urlencode($activeTab === 'dashboard' ? $tanggalDash : '')) ?>"
               data-no-pjax
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs sm:text-sm font-bold transition-colors">
                <span>⬇ Export Excel</span>
            </a>
        </div>
    </div>

    <!-- Quick Tabs Navigation (Mobile & Desktop) -->
    <div class="flex flex-wrap items-center gap-2">
        <?php
        $tabsNav = [
            'dashboard' => ['label' => 'Dashboard Harian', 'badge' => (int)$dashboardData['daily_total'], 'bcls' => 'bg-sky-100 text-sky-800'],
            'approve'   => ['label' => 'Verifikasi & Approve', 'badge' => (int)$dashboardData['total_pending'], 'bcls' => ((int)$dashboardData['my_turn_pending'] > 0 ? 'bg-rose-500 text-white' : 'bg-amber-100 text-amber-800')],
            'pengajuan' => ['label' => 'Data Pengajuan', 'badge' => count($pengajuanList), 'bcls' => 'bg-slate-200 text-slate-700'],
            'riwayat'   => ['label' => 'Riwayat Persetujuan', 'badge' => count($riwayatList), 'bcls' => 'bg-emerald-100 text-emerald-800'],
            'hierarki'  => ['label' => 'Hierarki Approval', 'badge' => count($hierarkiList), 'bcls' => 'bg-indigo-100 text-indigo-800'],
        ];
        foreach ($tabsNav as $tk => $tv):
            if ($tk === 'approve' && !$canApprove) continue;
            if ($tk === 'hierarki' && !$canManage) continue;
            $isAct = ($activeTab === $tk);
        ?>
            <a href="<?= url('kelola-izin-guru?tab=' . $tk) ?>"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold border transition-all <?= $isAct ? 'bg-primary-600 text-white border-primary-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-primary-300 hover:text-primary-700' ?>">
                <span><?= e($tv['label']) ?></span>
                <?php if ($tv['badge'] > 0): ?>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold <?= $isAct ? 'bg-white/20 text-white' : $tv['bcls'] ?>"><?= $tv['badge'] ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- TAB 1: DASHBOARD HARIAN PEGAWAI IZIN                          -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <?php if ($activeTab === 'dashboard'): ?>
        <!-- Filter Bar Harian -->
        <form method="GET" action="<?= url('kelola-izin-guru') ?>" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-wrap items-end gap-3 text-xs">
            <input type="hidden" name="tab" value="dashboard">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Tanggal Pantauan</label>
                <div class="flex items-center gap-1.5">
                    <a href="<?= url('kelola-izin-guru?tab=dashboard&tanggal=' . $tglPrev) ?>" class="px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700" title="Hari Sebelumnya">&larr;</a>
                    <input type="date" name="tanggal" value="<?= e($tanggalDash) ?>" onchange="this.form.submit()"
                           class="px-3 py-2 rounded-xl border border-slate-200 font-bold text-slate-800 outline-none focus:border-primary-500">
                    <a href="<?= url('kelola-izin-guru?tab=dashboard&tanggal=' . $tglNext) ?>" class="px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700" title="Hari Berikutnya">&rarr;</a>
                    <?php if ($tanggalDash !== $tglToday): ?>
                        <a href="<?= url('kelola-izin-guru?tab=dashboard&tanggal=' . $tglToday) ?>" class="px-2.5 py-2 rounded-xl bg-sky-50 text-sky-700 border border-sky-200 font-bold">Hari Ini</a>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Unit / Jenjang SK</label>
                <select name="unit_dash" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold outline-none">
                    <option value="">Semua Unit (PAUD–SMA &amp; Yayasan)</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>" <?= ($dashFilters['unit_sk'] === $uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Jenis Pegawai SK</label>
                <select name="jp_dash" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold outline-none">
                    <option value="">Semua (Guru &amp; Support System)</option>
                    <option value="Guru" <?= ($dashFilters['jenis_pegawai'] === 'Guru') ? 'selected' : '' ?>>Guru (PAUD–SMA)</option>
                    <option value="Support System" <?= ($dashFilters['jenis_pegawai'] === 'Support System') ? 'selected' : '' ?>>Support System / Staff</option>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Jenis Izin</label>
                <select name="ji_dash" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold outline-none">
                    <option value="">Semua Jenis Izin</option>
                    <option value="tidak_masuk" <?= ($dashFilters['jenis_izin'] === 'tidak_masuk') ? 'selected' : '' ?>>Izin Tidak Masuk</option>
                    <option value="keluar_mengajar" <?= ($dashFilters['jenis_izin'] === 'keluar_mengajar') ? 'selected' : '' ?>>Izin Keluar Kelas</option>
                </select>
            </div>
        </form>

        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wide">Izin Tanggal <?= e($formatIndoDate($tanggalDash)) ?></div>
                <div class="text-3xl font-black text-slate-900 mt-1"><?= (int)$dashboardData['daily_total'] ?> <span class="text-sm font-semibold text-slate-400">pegawai</span></div>
                <div class="flex flex-wrap gap-2 mt-2.5 text-[11px] font-bold">
                    <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200">Tidak Masuk: <?= (int)$dashboardData['daily_tidak_masuk'] ?></span>
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200">Keluar Kelas: <?= (int)$dashboardData['daily_keluar_kelas'] ?></span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wide">Komposisi SK Penugasan</div>
                <div class="text-3xl font-black text-sky-700 mt-1"><?= (int)$dashboardData['daily_guru'] ?> <span class="text-sm font-semibold text-slate-400">Guru</span> &bull; <span class="text-violet-700"><?= (int)$dashboardData['daily_support'] ?></span> <span class="text-sm font-semibold text-slate-400">Staff</span></div>
                <p class="text-[11px] text-slate-500 mt-2">Dibedakan otomatis dari SK Penugasan Pegawai (PAUD–SMA vs Support System).</p>
            </div>

            <div class="bg-white rounded-2xl border <?= (int)$dashboardData['my_turn_pending'] > 0 ? 'border-rose-300 ring-1 ring-rose-100' : 'border-slate-200/80' ?> p-5 shadow-xs">
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wide">Antrean Approval Pending</div>
                <div class="text-3xl font-black text-amber-600 mt-1"><?= (int)$dashboardData['total_pending'] ?></div>
                <div class="mt-2 flex items-center justify-between gap-2">
                    <?php if ((int)$dashboardData['my_turn_pending'] > 0): ?>
                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-extrabold animate-pulse">🔔 <?= (int)$dashboardData['my_turn_pending'] ?> Giliran Anda</span>
                    <?php else: ?>
                        <span class="text-[11px] text-slate-500">Semua giliran Anda beres</span>
                    <?php endif; ?>
                    <?php if ($canApprove): ?>
                        <a href="<?= url('kelola-izin-guru?tab=approve') ?>" class="text-[11px] font-bold text-primary-600 hover:underline">Buka Antrean &rarr;</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <div class="text-xs font-bold text-slate-500 uppercase tracking-wide">Rekap Bulan <?= date('F Y', strtotime($tanggalDash)) ?></div>
                <div class="text-3xl font-black text-emerald-700 mt-1"><?= (int)$dashboardData['month_approved'] ?> <span class="text-sm font-semibold text-slate-400">disetujui</span></div>
                <div class="text-[11px] text-slate-500 mt-2">
                    Total pengajuan bulan ini: <strong><?= (int)$dashboardData['month_total'] ?></strong> &bull; Ditolak: <strong class="text-rose-600"><?= (int)$dashboardData['month_rejected'] ?></strong>
                </div>
            </div>
        </div>

        <!-- Rekap Harian per Unit / Jenjang SK (PAUD - SMA - Yayasan) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Sebaran Pegawai Izin Harian per Unit / Jenjang SK (<?= e($formatIndoDate($tanggalDash)) ?>)</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <?php foreach ($dashboardData['daily_by_unit'] as $uStat):
                    $isSelectedUnit = ($dashFilters['unit_sk'] === $uStat['unit']);
                ?>
                    <a href="<?= url('kelola-izin-guru?tab=dashboard&tanggal=' . urlencode($tanggalDash) . '&unit_dash=' . urlencode($isSelectedUnit ? '' : $uStat['unit'])) ?>"
                       class="p-3.5 rounded-xl border transition-all <?= $isSelectedUnit ? 'bg-primary-50 border-primary-400 ring-1 ring-primary-200' : 'bg-slate-50/80 border-slate-200/80 hover:border-primary-300' ?>">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-slate-800"><?= e($uStat['unit']) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-black <?= $uStat['total'] > 0 ? 'bg-sky-600 text-white' : 'bg-slate-200 text-slate-500' ?>">
                                <?= (int)$uStat['total'] ?>
                            </span>
                        </div>
                        <div class="mt-2 flex items-center gap-2 text-[11px] text-slate-500">
                            <span>Guru: <strong class="text-sky-700"><?= (int)$uStat['guru'] ?></strong></span>
                            <span>&bull;</span>
                            <span>Staff: <strong class="text-violet-700"><?= (int)$uStat['support'] ?></strong></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Daftar Pegawai Izin Pada Tanggal Terpilih -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Daftar Harian Pegawai Izin — <?= e($formatIndoDate($tanggalDash)) ?></h2>
                    <p class="text-xs text-slate-500">Mencakup Izin Tidak Masuk dan Izin Keluar Kelas yang aktif pada tanggal tersebut.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold"><?= count($dashboardData['daily_list']) ?> Data</span>
            </div>

            <?php if (empty($dashboardData['daily_list'])): ?>
                <div class="p-10 text-center">
                    <div class="text-3xl mb-2">✅</div>
                    <h3 class="text-sm font-bold text-slate-800">Tidak ada pegawai yang izin pada <?= e($formatIndoDate($tanggalDash)) ?></h3>
                    <p class="text-xs text-slate-500 mt-1">Seluruh guru dan support system tercatat aktif tanpa pengajuan izin pada tanggal ini.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Pegawai</th>
                                <th class="py-3 px-3">SK Penugasan</th>
                                <th class="py-3 px-3">Jenis &amp; Detail Izin</th>
                                <th class="py-3 px-3">Alasan &amp; Lampiran</th>
                                <th class="py-3 px-3">Status &amp; Alur Approval</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($dashboardData['daily_list'] as $row):
                                $curStep = $row['current_step'] ?? null;
                                $isTurn = ($row['status'] === 'Menunggu Persetujuan')
                                    && $canApprove
                                    && IzinPegawaiModel::isCurrentUserTurnForStep($curStep, (string)$row['unit_sk'], $viewerContext);
                            ?>
                                <tr class="hover:bg-slate-50/80">
                                    <td class="py-3 px-4">
                                        <div class="font-extrabold text-slate-900"><?= e($row['nama_pegawai']) ?></div>
                                        <div class="text-[11px] text-slate-500 font-mono"><?= e($row['niy'] ?: '-') ?> &bull; <?= e($row['nomor_izin'] ?: ('#' . $row['id'])) ?></div>
                                    </td>
                                    <td class="py-3 px-3"><?= $renderSkBadge($row) ?></td>
                                    <td class="py-3 px-3">
                                        <?= $renderJenisIzinBadge($row) ?>
                                        <div class="text-[10.5px] text-slate-400 mt-0.5"><?= e(IzinPegawaiModel::formatTanggalDisplay($row)) ?></div>
                                    </td>
                                    <td class="py-3 px-3 max-w-xs">
                                        <p class="text-slate-700 leading-snug"><?= e($row['alasan']) ?></p>
                                        <?php if (!empty($row['lampiran_dokumen'])): ?>
                                            <a href="<?= url(ltrim((string)$row['lampiran_dokumen'], '/')) ?>" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-primary-600 hover:underline">📎 Lihat Lampiran</a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 space-y-1.5">
                                        <div><?= $renderStatusBadge($row['status']) ?></div>
                                        <?= $renderStepTrail($row) ?>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                        <?php if ($isTurn): ?>
                                            <button type="button" onclick='openApproveModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, "dashboard")'
                                                    class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">
                                                Proses Approve
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= url('kelola-izin-guru/cetak/' . (int)$row['id']) ?>" target="_blank" data-no-pjax
                                           class="inline-block px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Cetak</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- TAB 2: VERIFIKASI & APPROVE BERHIERARKI                       -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'approve'): ?>
        <form method="GET" action="<?= url('kelola-izin-guru') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3 text-xs">
            <input type="hidden" name="tab" value="approve">
            <input type="text" name="search_approve" value="<?= e($approveFilters['search']) ?>" placeholder="Cari nama pegawai / nomor izin / alasan..."
                   class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-200 outline-none focus:border-primary-500">
            <select name="unit_approve" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Semua Unit SK</option>
                <?php foreach ($unitOptions as $uo): ?>
                    <option value="<?= e($uo) ?>" <?= ($approveFilters['unit_sk'] === $uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="jp_approve" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Guru &amp; Support System</option>
                <option value="Guru" <?= ($approveFilters['jenis_pegawai'] === 'Guru') ? 'selected' : '' ?>>Guru (PAUD–SMA)</option>
                <option value="Support System" <?= ($approveFilters['jenis_pegawai'] === 'Support System') ? 'selected' : '' ?>>Support System</option>
            </select>
            <select name="ji_approve" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Semua Jenis Izin</option>
                <option value="tidak_masuk" <?= ($approveFilters['jenis_izin'] === 'tidak_masuk') ? 'selected' : '' ?>>Izin Tidak Masuk</option>
                <option value="keluar_mengajar" <?= ($approveFilters['jenis_izin'] === 'keluar_mengajar') ? 'selected' : '' ?>>Izin Keluar Kelas</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 text-white font-bold cursor-pointer">Filter</button>
        </form>

        <?php if (empty($pendingList)): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center">
                <div class="text-4xl mb-2">🎉</div>
                <h3 class="text-base font-extrabold text-slate-800">Tidak ada antrean approval izin</h3>
                <p class="text-xs text-slate-500 mt-1">Seluruh pengajuan izin pegawai sudah diproses.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($pendingList as $item):
                    $curStep = $item['current_step'] ?? null;
                    $isMyTurn = IzinPegawaiModel::isCurrentUserTurnForStep($curStep, (string)$item['unit_sk'], $viewerContext);
                    $isHighlighted = ($highlightId > 0 && (int)$item['id'] === $highlightId);
                ?>
                    <div class="bg-white rounded-2xl border <?= $isHighlighted ? 'border-primary-500 ring-2 ring-primary-200' : ($isMyTurn ? 'border-amber-300' : 'border-slate-200/80') ?> shadow-xs p-5">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                            <div class="space-y-2 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700"><?= e($item['nomor_izin'] ?: ('IZN-' . $item['id'])) ?></span>
                                    <?= $renderStatusBadge($item['status']) ?>
                                    <?php if ($isMyTurn): ?>
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-600 text-white text-[10.5px] font-extrabold">🔔 Giliran Anda Approve (Tahap <?= (int)($curStep['step_order'] ?? 1) ?>)</span>
                                    <?php elseif ($curStep): ?>
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10.5px] font-bold">Menunggu: <?= e($curStep['approver_pegawai_nama'] ?: ($curStep['approver_role'] ?: $curStep['step_nama'])) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <div>
                                        <h3 class="text-base font-extrabold text-slate-900"><?= e($item['nama_pegawai']) ?></h3>
                                        <p class="text-xs text-slate-500">NIY: <?= e($item['niy'] ?: '-') ?> &bull; Diajukan <?= date('d M Y, H:i', strtotime((string)$item['created_at'])) ?></p>
                                    </div>
                                    <div class="pl-3 border-l border-slate-200"><?= $renderSkBadge($item) ?></div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-xs">
                                        <?= $renderJenisIzinBadge($item) ?>
                                        <div class="text-slate-600 font-semibold mt-1">Tanggal: <?= e(IzinPegawaiModel::formatTanggalDisplay($item, 'd M Y')) ?></div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-xs">
                                        <div class="font-bold text-slate-600 mb-0.5">Alasan Izin:</div>
                                        <p class="text-slate-800"><?= e($item['alasan']) ?></p>
                                        <?php if (!empty($item['tugas_siswa'])): ?>
                                            <div class="mt-1 text-[11px] text-slate-600"><strong>Tugas Siswa:</strong> <?= e($item['tugas_siswa']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['lampiran_dokumen'])): ?>
                                            <a href="<?= url(ltrim((string)$item['lampiran_dokumen'], '/')) ?>" target="_blank" class="inline-flex items-center gap-1 mt-1.5 text-[11px] font-bold text-primary-600 hover:underline">📎 Buka Dokumen Lampiran</a>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Stepper Visual Hierarki -->
                                <div class="pt-2">
                                    <div class="text-[11px] font-bold text-slate-500 uppercase mb-1.5">Tahapan Approval Berhierarki (<?= (int)$item['completed_steps'] ?>/<?= (int)$item['total_steps'] ?> selesai):</div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <?php foreach (($item['steps'] ?? []) as $st):
                                            $sCls = match ($st['status']) {
                                                'Disetujui' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                                                'Ditolak'   => 'bg-rose-50 border-rose-200 text-rose-800',
                                                default     => ((int)($curStep['step_order'] ?? 0) === (int)$st['step_order'] ? 'bg-amber-50 border-amber-300 text-amber-900 ring-1 ring-amber-200' : 'bg-slate-50 border-slate-200 text-slate-500'),
                                            };
                                        ?>
                                            <div class="px-3 py-2 rounded-xl border text-xs <?= $sCls ?>">
                                                <div class="font-extrabold">
                                                    Tahap <?= (int)$st['step_order'] ?> (<?= e($st['tipe_step']) ?>) — <?= e($st['step_nama']) ?>
                                                </div>
                                                <div class="text-[11px] opacity-85">
                                                    Penyetuju: <strong><?= e($st['approver_pegawai_nama'] ?: ($st['approver_role'] ?: '-')) ?></strong>
                                                    <?php if ($st['status'] === 'Disetujui'): ?>
                                                        &bull; ✓ <?= e($st['approved_by_name']) ?> (<?= !empty($st['approved_at']) ? date('d/m H:i', strtotime((string)$st['approved_at'])) : '' ?>)
                                                    <?php elseif ($st['status'] === 'Pending'): ?>
                                                        &bull; ⏳ Menunggu
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex flex-row lg:flex-col gap-2 shrink-0 lg:w-44">
                                <?php if ($isMyTurn): ?>
                                    <button type="button" onclick='openApproveModal(<?= json_encode($item, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, "approve")'
                                            class="w-full px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                                        ✓ Proses Tahap <?= (int)($curStep['step_order'] ?? 1) ?>
                                    </button>
                                <?php else: ?>
                                    <div class="px-3 py-2 rounded-xl bg-slate-100 text-slate-500 text-[11px] font-semibold text-center">
                                        Menunggu pejabat tahap <?= (int)($curStep['step_order'] ?? 1) ?>
                                    </div>
                                <?php endif; ?>
                                <a href="<?= url('kelola-izin-guru/cetak/' . (int)$item['id']) ?>" target="_blank" data-no-pjax
                                   class="w-full text-center px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold">
                                    🖨️ Cetak Surat
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- TAB 3: SEMUA DATA PENGAJUAN IZIN                              -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'pengajuan'): ?>
        <form method="GET" action="<?= url('kelola-izin-guru') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3 text-xs">
            <input type="hidden" name="tab" value="pengajuan">
            <input type="text" name="search_pengajuan" value="<?= e($pengajuanFilters['search']) ?>" placeholder="Cari nama / NIY / nomor izin / alasan..."
                   class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-200 outline-none focus:border-primary-500">
            <select name="unit_pengajuan" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Semua Unit SK</option>
                <?php foreach ($unitOptions as $uo): ?>
                    <option value="<?= e($uo) ?>" <?= ($pengajuanFilters['unit_sk'] === $uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="jp_pengajuan" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Guru &amp; Support System</option>
                <option value="Guru" <?= ($pengajuanFilters['jenis_pegawai'] === 'Guru') ? 'selected' : '' ?>>Guru (PAUD–SMA)</option>
                <option value="Support System" <?= ($pengajuanFilters['jenis_pegawai'] === 'Support System') ? 'selected' : '' ?>>Support System</option>
            </select>
            <select name="ji_pengajuan" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Semua Jenis Izin</option>
                <option value="tidak_masuk" <?= ($pengajuanFilters['jenis_izin'] === 'tidak_masuk') ? 'selected' : '' ?>>Izin Tidak Masuk</option>
                <option value="keluar_mengajar" <?= ($pengajuanFilters['jenis_izin'] === 'keluar_mengajar') ? 'selected' : '' ?>>Izin Keluar Kelas</option>
            </select>
            <select name="status_pengajuan" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Semua Status</option>
                <option value="Menunggu Persetujuan" <?= ($pengajuanFilters['status'] === 'Menunggu Persetujuan') ? 'selected' : '' ?>>Menunggu Persetujuan</option>
                <option value="Disetujui" <?= ($pengajuanFilters['status'] === 'Disetujui') ? 'selected' : '' ?>>Disetujui</option>
                <option value="Ditolak" <?= ($pengajuanFilters['status'] === 'Ditolak') ? 'selected' : '' ?>>Ditolak</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 text-white font-bold cursor-pointer">Filter</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Pegawai &amp; Nomor</th>
                            <th class="py-3 px-3">SK Penugasan</th>
                            <th class="py-3 px-3">Jenis Izin &amp; Tanggal</th>
                            <th class="py-3 px-3">Alasan</th>
                            <th class="py-3 px-3">Status &amp; Hierarki</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($pengajuanList)): ?>
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada data pengajuan izin pegawai.</td></tr>
                        <?php else: foreach ($pengajuanList as $row):
                            $curStep = $row['current_step'] ?? null;
                            $isTurn = ($row['status'] === 'Menunggu Persetujuan') && $canApprove && IzinPegawaiModel::isCurrentUserTurnForStep($curStep, (string)$row['unit_sk'], $viewerContext);
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4">
                                    <div class="font-extrabold text-slate-900"><?= e($row['nama_pegawai']) ?></div>
                                    <div class="text-[11px] font-mono text-slate-500"><?= e($row['nomor_izin'] ?: ('IZN-' . $row['id'])) ?> &bull; <?= e($row['niy'] ?: '-') ?></div>
                                </td>
                                <td class="py-3 px-3"><?= $renderSkBadge($row) ?></td>
                                <td class="py-3 px-3">
                                    <?= $renderJenisIzinBadge($row) ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5"><?= e(IzinPegawaiModel::formatTanggalDisplay($row)) ?></div>
                                </td>
                                <td class="py-3 px-3 max-w-xs">
                                    <p class="text-slate-700"><?= e($row['alasan']) ?></p>
                                    <?php if (!empty($row['lampiran_dokumen'])): ?>
                                        <a href="<?= url(ltrim((string)$row['lampiran_dokumen'], '/')) ?>" target="_blank" class="text-[11px] font-bold text-primary-600 hover:underline">📎 Lampiran</a>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 space-y-1">
                                    <div><?= $renderStatusBadge($row['status']) ?></div>
                                    <?= $renderStepTrail($row) ?>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                    <?php if ($isTurn): ?>
                                        <button type="button" onclick='openApproveModal(<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, "pengajuan")'
                                                class="px-2.5 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Approve</button>
                                    <?php endif; ?>
                                    <a href="<?= url('kelola-izin-guru/cetak/' . (int)$row['id']) ?>" target="_blank" data-no-pjax
                                       class="inline-block px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Cetak</a>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="<?= url('kelola-izin-guru/pengajuan/delete') ?>" onsubmit="return confirm('Hapus permanen data pengajuan izin ini?')" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                            <input type="hidden" name="return_tab" value="pengajuan">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- TAB 4: RIWAYAT PERSETUJUAN                                    -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'riwayat'): ?>
        <form method="GET" action="<?= url('kelola-izin-guru') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-center gap-3 text-xs">
            <input type="hidden" name="tab" value="riwayat">
            <input type="text" name="search_riwayat" value="<?= e($riwayatFilters['search']) ?>" placeholder="Cari nama / nomor izin / alasan..."
                   class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl border border-slate-200 outline-none focus:border-primary-500">
            <select name="unit_riwayat" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Semua Unit SK</option>
                <?php foreach ($unitOptions as $uo): ?>
                    <option value="<?= e($uo) ?>" <?= ($riwayatFilters['unit_sk'] === $uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="jp_riwayat" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Guru &amp; Support System</option>
                <option value="Guru" <?= ($riwayatFilters['jenis_pegawai'] === 'Guru') ? 'selected' : '' ?>>Guru (PAUD–SMA)</option>
                <option value="Support System" <?= ($riwayatFilters['jenis_pegawai'] === 'Support System') ? 'selected' : '' ?>>Support System</option>
            </select>
            <select name="status_riwayat" class="px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                <option value="">Disetujui &amp; Ditolak</option>
                <option value="Disetujui" <?= ($statusRiwayat === 'Disetujui') ? 'selected' : '' ?>>Disetujui</option>
                <option value="Ditolak" <?= ($statusRiwayat === 'Ditolak') ? 'selected' : '' ?>>Ditolak</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 text-white font-bold cursor-pointer">Filter</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Pegawai</th>
                            <th class="py-3 px-3">SK Penugasan</th>
                            <th class="py-3 px-3">Jenis &amp; Tanggal</th>
                            <th class="py-3 px-3">Keputusan &amp; Catatan</th>
                            <th class="py-3 px-3">Log Hierarki</th>
                            <th class="py-3 px-4 text-right">Cetak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($riwayatList)): ?>
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada riwayat izin yang selesai diproses.</td></tr>
                        <?php else: foreach ($riwayatList as $row): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4">
                                    <div class="font-extrabold text-slate-900"><?= e($row['nama_pegawai']) ?></div>
                                    <div class="text-[11px] font-mono text-slate-500"><?= e($row['nomor_izin'] ?: ('IZN-' . $row['id'])) ?></div>
                                </td>
                                <td class="py-3 px-3"><?= $renderSkBadge($row) ?></td>
                                <td class="py-3 px-3">
                                    <?= $renderJenisIzinBadge($row) ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5"><?= e(IzinPegawaiModel::formatTanggalDisplay($row)) ?></div>
                                </td>
                                <td class="py-3 px-3 max-w-xs">
                                    <div><?= $renderStatusBadge($row['status']) ?></div>
                                    <div class="text-[11px] text-slate-600 mt-1">Oleh: <strong><?= e($row['disetujui_oleh'] ?: '-') ?></strong></div>
                                    <?php if (!empty($row['catatan_pimpinan'])): ?>
                                        <p class="text-[11px] text-slate-500 mt-0.5 italic">"<?= e($row['catatan_pimpinan']) ?>"</p>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3"><?= $renderStepTrail($row) ?></td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a href="<?= url('kelola-izin-guru/cetak/' . (int)$row['id']) ?>" target="_blank" data-no-pjax
                                       class="inline-block px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">🖨️ Cetak</a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ══════════════════════════════════════════════════════════════ -->
    <!-- TAB 5: PENGATURAN HIERARKI APPROVAL (CUSTOM WORKFLOW)         -->
    <!-- ══════════════════════════════════════════════════════════════ -->
    <?php elseif ($activeTab === 'hierarki'): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Pengaturan Hierarki Approval Izin Pegawai</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Atur alur persetujuan berjenjang terpisah untuk <strong>Guru (PAUD, SD, SMP, SMA)</strong> dan <strong>Support System / Staff</strong> (bisa juga dibedakan antara Izin Tidak Masuk vs Izin Keluar Kelas). Setiap tahapan otomatis mengirimkan notifikasi ke akun penyetuju terkait.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openHierarkiModal()"
                        class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                    + Tambah Tahap Approval
                </button>
                <form method="POST" action="<?= url('kelola-izin-guru/hierarki/reset') ?>" onsubmit="return confirm('Reset seluruh aturan hierarki approval izin ke template default?')" class="inline">
                    <?= CSRF::field() ?>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        ↺ Reset Default
                    </button>
                </form>
            </div>
        </div>

        <?php
        $groupedHier = ['Guru' => [], 'Support System' => [], 'Semua' => []];
        foreach ($hierarkiList as $h) {
            $k = $h['jenis_pegawai'] ?? 'Semua';
            if (!isset($groupedHier[$k])) $groupedHier[$k] = [];
            $groupedHier[$k][] = $h;
        }
        ?>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <?php foreach (['Guru' => ['title' => 'Alur Approval Guru (PAUD–SMA)', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200', 'accent' => 'from-sky-500 to-primary-600'], 'Support System' => ['title' => 'Alur Approval Support System / Staff', 'badge' => 'bg-violet-50 text-violet-800 border-violet-200', 'accent' => 'from-violet-500 to-purple-600']] as $jpKey => $meta): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="h-1.5 bg-gradient-to-r <?= $meta['accent'] ?>"></div>
                    <div class="p-5">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900"><?= e($meta['title']) ?></h3>
                                <p class="text-[11px] text-slate-500">Aturan spesifik per jenjang (PAUD/SD/SMP/SMA) akan diprioritaskan di atas aturan "Semua Unit".</p>
                            </div>
                            <button type="button" onclick="openHierarkiModal('<?= e($jpKey) ?>')"
                                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">+ Tambah</button>
                        </div>

                        <?php if (empty($groupedHier[$jpKey])): ?>
                            <div class="p-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">Belum ada tahapan approval untuk <?= e($jpKey) ?>.</div>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($groupedHier[$jpKey] as $h): ?>
                                    <div class="p-3.5 rounded-xl border <?= (int)$h['is_active'] === 1 ? 'border-slate-200 bg-slate-50/60' : 'border-slate-200 bg-slate-100/70 opacity-60' ?> flex items-start justify-between gap-3">
                                        <div class="space-y-1 min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="px-2 py-0.5 rounded-md bg-primary-600 text-white text-[10px] font-black">Tahap <?= (int)$h['step_order'] ?></span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border <?= $h['tipe_step'] === 'Approval' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>"><?= e($h['tipe_step']) ?></span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border <?= $meta['badge'] ?>">Unit: <?= e($h['unit']) ?></span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white border border-slate-200 text-slate-600">
                                                    <?= $h['jenis_izin'] === 'tidak_masuk' ? 'Izin Tidak Masuk' : ($h['jenis_izin'] === 'keluar_mengajar' ? 'Izin Keluar Kelas' : 'Semua Jenis Izin') ?>
                                                </span>
                                            </div>
                                            <div class="text-sm font-extrabold text-slate-900"><?= e($h['step_nama']) ?></div>
                                            <div class="text-xs text-slate-600">
                                                Penyetuju:
                                                <strong><?= e($h['approver_pegawai_nama'] ?: ($h['approver_role'] ?: 'Admin')) ?></strong>
                                                <?php if (empty($h['approver_pegawai_id']) && stripos((string)($h['approver_role'] ?? ''), 'Atasan Langsung') !== false): ?>
                                                    <span class="ml-1 px-1.5 py-0.2 rounded bg-violet-50 text-violet-700 border border-violet-200 text-[10px] font-bold">⚡ Otomatis dari SK Penugasan</span>
                                                <?php elseif (!empty($h['master_jabatan_nama'])): ?>
                                                    <span class="ml-1 px-1.5 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Jabatan: <?= e($h['master_jabatan_nama']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($h['keterangan'])): ?>
                                                <p class="text-[11px] text-slate-500"><?= e($h['keterangan']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0 text-xs">
                                            <button type="button" onclick='editHierarkiModal(<?= json_encode($h, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold cursor-pointer">Edit</button>
                                            <form method="POST" action="<?= url('kelola-izin-guru/hierarki/delete') ?>" onsubmit="return confirm('Hapus tahapan approval ini?')" class="inline">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- MODAL 1: INPUT PENGAJUAN IZIN PEGAWAI                         -->
<!-- ══════════════════════════════════════════════════════════════ -->
<div id="modalCreateIzin" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Input Pengajuan Izin Pegawai</h3>
                <p class="text-xs text-slate-500">Otomatis mengikuti hierarki approval sesuai SK Penugasan pegawai.</p>
            </div>
            <button type="button" onclick="closeIzinModal('modalCreateIzin')" class="p-1.5 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('kelola-izin-guru/pengajuan/store') ?>" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="return_tab" value="<?= e($activeTab) ?>">

            <div>
                <label class="block font-bold text-slate-700 mb-1">Pegawai Pemohon *</label>
                <select name="pegawai_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-semibold outline-none focus:border-primary-500">
                    <option value="">— Pilih Pegawai (Guru PAUD–SMA / Support System) —</option>
                    <?php foreach ($pegawaiDropdown as $pd): ?>
                        <option value="<?= (int)$pd['id'] ?>">
                            <?= e($pd['nama']) ?> — [<?= e($pd['jenis_pegawai_sk']) ?> • <?= e($pd['unit_sk']) ?>] (<?= e($pd['jabatan_sk']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Izin *</label>
                    <select name="jenis_izin" id="ci_jenis_izin" onchange="toggleCreateIzinFields()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-bold outline-none">
                        <option value="tidak_masuk">Izin Tidak Masuk</option>
                        <option value="keluar_mengajar">Izin Keluar Kelas / Tugas</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                    <select name="kategori" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-semibold outline-none">
                        <option value="Sakit">Sakit</option>
                        <option value="Keperluan Keluarga">Keperluan Keluarga</option>
                        <option value="Dinas Luar">Dinas Luar</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-semibold outline-none">
                </div>
                <div id="ci_wrap_tgl_selesai">
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Selesai *</label>
                    <input type="date" name="tanggal_selesai" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-semibold outline-none">
                </div>
            </div>

            <!-- Khusus Izin Keluar Kelas -->
            <div id="ci_wrap_keluar" class="hidden space-y-3 p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-indigo-900 mb-1">Jam Keluar</label>
                        <input type="time" name="jam_keluar" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-bold text-indigo-900 mb-1">Jam Kembali</label>
                        <input type="time" name="jam_kembali" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white font-semibold">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-indigo-900 mb-1">Kelas Terdampak</label>
                        <input type="text" name="kelas_terdampak" placeholder="Misal: Kelas 5A, 5B" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white">
                    </div>
                    <div>
                        <label class="block font-bold text-indigo-900 mb-1">Guru Pengganti / Piket</label>
                        <input type="text" name="guru_pengganti" placeholder="Nama guru pengganti" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-indigo-900 mb-1">Tugas Siswa / Pelimpahan Tugas</label>
                    <textarea name="tugas_siswa" rows="2" placeholder="Ringkasan tugas kelas atau pelimpahan pekerjaan" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white"></textarea>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Izin *</label>
                <textarea name="alasan" rows="3" required placeholder="Tuliskan alasan izin secara jelas..." class="w-full px-3 py-2.5 rounded-xl border border-slate-200 outline-none focus:border-primary-500"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Lampiran Bukti / Surat Dokter (Opsional)</label>
                <input type="file" name="lampiran" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <?php if (!empty($viewerContext['is_admin'])): ?>
                <label class="flex items-center gap-2 p-3 rounded-xl bg-emerald-50 border border-emerald-200 cursor-pointer">
                    <input type="checkbox" name="langsung_approve" value="1" class="w-4 h-4 rounded text-emerald-600">
                    <span class="font-bold text-emerald-800">Langsung Setujui Final (Auto-Approve oleh Admin)</span>
                </label>
            <?php endif; ?>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeIzinModal('modalCreateIzin')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Kirim Pengajuan Izin</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- MODAL 2: PROSES APPROVAL BERHIERARKI                          -->
<!-- ══════════════════════════════════════════════════════════════ -->
<div id="modalApproveIzin" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900" id="ap_modal_title">Proses Approval Izin</h3>
                <p class="text-xs text-slate-500" id="ap_modal_sub">-</p>
            </div>
            <button type="button" onclick="closeIzinModal('modalApproveIzin')" class="p-1.5 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('kelola-izin-guru/pengajuan/approve') ?>" class="p-6 space-y-4 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="izin_id" id="ap_izin_id" value="">
            <input type="hidden" name="step_order" id="ap_step_order" value="1">
            <input type="hidden" name="return_tab" id="ap_return_tab" value="approve">

            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="font-extrabold text-slate-900 text-sm" id="ap_nama">-</div>
                <div class="text-slate-600" id="ap_detail">-</div>
                <div class="text-slate-700 pt-1" id="ap_alasan">-</div>
            </div>

            <div id="ap_steps_preview" class="space-y-1.5"></div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan Verifikasi / Persetujuan (Opsional)</label>
                <textarea name="catatan_approval" id="ap_catatan" rows="2" placeholder="Tuliskan catatan untuk tahap berikutnya / pemohon..." class="w-full px-3 py-2 rounded-xl border border-slate-200 outline-none focus:border-primary-500"></textarea>
            </div>

            <?php if (!empty($viewerContext['is_admin'])): ?>
                <label class="flex items-center gap-2 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                    <input type="checkbox" name="approve_all" id="ap_approve_all" value="1" class="w-4 h-4 rounded text-amber-600">
                    <span class="font-bold text-amber-900">Bypass: Setujui Langsung Seluruh Tahapan (Khusus Admin)</span>
                </label>
            <?php endif; ?>

            <div class="flex flex-wrap justify-end gap-2 pt-2">
                <button type="button" onclick="closeIzinModal('modalApproveIzin')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold cursor-pointer">Batal</button>
                <button type="submit" name="keputusan" value="Ditolak" onclick="return confirm('Tolak pengajuan izin ini? Notifikasi penolakan akan dikirim ke pegawai.')"
                        class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">✕ Tolak Izin</button>
                <button type="submit" name="keputusan" value="Disetujui"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">✓ Setujui Tahap Ini</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════ -->
<!-- MODAL 3: TAMBAH / EDIT TAHAPAN HIERARKI APPROVAL              -->
<!-- ══════════════════════════════════════════════════════════════ -->
<div id="modalHierarkiIzin" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900" id="hr_modal_title">Tambah Tahapan Approval Izin</h3>
            <button type="button" onclick="closeIzinModal('modalHierarkiIzin')" class="p-1.5 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('kelola-izin-guru/hierarki/store') ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="hr_id" value="">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Pegawai SK *</label>
                    <select name="jenis_pegawai" id="hr_jenis_pegawai" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
                        <option value="Guru">Guru (PAUD–SMA)</option>
                        <option value="Support System">Support System / Staff</option>
                        <option value="Semua">Semua Pegawai</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit / Jenjang SK *</label>
                    <select name="unit" id="hr_unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
                        <option value="Semua">Semua Unit</option>
                        <?php foreach ($unitOptions as $uo): ?>
                            <option value="<?= e($uo) ?>"><?= e($uo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Izin</label>
                    <select name="jenis_izin" id="hr_jenis_izin" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                        <option value="Semua">Semua Izin</option>
                        <option value="tidak_masuk">Izin Tidak Masuk</option>
                        <option value="keluar_mengajar">Izin Keluar Kelas</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Urutan Tahap *</label>
                    <input type="number" min="1" max="10" name="step_order" id="hr_step_order" value="1" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tipe Tahap *</label>
                    <select name="tipe_step" id="hr_tipe_step" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
                        <option value="Verifikasi">Verifikasi</option>
                        <option value="Approval">Approval</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Tahapan *</label>
                <input type="text" name="step_nama" id="hr_step_nama" required placeholder="Misal: Verifikasi Kepala Sekolah SD" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jabatan Penyetuju (Master Jabatan)</label>
                    <select name="approver_jabatan_id" id="hr_jabatan_id" onchange="syncHierarkiRoleFromJabatan()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                        <option value="">— Pilih Jabatan (Opsional) —</option>
                        <option value="__ATASAN__" data-nama="Atasan Langsung">⚡ Atasan Langsung (Otomatis dari SK Penugasan)</option>
                        <?php foreach ($allMasterJabatan as $mj): ?>
                            <option value="<?= (int)$mj['id'] ?>" data-nama="<?= e($mj['nama']) ?>"><?= e($mj['nama']) ?> (<?= ($mj['kategori'] ?? '') === 'support_system' ? 'Support' : 'Guru' ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Label Role / Jabatan</label>
                    <input type="text" name="approver_role" id="hr_approver_role" placeholder="Kepala Sekolah / HRD / Ketua Yayasan" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Pegawai Penyetuju Spesifik (Opsional — override jabatan)</label>
                <select name="approver_pegawai_id" id="hr_pegawai_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                    <option value="">— Otomatis sesuai Jabatan &amp; Unit SK —</option>
                    <?php foreach ($pegawaiDropdown as $pd): ?>
                        <option value="<?= (int)$pd['id'] ?>"><?= e($pd['nama']) ?> (<?= e($pd['jabatan_sk']) ?> • <?= e($pd['unit_sk']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                <textarea name="keterangan" id="hr_keterangan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
            </div>

            <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" id="hr_is_active" value="1" checked class="w-4 h-4 rounded text-primary-600">
                <span>Tahapan Aktif</span>
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeIzinModal('modalHierarkiIzin')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Tahapan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openIzinCreateModal() {
    const m = document.getElementById('modalCreateIzin');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    toggleCreateIzinFields();
}

function closeIzinModal(id) {
    const m = document.getElementById(id);
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}

function toggleCreateIzinFields() {
    const sel = document.getElementById('ci_jenis_izin');
    const wrapKeluar = document.getElementById('ci_wrap_keluar');
    const wrapSelesai = document.getElementById('ci_wrap_tgl_selesai');
    if (!sel) return;
    const isKeluar = sel.value === 'keluar_mengajar';
    if (wrapKeluar) wrapKeluar.classList.toggle('hidden', !isKeluar);
    if (wrapSelesai) wrapSelesai.classList.toggle('hidden', isKeluar);
}

function openApproveModal(item, returnTab) {
    const cur = item.current_step || null;
    const order = cur ? (cur.step_order || 1) : 1;
    const stepName = cur ? (cur.step_nama || ('Tahap ' + order)) : 'Persetujuan';

    document.getElementById('ap_izin_id').value = item.id || '';
    document.getElementById('ap_step_order').value = order;
    document.getElementById('ap_return_tab').value = returnTab || 'approve';
    document.getElementById('ap_modal_title').textContent = 'Proses Tahap ' + order + ': ' + stepName;
    document.getElementById('ap_modal_sub').textContent = (item.nomor_izin || ('IZN-' + item.id)) + ' • ' + (item.label_sk || '');
    document.getElementById('ap_nama').textContent = (item.nama_pegawai || '-') + ' (' + (item.jabatan_sk || '-') + ')';
    const jenisTxt = item.jenis_izin === 'keluar_mengajar'
        ? ('Izin Keluar Kelas (' + (item.jam_keluar ? item.jam_keluar.substring(0, 5) : '-') + ' - ' + (item.jam_kembali ? item.jam_kembali.substring(0, 5) : '-') + ')')
        : ('Izin Tidak Masuk (' + (item.kategori || 'Izin') + ', ' + (item.jumlah_hari || 1) + ' hari)');
    document.getElementById('ap_detail').textContent = jenisTxt + ' • ' + (item.tanggal_mulai || '') + (item.tanggal_selesai && item.tanggal_selesai !== item.tanggal_mulai ? (' s.d. ' + item.tanggal_selesai) : '');
    document.getElementById('ap_alasan').textContent = 'Alasan: ' + (item.alasan || '-');
    document.getElementById('ap_catatan').value = '';
    const cbAll = document.getElementById('ap_approve_all');
    if (cbAll) cbAll.checked = false;

    const preview = document.getElementById('ap_steps_preview');
    preview.innerHTML = '';
    (item.steps || []).forEach(function(st) {
        const div = document.createElement('div');
        const cls = st.status === 'Disetujui'
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : (parseInt(st.step_order, 10) === parseInt(order, 10)
                ? 'bg-amber-50 border-amber-300 text-amber-900 font-bold'
                : 'bg-slate-50 border-slate-200 text-slate-500');
        div.className = 'px-3 py-2 rounded-xl border text-[11px] ' + cls;
        div.textContent = 'Tahap ' + st.step_order + ' (' + (st.tipe_step || 'Verifikasi') + '): ' + (st.step_nama || '-') + ' — ' + st.status + (st.approved_by_name ? (' oleh ' + st.approved_by_name) : '');
        preview.appendChild(div);
    });

    const m = document.getElementById('modalApproveIzin');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}

function openHierarkiModal(defaultJp) {
    document.getElementById('hr_modal_title').textContent = 'Tambah Tahapan Approval Izin';
    document.getElementById('hr_id').value = '';
    document.getElementById('hr_jenis_pegawai').value = defaultJp || 'Guru';
    document.getElementById('hr_unit').value = 'Semua';
    document.getElementById('hr_jenis_izin').value = 'Semua';
    document.getElementById('hr_step_order').value = '1';
    document.getElementById('hr_tipe_step').value = 'Verifikasi';
    document.getElementById('hr_step_nama').value = '';
    document.getElementById('hr_jabatan_id').value = '';
    document.getElementById('hr_approver_role').value = '';
    document.getElementById('hr_pegawai_id').value = '';
    document.getElementById('hr_keterangan').value = '';
    document.getElementById('hr_is_active').checked = true;
    const m = document.getElementById('modalHierarkiIzin');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}

function editHierarkiModal(h) {
    document.getElementById('hr_modal_title').textContent = 'Edit Tahapan Approval Izin';
    document.getElementById('hr_id').value = h.id || '';
    document.getElementById('hr_jenis_pegawai').value = h.jenis_pegawai || 'Guru';
    document.getElementById('hr_unit').value = h.unit || 'Semua';
    document.getElementById('hr_jenis_izin').value = h.jenis_izin || 'Semua';
    document.getElementById('hr_step_order').value = h.step_order || 1;
    document.getElementById('hr_tipe_step').value = h.tipe_step || 'Verifikasi';
    document.getElementById('hr_step_nama').value = h.step_nama || '';
    const isAtasanRole = !h.approver_jabatan_id && !h.approver_pegawai_id && (h.approver_role || '').toLowerCase().indexOf('atasan langsung') !== -1;
    document.getElementById('hr_jabatan_id').value = isAtasanRole ? '__ATASAN__' : (h.approver_jabatan_id || '');
    document.getElementById('hr_approver_role').value = h.approver_role || '';
    document.getElementById('hr_pegawai_id').value = h.approver_pegawai_id || '';
    document.getElementById('hr_keterangan').value = h.keterangan || '';
    document.getElementById('hr_is_active').checked = parseInt(h.is_active, 10) === 1;
    const m = document.getElementById('modalHierarkiIzin');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}

function syncHierarkiRoleFromJabatan() {
    const sel = document.getElementById('hr_jabatan_id');
    const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
    if (opt && opt.dataset && opt.dataset.nama) {
        const roleInp = document.getElementById('hr_approver_role');
        if (roleInp) roleInp.value = opt.dataset.nama;
    }
    if (sel && sel.value === '__ATASAN__') {
        const pegSel = document.getElementById('hr_pegawai_id');
        if (pegSel) pegSel.value = '';
    }
}
</script>
