<?php
/**
 * Portal Mobile — Rekap Tilawah Al-Qur'an & Capaian Ibadah Bulanan
 */
$st = $stats ?? [];
$tilawahPct    = (float)($st['tilawah_pct'] ?? 0);
$tilawahDays   = (int)($st['tilawah_days'] ?? 0);
$weekDays      = (int)($st['week_tilawah_days'] ?? 0);
$weekDayNum    = max(1, (int)($st['week_day_num'] ?? 1));
$weekPct       = (float)($st['week_tilawah_pct'] ?? 0);
$totalDurSec   = (int)($st['total_duration_sec'] ?? 0);
$streak        = (int)($st['streak'] ?? 0);
$sholatPct     = (float)($st['sholat_pct'] ?? 0);
$dzikirPct     = (float)($st['dzikir_pct'] ?? 0);
$tadabburPct   = (float)($st['tadabbur_pct'] ?? 0);
$qlDone        = (int)($st['ql_weeks_done'] ?? 0);
$qlTotal       = max(1, (int)($st['ql_weeks_total'] ?? 1));
$qlPct         = (float)($st['ql_pct'] ?? 0);
$overallPct    = (float)($st['overall_ibadah_pct'] ?? 0);

$formatDurasi = function (int $sec): string {
    if ($sec <= 0) return '0 mnt';
    $jam = intdiv($sec, 3600);
    $mnt = intdiv($sec % 3600, 60);
    if ($jam > 0) {
        return $jam . 'j ' . $mnt . 'm';
    }
    if ($mnt > 0) {
        return $mnt . ' mnt';
    }
    return $sec . ' dtk';
};

$hariIndo = [1=>'Sen',2=>'Sel',3=>'Rab',4=>'Kam',5=>'Jum',6=>'Sab',7=>'Aha'];
$bulanSingkat = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
$formatTanggalPendek = function (string $tgl) use ($hariIndo, $bulanSingkat): string {
    $ts = strtotime($tgl);
    if (!$ts) return $tgl;
    $h = $hariIndo[(int)date('N', $ts)] ?? '';
    $d = date('d', $ts);
    $b = $bulanSingkat[(int)date('n', $ts)] ?? '';
    $y = date('Y', $ts);
    return "{$h}, {$d} {$b} {$y}";
};

$ibadahItems = [
    [
        'label' => 'Sholat 5 Waktu',
        'icon'  => '🕌',
        'pct'   => $sholatPct,
        'sub'   => 'Rata-rata harian bulan ini',
        'bar'   => 'bg-primary-500',
        'badge' => 'bg-primary-50 text-primary-700',
    ],
    [
        'label' => 'Tilawah Al-Qur\'an',
        'icon'  => '📖',
        'pct'   => $tilawahPct,
        'sub'   => "{$tilawahDays} dari " . (int)($elapsedDays ?? 0) . " hari",
        'bar'   => 'bg-emerald-500',
        'badge' => 'bg-emerald-50 text-emerald-700',
    ],
    [
        'label' => 'Dzikir (Istighfar & Sholawat)',
        'icon'  => '📿',
        'pct'   => $dzikirPct,
        'sub'   => 'Rata-rata harian bulan ini',
        'bar'   => 'bg-purple-500',
        'badge' => 'bg-purple-50 text-purple-700',
    ],
    [
        'label' => 'Tadabbur & Tadzkirah',
        'icon'  => '💡',
        'pct'   => $tadabburPct,
        'sub'   => 'Rata-rata harian bulan ini',
        'bar'   => 'bg-amber-500',
        'badge' => 'bg-amber-50 text-amber-700',
    ],
    [
        'label' => 'Qiyamul Lail (Pekanan)',
        'icon'  => '🌌',
        'pct'   => $qlPct,
        'sub'   => "{$qlDone} dari {$qlTotal} pekan tercapai",
        'bar'   => 'bg-indigo-600',
        'badge' => 'bg-indigo-50 text-indigo-700',
    ],
];
?>

<!-- Sticky Header -->
<div class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-100 px-4 py-3 flex items-center justify-between gap-2">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce shrink-0">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <div class="min-w-0">
            <h1 class="text-sm font-extrabold text-slate-800 leading-tight truncate">Rekap Tilawah &amp; Ibadah</h1>
            <p class="text-[11px] text-slate-500 truncate"><?= e($teacher['name'] ?? 'Pegawai') ?></p>
        </div>
    </div>
    <a href="<?= url('mobile/quran') ?>" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-[11px] font-bold flex items-center gap-1 shadow-xs press-bounce shrink-0">
        <span>📖</span> Baca Qur'an
    </a>
</div>

