<?php
/**
 * Beranda Guru (Mobile Dashboard)
 * Clean Card-based Ibadah Harian: items with sub-items trigger Android Bottom Sheet modals,
 * items without sub-items toggle instant checkmark.
 */
$hourNow = (int)date('G');
if ($hourNow < 11) {
    $greetingText = 'Selamat pagi,';
} elseif ($hourNow < 15) {
    $greetingText = 'Selamat siang,';
} elseif ($hourNow < 18) {
    $greetingText = 'Selamat sore,';
} else {
    $greetingText = 'Selamat malam,';
}
?>

<!-- Header Section: Greeting, Avatar & Notification Bell -->
<div class="px-5 pt-4 pb-3.5 flex items-center justify-between safe-top">
    <div class="min-w-0 pr-2">
        <div class="flex items-center gap-1.5 mb-0.5">
            <span class="text-xs text-slate-500 font-medium"><?= $greetingText ?></span>
            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-primary-50 text-primary-700 border border-primary-100"><?= e($todayName ?? 'Hari Ini') ?></span>
        </div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-1.5 truncate">
            <span class="truncate"><?= e($teacherName ?? 'Guru') ?></span> <span class="inline-block origin-bottom shrink-0">👋</span>
        </h1>
        <p class="text-[11px] text-slate-400 font-medium leading-tight mt-0.5 truncate">
            <?= e($teacherRole ?? (!empty($isSupport) ? 'Support System' : 'Tenaga Pendidik')) ?> &bull; <?= !empty($isSupport) ? 'Semangat berkontribusi!' : 'Semangat menginspirasi!' ?>
        </p>
    </div>
    
    <div class="flex items-center gap-2 shrink-0">
        <!-- Teacher Avatar Photo -->
        <?php 
            $effectiveAvatar = !empty($teacherAvatar) ? $teacherAvatar : Auth::avatar(); 
            $initials = '';
            if (!empty($teacherName)) {
                $parts = preg_split('/\s+/', trim($teacherName));
                $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
            }
            if (empty($initials)) $initials = 'G';
        ?>
        <a href="<?= url('mobile/profil') ?>" class="relative block rounded-full p-0.5 bg-gradient-to-tr from-primary-600 via-primary-400 to-sky-300 shadow-md press-bounce shrink-0">
            <?php if (!empty($effectiveAvatar)): ?>
                <img src="<?= e($effectiveAvatar) ?>" 
                     alt="<?= e($teacherName ?? 'Guru') ?>" 
                     decoding="async"
                     class="w-12 h-12 rounded-full object-cover border-2 border-white">
            <?php else: ?>
                <div class="w-12 h-12 rounded-full bg-primary-600 text-white font-black text-sm flex items-center justify-center border-2 border-white tracking-wider">
                    <?= e($initials) ?>
                </div>
            <?php endif; ?>
            <span class="absolute bottom-0 right-0 w-3.5 h-3.5 bg-emerald-500 border-2 border-white rounded-full"></span>
        </a>

        <!-- Notification Bell -->
        <a href="<?= url('mobile/notifikasi') ?>" class="relative w-11 h-11 bg-white rounded-2xl shadow-sm border border-slate-100 flex items-center justify-center text-slate-500 hover:text-slate-700 press-bounce">
            <i data-lucide="bell" class="w-5 h-5 stroke-[2]"></i>
            <!-- Unread Badge Counter -->
            <span id="mobile-bell-badge" data-count-badge="1" class="hidden [&:not(.hidden)]:flex absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[10px] font-extrabold rounded-full border-2 border-white items-center justify-center leading-none">0</span>
        </a>
    </div>
</div>

