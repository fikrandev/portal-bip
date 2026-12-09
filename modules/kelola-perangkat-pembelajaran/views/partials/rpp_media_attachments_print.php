<?php
/**
 * Partial Cetak Lampiran Media Digital RPP (YouTube, Gambar, Tautan Lainnya)
 * Digunakan di views/rpp/cetak.php dan views/rpp/cetak_semua.php
 * Mengharapkan variabel $konten (array).
 */
$mediaYoutube = isset($konten['media_youtube']) && is_array($konten['media_youtube']) ? $konten['media_youtube'] : [];
$mediaImages  = isset($konten['media_images']) && is_array($konten['media_images']) ? $konten['media_images'] : [];
$mediaLinks   = isset($konten['media_links']) && is_array($konten['media_links']) ? $konten['media_links'] : [];

if (!empty($mediaYoutube) || !empty($mediaImages) || !empty($mediaLinks)):
?>
<table class="bordered" style="page-break-inside: avoid;">
    <tr>
        <td colspan="2" class="bg-yellow-header">Lampiran Media Digital &amp; Sumber Belajar</td>
    </tr>
    <?php if (!empty($mediaYoutube)): ?>
        <tr>
            <td class="table-cell-pad text-bold" style="width: 24%;">Video YouTube</td>
            <td class="table-cell-pad">
                <ul style="margin: 0; padding-left: 16px;">
                    <?php foreach ($mediaYoutube as $yt):
                        $ytUrl = (string)($yt['url'] ?? '');
                        if ($ytUrl === '') continue;
                        $ytJudul = trim((string)($yt['judul'] ?? ''));
                    ?>
                        <li style="margin-bottom: 3px;">
                            <?php if ($ytJudul !== ''): ?><strong><?= e($ytJudul) ?></strong>: <?php endif; ?>
                            <a href="<?= e($ytUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #1d4ed8; word-break: break-all;"><?= e($ytUrl) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($mediaLinks)): ?>
        <tr>
            <td class="table-cell-pad text-bold" style="width: 24%;">Tautan / Link Lainnya</td>
            <td class="table-cell-pad">
                <ul style="margin: 0; padding-left: 16px;">
                    <?php foreach ($mediaLinks as $lnk):
                        $lnkUrl = (string)($lnk['url'] ?? '');
                        if ($lnkUrl === '') continue;
                        $lnkJudul = trim((string)($lnk['judul'] ?? ''));
                    ?>
                        <li style="margin-bottom: 3px;">
                            <?php if ($lnkJudul !== ''): ?><strong><?= e($lnkJudul) ?></strong>: <?php endif; ?>
                            <a href="<?= e($lnkUrl) ?>" target="_blank" rel="noopener noreferrer" style="color: #1d4ed8; word-break: break-all;"><?= e($lnkUrl) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </td>
        </tr>
    <?php endif; ?>

    <?php if (!empty($mediaImages)): ?>
        <tr>
            <td class="table-cell-pad text-bold" style="width: 24%;">Gambar Media</td>
            <td class="table-cell-pad">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-start;">
                    <?php foreach ($mediaImages as $img):
                        $imgPath = (string)($img['path'] ?? '');
                        if ($imgPath === '') continue;
                        $imgCaption = trim((string)($img['caption'] ?? ''));
                    ?>
                        <div style="border: 1px solid #cbd5e1; padding: 5px; max-width: 48%; text-align: center; page-break-inside: avoid;">
                            <img src="<?= url($imgPath) ?>" alt="<?= e($imgCaption ?: 'Gambar Media') ?>" style="max-width: 100%; max-height: 170px; object-fit: contain; display: block; margin: 0 auto;">
                            <?php if ($imgCaption !== ''): ?>
                                <div style="font-size: 9pt; margin-top: 4px; color: #1e293b;"><?= e($imgCaption) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </td>
        </tr>
    <?php endif; ?>
</table>
<?php endif; ?>
