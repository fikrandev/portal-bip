<?php
/**
 * View Utama Modul Persuratan Yayasan & Persuratan Sekolah
 * Portal BIP
 *
 * @var string $scope       'yayasan' | 'sekolah'
 * @var string $activeTab   'dashboard' | 'masuk' | 'keluar' | 'data' | 'pengaturan'
 * @var string $baseRoute
 * @var string $moduleLabel
 * @var array  $units
 * @var array  $stats
 * @var array  $suratList
 * @var array  $jenisList
 * @var array  $jenisAktif
 * @var array  $kopList
 * @var string $activeKopUnit
 * @var array  $filters
 */
?>

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $scope === 'yayasan' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                    <?= $scope === 'yayasan' ? 'Tingkat Yayasan' : 'Unit Sekolah (' . implode(', ', $units) . ')' ?>
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    Tahun Aktif: <?= (int)($tahunAktif ?? date('Y')) ?> (Jan – Des <?= (int)($tahunAktif ?? date('Y')) ?>)
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight"><?= e($moduleLabel) ?></h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pengelolaan Surat Masuk, Surat Keluar, Arsip Data Surat, KOP Unit, Jenis &amp; Kode Surat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="<?= url($baseRoute . '?tab=template') ?>"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl <?= $activeTab === 'template' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200' ?> text-sm font-bold shadow-xs transition-all">
                <span>📑 Template Surat</span>
            </a>
            <button type="button" onclick="openSuratModal('masuk')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold shadow-sm transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Surat Masuk</span>
            </button>
            <button type="button" onclick="openSuratModal('keluar')"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-primary-600 to-primary-700 hover:from-primary-700 hover:to-primary-800 text-white text-sm font-bold shadow-sm transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Surat Keluar</span>
            </button>
        </div>
    </div>

    <?php if ($scope === 'sekolah' && !empty($pendingApprovals) && in_array($activeTab, ['dashboard', 'keluar'], true)): ?>
        <!-- ══════════ ANTREAN PERSETUJUAN & TTD KEPALA SEKOLAH ══════════ -->
        <div class="bg-gradient-to-r from-amber-50 to-orange-50/70 rounded-2xl p-5 border border-amber-200/90 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-500 text-white"><?= count($pendingApprovals) ?> Menunggu Approve Kepsek</span>
                    <h3 class="text-sm sm:text-base font-extrabold text-amber-950">Surat Keluar Menunggu Persetujuan &amp; TTD Kepala Sekolah</h3>
                </div>
                <span class="text-[11px] font-semibold text-amber-800">Klik "Review &amp; TTD Langsung" untuk memeriksa surat dan membubuhkan TTD digital + Cap unit.</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <?php foreach ($pendingApprovals as $pa): ?>
                    <div class="bg-white rounded-xl p-3.5 border border-amber-200 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-bold text-[10px]"><?= e($pa['unit_nama']) ?></span>
                                <span class="font-mono font-bold text-xs text-slate-900 truncate"><?= e($pa['nomor_surat']) ?></span>
                            </div>
                            <div class="text-xs font-extrabold text-slate-900 mt-1 truncate"><?= e($pa['perihal']) ?></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                <?= date('d/m/Y', strtotime($pa['tanggal_surat'])) ?>
                                <?= !empty($pa['tujuan']) ? ' &bull; Tujuan: ' . e($pa['tujuan']) : '' ?>
                            </div>
                        </div>
                        <a href="<?= url('persuratan/approve/' . urlencode($pa['approval_token'])) ?>"
                           class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0 shadow-xs transition-colors">
                            Review &amp; TTD
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($activeTab === 'dashboard'): ?>
        <!-- ══════════ TAB 1: DASHBOARD ══════════ -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Arsip Surat</span>
                <div class="text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($stats['total_surat'] ?? 0) ?></div>
                <p class="text-xs text-slate-500 mt-1">Bulan ini: <strong><?= number_format($stats['bulan_ini'] ?? 0) ?></strong> surat</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-amber-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-amber-600 uppercase tracking-wider">Surat Masuk</span>
                <div class="text-3xl font-extrabold text-amber-600 mt-1"><?= number_format($stats['total_masuk'] ?? 0) ?></div>
                <p class="text-xs text-slate-500 mt-1">Perlu tindak lanjut: <strong><?= number_format($stats['masuk_pending'] ?? 0) ?></strong></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-emerald-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Surat Keluar</span>
                <div class="text-3xl font-extrabold text-emerald-600 mt-1"><?= number_format($stats['total_keluar'] ?? 0) ?></div>
                <p class="text-xs text-slate-500 mt-1">Terdaftar resmi &amp; siap cetak</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-sky-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-sky-600 uppercase tracking-wider">Jenis &amp; Kode Surat</span>
                <div class="text-3xl font-extrabold text-sky-600 mt-1"><?= count($jenisAktif) ?></div>
                <p class="text-xs text-slate-500 mt-1"><?= count($units) ?> Unit KOP Aktif</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Rekap Per Unit & Jenis -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                <h3 class="text-sm font-extrabold text-slate-900">Rekap Surat Per Unit &amp; Jenis</h3>
                <?php if (empty($stats['by_unit']) && empty($stats['by_jenis'])): ?>
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada data surat tercatat.</p>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach (($stats['by_unit'] ?? []) as $bu): ?>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                                <span class="font-bold text-slate-800"><?= e($bu['unit_nama']) ?></span>
                                <div class="flex items-center gap-3">
                                    <span class="text-amber-700 font-semibold">Masuk: <?= (int)$bu['masuk'] ?></span>
                                    <span class="text-emerald-700 font-semibold">Keluar: <?= (int)$bu['keluar'] ?></span>
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-200 text-slate-800 font-bold"><?= (int)$bu['total'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($stats['by_jenis'])): ?>
                        <div class="pt-3 border-t border-slate-100">
                            <p class="text-[11px] font-bold text-slate-400 uppercase mb-2">Berdasarkan Jenis Surat</p>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($stats['by_jenis'] as $bj): ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-primary-50 text-primary-800 border border-primary-100 text-xs font-semibold">
                                        <span class="font-mono font-bold"><?= e($bj['kode']) ?></span>
                                        <span><?= e($bj['jenis_label']) ?>:</span>
                                        <strong><?= (int)$bj['total'] ?></strong>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Surat Terbaru -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">Aktivitas Surat Terbaru</h3>
                    <a href="<?= url($baseRoute . '?tab=data') ?>" class="text-xs font-bold text-primary-600 hover:underline">Lihat Semua &rarr;</a>
                </div>
                <?php if (empty($stats['recent'])): ?>
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada surat masuk atau keluar.</p>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($stats['recent'] as $rc): ?>
                            <div class="py-2.5 flex items-start justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $rc['arah'] === 'masuk' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                                            <?= $rc['arah'] === 'masuk' ? 'Masuk' : 'Keluar' ?>
                                        </span>
                                        <span class="font-mono font-bold text-slate-700 truncate"><?= e($rc['nomor_surat']) ?></span>
                                    </div>
                                    <p class="font-semibold text-slate-900 mt-1 truncate"><?= e($rc['perihal']) ?></p>
                                    <p class="text-[11px] text-slate-400">
                                        <?= e($rc['unit_nama']) ?> &bull; <?= date('d/m/Y', strtotime($rc['tanggal_surat'])) ?>
                                    </p>
                                </div>
                                <?php if ($rc['arah'] === 'keluar'): ?>
                                    <a href="<?= url('persuratan/cetak/' . (int)$rc['id']) ?>" target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] shrink-0">
                                        Cetak
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif (in_array($activeTab, ['masuk', 'keluar', 'data'], true)): ?>
        <!-- ══════════ TAB 2, 3, 4: SURAT MASUK / SURAT KELUAR / DATA SURAT ══════════ -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <form method="GET" action="<?= url($baseRoute) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
                <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Cari nomor, perihal, pengirim/tujuan..."
                       class="lg:col-span-2 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none focus:bg-white focus:border-primary-500">

                <?php if ($activeTab === 'data'): ?>
                    <select name="arah" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white font-medium text-slate-900 outline-none focus:border-primary-500">
                        <option value="">Semua Arah (Masuk &amp; Keluar)</option>
                        <option value="masuk" <?= $filters['arah'] === 'masuk' ? 'selected' : '' ?>>Surat Masuk</option>
                        <option value="keluar" <?= $filters['arah'] === 'keluar' ? 'selected' : '' ?>>Surat Keluar</option>
                    </select>
                <?php endif; ?>

                <select name="tahun" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white font-semibold text-slate-900 outline-none focus:border-primary-500">
                    <?php
                    $curThn = (int)($tahunAktif ?? date('Y'));
                    $selThn = (string)($filters['tahun'] ?? $curThn);
                    $yrOptions = !empty($tahunList) ? array_map(fn($t) => (int)$t['tahun'], $tahunList) : [$curThn];
                    if (!in_array($curThn, $yrOptions, true)) array_unshift($yrOptions, $curThn);
                    foreach ($yrOptions as $y):
                    ?>
                        <option value="<?= $y ?>" <?= $selThn === (string)$y ? 'selected' : '' ?>>Tahun <?= $y ?><?= $y === $curThn ? ' (Aktif)' : '' ?></option>
                    <?php endforeach; ?>
                    <option value="all" <?= $selThn === 'all' ? 'selected' : '' ?>>Semua Tahun</option>
                </select>

                <select name="unit_nama" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white font-medium text-slate-900 outline-none focus:border-primary-500">
                    <option value="">Semua Unit</option>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e($u) ?>" <?= $filters['unit_nama'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="jenis_id" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white font-medium text-slate-900 outline-none focus:border-primary-500">
                    <option value="">Semua Jenis Surat</option>
                    <?php foreach ($jenisList as $jl): ?>
                        <option value="<?= (int)$jl['id'] ?>" <?= (string)$filters['jenis_id'] === (string)$jl['id'] ? 'selected' : '' ?>>
                            [<?= e($jl['kode_surat']) ?>] <?= e($jl['nama_jenis']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold cursor-pointer shadow-xs">
                        Filter
                    </button>
                    <a href="<?= url('persuratan/export?' . http_build_query(['scope' => $scope] + $filters)) ?>" data-no-pjax
                       class="py-2.5 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-sm font-bold">
                        Export Excel
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase">
                            <th class="py-3.5 px-4 w-12 text-center">No</th>
                            <th class="py-3.5 px-4">Nomor &amp; Jenis Surat</th>
                            <th class="py-3.5 px-4">Tanggal</th>
                            <th class="py-3.5 px-4">Unit</th>
                            <th class="py-3.5 px-4">Pengirim / Tujuan</th>
                            <th class="py-3.5 px-4">Perihal</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($suratList)): ?>
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    Belum ada data surat untuk filter ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($suratList as $idx => $s): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold <?= $s['arah'] === 'masuk' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                                                <?= $s['arah'] === 'masuk' ? 'MASUK' : 'KELUAR' ?>
                                            </span>
                                            <span class="font-mono font-bold text-slate-900"><?= e($s['nomor_surat']) ?></span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            <?= e($s['nama_jenis'] ?: ($s['kode_surat'] ?: 'Umum')) ?> &bull; Sifat: <?= e($s['sifat_surat']) ?>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap text-slate-700">
                                        <?= date('d/m/Y', strtotime($s['tanggal_surat'])) ?>
                                        <?php if (!empty($s['tanggal_diterima'])): ?>
                                            <div class="text-[10px] text-slate-400">Terima: <?= date('d/m/Y', strtotime($s['tanggal_diterima'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]"><?= e($s['unit_nama']) ?></span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php if ($s['arah'] === 'masuk'): ?>
                                            <div class="font-semibold text-slate-800"><?= e($s['pengirim'] ?: '-') ?></div>
                                            <?php if (!empty($s['disposisi'])): ?>
                                                <div class="text-[10px] text-sky-700 mt-0.5">Disposisi: <?= e($s['disposisi']) ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="font-semibold text-slate-800"><?= e($s['tujuan'] ?: '-') ?></div>
                                            <?php if (!empty($s['penandatangan'])): ?>
                                                <div class="text-[10px] text-slate-400 mt-0.5">TTD: <?= e($s['penandatangan']) ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4 max-w-xs">
                                        <div class="font-semibold text-slate-900"><?= e($s['perihal']) ?></div>
                                        <?php if (!empty($s['file_lampiran'])): ?>
                                            <a href="<?= url('public/' . ltrim($s['file_lampiran'], '/')) ?>" target="_blank" class="inline-flex items-center gap-1 text-[10px] font-bold text-primary-600 hover:underline mt-0.5">
                                                📎 Lihat Lampiran
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                            <?= e($s['status_surat']) ?>
                                        </span>
                                        <?php if ($scope === 'sekolah' && $s['arah'] === 'keluar'):
                                            $apSt = $s['approval_status'] ?? 'none';
                                            $apLabel = match($apSt) {
                                                'approved' => '✓ Di-Approve & TTD',
                                                'rejected' => '✕ Ditolak Kepsek',
                                                'pending'  => '⏳ Menunggu Kepsek',
                                                default    => 'Belum Diajukan',
                                            };
                                            $apCls = match($apSt) {
                                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                'pending'  => 'bg-amber-50 text-amber-700 border-amber-200',
                                                default    => 'bg-slate-50 text-slate-500 border-slate-200',
                                            };
                                        ?>
                                            <div class="mt-1">
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $apCls ?>" title="<?= e($s['wa_notify_status'] ?? '') ?>">
                                                    <?= $apLabel ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                                        <?php if ($scope === 'sekolah' && $s['arah'] === 'keluar' && ($s['approval_status'] ?? 'none') !== 'approved'): ?>
                                            <?php if (!empty($s['approval_token'])): ?>
                                                <a href="<?= url('persuratan/approve/' . urlencode($s['approval_token'])) ?>"
                                                   class="inline-flex items-center px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-200 font-bold text-xs transition-colors" title="Buka halaman persetujuan & tanda tangan langsung Kepala Sekolah">
                                                    Review &amp; TTD
                                                </a>
                                            <?php endif; ?>
                                            <form method="POST" action="<?= url('persuratan/surat/resend-wa') ?>" class="inline">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                                <input type="hidden" name="return_tab" value="<?= e($activeTab) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold text-xs cursor-pointer transition-colors" title="<?= e($s['wa_notify_status'] ?? 'Kirim WA Approve ke Kepala Sekolah') ?>">
                                                    WA Approve
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($s['arah'] === 'keluar'): ?>
                                            <a href="<?= url('persuratan/cetak/' . (int)$s['id']) ?>" target="_blank"
                                               class="inline-flex items-center px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 font-bold text-xs transition-colors">
                                                Cetak KOP
                                            </a>
                                        <?php endif; ?>
                                        <button type="button" onclick="openSuratModal('<?= e($s['arah']) ?>', <?= htmlspecialchars(json_encode($s)) ?>)"
                                                class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer transition-colors">
                                            Edit
                                        </button>
                                        <form method="POST" action="<?= url('persuratan/surat/delete') ?>" class="inline" onsubmit="return confirm('Hapus surat ini?')">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                            <input type="hidden" name="return_tab" value="<?= e($activeTab) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                            <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold text-xs cursor-pointer transition-colors">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($activeTab === 'template'): ?>
        <?php include BASE_PATH . '/modules/persuratan/views/_template_tab.php'; ?>

    <?php elseif ($activeTab === 'pengaturan'): ?>
        <!-- ══════════ TAB 5: PENGATURAN SURAT (TAHUN SURAT + KOP PER UNIT + JENIS & KODE SURAT) ══════════ -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Tambah Tahun Surat (4 cols) -->
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Tambah Tahun Surat</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Periode otomatis 1 Januari s/d 31 Desember. Nomor surat keluar dimulai dari 001 per tahun.</p>
                </div>
                <form method="POST" action="<?= url('persuratan/tahun/store') ?>" class="space-y-3">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="scope" value="<?= e($scope) ?>">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun (Misal: <?= (int)date('Y') + 1 ?>)</label>
                        <input type="number" name="tahun" min="2020" max="2099" value="<?= (int)($tahunAktif ?? date('Y')) + 1 ?>" required
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-extrabold text-slate-900 outline-none">
                    </div>
                    <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-xs cursor-pointer">
                        Simpan &amp; Tambahkan
                    </button>
                </form>
            </div>

            <!-- Daftar Tahun Surat & Tombol Aktifkan (8 cols) -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-slate-900">Daftar Tahun Persuratan (<?= $scope === 'yayasan' ? 'Yayasan' : 'Sekolah' ?>)</h3>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-primary-50 text-primary-700">Total: <?= count($tahunList ?? []) ?></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-xs uppercase font-bold text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">Tahun</th>
                                <th class="px-5 py-3">Periode (Jan – Des)</th>
                                <th class="px-5 py-3 text-center">Total Surat</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach (($tahunList ?? []) as $thnRow): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 font-extrabold text-slate-900"><?= (int)$thnRow['tahun'] ?></td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <?= date('d/m/Y', strtotime($thnRow['tanggal_mulai'])) ?> – <?= date('d/m/Y', strtotime($thnRow['tanggal_selesai'])) ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-bold text-slate-700"><?= (int)($thnRow['total_surat'] ?? 0) ?></td>
                                    <td class="px-5 py-3.5">
                                        <?php if ((int)$thnRow['is_active'] === 1): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                                Tidak Aktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                        <?php if ((int)$thnRow['is_active'] === 0): ?>
                                            <form method="POST" action="<?= url('persuratan/tahun/activate') ?>" class="inline-block">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$thnRow['id'] ?>">
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-primary-50 hover:bg-primary-600 text-primary-700 hover:text-white border border-primary-200 text-xs font-bold cursor-pointer transition-colors">
                                                    Aktifkan
                                                </button>
                                            </form>
                                            <form method="POST" action="<?= url('persuratan/tahun/delete') ?>" class="inline-block" onsubmit="return confirm('Hapus tahun <?= (int)$thnRow['tahun'] ?>?')">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$thnRow['id'] ?>">
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-bold cursor-pointer transition-colors">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400 italic">Sedang Digunakan</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- KOP Surat Masing-Masing Unit (7 cols) -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-5">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Pengaturan KOP Surat Masing-Masing Unit</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Atur identitas KOP, kode unit penomoran, logo, dan penandatangan default untuk setiap unit.</p>
                </div>

                <?php if (count($units) > 1): ?>
                    <div class="flex flex-wrap gap-2 border-b border-slate-100 pb-3.5">
                        <?php foreach ($units as $u): ?>
                            <a href="<?= url($baseRoute . '?tab=pengaturan&kop_unit=' . urlencode($u)) ?>"
                               class="px-4 py-2 rounded-xl text-sm font-bold transition-all <?= $activeKopUnit === $u ? 'bg-primary-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                                KOP <?= e($u) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php $curKop = $kopList[$activeKopUnit] ?? PersuratanModel::getKopByUnit($scope, $activeKopUnit); ?>
                <form method="POST" action="<?= url('persuratan/kop/save') ?>" enctype="multipart/form-data" class="space-y-4">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="scope" value="<?= e($scope) ?>">
                    <input type="hidden" name="unit_nama" value="<?= e($activeKopUnit) ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Unit</label>
                            <input type="text" value="<?= e($activeKopUnit) ?>" readonly class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-sm font-bold text-slate-700">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Kode Unit (untuk Nomor Surat)</label>
                            <input type="text" name="kode_unit" value="<?= e($curKop['kode_unit'] ?? '') ?>" required placeholder="Contoh: SD-BIP"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-mono font-bold outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">KOP Baris 1 (Yayasan / Naungan)</label>
                            <input type="text" name="baris_1" value="<?= e($curKop['baris_1'] ?? '') ?>" required
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-bold outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">KOP Baris 2 (Nama Unit / Lembaga)</label>
                            <input type="text" name="baris_2" value="<?= e($curKop['baris_2'] ?? '') ?>" required
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-bold outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Sub-Judul / Akreditasi / NPSN (Opsional)</label>
                        <input type="text" name="sub_judul" value="<?= e($curKop['sub_judul'] ?? '') ?>"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Alamat Lengkap</label>
                        <textarea name="alamat" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none"><?= e($curKop['alamat'] ?? '') ?></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Kontak (Telepon / Email / Website)</label>
                        <input type="text" name="kontak" value="<?= e($curKop['kontak'] ?? '') ?>"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                    </div>

                    <div class="space-y-4">
                        <div class="p-4 rounded-2xl bg-sky-50/70 border border-sky-200 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <label class="block text-sm font-extrabold text-sky-950">Upload Gambar KOP Surat Landscape — Unit <?= e($activeKopUnit) ?></label>
                                    <p class="text-[11px] text-sky-800">Upload banner KOP siap jadi ukuran landscape (disarankan rasio lebar penuh ± 2100×400 px, PNG/JPG). Otomatis menggantikan KOP teks saat dicetak.</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-600 text-white">Landscape Full Lebar</span>
                            </div>
                            <input type="file" name="kop_gambar" accept="image/*" onchange="previewKopBannerFile(this)"
                                   class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-600 file:text-white hover:file:bg-sky-700 cursor-pointer">
                            <div id="kopBannerPreviewWrap" class="<?= empty($curKop['kop_gambar']) ? 'hidden' : '' ?> mt-2 p-2.5 rounded-xl border border-slate-200 bg-white">
                                <img id="kopBannerPreviewImg" src="<?= !empty($curKop['kop_gambar']) ? url('public/' . ltrim($curKop['kop_gambar'], '/')) : '' ?>" alt="KOP Gambar Landscape" class="w-full max-h-36 object-contain mx-auto">
                                <?php if (!empty($curKop['kop_gambar'])): ?>
                                    <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-semibold mt-2 cursor-pointer">
                                        <input type="checkbox" name="hapus_kop_gambar" value="1"> Hapus gambar KOP landscape (kembali ke KOP teks + logo)
                                    </label>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Gambar Cap / Stempel Unit (PNG Transparan)</label>
                            <input type="file" name="cap_gambar" accept="image/*" class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                            <?php if (!empty($curKop['cap_gambar'])): ?>
                                <div class="mt-2 p-2 rounded-xl border border-slate-200 bg-slate-50 flex items-center gap-3">
                                    <img src="<?= url('public/' . ltrim($curKop['cap_gambar'], '/')) ?>" alt="Cap Unit" class="h-14 w-14 object-contain">
                                    <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-semibold cursor-pointer">
                                        <input type="checkbox" name="hapus_cap_gambar" value="1"> Hapus Cap Unit
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Logo KOP Kiri (Jika Pakai KOP Teks)</label>
                            <input type="file" name="logo_kiri" accept="image/*" class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            <?php if (!empty($curKop['logo_kiri'])): ?>
                                <img src="<?= url('public/' . ltrim($curKop['logo_kiri'], '/')) ?>" alt="Logo Kiri" class="h-12 mt-2 rounded border p-0.5">
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Logo KOP Kanan (Opsional)</label>
                            <input type="file" name="logo_kanan" accept="image/*" class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                            <?php if (!empty($curKop['logo_kanan'])): ?>
                                <img src="<?= url('public/' . ltrim($curKop['logo_kanan'], '/')) ?>" alt="Logo Kanan" class="h-12 mt-2 rounded border p-0.5">
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($scope === 'sekolah'): ?>
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs text-emerald-900">
                            <strong>Info TTD Pengaturan Sistem (<?= e($activeKopUnit) ?>):</strong>
                            Kepala Sekolah: <strong><?= e($curKop['kepsek_nama'] ?: 'Belum diisi di Pengaturan Sistem -> Identitas Sekolah') ?></strong>
                            <?= !empty($curKop['kepsek_nip']) ? ' &bull; NIP/NIY: <code>' . e($curKop['kepsek_nip']) . '</code>' : '' ?>.
                            Saat membuat Surat Keluar dengan TTD Kepala Sekolah, nama ini diambil otomatis dari Pengaturan Sistem.
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Jabatan Penandatangan</label>
                            <input type="text" name="penandatangan_jabatan" value="<?= e($curKop['penandatangan_jabatan'] ?? '') ?>"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Penandatangan</label>
                            <input type="text" name="penandatangan_nama" value="<?= e($curKop['penandatangan_nama'] ?? '') ?>"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">NIY / NIP</label>
                            <input type="text" name="penandatangan_niy" value="<?= e($curKop['penandatangan_niy'] ?? '') ?>"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-mono outline-none">
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                            Simpan KOP <?= e($activeKopUnit) ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Master Jenis & Kode Surat (5 cols) -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Jenis &amp; Kode Surat</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Atur kode surat dan pola penomoran otomatis.</p>
                </div>

                <form method="POST" action="<?= url('persuratan/jenis/store') ?>" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="scope" value="<?= e($scope) ?>">
                    <input type="hidden" name="id" id="jenis_id" value="">
                    <input type="hidden" name="is_active" value="1">

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Kode *</label>
                            <input type="text" name="kode_surat" id="jenis_kode" required placeholder="SK"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-mono font-bold uppercase outline-none focus:border-primary-500">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Jenis Surat *</label>
                            <input type="text" name="nama_jenis" id="jenis_nama" required placeholder="Surat Keputusan"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm outline-none focus:border-primary-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Format Penomoran</label>
                        <input type="text" name="format_nomor" id="jenis_format" value="{no}/{kode}/{unit}/{romawi}/{tahun}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-mono outline-none focus:border-primary-500">
                        <p class="text-xs text-slate-400 mt-1">Variabel: <code>{no}</code>, <code>{kode}</code>, <code>{unit}</code>, <code>{romawi}</code>, <code>{tahun}</code></p>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" onclick="resetJenisForm()" class="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-sm font-semibold text-slate-700 cursor-pointer">Reset</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer shadow-xs">Simpan Jenis</button>
                    </div>
                </form>

                <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                    <?php foreach ($jenisList as $jl): ?>
                        <div class="py-3 flex items-center justify-between gap-2 text-sm">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-200 font-mono font-bold text-xs"><?= e($jl['kode_surat']) ?></span>
                                    <span class="font-bold text-slate-800 truncate"><?= e($jl['nama_jenis']) ?></span>
                                </div>
                                <div class="text-xs font-mono text-slate-400 mt-0.5 truncate"><?= e($jl['format_nomor']) ?></div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" onclick="editJenis(<?= htmlspecialchars(json_encode($jl)) ?>)"
                                        class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Edit</button>
                                <form method="POST" action="<?= url('persuratan/jenis/delete') ?>" class="inline" onsubmit="return confirm('Hapus jenis surat ini?')">
                                    <?= CSRF::field() ?>
                                    <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$jl['id'] ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-bold cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah / Edit Surat (Masuk & Keluar) -->
<?php
$modalKopMap = [];
foreach ($units as $u) {
    $kRow = $kopList[$u] ?? PersuratanModel::getKopByUnit($scope, $u);
    $modalKopMap[$u] = [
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
        'penandatangan_jabatan' => $kRow['penandatangan_jabatan'] ?? ('Pimpinan ' . $u),
        'penandatangan_nama'    => $kRow['penandatangan_nama'] ?? '',
        'penandatangan_niy'     => $kRow['penandatangan_niy'] ?? '',
        'kepsek_nama'           => $kRow['kepsek_nama'] ?? ($kRow['penandatangan_nama'] ?? ''),
        'kepsek_nip'            => $kRow['kepsek_nip'] ?? ($kRow['penandatangan_niy'] ?? ''),
        'kepsek_jabatan'        => $kRow['kepsek_jabatan'] ?? ($kRow['penandatangan_jabatan'] ?? ('Kepala ' . $u)),
    ];
}
$modalTemplatesPayload = array_map(static function ($t) {
    return [
        'id'               => (int)$t['id'],
        'nama_template'    => $t['nama_template'],
        'unit_nama'        => $t['unit_nama'] ?? '',
        'jenis_id'         => $t['jenis_id'] ? (string)$t['jenis_id'] : '',
        'target_source'    => $t['target_source'] ?? 'none',
        'default_perihal'  => $t['default_perihal'] ?? '',
        'default_lampiran' => $t['default_lampiran'] ?? '-',
        'isi_template'     => $t['isi_template'] ?? '',
        'fields'           => $t['fields'] ?? [],
        'layout'           => $t['layout'] ?? PersuratanModel::defaultLayoutConfig(),
    ];
}, $templateAktif ?? []);
?>
<div id="modalSurat" class="fixed inset-0 z-50 hidden items-start justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="relative bg-white rounded-3xl max-w-4xl w-full p-6 sm:p-7 shadow-2xl border border-slate-100 my-6">
        <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
            <h3 id="modalSuratTitle" class="text-lg font-extrabold text-slate-900">Tambah Surat</h3>
            <button type="button" onclick="closeSuratModal()" class="p-2 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="<?= url('persuratan/surat/store') ?>" enctype="multipart/form-data" id="formModalSurat" class="space-y-4 mt-4 text-sm">
            <?= CSRF::field() ?>
            <input type="hidden" name="scope" value="<?= e($scope) ?>">
            <input type="hidden" name="return_tab" value="<?= e($activeTab === 'dashboard' ? 'data' : ($activeTab === 'template' ? 'keluar' : $activeTab)) ?>">
            <input type="hidden" name="id" id="surat_id" value="">
            <input type="hidden" name="nomor_urut" id="surat_nomor_urut" value="">
            <input type="hidden" name="arah" id="surat_arah" value="masuk">
            <input type="hidden" name="template_values_json" id="surat_template_values_json" value="">
            <input type="hidden" name="custom_layout_json" id="surat_custom_layout_json" value="">
            <input type="hidden" name="penandatangan_jabatan" id="surat_penandatangan_jabatan" value="">
            <input type="hidden" name="penandatangan_niy" id="surat_penandatangan_niy" value="">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Jenjang / Unit *</label>
                    <select name="unit_nama" id="surat_unit" onchange="onSuratUnitChanged()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-bold outline-none">
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>"><?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Jenis &amp; Kode Surat</label>
                    <select name="jenis_id" id="surat_jenis" onchange="onSuratJenisChanged()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-medium outline-none">
                        <option value="">-- Pilih Jenis --</option>
                        <?php foreach ($jenisAktif as $ja): ?>
                            <option value="<?= (int)$ja['id'] ?>">[<?= e($ja['kode_surat']) ?>] <?= e($ja['nama_jenis']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Sifat Surat</label>
                    <select name="sifat_surat" id="surat_sifat" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-medium outline-none">
                        <option value="Biasa">Biasa</option>
                        <option value="Penting">Penting</option>
                        <option value="Segera">Segera</option>
                        <option value="Rahasia">Rahasia</option>
                    </select>
                </div>
            </div>

            <!-- Pilihan Mode: Non-Template vs Pakai Template Khusus Surat Keluar -->
            <div id="wrap_template_picker" class="hidden p-4 rounded-2xl bg-indigo-50/80 border border-indigo-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-extrabold text-indigo-950 uppercase tracking-wide">Mode Pembuatan Surat Keluar</label>
                        <p class="text-[11px] text-indigo-700">Pilih apakah ingin mengetik manual (Non-Template) atau memakai Template sesuai jenjang surat.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleCustomLayoutModalPanel()"
                                class="px-3 py-1.5 rounded-xl bg-white hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-bold cursor-pointer">
                            Custom Posisi Logo / TTD
                        </button>
                        <button type="button" onclick="toggleSuratModalPreview()"
                                class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                            Pratinjau Surat
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <button type="button" id="btnModeNonTemplate" onclick="setSuratTemplateMode('manual')"
                            class="text-left p-3 rounded-xl border-2 border-indigo-500 bg-white cursor-pointer transition-all">
                        <div class="text-xs font-extrabold text-slate-900">📝 Non-Template (Input Manual)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Tulis bebas perihal &amp; redaksi surat tanpa template.</div>
                    </button>
                    <button type="button" id="btnModePakaiTemplate" onclick="setSuratTemplateMode('template')"
                            class="text-left p-3 rounded-xl border-2 border-slate-200 bg-white/80 hover:border-indigo-400 cursor-pointer transition-all">
                        <div class="text-xs font-extrabold text-slate-900">📑 Pakai Template Surat Keluar</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Munculkan daftar template sesuai jenjang &amp; isi data cepat.</div>
                    </button>
                </div>

                <!-- Daftar Template Sesuai Jenjang Surat -->
                <div id="wrap_template_list_section" class="hidden pt-2 border-t border-indigo-200/70 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-indigo-950">
                            Daftar Template untuk Jenjang <span id="lblTemplateJenjang" class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono"></span>
                        </span>
                        <a href="<?= url($baseRoute . '?tab=template') ?>" class="text-xs font-bold text-indigo-700 hover:underline">
                            + Kelola / Buat Template &rarr;
                        </a>
                    </div>
                    <div id="templateJenjangCards" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>
                    <select name="template_id" id="surat_template_id" onchange="onSelectSuratTemplate()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-200 bg-white text-sm font-bold text-slate-800 outline-none focus:border-indigo-500">
                        <option value="">-- Pilih Template Sesuai Jenjang --</option>
                    </select>
                </div>

                <!-- Dynamic Quick-Fill Fields dari Template -->
                <div id="wrap_template_fields" class="hidden pt-3 border-t border-indigo-200/70 space-y-3">
                    <!-- Lookup Dropdown Siswa / Guru otomatis -->
                    <div id="wrap_subject_lookup" class="hidden p-3.5 rounded-xl bg-emerald-50/90 border border-emerald-200 space-y-2 relative">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span id="lblSubjectLookupTitle" class="text-xs font-extrabold text-emerald-950">Cari &amp; Pilih Siswa (Auto-Fill)</span>
                                <p id="lblSubjectLookupDesc" class="text-[11px] text-emerald-700">Ketik nama, NIS/NIY, atau kelas — semua kolom biodata di bawah langsung terisi otomatis.</p>
                            </div>
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-900 cursor-pointer select-none">
                                <input type="checkbox" id="subjectSearchAllUnit" onchange="fetchSubjectLookup(false)" class="w-3.5 h-3.5 rounded text-emerald-600">
                                <span>Semua Unit</span>
                            </label>
                        </div>
                        <div class="relative">
                            <input type="text" id="subjectSearchInput" autocomplete="off"
                                   onfocus="onSubjectSearchFocus()" oninput="onSubjectSearchInput()"
                                   placeholder="Ketik nama untuk mencari & memilih..."
                                   class="w-full px-3.5 py-2.5 pr-20 rounded-xl border border-emerald-300 bg-white text-xs font-bold text-slate-800 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-200">
                            <button type="button" onclick="clearSubjectSelection()"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-bold cursor-pointer">
                                Reset
                            </button>
                            <div id="subjectSearchDropdown" class="hidden absolute left-0 right-0 top-full mt-1 z-40 max-h-60 overflow-y-auto rounded-xl border border-emerald-200 bg-white shadow-xl divide-y divide-slate-100"></div>
                        </div>
                        <div id="subjectSelectedBadge" class="hidden items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-white border border-emerald-200 text-[11px] text-emerald-900 font-semibold"></div>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-indigo-950">Data Isian Template (Otomatis Mengisi Isi Surat):</span>
                        <button type="button" onclick="applyTemplateFieldsToBody(true)" class="text-[11px] font-bold text-indigo-700 hover:underline cursor-pointer">
                            Terapkan Ulang ke Isi Surat
                        </button>
                    </div>
                    <div id="templateDynamicInputs" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
                </div>

                <!-- Panel Override Posisi Logo / TTD khusus Surat Keluar ini -->
                <div id="wrap_modal_layout_override" class="hidden pt-3 border-t border-indigo-200/70 space-y-3 bg-white/80 p-3.5 rounded-xl">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-slate-800">Pengaturan Posisi Logo &amp; TTD Surat Ini</span>
                        <button type="button" onclick="resetModalLayoutOverride()" class="text-[11px] font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Reset Default</button>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Posisi Logo KOP</label>
                            <select id="ml_logo_position" onchange="syncModalLayoutFromControls()" class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white font-semibold">
                                <option value="kiri_kanan">Logo Kiri &amp; Kanan</option>
                                <option value="kiri">Logo Kiri</option>
                                <option value="kanan">Logo Kanan</option>
                                <option value="atas_tengah">Logo Atas Tengah</option>
                                <option value="banner">Gambar KOP Penuh</option>
                                <option value="none">Tanpa Logo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Posisi TTD</label>
                            <select id="ml_ttd_position" onchange="syncModalLayoutFromControls()" class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white font-semibold">
                                <option value="kanan">TTD Kanan</option>
                                <option value="kiri">TTD Kiri</option>
                                <option value="tengah">TTD Tengah</option>
                                <option value="dua_kolom">TTD 2 Kolom</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Geser TTD (px)</label>
                            <input type="number" id="ml_ttd_offset_x" min="-140" max="140" step="5" value="0" oninput="syncModalLayoutFromControls()"
                                   class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Posisi Cap Unit</label>
                            <select id="ml_cap_position" onchange="syncModalLayoutFromControls()" class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white font-semibold">
                                <option value="kiri">Kiri TTD</option>
                                <option value="tengah">Tengah TTD</option>
                                <option value="kanan">Kanan TTD</option>
                                <option value="none">Sembunyikan Cap</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Model Kepala Surat</label>
                            <select id="ml_header_mode" onchange="syncModalLayoutFromControls()" class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white font-semibold">
                                <option value="resmi_kanan">Nomor Kiri, Tgl Kanan</option>
                                <option value="judul_tengah">Judul Tengah + Nomor</option>
                                <option value="nomor_atas">Tgl Kanan Atas</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Judul Tengah (opsional)</label>
                            <input type="text" id="ml_judul_surat" placeholder="SURAT KETERANGAN" oninput="syncModalLayoutFromControls()"
                                   class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white uppercase">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Ukuran Kertas</label>
                            <select id="ml_paper_size" onchange="syncModalLayoutFromControls()" class="w-full px-2.5 py-2 rounded-lg border border-slate-200 bg-white font-semibold">
                                <option value="F4">F4 (215×330mm)</option>
                                <option value="A4">A4 (210×297mm)</option>
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 pt-5 cursor-pointer">
                            <input type="checkbox" id="ml_ttd_show_date" onchange="syncModalLayoutFromControls()" class="w-4 h-4 rounded">
                            <span>Tgl di Atas TTD</span>
                        </label>
                    </div>
                </div>

                <!-- Drawer Live Preview di dalam Modal -->
                <div id="wrap_modal_preview" class="hidden pt-3 border-t border-indigo-200/70">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-extrabold text-slate-800">Pratinjau Tampilan Surat Keluar</span>
                        <button type="button" onclick="toggleSuratModalPreview()" class="text-xs font-bold text-rose-600 cursor-pointer">Tutup Pratinjau</button>
                    </div>
                    <div id="modalPreviewBox" class="bg-slate-200 p-3 rounded-xl max-h-[420px] overflow-y-auto border border-slate-300 flex justify-center">
                        <div id="modalPreviewPaper" class="bg-white shadow-md text-slate-900 origin-top" style="width:215mm;min-height:280mm;box-sizing:border-box;"></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor Surat *</label>
                    <div class="flex gap-2">
                        <input type="text" name="nomor_surat" id="surat_nomor" required oninput="onManualNomorEdited()" placeholder="Contoh: 001/SK/SD-BIP/XI/2026"
                               class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-mono font-bold outline-none">
                        <button type="button" id="btnGenNomor" onclick="autoGenerateNomorIfKeluar(true)"
                                class="px-4 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-sm font-bold cursor-pointer">
                            Auto
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Surat *</label>
                        <?php
                        $defaultTglModal = ((int)($tahunAktif ?? date('Y')) === (int)date('Y'))
                            ? date('Y-m-d')
                            : sprintf('%04d-01-01', (int)($tahunAktif ?? date('Y')));
                        ?>
                        <input type="date" name="tanggal_surat" id="surat_tanggal" value="<?= $defaultTglModal ?>" required onchange="autoGenerateNomorIfKeluar(); refreshModalPreviewIfOpen();"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-bold outline-none">
                    </div>
                    <div id="wrap_tgl_terima">
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Terima</label>
                        <input type="date" name="tanggal_diterima" id="surat_tgl_terima" value="<?= date('Y-m-d') ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-bold outline-none">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div id="wrap_pengirim">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pengirim Surat</label>
                    <input type="text" name="pengirim" id="surat_pengirim" placeholder="Instansi / Nama Pengirim"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                </div>
                <div id="wrap_tujuan">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tujuan / Penerima</label>
                    <input type="text" name="tujuan" id="surat_tujuan" oninput="refreshModalPreviewIfOpen()" placeholder="Tujuan Surat"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Perihal *</label>
                <input type="text" name="perihal" id="surat_perihal" required placeholder="Perihal / Judul Surat" oninput="refreshModalPreviewIfOpen()"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-semibold outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Isi Ringkas / Redaksi Surat</label>
                <textarea name="isi_ringkas" id="surat_isi" rows="5" oninput="refreshModalPreviewIfOpen()" placeholder="Ringkasan isi surat (untuk surat keluar akan tampil di halaman cetak). Gunakan Nama :: Nilai untuk titik dua rata."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div id="wrap_disposisi">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Disposisi</label>
                    <input type="text" name="disposisi" id="surat_disposisi" placeholder="Diteruskan ke..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                </div>
                <div id="wrap_penandatangan" class="sm:col-span-2">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-sm font-semibold text-slate-700">Penandatangan (TTD)</label>
                        <select name="ttd_mode" id="surat_ttd_mode" onchange="applyTtdModeFromSettings()" class="px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-[11px] font-bold text-emerald-800 outline-none">
                            <?php if ($scope === 'sekolah'): ?>
                                <option value="kepsek">Kepala Sekolah (Otomatis Pengaturan Sistem)</option>
                            <?php else: ?>
                                <option value="kepsek">Pimpinan Yayasan (Otomatis KOP Yayasan)</option>
                            <?php endif; ?>
                            <option value="manual">Pejabat Lain (Input Manual)</option>
                        </select>
                    </div>
                    <input type="text" name="penandatangan" id="surat_penandatangan" placeholder="Nama Pejabat TTD" oninput="refreshModalPreviewIfOpen()"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-semibold outline-none">
                    <p id="infoKepsekTtd" class="hidden text-[11px] text-emerald-700 font-semibold mt-1"></p>
                </div>
                <div id="wrap_lampiran">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Lampiran</label>
                    <input type="text" name="lampiran_ket" id="surat_lampiran" placeholder="-" oninput="refreshModalPreviewIfOpen()"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm outline-none">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
                    <select name="status_surat" id="surat_status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-primary-500 text-sm font-medium outline-none">
                        <option value="Diterima">Diterima</option>
                        <option value="Diproses">Diproses</option>
                        <option value="Draft">Draft</option>
                        <option value="Terkirim">Terkirim</option>
                        <option value="Arsip">Arsip</option>
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">File Lampiran (PDF/Foto)</label>
                    <input type="file" name="file_lampiran" accept=".pdf,image/*,.doc,.docx" class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
                <button type="button" onclick="closeSuratModal()" class="px-5 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-sm font-semibold text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold shadow-sm cursor-pointer">Simpan Surat</button>
            </div>
        </form>
    </div>
</div>

<script>
const PERSURATAN_MODAL_KOP = <?= json_encode($modalKopMap, JSON_UNESCAPED_UNICODE) ?>;
const PERSURATAN_TEMPLATES = <?= json_encode($modalTemplatesPayload, JSON_UNESCAPED_UNICODE) ?>;
const PERSURATAN_JENIS_LIST = <?= json_encode(array_map(static function ($j) {
    return [
        'id'           => (string)$j['id'],
        'kode_surat'   => strtoupper(trim((string)$j['kode_surat'])),
        'nama_jenis'   => (string)$j['nama_jenis'],
        'format_nomor' => (string)($j['format_nomor'] ?? '{no}/{kode}/{unit}/{romawi}/{tahun}'),
    ];
}, $jenisAktif ?? []), JSON_UNESCAPED_UNICODE) ?>;
const PERSURATAN_DEFAULT_LAYOUT = <?= json_encode(PersuratanModel::defaultLayoutConfig(), JSON_UNESCAPED_UNICODE) ?>;

let modalCurrentTemplate = null;
let modalTemplateValues = {};
let modalFieldInputMap = {};
let modalSubjectExtras = {};
let modalSubjectSearchTimer = null;
let modalCurrentSubjectType = 'none';
let modalNextNomorSeq = 0;
let modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT);
let modalHasCustomLayout = false;

if (typeof window.buildLetterPaperHTML !== 'function') {
    const _esc = (str) => String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const _fmtInline = (str) => _esc(str)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/__(.+?)__/g, '<u>$1</u>')
        .replace(/\{\{([a-zA-Z0-9_]+)\}\}/g, '<span style="background:#fef3c7;color:#92400e;padding:0 3px;border-radius:3px;font-family:monospace;font-size:0.9em;">{{$1}}</span>');
    const _renderBody = (text) => {
        const lines = String(text || '').split(/\r\n|\r|\n/);
        let html = '', kvBuf = [];
        const flushKv = () => {
            if (!kvBuf.length) return;
            html += '<table style="width:100%;border-collapse:collapse;margin:8px 0 10px 18px;">';
            kvBuf.forEach(([k, v]) => {
                html += `<tr><td style="width:170px;vertical-align:top;padding:2px 6px 2px 0;">${_fmtInline(k)}</td><td style="width:14px;vertical-align:top;padding:2px 4px;">:</td><td style="vertical-align:top;padding:2px 0;">${_fmtInline(v)}</td></tr>`;
            });
            html += '</table>';
            kvBuf = [];
        };
        lines.forEach(line => {
            const idx = line.indexOf('::');
            if (idx !== -1 && line.slice(0, idx).trim() !== '') {
                kvBuf.push([line.slice(0, idx).trim(), line.slice(idx + 2).trim()]);
                return;
            }
            flushKv();
            html += line.trim() === '' ? '<div style="height:10px;"></div>' : `<div style="text-align:justify;">${_fmtInline(line)}</div>`;
        });
        flushKv();
        return html;
    };
    window.buildLetterPaperHTML = function(layout, kop, suratData) {
        const fontCss = layout.font_family === 'sans' ? 'Arial, Helvetica, sans-serif' : (layout.font_family === 'georgia' ? "Georgia, 'Times New Roman', serif" : "'Times New Roman', Times, serif");
        const kopBorderCss = layout.kop_border === 'solid' ? '2px solid #0f172a' : (layout.kop_border === 'none' ? 'none' : '3px double #0f172a');
        const logoPos = layout.logo_position || 'kiri_kanan';
        const logoSize = parseInt(layout.logo_size || 70, 10);
        const kopAlign = layout.kop_align || 'center';
        const kota = layout.kota_surat || 'Palu';
        const tglStr = suratData.tanggal_indo || '30 November 2026';

        let kopHtml = '';
        const useBannerImg = (layout.kop_source !== 'none' && logoPos !== 'none' && kop.kop_gambar_url && (logoPos === 'banner' || layout.prefer_kop_gambar));
        if (layout.kop_source !== 'none') {
            if (useBannerImg) {
                kopHtml = `<div style="border-bottom:${kopBorderCss};padding-bottom:8px;margin-bottom:18px;"><img src="${_esc(kop.kop_gambar_url)}" style="width:100%;height:auto;max-height:175px;object-fit:contain;display:block;"></div>`;
            } else if (logoPos === 'atas_tengah') {
                kopHtml = `<div style="text-align:${kopAlign};border-bottom:${kopBorderCss};padding-bottom:10px;margin-bottom:18px;">
                    ${kop.logo_kiri_url ? `<div style="margin-bottom:6px;"><img src="${_esc(kop.logo_kiri_url)}" style="width:${logoSize}px;height:${logoSize}px;object-fit:contain;display:inline-block;"></div>` : ''}
                    <div style="font-size:12pt;font-weight:700;text-transform:uppercase;">${_esc(kop.baris_1)}</div>
                    <div style="font-size:15pt;font-weight:800;text-transform:uppercase;">${_esc(kop.baris_2)}</div>
                    ${kop.sub_judul ? `<div style="font-size:10pt;font-style:italic;margin-top:2px;">${_esc(kop.sub_judul)}</div>` : ''}
                    ${kop.alamat ? `<div style="font-size:9.5pt;color:#334155;margin-top:2px;">${_esc(kop.alamat)}</div>` : ''}
                    ${kop.kontak ? `<div style="font-size:9.5pt;color:#334155;margin-top:1px;">${_esc(kop.kontak)}</div>` : ''}
                </div>`;
            } else {
                const showLeft = ['kiri_kanan', 'kiri', 'banner'].includes(logoPos) && kop.logo_kiri_url;
                const rightSrc = logoPos === 'kanan' ? (kop.logo_kanan_url || kop.logo_kiri_url) : kop.logo_kanan_url;
                const showRight = ((logoPos === 'kiri_kanan' && kop.logo_kanan_url) || (logoPos === 'kanan' && rightSrc));
                kopHtml = `<div style="display:flex;align-items:center;gap:14px;border-bottom:${kopBorderCss};padding-bottom:10px;margin-bottom:18px;">
                    ${showLeft ? `<img src="${_esc(kop.logo_kiri_url)}" style="width:${logoSize}px;height:${logoSize}px;object-fit:contain;flex-shrink:0;">` : ''}
                    <div style="flex:1;text-align:${kopAlign};">
                        <div style="font-size:12pt;font-weight:700;text-transform:uppercase;">${_esc(kop.baris_1)}</div>
                        <div style="font-size:15pt;font-weight:800;text-transform:uppercase;">${_esc(kop.baris_2)}</div>
                        ${kop.sub_judul ? `<div style="font-size:10pt;font-style:italic;margin-top:2px;">${_esc(kop.sub_judul)}</div>` : ''}
                        ${kop.alamat ? `<div style="font-size:9.5pt;color:#334155;margin-top:2px;">${_esc(kop.alamat)}</div>` : ''}
                        ${kop.kontak ? `<div style="font-size:9.5pt;color:#334155;margin-top:1px;">${_esc(kop.kontak)}</div>` : ''}
                    </div>
                    ${showRight ? `<img src="${_esc(rightSrc)}" style="width:${logoSize}px;height:${logoSize}px;object-fit:contain;flex-shrink:0;">` : ''}
                </div>`;
            }
        }

        const nomor = suratData.nomor_surat || '001/SRT/BIP/XI/2026';
        const lamp = suratData.lampiran_ket || '-';
        const perihal = suratData.perihal || 'Perihal Surat Keluar';
        let headerHtml = '';
        if (layout.header_mode === 'judul_tengah') {
            const judul = (layout.judul_surat || '').trim() || perihal.toUpperCase();
            headerHtml = `<div style="text-align:center;margin-bottom:18px;"><div style="font-size:13.5pt;font-weight:800;letter-spacing:.6px;text-transform:uppercase;${layout.judul_underline ? 'text-decoration:underline;' : ''}">${_esc(judul)}</div><div style="font-size:11pt;margin-top:2px;">Nomor: <strong>${_esc(nomor)}</strong></div></div>`;
        } else if (layout.header_mode === 'nomor_atas') {
            headerHtml = `<div style="text-align:right;margin-bottom:10px;">${_esc(kota)}, ${_esc(tglStr)}</div><div style="margin-bottom:16px;"><table style="border-collapse:collapse;"><tr><td style="padding:1px 8px 1px 0;">Nomor</td><td style="padding:1px 6px;">:</td><td><strong>${_esc(nomor)}</strong></td></tr><tr><td style="padding:1px 8px 1px 0;">Lampiran</td><td style="padding:1px 6px;">:</td><td>${_esc(lamp)}</td></tr><tr><td style="padding:1px 8px 1px 0;">Perihal</td><td style="padding:1px 6px;">:</td><td><strong>${_esc(perihal)}</strong></td></tr></table></div>`;
        } else {
            headerHtml = `<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:18px;"><table style="border-collapse:collapse;"><tr><td style="padding:1px 8px 1px 0;">Nomor</td><td style="padding:1px 6px;">:</td><td><strong>${_esc(nomor)}</strong></td></tr><tr><td style="padding:1px 8px 1px 0;">Lampiran</td><td style="padding:1px 6px;">:</td><td>${_esc(lamp)}</td></tr><tr><td style="padding:1px 8px 1px 0;">Perihal</td><td style="padding:1px 6px;">:</td><td><strong>${_esc(perihal)}</strong></td></tr></table><div style="white-space:nowrap;">${_esc(kota)}, ${_esc(tglStr)}</div></div>`;
        }

        const kepadaHtml = (layout.show_kepada && suratData.tujuan) ? `<div style="margin-bottom:16px;">Kepada Yth.<br><strong>${_esc(suratData.tujuan)}</strong><br>di Tempat</div>` : '';
        const isiHtml = `<div style="min-height:85mm;margin:12px 0 24px 0;">${_renderBody(suratData.isi || '')}</div>`;
        const ttdJustify = layout.ttd_position === 'kiri' ? 'flex-start' : (layout.ttd_position === 'tengah' ? 'center' : (layout.ttd_position === 'dua_kolom' ? 'space-between' : 'flex-end'));
        const capPosCss = layout.cap_position === 'tengah' ? 'left:50%;transform:translateX(-50%);' : (layout.cap_position === 'kanan' ? 'right:-10px;left:auto;' : 'left:-18px;');
        const spaceH = parseInt(layout.ttd_space_height || 76, 10);

        let ttd2Html = '';
        if (layout.ttd_position === 'dua_kolom') {
            ttd2Html = `<div style="width:240px;text-align:${layout.ttd_align};">${layout.ttd2_prefix ? `<div>${_esc(layout.ttd2_prefix)}</div>` : ''}<div>${_esc(layout.ttd2_jabatan || 'Mengetahui,')}</div><div style="height:${spaceH}px;margin:4px 0;"></div><div style="font-weight:700;text-decoration:underline;">${_esc(layout.ttd2_nama || '........................................')}</div>${layout.ttd2_niy ? `<div>NIY. ${_esc(layout.ttd2_niy)}</div>` : ''}</div>`;
        }
        const capHtml = (kop.cap_gambar_url && layout.cap_position !== 'none') ? `<img src="${_esc(kop.cap_gambar_url)}" style="position:absolute;${capPosCss}top:0;height:${spaceH}px;opacity:.7;pointer-events:none;">` : '';
        const ttd1Html = `<div style="width:260px;text-align:${layout.ttd_align};transform:translateX(${parseInt(layout.ttd_offset_x || 0, 10)}px);">${layout.ttd_show_date ? `<div>${_esc(kota)}, ${_esc(tglStr)}</div>` : ''}${layout.ttd_prefix_text ? `<div>${_esc(layout.ttd_prefix_text)}</div>` : ''}<div>${_esc(suratData.jabatan_ttd || kop.penandatangan_jabatan || 'Pimpinan')}</div><div style="position:relative;height:${spaceH}px;margin:4px 0;border:1px dashed #cbd5e1;border-radius:8px;display:flex;align-items:center;justify-content:center;">${capHtml}<span style="font-family:sans-serif;font-size:10px;color:#94a3b8;position:relative;z-index:2;">Area TTD &amp; Cap</span></div><div style="font-weight:700;text-decoration:underline;">${_esc(suratData.penandatangan || kop.penandatangan_nama || 'Nama Penandatangan')}</div>${(suratData.niy_ttd || kop.penandatangan_niy) ? `<div>NIY. ${_esc(suratData.niy_ttd || kop.penandatangan_niy)}</div>` : ''}</div>`;

        return `<div style="font-family:${fontCss};font-size:${layout.font_size}pt;line-height:${layout.line_height};padding:${layout.margin_top}mm ${layout.margin_right}mm ${layout.margin_bottom}mm ${layout.margin_left}mm;">${kopHtml}${headerHtml}${kepadaHtml}${isiHtml}<div style="display:flex;justify-content:${ttdJustify};align-items:flex-end;gap:24px;margin-top:${parseInt(layout.ttd_margin_top || 24, 10)}px;">${ttd2Html}${ttd1Html}</div></div>`;
    };
}

let modalTemplateMode = 'manual'; // 'manual' | 'template'
const IS_SEKOLAH_SCOPE = <?= json_encode($scope === 'sekolah') ?>;

function previewKopBannerFile(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('kopBannerPreviewImg').src = e.target.result;
            document.getElementById('kopBannerPreviewWrap').classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function setSuratTemplateMode(mode) {
    modalTemplateMode = (mode === 'template') ? 'template' : 'manual';
    const btnNon = document.getElementById('btnModeNonTemplate');
    const btnTpl = document.getElementById('btnModePakaiTemplate');
    const listSec = document.getElementById('wrap_template_list_section');

    if (modalTemplateMode === 'template') {
        btnTpl.className = 'text-left p-3 rounded-xl border-2 border-indigo-600 bg-white cursor-pointer transition-all shadow-xs';
        btnNon.className = 'text-left p-3 rounded-xl border-2 border-slate-200 bg-white/70 hover:border-indigo-400 cursor-pointer transition-all';
        listSec.classList.remove('hidden');
        filterTemplatesByJenjang();
    } else {
        btnNon.className = 'text-left p-3 rounded-xl border-2 border-indigo-600 bg-white cursor-pointer transition-all shadow-xs';
        btnTpl.className = 'text-left p-3 rounded-xl border-2 border-slate-200 bg-white/70 hover:border-indigo-400 cursor-pointer transition-all';
        listSec.classList.add('hidden');
        document.getElementById('surat_template_id').value = '';
        modalCurrentTemplate = null;
        renderModalDynamicFields([], {});
        modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT);
        modalHasCustomLayout = false;
        syncModalLayoutControlsFromState();
        refreshModalPreviewIfOpen();
    }
}

function filterTemplatesByJenjang(preserveTplId = '') {
    const unit = document.getElementById('surat_unit').value;
    document.getElementById('lblTemplateJenjang').textContent = unit;
    const sel = document.getElementById('surat_template_id');
    const cardsBox = document.getElementById('templateJenjangCards');
    const currentVal = preserveTplId !== '' ? String(preserveTplId) : sel.value;

    const matching = PERSURATAN_TEMPLATES.filter(t => !t.unit_nama || t.unit_nama === unit);
    // Urutkan: template spesifik unit duluan, baru template umum semua jenjang
    matching.sort((a, b) => ((b.unit_nama === unit ? 1 : 0) - (a.unit_nama === unit ? 1 : 0)));

    sel.innerHTML = '<option value="">-- Pilih Template untuk Jenjang ' + unit + ' --</option>';
    cardsBox.innerHTML = '';

    if (!matching.length) {
        cardsBox.innerHTML = `<div class="sm:col-span-2 p-3 rounded-xl bg-white border border-amber-200 text-xs text-amber-800">
            Belum ada template khusus untuk jenjang <strong>${unit}</strong>. Silakan buat dulu di menu <strong>Template Surat</strong>.
        </div>`;
        return;
    }

    matching.forEach(t => {
        const opt = document.createElement('option');
        opt.value = String(t.id);
        opt.textContent = t.nama_template + (t.unit_nama ? ` [${t.unit_nama}]` : ' [Semua Jenjang]');
        sel.appendChild(opt);

        const isSel = (String(t.id) === String(currentVal));
        const card = document.createElement('button');
        card.type = 'button';
        card.className = 'text-left p-2.5 rounded-xl border transition-all cursor-pointer '
            + (isSel ? 'border-indigo-600 bg-indigo-100/70 shadow-xs' : 'border-slate-200 bg-white hover:border-indigo-400');
        card.onclick = function() {
            sel.value = String(t.id);
            onSelectSuratTemplate(false, {});
            filterTemplatesByJenjang(String(t.id));
        };
        const badge = t.unit_nama ? `<span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[9px] font-bold">${t.unit_nama}</span>` : `<span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[9px] font-bold">Semua Jenjang</span>`;
        card.innerHTML = `<div class="flex items-center justify-between gap-1">
            <span class="text-xs font-extrabold text-slate-900 truncate">${t.nama_template}</span>${badge}
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5">${(t.fields || []).length} isian &bull; Kertas ${(t.layout && t.layout.paper_size) || 'F4'}</div>`;
        cardsBox.appendChild(card);
    });

    if (currentVal && matching.some(t => String(t.id) === String(currentVal))) {
        sel.value = String(currentVal);
    }
}

function applyTtdModeFromSettings() {
    const unit = document.getElementById('surat_unit').value;
    const kop = PERSURATAN_MODAL_KOP[unit] || {};
    const modeEl = document.getElementById('surat_ttd_mode');
    const mode = modeEl ? modeEl.value : 'manual';
    const inputNama = document.getElementById('surat_penandatangan');
    const inputJab = document.getElementById('surat_penandatangan_jabatan');
    const inputNiy = document.getElementById('surat_penandatangan_niy');
    const infoEl = document.getElementById('infoKepsekTtd');

    if (mode === 'kepsek') {
        const ksNama = kop.kepsek_nama || kop.penandatangan_nama || '';
        const ksJab = kop.kepsek_jabatan || kop.penandatangan_jabatan || (IS_SEKOLAH_SCOPE ? ('Kepala ' + unit) : 'Ketua Yayasan');
        const ksNip = kop.kepsek_nip || kop.penandatangan_niy || '';
        inputNama.value = ksNama;
        inputNama.readOnly = IS_SEKOLAH_SCOPE && ksNama !== '';
        inputNama.classList.toggle('bg-emerald-50/70', ksNama !== '');
        inputJab.value = ksJab;
        inputNiy.value = ksNip;
        if (infoEl) {
            infoEl.classList.remove('hidden');
            if (IS_SEKOLAH_SCOPE) {
                infoEl.textContent = ksNama
                    ? `Otomatis Pengaturan Sistem: ${ksJab} — ${ksNama}` + (ksNip ? ` (NIP/NIY: ${ksNip})` : '')
                    : `Kepala Sekolah unit ${unit} belum diisi di Pengaturan Sistem -> Identitas Sekolah.`;
            } else {
                infoEl.textContent = ksNama
                    ? `Otomatis Pengaturan KOP Yayasan: ${ksJab} — ${ksNama}` + (ksNip ? ` (NIY: ${ksNip})` : '')
                    : `Nama Penandatangan Yayasan belum diisi di Pengaturan Surat -> Pengaturan KOP.`;
            }
        }
    } else {
        inputNama.readOnly = false;
        inputNama.classList.remove('bg-emerald-50/70');
        inputJab.value = kop.penandatangan_jabatan || ('Pimpinan ' + unit);
        inputNiy.value = kop.penandatangan_niy || '';
        if (infoEl) infoEl.classList.add('hidden');
    }
    refreshModalPreviewIfOpen();
}

function onSuratUnitChanged() {
    if (document.getElementById('surat_arah').value === 'keluar') {
        if (modalTemplateMode === 'template') {
            filterTemplatesByJenjang();
        }
        applyTtdModeFromSettings();
        if (modalCurrentSubjectType === 'siswa' || modalCurrentSubjectType === 'pegawai') {
            fetchSubjectLookup(false);
        }
    }
    autoGenerateNomorIfKeluar();
    refreshModalPreviewIfOpen();
}

function useTemplateToCreateSurat(tplId) {
    openSuratModal('keluar', null, tplId);
}

function findTemplateById(id) {
    return PERSURATAN_TEMPLATES.find(t => String(t.id) === String(id)) || null;
}

function formatTanggalIndoJS(ymd) {
    if (!ymd) return '';
    const d = new Date(ymd + 'T00:00:00');
    if (isNaN(d.getTime())) return ymd;
    const bln = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return `${d.getDate()} ${bln[d.getMonth()] || ''} ${d.getFullYear()}`;
}

function syncModalLayoutControlsFromState() {
    document.getElementById('ml_logo_position').value = modalCurrentLayout.logo_position || 'kiri_kanan';
    document.getElementById('ml_ttd_position').value = modalCurrentLayout.ttd_position || 'kanan';
    document.getElementById('ml_ttd_offset_x').value = parseInt(modalCurrentLayout.ttd_offset_x || 0, 10);
    document.getElementById('ml_cap_position').value = modalCurrentLayout.cap_position || 'kiri';
    document.getElementById('ml_header_mode').value = modalCurrentLayout.header_mode || 'resmi_kanan';
    document.getElementById('ml_judul_surat').value = modalCurrentLayout.judul_surat || '';
    document.getElementById('ml_paper_size').value = modalCurrentLayout.paper_size || 'F4';
    document.getElementById('ml_ttd_show_date').checked = !!modalCurrentLayout.ttd_show_date;
    document.getElementById('surat_custom_layout_json').value = modalHasCustomLayout ? JSON.stringify(modalCurrentLayout) : '';
}

function syncModalLayoutFromControls() {
    modalHasCustomLayout = true;
    modalCurrentLayout.logo_position = document.getElementById('ml_logo_position').value;
    modalCurrentLayout.ttd_position = document.getElementById('ml_ttd_position').value;
    modalCurrentLayout.ttd_offset_x = parseInt(document.getElementById('ml_ttd_offset_x').value || 0, 10);
    modalCurrentLayout.cap_position = document.getElementById('ml_cap_position').value;
    modalCurrentLayout.header_mode = document.getElementById('ml_header_mode').value;
    modalCurrentLayout.judul_surat = document.getElementById('ml_judul_surat').value;
    modalCurrentLayout.paper_size = document.getElementById('ml_paper_size').value;
    modalCurrentLayout.ttd_show_date = document.getElementById('ml_ttd_show_date').checked;
    document.getElementById('surat_custom_layout_json').value = JSON.stringify(modalCurrentLayout);
    refreshModalPreviewIfOpen();
}

function resetModalLayoutOverride() {
    modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT, modalCurrentTemplate ? (modalCurrentTemplate.layout || {}) : {});
    modalHasCustomLayout = !!modalCurrentTemplate;
    syncModalLayoutControlsFromState();
    refreshModalPreviewIfOpen();
}

