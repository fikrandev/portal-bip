<?php
/**
 * View Utama - Modul Data KPI Pegawai (/kelola-kpi)
 * Tab: Dashboard, Data KPI, Data Penilaian KPI, Folder KPI
 */
$tab = $filters['tab'] ?? 'dashboard';
$selFolderId = (int)($filters['folder_id'] ?? 0);
$isFolderListMode = !empty($isDataFolderListMode);
$activeAccepting = $activeFolder ? KpiModel::isFolderAccepting($activeFolder) : false;
$activeStateCode = $activeFolder ? KpiModel::getFolderStateCode($activeFolder) : 'tutup';
$activeClosureReason = $activeFolder ? KpiModel::getFolderClosureReason($activeFolder) : null;
$stats = $dashboard['stats'] ?? [];
$byUnit = $dashboard['by_unit'] ?? [];
$trend = $dashboard['trend'] ?? [];
$canFolder    = !empty($access['can_manage_folder']);
$canSubmit    = !empty($access['can_submit']);
$canNilai     = !empty($access['can_nilai']);
$canApprove   = !empty($access['can_approve']);
$canBroadcast = !empty($access['can_broadcast']);
$isPersonal   = !empty($access['is_personal']);
$personalPid  = (int)($access['personal_pid'] ?? 0);

$collectLinkFull = $selFolderId > 0
    ? KpiModel::buildPublicUrl("/kelola-kpi?tab=data&folder_id={$selFolderId}&submit=1")
    : KpiModel::buildPublicUrl('/kelola-kpi');

