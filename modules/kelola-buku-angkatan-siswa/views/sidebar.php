<?php
/**
 * Sidebar Khusus Modul Kelola Buku Angkatan Siswa (Group Kesiswaan) - Portal BIP
 */
$sbLogo = '';
if (defined('SYS_APP_FAVICON') && !empty(SYS_APP_FAVICON)) {
    $sbLogo = url(ltrim(SYS_APP_FAVICON, '/'));
} elseif (defined('SYS_APP_LOGO') && !empty(SYS_APP_LOGO)) {
    $sbLogo = url(ltrim(SYS_APP_LOGO, '/'));
}

$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$isDetailView = (strpos($currentUri, '/kelola-buku-angkatan-siswa/detail/') !== false) && !empty($siswa['id']);
$activeTabBa = $tab ?? ($_GET['tab'] ?? 'biodata');
$activeUnitBa = strtoupper(trim((string)($filters['unit'] ?? ($_GET['unit'] ?? ''))));
$activeSid = $isDetailView ? (int)$siswa['id'] : 0;
$activeNama = $isDetailView ? trim((string)($siswa['nama_lengkap'] ?: ($siswa['nama'] ?? 'Siswa'))) : '';
?>
<aside id="sidebar"
       class="fixed top-0 left-0 z-50 w-[280px] h-screen transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 bg-primary-900 border-r border-primary-800 flex flex-col"
       aria-label="Sidebar Buku Angkatan Siswa">

    <div class="h-16 flex items-center px-6 border-b border-primary-800/50 bg-primary-950/30 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <?php if ($sbLogo): ?>
                <div class="w-9 h-9 rounded-2xl bg-white p-1 flex items-center justify-center shadow-md shadow-black/20 shrink-0">
                    <img src="<?= $sbLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                </div>
            <?php else: ?>
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-br from-primary-400 to-indigo-600 flex items-center justify-center shadow-lg text-white font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <h1 class="text-white font-bold text-base tracking-tight leading-tight truncate">Buku Angkatan</h1>
                <p class="text-primary-300 text-xs truncate">Arsip Induk &amp; Nilai Siswa</p>
            </div>
        </div>

        <button onclick="toggleSidebar()" class="lg:hidden ml-auto p-1.5 rounded-full text-primary-400 hover:text-white hover:bg-primary-800 transition-colors" aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Context Card -->
    <div class="px-4 pt-4 pb-2 shrink-0">
        <div class="bg-primary-950/40 rounded-xl p-3 border border-primary-800/60">
            <?php if ($isDetailView): ?>
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-300 mb-1">Sedang Membuka Buku</div>
                <div class="text-white font-bold text-xs truncate"><?= e($activeNama) ?></div>
                <div class="text-[11px] text-primary-300 mt-1 truncate">
                    Unit <?= e($unit ?? '') ?> • Kelas <?= e($siswa['kelas'] ?: '-') ?>
                </div>
            <?php else: ?>
                <div class="text-[10px] font-bold uppercase tracking-wider text-primary-300 mb-1">Arsip Buku Angkatan</div>
                <div class="text-white font-bold text-sm"><?= number_format((int)($result['total'] ?? 0)) ?> Peserta Didik</div>
                <div class="text-[11px] text-primary-300 mt-0.5">Biodata 2 Lembar • Riwayat • Nilai</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar py-4 px-4 space-y-6">
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Navigasi Modul
            </h3>
            <ul class="space-y-1">
                <li>
                    <a href="<?= url('kelola-buku-angkatan-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all text-sm <?= (!$isDetailView && $activeUnitBa === '') ? 'bg-primary-600/30 text-white font-semibold shadow-sm border border-primary-500/40' : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent' ?>">
                        <svg class="w-5 h-5 shrink-0 <?= (!$isDetailView && $activeUnitBa === '') ? 'text-white' : 'text-primary-400' ?>" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span class="truncate">Daftar Buku Angkatan</span>
                    </a>
                </li>
            </ul>
        </div>

        <?php if ($isDetailView): ?>
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Isi Buku Siswa Ini
            </h3>
            <ul class="space-y-1">
                <?php
                $detailMenus = [
                    'biodata'    => ['label' => 'Biodata (2 Lembar + Foto)', 'perms' => ['buku_angkatan.biodata.view', 'buku_angkatan.biodata.update'], 'icon' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z"/></svg>'],
                    'pendidikan' => ['label' => 'Riwayat Kelas & Wali', 'perms' => ['buku_angkatan.pendidikan.view', 'buku_angkatan.pendidikan.update'], 'icon' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>'],
                    'nilai'      => ['label' => 'Rekap Nilai Mapel', 'perms' => ['buku_angkatan.nilai.view', 'buku_angkatan.nilai.export'], 'icon' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>'],
                    'prestasi'   => ['label' => 'Prestasi Siswa', 'perms' => ['buku_angkatan.nilai.view', 'buku_angkatan.biodata.view'], 'icon' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M18.75 4.236c.982.143 1.954.317 2.916.52A6.003 6.003 0 0 1 16.27 9.728M18.75 4.236V4.5c0 2.108-.966 3.99-2.48 5.228m0 0a6.003 6.003 0 0 1-5.54 0"/></svg>'],
                ];
                foreach ($detailMenus as $dk => $dm):
                    if (!empty($dm['perms']) && !RBAC::hasAnyPermission($dm['perms'])) {
                        continue;
                    }
                    $act = ($activeTabBa === $dk);
                    $dCls = $act
                        ? 'bg-primary-600/30 text-white font-semibold border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                ?>
                    <li>
                        <a href="<?= url("kelola-buku-angkatan-siswa/detail/{$activeSid}?tab={$dk}") ?>"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 group text-sm <?= $dCls ?>">
                            <span class="w-5 h-5 shrink-0 <?= $act ? 'text-white' : 'text-primary-400 group-hover:text-primary-300' ?>"><?= $dm['icon'] ?></span>
                            <span class="truncate"><?= e($dm['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li class="pt-1">
                    <a href="<?= url("kelola-buku-angkatan-siswa/cetak/{$activeSid}") ?>" target="_blank"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600/50 text-emerald-100 border border-emerald-500/40 font-semibold transition-all duration-200 text-sm">
                        <svg class="w-5 h-5 shrink-0 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.076-.672-2.144-1.28-3.093l-.408-.637c-.368-.574-.532-.83-.532-1.127 0-.482.352-.892.83-.974.776-.133 1.57-.213 2.378-.238m10.584 6.069c.24-1.076.672-2.144 1.28-3.093l.408-.637c.368-.574.532-.83.532-1.127 0-.482-.352-.892-.83-.974a24.28 24.28 0 0 0-2.378-.238M6.75 6.75h10.5a2.25 2.25 0 0 1 2.25 2.25v9.75a2.25 2.25 0 0 1-2.25 2.25H6.75a2.25 2.25 0 0 1-2.25-2.25V9a2.25 2.25 0 0 1 2.25-2.25Zm0 0V4.5a2.25 2.25 0 0 1 2.25-2.25h6a2.25 2.25 0 0 1 2.25 2.25v2.25"/></svg>
                        <span class="truncate">Cetak 4 Lembar Resmi</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Filter Satuan Pendidikan -->
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Satuan Pendidikan
            </h3>
            <ul class="space-y-1">
                <?php
                $units = [
                    'PAUD' => 'Angkatan PAUD / TK',
                    'SD'   => 'Angkatan SD',
                    'SMP'  => 'Angkatan SMP',
                    'SMA'  => 'Angkatan SMA',
                ];
                foreach ($units as $uCode => $uLabel):
                    if (class_exists('Auth') && !Auth::canAccessJenjang($uCode)) continue;
                    $isUAct = (!$isDetailView && $activeUnitBa === $uCode);
                    $uCls = $isUAct
                        ? 'bg-primary-600/30 text-white font-semibold border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                ?>
                    <li>
                        <a href="<?= url('kelola-buku-angkatan-siswa?unit=' . $uCode) ?>"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all text-sm <?= $uCls ?>">
                            <span class="w-2 h-2 rounded-full <?= $isUAct ? 'bg-emerald-400' : 'bg-primary-500' ?>"></span>
                            <span class="truncate"><?= e($uLabel) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Modul Kesiswaan Terkait -->
        <div>
            <h3 class="px-3 mb-2 text-[11px] font-bold text-primary-400 uppercase tracking-wider">
                Kesiswaan Terkait
            </h3>
            <ul class="space-y-1">
                <li>
                    <a href="<?= url('kelola-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342"/></svg>
                        <span class="truncate">Kelola Siswa</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('kelola-pelanggaran-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                        <span class="truncate">Pelanggaran Siswa</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('kelola-keterlambatan-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent transition-all duration-200 group text-sm">
                        <svg class="w-5 h-5 text-primary-400 group-hover:text-primary-300 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        <span class="truncate">Keterlambatan Siswa</span>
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
