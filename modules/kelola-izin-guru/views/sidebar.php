<?php
/**
 * Sidebar Khusus Modul Kelola Izin Pegawai - Portal BIP
 */
$currentTab = $activeTab ?? ($_GET['tab'] ?? 'dashboard');
$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$sbDailyTotal   = (int)($dashboardData['daily_total'] ?? 0);
$sbPendingTotal = (int)($dashboardData['total_pending'] ?? 0);
$sbMyTurnCount  = (int)($dashboardData['my_turn_pending'] ?? 0);
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Modul Kelola Izin Pegawai">

    <!-- Sidebar Header -->
    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= e($sbLogo) ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-sky-400 to-primary-600 flex items-center justify-center shadow-lg shadow-primary-500/20 text-white font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Kelola Izin Pegawai</h1>
                <p class="text-primary-300 text-xs truncate">Guru PAUD–SMA &amp; Support System</p>
            </div>
        </div>

        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800 transition-colors" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Status Ringkas Harian -->
    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/40 rounded-xl p-3 border border-primary-800/60">
            <div class="flex items-center justify-between text-xs mb-1">
                <span class="text-primary-300 font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-sky-400 animate-pulse"></span>
                    Izin Hari Ini
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-200 border border-sky-400/30">
                    <?= date('d M Y') ?>
                </span>
            </div>
            <div class="text-white font-extrabold text-sm mt-1">
                <?= $sbDailyTotal ?> Pegawai Izin
            </div>
            <p class="text-primary-300 text-[11px] mt-0.5 truncate">
                <?= $sbMyTurnCount > 0 ? ($sbMyTurnCount . ' menunggu persetujuan Anda') : ($sbPendingTotal . ' total antrean approval') ?>
            </p>
        </div>
    </div>

    <!-- Navigation -->
    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Menu Izin Pegawai
            </h3>
            <ul class="space-y-1">
                <?php
                $renderIzinMenu = function (string $label, string $tabKey, string $iconSvg, string $currentTab, ?int $badge = null, string $badgeClass = 'bg-amber-500 text-white'): void {
                    $isActive = ($currentTab === $tabKey);
                    $cls = $isActive
                        ? 'bg-primary-600/35 text-white font-semibold shadow-sm border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                    $iconCls = $isActive ? 'text-white' : 'text-primary-400 group-hover:text-primary-200';
                    $href = url('kelola-izin-guru?tab=' . $tabKey);
                    echo '<li><a href="' . e($href) . '" class="flex items-center justify-between px-3 py-2.5 rounded-xl transition-all duration-200 group ' . $cls . '">';
                    echo '<div class="flex items-center gap-3 min-w-0">';
                    echo '<div class="w-5 h-5 [&>svg]:w-5 [&>svg]:h-5 ' . $iconCls . ' shrink-0">' . $iconSvg . '</div>';
                    echo '<span class="text-sm truncate">' . e($label) . '</span>';
                    echo '</div>';
                    if ($badge !== null && $badge > 0) {
                        echo '<span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full ' . $badgeClass . ' shrink-0">' . $badge . '</span>';
                    }
                    echo '</a></li>';
                };

                if (RBAC::hasPermission('izin_guru.dashboard')) {
                    $renderIzinMenu(
                        'Dashboard Harian',
                        'dashboard',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/></svg>',
                        $currentTab,
                        $sbDailyTotal > 0 ? $sbDailyTotal : null,
                        'bg-sky-500 text-white'
                    );
                }

                if (RBAC::hasAnyPermission(['izin_guru.verifikasi.view', 'izin_guru.verifikasi.approve', 'izin_guru.approve']) || Auth::isSuperAdmin()) {
                    $renderIzinMenu(
                        'Verifikasi & Approve',
                        'approve',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',
                        $currentTab,
                        $sbPendingTotal,
                        $sbMyTurnCount > 0 ? 'bg-rose-500 text-white' : 'bg-amber-500 text-white'
                    );
                }

                if (RBAC::hasAnyPermission(['izin_guru.pengajuan.view', 'izin_guru.pengajuan.create', 'izin_guru.pengajuan.update'])) {
                    $renderIzinMenu(
                        'Data Pengajuan',
                        'pengajuan',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>',
                        $currentTab
                    );
                }

                if (RBAC::hasAnyPermission(['izin_guru.riwayat.view', 'izin_guru.verifikasi.approve'])) {
                    $renderIzinMenu(
                        'Riwayat Persetujuan',
                        'riwayat',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>',
                        $currentTab
                    );
                }

                if (RBAC::hasAnyPermission(['izin_guru.hierarki.view', 'izin_guru.hierarki.update']) || Auth::isSuperAdmin()) {
                    $renderIzinMenu(
                        'Hierarki Approval',
                        'hierarki',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0 0 20.25 18V6A2.25 2.25 0 0 0 18 3.75H6A2.25 2.25 0 0 0 3.75 6v12A2.25 2.25 0 0 0 6 20.25Z"/></svg>',
                        $currentTab
                    );
                }
                ?>
            </ul>
        </div>
    </div>

    <!-- Sidebar Footer -->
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
