<?php
/**
 * Cetak Surat Keputusan (SK) Panitia Resmi - Ukuran F4 (215mm x 330mm)
 * Lengkap dengan Kop Surat, Konsiderans (Menimbang, Mengingat, Memutuskan), Pengesahan TTD,
 * serta Lampiran Susunan Panitia (+ opsi kolom Insentif).
 */
$unitKey = ($panitia['unit'] === 'Semua Unit' || empty($panitia['unit'])) ? 'YAYASAN' : $panitia['unit'];
$assets = class_exists('SuratAssetHelper')
    ? SuratAssetHelper::getUnitAssets($unitKey, true, 'YAYASAN')
    : ['kop_url' => '', 'footer_url' => ''];
$kopUrl = $assets['kop_url'] ?? '';
$footerUrl = $assets['footer_url'] ?? '';

$namaInstansi = $settings['app_name'] ?? 'YAYASAN BINA INSAN PALU';
$nomorSk = $panitia['nomor_sk'] ?: '001/SK-PAN/YBIP/' . date('Y');
$tglSkIndo = PanitiaModel::formatTanggalIndo($panitia['tanggal_sk'] ?: date('Y-m-d'));
$tglMulaiIndo = PanitiaModel::formatTanggalIndo($panitia['tanggal_mulai']);
$tglSelesaiIndo = PanitiaModel::formatTanggalIndo($panitia['tanggal_selesai']);
$kotaSk = $panitia['kota_sk'] ?: 'Palu';
$ttdJabatan = $panitia['penandatangan_jabatan'] ?: 'Ketua Yayasan Bina Insan Palu';
$ttdNama = $panitia['penandatangan_nama'] ?: '.........................................';
$ttdNiy = trim((string)($panitia['penandatangan_niy'] ?? ''));

