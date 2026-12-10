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
                    📚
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
                    'biodata'    => ['label' => 'Biodata (2 Lembar + Foto)', 'emoji' => '📄'],
                    'pendidikan' => ['label' => 'Riwayat Kelas & Wali', 'emoji' => '🏫'],
                    'nilai'      => ['label' => 'Rekap Nilai Mapel', 'emoji' => '📊'],
                    'prestasi'   => ['label' => 'Prestasi Siswa', 'emoji' => '🏆'],
                ];
                foreach ($detailMenus as $dk => $dm):
                    $act = ($activeTabBa === $dk);
                    $dCls = $act
                        ? 'bg-primary-600/30 text-white font-semibold border border-primary-500/40'
                        : 'text-primary-200 font-medium hover:bg-primary-800/60 hover:text-white border border-transparent';
                ?>
                    <li>
                        <a href="<?= url("kelola-buku-angkatan-siswa/detail/{$activeSid}?tab={$dk}") ?>"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all text-sm <?= $dCls ?>">
                            <span><?= $dm['emoji'] ?></span>
                            <span class="truncate"><?= e($dm['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li class="pt-1">
                    <a href="<?= url("kelola-buku-angkatan-siswa/cetak/{$activeSid}") ?>" target="_blank"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600/50 text-emerald-100 border border-emerald-500/40 font-semibold transition-all text-sm">
                        <span>🖨️</span>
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
                       class="flex items-center gap-3 px-3 py-2 rounded-xl text-primary-200 hover:bg-primary-800/60 hover:text-white transition-all text-sm">
                        <span>🎓</span>
                        <span class="truncate">Kelola Siswa</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('kelola-pelanggaran-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl text-primary-200 hover:bg-primary-800/60 hover:text-white transition-all text-sm">
                        <span>⚠️</span>
                        <span class="truncate">Pelanggaran Siswa</span>
                    </a>
                </li>
                <li>
                    <a href="<?= url('kelola-keterlambatan-siswa') ?>"
                       class="flex items-center gap-3 px-3 py-2 rounded-xl text-primary-200 hover:bg-primary-800/60 hover:text-white transition-all text-sm">
                        <span>⏳</span>
                        <span class="truncate">Keterlambatan Siswa</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="p-4 border-t border-primary-800/50 bg-primary-950/20 shrink-0">
        <a href="<?= url('dashboard') ?>"
           class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-primary-200 hover:bg-primary-800/60 hover:text-white transition-colors text-sm font-medium">
            <svg class="w-4 h-4 shrink-0 text-primary-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
            </svg>
            <span>Kembali ke Portal Utama</span>
        </a>
    </div>
</aside>
