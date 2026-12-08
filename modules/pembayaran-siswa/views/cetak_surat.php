<?php
/**
 * Cetak Surat Resmi A4 — Modul Pembayaran Siswa (Group Keuangan)
 * Mendukung:
 * 1. Surat Tagihan Pembayaran Biaya Pendidikan (jenis_surat = 'tagihan')
 * 2. Surat Panggilan Orang Tua / Wali Murid oleh Kepala Sekolah (jenis_surat = 'panggilan_kepsek')
 *
 * @var array $surat
 * @var array $schoolCfg
 */

$isPanggilan = (($surat['jenis_surat'] ?? 'tagihan') === 'panggilan_kepsek');
$panggilanRomawi = PembayaranSiswaModel::toRoman(max(1, (int)($surat['panggilan_ke'] ?? 1)));
$tanggalIndo = PembayaranSiswaModel::formatTanggalIndo($surat['tanggal_surat'] ?? date('Y-m-d'));

$baris1      = trim((string)($schoolCfg['baris_1'] ?? 'YAYASAN BINA INSAN PALU'));
$namaSekolah = trim((string)($schoolCfg['nama_sekolah'] ?? ('UNIT ' . ($surat['unit'] ?? 'SD'))));
$subJudul    = trim((string)($schoolCfg['sub_judul'] ?? 'Lembaga Pendidikan Islam Terpadu'));
$alamatKop   = trim((string)($schoolCfg['alamat'] ?? 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu'));
$kontakKop   = trim((string)($schoolCfg['kontak'] ?? 'Telp: (0451) 481-999 | Email: yayasan@binainsanpalu.sch.id'));

$logoUnitRaw = trim((string)($schoolCfg['logo_unit'] ?? ''));
$logoYayRaw  = trim((string)($schoolCfg['logo_yayasan'] ?? ''));
$logoKiriUrl = $logoUnitRaw !== '' ? url(ltrim($logoUnitRaw, '/')) : ($logoYayRaw !== '' ? url(ltrim($logoYayRaw, '/')) : '');
$logoKananUrl = ($logoYayRaw !== '' && $logoYayRaw !== $logoUnitRaw) ? url(ltrim($logoYayRaw, '/')) : '';

$kepsekNama = trim((string)($surat['kepala_sekolah_nama'] ?? '')) ?: trim((string)($schoolCfg['kepala_sekolah'] ?? ''));
$kepsekNip  = trim((string)($surat['kepala_sekolah_nip'] ?? '')) ?: trim((string)($schoolCfg['nip_kepsek'] ?? ''));
$kepsekJab  = trim((string)($surat['kepala_sekolah_jabatan'] ?? '')) ?: ('Kepala ' . $namaSekolah);

$keuNama = trim((string)($surat['penandatangan_keuangan_nama'] ?? ''));
$keuNiy  = trim((string)($surat['penandatangan_keuangan_niy'] ?? ''));
$keuJab  = trim((string)($surat['penandatangan_keuangan_jabatan'] ?? '')) ?: 'Bendahara Yayasan / Bagian Keuangan';

$namaSiswa = trim((string)($surat['nama_siswa'] ?? ''));
$namaWali  = trim((string)($surat['nama_wali'] ?? '')) ?: 'Bapak/Ibu Orang Tua / Wali Murid';
$kelas     = trim((string)($surat['kelas'] ?? ''));
$idPay     = trim((string)($surat['id_pembayaran'] ?? ''));
$unitLabel = strtoupper(trim((string)($surat['unit'] ?? 'SD')));
$unitAssets = class_exists('SuratAssetHelper')
    ? SuratAssetHelper::getUnitAssets($unitLabel, true, 'SD')
    : ['kop_url' => '', 'footer_url' => ''];
$kopImgUrl    = trim((string)($unitAssets['kop_url'] ?? ''));
$footerImgUrl = trim((string)($unitAssets['footer_url'] ?? ''));

// Kumpulkan rincian text_1..text_5 yang terisi
$rincianItems = [];
for ($i = 1; $i <= 5; $i++) {
    $val = trim((string)($surat['text_' . $i] ?? ''));
    if ($val !== '') {
        // Pisahkan jika memakai format "Label : Nilai" (hindari memecah URL http://)
        if (preg_match('/^([^:]{2,60}):\s+(.+)$/u', $val, $m) && stripos($m[1], 'http') === false) {
            $rincianItems[] = ['label' => trim($m[1]), 'value' => trim($m[2])];
        } else {
            $rincianItems[] = ['label' => 'Keterangan ' . $i, 'value' => $val];
        }
    }
}

$totalTeks  = trim((string)($surat['total_tagihan_teks'] ?? ''));
$jatuhTempo = trim((string)($surat['jatuh_tempo'] ?? ''));
$infoRek    = trim((string)($surat['info_rekening'] ?? ''));
$catatan    = trim((string)($surat['catatan_tambahan'] ?? ''));

$hasDetailTagihan = (!empty($rincianItems) || $totalTeks !== '' || $jatuhTempo !== '');
// Surat Tagihan SELALU memisahkan detail tagihan ke Lembar Kedua; Surat Panggilan juga memakai Lembar Kedua bila ada rincian tagihan
$hasSecondPage = (!$isPanggilan) || $hasDetailTagihan;
$totalPages = $hasSecondPage ? 2 : 1;

$lampiranRaw = trim((string)($surat['lampiran'] ?? ''));
$lampiranDisplay = ($lampiranRaw === '' || $lampiranRaw === '-')
    ? ($hasSecondPage ? '1 (Satu) Lembar Rincian Tagihan' : '-')
    : $lampiranRaw;

$isGenericWali = (stripos($namaWali, 'orang tua') !== false || stripos($namaWali, 'wali murid') !== false);

$docTitle = ($isPanggilan ? 'Surat Panggilan Kepsek - ' : 'Surat Tagihan - ') . ($namaSiswa ?: $idPay) . ' (' . $surat['nomor_surat'] . ')';

// Helper closure render Kop Surat agar identik di Lembar 1 dan Lembar 2
$renderKopSurat = static function () use ($kopImgUrl, $unitLabel, $logoKiriUrl, $logoKananUrl, $baris1, $namaSekolah, $subJudul, $alamatKop, $kontakKop): void {
    if ($kopImgUrl !== '') {
        echo '<div class="kop-img-wrap"><img src="' . htmlspecialchars($kopImgUrl) . '" alt="Kop Surat ' . htmlspecialchars($unitLabel) . '"></div>';
        return;
    }
    echo '<header class="kop-surat">';
    echo '  <div class="kop-logo-cell">';
    if ($logoKiriUrl !== '') {
        echo '    <img src="' . htmlspecialchars($logoKiriUrl) . '" alt="Logo Unit">';
    }
    echo '  </div>';
    echo '  <div class="kop-text-cell">';
    echo '    <p class="kop-yayasan">' . htmlspecialchars($baris1) . '</p>';
    echo '    <p class="kop-sekolah">' . htmlspecialchars($namaSekolah) . '</p>';
    if ($subJudul !== '') {
        echo '    <p class="kop-sub">' . htmlspecialchars($subJudul) . '</p>';
    }
    echo '    <p class="kop-alamat">' . htmlspecialchars($alamatKop) . '<br>' . htmlspecialchars($kontakKop) . '</p>';
    echo '  </div>';
    echo '  <div class="kop-logo-cell">';
    if ($logoKananUrl !== '') {
        echo '    <img src="' . htmlspecialchars($logoKananUrl) . '" alt="Logo Yayasan">';
    }
    echo '  </div>';
    echo '</header>';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($docTitle) ?></title>
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #111827;
            font-family: "Times New Roman", Times, Georgia, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar-no-print {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.25);
        }
        .toolbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .toolbar-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .badge-tagihan { background: #0284c7; color: #fff; }
        .badge-panggilan { background: #e11d48; color: #fff; }
        .toolbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 0;
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }
        .toolbar-btn:hover { opacity: 0.9; }
        .btn-print { background: #10b981; color: #fff; }
        .btn-back { background: #334155; color: #f8fafc; }

        .sheet-wrap {
            padding: 24px 16px 48px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
        }
        .sheet-a4 {
            width: 210mm;
            min-height: 297mm;
            background: #ffffff;
            padding: 16mm 20mm 16mm 20mm;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.16);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .sheet-page-break {
            page-break-before: always;
            break-before: page;
        }
        .lampiran-header {
            text-align: center;
            margin: 6px 0 14px;
            padding-bottom: 10px;
            border-bottom: 1.5px solid #334155;
        }
        .lampiran-title {
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 4px;
            color: #0f172a;
        }
        .lampiran-sub {
            font-size: 10pt;
            color: #334155;
            margin: 0;
        }
        .identitas-box {
            margin: 10px 0 14px;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 10.8pt;
            line-height: 1.5;
        }
        .identitas-table {
            width: 100%;
            border-collapse: collapse;
        }
        .identitas-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .identitas-label { width: 155px; font-weight: 700; color: #1e293b; }
        .identitas-colon { width: 14px; text-align: center; font-weight: 700; }
        .ringkas-summary-box {
            margin: 10px 0 12px;
            padding: 10px 14px;
            border-left: 3.5px solid #0284c7;
            background: #f8fafc;
            font-size: 11pt;
            line-height: 1.5;
        }
        .sheet-main { flex: 1 0 auto; }
        .sheet-foot { margin-top: 16px; page-break-inside: avoid; }
        .kop-img-wrap { width: 100%; margin-bottom: 14px; }
        .kop-img-wrap img { width: 100%; height: auto; max-height: 165px; object-fit: contain; display: block; margin: 0 auto; }
        .footer-img-wrap { width: 100%; margin-top: 10px; }
        .footer-img-wrap img { width: 100%; height: auto; max-height: 110px; object-fit: contain; display: block; margin: 0 auto; }

        /* KOP SURAT RESMI */
        .kop-surat {
            display: table;
            width: 100%;
            padding-bottom: 10px;
            border-bottom: 3.5px solid #0f172a;
            position: relative;
            margin-bottom: 16px;
        }
        .kop-surat::after {
            content: "";
            display: block;
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            border-bottom: 1px solid #0f172a;
        }
        .kop-logo-cell {
            display: table-cell;
            width: 78px;
            vertical-align: middle;
            text-align: center;
        }
        .kop-logo-cell img {
            max-width: 68px;
            max-height: 68px;
            object-fit: contain;
        }
        .kop-text-cell {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            padding: 0 8px;
        }
        .kop-yayasan {
            font-size: 12pt;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.2;
        }
        .kop-sekolah {
            font-size: 15.5pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin: 2px 0;
            line-height: 1.2;
        }
        .kop-sub {
            font-size: 10pt;
            font-style: italic;
            margin: 1px 0 3px;
            color: #1e293b;
        }
        .kop-alamat {
            font-size: 9pt;
            line-height: 1.35;
            color: #1f2937;
            margin: 0;
        }

        /* META NOMOR & TANGGAL */
        .meta-row {
            display: table;
            width: 100%;
            margin-top: 12px;
            margin-bottom: 14px;
            font-size: 11.5pt;
            line-height: 1.45;
        }
        .meta-left {
            display: table-cell;
            width: 65%;
            vertical-align: top;
        }
        .meta-right {
            display: table-cell;
            width: 35%;
            vertical-align: top;
            text-align: right;
        }
        .meta-table {
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
        }
        .meta-label { width: 82px; }
        .meta-colon { width: 14px; text-align: center; }

        /* TUJUAN */
        .tujuan-block {
            margin: 12px 0 14px;
            font-size: 11.5pt;
            line-height: 1.45;
        }

        /* ISI SURAT */
        .body-text {
            font-size: 11.5pt;
            line-height: 1.55;
            text-align: justify;
        }
        .body-text p {
            margin: 0 0 10px;
        }
        .salam {
            font-style: italic;
            font-weight: 700;
            margin-bottom: 10px !important;
        }
        .indent {
            text-indent: 28px;
        }

        /* TABEL RINCIAN TAGIHAN */
        .rincian-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 12px;
            font-size: 10.8pt;
        }
        .rincian-table th,
        .rincian-table td {
            border: 1px solid #334155;
            padding: 6px 10px;
            vertical-align: top;
            text-align: left;
        }
        .rincian-table th {
            background: #f1f5f9;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 9.8pt;
            letter-spacing: 0.03em;
        }
        .rincian-table tr.row-highlight td {
            background: #f8fafc;
            font-weight: 700;
        }

        /* JADWAL PANGGILAN */
        .jadwal-box {
            margin: 10px 0 14px 20px;
            padding: 10px 14px;
            border-left: 3px solid #0f172a;
            background: #f8fafc;
            font-size: 11.2pt;
            line-height: 1.55;
        }
        .jadwal-table {
            width: 100%;
            border-collapse: collapse;
        }
        .jadwal-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .jadwal-label { width: 130px; font-weight: 700; }
        .jadwal-colon { width: 16px; text-align: center; font-weight: 700; }

        /* INFO BOX */
        .info-box {
            margin: 10px 0 12px;
            padding: 8px 12px;
            border: 1px solid #94a3b8;
            background: #f8fafc;
            font-size: 10.5pt;
            line-height: 1.45;
        }

        /* TANDA TANGAN */
        .ttd-wrap {
            margin-top: 22px;
            width: 100%;
            display: table;
            page-break-inside: avoid;
            font-size: 11.2pt;
            line-height: 1.4;
        }
        .ttd-col {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: center;
            padding: 0 10px;
        }
        .ttd-col-left-text {
            display: table-cell;
            width: 52%;
            vertical-align: bottom;
            text-align: left;
            padding-right: 12px;
        }
        .ttd-col-right {
            display: table-cell;
            width: 48%;
            vertical-align: top;
            text-align: center;
        }
        .ttd-space {
            height: 64px;
        }
        .ttd-nama {
            font-weight: 700;
            text-decoration: underline;
        }
        .ttd-nip {
            font-size: 10pt;
            color: #334155;
            margin-top: 2px;
        }

        .tembusan {
            font-size: 9.5pt;
            line-height: 1.45;
            color: #1f2937;
            margin-top: 14px;
        }
        .tembusan ol {
            margin: 3px 0 0 16px;
            padding: 0;
        }

        .doc-footer-code {
            margin-top: 18px;
            padding-top: 6px;
            border-top: 1px dashed #cbd5e1;
            font-size: 8.5pt;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            font-family: system-ui, -apple-system, sans-serif;
        }

        @page {
            size: A4 portrait;
            margin: 12mm 16mm 14mm 16mm;
        }
        @media print {
            html, body { background: #ffffff; }
            .toolbar-no-print { display: none !important; }
            .sheet-wrap { padding: 0; display: block; gap: 0; }
            .sheet-a4 {
                width: auto;
                min-height: 271mm;
                padding: 0;
                box-shadow: none;
                margin: 0;
            }
            .sheet-page-break {
                page-break-before: always !important;
                break-before: page !important;
            }
        }
    </style>
</head>
<body>

<div class="toolbar-no-print">
    <div class="toolbar-left">
        <span class="toolbar-badge <?= $isPanggilan ? 'badge-panggilan' : 'badge-tagihan' ?>">
            <?= $isPanggilan ? 'Surat Panggilan Kepala Sekolah' : 'Surat Tagihan Resmi' ?>
        </span>
        <span style="font-size:13px;font-weight:600;"><?= htmlspecialchars((string)$surat['nomor_surat']) ?></span>
        <span style="font-size:12px;color:#94a3b8;">&bull; <?= htmlspecialchars($namaSiswa ?: $idPay) ?> (Unit <?= htmlspecialchars($unitLabel) ?>)</span>
        <?php if ($hasSecondPage): ?>
            <span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;background:#1e293b;color:#38bdf8;border:1px solid #334155;">
                2 Lembar A4 (Halaman 1: Surat &bull; Halaman 2: Detail Tagihan)
            </span>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        <a href="<?= htmlspecialchars(url('pembayaran-siswa?tab=surat')) ?>" class="toolbar-btn btn-back">&larr; Riwayat Surat</a>
        <button type="button" onclick="window.print()" class="toolbar-btn btn-print">&#128424; Cetak / Simpan PDF</button>
    </div>
</div>

<div class="sheet-wrap">
    <article class="sheet-a4">
        <div class="sheet-main">

        <!-- KOP SURAT RESMI LEMBAR 1 -->
        <?php $renderKopSurat(); ?>

        <!-- NOMOR, LAMPIRAN, PERIHAL & TANGGAL -->
        <section class="meta-row">
            <div class="meta-left">
                <table class="meta-table">
                    <tr>
                        <td class="meta-label">Nomor</td>
                        <td class="meta-colon">:</td>
                        <td><strong><?= htmlspecialchars((string)$surat['nomor_surat']) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Lampiran</td>
                        <td class="meta-colon">:</td>
                        <td><?= htmlspecialchars($lampiranDisplay) ?></td>
                    </tr>
                    <tr>
                        <td class="meta-label">Perihal</td>
                        <td class="meta-colon">:</td>
                        <td><strong><?= htmlspecialchars((string)$surat['perihal']) ?></strong></td>
                    </tr>
                </table>
            </div>
            <div class="meta-right">
                Palu, <?= htmlspecialchars($tanggalIndo) ?>
            </div>
        </section>

        <!-- TUJUAN SURAT -->
        <section class="tujuan-block">
            Kepada Yth.<br>
            <strong><?= htmlspecialchars($namaWali) ?></strong><br>
            <?php if (!$isGenericWali): ?>
                Orang Tua / Wali dari Ananda <strong><?= htmlspecialchars($namaSiswa ?: '-') ?></strong>
            <?php else: ?>
                dari Ananda <strong><?= htmlspecialchars($namaSiswa ?: '-') ?></strong>
            <?php endif; ?>
            <?php if ($kelas !== ''): ?>
                (Kelas <?= htmlspecialchars($kelas) ?>)
            <?php endif; ?><br>
            ID Pembayaran: <strong><?= htmlspecialchars($idPay) ?></strong><br>
            Di &mdash; Tempat
        </section>

        <!-- ISI SURAT LEMBAR 1 -->
        <section class="body-text">
            <p class="salam">Assalamu'alaikum Warahmatullahi Wabarakatuh.</p>

            <?php if (!$isPanggilan): ?>
                <!-- ══════════ LEMBAR 1: SURAT PEMBERITAHUAN & TAGIHAN RESMI (DETAIL DI LEMBAR 2) ══════════ -->
                <p class="indent">
                    Puji syukur kehadirat Allah SWT atas segala limpahan rahmat dan karunia-Nya. Shalawat serta salam semoga senantiasa tercurah kepada junjungan kita Nabi Muhammad SAW. Kami mendoakan semoga Bapak/Ibu beserta keluarga senantiasa dalam keadaan sehat wal'afiat dan selalu dalam lindungan Allah SWT.
                </p>
                <p class="indent">
                    Sehubungan dengan kelancaran penyelenggaraan proses belajar mengajar serta pengelolaan administrasi pendidikan pada <strong><?= htmlspecialchars($namaSekolah) ?></strong>, bersama surat ini kami dari Bagian Keuangan Yayasan Bina Insan Palu menyampaikan pemberitahuan tagihan biaya pendidikan Ananda <strong><?= htmlspecialchars($namaSiswa ?: $idPay) ?></strong><?php if ($kelas !== ''): ?> (Kelas <?= htmlspecialchars($kelas) ?>)<?php endif; ?>. Adapun <strong>rincian / detail tagihan selengkapnya kami lampirkan pada Lembar Kedua (Lampiran)</strong> surat ini.
                </p>

                <?php if ($totalTeks !== '' || $jatuhTempo !== ''): ?>
                    <div class="ringkas-summary-box">
                        <table class="jadwal-table">
                            <?php if ($totalTeks !== ''): ?>
                                <tr>
                                    <td class="jadwal-label">Ringkasan Tagihan</td>
                                    <td class="jadwal-colon">:</td>
                                    <td><strong><?= htmlspecialchars($totalTeks) ?></strong></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ($jatuhTempo !== ''): ?>
                                <tr>
                                    <td class="jadwal-label">Jatuh Tempo</td>
                                    <td class="jadwal-colon">:</td>
                                    <td><strong><?= htmlspecialchars($jatuhTempo) ?></strong></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td class="jadwal-label">Detail Rincian</td>
                                <td class="jadwal-colon">:</td>
                                <td><em>Terlampir pada Lembar Kedua (Halaman 2)</em></td>
                            </tr>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($infoRek !== ''): ?>
                    <div class="info-box">
                        <strong>Informasi Tata Cara Pembayaran / Rekening Resmi:</strong><br>
                        <?= nl2br(htmlspecialchars($infoRek)) ?>
                    </div>
                <?php endif; ?>

                <?php if ($catatan !== ''): ?>
                    <p class="indent">
                        <strong>Catatan:</strong> <?= nl2br(htmlspecialchars($catatan)) ?>
                    </p>
                <?php endif; ?>

                <p class="indent">
                    Kami mohon kesediaan Bapak/Ibu Orang Tua/Wali Murid untuk berkenan memeriksa rincian tagihan pada halaman lampiran dan menyelesaikan kewajiban administrasi pembayaran tersebut sebelum batas waktu yang telah ditentukan. Apabila Bapak/Ibu telah melakukan pembayaran sebelum surat ini diterima, mohon kiranya mengabaikan surat ini dan berkenan mengirimkan bukti transaksi kepada Bagian Keuangan Yayasan Bina Insan Palu guna pemutakhiran data.
                </p>
                <p class="indent">
                    Demikian surat pemberitahuan dan tagihan ini kami sampaikan. Atas perhatian, pengertian, dan kerja sama Bapak/Ibu yang baik, kami ucapkan <em>jazakumullahu khairan katsiran</em>.
                </p>
            <?php else: ?>
                <!-- ══════════ LEMBAR 1: SURAT PANGGILAN KEPALA SEKOLAH (DETAIL TAGIHAN DI LEMBAR 2 BILA ADA) ══════════ -->
                <p class="indent">
                    Puji syukur kehadirat Allah SWT atas limpahan rahmat dan karunia-Nya. Shalawat serta salam semoga senantiasa tercurah kepada junjungan kita Nabi Muhammad SAW. Semoga Bapak/Ibu Orang Tua/Wali Murid beserta keluarga senantiasa diberikan kesehatan, keberkahan, dan kemudahan dalam segala aktivitas sehari-hari.
                </p>
                <p class="indent">
                    Menindaklanjuti laporan administrasi keuangan sekolah<?php if ((int)($surat['jumlah_penagihan_saat_buat'] ?? 0) > 0): ?> serta pemberitahuan penagihan sebelumnya<?php endif; ?> terkait kewajiban biaya pendidikan Ananda <strong><?= htmlspecialchars($namaSiswa ?: $idPay) ?></strong><?php if ($kelas !== ''): ?> (Kelas <?= htmlspecialchars($kelas) ?>)<?php endif; ?>, maka melalui <strong>Surat Panggilan Ke-<?= htmlspecialchars($panggilanRomawi) ?></strong> ini, kami mengharapkan kehadiran Bapak/Ibu Orang Tua/Wali Murid untuk bersilaturahmi dan berkoordinasi secara langsung pada:
                </p>

                <div class="jadwal-box">
                    <table class="jadwal-table">
                        <tr>
                            <td class="jadwal-label">Hari / Tanggal</td>
                            <td class="jadwal-colon">:</td>
                            <td><strong><?= htmlspecialchars((string)($surat['jadwal_hari_tanggal'] ?: 'Menyesuaikan Konfirmasi')) ?></strong></td>
                        </tr>
                        <tr>
                            <td class="jadwal-label">Waktu</td>
                            <td class="jadwal-colon">:</td>
                            <td><?= htmlspecialchars((string)($surat['jadwal_waktu'] ?: '08.30 WITA s.d. Selesai')) ?></td>
                        </tr>
                        <tr>
                            <td class="jadwal-label">Tempat</td>
                            <td class="jadwal-colon">:</td>
                            <td><?= htmlspecialchars((string)($surat['jadwal_tempat'] ?: ('Ruang Kepala Sekolah ' . $namaSekolah))) ?></td>
                        </tr>
                        <tr>
                            <td class="jadwal-label">Agenda</td>
                            <td class="jadwal-colon">:</td>
                            <td><?= nl2br(htmlspecialchars((string)($surat['jadwal_agenda'] ?: 'Silaturahmi dan Koordinasi Penyelesaian Administrasi Pembayaran Pendidikan Ananda'))) ?></td>
                        </tr>
                    </table>
                </div>

                <?php if ($hasDetailTagihan): ?>
                    <p class="indent">
                        Adapun <strong>rincian / detail catatan administrasi pembayaran</strong> Ananda yang dimaksud kami lampirkan secara lengkap pada <strong>Lembar Kedua (Lampiran)</strong> surat panggilan ini<?= $totalTeks !== '' ? (' dengan ringkasan tagihan sebesar <strong>' . htmlspecialchars($totalTeks) . '</strong>') : '' ?>.
                    </p>
                <?php endif; ?>

                <?php if ($catatan !== ''): ?>
                    <p class="indent">
                        <strong>Catatan Tambahan:</strong> <?= nl2br(htmlspecialchars($catatan)) ?>
                    </p>
                <?php endif; ?>

                <p class="indent">
                    Mengingat pentingnya musyawarah ini demi kelancaran pendidikan Ananda bersama, kami sangat mengharapkan kehadiran Bapak/Ibu tepat pada waktunya. Apabila Bapak/Ibu berhalangan hadir pada jadwal tersebut, mohon kiranya dapat menghubungi pihak Tata Usaha sekolah atau Bagian Keuangan untuk konfirmasi penjadwalan ulang.
                </p>
                <p class="indent">
                    Demikian surat panggilan ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
                </p>
            <?php endif; ?>

            <p class="salam" style="margin-top:10px;">Wassalamu'alaikum Warahmatullahi Wabarakatuh.</p>
        </section>

        <!-- BLOK TANDA TANGAN -->
        <?php if (!$isPanggilan): ?>
            <section class="ttd-wrap">
                <div class="ttd-col">
                    <div>Mengetahui,</div>
                    <div><strong><?= htmlspecialchars($kepsekJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($kepsekNama !== '' ? $kepsekNama : '( .................................................. )') ?></div>
                    <?php if ($kepsekNip !== ''): ?>
                        <div class="ttd-nip">NIP / NIY. <?= htmlspecialchars($kepsekNip) ?></div>
                    <?php endif; ?>
                </div>
                <div class="ttd-col">
                    <div>Palu, <?= htmlspecialchars($tanggalIndo) ?></div>
                    <div><strong><?= htmlspecialchars($keuJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($keuNama !== '' ? $keuNama : '( .................................................. )') ?></div>
                    <?php if ($keuNiy !== ''): ?>
                        <div class="ttd-nip">NIY. <?= htmlspecialchars($keuNiy) ?></div>
                    <?php endif; ?>
                </div>
            </section>
        <?php else: ?>
            <section class="ttd-wrap">
                <div class="ttd-col-left-text">
                    <div class="tembusan">
                        <strong>Tembusan disampaikan kepada Yth.:</strong>
                        <ol>
                            <li>Ketua Yayasan Bina Insan Palu</li>
                            <li>Bagian Keuangan / Bendahara Yayasan</li>
                            <li>Arsip Sekolah</li>
                        </ol>
                    </div>
                </div>
                <div class="ttd-col-right">
                    <div>Palu, <?= htmlspecialchars($tanggalIndo) ?></div>
                    <div><strong><?= htmlspecialchars($kepsekJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($kepsekNama !== '' ? $kepsekNama : '( .................................................. )') ?></div>
                    <?php if ($kepsekNip !== ''): ?>
                        <div class="ttd-nip">NIP / NIY. <?= htmlspecialchars($kepsekNip) ?></div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        </div>

        <div class="sheet-foot">
            <?php if ($footerImgUrl !== ''): ?>
                <div class="footer-img-wrap">
                    <img src="<?= htmlspecialchars($footerImgUrl) ?>" alt="Footer Surat <?= htmlspecialchars($unitLabel) ?>">
                </div>
            <?php endif; ?>
            <footer class="doc-footer-code">
                <span>Dicetak melalui Portal BIP — Modul Pembayaran Siswa (Group Keuangan)</span>
                <span>Ref #<?= (int)$surat['id'] ?> &bull; ID Pembayaran: <?= htmlspecialchars($idPay) ?> &bull; Halaman 1 dari <?= $totalPages ?></span>
            </footer>
        </div>
    </article>

    <?php if ($hasSecondPage): ?>
    <!-- ══════════ LEMBAR KEDUA (HALAMAN 2 A4): LAMPIRAN DETAIL / RINCIAN TAGIHAN ══════════ -->
    <article class="sheet-a4 sheet-page-break">
        <div class="sheet-main">

            <!-- KOP SURAT RESMI LEMBAR 2 -->
            <?php $renderKopSurat(); ?>

            <div class="lampiran-header">
                <h2 class="lampiran-title">LAMPIRAN RINCIAN TAGIHAN BIAYA PENDIDIKAN</h2>
                <p class="lampiran-sub">
                    Lampiran Surat Nomor: <strong><?= htmlspecialchars((string)$surat['nomor_surat']) ?></strong>
                    &bull; Tanggal: <?= htmlspecialchars($tanggalIndo) ?>
                </p>
            </div>

            <!-- IDENTITAS SISWA & ORANG TUA -->
            <div class="identitas-box">
                <table class="identitas-table">
                    <tr>
                        <td class="identitas-label">Nama Siswa</td>
                        <td class="identitas-colon">:</td>
                        <td><strong><?= htmlspecialchars($namaSiswa ?: '-') ?></strong></td>
                    </tr>
                    <tr>
                        <td class="identitas-label">Nama Orang Tua / Wali</td>
                        <td class="identitas-colon">:</td>
                        <td><strong><?= htmlspecialchars($namaWali) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="identitas-label">Unit / Kelas</td>
                        <td class="identitas-colon">:</td>
                        <td><?= htmlspecialchars($namaSekolah) ?><?= $kelas !== '' ? (' &mdash; Kelas ' . htmlspecialchars($kelas)) : '' ?></td>
                    </tr>
                    <tr>
                        <td class="identitas-label">ID Pembayaran</td>
                        <td class="identitas-colon">:</td>
                        <td><strong><?= htmlspecialchars($idPay) ?></strong></td>
                    </tr>
                    <?php if ($jatuhTempo !== ''): ?>
                    <tr>
                        <td class="identitas-label">Batas Pembayaran</td>
                        <td class="identitas-colon">:</td>
                        <td><strong><?= htmlspecialchars($jatuhTempo) ?></strong></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>

            <!-- TABEL DETAIL TAGIHAN -->
            <div style="font-size:11.2pt;font-weight:700;margin:12px 0 6px;color:#0f172a;">
                Detail Rincian Tagihan:
            </div>
            <table class="rincian-table">
                <thead>
                    <tr>
                        <th style="width:40px;text-align:center;">No</th>
                        <th style="width:32%;">Uraian</th>
                        <th>Rincian / Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rincianItems)): ?>
                        <?php $noRow = 1; foreach ($rincianItems as $ri): ?>
                            <tr>
                                <td style="text-align:center;"><?= $noRow++ ?></td>
                                <td><?= htmlspecialchars($ri['label']) ?></td>
                                <td><?= nl2br(htmlspecialchars($ri['value'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php elseif ($totalTeks === ''): ?>
                        <tr>
                            <td style="text-align:center;">1</td>
                            <td>Tagihan Biaya Pendidikan</td>
                            <td>Sesuai catatan administrasi Bagian Keuangan Yayasan Bina Insan Palu</td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($totalTeks !== ''): ?>
                        <tr class="row-highlight">
                            <td colspan="2">Total / Ringkasan Tagihan</td>
                            <td><?= htmlspecialchars($totalTeks) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($jatuhTempo !== ''): ?>
                        <tr class="row-highlight">
                            <td colspan="2">Batas Waktu Pembayaran (Jatuh Tempo)</td>
                            <td><?= htmlspecialchars($jatuhTempo) ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($infoRek !== ''): ?>
                <div class="info-box">
                    <strong>Informasi Tata Cara Pembayaran / Rekening Resmi:</strong><br>
                    <?= nl2br(htmlspecialchars($infoRek)) ?>
                </div>
            <?php endif; ?>

            <?php if ($catatan !== ''): ?>
                <div class="info-box" style="background:#fffbeb;border-color:#d97706;">
                    <strong>Catatan Tambahan:</strong><br>
                    <?= nl2br(htmlspecialchars($catatan)) ?>
                </div>
            <?php endif; ?>

            <!-- PENGESAHAN LAMPIRAN -->
            <section class="ttd-wrap">
                <div class="ttd-col">
                    <div>Mengetahui,</div>
                    <div><strong><?= htmlspecialchars($kepsekJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($kepsekNama !== '' ? $kepsekNama : '( .................................................. )') ?></div>
                    <?php if ($kepsekNip !== ''): ?>
                        <div class="ttd-nip">NIP / NIY. <?= htmlspecialchars($kepsekNip) ?></div>
                    <?php endif; ?>
                </div>
                <div class="ttd-col">
                    <div>Palu, <?= htmlspecialchars($tanggalIndo) ?></div>
                    <div><strong><?= htmlspecialchars($keuJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($keuNama !== '' ? $keuNama : '( .................................................. )') ?></div>
                    <?php if ($keuNiy !== ''): ?>
                        <div class="ttd-nip">NIY. <?= htmlspecialchars($keuNiy) ?></div>
                    <?php endif; ?>
                </div>
            </section>

        </div>

        <div class="sheet-foot">
            <?php if ($footerImgUrl !== ''): ?>
                <div class="footer-img-wrap">
                    <img src="<?= htmlspecialchars($footerImgUrl) ?>" alt="Footer Surat <?= htmlspecialchars($unitLabel) ?>">
                </div>
            <?php endif; ?>
            <footer class="doc-footer-code">
                <span>Lampiran Detail Tagihan &mdash; Portal BIP (Group Keuangan)</span>
                <span>Ref #<?= (int)$surat['id'] ?> &bull; ID Pembayaran: <?= htmlspecialchars($idPay) ?> &bull; Halaman 2 dari 2</span>
            </footer>
        </div>
    </article>
    <?php endif; ?>
</div>

</body>
</html>
