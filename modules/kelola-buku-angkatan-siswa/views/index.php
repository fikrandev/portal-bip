<?php
/**
 * View Indeks - Kelola Buku Angkatan Siswa
 */
$rows = $result['rows'] ?? [];
$total = (int)($result['total'] ?? 0);
$page = (int)($result['page'] ?? 1);
$totalPages = (int)($result['total_pages'] ?? 1);
$taList = $options['ta_list'] ?? [];
$kelasList = $options['kelas_list'] ?? [];
?>
<div class="space-y-6">
    <!-- HEADER -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-primary-50 text-primary-700 border border-primary-200">
                    Arsip Induk &amp; Angkatan
                </span>
                <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    📚 Biodata 2 Lembar • Riwayat Kelas &amp; Wali • Rekap Nilai Mapel
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Buku Angkatan Siswa</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Buku induk &amp; rekam jejak akademik lengkap setiap siswa: biodata 2 lembar dengan pas foto di sudut kanan bawah, riwayat seluruh kelas &amp; wali kelas, serta rekap nilai setiap mata pelajaran.
            </p>
        </div>

        <div class="flex items-center gap-3 bg-slate-50 px-4 py-3 rounded-2xl border border-slate-200/70">
            <div class="w-10 h-10 rounded-xl bg-primary-600 text-white flex items-center justify-center text-lg font-bold">🎓</div>
            <div>
                <div class="text-xl font-black text-slate-900 leading-none"><?= number_format($total) ?></div>
                <div class="text-[11px] font-semibold text-slate-500 mt-0.5">Siswa Ditemukan</div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <form method="GET" action="<?= url('kelola-buku-angkatan-siswa') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cari Siswa (Nama / NIS / NISN / NIK)</label>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Ketik nama siswa, NIS, atau NISN..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50 focus:outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Unit</label>
                <select name="unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Unit</option>
                    <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $u): ?>
                        <option value="<?= $u ?>" <?= ($filters['unit'] === $u) ? 'selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Ajaran / Angkatan</label>
                <select name="ta" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="all" <?= ((int)$filters['tahun_akademik_id'] === 0) ? 'selected' : '' ?>>Semua Tahun Ajaran</option>
                    <?php foreach ($taList as $ta): ?>
                        <option value="<?= (int)$ta['id'] ?>" <?= ((int)$filters['tahun_akademik_id'] === (int)$ta['id']) ? 'selected' : '' ?>>
                            <?= e($ta['nama_tahun']) ?><?= !empty($ta['is_active']) ? ' (Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kelas</label>
                <select name="kelas" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= e($k) ?>" <?= ($filters['kelas'] === $k) ? 'selected' : '' ?>><?= e($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Siswa</label>
                <select name="status_siswa" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Status</option>
                    <?php foreach (['Aktif', 'Lulus', 'Pindah', 'Keluar'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($filters['status_siswa'] === $st) ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2">
            <a href="<?= url('kelola-buku-angkatan-siswa') ?>" class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold">Reset</a>
            <button type="submit" class="px-4 py-1.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">Tampilkan</button>
        </div>
    </form>

    <!-- TABEL SISWA -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <?php if (empty($rows)): ?>
            <div class="p-12 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl">📚</div>
                <h3 class="text-sm font-bold text-slate-800">Tidak Ada Data Siswa</h3>
                <p class="text-xs text-slate-500">Coba ubah filter Unit, Tahun Ajaran, Kelas, atau kata kunci pencarian.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Siswa &amp; Pas Foto</th>
                            <th class="py-3 px-4">NIS / NISN</th>
                            <th class="py-3 px-4">Unit &amp; Kelas</th>
                            <th class="py-3 px-4">Angkatan / TA</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Buku Angkatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($rows as $idx => $s):
                            $no = (($page - 1) * ($result['per_page'] ?? 25)) + $idx + 1;
                            $stLabel = $s['ba_status_akhir'] ?: ($s['status_siswa'] ?: 'Aktif');
                            $stBadge = $stLabel === 'Lulus'
                                ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                                : ($stLabel === 'Aktif'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-amber-50 text-amber-800 border-amber-200');
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 text-center text-slate-400 font-semibold"><?= $no ?></td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <?php if (!empty($s['foto_url'])): ?>
                                            <img src="<?= e($s['foto_url']) ?>" alt="Foto" class="w-10 h-12 rounded-xl object-cover border border-slate-200 shrink-0 bg-slate-100">
                                        <?php else: ?>
                                            <div class="w-10 h-12 rounded-xl bg-primary-50 text-primary-700 border border-primary-100 flex items-center justify-center font-black text-xs shrink-0">
                                                <?= e(mb_strtoupper(mb_substr($s['display_nama'], 0, 2))) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <a href="<?= url('kelola-buku-angkatan-siswa/detail/' . (int)$s['id']) ?>" class="font-bold text-slate-900 hover:text-primary-700 block truncate">
                                                <?= e($s['display_nama']) ?>
                                            </a>
                                            <div class="text-[11px] text-slate-500">
                                                <?= ($s['jenis_kelamin'] === 'L' || $s['jenis_kelamin'] === 'Laki-Laki') ? 'Laki-Laki' : 'Perempuan' ?>
                                                <?= !empty($s['foto_url']) ? ' • <span class="text-emerald-600 font-semibold">✓ Ada Foto</span>' : ' • <span class="text-amber-600">Belum Ada Foto</span>' ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">NIS: <?= e($s['nis'] ?: '-') ?></div>
                                    <div class="text-[11px] text-slate-500">NISN: <?= e($s['nisn'] ?: '-') ?></div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-[10px]"><?= e($s['unit_norm'] ?: $s['jenjang']) ?></span>
                                    <span class="font-bold text-slate-900 ml-1"><?= e($s['kelas'] ?: '-') ?></span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-800"><?= e($s['tahun_angkatan'] ?: ($s['ta_nama'] ?: ($s['tahun_ajaran'] ?: '-'))) ?></div>
                                    <?php if (!empty($s['no_buku_induk'])): ?>
                                        <div class="text-[10px] text-slate-400">No. Induk: <?= e($s['no_buku_induk']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold border <?= $stBadge ?>"><?= e($stLabel) ?></span>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= url('kelola-buku-angkatan-siswa/detail/' . (int)$s['id']) ?>"
                                           class="px-3 py-1.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold text-[11px] shadow-xs transition-colors">
                                            📖 Buka Buku
                                        </a>
                                        <a href="<?= url('kelola-buku-angkatan-siswa/cetak/' . (int)$s['id']) ?>" target="_blank"
                                           class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition-colors">
                                            🖨️ Cetak
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <?php if ($totalPages > 1):
                $baseP = array_filter([
                    'q' => $filters['q'],
                    'unit' => $filters['unit'],
                    'ta' => $filters['tahun_akademik_id'] ?: 'all',
                    'kelas' => $filters['kelas'],
                    'status_siswa' => $filters['status_siswa'],
                ], fn($v) => $v !== '');
            ?>
                <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Halaman <strong><?= $page ?></strong> dari <strong><?= $totalPages ?></strong> (Total <?= number_format($total) ?> siswa)</span>
                    <div class="flex items-center gap-1.5">
                        <?php if ($page > 1): ?>
                            <a href="<?= url('kelola-buku-angkatan-siswa?' . http_build_query(array_merge($baseP, ['page' => $page - 1]))) ?>" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">&larr; Prev</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= url('kelola-buku-angkatan-siswa?' . http_build_query(array_merge($baseP, ['page' => $page + 1]))) ?>" class="px-3 py-1.5 rounded-xl bg-primary-600 hover:bg-primary-700 font-bold text-white">Next &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