<!-- Main Content Container -->
<div class="px-4 space-y-4">

    <!-- 1. Absen Kehadiran Card -->
    <?php
        $hasCheckin = !empty($todayAttendance['has_checkin']);
        $hasCheckout = !empty($todayAttendance['has_checkout']);
        $attStatus = $todayAttendance['status'] ?? '';
        $attJamMasuk = $todayAttendance['jam_masuk'] ?? '';
        $attJamPulang = $todayAttendance['jam_pulang'] ?? '';
        $attKet = $todayAttendance['keterangan'] ?? '';
        $isTerlambat = ($attStatus === 'Terlambat');
        $jamPulangFmt = !empty($jamPulangMulai) ? substr($jamPulangMulai, 0, 5) : '15:00';
        $jamPulangDisplay = str_replace(':', '.', $jamPulangFmt);
    ?>
    <div class="bg-white rounded-3xl p-4 shadow-[0_4px_20px_rgba(0,0,0,0.03)] border border-slate-100">
        <div class="flex items-center justify-between gap-3">
            
            <!-- Left Badge Icon -->
            <div id="beranda-checkin-badge" class="w-13 h-13 rounded-2xl <?= $hasCheckout ? 'bg-emerald-500 text-white shadow-md shadow-emerald-500/20' : ($hasCheckin ? ($isTerlambat ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'bg-emerald-500 text-white shadow-md shadow-emerald-500/20') : 'bg-slate-50 border border-slate-200/80') ?> flex flex-col items-center justify-center shrink-0">
                <?php if ($hasCheckout): ?>
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    <span class="text-[9px] font-bold text-white mt-0.5">Selesai</span>
                <?php elseif ($hasCheckin): ?>
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    <span class="text-[9px] font-bold text-white mt-0.5"><?= $isTerlambat ? 'Terlambat' : 'Masuk' ?></span>
                <?php else: ?>
                    <div class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center shadow-xs border border-slate-200">
                        <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                        </svg>
                    </div>
                    <span class="text-[9px] font-bold text-slate-500 mt-0.5">Belum</span>
                <?php endif; ?>
            </div>

            <!-- Middle Text -->
            <div class="flex-1 min-w-0">
                <h3 class="font-bold text-slate-800 text-sm leading-snug">Absen Kehadiran</h3>
                <p id="beranda-checkin-status" class="text-xs font-bold <?= $hasCheckout ? 'text-emerald-700' : ($hasCheckin ? ($isTerlambat ? 'text-amber-700' : 'text-emerald-700') : 'text-slate-700') ?> leading-tight mt-0.5">
                    <?php if ($hasCheckout): ?>
                        Presensi Hari Ini Selesai
                    <?php elseif ($hasCheckin): ?>
                        Sudah Check-in (<?= e($attJamMasuk) ?>)
                    <?php else: ?>
                        Belum check-in hari ini
                    <?php endif; ?>
                </p>
                <p id="beranda-checkin-sub" class="text-[11px] text-slate-400 leading-tight mt-0.5">
                    <?php if ($hasCheckout): ?>
                        Masuk: <?= e($attJamMasuk) ?> &bull; Pulang: <?= e($attJamPulang) ?>
                    <?php elseif ($hasCheckin): ?>
                        <?= e($attKet ?: ($isTerlambat ? 'Terlambat' : 'Tepat Waktu')) ?> &bull; Pulang jam <?= e($jamPulangDisplay) ?>+
                    <?php else: ?>
                        Rekam kehadiran masuk & pulang Anda di sini.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Big Prominent Action Button (Check-in / Check-out langsung terlihat & mudah ditekan) -->
        <div class="mt-3">
            <?php if ($hasCheckout): ?>
                <a href="<?= url('mobile/absen') ?>" id="beranda-checkin-btn" class="w-full py-3.5 px-4 rounded-2xl text-sm font-extrabold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 flex items-center justify-center gap-2 press-bounce transition-all">
                    <span>✓</span>
                    <span>Presensi Selesai &bull; Lihat Detail</span>
                </a>
            <?php elseif ($hasCheckin): ?>
                <a href="<?= url('mobile/absen') ?>" id="beranda-checkin-btn" class="w-full py-3.5 px-4 rounded-2xl text-sm font-black bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-lg shadow-amber-500/30 flex items-center justify-center gap-2 press-bounce transition-all">
                    <span class="text-base">🏠</span>
                    <span>CHECK-OUT / ABSEN PULANG</span>
                </a>
            <?php else: ?>
                <a href="<?= url('mobile/absen') ?>" id="beranda-checkin-btn" class="w-full py-3.5 px-4 rounded-2xl text-sm font-black bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2 press-bounce transition-all">
                    <span class="text-base">📍</span>
                    <span>CHECK-IN SEKARANG</span>
                </a>
            <?php endif; ?>
        </div>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <a href="<?= url('mobile/rekap-absen') ?>" class="py-2 px-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-[11px] font-bold text-slate-600 flex items-center justify-center gap-1.5 press-bounce">
                <span>📊</span><span>Rekap Absen</span>
            </a>
            <a href="<?= url('mobile/perbaikan-absen') ?>" class="py-2 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200/80 text-[11px] font-extrabold text-amber-800 flex items-center justify-center gap-1.5 press-bounce">
                <span>🛠️</span><span>Perbaikan Absen</span>
            </a>
        </div>
    </div>

    <?php if (!empty($pendingApproveIzinCount)): ?>
    <!-- Banner Antrean Approve Izin Bawahan (Support System / Atasan Langsung) -->
    <a href="<?= url('mobile/approve-izin') ?>" class="block bg-gradient-to-r from-amber-500 via-orange-500 to-indigo-600 rounded-3xl p-4 text-white shadow-lg shadow-amber-500/20 press-bounce">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-xl shrink-0">
                    📋
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-full bg-white/25 text-[9.5px] font-extrabold uppercase tracking-wider">Perlu Persetujuan</span>
                    </div>
                    <h4 class="font-black text-sm leading-tight mt-0.5 truncate"><?= (int)$pendingApproveIzinCount ?> Pengajuan Izin Menunggu Approval Anda</h4>
                    <p class="text-[11px] text-white/90 truncate">Ketuk untuk langsung Setujui / Tolak di GrowOne</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-5 h-5 text-white shrink-0"></i>
        </div>
    </a>
    <?php endif; ?>

    <?php if (!empty($pendingApproveCutiCount)): ?>
    <!-- Banner Antrean Approve Cuti Bawahan (Support System / Atasan Langsung) -->
    <a href="<?= url('mobile/approve-cuti') ?>" class="block bg-gradient-to-r from-cyan-600 via-sky-600 to-indigo-700 rounded-3xl p-4 text-white shadow-lg shadow-sky-600/20 press-bounce">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-xl shrink-0">
                    🏖️
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-full bg-white/25 text-[9.5px] font-extrabold uppercase tracking-wider">Perlu Persetujuan</span>
                    </div>
                    <h4 class="font-black text-sm leading-tight mt-0.5 truncate"><?= (int)$pendingApproveCutiCount ?> Pengajuan Cuti Menunggu Approval Anda</h4>
                    <p class="text-[11px] text-white/90 truncate">Ketuk untuk langsung Setujui / Tolak di GrowOne</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-5 h-5 text-white shrink-0"></i>
        </div>
    </a>
    <?php endif; ?>

    <?php if (!empty($ketuaBpiGroups) || !empty($ketuaQuranGroups)):
        $hasBothKetua = !empty($ketuaBpiGroups) && !empty($ketuaQuranGroups);
        $bpiNamesStr = implode(' • ', array_map(static fn($g) => (string)($g['nama_kelompok'] ?? ''), $ketuaBpiGroups ?? []));
        $quranNamesStr = implode(' • ', array_map(static fn($g) => (string)($g['nama_grup'] ?? ''), $ketuaQuranGroups ?? []));
    ?>
    <!-- Panel Ketua BPI & Ketua Qur'an -->
    <div class="space-y-2">
        <div class="flex items-center gap-1.5 px-1">
            <span class="text-xs">👑</span>
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-600">Panel Ketua Pembinaan</h3>
        </div>
        <div class="grid <?= $hasBothKetua ? 'grid-cols-2' : 'grid-cols-1' ?> gap-2.5">
            <?php if (!empty($ketuaBpiGroups)): ?>
                <a href="<?= url('mobile/rekap-bpi?open_absen=1') ?>"
                   class="bg-gradient-to-br from-teal-600 to-emerald-700 rounded-3xl p-3.5 text-white shadow-md shadow-teal-600/20 flex <?= $hasBothKetua ? 'flex-col justify-between gap-2' : 'items-center justify-between gap-3' ?> press-bounce">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-lg shrink-0">🤝</div>
                        <div class="min-w-0">
                            <span class="inline-block px-1.5 py-0.5 rounded bg-white/20 text-[9px] font-extrabold uppercase">Ketua BPI</span>
                            <h4 class="font-black text-xs leading-tight mt-0.5">Absen BPI Anggota</h4>
                            <p class="text-[10px] text-teal-100 truncate"><?= e($bpiNamesStr) ?></p>
                        </div>
                    </div>
                    <?php if (!$hasBothKetua): ?>
                        <span class="px-3 py-1.5 rounded-xl bg-white text-teal-700 text-[10.5px] font-black shrink-0">+ Absen</span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <?php if (!empty($ketuaQuranGroups)): ?>
                <a href="<?= url('mobile/hafalan-quran?open_input=1') ?>"
                   class="bg-gradient-to-br from-emerald-600 to-green-700 rounded-3xl p-3.5 text-white shadow-md shadow-emerald-600/20 flex <?= $hasBothKetua ? 'flex-col justify-between gap-2' : 'items-center justify-between gap-3' ?> press-bounce">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-lg shrink-0">📖</div>
                        <div class="min-w-0">
                            <span class="inline-block px-1.5 py-0.5 rounded bg-white/20 text-[9px] font-extrabold uppercase">Ketua Qur'an</span>
                            <h4 class="font-black text-xs leading-tight mt-0.5">Setoran Hafalan</h4>
                            <p class="text-[10px] text-emerald-100 truncate"><?= e($quranNamesStr) ?></p>
                        </div>
                    </div>
                    <?php if (!$hasBothKetua): ?>
                        <span class="px-3 py-1.5 rounded-xl bg-white text-emerald-700 text-[10.5px] font-black shrink-0">+ Input</span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 2. Ibadah Harian & Pekanan (Clean Modular Cards) -->
    <?php
        $initQlDoneWeek = !empty($todayIbadahState['qiyamul_lail']['checked_this_week']);
        $initCompleted  = (int)($todayIbadahState['percentages']['completed_count'] ?? 0);
    ?>
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-1 gap-2">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-sm">🌙</span>
                <h3 class="text-sm font-bold text-slate-800 tracking-tight truncate">Ibadah Harian</h3>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <a href="<?= url('mobile/quran') ?>" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-50 text-primary-700 border border-primary-100 hover:bg-primary-100 flex items-center gap-1 transition-all press-bounce">
                    <span>📖</span> Qur'an
                </a>
                <a href="<?= url('mobile/dzikir') ?>" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-50 text-primary-700 border border-primary-100 hover:bg-primary-100 flex items-center gap-1 transition-all press-bounce">
                    <span>📿</span> Dzikir
                </a>
                <a href="<?= url('mobile/tasbih') ?>" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-50 text-primary-700 border border-primary-100 hover:bg-primary-100 flex items-center gap-1 transition-all press-bounce">
                    <span>✨</span> Tasbih
                </a>
                <span id="ibadah-total-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $initCompleted >= 5 ? 'bg-primary-600 text-white shadow-xs' : 'bg-primary-50 text-primary-700 border border-primary-200' ?>">
                    <?= $initCompleted ?>/5 Selesai
                </span>
            </div>
        </div>

        <!-- 4 Worship Cards (4 Columns) -->
        <div class="grid grid-cols-4 gap-2">
            
            <!-- Card 1: Sholat 5 Waktu -->
            <div onclick="openSholatModal()" id="card-ibadah-sholat" class="bg-white rounded-2xl p-2.5 shadow-sm border border-slate-100 hover:border-primary-200 cursor-pointer press-bounce flex flex-col items-center text-center space-y-1.5 transition-all relative">
                <span id="badge-ibadah-sholat" class="absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-[8px] font-bold">
                    ⋯
                </span>
                <div class="w-10 h-10 rounded-xl bg-primary-50 text-primary-700 border border-primary-100/80 flex items-center justify-center text-base shadow-2xs">
                    🕌
                </div>
                <div class="w-full">
                    <h4 class="font-bold text-xs text-slate-800 leading-tight truncate">Sholat</h4>
                    <p id="sub-ibadah-sholat" class="text-[10px] text-slate-500 mt-0.5 font-medium truncate">0/5</p>
                </div>
            </div>

            <!-- Card 2: Tilawah Al-Qur'an (Direct Click Toggle) -->
            <div onclick="toggleDirectIbadah('tilawah')" id="card-ibadah-tilawah" class="bg-white rounded-2xl p-2.5 shadow-sm border border-slate-100 hover:border-primary-200 cursor-pointer press-bounce flex flex-col items-center text-center space-y-1.5 transition-all relative">
                <span id="badge-ibadah-tilawah" onclick="event.stopPropagation(); openTilawahModal();" title="Buka Detail Tilawah" class="absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 hover:bg-primary-100 hover:text-primary-700 flex items-center justify-center text-[8px] font-bold cursor-pointer">
                    ⋯
                </span>
                <div class="w-10 h-10 rounded-xl bg-primary-50 text-primary-700 border border-primary-100/80 flex items-center justify-center text-base shadow-2xs">
                    📖
                </div>
                <div class="w-full">
                    <h4 class="font-bold text-xs text-slate-800 leading-tight truncate">Tilawah</h4>
                    <p id="sub-ibadah-tilawah" class="text-[10px] text-slate-500 mt-0.5 font-medium truncate">Belum</p>
                </div>
            </div>

            <!-- Card 3: Istighfar & Sholawat (Direct Click Toggle) -->
            <div onclick="toggleDirectIbadah('dzikir')" id="card-ibadah-dzikir" class="bg-white rounded-2xl p-2.5 shadow-sm border border-slate-100 hover:border-primary-200 cursor-pointer press-bounce flex flex-col items-center text-center space-y-1.5 transition-all relative">
                <span id="badge-ibadah-dzikir" onclick="event.stopPropagation(); openDzikirModal();" title="Buka Detail Dzikir" class="absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 hover:bg-primary-100 hover:text-primary-700 flex items-center justify-center text-[8px] font-bold cursor-pointer">
                    ⋯
                </span>
                <div class="w-10 h-10 rounded-xl bg-primary-50 text-primary-700 border border-primary-100/80 flex items-center justify-center text-base shadow-2xs">
                    📿
                </div>
                <div class="w-full">
                    <h4 class="font-bold text-xs text-slate-800 leading-tight truncate">Dzikir</h4>
                    <p id="sub-ibadah-dzikir" class="text-[10px] text-slate-500 mt-0.5 font-medium truncate">0/2</p>
                </div>
            </div>

            <!-- Card 4: Tadabbur & Tadzkirah (Direct Click Toggle) -->
            <div onclick="toggleDirectIbadah('tadabbur')" id="card-ibadah-tadabbur" class="bg-white rounded-2xl p-2.5 shadow-sm border border-slate-100 hover:border-primary-200 cursor-pointer press-bounce flex flex-col items-center text-center space-y-1.5 transition-all relative">
                <span id="badge-ibadah-tadabbur" onclick="event.stopPropagation(); openTadabburModal();" title="Tulis Catatan Tadabbur" class="absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 hover:bg-primary-100 hover:text-primary-700 flex items-center justify-center text-[8px] font-bold cursor-pointer">
                    ⋯
                </span>
                <div class="w-10 h-10 rounded-xl bg-primary-50 text-primary-700 border border-primary-100/80 flex items-center justify-center text-base shadow-2xs">
                    💡
                </div>
                <div class="w-full">
                    <h4 class="font-bold text-xs text-slate-800 leading-tight truncate">Tadabbur</h4>
                    <p id="sub-ibadah-tadabbur" class="text-[10px] text-slate-500 mt-0.5 font-medium truncate">Belum</p>
                </div>
            </div>

        </div>

        <!-- Card 5: Qiyamul Lail (Ibadah Pekanan — otomatis sembunyi setelah dicentang pekan ini, muncul lagi pekan depan) -->
        <div id="card-ibadah-qiyamul-lail" onclick="toggleDirectIbadah('qiyamul_lail')" class="<?= $initQlDoneWeek ? 'hidden ' : '' ?>bg-gradient-to-r from-indigo-600 via-indigo-700 to-violet-700 rounded-2xl p-3 shadow-sm border border-indigo-500/40 cursor-pointer press-bounce text-white transition-all">
            <div class="flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-white/15 border border-white/20 flex items-center justify-center text-base shrink-0">
                        🌌
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h4 class="font-extrabold text-xs text-white leading-tight truncate">Qiyamul Lail</h4>
                            <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-white/20 text-indigo-50 shrink-0">Pekanan</span>
                        </div>
                        <p class="text-[10px] text-indigo-100/90 leading-snug mt-0.5 truncate">Target 1x pekan ini • Tap centang bila sudah dilaksanakan</p>
                    </div>
                </div>
                <span class="px-2.5 py-1.5 rounded-xl bg-white text-indigo-700 text-[10px] font-extrabold shrink-0 shadow-xs">
                    ✓ Centang
                </span>
            </div>
        </div>

        <!-- Quick Rekap Links: Rekap Tilawah & Rekap BPI (Clean 2-Column) -->
        <div class="grid grid-cols-2 gap-2">
            <a href="<?= url('mobile/rekap-tilawah') ?>" class="py-2 px-3 rounded-xl bg-white hover:bg-emerald-50 border border-slate-200/80 text-[11px] font-bold text-slate-700 flex items-center justify-center gap-1.5 shadow-2xs press-bounce transition-all">
                <span>📖</span><span>Rekap Tilawah</span>
            </a>
            <a href="<?= url('mobile/rekap-bpi') ?>" class="py-2 px-3 rounded-xl bg-white hover:bg-teal-50 border border-slate-200/80 text-[11px] font-bold text-slate-700 flex items-center justify-center gap-1.5 shadow-2xs press-bounce transition-all">
                <span>🤝</span><span>Rekap BPI</span>
            </a>
        </div>
    </div>

    <?php
    // Tampilkan tombol Menilai Ujian Qur'an langsung di Portal Mobile bagi guru yang ditunjuk sebagai Penilai
    $mobQuranExams = [];
    try {
        $mobPegId = (int)($teacherPegawaiId ?? 0);
        if ($mobPegId > 0 && file_exists(MODULES_PATH . '/kelola-ujian/models/UjianModel.php')) {
            require_once MODULES_PATH . '/kelola-ujian/models/UjianModel.php';
            $mobQuranExams = UjianModel::getAssignedQuranExamsForPegawai($mobPegId);
        }
    } catch (Throwable $e) {}
    if (!empty($mobQuranExams)):
    ?>
    <div class="bg-gradient-to-r from-emerald-600 to-teal-700 rounded-3xl p-4 text-white shadow-md space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center text-base shrink-0">📖</span>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold leading-tight truncate">Tugas Menilai Ujian Qur'an</h3>
                    <p class="text-[10px] text-emerald-100 truncate"><?= count($mobQuranExams) ?> ujian aktif menunggu penilaian Anda</p>
                </div>
            </div>
        </div>
        <div class="space-y-1.5">
            <?php foreach ($mobQuranExams as $mq): ?>
                <a href="<?= url('kelola-ujian/nilai-quran/' . (int)$mq['id']) ?>" class="flex items-center justify-between gap-2 bg-white/15 hover:bg-white/25 border border-white/20 rounded-2xl px-3 py-2 press-bounce transition-all">
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold truncate"><?= e($mq['judul']) ?></div>
                        <div class="text-[10px] text-emerald-100 truncate"><?= e($mq['nama_grup']) ?> • <?= (int)$mq['total_dinilai'] ?>/<?= (int)$mq['total_peserta'] ?> dinilai</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white text-emerald-800 text-[10.5px] font-extrabold shrink-0">✍️ Menilai</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 3. Jadwal Hari Ini Card (Khusus Guru Pengajar) -->
    <?php if (empty($isSupport)): ?>
    <div class="bg-gradient-to-br from-primary-50/90 via-white to-sky-50/50 rounded-3xl p-4 shadow-[0_4px_20px_rgba(0,0,0,0.03)] border border-primary-100/70 relative overflow-hidden">
        
        <!-- Header -->
        <div class="flex items-center justify-between mb-3.5">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-primary-600 text-white flex items-center justify-center shadow-sm shadow-primary-600/25">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 tracking-tight">Jadwal Hari Ini (<?= e($todayName ?? 'Hari Ini') ?>)</h3>
                    <p class="text-[11px] text-slate-500 font-medium"><?= !empty($todaySchedule) ? count($todaySchedule) . ' Jam Pelajaran Terjadwal' : 'Tidak ada jadwal mengajar' ?></p>
                </div>
            </div>
            <a href="<?= url('mobile/jurnal') ?>" class="text-xs font-bold text-primary-600 hover:text-primary-700 flex items-center gap-1">
                Jurnal <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        <!-- Schedule List -->
        <?php if (!empty($todaySchedule)): ?>
        <div class="space-y-2.5">
            <?php foreach ($todaySchedule as $sch): ?>
            <div class="p-3 bg-white/90 rounded-2xl border border-primary-100/80 shadow-xs flex items-center justify-between gap-3">
                <div class="relative pl-3.5 border-l-2 <?= $sch['has_jurnal'] ? 'border-emerald-500' : 'border-primary-500' ?> min-w-0 flex-1">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-[10px] font-bold text-slate-400"><?= e($sch['time']) ?></span>
                        <span class="px-1.5 py-0.2 text-[9px] font-bold bg-primary-50 text-primary-700 rounded-md"><?= e($sch['jumlah_jp']) ?> JP</span>
                        <?php if ($sch['has_jurnal']): ?>
                        <span class="px-1.5 py-0.2 text-[9px] font-bold bg-emerald-50 text-emerald-700 rounded-md">✓ Terisi</span>
                        <?php endif; ?>
                    </div>
                    <h4 class="text-xs font-bold text-slate-900 leading-snug truncate mt-0.5"><?= e($sch['subject']) ?></h4>
                    <p class="text-[11px] text-slate-600 font-medium truncate"><?= e($sch['class']) ?> &bull; <?= e($sch['room']) ?></p>
                </div>
                
                <div class="shrink-0 flex items-center gap-1.5">
                    <a href="<?= url('mobile/absensi-kelas?kelas=' . urlencode($sch['class']) . '&mapel=' . urlencode($sch['subject'])) ?>" class="px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold rounded-xl text-[11px] border border-emerald-200 press-bounce flex items-center gap-1" title="Absen Siswa">
                        <i data-lucide="user-check" class="w-3.5 h-3.5 text-emerald-600"></i> Absen
                    </a>
                    <?php if ($sch['has_jurnal']): ?>
                    <a href="<?= url('mobile/jurnal?edit_id=' . $sch['jurnal_id']) ?>" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-[11px] border border-slate-200 press-bounce flex items-center gap-1">
                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i> Selesai
                    </a>
                    <?php else: ?>
                    <a href="<?= url('mobile/jurnal?jadwal_id=' . $sch['id']) ?>" class="px-3 py-1.5 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-xl text-[11px] shadow-sm shadow-primary-500/20 press-bounce flex items-center gap-1">
                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i> Jurnal
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="p-4 bg-white/70 rounded-2xl border border-dashed border-slate-200 text-center space-y-1">
            <p class="text-xs font-bold text-slate-700">Tidak ada jadwal KBM hari ini</p>
            <p class="text-[11px] text-slate-400">Jadwal Anda tersinkronisasi otomatis dengan modul Perangkat Pembelajaran.</p>
            <div class="pt-1">
                <a href="<?= url('mobile/jurnal') ?>" class="text-xs font-bold text-primary-600 underline">Lihat Semua Jadwal & Jurnal</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- 4. 4 Stat / Metric Cards (Khusus Guru Pengajar) -->
    <?php if (empty($isSupport)): ?>
    <div class="grid grid-cols-2 gap-3">
        
        <!-- Metric 1: Kelas Diampu -->
        <a href="<?= url('mobile/kelas') ?>" class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 transition-all press-bounce block">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xl font-black text-slate-900 leading-none"><?= (int)($totalClasses ?? 0) ?></span>
                    <p class="text-xs font-bold text-slate-800 mt-0.5 leading-tight">Kelas Diampu</p>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2.5 pt-2 border-t border-slate-50">
                <span><?= (int)($totalClasses ?? 0) > 0 ? (int)$totalClasses . ' kelas aktif' : 'Belum ada kelas' ?></span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
            </div>
        </a>

        <!-- Metric 2: Tugas Aktif -->
        <a href="<?= url('mobile/buat-tugas') ?>" class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 transition-all press-bounce block">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center shrink-0">
                    <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xl font-black text-slate-900 leading-none"><?= (int)($activeTasks ?? 0) ?></span>
                    <p class="text-xs font-bold text-slate-800 mt-0.5 leading-tight">Tugas Aktif</p>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2.5 pt-2 border-t border-slate-50">
                <span><?= (int)($activeTasks ?? 0) > 0 ? (int)$activeTasks . ' tugas kelas' : 'Buat tugas baru' ?></span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
            </div>
        </a>

        <!-- Metric 3: Belum Dinilai -->
        <a href="<?= url('mobile/jurnal') ?>" class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 transition-all press-bounce block">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center shrink-0">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xl font-black text-slate-900 leading-none"><?= (int)($pendingGrades ?? 0) ?></span>
                    <p class="text-xs font-bold text-slate-800 mt-0.5 leading-tight">Belum Dinilai</p>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2.5 pt-2 border-t border-slate-50">
                <span><?= (int)($pendingGrades ?? 0) > 0 ? (int)$pendingGrades . ' siswa antre' : 'Semua dinilai' ?></span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
            </div>
        </a>

        <!-- Metric 4: Laporan Kelas -->
        <a href="<?= url('mobile/absensi-kelas') ?>" class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 transition-all press-bounce block">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="text-xl font-black text-slate-900 leading-none"><?= (int)($classReports ?? 0) ?></span>
                    <p class="text-xs font-bold text-slate-800 mt-0.5 leading-tight">Laporan Kelas</p>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2.5 pt-2 border-t border-slate-50">
                <span><?= (int)($classReports ?? 0) > 0 ? (int)$classReports . ' rekap terisi' : 'Belum ada rekap' ?></span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
            </div>
        </a>

    </div>
    <?php endif; ?>

    <!-- 5. Akses Cepat (Maksimal 3 Fitur Paling Sering Diakses) -->
    <div class="pt-1">
        <h3 class="text-sm font-bold text-slate-800 tracking-tight mb-3 px-1">Akses Cepat</h3>
        
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 grid grid-cols-4 gap-2">
            <!-- 1: Al-Qur'an Digital -->
            <a href="<?= url('mobile/quran') ?>" class="flex flex-col items-center gap-1.5 p-2 rounded-2xl hover:bg-primary-50/70 transition-all press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-600 text-white flex items-center justify-center shadow-sm shadow-primary-500/20 text-lg">
                    📖
                </div>
                <span class="text-[11px] font-bold text-slate-800 text-center leading-tight">Al-Qur'an<br>Digital</span>
            </a>

            <!-- 2: Setoran Hafalan Qur'an -->
            <a href="<?= url('mobile/hafalan-quran') ?>" class="flex flex-col items-center gap-1.5 p-2 rounded-2xl hover:bg-emerald-50/70 transition-all press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-sm shadow-emerald-500/20 text-lg">
                    📝
                </div>
                <span class="text-[11px] font-bold text-slate-800 text-center leading-tight">Hafalan<br>Qur'an</span>
            </a>

            <!-- 3: Dzikir Al-Ma'tsurat -->
            <a href="<?= url('mobile/dzikir') ?>" class="flex flex-col items-center gap-1.5 p-2 rounded-2xl hover:bg-primary-50/70 transition-all press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-600 text-white flex items-center justify-center shadow-sm shadow-primary-500/20 text-lg">
                    📿
                </div>
                <span class="text-[11px] font-bold text-slate-800 text-center leading-tight">Dzikir<br>Ma'tsurat</span>
            </a>

            <!-- 4: Tasbih Digital -->
            <a href="<?= url('mobile/tasbih') ?>" class="flex flex-col items-center gap-1.5 p-2 rounded-2xl hover:bg-primary-50/70 transition-all press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-600 text-white flex items-center justify-center shadow-sm shadow-primary-500/20 text-lg">
                    ✨
                </div>
                <span class="text-[11px] font-bold text-slate-800 text-center leading-tight">Tasbih<br>Digital</span>
            </a>
        </div>
    </div>

    <!-- 5b. Layanan Izin & Kepegawaian -->
    <div class="pt-1">
        <h3 class="text-sm font-bold text-slate-800 tracking-tight mb-3 px-1"><?= !empty($isSupport) ? 'Layanan Kepegawaian' : 'Layanan Izin & Kesiswaan' ?></h3>
        
        <?php if (!empty($isSupport)): ?>
        <!-- Support System (Hanya Izin Pegawai & Cuti) -->
        <div class="grid grid-cols-2 gap-2.5">
            <!-- Item 1: Pengajuan Izin -->
            <a href="<?= url('mobile/izin') ?>" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 flex flex-col items-center text-center gap-2 press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center text-lg font-bold shadow-2xs">
                    📄
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Pengajuan Izin</h4>
                    <span class="text-[10px] font-semibold text-primary-600">Sakit / Dinas Luar</span>
                </div>
            </a>

            <!-- Item 2: Pengajuan Cuti -->
            <a href="<?= url('mobile/cuti') ?>" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 flex flex-col items-center text-center gap-2 press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center text-lg font-bold shadow-2xs">
                    🏖️
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Pengajuan Cuti</h4>
                    <span class="text-[10px] font-semibold text-primary-600">Cuti Tahunan / Khusus</span>
                </div>
            </a>

            <?php if (!empty($hasIzinSubordinates) || !empty($pendingApproveIzinCount) || !empty($pendingApproveCutiCount)): ?>
            <!-- Item 3: Approve Izin Bawahan -->
            <a href="<?= url('mobile/approve-izin') ?>" class="relative bg-white rounded-3xl p-3.5 shadow-sm border border-amber-200/90 hover:border-amber-300 flex flex-col items-center text-center gap-2 press-bounce">
                <?php if (!empty($pendingApproveIzinCount)): ?>
                    <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-[20px] px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold flex items-center justify-center border-2 border-white"><?= (int)$pendingApproveIzinCount ?></span>
                <?php endif; ?>
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-700 border border-amber-200/80 flex items-center justify-center text-lg font-bold shrink-0">
                    ✅
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Approve Izin</h4>
                    <span class="text-[10px] font-semibold text-amber-700">Izin Bawahan</span>
                </div>
            </a>

            <!-- Item 4: Approve Cuti Bawahan -->
            <a href="<?= url('mobile/approve-cuti') ?>" class="relative bg-white rounded-3xl p-3.5 shadow-sm border border-sky-200/90 hover:border-sky-300 flex flex-col items-center text-center gap-2 press-bounce">
                <?php if (!empty($pendingApproveCutiCount)): ?>
                    <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-[20px] px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold flex items-center justify-center border-2 border-white"><?= (int)$pendingApproveCutiCount ?></span>
                <?php endif; ?>
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-700 border border-sky-200/80 flex items-center justify-center text-lg font-bold shrink-0">
                    🏖️
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Approve Cuti</h4>
                    <span class="text-[10px] font-semibold text-sky-700">Cuti Bawahan</span>
                </div>
            </a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <!-- Guru Pengajar (Terlambat Siswa, Pelanggaran Siswa, Izin Guru, Cuti Guru) -->
        <div class="grid grid-cols-2 gap-2.5">
            
            <!-- Item 1: Keterlambatan Siswa -->
            <a href="<?= url('mobile/keterlambatan-siswa') ?>" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 flex flex-col items-center text-center gap-2 press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100/80 flex items-center justify-center text-lg font-bold shadow-2xs">
                    ⏳
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Terlambat Siswa</h4>
                    <span class="text-[10px] font-semibold text-rose-600">Catat Jam Datang</span>
                </div>
            </a>

            <!-- Item 2: Pelanggaran Siswa -->
            <a href="<?= url('mobile/pelanggaran-siswa') ?>" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-amber-200 flex flex-col items-center text-center gap-2 press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-100/80 flex items-center justify-center text-lg font-bold shadow-2xs">
                    ⚠️
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Pelanggaran Siswa</h4>
                    <span class="text-[10px] font-semibold text-amber-600">Catat Poin &amp; Pembinaan</span>
                </div>
            </a>

            <!-- Item 3: Pengajuan Izin -->
            <a href="<?= url('mobile/izin') ?>" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 flex flex-col items-center text-center gap-2 press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center text-lg font-bold shadow-2xs">
                    📄
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Pengajuan Izin Guru</h4>
                    <span class="text-[10px] font-semibold text-primary-600">Sakit / Dinas Luar</span>
                </div>
            </a>

            <!-- Item 4: Pengajuan Cuti -->
            <a href="<?= url('mobile/cuti') ?>" class="bg-white rounded-3xl p-3.5 shadow-sm border border-slate-100 hover:border-primary-200 flex flex-col items-center text-center gap-2 press-bounce">
                <div class="w-11 h-11 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100/80 flex items-center justify-center text-lg font-bold shadow-2xs">
                    🏖️
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Pengajuan Cuti Guru</h4>
                    <span class="text-[10px] font-semibold text-primary-600">Cuti Tahunan / Khusus</span>
                </div>
            </a>

            <?php if (!empty($hasIzinSubordinates) || !empty($pendingApproveIzinCount) || !empty($pendingApproveCutiCount)): ?>
            <!-- Item 5: Approve Izin Bawahan -->
            <a href="<?= url('mobile/approve-izin') ?>" class="relative bg-white rounded-3xl p-3.5 shadow-sm border border-amber-200/90 hover:border-amber-300 flex flex-col items-center text-center gap-2 press-bounce">
                <?php if (!empty($pendingApproveIzinCount)): ?>
                    <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-[20px] px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold flex items-center justify-center border-2 border-white"><?= (int)$pendingApproveIzinCount ?></span>
                <?php endif; ?>
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-700 border border-amber-200/80 flex items-center justify-center text-lg font-bold shrink-0">
                    ✅
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Approve Izin</h4>
                    <span class="text-[10px] font-semibold text-amber-700">Izin Bawahan</span>
                </div>
            </a>

            <!-- Item 6: Approve Cuti Bawahan -->
            <a href="<?= url('mobile/approve-cuti') ?>" class="relative bg-white rounded-3xl p-3.5 shadow-sm border border-sky-200/90 hover:border-sky-300 flex flex-col items-center text-center gap-2 press-bounce">
                <?php if (!empty($pendingApproveCutiCount)): ?>
                    <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-[20px] px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold flex items-center justify-center border-2 border-white"><?= (int)$pendingApproveCutiCount ?></span>
                <?php endif; ?>
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-700 border border-sky-200/80 flex items-center justify-center text-lg font-bold shrink-0">
                    🏖️
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 text-xs leading-tight">Approve Cuti</h4>
                    <span class="text-[10px] font-semibold text-sky-700">Cuti Bawahan</span>
                </div>
            </a>
            <?php endif; ?>

        </div>
        <?php endif; ?>
    </div>

    <!-- 5c. Rekapitulasi Presensi & Jurnal -->
    <div class="pt-1">
        <div class="flex items-center justify-between mb-3 px-1">
            <h3 class="text-sm font-bold text-slate-800 tracking-tight"><?= !empty($isSupport) ? 'Rekapitulasi Kehadiran Pegawai' : 'Rekapitulasi & Monitoring Guru' ?></h3>
            <span class="text-[10px] font-bold text-primary-700 bg-primary-50 border border-primary-100 px-2 py-0.5 rounded-full">Periode Aktif</span>
        </div>
        
        <?php if (!empty($isSupport)): ?>
        <!-- Support System (Rekap Presensi & Jurnal Staff) -->
        <div class="grid grid-cols-2 gap-3">
            <a href="<?= url('mobile/rekap-absen') ?>" class="bg-gradient-to-br from-indigo-50 to-white rounded-3xl p-3.5 shadow-sm border border-indigo-100 hover:border-indigo-300 transition-all press-bounce block relative overflow-hidden group">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-lg shadow-md shadow-indigo-500/20">
                        📊
                    </div>
                    <span class="text-[9px] font-bold text-indigo-700 bg-indigo-100/70 px-2 py-0.5 rounded-full">Presensi</span>
                </div>
                <h4 class="font-black text-slate-900 text-xs leading-tight">Rekap Presensi Pegawai</h4>
                <p class="text-[10px] text-slate-500 mt-1">Cek hadir tepat waktu, jam telat & cuti</p>
                <div class="flex items-center gap-1 text-[10px] font-bold text-indigo-600 mt-2.5 pt-2 border-t border-indigo-100/60">
                    <span>Lihat Rekap</span>
                    <i data-lucide="arrow-right" class="w-3 h-3 group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <a href="<?= url('mobile/jurnal') ?>" class="bg-gradient-to-br from-emerald-50 to-white rounded-3xl p-3.5 shadow-sm border border-emerald-100 hover:border-emerald-300 transition-all press-bounce block relative overflow-hidden group">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-lg shadow-md shadow-emerald-500/20">
                        💼
                    </div>
                    <span class="text-[9px] font-bold text-emerald-700 bg-emerald-100/70 px-2 py-0.5 rounded-full">Jurnal</span>
                </div>
                <h4 class="font-black text-slate-900 text-xs leading-tight">Jurnal Kerja Staff</h4>
                <p class="text-[10px] text-slate-500 mt-1">Isi tugas per jam & pantau laporan kerja</p>
                <div class="flex items-center gap-1 text-[10px] font-bold text-emerald-600 mt-2.5 pt-2 border-t border-emerald-100/60">
                    <span>Buka Jurnal</span>
                    <i data-lucide="arrow-right" class="w-3 h-3 group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>
        </div>
        <?php else: ?>
        <!-- Guru Pengajar (Rekap Presensi + Rekap Jurnal PIC) -->
        <div class="grid grid-cols-2 gap-3">
            <!-- Rekap Presensi & Keterlambatan -->
            <a href="<?= url('mobile/rekap-absen') ?>" class="bg-gradient-to-br from-primary-50/80 to-white rounded-3xl p-3.5 shadow-sm border border-primary-100 hover:border-primary-300 transition-all press-bounce block relative overflow-hidden group">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-10 h-10 rounded-2xl bg-primary-600 text-white flex items-center justify-center text-lg shadow-sm shadow-primary-500/20">
                        📊
                    </div>
                    <span class="text-[9.5px] font-bold text-primary-700 bg-primary-100/70 px-2 py-0.5 rounded-full">Presensi</span>
                </div>
                <h4 class="font-bold text-slate-800 text-xs leading-tight">Rekap Presensi & Terlambat</h4>
                <p class="text-[11px] text-slate-500 mt-1">Cek hadir tepat waktu, jam telat & alpa</p>
                <div class="flex items-center gap-1 text-[10px] font-bold text-primary-600 mt-2.5 pt-2 border-t border-primary-100/60">
                    <span>Lihat Rekap</span>
                    <i data-lucide="arrow-right" class="w-3 h-3 group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- Rekap Jurnal PIC & Ketuntasan KBM -->
            <a href="<?= url('mobile/rekap-jurnal') ?>" class="bg-gradient-to-br from-primary-50/80 to-white rounded-3xl p-3.5 shadow-sm border border-primary-100 hover:border-primary-300 transition-all press-bounce block relative overflow-hidden group">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-10 h-10 rounded-2xl bg-primary-600 text-white flex items-center justify-center text-lg shadow-sm shadow-primary-500/20">
                        📝
                    </div>
                    <span class="text-[9.5px] font-bold text-primary-700 bg-primary-100/70 px-2 py-0.5 rounded-full">Jurnal PIC</span>
                </div>
                <h4 class="font-bold text-slate-800 text-xs leading-tight">Rekap Jurnal & KBM Terlewat</h4>
                <p class="text-[11px] text-slate-500 mt-1">Cek sesi kosong & ketuntasan jurnal</p>
                <div class="flex items-center gap-1 text-[10px] font-bold text-primary-600 mt-2.5 pt-2 border-t border-primary-100/60">
                    <span>Lihat Rekap</span>
                    <i data-lucide="arrow-right" class="w-3 h-3 group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- 6. Motivational Banner Card -->
    <div class="bg-gradient-to-r from-primary-50 via-sky-50 to-indigo-50 rounded-3xl p-4 border border-primary-100/70 shadow-sm relative overflow-hidden flex items-center justify-between gap-3">
        
        <!-- Left: Potted plant art -->
        <div class="w-12 h-16 shrink-0 flex items-center justify-center">
            <svg class="w-10 h-14" viewBox="0 0 64 80" fill="none">
                <!-- Pot -->
                <path d="M16 48 L48 48 L44 76 L20 76 Z" fill="#3b82f6" />
                <path d="M12 44 H52 V48 H12 Z" fill="#2563eb" rx="2" />
                <!-- Plant Leaves -->
                <path d="M32 44 Q20 25 32 8 Q44 25 32 44 Z" fill="#10b981" />
                <path d="M26 40 Q10 28 16 16 Q30 28 26 40 Z" fill="#34d399" />
                <path d="M38 40 Q54 28 48 16 Q34 28 38 40 Z" fill="#059669" />
                <path d="M22 45 Q4 40 8 30 Q22 36 22 45 Z" fill="#6ee7b7" />
                <path d="M42 45 Q60 40 56 30 Q42 36 42 45 Z" fill="#047857" />
            </svg>
        </div>

        <!-- Center Text -->
        <div class="flex-1 min-w-0">
            <?php if (!empty($isSupport)): ?>
            <h4 class="font-bold text-xs text-primary-950 flex items-center gap-1 leading-snug">
                Terima kasih, Rekan Hebat! 💙
            </h4>
            <p class="text-[10px] text-slate-500 font-normal leading-tight mt-0.5">
                Dedikasi dan kerja keras Anda mendukung kelancaran seluruh operasional sekolah.
            </p>
            <?php else: ?>
            <h4 class="font-bold text-xs text-primary-950 flex items-center gap-1 leading-snug">
                Terima kasih, Guru Hebat! 💙
            </h4>
            <p class="text-[10px] text-slate-500 font-normal leading-tight mt-0.5">
                Dedikasi Anda adalah inspirasi bagi masa depan mereka.
            </p>
            <?php endif; ?>
        </div>

        <!-- Right: Hand with blue pen & sparkle decoration -->
        <div class="w-16 h-14 shrink-0 relative flex items-center justify-center">
            <span class="absolute top-0 right-1 text-primary-400 text-xs">✦</span>
            <span class="absolute bottom-1 left-0 text-sky-400 text-[10px]">✦</span>
            
            <svg class="w-14 h-14" viewBox="0 0 80 80" fill="none">
                <path d="M10 70 L45 70 C52 70 58 65 62 55 L72 35 C74 30 70 25 65 27 L50 35 L42 40 Z" fill="#fed7aa" />
                <path d="M50 70 L75 70 L75 60 L60 60 Z" fill="#3b82f6" />
                <rect x="52" y="10" width="8" height="42" rx="3" transform="rotate(35 52 10)" fill="#2563eb" />
                <polygon points="56,58 52,65 62,62" fill="#1e293b" />
            </svg>
        </div>
    </div>

