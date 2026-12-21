<?php
/**
 * Halaman Approval Cuti Pegawai Langsung via Link WhatsApp (/cuti-approve/{token})
 * Standalone, mobile-friendly, tanpa perlu login, tetap mengikuti Hierarki Approval Cuti secara ketat.
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP';
$cutiStatus = (string)($cuti['status'] ?? '');
$stepStatus = (string)($targetStep['status'] ?? '');
$stepOrder  = (int)($tokRow['step_order'] ?? ($targetStep['step_order'] ?? 1));
$isCurrentTurn = ($cuti && $targetStep && $cutiStatus === 'Pending' && $stepStatus === 'Pending'
    && (!$activePendingStep || (int)$activePendingStep['step_order'] === $stepOrder));

$tglDisplay = $cuti ? CutiModel::formatTanggalCutiDisplay($cuti, 'd M Y') : '-';
$nomorCuti  = $cuti ? (trim((string)($cuti['nomor_pengajuan'] ?? '')) ?: ('CT-' . str_pad((string)$cuti['id'], 4, '0', STR_PAD_LEFT))) : '-';
$apNama = trim((string)($tokRow['approver_nama'] ?? 'Pejabat Approver'));
$apJab  = trim((string)($tokRow['approver_jabatan'] ?? ($targetStep['approver_role'] ?? '')));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Cuti Pegawai (Tahap <?= $stepOrder ?>) | <?= e($appName) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(180deg, #ecfdf5 0%, #f8fafc 40%, #f1f5f9 100%);
            color: #0f172a;
            min-height: 100vh;
            padding: 18px 14px 48px;
            line-height: 1.5;
        }
        .wrap { max-width: 660px; margin: 0 auto; }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            margin-bottom: 16px;
        }
        .hero {
            background: linear-gradient(135deg, #047857 0%, #0f766e 55%, #1d4ed8 100%);
            color: #ffffff;
            padding: 22px;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #d1fae5;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .hero h1 { font-size: 19px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 4px; }
        .hero p { font-size: 12.5px; color: #d1fae5; }
        .section { padding: 20px 22px; }
        .alert {
            padding: 13px 16px;
            border-radius: 14px;
            font-size: 13px;
            margin-bottom: 16px;
            border: 1.5px solid;
        }
        .alert-success { background: #ecfdf5; border-color: #34d399; color: #065f46; }
        .alert-error   { background: #fff1f2; border-color: #fda4af; color: #9f1239; }
        .alert-info    { background: #f0f9ff; border-color: #7dd3fc; color: #075985; }
        .approver-box {
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            border-radius: 15px;
            padding: 13px 15px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .approver-box .lbl { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #4338ca; letter-spacing: 0.05em; }
        .approver-box .val { font-size: 14px; font-weight: 800; color: #1e1b4b; }
        .pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid;
        }
        .detail-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 15px 16px;
            margin-bottom: 16px;
        }
        .detail-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
        }
        .kv { display: grid; grid-template-columns: 135px 1fr; gap: 6px 10px; font-size: 13px; }
        @media (max-width: 500px) { .kv { grid-template-columns: 1fr; gap: 2px; } .kv .k { margin-top: 6px; } }
        .kv .k { color: #64748b; font-weight: 600; font-size: 12px; }
        .kv .v { color: #0f172a; font-weight: 700; }
        .alasan-card {
            margin-top: 10px;
            padding: 11px 13px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 13px;
            color: #1e293b;
        }
        .lampiran-wrap { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .lampiran-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 10px;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #0369a1;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .steps-wrap { margin-bottom: 18px; }
        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 13px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            margin-bottom: 8px;
            font-size: 12.5px;
        }
        .step-item.active { border-color: #34d399; background: #ecfdf5; }
        .step-item.done   { border-color: #a7f3d0; background: #ecfdf5; }
        .step-item.rej    { border-color: #fecdd3; background: #fff1f2; }
        .step-num {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 1px;
        }
        label { display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px; }
        textarea {
            width: 100%;
            padding: 11px 13px;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            font-size: 13px;
            font-family: inherit;
            background: #f8fafc;
            outline: none;
            margin-bottom: 14px;
        }
        textarea:focus { background: #ffffff; border-color: #059669; box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14); }
        .btn-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        @media (max-width: 460px) { .btn-grid { grid-template-columns: 1fr; } }
        .btn {
            padding: 13px 16px;
            border: none;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: opacity 0.15s, transform 0.1s;
        }
        .btn:disabled { opacity: 0.72; cursor: wait; }
        .btn-approve { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #ffffff; box-shadow: 0 6px 18px rgba(5, 150, 105, 0.25); }
        .btn-reject  { background: linear-gradient(135deg, #e11d48 0%, #be123c 100%); color: #ffffff; box-shadow: 0 6px 18px rgba(225, 29, 72, 0.22); }
        .spinner {
            width: 16px;
            height: 16px;
            border: 2.5px solid rgba(255,255,255,0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: cutiSpin 0.75s linear infinite;
            display: none;
        }
        .btn.is-loading .spinner { display: inline-block; }
        @keyframes cutiSpin { to { transform: rotate(360deg); } }
        .inline-err {
            display: none;
            background: #fff1f2;
            border: 1px solid #fda4af;
            color: #9f1239;
            padding: 10px 13px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .footer { text-align: center; font-size: 11.5px; color: #64748b; margin-top: 10px; }
        .footer a { color: #047857; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
<div class="wrap">
    <?php if (!empty($pageError) || !$cuti): ?>
        <div class="card">
            <div class="hero">
                <div class="hero-badge">🏖️ <?= e($appName) ?> • Kelola Cuti Pegawai</div>
                <h1>Tautan Tidak Valid</h1>
            </div>
            <div class="section">
                <div class="alert alert-error"><strong>⚠️ Maaf!</strong> <?= e($pageError ?: 'Tautan approval cuti tidak ditemukan.') ?></div>
                <a href="<?= url('kelola-cuti?tab=approve') ?>" style="display:inline-block;padding:10px 16px;border-radius:12px;background:#047857;color:#fff;font-size:13px;font-weight:700;text-decoration:none;">
                    Buka Menu Approval Cuti di Portal →
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="hero">
                <div class="hero-badge">🏖️ APPROVAL CUTI PEGAWAI (HIERARKI TAHAP <?= $stepOrder ?>) • <?= e($appName) ?></div>
                <h1><?= e($cuti['nama_pegawai']) ?><?= !empty($cuti['gelar']) ? ', ' . e($cuti['gelar']) : '' ?></h1>
                <p><?= e($nomorCuti) ?> &bull; <?= e($cuti['unit_tugas'] ?? '-') ?> &bull; <?= e($cuti['jabatan'] ?? '-') ?></p>
            </div>

            <div class="section">
                <?php if (!empty($flashSuccess)): ?>
                    <div class="alert alert-success">
                        <strong>✅ Keputusan Tersimpan!</strong><br>
                        <?= e($flashSuccess) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($flashError)): ?>
                    <div class="alert alert-error">
                        <strong>⚠️ Perhatian:</strong> <?= e($flashError) ?>
                    </div>
                <?php endif; ?>

                <!-- Identitas Approver & Tahap -->
                <div class="approver-box">
                    <div>
                        <div class="lbl">👤 Pejabat Approver (Tahap <?= $stepOrder ?>: <?= e($targetStep['step_nama'] ?? 'Approval') ?>)</div>
                        <div class="val"><?= e($apNama) ?><?= $apJab !== '' ? ' — ' . e($apJab) : '' ?></div>
                    </div>
                    <?php
                    $stColors = [
                        'Disetujui' => ['#065f46', '#ecfdf5', '#6ee7b7'],
                        'Ditolak'   => ['#9f1239', '#fff1f2', '#fda4af'],
                        'Dibatalkan'=> ['#475569', '#f1f5f9', '#cbd5e1'],
                    ];
                    [$scText, $scBg, $scBd] = $stColors[$cutiStatus] ?? ['#92400e', '#fffbeb', '#fcd34d'];
                    ?>
                    <span class="pill" style="color:<?= $scText ?>;background:<?= $scBg ?>;border-color:<?= $scBd ?>;">
                        Status: <?= e($cutiStatus) ?>
                    </span>
                </div>

                <!-- Rincian Pengajuan Cuti -->
                <div class="detail-box">
                    <div class="detail-title">📄 Rincian Pengajuan Cuti</div>
                    <div class="kv">
                        <div class="k">Pemohon</div>
                        <div class="v"><?= e($cuti['nama_pegawai']) ?><?= !empty($cuti['niy']) ? ' (' . e($cuti['niy']) . ')' : '' ?></div>

                        <div class="k">Unit &amp; Jabatan</div>
                        <div class="v"><?= e($cuti['unit_tugas'] ?? '-') ?> &bull; <?= e($cuti['jabatan'] ?? '-') ?></div>

                        <div class="k">Jenis Cuti</div>
                        <div class="v"><?= e($cuti['nama_jenis'] ?? '-') ?> (<?= e($cuti['kategori_cuti'] ?? '-') ?>)</div>

                        <div class="k">Tanggal Cuti</div>
                        <div class="v"><?= e($tglDisplay) ?> (<strong><?= (int)($cuti['jumlah_hari'] ?? 1) ?> hari</strong>)</div>

                        <?php if (!empty($cuti['potong_kuota_tahunan'])): ?>
                            <div class="k">Saldo Tahunan</div>
                            <div class="v"><?= (int)($cuti['saldo_saat_ini'] ?? 0) ?> hari tersedia</div>
                        <?php endif; ?>

                        <?php if (!empty($cuti['pelimpahan_tugas'])): ?>
                            <div class="k">Pelimpahan Tugas</div>
                            <div class="v"><?= e($cuti['pelimpahan_tugas']) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($cuti['keterangan_tugas'])): ?>
                            <div class="k">Keterangan Tugas</div>
                            <div class="v"><?= e($cuti['keterangan_tugas']) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($cuti['kontak_darurat'])): ?>
                            <div class="k">Kontak Darurat</div>
                            <div class="v"><?= e($cuti['kontak_darurat']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="alasan-card">
                        <div style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:3px;">Alasan Pengajuan:</div>
                        <?= nl2br(e((string)($cuti['alasan'] ?? '-'))) ?>
                    </div>

                    <?php if (!empty($cuti['file_lampiran']) || !empty($cuti['file_lampiran_2'])): ?>
                        <div class="lampiran-wrap">
                            <?php if (!empty($cuti['file_lampiran'])): ?>
                                <a href="<?= url('public/' . ltrim((string)$cuti['file_lampiran'], '/')) ?>" target="_blank" class="lampiran-btn">
                                    📎 Lihat Lampiran 1 ↗
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($cuti['file_lampiran_2'])): ?>
                                <a href="<?= url('public/' . ltrim((string)$cuti['file_lampiran_2'], '/')) ?>" target="_blank" class="lampiran-btn">
                                    📎 Lihat Lampiran 2 ↗
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Timeline Hierarki Approval -->
                <div class="steps-wrap">
                    <div class="detail-title">🔗 Alur Hierarki Approval Cuti</div>
                    <?php foreach (($cuti['steps'] ?? []) as $st):
                        $sSt = (string)($st['status'] ?? 'Pending');
                        $isThis = ((int)$st['step_order'] === $stepOrder);
                        $cls = $sSt === 'Disetujui' ? 'done' : ($sSt === 'Ditolak' ? 'rej' : ($isThis && $isCurrentTurn ? 'active' : ''));
                        $numBg = $sSt === 'Disetujui' ? '#059669' : ($sSt === 'Ditolak' ? '#e11d48' : ($isThis ? '#0284c7' : '#94a3b8'));
                        $numTxt = $sSt === 'Disetujui' ? '✓' : ($sSt === 'Ditolak' ? '✕' : (string)$st['step_order']);
                    ?>
                        <div class="step-item <?= $cls ?>">
                            <span class="step-num" style="background:<?= $numBg ?>;color:#fff;"><?= $numTxt ?></span>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:800;color:#0f172a;">
                                    Tahap <?= (int)$st['step_order'] ?>: <?= e($st['step_nama']) ?>
                                    <span style="font-size:10.5px;font-weight:700;color:#64748b;">(<?= e($st['tipe_step'] ?? 'Approval') ?>)</span>
                                </div>
                                <div style="font-size:11.5px;color:#475569;margin-top:2px;">
                                    <?php if ($sSt === 'Disetujui'): ?>
                                        ✅ Disetujui oleh <strong><?= e($st['approved_by_name'] ?: '-') ?></strong>
                                        <?= !empty($st['approved_at']) ? ' • ' . date('d/m/Y H:i', strtotime((string)$st['approved_at'])) : '' ?>
                                        <?= !empty($st['catatan']) ? ' — "' . e($st['catatan']) . '"' : '' ?>
                                    <?php elseif ($sSt === 'Ditolak'): ?>
                                        ❌ Ditolak oleh <strong><?= e($st['approved_by_name'] ?: '-') ?></strong>
                                        <?= !empty($st['catatan']) ? ' — Alasan: "' . e($st['catatan']) . '"' : '' ?>
                                    <?php elseif ($sSt === 'Dilewati'): ?>
                                        ⏭️ Dilewati
                                    <?php else: ?>
                                        ⏳ <?= $isThis && $isCurrentTurn ? 'Menunggu keputusan Anda sekarang' : 'Menunggu giliran (' . e($st['approver_role'] ?: '-') . ')' ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($isCurrentTurn): ?>
                    <form id="cutiPubApproveForm" method="POST" action="<?= url('cuti-approve/' . rawurlencode($token)) ?>">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="keputusan" id="cutiPubKeputusan" value="">
                        <div id="cutiPubClientErr" class="inline-err"></div>

                        <label for="cutiPubCatatan">💬 Catatan / Alasan Penolakan <span style="font-weight:500;color:#64748b;">(Opsional untuk Setuju, Wajib diisi jika Menolak)</span></label>
                        <textarea id="cutiPubCatatan" name="catatan_approval" rows="3" placeholder="Tulis catatan atau alasan penolakan..."></textarea>

                        <div class="btn-grid">
                            <button type="button" id="btnPubApprove" onclick="submitCutiDecision('Disetujui')" class="btn btn-approve">
                                <span class="spinner" aria-hidden="true"></span>
                                <span class="btn-lbl">✅ Setujui Pengajuan</span>
                            </button>
                            <button type="button" id="btnPubReject" onclick="submitCutiDecision('Ditolak')" class="btn btn-reject">
                                <span class="spinner" aria-hidden="true"></span>
                                <span class="btn-lbl">❌ Tolak Pengajuan</span>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert <?= $cutiStatus === 'Disetujui' ? 'alert-success' : ($cutiStatus === 'Ditolak' ? 'alert-error' : 'alert-info') ?>">
                        <?php if ($cutiStatus === 'Disetujui'): ?>
                            <strong>✅ Pengajuan Cuti Sudah Disetujui Final.</strong>
                            <?php if (!empty($cuti['approved_by_name'])): ?>
                                <div style="font-size:12px;margin-top:4px;">Disetujui oleh: <?= e($cuti['approved_by_name']) ?></div>
                            <?php endif; ?>
                        <?php elseif ($cutiStatus === 'Ditolak'): ?>
                            <strong>❌ Pengajuan Cuti Telah Ditolak.</strong>
                            <?php if (!empty($cuti['catatan_approval'])): ?>
                                <div style="font-size:12px;margin-top:4px;">Catatan: <?= e($cuti['catatan_approval']) ?></div>
                            <?php endif; ?>
                        <?php elseif ($stepStatus !== 'Pending'): ?>
                            <strong>✓ Tahap <?= $stepOrder ?> Sudah Selesai Diproses.</strong>
                            <div style="font-size:12px;margin-top:4px;">Pengajuan saat ini berada di tahap selanjutnya dalam Hierarki Approval Cuti.</div>
                        <?php else: ?>
                            <strong>⏳ Belum Giliran Tahap <?= $stepOrder ?>.</strong>
                            <div style="font-size:12px;margin-top:4px;">Menunggu penyelesaian Tahap <?= (int)($activePendingStep['step_order'] ?? 1) ?> (<?= e($activePendingStep['step_nama'] ?? '-') ?>) terlebih dahulu.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="footer">
        <a href="<?= url('kelola-cuti?tab=approve') ?>">Buka Modul Kelola Cuti Pegawai di Portal BIP →</a>
    </div>
</div>

<script>
function submitCutiDecision(decision) {
    const form = document.getElementById('cutiPubApproveForm');
    const errEl = document.getElementById('cutiPubClientErr');
    const catEl = document.getElementById('cutiPubCatatan');
    const kepEl = document.getElementById('cutiPubKeputusan');
    const btnApp = document.getElementById('btnPubApprove');
    const btnRej = document.getElementById('btnPubReject');
    if (!form || !kepEl) return;

    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
    const catatan = String(catEl?.value || '').trim();
    if (decision === 'Ditolak' && catatan === '') {
        if (errEl) {
            errEl.textContent = '⚠️ Alasan penolakan wajib diisi sebelum menekan tombol Tolak.';
            errEl.style.display = 'block';
        }
        catEl?.focus();
        return;
    }

    const confirmTxt = decision === 'Disetujui'
        ? 'Setujui pengajuan cuti ini pada Tahap <?= $stepOrder ?>?'
        : 'Tolak pengajuan cuti ini dengan alasan yang Anda tulis?';
    if (!confirm(confirmTxt)) {
        return;
    }

    kepEl.value = decision;
    if (btnApp) btnApp.disabled = true;
    if (btnRej) btnRej.disabled = true;
    const activeBtn = decision === 'Disetujui' ? btnApp : btnRej;
    if (activeBtn) {
        activeBtn.classList.add('is-loading');
        const lbl = activeBtn.querySelector('.btn-lbl');
        if (lbl) lbl.textContent = decision === 'Disetujui' ? 'Menyetujui...' : 'Menolak...';
    }
    form.submit();
}
</script>
</body>
</html>
