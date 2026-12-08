<?php
/**
 * PembayaranSiswaController - Modul Pembayaran Siswa (Group Keuangan)
 * Portal BIP
 */

require_once BASE_PATH . '/modules/pembayaran-siswa/models/PembayaranSiswaModel.php';
require_once BASE_PATH . '/modules/pembayaran-siswa/services/PembayaranWaService.php';

class PembayaranSiswaController
{
    public static function index(): void
    {
        PembayaranSiswaModel::init();

        $activeTab = trim((string)($_GET['tab'] ?? 'dashboard'));
        if (!in_array($activeTab, ['dashboard', 'broadcast', 'history', 'surat', 'wa_gateway'], true)) {
            $activeTab = 'dashboard';
        }

        // Enforce granular RBAC per tab & otomatis alihkan ke tab pertama yang diizinkan
        $tabPermMap = [
            'dashboard'  => ['pembayaran_siswa.dashboard'],
            'broadcast'  => ['pembayaran_siswa.broadcast.view', 'pembayaran_siswa.broadcast.create', 'pembayaran_siswa.broadcast.update', 'pembayaran_siswa.broadcast.send'],
            'history'    => ['pembayaran_siswa.history.view', 'pembayaran_siswa.history.export'],
            'surat'      => ['pembayaran_siswa.surat.view', 'pembayaran_siswa.surat.create', 'pembayaran_siswa.surat.export'],
            'wa_gateway' => ['pembayaran_siswa.wa_gateway.view', 'pembayaran_siswa.wa_gateway.update'],
        ];
        if (!RBAC::hasAnyPermission($tabPermMap[$activeTab])) {
            $fallbackTab = null;
            foreach ($tabPermMap as $tKey => $perms) {
                if (RBAC::hasAnyPermission($perms)) {
                    $fallbackTab = $tKey;
                    break;
                }
            }
            if ($fallbackTab === null) {
                Response::forbidden('Anda tidak memiliki izin untuk mengakses tab Pembayaran Siswa ini.');
                return;
            }
            $activeTab = $fallbackTab;
        }

        $dashboardData = PembayaranSiswaModel::getDashboardData();
        $batchList = PembayaranSiswaModel::getBatchList(30);

        $selectedBatchId = !empty($_GET['batch_id'])
            ? (int)$_GET['batch_id']
            : (!empty($batchList[0]['id']) ? (int)$batchList[0]['id'] : 0);
        $selectedBatch = $selectedBatchId > 0 ? PembayaranSiswaModel::getBatchById($selectedBatchId) : null;
        if (!$selectedBatch && !empty($batchList[0])) {
            $selectedBatch = PembayaranSiswaModel::getBatchById((int)$batchList[0]['id']);
            $selectedBatchId = (int)($selectedBatch['id'] ?? 0);
        }

        $itemFilterStatus = trim((string)($_GET['status'] ?? ''));
        $itemSearch = trim((string)($_GET['q'] ?? ''));
        $batchItems = ($activeTab === 'broadcast' && $selectedBatchId > 0)
            ? PembayaranSiswaModel::getBatchItems($selectedBatchId, $itemFilterStatus ?: null, $itemSearch ?: null)
            : [];

        $masterSearch = trim((string)($_GET['mq'] ?? ''));
        $masterList = ($activeTab === 'broadcast')
            ? PembayaranSiswaModel::getMasterList($masterSearch ?: null, 200)
            : [];

        // Data History Penagihan & Ranking Terbanyak Ditagih
        $historySearch = trim((string)($_GET['hq'] ?? ''));
        $historyUnit   = strtoupper(trim((string)($_GET['hunit'] ?? '')));
        $historySort   = trim((string)($_GET['hsort'] ?? 'most_billed'));
        if (!in_array($historySort, ['most_billed', 'most_wa', 'most_import', 'most_surat', 'latest'], true)) {
            $historySort = 'most_billed';
        }
        $historyRanking = ($activeTab === 'history')
            ? PembayaranSiswaModel::getBillingHistoryRanking($historySearch ?: null, $historyUnit ?: null, $historySort, 300)
            : [];

        // Data Surat Tagihan & Surat Panggilan Kepsek
        $suratFilterJenis = trim((string)($_GET['sjenis'] ?? ''));
        $suratFilterUnit  = strtoupper(trim((string)($_GET['sunit'] ?? '')));
        $suratSearch      = trim((string)($_GET['sq'] ?? ''));
        $suratList = ($activeTab === 'surat')
            ? PembayaranSiswaModel::getSuratList($suratFilterJenis ?: null, $suratFilterUnit ?: null, $suratSearch ?: null, 250)
            : [];

        // Pengaturan Sistem: Kepala Sekolah per Unit & Bendahara (selalu siap untuk modal generate surat di tab dashboard/broadcast/history/surat)
        $schoolConfigs = PembayaranSiswaModel::getSystemSchoolConfigs();
        $bendaharaInfo = PembayaranSiswaModel::getBendaharaInfo();
        $importedStudentOptions = in_array($activeTab, ['surat', 'history', 'dashboard'], true)
            ? PembayaranSiswaModel::getImportedStudentOptions(300)
            : [];
        $nextNomorTagihan = PembayaranSiswaModel::generateNextNomorSurat('tagihan', 'SD');
        $nextNomorTagihanByUnit = [];
        $nextNomorPanggilanByUnit = [];
        foreach (['PAUD', 'SD', 'SMP', 'SMA'] as $uCode) {
            $nextNomorTagihanByUnit[$uCode] = PembayaranSiswaModel::generateNextNomorSurat('tagihan', $uCode);
            $nextNomorPanggilanByUnit[$uCode] = PembayaranSiswaModel::generateNextNomorSurat('panggilan_kepsek', $uCode);
        }

        $waSettings = PembayaranWaService::getSettings();
        $waConnection = $dashboardData['wa_connection'];
        $waLogs = ($activeTab === 'wa_gateway') ? PembayaranWaService::getRecentLogs(40) : [];

        $pageTitle = 'Pembayaran Siswa';
        $breadcrumbs = [
            ['label' => 'Keuangan', 'url' => url('dashboard')],
            ['label' => 'Pembayaran Siswa', 'url' => url('pembayaran-siswa')],
            ['label' => match ($activeTab) {
                'broadcast'  => 'Broadcast Tagihan',
                'history'    => 'Riwayat Penagihan',
                'surat'      => 'Surat Tagihan & Panggilan',
                'wa_gateway' => 'WA Gateway Keuangan',
                default      => 'Dashboard',
            }],
        ];
        $customSidebar = BASE_PATH . '/modules/pembayaran-siswa/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/pembayaran-siswa/views/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function downloadTemplateBroadcast(): void
    {
        $headers = ['no', 'id_pembayaran', 'nama_siswa', 'unit', 'kelas', 'no_wa', 'text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
        $sampleRows = [
            [
                1,
                '20260001',
                'Ahmad Fauzan',
                'SD',
                '3 Abdurrahman',
                '081234567890',
                'Tagihan SPP Desember 2026: Rp 450.000',
                'Uang Makan / Katering: Rp 150.000',
                'Total Tagihan: Rp 600.000 (Jatuh Tempo 10 Des 2026)',
                'Transfer BSI VA: 7123456789 a.n. Yayasan Bina Insan Palu',
                '',
            ],
            [
                2,
                '20260002',
                'Aisyah Putri',
                'SMP',
                '7A',
                '',
                'Tagihan SPP Desember 2026: Rp 450.000',
                'Tunggakan Bulan Lalu: Rp 0',
                'Total Tagihan: Rp 450.000 (Jatuh Tempo 10 Des 2026)',
                'Catatan: Kolom no_wa boleh dikosongkan bila id_pembayaran sudah ada di Master Kontak Keuangan',
                '',
            ],
        ];
        ExcelHelper::exportExcel('format_broadcast_tagihan_siswa.xlsx', $headers, $sampleRows, 'Broadcast Tagihan');
    }

    public static function downloadTemplateMaster(): void
    {
        $headers = ['no', 'id_pembayaran', 'nama_siswa', 'unit', 'kelas', 'no_wa'];
        $sampleRows = [
            [1, '20260001', 'Ahmad Fauzan', 'SD', '3 Abdurrahman', '081234567890'],
            [2, '20260002', 'Aisyah Putri', 'SD', '2 Thalhah', '085211223344'],
        ];
        ExcelHelper::exportExcel('format_master_id_pembayaran.xlsx', $headers, $sampleRows, 'Master ID Pembayaran');
    }

    public static function importBroadcast(): void
    {
        $redirect = url('pembayaran-siswa?tab=broadcast');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        if (empty($_FILES['excel_file']['tmp_name'])) {
            Response::redirect($redirect, 'Pilih file Excel (.xlsx / .xls / .csv) terlebih dahulu.', 'error');
            return;
        }
        try {
            $res = PembayaranSiswaModel::importBroadcastExcel(
                $_FILES['excel_file'],
                trim((string)($_POST['nama_batch'] ?? '')),
                trim((string)($_POST['periode_label'] ?? '')),
                Auth::id(),
                Auth::name() ?: 'Admin Keuangan'
            );
            $msg = "Import berhasil! {$res['inserted']} data tagihan masuk ({$res['with_phone']} siap kirim WA"
                . ($res['no_phone'] > 0 ? ", {$res['no_phone']} belum ada No. WA — lengkapi di Master ID Pembayaran atau kolom baris" : '')
                . ").";
            Response::redirect($redirect . '&batch_id=' . $res['batch_id'], $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal import Excel tagihan: ' . $e->getMessage(), 'error');
        }
    }

    public static function importMaster(): void
    {
        $batchId = (int)($_POST['batch_id'] ?? 0);
        $redirect = url('pembayaran-siswa?tab=broadcast' . ($batchId > 0 ? '&batch_id=' . $batchId : ''));
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        if (empty($_FILES['master_file']['tmp_name'])) {
            Response::redirect($redirect, 'Pilih file Excel Master ID Pembayaran terlebih dahulu.', 'error');
            return;
        }
        try {
            $res = PembayaranSiswaModel::importMasterExcel($_FILES['master_file']);
            Response::redirect($redirect, "Master ID Pembayaran berhasil diimport ({$res['imported']} data disimpan, {$res['skipped']} baris kosong dilewati).", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal import Master ID Pembayaran: ' . $e->getMessage(), 'error');
        }
    }

    public static function saveMasterSingle(): void
    {
        $batchId = (int)($_POST['batch_id'] ?? 0);
        $redirect = url('pembayaran-siswa?tab=broadcast' . ($batchId > 0 ? '&batch_id=' . $batchId : ''));
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        try {
            PembayaranSiswaModel::saveMasterSingle($_POST);
            Response::redirect($redirect, 'Data Master ID Pembayaran berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan Master ID Pembayaran: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteMaster(): void
    {
        $batchId = (int)($_POST['batch_id'] ?? 0);
        $redirect = url('pembayaran-siswa?tab=broadcast' . ($batchId > 0 ? '&batch_id=' . $batchId : ''));
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            PembayaranSiswaModel::deleteMaster($id);
            Response::redirect($redirect, 'Data Master ID Pembayaran berhasil dihapus.', 'success');
        }
        Response::redirect($redirect, 'ID tidak valid.', 'error');
    }

    public static function saveTemplate(): void
    {
        $batchId = (int)($_POST['batch_id'] ?? 0);
        $redirect = url('pembayaran-siswa?tab=broadcast' . ($batchId > 0 ? '&batch_id=' . $batchId : ''));
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        if ($batchId <= 0) {
            Response::redirect($redirect, 'Pilih batch broadcast terlebih dahulu.', 'error');
            return;
        }
        try {
            $tpl = (string)($_POST['template_pesan'] ?? '');
            $activeFields = isset($_POST['active_fields']) && is_array($_POST['active_fields']) ? $_POST['active_fields'] : [];
            $fieldLabels = isset($_POST['field_labels']) && is_array($_POST['field_labels']) ? $_POST['field_labels'] : [];
            PembayaranSiswaModel::updateBatchTemplate($batchId, $tpl, $activeFields, $fieldLabels);
            Response::redirect($redirect, 'Template pesan & pilihan teks broadcast berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan template: ' . $e->getMessage(), 'error');
        }
    }

    public static function updateItemPhone(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) $input = $_POST;

        $itemId = (int)($input['item_id'] ?? 0);
        $noWa = trim((string)($input['no_wa'] ?? ''));
        $nama = isset($input['nama_siswa']) ? trim((string)$input['nama_siswa']) : null;
        try {
            $ok = PembayaranSiswaModel::updateItemPhone($itemId, $noWa, $nama);
            $item = $ok ? PembayaranSiswaModel::getItemById($itemId) : null;
            echo json_encode(['success' => $ok, 'item' => $item], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public static function deleteBatch(): void
    {
        $redirect = url('pembayaran-siswa?tab=broadcast');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        $batchId = (int)($_POST['batch_id'] ?? 0);
        if ($batchId > 0) {
            PembayaranSiswaModel::deleteBatch($batchId);
            Response::redirect($redirect, 'Batch broadcast tagihan berhasil dihapus.', 'success');
        }
        Response::redirect($redirect, 'Batch tidak valid.', 'error');
    }

    /**
     * API AJAX: Kirim 1 item broadcast (dipanggil berurutan oleh antrian UI dengan jeda aman anti-banned)
     */
    public static function apiSendItem(): void
    {
        $userId = Auth::id();
        // Wajib lepas session lock SEGERA sebelum cURL ke WA Gateway agar tidak memblokir worker PHP-FPM / memicu 502 Bad Gateway
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        @set_time_limit(45);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) $input = $_POST;

        $itemId = (int)($input['item_id'] ?? 0);
        if ($itemId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Item tagihan tidak valid.']);
            exit;
        }

        $overrideTpl = isset($input['template_pesan']) ? (string)$input['template_pesan'] : null;
        $overrideFields = isset($input['active_fields']) && is_array($input['active_fields']) ? $input['active_fields'] : null;

        try {
            $res = PembayaranSiswaModel::sendSingleBroadcastItem($itemId, $overrideTpl, $overrideFields, $userId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    // ══════════ WA GATEWAY KHUSUS KEUANGAN (TERPISAH DARI PENGATURAN SISTEM) ══════════

    public static function saveWaSettings(): void
    {
        $redirect = url('pembayaran-siswa?tab=wa_gateway');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        try {
            PembayaranWaService::saveSettings($_POST);
            Response::redirect($redirect, 'Pengaturan WA Gateway khusus Pembayaran Siswa berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan pengaturan WA Gateway: ' . $e->getMessage(), 'error');
        }
    }

    public static function apiWaStatus(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode(PembayaranWaService::checkConnection(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function apiWaQr(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode(PembayaranWaService::getLocalQrCode(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function apiWaStart(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(PembayaranWaService::startLocalServer(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function apiWaLogout(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(PembayaranWaService::logoutLocalServer(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function apiWaTestSend(): void
    {
        $userId = Auth::id();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        @set_time_limit(45);
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) $input = $_POST;

        $phone = trim((string)($input['phone'] ?? ''));
        $msg = trim((string)($input['message'] ?? ''));
        if ($phone === '' || $msg === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nomor tujuan dan pesan tes wajib diisi.']);
            exit;
        }
        $res = PembayaranWaService::send($phone, $msg, ['user_id' => $userId, 'id_pembayaran' => 'TEST']);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function clearWaLogs(): void
    {
        $redirect = url('pembayaran-siswa?tab=wa_gateway');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        PembayaranWaService::clearLogs();
        Response::redirect($redirect, 'Log pengiriman WA Gateway Keuangan berhasil dibersihkan.', 'success');
    }

    // ══════════ SURAT TAGIHAN & SURAT PANGGILAN KEPALA SEKOLAH ══════════

    public static function generateSurat(): void
    {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (!empty($_POST['ajax']) && $_POST['ajax'] === '1');

        $returnTab = trim((string)($_POST['return_tab'] ?? 'surat'));
        if (!in_array($returnTab, ['dashboard', 'broadcast', 'history', 'surat'], true)) {
            $returnTab = 'surat';
        }
        $redirect = url('pembayaran-siswa?tab=' . $returnTab);

        if (!CSRF::validate()) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
                exit;
            }
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }

        try {
            $surat = PembayaranSiswaModel::createSurat($_POST, Auth::id());
            $cetakUrl = url('pembayaran-siswa/surat/cetak?id=' . (int)$surat['id']);
            $labelJenis = ($surat['jenis_surat'] ?? '') === 'panggilan_kepsek'
                ? 'Surat Panggilan Kepala Sekolah'
                : 'Surat Tagihan';

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'     => true,
                    'message'     => "{$labelJenis} ({$surat['nomor_surat']}) berhasil dibuat dan disimpan ke riwayat.",
                    'surat'       => $surat,
                    'cetak_url'   => $cetakUrl,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            if (!empty($_POST['open_print']) && $_POST['open_print'] === '1') {
                header('Location: ' . $cetakUrl);
                exit;
            }

            Response::redirect(
                url('pembayaran-siswa?tab=surat'),
                "{$labelJenis} nomor {$surat['nomor_surat']} berhasil diterbitkan dan masuk riwayat.",
                'success'
            );
        } catch (Throwable $e) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            Response::redirect($redirect, 'Gagal membuat surat: ' . $e->getMessage(), 'error');
        }
    }

    public static function cetakSurat(): void
    {
        PembayaranSiswaModel::init();
        $id = (int)($_GET['id'] ?? 0);
        $surat = $id > 0 ? PembayaranSiswaModel::getSuratById($id) : null;
        if (!$surat) {
            http_response_code(404);
            echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;padding:40px;text-align:center;"><h3>Surat tidak ditemukan</h3><p>Data surat sudah dihapus atau tidak tersedia.</p><a href="' . htmlspecialchars(url('pembayaran-siswa?tab=surat')) . '">&larr; Kembali ke Pembayaran Siswa</a></body>';
            exit;
        }

        $schoolConfigs = PembayaranSiswaModel::getSystemSchoolConfigs();
        $rawUnit = strtoupper(trim((string)($surat['unit'] ?? '')));
        $unitKey = in_array($rawUnit, ['PAUD', 'SD', 'SMP', 'SMA'], true)
            ? $rawUnit
            : PembayaranSiswaModel::detectUnitFromText($rawUnit, $surat['kelas'] ?? '');
        $schoolCfg = $schoolConfigs[$unitKey] ?? $schoolConfigs['SD'];
        $bendaharaInfo = PembayaranSiswaModel::getBendaharaInfo();

        // Sinkronisasi nama Kepala Sekolah terbaru dari Pengaturan Sistem jika saat buat kosong atau tetap hormati snapshot
        if (trim((string)($surat['kepala_sekolah_nama'] ?? '')) === '' && !empty($schoolCfg['kepala_sekolah'])) {
            $surat['kepala_sekolah_nama'] = $schoolCfg['kepala_sekolah'];
        }
        if (trim((string)($surat['kepala_sekolah_nip'] ?? '')) === '' && !empty($schoolCfg['nip_kepsek'])) {
            $surat['kepala_sekolah_nip'] = $schoolCfg['nip_kepsek'];
        }
        if (trim((string)($surat['penandatangan_keuangan_nama'] ?? '')) === '' && !empty($bendaharaInfo['nama'])) {
            $surat['penandatangan_keuangan_nama'] = $bendaharaInfo['nama'];
        }

        include BASE_PATH . '/modules/pembayaran-siswa/views/cetak_surat.php';
        exit;
    }

    public static function deleteSurat(): void
    {
        $redirect = url('pembayaran-siswa?tab=surat');
        if (!CSRF::validate()) {
            Response::redirect($redirect, 'Token keamanan tidak valid.', 'error');
            return;
        }
        $id = (int)($_POST['surat_id'] ?? 0);
        if ($id > 0 && PembayaranSiswaModel::deleteSurat($id)) {
            Response::redirect($redirect, 'Riwayat surat berhasil dihapus.', 'success');
        } else {
            Response::redirect($redirect, 'Data surat tidak ditemukan.', 'error');
        }
    }

    public static function apiSiswaHistory(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $idPembayaran = trim((string)($_GET['id_pembayaran'] ?? ''));
        if ($idPembayaran === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Parameter id_pembayaran wajib diisi.']);
            exit;
        }
        $history = PembayaranSiswaModel::getStudentFullHistory($idPembayaran);
        echo json_encode(['success' => true, 'data' => $history], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function apiImportDataForSurat(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $itemId = !empty($_GET['item_id']) ? (int)$_GET['item_id'] : null;
        $idPembayaran = trim((string)($_GET['id_pembayaran'] ?? ''));
        $prefill = PembayaranSiswaModel::getPrefillDataForSurat($itemId, $idPembayaran ?: null);
        $configs = PembayaranSiswaModel::getSystemSchoolConfigs();
        $unit = $prefill['unit'] ?: 'SD';

        echo json_encode([
            'success'               => true,
            'data'                  => $prefill,
            'next_nomor_tagihan'    => PembayaranSiswaModel::generateNextNomorSurat('tagihan', $unit),
            'next_nomor_panggilan'  => PembayaranSiswaModel::generateNextNomorSurat('panggilan_kepsek', $unit),
            'school_config'         => $configs[$unit] ?? $configs['SD'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * API AJAX: Live-search dropdown siswa (master tabel siswa + padanan data import Excel)
     * untuk auto-fill Nama Siswa, Nama Orang Tua/Wali, Kelas, Unit, ID Pembayaran, dan Detail Tagihan.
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
        $limit = !empty($_GET['limit']) ? (int)$_GET['limit'] : 40;

        try {
            $items = PembayaranSiswaModel::searchSiswaForSurat($q, $unit, $limit);
            echo json_encode([
                'success' => true,
                'items'   => $items,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Gagal mencari data siswa: ' . $e->getMessage(),
                'items'   => [],
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    /**
     * Cetak Laporan Resmi A4 Detail Riwayat Penagihan 1 Siswa (untuk dilaporkan ke Kepala Sekolah)
     */
    public static function cetakRiwayatSiswa(): void
    {
        PembayaranSiswaModel::init();
        $idPembayaran = trim((string)($_GET['id_pembayaran'] ?? ''));
        $history = $idPembayaran !== '' ? PembayaranSiswaModel::getStudentFullHistory($idPembayaran) : ['found' => false];

        if (empty($history['found'])) {
            http_response_code(404);
            echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;padding:40px;text-align:center;"><h3>Data riwayat siswa tidak ditemukan</h3><a href="' . htmlspecialchars(url('pembayaran-siswa?tab=history')) . '">&larr; Kembali ke Riwayat Penagihan</a></body>';
            exit;
        }

        $unitKey = PembayaranSiswaModel::detectUnitFromText($history['unit'] ?? 'SD', $history['kelas'] ?? '');
        $schoolConfigs = PembayaranSiswaModel::getSystemSchoolConfigs();
        $schoolCfg = $schoolConfigs[$unitKey] ?? $schoolConfigs['SD'];
        $bendaharaInfo = PembayaranSiswaModel::getBendaharaInfo();
        $unitAssets = SuratAssetHelper::getUnitAssets($unitKey, true, 'SD');

        $mode = 'detail';
        include BASE_PATH . '/modules/pembayaran-siswa/views/cetak_riwayat.php';
        exit;
    }

    /**
     * Cetak Laporan Rekap Ranking Penagihan Siswa (untuk dilaporkan ke Kepala Sekolah)
     */
    public static function cetakRekapRiwayat(): void
    {
        PembayaranSiswaModel::init();
        $search = trim((string)($_GET['hq'] ?? ''));
        $unit   = strtoupper(trim((string)($_GET['hunit'] ?? '')));
        $sortBy = trim((string)($_GET['hsort'] ?? 'most_billed'));
        if (!in_array($sortBy, ['most_billed', 'most_wa', 'most_import', 'most_surat', 'latest'], true)) {
            $sortBy = 'most_billed';
        }

        $ranking = PembayaranSiswaModel::getBillingHistoryRanking($search ?: null, $unit ?: null, $sortBy, 500);
        $schoolConfigs = PembayaranSiswaModel::getSystemSchoolConfigs();

        if (in_array($unit, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $schoolCfg = $schoolConfigs[$unit] ?? $schoolConfigs['SD'];
            $unitAssets = SuratAssetHelper::getUnitAssets($unit, true, $unit);
            $unitLabel = 'Unit ' . $unit . ' (' . ($schoolCfg['nama_sekolah'] ?? $unit) . ')';
        } else {
            $unitAssets = SuratAssetHelper::getUnitAssets('YAYASAN', true, 'YAYASAN');
            $schoolCfg = [
                'baris_1'        => 'YAYASAN BINA INSAN PALU',
                'nama_sekolah'   => 'YAYASAN BINA INSAN PALU',
                'sub_judul'      => 'Bagian Keuangan & Administrasi Pendidikan',
                'alamat'         => $schoolConfigs['SD']['alamat'] ?? 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu',
                'kontak'         => $schoolConfigs['SD']['kontak'] ?? 'Telp: (0451) 481-999 | Email: yayasan@binainsanpalu.sch.id',
                'logo_unit'      => $schoolConfigs['SD']['logo_yayasan'] ?? '',
                'logo_yayasan'   => $schoolConfigs['SD']['logo_yayasan'] ?? '',
                'kepala_sekolah' => '',
                'nip_kepsek'     => '',
                'jabatan_kepsek' => 'Pimpinan Yayasan / Kepala Sekolah',
            ];
            $unitLabel = 'Semua Unit (PAUD, SD, SMP, SMA)';
        }

        $sortLabels = [
            'most_billed' => 'Paling Banyak Ditagih (Total)',
            'most_wa'     => 'WA Terkirim Terbanyak',
            'most_import' => 'Paling Sering Di-Import',
            'most_surat'  => 'Surat Tagihan & Panggilan Terbanyak',
            'latest'      => 'Terakhir Ditagih',
        ];
        $filterMeta = [
            'unit_label' => $unitLabel,
            'sort_label' => $sortLabels[$sortBy] ?? 'Paling Banyak Ditagih',
        ];
        $bendaharaInfo = PembayaranSiswaModel::getBendaharaInfo();

        $mode = 'rekap';
        include BASE_PATH . '/modules/pembayaran-siswa/views/cetak_riwayat.php';
        exit;
    }
}
