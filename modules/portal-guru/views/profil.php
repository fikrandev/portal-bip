<?php
/**
 * Profil Guru & PWA Management Screen
 * Compact size with Android Bottom Sheet confirmations and install dialogs.
 */
?>

<!-- Header -->
<div class="px-5 pt-4 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h2 class="font-bold text-slate-800 text-base">Profil & Pengaturan</h2>
    </div>
    <span id="network-status-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 border border-primary-200">
        <span class="w-2 h-2 rounded-full bg-primary-500 animate-pulse"></span> Online
    </span>
</div>

<div class="p-4 space-y-4">

    <!-- 1. Teacher Profile Card -->
    <div class="bg-white rounded-3xl p-5 shadow-sm border border-slate-100 text-center relative overflow-hidden space-y-3">
        <div class="relative w-20 h-20 mx-auto">
            <?php 
                $profileAvatar = !empty($profile['avatar']) ? $profile['avatar'] : Auth::avatar(); 
                $profileInitials = '';
                if (!empty($profile['name'])) {
                    $pParts = preg_split('/\s+/', trim($profile['name']));
                    $profileInitials = strtoupper(substr($pParts[0] ?? '', 0, 1) . substr($pParts[1] ?? '', 0, 1));
                }
                if (empty($profileInitials)) $profileInitials = 'G';
            ?>
            <?php if (!empty($profileAvatar)): ?>
                <img src="<?= e($profileAvatar) ?>" alt="<?= e($profile['name']) ?>" loading="lazy" class="w-20 h-20 rounded-full object-cover border-4 border-white shadow-md mx-auto">
            <?php else: ?>
                <div class="w-20 h-20 rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-white font-black text-2xl flex items-center justify-center border-4 border-white shadow-md mx-auto tracking-wider">
                    <?= e($profileInitials) ?>
                </div>
            <?php endif; ?>
            <span class="absolute bottom-1 right-1 w-5 h-5 bg-primary-500 border-2 border-white rounded-full flex items-center justify-center text-white text-[10px]">✓</span>
        </div>

        <div>
            <h3 class="font-black text-slate-900 text-lg leading-tight"><?= e($profile['name']) ?></h3>
            <p class="text-xs text-primary-600 font-bold mt-0.5"><?= e($profile['role']) ?></p>
            <p class="text-[11px] text-slate-400 font-mono mt-0.5">NIP: <?= e($profile['nip']) ?></p>
        </div>

        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-xs text-left">
            <div class="bg-slate-50 p-2.5 rounded-2xl">
                <p class="text-[10px] text-slate-400"><?= !empty($profile['is_support']) ? 'Status Penugasan' : 'Beban Mengajar' ?></p>
                <p class="font-bold text-slate-800"><?= e($profile['teachingHours']) ?></p>
            </div>
            <div class="bg-slate-50 p-2.5 rounded-2xl">
                <p class="text-[10px] text-slate-400">Tahun Akademik</p>
                <p class="font-bold text-slate-800"><?= e($profile['academicYear']) ?></p>
            </div>
        </div>

        <?php $profilNoRek = trim((string)($profile['no_rekening'] ?? '')); ?>
        <a href="<?= url('mobile/data-pribadi') ?>" class="flex items-center justify-between gap-2 p-2.5 rounded-2xl text-left border transition-all press-bounce <?= $profilNoRek !== '' ? 'bg-teal-50/80 border-teal-200 text-teal-900' : 'bg-amber-50 border-amber-300 text-amber-900' ?>">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wide <?= $profilNoRek !== '' ? 'text-teal-700' : 'text-amber-700' ?>">🏦 Rekening BSI (Bank Syariah Indonesia)</p>
                <p class="text-xs font-extrabold font-mono truncate mt-0.5">
                    <?= $profilNoRek !== '' ? e($profilNoRek) : 'Belum diisi — Tap untuk lengkapi' ?>
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-xl text-[10px] font-extrabold shrink-0 <?= $profilNoRek !== '' ? 'bg-teal-600 text-white' : 'bg-amber-500 text-white' ?>">
                <?= $profilNoRek !== '' ? 'Ubah' : 'Isi Sekarang' ?>
            </span>
        </a>
    </div>

    <!-- 1B. Push Notification Toggle -->
    <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                    <i data-lucide="bell-ring" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <h4 class="font-extrabold text-sm text-slate-900 leading-tight">Push Notification</h4>
                    <p id="push-status-text" class="text-[11px] text-slate-500 mt-0.5 leading-snug">
                        Memeriksa...
                    </p>
                </div>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" id="toggle-push-notif" class="sr-only peer" onchange="handlePushToggleChange(this)">
                <div class="w-12 h-7 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-5 after:content-[''] after:absolute after:top-[3px] after:left-[3px] after:bg-white after:rounded-full after:h-[22px] after:w-[22px] after:shadow-sm after:transition-all peer-checked:bg-emerald-500"></div>
            </label>
        </div>
    </div>

    <!-- 2. PWA Installation & Device Controls -->
    <div class="bg-gradient-to-br from-primary-700 via-indigo-700 to-primary-800 rounded-3xl p-5 text-white shadow-xl shadow-primary-600/20 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <?php 
                    $iconVer = defined('SYS_APP_FAVICON') ? md5(SYS_APP_FAVICON . (defined('SYS_APP_LOGO') ? SYS_APP_LOGO : '')) : time();
                    $pwaInstallerIcon = url('pwa-icon.png?size=192&v=' . $iconVer);
                ?>
                <img src="<?= $pwaInstallerIcon ?>" alt="App Icon" loading="lazy" class="w-12 h-12 rounded-2xl shadow-md border-2 border-white/30 shrink-0 bg-white/90 p-1 object-contain">
                <div>
                    <h4 class="font-bold text-sm leading-tight">Aplikasi PWA & WebAPK</h4>
                    <p class="text-xs text-primary-100 mt-0.5">Paket Resmi Portal Guru BIP</p>
                </div>
            </div>
            <span class="px-2 py-0.5 bg-primary-400 text-slate-900 text-[10px] font-black rounded-lg">v1.2.0</span>
        </div>

        <!-- Real-time Diagnostics Grid -->
        <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="bg-white/10 backdrop-blur-sm rounded-2xl p-2.5 border border-white/10">
                <p class="text-[10px] text-primary-200">Mode Eksekusi</p>
                <p id="diag-app-mode" class="font-bold text-white text-[11px] mt-0.5 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary-300 animate-pulse"></span> Mendeteksi...
                </p>
            </div>
            <div class="bg-white/10 backdrop-blur-sm rounded-2xl p-2.5 border border-white/10">
                <p class="text-[10px] text-primary-200">Penyimpanan Offline</p>
                <p id="diag-cache-size" class="font-bold text-white text-[11px] mt-0.5 flex items-center gap-1">
                    <span>💾</span> ±3.8 MB
                </p>
            </div>
        </div>

        <p class="text-xs text-primary-100/90 leading-relaxed">
            Pasang aplikasi ini ke perangkat untuk pengalaman layar penuh bebas hambatan, akses instan tanpa browser, dan kemampuan presensi GPS offline.
        </p>

        <!-- PWA Action Buttons -->
        <div class="space-y-2 pt-1">
            <?php
                $apkPathProfil = BASE_PATH . '/public/downloads/portal-bip.apk';
                if (is_file($apkPathProfil)):
                    $apkSizeMbProfil = number_format(filesize($apkPathProfil) / (1024 * 1024), 1);
            ?>
            <a id="btn-profil-download-apk" href="<?= url('download/portal-bip.apk') ?>" class="w-full py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs rounded-2xl shadow-lg flex items-center justify-center gap-2 press-bounce">
                <i data-lucide="smartphone" class="w-4 h-4"></i>
                Unduh Aplikasi Android (.APK) &bull; <?= $apkSizeMbProfil ?> MB
            </a>
            <?php else: ?>
            <button id="btn-profil-download-apk" type="button" onclick="if(window.AndroidUI&&AndroidUI.toast){AndroidUI.toast('File APK belum diunggah ke server (public/downloads/portal-bip.apk).','info');}else{alert('File APK belum diunggah ke server.');}" class="w-full py-3 bg-emerald-500/85 hover:bg-emerald-500 text-white font-bold text-xs rounded-2xl shadow-lg flex items-center justify-center gap-2 press-bounce">
                <i data-lucide="smartphone" class="w-4 h-4"></i>
                <span>Unduh Aplikasi Android (.APK)</span>
                <span class="px-1.5 py-0.5 rounded-md bg-white/20 text-[9px] font-black uppercase">Segera</span>
            </button>
            <?php endif; ?>

            <button type="button" onclick="window.triggerPWAInstall()" class="w-full py-3 bg-white hover:bg-primary-50 text-primary-700 font-bold text-xs rounded-2xl shadow-lg flex items-center justify-center gap-2 press-bounce">
                <i data-lucide="download" class="w-4 h-4"></i>
                Pasang Aplikasi Portal BIP ke Smartphone
            </button>

            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="window.showAndroidInstallModal()" class="py-2.5 bg-white/15 hover:bg-white/25 text-white font-semibold text-xs rounded-2xl border border-white/20 flex items-center justify-center gap-1.5 press-bounce">
                    <span>🤖</span> Panduan Android
                </button>
                <button type="button" onclick="window.showIOSInstallModal()" class="py-2.5 bg-white/15 hover:bg-white/25 text-white font-semibold text-xs rounded-2xl border border-white/20 flex items-center justify-center gap-1.5 press-bounce">
                    <span>🍎</span> Panduan iPhone
                </button>
            </div>
        </div>
    </div>

    <!-- 3. Account & Portal Navigation List -->
    <div class="bg-white rounded-3xl p-2 shadow-sm border border-slate-100 divide-y divide-slate-100">
        
        <a href="<?= url('mobile/data-pribadi') ?>" class="flex items-center justify-between p-3.5 hover:bg-teal-50/60 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <i data-lucide="user-pen" class="w-4 h-4"></i>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h4 class="font-bold text-xs text-slate-800">Input / Ubah Data Pribadi &amp; Rekening BSI</h4>
                        <?php if (empty($profilNoRek)): ?>
                            <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[9px] font-black">Lengkapi</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-[10px] text-slate-400">Perbarui identitas, alamat, kontak darurat &amp; no. rekening BSI</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </a>

        <a href="<?= url('mobile/rekap-absen') ?>" class="flex items-center justify-between p-3.5 hover:bg-slate-50 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="calendar-check" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Rekap Presensi & Keterlambatan</h4>
                    <p class="text-[10px] text-slate-400">Rincian jam hadir, telat & alpa periode</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </a>

        <a href="<?= url('mobile/rekap-bpi') ?>" class="flex items-center justify-between p-3.5 hover:bg-teal-50/60 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Rekap Kehadiran BPI (Kelompok UPA)</h4>
                    <p class="text-[10px] text-slate-400">Persentase kehadiran, info kelompok UPA &amp; riwayat BPI</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </a>

        <a href="<?= url('mobile/rekap-tilawah') ?>" class="flex items-center justify-between p-3.5 hover:bg-emerald-50/60 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="book-open" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Rekap Tilawah &amp; Ibadah Bulanan</h4>
                    <p class="text-[10px] text-slate-400">Persentase tilawah, kalender harian &amp; capaian ibadah</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </a>

        <?php if (!empty($profile['is_support']) || !empty($isSupport)): ?>
        <a href="<?= url('mobile/jurnal?tab=riwayat') ?>" class="flex items-center justify-between p-3.5 hover:bg-slate-50 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="book-check" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Riwayat Jurnal Kerja Staff</h4>
                    <p class="text-[10px] text-slate-400">Log aktivitas & rincian tugas harian staff</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </a>
        <?php else: ?>
        <a href="<?= url('mobile/rekap-jurnal') ?>" class="flex items-center justify-between p-3.5 hover:bg-slate-50 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="book-check" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Rekap Jurnal PIC & Ketuntasan KBM</h4>
                    <p class="text-[10px] text-slate-400">Monitoring sesi KBM & jadwal belum diisi</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </a>
        <?php endif; ?>

        <button type="button" onclick="clearOfflineCache()" class="w-full flex items-center justify-between p-3.5 hover:bg-slate-50 rounded-2xl transition-all press-bounce text-left">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Sinkronisasi & Hapus Cache</h4>
                    <p class="text-[10px] text-slate-400">Perbarui asset & reload cache offline PWA</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
        </button>

        <?php if (!empty($canAccessSarprasMobile)): ?>
        <a href="<?= url('mobile-sarpras') ?>" target="_blank" rel="noopener" class="flex items-center justify-between p-3.5 hover:bg-slate-50 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="package" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Buka Sarpras Mobile</h4>
                    <p class="text-[10px] text-slate-400">Aplikasi inventaris aset, QR scan & perbaikan</p>
                </div>
            </div>
            <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i>
        </a>
        <?php endif; ?>

        <a href="<?= url('dashboard') ?>" class="flex items-center justify-between p-3.5 hover:bg-slate-50 rounded-2xl transition-all press-bounce">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs text-slate-800">Buka Portal Web BIP (Desktop)</h4>
                    <p class="text-[10px] text-slate-400">Akses dashboard admin dan kelola modul</p>
                </div>
            </div>
            <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i>
        </a>

        <button type="button" onclick="confirmLogout()" class="w-full flex items-center justify-between p-3.5 hover:bg-rose-50 text-rose-600 rounded-2xl transition-all press-bounce text-left">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </div>
                <div>
                    <h4 class="font-bold text-xs">Keluar dari Akun</h4>
                    <p class="text-[10px] text-rose-400">Akhiri sesi portal di perangkat ini</p>
                </div>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </button>

    </div>

    <div class="text-center py-2">
        <p class="text-[11px] text-slate-400">Portal BIP Guru Mobile PWA • Versi 1.0.0</p>
    </div>

