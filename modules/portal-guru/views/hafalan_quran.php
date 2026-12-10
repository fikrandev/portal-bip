<?php
/**
 * Setoran & Progres Hafalan Al-Qur'an Pegawai (Mobile PWA - Portal Guru)
 * Terhubung langsung secara real-time dengan Modul Kelola Qur'an Pegawai di Portal Web.
 */
$statusPeg  = (string)($status ?? 'Tetap');
$tgtBulan   = (float)($target['target_halaman_per_bulan'] ?? 2);
$tgtJuz     = (float)($target['target_total_juz'] ?? 5);
$tgtHal     = (float)($target['target_total_halaman'] ?? 100);
$surahJson  = json_encode(array_values(QuranPegawaiModel::SURAH_LIST), JSON_UNESCAPED_UNICODE);
?>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="font-black text-slate-900 text-base leading-tight">Hafalan Qur'an Saya</h2>
            <p class="text-[10px] text-slate-400 font-medium">Status <?= e($statusPeg) ?> • Sinkron Kelola Qur'an Pegawai</p>
        </div>
    </div>

    <button type="button" onclick="openMobHafalanModal()" class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center press-bounce shadow-xs cursor-pointer" title="Input Hafalan">
        <i data-lucide="plus" class="w-5 h-5"></i>
    </button>
</div>

