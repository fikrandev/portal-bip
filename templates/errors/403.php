<?php
$pageTitle = '403 - Akses Ditolak';
$errorMessage = $errorMessage ?? 'Anda tidak memiliki akses ke halaman atau fitur ini.';
$dashboardUrl = $dashboardUrl ?? url('dashboard');
$dashboardLabel = $dashboardLabel ?? 'Kembali ke Dashboard';
?>
<?php include TEMPLATES_PATH . '/partials/header.php'; ?>
<body class="font-sans bg-gradient-to-br from-slate-50 via-primary-50/40 to-rose-50/30 antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/60 p-8 sm:p-10 text-center">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-2xl bg-rose-50 border border-rose-100 mb-6 shadow-xs">
            <svg class="w-10 h-10 text-rose-500" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
            </svg>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200/80 text-xs font-bold tracking-wide uppercase mb-3">
            Akses Terbatas &bull; 403
        </span>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-2">
            Akses Ditolak
        </h1>

        <p class="text-sm sm:text-base text-slate-600 leading-relaxed mb-7">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white text-sm font-bold rounded-2xl transition-all shadow-lg shadow-primary-600/25 active:scale-[0.98]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
                </svg>
                <span><?= htmlspecialchars($dashboardLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <button type="button"
                    onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>'; }"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-2xl transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                </svg>
                <span>Halaman Sebelumnya</span>
            </button>
        </div>
    </div>
</body></html>
