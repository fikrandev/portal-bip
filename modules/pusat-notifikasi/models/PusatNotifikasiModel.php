<?php
/**
 * PusatNotifikasiModel
 * Mengelola notifikasi Push (suara bawaan perangkat) & Popup berkala (setiap N menit)
 * untuk Portal Web & Portal Mobile dengan filter jenis akun serta RBAC unit.
 */
class PusatNotifikasiModel
{
    private static bool $schemaChecked = false;
    private static array $deferredWebPushQueue = [];

    private static function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Pastikan tabel & registrasi modul/permission tersedia secara idempoten
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('pusat_notifikasi', 'v3')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $hasTable = $pdo->query("SHOW TABLES LIKE 'pusat_notifikasi'")->fetchColumn();
            if ($hasTable !== false) {
                $hasReads = $pdo->query("SHOW TABLES LIKE 'pusat_notifikasi_reads'")->fetchColumn();
                if ($hasReads !== false) {
                    // Migrasi idempoten: lebarkan target_role_ids ke TEXT & pastikan target_jenis_akun VARCHAR(60) agar 'users' selalu diterima
                    try {
                        $colInfo = $pdo->query("SHOW COLUMNS FROM `pusat_notifikasi` LIKE 'target_role_ids'")->fetch(PDO::FETCH_ASSOC);
                        if ($colInfo && stripos((string)($colInfo['Type'] ?? ''), 'varchar') !== false) {
                            $pdo->exec("ALTER TABLE `pusat_notifikasi` MODIFY COLUMN `target_role_ids` TEXT DEFAULT NULL");
                        }
                        $jenisInfo = $pdo->query("SHOW COLUMNS FROM `pusat_notifikasi` LIKE 'target_jenis_akun'")->fetch(PDO::FETCH_ASSOC);
                        if ($jenisInfo && stripos((string)($jenisInfo['Type'] ?? ''), 'enum') !== false) {
                            $pdo->exec("ALTER TABLE `pusat_notifikasi` MODIFY COLUMN `target_jenis_akun` VARCHAR(60) NOT NULL DEFAULT 'all'");
                        }
                    } catch (Throwable $e) {}
                    if (class_exists('SecurityHelper')) {
                        SecurityHelper::markSchemaStamp('pusat_notifikasi', 'v3');
                    }
                    return;
                }
            }

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pusat_notifikasi` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `judul` VARCHAR(180) NOT NULL,
                    `pesan` TEXT NOT NULL,
                    `link_url` VARCHAR(500) DEFAULT NULL,
                    `link_label` VARCHAR(80) DEFAULT 'Buka Tautan',
                    `tipe` ENUM('push', 'popup') NOT NULL DEFAULT 'push',
                    `prioritas` ENUM('info', 'success', 'warning', 'urgent') NOT NULL DEFAULT 'info',
                    `target_platform` ENUM('both', 'web', 'mobile') NOT NULL DEFAULT 'both',
                    `target_jenis_akun` VARCHAR(60) NOT NULL DEFAULT 'all',
                    `target_role_ids` TEXT DEFAULT NULL,
                    `target_units` VARCHAR(255) NOT NULL DEFAULT 'ALL',
                    `popup_interval_menit` INT(11) NOT NULL DEFAULT 5,
                    `pakai_suara` TINYINT(1) NOT NULL DEFAULT 1,
                    `status` ENUM('draft', 'aktif', 'nonaktif') NOT NULL DEFAULT 'draft',
                    `mulai_at` DATETIME DEFAULT NULL,
                    `berakhir_at` DATETIME DEFAULT NULL,
                    `sent_at` DATETIME DEFAULT NULL,
                    `sent_count` INT(11) NOT NULL DEFAULT 0,
                    `push_device_sent` INT(11) NOT NULL DEFAULT 0,
                    `created_by` BIGINT UNSIGNED DEFAULT NULL,
                    `created_by_name` VARCHAR(120) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pn_status_tipe` (`status`, `tipe`),
                    KEY `idx_pn_sent` (`sent_at`),
                    KEY `idx_pn_created` (`created_by`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pusat_notifikasi_reads` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `notifikasi_id` BIGINT UNSIGNED NOT NULL,
                    `user_id` BIGINT UNSIGNED NOT NULL,
                    `platform` ENUM('web', 'mobile') NOT NULL DEFAULT 'web',
                    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                    `read_at` DATETIME DEFAULT NULL,
                    `clicked_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pnr_notif_user` (`notifikasi_id`, `user_id`),
                    KEY `idx_pnr_user_read` (`user_id`, `is_read`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('pusat_notifikasi', 'v3');
            }
        } catch (Throwable $e) {
            error_log('PusatNotifikasiModel ensureSchema error: ' . $e->getMessage());
        }
    }

    /**
     * Normalisasi kode unit/jenjang secara konsisten
     */
    public static function normalizeUnit(?string $unit): string
    {
        $u = strtoupper(trim((string)$unit));
        if ($u === '') {
            return '';
        }
        $u = preg_replace('/\s+/', ' ', $u);

        if (
            in_array($u, ['TK', 'KB', 'PAUD/TK', 'TK/PAUD', 'PAUD IT', 'TK IT', 'PAUDIT', 'TKIT'], true) ||
            preg_match('/^(PAUD|TK|KB)\b/', $u)
        ) {
            return 'PAUD';
        }
        if (preg_match('/^(SD|SMP|SMA)(?:\s*IT)?\b/', $u, $m)) {
            return $m[1];
        }
        if (str_contains($u, 'YAYASAN')) {
            return 'YAYASAN';
        }
        if (str_contains($u, 'STAFF') || str_contains($u, 'STAF') || str_contains($u, 'SUPPORT')) {
            return 'STAFF';
        }
        return $u;
    }

    /**
     * Pecah string unit dipisah koma menjadi array unit ternormalisasi unik
     */
    public static function parseUnitsList(?string $unitsStr): array
    {
        $raw = explode(',', (string)$unitsStr);
        $out = [];
        foreach ($raw as $item) {
            $norm = self::normalizeUnit($item);
            if ($norm !== '' && !in_array($norm, $out, true)) {
                $out[] = $norm;
            }
        }
        return $out;
    }

    /**
     * Ambil daftar unit tersedia dari master_unit_tugas
     */
    public static function getAvailableUnits(): array
    {
        $units = [];
        try {
            $rows = self::db()->findAll("SELECT nama FROM `master_unit_tugas` ORDER BY id ASC");
            foreach ($rows as $r) {
                $norm = self::normalizeUnit($r['nama'] ?? '');
                if ($norm !== '' && $norm !== 'ALL' && !in_array($norm, $units, true)) {
                    $units[] = $norm;
                }
            }
        } catch (Throwable $e) {}

        if (empty($units)) {
            $units = ['PAUD', 'SD', 'SMP', 'SMA', 'YAYASAN', 'STAFF'];
        }
        return $units;
    }

    /**
     * Hak akses unit user yang sedang mengelola Pusat Notifikasi (RBAC Unit)
     */
    public static function getUserAllowedUnitsForManage(): array
    {
        if (class_exists('Auth') && Auth::isSuperAdmin()) {
            return [
                'can_all' => true,
                'units'   => self::getAvailableUnits(),
            ];
        }

        if (class_exists('Auth') && !Auth::isJenjangRestricted()) {
            return [
                'can_all' => true,
                'units'   => self::getAvailableUnits(),
            ];
        }

        $allowed = [];
        if (class_exists('Auth')) {
            foreach (Auth::getAllowedJenjang() as $j) {
                $norm = self::normalizeUnit($j);
                if ($norm !== '' && !in_array($norm, $allowed, true)) {
                    $allowed[] = $norm;
                }
            }
        }

        return [
            'can_all' => false,
            'units'   => $allowed,
        ];
    }

    /**
     * Cek apakah user login berhak mengelola (edit/kirim/toggle/hapus) record notifikasi ini
     */
    public static function canUserManageNotification(array $notif): bool
    {
        $scope = self::getUserAllowedUnitsForManage();
        if (!empty($scope['can_all'])) {
            return true;
        }

        $uid = class_exists('Auth') ? (int)(Auth::id() ?? 0) : 0;
        if ($uid > 0 && (int)($notif['created_by'] ?? 0) === $uid) {
            return true;
        }

        $targetUnits = trim((string)($notif['target_units'] ?? 'ALL'));
        if ($targetUnits === '' || strtoupper($targetUnits) === 'ALL') {
            return false;
        }

        $notifUnits = self::parseUnitsList($targetUnits);
        if (empty($notifUnits) || empty($scope['units'])) {
            return false;
        }

        foreach ($notifUnits as $nu) {
            if (!in_array($nu, $scope['units'], true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Daftar seluruh peran/role beserta jumlah akun aktif (opsional difilter sesuai scope unit RBAC pengelola)
     */
    public static function getRolesList(bool $respectUnitScope = false): array
    {
        try {
            $rows = self::db()->findAll("
                SELECT r.id, r.name, r.slug, r.allowed_jenjang,
                       COUNT(DISTINCT CASE WHEN u.is_active = 1 THEN ur.user_id END) AS user_count
                FROM `roles` r
                LEFT JOIN `user_roles` ur ON ur.role_id = r.id
                LEFT JOIN `users` u ON u.id = ur.user_id
                GROUP BY r.id, r.name, r.slug, r.allowed_jenjang
                ORDER BY r.name ASC, r.id ASC
            ");

            if (!$respectUnitScope) {
                return $rows;
            }

            $scope = self::getUserAllowedUnitsForManage();
            if (!empty($scope['can_all'])) {
                return $rows;
            }

            $allowedUnits = $scope['units'] ?? [];
            return array_values(array_filter($rows, function ($r) use ($allowedUnits) {
                $rUnits = self::parseUnitsList($r['allowed_jenjang'] ?? '');
                if (empty($rUnits)) {
                    // Peran tanpa pembatasan jenjang tetap dapat dipilih karena target unit akan dikunci ke unit pengelola
                    return true;
                }
                return count(array_intersect($rUnits, $allowedUnits)) > 0;
            }));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil peta penugasan aktif (unit tugas & jabatan) per pegawai_id dari tabel pegawai_penugasan
     *
     * @return array<int, array{units: string[], jabatans: string[]}>
     */
    public static function getActivePenugasanMap(?int $pegawaiId = null): array
    {
        $map = [];
        try {
            $sql = "
                SELECT pp.pegawai_id,
                       TRIM(COALESCE(mu.nama, '')) AS unit_nama,
                       TRIM(COALESCE(mj.nama, '')) AS jabatan_nama
                FROM `pegawai_penugasan` pp
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
            ";
            $params = [];
            if ($pegawaiId !== null && $pegawaiId > 0) {
                $sql .= " AND pp.pegawai_id = ?";
                $params[] = $pegawaiId;
            }
            $sql .= " ORDER BY pp.pegawai_id ASC, pp.id ASC";

            foreach (self::db()->findAll($sql, $params) as $r) {
                $pid = (int)($r['pegawai_id'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }
                if (!isset($map[$pid])) {
                    $map[$pid] = ['units' => [], 'jabatans' => []];
                }
                $uNorm = self::normalizeUnit((string)($r['unit_nama'] ?? ''));
                if ($uNorm !== '' && $uNorm !== 'ALL' && !in_array($uNorm, $map[$pid]['units'], true)) {
                    $map[$pid]['units'][] = $uNorm;
                }
                $jab = trim((string)($r['jabatan_nama'] ?? ''));
                if ($jab !== '' && !in_array($jab, $map[$pid]['jabatans'], true)) {
                    $map[$pid]['jabatans'][] = $jab;
                }
            }
        } catch (Throwable $e) {}

        return $map;
    }

    /**
     * Daftar akun aktif yang dapat dipilih untuk pengiriman notifikasi per orang,
     * dengan unit utama berdasarkan Penugasan Pegawai (pegawai_penugasan -> master_unit_tugas).
     */
    public static function getSelectableRecipients(bool $respectUnitScope = true): array
    {
        try {
            $users = self::db()->findAll("
                SELECT id, pegawai_id, full_name, email, username, allowed_jenjang,
                       COALESCE(jenis_otorisasi, 'admin') AS jenis_otorisasi
                FROM `users`
                WHERE is_active = 1
                ORDER BY full_name ASC, id ASC
            ");
            if (empty($users)) {
                return [];
            }

            $roleLinks = self::db()->findAll("
                SELECT ur.user_id, r.name AS role_name, r.allowed_jenjang
                FROM `user_roles` ur
                JOIN `roles` r ON r.id = ur.role_id
            ");
            $rolesByUser = [];
            foreach ($roleLinks as $rl) {
                $rolesByUser[(int)$rl['user_id']][] = $rl;
            }

            $pegawaiRows = self::db()->findAll("
                SELECT id, nama, gelar, niy, email, unit_tugas, jabatan, jenis_pegawai
                FROM `pegawai`
            ");
            $pegById = [];
            $pegByEmail = [];
            $pegByNama = [];
            foreach ($pegawaiRows as $pr) {
                $pegById[(int)$pr['id']] = $pr;
                if (!empty($pr['email'])) {
                    $pegByEmail[strtolower(trim((string)$pr['email']))] = $pr;
                }
                if (!empty($pr['nama'])) {
                    $pegByNama[strtolower(trim((string)$pr['nama']))] = $pr;
                }
            }

            $penugasanMap = self::getActivePenugasanMap();

            $pushUserIds = [];
            $pushPegIds = [];
            try {
                foreach (self::db()->findAll("SELECT DISTINCT user_id, pegawai_id FROM `web_push_subscriptions` WHERE is_active = 1") as $ps) {
                    if (!empty($ps['user_id'])) $pushUserIds[(int)$ps['user_id']] = true;
                    if (!empty($ps['pegawai_id'])) $pushPegIds[(int)$ps['pegawai_id']] = true;
                }
            } catch (Throwable $e) {}

            $scope = $respectUnitScope ? self::getUserAllowedUnitsForManage() : ['can_all' => true, 'units' => []];
            $allowedUnits = $scope['units'] ?? [];

            $list = [];
            foreach ($users as $u) {
                $uid = (int)$u['id'];
                $pegawai = null;
                if (!empty($u['pegawai_id']) && isset($pegById[(int)$u['pegawai_id']])) {
                    $pegawai = $pegById[(int)$u['pegawai_id']];
                } elseif (!empty($u['email']) && isset($pegByEmail[strtolower(trim((string)$u['email']))])) {
                    $pegawai = $pegByEmail[strtolower(trim((string)$u['email']))];
                } elseif (!empty($u['full_name']) && isset($pegByNama[strtolower(trim((string)$u['full_name']))])) {
                    $pegawai = $pegByNama[strtolower(trim((string)$u['full_name']))];
                }

                $pid = $pegawai ? (int)$pegawai['id'] : (!empty($u['pegawai_id']) ? (int)$u['pegawai_id'] : 0);
                $pen = ($pid > 0 && isset($penugasanMap[$pid])) ? $penugasanMap[$pid] : ['units' => [], 'jabatans' => []];

                // Prioritas unit: Penugasan Pegawai aktif (agar filter unit misal YAYASAN menampilkan tepat nama di penugasan unit tsb)
                $units = $pen['units'];
                $hasPenugasanUnit = !empty($units);
                if (!$hasPenugasanUnit) {
                    if ($pegawai) {
                        foreach (self::parseUnitsList($pegawai['unit_tugas'] ?? '') as $pu) {
                            if ($pu !== 'ALL' && !in_array($pu, $units, true)) {
                                $units[] = $pu;
                            }
                        }
                    }
                    foreach (self::parseUnitsList($u['allowed_jenjang'] ?? '') as $uu) {
                        if ($uu !== 'ALL' && !in_array($uu, $units, true)) {
                            $units[] = $uu;
                        }
                    }
                    foreach (($rolesByUser[$uid] ?? []) as $rr) {
                        foreach (self::parseUnitsList($rr['allowed_jenjang'] ?? '') as $ru) {
                            if ($ru !== 'ALL' && !in_array($ru, $units, true)) {
                                $units[] = $ru;
                            }
                        }
                    }
                }

                if ($respectUnitScope && empty($scope['can_all'])) {
                    if (empty($units) || empty(array_intersect($units, $allowedUnits))) {
                        continue;
                    }
                }

                $displayName = trim((string)($u['full_name'] ?? ''));
                if ($pegawai && !empty($pegawai['nama'])) {
                    $pNama = trim((string)$pegawai['nama']);
                    $pGelar = trim((string)($pegawai['gelar'] ?? ''));
                    $displayName = ($pGelar !== '' && stripos($pNama, $pGelar) === false) ? ($pNama . ', ' . $pGelar) : $pNama;
                }
                if ($displayName === '') {
                    $displayName = trim((string)($u['username'] ?? '')) ?: ('User #' . $uid);
                }

                $roleNames = array_values(array_unique(array_filter(array_map(static fn($r) => trim((string)($r['role_name'] ?? '')), $rolesByUser[$uid] ?? []))));
                $jabatanStr = !empty($pen['jabatans'])
                    ? implode(', ', $pen['jabatans'])
                    : (trim((string)($pegawai['jabatan'] ?? '')) ?: implode(', ', $roleNames));

                $list[] = [
                    'user_id'       => $uid,
                    'pegawai_id'    => $pid > 0 ? $pid : null,
                    'nama'          => $displayName,
                    'niy'           => trim((string)($pegawai['niy'] ?? '')),
                    'email'         => trim((string)($u['email'] ?? '')),
                    'jabatan'       => $jabatanStr,
                    'units'         => $units,
                    'has_penugasan' => $hasPenugasanUnit,
                    'has_push'      => isset($pushUserIds[$uid]) || ($pid > 0 && isset($pushPegIds[$pid])),
                ];
            }

            usort($list, static fn(array $a, array $b): int => strcasecmp($a['nama'], $b['nama']));
            return $list;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil daftar notifikasi dengan filter & pembatasan RBAC unit
     */
    public static function getList(array $filters = []): array
    {
        self::ensureSchema();
        $scope = self::getUserAllowedUnitsForManage();

        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(n.judul LIKE ? OR n.pesan LIKE ? OR n.created_by_name LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['tipe']) && in_array($filters['tipe'], ['push', 'popup'], true)) {
            $where[] = "n.tipe = ?";
            $params[] = $filters['tipe'];
        }
        if (!empty($filters['platform']) && in_array($filters['platform'], ['both', 'web', 'mobile'], true)) {
            $where[] = "n.target_platform = ?";
            $params[] = $filters['platform'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'aktif', 'nonaktif'], true)) {
            $where[] = "n.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['unit'])) {
            $uFilter = self::normalizeUnit((string)$filters['unit']);
            if ($uFilter === 'ALL') {
                $where[] = "UPPER(n.target_units) = 'ALL'";
            } elseif ($uFilter !== '') {
                $where[] = "(FIND_IN_SET(?, REPLACE(UPPER(n.target_units), ' ', '')) > 0)";
                $params[] = $uFilter;
            }
        }

        $sql = "
            SELECT n.*,
                   COALESCE(rc.read_count, 0) AS read_count,
                   COALESCE(rc.click_count, 0) AS click_count
            FROM `pusat_notifikasi` n
            LEFT JOIN (
                SELECT notifikasi_id,
                       SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) AS read_count,
                       SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) AS click_count
                FROM `pusat_notifikasi_reads`
                GROUP BY notifikasi_id
            ) rc ON rc.notifikasi_id = n.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY n.id DESC
        ";

        $rows = self::db()->findAll($sql, $params);
        if (!empty($scope['can_all'])) {
            return $rows;
        }

        $uid = class_exists('Auth') ? (int)(Auth::id() ?? 0) : 0;
        $allowedUnits = $scope['units'];
        return array_values(array_filter($rows, function ($row) use ($uid, $allowedUnits) {
            if ($uid > 0 && (int)($row['created_by'] ?? 0) === $uid) {
                return true;
            }
            $nUnits = self::parseUnitsList((string)($row['target_units'] ?? 'ALL'));
            if (in_array('ALL', $nUnits, true)) {
                return false;
            }
            return count(array_intersect($nUnits, $allowedUnits)) > 0;
        }));
    }

    /**
     * Ringkasan statistik kartu atas halaman Pusat Notifikasi
     */
    public static function getStats(): array
    {
        self::ensureSchema();
        $scope = self::getUserAllowedUnitsForManage();
        $list = self::getList();

        $total = count($list);
        $pushSent = 0;
        $popupAktif = 0;
        foreach ($list as $it) {
            if (($it['tipe'] ?? '') === 'push' && !empty($it['sent_at'])) {
                $pushSent++;
            }
            if (($it['tipe'] ?? '') === 'popup' && ($it['status'] ?? '') === 'aktif') {
                $popupAktif++;
            }
        }

        $activeDevices = 0;
        try {
            require_once BASE_PATH . '/core/WebPushService.php';
            WebPushService::ensureTablesExist();
            if (!empty($scope['can_all'])) {
                $row = self::db()->find("SELECT COUNT(DISTINCT endpoint_hash) AS cnt FROM `web_push_subscriptions` WHERE is_active = 1");
                $activeDevices = (int)($row['cnt'] ?? 0);
            } else {
                $subs = self::db()->findAll("SELECT DISTINCT endpoint_hash, user_id, pegawai_id FROM `web_push_subscriptions` WHERE is_active = 1");
                $allowedUnits = $scope['units'];
                $matchedHashes = [];
                foreach ($subs as $s) {
                    $uId = !empty($s['user_id']) ? (int)$s['user_id'] : 0;
                    if ($uId > 0) {
                        $prof = self::resolveUserProfile($uId);
                        if (count(array_intersect($prof['units'], $allowedUnits)) > 0) {
                            $matchedHashes[$s['endpoint_hash']] = true;
                        }
                    }
                }
                $activeDevices = count($matchedHashes);
            }
        } catch (Throwable $e) {}

        return [
            'total'          => $total,
            'push_sent'      => $pushSent,
            'popup_aktif'    => $popupAktif,
            'active_devices' => $activeDevices,
        ];
    }

    public static function findById(int $id): ?array
    {
        self::ensureSchema();
        $row = self::db()->find("SELECT * FROM `pusat_notifikasi` WHERE id = ? LIMIT 1", [$id]);
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        self::ensureSchema();
        return self::db()->insert('pusat_notifikasi', $data);
    }

    public static function update(int $id, array $data): bool
    {
        self::ensureSchema();
        return self::db()->update('pusat_notifikasi', $data, 'id = ?', [$id]) >= 0;
    }

    public static function toggleStatus(int $id, string $newStatus): bool
    {
        self::ensureSchema();
        if (!in_array($newStatus, ['draft', 'aktif', 'nonaktif'], true)) {
            return false;
        }
        $upd = ['status' => $newStatus];
        if ($newStatus === 'aktif') {
            $existing = self::findById($id);
            if ($existing && empty($existing['mulai_at'])) {
                $upd['mulai_at'] = date('Y-m-d H:i:s');
            }
        }
        return self::db()->update('pusat_notifikasi', $upd, 'id = ?', [$id]) >= 0;
    }

    public static function delete(int $id): bool
    {
        self::ensureSchema();
        self::db()->query("DELETE FROM `pusat_notifikasi_reads` WHERE notifikasi_id = ?", [$id]);
        self::db()->query("DELETE FROM `pusat_notifikasi` WHERE id = ?", [$id]);
        return true;
    }

    /**
     * Daftar akun yang sudah membaca atau mengklik tautan notifikasi
     */
    public static function getReaders(int $notifikasiId): array
    {
        self::ensureSchema();
        return self::db()->findAll("
            SELECT r.*, u.full_name, u.email, u.username
            FROM `pusat_notifikasi_reads` r
            JOIN `users` u ON u.id = r.user_id
            WHERE r.notifikasi_id = ?
            ORDER BY COALESCE(r.clicked_at, r.read_at, r.created_at) DESC
        ", [$notifikasiId]);
    }

    /**
     * Resolve profil lengkap user (pegawai, jenis_pegawai, jenis_otorisasi, roles, units)
     */
    public static function resolveUserProfile(int $userId): array
    {
        $user = self::db()->find("
            SELECT id, pegawai_id, full_name, email, allowed_jenjang,
                   COALESCE(jenis_otorisasi, 'admin') AS jenis_otorisasi, is_active
            FROM `users`
            WHERE id = ?
            LIMIT 1
        ", [$userId]);

        if (!$user) {
            return [
                'user_id'         => $userId,
                'pegawai_id'      => null,
                'jenis_pegawai'   => '',
                'jenis_otorisasi' => 'admin',
                'role_ids'        => [],
                'role_slugs'      => [],
                'units'           => [],
                'is_active'       => false,
            ];
        }

        $roleRows = self::db()->findAll("
            SELECT r.id, r.slug, r.allowed_jenjang
            FROM `user_roles` ur
            JOIN `roles` r ON r.id = ur.role_id
            WHERE ur.user_id = ?
        ", [$userId]);

        $pegawai = null;
        if (!empty($user['pegawai_id'])) {
            $pegawai = self::db()->find("SELECT id, unit_tugas, jenis_pegawai FROM `pegawai` WHERE id = ? LIMIT 1", [(int)$user['pegawai_id']]);
        }
        if (!$pegawai && !empty($user['email'])) {
            $pegawai = self::db()->find("SELECT id, unit_tugas, jenis_pegawai FROM `pegawai` WHERE LOWER(email) = LOWER(?) LIMIT 1", [trim((string)$user['email'])]);
        }
        if (!$pegawai && !empty($user['full_name'])) {
            $pegawai = self::db()->find("SELECT id, unit_tugas, jenis_pegawai FROM `pegawai` WHERE LOWER(nama) = LOWER(?) LIMIT 1", [trim((string)$user['full_name'])]);
        }

        $roleIds = [];
        $roleSlugs = [];
        $units = [];
        $adminAllowedUnits = [];
        $hasAdminRole = false;
        $isSuperAdmin = false;

        foreach ($roleRows as $rr) {
            $roleIds[] = (int)$rr['id'];
            $slug = strtolower(trim((string)$rr['slug']));
            $roleSlugs[] = $slug;
            if (in_array($slug, ['super_admin', 'super-admin'], true)) {
                $isSuperAdmin = true;
                $hasAdminRole = true;
            } elseif ($slug === 'admin' || str_contains($slug, 'admin')) {
                $hasAdminRole = true;
            }
            foreach (self::parseUnitsList($rr['allowed_jenjang'] ?? '') as $ru) {
                if (!in_array($ru, $units, true)) {
                    $units[] = $ru;
                }
                if ($ru !== 'ALL' && !in_array($ru, $adminAllowedUnits, true)) {
                    $adminAllowedUnits[] = $ru;
                }
            }
        }

        foreach (self::parseUnitsList($user['allowed_jenjang'] ?? '') as $uu) {
            if (!in_array($uu, $units, true)) {
                $units[] = $uu;
            }
            if ($uu !== 'ALL' && !in_array($uu, $adminAllowedUnits, true)) {
                $adminAllowedUnits[] = $uu;
            }
        }

        $jpNormalized = '';
        if ($pegawai) {
            $penMap = self::getActivePenugasanMap((int)$pegawai['id']);
            $penUnits = $penMap[(int)$pegawai['id']]['units'] ?? [];
            if (!empty($penUnits)) {
                foreach ($penUnits as $pu) {
                    if (!in_array($pu, $units, true)) {
                        $units[] = $pu;
                    }
                }
            } else {
                foreach (self::parseUnitsList($pegawai['unit_tugas'] ?? '') as $pu) {
                    if (!in_array($pu, $units, true)) {
                        $units[] = $pu;
                    }
                }
            }
            $rawJp = strtolower(trim((string)($pegawai['jenis_pegawai'] ?? '')));
            if (strpos($rawJp, 'guru') !== false) {
                $jpNormalized = 'guru';
            } elseif (strpos($rawJp, 'support') !== false || strpos($rawJp, 'staff') !== false || strpos($rawJp, 'tendik') !== false) {
                $jpNormalized = 'support_system';
            }
        }

        $jenisOtorisasi = strtolower(trim((string)($user['jenis_otorisasi'] ?? 'admin'))) ?: 'admin';
        $isAdmin = ($jenisOtorisasi !== 'personal') && ($isSuperAdmin || $hasAdminRole);
        $canAllUnits = $isSuperAdmin || ($isAdmin && empty($adminAllowedUnits));

        return [
            'user_id'         => $userId,
            'pegawai_id'      => $pegawai ? (int)$pegawai['id'] : (!empty($user['pegawai_id']) ? (int)$user['pegawai_id'] : null),
            'jenis_pegawai'   => $jpNormalized,
            'jenis_otorisasi' => $jenisOtorisasi,
            'role_ids'        => $roleIds,
            'role_slugs'      => $roleSlugs,
            'units'           => $units,
            'admin_units'     => $adminAllowedUnits,
            'is_admin'        => $isAdmin,
            'is_super_admin'  => $isSuperAdmin,
            'can_all_units'   => $canAllUnits,
            'is_active'       => !empty($user['is_active']),
        ];
    }

    /**
     * Deteksi apakah notifikasi bertarget 'users' merupakan notifikasi operasional/pengajuan
     * (perizinan, cuti, perbaikan absen, perangkat pembelajaran, persuratan, sarpras, kesiswaan, dll.)
     * yang wajib terlihat di lonceng Admin.
     */
    public static function isAdminOperationalNotification(array $notif): bool
    {
        $link = strtolower(ltrim(trim((string)($notif['link_url'] ?? '')), '/'));
        $judul = trim((string)($notif['judul'] ?? ''));

        // Abaikan notifikasi hasil pribadi ke pemohon di Portal Mobile / link approval personal Mobile GrowOne / link broadcast submit personal KPI
        if (
            str_starts_with($link, 'mobile/izin')
            || str_starts_with($link, 'mobile/cuti')
            || str_starts_with($link, 'mobile/approve-izin')
            || str_starts_with($link, 'mobile/approve-cuti')
            || str_starts_with($link, 'mobile/absen')
            || str_starts_with($link, 'mobile/hafalan')
            || str_contains($link, 'submit=1')
        ) {
            return false;
        }
        if (
            preg_match('/(disetujui|ditolak|revisi)\b/i', $judul)
            && !str_contains(strtolower($judul), 'surat keluar')
        ) {
            return false;
        }

        $adminLinkPrefixes = [
            'kelola-cuti',
            'kelola-izin-guru',
            'kelola-absen-pegawai',
            'kelola-perangkat-pembelajaran',
            'persuratan',
            'kelola-sarpras',
            'mobile-sarpras',
            'kelola-pelanggaran-siswa',
            'kelola-keterlambatan-siswa',
            'kelola-spmb',
            'pembayaran-siswa',
            'penggajian',
            'kelola-kpi',
        ];
        foreach ($adminLinkPrefixes as $pref) {
            if ($link !== '' && str_starts_with($link, $pref)) {
                return true;
            }
        }

        $adminTitleKeywords = [
            'approval cuti',
            'info pengajuan cuti',
            'pengajuan cuti',
            'pengajuan izin',
            'info pengajuan izin',
            'perbaikan absen baru',
            'pengumpulan ',
            'permohonan approve surat',
            'laporan kerusakan',
            'peminjaman sarpras',
            'pengajuan pembelian',
            'pelanggaran siswa',
            'keterlambatan siswa',
            'pengumpulan kpi',
        ];
        $judulLower = strtolower($judul);
        foreach ($adminTitleKeywords as $kw) {
            if (str_contains($judulLower, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kumpulkan seluruh akun Admin aktif (Super Admin, Admin Yayasan, Admin Unit, + permission opsional)
     * yang berwenang atas unit tertentu untuk menerima notifikasi di Lonceng.
     *
     * @return array{user_ids: int[], pegawai_ids: int[]}
     */
    public static function getAdminUserIdsForUnit(?string $unit = null, array $extraPermSlugs = []): array
    {
        $unitNorm = self::normalizeUnit($unit);
        $userIds = [];
        $pegawaiIds = [];

        try {
            $permCond = '';
            $params = [];
            $cleanPerms = array_values(array_unique(array_filter(array_map('trim', $extraPermSlugs))));
            if (!empty($cleanPerms)) {
                $ph = implode(',', array_fill(0, count($cleanPerms), '?'));
                $permCond = " OR perm.slug IN ({$ph})";
                $params = $cleanPerms;
            }

            $rows = self::db()->findAll("
                SELECT DISTINCT u.id, u.pegawai_id, u.allowed_jenjang,
                       r.slug AS role_slug, r.allowed_jenjang AS role_allowed_jenjang
                FROM `users` u
                INNER JOIN `user_roles` ur ON ur.user_id = u.id
                INNER JOIN `roles` r ON r.id = ur.role_id
                LEFT JOIN `role_permissions` rp ON rp.role_id = r.id
                LEFT JOIN `permissions` perm ON perm.id = rp.permission_id
                WHERE u.is_active = 1
                  AND (u.jenis_otorisasi IS NULL OR u.jenis_otorisasi <> 'personal')
                  AND (
                      LOWER(r.slug) IN ('super_admin', 'super-admin', 'admin')
                      OR LOWER(r.slug) LIKE '%admin%'
                      {$permCond}
                  )
            ", $params);

            foreach ($rows as $row) {
                $uid = (int)($row['id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                $rSlug = strtolower(trim((string)($row['role_slug'] ?? '')));
                $isSuper = in_array($rSlug, ['super_admin', 'super-admin'], true);

                if (!$isSuper && $unitNorm !== '' && $unitNorm !== 'ALL' && $unitNorm !== 'YAYASAN') {
                    $allowedStr = trim((string)($row['allowed_jenjang'] ?? ''));
                    if ($allowedStr === '') {
                        $allowedStr = trim((string)($row['role_allowed_jenjang'] ?? ''));
                    }
                    if ($allowedStr !== '' && strtoupper($allowedStr) !== 'ALL') {
                        $allowedUnits = self::parseUnitsList($allowedStr);
                        if (!empty($allowedUnits) && !in_array('ALL', $allowedUnits, true) && !in_array($unitNorm, $allowedUnits, true)) {
                            continue;
                        }
                    }
                }

                $userIds[$uid] = true;
                if (!empty($row['pegawai_id'])) {
                    $pegawaiIds[(int)$row['pegawai_id']] = true;
                }
            }
        } catch (Throwable $e) {
            error_log('PusatNotifikasiModel::getAdminUserIdsForUnit error: ' . $e->getMessage());
        }

        return [
            'user_ids'    => array_keys($userIds),
            'pegawai_ids' => array_keys($pegawaiIds),
        ];
    }

    /**
     * Helper ringkas untuk mengirim notifikasi operasional langsung ke seluruh Admin relevan (Lonceng + Web Push)
     */
    public static function notifyAdmins(array $data, ?string $unit = null, array $extraPermSlugs = [], ?int $excludeUserId = null): array
    {
        $admins = self::getAdminUserIdsForUnit($unit, $extraPermSlugs);
        $targetUids = $admins['user_ids'];
        if ($excludeUserId !== null && $excludeUserId > 0 && count($targetUids) > 1) {
            $filtered = array_values(array_filter($targetUids, static fn($id) => (int)$id !== $excludeUserId));
            if (!empty($filtered)) {
                $targetUids = $filtered;
            }
        }
        if (empty($targetUids)) {
            return ['success' => false, 'notif_id' => 0, 'sent_users' => 0, 'message' => 'Tidak ada admin target.'];
        }
        if ($unit !== null && trim($unit) !== '' && empty($data['unit']) && empty($data['target_units'])) {
            $data['unit'] = $unit;
        }
        return self::sendPersonalNotification($targetUids, $admins['pegawai_ids'], $data);
    }

    /**
     * Cek apakah suatu notifikasi aktif cocok dengan profil akun & platform penerima
     */
    public static function doesNotificationMatchUser(array $notif, array $profile, string $platform = 'web'): bool
    {
        if (($notif['status'] ?? '') !== 'aktif') {
            return false;
        }

        $nowTs = time();
        if (!empty($notif['mulai_at'])) {
            $mulaiTs = strtotime((string)$notif['mulai_at']);
            if ($mulaiTs !== false && $mulaiTs > $nowTs) {
                return false;
            }
        }
        if (!empty($notif['berakhir_at'])) {
            $endTs = strtotime((string)$notif['berakhir_at']);
            if ($endTs !== false && $endTs < $nowTs) {
                return false;
            }
        }

        $tPlatform = strtolower(trim((string)($notif['target_platform'] ?? 'both')));
        if ($tPlatform !== 'both' && $tPlatform !== $platform) {
            return false;
        }

        $jenisAkun = strtolower(trim((string)($notif['target_jenis_akun'] ?? 'all')));
        switch ($jenisAkun) {
            case 'all':
                break;
            case 'guru':
                if (($profile['jenis_pegawai'] ?? '') !== 'guru') {
                    return false;
                }
                break;
            case 'support_system':
                if (($profile['jenis_pegawai'] ?? '') !== 'support_system') {
                    return false;
                }
                break;
            case 'otorisasi_admin':
                if (($profile['jenis_otorisasi'] ?? 'admin') !== 'admin') {
                    return false;
                }
                break;
            case 'otorisasi_personal':
                if (($profile['jenis_otorisasi'] ?? 'admin') !== 'personal') {
                    return false;
                }
                break;
            case 'role':
                $targetRoles = array_values(array_filter(array_map('intval', explode(',', (string)($notif['target_role_ids'] ?? '')))));
                if (empty($targetRoles) || empty(array_intersect($targetRoles, $profile['role_ids'] ?? []))) {
                    return false;
                }
                break;
            case 'users':
                $targetUsers = array_values(array_filter(array_map('intval', explode(',', (string)($notif['target_role_ids'] ?? '')))));
                if (!empty($targetUsers) && in_array((int)($profile['user_id'] ?? 0), $targetUsers, true)) {
                    return true;
                }
                // Admin selalu menerima notifikasi operasional (perizinan, cuti, perbaikan absen, perangkat, persuratan, sarpras, dll.) sesuai scope unitnya
                if (!empty($profile['is_admin']) && self::isAdminOperationalNotification($notif)) {
                    if (!empty($profile['can_all_units'])) {
                        return true;
                    }
                    $adminUnits = !empty($profile['admin_units']) ? $profile['admin_units'] : ($profile['units'] ?? []);
                    $tUnitsRaw = strtoupper(trim((string)($notif['target_units'] ?? 'ALL')));
                    if ($tUnitsRaw === '' || $tUnitsRaw === 'ALL' || $tUnitsRaw === 'YAYASAN') {
                        return true;
                    }
                    $tUnits = self::parseUnitsList($tUnitsRaw);
                    return !empty($tUnits) && !empty($adminUnits) && count(array_intersect($tUnits, $adminUnits)) > 0;
                }
                return false;
            default:
                break;
        }

        $targetUnitsRaw = strtoupper(trim((string)($notif['target_units'] ?? 'ALL')));
        if ($targetUnitsRaw !== '' && $targetUnitsRaw !== 'ALL') {
            $targetUnits = self::parseUnitsList($targetUnitsRaw);
            $userUnits = $profile['units'] ?? [];
            if (empty($targetUnits) || empty($userUnits) || empty(array_intersect($targetUnits, $userUnits))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kumpulkan semua akun aktif yang cocok dengan aturan target suatu notifikasi (batch queries tanpa N+1)
     */
    public static function getMatchedTargetUsers(array $notif): array
    {
        $users = self::db()->findAll("
            SELECT id, pegawai_id, full_name, email, allowed_jenjang,
                   COALESCE(jenis_otorisasi, 'admin') AS jenis_otorisasi
            FROM `users`
            WHERE is_active = 1
        ");

        if (empty($users)) {
            return ['user_ids' => [], 'pegawai_ids' => [], 'total_users' => 0];
        }

        $roleLinks = self::db()->findAll("
            SELECT ur.user_id, r.id AS role_id, r.slug, r.allowed_jenjang
            FROM `user_roles` ur
            JOIN `roles` r ON r.id = ur.role_id
        ");
        $rolesByUser = [];
        foreach ($roleLinks as $rl) {
            $rolesByUser[(int)$rl['user_id']][] = $rl;
        }

        $pegawaiRows = self::db()->findAll("SELECT id, email, nama, unit_tugas, jenis_pegawai FROM `pegawai`");
        $penugasanMap = self::getActivePenugasanMap();
        $pegById = [];
        $pegByEmail = [];
        $pegByNama = [];
        foreach ($pegawaiRows as $pr) {
            $pegById[(int)$pr['id']] = $pr;
            if (!empty($pr['email'])) {
                $pegByEmail[strtolower(trim((string)$pr['email']))] = $pr;
            }
            if (!empty($pr['nama'])) {
                $pegByNama[strtolower(trim((string)$pr['nama']))] = $pr;
            }
        }

        // Untuk pengecekan match di sini, anggap platform sesuai target notifikasi (kecuali status sementara draft saat preview)
        $notifCheck = $notif;
        $notifCheck['status'] = 'aktif';
        $notifCheck['mulai_at'] = null;
        $checkPlatform = ($notif['target_platform'] ?? 'both') === 'mobile' ? 'mobile' : 'web';

        $matchedUserIds = [];
        $matchedPegawaiIds = [];

        foreach ($users as $u) {
            $uid = (int)$u['id'];
            $pegawai = null;
            if (!empty($u['pegawai_id']) && isset($pegById[(int)$u['pegawai_id']])) {
                $pegawai = $pegById[(int)$u['pegawai_id']];
            } elseif (!empty($u['email']) && isset($pegByEmail[strtolower(trim((string)$u['email']))])) {
                $pegawai = $pegByEmail[strtolower(trim((string)$u['email']))];
            } elseif (!empty($u['full_name']) && isset($pegByNama[strtolower(trim((string)$u['full_name']))])) {
                $pegawai = $pegByNama[strtolower(trim((string)$u['full_name']))];
            }

            $roleIds = [];
            $roleSlugs = [];
            $units = [];
            foreach (($rolesByUser[$uid] ?? []) as $rr) {
                $roleIds[] = (int)$rr['role_id'];
                $roleSlugs[] = strtolower(trim((string)$rr['slug']));
                foreach (self::parseUnitsList($rr['allowed_jenjang'] ?? '') as $ru) {
                    if (!in_array($ru, $units, true)) {
                        $units[] = $ru;
                    }
                }
            }
            foreach (self::parseUnitsList($u['allowed_jenjang'] ?? '') as $uu) {
                if (!in_array($uu, $units, true)) {
                    $units[] = $uu;
                }
            }

            $jpNormalized = '';
            $resolvedPid = !empty($u['pegawai_id']) ? (int)$u['pegawai_id'] : null;
            if ($pegawai) {
                $resolvedPid = (int)$pegawai['id'];
                $penUnits = $penugasanMap[$resolvedPid]['units'] ?? [];
                if (!empty($penUnits)) {
                    foreach ($penUnits as $pu) {
                        if (!in_array($pu, $units, true)) {
                            $units[] = $pu;
                        }
                    }
                } else {
                    foreach (self::parseUnitsList($pegawai['unit_tugas'] ?? '') as $pu) {
                        if (!in_array($pu, $units, true)) {
                            $units[] = $pu;
                        }
                    }
                }
                $rawJp = strtolower(trim((string)($pegawai['jenis_pegawai'] ?? '')));
                if (strpos($rawJp, 'guru') !== false) {
                    $jpNormalized = 'guru';
                } elseif (strpos($rawJp, 'support') !== false || strpos($rawJp, 'staff') !== false || strpos($rawJp, 'tendik') !== false) {
                    $jpNormalized = 'support_system';
                }
            }

            $profile = [
                'user_id'         => $uid,
                'pegawai_id'      => $resolvedPid,
                'jenis_pegawai'   => $jpNormalized,
                'jenis_otorisasi' => strtolower(trim((string)($u['jenis_otorisasi'] ?? 'admin'))) ?: 'admin',
                'role_ids'        => $roleIds,
                'role_slugs'      => $roleSlugs,
                'units'           => $units,
                'is_active'       => true,
            ];

            if (self::doesNotificationMatchUser($notifCheck, $profile, $checkPlatform)) {
                $matchedUserIds[] = $uid;
                if ($resolvedPid) {
                    $matchedPegawaiIds[] = $resolvedPid;
                }
            }
        }

        return [
            'user_ids'    => array_values(array_unique($matchedUserIds)),
            'pegawai_ids' => array_values(array_unique($matchedPegawaiIds)),
            'total_users' => count(array_unique($matchedUserIds)),
        ];
    }

    /**
     * Resolusi file logo Pengaturan Sistem (app_logo, fallback app_favicon) yang tersedia di disk
     */
    private static function resolveSystemLogoFile(): ?array
    {
        $candidates = [];

        if (defined('SYS_APP_LOGO') && trim((string)SYS_APP_LOGO) !== '') {
            $candidates[] = trim((string)SYS_APP_LOGO);
        } else {
            try {
                $row = self::db()->find("SELECT setting_value FROM `settings` WHERE setting_key = 'app_logo' LIMIT 1");
                if ($row && trim((string)($row['setting_value'] ?? '')) !== '') {
                    $candidates[] = trim((string)$row['setting_value']);
                }
            } catch (Throwable $e) {}
        }

        if (defined('SYS_APP_FAVICON') && trim((string)SYS_APP_FAVICON) !== '') {
            $fav = trim((string)SYS_APP_FAVICON);
            $ext = strtolower(pathinfo($fav, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $candidates[] = $fav;
            }
        } else {
            try {
                $rowFav = self::db()->find("SELECT setting_value FROM `settings` WHERE setting_key = 'app_favicon' LIMIT 1");
                if ($rowFav && trim((string)($rowFav['setting_value'] ?? '')) !== '') {
                    $fav = trim((string)$rowFav['setting_value']);
                    $ext = strtolower(pathinfo($fav, PATHINFO_EXTENSION));
                    if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                        $candidates[] = $fav;
                    }
                }
            } catch (Throwable $e) {}
        }

        foreach ($candidates as $cand) {
            $rel = ltrim(str_replace('\\', '/', $cand), '/');
            $relNoQuery = explode('?', $rel, 2)[0];
            $full = BASE_PATH . '/' . $relNoQuery;
            if ($relNoQuery !== '' && is_file($full)) {
                return ['rel' => $relNoQuery, 'full' => $full];
            }
        }

        return null;
    }

    /**
     * Ambil path relatif logo Pengaturan Sistem (settings.app_logo) beserta cache-buster
     */
    public static function getSystemLogoPath(): string
    {
        $file = self::resolveSystemLogoFile();
        if ($file !== null) {
            return '/' . $file['rel'] . '?v=' . filemtime($file['full']);
        }

        return '/public/images/pwa/icon-192.png';
    }

    /**
     * Ambil URL lengkap logo Pengaturan Sistem untuk payload Web Push
     */
    public static function getSystemLogoUrl(): string
    {
        $path = self::getSystemLogoPath();
        return function_exists('url') ? url(ltrim($path, '/')) : $path;
    }

    /**
     * Bangun PNG badge siluet monokrom 96x96 (putih di atas transparan) untuk status bar Android
     */
    private static function generateMonochromeBadgePng(string $srcFull, string $destFull): bool
    {
        if (!function_exists('imagecreatetruecolor') || !is_file($srcFull)) {
            return false;
        }

        $raw = @file_get_contents($srcFull);
        if ($raw === false || $raw === '') {
            return false;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return false;
        }

        $maxDim = 256;
        $scale = min(1.0, $maxDim / max($srcW, $srcH));
        $workW = max(1, (int)round($srcW * $scale));
        $workH = max(1, (int)round($srcH * $scale));

        $work = imagecreatetruecolor($workW, $workH);
        imagealphablending($work, false);
        imagesavealpha($work, true);
        $trans = imagecolorallocatealpha($work, 255, 255, 255, 127);
        imagefilledrectangle($work, 0, 0, $workW - 1, $workH - 1, $trans);
        imagecopyresampled($work, $src, 0, 0, 0, 0, $workW, $workH, $srcW, $srcH);
        imagedestroy($src);

        // Deteksi apakah logo memiliki background putih solid/terang di sekitar simbol berwarna
        $colorCount = 0;
        $whiteCount = 0;
        for ($y = 0; $y < $workH; $y++) {
            for ($x = 0; $x < $workW; $x++) {
                $rgba = imagecolorat($work, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                if ($a >= 90) {
                    continue;
                }
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $ink = 255 - min($r, $g, $b);
                if ($ink > 35) {
                    $colorCount++;
                } else {
                    $whiteCount++;
                }
            }
        }

        $removeWhiteBg = ($colorCount > 0 && $whiteCount > 0);

        $maskImg = imagecreatetruecolor($workW, $workH);
        imagealphablending($maskImg, false);
        imagesavealpha($maskImg, true);
        $maskTrans = imagecolorallocatealpha($maskImg, 255, 255, 255, 127);
        imagefilledrectangle($maskImg, 0, 0, $workW - 1, $workH - 1, $maskTrans);

        $minX = $workW;
        $minY = $workH;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $workH; $y++) {
            for ($x = 0; $x < $workW; $x++) {
                $rgba = imagecolorat($work, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                $origOp = max(0.0, min(1.0, (127 - $a) / 127.0));
                if ($origOp <= 0.05) {
                    continue;
                }

                if ($removeWhiteBg) {
                    $r = ($rgba >> 16) & 0xFF;
                    $g = ($rgba >> 8) & 0xFF;
                    $b = $rgba & 0xFF;
                    $ink = 255 - min($r, $g, $b);
                    if ($ink <= 28) {
                        $maskOp = 0.0;
                    } elseif ($ink >= 70) {
                        $maskOp = 1.0;
                    } else {
                        $maskOp = ($ink - 28) / 42.0;
                    }
                    $finalOp = $origOp * $maskOp;
                    $outAlpha = (int)round(127 * (1.0 - $finalOp));
                } else {
                    $outAlpha = $a;
                }

                if ($outAlpha >= 125) {
                    continue;
                }

                $col = imagecolorallocatealpha($maskImg, 255, 255, 255, $outAlpha);
                imagesetpixel($maskImg, $x, $y, $col);

                if ($outAlpha < 100) {
                    if ($x < $minX) $minX = $x;
                    if ($y < $minY) $minY = $y;
                    if ($x > $maxX) $maxX = $x;
                    if ($y > $maxY) $maxY = $y;
                }
            }
        }
        imagedestroy($work);

        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($maskImg);
            return false;
        }

        $cropW = ($maxX - $minX) + 1;
        $cropH = ($maxY - $minY) + 1;

        $dstSize = 96;
        $innerMax = 84; // Sisakan padding 6px agar siluet tetap tajam di Android status bar
        $fitScale = $innerMax / max($cropW, $cropH);
        $drawW = max(1, (int)round($cropW * $fitScale));
        $drawH = max(1, (int)round($cropH * $fitScale));
        $dstX = (int)floor(($dstSize - $drawW) / 2);
        $dstY = (int)floor(($dstSize - $drawH) / 2);

        $dst = imagecreatetruecolor($dstSize, $dstSize);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $dstTrans = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $dstSize - 1, $dstSize - 1, $dstTrans);
        imagecopyresampled($dst, $maskImg, $dstX, $dstY, $minX, $minY, $drawW, $drawH, $cropW, $cropH);
        imagedestroy($maskImg);

        $dir = dirname($destFull);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $tmpFile = $destFull . '.tmp.' . getmypid();
        $ok = @imagepng($dst, $tmpFile, 6);
        imagedestroy($dst);

        if (!$ok || !is_file($tmpFile)) {
            @unlink($tmpFile);
            return false;
        }

        if (!@rename($tmpFile, $destFull)) {
            @unlink($destFull);
            if (!@rename($tmpFile, $destFull)) {
                @unlink($tmpFile);
                return false;
            }
        }

        // Bersihkan file badge hash lama agar direktori tetap rapi
        $keepBase = basename($destFull);
        foreach (@glob($dir . '/notif_badge_*.png') ?: [] as $oldFile) {
            if (basename($oldFile) !== $keepBase) {
                @unlink($oldFile);
            }
        }

        return true;
    }

    /**
     * Ambil path relatif badge siluet monokrom 96x96 untuk status bar atas perangkat
     */
    public static function getSystemBadgePath(): string
    {
        $file = self::resolveSystemLogoFile();
        if ($file !== null && function_exists('imagecreatetruecolor')) {
            $srcHash = substr(md5($file['rel'] . '|' . @filemtime($file['full']) . '|' . @filesize($file['full']) . '|mono-v1'), 0, 12);
            $badgeRel = 'public/uploads/settings/notif_badge_' . $srcHash . '.png';
            $badgeFull = BASE_PATH . '/' . $badgeRel;

            if (is_file($badgeFull) && filesize($badgeFull) > 0) {
                return '/' . $badgeRel;
            }
            if (self::generateMonochromeBadgePng($file['full'], $badgeFull)) {
                return '/' . $badgeRel;
            }
        }

        if (is_file(BASE_PATH . '/public/images/pwa/badge-96.png')) {
            return '/public/images/pwa/badge-96.png';
        }

        return self::getSystemLogoPath();
    }

    /**
     * Ambil URL lengkap badge siluet monokrom 96x96 untuk payload Web Push
     */
    public static function getSystemBadgeUrl(): string
    {
        $path = self::getSystemBadgePath();
        return function_exists('url') ? url(ltrim($path, '/')) : $path;
    }

    /**
     * Aktifkan & kirim notifikasi ke target akun + perangkat Web Push (dengan bunyi default)
     */
    public static function sendNotification(int $id): array
    {
        self::ensureSchema();
        $notif = self::findById($id);
        if (!$notif) {
            return ['success' => false, 'message' => 'Data notifikasi tidak ditemukan.'];
        }

        $now = date('Y-m-d H:i:s');
        $mulaiAt = $now;
        if (!empty($notif['mulai_at'])) {
            $existingMulaiTs = strtotime((string)$notif['mulai_at']);
            if ($existingMulaiTs !== false && $existingMulaiTs <= time()) {
                $mulaiAt = (string)$notif['mulai_at'];
            }
        }
        $updInit = [
            'status'   => 'aktif',
            'mulai_at' => $mulaiAt,
            'sent_at'  => $now,
        ];
        self::db()->update('pusat_notifikasi', $updInit, 'id = ?', [$id]);
        // Reset status baca ketika dikirim/dikirim ulang agar notifikasi muncul kembali ke target
        self::db()->query("UPDATE `pusat_notifikasi_reads` SET is_read = 0 WHERE notifikasi_id = ?", [$id]);
        $notif = array_merge($notif, $updInit);

        $targets = self::getMatchedTargetUsers($notif);

        $defaultUrl = (($notif['target_platform'] ?? 'both') === 'web') ? '/dashboard' : '/mobile/notifikasi';
        $targetLink = trim((string)($notif['link_url'] ?? ''));
        if ($targetLink === '') {
            $targetLink = function_exists('url') ? url(ltrim($defaultUrl, '/')) : $defaultUrl;
        } elseif (!preg_match('#^https?://#i', $targetLink) && function_exists('url')) {
            $targetLink = url(ltrim($targetLink, '/'));
        }

        $iconUrl = self::getSystemLogoUrl();
        $badgeUrl = self::getSystemBadgeUrl();
        $payload = [
            'title'       => (string)$notif['judul'],
            'body'        => (string)$notif['pesan'],
            'url'         => $targetLink,
            'tag'         => 'pusat-notif-' . $id,
            'notif_id'    => $id,
            'sent_at'     => $now,
            'platform'    => (string)($notif['target_platform'] ?? 'both'),
            'tipe'        => (string)$notif['tipe'],
            'pakai_suara' => !empty($notif['pakai_suara']),
            'icon'        => $iconUrl,
            'badge'       => $badgeUrl,
        ];

        $pushSent = 0;
        $pushFailed = 0;
        $totalDevices = 0;
        if (!empty($targets['user_ids']) || !empty($targets['pegawai_ids'])) {
            require_once BASE_PATH . '/core/WebPushService.php';
            $pushRes = WebPushService::sendBroadcastToTargets(
                $targets['user_ids'],
                $targets['pegawai_ids'],
                $payload,
                [
                    'topic'      => 'pusat_notifikasi_' . ($notif['tipe'] ?? 'push'),
                    'tanggal'    => date('Y-m-d'),
                    'slot_waktu' => date('H:i'),
                    'created_by' => $notif['created_by'] ?? null,
                ]
            );
            $pushSent = (int)($pushRes['sent'] ?? 0);
            $pushFailed = (int)($pushRes['failed'] ?? 0);
            $totalDevices = (int)($pushRes['total_devices'] ?? 0);
        }

        self::db()->update('pusat_notifikasi', [
            'sent_count'       => (int)$targets['total_users'],
            'push_device_sent' => $pushSent,
            'sent_at'          => $now,
        ], 'id = ?', [$id]);

        return [
            'success'       => true,
            'total_users'   => (int)$targets['total_users'],
            'push_sent'     => $pushSent,
            'push_failed'   => $pushFailed,
            'total_devices' => $totalDevices,
            'message'       => "Notifikasi berhasil dikirim ke {$targets['total_users']} akun target"
                . ($pushSent > 0 ? " (Web Push real-time terkirim ke {$pushSent} perangkat)." : ' (tampil instan di aplikasi saat dibuka/aktif).'),
        ];
    }

    /**
     * Petakan daftar pegawai_id -> seluruh users.id aktif yang terkait
     * (mendukung users.pegawai_id, email, username/NIY, nama lengkap, serta nomor WA).
     */
    public static function resolveUserIdsForPegawaiIds(array $pegawaiIds): array
    {
        $pIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
        if (empty($pIds)) {
            return [];
        }

        $matchedUserIds = [];
        $ph = implode(',', array_fill(0, count($pIds), '?'));

        try {
            // 1. Relasi langsung users.pegawai_id
            foreach (self::db()->findAll("SELECT id FROM `users` WHERE is_active = 1 AND pegawai_id IN ({$ph})", $pIds) as $ur) {
                $uid = (int)($ur['id'] ?? 0);
                if ($uid > 0) {
                    $matchedUserIds[$uid] = true;
                }
            }

            // 2. Fallback pemetaan via email, NIY/username, nama lengkap, dan no_wa (untuk akun yang users.pegawai_id masih NULL)
            $pegRows = self::db()->findAll("SELECT id, nama, gelar, email, niy, no_wa FROM `pegawai` WHERE id IN ({$ph})", $pIds);
            if (!empty($pegRows)) {
                $emails = [];
                $niys = [];
                $cleanNames = [];
                $phones = [];
                foreach ($pegRows as $pr) {
                    $em = strtolower(trim((string)($pr['email'] ?? '')));
                    if ($em !== '') {
                        $emails[$em] = true;
                    }
                    $niy = strtolower(trim((string)($pr['niy'] ?? '')));
                    if ($niy !== '') {
                        $niys[$niy] = true;
                    }
                    $rawNama = trim((string)($pr['nama'] ?? ''));
                    if ($rawNama !== '') {
                        $clean = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9\s]/', ' ', $rawNama)));
                        $clean = preg_replace('/\s+/', ' ', $clean);
                        if ($clean !== '') {
                            $cleanNames[$clean] = true;
                        }
                        // Nama tanpa gelar di belakang koma (jika tersimpan di kolom nama)
                        $noComma = trim(explode(',', $rawNama)[0]);
                        $cleanNoComma = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9\s]/', ' ', $noComma)));
                        $cleanNoComma = preg_replace('/\s+/', ' ', $cleanNoComma);
                        if ($cleanNoComma !== '') {
                            $cleanNames[$cleanNoComma] = true;
                        }
                    }
                    $wa = preg_replace('/\D+/', '', (string)($pr['no_wa'] ?? ''));
                    if (strlen($wa) >= 9) {
                        $phones[substr($wa, -9)] = true;
                    }
                }

                $hasPhoneCol = false;
                try {
                    $hasPhoneCol = (bool)self::db()->find("SHOW COLUMNS FROM `users` LIKE 'phone'");
                } catch (\Throwable $e) {}

                $userSelect = $hasPhoneCol
                    ? "SELECT id, username, email, full_name, phone FROM `users` WHERE is_active = 1"
                    : "SELECT id, username, email, full_name, '' AS phone FROM `users` WHERE is_active = 1";
                foreach (self::db()->findAll($userSelect) as $u) {
                    $uid = (int)($u['id'] ?? 0);
                    if ($uid <= 0 || isset($matchedUserIds[$uid])) {
                        continue;
                    }
                    $uEmail = strtolower(trim((string)($u['email'] ?? '')));
                    $uUser  = strtolower(trim((string)($u['username'] ?? '')));
                    if ($uEmail !== '' && isset($emails[$uEmail])) {
                        $matchedUserIds[$uid] = true;
                        continue;
                    }
                    if ($uUser !== '' && (isset($emails[$uUser]) || isset($niys[$uUser]))) {
                        $matchedUserIds[$uid] = true;
                        continue;
                    }
                    $uNameRaw = trim((string)($u['full_name'] ?? ''));
                    if ($uNameRaw !== '') {
                        $uClean = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9\s]/', ' ', $uNameRaw)));
                        $uClean = preg_replace('/\s+/', ' ', $uClean);
                        $uNoComma = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9\s]/', ' ', trim(explode(',', $uNameRaw)[0]))));
                        $uNoComma = preg_replace('/\s+/', ' ', $uNoComma);
                        if (($uClean !== '' && isset($cleanNames[$uClean])) || ($uNoComma !== '' && isset($cleanNames[$uNoComma]))) {
                            $matchedUserIds[$uid] = true;
                            continue;
                        }
                    }
                    if (!empty($phones)) {
                        $uPhone = preg_replace('/\D+/', '', (string)($u['phone'] ?? ''));
                        if (strlen($uPhone) >= 9 && isset($phones[substr($uPhone, -9)])) {
                            $matchedUserIds[$uid] = true;
                            continue;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('resolveUserIdsForPegawaiIds error: ' . $e->getMessage());
        }

        return array_keys($matchedUserIds);
    }

    /**
     * Kirim notifikasi personal real-time (Portal Web + Portal Mobile + Inbox Lonceng) ke user/pegawai tertentu
     */
    public static function sendPersonalNotification(array $userIds, array $pegawaiIds, array $data): array
    {
        self::ensureSchema();
        $uIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn($v) => $v > 0)));
        $pIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));

        // Otomatis petakan pegawai_id -> users.id agar notifikasi SELALU tersimpan di lonceng meski users.pegawai_id NULL
        if (!empty($pIds)) {
            $resolvedUids = self::resolveUserIdsForPegawaiIds($pIds);
            if (!empty($resolvedUids)) {
                $uIds = array_values(array_unique(array_merge($uIds, $resolvedUids)));
            }
        }

        // Opsi notify_admins: otomatis ikut sertakan seluruh akun Admin relevan (sesuai unit) agar selalu tampil di lonceng Admin
        if (!empty($data['notify_admins'])) {
            $adminTargets = self::getAdminUserIdsForUnit(
                isset($data['unit']) ? (string)$data['unit'] : null,
                is_array($data['admin_perm_slugs'] ?? null) ? $data['admin_perm_slugs'] : []
            );
            if (!empty($adminTargets['user_ids'])) {
                $uIds = array_values(array_unique(array_merge($uIds, $adminTargets['user_ids'])));
            }
            if (!empty($adminTargets['pegawai_ids'])) {
                $pIds = array_values(array_unique(array_merge($pIds, $adminTargets['pegawai_ids'])));
            }
        }

        $targetUnitsDb = 'ALL';
        $rawUnitSpec = trim((string)($data['target_units'] ?? ($data['unit'] ?? '')));
        if ($rawUnitSpec !== '' && strtoupper($rawUnitSpec) !== 'ALL') {
            $parsedU = self::parseUnitsList($rawUnitSpec);
            if (!empty($parsedU) && !in_array('ALL', $parsedU, true)) {
                $targetUnitsDb = implode(',', $parsedU);
            }
        }

        if (empty($uIds) && empty($pIds)) {
            return ['success' => false, 'notif_id' => 0, 'push_sent' => 0, 'message' => 'Tidak ada penerima target.'];
        }

        $now = date('Y-m-d H:i:s');
        $judul = mb_substr(trim((string)($data['judul'] ?? 'Pemberitahuan Portal BIP')), 0, 180);
        $pesan = trim((string)($data['pesan'] ?? ''));
        $rawLink = trim((string)($data['link_url'] ?? ''));
        if ($rawLink !== '' && !preg_match('#^https?://#i', $rawLink) && !preg_match('#^(javascript|data|vbscript):#i', $rawLink)) {
            $rawLink = '/' . ltrim($rawLink, '/');
        }
        $linkLabel = trim((string)($data['link_label'] ?? 'Buka Dokumen')) ?: 'Buka Dokumen';
        $rawPrioritas = (string)($data['prioritas'] ?? 'info');
        $prioritas = in_array($rawPrioritas, ['info', 'success', 'warning', 'urgent'], true)
            ? $rawPrioritas
            : 'info';
        $rawPlatform = (string)($data['target_platform'] ?? 'both');
        $targetPlatform = in_array($rawPlatform, ['both', 'web', 'mobile'], true)
            ? $rawPlatform
            : 'both';
        $topic = trim((string)($data['topic'] ?? 'personal_notif'));

        $notifId = 0;
        if (!empty($uIds)) {
            try {
                $notifId = (int)self::db()->insert('pusat_notifikasi', [
                    'judul'                => $judul,
                    'pesan'                => $pesan,
                    'link_url'             => $rawLink !== '' ? $rawLink : null,
                    'link_label'           => $linkLabel,
                    'tipe'                 => 'push',
                    'prioritas'            => $prioritas,
                    'target_platform'      => $targetPlatform,
                    'target_jenis_akun'    => 'users',
                    'target_role_ids'      => implode(',', $uIds),
                    'target_units'         => $targetUnitsDb,
                    'popup_interval_menit' => 5,
                    'pakai_suara'          => 1,
                    'status'               => 'aktif',
                    'mulai_at'             => $now,
                    'sent_at'              => $now,
                    'sent_count'           => count($uIds),
                    'created_by'           => !empty($data['created_by']) ? (int)$data['created_by'] : null,
                    'created_by_name'      => trim((string)($data['created_by_name'] ?? 'Sistem')) ?: 'Sistem',
                ]);
            } catch (\Throwable $e) {
                error_log('sendPersonalNotification insert error: ' . $e->getMessage());
            }
        }

        $targetLink = $rawLink;
        if ($targetLink === '') {
            $targetLink = function_exists('url') ? url('dashboard') : '/dashboard';
        } elseif (!preg_match('#^https?://#i', $targetLink) && function_exists('url')) {
            $targetLink = url(ltrim($targetLink, '/'));
        }

        $pushSent = 0;
        $pushFailed = 0;
        $payload = [
            'title'       => $judul,
            'body'        => $pesan,
            'url'         => $targetLink,
            'tag'         => $notifId > 0 ? ('pusat-notif-' . $notifId) : ($topic . '-' . time()),
            'notif_id'    => $notifId,
            'sent_at'     => $now,
            'platform'    => $targetPlatform,
            'tipe'        => 'push',
            'pakai_suara' => true,
            'icon'        => self::getSystemLogoUrl(),
            'badge'       => self::getSystemBadgeUrl(),
        ];
        $pushMeta = [
            'topic'      => $topic,
            'tanggal'    => date('Y-m-d'),
            'slot_waktu' => date('H:i'),
            'created_by' => $data['created_by'] ?? null,
        ];

        if (!empty($data['defer_web_push'])) {
            self::$deferredWebPushQueue[] = [
                'notif_id'    => $notifId,
                'user_ids'    => $uIds,
                'pegawai_ids' => $pIds,
                'payload'     => $payload,
                'meta'        => $pushMeta,
            ];
        } else {
            try {
                require_once BASE_PATH . '/core/WebPushService.php';
                $pushRes = WebPushService::sendBroadcastToTargets($uIds, $pIds, $payload, $pushMeta);
                $pushSent = (int)($pushRes['sent'] ?? 0);
                $pushFailed = (int)($pushRes['failed'] ?? 0);
                if ($notifId > 0 && $pushSent > 0) {
                    self::db()->update('pusat_notifikasi', ['push_device_sent' => $pushSent], 'id = ?', [$notifId]);
                }
            } catch (\Throwable $e) {
                error_log('sendPersonalNotification push error: ' . $e->getMessage());
            }
        }

        return [
            'success'     => true,
            'notif_id'    => $notifId,
            'sent_users'  => count($uIds),
            'push_sent'   => $pushSent,
            'push_failed' => $pushFailed,
        ];
    }

    /**
     * Kirim antrean WebPush yang ditunda setelah fastcgi_finish_request()
     * (Notifikasi Lonceng sudah tersimpan sinkron di pusat_notifikasi sebelum respons dikirim)
     */
    public static function flushDeferredWebPush(): void
    {
        if (empty(self::$deferredWebPushQueue)) {
            return;
        }
        $queue = self::$deferredWebPushQueue;
        self::$deferredWebPushQueue = [];

        try {
            require_once BASE_PATH . '/core/WebPushService.php';
            foreach ($queue as $job) {
                try {
                    $pushRes = WebPushService::sendBroadcastToTargets(
                        $job['user_ids'] ?? [],
                        $job['pegawai_ids'] ?? [],
                        $job['payload'] ?? [],
                        $job['meta'] ?? []
                    );
                    $sent = (int)($pushRes['sent'] ?? 0);
                    $nid  = (int)($job['notif_id'] ?? 0);
                    if ($nid > 0 && $sent > 0) {
                        self::db()->update('pusat_notifikasi', ['push_device_sent' => $sent], 'id = ?', [$nid]);
                    }
                } catch (\Throwable $eJob) {
                    error_log('flushDeferredWebPush job error: ' . $eJob->getMessage());
                }
            }
        } catch (\Throwable $e) {
            error_log('flushDeferredWebPush error: ' . $e->getMessage());
        }
    }

    /**
     * One-time backfill idempoten untuk pengajuan cuti Pending yang sempat gagal masuk lonceng sebelum fix target_platform
     */
    private static function syncMissingCutiBellNotificationsOnce(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('cuti_bell_backfill', 'v1')) {
            return;
        }
        try {
            $since = date('Y-m-d H:i:s', strtotime('-14 days'));
            $pendingRows = self::db()->findAll("
                SELECT cp.id, cp.nomor_pengajuan, cp.tanggal_mulai, cp.tanggal_selesai, cp.jumlah_hari, cp.alasan,
                       p.nama AS nama_pegawai, COALESCE(NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_tugas,
                       cj.nama_jenis
                FROM `cuti_pengajuan` cp
                INNER JOIN `pegawai` p ON p.id = cp.pegawai_id
                LEFT JOIN `cuti_jenis` cj ON cj.id = cp.jenis_cuti_id
                WHERE cp.status = 'Pending' AND cp.created_at >= ?
                ORDER BY cp.id DESC
                LIMIT 20
            ", [$since]);

            foreach ($pendingRows as $row) {
                $no = trim((string)($row['nomor_pengajuan'] ?? ('CT-' . $row['id'])));
                $nama = trim((string)($row['nama_pegawai'] ?? 'Pegawai'));
                $exists = self::db()->find(
                    "SELECT id FROM `pusat_notifikasi` WHERE (link_url LIKE '%kelola-cuti%' AND (pesan LIKE ? OR judul LIKE ?)) AND created_at >= ? LIMIT 1",
                    ['%' . $no . '%', '%' . $nama . '%', $since]
                );
                if ($exists) {
                    continue;
                }
                $jenis = trim((string)($row['nama_jenis'] ?? 'Cuti'));
                $tglDisp = !empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime((string)$row['tanggal_mulai'])) : '-';
                if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_mulai']) {
                    $tglDisp .= ' - ' . date('d/m/Y', strtotime((string)$row['tanggal_selesai']));
                }
                $alasan = mb_strimwidth(trim((string)($row['alasan'] ?? '')), 0, 100, '...');
                self::notifyAdmins([
                    'judul'           => "Perlu Approval Cuti: {$nama}",
                    'pesan'           => "[{$no}] {$nama} ({$row['unit_tugas']}) mengajukan {$jenis} ({$row['jumlah_hari']} hari: {$tglDisp}). Alasan: {$alasan}.",
                    'link_url'        => '/kelola-cuti?tab=approve',
                    'link_label'      => 'Proses Approval Cuti',
                    'prioritas'       => 'warning',
                    'target_platform' => 'both',
                    'topic'           => 'cuti_pegawai_approval',
                    'created_by_name' => $nama,
                    'defer_web_push'  => true,
                ], (string)$row['unit_tugas'], ['cuti.approve']);
            }
            self::$deferredWebPushQueue = [];
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('cuti_bell_backfill', 'v1');
            }
        } catch (\Throwable $e) {
            error_log('syncMissingCutiBellNotificationsOnce error: ' . $e->getMessage());
        }
    }

    /**
     * Ambil feed notifikasi aktif yang cocok untuk user & platform tertentu ('web' atau 'mobile')
     */
    public static function getFeedForUser(int $userId, string $platform = 'web'): array
    {
        self::ensureSchema();
        $platform = ($platform === 'mobile') ? 'mobile' : 'web';
        $profile = self::resolveUserProfile($userId);

        if (empty($profile['is_active'])) {
            return [
                'push_items'   => [],
                'popup_items'  => [],
                'inbox_items'  => [],
                'unread_count' => 0,
            ];
        }

        $now = date('Y-m-d H:i:s');
        $isAdminViewer = !empty($profile['is_admin']);
        if ($isAdminViewer) {
            self::syncMissingCutiBellNotificationsOnce();
            $rows = self::db()->findAll("
                SELECT n.*,
                       COALESCE(r.is_read, 0) AS is_read,
                       r.read_at,
                       r.clicked_at
                FROM `pusat_notifikasi` n
                LEFT JOIN `pusat_notifikasi_reads` r
                       ON r.notifikasi_id = n.id AND r.user_id = ?
                WHERE n.status = 'aktif'
                  AND (n.mulai_at IS NULL OR n.mulai_at <= ?)
                  AND (n.berakhir_at IS NULL OR n.berakhir_at >= ?)
                  AND n.target_platform IN ('both', ?)
                ORDER BY COALESCE(n.sent_at, n.created_at) DESC, n.id DESC
                LIMIT 160
            ", [$userId, $now, $now, $platform]);
        } else {
            $rows = self::db()->findAll("
                SELECT n.*,
                       COALESCE(r.is_read, 0) AS is_read,
                       r.read_at,
                       r.clicked_at
                FROM `pusat_notifikasi` n
                LEFT JOIN `pusat_notifikasi_reads` r
                       ON r.notifikasi_id = n.id AND r.user_id = ?
                WHERE n.status = 'aktif'
                  AND (n.mulai_at IS NULL OR n.mulai_at <= ?)
                  AND (n.berakhir_at IS NULL OR n.berakhir_at >= ?)
                  AND n.target_platform IN ('both', ?)
                  AND (
                      n.target_jenis_akun <> 'users'
                      OR FIND_IN_SET(?, REPLACE(COALESCE(n.target_role_ids, ''), ' ', '')) > 0
                  )
                ORDER BY COALESCE(n.sent_at, n.created_at) DESC, n.id DESC
                LIMIT 120
            ", [$userId, $now, $now, $platform, (string)$userId]);
        }

        $pushItems = [];
        $popupItems = [];
        $unreadInbox = [];
        $readInbox = [];
        $unreadCount = 0;

        foreach ($rows as $row) {
            if (!self::doesNotificationMatchUser($row, $profile, $platform)) {
                continue;
            }

            $isRead = !empty($row['is_read']);
            if (!$isRead) {
                $unreadCount++;
            }

            $rawLink = trim((string)($row['link_url'] ?? ''));
            $rawLabel = trim((string)($row['link_label'] ?? ''));
            // Migrasi otomatis tautan lama notifikasi Perbaikan Absen (/dashboard -> /kelola-absen-pegawai?tab=perbaikan)
            if (
                in_array(strtolower(trim($rawLink, '/')), ['dashboard', ''], true)
                && stripos((string)($row['judul'] ?? ''), 'Perbaikan Absen Baru') !== false
            ) {
                $rawLink = '/kelola-absen-pegawai?tab=perbaikan';
                if ($rawLabel === '' || stripos($rawLabel, 'Dashboard') !== false) {
                    $rawLabel = 'Lihat & Proses Perbaikan';
                }
            }
            $resolvedLink = '';
            if ($rawLink !== '') {
                if (preg_match('#^https?://#i', $rawLink)) {
                    $resolvedLink = $rawLink;
                } elseif (!preg_match('#^(javascript|data|vbscript):#i', $rawLink)) {
                    $cleanPath = ltrim($rawLink, '/');
                    $resolvedLink = function_exists('url') ? url($cleanPath) : ('/' . $cleanPath);
                }
            }

            $sentAtStr = (string)($row['sent_at'] ?? $row['created_at']);
            $sentTs = $sentAtStr !== '' ? strtotime($sentAtStr) : false;
            $ageSeconds = $sentTs !== false ? max(0, time() - (int)$sentTs) : 0;

            $item = [
                'id'                   => (int)$row['id'],
                'judul'                => (string)$row['judul'],
                'pesan'                => (string)$row['pesan'],
                'link_url'             => $resolvedLink,
                'link_label'           => $rawLabel !== '' ? $rawLabel : 'Buka Tautan',
                'tipe'                 => (string)$row['tipe'],
                'prioritas'            => (string)($row['prioritas'] ?? 'info'),
                'popup_interval_menit' => max(1, (int)($row['popup_interval_menit'] ?? 5)),
                'pakai_suara'          => !empty($row['pakai_suara']),
                'target_units'         => (string)($row['target_units'] ?? 'ALL'),
                'created_by_name'      => (string)($row['created_by_name'] ?? 'Admin'),
                'sent_at'              => $sentAtStr,
                'age_seconds'          => $ageSeconds,
                'push_device_sent'     => (int)($row['push_device_sent'] ?? 0),
                'time_ago'             => self::formatTimeAgo($sentAtStr),
                'is_read'              => $isRead,
            ];

            if (!$isRead) {
                if (count($unreadInbox) < 30) {
                    $unreadInbox[] = $item;
                }
            } elseif (count($readInbox) < 30) {
                $readInbox[] = $item;
            }
            if ($item['tipe'] === 'push' && count($pushItems) < 20) {
                $pushItems[] = $item;
            }
            if ($item['tipe'] === 'popup' && count($popupItems) < 10) {
                $popupItems[] = $item;
            }
        }

        // Prioritaskan notifikasi belum dibaca agar selalu tampil di lonceng, diikuti riwayat terbaru (maks 30 item)
        $inboxItems = array_slice(array_merge($unreadInbox, $readInbox), 0, 30);

        return [
            'push_items'   => $pushItems,
            'popup_items'  => $popupItems,
            'inbox_items'  => $inboxItems,
            'unread_count' => $unreadCount,
        ];
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca (atau SELURUH notifikasi aktif yang belum dibaca milik user tanpa batas 30 item)
     */
    public static function markRead(int $userId, ?int $notifikasiId, string $platform = 'web', bool $isClick = false): bool
    {
        self::ensureSchema();
        $platform = ($platform === 'mobile') ? 'mobile' : 'web';
        $now = date('Y-m-d H:i:s');

        if ($notifikasiId !== null && $notifikasiId > 0) {
            self::db()->query("
                INSERT INTO `pusat_notifikasi_reads` (notifikasi_id, user_id, platform, is_read, read_at, clicked_at)
                VALUES (?, ?, ?, 1, ?, ?)
                ON DUPLICATE KEY UPDATE
                    platform = VALUES(platform),
                    is_read = 1,
                    read_at = COALESCE(read_at, VALUES(read_at)),
                    clicked_at = IF(? = 1, ?, clicked_at)
            ", [
                $notifikasiId,
                $userId,
                $platform,
                $now,
                $isClick ? $now : null,
                $isClick ? 1 : 0,
                $now,
            ]);
            return true;
        }

        // Tandai SEMUA notifikasi aktif yang belum dibaca oleh user ini (tidak dibatasi 30 item inbox!)
        $profile = self::resolveUserProfile($userId);
        if (empty($profile['is_active'])) {
            return true;
        }

        $isAdminViewer = !empty($profile['is_admin']);
        if ($isAdminViewer) {
            $unreadRows = self::db()->findAll("
                SELECT n.*
                FROM `pusat_notifikasi` n
                LEFT JOIN `pusat_notifikasi_reads` r
                       ON r.notifikasi_id = n.id AND r.user_id = ?
                WHERE n.status = 'aktif'
                  AND (n.mulai_at IS NULL OR n.mulai_at <= ?)
                  AND (n.berakhir_at IS NULL OR n.berakhir_at >= ?)
                  AND COALESCE(r.is_read, 0) = 0
                ORDER BY n.id DESC
            ", [$userId, $now, $now]);
        } else {
            $unreadRows = self::db()->findAll("
                SELECT n.*
                FROM `pusat_notifikasi` n
                LEFT JOIN `pusat_notifikasi_reads` r
                       ON r.notifikasi_id = n.id AND r.user_id = ?
                WHERE n.status = 'aktif'
                  AND (n.mulai_at IS NULL OR n.mulai_at <= ?)
                  AND (n.berakhir_at IS NULL OR n.berakhir_at >= ?)
                  AND COALESCE(r.is_read, 0) = 0
                  AND (
                      n.target_jenis_akun <> 'users'
                      OR FIND_IN_SET(?, REPLACE(COALESCE(n.target_role_ids, ''), ' ', '')) > 0
                  )
                ORDER BY n.id DESC
            ", [$userId, $now, $now, (string)$userId]);
        }

        if (empty($unreadRows)) {
            return true;
        }

        $stmt = self::db()->getConnection()->prepare("
            INSERT INTO `pusat_notifikasi_reads` (notifikasi_id, user_id, platform, is_read, read_at)
            VALUES (?, ?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE
                platform = VALUES(platform),
                is_read = 1,
                read_at = COALESCE(read_at, VALUES(read_at))
        ");
        foreach ($unreadRows as $row) {
            $rowPlatform = ((string)($row['target_platform'] ?? 'both') === 'mobile') ? 'mobile' : 'web';
            $matches = self::doesNotificationMatchUser($row, $profile, $platform)
                || ($rowPlatform !== $platform && self::doesNotificationMatchUser($row, $profile, $rowPlatform));
            if ($matches) {
                $stmt->execute([(int)$row['id'], $userId, $platform, $now]);
            }
        }
        return true;
    }

    public static function formatTimeAgo(?string $datetime): string
    {
        if (empty($datetime)) {
            return 'Baru saja';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Baru saja';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' menit lalu';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' jam lalu';
        }
        if ($diff < 604800) {
            return floor($diff / 86400) . ' hari lalu';
        }
        return date('d/m/Y H:i', $ts);
    }
}
