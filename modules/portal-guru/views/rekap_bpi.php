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
    <div class="flex items-center gap-1.5 shrink-0">
        <?php if (!empty($isKetuaBpi)): ?>
            <button type="button" onclick="openMobileBpiAbsenModal(null, 0)" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-extrabold flex items-center gap-1 press-bounce cursor-pointer shadow-xs">
                <span>+</span> Absen
            </button>
        <?php endif; ?>
        <a href="<?= url('mobile/rekap-tilawah') ?>" class="px-2.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold flex items-center gap-1 press-bounce shrink-0">
            <span>📖</span> Tilawah
        </a>
    </div>
</div>

<div class="p-4 space-y-4 pb-24">

    <?php if (!empty($isKetuaBpi)):
        $ketuaKelNames = implode(' • ', array_map(static fn($g) => (string)($g['nama_kelompok'] ?? ''), $ketuaGroupsData ?? []));
        $totalKetuaAnggota = 0;
        foreach (($ketuaGroupsData ?? []) as $kg) {
            $totalKetuaAnggota += count($kg['anggota'] ?? []);
        }
    ?>
        <!-- Panel Khusus Ketua Kelompok UPA (Input Absensi BPI) -->
        <div class="bg-gradient-to-br from-teal-700 via-emerald-700 to-cyan-800 rounded-3xl p-4 text-white shadow-md space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <span class="px-2 py-0.5 rounded-full bg-amber-400/25 border border-amber-300/40 text-amber-100 text-[9.5px] font-extrabold uppercase">
                        👑 Ketua Kelompok UPA
                    </span>
                    <h2 class="text-sm font-black mt-1.5 truncate"><?= e($ketuaKelNames ?: 'Kelompok UPA') ?></h2>
                    <p class="text-[11px] text-emerald-100/90 mt-0.5">Input absensi pertemuan BPI langsung dari HP &bull; tersinkron ke Portal Web.</p>
                </div>
                <div class="bg-white/15 rounded-2xl px-2.5 py-1.5 text-center shrink-0">
                    <div class="text-base font-black leading-none"><?= $totalKetuaAnggota ?></div>
                    <div class="text-[9px] text-emerald-100 font-semibold mt-0.5">Anggota</div>
                </div>
            </div>
            <button type="button" onclick="openMobileBpiAbsenModal(null, 0)"
                    class="w-full py-3 rounded-2xl bg-white hover:bg-emerald-50 text-emerald-800 text-xs font-black shadow-sm flex items-center justify-center gap-2 press-bounce cursor-pointer">
                <span>✅</span><span>Input Absensi Pertemuan BPI</span>
            </button>
        </div>
    <?php endif; ?>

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
                    <div class="flex items-center gap-1.5 shrink-0">
                        <?php if (!empty($isKetuaBpi)): ?>
                            <button type="button" onclick="openMobileBpiAbsenModal(null, <?= (int)$kInfo['id'] ?>)"
                                    class="px-2.5 py-1 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-extrabold press-bounce cursor-pointer">
                                + Absen
                            </button>
                        <?php endif; ?>
                        <span class="px-2.5 py-1 rounded-full text-xs font-black bg-indigo-50 text-indigo-700 border border-indigo-200">
                            <?= $fmtPct($avgPct) ?>
                        </span>
                    </div>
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

    <!-- Khusus Ketua UPA: Riwayat Pertemuan Kelompok (Edit / Hapus Absensi) -->
    <?php if (!empty($isKetuaBpi)): ?>
        <div class="bg-white rounded-3xl p-4 border border-teal-100 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-800">🗓️ Riwayat Pertemuan Kelompok</h2>
                    <p class="text-[11px] text-slate-500"><?= count($ketuaPertemuanList ?? []) ?> sesi &bull; ketuk Edit untuk ubah absen</p>
                </div>
                <button type="button" onclick="openMobileBpiAbsenModal(null, 0)" class="px-2.5 py-1.5 rounded-xl bg-teal-600 text-white text-[10.5px] font-extrabold press-bounce cursor-pointer">+ Sesi</button>
            </div>

            <?php if (empty($ketuaPertemuanList)): ?>
                <div class="text-center py-6 bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-1">
                    <div class="text-2xl">📝</div>
                    <p class="text-xs font-bold text-slate-600">Belum ada pertemuan yang diinput</p>
                    <p class="text-[10.5px] text-slate-400">Ketuk <strong>+ Input Absensi Pertemuan BPI</strong> di atas untuk mencatat kehadiran perdana.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($ketuaPertemuanList as $kp):
                        $kpJson = htmlspecialchars(json_encode($kp, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $kpPct = (float)($kp['persen_hadir'] ?? 0);
                        $kpBadge = $kpPct >= 80 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($kpPct >= 60 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200');
                    ?>
                        <div class="py-3 space-y-1.5" data-pertemuan-row="<?= (int)$kp['id'] ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-slate-900 truncate"><?= e($kp['materi'] ?: 'Pertemuan Rutin BPI') ?></div>
                                    <div class="text-[10.5px] text-slate-500">
                                        📅 <?= e($fmtTgl((string)$kp['tanggal'])) ?> &bull; <?= e($kp['nama_kelompok'] ?? '') ?>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-extrabold border shrink-0 <?= $kpBadge ?>"><?= $fmtPct($kpPct) ?></span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[10.5px]">
                                <span class="font-mono text-slate-500">
                                    H:<strong class="text-emerald-700"><?= (int)$kp['hadir_cnt'] ?></strong>
                                    I:<strong class="text-sky-700"><?= (int)$kp['izin_cnt'] ?></strong>
                                    S:<strong class="text-amber-700"><?= (int)$kp['sakit_cnt'] ?></strong>
                                    A:<strong class="text-rose-700"><?= (int)$kp['alpa_cnt'] ?></strong>
                                </span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" onclick="openMobileBpiAbsenModal(<?= $kpJson ?>, <?= (int)$kp['kelompok_id'] ?>)"
                                            class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold cursor-pointer">✏️ Edit</button>
                                    <button type="button" onclick="deleteMobileBpiPertemuan(<?= (int)$kp['id'] ?>, this)"
                                            class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold cursor-pointer">🗑️</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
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

<?php if (!empty($isKetuaBpi)): ?>
<!-- MODAL INPUT / EDIT ABSENSI BPI MOBILE -->
<div id="modalMobileBpiAbsen" class="hidden [&:not(.hidden)]:flex fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-xs items-end sm:items-center justify-center">
    <div class="bg-white rounded-t-3xl sm:rounded-3xl w-full max-w-lg max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="px-5 py-3.5 bg-emerald-50 border-b border-emerald-100 flex items-center justify-between shrink-0">
            <div class="min-w-0">
                <h3 id="mmb_title" class="text-sm font-black text-slate-900 truncate">✅ Input Absensi BPI</h3>
                <p class="text-[10.5px] text-slate-500">Tersinkron langsung ke Modul Kelola BPI Guru</p>
            </div>
            <button type="button" onclick="closeMobileBpiAbsenModal()" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer shrink-0">&times;</button>
        </div>

        <form id="formMobileBpiAbsen" onsubmit="return submitMobileBpiAbsen(event)" class="p-4 space-y-3 text-xs overflow-y-auto flex-1">
            <input type="hidden" name="id" id="mmb_id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelompok UPA <span class="text-rose-500">*</span></label>
                    <select name="kelompok_id" id="mmb_kelompok" required onchange="renderMobileBpiAbsenMembers(true)"
                            class="w-full px-3 py-2.5 rounded-xl border border-emerald-300 bg-emerald-50/40 font-bold text-slate-900">
                        <?php foreach (($ketuaGroupsData ?? []) as $kg): ?>
                            <option value="<?= (int)$kg['id'] ?>"><?= e($kg['nama_kelompok']) ?> (<?= count($kg['anggota'] ?? []) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Pertemuan <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal" id="mmb_tanggal" value="<?= date('Y-m-d') ?>" required
                           class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Materi / Tema BPI (Opsional)</label>
                <input type="text" name="materi" id="mmb_materi" placeholder="Contoh: Tafsir / Tarbiyah Ruhiyah..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pemateri / Pembina</label>
                    <input type="text" name="pemateri" id="mmb_pemateri" placeholder="Nama pembina..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lokasi</label>
                    <input type="text" name="lokasi" id="mmb_lokasi" placeholder="Masjid / Ruang..."
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-extrabold text-slate-800">👥 Kehadiran Anggota</div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="setAllMobileBpiStatus('Hadir')" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10.5px] font-bold cursor-pointer">✓ Hadir Semua</button>
                        <button type="button" onclick="setAllMobileBpiStatus('Alpa')" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[10.5px] font-bold cursor-pointer">Alpa</button>
                    </div>
                </div>
                <div id="mmb_members_wrap" class="space-y-2"></div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center gap-2 sticky bottom-0 bg-white pb-1">
                <button type="button" onclick="closeMobileBpiAbsenModal()" class="flex-1 py-3 rounded-2xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" id="mmb_submit_btn" class="flex-[2] py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black shadow-md shadow-emerald-600/20 cursor-pointer">💾 Simpan Absensi BPI</button>
            </div>
        </form>
    </div>
</div>

<script>
window.MOB_BPI_GROUPS = <?= json_encode($ketuaGroupsData ?? [], JSON_UNESCAPED_UNICODE) ?>;
window.MOB_BPI_STORE_URL = <?= json_encode(url('mobile/rekap-bpi/absen/store')) ?>;
window.MOB_BPI_DELETE_URL = <?= json_encode(url('mobile/rekap-bpi/absen/delete')) ?>;
window.MOB_BPI_AUTO_OPEN = <?= !empty($openAbsenModal) ? 'true' : 'false' ?>;
window.mobBpiAbsenMap = {};

function mobBpiEsc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function mobBpiCsrf() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? (m.getAttribute('content') || '') : '';
}

function closeMobileBpiAbsenModal() {
    var modal = document.getElementById('modalMobileBpiAbsen');
    if (modal) modal.classList.add('hidden');
}

function openMobileBpiAbsenModal(existingPert, presetKelId) {
    var modal = document.getElementById('modalMobileBpiAbsen');
    if (!modal) return;
    document.getElementById('mmb_title').textContent = existingPert ? '✏️ Edit Absensi BPI' : '✅ Input Absensi BPI';
    document.getElementById('mmb_id').value = existingPert ? (existingPert.id || '') : '';
    document.getElementById('mmb_tanggal').value = existingPert ? (existingPert.tanggal || new Date().toISOString().slice(0, 10)) : new Date().toISOString().slice(0, 10);
    document.getElementById('mmb_materi').value = existingPert ? (existingPert.materi || '') : '';
    document.getElementById('mmb_pemateri').value = existingPert ? (existingPert.pemateri || '') : '';
    document.getElementById('mmb_lokasi').value = existingPert ? (existingPert.lokasi || '') : '';
    window.mobBpiAbsenMap = (existingPert && existingPert.absensi_map) ? existingPert.absensi_map : {};

    var sel = document.getElementById('mmb_kelompok');
    var targetId = existingPert ? Number(existingPert.kelompok_id) : (Number(presetKelId) || (window.MOB_BPI_GROUPS.length ? Number(window.MOB_BPI_GROUPS[0].id) : 0));
    if (sel && targetId > 0) sel.value = String(targetId);

    renderMobileBpiAbsenMembers(!existingPert);
    modal.classList.remove('hidden');
}

function renderMobileBpiAbsenMembers(fillDefaultMeta) {
    var wrap = document.getElementById('mmb_members_wrap');
    var kid = Number(document.getElementById('mmb_kelompok')?.value || 0);
    if (!wrap) return;
    var kel = (window.MOB_BPI_GROUPS || []).find(function(g) { return Number(g.id) === kid; });
    if (!kel) {
        wrap.innerHTML = '<div class="p-4 text-center text-slate-400 bg-slate-50 rounded-2xl">Kelompok tidak ditemukan.</div>';
        return;
    }
    if (fillDefaultMeta) {
        var pemEl = document.getElementById('mmb_pemateri');
        var lokEl = document.getElementById('mmb_lokasi');
        if (pemEl && !pemEl.value) {
            if (kel.pembina_display && kel.pembina_display !== 'Belum ditentukan') pemEl.value = kel.pembina_display;
            else if (kel.ketua_display && kel.ketua_display !== 'Belum ditentukan') pemEl.value = kel.ketua_display;
        }
        if (lokEl && !lokEl.value && kel.lokasi) lokEl.value = kel.lokasi;
    }

    var anggota = kel.anggota || [];
    if (!anggota.length) {
        wrap.innerHTML = '<div class="p-4 text-center text-amber-800 bg-amber-50 rounded-2xl border border-amber-200">Kelompok ini belum memiliki anggota.</div>';
        return;
    }

    var styles = {
        Hadir: 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-700',
        Izin:  'peer-checked:bg-sky-600 peer-checked:text-white peer-checked:border-sky-700',
        Sakit: 'peer-checked:bg-amber-600 peer-checked:text-white peer-checked:border-amber-700',
        Alpa:  'peer-checked:bg-rose-600 peer-checked:text-white peer-checked:border-rose-700'
    };

    wrap.innerHTML = anggota.map(function(a, i) {
        var rec = window.mobBpiAbsenMap[a.pegawai_id] || window.mobBpiAbsenMap[String(a.pegawai_id)] || null;
        var stNow = rec ? rec.status : 'Hadir';
        var catNow = rec ? (rec.catatan || '') : '';
        var pills = Object.keys(styles).map(function(st) {
            return '<label class="cursor-pointer flex-1">' +
                '<input type="radio" name="absen_status[' + a.pegawai_id + ']" value="' + st + '" class="sr-only peer mob-bpi-radio" ' + (stNow === st ? 'checked' : '') + '>' +
                '<span class="block text-center py-1.5 px-1 rounded-xl border text-[10.5px] font-extrabold border-slate-200 bg-white text-slate-600 ' + styles[st] + '">' + st + '</span>' +
            '</label>';
        }).join('');
        return '<div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">' +
            '<div class="font-extrabold text-xs text-slate-900">' + (i + 1) + '. ' + mobBpiEsc(a.nama_tampil) + '</div>' +
            '<div class="flex items-center gap-1.5">' + pills + '</div>' +
            '<input type="text" name="absen_catatan[' + a.pegawai_id + ']" value="' + mobBpiEsc(catNow) + '" placeholder="Catatan (opsional)..." class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white text-[11px]">' +
        '</div>';
    }).join('');
}

function setAllMobileBpiStatus(st) {
    document.querySelectorAll('.mob-bpi-radio').forEach(function(r) {
        if (r.value === st) r.checked = true;
    });
}

async function submitMobileBpiAbsen(e) {
    e.preventDefault();
    var form = document.getElementById('formMobileBpiAbsen');
    var btn = document.getElementById('mmb_submit_btn');
    if (!form) return false;

    var fd = new FormData(form);
    fd.append('csrf_token', mobBpiCsrf());
    if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

    try {
        var res = await fetch(window.MOB_BPI_STORE_URL, {
            method: 'POST',
            headers: { 'X-CSRF-Token': mobBpiCsrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        var json = await res.json();
        if (!res.ok || !json || !json.success) {
            throw new Error((json && json.message) || 'Gagal menyimpan absensi BPI.');
        }
        closeMobileBpiAbsenModal();
        if (window.showToast) window.showToast(json.message || 'Absensi BPI tersimpan.', 'success');
        setTimeout(function() { window.location.href = window.location.pathname + window.location.search.replace(/([?&])open_absen=1(&|$)/, '$1').replace(/[?&]$/, ''); }, 450);
    } catch (err) {
        if (btn) { btn.disabled = false; btn.textContent = '💾 Simpan Absensi BPI'; }
        if (window.showToast) window.showToast(err.message || 'Gagal menyimpan.', 'error');
        else alert(err.message || 'Gagal menyimpan.');
    }
    return false;
}

async function deleteMobileBpiPertemuan(id, btnEl) {
    if (!confirm('Hapus pertemuan BPI ini beserta seluruh absensinya?')) return;
    if (btnEl) btnEl.disabled = true;
    try {
        var fd = new FormData();
        fd.append('csrf_token', mobBpiCsrf());
        fd.append('id', String(id));
        var res = await fetch(window.MOB_BPI_DELETE_URL, {
            method: 'POST',
            headers: { 'X-CSRF-Token': mobBpiCsrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        var json = await res.json();
        if (!res.ok || !json || !json.success) {
            throw new Error((json && json.message) || 'Gagal menghapus pertemuan.');
        }
        var row = document.querySelector('[data-pertemuan-row="' + id + '"]');
        if (row) row.remove();
        if (window.showToast) window.showToast(json.message || 'Pertemuan dihapus.', 'success');
    } catch (err) {
        if (btnEl) btnEl.disabled = false;
        if (window.showToast) window.showToast(err.message || 'Gagal menghapus.', 'error');
        else alert(err.message || 'Gagal menghapus.');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (window.MOB_BPI_AUTO_OPEN && Array.isArray(window.MOB_BPI_GROUPS) && window.MOB_BPI_GROUPS.length) {
        setTimeout(function() { openMobileBpiAbsenModal(null, 0); }, 200);
    }
});
</script>
<?php endif; ?>
