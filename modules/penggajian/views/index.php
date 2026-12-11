<?php
/**
 * View Utama Modul Penggajian (Group Keuangan)
 * Tabs:
 * 1. dashboard - Ringkasan Penggajian, Unit, & Grup Terbaru
 * 2. data      - Buat Grup Penggajian, Tarik Data Absen & Jurnal (Guru vs Staff), & Data Gaji
 * 3. referensi - Master Jenis Gaji Default & Pengaturan Komponen Gaji Masing-Masing Pegawai
 *
 * @var string $activeTab
 * @var array  $units
 * @var array  $basisOptions
 * @var array  $dashboardData
 * @var array  $grupList
 * @var ?array $selectedGrup
 * @var int    $selectedGrupId
 * @var array  $dataFilters
 * @var array  $detailList
 * @var array  $jenisList
 * @var array  $refFilters
 * @var array  $refPegawaiList
 * @var array  $defaultPeriode
 */

$bulanNama = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$fmtRp = static fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
?>

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Group Keuangan
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                    Integrasi Absen + Jurnal Guru &amp; Jurnal Support System
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Modul Penggajian</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola grup penggajian, tarik otomatis data absensi &amp; jurnal (Guru vs Support System), serta atur referensi gaji default per Jenis Pegawai / Jabatan maupun per pegawai.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= url('penggajian?tab=dashboard') ?>"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $activeTab === 'dashboard' ? 'bg-primary-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' ?>">
                Dashboard
            </a>
            <a href="<?= url('penggajian?tab=data' . ($selectedGrupId > 0 ? '&grup_id=' . $selectedGrupId : '')) ?>"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $activeTab === 'data' ? 'bg-primary-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' ?>">
                Data Gaji
            </a>
            <a href="<?= url('penggajian?tab=referensi') ?>"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $activeTab === 'referensi' ? 'bg-primary-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' ?>">
                Referensi Gaji
            </a>
            <button type="button" onclick="openBuatGrupModal()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs cursor-pointer">
                <span>+ Buat Grup Gaji</span>
            </button>
        </div>
    </div>

    <?php if ($activeTab === 'dashboard'): ?>
        <!-- ══════════ TAB 1: DASHBOARD PENGGAJIAN ══════════ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pegawai Aktif</span>
                <div class="text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($dashboardData['total_pegawai'] ?? 0) ?></div>
                <p class="text-xs text-slate-500 mt-1">
                    Guru: <strong class="text-sky-700"><?= (int)($dashboardData['total_guru'] ?? 0) ?></strong> &bull;
                    Support System: <strong class="text-violet-700"><?= (int)($dashboardData['total_staff'] ?? 0) ?></strong>
                </p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-emerald-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-emerald-600 uppercase tracking-wider">Total Gaji Grup Terakhir</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1 truncate">
                    <?= $fmtRp($dashboardData['latest_grup']['total_gaji_bersih'] ?? 0) ?>
                </div>
                <p class="text-xs text-slate-500 mt-1 truncate">
                    <?= !empty($dashboardData['latest_grup']) ? e($dashboardData['latest_grup']['nama_grup']) : 'Belum ada grup penggajian' ?>
                </p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-sky-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-sky-600 uppercase tracking-wider">Grup Penggajian</span>
                <div class="text-3xl font-extrabold text-sky-700 mt-1"><?= number_format($dashboardData['total_grup'] ?? 0) ?></div>
                <p class="text-xs text-slate-500 mt-1">Periode payroll tersimpan</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-indigo-200/80 shadow-xs">
                <span class="text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Referensi Komponen</span>
                <div class="text-3xl font-extrabold text-indigo-700 mt-1"><?= number_format($dashboardData['jenis_aktif_count'] ?? 0) ?></div>
                <p class="text-xs text-slate-500 mt-1">
                    <strong><?= (int)($dashboardData['custom_peg_count'] ?? 0) ?></strong> pegawai sudah disetel khusus
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Breakdown Guru vs Support System & Per Unit -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">Ringkasan Grup Terbaru: Guru vs Support System &amp; Unit</h3>
                    <?php if (!empty($dashboardData['latest_grup'])): ?>
                        <a href="<?= url('penggajian?tab=data&grup_id=' . (int)$dashboardData['latest_grup']['id']) ?>"
                           class="text-xs font-bold text-primary-600 hover:underline">Buka Detail &rarr;</a>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200">
                        <div class="text-[11px] font-bold text-sky-700 uppercase">Guru (Jurnal Guru / PIC)</div>
                        <div class="text-lg font-extrabold text-sky-950 mt-1"><?= $fmtRp($dashboardData['by_kategori']['guru']['total'] ?? 0) ?></div>
                        <div class="text-xs text-sky-700 mt-0.5"><?= (int)($dashboardData['by_kategori']['guru']['count'] ?? 0) ?> pegawai</div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-violet-50 border border-violet-200">
                        <div class="text-[11px] font-bold text-violet-700 uppercase">Support System (Jurnal Staff)</div>
                        <div class="text-lg font-extrabold text-violet-950 mt-1"><?= $fmtRp($dashboardData['by_kategori']['staff']['total'] ?? 0) ?></div>
                        <div class="text-xs text-violet-700 mt-0.5"><?= (int)($dashboardData['by_kategori']['staff']['count'] ?? 0) ?> pegawai</div>
                    </div>
                </div>

                <?php if (!empty($dashboardData['by_unit'])): ?>
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <div class="text-[11px] font-bold text-slate-400 uppercase">Distribusi Per Unit</div>
                        <?php foreach ($dashboardData['by_unit'] as $bu): ?>
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                                <span class="font-bold text-slate-800"><?= e($bu['unit']) ?> <span class="text-slate-400 font-normal">(<?= (int)$bu['count'] ?> peg)</span></span>
                                <span class="font-mono font-extrabold text-emerald-700"><?= $fmtRp($bu['total']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-6 text-xs text-slate-400">
                        Belum ada data gaji yang ditarik. Klik <strong>+ Buat Grup Gaji</strong> lalu lakukan <strong>Tarik Data Absen &amp; Jurnal</strong>.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Daftar Grup Penggajian Terbaru -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">Riwayat Grup Penggajian</h3>
                    <a href="<?= url('penggajian?tab=data') ?>" class="text-xs font-bold text-primary-600 hover:underline">Kelola Data Gaji &rarr;</a>
                </div>
                <?php if (empty($dashboardData['recent_grups'])): ?>
                    <div class="py-8 text-center space-y-2">
                        <p class="text-xs text-slate-400">Belum ada grup penggajian dibuat.</p>
                        <button type="button" onclick="openBuatGrupModal()" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                            + Buat Grup Penggajian Pertama
                        </button>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($dashboardData['recent_grups'] as $rg):
                            $st = $rg['status'] ?? 'draft';
                            $stCls = match ($st) {
                                'dibayar' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'final'   => 'bg-sky-50 text-sky-700 border-sky-200',
                                default   => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        ?>
                            <div class="py-3 flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $stCls ?>"><?= strtoupper($st) ?></span>
                                        <span class="font-mono text-[11px] text-slate-500 truncate"><?= e($rg['kode_grup']) ?></span>
                                    </div>
                                    <div class="font-bold text-slate-900 mt-1 truncate"><?= e($rg['nama_grup']) ?></div>
                                    <div class="text-[11px] text-slate-400">
                                        Periode <?= date('d/m/Y', strtotime($rg['periode_awal'])) ?> - <?= date('d/m/Y', strtotime($rg['periode_akhir'])) ?>
                                        &bull; <?= (int)$rg['total_pegawai'] ?> peg
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="font-mono font-extrabold text-emerald-700"><?= $fmtRp($rg['total_gaji_bersih']) ?></div>
                                    <a href="<?= url('penggajian?tab=data&grup_id=' . (int)$rg['id']) ?>" class="inline-block mt-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                                        Buka
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($activeTab === 'data'): ?>
        <!-- ══════════ TAB 2: DATA GAJI (GRUP PENGGAJIAN + TARIK ABSEN & JURNAL) ══════════ -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">1. Grup Penggajian (Periode Payroll)</h2>
                    <p class="text-xs text-slate-500">Buat grup periode penggajian terlebih dahulu, lalu pilih grup untuk menarik data Absen Pegawai, Jurnal Guru (PIC), dan Jurnal Support System.</p>
                </div>
                <button type="button" onclick="openBuatGrupModal()"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    + Buat Grup Penggajian Baru
                </button>
            </div>

            <?php if (empty($grupList)): ?>
                <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-300 text-center space-y-2">
                    <p class="text-sm font-bold text-slate-700">Belum ada grup penggajian.</p>
                    <p class="text-xs text-slate-500">Klik tombol <strong>+ Buat Grup Penggajian Baru</strong> untuk memulai perhitungan gaji periode bulan ini.</p>
                </div>
            <?php else: ?>
                <div class="flex gap-2.5 overflow-x-auto pb-1">
                    <?php foreach ($grupList as $gl):
                        $isSel = ($selectedGrupId === (int)$gl['id']);
                        $st = $gl['status'] ?? 'draft';
                    ?>
                        <a href="<?= url('penggajian?tab=data&grup_id=' . (int)$gl['id']) ?>"
                           class="min-w-[240px] max-w-[280px] shrink-0 p-3.5 rounded-2xl border-2 transition-all <?= $isSel ? 'border-primary-600 bg-primary-50/50 shadow-xs' : 'border-slate-200 bg-white hover:border-slate-300' ?>">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[10px] font-bold text-slate-500 truncate"><?= e($gl['kode_grup']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $st === 'dibayar' ? 'bg-emerald-100 text-emerald-800' : ($st === 'final' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800') ?>">
                                    <?= strtoupper($st) ?>
                                </span>
                            </div>
                            <div class="text-xs font-extrabold text-slate-900 mt-1 truncate"><?= e($gl['nama_grup']) ?></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                <?= date('d/m/y', strtotime($gl['periode_awal'])) ?> - <?= date('d/m/y', strtotime($gl['periode_akhir'])) ?>
                                &bull; <?= (int)$gl['total_pegawai'] ?> peg
                            </div>
                            <div class="text-xs font-mono font-extrabold text-emerald-700 mt-1.5"><?= $fmtRp($gl['total_gaji_bersih']) ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($selectedGrup):
            $selId = (int)$selectedGrup['id'];
            $sumPend = 0.0; $sumPot = 0.0; $sumNet = 0.0;
            $cntGuru = 0; $cntStaff = 0; $totSesiGuru = 0; $totJpGuru = 0; $totSesiStaff = 0;
            foreach ($detailList as $dl) {
                $sumPend += (float)$dl['total_pendapatan'] + max(0, (float)$dl['penyesuaian_lain']);
                $sumPot += (float)$dl['total_potongan'] + abs(min(0, (float)$dl['penyesuaian_lain']));
                $sumNet += (float)$dl['gaji_bersih'];
                if ($dl['kategori_pegawai'] === 'guru') {
                    $cntGuru++;
                    $totSesiGuru += (int)$dl['jurnal_guru_sesi'];
                    $totJpGuru += (int)$dl['jurnal_guru_jp'];
                } else {
                    $cntStaff++;
                    $totSesiStaff += (int)$dl['jurnal_staff_sesi'];
                }
            }
        ?>
            <!-- Toolbar Tarik Data & Aksi Grup Terpilih -->
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold"><?= e($selectedGrup['kode_grup']) ?></span>
                            <h3 class="text-base sm:text-lg font-extrabold text-slate-900"><?= e($selectedGrup['nama_grup']) ?></h3>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Periode Tarik Data: <strong><?= date('d M Y', strtotime($selectedGrup['periode_awal'])) ?> s/d <?= date('d M Y', strtotime($selectedGrup['periode_akhir'])) ?></strong>
                            &bull; Unit: <strong><?= e($selectedGrup['unit_filter'] ?: 'Semua Unit') ?></strong>
                            &bull; Terakhir Tarik Data: <strong><?= !empty($selectedGrup['last_pulled_at']) ? date('d/m/Y H:i', strtotime($selectedGrup['last_pulled_at'])) : 'Belum Pernah' ?></strong>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="<?= url('penggajian/grup/pull') ?>" class="inline">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="grup_id" value="<?= $selId ?>">
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-700 hover:to-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                                ↻ Tarik Data Absen &amp; Jurnal (Guru/Support System)
                            </button>
                        </form>
                        <form method="POST" action="<?= url('penggajian/grup/recalculate') ?>" class="inline">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="grup_id" value="<?= $selId ?>">
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold cursor-pointer">
                                Hitung Ulang Referensi
                            </button>
                        </form>
                        <a href="<?= url('penggajian/grup/cetak/' . $selId . '?' . http_build_query($dataFilters)) ?>" target="_blank"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                            Cetak Rekap
                        </a>
                        <a href="<?= url('penggajian/export?' . http_build_query(['grup_id' => $selId] + $dataFilters)) ?>" data-no-pjax
                           class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                            Export Excel
                        </a>
                        <form method="POST" action="<?= url('penggajian/grup/status') ?>" class="inline-flex items-center gap-1">
                            <?= CSRF::field() ?>
                            <input type="hidden" name="grup_id" value="<?= $selId ?>">
                            <select name="status" onchange="this.form.submit()" class="px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700">
                                <option value="draft" <?= $selectedGrup['status'] === 'draft' ? 'selected' : '' ?>>Status: Draft</option>
                                <option value="final" <?= $selectedGrup['status'] === 'final' ? 'selected' : '' ?>>Status: Final</option>
                                <option value="dibayar" <?= $selectedGrup['status'] === 'dibayar' ? 'selected' : '' ?>>Status: Dibayar</option>
                            </select>
                        </form>
                        <?php if (($selectedGrup['status'] ?? 'draft') === 'draft'): ?>
                            <form method="POST" action="<?= url('penggajian/grup/delete') ?>" onsubmit="return confirm('Hapus seluruh grup penggajian ini beserta datanya?')" class="inline">
                                <?= CSRF::field() ?>
                                <input type="hidden" name="grup_id" value="<?= $selId ?>">
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="px-3 py-2 rounded-xl bg-slate-100 text-slate-500 border border-slate-200 text-xs font-bold" title="Grup yang sudah Final/Dibayar tidak dapat dihapus">
                                🔒 Terkunci (<?= e(ucfirst($selectedGrup['status'])) ?>)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Summary Strip -->
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500 font-semibold">Pegawai di Grup</div>
                        <div class="text-base font-extrabold text-slate-900 mt-0.5"><?= count($detailList) ?> <span class="text-[11px] font-normal text-slate-500">(<?= $cntGuru ?> Guru, <?= $cntStaff ?> Support)</span></div>
                    </div>
                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200">
                        <div class="text-sky-700 font-semibold">Jurnal Guru (PIC)</div>
                        <div class="text-base font-extrabold text-sky-900 mt-0.5"><?= number_format($totSesiGuru) ?> PIC <span class="text-[11px] font-normal">(<?= number_format($totJpGuru) ?> JP)</span></div>
                    </div>
                    <div class="p-3 rounded-xl bg-violet-50 border border-violet-200">
                        <div class="text-violet-700 font-semibold">Jurnal Support System</div>
                        <div class="text-base font-extrabold text-violet-900 mt-0.5"><?= number_format($totSesiStaff) ?> Sesi</div>
                    </div>
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200">
                        <div class="text-rose-700 font-semibold">Total Potongan</div>
                        <div class="text-base font-mono font-extrabold text-rose-800 mt-0.5"><?= $fmtRp($sumPot) ?></div>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                        <div class="text-emerald-700 font-semibold">Total Gaji Bersih</div>
                        <div class="text-base font-mono font-extrabold text-emerald-800 mt-0.5"><?= $fmtRp($sumNet) ?></div>
                    </div>
                </div>

                <!-- Filter Bar -->
                <form method="GET" action="<?= url('penggajian') ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-1">
                    <input type="hidden" name="tab" value="data">
                    <input type="hidden" name="grup_id" value="<?= $selId ?>">
                    <input type="text" name="search" value="<?= e($dataFilters['search']) ?>" placeholder="Cari nama pegawai / NIY / jabatan..."
                           class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium outline-none focus:bg-white focus:border-primary-500">
                    <select name="kategori" class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold outline-none">
                        <option value="">Semua Jenis (Guru &amp; Support System)</option>
                        <option value="guru" <?= $dataFilters['kategori'] === 'guru' ? 'selected' : '' ?>>Khusus Guru (Jurnal Guru)</option>
                        <option value="staff" <?= $dataFilters['kategori'] === 'staff' ? 'selected' : '' ?>>Khusus Support System (Jurnal Staff)</option>
                    </select>
                    <select name="unit_nama" class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium outline-none">
                        <option value="">Semua Unit</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>" <?= strcasecmp($dataFilters['unit_nama'], $u) === 0 ? 'selected' : '' ?>><?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                        Filter Data Gaji
                    </button>
                </form>

                <!-- Tabel Data Gaji -->
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                <th class="py-3 px-3 text-center w-10">No</th>
                                <th class="py-3 px-3">Pegawai &amp; Unit</th>
                                <th class="py-3 px-3 text-center">Jenis Pegawai</th>
                                <th class="py-3 px-3">Rekap Absen</th>
                                <th class="py-3 px-3">Tunjangan Kinerja (Guru PIC vs Support System)</th>
                                <th class="py-3 px-3 text-right">Pendapatan</th>
                                <th class="py-3 px-3 text-right">Potongan</th>
                                <th class="py-3 px-3 text-right">Gaji Bersih</th>
                                <th class="py-3 px-3 text-center">Bayar</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($detailList)): ?>
                                <tr>
                                    <td colspan="10" class="py-10 text-center text-slate-400">
                                        Belum ada data pegawai di grup ini. Klik tombol <strong>↻ Tarik Data Absen &amp; Jurnal (Guru/Support System)</strong> di atas!
                                    </td>
                                </tr>
                            <?php else: foreach ($detailList as $idx => $d):
                                $isGuru = ($d['kategori_pegawai'] === 'guru');
                                $pendEff = (float)$d['total_pendapatan'] + max(0, (float)$d['penyesuaian_lain']);
                                $potEff = (float)$d['total_potongan'] + abs(min(0, (float)$d['penyesuaian_lain']));
                            ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-3 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                    <td class="py-3 px-3">
                                        <div class="font-extrabold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                            <span><?= e($d['nama_pegawai']) ?></span>
                                            <?php if (!empty($d['has_mid_change'])): ?>
                                                <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300" title="Terjadi perubahan jabatan di tengah periode (dihitung prorata dari Penugasan Pegawai)">
                                                    🔄 Prorata Jabatan
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[11px] text-slate-500">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 font-semibold text-slate-700"><?= e($d['unit_tugas'] ?: '-') ?></span>
                                            &bull; <?= e($d['jabatan'] ?: '-') ?>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <?php if ($isGuru): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200">GURU</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-violet-100 text-violet-800 border border-violet-200">SUPPORT SYSTEM</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <div class="font-bold text-slate-800">Hadir: <?= (int)$d['hadir'] ?> / <?= (int)$d['hari_kerja'] ?> HK</div>
                                        <div class="text-[10px] text-slate-500">
                                            Telat: <strong class="text-amber-700"><?= (int)$d['terlambat'] ?></strong> &bull;
                                            I/S/C: <strong><?= (int)$d['izin'] + (int)$d['sakit'] + (int)$d['cuti'] ?></strong> &bull;
                                            Alpa: <strong class="text-rose-700"><?= (int)$d['alpa'] ?></strong>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <?php if ($isGuru): ?>
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 font-bold">
                                                <span>Jurnal Guru:</span>
                                                <span><?= (int)$d['jurnal_guru_sesi'] ?> PIC</span>
                                                <span class="text-[10px] font-normal text-sky-700">(<?= (int)($d['jurnal_guru_pic'] ?? 0) ?> Kls &bull; <?= (int)$d['jurnal_guru_jp'] ?> JP)</span>
                                            </div>
                                        <?php else: ?>
                                            <?php $jsPctFmt = rtrim(rtrim(number_format((float)($d['jurnal_staff_persen'] ?? 0), 1, ',', '.'), '0'), ','); ?>
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-violet-50 border border-violet-200 text-violet-900 font-bold">
                                                <span>Jurnal Support:</span>
                                                <span><?= $jsPctFmt ?>%</span>
                                                <span class="text-[10px] font-normal text-violet-700">(<?= (int)$d['jurnal_staff_sesi'] ?> Sesi &bull; <?= (int)$d['jurnal_staff_selesai'] ?> sls)</span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono font-semibold text-slate-700 whitespace-nowrap"><?= $fmtRp($pendEff) ?></td>
                                    <td class="py-3 px-3 text-right font-mono font-semibold text-rose-700 whitespace-nowrap"><?= $fmtRp($potEff) ?></td>
                                    <td class="py-3 px-3 text-right font-mono font-extrabold text-emerald-700 whitespace-nowrap"><?= $fmtRp($d['gaji_bersih']) ?></td>
                                    <td class="py-3 px-3 text-center">
                                        <form method="POST" action="<?= url('penggajian/detail/toggle-pay') ?>" class="inline">
                                            <?= CSRF::field() ?>
                                            <input type="hidden" name="detail_id" value="<?= (int)$d['id'] ?>">
                                            <input type="hidden" name="grup_id" value="<?= $selId ?>">
                                            <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold border cursor-pointer <?= $d['status_bayar'] === 'sudah' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-amber-50' ?>">
                                                <?= $d['status_bayar'] === 'sudah' ? '✓ Dibayar' : 'Belum' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                        <button type="button" onclick='openDetailGajiModal(<?= json_encode($d, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold cursor-pointer">
                                            Rincian
                                        </button>
                                        <a href="<?= url('penggajian/slip/' . (int)$d['id']) ?>" target="_blank"
                                           class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">
                                            Slip
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    <?php elseif ($activeTab === 'referensi'): ?>
        <!-- ══════════ TAB 3: REFERENSI GAJI (DEFAULT & PER PEGAWAI) ══════════ -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Kiri: Master Jenis Gaji & Default -->
            <div class="xl:col-span-5 space-y-4">
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">1. Master Jenis Gaji Default</h2>
                            <p class="text-xs text-slate-500">Atur komponen pendapatan &amp; potongan beserta tarif default dan basis hitungnya.</p>
                        </div>
                        <button type="button" onclick="resetJenisGajiForm()" class="text-xs font-bold text-primary-600 hover:underline cursor-pointer">+ Baru</button>
                    </div>

                    <form method="POST" action="<?= url('penggajian/referensi/jenis/store') ?>" id="formJenisGaji" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
                        <?= CSRF::field() ?>
                        <input type="hidden" name="id" id="jg_id" value="">

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Kode *</label>
                                <input type="text" name="kode" id="jg_kode" required placeholder="GAPOK"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-mono uppercase font-bold outline-none focus:border-primary-500">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Kategori *</label>
                                <select name="kategori" id="jg_kategori" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold outline-none">
                                    <option value="pendapatan">Pendapatan / Tunjangan (+)</option>
                                    <option value="potongan">Potongan (-)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama Jenis Gaji *</label>
                            <input type="text" name="nama" id="jg_nama" required placeholder="Misal: Gaji Pokok / Honor Mengajar"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold outline-none focus:border-primary-500">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Basis Hitung</label>
                                <select name="basis_hitung" id="jg_basis" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-medium outline-none">
                                    <?php foreach ($basisOptions as $bk => $bl): ?>
                                        <option value="<?= e($bk) ?>"><?= e($bl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Nominal Default (Rp)</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 pointer-events-none">Rp</span>
                                    <input type="text" inputmode="numeric" autocomplete="off" name="nominal_default" id="jg_nominal" value="0" placeholder="0"
                                           class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white font-mono font-bold text-right outline-none focus:border-primary-500 rp-input">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 items-center">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Berlaku Default Untuk</label>
                                <select name="target_kategori" id="jg_target" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold outline-none">
                                    <option value="semua">Semua Pegawai (Guru &amp; Support System)</option>
                                    <option value="guru">Khusus Guru</option>
                                    <option value="staff">Khusus Support System</option>
                                </select>
                            </div>
                            <div class="space-y-1 pt-4">
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="is_default_aktif" id="jg_def_aktif" value="1" checked class="w-4 h-4 rounded text-emerald-600">
                                    <span>Aktif Default</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 cursor-pointer ml-3">
                                    <input type="checkbox" name="is_active" id="jg_active" value="1" checked class="w-4 h-4 rounded text-primary-600">
                                    <span>Tersedia</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" onclick="resetJenisGajiForm()" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 font-bold cursor-pointer">Reset</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Jenis Gaji</button>
                        </div>
                    </form>

                    <!-- List Jenis Gaji -->
                    <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto">
                        <?php foreach ($jenisList as $jl):
                            $isPot = ($jl['kategori'] === 'potongan');
                        ?>
                            <div class="py-2.5 flex items-start justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded font-mono font-bold text-[10px] <?= $isPot ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                                            <?= e($jl['kode']) ?>
                                        </span>
                                        <span class="font-extrabold text-slate-900"><?= e($jl['nama']) ?></span>
                                        <?php if ((int)$jl['is_default_aktif'] === 1): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold">Default</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        <?= e($basisOptions[$jl['basis_hitung']] ?? $jl['basis_hitung']) ?>
                                        &bull; Jenis: <strong><?= $jl['target_kategori'] === 'guru' ? 'GURU' : ($jl['target_kategori'] === 'staff' ? 'SUPPORT SYSTEM' : 'SEMUA') ?></strong>
                                    </div>
                                    <div class="font-mono font-bold <?= $isPot ? 'text-rose-700' : 'text-emerald-700' ?> mt-0.5">
                                        Default: <?= $fmtRp($jl['nominal_default']) ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button" onclick='editJenisGaji(<?= json_encode($jl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Edit</button>
                                    <form method="POST" action="<?= url('penggajian/referensi/jenis/delete') ?>" onsubmit="return confirm('Hapus jenis komponen gaji ini?')" class="inline">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$jl['id'] ?>">
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 2. Pengaturan Gaji per Jabatan (Referensi Pegawai — Multi-Jabatan Otomatis) -->
                <?php
                $aturanGroupedByJabatan = [];
                $aturanByKeyJs = [];
                foreach ($defaultAturanList as $at) {
                    $jpVal = trim((string)($at['jenis_pegawai'] ?? 'semua')) ?: 'semua';
                    $jabVal = trim((string)($at['jabatan'] ?? ''));
                    $gKey = strtolower($jpVal) . '||' . strtolower($jabVal);
                    if (!isset($aturanGroupedByJabatan[$gKey])) {
                        $aturanGroupedByJabatan[$gKey] = [
                            'jenis_pegawai' => $jpVal,
                            'jabatan'       => $jabVal,
                            'items'         => [],
                            'total_tetap'   => 0.0,
                        ];
                    }
                    $aturanGroupedByJabatan[$gKey]['items'][] = $at;
                    if ((int)$at['is_active'] === 1 && ($at['basis_hitung'] ?? 'tetap') === 'tetap') {
                        $nomAt = (float)$at['nominal'];
                        $aturanGroupedByJabatan[$gKey]['total_tetap'] += ($at['jenis_kategori'] === 'potongan' ? -$nomAt : $nomAt);
                    }
                    $aturanByKeyJs[$gKey][(int)$at['jenis_gaji_id']] = [
                        'nominal'   => (float)$at['nominal'],
                        'is_active' => (int)$at['is_active'] === 1,
                    ];
                }
                $activeJenisForJabatan = array_values(array_filter($jenisList, static fn($jl) => (int)($jl['is_active'] ?? 1) === 1));
                ?>
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">2. Pengaturan Gaji per Jabatan (Referensi Pegawai)</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Atur Gaji Pokok, Tunjangan, dll. per jabatan (misal: <strong>Wali Kelas</strong>, <strong>Pendamping</strong>, <strong>Koordinator</strong>). Jika guru/pegawai memiliki beberapa jabatan melekat di Penugasan Pegawai, seluruh gaji jabatan tersebut otomatis digabungkan.</p>
                        </div>
                        <button type="button" onclick="resetAturanDefaultForm()" class="text-xs font-bold text-primary-600 hover:underline cursor-pointer shrink-0">+ Reset</button>
                    </div>

                    <div class="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                        <strong>⚡ Akumulasi Multi-Jabatan Aktif:</strong> Pilih jabatan dari <em>Referensi Pegawai</em> lalu isi komponen gajinya (mis. Gapok 1.500.000, Tunjangan 1.400.000). Semua jabatan aktif yang melekat pada pegawai otomatis masuk ke rincian &amp; slip gaji.
                    </div>

                    <form method="POST" action="<?= url('penggajian/referensi/aturan/batch-store') ?>" id="formAturanDefault" class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-200/80 space-y-3 text-xs">
                        <?= CSRF::field() ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jabatan (Referensi Pegawai) *</label>
                                <select name="jabatan" id="ad_jabatan" onchange="loadBatchAturanForSelection()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold outline-none focus:border-indigo-500">
                                    <option value="">Semua Jabatan (Aturan Umum)</option>
                                    <?php if (!empty($jabatanOptionsGrouped['guru'])): ?>
                                        <optgroup label="Jabatan Guru">
                                            <?php foreach ($jabatanOptionsGrouped['guru'] as $jbo): ?>
                                                <option value="<?= e($jbo) ?>" data-kategori="guru"><?= e($jbo) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                    <?php if (!empty($jabatanOptionsGrouped['support_system'])): ?>
                                        <optgroup label="Jabatan Support System">
                                            <?php foreach ($jabatanOptionsGrouped['support_system'] as $jbo): ?>
                                                <option value="<?= e($jbo) ?>" data-kategori="support_system"><?= e($jbo) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                                <p id="ad_jabatan_hint" class="text-[10.5px] text-slate-500 mt-1">Daftar jabatan otomatis dari Referensi Pegawai.</p>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Berlaku untuk Jenis Pegawai</label>
                                <select name="jenis_pegawai" id="ad_jenis_pegawai" onchange="syncAturanJabatanOptions(); loadBatchAturanForSelection();" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold outline-none focus:border-indigo-500">
                                    <option value="semua">Semua Jenis Pegawai (Disarankan)</option>
                                    <?php foreach (($jenisPegawaiOptions ?? ['Guru', 'Support System']) as $jpo): ?>
                                        <option value="<?= e($jpo) ?>"><?= e($jpo) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Daftar Komponen Gaji per Jabatan (Input Sekaligus) -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="font-bold text-slate-700">Komponen &amp; Nominal Gaji untuk Jabatan Ini</label>
                                <span class="text-[10px] text-slate-500">Centang / isi nominal yang berlaku</span>
                            </div>
                            <div class="max-h-64 overflow-y-auto space-y-1.5 pr-1">
                                <?php foreach ($activeJenisForJabatan as $jlOpt):
                                    $jidOpt = (int)$jlOpt['id'];
                                    $isPotOpt = ($jlOpt['kategori'] === 'potongan');
                                ?>
                                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white border border-slate-200/90">
                                        <label class="inline-flex items-center gap-2 min-w-0 flex-1 cursor-pointer">
                                            <input type="checkbox"
                                                   name="komponen[<?= $jidOpt ?>][is_active]"
                                                   id="adj_chk_<?= $jidOpt ?>"
                                                   value="1"
                                                   class="w-4 h-4 rounded text-indigo-600 adj-chk shrink-0">
                                            <span class="truncate font-bold text-slate-800"><?= e($jlOpt['nama']) ?></span>
                                            <span class="px-1.5 py-0.2 rounded font-mono text-[9.5px] shrink-0 <?= $isPotOpt ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                                <?= e($jlOpt['kode']) ?>
                                            </span>
                                        </label>
                                        <div class="relative w-36 shrink-0">
                                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400 pointer-events-none">Rp</span>
                                            <input type="text"
                                                   inputmode="numeric"
                                                   autocomplete="off"
                                                   name="komponen[<?= $jidOpt ?>][nominal]"
                                                   id="adj_nom_<?= $jidOpt ?>"
                                                   value="0"
                                                   oninput="formatRupiahEl(this); onBatchNominalInput(<?= $jidOpt ?>, this.value)"
                                                   placeholder="0"
                                                   class="w-full pl-7 pr-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white font-mono font-bold text-right text-xs outline-none focus:border-indigo-500 adj-nom rp-input">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span id="ad_batch_summary" class="text-[11px] font-bold text-indigo-700">Total Tetap Jabatan: Rp 0</span>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs cursor-pointer">Simpan Tarif Jabatan</button>
                        </div>
                    </form>

                    <?php if (empty($aturanGroupedByJabatan)): ?>
                        <p class="text-xs text-slate-400 text-center py-3">Belum ada tarif gaji per jabatan. Pilih jabatan di atas (mis. Wali Kelas, Pendamping, Koordinator) lalu isi Gapok &amp; Tunjangannya.</p>
                    <?php else: ?>
                        <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                            <?php foreach ($aturanGroupedByJabatan as $grpAt): ?>
                                <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 hover:border-indigo-300 transition-colors text-xs space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-extrabold text-slate-900 text-xs">
                                                    🏷️ <?= e($grpAt['jabatan'] !== '' ? $grpAt['jabatan'] : 'Semua Jabatan (Umum)') ?>
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-800 border border-sky-200 font-bold text-[10px]">
                                                    <?= e($grpAt['jenis_pegawai'] === 'semua' ? 'Semua Jenis' : $grpAt['jenis_pegawai']) ?>
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-emerald-700 font-mono font-extrabold mt-0.5">
                                                Total Tetap: <?= $fmtRp($grpAt['total_tetap']) ?>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button type="button"
                                                    onclick='editJabatanBatch(<?= json_encode($grpAt["jenis_pegawai"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= json_encode($grpAt["jabatan"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                                    class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-slate-200 text-indigo-700 font-bold cursor-pointer">Edit</button>
                                            <form method="POST" action="<?= url('penggajian/referensi/aturan/delete-jabatan') ?>" onsubmit="return confirm('Hapus seluruh tarif gaji untuk jabatan <?= e($grpAt['jabatan'] ?: 'Semua Jabatan') ?>?')" class="inline">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="jenis_pegawai" value="<?= e($grpAt['jenis_pegawai']) ?>">
                                                <input type="hidden" name="jabatan" value="<?= e($grpAt['jabatan']) ?>">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-200/70">
                                        <?php foreach ($grpAt['items'] as $at):
                                            $isPotAt = ($at['jenis_kategori'] === 'potongan');
                                            $isActAt = ((int)$at['is_active'] === 1);
                                        ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10.5px] font-semibold border <?= !$isActAt ? 'bg-slate-100 text-slate-400 border-slate-200 line-through' : ($isPotAt ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-white text-slate-700 border-slate-200') ?>">
                                                <span><?= e($at['jenis_nama']) ?>:</span>
                                                <strong class="font-mono <?= $isPotAt ? 'text-rose-700' : 'text-emerald-700' ?>"><?= $fmtRp($at['nominal']) ?></strong>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kanan: Input Referensi Gaji Masing-Masing Pegawai -->
            <div class="xl:col-span-7 space-y-4">
                <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">3. Referensi Gaji Masing-Masing Pegawai</h2>
                            <p class="text-xs text-slate-500">Sesuaikan nominal komponen gaji (Gaji Pokok, Tunjangan Jabatan, BPJS TK, BPJS Kesehatan, dll.) tiap Guru/Support System.</p>
                        </div>
                        <button type="button" onclick="document.getElementById('modalBulkDefault').classList.remove('hidden'); document.getElementById('modalBulkDefault').classList.add('flex');"
                                class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold cursor-pointer">
                            Terapkan Default Massal
                        </button>
                    </div>

                    <form method="GET" action="<?= url('penggajian') ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 text-xs">
                        <input type="hidden" name="tab" value="referensi">
                        <input type="text" name="ref_search" value="<?= e($refFilters['search']) ?>" placeholder="Cari nama / NIY / jabatan..."
                               class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 outline-none focus:bg-white focus:border-primary-500">
                        <select name="ref_unit" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-medium outline-none">
                            <option value="">Semua Unit</option>
                            <?php foreach ($units as $u): ?>
                                <option value="<?= e($u) ?>" <?= strcasecmp($refFilters['unit_nama'], $u) === 0 ? 'selected' : '' ?>><?= e($u) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="ref_kategori" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 font-bold outline-none">
                            <option value="semua" <?= $refFilters['kategori'] === 'semua' ? 'selected' : '' ?>>Guru &amp; Support System</option>
                            <option value="guru" <?= $refFilters['kategori'] === 'guru' ? 'selected' : '' ?>>Khusus Guru</option>
                            <option value="staff" <?= $refFilters['kategori'] === 'staff' ? 'selected' : '' ?>>Khusus Support System</option>
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Filter</button>
                    </form>

                    <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                    <th class="py-3 px-3">Nama Pegawai</th>
                                    <th class="py-3 px-3">Unit / Kat</th>
                                    <th class="py-3 px-3 text-center">Setting</th>
                                    <th class="py-3 px-3 text-right">Estimasi Gaji Tetap</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (empty($refPegawaiList)): ?>
                                    <tr><td colspan="5" class="py-8 text-center text-slate-400">Tidak ada data pegawai sesuai filter.</td></tr>
                                <?php else: foreach ($refPegawaiList as $rp): ?>
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="py-2.5 px-3">
                                            <div class="font-extrabold text-slate-900"><?= e($rp['nama']) ?></div>
                                            <div class="text-[11px] text-slate-400">NIY: <?= e($rp['niy']) ?></div>
                                            <?php $rpJabs = !empty($rp['jabatan_list']) ? $rp['jabatan_list'] : [$rp['jabatan']]; ?>
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($rpJabs as $rjb): ?>
                                                    <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-800 border border-indigo-200/80 text-[10px] font-bold">
                                                        🏷️ <?= e($rjb) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 font-bold text-slate-700"><?= e($rp['unit_tugas']) ?></span>
                                            <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold <?= $rp['kategori'] === 'guru' ? 'bg-sky-100 text-sky-800' : 'bg-violet-100 text-violet-800' ?>">
                                                <?= e(strtoupper($rp['jenis_pegawai'] ?? ($rp['kategori'] === 'guru' ? 'Guru' : 'Support System'))) ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <?php if ($rp['has_custom']): ?>
                                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                                    Custom (<?= (int)$rp['active_count'] ?>)
                                                </span>
                                            <?php elseif (!empty($rp['has_rule_match'])): ?>
                                                <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">
                                                    Default Jabatan (<?= (int)$rp['active_count'] ?>)
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">
                                                    Default (<?= (int)$rp['active_count'] ?>)
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono font-extrabold text-emerald-700 whitespace-nowrap">
                                            <?= $fmtRp($rp['estimasi_tetap_bersih']) ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <button type="button" onclick="openPegawaiKomponenModal(<?= (int)$rp['pegawai_id'] ?>)"
                                                    class="px-3 py-1.5 rounded-xl bg-primary-50 hover:bg-primary-600 text-primary-700 hover:text-white border border-primary-200 font-bold cursor-pointer transition-colors">
                                                Atur Gaji
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal 1: Buat Grup Penggajian -->
<div id="modalBuatGrup" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-lg font-extrabold text-slate-900">Buat Grup Penggajian</h3>
            <button type="button" onclick="closeBuatGrupModal()" class="p-2 rounded-full text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('penggajian/grup/store') ?>" class="space-y-4 mt-4 text-sm">
            <?= CSRF::field() ?>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Grup Penggajian</label>
                <input type="text" name="nama_grup" id="bg_nama" placeholder="Kosongkan untuk otomatis (misal: Penggajian Desember 2026)"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-sm font-semibold outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bulan *</label>
                    <select name="bulan" id="bg_bulan" onchange="syncBuatGrupPeriode()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php foreach ($bulanNama as $bm => $bn): ?>
                            <option value="<?= $bm ?>" <?= (int)$defaultPeriode['bulan'] === $bm ? 'selected' : '' ?>><?= e($bn) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun *</label>
                    <input type="number" name="tahun" id="bg_tahun" value="<?= (int)$defaultPeriode['tahun'] ?>" min="2020" max="2100" onchange="syncBuatGrupPeriode()"
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Periode Tarik Absen/Jurnal Awal</label>
                    <input type="date" name="periode_awal" id="bg_awal" value="<?= e($defaultPeriode['awal']) ?>" required
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Periode Tarik Absen/Jurnal Akhir</label>
                    <input type="date" name="periode_akhir" id="bg_akhir" value="<?= e($defaultPeriode['akhir']) ?>" required
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Filter Unit (Opsional)</label>
                    <select name="unit_filter" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <option value="">Semua Unit</option>
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>"><?= e($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pegawai</label>
                    <select name="kategori_filter" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                        <option value="semua">Semua (Guru &amp; Support System)</option>
                        <option value="guru">Khusus Guru</option>
                        <option value="staff">Khusus Support System</option>
                    </select>
                </div>
            </div>
            <label class="flex items-center gap-2 p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs font-bold text-sky-900 cursor-pointer">
                <input type="checkbox" name="auto_pull" value="1" checked class="w-4 h-4 rounded text-sky-600">
                <span>Langsung tarik data Absen Pegawai + Jurnal Guru &amp; Jurnal Support System setelah grup dibuat</span>
            </label>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeBuatGrupModal()" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">Simpan Grup</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Edit Rincian Gaji Pegawai dalam Grup -->
<div id="modalDetailGaji" class="fixed inset-0 z-50 hidden items-start justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-3xl w-full p-6 shadow-2xl border border-slate-100 my-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 id="mdg_title" class="text-lg font-extrabold text-slate-900">Rincian Gaji Pegawai</h3>
                <p id="mdg_sub" class="text-xs text-slate-500"></p>
            </div>
            <button type="button" onclick="closeDetailGajiModal()" class="p-2 rounded-full text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('penggajian/detail/store') ?>" class="space-y-4 mt-4 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="detail_id" id="mdg_detail_id" value="">
            <input type="hidden" name="grup_id" id="mdg_grup_id" value="">

            <div id="mdg_stats_bar" class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200"></div>

            <div id="mdg_riwayat_jabatan" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 space-y-1.5"></div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-slate-800">Komponen Pendapatan &amp; Potongan</span>
                    <button type="button" onclick="addDetailItemRow()" class="px-2.5 py-1 rounded-lg bg-primary-50 text-primary-700 font-bold cursor-pointer">+ Tambah Baris</button>
                </div>
                <div id="mdg_items_wrap" class="space-y-2 max-h-72 overflow-y-auto pr-1"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Penyesuaian Lain (+/- Rp)</label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 pointer-events-none">Rp</span>
                        <input type="text" inputmode="text" autocomplete="off" name="penyesuaian_lain" id="mdg_penyesuaian" value="0" data-allow-negative="1"
                               oninput="formatRupiahEl(this); recalcModalDetailTotal()"
                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 font-mono font-bold text-right rp-input">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Pembayaran</label>
                    <select name="status_bayar" id="mdg_status" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold">
                        <option value="belum">Belum Dibayar</option>
                        <option value="sudah">Sudah Dibayar</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Estimasi Gaji Bersih</label>
                    <div id="mdg_net_preview" class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 font-mono font-extrabold text-emerald-800 text-sm">Rp 0</div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan</label>
                <input type="text" name="catatan" id="mdg_catatan" placeholder="Catatan tambahan (opsional)"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeDetailGajiModal()" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Atur Referensi Gaji Masing-Masing Pegawai -->
<div id="modalPegawaiKomponen" class="fixed inset-0 z-50 hidden items-start justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-100 my-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 id="mpk_title" class="text-lg font-extrabold text-slate-900">Atur Referensi Gaji Pegawai</h3>
                <p id="mpk_sub" class="text-xs text-slate-500"></p>
            </div>
            <button type="button" onclick="closePegawaiKomponenModal()" class="p-2 rounded-full text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('penggajian/referensi/pegawai/store') ?>" class="space-y-4 mt-4 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="pegawai_id" id="mpk_pegawai_id" value="">
            <input type="hidden" name="ref_unit" value="<?= e($refFilters['unit_nama']) ?>">
            <input type="hidden" name="ref_kategori" value="<?= e($refFilters['kategori']) ?>">
            <input type="hidden" name="ref_search" value="<?= e($refFilters['search']) ?>">

            <div id="mpk_jabatan_badges" class="hidden flex-wrap items-center gap-1.5 p-2.5 rounded-xl bg-indigo-50 border border-indigo-200/80"></div>

            <div id="mpk_body" class="space-y-2 max-h-[420px] overflow-y-auto pr-1"></div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <button type="button" id="mpk_btn_reset_jabatan" onclick="resetPegawaiToJabatanRules()"
                        class="hidden px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer">
                    ↺ Ikuti Tarif Jabatan Otomatis
                </button>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" onclick="closePegawaiKomponenModal()" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Referensi Pegawai</button>
                </div>
            </div>
        </form>
        <form method="POST" action="<?= url('penggajian/referensi/pegawai/reset') ?>" id="formResetPegawaiKomponen" class="hidden">
            <?= CSRF::field() ?>
            <input type="hidden" name="pegawai_id" id="mpk_reset_pegawai_id" value="">
            <input type="hidden" name="ref_unit" value="<?= e($refFilters['unit_nama']) ?>">
            <input type="hidden" name="ref_kategori" value="<?= e($refFilters['kategori']) ?>">
            <input type="hidden" name="ref_search" value="<?= e($refFilters['search']) ?>">
        </form>
    </div>
</div>

<!-- Modal 4: Terapkan Default Massal -->
<div id="modalBulkDefault" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-base font-extrabold text-slate-900">Terapkan Referensi Default Massal</h3>
            <button type="button" onclick="document.getElementById('modalBulkDefault').classList.add('hidden'); document.getElementById('modalBulkDefault').classList.remove('flex');" class="p-2 rounded-full text-slate-400 hover:bg-slate-100 cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('penggajian/referensi/apply-default') ?>" class="space-y-3 mt-4 text-xs">
            <?= CSRF::field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Unit Target</label>
                <select name="unit_filter" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
                    <option value="">Semua Unit</option>
                    <?php foreach ($units as $u): ?>
                        <option value="<?= e($u) ?>"><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Jenis Pegawai Target</label>
                <select name="kategori_filter" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
                    <option value="semua">Semua Pegawai (Guru &amp; Support System)</option>
                    <option value="guru">Khusus Guru</option>
                    <option value="staff">Khusus Support System</option>
                </select>
            </div>
            <label class="flex items-start gap-2 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-semibold cursor-pointer">
                <input type="checkbox" name="overwrite" value="1" class="w-4 h-4 mt-0.5 rounded text-amber-600">
                <span>Timpa juga pegawai yang sudah memiliki nominal custom (jika tidak dicentang, hanya mengisi pegawai yang belum disetel).</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalBulkDefault').classList.add('hidden'); document.getElementById('modalBulkDefault').classList.remove('flex');" class="px-4 py-2 rounded-xl border border-slate-300 font-bold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Terapkan Sekarang</button>
            </div>
        </form>
    </div>
</div>

<script>
var PENGGAJIAN_BASIS_MAP = <?= json_encode($basisOptions, JSON_UNESCAPED_UNICODE) ?>;

function fmtRpJS(num) {
    const n = Math.round(Number(num) || 0);
    return (n < 0 ? '-Rp ' : 'Rp ') + Math.abs(n).toLocaleString('id-ID');
}

function parseRpInputJS(val, allowNeg = false) {
    if (typeof val === 'number') return Number.isFinite(val) ? Math.round(val) : 0;
    let s = String(val ?? '').trim();
    if (!s) return 0;
    const isNeg = allowNeg && s.startsWith('-');
    const digits = s.replace(/[^\d]/g, '');
    if (!digits) return 0;
    const n = parseInt(digits, 10) || 0;
    return isNeg ? -n : n;
}

function fmtRpInputJS(val, allowNeg = false) {
    if (typeof val === 'number') {
        const n = Number.isFinite(val) ? Math.round(val) : 0;
        if (!allowNeg && n < 0) return '0';
        return (n < 0 ? '-' : '') + Math.abs(n).toLocaleString('id-ID');
    }
    const raw = String(val ?? '').trim();
    if (raw === '') return '';
    const isNeg = allowNeg && raw.startsWith('-');
    const digits = raw.replace(/[^\d]/g, '');
    if (digits === '') return isNeg ? '-' : '';
    const n = parseInt(digits, 10) || 0;
    return (isNeg && n > 0 ? '-' : (isNeg && digits === '0' ? '-' : '')) + n.toLocaleString('id-ID');
}

function formatRupiahEl(el) {
    if (!el) return;
    const allowNeg = el.dataset.allowNegative === '1';
    const raw = String(el.value ?? '');
    const caret = typeof el.selectionStart === 'number' ? el.selectionStart : raw.length;
    const digitsAfterCaret = raw.slice(caret).replace(/[^\d]/g, '').length;
    const formatted = fmtRpInputJS(raw, allowNeg);
    if (el.value !== formatted) {
        el.value = formatted;
        if (document.activeElement === el && typeof el.setSelectionRange === 'function') {
            let newPos = formatted.length;
            if (digitsAfterCaret > 0) {
                let count = 0;
                for (let i = formatted.length - 1; i >= 0; i--) {
                    if (/\d/.test(formatted[i])) {
                        count++;
                        if (count === digitsAfterCaret) {
                            newPos = i;
                            break;
                        }
                    }
                }
            }
            try { el.setSelectionRange(newPos, newPos); } catch (e) {}
        }
    }
}

if (!window.__penggajianRpDelegated) {
    window.__penggajianRpDelegated = true;
    document.addEventListener('input', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('rp-input')) {
            formatRupiahEl(e.target);
        }
    });
    document.addEventListener('focusin', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('rp-input')) {
            if (e.target.value === '0') {
                try { e.target.select(); } catch (err) {}
            }
        }
    });
    document.addEventListener('focusout', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('rp-input')) {
            const allowNeg = e.target.dataset.allowNegative === '1';
            const n = parseRpInputJS(e.target.value, allowNeg);
            e.target.value = fmtRpInputJS(n, allowNeg);
        }
    });
}

