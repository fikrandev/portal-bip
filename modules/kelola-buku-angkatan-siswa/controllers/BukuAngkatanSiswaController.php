<?php
/**
 * BukuAngkatanSiswaController - Modul Kelola Buku Angkatan Siswa
 * Portal BIP
 */

require_once BASE_PATH . '/modules/kelola-buku-angkatan-siswa/models/BukuAngkatanSiswaModel.php';

class BukuAngkatanSiswaController
{
    public static function index(): void
    {
        BukuAngkatanSiswaModel::init();

        $optBase = BukuAngkatanSiswaModel::getFilterOptions(0, '');
        $taId = isset($_GET['ta']) ? (int)$_GET['ta'] : (int)($optBase['active_ta_id'] ?? 0);
        if (isset($_GET['ta']) && $_GET['ta'] === 'all') {
            $taId = 0;
        }
        $unit = BukuAngkatanSiswaModel::normalizeUnit($_GET['unit'] ?? '');

        $filters = [
            'unit'              => $unit,
            'tahun_akademik_id' => $taId,
            'kelas'             => trim((string)($_GET['kelas'] ?? '')),
            'status_siswa'      => trim((string)($_GET['status_siswa'] ?? '')),
            'q'                 => trim((string)($_GET['q'] ?? '')),
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $options = BukuAngkatanSiswaModel::getFilterOptions($taId, $unit);
        $result = BukuAngkatanSiswaModel::getStudentList($filters, $page, 25);

        $pageTitle = 'Kelola Buku Angkatan Siswa';
        $breadcrumbs = [
            ['label' => 'Kesiswaan'],
            ['label' => 'Kelola Buku Angkatan Siswa'],
        ];

        ob_start();
        include MODULES_PATH . '/kelola-buku-angkatan-siswa/views/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-buku-angkatan-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function detail(int $id): void
    {
        $book = BukuAngkatanSiswaModel::getFullStudentBook($id);
        if (!$book) {
            Response::withError(url('kelola-buku-angkatan-siswa'), 'Data siswa tidak ditemukan.');
            return;
        }

        $tab = in_array($_GET['tab'] ?? '', ['biodata', 'pendidikan', 'nilai', 'prestasi'], true) ? $_GET['tab'] : 'biodata';
        $canUpdate = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && (RBAC::hasPermission('buku_angkatan.update') || RBAC::hasPermission('buku_angkatan.view'))));

        $siswa = $book['siswa'];
        $profil = $book['profil'];
        $fotoUrl = $book['foto_url'];
        $unit = $book['unit'];
        $unitProfile = $book['unit_profile'];
        $riwayatPendidikan = $book['riwayat_pendidikan'];
        $riwayatNilai = $book['riwayat_nilai'];
        $prestasi = $book['prestasi'];

        $namaSiswa = trim((string)($siswa['nama_lengkap'] ?: ($siswa['nama'] ?? 'Siswa')));
        $pageTitle = 'Buku Angkatan — ' . $namaSiswa;
        $breadcrumbs = [
            ['label' => 'Kelola Buku Angkatan Siswa', 'url' => url('kelola-buku-angkatan-siswa')],
            ['label' => $namaSiswa],
        ];

        ob_start();
        include MODULES_PATH . '/kelola-buku-angkatan-siswa/views/detail.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-buku-angkatan-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function saveProfil(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=biodata"), 'Token CSRF tidak valid.');
            return;
        }
        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            $fotoFile = $_FILES['foto_pas'] ?? null;
            BukuAngkatanSiswaModel::saveProfilTambahan($id, $_POST, $fotoFile, $userId);
            Response::withSuccess(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=biodata"), 'Biodata tambahan & pas foto Buku Angkatan berhasil disimpan.');
        } catch (Throwable $e) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=biodata"), 'Gagal menyimpan profil: ' . $e->getMessage());
        }
    }

    public static function addRiwayatPendidikan(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=pendidikan"), 'Token CSRF tidak valid.');
            return;
        }
        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            BukuAngkatanSiswaModel::addRiwayatPendidikan($id, $_POST, $userId);
            Response::withSuccess(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=pendidikan"), 'Riwayat kelas & wali kelas berhasil ditambahkan.');
        } catch (Throwable $e) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=pendidikan"), 'Gagal menambah riwayat pendidikan: ' . $e->getMessage());
        }
    }

    public static function deleteRiwayatPendidikan(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=pendidikan"), 'Token CSRF tidak valid.');
            return;
        }
        $rowId = (int)($_POST['row_id'] ?? 0);
        if ($rowId > 0) {
            BukuAngkatanSiswaModel::deleteRiwayatPendidikan($rowId, $id);
        }
        Response::withSuccess(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=pendidikan"), 'Riwayat pendidikan manual berhasil dihapus.');
    }

    public static function addRiwayatNilai(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=nilai"), 'Token CSRF tidak valid.');
            return;
        }
        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            BukuAngkatanSiswaModel::addRiwayatNilai($id, $_POST, $userId);
            Response::withSuccess(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=nilai"), 'Rekap nilai mata pelajaran berhasil ditambahkan.');
        } catch (Throwable $e) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=nilai"), 'Gagal menambah nilai mapel: ' . $e->getMessage());
        }
    }

    public static function deleteRiwayatNilai(int $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=nilai"), 'Token CSRF tidak valid.');
            return;
        }
        $rowId = (int)($_POST['row_id'] ?? 0);
        if ($rowId > 0) {
            BukuAngkatanSiswaModel::deleteRiwayatNilai($rowId, $id);
        }
        Response::withSuccess(url("kelola-buku-angkatan-siswa/detail/{$id}?tab=nilai"), 'Arsip nilai manual berhasil dihapus.');
    }

    public static function cetak(int $id): void
    {
        $book = BukuAngkatanSiswaModel::getFullStudentBook($id);
        if (!$book) {
            Response::withError(url('kelola-buku-angkatan-siswa'), 'Data siswa tidak ditemukan.');
            return;
        }

        $section = trim((string)($_GET['bagian'] ?? 'all'));
        $siswa = $book['siswa'];
        $profil = $book['profil'];
        $fotoUrl = $book['foto_url'];
        $unit = $book['unit'];
        $unitProfile = $book['unit_profile'];
        $riwayatPendidikan = $book['riwayat_pendidikan'];
        $riwayatNilai = $book['riwayat_nilai'];
        $prestasi = $book['prestasi'];

        include MODULES_PATH . '/kelola-buku-angkatan-siswa/views/cetak.php';
        exit;
    }
}
