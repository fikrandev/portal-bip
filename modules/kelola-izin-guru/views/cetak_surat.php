<?php
/**
 * Cetak Surat Keterangan Izin Pegawai - Portal BIP
 */
$nomor = $izin['nomor_izin'] ?: ('IZN-' . str_pad((string)$izin['id'], 4, '0', STR_PAD_LEFT));
$namaLengkap = trim(($izin['nama_pegawai'] ?? '-') . (!empty($izin['gelar']) && stripos((string)$izin['nama_pegawai'], (string)$izin['gelar']) === false ? ', ' . $izin['gelar'] : ''));
$isKeluar = ($izin['jenis_izin'] === 'keluar_mengajar');
$tglDisplay = IzinPegawaiModel::formatTanggalDisplay($izin, 'd F Y');
$izinUnitAssets = class_exists('SuratAssetHelper')
    ? SuratAssetHelper::getUnitAssets($izin['unit_tugas'] ?? ($izin['label_sk'] ?? 'YAYASAN'), true, 'YAYASAN')
    : ['kop_url' => '', 'footer_url' => ''];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Izin Pegawai - <?= e($nomor) ?></title>
    <style>
        @page { size: A4; margin: 16mm; }
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; background: #f1f5f9; margin: 0; padding: 20px; }
        .sheet { max-width: 780px; margin: 0 auto; background: #fff; padding: 32px 36px; border-radius: 12px; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
        .no-print { max-width: 780px; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 9px 16px; border-radius: 8px; border: 0; font-weight: 700; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: #1d4ed8; color: #fff; }
        .btn-light { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        .header { border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 18px; display: flex; align-items: center; gap: 16px; }
        .header img { width: 64px; height: 64px; object-fit: contain; }
        .header h1 { margin: 0; font-size: 17px; text-transform: uppercase; letter-spacing: .5px; }
        .header p { margin: 2px 0 0; font-size: 12px; color: #475569; }
        .title { text-align: center; margin: 18px 0 20px; }
        .title h2 { margin: 0; font-size: 16px; text-transform: uppercase; text-decoration: underline; }
        .title div { font-size: 12px; color: #475569; margin-top: 4px; font-family: monospace; }
        table.info { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 18px; }
        table.info td { padding: 6px 8px; vertical-align: top; }
        table.info td.lbl { width: 32%; color: #475569; font-weight: 600; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .b-ok { background: #dcfce7; color: #166534; }
        .b-wait { background: #fef3c7; color: #92400e; }
        .b-no { background: #fee2e2; color: #991b1b; }
        table.steps { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 10px; }
        table.steps th, table.steps td { border: 1px solid #cbd5e1; padding: 7px 10px; text-align: left; }
        table.steps th { background: #f8fafc; font-weight: 700; }
        .footer { margin-top: 26px; font-size: 11px; color: #64748b; display: flex; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top: 10px; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="<?= url('kelola-izin-guru?tab=pengajuan') ?>" class="btn btn-light">&larr; Kembali</a>
        <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak Surat Izin</button>
    </div>

    <div class="sheet">
        <?php if (!empty($izinUnitAssets['kop_url'])): ?>
            <div style="width:100%;margin-bottom:16px;">
                <img src="<?= e($izinUnitAssets['kop_url']) ?>" alt="Kop Surat Resmi" style="width:100%;height:auto;max-height:155px;object-fit:contain;display:block;margin:0 auto;">
            </div>
        <?php else: ?>
        <div class="header">
            <?php if (defined('SYS_APP_LOGO') && SYS_APP_LOGO): ?>
                <img src="<?= url(ltrim(SYS_APP_LOGO, '/')) ?>" alt="Logo">
            <?php endif; ?>
            <div>
                <h1><?= e(defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP') ?></h1>
                <p>Dokumen Resmi Pengajuan &amp; Persetujuan Izin Pegawai (Sistem Approval Berhierarki)</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="title">
            <h2>Surat Keterangan <?= $isKeluar ? 'Izin Keluar Kelas / Tidak Mengajar' : 'Izin Tidak Masuk Kerja' ?></h2>
            <div>Nomor: <?= e($nomor) ?></div>
        </div>

        <table class="info">
            <tr><td class="lbl">Nama Pegawai</td><td>: <strong><?= e($namaLengkap) ?></strong></td></tr>
            <tr><td class="lbl">NIY</td><td>: <?= e($izin['niy'] ?: '-') ?></td></tr>
            <tr><td class="lbl">Status SK Penugasan</td><td>: <strong><?= e($izin['label_sk']) ?></strong> (<?= e($izin['jabatan_sk']) ?>)<?= !empty($izin['no_sk']) ? ' &bull; No. SK: ' . e($izin['no_sk']) : '' ?></td></tr>
            <tr><td class="lbl">Jenis &amp; Kategori Izin</td><td>: <?= $isKeluar ? 'Izin Keluar Kelas / Meninggalkan Tugas Sementara' : 'Izin Tidak Masuk (' . e($izin['kategori'] ?: '-') . ')' ?></td></tr>
            <tr><td class="lbl">Tanggal / Durasi</td><td>: <?= e($tglDisplay) ?> (<?= (int)$izin['jumlah_hari'] ?> hari)</td></tr>
            <?php if ($isKeluar): ?>
                <tr><td class="lbl">Jam Keluar – Kembali</td><td>: <?= !empty($izin['jam_keluar']) ? e(substr((string)$izin['jam_keluar'], 0, 5)) : '-' ?> s.d. <?= !empty($izin['jam_kembali']) ? e(substr((string)$izin['jam_kembali'], 0, 5)) : '-' ?> WITA</td></tr>
                <tr><td class="lbl">Kelas Terdampak</td><td>: <?= e($izin['kelas_terdampak'] ?: '-') ?></td></tr>
                <tr><td class="lbl">Guru Pengganti</td><td>: <?= e($izin['guru_pengganti'] ?: '-') ?></td></tr>
                <tr><td class="lbl">Tugas Siswa</td><td>: <?= nl2br(e($izin['tugas_siswa'] ?: '-')) ?></td></tr>
            <?php endif; ?>
            <tr><td class="lbl">Alasan / Keterangan</td><td>: <?= nl2br(e($izin['alasan'] ?: '-')) ?></td></tr>
            <tr>
                <td class="lbl">Status Akhir</td>
                <td>:
                    <?php
                    $bCls = $izin['status'] === 'Disetujui' ? 'b-ok' : ($izin['status'] === 'Ditolak' ? 'b-no' : 'b-wait');
                    ?>
                    <span class="badge <?= $bCls ?>"><?= e($izin['status']) ?></span>
                </td>
            </tr>
            <?php if (!empty($izin['catatan_pimpinan'])): ?>
                <tr><td class="lbl">Catatan Pimpinan</td><td>: <?= nl2br(e($izin['catatan_pimpinan'])) ?></td></tr>
            <?php endif; ?>
        </table>

        <h3 style="font-size: 13px; margin: 16px 0 6px; text-transform: uppercase; letter-spacing: .3px;">Riwayat Verifikasi &amp; Approval Berhierarki</h3>
        <table class="steps">
            <thead>
                <tr>
                    <th style="width: 48px;">Tahap</th>
                    <th>Nama Tahapan</th>
                    <th>Pejabat / Role</th>
                    <th>Status</th>
                    <th>Diproses Oleh</th>
                    <th>Waktu &amp; Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($izin['steps'] ?? []) as $st): ?>
                    <tr>
                        <td><strong>#<?= (int)$st['step_order'] ?></strong></td>
                        <td><?= e($st['step_nama']) ?> <small style="color:#64748b;">(<?= e($st['tipe_step']) ?>)</small></td>
                        <td><?= e($st['approver_pegawai_nama'] ?: ($st['approver_role'] ?: '-')) ?></td>
                        <td><strong><?= e($st['status']) ?></strong></td>
                        <td><?= e($st['approved_by_name'] ?: '-') ?></td>
                        <td>
                            <?= !empty($st['approved_at']) ? date('d/m/Y H:i', strtotime((string)$st['approved_at'])) : '-' ?>
                            <?php if (!empty($st['catatan'])): ?><br><small><?= e($st['catatan']) ?></small><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="footer">
            <span>Dicetak dari Portal BIP pada <?= date('d/m/Y H:i') ?> WITA</span>
            <span>Validasi Digital Sistem Kepegawaian</span>
        </div>

        <?php if (!empty($izinUnitAssets['footer_url'])): ?>
            <div style="width:100%;margin-top:14px;page-break-inside:avoid;">
                <img src="<?= e($izinUnitAssets['footer_url']) ?>" alt="Footer Surat Resmi" style="width:100%;height:auto;max-height:105px;object-fit:contain;display:block;margin:0 auto;">
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
