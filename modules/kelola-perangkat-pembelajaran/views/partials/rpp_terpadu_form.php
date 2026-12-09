<?php
/**
 * Partial Form VIII. Pelaksanaan Pembelajaran Pendekatan TERPADU (JSIT)
 * Setiap tahap bisa di-X (disembunyikan/dihapus dari RPP) karena tidak semua RPP memakai semua tahap,
 * dan bisa dikembalikan lagi kapan saja dengan 1 klik.
 *
 * Menggunakan variabel $konten (array) dari create.php / edit.php
 */
$konten = $konten ?? [];
$rawHiddenSteps = isset($_SESSION['old_input']['terpadu_hidden_steps']) && is_array($_SESSION['old_input']['terpadu_hidden_steps'])
    ? $_SESSION['old_input']['terpadu_hidden_steps']
    : ($konten['terpadu_hidden_steps'] ?? []);
$hiddenSteps = PerangkatModel::normalizeTerpaduHiddenSteps($rawHiddenSteps);
$hiddenMap = array_flip($hiddenSteps);

$terpaduStepsConfig = [
    [
        'key' => 'opener',
        'label' => 'Pembukaan (Opener)',
        'waktu_name' => 'opener_waktu',
        'waktu_val' => old('opener_waktu', $konten['opener_waktu'] ?? '10 menit'),
        'keg_name' => 'opener_kegiatan',
        'keg_val' => old('opener_kegiatan', $konten['opener_kegiatan'] ?? ($konten['kegiatan_pendahuluan'] ?? ("1. Guru mengucapkan salam dan menyapa peserta didik dengan hangat.\n2. Berdoa bersama dan membaca ikrar / ayat suci Al-Qur'an.\n3. Memeriksa kehadiran dan kesiapan belajar (Apersepsi & Ice Breaking).\n4. Menyampaikan tujuan pembelajaran dan motivasi pentingnya materi."))),
    ],
    [
        'key' => 'telaah',
        'label' => 'Telaah',
        'waktu_name' => 'telaah_waktu',
        'waktu_val' => old('telaah_waktu', $konten['telaah_waktu'] ?? '20 Menit'),
        'keg_name' => 'telaah_kegiatan',
        'keg_val' => old('telaah_kegiatan', $konten['telaah_kegiatan'] ?? 'Peserta didik mengamati gambar / tayangan video pembelajaran mengenai materi yang disajikan oleh guru secara teliti dan terarah.'),
    ],
    [
        'key' => 'eksplorasi',
        'label' => 'Eksplorasi',
        'waktu_name' => 'eksplorasi_waktu',
        'waktu_val' => old('eksplorasi_waktu', $konten['eksplorasi_waktu'] ?? '20 Menit'),
        'keg_name' => 'eksplorasi_kegiatan',
        'keg_val' => old('eksplorasi_kegiatan', $konten['eksplorasi_kegiatan'] ?? 'Peserta didik dibagi menjadi kelompok kecil untuk melakukan penyelidikan langsung, membaca sumber bahan ajar, dan mengumpulkan informasi terkait topik materi.'),
    ],
    [
        'key' => 'rumuskan',
        'label' => 'Rumuskan',
        'waktu_name' => 'rumuskan_waktu',
        'waktu_val' => old('rumuskan_waktu', $konten['rumuskan_waktu'] ?? '20 Menit'),
        'keg_name' => 'rumuskan_kegiatan',
        'keg_val' => old('rumuskan_kegiatan', $konten['rumuskan_kegiatan'] ?? 'Peserta didik mendiskusikan hasil temuan dalam kelompok dan merumuskan jawaban serta kesimpulan pada Lembar Kerja Peserta Didik (LKPD).'),
    ],
    [
        'key' => 'presentasikan',
        'label' => 'Presentasikan',
        'waktu_name' => 'presentasikan_waktu',
        'waktu_val' => old('presentasikan_waktu', $konten['presentasikan_waktu'] ?? '20 Menit'),
        'keg_name' => 'presentasikan_kegiatan',
        'keg_val' => old('presentasikan_kegiatan', $konten['presentasikan_kegiatan'] ?? 'Setiap perwakilan kelompok mempresentasikan hasil diskusi di depan kelas, kelompok lain menyimak dan memberikan apresiasi atau tanggapan santun.'),
    ],
    [
        'key' => 'aplikasikan',
        'label' => 'Aplikasikan',
        'waktu_name' => 'aplikasikan_waktu',
        'waktu_val' => old('aplikasikan_waktu', $konten['aplikasikan_waktu'] ?? '10 Menit'),
        'keg_name' => 'aplikasikan_kegiatan',
        'keg_val' => old('aplikasikan_kegiatan', $konten['aplikasikan_kegiatan'] ?? 'Peserta didik mengerjakan soal latihan mandiri untuk memperkuat pemahaman terhadap konsep yang telah dipelajari.'),
    ],
    [
        'key' => 'kaitkan',
        'label' => 'Kaitkan dan Simpulkan',
        'waktu_name' => 'kaitkan_waktu',
        'waktu_val' => old('kaitkan_waktu', $konten['kaitkan_waktu'] ?? '2 Menit'),
        'keg_name' => 'kaitkan_kegiatan',
        'keg_val' => old('kaitkan_kegiatan', $konten['kaitkan_kegiatan'] ?? 'Guru bersama peserta didik menarik benang merah dan menyimpulkan poin-poin utama materi pembelajaran hari ini.'),
    ],
    [
        'key' => 'duniawi',
        'label' => 'Duniawi',
        'waktu_name' => 'duniawi_waktu',
        'waktu_val' => old('duniawi_waktu', $konten['duniawi_waktu'] ?? '2 Menit'),
        'keg_name' => 'duniawi_kegiatan',
        'keg_val' => old('duniawi_kegiatan', $konten['duniawi_kegiatan'] ?? 'Membiasakan diri merawat makhluk hidup di sekitar dan memanfaatkan ilmu untuk kebaikan sesama.'),
    ],
    [
        'key' => 'ukhrowi',
        'label' => 'Ukhrowi',
        'waktu_name' => 'ukhrowi_waktu',
        'waktu_val' => old('ukhrowi_waktu', $konten['ukhrowi_waktu'] ?? '3 Menit'),
        'keg_name' => 'ukhrowi_kegiatan',
        'keg_val' => old('ukhrowi_kegiatan', $konten['ukhrowi_kegiatan'] ?? 'Merenungi kebesaran Allah SWT yang menciptakan alam semesta dengan penuh hikmah dan keteraturan (Tadabbur Ayat Kauniyah).'),
    ],
];
$isClosureHidden = isset($hiddenMap['closure']);
?>
<!-- VIII. PELAKSANAAN PEMBELAJARAN PENDEKATAN TERPADU (JSIT) -->
<div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4" id="rppTerpaduSection">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-primary-600"></span> VIII. Pelaksanaan Pembelajaran Pendekatan TERPADU (JSIT)
            </h2>
            <p class="text-[11px] text-slate-500 mt-0.5">
                Klik tombol <strong>&times;</strong> pada tahap yang tidak digunakan di RPP ini — tahap yang dihapus tidak akan tampil di detail maupun cetak dokumen.
            </p>
        </div>
    </div>

    <!-- Bar Kembalikan Tahap yang Dihapus -->
    <div id="terpaduRestoreBar" class="<?= empty($hiddenSteps) ? 'hidden' : '' ?> p-3 rounded-2xl bg-amber-50/70 border border-amber-200/80 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold text-amber-900">Tahap tidak digunakan (klik untuk tampilkan kembali):</span>
            <button type="button" onclick="terpaduRestoreAll()" class="text-[11px] font-bold text-primary-700 hover:underline">
                Tampilkan Semua
            </button>
        </div>
        <div id="terpaduRestorePills" class="flex flex-wrap gap-1.5"></div>
    </div>

    <!-- Hidden inputs untuk menyimpan tahap yang dinonaktifkan -->
    <div id="terpaduHiddenInputs">
        <?php foreach ($hiddenSteps as $hk): ?>
            <input type="hidden" name="terpadu_hidden_steps[]" value="<?= e($hk) ?>">
        <?php endforeach; ?>
    </div>

    <div class="space-y-4" id="terpaduStepsContainer">
        <?php
        $visibleNo = 0;
        foreach ($terpaduStepsConfig as $st):
            $isHidden = isset($hiddenMap[$st['key']]);
            if (!$isHidden) { $visibleNo++; }
        ?>
            <div class="terpadu-step-card p-4 rounded-2xl border border-slate-200 bg-slate-50/40 space-y-2 <?= $isHidden ? 'hidden' : '' ?>"
                 data-step-key="<?= e($st['key']) ?>"
                 data-step-label="<?= e($st['label']) ?>">
                <div class="flex items-center justify-between gap-2">
                    <label class="text-xs font-bold text-slate-800 uppercase">
                        <span class="terpadu-step-num"><?= $visibleNo ?></span>. <?= e($st['label']) ?>
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" name="<?= e($st['waktu_name']) ?>" value="<?= $st['waktu_val'] ?>" class="w-24 px-2 py-1 rounded-lg border border-slate-200 text-xs text-center bg-white font-semibold">
                        <button type="button" onclick="terpaduHideStep('<?= e($st['key']) ?>')" title="Hapus / Sembunyikan tahap <?= e($st['label']) ?>" class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-slate-400 hover:text-rose-600 font-bold text-base flex items-center justify-center transition-colors">&times;</button>
                    </div>
                </div>
                <textarea name="<?= e($st['keg_name']) ?>" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"><?= $st['keg_val'] ?></textarea>
            </div>
        <?php endforeach; ?>

        <!-- 10. Closure / Penutup -->
        <?php if (!$isClosureHidden) { $visibleNo++; } ?>
        <div class="terpadu-step-card p-4 rounded-2xl border border-slate-200 bg-slate-50/40 space-y-3 <?= $isClosureHidden ? 'hidden' : '' ?>"
             data-step-key="closure"
             data-step-label="Closure / Penutup">
            <div class="flex items-center justify-between gap-2">
                <div class="font-bold text-xs text-slate-800 uppercase">
                    <span class="terpadu-step-num"><?= $visibleNo ?></span>. Closure / Penutup
                </div>
                <button type="button" onclick="terpaduHideStep('closure')" title="Hapus / Sembunyikan tahap Closure / Penutup" class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-slate-400 hover:text-rose-600 font-bold text-base flex items-center justify-center transition-colors">&times;</button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <label class="text-[11px] font-semibold text-slate-700">Refleksi</label>
                        <input type="text" name="refleksi_waktu" value="<?= old('refleksi_waktu', $konten['refleksi_waktu'] ?? '2 Menit') ?>" class="w-20 px-2 py-0.5 rounded border border-slate-200 text-[11px] text-center bg-white font-semibold">
                    </div>
                    <textarea name="refleksi_kegiatan" rows="2" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"><?= old('refleksi_kegiatan', $konten['refleksi_kegiatan'] ?? 'Peserta didik menyampaikan perasaan dan hal menarik yang dipelajari hari ini.') ?></textarea>
                </div>
                <div class="space-y-1">
                    <div class="flex items-center justify-between">
                        <label class="text-[11px] font-semibold text-slate-700">Kegiatan Penutup</label>
                        <input type="text" name="penutup_waktu" value="<?= old('penutup_waktu', $konten['penutup_waktu'] ?? '2 Menit') ?>" class="w-20 px-2 py-0.5 rounded border border-slate-200 text-[11px] text-center bg-white font-semibold">
                    </div>
                    <textarea name="penutup_kegiatan" rows="2" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-1 focus:ring-primary-500"><?= old('penutup_kegiatan', $konten['penutup_kegiatan'] ?? ($konten['kegiatan_penutup'] ?? 'Membaca doa penutup majelis (Kafaratul Majlis), motivasi, dan salam penutup.')) ?></textarea>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const hiddenSet = new Set(<?= json_encode(array_values($hiddenSteps)) ?>);

    function syncTerpaduUI() {
        const container = document.getElementById('terpaduStepsContainer');
        const restoreBar = document.getElementById('terpaduRestoreBar');
        const restorePills = document.getElementById('terpaduRestorePills');
        const hiddenInputs = document.getElementById('terpaduHiddenInputs');
        if (!container || !restoreBar || !restorePills || !hiddenInputs) return;

        let num = 0;
        const hiddenMeta = [];
        container.querySelectorAll('.terpadu-step-card').forEach(card => {
            const key = card.dataset.stepKey;
            const label = card.dataset.stepLabel || key;
            if (hiddenSet.has(key)) {
                card.classList.add('hidden');
                hiddenMeta.push({ key, label });
            } else {
                card.classList.remove('hidden');
                num++;
                const numEl = card.querySelector('.terpadu-step-num');
                if (numEl) numEl.textContent = num;
            }
        });

        hiddenInputs.innerHTML = '';
        restorePills.innerHTML = '';

        hiddenMeta.forEach(item => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'terpadu_hidden_steps[]';
            inp.value = item.key;
            hiddenInputs.appendChild(inp);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-white hover:bg-primary-50 border border-amber-300 hover:border-primary-400 text-[11px] font-bold text-slate-700 hover:text-primary-700 transition-colors shadow-2xs';
            btn.textContent = '+ ' + item.label;
            btn.onclick = function () { window.terpaduRestoreStep(item.key); };
            restorePills.appendChild(btn);
        });

        if (hiddenMeta.length > 0) {
            restoreBar.classList.remove('hidden');
        } else {
            restoreBar.classList.add('hidden');
        }
    }

    window.terpaduHideStep = function (key) {
        hiddenSet.add(key);
        syncTerpaduUI();
    };

    window.terpaduRestoreStep = function (key) {
        hiddenSet.delete(key);
        syncTerpaduUI();
    };

    window.terpaduRestoreAll = function () {
        hiddenSet.clear();
        syncTerpaduUI();
    };

    syncTerpaduUI();
})();
</script>
