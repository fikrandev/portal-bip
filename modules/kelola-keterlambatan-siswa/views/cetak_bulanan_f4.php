<?php
/**
 * Cetak Laporan Bulanan Keterlambatan Siswa Per Kelas — Kertas F4 / Folio (215mm x 330mm)
 * Lengkap dengan Grafik Persentase (SVG Vector), Peringatan Siswa >= 3x Terlambat,
 * Rekap Per Siswa, dan Rincian Harian.
 *
 * @var array  $report
 * @var array  $unitAssets
 * @var string $kepsekNama
 * @var string $kepsekNip
 * @var string $kepsekJab
 * @var string $namaSekolah
 */

$kopImgUrl    = trim((string)($unitAssets['kop_url'] ?? ''));
$footerImgUrl = trim((string)($unitAssets['footer_url'] ?? ''));

$bulanLabel   = (string)($report['bulan_label'] ?? '');
$unitLabel    = !empty($report['unit']) ? ('UNIT ' . $report['unit']) : 'SEMUA UNIT';
$kelasLabel   = !empty($report['kelas']) ? ('Kelas ' . $report['kelas']) : 'Semua Kelas';
$waliKelas    = trim((string)($report['wali_kelas_nama'] ?? ''));

$totalSiswa      = (int)($report['total_siswa_aktif'] ?? 0);
$tepatWaktu      = (int)($report['total_siswa_tepat_waktu'] ?? 0);
$siswaTelat      = (int)($report['total_siswa_terlambat'] ?? 0);
$siswa12x        = (int)($report['siswa_1_2x'] ?? 0);
$siswa3xPlus     = (int)($report['siswa_3x_plus'] ?? 0);
$pctTepat        = (float)($report['pct_tepat_waktu'] ?? 100.0);
$pctTelat        = (float)($report['pct_terlambat'] ?? 0.0);
$pct12x          = (float)($report['pct_1_2x'] ?? 0.0);
$pct3xPlus       = (float)($report['pct_3x_plus'] ?? 0.0);

$totalKejadian   = (int)($report['total_kejadian'] ?? 0);
$totalMenit      = (int)($report['total_menit'] ?? 0);
$avgMenit        = (float)($report['avg_menit'] ?? 0.0);
$alertStudents   = $report['alert_students'] ?? [];
$studentsRanking = $report['students_ranking'] ?? [];
$byKelas         = $report['by_kelas'] ?? [];
$byAlasan        = $report['by_alasan'] ?? [];
$byWeek          = $report['by_week'] ?? [];
$records         = $report['records'] ?? [];

// Parameter Donut SVG (r = 52, keliling C = 2 * pi * r = 326.726)
$donutR = 52;
$donutC = 2 * M_PI * $donutR;
$segTepatLen = ($pctTepat / 100.0) * $donutC;
$seg12xLen   = ($pct12x / 100.0) * $donutC;
$seg3xLen    = ($pct3xPlus / 100.0) * $donutC;

$offTepat = 0.0;
$off12x   = -$segTepatLen;
$off3x    = -($segTepatLen + $seg12xLen);

