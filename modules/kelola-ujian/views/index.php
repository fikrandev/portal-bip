<?php
/**
 * Modul Kelola Ujian — Tampilan Utama Multi-Tab
 * Tabs: dashboard | grup | ujian | penilai_quran | nilai
 */
$st = $dashboardStats ?? [];
$canCreate = !empty($access['can_create']);
$canUpdate = !empty($access['can_update']);
$canDelete = !empty($access['can_delete']);
$canNilai  = !empty($access['can_nilai']);
$canCetak  = !empty($access['can_cetak']);
$assignedQuran = $access['assigned_quran'] ?? [];
?>

<div class="space-y-6">

    <!-- Header Banner & Quick Action Buttons -->
    <div class="bg-gradient-to-r from-indigo-700 via-primary-700 to-violet-700 rounded-3xl p-5 sm:p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-bold text-indigo-100 mb-1.5">
                <span>📝</span> Sistem Ujian Sekolah, Ujian Qur'an &amp; CBT Portal BIP
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight"><?= e($pageTitle) ?></h1>
            <p class="text-xs sm:text-sm text-indigo-100/90 mt-0.5">
                Buat Grup Ujian, atur Token &amp; Link Login Siswa, tunjuk Penilai Ujian Qur'an, reset password peserta, dan pantau rekap nilai real-time.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <?php if ($canCreate): ?>
                <button type="button" onclick="openGrupModal()" class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-extrabold cursor-pointer transition-all">
                    📁 + Buat Grup Ujian
                </button>
                <button type="button" onclick="openUjianModal()" class="px-4 py-2.5 rounded-xl bg-white text-indigo-700 hover:bg-indigo-50 text-xs font-extrabold shadow-md cursor-pointer transition-all">
                    📝 + Buat Ujian Baru
                </button>
            <?php endif; ?>
            <a href="<?= url('ujian') ?>" target="_blank" class="px-3.5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-sm transition-all">
                🎓 Portal Login Siswa ↗
            </a>
        </div>
    </div>

    <!-- Banner Tugas Penilai Qur'an (jika akun ini ditunjuk sebagai Penilai Ujian Qur'an) -->
    <?php if (!empty($assignedQuran)): ?>
        <div class="bg-gradient-to-r from-emerald-50 via-teal-50 to-white border-2 border-emerald-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg shrink-0">📖</div>
                <div>
                    <h3 class="text-sm font-extrabold text-emerald-950">Anda Ditunjuk Sebagai Penilai Ujian Qur'an (<?= count($assignedQuran) ?> Ujian Aktif)</h3>
                    <p class="text-xs text-emerald-800 mt-0.5">Klik tombol di samping untuk langsung membuka lembar penilaian Kelancaran, Tajwid &amp; Fashahah siswa.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <?php foreach (array_slice($assignedQuran, 0, 2) as $aq): ?>
                    <a href="<?= url('kelola-ujian/nilai-quran/' . (int)$aq['id']) ?>" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition-all">
                        ✍️ Menilai: <?= e(mb_strimwidth((string)$aq['judul'], 0, 26, '...')) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- TAB 1: DASHBOARD UJIAN                                                -->
    <!-- ===================================================================== -->
    <?php if ($tab === 'dashboard'): ?>
        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Grup Ujian</div>
                <div class="text-2xl font-black text-slate-900 mt-1"><?= (int)($st['total_grup'] ?? 0) ?></div>
                <div class="text-[11px] text-emerald-600 font-semibold mt-0.5"><?= (int)($st['grup_aktif'] ?? 0) ?> grup aktif</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Sesi Ujian</div>
                <div class="text-2xl font-black text-indigo-700 mt-1"><?= (int)($st['total_ujian'] ?? 0) ?></div>
                <div class="text-[11px] text-indigo-600 font-semibold mt-0.5"><?= (int)($st['ujian_aktif'] ?? 0) ?> aktif • <?= (int)($st['ujian_quran'] ?? 0) ?> Qur'an</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Total Peserta</div>
                <div class="text-2xl font-black text-sky-700 mt-1"><?= (int)($st['total_peserta'] ?? 0) ?></div>
                <div class="text-[11px] text-slate-500 font-medium mt-0.5">Terdaftar di ujian</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Sudah Dinilai</div>
                <div class="text-2xl font-black text-emerald-700 mt-1"><?= (int)($st['total_dinilai'] ?? 0) ?></div>
                <div class="text-[11px] text-emerald-600 font-semibold mt-0.5"><?= (int)($st['lulus_count'] ?? 0) ?> siswa tuntas</div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs col-span-2 lg:col-span-1">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Rata-Rata Nilai</div>
                <div class="text-2xl font-black text-amber-600 mt-1"><?= number_format((float)($st['rata_nilai'] ?? 0), 1) ?></div>
                <div class="text-[11px] text-slate-500 font-medium mt-0.5">Seluruh ujian dinilai</div>
            </div>
        </div>

        <!-- Ringkasan Kategori & Ujian Terbaru -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Grup Ujian Terbaru -->
            <div class="lg:col-span-5 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">📁 Grup Ujian Terbaru</h3>
                    <a href="<?= url('kelola-ujian?tab=grup') ?>" class="text-xs font-bold text-primary-600 hover:underline">Lihat Semua →</a>
                </div>
                <?php if (empty($allGrupOptions)): ?>
                    <div class="p-6 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-2">
                        <p class="text-xs font-bold text-slate-600">Belum ada Grup Ujian</p>
                        <p class="text-[11px] text-slate-400">Langkah pertama: buat Grup Ujian (misal Ujian Sekolah, Ujian Qur'an, STS/SAS).</p>
                        <?php if ($canCreate): ?>
                            <button type="button" onclick="openGrupModal()" class="px-3.5 py-2 rounded-xl bg-primary-600 text-white text-xs font-bold cursor-pointer">+ Buat Grup Pertama</button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach (array_slice($allGrupOptions, 0, 5) as $g): ?>
                            <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 hover:bg-primary-50/40 transition-colors flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold <?= stripos((string)$g['kategori'], 'qur') !== false ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' ?>">
                                            <?= e($g['kategori']) ?>
                                        </span>
                                        <span class="text-[10px] font-bold text-slate-400"><?= e($g['unit']) ?></span>
                                    </div>
                                    <div class="text-xs font-extrabold text-slate-800 truncate mt-1"><?= e($g['nama_grup']) ?></div>
                                    <div class="text-[10.5px] text-slate-500"><?= (int)$g['total_ujian'] ?> ujian • <?= (int)$g['total_peserta'] ?> peserta</div>
                                </div>
                                <a href="<?= url('kelola-ujian?tab=ujian&grup_id=' . (int)$g['id']) ?>" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-primary-700 hover:bg-primary-600 hover:text-white shrink-0 transition-colors">
                                    Buka →
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sesi Ujian Aktif + Token & Link Cepat -->
            <div class="lg:col-span-7 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">⚡ Sesi Ujian &amp; Token Aktif</h3>
                    <a href="<?= url('kelola-ujian?tab=ujian') ?>" class="text-xs font-bold text-primary-600 hover:underline">Kelola Ujian →</a>
                </div>
                <?php if (empty($allUjianOptions)): ?>
                    <div class="p-6 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-2">
                        <p class="text-xs font-bold text-slate-600">Belum ada sesi ujian</p>
                        <p class="text-[11px] text-slate-400">Buat Grup Ujian terlebih dahulu lalu klik <strong>+ Buat Ujian Baru</strong>.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach (array_slice($allUjianOptions, 0, 5) as $u):
                            $linkUjian = url('ujian/' . rawurlencode((string)$u['kode_ujian']));
                            $isQuran = ($u['mode_ujian'] === 'quran');
                        ?>
                            <div class="p-3.5 rounded-xl border border-slate-200/80 bg-white space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold <?= $isQuran ? 'bg-emerald-100 text-emerald-800' : ($u['mode_ujian'] === 'link' ? 'bg-sky-100 text-sky-800' : 'bg-indigo-100 text-indigo-800') ?>">
                                                <?= $isQuran ? '📖 Ujian Qur\'an' : ($u['mode_ujian'] === 'link' ? '🔗 Link Ujian' : '💻 CBT Online') ?>
                                            </span>
                                            <span class="text-[10.5px] font-bold text-slate-500"><?= e($u['nama_grup']) ?></span>
                                        </div>
                                        <div class="text-sm font-extrabold text-slate-900 mt-1 truncate"><?= e($u['judul']) ?></div>
                                    </div>
                                    <?php if ($isQuran): ?>
                                        <a href="<?= url('kelola-ujian/nilai-quran/' . (int)$u['id']) ?>" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-extrabold shrink-0">
                                            ✍️ Menilai
                                        </a>
                                    <?php else: ?>
                                        <div class="text-right shrink-0">
                                            <div class="text-[9.5px] font-bold text-slate-400 uppercase">Token</div>
                                            <div class="px-2.5 py-0.5 rounded-lg bg-amber-100 text-amber-900 font-mono font-black text-xs tracking-widest border border-amber-300">
                                                <?= e($u['token_ujian']) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                                    <span class="text-slate-500">👥 <?= (int)$u['total_peserta'] ?> peserta • ✅ <?= (int)$u['total_dinilai'] ?> dinilai • Rata: <strong><?= number_format((float)$u['rata_nilai'], 1) ?></strong></span>
                                    <?php if (!$isQuran): ?>
                                        <button type="button" onclick="copyText('<?= e($linkUjian) ?>', this)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-primary-600 hover:text-white text-slate-700 font-bold text-[10.5px] cursor-pointer transition-colors">
                                            📋 Salin Link Ujian
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- ===================================================================== -->
    <!-- TAB 2: GRUP UJIAN                                                     -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'grup'): ?>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="<?= url('kelola-ujian') ?>" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="grup">
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari nama grup ujian..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium w-56">
                <select name="kategori" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                    <option value="">Semua Kategori</option>
                    <?php foreach (UjianModel::KATEGORI_LIST as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $filters['kategori'] === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-primary-600 text-white text-xs font-bold cursor-pointer">Filter</button>
            </form>
            <?php if ($canCreate): ?>
                <button type="button" onclick="openGrupModal()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer">
                    📁 + Buat Grup Ujian
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($grupList)): ?>
            <div class="bg-white rounded-2xl p-10 text-center border border-dashed border-slate-300 space-y-2">
                <div class="text-3xl">📁</div>
                <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Grup Ujian</h3>
                <p class="text-xs text-slate-500">Buat Grup Ujian terlebih dahulu (contoh: Ujian Sekolah SD, Ujian Qur'an Semester Ganjil, STS/SAS).</p>
                <?php if ($canCreate): ?>
                    <button type="button" onclick="openGrupModal()" class="mt-2 px-4 py-2.5 rounded-xl bg-primary-600 text-white text-xs font-bold cursor-pointer">+ Buat Grup Ujian Sekarang</button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <?php foreach ($grupList as $g):
                    $isQ = stripos((string)$g['kategori'], 'qur') !== false;
                ?>
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold <?= $isQ ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' ?>">
                                    <?= $isQ ? '📖 ' : '📝 ' ?><?= e($g['kategori']) ?>
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $g['status'] === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600' ?>">
                                    <?= e($g['status']) ?>
                                </span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 leading-snug"><?= e($g['nama_grup']) ?></h3>
                            <p class="text-xs text-slate-500">
                                🏫 <?= e($g['unit']) ?> • <?= e($g['nama_tahun'] ?: ($activeTahun['nama_tahun'] ?? 'TA Aktif')) ?>
                            </p>
                            <?php if (!empty($g['tanggal_mulai'])): ?>
                                <p class="text-[11px] text-slate-400">📅 <?= date('d M Y', strtotime((string)$g['tanggal_mulai'])) ?><?= !empty($g['tanggal_selesai']) ? ' s.d. ' . date('d M Y', strtotime((string)$g['tanggal_selesai'])) : '' ?></p>
                            <?php endif; ?>
                            <?php if (!empty($g['deskripsi'])): ?>
                                <p class="text-xs text-slate-600 bg-slate-50 rounded-xl p-2.5 border border-slate-100"><?= e($g['deskripsi']) ?></p>
                            <?php endif; ?>
                            <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                                <div class="bg-slate-50 rounded-xl p-2 border border-slate-100">
                                    <div class="text-sm font-black text-indigo-700"><?= (int)$g['total_ujian'] ?></div>
                                    <div class="text-[10px] text-slate-500 font-semibold">Ujian</div>
                                </div>
                                <div class="bg-slate-50 rounded-xl p-2 border border-slate-100">
                                    <div class="text-sm font-black text-sky-700"><?= (int)$g['total_peserta'] ?></div>
                                    <div class="text-[10px] text-slate-500 font-semibold">Peserta</div>
                                </div>
                                <div class="bg-slate-50 rounded-xl p-2 border border-slate-100">
                                    <div class="text-sm font-black text-emerald-700"><?= (int)$g['total_dinilai'] ?></div>
                                    <div class="text-[10px] text-slate-500 font-semibold">Dinilai</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                            <div class="flex items-center gap-1.5">
                                <a href="<?= url('kelola-ujian?tab=ujian&grup_id=' . (int)$g['id']) ?>" class="px-3 py-1.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-[11px] font-bold">
                                    Lihat Ujian
                                </a>
                                <?php if ($canCreate): ?>
                                    <button type="button" onclick="openUjianModal(null, <?= (int)$g['id'] ?>, <?= $isQ ? "'quran'" : "'cbt'" ?>)" class="px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-bold cursor-pointer">
                                        + Ujian
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-1">
                                <?php if ($canUpdate || $canCreate): ?>
                                    <button type="button" onclick='openGrupModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, "UTF-8") ?>)' class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">Edit</button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST" action="<?= url('kelola-ujian/grup/delete') ?>" onsubmit="return confirm('Hapus grup ini beserta seluruh sesi ujian & nilainya?');">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-bold cursor-pointer">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- TAB 3: DAFTAR & BUAT UJIAN (TOKEN, LINK, PESERTA, SOAL, PENILAI)      -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'ujian'): ?>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="<?= url('kelola-ujian') ?>" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="ujian">
                <select name="grup_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                    <option value="">Semua Grup Ujian</option>
                    <?php foreach ($allGrupOptions as $ag): ?>
                        <option value="<?= (int)$ag['id'] ?>" <?= $filters['grup_id'] === (int)$ag['id'] ? 'selected' : '' ?>>[<?= e($ag['kategori']) ?>] <?= e($ag['nama_grup']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="mode_ujian" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                    <option value="">Semua Mode</option>
                    <option value="cbt" <?= $filters['mode_ujian'] === 'cbt' ? 'selected' : '' ?>>CBT Bank Soal</option>
                    <option value="link" <?= $filters['mode_ujian'] === 'link' ? 'selected' : '' ?>>Link Ujian Langsung</option>
                    <option value="quran" <?= $filters['mode_ujian'] === 'quran' ? 'selected' : '' ?>>Ujian Qur'an</option>
                </select>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari judul / kode ujian..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium w-48">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-primary-600 text-white text-xs font-bold cursor-pointer">Filter</button>
            </form>
            <?php if ($canCreate): ?>
                <button type="button" onclick="openUjianModal(null, <?= (int)$filters['grup_id'] ?>)" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer">
                    📝 + Buat Ujian Baru
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($ujianList)): ?>
            <div class="bg-white rounded-2xl p-10 text-center border border-dashed border-slate-300 space-y-2">
                <div class="text-3xl">📝</div>
                <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Sesi Ujian</h3>
                <p class="text-xs text-slate-500">Pastikan Anda sudah membuat Grup Ujian terlebih dahulu, lalu buat sesi ujian di dalam grup tersebut.</p>
                <?php if ($canCreate): ?>
                    <div class="flex items-center justify-center gap-2 pt-2">
                        <button type="button" onclick="openGrupModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-800 text-xs font-bold cursor-pointer">📁 Buat Grup</button>
                        <button type="button" onclick="openUjianModal()" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold cursor-pointer">📝 Buat Ujian</button>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($ujianList as $u):
                    $isQ = ($u['mode_ujian'] === 'quran');
                    $isLink = ($u['mode_ujian'] === 'link');
                    $linkSiswa = url('ujian/' . rawurlencode((string)$u['kode_ujian']));
                ?>
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-3.5">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold <?= $isQ ? 'bg-emerald-100 text-emerald-800' : ($isLink ? 'bg-sky-100 text-sky-800' : 'bg-indigo-100 text-indigo-800') ?>">
                                        <?= $isQ ? '📖 Ujian Qur\'an' : ($isLink ? '🔗 Link Ujian Langsung' : '💻 CBT Bank Soal') ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700"><?= e($u['nama_grup']) ?></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $u['status'] === 'Aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700' ?>">
                                        <?= e($u['status']) ?>
                                    </span>
                                    <span class="text-[10.5px] font-mono font-bold text-slate-400">Kode: <?= e($u['kode_ujian']) ?></span>
                                </div>
                                <h3 class="text-base font-extrabold text-slate-900"><?= e($u['judul']) ?></h3>
                                <div class="text-xs text-slate-500 flex flex-wrap gap-x-4 gap-y-1">
                                    <span>📚 <?= e($u['mata_pelajaran'] ?: '-') ?></span>
                                    <span>📅 <?= e($u['tanggal_ujian'] ? date('d M Y', strtotime((string)$u['tanggal_ujian'])) : '-') ?> (<?= e(substr((string)$u['waktu_mulai'], 0, 5)) ?>–<?= e(substr((string)$u['waktu_selesai'], 0, 5)) ?>)</span>
                                    <span>⏱️ <?= (int)$u['durasi_menit'] ?> menit</span>
                                    <span>🎯 KKM: <?= (float)$u['kkm'] ?></span>
                                </div>
                                <?php if (!empty($u['target_kelas'])): ?>
                                    <div class="flex items-center gap-1 flex-wrap pt-0.5">
                                        <span class="text-[10.5px] font-bold text-slate-400">Kelas:</span>
                                        <?php foreach ($u['target_kelas'] as $kl): ?>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10.5px] font-bold"><?= e($kl) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($isQ && !empty($u['penilai_list'])): ?>
                                    <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
                                        <span class="text-[10.5px] font-bold text-emerald-700">👨‍🏫 Penilai Qur'an:</span>
                                        <?php foreach ($u['penilai_list'] as $pn): ?>
                                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10.5px] font-bold"><?= e($pn['nama']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Token & Link Ujian Box (untuk CBT / Link) -->
                            <?php if (!$isQ): ?>
                                <div class="bg-amber-50/80 border border-amber-200 rounded-2xl p-3 space-y-2 shrink-0 min-w-[240px]">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <div class="text-[10px] font-bold text-amber-800 uppercase">Token Ujian <?= !empty($u['wajib_token']) ? '(Wajib)' : '(Opsional)' ?></div>
                                            <div class="font-mono font-black text-lg text-amber-950 tracking-widest leading-tight"><?= e($u['token_ujian']) ?></div>
                                        </div>
                                        <?php if ($canUpdate || $canCreate): ?>
                                            <form method="POST" action="<?= url('kelola-ujian/ujian/refresh-token') ?>">
                                                <?= CSRF::field() ?>
                                                <input type="hidden" name="ujian_id" value="<?= (int)$u['id'] ?>">
                                                <input type="hidden" name="return_tab" value="ujian">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[10.5px] font-bold cursor-pointer">🔄 Ganti Token</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" readonly value="<?= e($linkSiswa) ?>" class="flex-1 px-2 py-1 rounded-lg bg-white border border-amber-200 text-[10.5px] font-mono text-slate-700 min-w-0">
                                        <button type="button" onclick="copyText('<?= e($linkSiswa) ?>', this)" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[10.5px] font-bold cursor-pointer shrink-0">Salin</button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Action Bar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if ($isQ): ?>
                                    <a href="<?= url('kelola-ujian/nilai-quran/' . (int)$u['id']) ?>" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs">
                                        ✍️ Buka Lembar Menilai Qur'an (<?= (int)$u['total_dinilai'] ?>/<?= (int)$u['total_peserta'] ?>)
                                    </a>
                                <?php else: ?>
                                    <?php if ($u['mode_ujian'] === 'cbt'): ?>
                                        <a href="<?= url('kelola-ujian/soal/' . (int)$u['id']) ?>" class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                                            📚 Bank Soal (<?= (int)$u['total_soal'] ?>)
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" onclick="openPesertaModal(<?= (int)$u['id'] ?>)" class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">
                                        👥 Peserta &amp; Reset Password (<?= (int)$u['total_peserta'] ?>)
                                    </button>
                                    <a href="<?= url('kelola-ujian/kartu-peserta/' . (int)$u['id']) ?>" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                                        🖨️ Cetak Kartu
                                    </a>
                                <?php endif; ?>
                                <a href="<?= url('kelola-ujian?tab=nilai&ujian_id=' . (int)$u['id']) ?>" class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                    📊 Nilai (<?= (int)$u['total_dinilai'] ?>)
                                </a>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <?php if ($canUpdate || $canCreate): ?>
                                    <button type="button" onclick='openUjianModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8") ?>)' class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">Edit</button>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST" action="<?= url('kelola-ujian/ujian/delete') ?>" onsubmit="return confirm('Hapus sesi ujian ini beserta soal, peserta & nilainya?');">
                                        <?= CSRF::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <input type="hidden" name="grup_id" value="<?= (int)$filters['grup_id'] ?>">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold cursor-pointer">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- TAB 4: PENILAIAN UJIAN QUR'AN                                         -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'penilai_quran'): ?>
        <?php if (empty($quranUjianList)): ?>
            <div class="bg-white rounded-2xl p-10 text-center border border-dashed border-emerald-300 space-y-2">
                <div class="text-3xl">📖</div>
                <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Ujian Qur'an Aktif</h3>
                <p class="text-xs text-slate-500">Buat Grup kategori <strong>Ujian Qur'an</strong>, buat sesi Ujian Qur'an, lalu pilih Guru Penilai — tombol menilai otomatis muncul di akun masing-masing penilai.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($quranUjianList as $qu):
                    $totP = (int)($qu['total_peserta'] ?? 0);
                    $totD = (int)($qu['total_dinilai'] ?? 0);
                    $pct  = $totP > 0 ? round(($totD / $totP) * 100) : 0;
                ?>
                    <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-xs flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-emerald-100 text-emerald-800">📖 <?= e($qu['nama_grup']) ?></span>
                                <span class="text-xs font-extrabold text-emerald-700"><?= $totD ?>/<?= $totP ?> dinilai (<?= $pct ?>%)</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900"><?= e($qu['judul']) ?></h3>
                            <?php if (!empty($qu['materi_quran'])): ?>
                                <p class="text-xs text-slate-600">📌 Materi: <strong><?= e($qu['materi_quran']) ?></strong></p>
                            <?php endif; ?>
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full" style="width: <?= $pct ?>%;"></div>
                            </div>
                            <?php if (!empty($qu['penilai_list'])): ?>
                                <div class="flex flex-wrap gap-1 pt-1">
                                    <?php foreach ($qu['penilai_list'] as $pn): ?>
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10.5px] font-bold">👤 <?= e($pn['nama']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <a href="<?= url('kelola-ujian/nilai-quran/' . (int)$qu['id']) ?>" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold text-center shadow-sm transition-all">
                            ✍️ Mulai Menilai Siswa →
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- TAB 5: DATA & REKAP NILAI UJIAN                                       -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'nilai'): ?>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="<?= url('kelola-ujian') ?>" class="flex flex-wrap items-center gap-2 flex-1">
                <input type="hidden" name="tab" value="nilai">
                <select name="grup_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                    <option value="">Semua Grup Ujian</option>
                    <?php foreach ($allGrupOptions as $ag): ?>
                        <option value="<?= (int)$ag['id'] ?>" <?= $filters['grup_id'] === (int)$ag['id'] ? 'selected' : '' ?>><?= e($ag['nama_grup']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="ujian_id" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                    <option value="">Semua Ujian</option>
                    <?php foreach ($allUjianOptions as $au): ?>
                        <option value="<?= (int)$au['id'] ?>" <?= $filters['ujian_id'] === (int)$au['id'] ? 'selected' : '' ?>><?= e($au['judul']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="kelas" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasOptions as $kl): ?>
                        <option value="<?= e($kl['nama_kelas']) ?>" <?= $filters['kelas'] === $kl['nama_kelas'] ? 'selected' : '' ?>><?= e($kl['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari siswa / NIS..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium w-44">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-primary-600 text-white text-xs font-bold cursor-pointer">Terapkan</button>
            </form>
            <?php if ($canCetak || $canNilai): ?>
                <a href="<?= url('kelola-ujian/export-nilai?grup_id=' . (int)$filters['grup_id'] . '&ujian_id=' . (int)$filters['ujian_id'] . '&kelas=' . urlencode($filters['kelas']) . '&q=' . urlencode($filters['q'])) ?>"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0">
                    📥 Export Excel (.xlsx)
                </a>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold text-slate-600 uppercase">
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Siswa &amp; Kelas</th>
                            <th class="py-3 px-4">Grup &amp; Ujian</th>
                            <th class="py-3 px-4 text-center">Rincian / Qur'an</th>
                            <th class="py-3 px-4 text-center">Nilai Akhir</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4">Penilai / Catatan</th>
                            <?php if ($canNilai): ?>
                                <th class="py-3 px-4 text-center">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($rekapNilaiList)): ?>
                            <tr><td colspan="8" class="py-10 text-center text-slate-400">Belum ada data peserta / nilai ujian yang cocok dengan filter.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rekapNilaiList as $i => $rn):
                                $isQRow = ($rn['mode_ujian'] === 'quran');
                                $stKel = (string)($rn['status_kelulusan'] ?? 'Belum Dinilai');
                                $stCls = $stKel === 'Lulus'
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : ($stKel === 'Mengulang' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-100 text-slate-500 border-slate-200');
                            ?>
                                <tr class="hover:bg-slate-50/80">
                                    <td class="py-3 px-4 font-mono text-slate-400"><?= $i + 1 ?></td>
                                    <td class="py-3 px-4">
                                        <div class="font-extrabold text-slate-900"><?= e($rn['nama_siswa']) ?></div>
                                        <div class="text-[11px] text-slate-500"><?= e($rn['kelas']) ?> • NIS: <?= e($rn['nis'] ?: '-') ?></div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800"><?= e($rn['judul_ujian']) ?></div>
                                        <div class="text-[10.5px] text-slate-400"><?= e($rn['nama_grup']) ?></div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($isQRow && $rn['quran_kelancaran'] !== null): ?>
                                            <div class="text-[10.5px] text-slate-600">
                                                Lancar: <strong><?= (float)$rn['quran_kelancaran'] ?></strong> •
                                                Tajwid: <strong><?= (float)$rn['quran_tajwid'] ?></strong> •
                                                Fashahah: <strong><?= (float)$rn['quran_fashahah'] ?></strong>
                                            </div>
                                            <?php if (!empty($rn['quran_materi'])): ?>
                                                <div class="text-[10px] text-emerald-700"><?= e($rn['quran_materi']) ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-[11px] text-slate-500"><?= e($rn['status_ujian']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($rn['nilai_akhir'] !== null && $stKel !== 'Belum Dinilai'): ?>
                                            <div class="text-base font-black text-indigo-700"><?= number_format((float)$rn['nilai_akhir'], 1) ?></div>
                                            <div class="text-[10px] text-slate-500"><?= e($rn['predikat'] ?? '') ?></div>
                                        <?php else: ?>
                                            <span class="text-slate-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold border <?= $stCls ?>"><?= e($stKel) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px] text-slate-600">
                                        <?php if (!empty($rn['penilai_nama'])): ?>
                                            <div class="font-bold text-slate-700">👤 <?= e($rn['penilai_nama']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($rn['catatan'])): ?>
                                            <div class="text-slate-500 italic">"<?= e($rn['catatan']) ?>"</div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canNilai): ?>
                                        <td class="py-3 px-4 text-center">
                                            <?php if ($isQRow): ?>
                                                <a href="<?= url('kelola-ujian/nilai-quran/' . (int)$rn['ujian_id']) ?>" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">Nilai Qur'an</a>
                                            <?php else: ?>
                                                <button type="button" onclick="openNilaiManualModal(<?= (int)$rn['ujian_id'] ?>, <?= (int)$rn['siswa_id'] ?>, <?= htmlspecialchars(json_encode($rn['nama_siswa']), ENT_QUOTES, 'UTF-8') ?>, <?= json_encode($rn['nilai_akhir'] !== null ? (float)$rn['nilai_akhir'] : '') ?>, <?= htmlspecialchars(json_encode($rn['catatan'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)" class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold cursor-pointer">Input/Edit</button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- ========================================================================= -->
