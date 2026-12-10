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

        $tab = in_array($_GET['tab'] ?? '', ['dashboard', 'target', 'grup', 'data', 'riwayat', 'laporan'], true) ? $_GET['tab'] : 'dashboard';
        $unit = trim((string)($_GET['unit'] ?? ''));
        $statusFilter = in_array($_GET['status'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['status'] : '';
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['bulan'] ?? '')) ? (string)$_GET['bulan'] : date('Y-m');
        $q = trim((string)($_GET['q'] ?? ''));
        $pegawaiFilter = (int)($_GET['pegawai_id'] ?? 0);
        $tahapFilter = in_array($_GET['tahap'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['tahap'] : '';
        $jenisFilter = in_array($_GET['jenis'] ?? '', QuranPegawaiModel::JENIS_LIST, true) ? $_GET['jenis'] : '';
        $sumberFilter = in_array($_GET['sumber'] ?? '', ['portal_guru', 'web_admin'], true) ? $_GET['sumber'] : '';
        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['start_date'] ?? '')) ? (string)$_GET['start_date'] : '';
        $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['end_date'] ?? '')) ? (string)$_GET['end_date'] : '';

        $targets     = QuranPegawaiModel::getTargets();
        $grupList    = QuranPegawaiModel::getGrupList();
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
            'sumber'        => $sumberFilter,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'q'             => $q,
        ], 500);
        $riwayatSummary = QuranPegawaiModel::getRiwayatSummary($setoranList);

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
            'sumber'     => $sumberFilter,
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ];

        $tabTitles = [
            'dashboard' => "Dashboard Qur'an Pegawai",
            'target'    => 'Target Hafalan Pegawai',
            'grup'      => "Pengaturan Grup Qur'an",
            'data'      => 'Data Hafalan Pegawai',
            'riwayat'   => 'Riwayat Setoran Hafalan',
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
            $userName = (class_exists('Auth') && Auth::name() && Auth::name() !== 'Guest') ? Auth::name() : 'Admin Web';
            $created = QuranPegawaiModel::createSetoran($_POST, $userId, 'web_admin', $userName);
            $returnTab = in_array($_POST['return_tab'] ?? '', ['data', 'riwayat'], true) ? $_POST['return_tab'] : 'riwayat';
            Response::withSuccess(
                url('kelola-quran-pegawai?tab=' . $returnTab),
                'Setoran hafalan ' . ($created['pegawai_nama'] ?? '') . ' (QS. ' . ($created['surah'] ?? '') . ') berhasil disimpan oleh ' . $userName . '.'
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
            $returnTab = in_array($_POST['return_tab'] ?? '', ['data', 'riwayat'], true) ? $_POST['return_tab'] : 'riwayat';
            Response::withSuccess(url('kelola-quran-pegawai?tab=' . $returnTab), 'Data setoran hafalan berhasil diperbarui.');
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
        $returnTab = in_array($_POST['return_tab'] ?? '', ['data', 'riwayat'], true) ? $_POST['return_tab'] : 'riwayat';
        if ($id > 0 && QuranPegawaiModel::deleteSetoran($id)) {
            Response::withSuccess(url('kelola-quran-pegawai?tab=' . $returnTab), 'Data setoran hafalan berhasil dihapus.');
        } else {
            Response::withError(url('kelola-quran-pegawai?tab=' . $returnTab), 'Data setoran tidak ditemukan.');
        }
    }

    public static function exportRiwayat(): void
    {
        QuranPegawaiModel::init();
        $rows = QuranPegawaiModel::getSetoranList([
            'pegawai_id'    => (int)($_GET['pegawai_id'] ?? 0),
            'unit'          => trim((string)($_GET['unit'] ?? '')),
            'tahap_status'  => in_array($_GET['tahap'] ?? '', QuranPegawaiModel::STATUS_LIST, true) ? $_GET['tahap'] : '',
            'jenis_setoran' => in_array($_GET['jenis'] ?? '', QuranPegawaiModel::JENIS_LIST, true) ? $_GET['jenis'] : '',
            'sumber'        => in_array($_GET['sumber'] ?? '', ['portal_guru', 'web_admin'], true) ? $_GET['sumber'] : '',
            'start_date'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['start_date'] ?? '')) ? (string)$_GET['start_date'] : '',
            'end_date'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['end_date'] ?? '')) ? (string)$_GET['end_date'] : '',
            'q'             => trim((string)($_GET['q'] ?? '')),
        ], 1000);

        $fname = 'riwayat_setoran_quran_pegawai_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'No', 'Tanggal Setor', 'NIY', 'Nama Pegawai', 'Unit', 'Tahap Status', 'Jenis Setoran',
            'Juz', 'Surah', 'Ayat', 'Jumlah Baris', 'Jumlah Halaman', 'Predikat',
            'Penyimak', 'Diinput Oleh', 'Sumber Input', 'Waktu Input', 'Catatan'
        ]);
        foreach ($rows as $i => $r) {
            fputcsv($out, [
                $i + 1,
                $r['tanggal'],
                $r['pegawai_niy'] ?: '-',
                $r['pegawai_nama'],
                $r['unit_tugas'] ?: '-',
                $r['tahap_status'],
                $r['jenis_setoran'],
                (int)$r['juz'],
                $r['surah'],
                (int)$r['ayat_mulai'] . '-' . (int)$r['ayat_selesai'],
                (int)$r['jumlah_baris'],
                (float)$r['jumlah_halaman'],
                $r['nilai_predikat'],
                $r['penyimak'] ?: '-',
                $r['penginput_label'] ?: '-',
                ($r['sumber'] ?? '') === 'portal_guru' ? 'Portal Guru Mobile' : 'Web Admin',
                $r['created_at'] ?? '-',
                $r['catatan'] ?: '-',
            ]);
        }
        fclose($out);
        exit;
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

    public static function saveGrup(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-quran-pegawai?tab=grup'), 'Token CSRF tidak valid.');
            return;
        }
        try {
            $userId = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1;
            QuranPegawaiModel::saveGrup($_POST, $userId);
            Response::withSuccess(url('kelola-quran-pegawai?tab=grup'), "Grup Qur'an berhasil disimpan.");
        } catch (Throwable $e) {
            Response::withError(url('kelola-quran-pegawai?tab=grup'), 'Gagal menyimpan grup: ' . $e->getMessage());
        }
    }

    public static function deleteGrup(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-quran-pegawai?tab=grup'), 'Token CSRF tidak valid.');
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            QuranPegawaiModel::deleteGrup($id);
        }
        Response::withSuccess(url('kelola-quran-pegawai?tab=grup'), "Grup Qur'an berhasil dihapus.");
    }

    /**
     * AJAX Drag & Drop endpoint: set/remove Ketua & add/remove/move Anggota Grup Qur'an
     */
    public static function assignGrupMember(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!CSRF::validate()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Token CSRF tidak valid.']);
            exit;
        }

        $action     = trim((string)($_POST['action'] ?? ''));
        $grupId     = (int)($_POST['grup_id'] ?? 0);
        $fromGrupId = (int)($_POST['from_grup_id'] ?? 0);
        $pegawaiId  = (int)($_POST['pegawai_id'] ?? 0);

        try {
            switch ($action) {
                case 'set_ketua':
                    if ($grupId <= 0 || $pegawaiId <= 0) {
                        throw new InvalidArgumentException('Grup dan pegawai tidak valid.');
                    }
                    if ($fromGrupId > 0 && $fromGrupId !== $grupId) {
                        QuranPegawaiModel::removeGrupAnggota($fromGrupId, $pegawaiId);
                    }
                    QuranPegawaiModel::setGrupKetua($grupId, $pegawaiId);
                    $msg = 'Ketua grup berhasil ditetapkan.';
                    break;

                case 'remove_ketua':
                    if ($grupId <= 0) {
                        throw new InvalidArgumentException('Grup tidak valid.');
                    }
                    QuranPegawaiModel::setGrupKetua($grupId, null);
                    $msg = 'Ketua grup berhasil dibatalkan.';
                    break;

                case 'add_anggota':
                    if ($grupId <= 0 || $pegawaiId <= 0) {
                        throw new InvalidArgumentException('Grup dan pegawai tidak valid.');
                    }
                    if ($fromGrupId > 0 && $fromGrupId !== $grupId) {
                        QuranPegawaiModel::moveGrupAnggota($fromGrupId, $grupId, $pegawaiId);
                        $msg = 'Anggota dipindahkan ke grup baru.';
                    } else {
                        QuranPegawaiModel::addGrupAnggota($grupId, $pegawaiId);
                        $msg = 'Anggota berhasil dimasukkan ke grup.';
                    }
                    break;

                case 'remove_anggota':
                    if ($grupId <= 0 || $pegawaiId <= 0) {
                        throw new InvalidArgumentException('Grup dan pegawai tidak valid.');
                    }
                    QuranPegawaiModel::removeGrupAnggota($grupId, $pegawaiId);
                    $msg = 'Anggota berhasil dikeluarkan dari grup.';
                    break;

                default:
                    throw new InvalidArgumentException('Aksi drag & drop tidak dikenal.');
            }

            echo json_encode([
                'success' => true,
                'message' => $msg,
                'groups'  => QuranPegawaiModel::getGrupList(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
