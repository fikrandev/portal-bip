<?php
/**
 * Cetak Buku Nilai Per Kelas (Landscape A4)
 * Modul Kelola Perangkat Pembelajaran
 */
$logoUrl = defined('SYS_APP_LOGO') && SYS_APP_LOGO ? url(ltrim(SYS_APP_LOGO, '/')) : '';
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Yayasan Bina Insan Palu';
$taLabel = $selected_ta['nama_tahun'] ?? ($selected_ta['nama'] ?? ($selected_ta['tahun_ajaran'] ?? date('Y') . '/' . (date('Y') + 1)));
$kelasNama = $active_tab['nama_kelas'] ?? '-';
$unitNama = $active_tab['unit'] ?? '-';
$mapelNama = $active_mapel['mata_pelajaran'] ?? '-';
$guruNama = $active_mapel['guru_nama'] ?? (Auth::name() ?: '-');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Nilai - Kelas <?= e($kelasNama) ?> - <?= e($mapelNama) ?></title>
    <style>
        @page { size: A4 landscape; margin: 10mm 12mm; }
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; background: #f1f5f9; margin: 0; padding: 18px; }
        .toolbar { max-width: 1120px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 0; padding: 8px 16px; border-radius: 10px; font-weight: 700; font-size: 12.5px; cursor: pointer; }
        .btn-print { background: #059669; color: #fff; }
        .btn-close { background: #e2e8f0; color: #334155; }
        .sheet { max-width: 1120px; margin: 0 auto; background: #fff; padding: 24px 28px; border-radius: 12px; box-shadow: 0 8px 28px rgba(15,23,42,.08); }
        .header { display: flex; align-items: center; gap: 14px; border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .header img { width: 52px; height: 52px; object-fit: contain; }
        .header h1 { margin: 0; font-size: 16px; text-transform: uppercase; letter-spacing: .4px; }
        .header p { margin: 3px 0 0; font-size: 12px; color: #475569; }
        .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px 18px; font-size: 11.5px; background: #f8fafc; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 14px; }
        .meta strong { color: #0f172a; }
        table.tbl { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 14px; }
        table.tbl th, table.tbl td { border: 1px solid #cbd5e1; padding: 5px 6px; }
        table.tbl thead th { background: #f1f5f9; font-weight: 800; text-align: center; text-transform: uppercase; font-size: 10px; }
        table.tbl td.ctr { text-align: center; }
        table.tbl td.num { text-align: center; font-family: monospace; font-weight: 700; }
        .low { color: #be123c; background: #fff1f2; }
        .ok { color: #047857; }
        .tp-legend { font-size: 10.5px; margin-bottom: 14px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; background: #fafafa; }
        .tp-legend h4 { margin: 0 0 6px; font-size: 11px; text-transform: uppercase; color: #334155; }
        .tp-legend ul { margin: 0; padding-left: 16px; columns: 2; column-gap: 24px; }
        .tp-legend li { margin-bottom: 3px; break-inside: avoid; }
        .sign { display: flex; justify-content: space-between; margin-top: 22px; font-size: 11.5px; page-break-inside: avoid; }
        .sign-col { width: 220px; text-align: center; }
        .sign-space { height: 56px; }
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Buku Nilai</button>
</div>
<div class="sheet">
    <div class="header">
        <?php if ($logoUrl): ?><img src="<?= e($logoUrl) ?>" alt="Logo"><?php endif; ?>
        <div>
            <h1><?= e($appName) ?></h1>
            <p>BUKU NILAI PER KELAS BERBASIS TUJUAN PEMBELAJARAN (TP) RPP</p>
        </div>
    </div>

    <div class="meta">
        <div>Kelas / Unit : <strong>Kelas <?= e($kelasNama) ?> (<?= e($unitNama ?: '-') ?>)</strong></div>
        <div>Mata Pelajaran : <strong><?= e($mapelNama) ?></strong></div>
        <div>Tahun Ajaran : <strong><?= e($taLabel) ?> (<?= e($filter_semester) ?>)</strong></div>
        <div>Guru Pengampu : <strong><?= e($guruNama) ?></strong></div>
        <div>KKTP / KKM : <strong><?= (int)$kkm ?></strong></div>
        <div>Ketuntasan : <strong><?= (int)$kpi['tuntas_cnt'] ?> / <?= (int)$kpi['dinilai_cnt'] ?> Siswa (<?= number_format($kpi['tuntas_pct'], 1) ?>%)</strong></div>
    </div>

    <?php if (!empty($tp_columns)): ?>
        <div class="tp-legend">
            <h4>Keterangan Tujuan Pembelajaran (TP) dari RPP</h4>
            <ul>
                <?php foreach ($tp_columns as $col): ?>
                    <li><strong><?= e($col['tp_kode']) ?>:</strong> <?= e($col['tp_label']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:82px;">NIS</th>
                <th style="text-align:left;min-width:170px;">Nama Siswa</th>
                <th style="width:28px;">L/P</th>
                <?php foreach ($tp_columns as $col): ?>
                    <th style="width:46px;"><?= e($col['tp_kode']) ?></th>
                <?php endforeach; ?>
                <th style="width:52px;">Rata TP</th>
                <th style="width:44px;">STS</th>
                <th style="width:44px;">SAS</th>
                <th style="width:52px;">Akhir</th>
                <th style="width:36px;">Pred</th>
                <th style="width:66px;">Ket.</th>
                <th style="text-align:left;">Catatan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($student_rows)): ?>
                <tr><td colspan="<?= 11 + count($tp_columns) ?>" class="ctr" style="padding:18px;color:#94a3b8;">Belum ada data siswa pada kelas ini.</td></tr>
            <?php else: foreach ($student_rows as $i => $row):
                $s = $row['siswa'];
                $sum = $row['summary'];
            ?>
                <tr>
                    <td class="ctr"><?= $i + 1 ?></td>
                    <td class="ctr" style="font-family:monospace;"><?= e($s['nis'] ?: ($s['nisn'] ?: '-')) ?></td>
                    <td><strong><?= e($s['nama_siswa']) ?></strong></td>
                    <td class="ctr"><?= e($s['jenis_kelamin'] ?: '-') ?></td>
                    <?php foreach ($tp_columns as $col):
                        $v = $row['scores'][$col['col_key']] ?? null;
                    ?>
                        <td class="num <?= ($v !== null && (float)$v < $kkm) ? 'low' : '' ?>">
                            <?= $v !== null ? rtrim(rtrim(number_format((float)$v, 1, '.', ''), '0'), '.') : '-' ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="num"><?= $sum['avg_tp'] !== null ? number_format($sum['avg_tp'], 1) : '-' ?></td>
                    <td class="num"><?= $row['rekap']['nilai_sts'] !== null ? rtrim(rtrim(number_format((float)$row['rekap']['nilai_sts'], 1, '.', ''), '0'), '.') : '-' ?></td>
                    <td class="num"><?= $row['rekap']['nilai_sas'] !== null ? rtrim(rtrim(number_format((float)$row['rekap']['nilai_sas'], 1, '.', ''), '0'), '.') : '-' ?></td>
                    <td class="num <?= $sum['tuntas'] === false ? 'low' : ($sum['tuntas'] === true ? 'ok' : '') ?>">
                        <?= $sum['nilai_akhir'] !== null ? number_format($sum['nilai_akhir'], 1) : '-' ?>
                    </td>
                    <td class="ctr"><strong><?= e($sum['predikat']) ?></strong></td>
                    <td class="ctr"><?= $sum['tuntas'] === null ? '-' : ($sum['tuntas'] ? 'Tuntas' : 'Remedial') ?></td>
                    <td><?= e($row['rekap']['catatan']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="sign">
        <div class="sign-col">
            <div>Mengetahui,</div>
            <div>Kepala Sekolah</div>
            <div class="sign-space"></div>
            <div style="font-weight:700;text-decoration:underline;">( ........................................ )</div>
        </div>
        <div class="sign-col">
            <div>Palu, <?= date('d/m/Y') ?></div>
            <div>Guru Mata Pelajaran</div>
            <div class="sign-space"></div>
            <div style="font-weight:700;text-decoration:underline;"><?= e($guruNama) ?></div>
        </div>
    </div>
</div>
</body>
</html>
