<?php
/**
 * ProkerController - Controller Modul Program Kerja (Proker) Support System (Group: Administrasi)
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur:
 * - Khusus Pegawai Support System, Atasan Langsung, dan Admin
 * - Input Proker oleh Staff maupun Atasan Langsung (jika Staff input, otomatis tampil & notif ke Atasan Langsung)
 * - Matrix Realisasi interaktif sesuai Bulan (Jan–Des) dan Tanggal (1–31) dengan status:
 *   Hijau (terlaksana), Kuning (on_progress), Merah (tidak_terlaksana)
 * - Cetak Matrix F4 Landscape & Export Excel
 */

require_once MODULES_PATH . '/kelola-proker/models/ProkerModel.php';

class ProkerController
{
    private static function buildBackUrl(array $src): string
    {
        $q = [];
        foreach (['tab', 'tahun', 'bulan', 'filter_bulan', 'mode_matrix', 'scope_bulan', 'pegawai_id', 'unit', 'status', 'search'] as $k) {
            if (isset($src[$k]) && $src[$k] !== '') {
                $q[$k] = $src[$k];
            }
        }
        return 'kelola-proker' . (!empty($q) ? '?' . http_build_query($q) : '');
    }

    public static function index(): void
    {
        ProkerModel::init();
        $scope = ProkerModel::resolveViewerScope();
        if (empty($scope['can_view'])) {
            Response::forbidden('Modul Proker Support System khusus untuk pegawai Support System, Atasan Langsung, atau Admin.');
            return;
        }

        $tab = trim((string)($_GET['tab'] ?? 'dashboard'));
        if (!in_array($tab, ['dashboard', 'matrix', 'program'], true)) {
            $tab = 'dashboard';
        }

        $tahun = !empty($_GET['tahun']) ? max(2020, min(2035, (int)$_GET['tahun'])) : (int)date('Y');
        $modeMatrix = (($_GET['mode_matrix'] ?? 'tanggal') === 'bulan') ? 'bulan' : 'tanggal';
        $filterBulan = isset($_GET['filter_bulan']) ? max(0, min(12, (int)$_GET['filter_bulan'])) : 0;
        $bulan = !empty($_GET['bulan'])
            ? max(1, min(12, (int)$_GET['bulan']))
            : ($filterBulan > 0 ? $filterBulan : (int)date('n'));
        $scopeBulan = isset($_GET['scope_bulan']) ? ((int)$_GET['scope_bulan'] === 1) : false;

        // Untuk tab Matrix Per Tanggal, bulan aktif selalu menjadi periode progres bulan tersebut
        $activeStatsBulan = ($tab === 'matrix' && $modeMatrix === 'tanggal') ? $bulan : $filterBulan;

        $filters = [
            'tahun'           => $tahun,
            'bulan'           => $activeStatsBulan > 0 ? $activeStatsBulan : $bulan,
            'filter_bulan'    => $filterBulan,
            'mode_matrix'     => $modeMatrix,
            'scope_bulan'     => $scopeBulan ? 1 : 0,
            'pegawai_id'      => !empty($_GET['pegawai_id']) ? (int)$_GET['pegawai_id'] : 0,
            'unit'            => trim((string)($_GET['unit'] ?? '')),
            'status'          => trim((string)($_GET['status'] ?? '')),
            'search'          => trim((string)($_GET['search'] ?? '')),
            'filter_by_bulan' => false,
        ];

        // Ambil semua program tahun tersebut dulu agar ringkasan progres 12 bulan (Jan–Des) akurat
        $allYearPrograms = ProkerModel::getProgramsWithMatrix($scope, $filters);
        $stats = ProkerModel::computeDashboardStats($allYearPrograms, $tahun, $activeStatsBulan);

        // Terapkan filter daftar baris ke bulan tertentu jika user memfilter bulan (di Dashboard/Program) atau mengaktifkan "Hanya Proker Bulan Ini" di Matrix
        $shouldFilterRowsByMonth = ($tab !== 'matrix' && $filterBulan > 0) || ($tab === 'matrix' && $modeMatrix === 'tanggal' && $scopeBulan);
        if ($shouldFilterRowsByMonth) {
            $mTarget = $activeStatsBulan > 0 ? $activeStatsBulan : $bulan;
            $programs = array_values(array_filter($allYearPrograms, static function ($pr) use ($tahun, $mTarget) {
                $ev = ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $mTarget);
                return !empty($ev['relevant']);
            }));
        } else {
            $programs = $allYearPrograms;
        }

