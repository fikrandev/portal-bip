<?php
/**
 * Cetak Resmi Buku Angkatan / Buku Induk Siswa (4 Lembar F4 Portrait)
 * - Lembar 1: Biodata Peserta Didik (Bagian A, B, C)
 * - Lembar 2: Biodata Lanjutan (Bagian D, E, F, G) + Pengesahan + PAS FOTO 3x4 DI SUDUT KANAN BAWAH
 * - Lembar 3: Riwayat Pendidikan (Seluruh Kelas & Wali Kelasnya) + Prestasi
 * - Lembar 4: Riwayat Rekap Nilai Setiap Mata Pelajaran (Matriks + Rincian)
 */
$namaSiswa = trim((string)($siswa['nama_lengkap'] ?: ($siswa['nama'] ?? '-')));
$ksNama = $unitProfile['kepala_sekolah']['nama'] ?? 'Kepala Sekolah';
$ksNip  = $unitProfile['kepala_sekolah']['nip'] ?? '-';
$namaLembaga = $unitProfile['nama_lembaga'] ?? (strtoupper($unit) . ' ISLAM TERPADU BINA INSAN PALU');
$logoUrl = !empty($unitProfile['logo_url']) ? url($unitProfile['logo_url']) : url('public/assets/images/logo.png');

$showBiodata    = ($section === 'all' || $section === 'biodata');
$showPendidikan = ($section === 'all' || $section === 'pendidikan');
$showNilai      = ($section === 'all' || $section === 'nilai');