function openBuatGrupModal() {
    const m = document.getElementById('modalBuatGrup');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeBuatGrupModal() {
    const m = document.getElementById('modalBuatGrup');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
function syncBuatGrupPeriode() {
    const b = parseInt(document.getElementById('bg_bulan').value || 1, 10);
    const y = parseInt(document.getElementById('bg_tahun').value || new Date().getFullYear(), 10);
    const lastDay = new Date(y, b, 0).getDate();
    document.getElementById('bg_awal').value = `${y}-${String(b).padStart(2, '0')}-01`;
    document.getElementById('bg_akhir').value = `${y}-${String(b).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
}

function editJenisGaji(j) {
    document.getElementById('jg_id').value = j.id || '';
    document.getElementById('jg_kode').value = j.kode || '';
    document.getElementById('jg_nama').value = j.nama || '';
    document.getElementById('jg_kategori').value = j.kategori || 'pendapatan';
    document.getElementById('jg_basis').value = j.basis_hitung || 'tetap';
    document.getElementById('jg_nominal').value = fmtRpInputJS(Math.round(parseFloat(j.nominal_default || 0)));
    document.getElementById('jg_target').value = j.target_kategori || 'semua';
    document.getElementById('jg_def_aktif').checked = parseInt(j.is_default_aktif || 0, 10) === 1;
    document.getElementById('jg_active').checked = parseInt(j.is_active || 1, 10) === 1;
    document.getElementById('formJenisGaji').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function resetJenisGajiForm() {
    document.getElementById('jg_id').value = '';
    document.getElementById('jg_kode').value = '';
    document.getElementById('jg_nama').value = '';
    document.getElementById('jg_kategori').value = 'pendapatan';
    document.getElementById('jg_basis').value = 'tetap';
    document.getElementById('jg_nominal').value = '0';
    document.getElementById('jg_target').value = 'semua';
    document.getElementById('jg_def_aktif').checked = true;
    document.getElementById('jg_active').checked = true;
}

var PENGGAJIAN_JABATAN_GROUPED = <?= json_encode($jabatanOptionsGrouped ?? ['guru' => [], 'support_system' => []], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
var PENGGAJIAN_ATURAN_BATCH_MAP = <?= json_encode($aturanByKeyJs ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
var PENGGAJIAN_JENIS_META = <?= json_encode(array_map(static fn($j) => ['id' => (int)$j['id'], 'kategori' => $j['kategori'], 'basis' => $j['basis_hitung']], $activeJenisForJabatan ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function resolveJenisPegawaiKategori(jpVal) {
    const v = String(jpVal || '').trim().toLowerCase();
    if (!v || v === 'semua') return 'semua';
    if (v.includes('support') || v.includes('staff') || v.includes('staf') || v.includes('karyawan') || v.includes('tendik')) {
        return 'support_system';
    }
    if (v.includes('guru') || v.includes('pendidik') || v.includes('pengajar') || v.includes('ustadz')) {
        return 'guru';
    }
    return 'semua';
}

function syncAturanJabatanOptions(preserveVal) {
    const jpSel = document.getElementById('ad_jenis_pegawai');
    const jabSel = document.getElementById('ad_jabatan');
    const hint = document.getElementById('ad_jabatan_hint');
    if (!jpSel || !jabSel) return;

    const targetVal = (typeof preserveVal === 'string') ? preserveVal : jabSel.value;
    const kat = resolveJenisPegawaiKategori(jpSel.value);
    const guruList = Array.isArray(PENGGAJIAN_JABATAN_GROUPED.guru) ? PENGGAJIAN_JABATAN_GROUPED.guru : [];
    const supportList = Array.isArray(PENGGAJIAN_JABATAN_GROUPED.support_system) ? PENGGAJIAN_JABATAN_GROUPED.support_system : [];

    jabSel.innerHTML = '';
    const optAll = document.createElement('option');
    optAll.value = '';
    optAll.textContent = kat === 'guru'
        ? 'Semua Jabatan Guru'
        : (kat === 'support_system' ? 'Semua Jabatan Support System' : 'Semua Jabatan');
    jabSel.appendChild(optAll);

    let matchedVal = (targetVal === '');

    const appendGroup = (label, items) => {
        if (!items.length) return;
        const container = (kat === 'semua') ? document.createElement('optgroup') : jabSel;
        if (kat === 'semua') {
            container.label = label;
        }
        items.forEach(nama => {
            const o = document.createElement('option');
            o.value = nama;
            o.textContent = nama;
            if (targetVal !== '' && nama.toLowerCase() === targetVal.toLowerCase()) {
                o.selected = true;
                matchedVal = true;
            }
            container.appendChild(o);
        });
        if (kat === 'semua') {
            jabSel.appendChild(container);
        }
    };

    if (kat === 'guru') {
        appendGroup('Jabatan Guru', guruList);
        if (hint) hint.textContent = `Menampilkan ${guruList.length} jabatan Guru dari Pengaturan Referensi Pegawai.`;
    } else if (kat === 'support_system') {
        appendGroup('Jabatan Support System', supportList);
        if (hint) hint.textContent = `Menampilkan ${supportList.length} jabatan Support System dari Pengaturan Referensi Pegawai.`;
    } else {
        appendGroup('Jabatan Guru', guruList);
        appendGroup('Jabatan Support System', supportList);
        if (hint) hint.textContent = `Menampilkan seluruh jabatan (${guruList.length} Guru & ${supportList.length} Support System) dari Referensi Pegawai.`;
    }

    // Jika sedang edit aturan lama yang jabatannya di luar daftar kategori saat ini, tetap pertahankan agar tidak hilang
    if (!matchedVal && targetVal !== '' && typeof preserveVal === 'string') {
        const legacyOpt = document.createElement('option');
        legacyOpt.value = targetVal;
        legacyOpt.textContent = `${targetVal} (tersimpan)`;
        legacyOpt.selected = true;
        jabSel.appendChild(legacyOpt);
    } else if (!matchedVal) {
        jabSel.value = '';
    }
}

function recalcBatchJabatanTotal() {
    let totalTetap = 0;
    (PENGGAJIAN_JENIS_META || []).forEach(meta => {
        const chk = document.getElementById('adj_chk_' + meta.id);
        const nomEl = document.getElementById('adj_nom_' + meta.id);
        if (!chk || !nomEl || !chk.checked) return;
        if (meta.basis === 'tetap') {
            const val = parseRpInputJS(nomEl.value);
            totalTetap += (meta.kategori === 'potongan' ? -val : val);
        }
    });
    const el = document.getElementById('ad_batch_summary');
    if (el) el.textContent = 'Total Tetap Jabatan: ' + fmtRpJS(totalTetap);
}

function onBatchNominalInput(jid, val) {
    const chk = document.getElementById('adj_chk_' + jid);
    if (chk && parseRpInputJS(val) > 0) {
        chk.checked = true;
    }
    recalcBatchJabatanTotal();
}

function loadBatchAturanForSelection() {
    const jpVal = String(document.getElementById('ad_jenis_pegawai')?.value || 'semua').trim().toLowerCase();
    const jabVal = String(document.getElementById('ad_jabatan')?.value || '').trim().toLowerCase();
    const key = jpVal + '||' + jabVal;
    const saved = (PENGGAJIAN_ATURAN_BATCH_MAP && PENGGAJIAN_ATURAN_BATCH_MAP[key]) ? PENGGAJIAN_ATURAN_BATCH_MAP[key] : {};

    (PENGGAJIAN_JENIS_META || []).forEach(meta => {
        const chk = document.getElementById('adj_chk_' + meta.id);
        const nomEl = document.getElementById('adj_nom_' + meta.id);
        const cfg = saved[meta.id] || saved[String(meta.id)] || null;
        if (chk) chk.checked = !!(cfg && cfg.is_active);
        if (nomEl) nomEl.value = cfg ? fmtRpInputJS(Math.round(parseFloat(cfg.nominal || 0))) : '0';
    });
    recalcBatchJabatanTotal();
}

function editJabatanBatch(jenisPegawai, jabatan) {
    const jpSel = document.getElementById('ad_jenis_pegawai');
    if (jpSel) jpSel.value = jenisPegawai || 'semua';
    syncAturanJabatanOptions(jabatan || '');
    loadBatchAturanForSelection();
    document.getElementById('formAturanDefault')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function resetAturanDefaultForm() {
    const jpSel = document.getElementById('ad_jenis_pegawai');
    if (jpSel) jpSel.value = 'semua';
    syncAturanJabatanOptions('');
    loadBatchAturanForSelection();
}

if (document.getElementById('ad_jenis_pegawai')) {
    syncAturanJabatanOptions();
    loadBatchAturanForSelection();
    document.querySelectorAll('.adj-chk').forEach(c => c.addEventListener('change', recalcBatchJabatanTotal));
}

var mdgRowIdx = 0;
function openDetailGajiModal(d) {
    document.getElementById('mdg_detail_id').value = d.id;
    document.getElementById('mdg_grup_id').value = d.grup_id;
    document.getElementById('mdg_title').textContent = d.nama_pegawai || 'Rincian Gaji';
    const isGuru = d.kategori_pegawai === 'guru';
    document.getElementById('mdg_sub').textContent = `${d.unit_tugas || '-'} • ${d.jabatan || '-'} • ${isGuru ? 'GURU (Jurnal Guru / PIC)' : 'SUPPORT SYSTEM (Jurnal Support System)'}`;

    const statsBar = document.getElementById('mdg_stats_bar');
    const jsPctVal = parseFloat(d.jurnal_staff_persen || 0);
    const jsPctLabel = Number.isInteger(jsPctVal) ? String(jsPctVal) : jsPctVal.toFixed(1).replace('.', ',');
    statsBar.innerHTML = `
        <div><span class="text-slate-400">Hadir:</span> <strong>${d.hadir}/${d.hari_kerja} HK</strong></div>
        <div><span class="text-slate-400">Telat/Alpa:</span> <strong class="text-amber-700">${d.terlambat}</strong> / <strong class="text-rose-700">${d.alpa}</strong></div>
        <div><span class="text-slate-400">Izin/Sakit/Cuti:</span> <strong>${parseInt(d.izin||0)+parseInt(d.sakit||0)+parseInt(d.cuti||0)}</strong></div>
        <div><span class="text-slate-400">${isGuru ? 'Jurnal Guru:' : 'Jurnal Support:'}</span> <strong class="${isGuru ? 'text-sky-700' : 'text-violet-700'}">${isGuru ? `${d.jurnal_guru_sesi} PIC (${d.jurnal_guru_pic || 0} Kls • ${d.jurnal_guru_jp} JP)` : `${jsPctLabel}% (${d.jurnal_staff_sesi} sesi)`}</strong></div>
    `;

    const riwBox = document.getElementById('mdg_riwayat_jabatan');
    const riwList = Array.isArray(d.riwayat_jabatan) ? d.riwayat_jabatan : [];
    const fmtD = (iso) => {
        if (!iso || iso.length < 10) return '-';
        const p = iso.slice(0, 10).split('-');
        return `${p[2]}/${p[1]}/${p[0]}`;
    };
    if (riwBox) {
        if (riwList.length > 0 && (d.has_mid_change || riwList.length > 1)) {
            const escR = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            riwBox.innerHTML = `
                <div class="text-[11px] font-extrabold text-amber-900 uppercase tracking-wide">
                    🔄 ${d.has_mid_change ? 'Perubahan Jabatan Tengah Periode (Prorata Penugasan Pegawai)' : 'Jabatan Melekat pada Periode Ini'}
                </div>
                <div class="space-y-1">
                    ${riwList.map(sg => {
                        const isOld = ['selesai','berakhir','nonaktif','pindah'].includes(String(sg.status || '').toLowerCase());
                        const badgeCls = isOld ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800';
                        const pct = sg.total_hari ? ((sg.hari / sg.total_hari) * 100).toFixed(1).replace('.', ',') : '100,0';
                        return `
                            <div class="flex flex-wrap items-center justify-between gap-2 bg-white/80 px-2.5 py-1.5 rounded-lg border border-amber-200/80 text-[11px]">
                                <div>
                                    <strong class="text-slate-900">${escR(sg.jabatan)}</strong>
                                    <span class="text-slate-500">(${escR(sg.unit || d.unit_tugas || '-')})</span>
                                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[9.5px] font-bold ${badgeCls}">${escR(sg.status || 'Aktif')}</span>
                                </div>
                                <div class="font-mono text-[10.5px] text-amber-900">
                                    ${fmtD(sg.eff_start)} s/d ${fmtD(sg.eff_end)} &bull; <strong>${sg.hari}/${sg.total_hari} hr</strong> (${pct}%)
                                </div>
                            </div>
                        `;
                    }).join('')}
                </div>
            `;
            riwBox.classList.remove('hidden');
        } else {
            riwBox.innerHTML = '';
            riwBox.classList.add('hidden');
        }
    }

    const wrap = document.getElementById('mdg_items_wrap');
    wrap.innerHTML = '';
    mdgRowIdx = 0;
    (d.rincian || []).forEach(it => addDetailItemRow(it));
    document.getElementById('mdg_penyesuaian').value = fmtRpInputJS(Math.round(parseFloat(d.penyesuaian_lain || 0)), true);
    document.getElementById('mdg_status').value = d.status_bayar || 'belum';
    document.getElementById('mdg_catatan').value = d.catatan || '';
    recalcModalDetailTotal();

    const m = document.getElementById('modalDetailGaji');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeDetailGajiModal() {
    const m = document.getElementById('modalDetailGaji');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
function addDetailItemRow(it = {}) {
    const idx = mdgRowIdx++;
    const wrap = document.getElementById('mdg_items_wrap');
    const row = document.createElement('div');
    row.className = 'grid grid-cols-12 gap-2 items-center p-2 rounded-xl bg-slate-50 border border-slate-200 mdg-item-row';
    const esc = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;');
    const basis = String(it.basis_hitung || 'tetap');
    const isPct = (basis === 'persen_jurnal_staff');
    const isPro = Boolean(it.is_prorata) && parseInt(it.total_hari || 0, 10) > 0;
    const totalHari = parseInt(it.total_hari || 0, 10);
    row.innerHTML = `
        <input type="hidden" name="items[${idx}][jenis_gaji_id]" value="${esc(it.jenis_gaji_id || 0)}">
        <input type="hidden" name="items[${idx}][kode]" value="${esc(it.kode || 'CUSTOM')}">
        <input type="hidden" name="items[${idx}][basis_hitung]" value="${esc(basis)}" class="mdg-basis">
        <input type="hidden" name="items[${idx}][jabatan]" value="${esc(it.jabatan || '')}">
        <input type="hidden" name="items[${idx}][periode_jabatan]" value="${esc(it.periode_jabatan || '')}">
        <input type="hidden" name="items[${idx}][is_prorata]" value="${isPro ? '1' : '0'}" class="mdg-prorata">
        <input type="hidden" name="items[${idx}][total_hari]" value="${totalHari}" class="mdg-total-hari">
        <div class="col-span-4">
            <input type="text" name="items[${idx}][nama]" value="${esc(it.nama || '')}" placeholder="Nama Komponen" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white font-semibold">
            ${it.periode_jabatan ? `<div class="text-[10px] text-amber-700 font-semibold mt-0.5 px-1">📅 ${esc(it.periode_jabatan)}${isPro ? ' • Prorata' : ''}</div>` : ''}
        </div>
        <div class="col-span-2">
            <select name="items[${idx}][kategori]" onchange="recalcModalDetailTotal()" class="w-full px-2 py-1.5 rounded-lg border border-slate-200 bg-white font-bold mdg-kat">
                <option value="pendapatan" ${it.kategori !== 'potongan' ? 'selected' : ''}>(+) Masuk</option>
                <option value="potongan" ${it.kategori === 'potongan' ? 'selected' : ''}>(-) Potong</option>
            </select>
        </div>
        <div class="col-span-2">
            <div class="relative">
                <input type="number" step="${isPct ? '0.1' : '1'}" name="items[${idx}][qty]" value="${esc(it.qty ?? 1)}" oninput="recalcModalDetailTotal()" class="w-full px-2 ${isPct ? 'pr-6' : (isPro ? 'pr-12' : '')} py-1.5 rounded-lg border border-slate-200 bg-white font-mono text-right mdg-qty">
                ${isPct ? '<span class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] font-extrabold text-violet-700 pointer-events-none">%</span>' : (isPro ? `<span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-extrabold text-amber-700 pointer-events-none">/${totalHari}hr</span>` : '')}
            </div>
        </div>
        <div class="col-span-3">
            <div class="relative">
                <span class="absolute left-2 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400 pointer-events-none">Rp</span>
                <input type="text" inputmode="numeric" autocomplete="off" name="items[${idx}][tarif]" value="${fmtRpInputJS(Math.round(parseFloat(it.tarif || 0)))}" oninput="formatRupiahEl(this); recalcModalDetailTotal()" class="w-full pl-7 pr-2 py-1.5 rounded-lg border border-slate-200 bg-white font-mono text-right rp-input mdg-tarif">
            </div>
        </div>
        <div class="col-span-1 text-right">
            <button type="button" onclick="this.closest('.mdg-item-row').remove(); recalcModalDetailTotal();" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold cursor-pointer">✕</button>
        </div>
    `;
    wrap.appendChild(row);
}
function recalcModalDetailTotal() {
    let net = 0;
    document.querySelectorAll('#mdg_items_wrap .mdg-item-row').forEach(r => {
        const kat = r.querySelector('.mdg-kat').value;
        const basisEl = r.querySelector('.mdg-basis');
        const basis = basisEl ? basisEl.value : 'tetap';
        const isPro = (r.querySelector('.mdg-prorata')?.value === '1');
        const totalHari = parseInt(r.querySelector('.mdg-total-hari')?.value || '0', 10);
        const qty = parseFloat(r.querySelector('.mdg-qty').value || 0);
        const tarif = parseRpInputJS(r.querySelector('.mdg-tarif').value);
        let sub = 0;
        if (isPro && totalHari > 0) {
            sub = Math.round(tarif * (qty / totalHari));
        } else if (basis === 'persen_jurnal_staff') {
            sub = tarif * (qty / 100);
        } else {
            sub = qty * tarif;
        }
        net += (kat === 'potongan' ? -sub : sub);
    });
    net += parseRpInputJS(document.getElementById('mdg_penyesuaian').value, true);
    document.getElementById('mdg_net_preview').textContent = fmtRpJS(net);
}

function openPegawaiKomponenModal(pegId) {
    const m = document.getElementById('modalPegawaiKomponen');
    const body = document.getElementById('mpk_body');
    document.getElementById('mpk_pegawai_id').value = pegId;
    body.innerHTML = '<div class="py-6 text-center text-slate-400">Memuat komponen gaji pegawai...</div>';
    m.classList.remove('hidden');
    m.classList.add('flex');

    fetch(`<?= url('penggajian/api/pegawai-komponen') ?>/${pegId}?_=${Date.now()}`, { cache: 'no-store' })
        .then(r => r.json())
        .then(res => {
            if (!res || !res.success) {
                body.innerHTML = '<div class="py-6 text-center text-rose-600">Gagal memuat data pegawai.</div>';
                return;
            }
            const p = res.pegawai || {};
            const jabs = Array.isArray(res.jabatan_list) ? res.jabatan_list : [];
            document.getElementById('mpk_title').textContent = 'Referensi Gaji: ' + (p.nama || '');
            document.getElementById('mpk_sub').textContent = `${p.unit_tugas_efektif || 'Belum Ditugaskan'} • Jenis: ${(res.jenis_pegawai || (res.kategori === 'guru' ? 'Guru' : 'Support System')).toUpperCase()}`;

            const badgeBox = document.getElementById('mpk_jabatan_badges');
            if (badgeBox) {
                if (jabs.length > 0) {
                    const escB = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;');
                    badgeBox.innerHTML = '<span class="text-[10.5px] font-bold text-indigo-900">Jabatan Melekat:</span> ' +
                        jabs.map(j => `<span class="px-2 py-0.5 rounded-lg bg-white border border-indigo-200 text-indigo-800 text-[10.5px] font-extrabold">🏷️ ${escB(j)}</span>`).join('');
                    badgeBox.classList.remove('hidden');
                    badgeBox.classList.add('flex');
                } else {
                    badgeBox.classList.add('hidden');
                    badgeBox.classList.remove('flex');
                }
            }

            const btnReset = document.getElementById('mpk_btn_reset_jabatan');
            if (btnReset) {
                btnReset.classList.toggle('hidden', !res.has_custom);
            }
            const resetPid = document.getElementById('mpk_reset_pegawai_id');
            if (resetPid) resetPid.value = pegId;

            body.innerHTML = '';
            (res.items || []).forEach(it => {
                const isPot = it.kategori === 'potongan';
                const row = document.createElement('div');
                row.className = 'p-3 rounded-xl border ' + (isPot ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200 bg-slate-50/70');
                const basisLbl = PENGGAJIAN_BASIS_MAP[it.basis_hitung] || it.basis_hitung;
                const esc = (s) => String(s ?? '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;');
                const mjList = Array.isArray(it.matched_jabatans) ? it.matched_jabatans : [];
                const mjHtml = mjList.length > 0
                    ? `<div class="mt-1.5 text-[10.5px] text-indigo-700 bg-indigo-50/80 border border-indigo-200/70 rounded-lg px-2 py-1 font-semibold">⚡ Dari jabatan melekat: ${mjList.map(m => `${esc(m.jabatan)} (${fmtRpJS(m.nominal)})`).join(' + ')}</div>`
                    : '';
                row.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 font-extrabold text-slate-900 cursor-pointer">
                            <input type="checkbox" name="komponen[${it.jenis_gaji_id}][is_active]" value="1" ${it.is_active ? 'checked' : ''} class="w-4 h-4 rounded text-primary-600">
                            <span>${esc(it.nama)}</span>
                            <span class="px-1.5 py-0.5 rounded font-mono text-[10px] ${isPot ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'}">${esc(it.kode)}</span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[10px] text-slate-500">Default: ${fmtRpJS(it.nominal_default)}</span>
                            <button type="button" onclick="this.closest('div').parentElement.nextElementSibling.querySelector('.mpk-nom').value=fmtRpInputJS(${Math.round(it.nominal_default)})"
                                    class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Default</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-2">
                        <div class="text-[11px] text-slate-500 flex items-center">${esc(basisLbl)}</div>
                        <div class="relative">
                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-400 pointer-events-none">Rp</span>
                            <input type="text" inputmode="numeric" autocomplete="off" name="komponen[${it.jenis_gaji_id}][nominal]" value="${fmtRpInputJS(Math.round(parseFloat(it.nominal || 0)))}"
                                   class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 bg-white font-mono font-bold text-right rp-input mpk-nom">
                        </div>
                        <div>
                            <input type="text" name="komponen[${it.jenis_gaji_id}][catatan]" value="${esc(it.catatan || '')}" placeholder="Catatan (opsional)"
                                   class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white">
                        </div>
                    </div>
                    ${mjHtml}
                `;
                body.appendChild(row);
            });
        })
        .catch(() => {
            body.innerHTML = '<div class="py-6 text-center text-rose-600">Gagal memuat data pegawai.</div>';
        });
}
function closePegawaiKomponenModal() {
    const m = document.getElementById('modalPegawaiKomponen');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
function resetPegawaiToJabatanRules() {
    if (!confirm('Hapus pengaturan custom pegawai ini agar gajinya kembali mengikuti seluruh tarif jabatan melekat secara otomatis?')) return;
    const f = document.getElementById('formResetPegawaiKomponen');
    if (f) f.submit();
}
</script>
