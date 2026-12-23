<?php
/**
 * Mobile GrowOne — Approve Cuti Bawahan (Support System / Atasan Langsung & Hierarki)
 */
$myTurnList = $myTurn ?? [];
$recentList = $subordinateRecent ?? [];
$pendingCount = count($myTurnList);
$hlId = (int)($highlightId ?? 0);

$fmtTglCuti = static function (array $row): string {
    if (class_exists('CutiModel') && method_exists('CutiModel', 'formatTanggalCutiDisplay')) {
        return CutiModel::formatTanggalCutiDisplay($row, 'd/m/Y');
    }
    $m = !empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime((string)$row['tanggal_mulai'])) : '-';
    $s = !empty($row['tanggal_selesai']) ? date('d/m/Y', strtotime((string)$row['tanggal_selesai'])) : $m;
    return ($m === $s) ? $m : ($m . ' s.d. ' . $s);
};
?>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce shrink-0">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
            <h2 class="font-black text-slate-900 text-base leading-tight truncate">Approve Cuti Bawahan</h2>
            <p class="text-[10px] text-slate-400 font-medium truncate">Support System &amp; Hierarki Approval</p>
        </div>
    </div>

    <span id="mobile-approve-cuti-badge" data-count="<?= $pendingCount ?>"
          class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 <?= $pendingCount > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
        <?= $pendingCount ?> Menunggu
    </span>
</div>

