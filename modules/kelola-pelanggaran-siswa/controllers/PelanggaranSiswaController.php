<?php
/**
 * PelanggaranSiswaController - Modul Kelola Pelanggaran Siswa (Group Kesiswaan)
 * Terhubung dua arah secara real-time dengan Portal Guru Mobile (/mobile/pelanggaran-siswa).
 */

require_once BASE_PATH . '/modules/kelola-pelanggaran-siswa/models/PelanggaranSiswaModel.php';

class PelanggaranSiswaController
{
    private static function extractFilters(): array
    {
        $startDate = trim((string)($_GET['start_date'] ?? ''));
        $endDate   = trim((string)($_GET['end_date'] ?? ''));
        if ($startDate === '' && $endDate === '' && !isset($_GET['all_time'])) {
            $startDate = date('Y-m-01');
            $endDate   = date('Y-m-t');
        }
        return [
            'tab'        => in_array($_GET['tab'] ?? '', ['riwayat', 'rekap', 'statistik'], true) ? $_GET['tab'] : 'riwayat',
            'unit'       => PelanggaranSiswaModel::normalizeUnit($_GET['unit'] ?? ''),
            'kelas'      => trim((string)($_GET['kelas'] ?? '')),
            'kategori'   => trim((string)($_GET['kategori'] ?? '')),
            'status'     => trim((string)($_GET['status'] ?? '')),
            'sumber'     => trim((string)($_GET['sumber'] ?? '')),
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'q'          => trim((string)($_GET['q'] ?? '')),
        ];
    }