function toggleCustomLayoutModalPanel() {
    document.getElementById('wrap_modal_layout_override').classList.toggle('hidden');
}

function toggleSuratModalPreview() {
    const wrap = document.getElementById('wrap_modal_preview');
    wrap.classList.toggle('hidden');
    if (!wrap.classList.contains('hidden')) {
        refreshModalPreviewIfOpen();
    }
}

function refreshModalPreviewIfOpen() {
    const wrap = document.getElementById('wrap_modal_preview');
    if (!wrap || wrap.classList.contains('hidden')) return;
    const paper = document.getElementById('modalPreviewPaper');
    const box = document.getElementById('modalPreviewBox');
    const unit = document.getElementById('surat_unit').value;
    const kop = PERSURATAN_MODAL_KOP[unit] || Object.values(PERSURATAN_MODAL_KOP)[0] || {};
    const isA4 = modalCurrentLayout.paper_size === 'A4';
    paper.style.width = isA4 ? '210mm' : '215mm';
    paper.style.minHeight = isA4 ? '297mm' : '330mm';
    paper.innerHTML = window.buildLetterPaperHTML(modalCurrentLayout, kop, {
        nomor_surat: document.getElementById('surat_nomor').value,
        lampiran_ket: document.getElementById('surat_lampiran').value,
        perihal: document.getElementById('surat_perihal').value,
        tujuan: document.getElementById('surat_tujuan').value,
        isi: document.getElementById('surat_isi').value,
        penandatangan: document.getElementById('surat_penandatangan').value,
        jabatan_ttd: document.getElementById('surat_penandatangan_jabatan').value,
        niy_ttd: document.getElementById('surat_penandatangan_niy').value,
        tanggal_indo: formatTanggalIndoJS(document.getElementById('surat_tanggal').value),
    });
    paper.style.transform = 'scale(1)';
    const scale = Math.min(1, Math.max(0.35, (box.clientWidth - 24) / (paper.offsetWidth || 812)));
    paper.style.transform = `scale(${scale})`;
    paper.style.marginBottom = `-${Math.round((paper.offsetHeight || 1100) * (1 - scale))}px`;
}

