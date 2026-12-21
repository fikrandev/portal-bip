<?php
/**
 * Sidebar Khusus Modul Kelola Qur'an Pegawai - Portal BIP
 */
$currentTab = $filters['tab'] ?? ($_GET['tab'] ?? 'dashboard');
$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$totalPegSb     = (int)($summary['total_pegawai'] ?? 0);
$tercapaiSb     = (int)($summary['tercapai_bulanan'] ?? 0);
$totalJuzSb     = (float)($summary['total_juz_ziyadah'] ?? 0);
$setoranBulanSb = (int)($summary['setoran_bulan_ini'] ?? 0);
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Kelola Qur'an Pegawai">

    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg text-white font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Qur'an Pegawai</h1>
                <p class="text-primary-300 text-xs truncate">Tahfidz &amp; Target Guru</p>
            </div>
        </div>

        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800 transition-colors" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Live Sync Summary Card -->
    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/40 rounded-xl p-3 border border-primary-800/60">
            <div class="flex items-center justify-between text-xs mb-1">
                <span class="text-primary-300 font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Sync Portal Mobile
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-200 border border-emerald-400/30">
                    <?= number_format($totalJuzSb, 1) ?> Juz
                </span>
            </div>
            <div class="text-white font-bold text-xs tracking-wide truncate">
                <?= number_format($setoranBulanSb) ?> Setoran Bulan Ini
            </div>
            <div class="flex items-center justify-between text-[11px] text-primary-300 mt-1.5 pt-1.5 border-t border-primary-800/40">
                <span>Pegawai: <strong class="text-white"><?= $totalPegSb ?></strong></span>
                <span>Capai Target: <strong class="text-emerald-300"><?= $tercapaiSb ?></strong></span>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Menu Qur'an Pegawai
            </h3>
            <ul class="space-y-1">
                <?php
                $menuItems = [
                    [
                        'key'   => 'dashboard',
                        'label' => 'Dashboard',
                        'perms' => ['quran_pegawai.dashboard'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>',
                    ],
                    [
                        'key'   => 'target',
                        'label' => 'Target Hafalan',
                        'perms' => ['quran_pegawai.target.view', 'quran_pegawai.target.create', 'quran_pegawai.target.update'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
                    ],
                    [
                        'key'   => 'grup',
                        'label' => "Grup Qur'an",
                        'perms' => ['quran_pegawai.grup.view', 'quran_pegawai.grup.create', 'quran_pegawai.grup.update'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>',
                    ],
                    [
                        'key'   => 'data',
                        'label' => 'Data Hafalan',
                        'perms' => ['quran_pegawai.data.view', 'quran_pegawai.data.create', 'quran_pegawai.data.update', 'quran_pegawai.data.approve'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" /></svg>',
                    ],
                    [
                        'key'   => 'riwayat',
                        'label' => 'Riwayat Setoran',
                        'perms' => ['quran_pegawai.riwayat.view', 'quran_pegawai.data.view'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
                    ],
                    [
                        'key'   => 'laporan',
                        'label' => 'Laporan Target',
                        'perms' => ['quran_pegawai.laporan.view', 'quran_pegawai.laporan.export'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>',
                    ],
                ];
                foreach ($menuItems as $it):
                    if (!empty($it['perms']) && !RBAC::hasAnyPermission($it['perms'])) {
                        continue;
                    }
                    $isAct = ($currentTab === $it['key']);
                    $cls = $isAct
                        ? 'bg-primary-600/30 text-white font-semibold shadow-sm border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                    $iconCls = $isAct ? 'text-white' : 'text-primary-400 group-hover:text-primary-300';
                ?>
                    <li>
                        <a href="<?= url('kelola-quran-pegawai?tab=' . $it['key']) ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 group <?= $cls ?>">
                            <span class="w-5 h-5 shrink-0 <?= $iconCls ?>"><?= $it['icon'] ?></span>
                            <span class="text-sm truncate"><?= e($it['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Filter Status Pegawai Cepat -->
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Status Kepegawaian
            </h3>
            <ul class="space-y-1">
                <?php
                $stMeta = [
                    'Training' => ['dot' => 'bg-amber-400',   'cnt' => (int)($summary['by_status']['Training']['pegawai'] ?? 0)],
                    'Kontrak'  => ['dot' => 'bg-sky-400',     'cnt' => (int)($summary['by_status']['Kontrak']['pegawai'] ?? 0)],
                    'Tetap'    => ['dot' => 'bg-emerald-400', 'cnt' => (int)($summary['by_status']['Tetap']['pegawai'] ?? 0)],
                ];
                foreach ($stMeta as $stName => $sm):
                    $isStAct = (($filters['status'] ?? '') === $stName);
                ?>
                    <li>
                        <a href="<?= url('kelola-quran-pegawai?tab=laporan&status=' . urlencode($stName)) ?>"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition-all text-sm <?= $isStAct ? 'bg-primary-600/30 text-white font-semibold border border-primary-500/40' : 'text-primary-200 hover:bg-primary-800/60 hover:text-white border border-transparent' ?>">
                            <span class="flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full <?= $sm['dot'] ?>"></span>
                                <span>Pegawai <?= e($stName) ?></span>
                            </span>
                            <span class="text-[11px] font-bold text-primary-300"><?= $sm['cnt'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Akses Cepat -->
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Akses Cepat
            </h3>
            <ul class="space-y-1">
                <li>
                    <a href="<?= url('mobile/hafalan-quran') ?>" target="_blank"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
                        <span class="truncate">Input via Portal Mobile</span>
                    </a>
                </li>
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
