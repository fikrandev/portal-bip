<?php
/**
 * Portal Mobile: Input & Perubahan Data Pribadi + No. Rekening BSI (/mobile/data-pribadi)
 */
$p = $pegawai ?? [];
$noRek = trim((string)($p['no_rekening'] ?? ''));
$fotoUrl = !empty($p['foto']) ? url(ltrim((string)$p['foto'], '/')) : '';
?>

<!-- Sticky Mobile Header -->
<div class="px-4 pt-4 pb-3 flex items-center justify-between bg-white border-b border-slate-100 sticky top-0 z-30">
    <div class="flex items-center gap-2.5">
        <a href="<?= url('mobile/profil') ?>" class="w-9 h-9 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center press-bounce">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h2 class="font-extrabold text-slate-900 text-sm leading-tight">Data Pribadi &amp; Rekening BSI</h2>
            <p class="text-[10px] text-slate-400">Perubahan langsung sinkron ke Data Pegawai</p>
        </div>
    </div>
</div>

<div class="p-4 pb-24 space-y-4">
    <?php if (!empty($flashSuccess)): ?>
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-start gap-2">
            <span>✅</span>
            <span><?= e($flashSuccess) ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-start gap-2">
            <span>⚠️</span>
            <span><?= e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('mobile/data-pribadi/update') ?>" enctype="multipart/form-data" class="space-y-4 text-xs">
        <?= CSRF::field() ?>
        <input type="hidden" name="sync_pendidikan" value="1">
        <input type="hidden" name="sync_keluarga" value="1">

        <!-- 1. Rekening BSI Card -->
        <div class="bg-gradient-to-br from-teal-600 to-emerald-700 rounded-3xl p-4 text-white shadow-md space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-extrabold uppercase tracking-wide">🏦 Rekening Penggajian</span>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px] font-black">BSI</span>
            </div>
            <div>
                <label class="block text-[11px] text-teal-100 font-semibold mb-1">Bank Syariah Indonesia (BSI)</label>
                <input type="text" name="no_rekening" inputmode="numeric" maxlength="30"
                       value="<?= e($noRek) ?>"
                       placeholder="Masukkan No. Rekening BSI (angka saja)"
                       class="w-full px-3.5 py-2.5 rounded-2xl bg-white text-slate-900 font-mono font-extrabold text-sm outline-none focus:ring-2 focus:ring-white/60">
            </div>
            <p class="text-[10.5px] text-teal-100/95 leading-snug">
                Semua rekening pegawai menggunakan <strong>BSI (Bank Syariah Indonesia)</strong>. Pastikan nomor rekening atas nama Anda sendiri.
            </p>
        </div>

        <!-- 2. Foto Profil -->
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 flex items-center gap-3.5">
            <?php if ($fotoUrl): ?>
                <img id="mob-foto-preview" src="<?= e($fotoUrl) ?>" alt="Foto" class="w-14 h-14 rounded-2xl object-cover border border-slate-200 shrink-0">
            <?php else: ?>
                <div id="mob-foto-fallback" class="w-14 h-14 rounded-2xl bg-primary-100 text-primary-700 font-black text-xl flex items-center justify-center shrink-0">
                    <?= e(strtoupper(substr((string)($p['nama'] ?? 'P'), 0, 1))) ?>
                </div>
                <img id="mob-foto-preview" src="" alt="Foto" class="hidden w-14 h-14 rounded-2xl object-cover border border-slate-200 shrink-0">
            <?php endif; ?>
            <div class="flex-1 min-w-0">
                <label class="block font-extrabold text-slate-800 mb-1">Foto Profil</label>
                <input type="file" name="foto" accept=".png,.jpg,.jpeg,.webp" onchange="previewMobFoto(this)"
                       class="w-full text-[11px] text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-primary-50 file:text-primary-700">
            </div>
        </div>

        <!-- 3. Identitas & Kontak -->
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3">
            <h3 class="font-extrabold text-slate-900 text-sm border-b border-slate-100 pb-2">Identitas &amp; Kontak</h3>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" value="<?= e($p['nama'] ?? '') ?>" required class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold text-slate-900">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Gelar Akademik</label>
                    <input type="text" name="gelar" value="<?= e($p['gelar'] ?? '') ?>" placeholder="S.Pd., M.Pd." class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
                        <option value="L" <?= (($p['jenis_kelamin'] ?? 'L') === 'L') ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= (($p['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">NIK (16 Digit)</label>
                    <input type="text" name="nik" inputmode="numeric" maxlength="16" value="<?= e($p['nik'] ?? '') ?>" placeholder="16 digit" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-mono font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">NPWP</label>
                    <input type="text" name="npwp" value="<?= e($p['npwp'] ?? '') ?>" placeholder="Opsional" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-mono font-semibold">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">No. WhatsApp / HP</label>
                    <input type="text" name="no_wa" inputmode="tel" value="<?= e($p['no_wa'] ?? '') ?>" placeholder="08xxxx" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Status Nikah</label>
                    <select name="status_nikah" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
                        <option value="">-- Pilih --</option>
                        <?php foreach (['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'] as $sn): ?>
                            <option value="<?= $sn ?>" <?= (($p['status_nikah'] ?? '') === $sn) ? 'selected' : '' ?>><?= $sn ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Email Pribadi / Dinas</label>
                <input type="email" name="email" value="<?= e($p['email'] ?? '') ?>" placeholder="nama@email.com" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="<?= e($p['tempat_lahir'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="<?= e($p['tanggal_lahir'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Nama Ibu Kandung</label>
                <input type="text" name="nama_ibu" value="<?= e($p['nama_ibu'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-2xl bg-slate-50 border border-slate-200 font-semibold">
            </div>
        </div>

        <!-- 4. Alamat KTP & Domisili -->
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3">
            <h3 class="font-extrabold text-slate-900 text-sm border-b border-slate-100 pb-2">Alamat KTP &amp; Domisili</h3>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Alamat KTP</label>
                <textarea name="alamat_ktp" id="m_alamat_ktp" rows="2" class="w-full px-3 py-2 rounded-2xl bg-slate-50 border border-slate-200"><?= e($p['alamat_ktp'] ?? '') ?></textarea>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="kel_ktp" id="m_kel_ktp" value="<?= e($p['kel_ktp'] ?? '') ?>" placeholder="Kelurahan" class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
                <input type="text" name="kec_ktp" id="m_kec_ktp" value="<?= e($p['kec_ktp'] ?? '') ?>" placeholder="Kecamatan" class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
                <input type="text" name="kab_kota_ktp" id="m_kab_ktp" value="<?= e($p['kab_kota_ktp'] ?? '') ?>" placeholder="Kab/Kota" class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                <label class="font-bold text-slate-600">Alamat Domisili Saat Ini</label>
                <button type="button" onclick="copyMobKtp()" class="px-2.5 py-1 rounded-xl bg-primary-50 text-primary-700 font-bold text-[10.5px]">Salin KTP</button>
            </div>
            <textarea name="alamat_domisili" id="m_alamat_dom" rows="2" class="w-full px-3 py-2 rounded-2xl bg-slate-50 border border-slate-200"><?= e($p['alamat_domisili'] ?? '') ?></textarea>
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="kel_domisili" id="m_kel_dom" value="<?= e($p['kel_domisili'] ?? '') ?>" placeholder="Kelurahan" class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
                <input type="text" name="kec_domisili" id="m_kec_dom" value="<?= e($p['kec_domisili'] ?? '') ?>" placeholder="Kecamatan" class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
                <input type="text" name="kab_kota_domisili" id="m_kab_dom" value="<?= e($p['kab_kota_domisili'] ?? '') ?>" placeholder="Kab/Kota" class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
            </div>
        </div>

        <!-- 5. Kontak Darurat -->
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3">
            <h3 class="font-extrabold text-slate-900 text-sm border-b border-slate-100 pb-2">Kontak Darurat</h3>
            <div class="space-y-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-100">
                <p class="text-[11px] font-bold text-rose-800">Kontak Darurat 1</p>
                <input type="text" name="kontak_darurat_1_nama" value="<?= e($p['kontak_darurat_1_nama'] ?? '') ?>" placeholder="Nama lengkap" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="kontak_darurat_1_hubungan" value="<?= e($p['kontak_darurat_1_hubungan'] ?? '') ?>" placeholder="Hubungan (Suami/Istri/Ortu)" class="px-3 py-2 rounded-xl bg-white border border-slate-200">
                    <input type="text" name="kontak_darurat_1_no_hp" inputmode="tel" value="<?= e($p['kontak_darurat_1_no_hp'] ?? '') ?>" placeholder="No. HP" class="px-3 py-2 rounded-xl bg-white border border-slate-200">
                </div>
            </div>
            <div class="space-y-2 p-3 rounded-2xl bg-slate-50 border border-slate-100">
                <p class="text-[11px] font-bold text-slate-700">Kontak Darurat 2 (Opsional)</p>
                <input type="text" name="kontak_darurat_2_nama" value="<?= e($p['kontak_darurat_2_nama'] ?? '') ?>" placeholder="Nama lengkap" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="kontak_darurat_2_hubungan" value="<?= e($p['kontak_darurat_2_hubungan'] ?? '') ?>" placeholder="Hubungan" class="px-3 py-2 rounded-xl bg-white border border-slate-200">
                    <input type="text" name="kontak_darurat_2_no_hp" inputmode="tel" value="<?= e($p['kontak_darurat_2_no_hp'] ?? '') ?>" placeholder="No. HP" class="px-3 py-2 rounded-xl bg-white border border-slate-200">
                </div>
            </div>
        </div>

        <!-- 6. Riwayat Pendidikan -->
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h3 class="font-extrabold text-slate-900 text-sm">Riwayat Pendidikan</h3>
                <button type="button" onclick="addMobPendRow()" class="px-2.5 py-1 rounded-xl bg-primary-50 text-primary-700 font-bold text-[11px]">+ Tambah</button>
            </div>
            <div id="mob-pend-wrap" class="space-y-2.5">
                <?php foreach (($pendidikan ?? []) as $pend): ?>
                    <div class="mob-pend-row p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <input type="hidden" name="pendidikan_existing_ijazah[]" value="<?= e($pend['file_ijazah'] ?? '') ?>">
                        <div class="flex items-center gap-2">
                            <select name="pendidikan_jenjang[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 font-bold">
                                <?php foreach (['SD','SMP','SMA/SMK','D1','D2','D3','D4','S1','S2','S3','Pesantren'] as $jj): ?>
                                    <option value="<?= $jj ?>" <?= (($pend['jenjang'] ?? '') === $jj) ? 'selected' : '' ?>><?= $jj ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="pendidikan_tahun[]" value="<?= e($pend['tahun_lulus'] ?? '') ?>" placeholder="Thn Lulus" maxlength="4" class="w-24 px-2.5 py-2 rounded-xl bg-white border border-slate-200 font-mono">
                            <button type="button" onclick="this.closest('.mob-pend-row').remove()" class="ml-auto px-2.5 py-2 rounded-xl bg-rose-50 text-rose-600 font-bold">✕</button>
                        </div>
                        <input type="text" name="pendidikan_institusi[]" value="<?= e($pend['institusi'] ?? '') ?>" placeholder="Nama Sekolah / Universitas" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
                        <input type="text" name="pendidikan_jurusan[]" value="<?= e($pend['jurusan'] ?? '') ?>" placeholder="Jurusan / Prodi" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 7. Anggota Keluarga -->
        <div class="bg-white rounded-3xl p-4 shadow-sm border border-slate-100 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h3 class="font-extrabold text-slate-900 text-sm">Data Keluarga</h3>
                <button type="button" onclick="addMobKelRow()" class="px-2.5 py-1 rounded-xl bg-primary-50 text-primary-700 font-bold text-[11px]">+ Tambah</button>
            </div>
            <div id="mob-kel-wrap" class="space-y-2.5">
                <?php foreach (($keluargaList ?? []) as $kel): ?>
                    <div class="mob-kel-row p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <div class="flex items-center gap-2">
                            <select name="keluarga_hubungan[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 font-bold">
                                <?php foreach (['Suami','Istri','Anak','Ayah','Ibu','Saudara','Keluarga'] as $hb): ?>
                                    <option value="<?= $hb ?>" <?= (($kel['hubungan'] ?? '') === $hb) ? 'selected' : '' ?>><?= $hb ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="keluarga_jk[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200">
                                <option value="L" <?= (($kel['jenis_kelamin'] ?? 'L') === 'L') ? 'selected' : '' ?>>L</option>
                                <option value="P" <?= (($kel['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>P</option>
                            </select>
                            <button type="button" onclick="this.closest('.mob-kel-row').remove()" class="ml-auto px-2.5 py-2 rounded-xl bg-rose-50 text-rose-600 font-bold">✕</button>
                        </div>
                        <input type="text" name="keluarga_nama[]" value="<?= e($kel['nama'] ?? '') ?>" placeholder="Nama lengkap" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="keluarga_tgl_lahir[]" value="<?= e($kel['tanggal_lahir'] ?? '') ?>" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200">
                            <input type="text" name="keluarga_pekerjaan[]" value="<?= e($kel['pekerjaan'] ?? '') ?>" placeholder="Pekerjaan" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200">
                        </div>
                        <input type="hidden" name="keluarga_tempat_lahir[]" value="<?= e($kel['tempat_lahir'] ?? '') ?>">
                        <input type="hidden" name="keluarga_pendidikan[]" value="<?= e($kel['pendidikan_terakhir'] ?? '') ?>">
                        <input type="hidden" name="keluarga_no_hp[]" value="<?= e($kel['no_hp'] ?? '') ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl bg-primary-600 hover:bg-primary-700 text-white font-extrabold text-sm shadow-lg shadow-primary-600/20 press-bounce">
            💾 Simpan Data Pribadi &amp; Rekening BSI
        </button>
    </form>
</div>

<script>
function previewMobFoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = document.getElementById('mob-foto-preview');
        const fb = document.getElementById('mob-foto-fallback');
        if (img) { img.src = e.target.result; img.classList.remove('hidden'); }
        if (fb) fb.classList.add('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}

function copyMobKtp() {
    document.getElementById('m_alamat_dom').value = document.getElementById('m_alamat_ktp').value;
    document.getElementById('m_kel_dom').value = document.getElementById('m_kel_ktp').value;
    document.getElementById('m_kec_dom').value = document.getElementById('m_kec_ktp').value;
    document.getElementById('m_kab_dom').value = document.getElementById('m_kab_ktp').value;
}

function addMobPendRow() {
    const wrap = document.getElementById('mob-pend-wrap');
    const div = document.createElement('div');
    div.className = 'mob-pend-row p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2';
    div.innerHTML = `
        <input type="hidden" name="pendidikan_existing_ijazah[]" value="">
        <div class="flex items-center gap-2">
            <select name="pendidikan_jenjang[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 font-bold">
                <option value="S1">S1</option><option value="S2">S2</option><option value="S3">S3</option>
                <option value="D4">D4</option><option value="D3">D3</option><option value="SMA/SMK">SMA/SMK</option>
                <option value="Pesantren">Pesantren</option><option value="SMP">SMP</option><option value="SD">SD</option>
            </select>
            <input type="text" name="pendidikan_tahun[]" placeholder="Thn Lulus" maxlength="4" class="w-24 px-2.5 py-2 rounded-xl bg-white border border-slate-200 font-mono">
            <button type="button" onclick="this.closest('.mob-pend-row').remove()" class="ml-auto px-2.5 py-2 rounded-xl bg-rose-50 text-rose-600 font-bold">✕</button>
        </div>
        <input type="text" name="pendidikan_institusi[]" placeholder="Nama Sekolah / Universitas" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
        <input type="text" name="pendidikan_jurusan[]" placeholder="Jurusan / Prodi" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
    `;
    wrap.appendChild(div);
}

function addMobKelRow() {
    const wrap = document.getElementById('mob-kel-wrap');
    const div = document.createElement('div');
    div.className = 'mob-kel-row p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2';
    div.innerHTML = `
        <div class="flex items-center gap-2">
            <select name="keluarga_hubungan[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 font-bold">
                <option value="Suami">Suami</option><option value="Istri">Istri</option><option value="Anak">Anak</option>
                <option value="Ayah">Ayah</option><option value="Ibu">Ibu</option><option value="Saudara">Saudara</option><option value="Keluarga">Keluarga</option>
            </select>
            <select name="keluarga_jk[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200"><option value="L">L</option><option value="P">P</option></select>
            <button type="button" onclick="this.closest('.mob-kel-row').remove()" class="ml-auto px-2.5 py-2 rounded-xl bg-rose-50 text-rose-600 font-bold">✕</button>
        </div>
        <input type="text" name="keluarga_nama[]" placeholder="Nama lengkap" class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200">
        <div class="grid grid-cols-2 gap-2">
            <input type="date" name="keluarga_tgl_lahir[]" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200">
            <input type="text" name="keluarga_pekerjaan[]" placeholder="Pekerjaan" class="px-2.5 py-2 rounded-xl bg-white border border-slate-200">
        </div>
        <input type="hidden" name="keluarga_tempat_lahir[]" value="">
        <input type="hidden" name="keluarga_pendidikan[]" value="">
        <input type="hidden" name="keluarga_no_hp[]" value="">
    `;
    wrap.appendChild(div);
}
</script>
