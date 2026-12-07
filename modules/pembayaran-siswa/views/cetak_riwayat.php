<?php
/**
 * Cetak Laporan Resmi A4 — Detail Riwayat Penagihan Siswa & Rekap Paling Banyak Ditagih
 * Untuk Dilaporkan kepada Kepala Sekolah — Modul Pembayaran Siswa (Group Keuangan)
 *
 * @var string $mode       'detail' | 'rekap'
 * @var array  $schoolCfg
 * @var array  $bendaharaInfo
 * @var array  $unitAssets  Dari SuratAssetHelper::getUnitAssets()
 * @var array  $history     (khusus mode 'detail')
 * @var array  $ranking     (khusus mode 'rekap')
 * @var array  $filterMeta  (khusus mode 'rekap')
 */

$mode = ($mode ?? 'detail') === 'rekap' ? 'rekap' : 'detail';
$tanggalCetakIndo = PembayaranSiswaModel::formatTanggalIndo(date('Y-m-d'));

$baris1      = trim((string)($schoolCfg['baris_1'] ?? 'YAYASAN BINA INSAN PALU'));
$namaSekolah = trim((string)($schoolCfg['nama_sekolah'] ?? 'YAYASAN BINA INSAN PALU'));
$subJudul    = trim((string)($schoolCfg['sub_judul'] ?? 'Lembaga Pendidikan Islam Terpadu'));
$alamatKop   = trim((string)($schoolCfg['alamat'] ?? 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu'));
$kontakKop   = trim((string)($schoolCfg['kontak'] ?? 'Telp: (0451) 481-999 | Email: yayasan@binainsanpalu.sch.id'));

$kopImgUrl    = trim((string)($unitAssets['kop_url'] ?? ''));
$footerImgUrl = trim((string)($unitAssets['footer_url'] ?? ''));

$logoUnitRaw  = trim((string)($schoolCfg['logo_unit'] ?? ''));
$logoYayRaw   = trim((string)($schoolCfg['logo_yayasan'] ?? ''));
$logoKiriUrl  = $logoUnitRaw !== '' ? url(ltrim($logoUnitRaw, '/')) : ($logoYayRaw !== '' ? url(ltrim($logoYayRaw, '/')) : '');
$logoKananUrl = ($logoYayRaw !== '' && $logoYayRaw !== $logoUnitRaw) ? url(ltrim($logoYayRaw, '/')) : '';

$kepsekNama = trim((string)($schoolCfg['kepala_sekolah'] ?? ''));
$kepsekNip  = trim((string)($schoolCfg['nip_kepsek'] ?? ''));
$kepsekJab  = trim((string)($schoolCfg['jabatan_kepsek'] ?? ('Kepala ' . $namaSekolah)));

$keuNama = trim((string)($bendaharaInfo['nama'] ?? ''));
$keuNiy  = trim((string)($bendaharaInfo['niy'] ?? ''));
$keuJab  = trim((string)($bendaharaInfo['jabatan'] ?? 'Bendahara Yayasan / Bagian Keuangan'));

$docTitle = $mode === 'detail'
    ? ('Laporan Riwayat Penagihan - ' . ($history['nama_siswa'] ?: $history['id_pembayaran']))
    : ('Laporan Rekap Penagihan Siswa - ' . ($filterMeta['unit_label'] ?? 'Semua Unit'));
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
        }
        .btn-print { background: #10b981; color: #fff; }
        .btn-back { background: #334155; color: #f8fafc; }

        .sheet-wrap {
            padding: 24px 16px 48px;
            display: flex;
            justify-content: center;
        }
        .sheet-a4 {
            width: 210mm;
            min-height: 297mm;
            background: #ffffff;
            padding: 14mm 18mm 14mm 18mm;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.16);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .sheet-body { flex: 1 0 auto; }
        .sheet-footer { margin-top: 16px; page-break-inside: avoid; }

        /* KOP SURAT */
        .kop-img-wrap { width: 100%; margin-bottom: 12px; }
        .kop-img-wrap img { width: 100%; height: auto; max-height: 155px; object-fit: contain; display: block; margin: 0 auto; }

        .kop-surat {
            display: table;
            width: 100%;
            padding-bottom: 8px;
            border-bottom: 3.5px solid #0f172a;
            position: relative;
            margin-bottom: 14px;
        }
        .kop-surat::after {
            content: "";
            display: block;
            position: absolute;
            left: 0; right: 0; bottom: -6px;
            border-bottom: 1px solid #0f172a;
        }
        .kop-logo-cell { display: table-cell; width: 72px; vertical-align: middle; text-align: center; }
        .kop-logo-cell img { max-width: 62px; max-height: 62px; object-fit: contain; }
        .kop-text-cell { display: table-cell; vertical-align: middle; text-align: center; padding: 0 8px; }
        .kop-yayasan { font-size: 11.5pt; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; margin: 0; }
        .kop-sekolah { font-size: 14.5pt; font-weight: 700; text-transform: uppercase; margin: 2px 0; }
        .kop-sub { font-size: 9.5pt; font-style: italic; margin: 1px 0 2px; color: #1e293b; }
        .kop-alamat { font-size: 8.8pt; line-height: 1.3; color: #1f2937; margin: 0; }

        /* JUDUL LAPORAN */
        .report-title {
            text-align: center;
            margin: 12px 0 14px;
        }
        .report-title h1 {
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 3px;
            letter-spacing: 0.3px;
        }
        .report-title p {
            font-size: 10.2pt;
            margin: 0;
            color: #334155;
        }

        /* IDENTITAS SISWA */
        .info-card {
            border: 1px solid #94a3b8;
            background: #f8fafc;
            padding: 10px 14px;
            margin-bottom: 12px;
            font-size: 10.5pt;
        }
        .info-grid { width: 100%; border-collapse: collapse; }
        .info-grid td { padding: 2px 4px; vertical-align: top; }
        .info-lbl { width: 130px; color: #334155; }
        .info-col { width: 12px; text-align: center; }

        /* RINGKASAN STATISTIK */
        .stat-grid {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px;
        }
        .stat-box {
            display: table-cell;
            width: 20%;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 7px 6px;
            text-align: center;
        }
        .stat-box.highlight { background: #fef2f2; border-color: #f43f5e; }
        .stat-num { font-size: 14pt; font-weight: 700; color: #0f172a; }
        .stat-box.highlight .stat-num { color: #be123c; }
        .stat-lbl { font-size: 8.5pt; text-transform: uppercase; color: #475569; margin-top: 2px; font-family: system-ui, sans-serif; font-weight: 700; }

        /* SECTION & TABEL */
        .sec-heading {
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 14px 0 6px;
            padding-bottom: 3px;
            border-bottom: 1.5px solid #334155;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.8pt;
            margin-bottom: 10px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #334155;
            padding: 5px 7px;
            vertical-align: top;
            text-align: left;
        }
        table.data-table th {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 9pt;
            text-transform: uppercase;
        }
        .text-center { text-align: center !important; }
        .badge-st {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 8.5pt;
            font-weight: 700;
            font-family: system-ui, sans-serif;
            border: 1px solid #cbd5e1;
        }
        .st-sent { background: #dcfce7; color: #166534; border-color: #86efac; }
        .st-fail { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .st-wait { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        .st-tagihan { background: #e0f2fe; color: #075985; border-color: #7dd3fc; }
        .st-panggilan { background: #ffe4e6; color: #9f1239; border-color: #fda4af; }

        /* TANDA TANGAN */
        .ttd-wrap {
            margin-top: 22px;
            width: 100%;
            display: table;
            page-break-inside: avoid;
            font-size: 10.8pt;
            line-height: 1.4;
        }
        .ttd-col { display: table-cell; width: 50%; vertical-align: top; text-align: center; padding: 0 10px; }
        .ttd-space { height: 58px; }
        .ttd-nama { font-weight: 700; text-decoration: underline; }
        .ttd-nip { font-size: 9.5pt; color: #334155; margin-top: 2px; }

        .footer-img-wrap { width: 100%; margin-top: 10px; }
        .footer-img-wrap img { width: 100%; height: auto; max-height: 105px; object-fit: contain; display: block; margin: 0 auto; }

        .doc-footer-code {
            margin-top: 10px;
            padding-top: 5px;
            border-top: 1px dashed #cbd5e1;
            font-size: 8pt;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            font-family: system-ui, -apple-system, sans-serif;
        }

        @page {
            size: A4 portrait;
            margin: 10mm 14mm 12mm 14mm;
        }
        @media print {
            html, body { background: #ffffff; }
            .toolbar-no-print { display: none !important; }
            .sheet-wrap { padding: 0; display: block; }
            .sheet-a4 {
                width: auto;
                min-height: 273mm;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="toolbar-no-print">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <span style="background:#4f46e5;color:#fff;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;text-transform:uppercase;">
            <?= $mode === 'detail' ? 'Laporan Detail Riwayat Penagihan' : 'Laporan Rekap Penagihan Terbanyak' ?>
        </span>
        <span style="font-size:13px;font-weight:600;"><?= htmlspecialchars($docTitle) ?></span>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        <a href="<?= htmlspecialchars(url('pembayaran-siswa?tab=history')) ?>" class="toolbar-btn btn-back">&larr; Riwayat Penagihan</a>
        <button type="button" onclick="window.print()" class="toolbar-btn btn-print">&#128424; Cetak / Simpan PDF</button>
    </div>
</div>

<div class="sheet-wrap">
    <article class="sheet-a4">
        <div class="sheet-body">
            <!-- KOP SURAT (Otomatis dari Pengaturan Sistem jika ada gambar kop, fallback kop teks resmi) -->
            <?php if ($kopImgUrl !== ''): ?>
                <div class="kop-img-wrap">
                    <img src="<?= htmlspecialchars($kopImgUrl) ?>" alt="Kop Surat Resmi">
                </div>
            <?php else: ?>
                <header class="kop-surat">
                    <div class="kop-logo-cell">
                        <?php if ($logoKiriUrl !== ''): ?>
                            <img src="<?= htmlspecialchars($logoKiriUrl) ?>" alt="Logo Unit">
                        <?php endif; ?>
                    </div>
                    <div class="kop-text-cell">
                        <p class="kop-yayasan"><?= htmlspecialchars($baris1) ?></p>
                        <p class="kop-sekolah"><?= htmlspecialchars($namaSekolah) ?></p>
                        <?php if ($subJudul !== ''): ?>
                            <p class="kop-sub"><?= htmlspecialchars($subJudul) ?></p>
                        <?php endif; ?>
                        <p class="kop-alamat">
                            <?= htmlspecialchars($alamatKop) ?><br>
                            <?= htmlspecialchars($kontakKop) ?>
                        </p>
                    </div>
                    <div class="kop-logo-cell">
                        <?php if ($logoKananUrl !== ''): ?>
                            <img src="<?= htmlspecialchars($logoKananUrl) ?>" alt="Logo Yayasan">
                        <?php endif; ?>
                    </div>
                </header>
            <?php endif; ?>

            <?php if ($mode === 'detail'): ?>
                <!-- ══════════ MODE 1: LAPORAN DETAIL RIWAYAT PENAGIHAN 1 SISWA ══════════ -->
                <div class="report-title">
                    <h1>Laporan Detail Riwayat Penagihan Pembayaran Siswa</h1>
                    <p>Disampaikan kepada Yth. <?= htmlspecialchars($kepsekJab) ?> &bull; Tanggal Laporan: <?= htmlspecialchars($tanggalCetakIndo) ?></p>
                </div>

                <div class="info-card">
                    <table class="info-grid">
                        <tr>
                            <td class="info-lbl">ID Pembayaran</td>
                            <td class="info-col">:</td>
                            <td><strong><?= htmlspecialchars((string)$history['id_pembayaran']) ?></strong></td>
                            <td class="info-lbl">Unit Sekolah</td>
                            <td class="info-col">:</td>
                            <td><strong><?= htmlspecialchars((string)$history['unit']) ?></strong></td>
                        </tr>
                        <tr>
                            <td class="info-lbl">Nama Siswa</td>
                            <td class="info-col">:</td>
                            <td><strong><?= htmlspecialchars((string)($history['nama_siswa'] ?: '-')) ?></strong></td>
                            <td class="info-lbl">Kelas</td>
                            <td class="info-col">:</td>
                            <td><?= htmlspecialchars((string)($history['kelas'] ?: '-')) ?></td>
                        </tr>
                        <tr>
                            <td class="info-lbl">No. WhatsApp Wali</td>
                            <td class="info-col">:</td>
                            <td><?= !empty($history['no_wa']) ? ('+' . htmlspecialchars((string)$history['no_wa'])) : '-' ?></td>
                            <td class="info-lbl">Kepala Sekolah</td>
                            <td class="info-col">:</td>
                            <td><?= htmlspecialchars($kepsekNama ?: '-') ?></td>
                        </tr>
                    </table>
                </div>

                <div class="stat-grid">
                    <div class="stat-box highlight">
                        <div class="stat-num"><?= (int)$history['total_penagihan'] ?>x</div>
                        <div class="stat-lbl">Total Ditagih</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-num"><?= (int)$history['total_import'] ?>x</div>
                        <div class="stat-lbl">Masuk Import</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-num"><?= (int)$history['total_wa_sent'] ?>x</div>
                        <div class="stat-lbl">WA Terkirim</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-num"><?= (int)$history['total_surat_tagihan'] ?>x</div>
                        <div class="stat-lbl">Surat Tagihan</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-num"><?= (int)$history['total_surat_panggilan'] ?>x</div>
                        <div class="stat-lbl">Surat Panggilan</div>
                    </div>
                </div>

                <div class="sec-heading">A. Riwayat Import Data Tagihan &amp; Broadcast WhatsApp</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:28px;">No</th>
                            <th style="width:95px;">Tanggal</th>
                            <th style="width:130px;">Batch / Periode</th>
                            <th>Rincian Tagihan (Data Import)</th>
                            <th class="text-center" style="width:82px;">Status WA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history['broadcast_items'])): ?>
                            <tr><td colspan="5" class="text-center" style="color:#64748b;">Belum ada riwayat import tagihan / broadcast WA.</td></tr>
                        <?php else: foreach ($history['broadcast_items'] as $idx => $bi):
                            $lines = array_values(array_filter([
                                $bi['text_1'] ?? '', $bi['text_2'] ?? '', $bi['text_3'] ?? '', $bi['text_4'] ?? '', $bi['text_5'] ?? '',
                            ], static fn($v) => trim((string)$v) !== ''));
                            $stLabel = match ($bi['status'] ?? '') {
                                'sent' => ['Terkirim', 'st-sent'],
                                'failed' => ['Gagal', 'st-fail'],
                                'no_phone' => ['Tanpa WA', 'st-wait'],
                                default => ['Menunggu', 'st-wait'],
                            };
                        ?>
                            <tr>
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td><?= date('d/m/Y H:i', strtotime((string)($bi['sent_at'] ?: $bi['created_at']))) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars((string)($bi['nama_batch'] ?: ('Batch #' . $bi['batch_id']))) ?></strong>
                                    <?php if (!empty($bi['periode_label'])): ?>
                                        <div style="font-size:8.5pt;color:#475569;"><?= htmlspecialchars((string)$bi['periode_label']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php foreach ($lines as $ln): ?>
                                        <div>&bull; <?= htmlspecialchars((string)$ln) ?></div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge-st <?= $stLabel[1] ?>"><?= $stLabel[0] ?></span>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>

                <div class="sec-heading">B. Riwayat Surat Tagihan &amp; Surat Panggilan Kepala Sekolah</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:28px;">No</th>
                            <th style="width:88px;">Tanggal</th>
                            <th style="width:140px;">Nomor Surat</th>
                            <th style="width:110px;">Jenis Surat</th>
                            <th>Ringkasan / Jadwal Pertemuan</th>
                            <th style="width:120px;">Kepala Sekolah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history['surat_history'])): ?>
                            <tr><td colspan="6" class="text-center" style="color:#64748b;">Belum pernah diterbitkan Surat Tagihan maupun Surat Panggilan.</td></tr>
                        <?php else: foreach ($history['surat_history'] as $sIdx => $sh):
                            $isPgl = ($sh['jenis_surat'] === 'panggilan_kepsek');
                        ?>
                            <tr>
                                <td class="text-center"><?= $sIdx + 1 ?></td>
                                <td><?= date('d/m/Y', strtotime((string)$sh['tanggal_surat'])) ?></td>
                                <td><strong><?= htmlspecialchars((string)$sh['nomor_surat']) ?></strong></td>
                                <td>
                                    <span class="badge-st <?= $isPgl ? 'st-panggilan' : 'st-tagihan' ?>">
                                        <?= $isPgl ? ('Panggilan Ke-' . PembayaranSiswaModel::toRoman((int)$sh['panggilan_ke'])) : 'Surat Tagihan' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($isPgl): ?>
                                        <div><strong>Jadwal:</strong> <?= htmlspecialchars((string)($sh['jadwal_hari_tanggal'] ?: '-')) ?> <?= !empty($sh['jadwal_waktu']) ? ('(' . htmlspecialchars((string)$sh['jadwal_waktu']) . ')') : '' ?></div>
                                        <?php if (!empty($sh['jadwal_tempat'])): ?><div><strong>Tempat:</strong> <?= htmlspecialchars((string)$sh['jadwal_tempat']) ?></div><?php endif; ?>
                                    <?php else: ?>
                                        <?php if (!empty($sh['total_tagihan_teks'])): ?><div><strong>Total:</strong> <?= htmlspecialchars((string)$sh['total_tagihan_teks']) ?></div><?php endif; ?>
                                        <?php if (!empty($sh['jatuh_tempo'])): ?><div><strong>Jatuh Tempo:</strong> <?= htmlspecialchars((string)$sh['jatuh_tempo']) ?></div><?php endif; ?>
                                        <?php if (empty($sh['total_tagihan_teks']) && !empty($sh['text_1'])): ?><div><?= htmlspecialchars((string)$sh['text_1']) ?></div><?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars((string)($sh['kepala_sekolah_nama'] ?: '-')) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <!-- ══════════ MODE 2: LAPORAN REKAP RANKING PENAGIHAN TERBANYAK ══════════ -->
                <div class="report-title">
                    <h1>Laporan Rekapitulasi Riwayat Penagihan Siswa</h1>
                    <p>
                        Unit: <strong><?= htmlspecialchars((string)($filterMeta['unit_label'] ?? 'Semua Unit')) ?></strong>
                        &bull; Urutan: <strong><?= htmlspecialchars((string)($filterMeta['sort_label'] ?? 'Paling Banyak Ditagih')) ?></strong>
                        &bull; Tanggal: <?= htmlspecialchars($tanggalCetakIndo) ?>
                    </p>
                </div>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:32px;">Rank</th>
                            <th style="width:92px;">ID Bayar</th>
                            <th>Nama Siswa &amp; Kelas</th>
                            <th class="text-center" style="width:46px;">Unit</th>
                            <th class="text-center" style="width:50px;">Import</th>
                            <th class="text-center" style="width:56px;">WA Terkirim</th>
                            <th class="text-center" style="width:56px;">Surat Tagihan</th>
                            <th class="text-center" style="width:60px;">Panggilan Kepsek</th>
                            <th class="text-center" style="width:58px;">Total Ditagih</th>
                            <th style="width:76px;">Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ranking)): ?>
                            <tr><td colspan="10" class="text-center" style="color:#64748b;">Tidak ada data riwayat penagihan siswa.</td></tr>
                        <?php else: foreach ($ranking as $idx => $rk): ?>
                            <tr>
                                <td class="text-center"><strong>#<?= $idx + 1 ?></strong></td>
                                <td style="font-family:monospace;font-weight:700;"><?= htmlspecialchars((string)$rk['id_pembayaran']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars((string)($rk['nama_siswa'] ?: '-')) ?></strong>
                                    <?php if (!empty($rk['kelas'])): ?><div style="font-size:8.5pt;color:#475569;"><?= htmlspecialchars((string)$rk['kelas']) ?></div><?php endif; ?>
                                </td>
                                <td class="text-center"><?= htmlspecialchars((string)$rk['unit_resolved']) ?></td>
                                <td class="text-center"><?= (int)$rk['total_import'] ?>x</td>
                                <td class="text-center"><?= (int)$rk['total_wa_sent'] ?>x</td>
                                <td class="text-center"><?= (int)$rk['total_surat_tagihan'] ?>x</td>
                                <td class="text-center"><?= (int)$rk['total_surat_panggilan'] ?>x</td>
                                <td class="text-center"><strong><?= (int)$rk['total_penagihan'] ?>x</strong></td>
                                <td style="font-size:8.5pt;"><?= (!empty($rk['last_billed_at']) && $rk['last_billed_at'] !== '1970-01-01 00:00:00') ? date('d/m/Y', strtotime((string)$rk['last_billed_at'])) : '-' ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- BLOK TANDA TANGAN LAPORAN KE KEPALA SEKOLAH -->
            <section class="ttd-wrap">
                <div class="ttd-col">
                    <div>Mengetahui / Diterima Oleh,</div>
                    <div><strong><?= htmlspecialchars($kepsekJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($kepsekNama !== '' ? $kepsekNama : '( .................................................. )') ?></div>
                    <?php if ($kepsekNip !== ''): ?>
                        <div class="ttd-nip">NIP / NIY. <?= htmlspecialchars($kepsekNip) ?></div>
                    <?php endif; ?>
                </div>
                <div class="ttd-col">
                    <div>Palu, <?= htmlspecialchars($tanggalCetakIndo) ?></div>
                    <div>Dilaporkan Oleh, <strong><?= htmlspecialchars($keuJab) ?></strong></div>
                    <div class="ttd-space"></div>
                    <div class="ttd-nama"><?= htmlspecialchars($keuNama !== '' ? $keuNama : '( .................................................. )') ?></div>
                    <?php if ($keuNiy !== ''): ?>
                        <div class="ttd-nip">NIY. <?= htmlspecialchars($keuNiy) ?></div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- FOOTER SURAT GAMBAR (Otomatis dari Pengaturan Sistem) -->
        <div class="sheet-footer">
            <?php if ($footerImgUrl !== ''): ?>
                <div class="footer-img-wrap">
                    <img src="<?= htmlspecialchars($footerImgUrl) ?>" alt="Footer Surat Resmi">
                </div>
            <?php endif; ?>
            <footer class="doc-footer-code">
                <span>Laporan Resmi Bagian Keuangan — Portal BIP (Modul Pembayaran Siswa)</span>
                <span>Dicetak: <?= date('d/m/Y H:i') ?> WITA</span>
            </footer>
        </div>
    </article>
</div>

</body>
</html>
