<?php
/**
 * KpiController - Controller Modul Data KPI Pegawai
 * Mendukung akses Admin (full RBAC granular) dan Akun Personal (langsung upload & pantau KPI pribadi).
 */

require_once MODULES_PATH . '/kelola-kpi/models/KpiModel.php';

class KpiController
{
    private static function resolveAccess(): array
    {
        $isSuper    = class_exists('Auth') && Auth::isSuperAdmin();
        $isPersonal = class_exists('Auth') && Auth::isPersonalScope();
        $personalPid = $isPersonal ? (int)Auth::personalPegawaiId() : 0;

        if ($personalPid <= 0 && class_exists('Auth')) {
            $linked = Auth::findLinkedPegawai(Auth::user());
            if ($linked && !empty($linked['id'])) {
                $personalPid = (int)$linked['id'];
            }
        }

        $canView         = $isPersonal || $isSuper || RBAC::hasAnyPermission(['kpi.dashboard', 'kpi.view', 'kpi.folder.view', 'kpi.data.view', 'kpi.penilaian.view', 'kpi.riwayat.view', 'kpi.penilaian.approve', 'kpi.data.broadcast']);
        $canManageFolder = !$isPersonal && ($isSuper || RBAC::hasAnyPermission(['kpi.folder.create', 'kpi.folder.update', 'kpi.folder.delete', 'kpi.folder.manage']));
        $canSubmit       = $isPersonal || $isSuper || RBAC::hasAnyPermission(['kpi.data.create', 'kpi.data.update', 'kpi.submit', 'kpi.folder.manage', 'kpi.penilaian.approve']);
        $canNilai        = !$isPersonal && ($isSuper || RBAC::hasAnyPermission(['kpi.penilaian.create', 'kpi.penilaian.update', 'kpi.penilaian.view', 'kpi.nilai']));
        $canApprove      = !$isPersonal && ($isSuper || RBAC::hasAnyPermission(['kpi.penilaian.approve', 'kpi.approve']));
        $canBroadcast    = !$isPersonal && ($isSuper || RBAC::hasAnyPermission(['kpi.data.broadcast', 'kpi.broadcast']));

        return [
            'is_super'          => $isSuper,
            'is_personal'       => $isPersonal,
            'personal_pid'      => $personalPid,
            'can_view'          => $canView,
            'can_manage_folder' => $canManageFolder,
            'can_submit'        => $canSubmit,
            'can_nilai'         => $canNilai,
            'can_approve'       => $canApprove,
            'can_broadcast'     => $canBroadcast,
        ];
    }

    public static function index(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            Response::forbidden('Anda tidak memiliki izin mengakses Modul Data KPI.');
            return;
        }

        $isPersonal  = $access['is_personal'];
        $personalPid = $access['personal_pid'];

        $tab = trim((string)($_GET['tab'] ?? 'dashboard'));
        $allowedTabs = $isPersonal ? ['dashboard', 'data', 'riwayat'] : ['dashboard', 'data', 'penilaian', 'riwayat', 'folder'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'dashboard';
        }
        if ($tab === 'penilaian' && !$access['can_nilai'] && !$access['can_approve']) {
            $tab = 'data';
        }
        if ($tab === 'folder' && !$access['can_manage_folder']) {
            $tab = 'riwayat';
        }

        $units   = KpiModel::getUnitsList();
        $folders = KpiModel::getFolderList(null, $isPersonal ? $personalPid : null);

        $hasExplicitFolder = !empty($_GET['folder_id']) && (int)$_GET['folder_id'] > 0;
        $isDataFolderListMode = ($tab === 'data' && !$hasExplicitFolder);

        // Prioritaskan folder yang aktif menerima untuk default pilihan / card sidebar
        $sidebarFolder = null;
        foreach ($folders as $f) {
            if (!empty($f['is_accepting'])) {
                $sidebarFolder = $f;
                break;
            }
        }
        if (!$sidebarFolder && !empty($folders)) {
            $sidebarFolder = $folders[0];
        }

        if ($isDataFolderListMode) {
            $selectedFolderId = 0;
            $activeFolder = null;
            $dashboardFolderId = $sidebarFolder ? (int)$sidebarFolder['id'] : null;
        } else {
            $selectedFolderId = $hasExplicitFolder ? (int)$_GET['folder_id'] : ($sidebarFolder ? (int)$sidebarFolder['id'] : 0);
            $activeFolder = null;
            foreach ($folders as $f) {
                if ((int)$f['id'] === $selectedFolderId) {
                    $activeFolder = $f;
                    break;
                }
            }
            if (!$activeFolder && $sidebarFolder) {
                $activeFolder = $sidebarFolder;
                $selectedFolderId = (int)$activeFolder['id'];
            }
            $dashboardFolderId = $selectedFolderId > 0 ? $selectedFolderId : null;
        }

        $filters = [
            'tab'              => $tab,
            'folder_id'        => $selectedFolderId,
            'unit'             => $isPersonal ? '' : trim((string)($_GET['unit'] ?? '')),
            'status'           => trim((string)($_GET['status'] ?? '')),
            'search'           => trim((string)($_GET['search'] ?? '')),
            'jenjang'          => $isPersonal ? '' : trim((string)($_GET['jenjang'] ?? '')),
            'tahun'            => !empty($_GET['tahun']) ? (int)$_GET['tahun'] : 0,
            'predikat'         => trim((string)($_GET['predikat'] ?? '')),
            'terbaik'          => !empty($_GET['terbaik']),
            'auto_open_submit' => !empty($_GET['submit']),
        ];