    public static function index(): void
    {
        PelanggaranSiswaModel::init();
        $filters = self::extractFilters();

        $summary    = PelanggaranSiswaModel::getSummary($filters);
        $records    = PelanggaranSiswaModel::getList($filters, 400);
        $rekapSiswa = PelanggaranSiswaModel::getRekapSiswa($filters, 150);
        $statistik  = PelanggaranSiswaModel::getStatistikBreakdown($filters);
        $kelasList  = PelanggaranSiswaModel::getKelasOptions($filters['unit']);
        if (empty($kelasList)) {
            $kelasList = PelanggaranSiswaModel::getKelasOptions('');
        }

        $canCreate = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && RBAC::hasPermission('pelanggaran_siswa.create')));
        $canUpdate = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && RBAC::hasPermission('pelanggaran_siswa.update')));
        $canDelete = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && RBAC::hasPermission('pelanggaran_siswa.delete')));
        $canExport = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && (RBAC::hasPermission('pelanggaran_siswa.export') || RBAC::hasPermission('pelanggaran_siswa.view'))));

        $pageTitle = 'Kelola Pelanggaran Siswa';
        $breadcrumbs = [
            ['label' => 'Kesiswaan'],
            ['label' => 'Kelola Pelanggaran Siswa'],
        ];

        ob_start();
        include MODULES_PATH . '/kelola-pelanggaran-siswa/views/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pelanggaran-siswa/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function store(): void
    {
        PelanggaranSiswaModel::init();
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'Token CSRF tidak valid.');
            return;
        }

        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            $userName = (class_exists('Auth') && Auth::name()) ? Auth::name() : 'Admin Kesiswaan';
            $fotoFile = $_FILES['foto_bukti'] ?? null;

            $created = PelanggaranSiswaModel::create($_POST, $userId, $userName, 'web_admin', $fotoFile);
            Response::withSuccess(
                url('kelola-pelanggaran-siswa'),
                'Catatan pelanggaran siswa ' . ($created['nama_siswa'] ?? '') . ' (' . ($created['kode_pelanggaran'] ?? '') . ') berhasil disimpan.'
            );
        } catch (Throwable $e) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'Gagal menyimpan catatan pelanggaran: ' . $e->getMessage());
        }
    }

    public static function update(): void
    {
        PelanggaranSiswaModel::init();
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'Token CSRF tidak valid.');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'ID catatan pelanggaran tidak valid.');
            return;
        }

        try {
            $fotoFile = $_FILES['foto_bukti'] ?? null;
            $ok = PelanggaranSiswaModel::update($id, $_POST, $fotoFile);
            if ($ok) {
                Response::withSuccess(url('kelola-pelanggaran-siswa'), 'Catatan pelanggaran & tindak lanjut pembinaan berhasil diperbarui.');
            } else {
                Response::withError(url('kelola-pelanggaran-siswa'), 'Data pelanggaran tidak ditemukan.');
            }
        } catch (Throwable $e) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'Gagal memperbarui catatan: ' . $e->getMessage());
        }
    }

    public static function delete(): void
    {
        PelanggaranSiswaModel::init();
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'Token CSRF tidak valid.');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::withError(url('kelola-pelanggaran-siswa'), 'ID catatan tidak valid.');
            return;
        }

        if (PelanggaranSiswaModel::delete($id)) {
            Response::withSuccess(url('kelola-pelanggaran-siswa'), 'Catatan pelanggaran siswa berhasil dihapus.');
        } else {
            Response::withError(url('kelola-pelanggaran-siswa'), 'Catatan pelanggaran tidak ditemukan.');
        }
    }

    public static function apiSearchSiswa(): void
    {
        PelanggaranSiswaModel::init();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $q     = trim((string)($_GET['q'] ?? ''));
        $unit  = trim((string)($_GET['unit'] ?? ''));
        $kelas = trim((string)($_GET['kelas'] ?? ''));

        try {
            $items = PelanggaranSiswaModel::searchSiswa($q, $unit, $kelas, 40);
            echo json_encode(['success' => true, 'items' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'items' => [], 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public static function export(): void
    {
        PelanggaranSiswaModel::init();
        $filters = self::extractFilters();
        $records = PelanggaranSiswaModel::getList($filters, 1000);

        $fname = 'pelanggaran_siswa_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'No', 'Kode', 'Tanggal', 'Waktu', 'Unit', 'Kelas', 'NISN', 'Nama Siswa',
            'Kategori', 'Jenis Pelanggaran', 'Poin', 'Lokasi', 'Kronologi',
            'Tindakan Pembinaan', 'Status', 'Pencatat', 'Sumber'
        ]);

        foreach ($records as $i => $r) {
            fputcsv($out, [
                $i + 1,
                $r['kode_pelanggaran'],
                $r['tanggal'],
                substr((string)$r['waktu'], 0, 5),
                $r['unit'] ?: '-',
                $r['kelas'],
                $r['nisn'] ?: '-',
                $r['nama_siswa'],
                $r['kategori'],
                $r['jenis_pelanggaran'],
                (int)$r['poin'],
                $r['lokasi'] ?: '-',
                $r['kronologi'] ?: '-',
                $r['tindakan_pembinaan'],
                $r['status'],
                $r['pencatat_label'] ?: '-',
                ($r['sumber'] ?? '') === 'portal_guru' ? 'Portal Guru Mobile' : 'Admin Web',
            ]);
        }
        fclose($out);
        exit;
    }

    public static function cetak(): void
    {
        PelanggaranSiswaModel::init();
        $filters = self::extractFilters();
        $summary = PelanggaranSiswaModel::getSummary($filters);
        $records = PelanggaranSiswaModel::getList($filters, 500);
        $rekapSiswa = PelanggaranSiswaModel::getRekapSiswa($filters, 150);

        $unitLabel = $filters['unit'] ?: 'Semua Unit';
        $namaLembaga = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'SEKOLAH ISLAM TERPADU BINA INSAN PALU';
        $logoUrl = (defined('SYS_APP_LOGO') && SYS_APP_LOGO) ? url(SYS_APP_LOGO) : url('public/assets/images/logo.png');

        include MODULES_PATH . '/kelola-pelanggaran-siswa/views/cetak.php';
        exit;
    }
}
