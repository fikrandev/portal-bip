<?php
/**
 * Halaman Kelola Bank Soal CBT (Pilihan Ganda & Esai)
 */
$ujianId = (int)$ujian['id'];
?>

<div class="space-y-5">
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-indigo-100 text-indigo-800">📚 Bank Soal CBT</span>
            <h1 class="text-lg font-extrabold text-slate-900 mt-1"><?= e($ujian['judul']) ?></h1>
            <p class="text-xs text-slate-500">Grup: <?= e($ujian['nama_grup']) ?> • Total Soal: <strong><?= count($soalList) ?></strong> • Token: <strong class="font-mono text-amber-800"><?= e($ujian['token_ujian']) ?></strong></p>
        </div>
        <a href="<?= url('kelola-ujian?tab=ujian') ?>" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">← Kembali ke Daftar Ujian</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Form Tambah Soal -->
        <div class="lg:col-span-5 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs h-fit">
            <h3 class="text-sm font-extrabold text-slate-900 mb-3">+ Tambah Soal Baru</h3>
            <form method="POST" action="<?= url('kelola-ujian/soal/store') ?>" class="space-y-3">
                <?= CSRF::field() ?>
                <input type="hidden" name="ujian_id" value="<?= $ujianId ?>">

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Tipe Soal</label>
                        <select name="tipe" id="soal_tipe" onchange="document.getElementById('soal-pg-box').classList.toggle('hidden', this.value !== 'pg')" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                            <option value="pg">Pilihan Ganda (Auto-Nilai)</option>
                            <option value="esai">Esai / Uraian</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Bobot Poin</label>
                        <input type="number" step="0.5" min="0.5" name="bobot" value="1" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pertanyaan <span class="text-rose-500">*</span></label>
                    <textarea name="pertanyaan" rows="3" required placeholder="Tulis pertanyaan soal di sini..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs"></textarea>
                </div>

                <div id="soal-pg-box" class="space-y-2">
                    <div class="grid grid-cols-1 gap-2">
                        <input type="text" name="opsi_a" placeholder="Pilihan A" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs">
                        <input type="text" name="opsi_b" placeholder="Pilihan B" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs">
                        <input type="text" name="opsi_c" placeholder="Pilihan C" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs">
                        <input type="text" name="opsi_d" placeholder="Pilihan D" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs">
                        <input type="text" name="opsi_e" placeholder="Pilihan E (Opsional)" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-emerald-700 mb-1">Kunci Jawaban Benar</label>
                        <select name="kunci_jawaban" class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50 text-xs font-extrabold text-emerald-900">
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer">
                    💾 Simpan Soal
                </button>
            </form>
        </div>

        <!-- Daftar Soal -->
        <div class="lg:col-span-7 space-y-3">
            <?php if (empty($soalList)): ?>
                <div class="bg-white rounded-2xl p-10 text-center border border-dashed border-slate-300 text-xs text-slate-500">
                    Belum ada soal pada ujian ini. Tambahkan soal di formulir sebelah kiri.
                </div>
            <?php else: ?>
                <?php foreach ($soalList as $i => $s): ?>
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white text-xs font-black flex items-center justify-center"><?= $i + 1 ?></span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-slate-100 text-slate-700 uppercase"><?= e($s['tipe']) ?> • Bobot <?= (float)$s['bobot'] ?></span>
                                <?php if ($s['tipe'] === 'pg'): ?>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800">Kunci: <?= e($s['kunci_jawaban']) ?></span>
                                <?php endif; ?>
                            </div>
                            <form method="POST" action="<?= url('kelola-ujian/soal/delete') ?>" onsubmit="return confirm('Hapus soal ini?');">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="ujian_id" value="<?= $ujianId ?>">
                                <input type="hidden" name="soal_id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600 text-[10.5px] font-bold cursor-pointer">Hapus</button>
                            </form>
                        </div>
                        <p class="text-xs font-bold text-slate-900 whitespace-pre-line"><?= e($s['pertanyaan']) ?></p>
                        <?php if ($s['tipe'] === 'pg'): ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs pt-1">
                                <?php foreach (['A'=>'opsi_a','B'=>'opsi_b','C'=>'opsi_c','D'=>'opsi_d','E'=>'opsi_e'] as $k => $col): ?>
                                    <?php if (!empty($s[$col])): ?>
                                        <div class="px-2.5 py-1.5 rounded-lg border <?= strtoupper((string)$s['kunci_jawaban']) === $k ? 'bg-emerald-50 border-emerald-300 font-bold text-emerald-900' : 'bg-slate-50 border-slate-100 text-slate-700' ?>">
                                            <strong><?= $k ?>.</strong> <?= e($s[$col]) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
