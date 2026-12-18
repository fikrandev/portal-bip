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

$jabatanPresets = ['Penanggung Jawab', 'Pengarah', 'Ketua Panitia', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Koordinator', 'Anggota'];
$divisiTemplates = $divisiTemplates ?? [];
$activeDivisiTemplates = $activeDivisiTemplates ?? [];
$selectedGroupedAnggota = $selectedGroupedAnggota ?? [];
$pegawaiOptionsJson = array_map(static fn($p) => [
    'id'   => (int)$p['id'],
    'nama' => (string)$p['nama_tampil'],
    'unit' => (string)($p['unit_efektif'] ?? 'Yayasan'),
    'jab'  => (string)($p['jabatan_efektif'] ?? 'Pegawai'),
    'niy'  => (string)($p['niy'] ?? ''),
], $pegawaiOptions ?? []);
$divisiTemplatesJson = array_map(static fn($t) => [
    'id'                => (int)$t['id'],
    'nama_divisi'       => (string)$t['nama_divisi'],
    'tugas_koordinator' => (string)($t['tugas_koordinator'] ?? ''),
    'tugas_anggota'     => (string)($t['tugas_anggota'] ?? ''),
    'urutan'            => (int)($t['urutan'] ?? 10),
    'is_active'         => (int)($t['is_active'] ?? 1),
], $divisiTemplates);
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
            <a href="<?= url('kelola-panitia?tab=template') ?>"
               class="px-3.5 py-2.5 rounded-xl <?= $tab === 'template' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200' ?> text-xs font-bold">
                🧩 Template Tugas Divisi
            </a>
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

                        <!-- Susunan Anggota, Tugas (NO | NAMA | TUGAS) & Insentif -->
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-extrabold text-slate-900">👥 Susunan Panitia, Uraian Tugas &amp; Insentif</h3>
                                    <p class="text-[11px] text-slate-500">
                                        Total <strong><?= (int)$selectedPanitia['total_anggota'] ?> personil</strong> dalam <?= count($selectedGroupedAnggota) ?> jabatan/divisi
                                        &bull; Total Insentif: <strong class="text-amber-700 font-mono">Rp <?= number_format((float)$selectedPanitia['total_insentif'], 0, ',', '.') ?></strong>
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="<?= url('kelola-panitia?tab=template') ?>" class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold">
                                        🧩 Atur Template Divisi
                                    </a>
                                    <?php if ($canCreate || $canUpdate): ?>
                                        <button type="button" onclick="openAnggotaModal(null)"
                                                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                                            + Tambah Anggota / Divisi (Multi-Pegawai)
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase">
                                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                                            <th class="py-2.5 px-3 min-w-[240px]">Nama (Jabatan &amp; Divisi)</th>
                                            <th class="py-2.5 px-3 min-w-[260px]">Tugas</th>
                                            <th class="py-2.5 px-3 text-right whitespace-nowrap">Insentif (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        <?php if (empty($selectedGroupedAnggota)): ?>
                                            <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada anggota panitia. Klik <strong>+ Tambah Anggota / Divisi</strong> untuk memilih pegawai (bisa lebih dari 1 orang dalam 1 jabatan) beserta template tugasnya.</td></tr>
                                        <?php else: foreach ($selectedGroupedAnggota as $gIdx => $grp):
                                            $grpPreset = htmlspecialchars(json_encode([
                                                'seksi'           => $grp['seksi'],
                                                'jabatan_panitia' => $grp['jabatan_panitia'],
                                                'peran_divisi'    => $grp['peran_divisi'],
                                                'uraian_tugas'    => $grp['uraian_tugas'],
                                                'urutan'          => $grp['urutan'],
                                                'insentif'        => !empty($grp['members'][0]['insentif']) ? (float)$grp['members'][0]['insentif'] : 0,
                                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                            $tugasLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$grp['uraian_tugas'])), static fn($v) => $v !== ''));
                                        ?>
                                            <tr class="hover:bg-slate-50/60 align-top">
                                                <td class="py-3 px-3 text-center font-extrabold text-slate-500"><?= $gIdx + 1 ?></td>
                                                <td class="py-3 px-3 space-y-2">
                                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <?php if (!empty($grp['seksi'])): ?>
                                                                <span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200 font-extrabold text-[11px]"><?= e($grp['seksi']) ?></span>
                                                            <?php endif; ?>
                                                            <span class="px-2 py-0.5 rounded-lg bg-violet-50 text-violet-800 border border-violet-200 font-extrabold text-[11px]"><?= e($grp['jabatan_panitia']) ?></span>
                                                            <span class="text-[10px] font-bold text-slate-400">(<?= count($grp['members']) ?> org)</span>
                                                        </div>
                                                        <?php if ($canCreate || $canUpdate): ?>
                                                            <button type="button" onclick="openAnggotaModalForGroup(<?= $grpPreset ?>)"
                                                                    class="px-2 py-0.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-bold cursor-pointer"
                                                                    title="Tambah pegawai lain pada jabatan/divisi ini">
                                                                + Personil
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="space-y-1.5">
                                                        <?php foreach ($grp['members'] as $mIdx => $ag):
                                                            $agPayload = htmlspecialchars(json_encode($ag, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                                        ?>
                                                            <div class="flex items-start justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                                                <div class="min-w-0">
                                                                    <div class="font-extrabold text-slate-900 leading-snug">
                                                                        <?= count($grp['members']) > 1 ? (($mIdx + 1) . '. ') : '' ?><?= e($ag['nama_tampil']) ?>
                                                                        <?php if ((int)$ag['is_active'] !== 1): ?>
                                                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[9px] font-bold">Nonaktif</span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="text-[10px] text-slate-500"><?= e($ag['unit_pegawai']) ?> &bull; <?= e($ag['jabatan_pegawai']) ?></div>
                                                                </div>
                                                                <div class="flex items-center gap-1 shrink-0">
                                                                    <?php if ($canUpdate || $canCreate): ?>
                                                                        <button type="button" onclick="openAnggotaModal(<?= $agPayload ?>)" class="px-2 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 text-[10px] font-bold cursor-pointer">Edit</button>
                                                                    <?php endif; ?>
                                                                    <?php if ($canDelete || $canUpdate): ?>
                                                                        <form method="POST" action="<?= url('kelola-panitia/anggota/delete') ?>" onsubmit="return confirm('Hapus <?= e(addslashes($ag['nama_tampil'])) ?> dari susunan panitia?')" class="inline">
                                                                            <?= CSRF::field() ?>
                                                                            <input type="hidden" name="id" value="<?= (int)$ag['id'] ?>">
                                                                            <input type="hidden" name="panitia_id" value="<?= (int)$selectedPanitia['id'] ?>">
                                                                            <button type="submit" class="px-2 py-0.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10px] font-bold cursor-pointer">✕</button>
                                                                        </form>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-3 text-slate-700 leading-relaxed">
                                                    <?php if (empty($tugasLines)): ?>
                                                        <span class="text-slate-400 italic">Belum ada uraian tugas. Pilih Divisi dari template untuk mengisi otomatis.</span>
                                                    <?php else: ?>
                                                        <div class="space-y-1">
                                                            <?php foreach ($tugasLines as $tl): ?>
                                                                <div><?= e($tl) ?></div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                                    <?php foreach ($grp['members'] as $ag): ?>
                                                        <div class="font-mono font-bold text-slate-800 text-[11px]">
                                                            Rp <?= number_format((float)$ag['insentif'], 0, ',', '.') ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                    <?php if (count($grp['members']) > 1): ?>
                                                        <div class="mt-1 pt-1 border-t border-slate-200 font-mono font-extrabold text-amber-800 text-[11px]">
                                                            Sub: Rp <?= number_format((float)$grp['total_insentif'], 0, ',', '.') ?>
                                                        </div>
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

    <?php elseif ($tab === 'template'): ?>
        <!-- ==================== TAB TEMPLATE TUGAS MASING-MASING DIVISI ==================== -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">🧩 Master Template Tugas Masing-Masing Divisi</h2>
                    <p class="text-xs text-slate-500">
                        Atur uraian tugas baku untuk <strong>Koordinator</strong> dan <strong>Anggota</strong> setiap divisi (misal: Divisi Keamanan, Acara, Konsumsi, Perlengkapan, dll). Saat membuat panitia atau menambah anggota, tugas akan otomatis terisi ke tabel <strong>No, Nama, Tugas</strong>.
                    </p>
                </div>
                <?php if ($canCreate || $canUpdate): ?>
                    <button type="button" onclick="openTemplateModal(null)"
                            class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                        + Tambah Template Divisi
                    </button>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <?php if (empty($divisiTemplates)): ?>
                    <div class="lg:col-span-2 py-12 text-center rounded-2xl border border-dashed border-slate-200 text-slate-400 text-xs">
                        Belum ada template tugas divisi.
                    </div>
                <?php else: foreach ($divisiTemplates as $tpl):
                    $tplJson = htmlspecialchars(json_encode($tpl, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    $koorLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($tpl['tugas_koordinator'] ?? '')))));
                    $angLines  = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($tpl['tugas_anggota'] ?? '')))));
                ?>
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-3 bg-slate-50/40 hover:border-indigo-200 transition-all">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-lg bg-indigo-100 text-indigo-800 text-[10px] font-black">#<?= (int)$tpl['urutan'] ?></span>
                                    <h3 class="text-sm font-extrabold text-slate-900"><?= e($tpl['nama_divisi']) ?></h3>
                                    <?= (int)$tpl['is_active'] === 1
                                        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">Aktif</span>'
                                        : '<span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-500 text-[10px] font-bold">Nonaktif</span>' ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <?php if ($canUpdate || $canCreate): ?>
                                    <button type="button" onclick="openTemplateModal(<?= $tplJson ?>)"
                                            class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                                        ✏️ Edit
                                    </button>
                                <?php endif; ?>
                                <?php if ($canDelete || $canUpdate): ?>
                                    <form method="POST" action="<?= url('kelola-panitia/template/delete') ?>" onsubmit="return confirm('Hapus template divisi <?= e(addslashes($tpl['nama_divisi'])) ?>?')" class="inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$tpl['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[11px] font-bold cursor-pointer">🗑️</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11.5px]">
                            <div class="p-3 rounded-xl bg-white border border-violet-200/80 space-y-1">
                                <div class="text-[10.5px] font-extrabold text-violet-800 uppercase tracking-wide">👔 Tugas Koordinator</div>
                                <?php if (empty($koorLines)): ?>
                                    <div class="text-slate-400 italic">Belum diisi</div>
                                <?php else: foreach ($koorLines as $kl): ?>
                                    <div class="text-slate-700 leading-snug"><?= e($kl) ?></div>
                                <?php endforeach; endif; ?>
                            </div>
                            <div class="p-3 rounded-xl bg-white border border-emerald-200/80 space-y-1">
                                <div class="text-[10.5px] font-extrabold text-emerald-800 uppercase tracking-wide">👥 Tugas Anggota</div>
                                <?php if (empty($angLines)): ?>
                                    <div class="text-slate-400 italic">Belum diisi</div>
                                <?php else: foreach ($angLines as $al): ?>
                                    <div class="text-slate-700 leading-snug"><?= e($al) ?></div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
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

            <!-- Susunan Divisi & Multi-Pegawai Awal (Hanya saat Buat Panitia Baru) -->
            <div id="mp_init_anggota_section" class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-[11.5px] font-extrabold text-indigo-950">👥 Susunan Divisi &amp; Personil Panitia (Opsional — Langsung Pilih Multi-Pegawai)</div>
                        <div class="text-[10.5px] text-indigo-700">Pilih Divisi &amp; Peran (Koordinator / Anggota) → tugas otomatis terisi dari template → cari &amp; pilih 1 atau lebih pegawai dari dropdown data pegawai.</div>
                    </div>
                    <button type="button" onclick="addPanitiaInitRow()"
                            class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-extrabold cursor-pointer shrink-0">
                        + Tambah Divisi / Jabatan
                    </button>
                </div>
                <div id="mp_init_rows" class="space-y-2.5"></div>
            </div>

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

