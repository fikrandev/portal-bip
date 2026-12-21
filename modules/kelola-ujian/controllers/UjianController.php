<?php
/**
 * UjianController - Controller Modul Kelola Ujian (Admin, Penilai Ujian Qur'an, & Portal Login Siswa)
 * Portal BIP - Yayasan Bina Insan Palu
 */

require_once MODULES_PATH . '/kelola-ujian/models/UjianModel.php';

class UjianController
{
    private static function resolveAccess(): array
    {
        $isSuper   = class_exists('Auth') && Auth::isSuperAdmin();
        $pegId     = UjianModel::resolveLoggedInPegawaiId();
        $assignedQ = $pegId > 0 ? UjianModel::getAssignedQuranExamsForPegawai($pegId) : [];

        return [
            'is_super'        => $isSuper,
            'pegawai_id'      => $pegId,
            'assigned_quran'  => $assignedQ,
            'is_penilai'      => !empty($assignedQ),
            'can_view'        => $isSuper || RBAC::hasAnyPermission(['ujian.view', 'ujian.create', 'ujian.update', 'ujian.delete', 'ujian.nilai', 'ujian.cetak']) || !empty($assignedQ),
            'can_create'      => $isSuper || RBAC::hasAnyPermission(['ujian.create', 'ujian.update']),
            'can_update'      => $isSuper || RBAC::hasPermission('ujian.update'),
            'can_delete'      => $isSuper || RBAC::hasPermission('ujian.delete'),
            'can_nilai'       => $isSuper || RBAC::hasAnyPermission(['ujian.nilai', 'ujian.update']) || !empty($assignedQ),
            'can_cetak'       => $isSuper || RBAC::hasAnyPermission(['ujian.cetak', 'ujian.view', 'ujian.nilai']),
        ];
    }

    /**
     * Halaman Utama Modul Kelola Ujian (Dashboard, Grup, Ujian, Penilaian Qur'an, Nilai)
     */
    public static function index(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            Response::forbidden('Anda tidak memiliki izin mengakses Modul Kelola Ujian.');
            return;
        }

        $isAdminFull = $access['is_super'] || RBAC::hasAnyPermission(['ujian.view', 'ujian.create', 'ujian.update']);
        $defaultTab  = (!$isAdminFull && $access['is_penilai']) ? 'penilai_quran' : 'dashboard';
        $tab = trim((string)($_GET['tab'] ?? $defaultTab));
        if (!in_array($tab, ['dashboard', 'grup', 'ujian', 'penilai_quran', 'nilai'], true)) {
            $tab = $defaultTab;
        }

        $filters = [
            'tab'        => $tab,
            'grup_id'    => (int)($_GET['grup_id'] ?? 0),
            'ujian_id'   => (int)($_GET['ujian_id'] ?? 0),
            'kategori'   => trim((string)($_GET['kategori'] ?? '')),
            'mode_ujian' => trim((string)($_GET['mode_ujian'] ?? '')),
            'kelas'      => trim((string)($_GET['kelas'] ?? '')),
            'q'          => trim((string)($_GET['q'] ?? '')),
        ];

        $dashboardStats = UjianModel::getDashboardStats();
        $grupList       = UjianModel::getGrupList(['kategori' => $filters['kategori'], 'q' => $tab === 'grup' ? $filters['q'] : '']);
        $allGrupOptions = UjianModel::getGrupList([]);
        $ujianList      = UjianModel::getUjianList([
            'grup_id'    => $filters['grup_id'],
            'kategori'   => $filters['kategori'],
            'mode_ujian' => $filters['mode_ujian'],
            'q'          => $tab === 'ujian' ? $filters['q'] : '',
        ]);
        $allUjianOptions = UjianModel::getUjianList([]);
        $quranUjianList  = $isAdminFull
            ? UjianModel::getUjianList(['mode_ujian' => 'quran'])
            : $access['assigned_quran'];
        $rekapNilaiList  = ($tab === 'nilai' || $tab === 'dashboard')
            ? UjianModel::getRekapNilaiList([
                'grup_id'  => $filters['grup_id'],
                'ujian_id' => $filters['ujian_id'],
                'kelas'    => $filters['kelas'],
                'q'        => $tab === 'nilai' ? $filters['q'] : '',
            ])
            : [];

