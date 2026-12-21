<?php
/**
 * Sidebar Khusus Modul Kelola Pelanggaran Siswa (Group Kesiswaan) - Portal BIP
 */
$currentTab = $filters['tab'] ?? ($_GET['tab'] ?? 'riwayat');
$currentKat = $filters['kategori'] ?? ($_GET['kategori'] ?? '');
$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$todayCntSb     = (int)($summary['hari_ini'] ?? 0);
$totalKasusSb   = (int)($summary['total_kasus'] ?? 0);
$mobileCntSb    = (int)($summary['dari_mobile'] ?? 0);
$panggilanCntSb = (int)($summary['panggilan_ortu'] ?? 0);
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Pelanggaran Siswa">

    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-amber-500 to-rose-500 flex items-center justify-center shadow-lg text-white font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Pelanggaran Siswa</h1>
                <p class="text-primary-300 text-xs truncate">Kesiswaan &amp; Portal Guru</p>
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
                    Sync Portal Guru
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-200 border border-amber-400/30">
                    Hari Ini: <?= number_format($todayCntSb) ?>
                </span>
            </div>
            <div class="text-white font-bold text-xs tracking-wide truncate">
                <?= number_format($totalKasusSb) ?> Catatan Pelanggaran
            </div>
            <div class="flex items-center justify-between text-[11px] text-primary-300 mt-1.5 pt-1.5 border-t border-primary-800/40">
                <span>Portal Guru: <strong class="text-sky-300"><?= number_format($mobileCntSb) ?></strong></span>
                <span>Panggilan: <strong class="text-rose-300"><?= number_format($panggilanCntSb) ?></strong></span>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Menu Pelanggaran
            </h3>
            <ul class="space-y-1">
                <?php
                $menuItems = [
                    [
                        'key'   => 'riwayat',
                        'label' => 'Riwayat Pelanggaran',
                        'perms' => ['pelanggaran_siswa.riwayat.view', 'pelanggaran_siswa.riwayat.create', 'pelanggaran_siswa.riwayat.update', 'pelanggaran_siswa.riwayat.approve'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>',
                        'badge' => $todayCntSb > 0 ? $todayCntSb : null,
                    ],
                    [
                        'key'   => 'rekap',
                        'label' => 'Rekap & Poin Siswa',
                        'perms' => ['pelanggaran_siswa.rekap.view', 'pelanggaran_siswa.rekap.export'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.388c0-.535-.474-1.036-1.073-1.036H8.573c-.599 0-1.073.501-1.073 1.036v3.388m9 0h-9M12 11.25V3m0 8.25 3-3m-3 3-3-3" /></svg>',
                        'badge' => null,
                    ],
                    [
                        'key'   => 'statistik',
                        'label' => 'Statistik & Sebaran',
                        'perms' => ['pelanggaran_siswa.dashboard'],
                        'icon'  => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>',
                        'badge' => null,
                    ],
                ];

                foreach ($menuItems as $it):
                    if (!empty($it['perms']) && !RBAC::hasAnyPermission($it['perms'])) {
                        continue;
                    }
                    $isActive = ($currentTab === $it['key'] && $currentKat === '');
                    $cls = $isActive
                        ? 'bg-primary-600/30 text-white font-semibold shadow-sm border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                    $iconCls = $isActive ? 'text-white' : 'text-primary-400 group-hover:text-primary-300';
                ?>
                    <li>
                        <a href="<?= url('kelola-pelanggaran-siswa?tab=' . $it['key']) ?>"
                           class="flex items-center justify-between px-3 py-2.5 rounded-xl transition-all duration-200 group <?= $cls ?>">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-5 h-5 shrink-0 <?= $iconCls ?>"><?= $it['icon'] ?></span>
                                <span class="text-sm truncate"><?= e($it['label']) ?></span>
                            </div>
                            <?php if (!empty($it['badge'])): ?>
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white shadow-sm shrink-0">
                                    <?= (int)$it['badge'] ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Filter Kategori Cepat -->
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Kategori Pelanggaran
            </h3>
            <ul class="space-y-1">
                <?php
                $katItems = [
                    'Ringan' => ['dot' => 'bg-amber-400',  'count' => (int)($summary['total_ringan'] ?? 0)],
                    'Sedang' => ['dot' => 'bg-orange-400', 'count' => (int)($summary['total_sedang'] ?? 0)],
                    'Berat'  => ['dot' => 'bg-rose-400',   'count' => (int)($summary['total_berat'] ?? 0)],
                ];
                foreach ($katItems as $kName => $kMeta):
                    $isAct = ($currentKat === $kName);
                    $kCls = $isAct
                        ? 'bg-primary-600/30 text-white font-semibold border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                ?>
                    <li>
                        <a href="<?= url('kelola-pelanggaran-siswa?tab=riwayat&kategori=' . urlencode($kName)) ?>"
                           class="flex items-center justify-between px-3 py-2 rounded-xl transition-all text-sm <?= $kCls ?>">
                            <span class="flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full <?= $kMeta['dot'] ?>"></span>
                                <span>Kategori <?= e($kName) ?></span>
                            </span>
                            <span class="text-[11px] font-bold text-primary-300"><?= $kMeta['count'] ?></span>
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
                    <a href="<?= url('mobile/pelanggaran-siswa') ?>" target="_blank"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
                        <span class="truncate">Catat via Portal Guru</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('kelola-keterlambatan-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        <span class="truncate">Keterlambatan Siswa</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('kelola-buku-angkatan-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                        <span class="truncate">Buku Angkatan Siswa</span>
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
