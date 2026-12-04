<?php
/**
 * Cetak Rekap Penggajian Grup - Modul Penggajian
 * @var array $grup
 * @var array $detailList
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Yayasan Bina Insan Palu';
$totPend = 0.0;
$totPot = 0.0;
$totBersih = 0.0;
foreach ($detailList as $d) {
    $totPend += (float)$d['total_pendapatan'] + max(0, (float)$d['penyesuaian_lain']);
    $totPot += (float)$d['total_potongan'] + abs(min(0, (float)$d['penyesuaian_lain']));
    $totBersih += (float)$d['gaji_bersih'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Penggajian - <?= e($grup['nama_grup']) ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 20px; }
        .toolbar { max-width: 1120px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 0; padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; }
        .btn-print { background: #059669; color: #fff; }
        .btn-close { background: #e2e8f0; color: #334155; }
        .sheet { max-width: 1120px; margin: 0 auto; background: #fff; padding: 24px 28px; border-radius: 12px; box-shadow: 0 6px 24px rgba(15,23,42,.07); }
        h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .sub { font-size: 12px; color: #475569; margin: 4px 0 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        th { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 7px 6px; text-align: left; font-size: 10.5px; text-transform: uppercase; }
        td { border: 1px solid #e2e8f0; padding: 6px; vertical-align: middle; }
        td.num, th.num { text-align: right; white-space: nowrap; font-family: monospace; }
        td.ctr, th.ctr { text-align: center; }
        tfoot td { background: #ecfdf5; font-weight: 800; border-top: 2px solid #059669; }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Rekapitulasi</button>
</div>
<div class="sheet">
    <h1>REKAPITULASI PENGGAJIAN — <?= e($appName) ?></h1>
    <div class="sub">
        Grup: <strong><?= e($grup['nama_grup']) ?></strong> (<?= e($grup['kode_grup']) ?>) &bull;
        Periode Absen &amp; Jurnal: <strong><?= date('d/m/Y', strtotime($grup['periode_awal'])) ?> s/d <?= date('d/m/Y', strtotime($grup['periode_akhir'])) ?></strong> &bull;
        Jumlah Pegawai: <strong><?= count($detailList) ?></strong>
    </div>
    <table>
        <thead>
            <tr>
                <th class="ctr">No</th>
                <th>Nama Pegawai</th>
                <th>Unit / Jabatan</th>
                <th class="ctr">Jenis</th>
                <th class="ctr">Hadir / HK</th>
                <th class="ctr">Telat / Alpa</th>
                <th>Tunjangan Kinerja (Jurnal Guru / Support System)</th>
                <th class="num">Pendapatan</th>
                <th class="num">Potongan</th>
                <th class="num">Gaji Bersih</th>
                <th class="ctr">Bayar</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($detailList as $i => $d): $isGuru = ($d['kategori_pegawai'] === 'guru'); ?>
            <tr>
                <td class="ctr"><?= $i + 1 ?></td>
                <td><strong><?= e($d['nama_pegawai']) ?></strong><div style="font-size:10px;color:#64748b;">NIY: <?= e($d['niy'] ?: '-') ?></div></td>
                <td><?= e($d['unit_tugas'] ?: '-') ?><div style="font-size:10px;color:#64748b;"><?= e($d['jabatan'] ?: '-') ?></div></td>
                <td class="ctr"><?= $isGuru ? 'GURU' : 'SUPPORT' ?></td>
                <td class="ctr"><?= (int)$d['hadir'] ?> / <?= (int)$d['hari_kerja'] ?></td>
                <td class="ctr"><?= (int)$d['terlambat'] ?> / <?= (int)$d['alpa'] ?></td>
                <td>
                    <?php if ($isGuru): ?>
                        Jurnal Guru: <strong><?= (int)$d['jurnal_guru_sesi'] ?> PIC</strong> (<?= (int)($d['jurnal_guru_pic'] ?? 0) ?> Kls &bull; <?= (int)$d['jurnal_guru_jp'] ?> JP)
                    <?php else: ?>
                        <?php $jsPctCetak = rtrim(rtrim(number_format((float)($d['jurnal_staff_persen'] ?? 0), 1, ',', '.'), '0'), ','); ?>
                        Jurnal Support: <strong><?= $jsPctCetak ?>%</strong> (<?= (int)$d['jurnal_staff_sesi'] ?> sesi &bull; <?= (int)$d['jurnal_staff_selesai'] ?> sls)
                    <?php endif; ?>
                </td>
                <td class="num">Rp <?= number_format((float)$d['total_pendapatan'] + max(0, (float)$d['penyesuaian_lain']), 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format((float)$d['total_potongan'] + abs(min(0, (float)$d['penyesuaian_lain'])), 0, ',', '.') ?></td>
                <td class="num"><strong>Rp <?= number_format((float)$d['gaji_bersih'], 0, ',', '.') ?></strong></td>
                <td class="ctr"><?= $d['status_bayar'] === 'sudah' ? 'Sudah' : 'Belum' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7" style="text-align:right;">TOTAL KESELURUHAN</td>
                <td class="num">Rp <?= number_format($totPend, 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format($totPot, 0, ',', '.') ?></td>
                <td class="num">Rp <?= number_format($totBersih, 0, ',', '.') ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
</body>
</html>
