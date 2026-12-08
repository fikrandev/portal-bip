<?php
/**
 * KeterlambatanSiswaController - Modul Kelola Keterlambatan Siswa (Group Kesiswaan)
 * Portal BIP
 *
 * Terhubung langsung dengan fitur Catatan Keterlambatan Siswa pada Portal Guru Mobile.
 */

require_once BASE_PATH . '/modules/kelola-keterlambatan-siswa/models/KeterlambatanSiswaModel.php';

class KeterlambatanSiswaController
{
    public static function index(): void
    {
        KeterlambatanSiswaModel::init();

        $activeTab = trim((string)($_GET['tab'] ?? 'dashboard'));
        if (!in_array($activeTab, ['dashboard', 'data', 'rekap'], true)) {
            $activeTab = 'dashboard';
        }

        $filters = [
            'q'         => trim((string)($_GET['q'] ?? '')),
            'unit'      => strtoupper(trim((string)($_GET['unit'] ?? ''))),
            'kelas'     => trim((string)($_GET['kelas'] ?? '')),
            'status'    => trim((string)($_GET['status'] ?? '')),
            'sumber'    => trim((string)($_GET['sumber'] ?? '')),
            'date_from' => trim((string)($_GET['date_from'] ?? '')),
            'date_to'   => trim((string)($_GET['date_to'] ?? '')),
        ];

        $alertMonth = !empty($_GET['alert_bulan']) ? max(1, min(12, (int)$_GET['alert_bulan'])) : (int)date('n');
        $alertYear  = !empty($_GET['alert_tahun']) ? max(2020, min(2100, (int)$_GET['alert_tahun'])) : (int)date('Y');
        $alertMonthLabel = KeterlambatanSiswaModel::getBulanNama($alertMonth) . ' ' . $alertYear;

        $dashboardData = KeterlambatanSiswaModel::getDashboardData($filters['unit'] ?: null);
        $monthlyAlerts3x = ($alertMonth === (int)date('n') && $alertYear === (int)date('Y'))
            ? ($dashboardData['monthly_alerts_3x'] ?? [])
            : KeterlambatanSiswaModel::getMonthlyThresholdAlerts($alertMonth, $alertYear, 3, $filters['unit'] ?: null);
        $records = ($activeTab === 'data') ? KeterlambatanSiswaModel::getList($filters, 400) : [];
        $ranking = ($activeTab === 'rekap') ? KeterlambatanSiswaModel::getStudentRanking($filters, 300) : [];
        $kelasOptions = KeterlambatanSiswaModel::getKelasOptions($filters['unit']);
        $kelasByUnit = KeterlambatanSiswaModel::getKelasGroupedByUnit();

        $canCreate = RBAC::hasPermission('keterlambatan_siswa.create');
        $canUpdate = RBAC::hasPermission('keterlambatan_siswa.update');
        $canDelete = RBAC::hasPermission('keterlambatan_siswa.delete');
        $canExport = RBAC::hasPermission('keterlambatan_siswa.export') || RBAC::hasPermission('keterlambatan_siswa.view');

        $pageTitle = 'Kelola Keterlambatan Siswa';
        $breadcrumbs = [
            ['label' => 'Kesiswaan', 'url' => url('dashboard')],
            ['label' => 'Kelola Keterlambatan Siswa', 'url' => url('kelola-keterlambatan-siswa')],
            ['label' => match ($activeTab) {
                'data'  => 'Data Keterlambatan',
                'rekap' => 'Rekap & Ranking Siswa',
                default => 'Dashboard',
            }],
        ];
        $customSidebar = BASE_PATH . '/modules/kelola-keterlambatan-siswa/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/kelola-keterlambatan-siswa/views/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function store(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        if (!in_array($returnTab, ['dashboard', 'data', 'rekap'], true)) {
            $returnTab = 'data';
        }
        $redirect = url('kelola-keterlambatan-siswa?tab=' . $returnTab);

        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }

        try {
            $user = Auth::user() ?: [];
            $pencatatId = !empty($user['pegawai_id']) ? (int)$user['pegawai_id'] : (int)(Auth::id() ?? 1);
            $pencatatNama = trim((string)(Auth::name() ?: 'Admin Kesiswaan'));
            $created = KeterlambatanSiswaModel::create($_POST, $pencatatId, $pencatatNama, 'web_admin');
            Response::redirect(
                $redirect,
                'Catatan keterlambatan siswa ' . ($created['nama_siswa'] ?? '') . ' (' . ($created['kode_keterlambatan'] ?? '') . ') berhasil disimpan.',
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan keterlambatan: ' . $e->getMessage(), 'error');
        }
    }

    public static function update(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        if (!in_array($returnTab, ['dashboard', 'data', 'rekap'], true)) {
            $returnTab = 'data';
        }
        $redirect = url('kelola-keterlambatan-siswa?tab=' . $returnTab);

        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::redirect($redirect, 'ID catatan tidak valid.', 'error');
            return;
        }

        try {
            $ok = KeterlambatanSiswaModel::update($id, $_POST);
            if ($ok) {
                Response::redirect($redirect, 'Catatan keterlambatan & status pembinaan berhasil diperbarui.', 'success');
            } else {
                Response::redirect($redirect, 'Data keterlambatan tidak ditemukan.', 'error');
            }
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal memperbarui catatan: ' . $e->getMessage(), 'error');
        }
    }

    public static function delete(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        if (!in_array($returnTab, ['dashboard', 'data', 'rekap'], true)) {
            $returnTab = 'data';
        }
        $redirect = url('kelola-keterlambatan-siswa?tab=' . $returnTab);

        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && KeterlambatanSiswaModel::delete($id)) {
            Response::redirect($redirect, 'Catatan keterlambatan siswa berhasil dihapus.', 'success');
        } else {
            Response::redirect($redirect, 'Data keterlambatan tidak ditemukan.', 'error');
        }
    }

    /**
     * API Live Search Siswa untuk modal input keterlambatan Web Admin
     */
    public static function apiSearchSiswa(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $q     = trim((string)($_GET['q'] ?? ''));
        $unit  = trim((string)($_GET['unit'] ?? ''));
        $kelas = trim((string)($_GET['kelas'] ?? ''));
        $limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 35;

        try {
            $items = KeterlambatanSiswaModel::searchSiswa($q, $unit, $kelas, $limit);
            echo json_encode(['success' => true, 'items' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'items' => [], 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    /**
     * Export Excel (.xlsx) Data Keterlambatan atau Rekap Ranking Siswa
     */
    public static function export(): void
    {
        KeterlambatanSiswaModel::init();
        $mode = trim((string)($_GET['mode'] ?? 'data'));
        $filters = [
            'q'         => trim((string)($_GET['q'] ?? '')),
            'unit'      => strtoupper(trim((string)($_GET['unit'] ?? ''))),
            'kelas'     => trim((string)($_GET['kelas'] ?? '')),
            'status'    => trim((string)($_GET['status'] ?? '')),
            'sumber'    => trim((string)($_GET['sumber'] ?? '')),
            'date_from' => trim((string)($_GET['date_from'] ?? '')),
            'date_to'   => trim((string)($_GET['date_to'] ?? '')),
        ];

        if ($mode === 'rekap') {
            $ranking = KeterlambatanSiswaModel::getStudentRanking($filters, 500);
            $headers = ['No', 'Nama Siswa', 'NISN', 'Unit', 'Kelas', 'Orang Tua', 'Total Terlambat (x)', 'Total Menit', 'Rata-Rata Menit', 'Peringatan', 'Panggilan Ortu', 'Terakhir Terlambat'];
            $rows = [];
            foreach ($ranking as $idx => $r) {
                $ortu = trim((string)($r['nama_ayah'] ?? ''));
                if (!empty($r['nama_ibu'])) {
                    $ortu = $ortu !== '' ? ($ortu . ' / ' . $r['nama_ibu']) : (string)$r['nama_ibu'];
                }
                $rows[] = [
                    $idx + 1,
                    $r['nama_siswa'],
                    $r['nisn'] ?: '-',
                    $r['unit'] ?: '-',
                    $r['kelas'],
                    $ortu ?: '-',
                    (int)$r['total_terlambat'],
                    (int)$r['total_menit'],
                    (float)$r['avg_menit'],
                    (int)$r['cnt_peringatan'],
                    (int)$r['cnt_panggilan'],
                    $r['terakhir_tanggal'] ?: '-',
                ];
            }
            ExcelHelper::exportExcel('rekap_keterlambatan_siswa_' . date('Ymd') . '.xlsx', $headers, $rows, 'Rekap Keterlambatan');
            return;
        }

        $list = KeterlambatanSiswaModel::getList($filters, 1000);
        $headers = ['No', 'Kode', 'Tanggal', 'Jam Datang', 'Menit Telat', 'Nama Siswa', 'NISN', 'Unit', 'Kelas', 'Alasan', 'Tindakan Pembinaan', 'Status', 'Sumber', 'Dicatat Oleh', 'Catatan'];
        $rows = [];
        foreach ($list as $idx => $r) {
            $rows[] = [
                $idx + 1,
                $r['kode_keterlambatan'],
                $r['tanggal'],
                substr((string)$r['jam_kedatangan'], 0, 5),
                (int)$r['menit_terlambat'],
                $r['nama_siswa'],
                $r['nisn'] ?: '-',
                $r['unit'] ?: '-',
                $r['kelas'],
                $r['alasan'],
                $r['tindakan_pembinaan'],
                $r['status'],
                ($r['sumber'] === 'portal_guru') ? 'Portal Guru Mobile' : 'Web Admin',
                $r['pencatat_label'] ?? '-',
                $r['catatan'] ?? '',
            ];
        }
        ExcelHelper::exportExcel('data_keterlambatan_siswa_' . date('Ymd') . '.xlsx', $headers, $rows, 'Keterlambatan Siswa');
    }

    /**
     * Cetak Laporan Resmi A4 (mengacu pada Kop Surat & Footer Pengaturan Sistem)
     */
    public static function cetak(): void
    {
        KeterlambatanSiswaModel::init();
        $mode = trim((string)($_GET['mode'] ?? 'data'));
        if (!in_array($mode, ['data', 'rekap'], true)) {
            $mode = 'data';
        }
        $filters = [
            'q'         => trim((string)($_GET['q'] ?? '')),
            'unit'      => strtoupper(trim((string)($_GET['unit'] ?? ''))),
            'kelas'     => trim((string)($_GET['kelas'] ?? '')),
            'status'    => trim((string)($_GET['status'] ?? '')),
            'sumber'    => trim((string)($_GET['sumber'] ?? '')),
            'date_from' => trim((string)($_GET['date_from'] ?? '')),
            'date_to'   => trim((string)($_GET['date_to'] ?? '')),
        ];

        $records = ($mode === 'data') ? KeterlambatanSiswaModel::getList($filters, 500) : [];
        $ranking = ($mode === 'rekap') ? KeterlambatanSiswaModel::getStudentRanking($filters, 500) : [];

        $unitKey = in_array($filters['unit'], ['PAUD', 'SD', 'SMP', 'SMA'], true) ? $filters['unit'] : 'YAYASAN';
        $unitAssets = class_exists('SuratAssetHelper')
            ? SuratAssetHelper::getUnitAssets($unitKey, true, 'YAYASAN')
            : ['kop_url' => '', 'footer_url' => ''];

        $kepsekNama = '';
        $kepsekNip = '';
        $kepsekJab = 'Kepala Sekolah / Pimpinan Unit';
        try {
            $db = Database::getInstance();
            $sRows = $db->findAll("SELECT setting_key, setting_value FROM `settings` WHERE setting_key LIKE 'kepala_sekolah%' OR setting_key LIKE 'nip_kepsek%' OR setting_key LIKE 'nama_sekolah%'");
            $sMap = [];
            foreach ($sRows as $sr) {
                $sMap[$sr['setting_key']] = trim((string)$sr['setting_value']);
            }
            if (in_array($unitKey, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                $uLow = strtolower($unitKey);
                $kepsekNama = $sMap['kepala_sekolah_' . $unitKey] ?? ($sMap['kepala_sekolah_' . $uLow] ?? '');
                $kepsekNip  = $sMap['nip_kepala_sekolah_' . $unitKey] ?? ($sMap['nip_kepala_sekolah_' . $uLow] ?? ($sMap['nip_kepsek_' . $uLow] ?? ($sMap['nip_kepsek_' . $unitKey] ?? '')));
                $nmSek      = $sMap['nama_sekolah_' . $unitKey] ?? ($sMap['nama_sekolah_' . $uLow] ?? ('Unit ' . $unitKey));
                $kepsekJab  = 'Kepala ' . $nmSek;
            }
        } catch (Throwable $e) {}

        include BASE_PATH . '/modules/kelola-keterlambatan-siswa/views/cetak.php';
        exit;
    }

    /**
     * Cetak Laporan Bulanan Per Kelas Ukuran F4 (215mm x 330mm) + Grafik Persentase
     */
    public static function cetakBulanan(): void
    {
        KeterlambatanSiswaModel::init();

        $month = !empty($_GET['bulan']) ? max(1, min(12, (int)$_GET['bulan'])) : (int)date('n');
        $year  = !empty($_GET['tahun']) ? max(2020, min(2100, (int)$_GET['tahun'])) : (int)date('Y');
        $unit  = strtoupper(trim((string)($_GET['unit'] ?? '')));
        $kelas = trim((string)($_GET['kelas'] ?? ''));

        $report = KeterlambatanSiswaModel::getMonthlyClassReport($month, $year, $unit, $kelas);
        $resolvedUnit = $report['unit'] ?: $unit;
        $unitKey = in_array($resolvedUnit, ['PAUD', 'SD', 'SMP', 'SMA'], true) ? $resolvedUnit : 'YAYASAN';

        $unitAssets = class_exists('SuratAssetHelper')
            ? SuratAssetHelper::getUnitAssets($unitKey, true, 'YAYASAN')
            : ['kop_url' => '', 'footer_url' => ''];

        $kepsekNama = '';
        $kepsekNip  = '';
        $kepsekJab  = 'Kepala Sekolah / Pimpinan Unit';
        $namaSekolah = 'YAYASAN BINA INSAN PALU';

        try {
            $db = Database::getInstance();
            $sRows = $db->findAll("SELECT setting_key, setting_value FROM `settings` WHERE LOWER(setting_key) LIKE 'kepala_sekolah%' OR LOWER(setting_key) LIKE 'nip_kep%' OR LOWER(setting_key) LIKE 'nama_sekolah%'");
            $sMap = [];
            foreach ($sRows as $sr) {
                $k = trim((string)$sr['setting_key']);
                $v = trim((string)$sr['setting_value']);
                $sMap[$k] = $v;
                $sMap[strtolower($k)] = $v;
            }
            if (in_array($unitKey, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                $uLow = strtolower($unitKey);
                $kepsekNama  = $sMap['kepala_sekolah_' . $unitKey] ?? ($sMap['kepala_sekolah_' . $uLow] ?? '');
                $kepsekNip   = $sMap['nip_kepala_sekolah_' . $unitKey] ?? ($sMap['nip_kepala_sekolah_' . $uLow] ?? ($sMap['nip_kepsek_' . $unitKey] ?? ($sMap['nip_kepsek_' . $uLow] ?? '')));
                $namaSekolah = $sMap['nama_sekolah_' . $unitKey] ?? ($sMap['nama_sekolah_' . $uLow] ?? ($unitKey . ' IT BINA INSAN PALU'));
                $kepsekJab   = 'Kepala ' . $namaSekolah;
            }
        } catch (Throwable $e) {}

        include BASE_PATH . '/modules/kelola-keterlambatan-siswa/views/cetak_bulanan_f4.php';
        exit;
    }
}