$splitLines = static function (?string $text): array {
    $lines = preg_split('/\r\n|\r|\n/', trim((string)$text));
    return array_values(array_filter(array_map('trim', $lines), static fn($v) => $v !== ''));
};
$defaults = PanitiaModel::defaultSkTexts($panitia['nama_panitia'], $panitia['unit']);
$menimbangLines = $splitLines($panitia['menimbang'] ?: $defaults['menimbang']);
$mengingatLines = $splitLines($panitia['mengingat'] ?: $defaults['mengingat']);
$diktumLines    = $splitLines($panitia['memutuskan'] ?: $defaults['memutuskan']);
$diktumLabels   = ['PERTAMA', 'KEDUA', 'KETIGA', 'KEEMPAT', 'KELIMA', 'KEENAM'];
$anggotaList    = $panitia['anggota'] ?? [];
$groupedAnggota = PanitiaModel::groupAnggotaForTable($anggotaList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SK Panitia — <?= e($panitia['nama_panitia']) ?></title>
    <style>
        @page { size: 215mm 330mm; margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 18px 0 40px;
            background: #e2e8f0;
            color: #000;
            font-family: "Times New Roman", Times, Georgia, serif;
            font-size: 12pt;
            line-height: 1.45;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            max-width: 215mm;
            margin: 0 auto 14px;
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            border-radius: 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 12.5px;
        }
        .toolbar-btns { display: flex; flex-wrap: wrap; gap: 8px; }
        .tbtn {
            border: none;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .tbtn-print { background: #2563eb; color: #fff; }
        .tbtn-alt   { background: #334155; color: #f8fafc; }
        .tbtn-green { background: #059669; color: #fff; }
        .paper {
            width: 215mm;
            min-height: 330mm;
            margin: 0 auto 18px;
            background: #fff;
            padding: 14mm 18mm 14mm 20mm;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.16);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            page-break-after: always;
        }
        .paper:last-of-type { page-break-after: auto; }
        .paper-body { flex: 1 0 auto; }
        .kop img, .footer-img img { width: 100%; height: auto; display: block; }
        .kop-fallback {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-fallback h2 { margin: 0; font-size: 15pt; letter-spacing: 0.5px; }
        .kop-fallback p  { margin: 2px 0 0; font-size: 10.5pt; }
        .sk-header { text-align: center; margin: 10px 0 14px; }
        .sk-header .title { font-size: 13pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; letter-spacing: 0.6px; }
        .sk-header .nomor { font-size: 11.5pt; margin-top: 2px; }
        .sk-header .tentang { font-size: 11.5pt; font-weight: bold; text-transform: uppercase; margin-top: 8px; }
        .sk-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .sk-table td { vertical-align: top; padding: 3px 2px; text-align: justify; }
        .sk-table .col-lbl { width: 110px; font-weight: bold; }
        .sk-table .col-sep { width: 14px; text-align: center; }
        .memutuskan-title { text-align: center; font-weight: bold; letter-spacing: 2px; margin: 12px 0 6px; }
        .ttd-wrap { margin-top: 22px; display: flex; justify-content: flex-end; }
        .ttd-box { width: 260px; font-size: 11.5pt; }
        .ttd-space { height: 64px; }
        .lamp-head { font-size: 11pt; margin-bottom: 12px; }
        .lamp-head table { border-collapse: collapse; }
        .lamp-head td { padding: 1px 6px 1px 0; vertical-align: top; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11pt; }
        .data-table th, .data-table td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
        .data-table th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .paper { margin: 0; box-shadow: none; width: 215mm; min-height: 330mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>🖨️ Pratinjau SK Panitia (F4)</strong> — <?= e($panitia['nama_panitia']) ?> (<?= e($nomorSk) ?>)
        </div>
        <div class="toolbar-btns">
            <?php if ($showInsentif): ?>
                <a href="<?= url('kelola-panitia/cetak-sk/' . (int)$panitia['id']) ?>" class="tbtn tbtn-alt">Sembunyikan Kolom Insentif</a>
            <?php else: ?>
                <a href="<?= url('kelola-panitia/cetak-sk/' . (int)$panitia['id'] . '?insentif=1') ?>" class="tbtn tbtn-green">+ Tampilkan Nominal Insentif</a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="tbtn tbtn-print">🖨️ Cetak / Simpan PDF</button>
            <a href="<?= url('kelola-panitia?tab=sk') ?>" class="tbtn tbtn-alt">← Kembali</a>
        </div>
    </div>

    <!-- HALAMAN 1: SURAT KEPUTUSAN -->
    <div class="paper">
        <div class="paper-body">
            <?php if ($kopUrl): ?>
                <div class="kop"><img src="<?= e($kopUrl) ?>" alt="Kop Surat"></div>
            <?php else: ?>
                <div class="kop-fallback">
                    <h2><?= e(strtoupper($namaInstansi)) ?></h2>
                    <p>Unit: <?= e($panitia['unit']) ?> &bull; Kota <?= e($kotaSk) ?></p>
                </div>
            <?php endif; ?>

            <div class="sk-header">
                <div class="title">SURAT KEPUTUSAN</div>
                <div class="nomor">Nomor: <?= e($nomorSk) ?></div>
                <div class="tentang">TENTANG<br>PEMBENTUKAN <?= e(strtoupper($panitia['nama_panitia'])) ?></div>
            </div>

            <div style="text-align:center;font-style:italic;margin-bottom:8px;">Bismillahirrahmanirrahim</div>

            <table class="sk-table">
                <tr>
                    <td class="col-lbl">Menimbang</td>
                    <td class="col-sep">:</td>
                    <td>
                        <?php foreach ($menimbangLines as $ml): ?>
                            <div style="margin-bottom:3px;"><?= e($ml) ?></div>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <td class="col-lbl">Mengingat</td>
                    <td class="col-sep">:</td>
                    <td>
                        <?php foreach ($mengingatLines as $mg): ?>
                            <div style="margin-bottom:3px;"><?= e($mg) ?></div>
                        <?php endforeach; ?>
                    </td>
                </tr>
            </table>

            <div class="memutuskan-title">M E M U T U S K A N</div>

            <table class="sk-table">
                <tr>
                    <td class="col-lbl">Menetapkan</td>
                    <td class="col-sep">:</td>
                    <td><strong>SUSUNAN <?= e(strtoupper($panitia['nama_panitia'])) ?></strong></td>
                </tr>
                <?php foreach ($diktumLines as $idx => $dl): ?>
                    <tr>
                        <td class="col-lbl"><?= e($diktumLabels[$idx] ?? ('KE-' . ($idx + 1))) ?></td>
                        <td class="col-sep">:</td>
                        <td><?= e($dl) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td class="col-lbl">MASA BERLAKU</td>
                    <td class="col-sep">:</td>
                    <td>Terhitung mulai tanggal <strong><?= e($tglMulaiIndo) ?></strong> sampai dengan tanggal <strong><?= e($tglSelesaiIndo) ?></strong>.</td>
                </tr>
            </table>

            <div class="ttd-wrap">
                <div class="ttd-box">
                    <div>Ditetapkan di : <?= e($kotaSk) ?></div>
                    <div>Pada tanggal &nbsp;: <?= e($tglSkIndo) ?></div>
                    <div style="margin-top:6px;font-weight:bold;"><?= e($ttdJabatan) ?>,</div>
                    <div class="ttd-space"></div>
                    <div style="font-weight:bold;text-decoration:underline;"><?= e($ttdNama) ?></div>
                    <?php if ($ttdNiy !== ''): ?>
                        <div><?= e($ttdNiy) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($footerUrl): ?>
            <div class="footer-img"><img src="<?= e($footerUrl) ?>" alt="Footer Surat"></div>
        <?php endif; ?>
    </div>

    <!-- HALAMAN 2: LAMPIRAN SUSUNAN PANITIA -->
    <div class="paper">
        <div class="paper-body">
            <?php if ($kopUrl): ?>
                <div class="kop"><img src="<?= e($kopUrl) ?>" alt="Kop Surat"></div>
            <?php endif; ?>

            <div class="lamp-head">
                <strong>LAMPIRAN SURAT KEPUTUSAN</strong>
                <table>
                    <tr><td>Nomor</td><td>: <?= e($nomorSk) ?></td></tr>
                    <tr><td>Tanggal</td><td>: <?= e($tglSkIndo) ?></td></tr>
                    <tr><td>Tentang</td><td>: Susunan <?= e($panitia['nama_panitia']) ?></td></tr>
                    <tr><td>Masa Aktif</td><td>: <?= e($tglMulaiIndo) ?> s.d. <?= e($tglSelesaiIndo) ?></td></tr>
                </table>
            </div>

            <div style="text-align:center;font-weight:bold;text-transform:uppercase;margin:8px 0 6px;">
                SUSUNAN &amp; URAIAN TUGAS <?= e(strtoupper($panitia['nama_panitia'])) ?>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:36px;">NO</th>
                        <th style="width:38%;">NAMA</th>
                        <th>TUGAS</th>
                        <?php if ($showInsentif): ?>
                            <th style="width:115px;">INSENTIF / BLN</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($groupedAnggota)): ?>
                        <tr><td colspan="<?= $showInsentif ? 4 : 3 ?>" class="text-center">Belum ada susunan anggota panitia.</td></tr>
                    <?php else:
                        $totIns = 0.0;
                        foreach ($groupedAnggota as $i => $grp):
                            $totIns += (float)($grp['total_insentif'] ?? 0);
                            $divLabel = trim((string)($grp['seksi'] ?? ''));
                            $jabLabel = trim((string)($grp['jabatan_panitia'] ?? 'Anggota'));
                            $roleHeading = $divLabel !== '' ? ($divLabel . ' — ' . $jabLabel) : $jabLabel;
                            $tugasLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($grp['uraian_tugas'] ?? ''))), static fn($v) => $v !== ''));
                            $members = $grp['members'] ?? [];
                    ?>
                        <tr>
                            <td class="text-center" style="font-weight:bold;"><?= $i + 1 ?></td>
                            <td>
                                <div style="font-weight:bold;text-transform:uppercase;font-size:10pt;border-bottom:1px solid #cbd5e1;padding-bottom:3px;margin-bottom:4px;">
                                    <?= e($roleHeading) ?>
                                </div>
                                <?php foreach ($members as $mIdx => $ag): ?>
                                    <div style="margin-bottom:3px;">
                                        <strong><?= count($members) > 1 ? (($mIdx + 1) . '. ') : '' ?><?= e($ag['nama_tampil']) ?></strong>
                                        <?php if (!empty($ag['niy'])): ?><br><span style="font-size:9pt;color:#334155;">NIY. <?= e($ag['niy']) ?></span><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td style="font-size:10.5pt;line-height:1.4;">
                                <?php if (empty($tugasLines)): ?>
                                    <span style="color:#64748b;">-</span>
                                <?php else: foreach ($tugasLines as $tl): ?>
                                    <div style="margin-bottom:2px;"><?= e($tl) ?></div>
                                <?php endforeach; endif; ?>
                            </td>
                            <?php if ($showInsentif): ?>
                                <td class="text-right" style="font-size:10pt;">
                                    <?php foreach ($members as $ag): ?>
                                        <div style="margin-bottom:3px;">Rp <?= number_format((float)$ag['insentif'], 0, ',', '.') ?></div>
                                    <?php endforeach; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <?php if ($showInsentif && !empty($groupedAnggota)): ?>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-right">Total Insentif Panitia per Bulan</th>
                            <th class="text-right">Rp <?= number_format($totIns, 0, ',', '.') ?></th>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>

            <div class="ttd-wrap">
                <div class="ttd-box">
                    <div><?= e($kotaSk) ?>, <?= e($tglSkIndo) ?></div>
                    <div style="font-weight:bold;"><?= e($ttdJabatan) ?>,</div>
                    <div class="ttd-space"></div>
                    <div style="font-weight:bold;text-decoration:underline;"><?= e($ttdNama) ?></div>
                    <?php if ($ttdNiy !== ''): ?>
                        <div><?= e($ttdNiy) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($footerUrl): ?>
            <div class="footer-img"><img src="<?= e($footerUrl) ?>" alt="Footer Surat"></div>
        <?php endif; ?>
    </div>
</body>
</html>