        $unitOptions    = UjianModel::getUnitOptions();
        $activeTahun    = UjianModel::getActiveTahunAkademik();
        $tahunOptions   = $activeTahun ? [$activeTahun] : [];
        $kelasOptions   = UjianModel::getKelasList();
        $pegawaiOptions = UjianModel::getPegawaiOptions();

        $pageTitle = match ($tab) {
            'grup'          => 'Grup Ujian',
            'ujian'         => 'Daftar & Buat Ujian',
            'penilai_quran' => 'Penilaian Ujian Qur\'an',
            'nilai'         => 'Data & Rekap Nilai Ujian',
            default         => 'Dashboard Kelola Ujian',
        };
        $breadcrumbs = [
            ['label' => 'Akademik', 'url' => url('dashboard')],
            ['label' => 'Kelola Ujian', 'url' => url('kelola-ujian')],
            ['label' => $pageTitle],
        ];
        $customSidebar = MODULES_PATH . '/kelola-ujian/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/kelola-ujian/views/index.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /* =========================================================================
       CRUD GRUP UJIAN
       ========================================================================= */

    public static function storeGrup(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin mengelola Grup Ujian.');
            return;
        }
        CSRF::validate();
        $returnTab = trim((string)($_POST['return_tab'] ?? 'grup')) ?: 'grup';
        try {
            $isEdit = !empty($_POST['id']);
            UjianModel::saveGrup($_POST, Auth::id());
            Response::redirect(
                url('kelola-ujian?tab=' . urlencode($returnTab)),
                $isEdit ? 'Grup Ujian berhasil diperbarui.' : 'Grup Ujian baru berhasil dibuat! Sekarang Anda bisa membuat sesi ujian di dalam grup ini.',
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect(url('kelola-ujian?tab=' . urlencode($returnTab)), 'Gagal menyimpan Grup Ujian: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteGrup(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menghapus Grup Ujian.');
            return;
        }
        CSRF::validate();
        UjianModel::deleteGrup((int)($_POST['id'] ?? 0));
        Response::redirect(url('kelola-ujian?tab=grup'), 'Grup Ujian beserta seluruh sesi ujiannya berhasil dihapus.', 'success');
    }

    /* =========================================================================
       CRUD UJIAN, TOKEN, PESERTA, RESET PASSWORD & RESET LOGIN
       ========================================================================= */

    public static function storeUjian(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin membuat/mengubah Ujian.');
            return;
        }
        CSRF::validate();
        $grupId = (int)($_POST['grup_id'] ?? 0);
        $redirect = url('kelola-ujian?tab=ujian' . ($grupId > 0 ? '&grup_id=' . $grupId : ''));
        try {
            $isEdit = !empty($_POST['id']);
            UjianModel::saveUjian($_POST, Auth::id());
            Response::redirect(
                $redirect,
                $isEdit ? 'Data ujian berhasil diperbarui & peserta disinkronkan.' : 'Ujian baru berhasil dibuat! Token, link login siswa, dan peserta otomatis telah disiapkan.',
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal menyimpan ujian: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteUjian(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin menghapus Ujian.');
            return;
        }
        CSRF::validate();
        $grupId = (int)($_POST['grup_id'] ?? 0);
        UjianModel::deleteUjian((int)($_POST['id'] ?? 0));
        Response::redirect(url('kelola-ujian?tab=ujian' . ($grupId > 0 ? '&grup_id=' . $grupId : '')), 'Sesi ujian berhasil dihapus.', 'success');
    }

    public static function refreshToken(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            Response::forbidden('Tidak memiliki izin refresh token ujian.');
            return;
        }
        CSRF::validate();
        $id = (int)($_POST['ujian_id'] ?? 0);
        $returnTab = trim((string)($_POST['return_tab'] ?? 'ujian')) ?: 'ujian';
        $newTok = UjianModel::refreshToken($id);
        Response::redirect(url('kelola-ujian?tab=' . urlencode($returnTab)), "Token ujian berhasil diperbarui menjadi: {$newTok}", 'success');
    }

