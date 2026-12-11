<?php
/**
 * Cetak Slip Gaji Pegawai - Modul Penggajian
 * @var array $detail
 * @var array $bendaharaYayasan
 */
$pendapatan = array_values(array_filter($detail['rincian'] ?? [], fn($i) => ($i['kategori'] ?? 'pendapatan') !== 'potongan'));
$potongan = array_values(array_filter($detail['rincian'] ?? [], fn($i) => ($i['kategori'] ?? '') === 'potongan'));
$logoUrl = defined('SYS_APP_LOGO') && SYS_APP_LOGO ? url(ltrim(SYS_APP_LOGO, '/')) : '';
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Yayasan Bina Insan Palu';
$isGuru = ($detail['kategori_pegawai'] ?? 'guru') === 'guru';

$bendahara = is_array($bendaharaYayasan ?? null) ? $bendaharaYayasan : [];
$bendaharaNama = trim((string)($bendahara['nama'] ?? ''));
$bendaharaNiy  = trim((string)($bendahara['niy'] ?? ''));
$bendaharaJab  = trim((string)($bendahara['jabatan'] ?? '')) ?: 'Bendahara Yayasan';

$riwayatJabatan = is_array($detail['riwayat_jabatan'] ?? null) ? $detail['riwayat_jabatan'] : [];
$hasMidChange   = !empty($detail['has_mid_change']);
$showJabHistory = !empty($riwayatJabatan) && ($hasMidChange || count($riwayatJabatan) > 1);
$fmtDateIndo = static function (?string $d): string {
    if (!$d) return '-';
    $ts = strtotime($d);
    return $ts ? date('d/m/Y', $ts) : $d;
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - <?= e($detail['nama_pegawai']) ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; }
        .toolbar { max-width: 780px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 0; padding: 9px 16px; border-radius: 10px; font-weight: 700; font-size: 13px; cursor: pointer; }
        .btn-print { background: #059669; color: #fff; }
        .btn-close { background: #e2e8f0; color: #334155; }
        .sheet { position: relative; overflow: hidden; max-width: 780px; margin: 0 auto; background: #fff; padding: 28px 34px; border-radius: 14px; box-shadow: 0 8px 30px rgba(15,23,42,.08); }
        .sheet-content { position: relative; z-index: 1; }
        .print-watermark { display: none; }
        .header { display: flex; align-items: center; gap: 14px; border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .header img { width: 56px; height: 56px; object-fit: contain; }
        .title-box h1 { margin: 0; font-size: 17px; text-transform: uppercase; letter-spacing: .5px; }
        .title-box p { margin: 3px 0 0; font-size: 12px; color: #475569; }
        .slip-badge { margin-left: auto; text-align: right; }
        .slip-badge .tag { display: inline-block; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; }
        .slip-badge .kode { font-family: monospace; font-size: 11px; color: #64748b; margin-top: 4px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; font-size: 12.5px; background: #f8fafc; padding: 12px 14px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 18px; }
        .meta-row { display: flex; gap: 6px; }
        .meta-row .lbl { width: 115px; color: #64748b; }
        .meta-row .val { font-weight: 700; }
        .jab-box { background: #fffbeb; border: 1px solid #fcd34d; border-radius: 10px; padding: 10px 14px; margin-bottom: 16px; }
        .jab-box-title { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .4px; color: #92400e; margin-bottom: 6px; }
        table.jab-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        table.jab-tbl th { text-align: left; font-size: 10px; text-transform: uppercase; color: #92400e; border-bottom: 1px solid #fde68a; padding: 4px 5px; }
        table.jab-tbl td { padding: 5px; border-bottom: 1px solid #fef3c7; color: #451a03; }
        table.jab-tbl tr:last-child td { border-bottom: 0; }
        .jab-pill { display: inline-block; padding: 1px 7px; border-radius: 999px; font-size: 10px; font-weight: 800; }
        .jab-pill-old { background: #fee2e2; color: #991b1b; }
        .jab-pill-new { background: #d1fae5; color: #065f46; }
        .item-sub { font-size: 10.5px; color: #64748b; margin-top: 2px; font-weight: 500; }
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 16px; }
        table.tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        table.tbl th { text-align: left; font-size: 11px; text-transform: uppercase; color: #475569; border-bottom: 2px solid #cbd5e1; padding: 6px 4px; }
        table.tbl td { padding: 7px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        table.tbl td.num, table.tbl th.num { text-align: right; white-space: nowrap; font-family: monospace; }
        .tot-row td { font-weight: 800; border-top: 2px solid #cbd5e1; border-bottom: 0; padding-top: 9px; }
        .net-box { background: #ecfdf5; border: 1.5px solid #6ee7b7; border-radius: 10px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        .net-box .lbl { font-size: 13px; font-weight: 700; color: #065f46; }
        .net-box .amt { font-size: 20px; font-weight: 900; color: #047857; font-family: monospace; }
        .sign { display: none; justify-content: space-between; margin-top: 30px; font-size: 12px; page-break-inside: avoid; break-inside: avoid; }
        .sign-col { width: 230px; text-align: center; }
        .sign-space { height: 64px; }
        .sign-name { font-weight: 700; text-decoration: underline; }
        .sign-niy { font-size: 11px; color: #475569; margin-top: 2px; font-family: monospace; }
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; border-radius: 0; padding: 10mm 12mm; max-width: 100%; min-height: 140mm; }
            .meta { background: rgba(248, 250, 252, 0.72); }
            .jab-box { background: rgba(255, 251, 235, 0.85); }
            .net-box { background: rgba(236, 253, 245, 0.82); margin-bottom: 24px; }
            .sign { display: flex !important; }
            .print-watermark {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr);
                gap: 44px 20px;
                align-content: center;
                justify-items: center;
                position: absolute;
                inset: -30px;
                z-index: 0;
                pointer-events: none;
                user-select: none;
                overflow: hidden;
            }
            .print-watermark span {
                font-size: 32px;
                font-weight: 900;
                letter-spacing: 5px;
                color: rgba(15, 23, 42, 0.065);
                transform: rotate(-28deg);
                white-space: nowrap;
                text-transform: uppercase;
            }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Slip Gaji</button>
</div>
<div class="sheet">
    <div class="print-watermark" aria-hidden="true">
        <?php for ($wm = 0; $wm < 12; $wm++): ?>
            <span>SLIP GAJI</span>
        <?php endfor; ?>
    </div>
    <div class="sheet-content">
    <div class="header">
        <?php if ($logoUrl): ?><img src="<?= e($logoUrl) ?>" alt="Logo"><?php endif; ?>
        <div class="title-box">
            <h1><?= e($appName) ?></h1>
            <p>SLIP PENERIMAAN GAJI &amp; HONORARIUM — <?= e($detail['nama_grup']) ?></p>
        </div>
        <div class="slip-badge">
            <span class="tag"><?= $detail['status_bayar'] === 'sudah' ? 'SUDAH DIBAYAR' : 'DRAFT / PROSES' ?></span>
            <div class="kode"><?= e($detail['kode_grup']) ?></div>
        </div>
    </div>

    <div class="meta">
        <div class="meta-row"><span class="lbl">Nama Pegawai</span><span class="val">: <?= e($detail['nama_pegawai']) ?></span></div>
        <div class="meta-row"><span class="lbl">Periode Data</span><span class="val">: <?= date('d/m/Y', strtotime($detail['periode_awal'])) ?> s/d <?= date('d/m/Y', strtotime($detail['periode_akhir'])) ?></span></div>
        <div class="meta-row"><span class="lbl">NIY / NIP</span><span class="val">: <?= e($detail['niy'] ?: '-') ?></span></div>
        <div class="meta-row"><span class="lbl">Unit Tugas</span><span class="val">: <?= e($detail['unit_tugas'] ?: '-') ?></span></div>
        <div class="meta-row"><span class="lbl">Jabatan</span><span class="val">: <?= e($detail['jabatan'] ?: '-') ?></span></div>
        <div class="meta-row"><span class="lbl">Jenis Pegawai</span><span class="val">: <?= $isGuru ? 'GURU (Jurnal Guru / PIC)' : 'SUPPORT SYSTEM (Jurnal Support System)' ?></span></div>
        <div class="meta-row"><span class="lbl">Rekening BSI</span><span class="val" style="font-family:monospace;">: <?= !empty($detail['no_rekening']) ? e($detail['no_rekening']) . ' (BSI)' : '-' ?></span></div>
        <div class="meta-row"><span class="lbl">Nama Bank</span><span class="val">: <?= e(!empty($detail['nama_bank']) ? $detail['nama_bank'] : 'BSI (Bank Syariah Indonesia)') ?></span></div>
    </div>

    <?php if ($showJabHistory): ?>
    <div class="jab-box">
        <div class="jab-box-title">
            <?= $hasMidChange ? 'Riwayat Perubahan Jabatan dalam Periode (Prorata Penugasan Pegawai)' : 'Rincian Jabatan Melekat dalam Periode (Penugasan Pegawai)' ?>
        </div>
        <table class="jab-tbl">
            <thead>
                <tr>
                    <th>Jabatan</th>
                    <th>Unit</th>
                    <th>Periode Efektif</th>
                    <th>TMT / Tgl Selesai SK</th>
                    <th style="text-align:right;">Proporsi Hari</th>
                    <th style="text-align:center;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($riwayatJabatan as $sg):
                    $isOld = in_array(strtolower((string)($sg['status'] ?? '')), ['selesai', 'berakhir', 'nonaktif', 'pindah'], true);
                    $pctHari = !empty($sg['total_hari']) ? round(((int)$sg['hari'] / (int)$sg['total_hari']) * 100, 1) : 100.0;
                    $tmtStr = !empty($sg['tmt_mulai']) ? $fmtDateIndo($sg['tmt_mulai']) : '-';
                    $tstStr = !empty($sg['tst_selesai']) ? $fmtDateIndo($sg['tst_selesai']) : 'Sekarang';
                ?>
                <tr>
                    <td><strong><?= e($sg['jabatan'] ?? '-') ?></strong></td>
                    <td><?= e($sg['unit'] ?: ($detail['unit_tugas'] ?: '-')) ?></td>
                    <td style="font-family:monospace;white-space:nowrap;">
                        <?= e($fmtDateIndo($sg['eff_start'] ?? null)) ?> s/d <?= e($fmtDateIndo($sg['eff_end'] ?? null)) ?>
                    </td>
                    <td style="font-size:10.5px;white-space:nowrap;">
                        Mulai: <strong><?= e($tmtStr) ?></strong> &bull; Selesai: <strong><?= e($tstStr) ?></strong>
                    </td>
                    <td style="text-align:right;font-family:monospace;white-space:nowrap;">
                        <strong><?= (int)($sg['hari'] ?? 0) ?>/<?= (int)($sg['total_hari'] ?? 0) ?> hr</strong> (<?= number_format($pctHari, 1, ',', '.') ?>%)
                    </td>
                    <td style="text-align:center;">
                        <span class="jab-pill <?= $isOld ? 'jab-pill-old' : 'jab-pill-new' ?>">
                            <?= e($sg['status'] ?? 'Aktif') ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="cols">
        <div>
            <table class="tbl">
                <thead><tr><th>Rincian Pendapatan</th><th class="num">Qty x Tarif</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                <?php if (empty($pendapatan)): ?>
                    <tr><td colspan="3" style="color:#94a3b8;">Tidak ada komponen pendapatan</td></tr>
                <?php else: foreach ($pendapatan as $it): ?>
                    <?php
                        $isPctItem = (($it['basis_hitung'] ?? '') === 'persen_jurnal_staff');
                        $isProItem = !empty($it['is_prorata']) && (int)($it['total_hari'] ?? 0) > 0;
                        if ($isProItem) {
                            $qtyDisp = number_format((float)$it['qty'], 0, ',', '.') . '/' . (int)$it['total_hari'] . ' hr';
                        } elseif ($isPctItem) {
                            $qtyDisp = rtrim(rtrim(number_format((float)$it['qty'], 1, ',', '.'), '0'), ',') . '%';
                        } else {
                            $qtyDisp = number_format((float)$it['qty'], 0, ',', '.');
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($it['nama']) ?></strong>
                            <?php if (!empty($it['periode_jabatan'])): ?>
                                <div class="item-sub">Periode: <?= e($it['periode_jabatan']) ?><?= $isProItem ? ' (Prorata)' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= $qtyDisp ?> x <?= number_format((float)$it['tarif'], 0, ',', '.') ?></td>
                        <td class="num">Rp <?= number_format((float)$it['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                <?php if ((float)$detail['penyesuaian_lain'] > 0): ?>
                    <tr>
                        <td><strong>Penyesuaian / Bonus Tambahan</strong></td>
                        <td class="num">1</td>
                        <td class="num">Rp <?= number_format((float)$detail['penyesuaian_lain'], 0, ',', '.') ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="tot-row">
                    <td colspan="2">Total Pendapatan</td>
                    <td class="num">Rp <?= number_format((float)$detail['total_pendapatan'] + max(0, (float)$detail['penyesuaian_lain']), 0, ',', '.') ?></td>
                </tr>
                </tbody>
            </table>
        </div>
        <div>
            <table class="tbl">
                <thead><tr><th>Rincian Potongan</th><th class="num">Qty x Tarif</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                <?php if (empty($potongan) && (float)$detail['penyesuaian_lain'] >= 0): ?>
                    <tr><td colspan="3" style="color:#94a3b8;">Tidak ada potongan</td></tr>
                <?php else: foreach ($potongan as $it): ?>
                    <?php
                        $isPctItem = (($it['basis_hitung'] ?? '') === 'persen_jurnal_staff');
                        $isProItem = !empty($it['is_prorata']) && (int)($it['total_hari'] ?? 0) > 0;
                        if ($isProItem) {
                            $qtyDisp = number_format((float)$it['qty'], 0, ',', '.') . '/' . (int)$it['total_hari'] . ' hr';
                        } elseif ($isPctItem) {
                            $qtyDisp = rtrim(rtrim(number_format((float)$it['qty'], 1, ',', '.'), '0'), ',') . '%';
                        } else {
                            $qtyDisp = number_format((float)$it['qty'], 0, ',', '.');
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($it['nama']) ?></strong>
                            <?php if (!empty($it['periode_jabatan'])): ?>
                                <div class="item-sub">Periode: <?= e($it['periode_jabatan']) ?><?= $isProItem ? ' (Prorata)' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= $qtyDisp ?> x <?= number_format((float)$it['tarif'], 0, ',', '.') ?></td>
                        <td class="num">Rp <?= number_format((float)$it['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                <?php if ((float)$detail['penyesuaian_lain'] < 0): ?>
                    <tr>
                        <td><strong>Penyesuaian / Potongan Lain</strong></td>
                        <td class="num">1</td>
                        <td class="num">Rp <?= number_format(abs((float)$detail['penyesuaian_lain']), 0, ',', '.') ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="tot-row">
                    <td colspan="2">Total Potongan</td>
                    <td class="num" style="color:#be123c;">Rp <?= number_format((float)$detail['total_potongan'] + abs(min(0, (float)$detail['penyesuaian_lain'])), 0, ',', '.') ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="net-box">
        <div>
            <div class="lbl">TOTAL GAJI BERSIH DITERIMA (TAKE HOME PAY)</div>
            <?php if (!empty($detail['catatan'])): ?>
                <div style="font-size:11.5px;color:#047857;margin-top:3px;">Catatan: <?= e($detail['catatan']) ?></div>
            <?php endif; ?>
        </div>
        <div class="amt">Rp <?= number_format((float)$detail['gaji_bersih'], 0, ',', '.') ?></div>
    </div>

    <div class="sign">
        <div class="sign-col">
            <div>Penerima,</div>
            <div class="sign-space"></div>
            <div class="sign-name"><?= e($detail['nama_pegawai']) ?></div>
            <?php if (!empty($detail['niy'])): ?>
                <div class="sign-niy">NIY. <?= e($detail['niy']) ?></div>
            <?php endif; ?>
        </div>
        <div class="sign-col">
            <div><?= e($bendaharaJab) ?>,</div>
            <div class="sign-space"></div>
            <div class="sign-name"><?= $bendaharaNama !== '' ? e($bendaharaNama) : '( ........................................ )' ?></div>
            <?php if ($bendaharaNiy !== ''): ?>
                <div class="sign-niy">NIY. <?= e($bendaharaNiy) ?></div>
            <?php endif; ?>
        </div>
    </div>
    </div>
</div>
</body>
</html>
