<?php
/**
 * Setoran & Progres Hafalan Al-Qur'an Pegawai (Mobile PWA - Portal Guru)
 * - Ketua Grup Qur'an: melihat daftar anggota grupnya & menginput/menghapus setoran hafalan anggota.
 * - Anggota / Pegawai Biasa: melihat progres & riwayat hafalan pribadi + informasi Ketua Grupnya.
 * Terhubung langsung secara real-time dengan Modul Kelola Qur'an Pegawai di Portal Web.
 */
$statusPeg       = (string)($status ?? 'Tetap');
$tgtBulan        = (float)($target['target_halaman_per_bulan'] ?? 2);
$tgtJuz          = (float)($target['target_total_juz'] ?? 5);
$tgtHal          = (float)($target['target_total_halaman'] ?? 100);
$guruNamaStr     = (string)($guruNama ?? 'Ketua Grup');
$ketuaData       = is_array($ketuaData ?? null) ? $ketuaData : ['is_ketua' => false, 'groups' => [], 'members' => [], 'member_records' => []];
$isKetua         = !empty($ketuaData['is_ketua']);
$ketuaGroups     = $ketuaData['groups'] ?? [];
$ketuaMembers    = $ketuaData['members'] ?? [];
$ketuaRecords    = $ketuaData['member_records'] ?? [];
$memberGroupInfo = is_array($memberGroupInfo ?? null) ? $memberGroupInfo : null;

$groupNamesStr   = !empty($ketuaGroups)
    ? implode(' • ', array_map(fn($g) => (string)$g['nama_grup'], $ketuaGroups))
    : "Grup Qur'an";

$surahJson       = json_encode(array_values(QuranPegawaiModel::SURAH_LIST), JSON_UNESCAPED_UNICODE);
$ketuaMembersJson = json_encode(array_values($ketuaMembers), JSON_UNESCAPED_UNICODE);
?>

<!-- Top App Bar -->
<div class="px-4 pt-3.5 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30 shadow-xs">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="<?= url('mobile') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce shrink-0">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div class="min-w-0">
            <h2 class="font-black text-slate-900 text-base leading-tight truncate">
                <?= $isKetua ? "Grup Qur'an & Hafalan" : "Hafalan Qur'an Saya" ?>
            </h2>
            <p class="text-[10px] text-slate-400 font-medium truncate">
                <?php if ($isKetua): ?>
                    👑 Ketua Grup • <?= count($ketuaMembers) ?> Anggota • Sinkron Web Admin
                <?php else: ?>
                    Status <?= e($statusPeg) ?> • Sinkron Kelola Qur'an Pegawai
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($isKetua && !empty($ketuaMembers)): ?>
        <button type="button" onclick="openMobHafalanModal()" class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center press-bounce shadow-xs cursor-pointer shrink-0" title="Input Hafalan Anggota">
            <i data-lucide="plus" class="w-5 h-5"></i>
        </button>
    <?php endif; ?>
</div>

