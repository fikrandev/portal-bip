<?php
/**
 * Cetak Laporan Catatan Pelanggaran Siswa (A4 Landscape / F4)
 */
$periodeLabel = (!empty($filters['start_date']) || !empty($filters['end_date']))
    ? PelanggaranSiswaModel::formatTanggalIndo($filters['start_date'] ?: null) . ' s.d. ' . PelanggaranSiswaModel::formatTanggalIndo($filters['end_date'] ?: null)
    : 'Semua Periode';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pelanggaran Siswa - <?= e($unitLabel) ?></title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 10pt; color: #111; margin: 0; padding: 0; background: #fff; }
        .sheet { max-width: 297mm; margin: 0 auto; padding: 10mm; background: #fff; }
        .kop { display: flex; align-items: center; justify-content: center; gap: 14px; border-bottom: 2.5px solid #000; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
        .kop img { width: 58px; height: auto; object-fit: contain; }
        .kop h1 { font-size: 13pt; margin: 0; text-transform: uppercase; }
        .kop h2 { font-size: 11.5pt; margin: 2px 0 0; text-transform: uppercase; }
        .kop p { font-size: 9.5pt; margin: 2px 0 0; }
        .meta { display: flex; justify-content: space-between; font-size: 9.5pt; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 9.2pt; }
        th, td { border: 1px solid #222; padding: 4px 6px; vertical-align: top; }
        th { background: #fef3c7; font-weight: bold; text-align: center; }
        .tc { text-align: center; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 4px; font-weight: bold; font-size: 8.5pt; }
        .b-ringan { background: #fef3c7; color: #92400e; }
        .b-sedang { background: #ffedd5; color: #9a3412; }
        .b-berat  { background: #ffe4e6; color: #9f1239; }
        .ttd-table, .ttd-table td { border: none; text-align: center; }
        @media print { .no-print { display: none !important; } .sheet { padding: 0; } }
        @media screen {
            body { background: #e2e8f0; padding: 16px; }
            .sheet { box-shadow: 0 4px 16px rgba(0,0,0,.1); border-radius: 6px; }
            .no-print { position: fixed; top: 14px; right: 18px; display: flex; gap: 8px; }
            .btn { padding: 8px 14px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; color: #fff; background: #d97706; font-family: sans-serif; font-size: 12px; }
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
                <h2>LAPORAN CATATAN PELANGGARAN &amp; PEMBINAAN SISWA</h2>
                <p>Unit: <?= e($unitLabel) ?><?= !empty($filters['kelas']) ? ' • Kelas: ' . e($filters['kelas']) : '' ?> • Periode: <?= e($periodeLabel) ?></p>
            </div>
        </div>

        <div class="meta">
            <div>
                Total Kasus: <strong><?= (int)$summary['total_kasus'] ?></strong>
                (Ringan: <?= (int)$summary['total_ringan'] ?>, Sedang: <?= (int)$summary['total_sedang'] ?>, Berat: <?= (int)$summary['total_berat'] ?>)
                • Total Poin: <strong><?= (int)$summary['total_poin'] ?></strong>
            </div>
            <div>Dicetak: <?= date('d/m/Y H:i') ?> WITA</div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 3%;">No</th>
                    <th style="width: 10%;">Tanggal / Jam</th>
                    <th style="width: 16%;">Nama Siswa &amp; NISN</th>
                    <th style="width: 9%;">Kelas</th>
                    <th style="width: 8%;">Kategori / Poin</th>
                    <th style="width: 22%;">Jenis Pelanggaran &amp; Lokasi</th>
                    <th style="width: 18%;">Tindakan Pembinaan</th>
                    <th style="width: 8%;">Status</th>
                    <th style="width: 6%;">Pencatat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                    <tr><td colspan="9" class="tc" style="padding: 16px;">Tidak ada catatan pelanggaran siswa pada periode ini.</td></tr>
                <?php else: foreach ($records as $i => $r):
                    $bCls = $r['kategori'] === 'Berat' ? 'b-berat' : ($r['kategori'] === 'Sedang' ? 'b-sedang' : 'b-ringan');
                ?>
                    <tr>
                        <td class="tc"><?= $i + 1 ?></td>
                        <td class="tc"><?= e(PelanggaranSiswaModel::formatTanggalIndo($r['tanggal'])) ?><br><small><?= e(substr((string)$r['waktu'], 0, 5)) ?></small></td>
                        <td><strong><?= e($r['nama_siswa']) ?></strong><br><small>NISN: <?= e($r['nisn'] ?: '-') ?></small></td>
                        <td class="tc"><?= e($r['kelas']) ?><?= !empty($r['unit']) ? '<br><small>' . e($r['unit']) . '</small>' : '' ?></td>
                        <td class="tc"><span class="badge <?= $bCls ?>"><?= e($r['kategori']) ?></span><br><strong>+<?= (int)$r['poin'] ?></strong></td>
                        <td>
                            <strong><?= e($r['jenis_pelanggaran']) ?></strong>
                            <?php if (!empty($r['lokasi'])): ?><br><small>Lokasi: <?= e($r['lokasi']) ?></small><?php endif; ?>
                            <?php if (!empty($r['kronologi'])): ?><br><small><em><?= e($r['kronologi']) ?></em></small><?php endif; ?>
                        </td>
                        <td><?= e($r['tindakan_pembinaan']) ?></td>
                        <td class="tc"><?= e($r['status']) ?></td>
                        <td><?= e($r['pencatat_label'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <table class="ttd-table" style="margin-top: 22px; page-break-inside: avoid;">
            <tr>
                <td style="width: 50%;">
                    Mengetahui,<br><strong>Kepala Sekolah</strong>
                    <div style="height: 56px;"></div>
                    <strong>_____________________________</strong>
                </td>
                <td style="width: 50%;">
                    Palu, <?= PelanggaranSiswaModel::formatTanggalIndo(date('Y-m-d')) ?><br>
                    <strong>Wakasek Kesiswaan / Guru BK</strong>
                    <div style="height: 56px;"></div>
                    <strong>_____________________________</strong>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