<div class="p-4 space-y-3.5">

    <!-- 1. Hero Card Progres & Target Pribadi -->
    <div class="bg-gradient-to-br from-emerald-600 via-teal-600 to-emerald-700 rounded-3xl p-4 text-white shadow-lg shadow-emerald-600/20 space-y-3">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 text-[10px] font-bold uppercase">
                    Target Pegawai <?= e($statusPeg) ?>
                </span>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span id="mob-hf-total-juz" class="text-2xl font-black leading-none"><?= number_format((float)($summary['total_juz_ziyadah'] ?? 0), 2) ?></span>
                    <span class="text-xs font-bold text-emerald-100">/ <?= $tgtJuz ?> Juz</span>
                </div>
                <div class="text-[11px] text-emerald-100/90 mt-0.5">
                    Total Ziyadah: <strong id="mob-hf-total-hal"><?= number_format((float)($summary['total_hal_ziyadah'] ?? 0), 1) ?></strong> / <?= $tgtHal ?> Halaman
                </div>
            </div>
            <div class="text-right shrink-0">
                <div id="mob-hf-pct-total" class="text-xl font-black leading-none"><?= (float)($summary['pct_total'] ?? 0) ?>%</div>
                <div class="text-[10px] text-emerald-100">Target Total</div>
            </div>
        </div>

        <div class="w-full h-2 bg-black/20 rounded-full overflow-hidden">
            <div id="mob-hf-bar-total" class="h-full bg-amber-300 rounded-full transition-all duration-500" style="width: <?= (float)($summary['pct_total'] ?? 0) ?>%"></div>
        </div>

        <div class="grid grid-cols-3 gap-2 pt-1 text-center">
            <div class="bg-white/10 rounded-2xl p-2">
                <div class="text-[9.5px] text-emerald-100">Training</div>
                <div id="mob-hf-trn" class="text-xs font-black"><?= (float)($summary['hal_training'] ?? 0) ?> hal</div>
            </div>
            <div class="bg-white/10 rounded-2xl p-2">
                <div class="text-[9.5px] text-emerald-100">Kontrak</div>
                <div id="mob-hf-ktk" class="text-xs font-black"><?= (float)($summary['hal_kontrak'] ?? 0) ?> hal</div>
            </div>
            <div class="bg-white/10 rounded-2xl p-2">
                <div class="text-[9.5px] text-emerald-100">Tetap</div>
                <div id="mob-hf-ttp" class="text-xs font-black"><?= (float)($summary['hal_tetap'] ?? 0) ?> hal</div>
            </div>
        </div>

        <div class="bg-black/15 rounded-2xl px-3 py-2 text-[11px] flex items-center justify-between gap-2">
            <span class="truncate">📍 Terakhir: <strong id="mob-hf-posisi"><?= e($summary['posisi_terakhir'] ?? 'Belum ada setoran') ?></strong></span>
        </div>
    </div>

    <!-- 2. Target Bulan Ini Card -->
    <div class="bg-white rounded-3xl p-4 border border-slate-100 shadow-sm space-y-2">
        <div class="flex items-center justify-between text-xs">
            <span class="font-bold text-slate-800">Capaian Bulan Ini</span>
            <span class="font-black text-emerald-700">
                <span id="mob-hf-bulan-hal"><?= (float)($summary['hal_bulan_ini'] ?? 0) ?></span> / <?= $tgtBulan ?> hal
                (<span id="mob-hf-pct-bulan"><?= (float)($summary['pct_bulan'] ?? 0) ?></span>%)
            </span>
        </div>
        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
            <div id="mob-hf-bar-bulan" class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: <?= (float)($summary['pct_bulan'] ?? 0) ?>%"></div>
        </div>
        <div class="flex items-center justify-between text-[10px] text-slate-400">
            <span>Frekuensi bulan ini: <strong id="mob-hf-bulan-cnt" class="text-slate-600"><?= (int)($summary['setoran_bulan_ini'] ?? 0) ?>x</strong> setoran</span>
            <span>Muraja'ah total: <strong class="text-slate-600"><?= (float)($summary['total_hal_murajaah'] ?? 0) ?> hal</strong></span>
        </div>
    </div>

    <!-- 3. Primary Action Button -->
    <button type="button" onclick="openMobHafalanModal()" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-2xl shadow-lg shadow-emerald-600/25 flex items-center justify-center gap-2 press-bounce cursor-pointer">
        <i data-lucide="book-open-check" class="w-4 h-4"></i>
        + Input Setoran Hafalan Baru
    </button>

    <!-- 4. Filter Jenis Chips -->
    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
        <button type="button" onclick="setMobHfFilter('all')" id="chip-hf-all" class="chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-600 text-white shrink-0 cursor-pointer">Semua</button>
        <button type="button" onclick="setMobHfFilter('Ziyadah')" id="chip-hf-Ziyadah" class="chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">Ziyadah (Baru)</button>
        <button type="button" onclick="setMobHfFilter('Murajaah')" id="chip-hf-Murajaah" class="chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">Muraja'ah</button>
    </div>

    <!-- 5. Riwayat Setoran List -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between px-1 text-xs">
            <h3 class="font-bold text-slate-800">Riwayat Hafalan Saya</h3>
            <span id="mob-hf-count" class="text-[10px] text-slate-400 font-semibold"><?= count($records) ?> Setoran</span>
        </div>

        <div id="mob-hf-list" class="space-y-2.5">
            <?php if (empty($records)): ?>
                <div id="mob-hf-empty" class="bg-white rounded-3xl p-8 text-center shadow-sm border border-slate-100">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 text-xl">📖</div>
                    <h4 class="font-bold text-sm text-slate-800">Belum Ada Catatan Hafalan</h4>
                    <p class="text-xs text-slate-500 mt-1">Klik <strong>+ Input Setoran Hafalan Baru</strong> di atas untuk mencatat hafalan Anda. Data langsung masuk ke Kelola Qur'an Pegawai.</p>
                </div>
            <?php else: foreach ($records as $r): ?>
                <div class="hf-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2" data-jenis="<?= e($r['jenis_setoran']) ?>">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $r['jenis_setoran'] === 'Ziyadah' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200' ?>">
                                    <?= e($r['jenis_setoran']) ?>
                                </span>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600">
                                    Tahap <?= e($r['tahap_status']) ?>
                                </span>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800">
                                    <?= e($r['nilai_predikat']) ?>
                                </span>
                            </div>
                            <h4 class="font-black text-slate-900 text-xs mt-1.5">Juz <?= (int)$r['juz'] ?> • QS. <?= e($r['surah']) ?> (Ayat <?= (int)$r['ayat_mulai'] ?>–<?= (int)$r['ayat_selesai'] ?>)</h4>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-sm font-black text-emerald-700"><?= number_format((float)$r['jumlah_halaman'], 2) ?></div>
                            <div class="text-[9.5px] text-slate-400">Halaman</div>
                        </div>
                    </div>

                    <?php if (!empty($r['catatan']) || !empty($r['penyimak'])): ?>
                        <div class="bg-slate-50 rounded-2xl px-3 py-2 text-[11px] text-slate-600 space-y-0.5">
                            <?php if (!empty($r['penyimak'])): ?>
                                <div>Penyimak: <strong class="text-slate-800"><?= e($r['penyimak']) ?></strong></div>
                            <?php endif; ?>
                            <?php if (!empty($r['catatan'])): ?>
                                <div class="italic">"<?= e($r['catatan']) ?>"</div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-50 gap-2">
                        <span class="truncate">
                            <?= e(QuranPegawaiModel::formatTanggalIndo($r['tanggal'])) ?> • Diinput: <strong class="text-slate-600"><?= e($r['penginput_label'] ?? '-') ?></strong> (<?= ($r['sumber'] ?? '') === 'portal_guru' ? '📱 Mobile' : '🖥️ Admin' ?>)
                        </span>
                        <button type="button" onclick="deleteMobHafalan(<?= (int)$r['id'] ?>, this)" class="text-rose-500 font-bold cursor-pointer shrink-0">Hapus</button>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<script>
