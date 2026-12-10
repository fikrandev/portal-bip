<?php
/**
 * View Utama - Kelola Qur'an Pegawai
 * 4 Tab: Dashboard (Rekap + Grafik Pertumbuhan), Target Hafalan (Training/Kontrak/Tetap),
 * Data Hafalan (Progres dari Training s.d. Saat Ini + Input Manual), Laporan Target.
 */
$tab = $filters['tab'] ?? 'dashboard';
$baseExportQuery = http_build_query(array_filter([
    'unit'   => $filters['unit'] ?? '',
    'status' => $filters['status'] ?? '',
    'bulan'  => $filters['bulan'] ?? '',
    'q'      => $filters['q'] ?? '',
], fn($v) => $v !== ''));
?>
<div class="space-y-6">
    <!-- HEADER -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Pembinaan SDM &amp; Tahfidz
                </span>
                <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                    📱 Terhubung Real-Time Portal Mobile
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Qur'an Pegawai</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Monitoring pertumbuhan hafalan guru dari masa Training hingga saat ini, pengaturan target per status kepegawaian, dan laporan capaian.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($tab === 'riwayat'):
                $riwayatExportQuery = http_build_query(array_filter([
                    'pegawai_id' => $filters['pegawai_id'] ?: '',
                    'unit'       => $filters['unit'] ?? '',
                    'tahap'      => $filters['tahap'] ?? '',
                    'jenis'      => $filters['jenis'] ?? '',
                    'sumber'     => $filters['sumber'] ?? '',
                    'start_date' => $filters['start_date'] ?? '',
                    'end_date'   => $filters['end_date'] ?? '',
                    'q'          => $filters['q'] ?? '',
                ], fn($v) => $v !== ''));
            ?>
                <a href="<?= url('kelola-quran-pegawai/riwayat/export' . ($riwayatExportQuery ? '?' . $riwayatExportQuery : '')) ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                    📥 Export Riwayat CSV
                </a>
            <?php elseif ($tab === 'laporan' || $tab === 'dashboard'): ?>
                <a href="<?= url('kelola-quran-pegawai/laporan/cetak' . ($baseExportQuery ? '?' . $baseExportQuery : '')) ?>" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    🖨️ Cetak Laporan
                </a>
                <a href="<?= url('kelola-quran-pegawai/laporan/export' . ($baseExportQuery ? '?' . $baseExportQuery : '')) ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                    📥 Export Excel/CSV
                </a>
            <?php endif; ?>
            <?php if ($canCreate): ?>
                <button type="button" onclick="openQpCreateModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-md shadow-primary-500/20 cursor-pointer">
                    <span>+</span> Input Hafalan Manual
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($tab === 'dashboard'): ?>
    <!-- ==========================================================
         TAB 1: DASHBOARD (REKAP KESELURUHAN & GRAFIK PERTUMBUHAN)
         ========================================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">Total Pegawai Aktif</span>
                <span class="w-9 h-9 rounded-2xl bg-primary-50 text-primary-600 flex items-center justify-center text-lg">👥</span>
            </div>
            <div class="text-3xl font-black text-slate-900 mt-2"><?= number_format($summary['total_pegawai']) ?></div>
            <div class="text-[11px] text-slate-500 mt-1 flex flex-wrap gap-2">
                <span class="text-amber-700 font-bold">Training: <?= (int)$summary['by_status']['Training']['pegawai'] ?></span>
                <span>•</span>
                <span class="text-sky-700 font-bold">Kontrak: <?= (int)$summary['by_status']['Kontrak']['pegawai'] ?></span>
                <span>•</span>
                <span class="text-emerald-700 font-bold">Tetap: <?= (int)$summary['by_status']['Tetap']['pegawai'] ?></span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">Total Ziyadah (Kumulatif)</span>
                <span class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">📖</span>
            </div>
            <div class="text-3xl font-black text-emerald-700 mt-2"><?= number_format($summary['total_juz_ziyadah'], 1) ?> <span class="text-base font-bold">Juz</span></div>
            <div class="text-[11px] text-slate-500 mt-1">
                Setara <strong class="text-slate-800"><?= number_format($summary['total_halaman_ziyadah'], 1) ?></strong> halaman Mushaf Madinah
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">Pertumbuhan Bulan Ini</span>
                <span class="w-9 h-9 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg">📈</span>
            </div>
            <div class="text-3xl font-black text-sky-700 mt-2">+<?= number_format($summary['halaman_bulan_ini'], 1) ?> <span class="text-base font-bold">Hal</span></div>
            <div class="text-[11px] text-slate-500 mt-1">
                <?= number_format($summary['setoran_bulan_ini']) ?> setoran • 📱 Mobile: <strong class="text-sky-700"><?= number_format($summary['dari_mobile']) ?></strong>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase">Capaian Target Bulanan</span>
                <span class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">🎯</span>
            </div>
            <?php $pctAllCapai = $summary['total_pegawai'] > 0 ? round(($summary['tercapai_bulanan'] / $summary['total_pegawai']) * 100, 1) : 0; ?>
            <div class="text-3xl font-black text-amber-600 mt-2"><?= $pctAllCapai ?>%</div>
            <div class="text-[11px] text-slate-500 mt-1">
                <strong class="text-emerald-700"><?= (int)$summary['tercapai_bulanan'] ?></strong> dari <?= (int)$summary['total_pegawai'] ?> pegawai mencapai target
            </div>
        </div>
    </div>

    <!-- GRAFIK PERTUMBUHAN HAFALAN GURU (12 BULAN — INLINE SVG) -->
    <?php
    $chartW = 860;
    $chartH = 260;
    $padL = 48; $padR = 48; $padT = 24; $padB = 40;
    $plotW = $chartW - $padL - $padR;
    $plotH = $chartH - $padT - $padB;
    $nPts = max(1, count($growthChart));
    $maxBar = 1.0;
    $maxCum = 1.0;
    foreach ($growthChart as $g) {
        if ($g['ziyadah_hal'] > $maxBar) $maxBar = (float)$g['ziyadah_hal'];
        if ($g['kumulatif_hal'] > $maxCum) $maxCum = (float)$g['kumulatif_hal'];
    }
    $stepX = $plotW / $nPts;
    $lineCoords = [];
    ?>
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Grafik Pertumbuhan Hafalan Guru (12 Bulan Terakhir)</h2>
                <p class="text-xs text-slate-500">Batang hijau menunjukkan tambahan Ziyadah (halaman/bulan) dan garis biru menunjukkan pertumbuhan kumulatif total halaman.</p>
            </div>
            <div class="flex items-center gap-4 text-[11px] font-bold">
                <span class="flex items-center gap-1.5 text-emerald-700"><span class="w-3 h-3 rounded bg-emerald-500 inline-block"></span> Tambahan Bulanan (Hal)</span>
                <span class="flex items-center gap-1.5 text-indigo-700"><span class="w-3 h-1.5 rounded bg-indigo-600 inline-block"></span> Pertumbuhan Kumulatif (Hal)</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <svg viewBox="0 0 <?= $chartW ?> <?= $chartH ?>" class="w-full min-w-[640px] h-auto">
                <?php for ($gStep = 0; $gStep <= 4; $gStep++):
                    $gy = $padT + ($plotH * $gStep / 4);
                    $gVal = round($maxBar * (1 - $gStep / 4), 1);
                    $cVal = round($maxCum * (1 - $gStep / 4), 1);
                ?>
                    <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $chartW - $padR ?>" y2="<?= $gy ?>" stroke="#e2e8f0" stroke-dasharray="3,3" stroke-width="1"/>
                    <text x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="10" fill="#64748b"><?= $gVal ?></text>
                    <text x="<?= $chartW - $padR + 8 ?>" y="<?= $gy + 4 ?>" text-anchor="start" font-size="10" fill="#4f46e5"><?= $cVal ?></text>
                <?php endfor; ?>

                <?php foreach ($growthChart as $idx => $pt):
                    $cx = $padL + ($idx + 0.5) * $stepX;
                    $barW = max(14, min(32, $stepX * 0.45));
                    $barH = ($pt['ziyadah_hal'] / $maxBar) * $plotH;
                    $barY = $padT + $plotH - $barH;
                    $cumY = $padT + $plotH - (($pt['kumulatif_hal'] / $maxCum) * $plotH);
                    $lineCoords[] = round($cx, 1) . ',' . round($cumY, 1);
                ?>
                    <rect x="<?= round($cx - $barW / 2, 1) ?>" y="<?= round($barY, 1) ?>" width="<?= round($barW, 1) ?>" height="<?= max(2, round($barH, 1)) ?>" rx="5" fill="#10b981" opacity="0.82">
                        <title><?= e($pt['label']) ?>: +<?= $pt['ziyadah_hal'] ?> hal (<?= $pt['jumlah_setoran'] ?> setoran)</title>
                    </rect>
                    <?php if ($pt['ziyadah_hal'] > 0): ?>
                        <text x="<?= round($cx, 1) ?>" y="<?= max(12, round($barY - 4, 1)) ?>" text-anchor="middle" font-size="9.5" font-weight="bold" fill="#047857">+<?= $pt['ziyadah_hal'] ?></text>
                    <?php endif; ?>
                    <text x="<?= round($cx, 1) ?>" y="<?= $chartH - 14 ?>" text-anchor="middle" font-size="10" font-weight="600" fill="#475569"><?= e($pt['label']) ?></text>
                <?php endforeach; ?>

                <?php if (count($lineCoords) > 1): ?>
                    <polyline fill="none" stroke="#4f46e5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="<?= implode(' ', $lineCoords) ?>" />
                <?php endif; ?>
                <?php foreach ($growthChart as $idx => $pt):
                    $cx = $padL + ($idx + 0.5) * $stepX;
                    $cumY = $padT + $plotH - (($pt['kumulatif_hal'] / $maxCum) * $plotH);
                ?>
                    <circle cx="<?= round($cx, 1) ?>" cy="<?= round($cumY, 1) ?>" r="4" fill="#fff" stroke="#4f46e5" stroke-width="2.5">
                        <title>Kumulatif <?= e($pt['label']) ?>: <?= $pt['kumulatif_hal'] ?> hal</title>
                    </circle>
                <?php endforeach; ?>
            </svg>
        </div>
    </div>

    <!-- REKAP PER STATUS & TOP HAFALAN GURU -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
            <h3 class="text-sm font-extrabold text-slate-900">Rekap per Status Kepegawaian</h3>
            <?php foreach (['Training' => 'amber', 'Kontrak' => 'sky', 'Tetap' => 'emerald'] as $stKey => $clr):
                $bs = $summary['by_status'][$stKey];
                $tInfo = $targets[$stKey];
                $pctSt = $bs['pegawai'] > 0 ? round(($bs['tercapai'] / $bs['pegawai']) * 100) : 0;
            ?>
                <div class="p-3.5 rounded-2xl border border-<?= $clr ?>-200 bg-<?= $clr ?>-50/40 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-black text-slate-900">Status <?= e($stKey) ?></span>
                        <span class="px-2 py-0.5 rounded-lg bg-white border border-<?= $clr ?>-200 font-bold text-<?= $clr ?>-800"><?= (int)$bs['pegawai'] ?> Pegawai</span>
                    </div>
                    <div class="text-[11px] text-slate-600">
                        Target: <strong><?= $tInfo['target_halaman_per_bulan'] ?> hal/bln</strong> • Total <strong><?= $tInfo['target_total_juz'] ?> Juz</strong>
                    </div>
                    <div class="flex items-center justify-between text-[11px]">
                        <span>Akumulasi: <strong><?= number_format($bs['halaman'], 1) ?> hal</strong> (<?= number_format($bs['halaman'] / 20, 1) ?> Juz)</span>
                        <span class="font-bold text-<?= $clr ?>-700"><?= $bs['tercapai'] ?>/<?= $bs['pegawai'] ?> tercapai</span>
                    </div>
                    <div class="w-full h-2 bg-white rounded-full overflow-hidden border border-<?= $clr ?>-100">
                        <div class="h-full bg-<?= $clr ?>-500 rounded-full" style="width: <?= $pctSt ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900">Top Progres Hafalan Guru &amp; Pegawai</h3>
                <a href="<?= url('kelola-quran-pegawai?tab=data') ?>" class="text-xs font-bold text-primary-700 hover:underline">Lihat Semua &rarr;</a>
            </div>
            <?php if (empty($laporanRows)): ?>
                <p class="text-xs text-slate-400 py-8 text-center">Belum ada data pegawai aktif.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-600 font-bold border-y border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3 w-10 text-center">#</th>
                                <th class="py-2.5 px-3">Pegawai &amp; Status</th>
                                <th class="py-2.5 px-3">Posisi Terakhir</th>
                                <th class="py-2.5 px-3 text-center">Total Ziyadah</th>
                                <th class="py-2.5 px-3 text-center">Progres Target</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach (array_slice($laporanRows, 0, 8) as $i => $r): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3 text-center font-black text-slate-500"><?= $i + 1 ?></td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-slate-900"><?= e($r['nama']) ?></div>
                                        <div class="text-[10.5px] text-slate-500"><?= e($r['unit_tugas']) ?> • <span class="font-bold text-primary-700"><?= e($r['status']) ?></span></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] font-medium text-slate-700"><?= e($r['posisi_terakhir']) ?></td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span class="font-black text-emerald-700"><?= number_format($r['total_hal_ziyadah'], 1) ?> Hal</span>
                                        <div class="text-[10px] text-slate-400">(<?= number_format($r['total_juz_ziyadah'], 2) ?> Juz)</div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold <?= $r['pct_total'] >= 100 ? 'bg-emerald-100 text-emerald-800' : 'bg-primary-50 text-primary-700' ?>">
                                            <?= $r['pct_total'] ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($tab === 'target'): ?>
    <!-- ==========================================================
         TAB 2: TARGET HAFALAN (TRAINING, KONTRAK, TETAP BERBEDA)
         ========================================================== -->
    <div class="space-y-4">
        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900">
            <strong>Pengaturan Target Berjenjang:</strong> Setiap status kepegawaian (<strong>Training</strong>, <strong>Kontrak</strong>, dan <strong>Tetap</strong>) memiliki target hafalan bulanan &amp; target total Juz masing-masing. Perubahan di sini otomatis langsung digunakan pada <strong>Laporan Target</strong> dan <strong>Portal Guru Mobile</strong>.
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <?php
            $cardThemes = [
                'Training' => ['border' => 'border-amber-200',   'head' => 'bg-amber-50/80 text-amber-950',   'btn' => 'bg-amber-600 hover:bg-amber-700',   'icon' => '🌱', 'desc' => 'Masa orientasi / training pegawai baru'],
                'Kontrak'  => ['border' => 'border-sky-200',     'head' => 'bg-sky-50/80 text-sky-950',       'btn' => 'bg-sky-600 hover:bg-sky-700',       'icon' => '📘', 'desc' => 'Pegawai status kontrak / GTT / PTT'],
                'Tetap'    => ['border' => 'border-emerald-200', 'head' => 'bg-emerald-50/80 text-emerald-950','btn' => 'bg-emerald-600 hover:bg-emerald-700','icon' => '🌟', 'desc' => 'Pegawai tetap yayasan / GTY'],
            ];
            foreach (QuranPegawaiModel::STATUS_LIST as $st):
                $t = $targets[$st];
                $th = $cardThemes[$st];
                $cntPeg = (int)($summary['by_status'][$st]['pegawai'] ?? 0);
            ?>
                <div class="bg-white rounded-3xl border <?= $th['border'] ?> shadow-sm overflow-hidden flex flex-col">
                    <div class="px-5 py-4 <?= $th['head'] ?> border-b <?= $th['border'] ?> flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="text-xl"><?= $th['icon'] ?></span>
                            <div>
                                <h3 class="text-sm font-black uppercase">Target Status <?= e($st) ?></h3>
                                <p class="text-[11px] opacity-80"><?= e($th['desc']) ?></p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-xl bg-white/80 text-[11px] font-black"><?= $cntPeg ?> Pegawai</span>
                    </div>

                    <form method="POST" action="<?= url('kelola-quran-pegawai/target/save') ?>" class="p-5 space-y-3.5 text-xs flex-1 flex flex-col">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="status_kepegawaian" value="<?= e($st) ?>">

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Target Tambahan Ziyadah / Bulan (Halaman)</label>
                            <input type="number" step="0.5" min="0.5" max="60" name="target_halaman_per_bulan"
                                   value="<?= e($t['target_halaman_per_bulan']) ?>" required
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-900">
                            <p class="text-[10.5px] text-slate-400 mt-0.5">1 halaman standar Mushaf Madinah = 15 baris</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Target Total (Juz)</label>
                                <input type="number" step="0.5" min="0.5" max="30" name="target_total_juz"
                                       value="<?= e($t['target_total_juz']) ?>" required
                                       oninput="this.form.target_total_halaman.value = (parseFloat(this.value || 0) * 20).toFixed(0)"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-900">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Target Total (Halaman)</label>
                                <input type="number" step="1" min="1" max="604" name="target_total_halaman"
                                       value="<?= e($t['target_total_halaman']) ?>" required
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-900">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Minimal Frekuensi Setoran / Bulan</label>
                            <input type="number" min="1" max="31" name="minimal_setoran_per_bulan"
                                   value="<?= (int)$t['minimal_setoran_per_bulan'] ?>" required
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-900">
                        </div>

                        <div class="flex-1">
                            <label class="block font-bold text-slate-700 mb-1">Keterangan / Kebijakan Target</label>
                            <textarea name="keterangan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"><?= e($t['keterangan']) ?></textarea>
                        </div>

                        <?php if ($canUpdate): ?>
                            <button type="submit" class="w-full py-2.5 rounded-xl <?= $th['btn'] ?> text-white font-bold shadow-sm transition-colors cursor-pointer">
                                💾 Simpan Target <?= e($st) ?>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php elseif ($tab === 'grup'): ?>
    <!-- ==========================================================
         TAB 2B: PENGATURAN GRUP QUR'AN (DRAG & DROP KETUA & ANGGOTA)
         ========================================================== -->
    <?php include MODULES_PATH . '/kelola-quran-pegawai/views/partials/tab_grup_dnd.php'; ?>

    <?php elseif ($tab === 'data'): ?>
    <!-- ==========================================================
         TAB 3: DATA HAFALAN (DARI TRAINING S.D. SAAT INI + INPUT MANUAL)
         ========================================================== -->
    <div class="space-y-6">
        <!-- Filter Bar -->
        <form method="GET" action="<?= url('kelola-quran-pegawai') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs">
            <input type="hidden" name="tab" value="data">
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cari Pegawai / Surah / Penyimak</label>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Ketik nama pegawai atau surah..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Unit</label>
                <select name="unit" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Semua Unit</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>" <?= ($filters['unit'] === $uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahap Status</label>
                <select name="tahap" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Semua Tahap</option>
                    <?php foreach (QuranPegawaiModel::STATUS_LIST as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($filters['tahap'] === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis Setoran</label>
                <select name="jenis" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Ziyadah &amp; Muraja'ah</option>
                    <option value="Ziyadah" <?= ($filters['jenis'] === 'Ziyadah') ? 'selected' : '' ?>>Ziyadah (Baru)</option>
                    <option value="Murajaah" <?= ($filters['jenis'] === 'Murajaah') ? 'selected' : '' ?>>Muraja'ah (Ulang)</option>
                </select>
            </div>
            <div class="flex items-end gap-1.5">
                <button type="submit" class="flex-1 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">Filter</button>
                <a href="<?= url('kelola-quran-pegawai?tab=data') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold">Reset</a>
            </div>
        </form>

        <!-- BAGIAN A: PROGRES HAFALAN PER PEGAWAI (DARI TRAINING S.D. SAAT INI) -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">1. Progres Hafalan Pegawai (Dari Masa Training s.d. Saat Ini)</h2>
                    <p class="text-xs text-slate-500">Menampilkan akumulasi hafalan pada setiap fase (Training → Kontrak → Tetap) dan posisi terakhir yang telah dihafalkan.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3 w-10 text-center">No</th>
                            <th class="py-3 px-3">Pegawai &amp; Unit</th>
                            <th class="py-3 px-3 text-center">Status Saat Ini</th>
                            <th class="py-3 px-3">Jejak Hafalan (Training → Kontrak → Tetap)</th>
                            <th class="py-3 px-3">Posisi Terakhir</th>
                            <th class="py-3 px-3 text-center">Total Hafalan</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($laporanRows as $i => $r):
                            $stBadge = $r['status'] === 'Training'
                                ? 'bg-amber-50 text-amber-800 border-amber-200'
                                : ($r['status'] === 'Kontrak' ? 'bg-sky-50 text-sky-800 border-sky-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3 text-center text-slate-400 font-semibold"><?= $i + 1 ?></td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900"><?= e($r['nama']) ?></div>
                                    <div class="text-[10.5px] text-slate-500"><?= e($r['unit_tugas']) ?> • <?= e($r['jabatan']) ?></div>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold border <?= $stBadge ?>"><?= e($r['status']) ?></span>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5 text-[10.5px] font-bold">
                                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-100">Trn: <?= $r['hal_training'] ?>h</span>
                                        <span class="text-slate-300">&rarr;</span>
                                        <span class="px-2 py-0.5 rounded-lg bg-sky-50 text-sky-800 border border-sky-100">Ktk: <?= $r['hal_kontrak'] ?>h</span>
                                        <span class="text-slate-300">&rarr;</span>
                                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-100">Ttp: <?= $r['hal_tetap'] ?>h</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-800"><?= e($r['posisi_terakhir']) ?></div>
                                    <?php if (!empty($r['terakhir_setor'])): ?>
                                        <div class="text-[10px] text-slate-400">Terakhir setor: <?= e(QuranPegawaiModel::formatTanggalIndo($r['terakhir_setor'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="font-black text-emerald-700"><?= number_format($r['total_hal_ziyadah'], 1) ?> Hal</div>
                                    <div class="text-[10.5px] font-bold text-slate-500"><?= number_format($r['total_juz_ziyadah'], 2) ?> / <?= $r['target_total_juz'] ?> Juz</div>
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= url('kelola-quran-pegawai?tab=riwayat&pegawai_id=' . (int)$r['pegawai_id']) ?>"
                                           class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">Riwayat</a>
                                        <?php if ($canCreate): ?>
                                            <button type="button" onclick="openQpCreateModal(<?= (int)$r['pegawai_id'] ?>, '<?= e($r['status']) ?>')"
                                                    class="px-2.5 py-1.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold text-[11px] cursor-pointer">+ Input</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- BAGIAN B: RIWAYAT SETORAN HAFALAN (MANUAL & MOBILE) -->
        <div id="riwayatSetoranBox" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">2. Log Riwayat Setoran Hafalan (Web &amp; Portal Mobile)</h2>
                    <p class="text-xs text-slate-500">Menampilkan <?= count($setoranList) ?> riwayat setoran terbaru.</p>
                </div>
                <?php if ($filters['pegawai_id'] > 0): ?>
                    <a href="<?= url('kelola-quran-pegawai?tab=data#riwayatSetoranBox') ?>" class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold">
                        ✕ Tampilkan Semua Pegawai
                    </a>
                <?php endif; ?>
            </div>
            <?php if (empty($setoranList)): ?>
                <div class="p-10 text-center text-xs text-slate-400">Belum ada catatan setoran hafalan. Klik <strong>+ Input Hafalan Manual</strong> atau input melalui Portal Guru Mobile.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3">Tanggal</th>
                                <th class="py-3 px-3">Pegawai</th>
                                <th class="py-3 px-3">Tahap &amp; Jenis</th>
                                <th class="py-3 px-3">Juz / Surah / Ayat</th>
                                <th class="py-3 px-3 text-center">Capaian</th>
                                <th class="py-3 px-3">Predikat &amp; Penyimak</th>
                                <th class="py-3 px-3">Diinput Oleh</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($setoranList as $s):
                                $editJson = htmlspecialchars(json_encode([
                                    'id' => (int)$s['id'],
                                    'pegawai_nama' => (string)$s['pegawai_nama'],
                                    'tanggal' => (string)$s['tanggal'],
                                    'tahap_status' => (string)$s['tahap_status'],
                                    'jenis_setoran' => (string)$s['jenis_setoran'],
                                    'juz' => (int)$s['juz'],
                                    'surah' => (string)$s['surah'],
                                    'ayat_mulai' => (int)$s['ayat_mulai'],
                                    'ayat_selesai' => (int)$s['ayat_selesai'],
                                    'jumlah_baris' => (int)$s['jumlah_baris'],
                                    'jumlah_halaman' => (float)$s['jumlah_halaman'],
                                    'nilai_predikat' => (string)$s['nilai_predikat'],
                                    'penyimak' => (string)($s['penyimak'] ?? ''),
                                    'catatan' => (string)($s['catatan'] ?? ''),
                                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-3 whitespace-nowrap font-semibold text-slate-700">
                                        <?= e(QuranPegawaiModel::formatTanggalIndo($s['tanggal'])) ?>
                                        <div>
                                            <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-bold <?= ($s['sumber'] ?? '') === 'portal_guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-500' ?>">
                                                <?= ($s['sumber'] ?? '') === 'portal_guru' ? '📱 Mobile' : '🖥️ Web' ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-900"><?= e($s['pegawai_nama']) ?></div>
                                        <div class="text-[10.5px] text-slate-500"><?= e($s['unit_tugas'] ?: '-') ?></div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $s['tahap_status'] === 'Training' ? 'bg-amber-50 text-amber-800' : ($s['tahap_status'] === 'Kontrak' ? 'bg-sky-50 text-sky-800' : 'bg-emerald-50 text-emerald-700') ?>"><?= e($s['tahap_status']) ?></span>
                                        <span class="ml-1 px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $s['jenis_setoran'] === 'Ziyadah' ? 'bg-primary-50 text-primary-700' : 'bg-slate-100 text-slate-600' ?>"><?= e($s['jenis_setoran']) ?></span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-900">Juz <?= (int)$s['juz'] ?> • QS. <?= e($s['surah']) ?></div>
                                        <div class="text-[11px] text-slate-500">Ayat <?= (int)$s['ayat_mulai'] ?> – <?= (int)$s['ayat_selesai'] ?></div>
                                        <?php if (!empty($s['catatan'])): ?>
                                            <div class="text-[10.5px] italic text-slate-500 mt-0.5">"<?= e($s['catatan']) ?>"</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <div class="font-black text-emerald-700"><?= number_format((float)$s['jumlah_halaman'], 2) ?> Hal</div>
                                        <div class="text-[10px] text-slate-400">(<?= (int)$s['jumlah_baris'] ?> baris)</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><?= e($s['nilai_predikat']) ?></span>
                                        <div class="text-[10.5px] text-slate-500 mt-0.5">Penyimak: <?= e($s['penyimak'] ?: '-') ?></div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <div class="font-bold text-slate-800"><?= e($s['penginput_label'] ?? '-') ?></div>
                                        <div class="text-[10px] text-slate-400">
                                            <?= !empty($s['created_at']) ? date('d M Y, H:i', strtotime($s['created_at'])) : '-' ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <?php if ($canUpdate): ?>
                                                <button type="button" onclick="openQpEditModal(<?= $editJson ?>)" class="px-2.5 py-1 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] cursor-pointer">Edit</button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <form method="POST" action="<?= url('kelola-quran-pegawai/setoran/delete') ?>" onsubmit="return confirm('Hapus catatan setoran hafalan ini?');" class="inline">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] cursor-pointer">Hapus</button>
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
    </div>

    <?php elseif ($tab === 'riwayat'): ?>
    <!-- ==========================================================
         TAB 3B: RIWAYAT SETORAN HAFALAN & AUDIT SIAPA YANG MENGINPUT
         ========================================================== -->
    <div class="space-y-5">
        <!-- Ringkasan Riwayat -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Riwayat Setoran</div>
                <div class="text-2xl font-black text-slate-900 mt-1"><?= number_format((int)($riwayatSummary['total'] ?? 0)) ?></div>
                <div class="text-[10.5px] text-slate-500 mt-0.5">
                    Ziyadah: <strong><?= (int)($riwayatSummary['ziyadah'] ?? 0) ?></strong> • Muraja'ah: <strong><?= (int)($riwayatSummary['murajaah'] ?? 0) ?></strong>
                </div>
            </div>
            <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Ziyadah (Filter Ini)</div>
                <div class="text-2xl font-black text-emerald-700 mt-1"><?= number_format((float)($riwayatSummary['total_hal'] ?? 0), 1) ?> <span class="text-sm">Hal</span></div>
                <div class="text-[10.5px] text-slate-500 mt-0.5">Setara <?= number_format(((float)($riwayatSummary['total_hal'] ?? 0)) / 20, 2) ?> Juz</div>
            </div>
            <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Diinput via Portal Mobile</div>
                <div class="text-2xl font-black text-sky-700 mt-1"><?= number_format((int)($riwayatSummary['dari_mobile'] ?? 0)) ?></div>
                <div class="text-[10.5px] text-sky-600 font-semibold mt-0.5">📱 Input langsung dari HP Guru</div>
            </div>
            <div class="bg-white rounded-3xl p-4 border border-slate-200/80 shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Diinput via Admin Web</div>
                <div class="text-2xl font-black text-indigo-700 mt-1"><?= number_format((int)($riwayatSummary['dari_web'] ?? 0)) ?></div>
                <div class="text-[10.5px] text-indigo-600 font-semibold mt-0.5">🖥️ Input manual Admin / Penguji</div>
            </div>
        </div>

        <!-- Filter Riwayat Lengkap -->
        <form method="GET" action="<?= url('kelola-quran-pegawai') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 space-y-3 text-xs">
            <input type="hidden" name="tab" value="riwayat">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 gap-2.5">
                <div class="xl:col-span-2">
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cari Pegawai / Penginput / Surah</label>
                    <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama pegawai, penginput, surah, penyimak..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Pegawai</label>
                    <select name="pegawai_id" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Semua Pegawai</option>
                        <?php foreach ($pegawaiAll as $pa): ?>
                            <option value="<?= (int)$pa['id'] ?>" <?= ((int)$filters['pegawai_id'] === (int)$pa['id']) ? 'selected' : '' ?>><?= e($pa['nama_tampil']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahap Status</label>
                    <select name="tahap" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Semua Tahap</option>
                        <?php foreach (QuranPegawaiModel::STATUS_LIST as $st): ?>
                            <option value="<?= e($st) ?>" <?= ($filters['tahap'] === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis</label>
                    <select name="jenis" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Semua</option>
                        <option value="Ziyadah" <?= ($filters['jenis'] === 'Ziyadah') ? 'selected' : '' ?>>Ziyadah</option>
                        <option value="Murajaah" <?= ($filters['jenis'] === 'Murajaah') ? 'selected' : '' ?>>Muraja'ah</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sumber Input</label>
                    <select name="sumber" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Semua Sumber</option>
                        <option value="portal_guru" <?= ($filters['sumber'] === 'portal_guru') ? 'selected' : '' ?>>📱 Portal Mobile</option>
                        <option value="web_admin" <?= ($filters['sumber'] === 'web_admin') ? 'selected' : '' ?>>🖥️ Web Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="<?= e($filters['start_date']) ?>" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="<?= e($filters['end_date']) ?>" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 pt-1">
                <div class="text-[11px] text-slate-500">
                    Menampilkan <strong><?= count($setoranList) ?></strong> riwayat setoran hafalan lengkap beserta identitas penginputnya.
                </div>
                <div class="flex items-center gap-2">
                    <a href="<?= url('kelola-quran-pegawai?tab=riwayat') ?>" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold">Reset</a>
                    <button type="submit" class="px-4 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">Terapkan Filter</button>
                </div>
            </div>
        </form>

        <!-- Tabel Riwayat Setoran Lengkap -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <?php if (empty($setoranList)): ?>
                <div class="p-12 text-center space-y-2">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl">📖</div>
                    <div class="text-sm font-bold text-slate-700">Belum Ada Riwayat Setoran Hafalan</div>
                    <p class="text-xs text-slate-500">Klik <strong>+ Input Hafalan Manual</strong> di atas atau input langsung melalui Portal Guru Mobile.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3 w-10 text-center">No</th>
                                <th class="py-3 px-3">Tanggal Setor</th>
                                <th class="py-3 px-3">Pegawai / Guru</th>
                                <th class="py-3 px-3">Tahap &amp; Jenis</th>
                                <th class="py-3 px-3">Hafalan (Juz / Surah / Ayat)</th>
                                <th class="py-3 px-3 text-center">Capaian</th>
                                <th class="py-3 px-3">Predikat &amp; Penyimak</th>
                                <th class="py-3 px-3">Diinput Oleh &amp; Waktu</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($setoranList as $rIdx => $s):
                                $editJson = htmlspecialchars(json_encode([
                                    'id' => (int)$s['id'],
                                    'pegawai_nama' => (string)$s['pegawai_nama'],
                                    'tanggal' => (string)$s['tanggal'],
                                    'tahap_status' => (string)$s['tahap_status'],
                                    'jenis_setoran' => (string)$s['jenis_setoran'],
                                    'juz' => (int)$s['juz'],
                                    'surah' => (string)$s['surah'],
                                    'ayat_mulai' => (int)$s['ayat_mulai'],
                                    'ayat_selesai' => (int)$s['ayat_selesai'],
                                    'jumlah_baris' => (int)$s['jumlah_baris'],
                                    'jumlah_halaman' => (float)$s['jumlah_halaman'],
                                    'nilai_predikat' => (string)$s['nilai_predikat'],
                                    'penyimak' => (string)($s['penyimak'] ?? ''),
                                    'catatan' => (string)($s['catatan'] ?? ''),
                                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                $isMobileSrc = (($s['sumber'] ?? '') === 'portal_guru');
                            ?>
                                <tr class="hover:bg-slate-50/70 align-top">
                                    <td class="py-3 px-3 text-center text-slate-400 font-semibold"><?= $rIdx + 1 ?></td>
                                    <td class="py-3 px-3 whitespace-nowrap font-bold text-slate-800">
                                        <?= e(QuranPegawaiModel::formatTanggalIndo($s['tanggal'])) ?>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-900"><?= e($s['pegawai_nama']) ?></div>
                                        <div class="text-[10.5px] text-slate-500"><?= e($s['unit_tugas'] ?: '-') ?> • NIY: <?= e($s['pegawai_niy'] ?: '-') ?></div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $s['tahap_status'] === 'Training' ? 'bg-amber-50 text-amber-800 border border-amber-200' : ($s['tahap_status'] === 'Kontrak' ? 'bg-sky-50 text-sky-800 border border-sky-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') ?>"><?= e($s['tahap_status']) ?></span>
                                        <span class="ml-1 px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $s['jenis_setoran'] === 'Ziyadah' ? 'bg-primary-50 text-primary-700 border border-primary-200' : 'bg-slate-100 text-slate-600' ?>"><?= e($s['jenis_setoran']) ?></span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-slate-900">Juz <?= (int)$s['juz'] ?> • QS. <?= e($s['surah']) ?></div>
                                        <div class="text-[11px] text-slate-500">Ayat <?= (int)$s['ayat_mulai'] ?> – <?= (int)$s['ayat_selesai'] ?></div>
                                        <?php if (!empty($s['catatan'])): ?>
                                            <div class="text-[10.5px] italic text-slate-500 mt-0.5">"<?= e($s['catatan']) ?>"</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <div class="font-black text-emerald-700"><?= number_format((float)$s['jumlah_halaman'], 2) ?> Hal</div>
                                        <div class="text-[10px] text-slate-400">(<?= (int)$s['jumlah_baris'] ?> baris)</div>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><?= e($s['nilai_predikat']) ?></span>
                                        <div class="text-[10.5px] text-slate-500 mt-0.5">Penyimak: <?= e($s['penyimak'] ?: '-') ?></div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-6 h-6 rounded-full <?= $isMobileSrc ? 'bg-sky-100 text-sky-700' : 'bg-indigo-100 text-indigo-700' ?> flex items-center justify-center text-[10px] font-black shrink-0">
                                                <?= e(mb_strtoupper(mb_substr((string)($s['penginput_label'] ?? 'A'), 0, 1))) ?>
                                            </span>
                                            <div>
                                                <div class="font-bold text-slate-900 leading-tight"><?= e($s['penginput_label'] ?? '-') ?></div>
                                                <div class="flex items-center gap-1 mt-0.5">
                                                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold <?= $isMobileSrc ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' ?>">
                                                        <?= $isMobileSrc ? '📱 Portal Mobile' : '🖥️ Admin Web' ?>
                                                    </span>
                                                    <span class="text-[10px] text-slate-400"><?= !empty($s['created_at']) ? date('d/m/y H:i', strtotime($s['created_at'])) : '' ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <?php if ($canUpdate): ?>
                                                <button type="button" onclick="openQpEditModal(<?= $editJson ?>)" class="px-2.5 py-1 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] cursor-pointer">Edit</button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <form method="POST" action="<?= url('kelola-quran-pegawai/setoran/delete') ?>" onsubmit="return confirm('Hapus catatan setoran hafalan ini?');" class="inline">
                                                    <?= CSRF::field() ?>
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <input type="hidden" name="return_tab" value="riwayat">
                                                    <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] cursor-pointer">Hapus</button>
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
    </div>

    <?php else: ?>
    <!-- ==========================================================
         TAB 4: LAPORAN TARGET HAFALAN PEGAWAI
         ========================================================== -->
    <div class="space-y-4">
        <form method="GET" action="<?= url('kelola-quran-pegawai') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 text-xs">
            <input type="hidden" name="tab" value="laporan">
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cari Pegawai</label>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama, NIY, atau jabatan..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Bulan Evaluasi</label>
                <input type="month" name="bulan" value="<?= e($filters['bulan']) ?>" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Unit</label>
                <select name="unit" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Semua Unit</option>
                    <?php foreach ($unitOptions as $uo): ?>
                        <option value="<?= e($uo) ?>" <?= ($filters['unit'] === $uo) ? 'selected' : '' ?>><?= e($uo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Pegawai</label>
                <select name="status" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">Semua (Training/Kontrak/Tetap)</option>
                    <?php foreach (QuranPegawaiModel::STATUS_LIST as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($filters['status'] === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end gap-1.5">
                <button type="submit" class="flex-1 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Terapkan</button>
                <a href="<?= url('kelola-quran-pegawai?tab=laporan') ?>" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold">Reset</a>
            </div>
        </form>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3 w-10 text-center">No</th>
                            <th class="py-3 px-3">Pegawai &amp; Unit</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3">Capaian Bulan <?= e($filters['bulan']) ?></th>
                            <th class="py-3 px-3">Kumulatif (Training s.d. Kini)</th>
                            <th class="py-3 px-3">Posisi Terakhir</th>
                            <th class="py-3 px-3 text-center">Status Target</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($laporanRows as $i => $r):
                            $capBadge = $r['status_capaian'] === 'Tercapai'
                                ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                                : ($r['status_capaian'] === 'Dalam Proses'
                                    ? 'bg-sky-50 text-sky-700 border-sky-200'
                                    : ($r['status_capaian'] === 'Perlu Percepatan'
                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                        : 'bg-rose-50 text-rose-700 border-rose-200'));
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3 text-center text-slate-400 font-semibold"><?= $i + 1 ?></td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-900"><?= e($r['nama']) ?></div>
                                    <div class="text-[10.5px] text-slate-500">NIY: <?= e($r['niy']) ?> • <?= e($r['unit_tugas']) ?></div>
                                </td>
                                <td class="py-3 px-3 text-center font-bold"><?= e($r['status']) ?></td>
                                <td class="py-3 px-3 min-w-[165px]">
                                    <div class="flex justify-between text-[11px] font-bold">
                                        <span><?= $r['hal_bulan_ini'] ?> / <?= $r['target_bulan_hal'] ?> hal</span>
                                        <span><?= $r['pct_bulan'] ?>%</span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mt-1">
                                        <div class="h-full <?= $r['capai_bulan'] ? 'bg-emerald-500' : 'bg-amber-500' ?> rounded-full" style="width: <?= $r['pct_bulan'] ?>%"></div>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5"><?= (int)$r['setoran_bulan_ini'] ?>x setor (min. <?= (int)$r['min_setoran_bulan'] ?>x)</div>
                                </td>
                                <td class="py-3 px-3 min-w-[165px]">
                                    <div class="flex justify-between text-[11px] font-bold">
                                        <span><?= $r['total_juz_ziyadah'] ?> / <?= $r['target_total_juz'] ?> Juz</span>
                                        <span><?= $r['pct_total'] ?>%</span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mt-1">
                                        <div class="h-full bg-primary-600 rounded-full" style="width: <?= $r['pct_total'] ?>%"></div>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5"><?= $r['total_hal_ziyadah'] ?> hal Ziyadah • <?= $r['total_hal_murajaah'] ?> hal Muraja'ah</div>
                                </td>
                                <td class="py-3 px-3 text-[11px] font-medium text-slate-700"><?= e($r['posisi_terakhir']) ?></td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold border <?= $capBadge ?>"><?= e($r['status_capaian']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL INPUT HAFALAN MANUAL -->
<?php if ($canCreate): ?>
<div id="modalQpCreate" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl w-full max-w-xl shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-primary-50/70 border-b border-primary-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Input Setoran Hafalan Pegawai (Manual)</h3>
                <p class="text-[11px] text-slate-500">Catat hafalan baru (Ziyadah) atau pengulangan (Muraja'ah) — otomatis masuk laporan target.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalQpCreate').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-quran-pegawai/setoran/store') ?>" class="p-6 space-y-3.5 text-xs max-h-[80vh] overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="return_tab" value="<?= e($tab === 'data' ? 'data' : 'riwayat') ?>">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Pilih Pegawai <span class="text-rose-500">*</span></label>
                <select name="pegawai_id" id="qpCreatePegawai" required onchange="syncQpCreateStatus()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">-- Pilih Guru / Pegawai --</option>
                    <?php foreach ($pegawaiAll as $pa): ?>
                        <option value="<?= (int)$pa['id'] ?>" data-status="<?= e($pa['status_norm']) ?>">
                            <?= e($pa['nama_tampil']) ?> (<?= e($pa['status_norm']) ?> — <?= e($pa['unit_tugas'] ?: '-') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Setor</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahap Status</label>
                    <select name="tahap_status" id="qpCreateTahap" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php foreach (QuranPegawaiModel::STATUS_LIST as $st): ?>
                            <option value="<?= e($st) ?>"><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Setoran</label>
                    <select name="jenis_setoran" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <option value="Ziyadah">Ziyadah (Baru)</option>
                        <option value="Murajaah">Muraja'ah (Ulang)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Juz (1–30)</label>
                    <input type="number" name="juz" value="30" min="1" max="30" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Surah <span class="text-rose-500">*</span></label>
                    <input type="text" name="surah" list="qpSurahList" required placeholder="Ketik atau pilih surah..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold">
                    <datalist id="qpSurahList">
                        <?php foreach (QuranPegawaiModel::SURAH_LIST as $sNum => $sName): ?>
                            <option value="<?= e($sName) ?>"><?= $sNum ?>. <?= e($sName) ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Ayat Mulai</label>
                    <input type="number" name="ayat_mulai" value="1" min="1" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Ayat Selesai</label>
                    <input type="number" name="ayat_selesai" value="10" min="1" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jumlah Baris</label>
                    <input type="number" name="jumlah_baris" id="qpCreateBaris" value="15" min="1" oninput="document.getElementById('qpCreateHal').value = (Math.max(1, parseFloat(this.value||0))/15).toFixed(2)" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Halaman</label>
                    <input type="number" step="0.05" name="jumlah_halaman" id="qpCreateHal" value="1.00" min="0.05" max="20" class="w-full px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 font-black text-emerald-800">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Predikat / Kelancaran</label>
                    <select name="nilai_predikat" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php foreach (QuranPegawaiModel::PREDIKAT_LIST as $pr): ?>
                            <option value="<?= e($pr) ?>" <?= $pr === 'Jayyid Jiddan' ? 'selected' : '' ?>><?= e($pr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Penyimak / Penguji</label>
                    <input type="text" name="penyimak" value="<?= e(class_exists('Auth') ? (Auth::name() ?? '') : '') ?>" placeholder="Nama Ustadz/Ustadzah penyimak" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan Tajwid / Pembinaan (Opsional)</label>
                <textarea name="catatan" rows="2" placeholder="Catatan makhroj, tajwid, atau kelancaran..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalQpCreate').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Setoran Hafalan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL EDIT SETORAN -->
<?php if ($canUpdate): ?>
<div id="modalQpEdit" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl w-full max-w-xl shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Edit Data Setoran Hafalan</h3>
                <p id="qpEditSub" class="text-[11px] text-slate-500"></p>
            </div>
            <button type="button" onclick="document.getElementById('modalQpEdit').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-quran-pegawai/setoran/update') ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="qpEditId">
            <input type="hidden" name="return_tab" value="<?= e($tab === 'data' ? 'data' : 'riwayat') ?>">
            <div class="grid grid-cols-3 gap-3">
                <div><label class="block font-bold text-slate-700 mb-1">Tanggal</label><input type="date" name="tanggal" id="qpEditTanggal" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahap Status</label>
                    <select name="tahap_status" id="qpEditTahap" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php foreach (QuranPegawaiModel::STATUS_LIST as $st): ?><option value="<?= e($st) ?>"><?= e($st) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis</label>
                    <select name="jenis_setoran" id="qpEditJenis" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <option value="Ziyadah">Ziyadah</option>
                        <option value="Murajaah">Muraja'ah</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div><label class="block font-bold text-slate-700 mb-1">Juz</label><input type="number" name="juz" id="qpEditJuz" min="1" max="30" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold"></div>
                <div class="col-span-2"><label class="block font-bold text-slate-700 mb-1">Surah</label><input type="text" name="surah" id="qpEditSurah" list="qpSurahList" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></div>
            </div>
            <div class="grid grid-cols-4 gap-3">
                <div><label class="block font-bold text-slate-700 mb-1">Ayat Mulai</label><input type="number" name="ayat_mulai" id="qpEditAm" min="1" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></div>
                <div><label class="block font-bold text-slate-700 mb-1">Ayat Selesai</label><input type="number" name="ayat_selesai" id="qpEditAs" min="1" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></div>
                <div><label class="block font-bold text-slate-700 mb-1">Baris</label><input type="number" name="jumlah_baris" id="qpEditBaris" min="1" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></div>
                <div><label class="block font-bold text-slate-700 mb-1">Halaman</label><input type="number" step="0.05" name="jumlah_halaman" id="qpEditHal" min="0.05" max="20" class="w-full px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 font-black text-emerald-800"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Predikat</label>
                    <select name="nilai_predikat" id="qpEditPred" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php foreach (QuranPegawaiModel::PREDIKAT_LIST as $pr): ?><option value="<?= e($pr) ?>"><?= e($pr) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-bold text-slate-700 mb-1">Penyimak</label><input type="text" name="penyimak" id="qpEditPenyimak" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></div>
            </div>
            <div><label class="block font-bold text-slate-700 mb-1">Catatan</label><textarea name="catatan" id="qpEditCatatan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"></textarea></div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalQpEdit').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 text-white font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openQpCreateModal(pegawaiId, statusStr) {
    const modal = document.getElementById('modalQpCreate');
    if (!modal) return;
    if (pegawaiId) {
        const sel = document.getElementById('qpCreatePegawai');
        if (sel) sel.value = String(pegawaiId);
    }
    if (statusStr) {
        const th = document.getElementById('qpCreateTahap');
        if (th) th.value = statusStr;
    } else {
        syncQpCreateStatus();
    }
    modal.classList.remove('hidden');
}

function syncQpCreateStatus() {
    const sel = document.getElementById('qpCreatePegawai');
    const th = document.getElementById('qpCreateTahap');
    if (!sel || !th) return;
    const opt = sel.options[sel.selectedIndex];
    const st = opt ? opt.getAttribute('data-status') : '';
    if (st) th.value = st;
}

function openQpEditModal(rec) {
    if (!rec) return;
    document.getElementById('qpEditId').value = rec.id || '';
    document.getElementById('qpEditSub').textContent = rec.pegawai_nama || '';
    document.getElementById('qpEditTanggal').value = rec.tanggal || '';
    document.getElementById('qpEditTahap').value = rec.tahap_status || 'Tetap';
    document.getElementById('qpEditJenis').value = rec.jenis_setoran || 'Ziyadah';
    document.getElementById('qpEditJuz').value = rec.juz || 30;
    document.getElementById('qpEditSurah').value = rec.surah || '';
    document.getElementById('qpEditAm').value = rec.ayat_mulai || 1;
    document.getElementById('qpEditAs').value = rec.ayat_selesai || 1;
    document.getElementById('qpEditBaris').value = rec.jumlah_baris || 15;
    document.getElementById('qpEditHal').value = rec.jumlah_halaman || 1;
    document.getElementById('qpEditPred').value = rec.nilai_predikat || 'Jayyid Jiddan';
    document.getElementById('qpEditPenyimak').value = rec.penyimak || '';
    document.getElementById('qpEditCatatan').value = rec.catatan || '';
    document.getElementById('modalQpEdit')?.classList.remove('hidden');
}
</script>
