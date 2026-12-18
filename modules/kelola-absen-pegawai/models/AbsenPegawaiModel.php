<?php
/**
 * AbsenPegawaiModel - Model untuk Modul Kelola Absen Pegawai
 * Portal BIP
 *
 * Fitur Utama:
 * 1. Pengaturan Global:
 *    - Radius Absen Global (meter: 5m, 10m, 15m, dst.) -> Berlaku untuk SEMUA pegawai & SEMUA unit
 *    - Lokasi Kantor Semula / Default (Nama Kantor, Latitude, Longitude) -> Acuan saat di-reset ke semula
 * 2. Lokasi Custom Per Unit (Nama Kantor, Latitude, Longitude per Unit Tugas)
 * 3. Lokasi Custom Per Pegawai (Nama Kantor, Latitude, Longitude per Individu Pegawai)
 * 4. Reset Lokasi Absen ke Semula (Per Pegawai, Per Unit, maupun Reset Semua Sekaligus)
 * 5. Pencatatan & Rekap Log Kehadiran Absen Pegawai
 */

class AbsenPegawaiModel
{
    private static bool $initialized = false;

    public static function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Inisialisasi tabel-tabel Kelola Absen Pegawai secara otomatis dan idempoten
     */
    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $stampFile = BASE_PATH . '/storage/logs/.schema_absen_pegawai_v12.stamp';
        if (file_exists($stampFile)) {
            return;
        }

        $pdo = self::db()->getConnection();

