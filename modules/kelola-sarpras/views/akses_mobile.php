<?php
/**
 * Halaman Kelola Akses Sarpras Mobile (Checklist Akun)
 * Portal BIP - Modul Kelola Sarpras
 */
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <a href="<?= url('kelola-sarpras') ?>" class="text-xs font-bold text-primary-600 hover:underline inline-flex items-center gap-1">
                &larr; Dashboard Sarpras
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight mt-1 flex items-center gap-2.5">
                <svg class="w-6 h-6 text-primary-600" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                </svg>
                <span>Akses Sarpras Mobile</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Centang akun yang diizinkan melihat dan membuka menu <strong>Buka Sarpras Mobile</strong> pada halaman Akun/Profil Portal Mobile.
            </p>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
            <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
            <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <!-- KPI Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Akun Aktif</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-1"><?= (int)($totalUsers ?? 0) ?></p>
            <p class="text-[11px] text-slate-400 mt-0.5">Seluruh pengguna Portal BIP aktif</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200/80 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Memiliki Akses Sarpras Mobile</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1" id="kpi-total-access"><?= (int)($totalWithAccess ?? 0) ?></p>
            <p class="text-[11px] text-emerald-600/80 mt-0.5">Termasuk <?= (int)($superAdminCount ?? 0) ?> Super Admin (otomatis)</p>
        </div>
        <div class="bg-white rounded-2xl border border-sky-200/80 p-4 shadow-xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-sky-600">Akun Dicentang Manual</p>
            <p class="text-2xl font-extrabold text-sky-700 mt-1" id="kpi-manual-checked"><?= (int)($checkedManualCount ?? 0) ?></p>
            <p class="text-[11px] text-sky-600/80 mt-0.5">Menu tampil di Portal Mobile hanya jika dicentang</p>
        </div>
    </div>

    <!-- Form Checklist Akun -->
    <form action="<?= url('kelola-sarpras/akses-mobile/save') ?>" method="POST" id="form-akses-sarpras-mobile" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <?= CSRF::field() ?>

        <!-- Toolbar Filter & Aksi -->
        <div class="p-5 border-b border-slate-100 bg-slate-50/60 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <!-- Search -->
                    <div class="relative flex-1 min-w-[220px] max-w-md">
                        <input type="text" id="filter-search-user" placeholder="Cari nama, username, jabatan, unit, peran..."
                               class="w-full pl-9 pr-3.5 py-2.5 text-xs font-medium text-slate-800 bg-white border border-slate-200 rounded-xl outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </div>

                    <!-- Filter Unit -->
                    <select id="filter-unit-user" class="px-3 py-2.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl outline-none focus:border-primary-500">
                        <option value="">Semua Unit</option>
                        <?php foreach (($unitList ?? []) as $uName): ?>
                            <option value="<?= htmlspecialchars(strtolower($uName)) ?>"><?= htmlspecialchars($uName) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Filter Status -->
                    <select id="filter-status-user" class="px-3 py-2.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl outline-none focus:border-primary-500">
                        <option value="">Semua Status</option>
                        <option value="aktif">Memiliki Akses (Dicentang)</option>
                        <option value="nonaktif">Tidak Tampil (Belum Dicentang)</option>
                    </select>
                </div>

                <!-- Tombol Simpan -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="toggleVisibleUsers(true)"
                            class="px-3 py-2 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition-colors cursor-pointer">
                        Centang Semua
                    </button>
                    <button type="button" onclick="toggleVisibleUsers(false)"
                            class="px-3 py-2 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition-colors cursor-pointer">
                        Hapus Centang
                    </button>
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-sm transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        <span>Simpan Akses Mobile</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Akun -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-4 text-center w-16">Akses</th>
                        <th class="py-3.5 px-4">Nama &amp; Akun</th>
                        <th class="py-3.5 px-4">Unit Tugas &amp; Jabatan</th>
                        <th class="py-3.5 px-4">Peran (Role)</th>
                        <th class="py-3.5 px-4 text-center w-40">Status di Portal Mobile</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs" id="sarpras-users-tbody">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">Belum ada data akun pengguna aktif.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php
                                $uid = (int)$u['id'];
                                $isSa = !empty($u['is_super_admin']);
                                $isChecked = !empty($u['is_checked']);
                                $hasAccess = !empty($u['has_access']);
                                $searchHaystack = strtolower(
                                    ($u['display_name'] ?? '') . ' ' .
                                    ($u['username'] ?? '') . ' ' .
                                    ($u['email'] ?? '') . ' ' .
                                    ($u['unit_tugas'] ?? '') . ' ' .
                                    ($u['jabatan'] ?? '') . ' ' .
                                    ($u['role_names'] ?? '')
                                );
                                $unitKey = strtolower(trim((string)($u['unit_tugas'] ?? '')));
                            ?>
                            <tr class="sarpras-user-row hover:bg-slate-50/80 transition-colors cursor-pointer"
                                data-search="<?= htmlspecialchars($searchHaystack, ENT_QUOTES, 'UTF-8') ?>"
                                data-unit="<?= htmlspecialchars($unitKey, ENT_QUOTES, 'UTF-8') ?>"
                                data-status="<?= $hasAccess ? 'aktif' : 'nonaktif' ?>"
                                data-is-sa="<?= $isSa ? '1' : '0' ?>">
                                <td class="py-3 px-4 text-center">
                                    <?php if ($isSa): ?>
                                        <input type="checkbox" checked disabled
                                               title="Super Admin otomatis memiliki akses Sarpras Mobile"
                                               class="w-4 h-4 rounded border-emerald-400 text-emerald-600 opacity-75 cursor-not-allowed">
                                    <?php else: ?>
                                        <input type="checkbox"
                                               name="user_ids[]"
                                               value="<?= $uid ?>"
                                               <?= $isChecked ? 'checked' : '' ?>
                                               class="sarpras-user-cb w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars($u['display_name'] ?: $u['username']) ?></div>
                                    <div class="text-[11px] text-slate-400 font-mono">@<?= htmlspecialchars($u['username']) ?><?= !empty($u['email']) ? ' &bull; ' . htmlspecialchars($u['email']) : '' ?></div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-700"><?= htmlspecialchars($u['jabatan'] ?: '-') ?></div>
                                    <div class="text-[11px] text-slate-400"><?= htmlspecialchars($u['unit_tugas'] ?: '-') ?></div>
                                </td>
                                <td class="py-3 px-4">
                                    <?php if ($isSa): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            <?= htmlspecialchars($u['role_names'] ?: 'Super Admin') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                            <?= htmlspecialchars($u['role_names'] ?: 'Pengguna') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-center status-badge-cell">
                                    <?php if ($isSa): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ✓ Aktif (Super Admin)
                                        </span>
                                    <?php elseif ($isChecked): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ✓ Tampil &amp; Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">
                                            Tidak Tampil
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Footer Sticky Submit -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="text-xs text-slate-500">
                Menampilkan <strong id="visible-count-label"><?= count($users ?? []) ?></strong> akun. Perubahan berlaku langsung pada menu <strong>Buka Sarpras Mobile</strong> setelah tombol simpan diklik.
            </p>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs font-bold text-white bg-primary-600 hover:bg-primary-700 rounded-xl shadow-sm transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <span>Simpan Akses Mobile</span>
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    const searchInput = document.getElementById('filter-search-user');
    const unitSelect = document.getElementById('filter-unit-user');
    const statusSelect = document.getElementById('filter-status-user');
    const rows = Array.from(document.querySelectorAll('.sarpras-user-row'));
    const superAdminCount = <?= (int)($superAdminCount ?? 0) ?>;

    function updateRowBadge(row, checked) {
        if (row.dataset.isSa === '1') return;
        row.dataset.status = checked ? 'aktif' : 'nonaktif';
        const cell = row.querySelector('.status-badge-cell');
        if (!cell) return;
        if (checked) {
            cell.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Tampil &amp; Aktif</span>';
        } else {
            cell.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Tidak Tampil</span>';
        }
    }

    function updateCounters() {
        let manual = 0;
        document.querySelectorAll('.sarpras-user-cb').forEach(cb => {
            if (cb.checked) manual++;
        });
        const kpiManual = document.getElementById('kpi-manual-checked');
        const kpiTotal = document.getElementById('kpi-total-access');
        if (kpiManual) kpiManual.textContent = manual;
        if (kpiTotal) kpiTotal.textContent = superAdminCount + manual;
    }

    function applyFilter() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const u = (unitSelect?.value || '').trim().toLowerCase();
        const st = (statusSelect?.value || '').trim().toLowerCase();
        let visible = 0;

        rows.forEach(row => {
            const matchQ = !q || (row.dataset.search || '').includes(q);
            const matchU = !u || (row.dataset.unit || '') === u;
            const matchSt = !st || (row.dataset.status || '') === st;
            const show = matchQ && matchU && matchSt;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        const lbl = document.getElementById('visible-count-label');
        if (lbl) lbl.textContent = visible;
    }

    rows.forEach(row => {
        const cb = row.querySelector('.sarpras-user-cb');
        if (!cb) return;
        cb.addEventListener('change', () => {
            updateRowBadge(row, cb.checked);
            updateCounters();
        });
        row.addEventListener('click', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.closest('a,button,label')) return;
            cb.checked = !cb.checked;
            updateRowBadge(row, cb.checked);
            updateCounters();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilter);
    if (unitSelect) unitSelect.addEventListener('change', applyFilter);
    if (statusSelect) statusSelect.addEventListener('change', applyFilter);

    window.toggleVisibleUsers = function(checked) {
        rows.forEach(row => {
            if (row.style.display === 'none' || row.dataset.isSa === '1') return;
            const cb = row.querySelector('.sarpras-user-cb');
            if (cb) {
                cb.checked = checked;
                updateRowBadge(row, checked);
            }
        });
        updateCounters();
    };
})();
</script>
