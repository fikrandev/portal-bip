<?php
/**
 * Pengajuan Perbaikan Absen - Portal Guru Mobile (PWA)
 * Mengirim permohonan koreksi presensi ke Dashboard Admin/Pimpinan;
 * setelah disetujui, presensi otomatis diperbarui & notifikasi masuk ke Portal Guru.
 *
 * @var array  $teacher
 * @var array  $records
 * @var string $defaultTanggal
 * @var array|null $defaultLog
 */
$defaultTanggal = $defaultTanggal ?? date('Y-m-d');
$records = $records ?? [];

$cntPending = 0;
$cntApproved = 0;
$cntRejected = 0;
foreach ($records as $rec) {
    if (($rec['status'] ?? '') === 'approved') $cntApproved++;
    elseif (($rec['status'] ?? '') === 'rejected') $cntRejected++;
    else $cntPending++;
}
?>

<!-- Header Sticky -->
<div class="px-5 pt-4 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile/absen') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="font-bold text-slate-800 text-base leading-tight">Perbaikan Absen</h2>
            <p class="text-[10px] text-slate-400 font-medium">Pengajuan Koreksi Kehadiran</p>
        </div>
    </div>
    <a href="<?= url('mobile/rekap-absen') ?>" class="w-9 h-9 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center press-bounce" title="Rekap Presensi">
        <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
    </a>
</div>

