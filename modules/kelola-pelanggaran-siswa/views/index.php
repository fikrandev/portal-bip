<?php
/**
 * View Utama - Kelola Pelanggaran Siswa (Portal Web Admin)
 * Terhubung dua arah real-time dengan Portal Guru Mobile (/mobile/pelanggaran-siswa).
 */
$tab = $filters['tab'] ?? 'riwayat';
$queryParams = array_filter([
    'unit'       => $filters['unit'] ?? '',
    'kelas'      => $filters['kelas'] ?? '',
    'kategori'   => $filters['kategori'] ?? '',
    'status'     => $filters['status'] ?? '',
    'sumber'     => $filters['sumber'] ?? '',
    'start_date' => $filters['start_date'] ?? '',
    'end_date'   => $filters['end_date'] ?? '',
    'q'          => $filters['q'] ?? '',
], fn($v) => $v !== '');
$baseQueryStr = http_build_query($queryParams);
$presetsJson  = json_encode(PelanggaranSiswaModel::JENIS_PRESETS, JSON_UNESCAPED_UNICODE);
?>
<div class="space-y-6">
    <!-- HEADER -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    Kesiswaan &amp; Pembinaan
                </span>
                <span class="px-2.5 py-1 rounded-xl text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                    📱 Sinkron Real-Time Portal Mobile
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Pelanggaran Siswa</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Pencatatan pelanggaran tata tertib, akumulasi poin pembinaan, dan tindak lanjut siswa berbasis data real master siswa.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($canExport): ?>
                <a href="<?= url('kelola-pelanggaran-siswa/cetak' . ($baseQueryStr ? '?' . $baseQueryStr : '')) ?>" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    <span>🖨️</span> Cetak Laporan
                </a>
                <a href="<?= url('kelola-pelanggaran-siswa/export' . ($baseQueryStr ? '?' . $baseQueryStr : '')) ?>"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition-colors">
                    <span>📥</span> Export Excel/CSV
                </a>
            <?php endif; ?>
            <?php if ($canCreate): ?>
                <button type="button" onclick="openPelanggaranCreateModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-md shadow-amber-600/20 transition-all cursor-pointer">
                    <span>+</span> Catat Pelanggaran Siswa
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Catatan</span>
                <span class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">⚠️</span>
            </div>
            <div class="text-3xl font-black text-slate-900 mt-2"><?= number_format($summary['total_kasus']) ?></div>
            <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                <span class="font-bold text-amber-700">Hari ini: <?= (int)$summary['hari_ini'] ?></span>
                <span>•</span>
                <span class="font-semibold text-sky-700">📱 Mobile: <?= (int)$summary['dari_mobile'] ?></span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Akumulasi Poin</span>
                <span class="w-9 h-9 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">🎯</span>
            </div>
            <div class="text-3xl font-black text-rose-700 mt-2"><?= number_format($summary['total_poin']) ?></div>
            <div class="text-[11px] text-slate-500 mt-1">
                Dari <strong class="text-slate-700"><?= number_format($summary['total_siswa_unik']) ?></strong> siswa tercatat
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Tingkat Kategori</span>
                <span class="w-9 h-9 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg">📊</span>
            </div>
            <div class="mt-2.5 flex items-center gap-2 flex-wrap">
                <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">Ringan: <?= (int)$summary['total_ringan'] ?></span>
                <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-orange-50 text-orange-800 border border-orange-200">Sedang: <?= (int)$summary['total_sedang'] ?></span>
                <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200">Berat: <?= (int)$summary['total_berat'] ?></span>
            </div>
            <div class="text-[11px] text-slate-500 mt-1.5">Distribusi kategori periode terpilih</div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Status Tindak Lanjut</span>
                <span class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">🛡️</span>
            </div>
            <div class="mt-2 flex items-baseline gap-3">
                <div>
                    <span class="text-2xl font-black text-rose-600"><?= (int)$summary['panggilan_ortu'] ?></span>
                    <span class="text-[11px] font-bold text-rose-700 ml-1">Panggilan Ortu</span>
                </div>
            </div>
            <div class="text-[11px] text-emerald-700 font-semibold mt-1">
                ✓ Selesai Dibina: <?= (int)$summary['selesai_dibina'] ?> kasus
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <form method="GET" action="<?= url('kelola-pelanggaran-siswa') ?>" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 space-y-3">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 gap-2.5">
            <div class="xl:col-span-2">
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cari Siswa / Pelanggaran</label>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama, NISN, kode, atau jenis..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Unit</label>
                <select name="unit" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Unit</option>
                    <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $u): ?>
                        <option value="<?= $u ?>" <?= ($filters['unit'] === $u) ? 'selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kelas</label>
                <select name="kelas" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= e($k) ?>" <?= ($filters['kelas'] === $k) ? 'selected' : '' ?>><?= e($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kategori</label>
                <select name="kategori" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Kategori</option>
                    <?php foreach (PelanggaranSiswaModel::KATEGORI_LIST as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= ($filters['kategori'] === $kat) ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua Status</option>
                    <?php foreach (PelanggaranSiswaModel::STATUS_LIST as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($filters['status'] === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="<?= e($filters['start_date']) ?>" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="<?= e($filters['end_date']) ?>" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <div class="flex items-center gap-2 text-xs">
                <label class="text-[11px] font-bold text-slate-500">Sumber:</label>
                <select name="sumber" class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-xs bg-slate-50/50">
                    <option value="">Semua (Web &amp; Mobile)</option>
                    <option value="portal_guru" <?= ($filters['sumber'] === 'portal_guru') ? 'selected' : '' ?>>📱 Portal Guru Mobile</option>
                    <option value="web_admin" <?= ($filters['sumber'] === 'web_admin') ? 'selected' : '' ?>>🖥️ Web Admin</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= url('kelola-pelanggaran-siswa?all_time=1&tab=' . urlencode($tab)) ?>" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold">Semua Periode</a>
                <a href="<?= url('kelola-pelanggaran-siswa') ?>" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold">Reset</a>
                <button type="submit" class="px-4 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Terapkan Filter</button>
            </div>
        </div>
    </form>

    <!-- TABS -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-4 pt-3 flex items-center gap-2 overflow-x-auto">
            <?php
            $tabList = [
                'riwayat'   => ['label' => '📋 Riwayat Pelanggaran', 'count' => count($records)],
                'rekap'     => ['label' => '🏆 Rekap & Akumulasi Poin Siswa', 'count' => count($rekapSiswa)],
                'statistik' => ['label' => '📊 Statistik & Sebaran', 'count' => null],
            ];
            foreach ($tabList as $tk => $tInfo):
                $tUrl = url('kelola-pelanggaran-siswa?' . http_build_query(array_merge($queryParams, ['tab' => $tk])));
                $active = ($tab === $tk);
            ?>
                <a href="<?= $tUrl ?>" class="px-4 py-2.5 text-xs font-bold border-b-2 whitespace-nowrap transition-colors <?= $active ? 'border-amber-600 text-amber-800 bg-amber-50/50 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                    <?= $tInfo['label'] ?>
                    <?php if ($tInfo['count'] !== null): ?>
                        <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] <?= $active ? 'bg-amber-200/80 text-amber-900' : 'bg-slate-100 text-slate-500' ?>"><?= (int)$tInfo['count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="p-4 sm:p-5">
            <?php if ($tab === 'riwayat'): ?>
                <?php if (empty($records)): ?>
                    <div class="text-center py-12 space-y-2">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl">✅</div>
                        <h3 class="text-sm font-bold text-slate-800">Belum Ada Catatan Pelanggaran</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            Tidak ditemukan catatan pelanggaran siswa untuk filter periode ini. Catatan dari <strong>Portal Guru Mobile</strong> maupun <strong>Web Admin</strong> akan otomatis muncul di sini.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-slate-50 text-slate-600 font-bold border-y border-slate-200">
                                <tr>
                                    <th class="py-3 px-3 w-10 text-center">No</th>
                                    <th class="py-3 px-3">Tanggal &amp; Kode</th>
                                    <th class="py-3 px-3">Siswa &amp; Kelas</th>
                                    <th class="py-3 px-3">Kategori &amp; Poin</th>
                                    <th class="py-3 px-3">Jenis Pelanggaran &amp; Kronologi</th>
                                    <th class="py-3 px-3">Tindakan &amp; Status</th>
                                    <th class="py-3 px-3">Pencatat</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($records as $idx => $r):
                                    $katCls = $r['kategori'] === 'Berat'
                                        ? 'bg-rose-100 text-rose-800 border-rose-200'
                                        : ($r['kategori'] === 'Sedang'
                                            ? 'bg-orange-100 text-orange-800 border-orange-200'
                                            : 'bg-amber-50 text-amber-800 border-amber-200');
                                    $stCls = $r['status'] === 'Panggilan Ortu'
                                        ? 'bg-rose-100 text-rose-800 border-rose-200'
                                        : ($r['status'] === 'Selesai Dibina'
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : ($r['status'] === 'Dalam Pembinaan'
                                                ? 'bg-sky-50 text-sky-700 border-sky-200'
                                                : 'bg-slate-100 text-slate-700 border-slate-200'));
                                    $editPayload = htmlspecialchars(json_encode([
                                        'id' => (int)$r['id'],
                                        'kode' => (string)$r['kode_pelanggaran'],
                                        'nama_siswa' => (string)$r['nama_siswa'],
                                        'kelas' => (string)$r['kelas'],
                                        'tanggal' => (string)$r['tanggal'],
                                        'waktu' => substr((string)$r['waktu'], 0, 5),
                                        'kategori' => (string)$r['kategori'],
                                        'jenis_pelanggaran' => (string)$r['jenis_pelanggaran'],
                                        'poin' => (int)$r['poin'],
                                        'lokasi' => (string)($r['lokasi'] ?? ''),
                                        'kronologi' => (string)($r['kronologi'] ?? ''),
                                        'tindakan_pembinaan' => (string)$r['tindakan_pembinaan'],
                                        'status' => (string)$r['status'],
                                        'foto_bukti' => !empty($r['foto_bukti']) ? url($r['foto_bukti']) : '',
                                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr class="hover:bg-slate-50/70 align-top">
                                        <td class="py-3 px-3 text-center text-slate-400 font-semibold"><?= $idx + 1 ?></td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <div class="font-bold text-slate-800"><?= e(PelanggaranSiswaModel::formatTanggalIndo($r['tanggal'])) ?></div>
                                            <div class="text-[11px] text-slate-500"><?= e(substr((string)$r['waktu'], 0, 5)) ?> WITA</div>
                                            <div class="text-[10px] font-mono text-slate-400 mt-0.5"><?= e($r['kode_pelanggaran']) ?></div>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-slate-900"><?= e($r['nama_siswa']) ?></div>
                                            <div class="text-[11px] text-slate-500 mt-0.5">
                                                <span class="font-bold text-primary-700"><?= e($r['kelas']) ?></span>
                                                <?php if (!empty($r['unit'])): ?>
                                                    • <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]"><?= e($r['unit']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-[10px] text-slate-400">NISN: <?= e($r['nisn'] ?: '-') ?></div>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <span class="inline-block px-2.5 py-0.5 rounded-lg text-[11px] font-bold border <?= $katCls ?>"><?= e($r['kategori']) ?></span>
                                            <div class="mt-1 font-black text-rose-700 text-xs">+<?= (int)$r['poin'] ?> Poin</div>
                                        </td>
                                        <td class="py-3 px-3 max-w-xs">
                                            <div class="font-bold text-slate-800"><?= e($r['jenis_pelanggaran']) ?></div>
                                            <?php if (!empty($r['lokasi'])): ?>
                                                <div class="text-[11px] text-slate-500 mt-0.5">📍 <?= e($r['lokasi']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($r['kronologi'])): ?>
                                                <p class="text-[11px] text-slate-600 mt-1 line-clamp-2 italic">"<?= e($r['kronologi']) ?>"</p>
                                            <?php endif; ?>
                                            <?php if (!empty($r['foto_bukti'])): ?>
                                                <a href="<?= url($r['foto_bukti']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold hover:bg-emerald-100">
                                                    📷 Lihat Foto Bukti &nearr;
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-3 max-w-[220px]">
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?= $stCls ?>"><?= e($r['status']) ?></span>
                                            <div class="text-[11px] text-slate-700 font-medium mt-1"><?= e($r['tindakan_pembinaan']) ?></div>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <div class="font-semibold text-slate-700"><?= e($r['pencatat_label'] ?: '-') ?></div>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= ($r['sumber'] ?? '') === 'portal_guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' ?>">
                                                <?= ($r['sumber'] ?? '') === 'portal_guru' ? '📱 Portal Guru' : '🖥️ Web Admin' ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <?php if ($canUpdate): ?>
                                                    <button type="button" onclick="openPelanggaranEditModal(<?= $editPayload ?>)"
                                                            class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] cursor-pointer">
                                                        ✏️ Tindak Lanjut
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($canDelete): ?>
                                                    <form method="POST" action="<?= url('kelola-pelanggaran-siswa/delete') ?>" onsubmit="return confirm('Hapus catatan pelanggaran siswa ini?');" class="inline">
                                                        <?= CSRF::field() ?>
                                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php elseif ($tab === 'rekap'): ?>
                <?php if (empty($rekapSiswa)): ?>
                    <div class="text-center py-12 text-xs text-slate-500">Belum ada akumulasi poin pelanggaran siswa pada periode ini.</div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-slate-50 text-slate-600 font-bold border-y border-slate-200">
                                <tr>
                                    <th class="py-3 px-3 w-12 text-center">Rank</th>
                                    <th class="py-3 px-3">Siswa &amp; Kelas</th>
                                    <th class="py-3 px-3 text-center">Jumlah Kasus</th>
                                    <th class="py-3 px-3 text-center">Ringan / Sedang / Berat</th>
                                    <th class="py-3 px-3 text-center">Total Poin</th>
                                    <th class="py-3 px-3">Terakhir Tercatat</th>
                                    <th class="py-3 px-3">Rekomendasi Pembinaan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($rekapSiswa as $i => $rk):
                                    $poin = (int)$rk['total_poin'];
                                    if ($poin >= 50 || (int)$rk['jml_berat'] > 0) {
                                        $rekom = ['label' => '🚨 Panggilan Orang Tua / SP', 'cls' => 'bg-rose-100 text-rose-800 border-rose-200'];
                                    } elseif ($poin >= 25 || (int)$rk['jumlah_kasus'] >= 3) {
                                        $rekom = ['label' => '⚠️ Pembinaan Khusus BK', 'cls' => 'bg-orange-100 text-orange-800 border-orange-200'];
                                    } else {
                                        $rekom = ['label' => '💬 Pembinaan Wali Kelas', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200'];
                                    }
                                ?>
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-3 px-3 text-center font-black text-slate-600">#<?= $i + 1 ?></td>
                                        <td class="py-3 px-3">
                                            <div class="font-bold text-slate-900"><?= e($rk['nama_siswa']) ?></div>
                                            <div class="text-[11px] text-slate-500"><?= e($rk['kelas']) ?> <?= !empty($rk['unit']) ? '• ' . e($rk['unit']) : '' ?> • NISN: <?= e($rk['nisn']) ?></div>
                                        </td>
                                        <td class="py-3 px-3 text-center font-bold text-slate-800"><?= (int)$rk['jumlah_kasus'] ?>x</td>
                                        <td class="py-3 px-3 text-center">
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 font-bold"><?= (int)$rk['jml_ringan'] ?>R</span>
                                            <span class="px-1.5 py-0.5 rounded bg-orange-50 text-orange-800 font-bold"><?= (int)$rk['jml_sedang'] ?>S</span>
                                            <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 font-bold"><?= (int)$rk['jml_berat'] ?>B</span>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <span class="px-3 py-1 rounded-xl font-black text-xs <?= $poin >= 50 ? 'bg-rose-600 text-white' : ($poin >= 25 ? 'bg-orange-500 text-white' : 'bg-amber-100 text-amber-900') ?>">
                                                <?= $poin ?> Poin
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-slate-600"><?= e(PelanggaranSiswaModel::formatTanggalIndo($rk['terakhir_tanggal'])) ?></td>
                                        <td class="py-3 px-3">
                                            <span class="inline-block px-2.5 py-1 rounded-xl text-[11px] font-bold border <?= $rekom['cls'] ?>"><?= $rekom['label'] ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Sebaran Pelanggaran per Kelas</h3>
                        <?php if (empty($statistik['by_kelas'])): ?>
                            <p class="text-xs text-slate-400">Belum ada data.</p>
                        <?php else:
                            $maxK = max(1, (int)$statistik['by_kelas'][0]['jumlah']);
                            foreach ($statistik['by_kelas'] as $bk):
                                $pct = round(((int)$bk['jumlah'] / $maxK) * 100);
                        ?>
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-800"><?= e($bk['kelas']) ?></span>
                                    <span class="text-slate-600 font-semibold"><?= (int)$bk['jumlah'] ?> kasus (<?= (int)$bk['total_poin'] ?> poin)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-amber-500 rounded-full" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>

                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Jenis Pelanggaran Paling Sering</h3>
                        <?php if (empty($statistik['by_jenis'])): ?>
                            <p class="text-xs text-slate-400">Belum ada data.</p>
                        <?php else:
                            $maxJ = max(1, (int)$statistik['by_jenis'][0]['jumlah']);
                            foreach ($statistik['by_jenis'] as $bj):
                                $pct = round(((int)$bj['jumlah'] / $maxJ) * 100);
                                $barCol = $bj['kategori'] === 'Berat' ? 'bg-rose-600' : ($bj['kategori'] === 'Sedang' ? 'bg-orange-500' : 'bg-amber-500');
                        ?>
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-slate-800 truncate"><?= e($bj['jenis_pelanggaran']) ?></span>
                                    <span class="text-slate-600 font-semibold shrink-0"><?= (int)$bj['jumlah'] ?>x • <?= e($bj['kategori']) ?></span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full <?= $barCol ?> rounded-full" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL CATAT PELANGGARAN SISWA -->
<?php if ($canCreate): ?>
<div id="modalCreatePelanggaran" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-amber-50/70 border-b border-amber-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Catat Pelanggaran Siswa</h3>
                <p class="text-[11px] text-slate-500">Pilih siswa dari data master real — data langsung tersinkron ke Portal Mobile.</p>
            </div>
            <button type="button" onclick="closePelanggaranCreateModal()" class="w-8 h-8 rounded-xl bg-white text-slate-500 hover:text-rose-600 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-pelanggaran-siswa/store') ?>" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto" onsubmit="return validatePelanggaranCreateForm()">
            <?= CSRF::field() ?>
            <input type="hidden" name="siswa_id" id="plgCreateSiswaId" value="">
            <input type="hidden" name="nisn" id="plgCreateNisn" value="">
            <input type="hidden" name="unit" id="plgCreateUnit" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Filter Unit (Opsional)</label>
                    <select id="plgCreateUnitFilter" onchange="searchPelanggaranSiswa(true)" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                        <option value="">Semua Unit</option>
                        <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $u): ?>
                            <option value="<?= $u ?>"><?= $u ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Filter Kelas (Opsional)</label>
                    <select id="plgCreateKelasFilter" onchange="searchPelanggaranSiswa(true)" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasList as $k): ?>
                            <option value="<?= e($k) ?>"><?= e($k) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="relative">
                <label class="block text-xs font-bold text-slate-700 mb-1">Cari &amp; Pilih Siswa <span class="text-rose-500">*</span></label>
                <input type="text" id="plgCreateSiswaInput" name="nama_siswa" autocomplete="off" required
                       onfocus="searchPelanggaranSiswa(true)" oninput="onPlgStudentInput()"
                       placeholder="Ketik nama siswa atau NISN..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50/50 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <div id="plgCreateSiswaDropdown" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-xl max-h-52 overflow-y-auto divide-y divide-slate-100 z-30"></div>
                <div id="plgCreateSiswaPill" class="hidden mt-1.5 text-[11px] font-bold text-emerald-700"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kelas (Otomatis)</label>
                    <input type="text" name="kelas" id="plgCreateKelas" readonly required placeholder="Terisi otomatis" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-100 font-bold text-slate-600">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Waktu</label>
                    <input type="time" name="waktu" value="<?= date('H:i') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Pelanggaran <span class="text-rose-500">*</span></label>
                    <select name="kategori" id="plgCreateKategori" onchange="onPlgKategoriChange('create')" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                        <option value="Ringan">Ringan</option>
                        <option value="Sedang">Sedang</option>
                        <option value="Berat">Berat</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Preset Jenis Pelanggaran</label>
                    <select id="plgCreatePreset" onchange="onPlgPresetSelect('create')" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50"></select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Poin Pelanggaran <span class="text-rose-500">*</span></label>
                    <input type="number" name="poin" id="plgCreatePoin" value="5" min="1" max="200" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-black text-rose-700 bg-rose-50/40">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis / Uraian Pelanggaran <span class="text-rose-500">*</span></label>
                <input type="text" name="jenis_pelanggaran" id="plgCreateJenis" required placeholder="Pilih preset di atas atau ketik jenis pelanggaran..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Kejadian</label>
                    <input type="text" name="lokasi" list="plgLokasiList" placeholder="Misal: Ruang Kelas, Masjid, Lapangan..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                    <datalist id="plgLokasiList">
                        <?php foreach (PelanggaranSiswaModel::LOKASI_PRESETS as $lok): ?>
                            <option value="<?= e($lok) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembinaan</label>
                    <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                        <?php foreach (PelanggaranSiswaModel::STATUS_LIST as $st): ?>
                            <option value="<?= e($st) ?>" <?= $st === 'Dalam Pembinaan' ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tindakan / Pembinaan</label>
                <input type="text" name="tindakan_pembinaan" list="plgTindakanList" value="Teguran Lisan, Nasihat & Istighfar"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                <datalist id="plgTindakanList">
                    <?php foreach (PelanggaranSiswaModel::TINDAKAN_PRESETS as $td): ?>
                        <option value="<?= e($td) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kronologi / Catatan Tambahan</label>
                <textarea name="kronologi" rows="2" placeholder="Ceritakan singkat kronologi kejadian atau hasil pembinaan awal..."
                          class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Foto Bukti (Opsional — JPG/PNG/WEBP, Maks 5MB)</label>
                <input type="file" name="foto_bukti" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-800 hover:file:bg-amber-100">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closePelanggaranCreateModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-md shadow-amber-600/20 cursor-pointer">Simpan Catatan Pelanggaran</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL EDIT / TINDAK LANJUT -->
<?php if ($canUpdate): ?>
<div id="modalEditPelanggaran" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl w-full max-w-xl shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Edit &amp; Tindak Lanjut Pembinaan</h3>
                <p id="plgEditSubtitle" class="text-[11px] text-slate-500"></p>
            </div>
            <button type="button" onclick="closePelanggaranEditModal()" class="w-8 h-8 rounded-xl bg-white text-slate-500 hover:text-rose-600 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url('kelola-pelanggaran-siswa/update') ?>" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="plgEditId" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" id="plgEditTanggal" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Waktu</label>
                    <input type="time" name="waktu" id="plgEditWaktu" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                    <select name="kategori" id="plgEditKategori" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                        <option value="Ringan">Ringan</option>
                        <option value="Sedang">Sedang</option>
                        <option value="Berat">Berat</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Poin Pelanggaran</label>
                    <input type="number" name="poin" id="plgEditPoin" min="1" max="200" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-black text-rose-700 bg-rose-50/40">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pelanggaran</label>
                <input type="text" name="jenis_pelanggaran" id="plgEditJenis" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi</label>
                    <input type="text" name="lokasi" id="plgEditLokasi" list="plgLokasiList" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembinaan</label>
                    <select name="status" id="plgEditStatus" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                        <?php foreach (PelanggaranSiswaModel::STATUS_LIST as $st): ?>
                            <option value="<?= e($st) ?>"><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tindakan / Pembinaan</label>
                <input type="text" name="tindakan_pembinaan" id="plgEditTindakan" list="plgTindakanList" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kronologi / Catatan Tindak Lanjut</label>
                <textarea name="kronologi" id="plgEditKronologi" rows="3" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50/50"></textarea>
            </div>

            <div id="plgEditFotoPreview" class="hidden p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                <a id="plgEditFotoLink" href="#" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-emerald-700 underline">📷 Lihat Foto Bukti Saat Ini &nearr;</a>
                <label class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 cursor-pointer">
                    <input type="checkbox" name="hapus_foto_bukti" value="1"> Hapus foto
                </label>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ganti / Tambah Foto Bukti (Opsional)</label>
                <input type="file" name="foto_bukti" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closePelanggaranEditModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const PLG_PRESETS = <?= $presetsJson ?>;
const PLG_SEARCH_URL = <?= json_encode(url('kelola-pelanggaran-siswa/api/search-siswa')) ?>;
let plgSearchTimer = null;
let plgSearchItems = [];

function plgEsc(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function populatePlgPresets(kategori) {
    const sel = document.getElementById('plgCreatePreset');
    if (!sel) return;
    const list = PLG_PRESETS[kategori] || [];
    sel.innerHTML = '<option value="">-- Pilih Preset / Ketik Manual --</option>' + list.map((item, i) =>
        `<option value="${i}">${plgEsc(item.label)} (+${item.poin} poin)</option>`
    ).join('');
    if (list.length > 0) {
        const jenisEl = document.getElementById('plgCreateJenis');
        const poinEl = document.getElementById('plgCreatePoin');
        if (jenisEl && !jenisEl.value.trim()) {
            jenisEl.value = list[0].label;
        }
        if (poinEl) {
            poinEl.value = kategori === 'Berat' ? 50 : (kategori === 'Sedang' ? 20 : 5);
        }
    }
}

function onPlgKategoriChange() {
    const kat = document.getElementById('plgCreateKategori')?.value || 'Ringan';
    const jenisEl = document.getElementById('plgCreateJenis');
    if (jenisEl) jenisEl.value = '';
    populatePlgPresets(kat);
}

function onPlgPresetSelect() {
    const kat = document.getElementById('plgCreateKategori')?.value || 'Ringan';
    const sel = document.getElementById('plgCreatePreset');
    const idx = sel ? sel.value : '';
    const list = PLG_PRESETS[kat] || [];
    if (idx !== '' && list[Number(idx)]) {
        const picked = list[Number(idx)];
        const jenisEl = document.getElementById('plgCreateJenis');
        const poinEl = document.getElementById('plgCreatePoin');
        if (jenisEl) jenisEl.value = picked.label;
        if (poinEl) poinEl.value = picked.poin;
    }
}

function openPelanggaranCreateModal() {
    const modal = document.getElementById('modalCreatePelanggaran');
    if (!modal) return;
    modal.classList.remove('hidden');
    populatePlgPresets(document.getElementById('plgCreateKategori')?.value || 'Ringan');
}

function closePelanggaranCreateModal() {
    document.getElementById('modalCreatePelanggaran')?.classList.add('hidden');
}

function onPlgStudentInput() {
    const sid = document.getElementById('plgCreateSiswaId');
    const kls = document.getElementById('plgCreateKelas');
    const pill = document.getElementById('plgCreateSiswaPill');
    if (sid) sid.value = '';
    if (kls) kls.value = '';
    if (pill) pill.classList.add('hidden');
    clearTimeout(plgSearchTimer);
    plgSearchTimer = setTimeout(() => searchPelanggaranSiswa(false), 200);
}

async function searchPelanggaranSiswa(immediate) {
    const dd = document.getElementById('plgCreateSiswaDropdown');
    const inp = document.getElementById('plgCreateSiswaInput');
    if (!dd || !inp) return;
    const q = inp.value.trim();
    const unit = document.getElementById('plgCreateUnitFilter')?.value || '';
    const kelas = document.getElementById('plgCreateKelasFilter')?.value || '';

    dd.classList.remove('hidden');
    dd.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center">Mencari data siswa...</div>';

    try {
        const url = `${PLG_SEARCH_URL}?q=${encodeURIComponent(q)}&unit=${encodeURIComponent(unit)}&kelas=${encodeURIComponent(kelas)}`;
        const res = await fetch(url);
        const json = await res.json();
        plgSearchItems = (json.success && Array.isArray(json.items)) ? json.items : [];
        if (plgSearchItems.length === 0) {
            dd.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center">Siswa tidak ditemukan.</div>';
            return;
        }
        dd.innerHTML = plgSearchItems.map((s, idx) => `
            <button type="button" onclick="pickPlgSiswa(${idx})" class="w-full text-left px-3.5 py-2.5 hover:bg-amber-50 flex items-center justify-between gap-2 cursor-pointer">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-900 truncate">${plgEsc(s.nama_siswa)}</div>
                    <div class="text-[10.5px] text-slate-500">NISN: ${plgEsc(s.nisn || '-')} ${s.unit ? '• ' + plgEsc(s.unit) : ''}</div>
                </div>
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold shrink-0">${plgEsc(s.kelas)}</span>
            </button>
        `).join('');
    } catch (e) {
        dd.innerHTML = '<div class="p-3 text-xs text-rose-500 text-center">Gagal memuat data siswa.</div>';
    }
}

function pickPlgSiswa(idx) {
    const s = plgSearchItems[idx];
    if (!s) return;
    document.getElementById('plgCreateSiswaId').value = String(s.id);
    document.getElementById('plgCreateSiswaInput').value = s.nama_siswa;
    document.getElementById('plgCreateNisn').value = s.nisn || '';
    document.getElementById('plgCreateKelas').value = s.kelas || '';
    document.getElementById('plgCreateUnit').value = s.unit || '';
    const pill = document.getElementById('plgCreateSiswaPill');
    if (pill) {
        pill.textContent = `✓ Terpilih: ${s.nama_siswa} — ${s.kelas}${s.unit ? ' (' + s.unit + ')' : ''}`;
        pill.classList.remove('hidden');
    }
    document.getElementById('plgCreateSiswaDropdown')?.classList.add('hidden');
}

function validatePelanggaranCreateForm() {
    const sid = document.getElementById('plgCreateSiswaId')?.value || '';
    if (!sid) {
        alert('Silakan pilih siswa langsung dari daftar hasil pencarian data siswa.');
        document.getElementById('plgCreateSiswaInput')?.focus();
        return false;
    }
    return true;
}

function openPelanggaranEditModal(rec) {
    const modal = document.getElementById('modalEditPelanggaran');
    if (!modal || !rec) return;
    document.getElementById('plgEditId').value = rec.id || '';
    document.getElementById('plgEditSubtitle').textContent = `${rec.kode} • ${rec.nama_siswa} (${rec.kelas})`;
    document.getElementById('plgEditTanggal').value = rec.tanggal || '';
    document.getElementById('plgEditWaktu').value = rec.waktu || '';
    document.getElementById('plgEditKategori').value = rec.kategori || 'Ringan';
    document.getElementById('plgEditPoin').value = rec.poin || 5;
    document.getElementById('plgEditJenis').value = rec.jenis_pelanggaran || '';
    document.getElementById('plgEditLokasi').value = rec.lokasi || '';
    document.getElementById('plgEditStatus').value = rec.status || 'Dalam Pembinaan';
    document.getElementById('plgEditTindakan').value = rec.tindakan_pembinaan || '';
    document.getElementById('plgEditKronologi').value = rec.kronologi || '';

    const fotoWrap = document.getElementById('plgEditFotoPreview');
    const fotoLink = document.getElementById('plgEditFotoLink');
    const chkHapus = modal.querySelector('input[name="hapus_foto_bukti"]');
    if (chkHapus) chkHapus.checked = false;
    if (rec.foto_bukti && fotoWrap && fotoLink) {
        fotoLink.href = rec.foto_bukti;
        fotoWrap.classList.remove('hidden');
    } else if (fotoWrap) {
        fotoWrap.classList.add('hidden');
    }

    modal.classList.remove('hidden');
}

function closePelanggaranEditModal() {
    document.getElementById('modalEditPelanggaran')?.classList.add('hidden');
}

document.addEventListener('click', function (e) {
    const dd = document.getElementById('plgCreateSiswaDropdown');
    const inp = document.getElementById('plgCreateSiswaInput');
    if (dd && inp && !dd.contains(e.target) && e.target !== inp) {
        dd.classList.add('hidden');
    }
});
</script>
