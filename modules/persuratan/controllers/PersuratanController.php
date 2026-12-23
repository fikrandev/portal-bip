<?php
/**
 * PersuratanController - Controller Modul Persuratan Yayasan & Persuratan Sekolah
 * Portal BIP
 */

require_once BASE_PATH . '/modules/persuratan/models/PersuratanModel.php';

class PersuratanController
{
    public static function yayasanIndex(): void
    {
        self::renderModule('yayasan');
    }

    public static function sekolahIndex(): void
    {
        self::renderModule('sekolah');
    }

    private static function detectScopeFromRequest(): string
    {
        $scope = strtolower(trim((string)($_POST['scope'] ?? $_GET['scope'] ?? '')));
        if ($scope === 'yayasan' || $scope === 'sekolah') {
            return $scope;
        }
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
        return strpos($uri, 'persuratan-yayasan') !== false ? 'yayasan' : 'sekolah';
    }

    private static function baseUrlForScope(string $scope): string
    {
        return $scope === 'yayasan' ? 'persuratan-yayasan' : 'persuratan-sekolah';
    }

    private static function renderModule(string $scope): void
    {
        PersuratanModel::ensureSchema();

        $activeTab = trim((string)($_GET['tab'] ?? 'dashboard'));
        $allowedTabs = ['dashboard', 'masuk', 'keluar', 'data', 'template', 'pengaturan'];
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'dashboard';
        }

        $units = PersuratanModel::getUnitsForScope($scope);
        $baseRoute = self::baseUrlForScope($scope);
        $moduleLabel = $scope === 'yayasan' ? 'Persuratan Yayasan' : 'Persuratan Sekolah';
        $tahunAktif = PersuratanModel::getTahunAktif($scope);
        $selectedTahun = trim((string)($_GET['tahun'] ?? (string)$tahunAktif));

        $filters = [
            'tahun'      => $selectedTahun,
            'arah'       => $activeTab === 'masuk' ? 'masuk' : ($activeTab === 'keluar' ? 'keluar' : trim((string)($_GET['arah'] ?? ''))),
            'unit_nama'  => trim((string)($_GET['unit_nama'] ?? '')),
            'jenis_id'   => trim((string)($_GET['jenis_id'] ?? '')),
            'start_date' => trim((string)($_GET['start_date'] ?? '')),
            'end_date'   => trim((string)($_GET['end_date'] ?? '')),
            'search'     => trim((string)($_GET['search'] ?? '')),
        ];

        $stats = PersuratanModel::getDashboardStats($scope, $tahunAktif);
        $pendingApprovals = PersuratanModel::getPendingApprovals($scope);
        $stats['pending_approve'] = count($pendingApprovals);
        $isKepsekUser = PersuratanModel::isKepalaSekolahUser();
        $suratList = in_array($activeTab, ['dashboard', 'template', 'pengaturan'], true)
            ? []
            : PersuratanModel::getSuratList($scope, $filters);
        $jenisList = PersuratanModel::getJenisList($scope, false);
        $jenisAktif = PersuratanModel::getJenisList($scope, true);
        $kopList = [];
        foreach ($units as $u) {
            $kopList[$u] = PersuratanModel::getKopByUnit($scope, $u);
        }
        $tahunList = PersuratanModel::getTahunList($scope);
        $templateList = PersuratanModel::getTemplateList($scope, false);
        $templateAktif = array_values(array_filter($templateList, fn($t) => (int)($t['is_active'] ?? 1) === 1));
        $tplAction = trim((string)($_GET['tpl_action'] ?? ''));
        $editingTemplate = null;
        if ($activeTab === 'template' && !empty($_GET['tpl_id'])) {
            $editingTemplate = PersuratanModel::getTemplateById((int)$_GET['tpl_id'], $scope);
        }
        $activeKopUnit = trim((string)($_GET['kop_unit'] ?? ($units[0] ?? 'Yayasan')));
        if (!in_array($activeKopUnit, $units, true)) {
            $activeKopUnit = $units[0] ?? 'Yayasan';
        }

