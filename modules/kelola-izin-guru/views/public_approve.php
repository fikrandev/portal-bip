<?php
/**
 * Halaman Approval Izin Pegawai Langsung via Link WhatsApp (/izin-approve/{token})
 * Standalone, mobile-friendly, tanpa perlu login, tetap mengikuti Hierarki Approval Izin secara ketat.
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP';
$izinStatus = (string)($izin['status'] ?? '');
$stepStatus = (string)($targetStep['status'] ?? '');
$stepOrder  = (int)($tokRow['step_order'] ?? ($targetStep['step_order'] ?? 1));
$isCurrentTurn = ($izin && $targetStep && $izinStatus === 'Menunggu Persetujuan' && $stepStatus === 'Pending'
    && (!$activePendingStep || (int)$activePendingStep['step_order'] === $stepOrder));

$jenisLabel = ($izin && ($izin['jenis_izin'] ?? '') === 'keluar_mengajar')
    ? 'Izin Keluar Kelas / Tidak Mengajar'
    : ('Izin Tidak Masuk (' . ($izin['kategori'] ?? 'Izin') . ')');
$tglDisplay = $izin ? IzinPegawaiModel::formatTanggalDisplay($izin, 'd M Y') : '-';
$nomorIzin = $izin ? (trim((string)($izin['nomor_izin'] ?? '')) ?: ('IZN-' . str_pad((string)$izin['id'], 4, '0', STR_PAD_LEFT))) : '-';
$apNama = trim((string)($tokRow['approver_nama'] ?? 'Pejabat Approver'));
$apJab  = trim((string)($tokRow['approver_jabatan'] ?? ($targetStep['approver_role'] ?? '')));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approval Izin Pegawai (Tahap <?= $stepOrder ?>) | <?= e($appName) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 40%, #f1f5f9 100%);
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
            background: linear-gradient(135deg, #0369a1 0%, #1d4ed8 55%, #3730a3 100%);
            color: #ffffff;
            padding: 22px;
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
        .hero h1 { font-size: 19px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 4px; }
        .hero p { font-size: 12.5px; color: #dbeafe; }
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
        .alert-warn    { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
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
        .kv { display: grid; grid-template-columns: 125px 1fr; gap: 6px 10px; font-size: 13px; }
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
        .lampiran-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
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
        .step-item.active { border-color: #38bdf8; background: #f0f9ff; }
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
        textarea:focus { background: #ffffff; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14); }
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
            animation: iznSpin 0.75s linear infinite;
            display: none;
        }
        .btn.is-loading .spinner { display: inline-block; }
        @keyframes iznSpin { to { transform: rotate(360deg); } }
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
        .footer a { color: #0284c7; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
<div class="wrap">
    <?php if (!empty($pageError) || !$izin): ?>
        <div class="card">
            <div class="hero">
                <div class="hero-badge">📋 <?= e($appName) ?> • Kelola Izin Pegawai</div>
                <h1>Tautan Tidak Valid</h1>
            </div>
            <div class="section">
                <div class="alert alert-error"><strong>⚠️ Maaf!</strong> <?= e($pageError ?: 'Tautan approval izin tidak ditemukan.') ?></div>
                <a href="<?= url('kelola-izin-guru?tab=approve') ?>" style="display:inline-block;padding:10px 16px;border-radius:12px;background:#0284c7;color:#fff;font-size:13px;font-weight:700;text-decoration:none;">
                    Buka Menu Approval Izin di Portal →
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="hero">
                <div class="hero-badge">📋 APPROVAL IZIN PEGAWAI (HIERARKI TAHAP <?= $stepOrder ?>) • <?= e($appName) ?></div>
                <h1><?= e($izin['nama_pegawai']) ?><?= !empty($izin['gelar']) ? ', ' . e($izin['gelar']) : '' ?></h1>
                <p><?= e($nomorIzin) ?> &bull; <?= e($izin['label_sk'] ?? $izin['unit_sk'] ?? '-') ?></p>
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
                    ];
                    [$scText, $scBg, $scBd] = $stColors[$izinStatus] ?? ['#92400e', '#fffbeb', '#fcd34d'];
                    ?>
                    <span class="pill" style="color:<?= $scText ?>;background:<?= $scBg ?>;border-color:<?= $scBd ?>;">
                        Status: <?= e($izinStatus) ?>
                    </span>
                </div>

                <!-- Rincian Pengajuan Izin -->
                <div class="detail-box">
                    <div class="detail-title">📄 Rincian Pengajuan Izin</div>
                    <div class="kv">
                        <div class="k">Pemohon</div>
                        <div class="v"><?= e($izin['nama_pegawai']) ?><?= !empty($izin['niy']) ? ' (' . e($izin['niy']) . ')' : '' ?></div>

                        <div class="k">Unit &amp; Jabatan</div>
                        <div class="v"><?= e($izin['unit_sk'] ?? '-') ?> &bull; <?= e($izin['jabatan_sk'] ?? '-') ?></div>

                        <div class="k">Jenis Izin</div>
                        <div class="v"><?= e($jenisLabel) ?></div>

                        <div class="k">Tanggal</div>
                        <div class="v">
                            <?= e($tglDisplay) ?> (<?= (int)($izin['jumlah_hari'] ?? 1) ?> hari)
                            <?php if (($izin['jenis_izin'] ?? '') === 'keluar_mengajar' && !empty($izin['jam_keluar'])): ?>
                                &bull; Pukul <?= e(substr((string)$izin['jam_keluar'], 0, 5)) ?><?= !empty($izin['jam_kembali']) ? ' – ' . e(substr((string)$izin['jam_kembali'], 0, 5)) : '' ?> WITA
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($izin['kelas_terdampak'])): ?>
                            <div class="k">Kelas Terdampak</div>
                            <div class="v"><?= e($izin['kelas_terdampak']) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($izin['guru_pengganti'])): ?>
                            <div class="k">Guru Pengganti</div>
                            <div class="v"><?= e($izin['guru_pengganti']) ?></div>
                        <?php endif; ?>

                        <?php if (!empty($izin['tugas_siswa'])): ?>
                            <div class="k">Tugas Siswa</div>
                            <div class="v"><?= e($izin['tugas_siswa']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="alasan-card">
                        <div style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;margin-bottom:3px;">Alasan Pengajuan:</div>
                        <?= nl2br(e((string)($izin['alasan'] ?? '-'))) ?>
                    </div>

                    <?php if (!empty($izin['lampiran_dokumen'])): ?>
                        <a href="<?= url(ltrim((string)$izin['lampiran_dokumen'], '/')) ?>" target="_blank" class="lampiran-btn">
                            📎 Lihat Lampiran Dokumen / Surat ↗
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Timeline Hierarki Approval -->
                <div class="steps-wrap">
                    <div class="detail-title">🔗 Alur Hierarki Approval Izin</div>
                    <?php foreach (($izin['steps'] ?? []) as $st):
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
                    <form id="izinPubApproveForm" method="POST" action="<?= url('izin-approve/' . rawurlencode($token)) ?>">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="keputusan" id="izinPubKeputusan" value="">
                        <div id="izinPubClientErr" class="inline-err"></div>

                        <label for="izinPubCatatan">💬 Catatan / Alasan Penolakan <span style="font-weight:500;color:#64748b;">(Opsional untuk Setuju, Wajib diisi jika Menolak)</span></label>
                        <textarea id="izinPubCatatan" name="catatan_approval" rows="3" placeholder="Tulis catatan atau alasan penolakan..."></textarea>

                        <div class="btn-grid">
                            <button type="button" id="btnPubApprove" onclick="submitIzinDecision('Disetujui')" class="btn btn-approve">
                                <span class="spinner" aria-hidden="true"></span>
                                <span class="btn-lbl">✅ Setujui Pengajuan</span>
                            </button>
                            <button type="button" id="btnPubReject" onclick="submitIzinDecision('Ditolak')" class="btn btn-reject">
                                <span class="spinner" aria-hidden="true"></span>
                                <span class="btn-lbl">❌ Tolak Pengajuan</span>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert <?= $izinStatus === 'Disetujui' ? 'alert-success' : ($izinStatus === 'Ditolak' ? 'alert-error' : 'alert-info') ?>">
                        <?php if ($izinStatus === 'Disetujui'): ?>
                            <strong>✅ Pengajuan Izin Sudah Disetujui Final.</strong>
                            <?php if (!empty($izin['disetujui_oleh'])): ?>
                                <div style="font-size:12px;margin-top:4px;">Disetujui oleh: <?= e($izin['disetujui_oleh']) ?></div>
                            <?php endif; ?>
                        <?php elseif ($izinStatus === 'Ditolak'): ?>
                            <strong>❌ Pengajuan Izin Telah Ditolak.</strong>
                            <?php if (!empty($izin['catatan_pimpinan'])): ?>
                                <div style="font-size:12px;margin-top:4px;">Catatan: <?= e($izin['catatan_pimpinan']) ?></div>
                            <?php endif; ?>
                        <?php elseif ($stepStatus !== 'Pending'): ?>
                            <strong>✓ Tahap <?= $stepOrder ?> Sudah Selesai Diproses.</strong>
                            <div style="font-size:12px;margin-top:4px;">Pengajuan saat ini berada di tahap selanjutnya dalam Hierarki Approval Izin.</div>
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
        <a href="<?= url('kelola-izin-guru?tab=approve') ?>">Buka Modul Kelola Izin Pegawai di Portal BIP →</a>
    </div>
</div>

<script>
function submitIzinDecision(decision) {
    const form = document.getElementById('izinPubApproveForm');
    const errEl = document.getElementById('izinPubClientErr');
    const catEl = document.getElementById('izinPubCatatan');
    const kepEl = document.getElementById('izinPubKeputusan');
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
        ? 'Setujui pengajuan izin ini pada Tahap <?= $stepOrder ?>?'
        : 'Tolak pengajuan izin ini dengan alasan yang Anda tulis?';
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