<!-- ==================== MODAL 2: TAMBAH / EDIT ANGGOTA (MULTI-PEGAWAI DROPDOWN SEARCH + TEMPLATE TUGAS) ==================== -->
<?php if ($selectedPanitia && ($canCreate || $canUpdate)): ?>
<div id="modalAnggotaPanitia" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-100 flex items-center justify-between shrink-0">
            <div>
                <h3 id="ma_title" class="text-sm font-extrabold text-slate-900">👥 Tambah Anggota &amp; Tugas Panitia</h3>
                <p class="text-[11px] text-slate-500">Panitia: <strong><?= e($selectedPanitia['nama_panitia']) ?></strong> &bull; Bisa pilih <strong>lebih dari 1 pegawai</strong> dalam 1 jabatan.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalAnggotaPanitia').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-panitia/anggota/store') ?>" id="formAnggotaPanitia" onsubmit="return validateAnggotaForm()" class="p-6 space-y-4 text-xs overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="ma_id" value="">
            <input type="hidden" name="panitia_id" value="<?= (int)$selectedPanitia['id'] ?>">

            <!-- Divisi (Template) & Peran / Jabatan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Divisi / Seksi (Dari Template Tugas)</label>
                    <select name="seksi" id="ma_seksi_select" onchange="onMaDivisiOrPeranChange()" class="w-full px-3 py-2.5 rounded-xl border border-indigo-200 bg-indigo-50/40 font-bold text-slate-900">
                        <option value="">— Pilih Divisi (Opsional) —</option>
                        <?php foreach ($activeDivisiTemplates as $dt): ?>
                            <option value="<?= e($dt['nama_divisi']) ?>"><?= e($dt['nama_divisi']) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__">+ Tulis Nama Divisi Lain...</option>
                    </select>
                    <input type="text" id="ma_seksi_custom" oninput="syncCustomSeksi()" placeholder="Ketik nama divisi lain..."
                           class="hidden w-full mt-1.5 px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Peran / Jabatan dalam Panitia <span class="text-rose-500">*</span></label>
                    <div class="flex gap-1.5 mb-1.5">
                        <button type="button" onclick="setMaPeran('koordinator','Koordinator')" id="btnPeranKoor"
                                class="flex-1 py-1.5 rounded-lg border border-violet-300 bg-violet-50 hover:bg-violet-100 text-violet-800 font-extrabold cursor-pointer">
                            👔 Koordinator
                        </button>
                        <button type="button" onclick="setMaPeran('anggota','Anggota')" id="btnPeranAng"
                                class="flex-1 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-extrabold cursor-pointer">
                            👥 Anggota
                        </button>
                    </div>
                    <input type="hidden" name="peran_divisi" id="ma_peran" value="anggota">
                    <input type="text" name="jabatan_panitia" id="ma_jabatan" required placeholder="Contoh: Koordinator / Anggota / Ketua Panitia"
                           oninput="onMaJabatanInput()"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white font-bold">
                    <div class="flex flex-wrap gap-1 mt-1.5">
                        <?php foreach ($jabatanPresets as $jp): ?>
                            <button type="button" onclick="applyJabatanPreset('<?= e($jp) ?>')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-violet-100 text-slate-700 hover:text-violet-800 text-[10px] font-bold cursor-pointer"><?= e($jp) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Multi-Select Dropdown Search Pegawai (BUKAN INPUT MANUAL!) -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label class="font-extrabold text-slate-800">
                        👤 Pilih Pegawai (Dropdown Search — Bisa Pilih &gt;1 Pegawai) <span class="text-rose-500">*</span>
                    </label>
                    <span id="ma_selected_count" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">0 dipilih</span>
                </div>

                <!-- Chip Pegawai Terpilih -->
                <div id="ma_selected_chips" class="flex flex-wrap gap-1.5 min-h-[30px] p-2 rounded-xl bg-white border border-slate-200">
                    <span class="text-[11px] text-slate-400 italic">Belum ada pegawai dipilih. Cari &amp; klik nama pegawai di bawah...</span>
                </div>

                <!-- Searchable Dropdown Pegawai -->
                <div class="relative">
                    <input type="text" id="ma_peg_search" autocomplete="off"
                           onfocus="renderMaPegawaiDropdown()" oninput="renderMaPegawaiDropdown()"
                           placeholder="🔍 Ketik nama pegawai, NIY, unit, atau jabatan untuk mencari..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-white focus:ring-2 focus:ring-emerald-400 font-semibold">
                    <div id="ma_peg_dropdown"
                         class="hidden absolute left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-30 divide-y divide-slate-100">
                    </div>
                </div>
                <div id="ma_hidden_inputs"></div>
            </div>

            <!-- Uraian Tugas (Otomatis dari Template Divisi) -->
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-bold text-slate-700">📝 Uraian Tugas (Otomatis dari Template Divisi)</label>
                    <button type="button" onclick="applyMaTemplateTugas(true)" class="text-[10.5px] font-bold text-indigo-700 hover:underline cursor-pointer">
                        🔄 Isi Ulang dari Template Divisi
                    </button>
                </div>
                <textarea name="uraian_tugas" id="ma_tugas" rows="4"
                          placeholder="Otomatis terisi sesuai Template Divisi (Koordinator / Anggota), tetap bisa disesuaikan bila perlu..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white leading-relaxed"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-emerald-900 mb-1">💰 Nominal Insentif / Orang / Bulan (Rp)</label>
                    <input type="text" inputmode="numeric" name="insentif" id="ma_insentif" value="0" placeholder="Contoh: 250000"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/50 focus:bg-white font-mono font-extrabold text-emerald-900">
                    <p class="text-[10px] text-slate-500 mt-0.5">Berlaku per orang &amp; otomatis masuk ke Penggajian selama panitia aktif.</p>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Urutan di SK</label>
                    <input type="number" name="urutan" id="ma_urutan" value="<?= count($selectedGroupedAnggota) + 1 ?>" min="1"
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
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold cursor-pointer">💾 Simpan Anggota &amp; Tugas</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL 3: TAMBAH / EDIT TEMPLATE TUGAS DIVISI ==================== -->
<?php if ($canCreate || $canUpdate): ?>
<div id="modalTemplateDivisi" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-100 flex items-center justify-between shrink-0">
            <div>
                <h3 id="mt_title" class="text-sm font-extrabold text-slate-900">🧩 Tambah Template Tugas Divisi</h3>
                <p class="text-[11px] text-slate-500">Tentukan uraian tugas Koordinator dan Anggota untuk divisi ini (1 baris = 1 poin tugas).</p>
            </div>
            <button type="button" onclick="document.getElementById('modalTemplateDivisi').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-panitia/template/store') ?>" class="p-6 space-y-4 text-xs overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="mt_id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-700 mb-1">Nama Divisi / Seksi <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_divisi" id="mt_nama" required placeholder="Contoh: Divisi Keamanan"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Urutan</label>
                    <input type="number" name="urutan" id="mt_urutan" value="<?= count($divisiTemplates) + 1 ?>" min="1"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold text-center">
                </div>
            </div>

            <div>
                <label class="block font-bold text-violet-900 mb-1">👔 Template Tugas Koordinator Divisi</label>
                <textarea name="tugas_koordinator" id="mt_koor" rows="4"
                          placeholder="1. Menyusun rencana kerja divisi...&#10;2. Mengkoordinasikan seluruh anggota divisi...&#10;3. Melaporkan perkembangan kepada Ketua Panitia."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-violet-200 bg-violet-50/30 focus:bg-white leading-relaxed"></textarea>
            </div>

            <div>
                <label class="block font-bold text-emerald-900 mb-1">👥 Template Tugas Anggota Divisi</label>
                <textarea name="tugas_anggota" id="mt_anggota" rows="4"
                          placeholder="1. Melaksanakan tugas lapangan sesuai pembagian dari Koordinator...&#10;2. Menjaga ketertiban & kelancaran area tugas..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50/30 focus:bg-white leading-relaxed"></textarea>
            </div>

            <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" id="mt_active" value="1" checked class="rounded text-indigo-600">
                <span>Aktifkan Template Divisi ini pada pilihan Panitia</span>
            </label>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalTemplateDivisi').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold cursor-pointer">💾 Simpan Template Divisi</button>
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
const PAN_PEGAWAI_LIST     = <?= json_encode($pegawaiOptionsJson, JSON_UNESCAPED_UNICODE) ?>;
const PAN_DIVISI_TEMPLATES = <?= json_encode($divisiTemplatesJson, JSON_UNESCAPED_UNICODE) ?>;

