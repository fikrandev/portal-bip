<?php
/**
 * PusatNotifikasiController
 * Mengelola modul Pusat Notifikasi (Pengaturan) + API Feed/Read/Click/Push Subscribe untuk Web & Mobile.
 */
require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';

class PusatNotifikasiController
{
    public static function index(): void
    {
        PusatNotifikasiModel::ensureSchema();

        $filters = [
            'search'   => trim((string)($_GET['search'] ?? '')),
            'tipe'     => trim((string)($_GET['tipe'] ?? '')),
            'platform' => trim((string)($_GET['platform'] ?? '')),
            'status'   => trim((string)($_GET['status'] ?? '')),
            'unit'     => trim((string)($_GET['unit'] ?? '')),
        ];

        $items = PusatNotifikasiModel::getList($filters);
        $stats = PusatNotifikasiModel::getStats();
        $roles = PusatNotifikasiModel::getRolesList(false);
        $manageRoles = PusatNotifikasiModel::getRolesList(true);
        $unitScope = PusatNotifikasiModel::getUserAllowedUnitsForManage();
        $selectableUsers = PusatNotifikasiModel::getSelectableRecipients(true);
        $allRecipientsForMap = !empty($unitScope['can_all'])
            ? $selectableUsers
            : PusatNotifikasiModel::getSelectableRecipients(false);
        $userNameMap = [];
        foreach ($allRecipientsForMap as $rec) {
            $userNameMap[(int)$rec['user_id']] = (string)$rec['nama'];
        }

        $canCreate = RBAC::hasPermission('notifikasi.create');
        $canUpdate = RBAC::hasPermission('notifikasi.update');
        $canSend   = RBAC::hasPermission('notifikasi.send');
        $canDelete = RBAC::hasPermission('notifikasi.delete');

        $fcmStatus = ['configured' => false, 'project_id' => '', 'active_tokens' => 0];
        if (Auth::isSuperAdmin()) {
            try {
                require_once BASE_PATH . '/core/FcmNativeService.php';
                FcmNativeService::ensureTablesExist();
                $sa = FcmNativeService::getServiceAccountConfig();
                $cntRow = Database::getInstance()->find("SELECT COUNT(*) AS c FROM `native_push_tokens` WHERE is_active = 1");
                $fcmStatus = [
                    'configured'    => ($sa !== null),
                    'project_id'    => (string)($sa['project_id'] ?? ''),
                    'active_tokens' => (int)($cntRow['c'] ?? 0),
                ];
            } catch (Throwable $e) {}
        }

        $pageTitle = 'Pusat Notifikasi';
        $breadcrumbs = [
            ['label' => 'Pengaturan'],
            ['label' => 'Pusat Notifikasi'],
        ];
        $customSidebar = MODULES_PATH . '/pengaturan-sistem/views/sidebar.php';

        ob_start();
        include MODULES_PATH . '/pusat-notifikasi/views/index.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Validasi & sanitasi input form buat/edit notifikasi sesuai hak akses unit RBAC
     */
    private static function extractValidatedPayload(array $post, array $unitScope): array
    {
        $judul = trim((string)($post['judul'] ?? ''));
        $pesan = trim((string)($post['pesan'] ?? ''));
        if ($judul === '' || $pesan === '') {
            return ['error' => 'Judul dan isi pesan notifikasi wajib diisi.'];
        }
        if (mb_strlen($judul) > 180) {
            $judul = mb_substr($judul, 0, 180);
        }

        $tipe = ($post['tipe'] ?? 'push') === 'popup' ? 'popup' : 'push';
        $rawPrioritas = trim((string)($post['prioritas'] ?? 'info'));
        $prioritas = in_array($rawPrioritas, ['info', 'success', 'warning', 'urgent'], true)
            ? $rawPrioritas
            : 'info';
        $rawPlatform = trim((string)($post['target_platform'] ?? 'both'));
        $platform = in_array($rawPlatform, ['both', 'web', 'mobile'], true)
            ? $rawPlatform
            : 'both';

        $allowedJenis = ['all', 'users', 'guru', 'support_system', 'otorisasi_admin', 'otorisasi_personal', 'role'];
        $rawJenisAkun = trim((string)($post['target_jenis_akun'] ?? 'all'));
        $roleIdsStr = null;
        $selectedUserUnits = [];

        if (preg_match('/^role:(\d+)$/', $rawJenisAkun, $m)) {
            $singleRoleId = (int)$m[1];
            $allRoles = PusatNotifikasiModel::getRolesList(false);
            $matchedRole = null;
            foreach ($allRoles as $ar) {
                if ((int)$ar['id'] === $singleRoleId) {
                    $matchedRole = $ar;
                    break;
                }
            }
            if (!$matchedRole) {
                return ['error' => 'Peran (role) yang dipilih tidak ditemukan di database.'];
            }
            if (empty($unitScope['can_all'])) {
                $rUnits = PusatNotifikasiModel::parseUnitsList($matchedRole['allowed_jenjang'] ?? '');
                if (!empty($rUnits) && empty(array_intersect($rUnits, $unitScope['units'] ?? []))) {
                    return ['error' => 'Anda tidak memiliki hak akses unit untuk memilih peran ' . $matchedRole['name'] . '.'];
                }
            }
            $jenisAkun = 'role';
            $roleIdsStr = (string)$singleRoleId;
        } else {
            $jenisAkun = in_array($rawJenisAkun, $allowedJenis, true) ? $rawJenisAkun : 'all';
            if ($jenisAkun === 'role') {
                $rawRoles = isset($post['target_role_ids']) && is_array($post['target_role_ids'])
                    ? $post['target_role_ids']
                    : [];
                $cleanRoles = array_values(array_unique(array_filter(array_map('intval', $rawRoles), fn($v) => $v > 0)));
                if (empty($cleanRoles)) {
                    return ['error' => 'Pilih minimal satu peran (role) tujuan untuk notifikasi.'];
                }
                $roleIdsStr = implode(',', $cleanRoles);
            } elseif ($jenisAkun === 'users') {
                $rawUsers = isset($post['target_user_ids']) && is_array($post['target_user_ids'])
                    ? $post['target_user_ids']
                    : [];
                $cleanUsers = array_values(array_unique(array_filter(array_map('intval', $rawUsers), fn($v) => $v > 0)));
                if (empty($cleanUsers)) {
                    return ['error' => 'Pilih minimal satu penerima (orang) tujuan untuk notifikasi.'];
                }
                $allowedRecipients = PusatNotifikasiModel::getSelectableRecipients(true);
                $allowedById = [];
                foreach ($allowedRecipients as $rec) {
                    $allowedById[(int)$rec['user_id']] = $rec;
                }
                $validUsers = [];
                foreach ($cleanUsers as $uid) {
                    if (isset($allowedById[$uid])) {
                        $validUsers[] = $uid;
                        foreach (($allowedById[$uid]['units'] ?? []) as $su) {
                            if ($su !== '' && $su !== 'ALL' && !in_array($su, $selectedUserUnits, true)) {
                                $selectedUserUnits[] = $su;
                            }
                        }
                    }
                }
                if (empty($validUsers)) {
                    return ['error' => 'Penerima yang dipilih tidak valid atau berada di luar cakupan unit RBAC Anda.'];
                }
                $roleIdsStr = implode(',', $validUsers);
            }
        }

        // Validasi link opsional agar aman (hanya http/https atau path internal diawali /)
        $linkUrl = trim((string)($post['link_url'] ?? ''));
        if ($linkUrl !== '') {
            if (!preg_match('#^https?://#i', $linkUrl) && strpos($linkUrl, '/') !== 0) {
                if (strpos($linkUrl, 'javascript:') !== false || strpos($linkUrl, 'data:') !== false) {
                    return ['error' => 'Format tautan (URL) tidak diizinkan.'];
                }
                $linkUrl = '/' . ltrim($linkUrl, '/');
            }
            if (mb_strlen($linkUrl) > 500) {
                return ['error' => 'Panjang URL tautan maksimal 500 karakter.'];
            }
        } else {
            $linkUrl = null;
        }

        $linkLabel = trim((string)($post['link_label'] ?? ''));
        $linkLabel = $linkLabel !== '' ? mb_substr($linkLabel, 0, 80) : 'Buka Tautan';

        // Enforce RBAC Unit Scope
        $selectedAll = !empty($post['target_unit_all']);
        $rawUnits = isset($post['target_units']) && is_array($post['target_units']) ? $post['target_units'] : [];
        $cleanUnits = [];
        foreach ($rawUnits as $u) {
            $norm = PusatNotifikasiModel::normalizeUnit((string)$u);
            if ($norm !== '' && $norm !== 'ALL' && !in_array($norm, $cleanUnits, true)) {
                $cleanUnits[] = $norm;
            }
        }

        if ($jenisAkun === 'users') {
            if (!empty($unitScope['can_all'])) {
                $targetUnitsStr = !empty($selectedUserUnits)
                    ? implode(',', $selectedUserUnits)
                    : (($selectedAll || empty($cleanUnits)) ? 'ALL' : implode(',', $cleanUnits));
            } else {
                $allowedUnits = $unitScope['units'] ?? [];
                $permittedUnits = array_values(array_intersect($selectedUserUnits, $allowedUnits));
                if (empty($permittedUnits)) {
                    $permittedUnits = $allowedUnits;
                }
                $targetUnitsStr = implode(',', $permittedUnits);
            }
        } elseif (!empty($unitScope['can_all'])) {
            $targetUnitsStr = ($selectedAll || empty($cleanUnits)) ? 'ALL' : implode(',', $cleanUnits);
        } else {
            $allowedUnits = $unitScope['units'] ?? [];
            $permittedUnits = array_values(array_intersect($cleanUnits, $allowedUnits));
            if ($selectedAll) {
                $permittedUnits = $allowedUnits;
            }
            if (empty($permittedUnits)) {
                return ['error' => 'Akun Anda dibatasi per-unit. Pilih minimal satu unit yang Anda kelola (' . implode(', ', $allowedUnits) . ').'];
            }
            $targetUnitsStr = implode(',', $permittedUnits);
        }

        $intervalMenit = (int)($post['popup_interval_menit'] ?? 5);
        $intervalMenit = max(1, min(1440, $intervalMenit));
        $pakaiSuara = !empty($post['pakai_suara']) ? 1 : 0;

        $berakhirAt = trim((string)($post['berakhir_at'] ?? ''));
        $berakhirDb = null;
        if ($berakhirAt !== '') {
            $ts = strtotime($berakhirAt);
            if ($ts !== false) {
                $berakhirDb = date('Y-m-d H:i:s', $ts);
            }
        }

        return [
            'data' => [
                'judul'                => $judul,
                'pesan'                => $pesan,
                'link_url'             => $linkUrl,
                'link_label'           => $linkLabel,
                'tipe'                 => $tipe,
                'prioritas'            => $prioritas,
                'target_platform'      => $platform,
                'target_jenis_akun'    => $jenisAkun,
                'target_role_ids'      => $roleIdsStr,
                'target_units'         => $targetUnitsStr,
                'popup_interval_menit' => $intervalMenit,
                'pakai_suara'          => $pakaiSuara,
                'berakhir_at'          => $berakhirDb,
            ],
        ];
    }

    public static function store(): void
    {
        CSRF::validate();
        $redirect = url('pusat-notifikasi');
        $unitScope = PusatNotifikasiModel::getUserAllowedUnitsForManage();

        $parsed = self::extractValidatedPayload($_POST, $unitScope);
        if (!empty($parsed['error'])) {
            Response::redirect($redirect, $parsed['error'], 'error');
        }

        $data = $parsed['data'];
        $data['status'] = 'draft';
        $data['created_by'] = Auth::id();
        $data['created_by_name'] = Auth::name() ?: 'Admin';

        $newId = PusatNotifikasiModel::create($data);
        $actionMode = trim((string)($_POST['action_mode'] ?? 'draft'));

        if ($actionMode === 'send' && RBAC::hasPermission('notifikasi.send')) {
            $sendRes = PusatNotifikasiModel::sendNotification($newId);
            Response::redirect($redirect, $sendRes['message'] ?? 'Notifikasi berhasil dikirim.', 'success');
        }

        Response::redirect($redirect, 'Notifikasi berhasil disimpan sebagai draft.', 'success');
    }

    public static function update(int $id): void
    {
        CSRF::validate();
        $redirect = url('pusat-notifikasi');
        $existing = PusatNotifikasiModel::findById($id);
        if (!$existing) {
            Response::redirect($redirect, 'Data notifikasi tidak ditemukan.', 'error');
        }
        if (!PusatNotifikasiModel::canUserManageNotification($existing)) {
            Response::redirect($redirect, 'Anda tidak memiliki hak akses unit untuk mengubah notifikasi ini.', 'error');
        }

        $unitScope = PusatNotifikasiModel::getUserAllowedUnitsForManage();
        $parsed = self::extractValidatedPayload($_POST, $unitScope);
        if (!empty($parsed['error'])) {
            Response::redirect($redirect, $parsed['error'], 'error');
        }

        $data = $parsed['data'];
        PusatNotifikasiModel::update($id, $data);

        $actionMode = trim((string)($_POST['action_mode'] ?? 'save'));
        if ($actionMode === 'send' && RBAC::hasPermission('notifikasi.send')) {
            $sendRes = PusatNotifikasiModel::sendNotification($id);
            Response::redirect($redirect, $sendRes['message'] ?? 'Notifikasi diperbarui & berhasil dikirim.', 'success');
        }

        Response::redirect($redirect, 'Perubahan notifikasi berhasil disimpan.', 'success');
    }

    public static function send(int $id): void
    {
        CSRF::validate();
        $redirect = url('pusat-notifikasi');
        $existing = PusatNotifikasiModel::findById($id);
        if (!$existing) {
            Response::redirect($redirect, 'Data notifikasi tidak ditemukan.', 'error');
        }
        if (!PusatNotifikasiModel::canUserManageNotification($existing)) {
            Response::redirect($redirect, 'Anda tidak memiliki hak akses unit untuk mengirim notifikasi ini.', 'error');
        }

        $res = PusatNotifikasiModel::sendNotification($id);
        Response::redirect($redirect, $res['message'] ?? 'Notifikasi berhasil dikirim.', !empty($res['success']) ? 'success' : 'error');
    }

    public static function toggleStatus(int $id): void
    {
        CSRF::validate();
        $redirect = url('pusat-notifikasi');
        $existing = PusatNotifikasiModel::findById($id);
        if (!$existing) {
            Response::redirect($redirect, 'Data notifikasi tidak ditemukan.', 'error');
        }
        if (!PusatNotifikasiModel::canUserManageNotification($existing)) {
            Response::redirect($redirect, 'Anda tidak memiliki hak akses unit untuk mengubah status notifikasi ini.', 'error');
        }

        $nextStatus = ($existing['status'] ?? '') === 'aktif' ? 'nonaktif' : 'aktif';
        PusatNotifikasiModel::toggleStatus($id, $nextStatus);
        $label = $nextStatus === 'aktif' ? 'diaktifkan kembali' : 'dihentikan / dinonaktifkan';
        Response::redirect($redirect, "Notifikasi berhasil {$label}.", 'success');
    }

    public static function delete(int $id): void
    {
        CSRF::validate();
        $redirect = url('pusat-notifikasi');
        $existing = PusatNotifikasiModel::findById($id);
        if (!$existing) {
            Response::redirect($redirect, 'Data notifikasi tidak ditemukan.', 'error');
        }
        if (!PusatNotifikasiModel::canUserManageNotification($existing)) {
            Response::redirect($redirect, 'Anda tidak memiliki hak akses unit untuk menghapus notifikasi ini.', 'error');
        }

        PusatNotifikasiModel::delete($id);
        Response::redirect($redirect, 'Notifikasi berhasil dihapus.', 'success');
    }

    public static function readers(int $id): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $existing = PusatNotifikasiModel::findById($id);
        if (!$existing || !PusatNotifikasiModel::canUserManageNotification($existing)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak atau data tidak ditemukan.']);
            exit;
        }
        $readers = PusatNotifikasiModel::getReaders($id);
        echo json_encode([
            'success' => true,
            'judul'   => $existing['judul'],
            'readers' => $readers,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * API Client Polling: Ambil feed Push & Popup aktif untuk user login (Web & Mobile)
     */
    public static function apiFeed(): void
    {
        $userId = (int)(Auth::id() ?? 0);
        $canManage = $userId > 0 && class_exists('RBAC') && RBAC::hasPermission('notifikasi.view');
        // Lepaskan session lock segera agar polling tidak memblokir navigasi tab lain
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesi berakhir.']);
            exit;
        }

        try {
            $platform = trim((string)($_GET['platform'] ?? 'web'));
            $platform = ($platform === 'mobile') ? 'mobile' : 'web';

            $feed = PusatNotifikasiModel::getFeedForUser($userId, $platform);

            require_once BASE_PATH . '/core/WebPushService.php';
            $profile = PusatNotifikasiModel::resolveUserProfile($userId);
            $vapidPub = '';
            $subscribed = false;
            try {
                $vapidPub = WebPushService::getPublicKey();
                $subscribed = WebPushService::hasActiveSubscription($userId, $profile['pegawai_id'] ?? null);
            } catch (Throwable $e) {}

            echo json_encode([
                'success'          => true,
                'user_id'          => $userId,
                'platform'         => $platform,
                'push_items'       => $feed['push_items'],
                'popup_items'      => $feed['popup_items'],
                'inbox_items'      => $feed['inbox_items'],
                'unread_count'     => $feed['unread_count'],
                'vapid_public_key' => $vapidPub,
                'push_subscribed'  => $subscribed,
                'can_manage'       => $canManage,
                'manage_url'       => function_exists('url') ? url('pusat-notifikasi') : '/pusat-notifikasi',
                'icon_path'        => PusatNotifikasiModel::getSystemLogoPath(),
                'badge_path'       => PusatNotifikasiModel::getSystemBadgePath(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal memuat feed notifikasi: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * API Client: Tandai 1 atau seluruh notifikasi sudah dibaca
     */
    public static function apiMarkRead(): void
    {
        $userId = (int)(Auth::id() ?? 0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $notifId = !empty($input['notifikasi_id']) ? (int)$input['notifikasi_id'] : null;
        $isAll = !empty($input['all']);
        $platform = (($input['platform'] ?? 'web') === 'mobile') ? 'mobile' : 'web';

        PusatNotifikasiModel::markRead($userId, $isAll ? null : $notifId, $platform, false);
        $feed = PusatNotifikasiModel::getFeedForUser($userId, $platform);

        echo json_encode([
            'success'      => true,
            'unread_count' => $feed['unread_count'],
            'inbox_items'  => $feed['inbox_items'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * API Client: Catat klik tautan notifikasi sekaligus tandai sudah dibaca
     */
    public static function apiMarkClick(): void
    {
        $userId = (int)(Auth::id() ?? 0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $input = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $notifId = !empty($input['notifikasi_id']) ? (int)$input['notifikasi_id'] : 0;
        $platform = (($input['platform'] ?? 'web') === 'mobile') ? 'mobile' : 'web';

        if ($notifId > 0) {
            PusatNotifikasiModel::markRead($userId, $notifId, $platform, true);
        }
        $feed = PusatNotifikasiModel::getFeedForUser($userId, $platform);

        echo json_encode([
            'success'      => true,
            'unread_count' => $feed['unread_count'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * API Client: Simpan Web Push subscription dari Portal Web maupun Portal Mobile
     */
    public static function apiWebPushSubscribe(): void
    {
        $userId = (int)(Auth::id() ?? 0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');

        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        try {
            require_once BASE_PATH . '/core/WebPushService.php';
            $input = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST;
            }

            $endpoint = trim((string)($input['endpoint'] ?? ''));
            $p256dh = trim((string)($input['keys']['p256dh'] ?? $input['p256dh'] ?? ''));
            $authToken = trim((string)($input['keys']['auth'] ?? $input['auth'] ?? ''));

            $profile = PusatNotifikasiModel::resolveUserProfile($userId);
            $pegawaiId = $profile['pegawai_id'] ?? null;
            $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

            $res = WebPushService::subscribe($userId, $pegawaiId, $endpoint, $p256dh, $authToken, $ua);
            if (!empty($res['success'])) {
                $remServicePath = MODULES_PATH . '/kelola-jurnal-staff/services/JurnalStaffReminderService.php';
                if (is_file($remServicePath)) {
                    require_once $remServicePath;
                    if (class_exists('JurnalStaffReminderService') && method_exists('JurnalStaffReminderService', 'clearAutoCheckLock')) {
                        JurnalStaffReminderService::clearAutoCheckLock();
                    }
                }
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan subscription push: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * API Client Native (Capacitor Android/iOS): Simpan token FCM perangkat
     */
    public static function apiNativePushRegister(): void
    {
        $userId = (int)(Auth::id() ?? 0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');

        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        try {
            require_once BASE_PATH . '/core/FcmNativeService.php';
            $input = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST;
            }

            $token = trim((string)($input['token'] ?? ''));
            $platform = trim((string)($input['platform'] ?? 'android'));
            $deviceInfo = trim((string)($input['device_info'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')));

            $profile = PusatNotifikasiModel::resolveUserProfile($userId);
            $pegawaiId = $profile['pegawai_id'] ?? null;

            $res = FcmNativeService::registerToken($userId, $pegawaiId, $token, $platform, $deviceInfo);
            echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan token FCM: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * API Client Native (Capacitor Android/iOS): Nonaktifkan token FCM perangkat
     */
    public static function apiNativePushUnregister(): void
    {
        $userId = (int)(Auth::id() ?? 0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');

        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        try {
            require_once BASE_PATH . '/core/FcmNativeService.php';
            $input = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($input)) {
                $input = $_POST;
            }
            $token = trim((string)($input['token'] ?? ''));
            FcmNativeService::unregisterToken($token, $userId);
            echo json_encode(['success' => true, 'message' => 'Token FCM dinonaktifkan.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menonaktifkan token FCM: ' . $e->getMessage()]);
            exit;
        }
    }

    /**
     * Super Admin: Upload & simpan kunci Firebase Service Account (.json) untuk Push Native Android (Grow-One)
     */
    public static function saveFcmConfig(): void
    {
        CSRF::validate();
        $redirect = url('pusat-notifikasi');
        if (!Auth::isSuperAdmin()) {
            Response::redirect($redirect, 'Hanya Super Admin yang dapat mengatur kunci Firebase.', 'error');
        }

        if (empty($_FILES['fcm_json_file']['tmp_name']) || ($_FILES['fcm_json_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::redirect($redirect, 'Silakan pilih file JSON Firebase Service Account terlebih dahulu.', 'error');
        }

        $size = (int)($_FILES['fcm_json_file']['size'] ?? 0);
        if ($size <= 0 || $size > 102400) {
            Response::redirect($redirect, 'Ukuran file JSON tidak valid (maksimal 100 KB).', 'error');
        }

        $raw = (string)@file_get_contents((string)$_FILES['fcm_json_file']['tmp_name']);
        $json = json_decode($raw, true);
        if (
            !is_array($json)
            || ($json['type'] ?? '') !== 'service_account'
            || empty($json['project_id'])
            || empty($json['client_email'])
            || empty($json['private_key'])
        ) {
            Response::redirect($redirect, 'Format file bukan Firebase Service Account JSON yang valid.', 'error');
        }

        try {
            require_once BASE_PATH . '/core/FcmNativeService.php';
            FcmNativeService::ensureTablesExist();
            $parsedSa = [
                'project_id'   => trim((string)$json['project_id']),
                'client_email' => trim((string)$json['client_email']),
                'private_key'  => trim((string)$json['private_key']),
                'token_uri'    => trim((string)($json['token_uri'] ?? 'https://oauth2.googleapis.com/token')) ?: 'https://oauth2.googleapis.com/token',
            ];
            // Verifikasi langsung ke Google OAuth2 agar yakin kunci valid & aktif
            FcmNativeService::getAccessToken($parsedSa);

            $storageDir = BASE_PATH . '/storage';
            if (!is_dir($storageDir)) {
                @mkdir($storageDir, 0775, true);
            }
            $destPath = $storageDir . '/firebase-service-account.json';
            if (@file_put_contents($destPath, $raw) !== false) {
                @chmod($destPath, 0640);
            }

            // Backup tersimpan di tabel settings agar tetap aktif meski file dipindah
            $db = Database::getInstance();
            $existing = $db->find("SELECT id FROM settings WHERE setting_key = 'fcm_service_account_json' LIMIT 1");
            if ($existing) {
                $db->query("UPDATE settings SET setting_value = ? WHERE id = ?", [$raw, (int)$existing['id']]);
            } else {
                $db->query("INSERT INTO settings (setting_key, setting_value) VALUES ('fcm_service_account_json', ?)", [$raw]);
            }

            Response::redirect(
                $redirect,
                "Kunci Firebase ({$parsedSa['project_id']}) berhasil diverifikasi & diaktifkan! Push Native Grow-One siap dikirim.",
                'success'
            );
        } catch (Throwable $e) {
            Response::redirect($redirect, 'Gagal memverifikasi kunci Firebase: ' . $e->getMessage(), 'error');
        }
    }
}
