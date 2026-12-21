<?php
/**
 * Lembar Penilaian Khusus Ujian Qur'an (Akses Admin & Guru Penilai yang Ditunjuk)
 * Responsif di Desktop maupun HP — auto-hitung nilai akhir & simpan instan AJAX per siswa.
 */
$ujianId = (int)$ujian['id'];
$kkm = (float)($ujian['kkm'] ?? 75);
$defaultMateri = (string)($ujian['materi_quran'] ?? '');
$kelasUnik = array_values(array_unique(array_filter(array_column($pesertaList, 'kelas'))));
sort($kelasUnik);
$dinilaiCnt = 0;
foreach ($pesertaList as $pl) {
    if (!empty($pl['status_kelulusan']) && $pl['status_kelulusan'] !== 'Belum Dinilai') {
        $dinilaiCnt++;
    }
}
?>

<div class="space-y-5">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-emerald-700 via-teal-700 to-emerald-800 rounded-3xl p-5 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-bold text-emerald-100 mb-1">
                📖 Penilaian Ujian Qur'an • <?= e($ujian['nama_grup']) ?>
            </div>
            <h1 class="text-lg sm:text-xl font-black tracking-tight"><?= e($ujian['judul']) ?></h1>
            <p class="text-xs text-emerald-100/90 mt-0.5">
                Materi: <strong><?= e($defaultMateri ?: 'Sesuai target siswa') ?></strong> • KKM: <strong><?= $kkm ?></strong> • Progress: <strong><?= $dinilaiCnt ?> / <?= count($pesertaList) ?></strong> siswa dinilai
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="<?= url('kelola-ujian/export-nilai?ujian_id=' . $ujianId) ?>" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold">
                📥 Export Excel
            </a>
            <a href="<?= url('kelola-ujian?tab=penilai_quran') ?>" class="px-3.5 py-2 rounded-xl bg-white text-emerald-800 text-xs font-extrabold">
                ← Kembali
            </a>
        </div>
    </div>

    <!-- Filter Pencarian Siswa -->
    <form method="GET" action="<?= url('kelola-ujian/nilai-quran/' . $ujianId) ?>" class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-xs flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="<?= e($search ?? '') ?>" placeholder="Cari nama / NIS siswa..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold flex-1 min-w-[180px]">
        <select name="kelas" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
            <option value="">Semua Kelas</option>
            <?php foreach ($ujian['target_kelas'] ?? $kelasUnik as $kl): ?>
                <option value="<?= e($kl) ?>" <?= ($filterKelas ?? '') === $kl ? 'selected' : '' ?>><?= e($kl) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">Filter</button>
    </form>

    <!-- Daftar Kartu Penilaian Siswa (Ramah HP & Desktop) -->
    <?php if (empty($pesertaList)): ?>
        <div class="bg-white rounded-2xl p-10 text-center border border-dashed border-slate-300 space-y-2">
            <div class="text-3xl">👥</div>
            <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Peserta Siswa di Ujian Ini</h3>
            <p class="text-xs text-slate-500">Pastikan admin telah memilih Kelas Target pada pengaturan ujian ini agar siswa otomatis masuk daftar penilaian.</p>
        </div>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($pesertaList as $idx => $p):
                $sid = (int)$p['siswa_id'];
                $hasVal = !empty($p['status_kelulusan']) && $p['status_kelulusan'] !== 'Belum Dinilai';
                $matVal = $p['quran_materi'] ?: $defaultMateri;
                $lanVal = $p['quran_kelancaran'] !== null ? (float)$p['quran_kelancaran'] : '';
                $tajVal = $p['quran_tajwid'] !== null ? (float)$p['quran_tajwid'] : '';
                $fasVal = $p['quran_fashahah'] !== null ? (float)$p['quran_fashahah'] : '';
                $nilAkh = $p['nilai_akhir'] !== null && $hasVal ? number_format((float)$p['nilai_akhir'], 1) : '—';
                $stKel  = (string)($p['status_kelulusan'] ?? 'Belum Dinilai');
            ?>
                <div id="qcard-<?= $sid ?>" class="bg-white rounded-2xl p-4 sm:p-5 border <?= $hasVal ? 'border-emerald-300 bg-emerald-50/15' : 'border-slate-200/80' ?> shadow-xs space-y-3 transition-all">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-xl <?= $hasVal ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' ?> text-xs font-black flex items-center justify-center shrink-0"><?= $idx + 1 ?></span>
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-slate-900 truncate"><?= e($p['nama_siswa']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= e($p['kelas']) ?> • NIS: <?= e($p['nis'] ?: '-') ?></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span id="qscore-<?= $sid ?>" class="px-3 py-1 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-black">
                                Nilai: <?= $nilAkh ?>
                            </span>
                            <span id="qstatus-<?= $sid ?>" class="px-2.5 py-1 rounded-full text-[10.5px] font-extrabold border <?= $stKel === 'Lulus' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($stKel === 'Mengulang' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-500 border-slate-200') ?>">
                                <?= e($stKel) ?>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                        <div class="sm:col-span-3">
                            <label class="block text-[10.5px] font-bold text-slate-500 mb-1">Materi / Juz / Surah</label>
                            <input type="text" id="qmat-<?= $sid ?>" value="<?= e($matVal) ?>" placeholder="Juz 30 / QS. An-Naba"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:bg-white">
                        </div>
                        <div class="grid grid-cols-3 gap-2 sm:col-span-5">
                            <div>
                                <label class="block text-[10.5px] font-bold text-emerald-700 mb-1">Kelancaran</label>
                                <input type="number" step="0.5" min="0" max="100" id="qlan-<?= $sid ?>" value="<?= e($lanVal) ?>" oninput="calcLiveQuran(<?= $sid ?>)" placeholder="0-100"
                                       class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-extrabold text-center bg-slate-50 focus:bg-white">
                            </div>
                            <div>
                                <label class="block text-[10.5px] font-bold text-sky-700 mb-1">Tajwid</label>
                                <input type="number" step="0.5" min="0" max="100" id="qtaj-<?= $sid ?>" value="<?= e($tajVal) ?>" oninput="calcLiveQuran(<?= $sid ?>)" placeholder="0-100"
                                       class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-extrabold text-center bg-slate-50 focus:bg-white">
                            </div>
                            <div>
                                <label class="block text-[10.5px] font-bold text-purple-700 mb-1">Fashahah</label>
                                <input type="number" step="0.5" min="0" max="100" id="qfas-<?= $sid ?>" value="<?= e($fasVal) ?>" oninput="calcLiveQuran(<?= $sid ?>)" placeholder="0-100"
                                       class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-extrabold text-center bg-slate-50 focus:bg-white">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[10.5px] font-bold text-slate-500 mb-1">Catatan Penguji</label>
                            <input type="text" id="qcat-<?= $sid ?>" value="<?= e($p['catatan_nilai'] ?? '') ?>" placeholder="Opsional..."
                                   class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="button" onclick="saveQuranRow(<?= $sid ?>, this)"
                                    class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer transition-all">
                                💾 Simpan
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($p['penilai_nama'])): ?>
                        <div id="qmeta-<?= $sid ?>" class="text-[10.5px] text-slate-400">
                            Terakhir dinilai oleh <strong class="text-slate-600"><?= e($p['penilai_nama']) ?></strong>
                            <?= !empty($p['dinilai_at']) ? ' • ' . date('d M Y H:i', strtotime((string)$p['dinilai_at'])) : '' ?>
                        </div>
                    <?php else: ?>
                        <div id="qmeta-<?= $sid ?>" class="text-[10.5px] text-slate-400 hidden"></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
