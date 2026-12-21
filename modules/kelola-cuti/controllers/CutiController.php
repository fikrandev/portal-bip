<?php
/**
 * CutiController - Controller Modul Kelola Cuti Pegawai
 * Portal BIP
 */

require_once BASE_PATH . '/modules/kelola-cuti/models/CutiModel.php';

class CutiController
{
    /**
     * Halaman Utama Kelola Cuti Pegawai (Multi-Tab & Sidebar Terintegrasi)
     */
    public static function index(): void
    {
        CutiModel::init();

        $activeTab = $_GET['tab'] ?? 'pegawai';
        $allowedTabs = ['pegawai', 'pengajuan', 'approve', 'riwayat', 'log', 'jenis', 'hierarki'];
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'pegawai';
        }

        $stats = CutiModel::getSummaryStats();

        // Filter Pegawai
        $pegawaiFilters = [
            'search' => trim($_GET['search_pegawai'] ?? ''),
            'unit_tugas' => trim($_GET['unit_tugas'] ?? ''),
            'jabatan' => trim($_GET['jabatan'] ?? ''),
            'status_pegawai' => trim($_GET['status_pegawai'] ?? '')
        ];
        $pegawaiList = CutiModel::getAllPegawaiCuti($pegawaiFilters);
        $allPegawaiDropdown = CutiModel::getAllPegawaiCuti([]);

        // Master Jenis Cuti
        $jenisCutiList = CutiModel::getAllJenisCuti(false);
        $jenisCutiAktif = CutiModel::getAllJenisCuti(true);

        // Data Pengajuan (Semua)
        $pengajuanFilters = [
            'search' => trim($_GET['search_pengajuan'] ?? ''),
            'status' => trim($_GET['status_pengajuan'] ?? ''),
            'kategori_cuti' => trim($_GET['kategori_cuti'] ?? ''),
            'unit_tugas' => trim($_GET['unit_pengajuan'] ?? '')
        ];
        $pengajuanList = CutiModel::getPengajuanList($pengajuanFilters);

        // Data Approve (Hanya Pending)
        $pendingList = CutiModel::getPengajuanList(['status' => 'Pending']);

        // Riwayat Approve (Disetujui, Ditolak, Dibatalkan)
        $riwayatFilters = [
            'status' => !empty($_GET['status_riwayat']) ? $_GET['status_riwayat'] : ['Disetujui', 'Ditolak', 'Dibatalkan'],
            'search' => trim($_GET['search_riwayat'] ?? ''),
            'order_by' => 'approved_at'
        ];
        $riwayatList = CutiModel::getPengajuanList($riwayatFilters);

        // Log Pengurangan & Mutasi Cuti
        $logFilters = [
            'tipe' => $_GET['tipe_log'] ?? '',
            'pegawai_id' => !empty($_GET['pegawai_log']) ? (int)$_GET['pegawai_log'] : 0,
            'search' => trim($_GET['search_log'] ?? '')
        ];
        $logList = CutiModel::getLogList($logFilters);

        // Hierarki Approval Custom Workflow
        $hierarkiFilters = [
            'unit' => trim($_GET['unit_hierarki'] ?? ''),
            'jenis_pegawai' => trim($_GET['jenis_hierarki'] ?? '')
        ];
        $hierarkiList = CutiModel::getAllHierarki($hierarkiFilters);

        // Dropdown Filter Unit & Jabatan (respects jenjang restriction)
        $db = Database::getInstance();
        $utParams = [];
        $utCond = Auth::unitSqlCondition('unit_tugas', $utParams);
        $unitTugasList = $db->findAll("SELECT DISTINCT unit_tugas FROM `pegawai` WHERE is_active = 1 AND unit_tugas IS NOT NULL AND unit_tugas != '' AND ({$utCond}) ORDER BY unit_tugas ASC", $utParams);
        $jbParams = [];
        $jbCond = Auth::unitSqlCondition('unit_tugas', $jbParams);
        $jabatanList = $db->findAll("SELECT DISTINCT jabatan FROM `pegawai` WHERE is_active = 1 AND jabatan IS NOT NULL AND jabatan != '' AND ({$jbCond}) ORDER BY jabatan ASC", $jbParams);

