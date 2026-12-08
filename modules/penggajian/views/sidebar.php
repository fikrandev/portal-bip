<?php
/**
 * Sidebar Khusus Modul Penggajian (Group Keuangan) - Portal BIP
 */
$currentTab = $activeTab ?? ($_GET['tab'] ?? 'dashboard');
$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$totalPeg = (int)($dashboardData['total_pegawai'] ?? 0);
$totalGrup = (int)($dashboardData['total_grup'] ?? 0);
$latestTotal = (float)($dashboardData['latest_grup']['total_gaji_bersih'] ?? 0);
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Penggajian">

    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-lg text-white font-bold shrink-0">
                    Rp
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Penggajian</h1>
                <p class="text-primary-300 text-xs truncate">Keuangan &amp; Remunerasi</p>
            </div>
        </div>

        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800 transition-colors" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/40 rounded-xl p-3 border border-primary-800/60">
            <div class="flex items-center justify-between text-xs mb-1">
                <span class="text-primary-300 font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Group Keuangan
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <?= number_format($totalGrup) ?> Grup
                </span>
            </div>
            <div class="text-white font-bold text-xs tracking-wide truncate">
                Rp <?= number_format($latestTotal, 0, ',', '.') ?>
            </div>
            <div class="flex items-center justify-between text-[11px] text-primary-300 mt-1.5 pt-1.5 border-t border-primary-800/40">
                <span>Pegawai Aktif: <strong class="text-emerald-300"><?= number_format($totalPeg) ?></strong></span>
                <span>Guru: <strong class="text-sky-300"><?= (int)($dashboardData['total_guru'] ?? 0) ?></strong></span>
                <span>Support: <strong class="text-amber-300"><?= (int)($dashboardData['total_staff'] ?? 0) ?></strong></span>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Menu Penggajian
            </h3>
            <ul class="space-y-1">
                <?php
                $menuItems = [
                    [
                        'key'   => 'dashboard',
                        'label' => 'Dashboard',
                        'perms' => ['penggajian.dashboard'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>',
                        'badge' => null,
                    ],
                    [
                        'key'   => 'data',
                        'label' => 'Data Gaji',
                        'perms' => ['penggajian.data.view', 'penggajian.data.create', 'penggajian.data.update', 'penggajian.data.approve', 'penggajian.data.export'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>',
                        'badge' => $totalGrup > 0 ? $totalGrup : null,
                    ],
                    [
                        'key'   => 'referensi',
                        'label' => 'Referensi Gaji',
                        'perms' => ['penggajian.referensi.view', 'penggajian.referensi.create', 'penggajian.referensi.update'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" /></svg>',
                        'badge' => null,
                    ],
                ];
                foreach ($menuItems as $m):
                    if (!empty($m['perms']) && !RBAC::hasAnyPermission($m['perms'])) {
                        continue;
                    }
                    $isActive = ($currentTab === $m['key']);
                    $activeClass = $isActive
                        ? 'bg-primary-600/30 text-white font-semibold shadow-sm border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                    $iconClass = $isActive ? 'text-white' : 'text-primary-400 group-hover:text-primary-300';
                ?>
                    <li>
                        <a href="<?= url('penggajian?tab=' . $m['key']) ?>"
                           class="flex items-center justify-between px-3 py-2.5 rounded-xl transition-all duration-200 group <?= $activeClass ?>">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-5 h-5 [&>svg]:w-5 [&>svg]:h-5 <?= $iconClass ?> transition-colors shrink-0"><?= $m['icon'] ?></div>
                                <span class="text-sm truncate"><?= e($m['label']) ?></span>
                            </div>
                            <?php if (!empty($m['badge'])): ?>
                                <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full bg-emerald-500 text-white shrink-0"><?= (int)$m['badge'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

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