        $dashboard = KpiModel::getDashboardData(
            $dashboardFolderId,
            $filters['unit'] ?: null,
            $isPersonal ? $personalPid : null
        );

        $kpiRows = (!$isDataFolderListMode && $selectedFolderId > 0 && in_array($tab, ['data', 'penilaian'], true))
            ? KpiModel::getFolderKpiRows(
                $selectedFolderId,
                $filters['unit'] ?: null,
                $filters['status'] ?: null,
                $filters['search'] ?: null,
                $isPersonal ? $personalPid : null
            )
            : [];

        $riwayatData = ($tab === 'riwayat')
            ? KpiModel::getAllPegawaiRiwayatKpi(
                $filters['jenjang'] ?: null,
                $filters['unit'] ?: null,
                $filters['tahun'] > 0 ? $filters['tahun'] : null,
                $filters['predikat'] ?: null,
                $filters['terbaik'],
                $filters['search'] ?: null,
                $isPersonal ? $personalPid : null
            )
            : ['years' => [], 'jenjang_list' => KpiModel::getJenjangOptions(), 'rows' => [], 'summary' => ['total_pegawai' => 0, 'sudah_ada_nilai' => 0, 'avg_all' => null, 'total_awards' => 0]];

        $personalHistory = ($isPersonal && $personalPid > 0)
            ? KpiModel::getPegawaiKpiHistory($personalPid)
            : null;

        $personalPegawai = null;
        if ($personalPid > 0) {
            if (!empty($personalHistory['pegawai'])) {
                $personalPegawai = $personalHistory['pegawai'];
            } else {
                $pList = KpiModel::getAssignedPegawaiList(null, null, $personalPid);
                $personalPegawai = $pList[0] ?? null;
            }
        }

        $pageTitle = 'Data KPI';
        $breadcrumbs = [
            ['label' => 'Kepegawaian', 'url' => url('dashboard')],
            ['label' => 'Data KPI', 'url' => url('kelola-kpi')],
            ['label' => match ($tab) {
                'data'      => 'Data KPI',
                'penilaian' => 'Data Penilaian KPI',
                'riwayat'   => 'Riwayat KPI',
                'folder'    => 'Folder KPI',
                default     => 'Dashboard',
            }],
        ];
        $customSidebar = MODULES_PATH . '/kelola-kpi/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/kelola-kpi/views/index.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    private static function formatReopenWaFlash(?array $waRes): string
    {
        if (!$waRes || empty($waRes['triggered'])) {
            return '';
        }
        if (!empty($waRes['wa_disabled'])) {
            return " Link dibuka kembali ({$waRes['total_belum']} pegawai belum kumpul), namun WA Gateway sedang nonaktif.";
        }
        if ((int)($waRes['total_belum'] ?? 0) === 0) {
            return ' Semua pegawai pada folder ini sudah mengumpulkan KPI (tidak ada WA pengingat yang perlu dikirim).';
        }
        $extra = [];
        if ((int)$waRes['wa_skipped'] > 0) {
            $extra[] = "{$waRes['wa_skipped']} tanpa No WA";
        }
        if ((int)$waRes['wa_failed'] > 0) {
            $extra[] = "{$waRes['wa_failed']} gagal";
        }
        $extraStr = !empty($extra) ? ' (' . implode(', ', $extra) . ')' : '';
        return " WA otomatis terkirim ke {$waRes['wa_sent']} dari {$waRes['total_belum']} pegawai yang belum kumpul{$extraStr}.";
    }

    public static function storeFolder(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_manage_folder']) {
            Response::forbidden('Anda tidak memiliki izin mengelola Folder KPI.');
            return;
        }
        CSRF::validate();

        $returnTab = trim((string)($_POST['return_tab'] ?? 'folder'));
        $returnFid = !empty($_POST['return_folder_id']) ? (int)$_POST['return_folder_id'] : 0;
        $targetQuery = 'kelola-kpi?tab=' . urlencode($returnTab) . ($returnTab !== 'data' || $returnFid > 0 ? '' : '');
        $editId = (int)($_POST['id'] ?? 0);
        $oldFolder = $editId > 0 ? KpiModel::getFolderById($editId) : null;
        $wasAccepting = $oldFolder ? KpiModel::isFolderAccepting($oldFolder) : false;