        // Master Jabatan dari Pengaturan Sistem (Dipisahkan Guru & Support System)
        $masterJabatanGuru = $db->findAll("SELECT id, nama, kategori FROM master_jabatan WHERE kategori = 'guru' OR kategori IS NULL ORDER BY nama ASC");
        $masterJabatanSupport = $db->findAll("SELECT id, nama, kategori FROM master_jabatan WHERE kategori = 'support_system' ORDER BY nama ASC");
        $allMasterJabatan = $db->findAll("SELECT id, nama, kategori FROM master_jabatan ORDER BY (kategori = 'guru') DESC, nama ASC");

        // Resolve info akun login & jabatan untuk hak verifikasi/approval
        $currentUser = Auth::user();
        $linkedPegawai = Auth::findLinkedPegawai($currentUser);
        $currentJabatanId = null;
        $currentJabatanNama = Auth::jabatan();
        $currentPegawaiId = $linkedPegawai['id'] ?? null;
        $currentJabatanIds = [];

        if ($linkedPegawai && !empty($linkedPegawai['id'])) {
            $allAssign = $db->findAll("
                SELECT pp.jabatan_id, mj.nama as jabatan_nama
                FROM pegawai_penugasan pp
                LEFT JOIN master_jabatan mj ON mj.id = pp.jabatan_id
                WHERE pp.pegawai_id = ? AND pp.status = 'Aktif'
                ORDER BY pp.id DESC
            ", [(int)$linkedPegawai['id']]);
            foreach ($allAssign as $asg) {
                if (!empty($asg['jabatan_id'])) {
                    $jid = (int)$asg['jabatan_id'];
                    if (!in_array($jid, $currentJabatanIds, true)) {
                        $currentJabatanIds[] = $jid;
                    }
                    if (!$currentJabatanId) {
                        $currentJabatanId = $jid;
                        if (!empty($asg['jabatan_nama'])) {
                            $currentJabatanNama = $asg['jabatan_nama'];
                        }
                    }
                }
            }
            if (empty($currentJabatanId) && !empty($linkedPegawai['jabatan'])) {
                $jabRow = $db->find("SELECT id, nama FROM master_jabatan WHERE nama = ? LIMIT 1", [trim($linkedPegawai['jabatan'])]);
                if ($jabRow) {
                    $currentJabatanId = (int)$jabRow['id'];
                    $currentJabatanNama = $jabRow['nama'];
                    $currentJabatanIds[] = (int)$jabRow['id'];
                }
            }
        }
        $isUserAdmin = Auth::isSuperAdmin() || Auth::hasRole('admin');

        $pageTitle = 'Kelola Cuti Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Cuti', 'url' => url('kelola-cuti')],
            ['label' => match($activeTab) {
                'pengajuan' => 'Data Pengajuan Cuti',
                'approve'   => 'Verifikasi & Approve Cuti',
                'riwayat'   => 'Riwayat Approve Cuti',
                'log'       => 'Log Pengurangan & Mutasi Cuti',
                'jenis'     => 'Jenis Cuti (Tahunan & Khusus)',
                'hierarki'  => 'Hierarki Approval (Custom Workflow)',
                default     => 'Data Cuti Pegawai'
            }]
        ];
        $customSidebar = BASE_PATH . '/modules/kelola-cuti/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/kelola-cuti/views/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan Pengajuan Cuti Baru
     */
    public static function storePengajuan(): void
    {
        CSRF::validate();
        $returnTab = $_POST['return_tab'] ?? 'pengajuan';

        try {
            $data = $_POST;

            // Upload file lampiran jika ada
            if (!empty($_FILES['file_lampiran']['name']) && $_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($ext, $allowed, true)) {
                    throw new Exception('Format file lampiran harus PDF, JPG, PNG, atau WEBP.');
                }
                $uploadDir = BASE_PATH . '/public/uploads/cuti';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $fileName = 'lampiran_cuti_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['file_lampiran']['tmp_name'], $uploadDir . '/' . $fileName)) {
                    $data['file_lampiran'] = 'uploads/cuti/' . $fileName;
                }
            }

            $userId = Auth::id();
            $userName = Auth::name() ?: 'Admin';
            CutiModel::createPengajuan($data, $userId, $userName);

            $msg = !empty($data['langsung_approve'])
                ? 'Pengajuan cuti berhasil disimpan dan langsung disetujui (saldo telah disesuaikan).'
                : 'Pengajuan cuti berhasil ditambahkan dan masuk ke antrean Data Approve.';

            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Proses Approve / Tolak / Batalkan Pengajuan Cuti (Mendukung Multi-Step Approval)
     */
    public static function approve(): void
    {
        CSRF::validate();
        $returnTab = $_POST['return_tab'] ?? 'approve';

        try {
            $pengajuanId = (int)($_POST['pengajuan_id'] ?? 0);
            $keputusan = trim($_POST['keputusan'] ?? '');
            $catatan = trim($_POST['catatan_approval'] ?? '');
            $stepOrder = !empty($_POST['step_order']) ? (int)$_POST['step_order'] : null;
            $approveAll = !empty($_POST['approve_all']);

            $userId = Auth::id();
            $userName = Auth::name() ?: 'Admin';
            $jabatanTitle = Auth::jabatan();
            $approverDisplayName = (!empty($jabatanTitle) && $jabatanTitle !== 'Pegawai' && $jabatanTitle !== 'User')
                ? ($userName . ' (' . $jabatanTitle . ')')
                : $userName;

            // Validasi otoritas jika step ditujukan ke Atasan Langsung / Pegawai Spesifik
            $isUserAdmin = Auth::isSuperAdmin() || Auth::hasRole('admin');
            if (!$isUserAdmin && $keputusan !== 'Dibatalkan') {
                $curStepCheck = CutiModel::getCurrentPendingStep($pengajuanId);
                $reqPegId = !empty($curStepCheck['approver_pegawai_id']) ? (int)$curStepCheck['approver_pegawai_id'] : 0;
                if ($reqPegId > 0) {
                    $linkedPeg = Auth::findLinkedPegawai(Auth::user());
                    $myPegId = (int)($linkedPeg['id'] ?? 0);
                    if ($myPegId !== $reqPegId) {
                        $targetName = $curStepCheck['approver_pegawai_nama'] ?: ($curStepCheck['approver_role'] ?: 'Atasan Langsung');
                        throw new Exception("Tahap persetujuan ini khusus untuk {$targetName} sesuai SK Penugasan pegawai.");
                    }
                }
            }

            if ($stepOrder !== null || $approveAll) {
                CutiModel::approvePengajuanStep($pengajuanId, $stepOrder ?: 1, $keputusan, $catatan, $userId, $approverDisplayName, $approveAll);
            } else {
                CutiModel::approvePengajuan($pengajuanId, $keputusan, $catatan, $userId, $approverDisplayName);
            }

            $label = match($keputusan) {
                'Disetujui' => $approveAll ? 'Pengajuan cuti berhasil DISETUJUI FINAL untuk seluruh tahapan dan saldo telah dipotong.' : 'Tahapan persetujuan cuti berhasil diproses.',
                'Ditolak'   => 'Pengajuan cuti telah DITOLAK.',
                'Dibatalkan'=> 'Pengajuan cuti telah DIBATALKAN dan saldo telah dikembalikan.',
                default     => 'Status pengajuan cuti berhasil diperbarui.'
            };

            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $label, 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus Permanen Pengajuan Cuti (Khususnya yang sudah Dibatalkan / Bersihkan Database)
     */
    public static function deletePengajuan(): void
    {
        CSRF::validate();
        $returnTab = $_POST['return_tab'] ?? 'riwayat';

        try {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID permohonan cuti tidak valid.');
            }

            $success = CutiModel::deletePengajuan($id);
            if (!$success) {
                throw new Exception('Data pengajuan cuti tidak ditemukan atau sudah dihapus sebelumnya.');
            }

            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), 'Data pengajuan cuti yang dibatalkan beserta lampirannya berhasil dihapus permanen dari database.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Simpan / Update 1 Step Hierarki Approval Custom
     */
    public static function storeHierarki(): void
    {
        CSRF::validate();
        try {
            CutiModel::saveHierarkiStep($_POST);
            Response::redirect(url('kelola-cuti?tab=hierarki'), 'Pengaturan tahapan hierarki approval berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=hierarki'), $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus 1 Step Hierarki Approval
     */
    public static function deleteHierarki(): void
    {
        CSRF::validate();
        try {
            $id = (int)($_POST['id'] ?? 0);
            CutiModel::deleteHierarkiStep($id);
            Response::redirect(url('kelola-cuti?tab=hierarki'), 'Tahapan hierarki approval berhasil dihapus.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=hierarki'), $e->getMessage(), 'error');
        }
    }

    /**
     * Reset Hierarki Approval ke Template Standar
     */
    public static function resetHierarki(): void
    {
        CSRF::validate();
        try {
            CutiModel::resetHierarkiDefault();
            Response::redirect(url('kelola-cuti?tab=hierarki'), 'Alur hierarki approval telah di-reset ke template standar sistem.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=hierarki'), $e->getMessage(), 'error');
        }
    }

    /**
     * Simpan / Edit Jenis Cuti (Cuti Tahunan maupun Cuti Khusus)
     */
    public static function storeJenisCuti(): void
    {
        CSRF::validate();
        try {
            $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
            CutiModel::saveJenisCuti($_POST, $id);
            $msg = $id ? 'Data jenis cuti berhasil diperbarui.' : 'Jenis Cuti Khusus baru berhasil ditambahkan.';
            Response::redirect(url('kelola-cuti?tab=jenis'), $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=jenis'), $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus Jenis Cuti Khusus
     */
    public static function deleteJenisCuti(): void
    {
        CSRF::validate();
        try {
            $id = (int)($_POST['id'] ?? 0);
            CutiModel::deleteJenisCuti($id);
            Response::redirect(url('kelola-cuti?tab=jenis'), 'Jenis cuti khusus berhasil dihapus.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=jenis'), $e->getMessage(), 'error');
        }
    }

    /**
     * Penyesuaian Manual Saldo Cuti Tahunan Pegawai
     */
    public static function adjustSaldo(): void
    {
        CSRF::validate();
        $returnTab = $_POST['return_tab'] ?? 'pegawai';

        try {
            $pegawaiId = (int)($_POST['pegawai_id'] ?? 0);
            $saldoBaru = (int)($_POST['saldo_tahunan'] ?? 0);
            $keterangan = trim($_POST['keterangan'] ?? 'Penyesuaian saldo cuti tahunan oleh Admin');

            if ($pegawaiId <= 0) {
                throw new Exception('Pegawai tidak valid.');
            }

            $userId = Auth::id();
            $userName = Auth::name() ?: 'Admin';
            CutiModel::adjustSaldoPegawai($pegawaiId, $saldoBaru, $keterangan, $userId, $userName);

            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), 'Saldo Cuti Tahunan pegawai berhasil disesuaikan dan tercatat di Log.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Trigger Penambahan Bulanan (+1) untuk seluruh pegawai aktif (maksimal 36)
     */
    public static function triggerTambahBulanan(): void
    {
        CSRF::validate();
        $returnTab = $_POST['return_tab'] ?? 'pegawai';

        try {
            $userId = Auth::id();
            $userName = Auth::name() ?: 'Admin';
            $cnt = CutiModel::triggerTambahBulananManual($userId, $userName);

            Response::redirect(
                url('kelola-cuti?tab=' . urlencode($returnTab)),
                "Berhasil menambahkan +1 hari Cuti Tahunan untuk {$cnt} pegawai aktif (batas maksimal 36 hari).",
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Cetak Surat Izin Cuti Pegawai
     */
    public static function cetakSurat(int $id): void
    {
        $cuti = CutiModel::getPengajuanById($id);
        if (!$cuti) {
            Response::redirect(url('kelola-cuti?tab=riwayat'), 'Data pengajuan cuti tidak ditemukan.', 'error');
        }

        include BASE_PATH . '/modules/kelola-cuti/views/cetak_surat.php';
        exit;
    }

    /**
     * Export Data Rekap Cuti Pegawai ke Excel (.xlsx)
     */
    public static function exportCsv(): void
    {
        $rows = CutiModel::getAllPegawaiCuti($_GET);

        $headers = [
            'No', 'NIY', 'Nama Pegawai', 'Unit Tugas', 'Jabatan', 'Status Pegawai',
            'Hak Cuti Akumulasi', 'Terpakai (Tahunan)', 'Terpakai (Khusus)', 'Sisa Cuti Tahunan (Maks 36)',
            'Periode Tambah Terakhir', 'Status Hari Ini'
        ];

        $exportRows = [];
        foreach ($rows as $idx => $r) {
            $namaLengkap = $r['nama'] . (!empty($r['gelar']) ? ', ' . $r['gelar'] : '');
            $sisa = (int)$r['saldo_tahunan'];
            $terpakaiTahunan = (int)$r['total_terpakai_tahunan'];
            $hakCuti = min(36, max($sisa + $terpakaiTahunan, (int)$r['total_didapat']));
            $exportRows[] = [
                $idx + 1,
                $r['niy'] ?: '-',
                $namaLengkap,
                $r['unit_tugas'] ?: '-',
                $r['jabatan'] ?: '-',
                $r['status_pegawai'] ?: ($r['status_kerja'] ?: 'Tetap'),
                $hakCuti . ' Hari',
                $terpakaiTahunan . ' Hari',
                (int)$r['total_terpakai_khusus'] . ' Hari',
                $sisa . ' Hari',
                $r['periode_terakhir_tambah'] ?: date('Y-m'),
                ((int)$r['sedang_cuti'] > 0) ? 'Sedang Cuti' : 'Aktif Bekerja'
            ];
        }

        ExcelHelper::exportExcel('Rekap_Cuti_Pegawai_' . date('Ymd_His') . '.xlsx', $headers, $exportRows, 'Rekap Cuti Pegawai');
    }

    /**
     * Halaman Publik Approval Cuti Langsung via Link WhatsApp (/cuti-approve/{token})
     */
    public static function publicApproveView(string $token): void
    {
        CutiModel::init();
        $resolved = CutiModel::resolveApprovalToken($token);
        if (!$resolved) {
            http_response_code(404);
            $pageError = 'Tautan approval cuti tidak valid atau sudah dihapus. Silakan buka Portal BIP untuk melihat daftar pengajuan cuti.';
            $tokRow = null;
            $cuti = null;
            $targetStep = null;
            $activePendingStep = null;
            $flashSuccess = null;
            $flashError = null;
            include BASE_PATH . '/modules/kelola-cuti/views/public_approve.php';
            return;
        }

        $tokRow            = $resolved['token_row'];
        $cuti              = $resolved['cuti'];
        $targetStep        = $resolved['target_step'];
        $activePendingStep = $resolved['active_pending_step'];
        $pageError         = null;
        $flashSuccess      = $_SESSION['_cuti_pub_success'] ?? null;
        $flashError        = $_SESSION['_cuti_pub_error'] ?? null;
        unset($_SESSION['_cuti_pub_success'], $_SESSION['_cuti_pub_error']);

        include BASE_PATH . '/modules/kelola-cuti/views/public_approve.php';
    }

    /**
     * Proses Keputusan Setujui / Tolak Cuti dari Link WhatsApp (/cuti-approve/{token})
     */
    public static function publicApproveAction(string $token): void
    {
        CutiModel::init();
        $resolved = CutiModel::resolveApprovalToken($token);
        $redirectUrl = url('cuti-approve/' . rawurlencode($token));
        if (!$resolved) {
            http_response_code(404);
            echo 'Tautan approval cuti tidak valid.';
            return;
        }

        if (!CSRF::validate()) {
            $_SESSION['_cuti_pub_error'] = 'Sesi halaman kadaluarsa. Silakan ulangi keputusan Anda.';
            header('Location: ' . $redirectUrl);
            exit;
        }

        $tokRow            = $resolved['token_row'];
        $cuti              = $resolved['cuti'];
        $targetStep        = $resolved['target_step'];
        $activePendingStep = $resolved['active_pending_step'];

        $pengajuanId = (int)$cuti['id'];
        $stepOrder   = (int)$tokRow['step_order'];
        $keputusan   = trim((string)($_POST['keputusan'] ?? ''));
        $catatan     = trim((string)($_POST['catatan_approval'] ?? ''));

        if (($cuti['status'] ?? '') !== 'Pending') {
            $_SESSION['_cuti_pub_error'] = 'Pengajuan cuti ini sudah selesai diproses sebelumnya (' . ($cuti['status'] ?? '-') . ').';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if (!$targetStep || ($targetStep['status'] ?? '') !== 'Pending') {
            $_SESSION['_cuti_pub_error'] = 'Tahapan approval ini sudah selesai diproses sebelumnya.';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if ($activePendingStep && (int)$activePendingStep['step_order'] !== $stepOrder) {
            $_SESSION['_cuti_pub_error'] = 'Belum giliran tahap ini. Saat ini sedang menunggu Tahap ' . (int)$activePendingStep['step_order'] . ' (' . ($activePendingStep['step_nama'] ?? '') . ').';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
            $_SESSION['_cuti_pub_error'] = 'Pilih keputusan Setujui atau Tolak.';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if ($keputusan === 'Ditolak' && $catatan === '') {
            $_SESSION['_cuti_pub_error'] = 'Alasan penolakan wajib diisi jika menolak pengajuan cuti.';
            header('Location: ' . $redirectUrl);
            exit;
        }

        $apPid  = (int)($tokRow['approver_pegawai_id'] ?? 0);
        $apNama = trim((string)($tokRow['approver_nama'] ?? '')) ?: 'Approver';
        $apJab  = trim((string)($tokRow['approver_jabatan'] ?? ''));
        $approverDisplay = ($apJab !== '' && stripos($apNama, $apJab) === false)
            ? ($apNama . ' (' . $apJab . ')')
            : $apNama;

        $approverUserId = null;
        if ($apPid > 0) {
            try {
                $uRow = Database::getInstance()->find("SELECT id FROM `users` WHERE `pegawai_id` = ? AND `is_active` = 1 LIMIT 1", [$apPid]);
                if ($uRow && !empty($uRow['id'])) {
                    $approverUserId = (int)$uRow['id'];
                }
            } catch (Throwable $e) {}
        }

        try {
            CutiModel::approvePengajuanStep($pengajuanId, $stepOrder, $keputusan, $catatan, $approverUserId, $approverDisplay, false);
            try {
                Database::getInstance()->query(
                    "UPDATE `cuti_approval_tokens` SET `used_at` = NOW() WHERE `pengajuan_id` = ? AND `step_order` = ?",
                    [$pengajuanId, $stepOrder]
                );
            } catch (Throwable $e) {}

            $updated = CutiModel::getPengajuanById($pengajuanId);
            $updatedSteps = CutiModel::getPengajuanSteps($pengajuanId);
            if ($keputusan === 'Ditolak') {
                $_SESSION['_cuti_pub_success'] = 'Pengajuan cuti telah DITOLAK. Notifikasi WhatsApp & Lonceng telah dikirimkan ke pemohon.';
            } elseif ($updated && ($updated['status'] ?? '') === 'Disetujui') {
                $_SESSION['_cuti_pub_success'] = 'Pengajuan cuti telah DISETUJUI FINAL, saldo cuti telah disesuaikan, dan notifikasi WA + Lonceng terkirim ke pemohon.';
            } else {
                $nextNama = 'tahap selanjutnya';
                foreach ($updatedSteps as $st) {
                    if (($st['status'] ?? '') === 'Pending') {
                        $nextNama = 'Tahap ' . (int)$st['step_order'] . ' (' . ($st['step_nama'] ?? '') . ')';
                        break;
                    }
                }
                $_SESSION['_cuti_pub_success'] = "Tahap {$stepOrder} berhasil DISETUJUI! Notifikasi WhatsApp & Link Approve otomatis diteruskan ke {$nextNama}.";
            }
            header('Location: ' . $redirectUrl . '?done=1');
            exit;
        } catch (Throwable $e) {
            $_SESSION['_cuti_pub_error'] = 'Gagal memproses persetujuan: ' . $e->getMessage();
            header('Location: ' . $redirectUrl);
            exit;
        }
    }

    /**
     * Kirim ulang Notifikasi WhatsApp + Link Approve ke Approver tahap aktif sesuai Hierarki Cuti
     */
    public static function resendApprovalWa(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'approve')) ?: 'approve';
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), 'Token keamanan tidak valid.', 'error');
        }
        try {
            $pengajuanId = (int)($_POST['pengajuan_id'] ?? 0);
            $cuti = CutiModel::getPengajuanById($pengajuanId);
            if (!$cuti || ($cuti['status'] ?? '') !== 'Pending') {
                throw new Exception('Pengajuan cuti tidak ditemukan atau sudah selesai diproses.');
            }
            $activeStep = CutiModel::getCurrentPendingStep($pengajuanId);
            if (!$activeStep) {
                throw new Exception('Tidak ada tahapan approval yang sedang menunggu.');
            }
            $res = CutiModel::notifyApproversForStep($pengajuanId, $activeStep, false, false);
            $recNames = !empty($res['recipients']) ? implode(', ', $res['recipients']) : '-';
            if (($res['wa_sent'] ?? 0) > 0) {
                Response::redirect(
                    url('kelola-cuti?tab=' . urlencode($returnTab)),
                    "Notifikasi WA & Link Approve Tahap {$activeStep['step_order']} ({$activeStep['step_nama']}) berhasil dikirim ke: {$recNames}.",
                    'success'
                );
            } else {
                Response::redirect(
                    url('kelola-cuti?tab=' . urlencode($returnTab)),
                    "WA belum terkirim (terkirim: {$res['wa_sent']}, tanpa No WA: {$res['wa_skipped']}, gagal: {$res['wa_failed']}). Pastikan WA Gateway terhubung & No WA approver ({$recNames}) sudah terisi.",
                    'warning'
                );
            }
        } catch (Throwable $e) {
            Response::redirect(url('kelola-cuti?tab=' . urlencode($returnTab)), 'Gagal mengirim WA approval: ' . $e->getMessage(), 'error');
        }
    }
}