$byPeriode = $riwayatNilai['by_periode'] ?? [];
$matrixPeriods = $riwayatNilai['matrix_periods'] ?? [];
$matrixMapel = $riwayatNilai['matrix_mapel'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?= function_exists('renderFaviconTags') ? renderFaviconTags() : '' ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Angkatan — <?= e($namaSiswa) ?></title>
    <style>
        @page {
            size: 215mm 330mm;
            margin: 12mm 15mm 14mm 15mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5pt;
            line-height: 1.38;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 20px;
        }
        .sheet {
            width: 215mm;
            min-height: 304mm;
            background: #fff;
            margin: 0 auto 20px auto;
            padding: 14mm 15mm 14mm 15mm;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            position: relative;
            display: flex;
            flex-direction: column;
            page-break-after: always;
        }
        .sheet:last-child {
            page-break-after: auto;
        }
        .kop {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            border-bottom: 2.5px solid #000;
            padding-bottom: 7px;
            margin-bottom: 10px;
            text-align: center;
        }
        .kop img {
            width: 56px;
            height: auto;
            object-fit: contain;
        }
        .kop h1 { font-size: 13pt; margin: 0; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop h2 { font-size: 11.5pt; margin: 2px 0 0; text-transform: uppercase; }
        .kop p  { font-size: 9pt; margin: 2px 0 0; }
        .sheet-tag {
            text-align: right;
            font-size: 8.5pt;
            font-weight: bold;
            color: #334155;
            margin-bottom: 4px;
        }
        .sec-title {
            font-weight: bold;
            font-size: 10.5pt;
            background: #f1f5f9;
            padding: 4px 8px;
            border-left: 4px solid #0f172a;
            margin: 10px 0 6px 0;
            text-transform: uppercase;
        }
        table.bio {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.bio td {
            padding: 3px 4px;
            vertical-align: top;
            font-size: 10.2pt;
        }
        .c-no { width: 5%; }
        .c-lbl { width: 35%; }
        .c-sep { width: 3%; }
        .c-val { width: 57%; font-weight: 500; }

        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9.5pt;
        }
        table.grid th, table.grid td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: top;
        }
        table.grid th {
            background: #fef3c7;
            font-weight: bold;
            text-align: center;
        }
        .tc { text-align: center; }
        .tb { font-weight: bold; }

        /* Lembar 2 Footer: Pengesahan + Pas Foto di Sudut Kanan Bawah */
        .lembar2-footer {
            margin-top: auto;
            padding-top: 14px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 14px;
            page-break-inside: avoid;
        }
        .ttd-wrap {
            flex: 1;
            display: flex;
            justify-content: space-around;
            text-align: center;
            font-size: 10pt;
        }
        .ttd-col {
            width: 46%;
        }
        .ttd-space {
            height: 54px;
        }
        .foto-kanan-bawah {
            width: 30mm;
            height: 40mm;
            border: 1.5px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 8.5pt;
            color: #475569;
            overflow: hidden;
            flex-shrink: 0;
            background: #fff;
        }
        .foto-kanan-bawah img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .toolbar {
            position: fixed;
            top: 14px;
            right: 18px;
            z-index: 999;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            background: #0f766e;
            color: #fff;
            border: none;
            padding: 9px 14px;
            border-radius: 8px;
            font-family: sans-serif;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.18);
        }
        .btn-alt { background: #334155; }
        .btn:hover { opacity: 0.92; }

        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet {
                width: auto;
                min-height: 296mm;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <a class="btn btn-alt" href="<?= url('kelola-buku-angkatan-siswa/cetak/' . (int)$siswa['id'] . '?bagian=all') ?>">Semua (4 Lembar)</a>
        <a class="btn btn-alt" href="<?= url('kelola-buku-angkatan-siswa/cetak/' . (int)$siswa['id'] . '?bagian=biodata') ?>">Biodata (2 Lembar)</a>
        <a class="btn btn-alt" href="<?= url('kelola-buku-angkatan-siswa/cetak/' . (int)$siswa['id'] . '?bagian=pendidikan') ?>">Riwayat Pendidikan</a>
        <a class="btn btn-alt" href="<?= url('kelola-buku-angkatan-siswa/cetak/' . (int)$siswa['id'] . '?bagian=nilai') ?>">Rekap Nilai</a>
        <button class="btn" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
        <button class="btn btn-alt" onclick="window.close()">Tutup</button>
    </div>

    <?php if ($showBiodata): ?>
    <!-- ==========================================================
         LEMBAR 1: BIODATA LENGKAP (HALAMAN 1 DARI 2)
         ========================================================== -->
    <div class="sheet">
        <div class="sheet-tag">BUKU ANGKATAN SISWA — LEMBAR 1 (BIODATA HALAMAN 1/2)</div>
        <div class="kop">
            <img src="<?= $logoUrl ?>" alt="Logo" onerror="this.style.display='none'">
            <div>
                <h1><?= e($namaLembaga) ?></h1>
                <h2>BUKU ANGKATAN / BUKU INDUK PESERTA DIDIK</h2>
                <p>No. Induk: <?= e($profil['no_buku_induk'] ?? ($siswa['nis'] ?: '-')) ?> • NISN: <?= e($siswa['nisn'] ?: '-') ?> • Angkatan: <?= e($profil['tahun_angkatan'] ?? ($siswa['ta_nama'] ?: ($siswa['tahun_ajaran'] ?: '-'))) ?></p>
            </div>
        </div>

        <div class="sec-title">A. Keterangan Pribadi Peserta Didik</div>
        <table class="bio">
            <tr><td class="c-no">1.</td><td class="c-lbl">Nomor Induk Siswa (NIS)</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['nis'] ?: '-') ?></td></tr>
            <tr><td class="c-no">2.</td><td class="c-lbl">Nomor Induk Siswa Nasional (NISN)</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['nisn'] ?: '-') ?></td></tr>
            <tr><td class="c-no">3.</td><td class="c-lbl">Nama Lengkap Peserta Didik</td><td class="c-sep">:</td><td class="c-val" style="text-transform:uppercase; font-weight:bold;"><?= e($namaSiswa) ?></td></tr>
            <tr><td class="c-no">4.</td><td class="c-lbl">Jenis Kelamin</td><td class="c-sep">:</td><td class="c-val"><?= ($siswa['jenis_kelamin'] === 'L' || $siswa['jenis_kelamin'] === 'Laki-Laki') ? 'Laki-Laki' : 'Perempuan' ?></td></tr>
            <tr><td class="c-no">5.</td><td class="c-lbl">Tempat, Tanggal Lahir</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['tempat_lahir'] ?: '-') ?>, <?= e(BukuAngkatanSiswaModel::formatTanggalIndo($siswa['tgl_lahir'] ?? null)) ?></td></tr>
            <tr><td class="c-no">6.</td><td class="c-lbl">Nomor Induk Kependudukan (NIK)</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['no_nik'] ?: '-') ?></td></tr>
            <tr><td class="c-no">7.</td><td class="c-lbl">Nomor Kartu Keluarga (KK)</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['no_kk'] ?: '-') ?></td></tr>
            <tr><td class="c-no">8.</td><td class="c-lbl">Nomor Registrasi Akta Kelahiran</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['no_registrasi_akta'] ?: '-') ?></td></tr>
            <tr><td class="c-no">9.</td><td class="c-lbl">Agama</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['agama'] ?? 'Islam') ?></td></tr>
            <tr><td class="c-no">10.</td><td class="c-lbl">Kewarganegaraan</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['kewarganegaraan'] ?? 'Indonesia') ?></td></tr>
            <tr><td class="c-no">11.</td><td class="c-lbl">Anak Ke</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['anak_ke'] ?: '-') ?></td></tr>
            <tr><td class="c-no">12.</td><td class="c-lbl">Bahasa Sehari-hari di Rumah</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['bahasa_sehari_hari'] ?? 'Bahasa Indonesia') ?></td></tr>
            <tr><td class="c-no">13.</td><td class="c-lbl">Hobi / Bakat</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['hobi_bakat'] ?? '-') ?></td></tr>
            <tr><td class="c-no">14.</td><td class="c-lbl">Cita-cita</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['cita_cita'] ?? '-') ?></td></tr>
        </table>

        <div class="sec-title">B. Keterangan Tempat Tinggal &amp; Kontak</div>
        <table class="bio">
            <tr><td class="c-no">15.</td><td class="c-lbl">Alamat Lengkap</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['alamat'] ?: '-') ?></td></tr>
            <tr><td class="c-no">16.</td><td class="c-lbl">RT / RW / Dusun</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['rt'] ?: '-') ?> / <?= e($siswa['rw'] ?: '-') ?> / <?= e($siswa['dusun'] ?: '-') ?></td></tr>
            <tr><td class="c-no">17.</td><td class="c-lbl">Kelurahan / Desa</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['kelurahan'] ?: '-') ?></td></tr>
            <tr><td class="c-no">18.</td><td class="c-lbl">Kecamatan</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['kecamatan'] ?: '-') ?></td></tr>
            <tr><td class="c-no">19.</td><td class="c-lbl">Kabupaten / Kota &amp; Provinsi</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['kota'] ?: 'Kota Palu') ?>, <?= e($siswa['provinsi'] ?: 'Sulawesi Tengah') ?> (Kode Pos: <?= e($siswa['kode_pos'] ?: '-') ?>)</td></tr>
            <tr><td class="c-no">20.</td><td class="c-lbl">Tinggal Bersama</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['tempat_tinggal'] ?: 'Orang Tua') ?></td></tr>
            <tr><td class="c-no">21.</td><td class="c-lbl">Moda Transportasi ke Sekolah</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['moda_transportasi'] ?: '-') ?></td></tr>
            <tr><td class="c-no">22.</td><td class="c-lbl">Nomor Telepon / HP Orang Tua</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['no_hp'] ?: '-') ?></td></tr>
        </table>

        <div class="sec-title">C. Keterangan Kesehatan &amp; Jasmani</div>
        <table class="bio">
            <tr><td class="c-no">23.</td><td class="c-lbl">Golongan Darah</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['golongan_darah'] ?? '-') ?></td></tr>
            <tr><td class="c-no">24.</td><td class="c-lbl">Tinggi Badan / Berat Badan</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['tinggi_badan'] ?: '-') ?> cm / <?= e($siswa['berat_badan'] ?: '-') ?> kg</td></tr>
            <tr><td class="c-no">25.</td><td class="c-lbl">Kebutuhan Khusus / Alergi</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['kebutuhan_khusus'] ?: 'Tidak Ada') ?><?= !empty($siswa['nama_alergi']) ? ' (Alergi: ' . e($siswa['nama_alergi']) . ')' : '' ?></td></tr>
            <tr><td class="c-no">26.</td><td class="c-lbl">Riwayat Penyakit yang Pernah Diderita</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['riwayat_penyakit'] ?? '-') ?></td></tr>
        </table>
    </div>

    <!-- ==========================================================
         LEMBAR 2: BIODATA LANJUTAN (HALAMAN 2/2) + FOTO SUDUT KANAN BAWAH
         ========================================================== -->
    <div class="sheet">
        <div class="sheet-tag">BUKU ANGKATAN SISWA — LEMBAR 2 (BIODATA HALAMAN 2/2) • <?= e($namaSiswa) ?></div>

        <div class="sec-title" style="margin-top: 0;">D. Keterangan Orang Tua Kandung</div>
        <table class="bio">
            <tr><td class="c-no">27.</td><td class="c-lbl">Nama Ayah Kandung</td><td class="c-sep">:</td><td class="c-val tb"><?= e($siswa['nama_ayah'] ?: '-') ?></td></tr>
            <tr><td class="c-no">28.</td><td class="c-lbl">NIK Ayah / Tahun Lahir</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['nik_ayah'] ?: '-') ?> / <?= e($siswa['tahun_lahir_ayah'] ?: '-') ?></td></tr>
            <tr><td class="c-no">29.</td><td class="c-lbl">Pendidikan Terakhir Ayah</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['pendidikan_ayah'] ?: '-') ?></td></tr>
            <tr><td class="c-no">30.</td><td class="c-lbl">Pekerjaan &amp; Jabatan Ayah</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['pekerjaan_ayah'] ?: '-') ?><?= !empty($siswa['jabatan_ayah']) ? ' (' . e($siswa['jabatan_ayah']) . ')' : '' ?></td></tr>
            <tr><td class="c-no">31.</td><td class="c-lbl">Penghasilan Bulanan Ayah</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['penghasilan_ayah'] ?: '-') ?></td></tr>
            <tr><td colspan="4" style="height: 6px;"></td></tr>
            <tr><td class="c-no">32.</td><td class="c-lbl">Nama Ibu Kandung</td><td class="c-sep">:</td><td class="c-val tb"><?= e($siswa['nama_ibu'] ?: '-') ?></td></tr>
            <tr><td class="c-no">33.</td><td class="c-lbl">NIK Ibu / Tahun Lahir</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['nik_ibu'] ?: '-') ?> / <?= e($siswa['tahun_lahir_ibu'] ?: '-') ?></td></tr>
            <tr><td class="c-no">34.</td><td class="c-lbl">Pendidikan Terakhir Ibu</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['pendidikan_ibu'] ?: '-') ?></td></tr>
            <tr><td class="c-no">35.</td><td class="c-lbl">Pekerjaan &amp; Jabatan Ibu</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['pekerjaan_ibu'] ?: '-') ?><?= !empty($siswa['jabatan_ibu']) ? ' (' . e($siswa['jabatan_ibu']) . ')' : '' ?></td></tr>
            <tr><td class="c-no">36.</td><td class="c-lbl">Penghasilan Bulanan Ibu</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['penghasilan_ibu'] ?: '-') ?></td></tr>
        </table>

        <div class="sec-title">E. Keterangan Wali Peserta Didik</div>
        <table class="bio">
            <tr><td class="c-no">37.</td><td class="c-lbl">Nama Wali</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['nama_wali'] ?? '-') ?></td></tr>
            <tr><td class="c-no">38.</td><td class="c-lbl">Hubungan Keluarga / Pekerjaan</td><td class="c-sep">:</td><td class="c-val"><?= e(($profil['hubungan_wali'] ?? '-') . ' / ' . ($profil['pekerjaan_wali'] ?? '-')) ?></td></tr>
            <tr><td class="c-no">39.</td><td class="c-lbl">Nomor HP / Alamat Wali</td><td class="c-sep">:</td><td class="c-val"><?= e(($profil['no_hp_wali'] ?? '-') . (!empty($profil['alamat_wali']) ? ' — ' . $profil['alamat_wali'] : '')) ?></td></tr>
        </table>

        <div class="sec-title">F. Penerimaan di Sekolah &amp; Pendidikan Sebelumnya</div>
        <table class="bio">
            <tr><td class="c-no">40.</td><td class="c-lbl">Asal Sekolah Sebelumnya</td><td class="c-sep">:</td><td class="c-val"><?= e($siswa['asal_sekolah'] ?: '-') ?></td></tr>
            <tr><td class="c-no">41.</td><td class="c-lbl">Diterima di Satuan Pendidikan</td><td class="c-sep">:</td><td class="c-val tb"><?= e($namaLembaga) ?></td></tr>
            <tr><td class="c-no">42.</td><td class="c-lbl">Diterima di Kelas / Tanggal Diterima</td><td class="c-sep">:</td><td class="c-val">Kelas <?= e($profil['diterima_di_kelas'] ?? ($siswa['kelas'] ?: '-')) ?> / <?= e(BukuAngkatanSiswaModel::formatTanggalIndo($profil['tanggal_diterima'] ?? null)) ?></td></tr>
            <tr><td class="c-no">43.</td><td class="c-lbl">Tahun Angkatan / Tahun Pelajaran</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['tahun_angkatan'] ?? ($siswa['ta_nama'] ?: ($siswa['tahun_ajaran'] ?: '-'))) ?></td></tr>
        </table>

        <div class="sec-title">G. Catatan Perkembangan &amp; Kelulusan / Meninggalkan Sekolah</div>
        <table class="bio">
            <tr><td class="c-no">44.</td><td class="c-lbl">Status Peserta Didik</td><td class="c-sep">:</td><td class="c-val tb"><?= e($profil['status_akhir'] ?? ($siswa['status_siswa'] ?: 'Aktif')) ?></td></tr>
            <tr><td class="c-no">45.</td><td class="c-lbl">Tanggal Lulus / Meninggalkan Sekolah</td><td class="c-sep">:</td><td class="c-val"><?= e(BukuAngkatanSiswaModel::formatTanggalIndo($profil['tanggal_lulus'] ?? null)) ?></td></tr>
            <tr><td class="c-no">46.</td><td class="c-lbl">Nomor Ijazah / SKL</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['no_ijazah'] ?? '-') ?></td></tr>
            <tr><td class="c-no">47.</td><td class="c-lbl">Melanjutkan ke Sekolah / Instansi</td><td class="c-sep">:</td><td class="c-val"><?= e($profil['melanjutkan_ke'] ?? '-') ?></td></tr>
            <tr><td class="c-no">48.</td><td class="c-lbl">Catatan Perkembangan Khusus</td><td class="c-sep">:</td><td class="c-val"><?= nl2br(e($profil['catatan_perkembangan'] ?? '-')) ?></td></tr>
        </table>

        <!-- FOOTER LEMBAR 2: PENGESAHAN + PAS FOTO DI SUDUT KANAN BAWAH -->
        <div class="lembar2-footer">
            <div class="ttd-wrap">
                <div class="ttd-col">
                    <br>Orang Tua / Wali Siswa,
                    <div class="ttd-space"></div>
                    <strong><u><?= e($siswa['nama_ayah'] ?: ($siswa['nama_ibu'] ?: '..............................')) ?></u></strong>
                </div>
                <div class="ttd-col">
                    Palu, <?= e(BukuAngkatanSiswaModel::formatTanggalIndo(date('Y-m-d'))) ?><br>
                    Kepala Sekolah,
                    <div class="ttd-space"></div>
                    <strong><u><?= e($ksNama) ?></u></strong><br>
                    <small>NIP: <?= e($ksNip) ?></small>
                </div>
            </div>
            <div class="foto-kanan-bawah">
                <?php if ($fotoUrl): ?>
                    <img src="<?= e($fotoUrl) ?>" alt="Pas Foto 3x4">
                <?php else: ?>
                    <div>Pas Foto<br>3 &times; 4 cm</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($showPendidikan): ?>
    <!-- ==========================================================
         LEMBAR 3: RIWAYAT PENDIDIKAN (KELAS & WALI KELAS) + PRESTASI
         ========================================================== -->
    <div class="sheet">
        <div class="sheet-tag">BUKU ANGKATAN SISWA — LEMBAR 3 (RIWAYAT PENDIDIKAN &amp; WALI KELAS)</div>
        <div class="kop">
            <img src="<?= $logoUrl ?>" alt="Logo" onerror="this.style.display='none'">
            <div>
                <h1><?= e($namaLembaga) ?></h1>
                <h2>RIWAYAT PENDIDIKAN, KELAS &amp; WALI KELAS SISWA</h2>
                <p>Nama: <strong><?= e($namaSiswa) ?></strong> • NIS: <?= e($siswa['nis'] ?: '-') ?> • NISN: <?= e($siswa['nisn'] ?: '-') ?></p>
            </div>
        </div>

        <div class="sec-title">A. Riwayat Kelas &amp; Wali Kelas Peserta Didik</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 15%;">Tahun Ajaran</th>
                    <th style="width: 12%;">Semester</th>
                    <th style="width: 8%;">Unit</th>
                    <th style="width: 17%;">Kelas / Rombel</th>
                    <th style="width: 24%;">Nama Wali Kelas</th>
                    <th style="width: 18%;">Status / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatPendidikan)): ?>
                    <tr><td colspan="7" class="tc" style="padding: 14px;">Belum ada riwayat pendidikan tercatat.</td></tr>
                <?php else: foreach ($riwayatPendidikan as $i => $rp): ?>
                    <tr>
                        <td class="tc"><?= $i + 1 ?></td>
                        <td class="tc tb"><?= e($rp['tahun_ajaran']) ?></td>
                        <td class="tc"><?= e($rp['semester']) ?></td>
                        <td class="tc"><?= e($rp['unit'] ?: $unit) ?></td>
                        <td class="tc tb"><?= e($rp['nama_kelas']) ?></td>
                        <td class="tb"><?= e($rp['wali_kelas'] ?: '-') ?></td>
                        <td><?= e($rp['status_kenaikan']) ?><?= !empty($rp['keterangan']) && $rp['source'] === 'manual' ? '<br><small>' . e($rp['keterangan']) . '</small>' : '' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <div class="sec-title">B. Catatan Prestasi &amp; Penghargaan Siswa</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 18%;">Tanggal</th>
                    <th style="width: 40%;">Nama Prestasi / Lomba</th>
                    <th style="width: 18%;">Tingkat</th>
                    <th style="width: 18%;">Peringkat / Juara</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prestasi)): ?>
                    <tr><td colspan="5" class="tc" style="padding: 12px;">Belum ada catatan prestasi.</td></tr>
                <?php else: foreach ($prestasi as $pi => $pr): ?>
                    <tr>
                        <td class="tc"><?= $pi + 1 ?></td>
                        <td class="tc"><?= e(BukuAngkatanSiswaModel::formatTanggalIndo($pr['tanggal'] ?? null)) ?></td>
                        <td class="tb"><?= e($pr['nama_prestasi'] ?? ($pr['judul'] ?? '-')) ?></td>
                        <td class="tc"><?= e($pr['tingkat'] ?? '-') ?></td>
                        <td class="tc tb"><?= e($pr['juara'] ?? ($pr['peringkat'] ?? '-')) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <div class="lembar2-footer" style="justify-content: flex-end;">
            <div style="width: 45%; text-align: center; font-size: 10pt;">
                Palu, <?= e(BukuAngkatanSiswaModel::formatTanggalIndo(date('Y-m-d'))) ?><br>
                Kepala Sekolah,
                <div class="ttd-space"></div>
                <strong><u><?= e($ksNama) ?></u></strong><br>
                <small>NIP: <?= e($ksNip) ?></small>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($showNilai): ?>
    <!-- ==========================================================
         LEMBAR 4: RIWAYAT REKAP NILAI SETIAP MATA PELAJARAN
         ========================================================== -->
    <div class="sheet">
        <div class="sheet-tag">BUKU ANGKATAN SISWA — LEMBAR 4 (RIWAYAT REKAP NILAI SETIAP MAPEL)</div>
        <div class="kop">
            <img src="<?= $logoUrl ?>" alt="Logo" onerror="this.style.display='none'">
            <div>
                <h1><?= e($namaLembaga) ?></h1>
                <h2>RIWAYAT REKAPITULASI NILAI SETIAP MATA PELAJARAN</h2>
                <p>Nama: <strong><?= e($namaSiswa) ?></strong> • NIS: <?= e($siswa['nis'] ?: '-') ?> • NISN: <?= e($siswa['nisn'] ?: '-') ?></p>
            </div>
        </div>

        <div class="sec-title">A. Matriks Rekapitulasi Nilai Lintas Kelas &amp; Semester</div>
        <?php if (empty($matrixMapel)): ?>
            <p style="font-size: 10pt; text-align: center; padding: 18px; border: 1px dashed #64748b;">Belum ada data nilai mata pelajaran yang tercatat untuk siswa ini.</p>
        <?php else: ?>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th>Mata Pelajaran</th>
                        <?php foreach ($matrixPeriods as $pLabel): ?>
                            <th style="font-size: 8.5pt;"><?= e($pLabel) ?></th>
                        <?php endforeach; ?>
                        <th style="width: 10%;">Rata-Rata</th>
                        <th style="width: 8%;">Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matrixMapel as $mi => $mm): ?>
                        <tr>
                            <td class="tc"><?= $mi + 1 ?></td>
                            <td class="tb"><?= e($mm['mata_pelajaran']) ?></td>
                            <?php foreach ($matrixPeriods as $pKey => $_lbl):
                                $sc = $mm['scores'][$pKey] ?? null;
                            ?>
                                <td class="tc"><?= $sc !== null ? number_format((float)$sc, 1) : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="tc tb"><?= number_format((float)$mm['avg'], 1) ?></td>
                            <td class="tc tb"><?= e($mm['predikat']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="sec-title">B. Rincian Rekap Nilai per Periode</div>
            <?php foreach ($byPeriode as $bp): ?>
                <div style="font-weight: bold; font-size: 9.8pt; margin: 8px 0 3px;">
                    • <?= e($bp['nama_kelas']) ?> — Semester <?= e($bp['semester']) ?> — Tahun Ajaran <?= e($bp['tahun_ajaran']) ?> (Rata-rata: <?= number_format((float)$bp['avg'], 1) ?>)
                </div>
                <table class="grid">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No</th>
                            <th style="width: 44%;">Mata Pelajaran</th>
                            <th style="width: 12%;">KKM</th>
                            <th style="width: 14%;">Nilai Akhir</th>
                            <th style="width: 10%;">Predikat</th>
                            <th style="width: 14%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bp['items'] as $ii => $it): ?>
                            <tr>
                                <td class="tc"><?= $ii + 1 ?></td>
                                <td><?= e($it['mata_pelajaran']) ?></td>
                                <td class="tc"><?= (int)$it['kkm'] ?></td>
                                <td class="tc tb"><?= number_format((float)$it['nilai_akhir'], 1) ?></td>
                                <td class="tc tb"><?= e($it['predikat']) ?></td>
                                <td class="tc"><?= ((float)$it['nilai_akhir'] >= (int)$it['kkm']) ? 'Tuntas' : 'Perlu Bimbingan' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="lembar2-footer" style="justify-content: flex-end;">
            <div style="width: 45%; text-align: center; font-size: 10pt;">
                Palu, <?= e(BukuAngkatanSiswaModel::formatTanggalIndo(date('Y-m-d'))) ?><br>
                Kepala Sekolah,
                <div class="ttd-space"></div>
                <strong><u><?= e($ksNama) ?></u></strong><br>
                <small>NIP: <?= e($ksNip) ?></small>
            </div>
        </div>
    </div>
    <?php endif; ?>

</body>
</html>
