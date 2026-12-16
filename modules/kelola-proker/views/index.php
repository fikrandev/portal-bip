<?php
/**
 * View Utama Modul Proker Support System (Group: Administrasi)
 * Fitur: Dashboard, Matrix Interaktif (Per Tanggal 1–31 & Per Bulan Jan–Des), Daftar Program Kerja, Input Staff & Atasan Langsung.
 */

$csrfToken = CSRF::token();
$todayStr  = date('Y-m-d');
$roleMode  = $scope['role_mode'] ?? 'staff';
$subCount  = count($scope['subordinate_ids'] ?? []);
$myInfo    = $scope['my_info'] ?? null;
$myAtasanNama = $myInfo['atasan_nama_tampil'] ?? '';

$statusMeta = [
    'terlaksana'       => ['label' => 'Terlaksana',       'short' => '✓', 'pill' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'cell' => 'bg-emerald-500 text-white border-emerald-600 shadow-sm'],
    'on_progress'      => ['label' => 'On Progress',      'short' => '◔', 'pill' => 'bg-amber-100 text-amber-800 border-amber-200',       'cell' => 'bg-amber-400 text-amber-950 border-amber-500 shadow-sm'],
    'tidak_terlaksana' => ['label' => 'Tidak Terlaksana', 'short' => '✕', 'pill' => 'bg-rose-100 text-rose-800 border-rose-200',          'cell' => 'bg-rose-500 text-white border-rose-600 shadow-sm'],
    'rencana'          => ['label' => 'Rencana',          'short' => '•', 'pill' => 'bg-slate-100 text-slate-700 border-slate-200',       'cell' => ''],
];

$hariShortMap = ['Sun' => 'Mg', 'Mon' => 'Sn', 'Tue' => 'Sl', 'Wed' => 'Rb', 'Thu' => 'Km', 'Fri' => 'Jm', 'Sat' => 'Sb'];

$queryBase = [
    'tahun'       => $tahun,
    'bulan'       => $bulan,
    'mode_matrix' => $modeMatrix,
];
if (!empty($filterBulan))           $queryBase['filter_bulan'] = $filterBulan;
if (!empty($scopeBulan))            $queryBase['scope_bulan']  = 1;
if (!empty($filters['pegawai_id'])) $queryBase['pegawai_id']   = $filters['pegawai_id'];
if (!empty($filters['unit']))       $queryBase['unit']         = $filters['unit'];
if (!empty($filters['status']))     $queryBase['status']       = $filters['status'];
if (!empty($filters['search']))     $queryBase['search']       = $filters['search'];

$periodeLabel = $stats['periode_label'] ?? ('Tahun ' . $tahun);
$monthlySummary = $stats['monthly_summary'] ?? [];

$cetakUrl  = url('kelola-proker/cetak-matrix?' . http_build_query($queryBase));
$exportUrl = url('kelola-proker/export?' . http_build_query($queryBase));

// Hitung bulan sebelumnya & berikutnya untuk navigasi cepat
$prevBulan = $bulan - 1;
$prevTahun = $tahun;
if ($prevBulan < 1) { $prevBulan = 12; $prevTahun--; }
$nextBulan = $bulan + 1;
$nextTahun = $tahun;
if ($nextBulan > 12) { $nextBulan = 1; $nextTahun++; }
?>