<div class="p-4 space-y-3.5">

    <?php if ($isKetua): ?>
        <!-- Segmented Tab Switcher (Ketua Grup vs Progres Pribadi) -->
        <div class="bg-slate-100 p-1 rounded-2xl grid grid-cols-2 gap-1">
            <button type="button" id="seg-btn-grup" onclick="switchHfMainTab('grup')"
                    class="py-2 px-3 rounded-xl text-xs font-black bg-white text-emerald-700 shadow-xs transition cursor-pointer">
                👑 Anggota Grup (<?= count($ketuaMembers) ?>)
            </button>
            <button type="button" id="seg-btn-saya" onclick="switchHfMainTab('saya')"
                    class="py-2 px-3 rounded-xl text-xs font-bold text-slate-500 transition cursor-pointer">
                📖 Hafalan Saya
            </button>
        </div>

        <!-- ==================== PANEL KETUA GRUP ==================== -->
        <div id="panel-hf-grup" class="space-y-3.5">

            <!-- Hero Card Ketua Grup -->
            <div class="bg-gradient-to-br from-emerald-600 via-teal-600 to-emerald-800 rounded-3xl p-4 text-white shadow-lg shadow-emerald-600/20 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/25 border border-amber-300/40 text-amber-100 text-[10px] font-extrabold uppercase">
                            👑 Ketua Grup Qur'an
                        </span>
                        <h3 class="mt-2 font-black text-base leading-snug truncate"><?= e($groupNamesStr) ?></h3>
                        <p class="text-[11px] text-emerald-100/90 mt-0.5">
                            Penyimak / Penginput: <strong><?= e($guruNamaStr) ?></strong>
                        </p>
                    </div>
                    <div class="text-right shrink-0 bg-white/15 rounded-2xl px-3 py-1.5">
                        <div class="text-lg font-black leading-none"><?= count($ketuaMembers) ?></div>
                        <div class="text-[9.5px] text-emerald-100 font-bold">Anggota</div>
                    </div>
                </div>

                <?php if (!empty($ketuaMembers)): ?>
                    <button type="button" onclick="openMobHafalanModal()" class="w-full py-3 bg-white text-emerald-700 hover:bg-emerald-50 font-black text-xs rounded-2xl shadow-md flex items-center justify-center gap-2 press-bounce cursor-pointer">
                        <i data-lucide="book-open-check" class="w-4 h-4"></i>
                        + Input Setoran Hafalan Anggota
                    </button>
                <?php else: ?>
                    <div class="bg-black/20 rounded-2xl px-3 py-2.5 text-[11px] text-emerald-50 leading-relaxed">
                        Belum ada anggota di grup Anda. Admin dapat memasukkan anggota melalui <strong>Kelola Qur'an Pegawai → Grup Qur'an</strong> (Drag & Drop).
                    </div>
                <?php endif; ?>
            </div>

            <!-- Daftar Anggota Grup (Tap + Input langsung pilih anggota) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold text-slate-800">Daftar Anggota Grup Anda</h3>
                    <span class="text-[10px] text-slate-400 font-semibold">Tap + Input pada anggota</span>
                </div>

                <div id="ketua-members-list" class="space-y-2">
                    <?php if (empty($ketuaMembers)): ?>
                        <div class="bg-white rounded-3xl p-6 text-center border border-slate-100 shadow-xs">
                            <div class="text-2xl mb-1.5">👥</div>
                            <p class="text-xs font-bold text-slate-700">Belum Ada Anggota Grup</p>
                            <p class="text-[11px] text-slate-400 mt-1">Hubungi Admin untuk menambahkan anggota ke grup Anda.</p>
                        </div>
                    <?php else: foreach ($ketuaMembers as $m):
                        $mPct = $m['target_bulan_hal'] > 0 ? min(100, round(($m['hal_bulan_ini'] / $m['target_bulan_hal']) * 100)) : 0;
                        $initials = mb_strtoupper(mb_substr(trim($m['nama']), 0, 2));
                    ?>
                        <div class="ketua-member-card bg-white rounded-3xl p-3.5 border border-slate-100 shadow-xs space-y-2.5" data-member-id="<?= (int)$m['pegawai_id'] ?>">
                            <div class="flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-800 font-black text-xs flex items-center justify-center shrink-0">
                                        <?= e($initials) ?>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-black text-slate-900 text-xs truncate"><?= e($m['nama']) ?></div>
                                        <div class="text-[10px] text-slate-400 truncate">
                                            <?= e($m['unit_tugas']) ?> • <span class="font-bold text-slate-600"><?= e($m['status']) ?></span> • <?= e($m['nama_grup']) ?>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" onclick="openMobHafalanModal(<?= (int)$m['pegawai_id'] ?>)"
                                        class="px-3 py-2 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] shadow-xs press-bounce cursor-pointer shrink-0">
                                    + Input
                                </button>
                            </div>

                            <div class="bg-slate-50 rounded-2xl px-3 py-2 space-y-1.5">
                                <div class="flex items-center justify-between text-[10.5px]">
                                    <span class="text-slate-500">Bulan ini: <strong class="km-bln text-emerald-700"><?= number_format((float)$m['hal_bulan_ini'], 1) ?></strong> / <?= (float)$m['target_bulan_hal'] ?> hal</span>
                                    <span class="font-black text-slate-700 km-juz"><?= number_format((float)$m['total_juz'], 2) ?> Juz</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="km-bar h-full bg-emerald-500 rounded-full transition-all duration-300" style="width: <?= $mPct ?>%"></div>
                                </div>
                                <div class="text-[10px] text-slate-500 truncate">
                                    📍 <span class="km-pos font-semibold text-slate-700"><?= e($m['posisi_terakhir']) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Filter Anggota & Jenis untuk Riwayat Grup -->
            <?php if (!empty($ketuaMembers)): ?>
                <div class="space-y-2 pt-1">
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                        <button type="button" onclick="setKetuaMemberFilter('all')" id="chip-km-all"
                                class="chip-km px-3 py-1 rounded-full text-[11px] font-bold bg-slate-900 text-white shrink-0 cursor-pointer">
                            Semua Anggota
                        </button>
                        <?php foreach ($ketuaMembers as $m): ?>
                            <button type="button" onclick="setKetuaMemberFilter('<?= (int)$m['pegawai_id'] ?>')" id="chip-km-<?= (int)$m['pegawai_id'] ?>"
                                    class="chip-km px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">
                                <?= e(explode(',', $m['nama'])[0]) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                        <button type="button" onclick="setKetuaJenisFilter('all')" id="chip-kj-all"
                                class="chip-kj px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-600 text-white shrink-0 cursor-pointer">Semua Jenis</button>
                        <button type="button" onclick="setKetuaJenisFilter('Ziyadah')" id="chip-kj-Ziyadah"
                                class="chip-kj px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">Ziyadah</button>
                        <button type="button" onclick="setKetuaJenisFilter('Murajaah')" id="chip-kj-Murajaah"
                                class="chip-kj px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">Muraja'ah</button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Riwayat Setoran Anggota Grup -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1 text-xs">
                    <h3 class="font-bold text-slate-800">Riwayat Setoran Anggota</h3>
                    <span id="ketua-hf-count" class="text-[10px] text-slate-400 font-semibold"><?= count($ketuaRecords) ?> Setoran</span>
                </div>

                <div id="ketua-hf-list" class="space-y-2.5">
                    <?php if (empty($ketuaRecords)): ?>
                        <div id="ketua-hf-empty" class="bg-white rounded-3xl p-8 text-center shadow-sm border border-slate-100">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 text-xl">📖</div>
                            <h4 class="font-bold text-sm text-slate-800">Belum Ada Setoran Anggota</h4>
                            <p class="text-xs text-slate-500 mt-1">Klik <strong>+ Input</strong> pada salah satu anggota grup di atas untuk mencatat setoran hafalannya.</p>
                        </div>
                    <?php else: foreach ($ketuaRecords as $r): ?>
                        <div class="ketua-hf-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2"
                             data-jenis="<?= e($r['jenis_setoran']) ?>"
                             data-member="<?= (int)$r['pegawai_id'] ?>">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            👤 <?= e($r['pegawai_nama'] ?? '-') ?>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $r['jenis_setoran'] === 'Ziyadah' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200' ?>">
                                            <?= e($r['jenis_setoran']) ?>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800">
                                            <?= e($r['nilai_predikat']) ?>
                                        </span>
                                    </div>
                                    <h4 class="font-black text-slate-900 text-xs">Juz <?= (int)$r['juz'] ?> • QS. <?= e($r['surah']) ?> (Ayat <?= (int)$r['ayat_mulai'] ?>–<?= (int)$r['ayat_selesai'] ?>)</h4>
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
    <?php endif; ?>

    <!-- ==================== PANEL PROGRES & RIWAYAT PRIBADI ==================== -->
    <div id="panel-hf-saya" class="space-y-3.5 <?= $isKetua ? 'hidden' : '' ?>">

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

        <!-- 3. Info Keanggotaan Grup & Aturan Input -->
        <?php if ($memberGroupInfo): ?>
            <div class="bg-amber-50 border border-amber-200 rounded-3xl p-3.5 flex items-start gap-3">
                <div class="w-9 h-9 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 text-base">👑</div>
                <div class="text-xs text-amber-950 leading-relaxed">
                    <div class="font-black">Grup: <?= e($memberGroupInfo['nama_grup']) ?></div>
                    <p class="text-[11px] text-amber-800 mt-0.5">
                        Ketua Grup Anda: <strong><?= e($memberGroupInfo['ketua_nama']) ?></strong>. Input setoran hafalan Anda melalui aplikasi dicatat langsung oleh Ketua Grup Anda.
                    </p>
                </div>
            </div>
        <?php elseif (!$isKetua): ?>
            <div class="bg-slate-50 border border-slate-200 rounded-3xl p-3.5 flex items-start gap-3">
                <div class="w-9 h-9 rounded-2xl bg-slate-200/70 text-slate-600 flex items-center justify-center shrink-0 text-base">ℹ️</div>
                <div class="text-xs text-slate-700 leading-relaxed">
                    <div class="font-black text-slate-800">Input Hafalan Khusus Ketua Grup</div>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Anda belum tergabung atau belum ditunjuk sebagai Ketua Grup Qur'an. Penginputan setoran hafalan di aplikasi hanya tersedia bagi Ketua Grup yang ditetapkan Admin.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <!-- 4. Filter Jenis Chips (Riwayat Pribadi) -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button type="button" onclick="setMobHfFilter('all')" id="chip-hf-all" class="chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-600 text-white shrink-0 cursor-pointer">Semua</button>
            <button type="button" onclick="setMobHfFilter('Ziyadah')" id="chip-hf-Ziyadah" class="chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">Ziyadah (Baru)</button>
            <button type="button" onclick="setMobHfFilter('Murajaah')" id="chip-hf-Murajaah" class="chip-hf px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer">Muraja'ah</button>
        </div>

        <!-- 5. Riwayat Setoran Pribadi (Read-Only) -->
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
                        <p class="text-xs text-slate-500 mt-1">Riwayat setoran hafalan Anda yang diinput oleh Ketua Grup atau Admin akan tampil otomatis di sini.</p>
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
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const HF_SURAHS = <?= $surahJson ?>;
const HF_IS_KETUA = <?= $isKetua ? 'true' : 'false' ?>;
const HF_GURU_NAMA = <?= json_encode($guruNamaStr, JSON_UNESCAPED_UNICODE) ?>;
let HF_KETUA_MEMBERS = <?= $ketuaMembersJson ?>;
const HF_SUBMIT_URL = <?= json_encode(url('mobile/hafalan-quran/submit')) ?>;
const HF_DELETE_URL = <?= json_encode(url('mobile/hafalan-quran/delete')) ?>;