function escHtml(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function findDivisiTemplate(divName) {
    const k = String(divName || '').trim().toLowerCase();
    if (!k) return null;
    return PAN_DIVISI_TEMPLATES.find(t => t.nama_divisi.trim().toLowerCase() === k) || null;
}

function getTemplateTugasText(divName, peranOrJab) {
    const tpl = findDivisiTemplate(divName);
    if (!tpl) return '';
    const p = String(peranOrJab || '').toLowerCase();
    const isKoor = p.includes('koordinator') || p.includes('ketua') || p.includes('penanggung');
    return isKoor ? (tpl.tugas_koordinator || '') : (tpl.tugas_anggota || '');
}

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
                let msg = `Urutan #${json.nomor_urut || 1} — ${json.scope_label || 'Persuratan'}`;
                if (json.last_nomor_surat) {
                    msg += ` (melanjutkan dari ${json.last_nomor_surat})`;
                } else {
                    msg += ' (otomatis tercatat di Surat Keluar)';
                    if (json.other_unit_info) {
                        msg += ` • ${json.other_unit_info}`;
                    }
                }
                hintEl.textContent = msg;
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
    const initSec = document.getElementById('mp_init_anggota_section');
    const initWrap = document.getElementById('mp_init_rows');
    if (initSec && initWrap) {
        initWrap.innerHTML = '';
        panInitRowCounter = 0;
        if (existing) {
            initSec.classList.add('hidden');
        } else {
            initSec.classList.remove('hidden');
            addPanitiaInitRow();
        }
    }
    m.classList.remove('hidden');
    if (!existing) {
        fetchNextPanitiaNomorSk(false);
    }
}