<!-- MODAL 1: BUAT / EDIT GRUP UJIAN                                           -->
<!-- ========================================================================= -->
<div id="modalGrupUjian" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modalGrupTitle" class="text-base font-extrabold text-slate-900">📁 Buat Grup Ujian Baru</h3>
            <button type="button" onclick="closeModal('modalGrupUjian')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 font-bold cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('kelola-ujian/grup/store') ?>" class="p-6 space-y-4">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="grup_id" value="">
            <input type="hidden" name="return_tab" value="<?= e($tab === 'dashboard' ? 'grup' : $tab) ?>">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Grup Ujian <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_grup" id="grup_nama" required placeholder="Contoh: Ujian Akhir Sekolah SD 2026 / Ujian Tahfidz Qur'an"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Ujian</label>
                    <select name="kategori" id="grup_kategori" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        <?php foreach (UjianModel::KATEGORI_LIST as $kat): ?>
                            <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Unit / Jenjang</label>
                    <select name="unit" id="grup_unit" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        <?php foreach ($unitOptions as $uOpt): ?>
                            <option value="<?= e($uOpt) ?>"><?= e($uOpt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Ajaran</label>
                    <input type="hidden" name="tahun_akademik_id" id="grup_ta" value="<?= (int)($activeTahun['id'] ?? 0) ?>">
                    <div class="w-full px-3 py-2.5 rounded-xl border border-indigo-200 bg-indigo-50/70 text-xs font-bold text-indigo-900 flex items-center justify-between gap-2">
                        <span id="grup_ta_label" class="truncate"><?= e($activeTahun['nama_tahun'] ?? 'Belum diatur di Pengaturan') ?></span>
                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-700 text-[10px] font-extrabold shrink-0">Aktif</span>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                    <select name="status" id="grup_status" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        <option value="Aktif">Aktif</option>
                        <option value="Draft">Draft</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" id="grup_tgl_mulai" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" id="grup_tgl_selesai" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                <textarea name="deskripsi" id="grup_deskripsi" rows="2" placeholder="Catatan pelaksanaan grup ujian..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('modalGrupUjian')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer">💾 Simpan Grup</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 2: BUAT / EDIT SESI UJIAN (DI DALAM GRUP)                           -->
<!-- ========================================================================= -->
<div id="modalSesiUjian" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full max-h-[92vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
            <h3 id="modalUjianTitle" class="text-base font-extrabold text-slate-900">📝 Buat Ujian Baru</h3>
            <button type="button" onclick="closeModal('modalSesiUjian')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 font-bold cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('kelola-ujian/ujian/store') ?>" class="p-6 space-y-4">
            <?= CSRF::field() ?>
            <input type="hidden" name="id" id="ujian_id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Grup Ujian <span class="text-rose-500">*</span></label>
                    <select name="grup_id" id="ujian_grup_id" required onchange="onGrupSelectChange(this)" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        <option value="" data-unit="Semua Unit">-- Pilih Grup Ujian --</option>
                        <?php foreach ($allGrupOptions as $ag): ?>
                            <option value="<?= (int)$ag['id'] ?>" data-kategori="<?= e($ag['kategori']) ?>" data-unit="<?= e(UjianModel::normalizeUnitLabel($ag['unit'] ?? 'Semua Unit')) ?>">[<?= e($ag['kategori']) ?>] <?= e($ag['nama_grup']) ?><?= !empty($ag['unit']) && $ag['unit'] !== 'Semua Unit' ? ' (' . e($ag['unit']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mode Pelaksanaan Ujian</label>
                    <select name="mode_ujian" id="ujian_mode" onchange="toggleUjianModeFields()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        <?php foreach (UjianModel::MODE_LIST as $mk => $ml): ?>
                            <option value="<?= e($mk) ?>"><?= e($ml) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Ujian <span class="text-rose-500">*</span></label>
                    <input type="text" name="judul" id="ujian_judul" required placeholder="Contoh: Matematika Kelas 6 / Ujian Tasmi' Juz 30" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Mata Pelajaran / Bidang</label>
                    <input type="text" name="mata_pelajaran" id="ujian_mapel" placeholder="Contoh: Matematika / Al-Qur'an Tahfidz" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
            </div>

            <!-- Khusus Mode Link Ujian Langsung -->
            <div id="box-link-eksternal" class="hidden p-3.5 rounded-2xl bg-sky-50 border border-sky-200 space-y-1.5">
                <label class="block text-xs font-extrabold text-sky-900">🔗 URL Link Ujian (Google Form / Microsoft Form / Quizizz / CBT Lain)</label>
                <input type="url" name="link_eksternal" id="ujian_link_eksternal" placeholder="https://docs.google.com/forms/d/e/.../viewform" class="w-full px-3 py-2 rounded-xl border border-sky-300 bg-white text-xs font-mono">
                <p class="text-[11px] text-sky-700">Setelah siswa login pakai NIS + Password + Token di Portal BIP, link ini akan langsung terbuka penuh (auto-fill sesi hadir).</p>
            </div>

            <!-- Khusus Mode Ujian Qur'an: Pilih Penilai & Materi -->
            <div id="box-ujian-quran" class="hidden p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-3">
                <div>
                    <label class="block text-xs font-extrabold text-emerald-950 mb-1">📖 Materi / Target Ujian Qur'an</label>
                    <input type="text" name="materi_quran" id="ujian_materi_quran" placeholder="Contoh: Juz 30 (An-Naba s.d. An-Nas) / Tilawah Jilid 5" class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-white text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-emerald-950 mb-1">👨‍🏫 Pilih Penilai / Penguji Ujian Qur'an (Bisa Lebih dari 1)</label>
                    <p class="text-[11px] text-emerald-700 mb-2">Guru/Pegawai yang dipilih akan langsung mendapatkan tombol <strong>"Menilai Ujian Qur'an"</strong> di akun personal &amp; Portal Mobile-nya + notifikasi lonceng.</p>
                    <input type="text" id="search-penilai-input" oninput="filterPenilaiCheckboxes(this.value)" placeholder="Cari nama guru / penguji..." class="w-full px-3 py-1.5 rounded-xl border border-emerald-200 bg-white text-xs mb-2">
                    <div id="penilai-checkbox-list" class="max-h-40 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 bg-white p-2.5 rounded-xl border border-emerald-200">
                        <?php foreach ($pegawaiOptions as $pg): ?>
                            <label class="penilai-item flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-emerald-50 cursor-pointer text-xs" data-name="<?= e(strtolower($pg['nama_tampil'] . ' ' . $pg['unit_tugas'])) ?>">
                                <input type="checkbox" name="penilai_ids[]" value="<?= (int)$pg['id'] ?>" class="penilai-cb rounded border-emerald-300 text-emerald-600">
                                <span class="truncate font-semibold text-slate-800"><?= e($pg['nama_tampil']) ?></span>
                                <span class="text-[10px] text-slate-400 ml-auto shrink-0"><?= e($pg['unit_tugas']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Target Kelas Peserta (Otomatis tarik data siswa riil sesuai jenjang grup) -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
                        <span>🏫 Pilih Kelas Peserta</span>
                        <span id="kelas-unit-badge" class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-extrabold">Semua Unit</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="toggleVisibleKelas(true)" class="px-2 py-0.5 rounded-lg bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold cursor-pointer">Pilih Semua</button>
                        <button type="button" onclick="toggleVisibleKelas(false)" class="px-2 py-0.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold cursor-pointer">Kosongkan</button>
                    </div>
                </div>
                <div id="kelas-checkbox-list" class="max-h-36 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 gap-1.5 bg-white p-2.5 rounded-xl border border-slate-200">
                    <?php foreach ($kelasOptions as $kl): ?>
                        <label class="kelas-item flex items-center gap-2 px-2 py-1 rounded-lg hover:bg-indigo-50 cursor-pointer text-xs" data-jenjang="<?= e(strtoupper($kl['jenjang'] ?? '')) ?>">
                            <input type="checkbox" name="target_kelas[]" value="<?= e($kl['nama_kelas']) ?>" class="kelas-cb rounded border-slate-300 text-indigo-600">
                            <span class="font-semibold text-slate-700 truncate"><?= e($kl['nama_kelas']) ?></span>
                            <?php if (!empty($kl['jumlah_siswa'])): ?>
                                <span class="text-[10px] text-slate-400 ml-auto">(<?= (int)$kl['jumlah_siswa'] ?>)</span>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                    <div id="kelas-empty-msg" class="hidden col-span-full py-4 text-center text-xs text-slate-400">Belum ada data kelas aktif untuk jenjang ini.</div>
                </div>
            </div>

            <!-- Jadwal, Durasi, KKM & Pengaturan Token -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="tanggal_ujian" id="ujian_tanggal" value="<?= date('Y-m-d') ?>" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jam Mulai</label>
                    <input type="time" name="waktu_mulai" id="ujian_mulai" value="07:30" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jam Selesai</label>
                    <input type="time" name="waktu_selesai" id="ujian_selesai" value="12:00" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Durasi (Mnt) &amp; KKM</label>
                    <div class="grid grid-cols-2 gap-1">
                        <input type="number" name="durasi_menit" id="ujian_durasi" value="60" min="5" max="480" class="px-2 py-2 rounded-xl border border-slate-200 text-xs font-bold" title="Durasi menit">
                        <input type="number" name="kkm" id="ujian_kkm" value="75" min="0" max="100" class="px-2 py-2 rounded-xl border border-slate-200 text-xs font-bold" title="KKM">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-700">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="wajib_token" id="ujian_wajib_token" value="1" checked class="rounded text-indigo-600"> Wajib Token
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="tampilkan_nilai" id="ujian_tampilkan_nilai" value="1" checked class="rounded text-indigo-600"> Tampilkan Nilai
                    </label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="acak_soal" id="ujian_acak_soal" value="1" class="rounded text-indigo-600"> Acak Soal
                    </label>
                </div>
                <select name="status" id="ujian_status" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold">
                    <option value="Aktif">Status: Aktif</option>
                    <option value="Draft">Status: Draft</option>
                    <option value="Selesai">Status: Selesai</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('modalSesiUjian')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer">💾 Simpan Ujian</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 3: KELOLA PESERTA, RESET PASSWORD & RESET LOGIN                     -->
<!-- ========================================================================= -->
<div id="modalPesertaUjian" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-4xl w-full max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
            <div>
                <h3 id="pesertaModalTitle" class="text-base font-extrabold text-slate-900">👥 Kelola Peserta, Password &amp; Reset Login</h3>
                <p id="pesertaModalSub" class="text-xs text-slate-500">Memuat data peserta...</p>
            </div>
            <button type="button" onclick="closeModal('modalPesertaUjian')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 font-bold cursor-pointer">✕</button>
        </div>
        <div class="px-6 py-3 bg-slate-50 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <input type="text" id="pesertaSearchInput" oninput="loadPesertaList(currentPesertaUjianId, this.value)" placeholder="Cari nama / NIS / kelas siswa..." class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs w-64">
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="<?= url('kelola-ujian/peserta/sync') ?>" class="inline">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="ujian_id" id="sync_peserta_ujian_id" value="">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold cursor-pointer">🔄 Sync Siswa Kelas</button>
                </form>
                <form method="POST" action="<?= url('kelola-ujian/peserta/reset-password-massal') ?>" class="inline" onsubmit="return confirm('Reset ulang password untuk SELURUH peserta ujian ini?');">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="ujian_id" id="reset_massal_ujian_id" value="">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold cursor-pointer">🔑 Reset Password Semua</button>
                </form>
                <a id="pesertaCetakKartuLink" href="#" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold">🖨️ Cetak Kartu</a>
            </div>
        </div>
        <div class="flex-1 overflow-y-auto p-4">
            <div id="pesertaTableWrap" class="text-center text-xs text-slate-400 py-8">Memuat peserta...</div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 4: INPUT / EDIT NILAI MANUAL                                        -->
<!-- ========================================================================= -->
<div id="modalNilaiManual" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">✏️ Input / Edit Nilai Siswa</h3>
            <button type="button" onclick="closeModal('modalNilaiManual')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 font-bold cursor-pointer">✕</button>
        </div>
        <form method="POST" action="<?= url('kelola-ujian/nilai/save-manual') ?>" class="p-6 space-y-4">
            <?= CSRF::field() ?>
            <input type="hidden" name="ujian_id" id="nm_ujian_id">
            <input type="hidden" name="siswa_id" id="nm_siswa_id">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                Siswa: <strong id="nm_siswa_nama" class="text-slate-900"></strong>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nilai Akhir (0 – 100)</label>
                <input type="number" step="0.01" min="0" max="100" name="nilai_akhir" id="nm_nilai" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-extrabold">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                <textarea name="catatan" id="nm_catatan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalNilaiManual')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 text-white text-xs font-extrabold cursor-pointer">Simpan Nilai</button>
            </div>
        </form>
    </div>
</div>

<script>
const UJIAN_CSRF_NAME  = '<?= e(CSRF_TOKEN_NAME) ?>';
const UJIAN_CSRF_TOKEN = '<?= e(CSRF::token()) ?>';
let currentPesertaUjianId = 0;

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('hidden');
}

function copyText(txt, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(txt);
    }
    const orig = btn.textContent;
    btn.textContent = '✓ Disalin';
    setTimeout(() => { btn.textContent = orig; }, 1500);
}

const ACTIVE_TA_ID = <?= (int)($activeTahun['id'] ?? 0) ?>;
const ACTIVE_TA_LABEL = <?= json_encode((string)($activeTahun['nama_tahun'] ?? 'Belum diatur di Pengaturan')) ?>;

function openGrupModal(data = null) {
    document.getElementById('modalGrupTitle').textContent = data ? '✏️ Edit Grup Ujian' : '📁 Buat Grup Ujian Baru';
    document.getElementById('grup_id').value = data ? data.id : '';
    document.getElementById('grup_nama').value = data ? (data.nama_grup || '') : '';
    document.getElementById('grup_kategori').value = data ? (data.kategori || 'Ujian Sekolah') : 'Ujian Sekolah';
    document.getElementById('grup_unit').value = data ? (data.unit || 'Semua Unit') : 'Semua Unit';
    document.getElementById('grup_ta').value = (data && data.tahun_akademik_id) ? data.tahun_akademik_id : ACTIVE_TA_ID;
    const taLbl = document.getElementById('grup_ta_label');
    if (taLbl) taLbl.textContent = (data && data.nama_tahun) ? data.nama_tahun : ACTIVE_TA_LABEL;
    document.getElementById('grup_status').value = data ? (data.status || 'Aktif') : 'Aktif';
    if (data && data.tanggal_mulai) document.getElementById('grup_tgl_mulai').value = data.tanggal_mulai;
    if (data && data.tanggal_selesai) document.getElementById('grup_tgl_selesai').value = data.tanggal_selesai;
    document.getElementById('grup_deskripsi').value = data ? (data.deskripsi || '') : '';
    document.getElementById('modalGrupUjian').classList.remove('hidden');
}

function openUjianModal(data = null, presetGrupId = 0, presetMode = '') {
    document.getElementById('modalUjianTitle').textContent = data ? '✏️ Edit Sesi Ujian' : '📝 Buat Ujian Baru';
    document.getElementById('ujian_id').value = data ? data.id : '';
    document.getElementById('ujian_grup_id').value = data ? data.grup_id : (presetGrupId || '');
    document.getElementById('ujian_mode').value = data ? (data.mode_ujian || 'cbt') : (presetMode || 'cbt');
    document.getElementById('ujian_judul').value = data ? (data.judul || '') : '';
    document.getElementById('ujian_mapel').value = data ? (data.mata_pelajaran || '') : '';
    document.getElementById('ujian_link_eksternal').value = data ? (data.link_eksternal || '') : '';
    document.getElementById('ujian_materi_quran').value = data ? (data.materi_quran || '') : '';
    if (data && data.tanggal_ujian) document.getElementById('ujian_tanggal').value = data.tanggal_ujian;
    if (data && data.waktu_mulai) document.getElementById('ujian_mulai').value = String(data.waktu_mulai).slice(0, 5);
    if (data && data.waktu_selesai) document.getElementById('ujian_selesai').value = String(data.waktu_selesai).slice(0, 5);
    document.getElementById('ujian_durasi').value = data ? (data.durasi_menit || 60) : 60;
    document.getElementById('ujian_kkm').value = data ? (data.kkm || 75) : 75;
    document.getElementById('ujian_wajib_token').checked = data ? (Number(data.wajib_token) === 1) : true;
    document.getElementById('ujian_tampilkan_nilai').checked = data ? (Number(data.tampilkan_nilai) === 1) : true;
    document.getElementById('ujian_acak_soal').checked = data ? (Number(data.acak_soal) === 1) : false;
    document.getElementById('ujian_status').value = data ? (data.status || 'Aktif') : 'Aktif';

    const selectedKelas = (data && Array.isArray(data.target_kelas)) ? data.target_kelas : [];
    document.querySelectorAll('.kelas-cb').forEach(cb => {
        cb.checked = selectedKelas.includes(cb.value);
    });
    const selectedPenilai = (data && Array.isArray(data.penilai_list)) ? data.penilai_list.map(p => Number(p.pegawai_id)) : [];
    document.querySelectorAll('.penilai-cb').forEach(cb => {
        cb.checked = selectedPenilai.includes(Number(cb.value));
    });

    const grupSel = document.getElementById('ujian_grup_id');
    if (!data && presetGrupId && !presetMode) {
        onGrupSelectChange(grupSel);
    } else {
        const curOpt = grupSel ? grupSel.options[grupSel.selectedIndex] : null;
        filterKelasByUnit(curOpt ? (curOpt.getAttribute('data-unit') || 'Semua Unit') : 'Semua Unit', false);
        toggleUjianModeFields();
    }
    document.getElementById('modalSesiUjian').classList.remove('hidden');
}

function filterKelasByUnit(unit, uncheckHidden = true) {
    const normUnit = String(unit || 'Semua Unit').trim().toUpperCase();
    const isAll = (!normUnit || normUnit === 'SEMUA UNIT' || normUnit === 'ALL');
    const badge = document.getElementById('kelas-unit-badge');
    if (badge) badge.textContent = isAll ? 'Semua Unit' : ('Jenjang ' + normUnit);

    let visibleCount = 0;
    document.querySelectorAll('#kelas-checkbox-list .kelas-item').forEach(el => {
        const jen = String(el.getAttribute('data-jenjang') || '').toUpperCase();
        const show = isAll || (jen === normUnit);
        el.classList.toggle('hidden', !show);
        if (show) {
            visibleCount++;
        } else if (uncheckHidden) {
            const cb = el.querySelector('.kelas-cb');
            if (cb) cb.checked = false;
        }
    });
    const emptyMsg = document.getElementById('kelas-empty-msg');
    if (emptyMsg) emptyMsg.classList.toggle('hidden', visibleCount > 0);
}

function toggleVisibleKelas(state) {
    document.querySelectorAll('#kelas-checkbox-list .kelas-item:not(.hidden) .kelas-cb').forEach(cb => {
        cb.checked = !!state;
    });
}

function onGrupSelectChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    const kat = opt ? (opt.getAttribute('data-kategori') || '') : '';
    const unit = opt ? (opt.getAttribute('data-unit') || 'Semua Unit') : 'Semua Unit';
    if (kat.toLowerCase().includes('qur')) {
        document.getElementById('ujian_mode').value = 'quran';
    }
    filterKelasByUnit(unit, true);
    toggleUjianModeFields();
}

function toggleUjianModeFields() {
    const mode = document.getElementById('ujian_mode').value;
    document.getElementById('box-link-eksternal').classList.toggle('hidden', mode !== 'link');
    document.getElementById('box-ujian-quran').classList.toggle('hidden', mode !== 'quran');
}

function filterPenilaiCheckboxes(q) {
    const term = String(q || '').toLowerCase().trim();
    document.querySelectorAll('.penilai-item').forEach(el => {
        const hay = el.getAttribute('data-name') || '';
        el.classList.toggle('hidden', term !== '' && !hay.includes(term));
    });
}

function openNilaiManualModal(ujianId, siswaId, nama, nilai, catatan) {
    document.getElementById('nm_ujian_id').value = ujianId;
    document.getElementById('nm_siswa_id').value = siswaId;
    document.getElementById('nm_siswa_nama').textContent = nama;
    document.getElementById('nm_nilai').value = nilai;
    document.getElementById('nm_catatan').value = catatan || '';
    document.getElementById('modalNilaiManual').classList.remove('hidden');
}

function openPesertaModal(ujianId) {
    currentPesertaUjianId = ujianId;
    document.getElementById('sync_peserta_ujian_id').value = ujianId;
    document.getElementById('reset_massal_ujian_id').value = ujianId;
    document.getElementById('pesertaCetakKartuLink').href = '<?= url('kelola-ujian/kartu-peserta/') ?>' + ujianId;
    document.getElementById('pesertaSearchInput').value = '';
    document.getElementById('modalPesertaUjian').classList.remove('hidden');
    loadPesertaList(ujianId, '');
}

async function loadPesertaList(ujianId, q = '') {
    const wrap = document.getElementById('pesertaTableWrap');
    wrap.innerHTML = '<div class="py-8 text-center text-xs text-slate-400">Memuat daftar peserta...</div>';
    try {
        const res = await fetch('<?= url('kelola-ujian/api/peserta/') ?>' + ujianId + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' });
        const json = await res.json();
        if (!json.success) {
            wrap.innerHTML = '<div class="py-6 text-rose-600 text-xs font-bold">' + (json.message || 'Gagal memuat.') + '</div>';
            return;
        }
        const u = json.ujian;
        document.getElementById('pesertaModalTitle').textContent = '👥 Peserta: ' + u.judul;
        document.getElementById('pesertaModalSub').textContent = 'Kode: ' + u.kode_ujian + ' • Token: ' + u.token_ujian + ' • Total: ' + json.peserta.length + ' siswa';

        if (!json.peserta.length) {
            wrap.innerHTML = '<div class="py-8 text-center text-xs text-slate-500">Belum ada peserta terdaftar. Pastikan kelas target dipilih lalu klik <strong>Sync Siswa Kelas</strong>.</div>';
            return;
        }

        let html = '<table class="w-full text-left border-collapse text-xs"><thead><tr class="bg-slate-50 border-b text-[10.5px] uppercase text-slate-500 font-extrabold">' +
            '<th class="py-2.5 px-3">Siswa &amp; Kelas</th><th class="py-2.5 px-3">Username</th><th class="py-2.5 px-3">Password</th><th class="py-2.5 px-3 text-center">Status</th><th class="py-2.5 px-3 text-right">Reset Akses</th></tr></thead><tbody class="divide-y divide-slate-100">';
        json.peserta.forEach(p => {
            const stBadge = p.status_ujian === 'Selesai'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : (p.status_ujian === 'Sedang Mengerjakan' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-500 border-slate-200');
            html += `<tr class="hover:bg-slate-50/70">
                <td class="py-2.5 px-3"><div class="font-bold text-slate-900">${escHtml(p.nama_siswa)}</div><div class="text-[10.5px] text-slate-500">${escHtml(p.kelas)}</div></td>
                <td class="py-2.5 px-3 font-mono font-bold text-slate-700">${escHtml(p.username)}</td>
                <td class="py-2.5 px-3"><span id="pwd-cell-${p.id}" class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 font-mono font-extrabold text-amber-900">${escHtml(p.password_plain)}</span></td>
                <td class="py-2.5 px-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${stBadge}">${escHtml(p.status_ujian)}${Number(p.is_locked) === 1 ? ' 🔒' : ''}</span></td>
                <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                    <button type="button" onclick="doResetPwd(${p.id})" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10.5px] font-bold cursor-pointer">🔑 Reset Pass</button>
                    <button type="button" onclick="doResetLogin(${p.id}, false)" class="px-2 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[10.5px] font-bold cursor-pointer">🔓 Buka Login</button>
                    <button type="button" onclick="doResetLogin(${p.id}, true)" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[10.5px] font-bold cursor-pointer" title="Ulang ujian dari awal">↺ Ulang</button>
                </td>
            </tr>`;
        });
        html += '</tbody></table>';
        wrap.innerHTML = html;
    } catch (e) {
        wrap.innerHTML = '<div class="py-6 text-rose-600 text-xs">Error: ' + e.message + '</div>';
    }
}

async function doResetPwd(pesertaId) {
    const custom = prompt('Masukkan password baru (biarkan kosong untuk generate otomatis 6 karakter):', '');
    if (custom === null) return;
    const fd = new FormData();
    fd.append(UJIAN_CSRF_NAME, UJIAN_CSRF_TOKEN);
    fd.append('peserta_id', pesertaId);
    if (custom.trim() !== '') fd.append('custom_password', custom.trim());
    const res = await fetch('<?= url('kelola-ujian/peserta/reset-password') ?>', { method: 'POST', credentials: 'same-origin', body: fd });
    const json = await res.json();
    if (json.success) {
        const cell = document.getElementById('pwd-cell-' + pesertaId);
        if (cell) cell.textContent = json.new_password;
        alert(json.message);
    } else {
        alert(json.message || 'Gagal reset password.');
    }
}

async function doResetLogin(pesertaId, resetStatus) {
    const msg = resetStatus ? 'Reset status ujian siswa ini kembali ke Belum Mulai (bisa mengerjakan ulang)?' : 'Buka kunci sesi login agar siswa bisa login ulang di perangkatnya?';
    if (!confirm(msg)) return;
    const fd = new FormData();
    fd.append(UJIAN_CSRF_NAME, UJIAN_CSRF_TOKEN);
    fd.append('peserta_id', pesertaId);
    if (resetStatus) fd.append('reset_status', '1');
    const res = await fetch('<?= url('kelola-ujian/peserta/reset-login') ?>', { method: 'POST', credentials: 'same-origin', body: fd });
    const json = await res.json();
    alert(json.message || 'Selesai.');
    loadPesertaList(currentPesertaUjianId, document.getElementById('pesertaSearchInput').value);
}

function escHtml(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