const HF_SURAHS = <?= $surahJson ?>;
const HF_DEFAULT_STATUS = <?= json_encode($statusPeg) ?>;
const HF_SUBMIT_URL = <?= json_encode(url('mobile/hafalan-quran/submit')) ?>;
const HF_DELETE_URL = <?= json_encode(url('mobile/hafalan-quran/delete')) ?>;

function hfEsc(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function setMobHfFilter(jenis) {
    document.querySelectorAll('.chip-hf').forEach(b => {
        b.className = 'chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer';
    });
    const act = document.getElementById('chip-hf-' + jenis);
    if (act) act.className = 'chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-600 text-white shrink-0 cursor-pointer';

    let vis = 0;
    document.querySelectorAll('.hf-card').forEach(card => {
        const j = card.getAttribute('data-jenis') || '';
        if (jenis === 'all' || j === jenis) {
            card.classList.remove('hidden');
            vis++;
        } else {
            card.classList.add('hidden');
        }
    });
    const c = document.getElementById('mob-hf-count');
    if (c) c.textContent = `${vis} Setoran`;
}

function updateMobHfSummary(sum) {
    if (!sum) return;
    const setT = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    setT('mob-hf-total-juz', Number(sum.total_juz_ziyadah || 0).toFixed(2));
    setT('mob-hf-total-hal', Number(sum.total_hal_ziyadah || 0).toFixed(1));
    setT('mob-hf-pct-total', `${sum.pct_total || 0}%`);
    setT('mob-hf-trn', `${sum.hal_training || 0} hal`);
    setT('mob-hf-ktk', `${sum.hal_kontrak || 0} hal`);
    setT('mob-hf-ttp', `${sum.hal_tetap || 0} hal`);
    setT('mob-hf-posisi', sum.posisi_terakhir || 'Belum ada setoran');
    setT('mob-hf-bulan-hal', String(sum.hal_bulan_ini || 0));
    setT('mob-hf-pct-bulan', String(sum.pct_bulan || 0));
    setT('mob-hf-bulan-cnt', `${sum.setoran_bulan_ini || 0}x`);
    const bTot = document.getElementById('mob-hf-bar-total');
    if (bTot) bTot.style.width = `${sum.pct_total || 0}%`;
    const bBln = document.getElementById('mob-hf-bar-bulan');
    if (bBln) bBln.style.width = `${sum.pct_bulan || 0}%`;
}

function openMobHafalanModal() {
    const today = new Date().toISOString().slice(0, 10);
    const surahOpts = HF_SURAHS.map((s, i) => `<option value="${hfEsc(s)}">${i + 1}. ${hfEsc(s)}</option>`).join('');

    AndroidUI.openBottomSheet({
        title: 'Input Setoran Hafalan',
        subtitle: 'Tersinkron langsung ke Kelola Qur\'an Pegawai',
        icon: '📖',
        iconBg: 'bg-emerald-100 text-emerald-700',
        content: `
            <div class="space-y-3 pt-1 text-left">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Setor</label>
                        <input type="date" id="hf-in-tanggal" value="${today}" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Setoran</label>
                        <select id="hf-in-jenis" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold">
                            <option value="Ziyadah">Ziyadah (Hafalan Baru)</option>
                            <option value="Murajaah">Muraja'ah (Ulang)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tahap Status</label>
                        <select id="hf-in-tahap" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold">
                            <option value="Training" ${HF_DEFAULT_STATUS === 'Training' ? 'selected' : ''}>Training</option>
                            <option value="Kontrak" ${HF_DEFAULT_STATUS === 'Kontrak' ? 'selected' : ''}>Kontrak</option>
                            <option value="Tetap" ${HF_DEFAULT_STATUS === 'Tetap' ? 'selected' : ''}>Tetap</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Juz (1–30)</label>
                        <input type="number" id="hf-in-juz" value="30" min="1" max="30" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-black text-center">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Surah <span class="text-rose-500">*</span></label>
                    <select id="hf-in-surah" class="w-full px-3 py-2.5 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold">
                        ${surahOpts}
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ayat Mulai</label>
                        <input type="number" id="hf-in-am" value="1" min="1" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-center">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ayat Selesai</label>
                        <input type="number" id="hf-in-as" value="10" min="1" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-center">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Baris</label>
                        <input type="number" id="hf-in-baris" value="15" min="1" oninput="document.getElementById('hf-in-hal').value = (Math.max(1, parseFloat(this.value||0))/15).toFixed(2)" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold text-center">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Halaman (15 baris = 1 hal)</label>
                        <input type="number" step="0.05" id="hf-in-hal" value="1.00" min="0.05" max="20" class="w-full px-3 py-2 text-xs bg-emerald-50 rounded-2xl border border-emerald-200 font-black text-emerald-800 text-center">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Predikat</label>
                        <select id="hf-in-pred" class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-bold">
                            <option value="Mumtaz">Mumtaz</option>
                            <option value="Jayyid Jiddan" selected>Jayyid Jiddan</option>
                            <option value="Jayyid">Jayyid</option>
                            <option value="Maqbul">Maqbul</option>
                            <option value="Mengulang">Mengulang</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Penyimak (Opsional)</label>
                        <input type="text" id="hf-in-penyimak" placeholder="Ustadz/Ustadzah..." class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                    <textarea id="hf-in-catatan" rows="2" placeholder="Catatan tajwid / kelancaran..." class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200"></textarea>
                </div>

                <button type="button" onclick="submitMobHafalan(this)" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-2xl shadow-lg shadow-emerald-600/25 cursor-pointer">
                    Simpan Setoran Hafalan
                </button>
            </div>
        `
    });
}

async function submitMobHafalan(btn) {
    const fd = new FormData();
    fd.append('tanggal', document.getElementById('hf-in-tanggal')?.value || '');
    fd.append('jenis_setoran', document.getElementById('hf-in-jenis')?.value || 'Ziyadah');
    fd.append('tahap_status', document.getElementById('hf-in-tahap')?.value || HF_DEFAULT_STATUS);
    fd.append('juz', document.getElementById('hf-in-juz')?.value || '30');
    fd.append('surah', document.getElementById('hf-in-surah')?.value || '');
    fd.append('ayat_mulai', document.getElementById('hf-in-am')?.value || '1');
    fd.append('ayat_selesai', document.getElementById('hf-in-as')?.value || '10');
    fd.append('jumlah_baris', document.getElementById('hf-in-baris')?.value || '15');
    fd.append('jumlah_halaman', document.getElementById('hf-in-hal')?.value || '1');
    fd.append('nilai_predikat', document.getElementById('hf-in-pred')?.value || 'Jayyid Jiddan');
    fd.append('penyimak', document.getElementById('hf-in-penyimak')?.value.trim() || '');
    fd.append('catatan', document.getElementById('hf-in-catatan')?.value.trim() || '');

    AndroidUI.setButtonLoading(btn, 'Menyimpan...');
    try {
        const res = await fetch(HF_SUBMIT_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success || !json.record) {
            AndroidUI.resetButton(btn);
            AndroidUI.toast(json.message || 'Gagal menyimpan setoran.', 'error');
            return;
        }
        AndroidUI.resetButton(btn);
        AndroidUI.closeBottomSheet();
        updateMobHfSummary(json.summary);

        const rec = json.record;
        document.getElementById('mob-hf-empty')?.remove();
        const list = document.getElementById('mob-hf-list');
        if (list) {
            const card = document.createElement('div');
            card.className = 'hf-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2';
            card.setAttribute('data-jenis', rec.jenis_setoran);
            card.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold ${rec.jenis_setoran === 'Ziyadah' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200'}">${hfEsc(rec.jenis_setoran)}</span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600">Tahap ${hfEsc(rec.tahap_status)}</span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800">${hfEsc(rec.nilai_predikat)}</span>
                        </div>
                        <h4 class="font-black text-slate-900 text-xs mt-1.5">Juz ${rec.juz} • QS. ${hfEsc(rec.surah)} (Ayat ${rec.ayat_mulai}–${rec.ayat_selesai})</h4>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-black text-emerald-700">${Number(rec.jumlah_halaman).toFixed(2)}</div>
                        <div class="text-[9.5px] text-slate-400">Halaman</div>
                    </div>
                </div>
                ${(rec.penyimak || rec.catatan) ? `<div class="bg-slate-50 rounded-2xl px-3 py-2 text-[11px] text-slate-600 space-y-0.5">${rec.penyimak ? `<div>Penyimak: <strong class="text-slate-800">${hfEsc(rec.penyimak)}</strong></div>` : ''}${rec.catatan ? `<div class="italic">"${hfEsc(rec.catatan)}"</div>` : ''}</div>` : ''}
                <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-50 gap-2">
                    <span class="truncate">${hfEsc(rec.tanggal)} • Diinput: <strong class="text-slate-600">${hfEsc(rec.penginput || 'Saya')}</strong> (📱 Mobile)</span>
                    <button type="button" onclick="deleteMobHafalan(${rec.id}, this)" class="text-rose-500 font-bold cursor-pointer shrink-0">Hapus</button>
                </div>
            `;
            list.prepend(card);
            setMobHfFilter('all');
        }

        AndroidUI.success({
            title: 'Hafalan Tercatat! 📖✓',
            subtitle: 'Tersinkron ke Kelola Qur\'an Pegawai',
            message: `Setoran <strong>QS. ${hfEsc(rec.surah)}</strong> (${rec.jumlah_halaman} halaman) berhasil disimpan.`,
            buttonText: 'Tutup'
        });
    } catch (e) {
        AndroidUI.resetButton(btn);
        AndroidUI.toast('Kesalahan jaringan: ' + e.message, 'error');
    }
}

async function deleteMobHafalan(id, btnEl) {
    if (!confirm('Hapus catatan setoran hafalan ini?')) return;
    try {
        const fd = new FormData();
        fd.append('id', String(id));
        const res = await fetch(HF_DELETE_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success) {
            AndroidUI.toast(json.message || 'Gagal menghapus.', 'error');
            return;
        }
        btnEl?.closest('.hf-card')?.remove();
        updateMobHfSummary(json.summary);
        AndroidUI.toast('Setoran hafalan dihapus.', 'success');
    } catch (e) {
        AndroidUI.toast('Gagal menghapus: ' + e.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();
});
</script>
