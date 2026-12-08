<?php
/**
 * Shared Partial: Panel Status & Aksi Verifikasi / Approval Perangkat Pembelajaran
 * Requires: $item (array)
 */
if (!isset($item) || !is_array($item) || empty($item['id'])) {
    return;
}
$apStatus = $item['status'] ?? 'draft';
$apCanApprove = class_exists('PerangkatModel') && PerangkatModel::canApprove();
$apItemId = (int)$item['id'];
$apCanSubmit = true;
$apDeadlineMsg = '';
if (isset($deadline_state) && is_array($deadline_state) && isset($deadline_state['can_submit'])) {
    $apCanSubmit = (bool)$deadline_state['can_submit'];
    $apDeadlineMsg = (string)($deadline_state['block_message'] ?? '');
}
?>
<?php if ($apStatus === 'ditolak' && !empty($item['catatan_revisi'])): ?>
    <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-xs text-rose-900 space-y-1">
        <div class="font-extrabold flex items-center gap-1.5">
            <span>📝</span>
            <span>Catatan Revisi / Penolakan Verifikator</span>
        </div>
        <p class="leading-relaxed"><?= nl2br(e($item['catatan_revisi'])) ?></p>
    </div>
<?php endif; ?>

<?php if (in_array($apStatus, ['draft', 'ditolak'], true) || ($apCanApprove && in_array($apStatus, ['draft', 'diajukan'], true))): ?>
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span>🛡️</span>
                    <span>Alur Pengajuan &amp; Verifikasi Dokumen</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    <?php if ($apStatus === 'diajukan'): ?>
                        Dokumen sedang menunggu peninjauan verifikator sebelum dapat dicetak.
                    <?php elseif ($apStatus === 'ditolak'): ?>
                        Perbaiki dokumen sesuai catatan lalu ajukan ulang untuk mendapatkan persetujuan cetak.
                    <?php else: ?>
                        Ajukan dokumen untuk diverifikasi sebelum dapat dicetak resmi.
                    <?php endif; ?>
                </p>
                <?php if (!$apCanSubmit && $apDeadlineMsg !== ''): ?>
                    <p class="text-[11px] font-bold text-rose-600 mt-1">🔒 <?= e($apDeadlineMsg) ?></p>
                <?php endif; ?>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <?php if (in_array($apStatus, ['draft', 'ditolak'], true)): ?>
                    <?php if ($apCanSubmit): ?>
                        <form method="POST" action="<?= url("kelola-perangkat-pembelajaran/submit/{$apItemId}") ?>" class="inline">
                            <?= CSRF::field() ?>
                            <button type="submit" onclick="return confirm('Ajukan dokumen ini untuk verifikasi?')" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-sm transition-colors">
                                📤 Ajukan Verifikasi
                            </button>
                        </form>
                    <?php else: ?>
                        <span class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 font-bold text-xs cursor-not-allowed" title="<?= e($apDeadlineMsg) ?>">
                            🔒 Pengajuan Ditutup
                        </span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($apCanApprove && in_array($apStatus, ['draft', 'diajukan'], true)): ?>
                    <form method="POST" action="<?= url("kelola-perangkat-pembelajaran/approve/{$apItemId}") ?>" class="inline">
                        <?= CSRF::field() ?>
                        <button type="submit" onclick="return confirm('Setujui dokumen ini? Notifikasi akan dikirim ke penyusun.')" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs shadow-sm transition-colors">
                            ✓ Setujui
                        </button>
                    </form>
                    <button type="button" onclick="document.getElementById('ap-reject-box-<?= $apItemId ?>').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-colors">
                        ✕ Revisi / Tolak
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($apCanApprove && in_array($apStatus, ['draft', 'diajukan'], true)): ?>
            <div id="ap-reject-box-<?= $apItemId ?>" class="hidden pt-3 border-t border-slate-100">
                <form method="POST" action="<?= url("kelola-perangkat-pembelajaran/reject/{$apItemId}") ?>" class="space-y-3">
                    <?= CSRF::field() ?>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <select name="keputusan" class="sm:w-64 px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50">
                            <option value="revisi">📝 Perlu Revisi (Kembalikan ke penyusun)</option>
                            <option value="tolak">❌ Tolak Pengajuan</option>
                        </select>
                        <input type="text" name="catatan_revisi" required placeholder="Tuliskan catatan perbaikan / alasan penolakan..." class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:ring-2 focus:ring-rose-500 focus:outline-none">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs transition-colors shrink-0">
                            Kirim &amp; Notifikasi
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