</div>

<!-- Interactive Modal & Card Script for Ibadah Harian -->
<script>
    window.APP_IBADAH_BASE = '<?= rtrim(url(''), '/') ?>';
    window.PORTAL_IBADAH_CTX = {
        date: '<?= date('Y-m-d') ?>',
        guru_id: <?= (int)($teacherPegawaiId ?? 0) ?>,
        gender: '<?= e($teacherGender ?? 'P') ?>',
        serverState: <?= json_encode($todayIbadahState ?? null, JSON_UNESCAPED_UNICODE) ?>
    };

    try {
        localStorage.removeItem('portal_guru_ibadah_today');
        localStorage.removeItem('portal_bip_ibadah_today');
    } catch (e) {}

    // State Store (Authoritative dari Database Hari Ini)
    var ibadahData = window.PORTAL_IBADAH_CTX.serverState || {
        date: window.PORTAL_IBADAH_CTX.date,
        guru_id: window.PORTAL_IBADAH_CTX.guru_id,
        gender: window.PORTAL_IBADAH_CTX.gender || 'P',
        sholat: {
            subuh: { checked: false, loc: (window.PORTAL_IBADAH_CTX.gender === 'L' ? 'masjid' : 'rumah') },
            dzuhur: { checked: false, loc: (window.PORTAL_IBADAH_CTX.gender === 'L' ? 'masjid' : 'rumah') },
            ashar: { checked: false, loc: (window.PORTAL_IBADAH_CTX.gender === 'L' ? 'masjid' : 'rumah') },
            maghrib: { checked: false, loc: (window.PORTAL_IBADAH_CTX.gender === 'L' ? 'masjid' : 'rumah') },
            isya: { checked: false, loc: (window.PORTAL_IBADAH_CTX.gender === 'L' ? 'masjid' : 'rumah') }
        },
        tilawah: { checked: false, text: '', duration_seconds: 0 },
        dzikir: { istighfar: false, sholawat: false },
        tadabbur: { checked: false, text: '' },
        qiyamul_lail: { checked: false, checked_this_week: false, checked_date: null, notes: '' }
    };

    // ── 1. Sholat 5 Waktu Bottom Sheet Modal ─────────────────
    function openSholatModal() {
        const sholats = [
            { id: 'subuh', name: 'Subuh', time: '04.45' },
            { id: 'dzuhur', name: 'Dzuhur', time: '12.10' },
            { id: 'ashar', name: 'Ashar', time: '15.30' },
            { id: 'maghrib', name: 'Maghrib', time: '18.15' },
            { id: 'isya', name: 'Isya', time: '19.25' }
        ];

        // Jika Perempuan ('P'), pastikan semua tab lokasi sholat berada di Rumah
        if (ibadahData.gender === 'P') {
            sholats.forEach(s => {
                if (!ibadahData.sholat[s.id]) ibadahData.sholat[s.id] = { checked: false, loc: 'rumah' };
                ibadahData.sholat[s.id].loc = 'rumah';
            });
        }

        let listHtml = '';
        sholats.forEach(s => {
            const isChecked = ibadahData.sholat[s.id] && ibadahData.sholat[s.id].checked;
            const currentLoc = ibadahData.gender === 'P'
                ? 'rumah'
                : (ibadahData.sholat[s.id]?.loc || 'masjid');
            const isRumah = currentLoc === 'rumah';

            listHtml += `
                <div class="flex items-center justify-between p-2.5 rounded-2xl bg-slate-50 border border-slate-100 gap-2">
                    <label class="flex items-center gap-2.5 cursor-pointer min-w-0 flex-1">
                        <input type="checkbox" id="modal-sholat-${s.id}" ${isChecked ? 'checked' : ''} onchange="onModalSholatCheckChange('${s.id}', this.checked)" class="w-4 h-4 rounded text-primary-600 focus:ring-emerald-500">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 leading-tight">${s.name}</p>
                            <p class="text-[10px] text-slate-400 font-mono">${s.time} WITA</p>
                        </div>
                    </label>

                    <!-- Location Toggle Pill -->
                    <div class="flex items-center bg-white p-0.5 rounded-xl border border-slate-200 text-[10px] font-bold shrink-0" data-modal-sholat="${s.id}">
                        <button type="button" onclick="setModalSholatLoc('${s.id}', 'rumah')" class="modal-loc-rumah px-2 py-1 rounded-lg ${isRumah ? 'bg-primary-50 text-primary-700 border border-primary-200 font-bold' : 'text-slate-500 font-medium'} transition-all">
                            🏠 Rumah
                        </button>
                        <button type="button" onclick="setModalSholatLoc('${s.id}', 'masjid')" class="modal-loc-masjid px-2 py-1 rounded-lg ${!isRumah ? 'bg-primary-50 text-primary-700 border border-primary-200 font-bold' : 'text-slate-500 font-medium'} transition-all">
                            🕌 Masjid
                        </button>
                    </div>
                </div>
            `;
        });

        AndroidUI.bottomSheet({
            title: 'Sholat Fardhu 5 Waktu',
            subtitle: ibadahData.gender === 'P'
                ? 'Jenis kelamin Perempuan: centang sholat otomatis ke tab Rumah semua'
                : 'Pilih waktu sholat dan tempat pelaksanaan',
            icon: '🕌',
            iconBg: 'bg-primary-100 text-primary-700',
            content: `
                <div class="space-y-2.5 pt-1 text-left">
                    <!-- Gender Indicator / Selector -->
                    <div class="flex items-center justify-between p-2 rounded-2xl bg-slate-100 text-xs">
                        <span class="text-[11px] font-bold text-slate-600">Default Lokasi:</span>
                        <div class="flex items-center gap-1 bg-white p-0.5 rounded-xl border border-slate-200 text-[10px] font-bold">
                            <button type="button" onclick="switchModalGender('P')" id="modal-gender-p" class="px-2 py-1 rounded-lg ${ibadahData.gender === 'P' ? 'bg-pink-500 text-white' : 'text-slate-600'} transition-all">
                                👩 Perempuan (Di Rumah)
                            </button>
                            <button type="button" onclick="switchModalGender('L')" id="modal-gender-l" class="px-2 py-1 rounded-lg ${ibadahData.gender === 'L' ? 'bg-primary-600 text-white' : 'text-slate-600'} transition-all">
                                👨 Laki-laki (Di Masjid)
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1.5 max-h-[260px] overflow-y-auto no-scrollbar">
                        ${listHtml}
                    </div>
                </div>
            `,
            actions: [
                {
                    text: 'Batal',
                    className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
                },
                {
                    text: 'Simpan',
                    className: 'flex-1 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce',
                    autoClose: false,
                    onClick: async (e, btn) => {
                        AndroidUI.setButtonLoading(btn, 'Menyimpan...');
                        try {
                            ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'].forEach(s => {
                                const chk = document.getElementById(`modal-sholat-${s}`);
                                if (!ibadahData.sholat[s]) ibadahData.sholat[s] = { checked: false, loc: 'rumah' };
                                if (chk) ibadahData.sholat[s].checked = chk.checked;
                                if (ibadahData.gender === 'P') {
                                    ibadahData.sholat[s].loc = 'rumah';
                                }
                            });
                            await saveIbadahState();
                            AndroidUI.closeBottomSheet();
                            AndroidUI.toast('Data Sholat 5 Waktu tersimpan!', 'success');
                        } catch (err) {
                            console.error('Error simpan sholat:', err);
                            AndroidUI.resetButton(btn);
                            AndroidUI.toast('Gagal menyimpan sholat, coba lagi.', 'error');
                        }
                    }
                }
            ]
        });
    }

    function onModalSholatCheckChange(sholatId, isChecked) {
        if (!ibadahData.sholat[sholatId]) {
            ibadahData.sholat[sholatId] = { checked: Boolean(isChecked), loc: ibadahData.gender === 'P' ? 'rumah' : 'masjid' };
        } else {
            ibadahData.sholat[sholatId].checked = Boolean(isChecked);
        }
        // Aturan wajib: Jika guru Perempuan ('P') mencentang sholat, otomatis pindah ke tab Rumah semua
        if (ibadahData.gender === 'P' && isChecked) {
            ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'].forEach(pId => {
                setModalSholatLoc(pId, 'rumah');
            });
        }
    }

    function setModalSholatLoc(sholatId, loc) {
        // Jika jenis kelamin Perempuan ('P'), paksa tab Rumah saat memilih sholat
        const effectiveLoc = (ibadahData.gender === 'P' && loc === 'masjid') ? 'rumah' : loc;
        if (!ibadahData.sholat[sholatId]) {
            ibadahData.sholat[sholatId] = { checked: false, loc: effectiveLoc };
        } else {
            ibadahData.sholat[sholatId].loc = effectiveLoc;
        }
        if (ibadahData.gender === 'P' && loc === 'masjid') {
            AndroidUI.toast('Guru perempuan otomatis menggunakan tab Rumah', 'info');
        }
        const container = document.querySelector(`[data-modal-sholat="${sholatId}"]`);
        if (!container) return;
        const btnR = container.querySelector('.modal-loc-rumah');
        const btnM = container.querySelector('.modal-loc-masjid');
        if (effectiveLoc === 'rumah') {
            btnR.className = 'modal-loc-rumah px-2 py-1 rounded-lg bg-primary-50 text-primary-700 border border-primary-200 font-bold transition-all';
            btnM.className = 'modal-loc-masjid px-2 py-1 rounded-lg text-slate-500 font-medium transition-all';
        } else {
            btnM.className = 'modal-loc-masjid px-2 py-1 rounded-lg bg-primary-50 text-primary-700 border border-primary-200 font-bold transition-all';
            btnR.className = 'modal-loc-rumah px-2 py-1 rounded-lg text-slate-500 font-medium transition-all';
        }
    }

    function switchModalGender(gender) {
        if ((window.PORTAL_IBADAH_CTX?.gender || 'P') === 'P' && gender === 'L') {
            AndroidUI.toast('Akun guru perempuan otomatis menggunakan mode Rumah', 'info');
            return;
        }
        ibadahData.gender = gender;
        const defaultLoc = gender === 'P' ? 'rumah' : 'masjid';
        ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'].forEach(s => {
            setModalSholatLoc(s, defaultLoc);
        });
        const btnP = document.getElementById('modal-gender-p');
        const btnL = document.getElementById('modal-gender-l');
        if (btnP && btnL) {
            btnP.className = `px-2 py-1 rounded-lg ${gender === 'P' ? 'bg-pink-500 text-white' : 'text-slate-600'} transition-all`;
            btnL.className = `px-2 py-1 rounded-lg ${gender === 'L' ? 'bg-primary-600 text-white' : 'text-slate-600'} transition-all`;
        }
    }

    // ── 2. Tilawah Al-Qur'an Bottom Sheet Modal ──────────────
    function openTilawahModal() {
        AndroidUI.bottomSheet({
            title: 'Tilawah Al-Qur\'an',
            subtitle: 'Target harian membaca Al-Qur\'an',
            icon: '📖',
            iconBg: 'bg-primary-100 text-primary-600',
            content: `
                <div class="space-y-3 pt-1 text-left">
                    <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-primary-50 border border-primary-100 cursor-pointer">
                        <input type="checkbox" id="modal-check-tilawah" ${ibadahData.tilawah.checked ? 'checked' : ''} class="w-4 h-4 rounded text-primary-600 focus:ring-primary-500">
                        <span class="text-xs font-bold text-primary-900">Sudah Tilawah Hari Ini</span>
                    </label>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Capaian Ayat / Halaman / Juz</label>
                        <input type="text" id="modal-input-tilawah" value="${ibadahData.tilawah.text || ''}" placeholder="Contoh: QS. Al-Kahfi: 1-10 (Hal. 293)" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 shadow-inner">
                    </div>

                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        <button type="button" onclick="setTilawahQuick('1 Halaman')" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-primary-50 hover:text-primary-700">+ 1 Halaman</button>
                        <button type="button" onclick="setTilawahQuick('1 Ruku\'')" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-primary-50 hover:text-primary-700">+ 1 Ruku'</button>
                        <button type="button" onclick="setTilawahQuick('1/2 Juz')" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-primary-50 hover:text-primary-700">+ 1/2 Juz</button>
                        <button type="button" onclick="setTilawahQuick('1 Juz')" class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 hover:bg-primary-50 hover:text-primary-700">+ 1 Juz</button>
                    </div>
                </div>
            `,
            actions: [
                {
                    text: 'Batal',
                    className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
                },
                {
                    text: 'Simpan',
                    className: 'flex-1 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce',
                    autoClose: false,
                    onClick: async (e, btn) => {
                        AndroidUI.setButtonLoading(btn, 'Menyimpan...');
                        try {
                            const chk = document.getElementById('modal-check-tilawah');
                            const inp = document.getElementById('modal-input-tilawah');
                            ibadahData.tilawah.checked = chk ? chk.checked : false;
                            ibadahData.tilawah.text = inp ? inp.value.trim() : '';
                            await saveIbadahState();
                            AndroidUI.closeBottomSheet();
                            AndroidUI.toast('Capaian Tilawah tersimpan!', 'success');
                        } catch (err) {
                            console.error('Error simpan tilawah:', err);
                            AndroidUI.resetButton(btn);
                            AndroidUI.toast('Gagal menyimpan tilawah, coba lagi.', 'error');
                        }
                    }
                }
            ]
        });
    }

    function setTilawahQuick(str) {
        const inp = document.getElementById('modal-input-tilawah');
        const chk = document.getElementById('modal-check-tilawah');
        if (inp) inp.value = str;
        if (chk) chk.checked = true;
    }

    // ── 3. Istighfar & Sholawat Bottom Sheet Modal ───────────
    function openDzikirModal() {
        AndroidUI.bottomSheet({
            title: 'Dzikir, Istighfar & Sholawat',
            subtitle: 'Target dzikir harian 100x',
            icon: '📿',
            iconBg: 'bg-purple-100 text-purple-600',
            content: `
                <div class="space-y-2.5 pt-1 text-left">
                    <label class="flex items-center justify-between p-3 rounded-2xl bg-purple-50 border border-purple-100 cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox" id="modal-check-istighfar" ${ibadahData.dzikir.istighfar ? 'checked' : ''} class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500">
                            <div>
                                <p class="text-xs font-bold text-purple-950">Istighfar (Astaghfirullah)</p>
                                <p class="text-[10px] text-purple-700 font-medium">Target 100x sehari</p>
                            </div>
                        </div>
                        <span class="text-xs font-black text-purple-700 bg-white px-2 py-1 rounded-xl border border-purple-200">100x</span>
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-2xl bg-purple-50 border border-purple-100 cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <input type="checkbox" id="modal-check-sholawat" ${ibadahData.dzikir.sholawat ? 'checked' : ''} class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500">
                            <div>
                                <p class="text-xs font-bold text-purple-950">Sholawat Nabi</p>
                                <p class="text-[10px] text-purple-700 font-medium">Target 100x sehari</p>
                            </div>
                        </div>
                        <span class="text-xs font-black text-purple-700 bg-white px-2 py-1 rounded-xl border border-purple-200">100x</span>
                    </label>
                </div>
            `,
            actions: [
                {
                    text: 'Batal',
                    className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
                },
                {
                    text: 'Simpan',
                    className: 'flex-1 py-3 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce',
                    autoClose: false,
                    onClick: async (e, btn) => {
                        AndroidUI.setButtonLoading(btn, 'Menyimpan...');
                        try {
                            const ci = document.getElementById('modal-check-istighfar');
                            const cs = document.getElementById('modal-check-sholawat');
                            ibadahData.dzikir.istighfar = ci ? ci.checked : false;
                            ibadahData.dzikir.sholawat = cs ? cs.checked : false;
                            await saveIbadahState();
                            AndroidUI.closeBottomSheet();
                            AndroidUI.toast('Target Dzikir tersimpan!', 'success');
                        } catch (err) {
                            console.error('Error simpan dzikir:', err);
                            AndroidUI.resetButton(btn);
                            AndroidUI.toast('Gagal menyimpan dzikir, coba lagi.', 'error');
                        }
                    }
                }
            ]
        });
    }

    // ── 4. Tadabbur Ayat Bottom Sheet Modal ──────────────────
    function openTadabburModal() {
        AndroidUI.bottomSheet({
            title: 'Tadabbur Ayat & Tadzkirah',
            subtitle: 'Refleksi renungan ayat & nasihat hari ini',
            icon: '💡',
            iconBg: 'bg-amber-100 text-amber-700',
            content: `
                <div class="space-y-3 pt-1 text-left">
                    <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-amber-50 border border-amber-100 cursor-pointer">
                        <input type="checkbox" id="modal-check-tadabbur" ${ibadahData.tadabbur.checked ? 'checked' : ''} class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500">
                        <span class="text-xs font-bold text-amber-950">Sudah Tadabbur Ayat Hari Ini</span>
                    </label>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tadabbur / Hikmah</label>
                        <textarea id="modal-input-tadabbur" rows="3" placeholder="Tuliskan hikmah & renungan ayat yang Anda pelajari hari ini..." class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-inner resize-none leading-relaxed">${ibadahData.tadabbur.text || ''}</textarea>
                    </div>
                </div>
            `,
            actions: [
                {
                    text: 'Batal',
                    className: 'flex-1 py-3 bg-slate-100 text-slate-700 font-bold text-xs rounded-2xl text-center'
                },
                {
                    text: 'Simpan',
                    className: 'flex-1 py-3 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce',
                    autoClose: false,
                    onClick: async (e, btn) => {
                        AndroidUI.setButtonLoading(btn, 'Menyimpan...');
                        try {
                            const ct = document.getElementById('modal-check-tadabbur');
                            const it = document.getElementById('modal-input-tadabbur');
                            ibadahData.tadabbur.checked = ct ? ct.checked : false;
                            ibadahData.tadabbur.text = it ? it.value.trim() : '';
                            await saveIbadahState();
                            AndroidUI.closeBottomSheet();
                            AndroidUI.toast('Catatan Tadabbur tersimpan!', 'success');
                        } catch (err) {
                            console.error('Error simpan tadabbur:', err);
                            AndroidUI.resetButton(btn);
                            AndroidUI.toast('Gagal menyimpan tadabbur, coba lagi.', 'error');
                        }
                    }
                }
            ]
        });

        setTimeout(() => {
            const ta = document.getElementById('modal-input-tadabbur');
            if (ta) ta.focus();
        }, 350);
    }

    // ── Direct Toggle for Tilawah, Dzikir, Tadabbur (1-Click Instant Check) ──
    function toggleDirectIbadah(type) {
        if (type === 'tilawah') {
            ibadahData.tilawah.checked = !ibadahData.tilawah.checked;
            const msg = ibadahData.tilawah.checked ? 'Tilawah dicentang selesai ✓' : 'Tilawah dibatalkan';
            AndroidUI.toast(msg, ibadahData.tilawah.checked ? 'success' : 'info');
        } else if (type === 'dzikir') {
            const isDone = ibadahData.dzikir.istighfar && ibadahData.dzikir.sholawat;
            ibadahData.dzikir.istighfar = !isDone;
            ibadahData.dzikir.sholawat = !isDone;
            const msg = !isDone ? 'Dzikir 100x dicentang selesai ✓' : 'Dzikir dibatalkan';
            AndroidUI.toast(msg, !isDone ? 'success' : 'info');
        } else if (type === 'tadabbur') {
            ibadahData.tadabbur.checked = !ibadahData.tadabbur.checked;
            const msg = ibadahData.tadabbur.checked ? 'Tadabbur dicentang selesai ✓ (100%)' : 'Tadabbur dibatalkan (0%)';
            AndroidUI.toast(msg, ibadahData.tadabbur.checked ? 'success' : 'info');
        } else if (type === 'qiyamul_lail') {
            if (!ibadahData.qiyamul_lail) {
                ibadahData.qiyamul_lail = { checked: false, checked_this_week: false, checked_date: null, notes: '' };
            }
            ibadahData.qiyamul_lail.checked = true;
            ibadahData.qiyamul_lail.checked_this_week = true;
            ibadahData.qiyamul_lail.checked_date = window.PORTAL_IBADAH_CTX?.date || new Date().toISOString().slice(0, 10);
            AndroidUI.toast('MasyaAllah! Qiyamul Lail pekan ini selesai (100%) ✓ — muncul kembali pekan depan.', 'success');
        }

        if (navigator.vibrate) navigator.vibrate(25);
        saveIbadahState();
    }

    // ── Save & Render Main Cards ────────────────────────────
    async function saveIbadahState() {
        // Pastikan untuk guru Perempuan ('P') lokasi semua sholat tersimpan sebagai 'rumah'
        if (ibadahData.gender === 'P') {
            ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'].forEach(s => {
                if (!ibadahData.sholat[s]) ibadahData.sholat[s] = { checked: false, loc: 'rumah' };
                ibadahData.sholat[s].loc = 'rumah';
            });
        }

        if (window.MobileAPI && MobileAPI.ibadah) {
            ibadahData = MobileAPI.ibadah.normalizeState(ibadahData, window.PORTAL_IBADAH_CTX?.gender);
            MobileAPI.ibadah.save(ibadahData);
        }
        renderIbadahCards();

        try {
            const endpoint = `${window.APP_IBADAH_BASE}/mobile/ibadah/simpan`;
            let resJson = null;

            if (window.MobileAPI && MobileAPI.ibadah) {
                resJson = await MobileAPI.ibadah.syncToServer(ibadahData, window.APP_IBADAH_BASE);
            } else {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(ibadahData)
                });
                resJson = await res.json();
            }

            if (resJson && resJson.success && resJson.data) {
                ibadahData = resJson.data;
                if (window.PORTAL_IBADAH_CTX) {
                    window.PORTAL_IBADAH_CTX.serverState = resJson.data;
                }
                renderIbadahCards();
            } else if (resJson && resJson.session_expired) {
                window.location.href = resJson.redirect || `${window.APP_IBADAH_BASE}/mobile/login?restore=1`;
            }
        } catch (err) {
            console.warn('Gagal menyinkronkan ibadah ke server:', err);
        }
    }

    function renderIbadahCards() {
        const cardSholat = document.getElementById('card-ibadah-sholat');
        const badgeSholat = document.getElementById('badge-ibadah-sholat');
        const subSholat = document.getElementById('sub-ibadah-sholat');
        if (!cardSholat || !badgeSholat || !subSholat) return;

        // 1. Sholat Card
        let sholatDone = 0;
        ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'].forEach(s => {
            if (ibadahData.sholat && ibadahData.sholat[s] && ibadahData.sholat[s].checked) sholatDone++;
        });

        if (sholatDone === 5) {
            badgeSholat.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-primary-500 text-white flex items-center justify-center text-[8px] font-bold shadow-xs';
            badgeSholat.innerHTML = '✓';
            subSholat.textContent = '5/5 ✓';
            cardSholat.classList.add('border-primary-200', 'bg-primary-50/20');
        } else if (sholatDone > 0) {
            badgeSholat.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[8px] font-bold';
            badgeSholat.innerHTML = `${sholatDone}`;
            subSholat.textContent = `${sholatDone}/5`;
            cardSholat.classList.remove('border-primary-200', 'bg-primary-50/20');
        } else {
            badgeSholat.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-[8px] font-bold';
            badgeSholat.innerHTML = '⋯';
            subSholat.textContent = '0/5';
            cardSholat.classList.remove('border-primary-200', 'bg-primary-50/20');
        }

        // 2. Tilawah Card
        const cardTilawah = document.getElementById('card-ibadah-tilawah');
        const badgeTilawah = document.getElementById('badge-ibadah-tilawah');
        const subTilawah = document.getElementById('sub-ibadah-tilawah');
        const tilawahDone = !!(ibadahData.tilawah && ibadahData.tilawah.checked);

        if (tilawahDone) {
            badgeTilawah.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-primary-500 text-white flex items-center justify-center text-[8px] font-bold shadow-xs';
            badgeTilawah.innerHTML = '✓';
            subTilawah.textContent = 'Selesai ✓';
            cardTilawah.classList.add('border-primary-200', 'bg-primary-50/20');
        } else {
            badgeTilawah.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-[8px] font-bold';
            badgeTilawah.innerHTML = '⋯';
            subTilawah.textContent = 'Belum';
            cardTilawah.classList.remove('border-primary-200', 'bg-primary-50/20');
        }

        // 3. Dzikir Card
        const cardDzikir = document.getElementById('card-ibadah-dzikir');
        const badgeDzikir = document.getElementById('badge-ibadah-dzikir');
        const subDzikir = document.getElementById('sub-ibadah-dzikir');

        let dzikirCount = 0;
        if (ibadahData.dzikir && ibadahData.dzikir.istighfar) dzikirCount++;
        if (ibadahData.dzikir && ibadahData.dzikir.sholawat) dzikirCount++;

        if (dzikirCount === 2) {
            badgeDzikir.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-purple-500 text-white flex items-center justify-center text-[8px] font-bold shadow-xs';
            badgeDzikir.innerHTML = '✓';
            subDzikir.textContent = '2/2 ✓';
            cardDzikir.classList.add('border-purple-200', 'bg-purple-50/20');
        } else if (dzikirCount === 1) {
            badgeDzikir.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[8px] font-bold';
            badgeDzikir.innerHTML = '1';
            subDzikir.textContent = '1/2';
            cardDzikir.classList.remove('border-purple-200', 'bg-purple-50/20');
        } else {
            badgeDzikir.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-[8px] font-bold';
            badgeDzikir.innerHTML = '⋯';
            subDzikir.textContent = '0/2';
            cardDzikir.classList.remove('border-purple-200', 'bg-purple-50/20');
        }

        // 4. Tadabbur Card
        const cardTadabbur = document.getElementById('card-ibadah-tadabbur');
        const badgeTadabbur = document.getElementById('badge-ibadah-tadabbur');
        const subTadabbur = document.getElementById('sub-ibadah-tadabbur');
        const tadabburDone = !!(ibadahData.tadabbur && ibadahData.tadabbur.checked);

        if (tadabburDone) {
            badgeTadabbur.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[8px] font-bold shadow-xs';
            badgeTadabbur.innerHTML = '✓';
            subTadabbur.textContent = 'Tercatat ✓';
            cardTadabbur.classList.add('border-amber-200', 'bg-amber-50/20');
        } else {
            badgeTadabbur.className = 'absolute top-1.5 right-1.5 w-3.5 h-3.5 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-[8px] font-bold';
            badgeTadabbur.innerHTML = '⋯';
            subTadabbur.textContent = 'Belum';
            cardTadabbur.classList.remove('border-amber-200', 'bg-amber-50/20');
        }

        // 5. Qiyamul Lail Pekanan Card (Auto-Hide jika pekan ini sudah dicentang, muncul kembali pekan depan)
        const cardQl = document.getElementById('card-ibadah-qiyamul-lail');
        const qlDoneWeek = !!(ibadahData.qiyamul_lail && (ibadahData.qiyamul_lail.checked_this_week || ibadahData.qiyamul_lail.checked));
        if (cardQl) {
            if (qlDoneWeek) {
                cardQl.classList.add('hidden');
            } else {
                cardQl.classList.remove('hidden');
            }
        }

        // Total Completed Count
        let totalCompleted = 0;
        if (sholatDone === 5) totalCompleted++;
        if (tilawahDone) totalCompleted++;
        if (dzikirCount === 2) totalCompleted++;
        if (tadabburDone) totalCompleted++;
        if (qlDoneWeek) totalCompleted++;

        const totalBadge = document.getElementById('ibadah-total-badge');
        if (totalBadge) {
            totalBadge.textContent = `${totalCompleted}/5 Selesai`;
            if (totalCompleted === 5) {
                totalBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-primary-600 text-white shadow-xs';
            } else {
                totalBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-primary-50 text-primary-700 border border-primary-200';
            }
        }
    }

    function loadSavedIbadah() {
        if (window.MobileAPI && MobileAPI.ibadah) {
            ibadahData = MobileAPI.ibadah.setServerState(window.PORTAL_IBADAH_CTX.serverState || ibadahData);
        }
        renderIbadahCards();
    }

    async function refreshIbadahFromServer() {
        if (!document.getElementById('card-ibadah-sholat')) return;
        try {
            const res = await fetch(`${window.APP_IBADAH_BASE}/mobile/api/ibadah/today`, {
                method: 'GET',
                credentials: 'same-origin'
            });
            const json = await res.json();
            if (json && json.success && json.data) {
                if (window.PORTAL_IBADAH_CTX) {
                    window.PORTAL_IBADAH_CTX.serverState = json.data;
                }
                ibadahData = (window.MobileAPI && MobileAPI.ibadah)
                    ? MobileAPI.ibadah.setServerState(json.data)
                    : json.data;
                renderIbadahCards();
            }
        } catch (e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', loadSavedIbadah);
    } else {
        loadSavedIbadah();
    }

    if (!window._berandaIbadahListenersBound) {
        window._berandaIbadahListenersBound = true;
        window.addEventListener('focus', refreshIbadahFromServer);
        if (window.MobileAPI && MobileAPI.events) {
            MobileAPI.events.on('ibadah:updated', (data) => {
                ibadahData = data;
                renderIbadahCards();
            });
        }
    }

    // Sync Server Attendance State
    window.SERVER_JAM_PULANG_MULAI = <?= json_encode($jamPulangMulai ?? '15:00:00') ?>;
    window.SERVER_JAM_MASUK_BATAS = <?= json_encode($jamMasukBatas ?? '07:30:00') ?>;
    window.SERVER_ATTENDANCE_TODAY = <?= json_encode($todayAttendance ?? null) ?>;
    if (window.SERVER_ATTENDANCE_TODAY && typeof syncAttendanceFromTodayData === 'function') {
        syncAttendanceFromTodayData(window.SERVER_ATTENDANCE_TODAY);
    }
</script>
