<?php
/**
 * Partial Form IX. Penilaian Terpadu (AfL, AaL, AoL)
 * Kolom AfL, AaL, AoL serta baris ranah (Sikap, Keterampilan, Pengetahuan)
 * dapat di-X (disembunyikan dari RPP) dan dikembalikan kapan saja dengan 1 klik.
 *
 * Menggunakan variabel $konten (array) dari create.php / edit.php
 */
$konten = $konten ?? [];

$rawHiddenCols = isset($_SESSION['old_input']['penilaian_hidden_cols']) && is_array($_SESSION['old_input']['penilaian_hidden_cols'])
    ? $_SESSION['old_input']['penilaian_hidden_cols']
    : ($konten['penilaian_hidden_cols'] ?? []);
$hiddenCols = PerangkatModel::normalizePenilaianHiddenCols($rawHiddenCols);
$hiddenColMap = array_flip($hiddenCols);

$rawHiddenRows = isset($_SESSION['old_input']['penilaian_hidden_rows']) && is_array($_SESSION['old_input']['penilaian_hidden_rows'])
    ? $_SESSION['old_input']['penilaian_hidden_rows']
    : ($konten['penilaian_hidden_rows'] ?? []);
$hiddenRows = PerangkatModel::normalizePenilaianHiddenRows($rawHiddenRows);
$hiddenRowMap = array_flip($hiddenRows);

$penilaianCols = [
    ['key' => 'afl', 'label' => 'Assessment for Learning (AfL)', 'short' => 'AfL'],
    ['key' => 'aal', 'label' => 'Assessment as Learning (AaL)',  'short' => 'AaL'],
    ['key' => 'aol', 'label' => 'Assessment of Learning (AoL)',  'short' => 'AoL'],
];

