<?php
/**
 * Dashboard & Monitoring Statistik Data Siswa - Portal BIP
 */
?>
<!-- Include Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-primary-950 tracking-tight flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-primary-600 flex items-center justify-center text-white shadow-lg shadow-primary-500/20">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
                    </svg>
                </div>
                <span>Dashboard</span>
            </h1>
            <p class="text-slate-500 text-sm mt-1">
                Pusat monitoring demografi siswa, distribusi per jenjang, rentang umur per unit, status Dapodik, dan prestasi siswa.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= url('kelola-siswa/data') ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl text-xs font-semibold shadow-sm transition-all">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                <span>Data Siswa</span>
            </a>
            <a href="<?= url('kelola-siswa/create') ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-xs font-semibold shadow-sm shadow-primary-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                <span>Tambah Siswa</span>
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Siswa Aktif -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-primary-200 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Siswa Aktif</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($totalAktif) ?></h3>
                    <p class="text-[11px] text-primary-600 font-medium mt-1">Total terdaftar di Portal</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-primary-50 text-primary-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5"/></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span>Laki-Laki: <strong class="text-blue-600"><?= number_format($totalLaki) ?></strong></span>
                <span>Perempuan: <strong class="text-pink-600"><?= number_format($totalPerempuan) ?></strong></span>
            </div>
        </div>

        <!-- Terdaftar Dapodik -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-blue-300 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Sync Dapodik</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($totalDapodik) ?></h3>
                    <p class="text-[11px] text-blue-600 font-medium mt-1">Sudah Sinkron Online</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span>Belum Sync: <strong><?= number_format(max(0, $totalAktif - $totalDapodik)) ?></strong></span>
                <span>Persentase: <strong><?= $totalAktif > 0 ? round(($totalDapodik / $totalAktif) * 100) : 0 ?>%</strong></span>
            </div>
        </div>

        <!-- Total Prestasi Siswa -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Prestasi Siswa</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($totalPrestasi) ?></h3>
                    <p class="text-[11px] text-amber-600 font-medium mt-1">Penghargaan & Juara</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.388c0-.535-.474-1.036-1.073-1.036H8.573c-.599 0-1.073.501-1.073 1.036v3.388m9 0h-9M12 11.25V3m0 8.25 3-3m-3 3-3-3" /></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <a href="<?= url('kelola-siswa/prestasi') ?>" class="text-amber-600 hover:underline font-semibold flex items-center gap-1">
                    Lihat Semua Prestasi →
                </a>
            </div>
        </div>

        <!-- Siswa Keluar / Mutasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-rose-300 transition-all">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Mutasi / Alumni</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($totalKeluar) ?></h3>
                    <p class="text-[11px] text-rose-600 font-medium mt-1">Siswa Pindah / Lulus</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" /></svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <a href="<?= url('kelola-siswa/keluar') ?>" class="text-rose-600 hover:underline font-semibold flex items-center gap-1">
                    Kelola Siswa Keluar →
                </a>
            </div>
        </div>
    </div>

    <!-- Distribution by Education Level (Jenjang) -->
    <?php
    $statUnitCards = [
        'PAUD' => ['title' => 'PAUD / TK', 'badge' => 'Tingkat Awal', 'count' => $totalPaud, 'bg' => 'bg-primary-600 shadow-primary-500/20', 'color' => '#10B981'],
        'SD'   => ['title' => 'SD IT', 'badge' => 'Sekolah Dasar', 'count' => $totalSd, 'bg' => 'bg-gradient-to-br from-blue-600 to-indigo-700 shadow-blue-600/20', 'color' => '#3B82F6'],
        'SMP'  => ['title' => 'SMP IT', 'badge' => 'Menengah Pertama', 'count' => $totalSmp, 'bg' => 'bg-gradient-to-br from-indigo-600 to-purple-700 shadow-indigo-600/20', 'color' => '#6366F1'],
        'SMA'  => ['title' => 'SMA IT', 'badge' => 'Menengah Atas', 'count' => $totalSma, 'bg' => 'bg-gradient-to-br from-purple-600 to-rose-700 shadow-purple-600/20', 'color' => '#A855F7'],
    ];
    $visibleStatUnits = array_filter($statUnitCards, fn($k) => Auth::canAccessJenjang($k), ARRAY_FILTER_USE_KEY);
    $unitGridClass = match(count($visibleStatUnits)) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 sm:grid-cols-2',
        3 => 'grid-cols-1 sm:grid-cols-3',
        default => 'grid-cols-2 sm:grid-cols-4',
    };
    ?>
    <div class="grid <?= $unitGridClass ?> gap-4">
        <?php foreach ($visibleStatUnits as $jKey => $uCard): ?>
        <a href="<?= url('kelola-siswa?jenjang=' . $jKey) ?>" class="<?= $uCard['bg'] ?> p-5 rounded-2xl text-white shadow-md hover:scale-[1.02] transition-transform">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider opacity-80"><?= $uCard['title'] ?></span>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-semibold"><?= $uCard['badge'] ?></span>
            </div>
            <h4 class="text-2xl font-extrabold mt-3"><?= number_format($uCard['count']) ?> <span class="text-xs font-normal opacity-80">Siswa</span></h4>
            <p class="text-[11px] opacity-80 mt-1">Bina Insan Palu</p>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Chart 1: Distribusi Siswa per Jenjang & Gender -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Distribusi Siswa per Jenjang</h3>
                    <p class="text-xs text-slate-500">Perbandingan jumlah siswa menurut satuan pendidikan</p>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartJenjang"></canvas>
            </div>
        </div>

        <!-- Chart 2: Komposisi Jenis Kelamin -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Komposisi Gender Siswa</h3>
                    <p class="text-xs text-slate-500">Perbandingan Laki-Laki vs Perempuan</p>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="chartGender"></canvas>
            </div>
        </div>
    </div>

    <!-- Rentang Umur Siswa per Unit (Per Tahun / Per 3 Bulan / Per Bulan) -->
    <?php
    $allowedAgeUnits = array_keys($visibleStatUnits);
    $defaultAgeUnit = count($allowedAgeUnits) === 1 ? $allowedAgeUnits[0] : 'ALL';
    ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" id="age-range-section">
        <!-- Header & Mode Switcher -->
        <div class="p-5 border-b border-slate-100 bg-slate-50/50 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                        </span>
                        <span>Distribusi Rentang Umur Siswa per Unit</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Dihitung otomatis dari tanggal lahir siswa aktif per <strong><?= date('d M Y', strtotime($ageDistributionData['reference_date'] ?? date('Y-m-d'))) ?></strong>. Pilih tampilan per tahun, per 3 bulan, atau per bulan.
                    </p>
                </div>

                <!-- Switcher: Per Tahun | Per 3 Bulan | Per Bulan -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex p-1 bg-slate-200/70 rounded-xl gap-1" role="group" aria-label="Mode rentang umur">
                        <button type="button" data-age-mode="tahun"
                                class="age-mode-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer bg-white text-primary-700 shadow-xs">
                            Per Tahun
                        </button>
                        <button type="button" data-age-mode="triwulan"
                                class="age-mode-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer text-slate-600 hover:text-slate-900">
                            Per 3 Bulan
                        </button>
                        <button type="button" data-age-mode="bulan"
                                class="age-mode-btn px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer text-slate-600 hover:text-slate-900">
                            Per Bulan
                        </button>
                    </div>

                    <!-- Filter Tahun Usia (khusus mode Per 3 Bulan & Per Bulan) -->
                    <select id="age-year-filter" class="hidden px-3 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl outline-none focus:border-primary-500">
                        <option value="ALL">Semua Usia (Tahun)</option>
                    </select>
                </div>
            </div>

            <!-- Unit Tabs -->
            <div class="flex flex-wrap items-center gap-2">
                <?php if (count($allowedAgeUnits) > 1): ?>
                    <button type="button" data-age-unit="ALL"
                            class="age-unit-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer bg-primary-600 text-white shadow-xs">
                        Semua Unit
                    </button>
                <?php endif; ?>
                <?php foreach ($visibleStatUnits as $jKey => $uCard): ?>
                    <button type="button" data-age-unit="<?= e($jKey) ?>"
                            class="age-unit-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer <?= ($defaultAgeUnit === $jKey) ? 'bg-primary-600 text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' ?>">
                        <?= e($uCard['title']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Mini Summary Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 px-5 py-4 border-b border-slate-100 bg-white">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Siswa Terdata Usia</p>
                <p class="text-lg font-extrabold text-slate-900 mt-0.5" id="age-stat-total">0</p>
            </div>
            <div class="p-3 rounded-xl bg-indigo-50/60 border border-indigo-100">
                <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-500">Rata-rata Umur</p>
                <p class="text-lg font-extrabold text-indigo-800 mt-0.5" id="age-stat-avg">-</p>
            </div>
            <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-100">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Termuda</p>
                <p class="text-lg font-extrabold text-emerald-800 mt-0.5" id="age-stat-min">-</p>
            </div>
            <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-100">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Tertua</p>
                <p class="text-lg font-extrabold text-amber-800 mt-0.5" id="age-stat-max">-</p>
            </div>
        </div>

        <!-- Chart + Table -->
        <div class="p-5 space-y-5">
            <div class="h-72 w-full">
                <canvas id="chartAgeRange"></canvas>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200/80 uppercase text-[11px]" id="age-table-head">
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="age-table-body">
                    </tbody>
                </table>
            </div>

            <p class="text-[11px] text-slate-400 hidden" id="age-missing-note"></p>
        </div>
    </div>

    <!-- Table Section: Rekapitulasi Rombel & Kelas -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Distribusi Rombongan Belajar (Kelas)</h3>
                <p class="text-xs text-slate-500">Rincian jumlah siswa aktif per kelas</p>
            </div>
            <a href="<?= url('kelola-siswa/buku-induk') ?>" class="text-xs font-semibold text-primary-600 hover:underline">
                Buka Buku Induk Siswa →
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-100 uppercase">
                    <tr>
                        <th class="px-5 py-3">Nama Kelas / Rombel</th>
                        <th class="px-5 py-3">Jenjang</th>
                        <th class="px-5 py-3 text-center">Laki-Laki</th>
                        <th class="px-5 py-3 text-center">Perempuan</th>
                        <th class="px-5 py-3 text-center">Total Siswa</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($rekapKelas)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-6 text-center text-slate-400">Belum ada data rombongan belajar.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($rekapKelas as $rk): ?>
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-slate-800"><?= e($rk['kelas'] ?: 'Tanpa Kelas') ?></td>
                        <td class="px-5 py-3.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                <?= e($rk['jenjang'] ?: 'SD') ?>
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-center text-blue-600 font-medium"><?= number_format($rk['laki']) ?></td>
                        <td class="px-5 py-3.5 text-center text-pink-600 font-medium"><?= number_format($rk['perempuan']) ?></td>
                        <td class="px-5 py-3.5 text-center font-extrabold text-slate-900"><?= number_format($rk['total']) ?></td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="<?= url('kelola-siswa?kelas=' . urlencode($rk['kelas'])) ?>" class="px-3 py-1 bg-primary-50 text-primary-700 hover:bg-primary-100 rounded-lg text-xs font-semibold transition-colors">
                                Lihat Siswa
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Chart Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Jenjang Chart
    const ctxJenjang = document.getElementById('chartJenjang').getContext('2d');
    new Chart(ctxJenjang, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_values(array_map(fn($u) => $u['title'], $visibleStatUnits))) ?>,
            datasets: [{
                label: 'Jumlah Siswa',
                data: <?= json_encode(array_values(array_map(fn($u) => $u['count'], $visibleStatUnits))) ?>,
                backgroundColor: <?= json_encode(array_values(array_map(fn($u) => $u['color'], $visibleStatUnits))) ?>,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });

    // Gender Chart
    const ctxGender = document.getElementById('chartGender').getContext('2d');
    new Chart(ctxGender, {
        type: 'doughnut',
        data: {
            labels: ['Laki-Laki', 'Perempuan'],
            datasets: [{
                data: [<?= $totalLaki ?>, <?= $totalPerempuan ?>],
                backgroundColor: ['#3B82F6', '#EC4899'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            },
            cutout: '70%'
        }
    });

    // =========================================================================
    // RENTANG UMUR SISWA PER UNIT (PER TAHUN / PER 3 BULAN / PER BULAN)
    // =========================================================================
    const agePayload = <?= json_encode($ageDistributionData ?? ['buckets' => [], 'missing' => []], JSON_UNESCAPED_UNICODE) ?>;
    const allowedUnits = <?= json_encode(array_values($allowedAgeUnits)) ?>;
    const unitMeta = {
        PAUD: { label: 'PAUD / TK', color: '#10B981' },
        SD:   { label: 'SD IT',     color: '#3B82F6' },
        SMP:  { label: 'SMP IT',    color: '#6366F1' },
        SMA:  { label: 'SMA IT',    color: '#A855F7' }
    };

    let currentAgeMode = 'tahun'; // 'tahun' | 'triwulan' | 'bulan'
    let currentAgeUnit = <?= json_encode($defaultAgeUnit) ?>;
    let currentYearFilter = 'ALL';
    let ageChartInstance = null;

    const yearSelectEl = document.getElementById('age-year-filter');

    function formatMonths(totalMonths) {
        const y = Math.floor(totalMonths / 12);
        const m = totalMonths % 12;
        if (m === 0) return y + ' Thn';
        return y + ' Thn ' + m + ' Bln';
    }

    function getActiveUnitsList() {
        return currentAgeUnit === 'ALL' ? allowedUnits : [currentAgeUnit];
    }

    function refreshYearFilterOptions() {
        const units = getActiveUnitsList();
        const yearSet = new Set();
        units.forEach(u => {
            const map = (agePayload.buckets && agePayload.buckets[u]) ? agePayload.buckets[u] : {};
            Object.keys(map).forEach(mStr => {
                const m = parseInt(mStr, 10);
                if (!isNaN(m)) yearSet.add(Math.floor(m / 12));
            });
        });
        const sortedYears = Array.from(yearSet).sort((a, b) => a - b);

        if (currentAgeMode === 'tahun') {
            yearSelectEl.classList.add('hidden');
            currentYearFilter = 'ALL';
            return;
        }

        yearSelectEl.classList.remove('hidden');
        const prev = currentYearFilter;
        yearSelectEl.innerHTML = '<option value="ALL">Semua Usia (Tahun)</option>';
        sortedYears.forEach(y => {
            const opt = document.createElement('option');
            opt.value = String(y);
            opt.textContent = 'Khusus Usia ' + y + ' Tahun';
            yearSelectEl.appendChild(opt);
        });
        if (prev !== 'ALL' && sortedYears.includes(parseInt(prev, 10))) {
            yearSelectEl.value = prev;
        } else {
            currentYearFilter = 'ALL';
            yearSelectEl.value = 'ALL';
        }
    }

    function buildAgeBuckets() {
        const units = getActiveUnitsList();
        const bucketMap = new Map();
        let totalCount = 0;
        let sumMonths = 0;
        let minMonths = null;
        let maxMonths = null;
        let missingCount = 0;

        units.forEach(u => {
            missingCount += Number((agePayload.missing && agePayload.missing[u]) || 0);
            const map = (agePayload.buckets && agePayload.buckets[u]) ? agePayload.buckets[u] : {};
            Object.entries(map).forEach(([mStr, counts]) => {
                const totalM = parseInt(mStr, 10);
                if (isNaN(totalM)) return;
                const yr = Math.floor(totalM / 12);
                if (currentAgeMode !== 'tahun' && currentYearFilter !== 'ALL' && yr !== parseInt(currentYearFilter, 10)) {
                    return;
                }

                const cntL = Number(counts.L || 0);
                const cntP = Number(counts.P || 0);
                const cnt = cntL + cntP;
                if (cnt <= 0) return;

                totalCount += cnt;
                sumMonths += totalM * cnt;
                if (minMonths === null || totalM < minMonths) minMonths = totalM;
                if (maxMonths === null || totalM > maxMonths) maxMonths = totalM;

                let key, label, sublabel = '';
                if (currentAgeMode === 'tahun') {
                    key = yr;
                    label = yr + ' Tahun';
                    sublabel = (yr * 12) + ' - ' + (yr * 12 + 11) + ' bln';
                } else if (currentAgeMode === 'triwulan') {
                    const q = Math.floor(totalM / 3);
                    const qInYear = q % 4;
                    const mStart = qInYear * 3;
                    const mEnd = mStart + 2;
                    key = q;
                    label = yr + ' Thn (' + mStart + '-' + mEnd + ' Bln)';
                    sublabel = (q * 3) + ' - ' + (q * 3 + 2) + ' bln';
                } else {
                    const rem = totalM % 12;
                    key = totalM;
                    label = yr + ' Thn ' + rem + ' Bln';
                    sublabel = totalM + ' bln';
                }

                if (!bucketMap.has(key)) {
                    bucketMap.set(key, {
                        key,
                        label,
                        sublabel,
                        L: 0,
                        P: 0,
                        total: 0,
                        byUnit: { PAUD: 0, SD: 0, SMP: 0, SMA: 0 }
                    });
                }
                const b = bucketMap.get(key);
                b.L += cntL;
                b.P += cntP;
                b.total += cnt;
                b.byUnit[u] = (b.byUnit[u] || 0) + cnt;
            });
        });

        const sorted = Array.from(bucketMap.values()).sort((a, b) => a.key - b.key);
        return {
            rows: sorted,
            totalCount,
            avgMonths: totalCount > 0 ? Math.round(sumMonths / totalCount) : null,
            minMonths,
            maxMonths,
            missingCount
        };
    }

    function renderAgeDistribution() {
        refreshYearFilterOptions();
        const result = buildAgeBuckets();
        const units = getActiveUnitsList();

        // Update Summary Strip
        document.getElementById('age-stat-total').textContent = result.totalCount.toLocaleString('id-ID') + ' Siswa';
        document.getElementById('age-stat-avg').textContent = result.avgMonths !== null ? formatMonths(result.avgMonths) : '-';
        document.getElementById('age-stat-min').textContent = result.minMonths !== null ? formatMonths(result.minMonths) : '-';
        document.getElementById('age-stat-max').textContent = result.maxMonths !== null ? formatMonths(result.maxMonths) : '-';

        const missingEl = document.getElementById('age-missing-note');
        if (result.missingCount > 0) {
            missingEl.textContent = '* Catatan: ' + result.missingCount.toLocaleString('id-ID') + ' siswa aktif belum memiliki tanggal lahir yang valid sehingga tidak masuk dalam perhitungan rentang umur.';
            missingEl.classList.remove('hidden');
        } else {
            missingEl.classList.add('hidden');
        }

        // Render Chart.js
        const ctxAge = document.getElementById('chartAgeRange').getContext('2d');
        if (ageChartInstance) {
            ageChartInstance.destroy();
        }

        const labels = result.rows.map(r => r.label);
        let datasets = [];
        if (currentAgeUnit === 'ALL' && units.length > 1) {
            datasets = units.map(u => ({
                label: unitMeta[u]?.label || u,
                data: result.rows.map(r => r.byUnit[u] || 0),
                backgroundColor: unitMeta[u]?.color || '#3B82F6',
                borderRadius: 4
            }));
        } else {
            datasets = [
                {
                    label: 'Laki-Laki',
                    data: result.rows.map(r => r.L),
                    backgroundColor: '#3B82F6',
                    borderRadius: 4
                },
                {
                    label: 'Perempuan',
                    data: result.rows.map(r => r.P),
                    backgroundColor: '#EC4899',
                    borderRadius: 4
                }
            ];
        }

        ageChartInstance = new Chart(ctxAge, {
            type: 'bar',
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: { maxRotation: 45, minRotation: 0, font: { size: 10 } }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#f1f5f9' }
                    }
                }
            }
        });

        // Render Table
        const thead = document.getElementById('age-table-head');
        const tbody = document.getElementById('age-table-body');
        const showUnitCols = (currentAgeUnit === 'ALL' && units.length > 1);

        let headHtml = '<tr><th class="px-4 py-3">Rentang Umur</th>';
        if (showUnitCols) {
            units.forEach(u => {
                headHtml += '<th class="px-3 py-3 text-center">' + (unitMeta[u]?.label || u) + '</th>';
            });
        }
        headHtml += '<th class="px-3 py-3 text-center">L</th><th class="px-3 py-3 text-center">P</th><th class="px-3 py-3 text-center">Total</th><th class="px-4 py-3 text-right">Persentase</th></tr>';
        thead.innerHTML = headHtml;

        if (result.rows.length === 0) {
            const colSpan = (showUnitCols ? units.length : 0) + 5;
            tbody.innerHTML = '<tr><td colspan="' + colSpan + '" class="px-4 py-8 text-center text-slate-400">Belum ada data tanggal lahir siswa untuk filter ini.</td></tr>';
            return;
        }

        let bodyHtml = '';
        const unitTotals = { PAUD: 0, SD: 0, SMP: 0, SMA: 0 };
        let sumL = 0, sumP = 0;

        result.rows.forEach(r => {
            sumL += r.L;
            sumP += r.P;
            const pct = result.totalCount > 0 ? ((r.total / result.totalCount) * 100).toFixed(1) : '0.0';
            bodyHtml += '<tr class="hover:bg-slate-50/80 transition-colors">';
            bodyHtml += '<td class="px-4 py-2.5 font-bold text-slate-800 whitespace-nowrap">' + r.label + ' <span class="text-[10px] font-normal text-slate-400 ml-1">(' + r.sublabel + ')</span></td>';
            if (showUnitCols) {
                units.forEach(u => {
                    const v = r.byUnit[u] || 0;
                    unitTotals[u] += v;
                    bodyHtml += '<td class="px-3 py-2.5 text-center ' + (v > 0 ? 'font-semibold text-slate-700' : 'text-slate-300') + '">' + v.toLocaleString('id-ID') + '</td>';
                });
            }
            bodyHtml += '<td class="px-3 py-2.5 text-center text-blue-600 font-medium">' + r.L.toLocaleString('id-ID') + '</td>';
            bodyHtml += '<td class="px-3 py-2.5 text-center text-pink-600 font-medium">' + r.P.toLocaleString('id-ID') + '</td>';
            bodyHtml += '<td class="px-3 py-2.5 text-center font-extrabold text-slate-900">' + r.total.toLocaleString('id-ID') + '</td>';
            bodyHtml += '<td class="px-4 py-2.5 text-right"><div class="inline-flex items-center gap-2"><div class="w-16 h-1.5 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-primary-500 rounded-full" style="width:' + Math.min(100, parseFloat(pct)) + '%"></div></div><span class="font-bold text-slate-700 w-10 text-right">' + pct + '%</span></div></td>';
            bodyHtml += '</tr>';
        });

        bodyHtml += '<tr class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200">';
        bodyHtml += '<td class="px-4 py-3">TOTAL KESELURUHAN</td>';
        if (showUnitCols) {
            units.forEach(u => {
                bodyHtml += '<td class="px-3 py-3 text-center">' + (unitTotals[u] || 0).toLocaleString('id-ID') + '</td>';
            });
        }
        bodyHtml += '<td class="px-3 py-3 text-center text-blue-700">' + sumL.toLocaleString('id-ID') + '</td>';
        bodyHtml += '<td class="px-3 py-3 text-center text-pink-700">' + sumP.toLocaleString('id-ID') + '</td>';
        bodyHtml += '<td class="px-3 py-3 text-center">' + result.totalCount.toLocaleString('id-ID') + '</td>';
        bodyHtml += '<td class="px-4 py-3 text-right">100%</td>';
        bodyHtml += '</tr>';

        tbody.innerHTML = bodyHtml;
    }

    document.querySelectorAll('.age-mode-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            currentAgeMode = btn.dataset.ageMode || 'tahun';
            document.querySelectorAll('.age-mode-btn').forEach(b => {
                const active = b === btn;
                b.classList.toggle('bg-white', active);
                b.classList.toggle('text-primary-700', active);
                b.classList.toggle('shadow-xs', active);
                b.classList.toggle('text-slate-600', !active);
            });
            renderAgeDistribution();
        });
    });

    document.querySelectorAll('.age-unit-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            currentAgeUnit = btn.dataset.ageUnit || 'ALL';
            document.querySelectorAll('.age-unit-btn').forEach(b => {
                const active = b === btn;
                b.classList.toggle('bg-primary-600', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('shadow-xs', active);
                b.classList.toggle('bg-white', !active);
                b.classList.toggle('text-slate-600', !active);
                b.classList.toggle('border', !active);
                b.classList.toggle('border-slate-200', !active);
            });
            renderAgeDistribution();
        });
    });

    if (yearSelectEl) {
        yearSelectEl.addEventListener('change', () => {
            currentYearFilter = yearSelectEl.value || 'ALL';
            renderAgeDistribution();
        });
    }

    renderAgeDistribution();
});
</script>
