<?php
/**
 * Detail Folder Grup RPP / Modul Ajar (JSIT)
 * Menampilkan Daftar Dokumen RPP per Guru & Mapel, Tombol Cetak Semua Portrait A4
 */
$dl = $deadline_state ?? PerangkatModel::getFolderDeadlineState($group);
$canSubmitInFolder = (bool)($dl['can_submit'] ?? true);
$rppDeadlineModalCfg = json_encode([
    'id'           => (int)$group['id'],
    'moduleType'   => 'rpp',
    'judul'        => $group['judul'] ?: 'Folder RPP',
    'tanggalBuka'  => $dl['tanggal_buka_input'] ?? '',
    'tanggalTutup' => $dl['tanggal_tutup_input'] ?? '',
    'bukaPaksa'    => !empty($dl['buka_paksa']),
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<div class="space-y-6">
    <!-- Header & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-xl text-xs font-black bg-primary-50 text-primary-700 border border-primary-200">
                    Folder Dokumen RPP & Modul Ajar (JSIT)
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight mt-1.5">
                <?= e($group['judul'] ?: 'Detail Folder RPP') ?>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kumpulan Modul Ajar per Guru & Mata Pelajaran untuk Unit <strong><?= e($group['unit']) ?></strong>
            </p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="<?= url('kelola-perangkat-pembelajaran/rpp') ?>" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-2xl text-xs transition-colors">
                &larr; Kembali
            </a>

            <?php if (!empty($can_manage_deadline)): ?>
                <button type="button" onclick='openFolderDeadlineModal(<?= $rppDeadlineModalCfg ?>)'
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl <?= !$dl['is_open'] ? 'bg-amber-500 hover:bg-amber-600 text-white shadow-md' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200' ?> font-bold text-xs transition-colors">
                    <span><?= !$dl['is_open'] ? '🔓 Buka Tanggal Folder' : '⏰ Atur Batas Waktu' ?></span>
                </button>
            <?php endif; ?>

            <!-- Tombol Sinkronisasi dari CP & ATP -->
            <?php if ($canSubmitInFolder): ?>
                <form method="POST" action="<?= url("kelola-perangkat-pembelajaran/rpp/group/{$group['id']}/sync") ?>" onsubmit="return confirm('Sinkronkan / buat ulang dokumen RPP dari data Grup CP & ATP yang aktif?');" class="inline">
                    <?= CSRF::field() ?>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold text-xs border border-primary-200 transition-colors" title="Sinkronkan data RPP dari CP & ATP">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                        <span>Sinkronkan dari CP & ATP</span>
                    </button>
                </form>
            <?php endif; ?>

            <?php
                $approvedRppCount = count(array_filter($items ?? [], static fn($r) => ($r['status'] ?? '') === 'disetujui'));
            ?>
            <?php if ($approvedRppCount > 0): ?>
            <a href="<?= url("kelola-perangkat-pembelajaran/rpp/group/{$group['id']}/cetak-semua") ?>" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs shadow-md shadow-primary-500/20 transition-all" title="Cetak Semua Dokumen RPP Disetujui dalam Grup">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.75A2.25 2.25 0 0 0 16.5 1.5h-9A2.25 2.25 0 0 0 5.25 3.75v3.536m10.5 0A22.5 22.5 0 0 0 12 7.5a22.5 22.5 0 0 0-3.75-.214" /></svg>
                <span>Cetak Disetujui (<?= $approvedRppCount ?>)</span>
            </a>
            <?php elseif (!empty($items)): ?>
            <span class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-slate-100 text-slate-400 font-bold text-xs border border-slate-200 cursor-not-allowed" title="Belum ada dokumen RPP berstatus Disetujui">
                🔒 Belum Ada Disetujui
            </span>
            <?php endif; ?>

            <?php if ($canSubmitInFolder): ?>
                <a href="<?= url('kelola-perangkat-pembelajaran/rpp/create/' . $group['id']) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs shadow-md shadow-primary-500/20 transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    <span>Tambah RPP Baru</span>
                </a>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-2xl bg-rose-50 text-rose-600 font-bold text-xs border border-rose-200 cursor-not-allowed" title="<?= e($dl['block_message']) ?>">
                    🔒 Pengumpulan Ditutup
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Banner Status Batas Waktu Pengumpulan -->
    <?php
        $rppBannerTone = !$dl['is_open']
            ? 'bg-rose-50 border-rose-200 text-rose-900'
            : ($dl['state'] === 'closing_soon'
                ? 'bg-amber-50 border-amber-200 text-amber-950'
                : ($dl['state'] === 'force_open'
                    ? 'bg-teal-50 border-teal-200 text-teal-950'
                    : 'bg-emerald-50/70 border-emerald-200 text-emerald-950'));
    ?>
    <div class="rounded-3xl border p-4 sm:p-5 <?= $rppBannerTone ?> flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border <?= $dl['badge_class'] ?>">
                    <?= e($dl['badge_text']) ?>
                </span>
                <?php if (!empty($dl['is_bypassed'])): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-600 text-white">
                        🛡️ Bypass RBAC Aktif
                    </span>
                <?php endif; ?>
                <?php if (!empty($dl['countdown_text'])): ?>
                    <span class="text-xs font-bold opacity-85">&bull; <?= e($dl['countdown_text']) ?></span>
                <?php endif; ?>
            </div>
            <p class="text-xs font-medium opacity-90">
                <?= e(!$dl['is_open'] ? $dl['block_message'] : $dl['summary_text']) ?>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs shrink-0">
            <div class="px-3 py-1.5 rounded-xl bg-white/80 border border-black/10">
                <span class="text-[10px] uppercase font-bold opacity-60 block">Tanggal Buka</span>
                <strong class="text-slate-800"><?= e($dl['tanggal_buka_label']) ?></strong>
            </div>
            <div class="px-3 py-1.5 rounded-xl bg-white/80 border border-black/10">
                <span class="text-[10px] uppercase font-bold opacity-60 block">Batas Waktu (Tutup)</span>
                <strong class="<?= $dl['state'] === 'closed' ? 'text-rose-700' : 'text-slate-800' ?>"><?= e($dl['tanggal_tutup_label']) ?></strong>
            </div>
        </div>
    </div>

    <!-- Info Grup Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase mb-1">Judul Folder</p>
                <p class="font-bold text-slate-800 text-sm"><?= e($group['judul'] ?: 'Kumpulan RPP') ?></p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase mb-1">Unit Sekolah</p>
                <p class="font-bold text-slate-800 text-sm">Unit <?= e($group['unit']) ?></p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase mb-1">Tahun Ajaran & Smt</p>
                <div class="flex items-center gap-2 mt-1">
                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 text-slate-700">
                        <?php 
                        $taName = '';
                        foreach($ta_list ?? [] as $ta) {
                            if ($ta['id'] == $group['tahun_akademik_id']) {
                                $taName = $ta['nama_tahun']; break;
                            }
                        }
                        echo e($taName ?: '2026/2027');
                        ?>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold <?= ($group['semester'] === 'Ganjil') ? 'bg-amber-100 text-amber-800' : 'bg-primary-100 text-primary-800' ?>">
                        Semester <?= e($group['semester']) ?>
                    </span>
                </div>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase mb-1">Sumber Grup CP & ATP</p>
                <?php if (!empty($cpatp_group)): ?>
                    <div class="mt-1">
                        <a href="<?= url("kelola-perangkat-pembelajaran/cpatp/group/{$cpatp_group['id']}") ?>" class="text-[11px] font-bold text-primary-700 hover:text-primary-900 bg-primary-50 hover:bg-primary-100 px-2.5 py-1 rounded-lg border border-primary-200 inline-flex items-center gap-1" title="Buka Folder CP & ATP">
                            <span>🔗</span>
                            <span><?= e($cpatp_group['judul']) ?></span>
                        </a>
                    </div>
                <?php else: ?>
                    <span class="text-xs font-semibold text-slate-400">Manual / Belum ditautkan</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary-600"></span>
                    Daftar Dokumen RPP / Modul Ajar (Total: <?= count($items) ?> Dokumen)
                </h2>
                <p class="text-xs text-slate-400 font-semibold mt-0.5">Format Standar JSIT SDIT Bina Insan Palu (Pendekatan TERPADU & INTROFLEX)</p>
            </div>

            <div class="w-full sm:w-64">
                <input type="text" id="filterInput" onkeyup="filterTable()" placeholder="Cari Guru / Mapel / Topik..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:ring-2 focus:ring-primary-500 focus:outline-none">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse" id="rppTable">
                <thead class="bg-slate-50/80 text-slate-600 font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4">Guru Penyusun / NIP</th>
                        <th class="py-3.5 px-4">Mata Pelajaran & Kelas</th>
                        <th class="py-3.5 px-4">Topik / Modul Ajar</th>
                        <th class="py-3.5 px-4 text-center">Alokasi Waktu</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="w-16 h-16 mx-auto mb-3 rounded-full bg-slate-100 flex items-center justify-center text-2xl">📑</div>
                                <p class="text-sm font-semibold text-slate-600">Belum ada dokumen RPP dalam folder ini.</p>
                                <p class="text-xs text-slate-400 mt-1">Klik "Sinkronkan dari CP & ATP" atau "+ Tambah RPP Baru" untuk membuat dokumen RPP.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $idx => $item): 
                            $konten = !empty($item['konten_json']) ? json_decode($item['konten_json'], true) : [];
                        ?>
                            <tr class="hover:bg-slate-50/60 transition-colors rpp-row">
                                <td class="py-3.5 px-4 text-center text-slate-400"><?= $idx + 1 ?></td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800 text-sm"><?= e($item['guru_nama'] ?: 'Belum Diatur') ?></div>
                                    <div class="text-[11px] text-slate-400">NIP: <?= e($item['guru_nip'] ?: '-') ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800"><?= e($item['mata_pelajaran']) ?></div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700">
                                            Kelas <?= e($item['tingkat_kelas']) ?>
                                        </span>
                                        <?php if (!empty($item['fase'])): ?>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-primary-50 text-primary-700">
                                                Fase <?= e($item['fase']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-slate-800"><?= e($item['judul']) ?></div>
                                    <?php if (!empty($konten['model_pembelajaran'])): ?>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Model: <?= e($konten['model_pembelajaran']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold bg-primary-50 text-primary-800 border border-primary-200">
                                        ⏱️ <?= e($item['alokasi_waktu'] ?: '2 x 35 Menit') ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <?php
                                    $statusBadges = [
                                        'draft' => 'bg-slate-100 text-slate-600 border-slate-200',
                                        'diajukan' => 'bg-amber-50 text-amber-700 border-amber-200 animate-pulse',
                                        'disetujui' => 'bg-primary-50 text-primary-700 border-primary-200',
                                        'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200'
                                    ];
                                    $statusLabels = [
                                        'draft' => 'Draft',
                                        'diajukan' => 'Menunggu Verifikasi',
                                        'disetujui' => 'Disetujui',
                                        'ditolak' => 'Perlu Revisi'
                                    ];
                                    $st = $item['status'] ?? 'draft';
                                    $ketBadge = PerangkatModel::formatKetepatanBadge($item);
                                    ?>
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-block px-2.5 py-1 rounded-xl text-[10px] font-bold border <?= $statusBadges[$st] ?? $statusBadges['draft'] ?>">
                                            <?= $statusLabels[$st] ?? ucfirst($st) ?>
                                        </span>
                                        <?php if (!empty($ketBadge['has_badge'])): ?>
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[9.5px] font-bold border <?= $ketBadge['class'] ?>" title="<?= e($ketBadge['sub'] ?? '') ?>">
                                                <?= e($ketBadge['text']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                        <?php if ($canSubmitInFolder && in_array($st, ['draft', 'ditolak'], true)): ?>
                                            <form method="POST" action="<?= url("kelola-perangkat-pembelajaran/submit/{$item['id']}") ?>" onsubmit="return confirm('Kirim / kumpulkan RPP ini ke Admin? Status ketepatan waktu akan dicatat otomatis.');" class="inline">
                                                <?= CSRF::field() ?>
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] shadow-xs transition-colors" title="Kirim / Kumpulkan ke Admin">
                                                    📤 Kirim
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="<?= url("kelola-perangkat-pembelajaran/rpp/detail/{$item['id']}") ?>" class="p-1.5 rounded-xl bg-slate-100 hover:bg-primary-50 hover:text-primary-600 text-slate-600 transition-colors" title="Lihat Detail RPP">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                        </a>
                                        <?php if ($canSubmitInFolder): ?>
                                            <a href="<?= url("kelola-perangkat-pembelajaran/rpp/edit/{$item['id']}") ?>" class="p-1.5 rounded-xl bg-slate-100 hover:bg-amber-50 hover:text-amber-600 text-slate-600 transition-colors" title="Edit RPP">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>
                                            </a>
                                        <?php else: ?>
                                            <span class="p-1.5 rounded-xl bg-slate-100 text-slate-400 cursor-not-allowed" title="Folder ditutup — edit terkunci">🔒</span>
                                        <?php endif; ?>
                                        <?php if (($item['status'] ?? '') === 'disetujui'): ?>
                                        <a href="<?= url("kelola-perangkat-pembelajaran/rpp/cetak/{$item['id']}") ?>" target="_blank" class="p-1.5 rounded-xl bg-slate-100 hover:bg-primary-50 hover:text-primary-600 text-slate-600 transition-colors" title="Cetak Dokumen">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.75A2.25 2.25 0 0 0 16.5 1.5h-9A2.25 2.25 0 0 0 5.25 3.75v3.536m10.5 0A22.5 22.5 0 0 0 12 7.5a22.5 22.5 0 0 0-3.75-.214" /></svg>
                                        </a>
                                        <?php else: ?>
                                        <span class="p-1.5 rounded-xl bg-slate-100 text-slate-400 cursor-not-allowed" title="Menunggu persetujuan sebelum dapat dicetak">🔒</span>
                                        <?php endif; ?>
                                        <?php if ($canSubmitInFolder): ?>
                                            <form method="POST" action="<?= url("kelola-perangkat-pembelajaran/rpp/delete/{$item['id']}") ?>" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dokumen RPP ini?');" class="inline">
                                                <?= CSRF::field() ?>
                                                <button type="submit" class="p-1.5 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-400 transition-colors" title="Hapus Dokumen">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterTable() {
    const input = document.getElementById('filterInput');
    const filter = input.value.toLowerCase();
    const rows = document.querySelectorAll('.rpp-row');

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
}
</script>

<?php if (!empty($can_manage_deadline)): ?>
    <?php include BASE_PATH . '/modules/kelola-perangkat-pembelajaran/views/partials/folder_deadline_modal.php'; ?>
<?php endif; ?>
