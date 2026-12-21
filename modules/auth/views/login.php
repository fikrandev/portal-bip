<?php /** Login Form View */ ?>

<form action="<?= url('login') ?>" method="POST" id="login-form" autocomplete="on">
    <?= CSRF::field() ?>
    
    <!-- Username -->
    <div class="mb-4">
        <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                </svg>
            </span>
            <input type="text" 
                   id="username" 
                   name="username" 
                   value="<?= old('username') ?>"
                   placeholder="Username"
                   required
                   autofocus
                   class="w-full pl-12 pr-4 py-3 bg-white border border-slate-300 rounded-[10px] text-slate-900 placeholder:text-slate-400 outline-none focus:outline-none focus:ring-0 hover:border-primary-500 focus:border-primary-500 transition-colors text-sm font-medium"
                   aria-label="Username atau email">
        </div>
    </div>

    <!-- Password -->
    <div class="mb-6">
        <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                </svg>
            </span>
            <input type="password" 
                   id="password" 
                   name="password" 
                   placeholder="Password"
                   required
                   class="w-full pl-12 pr-4 py-3 bg-white border border-slate-300 rounded-[10px] text-slate-900 placeholder:text-slate-400 outline-none focus:outline-none focus:ring-0 hover:border-primary-500 focus:border-primary-500 transition-colors text-sm font-medium"
                   aria-label="Password">
            <!-- Toggle Password Visibility -->
            <button type="button" 
                    onclick="togglePassword()" 
                    id="btn-toggle-password"
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors focus:outline-none"
                    aria-label="Tampilkan password">
                <svg id="icon-eye" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                </svg>
                <svg id="icon-eye-off" class="w-5 h-5 hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Submit Button -->
    <button type="submit" 
            id="btn-login"
            class="w-full px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-bold rounded-[10px] shadow-lg shadow-primary-600/30 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transform active:scale-[0.98] transition-all duration-200 text-sm tracking-wide">
        Masuk
    </button>
</form>

<?php
$apkPathWeb = BASE_PATH . '/public/downloads/portal-bip.apk';
if (is_file($apkPathWeb)):
    $apkSizeMbWeb = number_format(filesize($apkPathWeb) / (1024 * 1024), 1);
?>
<div class="mt-4 pt-4 border-t border-slate-200 text-center">
    <a href="<?= url('download/portal-bip.apk') ?>"
       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-[10px] bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors">
        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
        </svg>
        <span>Unduh Aplikasi Android (.APK) &bull; <?= $apkSizeMbWeb ?> MB</span>
    </a>
</div>
<?php endif; ?>

<script>
function togglePassword() {
    var input = document.getElementById('password');
    var iconEye = document.getElementById('icon-eye');
    var iconEyeOff = document.getElementById('icon-eye-off');
    
    if (input.type === 'password') {
        input.type = 'text';
        iconEye.classList.add('hidden');
        iconEyeOff.classList.remove('hidden');
    } else {
        input.type = 'password';
        iconEye.classList.remove('hidden');
        iconEyeOff.classList.add('hidden');
    }
}

// Keepalive heartbeat setiap 3 menit agar sesi & CSRF token tidak kedaluwarsa saat presentasi lama
setInterval(function() {
    fetch('<?= url("login?ping=1") ?>')
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data && data.csrf) {
                var csrfInputs = document.querySelectorAll('input[name="_csrf_token"], input[name="csrf_token"]');
                csrfInputs.forEach(function(inp) {
                    inp.value = data.csrf;
                });
            }
        })
        .catch(function() {});
}, 180000);
</script>