let activeKetuaMemberFilter = 'all';
let activeKetuaJenisFilter = 'all';

function hfEsc(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}

function switchHfMainTab(tab) {
    const pGrup = document.getElementById('panel-hf-grup');
    const pSaya = document.getElementById('panel-hf-saya');
    const bGrup = document.getElementById('seg-btn-grup');
    const bSaya = document.getElementById('seg-btn-saya');
    if (!pGrup || !pSaya) return;

    if (tab === 'grup') {
        pGrup.classList.remove('hidden');
        pSaya.classList.add('hidden');
        bGrup.className = 'py-2 px-3 rounded-xl text-xs font-black bg-white text-emerald-700 shadow-xs transition cursor-pointer';
        bSaya.className = 'py-2 px-3 rounded-xl text-xs font-bold text-slate-500 transition cursor-pointer';
    } else {
        pGrup.classList.add('hidden');
        pSaya.classList.remove('hidden');
        bSaya.className = 'py-2 px-3 rounded-xl text-xs font-black bg-white text-emerald-700 shadow-xs transition cursor-pointer';
        bGrup.className = 'py-2 px-3 rounded-xl text-xs font-bold text-slate-500 transition cursor-pointer';
    }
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

function setKetuaMemberFilter(memberId) {
    activeKetuaMemberFilter = String(memberId);
    document.querySelectorAll('.chip-km').forEach(b => {
        b.className = 'chip-km px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer';
    });
    const act = document.getElementById('chip-km-' + activeKetuaMemberFilter);
    if (act) act.className = 'chip-km px-3 py-1 rounded-full text-[11px] font-bold bg-slate-900 text-white shrink-0 cursor-pointer';
    applyKetuaRecordFilters();
}

function setKetuaJenisFilter(jenis) {
    activeKetuaJenisFilter = jenis;
    document.querySelectorAll('.chip-kj').forEach(b => {
        b.className = 'chip-kj px-3 py-1 rounded-full text-[11px] font-bold bg-white text-slate-600 border border-slate-200 shrink-0 cursor-pointer';
    });
    const act = document.getElementById('chip-kj-' + jenis);
    if (act) act.className = 'chip-kj px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-600 text-white shrink-0 cursor-pointer';
    applyKetuaRecordFilters();
}

function applyKetuaRecordFilters() {
    let vis = 0;
    document.querySelectorAll('.ketua-hf-card').forEach(card => {
        const m = card.getAttribute('data-member') || '';
        const j = card.getAttribute('data-jenis') || '';
        const okM = activeKetuaMemberFilter === 'all' || m === activeKetuaMemberFilter;
        const okJ = activeKetuaJenisFilter === 'all' || j === activeKetuaJenisFilter;
        if (okM && okJ) {
            card.classList.remove('hidden');
            vis++;
        } else {
            card.classList.add('hidden');
        }
    });
    const c = document.getElementById('ketua-hf-count');
    if (c) c.textContent = `${vis} Setoran`;
}

function updateKetuaMembersUI(members) {
    if (!Array.isArray(members)) return;
    HF_KETUA_MEMBERS = members;
    members.forEach(m => {
        const card = document.querySelector(`.ketua-member-card[data-member-id="${m.pegawai_id}"]`);
        if (!card) return;
        const bln = card.querySelector('.km-bln');
        const juz = card.querySelector('.km-juz');
        const bar = card.querySelector('.km-bar');
        const pos = card.querySelector('.km-pos');
        const pct = m.target_bulan_hal > 0 ? Math.min(100, Math.round((m.hal_bulan_ini / m.target_bulan_hal) * 100)) : 0;
        if (bln) bln.textContent = Number(m.hal_bulan_ini || 0).toFixed(1);
        if (juz) juz.textContent = `${Number(m.total_juz || 0).toFixed(2)} Juz`;
        if (bar) bar.style.width = `${pct}%`;
        if (pos) pos.textContent = m.posisi_terakhir || 'Belum ada setoran Ziyadah';
    });
}

function syncTahapFromSelectedMember() {
    const sel = document.getElementById('hf-in-member');
    const tahapEl = document.getElementById('hf-in-tahap');
    if (!sel || !tahapEl) return;
    const opt = sel.options[sel.selectedIndex];
    const st = opt ? opt.getAttribute('data-status') : '';
    if (st) tahapEl.value = st;
}

function openMobHafalanModal(preselectMemberId = 0) {
    if (!HF_IS_KETUA || !HF_KETUA_MEMBERS.length) {
        AndroidUI.toast('Hanya Ketua Grup Qur\'an dengan anggota aktif yang dapat menginput setoran.', 'error');
        return;
    }

    const today = new Date().toISOString().slice(0, 10);
    const surahOpts = HF_SURAHS.map((s, i) => `<option value="${hfEsc(s)}">${i + 1}. ${hfEsc(s)}</option>`).join('');
    const targetId = Number(preselectMemberId || (HF_KETUA_MEMBERS[0]?.pegawai_id || 0));
    const targetMember = HF_KETUA_MEMBERS.find(m => Number(m.pegawai_id) === targetId) || HF_KETUA_MEMBERS[0];
    const defaultStatus = targetMember ? targetMember.status : 'Tetap';

    const memberOpts = HF_KETUA_MEMBERS.map(m =>
        `<option value="${m.pegawai_id}" data-status="${hfEsc(m.status)}" ${Number(m.pegawai_id) === targetId ? 'selected' : ''}>${hfEsc(m.nama)} (${hfEsc(m.nama_grup)} • ${hfEsc(m.status)})</option>`
    ).join('');

    AndroidUI.bottomSheet({
        title: 'Input Setoran Hafalan Anggota',
        subtitle: 'Tercatat atas nama Ketua Grup & tersinkron ke Web Admin',
        icon: '📖',
        iconBg: 'bg-emerald-100 text-emerald-700',
        content: `
            <div class="space-y-3 pt-1 text-left">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Anggota Grup <span class="text-rose-500">*</span></label>
                    <select id="hf-in-member" onchange="syncTahapFromSelectedMember()" class="w-full px-3 py-2.5 text-xs bg-emerald-50 rounded-2xl border border-emerald-200 font-black text-emerald-900">
                        ${memberOpts}
                    </select>
                </div>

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
                            <option value="Training" ${defaultStatus === 'Training' ? 'selected' : ''}>Training</option>
                            <option value="Kontrak" ${defaultStatus === 'Kontrak' ? 'selected' : ''}>Kontrak</option>
                            <option value="Tetap" ${defaultStatus === 'Tetap' ? 'selected' : ''}>Tetap</option>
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
                        <label class="block text-xs font-bold text-slate-700 mb-1">Penyimak</label>
                        <input type="text" id="hf-in-penyimak" value="${hfEsc(HF_GURU_NAMA)}" placeholder="Nama penyimak..." class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200 font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                    <textarea id="hf-in-catatan" rows="2" placeholder="Catatan tajwid / kelancaran..." class="w-full px-3 py-2 text-xs bg-slate-50 rounded-2xl border border-slate-200"></textarea>
                </div>

                <button type="button" onclick="submitMobHafalan(this)" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-2xl shadow-lg shadow-emerald-600/25 cursor-pointer">
                    Simpan Setoran Hafalan Anggota
                </button>
            </div>
        `
    });
}

async function submitMobHafalan(btn) {
    const memberId = document.getElementById('hf-in-member')?.value || '';
    if (!memberId) {
        AndroidUI.toast('Pilih anggota grup terlebih dahulu.', 'error');
        return;
    }

    const fd = new FormData();
    fd.append('pegawai_id', memberId);
    fd.append('tanggal', document.getElementById('hf-in-tanggal')?.value || '');
    fd.append('jenis_setoran', document.getElementById('hf-in-jenis')?.value || 'Ziyadah');
    fd.append('tahap_status', document.getElementById('hf-in-tahap')?.value || 'Tetap');
    fd.append('juz', document.getElementById('hf-in-juz')?.value || '30');
    fd.append('surah', document.getElementById('hf-in-surah')?.value || '');
    fd.append('ayat_mulai', document.getElementById('hf-in-am')?.value || '1');
    fd.append('ayat_selesai', document.getElementById('hf-in-as')?.value || '10');
    fd.append('jumlah_baris', document.getElementById('hf-in-baris')?.value || '15');
    fd.append('jumlah_halaman', document.getElementById('hf-in-hal')?.value || '1');
    fd.append('nilai_predikat', document.getElementById('hf-in-pred')?.value || 'Jayyid Jiddan');
    fd.append('penyimak', document.getElementById('hf-in-penyimak')?.value.trim() || HF_GURU_NAMA);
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
        updateKetuaMembersUI(json.members);

        const rec = json.record;
        document.getElementById('ketua-hf-empty')?.remove();
        const list = document.getElementById('ketua-hf-list');
        if (list) {
            const card = document.createElement('div');
            card.className = 'ketua-hf-card bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-2';
            card.setAttribute('data-jenis', rec.jenis_setoran);
            card.setAttribute('data-member', String(rec.pegawai_id));
            card.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap mb-1">
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-black bg-indigo-50 text-indigo-700 border border-indigo-200">👤 ${hfEsc(rec.pegawai_nama)}</span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold ${rec.jenis_setoran === 'Ziyadah' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200'}">${hfEsc(rec.jenis_setoran)}</span>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800">${hfEsc(rec.nilai_predikat)}</span>
                        </div>
                        <h4 class="font-black text-slate-900 text-xs">Juz ${rec.juz} • QS. ${hfEsc(rec.surah)} (Ayat ${rec.ayat_mulai}–${rec.ayat_selesai})</h4>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-black text-emerald-700">${Number(rec.jumlah_halaman).toFixed(2)}</div>
                        <div class="text-[9.5px] text-slate-400">Halaman</div>
                    </div>
                </div>
                ${(rec.penyimak || rec.catatan) ? `<div class="bg-slate-50 rounded-2xl px-3 py-2 text-[11px] text-slate-600 space-y-0.5">${rec.penyimak ? `<div>Penyimak: <strong class="text-slate-800">${hfEsc(rec.penyimak)}</strong></div>` : ''}${rec.catatan ? `<div class="italic">"${hfEsc(rec.catatan)}"</div>` : ''}</div>` : ''}
                <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-50 gap-2">
                    <span class="truncate">${hfEsc(rec.tanggal)} • Diinput: <strong class="text-slate-600">${hfEsc(rec.penginput || HF_GURU_NAMA)}</strong> (📱 Mobile)</span>
                    <button type="button" onclick="deleteMobHafalan(${rec.id}, this)" class="text-rose-500 font-bold cursor-pointer shrink-0">Hapus</button>
                </div>
            `;
            list.prepend(card);
            applyKetuaRecordFilters();
        }

        AndroidUI.success({
            title: 'Setoran Anggota Tercatat! 📖✓',
            subtitle: 'Tersinkron ke Kelola Qur\'an Pegawai',
            message: `Hafalan <strong>${hfEsc(rec.pegawai_nama)}</strong> (QS. ${hfEsc(rec.surah)}, ${rec.jumlah_halaman} hal) berhasil disimpan.`,
            buttonText: 'Tutup'
        });
    } catch (e) {
        AndroidUI.resetButton(btn);
        AndroidUI.toast('Kesalahan jaringan: ' + e.message, 'error');
    }
}

async function deleteMobHafalan(id, btnEl) {
    if (!confirm('Hapus catatan setoran hafalan anggota ini?')) return;
    try {
        const fd = new FormData();
        fd.append('id', String(id));
        const res = await fetch(HF_DELETE_URL, { method: 'POST', body: fd });
        const json = await res.json();
        if (!json.success) {
            AndroidUI.toast(json.message || 'Gagal menghapus.', 'error');
            return;
        }
        btnEl?.closest('.ketua-hf-card')?.remove();
        updateKetuaMembersUI(json.members);
        applyKetuaRecordFilters();
        AndroidUI.toast('Setoran hafalan anggota dihapus.', 'success');
    } catch (e) {
        AndroidUI.toast('Gagal menghapus: ' + e.message, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();
    if (HF_IS_KETUA && HF_KETUA_MEMBERS.length && new URLSearchParams(window.location.search).get('open_input') === '1') {
        setTimeout(() => openMobHafalanModal(), 200);
    }
});
</script>
