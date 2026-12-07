<?php
/**
 * Shared Renderer Lembar Surat Resmi (Digunakan oleh Cetak F4 & Halaman Approve Kepsek)
 *
 * @var array $surat
 * @var array $kop
 * @var array $layout
 * @var bool  $isApproved
 * @var bool  $isApprovePreview (opsional, true jika di halaman preview approve Kepsek)
 */

$layout = isset($layout) && is_array($layout)
    ? PersuratanModel::normalizeLayoutConfig($layout)
    : PersuratanModel::getSuratLayout($surat);

$isApprovePreview = $isApprovePreview ?? false;
$isApproved = $isApproved ?? (($surat['approval_status'] ?? '') === 'approved');

$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$ts = strtotime($surat['tanggal_surat'] ?? date('Y-m-d'));
if ($ts === false) {
    $ts = time();
}
$tglIndo = date('j', $ts) . ' ' . ($bulanIndo[(int)date('n', $ts)] ?? '') . ' ' . date('Y', $ts);

$unitSuratRaw = $surat['unit_nama'] ?? ($kop['unit_nama'] ?? 'YAYASAN');
$sysAssets = class_exists('SuratAssetHelper')
    ? SuratAssetHelper::getUnitAssets((string)$unitSuratRaw, true, 'YAYASAN')
    : ['kop_url' => '', 'footer_url' => ''];

$kopGambar = !empty($sysAssets['kop_url'])
    ? $sysAssets['kop_url']
    : (!empty($kop['kop_gambar']) ? url('public/' . ltrim($kop['kop_gambar'], '/')) : '');
$footerGambar = !empty($sysAssets['footer_url']) ? $sysAssets['footer_url'] : '';
$capGambar = !empty($kop['cap_gambar']) ? url('public/' . ltrim($kop['cap_gambar'], '/')) : '';
$ttdGambar = !empty($surat['ttd_gambar']) ? url('public/' . ltrim($surat['ttd_gambar'], '/')) : '';
$logoKiri  = !empty($kop['logo_kiri'])
    ? url('public/' . ltrim($kop['logo_kiri'], '/'))
    : (!empty($kop['logo_kiri_setting_url'])
        ? $kop['logo_kiri_setting_url']
        : (defined('SYS_APP_LOGO') && SYS_APP_LOGO ? url(ltrim(SYS_APP_LOGO, '/')) : ''));
$logoKanan = !empty($kop['logo_kanan']) ? url('public/' . ltrim($kop['logo_kanan'], '/')) : '';

$fontCss = match ($layout['font_family']) {
    'sans'    => "Arial, Helvetica, sans-serif",
    'georgia' => "Georgia, 'Times New Roman', serif",
    default   => "'Times New Roman', Times, serif",
};

$kopBorderCss = match ($layout['kop_border']) {
    'solid' => '2px solid #0f172a',
    'none'  => 'none',
    default => '3px double #0f172a',
};

$logoPos   = $layout['logo_position'];
$logoSize  = (int)$layout['logo_size'];
$kopAlign  = $layout['kop_align'];
$kotaSurat = $layout['kota_surat'] ?: 'Palu';

$ttdJustify = match ($layout['ttd_position']) {
    'kiri'      => 'flex-start',
    'tengah'    => 'center',
    'dua_kolom' => 'space-between',
    default     => 'flex-end',
};

$capStyle = match ($layout['cap_position']) {
    'tengah' => 'left:50%;transform:translateX(-50%);',
    'kanan'  => 'right:-10px;left:auto;',
    default  => 'left:-18px;',
};

$isManualTtd = (($surat['ttd_mode'] ?? 'kepsek') === 'manual');
if ($isManualTtd) {
    $primaryJabatan = !empty($surat['penandatangan_jabatan']) ? $surat['penandatangan_jabatan'] : ($kop['penandatangan_jabatan'] ?: ('Pimpinan ' . ($surat['unit_nama'] ?? '')));
    $primaryNama    = $surat['penandatangan'] ?: ($kop['penandatangan_nama'] ?: '........................................');
    $primaryNiy     = !empty($surat['penandatangan_niy']) ? $surat['penandatangan_niy'] : ($kop['penandatangan_niy'] ?? '');
} else {
    $primaryJabatan = $surat['approver_jabatan'] ?: ($surat['penandatangan_jabatan'] ?: ($kop['kepsek_jabatan'] ?? ($kop['penandatangan_jabatan'] ?: ('Pimpinan ' . ($surat['unit_nama'] ?? '')))));
    $primaryNama    = $surat['approver_nama'] ?: ($surat['penandatangan'] ?: ($kop['kepsek_nama'] ?? ($kop['penandatangan_nama'] ?: '........................................')));
    $primaryNiy     = $surat['approver_niy'] ?: ($surat['penandatangan_niy'] ?: ($kop['kepsek_nip'] ?? ($kop['penandatangan_niy'] ?? '')));
}

