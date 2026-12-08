<?php
/**
 * Cetak Laporan Resmi A4 — Modul Kelola Keterlambatan Siswa
 * Menggunakan Kop Surat & Footer gambar resmi dari Pengaturan Sistem (SuratAssetHelper).
 */
$kopImgUrl    = trim((string)($unitAssets['kop_url'] ?? ''));
$footerImgUrl = trim((string)($unitAssets['footer_url'] ?? ''));
$isRekap      = ($mode === 'rekap');
$unitTitle    = !empty($filters['unit']) ? ('UNIT ' . $filters['unit']) : 'SEMUA UNIT (YAYASAN BINA INSAN PALU)';
$periodeTxt   = (!empty($filters['date_from']) || !empty($filters['date_to']))
    ? trim(($filters['date_from'] ?: 'Awal') . ' s.d. ' . ($filters['date_to'] ?: 'Sekarang'))
    : 'Seluruh Periode Tercatat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $isRekap ? 'Rekap Keterlambatan Siswa' : 'Laporan Keterlambatan Siswa' ?> — Portal BIP</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #e2e8f0; color: #0f172a; font-family: "Times New Roman", Times, Georgia, serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .toolbar { position: sticky; top: 0; z-index: 50; background: #0f172a; color: #f8fafc; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; font-family: system-ui, -apple-system, sans-serif; }
        .btn { border: 0; border-radius: 10px; padding: 8px 16px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-print { background: #10b981; color: #fff; }
        .btn-back { background: #334155; color: #f8fafc; }
        .wrap { padding: 24px 16px 48px; display: flex; justify-content: center; }
        .sheet { width: 210mm; min-height: 297mm; background: #fff; padding: 14mm 16mm; box-shadow: 0 12px 35px rgba(15,23,42,.15); display: flex; flex-direction: column; justify-content: space-between; }
        .kop-img-wrap img { width: 100%; height: auto; max-height: 155px; object-fit: contain; display: block; margin: 0 auto 12px; }
        .footer-img-wrap img { width: 100%; height: auto; max-height: 105px; object-fit: contain; display: block; margin: 12px auto 0; }
        .kop-fallback { text-align: center; border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .kop-fallback h1 { margin: 0; font-size: 15pt; text-transform: uppercase; }
        .kop-fallback p { margin: 3px 0 0; font-size: 10pt; color: #334155; }
        .doc-title { text-align: center; margin: 8px 0 14px; }
        .doc-title h2 { margin: 0 0 4px; font-size: 13pt; text-transform: uppercase; text-decoration: underline; }
        .doc-title p { margin: 0; font-size: 10pt; color: #334155; }
        table.tbl { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 16px; }
        table.tbl th, table.tbl td { border: 1px solid #334155; padding: 5px 7px; vertical-align: top; }
        table.tbl thead th { background: #f1f5f9; font-weight: 700; text-align: center; text-transform: uppercase; font-size: 8.8pt; }
        .ctr { text-align: center; }
        .ttd { display: table; width: 100%; margin-top: 20px; page-break-inside: avoid; font-size: 10.5pt; }
        .ttd-col { display: table-cell; width: 50%; text-align: center; vertical-align: top; }
        .ttd-space { height: 58px; }
        .ttd-nama { font-weight: 700; text-decoration: underline; }
        @page { size: A4 portrait; margin: 12mm 14mm; }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .wrap { padding: 0; display: block; }
            .sheet { width: auto; min-height: 270mm; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <div style="font-size:13px;font-weight:700;">
        <?= $isRekap ? 'Rekap & Ranking Keterlambatan Siswa' : 'Laporan Riwayat Keterlambatan Siswa' ?> &bull; <?= htmlspecialchars($unitTitle) ?>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="<?= htmlspecialchars(url('kelola-keterlambatan-siswa?tab=' . ($isRekap ? 'rekap' : 'data'))) ?>" class="btn btn-back">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-print">&#128424; Cetak / Simpan PDF</button>
    </div>
</div>
<div class="wrap">
    <article class="sheet">
        <div>
            <?php if ($kopImgUrl !== ''): ?>
                <div class="kop-img-wrap"><img src="<?= htmlspecialchars($kopImgUrl) ?>" alt="Kop Surat"></div>
            <?php else: ?>
                <div class="kop-fallback">
                    <h1>YAYASAN BINA INSAN PALU</h1>
                    <p>Bidang Kesiswaan &mdash; <?= htmlspecialchars($unitTitle) ?></p>
                </div>
            <?php endif; ?>

            <div class="doc-title">
                <h2><?= $isRekap ? 'REKAPITULASI &amp; RANKING KETERLAMBATAN SISWA' : 'LAPORAN CATATAN KETERLAMBATAN SISWA' ?></h2>
                <p>
                    Unit: <strong><?= htmlspecialchars($unitTitle) ?></strong>
                    <?php if (!empty($filters['kelas'])): ?> &bull; Kelas: <strong><?= htmlspecialchars($filters['kelas']) ?></strong><?php endif; ?>
                    &bull; Periode: <strong><?= htmlspecialchars($periodeTxt) ?></strong>
                </p>
            </div>

            <?php if ($isRekap): ?>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:28px;">No</th>
                            <th>Nama Siswa</th>
                            <th style="width:85px;">NISN</th>
                            <th style="width:95px;">Unit / Kelas</th>
                            <th style="width:60px;">Frekuensi</th>
                            <th style="width:72px;">Total Menit</th>
                            <th style="width:65px;">Peringatan</th>
                            <th style="width:70px;">Panggilan</th>
                            <th style="width:80px;">Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ranking)): ?>
                            <tr><td colspan="9" class="ctr" style="padding:18px;">Tidak ada data keterlambatan pada filter terpilih.</td></tr>
                        <?php else: foreach ($ranking as $idx => $r): ?>
                            <tr>
                                <td class="ctr"><?= $idx + 1 ?></td>
                                <td><strong><?= htmlspecialchars($r['nama_siswa']) ?></strong></td>
                                <td class="ctr"><?= htmlspecialchars($r['nisn'] ?: '-') ?></td>
                                <td><?= htmlspecialchars(($r['unit'] ? $r['unit'] . ' - ' : '') . $r['kelas']) ?></td>
                                <td class="ctr"><strong><?= (int)$r['total_terlambat'] ?>x</strong></td>
                                <td class="ctr"><?= (int)$r['total_menit'] ?> mnt</td>
                                <td class="ctr"><?= (int)$r['cnt_peringatan'] ?></td>
                                <td class="ctr"><?= (int)$r['cnt_panggilan'] ?></td>
                                <td class="ctr"><?= htmlspecialchars(KeterlambatanSiswaModel::formatTanggalIndo($r['terakhir_tanggal'])) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width:26px;">No</th>
                            <th style="width:78px;">Tanggal / Jam</th>
                            <th>Nama Siswa &amp; Kelas</th>
                            <th style="width:52px;">Telat</th>
                            <th>Alasan</th>
                            <th>Tindakan Pembinaan</th>
                            <th style="width:78px;">Status</th>
                            <th style="width:85px;">Pencatat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                            <tr><td colspan="8" class="ctr" style="padding:18px;">Tidak ada data keterlambatan pada filter terpilih.</td></tr>
                        <?php else: foreach ($records as $idx => $r): ?>
                            <tr>
                                <td class="ctr"><?= $idx + 1 ?></td>
                                <td class="ctr"><?= htmlspecialchars(KeterlambatanSiswaModel::formatTanggalIndo($r['tanggal'])) ?><br><?= htmlspecialchars(substr((string)$r['jam_kedatangan'], 0, 5)) ?></td>
                                <td><strong><?= htmlspecialchars($r['nama_siswa']) ?></strong><br><span style="font-size:8.5pt;color:#475569;"><?= htmlspecialchars(($r['unit'] ? $r['unit'] . ' • ' : '') . $r['kelas']) ?></span></td>
                                <td class="ctr"><strong>+<?= (int)$r['menit_terlambat'] ?>m</strong></td>
                                <td><?= htmlspecialchars($r['alasan']) ?></td>
                                <td><?= htmlspecialchars($r['tindakan_pembinaan']) ?><?= !empty($r['catatan']) ? ('<br><em>Cat: ' . htmlspecialchars($r['catatan']) . '</em>') : '' ?></td>
                                <td class="ctr"><?= htmlspecialchars($r['status']) ?></td>
                                <td><?= htmlspecialchars($r['pencatat_label'] ?? '-') ?><br><span style="font-size:8pt;color:#64748b;"><?= ($r['sumber'] === 'portal_guru') ? 'Portal Guru' : 'Web Admin' ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <div class="ttd">
                <div class="ttd-col">
                    <div>Mengetahui,</div>
                    <div><strong><?= htmlspecialchars($kepsekJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($kepsekNama !== '' ? $kepsekNama : '( ............................................ )') ?></div>
                    <?php if ($kepsekNip !== ''): ?><div style="font-size:9pt;">NIP / NIY. <?= htmlspecialchars($kepsekNip) ?></div><?php endif; ?>
                </div>
                <div class="ttd-col">
                    <div>Palu, <?= htmlspecialchars(KeterlambatanSiswaModel::formatTanggalIndo(date('Y-m-d'))) ?></div>
                    <div><strong>Waka Kesiswaan / Guru Piket</strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars(Auth::name() ?: '( ............................................ )') ?></div>
                </div>
            </div>
        </div>

        <div>
            <?php if ($footerImgUrl !== ''): ?>
                <div class="footer-img-wrap"><img src="<?= htmlspecialchars($footerImgUrl) ?>" alt="Footer Surat"></div>
            <?php endif; ?>
        </div>
    </article>
</div>
</body>
</html>
