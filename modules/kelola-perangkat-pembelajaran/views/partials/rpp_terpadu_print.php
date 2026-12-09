<?php
/**
 * Partial Cetak Tabel Pelaksanaan Pembelajaran Pendekatan TERPADU (JSIT)
 * Melewati tahap yang dinonaktifkan (terpadu_hidden_steps) dan menomori ulang secara berurutan.
 * Mengharapkan variabel $konten (array).
 */
$hiddenTerpadu = array_flip(PerangkatModel::normalizeTerpaduHiddenSteps($konten['terpadu_hidden_steps'] ?? []));
$terpaduPrintRows = [
    ['key' => 'opener',        'label' => 'Pembukaan (Opener)',    'waktu' => $konten['opener_waktu'] ?? '10 Menit',        'keg' => $konten['opener_kegiatan'] ?? ($konten['kegiatan_pendahuluan'] ?? '-')],
    ['key' => 'telaah',        'label' => 'Telaah',                'waktu' => $konten['telaah_waktu'] ?? '20 Menit',        'keg' => $konten['telaah_kegiatan'] ?? '-'],
    ['key' => 'eksplorasi',    'label' => 'Eksplorasi',            'waktu' => $konten['eksplorasi_waktu'] ?? '20 Menit',    'keg' => $konten['eksplorasi_kegiatan'] ?? '-'],
    ['key' => 'rumuskan',      'label' => 'Rumuskan',              'waktu' => $konten['rumuskan_waktu'] ?? '20 Menit',      'keg' => $konten['rumuskan_kegiatan'] ?? '-'],
    ['key' => 'presentasikan', 'label' => 'Presentasikan',         'waktu' => $konten['presentasikan_waktu'] ?? '20 Menit', 'keg' => $konten['presentasikan_kegiatan'] ?? '-'],
    ['key' => 'aplikasikan',   'label' => 'Aplikasikan',           'waktu' => $konten['aplikasikan_waktu'] ?? '10 Menit',   'keg' => $konten['aplikasikan_kegiatan'] ?? '-'],
    ['key' => 'kaitkan',       'label' => 'Kaitkan dan Simpulkan', 'waktu' => $konten['kaitkan_waktu'] ?? '2 Menit',        'keg' => $konten['kaitkan_kegiatan'] ?? '-'],
    ['key' => 'duniawi',       'label' => 'Duniawi',               'waktu' => $konten['duniawi_waktu'] ?? '2 Menit',        'keg' => $konten['duniawi_kegiatan'] ?? '-'],
    ['key' => 'ukhrowi',       'label' => 'Ukhrowi',               'waktu' => $konten['ukhrowi_waktu'] ?? '3 Menit',        'keg' => $konten['ukhrowi_kegiatan'] ?? '-'],
];
$visibleRows = array_values(array_filter($terpaduPrintRows, function ($r) use ($hiddenTerpadu) {
    return !isset($hiddenTerpadu[$r['key']]);
}));
$showClosure = !isset($hiddenTerpadu['closure']);
if (!empty($visibleRows) || $showClosure):
?>
<table class="bordered">
    <tr>
        <td colspan="3" class="bg-yellow-header">Pelaksanaan Pembelajaran Pendekatan TERPADU</td>
    </tr>
    <tr class="bg-yellow text-center" style="font-size: 10pt;">
        <th style="width: 8%; padding: 4px;">No</th>
        <th style="width: 28%; padding: 4px;">Tahap / Kegiatan</th>
        <th style="width: 64%; padding: 4px;">Deskripsi Kegiatan</th>
    </tr>
    <?php $tpNo = 0; foreach ($visibleRows as $row): $tpNo++; ?>
        <tr>
            <td class="text-center"><?= $tpNo ?></td>
            <td class="table-cell-pad text-bold"><?= e($row['label']) ?><br><small style="font-weight:normal;"><?= e($row['waktu']) ?></small></td>
            <td class="table-cell-pad"><?= nl2br(e($row['keg'])) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($showClosure): $tpNo++; ?>
        <tr>
            <td class="text-center" rowspan="2"><?= $tpNo ?></td>
            <td class="table-cell-pad text-bold">Closure: Refleksi<br><small style="font-weight:normal;"><?= e($konten['refleksi_waktu'] ?? '2 Menit') ?></small></td>
            <td class="table-cell-pad"><?= nl2br(e($konten['refleksi_kegiatan'] ?? '-')) ?></td>
        </tr>
        <tr>
            <td class="table-cell-pad text-bold">Closure: Kegiatan Penutup<br><small style="font-weight:normal;"><?= e($konten['penutup_waktu'] ?? '2 Menit') ?></small></td>
            <td class="table-cell-pad"><?= nl2br(e($konten['penutup_kegiatan'] ?? ($konten['kegiatan_penutup'] ?? '-'))) ?></td>
        </tr>
    <?php endif; ?>
</table>
<?php endif; ?>
