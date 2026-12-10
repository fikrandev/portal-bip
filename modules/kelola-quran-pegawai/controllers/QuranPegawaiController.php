<?php
/**
 * QuranPegawaiController - Modul Kelola Qur'an Pegawai
 * Portal BIP
 *
 * Fitur:
 * - Dashboard (rekap keseluruhan & grafik pertumbuhan hafalan guru 12 bulan)
 * - Target Hafalan (berbeda untuk Training, Kontrak, Tetap)
 * - Data Hafalan (progres hafalan pegawai dari masa Training s.d. saat ini + input manual)
 * - Laporan Target (evaluasi capaian vs target + Cetak & Export Excel/CSV)
 * - Terhubung real-time dengan input hafalan di Portal Guru Mobile (/mobile/hafalan-quran)
 */

require_once BASE_PATH . '/modules/kelola-quran-pegawai/models/QuranPegawaiModel.php';

class QuranPegawaiController
{
    public static function index(): void
    {
        QuranPegawaiModel::init();

        $tab = in_array($_GET['tab'] ?? '', ['dashboard', 'target', 'data', 'laporan'], true) ? $_GET['tab'] : 'dashboard';
        $unit = trim((string)($_GET['unit'] ?? ''));
        $statusFilter = in_array($_GET['status'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['status'] : '';
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['bulan'] ?? '')) ? (string)$_GET['bulan'] : date('Y-m');
        $q = trim((string)($_GET['q'] ?? ''));
        $pegawaiFilter = (int)($_GET['pegawai_id'] ?? 0);
        $tahapFilter = in_array($_GET['tahap'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['tahap'] : '';
        $jenisFilter = in_array($_GET['jenis'] ?? '', QuranPegawaiModel::JENIS_LIST, true) ? $_GET['jenis'] : '';

        $targets     = QuranPegawaiModel::getTargets();
        $unitOptions = QuranPegawaiModel::getUnitOptions();
        $pegawaiAll  = QuranPegawaiModel::getPegawaiList('', '', '');
        $laporanData = QuranPegawaiModel::getLaporanTargetPegawai($unit, $statusFilter, $bulan, $q);
        $summary     = $laporanData['summary'];
        $laporanRows = $laporanData['rows'];
        $growthChart = QuranPegawaiModel::getGrowthChartData($unit, 12);

        $setoranList = QuranPegawaiModel::getSetoranList([
            'pegawai_id'    => $pegawaiFilter,
            'unit'          => $unit,
            'tahap_status'  => $tahapFilter,
            'jenis_setoran' => $jenisFilter,
            'q'             => $q,
        ], 300);

        $canCreate = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && (RBAC::hasPermission('quran_pegawai.create') || RBAC::hasPermission('quran_pegawai.view'))));
        $canUpdate = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && (RBAC::hasPermission('quran_pegawai.update') || RBAC::hasPermission('quran_pegawai.view'))));
        $canDelete = class_exists('Auth') && (Auth::isSuperAdmin() || (class_exists('RBAC') && (RBAC::hasPermission('quran_pegawai.delete') || RBAC::hasPermission('quran_pegawai.view'))));

        $filters = [
            'tab'        => $tab,
            'unit'       => $unit,
            'status'     => $statusFilter,
            'bulan'      => $bulan,
            'q'          => $q,
            'pegawai_id' => $pegawaiFilter,
            'tahap'      => $tahapFilter,
            'jenis'      => $jenisFilter,
        ];

        $tabTitles = [
            'dashboard' => "Dashboard Qur'an Pegawai",
            'target'    => 'Target Hafalan Pegawai',
            'data'      => 'Data Hafalan Pegawai',
            'laporan'   => 'Laporan Target Hafalan',
        ];
        $pageTitle = $tabTitles[$tab] ?? "Kelola Qur'an Pegawai";
        $breadcrumbs = [
            ['label' => "Kelola Qur'an Pegawai", 'url' => url('kelola-quran-pegawai')],
            ['label' => $pageTitle],
        ];

        ob_start();
        include MODULES_PATH . '/kelola-quran-pegawai/views/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-quran-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function saveTarget(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-quran-pegawai?tab=target'), 'Token CSRF tidak valid.');
            return;
        }
        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            $status = trim((string)($_POST['status_kepegawaian'] ?? ''));
            QuranPegawaiModel::saveTarget($status, $_POST, $userId);
            Response::withSuccess(url('kelola-quran-pegawai?tab=target'), "Target hafalan untuk status {$status} berhasil diperbarui.");
        } catch (Throwable $e) {
            Response::withError(url('kelola-quran-pegawai?tab=target'), 'Gagal menyimpan target: ' . $e->getMessage());
        }
    }

    public static function storeSetoran(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'Token CSRF tidak valid.');
            return;
        }
        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            $created = QuranPegawaiModel::createSetoran($_POST, $userId, 'web_admin');
            Response::withSuccess(
                url('kelola-quran-pegawai?tab=data'),
                'Setoran hafalan ' . ($created['pegawai_nama'] ?? '') . ' (QS. ' . ($created['surah'] ?? '') . ') berhasil disimpan.'
            );
        } catch (Throwable $e) {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'Gagal menyimpan hafalan: ' . $e->getMessage());
        }
    }

    public static function updateSetoran(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'Token CSRF tidak valid.');
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'ID setoran tidak valid.');
            return;
        }
        try {
            QuranPegawaiModel::updateSetoran($id, $_POST);
            Response::withSuccess(url('kelola-quran-pegawai?tab=data'), 'Data setoran hafalan berhasil diperbarui.');
        } catch (Throwable $e) {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'Gagal memperbarui setoran: ' . $e->getMessage());
        }
    }

    public static function deleteSetoran(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'Token CSRF tidak valid.');
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && QuranPegawaiModel::deleteSetoran($id)) {
            Response::withSuccess(url('kelola-quran-pegawai?tab=data'), 'Data setoran hafalan berhasil dihapus.');
        } else {
            Response::withError(url('kelola-quran-pegawai?tab=data'), 'Data setoran tidak ditemukan.');
        }
    }

    public static function exportLaporan(): void
    {
        QuranPegawaiModel::init();
        $unit = trim((string)($_GET['unit'] ?? ''));
        $statusFilter = in_array($_GET['status'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['status'] : '';
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['bulan'] ?? '')) ? (string)$_GET['bulan'] : date('Y-m');
        $q = trim((string)($_GET['q'] ?? ''));

        $data = QuranPegawaiModel::getLaporanTargetPegawai($unit, $statusFilter, $bulan, $q);
        $rows = $data['rows'];

        $fname = 'laporan_target_quran_pegawai_' . $bulan . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'No', 'NIY', 'Nama Pegawai', 'Unit', 'Jabatan', 'Status',
            'Posisi Hafalan Terakhir', 'Ziyadah Training (Hal)', 'Ziyadah Kontrak (Hal)', 'Ziyadah Tetap (Hal)',
            'Total Ziyadah (Hal)', 'Konversi (Juz)', 'Target Total (Juz)', '% Target Total',
            'Capaian Bulan Ini (Hal)', 'Target Bulanan (Hal)', '% Target Bulanan', 'Status Capaian Bulan Ini'
        ]);
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1, $r['niy'], $r['nama'], $r['unit_tugas'], $r['jabatan'], $r['status'],
                $r['posisi_terakhir'], $r['hal_training'], $r['hal_kontrak'], $r['hal_tetap'],
                $r['total_hal_ziyadah'], $r['total_juz_ziyadah'], $r['target_total_juz'], $r['pct_total'] . '%',
                $r['hal_bulan_ini'], $r['target_bulan_hal'], $r['pct_bulan'] . '%', $r['status_capaian'],
            ]);
        }
        fclose($out);
        exit;
    }

    public static function cetakLaporan(): void
    {
        QuranPegawaiModel::init();
        $unit = trim((string)($_GET['unit'] ?? ''));
        $statusFilter = in_array($_GET['status'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['status'] : '';
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['bulan'] ?? '')) ? (string)$_GET['bulan'] : date('Y-m');
        $q = trim((string)($_GET['q'] ?? ''));

        $targets = QuranPegawaiModel::getTargets();
        $data = QuranPegawaiModel::getLaporanTargetPegawai($unit, $statusFilter, $bulan, $q);
        $rows = $data['rows'];
        $summary = $data['summary'];

        $namaLembaga = defined('SYS_APP_NAME') ? SYS_APP_NAME : 'YAYASAN BINA INSAN PALU';
        $logoUrl = (defined('SYS_APP_LOGO') && SYS_APP_LOGO) ? url(SYS_APP_LOGO) : url('public/assets/images/logo.png');

        include MODULES_PATH . '/kelola-quran-pegawai/views/cetak_laporan.php';
        exit;
    }
}