function renderModalDynamicFields(fields, presetValues = {}) {
    const wrap = document.getElementById('wrap_template_fields');
    const container = document.getElementById('templateDynamicInputs');
    container.innerHTML = '';
    modalTemplateValues = {};
    modalFieldInputMap = {};
    modalSubjectExtras = {};

    setupSubjectLookupUI(modalCurrentTemplate);

    if (!fields || !fields.length) {
        if (modalCurrentSubjectType === 'none') {
            wrap.classList.add('hidden');
        } else {
            wrap.classList.remove('hidden');
        }
        document.getElementById('surat_template_values_json').value = '';
        return;
    }

    wrap.classList.remove('hidden');
    fields.forEach(f => {
        const key = f.key;
        const initVal = (presetValues && Object.prototype.hasOwnProperty.call(presetValues, key))
            ? presetValues[key]
            : (f.default_value || '');
        modalTemplateValues[key] = initVal;

        const fieldDiv = document.createElement('div');
        if (f.type === 'textarea') fieldDiv.className = 'sm:col-span-2';

        const lbl = document.createElement('label');
        lbl.className = 'block text-xs font-bold text-slate-700 mb-1';
        lbl.textContent = f.label + (f.required ? ' *' : '');
        fieldDiv.appendChild(lbl);

        let inputEl;
        if (f.type === 'textarea') {
            inputEl = document.createElement('textarea');
            inputEl.rows = 2;
        } else if (f.type === 'select') {
            inputEl = document.createElement('select');
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = '-- Pilih ' + f.label + ' --';
            inputEl.appendChild(emptyOpt);
            String(f.options || '').split(',').map(s => s.trim()).filter(Boolean).forEach(optTxt => {
                const o = document.createElement('option');
                o.value = optTxt;
                o.textContent = optTxt;
                inputEl.appendChild(o);
            });
        } else {
            inputEl = document.createElement('input');
            inputEl.type = f.type === 'date' ? 'date' : 'text';
            if (f.placeholder) inputEl.placeholder = f.placeholder;
        }

        inputEl.className = 'w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs font-semibold text-slate-800 outline-none focus:border-indigo-500';
        inputEl.value = initVal;
        inputEl.addEventListener('input', function() {
            modalTemplateValues[key] = this.value;
            document.getElementById('surat_template_values_json').value = JSON.stringify(modalTemplateValues);
            applyTemplateFieldsToBody(false);
        });
        inputEl.addEventListener('change', function() {
            modalTemplateValues[key] = this.value;
            document.getElementById('surat_template_values_json').value = JSON.stringify(modalTemplateValues);
            applyTemplateFieldsToBody(false);
        });

        modalFieldInputMap[key] = inputEl;
        fieldDiv.appendChild(inputEl);
        container.appendChild(fieldDiv);
    });
    document.getElementById('surat_template_values_json').value = JSON.stringify(modalTemplateValues);
}