<style>
.proker-matrix-wrap { position: relative; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.proker-matrix-table { border-collapse: separate; border-spacing: 0; width: 100%; }
.proker-matrix-table th, .proker-matrix-table td { border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
.proker-matrix-table th:first-child, .proker-matrix-table td:first-child { border-left: 1px solid #e2e8f0; }
.proker-matrix-table thead th { border-top: 1px solid #e2e8f0; }
.proker-sticky-left { position: sticky; left: 0; z-index: 15; background: #fff; box-shadow: 3px 0 6px -3px rgba(15, 23, 42, 0.12); }
.proker-sticky-head { position: sticky; left: 0; z-index: 25; }
.matrix-cell-btn {
    width: 30px; height: 30px;
    border-radius: 8px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 900;
    transition: transform 0.12s ease, box-shadow 0.12s ease;
    cursor: pointer; position: relative;
}
.matrix-cell-btn:hover { transform: scale(1.1); z-index: 5; }
.matrix-cell-month { width: 52px; height: 36px; border-radius: 10px; font-size: 14px; }
.matrix-cell-scheduled { border: 1.5px dashed #818cf8; background: #eef2ff; color: #6366f1; }
.matrix-cell-empty { border: 1px solid #e2e8f0; background: #f8fafc; color: #cbd5e1; }
.matrix-note-dot {
    position: absolute; top: 2px; right: 2px;
    width: 6px; height: 6px; border-radius: 999px;
    background: #1e293b; border: 1px solid #fff;
}
</style>

<div class="space-y-5">
    <!-- Top Header & Role Scope Info -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Administrasi • Khusus Support System
                    </span>
                    <?php if ($roleMode === 'admin'): ?>
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            🛡️ Mode Admin<?= !empty($scope['unit_restricted']) ? ' (' . e(implode(', ', $scope['allowed_units'])) . ')' : ' (Semua Unit)' ?>
                        </span>
                    <?php elseif ($roleMode === 'atasan'): ?>
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-teal-50 text-teal-800 border border-teal-200">
                            👔 Atasan Langsung • Proker Anda + <?= $subCount ?> Staff Bawahan (Sinkron Otomatis)
                        </span>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-sky-50 text-sky-800 border border-sky-200">
                            👤 Staff Support System<?= $myAtasanNama ? ' • Atasan Langsung: ' . e($myAtasanNama) : '' ?>
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    Program Kerja &amp; Matrix Support System <?= $tahun ?>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500">
                    Input Proker dapat dilakukan oleh <strong>Staff Support System</strong> maupun <strong>Atasan Langsung</strong>. Proker yang diinput Staff otomatis masuk ke daftar &amp; Matrix Atasan Langsung.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <?php if (!empty($scope['can_create'])): ?>
                    <button type="button" onclick="openProkerModal()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-sm transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Input Program Kerja
                    </button>
                <?php endif; ?>
                <?php if (!empty($scope['can_export'])): ?>
                    <a href="<?= e($cetakUrl) ?>" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-sm transition-all">
                        🖨️ Cetak Matrix (F4)
                    </a>
                    <a href="<?= e($exportUrl) ?>"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold transition-all">
                        📥 Export Excel
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Tab Navigation -->
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2">
            <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'dashboard'])))) ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all <?= $tab === 'dashboard' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                📊 Dashboard Proker
            </a>
            <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'mode_matrix' => 'tanggal'])))) ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all <?= ($tab === 'matrix' && $modeMatrix === 'tanggal') ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                📅 Matrix Per Tanggal (<?= e(ProkerModel::bulanIndo($bulan)) ?> <?= $tahun ?>)
            </a>
            <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'mode_matrix' => 'bulan'])))) ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all <?= ($tab === 'matrix' && $modeMatrix === 'bulan') ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                🗓️ Matrix Per Bulan (Jan–Des <?= $tahun ?>)
            </a>
            <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'program'])))) ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all <?= $tab === 'program' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                📋 Daftar Program Kerja (<?= count($programs) ?>)
            </a>
        </div>
    </div>

    <!-- ================================================================ -->
    <!-- TAB 1: DASHBOARD PROKER                                          -->
    <!-- ================================================================ -->
    <?php if ($tab === 'dashboard'): ?>
        <!-- Filter Tahun / Bulan / Staff ringkas di Dashboard -->
        <form method="GET" action="<?= url('kelola-proker') ?>" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-sm">
            <input type="hidden" name="tab" value="dashboard">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tahun</label>
                <select name="tahun" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                    <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 3; $y--): ?>
                        <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Filter Bulan (Progres)</label>
                <select name="filter_bulan" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-emerald-300 text-xs font-bold bg-emerald-50/40 text-emerald-900">
                    <option value="0" <?= $filterBulan === 0 ? 'selected' : '' ?>>Semua Bulan (Tahun <?= $tahun ?>)</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $filterBulan === $m ? 'selected' : '' ?>><?= e(ProkerModel::bulanIndo($m)) ?> <?= $tahun ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <?php if ($scope['is_full_admin'] || $scope['is_atasan']): ?>
                <div class="min-w-[200px]">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Filter Staff / PIC</label>
                    <select name="pegawai_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                        <option value="0">— Semua (<?= $scope['is_atasan'] && !$scope['is_full_admin'] ? 'Saya + Staff Bawahan' : 'Semua Support System' ?>) —</option>
                        <?php foreach ($selectablePegawai as $sp): ?>
                            <option value="<?= (int)$sp['id'] ?>" <?= (int)$filters['pegawai_id'] === (int)$sp['id'] ? 'selected' : '' ?>>
                                <?= e($sp['nama_tampil']) ?> (<?= e($sp['jabatan_efektif']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <?php if ($scope['is_full_admin'] && count($unitOptions) > 1): ?>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Unit</label>
                    <select name="unit" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                        <option value="">Semua Unit</option>
                        <?php foreach ($unitOptions as $uo): ?>
                            <option value="<?= e($uo) ?>" <?= strtolower($filters['unit']) === strtolower($uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Terapkan</button>
        </form>

        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-500 uppercase">Total Program Kerja</span>
                    <span class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-base">📋</span>
                </div>
                <div class="mt-2 text-3xl font-black text-slate-900"><?= (int)$stats['total_program'] ?></div>
                <div class="mt-1 text-xs text-slate-500">
                    Rencana awal: <strong><?= (int)$stats['rencana'] ?></strong> • Anggaran: <strong>Rp <?= number_format((float)$stats['total_anggaran'], 0, ',', '.') ?></strong>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-700 uppercase">Terlaksana (Hijau)</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-base font-black">✓</span>
                </div>
                <div class="mt-2 text-3xl font-black text-emerald-700"><?= (int)$stats['terlaksana'] ?></div>
                <div class="mt-1 text-xs text-emerald-600 font-semibold">
                    <?= number_format((float)$stats['pct_terlaksana'], 1) ?>% Program • <?= (int)$stats['sel_terlaksana'] ?> sel matrix ✓
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-amber-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-amber-700 uppercase">On Progress (Kuning)</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-400 text-amber-950 flex items-center justify-center text-base font-black">◔</span>
                </div>
                <div class="mt-2 text-3xl font-black text-amber-600"><?= (int)$stats['on_progress'] ?></div>
                <div class="mt-1 text-xs text-amber-700 font-semibold">
                    <?= (int)$stats['sel_on_progress'] ?> sel matrix sedang berjalan
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-rose-700 uppercase">Tidak Terlaksana (Merah)</span>
                    <span class="w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center text-base font-black">✕</span>
                </div>
                <div class="mt-2 text-3xl font-black text-rose-600"><?= (int)$stats['tidak_terlaksana'] ?></div>
                <div class="mt-1 text-xs text-rose-600 font-semibold">
                    <?= (int)$stats['sel_tidak'] ?> sel matrix tidak terlaksana
                </div>
            </div>
        </div>

        <!-- Progress Capaian + Rekap 12 Bulan + Shortcut Matrix -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900">Progress Capaian Proker — <?= e($periodeLabel) ?></h3>
                        <?php
                        $pctMain = (float)($stats['pct_terlaksana'] ?? 0);
                        $pctPillCls = $pctMain >= 100
                            ? 'bg-emerald-600 text-white shadow-sm'
                            : ($pctMain >= 50 ? 'bg-amber-400 text-amber-950' : 'bg-slate-200 text-slate-800');
                        ?>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black <?= $pctPillCls ?>">
                            <?= number_format($pctMain, ($pctMain == floor($pctMain) ? 0 : 1)) ?>% Terlaksana
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <strong><?= (int)$stats['terlaksana'] ?></strong> dari <strong><?= (int)$stats['total_program'] ?></strong> Program Kerja pada periode <strong><?= e($periodeLabel) ?></strong> sudah terlaksana.
                        <?php if ($filterBulan > 0 && (int)$stats['total_program'] > 0 && $pctMain >= 100): ?>
                            <span class="text-emerald-700 font-bold">✅ Target Bulan <?= e(ProkerModel::bulanIndo($filterBulan)) ?> sudah 100% terlaksana!</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?php if ($filterBulan > 0): ?>
                        <a href="<?= e(url("kelola-proker?tab=dashboard&tahun={$tahun}&filter_bulan=0" . (!empty($filters['pegawai_id']) ? '&pegawai_id=' . (int)$filters['pegawai_id'] : ''))) ?>"
                           class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                            ↺ Semua Bulan
                        </a>
                    <?php endif; ?>
                    <a href="<?= e(url("kelola-proker?tab=matrix&mode_matrix=tanggal&tahun={$tahun}&bulan=" . ($filterBulan > 0 ? $filterBulan : $bulan) . ($filterBulan > 0 ? '&scope_bulan=1' : ''))) ?>"
                       class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        📅 Matrix Harian (<?= e(ProkerModel::bulanIndo($filterBulan > 0 ? $filterBulan : $bulan)) ?>)
                    </a>
                    <a href="<?= e(url("kelola-proker?tab=matrix&mode_matrix=bulan&tahun={$tahun}")) ?>"
                       class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">
                        🗓️ Matrix 12 Bulan
                    </a>
                </div>
            </div>
            <?php
            $tot = max(1, (int)$stats['total_program']);
            $wTer  = round(((int)$stats['terlaksana'] / $tot) * 100, 1);
            $wProg = round(((int)$stats['on_progress'] / $tot) * 100, 1);
            $wTdk  = round(((int)$stats['tidak_terlaksana'] / $tot) * 100, 1);
            ?>
            <div>
                <div class="w-full h-4 rounded-full bg-slate-100 overflow-hidden flex">
                    <div style="width: <?= $wTer ?>%" class="bg-emerald-500 transition-all" title="Terlaksana: <?= $wTer ?>%"></div>
                    <div style="width: <?= $wProg ?>%" class="bg-amber-400 transition-all" title="On Progress: <?= $wProg ?>%"></div>
                    <div style="width: <?= $wTdk ?>%" class="bg-rose-500 transition-all" title="Tidak Terlaksana: <?= $wTdk ?>%"></div>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-4 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Terlaksana: <strong><?= $wTer ?>%</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> On Progress: <strong><?= $wProg ?>%</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Tidak Terlaksana: <strong><?= $wTdk ?>%</strong></span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Rencana: <strong><?= (int)$stats['rencana'] ?></strong></span>
                </div>
            </div>

            <!-- Strip Progres Per Bulan (Jan–Des): Klik bulan langsung filter Dashboard -->
            <div class="pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Progress Terlaksana Per Bulan (Klik Bulan untuk Filter)</span>
                    <span class="text-[11px] text-slate-400">Tahun <?= $tahun ?></span>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-12 gap-2">
                    <?php for ($m = 1; $m <= 12; $m++):
                        $ms = $monthlySummary[$m] ?? ['total' => 0, 'terlaksana' => 0, 'pct_terlaksana' => 0];
                        $mTot = (int)$ms['total'];
                        $mTer = (int)$ms['terlaksana'];
                        $mPct = (float)$ms['pct_terlaksana'];
                        $isSelM = ($filterBulan === $m);
                        if ($mTot === 0) {
                            $mBoxCls = $isSelM ? 'border-slate-900 bg-slate-100 ring-2 ring-slate-400' : 'border-slate-200 bg-slate-50/70 hover:bg-slate-100';
                            $mPctCls = 'text-slate-400';
                        } elseif ($mPct >= 100) {
                            $mBoxCls = $isSelM ? 'border-emerald-600 bg-emerald-100 ring-2 ring-emerald-500' : 'border-emerald-200 bg-emerald-50 hover:bg-emerald-100';
                            $mPctCls = 'text-emerald-700';
                        } elseif ($mPct > 0) {
                            $mBoxCls = $isSelM ? 'border-amber-500 bg-amber-100 ring-2 ring-amber-400' : 'border-amber-200 bg-amber-50 hover:bg-amber-100';
                            $mPctCls = 'text-amber-700';
                        } else {
                            $mBoxCls = $isSelM ? 'border-rose-500 bg-rose-100 ring-2 ring-rose-400' : 'border-rose-200 bg-rose-50/70 hover:bg-rose-100';
                            $mPctCls = 'text-rose-600';
                        }
                        $mHref = url('kelola-proker?' . http_build_query(array_filter([
                            'tab'          => 'dashboard',
                            'tahun'        => $tahun,
                            'filter_bulan' => $isSelM ? 0 : $m,
                            'pegawai_id'   => $filters['pegawai_id'] ?: null,
                            'unit'         => $filters['unit'] ?: null,
                        ], static fn($v) => $v !== null && $v !== '')));
                    ?>
                        <a href="<?= e($mHref) ?>" class="rounded-xl border p-2 text-center transition-all <?= $mBoxCls ?>"
                           title="<?= e(ProkerModel::bulanIndo($m)) ?> <?= $tahun ?>: <?= $mTer ?>/<?= $mTot ?> Program Terlaksana (<?= number_format($mPct, 0) ?>%)">
                            <div class="text-[11px] font-bold text-slate-600"><?= e(ProkerModel::bulanShort($m)) ?></div>
                            <div class="text-sm font-black mt-0.5 <?= $mPctCls ?>">
                                <?= $mTot > 0 ? (number_format($mPct, ($mPct == floor($mPct) ? 0 : 0)) . '%') : '—' ?>
                            </div>
                            <div class="text-[9px] font-semibold text-slate-500"><?= $mTot > 0 ? "{$mTer}/{$mTot}" : '0 proker' ?></div>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- Ringkasan Per Staff Support System (Sangat membantu Atasan Langsung & Admin) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Rekap Proker Per Staff Support System</h3>
                    <p class="text-xs text-slate-500">Daftar staff yang memiliki Program Kerja pada tahun <?= $tahun ?>.</p>
                </div>
            </div>
            <?php if (empty($staffBreakdown)): ?>
                <div class="p-10 text-center space-y-3">
                    <div class="text-4xl">📋</div>
                    <p class="text-sm font-bold text-slate-700">Belum ada Program Kerja Support System pada tahun <?= $tahun ?>.</p>
                    <p class="text-xs text-slate-500">Klik tombol <strong>Input Program Kerja</strong> untuk menambahkan Proker pertama Anda atau Staff bawahan.</p>
                    <?php if (!empty($scope['can_create'])): ?>
                        <button type="button" onclick="openProkerModal()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            + Input Program Kerja Sekarang
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] font-bold border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Staff Support System</th>
                                <th class="px-4 py-3">Jabatan &amp; Unit</th>
                                <th class="px-4 py-3">Atasan Langsung</th>
                                <th class="px-3 py-3 text-center">Total</th>
                                <th class="px-3 py-3 text-center text-emerald-700">✓ Hijau</th>
                                <th class="px-3 py-3 text-center text-amber-700">◔ Progress</th>
                                <th class="px-3 py-3 text-center text-rose-700">✕ Merah</th>
                                <th class="px-4 py-3">Capaian</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($staffBreakdown as $sb): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-bold text-slate-900">
                                        <?= e($sb['nama']) ?>
                                        <?php if ((int)$sb['pegawai_id'] === (int)($scope['my_pegawai_id'] ?? 0)): ?>
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 text-[10px] font-extrabold">Anda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        <div class="font-semibold text-slate-800"><?= e($sb['jabatan']) ?></div>
                                        <div class="text-[11px] text-slate-400"><?= e($sb['unit']) ?></div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600"><?= e($sb['atasan_nama']) ?></td>
                                    <td class="px-3 py-3 text-center font-extrabold text-slate-800"><?= (int)$sb['total'] ?></td>
                                    <td class="px-3 py-3 text-center font-extrabold text-emerald-700"><?= (int)$sb['terlaksana'] ?></td>
                                    <td class="px-3 py-3 text-center font-extrabold text-amber-600"><?= (int)$sb['on_progress'] ?></td>
                                    <td class="px-3 py-3 text-center font-extrabold text-rose-600"><?= (int)$sb['tidak_terlaksana'] ?></td>
                                    <td class="px-4 py-3 min-w-[130px]">
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                                <div class="h-full bg-emerald-500 rounded-full" style="width: <?= min(100, (float)$sb['pct_terlaksana']) ?>%"></div>
                                            </div>
                                            <span class="font-bold text-slate-700 text-[11px]"><?= number_format((float)$sb['pct_terlaksana'], 0) ?>%</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="<?= e(url("kelola-proker?tab=matrix&mode_matrix=tanggal&tahun={$tahun}&bulan={$bulan}&pegawai_id=" . (int)$sb['pegawai_id'])) ?>"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px]">
                                            🗓️ Buka Matrix
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- ================================================================ -->
    <!-- TAB 2: MATRIX PROKER INTERAKTIF (PER TANGGAL 1-31 & PER BULAN)   -->
    <!-- ================================================================ -->
    <?php if ($tab === 'matrix'): ?>
        <!-- Filter & Mode Matrix Bar -->
        <form method="GET" action="<?= url('kelola-proker') ?>" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
            <input type="hidden" name="tab" value="matrix">
            <input type="hidden" name="mode_matrix" value="<?= e($modeMatrix) ?>">

            <div class="flex flex-wrap items-end gap-3">
                <!-- Toggle Mode Harian vs Bulanan -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tampilan Matrix</label>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                        <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'mode_matrix' => 'tanggal'])))) ?>"
                           class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all <?= $modeMatrix === 'tanggal' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                            📅 Per Tanggal (1–<?= $daysInMonth ?>)
                        </a>
                        <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'mode_matrix' => 'bulan'])))) ?>"
                           class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all <?= $modeMatrix === 'bulan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
                            🗓️ Per Bulan (Jan–Des)
                        </a>
                    </div>
                </div>

                <?php if ($modeMatrix === 'tanggal'): ?>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Bulan</label>
                        <div class="inline-flex items-center gap-1">
                            <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'tahun' => $prevTahun, 'bulan' => $prevBulan])))) ?>"
                               class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold" title="Bulan Sebelumnya">‹</a>
                            <select name="bulan" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m ?>" <?= $bulan === $m ? 'selected' : '' ?>><?= e(ProkerModel::bulanIndo($m)) ?></option>
                                <?php endfor; ?>
                            </select>
                            <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'tahun' => $nextTahun, 'bulan' => $nextBulan])))) ?>"
                               class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold" title="Bulan Berikutnya">›</a>
                        </div>
                    </div>
                <?php endif; ?>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tahun</label>
                    <select name="tahun" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white">
                        <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <?php if ($scope['is_full_admin'] || $scope['is_atasan']): ?>
                    <div class="min-w-[190px]">
                        <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Staff / PIC</label>
                        <select name="pegawai_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                            <option value="0">— Semua Tim —</option>
                            <?php foreach ($selectablePegawai as $sp): ?>
                                <option value="<?= (int)$sp['id'] ?>" <?= (int)$filters['pegawai_id'] === (int)$sp['id'] ? 'selected' : '' ?>>
                                    <?= e($sp['nama_tampil']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="flex-1 min-w-[180px]">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Program</label>
                    <div class="flex gap-1.5">
                        <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Cari nama program / kegiatan..."
                               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shrink-0">Cari</button>
                    </div>
                </div>
            </div>

            <!-- Legend Bar -->
            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-bold text-slate-500 uppercase text-[11px]">Keterangan Matrix:</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 font-bold text-emerald-800">
                        <span class="w-5 h-5 rounded-md bg-emerald-500 text-white inline-flex items-center justify-center text-xs font-black">✓</span>
                        Terlaksana
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 font-bold text-amber-800">
                        <span class="w-5 h-5 rounded-md bg-amber-400 text-amber-950 inline-flex items-center justify-center text-xs font-black">◔</span>
                        On Progress
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 font-bold text-rose-800">
                        <span class="w-5 h-5 rounded-md bg-rose-500 text-white inline-flex items-center justify-center text-xs font-black">✕</span>
                        Tidak Terlaksana
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 font-semibold text-indigo-700">
                        <span class="w-5 h-5 rounded-md border border-dashed border-indigo-400 bg-indigo-100 inline-flex items-center justify-center text-[10px]">•</span>
                        Jadwal Rencana
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <?php if ($modeMatrix === 'tanggal'): ?>
                        <a href="<?= e(url('kelola-proker?' . http_build_query(array_merge($queryBase, ['tab' => 'matrix', 'mode_matrix' => 'tanggal', 'scope_bulan' => $scopeBulan ? 0 : 1])))) ?>"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-[11px] font-bold transition-all <?= $scopeBulan ? 'bg-emerald-600 text-white border-emerald-700 shadow-sm' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' ?>">
                            <?= $scopeBulan ? '✓ Menampilkan Khusus Proker ' . e(ProkerModel::bulanIndo($bulan)) : '🎯 Filter Khusus Proker ' . e(ProkerModel::bulanIndo($bulan)) ?>
                        </a>
                    <?php endif; ?>
                    <span class="text-[11px] text-slate-500 italic">
                        💡 Klik sel tanggal/bulan untuk ubah status &amp; catatan.
                    </span>
                </div>
            </div>
        </form>

        <!-- Live Progress Banner Realisasi Matrix (Update otomatis saat sel diklik!) -->
        <?php
        $mxPct   = (float)($stats['pct_terlaksana'] ?? 0);
        $mxTot   = (int)($stats['total_program'] ?? 0);
        $mxTer   = (int)($stats['terlaksana'] ?? 0);
        $mxProg  = (int)($stats['on_progress'] ?? 0);
        $mxTdk   = (int)($stats['tidak_terlaksana'] ?? 0);
        $mxDenom = max(1, $mxTot);
        $mxWTer  = round(($mxTer / $mxDenom) * 100, 1);
        $mxWProg = round(($mxProg / $mxDenom) * 100, 1);
        $mxWTdk  = round(($mxTdk / $mxDenom) * 100, 1);
        ?>
        <div class="bg-white rounded-2xl border border-emerald-200/90 p-4 shadow-sm" id="liveMatrixProgressBox">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-extrabold text-slate-800 uppercase tracking-wide">
                        📈 Progress Terlaksana — <?= e($periodeLabel) ?>
                    </span>
                    <span id="liveMatrixPctBadge"
                          class="px-3 py-0.5 rounded-full text-xs font-black <?= $mxPct >= 100 && $mxTot > 0 ? 'bg-emerald-600 text-white' : ($mxPct >= 50 ? 'bg-amber-400 text-amber-950' : 'bg-slate-200 text-slate-800') ?>">
                        <?= number_format($mxPct, ($mxPct == floor($mxPct) ? 0 : 1)) ?>% Terlaksana
                    </span>
                </div>
                <div class="text-xs text-slate-600 font-semibold" id="liveMatrixSummaryText">
                    <strong class="text-emerald-700" id="liveCntTer"><?= $mxTer ?></strong> / <strong id="liveCntTot"><?= $mxTot ?></strong> Program Terlaksana
                    • <span class="text-amber-700"><strong id="liveCntProg"><?= $mxProg ?></strong> On Progress</span>
                    • <span class="text-rose-700"><strong id="liveCntTdk"><?= $mxTdk ?></strong> Tidak Terlaksana</span>
                </div>
            </div>
            <div class="w-full h-3.5 rounded-full bg-slate-100 overflow-hidden flex">
                <div id="liveBarTer" style="width: <?= $mxWTer ?>%" class="bg-emerald-500 transition-all duration-300"></div>
                <div id="liveBarProg" style="width: <?= $mxWProg ?>%" class="bg-amber-400 transition-all duration-300"></div>
                <div id="liveBarTdk" style="width: <?= $mxWTdk ?>%" class="bg-rose-500 transition-all duration-300"></div>
            </div>
        </div>

        <!-- Matrix Grid -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <?php if (empty($programs)): ?>
                <div class="p-12 text-center space-y-3">
                    <div class="text-4xl">🗓️</div>
                    <h3 class="text-base font-extrabold text-slate-800">Belum Ada Program Kerja di Matrix Tahun <?= $tahun ?></h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Tambahkan Program Kerja terlebih dahulu. Setelah dibuat, setiap jadwal tanggal &amp; bulan langsung muncul di Matrix interaktif ini.
                    </p>
                    <?php if (!empty($scope['can_create'])): ?>
                        <button type="button" onclick="openProkerModal()" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                            + Input Program Kerja Baru
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="proker-matrix-wrap">
                    <table class="proker-matrix-table text-xs">
                        <thead>
                            <tr class="bg-slate-800 text-white">
                                <th class="proker-sticky-head bg-slate-800 text-left px-4 py-3 min-w-[270px] max-w-[320px]">
                                    <div class="text-[11px] font-extrabold uppercase tracking-wider">Program Kerja &amp; PIC</div>
                                    <div class="text-[10px] text-slate-300 font-normal">
                                        <?= $modeMatrix === 'tanggal' ? ('Matrix Harian • ' . e(ProkerModel::bulanIndo($bulan)) . ' ' . $tahun) : ('Matrix Bulanan • Tahun ' . $tahun) ?>
                                    </div>
                                </th>
                                <?php if ($modeMatrix === 'tanggal'): ?>
                                    <?php for ($d = 1; $d <= $daysInMonth; $d++):
                                        $dtStr   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                                        $ts      = strtotime($dtStr);
                                        $dayEng  = date('D', $ts);
                                        $dayId   = $hariShortMap[$dayEng] ?? '';
                                        $isSun   = ($dayEng === 'Sun');
                                        $isToday = ($dtStr === $todayStr);
                                        $thBg    = $isToday ? 'bg-sky-600 text-white' : ($isSun ? 'bg-rose-900/80 text-rose-100' : 'bg-slate-800 text-slate-100');
                                    ?>
                                        <th class="px-1 py-2 text-center min-w-[38px] <?= $thBg ?>" title="<?= e(ProkerModel::formatTanggalIndo($dtStr)) ?>">
                                            <div class="text-[11px] font-extrabold leading-tight"><?= $d ?></div>
                                            <div class="text-[9px] font-semibold opacity-80"><?= $dayId ?></div>
                                        </th>
                                    <?php endfor; ?>
                                <?php else: ?>
                                    <?php for ($m = 1; $m <= 12; $m++):
                                        $isCurMonth = ($tahun === (int)date('Y') && $m === (int)date('n'));
                                    ?>
                                        <th class="px-2 py-2.5 text-center min-w-[64px] <?= $isCurMonth ? 'bg-sky-600 text-white' : 'bg-slate-800 text-slate-100' ?>">
                                            <div class="text-xs font-extrabold"><?= e(ProkerModel::bulanShort($m)) ?></div>
                                            <div class="text-[9px] opacity-75"><?= $tahun ?></div>
                                        </th>
                                    <?php endfor; ?>
                                <?php endif; ?>
                                <th class="px-3 py-2.5 text-center bg-slate-900 text-slate-100 min-w-[115px]">
                                    <div class="text-[10px] font-extrabold uppercase">Progress</div>
                                    <div class="text-[9px] text-slate-300">% • ✓/◔/✕</div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($programs as $idx => $pr):
                                $pid       = (int)$pr['id'];
                                $progSt    = (string)($pr['status_program'] ?? 'rencana');
                                $bulanEval = $pr['bulan_eval'] ?? ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $bulan);
                                $rowEffSt  = ($modeMatrix === 'tanggal') ? (string)($bulanEval['status'] ?? 'rencana') : $progSt;
                                $rowPctVal = ($modeMatrix === 'tanggal') ? (float)($bulanEval['pct'] ?? 0) : (float)($pr['tahun_pct'] ?? 0);
                                $rowRelBulan = !empty($bulanEval['relevant']);
                                $stInfo    = $statusMeta[$rowEffSt] ?? $statusMeta['rencana'];
                                $mulaiTs   = strtotime((string)$pr['tanggal_mulai']);
                                $selesaiTs = strtotime((string)$pr['tanggal_selesai']);
                                $mulaiYm   = (int)date('Ym', $mulaiTs);
                                $selesaiYm = (int)date('Ym', $selesaiTs);
                                $canEditRow = !empty($scope['can_update']) && ProkerModel::canViewerManageProgram($scope, $pr);

                                $rowTer = 0; $rowProg = 0; $rowTdk = 0;
                            ?>
                                <tr class="hover:bg-slate-50/70"
                                    data-program-row="<?= $pid ?>"
                                    data-relevant-bulan="<?= $rowRelBulan ? '1' : '0' ?>"
                                    data-in-schedule="<?= !empty($bulanEval['in_schedule']) ? '1' : '0' ?>"
                                    data-prog-status="<?= e($progSt) ?>"
                                    data-eff-status="<?= e($rowEffSt) ?>">
                                    <td class="proker-sticky-left px-3.5 py-2.5 align-top">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="font-extrabold text-slate-900 leading-snug">
                                                    <span class="text-slate-400 mr-1"><?= $idx + 1 ?>.</span><?= e($pr['nama_program']) ?>
                                                </div>
                                                <?php if (!empty($pr['kegiatan'])): ?>
                                                    <div class="text-[11px] text-slate-500 line-clamp-1 mt-0.5" title="<?= e($pr['kegiatan']) ?>">
                                                        <?= e($pr['kegiatan']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($canEditRow): ?>
                                                <button type="button"
                                                        onclick='openProkerModal(<?= json_encode([
                                                            'id' => $pid,
                                                            'pegawai_id' => (int)$pr['pegawai_id'],
                                                            'unit' => $pr['unit'],
                                                            'bidang' => $pr['bidang'] ?? '',
                                                            'nama_program' => $pr['nama_program'],
                                                            'kegiatan' => $pr['kegiatan'] ?? '',
                                                            'indikator' => $pr['indikator'] ?? '',
                                                            'anggaran' => (float)$pr['anggaran'],
                                                            'tanggal_mulai' => $pr['tanggal_mulai'],
                                                            'tanggal_selesai' => $pr['tanggal_selesai'],
                                                            'status_program' => $progSt,
                                                            'catatan' => $pr['catatan'] ?? '',
                                                        ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'
                                                        class="p-1 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 shrink-0" title="Edit Program Kerja">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold" title="PIC Support System">
                                                👤 <?= e($pr['peg_nama_tampil']) ?>
                                            </span>
                                            <span class="px-1.5 py-0.5 rounded font-semibold <?= ($pr['input_role'] ?? 'staff') === 'atasan' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' ?>">
                                                <?= ($pr['input_role'] ?? 'staff') === 'atasan' ? 'Input Atasan' : (($pr['input_role'] ?? 'staff') === 'admin' ? 'Input Admin' : 'Input Staff') ?>
                                            </span>
                                            <span data-prog-status-badge="<?= $pid ?>"
                                                  class="px-1.5 py-0.5 rounded border font-extrabold <?= $stInfo['pill'] ?>">
                                                <?= e($stInfo['label']) ?>
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[10px] text-slate-400">
                                            🗓️ <?= e(ProkerModel::formatTanggalIndo($pr['tanggal_mulai'])) ?> – <?= e(ProkerModel::formatTanggalIndo($pr['tanggal_selesai'])) ?>
                                        </div>
                                    </td>

                                    <?php if ($modeMatrix === 'tanggal'): ?>
                                        <?php for ($d = 1; $d <= $daysInMonth; $d++):
                                            $dtStr   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                                            $curTs   = strtotime($dtStr);
                                            $isSun   = (date('D', $curTs) === 'Sun');
                                            $isToday = ($dtStr === $todayStr);
                                            $inSched = ($curTs >= $mulaiTs && $curTs <= $selesaiTs);
                                            $cell    = $pr['daily_matrix'][$dtStr] ?? null;
                                            $cStatus = $cell['status'] ?? '';
                                            $cNote   = trim((string)($cell['catatan'] ?? ''));

                                            if ($cStatus === 'terlaksana') $rowTer++;
                                            elseif ($cStatus === 'on_progress') $rowProg++;
                                            elseif ($cStatus === 'tidak_terlaksana') $rowTdk++;

                                            $btnCls = $cStatus !== '' && isset($statusMeta[$cStatus])
                                                ? $statusMeta[$cStatus]['cell']
                                                : ($inSched ? 'matrix-cell-scheduled' : 'matrix-cell-empty');
                                            $btnSym = $cStatus !== '' && isset($statusMeta[$cStatus])
                                                ? $statusMeta[$cStatus]['short']
                                                : ($inSched ? '•' : '');
                                            $tdBg = $isToday ? 'bg-sky-50/70' : ($isSun ? 'bg-rose-50/40' : '');
                                            $tip  = ProkerModel::formatTanggalIndo($dtStr)
                                                . ($cStatus !== '' ? (' • ' . ($statusMeta[$cStatus]['label'] ?? $cStatus)) : ($inSched ? ' • Sesuai Jadwal' : ' • Kosong'))
                                                . ($cNote !== '' ? (' | Catatan: ' . $cNote) : '');
                                        ?>
                                            <td class="p-1 text-center align-middle <?= $tdBg ?>">
                                                <button type="button"
                                                        class="matrix-cell-btn <?= $btnCls ?>"
                                                        title="<?= e($tip) ?>"
                                                        data-cell-btn="1"
                                                        data-program-id="<?= $pid ?>"
                                                        data-program-name="<?= e($pr['nama_program']) ?>"
                                                        data-mode="tanggal"
                                                        data-tanggal="<?= $dtStr ?>"
                                                        data-label="<?= e(ProkerModel::formatTanggalIndo($dtStr)) ?>"
                                                        data-scheduled="<?= $inSched ? '1' : '0' ?>"
                                                        data-status="<?= e($cStatus) ?>"
                                                        data-display-status="<?= e($cStatus) ?>"
                                                        data-catatan="<?= e($cNote) ?>"
                                                        <?= $canEditRow ? 'onclick="openMatrixPicker(this, event)"' : 'disabled' ?>>
                                                    <span class="cell-sym"><?= $btnSym ?></span>
                                                    <?php if ($cNote !== ''): ?>
                                                        <span class="matrix-note-dot" title="<?= e($cNote) ?>"></span>
                                                    <?php endif; ?>
                                                </button>
                                            </td>
                                        <?php endfor; ?>
                                    <?php else: ?>
                                        <?php for ($m = 1; $m <= 12; $m++):
                                            $ymInt   = (int)sprintf('%04d%02d', $tahun, $m);
                                            $inSched = ($ymInt >= $mulaiYm && $ymInt <= $selesaiYm);
                                            $dtKey   = sprintf('%04d-%02d-01', $tahun, $m);
                                            $cell    = $pr['monthly_matrix'][$m] ?? null;
                                            $rollup  = $pr['month_rollup'][$m] ?? null;
                                            $cStatus = $cell['status'] ?? '';
                                            $cNote   = trim((string)($cell['catatan'] ?? ''));

                                            $displayStatus = $cStatus;
                                            $rollupBadge = '';
                                            if ($displayStatus === '' && $rollup) {
                                                if ($rollup['on_progress'] > 0) $displayStatus = 'on_progress';
                                                elseif ($rollup['terlaksana'] > 0 && $rollup['tidak_terlaksana'] === 0) $displayStatus = 'terlaksana';
                                                elseif ($rollup['terlaksana'] > 0 && $rollup['tidak_terlaksana'] > 0) $displayStatus = 'on_progress';
                                                elseif ($rollup['tidak_terlaksana'] > 0) $displayStatus = 'tidak_terlaksana';
                                                $totDaily = $rollup['terlaksana'] + $rollup['on_progress'] + $rollup['tidak_terlaksana'];
                                                if ($totDaily > 0) {
                                                    $rollupBadge = $totDaily . 'hr';
                                                }
                                            }

                                            if ($displayStatus === 'terlaksana') $rowTer++;
                                            elseif ($displayStatus === 'on_progress') $rowProg++;
                                            elseif ($displayStatus === 'tidak_terlaksana') $rowTdk++;

                                            $btnCls = $displayStatus !== '' && isset($statusMeta[$displayStatus])
                                                ? $statusMeta[$displayStatus]['cell']
                                                : ($inSched ? 'matrix-cell-scheduled' : 'matrix-cell-empty');
                                            $btnSym = $displayStatus !== '' && isset($statusMeta[$displayStatus])
                                                ? $statusMeta[$displayStatus]['short']
                                                : ($inSched ? '•' : '');
                                            $mLabel = ProkerModel::bulanIndo($m) . ' ' . $tahun;
                                            $tip = $mLabel
                                                . ($displayStatus !== '' ? (' • ' . ($statusMeta[$displayStatus]['label'] ?? $displayStatus)) : ($inSched ? ' • Terjadwal' : ' • Kosong'))
                                                . ($rollupBadge !== '' ? " (rekap {$rollupBadge} harian)" : '')
                                                . ($cNote !== '' ? (' | Catatan: ' . $cNote) : '');
                                        ?>
                                            <td class="p-1.5 text-center align-middle <?= ($tahun === (int)date('Y') && $m === (int)date('n')) ? 'bg-sky-50/70' : '' ?>">
                                                <button type="button"
                                                        class="matrix-cell-btn matrix-cell-month <?= $btnCls ?>"
                                                        title="<?= e($tip) ?>"
                                                        data-cell-btn="1"
                                                        data-program-id="<?= $pid ?>"
                                                        data-program-name="<?= e($pr['nama_program']) ?>"
                                                        data-mode="bulan"
                                                        data-tanggal="<?= $dtKey ?>"
                                                        data-label="<?= e($mLabel) ?>"
                                                        data-scheduled="<?= $inSched ? '1' : '0' ?>"
                                                        data-status="<?= e($cStatus) ?>"
                                                        data-display-status="<?= e($displayStatus) ?>"
                                                        data-catatan="<?= e($cNote) ?>"
                                                        <?= $canEditRow ? 'onclick="openMatrixPicker(this, event)"' : 'disabled' ?>>
                                                    <span class="cell-sym"><?= $btnSym ?></span>
                                                    <?php if ($rollupBadge !== '' && $cStatus === ''): ?>
                                                        <span class="ml-0.5 text-[9px] font-bold opacity-90"><?= e($rollupBadge) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($cNote !== ''): ?>
                                                        <span class="matrix-note-dot" title="<?= e($cNote) ?>"></span>
                                                    <?php endif; ?>
                                                </button>
                                            </td>
                                        <?php endfor; ?>
                                    <?php endif; ?>

                                    <td class="px-2.5 py-2 text-center align-middle bg-slate-50/80" data-row-summary="<?= $pid ?>">
                                        <?php
                                        $rpCls = $rowPctVal >= 100
                                            ? 'bg-emerald-600 text-white'
                                            : ($rowPctVal > 0 ? 'bg-amber-400 text-amber-950' : 'bg-slate-200 text-slate-700');
                                        ?>
                                        <div class="mb-1">
                                            <span data-row-pct="<?= $pid ?>" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black <?= $rpCls ?>">
                                                <?= number_format($rowPctVal, ($rowPctVal == floor($rowPctVal) ? 0 : 0)) ?>%
                                            </span>
                                        </div>
                                        <div class="inline-flex items-center gap-1 font-extrabold text-[10px]">
                                            <span class="px-1 py-0.5 rounded bg-emerald-100 text-emerald-800" title="Terlaksana" data-cnt-ter><?= $rowTer ?>✓</span>
                                            <span class="px-1 py-0.5 rounded bg-amber-100 text-amber-800" title="On Progress" data-cnt-prog><?= $rowProg ?>◔</span>
                                            <span class="px-1 py-0.5 rounded bg-rose-100 text-rose-800" title="Tidak Terlaksana" data-cnt-tdk><?= $rowTdk ?>✕</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <?php if ($modeMatrix === 'bulan'): ?>
                            <tfoot>
                                <tr class="bg-slate-100 font-extrabold text-[11px]">
                                    <td class="proker-sticky-left bg-slate-100 px-3.5 py-2.5 text-slate-800 uppercase tracking-wide">
                                        📊 Progress % Terlaksana Per Bulan
                                    </td>
                                    <?php for ($m = 1; $m <= 12; $m++):
                                        $ms = $monthlySummary[$m] ?? ['total' => 0, 'terlaksana' => 0, 'pct_terlaksana' => 0];
                                        $mTot = (int)$ms['total'];
                                        $mTer = (int)$ms['terlaksana'];
                                        $mPct = (float)$ms['pct_terlaksana'];
                                        $fCls = $mTot === 0 ? 'text-slate-400' : ($mPct >= 100 ? 'text-emerald-700 bg-emerald-50' : ($mPct > 0 ? 'text-amber-700 bg-amber-50' : 'text-rose-600 bg-rose-50'));
                                    ?>
                                        <td class="px-1 py-2 text-center <?= $fCls ?>" data-month-footer="<?= $m ?>">
                                            <div class="text-xs font-black"><?= $mTot > 0 ? (number_format($mPct, 0) . '%') : '—' ?></div>
                                            <div class="text-[9px] font-semibold opacity-80"><?= $mTot > 0 ? "{$mTer}/{$mTot}" : '' ?></div>
                                        </td>
                                    <?php endfor; ?>
                                    <td class="px-2 py-2 text-center bg-emerald-600 text-white" id="footerTotalPctCell">
                                        <div class="text-xs font-black"><?= number_format($mxPct, 0) ?>%</div>
                                        <div class="text-[9px] opacity-90"><?= $mxTer ?>/<?= $mxTot ?></div>
                                    </td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- ================================================================ -->
    <!-- TAB 3: DAFTAR PROGRAM KERJA                                      -->
    <!-- ================================================================ -->
    <?php if ($tab === 'program'): ?>
        <form method="GET" action="<?= url('kelola-proker') ?>" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3 shadow-sm">
            <input type="hidden" name="tab" value="program">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tahun</label>
                <select name="tahun" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white">
                    <?php for ($y = (int)date('Y') + 1; $y >= (int)date('Y') - 3; $y--): ?>
                        <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Filter Bulan</label>
                <select name="filter_bulan" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-emerald-300 text-xs font-bold bg-emerald-50/40 text-emerald-900">
                    <option value="0" <?= $filterBulan === 0 ? 'selected' : '' ?>>Semua Bulan (<?= $tahun ?>)</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $filterBulan === $m ? 'selected' : '' ?>><?= e(ProkerModel::bulanIndo($m)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <?php if ($scope['is_full_admin'] || $scope['is_atasan']): ?>
                <div class="min-w-[190px]">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Staff / PIC</label>
                    <select name="pegawai_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                        <option value="0">— Semua —</option>
                        <?php foreach ($selectablePegawai as $sp): ?>
                            <option value="<?= (int)$sp['id'] ?>" <?= (int)$filters['pegawai_id'] === (int)$sp['id'] ? 'selected' : '' ?>>
                                <?= e($sp['nama_tampil']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Status</label>
                <select name="status" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                    <option value="">Semua Status</option>
                    <option value="terlaksana" <?= $filters['status'] === 'terlaksana' ? 'selected' : '' ?>>✅ Terlaksana</option>
                    <option value="on_progress" <?= $filters['status'] === 'on_progress' ? 'selected' : '' ?>>🟡 On Progress</option>
                    <option value="tidak_terlaksana" <?= $filters['status'] === 'tidak_terlaksana' ? 'selected' : '' ?>>❌ Tidak Terlaksana</option>
                    <option value="rencana" <?= $filters['status'] === 'rencana' ? 'selected' : '' ?>>• Rencana</option>
                </select>
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Program</label>
                <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Nama program, bidang, kegiatan, nama staff..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Filter</button>
        </form>

        <!-- Ringkasan Progress Periode di Tab Daftar Program -->
        <?php $pPct = (float)($stats['pct_terlaksana'] ?? 0); ?>
        <div class="bg-white rounded-2xl border border-emerald-200 px-5 py-3.5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-extrabold text-slate-800">📈 Progress <?= e($periodeLabel) ?>:</span>
                <span class="px-2.5 py-0.5 rounded-full font-black <?= $pPct >= 100 && (int)$stats['total_program'] > 0 ? 'bg-emerald-600 text-white' : ($pPct >= 50 ? 'bg-amber-400 text-amber-950' : 'bg-slate-200 text-slate-800') ?>">
                    <?= number_format($pPct, ($pPct == floor($pPct) ? 0 : 1)) ?>% Terlaksana
                </span>
                <span class="text-slate-600">
                    (<strong><?= (int)$stats['terlaksana'] ?></strong> dari <strong><?= (int)$stats['total_program'] ?></strong> Program Terlaksana • <?= (int)$stats['on_progress'] ?> On Progress • <?= (int)$stats['tidak_terlaksana'] ?> Tidak Terlaksana)
                </span>
            </div>
            <div class="w-full sm:w-44 h-2.5 bg-slate-100 rounded-full overflow-hidden shrink-0">
                <div class="h-full bg-emerald-500 rounded-full" style="width: <?= min(100, $pPct) ?>%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <?php if (empty($programs)): ?>
                <div class="p-12 text-center space-y-3">
                    <div class="text-4xl">📋</div>
                    <p class="text-sm font-bold text-slate-700">Belum ada daftar Program Kerja.</p>
                    <?php if (!empty($scope['can_create'])): ?>
                        <button type="button" onclick="openProkerModal()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            + Tambah Program Kerja
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] font-bold border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 w-10">No</th>
                                <th class="px-4 py-3">Program Kerja &amp; Kegiatan</th>
                                <th class="px-4 py-3">PIC &amp; Atasan Langsung</th>
                                <th class="px-4 py-3">Jadwal &amp; Anggaran</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($programs as $i => $pr):
                                $pid = (int)$pr['id'];
                                $progSt = (string)($pr['status_program'] ?? 'rencana');
                                $evP = $filterBulan > 0 ? ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $filterBulan) : null;
                                $dispSt = $evP ? (string)$evP['status'] : $progSt;
                                $dispPct = $evP ? (float)$evP['pct'] : (float)($pr['tahun_pct'] ?? 0);
                                $stInfo = $statusMeta[$dispSt] ?? $statusMeta['rencana'];
                                $canManage = ProkerModel::canViewerManageProgram($scope, $pr);
                                $bc = $evP ? ($evP['counts'] ?? ['terlaksana' => 0, 'on_progress' => 0, 'tidak_terlaksana' => 0]) : ($pr['bulan_counts'] ?? ['terlaksana' => 0, 'on_progress' => 0, 'tidak_terlaksana' => 0]);
                            ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3.5 text-slate-400 font-bold"><?= $i + 1 ?></td>
                                    <td class="px-4 py-3.5 max-w-[360px]">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <?php if (!empty($pr['bidang'])): ?>
                                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= e($pr['bidang']) ?></span>
                                            <?php endif; ?>
                                            <span class="font-extrabold text-slate-900 text-[13px]"><?= e($pr['nama_program']) ?></span>
                                        </div>
                                        <?php if (!empty($pr['kegiatan'])): ?>
                                            <p class="text-[11px] text-slate-600 mt-1 leading-relaxed"><?= nl2br(e($pr['kegiatan'])) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($pr['indikator'])): ?>
                                            <div class="text-[11px] text-emerald-700 mt-1 font-medium">🎯 Target: <?= e($pr['indikator']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-slate-900"><?= e($pr['peg_nama_tampil']) ?></div>
                                        <div class="text-[11px] text-slate-500"><?= e($pr['jabatan'] ?: 'Support System') ?> • <?= e($pr['unit']) ?></div>
                                        <div class="mt-1 text-[10px] text-slate-500">
                                            Atasan: <strong class="text-slate-700"><?= e($pr['atasan_nama_tampil']) ?></strong>
                                        </div>
                                        <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold <?= ($pr['input_role'] ?? 'staff') === 'atasan' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' ?>">
                                            Diinput oleh <?= e($pr['input_by_nama'] ?: '-') ?> (<?= ucfirst((string)($pr['input_role'] ?? 'staff')) ?>)
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="font-bold text-slate-800">
                                            <?= e(ProkerModel::formatTanggalIndo($pr['tanggal_mulai'])) ?>
                                            <span class="text-slate-400">s.d.</span>
                                            <?= e(ProkerModel::formatTanggalIndo($pr['tanggal_selesai'])) ?>
                                        </div>
                                        <?php if ((float)$pr['anggaran'] > 0): ?>
                                            <div class="text-[11px] text-slate-600 font-mono mt-0.5">
                                                Rp <?= number_format((float)$pr['anggaran'], 0, ',', '.') ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="mt-1.5 inline-flex items-center gap-1 text-[10px] font-extrabold">
                                            <span class="text-slate-400 font-semibold">Matrix <?= e(ProkerModel::bulanShort($bulan)) ?>:</span>
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700"><?= (int)$bc['terlaksana'] ?>✓</span>
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700"><?= (int)$bc['on_progress'] ?>◔</span>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700"><?= (int)$bc['tidak_terlaksana'] ?>✕</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-[11px] font-extrabold <?= $stInfo['pill'] ?>">
                                            <?= $stInfo['short'] ?> <?= e($stInfo['label']) ?>
                                        </span>
                                        <div class="mt-1.5 flex items-center justify-center gap-1.5">
                                            <div class="w-16 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                <div class="h-full <?= $dispPct >= 100 ? 'bg-emerald-500' : ($dispPct > 0 ? 'bg-amber-400' : 'bg-slate-300') ?>" style="width: <?= min(100, $dispPct) ?>%"></div>
                                            </div>
                                            <span class="text-[10px] font-extrabold text-slate-700"><?= number_format($dispPct, 0) ?>%</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="<?= e(url("kelola-proker?tab=matrix&mode_matrix=tanggal&tahun={$tahun}&bulan=" . (int)date('n', strtotime((string)$pr['tanggal_mulai'])) . "&pegawai_id=" . (int)$pr['pegawai_id'])) ?>"
                                               class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px]">
                                                🗓️ Matrix
                                            </a>
                                            <?php if ($canManage && !empty($scope['can_update'])): ?>
                                                <button type="button"
                                                        onclick='openProkerModal(<?= json_encode([
                                                            'id' => $pid,
                                                            'pegawai_id' => (int)$pr['pegawai_id'],
                                                            'unit' => $pr['unit'],
                                                            'bidang' => $pr['bidang'] ?? '',
                                                            'nama_program' => $pr['nama_program'],
                                                            'kegiatan' => $pr['kegiatan'] ?? '',
                                                            'indikator' => $pr['indikator'] ?? '',
                                                            'anggaran' => (float)$pr['anggaran'],
                                                            'tanggal_mulai' => $pr['tanggal_mulai'],
                                                            'tanggal_selesai' => $pr['tanggal_selesai'],
                                                            'status_program' => $progSt,
                                                            'catatan' => $pr['catatan'] ?? '',
                                                        ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'
                                                        class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[11px]">
                                                    Edit
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canManage && !empty($scope['can_delete'])): ?>
                                                <form method="POST" action="<?= url('kelola-proker/program/delete') ?>" class="inline"
                                                      onsubmit="return confirm('Hapus Program Kerja ini beserta seluruh riwayat Matrix-nya?');">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="id" value="<?= $pid ?>">
                                                    <input type="hidden" name="tab" value="program">
                                                    <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                                    <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px]">
                                                        Hapus
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- ====================================================================== -->
<!-- FLOATING POPOVER PILIH STATUS SEL MATRIX (AJAX TANPA RELOAD)           -->
<!-- ====================================================================== -->
<div id="matrixPicker" class="hidden fixed z-[90] w-[285px] bg-white rounded-2xl shadow-2xl border border-slate-200 p-3.5 space-y-2.5">
    <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2">
        <div class="min-w-0">
            <div id="mpTitle" class="text-xs font-extrabold text-slate-900 truncate">Program</div>
            <div id="mpDate" class="text-[11px] font-semibold text-emerald-700">Tanggal</div>
        </div>
        <button type="button" onclick="closeMatrixPicker()" class="text-slate-400 hover:text-slate-700 p-0.5 rounded-lg">✕</button>
    </div>
    <div>
        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Catatan Progres / Kendala (Opsional)</label>
        <input type="text" id="mpCatatan" placeholder="Contoh: Selesai 100% / Menunggu vendor..."
               class="w-full px-2.5 py-1.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
    </div>
    <div class="grid grid-cols-1 gap-1.5">
        <button type="button" onclick="submitMatrixStatus('terlaksana')"
                class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold transition-all">
            <span>✓ Terlaksana (Hijau)</span>
            <span class="text-[10px] opacity-90">Selesai</span>
        </button>
        <button type="button" onclick="submitMatrixStatus('on_progress')"
                class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-amber-950 text-xs font-extrabold transition-all">
            <span>◔ On Progress (Kuning)</span>
            <span class="text-[10px] opacity-90">Berjalan</span>
        </button>
        <button type="button" onclick="submitMatrixStatus('tidak_terlaksana')"
                class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-rose-500 hover:bg-rose-600 text-white text-xs font-extrabold transition-all">
            <span>✕ Tidak Terlaksana (Merah)</span>
            <span class="text-[10px] opacity-90">Batal/Tertunda</span>
        </button>
        <button type="button" onclick="submitMatrixStatus('kosong')"
                class="w-full flex items-center justify-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-bold transition-all">
            ⬜ Hapus Status Sel
        </button>
    </div>
