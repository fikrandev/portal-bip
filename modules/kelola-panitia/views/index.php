<?php
/**
 * View Utama Modul Kelola Panitia & SK Panitia (Group: Administrasi)
 * Tabs: Dashboard | Daftar & Anggota Panitia | SK Panitia & Cetak | Sinkronisasi Penggajian
 */
$canCreate = !empty($access['can_create']);
$canUpdate = !empty($access['can_update']);
$canDelete = !empty($access['can_delete']);
$canCetak  = !empty($access['can_cetak']);

$effBadge = static function (string $code, string $label): string {
    return match ($code) {
        'aktif_berjalan' => '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">🟢 ' . e($label) . '</span>',
        'belum_mulai'    => '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200">⏳ ' . e($label) . '</span>',
        'berakhir'       => '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600 border border-slate-200">🏁 ' . e($label) . '</span>',
        'selesai'        => '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 border border-indigo-200">✓ ' . e($label) . '</span>',
        default          => '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200">⛔ ' . e($label) . '</span>',
    };
};

$jabatanPresets = ['Penanggung Jawab', 'Pengarah', 'Ketua Panitia', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Koordinator Sie', 'Anggota'];
?>

<div class="space-y-5">
    <!-- Top Header -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-600 to-indigo-700 text-white flex items-center justify-center shadow-lg shadow-violet-500/25 text-xl shrink-0">
                📋
            </div>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight truncate">Kelola Panitia &amp; SK Panitia</h1>
                <p class="text-xs text-slate-500">
                    Administrasi kepanitiaan, cetak SK resmi, dan sinkronisasi otomatis insentif ke <strong>Penggajian</strong> selama masa aktif (Tanggal Mulai – Tanggal Selesai).
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <?php if ($canCreate): ?>
                <button type="button" onclick="openPanitiaModal(null)"
                        class="px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-extrabold shadow-md shadow-violet-500/20 cursor-pointer">
                    + Buat Kepanitiaan / SK Baru
                </button>
            <?php endif; ?>
            <a href="<?= url('kelola-panitia?tab=sinkron') ?>"
               class="px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                💰 Cek Sinkron Penggajian
            </a>
        </div>
    </div>

    <?php if ($tab === 'dashboard'): ?>
        <!-- ==================== TAB 1: DASHBOARD PANITIA ==================== -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Total Kepanitiaan</div>
                <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)$stats['total_panitia'] ?></div>
                <div class="text-[11px] text-slate-500 mt-0.5"><?= (int)$stats['akan_mulai'] ?> akan mulai &bull; <?= (int)$stats['selesai'] ?> selesai</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-emerald-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-emerald-600 uppercase">Panitia Aktif Hari Ini</div>
                <div class="text-2xl font-black text-emerald-700 mt-1"><?= (int)$stats['aktif_berjalan'] ?></div>
                <div class="text-[11px] text-slate-500 mt-0.5">Berjalan pada <?= e(PanitiaModel::formatTanggalIndo($stats['today'])) ?></div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-indigo-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-indigo-600 uppercase">Personil Panitia Aktif</div>
                <div class="text-2xl font-black text-indigo-700 mt-1"><?= (int)$stats['total_anggota_aktif'] ?></div>
                <div class="text-[11px] text-slate-500 mt-0.5">Anggota aktif di panitia berjalan</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-amber-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-amber-700 uppercase">Insentif Tersinkron / Bulan</div>
                <div class="text-xl sm:text-2xl font-black text-amber-700 mt-1 font-mono">Rp <?= number_format((float)$stats['total_insentif_aktif'], 0, ',', '.') ?></div>
                <div class="text-[11px] text-slate-500 mt-0.5">Otomatis masuk slip gaji saat aktif</div>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">🟢 Kepanitiaan Aktif Berjalan &amp; Tersinkron Penggajian</h2>
                    <p class="text-xs text-slate-500">Insentif panitia di bawah ini otomatis masuk ke komponen Pendapatan di Penggajian selama tanggal periode gaji beririsan dengan masa berlaku SK.</p>
                </div>
                <a href="<?= url('kelola-panitia?tab=daftar') ?>" class="text-xs font-bold text-violet-700 hover:underline">Lihat Semua Panitia &rarr;</a>
            </div>

            <?php if (empty($stats['running_list'])): ?>
                <div class="py-10 text-center rounded-2xl bg-slate-50 border border-dashed border-slate-200 space-y-2">
                    <div class="text-2xl">📋</div>
                    <div class="text-sm font-bold text-slate-700">Belum ada Kepanitiaan yang Aktif Hari Ini</div>
                    <p class="text-xs text-slate-500">Klik tombol <strong>+ Buat Kepanitiaan / SK Baru</strong> untuk membuat panitia, menentukan Tanggal Mulai &amp; Selesai, serta nominal insentifnya.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($stats['running_list'] as $rp): ?>
                        <div class="p-4 rounded-2xl border border-emerald-200/80 bg-emerald-50/20 flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="px-2 py-0.5 rounded-lg bg-violet-100 text-violet-800 text-[10px] font-extrabold"><?= e($rp['unit']) ?></span>
                                        <h3 class="text-sm font-extrabold text-slate-900 mt-1"><?= e($rp['nama_panitia']) ?></h3>
                                        <div class="text-[11px] font-mono text-slate-500">SK: <?= e($rp['nomor_sk'] ?: '-') ?></div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold shrink-0">
                                        Sisa <?= (int)$rp['sisa_hari'] ?> hari
                                    </span>
                                </div>
                                <div class="text-xs text-slate-600">
                                    📅 Masa Aktif: <strong><?= e(PanitiaModel::formatTanggalIndo($rp['tanggal_mulai'])) ?></strong> s.d. <strong><?= e(PanitiaModel::formatTanggalIndo($rp['tanggal_selesai'])) ?></strong>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-xs pt-1">
                                    <span class="font-bold text-indigo-700">👥 <?= (int)$rp['total_anggota'] ?> Anggota</span>
                                    <span class="font-mono font-extrabold text-amber-700">💰 Rp <?= number_format((float)$rp['total_insentif'], 0, ',', '.') ?></span>
                                    <?php if ((int)$rp['sync_penggajian'] === 1): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">🔄 Sync Penggajian ON</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">Sync OFF</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-2 border-t border-emerald-100 text-xs">
                                <a href="<?= url('kelola-panitia?tab=daftar&panitia_id=' . (int)$rp['id']) ?>" class="flex-1 text-center py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-bold">Kelola Anggota &amp; Insentif</a>
                                <?php if ($canCetak): ?>
                                    <a href="<?= url('kelola-panitia/cetak-sk/' . (int)$rp['id']) ?>" target="_blank" data-no-pjax class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold">🖨️ Cetak SK</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($tab === 'daftar'): ?>
        <!-- ==================== TAB 2: DAFTAR & ANGGOTA PANITIA ==================== -->
        <form method="GET" action="<?= url('kelola-panitia') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-4 grid grid-cols-1 sm:grid-cols-4 gap-2.5 text-xs">
            <input type="hidden" name="tab" value="daftar">
            <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="Cari nama panitia / nomor SK..."
                   class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 outline-none focus:bg-white focus:border-violet-500">
            <select name="unit" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold" <?= !empty($lockedUnit) ? 'disabled' : '' ?>>
                <?php if (!empty($lockedUnit)): ?>
                    <option value="<?= e($lockedUnit) ?>" selected>🔒 Unit <?= e($lockedUnit) ?> (Otomatis RBAC)</option>
                <?php else: ?>
                    <?php if (empty($isUnitRestricted)): ?>
                        <option value="">Semua Unit</option>
                        <option value="Semua Unit" <?= $filters['unit'] === 'Semua Unit' ? 'selected' : '' ?>>Lintas / Semua Unit</option>
                    <?php else: ?>
                        <option value="">Semua Unit Akses (<?= e(implode(', ', $units)) ?>)</option>
                    <?php endif; ?>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e($u) ?>" <?= $filters['unit'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <select name="status" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-semibold">
                <option value="">Semua Status</option>
                <option value="berjalan" <?= $filters['status'] === 'berjalan' ? 'selected' : '' ?>>🟢 Aktif Berjalan Hari Ini</option>
                <option value="aktif" <?= $filters['status'] === 'aktif' ? 'selected' : '' ?>>Status Aktif</option>
                <option value="berakhir" <?= $filters['status'] === 'berakhir' ? 'selected' : '' ?>>🏁 Berakhir / Selesai</option>
                <option value="nonaktif" <?= $filters['status'] === 'nonaktif' ? 'selected' : '' ?>>⛔ Nonaktif</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-bold cursor-pointer">Filter</button>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Daftar Panitia (Kiri) -->
            <div class="lg:col-span-4 space-y-3">
                <div class="text-xs font-extrabold text-slate-600 uppercase tracking-wider px-1">Daftar Kepanitiaan (<?= count($panitiaList) ?>)</div>
                <?php if (empty($panitiaList)): ?>
                    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                        Belum ada data kepanitiaan.
                    </div>
                <?php else: foreach ($panitiaList as $p):
                    $isSel = ($selectedPanitia && (int)$selectedPanitia['id'] === (int)$p['id']);
                ?>
                    <a href="<?= url('kelola-panitia?tab=daftar&panitia_id=' . (int)$p['id'] . ($filters['unit'] ? '&unit=' . urlencode($filters['unit']) : '') . ($filters['status'] ? '&status=' . urlencode($filters['status']) : '')) ?>"
                       class="block p-4 rounded-2xl border transition-all <?= $isSel ? 'bg-violet-50/70 border-violet-400 shadow-sm ring-2 ring-violet-500/20' : 'bg-white border-slate-200/80 hover:border-violet-300' ?>">
                        <div class="flex items-start justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold"><?= e($p['unit']) ?></span>
                            <?= $effBadge($p['eff_code'], $p['eff_label']) ?>
                        </div>
                        <div class="font-extrabold text-sm text-slate-900 mt-1.5"><?= e($p['nama_panitia']) ?></div>
                        <div class="text-[11px] font-mono text-slate-500 truncate">SK: <?= e($p['nomor_sk'] ?: '-') ?></div>
                        <div class="text-[11px] text-slate-600 mt-1.5">
                            📅 <?= date('d/m/Y', strtotime($p['tanggal_mulai'])) ?> – <?= date('d/m/Y', strtotime($p['tanggal_selesai'])) ?>
                        </div>
                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-100 text-[11px]">
                            <span class="font-bold text-indigo-700">👥 <?= (int)$p['total_anggota'] ?> org</span>
                            <span class="font-mono font-extrabold text-amber-700">Rp <?= number_format((float)$p['total_insentif'], 0, ',', '.') ?></span>
                        </div>
                    </a>
                <?php endforeach; endif; ?>
            </div>

            <!-- Detail & Susunan Anggota Panitia (Kanan) -->
            <div class="lg:col-span-8">
                <?php if (!$selectedPanitia): ?>
                    <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center space-y-2">
                        <div class="text-3xl">📋</div>
                        <div class="text-sm font-bold text-slate-700">Pilih atau Buat Kepanitiaan</div>
                        <p class="text-xs text-slate-500">Pilih salah satu panitia di sebelah kiri untuk mengelola susunan anggota, insentif, dan cetak SK Panitia.</p>
                    </div>
                <?php else:
                    $panPayload = htmlspecialchars(json_encode($selectedPanitia, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-5">
                        <!-- Header Detail Panitia -->
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-4 border-b border-slate-100">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-violet-100 text-violet-800 text-[11px] font-extrabold"><?= e($selectedPanitia['unit']) ?></span>
                                    <?= $effBadge($selectedPanitia['eff_code'], $selectedPanitia['eff_label']) ?>
                                    <?php if ((int)$selectedPanitia['sync_penggajian'] === 1): ?>
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">🔄 Sinkron Penggajian Aktif</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-bold">Sinkron Penggajian Nonaktif</span>
                                    <?php endif; ?>
                                </div>
                                <h2 class="text-lg font-black text-slate-900"><?= e($selectedPanitia['nama_panitia']) ?></h2>
                                <div class="text-xs text-slate-600 space-y-0.5">
                                    <div>📜 <strong>Nomor SK:</strong> <span class="font-mono"><?= e($selectedPanitia['nomor_sk'] ?: '-') ?></span> (Tgl SK: <?= e(PanitiaModel::formatTanggalIndo($selectedPanitia['tanggal_sk'])) ?>)</div>
                                    <div>📅 <strong>Masa Berlaku:</strong> <?= e(PanitiaModel::formatTanggalIndo($selectedPanitia['tanggal_mulai'])) ?> s.d. <?= e(PanitiaModel::formatTanggalIndo($selectedPanitia['tanggal_selesai'])) ?></div>
                                    <?php if (!empty($selectedPanitia['keterangan'])): ?>
                                        <div class="text-slate-500 italic"><?= e($selectedPanitia['keterangan']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0 text-xs">
                                <?php if ($canCetak): ?>
                                    <a href="<?= url('kelola-panitia/cetak-sk/' . (int)$selectedPanitia['id']) ?>" target="_blank" data-no-pjax
                                       class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">🖨️ Cetak SK</a>
                                    <a href="<?= url('kelola-panitia/export/' . (int)$selectedPanitia['id']) ?>" data-no-pjax
                                       class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold">📥 Excel</a>
                                <?php endif; ?>
                                <?php if ($canUpdate): ?>
                                    <button type="button" onclick="openPanitiaModal(<?= $panPayload ?>)"
                                            class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer">✏️ Edit SK</button>
                                    <form method="POST" action="<?= url('kelola-panitia/status') ?>" class="inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$selectedPanitia['id'] ?>">
                                        <input type="hidden" name="return_tab" value="daftar">
                                        <input type="hidden" name="status" value="<?= $selectedPanitia['status'] === 'aktif' ? 'selesai' : 'aktif' ?>">
                                        <button type="submit" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">
                                            <?= $selectedPanitia['status'] === 'aktif' ? '🏁 Tandai Selesai' : '▶️ Aktifkan Lagi' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST" action="<?= url('kelola-panitia/delete') ?>" onsubmit="return confirm('Hapus kepanitiaan ini beserta seluruh susunan anggotanya?')" class="inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$selectedPanitia['id'] ?>">
                                        <input type="hidden" name="return_tab" value="daftar">
                                        <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold cursor-pointer">🗑️</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Susunan Anggota & Insentif -->
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-extrabold text-slate-900">👥 Susunan Anggota &amp; Insentif Panitia</h3>
                                    <p class="text-[11px] text-slate-500">Total <?= (int)$selectedPanitia['total_anggota'] ?> personil &bull; Total Insentif: <strong class="text-amber-700 font-mono">Rp <?= number_format((float)$selectedPanitia['total_insentif'], 0, ',', '.') ?></strong></p>
                                </div>
                                <?php if ($canCreate || $canUpdate): ?>
                                    <button type="button" onclick="openAnggotaModal(null)"
                                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                                        + Tambah Anggota &amp; Insentif
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                                            <th class="py-2.5 px-3">Nama Pegawai &amp; Unit</th>
                                            <th class="py-2.5 px-3">Jabatan Panitia / Seksi</th>
                                            <th class="py-2.5 px-3 text-right">Insentif (Rp)</th>
                                            <th class="py-2.5 px-3 text-center">Status</th>
                                            <th class="py-2.5 px-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($selectedPanitia['anggota'])): ?>
                                            <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada anggota panitia. Klik <strong>+ Tambah Anggota &amp; Insentif</strong> untuk mengisi susunan panitia.</td></tr>
                                        <?php else: foreach ($selectedPanitia['anggota'] as $idx => $ag):
                                            $g = trim((string)($ag['gelar'] ?? ''));
                                            $namaPeg = trim((string)$ag['nama_pegawai'] . ($g !== '' && stripos((string)$ag['nama_pegawai'], $g) === false ? ', ' . $g : ''));
                                            $agPayload = htmlspecialchars(json_encode($ag, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                        ?>
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-2.5 px-3 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                                <td class="py-2.5 px-3">
                                                    <div class="font-extrabold text-slate-900"><?= e($namaPeg) ?></div>
                                                    <div class="text-[10.5px] text-slate-500"><?= e($ag['unit_pegawai']) ?> &bull; <?= e($ag['jabatan_pegawai']) ?><?= !empty($ag['niy']) ? ' • ' . e($ag['niy']) : '' ?></div>
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <span class="px-2 py-0.5 rounded-lg bg-violet-50 text-violet-800 border border-violet-200 font-bold"><?= e($ag['jabatan_panitia']) ?></span>
                                                    <?php if (!empty($ag['seksi'])): ?>
                                                        <div class="text-[10.5px] text-slate-500 mt-0.5">Sie: <?= e($ag['seksi']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2.5 px-3 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                                                    Rp <?= number_format((float)$ag['insentif'], 0, ',', '.') ?>
                                                </td>
                                                <td class="py-2.5 px-3 text-center">
                                                    <?= (int)$ag['is_active'] === 1
                                                        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">Aktif</span>'
                                                        : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">Nonaktif</span>' ?>
                                                </td>
                                                <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                                    <?php if ($canUpdate || $canCreate): ?>
                                                        <button type="button" onclick="openAnggotaModal(<?= $agPayload ?>)" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold cursor-pointer">Edit</button>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete || $canUpdate): ?>
                                                        <form method="POST" action="<?= url('kelola-panitia/anggota/delete') ?>" onsubmit="return confirm('Hapus anggota ini dari susunan panitia?')" class="inline">
                                                            <?= CSRF::field() ?>
                                                            <input type="hidden" name="id" value="<?= (int)$ag['id'] ?>">
                                                            <input type="hidden" name="panitia_id" value="<?= (int)$selectedPanitia['id'] ?>">
                                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">Hapus</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                    <?php if (!empty($selectedPanitia['anggota'])): ?>
                                        <tfoot>
                                            <tr class="bg-amber-50/70 border-t-2 border-amber-200 font-extrabold text-slate-900">
                                                <td colspan="3" class="py-2.5 px-3 text-right">Total Insentif Panitia Aktif:</td>
                                                <td class="py-2.5 px-3 text-right font-mono text-amber-800">Rp <?= number_format((float)$selectedPanitia['total_insentif'], 0, ',', '.') ?></td>
                                                <td colspan="2"></td>
                                            </tr>
                                        </tfoot>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($tab === 'sk'): ?>
        <!-- ==================== TAB 3: SK PANITIA & CETAK ==================== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">📜 Arsip &amp; Cetak SK Panitia</h2>
                    <p class="text-xs text-slate-500">Cetak Surat Keputusan (SK) Panitia resmi ukuran F4 lengkap dengan Kop Surat, Konsiderans, Masa Berlaku, dan Lampiran Susunan Panitia.</p>
                </div>
                <?php if ($canCreate): ?>
                    <button type="button" onclick="openPanitiaModal(null)" class="px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold cursor-pointer">+ Buat SK Panitia Baru</button>
                <?php endif; ?>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                            <th class="py-3 px-3 w-10 text-center">No</th>
                            <th class="py-3 px-3">Nomor &amp; Tanggal SK</th>
                            <th class="py-3 px-3">Nama Kepanitiaan &amp; Unit</th>
                            <th class="py-3 px-3">Masa Berlaku</th>
                            <th class="py-3 px-3 text-center">Anggota</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Cetak SK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($panitiaList)): ?>
                            <tr><td colspan="7" class="py-10 text-center text-slate-400">Belum ada SK Panitia yang dibuat.</td></tr>
                        <?php else: foreach ($panitiaList as $i => $p):
                            $pJson = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3 text-center font-bold text-slate-400"><?= $i + 1 ?></td>
                                <td class="py-3 px-3">
                                    <div class="font-mono font-extrabold text-slate-900"><?= e($p['nomor_sk'] ?: '-') ?></div>
                                    <div class="text-[10.5px] text-slate-500">Tgl SK: <?= e(PanitiaModel::formatTanggalIndo($p['tanggal_sk'])) ?></div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($p['nama_panitia']) ?></div>
                                    <div class="text-[10.5px] text-slate-500">Unit: <strong><?= e($p['unit']) ?></strong><?= !empty($p['penandatangan_nama']) ? ' • TTD: ' . e($p['penandatangan_nama']) : '' ?></div>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-800"><?= e(PanitiaModel::formatTanggalIndo($p['tanggal_mulai'])) ?></div>
                                    <div class="text-[10.5px] text-slate-500">s.d. <?= e(PanitiaModel::formatTanggalIndo($p['tanggal_selesai'])) ?></div>
                                </td>
                                <td class="py-3 px-3 text-center font-extrabold text-indigo-700"><?= (int)$p['total_anggota'] ?> org</td>
                                <td class="py-3 px-3"><?= $effBadge($p['eff_code'], $p['eff_label']) ?></td>
                                <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                    <?php if ($canUpdate): ?>
                                        <button type="button" onclick="openPanitiaModal(<?= $pJson ?>)" class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer">✏️ Redaksi</button>
                                    <?php endif; ?>
                                    <?php if ($canCetak): ?>
                                        <a href="<?= url('kelola-panitia/cetak-sk/' . (int)$p['id']) ?>" target="_blank" data-no-pjax
                                           class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">🖨️ Cetak SK</a>
                                        <a href="<?= url('kelola-panitia/cetak-sk/' . (int)$p['id'] . '?insentif=1') ?>" target="_blank" data-no-pjax
                                           class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold" title="Cetak SK beserta kolom nominal insentif di lampiran">🖨️ SK + Insentif</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'sinkron'): ?>
        <!-- ==================== TAB 4: SINKRONISASI PENGGAJIAN ==================== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">💰 Sinkronisasi Insentif Panitia ke Penggajian</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Setiap kali modul <strong>Penggajian</strong> menarik data atau menghitung ulang grup gaji, seluruh panitia yang berstatus <strong>Aktif</strong>, opsi <strong>Sinkron Penggajian = ON</strong>, dan masa berlakunya (<code>tanggal_mulai</code> s.d. <code>tanggal_selesai</code>) beririsan dengan periode gaji akan <strong>otomatis masuk sebagai komponen Pendapatan</strong>. Begitu melewati tanggal selesai, insentif <strong>otomatis berhenti</strong>.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <?php if ($canUpdate || $canCreate): ?>
                        <form method="POST" action="<?= url('kelola-panitia/sync-penggajian') ?>" onsubmit="return confirm('Hitung ulang semua Grup Penggajian berstatus Draft sekarang agar Insentif Panitia aktif langsung masuk?')">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="sync_start" value="<?= e($syncStart) ?>">
                            <input type="hidden" name="sync_end" value="<?= e($syncEnd) ?>">
                            <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                                🔄 Sinkronkan ke Penggajian Draft
                            </button>
                        </form>
                    <?php endif; ?>
                    <a href="<?= url('penggajian') ?>" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">Buka Modul Penggajian &rarr;</a>
                </div>
            </div>

            <!-- Filter Simulasi Periode Penggajian -->
            <form method="GET" action="<?= url('kelola-panitia') ?>" class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 flex flex-wrap items-end gap-3 text-xs">
                <input type="hidden" name="tab" value="sinkron">
                <div>
                    <label class="block font-bold text-indigo-950 mb-1">Periode Awal Gaji</label>
                    <input type="date" name="sync_start" value="<?= e($syncStart) ?>" class="px-3 py-2 rounded-xl border border-indigo-300 bg-white font-bold">
                </div>
                <div>
                    <label class="block font-bold text-indigo-950 mb-1">Periode Akhir Gaji</label>
                    <input type="date" name="sync_end" value="<?= e($syncEnd) ?>" class="px-3 py-2 rounded-xl border border-indigo-300 bg-white font-bold">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">Cek Preview Periode</button>
                <div class="ml-auto text-right">
                    <div class="text-[10.5px] font-bold text-indigo-700 uppercase">Total Insentif Masuk Periode Ini</div>
                    <div class="text-lg font-black font-mono text-emerald-700">Rp <?= number_format($syncTotalNominal, 0, ',', '.') ?> <span class="text-xs font-sans text-slate-500">(<?= count($syncRows) ?> pegawai)</span></div>
                </div>
            </form>

            <!-- Daftar Grup Penggajian Draft (Opsional Sinkron Per Grup) -->
            <?php if (!empty($stats['draft_payroll_groups']) && ($canUpdate || $canCreate)): ?>
                <div class="p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-emerald-900">📌 Grup Penggajian Draft Tersedia:</span>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($stats['draft_payroll_groups'] as $dg): ?>
                            <form method="POST" action="<?= url('kelola-panitia/sync-penggajian') ?>" class="inline">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="grup_id" value="<?= (int)$dg['id'] ?>">
                                <input type="hidden" name="sync_start" value="<?= e($dg['periode_awal']) ?>">
                                <input type="hidden" name="sync_end" value="<?= e($dg['periode_akhir']) ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-white hover:bg-emerald-600 hover:text-white text-emerald-800 border border-emerald-300 font-bold transition-colors cursor-pointer">
                                    🔄 Sync: <?= e($dg['nama_grup']) ?> (<?= date('d/m', strtotime($dg['periode_awal'])) ?>–<?= date('d/m/Y', strtotime($dg['periode_akhir'])) ?>)
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                            <th class="py-3 px-3 w-10 text-center">No</th>
                            <th class="py-3 px-3">Nama Pegawai</th>
                            <th class="py-3 px-3">Rincian Kepanitiaan Aktif pada Periode Ini</th>
                            <th class="py-3 px-3 text-right">Total Insentif Masuk Gaji</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($syncRows)): ?>
                            <tr><td colspan="4" class="py-10 text-center text-slate-400">Tidak ada insentif panitia aktif yang beririsan dengan rentang tanggal <strong><?= e(PanitiaModel::formatTanggalIndo($syncStart)) ?></strong> s.d. <strong><?= e(PanitiaModel::formatTanggalIndo($syncEnd)) ?></strong>.</td></tr>
                        <?php else: foreach ($syncRows as $idx => $sr): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="py-3 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($sr['nama']) ?></div>
                                    <div class="text-[10.5px] font-mono text-slate-400"><?= e($sr['niy']) ?></div>
                                </td>
                                <td class="py-3 px-3 space-y-1">
                                    <?php foreach ($sr['items'] as $it): ?>
                                        <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                            <div>
                                                <span class="font-bold text-slate-900"><?= e($it['nama_panitia']) ?></span>
                                                <span class="px-1.5 py-0.5 rounded bg-violet-100 text-violet-800 text-[10px] font-bold ml-1"><?= e($it['jabatan_panitia']) ?></span>
                                                <div class="text-[10px] text-slate-500">SK: <?= e($it['nomor_sk'] ?: '-') ?> &bull; Aktif: <?= date('d/m/Y', strtotime($it['tanggal_mulai'])) ?> – <?= date('d/m/Y', strtotime($it['tanggal_selesai'])) ?></div>
                                            </div>
                                            <span class="font-mono font-extrabold text-emerald-700">Rp <?= number_format((float)$it['insentif'], 0, ',', '.') ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-black text-sm text-emerald-700 whitespace-nowrap">
                                    Rp <?= number_format((float)$sr['total'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ==================== MODAL 1: BUAT / EDIT KEPANITIAAN & SK PANITIA ==================== -->
<?php if ($canCreate || $canUpdate): ?>
<div id="modalPanitia" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 bg-violet-50 border-b border-violet-100 flex items-center justify-between shrink-0">
            <div>
                <h3 id="mp_title" class="text-sm font-extrabold text-slate-900">📋 Buat Kepanitiaan &amp; SK Panitia Baru</h3>
                <p class="text-[11px] text-slate-500">Atur nama panitia, masa aktif (tanggal mulai &amp; selesai), sinkronisasi penggajian, dan redaksi SK.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalPanitia').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-panitia/store') ?>" class="p-6 space-y-4 text-xs overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="mp_id" value="">
            <input type="hidden" name="return_tab" value="<?= e($tab === 'sk' ? 'sk' : 'daftar') ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Nama Kepanitiaan / Kegiatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_panitia" id="mp_nama" required placeholder="Contoh: Panitia SPMB Tahun Ajaran 2026/2027"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white font-bold">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-bold text-slate-700">Nomor SK Panitia</label>
                        <button type="button" onclick="fetchNextPanitiaNomorSk(true)" class="text-[10.5px] font-bold text-violet-700 hover:underline cursor-pointer" title="Ambil ulang nomor urut terbaru dari Persuratan">🔄 Ambil Urutan</button>
                    </div>
                    <input type="text" name="nomor_sk" id="mp_nomor_sk" value="<?= e($defaultNomorSk) ?>" placeholder="Otomatis dari urutan surat keluar..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                    <div id="mp_nomor_hint" class="text-[10px] text-violet-700 font-semibold mt-0.5">
                        Mengikuti urutan Surat Keluar: <?= e($defaultSkInfo['scope_label'] ?? 'Persuratan Yayasan') ?>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Ditetapkan SK</label>
                    <input type="date" name="tanggal_sk" id="mp_tgl_sk" value="<?= date('Y-m-d') ?>" onchange="onPanitiaUnitOrDateChange()"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit / Lingkup Kepanitiaan</label>
                    <?php if (!empty($lockedUnit)): ?>
                        <input type="hidden" name="unit" id="mp_unit" value="<?= e($lockedUnit) ?>">
                        <div class="w-full px-3.5 py-2 rounded-xl border border-indigo-200 bg-indigo-50/70 font-extrabold text-indigo-900 flex items-center justify-between">
                            <span>🏢 <?= e($lockedUnit) ?></span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white text-indigo-700 border border-indigo-200">Otomatis RBAC</span>
                        </div>
                    <?php else: ?>
                        <select name="unit" id="mp_unit" onchange="onPanitiaUnitOrDateChange()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                            <?php if (empty($isUnitRestricted)): ?>
                                <option value="Yayasan">Yayasan</option>
                                <option value="Semua Unit">Semua Unit (Lintas Unit)</option>
                            <?php endif; ?>
                            <?php foreach ($units as $u): if (empty($isUnitRestricted) && $u === 'Yayasan') continue; ?>
                                <option value="<?= e($u) ?>"><?= e($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Kepanitiaan</label>
                    <select name="status" id="mp_status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <option value="aktif">Aktif</option>
                        <option value="selesai">Selesai (Ditutup)</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Masa Aktif & Sinkron Penggajian -->
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                <div class="text-[11px] font-extrabold text-emerald-900">📅 Masa Aktif Panitia &amp; Sinkronisasi Penggajian</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-emerald-950 mb-1">Tanggal Mulai Aktif <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_mulai" id="mp_mulai" value="<?= date('Y-m-01') ?>" required
                               class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-white font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-emerald-950 mb-1">Tanggal Selesai Aktif <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_selesai" id="mp_selesai" value="<?= date('Y-m-t') ?>" required
                               class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-white font-bold">
                    </div>
                </div>
                <label class="flex items-start gap-2.5 cursor-pointer">
                    <input type="checkbox" name="sync_penggajian" id="mp_sync" value="1" checked class="mt-0.5 rounded text-emerald-600">
                    <span class="text-[11.5px] text-emerald-950 font-semibold">
                        <strong>Sinkronkan Insentif ke Penggajian selama panitia aktif</strong> — insentif anggota otomatis masuk slip gaji pada periode yang beririsan dengan Tanggal Mulai s.d. Tanggal Selesai, dan otomatis berhenti setelah Tanggal Selesai.
                    </span>
                </label>
            </div>

            <!-- Pengesahan / Penandatangan SK -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kota SK</label>
                    <input type="text" name="kota_sk" id="mp_kota" value="Palu" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jabatan Penandatangan</label>
                    <input type="text" name="penandatangan_jabatan" id="mp_ttd_jab" placeholder="Ketua Yayasan / Kepsek" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Penandatangan</label>
                    <input type="text" name="penandatangan_nama" id="mp_ttd_nama" placeholder="Nama lengkap & gelar" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">NIY / NIP (Opsional)</label>
                    <input type="text" name="penandatangan_niy" id="mp_ttd_niy" placeholder="NIY. ..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <!-- Redaksi Konsiderans SK (Collapsible) -->
            <details class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
                <summary class="font-extrabold text-slate-700 cursor-pointer">📜 Redaksi SK Panitia (Menimbang, Mengingat, Memutuskan — Opsional, sudah ada template otomatis)</summary>
                <div class="space-y-2.5 mt-3">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Menimbang</label>
                        <textarea name="menimbang" id="mp_menimbang" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Mengingat</label>
                        <textarea name="mengingat" id="mp_mengingat" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Memutuskan (1 baris = 1 diktum: PERTAMA, KEDUA, dst.)</label>
                        <textarea name="memutuskan" id="mp_memutuskan" rows="3" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></textarea>
                    </div>
                </div>
            </details>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan Tambahan (Opsional)</label>
                <input type="text" name="keterangan" id="mp_ket" placeholder="Catatan internal kepanitiaan..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalPanitia').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-extrabold cursor-pointer">💾 Simpan Kepanitiaan &amp; SK</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL 2: TAMBAH / EDIT ANGGOTA & INSENTIF PANITIA ==================== -->
<?php if ($selectedPanitia && ($canCreate || $canUpdate)): ?>
<div id="modalAnggotaPanitia" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-100 flex items-center justify-between">
            <div>
                <h3 id="ma_title" class="text-sm font-extrabold text-slate-900">👤 Tambah Anggota &amp; Insentif Panitia</h3>
                <p class="text-[11px] text-slate-500">Panitia: <strong><?= e($selectedPanitia['nama_panitia']) ?></strong></p>
            </div>
            <button type="button" onclick="document.getElementById('modalAnggotaPanitia').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-panitia/anggota/store') ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="ma_id" value="">
            <input type="hidden" name="panitia_id" value="<?= (int)$selectedPanitia['id'] ?>">

            <div>
                <label class="block font-bold text-slate-700 mb-1">Pilih Pegawai <span class="text-rose-500">*</span></label>
                <input type="text" id="ma_peg_search" oninput="filterAnggotaPegawaiSelect()" placeholder="Ketik cepat nama pegawai..."
                       class="w-full px-3 py-1.5 mb-1.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                <select name="pegawai_id" id="ma_pegawai_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                    <option value="">-- Pilih Pegawai Aktif --</option>
                    <?php foreach ($pegawaiOptions as $po): ?>
                        <option value="<?= (int)$po['id'] ?>"><?= e($po['nama_tampil']) ?> (<?= e($po['unit_efektif']) ?> — <?= e($po['jabatan_efektif']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jabatan dalam Panitia <span class="text-rose-500">*</span></label>
                    <input type="text" name="jabatan_panitia" id="ma_jabatan" required placeholder="Contoh: Ketua Panitia"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                    <div class="flex flex-wrap gap-1 mt-1.5">
                        <?php foreach ($jabatanPresets as $jp): ?>
                            <button type="button" onclick="document.getElementById('ma_jabatan').value='<?= e($jp) ?>'" class="px-2 py-0.5 rounded-md bg-violet-50 hover:bg-violet-100 text-violet-700 text-[10px] font-bold cursor-pointer"><?= e($jp) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Seksi / Bidang (Opsional)</label>
                    <input type="text" name="seksi" id="ma_seksi" placeholder="Contoh: Sie Acara / Konsumsi"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-emerald-900 mb-1">💰 Nominal Insentif / Bulan (Rp)</label>
                    <input type="text" inputmode="numeric" name="insentif" id="ma_insentif" value="0" placeholder="Contoh: 250000"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/50 focus:bg-white font-mono font-extrabold text-emerald-900">
                    <p class="text-[10px] text-slate-500 mt-0.5">Otomatis masuk ke Pendapatan di Penggajian selama panitia aktif.</p>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Urutan di SK</label>
                    <input type="number" name="urutan" id="ma_urutan" value="<?= count($selectedPanitia['anggota'] ?? []) + 1 ?>" min="1"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold text-center">
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" id="ma_active" value="1" checked class="rounded text-emerald-600">
                    <span>Anggota Aktif (Ikut Sinkron Penggajian)</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAnggotaPanitia').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">💾 Simpan Anggota</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const DEFAULT_PAN_NOMOR_SK = <?= json_encode($defaultNomorSk, JSON_UNESCAPED_SLASHES) ?>;
const DEFAULT_PAN_UNIT     = <?= json_encode($defaultUnitForNew ?? 'Yayasan', JSON_UNESCAPED_UNICODE) ?>;
const LOCKED_PAN_UNIT      = <?= json_encode($lockedUnit ?? '', JSON_UNESCAPED_UNICODE) ?>;
const DEFAULT_PAN_SK_INFO  = <?= json_encode($defaultSkInfo ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const DEFAULT_PAN_SK_TEXTS = <?= json_encode($defaultSkTexts, JSON_UNESCAPED_UNICODE) ?>;
const PANITIA_NEXT_NOMOR_API = <?= json_encode(url('kelola-panitia/api/next-nomor-sk'), JSON_UNESCAPED_SLASHES) ?>;

async function fetchNextPanitiaNomorSk(forceApply = false) {
    const isEdit = !!(document.getElementById('mp_id')?.value);
    if (isEdit && !forceApply) return;
    const unit = document.getElementById('mp_unit')?.value || 'Yayasan';
    const tgl  = document.getElementById('mp_tgl_sk')?.value || new Date().toISOString().slice(0, 10);
    const hintEl = document.getElementById('mp_nomor_hint');
    if (hintEl) hintEl.textContent = 'Mengambil urutan surat keluar terbaru...';
    try {
        const res = await fetch(`${PANITIA_NEXT_NOMOR_API}?unit=${encodeURIComponent(unit)}&tanggal=${encodeURIComponent(tgl)}&_=${Date.now()}`, { cache: 'no-store' });
        const json = await res.json();
        if (json && json.success) {
            if (json.nomor_sk) {
                document.getElementById('mp_nomor_sk').value = json.nomor_sk;
            }
            if (hintEl) {
                hintEl.textContent = `Urutan #${json.nomor_urut || 1} — ${json.scope_label || 'Persuratan'} (otomatis tercatat di Surat Keluar)`;
            }
            if (!isEdit || forceApply) {
                if (json.penandatangan_jabatan) document.getElementById('mp_ttd_jab').value = json.penandatangan_jabatan;
                if (json.penandatangan_nama !== undefined) document.getElementById('mp_ttd_nama').value = json.penandatangan_nama || '';
                if (json.penandatangan_niy !== undefined) document.getElementById('mp_ttd_niy').value = json.penandatangan_niy || '';
            }
        }
    } catch (e) {
        if (hintEl) hintEl.textContent = 'Gagal memuat nomor otomatis, silakan isi manual atau coba lagi.';
    }
}

function onPanitiaUnitOrDateChange() {
    fetchNextPanitiaNomorSk(false);
}

function openPanitiaModal(existing) {
    const m = document.getElementById('modalPanitia');
    if (!m) return;
    document.getElementById('mp_title').textContent = existing ? '✏️ Edit Kepanitiaan & Redaksi SK' : '📋 Buat Kepanitiaan & SK Panitia Baru';
    document.getElementById('mp_id').value = existing ? existing.id : '';
    document.getElementById('mp_nama').value = existing ? (existing.nama_panitia || '') : '';
    document.getElementById('mp_nomor_sk').value = existing ? (existing.nomor_sk || '') : DEFAULT_PAN_NOMOR_SK;
    document.getElementById('mp_tgl_sk').value = existing ? (existing.tanggal_sk || '') : new Date().toISOString().slice(0, 10);
    const unitEl = document.getElementById('mp_unit');
    if (unitEl) unitEl.value = LOCKED_PAN_UNIT || (existing ? (existing.unit || DEFAULT_PAN_UNIT) : DEFAULT_PAN_UNIT);
    document.getElementById('mp_status').value = existing ? (existing.status || 'aktif') : 'aktif';
    document.getElementById('mp_mulai').value = existing ? (existing.tanggal_mulai || '') : new Date().toISOString().slice(0, 10);
    document.getElementById('mp_selesai').value = existing ? (existing.tanggal_selesai || '') : new Date().toISOString().slice(0, 10);
    document.getElementById('mp_sync').checked = existing ? (Number(existing.sync_penggajian) === 1) : true;
    document.getElementById('mp_kota').value = existing ? (existing.kota_sk || 'Palu') : 'Palu';
    document.getElementById('mp_ttd_jab').value = existing ? (existing.penandatangan_jabatan || '') : (DEFAULT_PAN_SK_INFO.penandatangan_jabatan || 'Ketua Yayasan Bina Insan Palu');
    document.getElementById('mp_ttd_nama').value = existing ? (existing.penandatangan_nama || '') : (DEFAULT_PAN_SK_INFO.penandatangan_nama || '');
    document.getElementById('mp_ttd_niy').value = existing ? (existing.penandatangan_niy || '') : (DEFAULT_PAN_SK_INFO.penandatangan_niy || '');
    document.getElementById('mp_menimbang').value = existing ? (existing.menimbang || '') : (DEFAULT_PAN_SK_TEXTS.menimbang || '');
    document.getElementById('mp_mengingat').value = existing ? (existing.mengingat || '') : (DEFAULT_PAN_SK_TEXTS.mengingat || '');
    document.getElementById('mp_memutuskan').value = existing ? (existing.memutuskan || '') : (DEFAULT_PAN_SK_TEXTS.memutuskan || '');
    document.getElementById('mp_ket').value = existing ? (existing.keterangan || '') : '';
    const hintEl = document.getElementById('mp_nomor_hint');
    if (hintEl) {
        hintEl.textContent = existing
            ? 'Klik "🔄 Ambil Urutan" jika ingin memperbarui nomor dari Persuratan.'
            : `Mengikuti urutan Surat Keluar: ${DEFAULT_PAN_SK_INFO.scope_label || 'Persuratan Yayasan'}`;
    }
    m.classList.remove('hidden');
    if (!existing) {
        fetchNextPanitiaNomorSk(false);
    }
}

function openAnggotaModal(existing) {
    const m = document.getElementById('modalAnggotaPanitia');
    if (!m) return;
    document.getElementById('ma_title').textContent = existing ? '✏️ Edit Anggota & Insentif Panitia' : '👤 Tambah Anggota & Insentif Panitia';
    document.getElementById('ma_id').value = existing ? existing.id : '';
    document.getElementById('ma_peg_search').value = '';
    filterAnggotaPegawaiSelect();
    document.getElementById('ma_pegawai_id').value = existing ? String(existing.pegawai_id) : '';
    document.getElementById('ma_jabatan').value = existing ? (existing.jabatan_panitia || 'Anggota') : '';
    document.getElementById('ma_seksi').value = existing ? (existing.seksi || '') : '';
    document.getElementById('ma_insentif').value = existing ? String(Math.round(Number(existing.insentif || 0))) : '0';
    document.getElementById('ma_urutan').value = existing ? String(existing.urutan || 10) : String(<?= count($selectedPanitia['anggota'] ?? []) + 1 ?>);
    document.getElementById('ma_active').checked = existing ? (Number(existing.is_active) === 1) : true;
    m.classList.remove('hidden');
}

function filterAnggotaPegawaiSelect() {
    const q = (document.getElementById('ma_peg_search')?.value || '').trim().toLowerCase();
    const sel = document.getElementById('ma_pegawai_id');
    if (!sel) return;
    Array.from(sel.options).forEach((opt, i) => {
        if (i === 0) return;
        const txt = (opt.textContent || '').toLowerCase();
        opt.hidden = (q !== '' && !txt.includes(q));
    });
}
</script>