<div class="p-4 space-y-4 pb-24">

    <!-- Banner Ringkas -->
    <div class="bg-gradient-to-r from-cyan-700 via-sky-700 to-indigo-700 rounded-3xl p-4 text-white shadow-md flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[10px] text-cyan-100 font-bold uppercase tracking-wider">Approval Mobile GrowOne</p>
            <h3 class="text-sm font-black mt-0.5 leading-snug">Persetujuan Cuti Langsung dari HP</h3>
            <p class="text-[11px] text-white/85 mt-0.5">Setujui atau tolak cuti bawahan Anda. Notifikasi otomatis diteruskan ke tahap berikutnya &amp; pemohon.</p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-white/15 flex items-center justify-center text-2xl shrink-0">🏖️</div>
    </div>

    <!-- Section 1: Menunggu Persetujuan Anda -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Menunggu Persetujuan Anda</h3>
            <span class="text-[10.5px] font-bold text-slate-400" id="mobile-approve-cuti-section-count"><?= $pendingCount ?> Pengajuan</span>
        </div>

        <?php if (empty($myTurnList)): ?>
            <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-xs text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">✓</div>
                <h4 class="font-bold text-slate-800 text-sm">Tidak Ada Antrean Approval Cuti</h4>
                <p class="text-xs text-slate-400 max-w-xs mx-auto">Seluruh pengajuan cuti yang menjadi giliran persetujuan Anda sudah selesai diproses.</p>
            </div>
        <?php else: ?>
            <div class="space-y-3" id="mobile-approve-cuti-list">
                <?php foreach ($myTurnList as $item):
                    $cutiId = (int)$item['id'];
                    $curStep = $item['current_step'] ?? null;
                    $stepOrder = (int)($curStep['step_order'] ?? 1);
                    $stepNama = (string)($curStep['step_nama'] ?? ('Tahap ' . $stepOrder));
                    $nomorCuti = trim((string)($item['nomor_pengajuan'] ?? ('CT-' . $cutiId)));
                    $isHighlighted = ($hlId > 0 && $hlId === $cutiId);
                    $lampiran1 = !empty($item['file_lampiran']) ? url(ltrim((string)$item['file_lampiran'], '/')) : '';
                    $lampiran2 = !empty($item['file_lampiran_2']) ? url(ltrim((string)$item['file_lampiran_2'], '/')) : '';
                    $jabShow = trim((string)($item['sk_jabatan'] ?? ($item['jabatan'] ?? 'Pegawai')));
                    $unitShow = trim((string)($item['sk_unit'] ?? ($item['unit_tugas'] ?? 'Yayasan')));
                ?>
                    <div id="approve-cuti-card-<?= $cutiId ?>"
                         class="bg-white rounded-3xl p-4 shadow-sm border <?= $isHighlighted ? 'border-sky-400 ring-2 ring-sky-300/70' : 'border-slate-100' ?> space-y-3 transition-all"
                         data-cuti-id="<?= $cutiId ?>">

                        <!-- Header Pemohon -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold bg-sky-50 text-sky-700 border border-sky-200">
                                        Tahap <?= $stepOrder ?>: <?= e($stepNama) ?>
                                    </span>
                                    <span class="text-[10px] font-mono text-slate-400"><?= e($nomorCuti) ?></span>
                                </div>
                                <h4 class="font-black text-slate-900 text-sm mt-1 truncate"><?= e($item['nama_pegawai'] ?? 'Pegawai') ?></h4>
                                <p class="text-[11px] text-slate-500 truncate"><?= e($jabShow) ?> &bull; <?= e($unitShow) ?></p>
                            </div>
                            <span class="approve-status-pill px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0">
                                Menunggu
                            </span>
                        </div>

                        <!-- Detail Cuti -->
                        <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 font-semibold text-[11px]">Jenis Cuti</span>
                                <span class="font-bold text-slate-800 text-right"><?= e($item['nama_jenis'] ?? ($item['kategori_cuti'] ?? 'Cuti')) ?></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 font-semibold text-[11px]">Tanggal Cuti</span>
                                <span class="font-bold text-slate-800 text-right"><?= e($fmtTglCuti($item)) ?></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400 font-semibold text-[11px]">Durasi / Sisa Saldo</span>
                                <span class="font-bold text-slate-700"><?= (int)($item['jumlah_hari'] ?? 1) ?> Hari &bull; Sisa <?= (int)($item['saldo_saat_ini'] ?? 0) ?></span>
                            </div>
                            <?php if (!empty($item['pelimpahan_tugas'])): ?>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400 font-semibold text-[11px]">Pengganti</span>
                                    <span class="font-bold text-sky-700 text-right truncate max-w-[180px]"><?= e($item['pelimpahan_tugas']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="pt-1.5 border-t border-slate-200/70">
                                <span class="text-slate-400 font-semibold text-[11px] block mb-0.5">Alasan</span>
                                <p class="text-slate-800 font-medium leading-relaxed whitespace-pre-line"><?= e($item['alasan'] ?? '-') ?></p>
                            </div>
                            <?php if (!empty($item['keterangan_tugas'])): ?>
                                <div class="pt-1.5 border-t border-slate-200/70">
                                    <span class="text-slate-400 font-semibold text-[11px] block mb-0.5">Pelimpahan Tugas</span>
                                    <p class="text-slate-700 leading-relaxed whitespace-pre-line"><?= e($item['keterangan_tugas']) ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($lampiran1 !== '' || $lampiran2 !== ''): ?>
                                <div class="pt-1.5 border-t border-slate-200/70 flex flex-wrap gap-3">
                                    <?php if ($lampiran1 !== ''): ?>
                                        <a href="<?= e($lampiran1) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-bold text-primary-700 hover:underline">
                                            <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Lampiran 1
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($lampiran2 !== ''): ?>
                                        <a href="<?= e($lampiran2) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-bold text-primary-700 hover:underline">
                                            <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Lampiran 2
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Stepper Hierarki -->
                        <?php if (!empty($item['steps'])): ?>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($item['steps'] as $st):
                                    $stCls = match ($st['status'] ?? 'Pending') {
                                        'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'Ditolak'   => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'Dilewati'  => 'bg-slate-100 text-slate-400 border-slate-200 line-through',
                                        default     => ((int)$st['step_order'] === $stepOrder) ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-slate-50 text-slate-500 border-slate-200',
                                    };
                                    $stIcon = match ($st['status'] ?? 'Pending') {
                                        'Disetujui' => '✓',
                                        'Ditolak'   => '✕',
                                        'Dilewati'  => '–',
                                        default     => '⏳',
                                    };
                                ?>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold border <?= $stCls ?>">
                                        <?= $stIcon ?> T<?= (int)$st['step_order'] ?>: <?= e($st['approver_pegawai_nama'] ?: ($st['approver_role'] ?: $st['step_nama'])) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Area Aksi Approval -->
                        <div class="approve-action-area space-y-2 pt-1">
                            <input type="text"
                                   id="catatan-cuti-<?= $cutiId ?>"
                                   placeholder="Catatan persetujuan / wajib diisi jika menolak..."
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/30 focus:border-primary-500">
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button"
                                        onclick="submitMobileApproveCuti(<?= $cutiId ?>, <?= $stepOrder ?>, 'Ditolak', this)"
                                        class="py-3 px-3 rounded-2xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-extrabold flex items-center justify-center gap-1.5 press-bounce cursor-pointer">
                                    <span>✕</span><span>Tolak</span>
                                </button>
                                <button type="button"
                                        onclick="submitMobileApproveCuti(<?= $cutiId ?>, <?= $stepOrder ?>, 'Disetujui', this)"
                                        class="py-3 px-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20 text-xs font-extrabold flex items-center justify-center gap-1.5 press-bounce cursor-pointer">
                                    <span>✓</span><span>Setujui</span>
                                </button>
                            </div>
                        </div>

                        <div class="approve-result-msg hidden p-3 rounded-2xl text-xs font-bold"></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section 2: Riwayat Cuti Tim / Bawahan -->
    <?php if (!empty($recentList)): ?>
        <div class="space-y-3 pt-2">
            <div class="flex items-center justify-between px-1">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Riwayat Cuti Tim / Bawahan</h3>
                <span class="text-[10.5px] font-bold text-slate-400"><?= count($recentList) ?> Data</span>
            </div>

            <div class="space-y-2.5">
                <?php foreach ($recentList as $rw):
                    $rwSt = (string)($rw['status'] ?? 'Pending');
                    $rwBadge = match ($rwSt) {
                        'Disetujui' => 'bg-emerald-100 text-emerald-800',
                        'Ditolak'   => 'bg-rose-100 text-rose-800',
                        'Dibatalkan' => 'bg-slate-200 text-slate-600',
                        default     => 'bg-amber-100 text-amber-800',
                    };
                ?>
                    <div class="bg-white rounded-2xl p-3.5 border border-slate-100 shadow-2xs space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-slate-900 truncate"><?= e($rw['nama_pegawai'] ?? 'Pegawai') ?></div>
                                <div class="text-[10.5px] text-slate-500 truncate">
                                    <?= e($rw['nama_jenis'] ?? 'Cuti') ?> &bull; <?= e($fmtTglCuti($rw)) ?> (<?= (int)($rw['jumlah_hari'] ?? 1) ?> hari)
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold shrink-0 <?= $rwBadge ?>"><?= e($rwSt) ?></span>
                        </div>
                        <p class="text-[11px] text-slate-600 line-clamp-2"><?= e($rw['alasan'] ?? '-') ?></p>
                        <?php if (!empty($rw['steps'])): ?>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($rw['steps'] as $st):
                                    $cCls = match ($st['status'] ?? 'Pending') {
                                        'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'Ditolak'   => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'Dilewati'  => 'bg-slate-100 text-slate-400 border-slate-200 line-through',
                                        default     => 'bg-amber-50 text-amber-800 border-amber-200',
                                    };
                                ?>
                                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold border <?= $cCls ?>">
                                        T<?= (int)$st['step_order'] ?>: <?= e($st['status'] ?? 'Pending') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const MOBILE_APPROVE_CUTI_URL = <?= json_encode(url('mobile/approve-cuti/process')) ?>;
const MOBILE_APPROVE_CUTI_HIGHLIGHT_ID = <?= (int)$hlId ?>;

function getMobileCutiCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
}

