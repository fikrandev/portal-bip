<?php
/**
 * Form Pribadi Pengumpulan KPI Pegawai (/kpi-form/{token})
 * Halaman standalone mobile-friendly (seperti Google Form pribadi per pegawai).
 * Nama & Jabatan otomatis terisi dari Penugasan Pegawai aktif.
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP';
$status = $submission['status'] ?? 'belum';
$isClosedManual = ($folder && ($folder['status'] ?? 'aktif') === 'tutup');
$isExpired = ($folder && KpiModel::isFolderExpired($folder));
$isClosed = $isClosedManual || $isExpired;
$isApproved = ($status === 'disetujui');
$canEditForm = $folder && !$isClosed && !$isApproved;
$remainingSeconds = ($folder && !empty($folder['batas_tanggal'])) ? KpiModel::getRemainingSeconds($folder) : null;
$serverNowWita = (new DateTimeImmutable('now', KpiModel::getWitaTimezone()))->format('d M Y H:i') . ' WITA';

$statusMap = [
    'disetujui' => ['✓ Disetujui Admin', '#059669', '#ecfdf5', '#a7f3d0'],
    'menunggu'  => ['⏳ Menunggu Verifikasi Admin', '#b45309', '#fffbeb', '#fde68a'],
    'ditolak'   => ['✕ Ditolak — Perlu Revisi', '#be123c', '#fff1f2', '#fecdd3'],
    'belum'     => ['● Belum Mengumpulkan', '#475569', '#f1f5f9', '#cbd5e1'],
];
[$stLabel, $stText, $stBg, $stBorder] = $statusMap[$status] ?? $statusMap['belum'];
$existingLink = (string)($submission['file_link'] ?? '');
$isCanvaLink = ($existingLink !== '' && stripos($existingLink, 'canva.com') !== false);
$existingNilai = (isset($submission['nilai_kpi']) && $submission['nilai_kpi'] !== null) ? (string)$submission['nilai_kpi'] : '';
$existingPred = (string)($submission['predikat'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pengumpulan KPI<?= $folder ? ' — ' . e($folder['nama_folder']) : '' ?> | <?= e($appName) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 38%, #f1f5f9 100%);
            color: #0f172a;
            min-height: 100vh;
            padding: 20px 14px 48px;
            line-height: 1.5;
        }
        .wrap { max-width: 640px; margin: 0 auto; }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            margin-bottom: 16px;
        }
        .hero {
            background: linear-gradient(135deg, #0369a1 0%, #1d4ed8 55%, #3730a3 100%);
            color: #ffffff;
            padding: 24px 22px;
            position: relative;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #e0f2fe;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .hero h1 { font-size: 20px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 4px; }
        .hero p { font-size: 12.5px; color: #dbeafe; }
        .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
            font-size: 11.5px;
        }
        .hero-pill {
            background: rgba(15, 23, 42, 0.24);
            border: 1px solid rgba(255, 255, 255, 0.18);
            padding: 4px 10px;
            border-radius: 10px;
            color: #f8fafc;
            font-weight: 600;
        }
        .section { padding: 20px 22px; }
        .status-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 16px;
            border-radius: 14px;
            font-size: 12.5px;
            font-weight: 700;
            border: 1px solid;
            margin-bottom: 16px;
        }
        .alert {
            padding: 13px 16px;
            border-radius: 14px;
            font-size: 13px;
            margin-bottom: 16px;
            border: 1px solid;
        }
        .alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .alert-error   { background: #fff1f2; border-color: #fecdd3; color: #9f1239; }
        .alert-warn    { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        .identity-box {
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            border-radius: 16px;
            padding: 15px 16px;
            margin-bottom: 18px;
        }
        .identity-title {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #4338ca;
            margin-bottom: 10px;
        }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        @media (max-width: 560px) { .grid-2 { grid-template-columns: 1fr; } }
        .field { margin-bottom: 16px; }
        .field:last-child { margin-bottom: 0; }
        .label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }
        label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .label-row label { margin-bottom: 0; }
        .req { color: #e11d48; }
        input[type="text"], input[type="url"], textarea {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            font-size: 13.5px;
            color: #0f172a;
            background: #f8fafc;
            outline: none;
            transition: border-color 0.15s, background 0.15s, box-shadow 0.15s;
            font-family: inherit;
        }
        input[type="text"]:focus, input[type="url"]:focus, textarea:focus {
            background: #ffffff;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
        }
        input[readonly] {
            background: #ffffff;
            border-color: #c7d2fe;
            color: #1e1b4b;
            font-weight: 700;
            cursor: not-allowed;
        }
        .input-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 800;
            font-size: 15px !important;
        }
        .hint { font-size: 11.5px; color: #64748b; margin-top: 5px; }
        .pred-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            color: #475569;
        }
        .file-box {
            border: 2px dashed #cbd5e1;
            border-radius: 14px;
            padding: 14px;
            background: #f8fafc;
            transition: border-color 0.15s, background 0.15s;
        }
        .file-box:hover { border-color: #0284c7; background: #f0f9ff; }
        input[type="file"] {
            width: 100%;
            font-size: 12.5px;
            color: #334155;
            cursor: pointer;
        }
        .existing-file {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .existing-link {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border-radius: 10px;
            background: #f5f3ff;
            border: 1px solid #ddd6fe;
            color: #6d28d9;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .btn-submit {
            width: 100%;
            padding: 14px 20px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #0284c7 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.25);
            transition: transform 0.1s, opacity 0.15s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-submit:hover { opacity: 0.96; }
        .btn-submit:active { transform: scale(0.99); }
        .btn-submit:disabled { opacity: 0.78; cursor: wait; }
        .spinner {
            width: 17px;
            height: 17px;
            border: 2.5px solid rgba(255,255,255,0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: kpiSpin 0.75s linear infinite;
            display: none;
        }
        .btn-submit.is-loading .spinner { display: inline-block; }
        @keyframes kpiSpin { to { transform: rotate(360deg); } }
        .success-banner {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1.5px solid #34d399;
            border-radius: 18px;
            padding: 16px 18px;
            margin-bottom: 18px;
            color: #064e3b;
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.12);
        }
        .success-banner h2 {
            font-size: 15px;
            font-weight: 800;
            color: #065f46;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .success-banner p { font-size: 12.5px; color: #047857; }
        .inline-err {
            display: none;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #9f1239;
            padding: 10px 13px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 14px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 12px;
        }
        .summary-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 12px;
        }
        .summary-item .k { font-size: 10.5px; color: #64748b; font-weight: 700; text-transform: uppercase; }
        .summary-item .v { font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        .footer {
            text-align: center;
            font-size: 11.5px;
            color: #64748b;
            margin-top: 14px;
        }
        .footer a { color: #0284c7; font-weight: 700; text-decoration: none; }
        .footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="wrap">
    <?php if (!empty($formError) || !$folder || !$pegawai): ?>
        <div class="card">
            <div class="hero">
                <div class="hero-badge">📊 <?= e($appName) ?> • Data KPI</div>
                <h1>Tautan Tidak Valid</h1>
            </div>
            <div class="section">
                <div class="alert alert-error">
                    <strong>⚠️ Maaf!</strong> <?= e($formError ?: 'Link form KPI pribadi tidak ditemukan.') ?>
                </div>
                <a href="<?= url('kelola-kpi') ?>" style="display:inline-block;padding:10px 16px;border-radius:12px;background:#0284c7;color:#fff;font-size:13px;font-weight:700;text-decoration:none;">
                    Buka Portal Data KPI →
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="hero">
                <div class="hero-badge">📊 FORM PRIBADI PENGUMPULAN KPI • <?= e($appName) ?></div>
                <h1><?= e($folder['nama_folder']) ?></h1>
                <p>Semester <?= e($folder['semester']) ?> <?= (int)$folder['tahun'] ?> &bull; Yayasan Bina Insan Palu</p>
                <div class="hero-meta">
                    <span class="hero-pill">🏢 Unit: <?= e($pegawai['unit_penugasan']) ?></span>
                    <?php if (!empty($folder['batas_tanggal'])): ?>
                        <span class="hero-pill">⏰ Batas: <?= e(KpiModel::formatTanggalIndo($folder['batas_tanggal'], true)) ?> WITA</span>
                    <?php endif; ?>
                    <span class="hero-pill">
                        <?= $isClosedManual ? '🔒 Folder Ditutup' : ($isExpired ? '⏰ Waktu Pengisian Habis' : '🟢 Pengumpulan Dibuka') ?>
                    </span>
                </div>
            </div>

            <div class="section">
                <?php if (!empty($flashSuccess) || $justSent): ?>
                    <div class="success-banner" id="kpiSuccessNotice">
                        <h2>✅ Data dan File KPI Telah Dikumpulkan!</h2>
                        <p><?= e($flashSuccess ?: 'Data dan file KPI Anda telah berhasil dikumpulkan dan sedang menunggu verifikasi dari Admin.') ?></p>
                        <?php if ($submission): ?>
                            <div style="margin-top:10px;padding-top:10px;border-top:1px dashed #6ee7b7;font-size:12px;color:#065f46;display:flex;flex-wrap:wrap;gap:10px;">
                                <?php if ($submission['nilai_kpi'] !== null): ?>
                                    <span>⭐ Nilai: <strong><?= number_format((float)$submission['nilai_kpi'], 2) ?> / 4.00</strong> (<?= e($submission['predikat'] ?: '-') ?>)</span>
                                <?php endif; ?>
                                <?php if (!empty($submission['file_pdf'])): ?>
                                    <span>📄 PDF: <strong>Terkirim</strong></span>
                                <?php endif; ?>
                                <?php if (!empty($submission['file_link'])): ?>
                                    <span><?= $isCanvaLink ? '🎨 Link Canva: <strong>Terkirim</strong>' : '🔗 Link: <strong>Terkirim</strong>' ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($flashError)): ?>
                    <div class="alert alert-error">
                        <strong>⚠️ Gagal Mengirim:</strong> <?= e($flashError) ?>
                    </div>
                <?php endif; ?>

                <div class="status-bar" style="color:<?= $stText ?>;background:<?= $stBg ?>;border-color:<?= $stBorder ?>;">
                    <span>Status KPI Anda: <?= e($stLabel) ?></span>
                    <?php if (!empty($submission['submitted_at'])): ?>
                        <span style="font-size:11px;font-weight:600;">Terakhir kirim: <?= e(KpiModel::formatTanggalIndo($submission['submitted_at'], true)) ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($status === 'ditolak' && !empty($submission['alasan_penolakan'])): ?>
                    <div class="alert alert-error">
                        <strong>⚠️ Alasan Penolakan Admin:</strong><br>
                        <?= nl2br(e($submission['alasan_penolakan'])) ?>
                        <div style="font-size:11.5px;margin-top:6px;opacity:0.85;">Silakan perbaiki dan kirim ulang melalui formulir di bawah ini.</div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($folder['keterangan'])): ?>
                    <div class="alert alert-warn" style="font-size:12.5px;">
                        <strong>ℹ️ Petunjuk Pengumpulan:</strong><br>
                        <?= nl2br(e($folder['keterangan'])) ?>
                    </div>
                <?php endif; ?>

                <!-- Identitas Otomatis Terisi -->
                <div class="identity-box">
                    <div class="identity-title">👤 Identitas Pegawai (Terisi Otomatis)</div>
                    <div class="grid-2">
                        <div>
                            <label style="font-size:11px;color:#475569;">Nama Lengkap</label>
                            <input type="text" value="<?= e($pegawai['nama_tampil']) ?>" readonly>
                        </div>
                        <div>
                            <label style="font-size:11px;color:#475569;">Jabatan</label>
                            <input type="text" value="<?= e($pegawai['jabatan_penugasan']) ?>" readonly>
                        </div>
                    </div>
                    <div style="margin-top:10px;">
                        <label style="font-size:11px;color:#475569;">Unit Penugasan</label>
                        <input type="text" value="<?= e($pegawai['unit_penugasan']) ?><?= !empty($pegawai['niy']) && $pegawai['niy'] !== '-' ? ' • NIY: ' . e($pegawai['niy']) : '' ?>" readonly>
                    </div>
                </div>

                <?php if ($canEditForm): ?>
                    <form id="kpiPublicForm" method="POST" action="<?= url('kpi-form/' . rawurlencode($token)) ?>" enctype="multipart/form-data">
                        <?= CSRF::field() ?>
                        <div id="pubClientError" class="inline-err"></div>

                        <!-- 1. Input Nilai KPI (Skala 1-4, Desimal) -->
                        <div class="field">
                            <div class="label-row">
                                <label for="pub_nilai">⭐ Nilai KPI (Rentang 1–4, Bisa Desimal)</label>
                                <span id="pub_pred_badge" class="pred-badge"><?= e($existingPred ?: '-') ?></span>
                            </div>
                            <input type="text" inputmode="decimal" id="pub_nilai" name="nilai_kpi"
                                   value="<?= e($existingNilai) ?>"
                                   oninput="pubUpdatePredikat(this)"
                                   placeholder="Contoh: 3.75 atau 3,75 (Skala 1–4)"
                                   class="input-mono">
                            <div class="hint">Rentang nilai khusus <strong>1 sampai 4</strong> (contoh: <code>3.75</code> atau <code>3,75</code>). Predikat: ≥3.50 Sangat Baik, 3.00–3.49 Baik, 2.00–2.99 Cukup, &lt;2.00 Kurang.</div>
                        </div>

                        <!-- 2. Input File PDF -->
                        <div class="field">
                            <label for="pub_pdf">📄 Upload File PDF KPI (Maks. 10 MB)</label>
                            <div class="file-box">
                                <input type="file" id="pub_pdf" name="file_pdf" accept="application/pdf,.pdf">
                                <div class="hint">Format khusus <strong>.PDF</strong>. <?= !empty($submission['file_pdf']) ? 'Kosongkan jika tidak ingin mengganti PDF yang sudah terunggah.' : 'Wajib isi File PDF atau Link Canva/Dokumen (minimal salah satu).' ?></div>
                                <?php if (!empty($submission['file_pdf'])): ?>
                                    <a href="<?= url('kpi-form/' . rawurlencode($token) . '/pdf') ?>" target="_blank" rel="noopener" class="existing-file">
                                        📄 Lihat PDF Terkirim: <?= e($submission['file_pdf_nama'] ?: 'Dokumen KPI.pdf') ?> ↗
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 3. Input Link Canva / Dokumen -->
                        <div class="field">
                            <label for="pub_link">🎨 Link Canva / Link Dokumen KPI</label>
                            <input type="url" id="pub_link" name="file_link"
                                   value="<?= e($existingLink) ?>"
                                   placeholder="https://www.canva.com/design/...">
                            <div class="hint">Tempel tautan desain <strong>Canva</strong>, Google Drive, atau tautan bukti KPI lainnya.</div>
                            <?php if ($existingLink !== ''): ?>
                                <a href="<?= e($existingLink) ?>" target="_blank" rel="noopener" class="existing-link">
                                    <?= $isCanvaLink ? '🎨 Buka Link Canva Terkirim ↗' : '🔗 Buka Link Terkirim ↗' ?>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- 4. Catatan Opsional -->
                        <div class="field">
                            <label for="pub_catatan">📝 Catatan Tambahan (Opsional)</label>
                            <textarea id="pub_catatan" name="catatan_pegawai" rows="2" placeholder="Keterangan singkat jika diperlukan..."><?= e((string)($submission['catatan_pegawai'] ?? '')) ?></textarea>
                        </div>

                        <button type="submit" id="pubSubmitBtn" class="btn-submit">
                            <span class="spinner" aria-hidden="true"></span>
                            <span id="pubSubmitLabel">📤 <?= ($status === 'ditolak') ? 'Perbarui & Kirim Ulang KPI' : (($status === 'belum') ? 'Kirim Data KPI Sekarang' : 'Simpan Perubahan Data KPI') ?></span>
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Tampilan Ringkasan Terkunci (Disetujui / Waktu Habis / Folder Tutup) -->
                    <div class="alert <?= $isApproved ? 'alert-success' : ($isExpired ? 'alert-error' : 'alert-warn') ?>">
                        <?php if ($isApproved): ?>
                            <strong>🎉 Pengumpulan KPI Anda telah DISETUJUI!</strong>
                            <?php if (!empty($submission['approved_by_nama'])): ?>
                                <div style="font-size:12px;margin-top:4px;">Diverifikasi oleh: <?= e($submission['approved_by_nama']) ?> (<?= e(KpiModel::formatTanggalIndo($submission['approved_at'] ?? null, true)) ?>)</div>
                            <?php endif; ?>
                        <?php elseif ($isExpired): ?>
                            <strong>⏰ Pemberitahuan: Waktu Pengisian KPI Sudah Habis!</strong>
                            <div style="font-size:12.5px;margin-top:6px;">
                                Batas pengumpulan berakhir pada <strong><?= e(KpiModel::formatTanggalIndo((string)$folder['batas_tanggal'], true)) ?> WITA</strong> (waktu server saat ini: <strong><?= e($serverNowWita) ?></strong>), sehingga tautan pengisian ini otomatis terkunci dan tidak dapat diisi lagi.
                            </div>
                            <div style="font-size:12px;margin-top:6px;opacity:0.9;">
                                Hubungi Admin SDM jika Anda memerlukan perpanjangan waktu. Jika Admin membuka kembali tautan ini, Anda akan menerima pemberitahuan otomatis via WhatsApp.
                            </div>
                        <?php else: ?>
                            <strong>🔒 Tautan Pengumpulan KPI Ditutup.</strong>
                            <div style="font-size:12.5px;margin-top:6px;">
                                Periode pengumpulan pada folder ini sedang ditutup oleh Admin sehingga formulir tidak dapat diisi. Hubungi Admin jika perlu membuka kembali pengumpulan.
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($submission): ?>
                        <div class="summary-grid">
                            <div class="summary-item">
                                <div class="k">Nilai KPI</div>
                                <div class="v"><?= $submission['nilai_kpi'] !== null ? number_format((float)$submission['nilai_kpi'], 2) : '-' ?></div>
                            </div>
                            <div class="summary-item">
                                <div class="k">Predikat</div>
                                <div class="v"><?= e($submission['predikat'] ?: '-') ?></div>
                            </div>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
                            <?php if (!empty($submission['file_pdf'])): ?>
                                <a href="<?= url('kpi-form/' . rawurlencode($token) . '/pdf') ?>" target="_blank" rel="noopener" class="existing-file">📄 Buka File PDF ↗</a>
                            <?php endif; ?>
                            <?php if ($existingLink !== ''): ?>
                                <a href="<?= e($existingLink) ?>" target="_blank" rel="noopener" class="existing-link"><?= $isCanvaLink ? '🎨 Buka Link Canva ↗' : '🔗 Buka Link KPI ↗' ?></a>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($submission['catatan_penilai'])): ?>
                            <div class="hint" style="margin-top:12px;padding:10px 12px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;color:#334155;">
                                <strong>Catatan Penilai:</strong> <?= e($submission['catatan_penilai']) ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="footer">
        Ingin melihat grafik riwayat &amp; perkembangan KPI seluruh periode?
        <a href="<?= url('kelola-kpi') ?>">Masuk ke Akun Personal Portal BIP →</a>
    </div>
</div>

<script>
const HAS_EXISTING_PDF = <?= !empty($submission['file_pdf']) ? 'true' : 'false' ?>;
const KPI_REMAINING_MS = <?= ($canEditForm && $remainingSeconds !== null) ? ((int)$remainingSeconds * 1000) : 'null' ?>;
const KPI_PAGE_LOADED_AT = Date.now();

function pubUpdatePredikat(el) {
    const badge = document.getElementById('pub_pred_badge');
    if (!badge) return;
    const raw = String(el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(parseFloat(raw))) {
        badge.textContent = '-';
        badge.style.background = '#f1f5f9';
        badge.style.color = '#475569';
        badge.style.borderColor = '#cbd5e1';
        return;
    }
    const v = parseFloat(raw);
    if (v < 1 || v > 4) {
        badge.textContent = 'Harus 1–4';
        badge.style.background = '#fff1f2';
        badge.style.color = '#be123c';
        badge.style.borderColor = '#fda4af';
        return;
    }
    let lbl = 'Kurang', bg = '#fff1f2', col = '#be123c', bd = '#fecdd3';
    if (v >= 3.50) { lbl = 'Sangat Baik'; bg = '#ecfdf5'; col = '#047857'; bd = '#a7f3d0'; }
    else if (v >= 3.00) { lbl = 'Baik'; bg = '#f0f9ff'; col = '#0369a1'; bd = '#bae6fd'; }
    else if (v >= 2.00) { lbl = 'Cukup'; bg = '#fffbeb'; col = '#b45309'; bd = '#fde68a'; }
    badge.textContent = lbl;
    badge.style.background = bg;
    badge.style.color = col;
    badge.style.borderColor = bd;
}

document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('pub_nilai');
    if (el && el.value) pubUpdatePredikat(el);

    const form = document.getElementById('kpiPublicForm');
    const errBox = document.getElementById('pubClientError');
    const btn = document.getElementById('pubSubmitBtn');
    const lbl = document.getElementById('pubSubmitLabel');

    function checkPublicFormExpired() {
        if (KPI_REMAINING_MS === null) return false;
        if ((Date.now() - KPI_PAGE_LOADED_AT) >= KPI_REMAINING_MS) {
            if (errBox) {
                errBox.textContent = '⏰ Waktu pengisian KPI sudah habis. Tautan formulir ini telah terkunci dan tidak dapat dikirim lagi. Muat ulang halaman untuk detailnya.';
                errBox.style.display = 'block';
            }
            if (btn) {
                btn.disabled = true;
                btn.style.background = '#94a3b8';
            }
            if (lbl) lbl.textContent = '⏰ Waktu Pengisian Habis';
            return true;
        }
        return false;
    }

    if (form && KPI_REMAINING_MS !== null) {
        checkPublicFormExpired();
        setInterval(checkPublicFormExpired, 15000);
    }

    if (form && btn) {
        form.addEventListener('submit', (e) => {
            if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }
            if (checkPublicFormExpired()) {
                e.preventDefault();
                if (errBox) errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            const nilaiRaw = String(document.getElementById('pub_nilai')?.value || '').trim().replace(',', '.');
            if (nilaiRaw !== '') {
                const v = Number(nilaiRaw);
                if (isNaN(v) || v < 1 || v > 4) {
                    e.preventDefault();
                    if (errBox) {
                        errBox.textContent = '⚠️ Nilai KPI harus berada pada rentang 1 sampai 4 (contoh: 3.75 atau 3,75).';
                        errBox.style.display = 'block';
                        errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    document.getElementById('pub_nilai')?.focus();
                    return;
                }
            }
            const pdfInput = document.getElementById('pub_pdf');
            const hasNewPdf = !!(pdfInput && pdfInput.files && pdfInput.files.length > 0);
            const hasLink = String(document.getElementById('pub_link')?.value || '').trim() !== '';
            if (!hasNewPdf && !HAS_EXISTING_PDF && !hasLink) {
                e.preventDefault();
                if (errBox) {
                    errBox.textContent = '⚠️ Harap upload File PDF atau isi Link Canva / Dokumen KPI terlebih dahulu.';
                    errBox.style.display = 'block';
                    errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
            btn.disabled = true;
            btn.classList.add('is-loading');
            if (lbl) lbl.textContent = 'Mengirim data & file KPI... Mohon tunggu';
        });
    }
});
</script>
</body>
</html>
