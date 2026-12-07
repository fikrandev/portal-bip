<?php
/**
 * PembayaranSiswaModel - Modul Pembayaran Siswa (Group Keuangan)
 * Portal BIP
 *
 * Fitur:
 * - Registrasi otomatis modul & permission RBAC pada Group Keuangan
 * - Master ID Pembayaran & Kontak WA (Full Import dari Keuangan)
 * - Batch Broadcast Tagihan dengan Import Excel (no, id_pembayaran, text_1..text_5 + no_wa opsional)
 * - Template Broadcast fleksibel dengan toggle pilih text_1..text_5 yang ingin ditampilkan
 */

require_once BASE_PATH . '/modules/pembayaran-siswa/services/PembayaranWaService.php';

class PembayaranSiswaModel
{
    private static bool $initialized = false;

    public const DEFAULT_TEMPLATE = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nYth. Bapak/Ibu Orang Tua/Wali Murid\nID Pembayaran: *{id_pembayaran}*\n\nBerikut informasi tagihan pembayaran sekolah:\n{text_1}\n{text_2}\n{text_3}\n{text_4}\n{text_5}\n\nTerima kasih atas perhatian dan kerja samanya.\nWassalamu'alaikum Warahmatullahi Wabarakatuh.";

    private static function db(): Database
    {
        return Database::getInstance();
    }

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        PembayaranWaService::ensureSchema();

        try {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pembayaran_siswa_master` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_pembayaran` VARCHAR(100) NOT NULL,
                    `nama_siswa` VARCHAR(160) DEFAULT NULL,
                    `unit` VARCHAR(40) DEFAULT NULL,
                    `kelas` VARCHAR(100) DEFAULT NULL,
                    `no_wa` VARCHAR(35) DEFAULT NULL,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_psm_id_pembayaran` (`id_pembayaran`),
                    KEY `idx_psm_nama` (`nama_siswa`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pembayaran_broadcast_batch` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kode_batch` VARCHAR(60) NOT NULL,
                    `nama_batch` VARCHAR(180) NOT NULL,
                    `periode_label` VARCHAR(80) DEFAULT NULL,
                    `template_pesan` TEXT NOT NULL,
                    `active_fields_json` VARCHAR(255) NOT NULL DEFAULT '[\"text_1\",\"text_2\",\"text_3\",\"text_4\",\"text_5\"]',
                    `field_labels_json` TEXT DEFAULT NULL,
                    `total_rows` INT(11) NOT NULL DEFAULT 0,
                    `sent_count` INT(11) NOT NULL DEFAULT 0,
                    `failed_count` INT(11) NOT NULL DEFAULT 0,
                    `created_by` BIGINT UNSIGNED DEFAULT NULL,
                    `created_by_name` VARCHAR(120) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pbb_kode` (`kode_batch`),
                    KEY `idx_pbb_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pembayaran_broadcast_items` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `batch_id` BIGINT UNSIGNED NOT NULL,
                    `no_urut` INT(11) NOT NULL DEFAULT 1,
                    `id_pembayaran` VARCHAR(100) NOT NULL,
                    `nama_siswa` VARCHAR(160) DEFAULT NULL,
                    `kelas` VARCHAR(100) DEFAULT NULL,
                    `no_wa` VARCHAR(35) DEFAULT NULL,
                    `text_1` TEXT DEFAULT NULL,
                    `text_2` TEXT DEFAULT NULL,
                    `text_3` TEXT DEFAULT NULL,
                    `text_4` TEXT DEFAULT NULL,
                    `text_5` TEXT DEFAULT NULL,
                    `status` ENUM('pending','sent','failed','no_phone') NOT NULL DEFAULT 'pending',
                    `last_message` TEXT DEFAULT NULL,
                    `last_error` VARCHAR(255) DEFAULT NULL,
                    `sent_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pbi_batch` (`batch_id`, `status`),
                    KEY `idx_pbi_id_pembayaran` (`id_pembayaran`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            error_log('PembayaranSiswaModel::init schema error: ' . $e->getMessage());
        }

        self::ensureModuleAndPermissions();
    }