async function submitMobileApproveCuti(pengajuanId, stepOrder, keputusan, btnEl) {
    const card = document.getElementById('approve-cuti-card-' + pengajuanId);
    const noteEl = document.getElementById('catatan-cuti-' + pengajuanId);
    const catatan = noteEl ? noteEl.value.trim() : '';

    if (keputusan === 'Ditolak' && !catatan) {
        if (window.showToast) window.showToast('Wajib isi alasan penolakan terlebih dahulu.', 'error');
        else alert('Wajib isi alasan penolakan terlebih dahulu.');
        if (noteEl) noteEl.focus();
        return;
    }

    const confirmText = keputusan === 'Disetujui'
        ? 'Setujui pengajuan cuti ini sekarang?'
        : 'Tolak pengajuan cuti ini?';
    if (!confirm(confirmText)) return;

    const actionArea = card ? card.querySelector('.approve-action-area') : null;
    const buttons = actionArea ? actionArea.querySelectorAll('button') : [];
    const origHtml = btnEl ? btnEl.innerHTML : '';
    buttons.forEach(b => { b.disabled = true; b.classList.add('opacity-60'); });
    if (btnEl) btnEl.textContent = 'Memproses...';

    try {
        const fd = new FormData();
        fd.append('csrf_token', getMobileCutiCsrfToken());
        fd.append('pengajuan_id', String(pengajuanId));
        fd.append('step_order', String(stepOrder));
        fd.append('keputusan', keputusan);
        fd.append('catatan_approval', catatan);

        const res = await fetch(MOBILE_APPROVE_CUTI_URL, {
            method: 'POST',
            headers: { 'X-CSRF-Token': getMobileCutiCsrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const json = await res.json();

        if (!res.ok || !json || !json.success) {
            throw new Error((json && json.message) || 'Gagal memproses persetujuan cuti.');
        }

        if (card) {
            const pill = card.querySelector('.approve-status-pill');
            if (pill) {
                if (keputusan === 'Ditolak') {
                    pill.className = 'approve-status-pill px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 shrink-0';
                    pill.textContent = 'Ditolak';
                } else if (json.final_status === 'Disetujui') {
                    pill.className = 'approve-status-pill px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0';
                    pill.textContent = 'Disetujui Final';
                } else {
                    pill.className = 'approve-status-pill px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 shrink-0';
                    pill.textContent = 'Diteruskan';
                }
            }
            if (actionArea) actionArea.classList.add('hidden');
            const msgBox = card.querySelector('.approve-result-msg');
            if (msgBox) {
                msgBox.className = 'approve-result-msg p-3 rounded-2xl text-xs font-bold ' + (keputusan === 'Ditolak'
                    ? 'bg-rose-50 text-rose-800 border border-rose-200'
                    : 'bg-emerald-50 text-emerald-800 border border-emerald-200');
                msgBox.textContent = (keputusan === 'Ditolak' ? '✕ ' : '✓ ') + (json.message || 'Berhasil diproses.');
            }
            card.classList.remove('border-sky-400', 'ring-2', 'ring-sky-300/70');
        }

        const badge = document.getElementById('mobile-approve-cuti-badge');
        const secCnt = document.getElementById('mobile-approve-cuti-section-count');
        if (badge) {
            const cur = Math.max(0, Number(badge.getAttribute('data-count') || 0) - 1);
            badge.setAttribute('data-count', String(cur));
            badge.textContent = cur + ' Menunggu';
            if (cur === 0) {
                badge.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 bg-emerald-50 text-emerald-700 border border-emerald-200';
            }
            if (secCnt) secCnt.textContent = cur + ' Pengajuan';
        }

        if (window.showToast) window.showToast(json.message || 'Keputusan approval cuti tersimpan.', 'success');
    } catch (err) {
        buttons.forEach(b => { b.disabled = false; b.classList.remove('opacity-60'); });
        if (btnEl) btnEl.innerHTML = origHtml;
        if (window.showToast) window.showToast(err.message || 'Terjadi kesalahan.', 'error');
        else alert(err.message || 'Terjadi kesalahan.');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    if (MOBILE_APPROVE_CUTI_HIGHLIGHT_ID > 0) {
        const target = document.getElementById('approve-cuti-card-' + MOBILE_APPROVE_CUTI_HIGHLIGHT_ID);
        if (target) {
            setTimeout(() => target.scrollIntoView({ behavior: 'smooth', block: 'center' }), 150);
        }
    }
});
</script>
