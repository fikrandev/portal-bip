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
                                <form method="POST" action="<?= url('kelola-izin-guru/pengajuan/resend-wa') ?>" class="w-full" onsubmit="return confirm('Kirim ulang notifikasi WhatsApp + Link Approve Tahap <?= (int)($curStep['step_order'] ?? 1) ?> ke approver sesuai hierarki?');">
                                    <?= CSRF::field() ?>
                                    <input type="hidden" name="izin_id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="return_tab" value="approve">
                                    <button type="submit" class="w-full px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold cursor-pointer">
                                        📲 Kirim WA Link
                                    </button>
                                </form>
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
                                    <?php
                                        $isOwnPending = ($row['status'] === 'Menunggu Persetujuan') && (
                                            ((int)($row['guru_id'] ?? 0) > 0 && (int)$row['guru_id'] === (int)($viewerContext['pegawai_id'] ?? 0))
                                            || ((int)($row['user_id'] ?? 0) > 0 && (int)$row['user_id'] === (int)Auth::id())
                                        );
                                    ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="<?= url('kelola-izin-guru/pengajuan/delete') ?>" onsubmit="return confirm('Hapus permanen data pengajuan izin ini?')" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                            <input type="hidden" name="return_tab" value="pengajuan">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                        </form>
                                    <?php elseif ($isOwnPending): ?>
                                        <form method="POST" action="<?= url('kelola-izin-guru/pengajuan/cancel') ?>" onsubmit="return confirm('Batalkan pengajuan izin ini? Data akan dihapus dari daftar approval.')" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                            <input type="hidden" name="return_tab" value="pengajuan">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer">Batalkan</button>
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
        <?php
        // Pisahkan hierarki berdasarkan jenis pegawai
        $stepsGuru = [];
        $stepsSupport = [];
        $stepsLainnya = [];

        foreach ($hierarkiList as $h) {
            if (($h['jenis_pegawai'] ?? '') === 'Guru') {
                $stepsGuru[] = $h;
            } elseif (($h['jenis_pegawai'] ?? '') === 'Support System') {
                $stepsSupport[] = $h;
            } else {
                $stepsLainnya[] = $h;
            }
        }

        $izinJenisBadgeLabel = static function (string $ji): string {
            if ($ji === 'tidak_masuk') return 'Izin Tidak Masuk';
            if ($ji === 'keluar_mengajar') return 'Izin Keluar Kelas';
            return 'Semua Izin';
        };
        ?>

        <!-- Header Banner -->
        <div class="bg-gradient-to-r from-indigo-950 via-indigo-900 to-purple-950 rounded-3xl p-6 sm:p-7 text-white shadow-xl border border-indigo-800/80 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-xs font-semibold mb-2.5">
                    <span>⚙️ Custom Approval Workflow</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white mb-1.5">
                    Hierarki &amp; Alur Persetujuan Izin Pegawai
                </h2>
                <p class="text-indigo-200/90 text-xs sm:text-sm leading-relaxed">
                    Kustomisasi tahapan persetujuan izin (Multi-Step Approval) sesuai kebijakan sekolah. Setiap pengajuan izin tidak masuk maupun izin keluar kelas akan diproses bertingkat sesuai unit dan jenis pegawai yang Anda konfigurasikan di bawah ini.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" onclick="openHierarkiModal('Guru', <?= count($stepsGuru) + 1 ?>, 'Semua', 'Semua')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-white font-bold text-xs shadow-lg shadow-emerald-500/25 transition-all transform hover:-translate-y-0.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    <span>+ Tambah Tahapan Approval</span>
                </button>
                <form method="POST" action="<?= url('kelola-izin-guru/hierarki/reset') ?>" onsubmit="return confirm('Apakah Anda yakin ingin me-reset hierarki approval izin ke template standar (Guru: Approval Kepsek | Support System: Mengetahui Atasan Langsung -> Verifikasi HRD -> Approval Sekretaris Yayasan)?');" class="inline">
                    <?= CSRF::field() ?>
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-white/10 hover:bg-rose-500/20 border border-white/20 text-indigo-200 hover:text-rose-200 font-semibold text-xs transition-all cursor-pointer">
                        <span>↺ Reset Default</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Control & Filter Bar Bagan -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Bagan View Switcher Tabs -->
                <div class="inline-flex items-center p-1 bg-slate-100 rounded-xl text-xs font-bold">
                    <button type="button" onclick="switchIzinBaganView('all')" id="btn-izin-bagan-all" class="px-3 py-1.5 rounded-lg bg-white text-indigo-700 shadow-xs transition-all cursor-pointer">
                        🌟 Semua Bagan
                    </button>
                    <button type="button" onclick="switchIzinBaganView('guru')" id="btn-izin-bagan-guru" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition-all cursor-pointer">
                        🎓 Bagan Guru
                    </button>
                    <button type="button" onclick="switchIzinBaganView('support')" id="btn-izin-bagan-support" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition-all cursor-pointer">
                        🏢 Bagan Support System
                    </button>
                    <button type="button" onclick="switchIzinBaganView('table')" id="btn-izin-bagan-table" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition-all cursor-pointer">
                        📋 Format Tabel
                    </button>
                </div>

                <!-- Filter Form -->
                <form method="GET" action="<?= url('kelola-izin-guru') ?>" class="flex flex-wrap items-center gap-2.5">
                    <input type="hidden" name="tab" value="hierarki">
                    <select name="unit_hierarki" onchange="this.form.submit()" class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 focus:bg-white outline-none focus:border-indigo-500">
                        <option value="">Semua Unit (Global)</option>
                        <?php foreach ($unitOptions as $uo): ?>
                            <option value="<?= e($uo) ?>" <?= (($hierarkiFilters['unit'] ?? '') === $uo) ? 'selected' : '' ?>>
                                <?= e($uo) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="jp_hierarki" onchange="this.form.submit()" class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 focus:bg-white outline-none focus:border-indigo-500">
                        <option value="">Semua Jenis Pegawai</option>
                        <option value="Guru" <?= (($hierarkiFilters['jenis_pegawai'] ?? '') === 'Guru') ? 'selected' : '' ?>>Guru</option>
                        <option value="Support System" <?= (($hierarkiFilters['jenis_pegawai'] ?? '') === 'Support System') ? 'selected' : '' ?>>Support System / Staff</option>
                    </select>

                    <select name="ji_hierarki" onchange="this.form.submit()" class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 focus:bg-white outline-none focus:border-indigo-500">
                        <option value="">Semua Jenis Izin</option>
                        <option value="Semua" <?= (($hierarkiFilters['jenis_izin'] ?? '') === 'Semua') ? 'selected' : '' ?>>Berlaku Semua Izin</option>
                        <option value="tidak_masuk" <?= (($hierarkiFilters['jenis_izin'] ?? '') === 'tidak_masuk') ? 'selected' : '' ?>>Izin Tidak Masuk</option>
                        <option value="keluar_mengajar" <?= (($hierarkiFilters['jenis_izin'] ?? '') === 'keluar_mengajar') ? 'selected' : '' ?>>Izin Keluar Kelas</option>
                    </select>

                    <?php if (!empty($hierarkiFilters['unit']) || !empty($hierarkiFilters['jenis_pegawai']) || !empty($hierarkiFilters['jenis_izin'])): ?>
                        <a href="<?= url('kelola-izin-guru?tab=hierarki') ?>" class="text-xs font-bold text-rose-600 hover:underline">
                            ✕ Reset Filter
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <span class="text-xs text-slate-500 font-medium">
                Ditemukan: <strong><?= count($hierarkiList) ?></strong> Tahapan Aktif
            </span>
        </div>

        <!-- ═════════════════════════════════════════════════════════════════
             BAGAN HIERARKI VISUAL (ORGANIZATIONAL TREE / FLOWCHART)
             ═════════════════════════════════════════════════════════════════ -->
        <div id="izin-section-bagan-wrapper" class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

            <!-- 🎓 BAGAN 1: HIERARKI PERSETUJUAN IZIN — PEGAWAI GURU -->
            <div id="izin-container-bagan-guru" class="bg-gradient-to-b from-sky-50/70 via-white to-slate-50/60 rounded-3xl border border-sky-200 shadow-sm p-5 sm:p-6 space-y-5">
                <!-- Header Bagan Guru -->
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-sky-100">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-600 to-indigo-700 text-white flex items-center justify-center font-black text-2xl shadow-md shadow-sky-500/25 shrink-0">
                            🎓
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Bagan Approval — Pegawai Guru</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-sky-100 text-sky-800 border border-sky-200 uppercase tracking-wider">Guru &amp; Pendidik</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Alur persetujuan bertingkat bagi Guru Mapel, Wali Kelas, dan Tenaga Pengajar.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-sky-100/80 text-sky-800 font-extrabold text-xs shrink-0">
                        <?= count($stepsGuru) ?> Level Persetujuan
                    </span>
                </div>

                <!-- Flow Vertikal Bagan Guru -->
                <div class="flex flex-col items-center space-y-0 py-1">

                    <!-- Node Awal: Permohonan Guru -->
                    <div class="w-full bg-white rounded-2xl border-2 border-dashed border-sky-300 p-4 shadow-xs flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center text-xl font-bold shrink-0">
                            🧑‍🏫
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-sky-600 bg-sky-50 px-2 py-0.5 rounded">Titik Awal Alur</span>
                                <span class="text-[10px] text-slate-400 font-semibold">Portal Guru</span>
                            </div>
                            <h5 class="text-xs font-black text-slate-800 mt-0.5">Guru Mengajukan Permohonan Izin</h5>
                            <p class="text-[11px] text-slate-500">Memilih izin tidak masuk / keluar kelas, guru pengganti di kelas, &amp; berkas pendukung.</p>
                        </div>
                    </div>

                    <!-- Connector Down Line -->
                    <div class="flex flex-col items-center py-1">
                        <div class="w-0.5 h-6 bg-sky-300"></div>
                        <div class="w-6 h-6 rounded-full bg-sky-100 border border-sky-300 text-sky-700 flex items-center justify-center text-[10px] font-black shadow-xs">
                            ▼
                        </div>
                        <div class="w-0.5 h-6 bg-sky-300"></div>
                    </div>

                    <!-- Loop Steps Guru -->
                    <?php if (empty($stepsGuru)): ?>
                        <div class="w-full bg-white rounded-2xl border border-dashed border-slate-300 p-6 text-center text-slate-400 space-y-2">
                            <p class="font-bold text-slate-700 text-xs">Belum ada tahapan persetujuan untuk Guru.</p>
                            <p class="text-[11px]">Klik tombol "+ Tambah Level Persetujuan Guru Baru" di bawah untuk mengatur alur.</p>
                        </div>
                        <div class="flex flex-col items-center py-1">
                            <div class="w-0.5 h-6 bg-sky-300"></div>
                            <div class="w-6 h-6 rounded-full bg-sky-100 border border-sky-300 text-sky-700 flex items-center justify-center text-[10px] font-black shadow-xs">
                                ▼
                            </div>
                            <div class="w-0.5 h-6 bg-sky-300"></div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($stepsGuru as $st): ?>
                            <?php
                            $tipeSt = (string)($st['tipe_step'] ?? 'Verifikasi');
                            $isTipeInfo = ($tipeSt === 'Mengetahui');
                            $isTipeApp  = ($tipeSt === 'Approval');
                            $badgeTipeCls = $isTipeInfo
                                ? 'bg-amber-100 text-amber-800 border border-amber-200'
                                : ($isTipeApp ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-sky-100 text-sky-800 border border-sky-200');
                            $badgeTipeLbl = $isTipeInfo ? '👁️ Mengetahui (For Info)' : ($isTipeApp ? '✍️ Approval' : '🔍 Verifikasi');
                            $isAtasanStep = empty($st['approver_pegawai_id']) && stripos((string)($st['approver_role'] ?? ''), 'Atasan Langsung') !== false;
                            $approverLabel = $st['approver_pegawai_nama'] ?: ($st['approver_role'] ?: 'Kepala Sekolah');
                            ?>
                            <!-- Card Step Node Guru -->
                            <div class="w-full bg-white rounded-2xl border border-slate-200/90 hover:border-sky-400 p-4 sm:p-5 shadow-xs transition-all relative <?= (int)$st['is_active'] === 1 ? '' : 'opacity-65' ?>">
                                <div class="flex items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-100">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-lg bg-sky-600 text-white font-black text-[10px] tracking-wide uppercase">
                                            Level <?= (int)$st['step_order'] ?>
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-lg font-extrabold text-[10px] <?= $badgeTipeCls ?>">
                                            <?= $badgeTipeLbl ?>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px]">
                                            Unit: <?= e($st['unit'] ?: 'Semua') ?>
                                        </span>
                                        <?php if (!empty($st['jenis_izin']) && $st['jenis_izin'] !== 'Semua'): ?>
                                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[10px]">
                                                <?= e($izinJenisBadgeLabel((string)$st['jenis_izin'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ((int)$st['is_active'] === 1): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-black bg-emerald-100 text-emerald-800 shrink-0">Aktif</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-black bg-slate-100 text-slate-500 shrink-0">Nonaktif</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex items-start gap-3.5">
                                    <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 border border-sky-200 flex items-center justify-center text-xl font-bold shrink-0">
                                        <?= $isTipeInfo ? '👁️' : (((int)$st['step_order'] === 1) ? '🏫' : '🏛️') ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight">
                                            <?= e($st['step_nama']) ?>
                                        </h4>
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            <span class="text-[10.5px] text-slate-500 font-medium"><?= $isTipeInfo ? 'Penerima Info:' : 'Jabatan Penyetuju:' ?></span>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-sky-50 text-sky-900 border border-sky-200 text-xs font-extrabold">
                                                <span><?= $isAtasanStep ? '⚡' : '🏷️' ?></span> <?= e($approverLabel) ?>
                                                <?php if (!empty($st['approver_pegawai_id'])): ?>
                                                    <span class="text-[9.5px] font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.2 rounded-md">Pegawai Spesifik</span>
                                                <?php elseif ($isAtasanStep): ?>
                                                    <span class="text-[9.5px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded-md">Dari Penugasan Pegawai</span>
                                                <?php elseif (!empty($st['approver_jabatan_id']) || !empty($st['master_jabatan_nama'])): ?>
                                                    <span class="text-[9.5px] font-bold text-sky-600 bg-sky-100 px-1.5 py-0.2 rounded-md">Dari Pengaturan</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($st['keterangan'])): ?>
                                            <p class="text-[11px] text-slate-600 mt-2 bg-slate-50 p-2.5 rounded-xl border border-slate-100 italic leading-relaxed">
                                                "<?= e($st['keterangan']) ?>"
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center justify-between">
                                    <button type="button" onclick="openHierarkiModal('Guru', <?= (int)$st['step_order'] + 1 ?>, '<?= e($st['unit'] ?: 'Semua') ?>', '<?= e($st['jenis_izin'] ?: 'Semua') ?>')"
                                        class="text-[11px] font-bold text-sky-600 hover:text-sky-800 flex items-center gap-1 cursor-pointer">
                                        <span>+ Sisipkan Level</span>
                                    </button>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" onclick='editHierarkiModal(<?= json_encode($st, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-[11px] cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="<?= url('kelola-izin-guru/hierarki/delete') ?>" onsubmit="return confirm('Hapus tahapan Level <?= (int)$st['step_order'] ?> untuk Guru ini?');" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-[11px] cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Connector Down Line to Next Step or Finish -->
                            <div class="flex flex-col items-center py-1">
                                <div class="w-0.5 h-6 bg-sky-300"></div>
                                <div class="w-6 h-6 rounded-full bg-sky-100 border border-sky-300 text-sky-700 flex items-center justify-center text-[10px] font-black shadow-xs">
                                    ▼
                                </div>
                                <div class="w-0.5 h-6 bg-sky-300"></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Node Akhir: Izin Guru Diterbitkan -->
                    <div class="w-full bg-gradient-to-r from-emerald-600 to-teal-700 rounded-2xl p-4 text-white shadow-md shadow-emerald-600/20 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-white/20 text-white flex items-center justify-center text-xl font-bold shrink-0">
                            ✓
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-200 bg-white/10 px-2 py-0.5 rounded">Tahap Akhir (Selesai)</span>
                                <span class="text-[10px] text-emerald-100 font-bold">Resmi Terbit</span>
                            </div>
                            <h5 class="text-xs font-black mt-0.5">Izin Guru Disetujui &amp; Diterbitkan</h5>
                            <p class="text-[11px] text-emerald-100">Surat izin resmi terbit otomatis &amp; status kehadiran langsung tercatat pada sistem presensi.</p>
                        </div>
                    </div>

                    <!-- Tombol Tambah Level Baru Guru -->
                    <button type="button" onclick="openHierarkiModal('Guru', <?= count($stepsGuru) + 1 ?>, '<?= e(($hierarkiFilters['unit'] ?? '') ?: 'Semua') ?>', '<?= e(($hierarkiFilters['jenis_izin'] ?? '') ?: 'Semua') ?>')"
                        class="w-full mt-4 py-3 px-4 rounded-2xl border-2 border-dashed border-sky-300 hover:border-sky-500 bg-sky-50/50 hover:bg-sky-50 text-sky-700 font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span>+ Tambah Level Persetujuan Guru Baru</span>
                    </button>
                </div>
            </div>

            <!-- 🏢 BAGAN 2: HIERARKI PERSETUJUAN IZIN — PEGAWAI SUPPORT SYSTEM -->
            <div id="izin-container-bagan-support" class="bg-gradient-to-b from-emerald-50/70 via-white to-slate-50/60 rounded-3xl border border-emerald-200 shadow-sm p-5 sm:p-6 space-y-5">
                <!-- Header Bagan Support System -->
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-emerald-100">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center font-black text-2xl shadow-md shadow-emerald-500/25 shrink-0">
                            🏢
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Bagan Approval — Support System</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200 uppercase tracking-wider">Staff / Operasional</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Alur persetujuan bagi Karyawan, Divisi Media &amp; IT, Bisnis, Sosial, dan Operasional.</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-emerald-100/80 text-emerald-800 font-extrabold text-xs shrink-0">
                        <?= count($stepsSupport) ?> Level Persetujuan
                    </span>
                </div>

                <!-- Flow Vertikal Bagan Support System -->
                <div class="flex flex-col items-center space-y-0 py-1">

                    <!-- Node Awal: Permohonan Staff -->
                    <div class="w-full bg-white rounded-2xl border-2 border-dashed border-emerald-300 p-4 shadow-xs flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold shrink-0">
                            💼
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">Titik Awal Alur</span>
                                <span class="text-[10px] text-slate-400 font-semibold">Portal Staff</span>
                            </div>
                            <h5 class="text-xs font-black text-slate-800 mt-0.5">Pegawai Support System Mengajukan Izin</h5>
                            <p class="text-[11px] text-slate-500">Memilih jenis izin, koordinasi pelimpahan tugas divisi, &amp; berkas keterangan.</p>
                        </div>
                    </div>

                    <!-- Connector Down Line -->
                    <div class="flex flex-col items-center py-1">
                        <div class="w-0.5 h-6 bg-emerald-300"></div>
                        <div class="w-6 h-6 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-700 flex items-center justify-center text-[10px] font-black shadow-xs">
                            ▼
                        </div>
                        <div class="w-0.5 h-6 bg-emerald-300"></div>
                    </div>

                    <!-- Loop Steps Support System -->
                    <?php if (empty($stepsSupport)): ?>
                        <div class="w-full bg-white rounded-2xl border border-dashed border-slate-300 p-6 text-center text-slate-400 space-y-2">
                            <p class="font-bold text-slate-700 text-xs">Belum ada tahapan persetujuan untuk Support System.</p>
                            <p class="text-[11px]">Klik tombol "+ Tambah Level Persetujuan Support System Baru" di bawah untuk mengatur alur.</p>
                        </div>
                        <div class="flex flex-col items-center py-1">
                            <div class="w-0.5 h-6 bg-emerald-300"></div>
                            <div class="w-6 h-6 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-700 flex items-center justify-center text-[10px] font-black shadow-xs">
                                ▼
                            </div>
                            <div class="w-0.5 h-6 bg-emerald-300"></div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($stepsSupport as $st): ?>
                            <?php
                            $tipeSt = (string)($st['tipe_step'] ?? 'Verifikasi');
                            $isTipeInfo = ($tipeSt === 'Mengetahui');
                            $isTipeApp  = ($tipeSt === 'Approval');
                            $badgeTipeCls = $isTipeInfo
                                ? 'bg-amber-100 text-amber-800 border border-amber-200'
                                : ($isTipeApp ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200');
                            $badgeTipeLbl = $isTipeInfo ? '👁️ Mengetahui (For Info)' : ($isTipeApp ? '✍️ Approval' : '🔍 Verifikasi');
                            $isAtasanStep = empty($st['approver_pegawai_id']) && stripos((string)($st['approver_role'] ?? ''), 'Atasan Langsung') !== false;
                            $approverLabel = $st['approver_pegawai_nama'] ?: ($st['approver_role'] ?: 'Manajer Divisi');
                            ?>
                            <!-- Card Step Node Support System -->
                            <div class="w-full bg-white rounded-2xl border border-slate-200/90 hover:border-emerald-400 p-4 sm:p-5 shadow-xs transition-all relative <?= (int)$st['is_active'] === 1 ? '' : 'opacity-65' ?>">
                                <div class="flex items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-100">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-lg bg-emerald-600 text-white font-black text-[10px] tracking-wide uppercase">
                                            Level <?= (int)$st['step_order'] ?>
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-lg font-extrabold text-[10px] <?= $badgeTipeCls ?>">
                                            <?= $badgeTipeLbl ?>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px]">
                                            Unit: <?= e($st['unit'] ?: 'Semua') ?>
                                        </span>
                                        <?php if (!empty($st['jenis_izin']) && $st['jenis_izin'] !== 'Semua'): ?>
                                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[10px]">
                                                <?= e($izinJenisBadgeLabel((string)$st['jenis_izin'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ((int)$st['is_active'] === 1): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-black bg-emerald-100 text-emerald-800 shrink-0">Aktif</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-black bg-slate-100 text-slate-500 shrink-0">Nonaktif</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex items-start gap-3.5">
                                    <div class="w-11 h-11 rounded-2xl <?= $isTipeInfo ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200' ?> border flex items-center justify-center text-xl font-bold shrink-0">
                                        <?= $isTipeInfo ? '👁️' : (((int)$st['step_order'] === 1) ? '💼' : '👑') ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight">
                                            <?= e($st['step_nama']) ?>
                                        </h4>
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            <span class="text-[10.5px] text-slate-500 font-medium"><?= $isTipeInfo ? 'Penerima Info:' : 'Jabatan Penyetuju:' ?></span>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl <?= $isAtasanStep ? 'bg-amber-50 text-amber-900 border-amber-200' : 'bg-emerald-50 text-emerald-900 border-emerald-200' ?> border text-xs font-extrabold">
                                                <span><?= $isAtasanStep ? '⚡' : '🏷️' ?></span> <?= e($approverLabel) ?>
                                                <?php if (!empty($st['approver_pegawai_id'])): ?>
                                                    <span class="text-[9.5px] font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.2 rounded-md">Pegawai Spesifik</span>
                                                <?php elseif ($isAtasanStep): ?>
                                                    <span class="text-[9.5px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded-md">Dari Penugasan Pegawai</span>
                                                <?php elseif (!empty($st['approver_jabatan_id']) || !empty($st['master_jabatan_nama'])): ?>
                                                    <span class="text-[9.5px] font-bold text-emerald-600 bg-emerald-100 px-1.5 py-0.2 rounded-md">Dari Pengaturan</span>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($st['keterangan'])): ?>
                                            <p class="text-[11px] text-slate-600 mt-2 bg-slate-50 p-2.5 rounded-xl border border-slate-100 italic leading-relaxed">
                                                "<?= e($st['keterangan']) ?>"
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center justify-between">
                                    <button type="button" onclick="openHierarkiModal('Support System', <?= (int)$st['step_order'] + 1 ?>, '<?= e($st['unit'] ?: 'Semua') ?>', '<?= e($st['jenis_izin'] ?: 'Semua') ?>')"
                                        class="text-[11px] font-bold text-emerald-600 hover:text-emerald-800 flex items-center gap-1 cursor-pointer">
                                        <span>+ Sisipkan Level</span>
                                    </button>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" onclick='editHierarkiModal(<?= json_encode($st, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] cursor-pointer">
                                            Edit
                                        </button>
                                        <form method="POST" action="<?= url('kelola-izin-guru/hierarki/delete') ?>" onsubmit="return confirm('Hapus tahapan Level <?= (int)$st['step_order'] ?> untuk Support System ini?');" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-[11px] cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Connector Down Line to Next Step or Finish -->
                            <div class="flex flex-col items-center py-1">
                                <div class="w-0.5 h-6 bg-emerald-300"></div>
                                <div class="w-6 h-6 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-700 flex items-center justify-center text-[10px] font-black shadow-xs">
                                    ▼
                                </div>
                                <div class="w-0.5 h-6 bg-emerald-300"></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Node Akhir: Izin Support System Diterbitkan -->
                    <div class="w-full bg-gradient-to-r from-emerald-600 to-teal-700 rounded-2xl p-4 text-white shadow-md shadow-emerald-600/20 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-white/20 text-white flex items-center justify-center text-xl font-bold shrink-0">
                            ✓
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-emerald-200 bg-white/10 px-2 py-0.5 rounded">Tahap Akhir (Selesai)</span>
                                <span class="text-[10px] text-emerald-100 font-bold">Resmi Terbit</span>
                            </div>
                            <h5 class="text-xs font-black mt-0.5">Izin Support System Disetujui &amp; Diterbitkan</h5>
                            <p class="text-[11px] text-emerald-100">Surat izin resmi terbit otomatis &amp; status kehadiran langsung tercatat pada sistem presensi.</p>
                        </div>
                    </div>

                    <!-- Tombol Tambah Level Baru Support System -->
                    <button type="button" onclick="openHierarkiModal('Support System', <?= count($stepsSupport) + 1 ?>, '<?= e(($hierarkiFilters['unit'] ?? '') ?: 'Semua') ?>', '<?= e(($hierarkiFilters['jenis_izin'] ?? '') ?: 'Semua') ?>')"
                        class="w-full mt-4 py-3 px-4 rounded-2xl border-2 border-dashed border-emerald-300 hover:border-emerald-500 bg-emerald-50/50 hover:bg-emerald-50 text-emerald-700 font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span>+ Tambah Level Persetujuan Support System Baru</span>
                    </button>
                </div>
            </div>

        </div>

        <?php if (!empty($stepsLainnya)): ?>
            <!-- Bagan Alur Global / Semua Pegawai (Jika Ada) -->
            <div id="izin-container-bagan-lainnya" class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                        <h4 class="font-black text-slate-900 text-sm">Alur Global / Semua Pegawai (Aturan Umum)</h4>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                        <?= count($stepsLainnya) ?> Tahapan
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($stepsLainnya as $sl): ?>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="px-2 py-0.5 rounded bg-indigo-600 text-white font-black text-[10px]">Level <?= (int)$sl['step_order'] ?></span>
                                    <span class="text-[10px] text-slate-400 font-semibold"><?= e($sl['unit'] ?: 'Semua') ?></span>
                                </div>
                                <div class="font-bold text-slate-900 text-xs mt-1"><?= e($sl['step_nama']) ?></div>
                                <div class="text-[10.5px] text-indigo-700 font-bold mt-1">Jabatan: <?= e($sl['approver_pegawai_nama'] ?: ($sl['approver_role'] ?: 'Admin')) ?></div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-slate-200 flex items-center justify-end gap-1.5">
                                <button type="button" onclick='editHierarkiModal(<?= json_encode($sl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' class="text-[10.5px] font-bold text-indigo-600 hover:underline cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="<?= url('kelola-izin-guru/hierarki/delete') ?>" onsubmit="return confirm('Hapus tahapan ini?');" class="inline">
                                    <?= CSRF::field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$sl['id'] ?>">
                                    <button type="submit" class="text-[10.5px] font-bold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- ═════════════════════════════════════════════════════════════════
             TABEL DETAIL MASTER TAHAPAN APPROVAL (COLLAPSIBLE / TOGGLEABLE)
             ═════════════════════════════════════════════════════════════════ -->
        <div id="izin-container-tabel-master" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden mt-2">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50">
                <div>
                    <h4 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                        <span>📋</span>
                        <span>Tabel Master Tahapan Hierarki Approval Izin</span>
                    </h4>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar lengkap konfigurasi tahapan approval izin beserta jabatan penyetuju dari pengaturan</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleIzinTabelMaster()" id="btn-izin-toggle-tabel"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition-all flex items-center gap-1.5 cursor-pointer">
                        <span id="label-izin-toggle-tabel">Sembunyikan Tabel</span>
                    </button>
                </div>
            </div>

            <div id="izin-tabel-master-body" class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200/80">
                        <tr>
                            <th class="py-3.5 px-4 text-center w-16">Urutan</th>
                            <th class="py-3.5 px-4">Nama Tahapan Approval</th>
                            <th class="py-3.5 px-4">Jenis Pegawai</th>
                            <th class="py-3.5 px-4">Unit / Jenis Izin</th>
                            <th class="py-3.5 px-4">Jabatan Penyetuju (Dari Pengaturan)</th>
                            <th class="py-3.5 px-4">Panduan / SOP</th>
                            <th class="py-3.5 px-4 text-center w-24">Status</th>
                            <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($hierarkiList)): ?>
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <p class="font-bold text-slate-700">Belum ada aturan hierarki approval izin.</p>
                                    <p class="text-xs mt-1">Klik "+ Tambah Tahapan Approval" atau "Reset Default" untuk memulai.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($hierarkiList as $h): ?>
                                <?php
                                $tipeTbl = (string)($h['tipe_step'] ?? 'Verifikasi');
                                $isTblInfo = ($tipeTbl === 'Mengetahui');
                                $isTblApp  = ($tipeTbl === 'Approval');
                                $tblBadgeCls = $isTblInfo ? 'bg-amber-100 text-amber-800 border border-amber-200' : ($isTblApp ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-sky-100 text-sky-800 border border-sky-200');
                                $tblBadgeLbl = $isTblInfo ? '👁️ Mengetahui (For Info)' : ($isTblApp ? '✍️ Approval' : '🔍 Verifikasi');
                                $isAtasanTbl = empty($h['approver_pegawai_id']) && stripos((string)($h['approver_role'] ?? ''), 'Atasan Langsung') !== false;
                                ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="w-7 h-7 rounded-xl <?= ($h['jenis_pegawai'] ?? '') === 'Guru' ? 'bg-sky-50 border-sky-200 text-sky-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' ?> border font-extrabold text-xs inline-flex items-center justify-center">
                                            <?= (int)$h['step_order'] ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        <div class="font-extrabold text-slate-900"><?= e($h['step_nama']) ?></div>
                                        <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.2 rounded-md font-extrabold text-[9.5px] <?= $tblBadgeCls ?>">
                                            <?= $tblBadgeLbl ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold <?= ($h['jenis_pegawai'] ?? '') === 'Guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : (($h['jenis_pegawai'] ?? '') === 'Support System' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200') ?>">
                                            <?= ($h['jenis_pegawai'] ?? '') === 'Guru' ? '🎓 Guru' : (($h['jenis_pegawai'] ?? '') === 'Support System' ? '🏢 Support System' : 'Semua') ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                <?= e($h['unit'] ?: 'Semua Unit') ?>
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                <?= e($izinJenisBadgeLabel((string)($h['jenis_izin'] ?? 'Semua'))) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="inline-flex flex-wrap items-center gap-1 font-bold text-slate-900">
                                            <span><?= $isAtasanTbl ? '⚡' : '🏷️' ?></span>
                                            <span><?= e($h['approver_pegawai_nama'] ?: ($h['approver_role'] ?: 'Admin')) ?></span>
                                            <?php if (!empty($h['approver_pegawai_id'])): ?>
                                                <span class="text-[9px] font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.2 rounded">Pegawai Spesifik</span>
                                            <?php elseif ($isAtasanTbl): ?>
                                                <span class="text-[9px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.2 rounded">Dari Penugasan Pegawai</span>
                                            <?php elseif (!empty($h['approver_jabatan_id']) || !empty($h['master_jabatan_nama'])): ?>
                                                <span class="text-[9px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.2 rounded">Dari Pengaturan</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500 max-w-xs text-[11px]">
                                        <?= e($h['keterangan'] ?: '-') ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <?php if ((int)$h['is_active'] === 1): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Aktif</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button type="button"
                                                onclick='editHierarkiModal(<?= json_encode($h, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="<?= url('kelola-izin-guru/hierarki/delete') ?>" onsubmit="return confirm('Hapus tahapan ini?');" class="inline">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-[11px] cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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
            <input type="hidden" name="approver_mode" id="hr_approver_mode" value="jabatan">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Pegawai SK *</label>
                    <select name="jenis_pegawai" id="hr_jenis_pegawai" onchange="onIzinJenisPegawaiChange(this)" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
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

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Izin</label>
                    <select name="jenis_izin" id="hr_jenis_izin" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                        <option value="Semua">Semua Izin</option>
                        <option value="tidak_masuk">Izin Tidak Masuk</option>
                        <option value="keluar_mengajar">Izin Keluar Kelas</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Urutan Level *</label>
                    <input type="number" min="1" max="10" name="step_order" id="hr_step_order" value="1" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold">
                </div>
            </div>

            <!-- Tipe Tahapan Radio (Mengetahui vs Verifikasi vs Approval) -->
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Tipe Tahapan *</label>
                <div class="grid grid-cols-3 gap-2">
                    <label id="hr_label_tipe_mengetahui" onclick="setIzinTipeStepRadio('Mengetahui')"
                           class="flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-[11px] cursor-pointer transition-all hover:bg-slate-50 text-center">
                        <input type="radio" name="tipe_step" id="hr_tipe_step_mengetahui" value="Mengetahui" class="sr-only">
                        <span>👁️ Mengetahui</span>
                        <span class="text-[9.5px] font-semibold opacity-80">For Info Saja</span>
                    </label>
                    <label id="hr_label_tipe_verifikasi" onclick="setIzinTipeStepRadio('Verifikasi')"
                           class="flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border-2 border-sky-400 bg-sky-50 text-sky-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs text-center">
                        <input type="radio" name="tipe_step" id="hr_tipe_step_verifikasi" value="Verifikasi" checked class="sr-only">
                        <span>🔍 Verifikasi</span>
                        <span class="text-[9.5px] font-semibold opacity-80">Cek Kelengkapan</span>
                    </label>
                    <label id="hr_label_tipe_approval" onclick="setIzinTipeStepRadio('Approval')"
                           class="flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-[11px] cursor-pointer transition-all hover:bg-slate-50 text-center">
                        <input type="radio" name="tipe_step" id="hr_tipe_step_approval" value="Approval" class="sr-only">
                        <span>✍️ Approval</span>
                        <span class="text-[9.5px] font-semibold opacity-80">Persetujuan</span>
                    </label>
                </div>
                <p class="text-[10px] text-slate-400 mt-1"><strong>Mengetahui (For Info)</strong> hanya mengirim pemberitahuan tanpa memblokir alur; <strong>Verifikasi</strong> &amp; <strong>Approval</strong> memerlukan persetujuan.</p>
            </div>

            <!-- Sumber Penyetuju (Khusus Support System: Atasan Langsung Penugasan Pegawai vs Master Jabatan) -->
            <div id="hr_sumber_penyetuju_wrap" class="hidden">
                <label class="block font-bold text-slate-700 mb-1.5">Pihak Penyetuju / Penerima Info *</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="hr_btn_mode_atasan" onclick="setIzinApproverMode('atasan_langsung')"
                        class="flex items-center justify-center gap-1.5 p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-[11px] cursor-pointer transition-all hover:bg-slate-50">
                        <span>⚡ Atasan Langsung</span>
                    </button>
                    <button type="button" id="hr_btn_mode_jabatan" onclick="setIzinApproverMode('jabatan')"
                        class="flex items-center justify-center gap-1.5 p-2.5 rounded-xl border-2 border-indigo-500 bg-indigo-50 text-indigo-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs">
                        <span>🏷️ Master Jabatan</span>
                    </button>
                </div>
            </div>

            <!-- Banner Info saat Atasan Langsung dipilih (tanpa perlu pilih jabatan) -->
            <div id="hr_atasan_info_box" class="hidden p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] leading-relaxed">
                <div class="font-extrabold flex items-center gap-1.5 mb-0.5">
                    <span>⚡ Otomatis Atasan Langsung dari Penugasan Pegawai</span>
                </div>
                <p class="text-amber-800/90">Tidak perlu memilih jabatan. Sistem otomatis mengarahkan tahap ini ke <strong>Atasan Langsung</strong> yang sudah diatur pada menu <strong>Penugasan Pegawai</strong> masing-masing staff Support System.</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Tahapan *</label>
                <input type="text" name="step_nama" id="hr_step_nama" required placeholder="Misal: Mengetahui Atasan Langsung / Verifikasi HRD / Approval Sekretaris Yayasan" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
            </div>

            <div id="hr_jabatan_fields_wrap" class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan Penyetuju (Master Jabatan)</label>
                        <select name="approver_jabatan_id" id="hr_jabatan_id" onchange="syncHierarkiRoleFromJabatan()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                            <option value="">— Pilih Jabatan (Opsional) —</option>
                            <?php if (!empty($masterJabatanGuru)): ?>
                                <optgroup label="Jabatan Guru &amp; Sekolah">
                                    <?php foreach ($masterJabatanGuru as $mj): ?>
                                        <option value="<?= (int)$mj['id'] ?>" data-nama="<?= e($mj['nama']) ?>"><?= e($mj['nama']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($masterJabatanSupport)): ?>
                                <optgroup label="Jabatan Support System / Yayasan">
                                    <?php foreach ($masterJabatanSupport as $mj): ?>
                                        <option value="<?= (int)$mj['id'] ?>" data-nama="<?= e($mj['nama']) ?>"><?= e($mj['nama']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Label Role / Jabatan</label>
                        <input type="text" name="approver_role" id="hr_approver_role" placeholder="Kepala Sekolah / HRD / Sekretaris Yayasan" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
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
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan / Panduan Verifikasi (Opsional)</label>
                <textarea name="keterangan" id="hr_keterangan" rows="2" placeholder="Catatan panduan / SOP untuk pejabat penyetuju..." class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
            </div>

            <input type="hidden" name="is_active" value="0">
            <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" id="hr_is_active" value="1" checked class="w-4 h-4 rounded text-indigo-600">
                <span>Tahapan ini Aktif</span>
            </label>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeIzinModal('modalHierarkiIzin')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-sm cursor-pointer">Simpan Tahapan</button>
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

function switchIzinBaganView(mode) {
    const colGuru = document.getElementById('izin-container-bagan-guru');
    const colSupport = document.getElementById('izin-container-bagan-support');
    const colLainnya = document.getElementById('izin-container-bagan-lainnya');
    const tblMaster = document.getElementById('izin-container-tabel-master');
    const secWrapper = document.getElementById('izin-section-bagan-wrapper');

    const btnAll = document.getElementById('btn-izin-bagan-all');
    const btnGuru = document.getElementById('btn-izin-bagan-guru');
    const btnSupport = document.getElementById('btn-izin-bagan-support');
    const btnTable = document.getElementById('btn-izin-bagan-table');

    [btnAll, btnGuru, btnSupport, btnTable].forEach(function(b) {
        if (!b) return;
        b.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition-all cursor-pointer';
    });

    const activeBtnClass = 'px-3 py-1.5 rounded-lg bg-white text-indigo-700 shadow-xs transition-all cursor-pointer';

    if (mode === 'all') {
        if (btnAll) btnAll.className = activeBtnClass;
        if (secWrapper) {
            secWrapper.classList.remove('hidden');
            secWrapper.className = 'grid grid-cols-1 lg:grid-cols-2 gap-6 items-start';
        }
        if (colGuru) colGuru.classList.remove('hidden');
        if (colSupport) colSupport.classList.remove('hidden');
        if (colLainnya) colLainnya.classList.remove('hidden');
        if (tblMaster) tblMaster.classList.remove('hidden');
    } else if (mode === 'guru') {
        if (btnGuru) btnGuru.className = activeBtnClass;
        if (secWrapper) {
            secWrapper.classList.remove('hidden');
            secWrapper.className = 'grid grid-cols-1 gap-6 items-start';
        }
        if (colGuru) colGuru.classList.remove('hidden');
        if (colSupport) colSupport.classList.add('hidden');
        if (colLainnya) colLainnya.classList.add('hidden');
        if (tblMaster) tblMaster.classList.add('hidden');
    } else if (mode === 'support') {
        if (btnSupport) btnSupport.className = activeBtnClass;
        if (secWrapper) {
            secWrapper.classList.remove('hidden');
            secWrapper.className = 'grid grid-cols-1 gap-6 items-start';
        }
        if (colGuru) colGuru.classList.add('hidden');
        if (colSupport) colSupport.classList.remove('hidden');
        if (colLainnya) colLainnya.classList.add('hidden');
        if (tblMaster) tblMaster.classList.add('hidden');
    } else if (mode === 'table') {
        if (btnTable) btnTable.className = activeBtnClass;
        if (secWrapper) secWrapper.classList.add('hidden');
        if (colLainnya) colLainnya.classList.add('hidden');
        if (tblMaster) {
            tblMaster.classList.remove('hidden');
            const tbBody = document.getElementById('izin-tabel-master-body');
            if (tbBody) tbBody.classList.remove('hidden');
            const lbl = document.getElementById('label-izin-toggle-tabel');
            if (lbl) lbl.textContent = 'Sembunyikan Tabel';
        }
    }
}

function toggleIzinTabelMaster() {
    const tbBody = document.getElementById('izin-tabel-master-body');
    const lbl = document.getElementById('label-izin-toggle-tabel');
    if (!tbBody) return;
    if (tbBody.classList.contains('hidden')) {
        tbBody.classList.remove('hidden');
        if (lbl) lbl.textContent = 'Sembunyikan Tabel';
    } else {
        tbBody.classList.add('hidden');
        if (lbl) lbl.textContent = 'Buka Tabel Master';
    }
}

function getActiveIzinTipeStep() {
    const rInfo = document.getElementById('hr_tipe_step_mengetahui');
    const rApp = document.getElementById('hr_tipe_step_approval');
    if (rInfo && rInfo.checked) return 'Mengetahui';
    if (rApp && rApp.checked) return 'Approval';
    return 'Verifikasi';
}

function getIzinStepPrefix(tipe) {
    if (tipe === 'Mengetahui') return 'Mengetahui ';
    if (tipe === 'Approval') return 'Approval ';
    return 'Verifikasi ';
}

function setIzinTipeStepRadio(tipe) {
    const lblInfo = document.getElementById('hr_label_tipe_mengetahui');
    const lblVerif = document.getElementById('hr_label_tipe_verifikasi');
    const lblApp = document.getElementById('hr_label_tipe_approval');
    const rInfo = document.getElementById('hr_tipe_step_mengetahui');
    const rVerif = document.getElementById('hr_tipe_step_verifikasi');
    const rApp = document.getElementById('hr_tipe_step_approval');

    const inactiveCls = 'flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-[11px] cursor-pointer transition-all hover:bg-slate-50 text-center';
    if (lblInfo) lblInfo.className = inactiveCls;
    if (lblVerif) lblVerif.className = inactiveCls;
    if (lblApp) lblApp.className = inactiveCls;

    if (tipe === 'Mengetahui') {
        if (rInfo) rInfo.checked = true;
        if (lblInfo) lblInfo.className = 'flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border-2 border-amber-500 bg-amber-50 text-amber-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs text-center';
    } else if (tipe === 'Approval') {
        if (rApp) rApp.checked = true;
        if (lblApp) lblApp.className = 'flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border-2 border-purple-500 bg-purple-50 text-purple-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs text-center';
    } else {
        if (rVerif) rVerif.checked = true;
        if (lblVerif) lblVerif.className = 'flex flex-col items-center justify-center gap-0.5 p-2.5 rounded-xl border-2 border-sky-400 bg-sky-50 text-sky-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs text-center';
    }

    const mode = document.getElementById('hr_approver_mode')?.value || 'jabatan';
    const sel = document.getElementById('hr_jabatan_id');
    const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
    const stepNamaInp = document.getElementById('hr_step_nama');
    if (stepNamaInp) {
        const prefix = getIzinStepPrefix(tipe);
        if (mode === 'atasan_langsung') {
            if (!stepNamaInp.value.trim() || /^(Mengetahui|Verifikasi|Approval)\s+/i.test(stepNamaInp.value.trim())) {
                stepNamaInp.value = prefix + 'Atasan Langsung';
            }
        } else if (opt && opt.dataset && opt.dataset.nama && (!stepNamaInp.value.trim() || /^(Mengetahui|Verifikasi|Approval)\s+/i.test(stepNamaInp.value.trim()))) {
            stepNamaInp.value = prefix + opt.dataset.nama;
        }
    }
}

function setIzinApproverMode(mode) {
    const jenis = document.getElementById('hr_jenis_pegawai')?.value || 'Guru';
    const effectiveMode = (jenis === 'Support System' && mode === 'atasan_langsung') ? 'atasan_langsung' : 'jabatan';

    const modeInp = document.getElementById('hr_approver_mode');
    const btnAtasan = document.getElementById('hr_btn_mode_atasan');
    const btnJab = document.getElementById('hr_btn_mode_jabatan');
    const infoBox = document.getElementById('hr_atasan_info_box');
    const jabFieldsWrap = document.getElementById('hr_jabatan_fields_wrap');
    const jabSel = document.getElementById('hr_jabatan_id');
    const roleInp = document.getElementById('hr_approver_role');
    const pegSel = document.getElementById('hr_pegawai_id');
    const stepNamaInp = document.getElementById('hr_step_nama');

    if (modeInp) modeInp.value = effectiveMode;

    if (effectiveMode === 'atasan_langsung') {
        if (btnAtasan) btnAtasan.className = 'flex items-center justify-center gap-1.5 p-2.5 rounded-xl border-2 border-amber-500 bg-amber-50 text-amber-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs';
        if (btnJab) btnJab.className = 'flex items-center justify-center gap-1.5 p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-[11px] cursor-pointer transition-all hover:bg-slate-50';
        if (infoBox) infoBox.classList.remove('hidden');
        if (jabFieldsWrap) jabFieldsWrap.classList.add('hidden');
        if (jabSel) jabSel.value = '';
        if (pegSel) pegSel.value = '';
        if (roleInp) roleInp.value = 'Atasan Langsung';
        if (stepNamaInp && (!stepNamaInp.value.trim() || /^(Mengetahui|Verifikasi|Approval)\s+/i.test(stepNamaInp.value.trim()))) {
            stepNamaInp.value = getIzinStepPrefix(getActiveIzinTipeStep()) + 'Atasan Langsung';
        }
    } else {
        if (btnAtasan) btnAtasan.className = 'flex items-center justify-center gap-1.5 p-2.5 rounded-xl border border-slate-200 bg-white text-slate-600 font-bold text-[11px] cursor-pointer transition-all hover:bg-slate-50';
        if (btnJab) btnJab.className = 'flex items-center justify-center gap-1.5 p-2.5 rounded-xl border-2 border-indigo-500 bg-indigo-50 text-indigo-900 font-extrabold text-[11px] cursor-pointer transition-all shadow-xs';
        if (infoBox) infoBox.classList.add('hidden');
        if (jabFieldsWrap) jabFieldsWrap.classList.remove('hidden');
        if (roleInp && (roleInp.value || '').toLowerCase().indexOf('atasan langsung') !== -1) {
            roleInp.value = '';
        }
    }
}

function onIzinJenisPegawaiChange(sel) {
    const jenis = sel ? sel.value : 'Semua';
    const sumberWrap = document.getElementById('hr_sumber_penyetuju_wrap');
    if (sumberWrap) {
        sumberWrap.classList.toggle('hidden', jenis !== 'Support System');
    }
    if (jenis !== 'Support System') {
        setIzinApproverMode('jabatan');
    }

    const jabSelect = document.getElementById('hr_jabatan_id');
    if (!jabSelect) return;
    jabSelect.querySelectorAll('optgroup').forEach(function(og) {
        const lbl = og.getAttribute('label') || '';
        if (jenis === 'Guru') {
            og.style.display = lbl.includes('Guru') ? '' : 'none';
        } else if (jenis === 'Support System') {
            og.style.display = lbl.includes('Support') ? '' : 'none';
        } else {
            og.style.display = '';
        }
    });
}

function openHierarkiModal(defaultJp, defaultStepOrder, defaultUnit, defaultJenisIzin) {
    const jp = defaultJp || 'Guru';
    const order = parseInt(defaultStepOrder, 10) || 1;
    document.getElementById('hr_modal_title').textContent = 'Tambah Level Approval Baru (' + jp + ')';
    document.getElementById('hr_id').value = '';
    document.getElementById('hr_jenis_pegawai').value = jp;
    document.getElementById('hr_unit').value = defaultUnit || 'Semua';
    document.getElementById('hr_jenis_izin').value = defaultJenisIzin || 'Semua';
    document.getElementById('hr_step_order').value = String(order);
    document.getElementById('hr_step_nama').value = '';
    document.getElementById('hr_jabatan_id').value = '';
    document.getElementById('hr_approver_role').value = '';
    document.getElementById('hr_pegawai_id').value = '';
    document.getElementById('hr_keterangan').value = '';
    document.getElementById('hr_is_active').checked = true;

    const defaultTipe = (jp === 'Support System' && order === 1) ? 'Mengetahui' : ((jp === 'Guru' && order === 1) || order >= 2 ? 'Approval' : 'Verifikasi');
    setIzinTipeStepRadio(defaultTipe);
    onIzinJenisPegawaiChange(document.getElementById('hr_jenis_pegawai'));

    if (jp === 'Support System' && order === 1) {
        setIzinApproverMode('atasan_langsung');
    } else {
        setIzinApproverMode('jabatan');
    }

    const m = document.getElementById('modalHierarkiIzin');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}

function editHierarkiModal(h) {
    if (!h) return;
    const jp = h.jenis_pegawai || 'Guru';
    document.getElementById('hr_modal_title').textContent = 'Edit Level Persetujuan (' + jp + ')';
    document.getElementById('hr_id').value = h.id || '';
    document.getElementById('hr_jenis_pegawai').value = jp;
    document.getElementById('hr_unit').value = h.unit || 'Semua';
    document.getElementById('hr_jenis_izin').value = h.jenis_izin || 'Semua';
    document.getElementById('hr_step_order').value = h.step_order || 1;
    document.getElementById('hr_step_nama').value = h.step_nama || '';
    document.getElementById('hr_jabatan_id').value = h.approver_jabatan_id || '';
    document.getElementById('hr_approver_role').value = h.approver_role || '';
    document.getElementById('hr_pegawai_id').value = h.approver_pegawai_id || '';
    document.getElementById('hr_keterangan').value = h.keterangan || '';
    document.getElementById('hr_is_active').checked = parseInt(h.is_active, 10) === 1;

    setIzinTipeStepRadio(h.tipe_step || 'Verifikasi');
    onIzinJenisPegawaiChange(document.getElementById('hr_jenis_pegawai'));

    const isAtasanRole = (jp === 'Support System') && !h.approver_jabatan_id && !h.approver_pegawai_id && String(h.approver_role || '').toLowerCase().indexOf('atasan langsung') !== -1;
    if (isAtasanRole) {
        setIzinApproverMode('atasan_langsung');
        document.getElementById('hr_step_nama').value = h.step_nama || 'Mengetahui Atasan Langsung';
    } else {
        setIzinApproverMode('jabatan');
    }

    const m = document.getElementById('modalHierarkiIzin');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}

function syncHierarkiRoleFromJabatan() {
    const sel = document.getElementById('hr_jabatan_id');
    const opt = sel && sel.selectedOptions ? sel.selectedOptions[0] : null;
    if (opt && opt.dataset && opt.dataset.nama) {
        const roleInp = document.getElementById('hr_approver_role');
        if (roleInp) roleInp.value = opt.dataset.nama;
        const stepNamaInp = document.getElementById('hr_step_nama');
        if (stepNamaInp) {
            stepNamaInp.value = getIzinStepPrefix(getActiveIzinTipeStep()) + opt.dataset.nama;
        }
    }
}
</script>
