<?php
/**
 * Buku Nilai Per Kelas - View Utama
 * Modul Kelola Perangkat Pembelajaran (Administrasi Pembelajaran)
 */
$baseQueryArr = array_filter([
    'ta'       => $filter_ta ?: null,
    'semester' => $filter_semester ?: null,
    'guru_id'  => !$is_personal && $filter_guru_id ? $filter_guru_id : null,
    'unit'     => $filter_unit !== '' ? $filter_unit : null,
], static fn($v) => $v !== null && $v !== '');

$buildTabUrl = static function (string $kelas, string $mapel = '') use ($baseQueryArr): string {
    $q = $baseQueryArr;
    $q['kelas'] = $kelas;
    if ($mapel !== '') {
        $q['mapel'] = $mapel;
    }
    return url('kelola-perangkat-pembelajaran/buku-nilai?' . http_build_query($q));
};

$activeQueryStr = '';
if ($active_tab && $active_mapel) {
    $aq = $baseQueryArr;
    $aq['kelas'] = $active_tab['nama_kelas'];
    $aq['mapel'] = $active_mapel['mata_pelajaran'];
    $activeQueryStr = http_build_query($aq);
}
?>
<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white flex items-center justify-center shadow-lg shadow-emerald-600/20 shrink-0">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                </svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Administrasi Pembelajaran
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        Form Penilaian Otomatis dari TP RPP
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Buku Nilai Per Kelas</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Rekap &amp; input nilai siswa per kelas yang diampu berdasarkan <strong>Tujuan Pembelajaran (TP)</strong> pada setiap dokumen RPP / Modul Ajar.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <?php if ($active_tab && $active_mapel): ?>
                <a href="<?= url('kelola-perangkat-pembelajaran/buku-nilai/cetak?' . $activeQueryStr) ?>" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition-colors">
                    🖨️ Cetak Buku Nilai
                </a>
                <a href="<?= url('kelola-perangkat-pembelajaran/buku-nilai/export?' . $activeQueryStr) ?>" data-no-pjax
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition-colors">
                    📊 Export Excel
                </a>
            <?php endif; ?>
            <a href="<?= url('kelola-perangkat-pembelajaran/rpp') ?>"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 border border-primary-200 text-xs font-bold transition-colors">
                📘 Kelola RPP / TP
            </a>
        </div>
    </div>

    <!-- Filter Bar (TA, Semester, Unit, Guru) -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
        <form method="GET" action="<?= url('kelola-perangkat-pembelajaran/buku-nilai') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Tahun Ajaran</label>
                <select name="ta" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:border-primary-500">
                    <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= (int)$ta['id'] ?>" <?= (int)$ta['id'] === (int)$filter_ta ? 'selected' : '' ?>>
                            <?= e($ta['nama_tahun'] ?? ($ta['nama'] ?? ($ta['tahun_ajaran'] ?? ('TA #' . $ta['id'])))) ?> <?= !empty($ta['is_active']) ? '(Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Semester</label>
                <select name="semester" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:border-primary-500">
                    <option value="Ganjil" <?= $filter_semester === 'Ganjil' ? 'selected' : '' ?>>Semester Ganjil</option>
                    <option value="Genap" <?= $filter_semester === 'Genap' ? 'selected' : '' ?>>Semester Genap</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Unit / Jenjang</label>
                <select name="unit" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:border-primary-500">
                    <option value="">Semua Unit</option>
                    <?php foreach ($unit_list as $uKey => $uOpt):
                        $uCode = is_array($uOpt) ? (string)($uOpt['alias'] ?? $uKey) : (string)$uOpt;
                        $uLabel = is_array($uOpt) ? (string)($uOpt['name'] ?? $uCode) : (string)$uOpt;
                    ?>
                        <option value="<?= e($uCode) ?>" <?= strtoupper($filter_unit) === strtoupper($uCode) ? 'selected' : '' ?>><?= e($uLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Guru Pengampu</label>
                <?php if ($is_personal): ?>
                    <div class="px-3 py-2 rounded-xl border border-indigo-200 bg-indigo-50 text-xs font-extrabold text-indigo-900 truncate">
                        <?php
                        $myName = Auth::name() ?: 'Guru';
                        foreach ($guru_options as $go) {
                            if ((int)$go['id'] === (int)$filter_guru_id) {
                                $myName = $go['nama_lengkap'];
                                break;
                            }
                        }
                        echo e($myName);
                        ?>
                    </div>
                <?php else: ?>
                    <select name="guru_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:border-primary-500">
                        <option value="">Semua Guru Mengajar</option>
                        <?php foreach ($guru_options as $go): ?>
                            <option value="<?= (int)$go['id'] ?>" <?= (int)$go['id'] === (int)$filter_guru_id ? 'selected' : '' ?>>
                                <?= e($go['nama_lengkap']) ?><?= (int)$go['jml_kelas_ajar'] > 0 ? ' (' . (int)$go['jml_kelas_ajar'] . ' kls)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer transition-colors">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    <?php if (empty($kelas_tabs)): ?>
        <!-- Empty State: Belum Ada Kelas yang Diampu -->
        <div class="bg-white rounded-3xl p-10 border border-slate-200/80 text-center space-y-3">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl">📚</div>
            <h3 class="text-base font-extrabold text-slate-800">Belum Ada Kelas yang Diampu</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Tab kelas muncul otomatis dari data <strong>Penugasan Mengajar</strong>, <strong>Jadwal Pelajaran aktif</strong>, atau dokumen <strong>RPP</strong> yang sudah dibuat pada Tahun Ajaran &amp; Semester ini.
            </p>
            <div class="pt-2 flex flex-wrap justify-center gap-2">
                <a href="<?= url('kelola-perangkat-pembelajaran/rpp') ?>" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold">
                    Buka RPP / Modul Ajar
                </a>
                <a href="<?= url('kelola-perangkat-pembelajaran/jadwal') ?>" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Lihat Jadwal Pelajaran
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- TAB KELAS YANG DIAMPU -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 pt-4 pb-3 border-b border-slate-100 bg-slate-50/70">
                <div class="flex items-center justify-between gap-2 mb-2.5">
                    <span class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                        🏫 Tab Kelas yang Diampu (<?= count($kelas_tabs) ?> Kelas)
                    </span>
                    <span class="text-[11px] text-slate-400">Klik tab kelas untuk membuka buku nilai</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($kelas_tabs as $tab):
                        $isCurrentTab = ($active_tab && $tab['kelas_norm'] === $active_tab['kelas_norm']);
                    ?>
                        <a href="<?= $buildTabUrl($tab['nama_kelas']) ?>"
                           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition-all <?= $isCurrentTab
                               ? 'bg-primary-600 text-white border-primary-600 shadow-sm shadow-primary-600/20'
                               : 'bg-white text-slate-700 border-slate-200 hover:border-primary-300 hover:bg-primary-50/50' ?>">
                            <span>Kelas <?= e($tab['nama_kelas']) ?></span>
                            <?php if ($tab['unit'] !== ''): ?>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold <?= $isCurrentTab ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' ?>">
                                    <?= e($tab['unit']) ?>
                                </span>
                            <?php endif; ?>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold <?= $isCurrentTab ? 'bg-emerald-400/25 text-emerald-100' : 'bg-emerald-50 text-emerald-700' ?>">
                                <?= (int)$tab['siswa_count'] ?> siswa
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Sub-Tabs Mata Pelajaran di Dalam Kelas Aktif -->
            <?php if ($active_tab && !empty($active_tab['mapels'])): ?>
                <div class="px-5 py-3 bg-white border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold text-slate-400 uppercase mr-1">Mata Pelajaran:</span>
                        <?php foreach ($active_tab['mapels'] as $mp):
                            $isCurrentMp = ($active_mapel && $mp['mapel_norm'] === $active_mapel['mapel_norm']);
                        ?>
                            <a href="<?= $buildTabUrl($active_tab['nama_kelas'], $mp['mata_pelajaran']) ?>"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all <?= $isCurrentMp
                                   ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                                   : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-indigo-50 hover:border-indigo-200' ?>">
                                <span>📖 <?= e($mp['mata_pelajaran']) ?></span>
                                <?php if (!$is_personal && !empty($mp['guru_nama']) && $filter_guru_id <= 0): ?>
                                    <span class="text-[10px] <?= $isCurrentMp ? 'text-indigo-200' : 'text-slate-400' ?>">• <?= e($mp['guru_nama']) ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($active_mapel && !empty($active_mapel['guru_nama'])): ?>
                        <div class="text-xs text-slate-500">
                            Guru Pengampu: <strong class="text-slate-800"><?= e($active_mapel['guru_nama']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- KPI Ringkasan Kelas & Mapel Aktif -->
            <div class="p-5 grid grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50/40 border-b border-slate-100">
                <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80">
                    <div class="text-[11px] font-bold text-slate-400 uppercase">Jumlah Siswa</div>
                    <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= number_format($kpi['total_siswa']) ?></div>
                    <div class="text-[11px] text-slate-500">Kelas <?= e($active_tab['nama_kelas'] ?? '-') ?></div>
                </div>
                <div class="bg-white rounded-2xl p-3.5 border border-indigo-200/80">
                    <div class="text-[11px] font-bold text-indigo-600 uppercase">Kolom TP (dari RPP)</div>
                    <div class="text-2xl font-extrabold text-indigo-700 mt-0.5"><?= number_format($kpi['total_tp']) ?> TP</div>
                    <div class="text-[11px] text-slate-500">Dari <?= (int)$rpp_count ?> dokumen RPP</div>
                </div>
                <div class="bg-white rounded-2xl p-3.5 border border-sky-200/80">
                    <div class="text-[11px] font-bold text-sky-600 uppercase">Rata-Rata Kelas</div>
                    <div class="text-2xl font-extrabold text-sky-700 mt-0.5" id="bn_kpi_avg"><?= $kpi['rata_kelas'] !== null ? number_format($kpi['rata_kelas'], 1) : '-' ?></div>
                    <div class="text-[11px] text-slate-500"><span id="bn_kpi_dinilai"><?= (int)$kpi['dinilai_cnt'] ?></span> / <?= (int)$kpi['total_siswa'] ?> siswa dinilai</div>
                </div>
                <div class="bg-white rounded-2xl p-3.5 border border-emerald-200/80">
                    <div class="text-[11px] font-bold text-emerald-600 uppercase">Ketuntasan (KKM <span id="bn_kpi_kkm_lbl"><?= (int)$kkm ?></span>)</div>
                    <div class="text-2xl font-extrabold text-emerald-700 mt-0.5" id="bn_kpi_tuntas_pct"><?= number_format($kpi['tuntas_pct'], 1) ?>%</div>
                    <div class="text-[11px] text-slate-500"><span id="bn_kpi_tuntas_cnt"><?= (int)$kpi['tuntas_cnt'] ?></span> siswa tuntas</div>
                </div>
            </div>

            <!-- Keterangan Daftar TP dari RPP -->
            <div class="p-5 border-b border-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">📋 Daftar Tujuan Pembelajaran (TP) dari RPP</h3>
                        <p class="text-xs text-slate-500">
                            <?php if ($tp_match_mode === 'exact'): ?>
                                Menampilkan TP langsung dari RPP kelas <strong><?= e($active_tab['nama_kelas']) ?></strong> — <?= e($active_mapel['mata_pelajaran']) ?>.
                            <?php elseif ($tp_match_mode === 'same_guru_grade'): ?>
                                Otomatis mengambil TP dari RPP mapel <strong><?= e($active_mapel['mata_pelajaran']) ?></strong> pada tingkat kelas paralel yang sama milik guru pengampu.
                            <?php elseif ($tp_match_mode === 'same_mapel_grade'): ?>
                                Otomatis mengambil TP dari RPP mapel <strong><?= e($active_mapel['mata_pelajaran']) ?></strong> pada tingkat &amp; unit yang sama.
                            <?php else: ?>
                                Belum ditemukan dokumen RPP untuk kelas &amp; mata pelajaran ini pada semester terpilih.
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if (empty($tp_columns)): ?>
                        <a href="<?= url('kelola-perangkat-pembelajaran/rpp') ?>" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                            + Buat RPP Sekarang
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($tp_columns)): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                        <?php foreach ($tp_columns as $col): ?>
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded-lg bg-indigo-600 text-white text-[10px] font-extrabold"><?= e($col['tp_kode']) ?></span>
                                        <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-[10px] font-semibold text-slate-500">RPP #<?= (int)$col['rpp_id'] ?></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase <?= $col['rpp_status'] === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                            <?= e($col['rpp_status']) ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-800 font-semibold leading-snug"><?= e($col['tp_label']) ?></p>
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <a href="<?= url('kelola-perangkat-pembelajaran/rpp/detail/' . (int)$col['rpp_id']) ?>" target="_blank"
                                       class="text-[10.5px] font-bold text-primary-600 hover:underline">
                                        Lihat RPP ↗
                                    </a>
                                    <?php if ($can_edit && !empty($student_rows)): ?>
                                        <button type="button" onclick="fillColumnMass('<?= e($col['col_key']) ?>', '<?= e($col['tp_kode']) ?>')"
                                                class="px-2 py-0.5 rounded-lg bg-white hover:bg-indigo-50 border border-slate-200 text-[10px] font-bold text-slate-600 hover:text-indigo-700 cursor-pointer">
                                            Isi Massal
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                        ⚠️ Belum ada RPP untuk <strong><?= e($active_mapel['mata_pelajaran'] ?? '-') ?></strong> di tingkat kelas <strong><?= e($active_tab['nama_kelas'] ?? '-') ?></strong> (Semester <?= e($filter_semester) ?>).
                        Silakan buat RPP terlebih dahulu di menu <strong>RPP / Modul Ajar</strong> agar kolom penilaian TP otomatis muncul di sini. Anda tetap bisa mengisi nilai <strong>STS / SAS</strong> sementara.
                    </div>
                <?php endif; ?>
            </div>

            <!-- FORM TABEL BUKU NILAI PER SISWA -->
            <form method="POST" action="<?= url('kelola-perangkat-pembelajaran/buku-nilai/save') ?>" id="formBukuNilai" class="p-5 space-y-4">
                <?= CSRF::field() ?>
                <input type="hidden" name="tahun_akademik_id" value="<?= (int)$filter_ta ?>">
                <input type="hidden" name="semester" value="<?= e($filter_semester) ?>">
                <input type="hidden" name="filter_guru_id" value="<?= (int)$filter_guru_id ?>">
                <input type="hidden" name="filter_unit" value="<?= e($filter_unit) ?>">
                <input type="hidden" name="guru_id" value="<?= (int)($active_mapel['guru_id'] ?? $filter_guru_id) ?>">
                <input type="hidden" name="unit" value="<?= e($active_tab['unit'] ?? '') ?>">
                <input type="hidden" name="nama_kelas" value="<?= e($active_tab['nama_kelas'] ?? '') ?>">
                <input type="hidden" name="mata_pelajaran" value="<?= e($active_mapel['mata_pelajaran'] ?? '') ?>">
                <?php foreach ($tp_columns as $col): ?>
                    <input type="hidden" name="tp_meta[<?= e($col['col_key']) ?>][kode]" value="<?= e($col['tp_kode']) ?>">
                    <input type="hidden" name="tp_meta[<?= e($col['col_key']) ?>][label]" value="<?= e($col['tp_label']) ?>">
                <?php endforeach; ?>

                <!-- Toolbar Pengaturan KKM & Simpan -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700">
                            <span>KKTP / KKM:</span>
                            <input type="number" name="kkm" id="bn_kkm" value="<?= (int)$kkm ?>" min="1" max="100"
                                   oninput="recalcAllBukuNilaiRows()"
                                   <?= $can_edit ? '' : 'readonly' ?>
                                   class="w-16 px-2 py-1 rounded-lg border border-slate-300 bg-white text-center font-mono font-extrabold text-indigo-700 outline-none focus:border-indigo-500">
                        </label>
                        <input type="text" id="bn_search_siswa" oninput="filterBukuNilaiSiswa()" placeholder="🔍 Cari nama siswa / NIS..."
                               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs outline-none focus:border-primary-500 w-56">
                    </div>

                    <?php if ($can_edit && !empty($student_rows)): ?>
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm cursor-pointer transition-colors">
                            💾 Simpan Buku Nilai
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (empty($student_rows)): ?>
                    <div class="py-12 text-center text-slate-400 text-xs border border-dashed border-slate-200 rounded-2xl">
                        Belum ada data siswa aktif pada kelas <strong><?= e($active_tab['nama_kelas'] ?? '-') ?></strong> di modul Kelola Siswa.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="w-full text-left border-collapse text-xs" id="tblBukuNilai">
                            <thead>
                                <tr class="bg-slate-800 text-white text-[11px] font-bold uppercase">
                                    <th class="py-3 px-3 text-center w-10 sticky left-0 z-20 bg-slate-800">No</th>
                                    <th class="py-3 px-3 min-w-[200px] sticky left-10 z-20 bg-slate-800 border-r border-slate-700">Nama Siswa</th>
                                    <th class="py-3 px-2 text-center w-10">L/P</th>
                                    <?php foreach ($tp_columns as $col): ?>
                                        <th class="py-2.5 px-2 text-center min-w-[88px] bg-indigo-900/90 border-l border-indigo-800" title="<?= e($col['tp_label']) ?>">
                                            <div class="font-extrabold text-indigo-200"><?= e($col['tp_kode']) ?></div>
                                            <div class="text-[9.5px] font-normal text-indigo-300/90 truncate max-w-[96px] mx-auto"><?= e($col['tp_short']) ?></div>
                                        </th>
                                    <?php endforeach; ?>
                                    <th class="py-3 px-2.5 text-center min-w-[74px] bg-slate-700">Rata TP</th>
                                    <th class="py-3 px-2 text-center min-w-[78px] bg-sky-900/80" title="Sumatif Tengah Semester (Opsional)">STS</th>
                                    <th class="py-3 px-2 text-center min-w-[78px] bg-sky-900/80" title="Sumatif Akhir Semester (Opsional)">SAS</th>
                                    <th class="py-3 px-2.5 text-center min-w-[76px] bg-emerald-800">Akhir</th>
                                    <th class="py-3 px-2 text-center w-14 bg-emerald-900">Pred</th>
                                    <th class="py-3 px-2.5 text-center min-w-[92px] bg-emerald-900">Status</th>
                                    <th class="py-3 px-3 min-w-[160px]">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <?php foreach ($student_rows as $idx => $row):
                                    $s = $row['siswa'];
                                    $sid = (int)$s['id'];
                                    $scores = $row['scores'];
                                    $rekap = $row['rekap'];
                                    $sum = $row['summary'];
                                ?>
                                    <tr class="hover:bg-slate-50/80 bn-student-row" data-siswa-name="<?= e(strtolower($s['nama_siswa'] . ' ' . ($s['nis'] ?? '') . ' ' . ($s['nisn'] ?? ''))) ?>">
                                        <td class="py-2.5 px-3 text-center font-bold text-slate-400 sticky left-0 z-10 bg-white"><?= $idx + 1 ?></td>
                                        <td class="py-2.5 px-3 sticky left-10 z-10 bg-white border-r border-slate-100">
                                            <div class="font-extrabold text-slate-900 leading-tight"><?= e($s['nama_siswa']) ?></div>
                                            <div class="text-[10px] text-slate-400 font-mono">NIS: <?= e($s['nis'] ?: ($s['nisn'] ?: '-')) ?></div>
                                        </td>
                                        <td class="py-2.5 px-2 text-center font-bold text-slate-500"><?= e($s['jenis_kelamin'] ?: '-') ?></td>
                                        <?php foreach ($tp_columns as $col):
                                            $ck = $col['col_key'];
                                            $val = $scores[$ck] ?? null;
                                            $valStr = $val !== null ? rtrim(rtrim(number_format((float)$val, 2, '.', ''), '0'), '.') : '';
                                        ?>
                                            <td class="py-1.5 px-1.5 text-center border-l border-slate-100">
                                                <input type="number" step="0.5" min="0" max="100"
                                                       name="nilai[<?= $sid ?>][<?= e($ck) ?>]"
                                                       value="<?= e($valStr) ?>"
                                                       data-col-key="<?= e($ck) ?>"
                                                       oninput="recalcBukuNilaiRow(this.closest('tr'))"
                                                       onkeydown="handleBukuNilaiKeydown(event, this)"
                                                       <?= $can_edit ? '' : 'readonly' ?>
                                                       placeholder="-"
                                                       class="w-16 px-1.5 py-1.5 rounded-lg border text-center font-mono font-bold text-xs outline-none focus:ring-2 focus:ring-indigo-400/40 focus:border-indigo-500 bn-tp-input <?= $val !== null ? ((float)$val < $kkm ? 'border-rose-300 bg-rose-50/60 text-rose-700' : 'border-emerald-300 bg-emerald-50/50 text-emerald-800') : 'border-slate-200 bg-slate-50/60 text-slate-800' ?>">
                                            </td>
                                        <?php endforeach; ?>

                                        <td class="py-2 px-2 text-center font-mono font-extrabold text-slate-700 bg-slate-50/60 bn-avg-tp">
                                            <?= $sum['avg_tp'] !== null ? number_format($sum['avg_tp'], 1) : '-' ?>
                                        </td>
                                        <td class="py-1.5 px-1.5 text-center bg-sky-50/30">
                                            <?php $stsStr = $rekap['nilai_sts'] !== null ? rtrim(rtrim(number_format((float)$rekap['nilai_sts'], 2, '.', ''), '0'), '.') : ''; ?>
                                            <input type="number" step="0.5" min="0" max="100"
                                                   name="nilai_sts[<?= $sid ?>]"
                                                   value="<?= e($stsStr) ?>"
                                                   data-col-key="sts"
                                                   oninput="recalcBukuNilaiRow(this.closest('tr'))"
                                                   onkeydown="handleBukuNilaiKeydown(event, this)"
                                                   <?= $can_edit ? '' : 'readonly' ?>
                                                   placeholder="-"
                                                   class="w-16 px-1.5 py-1.5 rounded-lg border border-sky-200 bg-white text-center font-mono font-bold text-xs text-sky-900 outline-none focus:border-sky-500 bn-sts-input">
                                        </td>
                                        <td class="py-1.5 px-1.5 text-center bg-sky-50/30">
                                            <?php $sasStr = $rekap['nilai_sas'] !== null ? rtrim(rtrim(number_format((float)$rekap['nilai_sas'], 2, '.', ''), '0'), '.') : ''; ?>
                                            <input type="number" step="0.5" min="0" max="100"
                                                   name="nilai_sas[<?= $sid ?>]"
                                                   value="<?= e($sasStr) ?>"
                                                   data-col-key="sas"
                                                   oninput="recalcBukuNilaiRow(this.closest('tr'))"
                                                   onkeydown="handleBukuNilaiKeydown(event, this)"
                                                   <?= $can_edit ? '' : 'readonly' ?>
                                                   placeholder="-"
                                                   class="w-16 px-1.5 py-1.5 rounded-lg border border-sky-200 bg-white text-center font-mono font-bold text-xs text-sky-900 outline-none focus:border-sky-500 bn-sas-input">
                                        </td>
                                        <td class="py-2 px-2 text-center font-mono font-black text-sm bg-emerald-50/40 bn-nilai-akhir <?= $sum['tuntas'] === false ? 'text-rose-700' : 'text-emerald-800' ?>">
                                            <?= $sum['nilai_akhir'] !== null ? number_format($sum['nilai_akhir'], 1) : '-' ?>
                                        </td>
                                        <td class="py-2 px-2 text-center bn-predikat">
                                            <?php if ($sum['predikat'] !== '-'): ?>
                                                <span class="px-2 py-0.5 rounded-md font-extrabold text-[11px] <?= $sum['predikat'] === 'A' ? 'bg-emerald-100 text-emerald-800' : ($sum['predikat'] === 'B' ? 'bg-sky-100 text-sky-800' : ($sum['predikat'] === 'C' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800')) ?>">
                                                    <?= e($sum['predikat']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-slate-300">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 px-2 text-center bn-status">
                                            <?php if ($sum['tuntas'] === true): ?>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Tuntas</span>
                                            <?php elseif ($sum['tuntas'] === false): ?>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">Remedial</span>
                                            <?php else: ?>
                                                <span class="text-slate-300">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-1.5 px-2">
                                            <input type="text" name="catatan[<?= $sid ?>]" value="<?= e($rekap['catatan']) ?>"
                                                   <?= $can_edit ? '' : 'readonly' ?>
                                                   placeholder="Catatan singkat..."
                                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white text-[11px] outline-none focus:border-primary-500">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($can_edit): ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <p class="text-[11px] text-slate-500">
                                💡 <strong>Tips cepat:</strong> Tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-300 font-mono text-[10px]">Enter</kbd> atau panah <strong>↓ / ↑</strong> untuk pindah langsung ke siswa berikutnya pada kolom TP yang sama.
                            </p>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm cursor-pointer transition-colors">
                                💾 Simpan Semua Nilai Kelas <?= e($active_tab['nama_kelas']) ?>
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
function getBnKkm() {
    var el = document.getElementById('bn_kkm');
    var v = parseFloat(el ? el.value : 75);
    return (!isNaN(v) && v >= 1 && v <= 100) ? v : 75;
}

function parseBnNum(raw) {
    if (raw === null || raw === undefined) return null;
    var s = String(raw).trim().replace(',', '.');
    if (s === '') return null;
    var n = parseFloat(s);
    if (isNaN(n)) return null;
    return Math.max(0, Math.min(100, n));
}

function styleBnInput(inp, kkm) {
    var v = parseBnNum(inp.value);
    inp.classList.remove('border-rose-300', 'bg-rose-50/60', 'text-rose-700', 'border-emerald-300', 'bg-emerald-50/50', 'text-emerald-800', 'border-slate-200', 'bg-slate-50/60', 'text-slate-800');
    if (v === null) {
        inp.classList.add('border-slate-200', 'bg-slate-50/60', 'text-slate-800');
    } else if (v < kkm) {
        inp.classList.add('border-rose-300', 'bg-rose-50/60', 'text-rose-700');
    } else {
        inp.classList.add('border-emerald-300', 'bg-emerald-50/50', 'text-emerald-800');
    }
}

function recalcBukuNilaiRow(tr, skipKpi) {
    if (!tr) return;
    var kkm = getBnKkm();
    var tpVals = [];
    tr.querySelectorAll('.bn-tp-input').forEach(function (inp) {
        styleBnInput(inp, kkm);
        var v = parseBnNum(inp.value);
        if (v !== null) tpVals.push(v);
    });

    var avgTp = tpVals.length ? (tpVals.reduce(function (a, b) { return a + b; }, 0) / tpVals.length) : null;
    var stsInp = tr.querySelector('.bn-sts-input');
    var sasInp = tr.querySelector('.bn-sas-input');
    var sts = stsInp ? parseBnNum(stsInp.value) : null;
    var sas = sasInp ? parseBnNum(sasInp.value) : null;

    var parts = [];
    if (avgTp !== null) parts.push(avgTp);
    if (sts !== null) parts.push(sts);
    if (sas !== null) parts.push(sas);

    var akhir = parts.length ? (parts.reduce(function (a, b) { return a + b; }, 0) / parts.length) : null;

    var avgEl = tr.querySelector('.bn-avg-tp');
    if (avgEl) avgEl.textContent = avgTp !== null ? avgTp.toFixed(1) : '-';

    var akhirEl = tr.querySelector('.bn-nilai-akhir');
    var predEl = tr.querySelector('.bn-predikat');
    var statEl = tr.querySelector('.bn-status');

    if (akhir === null) {
        if (akhirEl) {
            akhirEl.textContent = '-';
            akhirEl.classList.remove('text-rose-700');
            akhirEl.classList.add('text-emerald-800');
        }
        if (predEl) predEl.innerHTML = '<span class="text-slate-300">-</span>';
        if (statEl) statEl.innerHTML = '<span class="text-slate-300">-</span>';
        tr.dataset.akhir = '';
    } else {
        var akhirFixed = Math.round(akhir * 10) / 10;
        var tuntas = akhirFixed >= kkm;
        var pred = akhirFixed >= 90 ? 'A' : (akhirFixed >= 80 ? 'B' : (tuntas ? 'C' : 'D'));
        var predCls = pred === 'A' ? 'bg-emerald-100 text-emerald-800' : (pred === 'B' ? 'bg-sky-100 text-sky-800' : (pred === 'C' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800'));

        if (akhirEl) {
            akhirEl.textContent = akhirFixed.toFixed(1);
            akhirEl.classList.toggle('text-rose-700', !tuntas);
            akhirEl.classList.toggle('text-emerald-800', tuntas);
        }
        if (predEl) {
            predEl.innerHTML = '<span class="px-2 py-0.5 rounded-md font-extrabold text-[11px] ' + predCls + '">' + pred + '</span>';
        }
        if (statEl) {
            statEl.innerHTML = tuntas
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Tuntas</span>'
                : '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">Remedial</span>';
        }
        tr.dataset.akhir = String(akhirFixed);
    }

    if (!skipKpi) {
        recalcBukuNilaiKpi();
    }
}

function recalcBukuNilaiKpi() {
    var kkm = getBnKkm();
    var kkmLbl = document.getElementById('bn_kpi_kkm_lbl');
    if (kkmLbl) kkmLbl.textContent = String(Math.round(kkm));

    var sum = 0;
    var cnt = 0;
    var tuntas = 0;
    document.querySelectorAll('#tblBukuNilai tbody tr.bn-student-row').forEach(function (tr) {
        var v = parseBnNum(tr.dataset.akhir !== undefined ? tr.dataset.akhir : tr.querySelector('.bn-nilai-akhir')?.textContent);
        if (v !== null) {
            sum += v;
            cnt++;
            if (v >= kkm) tuntas++;
        }
    });

    var avgEl = document.getElementById('bn_kpi_avg');
    var dinEl = document.getElementById('bn_kpi_dinilai');
    var tunPctEl = document.getElementById('bn_kpi_tuntas_pct');
    var tunCntEl = document.getElementById('bn_kpi_tuntas_cnt');
    if (avgEl) avgEl.textContent = cnt > 0 ? (sum / cnt).toFixed(1) : '-';
    if (dinEl) dinEl.textContent = String(cnt);
    if (tunPctEl) tunPctEl.textContent = cnt > 0 ? ((tuntas / cnt) * 100).toFixed(1) + '%' : '0.0%';
    if (tunCntEl) tunCntEl.textContent = String(tuntas);
}

function recalcAllBukuNilaiRows() {
    document.querySelectorAll('#tblBukuNilai tbody tr.bn-student-row').forEach(function (tr) {
        recalcBukuNilaiRow(tr, true);
    });
    recalcBukuNilaiKpi();
}

function filterBukuNilaiSiswa() {
    var q = String(document.getElementById('bn_search_siswa')?.value || '').trim().toLowerCase();
    document.querySelectorAll('#tblBukuNilai tbody tr.bn-student-row').forEach(function (tr) {
        var name = String(tr.dataset.siswaName || '');
        tr.classList.toggle('hidden', q !== '' && !name.includes(q));
    });
}

function fillColumnMass(colKey, tpKode) {
    var raw = prompt('Isi nilai massal (0 - 100) untuk kolom ' + tpKode + ' pada siswa yang masih kosong (atau tambahkan tanda ! di depan misal !85 untuk menimpa semua):', '80');
    if (raw === null) return;
    raw = raw.trim();
    if (raw === '') return;
    var overwrite = raw.startsWith('!');
    var num = parseBnNum(overwrite ? raw.slice(1) : raw);
    if (num === null) {
        alert('Masukkan angka nilai valid antara 0 sampai 100.');
        return;
    }
    var inputs = document.querySelectorAll('#tblBukuNilai input.bn-tp-input[data-col-key="' + colKey + '"]');
    inputs.forEach(function (inp) {
        var tr = inp.closest('tr');
        if (tr && tr.classList.contains('hidden')) return;
        if (overwrite || String(inp.value || '').trim() === '') {
            inp.value = String(num);
            recalcBukuNilaiRow(tr, true);
        }
    });
    recalcBukuNilaiKpi();
}

function handleBukuNilaiKeydown(e, inp) {
    if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    e.preventDefault();
    var colKey = inp.dataset.colKey;
    var allColInputs = Array.from(document.querySelectorAll('#tblBukuNilai input[data-col-key="' + colKey + '"]'))
        .filter(function (el) { return !el.closest('tr')?.classList.contains('hidden'); });
    var idx = allColInputs.indexOf(inp);
    if (idx === -1) return;
    var nextIdx = (e.key === 'ArrowUp') ? idx - 1 : idx + 1;
    if (nextIdx >= 0 && nextIdx < allColInputs.length) {
        allColInputs[nextIdx].focus();
        allColInputs[nextIdx].select();
    }
}
</script>
