<?php
/**
 * Sidebar Khusus Modul Kelola Ujian - Portal BIP
 */
$currentTab = $tab ?? ($_GET['tab'] ?? 'dashboard');
$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$sbStats = $dashboardStats ?? [];
$sbUjianAktif = (int)($sbStats['ujian_aktif'] ?? 0);
$sbUjianQuran = (int)($sbStats['ujian_quran'] ?? 0);
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Modul Kelola Ujian">

    <!-- Sidebar Header -->
    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo Sekolah" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-indigo-400 to-indigo-600 flex items-center justify-center shadow-lg text-white font-bold shrink-0">
                    📝
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Kelola Ujian</h1>
                <p class="text-primary-300 text-xs truncate">Sekolah, Qur'an &amp; CBT</p>
            </div>
        </div>
        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800 transition-colors" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Quick Status Card -->
    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/40 rounded-xl p-3 border border-primary-800/60 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
                <span class="text-primary-300 font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Ujian Aktif
                </span>
                <span class="text-xs font-extrabold text-emerald-300"><?= $sbUjianAktif ?> Sesi</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-primary-300 pt-1 border-t border-primary-800/40">
                <span>Portal Siswa:</span>
                <a href="<?= url('ujian') ?>" target="_blank" class="font-bold text-sky-300 hover:underline">/ujian ↗</a>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">Menu Kelola Ujian</h3>
            <ul class="space-y-1">
                <?php
                $isAssignedPenilai = !empty($access['assigned_quran_ids']);
                $navItems = [
                    [
                        'key'   => 'dashboard',
                        'label' => 'Dashboard Ujian',
                        'show'  => RBAC::hasPermission('ujian.dashboard') || $isAssignedPenilai,
                        'icon'  => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>',
                        'badge' => null,
                    ],
                    [
                        'key'   => 'grup',
                        'label' => 'Grup Ujian',
                        'show'  => RBAC::hasAnyPermission(['ujian.grup.view', 'ujian.grup.create', 'ujian.grup.update']),
                        'icon'  => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" /></svg>',
                        'badge' => null,
                    ],
                    [
                        'key'   => 'ujian',
                        'label' => 'Buat & Daftar Ujian',
                        'show'  => RBAC::hasAnyPermission(['ujian.sesi.view', 'ujian.sesi.create', 'ujian.sesi.update', 'ujian.sesi.reset']),
                        'icon'  => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" /></svg>',
                        'badge' => $sbUjianAktif > 0 ? $sbUjianAktif : null,
                    ],
                    [
                        'key'   => 'penilai_quran',
                        'label' => 'Penilaian Qur\'an',
                        'show'  => $isAssignedPenilai || RBAC::hasAnyPermission(['ujian.penilai_quran.view', 'ujian.penilai_quran.create', 'ujian.penilai_quran.update', 'ujian.penilai_quran.approve']),
                        'icon'  => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" /></svg>',
                        'badge' => $sbUjianQuran > 0 ? $sbUjianQuran : null,
                    ],
                    [
                        'key'   => 'nilai',
                        'label' => 'Data & Rekap Nilai',
                        'show'  => RBAC::hasAnyPermission(['ujian.nilai.view', 'ujian.nilai.update', 'ujian.nilai.approve', 'ujian.nilai.export']),
                        'icon'  => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>',
                        'badge' => null,
                    ],
                ];

                foreach ($navItems as $item):
                    if (isset($item['show']) && !$item['show']) {
                        continue;
                    }
                    $isActive = ($currentTab === $item['key']);
                    $activeCls = $isActive
                        ? 'bg-primary-600/30 text-white font-semibold shadow-sm border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                    $iconCls = $isActive ? 'text-white' : 'text-primary-400 group-hover:text-primary-300';
                ?>
                    <li>
                        <a href="<?= url('kelola-ujian?tab=' . $item['key']) ?>"
                           class="flex items-center justify-between px-3 py-2.5 rounded-xl transition-all duration-200 group <?= $activeCls ?>">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-5 h-5 <?= $iconCls ?> shrink-0"><?= $item['icon'] ?></div>
                                <span class="text-sm truncate"><?= e($item['label']) ?></span>
                            </div>
                            <?php if (!empty($item['badge'])): ?>
                                <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-emerald-500 text-white shrink-0"><?= (int)$item['badge'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Sidebar Footer (Seragam di Seluruh Modul Portal BIP) -->
    <div class="p-4 border-t border-primary-800/50 bg-primary-950/20 shrink-0">
        <a href="<?= url('dashboard') ?>"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-primary-200 hover:text-white hover:bg-primary-800/60 transition-all duration-200 group">
            <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            <span class="truncate">Kembali ke Portal Utama</span>
        </a>
    </div>
</aside>
