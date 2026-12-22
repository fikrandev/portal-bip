<?php
/**
 * Portal Mobile — Rekap Kehadiran BPI (Bina Pribadi Islami / Kelompok UPA)
 */
$st = $stats ?? [];
$total  = (int)($st['total'] ?? 0);
$hadir  = (int)($st['hadir'] ?? 0);
$izin   = (int)($st['izin'] ?? 0);
$sakit  = (int)($st['sakit'] ?? 0);
$alpa   = (int)($st['alpa'] ?? 0);
$persen = (float)($st['persen'] ?? 0);

$yr = $allTimeStats ?? ['total' => 0, 'hadir' => 0, 'persen' => 0];
$yrTotal  = (int)($yr['total'] ?? 0);
$yrHadir  = (int)($yr['hadir'] ?? 0);
$yrPersen = (float)($yr['persen'] ?? 0);

$fmtPct = static function (float $val): string {
    return rtrim(rtrim(number_format($val, 1), '0'), '.') . '%';
};

$hariIndo = [1=>'Sen',2=>'Sel',3=>'Rab',4=>'Kam',5=>'Jum',6=>'Sab',7=>'Aha'];
$bulanSingkat = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
$fmtTgl = static function (?string $tgl) use ($hariIndo, $bulanSingkat): string {
    if (empty($tgl)) return '-';
    $ts = strtotime($tgl);
    if (!$ts) return (string)$tgl;
    return ($hariIndo[(int)date('N', $ts)] ?? '') . ', ' . date('d', $ts) . ' ' . ($bulanSingkat[(int)date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
};

$periodeLabel = match ($preset ?? 'bulan') {
    'semua'  => 'Seluruh Riwayat',
    'tahun'  => 'Tahun ' . date('Y'),
    '3bulan' => '3 Bulan Terakhir',
    'custom' => ($startDate ? date('d/m/Y', strtotime($startDate)) : '-') . ' s.d. ' . ($endDate ? date('d/m/Y', strtotime($endDate)) : '-'),
    default  => ($bulanSingkat[(int)date('n')] ?? date('M')) . ' ' . date('Y'),
};

$statusBadge = static function (string $status): array {
    return match (strtolower(trim($status))) {
        'hadir' => ['bg-emerald-50 text-emerald-700 border-emerald-200', '✓ Hadir'],
        'izin'  => ['bg-sky-50 text-sky-700 border-sky-200', 'Izin'],
        'sakit' => ['bg-amber-50 text-amber-700 border-amber-200', 'Sakit'],
        'alpa'  => ['bg-rose-50 text-rose-700 border-rose-200', 'Alpa'],
        default => ['bg-slate-50 text-slate-600 border-slate-200', $status ?: '-'],
    };
};

$pctColorCls = $persen >= 80 ? 'text-emerald-300' : ($persen >= 60 ? 'text-amber-200' : 'text-rose-200');
?>

<!-- Sticky Header -->
<div class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-100 px-4 py-3 flex items-center justify-between gap-2">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce shrink-0">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div class="min-w-0">
            <h1 class="text-sm font-extrabold text-slate-800 leading-tight truncate">Rekap Kehadiran BPI</h1>
            <p class="text-[11px] text-slate-500 truncate"><?= e($teacher['name'] ?? 'Pegawai') ?></p>
        </div>
    </div>
    <a href="<?= url('mobile/rekap-tilawah') ?>" class="px-2.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold flex items-center gap-1 press-bounce shrink-0">
        <span>📖</span> Tilawah
    </a>
</div>

<div class="p-4 space-y-4 pb-24">

    <!-- Preset Periode & Filter Tanggal Mulai - Selesai -->
    <div class="bg-white rounded-3xl p-3.5 border border-slate-100 shadow-2xs space-y-2.5">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <?php
            $presets = [
                'bulan'  => 'Bulan Ini',
                '3bulan' => '3 Bulan',
                'tahun'  => 'Tahun ' . date('Y'),
                'semua'  => 'Semua',
            ];
            foreach ($presets as $key => $label):
                $active = (($preset ?? 'bulan') === $key);
            ?>
                <a href="<?= url('mobile/rekap-bpi?periode=' . $key) ?>"
                   class="px-3 py-1.5 rounded-xl text-[11px] font-bold shrink-0 transition-all press-bounce <?= $active ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 border border-slate-200/80 hover:bg-slate-100' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="<?= url('mobile/rekap-bpi') ?>" class="grid grid-cols-12 gap-2 items-end">
            <div class="col-span-5">
                <label class="block text-[10px] font-bold text-slate-400 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= e($startDate ?: date('Y-m-01')) ?>"
                       class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
            </div>
            <div class="col-span-5">
                <label class="block text-[10px] font-bold text-slate-400 mb-1">Tanggal Selesai</label>
                <input type="date" name="end_date" value="<?= e($endDate ?: date('Y-m-t')) ?>"
                       class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
            </div>
            <div class="col-span-2">
                <button type="submit" class="w-full py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold press-bounce shadow-2xs flex items-center justify-center" title="Terapkan Filter">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Hero Card Persentase Kehadiran BPI -->
    <div class="bg-gradient-to-br from-emerald-600 via-teal-700 to-cyan-800 rounded-3xl p-4 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-28 h-28 rounded-full bg-white/10 pointer-events-none"></div>
        <div class="relative z-10 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-emerald-50">
                        🤝 Kehadiran BPI • <?= e($periodeLabel) ?>
                    </span>
                    <div class="flex items-baseline gap-2 mt-1.5">
                        <span class="text-3xl font-black tracking-tight <?= $pctColorCls ?>"><?= $fmtPct($persen) ?></span>
                        <span class="text-xs text-emerald-100 font-semibold"><?= $hadir ?> / <?= $total ?> pertemuan</span>
                    </div>
                </div>
                <div class="text-right bg-white/12 border border-white/15 rounded-2xl px-2.5 py-1.5 shrink-0">
                    <div class="text-[9.5px] text-emerald-100">Tahun <?= date('Y') ?></div>
                    <div class="text-sm font-black leading-tight"><?= $fmtPct($yrPersen) ?></div>
                    <div class="text-[9px] text-emerald-100/90"><?= $yrHadir ?>/<?= $yrTotal ?> hadir</div>
                </div>
            </div>

            <div class="w-full h-2 bg-black/20 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-300 rounded-full transition-all duration-300" style="width: <?= min(100, max(0, $persen)) ?>%;"></div>
            </div>

            <!-- 4 Status Mini Grid -->
            <div class="grid grid-cols-4 gap-1.5 pt-0.5">
                <div class="bg-white/12 rounded-xl py-2 px-1.5 text-center border border-white/10">
                    <div class="text-sm font-black leading-none"><?= $hadir ?></div>
                    <div class="text-[9.5px] text-emerald-100 mt-1 font-semibold">Hadir</div>
                </div>
                <div class="bg-white/12 rounded-xl py-2 px-1.5 text-center border border-white/10">
                    <div class="text-sm font-black leading-none"><?= $izin ?></div>
                    <div class="text-[9.5px] text-sky-100 mt-1 font-semibold">Izin</div>
                </div>
                <div class="bg-white/12 rounded-xl py-2 px-1.5 text-center border border-white/10">
                    <div class="text-sm font-black leading-none"><?= $sakit ?></div>
                    <div class="text-[9.5px] text-amber-100 mt-1 font-semibold">Sakit</div>
                </div>
                <div class="bg-white/12 rounded-xl py-2 px-1.5 text-center border border-white/10">
                    <div class="text-sm font-black leading-none"><?= $alpa ?></div>
                    <div class="text-[9.5px] text-rose-200 mt-1 font-semibold">Alpa</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Kelompok UPA Anda -->
    <div class="bg-white rounded-3xl p-4 border border-slate-100 shadow-2xs space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-1.5">
                <span>👥</span> Kelompok UPA Anda
            </h2>
            <span class="text-[10px] font-bold text-slate-400"><?= count($myKelompokList ?? []) ?> kelompok</span>
        </div>

        <?php if (empty($myKelompokList)): ?>
            <div class="bg-slate-50 rounded-2xl p-3 border border-dashed border-slate-200 text-center">
                <p class="text-xs font-bold text-slate-600">Anda belum tergabung di Kelompok UPA aktif</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Hubungi admin BPI Guru untuk penempatan Kelompok UPA.</p>
            </div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($myKelompokList as $kel): ?>
                    <div class="rounded-2xl p-3 bg-emerald-50/50 border border-emerald-100 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs font-extrabold text-slate-800 truncate"><?= e($kel['nama_kelompok'] ?? '-') ?></div>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold shrink-0 <?= in_array(($kel['peran'] ?? ''), ['Ketua UPA', 'Pembina UPA'], true) ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                <?= e($kel['peran'] ?? 'Anggota') ?>
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-600 flex flex-wrap gap-x-3 gap-y-1">
                            <span>🕌 Pembina: <strong><?= e($kel['pembina_display'] ?? '-') ?></strong></span>
                            <span>👑 Ketua: <strong><?= e($kel['ketua_display'] ?? 'Belum ditentukan') ?></strong></span>
                            <?php if (!empty($kel['jadwal_hari']) || !empty($kel['jadwal_waktu'])): ?>
                                <span>🗓️ <?= e(trim(($kel['jadwal_hari'] ?? '') . ' ' . ($kel['jadwal_waktu'] ?? ''))) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($kel['lokasi'])): ?>
                                <span>📍 <?= e($kel['lokasi']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Jika Pembina UPA: Rekap Kehadiran Anggota Kelompok Binaan -->
    <?php if (!empty($binaanRekap)): ?>
        <?php foreach ($binaanRekap as $bin):
            $kInfo = $bin['kelompok'];
            $anggotaList = $bin['anggota'] ?? [];
            $avgPct = (float)($bin['avg_persen'] ?? 0);
        ?>
            <div class="bg-white rounded-3xl p-4 border border-indigo-100 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold text-slate-800 truncate">📋 Binaan: <?= e($kInfo['nama_kelompok'] ?? '') ?></h2>
                        <p class="text-[11px] text-slate-500"><?= count($anggotaList) ?> anggota • <?= e($periodeLabel) ?></p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-black bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                        <?= $fmtPct($avgPct) ?>
                    </span>
                </div>

                <?php if (empty($anggotaList)): ?>
                    <p class="text-xs text-slate-400 text-center py-3">Belum ada anggota di kelompok ini.</p>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($anggotaList as $ag):
                            $aPct = (float)$ag['persen'];
                            $aBar = $aPct >= 80 ? 'bg-emerald-500' : ($aPct >= 60 ? 'bg-amber-500' : 'bg-rose-500');
                            $aBdg = $aPct >= 80 ? 'bg-emerald-50 text-emerald-700' : ($aPct >= 60 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700');
                        ?>
                            <div class="py-2.5 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 truncate"><?= e($ag['nama_tampil']) ?></div>
                                        <div class="text-[10px] text-slate-500">
                                            H: <strong class="text-emerald-700"><?= $ag['hadir'] ?></strong> •
                                            I: <strong class="text-sky-700"><?= $ag['izin'] ?></strong> •
                                            S: <strong class="text-amber-700"><?= $ag['sakit'] ?></strong> •
                                            A: <strong class="text-rose-700"><?= $ag['alpa'] ?></strong>
                                            (<?= $ag['total'] ?>x)
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-extrabold shrink-0 <?= $aBdg ?>">
                                        <?= $fmtPct($aPct) ?>
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full <?= $aBar ?>" style="width: <?= min(100, max(0, $aPct)) ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Riwayat Pertemuan & Kehadiran BPI Pribadi -->
    <div class="bg-white rounded-3xl p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Riwayat Pertemuan BPI</h2>
                <p class="text-[11px] text-slate-500"><?= count($absensiLogs ?? []) ?> catatan pada <?= e($periodeLabel) ?></p>
            </div>
        </div>

        <?php if (empty($absensiLogs)): ?>
            <div class="text-center py-7 bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-1.5">
                <div class="text-2xl">🤝</div>
                <p class="text-xs font-bold text-slate-600">Belum ada data kehadiran BPI pada periode ini</p>
                <p class="text-[11px] text-slate-400 px-4">Coba pilih rentang tanggal lain atau klik <strong>Semua</strong> untuk melihat seluruh riwayat.</p>
                <?php if (($preset ?? '') !== 'semua'): ?>
                    <a href="<?= url('mobile/rekap-bpi?periode=semua') ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-[11px] font-bold press-bounce mt-1">
                        Lihat Semua Riwayat
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($absensiLogs as $log):
                    [$cls, $lbl] = $statusBadge((string)($log['status'] ?? ''));
                    $materi = trim((string)($log['materi'] ?? '')) ?: 'Pertemuan Rutin BPI';
                    $kelNama = trim((string)($log['nama_kelompok'] ?? ''));
                    $pemateri = trim((string)($log['pemateri'] ?? ''));
                    $lokasi = trim((string)($log['pertemuan_lokasi'] ?? ''));
                    $catatan = trim((string)($log['catatan'] ?? ''));
                ?>
                    <div class="py-3 flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-0.5">
                            <div class="text-xs font-extrabold text-slate-800 leading-snug"><?= e($materi) ?></div>
                            <div class="text-[10.5px] text-slate-500 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span class="font-semibold text-slate-600">📅 <?= e($fmtTgl((string)($log['tanggal'] ?? ''))) ?></span>
                                <?php if ($kelNama !== ''): ?>
                                    <span>• <?= e($kelNama) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($pemateri !== '' || $lokasi !== ''): ?>
                                <div class="text-[10px] text-slate-400 flex flex-wrap gap-x-2">
                                    <?php if ($pemateri !== ''): ?>
                                        <span>🎤 <?= e($pemateri) ?></span>
                                    <?php endif; ?>
                                    <?php if ($lokasi !== ''): ?>
                                        <span>📍 <?= e($lokasi) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($catatan !== ''): ?>
                                <div class="text-[10px] text-slate-500 italic mt-0.5">Catatan: "<?= e($catatan) ?>"</div>
                            <?php endif; ?>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 <?= $cls ?>">
                            <?= e($lbl) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>