function resolveTemplateSubjectType(tpl) {
    if (!tpl) return 'none';
    const src = String(tpl.target_source || '').toLowerCase();
    if (src === 'siswa' || src === 'pegawai') return src;
    if (src === 'none') return 'none';
    const keys = (tpl.fields || []).map(f => String(f.key || '').toLowerCase());
    if (keys.includes('nama_siswa') || keys.includes('nis_nisn')) return 'siswa';
    if (keys.includes('nama_pegawai') || keys.includes('nama_guru')) return 'pegawai';
    return 'none';
}

function setupSubjectLookupUI(tpl) {
    const box = document.getElementById('wrap_subject_lookup');
    const titleEl = document.getElementById('lblSubjectLookupTitle');
    const descEl = document.getElementById('lblSubjectLookupDesc');
    const inputEl = document.getElementById('subjectSearchInput');
    const ddEl = document.getElementById('subjectSearchDropdown');
    const badgeEl = document.getElementById('subjectSelectedBadge');
    const allUnitEl = document.getElementById('subjectSearchAllUnit');

    modalCurrentSubjectType = resolveTemplateSubjectType(tpl);
    if (ddEl) {
        ddEl.classList.add('hidden');
        ddEl.innerHTML = '';
    }
    if (badgeEl) {
        badgeEl.classList.add('hidden');
        badgeEl.classList.remove('flex');
        badgeEl.innerHTML = '';
    }
    if (inputEl) inputEl.value = '';

    if (modalCurrentSubjectType === 'none') {
        box.classList.add('hidden');
        return;
    }

    box.classList.remove('hidden');
    if (modalCurrentSubjectType === 'siswa') {
        titleEl.textContent = 'Cari & Pilih Siswa (Auto-Fill Data Siswa)';
        descEl.textContent = 'Ketik nama siswa, NIS/NISN, atau kelas — semua data biodata surat siswa otomatis terisi.';
        inputEl.placeholder = 'Ketik nama siswa / NIS / NISN / kelas...';
        if (allUnitEl) allUnitEl.checked = (tpl && !tpl.unit_nama && !IS_SEKOLAH_SCOPE);
    } else {
        titleEl.textContent = 'Cari & Pilih Guru / Pegawai (Auto-Fill Data Pegawai)';
        descEl.textContent = 'Ketik nama guru/pegawai, NIY, atau jabatan — semua data di bawah otomatis terisi.';
        inputEl.placeholder = 'Ketik nama guru/pegawai / NIY / jabatan...';
        if (allUnitEl) allUnitEl.checked = (tpl && !tpl.unit_nama);
    }
}

