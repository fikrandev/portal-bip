<?php
/**
 * View Utama Modul Kelola Keterlambatan Siswa (Group Kesiswaan)
 * Terhubung dua arah real-time dengan Catatan Keterlambatan di Portal Guru Mobile.
 */
$exportQs = http_build_query(array_filter([
    'mode'      => $activeTab === 'rekap' ? 'rekap' : 'data',
    'q'         => $filters['q'] ?: null,
    'unit'      => $filters['unit'] ?: null,
    'kelas'     => $filters['kelas'] ?: null,
    'status'    => $filters['status'] ?: null,
    'sumber'    => $filters['sumber'] ?: null,
    'date_from' => $filters['date_from'] ?: null,
    'date_to'   => $filters['date_to'] ?: null,
], static fn($v) => $v !== null && $v !== ''));

$statusBadgeFn = static function (string $st): string {
    return match ($st) {
        'Panggilan Ortu' => 'bg-rose-100 text-rose-800 border-rose-200',
        'Peringatan'     => 'bg-amber-100 text-amber-800 border-amber-200',
        default          => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    };
};
?>
<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center shadow-lg shadow-rose-500/20 shrink-0 text-xl">
                ⏱️
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        Kesiswaan &bull; Kedisiplinan
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        📱 Terhubung Real-Time ke Portal Guru Mobile
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Keterlambatan Siswa</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Pantau pencatatan keterlambatan siswa dari <strong>Portal Guru Mobile</strong> maupun Admin Kesiswaan, kelola tindak lanjut pembinaan, serta cetak laporan resmi.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <?php if ($canExport): ?>
                <button type="button" onclick="openKsF4Modal()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-xs cursor-pointer transition-colors">
                    📊 Cetak Bulanan F4 + Grafik
                </button>
                <a href="<?= url('kelola-keterlambatan-siswa/cetak?' . $exportQs) ?>" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition-colors">
                    🖨️ Cetak A4
                </a>
                <a href="<?= url('kelola-keterlambatan-siswa/export?' . $exportQs) ?>" data-no-pjax
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition-colors">
                    📥 Export Excel
                </a>
            <?php endif; ?>
            <?php if ($canCreate): ?>
                <button type="button" onclick="openKsCreateModal()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm cursor-pointer transition-colors">
                    + Catat Keterlambatan
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tab Navigation Pills (Quick Switch) -->
    <div class="flex flex-wrap items-center gap-2">
        <?php
        $tabs = [
            'dashboard' => ['label' => '📊 Dashboard', 'badge' => null],
            'data'      => ['label' => '📋 Data Keterlambatan', 'badge' => (int)$dashboardData['total_all']],
            'rekap'     => ['label' => '🏆 Rekap & Ranking Siswa', 'badge' => null],
        ];
        foreach ($tabs as $tKey => $tInfo):
            $isAct = ($activeTab === $tKey);
        ?>
            <a href="<?= url('kelola-keterlambatan-siswa?tab=' . $tKey) ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-extrabold border transition-all <?= $isAct
                   ? 'bg-primary-600 text-white border-primary-600 shadow-sm'
                   : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                <span><?= $tInfo['label'] ?></span>
                <?php if ($tInfo['badge'] !== null): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] <?= $isAct ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' ?>">
                        <?= number_format($tInfo['badge']) ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($activeTab === 'dashboard'): ?>
        <!-- ══════════ TAB 1: DASHBOARD ══════════ -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-rose-200/80 shadow-xs">
                <div class="text-xs font-bold text-rose-600 uppercase">Terlambat Hari Ini</div>
                <div class="text-3xl font-black text-rose-600 mt-1"><?= number_format($dashboardData['total_today']) ?></div>
                <div class="text-xs text-slate-500 mt-1">Bulan ini: <strong><?= number_format($dashboardData['total_month']) ?></strong> catatan</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-amber-200/80 shadow-xs">
                <div class="text-xs font-bold text-amber-600 uppercase">Rata-Rata Telat</div>
                <div class="text-3xl font-black text-amber-600 mt-1"><?= number_format($dashboardData['avg_menit']) ?> <span class="text-sm font-bold">menit</span></div>
                <div class="text-xs text-slate-500 mt-1">Kelas terbanyak: <strong><?= e($dashboardData['most_class']) ?></strong></div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-sky-200/80 shadow-xs">
                <div class="text-xs font-bold text-sky-600 uppercase">Input Portal Guru</div>
                <div class="text-3xl font-black text-sky-600 mt-1"><?= number_format($dashboardData['total_portal_guru']) ?></div>
                <div class="text-xs text-slate-500 mt-1">Dari total <strong><?= number_format($dashboardData['total_all']) ?></strong> catatan</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-purple-200/80 shadow-xs">
                <div class="text-xs font-bold text-purple-600 uppercase">Perlu Tindak Lanjut</div>
                <div class="text-3xl font-black text-purple-700 mt-1"><?= number_format($dashboardData['total_peringatan'] + $dashboardData['total_panggilan']) ?></div>
                <div class="text-xs text-slate-500 mt-1">
                    Peringatan: <strong><?= (int)$dashboardData['total_peringatan'] ?></strong> &bull; Panggilan: <strong class="text-rose-600"><?= (int)$dashboardData['total_panggilan'] ?></strong>
                </div>
            </div>
        </div>

        <!-- ══════════ PEMBERITAHUAN KHUSUS: SISWA TERLAMBAT >= 3 KALI DALAM SEBULAN ══════════ -->
        <?php $alertCnt = count($monthlyAlerts3x ?? []); ?>
        <div class="rounded-3xl border <?= $alertCnt > 0 ? 'bg-rose-50/80 border-rose-300 shadow-sm' : 'bg-emerald-50/60 border-emerald-200' ?> overflow-hidden">
            <div class="px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-3 border-b <?= $alertCnt > 0 ? 'border-rose-200/80 bg-rose-100/50' : 'border-emerald-200/60' ?>">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl <?= $alertCnt > 0 ? 'bg-rose-600 text-white shadow-md shadow-rose-600/20' : 'bg-emerald-600 text-white' ?> flex items-center justify-center text-lg shrink-0">
                        <?= $alertCnt > 0 ? '🚨' : '✅' ?>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-black <?= $alertCnt > 0 ? 'text-rose-950' : 'text-emerald-950' ?>">
                                <?= $alertCnt > 0
                                    ? ('Pemberitahuan: ' . $alertCnt . ' Siswa Sudah Terlambat ≥ 3 Kali pada ' . e($alertMonthLabel))
                                    : ('Aman: Belum Ada Siswa yang Terlambat ≥ 3 Kali pada ' . e($alertMonthLabel)) ?>
                            </h3>
                            <?php if ($alertCnt > 0): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wide bg-rose-600 text-white animate-pulse">
                                    Perlu Pembinaan / Koordinasi Ortu
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs <?= $alertCnt > 0 ? 'text-rose-800/90' : 'text-emerald-800/80' ?> mt-0.5">
                            Otomatis mendeteksi siswa yang mencapai akumulasi keterlambatan minimal <strong>3 kali dalam 1 bulan</strong> untuk tindak lanjut Wali Kelas, Guru BK, dan Orang Tua.
                        </p>
                    </div>
                </div>

                <!-- Filter Cepat Bulan/Tahun Pemberitahuan -->
                <form method="GET" action="<?= url('kelola-keterlambatan-siswa') ?>" class="flex items-center gap-1.5 shrink-0 text-xs">
                    <input type="hidden" name="tab" value="dashboard">
                    <select name="alert_bulan" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-xl border <?= $alertCnt > 0 ? 'border-rose-300 text-rose-900' : 'border-emerald-300 text-emerald-900' ?> bg-white font-bold">
                        <?php for ($bm = 1; $bm <= 12; $bm++): ?>
                            <option value="<?= $bm ?>" <?= (int)$alertMonth === $bm ? 'selected' : '' ?>><?= e(KeterlambatanSiswaModel::getBulanNama($bm)) ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="alert_tahun" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-xl border <?= $alertCnt > 0 ? 'border-rose-300 text-rose-900' : 'border-emerald-300 text-emerald-900' ?> bg-white font-bold">
                        <?php for ($by = (int)date('Y') - 2; $by <= (int)date('Y') + 1; $by++): ?>
                            <option value="<?= $by ?>" <?= (int)$alertYear === $by ? 'selected' : '' ?>><?= $by ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>

            <?php if ($alertCnt > 0): ?>
                <div class="p-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    <?php foreach ($monthlyAlerts3x as $al):
                        $freq = (int)$al['total_terlambat'];
                        $isCritical = ($freq >= 4);
                        $ortuTxt = trim((string)($al['nama_ayah'] ?? ''));
                        if (!empty($al['nama_ibu'])) {
                            $ortuTxt = $ortuTxt !== '' ? ($ortuTxt . ' / ' . $al['nama_ibu']) : (string)$al['nama_ibu'];
                        }
                        $cetakKelasUrl = url('kelola-keterlambatan-siswa/cetak-bulanan?' . http_build_query([
                            'bulan' => $alertMonth,
                            'tahun' => $alertYear,
                            'unit'  => $al['unit'] ?: '',
                            'kelas' => $al['kelas'] ?: '',
                        ]));
                    ?>
                        <div class="bg-white rounded-2xl p-3.5 border <?= $isCritical ? 'border-rose-400 ring-1 ring-rose-200' : 'border-amber-300' ?> shadow-2xs flex flex-col justify-between gap-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-black text-xs text-slate-900 truncate"><?= e($al['nama_siswa']) ?></div>
                                    <div class="text-[11px] font-bold text-slate-600 mt-0.5">
                                        <?= e(($al['unit'] ? $al['unit'] . ' • ' : '') . $al['kelas']) ?>
                                        <?= !empty($al['nisn']) ? (' • NISN: ' . e($al['nisn'])) : '' ?>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl text-[11px] font-black shrink-0 <?= $isCritical ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white' ?>">
                                    <?= $freq ?>x Telat
                                </span>
                            </div>

                            <div class="text-[11px] text-slate-600 space-y-1 bg-slate-50 rounded-xl p-2.5 border border-slate-100">
                                <div>📅 Tanggal: <strong class="text-slate-800"><?= e($al['daftar_tanggal'] ?: '-') ?></strong> (Total <strong><?= (int)$al['total_menit'] ?> mnt</strong>)</div>
                                <?php if ($ortuTxt !== ''): ?>
                                    <div>👤 Orang Tua: <strong class="text-slate-800"><?= e($ortuTxt) ?></strong><?= !empty($al['siswa_no_hp']) ? (' (' . e($al['siswa_no_hp']) . ')') : '' ?></div>
                                <?php endif; ?>
                                <div>
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold <?= $isCritical ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= $isCritical ? '⚠️ Wajib Koordinasi / Panggilan Orang Tua' : '🔔 Peringatan 3x — Koordinasi Wali Kelas & Ortu' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-1">
                                <a href="<?= url('kelola-keterlambatan-siswa?tab=data&q=' . urlencode($al['nama_siswa'])) ?>"
                                   class="flex-1 text-center px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px]">
                                    📋 Lihat Riwayat
                                </a>
                                <?php if ($canExport): ?>
                                    <a href="<?= $cetakKelasUrl ?>" target="_blank"
                                       class="flex-1 text-center px-2.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[11px]">
                                        🖨️ Cetak F4 Kelas
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Top Siswa Sering Terlambat -->
            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">🏆 Siswa Paling Sering Terlambat</h3>
                        <p class="text-xs text-slate-500">Diurutkan berdasarkan frekuensi keterlambatan tertinggi</p>
                    </div>
                    <a href="<?= url('kelola-keterlambatan-siswa?tab=rekap') ?>" class="text-xs font-bold text-primary-600 hover:underline">Lihat Semua →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 uppercase text-[10.5px] font-bold border-b border-slate-100">
                                <th class="py-3 px-4 w-10 text-center">#</th>
                                <th class="py-3 px-4">Siswa &amp; Kelas</th>
                                <th class="py-3 px-4 text-center">Frekuensi</th>
                                <th class="py-3 px-4 text-center">Total Menit</th>
                                <th class="py-3 px-4 text-center">Status Tindak Lanjut</th>
                                <th class="py-3 px-4 text-right">Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (empty($dashboardData['top_students'])): ?>
                                <tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada catatan keterlambatan siswa.</td></tr>
                            <?php else: foreach ($dashboardData['top_students'] as $i => $ts): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3 px-4 text-center font-black <?= $i < 3 ? 'text-rose-600' : 'text-slate-400' ?>"><?= $i + 1 ?></td>
                                    <td class="py-3 px-4">
                                        <div class="font-extrabold text-slate-900"><?= e($ts['nama_siswa']) ?></div>
                                        <div class="text-[11px] text-slate-500"><?= e(($ts['unit'] ? $ts['unit'] . ' • ' : '') . $ts['kelas']) ?></div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-black"><?= (int)$ts['total_terlambat'] ?>x</span>
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-bold text-slate-700"><?= (int)$ts['total_menit'] ?> mnt</td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ((int)$ts['cnt_panggilan'] > 0): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200"><?= (int)$ts['cnt_panggilan'] ?> Panggilan</span>
                                        <?php elseif ((int)$ts['cnt_peringatan'] > 0): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200"><?= (int)$ts['cnt_peringatan'] ?> Peringatan</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Dibina</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-right text-slate-500 font-semibold"><?= e(KeterlambatanSiswaModel::formatTanggalIndo($ts['terakhir_tanggal'])) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Rekap Per Kelas & Alasan -->
            <div class="space-y-5">
                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900">🏫 Distribusi per Kelas</h3>
                    <?php if (empty($dashboardData['by_kelas'])): ?>
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada data.</p>
                    <?php else:
                        $maxK = max(1, (int)($dashboardData['by_kelas'][0]['cnt'] ?? 1));
                        foreach ($dashboardData['by_kelas'] as $bk):
                            $pct = round(((int)$bk['cnt'] / $maxK) * 100);
                    ?>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-800 truncate"><?= e($bk['kelas']) ?></span>
                                <span class="font-extrabold text-rose-600 shrink-0"><?= (int)$bk['cnt'] ?>x (rata <?= (int)$bk['avg_menit'] ?>m)</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-amber-400" style="width:<?= $pct ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-2.5">
                    <h3 class="text-sm font-extrabold text-slate-900">📌 Alasan Terbanyak</h3>
                    <?php if (empty($dashboardData['by_alasan'])): ?>
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada data.</p>
                    <?php else: foreach ($dashboardData['by_alasan'] as $ba): ?>
                        <div class="flex items-center justify-between gap-2 text-xs py-1.5 border-b border-slate-100 last:border-0">
                            <span class="text-slate-700 font-medium truncate"><?= e($ba['alasan']) ?></span>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-extrabold shrink-0"><?= (int)$ba['cnt'] ?>x</span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <!-- Catatan Terbaru Masuk -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">🕒 Catatan Keterlambatan Terbaru</h3>
                    <p class="text-xs text-slate-500">Data langsung masuk saat guru mencatat di Portal Guru Mobile maupun Web</p>
                </div>
                <a href="<?= url('kelola-keterlambatan-siswa?tab=data') ?>" class="text-xs font-bold text-primary-600 hover:underline">Kelola Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                <?php if (empty($dashboardData['recent_records'])): ?>
                    <div class="p-8 text-center text-xs text-slate-400">Belum ada catatan keterlambatan.</div>
                <?php else: foreach ($dashboardData['recent_records'] as $rr): ?>
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold text-xs text-slate-900"><?= e($rr['nama_siswa']) ?></span>
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10.5px] font-bold"><?= e(($rr['unit'] ? $rr['unit'] . ' • ' : '') . $rr['kelas']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800">+<?= (int)$rr['menit_terlambat'] ?> Menit</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?= $statusBadgeFn($rr['status']) ?>"><?= e($rr['status']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $rr['sumber'] === 'portal_guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-50 text-slate-600 border border-slate-200' ?>">
                                    <?= $rr['sumber'] === 'portal_guru' ? '📱 Portal Guru' : '🖥️ Web Admin' ?>
                                </span>
                            </div>
                            <div class="text-xs text-slate-600 mt-1">
                                <strong>Alasan:</strong> <?= e($rr['alasan']) ?> &bull; <strong>Tindakan:</strong> <?= e($rr['tindakan_pembinaan']) ?>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                <?= e(KeterlambatanSiswaModel::formatTanggalIndo($rr['tanggal'])) ?>, <?= e(substr((string)$rr['jam_kedatangan'], 0, 5)) ?> WITA &bull; Dicatat oleh: <strong class="text-slate-600"><?= e($rr['pencatat_label'] ?? '-') ?></strong>
                            </div>
                        </div>
                        <?php if ($canUpdate): ?>
                            <button type="button" onclick='openKsEditModal(<?= json_encode($rr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>)'
                                    class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-primary-50 hover:text-primary-700 text-slate-700 text-xs font-bold cursor-pointer shrink-0">
                                ✏️ Tindak Lanjut
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

    <?php elseif ($activeTab === 'data'): ?>
        <!-- ══════════ TAB 2: DATA KETERLAMBATAN ══════════ -->
        <form method="GET" action="<?= url('kelola-keterlambatan-siswa') ?>" class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 text-xs items-end">
            <input type="hidden" name="tab" value="data">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Siswa / Alasan / Pencatat</label>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Ketik nama siswa, NISN, kode, alasan..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Unit</label>
                <select name="unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Unit</option>
                    <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $u): ?>
                        <option value="<?= $u ?>" <?= $filters['unit'] === $u ? 'selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Kelas</label>
                <select name="kelas" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasOptions as $kOpt): ?>
                        <option value="<?= e($kOpt) ?>" <?= strcasecmp($filters['kelas'], $kOpt) === 0 ? 'selected' : '' ?>><?= e($kOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Status</option>
                    <?php foreach (KeterlambatanSiswaModel::STATUS_LIST as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Sumber</label>
                <select name="sumber" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Sumber</option>
                    <option value="portal_guru" <?= $filters['sumber'] === 'portal_guru' ? 'selected' : '' ?>>📱 Portal Guru</option>
                    <option value="web_admin" <?= $filters['sumber'] === 'web_admin' ? 'selected' : '' ?>>🖥️ Web Admin</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Filter</button>
                <a href="<?= url('kelola-keterlambatan-siswa?tab=data') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
        </form>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-100 flex items-center justify-between text-xs">
                <span class="font-extrabold text-slate-800">Daftar Catatan Keterlambatan (<?= number_format(count($records)) ?> data)</span>
                <span class="text-slate-400">Urutan terbaru di atas</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-800 text-white text-[11px] font-bold uppercase">
                            <th class="py-3 px-3 text-center w-10">No</th>
                            <th class="py-3 px-3">Tanggal &amp; Jam</th>
                            <th class="py-3 px-3">Siswa &amp; Kelas</th>
                            <th class="py-3 px-3 text-center">Telat</th>
                            <th class="py-3 px-3">Alasan &amp; Tindakan</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3">Pencatat &amp; Sumber</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($records)): ?>
                            <tr><td colspan="8" class="py-12 text-center text-slate-400">Belum ada data keterlambatan sesuai filter.</td></tr>
                        <?php else: foreach ($records as $idx => $r): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3 text-center font-bold text-slate-400"><?= $idx + 1 ?></td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-900"><?= e(KeterlambatanSiswaModel::formatTanggalIndo($r['tanggal'])) ?></div>
                                    <div class="text-[11px] text-slate-500 font-mono"><?= e(substr((string)$r['jam_kedatangan'], 0, 5)) ?> WITA &bull; <?= e($r['kode_keterlambatan']) ?></div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($r['nama_siswa']) ?></div>
                                    <div class="text-[11px] text-slate-500"><?= e(($r['unit'] ? $r['unit'] . ' • ' : '') . $r['kelas']) ?><?= !empty($r['nisn']) ? (' • NISN: ' . e($r['nisn'])) : '' ?></div>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2.5 py-1 rounded-xl bg-rose-100 text-rose-800 font-black whitespace-nowrap">+<?= (int)$r['menit_terlambat'] ?> mnt</span>
                                </td>
                                <td class="py-3 px-3 max-w-xs">
                                    <div class="font-semibold text-slate-800"><?= e($r['alasan']) ?></div>
                                    <div class="text-[11px] text-primary-700 font-semibold mt-0.5">→ <?= e($r['tindakan_pembinaan']) ?></div>
                                    <?php if (!empty($r['catatan'])): ?>
                                        <div class="text-[10.5px] text-slate-500 italic mt-0.5">"<?= e($r['catatan']) ?>"</div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold border whitespace-nowrap <?= $statusBadgeFn($r['status']) ?>">
                                        <?= e($r['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="font-bold text-slate-800"><?= e($r['pencatat_label'] ?? '-') ?></div>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['sumber'] === 'portal_guru' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600' ?>">
                                        <?= $r['sumber'] === 'portal_guru' ? '📱 Portal Guru' : '🖥️ Web Admin' ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <?php if ($canUpdate): ?>
                                            <button type="button" onclick='openKsEditModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>)'
                                                    class="px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer" title="Edit / Tindak Lanjut">
                                                ✏️
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <form method="POST" action="<?= url('kelola-keterlambatan-siswa/delete') ?>" onsubmit="return confirm('Hapus catatan keterlambatan ini?')" class="inline">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                <input type="hidden" name="return_tab" value="data">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold cursor-pointer" title="Hapus">
                                                    🗑️
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <!-- ══════════ TAB 3: REKAP & RANKING SISWA ══════════ -->
        <form method="GET" action="<?= url('kelola-keterlambatan-siswa') ?>" class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs items-end">
            <input type="hidden" name="tab" value="rekap">
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Cari Siswa</label>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama siswa / NISN..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white outline-none focus:border-primary-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Unit</label>
                <select name="unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Unit</option>
                    <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $u): ?>
                        <option value="<?= $u ?>" <?= $filters['unit'] === $u ? 'selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Kelas</label>
                <select name="kelas" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasOptions as $kOpt): ?>
                        <option value="<?= e($kOpt) ?>" <?= strcasecmp($filters['kelas'], $kOpt) === 0 ? 'selected' : '' ?>><?= e($kOpt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Filter</button>
                <a href="<?= url('kelola-keterlambatan-siswa?tab=rekap') ?>" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Reset</a>
            </div>
        </form>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-800 text-white text-[11px] font-bold uppercase">
                            <th class="py-3 px-3 text-center w-10">Rank</th>
                            <th class="py-3 px-3">Siswa &amp; Orang Tua</th>
                            <th class="py-3 px-3">Unit / Kelas</th>
                            <th class="py-3 px-3 text-center">Frekuensi</th>
                            <th class="py-3 px-3 text-center">Total / Rata Menit</th>
                            <th class="py-3 px-3 text-center">Peringatan / Panggilan</th>
                            <th class="py-3 px-3 text-center">Terakhir Terlambat</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($ranking)): ?>
                            <tr><td colspan="8" class="py-12 text-center text-slate-400">Belum ada data rekap keterlambatan.</td></tr>
                        <?php else: foreach ($ranking as $idx => $rk):
                            $ortu = trim((string)($rk['nama_ayah'] ?? ''));
                            if (!empty($rk['nama_ibu'])) {
                                $ortu = $ortu !== '' ? ($ortu . ' / ' . $rk['nama_ibu']) : (string)$rk['nama_ibu'];
                            }
                        ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-3 text-center font-black <?= $idx < 3 ? 'text-rose-600 text-sm' : 'text-slate-400' ?>">#<?= $idx + 1 ?></td>
                                <td class="py-3 px-3">
                                    <div class="font-extrabold text-slate-900"><?= e($rk['nama_siswa']) ?></div>
                                    <div class="text-[11px] text-slate-500">
                                        NISN: <?= e($rk['nisn'] ?: '-') ?>
                                        <?= $ortu !== '' ? (' • Ortu: ' . e($ortu)) : '' ?>
                                    </div>
                                </td>
                                <td class="py-3 px-3 font-bold text-slate-700"><?= e(($rk['unit'] ? $rk['unit'] . ' • ' : '') . $rk['kelas']) ?></td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-black"><?= (int)$rk['total_terlambat'] ?>x</span>
                                </td>
                                <td class="py-3 px-3 text-center font-mono">
                                    <strong><?= (int)$rk['total_menit'] ?>m</strong> <span class="text-slate-400">(rata <?= e($rk['avg_menit']) ?>m)</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-bold"><?= (int)$rk['cnt_peringatan'] ?> Peringatan</span>
                                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-800 font-bold ml-1"><?= (int)$rk['cnt_panggilan'] ?> Panggilan</span>
                                </td>
                                <td class="py-3 px-3 text-center font-semibold text-slate-600"><?= e(KeterlambatanSiswaModel::formatTanggalIndo($rk['terakhir_tanggal'])) ?></td>
                                <td class="py-3 px-3 text-center">
                                    <a href="<?= url('kelola-keterlambatan-siswa?tab=data&q=' . urlencode($rk['nama_siswa'])) ?>"
                                       class="px-3 py-1.5 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold">
                                        Detail →
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ══════════ MODAL 1: CATAT KETERLAMBATAN BARU (LIVE SEARCH SISWA) ══════════ -->
<div id="modalKsCreate" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden my-6">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">⏱️ Catat Keterlambatan Siswa</h3>
                <p class="text-xs text-slate-500">Data langsung tersinkron ke Portal Guru Mobile &amp; Rekap Kesiswaan.</p>
            </div>
            <button type="button" onclick="closeKsCreateModal()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="<?= url('kelola-keterlambatan-siswa/store') ?>" onsubmit="return validateKsCreateForm()" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="return_tab" value="<?= e($activeTab) ?>">
            <input type="hidden" name="siswa_id" id="ks_siswa_id" value="">

            <!-- Live Search Siswa (Wajib pilih dari Data Siswa Real) -->
            <div class="p-3.5 rounded-2xl bg-indigo-50/75 border border-indigo-200 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="ks_siswa_search" class="font-extrabold text-indigo-950">🔍 Cari &amp; Pilih Siswa dari Data Siswa <span class="text-rose-600">*</span></label>
                    <select id="ks_search_unit" onchange="triggerKsSiswaSearch(true)" class="px-2.5 py-1 rounded-lg border border-indigo-200 bg-white text-[11px] font-bold text-indigo-900">
                        <option value="">Semua Unit</option>
                        <option value="PAUD">PAUD</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="SMA">SMA</option>
                    </select>
                </div>
                <div class="relative" id="ks_search_wrap">
                    <input type="text" id="ks_siswa_search" autocomplete="off"
                           onfocus="triggerKsSiswaSearch(true)" oninput="onKsSiswaTyped()"
                           placeholder="Ketik nama siswa, NIS/NISN, atau kelas untuk memilih dari Data Siswa..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-300 bg-white font-semibold outline-none focus:border-indigo-500">
                    <div id="ks_siswa_dropdown" class="hidden absolute left-0 right-0 mt-1 bg-white border border-indigo-200 rounded-2xl shadow-xl max-h-56 overflow-y-auto z-50 divide-y divide-slate-100"></div>
                </div>
                <div id="ks_siswa_selected_info" class="hidden text-[11px] font-bold text-emerald-700"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Siswa (Otomatis dari Data Siswa) *</label>
                    <input type="text" name="nama_siswa" id="ks_nama_siswa" required readonly placeholder="Pilih siswa dari pencarian di atas..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 font-semibold cursor-not-allowed">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelas (Otomatis) *</label>
                    <input type="text" name="kelas" id="ks_kelas" required readonly placeholder="Terisi otomatis"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 font-semibold cursor-not-allowed">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit (Otomatis)</label>
                    <input type="text" name="unit" id="ks_unit" readonly placeholder="Terisi otomatis"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 font-bold cursor-not-allowed">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">NISN (Otomatis)</label>
                    <input type="text" name="nisn" id="ks_nisn" readonly placeholder="Terisi otomatis"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 font-mono cursor-not-allowed">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal *</label>
                    <input type="date" name="tanggal" id="ks_tanggal" value="<?= date('Y-m-d') ?>" required
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jam Datang *</label>
                    <input type="time" name="jam_kedatangan" id="ks_jam" value="<?= date('H:i') ?>" required oninput="autoCalcKsMenit()"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Menit Telat *</label>
                    <input type="number" name="menit_terlambat" id="ks_menit" value="15" min="1" max="360" required
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono font-black text-rose-700">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 mr-1">Cepat:</span>
                <?php foreach ([10, 15, 20, 30, 45, 60] as $qm): ?>
                    <button type="button" onclick="document.getElementById('ks_menit').value='<?= $qm ?>'"
                            class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-700 font-bold text-[10.5px] cursor-pointer">
                        +<?= $qm ?>m
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Alasan Keterlambatan *</label>
                    <input type="text" name="alasan" id="ks_alasan" list="ks_alasan_list" required value="Macet Lalu Lintas"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    <datalist id="ks_alasan_list">
                        <?php foreach (KeterlambatanSiswaModel::ALASAN_PRESETS as $ap): ?>
                            <option value="<?= e($ap) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tindakan / Pembinaan *</label>
                    <input type="text" name="tindakan_pembinaan" id="ks_tindakan" list="ks_tindakan_list" required value="Teguran Lisan & Pembacaan Doa"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                    <datalist id="ks_tindakan_list">
                        <?php foreach (KeterlambatanSiswaModel::TINDAKAN_PRESETS as $tp): ?>
                            <option value="<?= e($tp) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Pembinaan</label>
                    <select name="status" id="ks_status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
                        <?php foreach (KeterlambatanSiswaModel::STATUS_LIST as $st): ?>
                            <option value="<?= e($st) ?>"><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <input type="text" name="catatan" id="ks_catatan" placeholder="Keterangan pembinaan / tindak lanjut..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeKsCreateModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold shadow-sm cursor-pointer">💾 Simpan Catatan</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════ MODAL 2: EDIT / TINDAK LANJUT PEMBINAAN ══════════ -->
<div id="modalKsEdit" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-xl overflow-hidden my-6">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">✏️ Tindak Lanjut &amp; Edit Keterlambatan</h3>
                <p id="ks_edit_sub" class="text-xs text-slate-500">-</p>
            </div>
            <button type="button" onclick="closeKsEditModal()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-800 cursor-pointer">✕</button>
        </div>

        <form method="POST" action="<?= url('kelola-keterlambatan-siswa/update') ?>" class="p-6 space-y-4 text-xs">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="ks_edit_id" value="">
            <input type="hidden" name="return_tab" value="<?= e($activeTab) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" id="ks_edit_tanggal" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jam Datang</label>
                    <input type="time" name="jam_kedatangan" id="ks_edit_jam" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Menit Telat</label>
                    <input type="number" name="menit_terlambat" id="ks_edit_menit" min="1" max="360" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono font-bold">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Status Pembinaan</label>
                <select name="status" id="ks_edit_status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-bold">
                    <?php foreach (KeterlambatanSiswaModel::STATUS_LIST as $st): ?>
                        <option value="<?= e($st) ?>"><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Keterlambatan</label>
                <input type="text" name="alasan" id="ks_edit_alasan" list="ks_alasan_list" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Tindakan / Pembinaan</label>
                <input type="text" name="tindakan_pembinaan" id="ks_edit_tindakan" list="ks_tindakan_list" required class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan Pembinaan</label>
                <textarea name="catatan" id="ks_edit_catatan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeKsEditModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-extrabold cursor-pointer">💾 Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════ MODAL 3: CETAK LAPORAN BULANAN PER KELAS (F4 + GRAFIK PERSENTASE) ══════════ -->
<div id="modalKsF4" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-4 bg-slate-950/60 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden my-6">
        <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-indigo-950">📊 Cetak Laporan Bulanan Per Kelas (F4)</h3>
                <p class="text-xs text-indigo-700">Format kertas Folio F4 (215 × 330 mm) lengkap dengan grafik persentase &amp; daftar siswa ≥ 3x terlambat.</p>
            </div>
            <button type="button" onclick="closeKsF4Modal()" class="w-8 h-8 rounded-xl bg-white border border-indigo-200 text-slate-500 hover:text-slate-800 cursor-pointer">✕</button>
        </div>

        <form method="GET" action="<?= url('kelola-keterlambatan-siswa/cetak-bulanan') ?>" target="_blank" class="p-6 space-y-4 text-xs">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Bulan Laporan *</label>
                    <select name="bulan" id="ks_f4_bulan" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-bold">
                        <?php for ($mIdx = 1; $mIdx <= 12; $mIdx++): ?>
                            <option value="<?= $mIdx ?>" <?= (int)date('n') === $mIdx ? 'selected' : '' ?>><?= e(KeterlambatanSiswaModel::getBulanNama($mIdx)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahun *</label>
                    <select name="tahun" id="ks_f4_tahun" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-bold">
                        <?php for ($yIdx = (int)date('Y') - 2; $yIdx <= (int)date('Y') + 1; $yIdx++): ?>
                            <option value="<?= $yIdx ?>" <?= (int)date('Y') === $yIdx ? 'selected' : '' ?>><?= $yIdx ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit Sekolah</label>
                    <select name="unit" id="ks_f4_unit" onchange="refreshKsF4KelasOptions()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-bold">
                        <option value="">Semua Unit</option>
                        <option value="PAUD">PAUD</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="SMA">SMA</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelas (Dari Data Siswa Real)</label>
                    <select name="kelas" id="ks_f4_kelas" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white font-bold">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasOptions as $ko): ?>
                            <option value="<?= e($ko) ?>"><?= e($ko) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 leading-relaxed">
                <strong>Isi Laporan F4:</strong> Kop surat resmi unit, ringkasan persentase siswa tepat waktu vs terlambat, <strong>grafik donat &amp; batang persentase</strong>, daftar peringatan khusus siswa <strong>≥ 3x terlambat</strong>, rekap per siswa, rincian harian, serta kolom tanda tangan Kepala Sekolah &amp; Wali Kelas.
            </div>

            <div class="pt-2 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeKsF4Modal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold cursor-pointer">🖨️ Buka &amp; Cetak F4</button>
            </div>
        </form>
    </div>
</div>

<script>
var KS_KELAS_BY_UNIT = <?= json_encode($kelasByUnit ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
var KS_ALL_KELAS = <?= json_encode($kelasOptions ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;

function openKsF4Modal() {
    var m = document.getElementById('modalKsF4');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    refreshKsF4KelasOptions();
}
function closeKsF4Modal() {
    var m = document.getElementById('modalKsF4');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}
function refreshKsF4KelasOptions() {
    var uEl = document.getElementById('ks_f4_unit');
    var kEl = document.getElementById('ks_f4_kelas');
    if (!kEl) return;
    var u = uEl ? uEl.value : '';
    var list = (u && KS_KELAS_BY_UNIT && Array.isArray(KS_KELAS_BY_UNIT[u])) ? KS_KELAS_BY_UNIT[u] : KS_ALL_KELAS;
    var prev = kEl.value;
    var html = '<option value="">Semua Kelas' + (u ? (' Unit ' + ksEsc(u)) : '') + '</option>';
    (list || []).forEach(function (cls) {
        html += '<option value="' + ksEsc(cls) + '"' + (cls === prev ? ' selected' : '') + '>' + ksEsc(cls) + '</option>';
    });
    kEl.innerHTML = html;
}

var ksSearchTimer = null;
var ksSearchItems = [];
var ksSearchSeq = 0;

function ksEsc(str) {
    return String(str || '').replace(/[&<>"']/g, function (s) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
    });
}

function openKsCreateModal() {
    var m = document.getElementById('modalKsCreate');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    setTimeout(function () {
        var s = document.getElementById('ks_siswa_search');
        if (s) s.focus();
    }, 100);
}
function closeKsCreateModal() {
    var m = document.getElementById('modalKsCreate');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}

function autoCalcKsMenit() {
    var jam = document.getElementById('ks_jam')?.value || '';
    var parts = jam.split(':');
    if (parts.length < 2) return;
    var totalMin = (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10);
    var masukMin = (7 * 60) + 15; // 07:15
    if (totalMin > masukMin) {
        document.getElementById('ks_menit').value = String(totalMin - masukMin);
    }
}

function onKsSiswaTyped() {
    document.getElementById('ks_siswa_id').value = '';
    document.getElementById('ks_nama_siswa').value = '';
    document.getElementById('ks_kelas').value = '';
    document.getElementById('ks_unit').value = '';
    document.getElementById('ks_nisn').value = '';
    var infoEl = document.getElementById('ks_siswa_selected_info');
    if (infoEl) infoEl.classList.add('hidden');
    triggerKsSiswaSearch(false);
}

function validateKsCreateForm() {
    var sid = (document.getElementById('ks_siswa_id')?.value || '').trim();
    if (!sid || parseInt(sid, 10) <= 0) {
        alert('Silakan cari dan klik nama siswa dari daftar Data Siswa terlebih dahulu.');
        document.getElementById('ks_siswa_search')?.focus();
        return false;
    }
    return true;
}

function triggerKsSiswaSearch(immediate) {
    if (ksSearchTimer) clearTimeout(ksSearchTimer);
    ksSearchTimer = setTimeout(runKsSiswaSearch, immediate ? 40 : 220);
}

async function runKsSiswaSearch() {
    var q = (document.getElementById('ks_siswa_search')?.value || '').trim();
    var unit = (document.getElementById('ks_search_unit')?.value || '').trim();
    var dd = document.getElementById('ks_siswa_dropdown');
    if (!dd) return;

    var seq = ++ksSearchSeq;
    dd.innerHTML = '<div class="px-3.5 py-2.5 text-slate-400">Mencari siswa...</div>';
    dd.classList.remove('hidden');

    try {
        var res = await fetch('<?= url('kelola-keterlambatan-siswa/api/search-siswa') ?>?q=' + encodeURIComponent(q) + '&unit=' + encodeURIComponent(unit), { cache: 'no-store' });
        var json = await res.json();
        if (seq !== ksSearchSeq) return;
        var items = (json && json.success && Array.isArray(json.items)) ? json.items : [];
        ksSearchItems = items;
        if (!items.length) {
            dd.innerHTML = '<div class="px-3.5 py-2.5 text-slate-500">Siswa tidak ditemukan.</div>';
            return;
        }
        dd.innerHTML = items.map(function (it, idx) {
            return '<button type="button" onclick="selectKsSiswa(' + idx + ')" class="w-full text-left px-3.5 py-2 hover:bg-indigo-50 cursor-pointer block">'
                + '<div class="font-extrabold text-slate-900">' + ksEsc(it.nama_siswa) + ' <span class="text-indigo-700 font-bold">(' + ksEsc(it.unit) + ' • ' + ksEsc(it.kelas) + ')</span></div>'
                + '<div class="text-[10.5px] text-slate-500">NISN: ' + ksEsc(it.nisn || '-') + (it.nama_ortu ? (' • Ortu: ' + ksEsc(it.nama_ortu)) : '') + '</div>'
                + '</button>';
        }).join('');
    } catch (e) {
        if (seq !== ksSearchSeq) return;
        dd.innerHTML = '<div class="px-3.5 py-2.5 text-rose-600">Gagal memuat data siswa.</div>';
    }
}

function selectKsSiswa(idx) {
    var it = ksSearchItems[idx];
    if (!it) return;
    document.getElementById('ks_siswa_dropdown')?.classList.add('hidden');
    document.getElementById('ks_siswa_search').value = it.nama_siswa || '';
    document.getElementById('ks_siswa_id').value = it.id || '';
    document.getElementById('ks_nama_siswa').value = it.nama_siswa || '';
    document.getElementById('ks_kelas').value = it.kelas || '';
    document.getElementById('ks_nisn').value = it.nisn || '';
    if (it.unit) document.getElementById('ks_unit').value = it.unit;

    var infoEl = document.getElementById('ks_siswa_selected_info');
    if (infoEl) {
        infoEl.classList.remove('hidden');
        infoEl.textContent = '✓ Terpilih: ' + it.nama_siswa + ' (' + (it.unit || '-') + ' • ' + (it.kelas || '-') + ')' + (it.nama_ortu ? (' • Orang Tua: ' + it.nama_ortu) : '');
    }
}

function openKsEditModal(row) {
    if (!row) return;
    document.getElementById('ks_edit_id').value = row.id || '';
    document.getElementById('ks_edit_sub').textContent = (row.nama_siswa || '') + ' (' + (row.kelas || '') + ') • ' + (row.kode_keterlambatan || '');
    document.getElementById('ks_edit_tanggal').value = row.tanggal || '';
    document.getElementById('ks_edit_jam').value = String(row.jam_kedatangan || '07:30').slice(0, 5);
    document.getElementById('ks_edit_menit').value = row.menit_terlambat || 15;
    document.getElementById('ks_edit_status').value = row.status || 'Selesai Dibina';
    document.getElementById('ks_edit_alasan').value = row.alasan || '';
    document.getElementById('ks_edit_tindakan').value = row.tindakan_pembinaan || '';
    document.getElementById('ks_edit_catatan').value = row.catatan || '';

    var m = document.getElementById('modalKsEdit');
    if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
}
function closeKsEditModal() {
    var m = document.getElementById('modalKsEdit');
    if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
}

document.addEventListener('click', function (ev) {
    var wrap = document.getElementById('ks_search_wrap');
    var dd = document.getElementById('ks_siswa_dropdown');
    if (wrap && dd && !wrap.contains(ev.target)) {
        dd.classList.add('hidden');
    }
});
</script>