<div class="p-4 space-y-4 pb-24">

    <!-- Ringkasan Status Pengajuan -->
    <div class="grid grid-cols-3 gap-2.5">
        <div class="bg-amber-50 border border-amber-200/80 rounded-2xl p-3 text-center">
            <div class="text-lg font-black text-amber-700 leading-none"><?= $cntPending ?></div>
            <div class="text-[10px] font-bold text-amber-800 mt-1">Menunggu</div>
        </div>
        <div class="bg-emerald-50 border border-emerald-200/80 rounded-2xl p-3 text-center">
            <div class="text-lg font-black text-emerald-700 leading-none"><?= $cntApproved ?></div>
            <div class="text-[10px] font-bold text-emerald-800 mt-1">Disetujui</div>
        </div>
        <div class="bg-rose-50 border border-rose-200/80 rounded-2xl p-3 text-center">
            <div class="text-lg font-black text-rose-700 leading-none"><?= $cntRejected ?></div>
            <div class="text-[10px] font-bold text-rose-800 mt-1">Ditolak</div>
        </div>
    </div>

    <!-- Form Pengajuan Perbaikan Absen -->
    <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3.5">
        <div class="flex items-start gap-2.5">
            <div class="w-9 h-9 rounded-2xl bg-primary-50 text-primary-700 flex items-center justify-center shrink-0 text-base">
                🛠️
            </div>
            <div>
                <h3 class="font-extrabold text-slate-800 text-sm leading-tight">Ajukan Perbaikan Absen</h3>
                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">
                    Permohonan langsung masuk sebagai notifikasi di Dashboard. Begitu disetujui, data presensi Anda terupdate otomatis &amp; notifikasi masuk ke sini.
                </p>
            </div>
        </div>

        <form id="form-perbaikan-absen" class="space-y-3.5" enctype="multipart/form-data">
            <!-- Tanggal Absen -->
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Absen yang Diperbaiki *</label>
                <input type="date" name="tanggal" id="pa_tanggal" value="<?= e($defaultTanggal) ?>" max="<?= date('Y-m-d') ?>" required
                       onchange="checkExistingLogByDate(this.value)"
                       class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-primary-500">
                <!-- Info Log Absen Tercatat pada Tanggal Tersebut -->
                <div id="pa_existing_log_box" class="mt-2 px-3 py-2 rounded-2xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-600">
                    <?php if (!empty($defaultLog)): ?>
                        Tercatat saat ini: <strong><?= e($defaultLog['status'] ?? '-') ?></strong>
                        &bull; Masuk: <strong><?= !empty($defaultLog['jam_masuk']) ? e(substr((string)$defaultLog['jam_masuk'], 0, 5)) : '-' ?></strong>
                        &bull; Pulang: <strong><?= !empty($defaultLog['jam_pulang']) ? e(substr((string)$defaultLog['jam_pulang'], 0, 5)) : '-' ?></strong>
                    <?php else: ?>
                        Tercatat saat ini: <strong class="text-rose-600">Belum ada data absensi</strong> pada tanggal ini.
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pilih Jenis Perbaikan -->
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1.5">Jenis Perbaikan *</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_perbaikan" value="absen_masuk" onchange="togglePerbaikanFields()" class="peer hidden">
                        <div class="p-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-center text-[11px] font-bold text-slate-700 peer-checked:bg-primary-600 peer-checked:text-white peer-checked:border-primary-600 transition-all">
                            🌅 Lupa Absen Masuk
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_perbaikan" value="absen_pulang" checked onchange="togglePerbaikanFields()" class="peer hidden">
                        <div class="p-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-center text-[11px] font-bold text-slate-700 peer-checked:bg-primary-600 peer-checked:text-white peer-checked:border-primary-600 transition-all">
                            🏠 Lupa Absen Pulang
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_perbaikan" value="masuk_dan_pulang" onchange="togglePerbaikanFields()" class="peer hidden">
                        <div class="p-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-center text-[11px] font-bold text-slate-700 peer-checked:bg-primary-600 peer-checked:text-white peer-checked:border-primary-600 transition-all">
                            ⏱️ Masuk &amp; Pulang
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_perbaikan" value="ubah_status" onchange="togglePerbaikanFields()" class="peer hidden">
                        <div class="p-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-center text-[11px] font-bold text-slate-700 peer-checked:bg-primary-600 peer-checked:text-white peer-checked:border-primary-600 transition-all">
                            📋 Ubah Status
                        </div>
                    </label>
                </div>
            </div>

            <!-- Jam Masuk / Jam Pulang / Status Usulan -->
            <div class="grid grid-cols-2 gap-2.5" id="pa_time_wrap">
                <div id="pa_masuk_wrap" class="hidden">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Masuk Usulan</label>
                    <input type="time" name="jam_masuk_usulan" id="pa_jam_masuk" value="07:15"
                           class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-primary-500">
                </div>
                <div id="pa_pulang_wrap">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Jam Pulang Usulan</label>
                    <input type="time" name="jam_pulang_usulan" id="pa_jam_pulang" value="15:00"
                           class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-primary-500">
                </div>
            </div>

            <div id="pa_status_wrap" class="hidden">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Kehadiran Usulan</label>
                <select name="status_usulan" id="pa_status_usulan"
                        class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-primary-500">
                    <option value="Hadir">Hadir (Tepat Waktu)</option>
                    <option value="Dinas Luar">Dinas Luar / Tugas Sekolah</option>
                    <option value="Terlambat">Terlambat</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                </select>
            </div>

            <!-- Alasan Perbaikan -->
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Alasan / Keterangan Perbaikan *</label>
                <textarea name="alasan" id="pa_alasan" rows="3" required
                          placeholder="Contoh: Lupa tap absen pulang setelah rapat wali kelas / kendala sinyal GPS saat datang..."
                          class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs text-slate-800 outline-none focus:bg-white focus:border-primary-500"></textarea>
            </div>

            <!-- Upload Bukti Pendukung (Opsional) -->
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Foto Bukti Pendukung (Opsional)</label>
                <input type="file" name="bukti_file" id="pa_bukti_file" accept=".jpg,.jpeg,.png,.webp,.pdf"
                       class="w-full text-[11px] text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-slate-100 file:text-slate-700">
                <p class="text-[10px] text-slate-400 mt-1">JPG, PNG, WEBP, atau PDF (maks. 5 MB).</p>
            </div>

            <button type="submit" id="btn-submit-perbaikan"
                    class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-primary-600 to-indigo-600 hover:from-primary-700 hover:to-indigo-700 text-white text-xs font-extrabold shadow-lg shadow-primary-600/25 flex items-center justify-center gap-2 press-bounce cursor-pointer">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span>Kirim Pengajuan Perbaikan Absen</span>
            </button>
        </form>
    </div>

    <!-- Riwayat Pengajuan Perbaikan Absen Saya -->
    <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-slate-800 text-xs">Riwayat Pengajuan Saya</h3>
            <span class="text-[10px] font-bold text-slate-400"><?= count($records) ?> Pengajuan</span>
        </div>

        <?php if (empty($records)): ?>
            <div class="py-8 text-center text-slate-400 text-xs">
                Belum ada pengajuan perbaikan absen.
            </div>
        <?php else: ?>
            <div class="space-y-2.5">
                <?php foreach ($records as $r):
                    $st = (string)($r['status'] ?? 'pending');
                    $badgeCls = match ($st) {
                        'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                        default    => 'bg-amber-50 text-amber-800 border-amber-200',
                    };
                    $stText = match ($st) {
                        'approved' => '✓ Disetujui',
                        'rejected' => '✕ Ditolak',
                        default    => '⏳ Menunggu Approval',
                    };
                ?>
                    <div class="p-3.5 rounded-2xl border border-slate-100 bg-slate-50/80 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold text-slate-900"><?= e($r['tanggal_indo']) ?></div>
                                <div class="text-[10.5px] font-bold text-primary-700"><?= e($r['jenis_label']) ?></div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border shrink-0 <?= $badgeCls ?>">
                                <?= $stText ?>
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-[10.5px] text-slate-600">
                            <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 font-semibold">
                                Status: <strong><?= e($r['status_usulan']) ?></strong>
                            </span>
                            <?php if (!empty($r['jam_masuk_usulan'])): ?>
                                <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 font-mono font-bold">
                                    Masuk: <?= e(substr((string)$r['jam_masuk_usulan'], 0, 5)) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($r['jam_pulang_usulan'])): ?>
                                <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 font-mono font-bold">
                                    Pulang: <?= e(substr((string)$r['jam_pulang_usulan'], 0, 5)) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <p class="text-[11px] text-slate-600 leading-relaxed"><?= e($r['alasan']) ?></p>

                        <?php if ($st !== 'pending'): ?>
                            <div class="pt-1.5 border-t border-slate-200/70 text-[10.5px] <?= $st === 'approved' ? 'text-emerald-700' : 'text-rose-700' ?>">
                                <?= $st === 'approved' ? 'Disetujui' : 'Ditolak' ?> oleh <strong><?= e($r['reviewed_by_name'] ?: 'Admin') ?></strong>
                                <?php if (!empty($r['reviewed_at'])): ?>
                                    &bull; <?= date('d/m/Y H:i', strtotime((string)$r['reviewed_at'])) ?>
                                <?php endif; ?>
                                <?php if (!empty($r['catatan_admin'])): ?>
                                    <div class="mt-0.5 italic">Catatan: <?= e($r['catatan_admin']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function togglePerbaikanFields() {
    var checked = document.querySelector('input[name="jenis_perbaikan"]:checked');
    var jenis = checked ? checked.value : 'absen_pulang';
    var masukWrap = document.getElementById('pa_masuk_wrap');
    var pulangWrap = document.getElementById('pa_pulang_wrap');
    var statusWrap = document.getElementById('pa_status_wrap');
    var timeWrap = document.getElementById('pa_time_wrap');

    if (jenis === 'absen_masuk') {
        timeWrap?.classList.remove('hidden');
        masukWrap?.classList.remove('hidden');
        pulangWrap?.classList.add('hidden');
        statusWrap?.classList.add('hidden');
    } else if (jenis === 'absen_pulang') {
        timeWrap?.classList.remove('hidden');
        masukWrap?.classList.add('hidden');
        pulangWrap?.classList.remove('hidden');
        statusWrap?.classList.add('hidden');
    } else if (jenis === 'masuk_dan_pulang') {
        timeWrap?.classList.remove('hidden');
        masukWrap?.classList.remove('hidden');
        pulangWrap?.classList.remove('hidden');
        statusWrap?.classList.add('hidden');
    } else {
        timeWrap?.classList.add('hidden');
        masukWrap?.classList.add('hidden');
        pulangWrap?.classList.add('hidden');
        statusWrap?.classList.remove('hidden');
    }
}

async function checkExistingLogByDate(tgl) {
    var box = document.getElementById('pa_existing_log_box');
    if (!box || !tgl) return;
    box.textContent = 'Memeriksa data presensi tanggal ' + tgl + '...';
    try {
        var res = await fetch('<?= url('mobile/api/absen/by-date') ?>?tanggal=' + encodeURIComponent(tgl), { cache: 'no-store' });
        var json = await res.json();
        if (json.success && json.log) {
            var jm = json.log.jam_masuk ? String(json.log.jam_masuk).slice(0, 5) : '-';
            var jp = json.log.jam_pulang ? String(json.log.jam_pulang).slice(0, 5) : '-';
            box.innerHTML = 'Tercatat saat ini: <strong>' + (json.log.status || '-') + '</strong> &bull; Masuk: <strong>' + jm + '</strong> &bull; Pulang: <strong>' + jp + '</strong>';
        } else {
            box.innerHTML = 'Tercatat saat ini: <strong class="text-rose-600">Belum ada data absensi</strong> pada tanggal ini.';
        }
    } catch (e) {
        box.textContent = 'Gagal memuat data absensi tanggal tersebut.';
    }
}

document.getElementById('form-perbaikan-absen')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    var btn = document.getElementById('btn-submit-perbaikan');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>Mengirim pengajuan...</span>';
    }
    try {
        var fd = new FormData(this);
        var res = await fetch('<?= url('mobile/perbaikan-absen/submit') ?>', {
            method: 'POST',
            body: fd
        });
        var json = await res.json();
        if (!json.success) {
            if (window.showToast) window.showToast(json.message || 'Gagal mengirim pengajuan.', 'error');
            else alert(json.message || 'Gagal mengirim pengajuan.');
            return;
        }
        if (window.showToast) window.showToast(json.message || 'Pengajuan perbaikan absen terkirim!', 'success');
        else alert(json.message || 'Pengajuan perbaikan absen terkirim!');
        setTimeout(function () { window.location.reload(); }, 650);
    } catch (err) {
        if (window.showToast) window.showToast('Kesalahan jaringan: ' + err.message, 'error');
        else alert('Kesalahan jaringan: ' + err.message);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i data-lucide="send" class="w-4 h-4"></i><span>Kirim Pengajuan Perbaikan Absen</span>';
            if (window.lucide) window.lucide.createIcons();
        }
    }
});

togglePerbaikanFields();
</script>