function onSubjectSearchFocus() {
    fetchSubjectLookup(true);
}

function onSubjectSearchInput() {
    clearTimeout(modalSubjectSearchTimer);
    modalSubjectSearchTimer = setTimeout(() => fetchSubjectLookup(true), 180);
}

function fetchSubjectLookup(openDropdown = true) {
    if (modalCurrentSubjectType !== 'siswa' && modalCurrentSubjectType !== 'pegawai') return;
    const ddEl = document.getElementById('subjectSearchDropdown');
    const inputEl = document.getElementById('subjectSearchInput');
    const allUnitEl = document.getElementById('subjectSearchAllUnit');
    const unitVal = (allUnitEl && allUnitEl.checked) ? '' : (document.getElementById('surat_unit').value || '');
    const q = inputEl ? inputEl.value.trim() : '';

    if (openDropdown && ddEl) {
        ddEl.innerHTML = '<div class="p-3 text-xs text-slate-400">Memuat data...</div>';
        ddEl.classList.remove('hidden');
    }

    const endpoint = `<?= url('persuratan/api/subject-search') ?>?type=${encodeURIComponent(modalCurrentSubjectType)}&unit_nama=${encodeURIComponent(unitVal)}&q=${encodeURIComponent(q)}&limit=40`;
    fetch(endpoint)
        .then(r => r.json())
        .then(res => {
            if (!ddEl) return;
            if (res && res.success === false) {
                ddEl.innerHTML = '';
                const errDiv = document.createElement('div');
                errDiv.className = 'p-3 text-xs text-rose-600';
                errDiv.textContent = res.message || 'Gagal memuat data pencarian.';
                ddEl.appendChild(errDiv);
                if (openDropdown) ddEl.classList.remove('hidden');
                return;
            }
            const items = (res && res.success && Array.isArray(res.items)) ? res.items : [];
            if (!items.length) {
                ddEl.innerHTML = `<div class="p-3 text-xs text-slate-500">Tidak ada data ${modalCurrentSubjectType === 'siswa' ? 'siswa' : 'guru/pegawai'} yang cocok.${unitVal ? ' Coba centang <strong>Semua Unit</strong> di kanan atas.' : ''}</div>`;
                if (openDropdown) ddEl.classList.remove('hidden');
                return;
            }
            ddEl.innerHTML = '';
            items.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-3.5 py-2.5 hover:bg-emerald-50 transition-colors cursor-pointer block';
                const titleDiv = document.createElement('div');
                titleDiv.className = 'text-xs font-extrabold text-slate-900';
                titleDiv.textContent = item.label || '';
                btn.appendChild(titleDiv);
                if (item.sublabel) {
                    const subDiv = document.createElement('div');
                    subDiv.className = 'text-[10px] text-slate-500 mt-0.5';
                    subDiv.textContent = item.sublabel;
                    btn.appendChild(subDiv);
                }
                btn.onclick = () => applySubjectToTemplate(item);
                ddEl.appendChild(btn);
            });
            if (openDropdown) ddEl.classList.remove('hidden');
        })
        .catch(() => {
            if (ddEl && openDropdown) {
                ddEl.innerHTML = '<div class="p-3 text-xs text-rose-600">Gagal memuat data pencarian.</div>';
            }
        });
}

