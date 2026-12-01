<?php
/**
 * Tab Manajemen & Visual Designer Template Surat Keluar (Custom Logo, KOP, Header, TTD, Cap, Variabel)
 *
 * @var string     $scope
 * @var string     $baseRoute
 * @var array      $units
 * @var array      $jenisList
 * @var array      $kopList
 * @var array      $templateList
 * @var string     $tplAction
 * @var array|null $editingTemplate
 */

$isDesignerMode = ($tplAction === 'create' || $tplAction === 'edit' || $editingTemplate !== null);
$tpl = $editingTemplate ?: [
    'id'               => '',
    'unit_nama'        => '',
    'jenis_id'         => '',
    'target_source'    => 'none',
    'nama_template'    => '',
    'deskripsi'        => '',
    'default_perihal'  => '',
    'default_lampiran' => '-',
    'isi_template'     => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nDengan hormat, bersama surat ini kami sampaikan informasi mengenai **{{agenda}}** yang insyaAllah akan dilaksanakan pada:\n\nHari / Tanggal :: {{hari_tanggal}}\nWaktu :: {{waktu}}\nTempat :: {{tempat}}\n\nDemikian surat ini kami sampaikan, atas perhatian dan kerja samanya kami ucapkan terima kasih.\n\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
    'fields'           => [
        ['key' => 'agenda', 'label' => 'Nama Agenda / Keperluan', 'type' => 'text', 'placeholder' => 'Isi nama kegiatan', 'default_value' => '', 'options' => '', 'required' => true],
        ['key' => 'hari_tanggal', 'label' => 'Hari / Tanggal', 'type' => 'text', 'placeholder' => 'Senin, 15 Desember 2026', 'default_value' => '', 'options' => '', 'required' => true],
        ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'text', 'placeholder' => '08.00 WITA - Selesai', 'default_value' => '08.00 WITA – Selesai', 'options' => '', 'required' => false],
        ['key' => 'tempat', 'label' => 'Tempat', 'type' => 'text', 'placeholder' => 'Aula Sekolah', 'default_value' => '', 'options' => '', 'required' => false],
    ],
    'layout'           => PersuratanModel::defaultLayoutConfig(),
    'is_active'        => 1,
];

$defaultKopUnit = !empty($tpl['unit_nama']) ? $tpl['unit_nama'] : ($units[0] ?? 'Yayasan');
$kopPreviewMap = [];
foreach ($units as $u) {
    $kRow = $kopList[$u] ?? PersuratanModel::getKopByUnit($scope, $u);
    $kopPreviewMap[$u] = [
        'unit_nama'             => $u,
        'kode_unit'             => $kRow['kode_unit'] ?? strtoupper($u),
        'baris_1'               => $kRow['baris_1'] ?? '',
        'baris_2'               => $kRow['baris_2'] ?? '',
        'sub_judul'             => $kRow['sub_judul'] ?? '',
        'alamat'                => $kRow['alamat'] ?? '',
        'kontak'                => $kRow['kontak'] ?? '',
        'logo_kiri_url'         => !empty($kRow['logo_kiri']) ? url('public/' . ltrim($kRow['logo_kiri'], '/')) : (!empty($kRow['logo_kiri_setting_url']) ? $kRow['logo_kiri_setting_url'] : (defined('SYS_APP_LOGO') && SYS_APP_LOGO ? url(ltrim(SYS_APP_LOGO, '/')) : '')),
        'logo_kanan_url'        => !empty($kRow['logo_kanan']) ? url('public/' . ltrim($kRow['logo_kanan'], '/')) : '',
        'kop_gambar_url'        => !empty($kRow['kop_gambar']) ? url('public/' . ltrim($kRow['kop_gambar'], '/')) : '',
        'cap_gambar_url'        => !empty($kRow['cap_gambar']) ? url('public/' . ltrim($kRow['cap_gambar'], '/')) : '',
        'penandatangan_jabatan' => !empty($kRow['kepsek_jabatan']) ? $kRow['kepsek_jabatan'] : ($kRow['penandatangan_jabatan'] ?? ('Pimpinan ' . $u)),
        'penandatangan_nama'    => !empty($kRow['kepsek_nama']) ? $kRow['kepsek_nama'] : ($kRow['penandatangan_nama'] ?? 'Nama Pimpinan'),
        'penandatangan_niy'     => !empty($kRow['kepsek_nip']) ? $kRow['kepsek_nip'] : ($kRow['penandatangan_niy'] ?? ''),
    ];
}
?>