$penilaianRows = [
    [
        'key' => 'sikap',
        'label' => 'Sikap / Attitude',
        'cell_cls' => 'font-bold text-amber-900 bg-amber-50/40',
        'tp_name' => 'penilaian_sikap_tp',
        'tp_val' => old('penilaian_sikap_tp', $konten['penilaian_sikap_tp'] ?? 'Berakhlak mulia & mandiri'),
        'afl_name' => 'penilaian_sikap_afl',
        'afl_val' => old('penilaian_sikap_afl', $konten['penilaian_sikap_afl'] ?? ($konten['asesmen_formatif'] ?? 'Observasi selama diskusi')),
        'aal_name' => 'penilaian_sikap_aal',
        'aal_val' => old('penilaian_sikap_aal', $konten['penilaian_sikap_aal'] ?? 'Penilaian diri / teman sejawat'),
        'aol_name' => 'penilaian_sikap_aol',
        'aol_val' => old('penilaian_sikap_aol', $konten['penilaian_sikap_aol'] ?? 'Jurnal catatan guru'),
    ],
    [
        'key' => 'skill',
        'label' => 'Keterampilan / Skill',
        'cell_cls' => 'font-bold text-primary-900 bg-primary-50/40',
        'tp_name' => 'penilaian_skill_tp',
        'tp_val' => old('penilaian_skill_tp', $konten['penilaian_skill_tp'] ?? 'Mengomunikasikan hasil karya'),
        'afl_name' => 'penilaian_skill_afl',
        'afl_val' => old('penilaian_skill_afl', $konten['penilaian_skill_afl'] ?? 'Unjuk kerja saat presentasi'),
        'aal_name' => 'penilaian_skill_aal',
        'aal_val' => old('penilaian_skill_aal', $konten['penilaian_skill_aal'] ?? 'Checklist kriteria tugas'),
        'aol_name' => 'penilaian_skill_aol',
        'aol_val' => old('penilaian_skill_aol', $konten['penilaian_skill_aol'] ?? 'Rubrik penilaian LKPD'),
    ],
    [
        'key' => 'knowledge',
        'label' => 'Pengetahuan / Knowledge',
        'cell_cls' => 'font-bold text-primary-900 bg-primary-50/40',
        'tp_name' => 'penilaian_knowledge_tp',
        'tp_val' => old('penilaian_knowledge_tp', $konten['penilaian_knowledge_tp'] ?? 'Memahami materi pokok'),
        'afl_name' => 'penilaian_knowledge_afl',
        'afl_val' => old('penilaian_knowledge_afl', $konten['penilaian_knowledge_afl'] ?? 'Tanya jawab interaktif'),
        'aal_name' => 'penilaian_knowledge_aal',
        'aal_val' => old('penilaian_knowledge_aal', $konten['penilaian_knowledge_aal'] ?? 'Kuis latihan mandiri'),
        'aol_name' => 'penilaian_knowledge_aol',
        'aol_val' => old('penilaian_knowledge_aol', $konten['penilaian_knowledge_aol'] ?? ($konten['asesmen_sumatif'] ?? 'Tes formatif / sumatif')),
    ],
];
?>
<!-- IX. PENILAIAN TERPADU -->
<div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4" id="rppPenilaianSection">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-primary-600"></span> IX. Penilaian Terpadu (AfL, AaL, AoL)
            </h2>
            <p class="text-[11px] text-slate-500 mt-0.5">
                Klik tombol <strong>&times;</strong> pada kolom <strong>AfL / AaL / AoL</strong> atau baris ranah yang tidak digunakan — bagian yang dihapus tidak akan tampil di detail maupun cetak dokumen.
            </p>
        </div>
    </div>

    <!-- Bar Kembalikan Kolom / Baris yang Dihapus -->
    <div id="penilaianRestoreBar" class="<?= (empty($hiddenCols) && empty($hiddenRows)) ? 'hidden' : '' ?> p-3 rounded-2xl bg-amber-50/70 border border-amber-200/80 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold text-amber-900">Bagian penilaian tidak digunakan (klik untuk tampilkan kembali):</span>
            <button type="button" onclick="penilaianRestoreAll()" class="text-[11px] font-bold text-primary-700 hover:underline">
                Tampilkan Semua
            </button>
        </div>
        <div id="penilaianRestorePills" class="flex flex-wrap gap-1.5"></div>
    </div>

    <!-- Hidden inputs untuk menyimpan kolom & baris yang dinonaktifkan -->
    <div id="penilaianHiddenInputs">
        <?php foreach ($hiddenCols as $hc): ?>
            <input type="hidden" name="penilaian_hidden_cols[]" value="<?= e($hc) ?>">
        <?php endforeach; ?>
        <?php foreach ($hiddenRows as $hr): ?>
            <input type="hidden" name="penilaian_hidden_rows[]" value="<?= e($hr) ?>">
        <?php endforeach; ?>
    </div>

    <div class="overflow-x-auto" id="penilaianTableWrap">
        <table class="w-full text-xs text-left border-collapse">
            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                <tr>
                    <th class="py-2.5 px-3 w-36">Ranah</th>
                    <th class="py-2.5 px-3">Tujuan Pembelajaran</th>
                    <?php foreach ($penilaianCols as $col):
                        $isColHidden = isset($hiddenColMap[$col['key']]);
                    ?>
                        <th class="py-2.5 px-3 penilaian-col-cell <?= $isColHidden ? 'hidden' : '' ?>"
                            data-penilaian-col="<?= e($col['key']) ?>"
                            data-penilaian-col-label="<?= e($col['label']) ?>">
                            <div class="flex items-center justify-between gap-1.5">
                                <span><?= e($col['label']) ?></span>
                                <button type="button"
                                        onclick="penilaianHideCol('<?= e($col['key']) ?>')"
                                        title="Hapus / Sembunyikan kolom <?= e($col['label']) ?>"
                                        class="w-6 h-6 shrink-0 rounded-md border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-slate-400 hover:text-rose-600 font-bold text-sm flex items-center justify-center transition-colors">&times;</button>
                            </div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($penilaianRows as $row):
                    $isRowHidden = isset($hiddenRowMap[$row['key']]);
                ?>
                    <tr class="penilaian-row-item <?= $isRowHidden ? 'hidden' : '' ?>"
                        data-penilaian-row="<?= e($row['key']) ?>"
                        data-penilaian-row-label="<?= e($row['label']) ?>">
                        <td class="py-2.5 px-3 <?= $row['cell_cls'] ?>">
                            <div class="flex items-center justify-between gap-1.5">
                                <span><?= e($row['label']) ?></span>
                                <button type="button"
                                        onclick="penilaianHideRow('<?= e($row['key']) ?>')"
                                        title="Hapus / Sembunyikan baris <?= e($row['label']) ?>"
                                        class="w-5 h-5 shrink-0 rounded border border-slate-200/80 bg-white/80 hover:bg-rose-50 hover:border-rose-300 text-slate-400 hover:text-rose-600 font-bold text-xs flex items-center justify-center transition-colors">&times;</button>
                            </div>
                        </td>
                        <td class="py-2.5 px-3">
                            <input type="text" name="<?= e($row['tp_name']) ?>" value="<?= $row['tp_val'] ?>" class="w-full px-2 py-1 rounded border border-slate-200 text-xs">
                        </td>
                        <td class="py-2.5 px-3 penilaian-col-cell <?= isset($hiddenColMap['afl']) ? 'hidden' : '' ?>" data-penilaian-col="afl">
                            <input type="text" name="<?= e($row['afl_name']) ?>" value="<?= $row['afl_val'] ?>" class="w-full px-2 py-1 rounded border border-slate-200 text-xs">
                        </td>
                        <td class="py-2.5 px-3 penilaian-col-cell <?= isset($hiddenColMap['aal']) ? 'hidden' : '' ?>" data-penilaian-col="aal">
                            <input type="text" name="<?= e($row['aal_name']) ?>" value="<?= $row['aal_val'] ?>" class="w-full px-2 py-1 rounded border border-slate-200 text-xs">
                        </td>
                        <td class="py-2.5 px-3 penilaian-col-cell <?= isset($hiddenColMap['aol']) ? 'hidden' : '' ?>" data-penilaian-col="aol">
                            <input type="text" name="<?= e($row['aol_name']) ?>" value="<?= $row['aol_val'] ?>" class="w-full px-2 py-1 rounded border border-slate-200 text-xs">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const hiddenColSet = new Set(<?= json_encode(array_values($hiddenCols)) ?>);
    const hiddenRowSet = new Set(<?= json_encode(array_values($hiddenRows)) ?>);

    const colLabels = {
        afl: 'Kolom AfL (Assessment for Learning)',
        aal: 'Kolom AaL (Assessment as Learning)',
        aol: 'Kolom AoL (Assessment of Learning)'
    };
    const rowLabels = {
        sikap: 'Ranah Sikap / Attitude',
        skill: 'Ranah Keterampilan / Skill',
        knowledge: 'Ranah Pengetahuan / Knowledge'
    };

    function syncPenilaianUI() {
        const section = document.getElementById('rppPenilaianSection');
        const restoreBar = document.getElementById('penilaianRestoreBar');
        const restorePills = document.getElementById('penilaianRestorePills');
        const hiddenInputs = document.getElementById('penilaianHiddenInputs');
        const tableWrap = document.getElementById('penilaianTableWrap');
        if (!section || !restoreBar || !restorePills || !hiddenInputs) return;

        // Toggle columns
        section.querySelectorAll('.penilaian-col-cell').forEach(cell => {
            const key = cell.dataset.penilaianCol;
            if (hiddenColSet.has(key)) {
                cell.classList.add('hidden');
            } else {
                cell.classList.remove('hidden');
            }
        });

        // Toggle rows
        let visibleRowCount = 0;
        section.querySelectorAll('.penilaian-row-item').forEach(tr => {
            const key = tr.dataset.penilaianRow;
            if (hiddenRowSet.has(key)) {
                tr.classList.add('hidden');
            } else {
                tr.classList.remove('hidden');
                visibleRowCount++;
            }
        });

        if (tableWrap) {
            if (visibleRowCount === 0) {
                tableWrap.classList.add('hidden');
            } else {
                tableWrap.classList.remove('hidden');
            }
        }

        // Rebuild hidden inputs & restore pills
        hiddenInputs.innerHTML = '';
        restorePills.innerHTML = '';

        ['afl', 'aal', 'aol'].forEach(key => {
            if (!hiddenColSet.has(key)) return;
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'penilaian_hidden_cols[]';
            inp.value = key;
            hiddenInputs.appendChild(inp);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-white hover:bg-primary-50 border border-amber-300 hover:border-primary-400 text-[11px] font-bold text-slate-700 hover:text-primary-700 transition-colors';
            btn.textContent = '+ ' + (colLabels[key] || key.toUpperCase());
            btn.onclick = function () { window.penilaianRestoreCol(key); };
            restorePills.appendChild(btn);
        });

        ['sikap', 'skill', 'knowledge'].forEach(key => {
            if (!hiddenRowSet.has(key)) return;
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'penilaian_hidden_rows[]';
            inp.value = key;
            hiddenInputs.appendChild(inp);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-white hover:bg-primary-50 border border-amber-300 hover:border-primary-400 text-[11px] font-bold text-slate-700 hover:text-primary-700 transition-colors';
            btn.textContent = '+ ' + (rowLabels[key] || key);
            btn.onclick = function () { window.penilaianRestoreRow(key); };
            restorePills.appendChild(btn);
        });

        if (hiddenColSet.size > 0 || hiddenRowSet.size > 0) {
            restoreBar.classList.remove('hidden');
        } else {
            restoreBar.classList.add('hidden');
        }
    }

    window.penilaianHideCol = function (key) {
        hiddenColSet.add(key);
        syncPenilaianUI();
    };
    window.penilaianRestoreCol = function (key) {
        hiddenColSet.delete(key);
        syncPenilaianUI();
    };
    window.penilaianHideRow = function (key) {
        hiddenRowSet.add(key);
        syncPenilaianUI();
    };
    window.penilaianRestoreRow = function (key) {
        hiddenRowSet.delete(key);
        syncPenilaianUI();
    };
    window.penilaianRestoreAll = function () {
        hiddenColSet.clear();
        hiddenRowSet.clear();
        syncPenilaianUI();
    };

    syncPenilaianUI();
})();
</script>
