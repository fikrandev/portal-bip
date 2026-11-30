<?php
/**
 * View Cetak Surat Resmi dengan KOP & Custom Layout Template
 * Portal BIP
 *
 * @var array $surat
 * @var array $kop
 * @var array $layout
 */
$layout = isset($layout) && is_array($layout)
    ? PersuratanModel::normalizeLayoutConfig($layout)
    : PersuratanModel::getSuratLayout($surat);
$isApproved = (($surat['approval_status'] ?? '') === 'approved');
$isApprovePreview = false;

$isA4 = (($layout['paper_size'] ?? 'F4') === 'A4');
$paperW = $isA4 ? '210mm' : '215mm';
$paperH = $isA4 ? '297mm' : '330mm';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Surat - <?= htmlspecialchars($surat['nomor_surat']) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Times New Roman', Times, serif; color: #111827; background: #f1f5f9; padding: 24px; }
        .toolbar { max-width: <?= $paperW ?>; margin: 0 auto 14px auto; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .paper-badge { font-family: sans-serif; font-size: 12px; font-weight: 700; color: #334155; background: #e2e8f0; padding: 6px 12px; border-radius: 8px; }
        .btn { padding: 8px 16px; border: none; border-radius: 8px; font-family: sans-serif; font-size: 12px; font-weight: 700; cursor: pointer; }
        .btn-print { background: #0284c7; color: #fff; }
        .btn-close { background: #e2e8f0; color: #334155; }
        .sheet-wrap { max-width: <?= $paperW ?>; min-height: <?= $paperH ?>; margin: 0 auto; background: #fff; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .sheet-wrap { box-shadow: none; min-height: auto; max-width: none; }
            @page { size: <?= $paperW ?> <?= $paperH ?>; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <span class="paper-badge">Format Kertas: <?= $isA4 ? 'A4 (210 × 297 mm)' : 'F4 / Folio (215 × 330 mm)' ?></span>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
            <button class="btn btn-close" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <div class="sheet-wrap">
        <?php include BASE_PATH . '/modules/persuratan/views/_surat_render.php'; ?>
    </div>
</body>
</html>
