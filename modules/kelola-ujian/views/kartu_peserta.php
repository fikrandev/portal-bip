<?php
/**
 * Cetak Kartu Login Peserta Ujian (A4/F4 Siap Print)
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'SIT Bina Insan Palu';
$linkUjian = url('ujian/' . rawurlencode((string)$ujian['kode_ujian']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Peserta Ujian — <?= e($ujian['judul']) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; background: #f1f5f9; color: #0f172a; padding: 16px; }
        .toolbar { max-width: 900px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 12px 16px; border-radius: 12px; border: 1px solid #cbd5e1; }
        .btn { padding: 8px 16px; border: none; border-radius: 8px; background: #4f46e5; color: #fff; font-weight: 700; cursor: pointer; font-size: 13px; }
        .grid { max-width: 900px; margin: 0 auto; display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .card { background: #fff; border: 1.5px solid #1e293b; border-radius: 10px; padding: 12px 14px; break-inside: avoid; }
        .head { border-bottom: 1.5px solid #1e293b; padding-bottom: 6px; margin-bottom: 8px; text-align: center; }
        .head h4 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em; }
        .head p { font-size: 10.5px; color: #475569; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        td { padding: 2.5px 0; vertical-align: top; }
        td.k { width: 88px; color: #475569; font-weight: 600; }
        td.v { font-weight: 700; }
        .cred { margin-top: 8px; padding: 7px 10px; background: #f8fafc; border: 1px dashed #64748b; border-radius: 6px; font-size: 11px; }
        .mono { font-family: monospace; font-size: 12.5px; font-weight: 900; letter-spacing: 0.06em; color: #1d4ed8; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .grid { max-width: 100%; gap: 8px; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <div>
        <strong>Kartu Login Peserta — <?= e($ujian['judul']) ?></strong>
        <div style="font-size:12px;color:#64748b;"><?= count($pesertaList) ?> peserta • Token: <strong><?= e($ujian['token_ujian']) ?></strong></div>
    </div>
    <button class="btn" onclick="window.print()">🖨️ Cetak Kartu Ujian</button>
</div>

<div class="grid">
    <?php foreach ($pesertaList as $p): ?>
        <div class="card">
            <div class="head">
                <h4>KARTU PESERTA UJIAN — <?= e($appName) ?></h4>
                <p><?= e($ujian['nama_grup']) ?> &bull; <?= e($ujian['judul']) ?></p>
            </div>
            <table>
                <tr><td class="k">Nama Siswa</td><td class="v">: <?= e($p['nama_siswa']) ?></td></tr>
                <tr><td class="k">Kelas / NIS</td><td class="v">: <?= e($p['kelas']) ?> / <?= e($p['nis'] ?: '-') ?></td></tr>
                <tr><td class="k">Tanggal</td><td class="v">: <?= e($ujian['tanggal_ujian'] ? date('d/m/Y', strtotime((string)$ujian['tanggal_ujian'])) : '-') ?> (<?= e(substr((string)$ujian['waktu_mulai'], 0, 5)) ?>)</td></tr>
            </table>
            <div class="cred">
                <div>Link Login : <span style="font-family:monospace;font-size:10px;"><?= e($linkUjian) ?></span></div>
                <div>Username &nbsp;: <span class="mono"><?= e($p['username']) ?></span> &nbsp;|&nbsp; Password: <span class="mono"><?= e($p['password_plain']) ?></span></div>
                <?php if (!empty($ujian['wajib_token'])): ?>
                    <div>Token Ujian : <span class="mono" style="color:#b45309;"><?= e($ujian['token_ujian']) ?></span></div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