        // Jika filter status dipilih saat filter bulan aktif, sesuaikan status berdasarkan bulan tersebut
        if (!empty($filters['status']) && $activeStatsBulan > 0) {
            $stWant = $filters['status'];
            // Re-fetch tanpa filter status SQL lalu filter berdasar status efektif bulan terpilih
            $noStFilters = $filters;
            $noStFilters['status'] = '';
            $allYearNoSt = ProkerModel::getProgramsWithMatrix($scope, $noStFilters);
            $stats = ProkerModel::computeDashboardStats($allYearNoSt, $tahun, $activeStatsBulan);
            $programs = array_values(array_filter($allYearNoSt, static function ($pr) use ($tahun, $activeStatsBulan, $stWant) {
                $ev = ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $activeStatsBulan);
                return !empty($ev['relevant']) && $ev['status'] === $stWant;
            }));
        }

        $selectablePegawai = ProkerModel::getSelectablePegawaiForViewer($scope);

        $daysInMonth = (int)date('t', mktime(0, 0, 0, $bulan, 1, $tahun));

        // Daftar unit unik untuk filter
        $unitSet = [];
        foreach ($selectablePegawai as $sp) {
            $u = trim((string)($sp['unit_efektif'] ?? ''));
            if ($u !== '') {
                $unitSet[$u] = $u;
            }
        }
        foreach ($allYearPrograms as $pr) {
            $u = trim((string)($pr['unit'] ?? ''));
            if ($u !== '') {
                $unitSet[$u] = $u;
            }
        }
        $unitOptions = array_values($unitSet);
        sort($unitOptions);

        // Ringkasan capaian per PIC / Staff (mengikuti filter bulan jika aktif!)
        $staffBreakdown = [];
        foreach ($programs as $pr) {
            $pid = (int)$pr['pegawai_id'];
            if (!isset($staffBreakdown[$pid])) {
                $staffBreakdown[$pid] = [
                    'pegawai_id'       => $pid,
                    'nama'             => $pr['peg_nama_tampil'],
                    'jabatan'          => $pr['jabatan'] ?: 'Support System',
                    'unit'             => $pr['unit'] ?: 'Yayasan',
                    'atasan_nama'      => $pr['atasan_nama_tampil'] ?: '-',
                    'total'            => 0,
                    'terlaksana'       => 0,
                    'on_progress'      => 0,
                    'tidak_terlaksana' => 0,
                    'rencana'          => 0,
                ];
            }
            $staffBreakdown[$pid]['total']++;
            if ($activeStatsBulan > 0) {
                $evSt = ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $activeStatsBulan);
                $st = (string)($evSt['status'] ?? 'rencana');
            } else {
                $st = (string)($pr['status_program'] ?? 'rencana');
            }
            if (isset($staffBreakdown[$pid][$st])) {
                $staffBreakdown[$pid][$st]++;
            } else {
                $staffBreakdown[$pid]['rencana']++;
            }
        }
        foreach ($staffBreakdown as &$sb) {
            $sb['pct_terlaksana'] = $sb['total'] > 0 ? round(($sb['terlaksana'] / $sb['total']) * 100, 1) : 0.0;
        }
        unset($sb);
        $staffBreakdown = array_values($staffBreakdown);
        usort($staffBreakdown, static fn($a, $b) => strcmp($a['nama'], $b['nama']));

        $pageTitle = 'Proker Support System';
        $breadcrumbs = [
            ['label' => 'Administrasi', 'url' => url('dashboard')],
            ['label' => 'Proker Support System', 'url' => url('kelola-proker')],
            ['label' => match ($tab) {
                'matrix'  => 'Matrix Proker (Bulan & Tanggal)',
                'program' => 'Daftar Program Kerja',
                default   => 'Dashboard Proker',
            }],
        ];
        $customSidebar = MODULES_PATH . '/kelola-proker/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/kelola-proker/views/index.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storeProgram(): void
    {
        ProkerModel::init();
        if (!CSRF::validate()) {
            redirect(self::buildBackUrl($_POST), 'Token keamanan tidak valid. Silakan coba lagi.', 'error');
            return;
        }

        $scope = ProkerModel::resolveViewerScope();
        $id = (int)($_POST['id'] ?? 0);
        if (empty($scope['can_view']) || ($id > 0 ? empty($scope['can_update']) : empty($scope['can_create']))) {
            Response::forbidden('Anda tidak memiliki izin menyimpan Program Kerja.');
            return;
        }

        try {
            $actorNama = (class_exists('Auth') && Auth::name()) ? Auth::name() : 'Pegawai';
            ProkerModel::saveProgram($_POST, $scope, $actorNama);
            $msg = $id > 0
                ? 'Program Kerja Support System berhasil diperbarui.'
                : 'Program Kerja Support System berhasil ditambahkan dan otomatis tersinkron ke Matrix.';
            redirect(self::buildBackUrl($_POST), $msg, 'success');
        } catch (Throwable $e) {
            redirect(self::buildBackUrl($_POST), 'Gagal menyimpan Program Kerja: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteProgram(): void
    {
        ProkerModel::init();
        if (!CSRF::validate()) {
            redirect(self::buildBackUrl($_POST), 'Token keamanan tidak valid.', 'error');
            return;
        }

        $scope = ProkerModel::resolveViewerScope();
        if (empty($scope['can_view']) || empty($scope['can_delete'])) {
            Response::forbidden('Anda tidak memiliki izin menghapus Program Kerja.');
            return;
        }

        try {
            $id = (int)($_POST['id'] ?? 0);
            ProkerModel::deleteProgram($id, $scope);
            redirect(self::buildBackUrl($_POST), 'Program Kerja berhasil dihapus beserta catatan Matrix-nya.', 'success');
        } catch (Throwable $e) {
            redirect(self::buildBackUrl($_POST), 'Gagal menghapus Program Kerja: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * AJAX JSON endpoint untuk mengubah status sel Matrix (Hijau / Kuning / Merah / Kosong)
     */
    public static function toggleMatrix(): void
    {
        ProkerModel::init();
        if (!CSRF::check()) {
            Response::json(['success' => false, 'message' => 'Sesi CSRF habis. Silakan muat ulang halaman.'], 403);
            return;
        }

        $scope = ProkerModel::resolveViewerScope();
        if (empty($scope['can_view']) || empty($scope['can_update'])) {
            Response::json(['success' => false, 'message' => 'Anda tidak memiliki izin memperbarui Matrix Proker.'], 403);
            return;
        }

        $payload = $_POST;
        if (empty($payload['program_id'])) {
            $raw = file_get_contents('php://input');
            if ($raw) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $payload = array_merge($payload, $decoded);
                }
            }
        }

        try {
            $programId   = (int)($payload['program_id'] ?? 0);
            $modePeriode = trim((string)($payload['mode_periode'] ?? 'tanggal'));
            $tanggal     = trim((string)($payload['tanggal'] ?? ''));
            $status      = trim((string)($payload['status'] ?? ''));
            $catatan     = trim((string)($payload['catatan'] ?? ''));
            $actorNama   = (class_exists('Auth') && Auth::name()) ? Auth::name() : 'Pegawai';

            $res = ProkerModel::setMatrixCell($programId, $modePeriode, $tanggal, $status, $catatan, $scope, $actorNama);
            Response::json([
                'success'        => true,
                'status'         => $res['status'],
                'program_status' => $res['program_status'],
                'counts'         => $res['counts'],
                'catatan'        => $catatan,
                'updated_by'     => $actorNama,
            ]);
        } catch (Throwable $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Cetak Matrix Proker Support System — F4 Landscape (330mm x 215mm)
     */
    public static function cetakMatrix(): void
    {
        ProkerModel::init();
        $scope = ProkerModel::resolveViewerScope();
        if (empty($scope['can_view']) || empty($scope['can_export'])) {
            Response::forbidden('Anda tidak memiliki izin mencetak Matrix Proker.');
            return;
        }

        $tahun = !empty($_GET['tahun']) ? max(2020, min(2035, (int)$_GET['tahun'])) : (int)date('Y');
        $filterBulan = isset($_GET['filter_bulan']) ? max(0, min(12, (int)$_GET['filter_bulan'])) : 0;
        $bulan = !empty($_GET['bulan']) ? max(1, min(12, (int)$_GET['bulan'])) : ($filterBulan > 0 ? $filterBulan : (int)date('n'));
        $modeMatrix = (($_GET['mode_matrix'] ?? 'tanggal') === 'bulan') ? 'bulan' : 'tanggal';
        $scopeBulan = isset($_GET['scope_bulan']) ? ((int)$_GET['scope_bulan'] === 1) : false;

        $filters = [
            'tahun'           => $tahun,
            'bulan'           => $bulan,
            'filter_bulan'    => $filterBulan,
            'mode_matrix'     => $modeMatrix,
            'scope_bulan'     => $scopeBulan ? 1 : 0,
            'pegawai_id'      => !empty($_GET['pegawai_id']) ? (int)$_GET['pegawai_id'] : 0,
            'unit'            => trim((string)($_GET['unit'] ?? '')),
            'status'          => trim((string)($_GET['status'] ?? '')),
            'search'          => trim((string)($_GET['search'] ?? '')),
            'filter_by_bulan' => ($modeMatrix === 'tanggal' && $scopeBulan),
        ];

        $allYearPrograms = ProkerModel::getProgramsWithMatrix($scope, array_merge($filters, ['filter_by_bulan' => false]));
        $activeStatsBulan = ($modeMatrix === 'tanggal') ? $bulan : $filterBulan;
        $stats = ProkerModel::computeDashboardStats($allYearPrograms, $tahun, $activeStatsBulan);
        $programs = ($modeMatrix === 'tanggal' && $scopeBulan)
            ? array_values(array_filter($allYearPrograms, static fn($pr) => !empty(ProkerModel::evaluateProgramMonthStatus($pr, $tahun, $bulan)['relevant'])))
            : $allYearPrograms;
        $daysInMonth = (int)date('t', mktime(0, 0, 0, $bulan, 1, $tahun));

        $settings = [];
        try {
            $rows = Database::getInstance()->findAll("SELECT setting_key, setting_value FROM settings");
            foreach ($rows as $r) {
                $settings[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) {}

        include MODULES_PATH . '/kelola-proker/views/cetak_matrix.php';
    }

    /**
     * Export Program Kerja & Realisasi Matrix ke Excel (.xlsx)
     */
    public static function exportExcel(): void
    {
        ProkerModel::init();
        $scope = ProkerModel::resolveViewerScope();
        if (empty($scope['can_view']) || empty($scope['can_export'])) {
            Response::forbidden('Anda tidak memiliki izin mengunduh laporan Proker.');
            return;
        }

        $tahun = !empty($_GET['tahun']) ? max(2020, min(2035, (int)$_GET['tahun'])) : (int)date('Y');
        $filterBulan = isset($_GET['filter_bulan']) ? max(0, min(12, (int)$_GET['filter_bulan'])) : 0;
        $bulan = !empty($_GET['bulan']) ? max(1, min(12, (int)$_GET['bulan'])) : ($filterBulan > 0 ? $filterBulan : (int)date('n'));
        $modeMatrix = (($_GET['mode_matrix'] ?? 'tanggal') === 'bulan') ? 'bulan' : 'tanggal';
        $scopeBulan = isset($_GET['scope_bulan']) ? ((int)$_GET['scope_bulan'] === 1) : false;

        $filters = [
            'tahun'           => $tahun,
            'bulan'           => $bulan,
            'filter_bulan'    => $filterBulan,
            'mode_matrix'     => $modeMatrix,
            'pegawai_id'      => !empty($_GET['pegawai_id']) ? (int)$_GET['pegawai_id'] : 0,
            'unit'            => trim((string)($_GET['unit'] ?? '')),
            'status'          => trim((string)($_GET['status'] ?? '')),
            'search'          => trim((string)($_GET['search'] ?? '')),
            'filter_by_bulan' => ($modeMatrix === 'tanggal' && $scopeBulan),
        ];

        $programs = ProkerModel::getProgramsWithMatrix($scope, $filters);
        $daysInMonth = (int)date('t', mktime(0, 0, 0, $bulan, 1, $tahun));

        $statusLabel = [
            'terlaksana'       => 'Terlaksana',
            'on_progress'      => 'On Progress',
            'tidak_terlaksana' => 'Tidak Terlaksana',
            'rencana'          => 'Rencana',
        ];
        $symMap = [
            'terlaksana'       => '✓',
            'on_progress'      => '◔',
            'tidak_terlaksana' => '✕',
        ];

        $headers = ['No', 'Program Kerja', 'Kegiatan', 'PIC (Staff)', 'Jabatan', 'Unit', 'Atasan Langsung', 'Diinput Oleh', 'Mulai', 'Selesai', 'Status Program'];
        if ($modeMatrix === 'bulan') {
            for ($m = 1; $m <= 12; $m++) {
                $headers[] = ProkerModel::bulanShort($m);
            }
        } else {
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $headers[] = (string)$d;
            }
        }
        $headers[] = 'Jml Terlaksana';
        $headers[] = 'Jml On Progress';
        $headers[] = 'Jml Tidak Terlaksana';
        $headers[] = 'Progress Terlaksana (%)';

        $rows = [];
        foreach ($programs as $idx => $pr) {
            $row = [
                $idx + 1,
                $pr['nama_program'],
                $pr['kegiatan'] ?: '-',
                $pr['peg_nama_tampil'],
                $pr['jabatan'] ?: 'Support System',
                $pr['unit'] ?: 'Yayasan',
                $pr['atasan_nama_tampil'] ?: '-',
                ($pr['input_by_nama'] ?: '-') . ' (' . ucfirst((string)($pr['input_role'] ?? 'staff')) . ')',
                $pr['tanggal_mulai'],
                $pr['tanggal_selesai'],
                $statusLabel[$pr['status_program'] ?? 'rencana'] ?? 'Rencana',
            ];

            $cTer = 0; $cProg = 0; $cTdk = 0;
            if ($modeMatrix === 'bulan') {
                for ($m = 1; $m <= 12; $m++) {
                    $cell = $pr['monthly_matrix'][$m] ?? null;
                    $st = $cell['status'] ?? '';
                    if ($st === '' && !empty($pr['month_rollup'][$m])) {
                        $ru = $pr['month_rollup'][$m];
                        if ($ru['on_progress'] > 0) $st = 'on_progress';
                        elseif ($ru['terlaksana'] > 0 && $ru['tidak_terlaksana'] === 0) $st = 'terlaksana';
                        elseif ($ru['terlaksana'] > 0 && $ru['tidak_terlaksana'] > 0) $st = 'on_progress';
                        elseif ($ru['tidak_terlaksana'] > 0) $st = 'tidak_terlaksana';
                    }
                    if ($st === 'terlaksana') $cTer++;
                    elseif ($st === 'on_progress') $cProg++;
                    elseif ($st === 'tidak_terlaksana') $cTdk++;
                    $row[] = $symMap[$st] ?? '';
                }
            } else {
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $dtKey = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                    $cell = $pr['daily_matrix'][$dtKey] ?? null;
                    $st = $cell['status'] ?? '';
                    if ($st === 'terlaksana') $cTer++;
                    elseif ($st === 'on_progress') $cProg++;
                    elseif ($st === 'tidak_terlaksana') $cTdk++;
                    $row[] = $symMap[$st] ?? '';
                }
            }
            $row[] = $cTer;
            $row[] = $cProg;
            $row[] = $cTdk;
            $rowPct = $modeMatrix === 'tanggal'
                ? (float)($pr['bulan_eval']['pct'] ?? 0)
                : (float)($pr['tahun_pct'] ?? 0);
            $row[] = number_format($rowPct, 1) . '%';
            $rows[] = $row;
        }

        $suffix = $modeMatrix === 'bulan' ? "Tahunan_{$tahun}" : (ProkerModel::bulanIndo($bulan) . "_{$tahun}");
        $title = 'Matrix Proker Support System - ' . str_replace('_', ' ', $suffix);
        ExcelHelper::exportExcel("Matrix_Proker_Support_System_{$suffix}", $headers, $rows, $title);
    }
}