<div class="p-4 space-y-4 pb-24">

    <!-- Month Navigation -->
    <div class="bg-white rounded-2xl p-2 shadow-2xs border border-slate-100 flex items-center justify-between gap-2">
        <a href="<?= url('mobile/rekap-tilawah?bulan=' . urlencode($prevBulan ?? '')) ?>" class="w-9 h-9 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
        </a>
        <div class="text-center">
            <div class="text-xs font-extrabold text-slate-800"><?= e($bulanLabel ?? date('F Y')) ?></div>
            <div class="text-[10px] text-slate-500">Periode <?= (int)($elapsedDays ?? 0) ?> / <?= (int)($daysInMonth ?? 30) ?> hari berjalan</div>
        </div>
        <a href="<?= url('mobile/rekap-tilawah?bulan=' . urlencode($nextBulan ?? '')) ?>" class="w-9 h-9 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </a>
    </div>

    <!-- Hero Card: Konsistensi Tilawah Bulan Ini -->
    <div class="bg-gradient-to-br from-emerald-600 via-emerald-700 to-teal-800 rounded-3xl p-4 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-28 h-28 rounded-full bg-white/10 pointer-events-none"></div>
        <div class="relative z-10 space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-emerald-50">
                        📖 Konsistensi Tilawah
                    </span>
                    <div class="flex items-baseline gap-2 mt-1.5">
                        <span class="text-3xl font-black tracking-tight"><?= rtrim(rtrim(number_format($tilawahPct, 1), '0'), '.') ?>%</span>
                        <span class="text-xs text-emerald-100 font-semibold"><?= $tilawahDays ?> / <?= (int)($elapsedDays ?? 0) ?> hari</span>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-[10px] text-emerald-100">Total Ibadah</div>
                    <div class="text-lg font-black"><?= rtrim(rtrim(number_format($overallPct, 1), '0'), '.') ?>%</div>
                </div>
            </div>

            <div class="w-full h-2 bg-black/20 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-300 rounded-full transition-all duration-300" style="width: <?= min(100, max(0, $tilawahPct)) ?>%;"></div>
            </div>

            <?php if (!empty($userBookmark) && !empty($userBookmark['surah_name'])): ?>
                <div class="bg-white/12 border border-white/15 rounded-2xl p-2.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] text-emerald-100 font-semibold">Terakhir Dibaca</div>
                        <div class="text-xs font-extrabold truncate">
                            QS. <?= e($userBookmark['surah_name']) ?> : Ayat <?= (int)($userBookmark['ayat_number'] ?? 1) ?>
                        </div>
                    </div>
                    <a href="<?= url('mobile/quran') ?>" class="px-2.5 py-1.5 rounded-xl bg-white text-emerald-700 text-[10px] font-extrabold shrink-0 press-bounce">
                        Lanjut &rarr;
                    </a>
                </div>
            <?php else: ?>
                <div class="bg-white/12 border border-white/15 rounded-2xl p-2.5 flex items-center justify-between gap-2">
                    <div class="text-[11px] text-emerald-50">Belum ada penanda terakhir baca Al-Qur'an.</div>
                    <a href="<?= url('mobile/quran') ?>" class="px-2.5 py-1.5 rounded-xl bg-white text-emerald-700 text-[10px] font-extrabold shrink-0 press-bounce">
                        Mulai Baca
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4 Quick Stat Cards -->
    <div class="grid grid-cols-2 gap-2.5">
        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-2xs">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Pekan Ini</div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-lg font-black text-slate-800"><?= rtrim(rtrim(number_format($weekPct, 1), '0'), '.') ?>%</span>
                <span class="text-[11px] font-bold text-emerald-600"><?= $weekDays ?>/<?= $weekDayNum ?> hr</span>
            </div>
            <div class="w-full h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: <?= min(100, max(0, $weekPct)) ?>%;"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-2xs">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Streak Beruntun</div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-lg font-black text-amber-600"><?= $streak ?> Hari</span>
                <span class="text-base">🔥</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 truncate">Tilawah berturut-turut</div>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-2xs">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Total Durasi Baca</div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-lg font-black text-primary-700"><?= e($formatDurasi($totalDurSec)) ?></span>
                <span class="text-base">⏱️</span>
            </div>
            <div class="text-[10px] text-slate-500 mt-1 truncate">Tercatat bulan ini</div>
        </div>

        <div class="bg-white rounded-2xl p-3 border border-slate-100 shadow-2xs">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Qiyamul Lail</div>
            <div class="flex items-baseline justify-between mt-1">
                <span class="text-lg font-black text-indigo-700"><?= rtrim(rtrim(number_format($qlPct, 1), '0'), '.') ?>%</span>
                <span class="text-[11px] font-bold text-indigo-600"><?= $qlDone ?>/<?= $qlTotal ?> pkn</span>
            </div>
            <div class="w-full h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden">
                <div class="h-full bg-indigo-600 rounded-full" style="width: <?= min(100, max(0, $qlPct)) ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- Rekap Persentase Seluruh Item Ibadah Bulan Ini -->
    <div class="bg-white rounded-3xl p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Persentase Ibadah Bulanan</h2>
                <p class="text-[11px] text-slate-500">Rekap seluruh mutaba'ah <?= e($bulanLabel ?? '') ?></p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-black bg-primary-50 text-primary-700 border border-primary-100">
                <?= rtrim(rtrim(number_format($overallPct, 1), '0'), '.') ?>%
            </span>
        </div>

        <div class="space-y-2.5">
            <?php foreach ($ibadahItems as $item): ?>
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-sm shrink-0"><?= $item['icon'] ?></span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate"><?= e($item['label']) ?></div>
                                <div class="text-[10px] text-slate-400 truncate"><?= e($item['sub']) ?></div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold shrink-0 <?= $item['badge'] ?>">
                            <?= rtrim(rtrim(number_format($item['pct'], 1), '0'), '.') ?>%
                        </span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full <?= $item['bar'] ?>" style="width: <?= min(100, max(0, $item['pct'])) ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Kalender Visual Tilawah & Qiyamul Lail -->
    <div class="bg-white rounded-3xl p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Kalender Tilawah</h2>
                <p class="text-[11px] text-slate-500">Hijau = Tilawah • Titik Ungu = Qiyamul Lail</p>
            </div>
        </div>

        <div class="grid grid-cols-7 gap-1.5 text-center">
            <?php foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Aha'] as $dh): ?>
                <div class="text-[10px] font-bold text-slate-400 pb-1"><?= $dh ?></div>
            <?php endforeach; ?>

            <?php
            $pad = max(0, (int)($firstDow ?? 1) - 1);
            for ($i = 0; $i < $pad; $i++): ?>
                <div class="h-9"></div>
            <?php endfor; ?>

            <?php foreach (($calendarDays ?? []) as $cd):
                $isDone   = !empty($cd['done']);
                $isQl     = !empty($cd['ql_done']);
                $isToday  = !empty($cd['is_today']);
                $isFuture = !empty($cd['is_future']);

                $cellCls = 'bg-slate-50 text-slate-500 border-slate-100';
                if ($isDone) {
                    $cellCls = 'bg-emerald-500 text-white border-emerald-600 shadow-2xs';
                } elseif ($isFuture) {
                    $cellCls = 'bg-slate-50/50 text-slate-300 border-transparent';
                }
                if ($isToday) {
                    $cellCls .= ' ring-2 ring-primary-500 ring-offset-1';
                }
            ?>
                <div title="<?= e($cd['tanggal']) ?><?= $isDone ? ' • Tilawah ✓' : '' ?><?= $isQl ? ' • Qiyamul Lail ✓' : '' ?>"
                     class="h-9 rounded-xl border flex flex-col items-center justify-center relative <?= $cellCls ?>">
                    <span class="text-[11px] font-extrabold leading-none"><?= (int)$cd['day'] ?></span>
                    <?php if ($isDone): ?>
                        <span class="text-[8px] leading-none mt-0.5 opacity-90">✓</span>
                    <?php endif; ?>
                    <?php if ($isQl): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 ring-1 ring-white absolute top-1 right-1" title="Qiyamul Lail"></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Riwayat Log Tilawah Bulan Ini -->
    <div class="bg-white rounded-3xl p-4 border border-slate-100 shadow-2xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-800">Riwayat Tilawah</h2>
                <p class="text-[11px] text-slate-500"><?= count($tilawahLogs ?? []) ?> catatan di <?= e($bulanLabel ?? '') ?></p>
            </div>
            <a href="<?= url('mobile/hafalan-quran') ?>" class="text-[11px] font-bold text-emerald-700 hover:underline">
                Setoran Hafalan &rarr;
            </a>
        </div>

        <?php if (empty($tilawahLogs)): ?>
            <div class="text-center py-6 bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-2">
                <div class="text-2xl">📖</div>
                <p class="text-xs font-bold text-slate-600">Belum ada catatan tilawah bulan ini</p>
                <p class="text-[11px] text-slate-400 px-4">Centang Tilawah di Beranda atau baca Al-Qur'an Digital minimal 2 menit untuk tercatat otomatis.</p>
                <a href="<?= url('mobile/quran') ?>" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold press-bounce mt-1">
                    Mulai Tilawah Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($tilawahLogs as $log): ?>
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center text-sm shrink-0">
                                📖
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate"><?= e($log['surah'] ?? 'Tilawah Al-Qur\'an Harian') ?></div>
                                <div class="text-[10px] text-slate-500 flex items-center gap-1.5">
                                    <span><?= e($formatTanggalPendek((string)($log['tanggal'] ?? ''))) ?></span>
                                    <?php if (!empty($log['duration_seconds'])): ?>
                                        <span>•</span>
                                        <span class="text-emerald-700 font-semibold">⏱️ <?= e($formatDurasi((int)$log['duration_seconds'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                            100% ✓
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>
