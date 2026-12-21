<?php
/**
 * Sidebar Khusus Modul Data KPI Pegawai - Portal BIP
 */
$currentTab = $filters['tab'] ?? ($_GET['tab'] ?? 'dashboard');
$curFolderId = (int)($filters['folder_id'] ?? 0);
$fQuery = $curFolderId > 0 ? '&folder_id=' . $curFolderId : '';

$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$dStats = $dashboard['stats'] ?? [];
$sbPending = (int)($dStats['menunggu'] ?? 0);
$sbPct = (float)($dStats['pct_kumpul'] ?? 0);
$sbAvg = (float)($dStats['avg_nilai'] ?? 0);
$sbFolderObj = $activeFolder ?? ($sidebarFolder ?? null);
$sbFolderName = $sbFolderObj['nama_folder'] ?? 'Belum Ada Folder';
$sbFolderAccepting = $sbFolderObj ? KpiModel::isFolderAccepting($sbFolderObj) : false;
$sbFolderState = $sbFolderObj ? KpiModel::getFolderStateCode($sbFolderObj) : 'tutup';
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Data KPI">

    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center shadow-lg text-white font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Data KPI</h1>
                <p class="text-primary-300 text-xs truncate">Kinerja &amp; Penilaian Pegawai</p>
            </div>
        </div>

        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800 transition-colors" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Active Folder Live Card -->
    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/40 rounded-xl p-3 border border-primary-800/60">
            <div class="flex items-center justify-between text-xs mb-1">
                <span class="text-primary-300 font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full <?= $sbFolderAccepting ? 'bg-emerald-400 animate-pulse' : ($sbFolderState === 'expired' ? 'bg-rose-400' : 'bg-slate-400') ?>"></span>
                    <?= $sbFolderAccepting ? 'Aktif Menerima' : ($sbFolderState === 'expired' ? 'Waktu Habis' : 'Folder Tutup') ?>
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-200 border border-sky-400/30">
                    <?= number_format($sbPct, 0) ?>%
                </span>
            </div>
            <div class="text-white font-bold text-xs tracking-wide truncate" title="<?= e($sbFolderName) ?>">
                <?= e($sbFolderName) ?>
            </div>
            <div class="flex items-center justify-between text-[11px] text-primary-300 mt-1.5 pt-1.5 border-t border-primary-800/40">
                <span>Rata2: <strong class="text-white"><?= $sbAvg > 0 ? number_format($sbAvg, 1) : '-' ?></strong></span>
                <span>Pending: <strong class="text-amber-300"><?= $sbPending ?></strong></span>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Menu Data KPI
            </h3>
            <ul class="space-y-1">
                <?php
                $menuItems = [
                    [
                        'key'   => 'dashboard',
                        'label' => 'Dashboard',
                        'show'  => !empty($isPersonal) || RBAC::hasPermission('kpi.dashboard'),
                        'badge' => 0,
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>',
                    ],
                    [
                        'key'   => 'data',
                        'label' => !empty($isPersonal) ? 'KPI Saya' : 'Data KPI',
                        'show'  => !empty($isPersonal) || RBAC::hasAnyPermission(['kpi.data.view', 'kpi.data.create', 'kpi.data.update', 'kpi.data.broadcast', 'kpi.folder.view', 'kpi.folder.create']),
                        'badge' => !empty($isPersonal) ? 0 : $sbPending,
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>',
                    ],
                    [
                        'key'   => 'penilaian',
                        'label' => 'Data Penilaian KPI',
                        'show'  => empty($isPersonal) && (!empty($access['can_nilai']) || !empty($access['can_approve']) || RBAC::hasAnyPermission(['kpi.penilaian.view', 'kpi.penilaian.create', 'kpi.penilaian.update', 'kpi.penilaian.approve'])),
                        'badge' => 0,
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" /></svg>',
                    ],
                    [
                        'key'   => 'riwayat',
                        'label' => 'Riwayat KPI',
                        'show'  => !empty($isPersonal) || RBAC::hasAnyPermission(['kpi.riwayat.view', 'kpi.riwayat.export']),
                        'badge' => 0,
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
                    ],
                ];
                foreach ($menuItems as $m):
                    if (!$m['show']) continue;
                    $isActive = ($currentTab === $m['key']);
                    $tabHref = in_array($m['key'], ['data', 'riwayat'], true)
                        ? url('kelola-kpi?tab=' . $m['key'])
                        : url('kelola-kpi?tab=' . $m['key'] . $fQuery);
                ?>
                    <li>
                        <a href="<?= $tabHref ?>"
                           class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm transition-all duration-200 group <?= $isActive ? 'bg-primary-600/30 text-white font-semibold shadow-sm border border-primary-500/40' : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent' ?>">
                            <span class="flex items-center gap-3 min-w-0">
                                <span class="w-5 h-5 shrink-0 <?= $isActive ? 'text-white' : 'text-primary-400 group-hover:text-primary-300' ?>"><?= $m['icon'] ?></span>
                                <span class="truncate"><?= e($m['label']) ?></span>
                            </span>
                            <?php if (!empty($m['badge'])): ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-400 text-slate-900 shrink-0"><?= (int)$m['badge'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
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
