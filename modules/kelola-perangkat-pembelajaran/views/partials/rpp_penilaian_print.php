<?php
/**
 * Partial Cetak Tabel Penilaian Terpadu (AfL, AaL, AoL)
 * Melewati kolom AfL/AaL/AoL dan/atau baris ranah yang dinonaktifkan oleh guru.
 * Mengharapkan variabel $konten (array).
 */
$hiddenColsMap = array_flip(PerangkatModel::normalizePenilaianHiddenCols($konten['penilaian_hidden_cols'] ?? []));
$hiddenRowsMap = array_flip(PerangkatModel::normalizePenilaianHiddenRows($konten['penilaian_hidden_rows'] ?? []));

$allCols = [
    ['key' => 'afl', 'label' => 'AfL'],
    ['key' => 'aal', 'label' => 'AaL'],
    ['key' => 'aol', 'label' => 'AoL'],
];
$visibleCols = array_values(array_filter($allCols, function ($c) use ($hiddenColsMap) {
    return !isset($hiddenColsMap[$c['key']]);
}));

$allRows = [
    [
        'key'   => 'sikap',
        'label' => 'Attitude / Sikap',
        'tp'    => $konten['penilaian_sikap_tp'] ?? 'Berakhlak mulia & mandiri',
        'afl'   => $konten['penilaian_sikap_afl'] ?? ($konten['asesmen_formatif'] ?? 'Observasi'),
        'aal'   => $konten['penilaian_sikap_aal'] ?? 'Penilaian Diri',
        'aol'   => $konten['penilaian_sikap_aol'] ?? 'Jurnal Catatan',
    ],
    [
        'key'   => 'skill',
        'label' => 'Skill / Keterampilan',
        'tp'    => $konten['penilaian_skill_tp'] ?? 'Mengomunikasikan hasil kerja',
        'afl'   => $konten['penilaian_skill_afl'] ?? 'Unjuk Kerja',
        'aal'   => $konten['penilaian_skill_aal'] ?? 'Checklist Tugas',
        'aol'   => $konten['penilaian_skill_aol'] ?? 'Rubrik LKPD',
    ],
    [
        'key'   => 'knowledge',
        'label' => 'Knowledge / Pengetahuan',
        'tp'    => $konten['penilaian_knowledge_tp'] ?? 'Memahami konsep materi',
        'afl'   => $konten['penilaian_knowledge_afl'] ?? 'Tanya Jawab',
        'aal'   => $konten['penilaian_knowledge_aal'] ?? 'Kuis Mandiri',
        'aol'   => $konten['penilaian_knowledge_aol'] ?? ($konten['asesmen_sumatif'] ?? 'Tes Tertulis'),
    ],
];
$visibleRows = array_values(array_filter($allRows, function ($r) use ($hiddenRowsMap) {
    return !isset($hiddenRowsMap[$r['key']]);
}));

if (!empty($visibleRows)):
    $colCount = 2 + count($visibleCols);
    $ranahWidth = 18;
    $tpWidth = empty($visibleCols) ? 82 : (count($visibleCols) === 1 ? 42 : (count($visibleCols) === 2 ? 32 : 26));
    $eachColWidth = count($visibleCols) > 0 ? floor((100 - $ranahWidth - $tpWidth) / count($visibleCols)) : 0;
?>
<table class="bordered">
    <tr>
        <td colspan="<?= $colCount ?>" class="bg-yellow-header">Penilaian Terpadu</td>
    </tr>
    <tr class="bg-yellow text-center" style="font-size: 10pt;">
        <th style="width: <?= $ranahWidth ?>%; padding: 4px;">Ranah</th>
        <th style="width: <?= $tpWidth ?>%; padding: 4px;">Tujuan Pembelajaran</th>
        <?php foreach ($visibleCols as $vc): ?>
            <th style="width: <?= $eachColWidth ?>%; padding: 4px;"><?= e($vc['label']) ?></th>
        <?php endforeach; ?>
    </tr>
    <?php foreach ($visibleRows as $vr): ?>
        <tr>
            <td class="table-cell-pad text-bold"><?= e($vr['label']) ?></td>
            <td class="table-cell-pad"><?= e($vr['tp']) ?></td>
            <?php foreach ($visibleCols as $vc): ?>
                <td class="table-cell-pad"><?= e($vr[$vc['key']]) ?></td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
