<?php
/**
 * BpiGuruController - Controller Modul Kelola BPI Guru (Bina Pribadi Islami / Kelompok UPA)
 * Portal BIP - Yayasan Bina Insan Palu
 */

require_once MODULES_PATH . '/kelola-bpi-guru/models/BpiGuruModel.php';

class BpiGuruController
{
    private static function resolveAccess(): array
    {
        $isSuper = class_exists('Auth') && Auth::isSuperAdmin();
        return [
            'is_super'   => $isSuper,
            'can_view'   => $isSuper || RBAC::hasAnyPermission(['bpi_guru.view', 'bpi_guru.create', 'bpi_guru.update', 'bpi_guru.delete', 'bpi_guru.cetak']),
            'can_create' => $isSuper || RBAC::hasAnyPermission(['bpi_guru.create', 'bpi_guru.update']),
            'can_update' => $isSuper || RBAC::hasPermission('bpi_guru.update'),
            'can_delete' => $isSuper || RBAC::hasPermission('bpi_guru.delete'),
            'can_cetak'  => $isSuper || RBAC::hasAnyPermission(['bpi_guru.cetak', 'bpi_guru.view']),
        ];
    }

    public static function index(): void
    {
        BpiGuruModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            Response::forbidden('Anda tidak memiliki izin mengakses Modul Kelola BPI Guru.');
            return;
        }

        $tab = trim((string)($_GET['tab'] ?? 'dashboard'));
        if (!in_array($tab, ['dashboard', 'absen', 'upa'], true)) {
            $tab = 'dashboard';
        }

        $startDate = trim((string)($_GET['start_date'] ?? date('Y-m-01')));
        $endDate   = trim((string)($_GET['end_date'] ?? date('Y-m-t')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = date('Y-m-t');
        }
        if (strtotime($endDate) < strtotime($startDate)) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
        }

        $kelompokId = (int)($_GET['kelompok_id'] ?? 0);
        $unit       = trim((string)($_GET['unit'] ?? ''));
        $search     = trim((string)($_GET['q'] ?? ''));

        $unitOptions   = BpiGuruModel::getUnitOptions();
        $pegawaiAll    = BpiGuruModel::getPegawaiList();
        $kelompokList  = BpiGuruModel::getKelompokUpaList();
        $dashboardData = BpiGuruModel::getDashboardData($startDate, $endDate, $unit);
        $rekapAbsen    = BpiGuruModel::getRekapAbsensiPegawai($startDate, $endDate, $kelompokId, $unit, $search);
        $pertemuanList = BpiGuruModel::getPertemuanList($startDate, $endDate, $kelompokId, $unit);

        $filters = [
            'tab'         => $tab,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'kelompok_id' => $kelompokId,
            'unit'        => $unit,
            'q'           => $search,
        ];