/* ==================== MULTI-PEGAWAI INITIAL ROWS DI MODAL BUAT PANITIA ==================== */
let panInitRowCounter = 0;
const panInitRowSelected = {}; // rowIdx => Set(pegawai_id)

function addPanitiaInitRow() {
    const wrap = document.getElementById('mp_init_rows');
    if (!wrap) return;
    const idx = ++panInitRowCounter;
    panInitRowSelected[idx] = new Set();

    const activeDivs = PAN_DIVISI_TEMPLATES.filter(t => Number(t.is_active) === 1);
    const divOpts = ['<option value="">— Pilih Divisi —</option>']
        .concat(activeDivs.map(t => `<option value="${escHtml(t.nama_divisi)}">${escHtml(t.nama_divisi)}</option>`)).join('');

    const card = document.createElement('div');
    card.id = `mp_init_row_${idx}`;
    card.className = 'p-3 rounded-xl bg-white border border-indigo-200/80 space-y-2.5';
    card.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <span class="text-[10.5px] font-extrabold text-indigo-800 uppercase">Baris Jabatan / Divisi #${idx}</span>
            <button type="button" onclick="removePanitiaInitRow(${idx})" class="text-[10.5px] font-bold text-rose-600 hover:underline cursor-pointer">✕ Hapus Baris</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Divisi (Template)</label>
                <select name="init_rows[${idx}][seksi]" id="ir_div_${idx}" onchange="onInitRowDivChange(${idx})"
                        class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 font-bold text-[11px]">
                    ${divOpts}
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Jabatan / Peran</label>
                <select name="init_rows[${idx}][jabatan_panitia]" id="ir_jab_${idx}" onchange="onInitRowDivChange(${idx})"
                        class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 font-bold text-[11px]">
                    <option value="Koordinator">Koordinator</option>
                    <option value="Anggota" selected>Anggota</option>
                    <option value="Ketua Panitia">Ketua Panitia</option>
                    <option value="Wakil Ketua">Wakil Ketua</option>
                    <option value="Sekretaris">Sekretaris</option>
                    <option value="Bendahara">Bendahara</option>
                    <option value="Penanggung Jawab">Penanggung Jawab</option>
                </select>
                <input type="hidden" name="init_rows[${idx}][peran_divisi]" id="ir_peran_${idx}" value="anggota">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-emerald-800 mb-0.5">Insentif / Org (Rp)</label>
                <input type="text" inputmode="numeric" name="init_rows[${idx}][insentif]" value="0"
                       class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50/40 font-mono font-bold text-[11px]">
            </div>
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Pilih Pegawai (Dropdown Search — Bisa &gt;1 Orang)</label>
            <div id="ir_chips_${idx}" class="flex flex-wrap gap-1 mb-1.5 min-h-[24px] p-1.5 rounded-lg bg-slate-50 border border-slate-200">
                <span class="text-[10px] text-slate-400 italic">Cari &amp; pilih pegawai dari dropdown di bawah...</span>
            </div>
            <div class="relative">
                <input type="text" id="ir_search_${idx}" autocomplete="off"
                       onfocus="renderInitRowDropdown(${idx})" oninput="renderInitRowDropdown(${idx})"
                       placeholder="🔍 Ketik nama / NIY / unit pegawai..."
                       class="w-full px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-white text-[11px]">
                <div id="ir_dd_${idx}" class="hidden absolute left-0 right-0 mt-1 max-h-40 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg z-30 divide-y divide-slate-100"></div>
            </div>
            <div id="ir_hidden_${idx}"></div>
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Uraian Tugas (Otomatis dari Template Divisi)</label>
            <textarea name="init_rows[${idx}][uraian_tugas]" id="ir_tugas_${idx}" rows="2"
                      placeholder="Pilih Divisi untuk mengisi tugas otomatis..."
                      class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-[11px]"></textarea>
        </div>
    `;
    wrap.appendChild(card);
}

function removePanitiaInitRow(idx) {
    document.getElementById(`mp_init_row_${idx}`)?.remove();
    delete panInitRowSelected[idx];
}

function onInitRowDivChange(idx) {
    const divVal = document.getElementById(`ir_div_${idx}`)?.value || '';
    const jabVal = document.getElementById(`ir_jab_${idx}`)?.value || 'Anggota';
    const pLow = jabVal.toLowerCase();
    const peran = (pLow.includes('koordinator') || pLow.includes('ketua') || pLow.includes('penanggung')) ? 'koordinator' : 'anggota';
    const peranEl = document.getElementById(`ir_peran_${idx}`);
    if (peranEl) peranEl.value = peran;
    const tugasEl = document.getElementById(`ir_tugas_${idx}`);
    const tplTxt = getTemplateTugasText(divVal, peran);
    if (tugasEl && tplTxt) tugasEl.value = tplTxt;
}

function renderInitRowDropdown(idx) {
    const dd = document.getElementById(`ir_dd_${idx}`);
    const q = (document.getElementById(`ir_search_${idx}`)?.value || '').trim().toLowerCase();
    if (!dd) return;
    const sel = panInitRowSelected[idx] || new Set();
    const matches = PAN_PEGAWAI_LIST.filter(p => {
        if (!q) return true;
        return p.nama.toLowerCase().includes(q) || p.unit.toLowerCase().includes(q) || p.jab.toLowerCase().includes(q) || p.niy.toLowerCase().includes(q);
    }).slice(0, 40);

    if (!matches.length) {
        dd.innerHTML = '<div class="px-3 py-2 text-[11px] text-slate-400">Pegawai tidak ditemukan.</div>';
    } else {
        dd.innerHTML = matches.map(p => {
            const picked = sel.has(p.id);
            return `<button type="button" onclick="toggleInitRowPegawai(${idx}, ${p.id})"
                class="w-full text-left px-3 py-1.5 hover:bg-indigo-50 flex items-center justify-between gap-2 text-[11px] cursor-pointer ${picked ? 'bg-emerald-50/70' : ''}">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">${escHtml(p.nama)}</div>
                    <div class="text-[10px] text-slate-500 truncate">${escHtml(p.unit)} • ${escHtml(p.jab)}</div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold shrink-0 ${picked ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'}">${picked ? '✓ Dipilih' : '+ Pilih'}</span>
            </button>`;
        }).join('');
    }
    dd.classList.remove('hidden');
}

function toggleInitRowPegawai(idx, pid) {
    if (!panInitRowSelected[idx]) panInitRowSelected[idx] = new Set();
    if (panInitRowSelected[idx].has(pid)) panInitRowSelected[idx].delete(pid);
    else panInitRowSelected[idx].add(pid);
    renderInitRowChips(idx);
    renderInitRowDropdown(idx);
}

function renderInitRowChips(idx) {
    const chips = document.getElementById(`ir_chips_${idx}`);
    const hid = document.getElementById(`ir_hidden_${idx}`);
    const sel = Array.from(panInitRowSelected[idx] || []);
    if (!chips || !hid) return;
    if (!sel.length) {
        chips.innerHTML = '<span class="text-[10px] text-slate-400 italic">Cari &amp; pilih pegawai dari dropdown di bawah...</span>';
        hid.innerHTML = '';
        return;
    }
    chips.innerHTML = sel.map(pid => {
        const p = PAN_PEGAWAI_LIST.find(x => x.id === pid);
        const nm = p ? p.nama : ('Pegawai #' + pid);
        return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-900 border border-emerald-200 text-[10.5px] font-bold">
            ${escHtml(nm)}
            <button type="button" onclick="toggleInitRowPegawai(${idx}, ${pid})" class="text-rose-600 hover:text-rose-800 font-black cursor-pointer">&times;</button>
        </span>`;
    }).join('');
    hid.innerHTML = sel.map(pid => `<input type="hidden" name="init_rows[${idx}][pegawai_ids][]" value="${pid}">`).join('');
}