</div>

<script>
    function confirmLogout() {
        AndroidUI.confirm({
            title: 'Keluar dari Akun?',
            subtitle: 'Konfirmasi keluar sesi',
            icon: '🚪',
            iconBg: 'bg-rose-100 text-rose-600',
            type: 'danger',
            message: 'Apakah Anda yakin ingin keluar dari akun Portal Guru pada perangkat ini?',
            confirmText: 'Ya, Keluar',
            cancelText: 'Batal',
            onConfirm: () => {
                AndroidUI.toast('Mengeluarkan akun...', 'info');
                try {
                    localStorage.removeItem('portal_guru_token');
                } catch(e) {}
                setTimeout(() => {
                    window.location.href = '<?= url("mobile/logout") ?>';
                }, 400);
            }
        });
    }

    function clearOfflineCache() {
        AndroidUI.confirm({
            title: 'Sinkronisasi Cache Offline?',
            subtitle: 'Pembersihan memori lokal',
            icon: '🔄',
            iconBg: 'bg-amber-100 text-amber-600',
            message: 'Tindakan ini akan mengunduh ulang aset terbaru dari server dan menyegarkan penyimpanan offline.',
            confirmText: 'Sinkronkan',
            cancelText: 'Batal',
            onConfirm: () => {
                AndroidUI.showCenterLoading('Menyinkronkan cache offline...');
                if ('caches' in window) {
                    caches.keys().then(names => {
                        names.forEach(name => caches.delete(name));
                    });
                }
                setTimeout(() => {
                    AndroidUI.hideCenterLoading();
                    AndroidUI.success({
                        title: 'Sinkronisasi Selesai!',
                        subtitle: 'Cache offline telah diperbarui',
                        message: 'Penyimpanan lokal berhasil disegarkan dengan aset aplikasi terbaru.',
                        buttonText: 'Muat Ulang',
                        onOk: () => window.location.reload()
                    });
                }, 800);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', async () => {
        // Load PWA Diagnostics
        const isStandalone = window.isInStandaloneMode();
        const modeElem = document.getElementById('diag-app-mode');
        if (modeElem) {
            if (isStandalone) {
                modeElem.innerHTML = '<span class="text-primary-300 font-bold">✓ Standalone App</span>';
            } else {
                modeElem.innerHTML = '<span class="text-primary-200">Web Browser</span>';
            }
        }

        if (window.checkPWADiagnostics) {
            const diag = await window.checkPWADiagnostics();
            const cacheElem = document.getElementById('diag-cache-size');
            if (cacheElem && diag.cacheSize) {
                cacheElem.innerHTML = `<span>💾</span> ${diag.cacheSize}`;
            }
        }

        initPushNotificationToggle();
        try {
            if (window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform()) {
                const apkBtn = document.getElementById('btn-profil-download-apk');
                if (apkBtn) apkBtn.classList.add('hidden');
            }
        } catch (e) {}
    });

    window._pushVapidPublicKey = null;

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function getMobileCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function isSameVapidKey(sub, vapidB64) {
        try {
            if (!sub || !vapidB64) return true;
            const appKey = sub.options && sub.options.applicationServerKey;
            if (!appKey) return true;
            const a = new Uint8Array(appKey);
            const b = urlBase64ToUint8Array(vapidB64);
            if (a.length !== b.length) return false;
            for (let i = 0; i < a.length; i++) {
                if (a[i] !== b[i]) return false;
            }
            return true;
        } catch (e) {
            return true;
        }
    }

    function waitForSwActive(reg) {
        return new Promise((resolve, reject) => {
            if (reg.active) {
                resolve(reg);
                return;
            }
            const worker = reg.installing || reg.waiting;
            if (!worker) {
                reject(new Error('Service Worker tidak aktif.'));
                return;
            }
            const timer = setTimeout(() => {
                if (reg.active) resolve(reg);
                else reject(new Error('Aktivasi Service Worker melebihi batas waktu.'));
            }, 8000);
            worker.addEventListener('statechange', () => {
                if (reg.active || worker.state === 'activated') {
                    clearTimeout(timer);
                    resolve(reg);
                } else if (worker.state === 'redundant') {
                    clearTimeout(timer);
                    reject(new Error('Service Worker gagal aktif (redundant).'));
                }
            });
        });
    }

    async function ensureMobileSwRegistration() {
        if (!('serviceWorker' in navigator)) {
            throw new Error('Browser perangkat ini belum mendukung Service Worker.');
        }
        const baseUrl = window.APP_BASE_URL || '';
        const swPath = baseUrl ? `${baseUrl}/sw.js?v=22` : '/sw.js?v=22';
        const scopePath = baseUrl ? `${baseUrl}/mobile/` : '/mobile/';

        const reg = await navigator.serviceWorker.register(swPath, { scope: scopePath, updateViaCache: 'none' });
        reg.update().catch(() => {});
        if (reg.waiting) {
            reg.waiting.postMessage({ action: 'SKIP_WAITING' });
        }
        return await waitForSwActive(reg);
    }

    function setPushUiState(isOn, statusMsg, isError) {
        const toggle = document.getElementById('toggle-push-notif');
        const statusEl = document.getElementById('push-status-text');

        if (toggle) toggle.checked = Boolean(isOn);
        if (statusEl) {
            statusEl.textContent = statusMsg;
            statusEl.className = 'text-[11px] mt-0.5 leading-snug ' + (isError ? 'text-rose-600 font-semibold' : (isOn ? 'text-emerald-600 font-semibold' : 'text-slate-500'));
        }
    }

    async function initPushNotificationToggle() {
        const toggle = document.getElementById('toggle-push-notif');

        // Mode APK Native (Capacitor Android/iOS) -> gunakan PushNotifications native (FCM) bukan Web PushManager
        if (window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform()) {
            const PushPlugins = window.Capacitor.Plugins && window.Capacitor.Plugins.PushNotifications;
            if (!PushPlugins) {
                setPushUiState(false, 'Nonaktif', false);
                return;
            }
            try {
                let ok = false;
                if (window.BipNotifCenter && typeof window.BipNotifCenter.initCapacitorNativePush === 'function') {
                    ok = await window.BipNotifCenter.initCapacitorNativePush(false);
                } else {
                    const perm = await PushPlugins.checkPermissions();
                    ok = Boolean(perm && perm.receive === 'granted');
                }
                setPushUiState(ok, ok ? 'Aktif' : 'Nonaktif', false);
            } catch (e) {
                setPushUiState(false, 'Nonaktif', false);
            }
            return;
        }

        try {
            const cfgRes = await fetch('<?= url("mobile/api/push/config") ?>', { credentials: 'same-origin', cache: 'no-store' });
            const cfg = await cfgRes.json();
            if (cfg && cfg.success) {
                window._pushVapidPublicKey = cfg.public_key || null;
            }
        } catch (e) {}

        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            if (toggle) toggle.disabled = true;
            setPushUiState(false, 'Tidak didukung', true);
            return;
        }

        if (Notification.permission === 'denied') {
            setPushUiState(false, 'Diblokir browser', true);
            return;
        }

        try {
            const reg = await ensureMobileSwRegistration();
            let sub = await reg.pushManager.getSubscription();

            if (sub && Notification.permission === 'granted') {
                if (window._pushVapidPublicKey && !isSameVapidKey(sub, window._pushVapidPublicKey)) {
                    try { await sub.unsubscribe(); } catch (e) {}
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(window._pushVapidPublicKey)
                    });
                }

                try {
                    await fetch('<?= url("mobile/api/push/subscribe") ?>', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': getMobileCsrfToken()
                        },
                        body: JSON.stringify(sub.toJSON())
                    });
                } catch (e) {}

                setPushUiState(true, 'Aktif', false);
            } else {
                setPushUiState(false, 'Nonaktif', false);
            }
        } catch (err) {
            setPushUiState(false, 'Nonaktif', false);
        }
    }

    async function handlePushToggleChange(toggleEl) {
        if (!toggleEl) return;
        const wantEnable = Boolean(toggleEl.checked);
        toggleEl.disabled = true;

        try {
            // Mode APK Native (Capacitor Android/iOS)
            if (window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform()) {
                if (wantEnable) {
                    setPushUiState(true, 'Mengaktifkan...', false);
                    let ok = false;
                    if (window.BipNotifCenter && typeof window.BipNotifCenter.initCapacitorNativePush === 'function') {
                        ok = await window.BipNotifCenter.initCapacitorNativePush(true);
                    }
                    if (!ok) {
                        const permState = (window.BipNotifCenter && typeof window.BipNotifCenter.getCapacitorPushPermission === 'function')
                            ? window.BipNotifCenter.getCapacitorPushPermission()
                            : 'denied';
                        throw new Error(
                            permState === 'denied'
                                ? 'Izin notifikasi diblokir HP. Buka Pengaturan HP → Aplikasi → Portal BIP → Notifikasi → Izinkan.'
                                : 'Izin notifikasi belum diberikan.'
                        );
                    }
                    setPushUiState(true, 'Aktif', false);
                    if (window.AndroidUI && AndroidUI.toast) {
                        AndroidUI.toast('Push Notification aktif!', 'success');
                    }
                } else {
                    setPushUiState(false, 'Menonaktifkan...', false);
                    if (window.BipNotifCenter && typeof window.BipNotifCenter.unregisterCapacitorNativePush === 'function') {
                        await window.BipNotifCenter.unregisterCapacitorNativePush();
                    }
                    setPushUiState(false, 'Nonaktif', false);
                    if (window.AndroidUI && AndroidUI.toast) {
                        AndroidUI.toast('Push Notification dinonaktifkan.', 'info');
                    }
                }
                return;
            }

            if (wantEnable) {
                setPushUiState(true, 'Mengaktifkan...', false);

                if (Notification.permission !== 'granted') {
                    const perm = await Notification.requestPermission();
                    if (perm !== 'granted') {
                        throw new Error('Izin notifikasi ditolak.');
                    }
                }

                if (!window._pushVapidPublicKey) {
                    const cfgRes = await fetch('<?= url("mobile/api/push/config") ?>', { credentials: 'same-origin', cache: 'no-store' });
                    const cfg = await cfgRes.json();
                    if (!cfg || !cfg.success || !cfg.public_key) {
                        throw new Error((cfg && cfg.message) ? cfg.message : 'Kunci VAPID server tidak tersedia.');
                    }
                    window._pushVapidPublicKey = cfg.public_key;
                }

                const reg = await ensureMobileSwRegistration();
                let sub = await reg.pushManager.getSubscription();
                if (sub && !isSameVapidKey(sub, window._pushVapidPublicKey)) {
                    try { await sub.unsubscribe(); } catch (e) {}
                    sub = null;
                }
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(window._pushVapidPublicKey)
                    });
                }

                const saveRes = await fetch('<?= url("mobile/api/push/subscribe") ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getMobileCsrfToken()
                    },
                    body: JSON.stringify(sub.toJSON())
                });
                const saveData = await saveRes.json();
                if (!saveRes.ok || !saveData || !saveData.success) {
                    throw new Error((saveData && saveData.message) ? saveData.message : 'Gagal mengaktifkan push.');
                }

                setPushUiState(true, 'Aktif', false);
                if (window.AndroidUI && AndroidUI.toast) {
                    AndroidUI.toast('Push Notification aktif!', 'success');
                }
            } else {
                setPushUiState(false, 'Menonaktifkan...', false);
                let endpoint = '';
                try {
                    const reg = await ensureMobileSwRegistration();
                    const sub = await reg.pushManager.getSubscription();
                    if (sub) {
                        endpoint = sub.endpoint || '';
                        await sub.unsubscribe();
                    }
                } catch (e) {}

                await fetch('<?= url("mobile/api/push/unsubscribe") ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getMobileCsrfToken()
                    },
                    body: JSON.stringify({ endpoint: endpoint })
                });

                setPushUiState(false, 'Nonaktif', false);
                if (window.AndroidUI && AndroidUI.toast) {
                    AndroidUI.toast('Push Notification dinonaktifkan.', 'info');
                }
            }
        } catch (err) {
            setPushUiState(!wantEnable, err.message || 'Gagal mengubah pengaturan.', true);
            if (window.AndroidUI && AndroidUI.toast) {
                AndroidUI.toast(err.message || 'Gagal mengubah Push Notification', 'error');
            }
        } finally {
            toggleEl.disabled = false;
        }
    }
</script>
