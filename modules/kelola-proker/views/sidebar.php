<?php
/**
 * Sidebar Khusus Modul Proker Support System (Group: Administrasi) - Portal BIP
 */
$currentTab = $tab ?? ($_GET['tab'] ?? 'dashboard');
$sbScope = $scope ?? (class_exists('ProkerModel') ? ProkerModel::resolveViewerScope() : []);
$sbStats = $stats ?? ['total_program' => 0, 'terlaksana' => 0, 'on_progress' => 0, 'tidak_terlaksana' => 0, 'pct_terlaksana' => 0];
$sbTahun = $tahun ?? (int)date('Y');
$sbBulan = $bulan ?? (int)date('n');
$sbMode  = $modeMatrix ?? 'tanggal';

$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$roleMode = $sbScope['role_mode'] ?? 'staff';
$subCount = count($sbScope['subordinate_ids'] ?? []);
if ($roleMode === 'admin') {
    $roleBadgeText = !empty($sbScope['unit_restricted']) ? ('Admin • ' . implode(', ', $sbScope['allowed_units'])) : 'Admin Support System';
    $roleBadgeCls  = 'bg-indigo-500/25 text-indigo-200 border border-indigo-400/30';
} elseif ($roleMode === 'atasan') {
    $roleBadgeText = "Atasan Langsung ({$subCount} Staff)";
    $roleBadgeCls  = 'bg-emerald-500/25 text-emerald-200 border border-emerald-400/30';
} else {
    $roleBadgeText = 'Staff Support System';
    $roleBadgeCls  = 'bg-sky-500/25 text-sky-200 border border-sky-400/30';
}

if (!function_exists('renderProkerSidebarLink')) {
    function renderProkerSidebarLink(string $label, string $href, bool $isActive, string $iconSvg, ?string $badge = null, string $badgeCls = 'bg-emerald-500 text-white'): void
    {
        $activeClass = $isActive
            ? 'bg-primary-600/35 text-white font-semibold shadow-sm border border-primary-500/40'
            : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
        $iconClass = $isActive ? 'text-white' : 'text-primary-400 group-hover:text-primary-200';
        echo '<li><a href="' . $href . '" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl transition-all duration-200 group ' . $activeClass . '">'
            . '<div class="flex items-center gap-3 min-w-0">'
            . '<div class="w-5 h-5 [&>svg]:w-5 [&>svg]:h-5 ' . $iconClass . ' shrink-0">' . $iconSvg . '</div>'
            . '<span class="text-sm truncate">' . e($label) . '</span>'
            . '</div>';
        if ($badge !== null && $badge !== '') {
            echo '<span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full ' . $badgeCls . ' shrink-0">' . e($badge) . '</span>';
        }
        echo '</a></li>';
    }
}
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Proker Support System">

    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center text-white font-black shadow-md shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/></svg>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Proker Support</h1>
                <p class="text-primary-300 text-xs truncate">Program &amp; Matrix Kerja</p>
            </div>
        </div>
        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Ringkasan Akses & Capaian Proker -->
    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/45 rounded-xl p-3 border border-primary-800/60 space-y-2">
            <div class="flex items-center justify-between gap-2 text-[11px]">
                <span class="text-primary-300 font-semibold">Peran</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold truncate max-w-[165px] <?= $roleBadgeCls ?>">
                    <?= e($roleBadgeText) ?>
                </span>
            </div>
            <div class="grid grid-cols-3 gap-1.5 pt-1 text-center">
                <div class="rounded-lg bg-emerald-500/15 border border-emerald-500/30 py-1.5 px-1">
                    <div class="text-xs font-extrabold text-emerald-300"><?= (int)($sbStats['terlaksana'] ?? 0) ?></div>
                    <div class="text-[9px] text-emerald-200/80 font-semibold">✓ Hijau</div>
                </div>
                <div class="rounded-lg bg-amber-500/15 border border-amber-500/30 py-1.5 px-1">
                    <div class="text-xs font-extrabold text-amber-300"><?= (int)($sbStats['on_progress'] ?? 0) ?></div>
                    <div class="text-[9px] text-amber-200/80 font-semibold">◔ Progress</div>
                </div>
                <div class="rounded-lg bg-rose-500/15 border border-rose-500/30 py-1.5 px-1">
                    <div class="text-xs font-extrabold text-rose-300"><?= (int)($sbStats['tidak_terlaksana'] ?? 0) ?></div>
                    <div class="text-[9px] text-rose-200/80 font-semibold">✕ Merah</div>
                </div>
            </div>
            <?php $sbPct = (float)($sbStats['pct_terlaksana'] ?? 0); ?>
            <div class="pt-1 space-y-1">
                <div class="flex items-center justify-between text-[10px]">
                    <span class="text-primary-300 font-semibold truncate"><?= e($sbStats['periode_label'] ?? ('Tahun ' . $sbTahun)) ?></span>
                    <span class="font-black text-emerald-300"><?= number_format($sbPct, ($sbPct == floor($sbPct) ? 0 : 1)) ?>%</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-primary-900 overflow-hidden">
                    <div class="h-full bg-emerald-400 rounded-full" style="width: <?= min(100, $sbPct) ?>%"></div>
                </div>
            </div>
            <div class="text-[10px] text-primary-400 leading-relaxed">
                Khusus Support System — input Staff otomatis tampil di Atasan Langsung.
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-5">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">Proker Support System</h3>
            <ul class="space-y-1">
                <?php
                $isSupportSelf = ($roleMode === 'staff' || $roleMode === 'atasan');
                if ($isSupportSelf || RBAC::hasPermission('proker.dashboard')) {
                    renderProkerSidebarLink(
                        'Dashboard Proker',
                        url("kelola-proker?tab=dashboard&tahun={$sbTahun}&bulan={$sbBulan}"),
                        $currentTab === 'dashboard',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>'
                    );
                }
                if ($isSupportSelf || RBAC::hasAnyPermission(['proker.matrix.view', 'proker.matrix.update', 'proker.matrix.export'])) {
                    renderProkerSidebarLink(
                        'Matrix Per Tanggal',
                        url("kelola-proker?tab=matrix&mode_matrix=tanggal&tahun={$sbTahun}&bulan={$sbBulan}"),
                        $currentTab === 'matrix' && $sbMode === 'tanggal',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>',
                        '1-31',
                        'bg-emerald-500/80 text-white'
                    );
                    renderProkerSidebarLink(
                        'Matrix Per Bulan',
                        url("kelola-proker?tab=matrix&mode_matrix=bulan&tahun={$sbTahun}&bulan={$sbBulan}"),
                        $currentTab === 'matrix' && $sbMode === 'bulan',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25" /></svg>',
                        'Jan-Des',
                        'bg-sky-500/80 text-white'
                    );
                }
                if ($isSupportSelf || RBAC::hasAnyPermission(['proker.program.view', 'proker.program.create', 'proker.program.update', 'proker.program.approve'])) {
                    renderProkerSidebarLink(
                        'Daftar Program Kerja',
                        url("kelola-proker?tab=program&tahun={$sbTahun}&bulan={$sbBulan}"),
                        $currentTab === 'program',
                        '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" /></svg>',
                        (int)($sbStats['total_program'] ?? 0) > 0 ? (string)(int)$sbStats['total_program'] : null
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
