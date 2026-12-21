<?php
/**
 * IzinGuruController - Controller untuk Modul Kelola Izin Pegawai
 * (Mengelola Izin Tidak Masuk & Izin Keluar Kelas untuk Guru PAUD–SMA dan Support System
 *  dengan Dashboard Harian, Approval Berhierarki, dan Notifikasi ke Approver)
 */

require_once BASE_PATH . '/modules/kelola-izin-guru/models/IzinPegawaiModel.php';

class IzinGuruController
{
    /**
     * Resolve konteks pegawai, SK jabatan, dan unit SK milik akun yang sedang login
     */
    public static function resolveViewerContext(): array
    {
        $db = Database::getInstance();
        $currentUser = Auth::user();
        $linkedPegawai = Auth::findLinkedPegawai($currentUser);

        $currentPegawaiId = !empty($linkedPegawai['id']) ? (int)$linkedPegawai['id'] : 0;
        $currentJabatanNama = Auth::jabatan();
        $currentJabatanIds = [];
        $currentUnitSks = [];

        if ($currentPegawaiId > 0) {
            try {
                $assigns = $db->findAll("
                    SELECT pp.jabatan_id, mj.nama AS jabatan_nama, mu.nama AS unit_nama
                    FROM `pegawai_penugasan` pp
                    LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                    LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                    WHERE pp.pegawai_id = ? AND pp.status = 'Aktif'
                    ORDER BY pp.id DESC
                ", [$currentPegawaiId]);

                foreach ($assigns as $asg) {
                    if (!empty($asg['jabatan_id'])) {
                        $jid = (int)$asg['jabatan_id'];
                        if (!in_array($jid, $currentJabatanIds, true)) {
                            $currentJabatanIds[] = $jid;
                        }
                        if (!empty($asg['jabatan_nama']) && (empty($currentJabatanNama) || $currentJabatanNama === 'Pegawai')) {
                            $currentJabatanNama = $asg['jabatan_nama'];
                        }
                    }
                    if (!empty($asg['unit_nama'])) {
                        $uNorm = IzinPegawaiModel::normalizeUnit($asg['unit_nama']);
                        if (!in_array($uNorm, $currentUnitSks, true)) {
                            $currentUnitSks[] = $uNorm;
                        }
                    }
                }
            } catch (Throwable $e) {}

            if (!empty($linkedPegawai['unit_tugas'])) {
                $uPeg = IzinPegawaiModel::normalizeUnit($linkedPegawai['unit_tugas']);
                if (!in_array($uPeg, $currentUnitSks, true)) {
                    $currentUnitSks[] = $uPeg;
                }
            }

            if (empty($currentJabatanIds) && !empty($linkedPegawai['jabatan'])) {
                try {
                    $jRow = $db->find("SELECT id, nama FROM `master_jabatan` WHERE nama = ? LIMIT 1", [trim((string)$linkedPegawai['jabatan'])]);
                    if ($jRow) {
                        $currentJabatanIds[] = (int)$jRow['id'];
                        $currentJabatanNama = $jRow['nama'];
                    }
                } catch (Throwable $e) {}
            }
        }

        return [
            'user_id'      => (int)(Auth::id() ?? 0),
            'pegawai_id'   => $currentPegawaiId,
            'jabatan_ids'  => $currentJabatanIds,
            'jabatan_nama' => (string)$currentJabatanNama,
            'unit_sks'     => $currentUnitSks,
            'is_admin'     => Auth::isSuperAdmin() || Auth::hasRole('admin'),
        ];
    }

    /**
     * Halaman Utama Modul Kelola Izin Pegawai (Multi-Tab + Sidebar Khusus)
     */
    public static function index(): void
    {
        IzinPegawaiModel::init();

        $activeTab = trim((string)($_GET['tab'] ?? 'dashboard'));
        $allowedTabs = ['dashboard', 'approve', 'pengajuan', 'riwayat', 'hierarki'];
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'dashboard';
        }

        $viewerContext = self::resolveViewerContext();
        $highlightId = !empty($_GET['highlight']) ? (int)$_GET['highlight'] : 0;

        // 1. Dashboard Harian
        $tanggalDash = trim((string)($_GET['tanggal'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalDash)) {
            $tanggalDash = date('Y-m-d');
        }
        $dashFilters = [
            'unit_sk'       => trim((string)($_GET['unit_dash'] ?? '')),
            'jenis_pegawai' => trim((string)($_GET['jp_dash'] ?? '')),
            'jenis_izin'    => trim((string)($_GET['ji_dash'] ?? '')),
        ];
        $dashboardData = IzinPegawaiModel::getDashboardData($tanggalDash, $dashFilters, $viewerContext);

        // 2. Antrean Verifikasi & Approval (Pending)
        $approveFilters = [
            'status'        => 'Menunggu Persetujuan',
            'unit_sk'       => trim((string)($_GET['unit_approve'] ?? '')),
            'jenis_pegawai' => trim((string)($_GET['jp_approve'] ?? '')),
            'jenis_izin'    => trim((string)($_GET['ji_approve'] ?? '')),
            'search'        => trim((string)($_GET['search_approve'] ?? '')),
        ];
        $pendingList = IzinPegawaiModel::getIzinList($approveFilters);

        // 3. Semua Data Pengajuan
        $pengajuanFilters = [
            'status'        => trim((string)($_GET['status_pengajuan'] ?? '')),
            'unit_sk'       => trim((string)($_GET['unit_pengajuan'] ?? '')),
            'jenis_pegawai' => trim((string)($_GET['jp_pengajuan'] ?? '')),
            'jenis_izin'    => trim((string)($_GET['ji_pengajuan'] ?? '')),
            'search'        => trim((string)($_GET['search_pengajuan'] ?? '')),
        ];
        $pengajuanList = IzinPegawaiModel::getIzinList($pengajuanFilters);

        // 4. Riwayat Approve (Disetujui / Ditolak)
        $statusRiwayat = trim((string)($_GET['status_riwayat'] ?? ''));
        $riwayatFilters = [
            'status'        => $statusRiwayat !== '' ? $statusRiwayat : ['Disetujui', 'Ditolak'],
            'unit_sk'       => trim((string)($_GET['unit_riwayat'] ?? '')),
            'jenis_pegawai' => trim((string)($_GET['jp_riwayat'] ?? '')),
            'jenis_izin'    => trim((string)($_GET['ji_riwayat'] ?? '')),
            'search'        => trim((string)($_GET['search_riwayat'] ?? '')),
            'order_by'      => 'disetujui_pada',
        ];
        $riwayatList = IzinPegawaiModel::getIzinList($riwayatFilters);

        // 5. Hierarki Approval Custom
        $hierarkiFilters = [
            'unit'          => trim((string)($_GET['unit_hierarki'] ?? '')),
            'jenis_pegawai' => trim((string)($_GET['jp_hierarki'] ?? '')),
            'jenis_izin'    => trim((string)($_GET['ji_hierarki'] ?? '')),
        ];
        $hierarkiList = IzinPegawaiModel::getAllHierarki($hierarkiFilters);

        // Master Data Dropdown
        $db = Database::getInstance();
        $unitOptions = IzinPegawaiModel::getAvailableUnits();
        $masterJabatanGuru = [];
        $masterJabatanSupport = [];
        $allMasterJabatan = [];
        try {
            $masterJabatanGuru = $db->findAll("SELECT id, nama, kategori FROM `master_jabatan` WHERE kategori = 'guru' OR kategori IS NULL ORDER BY nama ASC");
            $masterJabatanSupport = $db->findAll("SELECT id, nama, kategori FROM `master_jabatan` WHERE kategori = 'support_system' ORDER BY nama ASC");
            $allMasterJabatan = $db->findAll("SELECT id, nama, kategori FROM `master_jabatan` ORDER BY (kategori = 'guru') DESC, nama ASC");
        } catch (Throwable $e) {}
        $pegawaiDropdown = IzinPegawaiModel::getPegawaiDropdownList();

        $pageTitle = 'Kelola Izin Pegawai';
        $breadcrumbs = [
            ['label' => 'Kepegawaian'],
            ['label' => 'Kelola Izin Pegawai', 'url' => url('kelola-izin-guru')],
            ['label' => match ($activeTab) {
                'approve'   => 'Verifikasi & Approval Berhierarki',
                'pengajuan' => 'Semua Data Pengajuan',
                'riwayat'   => 'Riwayat Persetujuan',
                'hierarki'  => 'Pengaturan Hierarki Approval',
                default     => 'Dashboard Harian Pegawai Izin'
            }]
        ];
        $customSidebar = BASE_PATH . '/modules/kelola-izin-guru/views/sidebar.php';

        ob_start();
        include BASE_PATH . '/modules/kelola-izin-guru/views/index.php';
        $content = ob_get_clean();

        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan pengajuan izin baru dari Portal Web
     */
    public static function storePengajuan(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'pengajuan')) ?: 'pengajuan';
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), 'Token keamanan tidak valid. Silakan muat ulang halaman.', 'error');
        }

        try {
            $data = $_POST;

            if (!empty($_FILES['lampiran']['name']) && $_FILES['lampiran']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['lampiran']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx'];
                if (!in_array($ext, $allowed, true)) {
                    throw new Exception('Format lampiran harus JPG, PNG, WEBP, PDF, atau DOC/DOCX.');
                }
                $uploadDir = BASE_PATH . '/storage/uploads/izin';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $pid = (int)($data['pegawai_id'] ?? 0);
                $fname = 'izin_' . $pid . '_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['lampiran']['tmp_name'], $uploadDir . '/' . $fname)) {
                    $data['lampiran_dokumen'] = 'storage/uploads/izin/' . $fname;
                }
            }

            $userId = Auth::id();
            $userName = Auth::name() ?: 'Admin';
            IzinPegawaiModel::createPengajuan($data, $userId, $userName);

            $msg = !empty($data['langsung_approve'])
                ? 'Pengajuan izin berhasil disimpan dan langsung disetujui.'
                : 'Pengajuan izin berhasil dikirim & notifikasi telah diteruskan ke approver Tahap 1.';
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Proses Approve / Tolak satu tahap (atau Bypass semua tahap khusus Admin)
     */
    public static function approve(): void
    {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (!empty($_POST['ajax']) && $_POST['ajax'] === '1');
        $returnTab = trim((string)($_POST['return_tab'] ?? 'approve')) ?: 'approve';
        if (!CSRF::validate()) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid. Silakan muat ulang halaman.']);
                exit;
            }
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), 'Token keamanan tidak valid. Silakan muat ulang halaman.', 'error');
        }

        try {
            $izinId = (int)($_POST['izin_id'] ?? 0);
            $stepOrder = max(1, (int)($_POST['step_order'] ?? 1));
            $keputusan = trim((string)($_POST['keputusan'] ?? ''));
            $catatan = trim((string)($_POST['catatan_approval'] ?? ''));
            $approveAll = !empty($_POST['approve_all']);

            if ($izinId <= 0) {
                throw new Exception('ID pengajuan izin tidak valid.');
            }

            $viewerContext = self::resolveViewerContext();
            $izin = IzinPegawaiModel::getIzinById($izinId);
            if (!$izin) {
                throw new Exception('Data pengajuan izin tidak ditemukan.');
            }

            // Cari step aktif yang hendak diproses
            $targetStep = null;
            foreach (($izin['steps'] ?? []) as $st) {
                if ((int)$st['step_order'] === $stepOrder && $st['status'] === 'Pending') {
                    $targetStep = $st;
                    break;
                }
            }
            if (!$targetStep) {
                foreach (($izin['steps'] ?? []) as $st) {
                    if ($st['status'] === 'Pending') {
                        $targetStep = $st;
                        $stepOrder = (int)$st['step_order'];
                        break;
                    }
                }
            }

            if ($approveAll && empty($viewerContext['is_admin'])) {
                throw new Exception('Hanya Administrator yang dapat melakukan bypass seluruh tahapan sekaligus.');
            }
            if ($targetStep && !IzinPegawaiModel::isCurrentUserTurnForStep($targetStep, (string)($izin['unit_sk'] ?? 'Yayasan'), $viewerContext)) {
                throw new Exception('Tahap ini bukan giliran jabatan/akun Anda untuk melakukan persetujuan.');
            }

            $userId = Auth::id();
            $userName = Auth::name() ?: 'Admin';
            $jabTitle = trim((string)($viewerContext['jabatan_nama'] ?: Auth::jabatan()));
            $approverDisplay = ($jabTitle !== '' && !in_array($jabTitle, ['Pegawai', 'User'], true))
                ? ($userName . ' (' . $jabTitle . ')')
                : $userName;

            IzinPegawaiModel::approveIzinStep($izinId, $stepOrder, $keputusan, $catatan, $userId, $approverDisplay, $approveAll);

            $updatedIzin = IzinPegawaiModel::getIzinById($izinId);
            $isFinalApproved = ($updatedIzin && ($updatedIzin['status'] ?? '') === 'Disetujui');

            $msg = match ($keputusan) {
                'Disetujui' => $isFinalApproved
                    ? 'Izin pegawai DISETUJUI FINAL, otomatis disinkronkan ke absensi (termasuk tanggal lewat hari), & notifikasi dikirim ke pemohon.'
                    : 'Tahapan approval berhasil disetujui. Notifikasi otomatis dikirim ke tahap berikutnya & pemohon.',
                'Ditolak' => 'Pengajuan izin telah DITOLAK & notifikasi dikirim ke pemohon.',
                default   => 'Status persetujuan izin berhasil diperbarui.',
            };
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'         => true,
                    'message'         => $msg,
                    'final_status'    => $updatedIzin['status'] ?? $keputusan,
                    'synced_absensi'  => $isFinalApproved,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $msg, 'success');
        } catch (Throwable $e) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                exit;
            }
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus pengajuan izin
     */
    public static function deletePengajuan(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'pengajuan')) ?: 'pengajuan';
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), 'Token keamanan tidak valid.', 'error');
        }
        try {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID izin tidak valid.');
            }
            IzinPegawaiModel::deleteIzin($id);
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), 'Data pengajuan izin berhasil dihapus.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Batalkan pengajuan izin oleh pemiliknya sendiri (status masih Menunggu Persetujuan) atau admin
     */
    public static function cancelPengajuan(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'pengajuan')) ?: 'pengajuan';
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), 'Token keamanan tidak valid.', 'error');
        }
        try {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID izin tidak valid.');
            }

            IzinPegawaiModel::init();
            $row = Database::getInstance()->find("SELECT * FROM `izin_guru` WHERE `id` = ? LIMIT 1", [$id]);
            if (!$row) {
                throw new Exception('Data pengajuan izin tidak ditemukan.');
            }

            $viewerContext = self::resolveViewerContext();
            $myPegawaiId = (int)($viewerContext['pegawai_id'] ?? 0);
            $myUserId = (int)(Auth::id() ?? 0);
            $isOwner = ($myPegawaiId > 0 && (int)($row['guru_id'] ?? 0) === $myPegawaiId)
                || ($myUserId > 0 && (int)($row['user_id'] ?? 0) === $myUserId);
            $canAdminDelete = RBAC::hasAnyPermission(['izin_guru.delete', 'izin_guru.approve']) || Auth::isSuperAdmin();

            if (!$isOwner && !$canAdminDelete) {
                throw new Exception('Anda tidak berhak membatalkan pengajuan izin ini.');
            }
            if (($row['status'] ?? '') !== 'Menunggu Persetujuan') {
                throw new Exception('Hanya pengajuan izin yang masih Menunggu Persetujuan yang dapat dibatalkan.');
            }

            $nomor = $row['nomor_izin'] ?: ('IZN-' . $id);
            IzinPegawaiModel::deleteIzin($id);
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), "Pengajuan izin [{$nomor}] berhasil dibatalkan.", 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }

    /**
     * Simpan / Edit 1 tahapan Hierarki Approval Izin
     */
    public static function storeHierarki(): void
    {
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), 'Token keamanan tidak valid.', 'error');
        }
        try {
            IzinPegawaiModel::saveHierarkiStep($_POST);
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), 'Tahapan hierarki approval izin berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), $e->getMessage(), 'error');
        }
    }

    /**
     * Hapus 1 tahapan Hierarki Approval Izin
     */
    public static function deleteHierarki(): void
    {
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), 'Token keamanan tidak valid.', 'error');
        }
        try {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                IzinPegawaiModel::deleteHierarkiStep($id);
            }
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), 'Tahapan hierarki approval izin berhasil dihapus.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), $e->getMessage(), 'error');
        }
    }

    /**
     * Reset Hierarki Approval ke Template Default (Guru PAUD-SMA & Support System)
     */
    public static function resetHierarki(): void
    {
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), 'Token keamanan tidak valid.', 'error');
        }
        try {
            IzinPegawaiModel::resetHierarkiDefault();
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), 'Hierarki approval izin berhasil dikembalikan ke template default.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=hierarki'), $e->getMessage(), 'error');
        }
    }

    /**
     * Cetak Surat Izin Pegawai resmi
     */
    public static function cetakSurat(int $id): void
    {
        $izin = IzinPegawaiModel::getIzinById($id);
        if (!$izin) {
            Response::redirect(url('kelola-izin-guru?tab=pengajuan'), 'Data surat izin tidak ditemukan.', 'error');
        }
        include BASE_PATH . '/modules/kelola-izin-guru/views/cetak_surat.php';
        exit;
    }

    /**
     * Export Excel Data Izin Pegawai
     */
    public static function exportCsv(): void
    {
        $filters = [
            'status'        => trim((string)($_GET['status'] ?? '')),
            'unit_sk'       => trim((string)($_GET['unit_sk'] ?? '')),
            'jenis_pegawai' => trim((string)($_GET['jenis_pegawai'] ?? '')),
            'jenis_izin'    => trim((string)($_GET['jenis_izin'] ?? '')),
            'tanggal'       => trim((string)($_GET['tanggal'] ?? '')),
            'search'        => trim((string)($_GET['search'] ?? '')),
        ];
        $rows = IzinPegawaiModel::getIzinList($filters);

        $headers = [
            'No', 'Nomor Izin', 'Nama Pegawai', 'NIY', 'Jenis Pegawai (SK)', 'Unit/Jenjang (SK)', 'Jabatan (SK)', 'No SK',
            'Jenis Izin', 'Kategori', 'Tanggal Mulai', 'Tanggal Selesai', 'Jam Keluar', 'Jam Kembali',
            'Kelas Terdampak', 'Guru Pengganti', 'Alasan', 'Status', 'Disetujui Oleh', 'Catatan Pimpinan'
        ];
        $exportRows = [];
        foreach ($rows as $idx => $r) {
            $exportRows[] = [
                $idx + 1,
                $r['nomor_izin'] ?: ('IZN-' . str_pad((string)$r['id'], 4, '0', STR_PAD_LEFT)),
                $r['nama_pegawai'],
                $r['niy'] ?: '-',
                $r['jenis_pegawai'],
                $r['unit_sk'],
                $r['jabatan_sk'],
                $r['no_sk'] ?: '-',
                $r['jenis_izin'] === 'keluar_mengajar' ? 'Izin Keluar Kelas' : 'Izin Tidak Masuk',
                $r['kategori'] ?: '-',
                $r['tanggal_mulai'],
                $r['tanggal_selesai'],
                $r['jam_keluar'] ?: '-',
                $r['jam_kembali'] ?: '-',
                $r['kelas_terdampak'] ?: '-',
                $r['guru_pengganti'] ?: '-',
                $r['alasan'],
                $r['status'],
                $r['disetujui_oleh'] ?: '-',
                $r['catatan_pimpinan'] ?: '-',
            ];
        }
        ExcelHelper::exportExcel('rekap-izin-pegawai-' . date('Ymd-His') . '.xlsx', $headers, $exportRows, 'Rekap Izin Pegawai');
    }

    /**
     * Halaman Publik Approval Izin Langsung via Link WhatsApp (/izin-approve/{token})
     * Sesuai tahap aktif pada Hierarki Approval Izin — tanpa ribet login.
     */
    public static function publicApproveView(string $token): void
    {
        IzinPegawaiModel::init();
        $resolved = IzinPegawaiModel::resolveApprovalToken($token);
        if (!$resolved) {
            http_response_code(404);
            $pageError = 'Tautan approval izin tidak valid atau sudah dihapus. Silakan buka Portal BIP untuk melihat daftar pengajuan izin.';
            $tokRow = null;
            $izin = null;
            $targetStep = null;
            $activePendingStep = null;
            $flashSuccess = null;
            $flashError = null;
            include BASE_PATH . '/modules/kelola-izin-guru/views/public_approve.php';
            return;
        }

        $tokRow            = $resolved['token_row'];
        $izin              = $resolved['izin'];
        $targetStep        = $resolved['target_step'];
        $activePendingStep = $resolved['active_pending_step'];
        $pageError         = null;
        $flashSuccess      = $_SESSION['_izin_pub_success'] ?? null;
        $flashError        = $_SESSION['_izin_pub_error'] ?? null;
        unset($_SESSION['_izin_pub_success'], $_SESSION['_izin_pub_error']);

        include BASE_PATH . '/modules/kelola-izin-guru/views/public_approve.php';
    }

    /**
     * Proses Keputusan Approve / Tolak dari Link WhatsApp (/izin-approve/{token})
     */
    public static function publicApproveAction(string $token): void
    {
        IzinPegawaiModel::init();
        $resolved = IzinPegawaiModel::resolveApprovalToken($token);
        $redirectUrl = url('izin-approve/' . rawurlencode($token));
        if (!$resolved) {
            http_response_code(404);
            echo 'Tautan approval izin tidak valid.';
            return;
        }

        if (!CSRF::validate()) {
            $_SESSION['_izin_pub_error'] = 'Sesi halaman kadaluarsa. Silakan ulangi keputusan Anda.';
            header('Location: ' . $redirectUrl);
            exit;
        }

        $tokRow            = $resolved['token_row'];
        $izin              = $resolved['izin'];
        $targetStep        = $resolved['target_step'];
        $activePendingStep = $resolved['active_pending_step'];

        $izinId    = (int)$izin['id'];
        $stepOrder = (int)$tokRow['step_order'];
        $keputusan = trim((string)($_POST['keputusan'] ?? ''));
        $catatan   = trim((string)($_POST['catatan_approval'] ?? ''));

        if (($izin['status'] ?? '') !== 'Menunggu Persetujuan') {
            $_SESSION['_izin_pub_error'] = 'Pengajuan izin ini sudah selesai diproses sebelumnya (' . ($izin['status'] ?? '-') . ').';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if (!$targetStep || ($targetStep['status'] ?? '') !== 'Pending') {
            $_SESSION['_izin_pub_error'] = 'Tahapan approval ini sudah selesai diproses sebelumnya.';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if ($activePendingStep && (int)$activePendingStep['step_order'] !== $stepOrder) {
            $_SESSION['_izin_pub_error'] = 'Belum giliran tahap ini. Saat ini sedang menunggu Tahap ' . (int)$activePendingStep['step_order'] . ' (' . ($activePendingStep['step_nama'] ?? '') . ').';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
            $_SESSION['_izin_pub_error'] = 'Pilih keputusan Setujui atau Tolak.';
            header('Location: ' . $redirectUrl);
            exit;
        }
        if ($keputusan === 'Ditolak' && $catatan === '') {
            $_SESSION['_izin_pub_error'] = 'Alasan penolakan wajib diisi jika menolak pengajuan izin.';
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
            IzinPegawaiModel::approveIzinStep($izinId, $stepOrder, $keputusan, $catatan, $approverUserId, $approverDisplay, false);
            try {
                Database::getInstance()->query("UPDATE `izin_approval_tokens` SET `used_at` = NOW() WHERE `izin_id` = ? AND `step_order` = ?", [$izinId, $stepOrder]);
            } catch (Throwable $e) {}

            $updated = IzinPegawaiModel::getIzinById($izinId);
            if ($keputusan === 'Ditolak') {
                $_SESSION['_izin_pub_success'] = 'Pengajuan izin telah DITOLAK. Notifikasi WhatsApp & Push telah dikirimkan ke pemohon.';
            } elseif ($updated && ($updated['status'] ?? '') === 'Disetujui') {
                $_SESSION['_izin_pub_success'] = 'Pengajuan izin telah DISETUJUI FINAL, otomatis disinkronkan ke Absensi, dan notifikasi WA + Push terkirim ke pemohon.';
            } else {
                $nextNama = 'tahap selanjutnya';
                foreach (($updated['steps'] ?? []) as $st) {
                    if (($st['status'] ?? '') === 'Pending') {
                        $nextNama = 'Tahap ' . (int)$st['step_order'] . ' (' . ($st['step_nama'] ?? '') . ')';
                        break;
                    }
                }
                $_SESSION['_izin_pub_success'] = "Tahap {$stepOrder} berhasil DISETUJUI! Notifikasi WhatsApp & Link Approve otomatis diteruskan ke {$nextNama}.";
            }
            header('Location: ' . $redirectUrl . '?done=1');
            exit;
        } catch (Throwable $e) {
            $_SESSION['_izin_pub_error'] = 'Gagal memproses persetujuan: ' . $e->getMessage();
            header('Location: ' . $redirectUrl);
            exit;
        }
    }

    /**
     * Kirim ulang Notifikasi WhatsApp + Link Approve ke Approver tahap aktif sesuai Hierarki Izin
     */
    public static function resendApprovalWa(): void
    {
        $returnTab = trim((string)($_POST['return_tab'] ?? 'approve')) ?: 'approve';
        if (!CSRF::validate()) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), 'Token keamanan tidak valid.', 'error');
        }
        try {
            $izinId = (int)($_POST['izin_id'] ?? 0);
            $izin = IzinPegawaiModel::getIzinById($izinId);
            if (!$izin || ($izin['status'] ?? '') !== 'Menunggu Persetujuan') {
                throw new Exception('Pengajuan izin tidak ditemukan atau sudah selesai diproses.');
            }
            $activeStep = null;
            foreach (($izin['steps'] ?? []) as $st) {
                if (($st['status'] ?? '') === 'Pending') {
                    $activeStep = $st;
                    break;
                }
            }
            if (!$activeStep) {
                throw new Exception('Tidak ada tahapan approval yang sedang menunggu.');
            }
            $res = IzinPegawaiModel::notifyApproversForStep($izinId, $activeStep, false);
            $recNames = !empty($res['recipients']) ? implode(', ', $res['recipients']) : '-';
            if (($res['wa_sent'] ?? 0) > 0) {
                Response::redirect(
                    url('kelola-izin-guru?tab=' . urlencode($returnTab)),
                    "Notifikasi WA & Link Approve Tahap {$activeStep['step_order']} ({$activeStep['step_nama']}) berhasil dikirim ke: {$recNames}.",
                    'success'
                );
            } else {
                Response::redirect(
                    url('kelola-izin-guru?tab=' . urlencode($returnTab)),
                    "WA belum terkirim (terkirim: {$res['wa_sent']}, tanpa No WA: {$res['wa_skipped']}, gagal: {$res['wa_failed']}). Pastikan WA Gateway terhubung & No WA approver ({$recNames}) sudah terisi.",
                    'error'
                );
            }
        } catch (Throwable $e) {
            Response::redirect(url('kelola-izin-guru?tab=' . urlencode($returnTab)), $e->getMessage(), 'error');
        }
    }
}