const Q_UJIAN_ID  = <?= $ujianId ?>;
const Q_KKM       = <?= $kkm ?>;
const Q_CSRF_NAME = '<?= e(CSRF_TOKEN_NAME) ?>';
const Q_CSRF_VAL  = '<?= e(CSRF::token()) ?>';

function calcLiveQuran(sid) {
    const l = parseFloat(document.getElementById('qlan-' + sid)?.value);
    const t = parseFloat(document.getElementById('qtaj-' + sid)?.value);
    const f = parseFloat(document.getElementById('qfas-' + sid)?.value);
    if (isNaN(l) && isNaN(t) && isNaN(f)) return;
    const avg = ((isNaN(l) ? 0 : l) + (isNaN(t) ? 0 : t) + (isNaN(f) ? 0 : f)) / 3;
    const sc = document.getElementById('qscore-' + sid);
    if (sc) sc.textContent = 'Nilai: ' + avg.toFixed(1);
}

async function saveQuranRow(sid, btn) {
    const lan = document.getElementById('qlan-' + sid)?.value || '0';
    const taj = document.getElementById('qtaj-' + sid)?.value || '0';
    const fas = document.getElementById('qfas-' + sid)?.value || '0';
    const mat = document.getElementById('qmat-' + sid)?.value || '';
    const cat = document.getElementById('qcat-' + sid)?.value || '';

    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';

    try {
        const fd = new FormData();
        fd.append(Q_CSRF_NAME, Q_CSRF_VAL);
        fd.append('ajax', '1');
        fd.append('ujian_id', Q_UJIAN_ID);
        fd.append('siswa_id', sid);
        fd.append('quran_materi', mat);
        fd.append('quran_kelancaran', lan);
        fd.append('quran_tajwid', taj);
        fd.append('quran_fashahah', fas);
        fd.append('catatan', cat);

        const res = await fetch('<?= url('kelola-ujian/nilai-quran/save') ?>', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const json = await res.json();
        if (json.success && json.data) {
            const d = json.data;
            const sc = document.getElementById('qscore-' + sid);
            const st = document.getElementById('qstatus-' + sid);
            const card = document.getElementById('qcard-' + sid);
            const meta = document.getElementById('qmeta-' + sid);
            if (sc) sc.textContent = 'Nilai: ' + Number(d.nilai_akhir).toFixed(1);
            if (st) {
                st.textContent = d.status_kelulusan;
                st.className = 'px-2.5 py-1 rounded-full text-[10.5px] font-extrabold border ' +
                    (d.status_kelulusan === 'Lulus' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200');
            }
            if (card) card.classList.add('border-emerald-300', 'bg-emerald-50/15');
            if (meta) {
                meta.classList.remove('hidden');
                meta.innerHTML = 'Tersimpan • Dinilai oleh <strong class="text-slate-700">' + d.penilai_nama + '</strong> (' + d.predikat + ')';
            }
            btn.textContent = '✓ Tersimpan';
            setTimeout(() => { btn.textContent = orig; }, 1600);
        } else {
            alert(json.message || 'Gagal menyimpan nilai.');
            btn.textContent = orig;
        }
    } catch (e) {
        alert('Gagal menghubungi server: ' + e.message);
        btn.textContent = orig;
    } finally {
        btn.disabled = false;
    }
}
</script>
