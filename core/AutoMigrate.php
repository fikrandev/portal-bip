<?php
/**
 * AutoMigrate - Automatic Database Migration & Schema Synchronizer
 * Portal BIP
 *
 * Runs automatically on application bootstrap so production servers
 * stay 100% up-to-date with any schema changes without requiring manual CLI migrations.
 */

class AutoMigrate
{
    private static ?PDO $pdo = null;
    private static bool $hasRun = false;

    /**
     * Get or initialize PDO connection
     */
    public static function getPdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = Database::getInstance()->getConnection();
        }
        return self::$pdo;
    }

    /**
     * Set external PDO connection (useful for CLI/testing)
     */
    public static function setPdo(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    /**
     * List of all migration tasks in chronological order
     */
    private static function getMigrations(): array
    {
        return [
            '2026_01_01_000001_create_migrations_table' => 'migration001CreateMigrationsTable',
            '2026_01_01_000002_sync_sarpras_referensi' => 'migration002SarprasReferensi',
            '2026_01_01_000003_sync_sarpras_core' => 'migration003SarprasCore',
            '2026_01_01_000004_sync_sarpras_tanah_bangunan' => 'migration004SarprasTanahBangunan',
            '2026_01_01_000005_sync_sarpras_distribusi_maintenance' => 'migration005SarprasDistribusiMaintenance',
            '2026_01_01_000006_alter_sarpras_barang_foto_multi' => 'migration006SarprasBarangFotoMulti',
            '2026_01_01_000007_alter_sarpras_distribusi_kondisi' => 'migration007SarprasDistribusiKondisi',
            '2026_01_01_000008_alter_sarpras_ruangan_extensions' => 'migration008SarprasRuanganExtensions',
            '2026_01_01_000009_sync_sarpras_peminjaman_columns' => 'migration009SarprasPeminjamanColumns',
            '2026_01_01_000010_sync_mobile_portal_tables' => 'migration010MobilePortalTables',
            '2026_01_01_000011_sync_nilai_and_quran_tables' => 'migration011NilaiAndQuranTables',
            '2026_01_01_000012_sync_jadwal_and_perangkat_tables' => 'migration012JadwalAndPerangkatTables',
            '2026_01_01_000013_verify_full_database_integrity' => 'migration013FullDatabaseIntegrity',
            '2026_01_01_000014_wipe_sarpras_dummy_data' => 'migration014WipeSarprasDummyData',
            '2026_01_01_000015_sync_all_sarpras_columns' => 'migration015SyncAllSarprasColumns',
            '2026_10_03_000017_ensure_all_sarpras_schema_integrity' => 'migration016FixSarprasBarangMissingCols',
            '2026_10_03_000018_wipe_all_dummy_sarpras_keep_kategori' => 'migration018WipeAllDummySarprasKeepKategori',
            '2026_10_03_000019_alter_sarpras_tanah_nullable_cols' => 'migration019AlterSarprasTanahNullableCols',
            '2026_10_08_000020_create_sarpras_remember_tokens' => 'migration020CreateSarprasRememberTokens',
            '2026_10_08_000021_create_spmb_tables' => 'migration021CreateSpmbTables',
            '2026_10_12_000022_create_wa_gateway_tables' => 'migration022CreateWaGatewayTables',
            '2026_10_12_000023_sync_spmb_biodata_lengkap_columns' => 'migration023SyncSpmbBiodataLengkapColumns',
            '2026_10_13_000024_add_spmb_group_tanggal_patokan_umur' => 'migration024AddSpmbGroupTanggalPatokanUmur',
            '2026_10_13_000025_add_kategori_pendaftar_column' => 'migration025AddKategoriPendaftarColumn',
            '2026_10_13_000026_add_spmb_group_biaya_pindahan' => 'migration026AddSpmbGroupBiayaPindahan',
            '2026_10_13_000027_add_spmb_surat_komitmen_features' => 'migration027AddSpmbSuratKomitmenFeatures',
            '2026_10_13_000028_add_pengembalian_berkas_features' => 'migration028AddPengembalianBerkasFeatures',
            '2026_10_14_000029_add_spmb_kelulusan_features' => 'migration029AddSpmbKelulusanFeatures',
            '2026_10_15_000030_add_spmb_screening_psikolog' => 'migration030AddSpmbScreeningPsikolog',
            '2026_10_15_000031_fix_sarpras_barang_foto_and_ruangan' => 'migration031FixSarprasBarangFotoAndRuangan',
            '2026_10_15_000032_add_spmb_screening_psikolog_wa_broadcast' => 'migration032AddSpmbScreeningPsikologWaBroadcast',
            '2026_10_15_000033_add_spmb_observasi_awal'                   => 'migration033AddSpmbObservasiAwal',
            '2026_10_20_000034_sync_absen_siswa_tables'                   => 'migration034SyncAbsenSiswaTables',
            '2026_10_20_000035_sync_quran_siswa_sd_smp_sma'              => 'migration035SyncQuranSiswaSdSmpSma',
            '2026_10_20_000036_sync_quran_paud_tables'                    => 'migration036SyncQuranPaudTables',
            '2026_10_20_000037_sync_nilai_cp_atp_v2'                      => 'migration037SyncNilaiCpAtpV2',
            '2026_10_20_000038_sync_pegawai_penugasan_tables'             => 'migration038SyncPegawaiPenugasanTables',
            '2026_10_20_000039_sync_rbac_and_modules_registry'            => 'migration039SyncRbacAndModulesRegistry',
            '2026_10_20_000040_sync_spmb_full_integrity'                  => 'migration040SyncSpmbFullIntegrity',
            '2026_10_31_000041_enable_self_hosted_wa_gateway'             => 'migration041EnableSelfHostedWaGateway',
            '2026_10_31_000042_ensure_spmb_upload_permissions'            => 'migration042EnsureSpmbUploadPermissions',
            '2026_11_07_000043_add_spmb_observasi_harapan_orang_tua'      => 'migration043AddSpmbObservasiHarapanOrangTua',
            '2026_11_09_000044_fix_spmb_biodata_and_berkas_status'        => 'migration044FixSpmbBiodataAndBerkasStatus',
            '2026_11_09_000045_add_spmb_promosi_daftar_tunggu_features'   => 'migration045AddSpmbPromosiDaftarTungguFeatures',
            '2026_11_10_000046_create_cuti_pegawai_tables'                => 'migration046CreateCutiPegawaiTables',
            '2026_11_10_000047_create_absen_pegawai_tables'               => 'migration047CreateAbsenPegawaiTables',
            '2026_11_11_000048_add_spmb_daftar_tunggu_wa_columns'         => 'migration048AddSpmbDaftarTungguWaColumns',
            '2026_11_11_000049_register_kelola_jurnal_guru_module'         => 'migration049RegisterKelolaJurnalGuruModule',
            '2026_11_13_000050_sync_portal_guru_schedules_and_rules'       => 'migration050SyncPortalGuruSchedulesAndRules',
            '2026_11_14_000051_add_performance_indexes'                    => 'migration051AddPerformanceIndexes',
            '2026_11_14_000052_sync_mutabaah_ibadah_guru_schema'           => 'migration052SyncMutabaahIbadahGuruSchema',
            '2026_11_16_000053_add_dashboard_feature_permissions_to_all_modules' => 'migration053AddDashboardFeaturePermissionsToAllModules',
            '2026_11_16_000054_add_spmb_group_wa_observasi_features'       => 'migration054AddSpmbGroupWaObservasiFeatures',
            '2026_11_17_000055_add_sarpras_pengajuan_pembelian_and_perbaikan_verifikasi' => 'migration055AddSarprasPengajuanPembelianAndPerbaikanVerifikasi',
            '2026_11_17_000056_add_rbac_jenjang_filter'                   => 'migration056AddRbacJenjangFilter',
            '2026_11_17_000057_make_spmb_rbac_granular_permissions'       => 'migration057MakeSpmbRbacGranularPermissions',
            '2026_11_17_000058_make_all_modules_rbac_granular'            => 'migration058MakeAllModulesRbacGranular',
            '2026_11_18_000059_register_kelola_jurnal_staff_module'       => 'migration059RegisterKelolaJurnalStaffModule',
            '2026_11_18_000060_add_kategori_to_master_jabatan'            => 'migration060AddKategoriToMasterJabatan',
            '2026_11_18_000061_create_tasbih_digital_tables'              => 'migration061CreateTasbihDigitalTables',
            '2026_11_18_000062_sync_absen_pegawai_jam_harian_and_tasbih'  => 'migration062SyncAbsenPegawaiJamHarianAndTasbih',
            '2026_11_18_000063_sync_jurnal_staff_and_tasbih_tables'        => 'migration063SyncJurnalStaffAndTasbihTables',
            '2026_11_19_000064_add_evaluasi_to_absen_pegawai_log'          => 'migration064AddEvaluasiToAbsenPegawaiLog',
            '2026_11_20_000065_sync_cuti_full_schema_and_approval_columns' => 'migration065SyncCutiFullSchemaAndApprovalColumns',
            '2026_11_21_000066_sync_quran_bookmark_guru_multiuser'         => 'migration066SyncQuranBookmarkGuruMultiuser',
            '2026_11_23_000067_create_jurnal_staff_wa_reminder_log'        => 'migration067CreateJurnalStaffWaReminderLog',
            '2026_11_23_000068_create_absen_pegawai_libur'                 => 'migration068CreateAbsenPegawaiLibur',
            '2026_11_23_000069_upgrade_jurnal_staff_wa_templates_and_recipients' => 'migration069UpgradeJurnalStaffWaTemplatesAndRecipients',
            '2026_11_23_000070_add_multi_tugas_to_jurnal_staff'            => 'migration070AddMultiTugasToJurnalStaff',
            '2026_11_23_000071_add_jenis_otorisasi_to_users'               => 'migration071AddJenisOtorisasiToUsers',
            '2026_11_25_000072_widen_spmb_observasi_respon_columns'        => 'migration072WidenSpmbObservasiResponColumns',
            '2026_11_27_000073_add_spmb_kartu_qr_rbac_permissions'         => 'migration073AddSpmbKartuQrRbacPermissions',
            '2026_11_28_000074_create_pusat_notifikasi_module'             => 'migration074CreatePusatNotifikasiModule',
            '2026_12_01_000075_create_penggajian_module'                   => 'migration075CreatePenggajianModule',
            '2026_12_07_000076_add_security_and_performance_indexes'       => 'migration076AddSecurityAndPerformanceIndexes',
            '2026_12_08_000077_sync_keuangan_rbac_and_clean_dummy_keterlambatan' => 'migration077SyncKeuanganRbacAndCleanDummyKeterlambatan',
            '2026_12_08_000078_add_perangkat_folder_deadline_and_rbac'    => 'migration078AddPerangkatFolderDeadlineAndRbac',
            '2026_12_09_000079_add_perangkat_submission_tracking'         => 'migration079AddPerangkatSubmissionTracking',
            '2026_12_21_000080_remove_kelola_kelas_module'              => 'migration080RemoveKelolaKelasModule',
            '2026_12_21_000081_rename_kelola_ibadah_pegawai'            => 'migration081RenameKelolaIbadahPegawai',
            '2026_12_21_000082_make_all_remaining_modules_rbac_granular' => 'migration082MakeAllRemainingModulesRbacGranular',
        ];
    }
    /**
     * Main execution entry point.
     * Checks for pending migrations and runs them idempotently.
     */
    public static function run(bool $forceVerbose = false): array
    {
        if (self::$hasRun && !$forceVerbose) {
            return ['status' => 'already_run_in_lifecycle'];
        }
        self::$hasRun = true;

        $allMigrations = self::getMigrations();
        $dbNameKey = defined('DB_NAME') ? DB_NAME : 'default';
        $migrationStateHash = md5($dbNameKey . '|' . implode(',', array_keys($allMigrations)));
        $stampDir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__)) . '/storage/logs';
        $stampFile = $stampDir . '/.automigrate_' . $migrationStateHash . '.stamp';

        if (!$forceVerbose && is_file($stampFile)) {
            return ['status' => 'up_to_date_cached'];
        }

        $results = [
            'applied' => [],
            'skipped' => [],
            'errors'  => []
        ];

        try {
            $pdo = self::getPdo();

            // 1. Ensure migrations table exists
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `migrations` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `migration` VARCHAR(191) NOT NULL UNIQUE,
                    `batch` INT NOT NULL,
                    `applied_at` DATETIME DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // 2. Fetch applied migrations
            $applied = $pdo->query("SELECT migration FROM `migrations`")->fetchAll(PDO::FETCH_COLUMN);
            $appliedMap = array_flip($applied ?: []);

            // Quick check: if all migrations are applied, exit immediately (< 1ms overhead)
            $pending = [];
            foreach ($allMigrations as $key => $method) {
                if (!isset($appliedMap[$key])) {
                    $pending[$key] = $method;
                } else {
                    $results['skipped'][] = $key;
                }
            }

            if (empty($pending)) {
                if (is_dir($stampDir) && is_writable($stampDir)) {
                    @file_put_contents($stampFile, date('c'));
                }
                return $results;
            }

            // 3. Determine next batch number
            $batchNum = (int)$pdo->query("SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`")->fetchColumn();

            // 4. Run pending migrations
            foreach ($pending as $key => $method) {
                try {
                    if (method_exists(self::class, $method)) {
                        self::$method($pdo);
                        $stmt = $pdo->prepare("INSERT INTO `migrations` (`migration`, `batch`) VALUES (?, ?)");
                        $stmt->execute([$key, $batchNum]);
                        $results['applied'][] = $key;
                    }
                } catch (Throwable $e) {
                    $results['errors'][$key] = $e->getMessage();
                    error_log("[AutoMigrate Error] Migration {$key} failed: " . $e->getMessage());
                }
            }

            if (empty($results['errors']) && is_dir($stampDir) && is_writable($stampDir)) {
                @file_put_contents($stampFile, date('c'));
            }

        } catch (Throwable $e) {
            $results['errors']['system'] = $e->getMessage();
            error_log("[AutoMigrate System Error]: " . $e->getMessage());
        }

        return $results;
    }

    // =========================================================================
    // HELPER METHODS (SAFE, IDEMPOTENT DDL)
    // =========================================================================

    public static function hasTable(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
            $stmt->execute([$table]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            try {
                $clean = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
                return (bool)$pdo->query("SHOW TABLES LIKE '{$clean}'")->fetchColumn();
            } catch (Throwable $e2) {
                return false;
            }
        }
    }

    public static function hasColumn(PDO $pdo, string $table, string $column): bool
    {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
            $stmt->execute([$table, $column]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            try {
                $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
                $cleanCol = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
                return (bool)$pdo->query("SHOW COLUMNS FROM `{$cleanTable}` LIKE '{$cleanCol}'")->fetch();
            } catch (Throwable $e2) {
                return false;
            }
        }
    }

    public static function addColumnIfNotExists(PDO $pdo, string $table, string $column, string $definition, ?string $after = null): bool
    {
        if (!self::hasTable($pdo, $table)) {
            return false;
        }
        if (!self::hasColumn($pdo, $table, $column)) {
            if ($after && self::hasColumn($pdo, $table, $after)) {
                try {
                    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition} AFTER `{$after}`");
                    return true;
                } catch (Throwable $e) {}
            }
            try {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
                return true;
            } catch (Throwable $e) {
                return false;
            }
        }
        return false;
    }

    public static function modifyColumn(PDO $pdo, string $table, string $column, string $definition): bool
    {
        if (!self::hasTable($pdo, $table) || !self::hasColumn($pdo, $table, $column)) {
            return false;
        }
        try {
            $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` {$definition}");
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function addIndexIfNotExists(PDO $pdo, string $table, string $indexName, string $columns, bool $isUnique = false): bool
    {
        if (!self::hasTable($pdo, $table)) {
            return false;
        }
        try {
            $stmt = $pdo->prepare("SHOW INDEX FROM `{$table}` WHERE Key_name = ?");
            $stmt->execute([$indexName]);
            if (!$stmt->fetchColumn()) {
                $type = $isUnique ? "UNIQUE INDEX" : "INDEX";
                $pdo->exec("ALTER TABLE `{$table}` ADD {$type} `{$indexName}` ({$columns})");
                return true;
            }
        } catch (Throwable $e) {
            return false;
        }
        return false;
    }

    // =========================================================================
    // MIGRATION IMPLEMENTATIONS
    // =========================================================================

    /**
     * 001. Ensure migrations table exists
     */
    private static function migration001CreateMigrationsTable(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `migration` VARCHAR(191) NOT NULL UNIQUE,
                `batch` INT NOT NULL,
                `applied_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 002. Sarpras Referensi: Golongan, Kelompok, Asal Anggaran, Satuan
     */
    private static function migration002SarprasReferensi(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_golongan` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `kode` varchar(20) NOT NULL,
              `nama_golongan` varchar(150) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_kode_kelompok` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `golongan_id` int(11) NOT NULL,
              `kode` varchar(30) NOT NULL,
              `nama_kelompok` varchar(150) NOT NULL,
              `keterangan` text DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              KEY `golongan_id` (`golongan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_asal_anggaran` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `kode` varchar(20) NOT NULL,
              `nama` varchar(150) NOT NULL,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_satuan` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `nama_satuan` varchar(50) NOT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed default satuan if empty
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `sarpras_satuan`")->fetchColumn();
        if ($count === 0) {
            $pdo->exec("INSERT INTO `sarpras_satuan` (`nama_satuan`) VALUES ('Unit'), ('Buah'), ('Set'), ('Meter'), ('Kodi'), ('Lusin')");
        }
    }

    /**
     * 003. Sarpras Core: Kategori, Ruangan, Barang, Peminjaman, Pemeliharaan
     */
    private static function migration003SarprasCore(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_kategori` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `kode_kategori` VARCHAR(20) NOT NULL UNIQUE,
                `nama_kategori` VARCHAR(100) NOT NULL,
                `deskripsi` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_ruangan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `kode_ruangan` VARCHAR(30) NOT NULL UNIQUE,
                `nama_ruangan` VARCHAR(150) NOT NULL,
                `unit` VARCHAR(50) NOT NULL DEFAULT 'Semua',
                `lokasi_gedung` VARCHAR(100) DEFAULT 'Gedung Utama',
                `penanggung_jawab` VARCHAR(150) DEFAULT NULL,
                `kapasitas` INT DEFAULT 0,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX (`unit`),
                INDEX (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_barang` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `kode_barang` VARCHAR(50) NOT NULL UNIQUE,
                `nama_barang` VARCHAR(200) NOT NULL,
                `golongan_id` INT NULL,
                `kelompok_id` INT NULL,
                `asal_anggaran_id` INT NULL,
                `kategori_id` INT NOT NULL,
                `ruangan_id` INT NOT NULL,
                `unit` VARCHAR(50) NOT NULL DEFAULT 'SD',
                `merk_model` VARCHAR(150) DEFAULT NULL,
                `nomor_seri` VARCHAR(100) DEFAULT NULL,
                `jumlah` INT NOT NULL DEFAULT 1,
                `dipakai` INT DEFAULT 0,
                `satuan` VARCHAR(30) NOT NULL DEFAULT 'Unit',
                `kondisi` ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik',
                `status` ENUM('Tersedia', 'Dipinjam', 'Dalam Perbaikan', 'Dihapuskan') NOT NULL DEFAULT 'Tersedia',
                `sumber_dana` VARCHAR(100) DEFAULT NULL,
                `tanggal_perolehan` DATE DEFAULT NULL,
                `tahun_pengadaan` VARCHAR(4) DEFAULT NULL,
                `harga_perolehan` DECIMAL(15, 2) DEFAULT 0.00,
                `masa_manfaat` INT DEFAULT 0,
                `foto` TEXT DEFAULT NULL,
                `keterangan` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX (`kategori_id`),
                INDEX (`ruangan_id`),
                INDEX (`unit`),
                INDEX (`status`),
                INDEX (`kondisi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_peminjaman` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `kode_pinjam` VARCHAR(50) NOT NULL UNIQUE,
                `barang_id` BIGINT UNSIGNED NOT NULL,
                `nama_peminjam` VARCHAR(150) NOT NULL,
                `role_peminjam` ENUM('Guru', 'Pegawai', 'Siswa', 'Lainnya') NOT NULL DEFAULT 'Guru',
                `kontak_peminjam` VARCHAR(30) DEFAULT NULL,
                `jumlah_pinjam` INT NOT NULL DEFAULT 1,
                `tanggal_pinjam` DATE NOT NULL,
                `estimasi_kembali` DATE NOT NULL,
                `tanggal_kembali` DATE DEFAULT NULL,
                `keperluan` TEXT NOT NULL,
                `kondisi_sebelum` VARCHAR(50) DEFAULT 'Baik',
                `kondisi_sesudah` VARCHAR(50) DEFAULT NULL,
                `status` ENUM('Dipinjam', 'Kembali', 'Terlambat') NOT NULL DEFAULT 'Dipinjam',
                `petugas_nama` VARCHAR(100) DEFAULT NULL,
                `catatan` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX (`barang_id`),
                INDEX (`status`),
                INDEX (`tanggal_pinjam`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_pemeliharaan` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `kode_perbaikan` VARCHAR(50) NOT NULL UNIQUE,
                `barang_id` BIGINT UNSIGNED DEFAULT NULL,
                `ruangan_id` INT DEFAULT NULL,
                `judul_laporan` VARCHAR(200) NOT NULL,
                `pelapor_nama` VARCHAR(150) NOT NULL,
                `tanggal_lapor` DATE NOT NULL,
                `tingkat_urgensi` ENUM('Rendah', 'Sedang', 'Tinggi', 'Darurat') NOT NULL DEFAULT 'Sedang',
                `deskripsi_kerusakan` TEXT NOT NULL,
                `status` ENUM('Menunggu', 'Diproses', 'Selesai', 'Afkir') NOT NULL DEFAULT 'Menunggu',
                `estimasi_biaya` DECIMAL(15, 2) DEFAULT 0.00,
                `biaya_realisasi` DECIMAL(15, 2) DEFAULT 0.00,
                `tanggal_selesai` DATE DEFAULT NULL,
                `teknisi_pihak` VARCHAR(150) DEFAULT NULL,
                `tindakan_perbaikan` TEXT DEFAULT NULL,
                `foto_kerusakan` VARCHAR(255) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX (`barang_id`),
                INDEX (`ruangan_id`),
                INDEX (`status`),
                INDEX (`tingkat_urgensi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 004. Sarpras Tanah & Bangunan
     */
    private static function migration004SarprasTanahBangunan(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_tanah` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_tanah` VARCHAR(50) NOT NULL,
                `nama_tanah` VARCHAR(200) NOT NULL,
                `no_sertifikat` VARCHAR(150) NULL DEFAULT NULL,
                `status_kepemilikan` VARCHAR(50) NOT NULL DEFAULT 'SHM',
                `panjang` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `lebar` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `luas` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `tahun_perolehan` VARCHAR(4) NULL,
                `harga_perolehan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `alamat_lokasi` TEXT NULL,
                `gambar_sertifikat` TEXT NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_kode_tanah` (`kode_tanah`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_bangunan` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tanah_id` BIGINT UNSIGNED NOT NULL,
                `kode_bangunan` VARCHAR(50) NOT NULL,
                `nama_bangunan` VARCHAR(200) NOT NULL,
                `jumlah_lantai` INT NOT NULL DEFAULT 1,
                `panjang` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `lebar` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `luas_bangunan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `tahun_dibangun` VARCHAR(4) NULL,
                `masa_manfaat` INT NOT NULL DEFAULT 20,
                `kondisi_bangunan` ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik',
                `sumber_dana` VARCHAR(100) NULL,
                `biaya_pembangunan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `foto_bangunan` VARCHAR(255) NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_kode_bangunan` (`kode_bangunan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 005. Sarpras Distribusi, Maintenance, Pengajuan
     */
    private static function migration005SarprasDistribusiMaintenance(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_distribusi` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `ruangan_id` int(11) NOT NULL,
                `barang_id` bigint(20) unsigned NOT NULL,
                `jumlah` int(11) NOT NULL DEFAULT 1,
                `kondisi` ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik',
                `tanggal_distribusi` date NULL,
                `keterangan` varchar(255) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_maintenance` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `barang_id` BIGINT UNSIGNED NOT NULL,
                `tanggal_lapor` DATE NOT NULL,
                `dilaporkan_oleh` VARCHAR(100) NULL,
                `deskripsi_kerusakan` TEXT NOT NULL,
                `status` ENUM('Menunggu', 'Dalam Perbaikan', 'Selesai') NOT NULL DEFAULT 'Menunggu',
                `tanggal_selesai` DATE NULL,
                `biaya` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `keterangan` TEXT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_pengajuan` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `nama_barang` VARCHAR(255) NOT NULL,
                `spesifikasi` TEXT NULL,
                `jumlah` INT NOT NULL DEFAULT 1,
                `estimasi_harga` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `keperluan` TEXT NOT NULL,
                `pengaju` VARCHAR(100) NOT NULL,
                `tanggal_pengajuan` DATE NOT NULL,
                `status` ENUM('Draft', 'Diajukan', 'Disetujui', 'Ditolak', 'Selesai') NOT NULL DEFAULT 'Diajukan',
                `keterangan_admin` TEXT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 006. Alter sarpras_barang.foto to TEXT for multi-photo support
     */
    private static function migration006SarprasBarangFotoMulti(PDO $pdo): void
    {
        self::modifyColumn($pdo, 'sarpras_barang', 'foto', 'TEXT NULL');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'golongan_id', 'INT NULL', 'nama_barang');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'kelompok_id', 'INT NULL', 'golongan_id');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'asal_anggaran_id', 'INT NULL', 'kelompok_id');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'dipakai', 'INT DEFAULT 0', 'jumlah');
    }

    /**
     * 007. Alter sarpras_distribusi.kondisi
     */
    private static function migration007SarprasDistribusiKondisi(PDO $pdo): void
    {
        self::addColumnIfNotExists($pdo, 'sarpras_distribusi', 'kondisi', "ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik'", 'jumlah');
        self::addColumnIfNotExists($pdo, 'sarpras_distribusi', 'tanggal_distribusi', "DATE NULL", 'kondisi');
    }

    /**
     * 008. Alter sarpras_ruangan extensions: bangunan_id, lantai, jenis_ruangan, panjang, lebar, luas
     */
    private static function migration008SarprasRuanganExtensions(PDO $pdo): void
    {
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'bangunan_id', 'BIGINT UNSIGNED NULL', 'kode_ruangan');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'lantai', 'INT NOT NULL DEFAULT 1', 'bangunan_id');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'jenis_ruangan', "VARCHAR(100) NOT NULL DEFAULT 'Ruang Kelas'", 'nama_ruangan');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'panjang', 'DECIMAL(10,2) NOT NULL DEFAULT 0.00', 'kapasitas');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'lebar', 'DECIMAL(10,2) NOT NULL DEFAULT 0.00', 'panjang');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'luas', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00', 'lebar');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'keterangan', 'TEXT NULL', 'luas');
    }

    /**
     * 009. Ensure sarpras_peminjaman compatibility columns exist
     */
    private static function migration009SarprasPeminjamanColumns(PDO $pdo): void
    {
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'jumlah', 'INT NOT NULL DEFAULT 1', 'tanggal_kembali');
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'keterangan', 'TEXT NULL', 'catatan');
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'peminjam', 'VARCHAR(150) NULL', 'nama_peminjam');
    }

    /**
     * 010. Mobile Portal Tables (Absensi, Jurnal, Presensi, Mutabaah, dll)
     */
    private static function migration010MobilePortalTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absensi_pegawai` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `tanggal` date NOT NULL,
                `jam_masuk` time DEFAULT NULL,
                `jam_pulang` time DEFAULT NULL,
                `status` enum('Hadir','Terlambat','Izin','Sakit','Alpa') NOT NULL DEFAULT 'Hadir',
                `foto_masuk` varchar(255) DEFAULT NULL,
                `foto_pulang` varchar(255) DEFAULT NULL,
                `lokasi_masuk` varchar(255) DEFAULT NULL,
                `lokasi_pulang` varchar(255) DEFAULT NULL,
                `keterangan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_pegawai_tgl` (`pegawai_id`,`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_mengajar` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `kelas_id` int(11) NOT NULL,
                `mata_pelajaran_id` int(11) DEFAULT NULL,
                `tanggal` date NOT NULL,
                `jam_ke` varchar(20) NOT NULL,
                `materi` text NOT NULL,
                `kegiatan` text DEFAULT NULL,
                `hambatan` text DEFAULT NULL,
                `solusi` text DEFAULT NULL,
                `foto_kegiatan` varchar(255) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `presensi_kelas` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `kelas_id` int(11) NOT NULL,
                `guru_id` int(11) NOT NULL,
                `tanggal` date NOT NULL,
                `mata_pelajaran_id` int(11) DEFAULT NULL,
                `jam_ke` varchar(20) DEFAULT NULL,
                `keterangan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `presensi_kelas_detail` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `presensi_kelas_id` int(11) NOT NULL,
                `siswa_id` int(11) NOT NULL,
                `status` enum('Hadir','Sakit','Izin','Alpa') NOT NULL DEFAULT 'Hadir',
                `catatan` varchar(255) DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_presensi_kelas` (`presensi_kelas_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `mutabaah_ibadah_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `tanggal` date NOT NULL,
                `sholat_subuh` tinyint(1) DEFAULT 0,
                `sholat_dzuhur` tinyint(1) DEFAULT 0,
                `sholat_ashar` tinyint(1) DEFAULT 0,
                `sholat_maghrib` tinyint(1) DEFAULT 0,
                `sholat_isya` tinyint(1) DEFAULT 0,
                `sholat_tahajud` tinyint(1) DEFAULT 0,
                `sholat_dhuha` tinyint(1) DEFAULT 0,
                `tilawah_quran` varchar(100) DEFAULT NULL,
                `dzikir_pagi_petang` tinyint(1) DEFAULT 0,
                `puasa_sunnah` tinyint(1) DEFAULT 0,
                `sedekah` tinyint(1) DEFAULT 0,
                `catatan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_pegawai_mutabaah_tgl` (`pegawai_id`,`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `keterlambatan_siswa` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `siswa_id` int(11) NOT NULL,
                `tanggal` date NOT NULL,
                `jam_datang` time NOT NULL,
                `alasan` text DEFAULT NULL,
                `tindakan` text DEFAULT NULL,
                `pencatat_id` int(11) NOT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_siswa_tgl` (`siswa_id`,`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `izin_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `jenis_izin` enum('Tidak Masuk','Keluar Mengajar','Dinas Luar') NOT NULL,
                `tanggal_mulai` date NOT NULL,
                `tanggal_selesai` date NOT NULL,
                `jam_keluar` time DEFAULT NULL,
                `jam_kembali` time DEFAULT NULL,
                `alasan` text NOT NULL,
                `bukti_file` varchar(255) DEFAULT NULL,
                `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
                `catatan_persetujuan` text DEFAULT NULL,
                `disetujui_oleh` int(11) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `jenis_cuti` varchar(50) NOT NULL,
                `tanggal_mulai` date NOT NULL,
                `tanggal_selesai` date NOT NULL,
                `jumlah_hari` int(11) NOT NULL DEFAULT 1,
                `alasan` text NOT NULL,
                `alamat_selama_cuti` text DEFAULT NULL,
                `kontak_darurat` varchar(30) DEFAULT NULL,
                `bukti_file` varchar(255) DEFAULT NULL,
                `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
                `catatan_persetujuan` text DEFAULT NULL,
                `disetujui_oleh` int(11) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `kuota_cuti_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `tahun` int(4) NOT NULL,
                `kuota_tahunan` int(11) NOT NULL DEFAULT 12,
                `terpakai` int(11) NOT NULL DEFAULT 0,
                `sisa` int(11) NOT NULL DEFAULT 12,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_pegawai_tahun` (`pegawai_id`,`tahun`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_bookmark_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` int(11) NOT NULL,
                `surah_id` int(11) NOT NULL,
                `ayat_id` int(11) NOT NULL,
                `nama_surah` varchar(100) NOT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_pegawai_bookmark` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 011. Nilai & Quran Tables
     */
    private static function migration011NilaiAndQuranTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `nilai_group` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `guru_id` int(11) NOT NULL,
                `kelas_id` int(11) NOT NULL,
                `mata_pelajaran_id` int(11) NOT NULL,
                `tahun_akademik_id` int(11) NOT NULL,
                `semester` enum('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                `jenis_penilaian` varchar(50) NOT NULL DEFAULT 'Sumatif',
                `judul_penilaian` varchar(150) NOT NULL,
                `kkm` decimal(5,2) DEFAULT 75.00,
                `bobot` int(11) DEFAULT 1,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `nilai_detail` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `nilai_group_id` int(11) NOT NULL,
                `siswa_id` int(11) NOT NULL,
                `nilai` decimal(5,2) NOT NULL DEFAULT 0.00,
                `capaian_kompetensi` text DEFAULT NULL,
                `catatan` varchar(255) DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_nilai_group` (`nilai_group_id`),
                KEY `idx_siswa` (`siswa_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_siswa_target` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `siswa_id` int(11) NOT NULL,
                `tahun_akademik_id` int(11) NOT NULL,
                `target_juz` varchar(50) NOT NULL,
                `keterangan` varchar(255) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_siswa_setoran` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `siswa_id` int(11) NOT NULL,
                `guru_id` int(11) NOT NULL,
                `tanggal` date NOT NULL,
                `jenis_setoran` enum('Ziyadah','Murojaah','Tahsin') NOT NULL DEFAULT 'Ziyadah',
                `surah_mulai` varchar(100) NOT NULL,
                `ayat_mulai` int(11) NOT NULL,
                `surah_selesai` varchar(100) NOT NULL,
                `ayat_selesai` int(11) NOT NULL,
                `nilai_kelancaran` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `nilai_tajwid` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `catatan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 012. Jadwal & Perangkat Pembelajaran Tables
     */
    private static function migration012JadwalAndPerangkatTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jadwal_grup` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `nama_grup` varchar(100) NOT NULL,
                `unit` varchar(50) NOT NULL DEFAULT 'SD',
                `tahun_akademik_id` int(11) NOT NULL,
                `semester` enum('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jadwal_pelajaran` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `jadwal_grup_id` int(11) NOT NULL,
                `kelas_id` int(11) NOT NULL,
                `guru_id` int(11) NOT NULL,
                `mata_pelajaran_id` int(11) NOT NULL,
                `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Ahad') NOT NULL,
                `jam_mulai` time NOT NULL,
                `jam_selesai` time NOT NULL,
                `ruangan_id` int(11) DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_jadwal_grup` (`jadwal_grup_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `perangkat_pembelajaran` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `guru_id` int(11) NOT NULL,
                `mata_pelajaran_id` int(11) NOT NULL,
                `kelas_id` int(11) DEFAULT NULL,
                `jenis_perangkat` varchar(50) NOT NULL,
                `judul` varchar(200) NOT NULL,
                `deskripsi` text DEFAULT NULL,
                `file_path` varchar(255) NOT NULL,
                `status_approval` enum('Draft','Menunggu Review','Disetujui','Revisi') NOT NULL DEFAULT 'Draft',
                `catatan_reviewer` text DEFAULT NULL,
                `reviewed_by` int(11) DEFAULT NULL,
                `reviewed_at` datetime DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 013. Full Database Integrity Verification
     * Double checks and heals all critical columns across the application
     */
    private static function migration013FullDatabaseIntegrity(PDO $pdo): void
    {
        // 1. Sarpras Barang
        self::modifyColumn($pdo, 'sarpras_barang', 'foto', 'TEXT NULL');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'dipakai', 'INT DEFAULT 0', 'jumlah');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'masa_manfaat', 'INT DEFAULT 5', 'harga_perolehan');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'tahun_pengadaan', 'VARCHAR(4) NULL', 'tanggal_perolehan');

        // 2. Sarpras Distribusi
        self::addColumnIfNotExists($pdo, 'sarpras_distribusi', 'kondisi', "ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik'", 'jumlah');
        self::addColumnIfNotExists($pdo, 'sarpras_distribusi', 'tanggal_distribusi', 'DATE NULL', 'kondisi');

        // 3. Sarpras Ruangan
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'bangunan_id', 'BIGINT UNSIGNED NULL', 'kode_ruangan');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'lantai', 'INT NOT NULL DEFAULT 1', 'bangunan_id');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'jenis_ruangan', "VARCHAR(100) NOT NULL DEFAULT 'Ruang Kelas'", 'nama_ruangan');

        // 4. Sarpras Peminjaman
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'jumlah', 'INT NOT NULL DEFAULT 1', 'tanggal_kembali');
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'keterangan', 'TEXT NULL', 'catatan');
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'peminjam', 'VARCHAR(150) NULL', 'nama_peminjam');

        // 5. Pegawai
        self::addColumnIfNotExists($pdo, 'pegawai', 'nik', 'VARCHAR(20) NULL', 'nama');
        self::addColumnIfNotExists($pdo, 'pegawai', 'no_wa', 'VARCHAR(20) NULL', 'alamat');
    }

    /**
     * Migration 14: Kosongkan seluruh data dummy/bawaan Sarpras agar sistem bersih & fresh
     */
    private static function migration014WipeSarprasDummyData(PDO $pdo): void
    {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $tablesToWipe = [
            'sarpras_peminjaman',
            'sarpras_pemeliharaan',
            'sarpras_maintenance',
            'sarpras_distribusi',
            'sarpras_pengajuan',
            'sarpras_barang',
            'sarpras_ruangan',
            'sarpras_bangunan',
            'sarpras_tanah'
        ];

        foreach ($tablesToWipe as $tbl) {
            try {
                $check = $pdo->query("SHOW TABLES LIKE '$tbl'")->fetch();
                if ($check) {
                    $pdo->exec("TRUNCATE TABLE `$tbl`;");
                }
            } catch (Throwable $e) {
                try {
                    $pdo->exec("DELETE FROM `$tbl`;");
                    $pdo->exec("ALTER TABLE `$tbl` AUTO_INCREMENT = 1;");
                } catch (Throwable $ex) {}
            }
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }

    /**
     * Migration 15: Sinkronisasi komprehensif seluruh kolom Sarpras
     * Memastikan tanggal_perolehan, golongan_id, kelompok_id, dll selalu tersedia di server
     */
    private static function migration015SyncAllSarprasColumns(PDO $pdo): void
    {
        // 1. sarpras_barang
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'golongan_id', 'INT NULL', 'nama_barang');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'kelompok_id', 'INT NULL', 'golongan_id');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'asal_anggaran_id', 'INT NULL', 'kelompok_id');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'dipakai', 'INT DEFAULT 0', 'jumlah');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'sumber_dana', 'VARCHAR(100) NULL', 'status');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'tanggal_perolehan', 'DATE NULL', 'sumber_dana');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'tahun_pengadaan', 'VARCHAR(4) NULL', 'tanggal_perolehan');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'harga_perolehan', 'DECIMAL(15,2) DEFAULT 0.00', 'tahun_pengadaan');
        self::addColumnIfNotExists($pdo, 'sarpras_barang', 'masa_manfaat', 'INT DEFAULT 5', 'harga_perolehan');
        self::modifyColumn($pdo, 'sarpras_barang', 'foto', 'TEXT NULL');

        // 2. sarpras_distribusi
        self::addColumnIfNotExists($pdo, 'sarpras_distribusi', 'kondisi', "ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NOT NULL DEFAULT 'Baik'", 'jumlah');
        self::addColumnIfNotExists($pdo, 'sarpras_distribusi', 'tanggal_distribusi', 'DATE NULL', 'kondisi');

        // 3. sarpras_ruangan
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'bangunan_id', 'BIGINT UNSIGNED NULL', 'kode_ruangan');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'lantai', 'INT NOT NULL DEFAULT 1', 'bangunan_id');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'jenis_ruangan', "VARCHAR(100) NOT NULL DEFAULT 'Ruang Kelas'", 'nama_ruangan');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'panjang', 'DECIMAL(10,2) DEFAULT 0.00', 'kapasitas');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'lebar', 'DECIMAL(10,2) DEFAULT 0.00', 'panjang');
        self::addColumnIfNotExists($pdo, 'sarpras_ruangan', 'luas', 'DECIMAL(10,2) DEFAULT 0.00', 'lebar');

        // 4. sarpras_bangunan
        self::addColumnIfNotExists($pdo, 'sarpras_bangunan', 'tanah_id', 'BIGINT UNSIGNED NULL', 'id');

        // 5. sarpras_peminjaman
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'jumlah', 'INT NOT NULL DEFAULT 1', 'tanggal_kembali');
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'keterangan', 'TEXT NULL', 'catatan');
        self::addColumnIfNotExists($pdo, 'sarpras_peminjaman', 'peminjam', 'VARCHAR(150) NULL', 'nama_peminjam');
    }

    /**
     * Migration 16: Re-verify critical sarpras_barang columns
     * migration015 may have been recorded as applied on the server but the columns
     * failed to be added (e.g. AFTER clause referenced a column that also didn't exist yet).
     * This migration adds each column individually without AFTER to guarantee they exist.
     */
    private static function migration016FixSarprasBarangMissingCols(PDO $pdo): void
    {
        // sarpras_barang - add missing columns one by one (no AFTER to avoid dependency issues)
        $barangCols = [
            'tanggal_perolehan' => 'DATE NULL',
            'tahun_pengadaan'   => 'VARCHAR(4) NULL',
            'golongan_id'       => 'INT NULL',
            'kelompok_id'       => 'INT NULL',
            'asal_anggaran_id'  => 'INT NULL',
            'dipakai'           => 'INT DEFAULT 0',
            'masa_manfaat'      => 'INT DEFAULT 5',
            'harga_perolehan'   => 'DECIMAL(15,2) DEFAULT 0.00',
            'sumber_dana'       => 'VARCHAR(100) NULL',
        ];
        foreach ($barangCols as $col => $def) {
            if (!self::hasColumn($pdo, 'sarpras_barang', $col)) {
                try {
                    $pdo->exec("ALTER TABLE `sarpras_barang` ADD COLUMN `{$col}` {$def}");
                } catch (Throwable $e) {}
            }
        }

        // sarpras_distribusi
        if (!self::hasColumn($pdo, 'sarpras_distribusi', 'kondisi')) {
            try { $pdo->exec("ALTER TABLE `sarpras_distribusi` ADD COLUMN `kondisi` ENUM('Baik','Rusak Ringan','Rusak Berat') NOT NULL DEFAULT 'Baik'"); } catch (Throwable $e) {}
        }
        if (!self::hasColumn($pdo, 'sarpras_distribusi', 'tanggal_distribusi')) {
            try { $pdo->exec("ALTER TABLE `sarpras_distribusi` ADD COLUMN `tanggal_distribusi` DATE NULL"); } catch (Throwable $e) {}
        }

        // sarpras_ruangan
        $ruanganCols = [
            'bangunan_id'   => 'BIGINT UNSIGNED NULL',
            'lantai'        => 'INT NOT NULL DEFAULT 1',
            'jenis_ruangan' => "VARCHAR(100) NOT NULL DEFAULT 'Ruang Kelas'",
            'panjang'       => 'DECIMAL(10,2) DEFAULT 0.00',
            'lebar'         => 'DECIMAL(10,2) DEFAULT 0.00',
            'luas'          => 'DECIMAL(10,2) DEFAULT 0.00',
        ];
        foreach ($ruanganCols as $col => $def) {
            if (!self::hasColumn($pdo, 'sarpras_ruangan', $col)) {
                try { $pdo->exec("ALTER TABLE `sarpras_ruangan` ADD COLUMN `{$col}` {$def}"); } catch (Throwable $e) {}
            }
        }

        // sarpras_bangunan
        if (!self::hasColumn($pdo, 'sarpras_bangunan', 'tanah_id')) {
            try { $pdo->exec("ALTER TABLE `sarpras_bangunan` ADD COLUMN `tanah_id` BIGINT UNSIGNED NULL"); } catch (Throwable $e) {}
        }

        // sarpras_pemeliharaan
        if (self::hasTable($pdo, 'sarpras_pemeliharaan')) {
            if (!self::hasColumn($pdo, 'sarpras_pemeliharaan', 'judul_laporan')) {
                try { $pdo->exec("ALTER TABLE `sarpras_pemeliharaan` ADD COLUMN `judul_laporan` VARCHAR(200) NOT NULL DEFAULT 'Laporan Kerusakan'"); } catch (Throwable $e) {}
            }
            if (!self::hasColumn($pdo, 'sarpras_pemeliharaan', 'ruangan_id')) {
                try { $pdo->exec("ALTER TABLE `sarpras_pemeliharaan` ADD COLUMN `ruangan_id` INT DEFAULT NULL"); } catch (Throwable $e) {}
            }
            if (!self::hasColumn($pdo, 'sarpras_pemeliharaan', 'foto_kerusakan')) {
                try { $pdo->exec("ALTER TABLE `sarpras_pemeliharaan` ADD COLUMN `foto_kerusakan` VARCHAR(255) DEFAULT NULL"); } catch (Throwable $e) {}
            }
        }
    }

    /**
     * Migration 18: Reset dan bersihkan seluruh data dummy operasional Sarpras
     * Menjamin data tanah, bangunan, ruangan, barang, distribusi, peminjaman, pemeliharaan 0 baris (bersih)
     * Tetap mempertahankan sarpras_kategori dan tabel referensi (satuan, golongan, kelompok, asal anggaran).
     */
    private static function migration018WipeAllDummySarprasKeepKategori(PDO $pdo): void
    {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $tablesToWipe = [
            'sarpras_peminjaman',
            'sarpras_pemeliharaan',
            'sarpras_maintenance',
            'sarpras_distribusi',
            'sarpras_pengajuan',
            'sarpras_barang',
            'sarpras_ruangan',
            'sarpras_bangunan',
            'sarpras_tanah'
        ];

        foreach ($tablesToWipe as $tbl) {
            try {
                if (self::hasTable($pdo, $tbl)) {
                    try {
                        $pdo->exec("TRUNCATE TABLE `{$tbl}`;");
                    } catch (Throwable $e) {
                        $pdo->exec("DELETE FROM `{$tbl}`;");
                        $pdo->exec("ALTER TABLE `{$tbl}` AUTO_INCREMENT = 1;");
                    }
                }
            } catch (Throwable $e) {}
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

        // Bersihkan foto barang dummy yang mungkin tersisa di public/uploads/sarpras
        if (defined('BASE_PATH')) {
            $uploadDir = BASE_PATH . '/public/uploads/sarpras';
            if (is_dir($uploadDir)) {
                $files = glob($uploadDir . '/sarpras_*.*');
                if (is_array($files)) {
                    foreach ($files as $f) {
                        if (is_file($f)) {
                            @unlink($f);
                        }
                    }
                }
            }
        }
    }

    /**
     * 019. Alter sarpras_tanah: jadikan no_sertifikat nullable dan default safe
     */
    private static function migration019AlterSarprasTanahNullableCols(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'sarpras_tanah')) {
            try {
                $pdo->exec("ALTER TABLE `sarpras_tanah` MODIFY COLUMN `no_sertifikat` VARCHAR(150) NULL DEFAULT NULL;");
            } catch (Throwable $e) {}
            try {
                $pdo->exec("ALTER TABLE `sarpras_tanah` MODIFY COLUMN `status_kepemilikan` VARCHAR(50) NOT NULL DEFAULT 'SHM';");
            } catch (Throwable $e) {}
            try {
                $pdo->exec("ALTER TABLE `sarpras_tanah` MODIFY COLUMN `alamat_lokasi` TEXT NULL DEFAULT NULL;");
            } catch (Throwable $e) {}
            try {
                $pdo->exec("ALTER TABLE `sarpras_tanah` MODIFY COLUMN `gambar_sertifikat` TEXT NULL DEFAULT NULL;");
            } catch (Throwable $e) {}
            try {
                $pdo->exec("ALTER TABLE `sarpras_tanah` MODIFY COLUMN `keterangan` TEXT NULL DEFAULT NULL;");
            } catch (Throwable $e) {}
            try {
                $pdo->exec("ALTER TABLE `sarpras_tanah` MODIFY COLUMN `tahun_perolehan` VARCHAR(4) NULL DEFAULT NULL;");
            } catch (Throwable $e) {}
        }
    }

    /**
     * 020. Sarpras Mobile Remember Tokens (Sesi Selamanya / Sekali Login)
     */
    private static function migration020CreateSarprasRememberTokens(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sarpras_remember_tokens` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `token_hash` VARCHAR(64) NOT NULL,
                `device_name` VARCHAR(150) DEFAULT NULL,
                `user_agent` VARCHAR(255) DEFAULT NULL,
                `ip_address` VARCHAR(45) DEFAULT NULL,
                `expires_at` DATETIME NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_used_at` DATETIME DEFAULT NULL,
                INDEX `idx_srt_user` (`user_id`),
                INDEX `idx_srt_hash` (`token_hash`),
                INDEX `idx_srt_expires` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    /**
     * 021. Kelola SPMB Tables (spmb_group, spmb_pendaftar, spmb_pengembalian)
     */
    private static function migration021CreateSpmbTables(PDO $pdo): void
    {
        // 1. Group / Tahun SPMB
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_group` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_group` VARCHAR(100) NOT NULL,
                `tahun_akademik_id` INT NULL,
                `tahun_ajaran` VARCHAR(50) NOT NULL,
                `gelombang_default` VARCHAR(50) DEFAULT 'Gelombang 1',
                `biaya_formulir` DECIMAL(12,2) DEFAULT 0,
                `biaya_pindahan` DECIMAL(12,2) DEFAULT 0,
                `kuota_paud` INT DEFAULT 50,
                `kuota_sd` INT DEFAULT 100,
                `kuota_smp` INT DEFAULT 100,
                `kuota_sma` INT DEFAULT 100,
                `tanggal_buka` DATE NULL,
                `tanggal_tutup` DATE NULL,
                `tanggal_patokan_umur` DATE NULL DEFAULT '2027-07-01',
                `is_active` TINYINT(1) DEFAULT 0,
                `keterangan` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_spmb_group_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Data Calon Siswa SPMB (Siswa Baru & Pindahan)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_pendaftar` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `group_id` INT NOT NULL,
                `jenis_pendaftaran` ENUM('Siswa Baru', 'Pindahan', 'Daftar Tunggu') NOT NULL DEFAULT 'Siswa Baru',
                `nomor_pendaftaran` VARCHAR(50) NOT NULL UNIQUE,
                `tanggal_daftar` DATE NOT NULL,
                `gelombang` VARCHAR(50) DEFAULT 'Gelombang 1',
                `jenjang` ENUM('PAUD', 'SD', 'SMP', 'SMA') NOT NULL,
                `jalur_pendaftaran` VARCHAR(50) DEFAULT 'Reguler',
                `nisn` VARCHAR(20) NULL,
                `nik` VARCHAR(20) NULL,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `nama_panggilan` VARCHAR(50) NULL,
                `jenis_kelamin` ENUM('L', 'P') NOT NULL,
                `tempat_lahir` VARCHAR(100) NULL,
                `tanggal_lahir` DATE NULL,
                `agama` VARCHAR(50) DEFAULT 'Islam',
                `anak_ke` INT NULL,
                `jumlah_saudara` INT NULL,
                `alamat` TEXT NULL,
                `rt` VARCHAR(10) NULL,
                `rw` VARCHAR(10) NULL,
                `kelurahan` VARCHAR(100) NULL,
                `kecamatan` VARCHAR(100) NULL,
                `kota` VARCHAR(100) DEFAULT 'Palu',
                `provinsi` VARCHAR(100) DEFAULT 'Sulawesi Tengah',
                `kode_pos` VARCHAR(10) NULL,
                `no_hp` VARCHAR(30) NULL,
                `email` VARCHAR(100) NULL,
                `foto` VARCHAR(255) NULL,
                `asal_sekolah` VARCHAR(150) NULL,
                `npsn_asal` VARCHAR(20) NULL,
                `kelas_tujuan` VARCHAR(50) NULL,
                `alasan_pindah` TEXT NULL,
                `nomor_surat_pindah` VARCHAR(100) NULL,
                `nama_ayah` VARCHAR(150) NULL,
                `pekerjaan_ayah` VARCHAR(100) NULL,
                `penghasilan_ayah` VARCHAR(50) NULL,
                `no_hp_ayah` VARCHAR(30) NULL,
                `nama_ibu` VARCHAR(150) NULL,
                `pekerjaan_ibu` VARCHAR(100) NULL,
                `penghasilan_ibu` VARCHAR(50) NULL,
                `no_hp_ibu` VARCHAR(30) NULL,
                `nama_wali` VARCHAR(150) NULL,
                `pekerjaan_wali` VARCHAR(100) NULL,
                `no_hp_wali` VARCHAR(30) NULL,
                `biaya_pendaftaran` DECIMAL(12,2) DEFAULT 0,
                `status_pembayaran` ENUM('Belum Lunas', 'Lunas', 'Gratis') DEFAULT 'Belum Lunas',
                `bukti_bayar` VARCHAR(255) NULL,
                `status_berkas` ENUM('Belum Lengkap', 'Lengkap', 'Perlu Perbaikan') DEFAULT 'Belum Lengkap',
                `status_kelulusan` ENUM('Menunggu Seleksi', 'Lolos Berkas', 'Lulus / Diterima', 'Cadangan', 'Tidak Lulus', 'Dibatalkan') DEFAULT 'Menunggu Seleksi',
                `catatan` TEXT NULL,
                `created_by` BIGINT UNSIGNED NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_spmb_pendaftar_group` (`group_id`),
                INDEX `idx_spmb_pendaftar_jenis` (`jenis_pendaftaran`),
                INDEX `idx_spmb_pendaftar_jenjang` (`jenjang`),
                INDEX `idx_spmb_pendaftar_status` (`status_kelulusan`),
                INDEX `idx_spmb_pendaftar_tgl` (`tanggal_daftar`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Pengembalian Formulir / Berkas / Refund (Siswa Baru & Pindahan)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_pengembalian` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pendaftar_id` INT NOT NULL,
                `nomor_pengembalian` VARCHAR(50) NOT NULL UNIQUE,
                `tanggal_pengembalian` DATE NOT NULL,
                `jenis_pengembalian` ENUM('Pengembalian Formulir', 'Pengembalian Berkas', 'Pengembalian Dana / Refund', 'Pembatalan Pendaftaran') DEFAULT 'Pengembalian Formulir',
                `alasan` TEXT NOT NULL,
                `nominal_refund` DECIMAL(12,2) DEFAULT 0,
                `status` ENUM('Diajukan', 'Diproses', 'Selesai', 'Ditolak') DEFAULT 'Selesai',
                `penerima_berkas` VARCHAR(150) NULL,
                `petugas_penerima` VARCHAR(150) NULL,
                `dokumen_bukti` VARCHAR(255) NULL,
                `catatan` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_spmb_pengembalian_pendaftar` (`pendaftar_id`),
                INDEX `idx_spmb_pengembalian_tgl` (`tanggal_pengembalian`),
                INDEX `idx_spmb_pengembalian_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 4. Seed default group jika belum ada
        $countGroup = (int)$pdo->query("SELECT COUNT(*) FROM `spmb_group`")->fetchColumn();
        if ($countGroup === 0) {
            $pdo->exec("
                INSERT INTO `spmb_group` (
                    `nama_group`, `tahun_ajaran`, `gelombang_default`, `biaya_formulir`,
                    `kuota_paud`, `kuota_sd`, `kuota_smp`, `kuota_sma`,
                    `tanggal_buka`, `tanggal_tutup`, `is_active`, `keterangan`
                ) VALUES (
                    'SPMB 2026/2027', '2026/2027', 'Gelombang 1', 250000.00,
                    50, 100, 100, 100,
                    '2026-01-01', '2026-07-31', 1, 'Penerimaan Murid Baru Tahun Pelajaran 2026/2027 SIT Bina Insan Palu'
                );
            ");
        }
    }

    /**
     * Migration 022: Server WhatsApp Gateway & Logs
     */
    private static function migration022CreateWaGatewayTables(PDO $pdo): void
    {
        // 1. Tabel riwayat pengiriman pesan WhatsApp Gateway
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `wa_gateway_logs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `phone_number` VARCHAR(35) NOT NULL,
                `message` TEXT NOT NULL,
                `module` VARCHAR(60) NOT NULL DEFAULT 'system',
                `status` ENUM('success', 'failed', 'pending') NOT NULL DEFAULT 'pending',
                `response_data` TEXT NULL,
                `sent_by` INT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_wa_phone` (`phone_number`),
                INDEX `idx_wa_status` (`status`),
                INDEX `idx_wa_module` (`module`),
                INDEX `idx_wa_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Default settings untuk WA Gateway
        $defaultWaSettings = [
            'wa_gateway_enabled' => '0',
            'wa_gateway_server_name' => 'WA Gateway eportal',
            'wa_gateway_provider' => 'fonnte',
            'wa_gateway_api_url' => 'https://api.fonnte.com/send',
            'wa_gateway_api_key' => '',
            'wa_gateway_sender_number' => '',
            'wa_gateway_footer_note' => 'Pesan otomatis dikirim melalui Portal BIP.'
        ];

        $stmtCheck = $pdo->prepare("SELECT 1 FROM `settings` WHERE `setting_key` = ?");
        $stmtInsert = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)");

        foreach ($defaultWaSettings as $key => $val) {
            $stmtCheck->execute([$key]);
            if (!$stmtCheck->fetch()) {
                $stmtInsert->execute([$key, $val]);
            }
        }
    }

    /**
     * Migration 023: Kolom Formulir Biodata Lengkap SPMB & Pengaturan Dropdown
     */
    private static function migration023SyncSpmbBiodataLengkapColumns(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            // Data Calon Siswa
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kategori_pendaftar', "VARCHAR(80) NULL DEFAULT 'Umum (Luar Bina Insan)'", 'jalur_pendaftaran');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nama_rekomendasi', 'VARCHAR(150) NULL', 'kategori_pendaftar');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'no_kk', 'VARCHAR(30) NULL', 'nik');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'umur', 'VARCHAR(50) NULL', 'tanggal_lahir');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'no_akta_lahir', 'VARCHAR(60) NULL', 'umur');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'metode_pembayaran', "VARCHAR(50) NOT NULL DEFAULT 'Tunai'", 'status_pembayaran');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'alergi', 'VARCHAR(150) NULL', 'jumlah_saudara');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tinggi_badan', 'INT NULL', 'alergi');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berat_badan', 'INT NULL', 'tinggi_badan');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'lingkar_kepala', 'INT NULL', 'berat_badan');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'hobi', 'VARCHAR(100) NULL', 'lingkar_kepala');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'cita_cita', 'VARCHAR(100) NULL', 'hobi');

            // Data Sekolah Asal
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'alamat_sekolah_asal', 'TEXT NULL', 'npsn_asal');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'file_screenshot_dapodik', 'VARCHAR(255) NULL', 'alamat_sekolah_asal');

            // Data Alamat & Tempat Tinggal
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'dusun', 'VARCHAR(100) NULL', 'rw');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'lintang', 'VARCHAR(50) NULL', 'kode_pos');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'bujur', 'VARCHAR(50) NULL', 'lintang');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tempat_tinggal', 'VARCHAR(100) NULL', 'bujur');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'moda_transportasi', 'VARCHAR(100) NULL', 'tempat_tinggal');

            // Data Ibu
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nik_ibu', 'VARCHAR(30) NULL', 'nama_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tahun_lahir_ibu', 'VARCHAR(10) NULL', 'nik_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'pendidikan_ibu', 'VARCHAR(50) NULL', 'tahun_lahir_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kantor_ibu', 'VARCHAR(150) NULL', 'penghasilan_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'jabatan_ibu', 'VARCHAR(100) NULL', 'kantor_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kebutuhan_khusus_ibu', 'VARCHAR(100) NULL', 'jabatan_ibu');

            // Data Ayah
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nik_ayah', 'VARCHAR(30) NULL', 'nama_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tahun_lahir_ayah', 'VARCHAR(10) NULL', 'nik_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'pendidikan_ayah', 'VARCHAR(50) NULL', 'tahun_lahir_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kantor_ayah', 'VARCHAR(150) NULL', 'penghasilan_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'jabatan_ayah', 'VARCHAR(100) NULL', 'kantor_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kebutuhan_khusus_ayah', 'VARCHAR(100) NULL', 'jabatan_ayah');

            // Kontak & Berkas Pendukung (Upload Terenkripsi)
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'no_wa', 'VARCHAR(35) NULL', 'no_hp');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_kk', 'VARCHAR(255) NULL', 'bukti_bayar');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_akta', 'VARCHAR(255) NULL', 'berkas_kk');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_ktp_ayah', 'VARCHAR(255) NULL', 'berkas_akta');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_ktp_ibu', 'VARCHAR(255) NULL', 'berkas_ktp_ayah');

            // Token & Status Pengisian Biodata
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_token', 'VARCHAR(64) NULL', 'berkas_ktp_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_status', "ENUM('Belum Diisi', 'Draft', 'Lengkap') NOT NULL DEFAULT 'Belum Diisi'", 'biodata_token');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_step', 'INT NOT NULL DEFAULT 1', 'biodata_status');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'persetujuan_data', 'TINYINT(1) NOT NULL DEFAULT 0', 'biodata_step');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_submitted_at', 'DATETIME NULL', 'persetujuan_data');

            // Indeks
            self::addIndexIfNotExists($pdo, 'spmb_pendaftar', 'idx_spmb_biodata_token', 'biodata_token', true);
            self::addIndexIfNotExists($pdo, 'spmb_pendaftar', 'idx_spmb_biodata_status', 'biodata_status');

            // Generate token untuk pendaftar yang belum memiliki token
            $emptyTokens = $pdo->query("SELECT id FROM `spmb_pendaftar` WHERE `biodata_token` IS NULL OR `biodata_token` = ''")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($emptyTokens)) {
                $stmtTok = $pdo->prepare("UPDATE `spmb_pendaftar` SET `biodata_token` = ? WHERE `id` = ?");
                foreach ($emptyTokens as $pId) {
                    $token = bin2hex(random_bytes(24));
                    $stmtTok->execute([$token, $pId]);
                }
            }
        }

        // Pengaturan Opsi Master Dropdown SPMB
        $defaultSpmbOptions = [
            'spmb_opt_alergi' => "Tidak Ada\nAlergi Makanan / Seafood / Kacang\nAlergi Susu Sapi / Laktosa\nAlergi Debu / Dingin\nAlergi Obat Tertentu\nLainnya",
            'spmb_opt_tempat_tinggal' => "Bersama Orang Tua\nWali / Keluarga\nAsrama / Pondok\nKost\nLainnya",
            'spmb_opt_transportasi' => "Jalan Kaki\nSepeda Motor\nMobil Pribadi\nAntar Jemput Sekolah\nAngkutan Umum\nOjek Online\nLainnya",
            'spmb_opt_pendidikan' => "SD / Sederajat\nSMP / Sederajat\nSMA / SMK / Sederajat\nD1 / D2 / D3\nD4 / S1 (Sarjana)\nS2 (Magister)\nS3 (Doktor)\nTidak Sekolah",
            'spmb_opt_pekerjaan' => "PNS / ASN\nTNI / Polri\nPegawai BUMN\nKaryawan Swasta\nWiraswasta / Pengusaha\nPedagang\nPetani / Peternak\nNelayan\nDokter / Tenaga Kesehatan\nGuru / Dosen\nIbu Rumah Tangga (IRT)\nBuruh\nLainnya",
            'spmb_opt_penghasilan' => "Kurang dari Rp 1.000.000\nRp 1.000.000 - Rp 3.000.000\nRp 3.000.000 - Rp 5.000.000\nRp 5.000.000 - Rp 10.000.000\nLebih dari Rp 10.000.000\nTidak Berpenghasilan",
            'spmb_opt_kebutuhan_khusus' => "Tidak Ada\nTunanetra\nTunarungu\nTunawicara\nTunadaksa\nTunagrahita\nAutis\nHiperaktif (ADHD)\nLainnya",
            'spmb_template_dapodik' => '',
            'spmb_wa_notif_enabled' => '1',
            'spmb_wa_template_biodata' => "Assalamu'alaikum Wr. Wb. Bpk/Ibu Orang Tua/Wali dari ananda {nama_siswa}.\n\nTerima kasih telah melakukan pendaftaran di Portal SPMB SIT Bina Insan Palu (No. Registrasi: {nomor_pendaftaran}).\n\nUntuk kelengkapan administrasi dan sinkronisasi data Dapodik/EMIS, silakan melengkapi Formulir Biodata Lengkap melalui tautan resmi berikut:\n👉 {link_biodata}\n\nCatatan:\n- Anda dapat menyimpan sementara (Simpan Draft) dan melanjutkannya kapan saja.\n- Siapkan foto KK, Akta Kelahiran, dan KTP Orang Tua (maks. 500 KB).\n\nTerima kasih.\nPanitia SPMB Yayasan Bina Insan Palu"
        ];

        $stmtCheck = $pdo->prepare("SELECT 1 FROM `settings` WHERE `setting_key` = ?");
        $stmtInsert = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)");

        foreach ($defaultSpmbOptions as $key => $val) {
            $stmtCheck->execute([$key]);
            if (!$stmtCheck->fetch()) {
                $stmtInsert->execute([$key, $val]);
            }
        }
    }

    /**
     * 024. Tambah tanggal_patokan_umur pada spmb_group untuk hitung umur pendaftar (default 2027-07-01)
     * Dapat diatur per group SPMB agar setiap tahun ajaran baru bisa disesuaikan.
     */
    private static function migration024AddSpmbGroupTanggalPatokanUmur(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_group')) {
            self::addColumnIfNotExists($pdo, 'spmb_group', 'tanggal_patokan_umur', "DATE NULL DEFAULT '2027-07-01'", 'tanggal_tutup');

            // Pastikan group yang sudah ada terisi tanggal_patokan_umur = '2027-07-01'
            $pdo->exec("UPDATE `spmb_group` SET `tanggal_patokan_umur` = '2027-07-01' WHERE `tanggal_patokan_umur` IS NULL OR `tanggal_patokan_umur` = '0000-00-00'");

            // Pastikan kolom umur pada spmb_pendaftar sudah ada
            if (self::hasTable($pdo, 'spmb_pendaftar')) {
                self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'umur', 'VARCHAR(50) NULL', 'tanggal_lahir');

                // Sinkronkan / perbarui umur calon siswa yang sudah terdaftar berdasarkan patokan umur group-nya
                try {
                    $pendaftarRows = $pdo->query("
                        SELECT p.id, p.tanggal_lahir, g.tanggal_patokan_umur
                        FROM `spmb_pendaftar` p
                        LEFT JOIN `spmb_group` g ON g.id = p.group_id
                        WHERE p.tanggal_lahir IS NOT NULL AND p.tanggal_lahir != ''
                    ")->fetchAll(PDO::FETCH_ASSOC);

                    if (!empty($pendaftarRows)) {
                        $stmtUpdateUmur = $pdo->prepare("UPDATE `spmb_pendaftar` SET `umur` = ? WHERE `id` = ?");
                        foreach ($pendaftarRows as $row) {
                            try {
                                $tglLahir = new DateTime($row['tanggal_lahir']);
                                $patokan = new DateTime(!empty($row['tanggal_patokan_umur']) ? $row['tanggal_patokan_umur'] : '2027-07-01');
                                if ($tglLahir <= $patokan) {
                                    $diff = $patokan->diff($tglLahir);
                                    $umurStr = $diff->y . ' Tahun' . ($diff->m > 0 ? ' ' . $diff->m . ' Bulan' : '');
                                    $stmtUpdateUmur->execute([$umurStr, $row['id']]);
                                }
                            } catch (Throwable $e) {}
                        }
                    }
                } catch (Throwable $e) {}
            }
        }
    }

    private static function migration025AddKategoriPendaftarColumn(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kategori_pendaftar', "VARCHAR(80) NULL DEFAULT 'Umum (Luar Bina Insan)'", 'jalur_pendaftaran');

            // Defaultkan data pendaftar yang sudah ada
            $pdo->exec("
                UPDATE `spmb_pendaftar` 
                SET `kategori_pendaftar` = 'Umum (Luar Bina Insan)',
                    `jalur_pendaftaran` = 'Umum (Luar Bina Insan)'
                WHERE `kategori_pendaftar` IS NULL OR `kategori_pendaftar` = '' OR `jalur_pendaftaran` = 'Reguler'
            ");
        }
    }

    /**
     * 026. Tambah kolom biaya_pindahan pada spmb_group untuk biaya pendaftaran siswa pindahan custom per group
     */
    private static function migration026AddSpmbGroupBiayaPindahan(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_group')) {
            self::addColumnIfNotExists($pdo, 'spmb_group', 'biaya_pindahan', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00', 'biaya_formulir');

            // Defaultkan biaya_pindahan group jika masih 0, disamakan dengan biaya_formulir
            $pdo->exec("
                UPDATE `spmb_group` 
                SET `biaya_pindahan` = `biaya_formulir`
                WHERE `biaya_pindahan` IS NULL OR `biaya_pindahan` = 0.00
            ");
        }
    }

    /**
     * 027. Fitur Surat Pernyataan Komitmen Orang Tua & TTD Digital Terenkripsi
     */
    private static function migration027AddSpmbSuratKomitmenFeatures(PDO $pdo): void
    {
        // 1. Kolom tanda tangan & status komitmen pada spmb_pendaftar
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'status_ttd_komitmen', "ENUM('Belum TTD','Sudah TTD') NOT NULL DEFAULT 'Belum TTD'", 'biodata_submitted_at');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_ayah', 'MEDIUMTEXT NULL', 'status_ttd_komitmen');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_ibu', 'MEDIUMTEXT NULL', 'ttd_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_nama_ayah', 'VARCHAR(150) NULL', 'ttd_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_nama_ibu', 'VARCHAR(150) NULL', 'ttd_nama_ayah');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_submitted_at', 'DATETIME NULL', 'ttd_nama_ibu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_ip_address', 'VARCHAR(45) NULL', 'ttd_submitted_at');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_user_agent', 'TEXT NULL', 'ttd_ip_address');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_catatan', 'TEXT NULL', 'ttd_user_agent');
        }

        // 2. Tabel Template Surat Pernyataan Komitmen per Unit (PAUD, SD, SMP, SMA)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_surat_template` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `jenjang` ENUM('PAUD', 'SD', 'SMP', 'SMA') NOT NULL UNIQUE,
                `judul_surat` VARCHAR(255) NOT NULL,
                `nama_sekolah` VARCHAR(255) NOT NULL,
                `kop_gambar` VARCHAR(255) NULL,
                `isi_template` LONGTEXT NOT NULL,
                `catatan_bawah` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Seed template default untuk 4 unit jika belum ada
        $units = [
            'SD' => [
                'nama' => 'SD Islam Terpadu Bina Insan Palu',
                'jam_pulang' => "<li>Kelas 1–2: pukul 14.15 WITA.</li>\n      <li>Kelas 3–6: pukul 16.00 WITA.</li>",
            ],
            'SMP' => [
                'nama' => 'SMP Islam Terpadu Bina Insan Palu',
                'jam_pulang' => "<li>Kelas 7–9: pukul 16.00 WITA.</li>",
            ],
            'SMA' => [
                'nama' => 'SMA Islam Terpadu Bina Insan Palu',
                'jam_pulang' => "<li>Kelas 10–12: pukul 16.00 WITA.</li>",
            ],
            'PAUD' => [
                'nama' => 'PAUD Islam Terpadu Bina Insan Palu',
                'jam_pulang' => "<li>Kelompok Bermain & TK: pukul 11.30 WITA.</li>",
            ]
        ];

        $checkStmt = $pdo->prepare("SELECT 1 FROM `spmb_surat_template` WHERE `jenjang` = ?");
        $insertStmt = $pdo->prepare("
            INSERT INTO `spmb_surat_template` 
            (`jenjang`, `judul_surat`, `nama_sekolah`, `kop_gambar`, `isi_template`, `catatan_bawah`, `created_at`, `updated_at`)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        foreach ($units as $jenjang => $u) {
            $checkStmt->execute([$jenjang]);
            if (!$checkStmt->fetch()) {
                $namaSekolah = $u['nama'];
                $jamPulang = $u['jam_pulang'];
                
                $isi = '<p style="text-align: center; font-weight: bold; margin-bottom: 20px; font-size: 14pt;">BISMILLAHIRROHMANIRROHIM</p>' . "\n\n" .
'<p>Dengan mengharapkan Ridho Allah Yang Maha Kuasa, saya bertanda tangan di bawah ini:</p>' . "\n\n" .
'<table style="width: 100%; margin-left: 15px; margin-bottom: 15px; border-collapse: collapse;">' . "\n" .
'  <tr><td style="width: 160px;">Nama Orang tua</td><td></td><td></td></tr>' . "\n" .
'  <tr><td style="padding-left: 20px;">Ayah</td><td style="width: 15px;">:</td><td><strong>{nama_ayah}</strong></td></tr>' . "\n" .
'  <tr><td style="padding-left: 20px;">Ibu</td><td style="width: 15px;">:</td><td><strong>{nama_ibu}</strong></td></tr>' . "\n" .
'</table>' . "\n\n" .
'<p>Adalah orang tua dari murid ' . $namaSekolah . ' :</p>' . "\n\n" .
'<table style="width: 100%; margin-left: 15px; margin-bottom: 20px; border-collapse: collapse;">' . "\n" .
'  <tr><td style="width: 160px;">Nama Anak</td><td style="width: 15px;">:</td><td><strong>{nama_anak}</strong></td></tr>' . "\n" .
'</table>' . "\n\n" .
'<p>Sebagai bagian dari ikhtiar bersama dalam mendampingi pendidikan dan perkembangan anak, saya berkomitmen untuk bekerja sama dengan ' . $namaSekolah . ' serta memenuhi ketentuan yang berlaku sebagai berikut:</p>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">A. PENDAMPINGAN PENDIDIKAN DAN PEMBINAAN ANAK</h4>' . "\n" .
'<ol style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Bekerja sama dengan guru dan sekolah dalam mendampingi pendidikan dan perkembangan anak, terutama dalam:' . "\n" .
'    <ul style="list-style-type: lower-alpha; margin-left: 20px; padding-left: 0;">' . "\n" .
'      <li>Pelaksanaan <strong>shalat lima waktu</strong>.</li>' . "\n" .
'      <li>Pembiasaan membaca <strong>buku jilid dan tilawah Al-Qur\'an</strong>.</li>' . "\n" .
'      <li>Perkembangan <strong>tahfidz, bacaan Al-Qur\'an, doa, dan bacaan shalat</strong>.</li>' . "\n" .
'      <li>Perkembangan <strong>akhlak dan budi pekerti</strong>.</li>' . "\n" .
'      <li>Pendampingan dalam <strong>penggunaan gadget</strong>.</li>' . "\n" .
'      <li>Perkembangan <strong>pembelajaran akademik</strong>.</li>' . "\n" .
'    </ul>' . "\n" .
'  </li>' . "\n" .
'  <li>Membantu anak mengulang hafalan, melakukan <strong>murojaah</strong>, atau menambah hafalan di rumah sesuai target yang telah direncanakan.</li>' . "\n" .
'  <li>Membaca dan mengisi <strong>lembar yaumian</strong> yang terdapat dalam buku penghubung anak.</li>' . "\n" .
'  <li>Memperhatikan dan melaksanakan pesan atau informasi dari guru dan yayasan yang ditujukan kepada anak maupun orang tua, baik melalui buku penghubung maupun media informasi lainnya.</li>' . "\n" .
'</ol>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">B. KEDISIPLINAN DAN KEHADIRAN</h4>' . "\n" .
'<ol start="5" style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Mendukung anak untuk memenuhi kehadiran minimal 85% setiap semester.</li>' . "\n" .
'  <li>Membantu anak hadir tepat waktu di sekolah, yaitu pukul 07.00 WITA.</li>' . "\n" .
'  <li>Apabila anak datang terlambat, orang tua akan menerima pemberitahuan keterlambatan dari wali kelas.</li>' . "\n" .
'  <li>Apabila keterlambatan terjadi untuk keempat kalinya dalam bulan yang sama, sekolah akan melakukan koordinasi dengan orang tua/wali dan anak dapat dipulangkan sesuai ketentuan sekolah.</li>' . "\n" .
'  <li>Mematuhi tata tertib dan ketentuan kedisiplinan yang berlaku di ' . $namaSekolah . '.</li>' . "\n" .
'</ol>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">C. PENJEMPUTAN DAN KEAMANAN ANAK</h4>' . "\n" .
'<ol start="10" style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Menjemput anak sesuai dengan jadwal kepulangan yang telah ditentukan:' . "\n" .
'    <ul style="list-style-type: lower-alpha; margin-left: 20px; padding-left: 0;">' . "\n" .
'      ' . $jamPulang . "\n" .
'    </ul>' . "\n" .
'  </li>' . "\n" .
'  <li>Mengupayakan penjemputan anak <strong>paling lambat 30 menit</strong> setelah waktu kepulangan sekolah.</li>' . "\n" .
'  <li>Menginformasikan kepada pihak sekolah apabila terdapat kondisi tertentu yang menyebabkan keterlambatan penjemputan.</li>' . "\n" .
'  <li>Tidak mengizinkan anak membawa <strong>benda tajam, perhiasan, barang berharga, maupun handphone (HP)</strong> ke sekolah.</li>' . "\n" .
'</ol>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">D. KOMUNIKASI DAN KEMITRAAN ORANG TUA</h4>' . "\n" .
'<ol start="14" style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Melakukan konsultasi secara berkala dengan <strong>kepala sekolah, wali kelas, atau guru mata pelajaran</strong> terkait perkembangan anak.</li>' . "\n" .
'  <li>Menjalin hubungan silaturahmi yang baik dengan <strong>guru, yayasan, dan sesama orang tua/wali peserta didik</strong>.</li>' . "\n" .
'  <li>Mengikuti kegiatan <strong>parenting, seminar, dan pelatihan</strong> yang diselenggarakan oleh sekolah sebagai bagian dari penguatan peran orang tua dalam pendidikan anak.</li>' . "\n" .
'</ol>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">E. KEGIATAN DAN PROGRAM SEKOLAH</h4>' . "\n" .
'<ol start="17" style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Mengikutsertakan anak dalam <strong>kegiatan kunjungan edukatif dan kegiatan ekstrakurikuler</strong> yang diselenggarakan sekolah, serta mendampingi apabila diperlukan.</li>' . "\n" .
'  <li>Tidak mengadakan <strong>perayaan ulang tahun</strong> di lingkungan sekolah. Kegiatan berbagi kepada teman diperbolehkan dengan tetap berkoordinasi dengan pihak sekolah.</li>' . "\n" .
'</ol>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">F. PEMBIAYAAN PENDIDIKAN</h4>' . "\n" .
'<ol start="19" style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Memenuhi kewajiban <strong>infaq pendidikan anak</strong> sesuai ketentuan yang telah ditetapkan, meliputi:' . "\n" .
'    <ul style="list-style-type: lower-alpha; margin-left: 20px; padding-left: 0;">' . "\n" .
'      <li><strong>Investasi Penyelenggaraan Pendidikan</strong>, dibayarkan paling lambat tanggal 10 pada bulan berjalan.</li>' . "\n" .
'      <li><strong>Biaya kegiatan</strong>, sesuai anggaran dan waktu pelaksanaan kegiatan.</li>' . "\n" .
'      <li><strong>Buku paket</strong> sesuai kebutuhan dan ketentuan sekolah.</li>' . "\n" .
'    </ul>' . "\n" .
'  </li>' . "\n" .
'</ol>' . "\n\n" .
'<h4 style="margin-top: 18px; margin-bottom: 6px;">G. KOMITMEN SEBAGAI KELUARGA BINA INSAN</h4>' . "\n" .
'<ol start="20" style="margin-left: 20px; padding-left: 0; line-height: 1.6;">' . "\n" .
'  <li>Menjadi bagian dari keluarga besar ' . $namaSekolah . ' serta turut menjaga nama baik sekolah.</li>' . "\n" .
'  <li>Mendukung terciptanya lingkungan pendidikan yang <strong>aman, nyaman, positif, dan kondusif</strong> bagi seluruh murid.</li>' . "\n" .
'  <li>Menjadikan <strong>rumah dan sekolah sebagai mitra yang saling menguatkan</strong> dalam mendampingi pendidikan, pembinaan, dan perkembangan anak.</li>' . "\n" .
'</ol>' . "\n\n" .
'<p style="margin-top: 25px; line-height: 1.6;">Demikian pernyataan komitmen ini saya buat dengan <strong>sadar, sukarela, dan penuh tanggung jawab</strong> sebagai bentuk kesediaan untuk bekerja sama dengan ' . $namaSekolah . ' dalam mendampingi pendidikan dan perkembangan anak.</p>' . "\n\n" .
'<p style="margin-top: 15px; line-height: 1.6;">Semoga Allah Subhanahu wa Ta\'ala memberikan kemudahan dan keberkahan dalam setiap ikhtiar kita dalam mendidik generasi yang beriman, berakhlak, dan unggul.</p>';

                $insertStmt->execute([
                    $jenjang,
                    'PERNYATAAN KOMITMEN ORANG TUA/WALI MURID',
                    $namaSekolah,
                    null,
                    $isi,
                    'Catatan: Dokumen ini disimpan di arsip sekolah sebagai bukti komitmen resmi orang tua/wali murid.'
                ]);
            }
        }
    }

    /**
     * Migration 028: Kolom Pengembalian Berkas & Surat Kesanggupan Calon Siswa
     */
    private static function migration028AddPengembalianBerkasFeatures(PDO $pdo): void
    {
        // 1. Tambah kolom surat_kesanggupan
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'surat_kesanggupan', 'VARCHAR(255) NULL', 'status_berkas');
        // 2. Tambah kolom tanggal_kembali_berkas
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tanggal_kembali_berkas', 'DATETIME NULL', 'surat_kesanggupan');
        // 3. Tambah kolom catatan_berkas
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'catatan_berkas', 'TEXT NULL', 'tanggal_kembali_berkas');
        // 4. Tambah kolom petugas_verifikasi_berkas
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'petugas_verifikasi_berkas', 'VARCHAR(100) NULL', 'catatan_berkas');
        // 5. Tambah kolom is_data_sesuai
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'is_data_sesuai', 'TINYINT(1) DEFAULT 0', 'petugas_verifikasi_berkas');

        // 6. Modifikasi status_berkas agar mencakup 'Belum Dikembalikan'
        try {
            $pdo->exec("ALTER TABLE `spmb_pendaftar` MODIFY COLUMN `status_berkas` ENUM('Belum Dikembalikan', 'Belum Lengkap', 'Lengkap', 'Perlu Perbaikan') DEFAULT 'Belum Dikembalikan'");
            $pdo->exec("UPDATE `spmb_pendaftar` SET `status_berkas` = 'Belum Dikembalikan' WHERE `status_berkas` = 'Belum Lengkap' OR `status_berkas` IS NULL");
        } catch (Throwable $e) {}
    }

    /**
     * Migration 029: Fitur Penetapan Kelulusan & Notifikasi WA SPMB
     */
    private static function migration029AddSpmbKelulusanFeatures(PDO $pdo): void
    {
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_kelulusan_sent_at', 'DATETIME NULL', 'status_kelulusan');
    }

    /**
     * Migration 030: Fitur Hasil Screening Psikolog SPMB (Berkas PDF & Status)
     */
    private static function migration030AddSpmbScreeningPsikolog(PDO $pdo): void
    {
        // 1. Buat tabel spmb_screening_psikolog jika belum ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_screening_psikolog` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pendaftar_id` INT NOT NULL UNIQUE,
                `file_pdf` VARCHAR(255) NOT NULL,
                `file_name_original` VARCHAR(255) NULL,
                `file_size` INT NULL DEFAULT 0,
                `status_rekomendasi` VARCHAR(50) DEFAULT 'Direkomendasikan',
                `catatan` TEXT NULL,
                `nama_psikolog` VARCHAR(150) NULL,
                `tanggal_screening` DATE NULL,
                `uploaded_by` INT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_pendaftar_id` (`pendaftar_id`),
                INDEX `idx_status_rekomendasi` (`status_rekomendasi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Tambah kolom di spmb_pendaftar untuk lookup cepat
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'file_screening_psikolog', 'VARCHAR(255) NULL', 'status_kelulusan');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'status_screening_psikolog', 'VARCHAR(50) NULL', 'file_screening_psikolog');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'catatan_screening_psikolog', 'TEXT NULL', 'status_screening_psikolog');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tgl_screening_psikolog', 'DATE NULL', 'catatan_screening_psikolog');
    }

    /**
     * Migration 031: Fix sarpras_barang nullable ruangan_id & longtext foto
     */
    private static function migration031FixSarprasBarangFotoAndRuangan(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'sarpras_barang')) {
            try {
                $pdo->exec("ALTER TABLE `sarpras_barang` MODIFY COLUMN `ruangan_id` INT NULL DEFAULT NULL");
            } catch (Throwable $e) {}
            try {
                $pdo->exec("ALTER TABLE `sarpras_barang` MODIFY COLUMN `foto` LONGTEXT NULL");
            } catch (Throwable $e) {}
        }
    }

    /**
     * Migration 032: Tambah kolom riwayat broadcast WA link hasil psikolog
     */
    private static function migration032AddSpmbScreeningPsikologWaBroadcast(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_screening_psikolog')) {
            self::addColumnIfNotExists($pdo, 'spmb_screening_psikolog', 'wa_sent_at', 'DATETIME NULL', 'catatan');
            self::addColumnIfNotExists($pdo, 'spmb_screening_psikolog', 'wa_sent_count', 'INT NOT NULL DEFAULT 0', 'wa_sent_at');
            self::addColumnIfNotExists($pdo, 'spmb_screening_psikolog', 'last_wa_phone', 'VARCHAR(30) NULL', 'wa_sent_count');
            self::addColumnIfNotExists($pdo, 'spmb_screening_psikolog', 'last_wa_status', 'VARCHAR(50) NULL', 'last_wa_phone');
        }
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_psikolog_sent_at', 'DATETIME NULL', 'tgl_screening_psikolog');
        }
    }

    /**
     * Migration 033: Fitur Observasi Awal SPMB (Grup Pertanyaan, Butir Pertanyaan, Respon & Jawaban Orang Tua)
     */
    private static function migration033AddSpmbObservasiAwal(PDO $pdo): void
    {
        // 1. Tabel Grup Pertanyaan Observasi Awal per Unit
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_group` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `jenjang` VARCHAR(20) NOT NULL DEFAULT 'ALL',
                `nama_group` VARCHAR(150) NOT NULL,
                `deskripsi` TEXT NULL,
                `urutan` INT NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_jenjang_urutan` (`jenjang`, `urutan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Tabel Butir Pertanyaan Observasi Awal (Dapat dikustomisasi pilihan jawaban & bobot skor)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_pertanyaan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `group_id` INT NOT NULL,
                `jenjang` VARCHAR(20) NOT NULL DEFAULT 'ALL',
                `pertanyaan` TEXT NOT NULL,
                `indikator` VARCHAR(255) NULL,
                `tipe_jawaban` VARCHAR(30) NOT NULL DEFAULT 'skala',
                `opsi_jawaban` TEXT NULL,
                `skor_maksimal` INT NOT NULL DEFAULT 4,
                `urutan` INT NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_group_urutan` (`group_id`, `urutan`),
                INDEX `idx_jenjang` (`jenjang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Tabel Sesi Respon Observasi Calon Siswa (Diisi Orang Tua)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_respon` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pendaftar_id` INT NOT NULL,
                `token` VARCHAR(64) NOT NULL UNIQUE,
                `status` VARCHAR(20) NOT NULL DEFAULT 'selesai',
                `nama_pengisi` VARCHAR(255) NULL,
                `hubungan_pengisi` VARCHAR(100) NULL,
                `no_wa_pengisi` VARCHAR(150) NULL,
                `total_skor` INT NOT NULL DEFAULT 0,
                `skor_maksimal` INT NOT NULL DEFAULT 0,
                `persentase` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `kategori_hasil` VARCHAR(50) NULL,
                `catatan_orang_tua` TEXT NULL,
                `catatan_sekolah` TEXT NULL,
                `submitted_at` DATETIME NULL,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_pendaftar` (`pendaftar_id`),
                INDEX `idx_token` (`token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 4. Tabel Detail Jawaban Observasi per Pertanyaan
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_jawaban` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `respon_id` INT NOT NULL,
                `pendaftar_id` INT NOT NULL,
                `pertanyaan_id` INT NOT NULL,
                `group_id` INT NOT NULL,
                `pilihan_jawaban` VARCHAR(255) NOT NULL,
                `skor` INT NOT NULL DEFAULT 0,
                `catatan_jawaban` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_respon` (`respon_id`),
                INDEX `idx_pendaftar_pertanyaan` (`pendaftar_id`, `pertanyaan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 5. Tambah kolom token & status observasi awal pada spmb_pendaftar
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'observasi_token', 'VARCHAR(64) NULL', 'biodata_token');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'status_observasi', 'VARCHAR(50) NOT NULL DEFAULT "Belum Mengisi"', 'observasi_token');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'skor_observasi', 'INT NOT NULL DEFAULT 0', 'status_observasi');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kategori_observasi', 'VARCHAR(50) NULL', 'skor_observasi');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tgl_observasi', 'DATETIME NULL', 'kategori_observasi');
        }

        // 6. Seed Data Awal Pertanyaan Observasi jika tabel masih kosong
        $countGroup = (int)$pdo->query("SELECT COUNT(*) FROM `spmb_observasi_group`")->fetchColumn();
        if ($countGroup === 0) {
            $defaultOptions = json_encode([
                ['label' => 'Sangat Sesuai', 'skor' => 4],
                ['label' => 'Sesuai', 'skor' => 3],
                ['label' => 'Cukup Sesuai', 'skor' => 2],
                ['label' => 'Kurang Sesuai', 'skor' => 1]
            ], JSON_UNESCAPED_UNICODE);

            $defaultOptionsMandiri = json_encode([
                ['label' => 'Selalu Mandiri', 'skor' => 4],
                ['label' => 'Sering Mandiri', 'skor' => 3],
                ['label' => 'Kadang Dibantu', 'skor' => 2],
                ['label' => 'Belum Mandiri', 'skor' => 1]
            ], JSON_UNESCAPED_UNICODE);

            // Group PAUD
            $insertGroup = $pdo->prepare("INSERT INTO `spmb_observasi_group` (`jenjang`, `nama_group`, `deskripsi`, `urutan`) VALUES (?, ?, ?, ?)");
            $insertQ = $pdo->prepare("INSERT INTO `spmb_observasi_pertanyaan` (`group_id`, `jenjang`, `pertanyaan`, `indikator`, `tipe_jawaban`, `opsi_jawaban`, `skor_maksimal`, `urutan`) VALUES (?, ?, ?, ?, 'skala', ?, 4, ?)");

            // --- PAUD ---
            foreach (['PAUD'] as $jPaud) {
                $insertGroup->execute([$jPaud, 'Kemandirian & Toilet Training', 'Observasi kesiapan fisik, makan, dan toilet mandiri', 1]);
                $gId1 = (int)$pdo->lastInsertId();
                $insertQ->execute([$gId1, $jPaud, 'Ananda mampu buang air kecil dan besar secara mandiri ke toilet (toilet training)?', 'Toilet Training', $defaultOptionsMandiri, 1]);
                $insertQ->execute([$gId1, $jPaud, 'Ananda dapat makan dan minum sendiri tanpa perlu selalu disuapi?', 'Makan Mandiri', $defaultOptionsMandiri, 2]);
                $insertQ->execute([$gId1, $jPaud, 'Ananda mampu memakai dan melepas sepatu/sandal atau baju sendiri?', 'Bina Diri', $defaultOptionsMandiri, 3]);

                $insertGroup->execute([$jPaud, 'Sosialisasi & Regulasi Emosi', 'Kemampuan beradaptasi, berpisah dengan orang tua, dan interaksi', 2]);
                $gId2 = (int)$pdo->lastInsertId();
                $insertQ->execute([$gId2, $jPaud, 'Ananda mudah beradaptasi dan tidak menangis berlebihan saat berpisah dengan orang tua?', 'Adaptasi Lingkungan Baru', $defaultOptions, 1]);
                $insertQ->execute([$gId2, $jPaud, 'Ananda dapat mengungkapkan keinginan atau rasa tidak nyaman dengan kata-kata (bukan tantrum berkepanjangan)?', 'Regulasi Emosi', $defaultOptions, 2]);
                $insertQ->execute([$gId2, $jPaud, 'Ananda mau berbagi dan bermain bersama dengan teman sebaya?', 'Keterampilan Sosial', $defaultOptions, 3]);

                $insertGroup->execute([$jPaud, 'Karakter & Pembiasaan Islami', 'Adab santun dan ketertarikan ibadah', 3]);
                $gId3 = (int)$pdo->lastInsertId();
                $insertQ->execute([$gId3, $jPaud, 'Ananda terbiasa mengucap salam dan kata-kata santun (terima kasih, tolong, maaf)?', 'Adab & Kesantunan', $defaultOptions, 1]);
                $insertQ->execute([$gId3, $jPaud, 'Ananda antusias mengikuti kegiatan ibadah sederhana (doa sebelum makan/tidur, gerakan shalat)?', 'Antusiasme Ibadah', $defaultOptions, 2]);
            }

            // --- SD ---
            $insertGroup->execute(['SD', 'Kemandirian & Tanggung Jawab Belajar', 'Kesiapan merapikan alat belajar, konsentrasi, dan tugas', 1]);
            $gSd1 = (int)$pdo->lastInsertId();
            $insertQ->execute([$gSd1, 'SD', 'Ananda terbiasa menyiapkan dan merapikan perlengkapan sekolah serta mainan sendiri?', 'Tanggung Jawab Perlengkapan', $defaultOptions, 1]);
            $insertQ->execute([$gSd1, 'SD', 'Ananda mampu fokus menyelesaikan kegiatan atau tugas belajar selama 15-20 menit?', 'Rentang Konsentrasi', $defaultOptions, 2]);
            $insertQ->execute([$gSd1, 'SD', 'Ananda dapat memahami dan melaksanakan instruksi 2-3 langkah yang diberikan orang tua/guru?', 'Daya Tangkap Instruksi', $defaultOptions, 3]);

            $insertGroup->execute(['SD', 'Sosialisasi & Regulasi Diri', 'Kematangan emosi, interaksi pertemanan, dan resolusi konflik sederhana', 2]);
            $gSd2 = (int)$pdo->lastInsertId();
            $insertQ->execute([$gSd2, 'SD', 'Ananda dapat mengendalikan emosi dengan wajar saat keinginannya belum terpenuhi atau saat bermain bersama?', 'Kontrol Diri', $defaultOptions, 1]);
            $insertQ->execute([$gSd2, 'SD', 'Ananda percaya diri berbicara, bertanya, atau mengemukakan pendapat di depan orang lain?', 'Kepercayaan Diri', $defaultOptions, 2]);

            $insertGroup->execute(['SD', 'Pembiasaan Ibadah & Al-Qur\'an', 'Kesiapan mengaji, hafalan, dan shalat berjamaah', 3]);
            $gSd3 = (int)$pdo->lastInsertId();
            $insertQ->execute([$gSd3, 'SD', 'Ananda sudah terbiasa belajar mengenal huruf hijaiyah, membaca jilid/iqro, atau hafalan surat pendek?', 'Literasi Al-Qur\'an', $defaultOptions, 1]);
            $insertQ->execute([$gSd3, 'SD', 'Ananda terbiasa diajak melaksanakan shalat berjamaah di rumah atau di masjid?', 'Kebiasaan Shalat', $defaultOptions, 2]);

            // --- SMP & SMA ---
            foreach (['SMP', 'SMA'] as $jSmp) {
                $insertGroup->execute([$jSmp, 'Kedisiplinan & Manajemen Diri', 'Kemandirian belajar, kedisiplinan waktu, dan kontrol gadget', 1]);
                $gMid1 = (int)$pdo->lastInsertId();
                $insertQ->execute([$gMid1, $jSmp, 'Ananda memiliki kesadaran dan inisiatif belajar tanpa harus selalu disuruh atau diawasi ketat?', 'Inisiatif Belajar Mandiri', $defaultOptions, 1]);
                $insertQ->execute([$gMid1, $jSmp, 'Ananda mampu membatasi penggunaan gawai/gadget dan media sosial sesuai kesepakatan keluarga?', 'Manajemen Waktu & Gawai', $defaultOptions, 2]);

                $insertGroup->execute([$jSmp, 'Karakter Spiritual & Akhlak', 'Komitmen ibadah fardhu, adab, dan kejujuran', 2]);
                $gMid2 = (int)$pdo->lastInsertId();
                $insertQ->execute([$gMid2, $jSmp, 'Ananda menjaga pelaksanaan shalat fardhu 5 waktu secara tertib dan mandiri?', 'Tertib Shalat Fardhu', $defaultOptions, 1]);
                $insertQ->execute([$gMid2, $jSmp, 'Ananda bersikap santun, terbuka dalam berkomunikasi, dan menghormati orang tua serta guru?', 'Adab Terhadap Orang Tua & Guru', $defaultOptions, 2]);

                $insertGroup->execute([$jSmp, 'Sosialisasi & Kepemimpinan', 'Kematangan bergaul, kepedulian lingkungan, dan kerja tim', 3]);
                $gMid3 = (int)$pdo->lastInsertId();
                $insertQ->execute([$gMid3, $jSmp, 'Ananda mudah bekerja sama dalam kelompok dan memiliki kepedulian sosial terhadap teman?', 'Kerja Sama & Empati', $defaultOptions, 1]);
            }
        }
    }

    /**
     * 034. Presensi & Absen Siswa Modern Tables & Columns
     */
    private static function migration034SyncAbsenSiswaTables(PDO $pdo): void
    {
        // 1. Buat Tabel absen_group jika belum ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `absen_group` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `unit` varchar(50) NOT NULL,
                `tahun_akademik_id` int(11) NOT NULL DEFAULT 1,
                `semester` varchar(20) NOT NULL DEFAULT 'Ganjil',
                `tipe` enum('mapel','kelas','umum') NOT NULL DEFAULT 'mapel',
                `kelas` varchar(100) DEFAULT NULL,
                `mata_pelajaran` varchar(150) DEFAULT NULL,
                `guru_id` bigint(20) UNSIGNED DEFAULT NULL,
                `judul` varchar(255) NOT NULL,
                `deskripsi` text DEFAULT NULL,
                `tanggal_mulai` date DEFAULT NULL,
                `tanggal_selesai` date DEFAULT NULL,
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `created_by` bigint(20) UNSIGNED DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_absen_group_unit` (`unit`),
                KEY `idx_absen_group_guru` (`guru_id`),
                KEY `idx_absen_group_active` (`is_active`, `deleted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Tambah kolom-kolom baru ke presensi_kelas
        if (self::hasTable($pdo, 'presensi_kelas')) {
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'group_id', 'bigint(20) UNSIGNED DEFAULT NULL', 'id');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'tipe_presensi', "enum('mapel','kelas') NOT NULL DEFAULT 'mapel'", 'group_id');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'mata_pelajaran', 'varchar(150) DEFAULT NULL', 'kelas');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'pertemuan_ke', 'int(11) DEFAULT 1', 'tanggal');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'materi', 'varchar(255) DEFAULT NULL', 'jp');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'catatan', 'text DEFAULT NULL', 'materi');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'created_by', 'bigint(20) UNSIGNED DEFAULT NULL', 'catatan');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'created_at', 'datetime DEFAULT CURRENT_TIMESTAMP', 'waktu_presensi');
            self::addColumnIfNotExists($pdo, 'presensi_kelas', 'updated_at', 'datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', 'created_at');
        }

        // 3. Update presensi_kelas_detail enum & index
        if (self::hasTable($pdo, 'presensi_kelas_detail')) {
            self::modifyColumn($pdo, 'presensi_kelas_detail', 'status', "enum('H','S','I','A','T') NOT NULL DEFAULT 'H'");
            self::addIndexIfNotExists($pdo, 'presensi_kelas_detail', 'uq_presensi_siswa', '`presensi_kelas_id`, `siswa_id`', true);
        }

        // 4. RBAC Permission absen_siswa.rekap
        try {
            if (self::hasTable($pdo, 'permissions')) {
                $check = $pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
                $check->execute(['absen_siswa.rekap']);
                $permId = $check->fetchColumn();
                if (!$permId) {
                    $insertP = $pdo->prepare("INSERT INTO permissions (name, slug, description, created_at) VALUES (?, ?, ?, NOW())");
                    $insertP->execute(['Rekap Absen Siswa', 'absen_siswa.rekap', 'Melihat dan mencetak rekapitulasi presensi siswa (per kelas & per mapel)']);
                    $permId = $pdo->lastInsertId();
                }

                if ($permId && self::hasTable($pdo, 'role_permissions') && self::hasTable($pdo, 'roles')) {
                    $roles = $pdo->query("SELECT id FROM roles WHERE slug IN ('super_admin', 'admin', 'kepala_sekolah', 'waka_kurikulum', 'guru')")->fetchAll(PDO::FETCH_COLUMN);
                    $insRp = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                    foreach ($roles as $rId) {
                        $insRp->execute([$rId, $permId]);
                    }
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 035. Qur'an Siswa SD, SMP/SMA & Central Hub
     */
    private static function migration035SyncQuranSiswaSdSmpSma(PDO $pdo): void
    {
        // 1. Buat atau perbarui quran_siswa_setoran
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_siswa_setoran` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `siswa_id` bigint(20) UNSIGNED NOT NULL,
                `guru_id` bigint(20) UNSIGNED DEFAULT NULL,
                `tahun_akademik_id` int(11) DEFAULT NULL,
                `jenjang` enum('PAUD','SD','SMP_SMA') NOT NULL DEFAULT 'SD',
                `tanggal` date NOT NULL,
                `jenis_setoran` enum('ziyadah','murojaah','iqro','tasmi','munaqasyah','ujian') NOT NULL DEFAULT 'ziyadah',
                `iqro_jilid` tinyint(4) DEFAULT NULL,
                `iqro_halaman` smallint(6) DEFAULT NULL,
                `surah_nomor` tinyint(4) DEFAULT NULL,
                `surah_nama` varchar(100) DEFAULT NULL,
                `ayat_awal` smallint(6) DEFAULT NULL,
                `ayat_akhir` smallint(6) DEFAULT NULL,
                `juz` tinyint(4) DEFAULT NULL,
                `halaman_quran` smallint(6) DEFAULT NULL,
                `nilai_kelancaran` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `nilai_tajwid` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `nilai_makhorij` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `status_lulus` enum('lancar','ulang','mutqin','perlu_bimbingan') NOT NULL DEFAULT 'lancar',
                `catatan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT current_timestamp(),
                `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`),
                KEY `idx_qsetoran_siswa` (`siswa_id`),
                KEY `idx_qsetoran_jenjang` (`jenjang`),
                KEY `idx_qsetoran_tanggal` (`tanggal`),
                KEY `idx_qsetoran_jenis` (`jenis_setoran`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'jenjang', "enum('PAUD','SD','SMP_SMA') NOT NULL DEFAULT 'SD'", 'tahun_akademik_id');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'iqro_jilid', 'tinyint(4) DEFAULT NULL', 'jenis_setoran');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'iqro_halaman', 'smallint(6) DEFAULT NULL', 'iqro_jilid');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'surah_nomor', 'tinyint(4) DEFAULT NULL', 'iqro_halaman');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'surah_nama', 'varchar(100) DEFAULT NULL', 'surah_nomor');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'ayat_awal', 'smallint(6) DEFAULT NULL', 'surah_nama');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'ayat_akhir', 'smallint(6) DEFAULT NULL', 'ayat_awal');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'juz', 'tinyint(4) DEFAULT NULL', 'ayat_akhir');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'halaman_quran', 'smallint(6) DEFAULT NULL', 'juz');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'nilai_makhorij', "enum('A','B','C','D') NOT NULL DEFAULT 'A'", 'nilai_tajwid');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'status_lulus', "enum('lancar','ulang','mutqin','perlu_bimbingan') NOT NULL DEFAULT 'lancar'", 'nilai_makhorij');
        self::addColumnIfNotExists($pdo, 'quran_siswa_setoran', 'updated_at', 'datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()', 'created_at');

        // 2. Buat atau perbarui quran_siswa_target
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_siswa_target` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `siswa_id` bigint(20) UNSIGNED NOT NULL,
                `jenjang` enum('PAUD','SD','SMP_SMA') NOT NULL DEFAULT 'SD',
                `target_juz` varchar(100) DEFAULT NULL,
                `target_iqro` varchar(50) DEFAULT NULL,
                `capaian_terakhir` varchar(150) DEFAULT NULL,
                `total_juz_selesai` decimal(4,2) NOT NULL DEFAULT 0.00,
                `predikat` enum('Mumtaz','Jayyid Jiddan','Jayyid','Maqbul','Proses') NOT NULL DEFAULT 'Proses',
                `status` enum('Aktif','Tercapai') NOT NULL DEFAULT 'Aktif',
                `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`),
                KEY `idx_qtarget_jenjang` (`jenjang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        self::addColumnIfNotExists($pdo, 'quran_siswa_target', 'jenjang', "enum('PAUD','SD','SMP_SMA') NOT NULL DEFAULT 'SD'", 'siswa_id');
        self::addColumnIfNotExists($pdo, 'quran_siswa_target', 'target_iqro', 'varchar(50) DEFAULT NULL', 'target_juz');
        self::addColumnIfNotExists($pdo, 'quran_siswa_target', 'capaian_terakhir', 'varchar(150) DEFAULT NULL', 'target_iqro');
        self::addColumnIfNotExists($pdo, 'quran_siswa_target', 'total_juz_selesai', 'decimal(4,2) NOT NULL DEFAULT 0.00', 'capaian_terakhir');
        self::addColumnIfNotExists($pdo, 'quran_siswa_target', 'predikat', "enum('Mumtaz','Jayyid Jiddan','Jayyid','Maqbul','Proses') NOT NULL DEFAULT 'Proses'", 'total_juz_selesai');
        self::addColumnIfNotExists($pdo, 'quran_siswa_target', 'status', "enum('Aktif','Tercapai') NOT NULL DEFAULT 'Aktif'", 'predikat');
        self::addIndexIfNotExists($pdo, 'quran_siswa_target', 'uk_qtarget_siswa_jenjang', '`siswa_id`, `jenjang`', true);

        // 3. Register modules in modules table
        try {
            if (self::hasTable($pdo, 'modules')) {
                $icon = '<svg xmlns=\"http://www.w3.org/2000/svg\" fill=\"none\" viewBox=\"0 0 24 24\" stroke-width=\"1.5\" stroke=\"currentColor\"><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25\" /></svg>';
                
                $checkSD = $pdo->prepare("SELECT id FROM modules WHERE slug = ?");
                $checkSD->execute(['kelola-quran-siswa-sd']);
                if (!$checkSD->fetchColumn()) {
                    $pdo->prepare("INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)")
                        ->execute(["Qur'an Siswa SD", 'kelola-quran-siswa-sd', "Ziyadah, Muroja'ah Juz 30/29 & Tilawah Siswa SD IT", 'Administrasi Guru', $icon, '#10B981', '/kelola-quran-siswa-sd', 14]);
                }

                $checkSMP = $pdo->prepare("SELECT id FROM modules WHERE slug = ?");
                $checkSMP->execute(['kelola-quran-siswa-smp-sma']);
                if (!$checkSMP->fetchColumn()) {
                    $pdo->prepare("INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)")
                        ->execute(["Qur'an Siswa SMP & SMA", 'kelola-quran-siswa-smp-sma', "Ziyadah Mandiri, Muroja'ah & Ujian Tahfidz SMP-SMA IT", 'Administrasi Guru', $icon, '#6366F1', '/kelola-quran-siswa-smp-sma', 15]);
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 036. Qur'an Siswa PAUD Tables & Sample Seed
     */
    private static function migration036SyncQuranPaudTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_paud_group` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `nama_grup` varchar(150) NOT NULL,
                `kategori` varchar(50) NOT NULL DEFAULT 'all',
                `tahun_akademik_id` int(11) DEFAULT NULL,
                `semester` enum('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                `kelas` varchar(100) NOT NULL,
                `guru_id` bigint(20) UNSIGNED DEFAULT NULL,
                `guru_nama` varchar(150) DEFAULT NULL,
                `target_materi` text DEFAULT NULL COMMENT 'JSON rincian target tahsin dan tahfidz',
                `deskripsi` text DEFAULT NULL,
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `created_by` bigint(20) UNSIGNED DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_qpaud_kategori` (`kategori`),
                KEY `idx_qpaud_kelas` (`kelas`),
                KEY `idx_qpaud_ta` (`tahun_akademik_id`),
                KEY `idx_qpaud_guru` (`guru_id`),
                KEY `idx_qpaud_active` (`is_active`, `deleted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        self::modifyColumn($pdo, 'quran_paud_group', 'kategori', "varchar(50) NOT NULL DEFAULT 'all'");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_paud_nilai` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `group_id` bigint(20) UNSIGNED NOT NULL,
                `siswa_id` bigint(20) UNSIGNED NOT NULL,
                `tanggal_penilaian` date NOT NULL,
                `materi_dinilai` varchar(150) NOT NULL,
                `nilai_kelancaran` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `nilai_makhraj` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `nilai_adab` enum('A','B','C','D') NOT NULL DEFAULT 'A',
                `bintang` tinyint(4) NOT NULL DEFAULT 5 COMMENT '1 sampai 5 bintang',
                `status_lulus` enum('Mutqin','Lancar','Ulang','Perlu Bimbingan') NOT NULL DEFAULT 'Lancar',
                `catatan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_qpnilai_group` (`group_id`),
                KEY `idx_qpnilai_siswa` (`siswa_id`),
                KEY `idx_qpnilai_tanggal` (`tanggal_penilaian`),
                KEY `idx_qpnilai_status` (`status_lulus`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Register PAUD Quran module in modules table
        try {
            if (self::hasTable($pdo, 'modules')) {
                $checkPaud = $pdo->prepare("SELECT id FROM modules WHERE slug = ?");
                $checkPaud->execute(['kelola-quran-siswa-paud']);
                if (!$checkPaud->fetchColumn()) {
                    $iconPAUD = '<svg xmlns=\"http://www.w3.org/2000/svg\" fill=\"none\" viewBox=\"0 0 24 24\" stroke-width=\"1.5\" stroke=\"currentColor\"><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25\" /><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 9v3m0 0v3m0-3h3m-3 0H9\" /></svg>';
                    $pdo->prepare("INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)")
                        ->execute(["Qur'an Siswa PAUD", 'kelola-quran-siswa-paud', "Iqro', Tilawati & Hafalan Surah Pendek Siswa PAUD/TK", 'Administrasi Guru', $iconPAUD, '#F59E0B', '/kelola-quran-siswa-paud', 13]);
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 037. Upgrade Nilai Tables for CP-based grading V2
     */
    private static function migration037SyncNilaiCpAtpV2(PDO $pdo): void
    {
        // 1. Buat nilai_group jika belum ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `nilai_group` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `unit` varchar(50) NOT NULL DEFAULT 'SD',
                `tahun_akademik_id` int(11) NOT NULL DEFAULT 1,
                `semester` varchar(20) NOT NULL DEFAULT 'Ganjil',
                `kelas_id` bigint(20) UNSIGNED NOT NULL DEFAULT 1,
                `mata_pelajaran` varchar(150) NOT NULL DEFAULT '',
                `jenis_penilaian` varchar(100) NOT NULL DEFAULT 'Sumatif',
                `guru_id` bigint(20) UNSIGNED DEFAULT NULL,
                `judul` varchar(255) NOT NULL DEFAULT '',
                `tanggal` date DEFAULT NULL,
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Buat nilai_detail jika belum ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `nilai_detail` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `group_id` bigint(20) UNSIGNED NOT NULL,
                `siswa_id` bigint(20) UNSIGNED NOT NULL,
                `nilai` decimal(5,2) DEFAULT NULL,
                `catatan` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_nilai_detail_group` (`group_id`),
                KEY `idx_nilai_detail_siswa` (`siswa_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Tambah kolom CP/ATP ke nilai_group & nilai_detail
        self::addColumnIfNotExists($pdo, 'nilai_group', 'cpatp_id', 'BIGINT UNSIGNED DEFAULT NULL', 'jenis_penilaian');
        self::addColumnIfNotExists($pdo, 'nilai_group', 'cpatp_doc_id', 'BIGINT UNSIGNED DEFAULT NULL', 'cpatp_id');
        self::addColumnIfNotExists($pdo, 'nilai_detail', 'cpatp_row_index', 'INT NOT NULL DEFAULT 0', 'group_id');

        // 4. Pastikan unique constraint uq_nilai_per_cp
        self::addIndexIfNotExists($pdo, 'nilai_detail', 'uq_nilai_per_cp', '`group_id`, `siswa_id`, `cpatp_row_index`', true);
    }

    /**
     * 038. Master Unit Tugas, Master Jabatan & Pegawai Penugasan
     */
    private static function migration038SyncPegawaiPenugasanTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `master_unit_tugas` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `nama_unit` varchar(100) NOT NULL,
                `deskripsi` text DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `master_jabatan` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `nama_jabatan` varchar(100) NOT NULL,
                `kategori` varchar(50) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `pegawai_penugasan` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` bigint(20) UNSIGNED NOT NULL,
                `no_sk` varchar(100) NOT NULL,
                `tanggal_sk` date NOT NULL,
                `unit_tugas_id` int(11) NOT NULL,
                `jabatan_id` int(11) NOT NULL,
                `tmt_mulai` date NOT NULL,
                `tst_selesai` date DEFAULT NULL,
                `file_sk` varchar(255) DEFAULT NULL,
                `status` enum('Aktif','Tidak Aktif') NOT NULL DEFAULT 'Aktif',
                `keterangan` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_penugasan_pegawai` (`pegawai_id`),
                KEY `idx_penugasan_unit` (`unit_tugas_id`),
                KEY `idx_penugasan_jabatan` (`jabatan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed default unit tugas & jabatan if empty
        try {
            $cntUnit = (int)$pdo->query("SELECT COUNT(*) FROM master_unit_tugas")->fetchColumn();
            if ($cntUnit === 0) {
                $units = ['Yayasan Bina Insan Palu', 'PAUD IT Bina Insan', 'SD IT Bina Insan', 'SMP IT Bina Insan', 'SMA IT Bina Insan'];
                $stmt = $pdo->prepare("INSERT INTO master_unit_tugas (nama_unit) VALUES (?)");
                foreach ($units as $u) {
                    $stmt->execute([$u]);
                }
            }

            $cntJab = (int)$pdo->query("SELECT COUNT(*) FROM master_jabatan")->fetchColumn();
            if ($cntJab === 0) {
                $jabs = ['Kepala Sekolah', 'Wakil Kepala Sekolah', 'Guru Kelas', 'Guru Mata Pelajaran', 'Guru Al-Qur\'an', 'Tenaga Administrasi', 'Petugas Sarpras'];
                $stmt = $pdo->prepare("INSERT INTO master_jabatan (nama_jabatan) VALUES (?)");
                foreach ($jabs as $j) {
                    $stmt->execute([$j]);
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 039. Sync Granular RBAC Permissions & Module Registry
     */
    private static function migration039SyncRbacAndModulesRegistry(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'permissions') || !self::hasTable($pdo, 'roles')) {
            return;
        }

        $allPermissions = [
            // Absen
            ['absen_siswa.view', 'Lihat Absen Siswa', 'Melihat daftar dan rekap absensi siswa'],
            ['absen_siswa.create', 'Input Absen Siswa', 'Mencatat kehadiran harian atau mapel siswa'],
            ['absen_siswa.rekap', 'Rekap Absen Siswa', 'Melihat dan mencetak rekapitulasi presensi siswa'],
            // Quran
            ['quran_siswa.view', 'Lihat Quran Siswa', 'Melihat catatan setoran dan target Quran siswa'],
            ['quran_siswa.create', 'Input Setoran Quran', 'Mencatat setoran ziyadah/murojaah siswa'],
            ['quran_siswa.rekap', 'Rekap Quran Siswa', 'Mencetak laporan kemajuan Quran santri'],
            // Nilai
            ['nilai.view', 'Lihat Nilai', 'Melihat daftar nilai siswa'],
            ['nilai.create', 'Input Nilai', 'Menginput nilai formatif/sumatif CP & ATP'],
            // Pegawai Penugasan
            ['pegawai.penugasan', 'Kelola Penugasan Pegawai', 'Mengatur SK penugasan dan beban kerja guru']
        ];

        try {
            $stmtCheck = $pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
            $stmtInsert = $pdo->prepare("INSERT INTO permissions (name, slug, description, created_at) VALUES (?, ?, ?, NOW())");
            
            $adminRoles = $pdo->query("SELECT id FROM roles WHERE slug IN ('super_admin', 'admin')")->fetchAll(PDO::FETCH_COLUMN);
            $stmtRp = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");

            foreach ($allPermissions as [$pName, $pSlug, $pDesc]) {
                $stmtCheck->execute([$pSlug]);
                $pId = $stmtCheck->fetchColumn();
                if (!$pId) {
                    $stmtInsert->execute([$pName, $pSlug, $pDesc]);
                    $pId = $pdo->lastInsertId();
                }
                if ($pId && !empty($adminRoles)) {
                    foreach ($adminRoles as $rId) {
                        $stmtRp->execute([$rId, $pId]);
                    }
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 040. Full Integrity Synchronizer for Kelola SPMB Module
     * Menjamin 100% kelengkapan tabel, kolom, default data, template surat,
     * modul registry, dan RBAC permissions untuk modul SPMB di server.
     */
    private static function migration040SyncSpmbFullIntegrity(PDO $pdo): void
    {
        // 1. Pastikan tabel spmb_group ada dan lengkap
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_group` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_group` VARCHAR(150) NOT NULL,
                `tahun_ajaran` VARCHAR(50) NOT NULL,
                `gelombang_default` VARCHAR(50) DEFAULT 'Gelombang 1',
                `biaya_formulir` DECIMAL(12,2) DEFAULT 0,
                `biaya_pindahan` DECIMAL(12,2) DEFAULT 0,
                `kuota_paud` INT DEFAULT 0,
                `kuota_sd` INT DEFAULT 0,
                `kuota_smp` INT DEFAULT 0,
                `kuota_sma` INT DEFAULT 0,
                `tanggal_buka` DATE NULL,
                `tanggal_tutup` DATE NULL,
                `tanggal_patokan_umur` DATE NULL DEFAULT '2027-07-01',
                `is_active` TINYINT(1) DEFAULT 1,
                `keterangan` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_spmb_group_active` (`is_active`),
                INDEX `idx_spmb_group_ta` (`tahun_ajaran`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        self::addColumnIfNotExists($pdo, 'spmb_group', 'biaya_pindahan', 'DECIMAL(12,2) DEFAULT 0', 'biaya_formulir');
        self::addColumnIfNotExists($pdo, 'spmb_group', 'tanggal_patokan_umur', "DATE NULL DEFAULT '2027-07-01'", 'tanggal_tutup');

        // Seed default group jika kosong
        try {
            $cntG = (int)$pdo->query("SELECT COUNT(*) FROM `spmb_group`")->fetchColumn();
            if ($cntG === 0) {
                $pdo->exec("
                    INSERT INTO `spmb_group` (
                        `nama_group`, `tahun_ajaran`, `gelombang_default`, `biaya_formulir`, `biaya_pindahan`,
                        `kuota_paud`, `kuota_sd`, `kuota_smp`, `kuota_sma`,
                        `tanggal_buka`, `tanggal_tutup`, `tanggal_patokan_umur`, `is_active`, `keterangan`
                    ) VALUES (
                        'SPMB 2026/2027', '2026/2027', 'Gelombang 1', 250000.00, 250000.00,
                        50, 100, 100, 100,
                        '2026-01-01', '2026-07-31', '2027-07-01', 1, 'Penerimaan Siswa Baru Tahun Pelajaran 2026/2027 SIT Bina Insan Palu'
                    );
                ");
            }
        } catch (Throwable $e) {}

        // 2. Pastikan tabel spmb_pendaftar ada dan lengkap
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_pendaftar` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `group_id` INT NOT NULL,
                `jenis_pendaftaran` ENUM('Siswa Baru', 'Pindahan', 'Daftar Tunggu') NOT NULL DEFAULT 'Siswa Baru',
                `nomor_pendaftaran` VARCHAR(50) NOT NULL UNIQUE,
                `tanggal_daftar` DATE NOT NULL,
                `gelombang` VARCHAR(50) DEFAULT 'Gelombang 1',
                `jenjang` ENUM('PAUD', 'SD', 'SMP', 'SMA') NOT NULL,
                `jalur_pendaftaran` VARCHAR(50) DEFAULT 'Reguler',
                `kategori_pendaftar` VARCHAR(80) NULL DEFAULT 'Umum (Luar Bina Insan)',
                `nama_rekomendasi` VARCHAR(150) NULL,
                `nisn` VARCHAR(20) NULL,
                `nik` VARCHAR(20) NULL,
                `no_kk` VARCHAR(30) NULL,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `nama_panggilan` VARCHAR(50) NULL,
                `jenis_kelamin` ENUM('L', 'P') NOT NULL,
                `tempat_lahir` VARCHAR(100) NULL,
                `tanggal_lahir` DATE NULL,
                `umur` VARCHAR(50) NULL,
                `no_akta_lahir` VARCHAR(60) NULL,
                `agama` VARCHAR(50) DEFAULT 'Islam',
                `anak_ke` INT NULL,
                `jumlah_saudara` INT NULL,
                `alergi` VARCHAR(150) NULL,
                `tinggi_badan` INT NULL,
                `berat_badan` INT NULL,
                `lingkar_kepala` INT NULL,
                `hobi` VARCHAR(100) NULL,
                `cita_cita` VARCHAR(100) NULL,
                `alamat` TEXT NULL,
                `rt` VARCHAR(10) NULL,
                `rw` VARCHAR(10) NULL,
                `dusun` VARCHAR(100) NULL,
                `kelurahan` VARCHAR(100) NULL,
                `kecamatan` VARCHAR(100) NULL,
                `kota` VARCHAR(100) DEFAULT 'Palu',
                `provinsi` VARCHAR(100) DEFAULT 'Sulawesi Tengah',
                `kode_pos` VARCHAR(10) NULL,
                `lintang` VARCHAR(50) NULL,
                `bujur` VARCHAR(50) NULL,
                `tempat_tinggal` VARCHAR(100) NULL,
                `moda_transportasi` VARCHAR(100) NULL,
                `no_hp` VARCHAR(30) NULL,
                `no_wa` VARCHAR(35) NULL,
                `email` VARCHAR(100) NULL,
                `foto` VARCHAR(255) NULL,
                `asal_sekolah` VARCHAR(150) NULL,
                `npsn_asal` VARCHAR(20) NULL,
                `alamat_sekolah_asal` TEXT NULL,
                `file_screenshot_dapodik` VARCHAR(255) NULL,
                `kelas_tujuan` VARCHAR(50) NULL,
                `alasan_pindah` TEXT NULL,
                `nomor_surat_pindah` VARCHAR(100) NULL,
                `nama_ayah` VARCHAR(150) NULL,
                `nik_ayah` VARCHAR(30) NULL,
                `tahun_lahir_ayah` VARCHAR(10) NULL,
                `pendidikan_ayah` VARCHAR(50) NULL,
                `pekerjaan_ayah` VARCHAR(100) NULL,
                `penghasilan_ayah` VARCHAR(50) NULL,
                `kantor_ayah` VARCHAR(150) NULL,
                `jabatan_ayah` VARCHAR(100) NULL,
                `kebutuhan_khusus_ayah` VARCHAR(100) NULL,
                `no_hp_ayah` VARCHAR(30) NULL,
                `nama_ibu` VARCHAR(150) NULL,
                `nik_ibu` VARCHAR(30) NULL,
                `tahun_lahir_ibu` VARCHAR(10) NULL,
                `pendidikan_ibu` VARCHAR(50) NULL,
                `pekerjaan_ibu` VARCHAR(100) NULL,
                `penghasilan_ibu` VARCHAR(50) NULL,
                `kantor_ibu` VARCHAR(150) NULL,
                `jabatan_ibu` VARCHAR(100) NULL,
                `kebutuhan_khusus_ibu` VARCHAR(100) NULL,
                `no_hp_ibu` VARCHAR(30) NULL,
                `nama_wali` VARCHAR(150) NULL,
                `pekerjaan_wali` VARCHAR(100) NULL,
                `no_hp_wali` VARCHAR(30) NULL,
                `biaya_pendaftaran` DECIMAL(12,2) DEFAULT 0,
                `status_pembayaran` ENUM('Belum Lunas', 'Lunas', 'Gratis') DEFAULT 'Belum Lunas',
                `metode_pembayaran` VARCHAR(50) NOT NULL DEFAULT 'Tunai',
                `bukti_bayar` VARCHAR(255) NULL,
                `berkas_kk` VARCHAR(255) NULL,
                `berkas_akta` VARCHAR(255) NULL,
                `berkas_ktp_ayah` VARCHAR(255) NULL,
                `berkas_ktp_ibu` VARCHAR(255) NULL,
                `biodata_token` VARCHAR(64) NULL,
                `biodata_status` ENUM('Belum Diisi', 'Draft', 'Lengkap') NOT NULL DEFAULT 'Belum Diisi',
                `biodata_step` INT NOT NULL DEFAULT 1,
                `persetujuan_data` TINYINT(1) NOT NULL DEFAULT 0,
                `biodata_submitted_at` DATETIME NULL,
                `status_berkas` ENUM('Belum Dikembalikan', 'Belum Lengkap', 'Lengkap', 'Perlu Perbaikan') DEFAULT 'Belum Dikembalikan',
                `surat_kesanggupan` VARCHAR(255) NULL,
                `tanggal_kembali_berkas` DATETIME NULL,
                `catatan_berkas` TEXT NULL,
                `petugas_verifikasi_berkas` VARCHAR(100) NULL,
                `is_data_sesuai` TINYINT(1) DEFAULT 0,
                `status_kelulusan` ENUM('Menunggu Seleksi', 'Lolos Berkas', 'Lulus / Diterima', 'Cadangan', 'Tidak Lulus', 'Dibatalkan') DEFAULT 'Menunggu Seleksi',
                `wa_kelulusan_sent_at` DATETIME NULL,
                `status_ttd_komitmen` ENUM('Belum TTD','Sudah TTD') NOT NULL DEFAULT 'Belum TTD',
                `ttd_ayah` MEDIUMTEXT NULL,
                `ttd_ibu` MEDIUMTEXT NULL,
                `ttd_nama_ayah` VARCHAR(150) NULL,
                `ttd_nama_ibu` VARCHAR(150) NULL,
                `ttd_submitted_at` DATETIME NULL,
                `ttd_ip_address` VARCHAR(45) NULL,
                `ttd_user_agent` TEXT NULL,
                `ttd_catatan` TEXT NULL,
                `file_screening_psikolog` VARCHAR(255) NULL,
                `status_screening_psikolog` VARCHAR(50) NULL,
                `catatan_screening_psikolog` TEXT NULL,
                `tgl_screening_psikolog` DATE NULL,
                `wa_psikolog_sent_at` DATETIME NULL,
                `observasi_token` VARCHAR(64) NULL,
                `status_observasi` VARCHAR(50) NOT NULL DEFAULT 'Belum Mengisi',
                `skor_observasi` INT NOT NULL DEFAULT 0,
                `kategori_observasi` VARCHAR(50) NULL,
                `tgl_observasi` DATETIME NULL,
                `catatan` TEXT NULL,
                `created_by` BIGINT UNSIGNED NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_spmb_pendaftar_group` (`group_id`),
                INDEX `idx_spmb_pendaftar_jenis` (`jenis_pendaftaran`),
                INDEX `idx_spmb_pendaftar_jenjang` (`jenjang`),
                INDEX `idx_spmb_pendaftar_status` (`status_kelulusan`),
                INDEX `idx_spmb_pendaftar_tgl` (`tanggal_daftar`),
                INDEX `idx_spmb_biodata_token` (`biodata_token`),
                INDEX `idx_spmb_observasi_token` (`observasi_token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Pastikan seluruh kolom spmb_pendaftar ada jika tabel sudah dibuat sebelumnya
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kategori_pendaftar', "VARCHAR(80) NULL DEFAULT 'Umum (Luar Bina Insan)'", 'jalur_pendaftaran');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nama_rekomendasi', 'VARCHAR(150) NULL', 'kategori_pendaftar');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'no_kk', 'VARCHAR(30) NULL', 'nik');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'umur', 'VARCHAR(50) NULL', 'tanggal_lahir');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'no_akta_lahir', 'VARCHAR(60) NULL', 'umur');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'metode_pembayaran', "VARCHAR(50) NOT NULL DEFAULT 'Tunai'", 'status_pembayaran');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'alergi', 'VARCHAR(150) NULL', 'jumlah_saudara');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tinggi_badan', 'INT NULL', 'alergi');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berat_badan', 'INT NULL', 'tinggi_badan');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'lingkar_kepala', 'INT NULL', 'berat_badan');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'hobi', 'VARCHAR(100) NULL', 'lingkar_kepala');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'cita_cita', 'VARCHAR(100) NULL', 'hobi');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'alamat_sekolah_asal', 'TEXT NULL', 'npsn_asal');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'file_screenshot_dapodik', 'VARCHAR(255) NULL', 'alamat_sekolah_asal');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'dusun', 'VARCHAR(100) NULL', 'rw');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'lintang', 'VARCHAR(50) NULL', 'kode_pos');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'bujur', 'VARCHAR(50) NULL', 'lintang');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tempat_tinggal', 'VARCHAR(100) NULL', 'bujur');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'moda_transportasi', 'VARCHAR(100) NULL', 'tempat_tinggal');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nik_ibu', 'VARCHAR(30) NULL', 'nama_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tahun_lahir_ibu', 'VARCHAR(10) NULL', 'nik_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'pendidikan_ibu', 'VARCHAR(50) NULL', 'tahun_lahir_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kantor_ibu', 'VARCHAR(150) NULL', 'penghasilan_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'jabatan_ibu', 'VARCHAR(100) NULL', 'kantor_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kebutuhan_khusus_ibu', 'VARCHAR(100) NULL', 'jabatan_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nik_ayah', 'VARCHAR(30) NULL', 'nama_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tahun_lahir_ayah', 'VARCHAR(10) NULL', 'nik_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'pendidikan_ayah', 'VARCHAR(50) NULL', 'tahun_lahir_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kantor_ayah', 'VARCHAR(150) NULL', 'penghasilan_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'jabatan_ayah', 'VARCHAR(100) NULL', 'kantor_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kebutuhan_khusus_ayah', 'VARCHAR(100) NULL', 'jabatan_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'no_wa', 'VARCHAR(35) NULL', 'no_hp');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_kk', 'VARCHAR(255) NULL', 'bukti_bayar');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_akta', 'VARCHAR(255) NULL', 'berkas_kk');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_ktp_ayah', 'VARCHAR(255) NULL', 'berkas_akta');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'berkas_ktp_ibu', 'VARCHAR(255) NULL', 'berkas_ktp_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_token', 'VARCHAR(64) NULL', 'berkas_ktp_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_status', "ENUM('Belum Diisi', 'Draft', 'Lengkap') NOT NULL DEFAULT 'Belum Diisi'", 'biodata_token');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_step', 'INT NOT NULL DEFAULT 1', 'biodata_status');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'persetujuan_data', 'TINYINT(1) NOT NULL DEFAULT 0', 'biodata_step');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'biodata_submitted_at', 'DATETIME NULL', 'persetujuan_data');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'surat_kesanggupan', 'VARCHAR(255) NULL', 'status_berkas');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tanggal_kembali_berkas', 'DATETIME NULL', 'surat_kesanggupan');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'catatan_berkas', 'TEXT NULL', 'tanggal_kembali_berkas');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'petugas_verifikasi_berkas', 'VARCHAR(100) NULL', 'catatan_berkas');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'is_data_sesuai', 'TINYINT(1) DEFAULT 0', 'petugas_verifikasi_berkas');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_kelulusan_sent_at', 'DATETIME NULL', 'status_kelulusan');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'status_ttd_komitmen', "ENUM('Belum TTD','Sudah TTD') NOT NULL DEFAULT 'Belum TTD'", 'biodata_submitted_at');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_ayah', 'MEDIUMTEXT NULL', 'status_ttd_komitmen');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_ibu', 'MEDIUMTEXT NULL', 'ttd_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_nama_ayah', 'VARCHAR(150) NULL', 'ttd_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_nama_ibu', 'VARCHAR(150) NULL', 'ttd_nama_ayah');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_submitted_at', 'DATETIME NULL', 'ttd_nama_ibu');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_ip_address', 'VARCHAR(45) NULL', 'ttd_submitted_at');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_user_agent', 'TEXT NULL', 'ttd_ip_address');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'ttd_catatan', 'TEXT NULL', 'ttd_user_agent');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'file_screening_psikolog', 'VARCHAR(255) NULL', 'status_kelulusan');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'status_screening_psikolog', 'VARCHAR(50) NULL', 'file_screening_psikolog');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'catatan_screening_psikolog', 'TEXT NULL', 'status_screening_psikolog');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tgl_screening_psikolog', 'DATE NULL', 'catatan_screening_psikolog');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_psikolog_sent_at', 'DATETIME NULL', 'tgl_screening_psikolog');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'observasi_token', 'VARCHAR(64) NULL', 'biodata_token');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'status_observasi', 'VARCHAR(50) NOT NULL DEFAULT "Belum Mengisi"', 'observasi_token');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'skor_observasi', 'INT NOT NULL DEFAULT 0', 'status_observasi');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'kategori_observasi', 'VARCHAR(50) NULL', 'skor_observasi');
        self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tgl_observasi', 'DATETIME NULL', 'kategori_observasi');

        self::addIndexIfNotExists($pdo, 'spmb_pendaftar', 'idx_spmb_biodata_token', 'biodata_token');
        self::addIndexIfNotExists($pdo, 'spmb_pendaftar', 'idx_spmb_observasi_token', 'observasi_token');

        // Pastikan token terisi untuk pendaftar yang belum memiliki token
        try {
            $emptyTokens = $pdo->query("SELECT id FROM `spmb_pendaftar` WHERE `biodata_token` IS NULL OR `biodata_token` = ''")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($emptyTokens)) {
                $stmtTok = $pdo->prepare("UPDATE `spmb_pendaftar` SET `biodata_token` = ? WHERE `id` = ?");
                foreach ($emptyTokens as $pId) {
                    $token = bin2hex(random_bytes(24));
                    $stmtTok->execute([$token, $pId]);
                }
            }
        } catch (Throwable $e) {}

        // 3. Pastikan tabel spmb_pengembalian ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_pengembalian` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pendaftar_id` INT NOT NULL,
                `nomor_pengembalian` VARCHAR(50) NOT NULL UNIQUE,
                `tanggal_pengembalian` DATE NOT NULL,
                `jenis_pengembalian` ENUM('Pengembalian Formulir', 'Pengembalian Berkas', 'Pengembalian Dana / Refund', 'Pembatalan Pendaftaran') DEFAULT 'Pengembalian Formulir',
                `alasan` TEXT NOT NULL,
                `nominal_refund` DECIMAL(12,2) DEFAULT 0,
                `status` ENUM('Diajukan', 'Diproses', 'Selesai', 'Ditolak') DEFAULT 'Selesai',
                `penerima_berkas` VARCHAR(150) NULL,
                `petugas_penerima` VARCHAR(150) NULL,
                `dokumen_bukti` VARCHAR(255) NULL,
                `catatan` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_spmb_pengembalian_pendaftar` (`pendaftar_id`),
                INDEX `idx_spmb_pengembalian_tgl` (`tanggal_pengembalian`),
                INDEX `idx_spmb_pengembalian_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 4. Pastikan tabel spmb_surat_template ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_surat_template` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `jenjang` ENUM('PAUD', 'SD', 'SMP', 'SMA') NOT NULL UNIQUE,
                `judul_surat` VARCHAR(255) NOT NULL,
                `nama_sekolah` VARCHAR(255) NOT NULL,
                `kop_gambar` VARCHAR(255) NULL,
                `isi_template` LONGTEXT NOT NULL,
                `catatan_bawah` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 5. Pastikan tabel spmb_screening_psikolog ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_screening_psikolog` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pendaftar_id` INT NOT NULL UNIQUE,
                `file_pdf` VARCHAR(255) NOT NULL,
                `file_name_original` VARCHAR(255) NULL,
                `file_size` INT NULL DEFAULT 0,
                `status_rekomendasi` VARCHAR(50) DEFAULT 'Direkomendasikan',
                `catatan` TEXT NULL,
                `nama_psikolog` VARCHAR(150) NULL,
                `tanggal_screening` DATE NULL,
                `uploaded_by` INT NULL,
                `wa_sent_at` DATETIME NULL,
                `wa_sent_count` INT NOT NULL DEFAULT 0,
                `last_wa_phone` VARCHAR(30) NULL,
                `last_wa_status` VARCHAR(50) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_pendaftar_id` (`pendaftar_id`),
                INDEX `idx_status_rekomendasi` (`status_rekomendasi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 6. Pastikan tabel observasi ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_group` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `jenjang` VARCHAR(20) NOT NULL DEFAULT 'ALL',
                `nama_group` VARCHAR(150) NOT NULL,
                `deskripsi` TEXT NULL,
                `urutan` INT NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_jenjang_urutan` (`jenjang`, `urutan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_pertanyaan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `group_id` INT NOT NULL,
                `jenjang` VARCHAR(20) NOT NULL DEFAULT 'ALL',
                `pertanyaan` TEXT NOT NULL,
                `indikator` VARCHAR(255) NULL,
                `tipe_jawaban` VARCHAR(30) NOT NULL DEFAULT 'skala',
                `opsi_jawaban` TEXT NULL,
                `skor_maksimal` INT NOT NULL DEFAULT 4,
                `urutan` INT NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_group_urutan` (`group_id`, `urutan`),
                INDEX `idx_jenjang` (`jenjang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_respon` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pendaftar_id` INT NOT NULL,
                `token` VARCHAR(64) NOT NULL UNIQUE,
                `status` VARCHAR(20) NOT NULL DEFAULT 'selesai',
                `nama_pengisi` VARCHAR(255) NULL,
                `hubungan_pengisi` VARCHAR(100) NULL,
                `no_wa_pengisi` VARCHAR(150) NULL,
                `total_skor` INT NOT NULL DEFAULT 0,
                `skor_maksimal` INT NOT NULL DEFAULT 0,
                `persentase` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `kategori_hasil` VARCHAR(50) NULL,
                `catatan_orang_tua` TEXT NULL,
                `catatan_sekolah` TEXT NULL,
                `submitted_at` DATETIME NULL,
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_pendaftar` (`pendaftar_id`),
                INDEX `idx_token` (`token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `spmb_observasi_jawaban` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `respon_id` INT NOT NULL,
                `pendaftar_id` INT NOT NULL,
                `pertanyaan_id` INT NOT NULL,
                `group_id` INT NOT NULL,
                `pilihan_jawaban` VARCHAR(255) NOT NULL,
                `skor` INT NOT NULL DEFAULT 0,
                `catatan_jawaban` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_respon` (`respon_id`),
                INDEX `idx_pendaftar_pertanyaan` (`pendaftar_id`, `pertanyaan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 7. Daftarkan Modul kelola-spmb pada tabel modules
        try {
            if (self::hasTable($pdo, 'modules')) {
                $checkSpmb = $pdo->prepare("SELECT id FROM modules WHERE slug = ?");
                $checkSpmb->execute(['kelola-spmb']);
                if (!$checkSpmb->fetchColumn()) {
                    $iconSPMB = '<svg xmlns=\"http://www.w3.org/2000/svg\" fill=\"none\" viewBox=\"0 0 24 24\" stroke-width=\"1.5\" stroke=\"currentColor\"><path stroke-linecap=\"round\" stroke-linejoin=\"round\" d=\"M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.333M4.5 21V10.333\" /></svg>';
                    $pdo->prepare("INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)")
                        ->execute(['Kelola SPMB', 'kelola-spmb', 'Penerimaan Peserta Didik Baru & Siswa Pindahan (PAUD, SD, SMP, SMA)', 'Kesiswaan', $iconSPMB, '#0284C7', '/kelola-spmb', 3]);
                }
            }
        } catch (Throwable $e) {}

        // 8. Daftarkan Hak Akses (Permissions) SPMB & Petakan ke Super Admin & Admin
        try {
            if (self::hasTable($pdo, 'permissions') && self::hasTable($pdo, 'roles')) {
                $spmbPerms = [
                    ['spmb.view', 'Lihat Data SPMB', 'Melihat dashboard, pendaftar, dan laporan SPMB'],
                    ['spmb.create', 'Input Pendaftar SPMB', 'Mendaftarkan calon siswa baru dan pindahan'],
                    ['spmb.update', 'Ubah Data SPMB', 'Mengedit biodata, berkas, dan status SPMB'],
                    ['spmb.delete', 'Hapus Data SPMB', 'Menghapus data pendaftar SPMB'],
                    ['spmb.approve', 'Verifikasi & Status SPMB', 'Verifikasi berkas dan persetujuan status pendaftar'],
                    ['spmb.kelulusan', 'Kelulusan SPMB', 'Menetapkan status kelulusan & kirim notifikasi'],
                    ['spmb.psikolog', 'Screening Psikolog SPMB', 'Upload dan kelola hasil screening psikolog'],
                    ['spmb.observasi', 'Observasi Awal SPMB', 'Kelola formulir observasi awal orang tua'],
                    ['spmb.export', 'Export Data SPMB', 'Export data pendaftar ke format Excel/PDF']
                ];
                $stmtCheck = $pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
                $stmtInsert = $pdo->prepare("INSERT INTO permissions (name, slug, description, created_at) VALUES (?, ?, ?, NOW())");
                $adminRoles = $pdo->query("SELECT id FROM roles WHERE slug IN ('super_admin', 'admin')")->fetchAll(PDO::FETCH_COLUMN);
                $stmtRp = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");

                foreach ($spmbPerms as [$pName, $pSlug, $pDesc]) {
                    $stmtCheck->execute([$pSlug]);
                    $pId = $stmtCheck->fetchColumn();
                    if (!$pId) {
                        $stmtInsert->execute([$pName, $pSlug, $pDesc]);
                        $pId = $pdo->lastInsertId();
                    }
                    if ($pId && !empty($adminRoles)) {
                        foreach ($adminRoles as $rId) {
                            $stmtRp->execute([$rId, $pId]);
                        }
                    }
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * Migration 041: Pastikan tabel settings memiliki wa_gateway_enabled = 1 dan wa_gateway_provider = self_hosted
     */
    private static function migration041EnableSelfHostedWaGateway(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `settings` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `setting_key` VARCHAR(100) NOT NULL UNIQUE,
                `setting_value` TEXT,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $updates = [
            'wa_gateway_enabled'     => '1',
            'wa_gateway_provider'    => 'self_hosted',
            'wa_gateway_server_name' => 'WA Gateway eportal',
            'wa_gateway_api_url'     => 'http://127.0.0.1:8001'
        ];

        $stmtCheck = $pdo->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = ?");
        $stmtInsert = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
        $stmtUpdate = $pdo->prepare("UPDATE `settings` SET `setting_value` = ? WHERE `setting_key` = ?");

        foreach ($updates as $k => $v) {
            $stmtCheck->execute([$k]);
            $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                if ($k === 'wa_gateway_enabled' && ($existing['setting_value'] === '0' || empty($existing['setting_value']))) {
                    $stmtUpdate->execute(['1', $k]);
                } elseif ($k === 'wa_gateway_provider' && ($existing['setting_value'] === 'fonnte' || empty($existing['setting_value']))) {
                    $stmtUpdate->execute(['self_hosted', $k]);
                } elseif ($k === 'wa_gateway_api_url' && empty($existing['setting_value'])) {
                    $stmtUpdate->execute(['http://127.0.0.1:8001', $k]);
                }
            } else {
                $stmtInsert->execute([$k, $v]);
            }
        }
    }

    /**
     * Migration 042: Memastikan direktori upload SPMB & berkas ada dan berizin penuh (0777 di Linux/aaPanel)
     */
    protected static function migration042EnsureSpmbUploadPermissions(PDO $pdo): void
    {
        $uploadDirs = [
            BASE_PATH . '/public/uploads',
            BASE_PATH . '/public/uploads/spmb',
            BASE_PATH . '/public/uploads/spmb/berkas',
            BASE_PATH . '/public/uploads/spmb/psikolog',
        ];
        foreach ($uploadDirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            @chmod($dir, 0777);
        }
    }

    /**
     * Migration 043: Tambah kolom harapan_orang_tua pada spmb_observasi_respon
     */
    protected static function migration043AddSpmbObservasiHarapanOrangTua(PDO $pdo): void
    {
        $cols = $pdo->query("SHOW COLUMNS FROM `spmb_observasi_respon` LIKE 'harapan_orang_tua'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE `spmb_observasi_respon` ADD COLUMN `harapan_orang_tua` TEXT NULL AFTER `catatan_orang_tua`");
        }
    }

    /**
     * Migration 044: Sinkronisasi integritas status biodata dan status berkas SPMB.
     * 1. Berkas lengkap hanya jika diverifikasi petugas melalui fitur Cek & Terima Berkas.
     * 2. Biodata lengkap hanya jika telah disubmit final (biodata_submitted_at terisi).
     */
    protected static function migration044FixSpmbBiodataAndBerkasStatus(PDO $pdo): void
    {
        // 1. Reset status_berkas ke 'Belum Dikembalikan' jika belum pernah diverifikasi admin
        $pdo->exec("
            UPDATE `spmb_pendaftar` 
            SET `status_berkas` = 'Belum Dikembalikan' 
            WHERE `status_berkas` = 'Lengkap' 
              AND (`petugas_verifikasi_berkas` IS NULL OR `petugas_verifikasi_berkas` = '') 
              AND `tanggal_kembali_berkas` IS NULL
        ");

        // 2. Reset biodata_status ke 'Draft' jika belum pernah disubmit final
        $pdo->exec("
            UPDATE `spmb_pendaftar` 
            SET `biodata_status` = 'Draft' 
            WHERE LOWER(`biodata_status`) = 'lengkap' 
              AND `biodata_submitted_at` IS NULL
        ");
    }

    /**
     * Migration 045: Menambahkan tracking promosi calon siswa dari Daftar Tunggu ke Siswa Baru
     */
    protected static function migration045AddSpmbPromosiDaftarTungguFeatures(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'is_dari_daftar_tunggu', 'TINYINT(1) NOT NULL DEFAULT 0', 'jenis_pendaftaran');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'nomor_daftar_tunggu', 'VARCHAR(50) NULL', 'is_dari_daftar_tunggu');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tgl_promosi_siswa_baru', 'DATETIME NULL', 'nomor_daftar_tunggu');

            try {
                $cols = $pdo->query("SHOW INDEX FROM `spmb_pendaftar` WHERE Key_name = 'idx_spmb_dari_dt'")->fetchAll();
                if (empty($cols)) {
                    $pdo->exec("ALTER TABLE `spmb_pendaftar` ADD INDEX `idx_spmb_dari_dt` (`is_dari_daftar_tunggu`)");
                }
            } catch (Throwable $e) {}
        }
    }

    /**
     * Migration 046: Tabel Modul Kelola Cuti Pegawai (Jenis Cuti, Saldo Pegawai, Pengajuan, & Log Pengurangan)
     */
    protected static function migration046CreateCutiPegawaiTables(PDO $pdo): void
    {
        if (file_exists(BASE_PATH . '/modules/kelola-cuti/models/CutiModel.php')) {
            require_once BASE_PATH . '/modules/kelola-cuti/models/CutiModel.php';
            if (class_exists('CutiModel')) {
                CutiModel::init();
            }
        }
    }

    /**
     * Migration 047: Tabel Modul Kelola Absen Pegawai (Pengaturan Global, Lokasi Custom Unit, Lokasi Custom Pegawai, & Log)
     */
    protected static function migration047CreateAbsenPegawaiTables(PDO $pdo): void
    {
        if (file_exists(BASE_PATH . '/modules/kelola-absen-pegawai/models/AbsenPegawaiModel.php')) {
            require_once BASE_PATH . '/modules/kelola-absen-pegawai/models/AbsenPegawaiModel.php';
            if (class_exists('AbsenPegawaiModel')) {
                AbsenPegawaiModel::init();
            }
        }
    }

    /**
     * Migration 048: Tambah kolom riwayat broadcast WhatsApp pendaftar Daftar Tunggu
     */
    protected static function migration048AddSpmbDaftarTungguWaColumns(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_dt_sent_at', 'DATETIME NULL', 'wa_psikolog_sent_at');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_dt_sent_count', 'INT NOT NULL DEFAULT 0', 'wa_dt_sent_at');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'last_wa_dt_phone', 'VARCHAR(30) NULL', 'wa_dt_sent_count');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'last_wa_dt_status', 'VARCHAR(50) NULL', 'last_wa_dt_phone');
        }
    }

    /**
     * Migration 049: Registrasi Modul Kelola Jurnal Guru (Administrasi Guru & Rekap KBM)
     */
    protected static function migration049RegisterKelolaJurnalGuruModule(PDO $pdo): void
    {
        // 1. Pastikan tabel jurnal_mengajar lengkap dengan kolom yang dibutuhkan
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_mengajar` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `kode_jurnal` VARCHAR(50) NULL UNIQUE,
                `jadwal_id` INT NULL,
                `guru_id` INT NULL,
                `nama_guru` VARCHAR(150) NULL,
                `kelas` VARCHAR(50) NULL,
                `mata_pelajaran` VARCHAR(100) NULL,
                `tanggal` DATE NOT NULL,
                `jam_ke` VARCHAR(20) DEFAULT '1',
                `jumlah_jp` INT NOT NULL DEFAULT 2,
                `materi_pokok` TEXT NULL,
                `uraian_kegiatan` TEXT NULL,
                `catatan_kelas` TEXT NULL,
                `kehadiran_summary` VARCHAR(255) NULL,
                `foto_kegiatan` VARCHAR(255) NULL,
                `status` ENUM('draft', 'selesai', 'tervalidasi') DEFAULT 'selesai',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_jurnal_tanggal` (`tanggal`),
                INDEX `idx_jurnal_guru` (`guru_id`),
                INDEX `idx_jurnal_kelas` (`kelas`),
                INDEX `idx_jurnal_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (self::hasTable($pdo, 'jurnal_mengajar')) {
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'kode_jurnal', 'VARCHAR(50) NULL', 'id');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'jadwal_id', 'INT NULL', 'kode_jurnal');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'guru_id', 'INT NULL', 'jadwal_id');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'nama_guru', 'VARCHAR(150) NULL', 'guru_id');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'kelas', 'VARCHAR(50) NULL', 'nama_guru');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'mata_pelajaran', 'VARCHAR(100) NULL', 'kelas');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'jam_ke', "VARCHAR(20) DEFAULT '1'", 'tanggal');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'jumlah_jp', 'INT NOT NULL DEFAULT 2', 'jam_ke');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'materi_pokok', 'TEXT NULL', 'jumlah_jp');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'uraian_kegiatan', 'TEXT NULL', 'materi_pokok');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'catatan_kelas', 'TEXT NULL', 'uraian_kegiatan');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'kehadiran_summary', 'VARCHAR(255) NULL', 'catatan_kelas');
            self::addColumnIfNotExists($pdo, 'jurnal_mengajar', 'status', "ENUM('draft', 'selesai', 'tervalidasi') DEFAULT 'selesai'", 'foto_kegiatan');
        }

        // 2. Daftarkan Modul kelola-jurnal-guru ke tabel modules
        if (self::hasTable($pdo, 'modules')) {
            $checkMod = $pdo->prepare("SELECT id FROM modules WHERE slug = ?");
            $checkMod->execute(['kelola-jurnal-guru']);
            $moduleId = $checkMod->fetchColumn();

            $icon = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 7.5l-4.5 4.5m0 0l-1.5-1.5" /></svg>';

            if (!$moduleId) {
                $insMod = $pdo->prepare("
                    INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $insMod->execute([
                    'Kelola Jurnal Guru',
                    'kelola-jurnal-guru',
                    'Monitoring pengisian jurnal KBM harian, verifikasi materi, dan rekapitulasi beban Jam Pelajaran (JP) guru',
                    'Administrasi Guru',
                    $icon,
                    '#0284c7',
                    '/kelola-jurnal-guru',
                    10
                ]);
                $moduleId = $pdo->lastInsertId();
            } else {
                $updMod = $pdo->prepare("
                    UPDATE modules 
                    SET name = ?, description = ?, module_group = ?, icon_svg = ?, color = ?, route = ?, is_active = 1
                    WHERE id = ?
                ");
                $updMod->execute([
                    'Kelola Jurnal Guru',
                    'Monitoring pengisian jurnal KBM harian, verifikasi materi, dan rekapitulasi beban Jam Pelajaran (JP) guru',
                    'Administrasi Guru',
                    $icon,
                    '#0284c7',
                    '/kelola-jurnal-guru',
                    $moduleId
                ]);
            }

            // 3. Hak Akses (Permissions) untuk Jurnal Guru
            if ($moduleId && self::hasTable($pdo, 'permissions')) {
                $permissions = [
                    ['jurnal.view', 'Lihat Jurnal Guru', 'Melihat rekap jurnal KBM, jam mengajar (JP), dan presensi kelas'],
                    ['jurnal.manage', 'Validasi / Kelola Jurnal', 'Memvalidasi status jurnal mengajar dan mencetak rekapitulasi JP'],
                    ['jurnal.delete', 'Hapus Jurnal Guru', 'Menghapus catatan jurnal mengajar guru']
                ];

                $stmtPermCheck = $pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
                $stmtPermIns   = $pdo->prepare("INSERT INTO permissions (name, slug, description, module_id) VALUES (?, ?, ?, ?)");
                $stmtPermUpd   = $pdo->prepare("UPDATE permissions SET name = ?, description = ?, module_id = ? WHERE id = ?");

                $permIds = [];
                foreach ($permissions as $p) {
                    $stmtPermCheck->execute([$p[0]]);
                    $pId = $stmtPermCheck->fetchColumn();
                    if (!$pId) {
                        $stmtPermIns->execute([$p[1], $p[0], $p[2], $moduleId]);
                        $pId = $pdo->lastInsertId();
                    } else {
                        $stmtPermUpd->execute([$p[1], $p[2], $moduleId, $pId]);
                    }
                    $permIds[] = (int)$pId;
                }

                // Map to module_permissions
                if (self::hasTable($pdo, 'module_permissions')) {
                    $stmtMpCheck = $pdo->prepare("SELECT 1 FROM module_permissions WHERE module_id = ? AND permission_id = ?");
                    $stmtMpIns   = $pdo->prepare("INSERT INTO module_permissions (module_id, permission_id) VALUES (?, ?)");
                    foreach ($permIds as $pId) {
                        $stmtMpCheck->execute([$moduleId, $pId]);
                        if (!$stmtMpCheck->fetchColumn()) {
                            $stmtMpIns->execute([$moduleId, $pId]);
                        }
                    }
                }

                // Map to role_permissions for Admin & Management Roles
                if (self::hasTable($pdo, 'role_permissions') && self::hasTable($pdo, 'roles')) {
                    $roles = $pdo->query("SELECT id, name FROM roles")->fetchAll(PDO::FETCH_ASSOC);
                    $stmtRpCheck = $pdo->prepare("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission_id = ?");
                    $stmtRpIns   = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");

                    foreach ($roles as $r) {
                        $roleName = strtolower($r['name'] ?? '');
                        $roleId = (int)$r['id'];

                        foreach ($permIds as $pId) {
                            $stmtRpCheck->execute([$roleId, $pId]);
                            if (!$stmtRpCheck->fetchColumn()) {
                                // Super admin, admin, kepsek, waka get all jurnal permissions
                                if (strpos($roleName, 'admin') !== false || strpos($roleName, 'kepala') !== false || strpos($roleName, 'kurikulum') !== false || strpos($roleName, 'operator') !== false) {
                                    $stmtRpIns->execute([$roleId, $pId]);
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Migration 050: Sinkronisasi Jadwal Penugasan Mengajar ke jadwal_pelajaran
     * untuk KBM Portal Guru dan Web Monitoring.
     */
    private static function migration050SyncPortalGuruSchedulesAndRules(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'jadwal_pelajaran')) {
            return;
        }

        // Cari grup_id aktif atau grup_id default
        $grupId = 1;
        if (self::hasTable($pdo, 'jadwal_grup')) {
            $gId = $pdo->query("SELECT id FROM jadwal_grup WHERE is_active = 1 LIMIT 1")->fetchColumn();
            if ($gId) {
                $grupId = (int)$gId;
            } else {
                $gIdAny = $pdo->query("SELECT id FROM jadwal_grup ORDER BY id ASC LIMIT 1")->fetchColumn();
                if ($gIdAny) {
                    $grupId = (int)$gIdAny;
                }
            }
        }

        // Cari guru Ayu Musdalifah (pegawai_id = 17 atau cari berdasarkan nama/email)
        $ayuId = 17;
        $namaGuru = 'Ayu Musdalifah, S.Pd';
        if (self::hasTable($pdo, 'pegawai')) {
            $fRow = $pdo->query("SELECT id, nama, gelar FROM pegawai WHERE nama LIKE '%Ayu Musdalifah%' OR email LIKE '%ayumusdalifah%' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($fRow && !empty($fRow['id'])) {
                $ayuId = (int)$fRow['id'];
                $namaWithGelar = trim(($fRow['nama'] ?? '') . (!empty($fRow['gelar']) ? ', ' . $fRow['gelar'] : ''));
                if (!empty($namaWithGelar)) {
                    $namaGuru = $namaWithGelar;
                }
            }
        }

        // Schedule entries to ensure exist
        $defaultSchedules = [
            [
                'hari' => 'Senin',
                'jam_ke' => 1,
                'jam_mulai' => '07:30:00',
                'jam_selesai' => '08:00:00',
                'nama_kelas' => 'Kelas 5 Ibnu Abbas',
                'mata_pelajaran' => 'SbdP',
                'ruangan' => 'Ruang Kelas 5 Ibnu Abbas',
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Senin',
                'jam_ke' => 2,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '08:30:00',
                'nama_kelas' => 'Kelas 5 Ibnu Abbas',
                'mata_pelajaran' => 'SbdP',
                'ruangan' => 'Ruang Kelas 5 Ibnu Abbas',
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Jumat',
                'jam_ke' => 1,
                'jam_mulai' => '07:30:00',
                'jam_selesai' => '08:00:00',
                'nama_kelas' => 'Kelas 5 Ibnu Abbas',
                'mata_pelajaran' => 'SbdP',
                'ruangan' => 'Ruang Kelas 5 Ibnu Abbas',
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Jumat',
                'jam_ke' => 2,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '08:30:00',
                'nama_kelas' => 'Kelas 5 Ibnu Abbas',
                'mata_pelajaran' => 'SbdP',
                'ruangan' => 'Ruang Kelas 5 Ibnu Abbas',
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Jumat',
                'jam_ke' => 3,
                'jam_mulai' => '08:30:00',
                'jam_selesai' => '09:00:00',
                'nama_kelas' => "Kelas 5 ABdullah bin Mas'u",
                'mata_pelajaran' => 'SbdP',
                'ruangan' => "Ruang Kelas 5 ABdullah bin Mas'u",
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Jumat',
                'jam_ke' => 4,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '09:30:00',
                'nama_kelas' => "Kelas 5 ABdullah bin Mas'u",
                'mata_pelajaran' => 'SbdP',
                'ruangan' => "Ruang Kelas 5 ABdullah bin Mas'u",
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Kamis',
                'jam_ke' => 1,
                'jam_mulai' => '07:30:00',
                'jam_selesai' => '08:00:00',
                'nama_kelas' => 'Kelas 5 Muadz bin jabal',
                'mata_pelajaran' => 'SbdP',
                'ruangan' => 'Ruang Kelas 5 Muadz bin jabal',
                'jenjang' => 'SD',
            ],
            [
                'hari' => 'Kamis',
                'jam_ke' => 2,
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '08:30:00',
                'nama_kelas' => 'Kelas 5 Muadz bin jabal',
                'mata_pelajaran' => 'SbdP',
                'ruangan' => 'Ruang Kelas 5 Muadz bin jabal',
                'jenjang' => 'SD',
            ],
        ];

        $checkStmt = $pdo->prepare("SELECT id FROM jadwal_pelajaran WHERE pegawai_id = ? AND hari = ? AND nama_kelas = ? AND jam_ke = ? LIMIT 1");
        $insertStmt = $pdo->prepare("
            INSERT INTO jadwal_pelajaran (
                grup_id, hari, jam_ke, jam_mulai, jam_selesai,
                nama_kelas, jenjang, pegawai_id, nama_guru, mata_pelajaran,
                ruangan, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, NOW(), NOW()
            )
        ");

        foreach ($defaultSchedules as $sch) {
            $checkStmt->execute([$ayuId, $sch['hari'], $sch['nama_kelas'], $sch['jam_ke']]);
            if (!$checkStmt->fetchColumn()) {
                $insertStmt->execute([
                    $grupId,
                    $sch['hari'],
                    $sch['jam_ke'],
                    $sch['jam_mulai'],
                    $sch['jam_selesai'],
                    $sch['nama_kelas'],
                    $sch['jenjang'],
                    $ayuId,
                    $namaGuru,
                    $sch['mata_pelajaran'],
                    $sch['ruangan'],
                ]);
            }
        }
    }

    /**
     * 051. Add composite performance indexes for scalable queries across portal web & mobile
     */
    private static function migration051AddPerformanceIndexes(PDO $pdo): void
    {
        $indexes = [
            ['jurnal_mengajar', 'idx_jm_tanggal_guru', '`tanggal`, `guru_id`'],
            ['jurnal_mengajar', 'idx_jm_jadwal_tanggal', '`jadwal_id`, `tanggal`'],
            ['jadwal_pelajaran', 'idx_jp_grup_pegawai_hari', '`grup_id`, `pegawai_id`, `hari`'],
            ['jadwal_pelajaran', 'idx_jp_grup_hari_kelas', '`grup_id`, `hari`, `nama_kelas`'],
            ['presensi_kelas', 'idx_pk_tanggal_kelas', '`tanggal`, `kelas`'],
            ['presensi_kelas_detail', 'idx_pkd_presensi_siswa', '`presensi_kelas_id`, `siswa_id`'],
            ['siswa', 'idx_siswa_active_kelas', '`is_active`, `kelas`'],
            ['pegawai', 'idx_pegawai_email', '`email`'],
            ['pegawai', 'idx_pegawai_nama', '`nama`'],
            ['pegawai_penugasan', 'idx_pp_grup_pegawai', '`grup_id`, `pegawai_id`'],
            ['pegawai_penugasan', 'idx_pp_grup_wali', '`grup_id`, `wali_kelas_nama`'],
            ['pegawai_penugasan_mengajar', 'idx_ppm_grup_pegawai', '`grup_id`, `pegawai_id`'],
        ];

        foreach ($indexes as [$table, $indexName, $columns]) {
            self::addIndexIfNotExists($pdo, $table, $indexName, $columns);
        }
    }

    /**
     * 052. Synchronize mutabaah_ibadah_guru schema and indexes for Mobile + Web Portal Rekap Ibadah
     */
    private static function migration052SyncMutabaahIbadahGuruSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `mutabaah_ibadah_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `guru_id` int(11) NOT NULL,
                `tanggal` date NOT NULL,
                `gender` enum('L','P') DEFAULT 'P',
                `sholat_subuh` tinyint(1) DEFAULT 0,
                `sholat_subuh_loc` enum('rumah','masjid') DEFAULT 'rumah',
                `sholat_dzuhur` tinyint(1) DEFAULT 0,
                `sholat_dzuhur_loc` enum('rumah','masjid') DEFAULT 'rumah',
                `sholat_ashar` tinyint(1) DEFAULT 0,
                `sholat_ashar_loc` enum('rumah','masjid') DEFAULT 'rumah',
                `sholat_maghrib` tinyint(1) DEFAULT 0,
                `sholat_maghrib_loc` enum('rumah','masjid') DEFAULT 'rumah',
                `sholat_isya` tinyint(1) DEFAULT 0,
                `sholat_isya_loc` enum('rumah','masjid') DEFAULT 'rumah',
                `tilawah_checked` tinyint(1) DEFAULT 0,
                `tilawah_surah` varchar(100) DEFAULT NULL,
                `tilawah_duration_seconds` int(11) DEFAULT 0,
                `dzikir_istighfar` tinyint(1) DEFAULT 0,
                `dzikir_sholawat` tinyint(1) DEFAULT 0,
                `tadabbur_checked` tinyint(1) DEFAULT 0,
                `tadabbur_notes` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `unique_guru_tanggal` (`guru_id`, `tanggal`),
                KEY `idx_mig_tanggal` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (!self::hasColumn($pdo, 'mutabaah_ibadah_guru', 'guru_id')) {
            self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'guru_id', 'INT(11) NOT NULL DEFAULT 0', 'id');
            if (self::hasColumn($pdo, 'mutabaah_ibadah_guru', 'pegawai_id')) {
                try {
                    $pdo->exec("UPDATE `mutabaah_ibadah_guru` SET `guru_id` = `pegawai_id` WHERE `guru_id` = 0");
                } catch (Throwable $e) {}
            }
        }

        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'gender', "ENUM('L','P') DEFAULT 'P'", 'tanggal');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'sholat_subuh_loc', "ENUM('rumah','masjid') DEFAULT 'rumah'", 'sholat_subuh');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'sholat_dzuhur_loc', "ENUM('rumah','masjid') DEFAULT 'rumah'", 'sholat_dzuhur');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'sholat_ashar_loc', "ENUM('rumah','masjid') DEFAULT 'rumah'", 'sholat_ashar');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'sholat_maghrib_loc', "ENUM('rumah','masjid') DEFAULT 'rumah'", 'sholat_maghrib');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'sholat_isya_loc', "ENUM('rumah','masjid') DEFAULT 'rumah'", 'sholat_isya');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'tilawah_checked', 'TINYINT(1) DEFAULT 0', 'sholat_isya_loc');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'tilawah_surah', 'VARCHAR(100) DEFAULT NULL', 'tilawah_checked');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'tilawah_duration_seconds', 'INT(11) DEFAULT 0', 'tilawah_surah');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'dzikir_istighfar', 'TINYINT(1) DEFAULT 0', 'tilawah_duration_seconds');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'dzikir_sholawat', 'TINYINT(1) DEFAULT 0', 'dzikir_istighfar');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'tadabbur_checked', 'TINYINT(1) DEFAULT 0', 'dzikir_sholawat');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'tadabbur_notes', 'TEXT DEFAULT NULL', 'tadabbur_checked');
        self::addColumnIfNotExists($pdo, 'mutabaah_ibadah_guru', 'updated_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', 'created_at');

        self::addIndexIfNotExists($pdo, 'mutabaah_ibadah_guru', 'unique_guru_tanggal', '`guru_id`, `tanggal`', true);
        self::addIndexIfNotExists($pdo, 'mutabaah_ibadah_guru', 'idx_mig_tanggal', '`tanggal`');

        // Pastikan modul kelola-ibadah-guru & permissions aktif
        if (self::hasTable($pdo, 'modules')) {
            $checkMod = $pdo->prepare("SELECT id FROM modules WHERE slug = ? LIMIT 1");
            $checkMod->execute(['kelola-ibadah-guru']);
            $modId = $checkMod->fetchColumn();
            if ($modId) {
                $pdo->prepare("UPDATE modules SET is_active = 1 WHERE id = ?")->execute([$modId]);
            }
        }
    }

    /**
     * 053. Add granular Dashboard Feature permissions to all modules and sync RBAC matrix.
     */
    private static function migration053AddDashboardFeaturePermissionsToAllModules(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'permissions') || !self::hasTable($pdo, 'modules')) {
            return;
        }

        // 0. Bersihkan izin terbalik/duplikat (jika ada nama dan slug tertukar)
        $swapped = $pdo->query("SELECT id, name, slug FROM permissions WHERE name LIKE '%.%' AND (slug NOT LIKE '%.%' OR slug IS NULL)")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($swapped as $sw) {
            $realSlug = $sw['name'];
            $realName = $sw['slug'] ?: $realSlug;
            $canon = $pdo->prepare("SELECT id, module_id FROM permissions WHERE slug = ? AND id != ? LIMIT 1");
            $canon->execute([$realSlug, $sw['id']]);
            $canRow = $canon->fetch(PDO::FETCH_ASSOC);
            if ($canRow) {
                if (self::hasTable($pdo, 'role_permissions')) {
                    $pdo->prepare("UPDATE IGNORE role_permissions SET permission_id = ? WHERE permission_id = ?")->execute([$canRow['id'], $sw['id']]);
                    $pdo->prepare("DELETE FROM role_permissions WHERE permission_id = ?")->execute([$sw['id']]);
                }
                $pdo->prepare("DELETE FROM permissions WHERE id = ?")->execute([$sw['id']]);
            } else {
                $modSlug = null;
                if (str_starts_with($realSlug, 'quran_siswa.')) $modSlug = 'kelola-quran-siswa';
                elseif (str_starts_with($realSlug, 'spmb.')) $modSlug = 'kelola-spmb';
                elseif (str_starts_with($realSlug, 'absen_siswa.')) $modSlug = 'kelola-absen-siswa';
                elseif (str_starts_with($realSlug, 'nilai.')) $modSlug = 'kelola-nilai';
                elseif (str_starts_with($realSlug, 'pegawai.')) $modSlug = 'kelola-pegawai';

                $modId = null;
                if ($modSlug) {
                    $mStmt = $pdo->prepare("SELECT id FROM modules WHERE slug = ? LIMIT 1");
                    $mStmt->execute([$modSlug]);
                    $modId = $mStmt->fetchColumn() ?: null;
                }
                $pdo->prepare("UPDATE permissions SET name = ?, slug = ?, module_id = ? WHERE id = ?")->execute([$realName, $realSlug, $modId, $sw['id']]);
                if ($modId && self::hasTable($pdo, 'module_permissions')) {
                    $pdo->prepare("INSERT IGNORE INTO module_permissions (module_id, permission_id) VALUES (?, ?)")->execute([$modId, $sw['id']]);
                }
            }
        }

        // 1. Perbaiki permission yang belum terikat ke module_id
        $fixModuleMap = [
            'absen_siswa.%'        => 'kelola-absen-siswa',
            'quran_siswa.%'        => 'kelola-quran-siswa',
            'nilai.%'              => 'kelola-nilai',
            'pegawai.penugasan'    => 'kelola-pegawai',
            'spmb.%'               => 'kelola-spmb',
            'jurnal.%'             => 'kelola-jurnal-guru',
            'ibadah_guru.%'        => 'kelola-ibadah-guru',
            'sarpras.%'            => 'kelola-sarpras',
            'cuti.%'               => 'kelola-cuti',
            'izin_guru.%'          => 'kelola-izin-guru',
            'pelanggaran_siswa.%'  => 'kelola-pelanggaran-siswa',
            'buku_angkatan.%'      => 'kelola-buku-angkatan-siswa',
            'ujian.%'              => 'kelola-ujian',
            'raport.%'             => 'kelola-raport',
            'kpi.%'                => 'kelola-kpi',
            'quran_pegawai.%'      => 'kelola-quran-pegawai',
            'perangkat.%'          => 'kelola-perangkat-pembelajaran',
            'siswa.%'              => 'kelola-siswa',
            'pegawai.%'            => 'kelola-pegawai',
            'users.%'              => 'kelola-pengguna',
            'roles.%'              => 'kelola-peran',
            'modules.%'            => 'manajemen-modul',
            'settings.%'           => 'pengaturan-sistem',
            'dashboard.%'          => 'dashboard',
        ];

        foreach ($fixModuleMap as $pattern => $moduleSlug) {
            $stmtMod = $pdo->prepare("SELECT id FROM modules WHERE slug = ? LIMIT 1");
            $stmtMod->execute([$moduleSlug]);
            $modId = $stmtMod->fetchColumn();
            if ($modId) {
                if (str_contains($pattern, '%')) {
                    $upd = $pdo->prepare("UPDATE permissions SET module_id = ? WHERE (module_id IS NULL OR module_id = 0) AND slug LIKE ?");
                    $upd->execute([$modId, $pattern]);
                } else {
                    $upd = $pdo->prepare("UPDATE permissions SET module_id = ? WHERE (module_id IS NULL OR module_id = 0) AND slug = ?");
                    $upd->execute([$modId, $pattern]);
                }
            }
        }

        // 2. Daftar Fitur Dashboard untuk seluruh modul
        $dashboardPermDefs = [
            'kelola-siswa'                  => ['slug' => 'siswa.dashboard', 'name' => 'Dashboard Siswa', 'desc' => 'Akses fitur dan widget ringkasan statistik kesiswaan pada dashboard'],
            'kelola-pegawai'                => ['slug' => 'pegawai.dashboard', 'name' => 'Dashboard Pegawai', 'desc' => 'Akses fitur dan widget ringkasan statistik kepegawaian pada dashboard'],
            'kelola-perangkat-pembelajaran' => ['slug' => 'perangkat.dashboard', 'name' => 'Dashboard Perangkat', 'desc' => 'Akses fitur dan widget ringkasan verifikasi perangkat ajar pada dashboard'],
            'kelola-nilai'                  => ['slug' => 'nilai.dashboard', 'name' => 'Dashboard Nilai', 'desc' => 'Akses fitur dan widget ringkasan capaian penilaian siswa pada dashboard'],
            'kelola-raport'                 => ['slug' => 'raport.dashboard', 'name' => 'Dashboard Raport', 'desc' => 'Akses fitur dan widget ringkasan cetak raport siswa pada dashboard'],
            'kelola-jurnal-guru'            => ['slug' => 'jurnal.dashboard', 'name' => 'Dashboard Jurnal Guru', 'desc' => 'Akses fitur dan widget monitoring pengisian jurnal mengajar pada dashboard'],
            'kelola-absen-siswa'            => ['slug' => 'absen_siswa.dashboard', 'name' => 'Dashboard Absen Siswa', 'desc' => 'Akses fitur dan widget presensi harian santri/siswa pada dashboard'],
            'kelola-absen-pegawai'          => ['slug' => 'absen_pegawai.dashboard', 'name' => 'Dashboard Absen Pegawai', 'desc' => 'Akses fitur dan widget presensi harian guru & pegawai pada dashboard'],
            'kelola-quran-siswa'            => ['slug' => 'quran_siswa.dashboard', 'name' => 'Dashboard Qur\'an Siswa', 'desc' => 'Akses fitur dan widget capaian setoran Quran siswa pada dashboard'],
            'kelola-quran-siswa-paud'       => ['slug' => 'quran_paud.dashboard', 'name' => 'Dashboard Qur\'an PAUD', 'desc' => 'Akses fitur dan widget Quran PAUD pada dashboard'],
            'kelola-quran-siswa-sd'         => ['slug' => 'quran_sd.dashboard', 'name' => 'Dashboard Qur\'an SD', 'desc' => 'Akses fitur dan widget Quran SD pada dashboard'],
            'kelola-quran-siswa-smp-sma'    => ['slug' => 'quran_smp_sma.dashboard', 'name' => 'Dashboard Qur\'an SMP/SMA', 'desc' => 'Akses fitur dan widget Quran SMP/SMA pada dashboard'],
            'kelola-ujian'                  => ['slug' => 'ujian.dashboard', 'name' => 'Dashboard Ujian', 'desc' => 'Akses fitur dan widget monitoring sesi ujian CBT pada dashboard'],
            'kelola-cuti'                   => ['slug' => 'cuti.dashboard', 'name' => 'Dashboard Cuti', 'desc' => 'Akses fitur dan widget status pengajuan & approval cuti pada dashboard'],
            'kelola-quran-pegawai'          => ['slug' => 'quran_pegawai.dashboard', 'name' => 'Dashboard Qur\'an Pegawai', 'desc' => 'Akses fitur dan widget tilawah Al-Quran pegawai pada dashboard'],
            'kelola-kpi'                    => ['slug' => 'kpi.dashboard', 'name' => 'Dashboard KPI', 'desc' => 'Akses fitur dan widget evaluasi kinerja & KPI pegawai pada dashboard'],
            'kelola-ibadah-guru'            => ['slug' => 'ibadah_guru.dashboard', 'name' => 'Dashboard Ibadah Pegawai', 'desc' => 'Akses fitur dan widget mutaba\'ah ibadah harian pegawai pada dashboard'],
            'kelola-spmb'                   => ['slug' => 'spmb.dashboard', 'name' => 'Dashboard SPMB', 'desc' => 'Akses fitur dan widget analitik pendaftar & seleksi SPMB pada dashboard'],
            'kelola-pelanggaran-siswa'      => ['slug' => 'pelanggaran_siswa.dashboard', 'name' => 'Dashboard Pelanggaran Siswa', 'desc' => 'Akses fitur dan widget rekap poin kedisiplinan siswa pada dashboard'],
            'kelola-izin-guru'              => ['slug' => 'izin_guru.dashboard', 'name' => 'Dashboard Izin Guru', 'desc' => 'Akses fitur dan widget pengajuan izin guru pada dashboard'],
            'kelola-buku-angkatan-siswa'    => ['slug' => 'buku_angkatan.dashboard', 'name' => 'Dashboard Buku Angkatan', 'desc' => 'Akses fitur dan widget data buku angkatan siswa pada dashboard'],
            'kelola-sarpras'                => ['slug' => 'sarpras.dashboard', 'name' => 'Dashboard Sarpras', 'desc' => 'Akses fitur dan widget inventaris sarana prasarana pada dashboard'],
            'kelola-pengguna'               => ['slug' => 'users.dashboard', 'name' => 'Dashboard Pengguna', 'desc' => 'Akses fitur dan widget statistik pengguna sistem pada dashboard'],
            'kelola-peran'                  => ['slug' => 'roles.dashboard', 'name' => 'Dashboard Peran', 'desc' => 'Akses fitur dan widget matriks hak akses peran pada dashboard'],
            'manajemen-modul'               => ['slug' => 'modules.dashboard', 'name' => 'Dashboard Modul', 'desc' => 'Akses fitur dan widget status modul aplikasi pada dashboard'],
            'pengaturan-sistem'             => ['slug' => 'settings.dashboard', 'name' => 'Dashboard Pengaturan Sistem', 'desc' => 'Akses fitur dan widget status konfigurasi & sistem pada dashboard'],
        ];

        // Pastikan modul yang ada di database dicek
        $modules = $pdo->query("SELECT id, slug, name FROM modules")->fetchAll(PDO::FETCH_ASSOC);
        $modMap = [];
        foreach ($modules as $m) {
            $modMap[$m['slug']] = $m;
        }

        $stmtCheckPerm = $pdo->prepare("SELECT id FROM permissions WHERE slug = ? LIMIT 1");
        $stmtInsPerm = $pdo->prepare("INSERT INTO permissions (name, slug, description, module_id, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmtUpdPerm = $pdo->prepare("UPDATE permissions SET module_id = ?, name = COALESCE(NULLIF(name, ''), ?), description = COALESCE(NULLIF(description, ''), ?) WHERE id = ?");
        
        $adminRoleIds = [];
        if (self::hasTable($pdo, 'roles')) {
            $adminRoleIds = $pdo->query("SELECT id FROM roles WHERE slug IN ('super_admin', 'admin')")->fetchAll(PDO::FETCH_COLUMN);
        }

        $stmtRolePerm = self::hasTable($pdo, 'role_permissions') ? $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)") : null;
        $stmtModPerm = self::hasTable($pdo, 'module_permissions') ? $pdo->prepare("INSERT IGNORE INTO module_permissions (module_id, permission_id) VALUES (?, ?)") : null;

        foreach ($dashboardPermDefs as $modSlug => $def) {
            if (!isset($modMap[$modSlug])) {
                continue;
            }
            $moduleId = (int)$modMap[$modSlug]['id'];

            $stmtCheckPerm->execute([$def['slug']]);
            $permId = $stmtCheckPerm->fetchColumn();

            if (!$permId) {
                $stmtInsPerm->execute([$def['name'], $def['slug'], $def['desc'], $moduleId]);
                $permId = (int)$pdo->lastInsertId();
            } else {
                $stmtUpdPerm->execute([$moduleId, $def['name'], $def['desc'], $permId]);
            }

            // Sync ke module_permissions
            if ($stmtModPerm && $permId) {
                $stmtModPerm->execute([$moduleId, $permId]);
            }

            // Berikan ke Super Admin dan Admin
            if ($stmtRolePerm && $permId) {
                foreach ($adminRoleIds as $rId) {
                    $stmtRolePerm->execute([$rId, $permId]);
                }
            }

            // Sinkronkan ke peran non-admin yang SUDAH memiliki izin view/akses modul ini sebelumnya
            // (misal Role Divisi Sarpras yang punya sarpras.view otomatis dapat sarpras.dashboard)
            if (self::hasTable($pdo, 'role_permissions')) {
                $viewSlugCandidates = [
                    str_replace('.dashboard', '.view', $def['slug']),
                    str_replace('.dashboard', '.manage', $def['slug']),
                ];
                foreach ($viewSlugCandidates as $vSlug) {
                    $rolesWithView = $pdo->prepare("
                        SELECT DISTINCT rp.role_id 
                        FROM role_permissions rp
                        JOIN permissions p ON rp.permission_id = p.id
                        WHERE p.slug = ?
                    ");
                    $rolesWithView->execute([$vSlug]);
                    $roleIds = $rolesWithView->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($roleIds as $rId) {
                        $stmtRolePerm->execute([$rId, $permId]);
                    }
                }
            }
        }

        // 3. Pastikan semua permissions yang sudah ada tersinkron ke module_permissions
        if ($stmtModPerm) {
            $pdo->exec("
                INSERT IGNORE INTO module_permissions (module_id, permission_id)
                SELECT module_id, id FROM permissions 
                WHERE module_id IS NOT NULL AND module_id > 0
            ");
        }
    }

    /**
     * Migration 054: Tambah fitur link group WA observasi untuk 4 unit (PAUD, SD, SMP, SMA)
     * dan pencatatan konfirmasi masuk group di sistem.
     */
    protected static function migration054AddSpmbGroupWaObservasiFeatures(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'spmb_pendaftar')) {
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'is_gabung_group', 'TINYINT(1) NOT NULL DEFAULT 0', 'tgl_observasi');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'tgl_gabung_group', 'DATETIME NULL', 'is_gabung_group');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_group_sent_at', 'DATETIME NULL', 'tgl_gabung_group');
            self::addColumnIfNotExists($pdo, 'spmb_pendaftar', 'wa_group_sent_count', 'INT NOT NULL DEFAULT 0', 'wa_group_sent_at');

            try {
                $idxCols = $pdo->query("SHOW INDEX FROM `spmb_pendaftar` WHERE Key_name = 'idx_spmb_gabung_group'")->fetchAll();
                if (empty($idxCols)) {
                    $pdo->exec("ALTER TABLE `spmb_pendaftar` ADD INDEX `idx_spmb_gabung_group` (`is_gabung_group`)");
                }
            } catch (Throwable $e) {}
        }

        // Default setting keys in settings table
        if (self::hasTable($pdo, 'settings')) {
            $defaultSettings = [
                'spmb_wa_group_paud'            => '',
                'spmb_wa_group_sd'              => '',
                'spmb_wa_group_smp'             => '',
                'spmb_wa_group_sma'             => '',
                'spmb_wa_template_group_invite' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nYth. Ayah/Bunda dari ananda *{nama_siswa}* ({jenjang}),\nNo. Pendaftaran: *{nomor_pendaftaran}*\n\nTerima kasih telah melengkapi kuesioner observasi awal SPMB SIT Bina Insan Palu Tahun Ajaran *{tahun_ajaran}*.\n\nBagi Ayah/Bunda yang belum bergabung, kami mengundang untuk segera masuk ke *Group WhatsApp Resmi Calon Wali Murid {jenjang}* melalui tautan berikut:\n\n🔗 *Tautan Group WhatsApp:*\n{link_group}\n\nGrup ini berfungsi sebagai sarana koordinasi panitia SPMB, pembagian jadwal wawancara/observasi lanjutan, dan informasi pengumuman penting.\n\nJika ada pertanyaan, silakan hubungi kontak panitia SPMB SIT Bina Insan Palu.\nWassalamu'alaikum Warahmatullahi Wabarakatuh.\n_Panitia SPMB SIT Bina Insan Palu_"
            ];

            $stmtCheck = $pdo->prepare("SELECT id FROM `settings` WHERE `setting_key` = ?");
            $stmtInsert = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `setting_group`) VALUES (?, ?, 'string', 'spmb')");

            foreach ($defaultSettings as $key => $val) {
                $stmtCheck->execute([$key]);
                if (!$stmtCheck->fetch()) {
                    $stmtInsert->execute([$key, $val]);
                }
            }
        }
    }

    protected static function migration055AddSarprasPengajuanPembelianAndPerbaikanVerifikasi(PDO $pdo): void
    {
        // 1. Pastikan tabel sarpras_pengajuan ada dan memiliki kolom lengkap
        if (!self::hasTable($pdo, 'sarpras_pengajuan')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `sarpras_pengajuan` (
                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    `kode_pengajuan` varchar(50) DEFAULT NULL,
                    `nama_barang` varchar(255) NOT NULL,
                    `unit` varchar(20) NOT NULL DEFAULT 'Umum',
                    `kategori_id` int(11) DEFAULT NULL,
                    `ruangan_id` int(11) DEFAULT NULL,
                    `user_id` bigint(20) unsigned DEFAULT NULL,
                    `spesifikasi` text DEFAULT NULL,
                    `jumlah` int(11) NOT NULL DEFAULT 1,
                    `satuan` varchar(50) NOT NULL DEFAULT 'Unit',
                    `estimasi_harga` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `total_estimasi` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `realisasi_harga` decimal(15,2) NOT NULL DEFAULT 0.00,
                    `keperluan` text NOT NULL,
                    `file_pendukung` varchar(255) DEFAULT NULL,
                    `pengaju` varchar(100) NOT NULL,
                    `tanggal_pengajuan` date NOT NULL,
                    `status` enum('Draft','Diajukan','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Diajukan',
                    `status_verifikasi` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
                    `verified_by` bigint(20) unsigned DEFAULT NULL,
                    `verified_by_name` varchar(150) DEFAULT NULL,
                    `verified_at` datetime DEFAULT NULL,
                    `catatan_verifikasi` text DEFAULT NULL,
                    `tanggal_selesai` date DEFAULT NULL,
                    `keterangan_admin` text DEFAULT NULL,
                    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                    PRIMARY KEY (`id`),
                    KEY `idx_pengajuan_kode` (`kode_pengajuan`),
                    KEY `idx_pengajuan_status` (`status`),
                    KEY `idx_pengajuan_verif` (`status_verifikasi`),
                    KEY `idx_pengajuan_unit` (`unit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } else {
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'kode_pengajuan', 'VARCHAR(50) NULL', 'id');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'unit', "VARCHAR(20) NOT NULL DEFAULT 'Umum'", 'nama_barang');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'kategori_id', 'INT(11) NULL', 'unit');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'ruangan_id', 'INT(11) NULL', 'kategori_id');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'user_id', 'BIGINT(20) UNSIGNED NULL', 'ruangan_id');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'satuan', "VARCHAR(50) NOT NULL DEFAULT 'Unit'", 'jumlah');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'total_estimasi', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'estimasi_harga');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'realisasi_harga', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00', 'total_estimasi');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'file_pendukung', 'VARCHAR(255) NULL', 'keperluan');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'status_verifikasi', "ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu'", 'status');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'verified_by', 'BIGINT(20) UNSIGNED NULL', 'status_verifikasi');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'verified_by_name', 'VARCHAR(150) NULL', 'verified_by');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'verified_at', 'DATETIME NULL', 'verified_by_name');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'catatan_verifikasi', 'TEXT NULL', 'verified_at');
            self::addColumnIfNotExists($pdo, 'sarpras_pengajuan', 'tanggal_selesai', 'DATE NULL', 'catatan_verifikasi');

            try {
                $idxCols = $pdo->query("SHOW INDEX FROM `sarpras_pengajuan` WHERE Key_name = 'idx_pengajuan_kode'")->fetchAll();
                if (empty($idxCols)) {
                    $pdo->exec("ALTER TABLE `sarpras_pengajuan` ADD INDEX `idx_pengajuan_kode` (`kode_pengajuan`)");
                }
            } catch (Throwable $e) {}
            try {
                $idxCols = $pdo->query("SHOW INDEX FROM `sarpras_pengajuan` WHERE Key_name = 'idx_pengajuan_status'")->fetchAll();
                if (empty($idxCols)) {
                    $pdo->exec("ALTER TABLE `sarpras_pengajuan` ADD INDEX `idx_pengajuan_status` (`status`)");
                }
            } catch (Throwable $e) {}
        }

        // 2. Update sarpras_pemeliharaan
        if (self::hasTable($pdo, 'sarpras_pemeliharaan')) {
            try {
                $pdo->exec("ALTER TABLE `sarpras_pemeliharaan` MODIFY `status` ENUM('Menunggu','Disetujui','Ditolak','Diproses','Selesai','Afkir') NOT NULL DEFAULT 'Menunggu'");
            } catch (Throwable $e) {}

            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'status_verifikasi', "ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu'", 'deskripsi_kerusakan');
            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'verified_by', 'BIGINT(20) UNSIGNED NULL', 'status_verifikasi');
            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'verified_by_name', 'VARCHAR(150) NULL', 'verified_by');
            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'verified_at', 'DATETIME NULL', 'verified_by_name');
            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'catatan_verifikasi', 'TEXT NULL', 'verified_at');
            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'user_id', 'BIGINT(20) UNSIGNED NULL', 'pelapor_nama');
            self::addColumnIfNotExists($pdo, 'sarpras_pemeliharaan', 'foto_selesai', 'VARCHAR(255) NULL', 'foto_kerusakan');

            try {
                $idxCols = $pdo->query("SHOW INDEX FROM `sarpras_pemeliharaan` WHERE Key_name = 'idx_mnt_verif'")->fetchAll();
                if (empty($idxCols)) {
                    $pdo->exec("ALTER TABLE `sarpras_pemeliharaan` ADD INDEX `idx_mnt_verif` (`status_verifikasi`)");
                }
            } catch (Throwable $e) {}
        }

        // 3. Daftarkan Hak Akses RBAC untuk Sarpras Pengajuan Pembelian & Pengajuan Perbaikan
        if (self::hasTable($pdo, 'permissions') && self::hasTable($pdo, 'modules')) {
            $stmtMod = $pdo->prepare("SELECT id FROM `modules` WHERE `slug` = 'kelola-sarpras'");
            $stmtMod->execute();
            $sarprasModId = $stmtMod->fetchColumn();

            if ($sarprasModId) {
                $newPermissions = [
                    [
                        'name'        => 'Lihat Pengajuan Pembelian',
                        'slug'        => 'sarpras.pengajuan.view',
                        'description' => 'Melihat daftar pengajuan pembelian barang dan aset sarpras baru'
                    ],
                    [
                        'name'        => 'Tambah Pengajuan Pembelian',
                        'slug'        => 'sarpras.pengajuan.create',
                        'description' => 'Membuat permohonan pengajuan pembelian barang dan aset sarpras baru'
                    ],
                    [
                        'name'        => 'Verifikasi Pengajuan Pembelian',
                        'slug'        => 'sarpras.pengajuan.verify',
                        'description' => 'Memverifikasi, menyetujui, atau menolak pengajuan pembelian baru sarpras'
                    ],
                    [
                        'name'        => 'Hapus Pengajuan Pembelian',
                        'slug'        => 'sarpras.pengajuan.delete',
                        'description' => 'Menghapus data permohonan pengajuan pembelian sarpras'
                    ],
                    [
                        'name'        => 'Lihat Pengajuan Perbaikan',
                        'slug'        => 'sarpras.perbaikan.view',
                        'description' => 'Melihat tiket pengaduan kerusakan dan pemeliharaan perbaikan sarpras'
                    ],
                    [
                        'name'        => 'Tambah Pengajuan Perbaikan',
                        'slug'        => 'sarpras.perbaikan.create',
                        'description' => 'Membuat laporan pengaduan kerusakan dan permohonan perbaikan sarpras'
                    ],
                    [
                        'name'        => 'Verifikasi Pengajuan Perbaikan',
                        'slug'        => 'sarpras.perbaikan.verify',
                        'description' => 'Memverifikasi, menyetujui, atau menolak permohonan perbaikan sarpras'
                    ],
                    [
                        'name'        => 'Hapus Pengajuan Perbaikan',
                        'slug'        => 'sarpras.perbaikan.delete',
                        'description' => 'Menghapus tiket pengaduan kerusakan dan pemeliharaan sarpras'
                    ],
                ];

                $stmtCheckPerm = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` = ?");
                $stmtInsertPerm = $pdo->prepare("INSERT INTO `permissions` (`name`, `slug`, `module_id`, `description`, `created_at`) VALUES (?, ?, ?, ?, NOW())");

                $permIdsAdded = [];
                foreach ($newPermissions as $np) {
                    $stmtCheckPerm->execute([$np['slug']]);
                    $existingId = $stmtCheckPerm->fetchColumn();
                    if (!$existingId) {
                        $stmtInsertPerm->execute([$np['name'], $np['slug'], $sarprasModId, $np['description']]);
                        $permIdsAdded[] = (int)$pdo->lastInsertId();
                    } else {
                        $permIdsAdded[] = (int)$existingId;
                    }
                }

                // Berikan hak akses ini ke Super Admin dan Admin role
                if (self::hasTable($pdo, 'roles') && self::hasTable($pdo, 'role_permissions')) {
                    $stmtRoles = $pdo->query("SELECT id FROM `roles` WHERE `slug` IN ('super-admin', 'admin')");
                    $roleIds = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

                    $stmtCheckRp = $pdo->prepare("SELECT 1 FROM `role_permissions` WHERE `role_id` = ? AND `permission_id` = ?");
                    $stmtInsertRp = $pdo->prepare("INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)");

                    foreach ($roleIds as $rId) {
                        foreach ($permIdsAdded as $pId) {
                            $stmtCheckRp->execute([$rId, $pId]);
                            if (!$stmtCheckRp->fetchColumn()) {
                                $stmtInsertRp->execute([$rId, $pId]);
                            }
                        }
                    }
                }
            }
        }
    }

    protected static function migration056AddRbacJenjangFilter(PDO $pdo): void
    {
        // 1. Tambah kolom allowed_jenjang pada tabel roles (PAUD, SD, SMP, SMA, atau kombinasi koma / NULL = ALL)
        if (self::hasTable($pdo, 'roles')) {
            self::addColumnIfNotExists($pdo, 'roles', 'allowed_jenjang', 'VARCHAR(100) NULL DEFAULT NULL AFTER `description`');
        }

        // 2. Tambah kolom allowed_jenjang pada tabel users
        if (self::hasTable($pdo, 'users')) {
            self::addColumnIfNotExists($pdo, 'users', 'allowed_jenjang', 'VARCHAR(100) NULL DEFAULT NULL AFTER `phone`');
        }
    }

    protected static function migration057MakeSpmbRbacGranularPermissions(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'permissions') || !self::hasTable($pdo, 'modules')) {
            return;
        }

        // Cari ID modul kelola-spmb
        $stmtMod = $pdo->prepare("SELECT id FROM `modules` WHERE `slug` = 'kelola-spmb' LIMIT 1");
        $stmtMod->execute();
        $modId = $stmtMod->fetchColumn();
        if (!$modId) {
            return;
        }

        // 1. Rename spmb.view -> spmb.siswa_baru jika masih ada
        try {
            $pdo->exec("UPDATE `permissions` SET `slug` = 'spmb.siswa_baru', `name` = 'Lihat Siswa Baru', `description` = 'Melihat daftar calon siswa baru, biodata lengkap, dan formulir pendaftaran' WHERE `slug` = 'spmb.view'");
        } catch (Throwable $e) {}

        // 2. Definisi hak akses granular SPMB
        $spmbPerms = [
            ['spmb.dashboard', 'Dashboard SPMB', 'Melihat statistik analitik, ringkasan pendaftar, dan grafik seleksi SPMB'],
            ['spmb.siswa_baru', 'Lihat Siswa Baru', 'Melihat daftar calon siswa baru, biodata lengkap, dan formulir pendaftaran'],
            ['spmb.pindahan', 'Lihat Siswa Pindahan', 'Melihat daftar calon siswa pindahan/mutasi masuk dan kelengkapan dokumen'],
            ['spmb.daftar_tunggu', 'Lihat Daftar Tunggu', 'Melihat antrean daftar tunggu calon siswa dan monitoring kuota'],
            ['spmb.surat_pernyataan', 'Surat Pernyataan Komitmen', 'Melihat rekap komitmen orang tua, kelola format surat, dan verifikasi TTD digital'],
            ['spmb.psikolog', 'Screening Psikolog SPMB', 'Upload berkas asesmen, tinjau hasil psikotes, dan broadcast ke orang tua'],
            ['spmb.observasi', 'Observasi Awal & Grup WA', 'Kelola formulir observasi awal orang tua dan monitoring link WhatsApp group'],
            ['spmb.pengaturan', 'Pengaturan SPMB', 'Mengatur periode tahun ajaran, gelombang group SPMB, kuota, biaya, dan kop surat'],
            ['spmb.create', 'Daftarkan Calon Siswa', 'Menginput pendaftar baru manual untuk siswa baru, pindahan, atau daftar tunggu'],
            ['spmb.update', 'Edit Berkas & Data SPMB', 'Memperbarui data pendaftar, unggah berkas, dan ubah status pendaftaran'],
            ['spmb.delete', 'Hapus Data SPMB', 'Menghapus data pendaftaran calon siswa atau pembatalan pendaftar'],
            ['spmb.approve', 'Verifikasi & Kelulusan SPMB', 'Wewenang khusus verifikasi kelengkapan berkas dan pengesahan status kelulusan/diterima'],
            ['spmb.export', 'Export Data SPMB', 'Mengekspor data pendaftar ke format Excel dan cetak rekapitulasi data'],
        ];

        $stmtCheck = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` = ? LIMIT 1");
        $stmtInsert = $pdo->prepare("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`) VALUES (?, ?, ?, ?)");
        $stmtUpdate = $pdo->prepare("UPDATE `permissions` SET `module_id` = ?, `name` = ?, `description` = ? WHERE `id` = ?");
        $stmtCheckMp = $pdo->prepare("SELECT 1 FROM `module_permissions` WHERE `module_id` = ? AND `permission_id` = ?");
        $stmtInsertMp = $pdo->prepare("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)");

        $allPermIds = [];
        foreach ($spmbPerms as $sp) {
            $slug = $sp[0];
            $name = $sp[1];
            $desc = $sp[2];

            $stmtCheck->execute([$slug]);
            $permId = $stmtCheck->fetchColumn();

            if ($permId) {
                $stmtUpdate->execute([$modId, $name, $desc, $permId]);
            } else {
                $stmtInsert->execute([$modId, $name, $slug, $desc]);
                $permId = $pdo->lastInsertId();
            }

            if ($permId) {
                $allPermIds[] = (int)$permId;
                $stmtCheckMp->execute([$modId, $permId]);
                if (!$stmtCheckMp->fetchColumn()) {
                    $stmtInsertMp->execute([$modId, $permId]);
                }
            }
        }

        // Berikan seluruh hak akses SPMB ke Super Admin dan Admin
        $stmtRoles = $pdo->query("SELECT id FROM `roles` WHERE `slug` IN ('super_admin', 'admin', 'super-admin')");
        $roleIds = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

        $stmtCheckRp = $pdo->prepare("SELECT 1 FROM `role_permissions` WHERE `role_id` = ? AND `permission_id` = ?");
        $stmtInsertRp = $pdo->prepare("INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)");

        foreach ($roleIds as $rId) {
            foreach ($allPermIds as $pId) {
                $stmtCheckRp->execute([$rId, $pId]);
                if (!$stmtCheckRp->fetchColumn()) {
                    $stmtInsertRp->execute([$rId, $pId]);
                }
            }
        }

        // Clear session cache RBAC jika class RBAC ada
        if (class_exists('RBAC')) {
            RBAC::clearCache();
        }
    }

    protected static function migration058MakeAllModulesRbacGranular(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'permissions') || !self::hasTable($pdo, 'modules')) {
            return;
        }

        // Ambil mapping module slug => id
        $stmtMods = $pdo->query("SELECT id, slug FROM `modules`");
        $modMap = [];
        foreach ($stmtMods->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $modMap[$m['slug']] = (int)$m['id'];
        }

        // Definisi hak akses granular per modul multi-fitur
        $granularDefs = [
            'kelola-siswa' => [
                ['siswa.dashboard', 'Dashboard Statistik Siswa', 'Akses halaman statistik & widget dashboard kesiswaan'],
                ['siswa.data.view', 'Lihat Data Siswa', 'Melihat daftar, profil lengkap, dan detail data siswa'],
                ['siswa.data.create', 'Tambah Data Siswa', 'Menambah siswa baru dan sinkronisasi data dapodik/jurnal'],
                ['siswa.data.update', 'Ubah Data Siswa', 'Mengedit data profil, status, dan identitas siswa'],
                ['siswa.data.delete', 'Hapus Data Siswa', 'Menghapus data siswa dari database'],
                ['siswa.data.export', 'Ekspor & Cetak Siswa', 'Mengekspor data siswa dan mencetak profil/kartu'],
                ['siswa.foto.view', 'Lihat Galeri Foto', 'Melihat galeri foto dan kartu pelajar siswa'],
                ['siswa.foto.create', 'Upload Foto Siswa', 'Mengunggah pas foto siswa satuan atau massal (ZIP)'],
                ['siswa.foto.update', 'Atur Template Kartu', 'Mengunggah desain template kartu pelajar siswa'],
                ['siswa.foto.export', 'Cetak Kartu Pelajar', 'Mencetak kartu pelajar siswa satuan maupun massal'],
                ['siswa.buku_induk.view', 'Lihat Buku Induk', 'Melihat direktori dan rincian buku induk siswa'],
                ['siswa.buku_induk.export', 'Ekspor & Cetak Buku Induk', 'Mengekspor dan mencetak buku induk resmi siswa'],
                ['siswa.prestasi.view', 'Lihat Prestasi Siswa', 'Melihat daftar dan linimasa prestasi siswa'],
                ['siswa.prestasi.create', 'Tambah Prestasi Siswa', 'Mencatat pencapaian dan prestasi baru siswa'],
                ['siswa.prestasi.update', 'Ubah Prestasi Siswa', 'Mengubah rincian prestasi dan penghargaan siswa'],
                ['siswa.prestasi.delete', 'Hapus Prestasi Siswa', 'Menghapus catatan prestasi siswa'],
                ['siswa.keluar.view', 'Lihat Siswa Keluar & Mutasi', 'Melihat daftar siswa pindah, lulus, atau mutasi keluar'],
                ['siswa.keluar.create', 'Tambah Siswa Keluar', 'Mencatat mutasi keluar / kelulusan siswa'],
                ['siswa.keluar.update', 'Ubah & Reaktivasi Mutasi', 'Mengedit status keluar atau mereaktivasi siswa'],
                ['siswa.keluar.delete', 'Hapus Catatan Mutasi', 'Menghapus catatan mutasi keluar siswa'],
                ['siswa.keluar.export', 'Cetak Surat Pindah', 'Mencetak surat keterangan pindah/mutasi siswa'],
            ],
            'kelola-spmb' => [
                ['spmb.dashboard', 'Dashboard SPMB', 'Melihat statistik analitik, ringkasan pendaftar, dan grafik seleksi SPMB'],
                ['spmb.siswa_baru.view', 'Lihat Siswa Baru', 'Melihat daftar, detail, dan cetak formulir calon siswa baru'],
                ['spmb.siswa_baru.create', 'Tambah Siswa Baru', 'Mendaftarkan calon siswa baru secara manual'],
                ['spmb.siswa_baru.update', 'Ubah Siswa Baru', 'Mengedit biodata, unggah berkas, dan status biodata siswa baru'],
                ['spmb.siswa_baru.delete', 'Hapus Siswa Baru', 'Menghapus pendaftaran calon siswa baru'],
                ['spmb.siswa_baru.approve', 'Verifikasi & Kelulusan Siswa Baru', 'Verifikasi berkas, kelulusan, dan kirim pengumuman siswa baru'],
                ['spmb.siswa_baru.export', 'Ekspor Siswa Baru', 'Mengekspor data pendaftar siswa baru ke Excel'],
                ['spmb.pindahan.view', 'Lihat Siswa Pindahan', 'Melihat daftar dan detail pendaftar jalur pindahan/mutasi'],
                ['spmb.pindahan.create', 'Tambah Siswa Pindahan', 'Mendaftarkan calon siswa pindahan secara manual'],
                ['spmb.pindahan.update', 'Ubah Siswa Pindahan', 'Mengedit data dan kelengkapan berkas siswa pindahan'],
                ['spmb.pindahan.delete', 'Hapus Siswa Pindahan', 'Menghapus pendaftaran jalur pindahan'],
                ['spmb.pindahan.approve', 'Verifikasi & Kelulusan Pindahan', 'Verifikasi dan penetapan status diterima jalur pindahan'],
                ['spmb.pindahan.export', 'Ekspor Siswa Pindahan', 'Mengekspor data pendaftar pindahan ke Excel'],
                ['spmb.daftar_tunggu.view', 'Lihat Daftar Tunggu', 'Melihat daftar tunggu (waiting list) dan detail pendaftar'],
                ['spmb.daftar_tunggu.create', 'Tambah Daftar Tunggu', 'Memasukkan pendaftar baru ke antrean daftar tunggu'],
                ['spmb.daftar_tunggu.update', 'Ubah & Promosikan Daftar Tunggu', 'Mengedit data, kirim WA, dan mempromosikan daftar tunggu'],
                ['spmb.daftar_tunggu.delete', 'Hapus Daftar Tunggu', 'Menghapus antrean daftar tunggu'],
                ['spmb.daftar_tunggu.approve', 'Verifikasi Daftar Tunggu', 'Mengubah status persetujuan pada daftar tunggu'],
                ['spmb.daftar_tunggu.export', 'Ekspor Daftar Tunggu', 'Mengekspor daftar tunggu ke Excel'],
                ['spmb.surat_pernyataan.view', 'Lihat Surat Pernyataan', 'Melihat status surat pernyataan komitmen orang tua dan cetak'],
                ['spmb.surat_pernyataan.update', 'Kelola & Reset Surat Pernyataan', 'Mengubah isi surat, kop surat, kirim WA, dan reset TTD'],
                ['spmb.psikolog.view', 'Lihat Hasil Psikolog', 'Melihat dan mengunduh hasil screening psikolog siswa'],
                ['spmb.psikolog.create', 'Upload Hasil Psikolog', 'Mengunggah file PDF hasil screening psikolog'],
                ['spmb.psikolog.update', 'Kirim WA Hasil Psikolog', 'Mengirim notifikasi/broadcast hasil psikolog via WhatsApp'],
                ['spmb.psikolog.delete', 'Hapus Hasil Psikolog', 'Menghapus berkas hasil screening psikolog'],
                ['spmb.psikolog.export', 'Ekspor Hasil Psikolog', 'Mengekspor rekap hasil screening psikolog'],
                ['spmb.observasi.view', 'Lihat Observasi Awal', 'Melihat jawaban observasi awal orang tua dan status grup WA'],
                ['spmb.observasi.create', 'Tambah Grup & Pertanyaan Observasi', 'Membuat kategori grup dan pertanyaan instrumen observasi'],
                ['spmb.observasi.update', 'Ubah & Broadcast Observasi/Grup WA', 'Mengelola status gabung grup dan broadcast undangan WA'],
                ['spmb.observasi.delete', 'Hapus Pertanyaan/Grup Observasi', 'Menghapus instrumen pertanyaan atau grup observasi'],
                ['spmb.observasi.export', 'Ekspor Observasi Awal', 'Mengekspor rekap hasil observasi awal orang tua'],
                ['spmb.kartu_qr.view', 'Lihat Kartu & Absen QR', 'Melihat daftar peserta, kartu QR, dan laporan tidak absen observasi'],
                ['spmb.kartu_qr.scan', 'Scan QR Absensi Observasi', 'Membuka layar penuh scanner QR, mencatat kehadiran via kamera/barcode, dan reset absen'],
                ['spmb.kartu_qr.manage', 'Kelola Ruangan, Sesi & Peserta QR', 'Sinkron peserta, atur ruangan & jam sesi, dan bagi ruangan otomatis/manual'],
                ['spmb.kartu_qr.broadcast', 'Broadcast WA Kartu & Jadwal Sesi', 'Mengirim link kartu QR dan jadwal sesi observasi via WhatsApp'],
                ['spmb.kartu_qr.cetak', 'Cetak Kartu, Jadwal & Laporan QR', 'Mencetak/download PDF kartu peserta, jadwal sesi, serta cetak/ekspor laporan tidak absen QR'],
                ['spmb.observasi_siswa.view', 'Lihat Observasi Siswa', 'Melihat daftar dan hasil observasi langsung calon siswa per unit'],
                ['spmb.observasi_siswa.soal', 'Kelola Pertanyaan Observasi Siswa', 'Membuat, mengubah, dan menghapus pertanyaan, jawaban, serta bobot nilai observasi siswa per unit'],
                ['spmb.observasi_siswa.nilai', 'Isi Penilaian Observasi Siswa', 'Mengisi jawaban, nilai, dan keterangan observasi langsung untuk calon siswa'],
                ['spmb.observasi_siswa.cetak', 'Cetak Hasil Observasi Siswa', 'Mencetak lembar hasil observasi per siswa maupun rekap per unit'],
                ['spmb.pengaturan.view', 'Lihat Pengaturan SPMB', 'Melihat daftar periode group SPMB, kuota, dan biaya'],
                ['spmb.pengaturan.create', 'Tambah Group SPMB', 'Membuat periode tahun ajaran/gelombang group SPMB baru'],
                ['spmb.pengaturan.update', 'Ubah Pengaturan SPMB', 'Mengedit kuota, link grup WA, kop surat, dan opsi SPMB'],
                ['spmb.pengaturan.delete', 'Hapus Group SPMB', 'Menghapus data group SPMB'],
            ],
            'kelola-pegawai' => [
                ['pegawai.dashboard', 'Dashboard Statistik Pegawai', 'Akses halaman statistik & widget dashboard kepegawaian'],
                ['pegawai.data.view', 'Lihat Data Pegawai', 'Melihat daftar pegawai, guru, profil, dan unduh template'],
                ['pegawai.data.create', 'Tambah & Import Pegawai', 'Menambah pegawai baru dan import data massal Excel'],
                ['pegawai.data.update', 'Ubah Data Pegawai', 'Mengedit data profil, jabatan, dan status pegawai'],
                ['pegawai.data.delete', 'Hapus Data Pegawai', 'Menghapus data pegawai dari sistem'],
                ['pegawai.data.export', 'Ekspor & Cetak CV Pegawai', 'Mengekspor data pegawai dan mencetak CV resmi'],
                ['pegawai.penugasan.view', 'Lihat Penugasan & SK', 'Melihat grup SK penugasan dan pembagian tugas mengajar'],
                ['pegawai.penugasan.create', 'Tambah Grup & Anggota SK', 'Membuat grup SK baru, salin grup, dan tambah tugas'],
                ['pegawai.penugasan.update', 'Ubah Grup & SK Penugasan', 'Mengedit detail penugasan, metadata SK, dan aktifkan grup'],
                ['pegawai.penugasan.delete', 'Hapus Grup & Anggota SK', 'Menghapus grup SK atau anggota tugas mengajar'],
                ['pegawai.prestasi.view', 'Lihat Prestasi Pegawai', 'Melihat daftar penghargaan dan prestasi pegawai'],
                ['pegawai.prestasi.create', 'Tambah Prestasi Pegawai', 'Mencatat prestasi/penghargaan baru pegawai'],
                ['pegawai.prestasi.update', 'Ubah Prestasi Pegawai', 'Mengedit catatan prestasi pegawai'],
                ['pegawai.prestasi.delete', 'Hapus Prestasi Pegawai', 'Menghapus catatan prestasi pegawai'],
                ['pegawai.pelatihan.view', 'Lihat Pelatihan & Diklat', 'Melihat riwayat diklat, workshop, dan seminar pegawai'],
                ['pegawai.pelatihan.create', 'Tambah Riwayat Pelatihan', 'Menambah catatan pelatihan baru pegawai'],
                ['pegawai.pelatihan.update', 'Ubah Riwayat Pelatihan', 'Mengedit data pelatihan/workshop pegawai'],
                ['pegawai.pelatihan.delete', 'Hapus Riwayat Pelatihan', 'Menghapus catatan pelatihan pegawai'],
                ['pegawai.karir.view', 'Lihat Riwayat Karir', 'Melihat riwayat karir dan mutasi jabatan pegawai'],
                ['pegawai.karir.create', 'Tambah Riwayat Karir', 'Mencatat riwayat karir/kenaikan jabatan pegawai'],
                ['pegawai.karir.update', 'Ubah Riwayat Karir', 'Mengedit data riwayat karir pegawai'],
                ['pegawai.karir.delete', 'Hapus Riwayat Karir', 'Menghapus catatan riwayat karir'],
                ['pegawai.keluar.view', 'Lihat Pegawai Keluar', 'Melihat daftar pegawai non-aktif/keluar/pensiun'],
            ],
            'kelola-sarpras' => [
                ['sarpras.dashboard', 'Dashboard Sarpras', 'Akses dashboard ringkasan aset, nilai inventaris, dan statistik sarpras'],
                ['sarpras.aset.view', 'Lihat Data Aset (Tanah/Bangunan/Ruang)', 'Melihat daftar tanah, gedung bangunan, dan ruangan'],
                ['sarpras.aset.create', 'Tambah Data Aset', 'Menambah aset tanah, bangunan gedung, atau ruangan baru'],
                ['sarpras.aset.update', 'Ubah Data Aset', 'Mengedit rincian luas, kondisi, dan lokasi aset'],
                ['sarpras.aset.delete', 'Hapus Data Aset', 'Menghapus data tanah, bangunan, atau ruangan'],
                ['sarpras.barang.view', 'Lihat Inventaris Barang', 'Melihat daftar barang inventaris dan distribusinya'],
                ['sarpras.barang.create', 'Tambah Inventaris Barang', 'Menambah barang inventaris baru ke dalam sistem'],
                ['sarpras.barang.update', 'Ubah Inventaris Barang', 'Mengedit data spesifikasi, kondisi, dan distribusi barang'],
                ['sarpras.barang.delete', 'Hapus Inventaris Barang', 'Menghapus data barang inventaris'],
                ['sarpras.barang.export', 'Ekspor Inventaris Barang', 'Mengekspor daftar inventaris barang'],
                ['sarpras.label.view', 'Cetak Label Barcode & QR', 'Mencetak label kode inventaris barcode/QR barang'],
                ['sarpras.penyusutan.view', 'Lihat Penyusutan Aset', 'Melihat perhitungan nilai susut aset dan inventaris'],
                ['sarpras.laporan.view', 'Lihat Laporan Aset', 'Melihat rekapitulasi laporan kondisi dan nilai aset'],
                ['sarpras.laporan.export', 'Ekspor & Cetak Laporan Aset', 'Mengekspor dan mencetak laporan resmi sarpras'],
                ['sarpras.peminjaman.view', 'Lihat Sirkulasi Peminjaman', 'Melihat daftar peminjaman dan pengembalian sarana'],
                ['sarpras.peminjaman.create', 'Tambah Peminjaman', 'Mencatat transaksi peminjaman barang/ruangan baru'],
                ['sarpras.peminjaman.update', 'Ubah & Proses Kembali', 'Memperbarui status pengembalian atau kondisi pinjaman'],
                ['sarpras.peminjaman.approve', 'Persetujuan Peminjaman', 'Menyetujui atau menolak pengajuan peminjaman sarpras'],
                ['sarpras.referensi.view', 'Lihat Kategori & Referensi', 'Melihat master kategori aset dan sumber dana/referensi'],
                ['sarpras.referensi.create', 'Tambah Kategori & Referensi', 'Menambah kategori barang atau referensi sarpras baru'],
                ['sarpras.referensi.update', 'Ubah Kategori & Referensi', 'Mengedit master kategori dan referensi sarpras'],
                ['sarpras.referensi.delete', 'Hapus Kategori & Referensi', 'Menghapus master kategori atau referensi'],
            ],
            'kelola-perangkat-pembelajaran' => [
                ['perangkat.dashboard', 'Dashboard Perangkat', 'Akses dashboard ringkasan perangkat pembelajaran & jadwal'],
                ['perangkat.jadwal.view', 'Lihat Jadwal Pelajaran', 'Melihat jadwal KBM, matriks kelas, dan jadwal guru'],
                ['perangkat.jadwal.create', 'Buat & Generate Jadwal', 'Membuat jadwal baru dan menjalankan auto-generator jadwal'],
                ['perangkat.jadwal.update', 'Ubah Jadwal & Slot JP', 'Mengedit slot waktu JP, hari efektif, dan mengaktifkan jadwal'],
                ['perangkat.jadwal.delete', 'Hapus Jadwal & Slot JP', 'Menghapus jadwal pelajaran atau slot waktu khusus'],
                ['perangkat.jadwal.export', 'Ekspor & Cetak Jadwal', 'Mengekspor jadwal ke Excel dan mencetak jadwal kelas/guru'],
                ['perangkat.kaldik.view', 'Lihat Kalender Pendidikan', 'Melihat dokumen kalender pendidikan dan agenda sekolah'],
                ['perangkat.kaldik.create', 'Tambah Kaldik', 'Membuat dokumen kalender pendidikan baru'],
                ['perangkat.kaldik.update', 'Ubah Kaldik & Agenda', 'Mengedit kaldik, mengaktifkan, dan menambah agenda kaldik'],
                ['perangkat.kaldik.delete', 'Hapus Agenda Kaldik', 'Menghapus agenda pada kalender pendidikan'],
                ['perangkat.hari_efektif.view', 'Lihat Hari Efektif (HES/HEB)', 'Melihat rincian hari efektif sekolah dan hari efektif belajar'],
                ['perangkat.hari_efektif.create', 'Tambah HES / HEB', 'Membuat dokumen hari efektif sekolah atau belajar baru'],
                ['perangkat.hari_efektif.update', 'Ubah HES / HEB', 'Mengedit rincian hari efektif sekolah/belajar'],
                ['perangkat.cpatp.view', 'Lihat CP & ATP', 'Melihat capaian pembelajaran dan alur tujuan pembelajaran'],
                ['perangkat.cpatp.create', 'Tambah CP & ATP', 'Membuat grup dan dokumen CP & ATP baru'],
                ['perangkat.cpatp.update', 'Ubah CP & ATP', 'Mengedit isi dokumen CP & ATP'],
                ['perangkat.cpatp.delete', 'Hapus CP & ATP', 'Menghapus grup atau dokumen CP & ATP'],
                ['perangkat.cpatp.deadline', 'Atur & Buka Batas Waktu CP & ATP', 'Mengatur tanggal buka, batas waktu pengumpulan/pembuatan, dan membuka kembali folder CP & ATP'],
                ['perangkat.prota.view', 'Lihat Program Tahunan', 'Melihat dokumen Program Tahunan (Prota)'],
                ['perangkat.prota.create', 'Tambah Program Tahunan', 'Membuat grup dan dokumen Prota baru'],
                ['perangkat.prota.update', 'Ubah & Sinkron Prota', 'Mengedit dokumen Prota atau sinkronisasi dari Prosem'],
                ['perangkat.prota.delete', 'Hapus Program Tahunan', 'Menghapus grup atau dokumen Prota'],
                ['perangkat.prosem.view', 'Lihat Program Semester', 'Melihat dokumen Program Semester (Prosem)'],
                ['perangkat.prosem.create', 'Tambah Program Semester', 'Membuat grup dan dokumen Prosem baru'],
                ['perangkat.prosem.update', 'Ubah & Sinkron Prosem', 'Mengedit dokumen Prosem atau sinkronisasi dari CP/ATP'],
                ['perangkat.prosem.delete', 'Hapus Program Semester', 'Menghapus grup atau dokumen Prosem'],
                ['perangkat.rpp.view', 'Lihat RPP / Modul Ajar', 'Melihat daftar dan cetak RPP / Modul Ajar guru'],
                ['perangkat.rpp.create', 'Tambah RPP / Modul Ajar', 'Membuat grup dan dokumen RPP / Modul Ajar baru'],
                ['perangkat.rpp.update', 'Ubah & Ajukan Review RPP', 'Mengedit RPP, sinkronisasi, atau kirim untuk ditinjau'],
                ['perangkat.rpp.delete', 'Hapus RPP / Modul Ajar', 'Menghapus grup atau dokumen RPP / Modul Ajar'],
                ['perangkat.rpp.deadline', 'Atur & Buka Batas Waktu RPP / Modul Ajar', 'Mengatur tanggal buka, batas waktu pengumpulan/pembuatan, dan membuka kembali folder RPP / Modul Ajar'],
                ['perangkat.deadline.bypass', 'Bypass Batas Waktu Folder (RPP & CP/ATP)', 'Tetap dapat membuat, mengubah, atau mengajukan RPP & CP/ATP meskipun folder di luar batas waktu'],
                ['perangkat.approve', 'Pusat Verifikasi / Pengesahan', 'Wewenang menyetujui (Approve) dan menolak (Reject) perangkat ajar'],
            ],
            'kelola-nilai' => [
                ['nilai.dashboard', 'Dashboard Nilai', 'Akses dashboard ringkasan nilai akademik'],
                ['nilai.group.view', 'Lihat Wadah / Group Nilai', 'Melihat daftar grup/periode penilaian semester'],
                ['nilai.group.create', 'Tambah Group Nilai', 'Membuat wadah/group penilaian baru'],
                ['nilai.group.update', 'Ubah Group Nilai', 'Mengedit konfigurasi atau status aktif group nilai'],
                ['nilai.group.delete', 'Hapus Group Nilai', 'Menghapus group penilaian'],
                ['nilai.input.view', 'Lihat Lembar Nilai', 'Melihat nilai siswa per mata pelajaran dan cetak'],
                ['nilai.input.create', 'Input Nilai Siswa', 'Menginput dan menyimpan nilai formatif/sumatif siswa'],
                ['nilai.input.update', 'Ubah Nilai Siswa', 'Mengoreksi atau memperbarui nilai yang telah diisi'],
                ['nilai.rekap', 'Lihat Rekapitulasi Nilai', 'Melihat dan mencetak leger/rekapitulasi nilai siswa'],
                ['nilai.export', 'Ekspor Rekap Nilai', 'Mengekspor rekap nilai akademik ke Excel'],
            ],
            'kelola-absen-siswa' => [
                ['absen_siswa.dashboard', 'Dashboard Absen Siswa', 'Akses dashboard kehadiran harian siswa'],
                ['absen_siswa.group.view', 'Lihat Grup / Wadah Absen', 'Melihat daftar wadah presensi siswa'],
                ['absen_siswa.group.create', 'Tambah Grup Absen', 'Membuat grup/wadah presensi baru'],
                ['absen_siswa.group.update', 'Ubah Grup Absen', 'Mengubah pengaturan atau status aktif grup absen'],
                ['absen_siswa.group.delete', 'Hapus Grup Absen', 'Menghapus grup/wadah presensi'],
                ['absen_siswa.mapel.view', 'Lihat Absen Mapel', 'Melihat data dan cetak presensi per mata pelajaran'],
                ['absen_siswa.mapel.create', 'Input Absen Mapel', 'Mengisi kehadiran siswa saat jam mata pelajaran'],
                ['absen_siswa.kelas.view', 'Lihat Absen Kelas', 'Melihat data dan cetak presensi harian kelas (wali kelas)'],
                ['absen_siswa.kelas.create', 'Input Absen Kelas', 'Mengisi kehadiran harian siswa di kelas'],
                ['absen_siswa.rekap', 'Lihat Rekap Absen Siswa', 'Melihat dan mencetak rekapitulasi absensi siswa'],
                ['absen_siswa.export', 'Ekspor Absen Siswa', 'Mengekspor laporan kehadiran siswa ke Excel'],
            ],
            'kelola-quran-siswa' => [
                ['quran_siswa.dashboard', 'Dashboard Qur\'an Siswa', 'Akses dashboard ringkasan capaian Qur\'an siswa'],
                ['quran_siswa.paud_target.view', 'Lihat Target Materi PAUD', 'Melihat daftar target hafalan/tahsin Qur\'an PAUD'],
                ['quran_siswa.paud_target.create', 'Tambah Target PAUD', 'Membuat target materi Tahsin/Tahfidz PAUD baru'],
                ['quran_siswa.paud_target.update', 'Ubah Target PAUD', 'Mengedit materi atau status aktif target PAUD'],
                ['quran_siswa.paud_target.delete', 'Hapus Target PAUD', 'Menghapus target materi Qur\'an PAUD'],
                ['quran_siswa.paud_penilaian.view', 'Lihat Penilaian PAUD', 'Melihat daftar kelompok penilaian Qur\'an PAUD'],
                ['quran_siswa.paud_penilaian.create', 'Input Penilaian PAUD', 'Mengisi nilai capaian tahsin/tahfidz siswa PAUD'],
                ['quran_siswa.paud_rekap.view', 'Lihat & Ekspor Rekap PAUD', 'Melihat, mencetak, dan mengekspor rekap Qur\'an PAUD'],
                ['quran_siswa.sd_smp.view', 'Lihat Setoran SD/SMP/SMA', 'Melihat capaian setoran dan cetak rekap Qur\'an SD/SMP/SMA'],
                ['quran_siswa.sd_smp.create', 'Input Setoran SD/SMP/SMA', 'Mencatat setoran ziyadah/muroja\'ah siswa'],
                ['quran_siswa.sd_smp.delete', 'Hapus Setoran SD/SMP/SMA', 'Menghapus catatan setoran tahfidz siswa'],
            ],
            'kelola-cuti' => [
                ['cuti.dashboard', 'Dashboard Cuti', 'Akses dashboard statistik pengajuan cuti pegawai'],
                ['cuti.pengajuan.view', 'Lihat Daftar & Surat Cuti', 'Melihat daftar permohonan cuti dan mencetak surat cuti'],
                ['cuti.pengajuan.create', 'Ajukan Permohonan Cuti', 'Membuat pengajuan permohonan cuti baru'],
                ['cuti.approve', 'Persetujuan / Approval Cuti', 'Wewenang menyetujui atau menolak permohonan cuti pegawai'],
                ['cuti.master.update', 'Kelola Jenis & Saldo Cuti', 'Mengatur master jenis cuti, tambah bulanan, dan penyesuaian saldo'],
                ['cuti.export', 'Ekspor Data Cuti', 'Mengekspor rekap pengajuan cuti ke CSV/Excel'],
            ],
            'pengaturan-sistem' => [
                ['settings.dashboard', 'Dashboard Pengaturan', 'Akses halaman utama pengaturan sistem'],
                ['settings.identitas.view', 'Lihat Identitas & Akademik', 'Melihat pengaturan identitas sekolah, logo, dan tahun akademik'],
                ['settings.identitas.update', 'Ubah Identitas & Akademik', 'Mengubah profil sekolah, kop, dan tahun akademik aktif'],
                ['settings.master.view', 'Lihat Master Pegawai & Mapel', 'Melihat data master kepegawaian dan mata pelajaran'],
                ['settings.master.update', 'Ubah Master Data', 'Mengedit master jabatan, status pegawai, dan mata pelajaran'],
                ['settings.wa.view', 'Lihat Pengaturan WA Gateway', 'Melihat status koneksi dan konfigurasi WhatsApp Gateway'],
                ['settings.wa.update', 'Ubah WA Gateway', 'Mengubah konfigurasi server/token WhatsApp Gateway'],
                ['settings.logs.view', 'Lihat Log Aktivitas', 'Melihat rekam jejak aktivitas dan audit sistem'],
                ['settings.reset', 'Reset Data Sistem', 'Wewenang tingkat tinggi untuk mereset data operasional sistem'],
            ],
        ];

        $stmtCheck = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` = ? LIMIT 1");
        $stmtInsert = $pdo->prepare("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`) VALUES (?, ?, ?, ?)");
        $stmtUpdate = $pdo->prepare("UPDATE `permissions` SET `module_id` = ?, `name` = ?, `description` = ? WHERE `id` = ?");
        $stmtCheckMp = $pdo->prepare("SELECT 1 FROM `module_permissions` WHERE `module_id` = ? AND `permission_id` = ?");
        $stmtInsertMp = $pdo->prepare("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)");

        $newSlugToId = [];
        foreach ($granularDefs as $modSlug => $perms) {
            if (!isset($modMap[$modSlug])) continue;
            $modId = $modMap[$modSlug];
            foreach ($perms as $p) {
                [$slug, $name, $desc] = $p;
                $stmtCheck->execute([$slug]);
                $permId = $stmtCheck->fetchColumn();
                if ($permId) {
                    $stmtUpdate->execute([$modId, $name, $desc, $permId]);
                } else {
                    $stmtInsert->execute([$modId, $name, $slug, $desc]);
                    $permId = $pdo->lastInsertId();
                }
                $permId = (int)$permId;
                $newSlugToId[$slug] = $permId;

                $stmtCheckMp->execute([$modId, $permId]);
                if (!$stmtCheckMp->fetchColumn()) {
                    $stmtInsertMp->execute([$modId, $permId]);
                }
            }
        }

        // Migrasi role_permissions lama -> baru agar peran existing tidak kehilangan akses
        $legacyMigrationMap = [
            // Kelola Siswa
            'siswa.view'   => ['siswa.data.view', 'siswa.foto.view', 'siswa.buku_induk.view', 'siswa.prestasi.view', 'siswa.keluar.view'],
            'siswa.create' => ['siswa.data.create', 'siswa.foto.create', 'siswa.prestasi.create', 'siswa.keluar.create'],
            'siswa.update' => ['siswa.data.update', 'siswa.foto.update', 'siswa.prestasi.update', 'siswa.keluar.update'],
            'siswa.delete' => ['siswa.data.delete', 'siswa.prestasi.delete', 'siswa.keluar.delete'],
            'siswa.export' => ['siswa.data.export', 'siswa.foto.export', 'siswa.buku_induk.export', 'siswa.keluar.export'],

            // Kelola SPMB
            'spmb.view'             => ['spmb.siswa_baru.view'],
            'spmb.siswa_baru'       => ['spmb.siswa_baru.view'],
            'spmb.pindahan'         => ['spmb.pindahan.view'],
            'spmb.daftar_tunggu'    => ['spmb.daftar_tunggu.view'],
            'spmb.surat_pernyataan' => ['spmb.surat_pernyataan.view'],
            'spmb.psikolog'         => ['spmb.psikolog.view'],
            'spmb.observasi'        => ['spmb.observasi.view'],
            'spmb.pengaturan'       => ['spmb.pengaturan.view'],
            'spmb.create'           => ['spmb.siswa_baru.create', 'spmb.pindahan.create', 'spmb.daftar_tunggu.create', 'spmb.psikolog.create', 'spmb.observasi.create', 'spmb.pengaturan.create'],
            'spmb.update'           => ['spmb.siswa_baru.update', 'spmb.pindahan.update', 'spmb.daftar_tunggu.update', 'spmb.surat_pernyataan.update', 'spmb.psikolog.update', 'spmb.observasi.update', 'spmb.pengaturan.update'],
            'spmb.delete'           => ['spmb.siswa_baru.delete', 'spmb.pindahan.delete', 'spmb.daftar_tunggu.delete', 'spmb.psikolog.delete', 'spmb.observasi.delete', 'spmb.pengaturan.delete'],
            'spmb.approve'          => ['spmb.siswa_baru.approve', 'spmb.pindahan.approve', 'spmb.daftar_tunggu.approve'],
            'spmb.kelulusan'        => ['spmb.siswa_baru.approve', 'spmb.pindahan.approve', 'spmb.daftar_tunggu.approve'],
            'spmb.export'           => ['spmb.siswa_baru.export', 'spmb.pindahan.export', 'spmb.daftar_tunggu.export', 'spmb.psikolog.export', 'spmb.observasi.export'],

            // Kelola Pegawai
            'pegawai.view'      => ['pegawai.data.view', 'pegawai.prestasi.view', 'pegawai.pelatihan.view', 'pegawai.karir.view', 'pegawai.keluar.view'],
            'pegawai.create'    => ['pegawai.data.create', 'pegawai.prestasi.create', 'pegawai.pelatihan.create', 'pegawai.karir.create'],
            'pegawai.update'    => ['pegawai.data.update', 'pegawai.prestasi.update', 'pegawai.pelatihan.update', 'pegawai.karir.update'],
            'pegawai.delete'    => ['pegawai.data.delete', 'pegawai.penugasan.delete', 'pegawai.prestasi.delete', 'pegawai.pelatihan.delete', 'pegawai.karir.delete'],
            'pegawai.export'    => ['pegawai.data.export'],
            'pegawai.penugasan' => ['pegawai.penugasan.view', 'pegawai.penugasan.create', 'pegawai.penugasan.update'],

            // Kelola Sarpras
            'sarpras.view'    => ['sarpras.aset.view', 'sarpras.barang.view', 'sarpras.label.view', 'sarpras.penyusutan.view', 'sarpras.laporan.view', 'sarpras.peminjaman.view', 'sarpras.referensi.view'],
            'sarpras.create'  => ['sarpras.aset.create', 'sarpras.barang.create', 'sarpras.peminjaman.create', 'sarpras.referensi.create'],
            'sarpras.update'  => ['sarpras.aset.update', 'sarpras.barang.update', 'sarpras.peminjaman.update', 'sarpras.referensi.update'],
            'sarpras.delete'  => ['sarpras.aset.delete', 'sarpras.barang.delete', 'sarpras.referensi.delete'],
            'sarpras.export'  => ['sarpras.barang.export', 'sarpras.laporan.export'],
            'sarpras.approve' => ['sarpras.peminjaman.approve'],

            // Kelola Perangkat Pembelajaran
            'perangkat.view'   => ['perangkat.jadwal.view', 'perangkat.kaldik.view', 'perangkat.hari_efektif.view', 'perangkat.cpatp.view', 'perangkat.prota.view', 'perangkat.prosem.view', 'perangkat.rpp.view'],
            'perangkat.create' => ['perangkat.jadwal.create', 'perangkat.kaldik.create', 'perangkat.hari_efektif.create', 'perangkat.cpatp.create', 'perangkat.prota.create', 'perangkat.prosem.create', 'perangkat.rpp.create'],
            'perangkat.update' => ['perangkat.jadwal.update', 'perangkat.kaldik.update', 'perangkat.hari_efektif.update', 'perangkat.cpatp.update', 'perangkat.prota.update', 'perangkat.prosem.update', 'perangkat.rpp.update'],
            'perangkat.delete' => ['perangkat.jadwal.delete', 'perangkat.kaldik.delete', 'perangkat.cpatp.delete', 'perangkat.prota.delete', 'perangkat.prosem.delete', 'perangkat.rpp.delete'],

            // Kelola Nilai
            'nilai.view'   => ['nilai.group.view', 'nilai.input.view'],
            'nilai.create' => ['nilai.group.create', 'nilai.input.create'],
            'nilai.update' => ['nilai.group.update', 'nilai.input.update'],
            'nilai.delete' => ['nilai.group.delete'],

            // Kelola Absen Siswa
            'absen_siswa.view'   => ['absen_siswa.group.view', 'absen_siswa.mapel.view', 'absen_siswa.kelas.view'],
            'absen_siswa.create' => ['absen_siswa.group.create', 'absen_siswa.mapel.create', 'absen_siswa.kelas.create'],
            'absen_siswa.update' => ['absen_siswa.group.update'],
            'absen_siswa.delete' => ['absen_siswa.group.delete'],

            // Kelola Qur'an Siswa
            'quran_siswa.view'   => ['quran_siswa.paud_target.view', 'quran_siswa.paud_penilaian.view', 'quran_siswa.paud_rekap.view', 'quran_siswa.sd_smp.view'],
            'quran_siswa.create' => ['quran_siswa.paud_target.create', 'quran_siswa.paud_penilaian.create', 'quran_siswa.sd_smp.create'],
            'quran_siswa.update' => ['quran_siswa.paud_target.update'],
            'quran_siswa.delete' => ['quran_siswa.paud_target.delete', 'quran_siswa.sd_smp.delete'],

            // Kelola Cuti
            'cuti.view'   => ['cuti.pengajuan.view'],
            'cuti.create' => ['cuti.pengajuan.create'],
            'cuti.update' => ['cuti.master.update'],
            'cuti.delete' => [],

            // Pengaturan Sistem
            'settings.view'   => ['settings.identitas.view', 'settings.master.view', 'settings.wa.view', 'settings.logs.view'],
            'settings.update' => ['settings.identitas.update', 'settings.master.update', 'settings.wa.update'],
        ];

        $stmtCheckRp = $pdo->prepare("SELECT 1 FROM `role_permissions` WHERE `role_id` = ? AND `permission_id` = ?");
        $stmtInsertRp = $pdo->prepare("INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)");
        $stmtGetRoleIdsByPerm = $pdo->prepare("SELECT rp.role_id FROM `role_permissions` rp JOIN `permissions` p ON rp.permission_id = p.id WHERE p.slug = ?");

        foreach ($legacyMigrationMap as $oldSlug => $targetSlugs) {
            $stmtGetRoleIdsByPerm->execute([$oldSlug]);
            $rIds = $stmtGetRoleIdsByPerm->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rIds as $rId) {
                foreach ($targetSlugs as $ts) {
                    if (isset($newSlugToId[$ts])) {
                        $stmtCheckRp->execute([$rId, $newSlugToId[$ts]]);
                        if (!$stmtCheckRp->fetchColumn()) {
                            $stmtInsertRp->execute([$rId, $newSlugToId[$ts]]);
                        }
                    }
                }
            }
        }

        // Hapus permission lama yang sudah digantikan versi granular
        $obsoleteSlugs = array_keys($legacyMigrationMap);
        if (!empty($obsoleteSlugs)) {
            $placeholders = implode(',', array_fill(0, count($obsoleteSlugs), '?'));
            $stmtOldIds = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` IN ($placeholders)");
            $stmtOldIds->execute($obsoleteSlugs);
            $oldIds = $stmtOldIds->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($oldIds)) {
                $idPlaceholders = implode(',', array_fill(0, count($oldIds), '?'));
                $pdo->prepare("DELETE FROM `role_permissions` WHERE `permission_id` IN ($idPlaceholders)")->execute($oldIds);
                $pdo->prepare("DELETE FROM `module_permissions` WHERE `permission_id` IN ($idPlaceholders)")->execute($oldIds);
                $pdo->prepare("DELETE FROM `permissions` WHERE `id` IN ($idPlaceholders)")->execute($oldIds);
            }
        }

        // Pastikan Super Admin & Admin mendapatkan seluruh permission baru
        $stmtRoles = $pdo->query("SELECT id FROM `roles` WHERE `slug` IN ('super_admin', 'admin', 'super-admin')");
        $adminRoleIds = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);
        foreach ($adminRoleIds as $rId) {
            foreach ($newSlugToId as $pId) {
                $stmtCheckRp->execute([$rId, $pId]);
                if (!$stmtCheckRp->fetchColumn()) {
                    $stmtInsertRp->execute([$rId, $pId]);
                }
            }
        }

        if (class_exists('RBAC')) {
            RBAC::clearCache();
        }
    }

    /**
     * Migration 059: Registrasi Modul Kelola Jurnal Staff (Support System & Divisi)
     * Membuat tabel jurnal_staff_jam, jurnal_staff_tugas, jurnal_staff, jurnal_staff_pengaturan,
     * mendaftarkan modul ke tabel modules, module_permissions, dan role_permissions.
     */
    protected static function migration059RegisterKelolaJurnalStaffModule(PDO $pdo): void
    {
        // 1. Buat Tabel jurnal_staff_jam
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_staff_jam` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `jam_mulai` TIME NOT NULL,
              `jam_selesai` TIME NOT NULL,
              `nama_sesi` VARCHAR(100) NOT NULL,
              `tipe` ENUM('tilawah', 'aktifitas', 'istirahat', 'lainnya') NOT NULL DEFAULT 'aktifitas',
              `keterangan` VARCHAR(255) DEFAULT NULL,
              `urutan` INT(11) NOT NULL DEFAULT 1,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Buat Tabel jurnal_staff_tugas
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_staff_tugas` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `jabatan_id` INT(11) NOT NULL,
              `nama_jabatan` VARCHAR(100) NOT NULL,
              `nama_tugas` VARCHAR(255) NOT NULL,
              `deskripsi` TEXT DEFAULT NULL,
              `kategori_tugas` ENUM('rutin', 'berkala', 'insidental') NOT NULL DEFAULT 'rutin',
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_jabatan` (`jabatan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Buat Tabel jurnal_staff
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_staff` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `kode_jurnal` VARCHAR(35) NOT NULL,
              `pegawai_id` INT(11) NOT NULL,
              `nama_staff` VARCHAR(150) NOT NULL,
              `jabatan` VARCHAR(100) NOT NULL,
              `unit_tugas` VARCHAR(100) DEFAULT NULL,
              `tanggal` DATE NOT NULL,
              `jam_id` INT(11) DEFAULT NULL,
              `jam_rentang` VARCHAR(50) NOT NULL,
              `tugas_id` INT(11) DEFAULT NULL,
              `aktivitas` VARCHAR(255) NOT NULL,
              `uraian_hasil` TEXT NOT NULL,
              `kendala` TEXT DEFAULT NULL,
              `foto_bukti` VARCHAR(255) DEFAULT NULL,
              `status` ENUM('selesai', 'proses', 'tertunda') NOT NULL DEFAULT 'selesai',
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `idx_kode` (`kode_jurnal`),
              KEY `idx_pegawai_tgl` (`pegawai_id`, `tanggal`),
              KEY `idx_tanggal` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 4. Buat Tabel jurnal_staff_pengaturan
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_staff_pengaturan` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `periode_awal` DATE DEFAULT NULL,
              `periode_akhir` DATE DEFAULT NULL,
              `keterangan` VARCHAR(255) DEFAULT NULL,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed Default Periode
        $hasPengaturan = $pdo->query("SELECT id FROM jurnal_staff_pengaturan LIMIT 1")->fetchColumn();
        if (!$hasPengaturan) {
            $pdo->prepare("INSERT INTO jurnal_staff_pengaturan (periode_awal, periode_akhir, keterangan) VALUES (?, ?, 'Default Periode Rekap Jurnal Staff')")
                ->execute([date('Y-m-01'), date('Y-m-t')]);
        }

        // Seed Default Jam Kerja Staff jika kosong
        $jamCount = (int)$pdo->query("SELECT COUNT(*) FROM jurnal_staff_jam")->fetchColumn();
        if ($jamCount === 0) {
            $defaultJams = [
                ['07:00:00', '08:00:00', 'Tilawah & Dzikir Pagi', 'tilawah', 'Membaca Al-Qur\'an, Dzikir Pagi Al-Ma\'tsurat, dan briefing pagi', 1],
                ['08:00:00', '09:00:00', 'Aktifitas Kerja Sesi 1', 'aktifitas', 'Pelaksanaan tugas utama / job desk divisi', 2],
                ['09:00:00', '10:00:00', 'Aktifitas Kerja Sesi 2', 'aktifitas', 'Pelaksanaan tugas utama / job desk divisi', 3],
                ['10:00:00', '11:00:00', 'Aktifitas Kerja Sesi 3', 'aktifitas', 'Pelaksanaan tugas utama / job desk divisi', 4],
                ['11:00:00', '12:00:00', 'Aktifitas Kerja Sesi 4', 'aktifitas', 'Pelaksanaan tugas operasional divisi', 5],
                ['12:00:00', '13:00:00', 'Istirahat & Sholat Dzuhur', 'istirahat', 'ISHOMA (Istirahat, Sholat, Makan Siang)', 6],
                ['13:00:00', '14:00:00', 'Aktifitas Kerja Sesi 5', 'aktifitas', 'Tugas tindak lanjut dan koordinasi tim', 7],
                ['14:00:00', '15:00:00', 'Aktifitas Kerja Sesi 6', 'aktifitas', 'Penyelesaian tugas harian operasional', 8],
                ['15:00:00', '16:00:00', 'Evaluasi & Laporan Harian', 'aktifitas', 'Pencatatan laporan hasil kerja dan evaluasi harian', 9],
            ];
            $stmtJam = $pdo->prepare("INSERT INTO jurnal_staff_jam (jam_mulai, jam_selesai, nama_sesi, tipe, keterangan, urutan, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            foreach ($defaultJams as $j) {
                $stmtJam->execute($j);
            }
        }

        // Seed Default Tugas jika kosong
        $tugasCount = (int)$pdo->query("SELECT COUNT(*) FROM jurnal_staff_tugas")->fetchColumn();
        if ($tugasCount === 0 && self::hasTable($pdo, 'master_jabatan')) {
            $jabRows = $pdo->query("SELECT id, nama FROM master_jabatan")->fetchAll(PDO::FETCH_ASSOC);
            $jabMap = [];
            foreach ($jabRows as $jb) {
                $jabMap[strtolower(trim($jb['nama']))] = (int)$jb['id'];
            }

            $defaultTasks = [
                ['Kepala Divisi Media dan IT', 'Maintenance Server, Jaringan & WiFi Sekolah', 'Memastikan infrastruktur internet dan server sekolah beroperasi optimal', 'rutin'],
                ['Kepala Divisi Media dan IT', 'Backup Database & Monitoring Server Portal BIP', 'Melakukan backup berkala dan memantau kinerja portal', 'rutin'],
                ['Kepala Divisi Media dan IT', 'Troubleshooting Hardware, Komputer & Proyektor', 'Perbaikan dan pemeliharaan perangkat IT unit sekolah', 'rutin'],
                ['Kepala Divisi Media dan IT', 'Desain Konten Media Sosial & Publikasi Digital', 'Pembuatan flyer, video dokumentasi, dan posting info sekolah', 'berkala'],
                ['Kepala Divisi Media dan IT', 'Liputan & Dokumentasi Kegiatan Sekolah', 'Pengambilan foto/video liputan kegiatan harian & event', 'insidental'],
                ['Manajer Divisi Bisnis', 'Pencatatan Transaksi & Rekapitulasi Kas Unit Usaha', 'Pencatatan arus kas dan pembukuan harian', 'rutin'],
                ['Manajer Divisi Bisnis', 'Pengecekan Stok & Pengadaan Inventaris Barang', 'Kontrol barang masuk, keluar, dan sisa stok', 'rutin'],
                ['Manajer Divisi Bisnis', 'Monitoring Layanan Kantin & Koperasi Sekolah', 'Pengawasan kebersihan dan operasional layanan', 'rutin'],
                ['Manajer Divisi Sosial', 'Pengelolaan Penyaluran Program Sosial & Ziswaf', 'Koordinasi data penerima manfaat dan donatur', 'rutin'],
                ['Manajer Divisi Sosial', 'Layanan Komunikasi & Kemitraan Eksternal', 'Hubungan masyarakat dan kemitraan lembaga', 'berkala'],
            ];

            $stmtTugas = $pdo->prepare("INSERT INTO jurnal_staff_tugas (jabatan_id, nama_jabatan, nama_tugas, deskripsi, kategori_tugas, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            foreach ($defaultTasks as $dt) {
                $jName = $dt[0];
                $jId = $jabMap[strtolower(trim($jName))] ?? 0;
                if ($jId === 0) {
                    foreach ($jabMap as $k => $id) {
                        if (stripos($k, 'it') !== false && stripos($jName, 'it') !== false) {
                            $jId = $id;
                            break;
                        }
                    }
                }
                if ($jId > 0) {
                    $stmtTugas->execute([$jId, $jName, $dt[1], $dt[2], $dt[3]]);
                }
            }
        }

        // 5. Daftarkan Modul kelola-jurnal-staff ke tabel modules
        if (self::hasTable($pdo, 'modules')) {
            $checkMod = $pdo->prepare("SELECT id FROM modules WHERE slug = ?");
            $checkMod->execute(['kelola-jurnal-staff']);
            $moduleId = $checkMod->fetchColumn();

            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" /></svg>';

            if (!$moduleId) {
                $insMod = $pdo->prepare("
                    INSERT INTO modules (name, slug, description, module_group, icon_svg, color, route, sort_order, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $insMod->execute([
                    'Kelola Jurnal Staff',
                    'kelola-jurnal-staff',
                    'Monitoring jurnal aktivitas harian staff, pengaturan jam sesi kerja, dan daftar tugas per jabatan / divisi',
                    'Kepegawaian',
                    $iconSvg,
                    '#6366F1',
                    '/kelola-jurnal-staff',
                    14
                ]);
                $moduleId = $pdo->lastInsertId();
            } else {
                $updMod = $pdo->prepare("
                    UPDATE modules 
                    SET name = ?, description = ?, module_group = ?, icon_svg = ?, color = ?, route = ?, sort_order = 14, is_active = 1
                    WHERE id = ?
                ");
                $updMod->execute([
                    'Kelola Jurnal Staff',
                    'Monitoring jurnal aktivitas harian staff, pengaturan jam sesi kerja, dan daftar tugas per jabatan / divisi',
                    'Kepegawaian',
                    $iconSvg,
                    '#6366F1',
                    '/kelola-jurnal-staff',
                    $moduleId
                ]);
            }

            // 6. Hak Akses (Permissions) untuk Jurnal Staff
            if ($moduleId && self::hasTable($pdo, 'permissions')) {
                $permissions = [
                    ['jurnal_staff.view', 'Lihat Jurnal Staff', 'Melihat dashboard, rekap data jurnal kerja, dan jadwal staff'],
                    ['jurnal_staff.manage', 'Kelola Jurnal Staff', 'Menambah, mengedit, memvalidasi jurnal, serta mengatur jam dan tugas jabatan'],
                    ['jurnal_staff.delete', 'Hapus Jurnal Staff', 'Menghapus catatan jurnal kerja staff, jam sesi, dan tugas']
                ];

                $stmtPermCheck = $pdo->prepare("SELECT id FROM permissions WHERE slug = ?");
                $stmtPermIns   = $pdo->prepare("INSERT INTO permissions (name, slug, description, module_id) VALUES (?, ?, ?, ?)");
                $stmtPermUpd   = $pdo->prepare("UPDATE permissions SET name = ?, description = ?, module_id = ? WHERE id = ?");

                $permIds = [];
                $permMap = [];
                foreach ($permissions as $p) {
                    $stmtPermCheck->execute([$p[0]]);
                    $pId = $stmtPermCheck->fetchColumn();
                    if (!$pId) {
                        $stmtPermIns->execute([$p[1], $p[0], $p[2], $moduleId]);
                        $pId = $pdo->lastInsertId();
                    } else {
                        $stmtPermUpd->execute([$p[1], $p[2], $moduleId, $pId]);
                    }
                    $permIds[] = (int)$pId;
                    $permMap[$p[0]] = (int)$pId;
                }

                // 7. PENTING: Map ke module_permissions agar muncul di query RBAC::getAccessibleModules()
                if (self::hasTable($pdo, 'module_permissions')) {
                    $stmtMpCheck = $pdo->prepare("SELECT 1 FROM module_permissions WHERE module_id = ? AND permission_id = ?");
                    $stmtMpIns   = $pdo->prepare("INSERT INTO module_permissions (module_id, permission_id) VALUES (?, ?)");
                    foreach ($permIds as $pId) {
                        $stmtMpCheck->execute([$moduleId, $pId]);
                        if (!$stmtMpCheck->fetchColumn()) {
                            $stmtMpIns->execute([$moduleId, $pId]);
                        }
                    }
                }

                // 8. Map ke role_permissions untuk Super Admin, Admin, Operator, dll
                if (self::hasTable($pdo, 'role_permissions') && self::hasTable($pdo, 'roles')) {
                    $roles = $pdo->query("SELECT id, name, slug FROM roles")->fetchAll(PDO::FETCH_ASSOC);
                    $stmtRpCheck = $pdo->prepare("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission_id = ?");
                    $stmtRpIns   = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");

                    foreach ($roles as $r) {
                        $roleSlug = strtolower($r['slug'] ?? $r['name'] ?? '');
                        $roleId   = (int)$r['id'];

                        // Berikan ke Super Admin, Admin, Operator, Divisi / Management
                        foreach ($permMap as $slug => $pId) {
                            if (strpos($roleSlug, 'operator') !== false && $slug === 'jurnal_staff.delete') {
                                continue;
                            }
                            if (strpos($roleSlug, 'admin') !== false || strpos($roleSlug, 'operator') !== false || strpos($roleSlug, 'kepala') !== false || strpos($roleSlug, 'sarana') !== false) {
                                $stmtRpCheck->execute([$roleId, $pId]);
                                if (!$stmtRpCheck->fetchColumn()) {
                                    $stmtRpIns->execute([$roleId, $pId]);
                                }
                            }
                        }
                    }
                }
            }
        }

        // 9. Bersihkan RBAC cache agar langsung ter-refresh di sesi pengguna
        if (class_exists('RBAC')) {
            RBAC::clearCache();
        }
    }

    /**
     * 060. Tambah kolom kategori ke master_jabatan (support_system vs guru)
     */
    public static function migration060AddKategoriToMasterJabatan(PDO $pdo): void
    {
        if (self::hasTable($pdo, 'master_jabatan')) {
            if (!self::hasColumn($pdo, 'master_jabatan', 'kategori')) {
                self::addColumnIfNotExists($pdo, 'master_jabatan', 'kategori', "VARCHAR(50) NOT NULL DEFAULT 'support_system'", 'nama');
            }

            try {
                $pdo->exec("
                    UPDATE `master_jabatan` 
                    SET `kategori` = 'guru' 
                    WHERE (LOWER(`nama`) LIKE '%guru%' 
                       OR LOWER(`nama`) LIKE '%wali kelas%'
                       OR LOWER(`nama`) LIKE '%wakakum%'
                       OR LOWER(`nama`) LIKE '%kepala sekolah%')
                      AND (`kategori` = 'support_system' OR `kategori` IS NULL OR `kategori` = '')
                ");
            } catch (Throwable $e) {}
        }
    }

    /**
     * 061. Tasbih Digital: Kategori & Riwayat
     */
    public static function migration061CreateTasbihDigitalTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tasbih_kategori` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `pegawai_id` INT(11) DEFAULT 0,
              `nama_tasbih` VARCHAR(100) NOT NULL,
              `lafadz_arab` VARCHAR(255) DEFAULT NULL,
              `arti` TEXT DEFAULT NULL,
              `target_default` INT(11) DEFAULT 33,
              `is_default` TINYINT(1) DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pegawai` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tasbih_riwayat` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `pegawai_id` INT(11) NOT NULL,
              `kategori_id` INT(11) DEFAULT NULL,
              `nama_tasbih` VARCHAR(100) NOT NULL,
              `jumlah` INT(11) NOT NULL DEFAULT 0,
              `target` INT(11) NOT NULL DEFAULT 33,
              `putaran` INT(11) NOT NULL DEFAULT 1,
              `catatan` VARCHAR(255) DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pegawai_tgl` (`pegawai_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        try {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM `tasbih_kategori` WHERE `pegawai_id` = 0")->fetchColumn();
            if ($count === 0) {
                $defaults = [
                    ['Subhanallah (Tasbih)', 'سُبْحَانَ اللَّهِ', 'Maha Suci Allah', 33, 1],
                    ['Alhamdulillah (Tahmid)', 'الْحَمْدُ لِلَّهِ', 'Segala puji bagi Allah', 33, 1],
                    ['Laa Ilaha Illallah (Tahlil)', 'لَا إِلٰهَ إِلَّا اللَّهُ', 'Tiada Tuhan selain Allah', 33, 1],
                    ['Allahu Akbar (Takbir)', 'اللَّهُ أَكْبَرُ', 'Allah Maha Besar', 33, 1],
                    ['Sholawat Nabi', 'اللَّهُمَّ صَلِّ عَلَى سَيِّدِنَا مُحَمَّدٍ', 'Ya Allah, limpahkanlah rahmat kepada junjungan kami Nabi Muhammad', 33, 1],
                    ['Astaghfirullah (Istighfar)', 'أَسْتَغْفِرُ اللَّهَ الْعَظِيمَ', 'Aku memohon ampun kepada Allah Yang Maha Agung', 100, 1],
                    ['Hauqalah', 'لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ', 'Tiada daya dan kekuatan kecuali dengan pertolongan Allah', 33, 1],
                    ['Tasbih Lengkap (Subhanallah wa Bihamdihi)', 'سُبْحَانَ اللَّهِ وَبِحَمْدِهِ سُبْحَانَ اللَّهِ الْعَظِيمِ', 'Maha Suci Allah dengan memuji-Nya, Maha Suci Allah Yang Maha Agung', 100, 1],
                ];

                $stmt = $pdo->prepare("INSERT INTO `tasbih_kategori` (`nama_tasbih`, `lafadz_arab`, `arti`, `target_default`, `is_default`, `pegawai_id`) VALUES (?, ?, ?, ?, ?, 0)");
                foreach ($defaults as $d) {
                    $stmt->execute([$d[0], $d[1], $d[2], $d[3], $d[4]]);
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 062. Sync Absen Pegawai Jam Harian & Tasbih Digital Schema Integrity
     */
    public static function migration062SyncAbsenPegawaiJamHarianAndTasbih(PDO $pdo): void
    {
        // 1. Pastikan tabel absen_pegawai_jam_harian selalu ada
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

        // 2. Pastikan tabel tasbih_kategori selalu ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tasbih_kategori` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `pegawai_id` INT(11) DEFAULT 0,
              `nama_tasbih` VARCHAR(100) NOT NULL,
              `lafadz_arab` VARCHAR(255) DEFAULT NULL,
              `arti` TEXT DEFAULT NULL,
              `target_default` INT(11) DEFAULT 33,
              `is_default` TINYINT(1) DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pegawai` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Pastikan tabel tasbih_riwayat selalu ada
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tasbih_riwayat` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `pegawai_id` INT(11) NOT NULL,
              `kategori_id` INT(11) DEFAULT NULL,
              `nama_tasbih` VARCHAR(100) NOT NULL,
              `jumlah` INT(11) NOT NULL DEFAULT 0,
              `target` INT(11) NOT NULL DEFAULT 33,
              `putaran` INT(11) NOT NULL DEFAULT 1,
              `catatan` VARCHAR(255) DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pegawai_tgl` (`pegawai_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 4. Pastikan kategori default terisi
        try {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM `tasbih_kategori` WHERE `pegawai_id` = 0")->fetchColumn();
            if ($count === 0) {
                $defaults = [
                    ['Subhanallah (Tasbih)', 'سُبْحَانَ اللَّهِ', 'Maha Suci Allah', 33, 1],
                    ['Alhamdulillah (Tahmid)', 'الْحَمْدُ لِلَّهِ', 'Segala puji bagi Allah', 33, 1],
                    ['Laa Ilaha Illallah (Tahlil)', 'لَا إِلٰهَ إِلَّا اللَّهُ', 'Tiada Tuhan selain Allah', 33, 1],
                    ['Allahu Akbar (Takbir)', 'اللَّهُ أَكْبَرُ', 'Allah Maha Besar', 33, 1],
                    ['Sholawat Nabi', 'اللَّهُمَّ صَلِّ عَلَى سَيِّدِنَا مُحَمَّدٍ', 'Ya Allah, limpahkanlah rahmat kepada junjungan kami Nabi Muhammad', 33, 1],
                    ['Astaghfirullah (Istighfar)', 'أَسْتَغْفِرُ اللَّهَ الْعَظِيمَ', 'Aku memohon ampun kepada Allah Yang Maha Agung', 100, 1],
                    ['Hauqalah', 'لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ', 'Tiada daya dan kekuatan kecuali dengan pertolongan Allah', 33, 1],
                    ['Tasbih Lengkap (Subhanallah wa Bihamdihi)', 'سُبْحَانَ اللَّهِ وَبِحَمْدِهِ سُبْحَانَ اللَّهِ الْعَظِيمِ', 'Maha Suci Allah dengan memuji-Nya, Maha Suci Allah Yang Maha Agung', 100, 1],
                ];

                $stmt = $pdo->prepare("INSERT INTO `tasbih_kategori` (`nama_tasbih`, `lafadz_arab`, `arti`, `target_default`, `is_default`, `pegawai_id`) VALUES (?, ?, ?, ?, ?, 0)");
                foreach ($defaults as $d) {
                    $stmt->execute([$d[0], $d[1], $d[2], $d[3], $d[4]]);
                }
            }
        } catch (Throwable $e) {}
    }

    /**
     * 063. Sync Jurnal Staff & Tasbih Digital Tables Schema Integrity
     */
    public static function migration063SyncJurnalStaffAndTasbihTables(PDO $pdo): void
    {
        // 1. Tasbih Digital Kategori
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tasbih_kategori` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `pegawai_id` INT(11) DEFAULT 0,
              `nama_tasbih` VARCHAR(100) NOT NULL,
              `lafadz_arab` VARCHAR(255) DEFAULT NULL,
              `arti` TEXT DEFAULT NULL,
              `target_default` INT(11) DEFAULT 33,
              `is_default` TINYINT(1) DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pegawai` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Tasbih Digital Riwayat
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tasbih_riwayat` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `pegawai_id` INT(11) NOT NULL,
              `kategori_id` INT(11) DEFAULT NULL,
              `nama_tasbih` VARCHAR(100) NOT NULL,
              `jumlah` INT(11) NOT NULL DEFAULT 0,
              `target` INT(11) NOT NULL DEFAULT 33,
              `putaran` INT(11) NOT NULL DEFAULT 1,
              `catatan` VARCHAR(255) DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pegawai_tgl` (`pegawai_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Seed default categories jika kosong
        try {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM `tasbih_kategori` WHERE `pegawai_id` = 0")->fetchColumn();
            if ($count === 0) {
                $defaults = [
                    ['Subhanallah (Tasbih)', 'سُبْحَانَ اللَّهِ', 'Maha Suci Allah', 33, 1],
                    ['Alhamdulillah (Tahmid)', 'الْحَمْدُ لِلَّهِ', 'Segala puji bagi Allah', 33, 1],
                    ['Laa Ilaha Illallah (Tahlil)', 'لَا إِلٰهَ إِلَّا اللَّهُ', 'Tiada Tuhan selain Allah', 33, 1],
                    ['Allahu Akbar (Takbir)', 'اللَّهُ أَكْبَرُ', 'Allah Maha Besar', 33, 1],
                    ['Sholawat Nabi', 'اللَّهُمَّ صَلِّ عَلَى سَيِّدِنَا مُحَمَّدٍ', 'Ya Allah, limpahkanlah rahmat kepada junjungan kami Nabi Muhammad', 33, 1],
                    ['Astaghfirullah (Istighfar)', 'أَسْتَغْفِرُ اللَّهَ الْعَظِيمَ', 'Aku memohon ampun kepada Allah Yang Maha Agung', 100, 1],
                    ['Hauqalah', 'لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ', 'Tiada daya dan kekuatan kecuali dengan pertolongan Allah', 33, 1],
                    ['Tasbih Lengkap (Subhanallah wa Bihamdihi)', 'سُبْحَانَ اللَّهِ وَبِحَمْدِهِ سُبْحَانَ اللَّهِ الْعَظِيمِ', 'Maha Suci Allah dengan memuji-Nya, Maha Suci Allah Yang Maha Agung', 100, 1],
                ];

                $stmt = $pdo->prepare("INSERT INTO `tasbih_kategori` (`nama_tasbih`, `lafadz_arab`, `arti`, `target_default`, `is_default`, `pegawai_id`) VALUES (?, ?, ?, ?, ?, 0)");
                foreach ($defaults as $d) {
                    $stmt->execute([$d[0], $d[1], $d[2], $d[3], $d[4]]);
                }
            }
        } catch (Throwable $e) {}

        // 3. Jurnal Staff Core Tables
        if (file_exists(BASE_PATH . '/modules/kelola-jurnal-staff/models/JurnalStaffModel.php')) {
            require_once BASE_PATH . '/modules/kelola-jurnal-staff/models/JurnalStaffModel.php';
            if (class_exists('JurnalStaffModel')) {
                JurnalStaffModel::ensureTablesExist();
            }
        }
    }

    /**
     * Migration 064: Tambah kolom evaluasi, tindak_lanjut, evaluasi_oleh, evaluasi_at pada absen_pegawai_log
     */
    protected static function migration064AddEvaluasiToAbsenPegawaiLog(PDO $pdo): void
    {
        $cols = [
            'evaluasi'      => 'TEXT NULL AFTER `keterangan`',
            'tindak_lanjut' => 'TEXT NULL AFTER `evaluasi`',
            'evaluasi_oleh' => 'VARCHAR(100) NULL AFTER `tindak_lanjut`',
            'evaluasi_at'   => 'DATETIME NULL AFTER `evaluasi_oleh`',
        ];
        foreach ($cols as $colName => $colDef) {
            try {
                $check = $pdo->query("SHOW COLUMNS FROM `absen_pegawai_log` LIKE '{$colName}'")->fetchAll();
                if (empty($check)) {
                    $pdo->exec("ALTER TABLE `absen_pegawai_log` ADD COLUMN `{$colName}` {$colDef}");
                }
            } catch (Throwable $e) {}
        }
    }

    /**
     * Migration 065: Sinkronisasi skema penuh modul Cuti Pegawai:
     * - cuti_approval_hierarchy: approver_jabatan_id, tipe_step, approver_pegawai_id
     * - cuti_pengajuan_step: approver_jabatan_id, tipe_step, approver_pegawai_id
     * - cuti_pengajuan: tanggal_cuti_list, keterangan_tugas, file_lampiran_2
     */
    protected static function migration065SyncCutiFullSchemaAndApprovalColumns(PDO $pdo): void
    {
        if (file_exists(BASE_PATH . '/modules/kelola-cuti/models/CutiModel.php')) {
            require_once BASE_PATH . '/modules/kelola-cuti/models/CutiModel.php';
            if (class_exists('CutiModel')) {
                CutiModel::init();
                CutiModel::ensureApproverJabatanColumns();
            }
        }

        $hierCols = [
            'approver_jabatan_id' => ['INT NULL AFTER `approver_role`', 'INT NULL'],
            'tipe_step'           => ["VARCHAR(30) NOT NULL DEFAULT 'Verifikasi' AFTER `step_order`", "VARCHAR(30) NOT NULL DEFAULT 'Verifikasi'"],
            'approver_pegawai_id' => ['INT NULL AFTER `approver_jabatan_id`', 'INT NULL']
        ];
        foreach ($hierCols as $col => $defs) {
            try {
                $check = $pdo->query("SHOW COLUMNS FROM `cuti_approval_hierarchy` LIKE '{$col}'")->fetchAll();
                if (empty($check)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `{$col}` {$defs[0]}");
                    } catch (Throwable $e1) {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `{$col}` {$defs[1]}");
                    }
                }
            } catch (Throwable $e) {}
        }

        $stepCols = [
            'approver_jabatan_id' => ['INT NULL AFTER `approver_role`', 'INT NULL'],
            'tipe_step'           => ["VARCHAR(30) NOT NULL DEFAULT 'Verifikasi' AFTER `step_order`", "VARCHAR(30) NOT NULL DEFAULT 'Verifikasi'"],
            'approver_pegawai_id' => ['INT NULL AFTER `approver_jabatan_id`', 'INT NULL']
        ];
        foreach ($stepCols as $col => $defs) {
            try {
                $check = $pdo->query("SHOW COLUMNS FROM `cuti_pengajuan_step` LIKE '{$col}'")->fetchAll();
                if (empty($check)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `{$col}` {$defs[0]}");
                    } catch (Throwable $e2) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `{$col}` {$defs[1]}");
                    }
                }
            } catch (Throwable $e) {}
        }

        $pengajuanCols = [
            'tanggal_cuti_list' => ['TEXT NULL AFTER `tanggal_selesai`', 'TEXT NULL'],
            'keterangan_tugas'  => ['TEXT NULL AFTER `pelimpahan_tugas`', 'TEXT NULL'],
            'file_lampiran_2'   => ['VARCHAR(255) NULL AFTER `file_lampiran`', 'VARCHAR(255) NULL']
        ];
        foreach ($pengajuanCols as $col => $defs) {
            try {
                $check = $pdo->query("SHOW COLUMNS FROM `cuti_pengajuan` LIKE '{$col}'")->fetchAll();
                if (empty($check)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `{$col}` {$defs[0]}");
                    } catch (Throwable $e3) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `{$col}` {$defs[1]}");
                    }
                }
            } catch (Throwable $e) {}
        }
    }

    /**
     * 066. Sync Quran Bookmark Guru Multiuser
     * Mendukung bookmark Al-Qur'an terisolasi per guru/user (Tilawah & Hafalan),
     * kolom tipe, halaman, mode, dan user_id.
     */
    protected static function migration066SyncQuranBookmarkGuruMultiuser(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `quran_bookmark_guru` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `guru_id` int(11) NOT NULL,
                `user_id` int(11) DEFAULT NULL,
                `tipe` enum('tilawah','hafalan') NOT NULL DEFAULT 'tilawah',
                `surah_nomor` int(11) NOT NULL DEFAULT 1,
                `surah_nama` varchar(100) NOT NULL DEFAULT 'Al-Fatihah',
                `ayat_nomor` int(11) NOT NULL DEFAULT 1,
                `halaman` int(11) NOT NULL DEFAULT 1,
                `mode` varchar(20) NOT NULL DEFAULT 'ayat',
                `ditandai_pada` varchar(100) DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_guru_tipe` (`guru_id`, `tipe`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        self::addColumnIfNotExists($pdo, 'quran_bookmark_guru', 'user_id', 'int(11) DEFAULT NULL', 'guru_id');
        self::addColumnIfNotExists($pdo, 'quran_bookmark_guru', 'tipe', "enum('tilawah','hafalan') NOT NULL DEFAULT 'tilawah'", 'user_id');
        self::addColumnIfNotExists($pdo, 'quran_bookmark_guru', 'halaman', 'int(11) NOT NULL DEFAULT 1', 'ayat_nomor');
        self::addColumnIfNotExists($pdo, 'quran_bookmark_guru', 'mode', "varchar(20) NOT NULL DEFAULT 'ayat'", 'halaman');

        // Pastikan unique index tidak mengunci 1 guru hanya untuk 1 tipe saja
        try {
            $stmt = $pdo->query("SHOW INDEX FROM `quran_bookmark_guru` WHERE Key_name IN ('unique_bookmark_guru', 'uk_pegawai_bookmark')");
            if ($stmt && $stmt->fetch()) {
                @$pdo->exec("ALTER TABLE `quran_bookmark_guru` DROP INDEX `unique_bookmark_guru`");
                @$pdo->exec("ALTER TABLE `quran_bookmark_guru` DROP INDEX `uk_pegawai_bookmark`");
            }
        } catch (Throwable $e) {}

        try {
            $stmt = $pdo->query("SHOW INDEX FROM `quran_bookmark_guru` WHERE Key_name = 'uk_guru_tipe'");
            if (!$stmt || !$stmt->fetch()) {
                @$pdo->exec("ALTER TABLE `quran_bookmark_guru` ADD UNIQUE KEY `uk_guru_tipe` (`guru_id`, `tipe`)");
            }
        } catch (Throwable $e) {}
    }

    /**
     * 067. Tabel Log & Settings Pengingat WA Otomatis Jurnal Staff
     */
    protected static function migration067CreateJurnalStaffWaReminderLog(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `jurnal_staff_wa_log` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` INT(11) NOT NULL,
                `nama_staff` VARCHAR(150) NOT NULL,
                `no_wa` VARCHAR(35) NOT NULL,
                `tanggal` DATE NOT NULL,
                `slot_waktu` VARCHAR(10) NOT NULL,
                `kategori` ENUM('belum_isi', 'sebagian') NOT NULL,
                `jam_belum_list` TEXT DEFAULT NULL,
                `pesan` TEXT NOT NULL,
                `status` ENUM('success', 'failed', 'skipped') NOT NULL DEFAULT 'success',
                `error_message` TEXT DEFAULT NULL,
                `wa_log_id` INT(11) DEFAULT NULL,
                `trigger_source` VARCHAR(30) NOT NULL DEFAULT 'cron',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_tgl_slot` (`tanggal`, `slot_waktu`),
                KEY `idx_pegawai_tgl_slot` (`pegawai_id`, `tanggal`, `slot_waktu`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (self::hasTable($pdo, 'settings')) {
            $tplEmpty = "Assalamu'alaikum {nama}\nKamu belum isi jurnal hari ini, jangan lupa diisi ya.\n\nLink isi jurnal:\n{link_jurnal}\n\n_Pesan by Portal BIP_";
            $tplPartial = "Assalamu'alaikum {nama}\nKamu belum isi jurnal di jam:\n{list_jam}\n\nLink isi jurnal:\n{link_jurnal}\n\n_Pesan by Portal BIP_";
            $defaults = [
                'jurnal_staff_wa_enabled'           => '1',
                'jurnal_staff_wa_schedules'         => '09:00,13:00,17:00',
                'jurnal_staff_wa_active_days'       => '1,2,3,4,5,6',
                'jurnal_staff_wa_base_url'          => '',
                'jurnal_staff_wa_cron_key'          => bin2hex(random_bytes(16)),
                'jurnal_staff_wa_exclude_istirahat' => '0',
                'jurnal_staff_wa_skip_cuti_izin'    => '1',
                'jurnal_staff_wa_tpl_empty'         => $tplEmpty,
                'jurnal_staff_wa_tpl_partial'       => $tplPartial,
            ];
            $stmtCheck = $pdo->prepare("SELECT 1 FROM `settings` WHERE `setting_key` = ? LIMIT 1");
            $stmtInsert = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
            foreach ($defaults as $k => $v) {
                $stmtCheck->execute([$k]);
                if (!$stmtCheck->fetch()) {
                    $stmtInsert->execute([$k, $v]);
                }
            }
        }
    }

    /**
     * 068. Tabel Pengaturan Hari Libur Absen Pegawai (Selain Minggu)
     */
    protected static function migration068CreateAbsenPegawaiLibur(PDO $pdo): void
    {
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
    }

    /**
     * 069. Upgrade Template Pengingat WA Jurnal Staff (Icon, Seluruh Jam, Jabatan, Doa/Motivasi) & Daftar Penerima
     */
    protected static function migration069UpgradeJurnalStaffWaTemplatesAndRecipients(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'settings')) {
            return;
        }

        $serviceFile = BASE_PATH . '/modules/kelola-jurnal-staff/services/JurnalStaffReminderService.php';
        if (file_exists($serviceFile)) {
            require_once $serviceFile;
        }

        $legacyEmpty = class_exists('JurnalStaffReminderService')
            ? JurnalStaffReminderService::LEGACY_TPL_EMPTY
            : "Assalamu'alaikum {nama}\nKamu belum isi jurnal hari ini, jangan lupa diisi ya.\n\nLink isi jurnal:\n{link_jurnal}\n\n_Pesan by Portal BIP_";
        $legacyPartial = class_exists('JurnalStaffReminderService')
            ? JurnalStaffReminderService::LEGACY_TPL_PARTIAL
            : "Assalamu'alaikum {nama}\nKamu belum isi jurnal di jam:\n{list_jam}\n\nLink isi jurnal:\n{link_jurnal}\n\n_Pesan by Portal BIP_";

        $newEmpty = class_exists('JurnalStaffReminderService')
            ? JurnalStaffReminderService::DEFAULT_TPL_EMPTY
            : "Assalamu'alaikum *{nama}*, _{jabatan}_ 👋\n\n📋 *Pengingat Jurnal Kerja Staff*\n🗓️ {tanggal}\n\nSaat ini Anda *belum mengisi jurnal kerja* hari ini. Berikut seluruh jam yang belum diisi:\n{list_jam}\n\n🔗 *Link Isi Jurnal:*\n{link_jurnal}\n\n🤲 _{doa_motivasi}_\n\n✨ _Pesan otomatis by Portal BIP_";
        $newPartial = class_exists('JurnalStaffReminderService')
            ? JurnalStaffReminderService::DEFAULT_TPL_PARTIAL
            : "Assalamu'alaikum *{nama}*, _{jabatan}_ 👋\n\n📋 *Pengingat Jurnal Kerja Staff*\n🗓️ {tanggal}\n\nTerima kasih sudah mulai mengisi jurnal hari ini! 🙏 Berikut seluruh jam yang masih belum diisi:\n{list_jam}\n\n🔗 *Link Isi Jurnal:*\n{link_jurnal}\n\n🤲 _{doa_motivasi}_\n\n✨ _Pesan otomatis by Portal BIP_";

        $stmtCheck = $pdo->prepare("SELECT `setting_value` FROM `settings` WHERE `setting_key` = ? LIMIT 1");
        $stmtInsert = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
        $stmtUpdate = $pdo->prepare("UPDATE `settings` SET `setting_value` = ? WHERE `setting_key` = ?");

        $stmtCheck->execute(['jurnal_staff_wa_excluded_ids']);
        if (!$stmtCheck->fetch()) {
            $stmtInsert->execute(['jurnal_staff_wa_excluded_ids', '']);
        }

        $norm = static fn(string $v): string => str_replace("\r\n", "\n", trim($v));

        foreach ([
            'jurnal_staff_wa_tpl_empty'   => [$norm($legacyEmpty), $newEmpty],
            'jurnal_staff_wa_tpl_partial' => [$norm($legacyPartial), $newPartial],
        ] as $key => [$oldNorm, $replacement]) {
            $stmtCheck->execute([$key]);
            $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $stmtInsert->execute([$key, $replacement]);
            } else {
                $curNorm = $norm((string)($row['setting_value'] ?? ''));
                if ($curNorm === '' || $curNorm === $oldNorm) {
                    $stmtUpdate->execute([$replacement, $key]);
                }
            }
        }
    }

    /**
     * 070. Tambah Kolom Multi-Tugas (tugas_ids) & Perluas Kolom aktivitas pada Tabel jurnal_staff
     */
    protected static function migration070AddMultiTugasToJurnalStaff(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'jurnal_staff')) {
            return;
        }

        if (!self::hasColumn($pdo, 'jurnal_staff', 'tugas_ids')) {
            $pdo->exec("ALTER TABLE `jurnal_staff` ADD COLUMN `tugas_ids` VARCHAR(255) DEFAULT NULL AFTER `tugas_id`");
        }

        try {
            $pdo->exec("ALTER TABLE `jurnal_staff` MODIFY COLUMN `aktivitas` TEXT NOT NULL");
        } catch (Throwable $e) {}

        try {
            $pdo->exec("UPDATE `jurnal_staff` SET `tugas_ids` = CAST(`tugas_id` AS CHAR) WHERE `tugas_id` IS NOT NULL AND (`tugas_ids` IS NULL OR `tugas_ids` = '')");
        } catch (Throwable $e) {}
    }

    /**
     * 071. Tambah Kolom jenis_otorisasi ('admin' | 'personal') & pegawai_id pada Tabel users
     */
    protected static function migration071AddJenisOtorisasiToUsers(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'users')) {
            return;
        }

        if (!self::hasColumn($pdo, 'users', 'jenis_otorisasi')) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `jenis_otorisasi` ENUM('admin', 'personal') NOT NULL DEFAULT 'admin' AFTER `allowed_jenjang`");
        }

        if (!self::hasColumn($pdo, 'users', 'pegawai_id')) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `pegawai_id` INT(11) DEFAULT NULL AFTER `id`");
        }
    }

    /**
     * 072. Perlebar kolom pengisi pada spmb_observasi_respon agar input nomor WA/nama panjang tidak error 1406
     */
    protected static function migration072WidenSpmbObservasiResponColumns(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'spmb_observasi_respon')) {
            return;
        }

        try {
            $pdo->exec("
                ALTER TABLE `spmb_observasi_respon`
                    MODIFY COLUMN `nama_pengisi` VARCHAR(255) NULL,
                    MODIFY COLUMN `hubungan_pengisi` VARCHAR(100) NULL,
                    MODIFY COLUMN `no_wa_pengisi` VARCHAR(150) NULL
            ");
        } catch (Throwable $e) {
            error_log('migration072WidenSpmbObservasiResponColumns warning: ' . $e->getMessage());
        }
    }

    /**
     * 073. Tambahkan permission RBAC khusus untuk fitur Kartu & Absen QR Observasi (SPMB)
     */
    protected static function migration073AddSpmbKartuQrRbacPermissions(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'permissions') || !self::hasTable($pdo, 'modules')) {
            return;
        }

        try {
            $stmtMod = $pdo->prepare("SELECT id FROM `modules` WHERE slug = 'kelola-spmb' LIMIT 1");
            $stmtMod->execute();
            $modId = $stmtMod->fetchColumn();
            $modId = $modId !== false ? (int)$modId : null;

            $stmtSuper = $pdo->query("SELECT id FROM `roles` WHERE LOWER(name) LIKE '%super%' OR slug = 'super_admin' ORDER BY id ASC LIMIT 1");
            $superRoleId = $stmtSuper ? $stmtSuper->fetchColumn() : false;
            $superRoleId = $superRoleId !== false ? (int)$superRoleId : null;

            $perms = [
                ['spmb.kartu_qr.view', 'Lihat Kartu & Absen QR', 'Melihat daftar peserta, kartu QR, dan laporan tidak absen observasi'],
                ['spmb.kartu_qr.scan', 'Scan QR Absensi Observasi', 'Membuka layar penuh scanner QR, mencatat kehadiran via kamera/barcode, dan reset absen'],
                ['spmb.kartu_qr.manage', 'Kelola Ruangan, Sesi & Peserta QR', 'Sinkron peserta, atur ruangan & jam sesi, dan bagi ruangan otomatis/manual'],
                ['spmb.kartu_qr.broadcast', 'Broadcast WA Kartu & Jadwal Sesi', 'Mengirim link kartu QR dan jadwal sesi observasi via WhatsApp'],
                ['spmb.kartu_qr.cetak', 'Cetak Kartu, Jadwal & Laporan QR', 'Mencetak/download PDF kartu peserta, jadwal sesi, serta cetak/ekspor laporan tidak absen QR'],
            ];

            $stmtCheck = $pdo->prepare("SELECT id FROM `permissions` WHERE slug = ? LIMIT 1");
            $stmtInsert = $pdo->prepare("INSERT INTO `permissions` (`module_id`, `slug`, `name`, `description`) VALUES (?, ?, ?, ?)");
            $stmtGrant = $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)");

            foreach ($perms as $pr) {
                $stmtCheck->execute([$pr[0]]);
                $permId = $stmtCheck->fetchColumn();
                if ($permId === false) {
                    $stmtInsert->execute([$modId, $pr[0], $pr[1], $pr[2]]);
                    $permId = (int)$pdo->lastInsertId();
                } else {
                    $permId = (int)$permId;
                }
                if ($superRoleId && $permId > 0) {
                    $stmtGrant->execute([$superRoleId, $permId]);
                }
            }
        } catch (Throwable $e) {
            error_log('migration073AddSpmbKartuQrRbacPermissions warning: ' . $e->getMessage());
        }
    }

    /**
     * 074. Buat modul Pusat Notifikasi (Push Notifikasi & Popup Berkala) beserta permission RBAC
     */
    protected static function migration074CreatePusatNotifikasiModule(PDO $pdo): void
    {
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
                `target_role_ids` VARCHAR(255) DEFAULT NULL,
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

        if (!self::hasTable($pdo, 'modules') || !self::hasTable($pdo, 'permissions')) {
            return;
        }

        try {
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0M3.124 7.5A8.969 8.969 0 0 1 5.292 3m13.416 0a8.969 8.969 0 0 1 2.168 4.5" /></svg>';
            $stmtMod = $pdo->prepare("SELECT id FROM `modules` WHERE slug = 'pusat-notifikasi' LIMIT 1");
            $stmtMod->execute();
            $modId = $stmtMod->fetchColumn();

            if ($modId === false) {
                $stmtInsMod = $pdo->prepare("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
                ");
                $stmtInsMod->execute([
                    'Pusat Notifikasi',
                    'pusat-notifikasi',
                    'Buat & kirim Push Notifikasi dan Popup berkala ke Portal Web & Mobile berdasarkan jenis akun dan unit',
                    'Pengaturan',
                    $iconSvg,
                    '#E11D48',
                    '/pusat-notifikasi',
                    108,
                ]);
                $modId = (int)$pdo->lastInsertId();
            } else {
                $modId = (int)$modId;
                $pdo->prepare("UPDATE `modules` SET `module_group` = 'Pengaturan', `route` = '/pusat-notifikasi', `is_active` = 1, `updated_at` = NOW() WHERE id = ?")
                    ->execute([$modId]);
            }

            $perms = [
                ['notifikasi.view', 'Lihat Pusat Notifikasi', 'Melihat riwayat notifikasi, statistik penerima, dan status baca sesuai hak unit'],
                ['notifikasi.create', 'Buat Notifikasi', 'Membuat draft notifikasi push atau popup berkala'],
                ['notifikasi.update', 'Edit & Kelola Status Notifikasi', 'Mengubah isi notifikasi serta mengaktifkan atau menghentikan popup berkala'],
                ['notifikasi.send', 'Kirim / Broadcast Notifikasi', 'Mengirim dan menyebarkan push notifikasi atau popup ke target pengguna'],
                ['notifikasi.delete', 'Hapus Notifikasi', 'Menghapus data notifikasi dari riwayat pusat notifikasi'],
                ['notifikasi.unit_all', 'Akses Semua Unit (Lintas Unit)', 'Mengirim dan mengelola notifikasi untuk seluruh unit tanpa batasan jenjang'],
            ];

            $stmtCheckPerm = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` = ? LIMIT 1");
            $stmtInsPerm = $pdo->prepare("INSERT INTO `permissions` (`module_id`, `slug`, `name`, `description`) VALUES (?, ?, ?, ?)");
            $hasMp = self::hasTable($pdo, 'module_permissions');
            $stmtInsMp = $hasMp ? $pdo->prepare("INSERT IGNORE INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)") : null;
            $hasRp = self::hasTable($pdo, 'role_permissions');
            $stmtInsRp = $hasRp ? $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)") : null;

            $adminRoleIds = [];
            if ($hasRp && self::hasTable($pdo, 'roles')) {
                $adminRoleIds = $pdo->query("SELECT id FROM `roles` WHERE `slug` IN ('super_admin', 'admin', 'super-admin')")->fetchAll(PDO::FETCH_COLUMN);
            }

            foreach ($perms as $pr) {
                $stmtCheckPerm->execute([$pr[0]]);
                $permId = $stmtCheckPerm->fetchColumn();
                if ($permId === false) {
                    $stmtInsPerm->execute([$modId, $pr[0], $pr[1], $pr[2]]);
                    $permId = (int)$pdo->lastInsertId();
                } else {
                    $permId = (int)$permId;
                }

                if ($stmtInsMp && $modId > 0 && $permId > 0) {
                    $stmtInsMp->execute([$modId, $permId]);
                }

                if ($stmtInsRp && $permId > 0) {
                    foreach ($adminRoleIds as $rId) {
                        $stmtInsRp->execute([(int)$rId, $permId]);
                    }
                }
            }

            if (class_exists('RBAC')) {
                RBAC::clearCache();
            }
        } catch (Throwable $e) {
            error_log('migration074CreatePusatNotifikasiModule warning: ' . $e->getMessage());
        }
    }

    /**
     * 075. Buat tabel & registrasi Modul Penggajian (Group Keuangan) beserta permission RBAC
     */
    protected static function migration075CreatePenggajianModule(PDO $pdo): void
    {
        if (file_exists(BASE_PATH . '/modules/penggajian/models/PenggajianModel.php')) {
            require_once BASE_PATH . '/modules/penggajian/models/PenggajianModel.php';
            if (class_exists('PenggajianModel')) {
                PenggajianModel::init();
            }
        }
    }

    /**
     * 076. Tambahkan composite index performa pada tabel-tabel operasional aktif secara idempoten
     */
    protected static function migration076AddSecurityAndPerformanceIndexes(PDO $pdo): void
    {
        $indexes = [
            ['absen_pegawai_log', 'idx_apl_tgl_status', ['tanggal', 'status']],
            ['absen_pegawai_log', 'idx_apl_peg_tgl', ['pegawai_id', 'tanggal']],
            ['pusat_notifikasi', 'idx_pn_perf_feed', ['status', 'target_platform', 'sent_at']],
            ['pusat_notifikasi_reads', 'idx_pnr_perf_lookup', ['user_id', 'is_read', 'notifikasi_id']],
            ['audit_logs', 'idx_audit_perf_user_created', ['user_id', 'created_at']],
            ['audit_logs', 'idx_audit_perf_created', ['created_at']],
            ['pegawai', 'idx_peg_perf_active_unit', ['is_active', 'unit_tugas']],
            ['siswa', 'idx_siswa_perf_active_kelas', ['is_active', 'kelas_id']],
            ['users', 'idx_users_perf_pegawai', ['pegawai_id', 'is_active']],
            ['jurnal_staff_log', 'idx_jsl_perf_tgl_peg', ['tanggal', 'pegawai_id']],
            ['pembayaran_broadcast_items', 'idx_pbi_perf_idpay_status', ['id_pembayaran', 'status']],
            ['pembayaran_surat_history', 'idx_psh_perf_idpay_jenis', ['id_pembayaran', 'jenis_surat']],
        ];

        $checkTableStmt = $pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1");
        $checkColStmt   = $pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
        $checkIdxStmt   = $pdo->prepare("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1");

        foreach ($indexes as [$table, $idxName, $cols]) {
            try {
                $checkTableStmt->execute([$table]);
                if (!$checkTableStmt->fetchColumn()) {
                    continue;
                }
                $checkIdxStmt->execute([$table, $idxName]);
                if ($checkIdxStmt->fetchColumn()) {
                    continue;
                }
                $allColsExist = true;
                foreach ($cols as $c) {
                    $checkColStmt->execute([$table, $c]);
                    if (!$checkColStmt->fetchColumn()) {
                        $allColsExist = false;
                        break;
                    }
                }
                if (!$allColsExist) {
                    continue;
                }
                $colList = implode(', ', array_map(static fn($c) => "`{$c}`", $cols));
                $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$idxName}` ({$colList})");
            } catch (Throwable $e) {
                error_log("migration076 index {$table}.{$idxName} skipped: " . $e->getMessage());
            }
        }
    }

    /**
     * 077. Sinkronisasi RBAC Granular Group Keuangan (Penggajian & Pembayaran Siswa)
     *      serta modul Kelola Keterlambatan Siswa + pembersihan data dummy keterlambatan lama.
     */
    protected static function migration077SyncKeuanganRbacAndCleanDummyKeterlambatan(PDO $pdo): void
    {
        if (file_exists(BASE_PATH . '/modules/penggajian/models/PenggajianModel.php')) {
            require_once BASE_PATH . '/modules/penggajian/models/PenggajianModel.php';
            if (class_exists('PenggajianModel')) {
                PenggajianModel::init();
                PenggajianModel::ensureModuleAndPermissions();
            }
        }

        if (file_exists(BASE_PATH . '/modules/pembayaran-siswa/models/PembayaranSiswaModel.php')) {
            require_once BASE_PATH . '/modules/pembayaran-siswa/models/PembayaranSiswaModel.php';
            if (class_exists('PembayaranSiswaModel')) {
                PembayaranSiswaModel::init();
                PembayaranSiswaModel::ensureModuleAndPermissions();
            }
        }

        if (file_exists(BASE_PATH . '/modules/kelola-keterlambatan-siswa/models/KeterlambatanSiswaModel.php')) {
            require_once BASE_PATH . '/modules/kelola-keterlambatan-siswa/models/KeterlambatanSiswaModel.php';
            if (class_exists('KeterlambatanSiswaModel')) {
                KeterlambatanSiswaModel::init();
                KeterlambatanSiswaModel::ensureModuleAndPermissions();
                KeterlambatanSiswaModel::purgeDummyRecords();
            }
        }
    }

    /**
     * 078. Tambah kolom batas waktu (tanggal_buka, tanggal_tutup, buka_paksa) pada folder
     *      Perangkat Pembelajaran (RPP & CP/ATP) serta permission RBAC pengaturannya.
     */
    protected static function migration078AddPerangkatFolderDeadlineAndRbac(PDO $pdo): void
    {
        // 1. Tambah kolom batas waktu pada perangkat_pembelajaran
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'tanggal_buka', 'DATETIME DEFAULT NULL', 'is_active');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'tanggal_tutup', 'DATETIME DEFAULT NULL', 'tanggal_buka');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'buka_paksa', 'TINYINT(1) NOT NULL DEFAULT 0', 'tanggal_tutup');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'deadline_updated_by', 'BIGINT UNSIGNED DEFAULT NULL', 'buka_paksa');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'deadline_updated_at', 'DATETIME DEFAULT NULL', 'deadline_updated_by');

        // 2. Daftarkan 3 permission RBAC baru pada modul kelola-perangkat-pembelajaran
        $modStmt = $pdo->prepare("SELECT id FROM modules WHERE slug = 'kelola-perangkat-pembelajaran' LIMIT 1");
        $modStmt->execute();
        $modId = $modStmt->fetchColumn();
        if (!$modId) {
            return;
        }
        $modId = (int) $modId;

        $newPerms = [
            [
                'perangkat.cpatp.deadline',
                'Atur & Buka Batas Waktu CP & ATP',
                'Mengatur tanggal buka, batas waktu pengumpulan/pembuatan, dan membuka kembali folder CP & ATP',
            ],
            [
                'perangkat.rpp.deadline',
                'Atur & Buka Batas Waktu RPP / Modul Ajar',
                'Mengatur tanggal buka, batas waktu pengumpulan/pembuatan, dan membuka kembali folder RPP / Modul Ajar',
            ],
            [
                'perangkat.deadline.bypass',
                'Bypass Batas Waktu Folder (RPP & CP/ATP)',
                'Tetap dapat membuat, mengubah, atau mengajukan RPP & CP/ATP meskipun folder di luar batas waktu',
            ],
        ];

        $findPerm = $pdo->prepare("SELECT id FROM permissions WHERE slug = ? LIMIT 1");
        $insPerm  = $pdo->prepare("INSERT INTO permissions (module_id, name, slug, description) VALUES (?, ?, ?, ?)");
        $updPerm  = $pdo->prepare("UPDATE permissions SET module_id = ?, name = ?, description = ? WHERE id = ?");

        $permIds = [];
        foreach ($newPerms as [$slug, $name, $desc]) {
            $findPerm->execute([$slug]);
            $existingId = $findPerm->fetchColumn();
            if ($existingId) {
                $updPerm->execute([$modId, $name, $desc, (int) $existingId]);
                $permIds[] = (int) $existingId;
            } else {
                $insPerm->execute([$modId, $name, $slug, $desc]);
                $permIds[] = (int) $pdo->lastInsertId();
            }
        }

        // Berikan otomatis hanya ke role Super Admin (role lain diatur bebas via Kelola Peran / RBAC)
        $saStmt = $pdo->query("SELECT id FROM roles WHERE LOWER(slug) IN ('super_admin', 'super-admin', 'superadmin')");
        $saRoleIds = $saStmt ? $saStmt->fetchAll(PDO::FETCH_COLUMN) : [];
        if (!empty($saRoleIds) && !empty($permIds)) {
            $insRp = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
            foreach ($saRoleIds as $rid) {
                foreach ($permIds as $pid) {
                    $insRp->execute([(int) $rid, (int) $pid]);
                }
            }
        }
    }

    /**
     * 079. Tambah kolom tracking pengiriman/pengumpulan perangkat pembelajaran:
     *      - created_by_admin (draft buatan personal tidak muncul di admin sebelum dikirim)
     *      - submitted_at, ketepatan_waktu (tepat_waktu / terlambat), terlambat_menit
     */
    protected static function migration079AddPerangkatSubmissionTracking(PDO $pdo): void
    {
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'created_by_admin', 'TINYINT(1) NOT NULL DEFAULT 0', 'deadline_updated_at');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'submitted_at', 'DATETIME DEFAULT NULL', 'created_by_admin');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'ketepatan_waktu', 'VARCHAR(20) DEFAULT NULL', 'submitted_at');
        self::addColumnIfNotExists($pdo, 'perangkat_pembelajaran', 'terlambat_menit', 'INT DEFAULT NULL', 'ketepatan_waktu');

        // Backfill data lama: dokumen yang dibuat oleh user non-personal (admin/kurikulum) langsung ditandai created_by_admin = 1
        try {
            $pdo->exec("
                UPDATE `perangkat_pembelajaran` p
                LEFT JOIN `users` u ON u.id = p.created_by
                SET p.created_by_admin = CASE
                    WHEN u.jenis_otorisasi = 'personal' THEN 0
                    ELSE 1
                END
            ");
        } catch (Throwable $e) {
            error_log('migration079 backfill created_by_admin skipped: ' . $e->getMessage());
        }
    }

    /**
     * 080. Hapus modul Kelola Kelas dari tabel modules & RBAC permissions
     *      (Tabel data `kelas` tetap dipertahankan karena dipakai modul siswa, nilai, absen, dan ujian)
     */
    protected static function migration080RemoveKelolaKelasModule(PDO $pdo): void
    {
        try {
            $stmtMod = $pdo->prepare("SELECT id FROM `modules` WHERE `slug` = 'kelola-kelas' OR `route` = '/kelola-kelas'");
            $stmtMod->execute();
            $modIds = $stmtMod->fetchAll(PDO::FETCH_COLUMN);

            $permIds = [];
            $stmtPerm = $pdo->query("SELECT id FROM `permissions` WHERE `slug` LIKE 'kelas.%'");
            if ($stmtPerm) {
                $permIds = array_merge($permIds, $stmtPerm->fetchAll(PDO::FETCH_COLUMN));
            }
            if (!empty($modIds)) {
                $phM = implode(',', array_fill(0, count($modIds), '?'));
                try {
                    $stMp = $pdo->prepare("SELECT permission_id FROM `module_permissions` WHERE `module_id` IN ({$phM})");
                    $stMp->execute($modIds);
                    $permIds = array_merge($permIds, $stMp->fetchAll(PDO::FETCH_COLUMN));
                } catch (Throwable $e) {}
                try {
                    $stPm = $pdo->prepare("SELECT id FROM `permissions` WHERE `module_id` IN ({$phM})");
                    $stPm->execute($modIds);
                    $permIds = array_merge($permIds, $stPm->fetchAll(PDO::FETCH_COLUMN));
                } catch (Throwable $e) {}
            }

            $permIds = array_values(array_unique(array_filter(array_map('intval', $permIds), static fn($v) => $v > 0)));
            if (!empty($permIds)) {
                $phP = implode(',', array_fill(0, count($permIds), '?'));
                try {
                    $pdo->prepare("DELETE FROM `role_permissions` WHERE `permission_id` IN ({$phP})")->execute($permIds);
                } catch (Throwable $e) {}
                try {
                    $pdo->prepare("DELETE FROM `module_permissions` WHERE `permission_id` IN ({$phP})")->execute($permIds);
                } catch (Throwable $e) {}
                try {
                    $pdo->prepare("DELETE FROM `permissions` WHERE `id` IN ({$phP})")->execute($permIds);
                } catch (Throwable $e) {}
            }

            if (!empty($modIds)) {
                $phM = implode(',', array_fill(0, count($modIds), '?'));
                try {
                    $pdo->prepare("DELETE FROM `module_permissions` WHERE `module_id` IN ({$phM})")->execute($modIds);
                } catch (Throwable $e) {}
                $pdo->prepare("DELETE FROM `modules` WHERE `id` IN ({$phM})")->execute($modIds);
            }
        } catch (Throwable $e) {
            error_log('migration080RemoveKelolaKelasModule error: ' . $e->getMessage());
        }
    }

    /**
     * 081. Ganti nama tampilan modul Kelola Ibadah Guru menjadi Kelola Ibadah Pegawai
     * Slug modul (kelola-ibadah-guru) dan permission (ibadah_guru.*) dipertahankan agar kompatibel penuh.
     */
    protected static function migration081RenameKelolaIbadahPegawai(PDO $pdo): void
    {
        try {
            $pdo->prepare(
                "UPDATE `modules` SET `name` = ?, `description` = ? WHERE `slug` = 'kelola-ibadah-guru'"
            )->execute([
                'Kelola Ibadah Pegawai',
                "Kelola dan rekap mutaba'ah ibadah harian & pekanan pegawai",
            ]);
        } catch (Throwable $e) {
            error_log('migration081RenameKelolaIbadahPegawai (modules) error: ' . $e->getMessage());
        }

        try {
            $pdo->prepare(
                "UPDATE `permissions` SET `name` = ?, `description` = ? WHERE `slug` = 'ibadah_guru.dashboard'"
            )->execute([
                'Dashboard Ibadah Pegawai',
                "Akses fitur dan widget mutaba'ah ibadah harian pegawai pada dashboard",
            ]);
            $pdo->prepare(
                "UPDATE `permissions` SET `name` = ?, `description` = ? WHERE `slug` = 'ibadah_guru.approve'"
            )->execute([
                'Verifikasi Ibadah Pegawai',
                "Wewenang verifikasi dan evaluasi capaian mutaba'ah ibadah pegawai",
            ]);
        } catch (Throwable $e) {
            error_log('migration081RenameKelolaIbadahPegawai (permissions) error: ' . $e->getMessage());
        }
    }

    /**
     * 082. Jadikan SELURUH modul lainnya granular per fitur sidebar & proses Approval/Verifikasi
     * Mencakup: Absen Pegawai, Cuti, Izin Pegawai, Ibadah Pegawai, BPI Guru, Jurnal Guru, Jurnal Staff,
     * Data KPI, Qur'an Pegawai, Panitia, Proker Support System, Persuratan Yayasan & Sekolah,
     * Keterlambatan Siswa, Pelanggaran Siswa, Buku Angkatan Siswa, Kelola Ujian, Kelola Raport,
     * Pusat Notifikasi, serta perbaikan module_id & migrasi role_permissions lama agar zero access loss.
     */
    protected static function migration082MakeAllRemainingModulesRbacGranular(PDO $pdo): void
    {
        if (!self::hasTable($pdo, 'permissions') || !self::hasTable($pdo, 'modules')) {
            return;
        }

        // Pastikan seluruh modul terbaru terdaftar di tabel modules terlebih dahulu
        $modelSyncList = [
            '/modules/kelola-kpi/models/KpiModel.php'                              => ['KpiModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-panitia/models/PanitiaModel.php'                      => ['PanitiaModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-proker/models/ProkerModel.php'                        => ['ProkerModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-bpi-guru/models/BpiGuruModel.php'                     => ['BpiGuruModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-ujian/models/UjianModel.php'                          => ['UjianModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-izin-guru/models/IzinPegawaiModel.php'                => ['IzinPegawaiModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-keterlambatan-siswa/models/KeterlambatanSiswaModel.php' => ['KeterlambatanSiswaModel', 'ensureModuleAndPermissions'],
            '/modules/kelola-pelanggaran-siswa/models/PelanggaranSiswaModel.php'   => ['PelanggaranSiswaModel', 'ensureModuleAndPermissions'],
            '/modules/persuratan/models/PersuratanModel.php'                       => ['PersuratanModel', 'ensureModulesAndPermissions'],
            '/modules/penggajian/models/PenggajianModel.php'                       => ['PenggajianModel', 'ensureModuleAndPermissions'],
            '/modules/pembayaran-siswa/models/PembayaranSiswaModel.php'            => ['PembayaranSiswaModel', 'ensureModuleAndPermissions'],
        ];
        foreach ($modelSyncList as $relPath => [$cls, $method]) {
            try {
                $full = BASE_PATH . $relPath;
                if (is_file($full)) {
                    require_once $full;
                    if (class_exists($cls) && method_exists($cls, $method)) {
                        $cls::$method();
                    }
                }
            } catch (Throwable $e) {}
        }

        $stmtMods = $pdo->query("SELECT id, slug FROM `modules`");
        $modMap = [];
        foreach ($stmtMods->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $modMap[$m['slug']] = (int)$m['id'];
        }

        $granularDefs = [
            // 1. Kelola Absen Pegawai
            'kelola-absen-pegawai' => [
                ['absen_pegawai.dashboard',          'Dashboard Absen Pegawai',           'Melihat ringkasan statistik kehadiran harian, keterlambatan & status absen'],
                ['absen_pegawai.pegawai.view',       'Lihat Lokasi Per Pegawai',          'Melihat daftar lokasi & jadwal jam kerja per pegawai'],
                ['absen_pegawai.pegawai.update',     'Atur Lokasi & Jam Per Pegawai',     'Mengatur titik koordinat, radius & jadwal jam kerja pegawai'],
                ['absen_pegawai.rekap.view',         'Lihat Data Absen & Rekap',          'Melihat riwayat log presensi GPS & rekap kehadiran bulanan'],
                ['absen_pegawai.rekap.create',       'Input Presensi Manual',             'Menambahkan catatan presensi manual jika ada kendala mesin/aplikasi'],
                ['absen_pegawai.rekap.update',       'Koreksi Data Absen',                'Mengoreksi jam masuk/pulang atau status kehadiran pegawai'],
                ['absen_pegawai.rekap.delete',       'Hapus Log Presensi',                'Menghapus catatan log presensi pegawai'],
                ['absen_pegawai.rekap.export',       'Cetak & Export Rekap Absen',        'Mencetak laporan PDF & mengunduh rekap kehadiran pegawai'],
                ['absen_pegawai.perbaikan.view',     'Lihat Pengajuan Perbaikan Absen',   'Melihat daftar pengajuan perbaikan/koreksi absen dari Portal Mobile'],
                ['absen_pegawai.perbaikan.create',   'Ajukan Perbaikan Absen',            'Membuat pengajuan perbaikan absen pegawai'],
                ['absen_pegawai.perbaikan.approve',  'Verifikasi & Approve Perbaikan Absen', 'Menyetujui atau menolak pengajuan perbaikan absen pegawai'],
                ['absen_pegawai.unit.view',          'Lihat Lokasi Custom Unit',          'Melihat pengaturan titik lokasi & jam kerja massal per unit'],
                ['absen_pegawai.unit.update',        'Atur Lokasi & Jam Custom Unit',     'Mengubah lokasi custom, radius & jam kerja seluruh pegawai per unit'],
                ['absen_pegawai.pengaturan.view',    'Lihat Radius & Jam Masuk Global',   'Melihat konfigurasi radius global, jam masuk/pulang & pengingat'],
                ['absen_pegawai.pengaturan.update',  'Ubah Radius & Jam Masuk Global',    'Mengubah koordinat kantor pusat, radius global & jam kerja default'],
                ['absen_pegawai.libur.view',         'Lihat Hari Libur',                  'Melihat daftar hari libur nasional/sekolah selain hari Minggu'],
                ['absen_pegawai.libur.create',       'Tambah Hari Libur',                 'Menambahkan tanggal hari libur baru'],
                ['absen_pegawai.libur.update',       'Ubah Hari Libur',                   'Mengedit keterangan atau tanggal hari libur'],
                ['absen_pegawai.libur.delete',       'Hapus Hari Libur',                  'Menghapus data hari libur'],
            ],

            // 2. Kelola Cuti (lengkapi semua menu sidebar & hierarki)
            'kelola-cuti' => [
                ['cuti.dashboard',        'Dashboard Cuti',                   'Melihat statistik ringkasan cuti dan pengajuan menunggu'],
                ['cuti.pegawai.view',     'Lihat Data & Saldo Cuti Pegawai',  'Melihat daftar kuota & sisa saldo cuti seluruh pegawai'],
                ['cuti.pegawai.update',   'Sesuaikan Saldo Cuti Pegawai',     'Menambah/menyesuaikan saldo cuti pegawai secara manual maupun bulanan'],
                ['cuti.pengajuan.view',   'Lihat Data Pengajuan & Surat Cuti','Melihat daftar pengajuan cuti pegawai dan mencetak surat cuti'],
                ['cuti.pengajuan.create', 'Ajukan Permohonan Cuti',           'Membuat pengajuan permohonan cuti baru'],
                ['cuti.pengajuan.update', 'Ubah Pengajuan Cuti',              'Memperbarui rincian tanggal atau berkas permohonan cuti'],
                ['cuti.pengajuan.delete', 'Hapus / Batalkan Cuti',            'Membatalkan atau menghapus data permohonan cuti'],
                ['cuti.pengajuan.export', 'Ekspor & Cetak Rekap Cuti',        'Mengekspor rekap pengajuan cuti ke Excel/CSV dan cetak surat'],
                ['cuti.verifikasi.view',  'Lihat Antrean & Riwayat Approve',  'Melihat menu Data Approve & Riwayat Approve cuti'],
                ['cuti.verifikasi.approve','Verifikasi & Approve Cuti',       'Wewenang menyetujui (Approve) atau menolak (Reject) permohonan cuti'],
                ['cuti.log.view',         'Lihat Log Pengurangan Cuti',       'Melihat catatan mutasi dan riwayat pengurangan saldo cuti'],
                ['cuti.jenis.view',       'Lihat Jenis Cuti',                 'Melihat master jenis cuti tahunan & cuti khusus'],
                ['cuti.jenis.create',     'Tambah Jenis Cuti',                'Menambah master jenis cuti baru'],
                ['cuti.jenis.update',     'Ubah Jenis Cuti',                  'Mengubah kuota/aturan master jenis cuti'],
                ['cuti.jenis.delete',     'Hapus Jenis Cuti',                 'Menghapus master jenis cuti'],
                ['cuti.hierarki.view',    'Lihat Hierarki Approval Cuti',     'Melihat susunan alur persetujuan berjenjang cuti'],
                ['cuti.hierarki.update',  'Atur Hierarki Approval Cuti',      'Mengatur tingkatan & pejabat approver berhierarki cuti'],
            ],

            // 3. Kelola Izin Pegawai
            'kelola-izin-guru' => [
                ['izin_guru.dashboard',          'Dashboard Harian Izin Pegawai',     'Melihat ringkasan pegawai yang izin hari ini & antrean approval'],
                ['izin_guru.pengajuan.view',     'Lihat Data Pengajuan Izin',         'Melihat daftar permohonan izin tidak masuk & keluar kelas'],
                ['izin_guru.pengajuan.create',   'Ajukan Izin Pegawai',               'Menginput permohonan izin pegawai baru'],
                ['izin_guru.pengajuan.update',   'Ubah Data Pengajuan Izin',          'Mengedit data permohonan izin pegawai'],
                ['izin_guru.pengajuan.delete',   'Hapus Pengajuan Izin',              'Menghapus atau membatalkan data pengajuan izin'],
                ['izin_guru.pengajuan.export',   'Cetak Surat & Rekap Izin',          'Mencetak surat izin dan rekap izin pegawai'],
                ['izin_guru.verifikasi.view',    'Lihat Antrean Verifikasi Izin',     'Melihat menu Verifikasi & Approve izin menunggu persetujuan'],
                ['izin_guru.verifikasi.approve', 'Verifikasi & Approve Izin Pegawai', 'Menyetujui atau menolak pengajuan izin sesuai hierarki approval'],
                ['izin_guru.riwayat.view',       'Lihat Riwayat Persetujuan Izin',    'Melihat riwayat keputusan persetujuan/penolakan izin'],
                ['izin_guru.hierarki.view',      'Lihat Hierarki Approval Izin',      'Melihat konfigurasi alur approval izin berjenjang'],
                ['izin_guru.hierarki.update',    'Atur Hierarki Approval Izin',       'Mengubah susunan pejabat approver pada hierarki izin'],
            ],

            // 4. Kelola Ibadah Pegawai
            'kelola-ibadah-guru' => [
                ['ibadah_guru.dashboard',        'Dashboard Ibadah Pegawai',          'Melihat ringkasan mutaba\'ah ibadah harian & pekanan pegawai'],
                ['ibadah_guru.harian.view',      'Lihat Data Harian Pegawai',         'Melihat detail capaian ibadah harian setiap pegawai'],
                ['ibadah_guru.harian.create',    'Input Ibadah Pegawai',              'Menginput catatan mutaba\'ah ibadah pegawai'],
                ['ibadah_guru.harian.update',    'Koreksi Data Ibadah Pegawai',       'Mengoreksi data sholat, tilawah, dzikir, tadabbur & qiyamul lail'],
                ['ibadah_guru.harian.delete',    'Hapus Data Ibadah Pegawai',         'Menghapus rekaman mutaba\'ah harian pegawai'],
                ['ibadah_guru.rekap.view',       'Lihat Rekap Periode & Matriks',     'Melihat akumulasi dan matriks capaian ibadah pegawai per periode'],
                ['ibadah_guru.rekap.approve',    'Verifikasi & Evaluasi Ibadah',      'Memverifikasi dan mengevaluasi capaian mutaba\'ah ibadah pegawai'],
                ['ibadah_guru.rekap.export',     'Cetak Laporan Rekap Ibadah',        'Mencetak laporan harian & rekap periode mutaba\'ah ibadah pegawai'],
                ['ibadah_guru.pengingat.view',   'Lihat Pengaturan Pengingat Ibadah', 'Melihat jadwal & konfigurasi pengingat ibadah otomatis'],
                ['ibadah_guru.pengingat.update', 'Ubah Pengaturan Pengingat Ibadah',  'Mengubah pengaturan jadwal & isi pesan pengingat ibadah'],
                ['ibadah_guru.pengingat.send',   'Kirim Pengingat Ibadah (Push/WA)',  'Menjalankan pengiriman pengingat ibadah ke pegawai'],
            ],

            // 5. Kelola BPI Guru
            'kelola-bpi-guru' => [
                ['bpi_guru.dashboard',      'Dashboard BPI Guru',                'Melihat ringkasan persentase kehadiran BPI & jumlah Kelompok UPA'],
                ['bpi_guru.absen.view',     'Lihat Data Absen BPI',              'Melihat daftar pertemuan BPI, filter tanggal & persentase kehadiran'],
                ['bpi_guru.absen.create',   'Input Pertemuan & Absen BPI',       'Membuat sesi pertemuan BPI & menginput kehadiran anggota'],
                ['bpi_guru.absen.update',   'Edit Data Absen BPI',               'Memperbarui catatan kehadiran & materi pertemuan BPI'],
                ['bpi_guru.absen.delete',   'Hapus Pertemuan BPI',               'Menghapus data pertemuan & absensi BPI'],
                ['bpi_guru.absen.approve',  'Verifikasi Kehadiran BPI',          'Memverifikasi dan mengesahkan rekap kehadiran BPI Guru'],
                ['bpi_guru.absen.export',   'Cetak & Export Rekap BPI',          'Mengunduh rekap Excel & mencetak laporan kehadiran BPI'],
                ['bpi_guru.upa.view',       'Lihat Kelompok UPA',                'Melihat daftar Kelompok UPA, pembina & anggotanya'],
                ['bpi_guru.upa.create',     'Buat Kelompok UPA',                 'Membuat Kelompok UPA baru dan menetapkan pembina'],
                ['bpi_guru.upa.update',     'Atur Anggota Kelompok UPA',         'Mengelola penempatan anggota Kelompok UPA (Drag & Drop)'],
                ['bpi_guru.upa.delete',     'Hapus Kelompok UPA',                'Menghapus Kelompok UPA'],
            ],

            // 6. Kelola Jurnal Guru
            'kelola-jurnal-guru' => [
                ['jurnal.dashboard',          'Dashboard Jurnal Guru',            'Melihat ringkasan jurnal KBM harian, total JP & partisipasi guru'],
                ['jurnal.jurnal_saya.view',   'Lihat Isi Jurnal & Jurnal Saya',   'Melihat riwayat pengisian jurnal KBM pribadi'],
                ['jurnal.jurnal_saya.create', 'Isi Jurnal Mengajar Saya',         'Menginput jurnal mengajar KBM untuk akun pribadi'],
                ['jurnal.data.view',          'Lihat Data Jurnal Guru',           'Melihat daftar seluruh jurnal KBM guru (kegiatan, kelas, mapel, presensi)'],
                ['jurnal.data.create',        'Tambah Jurnal Guru Manual',        'Menambahkan catatan jurnal KBM guru melalui admin'],
                ['jurnal.data.update',        'Edit Data Jurnal Guru',            'Mengubah catatan materi, JP, atau periode jurnal guru'],
                ['jurnal.data.delete',        'Hapus Jurnal Guru',                'Menghapus catatan jurnal mengajar guru'],
                ['jurnal.data.approve',       'Verifikasi & Validasi Jurnal Guru','Memvalidasi/mengesahkan status pelaksanaan jurnal mengajar guru'],
                ['jurnal.rekap.view',         'Lihat Rekap Jurnal (PIC & JP)',    'Melihat rekapitulasi jumlah PIC & beban Jam Pelajaran (JP) per guru'],
                ['jurnal.rekap.export',       'Cetak Laporan PDF Jurnal Guru',    'Mencetak laporan PDF rekapitulasi jurnal KBM'],
                ['jurnal.matrix.view',        'Lihat Rekap Harian Matrix',        'Melihat matriks kepatuhan pengisian jurnal harian per tanggal'],
                ['jurnal.kosong.view',        'Lihat Jurnal Tidak Terisi',        'Melihat daftar jadwal KBM yang jurnalnya belum diisi'],
            ],

            // 7. Kelola Jurnal Staff
            'kelola-jurnal-staff' => [
                ['jurnal_staff.dashboard',        'Dashboard Jurnal Staff',            'Melihat statistik pengisian aktivitas harian Support System'],
                ['jurnal_staff.data.view',        'Lihat Data Jurnal Staff',           'Melihat daftar aktivitas, uraian hasil & foto bukti jurnal staff'],
                ['jurnal_staff.data.create',      'Input Jurnal Staff',                'Menambahkan catatan jurnal aktivitas harian staff'],
                ['jurnal_staff.data.update',      'Edit Data Jurnal Staff',            'Mengubah catatan aktivitas & status penyelesaian jurnal staff'],
                ['jurnal_staff.data.delete',      'Hapus Jurnal Staff',                'Menghapus catatan jurnal aktivitas staff'],
                ['jurnal_staff.data.approve',     'Verifikasi & Validasi Jurnal Staff','Memverifikasi dan mengesahkan hasil kerja harian staff'],
                ['jurnal_staff.data.export',      'Cetak Laporan Rekap Jurnal Staff',  'Mencetak laporan rekapitulasi jurnal staff'],
                ['jurnal_staff.jam.view',         'Lihat Pengaturan Jam Kerja',        'Melihat daftar sesi jam aktivitas harian staff'],
                ['jurnal_staff.jam.create',       'Tambah Sesi Jam Kerja',             'Menambahkan slot sesi jam aktivitas staff'],
                ['jurnal_staff.jam.update',       'Ubah Sesi Jam Kerja',               'Mengedit jam mulai/selesai & status aktif sesi'],
                ['jurnal_staff.jam.delete',       'Hapus Sesi Jam Kerja',              'Menghapus sesi jam kerja staff'],
                ['jurnal_staff.tugas.view',       'Lihat Pengaturan Tugas (Job Desk)', 'Melihat master daftar tugas per jabatan staff'],
                ['jurnal_staff.tugas.create',     'Tambah Master Tugas Staff',         'Menambahkan daftar tugas/job desk baru per jabatan'],
                ['jurnal_staff.tugas.update',     'Ubah Master Tugas Staff',           'Mengubah deskripsi & kategori tugas jabatan'],
                ['jurnal_staff.tugas.delete',     'Hapus Master Tugas Staff',          'Menghapus item tugas jabatan'],
                ['jurnal_staff.pengingat.view',   'Lihat Pengingat WA Jurnal Staff',   'Melihat konfigurasi & log pengingat WA jurnal staff'],
                ['jurnal_staff.pengingat.update', 'Atur Template Pengingat WA',        'Mengubah jadwal, template pesan & penerima pengingat WA'],
                ['jurnal_staff.pengingat.send',   'Kirim Pengingat WA Jurnal Staff',   'Menjalankan pengiriman pengingat WhatsApp ke staff yang belum mengisi'],
            ],

            // 8. Data KPI
            'kelola-kpi' => [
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
            ],

            // 9. Kelola Qur'an Pegawai
            'kelola-quran-pegawai' => [
                ['quran_pegawai.dashboard',      'Dashboard Qur\'an Pegawai',        'Melihat ringkasan total juz, grafik pertumbuhan & capaian target'],
                ['quran_pegawai.target.view',    'Lihat Target Hafalan',             'Melihat aturan target hafalan (Pegawai Tetap, Kontrak, Training)'],
                ['quran_pegawai.target.create',  'Tambah Target Hafalan',            'Menambahkan aturan target hafalan baru'],
                ['quran_pegawai.target.update',  'Ubah Target Hafalan',              'Mengubah jumlah target hafalan per status kepegawaian'],
                ['quran_pegawai.target.delete',  'Hapus Target Hafalan',             'Menghapus aturan target hafalan'],
                ['quran_pegawai.grup.view',      'Lihat Grup Qur\'an Pegawai',       'Melihat daftar grup halaqah Qur\'an, ketua & anggotanya'],
                ['quran_pegawai.grup.create',    'Buat Grup Qur\'an',                'Membuat grup Qur\'an baru dan menetapkan ketua penilai setoran'],
                ['quran_pegawai.grup.update',    'Atur Anggota Grup Qur\'an',        'Mengubah ketua & keanggotaan grup Qur\'an pegawai'],
                ['quran_pegawai.grup.delete',    'Hapus Grup Qur\'an',               'Menghapus grup Qur\'an pegawai'],
                ['quran_pegawai.data.view',      'Lihat Data Hafalan Pegawai',       'Melihat posisi capaian hafalan seluruh pegawai dari training s/d saat ini'],
                ['quran_pegawai.data.create',    'Input Setoran Hafalan Pegawai',    'Menginput setoran ziyadah/muroja\'ah hafalan pegawai secara manual/mobile'],
                ['quran_pegawai.data.update',    'Edit Data Hafalan Pegawai',        'Mengoreksi data juz/surah/ayat hafalan pegawai'],
                ['quran_pegawai.data.delete',    'Hapus Data Hafalan Pegawai',       'Menghapus catatan setoran hafalan pegawai'],
                ['quran_pegawai.data.approve',   'Verifikasi Setoran Hafalan',       'Memverifikasi dan mengesahkan capaian hafalan pegawai'],
                ['quran_pegawai.riwayat.view',   'Lihat Riwayat Setoran',            'Melihat log riwayat setoran beserta nama penginput/ketua'],
                ['quran_pegawai.laporan.view',   'Lihat Laporan Target Hafalan',     'Melihat evaluasi ketercapaian target hafalan per pegawai/status'],
                ['quran_pegawai.laporan.export', 'Cetak & Export Laporan Qur\'an',   'Mencetak dan mengekspor laporan target hafalan pegawai'],
            ],

            // 10. Kelola Panitia
            'kelola-panitia' => [
                ['panitia.dashboard',       'Dashboard Panitia',                 'Melihat ringkasan kepanitiaan aktif & estimasi insentif tersinkron'],
                ['panitia.daftar.view',     'Lihat Daftar & Anggota Panitia',    'Melihat daftar kepanitiaan, masa aktif, divisi & susunan anggota'],
                ['panitia.daftar.create',   'Buat Panitia & Tambah Anggota',     'Membuat kepanitiaan baru dan menambahkan anggota/insentif'],
                ['panitia.daftar.update',   'Edit Panitia, Masa Aktif & Insentif','Mengubah data kepanitiaan, divisi, tugas & nominal insentif'],
                ['panitia.daftar.delete',   'Hapus Panitia & Anggota',           'Menghapus kepanitiaan atau anggota panitia'],
                ['panitia.daftar.approve',  'Pengesahan Kepanitiaan & SK',       'Mengesahkan status aktif/selesai kepanitiaan & SK Panitia'],
                ['panitia.absensi.view',    'Lihat Absensi Panitia',             'Melihat daftar kehadiran rapat/kegiatan panitia'],
                ['panitia.absensi.create',  'Input Absensi Panitia',             'Mencatat kehadiran anggota panitia pada sesi kegiatan'],
                ['panitia.absensi.update',  'Edit Absensi Panitia',              'Memperbarui catatan kehadiran & persentase syarat insentif'],
                ['panitia.absensi.approve', 'Verifikasi Kehadiran Panitia',      'Memverifikasi pemenuhan absensi panitia untuk pencairan insentif 100%'],
                ['panitia.template.view',   'Lihat Template Tugas Divisi',       'Melihat master template tugas koordinator & anggota per divisi'],
                ['panitia.template.create', 'Tambah Template Tugas Divisi',      'Menambahkan template divisi & uraian tugas baru'],
                ['panitia.template.update', 'Ubah Template Tugas Divisi',        'Mengedit uraian tugas koordinator/anggota pada template divisi'],
                ['panitia.template.delete', 'Hapus Template Tugas Divisi',       'Menghapus template tugas divisi'],
                ['panitia.sk.view',         'Lihat SK Panitia',                  'Melihat pratinjau dokumen Surat Keputusan (SK) Panitia'],
                ['panitia.sk.update',       'Edit Redaksi & Nomor SK',           'Mengubah redaksi menimbang/mengingat/memutuskan & nomor SK Panitia'],
                ['panitia.sk.export',       'Cetak SK Panitia & Export Excel',   'Mencetak SK Panitia resmi dan mengunduh rekap Excel'],
                ['panitia.sinkron.view',    'Lihat Sinkron Penggajian',          'Melihat pratinjau insentif panitia yang tersinkron ke Penggajian'],
                ['panitia.sinkron.update',  'Atur Sinkron Penggajian',           'Mengaktifkan/menonaktifkan sinkronisasi insentif panitia ke Penggajian'],
                ['panitia.sinkron.approve', 'Verifikasi Pencairan Insentif',     'Memverifikasi dan menyetujui sinkronisasi insentif panitia ke slip gaji'],
            ],

            // 11. Proker Support System
            'kelola-proker' => [
                ['proker.dashboard',       'Dashboard Proker Support System',   'Melihat persentase keterlaksanaan proker per bulan & tahun'],
                ['proker.matrix.view',     'Lihat Matrix Proker (Tgl & Bulan)', 'Melihat matrix progres proker per tanggal (1-31) & per bulan (Jan-Des)'],
                ['proker.matrix.update',   'Update Status Matrix Proker',       'Mengubah status centang hijau, on progress kuning, atau merah pada matrix'],
                ['proker.matrix.export',   'Cetak & Export Matrix Proker',      'Mencetak Matrix Proker (F4) dan mengunduh laporan Excel'],
                ['proker.program.view',    'Lihat Daftar Program Kerja',        'Melihat daftar program kerja staff & atasan langsung'],
                ['proker.program.create',  'Input Program Kerja Baru',          'Menambahkan program kerja baru untuk diri sendiri maupun bawahan'],
                ['proker.program.update',  'Edit Program Kerja',                'Mengubah rincian target, jadwal & penanggung jawab program kerja'],
                ['proker.program.delete',  'Hapus Program Kerja',               'Menghapus program kerja dari daftar & matrix'],
                ['proker.program.approve', 'Verifikasi & Evaluasi Proker',      'Memverifikasi keterlaksanaan program kerja oleh Atasan Langsung/Admin'],
            ],

            // 12. Persuratan Yayasan
            'persuratan-yayasan' => [
                ['persuratan_yayasan.dashboard',        'Dashboard Persuratan Yayasan',   'Melihat statistik total arsip surat masuk, keluar & antrean approval Yayasan'],
                ['persuratan_yayasan.masuk.view',       'Lihat Surat Masuk Yayasan',      'Melihat daftar, detail & lampiran surat masuk Yayasan'],
                ['persuratan_yayasan.masuk.create',     'Input Surat Masuk Yayasan',      'Mencatat dan mengunggah berkas surat masuk Yayasan baru'],
                ['persuratan_yayasan.masuk.update',     'Edit Surat Masuk & Disposisi',   'Mengubah data surat masuk & mengisi catatan disposisi'],
                ['persuratan_yayasan.masuk.delete',     'Hapus Surat Masuk Yayasan',      'Menghapus data arsip surat masuk Yayasan'],
                ['persuratan_yayasan.masuk.approve',    'Verifikasi & Disposisi Masuk',   'Memverifikasi dan mengesahkan disposisi surat masuk Yayasan'],
                ['persuratan_yayasan.keluar.view',      'Lihat Surat Keluar Yayasan',     'Melihat daftar dan pratinjau surat keluar Yayasan'],
                ['persuratan_yayasan.keluar.create',    'Buat Surat Keluar Yayasan',      'Membuat draf & menerbitkan nomor urut surat keluar Yayasan'],
                ['persuratan_yayasan.keluar.update',    'Edit Surat Keluar Yayasan',      'Mengubah isi, tujuan & lampiran surat keluar Yayasan'],
                ['persuratan_yayasan.keluar.delete',    'Hapus Surat Keluar Yayasan',     'Menghapus surat keluar Yayasan'],
                ['persuratan_yayasan.keluar.approve',   'Verifikasi & Approve Surat Keluar','Menyetujui, menandatangani & mengesahkan surat keluar Yayasan'],
                ['persuratan_yayasan.keluar.export',    'Cetak Surat Keluar Yayasan',     'Mencetak surat keluar resmi ber-KOP Yayasan'],
                ['persuratan_yayasan.template.view',    'Lihat Template Surat Yayasan',   'Melihat daftar template surat resmi Yayasan'],
                ['persuratan_yayasan.template.create',  'Tambah Template Surat Yayasan',  'Membuat template surat Yayasan baru'],
                ['persuratan_yayasan.template.update',  'Edit Template Surat Yayasan',    'Mengubah isi template surat Yayasan'],
                ['persuratan_yayasan.template.delete',  'Hapus Template Surat Yayasan',   'Menghapus template surat Yayasan'],
                ['persuratan_yayasan.data.view',        'Lihat Arsip Data Surat Yayasan', 'Melihat direktori arsip & pencarian surat Yayasan'],
                ['persuratan_yayasan.data.export',      'Ekspor Buku Agenda Surat',       'Mencetak/mengekspor buku agenda arsip surat Yayasan'],
                ['persuratan_yayasan.pengaturan.view',  'Lihat Pengaturan Persuratan',    'Melihat konfigurasi KOP, jenis & kode surat Yayasan'],
                ['persuratan_yayasan.pengaturan.update','Ubah Pengaturan KOP & Kode Surat','Mengubah KOP surat, penandatangan, jenis & kode nomor Yayasan'],
            ],

            // 13. Persuratan Sekolah
            'persuratan-sekolah' => [
                ['persuratan_sekolah.dashboard',        'Dashboard Persuratan Sekolah',   'Melihat statistik total arsip surat masuk, keluar & antrean approval Sekolah'],
                ['persuratan_sekolah.masuk.view',       'Lihat Surat Masuk Sekolah',      'Melihat daftar, detail & lampiran surat masuk unit sekolah'],
                ['persuratan_sekolah.masuk.create',     'Input Surat Masuk Sekolah',      'Mencatat dan mengunggah berkas surat masuk unit sekolah'],
                ['persuratan_sekolah.masuk.update',     'Edit Surat Masuk & Disposisi',   'Mengubah data surat masuk & mengisi catatan disposisi'],
                ['persuratan_sekolah.masuk.delete',     'Hapus Surat Masuk Sekolah',      'Menghapus data arsip surat masuk sekolah'],
                ['persuratan_sekolah.masuk.approve',    'Verifikasi & Disposisi Masuk',   'Memverifikasi dan mengesahkan disposisi surat masuk sekolah'],
                ['persuratan_sekolah.keluar.view',      'Lihat Surat Keluar Sekolah',     'Melihat daftar dan pratinjau surat keluar unit sekolah'],
                ['persuratan_sekolah.keluar.create',    'Buat Surat Keluar Sekolah',      'Membuat draf & menerbitkan nomor urut surat keluar sekolah'],
                ['persuratan_sekolah.keluar.update',    'Edit Surat Keluar Sekolah',      'Mengubah isi, tujuan & lampiran surat keluar sekolah'],
                ['persuratan_sekolah.keluar.delete',    'Hapus Surat Keluar Sekolah',     'Menghapus surat keluar sekolah'],
                ['persuratan_sekolah.keluar.approve',   'Verifikasi & Approve Surat Keluar','Menyetujui, menandatangani & mengesahkan surat keluar sekolah (Kepsek/Admin)'],
                ['persuratan_sekolah.keluar.export',    'Cetak Surat Keluar Sekolah',     'Mencetak surat keluar resmi ber-KOP unit sekolah'],
                ['persuratan_sekolah.template.view',    'Lihat Template Surat Sekolah',   'Melihat daftar template surat resmi sekolah'],
                ['persuratan_sekolah.template.create',  'Tambah Template Surat Sekolah',  'Membuat template surat sekolah baru'],
                ['persuratan_sekolah.template.update',  'Edit Template Surat Sekolah',    'Mengubah isi template surat sekolah'],
                ['persuratan_sekolah.template.delete',  'Hapus Template Surat Sekolah',   'Menghapus template surat sekolah'],
                ['persuratan_sekolah.data.view',        'Lihat Arsip Data Surat Sekolah', 'Melihat direktori arsip & pencarian surat sekolah'],
                ['persuratan_sekolah.data.export',      'Ekspor Buku Agenda Surat',       'Mencetak/mengekspor buku agenda arsip surat sekolah'],
                ['persuratan_sekolah.pengaturan.view',  'Lihat Pengaturan Persuratan',    'Melihat konfigurasi KOP unit (PAUD/SD/SMP/SMA), jenis & kode surat'],
                ['persuratan_sekolah.pengaturan.update','Ubah Pengaturan KOP & Kode Surat','Mengubah KOP unit sekolah, penandatangan, jenis & kode surat'],
            ],

            // 14. Kelola Keterlambatan Siswa
            'kelola-keterlambatan-siswa' => [
                ['keterlambatan_siswa.dashboard',     'Dashboard Keterlambatan Siswa',       'Melihat ringkasan harian, peringatan ≥3x terlambat & grafik'],
                ['keterlambatan_siswa.data.view',     'Lihat Data Keterlambatan',            'Melihat riwayat catatan keterlambatan siswa (Web & Portal Guru)'],
                ['keterlambatan_siswa.data.create',   'Catat Keterlambatan Siswa',           'Menginput pencatatan keterlambatan siswa baru'],
                ['keterlambatan_siswa.data.update',   'Edit & Tindak Lanjut Pembinaan',      'Memperbarui keterangan, status pembinaan & tindak lanjut'],
                ['keterlambatan_siswa.data.delete',   'Hapus Data Keterlambatan',            'Menghapus catatan keterlambatan siswa'],
                ['keterlambatan_siswa.data.approve',  'Verifikasi Pembinaan & Panggilan Ortu','Memverifikasi tindak lanjut pembinaan & surat panggilan orang tua'],
                ['keterlambatan_siswa.rekap.view',    'Lihat Rekap & Ranking Siswa',         'Melihat rekap bulanan, ranking keterlambatan & grafik persentase'],
                ['keterlambatan_siswa.rekap.export',  'Cetak Laporan F4 & Export Excel',     'Mencetak laporan bulanan per kelas F4 & export Excel'],
            ],

            // 15. Kelola Pelanggaran Siswa
            'kelola-pelanggaran-siswa' => [
                ['pelanggaran_siswa.dashboard',       'Dashboard & Statistik Pelanggaran',    'Melihat statistik & sebaran kategori pelanggaran siswa'],
                ['pelanggaran_siswa.riwayat.view',    'Lihat Riwayat Pelanggaran',            'Melihat daftar catatan pelanggaran tata tertib siswa'],
                ['pelanggaran_siswa.riwayat.create',  'Catat Pelanggaran Siswa',              'Menginput pelanggaran siswa baru beserta poin'],
                ['pelanggaran_siswa.riwayat.update',  'Edit & Tindak Lanjut Pelanggaran',     'Memperbarui sanksi, pembinaan & catatan pelanggaran'],
                ['pelanggaran_siswa.riwayat.delete',  'Hapus Catatan Pelanggaran',            'Menghapus catatan pelanggaran siswa'],
                ['pelanggaran_siswa.riwayat.approve', 'Verifikasi Pembinaan & Sanksi',        'Memverifikasi penyelesaian pembinaan & tindak lanjut pelanggaran'],
                ['pelanggaran_siswa.rekap.view',      'Lihat Rekap & Poin Siswa',             'Melihat akumulasi poin kedisiplinan per siswa & kelas'],
                ['pelanggaran_siswa.rekap.export',    'Cetak & Export Laporan Pelanggaran',   'Mencetak laporan resmi & export Excel pelanggaran siswa'],
            ],

            // 16. Kelola Buku Angkatan Siswa
            'kelola-buku-angkatan-siswa' => [
                ['buku_angkatan.dashboard',         'Dashboard Buku Angkatan',         'Melihat direktori & ringkasan jumlah peserta didik per satuan pendidikan'],
                ['buku_angkatan.biodata.view',      'Lihat Biodata (2 Lembar + Foto)', 'Melihat biodata lengkap 2 lembar & foto resmi siswa'],
                ['buku_angkatan.biodata.create',    'Tambah Data Buku Angkatan',       'Menambahkan data pelengkap buku angkatan siswa'],
                ['buku_angkatan.biodata.update',    'Edit Biodata & Foto Angkatan',    'Memperbarui biodata pelengkap & pas foto buku angkatan'],
                ['buku_angkatan.biodata.delete',    'Hapus Data Buku Angkatan',        'Menghapus data pelengkap buku angkatan siswa'],
                ['buku_angkatan.pendidikan.view',   'Lihat Riwayat Kelas & Wali',      'Melihat rekam jejak kelas & wali kelas siswa setiap tahun ajaran'],
                ['buku_angkatan.pendidikan.update', 'Edit Riwayat Pendidikan Siswa',   'Memperbarui catatan riwayat kelas & wali kelas siswa'],
                ['buku_angkatan.nilai.view',        'Lihat Rekap Nilai & Prestasi',    'Melihat rekap nilai per mata pelajaran & prestasi siswa'],
                ['buku_angkatan.nilai.export',      'Cetak 4 Lembar Resmi',            'Mencetak buku angkatan 4 lembar resmi siswa'],
            ],

            // 17. Kelola Ujian
            'kelola-ujian' => [
                ['ujian.dashboard',             'Dashboard Kelola Ujian',          'Melihat statistik sesi ujian aktif, peserta & ujian Qur\'an'],
                ['ujian.grup.view',             'Lihat Grup Ujian',                'Melihat daftar grup ujian (Ujian Sekolah, Qur\'an, STS/SAS)'],
                ['ujian.grup.create',           'Buat Grup Ujian Baru',            'Membuat wadah grup ujian baru beserta unit & periode'],
                ['ujian.grup.update',           'Edit Grup Ujian',                 'Mengubah detail & status grup ujian'],
                ['ujian.grup.delete',           'Hapus Grup Ujian',                'Menghapus grup ujian'],
                ['ujian.sesi.view',             'Lihat Daftar Ujian & Peserta',    'Melihat daftar sesi ujian, link portal siswa & token akses'],
                ['ujian.sesi.create',           'Buat Ujian & Sinkron Peserta',    'Membuat sesi ujian baru (CBT/Link/Qur\'an) & sinkron peserta'],
                ['ujian.sesi.update',           'Edit Ujian, Token & Penilai',     'Mengubah pengaturan ujian, refresh token & memilih penilai Qur\'an'],
                ['ujian.sesi.delete',           'Hapus Sesi Ujian',                'Menghapus sesi ujian beserta soalnya'],
                ['ujian.sesi.reset',            'Reset Password & Login Peserta',  'Mereset password siswa & membuka kunci sesi login ujian peserta'],
                ['ujian.penilai_quran.view',    'Lihat Penilaian Ujian Qur\'an',   'Melihat daftar peserta ujian Qur\'an yang ditugaskan'],
                ['ujian.penilai_quran.create',  'Input Nilai Ujian Qur\'an',       'Menginput skor penilaian tahfidz/tahsin/tajwid peserta ujian Qur\'an'],
                ['ujian.penilai_quran.update',  'Edit Nilai Ujian Qur\'an',        'Memperbarui nilai & catatan penguji ujian Qur\'an'],
                ['ujian.penilai_quran.approve', 'Verifikasi & Pengesahan Nilai Qur\'an', 'Memverifikasi dan mengesahkan hasil penilaian ujian Qur\'an'],
                ['ujian.nilai.view',            'Lihat Data & Rekap Nilai Ujian',  'Melihat rekap hasil ujian seluruh peserta'],
                ['ujian.nilai.update',          'Koreksi Nilai Ujian',             'Mengoreksi nilai peserta ujian secara manual'],
                ['ujian.nilai.approve',         'Verifikasi & Publikasi Nilai',    'Memverifikasi dan mengesahkan nilai akhir ujian'],
                ['ujian.nilai.export',          'Cetak Kartu Peserta & Export Nilai','Mencetak kartu peserta ujian & mengunduh rekap nilai Excel'],
            ],

            // 18. Kelola Raport
            'kelola-raport' => [
                ['raport.dashboard',         'Dashboard Raport',                  'Melihat ringkasan progres pengisian & pengesahan raport'],
                ['raport.data.view',         'Lihat Leger & Raport Siswa',        'Melihat leger nilai dan pratinjau raport siswa'],
                ['raport.data.create',       'Generate Raport Semester',          'Men-generate draf raport siswa per kelas/semester'],
                ['raport.data.update',       'Edit Catatan & Deskripsi Raport',   'Mengedit catatan wali kelas, sikap & capaian kompetensi'],
                ['raport.data.delete',       'Hapus Draf Raport',                 'Menghapus draf raport yang belum disahkan'],
                ['raport.data.export',       'Cetak & Export Raport',             'Mencetak lembaran raport resmi & mengekspor leger'],
                ['raport.pengesahan.view',   'Lihat Antrean Pengesahan Raport',   'Melihat daftar raport yang menunggu verifikasi/pengesahan'],
                ['raport.pengesahan.approve','Verifikasi & Pengesahan Raport',    'Wewenang resmi mengesahkan raport oleh Kepala Sekolah/Waka'],
            ],

            // 19. Pusat Notifikasi
            'pusat-notifikasi' => [
                ['notifikasi.dashboard',     'Dashboard Pusat Notifikasi',        'Melihat statistik pengiriman notifikasi Web, Push & WhatsApp'],
                ['notifikasi.pesan.view',    'Lihat Daftar & Riwayat Notifikasi', 'Melihat seluruh pengumuman & riwayat log notifikasi'],
                ['notifikasi.pesan.create',  'Buat Pengumuman / Notifikasi',      'Membuat draf pengumuman & target penerima notifikasi'],
                ['notifikasi.pesan.update',  'Edit Pengumuman / Notifikasi',      'Mengedit isi, prioritas & target pengumuman'],
                ['notifikasi.pesan.delete',  'Hapus Pengumuman / Notifikasi',     'Menghapus pengumuman atau riwayat notifikasi'],
                ['notifikasi.pesan.send',    'Kirim Broadcast Push & WA',         'Menjalankan pengiriman notifikasi ke lonceng, Push & WhatsApp'],
            ],

            // 20. Tambahan verifikasi pada Pembayaran Siswa (Surat Tagihan & Panggilan)
            'pembayaran-siswa' => [
                ['pembayaran_siswa.surat.approve', 'Verifikasi & Pengesahan Surat Tagihan', 'Memverifikasi dan mengesahkan surat tagihan & surat panggilan orang tua'],
            ],
        ];

        $stmtCheck    = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` = ? LIMIT 1");
        $stmtInsert   = $pdo->prepare("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`) VALUES (?, ?, ?, ?)");
        $stmtUpdate   = $pdo->prepare("UPDATE `permissions` SET `module_id` = ?, `name` = ?, `description` = ? WHERE `id` = ?");
        $hasMp        = self::hasTable($pdo, 'module_permissions');
        $stmtCheckMp  = $hasMp ? $pdo->prepare("SELECT 1 FROM `module_permissions` WHERE `module_id` = ? AND `permission_id` = ? LIMIT 1") : null;
        $stmtInsertMp = $hasMp ? $pdo->prepare("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)") : null;

        $newSlugToId = [];
        foreach ($granularDefs as $modSlug => $perms) {
            if (!isset($modMap[$modSlug])) {
                continue;
            }
            $modId = $modMap[$modSlug];
            foreach ($perms as [$slug, $name, $desc]) {
                $stmtCheck->execute([$slug]);
                $permId = $stmtCheck->fetchColumn();
                if ($permId) {
                    $stmtUpdate->execute([$modId, $name, $desc, $permId]);
                } else {
                    $stmtInsert->execute([$modId, $name, $slug, $desc]);
                    $permId = $pdo->lastInsertId();
                }
                $permId = (int)$permId;
                $newSlugToId[$slug] = $permId;

                if ($hasMp && $permId > 0) {
                    $stmtCheckMp->execute([$modId, $permId]);
                    if (!$stmtCheckMp->fetchColumn()) {
                        $stmtInsertMp->execute([$modId, $permId]);
                    }
                }
            }
        }

        // Migrasi role_permissions dari izin 2-part lama ke izin granular 3-part agar peran existing tidak kehilangan akses
        $legacyMigrationMap = [
            // Absen Pegawai
            'absen_pegawai.view'    => ['absen_pegawai.dashboard', 'absen_pegawai.pegawai.view', 'absen_pegawai.rekap.view', 'absen_pegawai.perbaikan.view', 'absen_pegawai.unit.view', 'absen_pegawai.pengaturan.view', 'absen_pegawai.libur.view'],
            'absen_pegawai.create'  => ['absen_pegawai.rekap.create', 'absen_pegawai.perbaikan.create', 'absen_pegawai.libur.create'],
            'absen_pegawai.update'  => ['absen_pegawai.pegawai.update', 'absen_pegawai.rekap.update', 'absen_pegawai.unit.update', 'absen_pegawai.pengaturan.update', 'absen_pegawai.libur.update'],
            'absen_pegawai.delete'  => ['absen_pegawai.rekap.delete', 'absen_pegawai.libur.delete'],
            'absen_pegawai.approve' => ['absen_pegawai.perbaikan.approve', 'absen_pegawai.rekap.export'],

            // Cuti (upgrade dari partial granular ke full granular)
            'cuti.approve'          => ['cuti.verifikasi.view', 'cuti.verifikasi.approve'],
            'cuti.master.update'    => ['cuti.pegawai.update', 'cuti.jenis.view', 'cuti.jenis.create', 'cuti.jenis.update', 'cuti.jenis.delete', 'cuti.hierarki.view', 'cuti.hierarki.update'],
            'cuti.export'           => ['cuti.pengajuan.export'],
            'cuti.view'             => ['cuti.pegawai.view', 'cuti.pengajuan.view', 'cuti.log.view'],
            'cuti.create'           => ['cuti.pengajuan.create'],
            'cuti.update'           => ['cuti.pengajuan.update'],
            'cuti.delete'           => ['cuti.pengajuan.delete'],

            // Izin Pegawai
            'izin_guru.view'        => ['izin_guru.dashboard', 'izin_guru.pengajuan.view', 'izin_guru.riwayat.view'],
            'izin_guru.create'      => ['izin_guru.pengajuan.create'],
            'izin_guru.update'      => ['izin_guru.pengajuan.update', 'izin_guru.hierarki.view', 'izin_guru.hierarki.update'],
            'izin_guru.delete'      => ['izin_guru.pengajuan.delete'],
            'izin_guru.approve'     => ['izin_guru.verifikasi.view', 'izin_guru.verifikasi.approve'],

            // Ibadah Pegawai
            'ibadah_guru.view'      => ['ibadah_guru.dashboard', 'ibadah_guru.harian.view', 'ibadah_guru.rekap.view', 'ibadah_guru.pengingat.view'],
            'ibadah_guru.create'    => ['ibadah_guru.harian.create'],
            'ibadah_guru.update'    => ['ibadah_guru.harian.update', 'ibadah_guru.pengingat.update', 'ibadah_guru.pengingat.send'],
            'ibadah_guru.delete'    => ['ibadah_guru.harian.delete'],
            'ibadah_guru.approve'   => ['ibadah_guru.rekap.approve', 'ibadah_guru.rekap.export'],

            // BPI Guru
            'bpi_guru.view'         => ['bpi_guru.dashboard', 'bpi_guru.absen.view', 'bpi_guru.upa.view'],
            'bpi_guru.create'       => ['bpi_guru.absen.create', 'bpi_guru.upa.create'],
            'bpi_guru.update'       => ['bpi_guru.absen.update', 'bpi_guru.upa.update', 'bpi_guru.absen.approve'],
            'bpi_guru.delete'       => ['bpi_guru.absen.delete', 'bpi_guru.upa.delete'],
            'bpi_guru.cetak'        => ['bpi_guru.absen.export'],

            // Jurnal Guru
            'jurnal.view'           => ['jurnal.dashboard', 'jurnal.jurnal_saya.view', 'jurnal.data.view', 'jurnal.rekap.view', 'jurnal.matrix.view', 'jurnal.kosong.view'],
            'jurnal.manage'         => ['jurnal.jurnal_saya.create', 'jurnal.data.create', 'jurnal.data.update', 'jurnal.data.approve', 'jurnal.rekap.export'],
            'jurnal.delete'         => ['jurnal.data.delete'],

            // Jurnal Staff
            'jurnal_staff.view'     => ['jurnal_staff.dashboard', 'jurnal_staff.data.view', 'jurnal_staff.jam.view', 'jurnal_staff.tugas.view', 'jurnal_staff.pengingat.view'],
            'jurnal_staff.manage'   => ['jurnal_staff.data.create', 'jurnal_staff.data.update', 'jurnal_staff.data.approve', 'jurnal_staff.data.export', 'jurnal_staff.jam.create', 'jurnal_staff.jam.update', 'jurnal_staff.tugas.create', 'jurnal_staff.tugas.update', 'jurnal_staff.pengingat.update', 'jurnal_staff.pengingat.send'],
            'jurnal_staff.delete'   => ['jurnal_staff.data.delete', 'jurnal_staff.jam.delete', 'jurnal_staff.tugas.delete'],

            // Data KPI
            'kpi.view'              => ['kpi.dashboard', 'kpi.folder.view', 'kpi.data.view', 'kpi.riwayat.view'],
            'kpi.create'            => ['kpi.data.create'],
            'kpi.update'            => ['kpi.data.update'],
            'kpi.delete'            => ['kpi.data.delete'],
            'kpi.folder.manage'     => ['kpi.folder.view', 'kpi.folder.create', 'kpi.folder.update', 'kpi.folder.delete'],
            'kpi.submit'            => ['kpi.data.view', 'kpi.data.create', 'kpi.data.update'],
            'kpi.nilai'             => ['kpi.penilaian.view', 'kpi.penilaian.create', 'kpi.penilaian.update'],
            'kpi.approve'           => ['kpi.penilaian.view', 'kpi.penilaian.approve'],
            'kpi.broadcast'         => ['kpi.data.broadcast'],

            // Qur'an Pegawai
            'quran_pegawai.view'    => ['quran_pegawai.dashboard', 'quran_pegawai.target.view', 'quran_pegawai.grup.view', 'quran_pegawai.data.view', 'quran_pegawai.riwayat.view', 'quran_pegawai.laporan.view'],
            'quran_pegawai.create'  => ['quran_pegawai.target.create', 'quran_pegawai.grup.create', 'quran_pegawai.data.create'],
            'quran_pegawai.update'  => ['quran_pegawai.target.update', 'quran_pegawai.grup.update', 'quran_pegawai.data.update', 'quran_pegawai.data.approve', 'quran_pegawai.laporan.export'],
            'quran_pegawai.delete'  => ['quran_pegawai.target.delete', 'quran_pegawai.grup.delete', 'quran_pegawai.data.delete'],

            // Panitia
            'panitia.view'          => ['panitia.dashboard', 'panitia.daftar.view', 'panitia.absensi.view', 'panitia.template.view', 'panitia.sk.view', 'panitia.sinkron.view'],
            'panitia.create'        => ['panitia.daftar.create', 'panitia.absensi.create', 'panitia.template.create'],
            'panitia.update'        => ['panitia.daftar.update', 'panitia.daftar.approve', 'panitia.absensi.update', 'panitia.absensi.approve', 'panitia.template.update', 'panitia.sk.update', 'panitia.sinkron.update', 'panitia.sinkron.approve'],
            'panitia.delete'        => ['panitia.daftar.delete', 'panitia.template.delete'],
            'panitia.cetak'         => ['panitia.sk.export'],

            // Proker Support System
            'proker.view'           => ['proker.dashboard', 'proker.matrix.view', 'proker.program.view'],
            'proker.create'         => ['proker.program.create'],
            'proker.update'         => ['proker.matrix.update', 'proker.program.update', 'proker.program.approve'],
            'proker.delete'         => ['proker.program.delete'],
            'proker.export'         => ['proker.matrix.export'],

            // Persuratan Yayasan
            'persuratan_yayasan.view'   => ['persuratan_yayasan.dashboard', 'persuratan_yayasan.masuk.view', 'persuratan_yayasan.keluar.view', 'persuratan_yayasan.template.view', 'persuratan_yayasan.data.view', 'persuratan_yayasan.pengaturan.view'],
            'persuratan_yayasan.manage' => ['persuratan_yayasan.masuk.create', 'persuratan_yayasan.masuk.update', 'persuratan_yayasan.masuk.delete', 'persuratan_yayasan.masuk.approve', 'persuratan_yayasan.keluar.create', 'persuratan_yayasan.keluar.update', 'persuratan_yayasan.keluar.delete', 'persuratan_yayasan.keluar.approve', 'persuratan_yayasan.keluar.export', 'persuratan_yayasan.template.create', 'persuratan_yayasan.template.update', 'persuratan_yayasan.template.delete', 'persuratan_yayasan.data.export', 'persuratan_yayasan.pengaturan.update'],

            // Persuratan Sekolah
            'persuratan_sekolah.view'   => ['persuratan_sekolah.dashboard', 'persuratan_sekolah.masuk.view', 'persuratan_sekolah.keluar.view', 'persuratan_sekolah.template.view', 'persuratan_sekolah.data.view', 'persuratan_sekolah.pengaturan.view', 'persuratan_sekolah.keluar.approve'],
            'persuratan_sekolah.manage' => ['persuratan_sekolah.masuk.create', 'persuratan_sekolah.masuk.update', 'persuratan_sekolah.masuk.delete', 'persuratan_sekolah.masuk.approve', 'persuratan_sekolah.keluar.create', 'persuratan_sekolah.keluar.update', 'persuratan_sekolah.keluar.delete', 'persuratan_sekolah.keluar.approve', 'persuratan_sekolah.keluar.export', 'persuratan_sekolah.template.create', 'persuratan_sekolah.template.update', 'persuratan_sekolah.template.delete', 'persuratan_sekolah.data.export', 'persuratan_sekolah.pengaturan.update'],

            // Keterlambatan Siswa
            'keterlambatan_siswa.view'   => ['keterlambatan_siswa.dashboard', 'keterlambatan_siswa.data.view', 'keterlambatan_siswa.rekap.view'],
            'keterlambatan_siswa.create' => ['keterlambatan_siswa.data.create'],
            'keterlambatan_siswa.update' => ['keterlambatan_siswa.data.update', 'keterlambatan_siswa.data.approve'],
            'keterlambatan_siswa.delete' => ['keterlambatan_siswa.data.delete'],
            'keterlambatan_siswa.export' => ['keterlambatan_siswa.rekap.export'],

            // Pelanggaran Siswa
            'pelanggaran_siswa.view'     => ['pelanggaran_siswa.dashboard', 'pelanggaran_siswa.riwayat.view', 'pelanggaran_siswa.rekap.view'],
            'pelanggaran_siswa.create'   => ['pelanggaran_siswa.riwayat.create'],
            'pelanggaran_siswa.update'   => ['pelanggaran_siswa.riwayat.update', 'pelanggaran_siswa.riwayat.approve'],
            'pelanggaran_siswa.delete'   => ['pelanggaran_siswa.riwayat.delete'],
            'pelanggaran_siswa.export'   => ['pelanggaran_siswa.rekap.export'],

            // Buku Angkatan Siswa
            'buku_angkatan.view'         => ['buku_angkatan.dashboard', 'buku_angkatan.biodata.view', 'buku_angkatan.pendidikan.view', 'buku_angkatan.nilai.view'],
            'buku_angkatan.create'       => ['buku_angkatan.biodata.create'],
            'buku_angkatan.update'       => ['buku_angkatan.biodata.update', 'buku_angkatan.pendidikan.update', 'buku_angkatan.nilai.export'],
            'buku_angkatan.delete'       => ['buku_angkatan.biodata.delete'],

            // Kelola Ujian
            'ujian.view'                 => ['ujian.dashboard', 'ujian.grup.view', 'ujian.sesi.view', 'ujian.penilai_quran.view', 'ujian.nilai.view'],
            'ujian.create'               => ['ujian.grup.create', 'ujian.sesi.create'],
            'ujian.update'               => ['ujian.grup.update', 'ujian.sesi.update', 'ujian.sesi.reset', 'ujian.nilai.update', 'ujian.nilai.approve'],
            'ujian.delete'               => ['ujian.grup.delete', 'ujian.sesi.delete'],
            'ujian.nilai'                => ['ujian.penilai_quran.view', 'ujian.penilai_quran.create', 'ujian.penilai_quran.update', 'ujian.penilai_quran.approve', 'ujian.nilai.view'],
            'ujian.cetak'                => ['ujian.nilai.export'],

            // Kelola Raport
            'raport.view'                => ['raport.dashboard', 'raport.data.view'],
            'raport.create'              => ['raport.data.create'],
            'raport.update'              => ['raport.data.update', 'raport.data.export'],
            'raport.delete'              => ['raport.data.delete'],
            'raport.approve'             => ['raport.pengesahan.view', 'raport.pengesahan.approve'],

            // Pusat Notifikasi
            'notifikasi.view'            => ['notifikasi.dashboard', 'notifikasi.pesan.view'],
            'notifikasi.create'          => ['notifikasi.pesan.create'],
            'notifikasi.update'          => ['notifikasi.pesan.update'],
            'notifikasi.delete'          => ['notifikasi.pesan.delete'],
            'notifikasi.send'            => ['notifikasi.pesan.send'],
        ];

        $stmtCheckRp  = $pdo->prepare("SELECT 1 FROM `role_permissions` WHERE `role_id` = ? AND `permission_id` = ? LIMIT 1");
        $stmtInsertRp = $pdo->prepare("INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)");
        $stmtGetRoleIdsByPerm = $pdo->prepare("SELECT rp.role_id FROM `role_permissions` rp JOIN `permissions` p ON rp.permission_id = p.id WHERE p.slug = ?");

        foreach ($legacyMigrationMap as $oldSlug => $targetSlugs) {
            $stmtGetRoleIdsByPerm->execute([$oldSlug]);
            $rIds = $stmtGetRoleIdsByPerm->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rIds as $rId) {
                foreach ($targetSlugs as $ts) {
                    if (isset($newSlugToId[$ts])) {
                        $stmtCheckRp->execute([$rId, $newSlugToId[$ts]]);
                        if (!$stmtCheckRp->fetchColumn()) {
                            $stmtInsertRp->execute([$rId, $newSlugToId[$ts]]);
                        }
                    }
                }
            }
        }

        // Pastikan pemegang cuti.pengajuan.view juga otomatis mendapat cuti.pegawai.view & cuti.log.view
        $extraCopyMap = [
            'cuti.pengajuan.view' => ['cuti.pegawai.view', 'cuti.log.view'],
        ];
        foreach ($extraCopyMap as $srcSlug => $dstSlugs) {
            $stmtGetRoleIdsByPerm->execute([$srcSlug]);
            $rIds = $stmtGetRoleIdsByPerm->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rIds as $rId) {
                foreach ($dstSlugs as $ds) {
                    if (isset($newSlugToId[$ds])) {
                        $stmtCheckRp->execute([$rId, $newSlugToId[$ds]]);
                        if (!$stmtCheckRp->fetchColumn()) {
                            $stmtInsertRp->execute([$rId, $newSlugToId[$ds]]);
                        }
                    }
                }
            }
        }

        // Hapus izin legacy 2-part yang sudah digantikan versi granular
        $obsoleteSlugs = array_keys($legacyMigrationMap);
        if (!empty($obsoleteSlugs)) {
            $placeholders = implode(',', array_fill(0, count($obsoleteSlugs), '?'));
            $stmtOldIds = $pdo->prepare("SELECT id FROM `permissions` WHERE `slug` IN ($placeholders)");
            $stmtOldIds->execute($obsoleteSlugs);
            $oldIds = $stmtOldIds->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($oldIds)) {
                $idPlaceholders = implode(',', array_fill(0, count($oldIds), '?'));
                $pdo->prepare("DELETE FROM `role_permissions` WHERE `permission_id` IN ($idPlaceholders)")->execute($oldIds);
                if ($hasMp) {
                    $pdo->prepare("DELETE FROM `module_permissions` WHERE `permission_id` IN ($idPlaceholders)")->execute($oldIds);
                }
                $pdo->prepare("DELETE FROM `permissions` WHERE `id` IN ($idPlaceholders)")->execute($oldIds);
            }
        }

        // Perbaiki izin yatim yang module_id-nya masih NULL berdasarkan tabel module_permissions
        if ($hasMp) {
            try {
                $pdo->exec("
                    UPDATE `permissions` p
                    INNER JOIN `module_permissions` mp ON mp.permission_id = p.id
                    SET p.module_id = mp.module_id
                    WHERE p.module_id IS NULL OR p.module_id = 0
                ");
            } catch (Throwable $e) {}
        }

        // Pastikan Super Admin & Admin mendapatkan seluruh permission baru
        $stmtRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(`slug`) IN ('super_admin', 'admin', 'super-admin')");
        $adminRoleIds = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);
        foreach ($adminRoleIds as $rId) {
            foreach ($newSlugToId as $pId) {
                $stmtCheckRp->execute([$rId, $pId]);
                if (!$stmtCheckRp->fetchColumn()) {
                    $stmtInsertRp->execute([$rId, $pId]);
                }
            }
        }

        if (class_exists('RBAC')) {
            RBAC::clearCache();
        }
    }
}

// Standalone CLI execution support
if (php_sapi_name() === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    if (!defined('BASE_PATH')) {
        define('BASE_PATH', dirname(__DIR__));
    }
    require_once BASE_PATH . '/config/database.php';
    require_once BASE_PATH . '/core/Database.php';

    echo "=== Menjalankan AutoMigrate (CLI) ===\n";
    $res = AutoMigrate::run(true);
    echo "Selesai!\n";
    echo "Diterapkan: " . count($res['applied']) . "\n";
    echo "Dilewati (Sudah ada): " . count($res['skipped']) . "\n";
    if (!empty($res['errors'])) {
        echo "Error:\n" . print_r($res['errors'], true) . "\n";
    }
}