        // 0. Tabel Pengaturan Hari Libur (Selain Minggu)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_libur` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `tanggal` DATE NOT NULL,
                `nama_libur` VARCHAR(150) NOT NULL,
                `jenis` ENUM('nasional', 'cuti_bersama', 'yayasan', 'lainnya') NOT NULL DEFAULT 'nasional',
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_absen_libur_tanggal` (`tanggal`),
                KEY `idx_absen_libur_jenis` (`jenis`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 1. Tabel Pengaturan Global Absen (Radius Global & Lokasi Semula/Default)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_pengaturan` (
                `id` INT PRIMARY KEY DEFAULT 1,
                `nama_kantor_default` VARCHAR(150) NOT NULL DEFAULT 'Kampus Utama SIT Bina Insan Palu',
                `latitude_default` DECIMAL(10, 7) NOT NULL DEFAULT -0.8917000,
                `longitude_default` DECIMAL(10, 7) NOT NULL DEFAULT 119.8707000,
                `radius_meter` INT NOT NULL DEFAULT 10 COMMENT 'Radius global dalam meter untuk seluruh pegawai & unit',
                `jam_masuk_mulai` TIME NOT NULL DEFAULT '06:00:00',
                `jam_masuk_batas` TIME NOT NULL DEFAULT '07:30:00',
                `jam_pulang_mulai` TIME NOT NULL DEFAULT '15:00:00',
                `periode_awal` DATE NULL,
                `periode_akhir` DATE NULL,
                `updated_by` INT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Pastikan kolom periode_awal dan periode_akhir ada pada absen_pegawai_pengaturan
        try {
            $colsPeriode = $pdo->query("SHOW COLUMNS FROM `absen_pegawai_pengaturan` LIKE 'periode_awal'")->fetchAll();
            if (empty($colsPeriode)) {
                $pdo->exec("ALTER TABLE `absen_pegawai_pengaturan` ADD COLUMN `periode_awal` DATE NULL AFTER `jam_pulang_mulai`, ADD COLUMN `periode_akhir` DATE NULL AFTER `periode_awal`");
                $pdo->exec("UPDATE `absen_pegawai_pengaturan` SET `periode_awal` = DATE_FORMAT(NOW(), '%Y-%m-01'), `periode_akhir` = LAST_DAY(NOW()) WHERE `id` = 1 AND `periode_awal` IS NULL");
            }
        } catch (Throwable $e) {}

        // Pastikan tabel pengaturan rekap jurnal guru tersedia
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `jurnal_guru_pengaturan` (
                    `id` INT NOT NULL DEFAULT 1,
                    `periode_awal` DATE NULL,
                    `periode_akhir` DATE NULL,
                    `keterangan` VARCHAR(255) NULL,
                    `updated_by` INT NULL,
                    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            $pdo->exec("
                INSERT IGNORE INTO `jurnal_guru_pengaturan`
                (`id`, `periode_awal`, `periode_akhir`, `keterangan`)
                VALUES (1, DATE_FORMAT(NOW(), '%Y-%m-01'), LAST_DAY(NOW()), 'Default Periode Rekap Jurnal PIC')
            ");
        } catch (Throwable $e) {}

        // Pastikan baris pengaturan default ID=1 selalu ada
        $pdo->exec("
            INSERT IGNORE INTO `absen_pegawai_pengaturan`
            (`id`, `nama_kantor_default`, `latitude_default`, `longitude_default`, `radius_meter`, `jam_masuk_mulai`, `jam_masuk_batas`, `jam_pulang_mulai`)
            VALUES (1, 'Kampus Utama SIT Bina Insan Palu', -0.8917000, 119.8707000, 10, '06:00:00', '07:30:00', '15:00:00')
        ");

        // 2. Tabel Lokasi Custom Per Unit Tugas
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_lokasi_unit` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `unit_tugas` VARCHAR(100) NOT NULL UNIQUE,
                `nama_kantor` VARCHAR(150) NOT NULL,
                `latitude` DECIMAL(10, 7) NOT NULL,
                `longitude` DECIMAL(10, 7) NOT NULL,
                `is_custom` TINYINT(1) NOT NULL DEFAULT 1,
                `updated_by` INT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_absen_unit` (`unit_tugas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Tabel Lokasi Custom Per Pegawai
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_lokasi` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pegawai_id` INT NOT NULL UNIQUE,
                `mode_lokasi` ENUM('default', 'unit', 'custom') NOT NULL DEFAULT 'default',
                `nama_kantor` VARCHAR(150) NOT NULL,
                `latitude` DECIMAL(10, 7) NOT NULL,
                `longitude` DECIMAL(10, 7) NOT NULL,
                `tanggal_mulai` DATE NULL DEFAULT NULL,
                `tanggal_selesai` DATE NULL DEFAULT NULL,
                `hari_aktif` VARCHAR(100) NULL DEFAULT NULL,
                `keterangan` VARCHAR(255) NULL,
                `updated_by` INT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_absen_pegawai_id` (`pegawai_id`),
                INDEX `idx_absen_mode` (`mode_lokasi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3b. Tabel Nomor Urut Custom Pegawai Per Unit di Rekap Absen
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_urutan_unit` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `unit_tugas` VARCHAR(100) NOT NULL,
                `pegawai_id` INT NOT NULL,
                `nomor_urut` INT NOT NULL DEFAULT 9999,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_unit_pegawai` (`unit_tugas`, `pegawai_id`),
                INDEX `idx_unit_urut` (`unit_tugas`, `nomor_urut`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3c. Tabel Pengajuan Perbaikan Absen (dari Portal Guru Mobile -> Approval Dashboard)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_perbaikan` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `pegawai_id` INT NOT NULL,
                `user_id` INT NULL DEFAULT NULL,
                `tanggal` DATE NOT NULL,
                `jenis_perbaikan` ENUM('absen_masuk', 'absen_pulang', 'masuk_dan_pulang', 'ubah_status') NOT NULL DEFAULT 'masuk_dan_pulang',
                `status_usulan` ENUM('Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Dinas Luar') NOT NULL DEFAULT 'Hadir',
                `jam_masuk_usulan` TIME NULL DEFAULT NULL,
                `jam_pulang_usulan` TIME NULL DEFAULT NULL,
                `alasan` TEXT NOT NULL,
                `bukti_file` VARCHAR(255) NULL DEFAULT NULL,
                `data_lama_json` TEXT NULL DEFAULT NULL,
                `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                `catatan_admin` VARCHAR(255) NULL DEFAULT NULL,
                `reviewed_by` INT NULL DEFAULT NULL,
                `reviewed_by_name` VARCHAR(120) NULL DEFAULT NULL,
                `reviewed_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_app_status` (`status`, `created_at`),
                INDEX `idx_app_pegawai_tgl` (`pegawai_id`, `tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Pastikan kolom tambahan tersedia pada tabel yang sudah ada (idempoten per kolom)
        $schemaColumns = [
            'absen_pegawai_pengaturan' => [
                'periode_awal'           => 'DATE NULL AFTER `jam_pulang_mulai`',
                'periode_akhir'          => 'DATE NULL AFTER `periode_awal`',
                'sabtu_khusus_aktif'     => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `periode_akhir`',
                'sabtu_jam_masuk_mulai'  => "TIME NULL DEFAULT '06:00:00' AFTER `sabtu_khusus_aktif`",
                'sabtu_jam_masuk_batas'  => "TIME NULL DEFAULT '07:30:00' AFTER `sabtu_jam_masuk_mulai`",
                'sabtu_jam_pulang_mulai' => "TIME NULL DEFAULT '15:00:00' AFTER `sabtu_jam_masuk_batas`",
            ],
            'absen_pegawai_lokasi' => [
                'tanggal_mulai'    => 'DATE NULL DEFAULT NULL AFTER `longitude`',
                'tanggal_selesai'  => 'DATE NULL DEFAULT NULL AFTER `tanggal_mulai`',
                'hari_aktif'       => 'VARCHAR(100) NULL DEFAULT NULL AFTER `tanggal_selesai`',
                'jam_masuk_mulai'  => 'TIME NULL DEFAULT NULL AFTER `hari_aktif`',
                'jam_masuk_batas'  => 'TIME NULL DEFAULT NULL AFTER `jam_masuk_mulai`',
                'jam_pulang_mulai' => 'TIME NULL DEFAULT NULL AFTER `jam_masuk_batas`',
            ],
            'absen_pegawai_lokasi_unit' => [
                'jam_masuk_mulai'  => 'TIME NULL DEFAULT NULL AFTER `is_custom`',
                'jam_masuk_batas'  => 'TIME NULL DEFAULT NULL AFTER `jam_masuk_mulai`',
                'jam_pulang_mulai' => 'TIME NULL DEFAULT NULL AFTER `jam_masuk_batas`',
            ],
            'absen_pegawai_log' => [
                'evaluasi'      => 'TEXT NULL AFTER `keterangan`',
                'tindak_lanjut' => 'TEXT NULL AFTER `evaluasi`',
                'evaluasi_oleh' => 'VARCHAR(100) NULL AFTER `tindak_lanjut`',
                'evaluasi_at'   => 'DATETIME NULL AFTER `evaluasi_oleh`',
            ],
        ];
        foreach ($schemaColumns as $tableName => $columns) {
            foreach ($columns as $colName => $colDef) {
                try {
                    $exists = $pdo->query("SHOW COLUMNS FROM `{$tableName}` LIKE '{$colName}'")->fetchAll();
                    if (empty($exists)) {
                        $pdo->exec("ALTER TABLE `{$tableName}` ADD COLUMN `{$colName}` {$colDef}");
                    }
                } catch (Throwable $e) {}
            }
        }

        try {
            $pdo->exec("ALTER TABLE `absen_pegawai_log` MODIFY COLUMN `radius_saat_absen` INT NOT NULL DEFAULT 10");
        } catch (Throwable $e) {}

        // 4. Tabel Jadwal Jam Kerja Khusus Per Hari (Per Pegawai)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_jam_harian` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pegawai_id` INT NOT NULL,
                `hari_ke` TINYINT NOT NULL COMMENT '1=Senin..7=Minggu',
                `jam_masuk_mulai` TIME NULL DEFAULT NULL,
                `jam_masuk_batas` TIME NOT NULL,
                `jam_pulang_mulai` TIME NULL DEFAULT NULL,
                `updated_by` INT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_pegawai_hari` (`pegawai_id`, `hari_ke`),
                INDEX `idx_jam_harian_pegawai` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 5. Tabel Log Kehadiran / Presensi Harian Pegawai
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_pegawai_log` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pegawai_id` INT NOT NULL,
                `tanggal` DATE NOT NULL,
                `jam_masuk` TIME NULL,
                `jam_pulang` TIME NULL,
                `status` ENUM('Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Dinas Luar') NOT NULL DEFAULT 'Hadir',
                `nama_kantor_absen` VARCHAR(150) NULL,
                `lat_masuk` DECIMAL(10, 7) NULL,
                `lng_masuk` DECIMAL(10, 7) NULL,
                `jarak_masuk_meter` DECIMAL(8, 2) NULL,
                `lat_pulang` DECIMAL(10, 7) NULL,
                `lng_pulang` DECIMAL(10, 7) NULL,
                `jarak_pulang_meter` DECIMAL(8, 2) NULL,
                `radius_saat_absen` INT NOT NULL DEFAULT 10,
                `keterangan` VARCHAR(255) NULL,
                `evaluasi` TEXT NULL,
                `tindak_lanjut` TEXT NULL,
                `evaluasi_oleh` VARCHAR(100) NULL,
                `evaluasi_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_pegawai_tanggal` (`pegawai_id`, `tanggal`),
                INDEX `idx_log_tanggal` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (!is_dir(dirname($stampFile))) {
            @mkdir(dirname($stampFile), 0755, true);
        }
        @file_put_contents($stampFile, (string)time());
    }

    /**
     * Normalisasi string jam ke format HH:MM:SS
     */
    private static function normalizeTimeStr(?string $val, string $fallback): string
    {
        $clean = trim((string)($val ?? ''));
        if ($clean === '') {
            $clean = $fallback;
        }
        return strlen($clean) === 5 ? $clean . ':00' : $clean;
    }

    /**
     * Tentukan jam kerja global efektif untuk tanggal tertentu (mendukung jam khusus Hari Sabtu)
     */
    public static function resolveGlobalJamForDate(array $global, ?string $tanggal = null): array
    {
        $ts = $tanggal ? strtotime($tanggal) : time();
        if ($ts === false) {
            $ts = time();
        }
        $isSaturday = ((int)date('N', $ts) === 6);
        $sabtuAktif = !empty($global['sabtu_khusus_aktif']);

        if ($isSaturday && $sabtuAktif && !empty($global['sabtu_jam_masuk_batas'])) {
            return [
                'jam_masuk_mulai'  => !empty($global['sabtu_jam_masuk_mulai']) ? $global['sabtu_jam_masuk_mulai'] : ($global['jam_masuk_mulai'] ?: '06:00:00'),
                'jam_masuk_batas'  => $global['sabtu_jam_masuk_batas'],
                'jam_pulang_mulai' => !empty($global['sabtu_jam_pulang_mulai']) ? $global['sabtu_jam_pulang_mulai'] : ($global['jam_pulang_mulai'] ?: '15:00:00'),
                'is_sabtu_khusus'  => true,
            ];
        }

        return [
            'jam_masuk_mulai'  => $global['jam_masuk_mulai'] ?: '06:00:00',
            'jam_masuk_batas'  => $global['jam_masuk_batas'] ?: '07:30:00',
            'jam_pulang_mulai' => $global['jam_pulang_mulai'] ?: '15:00:00',
            'is_sabtu_khusus'  => false,
        ];
    }

    /**
     * Ambil Unit Tugas efektif pengguna yang sedang login.
     * Jika Super Admin, mengembalikan null (akses seluruh unit).
     * Jika user unit tertentu (PAUD, SD, SMP, SMA, Yayasan, Staff), mengembalikan unit tersebut.
     */
    public static function getEffectiveUserUnit(): ?string
    {
        if (class_exists('Auth') && Auth::isSuperAdmin()) {
            return null;
        }

        // 1. Cek restriction jenjang RBAC (hanya batasi jika user/role memang dibatasi jenjang)
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $active = Auth::getActiveJenjang();
            if (!empty($active)) {
                return $active;
            }
            $allowed = Auth::getAllowedJenjang();
            if (count($allowed) === 1 && !empty($allowed[0])) {
                return $allowed[0];
            }
        }

        // 2. Cek allowed_jenjang eksplisit pada user jika hanya 1 unit
        if (class_exists('Auth')) {
            $u = Auth::user();
            if (!empty($u['allowed_jenjang'])) {
                $parts = array_values(array_filter(array_map('trim', explode(',', $u['allowed_jenjang']))));
                if (count($parts) === 1) {
                    return $parts[0];
                }
            }
        }

        // User tidak dibatasi jenjang (Admin / Operator / Yayasan bebas pilih semua unit)
        return null;
    }

    /**
     * Bangun kondisi SQL filtering Unit Tugas yang aman dan konsisten.
     * Mengunci filter ke unit user jika bukan Super Admin.
     */
    public static function getUnitFilterSql(string $column, array &$params, ?string $requestedUnit = null): string
    {
        $effective = self::getEffectiveUserUnit();
        $targetUnit = $effective ?: $requestedUnit;

        if (empty($targetUnit) || in_array(strtolower($targetUnit), ['semua', 'all', 'semua unit'], true)) {
            if (!empty($effective)) {
                $targetUnit = $effective;
            } else {
                return '1=1';
            }
        }

        $targetUnit = trim($targetUnit);
        $upper = strtoupper($targetUnit);

        if ($upper === 'PAUD' || $upper === 'TK') {
            $params[] = 'PAUD';
            $params[] = 'TK';
            $params[] = 'PAUD IT';
            $params[] = 'TK IT';
            $params[] = 'PAUD / TK';
            $params[] = 'PAUD/TK';
            return "(UPPER(TRIM({$column})) IN (?, ?, ?, ?, ?, ?) OR {$column} LIKE 'PAUD%' OR {$column} LIKE 'TK%')";
        }

        if ($upper === 'SD') {
            $params[] = 'SD';
            $params[] = 'SD IT';
            $params[] = 'SDIT';
            $params[] = 'SD IT BINA INSAN';
            return "(UPPER(TRIM({$column})) IN (?, ?, ?, ?) OR {$column} LIKE 'SD%')";
        }

        if ($upper === 'SMP') {
            $params[] = 'SMP';
            $params[] = 'SMP IT';
            $params[] = 'SMPIT';
            return "(UPPER(TRIM({$column})) IN (?, ?, ?) OR {$column} LIKE 'SMP%')";
        }

        if ($upper === 'SMA') {
            $params[] = 'SMA';
            $params[] = 'SMA IT';
            $params[] = 'SMAIT';
            return "(UPPER(TRIM({$column})) IN (?, ?, ?) OR {$column} LIKE 'SMA%')";
        }

        if (stripos($upper, 'YAYASAN') !== false || in_array($upper, ['UMUM', 'UMUM / YAYASAN'], true)) {
            $params[] = 'Yayasan';
            $params[] = 'Umum / Yayasan';
            $params[] = 'Umum';
            return "(UPPER(TRIM({$column})) IN (?, ?, ?) OR {$column} LIKE '%Yayasan%')";
        }

        if ($upper === 'STAFF') {
            $params[] = 'Staff';
            $params[] = 'Support System';
            return "(UPPER(TRIM({$column})) IN (?, ?) OR {$column} LIKE '%Staff%')";
        }

        $params[] = $targetUnit;
        $params[] = '%' . $targetUnit . '%';
        return "(UPPER(TRIM({$column})) = UPPER(?) OR {$column} LIKE ?)";
    }

    /**
     * Ambil data lengkap Dashboard Absen Pegawai:
     * 1. Daftar Pegawai Terlambat Hari Ini (Foto, Nama, NIY, Unit, Jam Masuk, Batas, Durasi Menit, Lokasi).
     * 2. KPI Statistik Presensi Hari Ini (Hadir Total, Tepat Waktu, Terlambat, Izin/Sakit/Cuti, Belum Absen, Persentase).
     * 3. Breakdown Persentase Kehadiran per Unit Tugas.
     * Semua otomatis disaring sesuai Unit pengguna yang sedang login.
     */
    public static function getDashboardData(?string $tanggal = null, ?string $unit = null): array
    {
        self::init();
        $targetDate = !empty($tanggal) ? trim($tanggal) : date('Y-m-d');
        $global = self::getPengaturanGlobal();
        $globalJam = self::resolveGlobalJamForDate($global, $targetDate);
        $jamBatasFallback = addslashes($globalJam['jam_masuk_batas'] ?: '07:30:00');

        $effectiveUnit = self::getEffectiveUserUnit();
        $targetUnit = $effectiveUnit ?: $unit;

        $where = ["p.is_active = 1"];
        $params = [$targetDate];

        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $uCond = self::getUnitFilterSql($unitColExpr, $params, $targetUnit);
        if ($uCond !== '1=1') {
            $where[] = "({$uCond})";
        }
        if (class_exists('Auth') && Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('p.id', $params);
        }
        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT 
                p.id, p.niy, p.nama, p.gelar, p.foto,
                COALESCE(NULLIF(TRIM(mj.nama COLLATE utf8mb4_unicode_ci), ''), (p.jabatan COLLATE utf8mb4_unicode_ci)) as jabatan,
                {$unitColExpr} as unit_tugas_efektif,
                apl.id as log_id,
                apl.jam_masuk,
                apl.jam_pulang,
                apl.status as log_status,
                apl.keterangan as log_keterangan,
                apl.nama_kantor_absen,
                apl.jarak_masuk_meter,
                apl.lat_masuk,
                apl.lng_masuk,
                apl.evaluasi,
                apl.tindak_lanjut,
                apl.evaluasi_oleh,
                apl.evaluasi_at,
                COALESCE(l.jam_masuk_batas, u.jam_masuk_batas, '{$jamBatasFallback}') as batas_jam_masuk
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            LEFT JOIN `absen_pegawai_lokasi_unit` u ON u.unit_tugas = {$unitColExpr}
            LEFT JOIN `absen_pegawai_log` apl ON apl.pegawai_id = p.id AND apl.tanggal = ?
            WHERE {$whereSql}
            GROUP BY p.id
            ORDER BY 
                CASE 
                    WHEN apl.status = 'Terlambat' THEN 1 
                    WHEN apl.jam_masuk IS NOT NULL AND apl.jam_masuk > COALESCE(l.jam_masuk_batas, u.jam_masuk_batas, '{$jamBatasFallback}') THEN 2
                    WHEN apl.status = 'Hadir' THEN 3
                    WHEN apl.jam_masuk IS NOT NULL THEN 4
                    ELSE 5 
                END,
                apl.jam_masuk DESC,
                p.nama ASC
        ";

        $rows = self::db()->findAll($sql, $params);

        $totalPegawai = count($rows);
        $hadirTotal = 0;
        $hadirTepatWaktu = 0;
        $terlambat = 0;
        $izin = 0;
        $sakit = 0;
        $cuti = 0;
        $dinasLuar = 0;
        $daftarTerlambat = [];
        $unitStatsMap = [];

        foreach ($rows as $r) {
            $unitName = $r['unit_tugas_efektif'] ?: 'Yayasan';
            if (!isset($unitStatsMap[$unitName])) {
                $unitStatsMap[$unitName] = [
                    'unit_name' => $unitName,
                    'total_pegawai' => 0,
                    'hadir_total' => 0,
                    'hadir_tepat_waktu' => 0,
                    'terlambat' => 0,
                    'izin' => 0,
                    'sakit' => 0,
                    'cuti' => 0,
                    'belum_absen' => 0,
                    'persen_kehadiran' => 0.0
                ];
            }
            $unitStatsMap[$unitName]['total_pegawai']++;

            $jamMasuk = $r['jam_masuk'] ? substr($r['jam_masuk'], 0, 8) : null;
            $jamBatas = $r['batas_jam_masuk'] ? substr($r['batas_jam_masuk'], 0, 8) : '07:30:00';
            $logStatus = trim((string)($r['log_status'] ?? ''));

            $isLate = false;
            if ($logStatus === 'Terlambat') {
                $isLate = true;
            } elseif (!empty($jamMasuk) && strtotime($jamMasuk) > strtotime($jamBatas)) {
                $isLate = true;
            }

            if ($isLate) {
                $terlambat++;
                $hadirTotal++;
                $unitStatsMap[$unitName]['terlambat']++;
                $unitStatsMap[$unitName]['hadir_total']++;

                $menitTerlambat = 0;
                if (preg_match('/(\d+)\s*Menit/i', (string)($r['log_keterangan'] ?? ''), $m)) {
                    $menitTerlambat = (int)$m[1];
                } elseif (!empty($jamMasuk)) {
                    $menitTerlambat = max(1, (int)round((strtotime($jamMasuk) - strtotime($jamBatas)) / 60));
                }

                $gelar = trim((string)($r['gelar'] ?? ''));
                $gelarStr = ($gelar !== '' && stripos($r['nama'], $gelar) === false) ? ', ' . $gelar : '';
                $daftarTerlambat[] = [
                    'id'                => (int)$r['id'],
                    'pegawai_id'        => (int)$r['id'],
                    'nama'              => trim($r['nama'] . $gelarStr),
                    'nama_polos'        => $r['nama'],
                    'gelar'             => $r['gelar'],
                    'niy'               => $r['niy'] ?: '-',
                    'foto'              => $r['foto'],
                    'unit_tugas'        => $unitName,
                    'jabatan'           => $r['jabatan'] ?: 'Pegawai',
                    'jam_masuk'         => $jamMasuk,
                    'jam_masuk_batas'   => $jamBatas,
                    'menit_terlambat'   => $menitTerlambat,
                    'nama_kantor_absen' => $r['nama_kantor_absen'] ?: '-',
                    'jarak_masuk_meter' => (float)($r['jarak_masuk_meter'] ?? 0),
                    'lat_masuk'         => $r['lat_masuk'],
                    'lng_masuk'         => $r['lng_masuk'],
                    'keterangan'        => $r['log_keterangan'] ?: "Terlambat {$menitTerlambat} Menit",
                    'log_id'            => !empty($r['log_id']) ? (int)$r['log_id'] : null,
                    'jam_pulang'        => $r['jam_pulang'] ? substr($r['jam_pulang'], 0, 8) : null,
                    'evaluasi'          => $r['evaluasi'] ?? null,
                    'tindak_lanjut'     => $r['tindak_lanjut'] ?? null,
                    'evaluasi_oleh'     => $r['evaluasi_oleh'] ?? null,
                    'evaluasi_at'       => $r['evaluasi_at'] ?? null,
                ];
            } elseif ($logStatus === 'Hadir' || !empty($jamMasuk)) {
                $hadirTepatWaktu++;
                $hadirTotal++;
                $unitStatsMap[$unitName]['hadir_tepat_waktu']++;
                $unitStatsMap[$unitName]['hadir_total']++;
            } elseif ($logStatus === 'Izin') {
                $izin++;
                $unitStatsMap[$unitName]['izin']++;
            } elseif ($logStatus === 'Sakit') {
                $sakit++;
                $unitStatsMap[$unitName]['sakit']++;
            } elseif ($logStatus === 'Cuti') {
                $cuti++;
                $unitStatsMap[$unitName]['cuti']++;
            } elseif ($logStatus === 'Dinas Luar') {
                $dinasLuar++;
                $hadirTotal++;
                $unitStatsMap[$unitName]['hadir_total']++;
            } else {
                $unitStatsMap[$unitName]['belum_absen']++;
            }
        }

        $belumAbsen = max(0, $totalPegawai - ($hadirTotal + $izin + $sakit + $cuti));
        $persenKehadiran = $totalPegawai > 0 ? round(($hadirTotal / $totalPegawai) * 100, 1) : 0.0;
        $persenTepatWaktu = $totalPegawai > 0 ? round(($hadirTepatWaktu / $totalPegawai) * 100, 1) : 0.0;
        $persenTerlambat = $totalPegawai > 0 ? round(($terlambat / $totalPegawai) * 100, 1) : 0.0;

        foreach ($unitStatsMap as $uKey => &$uStat) {
            $uTot = $uStat['total_pegawai'];
            $uStat['persen_kehadiran'] = $uTot > 0 ? round(($uStat['hadir_total'] / $uTot) * 100, 1) : 0.0;
        }
        unset($uStat);
        ksort($unitStatsMap);

        return [
            'tanggal'          => $targetDate,
            'unit_efektif'     => $effectiveUnit,
            'target_unit'      => $targetUnit,
            'is_restricted'    => !empty($effectiveUnit),
            'global_jam'       => $globalJam,
            'libur_info'       => self::getLiburInfoForDate($targetDate),
            'stats'            => [
                'total_pegawai'      => $totalPegawai,
                'hadir_total'        => $hadirTotal,
                'hadir_tepat_waktu'  => $hadirTepatWaktu,
                'terlambat'          => $terlambat,
                'izin'               => $izin,
                'sakit'              => $sakit,
                'cuti'               => $cuti,
                'dinas_luar'         => $dinasLuar,
                'belum_absen'        => $belumAbsen,
                'persen_kehadiran'   => $persenKehadiran,
                'persen_tepat_waktu' => $persenTepatWaktu,
                'persen_terlambat'   => $persenTerlambat,
            ],
            'daftar_terlambat' => $daftarTerlambat,
            'unit_breakdown'   => array_values($unitStatsMap),
        ];
    }

    /**
     * Ambil Rekapitulasi Presensi Pegawai Periode (Bulanan/Kustom) untuk tabel Data Absen & Cetak PDF.
     * Kolom Rekap:
     * - No, Nama Pegawai, NIY, Unit Tugas, Jabatan
     * - Jumlah Hari Kerja, Jumlah Hadir, Jumlah Hadir Tanpa Terlambat
     * - Terlambat, Izin, Sakit, Cuti, Alpa
     * - Total Kehadiran (%)
     */
    public static function getRekapPeriode(string $startDate, string $endDate, ?string $unit = null, ?string $search = null): array
    {
        self::init();
        $startTs = strtotime($startDate);
        $endTs = strtotime($endDate);
        if ($startTs > $endTs) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
            $startTs = strtotime($startDate);
            $endTs = strtotime($endDate);
        }

        $todayTs = strtotime(date('Y-m-d'));
        $evalEndTs = min($endTs, $todayTs);

        // Hitung Jumlah Hari Kerja Efektif (Senin - Sabtu, abaikan Minggu & tanggal libur terdaftar)
        $evalStartStr = date('Y-m-d', $startTs);
        $evalEndStr = date('Y-m-d', $evalEndTs);
        $liburMap = ($startTs <= $evalEndTs) ? self::getLiburMap($evalStartStr, $evalEndStr) : [];
        $workInfo = ($startTs <= $evalEndTs)
            ? self::hitungHariKerjaRange($evalStartStr, $evalEndStr, $liburMap)
            : ['jumlah_hari_kerja' => 0, 'jumlah_minggu' => 0, 'jumlah_libur_khusus' => 0, 'libur_dates' => [], 'working_dates' => []];
        $jumlahHariKerja = (int)$workInfo['jumlah_hari_kerja'];

        // Hitung Periode 1 (tgl 22 s/d akhir bulan 30/31) dan Periode 2 (tgl 01 s/d 21), hari Ahad tidak dihitung
        $periode1Hari = 0;
        $periode2Hari = 0;
        if ($jumlahHariKerja > 0 && !empty($workInfo['working_dates'])) {
            foreach ($workInfo['working_dates'] as $wd) {
                $dayNum = (int)substr($wd, 8, 2);
                if ($dayNum >= 22) {
                    $periode1Hari++;
                } else {
                    $periode2Hari++;
                }
            }
        }

        $effectiveUnit = self::getEffectiveUserUnit();
        $targetUnit = $effectiveUnit ?: $unit;

        $where = ["p.is_active = 1"];
        $params = [];

        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $uCond = self::getUnitFilterSql($unitColExpr, $params, $targetUnit);
        if ($uCond !== '1=1') {
            $where[] = "({$uCond})";
        }
        if (class_exists('Auth') && Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('p.id', $params);
        }

        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.jabatan LIKE ? OR mj.nama LIKE ? OR p.jenis_pegawai LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereSql = implode(' AND ', $where);

        $sqlPegawai = "
            SELECT 
                p.id, p.niy, p.nama, p.gelar, p.foto,
                COALESCE(NULLIF(TRIM(mj.nama COLLATE utf8mb4_unicode_ci), ''), (p.jabatan COLLATE utf8mb4_unicode_ci)) as jabatan,
                mj.kategori as jabatan_kategori,
                p.jenis_pegawai,
                {$unitColExpr} as unit_tugas_efektif,
                l.jam_masuk_mulai as peg_jam_masuk_mulai,
                l.jam_masuk_batas as peg_jam_masuk_batas,
                l.jam_pulang_mulai as peg_jam_pulang_mulai,
                u.is_custom as unit_is_custom,
                u.jam_masuk_mulai as unit_jam_masuk_mulai,
                u.jam_masuk_batas as unit_jam_masuk_batas,
                u.jam_pulang_mulai as unit_jam_pulang_mulai,
                MAX(ou.nomor_urut) as custom_urutan
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            LEFT JOIN `absen_pegawai_lokasi_unit` u ON u.unit_tugas = {$unitColExpr}
            LEFT JOIN `absen_pegawai_urutan_unit` ou ON ou.pegawai_id = p.id AND ou.unit_tugas = {$unitColExpr}
            WHERE {$whereSql}
            GROUP BY p.id
            ORDER BY 
                CASE 
                    WHEN LOWER(COALESCE(mj.kategori, '')) = 'guru' THEN 0
                    WHEN LOWER(COALESCE(mj.kategori, '')) = 'support_system' THEN 1
                    WHEN LOWER(COALESCE(p.jenis_pegawai, '')) = 'guru'
                      OR LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%guru%'
                      OR LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%wali kelas%'
                    THEN 0 ELSE 1 
                END ASC,
                COALESCE(MAX(ou.nomor_urut), 999999) ASC,
                p.nama ASC
        ";

        $pegawaiList = self::db()->findAll($sqlPegawai, $params);
        $globalSettings = self::getPengaturanGlobal();
        $jamHarianMap = self::getAllJamHarianMap();

        // Ambil seluruh log absensi dalam rentang periode
        $sqlLogs = "
            SELECT 
                apl.pegawai_id,
                apl.tanggal,
                apl.jam_masuk,
                apl.status,
                apl.keterangan
            FROM `absen_pegawai_log` apl
            WHERE apl.tanggal BETWEEN ? AND ?
        ";
        $logs = self::db()->findAll($sqlLogs, [$startDate, $endDate]);

        $logsByPegawai = [];
        foreach ($logs as $l) {
            $logsByPegawai[$l['pegawai_id']][] = $l;
        }

        // Ambil cuti disetujui jika ada (pisahkan Tahunan -> Cuti, Khusus -> Izin Khusus)
        $cutiMap = [];
        try {
            $cutiRows = self::db()->findAll("
                SELECT pegawai_id, kategori_cuti, SUM(jumlah_hari) as total_cuti 
                FROM `cuti_pengajuan` 
                WHERE status = 'Disetujui' AND tanggal_mulai <= ? AND tanggal_selesai >= ?
                GROUP BY pegawai_id, kategori_cuti
            ", [$endDate, $startDate]);
            foreach ($cutiRows as $cr) {
                $pid = (int)$cr['pegawai_id'];
                if (!isset($cutiMap[$pid])) {
                    $cutiMap[$pid] = ['cuti' => 0, 'izin_khusus' => 0];
                }
                if (strcasecmp((string)($cr['kategori_cuti'] ?? ''), 'Khusus') === 0) {
                    $cutiMap[$pid]['izin_khusus'] += (int)$cr['total_cuti'];
                } else {
                    $cutiMap[$pid]['cuti'] += (int)$cr['total_cuti'];
                }
            }
        } catch (Throwable $e) {}

        // Ambil izin guru disetujui jika ada (pisahkan Sakit, Dinas Luar -> Tugas, lainnya -> Izin)
        $izinMap = [];
        try {
            $izinRows = self::db()->findAll("
                SELECT guru_id as pegawai_id, kategori, COUNT(*) as cnt 
                FROM `izin_guru` 
                WHERE status = 'Disetujui' AND tanggal_mulai <= ? AND tanggal_selesai >= ?
                GROUP BY guru_id, kategori
            ", [$endDate, $startDate]);
            foreach ($izinRows as $ir) {
                $pid = (int)$ir['pegawai_id'];
                $kat = strtolower(trim((string)$ir['kategori']));
                if (!isset($izinMap[$pid])) {
                    $izinMap[$pid] = ['izin' => 0, 'sakit' => 0, 'tugas' => 0];
                }
                if ($kat === 'sakit') {
                    $izinMap[$pid]['sakit'] += (int)$ir['cnt'];
                } elseif ($kat === 'dinas luar') {
                    $izinMap[$pid]['tugas'] += (int)$ir['cnt'];
                } else {
                    $izinMap[$pid]['izin'] += (int)$ir['cnt'];
                }
            }
        } catch (Throwable $e) {}

        $rows = [];
        $guruRows = [];
        $supportRows = [];
        $noGuru = 1;
        $noSupport = 1;

        $totalHadirSemua = 0;
        $totalTepatWaktuSemua = 0;
        $totalTerlambatSemua = 0;
        $totalTerlambatFingerSemua = 0;
        $totalTerlambatPiketSemua = 0;
        $totalIzinSemua = 0;
        $totalIzinKhususSemua = 0;
        $totalSakitSemua = 0;
        $totalCutiSemua = 0;
        $totalTugasSemua = 0;
        $totalAlpaSemua = 0;
        $sumPersen = 0;
        $sumDisiplin = 0;
        $countDisiplinPegawai = 0;

        foreach ($pegawaiList as $p) {
            $pid = (int)$p['id'];
            $pegLogs = $logsByPegawai[$pid] ?? [];
            $dailyMap = $jamHarianMap[$pid] ?? [];

            $jenisPegawai = trim((string)($p['jenis_pegawai'] ?? ''));
            $jabatanStr = trim((string)($p['jabatan'] ?? ''));
            $jabatanKat = strtolower(trim((string)($p['jabatan_kategori'] ?? '')));
            if ($jabatanKat === 'guru') {
                $isGuru = true;
            } elseif ($jabatanKat === 'support_system') {
                $isGuru = false;
            } else {
                $isGuru = (strcasecmp($jenisPegawai, 'Guru') === 0)
                    || (stripos($jabatanStr, 'guru') !== false)
                    || (stripos($jabatanStr, 'wali kelas') !== false);
            }
            $kategoriGroup = $isGuru ? 'guru' : 'support_system';

            $hadirCount = 0;
            $terlambatFingerCount = 0;
            $terlambatPiketCount = 0;
            $totalTerlambatCount = 0;
            $izinCount = 0;
            $izinKhususCount = 0;
            $sakitCount = 0;
            $cutiCount = 0;
            $tugasCount = 0;
            $alpaExplicitCount = 0;
            $kehadiranLainCount = 0;

            foreach ($pegLogs as $pl) {
                $st = trim((string)($pl['status'] ?? ''));
                $tglLog = (string)($pl['tanggal'] ?? '');
                $jamMasuk = trim((string)($pl['jam_masuk'] ?? ''));

                if ($st === 'Terlambat' || $st === 'Hadir' || $jamMasuk !== '') {
                    $hadirCount++;

                    // Resolve batas jam masuk efektif untuk tanggal log ini
                    $resolvedJam = self::resolvePegawaiJamForDate($p, $dailyMap, $globalSettings, $tglLog);
                    $batasEfektif = self::normalizeTimeStr($resolvedJam['jam_masuk_batas'] ?? null, '07:30:00');
                    $isPiketSchedule = ($isGuru && substr($batasEfektif, 0, 5) <= '06:30');

                    $isLatePiket = false;
                    $isLateFinger = false;

                    if ($isPiketSchedule) {
                        // Aturan Piket Guru (jadwal 06:30): hadir > 06:30:00 (misal 06:31) => Terlambat Piket & otomatis Terlambat Finger
                        if (($jamMasuk !== '' && substr($jamMasuk, 0, 8) > '06:30:00') || $st === 'Terlambat') {
                            $isLatePiket = true;
                            $isLateFinger = true;
                        }
                    } else {
                        if ($st === 'Terlambat' || ($jamMasuk !== '' && substr($jamMasuk, 0, 8) > $batasEfektif)) {
                            $isLateFinger = true;
                        }
                    }

                    if ($isLatePiket) {
                        $terlambatPiketCount++;
                    }
                    if ($isLateFinger) {
                        $terlambatFingerCount++;
                    }
                    if ($isLatePiket || $isLateFinger) {
                        $totalTerlambatCount++;
                    }
                } elseif ($st === 'Izin') {
                    $izinCount++;
                } elseif ($st === 'Sakit') {
                    $sakitCount++;
                } elseif ($st === 'Cuti') {
                    $cutiCount++;
                } elseif ($st === 'Dinas Luar') {
                    $tugasCount++;
                } elseif (in_array($st, ['Alpha', 'Alpa'], true)) {
                    $alpaExplicitCount++;
                }
            }

            // Gabungkan dengan data izin/cuti disetujui jika di log belum tercatat
            if ($cutiCount === 0 && !empty($cutiMap[$pid]['cuti'])) {
                $cutiCount = $cutiMap[$pid]['cuti'];
            }
            if ($izinKhususCount === 0 && !empty($cutiMap[$pid]['izin_khusus'])) {
                $izinKhususCount = $cutiMap[$pid]['izin_khusus'];
            }
            if ($izinCount === 0 && !empty($izinMap[$pid]['izin'])) {
                $izinCount = $izinMap[$pid]['izin'];
            }
            if ($sakitCount === 0 && !empty($izinMap[$pid]['sakit'])) {
                $sakitCount = $izinMap[$pid]['sakit'];
            }
            if ($tugasCount === 0 && !empty($izinMap[$pid]['tugas'])) {
                $tugasCount = $izinMap[$pid]['tugas'];
            }

            $hadirTepatWaktuCount = max(0, $hadirCount - $totalTerlambatCount);

            // Alpa dihitung dari sisa hari kerja efektif yang tidak ada keterangan kehadiran
            if ($jumlahHariKerja > 0) {
                $calcAlpa = max(0, $jumlahHariKerja - ($hadirCount + $izinCount + $izinKhususCount + $sakitCount + $cutiCount + $tugasCount));
                $alpa = max($calcAlpa, $alpaExplicitCount);

                $persen = round(($hadirCount / $jumlahHariKerja) * 100, 0);
                $persen = min(100.0, max(0.0, $persen));
            } else {
                $alpa = $alpaExplicitCount;
                $persen = 0.0;
            }

            $persenDisiplin = $hadirCount > 0 ? round(($hadirTepatWaktuCount / $hadirCount) * 100, 0) : 0.0;
            $persenDisiplin = min(100.0, max(0.0, $persenDisiplin));
            if ($hadirCount > 0) {
                $sumDisiplin += $persenDisiplin;
                $countDisiplinPegawai++;
            }

            $totalHadirSemua += $hadirCount;
            $totalTepatWaktuSemua += $hadirTepatWaktuCount;
            $totalTerlambatSemua += $totalTerlambatCount;
            $totalTerlambatFingerSemua += $terlambatFingerCount;
            $totalTerlambatPiketSemua += $terlambatPiketCount;
            $totalIzinSemua += $izinCount;
            $totalIzinKhususSemua += $izinKhususCount;
            $totalSakitSemua += $sakitCount;
            $totalCutiSemua += $cutiCount;
            $totalTugasSemua += $tugasCount;
            $totalAlpaSemua += $alpa;
            $sumPersen += $persen;

            $gelar = trim((string)($p['gelar'] ?? ''));
            $gelarStr = ($gelar !== '' && stripos($p['nama'], $gelar) === false) ? ', ' . $gelar : '';
            $item = [
                'no'                      => $isGuru ? $noGuru++ : $noSupport++,
                'custom_urutan'           => !empty($p['custom_urutan']) ? (int)$p['custom_urutan'] : null,
                'pegawai_id'              => $pid,
                'nama'                    => trim($p['nama'] . $gelarStr),
                'nama_polos'              => $p['nama'],
                'gelar'                   => $p['gelar'],
                'niy'                     => $p['niy'] ?: '-',
                'foto'                    => $p['foto'],
                'unit_tugas'              => $p['unit_tugas_efektif'] ?: 'Yayasan',
                'jabatan'                 => $p['jabatan'] ?: ($isGuru ? 'Guru' : 'Support System'),
                'jenis_pegawai'           => $jenisPegawai ?: ($isGuru ? 'Guru' : 'Support System'),
                'kategori_group'          => $kategoriGroup,
                'kehadiran_lain'          => $kehadiranLainCount,
                'periode_1'               => $periode1Hari,
                'periode_2'               => $periode2Hari,
                'jumlah_hari_kerja'       => $jumlahHariKerja,
                'jumlah_hadir'            => $hadirCount,
                'terlambat'               => $totalTerlambatCount,
                'terlambat_finger'        => $terlambatFingerCount,
                'terlambat_piket'         => $terlambatPiketCount,
                'hadir_tanpa_terlambat'   => $hadirTepatWaktuCount,
                'izin'                    => $izinCount,
                'izin_khusus'             => $izinKhususCount,
                'sakit'                   => $sakitCount,
                'alpa'                    => $alpa,
                'cuti'                    => $cutiCount,
                'tugas'                   => $tugasCount,
                'total_kehadiran'         => $persen,
                'presentasi_kedisiplinan' => $persenDisiplin,
            ];

            $rows[] = $item;
            if ($isGuru) {
                $guruRows[] = $item;
            } else {
                $supportRows[] = $item;
            }
        }

        $totalPeg = count($rows);
        $rataRata = $totalPeg > 0 ? round($sumPersen / $totalPeg, 1) : 0.0;
        $rataRataDisiplin = $countDisiplinPegawai > 0 ? round($sumDisiplin / $countDisiplinPegawai, 1) : 0.0;

        $kepalaSekolahList = self::getKepalaSekolahByUnit($targetUnit, $rows);

        return [
            'start_date'          => $startDate,
            'end_date'            => $endDate,
            'jumlah_hari_kerja'   => $jumlahHariKerja,
            'periode_1_hari'      => $periode1Hari,
            'periode_2_hari'      => $periode2Hari,
            'jumlah_minggu'       => (int)($workInfo['jumlah_minggu'] ?? 0),
            'jumlah_libur_khusus' => (int)($workInfo['jumlah_libur_khusus'] ?? 0),
            'libur_list'          => $workInfo['libur_dates'] ?? [],
            'unit_efektif'        => $effectiveUnit,
            'target_unit'         => $targetUnit,
            'is_restricted'       => !empty($effectiveUnit),
            'kepala_sekolah_list' => $kepalaSekolahList,
            'summary'             => [
                'total_pegawai'               => $totalPeg,
                'total_guru'                  => count($guruRows),
                'total_support'               => count($supportRows),
                'rata_rata_kehadiran'         => $rataRata,
                'rata_rata_kedisiplinan'      => $rataRataDisiplin,
                'total_hadir_semua'           => $totalHadirSemua,
                'total_tepat_waktu_semua'     => $totalTepatWaktuSemua,
                'total_terlambat_semua'       => $totalTerlambatSemua,
                'total_terlambat_finger_semua'=> $totalTerlambatFingerSemua,
                'total_terlambat_piket_semua' => $totalTerlambatPiketSemua,
                'total_izin_semua'            => $totalIzinSemua,
                'total_izin_khusus_semua'     => $totalIzinKhususSemua,
                'total_sakit_semua'           => $totalSakitSemua,
                'total_cuti_semua'            => $totalCutiSemua,
                'total_tugas_semua'           => $totalTugasSemua,
                'total_alpa_semua'            => $totalAlpaSemua,
            ],
            'groups'              => [
                'guru'           => $guruRows,
                'support_system' => $supportRows,
            ],
            'rows'                => $rows
        ];
    }

    /**
     * Ambil daftar Kepala Sekolah per unit untuk blok tanda tangan rekap absen
     */
    public static function getKepalaSekolahByUnit(?string $targetUnit = null, array $rows = []): array
    {
        self::init();
        $kepsekRows = self::db()->findAll("
            SELECT 
                p.id, p.niy, p.nama, p.gelar,
                COALESCE(NULLIF(TRIM(mj.nama COLLATE utf8mb4_unicode_ci), ''), (p.jabatan COLLATE utf8mb4_unicode_ci)) as jabatan,
                (mu.nama COLLATE utf8mb4_unicode_ci) as unit_tugas_efektif
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            WHERE p.is_active = 1
              AND (
                  LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%kepala sekolah%'
                  OR LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%kepsek%'
                  OR LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%kepala unit%'
              )
            GROUP BY p.id
            ORDER BY unit_tugas_efektif ASC, p.nama ASC
        ");

        $byUnit = [];
        foreach ($kepsekRows as $kr) {
            $u = trim((string)($kr['unit_tugas_efektif'] ?? ''));
            if ($u === '') continue;
            $gelar = trim((string)($kr['gelar'] ?? ''));
            $gelarStr = ($gelar !== '' && stripos($kr['nama'], $gelar) === false) ? ', ' . $gelar : '';
            $byUnit[strtoupper($u)] = [
                'unit'    => $u,
                'jabatan' => 'Kepala Sekolah ' . $u,
                'nama'    => trim($kr['nama'] . $gelarStr),
                'niy'     => $kr['niy'] ?: '-',
            ];
        }

        if (!empty($targetUnit)) {
            $key = strtoupper(trim($targetUnit));
            if (isset($byUnit[$key])) {
                return [$byUnit[$key]];
            }
            return [[
                'unit'    => $targetUnit,
                'jabatan' => 'Kepala Sekolah ' . $targetUnit,
                'nama'    => '( ........................................ )',
                'niy'     => '................................',
            ]];
        }

        // Ambil unit sekolah aktif dari master_unit_tugas atau rows (utamakan PAUD/TK, SD, SMP, SMA)
        $units = [];
        try {
            $masterUnits = self::db()->findAll("SELECT nama FROM `master_unit_tugas` ORDER BY id ASC");
            foreach ($masterUnits as $mu) {
                $uName = trim((string)($mu['nama'] ?? ''));
                if ($uName !== '' && !in_array(strtolower($uName), ['yayasan', 'staff'], true)) {
                    $units[strtoupper($uName)] = $uName;
                }
            }
        } catch (Throwable $e) {}

        foreach ($rows as $r) {
            $uName = trim((string)($r['unit_tugas'] ?? ''));
            if ($uName !== '' && !in_array(strtolower($uName), ['yayasan', 'staff'], true)) {
                $units[strtoupper($uName)] = $uName;
            }
        }

        if (empty($units)) {
            $units = ['PAUD' => 'PAUD', 'SD' => 'SD', 'SMP' => 'SMP', 'SMA' => 'SMA'];
        }

        $result = [];
        foreach ($units as $key => $uName) {
            if (isset($byUnit[$key])) {
                $result[] = $byUnit[$key];
            } else {
                $result[] = [
                    'unit'    => $uName,
                    'jabatan' => 'Kepala Sekolah ' . $uName,
                    'nama'    => '( ........................................ )',
                    'niy'     => '................................',
                ];
            }
        }

        return $result;
    }

    /**
     * Ambil data Matriks Kehadiran Pegawai per Tanggal dalam rentang periode
     */
    public static function getRekapMatrix(string $startDate, string $endDate, ?string $unit = null, ?string $search = null): array
    {
        self::init();
        $startTs = strtotime($startDate);
        $endTs = strtotime($endDate);
        if ($startTs > $endTs) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
            $startTs = strtotime($startDate);
            $endTs = strtotime($endDate);
        }

        if ((($endTs - $startTs) / 86400) > 45) {
            $startTs = strtotime('-44 days', $endTs);
            $startDate = date('Y-m-d', $startTs);
        }

        $todayStr = date('Y-m-d');
        $liburMap = self::getLiburMap($startDate, $endDate);
        $dayShortMap = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Ahd'];
        $monthShortMap = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];

        $dates = [];
        $curTs = $startTs;
        while ($curTs <= $endTs) {
            $ymd = date('Y-m-d', $curTs);
            $n = (int)date('N', $curTs);
            $mNum = (int)date('n', $curTs);
            $dates[] = [
                'ymd'         => $ymd,
                'day_num'     => date('j', $curTs),
                'month_num'   => $mNum,
                'month_short' => $monthShortMap[$mNum] ?? '',
                'day_short'   => $dayShortMap[$n] ?? '',
                'is_sunday'   => ($n === 7),
                'is_today'    => ($ymd === $todayStr),
                'is_libur'    => isset($liburMap[$ymd]),
                'libur_nama'  => $liburMap[$ymd]['nama_libur'] ?? '',
                'is_future'   => ($ymd > $todayStr),
            ];
            $curTs = strtotime('+1 day', $curTs);
        }

        $effectiveUnit = self::getEffectiveUserUnit();
        $targetUnit = $effectiveUnit ?: $unit;
        $where = ["p.is_active = 1"];
        $params = [];

        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $uCond = self::getUnitFilterSql($unitColExpr, $params, $targetUnit);
        if ($uCond !== '1=1') {
            $where[] = "({$uCond})";
        }
        if (class_exists('Auth') && Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('p.id', $params);
        }
        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.jabatan LIKE ? OR mj.nama LIKE ?)";
            array_push($params, $term, $term, $term, $term);
        }
        $whereSql = implode(' AND ', $where);

        $pegawaiList = self::db()->findAll("
            SELECT 
                p.id, p.niy, p.nama, p.gelar,
                COALESCE(NULLIF(TRIM(mj.nama COLLATE utf8mb4_unicode_ci), ''), (p.jabatan COLLATE utf8mb4_unicode_ci)) as jabatan,
                mj.kategori as jabatan_kategori,
                p.jenis_pegawai,
                {$unitColExpr} as unit_tugas_efektif,
                l.jam_masuk_mulai as peg_jam_masuk_mulai,
                l.jam_masuk_batas as peg_jam_masuk_batas,
                l.jam_pulang_mulai as peg_jam_pulang_mulai,
                u.is_custom as unit_is_custom,
                u.jam_masuk_mulai as unit_jam_masuk_mulai,
                u.jam_masuk_batas as unit_jam_masuk_batas,
                u.jam_pulang_mulai as unit_jam_pulang_mulai,
                MAX(ou.nomor_urut) as custom_urutan
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            LEFT JOIN `absen_pegawai_lokasi_unit` u ON u.unit_tugas = {$unitColExpr}
            LEFT JOIN `absen_pegawai_urutan_unit` ou ON ou.pegawai_id = p.id AND ou.unit_tugas = {$unitColExpr}
            WHERE {$whereSql}
            GROUP BY p.id
            ORDER BY 
                CASE 
                    WHEN LOWER(COALESCE(mj.kategori, '')) = 'guru' THEN 0
                    WHEN LOWER(COALESCE(mj.kategori, '')) = 'support_system' THEN 1
                    WHEN LOWER(COALESCE(p.jenis_pegawai, '')) = 'guru'
                      OR LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%guru%'
                      OR LOWER(COALESCE((mj.nama COLLATE utf8mb4_unicode_ci), (p.jabatan COLLATE utf8mb4_unicode_ci), '')) LIKE '%wali kelas%'
                    THEN 0 ELSE 1 
                END ASC,
                COALESCE(MAX(ou.nomor_urut), 999999) ASC,
                p.nama ASC
        ", $params);

        $logs = self::db()->findAll("
            SELECT id, pegawai_id, tanggal, jam_masuk, jam_pulang, status, keterangan, nama_kantor_absen
            FROM `absen_pegawai_log`
            WHERE tanggal BETWEEN ? AND ?
        ", [$startDate, $endDate]);

        $logMap = [];
        foreach ($logs as $l) {
            $logMap[(int)$l['pegawai_id']][(string)$l['tanggal']] = $l;
        }

        $globalSettings = self::getPengaturanGlobal();
        $jamHarianMap = self::getAllJamHarianMap();

        $guruRows = [];
        $supportRows = [];

        foreach ($pegawaiList as $p) {
            $pid = (int)$p['id'];
            $dailyMap = $jamHarianMap[$pid] ?? [];
            $jenisPegawai = trim((string)($p['jenis_pegawai'] ?? ''));
            $jabatanStr = trim((string)($p['jabatan'] ?? ''));
            $jabatanKat = strtolower(trim((string)($p['jabatan_kategori'] ?? '')));
            if ($jabatanKat === 'guru') {
                $isGuru = true;
            } elseif ($jabatanKat === 'support_system') {
                $isGuru = false;
            } else {
                $isGuru = (strcasecmp($jenisPegawai, 'Guru') === 0)
                    || (stripos($jabatanStr, 'guru') !== false)
                    || (stripos($jabatanStr, 'wali kelas') !== false);
            }

            $gelar = trim((string)($p['gelar'] ?? ''));
            $gelarStr = ($gelar !== '' && stripos($p['nama'], $gelar) === false) ? ', ' . $gelar : '';

            $cells = [];
            $hadirCount = 0;
            $lateCount = 0;
            $alpaCount = 0;

            foreach ($dates as $d) {
                $ymd = $d['ymd'];
                $pl = $logMap[$pid][$ymd] ?? null;
                $resolvedJam = self::resolvePegawaiJamForDate($p, $dailyMap, $globalSettings, $ymd);
                $batasEfektif = self::normalizeTimeStr($resolvedJam['jam_masuk_batas'] ?? null, '07:30:00');

                if ($pl) {
                    $st = trim((string)($pl['status'] ?? ''));
                    $jamIn = trim((string)($pl['jam_masuk'] ?? ''));
                    if ($st === 'Terlambat' || $st === 'Hadir' || $jamIn !== '') {
                        $hadirCount++;
                        $isPiketSchedule = ($isGuru && substr($batasEfektif, 0, 5) <= '06:30');
                        $isLatePiket = $isPiketSchedule && (($jamIn !== '' && substr($jamIn, 0, 8) > '06:30:00') || $st === 'Terlambat');
                        $isLateFinger = $isLatePiket || $st === 'Terlambat' || ($jamIn !== '' && substr($jamIn, 0, 8) > $batasEfektif);

                        if ($isLatePiket) {
                            $code = 'TP';
                            $lateCount++;
                        } elseif ($isLateFinger) {
                            $code = 'T';
                            $lateCount++;
                        } else {
                            $code = 'H';
                        }
                    } elseif ($st === 'Izin') {
                        $code = 'I';
                    } elseif ($st === 'Sakit') {
                        $code = 'S';
                    } elseif ($st === 'Cuti') {
                        $code = 'C';
                    } elseif ($st === 'Dinas Luar') {
                        $code = 'D';
                    } else {
                        $code = 'A';
                        $alpaCount++;
                    }

                    $cells[$ymd] = [
                        'code'        => $code,
                        'status'      => $st,
                        'jam_masuk'   => $pl['jam_masuk'] ? substr((string)$pl['jam_masuk'], 0, 5) : '',
                        'jam_pulang'  => $pl['jam_pulang'] ? substr((string)$pl['jam_pulang'], 0, 5) : '',
                        'keterangan'  => $pl['keterangan'] ?? '',
                        'nama_kantor' => $pl['nama_kantor_absen'] ?? '',
                        'batas_jam'   => substr($batasEfektif, 0, 5),
                        'has_log'     => true,
                    ];
                } elseif ($d['is_sunday'] || $d['is_libur'] || $d['is_future']) {
                    $cells[$ymd] = [
                        'code'      => '',
                        'status'    => '',
                        'batas_jam' => substr($batasEfektif, 0, 5),
                        'has_log'   => false,
                    ];
                } else {
                    $alpaCount++;
                    $cells[$ymd] = [
                        'code'      => 'A',
                        'status'    => 'Alpha',
                        'batas_jam' => substr($batasEfektif, 0, 5),
                        'has_log'   => false,
                    ];
                }
            }

            $item = [
                'pegawai_id'    => $pid,
                'custom_urutan' => !empty($p['custom_urutan']) ? (int)$p['custom_urutan'] : null,
                'nama'          => trim($p['nama'] . $gelarStr),
                'niy'        => $p['niy'] ?: '-',
                'unit_tugas' => $p['unit_tugas_efektif'] ?: 'Yayasan',
                'jabatan'    => $p['jabatan'] ?: ($isGuru ? 'Guru' : 'Support System'),
                'hadir'      => $hadirCount,
                'terlambat'  => $lateCount,
                'alpa'       => $alpaCount,
                'cells'      => $cells,
            ];

            if ($isGuru) {
                $guruRows[] = $item;
            } else {
                $supportRows[] = $item;
            }
        }

        return [
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'dates'      => $dates,
            'groups'     => [
                'guru'           => $guruRows,
                'support_system' => $supportRows,
            ],
        ];
    }

    /**
     * Ambil pengaturan global (Lokasi Semula/Default & Radius Global)
     */
    public static function getPengaturanGlobal(): array
    {
        self::init();
        $row = self::db()->find("SELECT * FROM `absen_pegawai_pengaturan` WHERE `id` = 1");
        if (!$row) {
            return [
                'id' => 1,
                'nama_kantor_default' => 'Kampus Utama SIT Bina Insan Palu',
                'latitude_default' => -0.8917000,
                'longitude_default' => 119.8707000,
                'radius_meter' => 10,
                'jam_masuk_mulai' => '06:00:00',
                'jam_masuk_batas' => '07:30:00',
                'jam_pulang_mulai' => '15:00:00',
                'periode_awal' => date('Y-m-01'),
                'periode_akhir' => date('Y-m-t'),
                'sabtu_khusus_aktif' => 0,
                'sabtu_jam_masuk_mulai' => '06:00:00',
                'sabtu_jam_masuk_batas' => '07:30:00',
                'sabtu_jam_pulang_mulai' => '15:00:00',
            ];
        }
        if (empty($row['periode_awal'])) {
            $row['periode_awal'] = date('Y-m-01');
        }
        if (empty($row['periode_akhir'])) {
            $row['periode_akhir'] = date('Y-m-t');
        }
        $row['sabtu_khusus_aktif'] = (int)($row['sabtu_khusus_aktif'] ?? 0);
        $row['sabtu_jam_masuk_mulai'] = !empty($row['sabtu_jam_masuk_mulai']) ? $row['sabtu_jam_masuk_mulai'] : ($row['jam_masuk_mulai'] ?? '06:00:00');
        $row['sabtu_jam_masuk_batas'] = !empty($row['sabtu_jam_masuk_batas']) ? $row['sabtu_jam_masuk_batas'] : '07:30:00';
        $row['sabtu_jam_pulang_mulai'] = !empty($row['sabtu_jam_pulang_mulai']) ? $row['sabtu_jam_pulang_mulai'] : ($row['jam_pulang_mulai'] ?? '15:00:00');
        return $row;
    }

    /**
     * Simpan pengaturan global (Radius Global untuk semua + Lokasi Semula/Default + Periode Rekap Absen)
     */
    public static function savePengaturanGlobal(array $data, ?int $userId = null): void
    {
        self::init();
        $namaKantor = trim($data['nama_kantor_default'] ?? 'Kampus Utama SIT Bina Insan Palu');
        if ($namaKantor === '') {
            $namaKantor = 'Kampus Utama SIT Bina Insan Palu';
        }
        $lat = (float)($data['latitude_default'] ?? -0.8917000);
        $lng = (float)($data['longitude_default'] ?? 119.8707000);
        $radius = max(1, (int)($data['radius_meter'] ?? 10));
        $jamMasukMulai = self::normalizeTimeStr($data['jam_masuk_mulai'] ?? null, '06:00:00');
        $jamMasukBatas = self::normalizeTimeStr($data['jam_masuk_batas'] ?? null, '07:30:00');
        $jamPulangMulai = self::normalizeTimeStr($data['jam_pulang_mulai'] ?? null, '15:00:00');
        $periodeAwal = !empty($data['periode_awal']) ? trim($data['periode_awal']) : date('Y-m-01');
        $periodeAkhir = !empty($data['periode_akhir']) ? trim($data['periode_akhir']) : date('Y-m-t');

        $sabtuAktif = !empty($data['sabtu_khusus_aktif']) ? 1 : 0;
        $sabtuMulai = self::normalizeTimeStr($data['sabtu_jam_masuk_mulai'] ?? null, $jamMasukMulai);
        $sabtuBatas = self::normalizeTimeStr($data['sabtu_jam_masuk_batas'] ?? null, '07:30:00');
        $sabtuPulang = self::normalizeTimeStr($data['sabtu_jam_pulang_mulai'] ?? null, $jamPulangMulai);

        self::db()->query("
            UPDATE `absen_pegawai_pengaturan`
            SET `nama_kantor_default` = ?,
                `latitude_default` = ?,
                `longitude_default` = ?,
                `radius_meter` = ?,
                `jam_masuk_mulai` = ?,
                `jam_masuk_batas` = ?,
                `jam_pulang_mulai` = ?,
                `periode_awal` = ?,
                `periode_akhir` = ?,
                `sabtu_khusus_aktif` = ?,
                `sabtu_jam_masuk_mulai` = ?,
                `sabtu_jam_masuk_batas` = ?,
                `sabtu_jam_pulang_mulai` = ?,
                `updated_by` = ?
            WHERE `id` = 1
        ", [$namaKantor, $lat, $lng, $radius, $jamMasukMulai, $jamMasukBatas, $jamPulangMulai, $periodeAwal, $periodeAkhir, $sabtuAktif, $sabtuMulai, $sabtuBatas, $sabtuPulang, $userId]);

        // Perbarui juga baris di absen_pegawai_lokasi yang mode_lokasi = 'default' agar selaras dengan lokasi semula terbaru
        self::db()->query("
            UPDATE `absen_pegawai_lokasi`
            SET `nama_kantor` = ?, `latitude` = ?, `longitude` = ?
            WHERE `mode_lokasi` = 'default'
        ", [$namaKantor, $lat, $lng]);

        // Jika opsi "Terapkan Jam Global ke SEMUA pegawai" dicentang, seragamkan seluruh pegawai & unit
        if (!empty($data['apply_jam_to_all'])) {
            $allIds = self::getActivePegawaiIdsByScope('all');
            if (!empty($allIds)) {
                $ph = implode(',', array_fill(0, count($allIds), '?'));
                self::db()->query(
                    "UPDATE `absen_pegawai_lokasi` SET `jam_masuk_mulai` = NULL, `jam_masuk_batas` = NULL, `jam_pulang_mulai` = NULL, `updated_by` = ? WHERE `pegawai_id` IN ({$ph})",
                    array_merge([$userId], $allIds)
                );
                self::db()->query("DELETE FROM `absen_pegawai_jam_harian` WHERE `pegawai_id` IN ({$ph})", $allIds);
            }
            $effectiveUnit = self::getEffectiveUserUnit();
            if (empty($effectiveUnit)) {
                self::db()->query("UPDATE `absen_pegawai_lokasi_unit` SET `jam_masuk_mulai` = NULL, `jam_masuk_batas` = NULL, `jam_pulang_mulai` = NULL, `updated_by` = ?", [$userId]);
            } else {
                $uParams = [$userId];
                $uCond = self::getUnitFilterSql('unit_tugas', $uParams, $effectiveUnit);
                self::db()->query("UPDATE `absen_pegawai_lokasi_unit` SET `jam_masuk_mulai` = NULL, `jam_masuk_batas` = NULL, `jam_pulang_mulai` = NULL, `updated_by` = ? WHERE ({$uCond})", $uParams);
            }
        }
    }

    /**
     * Ambil seluruh ID pegawai aktif berdasarkan sasaran ('all' = semua pegawai, 'unit' = berdasarkan unit penugasan aktif)
     * Menghormati pembatasan RBAC unit/jenjang jika berlaku.
     */
    public static function getActivePegawaiIdsByScope(string $scope = 'all', ?string $unitTugas = null): array
    {
        self::init();
        $params = [];
        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $reqUnit = ($scope === 'unit') ? trim((string)$unitTugas) : null;
        if ($scope === 'unit' && ($reqUnit === null || $reqUnit === '')) {
            return [];
        }
        $uCond = self::getUnitFilterSql($unitColExpr, $params, $reqUnit);

        $rows = self::db()->findAll("
            SELECT DISTINCT p.id
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            WHERE p.is_active = 1 AND ({$uCond})
            ORDER BY p.id ASC
        ", $params);

        return array_values(array_unique(array_map(static fn($r) => (int)$r['id'], $rows)));
    }

    /**
     * Ambil rekapitulasi presensi individu pegawai dalam rentang tanggal tertentu
     * Menyajikan ringkasan KPI, daftar hari terlambat, dan daftar hari tidak absen (alpa)
     */
    public static function getRekapAbsenPegawai(int $pegawaiId, ?string $startDate = null, ?string $endDate = null): array
    {
        self::init();
        $global = self::getPengaturanGlobal();

        $startDate = !empty($startDate) ? trim($startDate) : ($global['periode_awal'] ?: date('Y-m-01'));
        $endDate   = !empty($endDate) ? trim($endDate) : ($global['periode_akhir'] ?: date('Y-m-d'));
        if (strtotime($startDate) > strtotime($endDate)) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
        }

        $today = date('Y-m-d');
        // Hanya evaluasi hari kerja sampai hari ini (jangan tandai hari depan sebagai alpa)
        $evalEnd = (strtotime($endDate) > strtotime($today)) ? $today : $endDate;

        // Ambil semua log absensi guru dalam rentang tanggal
        $logs = self::db()->findAll(
            "SELECT * FROM `absen_pegawai_log` 
             WHERE `pegawai_id` = ? AND `tanggal` BETWEEN ? AND ? 
             ORDER BY `tanggal` ASC",
            [$pegawaiId, $startDate, $endDate]
        );

        $logsByDate = [];
        foreach ($logs as $l) {
            $logsByDate[$l['tanggal']] = $l;
        }

        $liburMap = (strtotime($evalEnd) >= strtotime($startDate))
            ? self::getLiburMap($startDate, $evalEnd)
            : [];

        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];

        $totalHariKerja = 0;
        $totalLiburKhusus = 0;
        $totalHadir = 0;
        $totalTepatWaktu = 0;
        $totalTerlambat = 0;
        $totalMenitTerlambat = 0;
        $totalTidakAbsen = 0;

        $listTerlambat = [];
        $listTidakAbsen = [];
        $allDaysHistory = [];

        // Loop dari startDate s/d evalEnd untuk hari-hari yang sudah/sedang berjalan
        $currentTs = strtotime($startDate);
        $endTs = strtotime($evalEnd);

        while ($currentTs <= $endTs) {
            $curDate = date('Y-m-d', $currentTs);
            $dayOfWeek = (int)date('N', $currentTs);
            $namaHari = $dayMap[$dayOfWeek] ?? 'Senin';
            $isSunday = ($dayOfWeek === 7);
            $liburRow = $liburMap[$curDate] ?? null;
            $isCustomLibur = ($liburRow !== null);

            $log = $logsByDate[$curDate] ?? null;

            if ($isSunday || $isCustomLibur) {
                if ($isCustomLibur && !$isSunday) {
                    $totalLiburKhusus++;
                }
                // Hari Minggu dan hari libur terdaftar tidak dihitung hari kerja/alpa
                if ($log) {
                    $allDaysHistory[] = [
                        'tanggal' => $curDate,
                        'hari' => $namaHari,
                        'status' => $log['status'],
                        'jam_masuk' => $log['jam_masuk'] ? substr($log['jam_masuk'], 0, 5) . ' WITA' : '-',
                        'jam_pulang' => $log['jam_pulang'] ? substr($log['jam_pulang'], 0, 5) . ' WITA' : '-',
                        'keterangan' => $log['keterangan'] ?: ('Presensi Hari Libur' . ($liburRow ? ': ' . $liburRow['nama_libur'] : '')),
                        'jarak' => (float)($log['jarak_masuk_meter'] ?? 0),
                        'badge' => 'emerald'
                    ];
                } elseif ($isCustomLibur) {
                    $allDaysHistory[] = [
                        'tanggal' => $curDate,
                        'hari' => $namaHari,
                        'status' => 'Libur',
                        'jam_masuk' => '-',
                        'jam_pulang' => '-',
                        'keterangan' => 'Hari Libur: ' . $liburRow['nama_libur'],
                        'jarak' => 0,
                        'badge' => 'sky'
                    ];
                }
                $currentTs = strtotime('+1 day', $currentTs);
                continue;
            }

            // Hari Kerja (Senin - Sabtu)
            $totalHariKerja++;

            if ($log && !empty($log['jam_masuk'])) {
                $status = $log['status'] ?? 'Hadir';
                $jamMasukFmt = substr($log['jam_masuk'], 0, 5) . ' WITA';
                $jamPulangFmt = !empty($log['jam_pulang']) ? substr($log['jam_pulang'], 0, 5) . ' WITA' : '-';

                if ($status === 'Terlambat') {
                    $totalTerlambat++;
                    $totalHadir++;

                    // Ekstrak menit terlambat dari keterangan jika ada
                    $menit = 0;
                    if (preg_match('/(\d+)\s*Menit/i', $log['keterangan'] ?? '', $m)) {
                        $menit = (int)$m[1];
                    }
                    $totalMenitTerlambat += $menit;

                    $itemLate = [
                        'tanggal' => $curDate,
                        'hari' => $namaHari,
                        'jam_masuk' => $jamMasukFmt,
                        'jam_pulang' => $jamPulangFmt,
                        'menit_terlambat' => $menit,
                        'keterangan' => $log['keterangan'] ?: "Terlambat {$menit} Menit",
                        'lokasi' => $log['nama_kantor_absen'] ?: 'Sekolah',
                        'jarak' => (float)($log['jarak_masuk_meter'] ?? 0),
                        'badge' => 'amber'
                    ];
                    $listTerlambat[] = $itemLate;
                    $allDaysHistory[] = array_merge($itemLate, ['status' => 'Terlambat']);
                } elseif (in_array($status, ['Izin', 'Sakit', 'Cuti', 'Dinas Luar'], true)) {
                    $allDaysHistory[] = [
                        'tanggal' => $curDate,
                        'hari' => $namaHari,
                        'status' => $status,
                        'jam_masuk' => '-',
                        'jam_pulang' => '-',
                        'keterangan' => $log['keterangan'] ?: $status,
                        'jarak' => 0,
                        'badge' => 'indigo'
                    ];
                } else {
                    // Hadir Tepat Waktu
                    $totalHadir++;
                    $totalTepatWaktu++;
                    $allDaysHistory[] = [
                        'tanggal' => $curDate,
                        'hari' => $namaHari,
                        'status' => 'Hadir',
                        'jam_masuk' => $jamMasukFmt,
                        'jam_pulang' => $jamPulangFmt,
                        'keterangan' => $log['keterangan'] ?: 'Hadir Tepat Waktu',
                        'jarak' => (float)($log['jarak_masuk_meter'] ?? 0),
                        'badge' => 'emerald'
                    ];
                }
            } else {
                // Hari kerja aktif tapi tidak ada log absensi sama sekali (Tidak Absen / Alpa)
                $totalTidakAbsen++;
                $itemMissing = [
                    'tanggal' => $curDate,
                    'hari' => $namaHari,
                    'status' => 'Tidak Absen',
                    'jam_masuk' => '-',
                    'jam_pulang' => '-',
                    'keterangan' => 'Tidak melakukan presensi (Alpa/Tanpa Keterangan)',
                    'jarak' => 0,
                    'badge' => 'rose'
                ];
                $listTidakAbsen[] = $itemMissing;
                $allDaysHistory[] = $itemMissing;
            }

            $currentTs = strtotime('+1 day', $currentTs);
        }

        // Urutkan riwayat dari yang paling baru ke lama
        usort($allDaysHistory, fn($a, $b) => strcmp($b['tanggal'], $a['tanggal']));
        usort($listTerlambat, fn($a, $b) => strcmp($b['tanggal'], $a['tanggal']));
        usort($listTidakAbsen, fn($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        $persenKehadiran = $totalHariKerja > 0 ? round(($totalHadir / $totalHariKerja) * 100, 1) : 0;
        $persenKedisiplinan = $totalHadir > 0 ? round(($totalTepatWaktu / $totalHadir) * 100, 1) : 0;
        $persenKedisiplinan = min(100, max(0, $persenKedisiplinan));

        return [
            'summary' => [
                'total_hari_kerja'      => $totalHariKerja,
                'total_libur'           => $totalLiburKhusus,
                'total_hadir'           => $totalHadir,
                'hadir_tepat_waktu'     => $totalTepatWaktu,
                'terlambat'             => $totalTerlambat,
                'total_menit_terlambat' => $totalMenitTerlambat,
                'tidak_absen'           => $totalTidakAbsen,
                'persen_kehadiran'      => $persenKehadiran,
                'persen_kedisiplinan'   => $persenKedisiplinan,
            ],
            'list_terlambat'   => $listTerlambat,
            'list_tidak_absen' => $listTidakAbsen,
            'all_logs'         => $allDaysHistory,
            'periode' => [
                'start' => $startDate,
                'end'   => $endDate,
                'start_formatted' => date('d M Y', strtotime($startDate)),
                'end_formatted'   => date('d M Y', strtotime($endDate))
            ]
        ];
    }

    /**
     * Update khusus Radius Global saja (5m, 10m, dll. untuk semua pegawai & semua unit)
     */
    public static function updateRadiusGlobal(int $radiusMeter, ?int $userId = null): void
    {
        self::init();
        $radiusMeter = max(1, $radiusMeter);
        self::db()->query("
            UPDATE `absen_pegawai_pengaturan`
            SET `radius_meter` = ?, `updated_by` = ?
            WHERE `id` = 1
        ", [$radiusMeter, $userId]);
    }

    /**
     * Ambil daftar seluruh Unit Tugas beserta konfigurasi lokasi absen masing-masing unit
     */
    public static function getAllUnitLokasi(): array
    {
        self::init();
        $global = self::getPengaturanGlobal();
        $effectiveUnit = self::getEffectiveUserUnit();

        // Ambil nama unit dan jumlah pegawai aktif berdasarkan Penugasan Pegawai aktif (respects unit / jenjang restriction)
        $uParams = [];
        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $uCond = self::getUnitFilterSql($unitColExpr, $uParams, null);

        $unitsRaw = self::db()->findAll("
            SELECT {$unitColExpr} as unit_name, COUNT(DISTINCT p.id) as total_pegawai
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            WHERE p.is_active = 1 AND ({$uCond})
            GROUP BY {$unitColExpr}
            ORDER BY unit_name ASC
        ", $uParams);

        if (empty($effectiveUnit)) {
            try {
                $masterUnits = self::db()->findAll("SELECT nama FROM `master_unit_tugas` ORDER BY nama ASC");
                $existingMap = array_column($unitsRaw, 'total_pegawai', 'unit_name');
                foreach ($masterUnits as $mu) {
                    $uName = trim($mu['nama'] ?? '');
                    if ($uName !== '' && !isset($existingMap[$uName])) {
                        $unitsRaw[] = ['unit_name' => $uName, 'total_pegawai' => 0];
                    }
                }
            } catch (Throwable $e) {}
        }

        $customUnits = self::db()->findAll("SELECT * FROM `absen_pegawai_lokasi_unit`");
        $customMap = [];
        foreach ($customUnits as $cu) {
            $customMap[$cu['unit_tugas']] = $cu;
        }

        // Hitung berapa pegawai di tiap unit penugasan yang memakai custom individu
        $customPegawaiCounts = self::db()->findAll("
            SELECT (mu.nama COLLATE utf8mb4_unicode_ci) as unit_name, COUNT(DISTINCT p.id) as cnt
            FROM `absen_pegawai_lokasi` l
            INNER JOIN `pegawai` p ON p.id = l.pegawai_id
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            WHERE p.is_active = 1 AND l.mode_lokasi = 'custom'
            GROUP BY (mu.nama COLLATE utf8mb4_unicode_ci)
        ");
        $customPegMap = array_column($customPegawaiCounts, 'cnt', 'unit_name');

        $result = [];
        foreach ($unitsRaw as $ur) {
            $uName = $ur['unit_name'];
            $cu = $customMap[$uName] ?? null;
            $isCustomUnit = ($cu && (int)$cu['is_custom'] === 1);

            $isCustomJamUnit = ($cu && (!empty($cu['jam_masuk_batas']) || !empty($cu['jam_pulang_mulai'])));
            $result[] = [
                'unit_tugas' => $uName,
                'total_pegawai' => (int)$ur['total_pegawai'],
                'custom_pegawai_count' => (int)($customPegMap[$uName] ?? 0),
                'is_custom_unit' => $isCustomUnit,
                'nama_kantor' => $isCustomUnit ? $cu['nama_kantor'] : $global['nama_kantor_default'],
                'latitude' => $isCustomUnit ? (float)$cu['latitude'] : (float)$global['latitude_default'],
                'longitude' => $isCustomUnit ? (float)$cu['longitude'] : (float)$global['longitude_default'],
                'is_custom_jam_unit' => $isCustomJamUnit,
                'jam_masuk_mulai' => $isCustomJamUnit && !empty($cu['jam_masuk_mulai']) ? $cu['jam_masuk_mulai'] : ($global['jam_masuk_mulai'] ?: '06:00:00'),
                'jam_masuk_batas' => $isCustomJamUnit && !empty($cu['jam_masuk_batas']) ? $cu['jam_masuk_batas'] : ($global['jam_masuk_batas'] ?: '07:30:00'),
                'jam_pulang_mulai' => $isCustomJamUnit && !empty($cu['jam_pulang_mulai']) ? $cu['jam_pulang_mulai'] : ($global['jam_pulang_mulai'] ?: '15:00:00'),
                'radius_meter' => (int)$global['radius_meter'],
                'updated_at' => $cu['updated_at'] ?? null
            ];
        }

        return $result;
    }

    /**
     * Simpan lokasi absen (dan opsional jam kerja) custom untuk 1 Unit Tugas
     * Jika $forceOverwriteCustomPegawai = true, pegawai di unit tersebut yang tadinya punya custom individu juga ikut disamakan ke lokasi/jam unit ini.
     */
    public static function saveLokasiUnit(
        string $unitTugas,
        string $namaKantor,
        float $latitude,
        float $longitude,
        bool $forceOverwriteCustomPegawai = true,
        ?int $userId = null,
        ?string $jamMasukMulai = null,
        ?string $jamMasukBatas = null,
        ?string $jamPulangMulai = null,
        bool $useCustomJamUnit = false
    ): int {
        self::init();
        $unitTugas = trim($unitTugas);
        $namaKantor = trim($namaKantor);
        if ($unitTugas === '' || $namaKantor === '') {
            throw new Exception('Nama Unit dan Nama Kantor Tempat Absen wajib diisi.');
        }

        $jmMulai = $useCustomJamUnit ? self::normalizeTimeStr($jamMasukMulai, '06:00:00') : null;
        $jmBatas = $useCustomJamUnit ? self::normalizeTimeStr($jamMasukBatas, '07:30:00') : null;
        $jmPulang = $useCustomJamUnit ? self::normalizeTimeStr($jamPulangMulai, '15:00:00') : null;

        self::db()->query("
            INSERT INTO `absen_pegawai_lokasi_unit`
            (`unit_tugas`, `nama_kantor`, `latitude`, `longitude`, `is_custom`, `jam_masuk_mulai`, `jam_masuk_batas`, `jam_pulang_mulai`, `updated_by`)
            VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `nama_kantor` = VALUES(`nama_kantor`),
                `latitude` = VALUES(`latitude`),
                `longitude` = VALUES(`longitude`),
                `is_custom` = 1,
                `jam_masuk_mulai` = VALUES(`jam_masuk_mulai`),
                `jam_masuk_batas` = VALUES(`jam_masuk_batas`),
                `jam_pulang_mulai` = VALUES(`jam_pulang_mulai`),
                `updated_by` = VALUES(`updated_by`)
        ", [$unitTugas, $namaKantor, $latitude, $longitude, $jmMulai, $jmBatas, $jmPulang, $userId]);

        // Ambil daftar pegawai yang ditugaskan pada unit tersebut di Penugasan Pegawai aktif
        $pegawaiIds = self::getActivePegawaiIdsByScope('unit', $unitTugas);

        $affected = 0;
        foreach ($pegawaiIds as $pid) {
            $existing = self::db()->find("SELECT mode_lokasi FROM `absen_pegawai_lokasi` WHERE `pegawai_id` = ?", [$pid]);

            if ($existing && $existing['mode_lokasi'] === 'custom' && !$forceOverwriteCustomPegawai) {
                continue;
            }

            self::db()->query("
                INSERT INTO `absen_pegawai_lokasi`
                (`pegawai_id`, `mode_lokasi`, `nama_kantor`, `latitude`, `longitude`, `tanggal_mulai`, `tanggal_selesai`, `hari_aktif`, `jam_masuk_mulai`, `jam_masuk_batas`, `jam_pulang_mulai`, `keterangan`, `updated_by`)
                VALUES (?, 'unit', ?, ?, ?, NULL, NULL, NULL, NULL, NULL, NULL, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `mode_lokasi` = 'unit',
                    `nama_kantor` = VALUES(`nama_kantor`),
                    `latitude` = VALUES(`latitude`),
                    `longitude` = VALUES(`longitude`),
                    `tanggal_mulai` = NULL,
                    `tanggal_selesai` = NULL,
                    `hari_aktif` = NULL,
                    `jam_masuk_mulai` = IF(? = 1, NULL, `jam_masuk_mulai`),
                    `jam_masuk_batas` = IF(? = 1, NULL, `jam_masuk_batas`),
                    `jam_pulang_mulai` = IF(? = 1, NULL, `jam_pulang_mulai`),
                    `keterangan` = VALUES(`keterangan`),
                    `updated_by` = VALUES(`updated_by`)
            ", [
                $pid,
                $namaKantor,
                $latitude,
                $longitude,
                "Mengikuti lokasi Unit {$unitTugas}",
                $userId,
                $useCustomJamUnit ? 1 : 0,
                $useCustomJamUnit ? 1 : 0,
                $useCustomJamUnit ? 1 : 0,
            ]);
            if ($useCustomJamUnit && $forceOverwriteCustomPegawai) {
                self::db()->query("DELETE FROM `absen_pegawai_jam_harian` WHERE `pegawai_id` = ?", [$pid]);
            }
            $affected++;
        }

        return $affected;
    }

    /**
     * Reset lokasi absen 1 Unit kembali ke Lokasi Semula (Default)
     */
    public static function resetLokasiUnit(string $unitTugas): int
    {
        self::init();
        $unitTugas = trim($unitTugas);
        self::db()->query("DELETE FROM `absen_pegawai_lokasi_unit` WHERE `unit_tugas` = ?", [$unitTugas]);

        $pegawaiUnit = self::db()->findAll("
            SELECT DISTINCT p.id
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            WHERE p.is_active = 1 AND UPPER(TRIM(mu.nama)) = UPPER(?)
        ", [$unitTugas]);

        $cnt = 0;
        foreach ($pegawaiUnit as $p) {
            self::db()->query("DELETE FROM `absen_pegawai_lokasi` WHERE `pegawai_id` = ?", [(int)$p['id']]);
            $cnt++;
        }
        return $cnt;
    }

    /**
     * Simpan lokasi absen custom untuk 1 Pegawai atau Banyak Pegawai sekaligus
     * Mendukung lokasi custom permanen maupun terjadwal (misal: Senin, Selasa, Rabu pekan ini saja)
     */
    public static function saveLokasiPegawai(
        array $pegawaiIds,
        string $namaKantor,
        float $latitude,
        float $longitude,
        string $keterangan = '',
        ?int $userId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?string $hariAktif = null,
        ?string $jamMasukMulai = null,
        ?string $jamMasukBatas = null,
        ?string $jamPulangMulai = null,
        bool $customJamKerja = false
    ): int {
        self::init();
        $namaKantor = trim($namaKantor);
        if (empty($pegawaiIds) || $namaKantor === '') {
            throw new Exception('Pegawai dan Nama Kantor Tempat Absen wajib diisi.');
        }

        $tglMulaiVal = (!empty($tanggalMulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) ? $tanggalMulai : null;
        $tglSelesaiVal = (!empty($tanggalSelesai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) ? $tanggalSelesai : null;
        if ($tglMulaiVal && $tglSelesaiVal && $tglSelesaiVal < $tglMulaiVal) {
            $tmp = $tglMulaiVal;
            $tglMulaiVal = $tglSelesaiVal;
            $tglSelesaiVal = $tmp;
        }
        $hariAktifVal = !empty($hariAktif) ? trim($hariAktif) : null;

        $jMulaiVal = ($customJamKerja && !empty($jamMasukMulai)) ? trim($jamMasukMulai) : null;
        $jBatasVal = ($customJamKerja && !empty($jamMasukBatas)) ? trim($jamMasukBatas) : null;
        $jPulangVal = ($customJamKerja && !empty($jamPulangMulai)) ? trim($jamPulangMulai) : null;
        if ($jMulaiVal && strlen($jMulaiVal) === 5) $jMulaiVal .= ':00';
        if ($jBatasVal && strlen($jBatasVal) === 5) $jBatasVal .= ':00';
        if ($jPulangVal && strlen($jPulangVal) === 5) $jPulangVal .= ':00';

        $cnt = 0;
        foreach ($pegawaiIds as $pid) {
            $pid = (int)$pid;
            if ($pid <= 0) continue;

            self::db()->query("
                INSERT INTO `absen_pegawai_lokasi`
                (`pegawai_id`, `mode_lokasi`, `nama_kantor`, `latitude`, `longitude`, `tanggal_mulai`, `tanggal_selesai`, `hari_aktif`, `jam_masuk_mulai`, `jam_masuk_batas`, `jam_pulang_mulai`, `keterangan`, `updated_by`)
                VALUES (?, 'custom', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `mode_lokasi` = 'custom',
                    `nama_kantor` = VALUES(`nama_kantor`),
                    `latitude` = VALUES(`latitude`),
                    `longitude` = VALUES(`longitude`),
                    `tanggal_mulai` = VALUES(`tanggal_mulai`),
                    `tanggal_selesai` = VALUES(`tanggal_selesai`),
                    `hari_aktif` = VALUES(`hari_aktif`),
                    `jam_masuk_mulai` = VALUES(`jam_masuk_mulai`),
                    `jam_masuk_batas` = VALUES(`jam_masuk_batas`),
                    `jam_pulang_mulai` = VALUES(`jam_pulang_mulai`),
                    `keterangan` = VALUES(`keterangan`),
                    `updated_by` = VALUES(`updated_by`)
            ", [
                $pid,
                $namaKantor,
                $latitude,
                $longitude,
                $tglMulaiVal,
                $tglSelesaiVal,
                $hariAktifVal,
                $jMulaiVal,
                $jBatasVal,
                $jPulangVal,
                $keterangan ?: 'Lokasi Custom Pegawai',
                $userId
            ]);
            $cnt++;
        }
        return $cnt;
    }

    /**
     * Ambil seluruh jadwal jam kerja khusus per hari, terindeks [pegawai_id][hari_ke]
     */
    public static function getAllJamHarianMap(): array
    {
        self::init();
        $rows = self::db()->findAll("
            SELECT pegawai_id, hari_ke, jam_masuk_mulai, jam_masuk_batas, jam_pulang_mulai
            FROM `absen_pegawai_jam_harian`
            ORDER BY pegawai_id ASC, hari_ke ASC
        ");
        $map = [];
        foreach ($rows as $row) {
            $pid = (int)$row['pegawai_id'];
            $hk = (int)$row['hari_ke'];
            $map[$pid][$hk] = [
                'jam_masuk_mulai'  => $row['jam_masuk_mulai'] ? substr((string)$row['jam_masuk_mulai'], 0, 5) : '',
                'jam_masuk_batas'  => substr((string)$row['jam_masuk_batas'], 0, 5),
                'jam_pulang_mulai' => $row['jam_pulang_mulai'] ? substr((string)$row['jam_pulang_mulai'], 0, 5) : '',
                'raw_masuk_mulai'  => $row['jam_masuk_mulai'],
                'raw_masuk_batas'  => $row['jam_masuk_batas'],
                'raw_pulang_mulai' => $row['jam_pulang_mulai'],
            ];
        }
        return $map;
    }

    /**
     * Selesaikan jam kerja efektif pegawai pada tanggal tertentu
     * Prioritas: Khusus Per Hari -> Khusus Pegawai (Semua Hari) -> Khusus Unit -> Global (termasuk Sabtu Khusus)
     */
    public static function resolvePegawaiJamForDate(array $row, array $dailyMap, array $global, ?string $tanggal = null): array
    {
        $ts = $tanggal ? strtotime($tanggal) : time();
        if ($ts === false) {
            $ts = time();
        }
        $hariKe = (int)date('N', $ts);
        $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $namaHari = $dayNames[$hariKe] ?? 'Senin';
        $globalJam = self::resolveGlobalJamForDate($global, $tanggal);

        if (!empty($dailyMap[$hariKe]['raw_masuk_batas']) || !empty($dailyMap[$hariKe]['raw_pulang_mulai'])) {
            $d = $dailyMap[$hariKe];
            return [
                'jam_masuk_mulai'     => !empty($d['raw_masuk_mulai']) ? $d['raw_masuk_mulai'] : $globalJam['jam_masuk_mulai'],
                'jam_masuk_batas'     => !empty($d['raw_masuk_batas']) ? $d['raw_masuk_batas'] : $globalJam['jam_masuk_batas'],
                'jam_pulang_mulai'    => !empty($d['raw_pulang_mulai']) ? $d['raw_pulang_mulai'] : $globalJam['jam_pulang_mulai'],
                'is_custom_jam_kerja' => true,
                'jam_kerja_label'     => "Khusus ({$namaHari})",
                'is_per_hari_aktif'   => true,
            ];
        }

        if (!empty($row['peg_jam_masuk_batas']) || !empty($row['peg_jam_pulang_mulai'])) {
            return [
                'jam_masuk_mulai'     => !empty($row['peg_jam_masuk_mulai']) ? $row['peg_jam_masuk_mulai'] : $globalJam['jam_masuk_mulai'],
                'jam_masuk_batas'     => !empty($row['peg_jam_masuk_batas']) ? $row['peg_jam_masuk_batas'] : $globalJam['jam_masuk_batas'],
                'jam_pulang_mulai'    => !empty($row['peg_jam_pulang_mulai']) ? $row['peg_jam_pulang_mulai'] : $globalJam['jam_pulang_mulai'],
                'is_custom_jam_kerja' => true,
                'jam_kerja_label'     => 'Khusus Pegawai',
                'is_per_hari_aktif'   => false,
            ];
        }

        if (((int)($row['unit_is_custom'] ?? 0) === 1) && (!empty($row['unit_jam_masuk_batas']) || !empty($row['unit_jam_pulang_mulai']))) {
            return [
                'jam_masuk_mulai'     => !empty($row['unit_jam_masuk_mulai']) ? $row['unit_jam_masuk_mulai'] : $globalJam['jam_masuk_mulai'],
                'jam_masuk_batas'     => !empty($row['unit_jam_masuk_batas']) ? $row['unit_jam_masuk_batas'] : $globalJam['jam_masuk_batas'],
                'jam_pulang_mulai'    => !empty($row['unit_jam_pulang_mulai']) ? $row['unit_jam_pulang_mulai'] : $globalJam['jam_pulang_mulai'],
                'is_custom_jam_kerja' => true,
                'jam_kerja_label'     => 'Khusus Unit',
                'is_per_hari_aktif'   => false,
            ];
        }

        return [
            'jam_masuk_mulai'     => $globalJam['jam_masuk_mulai'],
            'jam_masuk_batas'     => $globalJam['jam_masuk_batas'],
            'jam_pulang_mulai'    => $globalJam['jam_pulang_mulai'],
            'is_custom_jam_kerja' => false,
            'jam_kerja_label'     => !empty($globalJam['is_sabtu_khusus']) ? 'Global (Sabtu Khusus)' : 'Global (Semua)',
            'is_per_hari_aktif'   => false,
        ];
    }

    /**
     * Simpan jam kerja khusus (semua hari, per hari berbeda, atau reset global) untuk 1 atau banyak pegawai
     */
    public static function saveJamKerjaPegawai(
        array $pegawaiIds,
        ?string $jamMasukMulai = null,
        ?string $jamMasukBatas = null,
        ?string $jamPulangMulai = null,
        bool $resetToGlobal = false,
        ?int $userId = null,
        ?array $jamHarian = null
    ): int {
        self::init();
        if (empty($pegawaiIds)) {
            throw new Exception('Pilih minimal 1 pegawai terlebih dahulu.');
        }

        $isPerHariMode = (!$resetToGlobal && $jamHarian !== null);
        $normalizedDaily = [];
        if ($isPerHariMode) {
            foreach ($jamHarian as $hk => $cfg) {
                $hkInt = (int)$hk;
                if ($hkInt < 1 || $hkInt > 7) continue;
                $aktif = !empty($cfg['aktif']);
                $batas = trim((string)($cfg['jam_masuk_batas'] ?? ''));
                if (!$aktif || $batas === '') continue;
                $normalizedDaily[$hkInt] = [
                    'jam_masuk_mulai'  => self::normalizeTimeStr($cfg['jam_masuk_mulai'] ?? null, '06:00:00'),
                    'jam_masuk_batas'  => self::normalizeTimeStr($batas, '07:30:00'),
                    'jam_pulang_mulai' => self::normalizeTimeStr($cfg['jam_pulang_mulai'] ?? null, '15:00:00'),
                ];
            }
            if (empty($normalizedDaily)) {
                throw new Exception('Centang minimal 1 hari dan isi Batas Tepat Waktu untuk jadwal per hari.');
            }
        }

        $global = self::getPengaturanGlobal();
        $cnt = 0;

        foreach ($pegawaiIds as $pid) {
            $pid = (int)$pid;
            if ($pid <= 0) continue;

            $existing = self::db()->find("SELECT * FROM `absen_pegawai_lokasi` WHERE `pegawai_id` = ? LIMIT 1", [$pid]);

            if ($resetToGlobal || $isPerHariMode) {
                if ($existing) {
                    self::db()->query("
                        UPDATE `absen_pegawai_lokasi`
                        SET `jam_masuk_mulai` = NULL,
                            `jam_masuk_batas` = NULL,
                            `jam_pulang_mulai` = NULL,
                            `updated_by` = ?,
                            `updated_at` = NOW()
                        WHERE `pegawai_id` = ?
                    ", [$userId, $pid]);
                }
                self::db()->query("DELETE FROM `absen_pegawai_jam_harian` WHERE `pegawai_id` = ?", [$pid]);

                if ($isPerHariMode) {
                    foreach ($normalizedDaily as $hkInt => $vals) {
                        self::db()->query("
                            INSERT INTO `absen_pegawai_jam_harian`
                            (`pegawai_id`, `hari_ke`, `jam_masuk_mulai`, `jam_masuk_batas`, `jam_pulang_mulai`, `updated_by`)
                            VALUES (?, ?, ?, ?, ?, ?)
                        ", [
                            $pid,
                            $hkInt,
                            $vals['jam_masuk_mulai'],
                            $vals['jam_masuk_batas'],
                            $vals['jam_pulang_mulai'],
                            $userId
                        ]);
                    }
                }
            } else {
                $jMulai = self::normalizeTimeStr($jamMasukMulai, $global['jam_masuk_mulai'] ?: '06:00:00');
                $jBatas = self::normalizeTimeStr($jamMasukBatas, $global['jam_masuk_batas'] ?: '07:30:00');
                $jPulang = self::normalizeTimeStr($jamPulangMulai, $global['jam_pulang_mulai'] ?: '15:00:00');

                if ($existing) {
                    self::db()->query("
                        UPDATE `absen_pegawai_lokasi`
                        SET `jam_masuk_mulai` = ?,
                            `jam_masuk_batas` = ?,
                            `jam_pulang_mulai` = ?,
                            `updated_by` = ?,
                            `updated_at` = NOW()
                        WHERE `pegawai_id` = ?
                    ", [$jMulai, $jBatas, $jPulang, $userId, $pid]);
                } else {
                    self::db()->query("
                        INSERT INTO `absen_pegawai_lokasi`
                        (`pegawai_id`, `mode_lokasi`, `nama_kantor`, `latitude`, `longitude`, `jam_masuk_mulai`, `jam_masuk_batas`, `jam_pulang_mulai`, `keterangan`, `updated_by`)
                        VALUES (?, 'default', ?, ?, ?, ?, ?, ?, 'Custom Jam Kerja Pegawai', ?)
                    ", [
                        $pid,
                        $global['nama_kantor_default'],
                        (float)$global['latitude_default'],
                        (float)$global['longitude_default'],
                        $jMulai,
                        $jBatas,
                        $jPulang,
                        $userId
                    ]);
                }
                self::db()->query("DELETE FROM `absen_pegawai_jam_harian` WHERE `pegawai_id` = ?", [$pid]);
            }
            $cnt++;
        }

        return $cnt;
    }

    /**
     * Cek apakah jadwal lokasi custom pegawai sedang berlaku pada hari ini
     * @return array ['is_active_today' => bool, 'schedule_status' => 'permanen'|'aktif_sekarang'|'belum_mulai'|'hari_lain'|'berakhir', 'jadwal_label' => string]
     */
    public static function evaluateCustomSchedule(?string $tglMulai, ?string $tglSelesai, ?string $hariAktif): array
    {
        $today = date('Y-m-d');
        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];
        $todayDayName = $dayMap[(int)date('N')] ?? 'Senin';

        $hasDateRange = (!empty($tglMulai) || !empty($tglSelesai));
        $hasDayFilter = !empty($hariAktif);

        if (!$hasDateRange && !$hasDayFilter) {
            return [
                'is_active_today' => true,
                'schedule_status' => 'permanen',
                'jadwal_label' => 'Permanen (Sampai Di-reset)'
            ];
        }

        $parts = [];
        if ($hasDayFilter) {
            $parts[] = 'Hari: ' . $hariAktif;
        }
        if ($tglMulai && $tglSelesai) {
            if ($tglMulai === $tglSelesai) {
                $parts[] = date('d M Y', strtotime($tglMulai));
            } else {
                $parts[] = date('d M', strtotime($tglMulai)) . ' - ' . date('d M Y', strtotime($tglSelesai));
            }
        } elseif ($tglMulai) {
            $parts[] = 'Mulai ' . date('d M Y', strtotime($tglMulai));
        } elseif ($tglSelesai) {
            $parts[] = 's/d ' . date('d M Y', strtotime($tglSelesai));
        }
        $jadwalLabel = implode(' • ', $parts);

        // 1. Cek apakah sudah lewat tanggal selesai
        if ($tglSelesai && $today > $tglSelesai) {
            return [
                'is_active_today' => false,
                'schedule_status' => 'berakhir',
                'jadwal_label' => $jadwalLabel . ' (Sudah Berakhir -> Otomatis Kembali Semula)'
            ];
        }

        // 2. Cek apakah belum masuk tanggal mulai
        if ($tglMulai && $today < $tglMulai) {
            return [
                'is_active_today' => false,
                'schedule_status' => 'belum_mulai',
                'jadwal_label' => $jadwalLabel . ' (Terjadwal)'
            ];
        }

        // 3. Cek filter hari (Senin, Selasa, Rabu, dst.)
        if ($hasDayFilter) {
            $allowedDays = array_map('trim', explode(',', $hariAktif));
            if (!in_array($todayDayName, $allowedDays, true)) {
                return [
                    'is_active_today' => false,
                    'schedule_status' => 'hari_lain',
                    'jadwal_label' => $jadwalLabel . " (Hari {$todayDayName} Kembali Semula)"
                ];
            }
        }

        return [
            'is_active_today' => true,
            'schedule_status' => 'aktif_sekarang',
            'jadwal_label' => $jadwalLabel . ' (Aktif Hari Ini)'
        ];
    }

    /**
     * Reset lokasi absen 1 Pegawai atau Beberapa Pegawai ke Lokasi Semula
     * ($resetTo = 'default' -> benar-benar kembali ke lokasi semula/utama meskipun unitnya punya lokasi custom;
     *  atau hapus override individu)
     */
    public static function resetLokasiPegawai(array $pegawaiIds): int
    {
        self::init();
        $cnt = 0;
        foreach ($pegawaiIds as $pid) {
            $pid = (int)$pid;
            if ($pid <= 0) continue;
            self::db()->query("DELETE FROM `absen_pegawai_lokasi` WHERE `pegawai_id` = ?", [$pid]);
            $cnt++;
        }
        return $cnt;
    }

    /**
     * Reset SELURUH Lokasi Absen (Semua Pegawai & Semua Unit) kembali ke Lokasi Semula (Default)
     */
    public static function resetSemuaLokasiKeSemula(): void
    {
        self::init();
        self::db()->query("TRUNCATE TABLE `absen_pegawai_lokasi`");
        self::db()->query("TRUNCATE TABLE `absen_pegawai_lokasi_unit`");
    }

    /**
     * Ambil daftar seluruh pegawai beserta titik lokasi absen aktifnya (hierarki: Custom Pegawai -> Custom Unit -> Lokasi Semula/Default)
     * dan Radius Global yang berlaku.
     */
    public static function getAllPegawaiLokasi(array $filters = []): array
    {
        self::init();
        $global = self::getPengaturanGlobal();
        $radiusGlobal = (int)$global['radius_meter'];
        $jamHarianMap = self::getAllJamHarianMap();

        $where = ["p.is_active = 1"];
        $params = [];

        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $uCondPeg = self::getUnitFilterSql($unitColExpr, $params, $filters['unit_tugas'] ?? null);
        if ($uCondPeg !== '1=1') {
            $where[] = "({$uCondPeg})";
        }
        if (class_exists('Auth') && Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('p.id', $params);
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.jabatan LIKE ? OR mj.nama LIKE ? OR l.nama_kantor LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereSql = implode(' AND ', $where);

        $todayWita = date('Y-m-d');
        $rows = self::db()->findAll("
            SELECT 
                p.id, p.niy, p.nama, p.gelar, p.foto,
                {$unitColExpr} as unit_tugas,
                COALESCE(NULLIF(TRIM(mj.nama COLLATE utf8mb4_unicode_ci), ''), (p.jabatan COLLATE utf8mb4_unicode_ci)) as jabatan,
                mj.kategori as jabatan_kategori,
                p.jenis_pegawai, p.status_pegawai, p.status_kerja,
                l.mode_lokasi as peg_mode,
                l.nama_kantor as peg_kantor,
                l.latitude as peg_lat,
                l.longitude as peg_lng,
                l.tanggal_mulai as peg_tgl_mulai,
                l.tanggal_selesai as peg_tgl_selesai,
                l.hari_aktif as peg_hari_aktif,
                l.jam_masuk_mulai as peg_jam_masuk_mulai,
                l.jam_masuk_batas as peg_jam_masuk_batas,
                l.jam_pulang_mulai as peg_jam_pulang_mulai,
                l.keterangan as peg_ket,
                l.updated_at as peg_updated_at,
                u.is_custom as unit_is_custom,
                u.nama_kantor as unit_kantor,
                u.latitude as unit_lat,
                u.longitude as unit_lng,
                u.jam_masuk_mulai as unit_jam_masuk_mulai,
                u.jam_masuk_batas as unit_jam_masuk_batas,
                u.jam_pulang_mulai as unit_jam_pulang_mulai,
                apl.jam_masuk as today_jam_masuk,
                apl.jam_pulang as today_jam_pulang,
                apl.status as today_status,
                apl.keterangan as today_keterangan,
                apl.jarak_masuk_meter as today_jarak
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            LEFT JOIN `absen_pegawai_lokasi_unit` u ON u.unit_tugas = {$unitColExpr}
            LEFT JOIN `absen_pegawai_log` apl ON apl.pegawai_id = p.id AND apl.tanggal = ?
            WHERE {$whereSql}
            GROUP BY p.id
            ORDER BY p.nama ASC
        ", array_merge([$todayWita], $params));

        $result = [];
        foreach ($rows as $r) {
            // Evaluasi apakah custom pegawai memiliki jadwal tanggal / hari tertentu
            $schedInfo = [
                'is_active_today' => false,
                'schedule_status' => 'none',
                'jadwal_label' => ''
            ];
            $isCustomActiveToday = false;
            if ($r['peg_mode'] === 'custom' && !empty($r['peg_kantor'])) {
                $schedInfo = self::evaluateCustomSchedule(
                    $r['peg_tgl_mulai'] ?? null,
                    $r['peg_tgl_selesai'] ?? null,
                    $r['peg_hari_aktif'] ?? null
                );
                $isCustomActiveToday = $schedInfo['is_active_today'];
            }

            // Tentukan lokasi efektif pegawai HARI INI berdasarkan prioritas:
            // 1. Custom Pegawai yang sedang aktif hari ini (`peg_mode === 'custom'` && $isCustomActiveToday)
            // 2. Custom Unit (`unit_is_custom == 1` atau `peg_mode === 'unit'`)
            // 3. Lokasi Semula / Default Global
            if ($r['peg_mode'] === 'custom' && !empty($r['peg_kantor']) && $isCustomActiveToday) {
                $statusLokasi = ($schedInfo['schedule_status'] === 'aktif_sekarang')
                    ? 'Custom Terjadwal (Aktif)'
                    : 'Custom Pegawai';
                $modeKey = 'custom';
                $namaKantor = $r['peg_kantor'];
                $lat = (float)$r['peg_lat'];
                $lng = (float)$r['peg_lng'];
            } elseif ((int)($r['unit_is_custom'] ?? 0) === 1 && !empty($r['unit_kantor'])) {
                $statusLokasi = 'Custom Unit';
                $modeKey = 'unit';
                $namaKantor = $r['unit_kantor'];
                $lat = (float)$r['unit_lat'];
                $lng = (float)$r['unit_lng'];
            } elseif ($r['peg_mode'] === 'unit' && !empty($r['peg_kantor'])) {
                $statusLokasi = 'Custom Unit';
                $modeKey = 'unit';
                $namaKantor = $r['peg_kantor'];
                $lat = (float)$r['peg_lat'];
                $lng = (float)$r['peg_lng'];
            } else {
                $statusLokasi = 'Lokasi Semula (Default)';
                $modeKey = 'default';
                $namaKantor = $global['nama_kantor_default'];
                $lat = (float)$global['latitude_default'];
                $lng = (float)$global['longitude_default'];
            }

            // Filter berdasarkan mode lokasi jika dipilih
            if (!empty($filters['mode_lokasi']) && $filters['mode_lokasi'] !== $modeKey) {
                continue;
            }

            // Hitung Jam Kerja Efektif Pegawai HARI INI (Per Hari -> Custom Pegawai -> Custom Unit -> Global)
            $dailyMap = $jamHarianMap[(int)$r['id']] ?? [];
            $resolvedJam = self::resolvePegawaiJamForDate($r, $dailyMap, $global);

            $r['jam_harian'] = $dailyMap;
            $r['has_jam_harian'] = !empty($dailyMap);
            $r['is_custom_jam_kerja'] = $resolvedJam['is_custom_jam_kerja'] || !empty($dailyMap);
            $r['is_custom_jam_hari_ini'] = $resolvedJam['is_custom_jam_kerja'];
            $r['jam_kerja_label'] = $resolvedJam['jam_kerja_label'];
            $r['jam_masuk_mulai_efektif'] = $resolvedJam['jam_masuk_mulai'];
            $r['jam_masuk_batas_efektif'] = $resolvedJam['jam_masuk_batas'];
            $r['jam_pulang_mulai_efektif'] = $resolvedJam['jam_pulang_mulai'];

            $r['mode_efektif'] = $modeKey;
            $r['status_lokasi_label'] = $statusLokasi;
            $r['nama_kantor_efektif'] = $namaKantor;
            $r['latitude_efektif'] = $lat;
            $r['longitude_efektif'] = $lng;
            $r['radius_meter'] = $radiusGlobal;
            $r['jadwal_custom_label'] = $schedInfo['jadwal_label'];
            $r['jadwal_custom_status'] = $schedInfo['schedule_status'];

            $result[] = $r;
        }

        return $result;
    }

    /**
     * Ambil lokasi dan jam kerja efektif untuk 1 pegawai tertentu (digunakan oleh Portal Guru saat absen & validasi)
     */
    public static function getLokasiEfektifPegawai(?int $pegawaiId = null): array
    {
        self::init();
        $global = self::getPengaturanGlobal();
        $globalJam = self::resolveGlobalJamForDate($global);

        if (!$pegawaiId) {
            return [
                'nama_kantor' => $global['nama_kantor_default'],
                'latitude' => (float)$global['latitude_default'],
                'longitude' => (float)$global['longitude_default'],
                'radius_meter' => (int)$global['radius_meter'],
                'mode' => 'default',
                'source_label' => 'Lokasi Semula (Default)',
                'is_custom_jam_kerja' => false,
                'jam_kerja_label' => !empty($globalJam['is_sabtu_khusus']) ? 'Global (Sabtu Khusus)' : 'Global (Semua)',
                'jam_masuk_mulai' => $globalJam['jam_masuk_mulai'],
                'jam_masuk_batas' => $globalJam['jam_masuk_batas'],
                'jam_pulang_mulai' => $globalJam['jam_pulang_mulai'],
            ];
        }

        // Query langsung 1 pegawai: prioritaskan unit dari Penugasan Pegawai aktif, fallback ke p.unit_tugas
        $r = self::db()->find("
            SELECT 
                p.id,
                COALESCE(
                    (
                        SELECT (mu.nama COLLATE utf8mb4_unicode_ci)
                        FROM `pegawai_penugasan` pp
                        INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                        INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                        WHERE pp.pegawai_id = p.id AND pp.status = 'Aktif'
                        ORDER BY pp.id DESC
                        LIMIT 1
                    ),
                    NULLIF(TRIM(p.unit_tugas), ''),
                    'Yayasan'
                ) AS unit_tugas_efektif,
                l.mode_lokasi as peg_mode,
                l.nama_kantor as peg_kantor,
                l.latitude as peg_lat,
                l.longitude as peg_lng,
                l.tanggal_mulai as peg_tgl_mulai,
                l.tanggal_selesai as peg_tgl_selesai,
                l.hari_aktif as peg_hari_aktif,
                l.jam_masuk_mulai as peg_jam_masuk_mulai,
                l.jam_masuk_batas as peg_jam_masuk_batas,
                l.jam_pulang_mulai as peg_jam_pulang_mulai
            FROM `pegawai` p
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            WHERE p.id = ?
            LIMIT 1
        ", [$pegawaiId]);

        if ($r) {
            $unitEfektif = trim((string)($r['unit_tugas_efektif'] ?? ''));
            $unitRow = $unitEfektif !== ''
                ? self::db()->find("SELECT * FROM `absen_pegawai_lokasi_unit` WHERE `unit_tugas` = ? LIMIT 1", [$unitEfektif])
                : null;
            $r['unit_is_custom'] = $unitRow ? (int)($unitRow['is_custom'] ?? 0) : 0;
            $r['unit_kantor'] = $unitRow['nama_kantor'] ?? null;
            $r['unit_lat'] = $unitRow['latitude'] ?? null;
            $r['unit_lng'] = $unitRow['longitude'] ?? null;
            $r['unit_jam_masuk_mulai'] = $unitRow['jam_masuk_mulai'] ?? null;
            $r['unit_jam_masuk_batas'] = $unitRow['jam_masuk_batas'] ?? null;
            $r['unit_jam_pulang_mulai'] = $unitRow['jam_pulang_mulai'] ?? null;

            $schedInfo = ['is_active_today' => false, 'schedule_status' => 'none'];
            $isCustomActiveToday = false;
            if (($r['peg_mode'] ?? '') === 'custom' && !empty($r['peg_kantor'])) {
                $schedInfo = self::evaluateCustomSchedule(
                    $r['peg_tgl_mulai'] ?? null,
                    $r['peg_tgl_selesai'] ?? null,
                    $r['peg_hari_aktif'] ?? null
                );
                $isCustomActiveToday = $schedInfo['is_active_today'];
            }

            if (($r['peg_mode'] ?? '') === 'custom' && !empty($r['peg_kantor']) && $isCustomActiveToday) {
                $statusLokasi = ($schedInfo['schedule_status'] === 'aktif_sekarang')
                    ? 'Custom Terjadwal (Aktif)'
                    : 'Custom Pegawai';
                $modeKey = 'custom';
                $namaKantor = $r['peg_kantor'];
                $lat = (float)$r['peg_lat'];
                $lng = (float)$r['peg_lng'];
            } elseif ((int)($r['unit_is_custom'] ?? 0) === 1 && !empty($r['unit_kantor'])) {
                $statusLokasi = 'Custom Unit';
                $modeKey = 'unit';
                $namaKantor = $r['unit_kantor'];
                $lat = (float)$r['unit_lat'];
                $lng = (float)$r['unit_lng'];
            } elseif (($r['peg_mode'] ?? '') === 'unit' && !empty($r['peg_kantor'])) {
                $statusLokasi = 'Custom Unit';
                $modeKey = 'unit';
                $namaKantor = $r['peg_kantor'];
                $lat = (float)$r['peg_lat'];
                $lng = (float)$r['peg_lng'];
            } else {
                $statusLokasi = 'Lokasi Semula (Default)';
                $modeKey = 'default';
                $namaKantor = $global['nama_kantor_default'];
                $lat = (float)$global['latitude_default'];
                $lng = (float)$global['longitude_default'];
            }

            $dailyRows = self::db()->findAll(
                "SELECT hari_ke, jam_masuk_mulai, jam_masuk_batas, jam_pulang_mulai FROM `absen_pegawai_jam_harian` WHERE `pegawai_id` = ?",
                [$pegawaiId]
            );
            $dailyMap = [];
            foreach ($dailyRows as $dr) {
                $dailyMap[(int)$dr['hari_ke']] = [
                    'jam_masuk_mulai'  => $dr['jam_masuk_mulai'] ? substr((string)$dr['jam_masuk_mulai'], 0, 5) : '',
                    'jam_masuk_batas'  => substr((string)$dr['jam_masuk_batas'], 0, 5),
                    'jam_pulang_mulai' => $dr['jam_pulang_mulai'] ? substr((string)$dr['jam_pulang_mulai'], 0, 5) : '',
                    'raw_masuk_mulai'  => $dr['jam_masuk_mulai'],
                    'raw_masuk_batas'  => $dr['jam_masuk_batas'],
                    'raw_pulang_mulai' => $dr['jam_pulang_mulai'],
                ];
            }
            $resolvedJam = self::resolvePegawaiJamForDate($r, $dailyMap, $global);

            return [
                'nama_kantor' => $namaKantor,
                'latitude' => $lat,
                'longitude' => $lng,
                'radius_meter' => (int)$global['radius_meter'],
                'mode' => $modeKey,
                'source_label' => $statusLokasi,
                'is_custom_jam_kerja' => (bool)($resolvedJam['is_custom_jam_kerja'] || !empty($dailyMap)),
                'jam_kerja_label' => $resolvedJam['jam_kerja_label'] ?? 'Global (Semua)',
                'jam_masuk_mulai' => $resolvedJam['jam_masuk_mulai'] ?? $globalJam['jam_masuk_mulai'],
                'jam_masuk_batas' => $resolvedJam['jam_masuk_batas'] ?? $globalJam['jam_masuk_batas'],
                'jam_pulang_mulai' => $resolvedJam['jam_pulang_mulai'] ?? $globalJam['jam_pulang_mulai'],
            ];
        }

        return [
            'nama_kantor' => $global['nama_kantor_default'],
            'latitude' => (float)$global['latitude_default'],
            'longitude' => (float)$global['longitude_default'],
            'radius_meter' => (int)$global['radius_meter'],
            'mode' => 'default',
            'source_label' => 'Lokasi Semula (Default)',
            'is_custom_jam_kerja' => false,
            'jam_kerja_label' => !empty($globalJam['is_sabtu_khusus']) ? 'Global (Sabtu Khusus)' : 'Global (Semua)',
            'jam_masuk_mulai' => $globalJam['jam_masuk_mulai'],
            'jam_masuk_batas' => $globalJam['jam_masuk_batas'],
            'jam_pulang_mulai' => $globalJam['jam_pulang_mulai'],
        ];
    }

    /**
     * Statistik ringkasan untuk kartu KPI di atas halaman
     */
    public static function getSummaryStats(): array
    {
        self::init();
        $global = self::getPengaturanGlobal();
        $all = self::getAllPegawaiLokasi([]);
        $units = self::getAllUnitLokasi();

        $cntDefault = 0;
        $cntUnit = 0;
        $cntCustom = 0;
        foreach ($all as $p) {
            if ($p['mode_efektif'] === 'custom') {
                $cntCustom++;
            } elseif ($p['mode_efektif'] === 'unit') {
                $cntUnit++;
            } else {
                $cntDefault++;
            }
        }

        $cntCustomUnit = 0;
        foreach ($units as $u) {
            if (!empty($u['is_custom_unit'])) {
                $cntCustomUnit++;
            }
        }

        self::ensureLiburTable();
        $totalLiburTahunIni = 0;
        try {
            $cntLiburRow = self::db()->find(
                "SELECT COUNT(*) as c FROM `absen_pegawai_libur` WHERE YEAR(`tanggal`) = ?",
                [(int)date('Y')]
            );
            $totalLiburTahunIni = (int)($cntLiburRow['c'] ?? 0);
        } catch (Throwable $e) {}

        return [
            'totalPegawai' => count($all),
            'totalDefault' => $cntDefault,
            'totalCustomUnit' => $cntUnit,
            'totalCustomPegawai' => $cntCustom,
            'totalUnit' => count($units),
            'unitCustomCount' => $cntCustomUnit,
            'totalLiburTahunIni' => $totalLiburTahunIni,
            'radiusGlobal' => (int)$global['radius_meter'],
            'globalConfig' => $global
        ];
    }

    /**
     * Hitung jarak Haversine antara dua koordinat GPS (dalam meter)
     */
    public static function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Radius bumi dalam meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (float)round($earthRadius * $c, 2);
    }

    /**
     * Catat Check-in Masuk Pegawai / Guru
     * Memvalidasi radius lokasi kantor efektif dan mendeteksi keterlambatan berdasarkan jam_masuk_batas
     */
    public static function recordCheckin(int $pegawaiId, float $lat, float $lng, ?float $accuracy = null): array
    {
        self::init();
        if ($pegawaiId <= 0) {
            return ['success' => false, 'message' => 'Identitas pegawai tidak valid.'];
        }

        $efektif = self::getLokasiEfektifPegawai($pegawaiId);
        $global = self::getPengaturanGlobal();
        $targetLat = (float)$efektif['latitude'];
        $targetLng = (float)$efektif['longitude'];
        $radiusBatas = (int)$efektif['radius_meter'];
        $namaKantor = $efektif['nama_kantor'];

        $jarak = self::calculateDistance($lat, $lng, $targetLat, $targetLng);

        // Validasi radius (dengan toleransi akurasi GPS jika akurasi agak longgar, maksimal toleransi +60m untuk smartphone indoor)
        $toleransiAkurasi = ($accuracy !== null && $accuracy > 0) ? min(60.0, max(15.0, (float)$accuracy)) : 15.0;
        $maxAllowedDistance = max((float)$radiusBatas, 15.0) + $toleransiAkurasi;

        if ($jarak > $maxAllowedDistance) {
            return [
                'success' => false,
                'message' => "Anda berada di luar radius presensi ({$jarak}m dari {$namaKantor}). Batas radius maksimal adalah {$radiusBatas}m.",
                'data' => [
                    'distance' => $jarak,
                    'max_radius' => $radiusBatas,
                    'target_office' => $namaKantor
                ]
            ];
        }

        // Cek apakah sudah pernah check-in hari ini (gunakan tanggal WITA PHP agar selalu konsisten)
        $todayDate = date('Y-m-d');
        $existing = self::db()->find(
            "SELECT * FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? ORDER BY (jam_masuk IS NOT NULL AND jam_masuk != '' AND jam_masuk != '00:00:00') DESC, id DESC LIMIT 1",
            [$pegawaiId, $todayDate]
        );

        if ($existing && !empty($existing['jam_masuk'])) {
            $formattedJam = date('H:i', strtotime($existing['jam_masuk'])) . ' WITA';
            return [
                'success' => true,
                'already_checked_in' => true,
                'message' => "Anda sudah melakukan check-in hari ini pada pukul {$formattedJam}.",
                'data' => [
                    'jam_masuk' => $formattedJam,
                    'jam_masuk_raw' => $existing['jam_masuk'],
                    'status' => $existing['status'],
                    'keterangan' => $existing['keterangan'] ?: ($existing['status'] === 'Terlambat' ? 'Terlambat' : 'Hadir Tepat Waktu'),
                    'jarak_meter' => (float)($existing['jarak_masuk_meter'] ?? $jarak),
                    'nama_kantor' => $existing['nama_kantor_absen'] ?: $namaKantor
                ]
            ];
        }

        // Tentukan apakah Hadir Tepat Waktu atau Terlambat berdasarkan batas jam kedatangan efektif pegawai
        $currentTime = date('H:i:s');
        $jamMasukBatas = $efektif['jam_masuk_batas'] ?? ($global['jam_masuk_batas'] ?: '07:30:00');

        if (strtotime($currentTime) <= strtotime($jamMasukBatas)) {
            $status = 'Hadir';
            $keterangan = 'Hadir Tepat Waktu';
        } else {
            $selisihMenit = max(1, (int)round((strtotime($currentTime) - strtotime($jamMasukBatas)) / 60));
            $status = 'Terlambat';
            $keterangan = "Terlambat {$selisihMenit} Menit";
        }

        try {
            self::db()->query("
                INSERT INTO `absen_pegawai_log` (
                    `pegawai_id`, `tanggal`, `jam_masuk`, `status`, `nama_kantor_absen`,
                    `lat_masuk`, `lng_masuk`, `jarak_masuk_meter`, `radius_saat_absen`, `keterangan`
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?
                ) ON DUPLICATE KEY UPDATE
                    `jam_masuk` = VALUES(`jam_masuk`),
                    `status` = VALUES(`status`),
                    `nama_kantor_absen` = VALUES(`nama_kantor_absen`),
                    `lat_masuk` = VALUES(`lat_masuk`),
                    `lng_masuk` = VALUES(`lng_masuk`),
                    `jarak_masuk_meter` = VALUES(`jarak_masuk_meter`),
                    `keterangan` = VALUES(`keterangan`),
                    `updated_at` = NOW()
            ", [
                $pegawaiId,
                $todayDate,
                $currentTime,
                $status,
                $namaKantor,
                $lat,
                $lng,
                $jarak,
                $radiusBatas,
                $keterangan
            ]);

            // Sinkronkan ke tabel absensi_pegawai jika ada
            try {
                $uid = (int)self::db()->findColumn("SELECT user_id FROM `pegawai` WHERE `id` = ? LIMIT 1", [$pegawaiId]);
                if ($uid <= 0) {
                    $uid = (int)self::db()->findColumn("SELECT id FROM `users` WHERE `pegawai_id` = ? LIMIT 1", [$pegawaiId]);
                }
                if ($uid > 0) {
                    self::db()->query("
                        INSERT INTO `absensi_pegawai` (
                            `user_id`, `tanggal`, `jam_masuk`, `status_kehadiran`,
                            `latitude_masuk`, `longitude_masuk`, `jarak_masuk_meter`, `keterangan`
                        ) VALUES (
                            ?, ?, ?, ?,
                            ?, ?, ?, ?
                        ) ON DUPLICATE KEY UPDATE
                            `jam_masuk` = VALUES(`jam_masuk`),
                            `status_kehadiran` = VALUES(`status_kehadiran`),
                            `latitude_masuk` = VALUES(`latitude_masuk`),
                            `longitude_masuk` = VALUES(`longitude_masuk`),
                            `jarak_masuk_meter` = VALUES(`jarak_masuk_meter`),
                            `keterangan` = VALUES(`keterangan`)
                    ", [
                        $uid,
                        $todayDate,
                        $currentTime,
                        strtolower($status),
                        $lat,
                        $lng,
                        (int)round($jarak),
                        $keterangan
                    ]);
                }
            } catch (Throwable $e) {}

            $jamMasukFmt = date('H:i', strtotime($currentTime)) . ' WITA';
            return [
                'success' => true,
                'message' => 'Check-in masuk berhasil dicatat!',
                'data' => [
                    'jam_masuk' => $jamMasukFmt,
                    'jam_masuk_raw' => $currentTime,
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'jarak_meter' => $jarak,
                    'nama_kantor' => $namaKantor
                ]
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Gagal mencatat check-in: ' . $e->getMessage()];
        }
    }

    /**
     * Catat Absen Pulang Pegawai / Guru
     * Memvalidasi jam pulang (default 15.00). Check-out diperbolehkan dari luar radius kantor
     * sambil tetap mencatat koordinat GPS & jarak pulang bila tersedia.
     */
    public static function recordCheckout(int $pegawaiId, ?float $lat = null, ?float $lng = null, ?float $accuracy = null): array
    {
        self::init();
        if ($pegawaiId <= 0) {
            return ['success' => false, 'message' => 'Identitas pegawai tidak valid.'];
        }

        $todayDate = date('Y-m-d');
        $log = self::db()->find(
            "SELECT * FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? ORDER BY (jam_masuk IS NOT NULL AND jam_masuk != '' AND jam_masuk != '00:00:00') DESC, id DESC LIMIT 1",
            [$pegawaiId, $todayDate]
        );

        if (!$log || empty($log['jam_masuk'])) {
            return ['success' => false, 'message' => 'Anda belum melakukan check-in masuk hari ini.'];
        }

        if (!empty($log['jam_pulang'])) {
            $pulangFmt = date('H:i', strtotime($log['jam_pulang'])) . ' WITA';
            return [
                'success' => true,
                'already_checked_out' => true,
                'message' => "Anda sudah melakukan absen pulang hari ini pada pukul {$pulangFmt}.",
                'data' => [
                    'jam_pulang' => $pulangFmt,
                    'jam_pulang_raw' => $log['jam_pulang']
                ]
            ];
        }

        $global = self::getPengaturanGlobal();
        $efektif = self::getLokasiEfektifPegawai($pegawaiId);
        $jamPulangMulai = $efektif['jam_pulang_mulai'] ?? ($global['jam_pulang_mulai'] ?: '15:00:00');
        $currentTime = date('H:i:s');

        // Periksa apakah waktu saat ini sudah memenuhi jam pulang pegawai
        if (strtotime($currentTime) < strtotime($jamPulangMulai)) {
            $jamBukaFmt = date('H:i', strtotime($jamPulangMulai)) . ' WITA';
            return [
                'success' => false,
                'message' => "Absen pulang baru dibuka pada pukul {$jamBukaFmt}."
            ];
        }

        $targetLat = (float)$efektif['latitude'];
        $targetLng = (float)$efektif['longitude'];
        $radiusBatas = (int)$efektif['radius_meter'];
        $namaKantor = $efektif['nama_kantor'];

        $hasValidCoords = ($lat !== null && $lng !== null && !($lat == 0.0 && $lng == 0.0) && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180);
        $jarak = $hasValidCoords ? self::calculateDistance($lat, $lng, $targetLat, $targetLng) : null;
        // Cegah overflow DECIMAL(8,2) jika pegawai check-out sangat jauh (> 999 km)
        $jarakDb = $jarak !== null ? min(999999.99, max(0.0, (float)$jarak)) : null;
        $toleransiAkurasi = ($accuracy !== null && $accuracy > 0) ? min(60.0, max(15.0, (float)$accuracy)) : 15.0;
        $maxAllowedDistance = max((float)$radiusBatas, 15.0) + $toleransiAkurasi;
        $diLuarRadius = ($jarak !== null && $jarak > $maxAllowedDistance);

        try {
            self::db()->query("
                UPDATE `absen_pegawai_log`
                SET `jam_pulang` = ?,
                    `lat_pulang` = ?,
                    `lng_pulang` = ?,
                    `jarak_pulang_meter` = ?,
                    `updated_at` = NOW()
                WHERE `pegawai_id` = ? AND `tanggal` = ?
            ", [
                $currentTime,
                $hasValidCoords ? $lat : null,
                $hasValidCoords ? $lng : null,
                $jarakDb,
                $pegawaiId,
                $todayDate
            ]);

            // Sinkronkan ke tabel absensi_pegawai jika ada
            try {
                $uid = (int)self::db()->findColumn("SELECT user_id FROM `pegawai` WHERE `id` = ? LIMIT 1", [$pegawaiId]);
                if ($uid <= 0) {
                    $uid = (int)self::db()->findColumn("SELECT id FROM `users` WHERE `pegawai_id` = ? LIMIT 1", [$pegawaiId]);
                }
                if ($uid > 0) {
                    self::db()->query("
                        UPDATE `absensi_pegawai`
                        SET `jam_pulang` = ?,
                            `latitude_pulang` = ?,
                            `longitude_pulang` = ?,
                            `jarak_pulang_meter` = ?,
                            `updated_at` = NOW()
                        WHERE `user_id` = ? AND `tanggal` = ?
                    ", [
                        $currentTime,
                        $hasValidCoords ? $lat : null,
                        $hasValidCoords ? $lng : null,
                        $jarak !== null ? (int)round($jarak) : null,
                        $uid,
                        $todayDate
                    ]);
                }
            } catch (Throwable $e) {}

            $pulangFmt = date('H:i', strtotime($currentTime)) . ' WITA';
            $msg = $diLuarRadius
                ? "Absen pulang berhasil dicatat (di luar radius, jarak " . number_format((float)$jarak, 0, ',', '.') . "m dari {$namaKantor})."
                : 'Absen pulang berhasil dicatat!';
            return [
                'success' => true,
                'message' => $msg,
                'data' => [
                    'jam_pulang'     => $pulangFmt,
                    'jam_pulang_raw' => $currentTime,
                    'distance'       => $jarak,
                    'di_luar_radius' => $diLuarRadius,
                ]
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Gagal mencatat absen pulang: ' . $e->getMessage()];
        }
    }

    /**
     * Ambil status presensi hari ini untuk 1 pegawai
     */
    public static function getTodayAttendance(int $pegawaiId): array
    {
        self::init();
        if ($pegawaiId <= 0) {
            return [
                'has_checkin' => false,
                'has_checkout' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'status' => null,
                'keterangan' => null
            ];
        }

        $todayDate = date('Y-m-d');
        $log = self::db()->find(
            "SELECT * FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? ORDER BY (jam_masuk IS NOT NULL AND jam_masuk != '' AND jam_masuk != '00:00:00') DESC, id DESC LIMIT 1",
            [$pegawaiId, $todayDate]
        );

        if (!$log || empty($log['jam_masuk'])) {
            return [
                'has_checkin' => false,
                'has_checkout' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'status' => null,
                'keterangan' => null
            ];
        }

        $hasPulang = !empty($log['jam_pulang']);
        return [
            'has_checkin' => true,
            'has_checkout' => $hasPulang,
            'jam_masuk' => date('H:i', strtotime($log['jam_masuk'])) . ' WITA',
            'jam_masuk_raw' => $log['jam_masuk'],
            'jam_pulang' => $hasPulang ? (date('H:i', strtotime($log['jam_pulang'])) . ' WITA') : null,
            'jam_pulang_raw' => $log['jam_pulang'],
            'status' => $log['status'],
            'keterangan' => $log['keterangan'] ?: ($log['status'] === 'Terlambat' ? 'Terlambat' : 'Hadir Tepat Waktu'),
            'nama_kantor' => $log['nama_kantor_absen'] ?? '',
            'jarak_meter' => (float)($log['jarak_masuk_meter'] ?? 0)
        ];
    }

    /**
     * Ambil riwayat log presensi terbaru untuk 1 pegawai
     */
    public static function getRecentLogs(int $pegawaiId, int $limit = 7): array
    {
        self::init();
        if ($pegawaiId <= 0) return [];

        $rows = self::db()->findAll(
            "SELECT * FROM `absen_pegawai_log` WHERE `pegawai_id` = ? ORDER BY `tanggal` DESC LIMIT " . (int)$limit,
            [$pegawaiId]
        );

        $todayStr = date('Y-m-d');
        $kemarinStr = date('Y-m-d', strtotime('-1 day'));
        $duaHariLaluStr = date('Y-m-d', strtotime('-2 days'));

        $result = [];
        foreach ($rows as $r) {
            $tgl = $r['tanggal'];
            if ($tgl === $todayStr) {
                $dateLabel = 'Hari ini';
            } elseif ($tgl === $kemarinStr) {
                $dateLabel = 'Kemarin';
            } elseif ($tgl === $duaHariLaluStr) {
                $dateLabel = '2 Hari Lalu';
            } else {
                $dateLabel = date('d M Y', strtotime($tgl));
            }

            $checkinFmt = !empty($r['jam_masuk']) ? (date('H:i', strtotime($r['jam_masuk'])) . ' WITA') : '-';
            $checkoutFmt = !empty($r['jam_pulang']) ? (date('H:i', strtotime($r['jam_pulang'])) . ' WITA') : '-';
            $isTerlambat = ($r['status'] === 'Terlambat');
            $badge = $isTerlambat ? 'amber' : 'emerald';
            $statusLabel = $r['keterangan'] ?: ($isTerlambat ? 'Terlambat' : 'Hadir Tepat Waktu');

            $result[] = [
                'date' => $dateLabel,
                'checkin' => $checkinFmt,
                'checkout' => $checkoutFmt,
                'status' => $statusLabel,
                'badge' => $badge
            ];
        }

        return $result;
    }

    /**
     * Ambil data Rekap & Log Presensi Harian Seluruh Pegawai untuk halaman Web
     */
    public static function getRekapHarian(?string $tanggal = null, array $filters = []): array
    {
        self::init();
        $targetDate = $tanggal ?: date('Y-m-d');
        $global = self::getPengaturanGlobal();
        $globalJamTanggal = self::resolveGlobalJamForDate($global, $targetDate);
        $jamBatas = $globalJamTanggal['jam_masuk_batas'];
        $jamPulang = $globalJamTanggal['jam_pulang_mulai'];

        $where = ["p.is_active = 1"];
        $params = [$targetDate];

        $unitColExpr = "(mu.nama COLLATE utf8mb4_unicode_ci)";
        $uCondRekap = self::getUnitFilterSql($unitColExpr, $params, $filters['unit_tugas'] ?? null);
        if ($uCondRekap !== '1=1') {
            $where[] = "({$uCondRekap})";
        }
        if (class_exists('Auth') && Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('p.id', $params);
        }

        if (!empty($filters['search'])) {
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.jabatan LIKE ? OR mj.nama LIKE ?)";
            $term = '%' . trim($filters['search']) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($filters['status'])) {
            if (in_array($filters['status'], ['Belum', 'Belum Absen'], true)) {
                $where[] = "(apl.status IS NULL OR apl.status = '' OR apl.status = 'Belum') AND apl.jam_masuk IS NULL";
            } elseif ($filters['status'] === 'Alpa' || $filters['status'] === 'Alpha') {
                $where[] = "apl.status IN ('Alpa', 'Alpha')";
            } else {
                $where[] = "apl.status = ?";
                $params[] = $filters['status'];
            }
        }

        $whereSql = implode(' AND ', $where);

        $rows = self::db()->findAll("
            SELECT 
                p.id, p.niy, p.nama, p.gelar, p.foto,
                {$unitColExpr} as unit_tugas,
                COALESCE(NULLIF(TRIM(mj.nama COLLATE utf8mb4_unicode_ci), ''), (p.jabatan COLLATE utf8mb4_unicode_ci)) as jabatan,
                apl.id as log_id,
                apl.tanggal,
                apl.jam_masuk,
                apl.jam_pulang,
                apl.status,
                apl.status as log_status,
                apl.keterangan,
                apl.keterangan as log_keterangan,
                apl.nama_kantor_absen,
                apl.jarak_masuk_meter,
                apl.lat_masuk,
                apl.lng_masuk,
                apl.evaluasi,
                apl.tindak_lanjut,
                apl.evaluasi_oleh,
                apl.evaluasi_at,
                l.mode_lokasi as peg_mode,
                l.nama_kantor as peg_kantor,
                l.tanggal_mulai as peg_tgl_mulai,
                l.tanggal_selesai as peg_tgl_selesai,
                l.hari_aktif as peg_hari_aktif,
                l.jam_masuk_mulai as peg_jam_masuk_mulai,
                l.jam_masuk_batas as peg_jam_masuk_batas,
                l.jam_pulang_mulai as peg_jam_pulang_mulai,
                u.is_custom as unit_is_custom,
                u.nama_kantor as unit_kantor,
                u.jam_masuk_mulai as unit_jam_masuk_mulai,
                u.jam_masuk_batas as unit_jam_masuk_batas,
                u.jam_pulang_mulai as unit_jam_pulang_mulai
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
            LEFT JOIN `absen_pegawai_lokasi` l ON l.pegawai_id = p.id
            LEFT JOIN `absen_pegawai_lokasi_unit` u ON u.unit_tugas = {$unitColExpr}
            LEFT JOIN `absen_pegawai_log` apl ON apl.pegawai_id = p.id AND apl.tanggal = ?
            WHERE {$whereSql}
            GROUP BY p.id
            ORDER BY 
                CASE 
                    WHEN apl.status = 'Terlambat' THEN 1 
                    WHEN apl.status = 'Hadir' THEN 2 
                    ELSE 3 
                END,
                apl.jam_masuk ASC,
                p.nama ASC
        ", $params);

        $defaultKantor = $global['nama_kantor_default'] ?: 'Kampus Utama SIT Bina Insan Palu';
        $jamHarianMap = self::getAllJamHarianMap();
        foreach ($rows as &$r) {
            $r['status'] = $r['status'] ?? $r['log_status'] ?? null;
            $r['keterangan'] = $r['keterangan'] ?? $r['log_keterangan'] ?? null;
            $resolvedJam = self::resolvePegawaiJamForDate($r, $jamHarianMap[(int)$r['id']] ?? [], $global, $targetDate);
            $r['is_custom_jam_kerja'] = $resolvedJam['is_custom_jam_kerja'];
            $r['jam_kerja_label'] = $resolvedJam['jam_kerja_label'];
            $r['jam_masuk_batas_efektif'] = $resolvedJam['jam_masuk_batas'];
            $r['jam_pulang_mulai_efektif'] = $resolvedJam['jam_pulang_mulai'];

            $isCustomPeg = false;
            if (($r['peg_mode'] ?? '') === 'custom' && !empty($r['peg_kantor'])) {
                $sched = self::evaluateCustomSchedule($r['peg_tgl_mulai'] ?? null, $r['peg_tgl_selesai'] ?? null, $r['peg_hari_aktif'] ?? null);
                $isCustomPeg = $sched['is_active_today'];
            }
            if ($isCustomPeg) {
                $r['nama_kantor_efektif'] = $r['peg_kantor'];
            } elseif (!empty($r['unit_is_custom']) && !empty($r['unit_kantor'])) {
                $r['nama_kantor_efektif'] = $r['unit_kantor'];
            } else {
                $r['nama_kantor_efektif'] = $defaultKantor;
            }
        }
        unset($r);

        // Hitung statistik untuk tanggal terpilih (berdasarkan Penugasan Pegawai aktif & filter unit)
        $statsParams = [$targetDate];
        $statsUnitCond = self::getUnitFilterSql($unitColExpr, $statsParams, $filters['unit_tugas'] ?? null);
        $statsPersonalCond = (class_exists('Auth') && Auth::isPersonalScope())
            ? Auth::personalPegawaiSqlCondition('p.id', $statsParams)
            : '1=1';
        $allStatsRows = self::db()->findAll("
            SELECT p.id, apl.status, apl.jam_masuk, apl.jam_pulang
            FROM `pegawai` p
            INNER JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            LEFT JOIN `absen_pegawai_log` apl ON apl.pegawai_id = p.id AND apl.tanggal = ?
            WHERE p.is_active = 1 AND ({$statsUnitCond}) AND ({$statsPersonalCond})
            GROUP BY p.id
        ", $statsParams);

        $totalPegawai = count($allStatsRows);
        $totalHadir = 0;
        $totalTerlambat = 0;
        $totalPulang = 0;
        $totalIzinSakit = 0;
        $totalBelumAbsen = 0;

        foreach ($allStatsRows as $sr) {
            $st = $sr['status'] ?? '';
            if (!empty($sr['jam_masuk'])) {
                if ($st === 'Terlambat') {
                    $totalTerlambat++;
                } else {
                    $totalHadir++;
                }
                if (!empty($sr['jam_pulang'])) {
                    $totalPulang++;
                }
            } else {
                if (in_array($st, ['Izin', 'Sakit', 'Cuti', 'Alpha', 'Alpa', 'Dinas Luar'], true)) {
                    $totalIzinSakit++;
                } else {
                    $totalBelumAbsen++;
                }
            }
        }

        return [
            'date' => $targetDate,
            'tanggal' => $targetDate,
            'rows' => $rows,
            'logs' => $rows,
            'batasJamMasuk' => $jamBatas,
            'jamPulangMulai' => $jamPulang,
            'isSabtuKhusus' => !empty($globalJamTanggal['is_sabtu_khusus']),
            'stats' => [
                'totalPegawai' => $totalPegawai,
                'totalHadir' => $totalHadir,
                'totalTerlambat' => $totalTerlambat,
                'totalPulang' => $totalPulang,
                'totalIzinSakit' => $totalIzinSakit,
                'totalBelum' => $totalBelumAbsen,
                'totalBelumAbsen' => $totalBelumAbsen,
                'jamMasukBatas' => date('H:i', strtotime($jamBatas)) . ' WITA',
                'jamPulangMulai' => date('H:i', strtotime($jamPulang)) . ' WITA'
            ]
        ];
    }

    /**
     * Ambil unit tugas efektif seorang pegawai (prioritas dari Penugasan Pegawai aktif)
     */
    public static function getPegawaiUnit(int $pegawaiId): ?string
    {
        self::init();
        $row = self::db()->find("
            SELECT (mu.nama COLLATE utf8mb4_unicode_ci) as unit_tugas
            FROM `pegawai_penugasan` pp
            INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
            INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
            WHERE pp.pegawai_id = ? AND pp.status = 'Aktif'
            ORDER BY pp.id DESC
            LIMIT 1
        ", [$pegawaiId]);
        if (!empty($row['unit_tugas'])) {
            return $row['unit_tugas'];
        }
        $fallback = self::db()->find("SELECT NULLIF(TRIM(unit_tugas), '') as unit_tugas FROM `pegawai` WHERE id = ? LIMIT 1", [$pegawaiId]);
        return $fallback['unit_tugas'] ?? null;
    }

    /**
     * Update atau Insert (Upsert) Log Presensi Pegawai secara manual oleh Admin/Pengelola
     */
    public static function updateLogPresensi(array $data): bool
    {
        self::init();
        $pegawaiId = (int)($data['pegawai_id'] ?? 0);
        $tanggal = trim((string)($data['tanggal'] ?? ''));
        if (!$pegawaiId || empty($tanggal)) {
            return false;
        }

        $status = trim((string)($data['status'] ?? 'Hadir'));
        if (strcasecmp($status, 'Alpa') === 0) {
            $status = 'Alpha';
        }
        $validStatuses = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Alpha', 'Dinas Luar'];
        if (!in_array($status, $validStatuses, true)) {
            $status = 'Hadir';
        }

        $jamMasuk = !empty($data['jam_masuk']) ? self::normalizeTimeStr($data['jam_masuk'], '07:15:00') : null;
        $jamPulang = !empty($data['jam_pulang']) ? self::normalizeTimeStr($data['jam_pulang'], '15:00:00') : null;

        if (in_array($status, ['Izin', 'Sakit', 'Cuti', 'Alpha'], true)) {
            $jamMasuk = null;
            $jamPulang = null;
        } elseif ($status === 'Hadir' && empty($jamMasuk)) {
            $jamMasuk = '07:15:00';
        } elseif ($status === 'Terlambat' && empty($jamMasuk)) {
            $jamMasuk = '07:45:00';
        }

        $namaKantor = !empty($data['nama_kantor_absen']) ? trim((string)$data['nama_kantor_absen']) : null;
        $keterangan = !empty($data['keterangan']) ? trim((string)$data['keterangan']) : null;

        if ($status === 'Terlambat' && empty($keterangan) && !empty($jamMasuk)) {
            $menit = max(1, (int)round((strtotime($jamMasuk) - strtotime('07:30:00')) / 60));
            $keterangan = "Terlambat {$menit} Menit";
        } elseif ($status === 'Izin' && empty($keterangan)) {
            $keterangan = 'Izin Tidak Masuk';
        } elseif ($status === 'Sakit' && empty($keterangan)) {
            $keterangan = 'Sakit';
        } elseif ($status === 'Cuti' && empty($keterangan)) {
            $keterangan = 'Cuti';
        } elseif ($status === 'Alpha' && empty($keterangan)) {
            $keterangan = 'Tanpa Keterangan (Alpa)';
        } elseif ($status === 'Dinas Luar' && empty($keterangan)) {
            $keterangan = 'Dinas Luar';
        }

        $existing = self::db()->find(
            "SELECT id FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? LIMIT 1",
            [$pegawaiId, $tanggal]
        );

        if ($existing) {
            $sql = "UPDATE `absen_pegawai_log` SET 
                        `status` = ?, 
                        `jam_masuk` = ?, 
                        `jam_pulang` = ?, 
                        `keterangan` = ?,
                        `nama_kantor_absen` = COALESCE(?, `nama_kantor_absen`),
                        `updated_at` = NOW()
                    WHERE `id` = ?";
            self::db()->query($sql, [$status, $jamMasuk, $jamPulang, $keterangan, $namaKantor, $existing['id']]);
            return true;
        } else {
            $sql = "INSERT INTO `absen_pegawai_log` 
                        (`pegawai_id`, `tanggal`, `jam_masuk`, `jam_pulang`, `status`, `nama_kantor_absen`, `radius_saat_absen`, `keterangan`, `created_at`, `updated_at`)
                    VALUES 
                        (?, ?, ?, ?, ?, ?, 10, ?, NOW(), NOW())";
            self::db()->query($sql, [$pegawaiId, $tanggal, $jamMasuk, $jamPulang, $status, $namaKantor, $keterangan]);
            return true;
        }
    }

    /**
     * Hapus / Reset Log Presensi Pegawai pada tanggal tertentu (kembali ke Belum Absen)
     */
    public static function deleteLogPresensi(int $pegawaiId, string $tanggal): bool
    {
        self::init();
        self::db()->query(
            "DELETE FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ?",
            [$pegawaiId, $tanggal]
        );
        return true;
    }

    /**
     * Simpan Catatan Keterlambatan (Evaluasi & Tindak Lanjut)
     */
    public static function saveCatatanTerlambat(int $pegawaiId, string $tanggal, string $evaluasi, string $tindakLanjut, ?string $evaluator = null): bool
    {
        self::init();
        if (!$pegawaiId || empty($tanggal)) {
            return false;
        }

        $existing = self::db()->find(
            "SELECT id FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? LIMIT 1",
            [$pegawaiId, $tanggal]
        );

        if ($existing) {
            $sql = "UPDATE `absen_pegawai_log` SET 
                        `evaluasi` = ?, 
                        `tindak_lanjut` = ?, 
                        `evaluasi_oleh` = ?, 
                        `evaluasi_at` = NOW(),
                        `updated_at` = NOW()
                    WHERE `id` = ?";
            self::db()->query($sql, [$evaluasi, $tindakLanjut, $evaluator, $existing['id']]);
            return true;
        } else {
            // Jika belum ada log presensi, buat log baru dengan status Terlambat
            $sql = "INSERT INTO `absen_pegawai_log` 
                        (`pegawai_id`, `tanggal`, `status`, `radius_saat_absen`, `evaluasi`, `tindak_lanjut`, `evaluasi_oleh`, `evaluasi_at`, `created_at`, `updated_at`)
                    VALUES 
                        (?, ?, 'Terlambat', 10, ?, ?, ?, NOW(), NOW(), NOW())";
            self::db()->query($sql, [$pegawaiId, $tanggal, $evaluasi, $tindakLanjut, $evaluator]);
            return true;
        }
    }

    /**
     * Hapus / Reset Catatan Keterlambatan
     */
    public static function deleteCatatanTerlambat(int $pegawaiId, string $tanggal): bool
    {
        self::init();
        self::db()->query(
            "UPDATE `absen_pegawai_log` SET `evaluasi` = NULL, `tindak_lanjut` = NULL, `evaluasi_oleh` = NULL, `evaluasi_at` = NULL, `updated_at` = NOW() WHERE `pegawai_id` = ? AND `tanggal` = ?",
            [$pegawaiId, $tanggal]
        );
        return true;
    }

    /**
     * =========================================================================
     * PENGATURAN HARI LIBUR (SELAIN MINGGU) & HARI KERJA EFEKTIF
     * Digunakan bersama oleh Modul Absen Pegawai, Jurnal Staff, dan WA Reminder
     * =========================================================================
     */

    public static function ensureLiburTable(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $pdo = self::db()->getConnection();
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `absen_pegawai_libur` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `tanggal` DATE NOT NULL,
                    `nama_libur` VARCHAR(150) NOT NULL,
                    `jenis` ENUM('nasional', 'cuti_bersama', 'yayasan', 'lainnya') NOT NULL DEFAULT 'nasional',
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `created_by` INT(11) DEFAULT NULL,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_absen_libur_tanggal` (`tanggal`),
                    KEY `idx_absen_libur_jenis` (`jenis`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } catch (Throwable $e) {
            error_log('Error ensureLiburTable: ' . $e->getMessage());
        }
    }

    /**
     * Ambil daftar hari libur tersimpan (filter opsional berdasarkan tahun atau rentang tanggal)
     */
    public static function getLiburList(?int $tahun = null, ?string $startDate = null, ?string $endDate = null): array
    {
        self::ensureLiburTable();

        $where = ['1=1'];
        $params = [];

        if ($startDate !== null && $startDate !== '') {
            $where[] = '`tanggal` >= ?';
            $params[] = $startDate;
        }
        if ($endDate !== null && $endDate !== '') {
            $where[] = '`tanggal` <= ?';
            $params[] = $endDate;
        }
        if ($tahun !== null && $tahun > 0 && $startDate === null && $endDate === null) {
            $where[] = 'YEAR(`tanggal`) = ?';
            $params[] = $tahun;
        }

        $order = ($startDate !== null || $endDate !== null) ? 'ASC' : 'DESC';
        $whereSql = implode(' AND ', $where);

        return self::db()->findAll(
            "SELECT * FROM `absen_pegawai_libur` WHERE {$whereSql} ORDER BY `tanggal` {$order}",
            $params
        );
    }

    /**
     * Ambil peta hari libur ['Y-m-d' => row] dalam rentang tanggal untuk pencarian O(1)
     */
    public static function getLiburMap(string $startDate, string $endDate): array
    {
        self::ensureLiburTable();
        $rows = self::getLiburList(null, $startDate, $endDate);
        $map = [];
        foreach ($rows as $row) {
            if (!empty($row['tanggal'])) {
                $map[(string)$row['tanggal']] = $row;
            }
        }
        return $map;
    }

    /**
     * Cek apakah tanggal tertentu adalah hari libur (Hari Minggu atau Hari Libur Terdaftar)
     */
    public static function getLiburInfoForDate(string $tanggal): ?array
    {
        $tanggal = trim($tanggal);
        $ts = strtotime($tanggal);
        if ($ts === false) {
            return null;
        }
        $normDate = date('Y-m-d', $ts);
        $dayOfWeek = (int)date('N', $ts);

        self::ensureLiburTable();
        $custom = self::db()->find(
            "SELECT * FROM `absen_pegawai_libur` WHERE `tanggal` = ? LIMIT 1",
            [$normDate]
        );

        if ($custom) {
            return [
                'is_libur'        => true,
                'is_sunday'       => ($dayOfWeek === 7),
                'is_custom_libur' => true,
                'nama_libur'      => (string)$custom['nama_libur'],
                'jenis'           => (string)($custom['jenis'] ?? 'nasional'),
                'keterangan'      => (string)($custom['keterangan'] ?? ''),
                'tanggal'         => $normDate,
            ];
        }

        if ($dayOfWeek === 7) {
            return [
                'is_libur'        => true,
                'is_sunday'       => true,
                'is_custom_libur' => false,
                'nama_libur'      => 'Hari Minggu',
                'jenis'           => 'mingguan',
                'keterangan'      => 'Hari libur rutin mingguan',
                'tanggal'         => $normDate,
            ];
        }

        return null;
    }

    public static function isHariLibur(string $tanggal): bool
    {
        return self::getLiburInfoForDate($tanggal) !== null;
    }

    /**
     * Hitung rincian hari kerja efektif dalam rentang tanggal (mengecualikan Minggu & tanggal libur terdaftar)
     * Parameter $liburMap opsional memudahkan pengujian murni maupun pemanggilan berulang.
     */
    public static function hitungHariKerjaRange(string $startDate, string $endDate, ?array $liburMap = null): array
    {
        $startTs = strtotime($startDate);
        $endTs = strtotime($endDate);
        if ($startTs === false || $endTs === false || $startTs > $endTs) {
            return [
                'jumlah_hari_kerja'   => 0,
                'jumlah_minggu'       => 0,
                'jumlah_libur_khusus' => 0,
                'libur_dates'         => [],
                'working_dates'       => [],
            ];
        }

        if ($liburMap === null) {
            $liburMap = self::getLiburMap(date('Y-m-d', $startTs), date('Y-m-d', $endTs));
        }

        $jumlahHariKerja = 0;
        $jumlahMinggu = 0;
        $jumlahLiburKhusus = 0;
        $liburDates = [];
        $workingDates = [];

        $curTs = $startTs;
        while ($curTs <= $endTs) {
            $curDate = date('Y-m-d', $curTs);
            $dayOfWeek = (int)date('N', $curTs);

            if ($dayOfWeek === 7) {
                $jumlahMinggu++;
            } elseif (isset($liburMap[$curDate])) {
                $jumlahLiburKhusus++;
                $liburDates[$curDate] = $liburMap[$curDate];
            } else {
                $jumlahHariKerja++;
                $workingDates[] = $curDate;
            }

            $curTs = strtotime('+1 day', $curTs);
        }

        return [
            'jumlah_hari_kerja'   => $jumlahHariKerja,
            'jumlah_minggu'       => $jumlahMinggu,
            'jumlah_libur_khusus' => $jumlahLiburKhusus,
            'libur_dates'         => $liburDates,
            'working_dates'       => $workingDates,
        ];
    }

    /**
     * Simpan tanggal libur (tunggal atau rentang, otomatis melewati hari Minggu)
     */
    public static function saveLibur(
        string $tanggalMulai,
        ?string $tanggalSelesai,
        string $namaLibur,
        string $jenis = 'nasional',
        ?string $keterangan = null,
        ?int $userId = null
    ): array {
        self::ensureLiburTable();

        $tanggalMulai = trim($tanggalMulai);
        $tanggalSelesai = ($tanggalSelesai !== null && trim($tanggalSelesai) !== '') ? trim($tanggalSelesai) : $tanggalMulai;
        $namaLibur = trim($namaLibur);
        $jenis = in_array($jenis, ['nasional', 'cuti_bersama', 'yayasan', 'lainnya'], true) ? $jenis : 'nasional';
        $keterangan = ($keterangan !== null && trim($keterangan) !== '') ? trim($keterangan) : null;

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            throw new Exception('Format tanggal libur tidak valid (harus YYYY-MM-DD).');
        }
        if ($namaLibur === '') {
            throw new Exception('Nama hari libur wajib diisi.');
        }

        $startTs = strtotime($tanggalMulai);
        $endTs = strtotime($tanggalSelesai);
        if ($startTs === false || $endTs === false || $endTs < $startTs) {
            throw new Exception('Tanggal selesai libur tidak boleh lebih kecil dari tanggal mulai.');
        }

        $daysDiff = (int)floor(($endTs - $startTs) / 86400) + 1;
        if ($daysDiff > 90) {
            throw new Exception('Rentang pengisian hari libur sekaligus maksimal 90 hari.');
        }

        $saved = 0;
        $skippedSunday = 0;
        $curTs = $startTs;

        while ($curTs <= $endTs) {
            $curDate = date('Y-m-d', $curTs);
            if ((int)date('N', $curTs) === 7) {
                $skippedSunday++;
            } else {
                self::db()->query("
                    INSERT INTO `absen_pegawai_libur` (`tanggal`, `nama_libur`, `jenis`, `keterangan`, `created_by`)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        `nama_libur` = VALUES(`nama_libur`),
                        `jenis`      = VALUES(`jenis`),
                        `keterangan` = VALUES(`keterangan`),
                        `created_by` = VALUES(`created_by`),
                        `updated_at` = NOW()
                ", [$curDate, $namaLibur, $jenis, $keterangan, $userId]);
                $saved++;
            }
            $curTs = strtotime('+1 day', $curTs);
        }

        if ($saved === 0 && $skippedSunday > 0) {
            throw new Exception('Tanggal yang dipilih adalah hari Minggu. Hari Minggu sudah otomatis tidak dihitung sebagai hari kerja.');
        }

        return [
            'saved'          => $saved,
            'skipped_sunday' => $skippedSunday,
        ];
    }

    /**
     * Hapus satu entri hari libur berdasarkan ID
     */
    public static function deleteLibur(int $id): bool
    {
        self::ensureLiburTable();
        self::db()->query("DELETE FROM `absen_pegawai_libur` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * Ambil peta nomor urut custom pegawai per unit [unit_tugas => [pegawai_id => nomor_urut]]
     */
    public static function getUrutanUnitMap(): array
    {
        self::init();
        $rows = self::db()->findAll("SELECT unit_tugas, pegawai_id, nomor_urut FROM `absen_pegawai_urutan_unit`");
        $map = [];
        foreach ($rows as $r) {
            $u = trim((string)($r['unit_tugas'] ?? ''));
            $pid = (int)($r['pegawai_id'] ?? 0);
            $urut = (int)($r['nomor_urut'] ?? 0);
            if ($u !== '' && $pid > 0 && $urut > 0) {
                $map[$u][$pid] = $urut;
            }
        }
        return $map;
    }

    /**
     * Simpan nomor urut custom pegawai untuk satu unit tugas
     */
    public static function saveUrutanUnit(string $unitTugas, array $urutanMap): bool
    {
        self::init();
        $unitTugas = trim($unitTugas);
        if ($unitTugas === '') {
            throw new Exception('Unit tugas wajib dipilih.');
        }

        $pdo = self::db()->getConnection();
        $pdo->beginTransaction();
        try {
            $delStmt = $pdo->prepare("DELETE FROM `absen_pegawai_urutan_unit` WHERE `unit_tugas` = ?");
            $delStmt->execute([$unitTugas]);

            $insStmt = $pdo->prepare("
                INSERT INTO `absen_pegawai_urutan_unit` (`unit_tugas`, `pegawai_id`, `nomor_urut`)
                VALUES (?, ?, ?)
            ");
            foreach ($urutanMap as $pid => $urut) {
                $pidInt = (int)$pid;
                $urutInt = (int)$urut;
                if ($pidInt > 0 && $urutInt > 0) {
                    $insStmt->execute([$unitTugas, $pidInt, $urutInt]);
                }
            }
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // PENGAJUAN PERBAIKAN ABSEN (PORTAL GURU MOBILE -> APPROVE DASHBOARD)
    // =========================================================================

    public static function getJenisPerbaikanLabel(string $jenis): string
    {
        return match ($jenis) {
            'absen_masuk'      => 'Perbaikan Jam Masuk',
            'absen_pulang'     => 'Perbaikan Jam Pulang',
            'masuk_dan_pulang' => 'Perbaikan Masuk & Pulang',
            'ubah_status'      => 'Ubah Status Kehadiran',
            default            => 'Perbaikan Absen',
        };
    }

    public static function formatTanggalIndoSingkat(?string $tanggal): string
    {
        if (!$tanggal) return '-';
        $ts = strtotime($tanggal);
        if ($ts === false) return $tanggal;
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        return date('d', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    }

    /**
     * Ambil catatan presensi pegawai pada tanggal tertentu (untuk preview di form mobile)
     */
    public static function getLogByPegawaiAndDate(int $pegawaiId, string $tanggal): ?array
    {
        self::init();
        if ($pegawaiId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            return null;
        }
        $row = self::db()->find(
            "SELECT id, pegawai_id, tanggal, jam_masuk, jam_pulang, status, keterangan
             FROM `absen_pegawai_log`
             WHERE pegawai_id = ? AND tanggal = ?
             LIMIT 1",
            [$pegawaiId, $tanggal]
        );
        return $row ?: null;
    }

    /**
     * Ajukan perbaikan absen dari Portal Guru Mobile
     */
    public static function submitPerbaikanAbsen(
        int $pegawaiId,
        ?int $userId,
        array $data,
        ?array $buktiFile = null
    ): array {
        self::init();

        if ($pegawaiId <= 0) {
            throw new InvalidArgumentException('Identitas pegawai tidak ditemukan.');
        }

        $tanggal = trim((string)($data['tanggal'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            throw new InvalidArgumentException('Tanggal absen tidak valid.');
        }
        if ($tanggal > date('Y-m-d')) {
            throw new InvalidArgumentException('Tanggal perbaikan absen tidak boleh melebihi hari ini.');
        }

        $jenis = trim((string)($data['jenis_perbaikan'] ?? 'masuk_dan_pulang'));
        if (!in_array($jenis, ['absen_masuk', 'absen_pulang', 'masuk_dan_pulang', 'ubah_status'], true)) {
            $jenis = 'masuk_dan_pulang';
        }

        $statusUsulan = trim((string)($data['status_usulan'] ?? 'Hadir'));
        $validStatuses = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Dinas Luar'];
        if (!in_array($statusUsulan, $validStatuses, true)) {
            $statusUsulan = 'Hadir';
        }
        if ($jenis !== 'ubah_status' && in_array($statusUsulan, ['Izin', 'Sakit', 'Cuti'], true)) {
            $statusUsulan = 'Hadir';
        }

        $jamMasukRaw  = trim((string)($data['jam_masuk_usulan'] ?? ''));
        $jamPulangRaw = trim((string)($data['jam_pulang_usulan'] ?? ''));
        $jamMasuk  = $jamMasukRaw !== '' ? self::normalizeTimeStr($jamMasukRaw, '07:15:00') : null;
        $jamPulang = $jamPulangRaw !== '' ? self::normalizeTimeStr($jamPulangRaw, '15:00:00') : null;

        if ($jenis === 'absen_masuk' && !$jamMasuk) {
            throw new InvalidArgumentException('Jam masuk usulan wajib diisi.');
        }
        if ($jenis === 'absen_pulang' && !$jamPulang) {
            throw new InvalidArgumentException('Jam pulang usulan wajib diisi.');
        }
        if ($jenis === 'masuk_dan_pulang' && (!$jamMasuk || !$jamPulang)) {
            throw new InvalidArgumentException('Jam masuk dan jam pulang usulan wajib diisi.');
        }
        if ($jenis === 'ubah_status' && in_array($statusUsulan, ['Izin', 'Sakit', 'Cuti'], true)) {
            $jamMasuk = null;
            $jamPulang = null;
        }

        $alasan = trim((string)($data['alasan'] ?? ''));
        if (mb_strlen($alasan) < 5) {
            throw new InvalidArgumentException('Mohon jelaskan alasan perbaikan absen minimal 5 karakter.');
        }

        // Cegah duplikasi pengajuan pending di tanggal yang sama
        $dup = self::db()->find(
            "SELECT id FROM `absen_pegawai_perbaikan`
             WHERE pegawai_id = ? AND tanggal = ? AND status = 'pending'
             LIMIT 1",
            [$pegawaiId, $tanggal]
        );
        if ($dup) {
            throw new InvalidArgumentException('Anda masih memiliki pengajuan perbaikan absen yang menunggu persetujuan untuk tanggal ' . self::formatTanggalIndoSingkat($tanggal) . '.');
        }

        // Upload bukti foto opsional (validasi MIME asli + anti-polyglot)
        $buktiPath = null;
        if (is_array($buktiFile) && !empty($buktiFile['tmp_name']) && (int)($buktiFile['error'] ?? 1) === UPLOAD_ERR_OK) {
            if (class_exists('SecurityHelper')) {
                $chk = SecurityHelper::validateUploadedFile($buktiFile, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], 5 * 1024 * 1024);
                if (empty($chk['ok'])) {
                    throw new InvalidArgumentException($chk['message'] ?? 'File bukti tidak valid.');
                }
                $ext = $chk['ext'];
            } else {
                $ext = strtolower(pathinfo((string)$buktiFile['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                    throw new InvalidArgumentException('Format bukti pendukung harus JPG, PNG, WEBP, atau PDF.');
                }
                if ((int)($buktiFile['size'] ?? 0) > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Ukuran file bukti maksimal 5 MB.');
                }
            }
            $dir = BASE_PATH . '/public/uploads/perbaikan_absen/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $fname = 'perbaikan_' . $pegawaiId . '_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($buktiFile['tmp_name'], $dir . $fname)) {
                $buktiPath = '/public/uploads/perbaikan_absen/' . $fname;
            }
        }

        // Resolve user_id jika kosong
        if (!$userId || $userId <= 0) {
            $uRow = self::db()->find("SELECT id FROM `users` WHERE pegawai_id = ? AND is_active = 1 LIMIT 1", [$pegawaiId]);
            $userId = $uRow ? (int)$uRow['id'] : null;
        }

        // Snapshot absen lama pada tanggal tsb
        $existingLog = self::getLogByPegawaiAndDate($pegawaiId, $tanggal);
        $dataLamaJson = $existingLog ? json_encode([
            'status'     => $existingLog['status'] ?? null,
            'jam_masuk'  => $existingLog['jam_masuk'] ?? null,
            'jam_pulang' => $existingLog['jam_pulang'] ?? null,
            'keterangan' => $existingLog['keterangan'] ?? null,
        ], JSON_UNESCAPED_UNICODE) : null;

        $newId = (int)self::db()->insert('absen_pegawai_perbaikan', [
            'pegawai_id'        => $pegawaiId,
            'user_id'           => $userId,
            'tanggal'           => $tanggal,
            'jenis_perbaikan'   => $jenis,
            'status_usulan'     => $statusUsulan,
            'jam_masuk_usulan'  => $jamMasuk,
            'jam_pulang_usulan' => $jamPulang,
            'alasan'            => $alasan,
            'bukti_file'        => $buktiPath,
            'data_lama_json'    => $dataLamaJson,
            'status'            => 'pending',
        ]);

        // Kirim notifikasi ke Admin / Approver Absen Pegawai agar tersimpan di Lonceng (Web & Mobile) + Web Push
        try {
            $peg = self::db()->find("SELECT nama, gelar, unit_tugas FROM `pegawai` WHERE id = ? LIMIT 1", [$pegawaiId]);
            $pegNama = trim(($peg['nama'] ?? 'Pegawai') . (!empty($peg['gelar']) ? ', ' . $peg['gelar'] : ''));
            $pegUnit = trim((string)($peg['unit_tugas'] ?? ''));

            if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';

                // Kumpulkan unit aktif pegawai dari penugasan SK (fallback pegawai.unit_tugas)
                $pegUnitsNorm = [];
                try {
                    $penMap = PusatNotifikasiModel::getActivePenugasanMap($pegawaiId);
                    $pegUnitsNorm = $penMap[$pegawaiId]['units'] ?? [];
                } catch (Throwable $e) {}
                if (empty($pegUnitsNorm) && $pegUnit !== '') {
                    $pegUnitsNorm = PusatNotifikasiModel::parseUnitsList($pegUnit);
                }

                $approverRows = self::db()->findAll("
                    SELECT DISTINCT u.id, u.pegawai_id, u.allowed_jenjang,
                           r.slug AS role_slug, r.allowed_jenjang AS role_allowed_jenjang
                    FROM `users` u
                    INNER JOIN `user_roles` ur ON ur.user_id = u.id
                    INNER JOIN `roles` r ON r.id = ur.role_id
                    LEFT JOIN `role_permissions` rp ON rp.role_id = ur.role_id
                    LEFT JOIN `permissions` p ON p.id = rp.permission_id
                    WHERE u.is_active = 1
                      AND (
                          LOWER(r.slug) IN ('super_admin', 'super-admin', 'admin')
                          OR p.slug IN ('absen_pegawai.approve', 'absen_pegawai.update')
                      )
                      AND (u.jenis_otorisasi IS NULL OR u.jenis_otorisasi <> 'personal')
                ");

                $allApproverIds = [];
                $otherApproverIds = [];
                $approverPegawaiIds = [];
                foreach ($approverRows as $ar) {
                    $uid = (int)($ar['id'] ?? 0);
                    if ($uid <= 0) {
                        continue;
                    }
                    $rSlug = strtolower(trim((string)($ar['role_slug'] ?? '')));
                    $isSuper = in_array($rSlug, ['super_admin', 'super-admin'], true);

                    if (!$isSuper && !empty($pegUnitsNorm) && !in_array('YAYASAN', $pegUnitsNorm, true)) {
                        $allowedStr = trim((string)($ar['allowed_jenjang'] ?? ''));
                        if ($allowedStr === '') {
                            $allowedStr = trim((string)($ar['role_allowed_jenjang'] ?? ''));
                        }
                        if ($allowedStr !== '' && strtoupper($allowedStr) !== 'ALL') {
                            $allowedUnits = PusatNotifikasiModel::parseUnitsList($allowedStr);
                            if (!empty($allowedUnits) && !in_array('ALL', $allowedUnits, true) && empty(array_intersect($allowedUnits, $pegUnitsNorm))) {
                                continue;
                            }
                        }
                    }

                    $allApproverIds[$uid] = true;
                    if ($uid !== (int)$userId) {
                        $otherApproverIds[$uid] = true;
                    }
                    if (!empty($ar['pegawai_id'])) {
                        $approverPegawaiIds[(int)$ar['pegawai_id']] = true;
                    }
                }

                $targetApproverUserIds = !empty($otherApproverIds) ? array_keys($otherApproverIds) : array_keys($allApproverIds);
                if (!empty($targetApproverUserIds)) {
                    $tglLabel = self::formatTanggalIndoSingkat($tanggal);
                    $jenisLabel = self::getJenisPerbaikanLabel($jenis);
                    $unitLabel = !empty($pegUnitsNorm) ? implode('/', $pegUnitsNorm) : $pegUnit;
                    PusatNotifikasiModel::sendPersonalNotification($targetApproverUserIds, array_keys($approverPegawaiIds), [
                        'judul'            => '📝 Pengajuan Perbaikan Absen Baru',
                        'pesan'            => "{$pegNama}" . ($unitLabel ? " ({$unitLabel})" : '') . " mengajukan {$jenisLabel} untuk tanggal {$tglLabel}. Alasan: {$alasan}",
                        'link_url'         => '/kelola-absen-pegawai?tab=perbaikan',
                        'link_label'       => 'Lihat & Proses Perbaikan',
                        'prioritas'        => 'warning',
                        'target_platform'  => 'both',
                        'topic'            => 'perbaikan_absen_baru',
                        'unit'             => !empty($pegUnitsNorm) ? implode(',', $pegUnitsNorm) : $pegUnit,
                        'notify_admins'    => true,
                        'admin_perm_slugs' => ['absen_pegawai.approve', 'absen_pegawai.update'],
                        'created_by'       => $userId,
                        'created_by_name'  => $pegNama,
                    ]);
                }
            }
        } catch (Throwable $e) {
            error_log('submitPerbaikanAbsen notify approver error: ' . $e->getMessage());
        }

        return [
            'id'      => $newId,
            'tanggal' => $tanggal,
            'status'  => 'pending',
        ];
    }

    /**
     * Riwayat pengajuan perbaikan absen milik 1 pegawai (Portal Guru Mobile)
     */
    public static function getPerbaikanByPegawai(int $pegawaiId, int $limit = 30): array
    {
        self::init();
        if ($pegawaiId <= 0) return [];
        $rows = self::db()->findAll("
            SELECT *
            FROM `absen_pegawai_perbaikan`
            WHERE pegawai_id = ?
            ORDER BY id DESC
            LIMIT {$limit}
        ", [$pegawaiId]);

        foreach ($rows as &$r) {
            $r['jenis_label'] = self::getJenisPerbaikanLabel((string)$r['jenis_perbaikan']);
            $r['tanggal_indo'] = self::formatTanggalIndoSingkat((string)$r['tanggal']);
            $r['data_lama'] = !empty($r['data_lama_json']) ? (json_decode((string)$r['data_lama_json'], true) ?: []) : [];
        }
        unset($r);
        return $rows;
    }

    /**
     * Daftar pengajuan perbaikan absen untuk Dashboard & Tab Perbaikan di Kelola Absen Pegawai
     */
    public static function getPerbaikanList(array $filters = [], int $limit = 100): array
    {
        self::init();
        $where = ['1=1'];
        $params = [];

        $status = trim((string)($filters['status'] ?? ''));
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where[] = 'pr.status = ?';
            $params[] = $status;
        }

        $reqUnit = trim((string)($filters['unit_tugas'] ?? ''));
        $unitSql = self::getUnitFilterSql('p.unit_tugas', $params, $reqUnit !== '' ? $reqUnit : null);
        if ($unitSql !== '') {
            $where[] = $unitSql;
        }

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $where[] = '(p.nama LIKE ? OR p.niy LIKE ? OR p.unit_tugas LIKE ? OR pr.alasan LIKE ?)';
            $params = array_merge($params, [$term, $term, $term, $term]);
        }

        $rows = self::db()->findAll("
            SELECT pr.*,
                   p.nama AS nama_pegawai,
                   p.gelar,
                   p.niy,
                   p.unit_tugas,
                   p.jabatan,
                   p.foto,
                   al.status AS log_status_sekarang,
                   al.jam_masuk AS log_jam_masuk_sekarang,
                   al.jam_pulang AS log_jam_pulang_sekarang
            FROM `absen_pegawai_perbaikan` pr
            INNER JOIN `pegawai` p ON p.id = pr.pegawai_id
            LEFT JOIN `absen_pegawai_log` al ON al.pegawai_id = pr.pegawai_id AND al.tanggal = pr.tanggal
            WHERE " . implode(' AND ', $where) . "
            ORDER BY CASE WHEN pr.status = 'pending' THEN 0 ELSE 1 END ASC, pr.id DESC
            LIMIT {$limit}
        ", $params);

        foreach ($rows as &$r) {
            $r['nama_lengkap'] = trim(($r['nama_pegawai'] ?? '-') . (!empty($r['gelar']) ? ', ' . $r['gelar'] : ''));
            $r['jenis_label']  = self::getJenisPerbaikanLabel((string)$r['jenis_perbaikan']);
            $r['tanggal_indo'] = self::formatTanggalIndoSingkat((string)$r['tanggal']);
            $r['data_lama']    = !empty($r['data_lama_json']) ? (json_decode((string)$r['data_lama_json'], true) ?: []) : [];
        }
        unset($r);
        return $rows;
    }

    public static function countPendingPerbaikan(?string $requestedUnit = null): int
    {
        self::init();
        $where = ["pr.status = 'pending'"];
        $params = [];
        $unitSql = self::getUnitFilterSql('p.unit_tugas', $params, $requestedUnit);
        if ($unitSql !== '') {
            $where[] = $unitSql;
        }
        $row = self::db()->find("
            SELECT COUNT(*) AS c
            FROM `absen_pegawai_perbaikan` pr
            INNER JOIN `pegawai` p ON p.id = pr.pegawai_id
            WHERE " . implode(' AND ', $where),
            $params
        );
        return (int)($row['c'] ?? 0);
    }

    /**
     * Ambil pengajuan perbaikan absen pending untuk banner notifikasi di Dashboard Utama
     */
    public static function getPendingPerbaikanForDashboard(int $limit = 12): array
    {
        return self::getPerbaikanList(['status' => 'pending'], $limit);
    }

    /**
     * Proses Approve / Tolak Pengajuan Perbaikan Absen:
     * - Jika Approved: otomatis memperbarui data absensi di `absen_pegawai_log`
     * - Otomatis mengirim notifikasi real-time ke Portal Guru Mobile pemohon
     */
    public static function reviewPerbaikanAbsen(
        int $id,
        string $decision,
        ?string $catatanAdmin = null,
        ?int $reviewerId = null,
        ?string $reviewerName = null
    ): array {
        self::init();
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Keputusan review tidak valid.');
        }

        $row = self::db()->find("
            SELECT pr.*, p.nama AS nama_pegawai, p.gelar, p.email AS pegawai_email, p.unit_tugas
            FROM `absen_pegawai_perbaikan` pr
            INNER JOIN `pegawai` p ON p.id = pr.pegawai_id
            WHERE pr.id = ?
            LIMIT 1
        ", [$id]);

        if (!$row) {
            throw new RuntimeException('Data pengajuan perbaikan absen tidak ditemukan.');
        }
        if (($row['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya (' . strtoupper((string)$row['status']) . ').');
        }

        // Validasi akses unit approver (jika bukan global)
        $effUnit = self::getEffectiveUserUnit();
        if ($effUnit && !empty($row['unit_tugas'])) {
            $pegUnit = (string)$row['unit_tugas'];
            if (stripos($pegUnit, $effUnit) === false && stripos($effUnit, $pegUnit) === false) {
                throw new RuntimeException('Anda tidak memiliki kewenangan menyetujui pengajuan dari unit ' . $pegUnit . '.');
            }
        }

        $reviewerName = trim((string)$reviewerName) ?: 'Admin / Pimpinan';
        $catatanClean = trim((string)$catatanAdmin) ?: null;
        $pegawaiId = (int)$row['pegawai_id'];
        $tanggal = (string)$row['tanggal'];
        $jenis = (string)$row['jenis_perbaikan'];

        // Jika disetujui -> perbarui log presensi pegawai secara otomatis!
        if ($decision === 'approved') {
            $existingLog = self::getLogByPegawaiAndDate($pegawaiId, $tanggal);
            $jamMasukFinal  = $existingLog['jam_masuk'] ?? null;
            $jamPulangFinal = $existingLog['jam_pulang'] ?? null;
            $statusFinal    = (string)($row['status_usulan'] ?: 'Hadir');

            if ($jenis === 'absen_masuk') {
                $jamMasukFinal = $row['jam_masuk_usulan'] ?: $jamMasukFinal ?: '07:15:00';
                // Jika sebelumnya Alpha/kosong, jadikan Hadir (atau Terlambat sesuai batas jam)
                $statusFinal = $row['status_usulan'] ?: 'Hadir';
            } elseif ($jenis === 'absen_pulang') {
                $jamPulangFinal = $row['jam_pulang_usulan'] ?: $jamPulangFinal ?: '15:00:00';
                if (!empty($existingLog['status']) && in_array($existingLog['status'], ['Hadir', 'Terlambat', 'Dinas Luar'], true)) {
                    $statusFinal = (string)$existingLog['status'];
                }
                if (empty($jamMasukFinal)) {
                    $jamMasukFinal = '07:15:00';
                }
            } elseif ($jenis === 'masuk_dan_pulang') {
                $jamMasukFinal  = $row['jam_masuk_usulan'] ?: '07:15:00';
                $jamPulangFinal = $row['jam_pulang_usulan'] ?: '15:00:00';
            } elseif ($jenis === 'ubah_status') {
                $statusFinal = (string)($row['status_usulan'] ?: 'Hadir');
                if (in_array($statusFinal, ['Izin', 'Sakit', 'Cuti'], true)) {
                    $jamMasukFinal = null;
                    $jamPulangFinal = null;
                } else {
                    if (!empty($row['jam_masuk_usulan'])) $jamMasukFinal = $row['jam_masuk_usulan'];
                    if (!empty($row['jam_pulang_usulan'])) $jamPulangFinal = $row['jam_pulang_usulan'];
                }
            }

            $ketBaru = 'Perbaikan absen disetujui (' . self::getJenisPerbaikanLabel($jenis) . '): ' . mb_substr((string)$row['alasan'], 0, 160);
            self::updateLogPresensi([
                'pegawai_id' => $pegawaiId,
                'tanggal'    => $tanggal,
                'status'     => $statusFinal,
                'jam_masuk'  => $jamMasukFinal,
                'jam_pulang' => $jamPulangFinal,
                'keterangan' => $ketBaru,
            ]);
        }

        // Update status pengajuan
        self::db()->query("
            UPDATE `absen_pegawai_perbaikan`
            SET status = ?, catatan_admin = ?, reviewed_by = ?, reviewed_by_name = ?, reviewed_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ", [$decision, $catatanClean, $reviewerId, $reviewerName, $id]);

        // Cari seluruh user_id target untuk notifikasi balik ke Lonceng Web & Portal Guru Mobile
        $targetUserIds = [];
        if (!empty($row['user_id'])) {
            $targetUserIds[] = (int)$row['user_id'];
        }

        // Kirim Notifikasi Otomatis ke Lonceng Web & Portal Guru Mobile pemohon!
        $notifSent = false;
        $notifId = 0;
        try {
            if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                $resolvedUids = PusatNotifikasiModel::resolveUserIdsForPegawaiIds([$pegawaiId]);
                foreach ($resolvedUids as $uid) {
                    if ($uid > 0 && !in_array($uid, $targetUserIds, true)) {
                        $targetUserIds[] = $uid;
                    }
                }

                if (!empty($targetUserIds) || $pegawaiId > 0) {
                    $tglLabel = self::formatTanggalIndoSingkat($tanggal);
                    $jenisLabel = self::getJenisPerbaikanLabel($jenis);

                    if ($decision === 'approved') {
                        $judulNotif = '✅ Pengajuan Perbaikan Absen Disetujui';
                        $pesanNotif = "Pengajuan perbaikan absen Anda untuk tanggal {$tglLabel} ({$jenisLabel}) telah disetujui oleh {$reviewerName}. Data kehadiran Anda telah diperbarui secara otomatis.";
                        if ($catatanClean) {
                            $pesanNotif .= "\nCatatan: {$catatanClean}";
                        }
                        $prioNotif = 'success';
                    } else {
                        $judulNotif = '❌ Pengajuan Perbaikan Absen Ditolak';
                        $pesanNotif = "Pengajuan perbaikan absen Anda untuk tanggal {$tglLabel} ({$jenisLabel}) ditolak oleh {$reviewerName}.";
                        if ($catatanClean) {
                            $pesanNotif .= "\nAlasan: {$catatanClean}";
                        }
                        $prioNotif = 'warning';
                    }

                    $nRes = PusatNotifikasiModel::sendPersonalNotification($targetUserIds, [$pegawaiId], [
                        'judul'           => $judulNotif,
                        'pesan'           => $pesanNotif,
                        'link_url'        => '/mobile/perbaikan-absen',
                        'link_label'      => 'Lihat Status Perbaikan',
                        'prioritas'       => $prioNotif,
                        'target_platform' => 'both',
                        'topic'           => 'perbaikan_absen_' . $decision,
                        'created_by'      => $reviewerId,
                        'created_by_name' => $reviewerName,
                    ]);
                    $notifId = (int)($nRes['notif_id'] ?? 0);
                    $notifSent = $notifId > 0 || !empty($nRes['push_sent']);
                }
            }
        } catch (Throwable $e) {
            error_log('reviewPerbaikanAbsen send notif error: ' . $e->getMessage());
        }

        $pegNama = trim(($row['nama_pegawai'] ?? 'Pegawai') . (!empty($row['gelar']) ? ', ' . $row['gelar'] : ''));
        return [
            'success'      => true,
            'id'           => $id,
            'decision'     => $decision,
            'pegawai_nama' => $pegNama,
            'tanggal'      => $tanggal,
            'notif_sent'   => $notifSent,
            'message'      => $decision === 'approved'
                ? "Pengajuan perbaikan absen {$pegNama} tanggal " . self::formatTanggalIndoSingkat($tanggal) . " berhasil disetujui & notifikasi terkirim ke Portal Guru Mobile."
                : "Pengajuan perbaikan absen {$pegNama} tanggal " . self::formatTanggalIndoSingkat($tanggal) . " ditolak & notifikasi terkirim ke Portal Guru Mobile.",
        ];
    }
}