        $pageTitle = $moduleLabel;
        $breadcrumbs = [
            ['label' => $moduleLabel, 'url' => url($baseRoute)],
            ['label' => match($activeTab) {
                'masuk'      => 'Surat Masuk',
                'keluar'     => 'Surat Keluar',
                'data'       => 'Data Surat',
                'template'   => 'Template Surat',
                'pengaturan' => 'Pengaturan Surat',
                default      => 'Dashboard',
            }]
        ];
        $customSidebar = BASE_PATH . '/modules/persuratan/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/persuratan/views/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storeSurat(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $redirect = url(self::baseUrlForScope($scope) . '?tab=' . urlencode($returnTab));

        try {
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
            if (empty(trim((string)($_POST['perihal'] ?? '')))) {
                Response::redirect($redirect, 'Perihal surat wajib diisi.', 'error');
            }
            $savedId = PersuratanModel::saveSurat($scope, $_POST, $_FILES['file_lampiran'] ?? null, $id);
            $arah = trim((string)($_POST['arah'] ?? 'masuk'));
            $msg = $id ? 'Data surat berhasil diperbarui.' : 'Data surat berhasil disimpan.';

            // Khusus Persuratan Sekolah (Surat Keluar & TTD Kepala Sekolah): notifikasi Akun Kepsek (Web/Mobile) + WA Approve
            if ($scope === 'sekolah' && $arah === 'keluar' && $savedId > 0) {
                $existing = PersuratanModel::getSuratById($savedId);
                if (($existing['ttd_mode'] ?? 'kepsek') === 'kepsek' && ($existing['approval_status'] ?? 'none') !== 'approved') {
                    $waRes = PersuratanModel::initiateSchoolApprovalAndNotifyWa($savedId);
                    $msg .= ' ' . ($waRes['message'] ?? '');
                }
            }
            Response::redirect($redirect, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan surat: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteSurat(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $redirect = url(self::baseUrlForScope($scope) . '?tab=' . urlencode($returnTab));

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            PersuratanModel::deleteSurat($scope, $id);
            Response::redirect($redirect, 'Data surat berhasil dihapus.', 'success');
        }
        Response::redirect($redirect, 'ID surat tidak valid.', 'error');
    }

    public static function cetakSurat(int $id): void
    {
        $surat = PersuratanModel::getSuratById($id);
        if (!$surat) {
            http_response_code(404);
            echo 'Data surat tidak ditemukan.';
            exit;
        }
        $kop = PersuratanModel::getKopByUnit($surat['scope'], $surat['unit_nama']);
        $layout = PersuratanModel::getSuratLayout($surat);
        include BASE_PATH . '/modules/persuratan/views/cetak.php';
    }

    public static function apiNextNomor(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        $scope = self::detectScopeFromRequest();
        $unit = trim((string)($_GET['unit_nama'] ?? ($scope === 'yayasan' ? 'Yayasan' : 'SD')));
        $jenisId = !empty($_GET['jenis_id']) ? (int)$_GET['jenis_id'] : null;
        $tanggal = trim((string)($_GET['tanggal'] ?? date('Y-m-d')));

        $gen = PersuratanModel::generateNomorSurat($scope, $unit, $jenisId, $tanggal);
        echo json_encode(['success' => true] + $gen);
        exit;
    }

    public static function apiSubjectSearch(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $type = trim((string)($_GET['type'] ?? ''));
        $unit = trim((string)($_GET['unit_nama'] ?? ''));
        $query = trim((string)($_GET['q'] ?? ''));
        $limit = max(1, min(60, (int)($_GET['limit'] ?? 40)));

        try {
            $items = PersuratanModel::searchSubjectForTemplate($type, $unit, $query, $limit);
            echo json_encode(['success' => true, 'items' => $items]);
        } catch (Throwable $e) {
            error_log('PersuratanController::apiSubjectSearch error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'items'   => [],
                'message' => 'Gagal memuat data pencarian: ' . $e->getMessage(),
            ]);
        }
        exit;
    }