/* ==================== MODAL 2: MULTI-SELECT PEGAWAI & TEMPLATE TUGAS ==================== */
let maSelectedIds = new Set();

function openAnggotaModal(existing) {
    const m = document.getElementById('modalAnggotaPanitia');
    if (!m) return;
    const isEdit = !!(existing && existing.id);
    document.getElementById('ma_title').textContent = isEdit ? '✏️ Edit Anggota, Tugas & Insentif Panitia' : '👥 Tambah Anggota & Tugas Panitia (Multi-Pegawai)';
    document.getElementById('ma_id').value = isEdit ? existing.id : '';

    // Set Divisi / Seksi
    const seksiVal = existing ? (existing.seksi || '') : '';
    const selSeksi = document.getElementById('ma_seksi_select');
    const custSeksi = document.getElementById('ma_seksi_custom');
    const optMatch = Array.from(selSeksi.options).find(o => o.value.toLowerCase() === seksiVal.toLowerCase() && o.value !== '__custom__');
    if (seksiVal === '') {
        selSeksi.value = '';
        custSeksi.classList.add('hidden');
        custSeksi.value = '';
        selSeksi.name = 'seksi';
        custSeksi.name = '';
    } else if (optMatch) {
        selSeksi.value = optMatch.value;
        custSeksi.classList.add('hidden');
        custSeksi.value = '';
        selSeksi.name = 'seksi';
        custSeksi.name = '';
    } else {
        selSeksi.value = '__custom__';
        custSeksi.classList.remove('hidden');
        custSeksi.value = seksiVal;
        selSeksi.name = '';
        custSeksi.name = 'seksi';
    }

    const jabVal = existing ? (existing.jabatan_panitia || 'Anggota') : 'Anggota';
    const peranVal = existing && existing.peran_divisi ? existing.peran_divisi : ((jabVal.toLowerCase().includes('koordinator') || jabVal.toLowerCase().includes('ketua')) ? 'koordinator' : 'anggota');
    document.getElementById('ma_jabatan').value = jabVal;
    document.getElementById('ma_peran').value = peranVal;
    highlightPeranButtons(peranVal);

    document.getElementById('ma_tugas').value = existing ? (existing.uraian_tugas || getTemplateTugasText(seksiVal, peranVal)) : '';
    document.getElementById('ma_insentif').value = existing ? String(Math.round(Number(existing.insentif || 0))) : '0';
    document.getElementById('ma_urutan').value = existing ? String(existing.urutan || 10) : String(<?= count($selectedGroupedAnggota) + 1 ?>);
    document.getElementById('ma_active').checked = existing ? (Number(existing.is_active) === 1) : true;

    maSelectedIds = new Set();
    if (existing && existing.pegawai_id) {
        maSelectedIds.add(Number(existing.pegawai_id));
    }
    document.getElementById('ma_peg_search').value = '';
    document.getElementById('ma_peg_dropdown').classList.add('hidden');
    renderMaSelectedChips();
    m.classList.remove('hidden');
}

