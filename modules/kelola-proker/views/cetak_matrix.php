<?php
/**
 * Cetak Matrix Program Kerja Support System — F4 Landscape (330mm x 215mm)
 * Zero-CDN, mendukung mode Per Tanggal (1–31) maupun Per Bulan (Jan–Des) dengan warna status:
 * Hijau (✓ Terlaksana), Kuning (◔ On Progress), Merah (✕ Tidak Terlaksana).
 */
$unitKey = !empty($filters['unit']) ? strtoupper((string)$filters['unit']) : 'YAYASAN';
$assets = class_exists('SuratAssetHelper')
    ? SuratAssetHelper::getUnitAssets($unitKey, true, 'YAYASAN')
    : ['kop_url' => '', 'footer_url' => ''];
$kopUrl = $assets['kop_url'] ?? '';
$namaInstansi = $settings['app_name'] ?? 'YAYASAN BINA INSAN PALU';

$periodeTitle = $modeMatrix === 'bulan'
    ? ('TAHUN ' . $tahun . ' (PER BULAN JAN–DES)')
    : (strtoupper(ProkerModel::bulanIndo($bulan)) . ' ' . $tahun . ' (PER TANGGAL 1–' . $daysInMonth . ')');

$myInfo = $scope['my_info'] ?? null;
$ttdPembuat = $myInfo['nama_tampil'] ?? (class_exists('Auth') ? (Auth::name() ?: '.............................') : '.............................');
$ttdPembuatJab = $myInfo['jabatan_efektif'] ?? 'Support System';
$ttdAtasan = !empty($myInfo['atasan_nama_tampil']) ? $myInfo['atasan_nama_tampil'] : '.............................';
$tglCetakIndo = (int)date('j') . ' ' . ProkerModel::bulanIndo((int)date('n')) . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matrix Proker Support System — <?= e($periodeTitle) ?></title>
    <style>
        @page { size: 330mm 215mm; margin: 8mm 10mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 14px 0 36px;
            background: #e2e8f0; color: #0f172a;
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 9pt; line-height: 1.3;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            max-width: 330mm; margin: 0 auto 12px;
            background: #0f172a; color: #fff;
            padding: 10px 16px; border-radius: 12px;
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            font-size: 12px;
        }
        .tbtn {
            border: none; border-radius: 8px; padding: 8px 14px;
            font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .tbtn-print { background: #059669; color: #fff; }
        .tbtn-back  { background: #334155; color: #f8fafc; }
        .paper {
            width: 330mm; min-height: 215mm; margin: 0 auto;
            background: #fff; padding: 10mm 12mm;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.16);
        }
        .kop img { width: 100%; max-height: 26mm; object-fit: contain; display: block; margin-bottom: 6px; }
        .kop-fallback {
            text-align: center; border-bottom: 2.5px double #0f172a;
            padding-bottom: 6px; margin-bottom: 10px;
        }
        .kop-fallback h2 { margin: 0; font-size: 13pt; letter-spacing: 0.4px; }
        .kop-fallback p  { margin: 2px 0 0; font-size: 9pt; color: #334155; }
        .doc-head { text-align: center; margin: 6px 0 10px; }
        .doc-head h1 { margin: 0; font-size: 11.5pt; text-transform: uppercase; letter-spacing: 0.5px; }
        .doc-head .sub { font-size: 9.5pt; font-weight: 700; color: #047857; margin-top: 2px; }
        .legend {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px; margin-bottom: 8px; padding: 6px 10px;
            background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 8.5pt;
        }
        .legend-items { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .l-chip { display: inline-flex; align-items: center; gap: 5px; font-weight: 700; }
        .l-box {
            width: 16px; height: 16px; border-radius: 4px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 9pt; font-weight: 900;
        }
        .c-ter  { background: #10b981; color: #ffffff; }
        .c-prog { background: #facc15; color: #451a03; }
        .c-tdk  { background: #f43f5e; color: #ffffff; }
        .c-sch  { background: #eef2ff; color: #4f46e5; border: 1px dashed #818cf8; }

        table.mtx { width: 100%; border-collapse: collapse; font-size: 7.8pt; }
        table.mtx th, table.mtx td { border: 1px solid #94a3b8; padding: 3px 2px; vertical-align: middle; }
        table.mtx thead th { background: #1e293b; color: #ffffff; font-weight: 700; text-align: center; }
        table.mtx th.sun { background: #881337; color: #ffe4e6; }
        table.mtx td.col-no { width: 22px; text-align: center; font-weight: 700; }
        table.mtx td.col-prog { width: 190px; padding: 4px 6px; text-align: left; }
        table.mtx td.col-pic { width: 95px; padding: 4px 5px; text-align: left; }
        table.mtx td.col-cell { text-align: center; font-weight: 900; width: 21px; }
        table.mtx td.col-month { text-align: center; font-weight: 900; width: 34px; font-size: 9pt; }
        table.mtx td.col-sum { width: 64px; text-align: center; font-weight: 700; background: #f8fafc; font-size: 7.5pt; }
        .prog-name { font-weight: 700; color: #0f172a; font-size: 8.2pt; }
        .prog-meta { font-size: 7pt; color: #475569; margin-top: 1px; }

        .ttd-grid {
            margin-top: 16px; display: flex; justify-content: space-between; align-items: flex-start;
            padding: 0 24mm; page-break-inside: avoid;
        }
        .ttd-box { width: 220px; text-align: center; font-size: 9pt; }
        .ttd-space { height: 52px; }
        .ttd-name { font-weight: 700; text-decoration: underline; }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .paper { width: 100%; min-height: auto; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Cetak Matrix Proker Support System</strong> • F4 Landscape (330mm × 215mm)</div>
        <div style="display:flex;gap:8px;">
            <a href="<?= e(url('kelola-proker?tab=matrix&mode_matrix=' . urlencode($modeMatrix) . '&tahun=' . $tahun . '&bulan=' . $bulan)) ?>" class="tbtn tbtn-back">← Kembali</a>
            <button type="button" onclick="window.print()" class="tbtn tbtn-print">🖨️ Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="paper">
        <?php if (!empty($kopUrl)): ?>
            <div class="kop"><img src="<?= e($kopUrl) ?>" alt="Kop Surat"></div>
        <?php else: ?>
            <div class="kop-fallback">
                <h2><?= e(strtoupper($namaInstansi)) ?></h2>
                <p>Program Kerja (Proker) &amp; Matrix Realisasi Support System</p>
            </div>
        <?php endif; ?>

        <div class="doc-head">
            <h1>MATRIX PROGRAM KERJA SUPPORT SYSTEM</h1>
            <div class="sub">PERIODE: <?= e($periodeTitle) ?></div>
        </div>

        <div class="legend">
            <div class="legend-items">
                <span class="l-chip"><span class="l-box c-ter">✓</span> Terlaksana (Hijau)</span>
                <span class="l-chip"><span class="l-box c-prog">◔</span> On Progress (Kuning)</span>
                <span class="l-chip"><span class="l-box c-tdk">✕</span> Tidak Terlaksana (Merah)</span>
                <span class="l-chip"><span class="l-box c-sch">•</span> Terjadwal</span>
            </div>
            <div>
                Progress Terlaksana: <strong style="color:#047857;font-size:10pt;"><?= number_format((float)($stats['pct_terlaksana'] ?? 0), ((float)($stats['pct_terlaksana'] ?? 0) == floor((float)($stats['pct_terlaksana'] ?? 0)) ? 0 : 1)) ?>%</strong>
                (<strong><?= (int)$stats['terlaksana'] ?>/<?= (int)$stats['total_program'] ?></strong> Program) |
                On Progress: <strong style="color:#b45309"><?= (int)$stats['on_progress'] ?></strong> |
                Tidak Terlaksana: <strong style="color:#be123c"><?= (int)$stats['tidak_terlaksana'] ?></strong>
            </div>
        </div>

        <table class="mtx">
            <thead>
                <tr>
                    <th style="width:22px;">No</th>
                    <th style="text-align:left;padding-left:6px;">Program Kerja &amp; Jadwal</th>
                    <th style="text-align:left;padding-left:5px;">PIC / Staff</th>
                    <?php if ($modeMatrix === 'tanggal'): ?>
                        <?php for ($d = 1; $d <= $daysInMonth; $d++):
                            $dtStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                            $isSun = (date('D', strtotime($dtStr)) === 'Sun');
                        ?>
                            <th class="<?= $isSun ? 'sun' : '' ?>"><?= $d ?></th>
                        <?php endfor; ?>
                    <?php else: ?>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <th><?= e(ProkerModel::bulanShort($m)) ?></th>
                        <?php endfor; ?>
                    <?php endif; ?>
                    <th>Rekap</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($programs)): ?>
                    <tr>
                        <td colspan="<?= ($modeMatrix === 'tanggal' ? $daysInMonth : 12) + 4 ?>" style="text-align:center;padding:18px;color:#64748b;">
                            Belum ada Program Kerja Support System pada periode ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($programs as $idx => $pr):
                        $mulaiTs   = strtotime((string)$pr['tanggal_mulai']);
                        $selesaiTs = strtotime((string)$pr['tanggal_selesai']);
                        $mulaiYm   = (int)date('Ym', $mulaiTs);
                        $selesaiYm = (int)date('Ym', $selesaiTs);
                        $cT = 0; $cP = 0; $cX = 0;
                    ?>
                        <tr>
                            <td class="col-no"><?= $idx + 1 ?></td>
                            <td class="col-prog">
                                <div class="prog-name"><?= e($pr['nama_program']) ?></div>
                                <div class="prog-meta">
                                    <?= e(ProkerModel::formatTanggalIndo($pr['tanggal_mulai'])) ?> – <?= e(ProkerModel::formatTanggalIndo($pr['tanggal_selesai'])) ?>
                                    <?= !empty($pr['bidang']) ? (' • ' . e($pr['bidang'])) : '' ?>
                                </div>
                            </td>
                            <td class="col-pic">
                                <div style="font-weight:700;"><?= e($pr['peg_nama_tampil']) ?></div>
                                <div class="prog-meta"><?= e($pr['jabatan'] ?: 'Support System') ?></div>
                            </td>

                            <?php if ($modeMatrix === 'tanggal'): ?>
                                <?php for ($d = 1; $d <= $daysInMonth; $d++):
                                    $dtStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                                    $ts = strtotime($dtStr);
                                    $inSched = ($ts >= $mulaiTs && $ts <= $selesaiTs);
                                    $st = $pr['daily_matrix'][$dtStr]['status'] ?? '';
                                    $cls = ''; $sym = '';
                                    if ($st === 'terlaksana') { $cls = 'c-ter'; $sym = '✓'; $cT++; }
                                    elseif ($st === 'on_progress') { $cls = 'c-prog'; $sym = '◔'; $cP++; }
                                    elseif ($st === 'tidak_terlaksana') { $cls = 'c-tdk'; $sym = '✕'; $cX++; }
                                    elseif ($inSched) { $cls = 'c-sch'; $sym = '•'; }
                                ?>
                                    <td class="col-cell <?= $cls ?>"><?= $sym ?></td>
                                <?php endfor; ?>
                            <?php else: ?>
                                <?php for ($m = 1; $m <= 12; $m++):
                                    $ymInt = (int)sprintf('%04d%02d', $tahun, $m);
                                    $inSched = ($ymInt >= $mulaiYm && $ymInt <= $selesaiYm);
                                    $st = $pr['monthly_matrix'][$m]['status'] ?? '';
                                    if ($st === '' && !empty($pr['month_rollup'][$m])) {
                                        $ru = $pr['month_rollup'][$m];
                                        if ($ru['on_progress'] > 0) $st = 'on_progress';
                                        elseif ($ru['terlaksana'] > 0 && $ru['tidak_terlaksana'] === 0) $st = 'terlaksana';
                                        elseif ($ru['terlaksana'] > 0 && $ru['tidak_terlaksana'] > 0) $st = 'on_progress';
                                        elseif ($ru['tidak_terlaksana'] > 0) $st = 'tidak_terlaksana';
                                    }
                                    $cls = ''; $sym = '';
                                    if ($st === 'terlaksana') { $cls = 'c-ter'; $sym = '✓'; $cT++; }
                                    elseif ($st === 'on_progress') { $cls = 'c-prog'; $sym = '◔'; $cP++; }
                                    elseif ($st === 'tidak_terlaksana') { $cls = 'c-tdk'; $sym = '✕'; $cX++; }
                                    elseif ($inSched) { $cls = 'c-sch'; $sym = '•'; }
                                ?>
                                    <td class="col-month <?= $cls ?>"><?= $sym ?></td>
                                <?php endfor; ?>
                            <?php endif; ?>

                            <?php
                            $rowPctPrint = $modeMatrix === 'tanggal'
                                ? (float)($pr['bulan_eval']['pct'] ?? ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $bulan)['pct'])
                                : (float)($pr['tahun_pct'] ?? ProkerModel::computeProgramYearProgressPct($pr));
                            ?>
                            <td class="col-sum">
                                <div style="font-size:8.5pt;font-weight:900;color:<?= $rowPctPrint >= 100 ? '#047857' : ($rowPctPrint > 0 ? '#b45309' : '#64748b') ?>;"><?= number_format($rowPctPrint, 0) ?>%</div>
                                <span style="color:#047857"><?= $cT ?>✓</span>
                                <span style="color:#b45309"><?= $cP ?>◔</span>
                                <span style="color:#be123c"><?= $cX ?>✕</span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($modeMatrix === 'bulan' && !empty($stats['monthly_summary'])): ?>
                <tfoot>
                    <tr style="background:#f1f5f9;font-weight:700;">
                        <td colspan="3" style="padding:4px 6px;text-align:right;">Progress % Terlaksana Per Bulan:</td>
                        <?php for ($m = 1; $m <= 12; $m++):
                            $ms = $stats['monthly_summary'][$m] ?? ['total' => 0, 'terlaksana' => 0, 'pct_terlaksana' => 0];
                            $mTot = (int)$ms['total'];
                            $mPct = (float)$ms['pct_terlaksana'];
                            $colColor = $mTot === 0 ? '#94a3b8' : ($mPct >= 100 ? '#047857' : ($mPct > 0 ? '#b45309' : '#be123c'));
                        ?>
                            <td style="text-align:center;color:<?= $colColor ?>;">
                                <?= $mTot > 0 ? (number_format($mPct, 0) . '%') : '—' ?>
                            </td>
                        <?php endfor; ?>
                        <td style="text-align:center;background:#059669;color:#fff;font-weight:900;">
                            <?= number_format((float)($stats['pct_terlaksana'] ?? 0), 0) ?>%
                        </td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>

        <div class="ttd-grid">
            <div class="ttd-box">
                <div>Mengetahui,</div>
                <div><strong>Atasan Langsung</strong></div>
                <div class="ttd-space"></div>
                <div class="ttd-name"><?= e($ttdAtasan) ?></div>
            </div>
            <div class="ttd-box">
                <div>Palu, <?= e($tglCetakIndo) ?></div>
                <div><strong><?= e($ttdPembuatJab) ?></strong></div>
                <div class="ttd-space"></div>
                <div class="ttd-name"><?= e($ttdPembuat) ?></div>
            </div>
        </div>
    </div>
</body>
</html>