    public static function storeJenis(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $redirect = url(self::baseUrlForScope($scope) . '?tab=pengaturan');

        try {
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
            if (empty(trim((string)($_POST['kode_surat'] ?? ''))) || empty(trim((string)($_POST['nama_jenis'] ?? '')))) {
                Response::redirect($redirect, 'Kode surat dan nama jenis surat wajib diisi.', 'error');
            }
            PersuratanModel::saveJenis($scope, $_POST, $id);
            Response::redirect($redirect, 'Jenis & kode surat berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan jenis surat: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteJenis(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $redirect = url(self::baseUrlForScope($scope) . '?tab=pengaturan');
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            PersuratanModel::deleteJenis($scope, $id);
            Response::redirect($redirect, 'Jenis surat berhasil dihapus.', 'success');
        }
        Response::redirect($redirect, 'ID jenis surat tidak valid.', 'error');
    }

    public static function saveKop(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $unit = trim((string)($_POST['unit_nama'] ?? ($scope === 'yayasan' ? 'Yayasan' : 'SD')));
        $redirect = url(self::baseUrlForScope($scope) . '?tab=pengaturan&kop_unit=' . urlencode($unit));

        try {
            PersuratanModel::saveKop($scope, $_POST, $_FILES);
            Response::redirect($redirect, 'Pengaturan KOP surat unit ' . $unit . ' berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan KOP surat: ' . $e->getMessage(), 'error');
        }
    }

    public static function saveTahunAktif(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $returnTab = trim((string)($_POST['return_tab'] ?? 'pengaturan'));
        $redirect = url(self::baseUrlForScope($scope) . '?tab=' . urlencode($returnTab));
        $tahun = (int)($_POST['tahun_aktif'] ?? date('Y'));

        try {
            PersuratanModel::saveTahunAktif($scope, $tahun);
            Response::redirect($redirect, 'Tahun aktif persuratan berhasil diubah ke ' . $tahun . ' (Januari - Desember ' . $tahun . ').', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan tahun aktif: ' . $e->getMessage(), 'error');
        }
    }

    public static function storeTahun(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $redirect = url(self::baseUrlForScope($scope) . '?tab=pengaturan');
        $tahun = (int)($_POST['tahun'] ?? date('Y'));

        try {
            PersuratanModel::storeTahun($scope, $tahun);
            Response::redirect($redirect, 'Tahun surat ' . $tahun . ' (1 Jan - 31 Des ' . $tahun . ') berhasil ditambahkan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, $e->getMessage(), 'error');
        }
    }

    public static function activateTahun(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $redirect = url(self::baseUrlForScope($scope) . '?tab=pengaturan');
        $id = (int)($_POST['id'] ?? 0);

        try {
            $yr = PersuratanModel::activateTahun($scope, $id);
            Response::redirect($redirect, 'Tahun surat ' . $yr . ' berhasil diaktifkan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, $e->getMessage(), 'error');
        }
    }

    public static function deleteTahun(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $redirect = url(self::baseUrlForScope($scope) . '?tab=pengaturan');
        $id = (int)($_POST['id'] ?? 0);

        try {
            PersuratanModel::deleteTahun($scope, $id);
            Response::redirect($redirect, 'Tahun surat berhasil dihapus.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, $e->getMessage(), 'error');
        }
    }

    public static function exportCsv(): void
    {
        $scope = self::detectScopeFromRequest();
        $tahunAktif = PersuratanModel::getTahunAktif($scope);
        $filters = [
            'tahun'      => trim((string)($_GET['tahun'] ?? (string)$tahunAktif)),
            'arah'       => trim((string)($_GET['arah'] ?? '')),
            'unit_nama'  => trim((string)($_GET['unit_nama'] ?? '')),
            'jenis_id'   => trim((string)($_GET['jenis_id'] ?? '')),
            'start_date' => trim((string)($_GET['start_date'] ?? '')),
            'end_date'   => trim((string)($_GET['end_date'] ?? '')),
            'search'     => trim((string)($_GET['search'] ?? '')),
        ];
        $rows = PersuratanModel::getSuratList($scope, $filters);

        $headers = ['No', 'Arah', 'Unit', 'Jenis', 'Kode', 'Nomor Surat', 'Tanggal Surat', 'Pengirim', 'Tujuan', 'Perihal', 'Sifat', 'Status'];
        $exportRows = [];
        foreach ($rows as $i => $r) {
            $exportRows[] = [
                $i + 1,
                strtoupper($r['arah']),
                $r['unit_nama'],
                $r['nama_jenis'] ?: '-',
                $r['kode_surat'] ?: '-',
                $r['nomor_surat'],
                $r['tanggal_surat'],
                $r['pengirim'] ?: '-',
                $r['tujuan'] ?: '-',
                $r['perihal'],
                $r['sifat_surat'],
                $r['status_surat'],
            ];
        }
        ExcelHelper::exportExcel('Data_Surat_' . ucfirst($scope) . '_' . date('Ymd_His') . '.xlsx', $headers, $exportRows, 'Data Surat ' . ucfirst($scope));
    }

    public static function resendApprovalWa(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $returnTab = trim((string)($_POST['return_tab'] ?? 'keluar'));
        $redirect = url(self::baseUrlForScope($scope) . '?tab=' . urlencode($returnTab));
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0 || $scope !== 'sekolah') {
            Response::redirect($redirect, 'Permintaan tidak valid.', 'error');
        }

        $surat = PersuratanModel::getSuratById($id);
        if (!$surat || ($surat['approval_status'] ?? '') === 'approved') {
            Response::redirect($redirect, 'Surat tidak ditemukan atau sudah di-approve.', 'error');
        }

        $waRes = PersuratanModel::initiateSchoolApprovalAndNotifyWa($id);
        Response::redirect($redirect, $waRes['message'] ?? 'Proses kirim WA selesai.', !empty($waRes['sent']) ? 'success' : 'error');
    }

    public static function approvePublicPage(string $token): void
    {
        $surat = PersuratanModel::getSuratByToken($token);
        if (!$surat) {
            http_response_code(404);
            $notFound = true;
            $kop = [];
            include BASE_PATH . '/modules/persuratan/views/approve_public.php';
            return;
        }
        $notFound = false;
        $kop = PersuratanModel::getKopByUnit($surat['scope'], $surat['unit_nama']);
        $layout = PersuratanModel::getSuratLayout($surat);
        include BASE_PATH . '/modules/persuratan/views/approve_public.php';
    }

    public static function submitPublicApproval(string $token): void
    {
        $action = trim((string)($_POST['action'] ?? 'approve'));
        $ttdData = (string)($_POST['ttd_data'] ?? '');
        $note = trim((string)($_POST['approval_note'] ?? ''));

        try {
            PersuratanModel::saveApprovalSignature($token, $action, $ttdData, $note);
            header('Location: ' . url('persuratan/approve/' . urlencode($token)));
            exit;
        } catch (Throwable $e) {
            $surat = PersuratanModel::getSuratByToken($token);
            $notFound = !$surat;
            $kop = $surat ? PersuratanModel::getKopByUnit($surat['scope'], $surat['unit_nama']) : [];
            $layout = $surat ? PersuratanModel::getSuratLayout($surat) : PersuratanModel::defaultLayoutConfig();
            $errorMsg = $e->getMessage();
            include BASE_PATH . '/modules/persuratan/views/approve_public.php';
        }
    }

    public static function storeTemplate(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $base = self::baseUrlForScope($scope);
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;

        try {
            $savedId = PersuratanModel::saveTemplate($scope, $_POST, $id);
            $redirect = url($base . '?tab=template&tpl_action=edit&tpl_id=' . $savedId);
            Response::redirect($redirect, 'Template surat keluar berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            $redirect = url($base . '?tab=template' . ($id ? '&tpl_action=edit&tpl_id=' . $id : '&tpl_action=create'));
            Response::redirect($redirect, 'Gagal menyimpan template: ' . $e->getMessage(), 'error');
        }
    }

    public static function duplicateTemplate(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $base = self::baseUrlForScope($scope);
        $id = (int)($_POST['id'] ?? 0);

        try {
            $newId = PersuratanModel::duplicateTemplate($scope, $id);
            Response::redirect(url($base . '?tab=template&tpl_action=edit&tpl_id=' . $newId), 'Template berhasil diduplikasi.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url($base . '?tab=template'), 'Gagal menduplikasi template: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteTemplate(): void
    {
        CSRF::validate();
        $scope = self::detectScopeFromRequest();
        $redirect = url(self::baseUrlForScope($scope) . '?tab=template');
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            PersuratanModel::deleteTemplate($scope, $id);
            Response::redirect($redirect, 'Template surat berhasil dihapus.', 'success');
        }
        Response::redirect($redirect, 'ID template tidak valid.', 'error');
    }
}
