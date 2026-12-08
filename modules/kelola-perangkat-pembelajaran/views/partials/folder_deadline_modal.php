<?php
/**
 * Shared Partial: Modal Pengaturan & Pembukaan Kembali Batas Waktu Folder (RPP & CP/ATP)
 * Hanya ditampilkan untuk user dengan hak akses RBAC:
 * - perangkat.cpatp.deadline (untuk folder CP & ATP)
 * - perangkat.rpp.deadline   (untuk folder RPP / Modul Ajar)
 */
?>
<div id="modalFolderDeadline" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden animate-fade-in">
        <!-- Header -->
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-indigo-500/30 text-indigo-200 border border-indigo-400/30">
                        RBAC Jadwal Folder
                    </span>
                </div>
                <h3 class="text-base font-bold mt-1">⏰ Atur / Buka Batas Waktu Folder</h3>
                <p id="fdmFolderTitle" class="text-xs text-slate-300 truncate max-w-md"></p>
            </div>
            <button type="button" onclick="closeFolderDeadlineModal()" class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-colors" aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <div class="p-6 space-y-5">
            <!-- Aksi Cepat (1 Klik) -->
            <div class="space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">⚡ Aksi Cepat (Buka / Perpanjang / Tutup)</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <button type="button" onclick="submitQuickDeadline('reopen_3d')" class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition-colors text-center">
                        🔓 Buka +3 Hari
                    </button>
                    <button type="button" onclick="submitQuickDeadline('reopen_7d')" class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition-colors text-center">
                        🔓 Buka +7 Hari
                    </button>
                    <button type="button" onclick="submitQuickDeadline('force_open')" class="px-3 py-2 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-xs font-bold transition-colors text-center">
                        ⚡ Buka Paksa
                    </button>
                    <button type="button" onclick="submitQuickDeadline('close_now')" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-colors text-center">
                        🔒 Tutup Sekarang
                    </button>
                    <button type="button" onclick="submitQuickDeadline('clear_deadline')" class="sm:col-span-2 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-bold transition-colors text-center">
                        ♻️ Hapus Batas (Buka Tanpa Batas)
                    </button>
                </div>
            </div>

            <!-- Form Pengaturan Tanggal Custom -->
            <form id="fdmForm" method="POST" action="" class="space-y-4 pt-4 border-t border-slate-100">
                <?= CSRF::field() ?>
                <input type="hidden" name="quick_action" id="fdmQuickAction" value="custom">
                <input type="hidden" name="redirect_to" id="fdmRedirectTo" value="">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal &amp; Jam Buka</label>
                        <input type="datetime-local" name="tanggal_buka" id="fdmTanggalBuka" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <p class="text-[10px] text-slate-400 mt-1">Kosongkan = langsung terbuka</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Batas Waktu (Tanggal Tutup)</label>
                        <input type="datetime-local" name="tanggal_tutup" id="fdmTanggalTutup" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:ring-2 focus:ring-rose-500 focus:outline-none">
                        <p class="text-[10px] text-slate-400 mt-1">Kosongkan = tanpa batas akhir</p>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 p-3 rounded-2xl bg-teal-50/70 border border-teal-200 cursor-pointer">
                    <input type="checkbox" name="buka_paksa" id="fdmBukaPaksa" value="1" class="mt-0.5 rounded border-teal-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-xs text-teal-900 leading-snug">
                        <strong>Aktifkan Buka Paksa (Override)</strong><br>
                        <span class="text-[11px] text-teal-700">Membuka kembali folder sementara bagi guru tanpa menghapus histori tanggal batas di atas.</span>
                    </span>
                </label>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeFolderDeadlineModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                        Batal
                    </button>
                    <button type="submit" onclick="document.getElementById('fdmQuickAction').value='custom';" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md shadow-indigo-500/20 transition-colors">
                        💾 Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openFolderDeadlineModal(cfg) {
    const modal = document.getElementById('modalFolderDeadline');
    if (!modal) return;
    const baseUrl = <?= json_encode(rtrim(url('kelola-perangkat-pembelajaran'), '/')) ?>;
    const mod = cfg.moduleType === 'rpp' ? 'rpp' : 'cpatp';
    document.getElementById('fdmForm').action = baseUrl + '/' + mod + '/group/' + cfg.id + '/deadline';
    document.getElementById('fdmFolderTitle').textContent = cfg.judul || 'Folder Dokumen';
    document.getElementById('fdmTanggalBuka').value = cfg.tanggalBuka || '';
    document.getElementById('fdmTanggalTutup').value = cfg.tanggalTutup || '';
    document.getElementById('fdmBukaPaksa').checked = !!cfg.bukaPaksa;
    document.getElementById('fdmQuickAction').value = 'custom';
    document.getElementById('fdmRedirectTo').value = cfg.redirectTo || (window.location.pathname + window.location.search);

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeFolderDeadlineModal() {
    const modal = document.getElementById('modalFolderDeadline');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function submitQuickDeadline(action) {
    const labels = {
        reopen_3d: 'Buka kembali folder dan perpanjang batas waktu +3 hari ke depan?',
        reopen_7d: 'Buka kembali folder dan perpanjang batas waktu +7 hari ke depan?',
        force_open: 'Aktifkan Buka Paksa (Override) agar guru dapat mengumpulkan sekarang?',
        close_now: 'Tutup folder ini sekarang? Guru tidak akan bisa membuat/mengubah dokumen sampai dibuka kembali.',
        clear_deadline: 'Hapus seluruh batas tanggal sehingga folder terbuka tanpa batas?'
    };
    if (!confirm(labels[action] || 'Terapkan perubahan batas waktu?')) {
        return;
    }
    document.getElementById('fdmQuickAction').value = action;
    document.getElementById('fdmForm').submit();
}

document.getElementById('modalFolderDeadline')?.addEventListener('click', function(e) {
    if (e.target === this) closeFolderDeadlineModal();
});
</script>