function applySubjectToTemplate(item) {
    if (!item || !item.fields) return;
    const fMap = item.fields;
    modalSubjectExtras = Object.assign({}, fMap);

    const fields = modalCurrentTemplate ? (modalCurrentTemplate.fields || []) : [];
    fields.forEach(f => {
        const key = String(f.key || '');
        if (!key) return;
        let matched = Object.prototype.hasOwnProperty.call(fMap, key) ? fMap[key] : undefined;
        if (matched === undefined) {
            const lk = key.toLowerCase();
            if (Object.prototype.hasOwnProperty.call(fMap, lk)) matched = fMap[lk];
        }
        if (matched !== undefined) {
            modalTemplateValues[key] = matched;
            const el = modalFieldInputMap[key];
            if (el) {
                if (el.tagName === 'SELECT') {
                    const optMatch = Array.from(el.options).find(o => o.value.toLowerCase() === String(matched).toLowerCase());
                    if (optMatch) el.value = optMatch.value;
                } else {
                    el.value = matched;
                }
            }
        }
    });

    document.getElementById('surat_template_values_json').value = JSON.stringify(modalTemplateValues);
    const inputEl = document.getElementById('subjectSearchInput');
    const ddEl = document.getElementById('subjectSearchDropdown');
    const badgeEl = document.getElementById('subjectSelectedBadge');
    if (inputEl) inputEl.value = fMap.nama_siswa || fMap.nama_pegawai || fMap.nama || item.label || '';
    if (ddEl) ddEl.classList.add('hidden');
    if (badgeEl) {
        badgeEl.textContent = 'Terpilih: ' + (item.label || '');
        badgeEl.classList.remove('hidden');
        badgeEl.classList.add('flex');
    }

    applyTemplateFieldsToBody(true);
}

