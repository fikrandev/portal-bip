<?php
/**
 * Portal Login & Pengerjaan Ujian Siswa Standalone (/ujian & /ujian/{kode})
 * Alur: Siswa login dengan NIS/Username + Password + Token -> Langsung Fill Soal CBT atau Link Ujian Penuh!
 */
$appName = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'Portal BIP';
$kodeAktif = $ujian ? (string)$ujian['kode_ujian'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $ujian ? e($ujian['judul']) . ' — ' : '' ?>Portal Ujian Siswa | <?= e($appName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 font-sans">

<?php if ($peserta && $ujian): ?>
    <!-- ===================================================================== -->
    <!-- LAYAR PENGERJAAN UJIAN LANGSUNG SETELAH LOGIN                         -->
    <!-- ===================================================================== -->
    <?php
        $mulaiTs   = strtotime((string)($peserta['mulai_at'] ?: date('Y-m-d H:i:s')));
        $endTs     = $mulaiTs + ((int)($ujian['durasi_menit'] ?? 60) * 60);
        $sisaDetik = max(0, $endTs - time());
    ?>
    <header class="sticky top-0 z-40 bg-indigo-900 text-white shadow-md px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[10.5px] text-indigo-200 font-bold uppercase tracking-wider"><?= e($ujian['nama_grup']) ?></div>
            <h1 class="text-sm sm:text-base font-black truncate"><?= e($ujian['judul']) ?></h1>
            <div class="text-[11px] text-indigo-200">👤 <?= e($peserta['nama_siswa']) ?> (<?= e($peserta['kelas']) ?>)</div>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <div class="px-3 py-1.5 rounded-xl bg-white/15 border border-white/20 text-center">
                <div class="text-[9px] text-indigo-200 uppercase font-bold">Sisa Waktu</div>
                <div id="ujian-timer" class="font-mono font-black text-sm tracking-wider">--:--</div>
            </div>
            <form method="POST" action="<?= url('ujian/' . rawurlencode($kodeAktif) . '/submit') ?>" id="formFinishUjian" onsubmit="return confirm('Yakin ingin mengumpulkan dan menyelesaikan ujian sekarang?');">
                <?= CSRF::field() ?>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                    ✅ Selesai &amp; Kumpulkan
                </button>
            </form>
        </div>
    </header>

    <main class="max-w-4xl mx-auto p-4 sm:p-6 space-y-4">
        <?php if ($ujian['mode_ujian'] === 'link' && !empty($ujian['link_eksternal'])): ?>
            <!-- Mode Link Ujian Langsung Fill -->
            <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">📝 Lembar Ujian Online</h2>
                        <p class="text-xs text-slate-500">Kerjakan lembar ujian di bawah ini, lalu tekan tombol <strong>Selesai &amp; Kumpulkan</strong> di atas setelah selesai.</p>
                    </div>
                    <a href="<?= e($ujian['link_eksternal']) ?>" target="_blank" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold">
                        Buka di Tab Baru ↗
                    </a>
                </div>
                <iframe src="<?= e($ujian['link_eksternal']) ?>" class="w-full h-[72vh] rounded-2xl border border-slate-200 bg-slate-50" allowfullscreen></iframe>
            </div>
        <?php else: ?>
            <!-- Mode Bank Soal CBT Built-In -->
            <?php if (empty($soalList)): ?>
                <div class="bg-white rounded-3xl p-8 text-center border border-slate-200 text-sm text-slate-500">
                    Belum ada soal yang ditambahkan pada sesi ujian ini. Hubungi pengawas ujian.
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl p-3 border border-slate-200 flex flex-wrap gap-1.5 items-center">
                    <span class="text-[11px] font-bold text-slate-500 mr-1">Navigasi Soal:</span>
                    <?php foreach ($soalList as $idx => $s):
                        $answered = isset($jawabanMap[(int)$s['id']]) && trim($jawabanMap[(int)$s['id']]) !== '';
                    ?>
                        <a href="#soal-<?= (int)$s['id'] ?>" id="nav-soal-<?= (int)$s['id'] ?>"
                           class="w-8 h-8 rounded-xl text-xs font-extrabold flex items-center justify-center border <?= $answered ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-700 border-slate-200' ?>">
                            <?= $idx + 1 ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php foreach ($soalList as $idx => $s):
                    $sid = (int)$s['id'];
                    $curJwb = (string)($jawabanMap[$sid] ?? '');
                ?>
                    <div id="soal-<?= $sid ?>" class="bg-white rounded-3xl p-5 border border-slate-200 shadow-xs space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-800 text-xs font-black">Soal No. <?= $idx + 1 ?></span>
                            <span id="save-ind-<?= $sid ?>" class="text-[11px] font-bold text-emerald-600"><?= $curJwb !== '' ? '✓ Tersimpan' : '' ?></span>
                        </div>
                        <div class="text-sm font-bold text-slate-900 leading-relaxed whitespace-pre-line"><?= e($s['pertanyaan']) ?></div>

                        <?php if ($s['tipe'] === 'pg'): ?>
                            <div class="space-y-2 pt-1">
                                <?php foreach (['A'=>'opsi_a','B'=>'opsi_b','C'=>'opsi_c','D'=>'opsi_d','E'=>'opsi_e'] as $k => $col): ?>
                                    <?php if (!empty($s[$col])): ?>
                                        <label class="flex items-start gap-3 p-3 rounded-2xl border border-slate-200 hover:bg-indigo-50/60 cursor-pointer transition-colors">
                                            <input type="radio" name="jwb_<?= $sid ?>" value="<?= $k ?>" <?= strtoupper($curJwb) === $k ? 'checked' : '' ?>
                                                   onchange="autoSaveJawaban(<?= $sid ?>, this.value)"
                                                   class="mt-0.5 text-indigo-600">
                                            <span class="text-xs sm:text-sm font-semibold text-slate-800"><strong class="text-indigo-700 mr-1"><?= $k ?>.</strong> <?= e($s[$col]) ?></span>
                                        </label>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <textarea rows="4" onblur="autoSaveJawaban(<?= $sid ?>, this.value)" placeholder="Ketik jawaban uraian Anda di sini..."
                                      class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 text-sm bg-slate-50 focus:bg-white"><?= e($curJwb) ?></textarea>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <script>
    let remainSec = <?= (int)$sisaDetik ?>;
    const timerEl = document.getElementById('ujian-timer');
    function tickTimer() {
        const m = Math.floor(remainSec / 60);
        const s = remainSec % 60;
        if (timerEl) timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        if (remainSec <= 0) {
            const f = document.getElementById('formFinishUjian');
            if (f) { f.onsubmit = null; f.submit(); }
            return;
        }
        remainSec--;
        setTimeout(tickTimer, 1000);
    }
    tickTimer();

    async function autoSaveJawaban(soalId, val) {
        const ind = document.getElementById('save-ind-' + soalId);
        const nav = document.getElementById('nav-soal-' + soalId);
        if (ind) ind.textContent = 'Menyimpan...';
        try {
            const fd = new FormData();
            fd.append('soal_id', soalId);
            fd.append('jawaban', val);
            const res = await fetch('<?= url('ujian/' . rawurlencode($kodeAktif) . '/save-jawaban') ?>', {
                method: 'POST', credentials: 'same-origin', body: fd
            });
            const json = await res.json();
            if (json.success) {
                if (ind) ind.textContent = '✓ Tersimpan';
                if (nav && String(val).trim() !== '') {
                    nav.className = 'w-8 h-8 rounded-xl text-xs font-extrabold flex items-center justify-center border bg-emerald-600 text-white border-emerald-600';
                }
            }
        } catch (e) {
            if (ind) ind.textContent = '⚠️ Gagal simpan';
        }
    }
    </script>

<?php else: ?>
    <!-- ===================================================================== -->
    <!-- HALAMAN LOGIN UJIAN SISWA (NIS/USERNAME + PASSWORD + TOKEN)           -->
    <!-- ===================================================================== -->
    <div class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-indigo-900 via-primary-800 to-slate-900">
        <div class="w-full max-w-md space-y-4">
            <div class="text-center text-white space-y-1">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold text-indigo-100">
                    🎓 Portal Ujian Siswa • <?= e($appName) ?>
                </div>
                <h1 class="text-2xl font-black tracking-tight"><?= $ujian ? e($ujian['judul']) : 'Masuk Ruang Ujian' ?></h1>
                <?php if ($ujian): ?>
                    <p class="text-xs text-indigo-200"><?= e($ujian['nama_grup']) ?> • <?= e($ujian['mata_pelajaran'] ?: '') ?> • <?= (int)$ujian['durasi_menit'] ?> menit</p>
                <?php else: ?>
                    <p class="text-xs text-indigo-200">Masukkan Kode Ujian, NIS/Username, Password &amp; Token dari Pengawas</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($finishResult)): ?>
                <div class="bg-white rounded-3xl p-6 shadow-2xl text-center space-y-3">
                    <div class="text-4xl">🎉</div>
                    <h2 class="text-lg font-black text-emerald-700">Ujian Berhasil Dikumpulkan!</h2>
                    <p class="text-xs text-slate-600">Alhamdulillah, jawaban Anda telah tersimpan di server.</p>
                    <?php if (!empty($finishResult['tampilkan_nilai']) && ($finishResult['status_kelulusan'] ?? '') !== 'Belum Dinilai'): ?>
                        <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200">
                            <div class="text-xs font-bold text-indigo-700">Nilai Akhir Anda</div>
                            <div class="text-4xl font-black text-indigo-900 mt-1"><?= number_format((float)$finishResult['nilai_akhir'], 1) ?></div>
                            <div class="text-xs font-bold text-emerald-700 mt-1"><?= e($finishResult['predikat'] ?? '') ?> • <?= e($finishResult['status_kelulusan'] ?? '') ?></div>
                        </div>
                    <?php endif; ?>
                    <a href="<?= url('ujian') ?>" class="inline-block px-5 py-2.5 rounded-xl bg-slate-800 text-white text-xs font-bold">Kembali ke Halaman Ujian</a>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-3xl p-6 shadow-2xl space-y-4">
                    <?php if (!empty($flashError)): ?>
                        <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">⚠️ <?= e($flashError) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($flashInfo)): ?>
                        <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200 text-sky-800 text-xs font-bold">ℹ️ <?= e($flashInfo) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="<?= url('ujian/' . rawurlencode($kodeAktif !== '' ? $kodeAktif : 'masuk') . '/login') ?>" class="space-y-3.5">
                        <?= CSRF::field() ?>

                        <?php if (!$ujian): ?>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Pilih / Masukkan Kode Ujian</label>
                                <?php if (!empty($activeExams)): ?>
                                    <select name="kode_ujian" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                                        <option value="">-- Pilih Ujian Aktif --</option>
                                        <?php foreach ($activeExams as $ae): ?>
                                            <?php if ($ae['mode_ujian'] === 'quran') continue; ?>
                                            <option value="<?= e($ae['kode_ujian']) ?>">[<?= e($ae['kode_ujian']) ?>] <?= e($ae['judul']) ?> (<?= e($ae['nama_grup']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <input type="text" name="kode_ujian" required placeholder="Contoh: MTK-7K9P2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono font-bold uppercase">
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="kode_ujian" value="<?= e($kodeAktif) ?>">
                        <?php endif; ?>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Username / NIS Siswa</label>
                            <input type="text" name="username" required autocomplete="username" placeholder="Masukkan NIS atau Username Kartu Ujian"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold bg-slate-50 focus:bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                            <input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan Password Kartu Ujian"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold bg-slate-50 focus:bg-white">
                        </div>

                        <?php if (!$ujian || !empty($ujian['wajib_token'])): ?>
                            <div>
                                <label class="block text-xs font-bold text-amber-800 mb-1">🔑 Token Ujian (Dari Pengawas)</label>
                                <input type="text" name="token_ujian" required placeholder="Contoh: AB7K9P"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 bg-amber-50/70 text-sm font-mono font-black uppercase tracking-widest text-amber-950">
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-extrabold shadow-lg shadow-indigo-600/25 cursor-pointer transition-all">
                            🚀 Masuk &amp; Mulai Ujian
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

</body>
</html>
