<?php
/**
 * Halaman Self-Service: Input & Perubahan Data Pribadi Pegawai (/profil-saya)
 * Dapat diakses langsung oleh setiap akun e-Portal tanpa memerlukan izin Admin.
 */
$p = $pegawai ?? [];
$hasPegawaiRecord = !empty($p['id']);
$fotoUrl = !empty($p['foto']) ? url(ltrim((string)$p['foto'], '/')) : '';
$unitDisp = !empty($activePenugasan['nama_unit']) ? $activePenugasan['nama_unit'] : ($p['unit_tugas'] ?? '-');
$jabDisp = !empty($activePenugasan['nama_jabatan']) ? $activePenugasan['nama_jabatan'] : ($p['jabatan'] ?? '-');
$atasanDisp = !empty($activePenugasan['nama_atasan'])
    ? trim($activePenugasan['nama_atasan'] . (!empty($activePenugasan['gelar_atasan']) ? ', ' . $activePenugasan['gelar_atasan'] : ''))
    : '';
$noRek = trim((string)($p['no_rekening'] ?? ''));
?>

<div class="max-w-5xl mx-auto space-y-6 pb-10">
    <!-- Top Header & Read-only Kepegawaian Summary -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="bg-gradient-to-r from-primary-700 via-primary-600 to-teal-600 px-6 py-5 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="relative shrink-0">
                    <?php if ($fotoUrl): ?>
                        <img id="ps-avatar-preview" src="<?= e($fotoUrl) ?>" alt="Foto Profil" class="w-16 h-16 rounded-2xl object-cover border-2 border-white/60 shadow-md">
                    <?php else: ?>
                        <div id="ps-avatar-fallback" class="w-16 h-16 rounded-2xl bg-white/20 border-2 border-white/40 flex items-center justify-center text-2xl font-black">
                            <?= e(strtoupper(substr((string)($p['nama'] ?? 'P'), 0, 1))) ?>
                        </div>
                        <img id="ps-avatar-preview" src="" alt="Foto Profil" class="hidden w-16 h-16 rounded-2xl object-cover border-2 border-white/60 shadow-md">
                    <?php endif; ?>
                </div>
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[11px] font-bold mb-1">
                        <span>👤 Profil Akun e-Portal</span>
                    </div>
                    <h1 class="text-lg sm:text-xl font-black tracking-tight">
                        <?= e($p['nama'] ?? Auth::name()) ?><?= !empty($p['gelar']) ? ', ' . e($p['gelar']) : '' ?>
                    </h1>
                    <p class="text-xs text-white/85 mt-0.5">
                        <?= e($jabDisp) ?> &bull; Unit: <strong><?= e($unitDisp) ?></strong>
                        <?php if (!empty($p['niy'])): ?> &bull; NIY: <span class="font-mono"><?= e($p['niy']) ?></span><?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= url('dashboard') ?>" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold border border-white/20 transition-colors">
                    &larr; Dashboard
                </a>
                <?php if ($hasPegawaiRecord && RBAC::hasPermission('pegawai.data.view')): ?>
                    <a href="<?= url('kelola-pegawai/cetak-cv/' . (int)$p['id']) ?>" target="_blank" data-no-pjax
                       class="px-3.5 py-2 rounded-xl bg-white text-primary-700 hover:bg-primary-50 text-xs font-extrabold shadow-xs transition-colors">
                        🖨️ Cetak CV
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ringkasan Status SK & Rekening BSI -->
        <div class="px-6 py-4 bg-slate-50/70 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs border-t border-slate-100">
            <div class="bg-white rounded-xl p-3 border border-slate-200/70">
                <div class="text-[10px] font-bold uppercase text-slate-400">Status &amp; Golongan</div>
                <div class="font-extrabold text-slate-800 mt-0.5">
                    <?= e($p['status_pegawai'] ?? ($p['status_kerja'] ?? 'Aktif')) ?>
                    <?php if (!empty($p['golongan'])): ?>
                        <span class="ml-1 px-1.5 py-0.5 rounded bg-violet-50 text-violet-700 border border-violet-200 text-[10px] font-bold">Gol. <?= e($p['golongan']) ?></span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($activePenugasan['no_sk'])): ?>
                    <div class="text-[10.5px] text-slate-500 font-mono truncate mt-0.5">SK: <?= e($activePenugasan['no_sk']) ?></div>
                <?php endif; ?>
            </div>
            <div class="bg-white rounded-xl p-3 border border-slate-200/70">
                <div class="text-[10px] font-bold uppercase text-slate-400">Unit &amp; Jabatan SK</div>
                <div class="font-extrabold text-slate-800 mt-0.5 truncate"><?= e($jabDisp) ?></div>
                <div class="text-[10.5px] text-slate-500 mt-0.5"><?= e($unitDisp) ?></div>
            </div>
            <div class="bg-white rounded-xl p-3 border border-slate-200/70">
                <div class="text-[10px] font-bold uppercase text-slate-400">Atasan Langsung (SK)</div>
                <div class="font-extrabold text-violet-800 mt-0.5 truncate"><?= e($atasanDisp ?: '-') ?></div>
                <div class="text-[10.5px] text-slate-500 mt-0.5">Untuk approval Cuti &amp; Izin</div>
            </div>
            <div class="rounded-xl p-3 border <?= $noRek !== '' ? 'bg-teal-50/70 border-teal-200' : 'bg-amber-50 border-amber-300' ?>">
                <div class="text-[10px] font-bold uppercase <?= $noRek !== '' ? 'text-teal-700' : 'text-amber-700' ?>">🏦 Rekening BSI</div>
                <?php if ($noRek !== ''): ?>
                    <div class="font-mono font-black text-teal-900 mt-0.5"><?= e($noRek) ?></div>
                    <div class="text-[10.5px] text-teal-700 mt-0.5">BSI (Bank Syariah Indonesia)</div>
                <?php else: ?>
                    <div class="font-extrabold text-amber-800 mt-0.5">Belum Diisi</div>
                    <div class="text-[10.5px] text-amber-700 mt-0.5">Mohon lengkapi untuk penggajian</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($noRek === ''): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-start gap-3 text-xs text-amber-900">
            <span class="text-lg leading-none">⚠️</span>
            <div>
                <div class="font-extrabold">Nomor Rekening BSI (Bank Syariah Indonesia) Anda belum diisi!</div>
                <p class="mt-0.5 text-amber-800">Silakan isi nomor rekening <strong>BSI (Bank Syariah Indonesia)</strong> pada kolom di bawah ini lalu klik <strong>Simpan Perubahan Data Pribadi</strong> agar langsung terhubung ke Data Pegawai &amp; Penggajian.</p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form Perubahan Data Pribadi -->
    <form method="POST" action="<?= url('profil-saya/update') ?>" enctype="multipart/form-data" class="space-y-5">
        <?= CSRF::field() ?>
        <input type="hidden" name="sync_pendidikan" value="1">
        <input type="hidden" name="sync_keluarga" value="1">
        <input type="hidden" name="sync_skill" value="1">

        <!-- Tab Switcher -->
        <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-2xl border border-slate-200/80 shadow-xs">
            <button type="button" onclick="switchProfilTab('identitas')" data-ps-tab="identitas"
                    class="ps-tab-btn px-4 py-2 rounded-xl text-xs font-extrabold bg-primary-600 text-white shadow-xs cursor-pointer transition-all">
                1. Identitas &amp; Rekening BSI
            </button>
            <button type="button" onclick="switchProfilTab('alamat')" data-ps-tab="alamat"
                    class="ps-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer transition-all">
                2. Alamat &amp; Kontak Darurat
            </button>
            <button type="button" onclick="switchProfilTab('riwayat')" data-ps-tab="riwayat"
                    class="ps-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer transition-all">
                3. Pendidikan, Keluarga &amp; Keahlian
            </button>
        </div>

        <!-- TAB 1: IDENTITAS, FOTO & REKENING BSI -->
        <div id="ps-panel-identitas" class="ps-panel bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-base font-extrabold text-slate-900">Identitas Pribadi, Kontak &amp; Rekening BSI</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perubahan pada bagian ini langsung tersimpan ke data pegawai Anda. Data kepegawaian (NIY, Unit, Jabatan, Status) dikelola oleh HRD/Admin.</p>
            </div>

            <!-- Rekening BSI Highlight Box -->
            <div class="p-4 rounded-2xl bg-teal-50/70 border border-teal-200/90 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="ps_no_rekening" class="text-xs font-extrabold text-teal-900 uppercase tracking-wide flex items-center gap-1.5">
                        <span>🏦 Nomor Rekening BSI (Bank Syariah Indonesia)</span>
                    </label>
                    <span class="px-2.5 py-0.5 rounded-full bg-teal-600 text-white text-[10px] font-extrabold">Bank Resmi Penggajian: BSI</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                    <div class="sm:col-span-2 relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-teal-700 text-xs font-black">BSI</span>
                        <input type="text" name="no_rekening" id="ps_no_rekening" inputmode="numeric" maxlength="30"
                               value="<?= e($noRek) ?>"
                               placeholder="Contoh: 7123456789 (angka saja tanpa spasi)"
                               class="w-full pl-12 pr-3.5 py-2.5 bg-white border border-teal-300 rounded-xl text-slate-900 text-sm font-mono font-bold outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20">
                    </div>
                    <div class="px-3.5 py-2.5 rounded-xl bg-white/80 border border-teal-200 text-xs font-bold text-teal-900">
                        BSI (Bank Syariah Indonesia)
                    </div>
                </div>
                <p class="text-[11px] text-teal-800">Pastikan nomor rekening BSI atas nama Anda sendiri sudah benar karena digunakan untuk transfer gaji bulanan.</p>
            </div>

            <!-- Upload Foto Profil -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="flex-1">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="ps-foto-input" class="block text-xs font-bold text-slate-700">Perbarui Foto Profil (Bisa Crop &amp; Sesuaikan)</label>
                        <button type="button" id="btn-recrop-profil" class="hidden px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                            ✂️ Sesuaikan / Crop Ulang
                        </button>
                    </div>
                    <input type="file" id="ps-foto-input" name="foto" accept="image/png,image/jpeg,image/jpg,image/webp"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-1">Format JPG/PNG/WEBP. Setelah memilih foto, editor crop otomatis terbuka untuk mengatur posisi, zoom, putar, dan rasio.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                <div class="lg:col-span-2">
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Nama Lengkap *</label>
                    <input type="text" name="nama" value="<?= e($p['nama'] ?? '') ?>" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Gelar Akademik</label>
                    <input type="text" name="gelar" value="<?= e($p['gelar'] ?? '') ?>" placeholder="S.Pd., M.Pd."
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">NIK (KTP 16 Digit)</label>
                    <input type="text" name="nik" inputmode="numeric" maxlength="16" value="<?= e($p['nik'] ?? '') ?>" placeholder="16 digit NIK"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">NPWP</label>
                    <input type="text" name="npwp" value="<?= e($p['npwp'] ?? '') ?>" placeholder="Nomor Pokok Wajib Pajak"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">No. WhatsApp / HP</label>
                    <input type="text" name="no_wa" inputmode="tel" value="<?= e($p['no_wa'] ?? '') ?>" placeholder="08xxxxxxxxxx"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>

                <div class="lg:col-span-2">
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Email Pribadi / Dinas</label>
                    <input type="email" name="email" value="<?= e($p['email'] ?? '') ?>" placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Jenis Kelamin *</label>
                    <select name="jenis_kelamin" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                        <option value="L" <?= (($p['jenis_kelamin'] ?? 'L') === 'L') ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= (($p['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Status Pernikahan</label>
                    <select name="status_nikah" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                        <option value="">-- Pilih Status --</option>
                        <?php foreach (['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'] as $sn): ?>
                            <option value="<?= $sn ?>" <?= (($p['status_nikah'] ?? '') === $sn) ? 'selected' : '' ?>><?= $sn ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="<?= e($p['tempat_lahir'] ?? '') ?>" placeholder="Kota / Kabupaten"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="<?= e($p['tanggal_lahir'] ?? '') ?>"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>

                <div class="lg:col-span-2">
                    <label class="block font-bold text-slate-700 uppercase tracking-wide mb-1">Nama Ibu Kandung</label>
                    <input type="text" name="nama_ibu" value="<?= e($p['nama_ibu'] ?? '') ?>" placeholder="Nama lengkap ibu kandung"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:bg-white focus:border-primary-500 outline-none">
                </div>
            </div>
        </div>

        <!-- TAB 2: ALAMAT & KONTAK DARURAT -->
        <div id="ps-panel-alamat" class="ps-panel hidden bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-6 text-xs">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Alamat KTP -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900">Alamat Sesuai KTP</h3>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jalan / RT / RW</label>
                        <textarea name="alamat_ktp" id="ps_alamat_ktp" rows="2" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-sm"><?= e($p['alamat_ktp'] ?? '') ?></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kelurahan / Desa</label>
                            <input type="text" name="kel_ktp" id="ps_kel_ktp" value="<?= e($p['kel_ktp'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kecamatan</label>
                            <input type="text" name="kec_ktp" id="ps_kec_ktp" value="<?= e($p['kec_ktp'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kab / Kota</label>
                            <input type="text" name="kab_kota_ktp" id="ps_kab_ktp" value="<?= e($p['kab_kota_ktp'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                    </div>
                </div>

                <!-- Alamat Domisili -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900">Alamat Domisili Saat Ini</h3>
                        <button type="button" onclick="copyKtpToDomisili()" class="px-2.5 py-1 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold text-[11px] cursor-pointer">
                            Salin dari KTP
                        </button>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jalan / RT / RW</label>
                        <textarea name="alamat_domisili" id="ps_alamat_dom" rows="2" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-sm"><?= e($p['alamat_domisili'] ?? '') ?></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kelurahan / Desa</label>
                            <input type="text" name="kel_domisili" id="ps_kel_dom" value="<?= e($p['kel_domisili'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kecamatan</label>
                            <input type="text" name="kec_domisili" id="ps_kec_dom" value="<?= e($p['kec_domisili'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kab / Kota</label>
                            <input type="text" name="kab_kota_domisili" id="ps_kab_dom" value="<?= e($p['kab_kota_domisili'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kontak Darurat -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div class="p-4 rounded-2xl bg-rose-50/40 border border-rose-200/70 space-y-3">
                    <h3 class="text-sm font-extrabold text-rose-900">Kontak Darurat 1</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama</label>
                            <input type="text" name="kontak_darurat_1_nama" value="<?= e($p['kontak_darurat_1_nama'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Hubungan</label>
                            <input type="text" name="kontak_darurat_1_hubungan" value="<?= e($p['kontak_darurat_1_hubungan'] ?? '') ?>" placeholder="Suami/Istri/Orang Tua" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">No. HP</label>
                            <input type="text" name="kontak_darurat_1_no_hp" value="<?= e($p['kontak_darurat_1_no_hp'] ?? '') ?>" placeholder="08xxxx" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                    </div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-800">Kontak Darurat 2 (Opsional)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nama</label>
                            <input type="text" name="kontak_darurat_2_nama" value="<?= e($p['kontak_darurat_2_nama'] ?? '') ?>" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Hubungan</label>
                            <input type="text" name="kontak_darurat_2_hubungan" value="<?= e($p['kontak_darurat_2_hubungan'] ?? '') ?>" placeholder="Saudara/Keluarga" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">No. HP</label>
                            <input type="text" name="kontak_darurat_2_no_hp" value="<?= e($p['kontak_darurat_2_no_hp'] ?? '') ?>" placeholder="08xxxx" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-semibold">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: PENDIDIKAN, KELUARGA & KEAHLIAN -->
        <div id="ps-panel-riwayat" class="ps-panel hidden space-y-5 text-xs">
            <!-- Riwayat Pendidikan -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Riwayat Pendidikan</h3>
                        <p class="text-[11px] text-slate-500">Tambahkan jenjang pendidikan terakhir Anda beserta lampiran ijazah (opsional).</p>
                    </div>
                    <button type="button" onclick="addPsPendidikanRow()" class="px-3 py-1.5 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold cursor-pointer">+ Tambah Pendidikan</button>
                </div>
                <div id="ps-pendidikan-wrap" class="space-y-2.5">
                    <?php foreach (($pendidikan ?? []) as $pend): ?>
                        <div class="ps-pend-row grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 items-center">
                            <input type="hidden" name="pendidikan_existing_ijazah[]" value="<?= e($pend['file_ijazah'] ?? '') ?>">
                            <select name="pendidikan_jenjang[]" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-bold">
                                <?php foreach (['SD','SMP','SMA/SMK','D1','D2','D3','D4','S1','S2','S3','Pesantren'] as $jj): ?>
                                    <option value="<?= $jj ?>" <?= (($pend['jenjang'] ?? '') === $jj) ? 'selected' : '' ?>><?= $jj ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="pendidikan_institusi[]" value="<?= e($pend['institusi'] ?? '') ?>" placeholder="Nama Sekolah / Kampus" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                            <input type="text" name="pendidikan_jurusan[]" value="<?= e($pend['jurusan'] ?? '') ?>" placeholder="Jurusan / Prodi" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                            <input type="text" name="pendidikan_tahun[]" value="<?= e($pend['tahun_lulus'] ?? '') ?>" placeholder="Tahun Lulus" maxlength="4" class="sm:col-span-1 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-mono">
                            <div class="sm:col-span-2">
                                <input type="file" name="pendidikan_ijazah[]" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-[10px]">
                                <?php if (!empty($pend['file_ijazah'])): ?>
                                    <a href="<?= url(ltrim((string)$pend['file_ijazah'], '/')) ?>" target="_blank" class="text-[10px] font-bold text-primary-600 hover:underline">📎 Lihat Ijazah</a>
                                <?php endif; ?>
                            </div>
                            <button type="button" onclick="this.closest('.ps-pend-row').remove()" class="sm:col-span-1 px-2 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Anggota Keluarga -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Data Anggota Keluarga</h3>
                        <p class="text-[11px] text-slate-500">Suami/Istri, Anak, atau Orang Tua.</p>
                    </div>
                    <button type="button" onclick="addPsKeluargaRow()" class="px-3 py-1.5 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold cursor-pointer">+ Tambah Keluarga</button>
                </div>
                <div id="ps-keluarga-wrap" class="space-y-2.5">
                    <?php foreach (($keluargaList ?? []) as $kel): ?>
                        <div class="ps-kel-row grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 items-center">
                            <select name="keluarga_hubungan[]" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-bold">
                                <?php foreach (['Suami','Istri','Anak','Ayah','Ibu','Saudara','Keluarga'] as $hb): ?>
                                    <option value="<?= $hb ?>" <?= (($kel['hubungan'] ?? '') === $hb) ? 'selected' : '' ?>><?= $hb ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="keluarga_nama[]" value="<?= e($kel['nama'] ?? '') ?>" placeholder="Nama Lengkap" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                            <select name="keluarga_jk[]" class="sm:col-span-1 px-2 py-2 bg-white border border-slate-300 rounded-xl">
                                <option value="L" <?= (($kel['jenis_kelamin'] ?? 'L') === 'L') ? 'selected' : '' ?>>L</option>
                                <option value="P" <?= (($kel['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>P</option>
                            </select>
                            <input type="text" name="keluarga_tempat_lahir[]" value="<?= e($kel['tempat_lahir'] ?? '') ?>" placeholder="Tmp Lahir" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                            <input type="date" name="keluarga_tgl_lahir[]" value="<?= e($kel['tanggal_lahir'] ?? '') ?>" class="sm:col-span-2 px-2 py-2 bg-white border border-slate-300 rounded-xl">
                            <input type="hidden" name="keluarga_pendidikan[]" value="<?= e($kel['pendidikan_terakhir'] ?? '') ?>">
                            <input type="text" name="keluarga_pekerjaan[]" value="<?= e($kel['pekerjaan'] ?? '') ?>" placeholder="Pekerjaan" class="sm:col-span-1 px-2 py-2 bg-white border border-slate-300 rounded-xl">
                            <input type="hidden" name="keluarga_no_hp[]" value="<?= e($kel['no_hp'] ?? '') ?>">
                            <button type="button" onclick="this.closest('.ps-kel-row').remove()" class="sm:col-span-1 px-2 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Keahlian / Skill -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Keahlian &amp; Kompetensi</h3>
                        <p class="text-[11px] text-slate-500">Keahlian tambahan (Tahfidz, IT, Desain, Bahasa Arab/Inggris, dll.).</p>
                    </div>
                    <button type="button" onclick="addPsSkillRow()" class="px-3 py-1.5 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 font-bold cursor-pointer">+ Tambah Keahlian</button>
                </div>
                <div id="ps-skill-wrap" class="space-y-2.5">
                    <?php foreach (($skillList ?? []) as $sk): ?>
                        <div class="ps-skill-row grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 items-center">
                            <input type="text" name="skill_nama[]" value="<?= e($sk['nama_skill'] ?? '') ?>" placeholder="Nama Keahlian" class="sm:col-span-4 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-semibold">
                            <input type="text" name="skill_kategori[]" value="<?= e($sk['kategori'] ?? 'Teknis & IT') ?>" placeholder="Kategori" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                            <select name="skill_tingkat[]" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                                <?php foreach (['Pemula','Menengah','Mahir','Ahli'] as $tk): ?>
                                    <option value="<?= $tk ?>" <?= (($sk['tingkat_keahlian'] ?? 'Menengah') === $tk) ? 'selected' : '' ?>><?= $tk ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="skill_deskripsi[]" value="<?= e($sk['deskripsi'] ?? '') ?>" placeholder="Catatan singkat" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
                            <button type="button" onclick="this.closest('.ps-skill-row').remove()" class="sm:col-span-1 px-2 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Sticky Bottom Save Bar -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 flex flex-wrap items-center justify-between gap-3 sticky bottom-3 z-20">
            <p class="text-xs text-slate-500">Periksa kembali <strong>No. Rekening BSI</strong> &amp; data diri Anda sebelum menyimpan.</p>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-sm font-extrabold shadow-sm cursor-pointer transition-colors">
                💾 Simpan Perubahan Data Pribadi
            </button>
        </div>
    </form>
</div>

<script>
function switchProfilTab(tab) {
    document.querySelectorAll('.ps-panel').forEach(el => el.classList.add('hidden'));
    const target = document.getElementById('ps-panel-' + tab);
    if (target) target.classList.remove('hidden');
    document.querySelectorAll('.ps-tab-btn').forEach(btn => {
        const active = btn.dataset.psTab === tab;
        btn.className = 'ps-tab-btn px-4 py-2 rounded-xl text-xs cursor-pointer transition-all ' +
            (active ? 'font-extrabold bg-primary-600 text-white shadow-xs' : 'font-bold text-slate-600 hover:bg-slate-100');
    });
}

function previewProfilPhoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = document.getElementById('ps-avatar-preview');
        const fb = document.getElementById('ps-avatar-fallback');
        if (img) {
            img.src = e.target.result;
            img.classList.remove('hidden');
        }
        if (fb) fb.classList.add('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}

function copyKtpToDomisili() {
    document.getElementById('ps_alamat_dom').value = document.getElementById('ps_alamat_ktp').value;
    document.getElementById('ps_kel_dom').value = document.getElementById('ps_kel_ktp').value;
    document.getElementById('ps_kec_dom').value = document.getElementById('ps_kec_ktp').value;
    document.getElementById('ps_kab_dom').value = document.getElementById('ps_kab_ktp').value;
}

function addPsPendidikanRow() {
    const wrap = document.getElementById('ps-pendidikan-wrap');
    const row = document.createElement('div');
    row.className = 'ps-pend-row grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 items-center';
    row.innerHTML = `
        <input type="hidden" name="pendidikan_existing_ijazah[]" value="">
        <select name="pendidikan_jenjang[]" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-bold">
            <option value="S1">S1</option><option value="S2">S2</option><option value="S3">S3</option>
            <option value="D4">D4</option><option value="D3">D3</option><option value="SMA/SMK">SMA/SMK</option>
            <option value="Pesantren">Pesantren</option><option value="SMP">SMP</option><option value="SD">SD</option>
        </select>
        <input type="text" name="pendidikan_institusi[]" placeholder="Nama Sekolah / Kampus" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
        <input type="text" name="pendidikan_jurusan[]" placeholder="Jurusan / Prodi" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
        <input type="text" name="pendidikan_tahun[]" placeholder="Tahun" maxlength="4" class="sm:col-span-1 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-mono">
        <div class="sm:col-span-2"><input type="file" name="pendidikan_ijazah[]" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-[10px]"></div>
        <button type="button" onclick="this.closest('.ps-pend-row').remove()" class="sm:col-span-1 px-2 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
    `;
    wrap.appendChild(row);
}

function addPsKeluargaRow() {
    const wrap = document.getElementById('ps-keluarga-wrap');
    const row = document.createElement('div');
    row.className = 'ps-kel-row grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 items-center';
    row.innerHTML = `
        <select name="keluarga_hubungan[]" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-bold">
            <option value="Suami">Suami</option><option value="Istri">Istri</option><option value="Anak">Anak</option>
            <option value="Ayah">Ayah</option><option value="Ibu">Ibu</option><option value="Saudara">Saudara</option><option value="Keluarga">Keluarga</option>
        </select>
        <input type="text" name="keluarga_nama[]" placeholder="Nama Lengkap" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
        <select name="keluarga_jk[]" class="sm:col-span-1 px-2 py-2 bg-white border border-slate-300 rounded-xl"><option value="L">L</option><option value="P">P</option></select>
        <input type="text" name="keluarga_tempat_lahir[]" placeholder="Tmp Lahir" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
        <input type="date" name="keluarga_tgl_lahir[]" class="sm:col-span-2 px-2 py-2 bg-white border border-slate-300 rounded-xl">
        <input type="hidden" name="keluarga_pendidikan[]" value="">
        <input type="text" name="keluarga_pekerjaan[]" placeholder="Pekerjaan" class="sm:col-span-1 px-2 py-2 bg-white border border-slate-300 rounded-xl">
        <input type="hidden" name="keluarga_no_hp[]" value="">
        <button type="button" onclick="this.closest('.ps-kel-row').remove()" class="sm:col-span-1 px-2 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
    `;
    wrap.appendChild(row);
}

function addPsSkillRow() {
    const wrap = document.getElementById('ps-skill-wrap');
    const row = document.createElement('div');
    row.className = 'ps-skill-row grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-slate-50 border border-slate-200 items-center';
    row.innerHTML = `
        <input type="text" name="skill_nama[]" placeholder="Nama Keahlian" class="sm:col-span-4 px-2.5 py-2 bg-white border border-slate-300 rounded-xl font-semibold">
        <input type="text" name="skill_kategori[]" value="Teknis & IT" placeholder="Kategori" class="sm:col-span-3 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
        <select name="skill_tingkat[]" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
            <option value="Pemula">Pemula</option><option value="Menengah" selected>Menengah</option><option value="Mahir">Mahir</option><option value="Ahli">Ahli</option>
        </select>
        <input type="text" name="skill_deskripsi[]" placeholder="Catatan singkat" class="sm:col-span-2 px-2.5 py-2 bg-white border border-slate-300 rounded-xl">
        <button type="button" onclick="this.closest('.ps-skill-row').remove()" class="sm:col-span-1 px-2 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold cursor-pointer">✕</button>
    `;
    wrap.appendChild(row);
}
</script>

<?php include __DIR__ . '/partials/photo_cropper_modal.php'; ?>

<script>
if (window.BipPhotoCropper) {
    window.BipPhotoCropper.attach({
        inputId: 'ps-foto-input',
        recropBtnId: 'btn-recrop-profil',
        defaultRatio: 1,
        onCropped: function(dataUrl) {
            const img = document.getElementById('ps-avatar-preview');
            const fb = document.getElementById('ps-avatar-fallback');
            if (img) {
                img.src = dataUrl;
                img.classList.remove('hidden');
            }
            if (fb) fb.classList.add('hidden');
        }
    });
}
</script>