        try {
            @set_time_limit(300);
            @ignore_user_abort(true);

            $fid = KpiModel::saveFolder($_POST, (int)(Auth::id() ?? 1));
            $newFolder = KpiModel::getFolderById($fid);
            $msg = $editId > 0 ? 'Folder KPI berhasil diperbarui.' : 'Folder KPI baru berhasil dibuat.';

            if ($oldFolder && !$wasAccepting && KpiModel::isFolderAccepting($newFolder)) {
                $autoWa = ($_POST['auto_wa_reopen'] ?? '1') !== '0';
                if ($autoWa) {
                    $waRes = KpiModel::sendReopenAutoWa($fid, (int)(Auth::id() ?? 1), Auth::name() ?: 'Admin');
                    $msg .= self::formatReopenWaFlash($waRes);
                }
            }

            $redirUrl = ($returnTab === 'data' && $returnFid <= 0)
                ? url('kelola-kpi?tab=data')
                : url('kelola-kpi?tab=' . urlencode($returnTab) . '&folder_id=' . ($returnFid > 0 ? $returnFid : $fid));
            Response::redirect($redirUrl, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-kpi?tab=' . urlencode($returnTab)), 'Gagal menyimpan folder KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function toggleFolder(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_manage_folder']) {
            Response::forbidden('Anda tidak memiliki izin mengubah status Folder KPI.');
            return;
        }
        CSRF::validate();
        $id = (int)($_POST['id'] ?? 0);
        $returnTab = trim((string)($_POST['return_tab'] ?? 'folder'));
        $returnFid = isset($_POST['return_folder_id']) ? (int)$_POST['return_folder_id'] : -1;

        $oldFolder = KpiModel::getFolderById($id);
        if (!$oldFolder) {
            Response::redirect(url('kelola-kpi?tab=' . urlencode($returnTab)), 'Folder KPI tidak ditemukan.', 'error');
        }
        $wasAccepting = KpiModel::isFolderAccepting($oldFolder);

        @set_time_limit(300);
        @ignore_user_abort(true);

        $next = KpiModel::toggleFolderStatus($id);
        if ($next !== null) {
            $newFolder = KpiModel::getFolderById($id);
            $redirUrl = ($returnTab === 'data' && $returnFid === 0)
                ? url('kelola-kpi?tab=data')
                : url('kelola-kpi?tab=' . urlencode($returnTab) . '&folder_id=' . ($returnFid > 0 ? $returnFid : $id));

            if ($next === 'aktif' && KpiModel::isFolderExpired($newFolder)) {
                $batasFmt = KpiModel::formatTanggalIndo((string)($newFolder['batas_tanggal'] ?? ''), true);
                Response::redirect(
                    $redirUrl,
                    "Status folder diubah ke AKTIF, namun batas tanggal ({$batasFmt} WITA) sudah terlewat. Perpanjang batas tanggal agar link dapat diisi dan mengirim WA otomatis.",
                    'warning'
                );
            }

            $msg = 'Status folder diubah menjadi ' . strtoupper($next) . '.';
            if (!$wasAccepting && KpiModel::isFolderAccepting($newFolder)) {
                $waRes = KpiModel::sendReopenAutoWa($id, (int)(Auth::id() ?? 1), Auth::name() ?: 'Admin');
                $msg .= self::formatReopenWaFlash($waRes);
            }
            Response::redirect($redirUrl, $msg, 'success');
        }
        Response::redirect(url('kelola-kpi?tab=' . urlencode($returnTab)), 'Folder KPI tidak ditemukan.', 'error');
    }

    public static function updateFolderDeadline(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_manage_folder']) {
            Response::forbidden('Anda tidak memiliki izin mengubah batas tanggal Folder KPI.');
            return;
        }
        CSRF::validate();

        $id = (int)($_POST['id'] ?? 0);
        $batasRaw = trim((string)($_POST['batas_tanggal'] ?? ''));
        $statusRaw = isset($_POST['status']) ? trim((string)$_POST['status']) : null;
        $autoWa = ($_POST['auto_wa_reopen'] ?? '1') !== '0';
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $returnFid = isset($_POST['return_folder_id']) ? (int)$_POST['return_folder_id'] : 0;

        $redirUrl = ($returnTab === 'data' && $returnFid <= 0)
            ? url('kelola-kpi?tab=data')
            : url('kelola-kpi?tab=' . urlencode($returnTab) . '&folder_id=' . ($returnFid > 0 ? $returnFid : $id));

        try {
            @set_time_limit(300);
            @ignore_user_abort(true);

            $res = KpiModel::updateFolderDeadline(
                $id,
                $batasRaw,
                $statusRaw,
                (int)(Auth::id() ?? 1),
                Auth::name() ?: 'Admin',
                $autoWa
            );
            $newFolder = $res['folder'];
            $batasInfo = !empty($newFolder['batas_tanggal'])
                ? (KpiModel::formatTanggalIndo((string)$newFolder['batas_tanggal'], true) . ' WITA')
                : 'Tanpa batas waktu';

            if (($newFolder['status'] ?? 'tutup') === 'aktif' && empty($res['is_accepting'])) {
                Response::redirect(
                    $redirUrl,
                    "Batas waktu diperbarui ke {$batasInfo}, tetapi waktu tersebut sudah terlewat sehingga link tetap terkunci.",
                    'warning'
                );
            }

            $msg = "Batas waktu folder {$newFolder['nama_folder']} diperbarui ({$batasInfo}).";
            if (!empty($res['reopened'])) {
                $msg .= self::formatReopenWaFlash($res['wa_result'] ?? null);
            }
            Response::redirect($redirUrl, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirUrl, 'Gagal memperbarui batas waktu folder KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteFolder(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_manage_folder']) {
            Response::forbidden('Anda tidak memiliki izin menghapus Folder KPI.');
            return;
        }
        CSRF::validate();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && KpiModel::deleteFolder($id)) {
            Response::redirect(url('kelola-kpi?tab=folder'), 'Folder KPI beserta seluruh data pengumpulannya berhasil dihapus.', 'success');
        }
        Response::redirect(url('kelola-kpi?tab=folder'), 'Folder KPI tidak ditemukan.', 'error');
    }

    public static function resetFolderSubmissions(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_manage_folder']) {
            Response::forbidden('Anda tidak memiliki izin mereset data pengumpulan Folder KPI.');
            return;
        }
        CSRF::validate();
        $id = (int)($_POST['id'] ?? 0);
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $returnFid = isset($_POST['return_folder_id']) ? (int)$_POST['return_folder_id'] : 0;
        $redirUrl = ($returnTab === 'data' && $returnFid <= 0)
            ? url('kelola-kpi?tab=data')
            : url('kelola-kpi?tab=' . urlencode($returnTab) . ($returnFid > 0 ? '&folder_id=' . $returnFid : ''));

        if ($id <= 0 || !KpiModel::getFolderById($id)) {
            Response::redirect($redirUrl, 'Folder KPI tidak ditemukan.', 'error');
        }
        $cnt = KpiModel::resetFolderSubmissions($id, (int)(Auth::id() ?? 1), Auth::name() ?: 'Admin');
        Response::redirect($redirUrl, "Berhasil mereset {$cnt} data pengumpulan KPI test pada folder ini.", 'success');
    }

    public static function resetSubmission(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_approve'] && !$access['can_manage_folder']) {
            Response::forbidden('Anda tidak memiliki izin mereset data pengumpulan KPI.');
            return;
        }
        CSRF::validate();

        $subId = (int)($_POST['submission_id'] ?? 0);
        $folderId = (int)($_POST['folder_id'] ?? 0);
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $unitQ = !empty($_POST['unit']) ? '&unit=' . urlencode((string)$_POST['unit']) : '';

        $res = KpiModel::resetSubmission($subId, (int)(Auth::id() ?? 1), Auth::name() ?: 'Admin');
        $targetFid = $folderId > 0 ? $folderId : (int)($res['folder_id'] ?? 0);
        $redirUrl = url('kelola-kpi?tab=' . urlencode($returnTab) . ($targetFid > 0 ? '&folder_id=' . $targetFid : '') . $unitQ);

        if ($res) {
            Response::redirect($redirUrl, 'Data pengumpulan KPI pegawai berhasil direset kembali ke Belum Kumpul.', 'success');
        }
        Response::redirect($redirUrl, 'Data pengumpulan KPI tidak ditemukan atau sudah dalam status Belum Kumpul.', 'error');
    }

    public static function submitKpi(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_submit']) {
            Response::forbidden('Anda tidak memiliki izin mengumpulkan file KPI.');
            return;
        }
        CSRF::validate();

        $folderId = (int)($_POST['folder_id'] ?? 0);
        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $redirect = url('kelola-kpi?tab=' . urlencode($returnTab) . ($folderId > 0 ? '&folder_id=' . $folderId : ''));

        $isPersonal = $access['is_personal'];
        $pegawaiId = $isPersonal
            ? (int)$access['personal_pid']
            : (int)($_POST['pegawai_id'] ?? $access['personal_pid']);

        if ($pegawaiId <= 0) {
            Response::redirect($redirect, 'Akun pegawai belum terhubung. Hubungi Admin SDM untuk menautkan akun pegawai Anda.', 'error');
        }

        try {
            $userId = (int)(Auth::id() ?? 1);
            $userName = Auth::name() ?: 'Pegawai';
            $isAdminDirect = !$isPersonal && ($access['can_approve'] || $access['can_manage_folder']);
            $sumber = $isPersonal ? 'personal' : 'web_admin';

            KpiModel::submitKpi(
                $folderId,
                $pegawaiId,
                $_POST,
                $_FILES['file_pdf'] ?? null,
                $userId,
                $userName,
                $sumber,
                $isAdminDirect
            );

            $msg = $isPersonal
                ? 'Data dan file KPI telah dikumpulkan dan menunggu verifikasi Admin.'
                : 'Data dan file KPI pegawai telah disimpan.';
            Response::redirect($redirect, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal mengirim KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function approveSubmission(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_approve']) {
            Response::forbidden('Anda tidak memiliki izin approve / menolak pengumpulan KPI.');
            return;
        }
        CSRF::validate();

        $folderId = (int)($_POST['folder_id'] ?? 0);
        $subId    = (int)($_POST['submission_id'] ?? 0);
        $keputusan = trim((string)($_POST['keputusan'] ?? ''));
        $alasan    = trim((string)($_POST['alasan_penolakan'] ?? ''));
        $nilaiRaw  = trim((string)($_POST['nilai_kpi'] ?? ''));
        $nilai     = ($nilaiRaw !== '') ? (float)str_replace(',', '.', $nilaiRaw) : null;
        $catatan   = isset($_POST['catatan_penilai']) ? trim((string)$_POST['catatan_penilai']) : null;

        $returnTab = trim((string)($_POST['return_tab'] ?? 'data'));
        $unitQ = !empty($_POST['unit']) ? '&unit=' . urlencode((string)$_POST['unit']) : '';
        $redirect = url('kelola-kpi?tab=' . urlencode($returnTab) . ($folderId > 0 ? '&folder_id=' . $folderId : '') . $unitQ);

        try {
            $res = KpiModel::processApproval(
                $subId,
                $keputusan,
                $alasan,
                $nilai,
                $catatan,
                (int)(Auth::id() ?? 1),
                Auth::name() ?: 'Admin'
            );
            $notifInfo = [];
            if (!empty($res['push_sent'])) $notifInfo[] = 'Push & Lonceng';
            if (!empty($res['wa_sent']))   $notifInfo[] = 'WhatsApp';
            $notifStr = !empty($notifInfo) ? (' Notifikasi terkirim via ' . implode(' + ', $notifInfo) . '.') : '';

            $label = ($res['status'] === 'disetujui')
                ? "KPI {$res['nama']} berhasil DISETUJUI.{$notifStr}"
                : "KPI {$res['nama']} telah DITOLAK beserta alasannya.{$notifStr}";
            Response::redirect($redirect, $label, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal memproses verifikasi KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function savePenilaian(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_nilai']) {
            Response::forbidden('Anda tidak memiliki izin menginput Data Penilaian KPI.');
            return;
        }
        CSRF::validate();

        $folderId = (int)($_POST['folder_id'] ?? 0);
        $unitQ = !empty($_POST['unit']) ? '&unit=' . urlencode((string)$_POST['unit']) : '';
        $redirect = url('kelola-kpi?tab=penilaian' . ($folderId > 0 ? '&folder_id=' . $folderId : '') . $unitQ);

        try {
            $items = $_POST['penilaian'] ?? [];
            if (!is_array($items) || empty($items)) {
                throw new InvalidArgumentException('Tidak ada data nilai KPI yang dikirim.');
            }
            $saved = KpiModel::savePenilaianBatch($folderId, $items, (int)(Auth::id() ?? 1), Auth::name() ?: 'Admin');
            Response::redirect($redirect, "Data Penilaian KPI berhasil disimpan untuk {$saved} pegawai.", 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan penilaian KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function savePenghargaan(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if ($access['is_personal'] || (!$access['can_approve'] && !$access['can_nilai'] && !$access['can_manage_folder'])) {
            Response::forbidden('Anda tidak memiliki izin menetapkan status terbaik / penghargaan KPI.');
            return;
        }
        CSRF::validate();

        $folderId   = (int)($_POST['folder_id'] ?? 0);
        $pegawaiId  = (int)($_POST['pegawai_id'] ?? 0);
        $unit       = trim((string)($_POST['unit'] ?? ''));
        $returnTab  = trim((string)($_POST['return_tab'] ?? 'data'));
        $clearAward = !empty($_POST['clear_award']);
        $penghargaan = $clearAward ? '' : trim((string)($_POST['penghargaan'] ?? ''));
        $keterangan  = $clearAward ? '' : trim((string)($_POST['keterangan_penghargaan'] ?? ''));

        $redirect = url('kelola-kpi?tab=' . urlencode($returnTab) . ($folderId > 0 ? '&folder_id=' . $folderId : '') . ($unit !== '' ? '&unit=' . urlencode($unit) : ''));

        try {
            $res = KpiModel::savePenghargaan(
                $folderId,
                $pegawaiId,
                $penghargaan,
                $keterangan,
                (int)(Auth::id() ?? 1),
                Auth::name() ?: 'Admin'
            );
            $msg = !empty($res['penghargaan'])
                ? ('Status terbaik "' . $res['penghargaan'] . '" berhasil disimpan & tercatat di Riwayat KPI.')
                : 'Status terbaik / penghargaan KPI berhasil dihapus.';
            Response::redirect($redirect, $msg, 'success');
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan status terbaik KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function cetakRiwayat(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            Response::forbidden('Anda tidak memiliki izin mencetak Riwayat KPI.');
            return;
        }

        $isPersonal  = $access['is_personal'];
        $personalPid = (int)$access['personal_pid'];
        $pegawaiId   = $isPersonal ? $personalPid : (int)($_GET['pegawai_id'] ?? 0);

        if ($pegawaiId > 0) {
            $singleHistory = KpiModel::getPegawaiKpiHistory($pegawaiId);
            if (empty($singleHistory['pegawai'])) {
                Response::redirect(url('kelola-kpi?tab=riwayat'), 'Data pegawai tidak ditemukan.', 'error');
                return;
            }
            $printMode = 'single';
            $printedAt = (new DateTimeImmutable('now', KpiModel::getWitaTimezone()))->format('d M Y H:i') . ' WITA';
            include MODULES_PATH . '/kelola-kpi/views/cetak_riwayat.php';
            return;
        }

        $jenjang  = $isPersonal ? '' : trim((string)($_GET['jenjang'] ?? ''));
        $unit     = $isPersonal ? '' : trim((string)($_GET['unit'] ?? ''));
        $tahun    = !empty($_GET['tahun']) ? (int)$_GET['tahun'] : 0;
        $predikat = trim((string)($_GET['predikat'] ?? ''));
        $terbaik  = !empty($_GET['terbaik']);
        $search   = trim((string)($_GET['search'] ?? ''));

        $riwayatData = KpiModel::getAllPegawaiRiwayatKpi(
            $jenjang ?: null,
            $unit ?: null,
            $tahun > 0 ? $tahun : null,
            $predikat ?: null,
            $terbaik,
            $search ?: null,
            null
        );
        $printMode = 'rekap';
        $printFilters = [
            'jenjang'  => $jenjang,
            'unit'     => $unit,
            'tahun'    => $tahun,
            'predikat' => $predikat,
            'terbaik'  => $terbaik,
            'search'   => $search,
        ];
        $printedAt = (new DateTimeImmutable('now', KpiModel::getWitaTimezone()))->format('d M Y H:i') . ' WITA';
        include MODULES_PATH . '/kelola-kpi/views/cetak_riwayat.php';
    }

    public static function broadcastLink(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_broadcast']) {
            Response::forbidden('Anda tidak memiliki izin broadcast link pengumpulan KPI.');
            return;
        }
        CSRF::validate();

        $folderId    = (int)($_POST['folder_id'] ?? 0);
        $broadcastScope = trim((string)($_POST['broadcast_scope'] ?? 'unit'));
        $unitFilter  = trim((string)($_POST['broadcast_unit'] ?? ''));
        $targetMode  = trim((string)($_POST['target_mode'] ?? 'belum_dan_ditolak'));
        $customPesan = trim((string)($_POST['pesan_broadcast'] ?? ''));
        $sendWa      = !empty($_POST['kirim_wa']);
        $sendPush    = !empty($_POST['kirim_push']);
        $returnTab   = trim((string)($_POST['return_tab'] ?? 'data'));
        $redirect    = url('kelola-kpi?tab=' . urlencode($returnTab) . ($folderId > 0 ? '&folder_id=' . $folderId : ''));

        $specificPegawaiIds = [];
        if ($broadcastScope === 'individual' || !empty($_POST['single_pegawai_id']) || !empty($_POST['pegawai_ids'])) {
            if (!empty($_POST['single_pegawai_id'])) {
                $specificPegawaiIds[] = (int)$_POST['single_pegawai_id'];
            }
            if (!empty($_POST['pegawai_ids']) && is_array($_POST['pegawai_ids'])) {
                foreach ($_POST['pegawai_ids'] as $pidRaw) {
                    if ((int)$pidRaw > 0) {
                        $specificPegawaiIds[] = (int)$pidRaw;
                    }
                }
            }
            $specificPegawaiIds = array_values(array_unique(array_filter($specificPegawaiIds)));
            if ($broadcastScope === 'individual' && empty($specificPegawaiIds)) {
                Response::redirect($redirect, 'Pilih minimal 1 pegawai untuk broadcast per masing-masing pegawai.', 'error');
            }
        }

        if (!$sendWa && !$sendPush) {
            Response::redirect($redirect, 'Pilih minimal satu kanal pengiriman (WhatsApp atau Push Notifikasi).', 'error');
        }

        // Hindari PHP timeout saat mengirim broadcast link pribadi sekaligus ke puluhan/ratusan pegawai
        @set_time_limit(300);
        @ignore_user_abort(true);

        try {
            $res = KpiModel::broadcastLinkPengumpulan(
                $folderId,
                $unitFilter !== '' ? $unitFilter : null,
                $targetMode,
                $customPesan,
                $sendWa,
                $sendPush,
                (int)(Auth::id() ?? 1),
                Auth::name() ?: 'Admin',
                $specificPegawaiIds
            );
            $parts = [];
            if ($sendWa) {
                $parts[] = "WA terkirim: {$res['wa_sent']}" . ($res['wa_skipped'] > 0 ? ", tanpa no WA: {$res['wa_skipped']}" : '') . ($res['wa_failed'] > 0 ? ", gagal: {$res['wa_failed']}" : '');
            }
            if ($sendPush) {
                $parts[] = "Push & Lonceng: {$res['push_users']} akun";
            }
            Response::redirect(
                $redirect,
                "Broadcast link pengumpulan KPI selesai untuk {$res['total_target']} target (" . implode(' | ', $parts) . ').',
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal broadcast link KPI: ' . $e->getMessage(), 'error');
        }
    }

    public static function apiHistory(int $pegawaiId): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!$access['can_view']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }
        if ($access['is_personal'] && $pegawaiId !== (int)$access['personal_pid']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akun personal hanya dapat melihat riwayat KPI pribadi.']);
            exit;
        }

        $hist = KpiModel::getPegawaiKpiHistory($pegawaiId);
        echo json_encode(['success' => true] + $hist, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function exportExcel(): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view'] || $access['is_personal']) {
            Response::forbidden('Anda tidak memiliki izin export data KPI.');
            return;
        }

        $folderId = (int)($_GET['folder_id'] ?? 0);
        $folder = KpiModel::getFolderById($folderId);
        if (!$folder) {
            Response::redirect(url('kelola-kpi?tab=data'), 'Pilih folder KPI terlebih dahulu.', 'error');
        }

        $unit = trim((string)($_GET['unit'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $rows = KpiModel::getFolderKpiRows($folderId, $unit ?: null, $status ?: null);

        $headers = [
            'No', 'Nama Pegawai', 'NIY', 'Unit Penugasan', 'Jabatan',
            'Nilai KPI', 'Predikat', 'Status Approval', 'File PDF', 'File Link',
            'Alasan Penolakan', 'Catatan Penilai', 'Waktu Kumpul', 'Diapprove Oleh',
        ];
        $exportRows = [];
        foreach ($rows as $idx => $r) {
            $exportRows[] = [
                $idx + 1,
                $r['nama'],
                $r['niy'],
                $r['unit_penugasan'],
                $r['jabatan_penugasan'],
                $r['nilai_kpi'] !== null ? (float)$r['nilai_kpi'] : '-',
                $r['predikat'] ?: '-',
                strtoupper($r['status']),
                !empty($r['file_pdf']) ? KpiModel::buildPublicUrl($r['file_pdf']) : '-',
                $r['file_link'] ?: '-',
                $r['alasan_penolakan'] ?: '-',
                $r['catatan_penilai'] ?: '-',
                $r['submitted_at'] ? KpiModel::formatTanggalIndo($r['submitted_at'], true) : '-',
                $r['approved_by_nama'] ?: '-',
            ];
        }

        $safeName = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string)$folder['nama_folder']);
        ExcelHelper::exportExcel('data_kpi_' . $safeName . '.xlsx', $headers, $exportRows, 'Data KPI');
    }

    /**
     * Helper streaming PDF inline / download dengan header aman agar bisa dibuka sebelum maupun sesudah approve
     */
    private static function streamPdfFile(string $fullPath, string $displayName, bool $forceDownload = false): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $safeName = preg_replace('/[^A-Za-z0-9._\-\s]/', '_', basename($displayName));
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            $safeName = 'dokumen_kpi.pdf';
        } elseif (!preg_match('/\.pdf$/i', $safeName)) {
            $safeName .= '.pdf';
        }

        $disposition = $forceDownload ? 'attachment' : 'inline';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('Content-Length: ' . (string)filesize($fullPath));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Cache-Control: private, max-age=300');
        readfile($fullPath);
        exit;
    }

    /**
     * Akses PDF KPI terautentikasi (termasuk saat pemeriksaan sebelum approve / menunggu / ditolak / disetujui)
     */
    public static function viewPdf(int $submissionId): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            http_response_code(403);
            echo 'Anda tidak memiliki izin melihat file KPI ini.';
            exit;
        }

        $sub = KpiModel::getSubmissionById($submissionId);
        if (!$sub) {
            http_response_code(404);
            echo 'Data pengumpulan KPI tidak ditemukan.';
            exit;
        }

        if ($access['is_personal'] && (int)$sub['pegawai_id'] !== (int)$access['personal_pid']) {
            http_response_code(403);
            echo 'Akun personal hanya dapat melihat file KPI pribadi.';
            exit;
        }

        $fullPath = KpiModel::resolveSubmissionPdfFullPath($sub);
        if (!$fullPath) {
            http_response_code(404);
            echo 'File PDF KPI tidak ditemukan atau tidak dapat dibaca di server.';
            exit;
        }

        self::streamPdfFile($fullPath, (string)($sub['file_pdf_nama'] ?: basename($fullPath)), !empty($_GET['download']));
    }

    /**
     * Akses PDF KPI via link form pribadi (/kpi-form/{token}/pdf)
     */
    public static function publicFormPdf(string $token): void
    {
        KpiModel::init();
        $resolved = KpiModel::resolvePersonalToken($token);
        if (!$resolved || empty($resolved['submission'])) {
            http_response_code(404);
            echo 'File PDF KPI tidak ditemukan.';
            exit;
        }

        $sub = $resolved['submission'];
        $fullPath = KpiModel::resolveSubmissionPdfFullPath($sub);
        if (!$fullPath) {
            http_response_code(404);
            echo 'File PDF KPI tidak ditemukan atau tidak dapat dibaca di server.';
            exit;
        }

        self::streamPdfFile($fullPath, (string)($sub['file_pdf_nama'] ?: basename($fullPath)), !empty($_GET['download']));
    }

    /**
     * Halaman Form Pribadi Pengumpulan KPI per Pegawai (tanpa perlu login — diakses via link unik /kpi-form/{token})
     */
    public static function publicForm(string $token): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }
        KpiModel::init();
        $resolved = KpiModel::resolvePersonalToken($token);
        if (!$resolved) {
            http_response_code(404);
            $formError = 'Tautan Form KPI Pribadi tidak ditemukan atau sudah tidak berlaku. Hubungi Admin SDM untuk meminta link pengumpulan yang baru.';
            $folder = null;
            $pegawai = null;
            $submission = null;
            $justSent = false;
            include MODULES_PATH . '/kelola-kpi/views/public_form.php';
            return;
        }

        $folder     = $resolved['folder'];
        $pegawai    = $resolved['pegawai'];
        $submission = $resolved['submission'];
        $formError  = null;
        $justSent   = !empty($_GET['sent']);
        $flashSuccess = $_SESSION['_kpi_pub_success'] ?? null;
        $flashError   = $_SESSION['_kpi_pub_error'] ?? null;
        unset($_SESSION['_kpi_pub_success'], $_SESSION['_kpi_pub_error']);

        include MODULES_PATH . '/kelola-kpi/views/public_form.php';
    }

    /**
     * Proses Submit Form Pribadi Pengumpulan KPI (/kpi-form/{token})
     */
    public static function publicFormSubmit(string $token): void
    {
        KpiModel::init();
        $resolved = KpiModel::resolvePersonalToken($token);
        $redirectUrl = url('kpi-form/' . rawurlencode($token));
        if (!$resolved) {
            http_response_code(404);
            echo 'Tautan Form KPI tidak valid.';
            return;
        }

        if (!CSRF::validate()) {
            $_SESSION['_kpi_pub_error'] = 'Sesi formulir kadaluarsa. Silakan ulangi pengiriman.';
            header('Location: ' . $redirectUrl);
            exit;
        }

        $folder  = $resolved['folder'];
        $pegawai = $resolved['pegawai'];
        $folderId  = (int)$folder['id'];
        $pegawaiId = (int)$pegawai['id'];

        // Cari user_id terhubung (jika ada) untuk keperluan log
        $actorUserId = 0;
        try {
            $uRow = Database::getInstance()->find("SELECT id FROM `users` WHERE pegawai_id = ? AND is_active = 1 LIMIT 1", [$pegawaiId]);
            if ($uRow && !empty($uRow['id'])) {
                $actorUserId = (int)$uRow['id'];
            }
        } catch (Throwable $e) {}

        try {
            KpiModel::submitKpi(
                $folderId,
                $pegawaiId,
                $_POST,
                $_FILES['file_pdf'] ?? null,
                $actorUserId,
                (string)$pegawai['nama_tampil'],
                'personal',
                false
            );
            $_SESSION['_kpi_pub_success'] = 'Data dan file KPI telah dikumpulkan dan berhasil dikirim ke Admin untuk diverifikasi.';
            header('Location: ' . $redirectUrl . '?sent=1');
            exit;
        } catch (Throwable $e) {
            $_SESSION['_kpi_pub_error'] = $e->getMessage();
            header('Location: ' . $redirectUrl);
            exit;
        }
    }

    /**
     * Baca payload JSON atau POST form secara seragam untuk endpoint AJAX spinner.
     */
    private static function readSpinnerPayload(): array
    {
        if (!empty($_POST)) {
            return $_POST;
        }
        $raw = @file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    /**
     * Validasi akses dan CSRF non-regeneratif untuk endpoint JSON Spinner Tampilan.
     */
    private static function guardSpinnerAjax(): array
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view'] || $access['is_personal']) {
            Response::json(['ok' => false, 'message' => 'Anda tidak memiliki izin mengakses Spinner Tampilan KPI.'], 403);
        }
        if (!CSRF::validate(false)) {
            Response::json(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman spinner.'], 403);
        }
        return $access;
    }

    /**
     * Halaman Standalone Fullscreen Spinner Tampilan & Presentasi Canva + Timer (/kelola-kpi/spinner/{id})
     */
    public static function spinnerPage($id): void
    {
        KpiModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view'] || $access['is_personal']) {
            Response::forbidden('Anda tidak memiliki izin mengakses Spinner Tampilan KPI.');
            return;
        }

        $folderId = (int)$id;
        $folder = KpiModel::getFolderById($folderId);
        if (!$folder) {
            Response::redirect(url('kelola-kpi?tab=data'), 'Folder KPI tidak ditemukan.', 'error');
            return;
        }

        $participants = KpiModel::getSpinnerParticipants($folderId);
        $unitsMap = [];
        foreach ($participants as $p) {
            $u = trim((string)($p['unit'] ?? ''));
            if ($u !== '' && $u !== '-') {
                $unitsMap[$u] = $u;
            }
        }
        $unitsList = array_values($unitsMap);
        sort($unitsList);

        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }

        include MODULES_PATH . '/kelola-kpi/views/spinner.php';
    }

    /**
     * AJAX: Catat peserta yang terpilih pada roda putar agar tidak terulang (kecuali di-reset).
     */
    public static function spinnerMarkPicked($id): void
    {
        self::guardSpinnerAjax();
        $folderId = (int)$id;
        $payload = self::readSpinnerPayload();
        $pegawaiId = (int)($payload['pegawai_id'] ?? 0);
        if ($folderId <= 0 || $pegawaiId <= 0) {
            Response::json(['ok' => false, 'message' => 'Folder atau pegawai tidak valid.'], 422);
        }

        $turn = KpiModel::markSpinnerPicked($folderId, $pegawaiId, (int)(Auth::id() ?? 1));
        Response::json(['ok' => true, 'turn' => $turn]);
    }

    /**
     * AJAX: Reset urutan penampil (semua peserta dalam folder atau 1 pegawai) untuk mode test / ulang.
     */
    public static function spinnerReset($id): void
    {
        self::guardSpinnerAjax();
        $folderId = (int)$id;
        if ($folderId <= 0) {
            Response::json(['ok' => false, 'message' => 'Folder tidak valid.'], 422);
        }

        $payload = self::readSpinnerPayload();
        $pegawaiId = (int)($payload['pegawai_id'] ?? 0);
        $deleted = KpiModel::resetSpinnerTurns($folderId, $pegawaiId > 0 ? $pegawaiId : null);
        Response::json(['ok' => true, 'deleted' => $deleted]);
    }

    /**
     * AJAX: Simpan durasi tampil (detik) saat presentasi Canva selesai.
     */
    public static function spinnerSaveDuration($id): void
    {
        self::guardSpinnerAjax();
        $folderId = (int)$id;
        $payload = self::readSpinnerPayload();
        $pegawaiId = (int)($payload['pegawai_id'] ?? 0);
        $durasiDetik = (int)($payload['durasi_detik'] ?? 0);
        if ($folderId <= 0 || $pegawaiId <= 0) {
            Response::json(['ok' => false, 'message' => 'Folder atau pegawai tidak valid.'], 422);
        }

        KpiModel::updateSpinnerDuration($folderId, $pegawaiId, $durasiDetik);
        Response::json(['ok' => true]);
    }

    /**
     * AJAX: Resolve short-link & cek izin iframe sebelum dimuat di stage presentasi.
     */
    public static function spinnerResolveLink($id): void
    {
        self::guardSpinnerAjax();
        $folderId = (int)$id;
        $payload = self::readSpinnerPayload();
        $pegawaiId = (int)($payload['pegawai_id'] ?? 0);
        if ($folderId <= 0 || $pegawaiId <= 0) {
            Response::json(['ok' => false, 'message' => 'Folder atau pegawai tidak valid.'], 422);
        }

        $row = KpiModel::db()->find(
            "SELECT file_link FROM `kpi_submissions` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1",
            [$folderId, $pegawaiId]
        );
        $rawLink = trim((string)($row['file_link'] ?? ''));
        if ($rawLink === '') {
            Response::json(['ok' => true, 'info' => null]);
        }

        $info = KpiModel::resolveEmbedInfo($rawLink);
        Response::json(['ok' => true, 'info' => $info]);
    }
}
