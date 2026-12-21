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

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('pembayaran_siswa', 'v3')) {
            return;
        }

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

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pembayaran_surat_history` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `jenis_surat` ENUM('tagihan','panggilan_kepsek') NOT NULL DEFAULT 'tagihan',
                    `nomor_surat` VARCHAR(120) NOT NULL,
                    `tanggal_surat` DATE NOT NULL,
                    `id_pembayaran` VARCHAR(100) NOT NULL,
                    `batch_id` BIGINT UNSIGNED DEFAULT NULL,
                    `item_id` BIGINT UNSIGNED DEFAULT NULL,
                    `nama_siswa` VARCHAR(160) DEFAULT NULL,
                    `nama_wali` VARCHAR(160) DEFAULT NULL,
                    `unit` VARCHAR(40) NOT NULL DEFAULT 'SD',
                    `kelas` VARCHAR(100) DEFAULT NULL,
                    `no_wa` VARCHAR(35) DEFAULT NULL,
                    `perihal` VARCHAR(255) NOT NULL,
                    `lampiran` VARCHAR(100) NOT NULL DEFAULT '-',
                    `text_1` TEXT DEFAULT NULL,
                    `text_2` TEXT DEFAULT NULL,
                    `text_3` TEXT DEFAULT NULL,
                    `text_4` TEXT DEFAULT NULL,
                    `text_5` TEXT DEFAULT NULL,
                    `total_tagihan_teks` VARCHAR(160) DEFAULT NULL,
                    `jatuh_tempo` VARCHAR(120) DEFAULT NULL,
                    `info_rekening` TEXT DEFAULT NULL,
                    `catatan_tambahan` TEXT DEFAULT NULL,
                    `panggilan_ke` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                    `jadwal_hari_tanggal` VARCHAR(120) DEFAULT NULL,
                    `jadwal_waktu` VARCHAR(80) DEFAULT NULL,
                    `jadwal_tempat` VARCHAR(180) DEFAULT NULL,
                    `jadwal_agenda` TEXT DEFAULT NULL,
                    `kepala_sekolah_nama` VARCHAR(160) DEFAULT NULL,
                    `kepala_sekolah_nip` VARCHAR(80) DEFAULT NULL,
                    `kepala_sekolah_jabatan` VARCHAR(180) DEFAULT NULL,
                    `penandatangan_keuangan_nama` VARCHAR(160) DEFAULT NULL,
                    `penandatangan_keuangan_niy` VARCHAR(80) DEFAULT NULL,
                    `penandatangan_keuangan_jabatan` VARCHAR(180) DEFAULT NULL,
                    `jumlah_penagihan_saat_buat` INT UNSIGNED NOT NULL DEFAULT 0,
                    `created_by` INT UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_psh_id_pembayaran` (`id_pembayaran`),
                    KEY `idx_psh_jenis` (`jenis_surat`),
                    KEY `idx_psh_tanggal` (`tanggal_surat`),
                    KEY `idx_psh_unit` (`unit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            error_log('PembayaranSiswaModel::init schema error: ' . $e->getMessage());
        }

        self::ensureModuleAndPermissions();
        if (class_exists('SecurityHelper')) {
            SecurityHelper::markSchemaStamp('pembayaran_siswa', 'v3');
        }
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
                    'Dashboard pembayaran siswa, broadcast tagihan berbasis import Excel (id_pembayaran & text_1 s/d text_5), surat tagihan/panggilan, dan server WA Gateway khusus Keuangan.',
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
                ['pembayaran_siswa.dashboard',         'Dashboard Pembayaran Siswa',       'Melihat ringkasan statistik tagihan, surat, dan status WA Gateway Keuangan'],
                ['pembayaran_siswa.broadcast.view',    'Lihat Broadcast & Master ID',      'Melihat batch broadcast tagihan, daftar penerima, dan master ID pembayaran'],
                ['pembayaran_siswa.broadcast.create',  'Import Tagihan & Master ID',       'Mengimport Excel tagihan dan menambah data Master ID Pembayaran Keuangan'],
                ['pembayaran_siswa.broadcast.update',  'Ubah Template & Kontak Tagihan',   'Mengubah template pesan broadcast dan memperbarui nomor WA penerima'],
                ['pembayaran_siswa.broadcast.delete',  'Hapus Batch & Master ID',          'Menghapus batch tagihan atau data Master ID Pembayaran'],
                ['pembayaran_siswa.broadcast.send',    'Kirim Broadcast Tagihan WA',       'Menjalankan pengiriman broadcast tagihan WA ke orang tua siswa'],
                ['pembayaran_siswa.history.view',      'Lihat Riwayat Penagihan',          'Melihat riwayat penagihan siswa dan ranking terbanyak ditagih'],
                ['pembayaran_siswa.history.export',    'Cetak Riwayat & Rekap Tagihan',    'Mencetak riwayat penagihan per siswa maupun rekap penagihan'],
                ['pembayaran_siswa.surat.view',        'Lihat Surat Tagihan & Panggilan',  'Melihat daftar surat tagihan dan surat panggilan kepala sekolah'],
                ['pembayaran_siswa.surat.create',      'Buat Surat Tagihan & Panggilan',   'Membuat surat tagihan baru dan surat panggilan orang tua'],
                ['pembayaran_siswa.surat.delete',      'Hapus Riwayat Surat',              'Menghapus riwayat surat tagihan atau surat panggilan'],
                ['pembayaran_siswa.surat.approve',     'Verifikasi & Pengesahan Surat Tagihan', 'Memverifikasi dan mengesahkan surat tagihan & surat panggilan orang tua'],
                ['pembayaran_siswa.surat.export',      'Cetak Surat Tagihan & Panggilan',  'Mencetak dokumen surat tagihan dan surat panggilan A4'],
                ['pembayaran_siswa.wa_gateway.view',   'Lihat WA Gateway Keuangan',        'Melihat status koneksi, QR Code, dan log WA Gateway khusus Keuangan'],
                ['pembayaran_siswa.wa_gateway.update', 'Kelola & Test WA Keuangan',        'Mengubah pengaturan, menyalakan server, logout, dan test kirim WA Keuangan'],
                ['pembayaran_siswa.wa_gateway.delete', 'Hapus Log WA Keuangan',            'Membersihkan log pengiriman WA Gateway khusus Keuangan'],
            ];

            $hasMp = !empty($pdo->query("SHOW TABLES LIKE 'module_permissions'")->fetchAll());
            $adminRoleIds = $pdo->query("SELECT id FROM `roles` WHERE LOWER(name) LIKE '%admin%' OR LOWER(name) IN ('operator','keuangan','bendahara') OR LOWER(name) LIKE '%keuangan%' OR LOWER(name) LIKE '%bendahara%' OR LOWER(slug) IN ('super_admin','super-admin','admin','operator','keuangan','bendahara')")->fetchAll(PDO::FETCH_COLUMN);

            $slugToId = [];
            foreach ($perms as [$slug, $name, $desc]) {
                $pRow = self::db()->find("SELECT id, module_id FROM `permissions` WHERE slug = ? LIMIT 1", [$slug]);
                if (!$pRow) {
                    self::db()->query(
                        "INSERT INTO `permissions` (`name`, `slug`, `description`, `module_id`, `created_at`) VALUES (?, ?, ?, ?, NOW())",
                        [$name, $slug, $desc, $modId]
                    );
                    $permId = (int)self::db()->lastInsertId();
                } else {
                    $permId = (int)$pRow['id'];
                    if ((int)($pRow['module_id'] ?? 0) !== $modId) {
                        self::db()->query("UPDATE `permissions` SET `name` = ?, `description` = ?, `module_id` = ? WHERE id = ?", [$name, $desc, $modId, $permId]);
                    }
                }
                $slugToId[$slug] = $permId;

                if ($hasMp && $modId > 0 && $permId > 0) {
                    self::db()->query("INSERT IGNORE INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$modId, $permId]);
                }
            }

            // Migrasi role_permissions dari slug legacy ke granular agar role existing tidak kehilangan akses
            $legacyMap = [
                'pembayaran_siswa.view'      => ['pembayaran_siswa.dashboard', 'pembayaran_siswa.broadcast.view', 'pembayaran_siswa.history.view', 'pembayaran_siswa.history.export', 'pembayaran_siswa.surat.view', 'pembayaran_siswa.surat.export', 'pembayaran_siswa.wa_gateway.view'],
                'pembayaran_siswa.create'    => ['pembayaran_siswa.broadcast.create', 'pembayaran_siswa.surat.create'],
                'pembayaran_siswa.update'    => ['pembayaran_siswa.broadcast.update', 'pembayaran_siswa.wa_gateway.update'],
                'pembayaran_siswa.broadcast' => ['pembayaran_siswa.broadcast.send'],
                'pembayaran_siswa.delete'    => ['pembayaran_siswa.broadcast.delete', 'pembayaran_siswa.surat.delete', 'pembayaran_siswa.wa_gateway.delete'],
            ];
            $stmtLegacyRoles = $pdo->prepare("SELECT rp.role_id FROM `role_permissions` rp JOIN `permissions` p ON p.id = rp.permission_id WHERE p.slug = ?");
            $stmtGrantRp = $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`, `granted_at`) VALUES (?, ?, NOW())");
            $obsoleteIds = [];
            foreach ($legacyMap as $oldSlug => $targets) {
                $oldRow = self::db()->find("SELECT id FROM `permissions` WHERE slug = ? LIMIT 1", [$oldSlug]);
                if (!$oldRow) {
                    continue;
                }
                $obsoleteIds[] = (int)$oldRow['id'];
                $stmtLegacyRoles->execute([$oldSlug]);
                $rIds = $stmtLegacyRoles->fetchAll(PDO::FETCH_COLUMN);
                foreach ($rIds as $rid) {
                    foreach ($targets as $tSlug) {
                        if (!empty($slugToId[$tSlug])) {
                            $stmtGrantRp->execute([(int)$rid, (int)$slugToId[$tSlug]]);
                        }
                    }
                }
            }
            if (!empty($obsoleteIds)) {
                $ph = implode(',', array_fill(0, count($obsoleteIds), '?'));
                $pdo->prepare("DELETE FROM `role_permissions` WHERE `permission_id` IN ({$ph})")->execute($obsoleteIds);
                if ($hasMp) {
                    $pdo->prepare("DELETE FROM `module_permissions` WHERE `permission_id` IN ({$ph})")->execute($obsoleteIds);
                }
                $pdo->prepare("DELETE FROM `permissions` WHERE `id` IN ({$ph})")->execute($obsoleteIds);
            }

            foreach ($adminRoleIds as $rid) {
                foreach ($slugToId as $permId) {
                    $stmtGrantRp->execute([(int)$rid, (int)$permId]);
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

        $suratStats = self::db()->find("
            SELECT
                COUNT(*) AS total_surat,
                SUM(CASE WHEN jenis_surat = 'tagihan' THEN 1 ELSE 0 END) AS total_surat_tagihan,
                SUM(CASE WHEN jenis_surat = 'panggilan_kepsek' THEN 1 ELSE 0 END) AS total_surat_panggilan
            FROM `pembayaran_surat_history`
        ") ?: [];

        $distinctSiswaRow = self::db()->find("
            SELECT COUNT(*) AS c FROM (
                SELECT DISTINCT id_pembayaran FROM `pembayaran_broadcast_items` WHERE id_pembayaran <> ''
                UNION
                SELECT DISTINCT id_pembayaran FROM `pembayaran_surat_history` WHERE id_pembayaran <> ''
            ) t
        ");
        $totalSiswaDitagih = (int)($distinctSiswaRow['c'] ?? 0);

        $recentBatches = self::getBatchList(6);
        $topBilled = self::getBillingHistoryRanking(null, null, 'most_billed', 6);
        $recentSurat = self::getSuratList(null, null, null, 6);
        $waConn = PembayaranWaService::checkConnection();

        return [
            'total_master'          => $totalMaster,
            'master_with_wa'        => $masterWithWa,
            'total_batch'           => $totalBatch,
            'total_items'           => (int)($itemStats['total_items'] ?? 0),
            'sent_items'            => (int)($itemStats['sent_items'] ?? 0),
            'pending_items'         => (int)($itemStats['pending_items'] ?? 0),
            'failed_items'          => (int)($itemStats['failed_items'] ?? 0),
            'no_phone_items'        => (int)($itemStats['no_phone_items'] ?? 0),
            'total_siswa_ditagih'   => $totalSiswaDitagih,
            'total_surat'           => (int)($suratStats['total_surat'] ?? 0),
            'total_surat_tagihan'   => (int)($suratStats['total_surat_tagihan'] ?? 0),
            'total_surat_panggilan' => (int)($suratStats['total_surat_panggilan'] ?? 0),
            'recent_batches'        => $recentBatches,
            'top_billed_students'   => $topBilled,
            'recent_surat'          => $recentSurat,
            'wa_connection'         => $waConn,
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
    /**
     * Format nominal angka di kolom text_1..text_5 hasil import Excel agar 600000 atau 600,000 tampil 600.000
     * (tidak mengubah tahun 1900-2100, tanggal/nomor surat, nomor HP, atau nomor rekening/VA/NISN/ID).
     */
    public static function formatBroadcastTextCell(string $val): string
    {
        $trimmed = trim($val);
        if ($trimmed === '') {
            return '';
        }

        // 1. Jika isi sel berupa angka murni (termasuk desimal .00 atau notasi ilmiah Excel misal 6E+5)
        if (preg_match('/^-?(?:[1-9]\d{3,8}(?:\.\d+)?|[1-9](?:\.\d+)?[eE]\+?\d+)$/', $trimmed)) {
            $num = (float)$trimmed;
            $absInt = (int)round(abs($num));
            $hasFrac = abs($num - round($num)) > 0.00001;
            // Jangan format angka tahun (1900..2100) atau nomor telepon (628...)
            if (!$hasFrac && $absInt >= 1900 && $absInt <= 2100) {
                return $trimmed;
            }
            if ($absInt >= 1000 && $absInt <= 999999999 && !str_starts_with((string)$absInt, '628')) {
                $formatted = $hasFrac
                    ? rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',')
                    : number_format(round($num), 0, ',', '.');
                return $formatted;
            }
            return $trimmed;
        }

        // 2. Ubah format ribuan koma Inggris (misal 600,000 atau 1,250,000 atau Rp 600,000) menjadi titik Indonesia (600.000)
        $trimmed = (string)preg_replace_callback(
            '/(?<![\d.,])([1-9]\d{0,2}(?:,\d{3})+)(?:\.(\d{1,2}))?(?![\d.,])/',
            static function (array $m): string {
                $dots = str_replace(',', '.', $m[1]);
                $dec = isset($m[2]) ? rtrim($m[2], '0') : '';
                return $dec !== '' ? ($dots . ',' . $dec) : $dots;
            },
            $trimmed
        );

        // 3. Rapikan "Rp600000" / "Rp. 600000" / "Rp 600000"
        $trimmed = (string)preg_replace_callback(
            '/\b(Rp\.?)\s*([1-9]\d{3,8})(?![.,\d])/i',
            static function (array $m): string {
                return $m[1] . ' ' . number_format((int)$m[2], 0, ',', '.');
            },
            $trimmed
        );

        // 4. Format angka nominal 4-9 digit di dalam kalimat (misal "SPP: 600000", "Total 1250000", "Tagihan = 450000")
        //    dengan tetap melindungi tahun, tanggal, nomor surat, nomor HP, ID/NIS/NISN, dan nomor VA/rekening.
        if (preg_match_all('/(?<![.,\d\/\-])([1-9]\d{3,8})(?![.,\d\/\-])/', $trimmed, $allMatches, PREG_OFFSET_CAPTURE)) {
            $result = '';
            $cursor = 0;
            foreach ($allMatches[1] as [$digits, $offset]) {
                $result .= substr($trimmed, $cursor, $offset - $cursor);
                $num = (int)$digits;
                $before = substr($trimmed, max(0, $offset - 28), min($offset, 28));
                $isProtectedContext = ($num >= 1900 && $num <= 2100)
                    || str_starts_with($digits, '628')
                    || (bool)preg_match('/\b(?:va|virtual\s*account|bsi|bri|bni|bca|mandiri|rek(?:ening)?|nisn?|id(?:\s*pembayaran|\s*bayar|\s*siswa)?|no\.?\s*(?:va|rek|hp|wa|telp|hp|surat|induk)|hp|wa|whatsapp|telp|telepon|kode\s*pos|nip|niy|nik|rt|rw)\b[\s:.\-#=]*$/i', $before);

                $result .= $isProtectedContext ? $digits : number_format($num, 0, ',', '.');
                $cursor = $offset + strlen($digits);
            }
            $result .= substr($trimmed, $cursor);
            $trimmed = $result;
        }

        return $trimmed;
    }

    /**
     * Ekstrak kandidat nama siswa dari kolom text_1 (misal "Ammar Haziq Nurmafaza" atau "Nama Siswa: Ahmad (Kelas 3A)")
     */
    public static function extractStudentNameFromText(string $text): string
    {
        $clean = trim($text);
        if ($clean === '') {
            return '';
        }
        // Buang prefix "Nama Siswa:" / "Nama:" / "Ananda:"
        $clean = preg_replace('/^(?:nama\s*siswa|nama|ananda)\s*[:\-]\s*/i', '', $clean);
        // Buang suffix "(Kelas ...)" bila ada
        $clean = preg_replace('/\s*\((?:kelas|kls|unit|sd|smp|sma|paud)[^)]*\)\s*$/i', '', (string)$clean);
        $clean = trim((string)$clean);

        if ($clean === '' || mb_strlen($clean) < 2 || mb_strlen($clean) > 100) {
            return '';
        }
        // Tolak jika bukan nama orang (nominal, label tagihan, rekening, URL, angka saja)
        if (preg_match('/^(?:rp\.?|tagihan|total|spp|uang|tunggakan|biaya|transfer|pembayaran|jatuh\s*tempo|http|www\.|\d)/i', $clean)) {
            return '';
        }
        if (!preg_match('/[a-zA-Z]{2,}/', $clean)) {
            return '';
        }
        return $clean;
    }

    public static function importBroadcastExcel(array $file, string $namaBatch, string $periodeLabel = '', ?int $userId = null, string $userName = 'Admin'): array
    {
        self::init();
        $parsed = ExcelHelper::parseUpload($file, ['format_numbers' => true]);
        $rows = $parsed['rows'] ?? [];
        if (empty($rows)) {
            throw new RuntimeException('File Excel kosong atau tidak ditemukan baris data.');
        }

        // Muat Master ID Pembayaran Keuangan & fallback Siswa (NIS/NISN & Nama)
        $masterMap = [];
        foreach (self::db()->findAll("SELECT id_pembayaran, nama_siswa, unit, kelas, no_wa FROM `pembayaran_siswa_master`") as $m) {
            $masterMap[strtolower(trim((string)$m['id_pembayaran']))] = $m;
        }
        $siswaFallback = [];
        $siswaByName = [];
        try {
            foreach (self::db()->findAll("SELECT nis, nisn, id_siswa, COALESCE(NULLIF(TRIM(nama_lengkap),''), TRIM(nama)) AS nama_siswa, jenjang, kelas, no_hp, telepon FROM `siswa` WHERE is_active = 1") as $sr) {
                $hp = PembayaranWaService::formatPhone((string)($sr['no_hp'] ?? '')) ?: PembayaranWaService::formatPhone((string)($sr['telepon'] ?? ''));
                $uDet = self::detectUnitFromText((string)($sr['jenjang'] ?? ''), (string)($sr['kelas'] ?? ''), '', '');
                $info = ['nama_siswa' => $sr['nama_siswa'], 'unit' => $uDet, 'kelas' => $sr['kelas'], 'no_wa' => $hp];
                foreach (['nis', 'nisn', 'id_siswa'] as $k) {
                    $v = strtolower(trim((string)($sr[$k] ?? '')));
                    if ($v !== '') $siswaFallback[$v] = $info;
                }
                $nmKey = mb_strtolower(trim((string)($sr['nama_siswa'] ?? '')));
                if ($nmKey !== '' && !isset($siswaByName[$nmKey])) {
                    $siswaByName[$nmKey] = $info;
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
                INSERT INTO `pembayaran_siswa_master` (id_pembayaran, nama_siswa, unit, kelas, no_wa)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    nama_siswa = COALESCE(NULLIF(VALUES(nama_siswa), ''), nama_siswa),
                    unit = COALESCE(NULLIF(VALUES(unit), ''), unit),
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
                $excelUnit = self::pickCol($norm, ['unit', 'jenjang', 'unit_sekolah']);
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

                // Pastikan nominal angka pada text_1..text_5 tetap berformat ribuan (misal 600000 -> 600.000)
                $t1 = self::formatBroadcastTextCell($t1);
                $t2 = self::formatBroadcastTextCell($t2);
                $t3 = self::formatBroadcastTextCell($t3);
                $t4 = self::formatBroadcastTextCell($t4);
                $t5 = self::formatBroadcastTextCell($t5);

                // Bersihkan id_pembayaran jika kebetulan diformat ribuan di Excel (misal 20.260.001 -> 20260001)
                if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $idPay)) {
                    $idPay = str_replace('.', '', $idPay);
                }

                foreach (['text_1' => $t1, 'text_2' => $t2, 'text_3' => $t3, 'text_4' => $t4, 'text_5' => $t5] as $fk => $fv) {
                    if ($fv !== '') $filledFields[$fk] = true;
                }

                $keyLower = strtolower($idPay);
                $mRec = $masterMap[$keyLower] ?? null;
                $sRec = $siswaFallback[$keyLower] ?? null;

                // Jika Excel tidak memiliki kolom nama_siswa khusus, coba tarik nama dari text_1 lalu cocokkan ke master `siswa`
                $text1Name = self::extractStudentNameFromText($t1);
                $sByNameRec = ($text1Name !== '') ? ($siswaByName[mb_strtolower($text1Name)] ?? null) : null;
                if (!$sRec && $sByNameRec) {
                    $sRec = $sByNameRec;
                }

                $resolvedWa = PembayaranWaService::formatPhone($excelWa);
                if ($resolvedWa === '' && $mRec && !empty($mRec['no_wa'])) {
                    $resolvedWa = PembayaranWaService::formatPhone((string)$mRec['no_wa']);
                }
                if ($resolvedWa === '' && $sRec && !empty($sRec['no_wa'])) {
                    $resolvedWa = PembayaranWaService::formatPhone((string)$sRec['no_wa']);
                }

                $resolvedNama = $excelNama ?: (($mRec['nama_siswa'] ?? '') ?: (($sRec['nama_siswa'] ?? '') ?: $text1Name));
                $resolvedKelas = $excelKelas ?: (($mRec['kelas'] ?? '') ?: ($sRec['kelas'] ?? ''));
                $resolvedUnit = ($excelUnit !== '' ? self::detectUnitFromText($excelUnit, $resolvedKelas, '', '') : '')
                    ?: (trim((string)($mRec['unit'] ?? '')) ?: trim((string)($sRec['unit'] ?? '')));

                // Simpan otomatis ke Master ID Pembayaran Keuangan bila ada nomor WA atau nama siswa yang berhasil dikenali
                if (($resolvedWa !== '' && $excelWa !== '') || $resolvedNama !== '') {
                    $stmtMasterUpsert->execute([$idPay, $resolvedNama ?: null, $resolvedUnit ?: null, $resolvedKelas ?: null, $resolvedWa ?: null]);
                    $masterMap[$keyLower] = [
                        'id_pembayaran' => $idPay,
                        'nama_siswa'    => $resolvedNama ?: ($mRec['nama_siswa'] ?? ''),
                        'unit'          => $resolvedUnit ?: ($mRec['unit'] ?? ''),
                        'kelas'         => $resolvedKelas ?: ($mRec['kelas'] ?? ''),
                        'no_wa'         => $resolvedWa ?: ($mRec['no_wa'] ?? ''),
                    ];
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
            $val = self::formatBroadcastTextCell((string)($item[$tf] ?? ''));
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
                    $val = isset($activeSet[$fk]) ? self::formatBroadcastTextCell((string)($item[$fk] ?? '')) : '';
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

    // ══════════ PENGATURAN SISTEM: KEPALA SEKOLAH, KOP & BENDAHARA ══════════

    /**
     * Ambil profil unit sekolah & Kepala Sekolah langsung dari Pengaturan Sistem (`settings`)
     * digabungkan dengan detail kop surat (`persuratan_kop`).
     */
    public static function getSystemSchoolConfigs(): array
    {
        $settingsMap = [];
        try {
            $rows = self::db()->findAll("
                SELECT setting_key, setting_value
                FROM `settings`
                WHERE LOWER(setting_key) LIKE 'nama_sekolah_%'
                   OR LOWER(setting_key) LIKE 'kepala_sekolah_%'
                   OR LOWER(setting_key) LIKE 'nip_kepala_sekolah_%'
                   OR LOWER(setting_key) LIKE 'logo_unit_%'
                   OR LOWER(setting_key) IN ('app_logo', 'app_name')
            ");
            foreach ($rows as $r) {
                $k = trim((string)$r['setting_key']);
                $v = trim((string)($r['setting_value'] ?? ''));
                $settingsMap[$k] = $v;
                $settingsMap[strtolower($k)] = $v;
            }
        } catch (Throwable $e) {
        }

        $kopMap = [];
        try {
            $kops = self::db()->findAll("SELECT * FROM `persuratan_kop`");
            foreach ($kops as $k) {
                $uKey = strtoupper(trim((string)($k['unit_nama'] ?? '')));
                if ($uKey !== '') {
                    $kopMap[$uKey] = $k;
                }
            }
        } catch (Throwable $e) {
        }

        // Fallback Kepala Sekolah dari data pegawai aktif / penugasan jika di settings belum terisi
        $pegawaiKepsekByUnit = [];
        try {
            $pegRows = self::db()->findAll("
                SELECT nama, gelar, jabatan, unit_tugas, niy
                FROM `pegawai`
                WHERE is_active = 1
                  AND (LOWER(COALESCE(jabatan, '')) LIKE '%kepala sekolah%' OR LOWER(COALESCE(jabatan, '')) LIKE '%kepala paud%' OR LOWER(COALESCE(jabatan, '')) LIKE '%kepsek%')
                  AND LOWER(COALESCE(jabatan, '')) NOT LIKE '%wakil%'
            ");
            foreach ($pegRows as $pr) {
                $uDet = self::detectUnitFromText((string)($pr['unit_tugas'] ?? ''), (string)($pr['jabatan'] ?? ''), '', '');
                if ($uDet !== '' && !isset($pegawaiKepsekByUnit[$uDet])) {
                    $nm = trim((string)($pr['nama'] ?? ''));
                    $gl = trim((string)($pr['gelar'] ?? ''));
                    if ($nm !== '' && $gl !== '' && stripos($nm, $gl) === false) {
                        $nm .= ', ' . ltrim($gl, ', ');
                    }
                    $pegawaiKepsekByUnit[$uDet] = [
                        'nama' => $nm,
                        'nip'  => trim((string)($pr['niy'] ?? '')),
                    ];
                }
            }
        } catch (Throwable $e) {}

        $appLogo = $settingsMap['app_logo'] ?? '';
        $defaults = [
            'PAUD' => [
                'nama_sekolah' => 'PAUD IT BINA INSAN PALU',
                'kode_unit'    => 'PAUD-BIP',
                'sub_judul'    => 'Kelompok Bermain & Taman Kanak-Kanak Islam Terpadu',
                'jabatan_ks'   => 'Kepala PAUD IT Bina Insan Palu',
            ],
            'SD' => [
                'nama_sekolah' => 'SD ISLAM TERPADU BINA INSAN PALU',
                'kode_unit'    => 'SD-BIP',
                'sub_judul'    => 'Sekolah Dasar Islam Terpadu Terakreditasi A',
                'jabatan_ks'   => 'Kepala SD IT Bina Insan Palu',
            ],
            'SMP' => [
                'nama_sekolah' => 'SMP IT BINA INSAN PALU',
                'kode_unit'    => 'SMP-BIP',
                'sub_judul'    => 'Sekolah Menengah Pertama Islam Terpadu',
                'jabatan_ks'   => 'Kepala SMP IT Bina Insan Palu',
            ],
            'SMA' => [
                'nama_sekolah' => 'SMA IT BINA INSAN PALU',
                'kode_unit'    => 'SMA-BIP',
                'sub_judul'    => 'Sekolah Menengah Atas Islam Terpadu',
                'jabatan_ks'   => 'Kepala SMA IT Bina Insan Palu',
            ],
        ];

        $yayasanKop = $kopMap['YAYASAN'] ?? [];
        $defaultAlamat = trim((string)($yayasanKop['alamat'] ?? '')) ?: 'Jl. Banteng No. 1, Kel. Tatura Selatan, Kec. Palu Selatan, Kota Palu';
        $defaultKontak = trim((string)($yayasanKop['kontak'] ?? '')) ?: 'Telp: (0451) 481-999 | Email: yayasan@binainsanpalu.sch.id';

        $configs = [];
        foreach ($defaults as $u => $def) {
            $uLow = strtolower($u);
            $kop = $kopMap[$u] ?? [];
            $namaSekolah = ($settingsMap['nama_sekolah_' . $u] ?? ($settingsMap['nama_sekolah_' . $uLow] ?? ''))
                ?: (trim((string)($kop['baris_2'] ?? '')) ?: $def['nama_sekolah']);
            $kepsekNama = ($settingsMap['kepala_sekolah_' . $u] ?? ($settingsMap['kepala_sekolah_' . $uLow] ?? ''))
                ?: (trim((string)($kop['penandatangan_nama'] ?? '')) ?: ($pegawaiKepsekByUnit[$u]['nama'] ?? ''));
            $kepsekNip = ($settingsMap['nip_kepala_sekolah_' . $u] ?? ($settingsMap['nip_kepala_sekolah_' . $uLow] ?? ''))
                ?: (trim((string)($kop['penandatangan_niy'] ?? '')) ?: ($pegawaiKepsekByUnit[$u]['nip'] ?? ''));
            $logoUnit = ($settingsMap['logo_unit_' . $u] ?? ($settingsMap['logo_unit_' . $uLow] ?? '')) ?: $appLogo;

            $configs[$u] = [
                'unit'            => $u,
                'kode_unit'       => trim((string)($kop['kode_unit'] ?? '')) ?: $def['kode_unit'],
                'baris_1'         => trim((string)($kop['baris_1'] ?? '')) ?: 'YAYASAN BINA INSAN PALU',
                'nama_sekolah'    => $namaSekolah,
                'sub_judul'       => trim((string)($kop['sub_judul'] ?? '')) ?: $def['sub_judul'],
                'alamat'          => trim((string)($kop['alamat'] ?? '')) ?: $defaultAlamat,
                'kontak'          => trim((string)($kop['kontak'] ?? '')) ?: $defaultKontak,
                'logo_unit'       => $logoUnit,
                'logo_yayasan'    => $appLogo,
                'kop_gambar'      => trim((string)($kop['kop_gambar'] ?? '')),
                'kepala_sekolah'  => $kepsekNama,
                'nip_kepsek'      => $kepsekNip,
                'jabatan_kepsek'  => 'Kepala ' . $namaSekolah,
            ];
        }

        return $configs;
    }

    /**
     * Ambil nama pejabat Bendahara Yayasan aktif dari Penugasan Pegawai (fallback ke tabel pegawai).
     */
    public static function getBendaharaInfo(): array
    {
        $fallback = [
            'nama'    => '',
            'niy'     => '',
            'jabatan' => 'Bendahara Yayasan / Bagian Keuangan',
        ];

        $formatNama = static function (string $nama, string $gelar): string {
            $nama = trim($nama);
            $gelar = trim($gelar);
            if ($gelar === '' || $nama === '') return $nama;
            if (stripos($nama, $gelar) !== false) return $nama;
            return $nama . ', ' . ltrim($gelar, ', ');
        };

        try {
            $row = self::db()->find("
                SELECT p.nama, p.gelar, p.niy, mj.nama AS jabatan_nama,
                       CASE
                           WHEN LOWER(TRIM(mj.nama)) = 'bendahara yayasan' THEN 1
                           WHEN LOWER(mj.nama) LIKE '%bendahara%' AND LOWER(mj.nama) LIKE '%yayasan%' THEN 2
                           WHEN LOWER(mj.nama) LIKE '%bendahara%' THEN 3
                           WHEN LOWER(mj.nama) LIKE '%keuangan%' THEN 4
                           ELSE 5
                       END AS prio
                FROM `pegawai_penugasan` pp
                JOIN `pegawai` p ON p.id = pp.pegawai_id
                JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                  AND (LOWER(mj.nama) LIKE '%bendahara%' OR LOWER(mj.nama) LIKE '%keuangan%')
                ORDER BY prio ASC, pp.id ASC
                LIMIT 1
            ");
            if ($row && trim((string)($row['nama'] ?? '')) !== '') {
                return [
                    'nama'    => $formatNama((string)$row['nama'], (string)($row['gelar'] ?? '')),
                    'niy'     => trim((string)($row['niy'] ?? '')),
                    'jabatan' => trim((string)($row['jabatan_nama'] ?? '')) ?: $fallback['jabatan'],
                ];
            }
        } catch (Throwable $e) {
        }

        try {
            $row = self::db()->find("
                SELECT nama, gelar, niy, jabatan
                FROM `pegawai`
                WHERE is_active = 1
                  AND (LOWER(COALESCE(jabatan, '')) LIKE '%bendahara%' OR LOWER(COALESCE(jabatan, '')) LIKE '%keuangan%')
                ORDER BY id ASC
                LIMIT 1
            ");
            if ($row && trim((string)($row['nama'] ?? '')) !== '') {
                return [
                    'nama'    => $formatNama((string)$row['nama'], (string)($row['gelar'] ?? '')),
                    'niy'     => trim((string)($row['niy'] ?? '')),
                    'jabatan' => trim((string)($row['jabatan'] ?? '')) ?: $fallback['jabatan'],
                ];
            }
        } catch (Throwable $e) {
        }

        return $fallback;
    }

    public static function detectUnitFromText(?string $unit, ?string $kelas = '', string $extraText = '', string $default = 'SD'): string
    {
        $u = strtoupper(trim((string)$unit));
        if (in_array($u, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            return $u;
        }
        if ($u !== '') {
            if (preg_match('/^(PAUD|TK|KB)\b/i', $u)) return 'PAUD';
            if (preg_match('/^SMA(?:IT|\s*IT)?\b/i', $u)) return 'SMA';
            if (preg_match('/^SMP(?:IT|\s*IT)?\b/i', $u)) return 'SMP';
            if (preg_match('/^SD(?:IT|\s*IT)?\b/i', $u)) return 'SD';
        }

        $kls = strtoupper(trim((string)$kelas));
        if ($kls !== '') {
            if (preg_match('/\b(PAUD|TK|KB|PLAYGROUP|TKA|TKB|KELOMPOK\s*[AB])\b/i', $kls)) return 'PAUD';
            if (preg_match('/\b(SMA|SMAIT|XII|XI)\b/i', $kls) || preg_match('/^(?:KELAS\s*)?(?:1[0-2]|X)(?:\b|[A-Z\-])/i', $kls)) return 'SMA';
            if (preg_match('/\b(SMP|SMPIT|VII|VIII|IX)\b/i', $kls) || preg_match('/^(?:KELAS\s*)?[7-9](?:\b|[A-Z\-])/i', $kls)) return 'SMP';
            if (preg_match('/\b(SD|SDIT)\b/i', $kls) || preg_match('/^(?:KELAS\s*)?[1-6](?:\b|[A-Z\-])/i', $kls)) return 'SD';
        }

        $hay = strtoupper(trim($u . ' ' . $kls . ' ' . $extraText));
        if (preg_match('/\b(PAUD|PAUDIT|TK|TKIT|KB|PLAYGROUP|TKA|TKB)\b/i', $hay)) return 'PAUD';
        if (preg_match('/\b(SMA|SMAIT|KELAS\s*1[0-2]|X[\s\-]|XI[\s\-]|XII[\s\-]|XI|XII)\b/i', $hay)) return 'SMA';
        if (preg_match('/\b(SMP|SMPIT|KELAS\s*[7-9]|VII|VIII|IX)\b/i', $hay)) return 'SMP';
        if (preg_match('/\b(SD|SDIT|KELAS\s*[1-6])\b/i', $hay)) return 'SD';
        return $default;
    }

    public static function toRoman(int $number): string
    {
        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $n = max(1, $number);
        $res = '';
        foreach ($map as $val => $sym) {
            while ($n >= $val) {
                $res .= $sym;
                $n -= $val;
            }
        }
        return $res;
    }

    public static function formatTanggalIndo(?string $dateStr): string
    {
        if (!$dateStr) {
            $ts = time();
        } else {
            $ts = strtotime($dateStr) ?: time();
        }
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $m = (int)date('n', $ts);
        return date('d', $ts) . ' ' . ($bulan[$m] ?? date('F', $ts)) . ' ' . date('Y', $ts);
    }

    public static function generateNextNomorSurat(string $jenisSurat, string $unit = 'SD', ?string $tanggalSurat = null): string
    {
        self::init();
        $unit = self::detectUnitFromText($unit);
        $ts = $tanggalSurat ? (strtotime($tanggalSurat) ?: time()) : time();
        $year = (int)date('Y', $ts);
        $monthRoman = self::toRoman((int)date('n', $ts));

        $row = self::db()->find("
            SELECT COUNT(*) AS c
            FROM `pembayaran_surat_history`
            WHERE jenis_surat = ? AND YEAR(tanggal_surat) = ?
        ", [$jenisSurat, $year]);
        $nextSeq = (int)($row['c'] ?? 0) + 1;
        $seqStr = str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);

        if ($jenisSurat === 'panggilan_kepsek') {
            $configs = self::getSystemSchoolConfigs();
            $kodeUnit = $configs[$unit]['kode_unit'] ?? ($unit . '-BIP');
            return "{$seqStr}/{$kodeUnit}/SP/{$monthRoman}/{$year}";
        }
        return "{$seqStr}/KEU-BIP/ST/{$monthRoman}/{$year}";
    }

    // ══════════ HISTORY PENAGIHAN & RANKING PALING BANYAK DITAGIH ══════════

    /**
     * Ringkasan & urutan siswa yang pernah ditagih (di-import / dikirim WA / dibuatkan surat),
     * diurutkan dari yang paling banyak ditagih.
     */
    public static function getBillingHistoryRanking(
        ?string $search = null,
        ?string $unitFilter = null,
        string $sortBy = 'most_billed',
        int $limit = 300
    ): array {
        self::init();

        $sql = "
            SELECT
                ids.id_pembayaran,
                COALESCE(NULLIF(m.nama_siswa, ''), NULLIF(li.nama_siswa, ''), NULLIF(ls.nama_siswa, ''), '') AS nama_siswa,
                COALESCE(NULLIF(m.unit, ''), NULLIF(ls.unit, ''), '') AS unit,
                COALESCE(NULLIF(m.kelas, ''), NULLIF(li.kelas, ''), NULLIF(ls.kelas, ''), '') AS kelas,
                COALESCE(NULLIF(m.no_wa, ''), NULLIF(li.no_wa, ''), NULLIF(ls.no_wa, ''), '') AS no_wa,
                COALESCE(bi.total_import, 0) AS total_import,
                COALESCE(bi.total_wa_sent, 0) AS total_wa_sent,
                COALESCE(bi.total_wa_failed, 0) AS total_wa_failed,
                COALESCE(bi.total_wa_pending, 0) AS total_wa_pending,
                COALESCE(sh.total_surat_tagihan, 0) AS total_surat_tagihan,
                COALESCE(sh.total_surat_panggilan, 0) AS total_surat_panggilan,
                (COALESCE(sh.total_surat_tagihan, 0) + COALESCE(sh.total_surat_panggilan, 0)) AS total_surat,
                (COALESCE(bi.total_import, 0) + COALESCE(sh.total_surat_tagihan, 0) + COALESCE(sh.total_surat_panggilan, 0)) AS total_penagihan,
                GREATEST(
                    COALESCE(bi.last_import_at, '1970-01-01 00:00:00'),
                    COALESCE(bi.last_sent_at, '1970-01-01 00:00:00'),
                    COALESCE(sh.last_surat_at, '1970-01-01 00:00:00')
                ) AS last_billed_at,
                li.id AS latest_item_id,
                li.batch_id AS latest_batch_id,
                lb.nama_batch AS latest_batch_name,
                li.text_1 AS latest_text_1,
                li.text_2 AS latest_text_2,
                li.text_3 AS latest_text_3,
                li.text_4 AS latest_text_4,
                li.text_5 AS latest_text_5
            FROM (
                SELECT DISTINCT id_pembayaran FROM `pembayaran_broadcast_items` WHERE id_pembayaran <> ''
                UNION
                SELECT DISTINCT id_pembayaran FROM `pembayaran_surat_history` WHERE id_pembayaran <> ''
            ) ids
            LEFT JOIN `pembayaran_siswa_master` m ON m.id_pembayaran = ids.id_pembayaran
            LEFT JOIN (
                SELECT
                    id_pembayaran,
                    COUNT(*) AS total_import,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS total_wa_sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS total_wa_failed,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS total_wa_pending,
                    MAX(id) AS max_item_id,
                    MAX(created_at) AS last_import_at,
                    MAX(sent_at) AS last_sent_at
                FROM `pembayaran_broadcast_items`
                GROUP BY id_pembayaran
            ) bi ON bi.id_pembayaran = ids.id_pembayaran
            LEFT JOIN `pembayaran_broadcast_items` li ON li.id = bi.max_item_id
            LEFT JOIN `pembayaran_broadcast_batch` lb ON lb.id = li.batch_id
            LEFT JOIN (
                SELECT
                    id_pembayaran,
                    SUM(CASE WHEN jenis_surat = 'tagihan' THEN 1 ELSE 0 END) AS total_surat_tagihan,
                    SUM(CASE WHEN jenis_surat = 'panggilan_kepsek' THEN 1 ELSE 0 END) AS total_surat_panggilan,
                    MAX(id) AS max_surat_id,
                    MAX(created_at) AS last_surat_at
                FROM `pembayaran_surat_history`
                GROUP BY id_pembayaran
            ) sh ON sh.id_pembayaran = ids.id_pembayaran
            LEFT JOIN `pembayaran_surat_history` ls ON ls.id = sh.max_surat_id
        ";

        $rows = self::db()->findAll($sql);

        // Siapkan lookup nama siswa dari tabel master `siswa` untuk melengkapi baris import yang belum punya nama di Master ID
        $siswaNameLookup = [];
        try {
            foreach (self::db()->findAll("SELECT COALESCE(NULLIF(TRIM(nama_lengkap),''), TRIM(nama)) AS nama_siswa, jenjang, kelas FROM `siswa` WHERE is_active = 1") as $sr) {
                $nk = mb_strtolower(trim((string)($sr['nama_siswa'] ?? '')));
                if ($nk !== '' && !isset($siswaNameLookup[$nk])) {
                    $siswaNameLookup[$nk] = $sr;
                }
            }
        } catch (Throwable $e) {}

        $searchNorm = $search !== null ? mb_strtolower(trim($search)) : '';
        $unitNorm = $unitFilter !== null ? strtoupper(trim($unitFilter)) : '';

        $filtered = [];
        foreach ($rows as $r) {
            if (trim((string)($r['nama_siswa'] ?? '')) === '') {
                $candName = self::extractStudentNameFromText((string)($r['latest_text_1'] ?? ''));
                if ($candName !== '') {
                    $matchedS = $siswaNameLookup[mb_strtolower($candName)] ?? null;
                    if ($matchedS) {
                        $r['nama_siswa'] = trim((string)$matchedS['nama_siswa']);
                        if (trim((string)($r['kelas'] ?? '')) === '' && !empty($matchedS['kelas'])) {
                            $r['kelas'] = trim((string)$matchedS['kelas']);
                        }
                        if (trim((string)($r['unit'] ?? '')) === '' && !empty($matchedS['jenjang'])) {
                            $r['unit'] = trim((string)$matchedS['jenjang']);
                        }
                    } else {
                        $r['nama_siswa'] = $candName;
                    }
                }
            }
            $extraTxt = trim(($r['latest_text_1'] ?? '') . ' ' . ($r['latest_text_2'] ?? '') . ' ' . ($r['latest_text_3'] ?? ''));
            $detectedUnit = self::detectUnitFromText($r['unit'] ?? '', $r['kelas'] ?? '', $extraTxt);
            $r['unit_resolved'] = $detectedUnit;
            $r['total_import'] = (int)$r['total_import'];
            $r['total_wa_sent'] = (int)$r['total_wa_sent'];
            $r['total_wa_failed'] = (int)$r['total_wa_failed'];
            $r['total_wa_pending'] = (int)$r['total_wa_pending'];
            $r['total_surat_tagihan'] = (int)$r['total_surat_tagihan'];
            $r['total_surat_panggilan'] = (int)$r['total_surat_panggilan'];
            $r['total_surat'] = (int)$r['total_surat'];
            $r['total_penagihan'] = (int)$r['total_penagihan'];

            if ($unitNorm !== '' && $unitNorm !== 'ALL' && $detectedUnit !== $unitNorm) {
                continue;
            }
            if ($searchNorm !== '') {
                $hay = mb_strtolower(
                    ($r['id_pembayaran'] ?? '') . ' ' .
                    ($r['nama_siswa'] ?? '') . ' ' .
                    ($r['kelas'] ?? '') . ' ' .
                    ($r['no_wa'] ?? '') . ' ' .
                    $extraTxt
                );
                if (mb_strpos($hay, $searchNorm) === false) {
                    continue;
                }
            }
            $filtered[] = $r;
        }

        usort($filtered, static function (array $a, array $b) use ($sortBy): int {
            return match ($sortBy) {
                'most_wa' => ($b['total_wa_sent'] <=> $a['total_wa_sent'])
                    ?: ($b['total_import'] <=> $a['total_import'])
                    ?: strcmp((string)$b['last_billed_at'], (string)$a['last_billed_at']),
                'most_import' => ($b['total_import'] <=> $a['total_import'])
                    ?: ($b['total_penagihan'] <=> $a['total_penagihan'])
                    ?: strcmp((string)$b['last_billed_at'], (string)$a['last_billed_at']),
                'most_surat' => ($b['total_surat'] <=> $a['total_surat'])
                    ?: ($b['total_surat_panggilan'] <=> $a['total_surat_panggilan'])
                    ?: ($b['total_penagihan'] <=> $a['total_penagihan']),
                'latest' => strcmp((string)$b['last_billed_at'], (string)$a['last_billed_at']),
                default => ($b['total_penagihan'] <=> $a['total_penagihan'])
                    ?: ($b['total_wa_sent'] <=> $a['total_wa_sent'])
                    ?: ($b['total_import'] <=> $a['total_import'])
                    ?: strcmp((string)$b['last_billed_at'], (string)$a['last_billed_at']),
            };
        });

        if ($limit > 0 && count($filtered) > $limit) {
            $filtered = array_slice($filtered, 0, $limit);
        }

        return $filtered;
    }

    /**
     * Detail riwayat lengkap satu siswa: semua import & WA broadcast + semua Surat Tagihan & Surat Panggilan.
     */
    public static function getStudentFullHistory(string $idPembayaran): array
    {
        self::init();
        $idPembayaran = trim($idPembayaran);
        if ($idPembayaran === '') {
            return ['found' => false];
        }

        $master = self::db()->find("SELECT * FROM `pembayaran_siswa_master` WHERE id_pembayaran = ? LIMIT 1", [$idPembayaran]);

        $broadcastItems = self::db()->findAll("
            SELECT i.*, b.nama_batch, b.periode_label, b.kode_batch
            FROM `pembayaran_broadcast_items` i
            LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = i.batch_id
            WHERE i.id_pembayaran = ?
            ORDER BY i.created_at DESC, i.id DESC
        ", [$idPembayaran]);

        $suratHistory = self::db()->findAll("
            SELECT s.*, u.full_name AS creator_name
            FROM `pembayaran_surat_history` s
            LEFT JOIN `users` u ON u.id = s.created_by
            WHERE s.id_pembayaran = ?
            ORDER BY s.tanggal_surat DESC, s.id DESC
        ", [$idPembayaran]);

        $latestImport = $broadcastItems[0] ?? null;
        $latestSurat = $suratHistory[0] ?? null;

        $nama = trim((string)($master['nama_siswa'] ?? ''))
            ?: trim((string)($latestImport['nama_siswa'] ?? ''))
            ?: trim((string)($latestSurat['nama_siswa'] ?? ''));
        if ($nama === '' && $latestImport) {
            $nama = self::extractStudentNameFromText((string)($latestImport['text_1'] ?? ''));
        }
        $kelas = trim((string)($master['kelas'] ?? ''))
            ?: trim((string)($latestImport['kelas'] ?? ''))
            ?: trim((string)($latestSurat['kelas'] ?? ''));
        $noWa = trim((string)($master['no_wa'] ?? ''))
            ?: trim((string)($latestImport['no_wa'] ?? ''))
            ?: trim((string)($latestSurat['no_wa'] ?? ''));

        $extraTxt = $latestImport
            ? trim(($latestImport['text_1'] ?? '') . ' ' . ($latestImport['text_2'] ?? '') . ' ' . ($latestImport['text_3'] ?? ''))
            : '';
        $siswaMatch = self::lookupSiswaMasterForBilling($idPembayaran, $nama ?: $extraTxt);
        if ($siswaMatch) {
            if ($nama === '') {
                $nama = trim((string)($siswaMatch['nama_lengkap'] ?: ($siswaMatch['nama'] ?? '')));
            }
            if ($kelas === '' && !empty($siswaMatch['kelas'])) {
                $kelas = trim((string)$siswaMatch['kelas']);
            }
        }
        $unit = self::detectUnitFromText($master['unit'] ?? ($latestSurat['unit'] ?? ($siswaMatch['jenjang'] ?? '')), $kelas, $extraTxt);

        $totalImport = count($broadcastItems);
        $totalWaSent = 0;
        $totalWaFailed = 0;
        $totalWaPending = 0;
        foreach ($broadcastItems as $it) {
            if ($it['status'] === 'sent') $totalWaSent++;
            elseif ($it['status'] === 'failed') $totalWaFailed++;
            elseif ($it['status'] === 'pending') $totalWaPending++;
        }

        $totalSuratTagihan = 0;
        $totalSuratPanggilan = 0;
        foreach ($suratHistory as $s) {
            if ($s['jenis_surat'] === 'panggilan_kepsek') $totalSuratPanggilan++;
            else $totalSuratTagihan++;
        }

        // Bangun timeline kronologis gabungan
        $timeline = [];
        foreach ($broadcastItems as $it) {
            $timeline[] = [
                'type'       => 'broadcast',
                'timestamp'  => $it['sent_at'] ?: $it['created_at'],
                'title'      => 'Import & Tagihan WA — ' . ($it['nama_batch'] ?: ('Batch #' . $it['batch_id'])),
                'subtitle'   => $it['periode_label'] ?: ($it['kode_batch'] ?: ''),
                'status'     => $it['status'],
                'item_id'    => (int)$it['id'],
                'batch_id'   => (int)$it['batch_id'],
                'texts'      => array_values(array_filter([
                    $it['text_1'] ?? '',
                    $it['text_2'] ?? '',
                    $it['text_3'] ?? '',
                    $it['text_4'] ?? '',
                    $it['text_5'] ?? '',
                ], static fn($v) => trim((string)$v) !== '')),
                'last_error' => $it['last_error'] ?? null,
            ];
        }
        foreach ($suratHistory as $s) {
            $isPanggilan = ($s['jenis_surat'] === 'panggilan_kepsek');
            $timeline[] = [
                'type'        => $isPanggilan ? 'surat_panggilan' : 'surat_tagihan',
                'timestamp'   => $s['created_at'],
                'tanggal'     => $s['tanggal_surat'],
                'title'       => $isPanggilan
                    ? ('Surat Panggilan Kepsek Ke-' . self::toRoman((int)$s['panggilan_ke']))
                    : 'Surat Tagihan Resmi',
                'subtitle'    => 'No. ' . $s['nomor_surat'] . ' • ' . ($s['perihal'] ?? ''),
                'surat_id'    => (int)$s['id'],
                'nomor_surat' => $s['nomor_surat'],
                'unit'        => $s['unit'],
                'kepsek'      => $s['kepala_sekolah_nama'] ?? '',
                'jadwal'      => $isPanggilan ? trim(($s['jadwal_hari_tanggal'] ?? '') . ' ' . ($s['jadwal_waktu'] ?? '')) : '',
                'jatuh_tempo' => !$isPanggilan ? ($s['jatuh_tempo'] ?? '') : '',
                'texts'       => array_values(array_filter([
                    $s['text_1'] ?? '',
                    $s['text_2'] ?? '',
                    $s['text_3'] ?? '',
                    $s['text_4'] ?? '',
                    $s['text_5'] ?? '',
                ], static fn($v) => trim((string)$v) !== '')),
            ];
        }
        usort($timeline, static fn($a, $b) => strcmp((string)$b['timestamp'], (string)$a['timestamp']));

        return [
            'found'                 => ($master !== null || $totalImport > 0 || count($suratHistory) > 0),
            'id_pembayaran'         => $idPembayaran,
            'nama_siswa'            => $nama,
            'unit'                  => $unit,
            'kelas'                 => $kelas,
            'no_wa'                 => $noWa,
            'total_import'          => $totalImport,
            'total_wa_sent'         => $totalWaSent,
            'total_wa_failed'       => $totalWaFailed,
            'total_wa_pending'      => $totalWaPending,
            'total_surat_tagihan'   => $totalSuratTagihan,
            'total_surat_panggilan' => $totalSuratPanggilan,
            'total_penagihan'       => $totalImport + $totalSuratTagihan + $totalSuratPanggilan,
            'latest_import'         => $latestImport,
            'broadcast_items'       => $broadcastItems,
            'surat_history'         => $suratHistory,
            'timeline'              => $timeline,
        ];
    }

    // ══════════ SURAT TAGIHAN & SURAT PANGGILAN KEPALA SEKOLAH ══════════

    public static function getSuratList(
        ?string $jenis = null,
        ?string $unit = null,
        ?string $search = null,
        int $limit = 200
    ): array {
        self::init();
        $where = ['1=1'];
        $params = [];

        if ($jenis !== null && in_array($jenis, ['tagihan', 'panggilan_kepsek'], true)) {
            $where[] = 's.jenis_surat = ?';
            $params[] = $jenis;
        }
        if ($unit !== null && trim($unit) !== '' && strtoupper(trim($unit)) !== 'ALL') {
            $where[] = 's.unit = ?';
            $params[] = strtoupper(trim($unit));
        }
        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(s.nomor_surat LIKE ? OR s.id_pembayaran LIKE ? OR s.nama_siswa LIKE ? OR s.kelas LIKE ? OR s.perihal LIKE ?)';
            $params = array_merge($params, [$term, $term, $term, $term, $term]);
        }

        return self::db()->findAll("
            SELECT s.*, u.full_name AS creator_name, b.nama_batch
            FROM `pembayaran_surat_history` s
            LEFT JOIN `users` u ON u.id = s.created_by
            LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = s.batch_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.id DESC
            LIMIT {$limit}
        ", $params);
    }

    public static function getSuratById(int $id): ?array
    {
        self::init();
        return self::db()->find("
            SELECT s.*, u.full_name AS creator_name, b.nama_batch, b.periode_label
            FROM `pembayaran_surat_history` s
            LEFT JOIN `users` u ON u.id = s.created_by
            LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = s.batch_id
            WHERE s.id = ?
            LIMIT 1
        ", [$id]);
    }

    /**
     * Format resmi nama Orang Tua / Wali dari kolom nama_ayah & nama_ibu pada tabel siswa.
     */
    public static function formatNamaOrangTua(?string $namaAyah, ?string $namaIbu): string
    {
        $clean = static function (?string $raw): string {
            $s = trim((string)$raw);
            if ($s === '' || $s === '-' || strtolower($s) === 'null' || strtolower($s) === 'n/a') {
                return '';
            }
            return $s;
        };
        $ayah = $clean($namaAyah);
        $ibu  = $clean($namaIbu);

        if ($ayah !== '' && $ibu !== '') {
            $ayahLabel = preg_match('/^(bapak|bpk\.?|h\.?\s+bapak)/i', $ayah) ? $ayah : ('Bapak ' . $ayah);
            $ibuLabel  = preg_match('/^(ibu|ny\.?)/i', $ibu) ? $ibu : ('Ibu ' . $ibu);
            return $ayahLabel . ' / ' . $ibuLabel;
        }
        if ($ayah !== '') {
            return preg_match('/^(bapak|bpk\.?)/i', $ayah) ? $ayah : ('Bapak ' . $ayah);
        }
        if ($ibu !== '') {
            return preg_match('/^(ibu|ny\.?)/i', $ibu) ? $ibu : ('Ibu ' . $ibu);
        }
        return '';
    }

    /**
     * Cari 1 profil siswa di tabel master `siswa` berdasarkan id_pembayaran (id_siswa/nis/nisn) atau nama siswa.
     */
    public static function lookupSiswaMasterForBilling(?string $idPembayaran, ?string $namaSiswa): ?array
    {
        $idPay = trim((string)$idPembayaran);
        $nama  = trim((string)$namaSiswa);
        if ($idPay === '' && $nama === '') {
            return null;
        }

        try {
            if ($idPay !== '') {
                $row = self::db()->find("
                    SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, kelas, no_hp, telepon, nama_ayah, nama_ibu
                    FROM `siswa`
                    WHERE is_active = 1 AND (id_siswa = ? OR nis = ? OR nisn = ?)
                    ORDER BY id DESC
                    LIMIT 1
                ", [$idPay, $idPay, $idPay]);
                if ($row) {
                    return $row;
                }
            }
            if ($nama !== '') {
                $cleanNama = trim((string)preg_replace('/\s*\([^)]*\)\s*/', ' ', $nama));
                $cleanNama = trim((string)preg_replace('/^(nama\s+siswa\s*[:\-]\s*)/i', '', $cleanNama));
                if ($cleanNama !== '') {
                    $row = self::db()->find("
                        SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, kelas, no_hp, telepon, nama_ayah, nama_ibu
                        FROM `siswa`
                        WHERE is_active = 1 AND (
                            LOWER(TRIM(COALESCE(NULLIF(nama_lengkap, ''), nama))) = LOWER(?)
                            OR LOWER(nama_lengkap) LIKE LOWER(?)
                            OR LOWER(nama) LIKE LOWER(?)
                        )
                        ORDER BY
                            CASE WHEN LOWER(TRIM(COALESCE(NULLIF(nama_lengkap, ''), nama))) = LOWER(?) THEN 0 ELSE 1 END,
                            id DESC
                        LIMIT 1
                    ", [$cleanNama, '%' . $cleanNama . '%', '%' . $cleanNama . '%', $cleanNama]);
                    if ($row) {
                        return $row;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('lookupSiswaMasterForBilling error: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Live search dropdown siswa (seperti di modul Persuratan) untuk Surat Tagihan & Surat Panggilan Kepsek.
     * Menarik langsung data master `siswa` (termasuk nama ayah/ibu/wali, kelas, unit, no_hp) sekaligus
     * memadankan otomatis data import tagihan Excel (`id_pembayaran`, `text_1`..`text_5`) bila tersedia.
     */
    public static function searchSiswaForSurat(string $query = '', string $unit = '', int $limit = 40): array
    {
        self::init();
        $limit = max(10, min(80, $limit));
        $qTrim = trim($query);
        $unitUpper = strtoupper(trim($unit));

        $items = [];
        $seenKeys = [];

        try {
            $taRow = self::db()->find("SELECT id FROM `tahun_akademik` WHERE is_active = 1 LIMIT 1");
            $taId = (int)($taRow['id'] ?? 0);

            $where = ["is_active = 1"];
            $params = [];

            if ($taId > 0) {
                $cntTa = self::db()->find("SELECT COUNT(*) AS c FROM `siswa` WHERE is_active = 1 AND tahun_akademik_id = ?", [$taId]);
                if ((int)($cntTa['c'] ?? 0) > 0) {
                    $where[] = "tahun_akademik_id = ?";
                    $params[] = $taId;
                }
            }

            if ($unitUpper !== '' && $unitUpper !== 'ALL' && $unitUpper !== 'YAYASAN') {
                if ($unitUpper === 'PAUD') {
                    $where[] = "UPPER(TRIM(jenjang)) IN ('PAUD','TK','KB')";
                } else {
                    $where[] = "UPPER(TRIM(jenjang)) = ?";
                    $params[] = $unitUpper;
                }
            }

            if ($qTrim !== '') {
                $like = '%' . $qTrim . '%';
                $where[] = "(nama_lengkap LIKE ? OR nama LIKE ? OR nis LIKE ? OR nisn LIKE ? OR id_siswa LIKE ? OR kelas LIKE ? OR nama_ayah LIKE ? OR nama_ibu LIKE ?)";
                array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
            }

            $whereSql = implode(' AND ', $where);
            $rows = self::db()->findAll("
                SELECT id, id_siswa, nis, nisn, nama_lengkap, nama, jenjang, kelas, no_hp, telepon, nama_ayah, nama_ibu
                FROM `siswa`
                WHERE {$whereSql}
                ORDER BY kelas ASC, COALESCE(NULLIF(TRIM(nama_lengkap), ''), nama) ASC
                LIMIT {$limit}
            ", $params);

            foreach ($rows as $r) {
                $namaSiswa = trim((string)($r['nama_lengkap'] ?: ($r['nama'] ?? '')));
                if ($namaSiswa === '') {
                    continue;
                }
                $nis      = trim((string)($r['nis'] ?? ''));
                $nisn     = trim((string)($r['nisn'] ?? ''));
                $idSiswa  = trim((string)($r['id_siswa'] ?? ''));
                $kelas    = trim((string)($r['kelas'] ?? ''));
                $unitDet  = self::detectUnitFromText((string)($r['jenjang'] ?? ''), $kelas);
                $namaAyah = trim((string)($r['nama_ayah'] ?? ''));
                $namaIbu  = trim((string)($r['nama_ibu'] ?? ''));
                $namaWali = self::formatNamaOrangTua($namaAyah, $namaIbu);
                $noHp     = trim((string)($r['no_hp'] ?: ($r['telepon'] ?? '')));

                // Coba padankan dengan data import tagihan Excel / Master ID Pembayaran
                $matchedImport = null;
                $matchedMaster = null;
                try {
                    $idCandidates = array_values(array_unique(array_filter([$idSiswa, $nis, $nisn], static fn($v) => $v !== '')));
                    if (!empty($idCandidates)) {
                        $ph = implode(',', array_fill(0, count($idCandidates), '?'));
                        $matchedMaster = self::db()->find("SELECT * FROM `pembayaran_siswa_master` WHERE id_pembayaran IN ({$ph}) LIMIT 1", $idCandidates);
                        $matchedImport = self::db()->find("
                            SELECT i.*, b.nama_batch
                            FROM `pembayaran_broadcast_items` i
                            LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = i.batch_id
                            WHERE i.id_pembayaran IN ({$ph})
                            ORDER BY i.id DESC LIMIT 1
                        ", $idCandidates);
                    }
                    if (!$matchedImport) {
                        $matchedImport = self::db()->find("
                            SELECT i.*, b.nama_batch
                            FROM `pembayaran_broadcast_items` i
                            LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = i.batch_id
                            WHERE LOWER(TRIM(i.nama_siswa)) = LOWER(?) OR LOWER(i.text_1) LIKE LOWER(?)
                            ORDER BY i.id DESC LIMIT 1
                        ", [$namaSiswa, '%' . $namaSiswa . '%']);
                    }
                    if (!$matchedMaster && !$matchedImport) {
                        $matchedMaster = self::db()->find("
                            SELECT * FROM `pembayaran_siswa_master`
                            WHERE LOWER(TRIM(nama_siswa)) = LOWER(?)
                            ORDER BY id DESC LIMIT 1
                        ", [$namaSiswa]);
                    }
                } catch (Throwable $e) {}

                $isUuidIdSiswa = (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $idSiswa);
                $fallbackIdPay = ($nis !== '')
                    ? $nis
                    : (($nisn !== '')
                        ? $nisn
                        : ((!$isUuidIdSiswa && $idSiswa !== '') ? $idSiswa : ('SISWA-' . (int)$r['id'])));
                $resolvedIdPay = trim((string)($matchedImport['id_pembayaran'] ?? ($matchedMaster['id_pembayaran'] ?? ''))) ?: $fallbackIdPay;
                $resolvedNoWa = trim((string)($matchedMaster['no_wa'] ?? ($matchedImport['no_wa'] ?? ''))) ?: $noHp;

                $counts = null;
                if ($resolvedIdPay !== '') {
                    try {
                        $counts = self::db()->find("
                            SELECT
                                (SELECT COUNT(*) FROM `pembayaran_broadcast_items` WHERE id_pembayaran = ?) AS total_import,
                                (SELECT COUNT(*) FROM `pembayaran_broadcast_items` WHERE id_pembayaran = ? AND status = 'sent') AS total_wa_sent,
                                (SELECT COUNT(*) FROM `pembayaran_surat_history` WHERE id_pembayaran = ? AND jenis_surat = 'tagihan') AS total_surat_tagihan,
                                (SELECT COUNT(*) FROM `pembayaran_surat_history` WHERE id_pembayaran = ? AND jenis_surat = 'panggilan_kepsek') AS total_surat_panggilan
                        ", [$resolvedIdPay, $resolvedIdPay, $resolvedIdPay, $resolvedIdPay]);
                    } catch (Throwable $e) {}
                }

                $totalPgl = (int)($counts['total_surat_panggilan'] ?? 0);
                $totalTag = (int)($counts['total_surat_tagihan'] ?? 0);
                $totalImp = (int)($counts['total_import'] ?? 0);
                $totalWa  = (int)($counts['total_wa_sent'] ?? 0);

                $metaParts = array_values(array_filter([
                    $unitDet,
                    $kelas !== '' ? "Kelas {$kelas}" : '',
                    $nisn !== '' ? "NISN: {$nisn}" : ($nis !== '' ? "NIS: {$nis}" : ''),
                ]));

                $subParts = [];
                if ($namaWali !== '') {
                    $subParts[] = 'Orang Tua: ' . $namaWali;
                }
                if ($matchedImport || $matchedMaster) {
                    $subParts[] = 'ID Bayar: ' . $resolvedIdPay;
                }

                $items[] = [
                    'source'                => 'siswa',
                    'siswa_id'              => (int)$r['id'],
                    'label'                 => $namaSiswa . (!empty($metaParts) ? ' (' . implode(' • ', $metaParts) . ')' : ''),
                    'sublabel'              => implode(' • ', $subParts),
                    'has_import'            => (bool)$matchedImport,
                    'id_pembayaran'         => $resolvedIdPay,
                    'batch_id'              => $matchedImport ? (int)$matchedImport['batch_id'] : null,
                    'item_id'               => $matchedImport ? (int)$matchedImport['id'] : null,
                    'nama_batch'            => (string)($matchedImport['nama_batch'] ?? ''),
                    'nama_siswa'            => $namaSiswa,
                    'nama_ayah'             => $namaAyah,
                    'nama_ibu'              => $namaIbu,
                    'nama_wali'             => $namaWali !== '' ? $namaWali : 'Bapak/Ibu Orang Tua / Wali Murid',
                    'unit'                  => $unitDet,
                    'kelas'                 => $kelas,
                    'nis'                   => $nis,
                    'nisn'                  => $nisn,
                    'no_wa'                 => $resolvedNoWa,
                    'text_1'                => (string)($matchedImport['text_1'] ?? ''),
                    'text_2'                => (string)($matchedImport['text_2'] ?? ''),
                    'text_3'                => (string)($matchedImport['text_3'] ?? ''),
                    'text_4'                => (string)($matchedImport['text_4'] ?? ''),
                    'text_5'                => (string)($matchedImport['text_5'] ?? ''),
                    'total_import'          => $totalImp,
                    'total_wa_sent'         => $totalWa,
                    'total_surat_tagihan'   => $totalTag,
                    'total_surat_panggilan' => $totalPgl,
                    'next_panggilan_ke'     => $totalPgl + 1,
                ];
                $seenKeys[strtolower($resolvedIdPay)] = true;
                $seenKeys['name:' . strtolower($namaSiswa)] = true;
            }
        } catch (Throwable $e) {
            error_log('searchSiswaForSurat siswa query error: ' . $e->getMessage());
        }

        // Jika pencarian mengetik ID Pembayaran dari hasil import Excel yang belum cocok dengan tabel siswa, sertakan juga
        if ($qTrim !== '' && count($items) < $limit) {
            try {
                $impMatches = self::getBillingHistoryRanking($qTrim, ($unitUpper !== '' && $unitUpper !== 'ALL' && $unitUpper !== 'YAYASAN') ? $unitUpper : null, 'most_billed', 15);
                foreach ($impMatches as $im) {
                    $idP = trim((string)($im['id_pembayaran'] ?? ''));
                    $nmS = trim((string)($im['nama_siswa'] ?? ''));
                    if ($idP === '' || isset($seenKeys[strtolower($idP)])) {
                        continue;
                    }
                    $pref = self::getPrefillDataForSurat(null, $idP);
                    $items[] = [
                        'source'                => 'import',
                        'siswa_id'              => 0,
                        'label'                 => ($pref['nama_siswa'] ?: $idP) . ' (ID: ' . $idP . ($pref['kelas'] ? (' • Kelas ' . $pref['kelas']) : '') . ')',
                        'sublabel'              => 'Data Import Excel • Unit ' . $pref['unit'] . (!empty($pref['nama_wali']) ? (' • Orang Tua: ' . $pref['nama_wali']) : ''),
                        'has_import'            => true,
                        'id_pembayaran'         => $idP,
                        'batch_id'              => $pref['batch_id'],
                        'item_id'               => $pref['item_id'],
                        'nama_batch'            => $pref['nama_batch'],
                        'nama_siswa'            => $pref['nama_siswa'],
                        'nama_ayah'             => $pref['nama_ayah'] ?? '',
                        'nama_ibu'              => $pref['nama_ibu'] ?? '',
                        'nama_wali'             => $pref['nama_wali'] ?: 'Bapak/Ibu Orang Tua / Wali Murid',
                        'unit'                  => $pref['unit'],
                        'unit_detected'         => !empty($pref['unit_detected']),
                        'kelas'                 => $pref['kelas'],
                        'nis'                   => '',
                        'nisn'                  => '',
                        'no_wa'                 => $pref['no_wa'],
                        'text_1'                => $pref['text_1'],
                        'text_2'                => $pref['text_2'],
                        'text_3'                => $pref['text_3'],
                        'text_4'                => $pref['text_4'],
                        'text_5'                => $pref['text_5'],
                        'total_import'          => $pref['total_import'],
                        'total_wa_sent'         => $pref['total_wa_sent'],
                        'total_surat_tagihan'   => $pref['total_surat_tagihan'],
                        'total_surat_panggilan' => $pref['total_surat_panggilan'],
                        'next_panggilan_ke'     => $pref['next_panggilan_ke'],
                    ];
                    $seenKeys[strtolower($idP)] = true;
                }
            } catch (Throwable $e) {}
        }

        return $items;
    }

    /**
     * Daftar siswa hasil import terbaru untuk dropdown pemilihan cepat saat generate surat.
     */
    public static function getImportedStudentOptions(int $limit = 300): array
    {
        return self::getBillingHistoryRanking(null, null, 'most_billed', $limit);
    }

    /**
     * Ambil payload prefill otomatis dari 1 item import atau id_pembayaran untuk form Generate Surat.
     */
    public static function getPrefillDataForSurat(?int $itemId = null, ?string $idPembayaran = null): array
    {
        self::init();
        $item = null;
        if ($itemId !== null && $itemId > 0) {
            $item = self::db()->find("
                SELECT i.*, b.nama_batch, b.periode_label
                FROM `pembayaran_broadcast_items` i
                LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = i.batch_id
                WHERE i.id = ? LIMIT 1
            ", [$itemId]);
            if ($item) {
                $idPembayaran = (string)$item['id_pembayaran'];
            }
        }

        $idPembayaran = trim((string)$idPembayaran);
        if (!$item && $idPembayaran !== '') {
            $item = self::db()->find("
                SELECT i.*, b.nama_batch, b.periode_label
                FROM `pembayaran_broadcast_items` i
                LEFT JOIN `pembayaran_broadcast_batch` b ON b.id = i.batch_id
                WHERE i.id_pembayaran = ?
                ORDER BY i.id DESC
                LIMIT 1
            ", [$idPembayaran]);
        }

        $master = $idPembayaran !== ''
            ? self::db()->find("SELECT * FROM `pembayaran_siswa_master` WHERE id_pembayaran = ? LIMIT 1", [$idPembayaran])
            : null;

        $counts = $idPembayaran !== '' ? self::db()->find("
            SELECT
                (SELECT COUNT(*) FROM `pembayaran_broadcast_items` WHERE id_pembayaran = ?) AS total_import,
                (SELECT COUNT(*) FROM `pembayaran_broadcast_items` WHERE id_pembayaran = ? AND status = 'sent') AS total_wa_sent,
                (SELECT COUNT(*) FROM `pembayaran_surat_history` WHERE id_pembayaran = ? AND jenis_surat = 'tagihan') AS total_surat_tagihan,
                (SELECT COUNT(*) FROM `pembayaran_surat_history` WHERE id_pembayaran = ? AND jenis_surat = 'panggilan_kepsek') AS total_surat_panggilan
        ", [$idPembayaran, $idPembayaran, $idPembayaran, $idPembayaran]) : null;

        $namaSiswa = trim((string)($master['nama_siswa'] ?? '')) ?: trim((string)($item['nama_siswa'] ?? ''));
        $kelas = trim((string)($master['kelas'] ?? '')) ?: trim((string)($item['kelas'] ?? ''));
        $noWa = trim((string)($master['no_wa'] ?? '')) ?: trim((string)($item['no_wa'] ?? ''));
        $extraTxt = $item ? trim(($item['text_1'] ?? '') . ' ' . ($item['text_2'] ?? '') . ' ' . ($item['text_3'] ?? '')) : '';

        // Lengkapi otomatis nama orang tua / kelas / unit / HP dari master tabel `siswa` bila cocok
        $siswaRow = self::lookupSiswaMasterForBilling($idPembayaran, $namaSiswa ?: $extraTxt);
        $namaAyah = '';
        $namaIbu  = '';
        $namaWali = '';
        if ($siswaRow) {
            if ($namaSiswa === '') {
                $namaSiswa = trim((string)($siswaRow['nama_lengkap'] ?: ($siswaRow['nama'] ?? '')));
            }
            if ($kelas === '') {
                $kelas = trim((string)($siswaRow['kelas'] ?? ''));
            }
            if ($noWa === '') {
                $noWa = trim((string)($siswaRow['no_hp'] ?: ($siswaRow['telepon'] ?? '')));
            }
            $namaAyah = trim((string)($siswaRow['nama_ayah'] ?? ''));
            $namaIbu  = trim((string)($siswaRow['nama_ibu'] ?? ''));
            $namaWali = self::formatNamaOrangTua($namaAyah, $namaIbu);
        }

        $unitDetected = self::detectUnitFromText(
            trim((string)($master['unit'] ?? '')) ?: trim((string)($siswaRow['jenjang'] ?? '')),
            $kelas,
            $extraTxt,
            ''
        );
        $unit = $unitDetected !== '' ? $unitDetected : 'SD';

        $totalPanggilan = (int)($counts['total_surat_panggilan'] ?? 0);

        return [
            'id_pembayaran'        => $idPembayaran,
            'batch_id'             => $item ? (int)$item['batch_id'] : null,
            'item_id'              => $item ? (int)$item['id'] : null,
            'nama_batch'           => $item['nama_batch'] ?? '',
            'nama_siswa'           => $namaSiswa,
            'nama_ayah'            => $namaAyah,
            'nama_ibu'             => $namaIbu,
            'nama_wali'            => $namaWali,
            'unit'                 => $unit,
            'unit_detected'        => $unitDetected !== '',
            'kelas'                => $kelas,
            'no_wa'                => $noWa,
            'text_1'               => (string)($item['text_1'] ?? ''),
            'text_2'               => (string)($item['text_2'] ?? ''),
            'text_3'               => (string)($item['text_3'] ?? ''),
            'text_4'               => (string)($item['text_4'] ?? ''),
            'text_5'               => (string)($item['text_5'] ?? ''),
            'total_import'         => (int)($counts['total_import'] ?? 0),
            'total_wa_sent'        => (int)($counts['total_wa_sent'] ?? 0),
            'total_surat_tagihan'  => (int)($counts['total_surat_tagihan'] ?? 0),
            'total_surat_panggilan'=> $totalPanggilan,
            'next_panggilan_ke'    => $totalPanggilan + 1,
        ];
    }

    /**
     * Simpan & generate Surat Tagihan atau Surat Panggilan Kepala Sekolah ke tabel history.
     */
    public static function createSurat(array $data, ?int $userId = null): array
    {
        self::init();

        $jenis = trim((string)($data['jenis_surat'] ?? 'tagihan'));
        if (!in_array($jenis, ['tagihan', 'panggilan_kepsek'], true)) {
            $jenis = 'tagihan';
        }

        $idPembayaran = trim((string)($data['id_pembayaran'] ?? ''));
        if ($idPembayaran === '') {
            throw new InvalidArgumentException('ID Pembayaran siswa wajib diisi.');
        }

        $itemId = !empty($data['item_id']) ? (int)$data['item_id'] : null;
        $batchId = !empty($data['batch_id']) ? (int)$data['batch_id'] : null;

        // Tarik prefill untuk melengkapi data yang kosong
        $prefill = self::getPrefillDataForSurat($itemId, $idPembayaran);
        if (!$itemId && !empty($prefill['item_id'])) $itemId = (int)$prefill['item_id'];
        if (!$batchId && !empty($prefill['batch_id'])) $batchId = (int)$prefill['batch_id'];

        $namaSiswa = trim((string)($data['nama_siswa'] ?? '')) ?: ($prefill['nama_siswa'] ?: null);
        $namaWali  = trim((string)($data['nama_wali'] ?? '')) ?: 'Bapak/Ibu Orang Tua/Wali Murid';
        $kelas     = trim((string)($data['kelas'] ?? '')) ?: ($prefill['kelas'] ?: null);
        $noWa      = trim((string)($data['no_wa'] ?? '')) ?: ($prefill['no_wa'] ?: null);

        $explicitUnit = strtoupper(trim((string)($data['unit'] ?? '')));
        if (in_array($explicitUnit, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $unit = $explicitUnit;
        } else {
            $unit = self::detectUnitFromText(
                $explicitUnit ?: $prefill['unit'],
                $kelas,
                (string)($data['text_1'] ?? $prefill['text_1'])
            );
        }

        $tanggalSurat = trim((string)($data['tanggal_surat'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSurat)) {
            $tanggalSurat = date('Y-m-d');
        }

        $nomorSurat = trim((string)($data['nomor_surat'] ?? ''));
        if ($nomorSurat === '') {
            $nomorSurat = self::generateNextNomorSurat($jenis, $unit, $tanggalSurat);
        }

        // Ambil Kepala Sekolah langsung dari Pengaturan Sistem sesuai unit
        $schoolConfigs = self::getSystemSchoolConfigs();
        $schoolCfg = $schoolConfigs[$unit] ?? $schoolConfigs['SD'];
        $kepsekNama = trim((string)($schoolCfg['kepala_sekolah'] ?? ''));
        $kepsekNip  = trim((string)($schoolCfg['nip_kepsek'] ?? ''));
        $kepsekJab  = trim((string)($schoolCfg['jabatan_kepsek'] ?? ('Kepala ' . ($schoolCfg['nama_sekolah'] ?? $unit))));

        // Ambil Bendahara Yayasan untuk tanda tangan bagian keuangan
        $bendahara = self::getBendaharaInfo();
        $keuNama = trim((string)($data['penandatangan_keuangan_nama'] ?? '')) ?: $bendahara['nama'];
        $keuNiy  = $bendahara['niy'];
        $keuJab  = trim((string)($data['penandatangan_keuangan_jabatan'] ?? '')) ?: $bendahara['jabatan'];

        $panggilanKe = max(1, (int)($data['panggilan_ke'] ?? $prefill['next_panggilan_ke'] ?? 1));

        $defaultPerihal = $jenis === 'panggilan_kepsek'
            ? ('Surat Panggilan Orang Tua / Wali Murid (Panggilan Ke-' . self::toRoman($panggilanKe) . ')')
            : 'Pemberitahuan & Tagihan Pembayaran Biaya Pendidikan';
        $perihal = trim((string)($data['perihal'] ?? '')) ?: $defaultPerihal;
        $defaultLampiran = $jenis === 'tagihan' ? '1 (Satu) Lembar Rincian Tagihan' : '-';
        $lampiran = trim((string)($data['lampiran'] ?? ''));
        if ($lampiran === '' || ($jenis === 'tagihan' && $lampiran === '-')) {
            $lampiran = $defaultLampiran;
        }

        $text1 = array_key_exists('text_1', $data) ? trim((string)$data['text_1']) : ($prefill['text_1'] ?? '');
        $text2 = array_key_exists('text_2', $data) ? trim((string)$data['text_2']) : ($prefill['text_2'] ?? '');
        $text3 = array_key_exists('text_3', $data) ? trim((string)$data['text_3']) : ($prefill['text_3'] ?? '');
        $text4 = array_key_exists('text_4', $data) ? trim((string)$data['text_4']) : ($prefill['text_4'] ?? '');
        $text5 = array_key_exists('text_5', $data) ? trim((string)$data['text_5']) : ($prefill['text_5'] ?? '');

        $totalTagihanTeks = trim((string)($data['total_tagihan_teks'] ?? '')) ?: null;
        $jatuhTempo = trim((string)($data['jatuh_tempo'] ?? '')) ?: null;
        $infoRekening = trim((string)($data['info_rekening'] ?? '')) ?: null;
        $catatanTambahan = trim((string)($data['catatan_tambahan'] ?? '')) ?: null;

        $jadwalHariTgl = trim((string)($data['jadwal_hari_tanggal'] ?? '')) ?: null;
        $jadwalWaktu   = trim((string)($data['jadwal_waktu'] ?? '')) ?: null;
        $jadwalTempat  = trim((string)($data['jadwal_tempat'] ?? '')) ?: ('Ruang Kepala Sekolah ' . ($schoolCfg['nama_sekolah'] ?? $unit));
        $jadwalAgenda  = trim((string)($data['jadwal_agenda'] ?? '')) ?: 'Silaturahmi dan Koordinasi Penyelesaian Administrasi Pembayaran Pendidikan Ananda';

        $jumlahPenagihanSaatBuat = (int)$prefill['total_import']
            + (int)$prefill['total_surat_tagihan']
            + (int)$prefill['total_surat_panggilan'];

        $suratId = (int)self::db()->insert('pembayaran_surat_history', [
            'jenis_surat'                    => $jenis,
            'nomor_surat'                    => $nomorSurat,
            'tanggal_surat'                  => $tanggalSurat,
            'id_pembayaran'                  => $idPembayaran,
            'batch_id'                       => $batchId,
            'item_id'                        => $itemId,
            'nama_siswa'                     => $namaSiswa,
            'nama_wali'                      => $namaWali,
            'unit'                           => $unit,
            'kelas'                          => $kelas,
            'no_wa'                          => $noWa,
            'perihal'                        => $perihal,
            'lampiran'                       => $lampiran,
            'text_1'                         => $text1 !== '' ? $text1 : null,
            'text_2'                         => $text2 !== '' ? $text2 : null,
            'text_3'                         => $text3 !== '' ? $text3 : null,
            'text_4'                         => $text4 !== '' ? $text4 : null,
            'text_5'                         => $text5 !== '' ? $text5 : null,
            'total_tagihan_teks'             => $totalTagihanTeks,
            'jatuh_tempo'                    => $jatuhTempo,
            'info_rekening'                  => $infoRekening,
            'catatan_tambahan'               => $catatanTambahan,
            'panggilan_ke'                   => $panggilanKe,
            'jadwal_hari_tanggal'            => $jadwalHariTgl,
            'jadwal_waktu'                   => $jadwalWaktu,
            'jadwal_tempat'                  => $jenis === 'panggilan_kepsek' ? $jadwalTempat : null,
            'jadwal_agenda'                  => $jenis === 'panggilan_kepsek' ? $jadwalAgenda : null,
            'kepala_sekolah_nama'            => $kepsekNama !== '' ? $kepsekNama : null,
            'kepala_sekolah_nip'             => $kepsekNip !== '' ? $kepsekNip : null,
            'kepala_sekolah_jabatan'         => $kepsekJab,
            'penandatangan_keuangan_nama'    => $keuNama !== '' ? $keuNama : null,
            'penandatangan_keuangan_niy'     => $keuNiy !== '' ? $keuNiy : null,
            'penandatangan_keuangan_jabatan' => $keuJab,
            'jumlah_penagihan_saat_buat'     => $jumlahPenagihanSaatBuat,
            'created_by'                     => $userId,
        ]);

        // Sinkronkan unit/nama ke master bila belum tercatat
        try {
            self::db()->query("
                INSERT INTO `pembayaran_siswa_master` (id_pembayaran, nama_siswa, unit, kelas, no_wa)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    nama_siswa = COALESCE(NULLIF(nama_siswa, ''), VALUES(nama_siswa)),
                    unit = COALESCE(NULLIF(unit, ''), VALUES(unit)),
                    kelas = COALESCE(NULLIF(kelas, ''), VALUES(kelas)),
                    no_wa = COALESCE(NULLIF(no_wa, ''), VALUES(no_wa)),
                    updated_at = NOW()
            ", [$idPembayaran, $namaSiswa, $unit, $kelas, $noWa]);
        } catch (Throwable $e) {
        }

        return self::getSuratById($suratId) ?? ['id' => $suratId, 'nomor_surat' => $nomorSurat];
    }

    public static function deleteSurat(int $id): bool
    {
        self::init();
        $row = self::getSuratById($id);
        if (!$row) {
            return false;
        }
        self::db()->query("DELETE FROM `pembayaran_surat_history` WHERE id = ?", [$id]);
        return true;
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