$tanggalCetakIndo = KeterlambatanSiswaModel::formatTanggalIndo(date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan Keterlambatan <?= htmlspecialchars($kelasLabel) ?> — <?= htmlspecialchars($bulanLabel) ?> (F4)</title>
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: "Times New Roman", Times, Georgia, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .25);
        }
        .toolbar-badge {
            display: inline-block;
            background: #4f46e5;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 999px;
            margin-right: 8px;
        }
        .btn {
            border: 0;
            border-radius: 10px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print { background: #10b981; color: #fff; }
        .btn-back  { background: #334155; color: #f8fafc; }

        .wrap {
            padding: 22px 14px 48px;
            display: flex;
            justify-content: center;
        }
        /* Ukuran Kertas F4 / Folio: 215mm x 330mm */
        .sheet-f4 {
            width: 215mm;
            min-height: 330mm;
            background: #ffffff;
            padding: 12mm 14mm 12mm 14mm;
            box-shadow: 0 12px 35px rgba(15, 23, 42, .16);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .kop-img-wrap img {
            width: 100%;
            height: auto;
            max-height: 145px;
            object-fit: contain;
            display: block;
            margin: 0 auto 10px;
        }
        .footer-img-wrap img {
            width: 100%;
            height: auto;
            max-height: 95px;
            object-fit: contain;
            display: block;
            margin: 12px auto 0;
        }
        .kop-fallback {
            text-align: center;
            border-bottom: 3px double #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-fallback h1 { margin: 0; font-size: 14.5pt; text-transform: uppercase; letter-spacing: .5px; }
        .kop-fallback p  { margin: 2px 0 0; font-size: 9.8pt; color: #334155; }

        .doc-title { text-align: center; margin: 4px 0 12px; }
        .doc-title h2 { margin: 0 0 3px; font-size: 12.5pt; text-transform: uppercase; text-decoration: underline; letter-spacing: .3px; }
        .doc-title p  { margin: 0; font-size: 9.8pt; color: #334155; }

        /* KPI Grid */
        .kpi-grid {
            display: table;
            width: 100%;
            table-layout: fixed;
            border-spacing: 6px 0;
            margin: 0 -6px 12px;
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
        }
        .kpi-card {
            display: table-cell;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 7px 9px;
            background: #f8fafc;
            vertical-align: top;
        }
        .kpi-card.emerald { border-color: #6ee7b7; background: #ecfdf5; }
        .kpi-card.amber   { border-color: #fcd34d; background: #fffbeb; }
        .kpi-card.rose    { border-color: #fda4af; background: #fff1f2; }
        .kpi-lbl { font-size: 7.4pt; font-weight: 800; text-transform: uppercase; color: #475569; }
        .kpi-val { font-size: 14pt; font-weight: 900; color: #0f172a; margin: 2px 0; line-height: 1.1; }
        .kpi-card.emerald .kpi-val { color: #047857; }
        .kpi-card.amber   .kpi-val { color: #b45309; }
        .kpi-card.rose    .kpi-val { color: #be123c; }
        .kpi-sub { font-size: 7.3pt; color: #64748b; }

        /* Charts Section */
        .charts-grid {
            display: table;
            width: 100%;
            table-layout: fixed;
            border-spacing: 8px 0;
            margin: 0 -8px 12px;
            page-break-inside: avoid;
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
        }
        .chart-box {
            display: table-cell;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 9px 11px;
            background: #ffffff;
            vertical-align: top;
        }
        .chart-title {
            font-size: 8.8pt;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 7px;
            padding-bottom: 4px;
            border-bottom: 1px solid #e2e8f0;
            text-transform: uppercase;
            letter-spacing: .2px;
        }
        .donut-wrap {
            display: table;
            width: 100%;
        }
        .donut-svg-cell {
            display: table-cell;
            width: 128px;
            vertical-align: middle;
            text-align: center;
        }
        .donut-legend-cell {
            display: table-cell;
            vertical-align: middle;
            padding-left: 8px;
        }
        .leg-row {
            margin-bottom: 6px;
            font-size: 7.8pt;
            line-height: 1.3;
        }
        .leg-dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 3px;
            margin-right: 5px;
            vertical-align: middle;
        }
        .bar-item { margin-bottom: 6px; font-size: 7.8pt; }
        .bar-head {
            display: flex;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 2px;
        }
        .bar-track {
            width: 100%;
            height: 9px;
            background: #f1f5f9;
            border-radius: 999px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .bar-fill {
            height: 100%;
            border-radius: 999px;
        }

        /* Alert Box >= 3x */
        .alert-box {
            border: 1.5px solid #e11d48;
            background: #fff1f2;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .alert-box.safe {
            border-color: #10b981;
            background: #ecfdf5;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 8.5pt;
            color: #065f46;
            font-weight: 700;
        }
        .alert-head {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 8.8pt;
            font-weight: 800;
            color: #9f1239;
            margin: 0 0 6px;
        }

        /* Section Titles & Tables */
        .sec-title {
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            font-size: 9pt;
            font-weight: 800;
            color: #0f172a;
            margin: 10px 0 5px;
            text-transform: uppercase;
            letter-spacing: .2px;
        }
        table.tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
            margin-bottom: 10px;
        }
        table.tbl th, table.tbl td {
            border: 1px solid #334155;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.tbl thead th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
            font-size: 8pt;
        }
        table.tbl tr.row-alert td {
            background: #fff1f2;
        }
        .ctr { text-align: center; }
        .rgt { text-align: right; }
        .pill-red {
            display: inline-block;
            background: #e11d48;
            color: #fff;
            padding: 1px 6px;
            border-radius: 999px;
            font-family: system-ui, sans-serif;
            font-size: 7.4pt;
            font-weight: 800;
        }
        .pill-amb {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            padding: 1px 6px;
            border-radius: 999px;
            font-family: system-ui, sans-serif;
            font-size: 7.4pt;
            font-weight: 700;
        }
        .pill-ok {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            padding: 1px 6px;
            border-radius: 999px;
            font-family: system-ui, sans-serif;
            font-size: 7.4pt;
            font-weight: 700;
        }

        /* Signature */
        .ttd {
            display: table;
            width: 100%;
            margin-top: 16px;
            page-break-inside: avoid;
            font-size: 10pt;
        }
        .ttd-col {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .ttd-space { height: 52px; }
        .ttd-nama  { font-weight: 700; text-decoration: underline; }

        @page {
            size: 215mm 330mm portrait;
            margin: 11mm 13mm;
        }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .wrap { padding: 0; display: block; }
            .sheet-f4 {
                width: auto;
                min-height: 304mm;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <div style="font-size:13px;font-weight:700;">
        <span class="toolbar-badge">FOLIO F4 (215 × 330 mm)</span>
        Laporan Bulanan Keterlambatan &bull; <?= htmlspecialchars($kelasLabel) ?> &bull; <?= htmlspecialchars($bulanLabel) ?>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="<?= htmlspecialchars(url('kelola-keterlambatan-siswa')) ?>" class="btn btn-back">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-print">&#128424; Cetak F4 / Simpan PDF</button>
    </div>
</div>

<div class="wrap">
    <article class="sheet-f4">
        <div>
            <!-- KOP SURAT -->
            <?php if ($kopImgUrl !== ''): ?>
                <div class="kop-img-wrap"><img src="<?= htmlspecialchars($kopImgUrl) ?>" alt="Kop Surat"></div>
            <?php else: ?>
                <div class="kop-fallback">
                    <h1><?= htmlspecialchars($namaSekolah) ?></h1>
                    <p>Bidang Kesiswaan &mdash; <?= htmlspecialchars($unitLabel) ?></p>
                </div>
            <?php endif; ?>

            <!-- JUDUL LAPORAN -->
            <div class="doc-title">
                <h2>LAPORAN BULANAN KETERLAMBATAN SISWA &amp; GRAFIK PERSENTASE</h2>
                <p>
                    Periode: <strong><?= htmlspecialchars($bulanLabel) ?></strong>
                    &bull; Unit: <strong><?= htmlspecialchars($unitLabel) ?></strong>
                    &bull; Ruang Lingkup: <strong><?= htmlspecialchars($kelasLabel) ?></strong>
                    <?php if ($waliKelas !== ''): ?> &bull; Wali Kelas: <strong><?= htmlspecialchars($waliKelas) ?></strong><?php endif; ?>
                </p>
            </div>

            <!-- 4 KPI RINGKASAN PERSENTASE -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-lbl">Total Siswa Aktif</div>
                    <div class="kpi-val"><?= number_format($totalSiswa) ?></div>
                    <div class="kpi-sub">Data real <?= htmlspecialchars($kelasLabel) ?></div>
                </div>
                <div class="kpi-card emerald">
                    <div class="kpi-lbl">Tepat Waktu (0x Telat)</div>
                    <div class="kpi-val"><?= number_format($pctTepat, 1) ?>%</div>
                    <div class="kpi-sub"><?= number_format($tepatWaktu) ?> dari <?= number_format($totalSiswa) ?> siswa</div>
                </div>
                <div class="kpi-card amber">
                    <div class="kpi-lbl">Pernah Terlambat</div>
                    <div class="kpi-val"><?= number_format($pctTelat, 1) ?>%</div>
                    <div class="kpi-sub"><?= number_format($siswaTelat) ?> siswa &bull; <?= number_format($totalKejadian) ?> kejadian (rata <?= number_format($avgMenit, 0) ?> mnt)</div>
                </div>
                <div class="kpi-card rose">
                    <div class="kpi-lbl">Terlambat &ge; 3x Sebulan</div>
                    <div class="kpi-val"><?= number_format($siswa3xPlus) ?> <span style="font-size:9pt;">(<?= number_format($pct3xPlus, 1) ?>%)</span></div>
                    <div class="kpi-sub">Perlu pembinaan / panggilan ortu</div>
                </div>
            </div>

            <!-- 2 GRAFIK PERSENTASE (SVG VECTOR TAJAM UNTUK CETAK F4) -->
            <div class="charts-grid">
                <!-- Grafik 1: Donut Chart Persentase Kedisiplinan Siswa -->
                <div class="chart-box">
                    <div class="chart-title">Grafik Persentase Kedisiplinan Siswa (<?= htmlspecialchars($bulanLabel) ?>)</div>
                    <div class="donut-wrap">
                        <div class="donut-svg-cell">
                            <svg width="122" height="122" viewBox="0 0 130 130" aria-label="Grafik Persentase Kedisiplinan">
                                <circle cx="65" cy="65" r="<?= $donutR ?>" fill="none" stroke="#e2e8f0" stroke-width="16"></circle>
                                <?php if ($pctTepat > 0): ?>
                                    <circle cx="65" cy="65" r="<?= $donutR ?>" fill="none" stroke="#10b981" stroke-width="16"
                                            stroke-dasharray="<?= number_format($segTepatLen, 2, '.', '') ?> <?= number_format($donutC, 2, '.', '') ?>"
                                            stroke-dashoffset="<?= number_format($offTepat, 2, '.', '') ?>"
                                            transform="rotate(-90 65 65)"></circle>
                                <?php endif; ?>
                                <?php if ($pct12x > 0): ?>
                                    <circle cx="65" cy="65" r="<?= $donutR ?>" fill="none" stroke="#f59e0b" stroke-width="16"
                                            stroke-dasharray="<?= number_format($seg12xLen, 2, '.', '') ?> <?= number_format($donutC, 2, '.', '') ?>"
                                            stroke-dashoffset="<?= number_format($off12x, 2, '.', '') ?>"
                                            transform="rotate(-90 65 65)"></circle>
                                <?php endif; ?>
                                <?php if ($pct3xPlus > 0): ?>
                                    <circle cx="65" cy="65" r="<?= $donutR ?>" fill="none" stroke="#e11d48" stroke-width="16"
                                            stroke-dasharray="<?= number_format($seg3xLen, 2, '.', '') ?> <?= number_format($donutC, 2, '.', '') ?>"
                                            stroke-dashoffset="<?= number_format($off3x, 2, '.', '') ?>"
                                            transform="rotate(-90 65 65)"></circle>
                                <?php endif; ?>
                                <text x="65" y="61" text-anchor="middle" font-family="system-ui, sans-serif" font-size="16" font-weight="900" fill="#047857"><?= number_format($pctTepat, 1) ?>%</text>
                                <text x="65" y="75" text-anchor="middle" font-family="system-ui, sans-serif" font-size="8" font-weight="700" fill="#475569">TEPAT WAKTU</text>
                            </svg>
                        </div>
                        <div class="donut-legend-cell">
                            <div class="leg-row">
                                <span class="leg-dot" style="background:#10b981;"></span>
                                <strong>Tepat Waktu (0x)</strong><br>
                                <span style="padding-left:14px;color:#334155;"><?= $tepatWaktu ?> siswa (<strong><?= number_format($pctTepat, 1) ?>%</strong>)</span>
                            </div>
                            <div class="leg-row">
                                <span class="leg-dot" style="background:#f59e0b;"></span>
                                <strong>Terlambat 1–2 Kali</strong><br>
                                <span style="padding-left:14px;color:#334155;"><?= $siswa12x ?> siswa (<strong><?= number_format($pct12x, 1) ?>%</strong>)</span>
                            </div>
                            <div class="leg-row" style="margin-bottom:0;">
                                <span class="leg-dot" style="background:#e11d48;"></span>
                                <strong>Terlambat &ge; 3 Kali</strong><br>
                                <span style="padding-left:14px;color:#9f1239;"><?= $siswa3xPlus ?> siswa (<strong><?= number_format($pct3xPlus, 1) ?>%</strong>)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grafik 2: Batang Persentase Tren Mingguan & Alasan -->
                <div class="chart-box">
                    <div class="chart-title">Grafik Persentase Kejadian Per Minggu &amp; Alasan</div>
                    <?php if ($totalKejadian === 0): ?>
                        <div style="padding:26px 8px;text-align:center;color:#047857;font-size:8.5pt;font-weight:700;">
                            &#10004; Nihil keterlambatan (100% disiplin tepat waktu) pada periode ini.
                        </div>
                    <?php else: ?>
                        <?php foreach ($byWeek as $bw): ?>
                            <div class="bar-item">
                                <div class="bar-head">
                                    <span style="color:#334155;font-weight:600;"><?= htmlspecialchars($bw['label']) ?></span>
                                    <span style="color:#0f172a;font-weight:800;"><?= (int)$bw['cnt'] ?>x (<?= number_format((float)$bw['pct'], 1) ?>%)</span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width:<?= min(100, max(0, (float)$bw['pct'])) ?>%;background:#4f46e5;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!empty($byAlasan)): ?>
                            <div style="margin-top:8px;padding-top:6px;border-top:1px dashed #cbd5e1;">
                                <div style="font-size:7.4pt;font-weight:800;color:#475569;text-transform:uppercase;margin-bottom:4px;">Alasan Dominan (%):</div>
                                <?php foreach (array_slice($byAlasan, 0, 3) as $ba): ?>
                                    <div class="bar-item" style="margin-bottom:4px;">
                                        <div class="bar-head">
                                            <span style="color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:65%;"><?= htmlspecialchars($ba['alasan']) ?></span>
                                            <span style="color:#be123c;font-weight:800;"><?= (int)$ba['cnt'] ?>x (<?= number_format((float)$ba['pct'], 1) ?>%)</span>
                                        </div>
                                        <div class="bar-track" style="height:7px;">
                                            <div class="bar-fill" style="width:<?= min(100, max(0, (float)$ba['pct'])) ?>%;background:#e11d48;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PERINGATAN KHUSUS SISWA >= 3 KALI TERLAMBAT BULAN INI -->
            <?php if (!empty($alertStudents)): ?>
                <div class="alert-box">
                    <div class="alert-head">&#9888; PEMBERITAHUAN KHUSUS: <?= count($alertStudents) ?> SISWA TERLAMBAT &ge; 3 KALI PADA <?= strtoupper(htmlspecialchars($bulanLabel)) ?> (WAJIB PEMBINAAN / KOORDINASI ORANG TUA)</div>
                    <table class="tbl" style="margin-bottom:0;background:#fff;">
                        <thead>
                            <tr>
                                <th style="width:26px;">No</th>
                                <th>Nama Siswa &amp; Orang Tua</th>
                                <th style="width:88px;">Kelas</th>
                                <th style="width:65px;">Frekuensi</th>
                                <th style="width:65px;">Total Menit</th>
                                <th style="width:125px;">Rekomendasi Tindak Lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alertStudents as $ai => $as):
                                $ortu = trim((string)($as['nama_ayah'] ?? ''));
                                if (!empty($as['nama_ibu'])) {
                                    $ortu = $ortu !== '' ? ($ortu . ' / ' . $as['nama_ibu']) : (string)$as['nama_ibu'];
                                }
                                $fq = (int)$as['total_terlambat'];
                            ?>
                                <tr class="row-alert">
                                    <td class="ctr"><?= $ai + 1 ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($as['nama_siswa']) ?></strong>
                                        <?php if ($ortu !== ''): ?><div style="font-size:7.8pt;color:#475569;">Ortu: <?= htmlspecialchars($ortu) ?><?= !empty($as['siswa_no_hp']) ? (' (' . htmlspecialchars($as['siswa_no_hp']) . ')') : '' ?></div><?php endif; ?>
                                    </td>
                                    <td class="ctr"><?= htmlspecialchars($as['kelas']) ?></td>
                                    <td class="ctr"><span class="pill-red"><?= $fq ?>x Telat</span></td>
                                    <td class="ctr"><?= (int)$as['total_menit'] ?> mnt</td>
                                    <td class="ctr"><strong><?= $fq >= 4 ? 'Panggilan Orang Tua' : 'Peringatan &amp; Pembinaan' ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert-box safe">
                    &#10004; Tidak terdapat siswa yang terlambat &ge; 3 kali pada <?= htmlspecialchars($bulanLabel) ?> (<?= htmlspecialchars($kelasLabel) ?>).
                </div>
            <?php endif; ?>

            <!-- JIKA SEMUA KELAS DIPILIH: RINGKASAN PERSENTASE PER KELAS -->
            <?php if (empty($report['kelas']) && !empty($byKelas)): ?>
                <div class="sec-title">1. Rekapitulasi Persentase Keterlambatan Per Kelas</div>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:26px;">No</th>
                            <th>Kelas</th>
                            <th style="width:68px;">Total Siswa</th>
                            <th style="width:76px;">Siswa Telat</th>
                            <th style="width:82px;">% Siswa Telat</th>
                            <th style="width:72px;">Total Kejadian</th>
                            <th style="width:80px;">% Kejadian</th>
                            <th style="width:66px;">Rata Menit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byKelas as $ki => $bk): ?>
                            <tr>
                                <td class="ctr"><?= $ki + 1 ?></td>
                                <td><strong><?= htmlspecialchars($bk['kelas']) ?></strong></td>
                                <td class="ctr"><?= (int)$bk['total_siswa'] ?></td>
                                <td class="ctr"><?= (int)$bk['siswa_terlambat'] ?></td>
                                <td class="ctr"><strong><?= number_format((float)$bk['pct_terlambat'], 1) ?>%</strong></td>
                                <td class="ctr"><strong><?= (int)$bk['kejadian'] ?>x</strong></td>
                                <td class="ctr"><?= number_format((float)$bk['pct_kejadian'], 1) ?>%</td>
                                <td class="ctr"><?= number_format((float)$bk['avg_menit'], 0) ?> mnt</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- REKAP PER SISWA -->
            <div class="sec-title"><?= (empty($report['kelas']) && !empty($byKelas)) ? '2.' : '1.' ?> Rekapitulasi Keterlambatan Per Siswa (<?= htmlspecialchars($bulanLabel) ?>)</div>
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:26px;">No</th>
                        <th>Nama Siswa</th>
                        <th style="width:76px;">NISN</th>
                        <th style="width:86px;">Kelas</th>
                        <th style="width:55px;">Jumlah</th>
                        <th style="width:62px;">% Kasus</th>
                        <th style="width:68px;">Total / Rata</th>
                        <th style="width:92px;">Kategori</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($studentsRanking)): ?>
                        <tr><td colspan="8" class="ctr" style="padding:14px;color:#64748b;">Tidak ada catatan keterlambatan pada <?= htmlspecialchars($bulanLabel) ?> (<?= htmlspecialchars($kelasLabel) ?>).</td></tr>
                    <?php else: foreach ($studentsRanking as $si => $sr):
                        $isAlert = !empty($sr['is_alert_3x']);
                    ?>
                        <tr class="<?= $isAlert ? 'row-alert' : '' ?>">
                            <td class="ctr"><?= $si + 1 ?></td>
                            <td><strong><?= htmlspecialchars($sr['nama_siswa']) ?></strong></td>
                            <td class="ctr"><?= htmlspecialchars($sr['nisn'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($sr['kelas']) ?></td>
                            <td class="ctr"><strong><?= (int)$sr['total_terlambat'] ?>x</strong></td>
                            <td class="ctr"><?= number_format((float)$sr['pct_kejadian'], 1) ?>%</td>
                            <td class="ctr"><?= (int)$sr['total_menit'] ?>m / <?= number_format((float)$sr['avg_menit'], 0) ?>m</td>
                            <td class="ctr">
                                <?php if ($isAlert): ?>
                                    <span class="pill-red">&ge; 3x (Perhatian)</span>
                                <?php else: ?>
                                    <span class="pill-amb">1–2x (Pembinaan)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>

            <!-- RINCIAN KEJADIAN HARIAN -->
            <?php if (!empty($records)): ?>
                <div class="sec-title"><?= (empty($report['kelas']) && !empty($byKelas)) ? '3.' : '2.' ?> Rincian Catatan Keterlambatan Harian</div>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:24px;">No</th>
                            <th style="width:72px;">Tanggal</th>
                            <th style="width:44px;">Jam</th>
                            <th style="width:42px;">Telat</th>
                            <th>Nama Siswa &amp; Kelas</th>
                            <th>Alasan &amp; Tindakan Pembinaan</th>
                            <th style="width:72px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $ri => $rec): ?>
                            <tr>
                                <td class="ctr"><?= $ri + 1 ?></td>
                                <td class="ctr"><?= htmlspecialchars(KeterlambatanSiswaModel::formatTanggalIndo($rec['tanggal'])) ?></td>
                                <td class="ctr"><?= htmlspecialchars(substr((string)$rec['jam_kedatangan'], 0, 5)) ?></td>
                                <td class="ctr"><strong>+<?= (int)$rec['menit_terlambat'] ?>m</strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($rec['nama_siswa']) ?></strong>
                                    <div style="font-size:7.8pt;color:#475569;"><?= htmlspecialchars($rec['kelas']) ?></div>
                                </td>
                                <td>
                                    <div><strong>Alasan:</strong> <?= htmlspecialchars($rec['alasan']) ?></div>
                                    <div style="font-size:8pt;color:#334155;"><strong>Tindakan:</strong> <?= htmlspecialchars($rec['tindakan_pembinaan']) ?></div>
                                </td>
                                <td class="ctr"><?= htmlspecialchars($rec['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- TANDA TANGAN -->
            <div class="ttd">
                <div class="ttd-col">
                    <div>Mengetahui,</div>
                    <div><strong><?= htmlspecialchars($kepsekJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($kepsekNama ?: '( ............................................ )') ?></div>
                    <?php if ($kepsekNip !== ''): ?>
                        <div style="font-size:8.8pt;">NIP / NIY. <?= htmlspecialchars($kepsekNip) ?></div>
                    <?php endif; ?>
                </div>
                <div class="ttd-col">
                    <div>Palu, <?= htmlspecialchars($tanggalCetakIndo) ?></div>
                    <div><strong><?= $waliKelas !== '' ? ('Wali ' . htmlspecialchars($kelasLabel)) : 'Koordinator Kesiswaan / Guru Piket' ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($waliKelas ?: (Auth::name() ?: '( ............................................ )')) ?></div>
                </div>
            </div>
        </div>

        <?php if ($footerImgUrl !== ''): ?>
            <div class="footer-img-wrap"><img src="<?= htmlspecialchars($footerImgUrl) ?>" alt="Footer Surat"></div>
        <?php endif; ?>
    </article>
</div>
</body>
</html>
