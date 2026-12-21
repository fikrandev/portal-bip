<?php
/**
 * KpiModel - Model Modul Data KPI (Key Performance Indicator) Pegawai
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur:
 * - Folder KPI per periode & unit (misal: KPI Ganjil 2026)
 * - Data KPI terfilter unit sesuai Penugasan Pegawai aktif (pegawai_penugasan -> master_unit_tugas)
 * - Upload File PDF & File Link KPI dari Akun Personal maupun Admin
 * - Data Penilaian KPI (Nilai 0-100, Predikat, Catatan Penilai, Simpan Massal & Export Excel)
 * - Riwayat & Grafik Perkembangan Nilai KPI per Pegawai lintas folder/periode
 * - Broadcast Link Pengumpulan berdasarkan Filter Unit (WhatsApp + Push Notifikasi & Lonceng)
 * - Approval / Penolakan oleh Admin (+ Alasan Penolakan) dengan notifikasi otomatis WA + Push Notifikasi
 * - Granular RBAC permissions
 */

class KpiModel
{
    private static bool $initialized = false;

    public static function db(): Database
    {
        return Database::getInstance();
    }

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $needsSchema = true;
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_kpi', 'v4')) {
            $needsSchema = false;
        }

        if ($needsSchema) {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `kpi_folders` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_folder` VARCHAR(180) NOT NULL,
                    `semester` VARCHAR(30) NOT NULL DEFAULT 'Ganjil',
                    `tahun` SMALLINT(4) NOT NULL DEFAULT 2026,
                    `unit` VARCHAR(80) NOT NULL DEFAULT 'Semua Unit',
                    `batas_tanggal` DATETIME DEFAULT NULL,
                    `status` ENUM('aktif','tutup') NOT NULL DEFAULT 'aktif',
                    `keterangan` TEXT DEFAULT NULL,
                    `broadcast_count` INT(11) NOT NULL DEFAULT 0,
                    `last_broadcast_at` DATETIME DEFAULT NULL,
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_kf_unit_status` (`unit`, `status`),
                    KEY `idx_kf_tahun` (`tahun`, `semester`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `kpi_submissions` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `folder_id` INT(11) NOT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `unit_penugasan` VARCHAR(100) DEFAULT NULL,
                    `jabatan_penugasan` VARCHAR(150) DEFAULT NULL,
                    `file_pdf` VARCHAR(255) DEFAULT NULL,
                    `file_pdf_nama` VARCHAR(200) DEFAULT NULL,
                    `file_link` VARCHAR(500) DEFAULT NULL,
                    `catatan_pegawai` TEXT DEFAULT NULL,
                    `nilai_kpi` DECIMAL(6,2) DEFAULT NULL,
                    `predikat` VARCHAR(40) DEFAULT NULL,
                    `penghargaan` VARCHAR(150) DEFAULT NULL,
                    `keterangan_penghargaan` TEXT DEFAULT NULL,
                    `catatan_penilai` TEXT DEFAULT NULL,
                    `dinilai_oleh` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `dinilai_oleh_nama` VARCHAR(150) DEFAULT NULL,
                    `dinilai_at` DATETIME DEFAULT NULL,
                    `status` ENUM('belum','menunggu','disetujui','ditolak') NOT NULL DEFAULT 'belum',
                    `alasan_penolakan` TEXT DEFAULT NULL,
                    `approved_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `approved_by_nama` VARCHAR(150) DEFAULT NULL,
                    `approved_at` DATETIME DEFAULT NULL,
                    `submitted_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `submitted_at` DATETIME DEFAULT NULL,
                    `sumber` ENUM('personal','web_admin') NOT NULL DEFAULT 'personal',
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_kpi_folder_pegawai` (`folder_id`, `pegawai_id`),
                    KEY `idx_ks_folder_status` (`folder_id`, `status`),
                    KEY `idx_ks_pegawai` (`pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `kpi_logs` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `folder_id` INT(11) NOT NULL,
                    `submission_id` INT(11) DEFAULT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `aksi` VARCHAR(40) NOT NULL,
                    `nilai_kpi` DECIMAL(6,2) DEFAULT NULL,
                    `keterangan` TEXT DEFAULT NULL,
                    `actor_id` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `actor_nama` VARCHAR(150) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_kl_pegawai` (`pegawai_id`, `created_at`),
                    KEY `idx_kl_folder` (`folder_id`, `created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `kpi_form_tokens` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `folder_id` INT(11) NOT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `token` VARCHAR(64) NOT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_kft_folder_pegawai` (`folder_id`, `pegawai_id`),
                    UNIQUE KEY `uk_kft_token` (`token`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `kpi_spinner_turns` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `folder_id` INT(11) NOT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `urutan` INT(11) NOT NULL DEFAULT 1,
                    `durasi_detik` INT(11) DEFAULT NULL,
                    `picked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `picked_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_kst_folder_pegawai` (`folder_id`, `pegawai_id`),
                    KEY `idx_kst_folder_urutan` (`folder_id`, `urutan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Migrasi idempoten kolom Penghargaan / Terbaik pada kpi_submissions
            try {
                $colPenghargaan = $pdo->query("SHOW COLUMNS FROM `kpi_submissions` LIKE 'penghargaan'")->fetch();
                if (!$colPenghargaan) {
                    $pdo->exec("ALTER TABLE `kpi_submissions` ADD COLUMN `penghargaan` VARCHAR(150) DEFAULT NULL AFTER `predikat`");
                }
                $colKetPenghargaan = $pdo->query("SHOW COLUMNS FROM `kpi_submissions` LIKE 'keterangan_penghargaan'")->fetch();
                if (!$colKetPenghargaan) {
                    $pdo->exec("ALTER TABLE `kpi_submissions` ADD COLUMN `keterangan_penghargaan` TEXT DEFAULT NULL AFTER `penghargaan`");
                }
            } catch (Throwable $e) {
                error_log('KpiModel award columns migration note: ' . $e->getMessage());
            }

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_kpi', 'v4');
            }
        }

        self::ensureModuleAndPermissions();
    }

    /**
     * Daftarkan modul Data KPI & seluruh granular RBAC permissions secara idempoten
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_kpi_rbac', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>';

            $mod = self::db()->find("SELECT id, name, module_group, route, is_active FROM `modules` WHERE slug = 'kelola-kpi' LIMIT 1");
            if (!$mod) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES (?, 'kelola-kpi', ?, 'Kepegawaian', ?, '#0284c7', '/kelola-kpi', 32, 1, NOW(), NOW())
                ", [
                    'Data KPI',
                    'Pengelolaan folder periode KPI, pengumpulan file PDF/link dari akun personal, penilaian KPI, grafik perkembangan, approval, dan broadcast WA/Push per unit.',
                    $iconSvg,
                ]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$mod['id'];
                self::db()->query(
                    "UPDATE `modules` SET `name` = 'Data KPI', `description` = ?, `route` = '/kelola-kpi', `is_active` = 1, `updated_at` = NOW() WHERE id = ?",
                    [
                        'Pengelolaan folder periode KPI, pengumpulan file PDF/link dari akun personal, penilaian KPI, grafik perkembangan, approval, dan broadcast WA/Push per unit.',
                        $modId,
                    ]
                );
            }

            $perms = [
                ['kpi.dashboard',          'Dashboard Data KPI',               'Melihat ringkasan capaian KPI, rata-rata nilai & progres pengumpulan'],
                ['kpi.folder.view',        'Lihat Folder Periode KPI',         'Melihat daftar folder periode pengumpulan KPI per unit'],
                ['kpi.folder.create',      'Buat Folder Periode KPI',          'Membuat folder periode pengumpulan KPI baru'],
                ['kpi.folder.update',      'Ubah & Buka/Tutup Folder KPI',     'Mengedit jadwal buka/tutup & status folder periode KPI'],
                ['kpi.folder.delete',      'Hapus Folder Periode KPI',         'Menghapus folder periode KPI'],
                ['kpi.data.view',          'Lihat Data Pengumpulan KPI',       'Melihat daftar pegawai, file PDF, link Canva & status pengumpulan KPI'],
                ['kpi.data.create',        'Kumpulkan / Upload File KPI',      'Mengunggah file PDF, link & skor pengumpulan KPI'],
                ['kpi.data.update',        'Edit Data Pengumpulan KPI',        'Memperbarui file/link atau data pengumpulan KPI'],
                ['kpi.data.delete',        'Hapus Data Pengumpulan KPI',       'Menghapus berkas pengumpulan KPI'],
                ['kpi.data.broadcast',     'Broadcast Link Pengumpulan KPI',   'Mengirim link form KPI personal via WhatsApp & Push Notifikasi'],
                ['kpi.penilaian.view',     'Lihat Data Penilaian KPI',         'Melihat halaman & tabel penilaian KPI pegawai'],
                ['kpi.penilaian.create',   'Input Nilai KPI Pegawai',          'Mengisi skor penilaian KPI & predikat pegawai'],
                ['kpi.penilaian.update',   'Edit Nilai & Catatan KPI',         'Memperbarui skor penilaian & catatan evaluator KPI'],
                ['kpi.penilaian.approve',  'Approve & Tolak Pengumpulan KPI',  'Menyetujui atau menolak pengumpulan KPI beserta alasan & notif WA/Push'],
                ['kpi.riwayat.view',       'Lihat Riwayat & Perkembangan KPI', 'Melihat tren riwayat nilai & grafik perkembangan KPI pegawai'],
                ['kpi.riwayat.export',     'Cetak & Export Laporan KPI',       'Mencetak/mengekspor rekapitulasi capaian KPI'],
            ];

            $hasMp = !empty($pdo->query("SHOW TABLES LIKE 'module_permissions'")->fetchAll());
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
                    self::db()->query("UPDATE `permissions` SET `name` = ?, `description` = ?, `module_id` = ? WHERE id = ?", [$name, $desc, $modId, $permId]);
                }
                $slugToId[$slug] = $permId;
                if ($hasMp && $modId > 0 && $permId > 0) {
                    self::db()->query("INSERT IGNORE INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$modId, $permId]);
                }
            }

            $stmtGrant = $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`, `granted_at`) VALUES (?, ?, NOW())");
            $adminRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('super_admin','super-admin','admin','operator') OR LOWER(name) LIKE '%admin%'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($adminRoles as $rid) {
                foreach ($slugToId as $pid) {
                    $stmtGrant->execute([(int)$rid, (int)$pid]);
                }
            }

            // Pastikan role personal/guru/pegawai otomatis mendapat akses lihat & upload KPI agar langsung muncul di dashboard personal
            $personalRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('guru','pegawai','personal','staff','staf','support_system','karyawan') OR LOWER(name) LIKE '%guru%' OR LOWER(name) LIKE '%pegawai%'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($personalRoles as $rid) {
                foreach (['kpi.dashboard', 'kpi.data.view', 'kpi.data.create', 'kpi.riwayat.view'] as $ps) {
                    if (!empty($slugToId[$ps])) {
                        $stmtGrant->execute([(int)$rid, (int)$slugToId[$ps]]);
                    }
                }
            }

            if (class_exists('RBAC')) {
                RBAC::clearCache();
            }
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_kpi_rbac', 'v1');
            }
        } catch (Throwable $e) {
            error_log('KpiModel ensureModuleAndPermissions warning: ' . $e->getMessage());
        }
    }

    public static function normalizeUnit(?string $unit): string
    {
        $u = trim((string)$unit);
        if ($u === '' || strcasecmp($u, 'Semua Unit') === 0 || strcasecmp($u, 'ALL') === 0) {
            return '';
        }
        $up = strtoupper(preg_replace('/\s+/', ' ', $u));
        if (in_array($up, ['TK', 'KB', 'PAUD/TK', 'TK/PAUD', 'PAUD IT', 'TK IT', 'PAUDIT', 'TKIT'], true) || preg_match('/^(PAUD|TK|KB)\b/', $up)) {
            return 'PAUD';
        }
        if (preg_match('/^(SD|SMP|SMA)(?:\s*IT)?\b/', $up, $m)) {
            return $m[1];
        }
        if (str_contains($up, 'YAYASAN')) {
            return 'Yayasan';
        }
        return $u;
    }

    public static function getAllowedUnitsForUser(): array
    {
        if (!class_exists('Auth') || !Auth::isJenjangRestricted()) {
            return []; // kosong = semua unit
        }
        $out = [];
        foreach (Auth::getAllowedJenjang() as $j) {
            $n = self::normalizeUnit((string)$j);
            if ($n !== '' && !in_array($n, $out, true)) {
                $out[] = $n;
            }
        }
        return $out;
    }

    /**
     * Daftar unit resmi dari Penugasan Pegawai aktif + master_unit_tugas (menghormati RBAC jenjang)
     */
    public static function getUnitsList(): array
    {
        $units = [];
        $seen = [];
        try {
            $rows = self::db()->findAll("
                SELECT DISTINCT TRIM(mu.nama) AS unit_nama
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                INNER JOIN `pegawai` p ON p.id = pp.pegawai_id AND p.is_active = 1
                WHERE pp.status = 'Aktif'
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
                ORDER BY mu.id ASC, unit_nama ASC
            ");
            foreach ($rows as $r) {
                $u = trim((string)($r['unit_nama'] ?? ''));
                if ($u !== '' && !isset($seen[strtolower($u)])) {
                    $seen[strtolower($u)] = true;
                    $units[] = $u;
                }
            }
        } catch (Throwable $e) {}

        try {
            $master = self::db()->findAll("SELECT TRIM(nama) AS unit_nama FROM `master_unit_tugas` WHERE nama IS NOT NULL AND TRIM(nama) != '' ORDER BY id ASC, nama ASC");
            foreach ($master as $r) {
                $u = trim((string)($r['unit_nama'] ?? ''));
                if ($u !== '' && !isset($seen[strtolower($u)])) {
                    $seen[strtolower($u)] = true;
                    $units[] = $u;
                }
            }
        } catch (Throwable $e) {}

        if (empty($units)) {
            $units = ['Yayasan', 'PAUD', 'SD', 'SMP', 'SMA'];
        }

        $allowed = self::getAllowedUnitsForUser();
        if (!empty($allowed)) {
            $allowedLow = array_map(static fn($v) => strtolower(self::normalizeUnit($v)), $allowed);
            $filtered = array_values(array_filter($units, static function ($u) use ($allowedLow) {
                return in_array(strtolower(self::normalizeUnit($u)), $allowedLow, true);
            }));
            if (!empty($filtered)) {
                return $filtered;
            }
        }

        return $units;
    }

    public static function computePredikat(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }
        if ($nilai >= 3.50) return 'Sangat Baik';
        if ($nilai >= 3.00) return 'Baik';
        if ($nilai >= 2.00) return 'Cukup';
        return 'Kurang';
    }

    public static function formatTanggalIndo(?string $dt, bool $withTime = false): string
    {
        if (!$dt) return '-';
        $ts = strtotime($dt);
        if (!$ts) return (string)$dt;
        $bln = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $base = date('d', $ts) . ' ' . ($bln[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
        return $withTime ? ($base . ' ' . date('H:i', $ts)) : $base;
    }

    // =========================================================================
    // 1. FOLDER PERIODE KPI & DEADLINE HELPERS (WITA / Asia/Makassar)
    // =========================================================================

    public static function getWitaTimezone(): DateTimeZone
    {
        return new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'Asia/Makassar');
    }

    public static function nowWitaTimestamp(): int
    {
        return (new DateTimeImmutable('now', self::getWitaTimezone()))->getTimestamp();
    }

    public static function parseWitaTimestamp(?string $raw): ?int
    {
        $clean = trim((string)$raw);
        if ($clean === '') {
            return null;
        }
        $norm = str_replace('T', ' ', $clean);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $norm)) {
            $norm .= ' 23:59:59';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}$/', $norm)) {
            $norm .= ':59';
        }
        try {
            $dt = new DateTimeImmutable($norm, self::getWitaTimezone());
            return $dt->getTimestamp();
        } catch (Throwable $e) {
            $ts = strtotime($clean);
            return ($ts !== false) ? $ts : null;
        }
    }

    public static function getRemainingSeconds(?array $folder): ?int
    {
        if (!$folder || empty($folder['batas_tanggal'])) {
            return null;
        }
        $ts = self::parseWitaTimestamp((string)$folder['batas_tanggal']);
        if ($ts === null) {
            return null;
        }
        return max(0, $ts - self::nowWitaTimestamp());
    }

    public static function isFolderExpired(?array $folder): bool
    {
        if (!$folder || empty($folder['batas_tanggal'])) {
            return false;
        }
        $ts = self::parseWitaTimestamp((string)$folder['batas_tanggal']);
        return $ts !== null && self::nowWitaTimestamp() > $ts;
    }

    public static function isFolderAccepting(?array $folder): bool
    {
        return $folder !== null
            && (($folder['status'] ?? 'tutup') === 'aktif')
            && !self::isFolderExpired($folder);
    }

    public static function getFolderStateCode(?array $folder): string
    {
        if (!$folder || ($folder['status'] ?? 'tutup') === 'tutup') {
            return 'tutup';
        }
        return self::isFolderExpired($folder) ? 'expired' : 'aktif';
    }

    public static function getFolderClosureReason(?array $folder): ?string
    {
        if (!$folder) {
            return 'Folder KPI tidak ditemukan.';
        }
        if (($folder['status'] ?? 'tutup') === 'tutup') {
            return 'Folder KPI ini sedang ditutup oleh Admin. Hubungi Admin jika perlu membuka kembali pengumpulan.';
        }
        if (self::isFolderExpired($folder)) {
            $batasFmt = self::formatTanggalIndo((string)($folder['batas_tanggal'] ?? ''), true);
            return "Batas waktu pengisian KPI telah berakhir pada {$batasFmt} WITA. Tautan formulir tidak dapat diisi lagi. Hubungi Admin untuk membuka kembali atau memperpanjang batas waktu.";
        }
        return null;
    }

    public static function getFolderList(?string $unitFilter = null, ?int $personalPegawaiId = null): array
    {
        self::init();
        $rows = self::db()->findAll("
            SELECT f.*,
                   COALESCE(st.total_sub, 0) AS total_submitted,
                   COALESCE(st.cnt_menunggu, 0) AS cnt_menunggu,
                   COALESCE(st.cnt_disetujui, 0) AS cnt_disetujui,
                   COALESCE(st.cnt_ditolak, 0) AS cnt_ditolak,
                   COALESCE(st.cnt_dinilai, 0) AS cnt_dinilai,
                   ROUND(st.avg_nilai, 2) AS avg_nilai
            FROM `kpi_folders` f
            LEFT JOIN (
                SELECT folder_id,
                       SUM(CASE WHEN status IN ('menunggu','disetujui','ditolak') THEN 1 ELSE 0 END) AS total_sub,
                       SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS cnt_menunggu,
                       SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) AS cnt_disetujui,
                       SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS cnt_ditolak,
                       SUM(CASE WHEN nilai_kpi IS NOT NULL THEN 1 ELSE 0 END) AS cnt_dinilai,
                       AVG(nilai_kpi) AS avg_nilai
                FROM `kpi_submissions`
                GROUP BY folder_id
            ) st ON st.folder_id = f.id
            ORDER BY f.tahun DESC, FIELD(f.semester, 'Genap', 'Ganjil', 'Tahunan') ASC, f.id DESC
        ");

        $submittedByFolder = [];
        try {
            $subPairs = self::db()->findAll("SELECT folder_id, pegawai_id FROM `kpi_submissions` WHERE status IN ('menunggu','disetujui','ditolak')");
            foreach ($subPairs as $sp) {
                $submittedByFolder[(int)$sp['folder_id']][(int)$sp['pegawai_id']] = true;
            }
        } catch (Throwable $e) {}

        $allowedUnits = self::getAllowedUnitsForUser();
        $allowedLow = array_map(static fn($v) => strtolower(self::normalizeUnit($v)), $allowedUnits);
        $filterNorm = self::normalizeUnit($unitFilter);

        $personalUnitsLow = [];
        if ($personalPegawaiId !== null && $personalPegawaiId > 0) {
            foreach (self::getPegawaiPenugasanUnits($personalPegawaiId) as $pu) {
                $personalUnitsLow[] = strtolower(self::normalizeUnit($pu));
            }
        }

        $unitPegCache = [];
        $out = [];
        foreach ($rows as $r) {
            $fUnitNorm = self::normalizeUnit($r['unit'] ?? '');
            if ($filterNorm !== '' && $fUnitNorm !== '' && strcasecmp($fUnitNorm, $filterNorm) !== 0) {
                continue;
            }
            if (!empty($allowedLow) && $fUnitNorm !== '' && !in_array(strtolower($fUnitNorm), $allowedLow, true)) {
                continue;
            }
            if ($personalPegawaiId !== null && $personalPegawaiId > 0 && $fUnitNorm !== '' && !empty($personalUnitsLow)) {
                if (!in_array(strtolower($fUnitNorm), $personalUnitsLow, true)) {
                    continue;
                }
            }

            if (!array_key_exists($fUnitNorm, $unitPegCache)) {
                $unitPegCache[$fUnitNorm] = self::getAssignedPegawaiList($fUnitNorm !== '' ? $fUnitNorm : null, null, $personalPegawaiId);
            }
            $targetPegs = $unitPegCache[$fUnitNorm];
            $fid = (int)$r['id'];
            $subInTarget = 0;
            foreach ($targetPegs as $tp) {
                if (!empty($submittedByFolder[$fid][(int)$tp['id']])) {
                    $subInTarget++;
                }
            }

            $r['is_expired']   = self::isFolderExpired($r);
            $r['is_accepting'] = self::isFolderAccepting($r);
            $r['state_code']   = self::getFolderStateCode($r);
            $r['total_target'] = count($targetPegs);
            $r['belum_kumpul'] = max(0, count($targetPegs) - $subInTarget);
            $out[] = $r;
        }
        return $out;
    }

    public static function getFolderById(int $id): ?array
    {
        self::init();
        if ($id <= 0) return null;
        return self::db()->find("SELECT * FROM `kpi_folders` WHERE id = ? LIMIT 1", [$id]) ?: null;
    }

    public static function saveFolder(array $data, int $userId = 1): int
    {
        self::init();
        $id = (int)($data['id'] ?? 0);
        $nama = trim((string)($data['nama_folder'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama Folder KPI wajib diisi (contoh: KPI Ganjil 2026).');
        }

        $semester = trim((string)($data['semester'] ?? 'Ganjil'));
        if (!in_array($semester, ['Ganjil', 'Genap', 'Tahunan'], true)) {
            $semester = 'Ganjil';
        }
        $tahun = max(2020, min(2100, (int)($data['tahun'] ?? date('Y'))));
        $unitRaw = trim((string)($data['unit'] ?? 'Semua Unit'));
        $unit = ($unitRaw === '' || strcasecmp($unitRaw, 'ALL') === 0) ? 'Semua Unit' : $unitRaw;

        // Enforce RBAC unit restriction
        $allowedUnits = self::getAllowedUnitsForUser();
        if (!empty($allowedUnits)) {
            $allowedLow = array_map(static fn($v) => strtolower(self::normalizeUnit($v)), $allowedUnits);
            $unitNorm = self::normalizeUnit($unit);
            if ($unitNorm === '' || !in_array(strtolower($unitNorm), $allowedLow, true)) {
                $unit = $allowedUnits[0];
            }
        }

        $status = (($data['status'] ?? 'aktif') === 'tutup') ? 'tutup' : 'aktif';
        $ket = trim((string)($data['keterangan'] ?? '')) ?: null;
        $batasRaw = trim((string)($data['batas_tanggal'] ?? ''));
        $batasDb = null;
        if ($batasRaw !== '') {
            $ts = self::parseWitaTimestamp($batasRaw);
            if ($ts !== null) {
                $batasDb = (new DateTimeImmutable('@' . $ts))
                    ->setTimezone(self::getWitaTimezone())
                    ->format('Y-m-d H:i:s');
            }
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `kpi_folders`
                SET nama_folder = ?, semester = ?, tahun = ?, unit = ?, batas_tanggal = ?, status = ?, keterangan = ?, updated_at = NOW()
                WHERE id = ?
            ", [$nama, $semester, $tahun, $unit, $batasDb, $status, $ket, $id]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `kpi_folders` (`nama_folder`, `semester`, `tahun`, `unit`, `batas_tanggal`, `status`, `keterangan`, `created_by`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [$nama, $semester, $tahun, $unit, $batasDb, $status, $ket, $userId > 0 ? $userId : 1]);
        return (int)self::db()->lastInsertId();
    }

    public static function toggleFolderStatus(int $id): ?string
    {
        self::init();
        $f = self::getFolderById($id);
        if (!$f) return null;
        $next = ($f['status'] === 'aktif') ? 'tutup' : 'aktif';
        self::db()->query("UPDATE `kpi_folders` SET status = ?, updated_at = NOW() WHERE id = ?", [$next, $id]);
        return $next;
    }

    /**
     * Kirim WhatsApp otomatis ke seluruh pegawai yang statusnya masih 'belum' kumpul
     * ketika link folder KPI dibuka kembali oleh Admin.
     */
    public static function sendReopenAutoWa(int $folderId, int $actorUserId = 1, string $actorNama = 'Admin'): array
    {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            return ['triggered' => false, 'total_belum' => 0, 'wa_sent' => 0, 'wa_failed' => 0, 'wa_skipped' => 0, 'wa_disabled' => false];
        }

        $rows = self::getFolderKpiRows($folderId);
        $targets = array_values(array_filter($rows, static fn($r) => ($r['status'] ?? 'belum') === 'belum'));

        if (empty($targets)) {
            self::addLog($folderId, null, null, 'reopen_folder', null, 'Link folder dibuka kembali (semua pegawai sudah mengumpulkan / 0 belum kumpul).', $actorUserId, $actorNama);
            return ['triggered' => true, 'total_belum' => 0, 'wa_sent' => 0, 'wa_failed' => 0, 'wa_skipped' => 0, 'wa_disabled' => false];
        }

        $pegIds = array_map(static fn($t) => (int)$t['pegawai_id'], $targets);
        $tokenMap = self::ensureTokensForFolderPegawai($folderId, $pegIds);

        require_once BASE_PATH . '/core/WaGateway.php';
        $waActive = class_exists('WaGateway') && WaGateway::isEnabled();
        if (!$waActive) {
            self::addLog($folderId, null, null, 'reopen_folder', null, 'Link folder dibuka kembali, tetapi WA Gateway sedang nonaktif (' . count($targets) . ' belum kumpul).', $actorUserId, $actorNama);
            return ['triggered' => true, 'total_belum' => count($targets), 'wa_sent' => 0, 'wa_failed' => 0, 'wa_skipped' => 0, 'wa_disabled' => true];
        }

        $batasStr = !empty($folder['batas_tanggal'])
            ? (self::formatTanggalIndo((string)$folder['batas_tanggal'], true) . ' WITA')
            : 'Tanpa batas waktu';

        $waSent = 0;
        $waFailed = 0;
        $waSkipped = 0;
        $totalTargets = count($targets);

        foreach ($targets as $idx => $t) {
            $phone = trim((string)($t['no_wa'] ?? ''));
            if ($phone === '') {
                $waSkipped++;
                continue;
            }
            $pid = (int)$t['pegawai_id'];
            $tok = (string)($tokenMap[$pid] ?? $t['form_token'] ?? '');
            $pegFullLink = $tok !== ''
                ? self::buildPersonalFormUrl($tok, true)
                : self::buildPublicUrl("/kelola-kpi?tab=data&folder_id={$folderId}&submit=1");

            $body = "*🔓 LINK PENGUMPULAN KPI DIBUKA KEMBALI*\n\n"
                . "Yth. *{$t['nama']}*\n"
                . "Jabatan    : {$t['jabatan_penugasan']}\n"
                . "Unit       : {$t['unit_penugasan']}\n"
                . "Folder     : *{$folder['nama_folder']}*\n"
                . "Batas Baru : *{$batasStr}*\n\n"
                . "Tautan pengumpulan KPI untuk folder *{$folder['nama_folder']}* telah *DIBUKA KEMBALI* oleh Admin dan tercatat Anda *belum mengumpulkan* KPI pada periode ini.\n\n"
                . "Silakan segera lengkapi *Nilai KPI*, *Link Canva / Dokumen*, dan/atau *File PDF* sebelum batas waktu berakhir melalui tautan pribadi Anda:\n\n"
                . "{$pegFullLink}\n\n"
                . "_Tautan ini bersifat pribadi khusus untuk Anda. Terima kasih._";

            try {
                $res = WaGateway::send($phone, $body, ['module' => 'kelola-kpi', 'user_id' => $actorUserId]);
                if (!empty($res['success'])) {
                    $waSent++;
                } else {
                    $waFailed++;
                }
            } catch (Throwable $e) {
                $waFailed++;
                error_log('KpiModel sendReopenAutoWa error: ' . $e->getMessage());
            }

            if ($idx < $totalTargets - 1) {
                usleep(250000);
            }
        }

        self::db()->query(
            "UPDATE `kpi_folders` SET broadcast_count = broadcast_count + 1, last_broadcast_at = NOW() WHERE id = ?",
            [$folderId]
        );
        self::addLog(
            $folderId,
            null,
            null,
            'auto_wa_reopen',
            null,
            "Auto-WA saat link dibuka kembali ke pegawai belum kumpul: {$totalTargets} target (WA terkirim: {$waSent}, gagal: {$waFailed}, tanpa WA: {$waSkipped})",
            $actorUserId,
            $actorNama
        );

        return [
            'triggered'   => true,
            'total_belum' => $totalTargets,
            'wa_sent'     => $waSent,
            'wa_failed'   => $waFailed,
            'wa_skipped'  => $waSkipped,
            'wa_disabled' => false,
        ];
    }

    /**
     * Perbarui tanggal batas mengisi & status folder KPI; kirim WA otomatis jika link dibuka kembali.
     */
    public static function updateFolderDeadline(
        int $id,
        ?string $batasRaw,
        ?string $status = null,
        int $actorUserId = 1,
        string $actorNama = 'Admin',
        bool $autoWaOnReopen = true
    ): array {
        self::init();
        $old = self::getFolderById($id);
        if (!$old) {
            throw new InvalidArgumentException('Folder KPI tidak ditemukan.');
        }

        $wasAccepting = self::isFolderAccepting($old);

        $batasTrim = trim((string)$batasRaw);
        $batasDb = null;
        if ($batasTrim !== '') {
            $ts = self::parseWitaTimestamp($batasTrim);
            if ($ts === null) {
                throw new InvalidArgumentException('Format tanggal batas pengisian tidak valid.');
            }
            $batasDb = (new DateTimeImmutable('@' . $ts))
                ->setTimezone(self::getWitaTimezone())
                ->format('Y-m-d H:i:s');
        }

        $newStatus = ($status === null || trim($status) === '')
            ? (string)$old['status']
            : ((trim($status) === 'tutup') ? 'tutup' : 'aktif');

        self::db()->query(
            "UPDATE `kpi_folders` SET batas_tanggal = ?, status = ?, updated_at = NOW() WHERE id = ?",
            [$batasDb, $newStatus, $id]
        );

        $new = self::getFolderById($id);
        $isNowAccepting = self::isFolderAccepting($new);
        $reopened = (!$wasAccepting && $isNowAccepting);

        $batasTxt = $batasDb ? self::formatTanggalIndo($batasDb, true) . ' WITA' : 'Tanpa batas waktu';
        self::addLog($id, null, null, 'update_deadline', null, "Mengubah batas waktu: {$batasTxt} | Status: " . strtoupper($newStatus), $actorUserId, $actorNama);

        $waResult = ($reopened && $autoWaOnReopen)
            ? self::sendReopenAutoWa($id, $actorUserId, $actorNama)
            : null;

        return [
            'folder'        => $new,
            'was_accepting' => $wasAccepting,
            'is_accepting'  => $isNowAccepting,
            'reopened'      => $reopened,
            'wa_result'     => $waResult,
        ];
    }

    public static function deleteFolder(int $id): bool
    {
        self::init();
        $f = self::getFolderById($id);
        if (!$f) return false;
        // Hapus file PDF yang terupload pada folder ini
        $files = self::db()->findAll("SELECT file_pdf FROM `kpi_submissions` WHERE folder_id = ? AND file_pdf IS NOT NULL", [$id]);
        foreach ($files as $fl) {
            $p = BASE_PATH . '/' . ltrim((string)$fl['file_pdf'], '/');
            if (is_file($p)) {
                @unlink($p);
            }
        }
        self::db()->query("DELETE FROM `kpi_spinner_turns` WHERE folder_id = ?", [$id]);
        self::db()->query("DELETE FROM `kpi_form_tokens` WHERE folder_id = ?", [$id]);
        self::db()->query("DELETE FROM `kpi_logs` WHERE folder_id = ?", [$id]);
        self::db()->query("DELETE FROM `kpi_submissions` WHERE folder_id = ?", [$id]);
        self::db()->query("DELETE FROM `kpi_folders` WHERE id = ?", [$id]);
        return true;
    }

    /**
     * Reset 1 data pengumpulan KPI pegawai kembali ke Belum Kumpul (berguna saat test / ulang)
     */
    public static function resetSubmission(int $submissionId, int $actorUserId = 1, string $actorNama = 'Admin'): ?array
    {
        self::init();
        $sub = self::getSubmissionById($submissionId);
        if (!$sub) {
            return null;
        }
        $pdfPath = self::resolveSubmissionPdfFullPath($sub);
        if ($pdfPath && is_file($pdfPath)) {
            @unlink($pdfPath);
        }
        $folderId = (int)$sub['folder_id'];
        $pegawaiId = (int)$sub['pegawai_id'];
        self::db()->query("DELETE FROM `kpi_submissions` WHERE id = ?", [$submissionId]);
        self::addLog($folderId, null, $pegawaiId, 'reset_submission', null, 'Data pengumpulan KPI pegawai direset (test/ulang) kembali ke Belum Kumpul.', $actorUserId, $actorNama);

        return ['folder_id' => $folderId, 'pegawai_id' => $pegawaiId];
    }

    /**
     * Reset seluruh data pengumpulan KPI dalam 1 folder (folder & token tetap aktif)
     */
    public static function resetFolderSubmissions(int $folderId, int $actorUserId = 1, string $actorNama = 'Admin'): int
    {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            return 0;
        }
        $subs = self::db()->findAll("SELECT * FROM `kpi_submissions` WHERE folder_id = ?", [$folderId]);
        $count = count($subs);
        foreach ($subs as $s) {
            $pdfPath = self::resolveSubmissionPdfFullPath($s);
            if ($pdfPath && is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
        self::db()->query("DELETE FROM `kpi_submissions` WHERE folder_id = ?", [$folderId]);
        self::addLog($folderId, null, null, 'reset_folder_data', null, "Reset seluruh data pengumpulan test pada folder ({$count} data dihapus, folder tetap aktif).", $actorUserId, $actorNama);

        return $count;
    }

    // =========================================================================
    // 1B. TOKEN LINK FORM PRIBADI PER PEGAWAI (TANPA RIBET LOGIN)
    // =========================================================================

    public static function ensureTokensForFolderPegawai(int $folderId, array $pegawaiIds): array
    {
        self::init();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
        if ($folderId <= 0 || empty($cleanIds)) {
            return [];
        }

        $ph = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = array_merge([$folderId], $cleanIds);
        $existingRows = self::db()->findAll(
            "SELECT pegawai_id, token FROM `kpi_form_tokens` WHERE folder_id = ? AND pegawai_id IN ({$ph})",
            $params
        );
        $tokenMap = [];
        foreach ($existingRows as $er) {
            $tokenMap[(int)$er['pegawai_id']] = (string)$er['token'];
        }

        $missing = array_values(array_diff($cleanIds, array_keys($tokenMap)));
        if (!empty($missing)) {
            foreach ($missing as $pid) {
                $tok = bin2hex(random_bytes(16));
                try {
                    self::db()->query(
                        "INSERT IGNORE INTO `kpi_form_tokens` (`folder_id`, `pegawai_id`, `token`) VALUES (?, ?, ?)",
                        [$folderId, $pid, $tok]
                    );
                    $row = self::db()->find(
                        "SELECT token FROM `kpi_form_tokens` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1",
                        [$folderId, $pid]
                    );
                    if ($row && !empty($row['token'])) {
                        $tokenMap[$pid] = (string)$row['token'];
                    }
                } catch (Throwable $e) {
                    error_log('KpiModel token insert error: ' . $e->getMessage());
                }
            }
        }

        return $tokenMap;
    }

    public static function getOrCreatePersonalToken(int $folderId, int $pegawaiId): string
    {
        $map = self::ensureTokensForFolderPegawai($folderId, [$pegawaiId]);
        return (string)($map[$pegawaiId] ?? '');
    }

    public static function buildPersonalFormUrl(string $token, bool $absolute = true): string
    {
        $rel = '/kpi-form/' . rawurlencode($token);
        return $absolute ? self::buildPublicUrl($rel) : $rel;
    }

    public static function resolvePersonalToken(string $token): ?array
    {
        self::init();
        $clean = trim($token);
        if ($clean === '' || !preg_match('/^[a-f0-9]{16,64}$/i', $clean)) {
            return null;
        }
        $row = self::db()->find(
            "SELECT folder_id, pegawai_id, token FROM `kpi_form_tokens` WHERE token = ? LIMIT 1",
            [$clean]
        );
        if (!$row) {
            return null;
        }

        $folderId  = (int)$row['folder_id'];
        $pegawaiId = (int)$row['pegawai_id'];
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            return null;
        }

        $pegList = self::getAssignedPegawaiList(null, null, $pegawaiId);
        $peg = $pegList[0] ?? null;
        if (!$peg) {
            return null;
        }

        $sub = self::db()->find(
            "SELECT * FROM `kpi_submissions` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1",
            [$folderId, $pegawaiId]
        );

        return [
            'token'      => (string)$row['token'],
            'folder'     => $folder,
            'pegawai'    => $peg,
            'submission' => $sub ?: null,
        ];
    }

    // =========================================================================
    // 2. DAFTAR PEGAWAI BERDASARKAN PENUGASAN AKTIF (STRICT UNIT PENUGASAN)
    // =========================================================================

    public static function getPegawaiPenugasanUnits(int $pegawaiId): array
    {
        if ($pegawaiId <= 0) return [];
        try {
            $rows = self::db()->findAll("
                SELECT DISTINCT TRIM(mu.nama) AS unit_nama
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE pp.pegawai_id = ? AND pp.status = 'Aktif'
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
            ", [$pegawaiId]);
            return array_values(array_filter(array_map(static fn($r) => trim((string)$r['unit_nama']), $rows)));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil seluruh pegawai aktif yang SUDAH MEMILIKI PENUGASAN AKTIF, terfilter unit sesuai Penugasan Pegawai.
     */
    public static function getAssignedPegawaiList(?string $unitFilter = null, ?string $search = null, ?int $onlyPegawaiId = null): array
    {
        $where = ["p.is_active = 1"];
        $params = [];
        $paramExpr = "CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci";

        if ($onlyPegawaiId !== null && $onlyPegawaiId > 0) {
            $where[] = "p.id = ?";
            $params[] = $onlyPegawaiId;
        }

        // Unit filter (dari folder atau dropdown filter)
        $unitNorm = self::normalizeUnit($unitFilter);
        if ($unitNorm !== '') {
            $where[] = "EXISTS (
                SELECT 1
                FROM `pegawai_penugasan` ppf
                INNER JOIN `penugasan_grup` pgf ON pgf.id = ppf.grup_id AND pgf.is_active = 1
                INNER JOIN `master_unit_tugas` muf ON muf.id = ppf.unit_tugas_id
                WHERE ppf.pegawai_id = p.id
                  AND ppf.status = 'Aktif'
                  AND (
                      LOWER(TRIM(CONVERT(muf.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) = LOWER({$paramExpr})
                      OR LOWER(TRIM(CONVERT(muf.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) LIKE LOWER({$paramExpr})
                  )
            )";
            $params[] = $unitNorm;
            $params[] = $unitNorm . '%';
        }

        // RBAC unit scope (jika bukan personal scope)
        if ($onlyPegawaiId === null) {
            $allowed = self::getAllowedUnitsForUser();
            if (!empty($allowed)) {
                $orParts = [];
                foreach ($allowed as $au) {
                    $orParts[] = "LOWER(TRIM(CONVERT(muf2.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) = LOWER({$paramExpr}) OR LOWER(TRIM(CONVERT(muf2.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) LIKE LOWER({$paramExpr})";
                    $params[] = $au;
                    $params[] = $au . '%';
                }
                $where[] = "EXISTS (
                    SELECT 1
                    FROM `pegawai_penugasan` ppf2
                    INNER JOIN `penugasan_grup` pgf2 ON pgf2.id = ppf2.grup_id AND pgf2.is_active = 1
                    INNER JOIN `master_unit_tugas` muf2 ON muf2.id = ppf2.unit_tugas_id
                    WHERE ppf2.pegawai_id = p.id
                      AND ppf2.status = 'Aktif'
                      AND (" . implode(' OR ', $orParts) . ")
                )";
            }
        }

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = "(
                CONVERT(p.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(COALESCE(p.niy, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(COALESCE(pen.jabatan_all, p.jabatan, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(COALESCE(pen.unit_all, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
            )";
            array_push($params, $like, $like, $like, $like);
        }

        $joinType = ($onlyPegawaiId !== null && $onlyPegawaiId > 0) ? 'LEFT JOIN' : 'INNER JOIN';
        $sql = "
            SELECT p.id, p.nama, p.gelar, p.niy, p.email, p.no_wa, p.foto, p.jenis_pegawai,
                   COALESCE(
                       NULLIF(TRIM(CONVERT(pen.unit_all USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       NULLIF(TRIM(CONVERT(p.unit_tugas USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       (_utf8mb4'Belum Ditugaskan' COLLATE utf8mb4_unicode_ci)
                   ) AS unit_penugasan,
                   COALESCE(
                       NULLIF(TRIM(CONVERT(pen.jabatan_all USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       NULLIF(TRIM(CONVERT(p.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       (_utf8mb4'-' COLLATE utf8mb4_unicode_ci)
                   ) AS jabatan_penugasan
            FROM `pegawai` p
            {$joinType} (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT TRIM(mu.nama) ORDER BY pp.id ASC SEPARATOR ', ') AS unit_all,
                       GROUP_CONCAT(DISTINCT TRIM(mj.nama) ORDER BY pp.id ASC SEPARATOR ', ') AS jabatan_all
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY unit_penugasan ASC, p.nama ASC
        ";

        $rows = self::db()->findAll($sql, $params);
        foreach ($rows as &$r) {
            $gelar = trim((string)($r['gelar'] ?? ''));
            $nama  = trim((string)($r['nama'] ?? ''));
            $r['nama_tampil'] = ($gelar !== '' && stripos($nama, $gelar) === false) ? ($nama . ', ' . $gelar) : $nama;
        }
        unset($r);
        return $rows;
    }

    // =========================================================================
    // 3. DATA KPI & DATA PENILAIAN KPI (MERGED PER FOLDER + FILTER PENUGASAN)
    // =========================================================================

    public static function getFolderKpiRows(
        int $folderId,
        ?string $unitFilter = null,
        ?string $statusFilter = null,
        ?string $search = null,
        ?int $onlyPegawaiId = null
    ): array {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            return [];
        }

        // Jika folder sudah spesifik unit (misal SD), kunci ke unit folder kecuali unitFilter lebih spesifik
        $effectiveUnit = trim((string)$unitFilter);
        if ($effectiveUnit === '' && self::normalizeUnit($folder['unit'] ?? '') !== '') {
            $effectiveUnit = (string)$folder['unit'];
        }

        $pegList = self::getAssignedPegawaiList($effectiveUnit !== '' ? $effectiveUnit : null, $search, $onlyPegawaiId);
        if (empty($pegList)) {
            return [];
        }

        $subRows = self::db()->findAll("SELECT * FROM `kpi_submissions` WHERE folder_id = ?", [$folderId]);
        $subMap = [];
        foreach ($subRows as $sr) {
            $subMap[(int)$sr['pegawai_id']] = $sr;
        }

        // Ambil ringkasan jumlah riwayat periode & nilai sebelumnya untuk indikator perkembangan (delta)
        $pIds = array_map(static fn($p) => (int)$p['id'], $pegList);
        $ph = implode(',', array_fill(0, count($pIds), '?'));
        $prevMap = [];
        try {
            $histRows = self::db()->findAll("
                SELECT s.pegawai_id, s.folder_id, s.nilai_kpi, f.tahun, f.semester, f.nama_folder
                FROM `kpi_submissions` s
                INNER JOIN `kpi_folders` f ON f.id = s.folder_id
                WHERE s.pegawai_id IN ({$ph}) AND s.nilai_kpi IS NOT NULL
                ORDER BY f.tahun ASC, FIELD(f.semester, 'Ganjil', 'Genap', 'Tahunan') ASC, f.id ASC
            ", $pIds);
            foreach ($histRows as $hr) {
                $pid = (int)$hr['pegawai_id'];
                $prevMap[$pid][] = $hr;
            }
        } catch (Throwable $e) {}

        $allPids = array_map(static fn($p) => (int)$p['id'], $pegList);
        $tokenMap = self::ensureTokensForFolderPegawai($folderId, $allPids);

        $out = [];
        foreach ($pegList as $p) {
            $pid = (int)$p['id'];
            $sub = $subMap[$pid] ?? null;
            $status = $sub ? (string)$sub['status'] : 'belum';

            if ($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'semua' && $status !== $statusFilter) {
                continue;
            }

            $nilaiCurr = ($sub && $sub['nilai_kpi'] !== null) ? (float)$sub['nilai_kpi'] : null;
            $delta = null;
            $histCount = count($prevMap[$pid] ?? []);
            if ($nilaiCurr !== null && $histCount >= 2) {
                $listH = $prevMap[$pid];
                $prevNilai = null;
                foreach ($listH as $idxH => $hItem) {
                    if ((int)$hItem['folder_id'] === $folderId && $idxH > 0) {
                        $prevNilai = (float)$listH[$idxH - 1]['nilai_kpi'];
                        break;
                    }
                }
                if ($prevNilai !== null) {
                    $delta = round($nilaiCurr - $prevNilai, 2);
                }
            }

            $formToken = (string)($tokenMap[$pid] ?? '');
            $out[] = [
                'pegawai_id'        => $pid,
                'nama'              => $p['nama_tampil'],
                'niy'               => (string)($p['niy'] ?? '-'),
                'no_wa'             => (string)($p['no_wa'] ?? ''),
                'foto'              => $p['foto'] ?? null,
                'unit_penugasan'    => (string)$p['unit_penugasan'],
                'jabatan_penugasan' => (string)$p['jabatan_penugasan'],
                'form_token'        => $formToken,
                'form_url'          => $formToken !== '' ? self::buildPersonalFormUrl($formToken, true) : '',
                'submission_id'     => $sub ? (int)$sub['id'] : 0,
                'folder_id'         => $folderId,
                'file_pdf'          => $sub['file_pdf'] ?? null,
                'file_pdf_nama'     => $sub['file_pdf_nama'] ?? null,
                'file_link'         => $sub['file_link'] ?? null,
                'catatan_pegawai'   => $sub['catatan_pegawai'] ?? null,
                'nilai_kpi'              => $nilaiCurr,
                'predikat'               => $sub ? ($sub['predikat'] ?: self::computePredikat($nilaiCurr)) : null,
                'penghargaan'            => $sub['penghargaan'] ?? null,
                'keterangan_penghargaan' => $sub['keterangan_penghargaan'] ?? null,
                'catatan_penilai'        => $sub['catatan_penilai'] ?? null,
                'dinilai_oleh_nama' => $sub['dinilai_oleh_nama'] ?? null,
                'dinilai_at'        => $sub['dinilai_at'] ?? null,
                'status'            => $status,
                'alasan_penolakan'  => $sub['alasan_penolakan'] ?? null,
                'approved_by_nama'  => $sub['approved_by_nama'] ?? null,
                'approved_at'       => $sub['approved_at'] ?? null,
                'submitted_at'      => $sub['submitted_at'] ?? null,
                'sumber'            => $sub['sumber'] ?? 'personal',
                'delta_nilai'       => $delta,
                'history_count'     => $histCount,
            ];
        }

        return $out;
    }

    /**
     * Ambil Riwayat & Perkembangan Nilai KPI lengkap untuk 1 pegawai lintas seluruh folder/periode
     */
    public static function getPegawaiKpiHistory(int $pegawaiId): array
    {
        self::init();
        if ($pegawaiId <= 0) {
            return ['pegawai' => null, 'timeline' => [], 'logs' => [], 'stats' => []];
        }

        $pegRows = self::getAssignedPegawaiList(null, null, $pegawaiId);
        $peg = $pegRows[0] ?? null;

        $timeline = self::db()->findAll("
            SELECT s.*, f.nama_folder, f.semester, f.tahun, f.unit AS folder_unit, f.batas_tanggal
            FROM `kpi_submissions` s
            INNER JOIN `kpi_folders` f ON f.id = s.folder_id
            WHERE s.pegawai_id = ?
            ORDER BY f.tahun ASC, FIELD(f.semester, 'Ganjil', 'Genap', 'Tahunan') ASC, f.id ASC
        ", [$pegawaiId]);

        $prev = null;
        $scores = [];
        $totalPenghargaan = 0;
        foreach ($timeline as &$t) {
            $t['nilai_num'] = ($t['nilai_kpi'] !== null) ? (float)$t['nilai_kpi'] : null;
            $t['predikat'] = $t['predikat'] ?: self::computePredikat($t['nilai_num']);
            $t['penghargaan'] = isset($t['penghargaan']) && trim((string)$t['penghargaan']) !== '' ? trim((string)$t['penghargaan']) : null;
            $t['keterangan_penghargaan'] = isset($t['keterangan_penghargaan']) && trim((string)$t['keterangan_penghargaan']) !== '' ? trim((string)$t['keterangan_penghargaan']) : null;
            if ($t['penghargaan'] !== null) {
                $totalPenghargaan++;
            }
            $t['delta'] = ($t['nilai_num'] !== null && $prev !== null) ? round($t['nilai_num'] - $prev, 2) : null;
            if ($t['nilai_num'] !== null) {
                $prev = $t['nilai_num'];
                $scores[] = $t['nilai_num'];
            }
            $t['submitted_fmt'] = self::formatTanggalIndo($t['submitted_at'], true);
            $t['approved_fmt']  = self::formatTanggalIndo($t['approved_at'], true);
            $t['file_pdf_url']  = (!empty($t['file_pdf']) && !empty($t['id']))
                ? (function_exists('url') ? url('kelola-kpi/pdf/' . (int)$t['id']) : ('/kelola-kpi/pdf/' . (int)$t['id']))
                : '';
        }
        unset($t);

        $logs = self::db()->findAll("
            SELECT l.*, f.nama_folder
            FROM `kpi_logs` l
            LEFT JOIN `kpi_folders` f ON f.id = l.folder_id
            WHERE l.pegawai_id = ?
            ORDER BY l.id DESC
            LIMIT 40
        ", [$pegawaiId]);
        foreach ($logs as &$lg) {
            $lg['waktu_fmt'] = self::formatTanggalIndo($lg['created_at'], true);
        }
        unset($lg);

        $avg = !empty($scores) ? round(array_sum($scores) / count($scores), 2) : null;
        $best = !empty($scores) ? max($scores) : null;
        $latest = !empty($scores) ? end($scores) : null;
        $growth = count($scores) >= 2 ? round(end($scores) - $scores[0], 2) : null;

        return [
            'pegawai'  => $peg,
            'timeline' => $timeline,
            'logs'     => $logs,
            'stats'    => [
                'total_periode' => count($timeline),
                'avg_nilai'     => $avg,
                'best_nilai'         => $best,
                'latest_nilai'       => $latest,
                'growth'             => $growth,
                'total_penghargaan'  => $totalPenghargaan,
            ],
        ];
    }

    // =========================================================================
    // 4. UPLOAD / SUBMIT FILE PDF & LINK KPI (PERSONAL & ADMIN)
    // =========================================================================

    public static function uploadPdfFile(?array $file): ?array
    {
        if (empty($file) || empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Gagal mengunggah file PDF (kode error upload: ' . (int)$file['error'] . ').');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran file PDF maksimal 10 MB.');
        }
        $origName = basename((string)$file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            throw new InvalidArgumentException('File yang diunggah wajib berformat PDF (.pdf).');
        }

        // Validasi header magic bytes %PDF
        $tmp = (string)$file['tmp_name'];
        $fp = @fopen($tmp, 'rb');
        $head = $fp ? fread($fp, 5) : '';
        if ($fp) fclose($fp);
        if (strpos((string)$head, '%PDF') !== 0) {
            throw new InvalidArgumentException('Isi file tidak valid sebagai dokumen PDF.');
        }

        $uploadDir = BASE_PATH . '/public/uploads/kpi';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        $filename = 'kpi_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destPath = $uploadDir . '/' . $filename;
        if (!@move_uploaded_file($tmp, $destPath)) {
            throw new RuntimeException('Gagal menyimpan file PDF ke server.');
        }
        @chmod($destPath, 0644);

        return [
            'path' => 'public/uploads/kpi/' . $filename,
            'nama' => mb_substr($origName, 0, 190),
        ];
    }

    public static function getSubmissionById(int $id): ?array
    {
        self::init();
        if ($id <= 0) {
            return null;
        }
        return self::db()->find("SELECT * FROM `kpi_submissions` WHERE id = ? LIMIT 1", [$id]) ?: null;
    }

    public static function resolveSubmissionPdfFullPath(?array $submission): ?string
    {
        if (!$submission) {
            return null;
        }
        $raw = trim((string)($submission['file_pdf'] ?? ''));
        if ($raw === '') {
            return null;
        }

        $clean = str_replace('\\', '/', explode('?', $raw, 2)[0]);
        $clean = ltrim($clean, '/');
        if ($clean === '' || str_contains($clean, "\0")) {
            return null;
        }

        $allowedRootRaw = realpath(BASE_PATH . '/public/uploads') ?: (BASE_PATH . '/public/uploads');
        $allowedRoot = rtrim(str_replace('\\', '/', $allowedRootRaw), '/') . '/';

        $candidates = [
            BASE_PATH . '/' . $clean,
            BASE_PATH . '/public/' . $clean,
            BASE_PATH . '/public/uploads/kpi/' . basename($clean),
        ];

        foreach ($candidates as $cand) {
            if (!is_file($cand) || !is_readable($cand)) {
                continue;
            }
            $real = realpath($cand);
            if ($real === false) {
                continue;
            }
            $realNorm = str_replace('\\', '/', $real);
            $inside = (PHP_OS_FAMILY === 'Windows')
                ? str_starts_with(strtolower($realNorm), strtolower($allowedRoot))
                : str_starts_with($realNorm, $allowedRoot);
            if ($inside) {
                return $real;
            }
        }

        return null;
    }

    public static function submitKpi(
        int $folderId,
        int $pegawaiId,
        array $data,
        ?array $pdfFile,
        int $actorUserId,
        string $actorNama,
        string $sumber = 'personal',
        bool $isAdminDirect = false
    ): array {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            throw new InvalidArgumentException('Folder KPI tidak ditemukan.');
        }
        if (!$isAdminDirect && !self::isFolderAccepting($folder)) {
            throw new InvalidArgumentException(self::getFolderClosureReason($folder) ?: 'Pengumpulan KPI sudah ditutup.');
        }
        if ($pegawaiId <= 0) {
            throw new InvalidArgumentException('Data pegawai tidak valid.');
        }

        $pegRows = self::getAssignedPegawaiList(null, null, $pegawaiId);
        $peg = $pegRows[0] ?? null;
        if (!$peg) {
            throw new InvalidArgumentException('Pegawai tidak ditemukan.');
        }

        $existing = self::db()->find("SELECT * FROM `kpi_submissions` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1", [$folderId, $pegawaiId]);

        $uploaded = self::uploadPdfFile($pdfFile);
        $filePdfPath = $uploaded ? $uploaded['path'] : ($existing['file_pdf'] ?? null);
        $filePdfNama = $uploaded ? $uploaded['nama'] : ($existing['file_pdf_nama'] ?? null);

        $fileLink = trim((string)($data['file_link'] ?? ''));
        if ($fileLink !== '') {
            if (!preg_match('#^https?://#i', $fileLink)) {
                $fileLink = 'https://' . ltrim($fileLink, '/');
            }
            if (!filter_var($fileLink, FILTER_VALIDATE_URL)) {
                throw new InvalidArgumentException('Format File Link tidak valid. Pastikan diawali https://...');
            }
            $fileLink = mb_substr($fileLink, 0, 495);
        } elseif ($uploaded === null && $existing && array_key_exists('file_link', $data) && trim((string)$data['file_link']) === '') {
            $fileLink = null;
        } elseif (!array_key_exists('file_link', $data)) {
            $fileLink = $existing['file_link'] ?? null;
        } else {
            $fileLink = null;
        }

        if (empty($filePdfPath) && empty($fileLink)) {
            throw new InvalidArgumentException('Harap unggah File PDF KPI atau masukkan File Link KPI (minimal salah satu wajib diisi).');
        }

        // Hapus file lama jika ada file baru yang diupload
        if ($uploaded && !empty($existing['file_pdf']) && $existing['file_pdf'] !== $uploaded['path']) {
            $oldFull = BASE_PATH . '/' . ltrim((string)$existing['file_pdf'], '/');
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $catatanPeg = trim((string)($data['catatan_pegawai'] ?? '')) ?: null;
        $statusBaru = $isAdminDirect && !empty($data['langsung_approve']) ? 'disetujui' : 'menunggu';
        $sumberNorm = ($sumber === 'web_admin') ? 'web_admin' : 'personal';

        $nilaiKpi = $existing['nilai_kpi'] ?? null;
        $predikat = $existing['predikat'] ?? null;
        if (isset($data['nilai_kpi']) && trim((string)$data['nilai_kpi']) !== '') {
            $rawNilaiStr = str_replace(',', '.', trim((string)$data['nilai_kpi']));
            if (!is_numeric($rawNilaiStr)) {
                throw new InvalidArgumentException('Format Nilai KPI tidak valid. Gunakan angka atau desimal antara 1 sampai 4 (contoh: 3.75 atau 3,75).');
            }
            $parsedNilai = round((float)$rawNilaiStr, 2);
            if ($parsedNilai < 1.0 || $parsedNilai > 4.0) {
                throw new InvalidArgumentException('Nilai KPI harus berada pada rentang 1 sampai 4 (contoh: 3.75 atau 3,75).');
            }
            $nilaiKpi = $parsedNilai;
            $predikat = self::computePredikat($nilaiKpi);
        }

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            self::db()->query("
                UPDATE `kpi_submissions`
                SET unit_penugasan = ?, jabatan_penugasan = ?,
                    file_pdf = ?, file_pdf_nama = ?, file_link = ?, catatan_pegawai = ?,
                    nilai_kpi = ?, predikat = ?,
                    status = ?, alasan_penolakan = NULL,
                    submitted_by = ?, submitted_at = ?, sumber = ?, updated_at = NOW()
                WHERE id = ?
            ", [
                $peg['unit_penugasan'],
                $peg['jabatan_penugasan'],
                $filePdfPath,
                $filePdfNama,
                $fileLink,
                $catatanPeg,
                $nilaiKpi,
                $predikat,
                $statusBaru,
                $actorUserId,
                $now,
                $sumberNorm,
                (int)$existing['id'],
            ]);
            $subId = (int)$existing['id'];
            $aksiLog = 'resubmit';
        } else {
            self::db()->query("
                INSERT INTO `kpi_submissions` (
                    folder_id, pegawai_id, unit_penugasan, jabatan_penugasan,
                    file_pdf, file_pdf_nama, file_link, catatan_pegawai,
                    nilai_kpi, predikat, status, submitted_by, submitted_at, sumber
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $folderId,
                $pegawaiId,
                $peg['unit_penugasan'],
                $peg['jabatan_penugasan'],
                $filePdfPath,
                $filePdfNama,
                $fileLink,
                $catatanPeg,
                $nilaiKpi,
                $predikat,
                $statusBaru,
                $actorUserId,
                $now,
                $sumberNorm,
            ]);
            $subId = (int)self::db()->lastInsertId();
            $aksiLog = 'submit';
        }

        if ($statusBaru === 'disetujui') {
            self::db()->query(
                "UPDATE `kpi_submissions` SET approved_by = ?, approved_by_nama = ?, approved_at = NOW() WHERE id = ?",
                [$actorUserId, $actorNama, $subId]
            );
        }

        $lampiranInfo = trim(($filePdfPath ? 'PDF' : '') . ($filePdfPath && $fileLink ? ' + ' : '') . ($fileLink ? (stripos($fileLink, 'canva.com') !== false ? 'Link Canva' : 'Link') : ''));
        $nilaiTxt = ($nilaiKpi !== null) ? (' • Nilai: ' . number_format((float)$nilaiKpi, 2) . ($predikat ? " ({$predikat})" : '')) : '';
        self::addLog($folderId, $subId, $pegawaiId, $aksiLog, $nilaiKpi !== null ? (float)$nilaiKpi : null, "Mengumpulkan KPI ({$lampiranInfo}){$nilaiTxt}" . ($catatanPeg ? " — {$catatanPeg}" : ''), $actorUserId, $actorNama);

        // Kirim notifikasi ke Lonceng & Push Admin saat pegawai mengumpulkan KPI
        if (!$isAdminDirect) {
            try {
                if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                    require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                    PusatNotifikasiModel::notifyAdmins([
                        'judul'           => "📊 Pengumpulan KPI Baru: {$peg['nama_tampil']}",
                        'pesan'           => "{$peg['nama_tampil']} — {$peg['jabatan_penugasan']} ({$peg['unit_penugasan']}) mengumpulkan KPI ({$lampiranInfo}){$nilaiTxt} pada folder {$folder['nama_folder']}. Menunggu verifikasi/approval Admin.",
                        'link_url'        => "/kelola-kpi?tab=data&folder_id={$folderId}",
                        'link_label'      => 'Periksa & Approve KPI',
                        'prioritas'       => 'warning',
                        'target_platform' => 'both',
                        'topic'           => 'kpi_submit_baru',
                        'created_by'      => $actorUserId,
                        'created_by_name' => $peg['nama_tampil'],
                    ], $peg['unit_penugasan'], ['kpi.approve', 'kpi.nilai'], $actorUserId);
                }
            } catch (Throwable $e) {
                error_log('KpiModel submit notifyAdmins error: ' . $e->getMessage());
            }
        }

        return ['id' => $subId, 'status' => $statusBaru];
    }

    // =========================================================================
    // 5. APPROVE / TOLAK PENGUMPULAN KPI (+ WA & PUSH NOTIFIKASI)
    // =========================================================================

    public static function processApproval(
        int $submissionId,
        string $keputusan,
        string $alasanPenolakan,
        ?float $nilaiKpi,
        ?string $catatanPenilai,
        int $adminUserId,
        string $adminNama
    ): array {
        self::init();
        $sub = self::db()->find("
            SELECT s.*, f.nama_folder, f.unit AS folder_unit,
                   p.nama, p.gelar, p.no_wa, p.email
            FROM `kpi_submissions` s
            INNER JOIN `kpi_folders` f ON f.id = s.folder_id
            INNER JOIN `pegawai` p ON p.id = s.pegawai_id
            WHERE s.id = ? LIMIT 1
        ", [$submissionId]);

        if (!$sub) {
            throw new InvalidArgumentException('Data pengumpulan KPI tidak ditemukan.');
        }

        $isApprove = ($keputusan === 'disetujui');
        $isReject  = ($keputusan === 'ditolak');
        if (!$isApprove && !$isReject) {
            throw new InvalidArgumentException('Keputusan harus disetujui atau ditolak.');
        }

        $alasanClean = trim($alasanPenolakan);
        if ($isReject && $alasanClean === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi agar pegawai mengetahui hal yang perlu diperbaiki.');
        }

        $nilaiSave = $sub['nilai_kpi'] !== null ? (float)$sub['nilai_kpi'] : null;
        $predSave  = $sub['predikat'] ?? null;
        $dinilaiOleh = $sub['dinilai_oleh'] ?? null;
        $dinilaiNama = $sub['dinilai_oleh_nama'] ?? null;
        $dinilaiAt   = $sub['dinilai_at'] ?? null;
        $catPenSave  = $sub['catatan_penilai'] ?? null;

        if ($nilaiKpi !== null) {
            $roundedNilai = round($nilaiKpi, 2);
            if ($roundedNilai < 1.0 || $roundedNilai > 4.0) {
                throw new InvalidArgumentException('Nilai KPI harus berada pada rentang 1 sampai 4 (contoh: 3.75).');
            }
            $nilaiSave   = $roundedNilai;
            $predSave    = self::computePredikat($nilaiSave);
            $dinilaiOleh = $adminUserId;
            $dinilaiNama = $adminNama;
            $dinilaiAt   = date('Y-m-d H:i:s');
        }
        if ($catatanPenilai !== null && trim($catatanPenilai) !== '') {
            $catPenSave = trim($catatanPenilai);
        }

        self::db()->query("
            UPDATE `kpi_submissions`
            SET status = ?,
                alasan_penolakan = ?,
                nilai_kpi = ?,
                predikat = ?,
                catatan_penilai = ?,
                dinilai_oleh = ?,
                dinilai_oleh_nama = ?,
                dinilai_at = ?,
                approved_by = ?,
                approved_by_nama = ?,
                approved_at = NOW(),
                updated_at = NOW()
            WHERE id = ?
        ", [
            $isApprove ? 'disetujui' : 'ditolak',
            $isReject ? $alasanClean : null,
            $nilaiSave,
            $predSave,
            $catPenSave,
            $dinilaiOleh,
            $dinilaiNama,
            $dinilaiAt,
            $adminUserId,
            $adminNama,
            $submissionId,
        ]);

        $pegawaiId = (int)$sub['pegawai_id'];
        $folderId  = (int)$sub['folder_id'];
        $gelar = trim((string)($sub['gelar'] ?? ''));
        $namaPeg = trim((string)$sub['nama'] . ($gelar !== '' && stripos((string)$sub['nama'], $gelar) === false ? ', ' . $gelar : ''));

        self::addLog(
            $folderId,
            $submissionId,
            $pegawaiId,
            $isApprove ? 'approve' : 'reject',
            $nilaiSave,
            $isApprove
                ? ('Disetujui oleh ' . $adminNama . ($nilaiSave !== null ? " (Nilai: {$nilaiSave} - {$predSave})" : ''))
                : ('Ditolak oleh ' . $adminNama . ': ' . $alasanClean),
            $adminUserId,
            $adminNama
        );

        // Kirim Notifikasi 2 Kanal: (1) Push Notifikasi + Lonceng Portal, (2) WhatsApp Gateway
        $personalToken = self::getOrCreatePersonalToken($folderId, $pegawaiId);
        $portalLink = $personalToken !== ''
            ? self::buildPersonalFormUrl($personalToken, false)
            : ('/kelola-kpi?tab=data&folder_id=' . $folderId);
        $fullLink = self::buildPublicUrl($portalLink);
        $nilaiInfo = ($nilaiSave !== null) ? ("\nNilai KPI: *" . number_format($nilaiSave, 2) . "* ({$predSave})") : '';

        $pushSent = false;
        try {
            if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                $judul = $isApprove
                    ? "✅ Pengumpulan KPI Disetujui ({$sub['nama_folder']})"
                    : "❌ Pengumpulan KPI Ditolak ({$sub['nama_folder']})";
                $pesan = $isApprove
                    ? "Alhamdulillah, pengumpulan KPI Anda pada folder {$sub['nama_folder']} telah DISETUJUI oleh {$adminNama}."
                        . ($nilaiSave !== null ? " Nilai KPI: " . number_format($nilaiSave, 2) . " ({$predSave})." : '')
                        . ($catPenSave ? "\nCatatan: {$catPenSave}" : '')
                    : "Pengumpulan KPI Anda pada folder {$sub['nama_folder']} DITOLAK oleh {$adminNama}.\nAlasan Penolakan: {$alasanClean}\nSilakan perbaiki dan unggah ulang melalui menu Data KPI.";
                $resPush = PusatNotifikasiModel::sendPersonalNotification([], [$pegawaiId], [
                    'judul'           => $judul,
                    'pesan'           => $pesan,
                    'link_url'        => $portalLink,
                    'link_label'      => $isApprove ? 'Lihat Hasil KPI' : 'Perbaiki & Kirim Ulang KPI',
                    'prioritas'       => $isApprove ? 'success' : 'urgent',
                    'target_platform' => 'both',
                    'topic'           => $isApprove ? 'kpi_approved' : 'kpi_rejected',
                    'created_by'      => $adminUserId,
                    'created_by_name' => $adminNama,
                ]);
                $pushSent = !empty($resPush['success']);
            }
        } catch (Throwable $e) {
            error_log('KpiModel processApproval Push error: ' . $e->getMessage());
        }

        $waSent = false;
        $waPhone = trim((string)($sub['no_wa'] ?? ''));
        if ($waPhone !== '') {
            try {
                require_once BASE_PATH . '/core/WaGateway.php';
                if (class_exists('WaGateway') && WaGateway::isEnabled()) {
                    $waMsg = $isApprove
                        ? "*✅ PENGUMPULAN KPI DISETUJUI*\n\n"
                            . "Yth. *{$namaPeg}*\n"
                            . "Folder  : *{$sub['nama_folder']}*\n"
                            . "Status  : *DISETUJUI*\n"
                            . "Penilai : {$adminNama}"
                            . $nilaiInfo
                            . ($catPenSave ? "\nCatatan : {$catPenSave}" : '')
                            . "\n\nLihat detail & perkembangan KPI Anda di:\n{$fullLink}"
                        : "*❌ PENGUMPULAN KPI DITOLAK / PERLU REVISI*\n\n"
                            . "Yth. *{$namaPeg}*\n"
                            . "Folder  : *{$sub['nama_folder']}*\n"
                            . "Status  : *DITOLAK*\n"
                            . "Oleh    : {$adminNama}\n"
                            . "Alasan  : *{$alasanClean}*\n\n"
                            . "Mohon segera perbaiki dan kirim ulang file/link KPI Anda melalui tautan berikut:\n{$fullLink}";
                    $waRes = WaGateway::send($waPhone, $waMsg, ['module' => 'kelola-kpi']);
                    $waSent = !empty($waRes['success']);
                }
            } catch (Throwable $e) {
                error_log('KpiModel processApproval WA error: ' . $e->getMessage());
            }
        }

        return [
            'status'    => $isApprove ? 'disetujui' : 'ditolak',
            'push_sent' => $pushSent,
            'wa_sent'   => $waSent,
            'nama'      => $namaPeg,
        ];
    }

    // =========================================================================
    // 6. SIMPAN DATA PENILAIAN KPI (SATUAN / MASSAL)
    // =========================================================================

    public static function savePenilaianBatch(int $folderId, array $items, int $actorUserId, string $actorNama): int
    {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            throw new InvalidArgumentException('Folder KPI tidak ditemukan.');
        }

        $saved = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($items as $pegIdRaw => $cfg) {
            $pegId = (int)$pegIdRaw;
            if ($pegId <= 0 || !is_array($cfg)) continue;
            $nilaiStr = trim((string)($cfg['nilai_kpi'] ?? ''));
            $catatan  = trim((string)($cfg['catatan_penilai'] ?? ''));

            if ($nilaiStr === '' && $catatan === '') {
                continue;
            }
            $nilai = null;
            if ($nilaiStr !== '') {
                $normStr = str_replace(',', '.', $nilaiStr);
                if (!is_numeric($normStr)) {
                    throw new InvalidArgumentException("Format Nilai KPI '{$nilaiStr}' tidak valid. Gunakan angka 1–4.");
                }
                $nilai = round((float)$normStr, 2);
                if ($nilai < 1.0 || $nilai > 4.0) {
                    throw new InvalidArgumentException("Nilai KPI ({$nilaiStr}) harus berada pada rentang 1 sampai 4.");
                }
            }
            $pred  = self::computePredikat($nilai);

            $existing = self::db()->find("SELECT id, nilai_kpi, status FROM `kpi_submissions` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1", [$folderId, $pegId]);
            if ($existing) {
                self::db()->query("
                    UPDATE `kpi_submissions`
                    SET nilai_kpi = ?, predikat = ?, catatan_penilai = ?,
                        dinilai_oleh = ?, dinilai_oleh_nama = ?, dinilai_at = ?, updated_at = NOW()
                    WHERE id = ?
                ", [$nilai, $pred, $catatan ?: null, $actorUserId, $actorNama, $now, (int)$existing['id']]);
                $subId = (int)$existing['id'];
            } else {
                $pegRows = self::getAssignedPegawaiList(null, null, $pegId);
                $peg = $pegRows[0] ?? null;
                self::db()->query("
                    INSERT INTO `kpi_submissions` (
                        folder_id, pegawai_id, unit_penugasan, jabatan_penugasan,
                        nilai_kpi, predikat, catatan_penilai,
                        dinilai_oleh, dinilai_oleh_nama, dinilai_at, status, sumber
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'belum', 'web_admin')
                ", [
                    $folderId,
                    $pegId,
                    $peg['unit_penugasan'] ?? null,
                    $peg['jabatan_penugasan'] ?? null,
                    $nilai,
                    $pred,
                    $catatan ?: null,
                    $actorUserId,
                    $actorNama,
                    $now,
                ]);
                $subId = (int)self::db()->lastInsertId();
            }

            if ($nilai !== null) {
                self::addLog($folderId, $subId, $pegId, 'nilai', $nilai, "Penilaian KPI: {$nilai} ({$pred})" . ($catatan ? " — {$catatan}" : ''), $actorUserId, $actorNama);
            }
            $saved++;
        }

        return $saved;
    }

    // =========================================================================
    // 7. BROADCAST LINK PENGUMPULAN KPI BERDASARKAN FILTER UNIT (WA + PUSH)
    // =========================================================================

    public static function broadcastLinkPengumpulan(
        int $folderId,
        ?string $unitFilter,
        string $targetMode,
        string $customPesan,
        bool $sendWa,
        bool $sendPush,
        int $actorUserId,
        string $actorNama,
        array $specificPegawaiIds = []
    ): array {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            throw new InvalidArgumentException('Folder KPI tidak ditemukan.');
        }

        $cleanSpecificIds = array_values(array_unique(array_filter(array_map('intval', $specificPegawaiIds), static fn($v) => $v > 0)));
        $isIndividualMode = !empty($cleanSpecificIds);

        $rows = self::getFolderKpiRows($folderId, $isIndividualMode ? null : ($unitFilter ?: null));
        $targets = [];
        foreach ($rows as $r) {
            if ($isIndividualMode) {
                if (!in_array((int)$r['pegawai_id'], $cleanSpecificIds, true)) {
                    continue;
                }
            } elseif ($targetMode === 'belum_dan_ditolak') {
                if (!in_array($r['status'], ['belum', 'ditolak'], true)) {
                    continue;
                }
            } elseif ($targetMode === 'belum') {
                if ($r['status'] !== 'belum') {
                    continue;
                }
            }
            $targets[] = $r;
        }

        if (empty($targets)) {
            throw new RuntimeException('Tidak ada pegawai target yang cocok dengan filter yang dipilih.');
        }

        $batasStr = !empty($folder['batas_tanggal']) ? self::formatTanggalIndo($folder['batas_tanggal'], true) : 'Secepatnya';
        $unitLabel = $isIndividualMode
            ? (count($targets) === 1 ? ($targets[0]['nama'] . ' — ' . $targets[0]['unit_penugasan']) : (count($targets) . ' Pegawai Terpilih'))
            : (trim((string)$unitFilter) !== '' ? trim((string)$unitFilter) : ($folder['unit'] ?: 'Semua Unit'));

        // Pastikan setiap pegawai memiliki token form pribadi unik (/kpi-form/{token})
        $pegawaiIds = array_map(static fn($t) => (int)$t['pegawai_id'], $targets);
        $tokenMap = self::ensureTokensForFolderPegawai($folderId, $pegawaiIds);

        $pushCount = 0;
        if ($sendPush) {
            try {
                if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                    require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                    foreach ($targets as $t) {
                        $pid = (int)$t['pegawai_id'];
                        $tok = (string)($tokenMap[$pid] ?? $t['form_token'] ?? '');
                        $pegRelLink = $tok !== '' ? self::buildPersonalFormUrl($tok, false) : "/kelola-kpi?tab=data&folder_id={$folderId}&submit=1";
                        $pegFullLink = self::buildPublicUrl($pegRelLink);

                        $pesanPush = trim($customPesan) !== ''
                            ? str_replace(
                                ['{nama}', '{jabatan}', '{unit}', '{folder}', '{batas}', '{link}'],
                                [$t['nama'], $t['jabatan_penugasan'], $t['unit_penugasan'], $folder['nama_folder'], $batasStr, $pegFullLink],
                                trim($customPesan)
                            )
                            : "Halo {$t['nama']} ({$t['jabatan_penugasan']}), form pribadi pengumpulan KPI {$folder['nama_folder']} siap diisi. Batas: {$batasStr}. Klik untuk mengisi Nilai KPI, Link Canva, & File PDF.";

                        $pRes = PusatNotifikasiModel::sendPersonalNotification([], [$pid], [
                            'judul'           => "📢 Link Form KPI Pribadi: {$folder['nama_folder']}",
                            'pesan'           => $pesanPush,
                            'link_url'        => $pegRelLink,
                            'link_label'      => 'Buka Form KPI Pribadi',
                            'prioritas'       => 'warning',
                            'target_platform' => 'both',
                            'topic'           => 'kpi_broadcast_pengumpulan',
                            'unit'            => $t['unit_penugasan'] ?: ($unitFilter ?: $folder['unit']),
                            'created_by'      => $actorUserId,
                            'created_by_name' => $actorNama,
                        ]);
                        $pushCount += (int)($pRes['sent_users'] ?? 0);
                    }
                }
            } catch (Throwable $e) {
                error_log('KpiModel broadcast Push error: ' . $e->getMessage());
            }
        }

        $waSent = 0;
        $waSkipped = 0;
        $waFailed = 0;
        $lastSentLink = '';
        if ($sendWa) {
            try {
                require_once BASE_PATH . '/core/WaGateway.php';
                $waActive = class_exists('WaGateway') && WaGateway::isEnabled();
                if ($waActive) {
                    foreach ($targets as $idx => $t) {
                        $pid = (int)$t['pegawai_id'];
                        $tok = (string)($tokenMap[$pid] ?? $t['form_token'] ?? '');
                        $pegFullLink = $tok !== ''
                            ? self::buildPersonalFormUrl($tok, true)
                            : self::buildPublicUrl("/kelola-kpi?tab=data&folder_id={$folderId}&submit=1");
                        $lastSentLink = $pegFullLink;

                        $phone = trim((string)($t['no_wa'] ?? ''));
                        if ($phone === '') {
                            $waSkipped++;
                            continue;
                        }
                        $body = trim($customPesan) !== ''
                            ? str_replace(
                                ['{nama}', '{jabatan}', '{unit}', '{folder}', '{batas}', '{link}'],
                                [$t['nama'], $t['jabatan_penugasan'], $t['unit_penugasan'], $folder['nama_folder'], $batasStr, $pegFullLink],
                                trim($customPesan)
                            )
                            : "*📢 FORM PRIBADI PENGUMPULAN KPI*\n\n"
                                . "Yth. *{$t['nama']}*\n"
                                . "Jabatan : {$t['jabatan_penugasan']}\n"
                                . "Unit    : {$t['unit_penugasan']}\n"
                                . "Folder  : *{$folder['nama_folder']}*\n"
                                . "Batas   : {$batasStr}\n\n"
                                . "Berikut adalah *Link Form Pribadi* Anda (Nama & Jabatan sudah otomatis terisi). Silakan isi *Nilai KPI (desimal)*, *Link Canva / Dokumen*, dan upload *File PDF* langsung melalui tautan ini:\n\n"
                                . "{$pegFullLink}\n\n"
                                . "_Tautan ini bersifat pribadi khusus untuk Anda. Terima kasih._";
                        if (strpos($body, $pegFullLink) === false) {
                            $body .= "\n\nLink Form Pribadi Anda:\n{$pegFullLink}";
                        }
                        $res = WaGateway::send($phone, $body, ['module' => 'kelola-kpi']);
                        if (!empty($res['success'])) {
                            $waSent++;
                        } else {
                            $waFailed++;
                        }
                        if ($idx > 0 && $idx < count($targets) - 1) {
                            usleep(250000); // jeda 0.25 detik agar aman dari rate-limit WA
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('KpiModel broadcast WA error: ' . $e->getMessage());
            }
        }

        self::db()->query(
            "UPDATE `kpi_folders` SET broadcast_count = broadcast_count + 1, last_broadcast_at = NOW() WHERE id = ?",
            [$folderId]
        );
        self::addLog(
            $folderId,
            null,
            count($targets) === 1 ? (int)$targets[0]['pegawai_id'] : null,
            'broadcast',
            null,
            "Broadcast link form pribadi (" . ($isIndividualMode ? 'Personal: ' : 'Unit: ') . "{$unitLabel}): " . count($targets) . " target (WA terkirim: {$waSent}, gagal: {$waFailed}, tanpa WA: {$waSkipped}; Push akun: {$pushCount})",
            $actorUserId,
            $actorNama
        );

        return [
            'total_target' => count($targets),
            'wa_sent'      => $waSent,
            'wa_failed'    => $waFailed,
            'wa_skipped'   => $waSkipped,
            'push_users'   => $pushCount,
            'link'         => $lastSentLink,
        ];
    }

    // =========================================================================
    // 8. DASHBOARD SUMMARY & TREND GRAFIK
    // =========================================================================

    public static function getDashboardData(?int $selectedFolderId, ?string $unitFilter = null, ?int $onlyPegawaiId = null): array
    {
        self::init();
        $folders = self::getFolderList(null, $onlyPegawaiId);
        $activeFolder = null;
        if ($selectedFolderId && $selectedFolderId > 0) {
            foreach ($folders as $f) {
                if ((int)$f['id'] === $selectedFolderId) {
                    $activeFolder = $f;
                    break;
                }
            }
        }
        if (!$activeFolder && !empty($folders)) {
            $activeFolder = $folders[0];
        }

        $rows = $activeFolder
            ? self::getFolderKpiRows((int)$activeFolder['id'], $unitFilter ?: null, null, null, $onlyPegawaiId)
            : [];

        $stats = [
            'total_pegawai' => count($rows),
            'sudah_kumpul'  => 0,
            'belum_kumpul'  => 0,
            'menunggu'      => 0,
            'disetujui'     => 0,
            'ditolak'       => 0,
            'dinilai'       => 0,
            'avg_nilai'     => 0.0,
            'pct_kumpul'    => 0.0,
            'predikat'      => ['Sangat Baik' => 0, 'Baik' => 0, 'Cukup' => 0, 'Kurang' => 0],
        ];

        $byUnit = [];
        $sumNilai = 0.0;
        foreach ($rows as $r) {
            $st = $r['status'];
            if ($st === 'belum') {
                $stats['belum_kumpul']++;
            } else {
                $stats['sudah_kumpul']++;
                if (isset($stats[$st])) $stats[$st]++;
            }
            if ($r['nilai_kpi'] !== null) {
                $stats['dinilai']++;
                $sumNilai += (float)$r['nilai_kpi'];
                $pr = $r['predikat'] ?: self::computePredikat((float)$r['nilai_kpi']);
                if ($pr && isset($stats['predikat'][$pr])) {
                    $stats['predikat'][$pr]++;
                }
            }

            $uKey = $r['unit_penugasan'] ?: 'Lainnya';
            if (!isset($byUnit[$uKey])) {
                $byUnit[$uKey] = ['unit' => $uKey, 'total' => 0, 'kumpul' => 0, 'disetujui' => 0, 'menunggu' => 0, 'ditolak' => 0, 'sum_nilai' => 0.0, 'cnt_nilai' => 0];
            }
            $byUnit[$uKey]['total']++;
            if ($st !== 'belum') $byUnit[$uKey]['kumpul']++;
            if ($st === 'disetujui') $byUnit[$uKey]['disetujui']++;
            if ($st === 'menunggu') $byUnit[$uKey]['menunggu']++;
            if ($st === 'ditolak') $byUnit[$uKey]['ditolak']++;
            if ($r['nilai_kpi'] !== null) {
                $byUnit[$uKey]['sum_nilai'] += (float)$r['nilai_kpi'];
                $byUnit[$uKey]['cnt_nilai']++;
            }
        }

        if ($stats['total_pegawai'] > 0) {
            $stats['pct_kumpul'] = round(($stats['sudah_kumpul'] / $stats['total_pegawai']) * 100, 1);
        }
        if ($stats['dinilai'] > 0) {
            $stats['avg_nilai'] = round($sumNilai / $stats['dinilai'], 2);
        }

        $unitSummary = [];
        foreach ($byUnit as $u) {
            $u['pct_kumpul'] = $u['total'] > 0 ? round(($u['kumpul'] / $u['total']) * 100, 1) : 0;
            $u['avg_nilai']  = $u['cnt_nilai'] > 0 ? round($u['sum_nilai'] / $u['cnt_nilai'], 2) : null;
            $unitSummary[] = $u;
        }

        // Trend perkembangan rata-rata nilai KPI lintas folder (kronologis)
        $trend = [];
        $chronFolders = array_reverse($folders);
        foreach (array_slice($chronFolders, -8) as $cf) {
            if ($onlyPegawaiId !== null && $onlyPegawaiId > 0) {
                $mySub = self::db()->find("SELECT nilai_kpi, status FROM `kpi_submissions` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1", [(int)$cf['id'], $onlyPegawaiId]);
                $trend[] = [
                    'folder_id'   => (int)$cf['id'],
                    'label'       => $cf['nama_folder'],
                    'avg_nilai'   => ($mySub && $mySub['nilai_kpi'] !== null) ? round((float)$mySub['nilai_kpi'], 2) : 0.0,
                    'has_nilai'   => ($mySub && $mySub['nilai_kpi'] !== null),
                    'cnt_kumpul'  => ($mySub && $mySub['status'] !== 'belum') ? 1 : 0,
                ];
            } else {
                $trend[] = [
                    'folder_id'   => (int)$cf['id'],
                    'label'       => $cf['nama_folder'],
                    'avg_nilai'   => $cf['avg_nilai'] !== null ? round((float)$cf['avg_nilai'], 2) : 0.0,
                    'has_nilai'   => $cf['avg_nilai'] !== null,
                    'cnt_kumpul'  => (int)($cf['total_submitted'] ?? 0),
                ];
            }
        }

        return [
            'active_folder' => $activeFolder,
            'stats'         => $stats,
            'by_unit'       => $unitSummary,
            'trend'         => $trend,
        ];
    }

    private static function addLog(int $folderId, ?int $subId, ?int $pegawaiId, string $aksi, ?float $nilaiKpi, string $ket, ?int $actorId, string $actorNama): void
    {
        try {
            self::db()->query("
                INSERT INTO `kpi_logs` (`folder_id`, `submission_id`, `pegawai_id`, `aksi`, `nilai_kpi`, `keterangan`, `actor_id`, `actor_nama`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ", [$folderId, $subId, $pegawaiId, $aksi, $nilaiKpi, $ket, $actorId, $actorNama]);
        } catch (Throwable $e) {}
    }

    public static function buildPublicUrl(string $relPath): string
    {
        $clean = ltrim($relPath, '/');
        if (function_exists('url')) {
            $u = url($clean);
            if (preg_match('#^https?://#i', $u)) {
                return $u;
            }
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'eportal.binainsanpalu.sch.id';
        return $scheme . '://' . $host . '/' . $clean;
    }

    // =========================================================================
    // 7. SPINNER UNDIAN PENAMPIL & STAGE PRESENTASI CANVA + TIMER
    // =========================================================================

    /**
     * Cek apakah tautan termasuk domain Canva (canva.com / canva.link / canva.site).
     */
    public static function isCanvaUrl(?string $rawUrl): bool
    {
        $str = strtolower(trim((string)$rawUrl));
        if ($str === '') {
            return false;
        }
        return strpos($str, 'canva.com') !== false
            || strpos($str, 'canva.link') !== false
            || strpos($str, 'canva.site') !== false;
    }

    /**
     * Ekstrak URL murni jika pengguna menempelkan potongan HTML <iframe src="..."> dari menu Embed Canva.
     */
    private static function extractUrlFromInput(string $rawUrl): string
    {
        $str = trim($rawUrl);
        if ($str !== '' && stripos($str, '<iframe') !== false) {
            if (preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $str, $m)) {
                return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        return $str;
    }

    /**
     * Ubah tautan Canva / Google Drive / Google Docs / Sheets / Slides menjadi URL embed yang ramah iframe.
     */
    public static function buildSmartEmbedUrl(?string $rawUrl): string
    {
        $str = self::extractUrlFromInput((string)$rawUrl);
        if ($str === '') {
            return '';
        }

        $parts = @parse_url($str);
        if (!is_array($parts) || empty($parts['host'])) {
            return $str;
        }

        $scheme = $parts['scheme'] ?? 'https';
        $host   = strtolower((string)$parts['host']);
        $path   = (string)($parts['path'] ?? '');
        $query  = (string)($parts['query'] ?? '');

        if (strpos($host, 'canva.com') !== false) {
            if (stripos($path, '/design/') !== false) {
                if (preg_match('#/(edit|watch|present|view)/?$#i', $path)) {
                    $path = (string)preg_replace('#/(edit|watch|present|view)/?$#i', '/view', $path);
                } else {
                    $path = rtrim($path, '/') . '/view';
                }
            }
            parse_str($query, $qArr);
            foreach (['utm_content', 'utm_campaign', 'utm_medium', 'utm_source', 'utlId', 'embed'] as $stripKey) {
                unset($qArr[$stripKey]);
            }
            $rebuiltQuery = http_build_query($qArr);
            $urlOut = $scheme . '://' . $parts['host'] . $path;
            $urlOut .= ($rebuiltQuery !== '') ? ('?' . $rebuiltQuery . '&embed') : '?embed';
            return $urlOut;
        }

        if (strpos($host, 'drive.google.com') !== false) {
            if (preg_match('#/file/d/([^/]+)#', $path, $m)) {
                return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
            }
        }

        if (strpos($host, 'docs.google.com') !== false) {
            if (preg_match('#/presentation/d/([^/]+)#', $path, $m)) {
                return 'https://docs.google.com/presentation/d/' . $m[1] . '/embed?start=false&loop=false&delayms=3000';
            }
            if (preg_match('#/document/d/([^/]+)#', $path, $m)) {
                return 'https://docs.google.com/document/d/' . $m[1] . '/preview';
            }
            if (preg_match('#/spreadsheets/d/([^/]+)#', $path, $m)) {
                return 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/preview';
            }
        }

        return $str;
    }

    /**
     * Validasi URL publik HTTP/HTTPS untuk mencegah SSRF pada resolve link eksternal.
     */
    private static function isPublicHttpUrl(string $url): bool
    {
        $parts = @parse_url(trim($url));
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host   = strtolower((string)($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        $ips = @gethostbynamel($host);
        if (is_array($ips) && !empty($ips)) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    return false;
                }
            }
        }
        return true;
    }

    private static function resolveRelativeRedirectUrl(string $baseUrl, string $location): string
    {
        $loc = trim($location);
        if ($loc === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $loc)) {
            return $loc;
        }
        $b = @parse_url($baseUrl);
        if (!is_array($b) || empty($b['host'])) {
            return $loc;
        }
        $scheme = $b['scheme'] ?? 'https';
        if (str_starts_with($loc, '//')) {
            return $scheme . ':' . $loc;
        }
        $port = isset($b['port']) ? (':' . $b['port']) : '';
        $origin = $scheme . '://' . $b['host'] . $port;
        if (str_starts_with($loc, '/')) {
            return $origin . $loc;
        }
        $dir = preg_replace('#/[^/]*$#', '/', (string)($b['path'] ?? '/'));
        return $origin . $dir . $loc;
    }

    private static function parseHttpResponseHeaders(string $rawHeaderBlock): array
    {
        $status = 0;
        $headers = [];
        $blocks = preg_split("/\r\n\r\n|\n\n|\r\r/", trim($rawHeaderBlock));
        $lastBlock = is_array($blocks) && !empty($blocks) ? end($blocks) : $rawHeaderBlock;
        $lines = preg_split("/\r\n|\n|\r/", (string)$lastBlock);
        foreach ($lines as $i => $line) {
            if ($i === 0 && preg_match('#HTTP/\S+\s+(\d{3})#i', $line, $m)) {
                $status = (int)$m[1];
                continue;
            }
            $pos = strpos($line, ':');
            if ($pos !== false) {
                $k = strtolower(trim(substr($line, 0, $pos)));
                $v = trim(substr($line, $pos + 1));
                $headers[$k] = isset($headers[$k]) ? ($headers[$k] . ', ' . $v) : $v;
            }
        }
        return ['status' => $status, 'headers' => $headers];
    }

    private static function probeUrlHeaders(string $url, bool $useRangeGet = false): array
    {
        if (!function_exists('curl_init') || !self::isPublicHttpUrl($url)) {
            return ['status' => 0, 'headers' => []];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_NOBODY         => !$useRangeGet,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => $useRangeGet ? ['Range: bytes=0-0'] : [],
        ]);
        $resp = curl_exec($ch);
        $hdrSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($resp) || $resp === '') {
            return ['status' => $httpCode, 'headers' => []];
        }
        $hdrBlock = $hdrSize > 0 ? substr($resp, 0, $hdrSize) : $resp;
        $parsed = self::parseHttpResponseHeaders($hdrBlock);
        if ($parsed['status'] === 0 && $httpCode > 0) {
            $parsed['status'] = $httpCode;
        }
        return $parsed;
    }

    /**
     * Resolve short-link (misal canva.link) ke URL Canva/tujuan, bangun URL embed, lalu deteksi header X-Frame-Options/CSP.
     */
    public static function resolveEmbedInfo(string $rawUrl): array
    {
        $cleanRaw = self::extractUrlFromInput($rawUrl);
        $resolvedUrl = $cleanRaw;

        if ($cleanRaw !== '' && function_exists('curl_init') && self::isPublicHttpUrl($cleanRaw)) {
            $curUrl = $cleanRaw;
            for ($hop = 0; $hop < 5; $hop++) {
                if (stripos($curUrl, 'canva.com/design/') !== false) {
                    $resolvedUrl = $curUrl;
                    break;
                }
                $probe = self::probeUrlHeaders($curUrl, false);
                $st = (int)$probe['status'];
                $loc = (string)($probe['headers']['location'] ?? '');
                if ($st >= 300 && $st < 400 && $loc !== '') {
                    $nextUrl = self::resolveRelativeRedirectUrl($curUrl, $loc);
                    if ($nextUrl !== '' && self::isPublicHttpUrl($nextUrl)) {
                        $curUrl = $nextUrl;
                        $resolvedUrl = $curUrl;
                        continue;
                    }
                }
                break;
            }
        }

        $embedUrl = self::buildSmartEmbedUrl($resolvedUrl);
        $isCanva = self::isCanvaUrl($cleanRaw) || self::isCanvaUrl($resolvedUrl);
        $embeddable = 'unknown';
        $reason = '';

        if ($embedUrl !== '' && function_exists('curl_init') && self::isPublicHttpUrl($embedUrl)) {
            $probe = self::probeUrlHeaders($embedUrl, false);
            if ((int)$probe['status'] === 405) {
                $probe = self::probeUrlHeaders($embedUrl, true);
            }
            $st = (int)$probe['status'];
            $hdrs = $probe['headers'] ?? [];
            $loc = strtolower((string)($hdrs['location'] ?? ''));

            if ($st >= 300 && $st < 400 && (
                strpos($loc, '/login') !== false ||
                strpos($loc, 'accounts.google.com/servicelogin') !== false ||
                strpos($loc, 'accounts.google.com/v3/signin') !== false
            )) {
                $embeddable = 'no';
                $reason = 'Tautan membutuhkan login terlebih dahulu sehingga tidak dapat dimuat langsung di iframe.';
            } elseif ($st >= 200 && $st < 300) {
                $xfo = strtoupper((string)($hdrs['x-frame-options'] ?? ''));
                $csp = strtolower((string)($hdrs['content-security-policy'] ?? ''));
                $blockedByXfo = (strpos($xfo, 'DENY') !== false || strpos($xfo, 'SAMEORIGIN') !== false);
                $blockedByCsp = false;

                if (preg_match('/frame-ancestors\s+([^;]+)/i', $csp, $cm)) {
                    $ancestors = trim($cm[1]);
                    $currHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
                    $allowsAll = (preg_match('/(^|\s)\*(\s|$)/', $ancestors) === 1);
                    $allowsHttps = (preg_match('/(^|\s)https:(\s|$)/', $ancestors) === 1);
                    $allowsSelfHost = ($currHost !== '' && strpos($ancestors, $currHost) !== false);
                    if (!$allowsAll && !$allowsHttps && !$allowsSelfHost) {
                        $blockedByCsp = true;
                    }
                }

                if ($blockedByXfo || $blockedByCsp) {
                    $embeddable = 'no';
                    $reason = $isCanva
                        ? 'Desain Canva ini belum mengaktifkan izin Embed (Bagikan -> Lainnya -> Sematkan / Embed).'
                        : 'Situs tujuan memblokir tampilan iframe (X-Frame-Options / CSP frame-ancestors).';
                } else {
                    $embeddable = 'yes';
                }
            }
        }

        return [
            'raw_url'      => $cleanRaw,
            'resolved_url' => $resolvedUrl,
            'embed_url'    => $embedUrl,
            'is_canva'     => $isCanva,
            'embeddable'   => $embeddable,
            'reason'       => $reason,
        ];
    }

    /**
     * Ambil daftar peserta untuk Spinner Tampilan pada sebuah folder beserta riwayat giliran yang sudah tampil.
     */
    public static function getSpinnerParticipants(int $folderId): array
    {
        self::init();
        $rows = self::getFolderKpiRows($folderId);
        if (empty($rows)) {
            return [];
        }

        $turnMap = [];
        try {
            $turns = self::db()->findAll(
                "SELECT pegawai_id, urutan, durasi_detik, picked_at FROM `kpi_spinner_turns` WHERE folder_id = ? ORDER BY urutan ASC, id ASC",
                [$folderId]
            );
            foreach ($turns as $t) {
                $turnMap[(int)$t['pegawai_id']] = $t;
            }
        } catch (Throwable $e) {}

        $out = [];
        foreach ($rows as $r) {
            $pid = (int)$r['pegawai_id'];
            $subId = (int)($r['submission_id'] ?? 0);
            $rawLink = trim((string)($r['file_link'] ?? ''));
            $isCanva = self::isCanvaUrl($rawLink);
            $pdfUrl = (!empty($r['file_pdf']) && $subId > 0) ? self::buildPublicUrl('kelola-kpi/pdf/' . $subId) : '';
            $turn = $turnMap[$pid] ?? null;

            $out[] = [
                'pegawai_id'      => $pid,
                'nama'            => (string)$r['nama'],
                'niy'             => (string)($r['niy'] ?? '-'),
                'unit'            => (string)($r['unit_penugasan'] ?? '-'),
                'jabatan'         => (string)($r['jabatan_penugasan'] ?? '-'),
                'status'          => (string)($r['status'] ?? 'belum'),
                'submission_id'   => $subId,
                'nilai_kpi'       => $r['nilai_kpi'],
                'file_link'       => $rawLink,
                'canva_embed_url' => $rawLink !== '' ? self::buildSmartEmbedUrl($rawLink) : '',
                'is_canva'        => $isCanva,
                'has_link'        => ($rawLink !== ''),
                'file_pdf_nama'   => (string)($r['file_pdf_nama'] ?? ''),
                'pdf_url'         => $pdfUrl,
                'already_picked'  => ($turn !== null),
                'urutan'          => $turn ? (int)$turn['urutan'] : null,
                'durasi_detik'    => ($turn && $turn['durasi_detik'] !== null) ? (int)$turn['durasi_detik'] : null,
                'picked_at'       => $turn ? (string)$turn['picked_at'] : null,
            ];
        }

        return $out;
    }

    /**
     * Tandai pegawai terpilih di roda spinner (idempoten per folder + pegawai).
     */
    public static function markSpinnerPicked(int $folderId, int $pegawaiId, int $actorUserId = 1): array
    {
        self::init();
        $existing = self::db()->find(
            "SELECT pegawai_id, urutan, durasi_detik, picked_at FROM `kpi_spinner_turns` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1",
            [$folderId, $pegawaiId]
        );
        if ($existing) {
            return [
                'pegawai_id' => (int)$existing['pegawai_id'],
                'urutan'     => (int)$existing['urutan'],
                'picked_at'  => (string)$existing['picked_at'],
            ];
        }

        $maxRow = self::db()->find(
            "SELECT COALESCE(MAX(urutan), 0) AS max_urutan FROM `kpi_spinner_turns` WHERE folder_id = ?",
            [$folderId]
        );
        $nextUrutan = ((int)($maxRow['max_urutan'] ?? 0)) + 1;
        $nowWita = (new DateTimeImmutable('now', self::getWitaTimezone()))->format('Y-m-d H:i:s');

        self::db()->query(
            "INSERT INTO `kpi_spinner_turns` (`folder_id`, `pegawai_id`, `urutan`, `picked_at`, `picked_by`) VALUES (?, ?, ?, ?, ?)",
            [$folderId, $pegawaiId, $nextUrutan, $nowWita, $actorUserId > 0 ? $actorUserId : null]
        );

        return [
            'pegawai_id' => $pegawaiId,
            'urutan'     => $nextUrutan,
            'picked_at'  => $nowWita,
        ];
    }

    /**
     * Simpan durasi tampil (detik) saat presentasi Canva selesai.
     */
    public static function updateSpinnerDuration(int $folderId, int $pegawaiId, int $durasiDetik): bool
    {
        self::init();
        $cleanSec = max(0, min(86400, $durasiDetik));
        $existing = self::db()->find(
            "SELECT id FROM `kpi_spinner_turns` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1",
            [$folderId, $pegawaiId]
        );
        if (!$existing) {
            self::markSpinnerPicked($folderId, $pegawaiId, 0);
        }
        self::db()->query(
            "UPDATE `kpi_spinner_turns` SET durasi_detik = ? WHERE folder_id = ? AND pegawai_id = ?",
            [$cleanSec, $folderId, $pegawaiId]
        );
        return true;
    }

    /**
     * Reset urutan penampil spinner (1 pegawai atau semua pegawai dalam folder). Tidak menghapus data pengumpulan KPI.
     */
    public static function resetSpinnerTurns(int $folderId, ?int $pegawaiId = null): int
    {
        self::init();
        if ($pegawaiId !== null && $pegawaiId > 0) {
            $stmt = self::db()->query(
                "DELETE FROM `kpi_spinner_turns` WHERE folder_id = ? AND pegawai_id = ?",
                [$folderId, $pegawaiId]
            );
            return $stmt ? $stmt->rowCount() : 0;
        }

        $stmt = self::db()->query(
            "DELETE FROM `kpi_spinner_turns` WHERE folder_id = ?",
            [$folderId]
        );
        return $stmt ? $stmt->rowCount() : 0;
    }

    // =========================================================================
    // 8. UPDATE STATUS TERBAIK / PENGHARGAAN & RIWAYAT KPI LINTAS TAHUN
    // =========================================================================

    public static function getJenjangOptions(): array
    {
        return ['TK / PAUD', 'SD', 'SMP', 'SMA', 'Yayasan / Support System'];
    }

    public static function matchesJenjang(string $unitText, string $jenjang): bool
    {
        $j = trim($jenjang);
        if ($j === '') {
            return true;
        }
        $u = strtolower(trim($unitText));
        if ($u === '') {
            return false;
        }

        return match ($j) {
            'TK / PAUD'                => preg_match('/\b(tk|paud|ra|kb|pg)\b/i', $u) === 1,
            'SD'                       => preg_match('/\b(sd|sdit|mi)\b/i', $u) === 1,
            'SMP'                      => preg_match('/\b(smp|smpit|mts)\b/i', $u) === 1,
            'SMA'                      => preg_match('/\b(sma|smait|smk|ma)\b/i', $u) === 1,
            'Yayasan / Support System' => preg_match('/yayasan|support|admin|umum|katering|dapur|media|it|keuangan|sarpras|keamanan|kebersihan|asrama|tpq/i', $u) === 1,
            default                    => stripos($u, $j) !== false,
        };
    }

    /**
     * Simpan atau hapus predikat Terbaik / Penghargaan + Keterangan pada submission folder pegawai.
     */
    public static function savePenghargaan(
        int $folderId,
        int $pegawaiId,
        ?string $penghargaan,
        ?string $keterangan,
        int $actorUserId = 1,
        string $actorNama = 'Admin'
    ): array {
        self::init();
        $folder = self::getFolderById($folderId);
        if (!$folder) {
            throw new InvalidArgumentException('Folder KPI tidak ditemukan.');
        }

        $awardClean = mb_substr(trim((string)$penghargaan), 0, 150);
        $ketClean   = trim((string)$keterangan);
        if ($awardClean === '') {
            $ketClean = '';
        }

        $existing = self::db()->find(
            "SELECT id FROM `kpi_submissions` WHERE folder_id = ? AND pegawai_id = ? LIMIT 1",
            [$folderId, $pegawaiId]
        );

        if ($existing) {
            $subId = (int)$existing['id'];
            self::db()->query("
                UPDATE `kpi_submissions`
                SET penghargaan = ?, keterangan_penghargaan = ?, updated_at = NOW()
                WHERE id = ?
            ", [
                $awardClean !== '' ? $awardClean : null,
                $ketClean !== '' ? $ketClean : null,
                $subId,
            ]);
        } else {
            if ($awardClean === '') {
                return ['id' => 0, 'penghargaan' => null];
            }
            $pegRows = self::getAssignedPegawaiList(null, null, $pegawaiId);
            $peg = $pegRows[0] ?? null;
            if (!$peg) {
                throw new InvalidArgumentException('Pegawai tidak ditemukan atau belum memiliki penugasan aktif.');
            }
            self::db()->query("
                INSERT INTO `kpi_submissions` (
                    folder_id, pegawai_id, unit_penugasan, jabatan_penugasan,
                    penghargaan, keterangan_penghargaan, status, sumber
                ) VALUES (?, ?, ?, ?, ?, ?, 'belum', 'web_admin')
            ", [
                $folderId,
                $pegawaiId,
                $peg['unit_penugasan'] ?? null,
                $peg['jabatan_penugasan'] ?? null,
                $awardClean,
                $ketClean !== '' ? $ketClean : null,
            ]);
            $subId = (int)self::db()->lastInsertId();
        }

        $logMsg = $awardClean !== ''
            ? "Penetapan status terbaik: {$awardClean}" . ($ketClean !== '' ? " — {$ketClean}" : '')
            : 'Penghapusan status terbaik / penghargaan KPI.';
        self::addLog($folderId, $subId ?: null, $pegawaiId, 'penghargaan', null, $logMsg, $actorUserId, $actorNama);

        return [
            'id'                     => $subId,
            'penghargaan'            => $awardClean !== '' ? $awardClean : null,
            'keterangan_penghargaan' => $ketClean !== '' ? $ketClean : null,
        ];
    }

    /**
     * Rekap Riwayat KPI seluruh pegawai dari tahun ke tahun dengan filter Jenjang, Unit, Tahun, Predikat & Terbaik.
     */
    public static function getAllPegawaiRiwayatKpi(
        ?string $jenjangFilter = null,
        ?string $unitFilter = null,
        ?int $tahunFilter = null,
        ?string $predikatFilter = null,
        bool $onlyTerbaik = false,
        ?string $search = null,
        ?int $onlyPegawaiId = null
    ): array {
        self::init();

        $pegList = self::getAssignedPegawaiList($unitFilter ?: null, null, $onlyPegawaiId);

        $yearsRows = self::db()->findAll("SELECT DISTINCT tahun FROM `kpi_folders` ORDER BY tahun DESC");
        $years = array_values(array_filter(array_map(static fn($r) => (int)($r['tahun'] ?? 0), $yearsRows)));

        $whereSub = [];
        $paramsSub = [];
        if ($onlyPegawaiId !== null && $onlyPegawaiId > 0) {
            $whereSub[] = "s.pegawai_id = ?";
            $paramsSub[] = $onlyPegawaiId;
        }
        if ($tahunFilter !== null && $tahunFilter > 0) {
            $whereSub[] = "f.tahun = ?";
            $paramsSub[] = $tahunFilter;
        }
        $whereSql = !empty($whereSub) ? ('WHERE ' . implode(' AND ', $whereSub)) : '';

        $subRows = self::db()->findAll("
            SELECT s.id, s.folder_id, s.pegawai_id, s.nilai_kpi, s.predikat,
                   s.penghargaan, s.keterangan_penghargaan, s.status,
                   s.catatan_penilai, s.submitted_at, s.approved_at,
                   f.nama_folder, f.semester, f.tahun, f.unit AS folder_unit
            FROM `kpi_submissions` s
            INNER JOIN `kpi_folders` f ON f.id = s.folder_id
            {$whereSql}
            ORDER BY f.tahun ASC, FIELD(f.semester, 'Ganjil', 'Genap', 'Tahunan') ASC, f.id ASC
        ", $paramsSub);

        $subByPeg = [];
        foreach ($subRows as $sr) {
            $pid = (int)$sr['pegawai_id'];
            $subByPeg[$pid][] = $sr;
        }

        $jenjangClean  = trim((string)$jenjangFilter);
        $predikatClean = trim((string)$predikatFilter);
        $searchClean   = mb_strtolower(trim((string)$search), 'UTF-8');

        $rows = [];
        $sumAllAvg = 0.0;
        $cntScoredPeg = 0;
        $totalAwardsAll = 0;

        foreach ($pegList as $p) {
            $pid = (int)$p['id'];
            $unitText = (string)($p['unit_penugasan'] ?? '');
            if ($jenjangClean !== '' && !self::matchesJenjang($unitText, $jenjangClean)) {
                continue;
            }

            $rawHist = $subByPeg[$pid] ?? [];
            $history = [];
            $scores = [];
            $awards = [];
            $prevScore = null;

            foreach ($rawHist as $h) {
                $nilaiNum = ($h['nilai_kpi'] !== null) ? round((float)$h['nilai_kpi'], 2) : null;
                $pred = $h['predikat'] ?: self::computePredikat($nilaiNum);
                $delta = ($nilaiNum !== null && $prevScore !== null) ? round($nilaiNum - $prevScore, 2) : null;
                if ($nilaiNum !== null) {
                    $prevScore = $nilaiNum;
                    $scores[] = $nilaiNum;
                }

                $awardTitle = isset($h['penghargaan']) && trim((string)$h['penghargaan']) !== '' ? trim((string)$h['penghargaan']) : null;
                $awardKet   = isset($h['keterangan_penghargaan']) && trim((string)$h['keterangan_penghargaan']) !== '' ? trim((string)$h['keterangan_penghargaan']) : null;

                if ($awardTitle !== null) {
                    $awards[] = [
                        'penghargaan' => $awardTitle,
                        'keterangan'  => $awardKet,
                        'nama_folder' => (string)$h['nama_folder'],
                        'tahun'       => (int)$h['tahun'],
                        'semester'    => (string)$h['semester'],
                    ];
                }

                $history[] = [
                    'folder_id'              => (int)$h['folder_id'],
                    'nama_folder'            => (string)$h['nama_folder'],
                    'semester'               => (string)$h['semester'],
                    'tahun'                  => (int)$h['tahun'],
                    'nilai_num'              => $nilaiNum,
                    'predikat'               => $pred,
                    'delta'                  => $delta,
                    'penghargaan'            => $awardTitle,
                    'keterangan_penghargaan' => $awardKet,
                    'status'                 => (string)($h['status'] ?? 'belum'),
                    'catatan_penilai'        => $h['catatan_penilai'] ?? null,
                ];
            }

            $avgNilai    = !empty($scores) ? round(array_sum($scores) / count($scores), 2) : null;
            $avgPredikat = self::computePredikat($avgNilai);
            $latestScore = !empty($scores) ? end($scores) : null;
            $latestPred  = self::computePredikat($latestScore);
            $bestNilai   = !empty($scores) ? max($scores) : null;
            $growth      = count($scores) >= 2 ? round(end($scores) - $scores[0], 2) : null;

            if ($predikatClean !== '') {
                $matchPred = (strcasecmp((string)$latestPred, $predikatClean) === 0 || strcasecmp((string)$avgPredikat, $predikatClean) === 0);
                if (!$matchPred) {
                    continue;
                }
            }

            if ($onlyTerbaik && empty($awards)) {
                continue;
            }

            if ($searchClean !== '') {
                $haystackParts = [
                    (string)$p['nama_tampil'],
                    (string)($p['niy'] ?? ''),
                    $unitText,
                    (string)($p['jabatan_penugasan'] ?? ''),
                ];
                foreach ($awards as $aw) {
                    $haystackParts[] = $aw['penghargaan'];
                    $haystackParts[] = (string)($aw['keterangan'] ?? '');
                }
                $haystack = mb_strtolower(implode(' ', $haystackParts), 'UTF-8');
                if (mb_strpos($haystack, $searchClean, 0, 'UTF-8') === false) {
                    continue;
                }
            }

            if ($avgNilai !== null) {
                $sumAllAvg += $avgNilai;
                $cntScoredPeg++;
            }
            $totalAwardsAll += count($awards);

            $rows[] = [
                'pegawai_id'        => $pid,
                'nama'              => (string)$p['nama_tampil'],
                'niy'               => (string)($p['niy'] ?? '-'),
                'unit_penugasan'    => $unitText,
                'jabatan_penugasan' => (string)($p['jabatan_penugasan'] ?? '-'),
                'history'           => $history,
                'total_periode'     => count($history),
                'avg_nilai'         => $avgNilai,
                'avg_predikat'      => $avgPredikat,
                'latest_nilai'      => $latestScore,
                'latest_predikat'   => $latestPred,
                'best_nilai'        => $bestNilai,
                'growth'            => $growth,
                'awards'            => $awards,
                'total_awards'      => count($awards),
            ];
        }

        return [
            'years'        => $years,
            'jenjang_list' => self::getJenjangOptions(),
            'rows'         => $rows,
            'summary'      => [
                'total_pegawai'   => count($rows),
                'sudah_ada_nilai' => $cntScoredPeg,
                'avg_all'         => $cntScoredPeg > 0 ? round($sumAllAvg / $cntScoredPeg, 2) : null,
                'total_awards'    => $totalAwardsAll,
            ],
        ];
    }
}