function openAnggotaModalForGroup(grp) {
    openAnggotaModal({
        id: '',
        seksi: grp.seksi || '',
        jabatan_panitia: grp.jabatan_panitia || 'Anggota',
        peran_divisi: grp.peran_divisi || 'anggota',
        uraian_tugas: grp.uraian_tugas || '',
        insentif: grp.insentif || 0,
        urutan: grp.urutan || 10,
        is_active: 1,
        pegawai_id: '',
    });
}

function highlightPeranButtons(peran) {
    const bK = document.getElementById('btnPeranKoor');
    const bA = document.getElementById('btnPeranAng');
    if (bK) bK.className = 'flex-1 py-1.5 rounded-lg border font-extrabold cursor-pointer ' + (peran === 'koordinator' ? 'bg-violet-600 text-white border-violet-700 shadow-xs' : 'border-violet-200 bg-violet-50 text-violet-800 hover:bg-violet-100');
    if (bA) bA.className = 'flex-1 py-1.5 rounded-lg border font-extrabold cursor-pointer ' + (peran === 'anggota' ? 'bg-emerald-600 text-white border-emerald-700 shadow-xs' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100');
}

function setMaPeran(peran, jabLabel) {
    document.getElementById('ma_peran').value = peran;
    document.getElementById('ma_jabatan').value = jabLabel;
    highlightPeranButtons(peran);
    applyMaTemplateTugas(true);
}

function applyJabatanPreset(jp) {
    document.getElementById('ma_jabatan').value = jp;
    onMaJabatanInput();
}

function onMaJabatanInput() {
    const jLow = (document.getElementById('ma_jabatan')?.value || '').toLowerCase();
    const peran = (jLow.includes('koordinator') || jLow.includes('ketua') || jLow.includes('penanggung')) ? 'koordinator' : 'anggota';
    document.getElementById('ma_peran').value = peran;
    highlightPeranButtons(peran);
    applyMaTemplateTugas(false);
}

function onMaDivisiOrPeranChange() {
    const sel = document.getElementById('ma_seksi_select');
    const cust = document.getElementById('ma_seksi_custom');
    if (sel.value === '__custom__') {
        cust.classList.remove('hidden');
        sel.name = '';
        cust.name = 'seksi';
        cust.focus();
    } else {
        cust.classList.add('hidden');
        sel.name = 'seksi';
        cust.name = '';
        applyMaTemplateTugas(true);
    }
}

function syncCustomSeksi() {
    // Biarkan input custom mengirim name="seksi"
}

function applyMaTemplateTugas(forceReplace) {
    const sel = document.getElementById('ma_seksi_select');
    const divName = sel.value === '__custom__' ? '' : sel.value;
    const peran = document.getElementById('ma_peran')?.value || 'anggota';
    const txt = getTemplateTugasText(divName, peran);
    const ta = document.getElementById('ma_tugas');
    if (ta && txt && (forceReplace || ta.value.trim() === '')) {
        ta.value = txt;
    }
}

function renderMaPegawaiDropdown() {
    const dd = document.getElementById('ma_peg_dropdown');
    const q = (document.getElementById('ma_peg_search')?.value || '').trim().toLowerCase();
    if (!dd) return;
    const matches = PAN_PEGAWAI_LIST.filter(p => {
        if (!q) return true;
        return p.nama.toLowerCase().includes(q) || p.unit.toLowerCase().includes(q) || p.jab.toLowerCase().includes(q) || p.niy.toLowerCase().includes(q);
    }).slice(0, 60);

    if (!matches.length) {
        dd.innerHTML = '<div class="px-3.5 py-2.5 text-xs text-slate-400">Pegawai tidak ditemukan di data pegawai.</div>';
    } else {
        dd.innerHTML = matches.map(p => {
            const picked = maSelectedIds.has(p.id);
            return `<button type="button" onclick="toggleMaPegawai(${p.id})"
                class="w-full text-left px-3.5 py-2 hover:bg-emerald-50 flex items-center justify-between gap-2 text-xs cursor-pointer ${picked ? 'bg-emerald-50/80' : ''}">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">${escHtml(p.nama)}</div>
                    <div class="text-[10.5px] text-slate-500 truncate">${escHtml(p.unit)} • ${escHtml(p.jab)}${p.niy ? ' • ' + escHtml(p.niy) : ''}</div>
                </div>
                <span class="px-2.5 py-0.5 rounded-lg text-[10.5px] font-extrabold shrink-0 ${picked ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'}">${picked ? '✓ Dipilih' : '+ Pilih'}</span>
            </button>`;
        }).join('');
    }
    dd.classList.remove('hidden');
}

function toggleMaPegawai(pid) {
    const isEditSingle = !!(document.getElementById('ma_id')?.value);
    if (maSelectedIds.has(pid)) {
        maSelectedIds.delete(pid);
    } else {
        if (isEditSingle && maSelectedIds.size === 0) {
            maSelectedIds.add(pid);
        } else {
            maSelectedIds.add(pid);
        }
    }
    renderMaSelectedChips();
    renderMaPegawaiDropdown();
}

function renderMaSelectedChips() {
    const chips = document.getElementById('ma_selected_chips');
    const hid = document.getElementById('ma_hidden_inputs');
    const cnt = document.getElementById('ma_selected_count');
    const arr = Array.from(maSelectedIds);
    if (cnt) cnt.textContent = arr.length + ' dipilih';
    if (!arr.length) {
        chips.innerHTML = '<span class="text-[11px] text-slate-400 italic">Belum ada pegawai dipilih. Cari &amp; klik nama pegawai di bawah...</span>';
        hid.innerHTML = '';
        return;
    }
    chips.innerHTML = arr.map(pid => {
        const p = PAN_PEGAWAI_LIST.find(x => x.id === pid);
        const nm = p ? p.nama : ('Pegawai #' + pid);
        return `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-900 border border-emerald-200 text-[11px] font-bold">
            ${escHtml(nm)}
            <button type="button" onclick="toggleMaPegawai(${pid})" class="text-rose-600 hover:text-rose-800 font-black cursor-pointer">&times;</button>
        </span>`;
    }).join('');
    hid.innerHTML = arr.map(pid => `<input type="hidden" name="pegawai_ids[]" value="${pid}">`).join('');
}

function validateAnggotaForm() {
    if (maSelectedIds.size === 0) {
        alert('Silakan pilih minimal 1 pegawai dari dropdown pencarian data pegawai.');
        document.getElementById('ma_peg_search')?.focus();
        return false;
    }
    return true;
}

/* ==================== MODAL 3: TEMPLATE TUGAS DIVISI ==================== */
function openTemplateModal(existing) {
    const m = document.getElementById('modalTemplateDivisi');
    if (!m) return;
    document.getElementById('mt_title').textContent = existing ? '✏️ Edit Template Tugas Divisi' : '🧩 Tambah Template Tugas Divisi';
    document.getElementById('mt_id').value = existing ? existing.id : '';
    document.getElementById('mt_nama').value = existing ? (existing.nama_divisi || '') : '';
    document.getElementById('mt_urutan').value = existing ? String(existing.urutan || 10) : String(PAN_DIVISI_TEMPLATES.length + 1);
    document.getElementById('mt_koor').value = existing ? (existing.tugas_koordinator || '') : '';
    document.getElementById('mt_anggota').value = existing ? (existing.tugas_anggota || '') : '';
    document.getElementById('mt_active').checked = existing ? (Number(existing.is_active) === 1) : true;
    m.classList.remove('hidden');
}

document.addEventListener('click', function(e) {
    const maDd = document.getElementById('ma_peg_dropdown');
    const maInp = document.getElementById('ma_peg_search');
    if (maDd && !maDd.classList.contains('hidden') && !maDd.contains(e.target) && e.target !== maInp) {
        maDd.classList.add('hidden');
    }
    document.querySelectorAll('[id^="ir_dd_"]').forEach(dd => {
        const idx = dd.id.replace('ir_dd_', '');
        const inp = document.getElementById('ir_search_' + idx);
        if (!dd.classList.contains('hidden') && !dd.contains(e.target) && e.target !== inp) {
            dd.classList.add('hidden');
        }
    });
});
</script>
