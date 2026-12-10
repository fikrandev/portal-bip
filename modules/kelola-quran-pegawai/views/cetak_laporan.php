<?php
/**
 * Cetak Laporan Target Hafalan Al-Qur'an Pegawai (A4 Landscape)
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Target Hafalan Pegawai - <?= e($bulan) ?></title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 9.8pt; color: #111; margin: 0; background: #fff; }
        .sheet { max-width: 297mm; margin: 0 auto; padding: 10mm; background: #fff; }
        .kop { display: flex; align-items: center; justify-content: center; gap: 14px; border-bottom: 2.5px solid #000; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
        .kop img { width: 54px; height: auto; object-fit: contain; }
        .kop h1 { font-size: 13pt; margin: 0; text-transform: uppercase; }
        .kop h2 { font-size: 11.5pt; margin: 2px 0 0; text-transform: uppercase; }
        .kop p  { font-size: 9.2pt; margin: 2px 0 0; }
        .meta { display: flex; justify-content: space-between; font-size: 9.2pt; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 9pt; }
        th, td { border: 1px solid #222; padding: 4px 6px; vertical-align: top; }
        th { background: #d1fae5; font-weight: bold; text-align: center; }
        .tc { text-align: center; }
        .tb { font-weight: bold; }
        .ttd, .ttd td { border: none; text-align: center; }
        @media print { .no-print { display: none !important; } .sheet { padding: 0; } }
        @media screen {
            body { background: #e2e8f0; padding: 16px; }
            .sheet { box-shadow: 0 4px 16px rgba(0,0,0,.1); border-radius: 6px; }
            .no-print { position: fixed; top: 14px; right: 18px; display: flex; gap: 8px; }
            .btn { padding: 8px 14px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; color: #fff; background: #059669; font-family: sans-serif; font-size: 12px; }
            .btn-gray { background: #475569; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
        <button class="btn btn-gray" onclick="window.close()">Tutup</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <img src="<?= $logoUrl ?>" alt="Logo" onerror="this.style.display='none'">
            <div>
                <h1><?= e($namaLembaga) ?></h1>
                <h2>LAPORAN CAPAIAN TARGET HAFALAN AL-QUR'AN PEGAWAI</h2>
                <p>Periode Evaluasi: <?= e($bulan) ?><?= $unit ? ' • Unit: ' . e($unit) : '' ?><?= $statusFilter ? ' • Status: ' . e($statusFilter) : '' ?></p>
            </div>
        </div>

        <div class="meta">
            <div>
                Standar Target —
                Training: <strong><?= $targets['Training']['target_halaman_per_bulan'] ?> hal/bln (<?= $targets['Training']['target_total_juz'] ?> Juz)</strong> |
                Kontrak: <strong><?= $targets['Kontrak']['target_halaman_per_bulan'] ?> hal/bln (<?= $targets['Kontrak']['target_total_juz'] ?> Juz)</strong> |
                Tetap: <strong><?= $targets['Tetap']['target_halaman_per_bulan'] ?> hal/bln (<?= $targets['Tetap']['target_total_juz'] ?> Juz)</strong>
            </div>
            <div>Tercapai: <strong><?= (int)$summary['tercapai_bulanan'] ?>/<?= (int)$summary['total_pegawai'] ?></strong></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 3%;">No</th>
                    <th style="width: 17%;">Nama Pegawai &amp; NIY</th>
                    <th style="width: 10%;">Unit</th>
                    <th style="width: 7%;">Status</th>
                    <th style="width: 14%;">Jejak (Trn / Ktk / Ttp)</th>
                    <th style="width: 16%;">Posisi Hafalan Terakhir</th>
                    <th style="width: 11%;">Capaian Bulan</th>
                    <th style="width: 11%;">Kumulatif (Juz)</th>
                    <th style="width: 11%;">Status Target</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="tc" style="padding: 14px;">Tidak ada data pegawai.</td></tr>
                <?php else: foreach ($rows as $i => $r): ?>
                    <tr>
                        <td class="tc"><?= $i + 1 ?></td>
                        <td><strong><?= e($r['nama']) ?></strong><br><small>NIY: <?= e($r['niy']) ?></small></td>
                        <td class="tc"><?= e($r['unit_tugas']) ?></td>
                        <td class="tc tb"><?= e($r['status']) ?></td>
                        <td class="tc"><?= $r['hal_training'] ?>h / <?= $r['hal_kontrak'] ?>h / <?= $r['hal_tetap'] ?>h</td>
                        <td><?= e($r['posisi_terakhir']) ?></td>
                        <td class="tc"><strong><?= $r['hal_bulan_ini'] ?></strong> / <?= $r['target_bulan_hal'] ?> hal<br><small>(<?= $r['pct_bulan'] ?>%)</small></td>
                        <td class="tc"><strong><?= $r['total_juz_ziyadah'] ?></strong> / <?= $r['target_total_juz'] ?> Juz<br><small>(<?= $r['total_hal_ziyadah'] ?> hal)</small></td>
                        <td class="tc tb"><?= e($r['status_capaian']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <table class="ttd" style="margin-top: 24px; page-break-inside: avoid;">
            <tr>
                <td style="width: 50%;">
                    Mengetahui,<br><strong>Pimpinan Yayasan / Kepala Unit</strong>
                    <div style="height: 54px;"></div>
                    <strong>_____________________________</strong>
                </td>
                <td style="width: 50%;">
                    Palu, <?= QuranPegawaiModel::formatTanggalIndo(date('Y-m-d')) ?><br>
                    <strong>Koordinator Tahfidz / SDM</strong>
                    <div style="height: 54px;"></div>
                    <strong>_____________________________</strong>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