$statusBadge = static function (string $st): array {
    return match ($st) {
        'disetujui' => ['✓ Disetujui', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'menunggu'  => ['⏳ Menunggu Review', 'bg-amber-50 text-amber-800 border-amber-200'],
        'ditolak'   => ['✕ Ditolak / Revisi', 'bg-rose-50 text-rose-700 border-rose-200'],
        default     => ['Belum Kumpul', 'bg-slate-100 text-slate-500 border-slate-200'],
    };
};

$predBadge = static function (?string $pr): string {
    return match ($pr) {
        'Sangat Baik' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'Baik'        => 'bg-sky-100 text-sky-800 border-sky-200',
        'Cukup'       => 'bg-amber-100 text-amber-800 border-amber-200',
        'Kurang'      => 'bg-rose-100 text-rose-800 border-rose-200',
        default       => 'bg-slate-100 text-slate-500 border-slate-200',
    };
};
?>

<div class="space-y-6">
    <!-- TOP HEADER & FOLDER BAR -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                        Kepegawaian &amp; Evaluasi Kinerja
                    </span>
                    <?php if ($isPersonal): ?>
                        <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            👤 Mode Akun Personal
                        </span>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            🔔 Terhubung WA &amp; Push Notifikasi
                        </span>
                    <?php endif; ?>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Data KPI Pegawai</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    <?= $isPersonal
                        ? 'Unggah file PDF / link KPI pribadi per periode, pantau status approval, dan lihat perkembangan nilai KPI Anda.'
                        : 'Kelola folder periode KPI, data pengumpulan terfilter unit penugasan, penilaian KPI, broadcast WA/Push, dan verifikasi approval.' ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <?php if ($canFolder): ?>
                    <button type="button" onclick="openFolderModal()" class="px-3.5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                        + Buat Folder KPI
                    </button>
                <?php endif; ?>
                <?php if ($canBroadcast && $activeFolder): ?>
                    <button type="button" onclick="openBroadcastModal()" class="px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                        📢 Kirim Link Sekaligus (WA + Push)
                    </button>
                <?php endif; ?>
                <?php if ($isPersonal && $activeFolder && $activeAccepting):
                    $myRow = $kpiRows[0] ?? null;
                ?>
                    <button type="button" onclick='openSubmitKpiModal(<?= json_encode([
                        "folder_id"         => $selFolderId,
                        "folder_nama"       => $activeFolder["nama_folder"] ?? "",
                        "pegawai_id"        => $personalPid,
                        "nama"              => $myRow["nama"] ?? ($personalPegawai["nama_tampil"] ?? Auth::name()),
                        "jabatan_penugasan" => $myRow["jabatan_penugasan"] ?? ($personalPegawai["jabatan_penugasan"] ?? "-"),
                        "unit_penugasan"    => $myRow["unit_penugasan"] ?? ($personalPegawai["unit_penugasan"] ?? "-"),
                        "nilai_kpi"         => $myRow["nilai_kpi"] ?? null,
                        "file_link"         => $myRow["file_link"] ?? "",
                        "file_pdf_nama"     => $myRow["file_pdf_nama"] ?? "",
                        "catatan_pegawai"   => $myRow["catatan_pegawai"] ?? "",
                        "alasan_penolakan"  => $myRow["alasan_penolakan"] ?? "",
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                            class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-extrabold shadow-md cursor-pointer">
                        📤 <?= ($myRow && $myRow['status'] !== 'belum') ? 'Perbarui / Kirim Ulang KPI' : 'Kumpulkan KPI Sekarang' ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Folder Selector Strip -->
        <?php if (!empty($folders) && !$isFolderListMode): ?>
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <form method="GET" action="<?= url('kelola-kpi') ?>" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <?php if (!empty($filters['unit'])): ?><input type="hidden" name="unit" value="<?= e($filters['unit']) ?>"><?php endif; ?>
                    <span class="font-extrabold text-slate-600">📁 Folder Periode:</span>
                    <select name="folder_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-bold text-slate-900 min-w-[220px]">
                        <?php foreach ($folders as $f):
                            $fSt = $f['state_code'] ?? KpiModel::getFolderStateCode($f);
                            $fTag = $fSt === 'tutup' ? ' [TUTUP]' : ($fSt === 'expired' ? ' [WAKTU HABIS]' : '');
                        ?>
                            <option value="<?= (int)$f['id'] ?>" <?= (int)$f['id'] === $selFolderId ? 'selected' : '' ?>>
                                <?= e($f['nama_folder']) ?> (<?= e($f['unit']) ?>)<?= $fTag ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <?php if ($activeFolder):
                    $activeDeadlinePayload = json_encode([
                        'id'               => (int)$activeFolder['id'],
                        'nama_folder'      => $activeFolder['nama_folder'],
                        'unit'             => $activeFolder['unit'],
                        'status'           => $activeFolder['status'],
                        'batas_tanggal'    => !empty($activeFolder['batas_tanggal']) ? date('Y-m-d\TH:i', strtotime($activeFolder['batas_tanggal'])) : '',
                        'is_accepting'     => $activeAccepting,
                        'is_expired'       => ($activeStateCode === 'expired'),
                        'belum_kumpul'     => (int)($activeFolder['belum_kumpul'] ?? 0),
                        'return_tab'       => $tab,
                        'return_folder_id' => $selFolderId,
                        'suggest_reopen'   => !$activeAccepting,
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <span class="px-2.5 py-1 rounded-full font-bold border <?= $activeAccepting ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($activeStateCode === 'expired' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-600 border-slate-200') ?>">
                            <?= $activeAccepting ? '🟢 Aktif Menerima' : ($activeStateCode === 'expired' ? '⏰ Waktu Habis (Terkunci)' : '🔒 Ditutup') ?>
                        </span>
                        <span class="px-2.5 py-1 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            Unit: <?= e($activeFolder['unit']) ?>
                        </span>
                        <?php if (!empty($activeFolder['batas_tanggal'])): ?>
                            <span class="px-2.5 py-1 rounded-full font-bold border <?= $activeStateCode === 'expired' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>">
                                ⏰ Batas: <?= e(KpiModel::formatTanggalIndo($activeFolder['batas_tanggal'], true)) ?>
                            </span>
                        <?php else: ?>
                            <span class="px-2.5 py-1 rounded-full font-bold bg-slate-50 text-slate-600 border border-slate-200">
                                ⏰ Tanpa Batas Waktu
                            </span>
                        <?php endif; ?>
                        <?php if ($canFolder): ?>
                            <button type="button" onclick='openDeadlineModal(<?= $activeDeadlinePayload ?>)'
                                    class="px-2.5 py-1 rounded-full font-bold cursor-pointer border <?= $activeAccepting ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600 shadow-xs' ?>">
                                <?= $activeAccepting ? '✏️ Ubah Batas Waktu' : '🔓 Buka Link &amp; Atur Batas' ?>
                            </button>
                        <?php endif; ?>
                        <?php if (!$isPersonal): ?>
                            <button type="button" onclick="copyKpiCollectLink()" class="px-2.5 py-1 rounded-full font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 cursor-pointer" title="Salin link pengumpulan langsung untuk pegawai">
                                🔗 Salin Link Kumpul
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php elseif (empty($folders)): ?>
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-3">
                <span><strong>Belum ada Folder KPI.</strong> <?= $canFolder ? 'Klik tombol <strong>+ Buat Folder KPI</strong> (misal: KPI Ganjil 2026) untuk mulai membuka pengumpulan KPI.' : 'Hubungi Admin untuk membuat Folder Periode KPI terlebih dahulu.' ?></span>
                <?php if ($canFolder): ?>
                    <button type="button" onclick="openFolderModal()" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold cursor-pointer">+ Buat Folder Pertama</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($tab === 'dashboard'): ?>
        <!-- ==================== TAB 1: DASHBOARD KPI ==================== -->
        <?php if ($isPersonal):
            $myRow = $kpiRows[0] ?? null;
            $myStats = $personalHistory['stats'] ?? [];
        ?>
            <!-- Personal Status Banner -->
            <?php if ($activeFolder && $myRow):
                [$stLbl, $stCls] = $statusBadge($myRow['status']);
            ?>
                <div class="bg-gradient-to-br from-sky-600 via-primary-700 to-indigo-800 rounded-3xl p-5 sm:p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold">
                            📁 <?= e($activeFolder['nama_folder']) ?> &bull; Unit <?= e($myRow['unit_penugasan']) ?>
                        </span>
                        <h2 class="text-lg sm:text-xl font-black">Status KPI Anda: <?= e($stLbl) ?></h2>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-sky-100">
                            <span>Nilai KPI: <strong class="text-white text-sm"><?= $myRow['nilai_kpi'] !== null ? number_format((float)$myRow['nilai_kpi'], 2) . ' (' . e($myRow['predikat']) . ')' : 'Belum Dinilai' ?></strong></span>
                            <?php if (!empty($myRow['file_pdf'])):
                                $myPdfUrl = ((int)($myRow['submission_id'] ?? 0) > 0) ? url('kelola-kpi/pdf/' . (int)$myRow['submission_id']) : url(ltrim($myRow['file_pdf'], '/'));
                            ?>
                                <a href="<?= e($myPdfUrl) ?>" target="_blank" rel="noopener" data-no-pjax class="underline font-bold text-amber-200">📄 Lihat PDF</a>
                            <?php endif; ?>
                            <?php if (!empty($myRow['file_link'])): ?>
                                <a href="<?= e($myRow['file_link']) ?>" target="_blank" rel="noopener" class="underline font-bold text-emerald-200"><?= stripos((string)$myRow['file_link'], 'canva.com') !== false ? '🎨 Link Canva' : '🔗 Buka Link' ?></a>
                            <?php endif; ?>
                        </div>
                        <?php if ($myRow['status'] === 'ditolak' && !empty($myRow['alasan_penolakan'])): ?>
                            <div class="mt-2 p-3 rounded-2xl bg-rose-500/25 border border-rose-300/50 text-xs text-white">
                                <strong>⚠️ Alasan Penolakan:</strong> <?= e($myRow['alasan_penolakan']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($activeAccepting): ?>
                        <button type="button" onclick='openSubmitKpiModal(<?= json_encode([
                            "folder_id"         => $selFolderId,
                            "folder_nama"       => $activeFolder["nama_folder"] ?? "",
                            "pegawai_id"        => $personalPid,
                            "nama"              => $myRow["nama"],
                            "jabatan_penugasan" => $myRow["jabatan_penugasan"] ?? ($personalPegawai["jabatan_penugasan"] ?? "-"),
                            "unit_penugasan"    => $myRow["unit_penugasan"] ?? ($personalPegawai["unit_penugasan"] ?? "-"),
                            "nilai_kpi"         => $myRow["nilai_kpi"] ?? null,
                            "file_link"         => $myRow["file_link"] ?? "",
                            "file_pdf_nama"     => $myRow["file_pdf_nama"] ?? "",
                            "catatan_pegawai"   => $myRow["catatan_pegawai"] ?? "",
                            "alasan_penolakan"  => $myRow["alasan_penolakan"] ?? "",
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                class="shrink-0 px-5 py-3 rounded-2xl bg-white text-primary-800 hover:bg-sky-50 font-extrabold text-xs shadow-md cursor-pointer">
                            📤 <?= $myRow['status'] === 'ditolak' ? 'Perbaiki & Kirim Ulang' : ($myRow['status'] === 'belum' ? 'Upload File / Link KPI' : 'Update File / Link KPI') ?>
                        </button>
                    <?php else: ?>
                        <div class="shrink-0 px-4 py-2.5 rounded-2xl bg-rose-500/30 border border-rose-200/50 text-xs font-extrabold text-white">
                            <?= $activeStateCode === 'expired' ? '⏰ Waktu Pengisian Habis' : '🔒 Pengumpulan Ditutup' ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Total Periode KPI</div>
                    <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)($myStats['total_periode'] ?? 0) ?></div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Rata-rata Nilai KPI</div>
                    <div class="text-2xl font-black text-sky-700 mt-1"><?= isset($myStats['avg_nilai']) && $myStats['avg_nilai'] !== null ? number_format((float)$myStats['avg_nilai'], 2) : '-' ?></div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Nilai Tertinggi</div>
                    <div class="text-2xl font-black text-emerald-700 mt-1"><?= isset($myStats['best_nilai']) && $myStats['best_nilai'] !== null ? number_format((float)$myStats['best_nilai'], 2) : '-' ?></div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Perkembangan</div>
                    <?php $gr = $myStats['growth'] ?? null; ?>
                    <div class="text-2xl font-black mt-1 <?= $gr === null ? 'text-slate-400' : ($gr >= 0 ? 'text-emerald-600' : 'text-rose-600') ?>">
                        <?= $gr === null ? '-' : (($gr >= 0 ? '+' : '') . number_format((float)$gr, 2)) ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Admin Stat Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-6 gap-3.5">
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Target Pegawai</div>
                    <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)($stats['total_pegawai'] ?? 0) ?></div>
                    <div class="text-[10.5px] text-slate-400 mt-0.5">Sesuai Penugasan Aktif</div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-sky-200 shadow-xs">
                    <div class="text-[11px] font-bold text-sky-600 uppercase">Sudah Kumpul</div>
                    <div class="text-2xl font-black text-sky-700 mt-1"><?= (int)($stats['sudah_kumpul'] ?? 0) ?></div>
                    <div class="text-[10.5px] text-sky-600 font-bold mt-0.5"><?= number_format((float)($stats['pct_kumpul'] ?? 0), 1) ?>% terkumpul</div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-xs">
                    <div class="text-[11px] font-bold text-emerald-600 uppercase">Disetujui</div>
                    <div class="text-2xl font-black text-emerald-700 mt-1"><?= (int)($stats['disetujui'] ?? 0) ?></div>
                    <div class="text-[10.5px] text-slate-400 mt-0.5">Approve Admin</div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-amber-200 shadow-xs">
                    <div class="text-[11px] font-bold text-amber-700 uppercase">Menunggu Review</div>
                    <div class="text-2xl font-black text-amber-700 mt-1"><?= (int)($stats['menunggu'] ?? 0) ?></div>
                    <div class="text-[10.5px] text-amber-700 mt-0.5">Perlu verifikasi</div>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-rose-200 shadow-xs">
                    <div class="text-[11px] font-bold text-rose-600 uppercase">Ditolak / Revisi</div>
                    <div class="text-2xl font-black text-rose-700 mt-1"><?= (int)($stats['ditolak'] ?? 0) ?></div>
                    <div class="text-[10.5px] text-slate-400 mt-0.5">Belum Kumpul: <?= (int)($stats['belum_kumpul'] ?? 0) ?></div>
                </div>
                <div class="bg-gradient-to-br from-primary-700 to-indigo-800 rounded-2xl p-4 text-white shadow-sm">
                    <div class="text-[11px] font-bold text-primary-200 uppercase">Rata-rata Nilai</div>
                    <div class="text-2xl font-black mt-1"><?= !empty($stats['dinilai']) ? number_format((float)$stats['avg_nilai'], 2) : '-' ?></div>
                    <div class="text-[10.5px] text-primary-200 mt-0.5"><?= (int)($stats['dinilai'] ?? 0) ?> pegawai dinilai</div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Charts & Unit Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Grafik Perkembangan Nilai KPI Antar Periode -->
            <div class="<?= $isPersonal ? 'lg:col-span-12' : 'lg:col-span-7' ?> bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">📈 Grafik Perkembangan Nilai KPI</h3>
                        <p class="text-[11px] text-slate-500"><?= $isPersonal ? 'Tren capaian nilai KPI pribadi Anda di setiap periode folder.' : 'Tren rata-rata nilai KPI pegawai lintas folder/periode.' ?></p>
                    </div>
                </div>

                <?php if (empty($trend)): ?>
                    <div class="py-10 text-center text-xs text-slate-400">Belum ada data grafik perkembangan KPI.</div>
                <?php else:
                    $svgW = 620; $svgH = 220; $padL = 40; $padR = 20; $padT = 20; $padB = 46;
                    $plotW = $svgW - $padL - $padR;
                    $plotH = $svgH - $padT - $padB;
                    $nPts = count($trend);
                    $barW = max(24, min(54, ($plotW / max(1, $nPts)) * 0.55));
                ?>
                    <div class="w-full overflow-x-auto">
                        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" class="w-full min-w-[460px] h-56">
                            <?php foreach ([0, 1, 2, 3, 4] as $gy):
                                $yPos = $padT + $plotH - ($gy / 4) * $plotH;
                            ?>
                                <line x1="<?= $padL ?>" y1="<?= $yPos ?>" x2="<?= $svgW - $padR ?>" y2="<?= $yPos ?>" stroke="#e2e8f0" stroke-dasharray="3,3" />
                                <text x="<?= $padL - 8 ?>" y="<?= $yPos + 4 ?>" text-anchor="end" font-size="10" fill="#94a3b8" font-family="monospace"><?= $gy ?>.0</text>
                            <?php endforeach; ?>

                            <?php
                            $linePts = [];
                            foreach ($trend as $i => $pt):
                                $cx = $padL + (($i + 0.5) * ($plotW / max(1, $nPts)));
                                $val = max(0, min(4, (float)$pt['avg_nilai']));
                                $hBar = ($val / 4) * $plotH;
                                $yTop = $padT + $plotH - $hBar;
                                if (!empty($pt['has_nilai'])) {
                                    $linePts[] = round($cx, 1) . ',' . round($yTop, 1);
                                }
                                $lblShort = mb_strimwidth((string)$pt['label'], 0, 16, '…');
                            ?>
                                <rect x="<?= round($cx - $barW / 2, 1) ?>" y="<?= round($yTop, 1) ?>" width="<?= round($barW, 1) ?>" height="<?= round(max(2, $hBar), 1) ?>" rx="7" fill="<?= !empty($pt['has_nilai']) ? '#0284c7' : '#e2e8f0' ?>" opacity="0.85" />
                                <text x="<?= round($cx, 1) ?>" y="<?= round($yTop - 6, 1) ?>" text-anchor="middle" font-size="10.5" font-weight="800" fill="#0f172a"><?= !empty($pt['has_nilai']) ? number_format($val, 2) : '-' ?></text>
                                <text x="<?= round($cx, 1) ?>" y="<?= $svgH - 16 ?>" text-anchor="middle" font-size="10" font-weight="600" fill="#475569"><?= e($lblShort) ?></text>
                            <?php endforeach; ?>

                            <?php if (count($linePts) >= 2): ?>
                                <polyline fill="none" stroke="#059669" stroke-width="2.5" points="<?= implode(' ', $linePts) ?>" />
                                <?php foreach ($linePts as $lp): [$px, $py] = explode(',', $lp); ?>
                                    <circle cx="<?= $px ?>" cy="<?= $py ?>" r="4" fill="#ffffff" stroke="#059669" stroke-width="2.5" />
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$isPersonal): ?>
                <!-- Rekap Per Unit Penugasan + Distribusi Predikat -->
                <div class="lg:col-span-5 space-y-5">
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900">🏢 Progres Pengumpulan per Unit Penugasan</h3>
                        <?php if (empty($byUnit)): ?>
                            <p class="text-xs text-slate-400 py-4 text-center">Belum ada data pegawai penugasan aktif.</p>
                        <?php else: foreach ($byUnit as $u): ?>
                            <div class="space-y-1 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="<?= url('kelola-kpi?tab=data&folder_id=' . $selFolderId . '&unit=' . urlencode($u['unit'])) ?>" class="font-bold text-slate-800 hover:text-primary-600 truncate"><?= e($u['unit']) ?></a>
                                    <span class="font-mono text-[11px] text-slate-600 shrink-0">
                                        <strong><?= $u['kumpul'] ?>/<?= $u['total'] ?></strong> (<?= $u['pct_kumpul'] ?>%) &bull; Avg: <strong><?= $u['avg_nilai'] !== null ? number_format($u['avg_nilai'], 1) : '-' ?></strong>
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-sky-500" style="width: <?= $u['pct_kumpul'] ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>

                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900">⭐ Distribusi Predikat Nilai KPI</h3>
                        <div class="grid grid-cols-2 gap-2.5 text-xs">
                            <?php foreach (['Sangat Baik' => '≥ 3.50', 'Baik' => '3.00 – 3.49', 'Cukup' => '2.00 – 2.99', 'Kurang' => '< 2.00'] as $pName => $rng): ?>
                                <div class="p-3 rounded-2xl border <?= $predBadge($pName) ?>">
                                    <div class="font-extrabold"><?= $pName ?></div>
                                    <div class="flex items-baseline justify-between mt-1">
                                        <span class="text-lg font-black"><?= (int)($stats['predikat'][$pName] ?? 0) ?></span>
                                        <span class="text-[10px] opacity-80"><?= $rng ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isPersonal && !empty($personalHistory['timeline'])): ?>
            <!-- Personal Riwayat Semua Periode -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-slate-900">📜 Riwayat KPI Pribadi Semua Periode</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] text-slate-500 uppercase">
                                <th class="py-2.5 px-3">Folder / Periode</th>
                                <th class="py-2.5 px-3 text-center">Nilai KPI</th>
                                <th class="py-2.5 px-3 text-center">Perkembangan</th>
                                <th class="py-2.5 px-3">File PDF / Link</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach (array_reverse($personalHistory['timeline']) as $tl):
                                [$tlLbl, $tlCls] = $statusBadge($tl['status']);
                            ?>
                                <tr>
                                    <td class="py-2.5 px-3 font-bold text-slate-900"><?= e($tl['nama_folder']) ?> <span class="text-[10px] font-normal text-slate-400">(<?= e($tl['semester']) ?> <?= (int)$tl['tahun'] ?>)</span></td>
                                    <td class="py-2.5 px-3 text-center font-mono font-black text-slate-900">
                                        <?= $tl['nilai_num'] !== null ? number_format($tl['nilai_num'], 2) : '-' ?>
                                        <?php if (!empty($tl['predikat'])): ?>
                                            <span class="block text-[10px] font-bold text-sky-700"><?= e($tl['predikat']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-mono font-bold">
                                        <?php if ($tl['delta'] === null): ?>
                                            <span class="text-slate-400">-</span>
                                        <?php elseif ($tl['delta'] >= 0): ?>
                                            <span class="text-emerald-600">▲ +<?= number_format($tl['delta'], 2) ?></span>
                                        <?php else: ?>
                                            <span class="text-rose-600">▼ <?= number_format($tl['delta'], 2) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-3 space-x-2">
                                        <?php if (!empty($tl['file_pdf_url'])): ?><a href="<?= e($tl['file_pdf_url']) ?>" target="_blank" class="text-rose-700 font-bold hover:underline">📄 PDF</a><?php endif; ?>
                                        <?php if (!empty($tl['file_link'])): ?><a href="<?= e($tl['file_link']) ?>" target="_blank" rel="noopener" class="text-sky-700 font-bold hover:underline">🔗 Link</a><?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $tlCls ?>"><?= e($tlLbl) ?></span>
                                        <?php if ($tl['status'] === 'ditolak' && !empty($tl['alasan_penolakan'])): ?>
                                            <div class="text-[10px] text-rose-600 mt-0.5"><?= e($tl['alasan_penolakan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'data' && $isFolderListMode): ?>
        <!-- ==================== TAB 2A: DAFTAR FOLDER KPI (AKTIF MENERIMA & KELOLA BATAS WAKTU) ==================== -->
        <?php
        $sortedFolders = $folders;
        usort($sortedFolders, static function ($a, $b) {
            $accA = !empty($a['is_accepting']) ? 1 : 0;
            $accB = !empty($b['is_accepting']) ? 1 : 0;
            if ($accA !== $accB) {
                return $accB <=> $accA; // Aktif Menerima tampil paling atas
            }
            return 0;
        });
        $cntAllFolders = count($sortedFolders);
        $cntAcceptingFolders = count(array_filter($sortedFolders, static fn($x) => !empty($x['is_accepting'])));
        $cntClosedOrExpired = $cntAllFolders - $cntAcceptingFolders;
        ?>
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">📁 Daftar Folder Penerimaan KPI</h2>
                    <p class="text-xs text-slate-500">
                        Klik <strong>Buka Data</strong> untuk memeriksa pengumpulan pegawai, klik <strong>Edit</strong> untuk mengganti nama/info folder, atau atur <strong>Batas Mengisi</strong> (otomatis mengirim WA saat link dibuka lagi).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <button type="button" onclick="filterDataFolderCards('all')" data-fbtn="all"
                            class="kpi-fl-btn px-3 py-1.5 rounded-xl font-bold bg-primary-600 text-white cursor-pointer">
                        Semua (<?= $cntAllFolders ?>)
                    </button>
                    <button type="button" onclick="filterDataFolderCards('aktif')" data-fbtn="aktif"
                            class="kpi-fl-btn px-3 py-1.5 rounded-xl font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 cursor-pointer">
                        🟢 Aktif Menerima (<?= $cntAcceptingFolders ?>)
                    </button>
                    <button type="button" onclick="filterDataFolderCards('locked')" data-fbtn="locked"
                            class="kpi-fl-btn px-3 py-1.5 rounded-xl font-bold bg-slate-100 text-slate-700 border border-slate-200 cursor-pointer">
                        🔒 Waktu Habis / Tutup (<?= $cntClosedOrExpired ?>)
                    </button>
                    <?php if ($canFolder): ?>
                        <button type="button" onclick="openFolderModal()"
                                class="px-3 py-1.5 rounded-xl font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs cursor-pointer">
                            + Tambah Folder
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($sortedFolders)): ?>
                <div class="py-12 text-center border-2 border-dashed border-slate-200 rounded-2xl space-y-2">
                    <div class="text-3xl">📁</div>
                    <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Folder KPI</h3>
                    <p class="text-xs text-slate-500">Buat folder periode KPI terlebih dahulu untuk mulai menerima pengumpulan data KPI pegawai.</p>
                    <?php if ($canFolder): ?>
                        <button type="button" onclick="openFolderModal()" class="mt-2 px-4 py-2 rounded-xl bg-primary-600 text-white text-xs font-bold cursor-pointer">+ Buat Folder KPI</button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left border-collapse text-xs" id="kpiDataFolderTable">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                <th class="py-3 px-3 w-10 text-center">No</th>
                                <th class="py-3 px-3">Nama Folder &amp; Periode</th>
                                <th class="py-3 px-3 text-center">Status Link</th>
                                <th class="py-3 px-3">Batas Mengisi (WITA)</th>
                                <?php if (!$isPersonal): ?>
                                    <th class="py-3 px-3">Progres &amp; Belum Kumpul</th>
                                <?php endif; ?>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($sortedFolders as $fIdx => $f):
                                $fId = (int)$f['id'];
                                $fState = $f['state_code'] ?? KpiModel::getFolderStateCode($f);
                                $fAccepting = !empty($f['is_accepting']);
                                $fExpired = ($fState === 'expired');
                                $fTotalTarget = (int)($f['total_target'] ?? 0);
                                $fSubmitted = (int)($f['total_submitted'] ?? 0);
                                $fBelum = (int)($f['belum_kumpul'] ?? 0);
                                $fPct = $fTotalTarget > 0 ? min(100, round(($fSubmitted / $fTotalTarget) * 100, 1)) : 0;

                                $folderEditPayload = json_encode([
                                    'id'               => $fId,
                                    'nama_folder'      => $f['nama_folder'],
                                    'semester'         => $f['semester'],
                                    'tahun'            => (int)$f['tahun'],
                                    'unit'             => $f['unit'],
                                    'batas_tanggal'    => !empty($f['batas_tanggal']) ? date('Y-m-d\TH:i', strtotime($f['batas_tanggal'])) : '',
                                    'status'           => $f['status'],
                                    'keterangan'       => $f['keterangan'] ?? '',
                                    'return_tab'       => 'data',
                                    'return_folder_id' => 0,
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

                                $deadlinePayload = json_encode([
                                    'id'               => $fId,
                                    'nama_folder'      => $f['nama_folder'],
                                    'unit'             => $f['unit'],
                                    'status'           => $f['status'],
                                    'batas_tanggal'    => !empty($f['batas_tanggal']) ? date('Y-m-d\TH:i', strtotime($f['batas_tanggal'])) : '',
                                    'is_accepting'     => $fAccepting,
                                    'is_expired'       => $fExpired,
                                    'belum_kumpul'     => $fBelum,
                                    'return_tab'       => 'data',
                                    'return_folder_id' => 0,
                                    'suggest_reopen'   => !$fAccepting,
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                            ?>
                                <tr class="kpi-data-folder-row hover:bg-slate-50/80 transition-colors <?= $fAccepting ? 'bg-emerald-50/20' : ($fExpired ? 'bg-rose-50/15' : '') ?>"
                                    data-state="<?= $fAccepting ? 'aktif' : 'locked' ?>">
                                    <td class="py-3 px-3 text-center font-bold text-slate-400"><?= $fIdx + 1 ?></td>
                                    <td class="py-3 px-3">
                                        <div class="font-extrabold text-slate-900 text-[13px]"><?= e($f['nama_folder']) ?></div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10.5px] text-slate-500">
                                            <span class="px-2 py-0.5 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"><?= e($f['unit']) ?></span>
                                            <span>Semester <?= e($f['semester']) ?> &bull; Tahun <?= (int)$f['tahun'] ?></span>
                                            <?php if ($f['avg_nilai'] !== null): ?>
                                                <span class="font-mono font-bold text-sky-700">&bull; Avg: <?= number_format((float)$f['avg_nilai'], 2) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($f['keterangan'])): ?>
                                            <div class="text-[10.5px] text-slate-400 mt-0.5 line-clamp-1"><?= e($f['keterangan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <?php if ($fAccepting): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                AKTIF MENERIMA
                                            </span>
                                        <?php elseif ($fExpired): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                                ⏰ WAKTU HABIS
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">
                                                🔒 DITUTUP
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <?php if (!empty($f['batas_tanggal'])): ?>
                                            <div class="font-bold <?= $fExpired ? 'text-rose-700' : 'text-slate-800' ?>">
                                                <?= e(KpiModel::formatTanggalIndo($f['batas_tanggal'], true)) ?> WITA
                                            </div>
                                            <?php if ($fExpired): ?>
                                                <div class="text-[10px] text-rose-600 font-semibold">Link terkunci otomatis</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-slate-500 font-semibold">Tanpa batas waktu</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (!$isPersonal): ?>
                                        <td class="py-3 px-3 min-w-[190px]">
                                            <div class="flex items-center justify-between text-[10.5px] mb-1">
                                                <span class="font-mono font-bold text-slate-800"><?= $fSubmitted ?>/<?= $fTotalTarget ?> kumpul</span>
                                                <span class="font-bold <?= $fBelum > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">Belum: <?= $fBelum ?></span>
                                            </div>
                                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden mb-1">
                                                <div class="h-full rounded-full <?= $fAccepting ? 'bg-emerald-500' : 'bg-sky-500' ?>" style="width: <?= $fPct ?>%"></div>
                                            </div>
                                            <div class="text-[10px] text-slate-500 flex items-center gap-2">
                                                <span class="text-emerald-700 font-bold">Setuju: <?= (int)$f['cnt_disetujui'] ?></span>
                                                <span class="text-amber-700 font-bold">Pending: <?= (int)$f['cnt_menunggu'] ?></span>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                    <td class="py-3 px-3 text-right align-middle">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5 min-w-[240px]">
                                            <a href="<?= url('kelola-kpi?tab=data&folder_id=' . $fId) ?>"
                                               class="kpi-spin-link inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-extrabold shadow-xs">
                                                <span>📂 Buka Data</span>
                                            </a>
                                            <?php if (!$isPersonal): ?>
                                                <a href="<?= url('kelola-kpi/spinner/' . $fId) ?>" target="_blank" rel="noopener" data-no-pjax
                                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-extrabold shadow-xs"
                                                   title="Buka Spinner Undian Penampil &amp; Slide Canva di tab baru">
                                                    🎡 Spinner Tampilan
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($canFolder): ?>
                                                <button type="button" onclick='openFolderModal(<?= $folderEditPayload ?>)'
                                                        class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 font-bold cursor-pointer" title="Edit Nama / Pengaturan Folder">
                                                    ✏️ Edit
                                                </button>
                                                <button type="button" onclick='openDeadlineModal(<?= $deadlinePayload ?>)'
                                                        class="px-2.5 py-1.5 rounded-xl font-bold cursor-pointer border <?= $fAccepting ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200' ?>">
                                                    <?= $fAccepting ? '⏰ Batas' : '🔓 Buka (+WA)' ?>
                                                </button>
                                                <?php if ($fAccepting): ?>
                                                    <form method="POST" action="<?= url('kelola-kpi/folder/toggle') ?>" class="kpi-spin-form inline">
                                                        <?= CSRF::field() ?>
                                                        <input type="hidden" name="id" value="<?= $fId ?>">
                                                        <input type="hidden" name="return_tab" value="data">
                                                        <input type="hidden" name="return_folder_id" value="0">
                                                        <button type="submit" onclick="return confirm('Tutup penerimaan link folder <?= e(addslashes($f['nama_folder'])) ?>?')"
                                                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-700 font-bold cursor-pointer">
                                                            🔒 Tutup
                                                        </button>
                                                    </form>
                                                <?php elseif ($fState === 'tutup' && !$fExpired): ?>
                                                    <form method="POST" action="<?= url('kelola-kpi/folder/toggle') ?>" class="kpi-spin-form inline">
                                                        <?= CSRF::field() ?>
                                                        <input type="hidden" name="id" value="<?= $fId ?>">
                                                        <input type="hidden" name="return_tab" value="data">
                                                        <input type="hidden" name="return_folder_id" value="0">
                                                        <button type="submit" onclick="return confirm('Buka kembali folder <?= e(addslashes($f['nama_folder'])) ?>?\nSistem akan otomatis mengirim WhatsApp ke <?= $fBelum ?> pegawai yang belum mengumpulkan.')"
                                                                class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                                            🔓 Buka
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($fSubmitted > 0): ?>
                                                    <form method="POST" action="<?= url('kelola-kpi/folder/reset') ?>" class="kpi-spin-form inline">
                                                        <?= CSRF::field() ?>
                                                        <input type="hidden" name="id" value="<?= $fId ?>">
                                                        <input type="hidden" name="return_tab" value="data">
                                                        <input type="hidden" name="return_folder_id" value="0">
                                                        <button type="submit" onclick="return confirm('Reset SELURUH data pengumpulan test (<?= $fSubmitted ?> data) pada folder <?= e(addslashes($f['nama_folder'])) ?>?\nFolder tetap aktif, hanya data kiriman & file PDF yang dikosongkan.')"
                                                                class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold cursor-pointer" title="Reset semua data test pada folder ini">
                                                            🔄 Reset Test
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" action="<?= url('kelola-kpi/folder/delete') ?>" onsubmit="return confirm('Hapus folder <?= e(addslashes($f['nama_folder'])) ?> beserta seluruh file & data KPI di dalamnya?')" class="kpi-spin-form inline">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="id" value="<?= $fId ?>">
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold cursor-pointer" title="Hapus folder KPI">
                                                        🗑️ Hapus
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

    <?php elseif ($tab === 'data'): ?>
        <!-- ==================== TAB 2B: DATA KPI DALAM FOLDER TERPILIH ==================== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <?php if ($activeFolder && !$activeAccepting): ?>
                <div class="p-4 rounded-2xl <?= $activeStateCode === 'expired' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> border flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-extrabold text-sm">
                            <?= $activeStateCode === 'expired' ? '⏰ Waktu Pengisian Link KPI Sudah Habis (Terkunci)' : '🔒 Folder Pengumpulan KPI Sedang Ditutup' ?>
                        </div>
                        <div class="mt-0.5 opacity-90"><?= e($activeClosureReason) ?></div>
                    </div>
                    <?php if ($canFolder):
                        $reopenBannerPayload = json_encode([
                            'id'               => (int)$activeFolder['id'],
                            'nama_folder'      => $activeFolder['nama_folder'],
                            'unit'             => $activeFolder['unit'],
                            'status'           => $activeFolder['status'],
                            'batas_tanggal'    => !empty($activeFolder['batas_tanggal']) ? date('Y-m-d\TH:i', strtotime($activeFolder['batas_tanggal'])) : '',
                            'is_accepting'     => false,
                            'is_expired'       => ($activeStateCode === 'expired'),
                            'belum_kumpul'     => (int)($activeFolder['belum_kumpul'] ?? 0),
                            'return_tab'       => 'data',
                            'return_folder_id' => $selFolderId,
                            'suggest_reopen'   => true,
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                    ?>
                        <button type="button" onclick='openDeadlineModal(<?= $reopenBannerPayload ?>)'
                                class="shrink-0 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold shadow-xs cursor-pointer">
                            🔓 Buka Link Lagi (+WA Otomatis ke Belum Kumpul)
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="<?= url('kelola-kpi?tab=data') ?>" class="kpi-spin-link inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold">
                            <span>← Daftar Folder KPI</span>
                        </a>
                        <h2 class="text-base font-extrabold text-slate-900">📋 <?= $isPersonal ? 'Data Pengumpulan KPI Saya' : 'Data KPI Pegawai (Sesuai Unit Penugasan)' ?></h2>
                    </div>
                    <p class="text-xs text-slate-500">Menampilkan Nama, Nilai KPI, File PDF, File Link, Status Verifikasi, serta Riwayat &amp; Perkembangan KPI.</p>
                </div>
                <?php if (!$isPersonal && $activeFolder): ?>
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($canFolder && (int)($stats['sudah_kumpul'] ?? 0) > 0): ?>
                            <form method="POST" action="<?= url('kelola-kpi/folder/reset') ?>" class="kpi-spin-form inline">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="id" value="<?= $selFolderId ?>">
                                <input type="hidden" name="return_tab" value="data">
                                <input type="hidden" name="return_folder_id" value="<?= $selFolderId ?>">
                                <button type="submit" onclick="return confirm('Reset SELURUH data pengumpulan KPI test di folder <?= e(addslashes($activeFolder['nama_folder'])) ?>?\nSemua status akan dikembalikan ke Belum Kumpul.')"
                                        class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                    🔄 Reset Data Test
                                </button>
                            </form>
                        <?php endif; ?>
                        <a href="<?= url('kelola-kpi/spinner/' . $selFolderId) ?>" target="_blank" rel="noopener" data-no-pjax
                           class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-extrabold shadow-xs"
                           title="Buka Spinner Undian Penampil &amp; Slide Canva di tab baru">
                            🎡 Spinner Tampilan
                        </a>
                        <a href="<?= url('kelola-kpi/export?folder_id=' . $selFolderId . '&unit=' . urlencode($filters['unit']) . '&status=' . urlencode($filters['status'])) ?>"
                           class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                            📥 Export Excel
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$isPersonal): ?>
                <form method="GET" action="<?= url('kelola-kpi') ?>" class="kpi-spin-form grid grid-cols-1 sm:grid-cols-4 gap-2.5 text-xs">
                    <input type="hidden" name="tab" value="data">
                    <input type="hidden" name="folder_id" value="<?= $selFolderId ?>">
                    <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Cari nama pegawai / NIY / jabatan..."
                           class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 outline-none focus:bg-white focus:border-primary-500">
                    <select name="unit" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                        <option value="">Semua Unit (Sesuai Penugasan)</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>" <?= strcasecmp($filters['unit'], $u) === 0 ? 'selected' : '' ?>><?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                        <option value="">Semua Status</option>
                        <option value="menunggu" <?= $filters['status'] === 'menunggu' ? 'selected' : '' ?>>⏳ Menunggu Review</option>
                        <option value="disetujui" <?= $filters['status'] === 'disetujui' ? 'selected' : '' ?>>✓ Disetujui</option>
                        <option value="ditolak" <?= $filters['status'] === 'ditolak' ? 'selected' : '' ?>>✕ Ditolak / Revisi</option>
                        <option value="belum" <?= $filters['status'] === 'belum' ? 'selected' : '' ?>>Belum Kumpul</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Terapkan Filter</button>
                </form>
            <?php endif; ?>

            <?php if ($canBroadcast && !$isPersonal && $activeFolder && !empty($kpiRows)): ?>
                <div id="kpiBulkBar" class="hidden flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs">
                    <div class="font-bold text-emerald-900">
                        ✅ <span id="kpiBulkCount">0</span> pegawai dipilih dari tabel untuk dikirimi <strong>Link Form Pribadi masing-masing</strong>.
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="clearTableBroadcastSelection()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold cursor-pointer">
                            Batal Pilih
                        </button>
                        <button type="button" onclick="openBroadcastModalForSelectedRows()" class="px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold shadow-xs cursor-pointer">
                            📢 Kirim Link Pribadi Sekaligus
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[10.5px] font-extrabold text-slate-500 uppercase tracking-wide">
                            <?php if ($canBroadcast && !$isPersonal): ?>
                                <th class="py-3 px-2.5 w-9 text-center">
                                    <input type="checkbox" id="kpiCheckAll" onchange="toggleAllTableKpiRows(this.checked)" title="Pilih Semua Pegawai di Halaman Ini" class="rounded border-slate-300 text-emerald-600 cursor-pointer">
                                </th>
                            <?php endif; ?>
                            <th class="py-3 px-2 w-10 text-center">No</th>
                            <th class="py-3 px-3 min-w-[230px]">Pegawai &amp; Unit</th>
                            <th class="py-3 px-2.5 w-[92px] text-center whitespace-nowrap">Nilai</th>
                            <th class="py-3 px-2.5 w-[155px] text-center whitespace-nowrap">Lampiran</th>
                            <th class="py-3 px-3 w-[185px] whitespace-nowrap">Status Approval</th>
                            <th class="py-3 px-3 w-[225px] text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php $kpiColSpan = ($canBroadcast && !$isPersonal) ? 7 : 6; ?>
                        <?php if (!$activeFolder): ?>
                            <tr><td colspan="<?= $kpiColSpan ?>" class="py-10 text-center text-slate-400">Buat atau pilih Folder KPI terlebih dahulu.</td></tr>
                        <?php elseif (empty($kpiRows)): ?>
                            <tr><td colspan="<?= $kpiColSpan ?>" class="py-10 text-center text-slate-400">Tidak ada data pegawai yang cocok dengan filter unit penugasan ini.</td></tr>
                        <?php else: foreach ($kpiRows as $idx => $r):
                            [$stLbl, $stCls] = $statusBadge($r['status']);
                            $submitPayload = json_encode([
                                'folder_id'         => $selFolderId,
                                'folder_nama'       => $activeFolder['nama_folder'] ?? '',
                                'pegawai_id'        => $r['pegawai_id'],
                                'nama'              => $r['nama'],
                                'jabatan_penugasan' => $r['jabatan_penugasan'] ?? '-',
                                'unit_penugasan'    => $r['unit_penugasan'] ?? '-',
                                'file_link'         => $r['file_link'] ?? '',
                                'file_pdf_nama'     => $r['file_pdf_nama'] ?? '',
                                'catatan_pegawai'   => $r['catatan_pegawai'] ?? '',
                                'nilai_kpi'         => $r['nilai_kpi'],
                                'alasan_penolakan'  => $r['alasan_penolakan'] ?? '',
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

                            $broadcastOnePayload = json_encode([
                                'pegawai_id'        => $r['pegawai_id'],
                                'nama'              => $r['nama'],
                                'jabatan_penugasan' => $r['jabatan_penugasan'] ?? '-',
                                'unit_penugasan'    => $r['unit_penugasan'] ?? '-',
                                'no_wa'             => $r['no_wa'] ?? '',
                                'form_url'          => $r['form_url'] ?? '',
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

                            $rowPdfUrl = (!empty($r['file_pdf']) && (int)$r['submission_id'] > 0)
                                ? url('kelola-kpi/pdf/' . (int)$r['submission_id'])
                                : (!empty($r['file_pdf']) ? url(ltrim($r['file_pdf'], '/')) : '');
                            $rowPdfDownloadUrl = (!empty($r['file_pdf']) && (int)$r['submission_id'] > 0)
                                ? url('kelola-kpi/pdf/' . (int)$r['submission_id'] . '?download=1')
                                : $rowPdfUrl;

                            $approvePayload = json_encode([
                                'submission_id'         => $r['submission_id'],
                                'folder_id'             => $selFolderId,
                                'nama'                  => $r['nama'],
                                'unit_penugasan'        => $r['unit_penugasan'],
                                'file_pdf_url'          => $rowPdfUrl,
                                'file_pdf_download_url' => $rowPdfDownloadUrl,
                                'file_pdf_nama'         => $r['file_pdf_nama'] ?? 'Dokumen KPI.pdf',
                                'file_link'             => $r['file_link'] ?? '',
                                'catatan_pegawai'       => $r['catatan_pegawai'] ?? '',
                                'nilai_kpi'             => $r['nilai_kpi'],
                                'catatan_penilai'       => $r['catatan_penilai'] ?? '',
                                'status'                => $r['status'],
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

                            $awardPayload = json_encode([
                                'folder_id'              => $selFolderId,
                                'folder_nama'            => $activeFolder['nama_folder'] ?? '',
                                'pegawai_id'             => (int)$r['pegawai_id'],
                                'nama'                   => $r['nama'],
                                'unit_penugasan'         => $r['unit_penugasan'] ?? '-',
                                'penghargaan'            => $r['penghargaan'] ?? '',
                                'keterangan_penghargaan' => $r['keterangan_penghargaan'] ?? '',
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                            $isCanva = !empty($r['file_link']) && KpiModel::isCanvaUrl((string)$r['file_link']);
                        ?>
                            <tr class="hover:bg-sky-50/35 transition-colors">
                                <?php if ($canBroadcast && !$isPersonal): ?>
                                    <td class="py-3 px-2.5 text-center align-middle">
                                        <input type="checkbox" value="<?= (int)$r['pegawai_id'] ?>" onchange="syncTableBroadcastBar()"
                                               class="kpi-row-cb rounded border-slate-300 text-emerald-600 cursor-pointer">
                                    </td>
                                <?php endif; ?>
                                <td class="py-3 px-2 text-center align-middle font-bold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="py-3 px-3 align-middle">
                                    <div class="font-extrabold text-slate-900 text-[12.5px] leading-snug"><?= e($r['nama']) ?></div>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        <span class="px-1.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-bold shrink-0"><?= e($r['unit_penugasan']) ?></span>
                                        <span class="text-[11px] text-slate-600"><?= e($r['jabatan_penugasan']) ?></span>
                                    </div>
                                    <?php if (!empty($r['niy']) && $r['niy'] !== '-'): ?>
                                        <div class="text-[10.5px] font-mono text-slate-400 mt-0.5">NIY: <?= e($r['niy']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['penghargaan'])): ?>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-extrabold">
                                                🏆 <?= e($r['penghargaan']) ?>
                                            </span>
                                            <?php if (!empty($r['keterangan_penghargaan'])): ?>
                                                <span class="text-[10.5px] text-amber-800 italic truncate max-w-[220px]" title="<?= e($r['keterangan_penghargaan']) ?>"><?= e($r['keterangan_penghargaan']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-2.5 text-center align-middle whitespace-nowrap">
                                    <?php if ($r['nilai_kpi'] !== null): ?>
                                        <div class="text-sm font-black font-mono text-slate-900 leading-tight"><?= number_format((float)$r['nilai_kpi'], 2) ?></div>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[9.5px] font-bold border whitespace-nowrap <?= $predBadge($r['predikat']) ?>"><?= e($r['predikat']) ?></span>
                                        <?php if ($r['delta_nilai'] !== null): ?>
                                            <div class="text-[10px] font-mono font-bold mt-0.5 <?= $r['delta_nilai'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                                                <?= $r['delta_nilai'] >= 0 ? '▲ +' : '▼ ' ?><?= number_format($r['delta_nilai'], 2) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-slate-300 font-semibold">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-2.5 text-center align-middle whitespace-nowrap">
                                    <?php if ($rowPdfUrl !== '' || !empty($r['file_link'])): ?>
                                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                                            <?php if ($rowPdfUrl !== ''): ?>
                                                <a href="<?= e($rowPdfUrl) ?>" target="_blank" rel="noopener" data-no-pjax
                                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] whitespace-nowrap"
                                                   title="<?= e($r['file_pdf_nama'] ?? 'Buka File PDF') ?>">
                                                    📄 PDF
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($r['file_link'])): ?>
                                                <a href="<?= e($r['file_link']) ?>" target="_blank" rel="noopener"
                                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg <?= $isCanva ? 'bg-violet-50 hover:bg-violet-100 text-violet-700 border-violet-200' : 'bg-sky-50 hover:bg-sky-100 text-sky-700 border-sky-200' ?> border font-bold text-[11px] whitespace-nowrap"
                                                   title="Buka Tautan KPI di Tab Baru">
                                                    <?= $isCanva ? '🎨 Canva ↗' : '🔗 Link ↗' ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-[11px] text-slate-300 font-semibold">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 align-middle">
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold border <?= $stCls ?>"><?= e($stLbl) ?></span>
                                    <?php if (!empty($r['submitted_at'])): ?>
                                        <div class="text-[10.5px] text-slate-500 mt-1 whitespace-nowrap">Kumpul: <?= e(KpiModel::formatTanggalIndo($r['submitted_at'], true)) ?></div>
                                    <?php endif; ?>
                                    <?php if ($r['status'] === 'ditolak' && !empty($r['alasan_penolakan'])): ?>
                                        <div class="mt-1 p-1.5 rounded-lg bg-rose-50 border border-rose-200 text-[10.5px] text-rose-800 max-w-[185px] leading-snug">
                                            <strong>Alasan:</strong> <?= e($r['alasan_penolakan']) ?>
                                        </div>
                                    <?php elseif ($r['status'] === 'disetujui' && !empty($r['approved_by_nama'])): ?>
                                        <div class="text-[10.5px] text-emerald-700 font-semibold mt-0.5 truncate max-w-[175px]" title="Oleh: <?= e($r['approved_by_nama']) ?>">
                                            Oleh: <?= e($r['approved_by_nama']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 text-right align-middle whitespace-nowrap">
                                    <div class="flex flex-col items-end gap-1.5">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <?php if ($canApprove && $r['submission_id'] > 0 && $r['status'] !== 'belum'): ?>
                                                <button type="button" onclick='openApproveKpiModal(<?= $approvePayload ?>)'
                                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] whitespace-nowrap cursor-pointer shadow-xs">
                                                    ✓ Periksa
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($canSubmit && ($activeAccepting || !$isPersonal)): ?>
                                                <button type="button" onclick='openSubmitKpiModal(<?= $submitPayload ?>)'
                                                        class="px-2.5 py-1 rounded-lg <?= $r['status'] === 'belum' ? 'bg-primary-600 hover:bg-primary-700 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200' ?> font-bold text-[11px] whitespace-nowrap cursor-pointer">
                                                    <?= $r['status'] === 'belum' ? '📤 Upload' : '✏️ Edit' ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <?php if ($canBroadcast && !$isPersonal): ?>
                                                <?php if (!empty($r['form_url'])): ?>
                                                    <button type="button" onclick='copyPersonalKpiLink(<?= json_encode($r["form_url"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= json_encode($r["nama"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                            class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-bold text-[10.5px] whitespace-nowrap cursor-pointer" title="Salin Link Form Pribadi pegawai ini (tanpa login, nama &amp; jabatan otomatis terisi)">
                                                        🔗 Salin
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" onclick='openBroadcastModalForPegawai(<?= $broadcastOnePayload ?>)'
                                                        class="px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[10.5px] whitespace-nowrap cursor-pointer" title="Broadcast Link Form Pribadi langsung ke pegawai ini (WA + Push)">
                                                    📢 WA
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" onclick="openKpiHistoryModal(<?= (int)$r['pegawai_id'] ?>)"
                                                    class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[10.5px] whitespace-nowrap cursor-pointer" title="Lihat Riwayat &amp; Perkembangan KPI">
                                                📈 Riwayat
                                            </button>
                                            <?php if (!$isPersonal && ($canApprove || $canNilai || $canFolder)): ?>
                                                <button type="button" onclick='openKpiAwardModal(<?= $awardPayload ?>)'
                                                        class="px-2 py-1 rounded-lg <?= !empty($r['penghargaan']) ? 'bg-amber-500 hover:bg-amber-600 text-white border-amber-500 shadow-xs' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' ?> border font-bold text-[10.5px] whitespace-nowrap cursor-pointer" title="Update status Terbaik / Penghargaan + Keterangan (masuk ke Riwayat KPI)">
                                                    🏆 <?= !empty($r['penghargaan']) ? 'Terbaik ✓' : 'Terbaik' ?>
                                                </button>
                                            <?php endif; ?>
                                            <?php if (($canApprove || $canFolder) && !$isPersonal && $r['submission_id'] > 0 && $r['status'] !== 'belum'): ?>
                                                <form method="POST" action="<?= url('kelola-kpi/submission/reset') ?>" class="kpi-spin-form inline">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="submission_id" value="<?= (int)$r['submission_id'] ?>">
                                                    <input type="hidden" name="folder_id" value="<?= $selFolderId ?>">
                                                    <input type="hidden" name="unit" value="<?= e($filters['unit']) ?>">
                                                    <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                                    <button type="submit" onclick="return confirm('Reset data pengumpulan KPI milik <?= e(addslashes($r['nama'])) ?> kembali ke Belum Kumpul?')"
                                                            class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[10.5px] whitespace-nowrap cursor-pointer" title="Reset data kiriman test pegawai ini">
                                                        🔄
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'penilaian'): ?>
        <!-- ==================== TAB 3: DATA PENILAIAN KPI ==================== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">⭐ Data Penilaian KPI Pegawai</h2>
                    <p class="text-xs text-slate-500">Input atau perbarui nilai KPI (skala 1–4, bisa desimal) &amp; catatan penilai secara langsung. Predikat otomatis (≥3.50 Sangat Baik, 3.00–3.49 Baik, 2.00–2.99 Cukup, &lt;2.00 Kurang).</p>
                </div>
                <?php if ($activeFolder): ?>
                    <a href="<?= url('kelola-kpi/export?folder_id=' . $selFolderId . '&unit=' . urlencode($filters['unit'])) ?>"
                       class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                        📥 Export Rekap Nilai Excel
                    </a>
                <?php endif; ?>
            </div>

            <form method="GET" action="<?= url('kelola-kpi') ?>" class="kpi-spin-form grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                <input type="hidden" name="tab" value="penilaian">
                <input type="hidden" name="folder_id" value="<?= $selFolderId ?>">
                <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Cari nama pegawai / NIY..."
                       class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 outline-none focus:bg-white focus:border-primary-500">
                <select name="unit" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                    <option value="">Semua Unit (Sesuai Penugasan)</option>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e($u) ?>" <?= strcasecmp($filters['unit'], $u) === 0 ? 'selected' : '' ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Filter Unit</button>
            </form>

            <?php if ($activeFolder && !empty($kpiRows)): ?>
                <form method="POST" action="<?= url('kelola-kpi/penilaian/save') ?>" class="kpi-spin-form space-y-4">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="folder_id" value="<?= $selFolderId ?>">
                    <input type="hidden" name="unit" value="<?= e($filters['unit']) ?>">

                    <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                    <th class="py-3 px-3 w-10 text-center">No</th>
                                    <th class="py-3 px-3">Nama Pegawai &amp; Unit</th>
                                    <th class="py-3 px-3 text-center">Lampiran KPI</th>
                                    <th class="py-3 px-3 text-center w-32">Nilai KPI (1–4)</th>
                                    <th class="py-3 px-3 text-center w-28">Predikat</th>
                                    <th class="py-3 px-3">Catatan Penilai</th>
                                    <th class="py-3 px-3 text-right">Riwayat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($kpiRows as $idx => $r):
                                    $pid = (int)$r['pegawai_id'];
                                ?>
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-2.5 px-3 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                        <td class="py-2.5 px-3">
                                            <div class="font-extrabold text-slate-900"><?= e($r['nama']) ?></div>
                                            <div class="text-[10.5px] text-slate-500"><?= e($r['unit_penugasan']) ?> &bull; <?= e($r['jabatan_penugasan']) ?></div>
                                        </td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap space-x-1">
                                            <?php if (!empty($r['file_pdf'])):
                                                $penPdfUrl = ((int)$r['submission_id'] > 0) ? url('kelola-kpi/pdf/' . (int)$r['submission_id']) : url(ltrim($r['file_pdf'], '/'));
                                            ?>
                                                <a href="<?= e($penPdfUrl) ?>" target="_blank" rel="noopener" data-no-pjax class="px-2 py-1 rounded bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[10.5px]">📄 PDF</a>
                                            <?php endif; ?>
                                            <?php if (!empty($r['file_link'])):
                                                $isCanvaPen = stripos((string)$r['file_link'], 'canva.com') !== false;
                                            ?>
                                                <a href="<?= e($r['file_link']) ?>" target="_blank" rel="noopener" class="px-2 py-1 rounded <?= $isCanvaPen ? 'bg-violet-50 text-violet-700 border-violet-200' : 'bg-sky-50 text-sky-700 border-sky-200' ?> border font-bold text-[10.5px]"><?= $isCanvaPen ? '🎨 Canva' : '🔗 Link' ?></a>
                                            <?php endif; ?>
                                            <?php if (empty($r['file_pdf']) && empty($r['file_link'])): ?>
                                                <span class="text-slate-300 text-[10.5px]">Belum ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <input type="text" inputmode="decimal"
                                                   name="penilaian[<?= $pid ?>][nilai_kpi]"
                                                   value="<?= $r['nilai_kpi'] !== null ? e((string)$r['nilai_kpi']) : '' ?>"
                                                   <?= $canNilai ? '' : 'readonly' ?>
                                                   oninput="updatePredikatBadge(this, 'pred-<?= $pid ?>')"
                                                   placeholder="1.00 - 4.00"
                                                   class="w-24 px-2.5 py-1.5 rounded-xl border border-slate-300 bg-white font-mono font-extrabold text-center text-slate-900 focus:border-primary-500 outline-none">
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <span id="pred-<?= $pid ?>" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $predBadge($r['predikat']) ?>">
                                                <?= e($r['predikat'] ?: '-') ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text"
                                                   name="penilaian[<?= $pid ?>][catatan_penilai]"
                                                   value="<?= e($r['catatan_penilai'] ?? '') ?>"
                                                   <?= $canNilai ? '' : 'readonly' ?>
                                                   placeholder="Catatan evaluasi / rekomendasi..."
                                                   class="w-full px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 outline-none">
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <button type="button" onclick="openKpiHistoryModal(<?= $pid ?>)" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold cursor-pointer">📈</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($canNilai): ?>
                        <div class="flex justify-end">
                            <button type="submit" class="px-6 py-2.5 rounded-2xl bg-primary-600 hover:bg-primary-700 text-white font-extrabold text-xs shadow-md cursor-pointer">
                                💾 Simpan Semua Data Penilaian KPI
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <div class="py-10 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-2xl">
                    Tidak ada data pegawai pada folder/unit terpilih.
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'riwayat'):
        $riwRows    = $riwayatData['rows'] ?? [];
        $riwYears   = $riwayatData['years'] ?? [];
        $riwJenjang = $riwayatData['jenjang_list'] ?? KpiModel::getJenjangOptions();
        $riwSum     = $riwayatData['summary'] ?? ['total_pegawai' => 0, 'sudah_ada_nilai' => 0, 'avg_all' => null, 'total_awards' => 0];
        $cetakQuery = http_build_query(array_filter([
            'jenjang'  => $filters['jenjang'] ?? '',
            'unit'     => $filters['unit'] ?? '',
            'tahun'    => !empty($filters['tahun']) ? (int)$filters['tahun'] : null,
            'predikat' => $filters['predikat'] ?? '',
            'terbaik'  => !empty($filters['terbaik']) ? '1' : '',
            'search'   => $filters['search'] ?? '',
        ], static fn($v) => $v !== '' && $v !== null));
        $cetakUrl = url('kelola-kpi/riwayat/cetak' . ($cetakQuery !== '' ? ('?' . $cetakQuery) : ''));
    ?>
        <!-- ==================== TAB 3B: RIWAYAT KPI LINTAS TAHUN & PENGHARGAAN ==================== -->
        <div class="space-y-4">
            <!-- Summary Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Total Pegawai</div>
                    <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)$riwSum['total_pegawai'] ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Sesuai filter aktif</div>
                </div>
                <div class="bg-white rounded-2xl border border-sky-200/80 p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-sky-600 uppercase">Sudah Ada Nilai KPI</div>
                    <div class="text-2xl font-black text-sky-700 mt-1"><?= (int)$riwSum['sudah_ada_nilai'] ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Memiliki rekam nilai KPI</div>
                </div>
                <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-emerald-600 uppercase">Rata-Rata KPI</div>
                    <div class="text-2xl font-black text-emerald-700 mt-1"><?= $riwSum['avg_all'] !== null ? number_format((float)$riwSum['avg_all'], 2) : '-' ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5"><?= $riwSum['avg_all'] !== null ? e(KpiModel::computePredikat((float)$riwSum['avg_all'])) : 'Belum ada nilai' ?></div>
                </div>
                <div class="bg-white rounded-2xl border border-amber-200/80 p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-amber-600 uppercase">Penghargaan Terbaik</div>
                    <div class="text-2xl font-black text-amber-700 mt-1"><?= (int)$riwSum['total_awards'] ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Tercatat lintas periode</div>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">📜 Riwayat KPI Pegawai (Tahun ke Tahun &amp; Predikat)</h2>
                        <p class="text-xs text-slate-500">Pantau perkembangan nilai KPI, predikat, dan status Terbaik beserta keterangannya dari tahun ke tahun per Jenjang/Unit.</p>
                    </div>
                    <a href="<?= e($cetakUrl) ?>" target="_blank" rel="noopener" data-no-pjax
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-extrabold shadow-xs">
                        🖨️ Cetak Riwayat KPI
                    </a>
                </div>

                <!-- Filter Bar -->
                <form method="GET" action="<?= url('kelola-kpi') ?>" class="kpi-spin-form grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs items-center">
                    <input type="hidden" name="tab" value="riwayat">
                    <input type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Cari nama / NIY / penghargaan..."
                           class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 outline-none focus:bg-white focus:border-primary-500">
                    <?php if (!$isPersonal): ?>
                        <select name="jenjang" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                            <option value="">Semua Jenjang</option>
                            <?php foreach ($riwJenjang as $jn): ?>
                                <option value="<?= e($jn) ?>" <?= strcasecmp($filters['jenjang'] ?? '', $jn) === 0 ? 'selected' : '' ?>>Jenjang: <?= e($jn) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="unit" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                            <option value="">Semua Unit</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= e($u) ?>" <?= strcasecmp($filters['unit'] ?? '', $u) === 0 ? 'selected' : '' ?>><?= e($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <select name="tahun" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                        <option value="">Semua Tahun</option>
                        <?php foreach ($riwYears as $yr): ?>
                            <option value="<?= (int)$yr ?>" <?= (int)($filters['tahun'] ?? 0) === (int)$yr ? 'selected' : '' ?>>Tahun <?= (int)$yr ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="predikat" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                        <option value="">Semua Predikat</option>
                        <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang'] as $pr): ?>
                            <option value="<?= e($pr) ?>" <?= strcasecmp($filters['predikat'] ?? '', $pr) === 0 ? 'selected' : '' ?>><?= e($pr) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="flex items-center gap-2">
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-xl bg-amber-50 border border-amber-200 font-bold text-amber-900 cursor-pointer whitespace-nowrap">
                            <input type="checkbox" name="terbaik" value="1" <?= !empty($filters['terbaik']) ? 'checked' : '' ?> class="rounded border-amber-300 text-amber-600">
                            <span>🏆 Terbaik</span>
                        </label>
                        <button type="submit" class="flex-1 px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Filter</button>
                        <a href="<?= url('kelola-kpi?tab=riwayat') ?>" class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold" title="Reset Filter">↺</a>
                    </div>
                </form>

                <!-- Tabel Riwayat KPI -->
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/90 border-b border-slate-200 text-[10.5px] font-extrabold text-slate-500 uppercase tracking-wide">
                                <th class="py-3 px-2.5 w-10 text-center">No</th>
                                <th class="py-3 px-3 min-w-[210px]">Pegawai &amp; Unit / Jenjang</th>
                                <th class="py-3 px-3 min-w-[260px]">Riwayat Nilai &amp; Predikat (Tahun ke Tahun)</th>
                                <th class="py-3 px-3 w-[115px] text-center whitespace-nowrap">Rata-rata &amp; Tren</th>
                                <th class="py-3 px-3 min-w-[210px]">Status Terbaik &amp; Keterangan</th>
                                <th class="py-3 px-3 w-[145px] text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($riwRows)): ?>
                                <tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data pegawai yang cocok dengan filter Riwayat KPI ini.</td></tr>
                            <?php else: foreach ($riwRows as $rIdx => $rw):
                                $pCetakUrl = url('kelola-kpi/riwayat/cetak?pegawai_id=' . (int)$rw['pegawai_id']);
                            ?>
                                <tr class="hover:bg-sky-50/30 transition-colors">
                                    <td class="py-3 px-2.5 text-center align-middle font-bold text-slate-400"><?= $rIdx + 1 ?></td>
                                    <td class="py-3 px-3 align-middle">
                                        <div class="font-extrabold text-slate-900 text-[12.5px] leading-snug"><?= e($rw['nama']) ?></div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <span class="px-1.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-bold shrink-0"><?= e($rw['unit_penugasan']) ?></span>
                                            <span class="text-[11px] text-slate-600"><?= e($rw['jabatan_penugasan']) ?></span>
                                        </div>
                                        <?php if (!empty($rw['niy']) && $rw['niy'] !== '-'): ?>
                                            <div class="text-[10.5px] font-mono text-slate-400 mt-0.5">NIY: <?= e($rw['niy']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 align-middle">
                                        <?php if (empty($rw['history'])): ?>
                                            <span class="text-slate-300 font-semibold">Belum ada riwayat</span>
                                        <?php else: ?>
                                            <div class="flex flex-wrap gap-1.5">
                                                <?php foreach ($rw['history'] as $hi): ?>
                                                    <div class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-50 border border-slate-200 text-[10.5px]" title="<?= e($hi['nama_folder']) ?>">
                                                        <span class="font-bold text-slate-700"><?= (int)$hi['tahun'] ?> <?= e($hi['semester']) ?>:</span>
                                                        <span class="font-mono font-black text-slate-900"><?= $hi['nilai_num'] !== null ? number_format((float)$hi['nilai_num'], 2) : '-' ?></span>
                                                        <?php if (!empty($hi['predikat'])): ?>
                                                            <span class="px-1.5 py-0.2 rounded-full text-[9.5px] font-bold border <?= $predBadge($hi['predikat']) ?>"><?= e($hi['predikat']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-center align-middle whitespace-nowrap">
                                        <?php if ($rw['avg_nilai'] !== null): ?>
                                            <div class="text-sm font-black font-mono text-slate-900"><?= number_format((float)$rw['avg_nilai'], 2) ?></div>
                                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[9.5px] font-bold border <?= $predBadge($rw['avg_predikat']) ?>"><?= e($rw['avg_predikat']) ?></span>
                                            <?php if ($rw['growth'] !== null): ?>
                                                <div class="text-[10px] font-mono font-bold mt-0.5 <?= $rw['growth'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                                                    <?= $rw['growth'] >= 0 ? '▲ +' : '▼ ' ?><?= number_format((float)$rw['growth'], 2) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-slate-300 font-semibold">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 align-middle">
                                        <?php if (empty($rw['awards'])): ?>
                                            <span class="text-slate-300 font-semibold">—</span>
                                        <?php else: ?>
                                            <div class="space-y-1.5">
                                                <?php foreach ($rw['awards'] as $aw): ?>
                                                    <div class="p-1.5 rounded-xl bg-amber-50/90 border border-amber-200">
                                                        <div class="flex flex-wrap items-center gap-1">
                                                            <span class="font-extrabold text-amber-900 text-[10.5px]">🏆 <?= e($aw['penghargaan']) ?></span>
                                                            <span class="text-[9.5px] font-semibold text-amber-700">(<?= (int)$aw['tahun'] ?> <?= e($aw['semester']) ?>)</span>
                                                        </div>
                                                        <?php if (!empty($aw['keterangan'])): ?>
                                                            <div class="text-[10.5px] text-slate-700 mt-0.5 leading-snug"><?= e($aw['keterangan']) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-right align-middle whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button type="button" onclick="openKpiHistoryModal(<?= (int)$rw['pegawai_id'] ?>)"
                                                    class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[11px] cursor-pointer">
                                                📈 Grafik
                                            </button>
                                            <a href="<?= e($pCetakUrl) ?>" target="_blank" rel="noopener" data-no-pjax
                                               class="px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-bold text-[11px]">
                                                🖨️ Cetak
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'folder'): ?>
        <!-- ==================== TAB 4: KELOLA FOLDER PERIODE KPI (LIST TABEL) ==================== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">🗂️ Manajemen Folder Periode KPI</h2>
                    <p class="text-xs text-slate-500">Daftar seluruh folder periode KPI dalam bentuk tabel. Ubah nama folder, atur batas tanggal, reset data test, atau hapus folder.</p>
                </div>
                <?php if ($canFolder): ?>
                    <button type="button" onclick="openFolderModal()" class="px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                        + Tambah Folder KPI
                    </button>
                <?php endif; ?>
            </div>

            <?php if (empty($folders)): ?>
                <div class="py-12 text-center border-2 border-dashed border-slate-200 rounded-2xl space-y-2">
                    <div class="text-3xl">📁</div>
                    <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Folder KPI</h3>
                    <p class="text-xs text-slate-500">Buat folder periode KPI baru (misal: <strong>KPI Ganjil 2026</strong>) lalu pilih Unit targetnya.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                <th class="py-3 px-3 w-10 text-center">No</th>
                                <th class="py-3 px-3">Nama Folder &amp; Periode</th>
                                <th class="py-3 px-3 text-center">Status Link</th>
                                <th class="py-3 px-3">Batas Mengisi (WITA)</th>
                                <th class="py-3 px-3">Statistik</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($folders as $fIdx => $f):
                                $fId = (int)$f['id'];
                                $fSt = $f['state_code'] ?? KpiModel::getFolderStateCode($f);
                                $fAccepting = !empty($f['is_accepting']);
                                $fExpired = ($fSt === 'expired');
                                $fBelum = (int)($f['belum_kumpul'] ?? 0);
                                $fSubmitted = (int)($f['total_submitted'] ?? 0);
                                $fPayload = json_encode([
                                    'id'               => $fId,
                                    'nama_folder'      => $f['nama_folder'],
                                    'semester'         => $f['semester'],
                                    'tahun'            => (int)$f['tahun'],
                                    'unit'             => $f['unit'],
                                    'batas_tanggal'    => !empty($f['batas_tanggal']) ? date('Y-m-d\TH:i', strtotime($f['batas_tanggal'])) : '',
                                    'status'           => $f['status'],
                                    'keterangan'       => $f['keterangan'] ?? '',
                                    'return_tab'       => 'folder',
                                    'return_folder_id' => $fId,
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                $fDeadlinePayload = json_encode([
                                    'id'               => $fId,
                                    'nama_folder'      => $f['nama_folder'],
                                    'unit'             => $f['unit'],
                                    'status'           => $f['status'],
                                    'batas_tanggal'    => !empty($f['batas_tanggal']) ? date('Y-m-d\TH:i', strtotime($f['batas_tanggal'])) : '',
                                    'is_accepting'     => $fAccepting,
                                    'is_expired'       => $fExpired,
                                    'belum_kumpul'     => $fBelum,
                                    'return_tab'       => 'folder',
                                    'return_folder_id' => $fId,
                                    'suggest_reopen'   => !$fAccepting,
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                            ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-3 px-3 text-center font-bold text-slate-400"><?= $fIdx + 1 ?></td>
                                    <td class="py-3 px-3">
                                        <div class="font-extrabold text-slate-900 text-[13px]"><?= e($f['nama_folder']) ?></div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[10.5px] text-slate-500">
                                            <span class="px-2 py-0.5 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"><?= e($f['unit']) ?></span>
                                            <span>Semester <?= e($f['semester']) ?> &bull; Tahun <?= (int)$f['tahun'] ?></span>
                                            <?php if ($f['avg_nilai'] !== null): ?>
                                                <span class="font-mono font-bold text-sky-700">&bull; Avg: <?= number_format((float)$f['avg_nilai'], 2) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($f['keterangan'])): ?>
                                            <div class="text-[10.5px] text-slate-400 mt-0.5 line-clamp-1"><?= e($f['keterangan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold border <?= $fAccepting ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($fExpired ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-500 border-slate-200') ?>">
                                            <?= $fAccepting ? '🟢 AKTIF MENERIMA' : ($fExpired ? '⏰ WAKTU HABIS' : '🔒 TUTUP') ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <?php if (!empty($f['batas_tanggal'])): ?>
                                            <span class="font-bold <?= $fExpired ? 'text-rose-700' : 'text-slate-800' ?>"><?= e(KpiModel::formatTanggalIndo($f['batas_tanggal'], true)) ?> WITA</span>
                                        <?php else: ?>
                                            <span class="text-slate-500 font-semibold">Tanpa batas waktu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap text-[10.5px]">
                                        <span class="font-bold text-slate-800">Kumpul: <?= $fSubmitted ?></span> &bull;
                                        <span class="font-bold text-rose-600">Belum: <?= $fBelum ?></span> &bull;
                                        <span class="font-bold text-emerald-700">Setuju: <?= (int)$f['cnt_disetujui'] ?></span> &bull;
                                        <span class="font-bold text-amber-700">Pending: <?= (int)$f['cnt_menunggu'] ?></span>
                                    </td>
                                    <td class="py-3 px-3 text-right align-middle">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5 min-w-[240px]">
                                            <a href="<?= url('kelola-kpi?tab=data&folder_id=' . $fId) ?>" class="kpi-spin-link px-2.5 py-1.5 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold">📂 Buka Data</a>
                                            <a href="<?= url('kelola-kpi/spinner/' . $fId) ?>" target="_blank" rel="noopener" data-no-pjax class="px-2.5 py-1.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-extrabold" title="Buka Spinner Undian Penampil &amp; Slide Canva di tab baru">🎡 Spinner Tampilan</a>
                                            <button type="button" onclick='openFolderModal(<?= $fPayload ?>)' class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-bold cursor-pointer" title="Edit Nama / Pengaturan Folder">✏️ Edit</button>
                                            <button type="button" onclick='openDeadlineModal(<?= $fDeadlinePayload ?>)' class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold cursor-pointer">⏰ Batas</button>
                                            <?php if ($fExpired && $f['status'] === 'aktif'): ?>
                                                <button type="button" onclick='openDeadlineModal(<?= $fDeadlinePayload ?>)' class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">🔓 Buka</button>
                                            <?php else: ?>
                                                <form method="POST" action="<?= url('kelola-kpi/folder/toggle') ?>" class="kpi-spin-form inline">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="id" value="<?= $fId ?>">
                                                    <input type="hidden" name="return_tab" value="folder">
                                                    <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-sky-50 text-slate-700 font-bold cursor-pointer"><?= $f['status'] === 'aktif' ? '🔒 Tutup' : '🔓 Buka' ?></button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($fSubmitted > 0): ?>
                                                <form method="POST" action="<?= url('kelola-kpi/folder/reset') ?>" class="kpi-spin-form inline">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="id" value="<?= $fId ?>">
                                                    <input type="hidden" name="return_tab" value="folder">
                                                    <input type="hidden" name="return_folder_id" value="<?= $fId ?>">
                                                    <button type="submit" onclick="return confirm('Reset semua data pengumpulan test pada folder <?= e(addslashes($f['nama_folder'])) ?>?')" class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold cursor-pointer">🔄 Reset</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="<?= url('kelola-kpi/folder/delete') ?>" onsubmit="return confirm('Hapus folder ini beserta seluruh file dan nilai KPI di dalamnya?')" class="kpi-spin-form inline">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="id" value="<?= $fId ?>">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">🗑️ Hapus</button>
                                            </form>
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

<!-- ==================== MODAL 1: BUAT / EDIT FOLDER KPI ==================== -->
<?php if ($canFolder): ?>
<div id="modalKpiFolder" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-md shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <h3 id="mkf_title" class="text-sm font-extrabold text-slate-900">Buat Folder KPI Baru</h3>
            <button type="button" onclick="document.getElementById('modalKpiFolder').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="<?= url('kelola-kpi/folder/store') ?>" class="kpi-spin-form p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="mkf_id" value="">
            <input type="hidden" name="return_tab" id="mkf_return_tab" value="<?= e($tab) ?>">
            <input type="hidden" name="return_folder_id" id="mkf_return_fid" value="<?= $selFolderId ?>">

            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Folder KPI <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_folder" id="mkf_nama" required placeholder="Contoh: KPI Ganjil 2026"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Semester</label>
                    <select name="semester" id="mkf_sem" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                        <option value="Tahunan">Tahunan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahun</label>
                    <input type="number" name="tahun" id="mkf_tahun" value="<?= date('Y') ?>" min="2020" max="2100"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Unit Target</label>
                    <select name="unit" id="mkf_unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <?php if (empty(KpiModel::getAllowedUnitsForUser())): ?>
                            <option value="Semua Unit">Semua Unit</option>
                        <?php endif; ?>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>"><?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Folder</label>
                    <select name="status" id="mkf_status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <option value="aktif">Aktif (Dibuka)</option>
                        <option value="tutup">Tutup</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Batas Waktu Pengumpulan (Opsional)</label>
                <input type="datetime-local" name="batas_tanggal" id="mkf_batas" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan / Instruksi (Opsional)</label>
                <textarea name="keterangan" id="mkf_ket" rows="2" placeholder="Instruksi pengisian/upload KPI..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalKpiFolder').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Folder</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL 1B: UBAH BATAS TANGGAL & BUKA LINK (+ AUTO WA) ==================== -->
<div id="modalKpiDeadline" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-md shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-amber-50 border-b border-amber-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">⏰ Ubah Batas Waktu &amp; Status Link KPI</h3>
                <p id="mkd_sub" class="text-[11px] text-slate-600 font-semibold"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalKpiDeadline').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>
        <form id="formModalKpiDeadline" method="POST" action="<?= url('kelola-kpi/folder/deadline') ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="mkd_id" value="">
            <input type="hidden" name="return_tab" id="mkd_return_tab" value="<?= e($tab) ?>">
            <input type="hidden" name="return_folder_id" id="mkd_return_fid" value="<?= $selFolderId ?>">

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">Status Saat Ini</div>
                    <div id="mkd_curr_state" class="font-extrabold text-slate-800 mt-0.5">-</div>
                </div>
                <div class="text-right">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Belum Kumpul</div>
                    <div id="mkd_belum_count" class="font-black text-rose-700 text-sm mt-0.5">0 pegawai</div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Status Penerimaan Link</label>
                <select name="status" id="mkd_status" onchange="syncDeadlineModalState()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                    <option value="aktif">🟢 Aktif (Menerima Pengisian Link)</option>
                    <option value="tutup">🔒 Tutup (Kunci Link Pengisian)</option>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Tanggal &amp; Jam Batas Mengisi (WITA)</label>
                <input type="datetime-local" name="batas_tanggal" id="mkd_batas" oninput="syncDeadlineModalState()"
                       class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                <div class="flex flex-wrap items-center gap-1.5 mt-2 text-[10.5px]">
                    <span class="text-slate-400 font-bold">Cepat:</span>
                    <button type="button" onclick="setDeadlinePreset(1)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 text-slate-700 font-bold cursor-pointer">+1 Hari</button>
                    <button type="button" onclick="setDeadlinePreset(3)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 text-slate-700 font-bold cursor-pointer">+3 Hari</button>
                    <button type="button" onclick="setDeadlinePreset(7)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-sky-50 text-slate-700 font-bold cursor-pointer">+7 Hari</button>
                    <button type="button" onclick="setDeadlinePreset(null)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-amber-50 text-slate-600 font-bold cursor-pointer">Tanpa Batas</button>
                </div>
            </div>

            <div id="mkd_expired_warn" class="hidden p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold">
                ⚠️ Tanggal batas yang dipilih sudah terlewat. Ubah tanggal ke waktu mendatang (atau kosongkan batas) agar link dapat diisi kembali.
            </div>

            <div id="mkd_autowa_box" class="hidden p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-2">
                <div class="text-[11px] font-bold text-emerald-900">
                    📲 Link akan dibuka kembali! Sistem akan <strong>otomatis mengirim WhatsApp</strong> (+ Link Form Pribadi) ke <strong id="mkd_autowa_target">0</strong> pegawai yang belum mengumpulkan KPI.
                </div>
                <label class="inline-flex items-center gap-2 font-bold text-emerald-800 cursor-pointer text-[11px]">
                    <input type="checkbox" name="auto_wa_reopen" id="mkd_autowa_cb" value="1" checked class="rounded border-emerald-300 text-emerald-600">
                    <span>Kirim WA otomatis ke pegawai yang belum kumpul</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalKpiDeadline').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" id="mkdSubmitBtn" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:opacity-75 text-white font-extrabold cursor-pointer">
                    <svg id="mkdSubmitSpinner" class="hidden w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span id="mkdSubmitLabel">💾 Simpan Batas Waktu</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL 2: UPLOAD / KUMPULKAN FILE PDF & LINK KPI ==================== -->
<?php if ($canSubmit): ?>
<div id="modalKpiSubmit" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-sky-50 border-b border-sky-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">📤 Kumpulkan File / Link KPI</h3>
                <p id="mks_sub" class="text-[11px] text-slate-500"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalKpiSubmit').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>
        <form id="formModalKpiSubmit" method="POST" action="<?= url('kelola-kpi/submit') ?>" enctype="multipart/form-data" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="folder_id" id="mks_folder_id" value="<?= $selFolderId ?>">
            <input type="hidden" name="pegawai_id" id="mks_pegawai_id" value="<?= $personalPid ?>">
            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">

            <div id="mks_reject_alert" class="hidden p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800"></div>
            <div id="mks_client_error" class="hidden p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 font-bold"></div>

            <!-- Identitas Pegawai Otomatis Terisi dari Penugasan Aktif -->
            <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80 space-y-2.5">
                <div class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">👤 Identitas Pegawai (Otomatis dari Penugasan)</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-600 mb-1">Nama Lengkap</label>
                        <input type="text" id="mks_nama_display" readonly
                               class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white/90 font-extrabold text-slate-900 cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-600 mb-1">Jabatan &amp; Unit Penugasan</label>
                        <input type="text" id="mks_jabatan_display" readonly
                               class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white/90 font-bold text-indigo-900 cursor-not-allowed">
                    </div>
                </div>
            </div>

            <!-- Input Nilai KPI (Rentang 1-4, Desimal: mendukung titik maupun koma) -->
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block font-bold text-slate-700">Nilai KPI (Rentang 1–4, Bisa Desimal)</label>
                    <span id="mks_predikat_badge" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border bg-slate-100 text-slate-500 border-slate-200">-</span>
                </div>
                <input type="text" inputmode="decimal" name="nilai_kpi" id="mks_nilai"
                       oninput="updatePredikatBadge(this, 'mks_predikat_badge')"
                       placeholder="Contoh: 3.75 atau 3,75 (Skala 1–4)"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 font-mono font-extrabold text-slate-900">
                <p class="text-[10.5px] text-slate-400 mt-0.5">Rentang nilai khusus <strong>1 sampai 4</strong> (contoh <code>3.75</code> atau <code>3,75</code>).</p>
            </div>

            <!-- Input Link Canva / Dokumen -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">🎨 Link Canva KPI (atau Google Drive / Link Dokumen)</label>
                <input type="url" name="file_link" id="mks_link" placeholder="https://www.canva.com/design/..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-violet-500 font-medium">
            </div>

            <!-- Upload File PDF -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">📄 Upload File PDF KPI (Maks. 10 MB)</label>
                <input type="file" name="file_pdf" accept="application/pdf,.pdf"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer bg-slate-50 border border-slate-200 rounded-xl p-1">
                <div id="mks_existing_pdf" class="text-[11px] text-emerald-700 font-semibold mt-1 hidden"></div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                <textarea name="catatan_pegawai" id="mks_catatan" rows="2" placeholder="Catatan singkat mengenai berkas KPI..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></textarea>
            </div>

            <?php if (!$isPersonal && ($canApprove || $canNilai)): ?>
                <div class="pt-2 border-t border-slate-100">
                    <label class="inline-flex items-center gap-2 font-bold text-emerald-700 cursor-pointer">
                        <input type="checkbox" name="langsung_approve" value="1" checked class="rounded border-slate-300 text-emerald-600">
                        <span>Langsung Disetujui (Admin)</span>
                    </label>
                </div>
            <?php endif; ?>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalKpiSubmit').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" id="mksSubmitBtn" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:opacity-75 text-white font-extrabold cursor-pointer">
                    <svg id="mksSubmitSpinner" class="hidden w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span id="mksSubmitLabel">📤 Kirim KPI</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL 3: APPROVE / TOLAK KPI (+ PREVIEW PDF + ALASAN + WA & PUSH) ==================== -->
<?php if ($canApprove): ?>
<div id="modalKpiApprove" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-4xl max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-emerald-50/80 border-b border-emerald-100 flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">✅ Pemeriksaan, Verifikasi &amp; Approval File KPI</h3>
                <p id="mka_sub" class="text-[11px] text-slate-500"></p>
            </div>
            <button type="button" onclick="closeApproveKpiModal()" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="<?= url('kelola-kpi/approve') ?>" class="kpi-spin-form p-6 space-y-3.5 text-xs overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="submission_id" id="mka_sub_id" value="">
            <input type="hidden" name="folder_id" id="mka_folder_id" value="<?= $selFolderId ?>">
            <input type="hidden" name="unit" value="<?= e($filters['unit']) ?>">
            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">

            <div id="mka_files_preview" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2"></div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Keputusan Verifikasi <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-emerald-200 bg-emerald-50/50 font-extrabold text-emerald-800 cursor-pointer">
                        <input type="radio" name="keputusan" value="disetujui" checked onchange="toggleRejectReasonBox()" class="accent-emerald-600">
                        <span>✓ Setujui (Approve)</span>
                    </label>
                    <label class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-rose-200 bg-rose-50/50 font-extrabold text-rose-800 cursor-pointer">
                        <input type="radio" name="keputusan" value="ditolak" onchange="toggleRejectReasonBox()" class="accent-rose-600">
                        <span>✕ Tolak (Revisi)</span>
                    </label>
                </div>
            </div>

            <div id="mka_reject_wrap" class="hidden">
                <label class="block font-bold text-rose-700 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                <textarea name="alasan_penolakan" id="mka_alasan" rows="3" placeholder="Jelaskan alasan penolakan & bagian yang perlu diperbaiki pegawai..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-rose-300 bg-rose-50/40 focus:bg-white"></textarea>
                <p class="text-[10.5px] text-rose-600 mt-1">Alasan penolakan otomatis dikirimkan ke pegawai via <strong>WhatsApp</strong> &amp; <strong>Push Notifikasi</strong>.</p>
            </div>

            <div id="mka_nilai_wrap" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nilai KPI (Rentang 1–4, Desimal)</label>
                    <input type="text" inputmode="decimal" name="nilai_kpi" id="mka_nilai" placeholder="Contoh: 3.75 atau 3,75"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan Penilai (Opsional)</label>
                    <input type="text" name="catatan_penilai" id="mka_catatan" placeholder="Apresiasi / catatan..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-900">
                🔔 Keputusan ini akan <strong>otomatis mengirim notifikasi ke WhatsApp &amp; Push Notifikasi (Lonceng Web/Mobile)</strong> pegawai yang bersangkutan.
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeApproveKpiModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">Simpan &amp; Kirim Notifikasi</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canApprove || $canFolder): ?>
<form id="formModalKpiResetSub" method="POST" action="<?= url('kelola-kpi/submission/reset') ?>" class="hidden">
    <?= CSRF::field() ?>
    <input type="hidden" name="submission_id" id="mkr_sub_id" value="">
    <input type="hidden" name="folder_id" id="mkr_folder_id" value="<?= $selFolderId ?>">
    <input type="hidden" name="unit" value="<?= e($filters['unit']) ?>">
    <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
</form>
<?php endif; ?>

<!-- ==================== MODAL 4: BROADCAST LINK PENGUMPULAN (FILTER UNIT) ==================== -->
<?php if ($canBroadcast && $activeFolder): ?>
<div id="modalKpiBroadcast" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">📢 Broadcast Link Pengumpulan KPI</h3>
                <p class="text-[11px] text-slate-500">Folder: <strong><?= e($activeFolder['nama_folder']) ?></strong></p>
            </div>
            <button type="button" onclick="document.getElementById('modalKpiBroadcast').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="<?= url('kelola-kpi/broadcast') ?>" class="p-6 space-y-3.5 text-xs max-h-[82vh] overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="folder_id" value="<?= $selFolderId ?>">
            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
            <input type="hidden" name="single_pegawai_id" id="mkb_single_pid" value="">

            <!-- Mode Broadcast: Per Unit vs Masing-Masing Pegawai -->
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Mode Sasaran Broadcast</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border-2 border-emerald-200 bg-emerald-50/50 font-extrabold text-emerald-900 cursor-pointer">
                        <input type="radio" name="broadcast_scope" value="unit" checked onchange="toggleBroadcastScope()" class="accent-emerald-600">
                        <span>🏢 Filter Unit (Massal)</span>
                    </label>
                    <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border-2 border-indigo-200 bg-indigo-50/50 font-extrabold text-indigo-900 cursor-pointer">
                        <input type="radio" name="broadcast_scope" value="individual" onchange="toggleBroadcastScope()" class="accent-indigo-600">
                        <span>👤 Masing-Masing Pegawai</span>
                    </label>
                </div>
            </div>

            <!-- Banner Target 1 Pegawai (jika klik tombol Kirim Link di baris) -->
            <div id="mkb_single_banner" class="hidden p-3 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-900 flex items-center justify-between gap-2">
                <div>
                    <div class="text-[10px] font-bold uppercase text-indigo-600">Kirim Langsung ke Pegawai:</div>
                    <div id="mkb_single_info" class="font-extrabold text-xs"></div>
                </div>
                <button type="button" onclick="clearSingleBroadcastTarget()" class="px-2.5 py-1 rounded-lg bg-white text-indigo-700 border border-indigo-200 font-bold text-[10.5px] cursor-pointer">Ubah Target</button>
            </div>

            <!-- Opsi 1: Filter Unit -->
            <div id="mkb_unit_wrap" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Filter Unit Penugasan</label>
                    <select name="broadcast_unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php if (empty(KpiModel::getAllowedUnitsForUser())): ?>
                            <option value="">Semua Unit (Sesuai Folder)</option>
                        <?php endif; ?>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>" <?= strcasecmp($filters['unit'] ?: $activeFolder['unit'], $u) === 0 ? 'selected' : '' ?>><?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target Penerima</label>
                    <select name="target_mode" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <option value="belum_dan_ditolak">Belum Kumpul &amp; Ditolak</option>
                        <option value="belum">Hanya yang Belum Kumpul</option>
                        <option value="semua">Semua Pegawai di Unit</option>
                    </select>
                </div>
            </div>

            <!-- Opsi 2: Pilih Masing-Masing Pegawai -->
            <div id="mkb_individual_wrap" class="hidden space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="font-bold text-slate-700">Pilih Pegawai Penerima Link (Bisa Banyak / Sekaligus)</label>
                    <div class="flex items-center gap-1.5 text-[10.5px]">
                        <button type="button" onclick="selectBroadcastPegawaiMode('all')" class="px-2 py-0.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold cursor-pointer">Pilih Semua</button>
                        <button type="button" onclick="selectBroadcastPegawaiMode('pending')" class="px-2 py-0.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold cursor-pointer">Belum Kumpul</button>
                        <button type="button" onclick="selectBroadcastPegawaiMode('none')" class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold cursor-pointer">Reset</button>
                        <span id="mkb_selected_count" class="font-extrabold text-indigo-700 ml-1">0 dipilih</span>
                    </div>
                </div>
                <input type="text" id="mkb_search_peg" oninput="filterBroadcastPegawai()" placeholder="Cari nama / jabatan / unit pegawai..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                <div id="mkb_pegawai_list" class="max-h-44 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-2xl bg-slate-50/40">
                    <?php foreach ($kpiRows as $bp): ?>
                        <label class="mkb-peg-item flex items-center justify-between gap-2 px-3 py-2 hover:bg-white cursor-pointer"
                               data-status="<?= e($bp['status']) ?>"
                               data-search="<?= e(strtolower($bp['nama'] . ' ' . $bp['jabatan_penugasan'] . ' ' . $bp['unit_penugasan'])) ?>">
                            <div class="flex items-center gap-2 min-w-0">
                                <input type="checkbox" name="pegawai_ids[]" value="<?= (int)$bp['pegawai_id'] ?>" onchange="updateBroadcastSelectedCount()"
                                       class="mkb-peg-cb rounded border-slate-300 text-indigo-600 shrink-0">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate"><?= e($bp['nama']) ?></div>
                                    <div class="text-[10px] text-slate-500 truncate"><?= e($bp['jabatan_penugasan']) ?> &bull; <?= e($bp['unit_penugasan']) ?></div>
                                </div>
                            </div>
                            <span class="text-[10px] font-mono shrink-0 <?= !empty($bp['no_wa']) ? 'text-emerald-600' : 'text-rose-500' ?>">
                                <?= !empty($bp['no_wa']) ? 'WA ✓' : 'No WA -' ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="flex items-center justify-between">
                    <span id="mkb_link_label" class="text-[10px] font-bold uppercase text-slate-400">Link Form Pribadi (Unik Per Pegawai)</span>
                    <button type="button" id="mkb_copy_btn" onclick="copyCurrentBroadcastLink()" class="text-[10.5px] font-bold text-primary-700 hover:underline cursor-pointer">📋 Salin Link</button>
                </div>
                <div id="mkb_link_preview" class="font-mono text-[11px] text-primary-700 break-all">Setiap pegawai otomatis menerima link form pribadi unik (/kpi-form/...) dengan Nama &amp; Jabatan terisi otomatis.</div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="inline-flex items-center gap-2 font-bold text-emerald-800 cursor-pointer">
                    <input type="checkbox" name="kirim_wa" value="1" checked class="rounded border-slate-300 text-emerald-600">
                    <span>📱 Kirim WhatsApp</span>
                </label>
                <label class="inline-flex items-center gap-2 font-bold text-sky-800 cursor-pointer">
                    <input type="checkbox" name="kirim_push" value="1" checked class="rounded border-slate-300 text-sky-600">
                    <span>🔔 Kirim Push Notifikasi &amp; Lonceng</span>
                </label>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Pesan Kustom (Opsional — kosongkan untuk template otomatis)</label>
                <textarea name="pesan_broadcast" rows="3" placeholder="Placeholder tersedia: {nama}, {jabatan}, {unit}, {folder}, {batas}, {link}"
                          class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalKpiBroadcast').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" id="mkbSubmitBtn" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-75 text-white font-extrabold cursor-pointer">
                    <svg id="mkbSubmitSpinner" class="hidden w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span id="mkbSubmitLabel">📢 Kirim Broadcast Sekarang</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL 5: RIWAYAT & PERKEMBANGAN KPI PEGAWAI ==================== -->
<div id="modalKpiHistory" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-6 py-4 bg-indigo-50/80 border-b border-indigo-100 flex items-center justify-between gap-2 shrink-0">
            <div>
                <h3 id="mkh_title" class="text-sm font-extrabold text-slate-900">📈 Riwayat &amp; Perkembangan KPI</h3>
                <p id="mkh_sub" class="text-[11px] text-slate-500">Memuat data...</p>
            </div>
            <div class="flex items-center gap-2">
                <a id="mkh_print_btn" href="#" target="_blank" rel="noopener" data-no-pjax
                   class="hidden px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold">
                    🖨️ Cetak Riwayat
                </a>
                <button type="button" onclick="document.getElementById('modalKpiHistory').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
            </div>
        </div>
        <div id="mkh_body" class="p-6 overflow-y-auto space-y-4 text-xs">
            <div class="py-10 text-center text-slate-400">Memuat riwayat KPI...</div>
        </div>
    </div>
</div>

<!-- ==================== MODAL 6: UPDATE TERBAIK / PENGHARGAAN + KETERANGAN ==================== -->
<?php if (!$isPersonal && ($canApprove || $canNilai || $canFolder)): ?>
<div id="modalKpiAward" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-md shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-amber-50 border-b border-amber-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">🏆 Update Status Terbaik &amp; Keterangan KPI</h3>
                <p id="mkaward_sub" class="text-[11px] text-slate-600 font-semibold"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalKpiAward').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>
        <form id="formModalKpiAward" method="POST" action="<?= url('kelola-kpi/penghargaan/save') ?>" class="kpi-spin-form p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="folder_id" id="mkaward_fid" value="">
            <input type="hidden" name="pegawai_id" id="mkaward_pid" value="">
            <input type="hidden" name="unit" value="<?= e($filters['unit']) ?>">
            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
            <input type="hidden" name="clear_award" id="mkaward_clear" value="0">

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Pilih Cepat Predikat Terbaik (Opsional)</label>
                <div class="flex flex-wrap gap-1.5">
                    <?php foreach (['Terbaik 1', 'Terbaik 2', 'Terbaik 3', 'Guru Terbaik', 'Staff Terbaik', 'Pegawai Teladan', 'Inovasi Terbaik', 'Kedisiplinan Terbaik'] as $presetAw): ?>
                        <button type="button" onclick='setAwardPreset(<?= json_encode($presetAw) ?>)'
                                class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-bold text-[10.5px] cursor-pointer">
                            🏆 <?= e($presetAw) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Status / Gelar Terbaik <span class="text-rose-500">*</span></label>
                <input type="text" name="penghargaan" id="mkaward_label" placeholder="Contoh: Terbaik 1 Unit SD / Guru Terbaik"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-amber-500 font-extrabold text-slate-900">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan / Alasan Penetapan Terbaik</label>
                <textarea name="keterangan_penghargaan" id="mkaward_ket" rows="3"
                          placeholder="Tuliskan keterangan prestasi/catatan mengapa pegawai ini terpilih sebagai Terbaik... (akan tampil di Riwayat KPI & Cetakan)"
                          class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-amber-500"></textarea>
            </div>

            <div class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-[11px] text-indigo-900">
                📌 Data Terbaik &amp; keterangannya otomatis masuk dan tercatat pada menu <strong>Riwayat KPI</strong> serta ikut tercetak pada laporan.
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <button type="button" id="mkaward_btn_clear" onclick="clearKpiAwardSubmit()"
                        class="hidden px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold cursor-pointer">
                    🗑️ Hapus Status
                </button>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" onclick="document.getElementById('modalKpiAward').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold cursor-pointer shadow-xs">🏆 Simpan Terbaik</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const KPI_COLLECT_LINK = <?= json_encode($collectLinkFull, JSON_UNESCAPED_SLASHES) ?>;
const KPI_HISTORY_API_BASE = <?= json_encode(url('kelola-kpi/api/history'), JSON_UNESCAPED_SLASHES) ?>;
const KPI_RIWAYAT_CETAK_BASE = <?= json_encode(url('kelola-kpi/riwayat/cetak'), JSON_UNESCAPED_SLASHES) ?>;
const KPI_SERVER_NOW_MS = <?= KpiModel::nowWitaTimestamp() * 1000 ?>;
const KPI_CLOCK_OFFSET_MS = KPI_SERVER_NOW_MS - Date.now();
const KPI_CAN_RESET = <?= ($canApprove || $canFolder) ? 'true' : 'false' ?>;

function kpiServerNowMs() {
    return Date.now() + KPI_CLOCK_OFFSET_MS;
}

function parseWitaLocalInputMs(val) {
    const clean = String(val || '').trim();
    if (!clean) return NaN;
    if (/^\d{4}-\d{2}-\d{2}$/.test(clean)) {
        return Date.parse(clean + 'T23:59:59+08:00');
    }
    if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(clean)) {
        return Date.parse(clean + ':59+08:00');
    }
    return Date.parse(clean.replace(' ', 'T') + '+08:00');
}

function kpiSetBtnLoading(btn, labelText) {
    if (!btn || btn.dataset.kpiSpinning === '1') return;
    btn.dataset.kpiSpinning = '1';
    if (btn.tagName === 'BUTTON' || btn.tagName === 'INPUT') {
        btn.disabled = true;
    }
    btn.classList.add('opacity-75', 'pointer-events-none');
    const spinSvg = '<svg class="w-3.5 h-3.5 animate-spin shrink-0 inline-block" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';
    const txt = labelText ? ('<span>' + kpiEsc(labelText) + '</span>') : ('<span>' + btn.innerHTML + '</span>');
    btn.innerHTML = '<span class="inline-flex items-center gap-1.5">' + spinSvg + txt + '</span>';
}

function kpiEsc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function copyKpiCollectLink() {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(KPI_COLLECT_LINK).then(() => alert('Link pengumpulan KPI berhasil disalin:\n' + KPI_COLLECT_LINK));
    } else {
        prompt('Salin link pengumpulan KPI berikut:', KPI_COLLECT_LINK);
    }
}

function openFolderModal(existing) {
    const m = document.getElementById('modalKpiFolder');
    if (!m) return;
    document.getElementById('mkf_title').textContent = existing ? 'Ubah Nama / Pengaturan Folder KPI' : 'Buat Folder KPI Baru';
    document.getElementById('mkf_id').value = existing ? existing.id : '';
    document.getElementById('mkf_nama').value = existing ? existing.nama_folder : '';
    document.getElementById('mkf_sem').value = existing ? existing.semester : 'Ganjil';
    document.getElementById('mkf_tahun').value = existing ? existing.tahun : new Date().getFullYear();
    document.getElementById('mkf_unit').value = existing ? existing.unit : (document.getElementById('mkf_unit').options[0]?.value || 'Semua Unit');
    document.getElementById('mkf_status').value = existing ? existing.status : 'aktif';
    document.getElementById('mkf_batas').value = existing ? (existing.batas_tanggal || '') : '';
    document.getElementById('mkf_ket').value = existing ? (existing.keterangan || '') : '';
    const rt = document.getElementById('mkf_return_tab');
    const rf = document.getElementById('mkf_return_fid');
    if (rt && existing && existing.return_tab !== undefined) rt.value = existing.return_tab;
    if (rf && existing && existing.return_folder_id !== undefined) rf.value = existing.return_folder_id;
    m.classList.remove('hidden');
}

function filterDataFolderCards(mode) {
    document.querySelectorAll('.kpi-fl-btn').forEach(btn => {
        const active = (btn.getAttribute('data-fbtn') === mode);
        btn.classList.toggle('bg-primary-600', active);
        btn.classList.toggle('text-white', active);
        if (!active) {
            btn.classList.remove('bg-primary-600', 'text-white');
        }
    });
    document.querySelectorAll('#kpiDataFolderTable .kpi-data-folder-row').forEach(row => {
        const st = row.getAttribute('data-state') || 'locked';
        const show = (mode === 'all') || (mode === st);
        row.classList.toggle('hidden', !show);
    });
}

let mkdContext = { wasAccepting: true, belumKumpul: 0 };

function formatDatetimeLocalValue(dateObj) {
    const pad = n => String(n).padStart(2, '0');
    return dateObj.getFullYear() + '-' + pad(dateObj.getMonth() + 1) + '-' + pad(dateObj.getDate())
        + 'T' + pad(dateObj.getHours()) + ':' + pad(dateObj.getMinutes());
}

function setDeadlinePreset(days) {
    const inp = document.getElementById('mkd_batas');
    if (!inp) return;
    if (days === null) {
        inp.value = '';
    } else {
        const d = new Date(kpiServerNowMs());
        d.setDate(d.getDate() + Number(days));
        d.setHours(23, 59, 0, 0);
        inp.value = formatDatetimeLocalValue(d);
    }
    syncDeadlineModalState();
}

function syncDeadlineModalState() {
    const statusVal = document.getElementById('mkd_status')?.value || 'aktif';
    const batasVal = (document.getElementById('mkd_batas')?.value || '').trim();
    const expiredWarn = document.getElementById('mkd_expired_warn');
    const autoWaBox = document.getElementById('mkd_autowa_box');
    const autoWaCb = document.getElementById('mkd_autowa_cb');
    const lbl = document.getElementById('mkdSubmitLabel');

    let isFutureOrNoLimit = true;
    if (batasVal !== '') {
        const parsedMs = parseWitaLocalInputMs(batasVal);
        if (!isNaN(parsedMs) && parsedMs <= kpiServerNowMs()) {
            isFutureOrNoLimit = false;
        }
    }

    const showExpiredWarn = (statusVal === 'aktif' && !isFutureOrNoLimit);
    const isNowAccepting = (statusVal === 'aktif' && isFutureOrNoLimit);
    const willReopen = (!mkdContext.wasAccepting && isNowAccepting);

    if (expiredWarn) expiredWarn.classList.toggle('hidden', !showExpiredWarn);
    if (autoWaBox) autoWaBox.classList.toggle('hidden', !willReopen);
    if (lbl) {
        if (willReopen && autoWaCb && autoWaCb.checked && mkdContext.belumKumpul > 0) {
            lbl.textContent = '🔓 Buka Link & Kirim WA';
        } else if (willReopen) {
            lbl.textContent = '🔓 Simpan & Buka Link';
        } else {
            lbl.textContent = '💾 Simpan Batas Waktu';
        }
    }
}

function openDeadlineModal(d) {
    const m = document.getElementById('modalKpiDeadline');
    if (!m || !d) return;
    mkdContext = {
        wasAccepting: Boolean(d.is_accepting),
        belumKumpul: Number(d.belum_kumpul || 0),
    };
    document.getElementById('mkd_id').value = d.id || '';
    document.getElementById('mkd_return_tab').value = d.return_tab || 'data';
    document.getElementById('mkd_return_fid').value = d.return_folder_id !== undefined ? d.return_folder_id : 0;
    document.getElementById('mkd_sub').textContent = `${d.nama_folder || ''} • Unit: ${d.unit || 'Semua Unit'}`;
    document.getElementById('mkd_curr_state').textContent = d.is_accepting
        ? '🟢 Aktif Menerima'
        : (d.is_expired ? '⏰ Waktu Habis (Link Terkunci)' : '🔒 Ditutup');
    document.getElementById('mkd_belum_count').textContent = mkdContext.belumKumpul + ' pegawai';
    document.getElementById('mkd_autowa_target').textContent = String(mkdContext.belumKumpul);

    const statusEl = document.getElementById('mkd_status');
    const batasEl = document.getElementById('mkd_batas');
    const cbEl = document.getElementById('mkd_autowa_cb');
    if (cbEl) cbEl.checked = true;

    if (d.suggest_reopen) {
        if (statusEl) statusEl.value = 'aktif';
        let initBatas = d.batas_tanggal || '';
        const parsedMs = initBatas ? parseWitaLocalInputMs(initBatas) : NaN;
        if (!initBatas || (!isNaN(parsedMs) && parsedMs <= kpiServerNowMs())) {
            const next3 = new Date(kpiServerNowMs());
            next3.setDate(next3.getDate() + 3);
            next3.setHours(23, 59, 0, 0);
            initBatas = formatDatetimeLocalValue(next3);
        }
        if (batasEl) batasEl.value = initBatas;
    } else {
        if (statusEl) statusEl.value = d.status || 'aktif';
        if (batasEl) batasEl.value = d.batas_tanggal || '';
    }

    syncDeadlineModalState();
    m.classList.remove('hidden');
}

let currentBroadcastPersonalLink = '';

function copyPersonalKpiLink(linkUrl, nama) {
    if (!linkUrl) return;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(linkUrl).then(() => alert(`Link Form KPI Pribadi untuk ${nama} berhasil disalin:\n${linkUrl}`));
    } else {
        prompt(`Salin Link Form KPI Pribadi untuk ${nama}:`, linkUrl);
    }
}

function copyCurrentBroadcastLink() {
    const targetUrl = currentBroadcastPersonalLink || KPI_COLLECT_LINK;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(targetUrl).then(() => alert('Link berhasil disalin:\n' + targetUrl));
    } else {
        prompt('Salin link berikut:', targetUrl);
    }
}

function openBroadcastModal() {
    clearSingleBroadcastTarget();
    const m = document.getElementById('modalKpiBroadcast');
    if (!m) return;
    const unitRadio = m.querySelector('input[name="broadcast_scope"][value="unit"]');
    if (unitRadio) unitRadio.checked = true;
    toggleBroadcastScope();
    m.classList.remove('hidden');
}

function openBroadcastModalForPegawai(d) {
    const m = document.getElementById('modalKpiBroadcast');
    if (!m || !d) return;
    const indRadio = m.querySelector('input[name="broadcast_scope"][value="individual"]');
    if (indRadio) indRadio.checked = true;
    document.getElementById('mkb_single_pid').value = d.pegawai_id || '';
    document.getElementById('mkb_single_info').textContent = `${d.nama || ''} • ${d.jabatan_penugasan || '-'} (${d.unit_penugasan || '-'})${d.no_wa ? ' • WA: ' + d.no_wa : ' • Belum ada No WA'}`;
    document.getElementById('mkb_single_banner')?.classList.remove('hidden');
    currentBroadcastPersonalLink = d.form_url || '';
    const linkPrev = document.getElementById('mkb_link_preview');
    const linkLbl = document.getElementById('mkb_link_label');
    if (linkPrev) {
        linkPrev.textContent = currentBroadcastPersonalLink || 'Link form pribadi akan dibuat otomatis saat dikirim.';
    }
    if (linkLbl) {
        linkLbl.textContent = `Link Form Pribadi — ${d.nama || 'Pegawai'}`;
    }
    m.querySelectorAll('.mkb-peg-cb').forEach(cb => {
        cb.checked = (String(cb.value) === String(d.pegawai_id));
    });
    updateBroadcastSelectedCount();
    toggleBroadcastScope();
    m.classList.remove('hidden');
}

function clearSingleBroadcastTarget() {
    const sp = document.getElementById('mkb_single_pid');
    if (sp) sp.value = '';
    currentBroadcastPersonalLink = '';
    const linkPrev = document.getElementById('mkb_link_preview');
    const linkLbl = document.getElementById('mkb_link_label');
    if (linkPrev) linkPrev.textContent = 'Setiap pegawai otomatis menerima link form pribadi unik (/kpi-form/...) dengan Nama & Jabatan terisi otomatis.';
    if (linkLbl) linkLbl.textContent = 'Link Form Pribadi (Unik Per Pegawai)';
    document.getElementById('mkb_single_banner')?.classList.add('hidden');
    toggleBroadcastScope();
}

function toggleBroadcastScope() {
    const m = document.getElementById('modalKpiBroadcast');
    if (!m) return;
    const scope = m.querySelector('input[name="broadcast_scope"]:checked')?.value || 'unit';
    const hasSingle = !!(document.getElementById('mkb_single_pid')?.value);
    document.getElementById('mkb_unit_wrap')?.classList.toggle('hidden', scope !== 'unit');
    document.getElementById('mkb_individual_wrap')?.classList.toggle('hidden', scope !== 'individual' || hasSingle);
    if (scope === 'unit') {
        const sp = document.getElementById('mkb_single_pid');
        if (sp) sp.value = '';
        document.getElementById('mkb_single_banner')?.classList.add('hidden');
    }
}

function filterBroadcastPegawai() {
    const q = (document.getElementById('mkb_search_peg')?.value || '').trim().toLowerCase();
    document.querySelectorAll('#mkb_pegawai_list .mkb-peg-item').forEach(el => {
        const hay = el.getAttribute('data-search') || '';
        el.classList.toggle('hidden', q !== '' && !hay.includes(q));
    });
}

function updateBroadcastSelectedCount() {
    const cnt = document.querySelectorAll('#mkb_pegawai_list .mkb-peg-cb:checked').length;
    const el = document.getElementById('mkb_selected_count');
    if (el) el.textContent = cnt + ' dipilih';
}

function selectBroadcastPegawaiMode(mode) {
    document.querySelectorAll('#mkb_pegawai_list .mkb-peg-item').forEach(row => {
        const cb = row.querySelector('.mkb-peg-cb');
        if (!cb) return;
        const isHidden = row.classList.contains('hidden');
        const st = row.getAttribute('data-status') || '';
        if (mode === 'all') {
            if (!isHidden) cb.checked = true;
        } else if (mode === 'pending') {
            if (!isHidden) cb.checked = (st === 'belum' || st === 'ditolak');
        } else {
            cb.checked = false;
        }
    });
    updateBroadcastSelectedCount();
}

function toggleAllTableKpiRows(checked) {
    document.querySelectorAll('.kpi-row-cb').forEach(cb => { cb.checked = checked; });
    syncTableBroadcastBar();
}

function clearTableBroadcastSelection() {
    const allCb = document.getElementById('kpiCheckAll');
    if (allCb) allCb.checked = false;
    toggleAllTableKpiRows(false);
}

function syncTableBroadcastBar() {
    const checked = document.querySelectorAll('.kpi-row-cb:checked');
    const bar = document.getElementById('kpiBulkBar');
    const cntEl = document.getElementById('kpiBulkCount');
    if (cntEl) cntEl.textContent = String(checked.length);
    if (bar) {
        bar.classList.toggle('hidden', checked.length === 0);
        bar.classList.toggle('flex', checked.length > 0);
    }
}

function openBroadcastModalForSelectedRows() {
    const ids = Array.from(document.querySelectorAll('.kpi-row-cb:checked')).map(cb => String(cb.value));
    if (ids.length === 0) {
        alert('Centang minimal 1 pegawai pada tabel terlebih dahulu.');
        return;
    }
    clearSingleBroadcastTarget();
    const m = document.getElementById('modalKpiBroadcast');
    if (!m) return;
    const indRadio = m.querySelector('input[name="broadcast_scope"][value="individual"]');
    if (indRadio) indRadio.checked = true;
    m.querySelectorAll('.mkb-peg-cb').forEach(cb => {
        cb.checked = ids.includes(String(cb.value));
    });
    updateBroadcastSelectedCount();
    toggleBroadcastScope();
    m.classList.remove('hidden');
}

function openSubmitKpiModal(d) {
    const m = document.getElementById('modalKpiSubmit');
    if (!m || !d) return;
    document.getElementById('mks_folder_id').value = d.folder_id || '';
    document.getElementById('mks_pegawai_id').value = d.pegawai_id || '';
    const jabatanTxt = d.jabatan_penugasan || '-';
    const unitTxt = d.unit_penugasan || '-';
    document.getElementById('mks_sub').textContent = `Folder: ${d.folder_nama || ''}`;
    const namaEl = document.getElementById('mks_nama_display');
    if (namaEl) namaEl.value = d.nama || '';
    const jabEl = document.getElementById('mks_jabatan_display');
    if (jabEl) jabEl.value = `${jabatanTxt} (${unitTxt})`;

    document.getElementById('mks_link').value = d.file_link || '';
    document.getElementById('mks_catatan').value = d.catatan_pegawai || '';
    const nilaiEl = document.getElementById('mks_nilai');
    if (nilaiEl) {
        nilaiEl.value = (d.nilai_kpi !== null && d.nilai_kpi !== undefined) ? d.nilai_kpi : '';
        updatePredikatBadge(nilaiEl, 'mks_predikat_badge');
    }

    const pdfInfo = document.getElementById('mks_existing_pdf');
    if (pdfInfo) {
        if (d.file_pdf_nama) {
            pdfInfo.textContent = '✓ PDF tersimpan saat ini: ' + d.file_pdf_nama + ' (upload file baru untuk mengganti)';
            pdfInfo.classList.remove('hidden');
        } else {
            pdfInfo.classList.add('hidden');
        }
    }

    const rejBox = document.getElementById('mks_reject_alert');
    if (rejBox) {
        if (d.alasan_penolakan) {
            rejBox.innerHTML = '<strong>⚠️ Alasan Penolakan Sebelumnya:</strong> ' + kpiEsc(d.alasan_penolakan);
            rejBox.classList.remove('hidden');
        } else {
            rejBox.classList.add('hidden');
        }
    }
    m.classList.remove('hidden');
}

let mkaViewerState = {
    submissionId: 0,
    folderId: 0,
    nama: '',
    canvaUrl: '',
    canvaEmbedUrl: '',
    isCanva: false,
    pdfUrl: '',
    pdfDownloadUrl: '',
    activeMode: '',
    loadTimer: null,
};

function buildSmartEmbedUrl(rawUrl) {
    const str = String(rawUrl || '').trim();
    if (!str) return '';
    try {
        const u = new URL(str);
        if (u.hostname.toLowerCase().includes('canva.com')) {
            if (/\/design\//i.test(u.pathname)) {
                if (/\/(edit|watch)$/i.test(u.pathname)) {
                    u.pathname = u.pathname.replace(/\/(edit|watch)$/i, '/view');
                } else if (!/\/view$/i.test(u.pathname)) {
                    u.pathname = u.pathname.replace(/\/+$/, '') + '/view';
                }
            }
            if (!u.searchParams.has('embed')) {
                u.searchParams.set('embed', '');
            }
            return u.toString().replace(/\?embed=$/, '?embed').replace(/&embed=$/, '&embed');
        }
        if (u.hostname.toLowerCase().includes('drive.google.com')) {
            const m = u.pathname.match(/\/file\/d\/([^/]+)/);
            if (m && m[1]) {
                return 'https://drive.google.com/file/d/' + m[1] + '/preview';
            }
        }
    } catch (e) {}
    return str;
}

function hideMkaPreviewSpinner() {
    if (mkaViewerState.loadTimer) {
        clearTimeout(mkaViewerState.loadTimer);
        mkaViewerState.loadTimer = null;
    }
    const sp = document.getElementById('mka_preview_spinner');
    if (sp) sp.classList.add('hidden');
}

function switchApprovePreviewMode(mode) {
    mkaViewerState.activeMode = mode;
    const tabCanva = document.getElementById('mka_tab_canva');
    const tabPdf = document.getElementById('mka_tab_pdf');
    if (tabCanva) {
        tabCanva.className = (mode === 'canva')
            ? 'px-3 py-1.5 rounded-xl text-xs font-extrabold cursor-pointer border bg-violet-600 text-white border-violet-600 shadow-xs'
            : 'px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer border bg-white text-violet-700 border-violet-200 hover:bg-violet-50';
    }
    if (tabPdf) {
        tabPdf.className = (mode === 'pdf')
            ? 'px-3 py-1.5 rounded-xl text-xs font-extrabold cursor-pointer border bg-rose-600 text-white border-rose-600 shadow-xs'
            : 'px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer border bg-white text-rose-700 border-rose-200 hover:bg-rose-50';
    }

    const iframe = document.getElementById('mka_preview_iframe');
    const sp = document.getElementById('mka_preview_spinner');
    const spTxt = document.getElementById('mka_preview_spinner_txt');
    const hint = document.getElementById('mka_preview_hint');
    if (!iframe) return;

    const targetSrc = (mode === 'canva')
        ? mkaViewerState.canvaEmbedUrl
        : (mkaViewerState.pdfUrl ? (mkaViewerState.pdfUrl + '#toolbar=1&navpanes=0') : '');

    if (sp) sp.classList.remove('hidden');
    if (spTxt) {
        spTxt.textContent = (mode === 'canva')
            ? (mkaViewerState.isCanva ? 'Membuka pratinjau desain Canva...' : 'Membuka pratinjau tautan KPI...')
            : 'Memuat pratinjau file PDF...';
    }
    if (hint) {
        hint.innerHTML = (mode === 'canva')
            ? 'Tautan Canva/dokumen otomatis dibuka. Jika desain diatur privat oleh pembuat, klik tombol <strong>Buka Canva di Tab Baru ↗</strong> di atas.'
            : 'Jika pratinjau PDF tidak muncul di browser HP, klik tombol <strong>Buka PDF di Tab Baru ↗</strong> atau <strong>Unduh PDF</strong> di atas.';
    }

    if (mkaViewerState.loadTimer) clearTimeout(mkaViewerState.loadTimer);
    mkaViewerState.loadTimer = setTimeout(hideMkaPreviewSpinner, 5000);
    iframe.src = targetSrc || 'about:blank';
}

function resetApprovePreviewViewer() {
    const iframe = document.getElementById('mka_preview_iframe');
    const sp = document.getElementById('mka_preview_spinner');
    const spTxt = document.getElementById('mka_preview_spinner_txt');
    if (!iframe) return;
    if (sp) sp.classList.remove('hidden');
    if (spTxt) spTxt.textContent = 'Mereset & memuat ulang penampil...';
    iframe.src = 'about:blank';
    const modeToReload = mkaViewerState.activeMode || (mkaViewerState.canvaEmbedUrl ? 'canva' : 'pdf');
    setTimeout(() => switchApprovePreviewMode(modeToReload), 120);
}

function triggerResetInspectedSubmission(btnEl) {
    const f = document.getElementById('formModalKpiResetSub');
    if (!f || !mkaViewerState.submissionId) return;
    if (!confirm(`Reset data pengumpulan KPI milik ${mkaViewerState.nama || 'pegawai ini'} kembali ke Belum Kumpul?\n(Gunakan fitur ini untuk membersihkan data test / upload ulang)`)) {
        return;
    }
    if (btnEl) kpiSetBtnLoading(btnEl, 'Mereset...');
    f.submit();
}

function closeApproveKpiModal() {
    const m = document.getElementById('modalKpiApprove');
    const iframe = document.getElementById('mka_preview_iframe');
    hideMkaPreviewSpinner();
    if (iframe) {
        iframe.src = 'about:blank';
    }
    if (m) m.classList.add('hidden');
}

function openApproveKpiModal(d) {
    const m = document.getElementById('modalKpiApprove');
    if (!m || !d) return;
    document.getElementById('mka_sub_id').value = d.submission_id || '';
    document.getElementById('mka_folder_id').value = d.folder_id || '';
    const mkrSub = document.getElementById('mkr_sub_id');
    const mkrFid = document.getElementById('mkr_folder_id');
    if (mkrSub) mkrSub.value = d.submission_id || '';
    if (mkrFid) mkrFid.value = d.folder_id || '';

    document.getElementById('mka_sub').textContent = `${d.nama || ''} • Unit: ${d.unit_penugasan || '-'}`;
    document.getElementById('mka_nilai').value = (d.nilai_kpi !== null && d.nilai_kpi !== undefined) ? d.nilai_kpi : '';
    document.getElementById('mka_catatan').value = d.catatan_penilai || '';
    document.getElementById('mka_alasan').value = '';

    const radios = m.querySelectorAll('input[name="keputusan"]');
    radios.forEach(r => { r.checked = (r.value === 'disetujui'); });
    toggleRejectReasonBox();

    const rawLink = String(d.file_link || '').trim();
    const isCanva = rawLink.toLowerCase().includes('canva.com');
    const pdfUrl = String(d.file_pdf_url || '').trim();
    const dlUrl = d.file_pdf_download_url || (pdfUrl ? (pdfUrl + (pdfUrl.includes('?') ? '&' : '?') + 'download=1') : '');

    mkaViewerState = {
        submissionId: Number(d.submission_id || 0),
        folderId: Number(d.folder_id || 0),
        nama: String(d.nama || ''),
        canvaUrl: rawLink,
        canvaEmbedUrl: rawLink ? buildSmartEmbedUrl(rawLink) : '',
        isCanva: isCanva,
        pdfUrl: pdfUrl,
        pdfDownloadUrl: dlUrl,
        activeMode: rawLink ? 'canva' : (pdfUrl ? 'pdf' : ''),
        loadTimer: null,
    };

    const prev = document.getElementById('mka_files_preview');
    if (prev) {
        let html = '<div class="flex flex-wrap items-center justify-between gap-2">';
        html += '<div class="font-bold text-slate-700">Lampiran Pemeriksaan KPI:</div>';
        if (mkaViewerState.activeMode) {
            html += '<div class="flex flex-wrap items-center gap-1.5">';
            html += '<button type="button" onclick="resetApprovePreviewViewer()" class="px-2.5 py-1 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold text-[11px] cursor-pointer" title="Muat ulang penampil Canva/PDF">🔄 Reset Penampil</button>';
            if (KPI_CAN_RESET && mkaViewerState.submissionId > 0) {
                html += '<button type="button" onclick="triggerResetInspectedSubmission(this)" class="px-2.5 py-1 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] cursor-pointer" title="Hapus data kiriman test pegawai ini & kembalikan ke Belum Kumpul">🧹 Reset Data Test</button>';
            }
            html += '</div>';
        }
        html += '</div>';

        html += '<div class="flex flex-wrap items-center gap-2 pt-1">';
        if (rawLink && pdfUrl) {
            html += `<button type="button" id="mka_tab_canva" onclick="switchApprovePreviewMode('canva')" class="px-3 py-1.5 rounded-xl text-xs font-extrabold cursor-pointer border">${isCanva ? '🎨 Pratinjau Canva' : '🔗 Pratinjau Link'}</button>`;
            html += `<button type="button" id="mka_tab_pdf" onclick="switchApprovePreviewMode('pdf')" class="px-3 py-1.5 rounded-xl text-xs font-bold cursor-pointer border">📄 Pratinjau PDF</button>`;
        }
        if (rawLink) {
            html += `<a href="${kpiEsc(rawLink)}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-xl ${isCanva ? 'bg-violet-50 hover:bg-violet-100 text-violet-700 border-violet-200' : 'bg-sky-50 hover:bg-sky-100 text-sky-700 border-sky-200'} border font-bold">${isCanva ? '🎨 Buka Canva di Tab Baru ↗' : '🔗 Buka Link di Tab Baru ↗'}</a>`;
        }
        if (pdfUrl) {
            html += `<a href="${kpiEsc(pdfUrl)}" target="_blank" rel="noopener" data-no-pjax class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold">📄 Buka PDF di Tab Baru (${kpiEsc(d.file_pdf_nama || 'File PDF')}) ↗</a>`;
            html += `<a href="${kpiEsc(dlUrl)}" data-no-pjax class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold">⬇️ Unduh PDF</a>`;
        }
        if (!pdfUrl && !rawLink) {
            html += '<span class="text-slate-400">Belum ada lampiran file/link.</span>';
        }
        html += '</div>';

        if (mkaViewerState.activeMode) {
            html += `
                <div class="relative mt-2 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100">
                    <div id="mka_preview_spinner" class="absolute inset-0 z-10 bg-white/85 backdrop-blur-xs flex flex-col items-center justify-center gap-2 text-slate-600 text-xs font-bold">
                        <svg class="w-7 h-7 animate-spin text-primary-600" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                        <span id="mka_preview_spinner_txt">Memuat pratinjau...</span>
                    </div>
                    <iframe id="mka_preview_iframe" onload="hideMkaPreviewSpinner()" src="about:blank" allow="fullscreen" class="w-full h-[360px] sm:h-[440px] bg-white border-0" title="Pratinjau Lampiran KPI"></iframe>
                    <div id="mka_preview_hint" class="px-3 py-1.5 bg-slate-50 border-t border-slate-200 text-[10.5px] text-slate-500"></div>
                </div>
            `;
        }
        if (d.catatan_pegawai) {
            html += `<div class="text-[11px] text-slate-600 italic pt-1">Catatan pegawai: "${kpiEsc(d.catatan_pegawai)}"</div>`;
        }
        prev.innerHTML = html;

        if (mkaViewerState.activeMode) {
            switchApprovePreviewMode(mkaViewerState.activeMode);
        }
    }

    m.classList.remove('hidden');
}

function toggleRejectReasonBox() {
    const sel = document.querySelector('#modalKpiApprove input[name="keputusan"]:checked')?.value;
    const rejWrap = document.getElementById('mka_reject_wrap');
    const alasanEl = document.getElementById('mka_alasan');
    const isRej = (sel === 'ditolak');
    if (rejWrap) rejWrap.classList.toggle('hidden', !isRej);
    if (alasanEl) alasanEl.required = isRej;
}

function updatePredikatBadge(inputEl, badgeId) {
    const badge = document.getElementById(badgeId);
    if (!badge) return;
    const raw = String(inputEl.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(parseFloat(raw))) {
        badge.textContent = '-';
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border bg-slate-100 text-slate-500 border-slate-200';
        return;
    }
    const v = parseFloat(raw);
    if (v < 1 || v > 4) {
        badge.textContent = 'Harus 1–4';
        badge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border bg-rose-100 text-rose-800 border-rose-300';
        return;
    }
    let lbl = 'Kurang', cls = 'bg-rose-100 text-rose-800 border-rose-200';
    if (v >= 3.50) { lbl = 'Sangat Baik'; cls = 'bg-emerald-100 text-emerald-800 border-emerald-200'; }
    else if (v >= 3.00) { lbl = 'Baik'; cls = 'bg-sky-100 text-sky-800 border-sky-200'; }
    else if (v >= 2.00) { lbl = 'Cukup'; cls = 'bg-amber-100 text-amber-800 border-amber-200'; }
    badge.textContent = lbl;
    badge.className = 'inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border ' + cls;
}

document.addEventListener('DOMContentLoaded', () => {
    const mksForm = document.getElementById('formModalKpiSubmit');
    if (mksForm) {
        mksForm.addEventListener('submit', (e) => {
            const errEl = document.getElementById('mks_client_error');
            if (errEl) { errEl.classList.add('hidden'); errEl.textContent = ''; }
            const raw = String(document.getElementById('mks_nilai')?.value || '').trim().replace(',', '.');
            if (raw !== '') {
                const v = Number(raw);
                if (isNaN(v) || v < 1 || v > 4) {
                    e.preventDefault();
                    if (errEl) {
                        errEl.textContent = '⚠️ Nilai KPI harus berada pada rentang 1 sampai 4 (contoh: 3.75 atau 3,75).';
                        errEl.classList.remove('hidden');
                    }
                    document.getElementById('mks_nilai')?.focus();
                    return;
                }
            }
            const btn = document.getElementById('mksSubmitBtn');
            const sp = document.getElementById('mksSubmitSpinner');
            const lbl = document.getElementById('mksSubmitLabel');
            if (btn) btn.disabled = true;
            if (sp) sp.classList.remove('hidden');
            if (lbl) lbl.textContent = 'Mengirim data & file KPI...';
        });
    }
    const mkbForm = document.querySelector('#modalKpiBroadcast form');
    if (mkbForm) {
        mkbForm.addEventListener('submit', () => {
            const btn = document.getElementById('mkbSubmitBtn');
            const sp = document.getElementById('mkbSubmitSpinner');
            const lbl = document.getElementById('mkbSubmitLabel');
            if (btn) btn.disabled = true;
            if (sp) sp.classList.remove('hidden');
            if (lbl) lbl.textContent = 'Mengirim broadcast... Mohon tunggu';
        });
    }
    const mkdForm = document.getElementById('formModalKpiDeadline');
    if (mkdForm) {
        const cb = document.getElementById('mkd_autowa_cb');
        if (cb) cb.addEventListener('change', syncDeadlineModalState);
        mkdForm.addEventListener('submit', () => {
            const btn = document.getElementById('mkdSubmitBtn');
            const sp = document.getElementById('mkdSubmitSpinner');
            const lbl = document.getElementById('mkdSubmitLabel');
            if (btn) btn.disabled = true;
            if (sp) sp.classList.remove('hidden');
            if (lbl) lbl.textContent = 'Menyimpan & memproses...';
        });
    }
    document.querySelectorAll('form.kpi-spin-form').forEach(f => {
        f.addEventListener('submit', (e) => {
            const btn = e.submitter || f.querySelector('button[type="submit"], input[type="submit"]');
            if (btn) kpiSetBtnLoading(btn, 'Memproses...');
        });
    });
    document.querySelectorAll('a.kpi-spin-link').forEach(a => {
        a.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0 || a.target === '_blank') return;
            kpiSetBtnLoading(a, 'Membuka...');
        });
    });
});

async function openKpiHistoryModal(pegawaiId) {
    const m = document.getElementById('modalKpiHistory');
    const body = document.getElementById('mkh_body');
    const title = document.getElementById('mkh_title');
    const sub = document.getElementById('mkh_sub');
    const printBtn = document.getElementById('mkh_print_btn');
    if (!m || !body) return;

    title.textContent = '📈 Riwayat & Perkembangan KPI';
    sub.textContent = 'Memuat data...';
    if (printBtn) {
        printBtn.href = `${KPI_RIWAYAT_CETAK_BASE}?pegawai_id=${pegawaiId}`;
        printBtn.classList.remove('hidden');
    }
    body.innerHTML = '<div class="py-10 text-center text-slate-400">Memuat riwayat & perkembangan KPI...</div>';
    m.classList.remove('hidden');

    try {
        const res = await fetch(`${KPI_HISTORY_API_BASE}/${pegawaiId}?_=${Date.now()}`, { cache: 'no-store' });
        const json = await res.json();
        if (!json.success) {
            body.innerHTML = `<div class="py-8 text-center text-rose-600 font-bold">${kpiEsc(json.message || 'Gagal memuat riwayat.')}</div>`;
            return;
        }
        const peg = json.pegawai || {};
        const st = json.stats || {};
        const tl = Array.isArray(json.timeline) ? json.timeline : [];
        const logs = Array.isArray(json.logs) ? json.logs : [];

        title.textContent = `📈 Perkembangan KPI — ${peg.nama_tampil || 'Pegawai'}`;
        sub.textContent = `${peg.unit_penugasan || '-'} • ${peg.jabatan_penugasan || '-'}`;

        const grTxt = (st.growth === null || st.growth === undefined)
            ? '-'
            : ((st.growth >= 0 ? '+' : '') + Number(st.growth).toFixed(2));
        const grCls = (st.growth === null || st.growth === undefined) ? 'text-slate-500' : (st.growth >= 0 ? 'text-emerald-600' : 'text-rose-600');

        let chartHtml = '';
        const scored = tl.filter(x => x.nilai_num !== null && x.nilai_num !== undefined);
        if (scored.length > 0) {
            const w = 520, h = 150, pl = 34, pr = 16, pt = 18, pb = 32;
            const pw = w - pl - pr, ph = h - pt - pb;
            const pts = scored.map((item, i) => {
                const cx = scored.length === 1 ? (pl + pw / 2) : (pl + (i / (scored.length - 1)) * pw);
                const cy = pt + ph - (Math.max(0, Math.min(4, Number(item.nilai_num))) / 4) * ph;
                return { cx, cy, val: Number(item.nilai_num), label: item.nama_folder };
            });
            const poly = pts.map(p => `${p.cx.toFixed(1)},${p.cy.toFixed(1)}`).join(' ');
            chartHtml = `
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] font-extrabold text-slate-700 mb-2">Grafik Perkembangan Nilai KPI (Skala 1–4)</div>
                    <svg viewBox="0 0 ${w} ${h}" class="w-full h-36">
                        ${[1, 2, 3, 4].map(g => {
                            const y = pt + ph - (g / 4) * ph;
                            return `<line x1="${pl}" y1="${y}" x2="${w - pr}" y2="${y}" stroke="#cbd5e1" stroke-dasharray="3,3"/><text x="${pl - 6}" y="${y + 3}" text-anchor="end" font-size="9" fill="#94a3b8">${g}.0</text>`;
                        }).join('')}
                        ${pts.length >= 2 ? `<polyline fill="none" stroke="#0284c7" stroke-width="2.5" points="${poly}" />` : ''}
                        ${pts.map(p => `
                            <circle cx="${p.cx.toFixed(1)}" cy="${p.cy.toFixed(1)}" r="4.5" fill="#fff" stroke="#0284c7" stroke-width="2.5"/>
                            <text x="${p.cx.toFixed(1)}" y="${(p.cy - 8).toFixed(1)}" text-anchor="middle" font-size="10" font-weight="800" fill="#0f172a">${p.val.toFixed(2)}</text>
                            <text x="${p.cx.toFixed(1)}" y="${h - 10}" text-anchor="middle" font-size="9" fill="#475569">${kpiEsc(String(p.label).slice(0, 14))}</text>
                        `).join('')}
                    </svg>
                </div>
            `;
        }

        const tlRows = tl.length ? tl.slice().reverse().map(item => `
            <tr class="border-b border-slate-100">
                <td class="py-2 px-2.5 font-bold text-slate-900">
                    <div>${kpiEsc(item.nama_folder)}</div>
                    <div class="text-[10px] font-normal text-slate-400">${kpiEsc(item.tahun || '')} &bull; ${kpiEsc(item.semester || '')}</div>
                    ${item.penghargaan ? `<div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-extrabold">🏆 ${kpiEsc(item.penghargaan)}</div>${item.keterangan_penghargaan ? `<div class="text-[10px] text-amber-800 mt-0.5 font-normal">${kpiEsc(item.keterangan_penghargaan)}</div>` : ''}` : ''}
                </td>
                <td class="py-2 px-2.5 text-center font-mono font-black">
                    <div>${item.nilai_num !== null ? Number(item.nilai_num).toFixed(2) : '-'}</div>
                    ${item.predikat ? `<div class="text-[9.5px] font-bold text-slate-500">${kpiEsc(item.predikat)}</div>` : ''}
                </td>
                <td class="py-2 px-2.5 text-center font-mono font-bold ${item.delta === null ? 'text-slate-400' : (item.delta >= 0 ? 'text-emerald-600' : 'text-rose-600')}">
                    ${item.delta === null ? '-' : ((item.delta >= 0 ? '▲ +' : '▼ ') + Number(item.delta).toFixed(2))}
                </td>
                <td class="py-2 px-2.5 space-x-1.5 whitespace-nowrap">
                    ${item.file_pdf_url ? `<a href="${kpiEsc(item.file_pdf_url)}" target="_blank" class="text-rose-700 font-bold hover:underline">📄 PDF</a>` : ''}
                    ${item.file_link ? `<a href="${kpiEsc(item.file_link)}" target="_blank" rel="noopener" class="${String(item.file_link).toLowerCase().includes('canva.com') ? 'text-violet-700' : 'text-sky-700'} font-bold hover:underline">${String(item.file_link).toLowerCase().includes('canva.com') ? '🎨 Canva' : '🔗 Link'}</a>` : ''}
                </td>
                <td class="py-2 px-2.5 uppercase font-bold text-[10px]">${kpiEsc(item.status)}</td>
            </tr>
        `).join('') : '<tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada riwayat pengumpulan KPI.</td></tr>';

        const logItems = logs.length ? logs.slice(0, 12).map(l => `
            <div class="flex items-start justify-between gap-2 py-1.5 border-b border-slate-100 text-[11px]">
                <div>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold uppercase text-[9.5px]">${kpiEsc(l.aksi)}</span>
                    <span class="text-slate-700 ml-1">${kpiEsc(l.keterangan || '-')}</span>
                    <div class="text-[10px] text-slate-400">Oleh: ${kpiEsc(l.actor_nama || '-')} • ${kpiEsc(l.nama_folder || '')}</div>
                </div>
                <span class="text-[10px] text-slate-400 shrink-0">${kpiEsc(l.waktu_fmt || '')}</span>
            </div>
        `).join('') : '<div class="text-slate-400 text-center py-3">Belum ada log aktivitas.</div>';

        body.innerHTML = `
            <div class="grid grid-cols-4 gap-2.5 text-center">
                <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200"><div class="text-[10px] text-slate-400 font-bold">Periode</div><div class="text-lg font-black text-slate-900">${st.total_periode || 0}</div></div>
                <div class="p-2.5 rounded-2xl bg-sky-50 border border-sky-200"><div class="text-[10px] text-sky-600 font-bold">Rata-rata</div><div class="text-lg font-black text-sky-800">${st.avg_nilai !== null && st.avg_nilai !== undefined ? Number(st.avg_nilai).toFixed(2) : '-'}</div></div>
                <div class="p-2.5 rounded-2xl bg-emerald-50 border border-emerald-200"><div class="text-[10px] text-emerald-600 font-bold">Tertinggi</div><div class="text-lg font-black text-emerald-800">${st.best_nilai !== null && st.best_nilai !== undefined ? Number(st.best_nilai).toFixed(2) : '-'}</div></div>
                <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200"><div class="text-[10px] text-slate-400 font-bold">Tumbuh</div><div class="text-lg font-black ${grCls}">${grTxt}</div></div>
            </div>
            ${chartHtml}
            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                <table class="w-full text-left border-collapse text-[11px]">
                    <thead><tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase text-slate-500"><th class="py-2 px-2.5">Folder</th><th class="py-2 px-2.5 text-center">Nilai</th><th class="py-2 px-2.5 text-center">Delta</th><th class="py-2 px-2.5">Lampiran</th><th class="py-2 px-2.5">Status</th></tr></thead>
                    <tbody>${tlRows}</tbody>
                </table>
            </div>
            <div class="space-y-1">
                <div class="text-[11px] font-extrabold text-slate-700">Log Aktivitas Terbaru</div>
                <div class="bg-slate-50 rounded-2xl border border-slate-200 px-3 py-1.5">${logItems}</div>
            </div>
        `;
    } catch (e) {
        body.innerHTML = `<div class="py-8 text-center text-rose-600">Kesalahan jaringan: ${kpiEsc(e.message)}</div>`;
    }
}

function openKpiAwardModal(d) {
    const m = document.getElementById('modalKpiAward');
    if (!m || !d) return;
    document.getElementById('mkaward_fid').value = d.folder_id || '';
    document.getElementById('mkaward_pid').value = d.pegawai_id || '';
    document.getElementById('mkaward_clear').value = '0';
    document.getElementById('mkaward_sub').textContent = `${d.nama || ''} • ${d.unit_penugasan || '-'} (${d.folder_nama || ''})`;
    document.getElementById('mkaward_label').value = d.penghargaan || '';
    document.getElementById('mkaward_ket').value = d.keterangan_penghargaan || '';

    const clrBtn = document.getElementById('mkaward_btn_clear');
    if (clrBtn) {
        clrBtn.classList.toggle('hidden', !d.penghargaan);
    }
    m.classList.remove('hidden');
}

function setAwardPreset(label) {
    const inp = document.getElementById('mkaward_label');
    if (inp) {
        inp.value = label;
        inp.focus();
    }
}

function clearKpiAwardSubmit() {
    const f = document.getElementById('formModalKpiAward');
    if (!f) return;
    if (!confirm('Hapus status Terbaik / Penghargaan pada pegawai & folder ini?')) return;
    document.getElementById('mkaward_clear').value = '1';
    document.getElementById('mkaward_label').value = '';
    document.getElementById('mkaward_ket').value = '';
    f.submit();
}

<?php if (!empty($filters['auto_open_submit']) && $isPersonal && $activeFolder && $activeAccepting):
    $autoRow = $kpiRows[0] ?? null;
?>
document.addEventListener('DOMContentLoaded', () => {
    openSubmitKpiModal(<?= json_encode([
        'folder_id'         => $selFolderId,
        'folder_nama'       => $activeFolder['nama_folder'] ?? '',
        'pegawai_id'        => $personalPid,
        'nama'              => $autoRow['nama'] ?? ($personalPegawai['nama_tampil'] ?? Auth::name()),
        'jabatan_penugasan' => $autoRow['jabatan_penugasan'] ?? ($personalPegawai['jabatan_penugasan'] ?? '-'),
        'unit_penugasan'    => $autoRow['unit_penugasan'] ?? ($personalPegawai['unit_penugasan'] ?? '-'),
        'nilai_kpi'         => $autoRow['nilai_kpi'] ?? null,
        'file_link'         => $autoRow['file_link'] ?? '',
        'file_pdf_nama'     => $autoRow['file_pdf_nama'] ?? '',
        'catatan_pegawai'   => $autoRow['catatan_pegawai'] ?? '',
        'alasan_penolakan'  => $autoRow['alasan_penolakan'] ?? '',
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>);
});
<?php endif; ?>
</script>
