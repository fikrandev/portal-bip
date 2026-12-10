<?php
/**
 * View Detail Buku Angkatan Siswa
 * - Tab 1: Biodata Lengkap 2 Lembar + Pas Foto di Sudut Kanan Bawah
 * - Tab 2: Riwayat Pendidikan (Seluruh Kelas & Wali Kelasnya)
 * - Tab 3: Riwayat Rekap Nilai Setiap Mapel (Matriks + Per Periode)
 * - Tab 4: Prestasi Siswa
 */
$sid = (int)$siswa['id'];
$namaSiswa = trim((string)($siswa['nama_lengkap'] ?: ($siswa['nama'] ?? '-')));
$ksNama = $unitProfile['kepala_sekolah']['nama'] ?? 'Kepala Sekolah';
$ksNip  = $unitProfile['kepala_sekolah']['nip'] ?? '-';
$namaLembaga = $unitProfile['nama_lembaga'] ?? (strtoupper($unit) . ' ISLAM TERPADU BINA INSAN PALU');
$logoUrl = !empty($unitProfile['logo_url']) ? url($unitProfile['logo_url']) : url('public/assets/images/logo.png');

$byPeriode = $riwayatNilai['by_periode'] ?? [];
$matrixPeriods = $riwayatNilai['matrix_periods'] ?? [];
$matrixMapel = $riwayatNilai['matrix_mapel'] ?? [];
?>
<div class="max-w-6xl mx-auto space-y-6">
    <!-- TOP HEADER -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-center gap-4">
            <?php if ($fotoUrl): ?>
                <img src="<?= e($fotoUrl) ?>" alt="Pas Foto" class="w-16 h-20 rounded-2xl object-cover border-2 border-primary-200 shadow-sm shrink-0 bg-slate-100">
            <?php else: ?>
                <div class="w-16 h-20 rounded-2xl bg-primary-50 text-primary-700 border-2 border-dashed border-primary-200 flex flex-col items-center justify-center text-[10px] font-bold text-center shrink-0">
                    <span>3x4</span>
                    <span>Belum Ada</span>
                </div>
            <?php endif; ?>
            <div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="px-2.5 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-200 text-[10.5px] font-bold">Unit <?= e($unit) ?></span>
                    <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10.5px] font-bold">Kelas <?= e($siswa['kelas'] ?: '-') ?></span>
                    <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-bold"><?= e($profil['status_akhir'] ?? ($siswa['status_siswa'] ?: 'Aktif')) ?></span>
                </div>
                <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900 mt-1"><?= e($namaSiswa) ?></h1>
                <p class="text-xs text-slate-500">
                    NIS: <strong><?= e($siswa['nis'] ?: '-') ?></strong> • NISN: <strong><?= e($siswa['nisn'] ?: '-') ?></strong>
                    • Angkatan / TA: <strong><?= e($profil['tahun_angkatan'] ?? ($siswa['ta_nama'] ?: ($siswa['tahun_ajaran'] ?: '-'))) ?></strong>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= url('kelola-buku-angkatan-siswa') ?>" class="px-3.5 py-2 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                &larr; Kembali
            </a>
            <?php if ($canUpdate): ?>
                <button type="button" onclick="document.getElementById('modalEditProfilBA').classList.remove('hidden')" class="px-3.5 py-2 rounded-2xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold cursor-pointer">
                    ✏️ Lengkapi Biodata &amp; Foto
                </button>
            <?php endif; ?>
            <a href="<?= url("kelola-buku-angkatan-siswa/cetak/{$sid}") ?>" target="_blank" class="px-4 py-2 rounded-2xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold shadow-md shadow-primary-500/20">
                🖨️ Cetak Buku Angkatan Lengkap
            </a>
        </div>
    </div>

    <!-- TABS NAVIGATION -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 px-4 pt-3 flex items-center gap-2 overflow-x-auto">
            <?php
            $tabs = [
                'biodata'    => ['label' => '📄 Biodata Lengkap (2 Lembar + Foto)', 'count' => null],
                'pendidikan' => ['label' => '🏫 Riwayat Pendidikan (Kelas & Wali Kelas)', 'count' => count($riwayatPendidikan)],
                'nilai'      => ['label' => '📊 Riwayat Rekap Nilai Mapel', 'count' => count($matrixMapel)],
                'prestasi'   => ['label' => '🏆 Prestasi', 'count' => count($prestasi)],
            ];
            foreach ($tabs as $tk => $ti):
                $active = ($tab === $tk);
            ?>
                <a href="<?= url("kelola-buku-angkatan-siswa/detail/{$sid}?tab={$tk}") ?>"
                   class="px-4 py-2.5 text-xs font-bold border-b-2 whitespace-nowrap transition-colors <?= $active ? 'border-primary-600 text-primary-800 bg-primary-50/50 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                    <?= $ti['label'] ?>
                    <?php if ($ti['count'] !== null): ?>
                        <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] <?= $active ? 'bg-primary-200 text-primary-900' : 'bg-slate-100 text-slate-500' ?>"><?= (int)$ti['count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="p-5 sm:p-6">
            <?php if ($tab === 'biodata'): ?>
                <!-- TAB 1: BIODATA LENGKAP 2 LEMBAR + FOTO DI SUDUT KANAN BAWAH -->
                <div class="space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-slate-500">Pratinjau 2 lembar biodata resmi peserta didik lengkap dengan pas foto di sudut kanan bawah lembar kedua.</p>
                        <a href="<?= url("kelola-buku-angkatan-siswa/cetak/{$sid}?bagian=biodata") ?>" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                            🖨️ Cetak Biodata (2 Lembar)
                        </a>
                    </div>

                    <!-- LEMBAR 1 -->
                    <div class="rounded-3xl border-2 border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-5">
                        <div class="flex items-center justify-between border-b-2 border-slate-800 pb-4">
                            <div class="flex items-center gap-3">
                                <img src="<?= $logoUrl ?>" alt="Logo" class="h-12 w-auto object-contain" onerror="this.style.display='none'">
                                <div>
                                    <div class="text-sm font-black uppercase text-slate-900"><?= e($namaLembaga) ?></div>
                                    <div class="text-[11px] text-slate-500">BUKU ANGKATAN / INDUK PESERTA DIDIK — LEMBAR 1 DARI 2</div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-primary-50 text-primary-800 border border-primary-200 text-xs font-black">LEMBAR 1</span>
                        </div>

                        <!-- A. KETERANGAN PRIBADI -->
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-wider bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-primary-600 text-slate-800 mb-3">A. Keterangan Pribadi Peserta Didik</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2 text-xs">
                                <?php
                                $bagA = [
                                    '1. Nomor Induk Buku Angkatan' => $profil['no_buku_induk'] ?? ($siswa['nis'] ?: '-'),
                                    '2. NIS / NISN' => ($siswa['nis'] ?: '-') . ' / ' . ($siswa['nisn'] ?: '-'),
                                    '3. Nama Lengkap' => strtoupper($namaSiswa),
                                    '4. Jenis Kelamin' => ($siswa['jenis_kelamin'] === 'L' || $siswa['jenis_kelamin'] === 'Laki-Laki') ? 'Laki-Laki' : 'Perempuan',
                                    '5. Tempat, Tanggal Lahir' => ($siswa['tempat_lahir'] ?: '-') . ', ' . BukuAngkatanSiswaModel::formatTanggalIndo($siswa['tgl_lahir'] ?? null),
                                    '6. NIK Anak' => $siswa['no_nik'] ?: '-',
                                    '7. Nomor Kartu Keluarga (KK)' => $siswa['no_kk'] ?: '-',
                                    '8. No. Registrasi Akta Lahir' => $siswa['no_registrasi_akta'] ?: '-',
                                    '9. Agama / Kewarganegaraan' => ($profil['agama'] ?? 'Islam') . ' / ' . ($profil['kewarganegaraan'] ?? 'Indonesia'),
                                    '10. Anak Ke' => $siswa['anak_ke'] ?: '-',
                                    '11. Bahasa Sehari-hari' => $profil['bahasa_sehari_hari'] ?? 'Bahasa Indonesia',
                                    '12. Hobi & Cita-cita' => trim(($profil['hobi_bakat'] ?? '-') . (!empty($profil['cita_cita']) ? ' / ' . $profil['cita_cita'] : '')),
                                ];
                                foreach ($bagA as $lbl => $val): ?>
                                    <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                                        <span class="text-slate-500 font-semibold"><?= e($lbl) ?></span>
                                        <span class="text-slate-900 font-bold text-right"><?= e($val) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- B. TEMPAT TINGGAL & KONTAK -->
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-wider bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-primary-600 text-slate-800 mb-3">B. Keterangan Tempat Tinggal &amp; Kontak</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2 text-xs">
                                <?php
                                $bagB = [
                                    '13. Alamat Lengkap' => $siswa['alamat'] ?: '-',
                                    '14. RT / RW / Dusun' => ($siswa['rt'] ?: '-') . ' / ' . ($siswa['rw'] ?: '-') . ' / ' . ($siswa['dusun'] ?: '-'),
                                    '15. Kelurahan / Kecamatan' => ($siswa['kelurahan'] ?: '-') . ' / ' . ($siswa['kecamatan'] ?: '-'),
                                    '16. Kota / Provinsi / Kode Pos' => ($siswa['kota'] ?: 'Kota Palu') . ', ' . ($siswa['provinsi'] ?: 'Sulawesi Tengah') . ' (' . ($siswa['kode_pos'] ?: '-') . ')',
                                    '17. Tinggal Bersama' => $siswa['tempat_tinggal'] ?: 'Orang Tua',
                                    '18. Moda Transportasi' => $siswa['moda_transportasi'] ?: '-',
                                    '19. No. Telepon / HP Orang Tua' => $siswa['no_hp'] ?: '-',
                                ];
                                foreach ($bagB as $lbl => $val): ?>
                                    <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                                        <span class="text-slate-500 font-semibold"><?= e($lbl) ?></span>
                                        <span class="text-slate-900 font-bold text-right"><?= e($val) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- C. KESEHATAN & JASMANI -->
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-wider bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-primary-600 text-slate-800 mb-3">C. Keterangan Kesehatan &amp; Jasmani</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2 text-xs">
                                <div class="flex justify-between gap-3 py-1 border-b border-slate-100"><span class="text-slate-500 font-semibold">20. Golongan Darah</span><span class="text-slate-900 font-bold"><?= e($profil['golongan_darah'] ?? '-') ?></span></div>
                                <div class="flex justify-between gap-3 py-1 border-b border-slate-100"><span class="text-slate-500 font-semibold">21. Tinggi / Berat Badan</span><span class="text-slate-900 font-bold"><?= e($siswa['tinggi_badan'] ?: '-') ?> cm / <?= e($siswa['berat_badan'] ?: '-') ?> kg</span></div>
                                <div class="flex justify-between gap-3 py-1 border-b border-slate-100"><span class="text-slate-500 font-semibold">22. Kebutuhan Khusus / Alergi</span><span class="text-slate-900 font-bold"><?= e(($siswa['kebutuhan_khusus'] ?: 'Tidak Ada') . (!empty($siswa['nama_alergi']) ? ' (Alergi: ' . $siswa['nama_alergi'] . ')' : '')) ?></span></div>
                                <div class="flex justify-between gap-3 py-1 border-b border-slate-100"><span class="text-slate-500 font-semibold">23. Riwayat Penyakit</span><span class="text-slate-900 font-bold"><?= e($profil['riwayat_penyakit'] ?? '-') ?></span></div>
                            </div>
                        </div>
                    </div>

                    <!-- LEMBAR 2 + PAS FOTO SUDUT KANAN BAWAH -->
                    <div class="rounded-3xl border-2 border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-5">
                        <div class="flex items-center justify-between border-b-2 border-slate-800 pb-3">
                            <div>
                                <div class="text-sm font-black uppercase text-slate-900">BIODATA LANJUTAN &amp; PENGESAHAN — <?= e($namaSiswa) ?></div>
                                <div class="text-[11px] text-slate-500">BUKU ANGKATAN / INDUK PESERTA DIDIK — LEMBAR 2 DARI 2</div>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs font-black">LEMBAR 2</span>
                        </div>

                        <!-- D. ORANG TUA KANDUNG -->
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-wider bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-primary-600 text-slate-800 mb-3">D. Keterangan Orang Tua Kandung</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                                <div class="space-y-1.5 p-3.5 rounded-2xl bg-slate-50/70 border border-slate-100">
                                    <div class="font-black text-slate-800 uppercase text-[11px] mb-2">Data Ayah Kandung</div>
                                    <div class="flex justify-between"><span class="text-slate-500">Nama Ayah</span><span class="font-bold text-slate-900"><?= e($siswa['nama_ayah'] ?: '-') ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">NIK / Tahun Lahir</span><span class="font-bold text-slate-900"><?= e(($siswa['nik_ayah'] ?: '-') . ' / ' . ($siswa['tahun_lahir_ayah'] ?: '-')) ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Pendidikan</span><span class="font-bold text-slate-900"><?= e($siswa['pendidikan_ayah'] ?: '-') ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Pekerjaan / Jabatan</span><span class="font-bold text-slate-900"><?= e(($siswa['pekerjaan_ayah'] ?: '-') . (!empty($siswa['jabatan_ayah']) ? ' (' . $siswa['jabatan_ayah'] . ')' : '')) ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Penghasilan</span><span class="font-bold text-slate-900"><?= e($siswa['penghasilan_ayah'] ?: '-') ?></span></div>
                                </div>
                                <div class="space-y-1.5 p-3.5 rounded-2xl bg-slate-50/70 border border-slate-100">
                                    <div class="font-black text-slate-800 uppercase text-[11px] mb-2">Data Ibu Kandung</div>
                                    <div class="flex justify-between"><span class="text-slate-500">Nama Ibu</span><span class="font-bold text-slate-900"><?= e($siswa['nama_ibu'] ?: '-') ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">NIK / Tahun Lahir</span><span class="font-bold text-slate-900"><?= e(($siswa['nik_ibu'] ?: '-') . ' / ' . ($siswa['tahun_lahir_ibu'] ?: '-')) ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Pendidikan</span><span class="font-bold text-slate-900"><?= e($siswa['pendidikan_ibu'] ?: '-') ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Pekerjaan / Jabatan</span><span class="font-bold text-slate-900"><?= e(($siswa['pekerjaan_ibu'] ?: '-') . (!empty($siswa['jabatan_ibu']) ? ' (' . $siswa['jabatan_ibu'] . ')' : '')) ?></span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">Penghasilan</span><span class="font-bold text-slate-900"><?= e($siswa['penghasilan_ibu'] ?: '-') ?></span></div>
                                </div>
                            </div>
                        </div>

                        <!-- E. WALI & F. PENERIMAAN & G. PERKEMBANGAN -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                            <div>
                                <h3 class="text-xs font-black uppercase tracking-wider bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-primary-600 text-slate-800 mb-2.5">E. Keterangan Wali (Jika Ada)</h3>
                                <div class="space-y-1.5">
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Nama Wali</span><span class="font-bold"><?= e($profil['nama_wali'] ?? '-') ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Hubungan</span><span class="font-bold"><?= e($profil['hubungan_wali'] ?? '-') ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Pekerjaan</span><span class="font-bold"><?= e($profil['pekerjaan_wali'] ?? '-') ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">No. HP Wali</span><span class="font-bold"><?= e($profil['no_hp_wali'] ?? '-') ?></span></div>
                                </div>
                            </div>
                            <div>
                                <h3 class="text-xs font-black uppercase tracking-wider bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-primary-600 text-slate-800 mb-2.5">F. Penerimaan &amp; Kelulusan</h3>
                                <div class="space-y-1.5">
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Asal Sekolah</span><span class="font-bold"><?= e($siswa['asal_sekolah'] ?: '-') ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Tahun Angkatan / Diterima</span><span class="font-bold"><?= e(($profil['tahun_angkatan'] ?? ($siswa['ta_nama'] ?: '-')) . ' / ' . BukuAngkatanSiswaModel::formatTanggalIndo($profil['tanggal_diterima'] ?? null)) ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Diterima di Kelas</span><span class="font-bold"><?= e($profil['diterima_di_kelas'] ?? ($siswa['kelas'] ?: '-')) ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Tanggal Lulus / No. Ijazah</span><span class="font-bold"><?= e(BukuAngkatanSiswaModel::formatTanggalIndo($profil['tanggal_lulus'] ?? null) . ' / ' . ($profil['no_ijazah'] ?? '-')) ?></span></div>
                                    <div class="flex justify-between border-b border-slate-100 py-1"><span class="text-slate-500">Melanjutkan Ke</span><span class="font-bold"><?= e($profil['melanjutkan_ke'] ?? '-') ?></span></div>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($profil['catatan_perkembangan'])): ?>
                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                                <div class="font-bold text-slate-700 mb-1">G. Catatan Perkembangan Peserta Didik:</div>
                                <p class="text-slate-600 leading-relaxed"><?= nl2br(e($profil['catatan_perkembangan'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- FOOTER LEMBAR 2: PENGESAHAN + PAS FOTO DI SUDUT KANAN BAWAH -->
                        <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-end justify-between gap-6">
                            <div class="grid grid-cols-2 gap-8 flex-1 text-center text-xs w-full">
                                <div>
                                    <p class="text-slate-500">Orang Tua / Wali Siswa,</p>
                                    <div class="h-16"></div>
                                    <p class="font-bold text-slate-900 underline"><?= e($siswa['nama_ayah'] ?: ($siswa['nama_ibu'] ?: '............................')) ?></p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Palu, <?= BukuAngkatanSiswaModel::formatTanggalIndo(date('Y-m-d')) ?><br>Kepala Sekolah,</p>
                                    <div class="h-14"></div>
                                    <p class="font-bold text-slate-900 underline"><?= e($ksNama) ?></p>
                                    <p class="text-[10px] text-slate-500">NIP: <?= e($ksNip) ?></p>
                                </div>
                            </div>

                            <!-- KOTAK PAS FOTO SUDUT KANAN BAWAH -->
                            <div class="shrink-0 flex flex-col items-center">
                                <div class="w-28 h-36 rounded-xl border-2 border-slate-800 bg-slate-50 overflow-hidden flex items-center justify-center shadow-sm">
                                    <?php if ($fotoUrl): ?>
                                        <img src="<?= e($fotoUrl) ?>" alt="Pas Foto Siswa" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <span class="text-[11px] font-bold text-slate-400 text-center px-2">Pas Foto<br>3 &times; 4 cm</span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-[10px] font-bold text-slate-500 mt-1">Pas Foto Resmi (Sudut Kanan Bawah)</span>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($tab === 'pendidikan'): ?>
                <!-- TAB 2: RIWAYAT PENDIDIKAN (KELAS & WALI KELAS) -->
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Riwayat Pendidikan — Seluruh Kelas &amp; Wali Kelas</h3>
                            <p class="text-xs text-slate-500">Menampilkan seluruh kelas yang pernah ditempuh siswa beserta nama wali kelasnya (otomatis lintas Tahun Akademik + arsip manual).</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="<?= url("kelola-buku-angkatan-siswa/cetak/{$sid}?bagian=pendidikan") ?>" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                                🖨️ Cetak Riwayat
                            </a>
                            <?php if ($canUpdate): ?>
                                <button type="button" onclick="document.getElementById('modalAddRiwayatPendidikan').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                                    + Tambah Riwayat Kelas &amp; Wali
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (empty($riwayatPendidikan)): ?>
                        <div class="p-10 text-center text-xs text-slate-500 bg-slate-50 rounded-2xl border border-slate-200">
                            Belum ada riwayat pendidikan tercatat. Klik <strong>+ Tambah Riwayat Kelas &amp; Wali</strong> untuk melengkapi.
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse border border-slate-200 rounded-2xl overflow-hidden">
                                <thead class="bg-slate-100 text-slate-700 font-bold">
                                    <tr>
                                        <th class="py-3 px-3 w-12 text-center border border-slate-200">No</th>
                                        <th class="py-3 px-3 border border-slate-200">Tahun Ajaran</th>
                                        <th class="py-3 px-3 border border-slate-200">Unit / Jenjang</th>
                                        <th class="py-3 px-3 border border-slate-200">Kelas / Rombel</th>
                                        <th class="py-3 px-3 border border-slate-200">Wali Kelas</th>
                                        <th class="py-3 px-3 border border-slate-200">Status / Kenaikan</th>
                                        <th class="py-3 px-3 border border-slate-200">Sumber &amp; Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php foreach ($riwayatPendidikan as $i => $rp): ?>
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-3 px-3 text-center border border-slate-200 font-bold text-slate-500"><?= $i + 1 ?></td>
                                            <td class="py-3 px-3 border border-slate-200 font-bold text-slate-900">
                                                <?= e($rp['tahun_ajaran']) ?>
                                                <div class="text-[10px] font-normal text-slate-500"><?= e($rp['semester']) ?></div>
                                            </td>
                                            <td class="py-3 px-3 border border-slate-200 font-semibold text-slate-700"><?= e($rp['unit'] ?: $unit) ?></td>
                                            <td class="py-3 px-3 border border-slate-200">
                                                <span class="px-2.5 py-1 rounded-lg bg-primary-50 text-primary-800 font-extrabold"><?= e($rp['nama_kelas']) ?></span>
                                            </td>
                                            <td class="py-3 px-3 border border-slate-200 font-bold text-slate-900">
                                                <?= e($rp['wali_kelas'] ?: '-') ?>
                                            </td>
                                            <td class="py-3 px-3 border border-slate-200">
                                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><?= e($rp['status_kenaikan']) ?></span>
                                                <?php if (!empty($rp['keterangan'])): ?>
                                                    <div class="text-[10.5px] text-slate-500 mt-0.5"><?= e($rp['keterangan']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 px-3 border border-slate-200 whitespace-nowrap">
                                                <?php if ($rp['source'] === 'manual'): ?>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Arsip Manual</span>
                                                    <?php if ($canUpdate && !empty($rp['id'])): ?>
                                                        <form method="POST" action="<?= url("kelola-buku-angkatan-siswa/riwayat-pendidikan/delete/{$sid}") ?>" onsubmit="return confirm('Hapus baris riwayat pendidikan ini?');" class="inline ml-1.5">
                                                            <?= CSRF::field() ?>
                                                            <input type="hidden" name="row_id" value="<?= (int)$rp['id'] ?>">
                                                            <button type="submit" class="text-rose-600 hover:underline font-bold text-[11px] cursor-pointer">Hapus</button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Otomatis DB</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($tab === 'nilai'): ?>
                <!-- TAB 3: RIWAYAT REKAP NILAI SETIAP MAPEL -->
                <div class="space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Riwayat Rekap Nilai Setiap Mata Pelajaran</h3>
                            <p class="text-xs text-slate-500">Menggabungkan nilai otomatis dari <strong>Kelola Nilai</strong>, <strong>Buku Nilai Guru</strong>, dan arsip nilai raport manual per kelas/semester.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="<?= url("kelola-buku-angkatan-siswa/cetak/{$sid}?bagian=nilai") ?>" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                                🖨️ Cetak Rekap Nilai
                            </a>
                            <?php if ($canUpdate): ?>
                                <button type="button" onclick="document.getElementById('modalAddRiwayatNilai').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                                    + Input / Arsipkan Nilai Mapel
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (empty($matrixMapel)): ?>
                        <div class="p-10 text-center text-xs text-slate-500 bg-slate-50 rounded-2xl border border-slate-200">
                            Belum ada data nilai mata pelajaran untuk siswa ini. Nilai yang diinput di <strong>Kelola Nilai</strong> / <strong>Buku Nilai</strong> akan otomatis tampil di sini, atau klik <strong>+ Input / Arsipkan Nilai Mapel</strong> untuk menambahkan arsip nilai raport.
                        </div>
                    <?php else: ?>
                        <!-- MATRIKS LINTAS KELAS / SEMESTER -->
                        <div class="space-y-2">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">1. Matriks Rekap Nilai Lintas Kelas &amp; Semester</h4>
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left border-collapse border border-slate-200">
                                    <thead class="bg-slate-100 text-slate-700 font-bold">
                                        <tr>
                                            <th class="py-2.5 px-3 border border-slate-200 w-10 text-center">No</th>
                                            <th class="py-2.5 px-3 border border-slate-200">Mata Pelajaran</th>
                                            <?php foreach ($matrixPeriods as $pLabel): ?>
                                                <th class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap"><?= e($pLabel) ?></th>
                                            <?php endforeach; ?>
                                            <th class="py-2.5 px-3 border border-slate-200 text-center bg-primary-50 text-primary-900">Rata-Rata</th>
                                            <th class="py-2.5 px-3 border border-slate-200 text-center bg-primary-50 text-primary-900">Predikat</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php foreach ($matrixMapel as $mi => $mm): ?>
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="py-2.5 px-3 border border-slate-200 text-center text-slate-500"><?= $mi + 1 ?></td>
                                                <td class="py-2.5 px-3 border border-slate-200 font-bold text-slate-900"><?= e($mm['mata_pelajaran']) ?></td>
                                                <?php foreach ($matrixPeriods as $pKey => $_lbl):
                                                    $sc = $mm['scores'][$pKey] ?? null;
                                                ?>
                                                    <td class="py-2.5 px-3 border border-slate-200 text-center font-semibold <?= $sc !== null ? 'text-slate-800' : 'text-slate-300' ?>">
                                                        <?= $sc !== null ? number_format((float)$sc, 1) : '-' ?>
                                                    </td>
                                                <?php endforeach; ?>
                                                <td class="py-2.5 px-3 border border-slate-200 text-center font-black text-primary-800 bg-primary-50/40"><?= number_format((float)$mm['avg'], 1) ?></td>
                                                <td class="py-2.5 px-3 border border-slate-200 text-center font-black bg-primary-50/40">
                                                    <span class="px-2 py-0.5 rounded-lg text-[11px] <?= $mm['predikat'] === 'A' ? 'bg-emerald-100 text-emerald-800' : ($mm['predikat'] === 'B' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800') ?>"><?= e($mm['predikat']) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- RINCIAN PER PERIODE -->
                        <div class="space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">2. Rincian Nilai per Periode (Kelas &amp; Semester)</h4>
                            <?php foreach ($byPeriode as $bp): ?>
                                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                        <div class="text-xs font-extrabold text-slate-900">
                                            <?= e($bp['nama_kelas']) ?> • Semester <?= e($bp['semester']) ?> • TA <?= e($bp['tahun_ajaran']) ?>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full bg-primary-100 text-primary-800 text-[11px] font-black">
                                            Rata-rata: <?= number_format((float)$bp['avg'], 1) ?>
                                        </span>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-xs text-left border-collapse">
                                            <thead class="bg-white text-slate-500 font-bold border-b border-slate-100">
                                                <tr>
                                                    <th class="py-2 px-3 w-10 text-center">No</th>
                                                    <th class="py-2 px-3">Mata Pelajaran</th>
                                                    <th class="py-2 px-3 text-center">KKM</th>
                                                    <th class="py-2 px-3 text-center">Nilai Akhir</th>
                                                    <th class="py-2 px-3 text-center">Predikat</th>
                                                    <th class="py-2 px-3">Sumber / Catatan</th>
                                                    <th class="py-2 px-3 text-right">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <?php foreach ($bp['items'] as $ii => $it): ?>
                                                    <tr>
                                                        <td class="py-2 px-3 text-center text-slate-400"><?= $ii + 1 ?></td>
                                                        <td class="py-2 px-3 font-bold text-slate-800"><?= e($it['mata_pelajaran']) ?></td>
                                                        <td class="py-2 px-3 text-center text-slate-500"><?= (int)$it['kkm'] ?></td>
                                                        <td class="py-2 px-3 text-center font-black text-slate-900"><?= number_format((float)$it['nilai_akhir'], 1) ?></td>
                                                        <td class="py-2 px-3 text-center font-bold"><?= e($it['predikat']) ?></td>
                                                        <td class="py-2 px-3 text-slate-500"><?= e($it['catatan'] ?: '-') ?></td>
                                                        <td class="py-2 px-3 text-right">
                                                            <?php if ($it['source'] === 'manual' && $canUpdate && !empty($it['id'])): ?>
                                                                <form method="POST" action="<?= url("kelola-buku-angkatan-siswa/riwayat-nilai/delete/{$sid}") ?>" onsubmit="return confirm('Hapus arsip nilai mapel ini?');" class="inline">
                                                                    <?= CSRF::field() ?>
                                                                    <input type="hidden" name="row_id" value="<?= (int)$it['id'] ?>">
                                                                    <button type="submit" class="text-rose-600 hover:underline font-bold text-[11px] cursor-pointer">Hapus</button>
                                                                </form>
                                                            <?php else: ?>
                                                                <span class="text-[10px] font-bold text-sky-600">Sinkron Otomatis</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <!-- TAB 4: PRESTASI SISWA -->
                <div class="space-y-3">
                    <h3 class="text-sm font-extrabold text-slate-900">Catatan Prestasi Siswa</h3>
                    <?php if (empty($prestasi)): ?>
                        <div class="p-8 text-center text-xs text-slate-500 bg-slate-50 rounded-2xl border border-slate-200">
                            Belum ada prestasi tercatat untuk siswa ini di Modul Kelola Siswa.
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <?php foreach ($prestasi as $pr): ?>
                                <div class="p-4 rounded-2xl border border-amber-200 bg-amber-50/40 space-y-1 text-xs">
                                    <div class="font-black text-amber-950">🏆 <?= e($pr['nama_prestasi'] ?? ($pr['judul'] ?? 'Prestasi Siswa')) ?></div>
                                    <div class="text-slate-600"><?= e(($pr['tingkat'] ?? '-') . ' • ' . ($pr['juara'] ?? ($pr['peringkat'] ?? '-'))) ?></div>
                                    <div class="text-[11px] text-slate-400"><?= e(BukuAngkatanSiswaModel::formatTanggalIndo($pr['tanggal'] ?? null)) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL EDIT PROFIL TAMBAHAN & UPLOAD PAS FOTO -->
<?php if ($canUpdate): ?>
<div id="modalEditProfilBA" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl w-full max-w-2xl shadow-2xl border border-slate-200 overflow-hidden my-8">
        <div class="px-6 py-4 bg-primary-50/70 border-b border-primary-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Lengkapi Biodata Buku Angkatan &amp; Pas Foto</h3>
                <p class="text-[11px] text-slate-500"><?= e($namaSiswa) ?> — Foto akan tampil di sudut kanan bawah Lembar 2.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalEditProfilBA').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 hover:text-rose-600 font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="<?= url("kelola-buku-angkatan-siswa/profil/save/{$sid}") ?>" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto text-xs">
            <?= CSRF::field() ?>
            <div class="p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                <label class="block font-bold text-emerald-900">Upload Pas Foto Siswa 3&times;4 (Sudut Kanan Bawah Biodata)</label>
                <input type="file" name="foto_pas" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white">
                <p class="text-[10.5px] text-emerald-800/80">Format JPG/PNG/WEBP (Maks 5 MB). Kosongkan jika ingin mempertahankan foto saat ini.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">No. Buku Induk / Angkatan</label>
                    <input type="text" name="no_buku_induk" value="<?= e($profil['no_buku_induk'] ?? ($siswa['nis'] ?? '')) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahun Angkatan</label>
                    <input type="text" name="tahun_angkatan" value="<?= e($profil['tahun_angkatan'] ?? ($siswa['ta_nama'] ?? '')) ?>" placeholder="Mis: Angkatan 2026" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Diterima</label>
                    <input type="date" name="tanggal_diterima" value="<?= e($profil['tanggal_diterima'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Diterima di Kelas</label>
                    <input type="text" name="diterima_di_kelas" value="<?= e($profil['diterima_di_kelas'] ?? ($siswa['kelas'] ?? '')) ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Gol. Darah</label>
                    <input type="text" name="golongan_darah" value="<?= e($profil['golongan_darah'] ?? '') ?>" placeholder="A/B/AB/O" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Agama</label>
                    <input type="text" name="agama" value="<?= e($profil['agama'] ?? 'Islam') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kewarganegaraan</label>
                    <input type="text" name="kewarganegaraan" value="<?= e($profil['kewarganegaraan'] ?? 'Indonesia') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Bahasa Sehari-hari</label>
                    <input type="text" name="bahasa_sehari_hari" value="<?= e($profil['bahasa_sehari_hari'] ?? 'Bahasa Indonesia') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hobi / Bakat</label>
                    <input type="text" name="hobi_bakat" value="<?= e($profil['hobi_bakat'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Cita-cita</label>
                    <input type="text" name="cita_cita" value="<?= e($profil['cita_cita'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Riwayat Penyakit</label>
                <input type="text" name="riwayat_penyakit" value="<?= e($profil['riwayat_penyakit'] ?? '') ?>" placeholder="Kosongkan jika tidak ada" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <div class="pt-2 border-t border-slate-100">
                <div class="font-bold text-slate-800 mb-2">Data Wali (Opsional)</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="nama_wali" value="<?= e($profil['nama_wali'] ?? '') ?>" placeholder="Nama Wali" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <input type="text" name="hubungan_wali" value="<?= e($profil['hubungan_wali'] ?? '') ?>" placeholder="Hubungan (Paman, Kakek, dll.)" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <input type="text" name="pekerjaan_wali" value="<?= e($profil['pekerjaan_wali'] ?? '') ?>" placeholder="Pekerjaan Wali" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <input type="text" name="no_hp_wali" value="<?= e($profil['no_hp_wali'] ?? '') ?>" placeholder="No. HP Wali" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100">
                <div class="font-bold text-slate-800 mb-2">Status Kelulusan / Meninggalkan Sekolah</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select name="status_akhir" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <?php foreach (['Aktif', 'Lulus', 'Pindah Sekolah', 'Keluar'] as $sa): ?>
                            <option value="<?= $sa ?>" <?= (($profil['status_akhir'] ?? ($siswa['status_siswa'] ?? 'Aktif')) === $sa) ? 'selected' : '' ?>><?= $sa ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="tanggal_lulus" value="<?= e($profil['tanggal_lulus'] ?? '') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <input type="text" name="no_ijazah" value="<?= e($profil['no_ijazah'] ?? '') ?>" placeholder="No. Ijazah / SKL" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                    <input type="text" name="melanjutkan_ke" value="<?= e($profil['melanjutkan_ke'] ?? '') ?>" placeholder="Melanjutkan Ke Sekolah..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan Perkembangan Peserta Didik</label>
                <textarea name="catatan_perkembangan" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50"><?= e($profil['catatan_perkembangan'] ?? '') ?></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalEditProfilBA').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-bold cursor-pointer">Simpan Biodata &amp; Foto</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH RIWAYAT PENDIDIKAN (KELAS & WALI KELAS) -->
<div id="modalAddRiwayatPendidikan" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">Tambah Riwayat Kelas &amp; Wali Kelas</h3>
            <button type="button" onclick="document.getElementById('modalAddRiwayatPendidikan').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="<?= url("kelola-buku-angkatan-siswa/riwayat-pendidikan/store/{$sid}") ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahun Ajaran <span class="text-rose-500">*</span></label>
                    <input type="text" name="tahun_ajaran" required placeholder="Contoh: 2023/2024" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unit</label>
                    <select name="unit" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                        <?php foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $u): ?>
                            <option value="<?= $u ?>" <?= ($u === $unit) ? 'selected' : '' ?>><?= $u ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelas / Rombel <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kelas" required placeholder="Contoh: 1 Abu Bakar / 7A" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Semester</label>
                    <input type="text" name="semester" value="Ganjil & Genap" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Wali Kelas</label>
                <input type="text" name="wali_kelas" placeholder="Nama lengkap wali kelas..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Kenaikan</label>
                    <select name="status_kenaikan" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <option value="Naik Kelas">Naik Kelas</option>
                        <option value="Sedang Ditempuh (Aktif)">Sedang Ditempuh (Aktif)</option>
                        <option value="Lulus">Lulus</option>
                        <option value="Tinggal Kelas">Tinggal Kelas</option>
                        <option value="Pindah">Pindah</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <input type="text" name="keterangan" placeholder="Catatan singkat..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAddRiwayatPendidikan').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 text-white font-bold cursor-pointer">Simpan Riwayat</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH ARSIP NILAI MAPEL -->
<div id="modalAddRiwayatNilai" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">Input / Arsipkan Nilai Mata Pelajaran</h3>
            <button type="button" onclick="document.getElementById('modalAddRiwayatNilai').classList.add('hidden')" class="w-8 h-8 rounded-xl bg-white text-slate-500 font-bold text-lg cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="<?= url("kelola-buku-angkatan-siswa/riwayat-nilai/store/{$sid}") ?>" class="p-6 space-y-3.5 text-xs">
            <?= CSRF::field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tahun Ajaran <span class="text-rose-500">*</span></label>
                    <input type="text" name="tahun_ajaran" required value="<?= e($siswa['ta_nama'] ?: ($siswa['tahun_ajaran'] ?? '')) ?>" placeholder="2025/2026" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Semester <span class="text-rose-500">*</span></label>
                    <select name="semester" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kelas <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kelas" required value="<?= e($siswa['kelas'] ?: '') ?>" placeholder="Contoh: 3A" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Mata Pelajaran <span class="text-rose-500">*</span></label>
                <input type="text" name="mata_pelajaran" required placeholder="Contoh: Matematika, Bahasa Indonesia, PAI, IPAS..." class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">KKM</label>
                    <input type="number" name="kkm" value="75" min="1" max="100" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nilai Akhir <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.1" name="nilai_akhir" required min="0" max="100" placeholder="88.5" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-primary-50/40 font-black text-primary-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Predikat (Opsional)</label>
                    <select name="predikat" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Otomatis</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                <input type="text" name="catatan" placeholder="Misal: Nilai Raport Resmi Semester Ganjil" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalAddRiwayatNilai').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-600 text-white font-bold cursor-pointer">Simpan Nilai</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