<?php if (!$isDesignerMode): ?>
    <!-- ══════════ DAFTAR TEMPLATE SURAT KELUAR ══════════ -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900">Template Khusus Surat Keluar</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Buat format surat keluar beserta kolom isian cepat (<code>{{variabel}}</code>), lalu custom sendiri posisi logo KOP, posisi TTD, stempel, dan ukuran kertas F4/A4.
            </p>
        </div>
        <a href="<?= url($baseRoute . '?tab=template&tpl_action=create') ?>"
           class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-sm shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>Buat Template Baru</span>
        </a>
    </div>

    <?php if (empty($templateList)): ?>
        <div class="bg-white rounded-2xl p-10 text-center border border-slate-200/80">
            <p class="text-sm text-slate-500">Belum ada template surat keluar. Klik <strong>Buat Template Baru</strong> untuk mendesain template pertama Anda.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <?php foreach ($templateList as $item):
                $ly = $item['layout'] ?? PersuratanModel::defaultLayoutConfig();
                $logoLabelMap = [
                    'kiri_kanan'  => 'Logo Kiri & Kanan',
                    'kiri'        => 'Logo Kiri',
                    'kanan'       => 'Logo Kanan',
                    'atas_tengah' => 'Logo Atas Tengah',
                    'banner'      => 'KOP Banner Penuh',
                    'none'        => 'Tanpa Logo',
                ];
                $ttdLabelMap = [
                    'kanan'     => 'TTD Kanan',
                    'kiri'      => 'TTD Kiri',
                    'tengah'    => 'TTD Tengah',
                    'dua_kolom' => 'TTD 2 Kolom',
                ];
            ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-col justify-between gap-4 hover:border-primary-300 transition-colors">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap gap-1.5">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-primary-50 text-primary-700 border border-primary-200">
                                    <?= e($ly['paper_size'] ?? 'F4') ?>
                                </span>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-700">
                                    <?= e($item['unit_nama'] ?: 'Semua Unit') ?>
                                </span>
                                <?php if (!empty($item['kode_surat'])): ?>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-mono font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                        <?= e($item['kode_surat']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($item['is_active']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' ?>">
                                <?= !empty($item['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </div>

                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-snug"><?= e($item['nama_template']) ?></h3>
                            <?php if (!empty($item['deskripsi'])): ?>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2"><?= e($item['deskripsi']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="flex flex-wrap gap-1.5 pt-1 text-[11px] text-slate-600">
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-semibold">
                                <?= e($logoLabelMap[$ly['logo_position'] ?? 'kiri_kanan'] ?? 'Logo Kiri & Kanan') ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-800 border border-indigo-200 font-semibold">
                                <?= e($ttdLabelMap[$ly['ttd_position'] ?? 'kanan'] ?? 'TTD Kanan') ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                                <?= count($item['fields'] ?? []) ?> Field Isian
                            </span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <button type="button" onclick="useTemplateToCreateSurat(<?= (int)$item['id'] ?>)"
                                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                            Pakai Buat Surat
                        </button>
                        <div class="flex items-center gap-1.5">
                            <a href="<?= url($baseRoute . '?tab=template&tpl_action=edit&tpl_id=' . (int)$item['id']) ?>"
                               class="px-3 py-2 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 text-xs font-bold">
                                Custom / Edit
                            </a>
                            <form method="POST" action="<?= url('persuratan/template/duplicate') ?>" class="inline">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" title="Duplikat Template" class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                    Salin
                                </button>
                            </form>
                            <form method="POST" action="<?= url('persuratan/template/delete') ?>" class="inline" onsubmit="return confirm('Hapus template ini? Surat yang sudah pernah dibuat tetap aman.');">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="px-2.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-bold cursor-pointer transition-colors">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- ══════════ VISUAL TEMPLATE DESIGNER & LIVE PREVIEW ══════════ -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="<?= url($baseRoute . '?tab=template') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                &larr; Daftar Template
            </a>
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                    <?= !empty($tpl['id']) ? 'Custom Template: ' . e($tpl['nama_template']) : 'Buat Template Surat Keluar Baru' ?>
                </h2>
                <p class="text-xs text-slate-500">Atur field isian cepat, posisi logo KOP, posisi TTD &amp; cap, lalu cek Live Preview di sebelah kanan.</p>
            </div>
        </div>
        <?php if (!empty($tpl['id'])): ?>
            <button type="button" onclick="useTemplateToCreateSurat(<?= (int)$tpl['id'] ?>)"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                Pakai Template Ini Buat Surat
            </button>
        <?php endif; ?>
    </div>

    <form id="templateDesignerForm" method="POST" action="<?= url('persuratan/template/store') ?>" class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <?= CSRF::field() ?>
        <input type="hidden" name="scope" value="<?= e($scope) ?>">
        <input type="hidden" name="id" value="<?= e((string)($tpl['id'] ?? '')) ?>">
        <input type="hidden" name="fields_json" id="tpl_fields_json" value="">
        <input type="hidden" name="layout_json" id="tpl_layout_json" value="">

        <!-- KIRI: PANEL KONFIGURASI (7 cols) -->
        <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Sub-tab Editor -->
            <div class="flex flex-wrap border-b border-slate-200 bg-slate-50/70 px-4 pt-3 gap-1.5">
                <button type="button" onclick="switchDesignerTab('content')" id="dtab-btn-content"
                        class="dtab-btn px-4 py-2.5 rounded-t-xl text-xs font-extrabold border border-b-0 border-slate-200 bg-white text-primary-700 cursor-pointer">
                    1. Info, Redaksi &amp; Field Isian
                </button>
                <button type="button" onclick="switchDesignerTab('logo')" id="dtab-btn-logo"
                        class="dtab-btn px-4 py-2.5 rounded-t-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                    2. Posisi Logo &amp; Kepala Surat
                </button>
                <button type="button" onclick="switchDesignerTab('ttd')" id="dtab-btn-ttd"
                        class="dtab-btn px-4 py-2.5 rounded-t-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                    3. Posisi TTD, Cap &amp; Kertas
                </button>
            </div>

            <div class="p-5 space-y-5">
                <!-- SUB-TAB 1: INFO, FIELD ISIAN, REDAKSI -->
                <div id="dtab-panel-content" class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Template *</label>
                            <input type="text" name="nama_template" id="tpl_nama" value="<?= e($tpl['nama_template']) ?>" required
                                   oninput="autoSuggestJenisFromTplName(); renderTemplateLivePreview();"
                                   placeholder="Misal: Surat Keterangan Siswa Aktif"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-bold outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                            <input type="text" name="deskripsi" value="<?= e($tpl['deskripsi'] ?? '') ?>"
                                   placeholder="Keterangan singkat kegunaan template"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Khusus Unit (Opsional)</label>
                            <select name="unit_nama" id="tpl_unit_nama" onchange="syncPreviewUnitFromTemplate()"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-sm font-semibold outline-none">
                                <option value="">Semua Unit (<?= e(implode('/', $units)) ?>)</option>
                                <?php foreach ($units as $u): ?>
                                    <option value="<?= e($u) ?>" <?= ($tpl['unit_nama'] ?? '') === $u ? 'selected' : '' ?>><?= e($u) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Surat Default</label>
                            <select name="jenis_id" id="tpl_jenis_id" onchange="renderTemplateLivePreview()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-sm font-medium outline-none">
                                <option value="">-- Opsional --</option>
                                <?php foreach ($jenisList as $jl): ?>
                                    <option value="<?= (int)$jl['id'] ?>" <?= (string)($tpl['jenis_id'] ?? '') === (string)$jl['id'] ? 'selected' : '' ?>>
                                        [<?= e($jl['kode_surat']) ?>] <?= e($jl['nama_jenis']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran Default</label>
                            <input type="text" name="default_lampiran" id="tpl_def_lampiran" value="<?= e($tpl['default_lampiran'] ?? '-') ?>"
                                   oninput="renderTemplateLivePreview()"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-sm outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Perihal Default (bisa pakai <code>{{variabel}}</code>)</label>
                            <input type="text" name="default_perihal" id="tpl_def_perihal" value="<?= e($tpl['default_perihal'] ?? '') ?>"
                                   oninput="renderTemplateLivePreview()" placeholder="Contoh: Surat Tugas {{nama_kegiatan}}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-sm font-semibold outline-none">
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 pt-5 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" <?= !empty($tpl['is_active']) ? 'checked' : '' ?> class="w-4 h-4 rounded text-primary-600">
                            <span>Template Aktif Dipakai</span>
                        </label>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex-1">
                            <label class="block text-xs font-extrabold text-indigo-950 mb-1">Auto-Fill Data Dari Dropdown Pencarian</label>
                            <p class="text-[11px] text-indigo-700">Aktifkan agar saat membuat surat keluar tinggal ketik/pilih Siswa atau Guru, semua kolom biodata otomatis terisi.</p>
                        </div>
                        <div class="flex items-center gap-2 sm:w-80">
                            <select name="target_source" id="tpl_target_source" onchange="onTplTargetSourceChanged()"
                                    class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs font-bold text-slate-800 outline-none focus:border-indigo-500">
                                <option value="none" <?= ($tpl['target_source'] ?? 'none') === 'none' ? 'selected' : '' ?>>Tidak Pakai (Isi Manual)</option>
                                <option value="siswa" <?= ($tpl['target_source'] ?? 'none') === 'siswa' ? 'selected' : '' ?>>Master Data Siswa (Surat Siswa)</option>
                                <option value="pegawai" <?= ($tpl['target_source'] ?? 'none') === 'pegawai' ? 'selected' : '' ?>>Master Data Guru / Pegawai</option>
                            </select>
                            <button type="button" id="btnLoadPresetSubjectFields" onclick="loadSubjectPresetFields()"
                                    class="<?= in_array($tpl['target_source'] ?? 'none', ['siswa', 'pegawai'], true) ? '' : 'hidden' ?> shrink-0 px-2.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                                + Field Standar
                            </button>
                        </div>
                    </div>

                    <!-- Field Isian Cepat -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">Daftar Field Isian Cepat</h3>
                                <p class="text-[11px] text-slate-500">Nanti saat membuat surat keluar, admin cukup mengisi kolom di bawah ini.</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="autoDetectTemplateFields()" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                                    Deteksi {{...}} dari Teks
                                </button>
                                <button type="button" onclick="addTemplateFieldRow()" class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-[11px] font-bold cursor-pointer">
                                    + Tambah Field
                                </button>
                            </div>
                        </div>
                        <div id="tplFieldsContainer" class="space-y-2"></div>
                    </div>

                    <!-- Isi Template -->
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-bold text-slate-700">Isi Redaksi Surat Template *</label>
                            <div class="flex flex-wrap items-center gap-1">
                                <button type="button" onclick="insertSnippet('**teks tebal**')" class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 cursor-pointer"><b>B</b> Tebal</button>
                                <button type="button" onclick="insertSnippet('__teks garis bawah__')" class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 cursor-pointer"><u>U</u> Garis Bawah</button>
                                <button type="button" onclick="insertSnippet('\nLabel :: Nilai\n')" class="px-2 py-1 rounded-md bg-sky-50 hover:bg-sky-100 border border-sky-200 text-[11px] font-bold text-sky-700 cursor-pointer">+ Baris Biodata (::)</button>
                            </div>
                        </div>

                        <div id="tplVarPills" class="flex flex-wrap gap-1.5 p-2.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-[11px]"></div>

                        <textarea name="isi_template" id="tpl_isi_template" rows="11" required oninput="renderTemplateLivePreview()"
                                  class="w-full px-3.5 py-3 rounded-xl border border-slate-200 bg-white focus:border-primary-500 text-sm font-mono leading-relaxed outline-none"><?= e($tpl['isi_template']) ?></textarea>
                        <p class="text-[11px] text-slate-400">
                            Tips: Pakai tanda <code>::</code> agar titik dua rata rapi otomatis seperti tabel Word (contoh: <code>Nama Siswa :: {{nama_siswa}}</code>). Gunakan <code>**teks**</code> untuk huruf tebal.
                        </p>
                    </div>
                </div>

                <!-- SUB-TAB 2: POSISI LOGO & KEPALA SURAT -->
                <div id="dtab-panel-logo" class="hidden space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sumber KOP Surat</label>
                            <select id="ly_kop_source" onchange="updateLayoutFromControls()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-semibold outline-none">
                                <option value="unit">Pakai KOP Resmi Unit (Otomatis)</option>
                                <option value="none">Tanpa KOP Surat (Kertas Polos)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Garis Pembatas Bawah KOP</label>
                            <select id="ly_kop_border" onchange="updateLayoutFromControls()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-semibold outline-none">
                                <option value="double">Garis Ganda Resmi (Double)</option>
                                <option value="solid">Garis Tunggal (Solid)</option>
                                <option value="none">Tanpa Garis</option>
                            </select>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-sky-50 border border-sky-200 text-xs font-bold text-sky-900 cursor-pointer w-full">
                        <input type="checkbox" id="ly_prefer_kop_gambar" onchange="updateLayoutFromControls()" class="w-4 h-4 rounded">
                        <span>Otomatis pakai Gambar KOP Landscape unit (jika unit sudah meng-upload foto KOP landscape di Pengaturan)</span>
                    </label>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Posisi Logo KOP</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5" id="logoPosCards">
                            <?php
                            $logoOptions = [
                                ['kiri_kanan',  'Logo Kiri & Kanan',  '[L]  TEKS KOP  [L]'],
                                ['kiri',        'Logo di Kiri',       '[L]  TEKS KOP'],
                                ['kanan',       'Logo di Kanan',      'TEKS KOP  [L]'],
                                ['atas_tengah', 'Logo Atas Tengah',   '[L] di atas teks'],
                                ['banner',      'Gambar KOP Penuh',   '[ BANNER GAMBAR ]'],
                                ['none',        'Tanpa Logo',         'Teks KOP saja'],
                            ];
                            foreach ($logoOptions as [$val, $lbl, $hint]):
                            ?>
                                <button type="button" onclick="selectLayoutChoice('logo_position', '<?= $val ?>')" data-choice-group="logo_position" data-choice-val="<?= $val ?>"
                                        class="ly-card text-left p-3 rounded-xl border-2 border-slate-200 hover:border-primary-400 bg-white cursor-pointer transition-all">
                                    <div class="text-xs font-extrabold text-slate-900"><?= $lbl ?></div>
                                    <div class="text-[10px] font-mono text-slate-400 mt-1"><?= $hint ?></div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex justify-between text-xs font-bold text-slate-700 mb-1">
                                <span>Ukuran Logo</span>
                                <span id="val_logo_size" class="font-mono text-primary-700">70px</span>
                            </div>
                            <input type="range" id="ly_logo_size" min="40" max="120" step="2" oninput="updateLayoutFromControls()" class="w-full accent-primary-600">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Perataan Teks KOP</label>
                            <select id="ly_kop_align" onchange="updateLayoutFromControls()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-semibold outline-none">
                                <option value="center">Rata Tengah (Center)</option>
                                <option value="left">Rata Kiri (Left)</option>
                                <option value="right">Rata Kanan (Right)</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-4">
                        <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">Model Kepala Surat (Nomor, Tanggal &amp; Judul)</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <?php
                            $hdrModes = [
                                ['resmi_kanan',  'Nomor Kiri, Tgl Kanan', 'Surat Undangan / Dinas'],
                                ['judul_tengah', 'Judul Tengah + Nomor',  'SK / Surat Tugas / Ket.'],
                                ['nomor_atas',   'Tgl Kanan Atas, Meta',  'Model Surat Niaga'],
                            ];
                            foreach ($hdrModes as [$hmVal, $hmLbl, $hmSub]):
                            ?>
                                <button type="button" onclick="selectLayoutChoice('header_mode', '<?= $hmVal ?>')" data-choice-group="header_mode" data-choice-val="<?= $hmVal ?>"
                                        class="ly-card text-left p-3 rounded-xl border-2 border-slate-200 hover:border-primary-400 bg-white cursor-pointer transition-all">
                                    <div class="text-xs font-extrabold text-slate-900"><?= $hmLbl ?></div>
                                    <div class="text-[10px] text-slate-500 mt-0.5"><?= $hmSub ?></div>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div id="wrap_judul_surat" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Tengah Surat (Saat mode Judul Tengah)</label>
                                <input type="text" id="ly_judul_surat" oninput="updateLayoutFromControls()" placeholder="Contoh: SURAT KETERANGAN / SURAT TUGAS"
                                       class="w-full px-3.5 py-2 rounded-xl border border-amber-300 bg-white text-sm font-bold uppercase outline-none">
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 pt-4 cursor-pointer">
                                <input type="checkbox" id="ly_judul_underline" onchange="updateLayoutFromControls()" class="w-4 h-4 rounded">
                                <span>Garis Bawah Judul</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kota Penandatanganan</label>
                                <input type="text" id="ly_kota_surat" oninput="updateLayoutFromControls()" placeholder="Palu"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-semibold outline-none">
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 pt-4 cursor-pointer">
                                <input type="checkbox" id="ly_show_kepada" onchange="updateLayoutFromControls()" class="w-4 h-4 rounded">
                                <span>Tampilkan Blok "Kepada Yth. ..."</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- SUB-TAB 3: POSISI TTD, CAP & KERTAS -->
                <div id="dtab-panel-ttd" class="hidden space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Posisi Blok Tanda Tangan (TTD)</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <?php
                            $ttdPosOpts = [
                                ['kanan',     'TTD Kanan',      'Standar Resmi'],
                                ['kiri',      'TTD Kiri',       'Rata Kiri'],
                                ['tengah',    'TTD Tengah',     'Simetris Tengah'],
                                ['dua_kolom', '2 Kolom TTD',    'Kiri & Kanan'],
                            ];
                            foreach ($ttdPosOpts as [$tv, $tl, $ts]):
                            ?>
                                <button type="button" onclick="selectLayoutChoice('ttd_position', '<?= $tv ?>')" data-choice-group="ttd_position" data-choice-val="<?= $tv ?>"
                                        class="ly-card text-left p-3 rounded-xl border-2 border-slate-200 hover:border-primary-400 bg-white cursor-pointer transition-all">
                                    <div class="text-xs font-extrabold text-slate-900"><?= $tl ?></div>
                                    <div class="text-[10px] text-slate-500 mt-0.5"><?= $ts ?></div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <div class="flex justify-between text-xs font-bold text-slate-700 mb-1">
                                <span>Geser Kiri/Kanan</span>
                                <span id="val_ttd_offset_x" class="font-mono text-primary-700">0px</span>
                            </div>
                            <input type="range" id="ly_ttd_offset_x" min="-140" max="140" step="4" oninput="updateLayoutFromControls()" class="w-full accent-primary-600">
                        </div>
                        <div>
                            <div class="flex justify-between text-xs font-bold text-slate-700 mb-1">
                                <span>Jarak Atas TTD</span>
                                <span id="val_ttd_margin_top" class="font-mono text-primary-700">24px</span>
                            </div>
                            <input type="range" id="ly_ttd_margin_top" min="8" max="80" step="2" oninput="updateLayoutFromControls()" class="w-full accent-primary-600">
                        </div>
                        <div>
                            <div class="flex justify-between text-xs font-bold text-slate-700 mb-1">
                                <span>Tinggi Ruang TTD</span>
                                <span id="val_ttd_space_height" class="font-mono text-primary-700">76px</span>
                            </div>
                            <input type="range" id="ly_ttd_space_height" min="40" max="130" step="2" oninput="updateLayoutFromControls()" class="w-full accent-primary-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Perataan Teks TTD</label>
                            <select id="ly_ttd_align" onchange="updateLayoutFromControls()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-semibold outline-none">
                                <option value="left">Rata Kiri (Standar)</option>
                                <option value="center">Rata Tengah</option>
                                <option value="right">Rata Kanan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Posisi Cap / Stempel Unit</label>
                            <select id="ly_cap_position" onchange="updateLayoutFromControls()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm font-semibold outline-none">
                                <option value="kiri">Menumpuk di Kiri TTD</option>
                                <option value="tengah">Tengah Area TTD</option>
                                <option value="kanan">Di Kanan TTD</option>
                                <option value="none">Sembunyikan Cap</option>
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 pt-5 cursor-pointer">
                            <input type="checkbox" id="ly_ttd_show_date" onchange="updateLayoutFromControls()" class="w-4 h-4 rounded">
                            <span>Tulis Kota &amp; Tgl di Atas TTD</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Teks Pembuka di Atas Jabatan TTD Utama (Opsional)</label>
                        <input type="text" id="ly_ttd_prefix_text" oninput="updateLayoutFromControls()" placeholder="Contoh: Ditetapkan di Palu / Mengetahui,"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-sm outline-none">
                    </div>

                    <!-- Panel Penandatangan Kiri (Mode 2 Kolom) -->
                    <div id="wrap_ttd2" class="hidden p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 space-y-3">
                        <h4 class="text-xs font-extrabold text-indigo-950 uppercase">Pengaturan Penandatangan Sebelah Kiri (Kolom 1)</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Teks Pembuka</label>
                                <input type="text" id="ly_ttd2_prefix" oninput="updateLayoutFromControls()" placeholder="Mengetahui,"
                                       class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Jabatan Kiri</label>
                                <input type="text" id="ly_ttd2_jabatan" oninput="updateLayoutFromControls()" placeholder="Ketua Yayasan / Sekretaris"
                                       class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Pejabat Kiri</label>
                                <input type="text" id="ly_ttd2_nama" oninput="updateLayoutFromControls()" placeholder="Nama lengkap & gelar"
                                       class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">NIY / NIP Kiri (Opsional)</label>
                                <input type="text" id="ly_ttd2_niy" oninput="updateLayoutFromControls()" placeholder="NIY..."
                                       class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Kertas & Margin -->
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">Ukuran Kertas, Font &amp; Margin</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Ukuran Kertas</label>
                                <select id="ly_paper_size" onchange="updateLayoutFromControls()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold outline-none">
                                    <option value="F4">F4 / Folio (215×330)</option>
                                    <option value="A4">A4 (210×297)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Jenis Font</label>
                                <select id="ly_font_family" onchange="updateLayoutFromControls()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold outline-none">
                                    <option value="times">Times New Roman</option>
                                    <option value="sans">Arial / Sans</option>
                                    <option value="georgia">Georgia</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Ukuran Font</label>
                                <select id="ly_font_size" onchange="updateLayoutFromControls()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold outline-none">
                                    <option value="10">10 pt</option>
                                    <option value="11">11 pt</option>
                                    <option value="12">12 pt (Standar)</option>
                                    <option value="13">13 pt</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Spasi Baris</label>
                                <select id="ly_line_height" onchange="updateLayoutFromControls()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold outline-none">
                                    <option value="1.25">1.25 (Rapat)</option>
                                    <option value="1.4">1.4</option>
                                    <option value="1.5">1.5 (Standar)</option>
                                    <option value="1.65">1.65 (Lega)</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Margin Atas (mm)</label>
                                <input type="number" id="ly_margin_top" min="8" max="35" oninput="updateLayoutFromControls()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Margin Bawah (mm)</label>
                                <input type="number" id="ly_margin_bottom" min="8" max="35" oninput="updateLayoutFromControls()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Margin Kiri (mm)</label>
                                <input type="number" id="ly_margin_left" min="10" max="35" oninput="updateLayoutFromControls()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Margin Kanan (mm)</label>
                                <input type="number" id="ly_margin_right" min="10" max="35" oninput="updateLayoutFromControls()" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tombol Simpan -->
                <div class="pt-4 border-t border-slate-200 flex items-center justify-between gap-3">
                    <button type="button" onclick="resetDesignerLayout()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        Reset Posisi Default
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                        Simpan Template Surat
                    </button>
                </div>
            </div>
        </div>

        <!-- KANAN: LIVE PREVIEW KERTAS F4/A4 (5 cols) -->
        <div class="xl:col-span-5 xl:sticky xl:top-4 space-y-3">
            <div class="bg-slate-800 text-white rounded-2xl p-3.5 flex flex-wrap items-center justify-between gap-2 shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 text-[10px] font-extrabold uppercase">Live Preview</span>
                    <span id="previewPaperBadge" class="text-xs font-bold text-slate-200">F4 (215×330mm)</span>
                </div>
                <div class="flex items-center gap-2">
                    <select id="previewUnitSelector" onchange="renderTemplateLivePreview()" class="px-2.5 py-1 rounded-lg bg-slate-700 border border-slate-600 text-xs font-bold text-white outline-none">
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>" <?= $defaultKopUnit === $u ? 'selected' : '' ?>>KOP: <?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="bg-slate-200/80 rounded-2xl p-3 border border-slate-300 overflow-hidden flex justify-center">
                <div id="livePreviewViewport" style="width:100%;overflow:hidden;">
                    <div id="livePreviewPaper" class="bg-white shadow-xl text-slate-900 origin-top-left" style="width:215mm;min-height:330mm;box-sizing:border-box;"></div>
                </div>
            </div>
        </div>
    </form>

    <script>
    (function() {
        const kopMap = <?= json_encode($kopPreviewMap, JSON_UNESCAPED_UNICODE) ?>;
        const defaultLayout = <?= json_encode(PersuratanModel::defaultLayoutConfig(), JSON_UNESCAPED_UNICODE) ?>;
        let currentLayout = Object.assign({}, defaultLayout, <?= json_encode($tpl['layout'] ?? PersuratanModel::defaultLayoutConfig(), JSON_UNESCAPED_UNICODE) ?>);
        let currentFields = <?= json_encode(array_values($tpl['fields'] ?? []), JSON_UNESCAPED_UNICODE) ?>;

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatInlineJS(str) {
            let s = escHtml(str);
            s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
            s = s.replace(/__(.+?)__/g, '<u>$1</u>');
            s = s.replace(/\{\{([a-zA-Z0-9_]+)\}\}/g, '<span style="background:#fef3c7;color:#92400e;padding:0 3px;border-radius:3px;font-family:monospace;font-size:0.9em;">{{$1}}</span>');
            return s;
        }

        window.renderSuratBodyHtmlJS = function(text) {
            const lines = String(text || '').split(/\r\n|\r|\n/);
            let html = '';
            let kvBuf = [];
            function flushKv() {
                if (!kvBuf.length) return;
                html += '<table style="width:100%;border-collapse:collapse;margin:8px 0 10px 18px;">';
                kvBuf.forEach(([k, v]) => {
                    html += `<tr>
                        <td style="width:170px;vertical-align:top;padding:2px 6px 2px 0;">${formatInlineJS(k)}</td>
                        <td style="width:14px;vertical-align:top;padding:2px 4px;">:</td>
                        <td style="vertical-align:top;padding:2px 0;">${formatInlineJS(v)}</td>
                    </tr>`;
                });
                html += '</table>';
                kvBuf = [];
            }
            lines.forEach(line => {
                const idx = line.indexOf('::');
                if (idx !== -1) {
                    const k = line.slice(0, idx).trim();
                    const v = line.slice(idx + 2).trim();
                    if (k !== '') {
                        kvBuf.push([k, v]);
                        return;
                    }
                }
                flushKv();
                if (line.trim() === '') {
                    html += '<div style="height:10px;"></div>';
                } else {
                    html += `<div style="text-align:justify;">${formatInlineJS(line)}</div>`;
                }
            });
            flushKv();
            return html;
        };

        window.buildLetterPaperHTML = function(layout, kop, suratData) {
            const fontCss = layout.font_family === 'sans'
                ? 'Arial, Helvetica, sans-serif'
                : (layout.font_family === 'georgia' ? "Georgia, 'Times New Roman', serif" : "'Times New Roman', Times, serif");
            const kopBorderCss = layout.kop_border === 'solid'
                ? '2px solid #0f172a'
                : (layout.kop_border === 'none' ? 'none' : '3px double #0f172a');
            const logoPos = layout.logo_position || 'kiri_kanan';
            const logoSize = parseInt(layout.logo_size || 70, 10);
            const kopAlign = layout.kop_align || 'center';
            const kota = layout.kota_surat || 'Palu';
            const tglStr = suratData.tanggal_indo || '30 November 2026';

            let kopHtml = '';
            const useBannerImg = (layout.kop_source !== 'none' && logoPos !== 'none' && kop.kop_gambar_url && (logoPos === 'banner' || layout.prefer_kop_gambar));
            if (layout.kop_source !== 'none') {
                if (useBannerImg) {
                    kopHtml = `<div style="border-bottom:${kopBorderCss};padding-bottom:8px;margin-bottom:18px;">
                        <img src="${escHtml(kop.kop_gambar_url)}" style="width:100%;height:auto;max-height:175px;object-fit:contain;display:block;">
                    </div>`;
                } else if (logoPos === 'atas_tengah') {
                    kopHtml = `<div style="text-align:${kopAlign};border-bottom:${kopBorderCss};padding-bottom:10px;margin-bottom:18px;">
                        ${kop.logo_kiri_url ? `<div style="margin-bottom:6px;"><img src="${escHtml(kop.logo_kiri_url)}" style="width:${logoSize}px;height:${logoSize}px;object-fit:contain;display:inline-block;"></div>` : ''}
                        <div style="font-size:12pt;font-weight:700;text-transform:uppercase;">${escHtml(kop.baris_1)}</div>
                        <div style="font-size:15pt;font-weight:800;text-transform:uppercase;">${escHtml(kop.baris_2)}</div>
                        ${kop.sub_judul ? `<div style="font-size:10pt;font-style:italic;margin-top:2px;">${escHtml(kop.sub_judul)}</div>` : ''}
                        ${kop.alamat ? `<div style="font-size:9.5pt;color:#334155;margin-top:2px;">${escHtml(kop.alamat)}</div>` : ''}
                        ${kop.kontak ? `<div style="font-size:9.5pt;color:#334155;margin-top:1px;">${escHtml(kop.kontak)}</div>` : ''}
                    </div>`;
                } else {
                    const showLeft = ['kiri_kanan', 'kiri', 'banner'].includes(logoPos) && kop.logo_kiri_url;
                    const rightSrc = logoPos === 'kanan' ? (kop.logo_kanan_url || kop.logo_kiri_url) : kop.logo_kanan_url;
                    const showRight = ((logoPos === 'kiri_kanan' && kop.logo_kanan_url) || (logoPos === 'kanan' && rightSrc));
                    kopHtml = `<div style="display:flex;align-items:center;gap:14px;border-bottom:${kopBorderCss};padding-bottom:10px;margin-bottom:18px;">
                        ${showLeft ? `<img src="${escHtml(kop.logo_kiri_url)}" style="width:${logoSize}px;height:${logoSize}px;object-fit:contain;flex-shrink:0;">` : ''}
                        <div style="flex:1;text-align:${kopAlign};">
                            <div style="font-size:12pt;font-weight:700;text-transform:uppercase;">${escHtml(kop.baris_1)}</div>
                            <div style="font-size:15pt;font-weight:800;text-transform:uppercase;">${escHtml(kop.baris_2)}</div>
                            ${kop.sub_judul ? `<div style="font-size:10pt;font-style:italic;margin-top:2px;">${escHtml(kop.sub_judul)}</div>` : ''}
                            ${kop.alamat ? `<div style="font-size:9.5pt;color:#334155;margin-top:2px;">${escHtml(kop.alamat)}</div>` : ''}
                            ${kop.kontak ? `<div style="font-size:9.5pt;color:#334155;margin-top:1px;">${escHtml(kop.kontak)}</div>` : ''}
                        </div>
                        ${showRight ? `<img src="${escHtml(rightSrc)}" style="width:${logoSize}px;height:${logoSize}px;object-fit:contain;flex-shrink:0;">` : ''}
                    </div>`;
                }
            }

            let headerHtml = '';
            const nomor = suratData.nomor_surat || '001/SRT/' + (kop.kode_unit || 'BIP') + '/XI/2026';
            const lamp = suratData.lampiran_ket || '-';
            const perihal = suratData.perihal || 'Perihal Surat Keluar';
            if (layout.header_mode === 'judul_tengah') {
                const judul = (layout.judul_surat || '').trim() || perihal.toUpperCase();
                headerHtml = `<div style="text-align:center;margin-bottom:18px;">
                    <div style="font-size:13.5pt;font-weight:800;letter-spacing:.6px;text-transform:uppercase;${layout.judul_underline ? 'text-decoration:underline;' : ''}">${escHtml(judul)}</div>
                    <div style="font-size:11pt;margin-top:2px;">Nomor: <strong>${escHtml(nomor)}</strong></div>
                </div>`;
            } else if (layout.header_mode === 'nomor_atas') {
                headerHtml = `<div style="text-align:right;margin-bottom:10px;">${escHtml(kota)}, ${escHtml(tglStr)}</div>
                    <div style="margin-bottom:16px;"><table style="border-collapse:collapse;">
                        <tr><td style="padding:1px 8px 1px 0;">Nomor</td><td style="padding:1px 6px;">:</td><td><strong>${escHtml(nomor)}</strong></td></tr>
                        <tr><td style="padding:1px 8px 1px 0;">Lampiran</td><td style="padding:1px 6px;">:</td><td>${escHtml(lamp)}</td></tr>
                        <tr><td style="padding:1px 8px 1px 0;">Perihal</td><td style="padding:1px 6px;">:</td><td><strong>${escHtml(perihal)}</strong></td></tr>
                    </table></div>`;
            } else {
                headerHtml = `<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:18px;">
                    <table style="border-collapse:collapse;">
                        <tr><td style="padding:1px 8px 1px 0;">Nomor</td><td style="padding:1px 6px;">:</td><td><strong>${escHtml(nomor)}</strong></td></tr>
                        <tr><td style="padding:1px 8px 1px 0;">Lampiran</td><td style="padding:1px 6px;">:</td><td>${escHtml(lamp)}</td></tr>
                        <tr><td style="padding:1px 8px 1px 0;">Perihal</td><td style="padding:1px 6px;">:</td><td><strong>${escHtml(perihal)}</strong></td></tr>
                    </table>
                    <div style="white-space:nowrap;">${escHtml(kota)}, ${escHtml(tglStr)}</div>
                </div>`;
            }

            let kepadaHtml = '';
            if (layout.show_kepada) {
                kepadaHtml = `<div style="margin-bottom:16px;">Kepada Yth.<br><strong>${escHtml(suratData.tujuan || 'Bapak/Ibu Penerima Surat')}</strong><br>di Tempat</div>`;
            }

            const isiHtml = `<div style="min-height:85mm;margin:12px 0 24px 0;">${window.renderSuratBodyHtmlJS(suratData.isi || '')}</div>`;

            const ttdJustify = layout.ttd_position === 'kiri' ? 'flex-start' : (layout.ttd_position === 'tengah' ? 'center' : (layout.ttd_position === 'dua_kolom' ? 'space-between' : 'flex-end'));
            const capPosCss = layout.cap_position === 'tengah' ? 'left:50%;transform:translateX(-50%);' : (layout.cap_position === 'kanan' ? 'right:-10px;left:auto;' : 'left:-18px;');
            const spaceH = parseInt(layout.ttd_space_height || 76, 10);

            let ttd2Html = '';
            if (layout.ttd_position === 'dua_kolom') {
                ttd2Html = `<div style="width:240px;text-align:${layout.ttd_align};">
                    ${layout.ttd2_prefix ? `<div>${escHtml(layout.ttd2_prefix)}</div>` : ''}
                    <div>${escHtml(layout.ttd2_jabatan || 'Mengetahui,')}</div>
                    <div style="height:${spaceH}px;margin:4px 0;"></div>
                    <div style="font-weight:700;text-decoration:underline;">${escHtml(layout.ttd2_nama || '........................................')}</div>
                    ${layout.ttd2_niy ? `<div>NIY. ${escHtml(layout.ttd2_niy)}</div>` : ''}
                </div>`;
            }

            const capPreviewHtml = (kop.cap_gambar_url && layout.cap_position !== 'none')
                ? `<img src="${escHtml(kop.cap_gambar_url)}" style="position:absolute;${capPosCss}top:0;height:${spaceH}px;opacity:.7;pointer-events:none;">`
                : '';

            const ttd1Html = `<div style="width:260px;text-align:${layout.ttd_align};transform:translateX(${parseInt(layout.ttd_offset_x || 0, 10)}px);">
                ${layout.ttd_show_date ? `<div>${escHtml(kota)}, ${escHtml(tglStr)}</div>` : ''}
                ${layout.ttd_prefix_text ? `<div>${escHtml(layout.ttd_prefix_text)}</div>` : ''}
                <div>${escHtml(kop.penandatangan_jabatan || 'Pimpinan')}</div>
                <div style="position:relative;height:${spaceH}px;margin:4px 0;border:1px dashed #cbd5e1;border-radius:8px;display:flex;align-items:center;justify-content:center;">
                    ${capPreviewHtml}
                    <span style="font-family:sans-serif;font-size:10px;color:#94a3b8;position:relative;z-index:2;">Area TTD &amp; Cap</span>
                </div>
                <div style="font-weight:700;text-decoration:underline;">${escHtml(suratData.penandatangan || kop.penandatangan_nama || 'Nama Penandatangan')}</div>
                ${kop.penandatangan_niy ? `<div>NIY. ${escHtml(kop.penandatangan_niy)}</div>` : ''}
            </div>`;

            const ttdWrapHtml = `<div style="display:flex;justify-content:${ttdJustify};align-items:flex-end;gap:24px;margin-top:${parseInt(layout.ttd_margin_top || 24, 10)}px;">
                ${ttd2Html}${ttd1Html}
            </div>`;

            return `<div style="font-family:${fontCss};font-size:${layout.font_size}pt;line-height:${layout.line_height};padding:${layout.margin_top}mm ${layout.margin_right}mm ${layout.margin_bottom}mm ${layout.margin_left}mm;">
                ${kopHtml}${headerHtml}${kepadaHtml}${isiHtml}${ttdWrapHtml}
            </div>`;
        };

        window.switchDesignerTab = function(name) {
            ['content', 'logo', 'ttd'].forEach(t => {
                document.getElementById('dtab-panel-' + t).classList.toggle('hidden', t !== name);
                const btn = document.getElementById('dtab-btn-' + t);
                if (t === name) {
                    btn.className = 'dtab-btn px-4 py-2.5 rounded-t-xl text-xs font-extrabold border border-b-0 border-slate-200 bg-white text-primary-700 cursor-pointer';
                } else {
                    btn.className = 'dtab-btn px-4 py-2.5 rounded-t-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer';
                }
            });
        };

        function syncControlsFromLayout() {
            document.getElementById('ly_kop_source').value = currentLayout.kop_source;
            document.getElementById('ly_prefer_kop_gambar').checked = currentLayout.prefer_kop_gambar !== false;
            document.getElementById('ly_kop_border').value = currentLayout.kop_border;
            document.getElementById('ly_logo_size').value = currentLayout.logo_size;
            document.getElementById('val_logo_size').textContent = currentLayout.logo_size + 'px';
            document.getElementById('ly_kop_align').value = currentLayout.kop_align;
            document.getElementById('ly_judul_surat').value = currentLayout.judul_surat || '';
            document.getElementById('ly_judul_underline').checked = !!currentLayout.judul_underline;
            document.getElementById('ly_kota_surat').value = currentLayout.kota_surat || 'Palu';
            document.getElementById('ly_show_kepada').checked = !!currentLayout.show_kepada;
            document.getElementById('ly_ttd_offset_x').value = currentLayout.ttd_offset_x;
            document.getElementById('val_ttd_offset_x').textContent = currentLayout.ttd_offset_x + 'px';
            document.getElementById('ly_ttd_margin_top').value = currentLayout.ttd_margin_top;
            document.getElementById('val_ttd_margin_top').textContent = currentLayout.ttd_margin_top + 'px';
            document.getElementById('ly_ttd_space_height').value = currentLayout.ttd_space_height;
            document.getElementById('val_ttd_space_height').textContent = currentLayout.ttd_space_height + 'px';
            document.getElementById('ly_ttd_align').value = currentLayout.ttd_align;
            document.getElementById('ly_cap_position').value = currentLayout.cap_position;
            document.getElementById('ly_ttd_show_date').checked = !!currentLayout.ttd_show_date;
            document.getElementById('ly_ttd_prefix_text').value = currentLayout.ttd_prefix_text || '';
            document.getElementById('ly_ttd2_prefix').value = currentLayout.ttd2_prefix || 'Mengetahui,';
            document.getElementById('ly_ttd2_jabatan').value = currentLayout.ttd2_jabatan || '';
            document.getElementById('ly_ttd2_nama').value = currentLayout.ttd2_nama || '';
            document.getElementById('ly_ttd2_niy').value = currentLayout.ttd2_niy || '';
            document.getElementById('ly_paper_size').value = currentLayout.paper_size;
            document.getElementById('ly_font_family').value = currentLayout.font_family;
            document.getElementById('ly_font_size').value = String(currentLayout.font_size);
            document.getElementById('ly_line_height').value = String(currentLayout.line_height);
            document.getElementById('ly_margin_top').value = currentLayout.margin_top;
            document.getElementById('ly_margin_bottom').value = currentLayout.margin_bottom;
            document.getElementById('ly_margin_left').value = currentLayout.margin_left;
            document.getElementById('ly_margin_right').value = currentLayout.margin_right;

            document.querySelectorAll('.ly-card').forEach(el => {
                const grp = el.getAttribute('data-choice-group');
                const val = el.getAttribute('data-choice-val');
                const active = (currentLayout[grp] === val);
                el.classList.toggle('border-primary-600', active);
                el.classList.toggle('bg-primary-50/50', active);
                el.classList.toggle('border-slate-200', !active);
                el.classList.toggle('bg-white', !active);
            });

            document.getElementById('wrap_judul_surat').style.display = currentLayout.header_mode === 'judul_tengah' ? '' : 'none';
            document.getElementById('wrap_ttd2').classList.toggle('hidden', currentLayout.ttd_position !== 'dua_kolom');
        }

        window.selectLayoutChoice = function(key, val) {
            currentLayout[key] = val;
            if (key === 'header_mode' && val === 'judul_tengah' && !currentLayout.judul_surat) {
                currentLayout.judul_surat = 'SURAT KETERANGAN';
            }
            syncControlsFromLayout();
            window.renderTemplateLivePreview();
        };

        window.updateLayoutFromControls = function() {
            currentLayout.kop_source = document.getElementById('ly_kop_source').value;
            currentLayout.prefer_kop_gambar = document.getElementById('ly_prefer_kop_gambar').checked;
            currentLayout.kop_border = document.getElementById('ly_kop_border').value;
            currentLayout.logo_size = parseInt(document.getElementById('ly_logo_size').value || 70, 10);
            currentLayout.kop_align = document.getElementById('ly_kop_align').value;
            currentLayout.judul_surat = document.getElementById('ly_judul_surat').value;
            currentLayout.judul_underline = document.getElementById('ly_judul_underline').checked;
            currentLayout.kota_surat = document.getElementById('ly_kota_surat').value || 'Palu';
            currentLayout.show_kepada = document.getElementById('ly_show_kepada').checked;
            currentLayout.ttd_offset_x = parseInt(document.getElementById('ly_ttd_offset_x').value || 0, 10);
            currentLayout.ttd_margin_top = parseInt(document.getElementById('ly_ttd_margin_top').value || 24, 10);
            currentLayout.ttd_space_height = parseInt(document.getElementById('ly_ttd_space_height').value || 76, 10);
            currentLayout.ttd_align = document.getElementById('ly_ttd_align').value;
            currentLayout.cap_position = document.getElementById('ly_cap_position').value;
            currentLayout.ttd_show_date = document.getElementById('ly_ttd_show_date').checked;
            currentLayout.ttd_prefix_text = document.getElementById('ly_ttd_prefix_text').value;
            currentLayout.ttd2_prefix = document.getElementById('ly_ttd2_prefix').value;
            currentLayout.ttd2_jabatan = document.getElementById('ly_ttd2_jabatan').value;
            currentLayout.ttd2_nama = document.getElementById('ly_ttd2_nama').value;
            currentLayout.ttd2_niy = document.getElementById('ly_ttd2_niy').value;
            currentLayout.paper_size = document.getElementById('ly_paper_size').value;
            currentLayout.font_family = document.getElementById('ly_font_family').value;
            currentLayout.font_size = parseInt(document.getElementById('ly_font_size').value || 12, 10);
            currentLayout.line_height = parseFloat(document.getElementById('ly_line_height').value || 1.5);
            currentLayout.margin_top = parseInt(document.getElementById('ly_margin_top').value || 16, 10);
            currentLayout.margin_bottom = parseInt(document.getElementById('ly_margin_bottom').value || 16, 10);
            currentLayout.margin_left = parseInt(document.getElementById('ly_margin_left').value || 20, 10);
            currentLayout.margin_right = parseInt(document.getElementById('ly_margin_right').value || 20, 10);

            document.getElementById('val_logo_size').textContent = currentLayout.logo_size + 'px';
            document.getElementById('val_ttd_offset_x').textContent = currentLayout.ttd_offset_x + 'px';
            document.getElementById('val_ttd_margin_top').textContent = currentLayout.ttd_margin_top + 'px';
            document.getElementById('val_ttd_space_height').textContent = currentLayout.ttd_space_height + 'px';

            window.renderTemplateLivePreview();
        };

        window.resetDesignerLayout = function() {
            currentLayout = Object.assign({}, defaultLayout);
            syncControlsFromLayout();
            window.renderTemplateLivePreview();
        };

        window.syncPreviewUnitFromTemplate = function() {
            const u = document.getElementById('tpl_unit_nama').value;
            const sel = document.getElementById('previewUnitSelector');
            if (u && sel.querySelector(`option[value="${u}"]`)) {
                sel.value = u;
            }
            window.renderTemplateLivePreview();
        };

        function slugifyKey(str) {
            return String(str || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        }

        function renderFieldRows() {
            const container = document.getElementById('tplFieldsContainer');
            const pills = document.getElementById('tplVarPills');
            container.innerHTML = '';

            currentFields.forEach((f, idx) => {
                const row = document.createElement('div');
                row.className = 'grid grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-slate-200';
                row.innerHTML = `
                    <div class="col-span-4">
                        <input type="text" value="${escHtml(f.label)}" placeholder="Label Isian" onchange="updateFieldProp(${idx}, 'label', this.value)"
                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold outline-none">
                    </div>
                    <div class="col-span-3">
                        <input type="text" value="${escHtml(f.key)}" placeholder="kode_var" onchange="updateFieldProp(${idx}, 'key', this.value)"
                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono outline-none">
                    </div>
                    <div class="col-span-2">
                        <select onchange="updateFieldProp(${idx}, 'type', this.value)" class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-xs outline-none">
                            <option value="text" ${f.type === 'text' ? 'selected' : ''}>Teks</option>
                            <option value="textarea" ${f.type === 'textarea' ? 'selected' : ''}>Paragraf</option>
                            <option value="date" ${f.type === 'date' ? 'selected' : ''}>Tanggal</option>
                            <option value="select" ${f.type === 'select' ? 'selected' : ''}>Pilihan</option>
                        </select>
                    </div>
                    <div class="col-span-3 flex items-center justify-end gap-1">
                        <button type="button" onclick="insertSnippet('{{' + '${escHtml(f.key)}' + '}}')" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[10px] font-bold cursor-pointer">Sisip</button>
                        <button type="button" onclick="removeFieldRow(${idx})" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold cursor-pointer">✕</button>
                    </div>
                    ${f.type === 'select' ? `
                        <div class="col-span-12">
                            <input type="text" value="${escHtml(f.options || '')}" placeholder="Opsi pilihan dipisah koma, misal: Kelas I, Kelas II, Kelas III"
                                   onchange="updateFieldProp(${idx}, 'options', this.value)"
                                   class="w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-[11px] outline-none">
                        </div>
                    ` : `
                        <div class="col-span-12">
                            <input type="text" value="${escHtml(f.default_value || '')}" placeholder="Nilai default (opsional)"
                                   onchange="updateFieldProp(${idx}, 'default_value', this.value)"
                                   class="w-full px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-[11px] outline-none">
                        </div>
                    `}
                `;
                container.appendChild(row);
            });

            if (!currentFields.length) {
                container.innerHTML = '<p class="text-xs text-slate-400 text-center py-2">Belum ada field isian. Klik "+ Tambah Field" atau ketik <code>{{nama_field}}</code> di isi surat.</p>';
            }

            let pillHtml = '<span class="font-bold text-indigo-900 mr-1">Klik Sisipkan Variabel:</span>';
            currentFields.forEach(f => {
                if (!f.key) return;
                pillHtml += `<button type="button" onclick="insertSnippet('{{${escHtml(f.key)}}}')" class="px-2 py-0.5 rounded-md bg-white hover:bg-indigo-600 hover:text-white border border-indigo-200 text-indigo-700 font-mono font-bold cursor-pointer transition-colors">{{${escHtml(f.key)}}}</button>`;
            });
            ['nomor_surat', 'tanggal_surat', 'tujuan', 'perihal'].forEach(sysVar => {
                pillHtml += `<button type="button" onclick="insertSnippet('{{${sysVar}}}')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-700 hover:text-white text-slate-700 font-mono cursor-pointer transition-colors">{{${sysVar}}}</button>`;
            });
            const srcEl = document.getElementById('tpl_target_source');
            const srcVal = srcEl ? srcEl.value : 'none';
            if (srcVal === 'siswa') {
                pillHtml += '<span class="ml-1 font-bold text-emerald-800">Auto Siswa:</span>';
                ['nama_siswa', 'nis_nisn', 'ttl', 'kelas', 'nama_ortu', 'unit_sekolah', 'tahun_pelajaran', 'alamat'].forEach(sv => {
                    pillHtml += `<button type="button" onclick="insertSnippet('{{${sv}}}')" class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-600 hover:text-white border border-emerald-200 text-emerald-800 font-mono cursor-pointer transition-colors">{{${sv}}}</button>`;
                });
            } else if (srcVal === 'pegawai') {
                pillHtml += '<span class="ml-1 font-bold text-emerald-800">Auto Guru/Staf:</span>';
                ['nama_pegawai', 'nama_guru', 'jabatan', 'niy', 'nik', 'ttl', 'unit_tugas', 'alamat'].forEach(pv => {
                    pillHtml += `<button type="button" onclick="insertSnippet('{{${pv}}}')" class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-600 hover:text-white border border-emerald-200 text-emerald-800 font-mono cursor-pointer transition-colors">{{${pv}}}</button>`;
                });
            }
            pills.innerHTML = pillHtml;
            document.getElementById('tpl_fields_json').value = JSON.stringify(currentFields);
        }

        window.onTplTargetSourceChanged = function() {
            const src = document.getElementById('tpl_target_source')?.value || 'none';
            const btn = document.getElementById('btnLoadPresetSubjectFields');
            if (btn) btn.classList.toggle('hidden', src !== 'siswa' && src !== 'pegawai');
            renderFieldRows();
        };

        window.loadSubjectPresetFields = function() {
            const src = document.getElementById('tpl_target_source')?.value || 'none';
            const presets = src === 'siswa' ? [
                { key: 'nama_siswa', label: 'Nama Lengkap Siswa', type: 'text', placeholder: 'Otomatis dari pilih siswa', default_value: '', options: '', required: true },
                { key: 'nis_nisn', label: 'NIS / NISN', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'ttl', label: 'Tempat, Tanggal Lahir', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'kelas', label: 'Kelas / Rombel', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'nama_ortu', label: 'Nama Orang Tua / Wali', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'unit_sekolah', label: 'Unit Sekolah', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'tahun_pelajaran', label: 'Tahun Pelajaran', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
            ] : (src === 'pegawai' ? [
                { key: 'nama_pegawai', label: 'Nama Guru / Pegawai', type: 'text', placeholder: 'Otomatis dari pilih guru/pegawai', default_value: '', options: '', required: true },
                { key: 'jabatan', label: 'Jabatan', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'niy', label: 'NIY / NIP', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'ttl', label: 'Tempat, Tanggal Lahir', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'unit_tugas', label: 'Unit Tugas', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
                { key: 'alamat', label: 'Alamat', type: 'text', placeholder: 'Otomatis', default_value: '', options: '', required: false },
            ] : []);

            const existingKeys = new Set(currentFields.map(f => String(f.key || '')));
            presets.forEach(p => {
                if (!existingKeys.has(p.key)) currentFields.push(p);
            });
            renderFieldRows();
        };

        window.addTemplateFieldRow = function() {
            const n = currentFields.length + 1;
            currentFields.push({ key: 'isian_' + n, label: 'Isian ' + n, type: 'text', placeholder: '', default_value: '', options: '', required: false });
            renderFieldRows();
        };

        window.updateFieldProp = function(idx, prop, val) {
            if (!currentFields[idx]) return;
            if (prop === 'key') {
                val = slugifyKey(val) || ('field_' + (idx + 1));
            }
            if (prop === 'label' && (!currentFields[idx].key || currentFields[idx].key.startsWith('isian_'))) {
                const autoKey = slugifyKey(val);
                if (autoKey) currentFields[idx].key = autoKey;
            }
            currentFields[idx][prop] = val;
            renderFieldRows();
        };

        window.removeFieldRow = function(idx) {
            currentFields.splice(idx, 1);
            renderFieldRows();
        };

        window.autoDetectTemplateFields = function() {
            const text = (document.getElementById('tpl_isi_template').value || '') + ' ' + (document.getElementById('tpl_def_perihal').value || '');
            const matches = [...text.matchAll(/\{\{([a-zA-Z0-9_]+)\}\}/g)].map(m => m[1]);
            const skip = new Set(['nomor_surat', 'tanggal_surat', 'unit', 'perihal', 'tujuan', 'penandatangan']);
            const existingKeys = new Set(currentFields.map(f => f.key));
            let added = 0;
            matches.forEach(k => {
                if (skip.has(k) || existingKeys.has(k)) return;
                existingKeys.add(k);
                const lbl = k.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                currentFields.push({ key: k, label: lbl, type: 'text', placeholder: '', default_value: '', options: '', required: false });
                added++;
            });
            renderFieldRows();
            if (added === 0) {
                alert('Tidak ditemukan {{variabel}} baru di dalam teks.');
            }
        };

        window.insertSnippet = function(snippet) {
            const ta = document.getElementById('tpl_isi_template');
            const start = ta.selectionStart || 0;
            const end = ta.selectionEnd || 0;
            const before = ta.value.slice(0, start);
            const after = ta.value.slice(end);
            ta.value = before + snippet + after;
            ta.focus();
            ta.selectionStart = ta.selectionEnd = start + snippet.length;
            window.renderTemplateLivePreview();
        };

        const tplJenisList = <?= json_encode(array_map(static function ($j) {
            return [
                'id'     => (string)$j['id'],
                'kode'   => strtoupper(trim((string)$j['kode_surat'])),
                'nama'   => (string)$j['nama_jenis'],
                'format' => (string)($j['format_nomor'] ?? '{no}/{kode}/{unit}/{romawi}/{tahun}'),
            ];
        }, $jenisList ?? []), JSON_UNESCAPED_UNICODE) ?>;

        window.autoSuggestJenisFromTplName = function() {
            const sel = document.getElementById('tpl_jenis_id');
            if (!sel || sel.value !== '') return;
            const txt = ((document.getElementById('tpl_nama')?.value || '') + ' ' + (document.getElementById('ly_judul_surat')?.value || '')).toLowerCase();
            if (!txt.trim()) return;
            const rules = [
                ['keterangan', 'KET'],
                ['surat tugas', 'ST'],
                ['penugasan', 'ST'],
                ['undangan', 'UND'],
                ['keputusan', 'SK'],
                ['edaran', 'SE'],
                ['permohonan', 'SP'],
                ['pengantar', 'SP'],
                ['kerjasama', 'MOU'],
                ['kesepahaman', 'MOU'],
                ['mou', 'MOU'],
            ];
            for (const [kw, kode] of rules) {
                if (txt.includes(kw)) {
                    const hit = tplJenisList.find(j => j.kode === kode);
                    if (hit) {
                        sel.value = hit.id;
                        return;
                    }
                }
            }
            const direct = tplJenisList.find(j => j.nama && txt.includes(j.nama.toLowerCase()));
            if (direct) sel.value = direct.id;
        };

        window.renderTemplateLivePreview = function() {
            const paper = document.getElementById('livePreviewPaper');
            const viewport = document.getElementById('livePreviewViewport');
            if (!paper || !viewport) return;

            const isA4 = currentLayout.paper_size === 'A4';
            const paperWidthMm = isA4 ? 210 : 215;
            const paperHeightMm = isA4 ? 297 : 330;
            paper.style.width = paperWidthMm + 'mm';
            paper.style.minHeight = paperHeightMm + 'mm';
            document.getElementById('previewPaperBadge').textContent = isA4 ? 'A4 (210×297mm)' : 'F4 (215×330mm)';

            const unitKey = document.getElementById('previewUnitSelector').value;
            const kop = kopMap[unitKey] || Object.values(kopMap)[0] || {};
            const isi = document.getElementById('tpl_isi_template').value || '';
            const perihal = document.getElementById('tpl_def_perihal').value || document.getElementById('tpl_nama').value || 'Perihal Surat Keluar';
            const lamp = document.getElementById('tpl_def_lampiran').value || '-';
            const selJenisId = document.getElementById('tpl_jenis_id')?.value || '';
            const jObj = tplJenisList.find(j => j.id === String(selJenisId));
            const previewKode = jObj ? jObj.kode : 'SRT';
            const previewFmt = (jObj && jObj.format) ? jObj.format : '{no}/{kode}/{unit}/{romawi}/{tahun}';
            const romawiArr = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
            const nowDt = new Date();
            const previewNomor = previewFmt
                .replace(/\{no\}/g, '001')
                .replace(/\{kode\}/g, previewKode)
                .replace(/\{unit\}/g, kop.kode_unit || 'BIP')
                .replace(/\{romawi\}/g, romawiArr[nowDt.getMonth()] || 'I')
                .replace(/\{bulan\}/g, String(nowDt.getMonth() + 1).padStart(2, '0'))
                .replace(/\{tahun\}/g, String(nowDt.getFullYear()));

            paper.innerHTML = window.buildLetterPaperHTML(currentLayout, kop, {
                nomor_surat: previewNomor,
                perihal: perihal,
                lampiran_ket: lamp,
                isi: isi,
                tanggal_indo: nowDt.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }),
            });

            // Scale agar pas rapi dengan lebar kolom kanan
            paper.style.transform = 'scale(1)';
            const targetW = viewport.clientWidth;
            const paperPxW = paper.offsetWidth || 812;
            const scale = Math.min(1, targetW / paperPxW);
            paper.style.transform = `scale(${scale})`;
            viewport.style.height = Math.ceil((paper.offsetHeight || 1100) * scale) + 'px';

            document.getElementById('tpl_layout_json').value = JSON.stringify(currentLayout);
            document.getElementById('tpl_fields_json').value = JSON.stringify(currentFields);
        };

        document.getElementById('templateDesignerForm').addEventListener('submit', function() {
            document.getElementById('tpl_layout_json').value = JSON.stringify(currentLayout);
            document.getElementById('tpl_fields_json').value = JSON.stringify(currentFields);
        });

        syncControlsFromLayout();
        renderFieldRows();
        window.renderTemplateLivePreview();
        window.addEventListener('resize', window.renderTemplateLivePreview);
    })();
    </script>
<?php endif; ?>