        $pageTitle = match ($tab) {
            'absen' => 'Data Absen BPI Guru',
            'upa'   => 'Kelompok UPA (Drag & Drop)',
            default => 'Dashboard Kelola BPI Guru',
        };
        $breadcrumbs = [
            ['label' => 'Kepegawaian', 'url' => url('dashboard')],
            ['label' => 'Kelola BPI Guru', 'url' => url('kelola-bpi-guru')],
            ['label' => $pageTitle],
        ];
        $customSidebar = MODULES_PATH . '/kelola-bpi-guru/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/kelola-bpi-guru/views/index.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Buat / Edit Kelompok UPA
     */
    public static function storeUpa(): void
    {
        BpiGuruModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin mengelola Kelompok UPA.');
            return;
        }
        $redirect = url('kelola-bpi-guru?tab=upa');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid, silakan muat ulang halaman.', 'error');
            return;
        }
        try {
            $isEdit = !empty($_POST['id']);
            BpiGuruModel::saveKelompokUpa($_POST, Auth::id());
            Response::redirect($redirect, $isEdit ? 'Kelompok UPA berhasil diperbarui.' : 'Kelompok UPA baru berhasil dibuat. Silakan tarik (drag & drop) nama guru ke dalam kelompok.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan Kelompok UPA: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus Kelompok UPA
     */
    public static function deleteUpa(): void
    {
        BpiGuruModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menghapus Kelompok UPA.');
            return;
        }
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-bpi-guru?tab=upa'), 'Token keamanan tidak valid, silakan muat ulang halaman.', 'error');
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        BpiGuruModel::deleteKelompokUpa($id);
        Response::redirect(url('kelola-bpi-guru?tab=upa'), 'Kelompok UPA beserta daftar anggotanya berhasil dihapus.', 'success');
    }

    /**
     * AJAX Endpoint untuk Drag & Drop Pembina & Anggota Kelompok UPA
     */
    public static function assignUpa(): void
    {
        BpiGuruModel::init();
        header('Content-Type: application/json; charset=utf-8');
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin mengubah anggota Kelompok UPA.']);
            exit;
        }
        if (!CSRF::check()) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid, muat ulang halaman.']);
            exit;
        }

        $action        = trim((string)($_POST['action'] ?? ''));
        $kelompokId    = (int)($_POST['kelompok_id'] ?? 0);
        $pegawaiId     = (int)($_POST['pegawai_id'] ?? 0);
        $fromKelompok  = (int)($_POST['from_kelompok_id'] ?? 0);

        try {
            $msg = 'Perubahan Kelompok UPA tersimpan.';
            switch ($action) {
                case 'set_ketua':
                case 'set_pembina':
                    if ($fromKelompok > 0 && $fromKelompok !== $kelompokId) {
                        BpiGuruModel::removeAnggotaUpa($fromKelompok, $pegawaiId);
                    }
                    BpiGuruModel::setKetuaUpa($kelompokId, $pegawaiId);
                    $msg = 'Ketua Kelompok UPA berhasil diperbarui.';
                    break;
                case 'remove_ketua':
                case 'remove_pembina':
                    BpiGuruModel::setKetuaUpa($kelompokId, null);
                    $msg = 'Ketua Kelompok UPA dibatalkan.';
                    break;
                case 'add_anggota':
                    if ($fromKelompok > 0 && $fromKelompok !== $kelompokId) {
                        BpiGuruModel::moveAnggotaUpa($fromKelompok, $kelompokId, $pegawaiId);
                        $msg = 'Anggota berhasil dipindahkan ke Kelompok UPA tujuan.';
                    } else {
                        BpiGuruModel::addAnggotaUpa($kelompokId, $pegawaiId);
                        $msg = 'Pegawai berhasil dimasukkan ke Kelompok UPA.';
                    }
                    break;
                case 'remove_anggota':
                    BpiGuruModel::removeAnggotaUpa($kelompokId, $pegawaiId);
                    $msg = 'Anggota dikeluarkan dari Kelompok UPA.';
                    break;
                default:
                    echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal.']);
                    exit;
            }

            echo json_encode([
                'success'  => true,
                'message'  => $msg,
                'kelompok' => BpiGuruModel::getKelompokUpaList(),
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * Simpan Pertemuan BPI + Daftar Hadir Anggota Kelompok UPA
     */
    public static function storeAbsen(): void
    {
        BpiGuruModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menginput absensi BPI Guru.');
            return;
        }
        if (!CSRF::validate()) {
            $startDate = trim((string)($_POST['start_date'] ?? date('Y-m-01')));
            $endDate   = trim((string)($_POST['end_date'] ?? date('Y-m-t')));
            $returnTab = trim((string)($_POST['return_tab'] ?? 'absen')) ?: 'absen';
            Response::redirect(url('kelola-bpi-guru?tab=' . urlencode($returnTab) . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)), 'Token keamanan tidak valid, silakan muat ulang halaman.', 'error');
            return;
        }

        $returnTab = trim((string)($_POST['return_tab'] ?? 'absen')) ?: 'absen';
        $startDate = trim((string)($_POST['start_date'] ?? date('Y-m-01')));
        $endDate   = trim((string)($_POST['end_date'] ?? date('Y-m-t')));
        $redirect  = url('kelola-bpi-guru?tab=' . urlencode($returnTab) . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate));

        try {
            $isEdit = !empty($_POST['id']);
            BpiGuruModel::savePertemuanAndAbsensi($_POST, Auth::id());
            Response::redirect($redirect, $isEdit ? 'Data pertemuan & absensi BPI berhasil diperbarui.' : 'Absensi pertemuan BPI berhasil disimpan dan persentase kehadiran diperbarui.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan absensi BPI: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus Pertemuan BPI beserta absensinya
     */
    public static function deletePertemuan(): void
    {
        BpiGuruModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menghapus pertemuan BPI.');
            return;
        }
        if (!CSRF::validate()) {
            $startDate = trim((string)($_POST['start_date'] ?? date('Y-m-01')));
            $endDate   = trim((string)($_POST['end_date'] ?? date('Y-m-t')));
            Response::redirect(url('kelola-bpi-guru?tab=absen&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)), 'Token keamanan tidak valid, silakan muat ulang halaman.', 'error');
            return;
        }

        $id        = (int)($_POST['id'] ?? 0);
        $startDate = trim((string)($_POST['start_date'] ?? date('Y-m-01')));
        $endDate   = trim((string)($_POST['end_date'] ?? date('Y-m-t')));
        BpiGuruModel::deletePertemuan($id);
        Response::redirect(
            url('kelola-bpi-guru?tab=absen&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)),
            'Pertemuan BPI beserta absensinya berhasil dihapus.',
            'success'
        );
    }

    /**
     * Export Rekap Absensi & Persentase Kehadiran BPI Guru ke Excel (.xlsx)
     */
    public static function exportExcel(): void
    {
        BpiGuruModel::init();
        $access = self::resolveAccess();
        if (!$access['can_cetak']) {
            Response::forbidden('Anda tidak memiliki izin export data BPI Guru.');
            return;
        }

        $startDate  = trim((string)($_GET['start_date'] ?? date('Y-m-01')));
        $endDate    = trim((string)($_GET['end_date'] ?? date('Y-m-t')));
        $kelompokId = (int)($_GET['kelompok_id'] ?? 0);
        $unit       = trim((string)($_GET['unit'] ?? ''));
        $search     = trim((string)($_GET['q'] ?? ''));

        $rekap = BpiGuruModel::getRekapAbsensiPegawai($startDate, $endDate, $kelompokId, $unit, $search);
        $headers = ['No', 'Nama Guru / Pegawai', 'NIY', 'Unit', 'Kelompok UPA', 'Ketua UPA', 'Pembina UPA', 'Total Pertemuan', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Persentase Hadir (%)', 'Periode'];
        $periodeStr = BpiGuruModel::formatTanggalIndo($startDate) . ' s.d. ' . BpiGuruModel::formatTanggalIndo($endDate);
        $rows = [];
        foreach ($rekap['rows'] as $i => $r) {
            $rows[] = [
                $i + 1,
                $r['nama'],
                $r['niy'] ?: '-',
                $r['unit_tugas'],
                $r['nama_kelompok'],
                $r['ketua_display'] ?? '-',
                $r['pembina_display'],
                (int)$r['total_pertemuan'],
                (int)$r['hadir'],
                (int)$r['izin'],
                (int)$r['sakit'],
                (int)$r['alpa'],
                (float)$r['persen_hadir'],
                $periodeStr,
            ];
        }
        ExcelHelper::exportExcel("rekap_bpi_guru_{$startDate}_sd_{$endDate}.xlsx", $headers, $rows, 'Rekap BPI Guru');
    }
}