    /**
     * AJAX: Ambil daftar peserta & akun login untuk modal Kelola Peserta / Reset Password
     */
    public static function apiPeserta(string $id): void
    {
        header('Content-Type: application/json; charset=utf-8');
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_view']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }
        $ujianId = (int)$id;
        $ujian = UjianModel::getUjianById($ujianId);
        if (!$ujian) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ujian tidak ditemukan.']);
            exit;
        }
        $peserta = UjianModel::getPesertaList($ujianId, trim((string)($_GET['q'] ?? '')));
        echo json_encode([
            'success' => true,
            'ujian'   => $ujian,
            'peserta' => $peserta,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function syncPeserta(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            Response::forbidden('Akses ditolak.');
            return;
        }
        CSRF::validate();
        $ujianId = (int)($_POST['ujian_id'] ?? 0);
        $ujian = UjianModel::getUjianById($ujianId);
        if (!$ujian) {
            Response::redirect(url('kelola-ujian?tab=ujian'), 'Ujian tidak ditemukan.', 'error');
            return;
        }
        $added = UjianModel::syncPesertaFromKelas($ujianId, $ujian['target_kelas'] ?? []);
        Response::redirect(url('kelola-ujian?tab=ujian'), "Sinkronisasi peserta selesai ({$added} siswa baru ditambahkan).", 'success');
    }

    public static function resetPassword(): void
    {
        UjianModel::init();
        header('Content-Type: application/json; charset=utf-8');
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Tidak memiliki izin reset password.']);
            exit;
        }
        if (!CSRF::validateToken($_POST[CSRF_TOKEN_NAME] ?? ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
            exit;
        }
        $pesertaId = (int)($_POST['peserta_id'] ?? 0);
        $custom    = trim((string)($_POST['custom_password'] ?? ''));
        $newPass   = UjianModel::resetPasswordPeserta($pesertaId, $custom !== '' ? $custom : null);
        echo json_encode([
            'success'      => true,
            'new_password' => $newPass,
            'message'      => "Password peserta berhasil direset menjadi: {$newPass}",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function resetPasswordMassal(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            Response::forbidden('Tidak memiliki izin reset password.');
            return;
        }
        CSRF::validate();
        $ujianId = (int)($_POST['ujian_id'] ?? 0);
        $cnt = UjianModel::resetPasswordMassal($ujianId);
        Response::redirect(url('kelola-ujian?tab=ujian'), "Password untuk {$cnt} peserta berhasil direset ulang.", 'success');
    }

    public static function resetLogin(): void
    {
        UjianModel::init();
        header('Content-Type: application/json; charset=utf-8');
        $access = self::resolveAccess();
        if (!$access['can_update'] && !$access['can_create']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Tidak memiliki izin reset login.']);
            exit;
        }
        if (!CSRF::validateToken($_POST[CSRF_TOKEN_NAME] ?? ($_POST['csrf_token'] ?? ''))) {
            http_response_code(419);
            echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
            exit;
        }
        $pesertaId   = (int)($_POST['peserta_id'] ?? 0);
        $resetStatus = !empty($_POST['reset_status']);
        UjianModel::resetLoginPeserta($pesertaId, $resetStatus);
        echo json_encode([
            'success' => true,
            'message' => $resetStatus
                ? 'Login & status ujian peserta direset ke Belum Mulai.'
                : 'Kunci sesi login peserta berhasil dibuka — siswa dapat login kembali.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Cetak Kartu Login Peserta Ujian (A4/F4 siap print)
     */
    public static function kartuPeserta(string $id): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_cetak'] && !$access['can_view']) {
            Response::forbidden('Anda tidak memiliki izin mencetak kartu peserta.');
            return;
        }
        $ujian = UjianModel::getUjianById((int)$id);
        if (!$ujian) {
            Response::redirect(url('kelola-ujian?tab=ujian'), 'Ujian tidak ditemukan.', 'error');
            return;
        }
        $pesertaList = UjianModel::getPesertaList((int)$id);
        include MODULES_PATH . '/kelola-ujian/views/kartu_peserta.php';
        exit;
    }

    /* =========================================================================
       BANK SOAL CBT (HALAMAN KELOLA SOAL)
       ========================================================================= */

    public static function soalPage(string $id): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Anda tidak memiliki izin mengelola Bank Soal.');
            return;
        }
        $ujian = UjianModel::getUjianById((int)$id);
        if (!$ujian) {
            Response::redirect(url('kelola-ujian?tab=ujian'), 'Ujian tidak ditemukan.', 'error');
            return;
        }
        $soalList = UjianModel::getSoalList((int)$id);
        $tab = 'ujian';
        $dashboardStats = UjianModel::getDashboardStats();
        $pageTitle = 'Bank Soal — ' . $ujian['judul'];
        $breadcrumbs = [
            ['label' => 'Kelola Ujian', 'url' => url('kelola-ujian?tab=ujian')],
            ['label' => 'Bank Soal'],
        ];
        $customSidebar = MODULES_PATH . '/kelola-ujian/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/kelola-ujian/views/soal.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storeSoal(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_create'] && !$access['can_update']) {
            Response::forbidden('Akses ditolak.');
            return;
        }
        CSRF::validate();
        $ujianId = (int)($_POST['ujian_id'] ?? 0);
        try {
            UjianModel::saveSoal($ujianId, $_POST);
            Response::redirect(url('kelola-ujian/soal/' . $ujianId), 'Soal ujian berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-ujian/soal/' . $ujianId), 'Gagal menyimpan soal: ' . $e->getMessage(), 'error');
        }
    }

    public static function deleteSoal(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_delete'] && !$access['can_update']) {
            Response::forbidden('Akses ditolak.');
            return;
        }
        CSRF::validate();
        $ujianId = (int)($_POST['ujian_id'] ?? 0);
        $soalId  = (int)($_POST['soal_id'] ?? 0);
        UjianModel::deleteSoal($ujianId, $soalId);
        Response::redirect(url('kelola-ujian/soal/' . $ujianId), 'Soal berhasil dihapus.', 'success');
    }

    /* =========================================================================
       PENILAIAN KHUSUS UJIAN QUR'AN (AKSES ADMIN & PENILAI YANG DITUNJUK)
       ========================================================================= */

    public static function nilaiQuranPage(string $id): void
    {
        UjianModel::init();
        $ujianId = (int)$id;
        $ujian = UjianModel::getUjianById($ujianId);
        if (!$ujian) {
            Response::redirect(url('dashboard'), 'Data ujian Qur\'an tidak ditemukan.', 'error');
            return;
        }

        $access = self::resolveAccess();
        $isAssigned = UjianModel::isPegawaiAssignedPenilai($ujianId, $access['pegawai_id']);
        $canGrade = $access['is_super'] || RBAC::hasAnyPermission(['ujian.nilai', 'ujian.update']) || $isAssigned;
        if (!$canGrade) {
            Response::forbidden('Anda tidak terdaftar sebagai Penilai untuk Ujian Qur\'an ini.');
            return;
        }

        $search = trim((string)($_GET['q'] ?? ''));
        $filterKelas = trim((string)($_GET['kelas'] ?? ''));
        $pesertaList = UjianModel::getPesertaList($ujianId, $search);
        if ($filterKelas !== '') {
            $pesertaList = array_values(array_filter($pesertaList, static fn($p) => trim((string)$p['kelas']) === $filterKelas));
        }

        $tab = 'penilai_quran';
        $dashboardStats = UjianModel::getDashboardStats();
        $pageTitle = 'Penilaian Ujian Qur\'an — ' . $ujian['judul'];
        $breadcrumbs = [
            ['label' => 'Kelola Ujian', 'url' => url('kelola-ujian?tab=penilai_quran')],
            ['label' => 'Menilai Ujian Qur\'an'],
        ];
        $customSidebar = (class_exists('Auth') && Auth::isPersonalScope())
            ? null
            : (MODULES_PATH . '/kelola-ujian/views/sidebar.php');

        ob_start();
        include MODULES_PATH . '/kelola-ujian/views/nilai_quran.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function saveNilaiQuran(): void
    {
        UjianModel::init();
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (!empty($_POST['ajax']));
        $ujianId = (int)($_POST['ujian_id'] ?? 0);

        $access = self::resolveAccess();
        $isAssigned = UjianModel::isPegawaiAssignedPenilai($ujianId, $access['pegawai_id']);
        $canGrade = $access['is_super'] || RBAC::hasAnyPermission(['ujian.nilai', 'ujian.update']) || $isAssigned;

        if (!$canGrade) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Anda tidak terdaftar sebagai penilai ujian ini.']);
                exit;
            }
            Response::forbidden('Anda tidak terdaftar sebagai penilai ujian ini.');
            return;
        }

        if (!CSRF::validateToken($_POST[CSRF_TOKEN_NAME] ?? ($_POST['csrf_token'] ?? ''))) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(419);
                echo json_encode(['success' => false, 'message' => 'Token keamanan tidak valid.']);
                exit;
            }
            Response::redirect(url('kelola-ujian/nilai-quran/' . $ujianId), 'Token keamanan tidak valid.', 'error');
            return;
        }

        try {
            $penilaiNama = Auth::name() ?: 'Penilai Qur\'an';
            $res = UjianModel::saveNilaiQuran($ujianId, $_POST, $access['pegawai_id'], $penilaiNama);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => true, 'data' => $res, 'message' => 'Nilai Qur\'an siswa berhasil disimpan!'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            Response::redirect(url('kelola-ujian/nilai-quran/' . $ujianId), 'Nilai Ujian Qur\'an berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            Response::redirect(url('kelola-ujian/nilai-quran/' . $ujianId), 'Gagal menyimpan nilai: ' . $e->getMessage(), 'error');
        }
    }

    public static function saveNilaiManual(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_nilai']) {
            Response::forbidden('Tidak memiliki izin menginput nilai ujian.');
            return;
        }
        CSRF::validate();
        $ujianId = (int)($_POST['ujian_id'] ?? 0);
        $siswaId = (int)($_POST['siswa_id'] ?? 0);
        $nilai   = (float)($_POST['nilai_akhir'] ?? 0);
        $catatan = trim((string)($_POST['catatan'] ?? ''));
        try {
            UjianModel::saveNilaiManual($ujianId, $siswaId, $nilai, $catatan, $access['pegawai_id'], Auth::name() ?: 'Admin');
            Response::redirect(url('kelola-ujian?tab=nilai&ujian_id=' . $ujianId), 'Nilai siswa berhasil disimpan.', 'success');
        } catch (Throwable $e) {
            Response::redirect(url('kelola-ujian?tab=nilai&ujian_id=' . $ujianId), 'Gagal menyimpan nilai: ' . $e->getMessage(), 'error');
        }
    }

    public static function exportNilaiExcel(): void
    {
        UjianModel::init();
        $access = self::resolveAccess();
        if (!$access['can_cetak'] && !$access['can_nilai']) {
            Response::forbidden('Tidak memiliki izin export nilai ujian.');
            return;
        }
        $rows = UjianModel::getRekapNilaiList([
            'grup_id'  => (int)($_GET['grup_id'] ?? 0),
            'ujian_id' => (int)($_GET['ujian_id'] ?? 0),
            'kelas'    => trim((string)($_GET['kelas'] ?? '')),
            'q'        => trim((string)($_GET['q'] ?? '')),
        ]);

        $headers = [
            'No', 'Grup Ujian', 'Kategori', 'Judul Ujian', 'NIS', 'Nama Siswa', 'Kelas',
            'Status Pengerjaan', 'Kelancaran (Qur\'an)', 'Tajwid (Qur\'an)', 'Fashahah (Qur\'an)',
            'Nilai Akhir', 'Predikat', 'Status Kelulusan', 'Penilai', 'Catatan'
        ];
        $out = [];
        foreach ($rows as $i => $r) {
            $out[] = [
                $i + 1,
                $r['nama_grup'] ?? '-',
                $r['grup_kategori'] ?? '-',
                $r['judul_ujian'] ?? '-',
                $r['nis'] ?: ($r['username'] ?? '-'),
                $r['nama_siswa'] ?? '-',
                $r['kelas'] ?? '-',
                $r['status_ujian'] ?? 'Belum Mulai',
                $r['quran_kelancaran'] !== null ? (float)$r['quran_kelancaran'] : '-',
                $r['quran_tajwid'] !== null ? (float)$r['quran_tajwid'] : '-',
                $r['quran_fashahah'] !== null ? (float)$r['quran_fashahah'] : '-',
                $r['nilai_akhir'] !== null ? (float)$r['nilai_akhir'] : '-',
                $r['predikat'] ?? '-',
                $r['status_kelulusan'] ?? 'Belum Dinilai',
                $r['penilai_nama'] ?? '-',
                $r['catatan'] ?? '-',
            ];
        }
        ExcelHelper::exportExcel('Rekap_Nilai_Ujian_' . date('Ymd_His') . '.xlsx', $headers, $out, 'Rekap Nilai Ujian');
    }

    /* =========================================================================
       PORTAL LOGIN & PENGERJAAN UJIAN SISWA (/ujian & /ujian/{kode})
       ========================================================================= */

    public static function portalIndex(): void
    {
        UjianModel::init();
        $activeExams = UjianModel::getUjianList(['status' => 'Aktif']);
        $ujian = null;
        $peserta = null;
        $soalList = [];
        $jawabanMap = [];
        $finishResult = null;
        $flashError = $_SESSION['_ujian_siswa_err'] ?? null;
        $flashInfo  = $_SESSION['_ujian_siswa_info'] ?? null;
        unset($_SESSION['_ujian_siswa_err'], $_SESSION['_ujian_siswa_info']);

        include MODULES_PATH . '/kelola-ujian/views/portal_siswa.php';
        exit;
    }

    public static function portalUjian(string $kode): void
    {
        UjianModel::init();
        $ujian = UjianModel::getUjianByKode($kode);
        $activeExams = [];
        $peserta = null;
        $soalList = [];
        $jawabanMap = [];
        $finishResult = $_SESSION['_ujian_finish_' . strtoupper($kode)] ?? null;
        unset($_SESSION['_ujian_finish_' . strtoupper($kode)]);

        $flashError = $_SESSION['_ujian_siswa_err'] ?? null;
        $flashInfo  = $_SESSION['_ujian_siswa_info'] ?? null;
        unset($_SESSION['_ujian_siswa_err'], $_SESSION['_ujian_siswa_info']);

        if ($ujian) {
            $sessKey = 'ujian_siswa_sess_' . (int)$ujian['id'];
            $sess = $_SESSION[$sessKey] ?? null;
            if ($sess && !empty($sess['peserta_id']) && !empty($sess['session_token'])) {
                $pRow = UjianModel::db()->find("
                    SELECT up.*, s.nama AS nama_siswa, s.nis, s.kelas
                    FROM `ujian_peserta` up
                    INNER JOIN `siswa` s ON s.id = up.siswa_id
                    WHERE up.id = ? AND up.ujian_id = ? LIMIT 1
                ", [(int)$sess['peserta_id'], (int)$ujian['id']]);
                if ($pRow && $pRow['status_ujian'] === 'Sedang Mengerjakan' && hash_equals((string)$pRow['session_token'], (string)$sess['session_token'])) {
                    $peserta = $pRow;
                    if ($ujian['mode_ujian'] === 'cbt') {
                        $soalList = UjianModel::getSoalList((int)$ujian['id']);
                        $jRows = UjianModel::db()->findAll(
                            "SELECT soal_id, jawaban FROM `ujian_jawaban` WHERE `peserta_id` = ? AND `ujian_id` = ?",
                            [(int)$peserta['id'], (int)$ujian['id']]
                        );
                        foreach ($jRows as $jr) {
                            $jawabanMap[(int)$jr['soal_id']] = (string)($jr['jawaban'] ?? '');
                        }
                    }
                } else {
                    unset($_SESSION[$sessKey]);
                }
            }
        }

        include MODULES_PATH . '/kelola-ujian/views/portal_siswa.php';
        exit;
    }

    public static function portalLogin(string $kode): void
    {
        UjianModel::init();
        $targetKode = trim($kode) !== '' ? trim($kode) : trim((string)($_POST['kode_ujian'] ?? ''));
        $redirect = $targetKode !== '' ? url('ujian/' . rawurlencode($targetKode)) : url('ujian');

        if (!CSRF::validateToken($_POST[CSRF_TOKEN_NAME] ?? ($_POST['csrf_token'] ?? ''))) {
            $_SESSION['_ujian_siswa_err'] = 'Sesi halaman kadaluarsa. Silakan muat ulang halaman dan coba lagi.';
            header('Location: ' . $redirect);
            exit;
        }

        try {
            $res = UjianModel::authenticateSiswa(
                $targetKode,
                trim((string)($_POST['username'] ?? '')),
                (string)($_POST['password'] ?? ''),
                trim((string)($_POST['token_ujian'] ?? ''))
            );
            $u = $res['ujian'];
            $p = $res['peserta'];
            $_SESSION['ujian_siswa_sess_' . (int)$u['id']] = [
                'peserta_id'    => (int)$p['id'],
                'session_token' => (string)$p['session_token'],
            ];
            header('Location: ' . url('ujian/' . rawurlencode((string)$u['kode_ujian'])));
            exit;
        } catch (Throwable $e) {
            $_SESSION['_ujian_siswa_err'] = $e->getMessage();
            header('Location: ' . $redirect);
            exit;
        }
    }

    public static function portalSaveJawaban(string $kode): void
    {
        header('Content-Type: application/json; charset=utf-8');
        UjianModel::init();
        $ujian = UjianModel::getUjianByKode($kode);
        if (!$ujian) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ujian tidak ditemukan.']);
            exit;
        }
        $sess = $_SESSION['ujian_siswa_sess_' . (int)$ujian['id']] ?? null;
        if (!$sess || empty($sess['peserta_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesi login ujian berakhir.']);
            exit;
        }
        $soalId  = (int)($_POST['soal_id'] ?? 0);
        $jawaban = (string)($_POST['jawaban'] ?? '');
        UjianModel::saveJawabanSiswa((int)$ujian['id'], (int)$sess['peserta_id'], $soalId, $jawaban);
        echo json_encode(['success' => true]);
        exit;
    }

    public static function portalSubmit(string $kode): void
    {
        UjianModel::init();
        $ujian = UjianModel::getUjianByKode($kode);
        if (!$ujian) {
            header('Location: ' . url('ujian'));
            exit;
        }
        $sessKey = 'ujian_siswa_sess_' . (int)$ujian['id'];
        $sess = $_SESSION[$sessKey] ?? null;
        if ($sess && !empty($sess['peserta_id'])) {
            try {
                $res = UjianModel::finishUjianSiswa((int)$ujian['id'], (int)$sess['peserta_id']);
                $_SESSION['_ujian_finish_' . strtoupper($kode)] = $res;
            } catch (Throwable $e) {
                $_SESSION['_ujian_siswa_err'] = $e->getMessage();
            }
            unset($_SESSION[$sessKey]);
        }
        header('Location: ' . url('ujian/' . rawurlencode($kode)));
        exit;
    }

    public static function portalLogout(string $kode): void
    {
        UjianModel::init();
        $ujian = UjianModel::getUjianByKode($kode);
        if ($ujian) {
            unset($_SESSION['ujian_siswa_sess_' . (int)$ujian['id']]);
        }
        $_SESSION['_ujian_siswa_info'] = 'Anda telah keluar dari sesi ujian.';
        header('Location: ' . url('ujian/' . rawurlencode($kode)));
        exit;
    }
}