    public static function ensureModuleAndPermissions(): void
    {
        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" /></svg>';

            $modRow = self::db()->find("SELECT id, module_group, route, is_active FROM `modules` WHERE slug = 'pembayaran-siswa' LIMIT 1");
            if (!$modRow) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
                ", [
                    'Pembayaran Siswa',
                    'pembayaran-siswa',
                    'Dashboard pembayaran siswa, broadcast tagihan berbasis import Excel (id_pembayaran & text_1 s/d text_5), dan server WA Gateway khusus Keuangan.',
                    'Keuangan',
                    $iconSvg,
                    '#0284C7',
                    '/pembayaran-siswa',
                    66,
                ]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$modRow['id'];
                if (($modRow['module_group'] ?? '') !== 'Keuangan' || ($modRow['route'] ?? '') !== '/pembayaran-siswa' || (int)($modRow['is_active'] ?? 0) !== 1) {
                    self::db()->query("UPDATE `modules` SET `module_group` = 'Keuangan', `route` = '/pembayaran-siswa', `is_active` = 1, `updated_at` = NOW() WHERE id = ?", [$modId]);
                }
            }

            $perms = [
                ['pembayaran_siswa.view', 'Lihat Pembayaran Siswa', 'Melihat dashboard pembayaran siswa, daftar tagihan, dan status WA Gateway Keuangan'],
                ['pembayaran_siswa.create', 'Import Excel Tagihan & Master ID', 'Mengimport Excel tagihan dan mengelola Master ID Pembayaran Keuangan'],
                ['pembayaran_siswa.update', 'Atur Template & WA Gateway Keuangan', 'Mengubah template broadcast dan konfigurasi WA Gateway khusus Keuangan'],
                ['pembayaran_siswa.broadcast', 'Kirim Broadcast Tagihan WA', 'Mengirim broadcast tagihan pembayaran siswa via WA Gateway Keuangan'],
                ['pembayaran_siswa.delete', 'Hapus Data Broadcast Tagihan', 'Menghapus batch tagihan atau master ID pembayaran'],
            ];

            $hasMp = !empty($pdo->query("SHOW TABLES LIKE 'module_permissions'")->fetchAll());
            $adminRoleIds = $pdo->query("SELECT id FROM `roles` WHERE LOWER(name) LIKE '%admin%' OR LOWER(name) IN ('operator','keuangan','bendahara') OR LOWER(name) LIKE '%keuangan%' OR LOWER(name) LIKE '%bendahara%' OR LOWER(slug) IN ('super_admin','super-admin','admin','operator','keuangan','bendahara')")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($perms as [$slug, $name, $desc]) {
                $pRow = self::db()->find("SELECT id FROM `permissions` WHERE slug = ? LIMIT 1", [$slug]);
                if (!$pRow) {
                    self::db()->query(
                        "INSERT INTO `permissions` (`name`, `slug`, `description`, `module_id`, `created_at`) VALUES (?, ?, ?, ?, NOW())",
                        [$name, $slug, $desc, $modId]
                    );
                    $permId = (int)self::db()->lastInsertId();
                } else {
                    $permId = (int)$pRow['id'];
                }

                if ($hasMp && $modId > 0 && $permId > 0) {
                    self::db()->query("INSERT IGNORE INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$modId, $permId]);
                }
                foreach ($adminRoleIds as $rid) {
                    self::db()->query(
                        "INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`, `granted_at`) VALUES (?, ?, NOW())",
                        [(int)$rid, $permId]
                    );
                }
            }

            if (class_exists('RBAC') && method_exists('RBAC', 'clearCache')) {
                RBAC::clearCache();
            }
        } catch (Throwable $e) {
            error_log('PembayaranSiswaModel::ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    // ══════════ DASHBOARD SUMMARY ══════════

    public static function getDashboardData(): array
    {
        self::init();
        $totalMaster = (int)(self::db()->find("SELECT COUNT(*) c FROM `pembayaran_siswa_master`")['c'] ?? 0);
        $masterWithWa = (int)(self::db()->find("SELECT COUNT(*) c FROM `pembayaran_siswa_master` WHERE NULLIF(TRIM(no_wa), '') IS NOT NULL")['c'] ?? 0);
        $totalBatch = (int)(self::db()->find("SELECT COUNT(*) c FROM `pembayaran_broadcast_batch`")['c'] ?? 0);

        $itemStats = self::db()->find("
            SELECT COUNT(*) AS total_items,
                   SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_items,
                   SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_items,
                   SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_items,
                   SUM(CASE WHEN status = 'no_phone' THEN 1 ELSE 0 END) AS no_phone_items
            FROM `pembayaran_broadcast_items`
        ") ?: [];

        $recentBatches = self::getBatchList(6);
        $waConn = PembayaranWaService::checkConnection();

        return [
            'total_master'   => $totalMaster,
            'master_with_wa' => $masterWithWa,
            'total_batch'    => $totalBatch,
            'total_items'    => (int)($itemStats['total_items'] ?? 0),
            'sent_items'     => (int)($itemStats['sent_items'] ?? 0),
            'pending_items'  => (int)($itemStats['pending_items'] ?? 0),
            'failed_items'   => (int)($itemStats['failed_items'] ?? 0),
            'no_phone_items' => (int)($itemStats['no_phone_items'] ?? 0),
            'recent_batches' => $recentBatches,
            'wa_connection'  => $waConn,
        ];
    }

    // ══════════ MASTER ID PEMBAYARAN KEUANGAN ══════════

    public static function getMasterList(?string $search = null, int $limit = 150): array
    {
        self::init();
        $where = ['1=1'];
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = "(id_pembayaran LIKE ? OR nama_siswa LIKE ? OR kelas LIKE ? OR no_wa LIKE ?)";
            $params = [$term, $term, $term, $term];
        }
        return self::db()->findAll(
            "SELECT * FROM `pembayaran_siswa_master` WHERE " . implode(' AND ', $where) . " ORDER BY id DESC LIMIT {$limit}",
            $params
        );
    }

    public static function saveMasterSingle(array $data): int
    {
        self::init();
        $idPay = trim((string)($data['id_pembayaran'] ?? ''));
        if ($idPay === '') {
            throw new InvalidArgumentException('ID Pembayaran wajib diisi.');
        }
        $nama = trim((string)($data['nama_siswa'] ?? '')) ?: null;
        $unit = trim((string)($data['unit'] ?? '')) ?: null;
        $kelas = trim((string)($data['kelas'] ?? '')) ?: null;
        $noWaRaw = trim((string)($data['no_wa'] ?? ''));
        $noWa = $noWaRaw !== '' ? (PembayaranWaService::formatPhone($noWaRaw) ?: $noWaRaw) : null;
        $cat = trim((string)($data['catatan'] ?? '')) ?: null;

        self::db()->query("
            INSERT INTO `pembayaran_siswa_master` (id_pembayaran, nama_siswa, unit, kelas, no_wa, catatan)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                nama_siswa = COALESCE(NULLIF(VALUES(nama_siswa), ''), nama_siswa),
                unit = COALESCE(NULLIF(VALUES(unit), ''), unit),
                kelas = COALESCE(NULLIF(VALUES(kelas), ''), kelas),
                no_wa = COALESCE(NULLIF(VALUES(no_wa), ''), no_wa),
                catatan = COALESCE(NULLIF(VALUES(catatan), ''), catatan),
                updated_at = NOW()
        ", [$idPay, $nama, $unit, $kelas, $noWa, $cat]);

        if ($noWa !== null) {
            self::backfillItemsPhoneFromMaster($idPay, $noWa, $nama, $kelas);
        }
        return (int)self::db()->lastInsertId();
    }

    public static function deleteMaster(int $id): void
    {
        self::init();
        self::db()->query("DELETE FROM `pembayaran_siswa_master` WHERE id = ?", [$id]);
    }

    private static function backfillItemsPhoneFromMaster(string $idPembayaran, string $noWa, ?string $nama, ?string $kelas): void
    {
        try {
            self::db()->query("
                UPDATE `pembayaran_broadcast_items`
                SET no_wa = ?,
                    nama_siswa = COALESCE(NULLIF(nama_siswa, ''), ?),
                    kelas = COALESCE(NULLIF(kelas, ''), ?),
                    status = CASE WHEN status = 'no_phone' THEN 'pending' ELSE status END,
                    updated_at = NOW()
                WHERE id_pembayaran = ? AND (no_wa IS NULL OR TRIM(no_wa) = '')
            ", [$noWa, $nama, $kelas, $idPembayaran]);
        } catch (Throwable $e) {}
    }

    /**
     * Import Excel Master ID Pembayaran & No WA (Full dari Keuangan)
     */
    public static function importMasterExcel(array $file): array
    {
        self::init();
        $parsed = ExcelHelper::parseUpload($file);
        $rows = $parsed['rows'] ?? [];
        if (empty($rows)) {
            throw new RuntimeException('File Excel kosong atau tidak memiliki baris data.');
        }

        $imported = 0;
        $skipped = 0;

        $pdo = self::db()->getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO `pembayaran_siswa_master` (id_pembayaran, nama_siswa, unit, kelas, no_wa)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                nama_siswa = COALESCE(NULLIF(VALUES(nama_siswa), ''), nama_siswa),
                unit = COALESCE(NULLIF(VALUES(unit), ''), unit),
                kelas = COALESCE(NULLIF(VALUES(kelas), ''), kelas),
                no_wa = COALESCE(NULLIF(VALUES(no_wa), ''), no_wa),
                updated_at = NOW()
        ");

        foreach ($rows as $row) {
            $norm = self::normalizeRowKeys($row);
            $idPay = self::pickCol($norm, ['id_pembayaran', 'idpembayaran', 'id_bayar', 'idbayar', 'va', 'no_va', 'nova', 'nis', 'id']);
            if ($idPay === '') {
                $skipped++;
                continue;
            }
            $nama = self::pickCol($norm, ['nama_siswa', 'namasiswa', 'nama', 'siswa', 'nama_lengkap']) ?: null;
            $unit = self::pickCol($norm, ['unit', 'jenjang', 'sekolah']) ?: null;
            $kelas = self::pickCol($norm, ['kelas', 'rombel']) ?: null;
            $rawWa = self::pickCol($norm, ['no_wa', 'nowa', 'wa', 'whatsapp', 'no_hp', 'nohp', 'hp', 'telepon', 'telp', 'phone']);
            $noWa = $rawWa !== '' ? (PembayaranWaService::formatPhone($rawWa) ?: $rawWa) : null;

            $stmt->execute([$idPay, $nama, $unit, $kelas, $noWa]);
            if ($noWa !== null) {
                self::backfillItemsPhoneFromMaster($idPay, $noWa, $nama, $kelas);
            }
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    // ══════════ BATCH & ITEMS BROADCAST TAGIHAN ══════════

    public static function getBatchList(int $limit = 30): array
    {
        self::init();
        return self::db()->findAll("
            SELECT b.*,
                   COALESCE(s.real_total, b.total_rows) AS real_total,
                   COALESCE(s.real_sent, 0) AS real_sent,
                   COALESCE(s.real_failed, 0) AS real_failed,
                   COALESCE(s.real_pending, 0) AS real_pending,
                   COALESCE(s.real_no_phone, 0) AS real_no_phone
            FROM `pembayaran_broadcast_batch` b
            LEFT JOIN (
                SELECT batch_id,
                       COUNT(*) AS real_total,
                       SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS real_sent,
                       SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS real_failed,
                       SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS real_pending,
                       SUM(CASE WHEN status = 'no_phone' THEN 1 ELSE 0 END) AS real_no_phone
                FROM `pembayaran_broadcast_items`
                GROUP BY batch_id
            ) s ON s.batch_id = b.id
            ORDER BY b.id DESC
            LIMIT {$limit}
        ");
    }

    public static function getBatchById(int $id): ?array
    {
        self::init();
        $row = self::db()->find("SELECT * FROM `pembayaran_broadcast_batch` WHERE id = ? LIMIT 1", [$id]);
        if (!$row) return null;
        $af = json_decode((string)($row['active_fields_json'] ?? '[]'), true);
        $row['active_fields'] = is_array($af) ? $af : ['text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
        $fl = json_decode((string)($row['field_labels_json'] ?? '{}'), true);
        $row['field_labels'] = is_array($fl) ? $fl : [];
        return $row;
    }

    public static function getBatchItems(int $batchId, ?string $statusFilter = null, ?string $search = null): array
    {
        self::init();
        $where = ['batch_id = ?'];
        $params = [$batchId];
        if ($statusFilter !== null && in_array($statusFilter, ['pending', 'sent', 'failed', 'no_phone'], true)) {
            $where[] = 'status = ?';
            $params[] = $statusFilter;
        }
        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(id_pembayaran LIKE ? OR nama_siswa LIKE ? OR no_wa LIKE ? OR text_1 LIKE ? OR text_2 LIKE ?)';
            array_push($params, $term, $term, $term, $term, $term);
        }
        return self::db()->findAll(
            "SELECT * FROM `pembayaran_broadcast_items` WHERE " . implode(' AND ', $where) . " ORDER BY no_urut ASC, id ASC",
            $params
        );
    }

    public static function getItemById(int $itemId): ?array
    {
        self::init();
        $row = self::db()->find("SELECT * FROM `pembayaran_broadcast_items` WHERE id = ? LIMIT 1", [$itemId]);
        return $row ?: null;
    }

    public static function updateItemPhone(int $itemId, string $noWa, ?string $namaSiswa = null): bool
    {
        self::init();
        $item = self::getItemById($itemId);
        if (!$item) return false;
        $formatted = PembayaranWaService::formatPhone($noWa);
        if ($formatted === '') {
            throw new InvalidArgumentException('Nomor WhatsApp tidak valid.');
        }

        $newNama = ($namaSiswa !== null && trim($namaSiswa) !== '') ? trim($namaSiswa) : $item['nama_siswa'];
        self::db()->query("
            UPDATE `pembayaran_broadcast_items`
            SET no_wa = ?, nama_siswa = ?, status = CASE WHEN status = 'no_phone' THEN 'pending' ELSE status END, updated_at = NOW()
            WHERE id = ?
        ", [$formatted, $newNama, $itemId]);

        // Simpan juga ke Master ID Pembayaran Keuangan agar import bulan depan otomatis terisi
        self::saveMasterSingle([
            'id_pembayaran' => $item['id_pembayaran'],
            'nama_siswa'    => $newNama,
            'kelas'         => $item['kelas'],
            'no_wa'         => $formatted,
        ]);
        return true;
    }

    public static function updateBatchTemplate(int $batchId, string $template, array $activeFields, array $fieldLabels = []): bool
    {
        self::init();
        $allowed = ['text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
        $cleanFields = array_values(array_intersect($allowed, array_map('strval', $activeFields)));
        $cleanLabels = [];
        foreach ($allowed as $f) {
            $lbl = trim((string)($fieldLabels[$f] ?? ''));
            if ($lbl !== '') {
                $cleanLabels[$f] = mb_substr($lbl, 0, 60);
            }
        }

        self::db()->query("
            UPDATE `pembayaran_broadcast_batch`
            SET template_pesan = ?, active_fields_json = ?, field_labels_json = ?, updated_at = NOW()
            WHERE id = ?
        ", [
            trim($template) !== '' ? trim($template) : self::DEFAULT_TEMPLATE,
            json_encode($cleanFields, JSON_UNESCAPED_UNICODE),
            json_encode($cleanLabels, JSON_UNESCAPED_UNICODE),
            $batchId,
        ]);
        return true;
    }

    public static function deleteBatch(int $batchId): void
    {
        self::init();
        self::db()->query("DELETE FROM `pembayaran_broadcast_items` WHERE batch_id = ?", [$batchId]);
        self::db()->query("DELETE FROM `pembayaran_broadcast_batch` WHERE id = ?", [$batchId]);
    }

    public static function recountBatchStats(int $batchId): void
    {
        try {
            $row = self::db()->find("
                SELECT COUNT(*) AS total_rows,
                       SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_count,
                       SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_count
                FROM `pembayaran_broadcast_items`
                WHERE batch_id = ?
            ", [$batchId]);
            if ($row) {
                self::db()->query("
                    UPDATE `pembayaran_broadcast_batch`
                    SET total_rows = ?, sent_count = ?, failed_count = ?, updated_at = NOW()
                    WHERE id = ?
                ", [(int)$row['total_rows'], (int)$row['sent_count'], (int)$row['failed_count'], $batchId]);
            }
        } catch (Throwable $e) {}
    }

    /**
     * Import Excel Broadcast Tagihan
     * Format kolom: no, id_pembayaran, text_1, text_2, text_3, text_4, text_5 (plus opsional no_wa, nama_siswa, kelas)
     */
    public static function importBroadcastExcel(array $file, string $namaBatch, string $periodeLabel = '', ?int $userId = null, string $userName = 'Admin'): array
    {
        self::init();
        $parsed = ExcelHelper::parseUpload($file);
        $rows = $parsed['rows'] ?? [];
        if (empty($rows)) {
            throw new RuntimeException('File Excel kosong atau tidak ditemukan baris data.');
        }

        // Muat Master ID Pembayaran Keuangan & fallback Siswa (NIS/NISN)
        $masterMap = [];
        foreach (self::db()->findAll("SELECT id_pembayaran, nama_siswa, kelas, no_wa FROM `pembayaran_siswa_master`") as $m) {
            $masterMap[strtolower(trim((string)$m['id_pembayaran']))] = $m;
        }
        $siswaFallback = [];
        try {
            foreach (self::db()->findAll("SELECT nis, nisn, id_siswa, COALESCE(NULLIF(TRIM(nama_lengkap),''), TRIM(nama)) AS nama_siswa, kelas, no_hp, telepon FROM `siswa` WHERE is_active = 1") as $sr) {
                $hp = PembayaranWaService::formatPhone((string)($sr['no_hp'] ?? '')) ?: PembayaranWaService::formatPhone((string)($sr['telepon'] ?? ''));
                $info = ['nama_siswa' => $sr['nama_siswa'], 'kelas' => $sr['kelas'], 'no_wa' => $hp];
                foreach (['nis', 'nisn', 'id_siswa'] as $k) {
                    $v = strtolower(trim((string)($sr[$k] ?? '')));
                    if ($v !== '') $siswaFallback[$v] = $info;
                }
            }
        } catch (Throwable $e) {}

        $kode = 'TAG-' . date('Ymd-His') . '-' . random_int(10, 99);
        $namaBatchClean = trim($namaBatch) !== '' ? mb_substr(trim($namaBatch), 0, 180) : ('Broadcast Tagihan ' . date('d/m/Y H:i'));
        $periodeClean = trim($periodeLabel) !== '' ? mb_substr(trim($periodeLabel), 0, 80) : date('F Y');

        $pdo = self::db()->getConnection();
        $startedTx = false;
        $inserted = 0;
        $withPhone = 0;
        $noPhone = 0;
        $filledFields = [];

        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedTx = true;
            }

            $batchId = (int)self::db()->insert('pembayaran_broadcast_batch', [
                'kode_batch'         => $kode,
                'nama_batch'         => $namaBatchClean,
                'periode_label'      => $periodeClean,
                'template_pesan'     => self::DEFAULT_TEMPLATE,
                'active_fields_json' => json_encode(['text_1', 'text_2', 'text_3', 'text_4', 'text_5']),
                'created_by'         => $userId,
                'created_by_name'    => $userName,
            ]);

            $stmtItem = $pdo->prepare("
                INSERT INTO `pembayaran_broadcast_items`
                    (batch_id, no_urut, id_pembayaran, nama_siswa, kelas, no_wa, text_1, text_2, text_3, text_4, text_5, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtMasterUpsert = $pdo->prepare("
                INSERT INTO `pembayaran_siswa_master` (id_pembayaran, nama_siswa, kelas, no_wa)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    nama_siswa = COALESCE(NULLIF(VALUES(nama_siswa), ''), nama_siswa),
                    kelas = COALESCE(NULLIF(VALUES(kelas), ''), kelas),
                    no_wa = COALESCE(NULLIF(VALUES(no_wa), ''), no_wa),
                    updated_at = NOW()
            ");

            $seq = 1;
            foreach ($rows as $row) {
                $norm = self::normalizeRowKeys($row);
                $rawArr = is_array($row['_raw'] ?? null) ? $row['_raw'] : [];

                $idPay = self::pickCol($norm, ['id_pembayaran', 'idpembayaran', 'id_bayar', 'idbayar', 'va', 'no_va', 'nova']);
                if ($idPay === '' && isset($rawArr[1]) && trim((string)$rawArr[1]) !== '') {
                    $idPay = trim((string)$rawArr[1]);
                }
                if ($idPay === '') {
                    continue;
                }

                $noRaw = self::pickCol($norm, ['no', 'nomor', 'no_urut']);
                $noUrut = is_numeric($noRaw) ? (int)$noRaw : $seq;

                $excelWa = self::pickCol($norm, ['no_wa', 'nowa', 'wa', 'whatsapp', 'no_hp', 'nohp', 'hp', 'telepon', 'telp', 'phone']);
                $excelNama = self::pickCol($norm, ['nama_siswa', 'namasiswa', 'nama', 'siswa', 'nama_lengkap']);
                $excelKelas = self::pickCol($norm, ['kelas', 'rombel']);

                $t1 = self::pickCol($norm, ['text_1', 'text1', 'teks_1', 'teks1']);
                $t2 = self::pickCol($norm, ['text_2', 'text2', 'teks_2', 'teks2']);
                $t3 = self::pickCol($norm, ['text_3', 'text3', 'teks_3', 'teks3']);
                $t4 = self::pickCol($norm, ['text_4', 'text4', 'teks_4', 'teks4']);
                $t5 = self::pickCol($norm, ['text_5', 'text5', 'teks_5', 'teks5']);

                // Jika header memakai format standar no, id_pembayaran, text_1..text_5 tetapi nama kolom sedikit berbeda, fallback posisi
                if ($t1 === '' && $t2 === '' && $t3 === '' && $t4 === '' && $t5 === '' && count($rawArr) >= 3) {
                    $t1 = trim((string)($rawArr[2] ?? ''));
                    $t2 = trim((string)($rawArr[3] ?? ''));
                    $t3 = trim((string)($rawArr[4] ?? ''));
                    $t4 = trim((string)($rawArr[5] ?? ''));
                    $t5 = trim((string)($rawArr[6] ?? ''));
                }

                foreach (['text_1' => $t1, 'text_2' => $t2, 'text_3' => $t3, 'text_4' => $t4, 'text_5' => $t5] as $fk => $fv) {
                    if ($fv !== '') $filledFields[$fk] = true;
                }

                $keyLower = strtolower($idPay);
                $mRec = $masterMap[$keyLower] ?? null;
                $sRec = $siswaFallback[$keyLower] ?? null;

                $resolvedWa = PembayaranWaService::formatPhone($excelWa);
                if ($resolvedWa === '' && $mRec && !empty($mRec['no_wa'])) {
                    $resolvedWa = PembayaranWaService::formatPhone((string)$mRec['no_wa']);
                }
                if ($resolvedWa === '' && $sRec && !empty($sRec['no_wa'])) {
                    $resolvedWa = PembayaranWaService::formatPhone((string)$sRec['no_wa']);
                }

                $resolvedNama = $excelNama ?: (($mRec['nama_siswa'] ?? '') ?: ($sRec['nama_siswa'] ?? ''));
                $resolvedKelas = $excelKelas ?: (($mRec['kelas'] ?? '') ?: ($sRec['kelas'] ?? ''));

                // Simpan otomatis ke Master ID Pembayaran Keuangan bila ada nomor WA baru dari Excel
                if ($resolvedWa !== '' && $excelWa !== '') {
                    $stmtMasterUpsert->execute([$idPay, $resolvedNama ?: null, $resolvedKelas ?: null, $resolvedWa]);
                    $masterMap[$keyLower] = ['id_pembayaran' => $idPay, 'nama_siswa' => $resolvedNama, 'kelas' => $resolvedKelas, 'no_wa' => $resolvedWa];
                }

                $status = $resolvedWa !== '' ? 'pending' : 'no_phone';
                if ($resolvedWa !== '') $withPhone++;
                else $noPhone++;

                $stmtItem->execute([
                    $batchId,
                    $noUrut,
                    $idPay,
                    $resolvedNama ?: null,
                    $resolvedKelas ?: null,
                    $resolvedWa ?: null,
                    $t1 !== '' ? $t1 : null,
                    $t2 !== '' ? $t2 : null,
                    $t3 !== '' ? $t3 : null,
                    $t4 !== '' ? $t4 : null,
                    $t5 !== '' ? $t5 : null,
                    $status,
                ]);
                $inserted++;
                $seq++;
            }

            if ($inserted === 0) {
                throw new RuntimeException('Tidak ada baris valid dengan kolom id_pembayaran yang ditemukan di file Excel.');
            }

            $activeDefault = !empty($filledFields) ? array_keys($filledFields) : ['text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
            self::db()->query("
                UPDATE `pembayaran_broadcast_batch`
                SET total_rows = ?, active_fields_json = ?
                WHERE id = ?
            ", [$inserted, json_encode($activeDefault), $batchId]);

            if ($startedTx) {
                $pdo->commit();
            }

            return [
                'batch_id'   => $batchId,
                'inserted'   => $inserted,
                'with_phone' => $withPhone,
                'no_phone'   => $noPhone,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Render isi pesan broadcast untuk 1 item sesuai pilihan text_1..text_5 yang dicentang
     */
    public static function renderBroadcastMessage(string $template, array $item, array $activeFields): string
    {
        $allTextFields = ['text_1', 'text_2', 'text_3', 'text_4', 'text_5'];
        $activeSet = array_flip(array_intersect($allTextFields, array_map('strval', $activeFields)));

        $activeLines = [];
        foreach ($allTextFields as $tf) {
            $val = trim((string)($item[$tf] ?? ''));
            if (isset($activeSet[$tf]) && $val !== '') {
                $activeLines[] = $val;
            }
        }

        // Proses per baris agar baris yang hanya memuat {text_X} yang tidak dicentang / kosong otomatis tidak menyisakan baris kosong
        $rawLines = preg_split('/\r\n|\r|\n/', $template);
        $outLines = [];

        foreach ($rawLines as $line) {
            $skipLine = false;
            $processed = $line;

            // Cek jika baris memuat placeholder {text_1}..{text_5}
            if (preg_match_all('/\{(text_[1-5])\}/i', $processed, $matches)) {
                $allEmptyOrDisabled = true;
                foreach ($matches[1] as $mField) {
                    $fk = strtolower($mField);
                    $val = isset($activeSet[$fk]) ? trim((string)($item[$fk] ?? '')) : '';
                    if ($val !== '') {
                        $allEmptyOrDisabled = false;
                    }
                    $processed = str_ireplace('{' . $fk . '}', $val, $processed);
                }
                if ($allEmptyOrDisabled) {
                    $skipLine = true;
                }
            }

            if ($skipLine) {
                continue;
            }

            $processed = str_ireplace(
                ['{text_fields}', '{no}', '{id_pembayaran}', '{nama_siswa}', '{kelas}', '{no_wa}'],
                [
                    implode("\n", $activeLines),
                    (string)($item['no_urut'] ?? ''),
                    (string)($item['id_pembayaran'] ?? ''),
                    (string)($item['nama_siswa'] ?? '-'),
                    (string)($item['kelas'] ?? '-'),
                    (string)($item['no_wa'] ?? '-'),
                ],
                $processed
            );
            $outLines[] = $processed;
        }

        $result = implode("\n", $outLines);
        $result = preg_replace("/\n{3,}/", "\n\n", $result);
        return trim($result);
    }

    /**
     * Kirim 1 item broadcast tagihan via WA Gateway khusus Keuangan
     */
    public static function sendSingleBroadcastItem(int $itemId, ?string $overrideTemplate = null, ?array $overrideActiveFields = null, ?int $userId = null): array
    {
        self::init();
        $item = self::getItemById($itemId);
        if (!$item) {
            return ['success' => false, 'message' => 'Data tagihan tidak ditemukan.'];
        }
        $batch = self::getBatchById((int)$item['batch_id']);
        if (!$batch) {
            return ['success' => false, 'message' => 'Batch tagihan tidak ditemukan.'];
        }

        $noWa = trim((string)($item['no_wa'] ?? ''));
        if ($noWa === '') {
            self::db()->query("UPDATE `pembayaran_broadcast_items` SET status = 'no_phone', last_error = 'Nomor WA kosong', updated_at = NOW() WHERE id = ?", [$itemId]);
            return ['success' => false, 'status' => 'no_phone', 'message' => 'Nomor WhatsApp kosong untuk ID Pembayaran ' . $item['id_pembayaran']];
        }

        $tpl = ($overrideTemplate !== null && trim($overrideTemplate) !== '') ? $overrideTemplate : (string)$batch['template_pesan'];
        $fields = ($overrideActiveFields !== null) ? $overrideActiveFields : $batch['active_fields'];
        $msg = self::renderBroadcastMessage($tpl, $item, $fields);

        if ($msg === '') {
            return ['success' => false, 'status' => 'failed', 'message' => 'Pesan hasil render kosong. Pastikan minimal 1 text terpilih dan terisi.'];
        }

        $res = PembayaranWaService::send($noWa, $msg, [
            'user_id'       => $userId,
            'batch_id'      => (int)$batch['id'],
            'item_id'       => $itemId,
            'id_pembayaran' => (string)$item['id_pembayaran'],
        ]);

        if (!empty($res['success'])) {
            self::db()->query("
                UPDATE `pembayaran_broadcast_items`
                SET status = 'sent', last_message = ?, last_error = NULL, sent_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ", [$msg, $itemId]);
        } else {
            self::db()->query("
                UPDATE `pembayaran_broadcast_items`
                SET status = 'failed', last_message = ?, last_error = ?, updated_at = NOW()
                WHERE id = ?
            ", [$msg, mb_substr((string)($res['message'] ?? 'Gagal kirim'), 0, 250), $itemId]);
        }

        self::recountBatchStats((int)$batch['id']);
        return $res + ['status' => !empty($res['success']) ? 'sent' : 'failed', 'rendered_message' => $msg];
    }

    private static function normalizeRowKeys(array $row): array
    {
        $out = [];
        foreach ($row as $k => $v) {
            if ($k === '_raw') continue;
            $nk = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', (string)$k), '_'));
            $out[$nk] = trim((string)$v);
            $out[str_replace('_', '', $nk)] = trim((string)$v);
        }
        return $out;
    }

    private static function pickCol(array $norm, array $candidates): string
    {
        foreach ($candidates as $c) {
            if (isset($norm[$c]) && $norm[$c] !== '') {
                return $norm[$c];
            }
        }
        return '';
    }
}