function clearSubjectSelection() {
    modalSubjectExtras = {};
    const inputEl = document.getElementById('subjectSearchInput');
    const ddEl = document.getElementById('subjectSearchDropdown');
    const badgeEl = document.getElementById('subjectSelectedBadge');
    if (inputEl) inputEl.value = '';
    if (ddEl) ddEl.classList.add('hidden');
    if (badgeEl) {
        badgeEl.classList.add('hidden');
        badgeEl.classList.remove('flex');
        badgeEl.textContent = '';
    }
}

document.addEventListener('click', function(ev) {
    const wrap = document.getElementById('wrap_subject_lookup');
    const dd = document.getElementById('subjectSearchDropdown');
    if (wrap && dd && !wrap.contains(ev.target)) {
        dd.classList.add('hidden');
    }
});

function resolvePlaceholders(str, valuesMap) {
    const sysMap = {
        nomor_surat: document.getElementById('surat_nomor').value || '',
        tanggal_surat: formatTanggalIndoJS(document.getElementById('surat_tanggal').value || ''),
        unit: document.getElementById('surat_unit').value || '',
        perihal: document.getElementById('surat_perihal').value || '',
        tujuan: document.getElementById('surat_tujuan').value || '',
        penandatangan: document.getElementById('surat_penandatangan').value || '',
    };
    return String(str || '').replace(/\{\{([a-zA-Z0-9_]+)\}\}/g, (full, k) => {
        if (Object.prototype.hasOwnProperty.call(valuesMap, k) && String(valuesMap[k]).trim() !== '') {
            return valuesMap[k];
        }
        if (Object.prototype.hasOwnProperty.call(modalSubjectExtras, k) && String(modalSubjectExtras[k]).trim() !== '') {
            return modalSubjectExtras[k];
        }
        if (Object.prototype.hasOwnProperty.call(sysMap, k) && String(sysMap[k]).trim() !== '') {
            return sysMap[k];
        }
        return full;
    });
}