$defaultIsiText = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nDengan hormat, bersama surat ini kami sampaikan hal sebagaimana tercantum pada perihal di atas.\n\nDemikian surat ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.\n\nWassalamu'alaikum Warahmatullahi Wabarakatuh.";
$isiBodyRaw = trim((string)($surat['isi_ringkas'] ?? '')) !== '' ? (string)$surat['isi_ringkas'] : $defaultIsiText;
$isiBodyHtml = PersuratanModel::renderBodyHtml($isiBodyRaw);
$useBannerImage = ($layout['kop_source'] !== 'none' && $logoPos !== 'none' && $kopGambar && (!empty($sysAssets['kop_url']) || $logoPos === 'banner' || !empty($layout['prefer_kop_gambar'])));
?>
<div class="surat-sheet" style="
    font-family: <?= $fontCss ?>;
    font-size: <?= (int)$layout['font_size'] ?>pt;
    line-height: <?= htmlspecialchars((string)$layout['line_height']) ?>;
    padding: <?= (int)$layout['margin_top'] ?>mm <?= (int)$layout['margin_right'] ?>mm <?= (int)$layout['margin_bottom'] ?>mm <?= (int)$layout['margin_left'] ?>mm;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
">
<div>
    <?php if ($layout['kop_source'] !== 'none'): ?>
        <?php if ($useBannerImage): ?>
            <div style="border-bottom: <?= $kopBorderCss ?>; padding-bottom: 8px; margin-bottom: 18px;">
                <img src="<?= htmlspecialchars($kopGambar) ?>" alt="KOP Surat Landscape" style="width:100%;height:auto;max-height:175px;object-fit:contain;display:block;">
            </div>
        <?php elseif ($logoPos === 'atas_tengah'): ?>
            <div style="text-align: <?= htmlspecialchars($kopAlign) ?>; border-bottom: <?= $kopBorderCss ?>; padding-bottom: 10px; margin-bottom: 18px;">
                <?php if ($logoKiri): ?>
                    <div style="margin-bottom: 6px;">
                        <img src="<?= htmlspecialchars($logoKiri) ?>" alt="Logo" style="width:<?= $logoSize ?>px;height:<?= $logoSize ?>px;object-fit:contain;display:inline-block;">
                    </div>
                <?php endif; ?>
                <div style="font-size:12pt;font-weight:700;letter-spacing:.4px;text-transform:uppercase;"><?= htmlspecialchars($kop['baris_1'] ?? '') ?></div>
                <div style="font-size:15pt;font-weight:800;letter-spacing:.4px;text-transform:uppercase;"><?= htmlspecialchars($kop['baris_2'] ?? '') ?></div>
                <?php if (!empty($kop['sub_judul'])): ?><div style="font-size:10pt;font-style:italic;margin-top:2px;"><?= htmlspecialchars($kop['sub_judul']) ?></div><?php endif; ?>
                <?php if (!empty($kop['alamat'])): ?><div style="font-size:9.5pt;color:#334155;margin-top:2px;"><?= htmlspecialchars($kop['alamat']) ?></div><?php endif; ?>
                <?php if (!empty($kop['kontak'])): ?><div style="font-size:9.5pt;color:#334155;margin-top:1px;"><?= htmlspecialchars($kop['kontak']) ?></div><?php endif; ?>
            </div>
        <?php else: ?>
            <?php
            // Jika banner dipilih tapi belum ada gambar banner, otomatis tampilkan KOP teks standar
            $showLeftLogo  = in_array($logoPos, ['kiri_kanan', 'kiri', 'banner'], true) && $logoKiri;
            $showRightLogo = ($logoPos === 'kiri_kanan' && $logoKanan) || ($logoPos === 'kanan' && ($logoKanan ?: $logoKiri));
            $rightLogoSrc  = $logoPos === 'kanan' ? ($logoKanan ?: $logoKiri) : $logoKanan;
            ?>
            <div style="display:flex;align-items:center;gap:14px;border-bottom:<?= $kopBorderCss ?>;padding-bottom:10px;margin-bottom:18px;">
                <?php if ($showLeftLogo): ?>
                    <img src="<?= htmlspecialchars($logoKiri) ?>" alt="Logo Kiri" style="width:<?= $logoSize ?>px;height:<?= $logoSize ?>px;object-fit:contain;flex-shrink:0;">
                <?php endif; ?>
                <div style="flex:1;text-align:<?= htmlspecialchars($kopAlign) ?>;">
                    <div style="font-size:12pt;font-weight:700;letter-spacing:.4px;text-transform:uppercase;"><?= htmlspecialchars($kop['baris_1'] ?? '') ?></div>
                    <div style="font-size:15pt;font-weight:800;letter-spacing:.4px;text-transform:uppercase;"><?= htmlspecialchars($kop['baris_2'] ?? '') ?></div>
                    <?php if (!empty($kop['sub_judul'])): ?><div style="font-size:10pt;font-style:italic;margin-top:2px;"><?= htmlspecialchars($kop['sub_judul']) ?></div><?php endif; ?>
                    <?php if (!empty($kop['alamat'])): ?><div style="font-size:9.5pt;color:#334155;margin-top:2px;"><?= htmlspecialchars($kop['alamat']) ?></div><?php endif; ?>
                    <?php if (!empty($kop['kontak'])): ?><div style="font-size:9.5pt;color:#334155;margin-top:1px;"><?= htmlspecialchars($kop['kontak']) ?></div><?php endif; ?>
                </div>
                <?php if ($showRightLogo): ?>
                    <img src="<?= htmlspecialchars($rightLogoSrc) ?>" alt="Logo Kanan" style="width:<?= $logoSize ?>px;height:<?= $logoSize ?>px;object-fit:contain;flex-shrink:0;">
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Kepala Surat: Nomor / Tanggal / Judul -->
    <?php if ($layout['header_mode'] === 'judul_tengah'): ?>
        <?php
        $judulTengah = trim((string)$layout['judul_surat']) !== ''
            ? $layout['judul_surat']
            : strtoupper((string)($surat['nama_jenis'] ?? $surat['perihal'] ?? 'SURAT RESMI'));
        ?>
        <div style="text-align:center;margin-bottom:18px;">
            <div style="font-size:13.5pt;font-weight:800;letter-spacing:.6px;text-transform:uppercase;<?= $layout['judul_underline'] ? 'text-decoration:underline;' : '' ?>">
                <?= htmlspecialchars($judulTengah) ?>
            </div>
            <div style="font-size:11pt;margin-top:2px;">
                Nomor: <strong><?= htmlspecialchars($surat['nomor_surat'] ?? '-') ?></strong>
            </div>
        </div>
    <?php elseif ($layout['header_mode'] === 'nomor_atas'): ?>
        <div style="text-align:right;margin-bottom:10px;">
            <?= htmlspecialchars($kotaSurat) ?>, <?= htmlspecialchars($tglIndo) ?>
        </div>
        <div style="margin-bottom:16px;">
            <table style="border-collapse:collapse;">
                <tr><td style="padding:1px 8px 1px 0;vertical-align:top;">Nomor</td><td style="padding:1px 6px;vertical-align:top;">:</td><td><strong><?= htmlspecialchars($surat['nomor_surat'] ?? '-') ?></strong></td></tr>
                <tr><td style="padding:1px 8px 1px 0;vertical-align:top;">Lampiran</td><td style="padding:1px 6px;vertical-align:top;">:</td><td><?= htmlspecialchars($surat['lampiran_ket'] ?: '-') ?></td></tr>
                <tr><td style="padding:1px 8px 1px 0;vertical-align:top;">Perihal</td><td style="padding:1px 6px;vertical-align:top;">:</td><td><strong><?= htmlspecialchars($surat['perihal'] ?? '-') ?></strong></td></tr>
            </table>
        </div>
    <?php else: ?>
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:18px;">
            <table style="border-collapse:collapse;">
                <tr><td style="padding:1px 8px 1px 0;vertical-align:top;">Nomor</td><td style="padding:1px 6px;vertical-align:top;">:</td><td><strong><?= htmlspecialchars($surat['nomor_surat'] ?? '-') ?></strong></td></tr>
                <tr><td style="padding:1px 8px 1px 0;vertical-align:top;">Lampiran</td><td style="padding:1px 6px;vertical-align:top;">:</td><td><?= htmlspecialchars($surat['lampiran_ket'] ?: '-') ?></td></tr>
                <tr><td style="padding:1px 8px 1px 0;vertical-align:top;">Perihal</td><td style="padding:1px 6px;vertical-align:top;">:</td><td><strong><?= htmlspecialchars($surat['perihal'] ?? '-') ?></strong></td></tr>
            </table>
            <div style="white-space:nowrap;"><?= htmlspecialchars($kotaSurat) ?>, <?= htmlspecialchars($tglIndo) ?></div>
        </div>
    <?php endif; ?>

    <!-- Tujuan / Kepada Yth -->
    <?php if (!empty($layout['show_kepada']) && !empty($surat['tujuan'])): ?>
        <div style="margin-bottom:16px;">
            Kepada Yth.<br>
            <strong><?= htmlspecialchars($surat['tujuan']) ?></strong><br>
            di Tempat
        </div>
    <?php endif; ?>

    <!-- Isi Surat -->
    <div class="surat-isi" style="min-height:95mm;margin:12px 0 24px 0;">
        <?= $isiBodyHtml ?>
    </div>

    <!-- Blok Tanda Tangan (1 Kolom Kanan/Kiri/Tengah atau 2 Kolom) -->
    <div style="display:flex;justify-content:<?= $ttdJustify ?>;align-items:flex-end;gap:24px;margin-top:<?= (int)$layout['ttd_margin_top'] ?>px;">
        <?php if ($layout['ttd_position'] === 'dua_kolom'): ?>
            <div style="width:240px;text-align:<?= htmlspecialchars($layout['ttd_align']) ?>;">
                <?php if (!empty($layout['ttd2_prefix'])): ?>
                    <div><?= htmlspecialchars($layout['ttd2_prefix']) ?></div>
                <?php endif; ?>
                <div><?= htmlspecialchars($layout['ttd2_jabatan'] ?: 'Mengetahui,') ?></div>
                <div style="height:<?= (int)$layout['ttd_space_height'] ?>px;margin:4px 0;"></div>
                <div style="font-weight:700;text-decoration:underline;">
                    <?= htmlspecialchars($layout['ttd2_nama'] ?: '........................................') ?>
                </div>
                <?php if (!empty($layout['ttd2_niy'])): ?>
                    <div>NIY. <?= htmlspecialchars($layout['ttd2_niy']) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div style="width:260px;text-align:<?= htmlspecialchars($layout['ttd_align']) ?>;transform:translateX(<?= (int)$layout['ttd_offset_x'] ?>px);">
            <?php if (!empty($layout['ttd_show_date'])): ?>
                <div><?= htmlspecialchars($kotaSurat) ?>, <?= htmlspecialchars($tglIndo) ?></div>
            <?php endif; ?>
            <?php if (!empty($layout['ttd_prefix_text'])): ?>
                <div><?= htmlspecialchars($layout['ttd_prefix_text']) ?></div>
            <?php endif; ?>
            <div><?= htmlspecialchars($primaryJabatan) ?></div>

            <?php if ($isApprovePreview && !$isApproved): ?>
                <div style="position:relative;height:<?= (int)$layout['ttd_space_height'] ?>px;margin:4px 0;display:flex;align-items:center;justify-content:center;border:1px dashed #cbd5e1;border-radius:10px;background:#f8fafc;">
                    <?php if ($capGambar && $layout['cap_position'] !== 'none'): ?>
                        <img src="<?= htmlspecialchars($capGambar) ?>" alt="Cap Unit" style="position:absolute;<?= $capStyle ?>top:0;height:<?= (int)$layout['ttd_space_height'] ?>px;opacity:.82;pointer-events:none;">
                    <?php endif; ?>
                    <span style="font-family:sans-serif;font-size:11px;color:#94a3b8;position:relative;z-index:2;">Preview TTD &amp; Cap</span>
                </div>
            <?php else: ?>
                <div style="position:relative;height:<?= (int)$layout['ttd_space_height'] ?>px;margin:4px 0;">
                    <?php if ($isApproved && $capGambar && $layout['cap_position'] !== 'none'): ?>
                        <img src="<?= htmlspecialchars($capGambar) ?>" alt="Cap Unit" style="position:absolute;<?= $capStyle ?>top:0;height:<?= (int)$layout['ttd_space_height'] ?>px;opacity:.85;pointer-events:none;">
                    <?php endif; ?>
                    <?php if ($isApproved && $ttdGambar): ?>
                        <img src="<?= htmlspecialchars($ttdGambar) ?>" alt="TTD Digital" style="position:relative;height:<?= max(36, (int)$layout['ttd_space_height'] - 6) ?>px;max-width:220px;object-fit:contain;z-index:2;">
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div style="font-weight:700;text-decoration:underline;">
                <?= htmlspecialchars($primaryNama) ?>
            </div>
            <?php if (!empty($primaryNiy)): ?>
                <div>NIY. <?= htmlspecialchars($primaryNiy) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($footerGambar !== ''): ?>
    <div style="width:100%;margin-top:14px;page-break-inside:avoid;">
        <img src="<?= htmlspecialchars($footerGambar) ?>" alt="Footer Surat Resmi" style="width:100%;height:auto;max-height:115px;object-fit:contain;display:block;margin:0 auto;">
    </div>
<?php endif; ?>
</div>