</div>

<!-- Toast Feedback Matrix -->
<div id="matrixToast" class="hidden fixed bottom-5 right-5 z-[95] px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shadow-xl"></div>

<!-- ====================================================================== -->
<!-- MODAL TAMBAH / EDIT PROGRAM KERJA SUPPORT SYSTEM                       -->
<!-- ====================================================================== -->
<div id="prokerModal" class="hidden fixed inset-0 z-[80] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
            <div>
                <h3 id="pmHeading" class="text-base font-extrabold text-slate-900">📋 Input Program Kerja Support System</h3>
                <p class="text-xs text-slate-500">Program kerja otomatis tersinkron ke Matrix &amp; Atasan Langsung.</p>
            </div>
            <button type="button" onclick="closeProkerModal()" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-500 font-bold">✕</button>
        </div>

        <form method="POST" action="<?= url('kelola-proker/program/store') ?>" class="p-6 space-y-4">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="pmId" value="0">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="hidden" name="tahun" value="<?= $tahun ?>">
            <input type="hidden" name="bulan" value="<?= $bulan ?>">
            <input type="hidden" name="mode_matrix" value="<?= e($modeMatrix) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">PIC / Staff Support System <span class="text-rose-500">*</span></label>
                    <?php if ($roleMode === 'staff' && !empty($scope['my_pegawai_id'])): ?>
                        <input type="hidden" name="pegawai_id" id="pmPegawaiId" value="<?= (int)$scope['my_pegawai_id'] ?>">
                        <div class="px-3 py-2.5 rounded-xl bg-sky-50 border border-sky-200 text-xs font-bold text-sky-900">
                            <?= e($myInfo['nama_tampil'] ?? (Auth::name() ?: 'Anda')) ?>
                            <div class="text-[10px] text-sky-700 font-normal mt-0.5">
                                Otomatis masuk ke Atasan Langsung: <strong><?= e($myAtasanNama ?: 'Belum diatur di Penugasan') ?></strong>
                            </div>
                        </div>
                    <?php else: ?>
                        <select name="pegawai_id" id="pmPegawaiId" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                            <option value="">— Pilih Pegawai Support System —</option>
                            <?php foreach ($selectablePegawai as $sp):
                                $tag = ((int)$sp['id'] === (int)($scope['my_pegawai_id'] ?? 0)) ? ' [Anda]' : ($roleMode === 'atasan' ? ' [Staff Bawahan]' : '');
                            ?>
                                <option value="<?= (int)$sp['id'] ?>" <?= ((int)$sp['id'] === (int)($scope['my_pegawai_id'] ?? 0)) ? 'selected' : '' ?>>
                                    <?= e($sp['nama_tampil']) ?><?= $tag ?> — <?= e($sp['jabatan_efektif']) ?> (<?= e($sp['unit_efektif']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bidang / Divisi (Opsional)</label>
                    <input type="text" name="bidang" id="pmBidang" placeholder="Contoh: IT, Sarpras, Humas, Keuangan, TU..."
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Program Kerja <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_program" id="pmNamaProgram" required
                       placeholder="Contoh: Pemeliharaan Jaringan WiFi & Server Sekolah"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Uraian Kegiatan / Rencana Aksi</label>
                <textarea name="kegiatan" id="pmKegiatan" rows="2" placeholder="Jelaskan rincian kegiatan pelaksanaan program kerja..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai Jadwal <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_mulai" id="pmTglMulai" required value="<?= date('Y-m-d') ?>"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Selesai Jadwal <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_selesai" id="pmTglSelesai" required value="<?= date('Y-m-t') ?>"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Indikator Capaian / Output</label>
                    <input type="text" name="indikator" id="pmIndikator" placeholder="Contoh: 100% ruangan terkoneksi WiFi stabil"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Estimasi Anggaran (Rp)</label>
                    <input type="text" name="anggaran" id="pmAnggaran" placeholder="0"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Awal Program</label>
                    <select name="status_program" id="pmStatus" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
                        <option value="rencana">• Rencana</option>
                        <option value="on_progress">◔ On Progress (Kuning)</option>
                        <option value="terlaksana">✓ Terlaksana (Hijau)</option>
                        <option value="tidak_terlaksana">✕ Tidak Terlaksana (Merah)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan</label>
                    <input type="text" name="catatan" id="pmCatatan" placeholder="Catatan opsional..."
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeProkerModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm">
                    💾 Simpan Program Kerja
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const PROKER_CSRF = <?= json_encode($csrfToken) ?>;
const PROKER_TOGGLE_URL = <?= json_encode(url('kelola-proker/matrix/toggle')) ?>;
let activeMatrixBtn = null;

function openProkerModal(data) {
    const modal = document.getElementById('prokerModal');
    const isEdit = !!(data && data.id);
    document.getElementById('pmHeading').textContent = isEdit ? '✏️ Edit Program Kerja Support System' : '📋 Input Program Kerja Support System';
    document.getElementById('pmId').value = isEdit ? data.id : 0;
    const pegEl = document.getElementById('pmPegawaiId');
    if (pegEl && isEdit && data.pegawai_id) pegEl.value = data.pegawai_id;
    document.getElementById('pmBidang').value = isEdit ? (data.bidang || '') : '';
    document.getElementById('pmNamaProgram').value = isEdit ? (data.nama_program || '') : '';
    document.getElementById('pmKegiatan').value = isEdit ? (data.kegiatan || '') : '';
    document.getElementById('pmIndikator').value = isEdit ? (data.indikator || '') : '';
    document.getElementById('pmAnggaran').value = isEdit && Number(data.anggaran) > 0 ? Math.round(Number(data.anggaran)).toLocaleString('id-ID') : '';
    document.getElementById('pmTglMulai').value = isEdit ? (data.tanggal_mulai || '') : <?= json_encode(sprintf('%04d-%02d-01', $tahun, $bulan)) ?>;
    document.getElementById('pmTglSelesai').value = isEdit ? (data.tanggal_selesai || '') : <?= json_encode(sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth)) ?>;
    document.getElementById('pmStatus').value = isEdit ? (data.status_program || 'rencana') : 'rencana';
    document.getElementById('pmCatatan').value = isEdit ? (data.catatan || '') : '';
    modal.classList.remove('hidden');
}

function closeProkerModal() {
    document.getElementById('prokerModal').classList.add('hidden');
}

function openMatrixPicker(btn, ev) {
    ev.stopPropagation();
    activeMatrixBtn = btn;
    const picker = document.getElementById('matrixPicker');
    document.getElementById('mpTitle').textContent = btn.dataset.programName || 'Program Kerja';
    document.getElementById('mpDate').textContent = (btn.dataset.mode === 'bulan' ? 'Bulan: ' : 'Tanggal: ') + (btn.dataset.label || btn.dataset.tanggal);
    document.getElementById('mpCatatan').value = btn.dataset.catatan || '';

    picker.classList.remove('hidden');
    const rect = btn.getBoundingClientRect();
    const pw = 285, ph = 295;
    let left = rect.left + (rect.width / 2) - (pw / 2);
    let top  = rect.bottom + 8;
    if (left + pw > window.innerWidth - 12) left = window.innerWidth - pw - 12;
    if (left < 12) left = 12;
    if (top + ph > window.innerHeight - 12) top = Math.max(12, rect.top - ph - 8);
    picker.style.left = left + 'px';
    picker.style.top  = top + 'px';
}

function closeMatrixPicker() {
    document.getElementById('matrixPicker').classList.add('hidden');
    activeMatrixBtn = null;
}

function showMatrixToast(msg, isErr) {
    const t = document.getElementById('matrixToast');
    t.textContent = msg;
    t.className = 'fixed bottom-5 right-5 z-[95] px-4 py-2.5 rounded-xl text-xs font-bold shadow-xl ' + (isErr ? 'bg-rose-600 text-white' : 'bg-slate-900 text-white');
    t.classList.remove('hidden');
    clearTimeout(window._mtTimer);
    window._mtTimer = setTimeout(() => t.classList.add('hidden'), 2400);
}

async function submitMatrixStatus(newStatus) {
    if (!activeMatrixBtn) return;
    const btn = activeMatrixBtn;
    const catatan = document.getElementById('mpCatatan').value.trim();
    const progId  = btn.dataset.programId;
    const mode    = btn.dataset.mode;
    const tanggal = btn.dataset.tanggal;

    closeMatrixPicker();
    btn.style.opacity = '0.5';

    try {
        const fd = new FormData();
        fd.append(<?= json_encode(CSRF_TOKEN_NAME) ?>, PROKER_CSRF);
        fd.append('program_id', progId);
        fd.append('mode_periode', mode);
        fd.append('tanggal', tanggal);
        fd.append('status', newStatus);
        fd.append('catatan', catatan);

        const res = await fetch(PROKER_TOGGLE_URL, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json();
        btn.style.opacity = '1';

        if (!json.success) {
            showMatrixToast(json.message || 'Gagal memperbarui Matrix.', true);
            return;
        }

        const saved = json.status || '';
        btn.dataset.status = saved;
        btn.dataset.displayStatus = saved;
        btn.dataset.catatan = saved ? catatan : '';

        // Update warna & simbol sel
        const baseCls = 'matrix-cell-btn ' + (mode === 'bulan' ? 'matrix-cell-month ' : '');
        const symMap = {
            terlaksana:       { sym: '✓', cls: 'bg-emerald-500 text-white border-emerald-600 shadow-sm', lbl: 'Terlaksana' },
            on_progress:      { sym: '◔', cls: 'bg-amber-400 text-amber-950 border-amber-500 shadow-sm', lbl: 'On Progress' },
            tidak_terlaksana: { sym: '✕', cls: 'bg-rose-500 text-white border-rose-600 shadow-sm',       lbl: 'Tidak Terlaksana' },
        };
        if (saved && symMap[saved]) {
            btn.className = baseCls + symMap[saved].cls;
            btn.innerHTML = '<span class="cell-sym">' + symMap[saved].sym + '</span>'
                + (catatan ? '<span class="matrix-note-dot"></span>' : '');
            btn.title = (btn.dataset.label || tanggal) + ' • ' + symMap[saved].lbl + (catatan ? ' | Catatan: ' + catatan : '');
        } else {
            const isSched = btn.dataset.scheduled === '1';
            btn.className = baseCls + (isSched ? 'matrix-cell-scheduled' : 'matrix-cell-empty');
            btn.innerHTML = '<span class="cell-sym">' + (isSched ? '•' : '') + '</span>';
            btn.title = (btn.dataset.label || tanggal) + (isSched ? ' • Sesuai Jadwal' : ' • Kosong');
        }

        // Update badge status program di kolom kiri
        const badgeEl = document.querySelector('[data-prog-status-badge="' + progId + '"]');
        if (badgeEl && json.program_status) {
            const pMap = {
                terlaksana:       { lbl: 'Terlaksana',       cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' },
                on_progress:      { lbl: 'On Progress',      cls: 'bg-amber-100 text-amber-800 border-amber-200' },
                tidak_terlaksana: { lbl: 'Tidak Terlaksana', cls: 'bg-rose-100 text-rose-800 border-rose-200' },
                rencana:          { lbl: 'Rencana',          cls: 'bg-slate-100 text-slate-700 border-slate-200' },
            };
            const pm = pMap[json.program_status] || pMap.rencana;
            badgeEl.className = 'px-1.5 py-0.5 rounded border font-extrabold ' + pm.cls;
            badgeEl.textContent = pm.lbl;
        }

        // Hitung ulang counter, status efektif baris & persentase baris secara live!
        const rowEl = document.querySelector('tr[data-program-row="' + progId + '"]');
        if (rowEl) {
            let cT = 0, cP = 0, cX = 0;
            rowEl.querySelectorAll('[data-cell-btn="1"]').forEach(b => {
                if (b.dataset.status === 'terlaksana') cT++;
                else if (b.dataset.status === 'on_progress') cP++;
                else if (b.dataset.status === 'tidak_terlaksana') cX++;
            });
            const totCell = cT + cP + cX;
            let rowEff = 'rencana';
            let rowPct = 0;
            if (totCell > 0) {
                if (cP > 0) rowEff = 'on_progress';
                else if (cT > 0 && cX === 0) rowEff = 'terlaksana';
                else if (cT > 0 && cX > 0) rowEff = 'on_progress';
                else if (cX > 0) rowEff = 'tidak_terlaksana';
                rowPct = Math.round((cT / totCell) * 100);
                rowEl.dataset.relevantBulan = '1';
            } else {
                const inSched = rowEl.dataset.inSchedule === '1';
                rowEl.dataset.relevantBulan = inSched ? '1' : '0';
                rowEff = json.program_status || 'rencana';
                rowPct = rowEff === 'terlaksana' ? 100 : (rowEff === 'on_progress' ? 50 : 0);
            }
            rowEl.dataset.effStatus = (mode === 'tanggal') ? rowEff : (json.program_status || rowEff);

            // Update badge status program di kolom kiri agar sinkron dengan periode aktif
            if (badgeEl) {
                const pMap2 = {
                    terlaksana:       { lbl: 'Terlaksana',       cls: 'bg-emerald-100 text-emerald-800 border-emerald-200' },
                    on_progress:      { lbl: 'On Progress',      cls: 'bg-amber-100 text-amber-800 border-amber-200' },
                    tidak_terlaksana: { lbl: 'Tidak Terlaksana', cls: 'bg-rose-100 text-rose-800 border-rose-200' },
                    rencana:          { lbl: 'Rencana',          cls: 'bg-slate-100 text-slate-700 border-slate-200' },
                };
                const pm2 = pMap2[rowEl.dataset.effStatus] || pMap2.rencana;
                badgeEl.className = 'px-1.5 py-0.5 rounded border font-extrabold ' + pm2.cls;
                badgeEl.textContent = pm2.lbl;
            }

            const sBox = rowEl.querySelector('[data-row-summary="' + progId + '"]');
            if (sBox) {
                sBox.querySelector('[data-cnt-ter]').textContent = cT + '✓';
                sBox.querySelector('[data-cnt-prog]').textContent = cP + '◔';
                sBox.querySelector('[data-cnt-tdk]').textContent = cX + '✕';
                const pctBadge = sBox.querySelector('[data-row-pct="' + progId + '"]');
                if (pctBadge) {
                    pctBadge.textContent = rowPct + '%';
                    pctBadge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-black '
                        + (rowPct >= 100 ? 'bg-emerald-600 text-white' : (rowPct > 0 ? 'bg-amber-400 text-amber-950' : 'bg-slate-200 text-slate-700'));
                }
            }
        }

        // Update Banner Progress % Terlaksana Periode di atas tabel Matrix secara REAL-TIME!
        recalcLiveMatrixProgress(mode);

        showMatrixToast(saved ? ('Matrix diperbarui: ' + (symMap[saved]?.lbl || saved)) : 'Status sel dikosongkan.', false);
    } catch (err) {
        btn.style.opacity = '1';
        showMatrixToast('Terjadi kesalahan jaringan saat menyimpan Matrix.', true);
    }
}

function recalcLiveMatrixProgress(mode) {
    const rows = document.querySelectorAll('tr[data-program-row]');
    if (!rows.length) return;
    let tot = 0, ter = 0, prog = 0, tdk = 0;
    rows.forEach(r => {
        if (mode === 'tanggal' && r.dataset.relevantBulan !== '1') return;
        tot++;
        const st = r.dataset.effStatus || 'rencana';
        if (st === 'terlaksana') ter++;
        else if (st === 'on_progress') prog++;
        else if (st === 'tidak_terlaksana') tdk++;
    });
    const denom = Math.max(1, tot);
    const pct = tot > 0 ? Math.round((ter / denom) * 1000) / 10 : 0;
    const pctStr = (pct === Math.floor(pct) ? pct.toFixed(0) : pct.toFixed(1)) + '% Terlaksana';

    const badge = document.getElementById('liveMatrixPctBadge');
    if (badge) {
        badge.textContent = pctStr;
        badge.className = 'px-3 py-0.5 rounded-full text-xs font-black '
            + (pct >= 100 && tot > 0 ? 'bg-emerald-600 text-white' : (pct >= 50 ? 'bg-amber-400 text-amber-950' : 'bg-slate-200 text-slate-800'));
    }
    const setT = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    setT('liveCntTer', ter);
    setT('liveCntTot', tot);
    setT('liveCntProg', prog);
    setT('liveCntTdk', tdk);

    const setW = (id, v) => { const el = document.getElementById(id); if (el) el.style.width = v + '%'; };
    setW('liveBarTer', Math.round((ter / denom) * 1000) / 10);
    setW('liveBarProg', Math.round((prog / denom) * 1000) / 10);
    setW('liveBarTdk', Math.round((tdk / denom) * 1000) / 10);

    // Jika mode Per Bulan, update footer % setiap bulan (1..12) & total kanan bawah
    if (mode === 'bulan') {
        for (let m = 1; m <= 12; m++) {
            const mPad = String(m).padStart(2, '0');
            let mTot = 0, mTer = 0;
            rows.forEach(r => {
                const cell = r.querySelector('[data-cell-btn="1"][data-tanggal$="-' + mPad + '-01"]');
                if (!cell) return;
                const st = cell.dataset.status || cell.dataset.displayStatus || '';
                const sch = cell.dataset.scheduled === '1';
                if (sch || st !== '') {
                    mTot++;
                    if (st === 'terlaksana') mTer++;
                }
            });
            const ftd = document.querySelector('[data-month-footer="' + m + '"]');
            if (ftd) {
                const mp = mTot > 0 ? Math.round((mTer / mTot) * 100) : 0;
                ftd.className = 'px-1 py-2 text-center ' + (mTot === 0 ? 'text-slate-400' : (mp >= 100 ? 'text-emerald-700 bg-emerald-50' : (mp > 0 ? 'text-amber-700 bg-amber-50' : 'text-rose-600 bg-rose-50')));
                ftd.innerHTML = '<div class="text-xs font-black">' + (mTot > 0 ? (mp + '%') : '—') + '</div>'
                    + '<div class="text-[9px] font-semibold opacity-80">' + (mTot > 0 ? (mTer + '/' + mTot) : '') + '</div>';
            }
        }
        const fTot = document.getElementById('footerTotalPctCell');
        if (fTot) {
            fTot.innerHTML = '<div class="text-xs font-black">' + Math.round(pct) + '%</div>'
                + '<div class="text-[9px] opacity-90">' + ter + '/' + tot + '</div>';
        }
    }
}

document.addEventListener('click', function(ev) {
    const picker = document.getElementById('matrixPicker');
    if (picker && !picker.classList.contains('hidden') && !picker.contains(ev.target)) {
        closeMatrixPicker();
    }
});
document.addEventListener('keydown', function(ev) {
    if (ev.key === 'Escape') {
        closeMatrixPicker();
        closeProkerModal();
    }
});

<?php if (!empty($_GET['new']) && !empty($scope['can_create'])): ?>
window.addEventListener('DOMContentLoaded', () => openProkerModal());
<?php endif; ?>
</script>