function applyTemplateFieldsToBody(overwritePerihal = false) {
    if (!modalCurrentTemplate) return;
    document.getElementById('surat_isi').value = resolvePlaceholders(modalCurrentTemplate.isi_template || '', modalTemplateValues);
    if (modalCurrentTemplate.default_perihal && (overwritePerihal || modalCurrentTemplate.default_perihal.includes('{{'))) {
        document.getElementById('surat_perihal').value = resolvePlaceholders(modalCurrentTemplate.default_perihal, modalTemplateValues);
    }
    refreshModalPreviewIfOpen();
}

function inferJenisIdForTemplate(tpl) {
    if (!tpl) return '';
    if (tpl.jenis_id) return String(tpl.jenis_id);
    const hay = ((tpl.nama_template || '') + ' ' + ((tpl.layout && tpl.layout.judul_surat) || '') + ' ' + (tpl.default_perihal || '')).toLowerCase();
    if (!hay.trim()) return '';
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
        if (hay.includes(kw)) {
            const hit = PERSURATAN_JENIS_LIST.find(j => j.kode_surat === kode);
            if (hit) return hit.id;
        }
    }
    const direct = PERSURATAN_JENIS_LIST.find(j => j.nama_jenis && hay.includes(j.nama_jenis.toLowerCase()));
    return direct ? direct.id : '';
}

function onSelectSuratTemplate(isEditRestore = false, presetValues = {}) {
    const tplId = document.getElementById('surat_template_id').value;
    const tpl = findTemplateById(tplId);
    modalCurrentTemplate = tpl;

    if (!tpl) {
        renderModalDynamicFields([], {});
        if (!isEditRestore) {
            modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT);
            modalHasCustomLayout = false;
            syncModalLayoutControlsFromState();
        }
        refreshModalPreviewIfOpen();
        return;
    }

    if (!isEditRestore) {
        if (tpl.unit_nama) {
            document.getElementById('surat_unit').value = tpl.unit_nama;
            applyTtdModeFromSettings();
        }
        const resolvedJenisId = inferJenisIdForTemplate(tpl);
        if (resolvedJenisId) {
            document.getElementById('surat_jenis').value = resolvedJenisId;
        }
        if (tpl.default_lampiran) {
            document.getElementById('surat_lampiran').value = tpl.default_lampiran;
        }
        if (tpl.default_perihal) {
            document.getElementById('surat_perihal').value = tpl.default_perihal;
        }
        modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT, tpl.layout || {});
        modalHasCustomLayout = true;
        syncModalLayoutControlsFromState();
        autoGenerateNomorIfKeluar(true);
    }

    renderModalDynamicFields(tpl.fields || [], presetValues);
    if (!isEditRestore) {
        applyTemplateFieldsToBody(true);
    }
    refreshModalPreviewIfOpen();
}

function openSuratModal(arah, data = null, presetTemplateId = null) {
    const modal = document.getElementById('modalSurat');
    document.getElementById('surat_arah').value = arah;
    document.getElementById('surat_id').value = data ? (data.id || '') : '';
    document.getElementById('modalSuratTitle').textContent = (data ? 'Edit ' : 'Tambah ') + (arah === 'masuk' ? 'Surat Masuk' : 'Surat Keluar');

    const isMasuk = (arah === 'masuk');
    document.getElementById('wrap_tgl_terima').style.display = isMasuk ? '' : 'none';
    document.getElementById('wrap_pengirim').style.display = isMasuk ? '' : 'none';
    document.getElementById('wrap_disposisi').style.display = isMasuk ? '' : 'none';
    document.getElementById('wrap_tujuan').style.display = isMasuk ? 'none' : '';
    document.getElementById('wrap_penandatangan').style.display = isMasuk ? 'none' : '';
    document.getElementById('wrap_lampiran').style.display = isMasuk ? 'none' : '';
    document.getElementById('btnGenNomor').style.display = isMasuk ? 'none' : '';
    document.getElementById('wrap_template_picker').classList.toggle('hidden', isMasuk);
    document.getElementById('wrap_modal_layout_override').classList.add('hidden');
    document.getElementById('wrap_modal_preview').classList.add('hidden');

    if (data) {
        document.getElementById('surat_unit').value = data.unit_nama || '<?= e($units[0] ?? 'Yayasan') ?>';
        document.getElementById('surat_jenis').value = data.jenis_id || '';
        document.getElementById('surat_sifat').value = data.sifat_surat || 'Biasa';
        document.getElementById('surat_nomor').value = data.nomor_surat || '';
        document.getElementById('surat_nomor_urut').value = data.nomor_urut || '';
        document.getElementById('surat_tanggal').value = data.tanggal_surat || '<?= date('Y-m-d') ?>';
        document.getElementById('surat_tgl_terima').value = data.tanggal_diterima || '';
        document.getElementById('surat_pengirim').value = data.pengirim || '';
        document.getElementById('surat_tujuan').value = data.tujuan || '';
        document.getElementById('surat_perihal').value = data.perihal || '';
        document.getElementById('surat_isi').value = data.isi_ringkas || '';
        document.getElementById('surat_disposisi').value = data.disposisi || '';
        document.getElementById('surat_penandatangan').value = data.penandatangan || '';
        document.getElementById('surat_lampiran').value = data.lampiran_ket || '-';
        document.getElementById('surat_status').value = data.status_surat || (isMasuk ? 'Diterima' : 'Terkirim');
        if (document.getElementById('surat_ttd_mode')) {
            document.getElementById('surat_ttd_mode').value = data.ttd_mode || 'kepsek';
        }
        applyTtdModeFromSettings();
        if (data.penandatangan && (data.ttd_mode === 'manual' || !IS_SEKOLAH_SCOPE)) {
            document.getElementById('surat_penandatangan').value = data.penandatangan;
        }

        let parsedLayout = null;
        try { parsedLayout = data.custom_layout_json ? JSON.parse(data.custom_layout_json) : null; } catch (e) {}
        let parsedVals = {};
        try { parsedVals = data.template_values_json ? JSON.parse(data.template_values_json) : {}; } catch (e) {}

        if (data.template_id) {
            setSuratTemplateMode('template');
            filterTemplatesByJenjang(String(data.template_id));
            document.getElementById('surat_template_id').value = String(data.template_id);
        } else {
            setSuratTemplateMode('manual');
            document.getElementById('surat_template_id').value = '';
        }

        if (parsedLayout && typeof parsedLayout === 'object') {
            modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT, parsedLayout);
            modalHasCustomLayout = true;
        } else {
            const tplObj = data.template_id ? findTemplateById(data.template_id) : null;
            modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT, tplObj ? (tplObj.layout || {}) : {});
            modalHasCustomLayout = !!tplObj;
        }
        syncModalLayoutControlsFromState();
        onSelectSuratTemplate(true, parsedVals || {});
    } else {
        document.getElementById('surat_nomor').value = '';
        document.getElementById('surat_nomor_urut').value = '';
        document.getElementById('surat_jenis').value = '';
        document.getElementById('surat_pengirim').value = '';
        document.getElementById('surat_tujuan').value = '';
        document.getElementById('surat_perihal').value = '';
        document.getElementById('surat_isi').value = '';
        document.getElementById('surat_disposisi').value = '';
        document.getElementById('surat_penandatangan').value = '';
        document.getElementById('surat_lampiran').value = '-';
        document.getElementById('surat_status').value = isMasuk ? 'Diterima' : 'Terkirim';
        if (document.getElementById('surat_ttd_mode')) {
            document.getElementById('surat_ttd_mode').value = 'kepsek';
        }
        applyTtdModeFromSettings();
        modalCurrentLayout = Object.assign({}, PERSURATAN_DEFAULT_LAYOUT);
        modalHasCustomLayout = false;
        syncModalLayoutControlsFromState();

        if (!isMasuk && presetTemplateId) {
            const presetObj = findTemplateById(presetTemplateId);
            if (presetObj && presetObj.unit_nama) {
                document.getElementById('surat_unit').value = presetObj.unit_nama;
                applyTtdModeFromSettings();
            }
            setSuratTemplateMode('template');
            filterTemplatesByJenjang(String(presetTemplateId));
            document.getElementById('surat_template_id').value = String(presetTemplateId);
            onSelectSuratTemplate(false, {});
        } else {
            setSuratTemplateMode('manual');
            onSelectSuratTemplate(false, {});
            if (!isMasuk) autoGenerateNomorIfKeluar(true);
        }
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeSuratModal() {
    const modal = document.getElementById('modalSurat');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function onManualNomorEdited() {
    const urutEl = document.getElementById('surat_nomor_urut');
    if (urutEl) urutEl.value = '';
    refreshModalPreviewIfOpen();
}

function onSuratJenisChanged() {
    if (document.getElementById('surat_arah').value !== 'keluar') return;
    const suratId = document.getElementById('surat_id').value;
    if (suratId === '') {
        autoGenerateNomorIfKeluar(true);
        return;
    }
    // Saat edit surat keluar: sesuaikan segmen kode di nomor surat bila cocok dengan kode jenis surat
    const jenisId = document.getElementById('surat_jenis').value;
    const jObj = PERSURATAN_JENIS_LIST.find(j => String(j.id) === String(jenisId));
    const targetKode = jObj ? jObj.kode_surat : 'SRT';
    const nomorEl = document.getElementById('surat_nomor');
    if (nomorEl && nomorEl.value) {
        const knownCodes = new Set(['SRT', ...PERSURATAN_JENIS_LIST.map(j => j.kode_surat)]);
        const parts = nomorEl.value.split('/');
        if (parts.length >= 3 && knownCodes.has(parts[1].trim().toUpperCase())) {
            parts[1] = targetKode;
            nomorEl.value = parts.join('/');
        }
    }
    refreshModalPreviewIfOpen();
}

function autoGenerateNomorIfKeluar(force = false) {
    if (document.getElementById('surat_arah').value !== 'keluar') return;
    if (!force && document.getElementById('surat_id').value !== '') return;
    const unit = document.getElementById('surat_unit').value;
    const jenisId = document.getElementById('surat_jenis').value;
    const tanggal = document.getElementById('surat_tanggal').value;
    const seq = ++modalNextNomorSeq;
    fetch(`<?= url('persuratan/api/next-nomor') ?>?scope=<?= e($scope) ?>&unit_nama=${encodeURIComponent(unit)}&jenis_id=${encodeURIComponent(jenisId)}&tanggal=${encodeURIComponent(tanggal)}&_=${Date.now()}`, {
        cache: 'no-store'
    })
        .then(r => r.json())
        .then(res => {
            if (seq !== modalNextNomorSeq) return;
            if (res && res.success && res.nomor_surat) {
                document.getElementById('surat_nomor').value = res.nomor_surat;
                const urutEl = document.getElementById('surat_nomor_urut');
                if (urutEl && res.nomor_urut) urutEl.value = String(res.nomor_urut);
                refreshModalPreviewIfOpen();
            }
        }).catch(() => {});
}

function editJenis(j) {
    document.getElementById('jenis_id').value = j.id || '';
    document.getElementById('jenis_kode').value = j.kode_surat || '';
    document.getElementById('jenis_nama').value = j.nama_jenis || '';
    document.getElementById('jenis_format').value = j.format_nomor || '{no}/{kode}/{unit}/{romawi}/{tahun}';
}

function resetJenisForm() {
    document.getElementById('jenis_id').value = '';
    document.getElementById('jenis_kode').value = '';
    document.getElementById('jenis_nama').value = '';
    document.getElementById('jenis_format').value = '{no}/{kode}/{unit}/{romawi}/{tahun}';
}
</script>
