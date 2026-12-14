<?php
/**
 * Cetak Riwayat KPI Pegawai (Tahun ke Tahun, Predikat & Penghargaan Terbaik)
 * Route: GET /kelola-kpi/riwayat/cetak
 * Mode:
 * - $printMode === 'single': Rapor Riwayat KPI 1 Pegawai (A4 Portrait)
 * - $printMode === 'rekap':  Rekapitulasi Riwayat KPI Semua Pegawai (A4 Landscape)
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP';
$appLogo = '';
if (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $appLogo = url(ltrim(SYS_APP_LOGO, '/'));
} elseif (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $appLogo = url(ltrim(SYS_APP_FAVICON, '/'));
}
$printMode = $printMode ?? 'rekap';
$printedAt = $printedAt ?? (date('d M Y H:i') . ' WITA');
$isLandscape = ($printMode === 'rekap');

$predTextColor = static function (?string $pred): string {
    return match (trim((string)$pred)) {
        'Sangat Baik' => '#047857',
        'Baik'        => '#0369a1',
        'Cukup'       => '#b45309',
        'Kurang'      => '#be123c',
        default       => '#475569',
    };
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak <?= $printMode === 'single' ? 'Rapor Riwayat KPI Pegawai' : 'Rekapitulasi Riwayat KPI' ?> — <?= e($appName) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #0f172a;
            margin: 18px;
            font-size: 11px;
            line-height: 1.45;
            background: #ffffff;
        }
        .actions {
            margin-bottom: 14px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 8px;
            border: none;
            background: #0284c7;
            color: #ffffff;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover { background: #0369a1; }
        .btn-back { background: #e2e8f0; color: #334155; }
        .btn-back:hover { background: #cbd5e1; }

        .kop {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .kop-logo { width: 54px; height: 54px; object-fit: contain; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { margin: 0; font-size: 16px; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop-text h2 { margin: 3px 0 0; font-size: 13px; font-weight: 700; color: #334155; }
        .kop-text p { margin: 3px 0 0; font-size: 10.5px; color: #475569; }

        .meta-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 12px;
            font-size: 11px;
            padding: 7px 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 18px;
            margin-bottom: 14px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
        }
        .info-row { display: flex; gap: 6px; font-size: 11px; }
        .info-lbl { width: 125px; color: #475569; font-weight: 700; flex-shrink: 0; }
        .info-val { font-weight: 700; color: #0f172a; }

        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #94a3b8; padding: 6px 8px; vertical-align: top; }
        th {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            font-size: 10px;
            text-transform: uppercase;
        }
        .center { text-align: center; }
        .mono { font-family: Consolas, Menlo, monospace; font-weight: 700; }
        .award-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            background: #fef3c7;
            border: 1px solid #f59e0b;
            color: #92400e;
            font-weight: 700;
            font-size: 10px;
        }
        .hist-chip {
            display: inline-block;
            margin: 1px 3px 2px 0;
            padding: 2px 6px;
            border-radius: 4px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 10px;
        }
        .ttd-wrap {
            margin-top: 26px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }
        .ttd-box { width: 230px; text-align: center; font-size: 11px; }
        .ttd-space { height: 58px; }

        @page {
            size: <?= $isLandscape ? 'A4 landscape' : 'A4 portrait' ?>;
            margin: 12mm;
        }
        @media print {
            .actions { display: none !important; }
            body { margin: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .award-pill, .hist-chip, .meta-bar, .info-grid { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" class="btn" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
        <a href="<?= url('kelola-kpi?tab=riwayat') ?>" class="btn btn-back">← Kembali ke Riwayat KPI</a>
    </div>

    <div class="kop">
        <?php if ($appLogo !== ''): ?>
            <img src="<?= e($appLogo) ?>" alt="Logo" class="kop-logo">
        <?php endif; ?>
        <div class="kop-text">
            <h1><?= e($appName) ?></h1>
            <h2><?= $printMode === 'single' ? 'LAPORAN RIWAYAT KPI PEGAWAI (TAHUN KE TAHUN)' : 'REKAPITULASI RIWAYAT KPI & PENGHARGAAN PEGAWAI' ?></h2>
            <p>Rekaman Nilai KPI, Predikat Kinerja, serta Status Terbaik / Penghargaan Lintas Periode</p>
        </div>
        <?php if ($appLogo !== ''): ?>
            <div style="width:54px;"></div>
        <?php endif; ?>
    </div>

<?php if ($printMode === 'single'):
    $peg = $singleHistory['pegawai'] ?? [];
    $tl  = $singleHistory['timeline'] ?? [];
    $st  = $singleHistory['stats'] ?? [];
    $avgPred = KpiModel::computePredikat($st['avg_nilai'] ?? null);
?>
    <div class="info-grid">
        <div class="info-row"><span class="info-lbl">Nama Pegawai</span><span class="info-val">: <?= e($peg['nama_tampil'] ?? '-') ?></span></div>
        <div class="info-row"><span class="info-lbl">Rata-rata KPI</span><span class="info-val">: <?= $st['avg_nilai'] !== null ? number_format((float)$st['avg_nilai'], 2) . ' (' . e($avgPred) . ')' : '-' ?></span></div>
        <div class="info-row"><span class="info-lbl">NIY / ID</span><span class="info-val">: <?= e($peg['niy'] ?? '-') ?></span></div>
        <div class="info-row"><span class="info-lbl">Total Periode</span><span class="info-val">: <?= (int)($st['total_periode'] ?? 0) ?> Periode</span></div>
        <div class="info-row"><span class="info-lbl">Unit Penugasan</span><span class="info-val">: <?= e($peg['unit_penugasan'] ?? '-') ?></span></div>
        <div class="info-row"><span class="info-lbl">Penghargaan Terbaik</span><span class="info-val">: <?= (int)($st['total_penghargaan'] ?? 0) ?> Kali</span></div>
        <div class="info-row"><span class="info-lbl">Jabatan</span><span class="info-val">: <?= e($peg['jabatan_penugasan'] ?? '-') ?></span></div>
        <div class="info-row"><span class="info-lbl">Dicetak Pada</span><span class="info-val">: <?= e($printedAt) ?></span></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:95px;">Tahun / Semester</th>
                <th>Periode / Folder KPI</th>
                <th style="width:55px;">Nilai</th>
                <th style="width:85px;">Predikat</th>
                <th style="width:65px;">Tren</th>
                <th>Status Terbaik / Penghargaan &amp; Keterangan</th>
                <th>Catatan Penilai</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tl)): ?>
                <tr><td colspan="8" class="center" style="padding:18px; color:#64748b;">Belum ada riwayat KPI untuk pegawai ini.</td></tr>
            <?php else: foreach ($tl as $i => $item):
                $pCol = $predTextColor($item['predikat'] ?? '');
            ?>
                <tr>
                    <td class="center"><?= $i + 1 ?></td>
                    <td class="center"><?= (int)($item['tahun'] ?? 0) ?> &bull; <?= e($item['semester'] ?? '-') ?></td>
                    <td><strong><?= e($item['nama_folder'] ?? '-') ?></strong></td>
                    <td class="center mono"><?= $item['nilai_num'] !== null ? number_format((float)$item['nilai_num'], 2) : '-' ?></td>
                    <td class="center" style="color:<?= $pCol ?>; font-weight:700;"><?= e($item['predikat'] ?? '-') ?></td>
                    <td class="center mono">
                        <?php if ($item['delta'] === null): ?>-
                        <?php elseif ($item['delta'] >= 0): ?><span style="color:#047857;">▲ +<?= number_format((float)$item['delta'], 2) ?></span>
                        <?php else: ?><span style="color:#be123c;">▼ <?= number_format((float)$item['delta'], 2) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($item['penghargaan'])): ?>
                            <span class="award-pill">🏆 <?= e($item['penghargaan']) ?></span>
                            <?php if (!empty($item['keterangan_penghargaan'])): ?>
                                <div style="margin-top:3px; font-size:10px; color:#334155;"><?= e($item['keterangan_penghargaan']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:#94a3b8;">-</span>
                        <?php endif; ?>
                    </td>
                    <td><?= !empty($item['catatan_penilai']) ? e($item['catatan_penilai']) : '-' ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

<?php else:
    $rows = $riwayatData['rows'] ?? [];
    $sum  = $riwayatData['summary'] ?? [];
    $pf   = $printFilters ?? [];
    $filterDesc = [];
    if (!empty($pf['jenjang']))  $filterDesc[] = 'Jenjang: ' . $pf['jenjang'];
    if (!empty($pf['unit']))     $filterDesc[] = 'Unit: ' . $pf['unit'];
    if (!empty($pf['tahun']))    $filterDesc[] = 'Tahun: ' . $pf['tahun'];
    if (!empty($pf['predikat'])) $filterDesc[] = 'Predikat: ' . $pf['predikat'];
    if (!empty($pf['terbaik']))  $filterDesc[] = 'Hanya Status Terbaik';
    if (!empty($pf['search']))   $filterDesc[] = 'Cari: "' . $pf['search'] . '"';
?>
    <div class="meta-bar">
        <div>
            <strong>Filter:</strong> <?= !empty($filterDesc) ? e(implode(' | ', $filterDesc)) : 'Semua Jenjang, Unit & Tahun' ?>
            &nbsp;&bull;&nbsp; <strong>Total Pegawai:</strong> <?= (int)($sum['total_pegawai'] ?? count($rows)) ?>
            &nbsp;&bull;&nbsp; <strong>Penghargaan Terbaik:</strong> <?= (int)($sum['total_awards'] ?? 0) ?>
        </div>
        <div>Dicetak: <strong><?= e($printedAt) ?></strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:175px;">Nama Pegawai &amp; NIY</th>
                <th style="width:145px;">Unit &amp; Jabatan</th>
                <th>Riwayat Nilai &amp; Predikat (Tahun ke Tahun)</th>
                <th style="width:90px;">Rata-rata &amp; Predikat</th>
                <th style="width:205px;">Status Terbaik / Penghargaan &amp; Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="center" style="padding:18px; color:#64748b;">Tidak ada data riwayat KPI yang sesuai dengan filter.</td></tr>
            <?php else: foreach ($rows as $i => $r):
                $avgCol = $predTextColor($r['avg_predikat'] ?? '');
            ?>
                <tr>
                    <td class="center"><?= $i + 1 ?></td>
                    <td>
                        <strong><?= e($r['nama']) ?></strong>
                        <?php if (!empty($r['niy']) && $r['niy'] !== '-'): ?>
                            <div style="font-size:9.5px; color:#475569; font-family:Consolas,monospace;">NIY: <?= e($r['niy']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($r['unit_penugasan']) ?></strong>
                        <div style="font-size:10px; color:#475569;"><?= e($r['jabatan_penugasan']) ?></div>
                    </td>
                    <td>
                        <?php if (empty($r['history'])): ?>
                            <span style="color:#94a3b8;">Belum ada data KPI</span>
                        <?php else: foreach ($r['history'] as $h): ?>
                            <span class="hist-chip">
                                <strong><?= (int)$h['tahun'] ?> <?= e($h['semester']) ?>:</strong>
                                <?= $h['nilai_num'] !== null ? number_format((float)$h['nilai_num'], 2) : '-' ?>
                                <?php if (!empty($h['predikat'])): ?>
                                    (<span style="color:<?= $predTextColor($h['predikat']) ?>; font-weight:700;"><?= e($h['predikat']) ?></span>)
                                <?php endif; ?>
                            </span>
                        <?php endforeach; endif; ?>
                    </td>
                    <td class="center">
                        <?php if ($r['avg_nilai'] !== null): ?>
                            <div class="mono" style="font-size:12px;"><?= number_format((float)$r['avg_nilai'], 2) ?></div>
                            <div style="color:<?= $avgCol ?>; font-weight:700; font-size:10px;"><?= e($r['avg_predikat']) ?></div>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (empty($r['awards'])): ?>
                            <span style="color:#94a3b8;">-</span>
                        <?php else: foreach ($r['awards'] as $aw): ?>
                            <div style="margin-bottom:4px;">
                                <span class="award-pill">🏆 <?= e($aw['penghargaan']) ?></span>
                                <span style="font-size:9.5px; color:#475569;">(<?= (int)$aw['tahun'] ?> <?= e($aw['semester']) ?>)</span>
                                <?php if (!empty($aw['keterangan'])): ?>
                                    <div style="font-size:10px; color:#334155; margin-top:1px;"><?= e($aw['keterangan']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
<?php endif; ?>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Palu, <?= e(KpiModel::formatTanggalIndo(date('Y-m-d'))) ?></div>
            <div style="font-weight:700; margin-top:2px;">Penilai / Pimpinan Unit,</div>
            <div class="ttd-space"></div>
            <div style="border-top:1px solid #0f172a; padding-top:3px; font-weight:700;"><?= e(Auth::name() ?: 'Admin') ?></div>
        </div>
    </div>
</body>
</html>
