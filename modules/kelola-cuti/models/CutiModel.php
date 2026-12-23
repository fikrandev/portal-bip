<?php
/**
 * CutiModel - Model untuk Modul Kelola Cuti Pegawai
 * Portal BIP
 *
 * Fitur:
 * 1. Master Jenis Cuti: Cuti Tahunan (+1/bulan s.d. maks 36) & Cuti Khusus (bisa ditambah/diedit dinamis)
 * 2. Saldo Cuti Seluruh Pegawai: Auto-sinkronisasi semua pegawai aktif + akumulasi bulanan (+1/bulan maks 36)
 * 3. Pengajuan Cuti Pegawai
 * 4. Approval (Setujui / Tolak / Batalkan) + potong/kembalikan saldo otomatis
 * 5. Riwayat Approve & Log Pengurangan / Mutasi Cuti
 */

class CutiModel
{
    private static bool $tablesInitialized = false;
    private static bool $tokenTableChecked = false;
    private static array $deferredWaQueue = [];

    public static function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Pastikan kolom approver_jabatan_id selalu tersedia di tabel hierarki & step (Unconditional Auto-Migration)
     */
    public static function ensureApproverJabatanColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $pdo = self::db()->getConnection();

            // 1. cuti_approval_hierarchy
            try {
                $colsHier = $pdo->query("SHOW COLUMNS FROM `cuti_approval_hierarchy`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('approver_jabatan_id', $colsHier, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `approver_jabatan_id` INT NULL AFTER `approver_role`");
                    } catch (Throwable $e1) {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `approver_jabatan_id` INT NULL");
                    }
                }
                if (!in_array('tipe_step', $colsHier, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `tipe_step` VARCHAR(30) NOT NULL DEFAULT 'Verifikasi' AFTER `step_order`");
                    } catch (Throwable $e2) {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `tipe_step` VARCHAR(30) NOT NULL DEFAULT 'Verifikasi'");
                    }
                }
                if (!in_array('approver_pegawai_id', $colsHier, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `approver_pegawai_id` INT NULL AFTER `approver_jabatan_id`");
                    } catch (Throwable $e3) {
                        $pdo->exec("ALTER TABLE `cuti_approval_hierarchy` ADD COLUMN `approver_pegawai_id` INT NULL");
                    }
                }
            } catch (Throwable $eHier) {}

            // 2. cuti_pengajuan_step
            try {
                $colsStep = $pdo->query("SHOW COLUMNS FROM `cuti_pengajuan_step`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('approver_jabatan_id', $colsStep, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `approver_jabatan_id` INT NULL AFTER `approver_role`");
                    } catch (Throwable $e4) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `approver_jabatan_id` INT NULL");
                    }
                }
                if (!in_array('tipe_step', $colsStep, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `tipe_step` VARCHAR(30) NOT NULL DEFAULT 'Verifikasi' AFTER `step_order`");
                    } catch (Throwable $e5) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `tipe_step` VARCHAR(30) NOT NULL DEFAULT 'Verifikasi'");
                    }
                }
                if (!in_array('approver_pegawai_id', $colsStep, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `approver_pegawai_id` INT NULL AFTER `approver_jabatan_id`");
                    } catch (Throwable $e6) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan_step` ADD COLUMN `approver_pegawai_id` INT NULL");
                    }
                }
            } catch (Throwable $eStep) {}

            // 3. cuti_pengajuan
            try {
                $colsPengajuan = $pdo->query("SHOW COLUMNS FROM `cuti_pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('tanggal_cuti_list', $colsPengajuan, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `tanggal_cuti_list` TEXT NULL AFTER `tanggal_selesai`");
                    } catch (Throwable $e7) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `tanggal_cuti_list` TEXT NULL");
                    }
                }
                if (!in_array('keterangan_tugas', $colsPengajuan, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `keterangan_tugas` TEXT NULL AFTER `pelimpahan_tugas`");
                    } catch (Throwable $e8) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `keterangan_tugas` TEXT NULL");
                    }
                }
                if (!in_array('file_lampiran_2', $colsPengajuan, true)) {
                    try {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `file_lampiran_2` VARCHAR(255) NULL AFTER `file_lampiran`");
                    } catch (Throwable $e9) {
                        $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `file_lampiran_2` VARCHAR(255) NULL");
                    }
                }
            } catch (Throwable $ePeng) {}

            // 4. pegawai_penugasan (atasan_pegawai_id untuk routing Atasan Langsung)
            try {
                $colAtasan = $pdo->query("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'atasan_pegawai_id'")->fetch();
                if (!$colAtasan) {
                    $pdo->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `atasan_pegawai_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `jabatan_id`, ADD INDEX `idx_penugasan_atasan` (`atasan_pegawai_id`)");
                }
            } catch (Throwable $eAtasan) {}
        } catch (Throwable $e) {}
    }

    /**
     * Cek apakah label approver_role merupakan preset dinamis "Atasan Langsung"
     */
    public static function isAtasanLangsungRole(?string $role): bool
    {
        return stripos(trim((string)$role), 'Atasan Langsung') !== false;
    }

    /**
     * Pastikan tabel-tabel cuti sudah tersedia dan tersinkronisasi dengan data pegawai
     */
    public static function init(): void
    {
        if (self::$tablesInitialized) {
            return;
        }
        self::$tablesInitialized = true;

        // Pastikan kolom baru langsung tersedia tanpa terhalang stamp lama
        self::ensureApproverJabatanColumns();

        // Migrasi v1: ubah default tahap 1 Support System dari "Mengetahui" ke "Approval Atasan Langsung"
        if (!class_exists('SecurityHelper') || !SecurityHelper::hasSchemaStamp('cuti_support_atasan_approve', 'v1')) {
            try {
                self::db()->getConnection()->exec("
                    UPDATE `cuti_approval_hierarchy`
                    SET `tipe_step` = 'Approval',
                        `step_nama` = 'Approval Atasan Langsung',
                        `keterangan` = 'Persetujuan tahap 1 oleh Atasan Langsung (otomatis masuk notifikasi lonceng & menu Approve di Mobile GrowOne).'
                    WHERE `jenis_pegawai` = 'Support System'
                      AND `tipe_step` = 'Mengetahui'
                      AND `approver_role` = 'Atasan Langsung'
                      AND `step_nama` = 'Mengetahui Atasan Langsung'
                ");
                if (class_exists('SecurityHelper')) {
                    SecurityHelper::markSchemaStamp('cuti_support_atasan_approve', 'v1');
                }
            } catch (Throwable $e) {
                error_log('CutiModel migrate cuti_support_atasan_approve error: ' . $e->getMessage());
            }
        }

        $stampFile = BASE_PATH . '/storage/logs/.schema_cuti_v8_' . date('Y_m_d') . '.stamp';
        if (file_exists($stampFile)) {
            return;
        }

        $pdo = self::db()->getConnection();

        // Pastikan kolom tanggal_cuti_list, keterangan_tugas, dan file_lampiran_2 tersedia pada cuti_pengajuan
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM `cuti_pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('tanggal_cuti_list', $cols, true)) {
                $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `tanggal_cuti_list` TEXT NULL AFTER `tanggal_selesai`");
            }
            if (!in_array('keterangan_tugas', $cols, true)) {
                $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `keterangan_tugas` TEXT NULL AFTER `pelimpahan_tugas`");
            }
            if (!in_array('file_lampiran_2', $cols, true)) {
                $pdo->exec("ALTER TABLE `cuti_pengajuan` ADD COLUMN `file_lampiran_2` VARCHAR(255) NULL AFTER `file_lampiran`");
            }
        } catch (Throwable $e) {}

        // 1. Tabel Master Jenis Cuti
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_jenis` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `kode` VARCHAR(40) NOT NULL UNIQUE,
                `nama_jenis` VARCHAR(120) NOT NULL,
                `kategori` ENUM('Tahunan', 'Khusus') NOT NULL DEFAULT 'Khusus',
                `kuota_hari` INT NOT NULL DEFAULT 12 COMMENT 'Maks hari per pengajuan / batas maksimal',
                `tambah_per_bulan` INT NOT NULL DEFAULT 0 COMMENT 'Khusus Tahunan: +1 per bulan',
                `maksimal_akumulasi` INT NOT NULL DEFAULT 36 COMMENT 'Khusus Tahunan: maksimal 36 hari',
                `potong_kuota_tahunan` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = potong saldo cuti tahunan, 0 = tidak potong',
                `butuh_lampiran` TINYINT(1) NOT NULL DEFAULT 0,
                `keterangan` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Tabel Saldo Cuti Pegawai
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_saldo_pegawai` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pegawai_id` INT NOT NULL UNIQUE,
                `saldo_tahunan` INT NOT NULL DEFAULT 0,
                `total_didapat` INT NOT NULL DEFAULT 0,
                `total_terpakai_tahunan` INT NOT NULL DEFAULT 0,
                `total_terpakai_khusus` INT NOT NULL DEFAULT 0,
                `periode_terakhir_tambah` VARCHAR(7) NULL COMMENT 'Format YYYY-MM',
                `catatan` VARCHAR(255) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_saldo_pegawai` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Tabel Pengajuan Cuti
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_pengajuan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nomor_pengajuan` VARCHAR(40) NOT NULL UNIQUE,
                `pegawai_id` INT NOT NULL,
                `jenis_cuti_id` INT NOT NULL,
                `kategori_cuti` ENUM('Tahunan', 'Khusus') NOT NULL DEFAULT 'Tahunan',
                `tanggal_mulai` DATE NOT NULL,
                `tanggal_selesai` DATE NOT NULL,
                `tanggal_cuti_list` TEXT NULL COMMENT 'JSON array tanggal pilihan cuti, contoh: [\"2026-11-20\",\"2026-11-24\"]',
                `jumlah_hari` INT NOT NULL DEFAULT 1,
                `alasan` TEXT NOT NULL,
                `pelimpahan_tugas` VARCHAR(191) NULL,
                `alamat_selama_cuti` VARCHAR(255) NULL,
                `kontak_darurat` VARCHAR(100) NULL,
                `file_lampiran` VARCHAR(255) NULL,
                `status` ENUM('Pending', 'Disetujui', 'Ditolak', 'Dibatalkan') NOT NULL DEFAULT 'Pending',
                `potong_saldo` INT NOT NULL DEFAULT 0,
                `approved_by` INT NULL,
                `approved_by_name` VARCHAR(150) NULL,
                `approved_at` DATETIME NULL,
                `catatan_approval` TEXT NULL,
                `created_by` INT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_cuti_pegawai` (`pegawai_id`),
                INDEX `idx_cuti_status` (`status`),
                INDEX `idx_cuti_tanggal` (`tanggal_mulai`, `tanggal_selesai`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 4. Tabel Log Pengurangan & Mutasi Saldo Cuti
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_log` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pegawai_id` INT NOT NULL,
                `pengajuan_id` INT NULL,
                `jenis_mutasi` VARCHAR(50) NOT NULL COMMENT 'Pengurangan Cuti, Tambah Bulanan (+1), Inisialisasi, Penyesuaian Manual, Pengembalian Batal',
                `tipe` ENUM('masuk', 'keluar', 'penyesuaian') NOT NULL DEFAULT 'keluar',
                `perubahan` INT NOT NULL COMMENT 'Negatif untuk pengurangan, Positif untuk penambahan',
                `saldo_sebelum` INT NOT NULL DEFAULT 0,
                `saldo_sesudah` INT NOT NULL DEFAULT 0,
                `periode_bulan` VARCHAR(7) NULL,
                `keterangan` TEXT NOT NULL,
                `created_by` INT NULL,
                `created_by_name` VARCHAR(150) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_log_pegawai` (`pegawai_id`),
                INDEX `idx_log_pengajuan` (`pengajuan_id`),
                INDEX `idx_log_tipe` (`tipe`, `jenis_mutasi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 5. Tabel Hierarki Approval Cuti yang Bisa Di-Custom
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_approval_hierarchy` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `unit` VARCHAR(50) NOT NULL DEFAULT 'Semua' COMMENT 'SD, SMP, SMA, Yayasan, Semua',
                `jenis_pegawai` VARCHAR(50) NOT NULL DEFAULT 'Semua' COMMENT 'Guru, Support System, Semua',
                `step_order` INT NOT NULL DEFAULT 1,
                `step_nama` VARCHAR(120) NOT NULL,
                `approver_role` VARCHAR(100) NULL COMMENT 'Role/Jabatan: Kepala Sekolah, Manajer, Yayasan, HRD, dll',
                `approver_pegawai_id` INT NULL COMMENT 'Spesifik pegawai (opsional)',
                `keterangan` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_hier_scope` (`unit`, `jenis_pegawai`, `step_order`),
                INDEX `idx_hier_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 6. Tabel Tahapan Approval Riil Per Pengajuan Cuti (Tracking Multi-Step)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cuti_pengajuan_step` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `pengajuan_id` INT NOT NULL,
                `step_order` INT NOT NULL DEFAULT 1,
                `step_nama` VARCHAR(120) NOT NULL,
                `approver_role` VARCHAR(100) NULL,
                `approver_pegawai_id` INT NULL,
                `status` ENUM('Pending', 'Disetujui', 'Ditolak', 'Dilewati') NOT NULL DEFAULT 'Pending',
                `approved_by_id` INT NULL,
                `approved_by_name` VARCHAR(150) NULL,
                `approved_at` DATETIME NULL,
                `catatan` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_step_pengajuan` (`pengajuan_id`),
                INDEX `idx_step_status` (`status`, `step_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        self::seedDefaultJenisCuti();
        self::seedDefaultHierarki();
        self::syncAllPegawaiSaldo();
        self::backfillUnsteppedPengajuan();

        if (!is_dir(dirname($stampFile))) {
            @mkdir(dirname($stampFile), 0755, true);
        }
        @file_put_contents($stampFile, (string)time());
    }

    /**
     * Seed data awal Jenis Cuti (Cuti Tahunan + Cuti Khusus default)
     */
    private static function seedDefaultJenisCuti(): void
    {
        $cnt = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_jenis`")['c'] ?? 0);
        if ($cnt > 0) {
            return;
        }

        $defaults = [
            [
                'kode' => 'CT-TAHUNAN',
                'nama_jenis' => 'Cuti Tahunan',
                'kategori' => 'Tahunan',
                'kuota_hari' => 36,
                'tambah_per_bulan' => 1,
                'maksimal_akumulasi' => 36,
                'potong_kuota_tahunan' => 1,
                'butuh_lampiran' => 0,
                'keterangan' => 'Hak cuti tahunan pegawai yang bertambah otomatis +1 hari setiap bulan hingga batas maksimal 36 hari.'
            ],
            [
                'kode' => 'CK-MELAHIRKAN',
                'nama_jenis' => 'Cuti Melahirkan / Bersalin',
                'kategori' => 'Khusus',
                'kuota_hari' => 90,
                'tambah_per_bulan' => 0,
                'maksimal_akumulasi' => 90,
                'potong_kuota_tahunan' => 0,
                'butuh_lampiran' => 1,
                'keterangan' => 'Cuti khusus bagi karyawati/guru perempuan yang melahirkan (maksimal 90 hari kalender) tanpa memotong saldo cuti tahunan.'
            ],
            [
                'kode' => 'CK-MENIKAH',
                'nama_jenis' => 'Cuti Menikah',
                'kategori' => 'Khusus',
                'kuota_hari' => 3,
                'tambah_per_bulan' => 0,
                'maksimal_akumulasi' => 3,
                'potong_kuota_tahunan' => 0,
                'butuh_lampiran' => 1,
                'keterangan' => 'Cuti khusus pernikahan pegawai (maksimal 3 hari kerja) tanpa memotong cuti tahunan.'
            ],
            [
                'kode' => 'CK-SAKIT',
                'nama_jenis' => 'Cuti Sakit (Rawat Inap / Surat Dokter)',
                'kategori' => 'Khusus',
                'kuota_hari' => 14,
                'tambah_per_bulan' => 0,
                'maksimal_akumulasi' => 14,
                'potong_kuota_tahunan' => 0,
                'butuh_lampiran' => 1,
                'keterangan' => 'Cuti khusus sakit dengan surat keterangan dokter / rawat inap.'
            ],
            [
                'kode' => 'CK-DUKA',
                'nama_jenis' => 'Cuti Kedukaan (Keluarga Inti Meninggal)',
                'kategori' => 'Khusus',
                'kuota_hari' => 3,
                'tambah_per_bulan' => 0,
                'maksimal_akumulasi' => 3,
                'potong_kuota_tahunan' => 0,
                'butuh_lampiran' => 0,
                'keterangan' => 'Cuti alasan penting apabila keluarga inti (suami/istri/anak/orang tua/mertua) meninggal dunia.'
            ],
            [
                'kode' => 'CK-IBADAH',
                'nama_jenis' => 'Cuti Ibadah Haji / Umrah',
                'kategori' => 'Khusus',
                'kuota_hari' => 40,
                'tambah_per_bulan' => 0,
                'maksimal_akumulasi' => 40,
                'potong_kuota_tahunan' => 0,
                'butuh_lampiran' => 1,
                'keterangan' => 'Cuti khusus pelaksanaan ibadah Haji atau Umrah sesuai jadwal keberangkatan resmi.'
            ],
        ];

        foreach ($defaults as $d) {
            self::db()->query("
                INSERT IGNORE INTO `cuti_jenis`
                (`kode`, `nama_jenis`, `kategori`, `kuota_hari`, `tambah_per_bulan`, `maksimal_akumulasi`, `potong_kuota_tahunan`, `butuh_lampiran`, `keterangan`, `is_active`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ", [
                $d['kode'],
                $d['nama_jenis'],
                $d['kategori'],
                $d['kuota_hari'],
                $d['tambah_per_bulan'],
                $d['maksimal_akumulasi'],
                $d['potong_kuota_tahunan'],
                $d['butuh_lampiran'],
                $d['keterangan']
            ]);
        }
    }

    /**
     * Seed Data Awal Alur Hierarki Approval Cuti jika masih kosong
     */
    private static function seedDefaultHierarki(): void
    {
        $cnt = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_approval_hierarchy`")['c'] ?? 0);
        if ($cnt > 0) {
            return;
        }

        $findJabatan = function (array $keywords, string $fallbackNama): array {
            foreach ($keywords as $kw) {
                try {
                    $row = self::db()->find(
                        "SELECT id, nama FROM `master_jabatan` WHERE LOWER(nama) LIKE ? ORDER BY id ASC LIMIT 1",
                        ['%' . strtolower($kw) . '%']
                    );
                    if ($row && !empty($row['id'])) {
                        return ['id' => (int)$row['id'], 'nama' => (string)$row['nama']];
                    }
                } catch (Throwable $e) {}
            }
            return ['id' => null, 'nama' => $fallbackNama];
        };

        $jabKepsek = $findJabatan(['kepala sekolah', 'kepsek'], 'Kepala Sekolah');
        $jabHrd    = $findJabatan(['hrd', 'sdm', 'kepegawaian'], 'HRD');
        $jabSekretaris = $findJabatan(['sekretaris yayasan', 'sekertaris yayasan', 'sekretaris'], 'Sekretaris Yayasan');

        $defaults = [
            // Alur Approval untuk Pegawai Guru (Default: Guru -> Kepala Sekolah, dapat dikustomisasi)
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Guru',
                'step_order' => 1,
                'tipe_step' => 'Approval',
                'step_nama' => 'Approval ' . $jabKepsek['nama'],
                'approver_role' => $jabKepsek['nama'],
                'approver_jabatan_id' => $jabKepsek['id'],
                'keterangan' => 'Persetujuan cuti guru oleh Kepala Sekolah unit terkait (ketersediaan guru pengganti & dokumen pendukung).'
            ],
            // Alur Approval untuk Pegawai Support System / Staff (Default 3 Tahap: Approval Atasan Langsung -> Verifikasi HRD -> Approval Sekretaris Yayasan)
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Support System',
                'step_order' => 1,
                'tipe_step' => 'Approval',
                'step_nama' => 'Approval Atasan Langsung',
                'approver_role' => 'Atasan Langsung',
                'approver_jabatan_id' => null,
                'keterangan' => 'Persetujuan tahap 1 oleh Atasan Langsung (otomatis masuk notifikasi lonceng & menu Approve di Mobile GrowOne).'
            ],
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Support System',
                'step_order' => 2,
                'tipe_step' => 'Verifikasi',
                'step_nama' => 'Verifikasi ' . $jabHrd['nama'],
                'approver_role' => $jabHrd['nama'],
                'approver_jabatan_id' => $jabHrd['id'],
                'keterangan' => 'Pemeriksaan kelengkapan pengajuan cuti dan saldo kuota cuti pegawai oleh HRD.'
            ],
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Support System',
                'step_order' => 3,
                'tipe_step' => 'Approval',
                'step_nama' => 'Approval ' . $jabSekretaris['nama'],
                'approver_role' => $jabSekretaris['nama'],
                'approver_jabatan_id' => $jabSekretaris['id'],
                'keterangan' => 'Persetujuan akhir penerbitan izin cuti resmi dan pemotongan saldo kuota cuti tahunan.'
            ]
        ];

        foreach ($defaults as $d) {
            self::db()->query("
                INSERT INTO `cuti_approval_hierarchy`
                (`unit`, `jenis_pegawai`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `keterangan`, `is_active`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ", [
                $d['unit'],
                $d['jenis_pegawai'],
                $d['step_order'],
                $d['tipe_step'] ?? 'Verifikasi',
                $d['step_nama'],
                $d['approver_role'],
                $d['approver_jabatan_id'] ?? null,
                $d['keterangan']
            ]);
        }
    }

    /**
     * Backfill pengajuan cuti yang belum memiliki step di cuti_pengajuan_step
     */
    private static function backfillUnsteppedPengajuan(): void
    {
        try {
            $unstepped = self::db()->findAll("
                SELECT cp.id, cp.pegawai_id, cp.status, cp.approved_by, cp.approved_by_name, cp.approved_at, cp.catatan_approval
                FROM `cuti_pengajuan` cp
                LEFT JOIN `cuti_pengajuan_step` s ON s.pengajuan_id = cp.id
                WHERE s.id IS NULL
            ");
            foreach ($unstepped as $un) {
                self::generatePengajuanSteps((int)$un['id'], (int)$un['pegawai_id'], $un['status'], $un);
            }
        } catch (Throwable $e) {}
    }

    /**
     * Generate step approval untuk sebuah pengajuan cuti berdasarkan alur hierarki custom aktif
     */
    public static function generatePengajuanSteps(int $pengajuanId, int $pegawaiId, string $initialStatus = 'Pending', array $overrideInfo = [], bool $sendNotification = false, bool $deferWebPush = false): void
    {
        self::init();

        // Cari data pegawai (unit tugas, jenis pegawai, serta Atasan Langsung dari SK Penugasan)
        $pegawai = null;
        try {
            $pegawai = self::db()->find("
                SELECT p.unit_tugas, mj.kategori as penugasan_kategori,
                       pp.atasan_pegawai_id, atasan.nama as atasan_nama, atasan.gelar as atasan_gelar
                FROM `pegawai` p
                LEFT JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `pegawai` atasan ON atasan.id = pp.atasan_pegawai_id
                WHERE p.id = ?
                ORDER BY pp.id DESC LIMIT 1
            ", [$pegawaiId]);
        } catch (Throwable $e) {
            $pegawai = self::db()->find("
                SELECT p.unit_tugas, mj.kategori as penugasan_kategori
                FROM `pegawai` p
                LEFT JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE p.id = ? LIMIT 1
            ", [$pegawaiId]);
        }

        $unit = trim((string)($pegawai['unit_tugas'] ?? ''));
        $isSupport = (!empty($pegawai['penugasan_kategori']) && $pegawai['penugasan_kategori'] === 'support_system');
        $jenis = $isSupport ? 'Support System' : 'Guru';

        $atasanPegawaiId = !empty($pegawai['atasan_pegawai_id']) ? (int)$pegawai['atasan_pegawai_id'] : 0;
        if ($atasanPegawaiId <= 0 || $atasanPegawaiId === $pegawaiId) {
            $atasanPegawaiId = 0;
        }
        $atasanNama = '';
        if ($atasanPegawaiId > 0 && !empty($pegawai['atasan_nama'])) {
            $atasanNama = trim((string)$pegawai['atasan_nama'] . (!empty($pegawai['atasan_gelar']) ? ', ' . trim((string)$pegawai['atasan_gelar']) : ''));
        }

        // Cari hierarki yang paling spesifik (Unit + Jenis Pegawai)
        $steps = [];
        if (!empty($unit)) {
            $steps = self::db()->findAll("
                SELECT * FROM `cuti_approval_hierarchy`
                WHERE is_active = 1 AND unit = ? AND jenis_pegawai = ?
                ORDER BY step_order ASC
            ", [$unit, $jenis]);

            if (empty($steps)) {
                $steps = self::db()->findAll("
                    SELECT * FROM `cuti_approval_hierarchy`
                    WHERE is_active = 1 AND unit = ? AND jenis_pegawai = 'Semua'
                    ORDER BY step_order ASC
                ", [$unit]);
            }
        }

        if (empty($steps)) {
            $steps = self::db()->findAll("
                SELECT * FROM `cuti_approval_hierarchy`
                WHERE is_active = 1 AND unit = 'Semua' AND jenis_pegawai = ?
                ORDER BY step_order ASC
            ", [$jenis]);
        }

        if (empty($steps)) {
            $steps = self::db()->findAll("
                SELECT * FROM `cuti_approval_hierarchy`
                WHERE is_active = 1 AND unit = 'Semua' AND jenis_pegawai = 'Semua'
                ORDER BY step_order ASC
            ");
        }

        // Fallback jika database hierarki belum ada rule sama sekali
        if (empty($steps)) {
            $steps = [
                ['step_order' => 1, 'step_nama' => 'Verifikasi Atasan / Kepala Unit', 'approver_role' => 'Kepala Sekolah / Atasan'],
                ['step_order' => 2, 'step_nama' => 'Persetujuan Yayasan / Pimpinan', 'approver_role' => 'Yayasan / Pimpinan']
            ];
        }

        $totalSteps = count($steps);
        $hasActionableStep = false;
        foreach ($steps as $stCheck) {
            $tCheck = !empty($stCheck['tipe_step']) ? trim((string)$stCheck['tipe_step']) : 'Verifikasi';
            if ($tCheck !== 'Mengetahui') {
                $hasActionableStep = true;
                break;
            }
        }

        $firstActionableStep = null;
        $infoStepsToNotify = [];
        $seenActionableYet = false;

        foreach ($steps as $idx => $st) {
            $order = (int)($st['step_order'] ?? ($idx + 1));
            $nama = $st['step_nama'];
            $role = $st['approver_role'] ?? null;
            $appJabId = !empty($st['approver_jabatan_id']) ? (int)$st['approver_jabatan_id'] : null;
            $appPegId = !empty($st['approver_pegawai_id']) ? (int)$st['approver_pegawai_id'] : null;
            $tipeStep = !empty($st['tipe_step']) ? trim((string)$st['tipe_step']) : (($order === $totalSteps) ? 'Approval' : 'Verifikasi');
            $isInfoStep = ($tipeStep === 'Mengetahui');
            $missingAtasanForInfo = false;

            // Resolusi otomatis "Atasan Langsung" dari SK Penugasan pegawai (pegawai_penugasan.atasan_pegawai_id)
            if ($appPegId === null && self::isAtasanLangsungRole($role)) {
                if ($atasanPegawaiId > 0) {
                    $appPegId = $atasanPegawaiId;
                    $appJabId = null;
                    $role = 'Atasan Langsung' . ($atasanNama !== '' ? (' (' . $atasanNama . ')') : '');
                } elseif ($isInfoStep) {
                    $appPegId = null;
                    $appJabId = null;
                    $role = 'Atasan Langsung (Belum diatur di Penugasan)';
                    $missingAtasanForInfo = true;
                } else {
                    // Fallback aman jika pegawai belum diset Atasan Langsung pada SK Penugasan
                    $appPegId = null;
                    $appJabId = null;
                    $role = ($jenis === 'Guru') ? 'Kepala Sekolah' : 'HRD';
                }
            }

            $stepStatus = 'Pending';
            $approvedById = null;
            $approvedByName = null;
            $approvedAt = null;
            $catatan = null;

            if ($initialStatus === 'Disetujui') {
                $stepStatus = 'Disetujui';
                $approvedById = $overrideInfo['approved_by'] ?? null;
                $approvedByName = $overrideInfo['approved_by_name'] ?? 'Penyetuju';
                $approvedAt = $overrideInfo['approved_at'] ?? date('Y-m-d H:i:s');
                $catatan = $overrideInfo['catatan_approval'] ?? 'Disetujui';
            } elseif ($initialStatus === 'Ditolak') {
                // Tandai step terakhir sebagai ditolak
                if ($idx === $totalSteps - 1 || $totalSteps === 1) {
                    $stepStatus = 'Ditolak';
                    $approvedById = $overrideInfo['approved_by'] ?? null;
                    $approvedByName = $overrideInfo['approved_by_name'] ?? 'Penyetuju';
                    $approvedAt = $overrideInfo['approved_at'] ?? date('Y-m-d H:i:s');
                    $catatan = $overrideInfo['catatan_approval'] ?? 'Ditolak';
                }
            } elseif ($isInfoStep && !$seenActionableYet && $hasActionableStep) {
                // Tahap Mengetahui (For Info) di awal alur: otomatis kirim info tanpa memblokir tahap berikutnya
                if ($missingAtasanForInfo) {
                    $stepStatus = 'Dilewati';
                    $approvedByName = 'Sistem';
                    $approvedAt = date('Y-m-d H:i:s');
                    $catatan = 'Atasan langsung belum diatur pada Penugasan Pegawai.';
                } else {
                    $stepStatus = 'Disetujui';
                    $approvedByName = 'Info Terkirim' . ($atasanNama !== '' && self::isAtasanLangsungRole($role) ? (' → ' . $atasanNama) : '');
                    $approvedAt = date('Y-m-d H:i:s');
                    $catatan = 'Terkirim sebagai informasi (Mengetahui / For Info)';
                }
            }

            if (!$isInfoStep) {
                $seenActionableYet = true;
            }

            try {
                self::db()->query("
                    INSERT INTO `cuti_pengajuan_step`
                    (`pengajuan_id`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `approver_pegawai_id`, `status`, `approved_by_id`, `approved_by_name`, `approved_at`, `catatan`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ", [$pengajuanId, $order, $tipeStep, $nama, $role, $appJabId, $appPegId, $stepStatus, $approvedById, $approvedByName, $approvedAt, $catatan]);
            } catch (Throwable $eStepInsert) {
                self::ensureApproverJabatanColumns();
                try {
                    self::db()->query("
                        INSERT INTO `cuti_pengajuan_step`
                        (`pengajuan_id`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `approver_pegawai_id`, `status`, `approved_by_id`, `approved_by_name`, `approved_at`, `catatan`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ", [$pengajuanId, $order, $tipeStep, $nama, $role, $appJabId, $appPegId, $stepStatus, $approvedById, $approvedByName, $approvedAt, $catatan]);
                } catch (Throwable $eStepInsert2) {
                    self::db()->query("
                        INSERT INTO `cuti_pengajuan_step`
                        (`pengajuan_id`, `step_order`, `step_nama`, `approver_role`, `status`, `approved_by_id`, `approved_by_name`, `approved_at`, `catatan`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ", [$pengajuanId, $order, $nama, $role, $stepStatus, $approvedById, $approvedByName, $approvedAt, $catatan]);
                }
            }

            $stepPayload = [
                'step_order'          => $order,
                'tipe_step'           => $tipeStep,
                'step_nama'           => $nama,
                'approver_role'       => $role,
                'approver_jabatan_id' => $appJabId,
                'approver_pegawai_id' => $appPegId,
                'status'              => $stepStatus,
            ];

            if ($isInfoStep && $stepStatus === 'Disetujui' && !$missingAtasanForInfo && $initialStatus === 'Pending') {
                $infoStepsToNotify[] = $stepPayload;
            } elseif ($firstActionableStep === null && $stepStatus === 'Pending') {
                $firstActionableStep = $stepPayload;
            }
        }

        if ($sendNotification && $initialStatus === 'Pending') {
            $sentAny = false;
            foreach ($infoStepsToNotify as $infoStep) {
                self::notifyApproversForStep($pengajuanId, $infoStep, $deferWebPush);
                $sentAny = true;
            }
            if ($firstActionableStep !== null) {
                self::notifyApproversForStep($pengajuanId, $firstActionableStep, $deferWebPush);
                $sentAny = true;
            }
            if (!$sentAny) {
                // Fallback jika hierarki tidak menghasilkan step pending/info agar tetap masuk lonceng Admin
                self::notifyApproversForStep($pengajuanId, [
                    'step_order'    => 1,
                    'tipe_step'     => 'Approve',
                    'step_nama'     => 'Verifikasi Admin',
                    'approver_role' => 'Admin',
                ], $deferWebPush);
            }
        }
    }

    /**
     * Ambil seluruh riwayat tahapan approval untuk 1 pengajuan cuti
     */
    public static function getPengajuanSteps(int $pengajuanId): array
    {
        self::init();
        self::ensureApproverJabatanColumns();
        try {
            return self::db()->findAll("
                SELECT s.*, mj.nama as master_jabatan_nama, mj.kategori as master_jabatan_kategori,
                       ap.nama as approver_pegawai_nama
                FROM `cuti_pengajuan_step` s
                LEFT JOIN `master_jabatan` mj ON mj.id = s.approver_jabatan_id
                LEFT JOIN `pegawai` ap ON ap.id = s.approver_pegawai_id
                WHERE s.`pengajuan_id` = ?
                ORDER BY s.`step_order` ASC, s.`id` ASC
            ", [$pengajuanId]);
        } catch (Throwable $e) {
            try {
                return self::db()->findAll("
                    SELECT s.*, NULL as master_jabatan_nama, NULL as master_jabatan_kategori, NULL as approver_pegawai_nama
                    FROM `cuti_pengajuan_step` s
                    WHERE s.`pengajuan_id` = ?
                    ORDER BY s.`step_order` ASC, s.`id` ASC
                ", [$pengajuanId]);
            } catch (Throwable $e2) {
                return [];
            }
        }
    }

    /**
     * Ambil step pending aktif saat ini untuk pengajuan cuti
     */
    public static function getCurrentPendingStep(int $pengajuanId): ?array
    {
        self::init();
        self::ensureApproverJabatanColumns();
        try {
            return self::db()->find("
                SELECT s.*, mj.nama as master_jabatan_nama, mj.kategori as master_jabatan_kategori,
                       ap.nama as approver_pegawai_nama
                FROM `cuti_pengajuan_step` s
                LEFT JOIN `master_jabatan` mj ON mj.id = s.approver_jabatan_id
                LEFT JOIN `pegawai` ap ON ap.id = s.approver_pegawai_id
                WHERE s.`pengajuan_id` = ? AND s.`status` = 'Pending'
                ORDER BY s.`step_order` ASC LIMIT 1
            ", [$pengajuanId]) ?: null;
        } catch (Throwable $e) {
            try {
                return self::db()->find("
                    SELECT s.*, NULL as master_jabatan_nama, NULL as master_jabatan_kategori, NULL as approver_pegawai_nama
                    FROM `cuti_pengajuan_step` s
                    WHERE s.`pengajuan_id` = ? AND s.`status` = 'Pending'
                    ORDER BY s.`step_order` ASC LIMIT 1
                ", [$pengajuanId]) ?: null;
            } catch (Throwable $e2) {
                return null;
            }
        }
    }

    /**
     * Ambil seluruh data konfigurasi Hierarki Approval Custom
     */
    public static function getAllHierarki(array $filters = []): array
    {
        self::init();
        self::ensureApproverJabatanColumns();

        $where = ["1=1"];
        $params = [];

        if (!empty($filters['unit'])) {
            $where[] = "h.unit = ?";
            $params[] = $filters['unit'];
        }
        if (!empty($filters['jenis_pegawai'])) {
            $where[] = "h.jenis_pegawai = ?";
            $params[] = $filters['jenis_pegawai'];
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $where[] = "h.is_active = ?";
            $params[] = (int)$filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);

        // Coba query lengkap dengan JOIN master_jabatan
        try {
            return self::db()->findAll("
                SELECT h.*, mj.nama as master_jabatan_nama, mj.kategori as master_jabatan_kategori
                FROM `cuti_approval_hierarchy` h
                LEFT JOIN `master_jabatan` mj ON mj.id = h.approver_jabatan_id
                WHERE {$whereSql}
                ORDER BY h.unit ASC, h.jenis_pegawai ASC, h.step_order ASC, h.id ASC
            ", $params);
        } catch (Throwable $e) {
            // Jika kolom approver_jabatan_id belum sempat terbuat, buat sekarang dan query ulang
            try {
                self::ensureApproverJabatanColumns();
                return self::db()->findAll("
                    SELECT h.*, mj.nama as master_jabatan_nama, mj.kategori as master_jabatan_kategori
                    FROM `cuti_approval_hierarchy` h
                    LEFT JOIN `master_jabatan` mj ON mj.id = h.approver_jabatan_id
                    WHERE {$whereSql}
                    ORDER BY h.unit ASC, h.jenis_pegawai ASC, h.step_order ASC, h.id ASC
                ", $params);
            } catch (Throwable $e2) {
                // Fallback query tanpa relasi jika gagal alter
                try {
                    return self::db()->findAll("
                        SELECT h.*, NULL as master_jabatan_nama, NULL as master_jabatan_kategori
                        FROM `cuti_approval_hierarchy` h
                        WHERE {$whereSql}
                        ORDER BY h.unit ASC, h.jenis_pegawai ASC, h.step_order ASC, h.id ASC
                    ", $params);
                } catch (Throwable $e3) {
                    return [];
                }
            }
        }
    }

    /**
     * Simpan / Update 1 Step Hierarki Approval
     */
    public static function saveHierarkiStep(array $data): int
    {
        self::init();
        $id = (int)($data['id'] ?? 0);
        $unit = trim((string)($data['unit'] ?? 'Semua')) ?: 'Semua';
        $jenisPegawai = trim((string)($data['jenis_pegawai'] ?? 'Semua')) ?: 'Semua';
        $stepOrder = max(1, (int)($data['step_order'] ?? 1));
        $tipeStep = (!empty($data['tipe_step']) && in_array($data['tipe_step'], ['Mengetahui', 'Verifikasi', 'Approval'], true)) ? $data['tipe_step'] : 'Verifikasi';
        $stepNama = trim((string)($data['step_nama'] ?? ''));
        $approverMode = trim((string)($data['approver_mode'] ?? ''));
        $approverRole = trim((string)($data['approver_role'] ?? '')) ?: null;
        $rawJabId = $data['approver_jabatan_id'] ?? '';
        $isAtasanSelected = ($jenisPegawai === 'Support System') && (
            $approverMode === 'atasan_langsung'
            || $rawJabId === '__ATASAN__'
            || self::isAtasanLangsungRole($approverRole)
        );
        $approverJabatanId = (!$isAtasanSelected && !empty($rawJabId)) ? (int)$rawJabId : null;
        $approverPegawaiId = (!$isAtasanSelected && !empty($data['approver_pegawai_id'])) ? (int)$data['approver_pegawai_id'] : null;
        if ($isAtasanSelected) {
            $approverRole = 'Atasan Langsung';
            $approverJabatanId = null;
            $approverPegawaiId = null;
        }
        $keterangan = trim((string)($data['keterangan'] ?? '')) ?: null;
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;

        if ($approverJabatanId && empty($approverRole)) {
            $jab = self::db()->find("SELECT nama FROM `master_jabatan` WHERE `id` = ?", [$approverJabatanId]);
            if ($jab) {
                $approverRole = $jab['nama'];
            }
        }

        if (empty($stepNama)) {
            throw new Exception('Nama tahapan approval wajib diisi.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `cuti_approval_hierarchy`
                SET `unit` = ?, `jenis_pegawai` = ?, `step_order` = ?, `tipe_step` = ?, `step_nama` = ?,
                    `approver_role` = ?, `approver_jabatan_id` = ?, `approver_pegawai_id` = ?, `keterangan` = ?, `is_active` = ?
                WHERE `id` = ?
            ", [$unit, $jenisPegawai, $stepOrder, $tipeStep, $stepNama, $approverRole, $approverJabatanId, $approverPegawaiId, $keterangan, $isActive, $id]);
            return $id;
        } else {
            self::db()->query("
                INSERT INTO `cuti_approval_hierarchy`
                (`unit`, `jenis_pegawai`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `approver_pegawai_id`, `keterangan`, `is_active`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [$unit, $jenisPegawai, $stepOrder, $tipeStep, $stepNama, $approverRole, $approverJabatanId, $approverPegawaiId, $keterangan, $isActive]);
            return (int)self::db()->getConnection()->lastInsertId();
        }
    }

    /**
     * Hapus 1 Step Hierarki Approval
     */
    public static function deleteHierarkiStep(int $id): bool
    {
        self::init();
        return (bool)self::db()->query("DELETE FROM `cuti_approval_hierarchy` WHERE `id` = ?", [$id]);
    }

    /**
     * Reset Hierarki Approval ke Template Default
     */
    public static function resetHierarkiDefault(): void
    {
        self::init();
        self::db()->query("DELETE FROM `cuti_approval_hierarchy`");
        self::seedDefaultHierarki();
    }

    /**
     * Parse input tanggal pilihan cuti (bisa JSON array, array PHP, atau string koma)
     * Mengembalikan array tanggal valid yang terurut kronologis unik: ['2026-11-20', '2026-11-24']
     */
    public static function parseTanggalPilihan($raw): array
    {
        if (empty($raw)) {
            return [];
        }
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ((str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) || (str_starts_with($trimmed, '\"[') && str_ends_with($trimmed, ']\"'))) {
                $decoded = json_decode(stripslashes($trimmed), true);
                if (is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $raw = explode(',', $trimmed);
                }
            } else {
                $raw = explode(',', $trimmed);
            }
        }
        if (!is_array($raw)) {
            return [];
        }

        $dates = [];
        foreach ($raw as $d) {
            $d = trim((string)$d);
            // Bersihkan kutip ganda/spasi
            $d = trim($d, " '\"\t\n\r\0\x0B");
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                $dates[] = $d;
            }
        }
        $dates = array_unique($dates);
        sort($dates);
        return array_values($dates);
    }

    /**
     * Format tampilan tanggal cuti untuk tabel riwayat, surat cuti, dan mobile card
     * Menampilkan per tanggal (bila ada jeda hari libur) atau format ringkas "dd/mm/yyyy s.d. dd/mm/yyyy" bila berurutan
     */
    public static function formatTanggalCutiDisplay(array $row, string $dateFormat = 'd/m/Y'): string
    {
        $list = self::parseTanggalPilihan($row['tanggal_cuti_list'] ?? null);
        if (!empty($list)) {
            if (count($list) === 1) {
                return date($dateFormat, strtotime($list[0]));
            }
            // Cek apakah tanggal berurutan tanpa jeda
            $isContinuous = true;
            for ($i = 0; $i < count($list) - 1; $i++) {
                $nextDay = date('Y-m-d', strtotime($list[$i] . ' +1 day'));
                if ($nextDay !== $list[$i + 1]) {
                    $isContinuous = false;
                    break;
                }
            }
            if ($isContinuous) {
                return date($dateFormat, strtotime($list[0])) . ' s.d. ' . date($dateFormat, strtotime(end($list)));
            }

            // Jika ada jeda libur: tampilkan tanggal-tanggal pilihan
            $formatted = array_map(function($d) use ($dateFormat) {
                return date($dateFormat, strtotime($d));
            }, $list);
            return implode(', ', $formatted);
        }

        $m = !empty($row['tanggal_mulai']) ? date($dateFormat, strtotime($row['tanggal_mulai'])) : '-';
        $s = !empty($row['tanggal_selesai']) ? date($dateFormat, strtotime($row['tanggal_selesai'])) : '-';
        if ($m === $s || empty($row['tanggal_selesai'])) {
            return $m;
        }
        return $m . ' s.d. ' . $s;
    }

    /**
     * Ambil konfigurasi Cuti Tahunan (penambahan per bulan & batas maksimal)
     */
    public static function getConfigTahunan(): array
    {
        $row = self::db()->find("SELECT * FROM `cuti_jenis` WHERE `kategori` = 'Tahunan' ORDER BY id ASC LIMIT 1");
        if (!$row) {
            return [
                'id' => 1,
                'tambah_per_bulan' => 1,
                'maksimal_akumulasi' => 36,
                'kuota_hari' => 36
            ];
        }
        return [
            'id' => (int)$row['id'],
            'tambah_per_bulan' => max(1, (int)($row['tambah_per_bulan'] ?: 1)),
            'maksimal_akumulasi' => max(1, (int)($row['maksimal_akumulasi'] ?: 36)),
            'kuota_hari' => max(1, (int)($row['kuota_hari'] ?: 36)),
            'nama_jenis' => $row['nama_jenis'],
            'keterangan' => $row['keterangan']
        ];
    }

    /**
     * Sinkronisasi seluruh pegawai aktif ke tabel cuti_saldo_pegawai
     * serta proses akumulasi otomatis +1 setiap pergantian bulan hingga maksimal 36 hari.
     */
    public static function syncAllPegawaiSaldo(): void
    {
        $cfg = self::getConfigTahunan();
        $addPerMonth = $cfg['tambah_per_bulan']; // 1
        $maxCap = $cfg['maksimal_akumulasi'];    // 36
        $currentPeriod = date('Y-m');

        // 1. Cari pegawai aktif yang belum punya record di cuti_saldo_pegawai
        $missingPegawai = self::db()->findAll("
            SELECT p.id, p.nama, p.tanggal_masuk, p.tmt
            FROM `pegawai` p
            LEFT JOIN `cuti_saldo_pegawai` s ON s.pegawai_id = p.id
            WHERE p.is_active = 1 AND s.id IS NULL
        ");

        foreach ($missingPegawai as $mp) {
            // Hitung saldo awal berdasarkan bulan berjalan di tahun ini (atau minimal 1 hari untuk bulan aktif, maks 36)
            // Jika ada tanggal_masuk / tmt, hitung selisih bulan kerja (dibatasi maksimal $maxCap = 36)
            $initialSaldo = (int)date('n'); // Default: jumlah bulan berjalan di tahun ini (misal bulan ke-11 = 11 hari)
            $tglMasuk = !empty($mp['tanggal_masuk']) ? $mp['tanggal_masuk'] : (!empty($mp['tmt']) ? $mp['tmt'] : null);
            if (!empty($tglMasuk)) {
                try {
                    $d1 = new DateTime($tglMasuk);
                    $d2 = new DateTime();
                    if ($d1 <= $d2) {
                        $diff = $d1->diff($d2);
                        $monthsWorked = ($diff->y * 12) + $diff->m + 1;
                        $initialSaldo = min($maxCap, max(1, $monthsWorked * $addPerMonth));
                    } else {
                        $initialSaldo = $addPerMonth;
                    }
                } catch (Throwable $e) {
                    $initialSaldo = min($maxCap, max(1, $initialSaldo));
                }
            } else {
                $initialSaldo = min($maxCap, max(1, $initialSaldo));
            }

            self::db()->query("
                INSERT IGNORE INTO `cuti_saldo_pegawai`
                (`pegawai_id`, `saldo_tahunan`, `total_didapat`, `total_terpakai_tahunan`, `total_terpakai_khusus`, `periode_terakhir_tambah`, `catatan`)
                VALUES (?, ?, ?, 0, 0, ?, 'Inisialisasi otomatis saldo cuti tahunan')
            ", [(int)$mp['id'], $initialSaldo, $initialSaldo, $currentPeriod]);

            self::db()->query("
                INSERT INTO `cuti_log`
                (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by_name`)
                VALUES (?, NULL, 'Inisialisasi Saldo', 'masuk', ?, 0, ?, ?, ?, 'Sistem Otomatis')
            ", [
                (int)$mp['id'],
                $initialSaldo,
                $initialSaldo,
                $currentPeriod,
                "Inisialisasi kuota Cuti Tahunan (+{$addPerMonth}/bulan, maks {$maxCap} hari)"
            ]);
        }

        // 2. Cek pegawai yang periode_terakhir_tambah-nya belum bulan ini (otomatis tambah +1 per bulan s.d. maks 36)
        $outdatedRows = self::db()->findAll("
            SELECT s.*, p.nama
            FROM `cuti_saldo_pegawai` s
            JOIN `pegawai` p ON p.id = s.pegawai_id
            WHERE p.is_active = 1
              AND (s.periode_terakhir_tambah IS NULL OR s.periode_terakhir_tambah < ?)
        ", [$currentPeriod]);

        foreach ($outdatedRows as $row) {
            $lastPeriod = $row['periode_terakhir_tambah'];
            $monthsDiff = 1;
            if (!empty($lastPeriod) && preg_match('/^\d{4}-\d{2}$/', $lastPeriod)) {
                try {
                    $dLast = new DateTime($lastPeriod . '-01');
                    $dCurr = new DateTime($currentPeriod . '-01');
                    if ($dLast < $dCurr) {
                        $diff = $dLast->diff($dCurr);
                        $monthsDiff = max(1, ($diff->y * 12) + $diff->m);
                    } else {
                        $monthsDiff = 0;
                    }
                } catch (Throwable $e) {
                    $monthsDiff = 1;
                }
            }

            if ($monthsDiff > 0) {
                $saldoLama = (int)$row['saldo_tahunan'];
                $tambahan = $monthsDiff * $addPerMonth;
                $saldoBaru = min($maxCap, $saldoLama + $tambahan);
                $actualAdded = max(0, $saldoBaru - $saldoLama);

                self::db()->query("
                    UPDATE `cuti_saldo_pegawai`
                    SET `saldo_tahunan` = ?,
                        `total_didapat` = `total_didapat` + ?,
                        `periode_terakhir_tambah` = ?
                    WHERE `id` = ?
                ", [$saldoBaru, $actualAdded, $currentPeriod, (int)$row['id']]);

                if ($actualAdded > 0) {
                    self::db()->query("
                        INSERT INTO `cuti_log`
                        (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by_name`)
                        VALUES (?, NULL, 'Tambah Bulanan (+1)', 'masuk', ?, ?, ?, ?, ?, 'Sistem Otomatis')
                    ", [
                        (int)$row['pegawai_id'],
                        $actualAdded,
                        $saldoLama,
                        $saldoBaru,
                        $currentPeriod,
                        "Penambahan otomatis kuota Cuti Tahunan periode {$currentPeriod} (+{$actualAdded} hari, maks {$maxCap} hari)"
                    ]);
                }
            }
        }
    }

    /**
     * Trigger tambah kuota bulanan (+1) secara manual oleh Admin (dibatasi maksimal 36)
     */
    public static function triggerTambahBulananManual(?int $adminId = null, string $adminName = 'Admin'): int
    {
        self::init();
        $cfg = self::getConfigTahunan();
        $addPerMonth = $cfg['tambah_per_bulan'];
        $maxCap = $cfg['maksimal_akumulasi'];
        $currentPeriod = date('Y-m');

        $rows = self::db()->findAll("
            SELECT s.*, p.nama
            FROM `cuti_saldo_pegawai` s
            JOIN `pegawai` p ON p.id = s.pegawai_id
            WHERE p.is_active = 1 AND s.saldo_tahunan < ?
        ", [$maxCap]);

        $updatedCount = 0;
        foreach ($rows as $row) {
            $saldoLama = (int)$row['saldo_tahunan'];
            $saldoBaru = min($maxCap, $saldoLama + $addPerMonth);
            $selisih = $saldoBaru - $saldoLama;

            if ($selisih > 0) {
                self::db()->query("
                    UPDATE `cuti_saldo_pegawai`
                    SET `saldo_tahunan` = ?,
                        `total_didapat` = `total_didapat` + ?,
                        `periode_terakhir_tambah` = ?
                    WHERE `id` = ?
                ", [$saldoBaru, $selisih, $currentPeriod, (int)$row['id']]);

                self::db()->query("
                    INSERT INTO `cuti_log`
                    (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by`, `created_by_name`)
                    VALUES (?, NULL, 'Tambah Bulanan (+1)', 'masuk', ?, ?, ?, ?, ?, ?, ?)
                ", [
                    (int)$row['pegawai_id'],
                    $selisih,
                    $saldoLama,
                    $saldoBaru,
                    $currentPeriod,
                    "Penambahan bulanan Cuti Tahunan (+{$selisih} hari, maks {$maxCap} hari)",
                    $adminId,
                    $adminName
                ]);
                $updatedCount++;
            }
        }
        return $updatedCount;
    }

    /**
     * Sesuaikan saldo cuti tahunan 1 pegawai secara manual (dan catat di log)
     */
    public static function adjustSaldoPegawai(int $pegawaiId, int $saldoBaru, string $keterangan, ?int $adminId = null, string $adminName = 'Admin'): void
    {
        self::init();
        $cfg = self::getConfigTahunan();
        $maxCap = $cfg['maksimal_akumulasi'];

        $saldoBaru = max(0, min($maxCap, $saldoBaru));
        $row = self::db()->find("SELECT * FROM `cuti_saldo_pegawai` WHERE `pegawai_id` = ?", [$pegawaiId]);

        $saldoLama = (int)($row['saldo_tahunan'] ?? 0);
        $perubahan = $saldoBaru - $saldoLama;

        if ($row) {
            self::db()->query("
                UPDATE `cuti_saldo_pegawai`
                SET `saldo_tahunan` = ?,
                    `catatan` = ?
                WHERE `pegawai_id` = ?
            ", [$saldoBaru, $keterangan, $pegawaiId]);
        } else {
            self::db()->query("
                INSERT INTO `cuti_saldo_pegawai`
                (`pegawai_id`, `saldo_tahunan`, `total_didapat`, `periode_terakhir_tambah`, `catatan`)
                VALUES (?, ?, ?, ?, ?)
            ", [$pegawaiId, $saldoBaru, $saldoBaru, date('Y-m'), $keterangan]);
        }

        $tipe = $perubahan < 0 ? 'keluar' : ($perubahan > 0 ? 'masuk' : 'penyesuaian');
        $jenisMutasi = $perubahan < 0 ? 'Pengurangan Cuti' : 'Penyesuaian Manual';

        self::db()->query("
            INSERT INTO `cuti_log`
            (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by`, `created_by_name`)
            VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $pegawaiId,
            $jenisMutasi,
            $tipe,
            $perubahan,
            $saldoLama,
            $saldoBaru,
            date('Y-m'),
            $keterangan !== '' ? $keterangan : "Penyesuaian manual saldo Cuti Tahunan menjadi {$saldoBaru} hari",
            $adminId,
            $adminName
        ]);
    }

    /**
     * Ambil statistik KPI untuk header modul Kelola Cuti
     */
    public static function getSummaryStats(): array
    {
        self::init();
        $today = date('Y-m-d');

        $pParams = [];
        $uCond = Auth::unitSqlCondition('unit_tugas', $pParams) . ' AND (' . Auth::personalPegawaiSqlCondition('id', $pParams) . ')';
        $totalPegawai = (int)(self::db()->find("SELECT COUNT(*) as c FROM `pegawai` WHERE `is_active` = 1 AND ({$uCond})", $pParams)['c'] ?? 0);

        $cpParams = [];
        $cpUCond = Auth::unitSqlCondition('p.unit_tugas', $cpParams) . ' AND (' . Auth::personalPegawaiSqlCondition('p.id', $cpParams) . ')';
        $totalPending = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_pengajuan` cp JOIN `pegawai` p ON cp.pegawai_id = p.id WHERE cp.`status` = 'Pending' AND ({$cpUCond})", $cpParams)['c'] ?? 0);
        $totalApproved = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_pengajuan` cp JOIN `pegawai` p ON cp.pegawai_id = p.id WHERE cp.`status` = 'Disetujui' AND ({$cpUCond})", $cpParams)['c'] ?? 0);
        $totalRejected = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_pengajuan` cp JOIN `pegawai` p ON cp.pegawai_id = p.id WHERE cp.`status` = 'Ditolak' AND ({$cpUCond})", $cpParams)['c'] ?? 0);

        $scParams = array_merge(['%"' . $today . '"%', $today], $cpParams);
        $sedangCutiHariIni = (int)(self::db()->find("
            SELECT COUNT(DISTINCT cp.pegawai_id) as c
            FROM `cuti_pengajuan` cp
            JOIN `pegawai` p ON cp.pegawai_id = p.id
            WHERE cp.`status` = 'Disetujui'
              AND (
                  (cp.`tanggal_cuti_list` IS NOT NULL AND cp.`tanggal_cuti_list` LIKE ?)
                  OR (cp.`tanggal_cuti_list` IS NULL AND ? BETWEEN cp.`tanggal_mulai` AND cp.`tanggal_selesai`)
              )
              AND ({$cpUCond})
        ", $scParams)['c'] ?? 0);
        $totalJenisKhusus = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_jenis` WHERE `kategori` = 'Khusus' AND `is_active` = 1")['c'] ?? 0);
        $totalLogPengurangan = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_log` l JOIN `pegawai` p ON l.pegawai_id = p.id WHERE l.`perubahan` < 0 AND ({$cpUCond})", $cpParams)['c'] ?? 0);

        return [
            'totalPegawai' => $totalPegawai,
            'totalPending' => $totalPending,
            'totalApproved' => $totalApproved,
            'totalRejected' => $totalRejected,
            'sedangCutiHariIni' => $sedangCutiHariIni,
            'totalJenisKhusus' => $totalJenisKhusus,
            'totalLogPengurangan' => $totalLogPengurangan,
            'configTahunan' => self::getConfigTahunan()
        ];
    }

    /**
     * Ambil daftar seluruh pegawai beserta saldo cuti, pemakaian, dan status cuti aktif
     */
    public static function getAllPegawaiCuti(array $filters = []): array
    {
        self::init();
        $today = date('Y-m-d');
        $where = ["p.is_active = 1"];
        $params = ['%"' . $today . '"%', $today];

        $uCond = Auth::unitSqlCondition('p.unit_tugas', $params);
        if ($uCond !== '1=1') {
            $where[] = "({$uCond})";
        }
        if (Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('p.id', $params);
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.nik LIKE ? OR p.jabatan LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        if (!empty($filters['unit_tugas'])) {
            $where[] = "p.unit_tugas = ?";
            $params[] = $filters['unit_tugas'];
        }

        if (!empty($filters['jabatan'])) {
            $where[] = "p.jabatan = ?";
            $params[] = $filters['jabatan'];
        }

        if (!empty($filters['status_pegawai'])) {
            $where[] = "(p.status_pegawai = ? OR p.status_kerja = ?)";
            $params[] = $filters['status_pegawai'];
            $params[] = $filters['status_pegawai'];
        }

        $whereSql = implode(' AND ', $where);

        return self::db()->findAll("
            SELECT 
                p.id, p.niy, p.nik, p.nama, p.gelar, p.foto, p.unit_tugas, p.jabatan,
                p.status_pegawai, p.status_kerja, p.tanggal_masuk, p.tmt, p.no_wa,
                COALESCE(s.saldo_tahunan, 0) as saldo_tahunan,
                COALESCE(s.total_didapat, 0) as total_didapat,
                COALESCE(s.total_terpakai_tahunan, 0) as total_terpakai_tahunan,
                COALESCE(s.total_terpakai_khusus, 0) as total_terpakai_khusus,
                s.periode_terakhir_tambah,
                s.catatan as catatan_saldo,
                (
                    SELECT COUNT(*) FROM `cuti_pengajuan` cp 
                    WHERE cp.pegawai_id = p.id AND cp.status = 'Pending'
                ) as jumlah_pending,
                (
                    SELECT COUNT(*) FROM `cuti_pengajuan` cp2 
                    WHERE cp2.pegawai_id = p.id 
                      AND cp2.status = 'Disetujui' 
                      AND (
                          (cp2.tanggal_cuti_list IS NOT NULL AND cp2.tanggal_cuti_list LIKE ?)
                          OR (cp2.tanggal_cuti_list IS NULL AND ? BETWEEN cp2.tanggal_mulai AND cp2.tanggal_selesai)
                      )
                ) as sedang_cuti
            FROM `pegawai` p
            LEFT JOIN `cuti_saldo_pegawai` s ON s.pegawai_id = p.id
            WHERE {$whereSql}
            ORDER BY p.nama ASC
        ", $params);
    }

    /**
     * Ambil semua jenis cuti (Tahunan & Khusus)
     */
    public static function getAllJenisCuti(bool $onlyActive = false): array
    {
        self::init();
        $where = $onlyActive ? "WHERE `is_active` = 1" : "";
        return self::db()->findAll("
            SELECT j.*,
                   (SELECT COUNT(*) FROM `cuti_pengajuan` cp WHERE cp.jenis_cuti_id = j.id) as total_pengajuan
            FROM `cuti_jenis` j
            {$where}
            ORDER BY FIELD(j.kategori, 'Tahunan', 'Khusus'), j.id ASC
        ");
    }

    /**
     * Simpan / Update Jenis Cuti (Khusus maupun pengaturan Cuti Tahunan)
     */
    public static function saveJenisCuti(array $data, ?int $id = null): int
    {
        self::init();
        $nama = trim($data['nama_jenis'] ?? '');
        if ($nama === '') {
            throw new Exception('Nama jenis cuti wajib diisi.');
        }

        $kategori = ($data['kategori'] ?? 'Khusus') === 'Tahunan' ? 'Tahunan' : 'Khusus';
        $kuotaHari = max(1, (int)($data['kuota_hari'] ?? ($kategori === 'Tahunan' ? 36 : 3)));
        $tambahPerBulan = $kategori === 'Tahunan' ? max(1, (int)($data['tambah_per_bulan'] ?? 1)) : 0;
        $maksAkumulasi = $kategori === 'Tahunan' ? max(1, (int)($data['maksimal_akumulasi'] ?? 36)) : $kuotaHari;
        $potongTahunan = $kategori === 'Tahunan' ? 1 : (!empty($data['potong_kuota_tahunan']) ? 1 : 0);
        $butuhLampiran = !empty($data['butuh_lampiran']) ? 1 : 0;
        $keterangan = trim($data['keterangan'] ?? '');
        $isActive = isset($data['is_active']) ? ((int)$data['is_active'] ? 1 : 0) : 1;

        if ($id) {
            self::db()->query("
                UPDATE `cuti_jenis`
                SET `nama_jenis` = ?,
                    `kuota_hari` = ?,
                    `tambah_per_bulan` = ?,
                    `maksimal_akumulasi` = ?,
                    `potong_kuota_tahunan` = ?,
                    `butuh_lampiran` = ?,
                    `keterangan` = ?,
                    `is_active` = ?
                WHERE `id` = ?
            ", [$nama, $kuotaHari, $tambahPerBulan, $maksAkumulasi, $potongTahunan, $butuhLampiran, $keterangan, $isActive, $id]);
            return $id;
        }

        $kode = trim($data['kode'] ?? '');
        if ($kode === '') {
            $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($nama, 0, 8)));
            $kode = 'CK-' . ($slug ?: 'KHUSUS') . '-' . rand(10, 99);
        }

        self::db()->query("
            INSERT INTO `cuti_jenis`
            (`kode`, `nama_jenis`, `kategori`, `kuota_hari`, `tambah_per_bulan`, `maksimal_akumulasi`, `potong_kuota_tahunan`, `butuh_lampiran`, `keterangan`, `is_active`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [$kode, $nama, $kategori, $kuotaHari, $tambahPerBulan, $maksAkumulasi, $potongTahunan, $butuhLampiran, $keterangan, $isActive]);

        return (int)self::db()->getConnection()->lastInsertId();
    }

    /**
     * Hapus Jenis Cuti Khusus
     */
    public static function deleteJenisCuti(int $id): void
    {
        self::init();
        $jenis = self::db()->find("SELECT * FROM `cuti_jenis` WHERE `id` = ?", [$id]);
        if (!$jenis) {
            throw new Exception('Jenis cuti tidak ditemukan.');
        }
        if ($jenis['kategori'] === 'Tahunan') {
            throw new Exception('Jenis Cuti Tahunan utama tidak dapat dihapus.');
        }
        $used = (int)(self::db()->find("SELECT COUNT(*) as c FROM `cuti_pengajuan` WHERE `jenis_cuti_id` = ?", [$id])['c'] ?? 0);
        if ($used > 0) {
            throw new Exception("Jenis cuti ini sudah digunakan pada {$used} data pengajuan. Nonaktifkan saja statusnya jika tidak ingin dipakai lagi.");
        }
        self::db()->query("DELETE FROM `cuti_jenis` WHERE `id` = ?", [$id]);
    }

    /**
     * Generate Nomor Pengajuan Cuti Otomatis
     */
    public static function generateNomorPengajuan(): string
    {
        $prefix = 'CUTI/' . date('Y/m') . '/';
        $row = self::db()->find("
            SELECT nomor_pengajuan 
            FROM `cuti_pengajuan` 
            WHERE nomor_pengajuan LIKE ? 
            ORDER BY id DESC LIMIT 1
        ", [$prefix . '%']);

        $seq = 1;
        if ($row && !empty($row['nomor_pengajuan'])) {
            $parts = explode('/', $row['nomor_pengajuan']);
            $lastNum = end($parts);
            if (is_numeric($lastNum)) {
                $seq = (int)$lastNum + 1;
            }
        }

        do {
            $candidate = $prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
            $exists = self::db()->find("SELECT id FROM `cuti_pengajuan` WHERE `nomor_pengajuan` = ?", [$candidate]);
            if ($exists) {
                $seq++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Buat Pengajuan Cuti Baru
     */
    public static function createPengajuan(array $data, ?int $userId = null, string $userName = 'Admin'): int
    {
        self::init();
        $pegawaiId = (int)($data['pegawai_id'] ?? 0);
        $jenisCutiId = (int)($data['jenis_cuti_id'] ?? 0);
        $alasan = trim($data['alasan'] ?? '');

        // Proses daftar tanggal pilihan (multi-date selection / melewati hari libur)
        $selectedDates = self::parseTanggalPilihan($data['tanggal_pilihan'] ?? $data['tanggal_cuti_list'] ?? null);
        if (!empty($selectedDates)) {
            $hitungHari = count($selectedDates);
            $tglMulai = $selectedDates[0];
            $tglSelesai = end($selectedDates);
            $tanggalCutiList = json_encode($selectedDates);
        } else {
            $tglMulai = trim($data['tanggal_mulai'] ?? '');
            $tglSelesai = trim($data['tanggal_selesai'] ?? $tglMulai);
            if ($tglMulai === '') {
                throw new Exception('Tanggal permohonan cuti wajib dipilih.');
            }
            $d1 = new DateTime($tglMulai);
            $d2 = new DateTime($tglSelesai);
            if ($d2 < $d1) {
                throw new Exception('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
            }
            $hitungHari = (int)($data['jumlah_hari'] ?? 0);
            if ($hitungHari <= 0) {
                $hitungHari = $d1->diff($d2)->days + 1;
            }
            // Generate list tanggal kontinu
            $datesArr = [];
            $cur = clone $d1;
            while ($cur <= $d2) {
                $datesArr[] = $cur->format('Y-m-d');
                $cur->modify('+1 day');
            }
            $tanggalCutiList = json_encode($datesArr);
        }

        if ($pegawaiId <= 0 || $jenisCutiId <= 0 || empty($tglMulai) || empty($tglSelesai) || $alasan === '') {
            throw new Exception('Pegawai, Jenis Cuti, Tanggal Cuti, dan Alasan wajib diisi lengkap.');
        }

        $jenis = self::db()->find("SELECT * FROM `cuti_jenis` WHERE `id` = ?", [$jenisCutiId]);
        if (!$jenis) {
            throw new Exception('Jenis cuti tidak valid.');
        }

        // Cek saldo jika memotong kuota tahunan
        $saldoRow = self::db()->find("SELECT * FROM `cuti_saldo_pegawai` WHERE `pegawai_id` = ?", [$pegawaiId]);
        $saldoSaatIni = (int)($saldoRow['saldo_tahunan'] ?? 0);

        if ((int)$jenis['potong_kuota_tahunan'] === 1 && $hitungHari > $saldoSaatIni) {
            throw new Exception("Saldo Cuti Tahunan pegawai tidak mencukupi (Sisa saldo: {$saldoSaatIni} hari, diajukan: {$hitungHari} hari).");
        }

        if ($jenis['kategori'] === 'Khusus' && (int)$jenis['kuota_hari'] > 0 && $hitungHari > (int)$jenis['kuota_hari']) {
            throw new Exception("Jumlah hari melebihi batas maksimal {$jenis['nama_jenis']} ({$jenis['kuota_hari']} hari).");
        }

        // Cegah pengajuan ganda (double submit) untuk pegawai, jenis, & tanggal yang sama saat masih Pending
        $dupRow = self::db()->find("
            SELECT id, nomor_pengajuan
            FROM `cuti_pengajuan`
            WHERE `pegawai_id` = ?
              AND `jenis_cuti_id` = ?
              AND `tanggal_mulai` = ?
              AND `tanggal_selesai` = ?
              AND `status` = 'Pending'
            ORDER BY `id` DESC
            LIMIT 1
        ", [$pegawaiId, $jenisCutiId, $tglMulai, $tglSelesai]);
        if ($dupRow) {
            $dupNo = (string)($dupRow['nomor_pengajuan'] ?? ('CT-' . $dupRow['id']));
            throw new Exception("Pengajuan cuti untuk tanggal tersebut sudah tercatat dan masih menunggu persetujuan (No: {$dupNo}).");
        }

        $nomor = self::generateNomorPengajuan();

        try {
            self::db()->query("
                INSERT INTO `cuti_pengajuan` (
                    `nomor_pengajuan`, `pegawai_id`, `jenis_cuti_id`, `kategori_cuti`,
                    `tanggal_mulai`, `tanggal_selesai`, `tanggal_cuti_list`, `jumlah_hari`, `alasan`,
                    `pelimpahan_tugas`, `keterangan_tugas`, `alamat_selama_cuti`, `kontak_darurat`, `file_lampiran`, `file_lampiran_2`,
                    `status`, `created_by`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)
            ", [
                $nomor,
                $pegawaiId,
                $jenisCutiId,
                $jenis['kategori'],
                $tglMulai,
                $tglSelesai,
                $tanggalCutiList,
                $hitungHari,
                $alasan,
                trim($data['pelimpahan_tugas'] ?? '') ?: null,
                trim($data['keterangan_tugas'] ?? '') ?: null,
                trim($data['alamat_selama_cuti'] ?? '') ?: null,
                trim($data['kontak_darurat'] ?? '') ?: null,
                $data['file_lampiran'] ?? null,
                $data['file_lampiran_2'] ?? null,
                $userId
            ]);
        } catch (Throwable $eInsert) {
            self::ensureApproverJabatanColumns();
            try {
                self::db()->query("
                    INSERT INTO `cuti_pengajuan` (
                        `nomor_pengajuan`, `pegawai_id`, `jenis_cuti_id`, `kategori_cuti`,
                        `tanggal_mulai`, `tanggal_selesai`, `tanggal_cuti_list`, `jumlah_hari`, `alasan`,
                        `pelimpahan_tugas`, `keterangan_tugas`, `alamat_selama_cuti`, `kontak_darurat`, `file_lampiran`, `file_lampiran_2`,
                        `status`, `created_by`
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)
                ", [
                    $nomor,
                    $pegawaiId,
                    $jenisCutiId,
                    $jenis['kategori'],
                    $tglMulai,
                    $tglSelesai,
                    $tanggalCutiList,
                    $hitungHari,
                    $alasan,
                    trim($data['pelimpahan_tugas'] ?? '') ?: null,
                    trim($data['keterangan_tugas'] ?? '') ?: null,
                    trim($data['alamat_selama_cuti'] ?? '') ?: null,
                    trim($data['kontak_darurat'] ?? '') ?: null,
                    $data['file_lampiran'] ?? null,
                    $data['file_lampiran_2'] ?? null,
                    $userId
                ]);
            } catch (Throwable $eInsert2) {
                self::db()->query("
                    INSERT INTO `cuti_pengajuan` (
                        `nomor_pengajuan`, `pegawai_id`, `jenis_cuti_id`, `kategori_cuti`,
                        `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `alasan`,
                        `pelimpahan_tugas`, `alamat_selama_cuti`, `kontak_darurat`, `file_lampiran`,
                        `status`, `created_by`
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)
                ", [
                    $nomor,
                    $pegawaiId,
                    $jenisCutiId,
                    $jenis['kategori'],
                    $tglMulai,
                    $tglSelesai,
                    $hitungHari,
                    $alasan,
                    trim($data['pelimpahan_tugas'] ?? '') ?: null,
                    trim($data['alamat_selama_cuti'] ?? '') ?: null,
                    trim($data['kontak_darurat'] ?? '') ?: null,
                    $data['file_lampiran'] ?? null,
                    $userId
                ]);
            }
        }

        $newId = (int)self::db()->getConnection()->lastInsertId();

        // Bangkitkan tahapan approval berdasarkan alur hierarki custom aktif + kirim notifikasi lonceng ke approver & admin
        $langsungApprove = !empty($data['langsung_approve']);
        $deferWebPush    = !empty($data['defer_web_push']);
        self::generatePengajuanSteps($newId, $pegawaiId, 'Pending', [], !$langsungApprove, $deferWebPush);

        // Jika admin memilih "Langsung Setujui (Auto-Approve)"
        if ($langsungApprove) {
            self::approvePengajuan($newId, 'Disetujui', 'Disetujui langsung saat input pengajuan oleh ' . $userName, $userId, $userName);
        }

        return $newId;
    }

    /**
     * Kirim notifikasi tahap awal (For Info / Pending pertama) secara terpisah —
     * digunakan setelah fastcgi_finish_request() agar tombol simpan tidak lama loading.
     */
    public static function notifyInitialStepsAfterSave(int $pengajuanId): void
    {
        try {
            $steps = self::getPengajuanSteps($pengajuanId);
            if (empty($steps)) {
                return;
            }
            $firstPendingSent = false;
            foreach ($steps as $st) {
                $tipe = (string)($st['tipe_step'] ?? '');
                $status = (string)($st['status'] ?? '');
                if ($tipe === 'Mengetahui' && $status === 'Disetujui') {
                    self::notifyApproversForStep($pengajuanId, $st);
                } elseif (!$firstPendingSent && $status === 'Pending') {
                    self::notifyApproversForStep($pengajuanId, $st);
                    $firstPendingSent = true;
                }
            }
        } catch (Throwable $e) {
            error_log('CutiModel notifyInitialStepsAfterSave error: ' . $e->getMessage());
        }
    }

    /**
     * Proses Approve / Tolak / Batalkan Pengajuan Cuti
     * Saat Disetujui: otomatis potong saldo_tahunan (jika potong_kuota_tahunan = 1) & tulis ke cuti_log!
     */
    public static function approvePengajuan(int $pengajuanId, string $keputusan, string $catatan = '', ?int $approverId = null, string $approverName = 'Admin'): void
    {
        self::init();
        if (!in_array($keputusan, ['Disetujui', 'Ditolak', 'Dibatalkan'], true)) {
            throw new Exception('Status keputusan tidak valid.');
        }

        $pengajuan = self::db()->find("
            SELECT cp.*, j.nama_jenis, j.kategori, j.potong_kuota_tahunan, p.nama as nama_pegawai
            FROM `cuti_pengajuan` cp
            JOIN `cuti_jenis` j ON j.id = cp.jenis_cuti_id
            JOIN `pegawai` p ON p.id = cp.pegawai_id
            WHERE cp.id = ?
        ", [$pengajuanId]);

        if (!$pengajuan) {
            throw new Exception('Data pengajuan cuti tidak ditemukan.');
        }

        $statusLama = $pengajuan['status'];
        if ($statusLama === $keputusan) {
            return;
        }

        $pegawaiId = (int)$pengajuan['pegawai_id'];
        $jumlahHari = (int)$pengajuan['jumlah_hari'];
        $potongTahunan = (int)$pengajuan['potong_kuota_tahunan'] === 1;

        $saldoRow = self::db()->find("SELECT * FROM `cuti_saldo_pegawai` WHERE `pegawai_id` = ?", [$pegawaiId]);
        $saldoSekarang = (int)($saldoRow['saldo_tahunan'] ?? 0);

        $pdo = self::db()->getConnection();
        $pdo->beginTransaction();

        try {
            // KASUS 1: Dari Pending -> Disetujui
            if ($statusLama === 'Pending' && $keputusan === 'Disetujui') {
                $potong = 0;
                if ($potongTahunan) {
                    if ($saldoSekarang < $jumlahHari) {
                        throw new Exception("Saldo Cuti Tahunan {$pengajuan['nama_pegawai']} tidak mencukupi (Sisa: {$saldoSekarang} hari, dibutuhkan: {$jumlahHari} hari).");
                    }
                    $potong = $jumlahHari;
                    $saldoBaru = $saldoSekarang - $potong;

                    self::db()->query("
                        UPDATE `cuti_saldo_pegawai`
                        SET `saldo_tahunan` = ?,
                            `total_terpakai_tahunan` = `total_terpakai_tahunan` + ?
                        WHERE `pegawai_id` = ?
                    ", [$saldoBaru, $potong, $pegawaiId]);

                    self::db()->query("
                        INSERT INTO `cuti_log`
                        (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by`, `created_by_name`)
                        VALUES (?, ?, 'Pengurangan Cuti', 'keluar', ?, ?, ?, ?, ?, ?, ?)
                    ", [
                        $pegawaiId,
                        $pengajuanId,
                        -$potong,
                        $saldoSekarang,
                        $saldoBaru,
                        date('Y-m'),
                        "Pengurangan Cuti ({$pengajuan['nama_jenis']}) selama {$potong} hari [{$pengajuan['nomor_pengajuan']}]: {$pengajuan['alasan']}",
                        $approverId,
                        $approverName
                    ]);
                } else {
                    // Cuti Khusus yang tidak memotong saldo tahunan
                    self::db()->query("
                        UPDATE `cuti_saldo_pegawai`
                        SET `total_terpakai_khusus` = `total_terpakai_khusus` + ?
                        WHERE `pegawai_id` = ?
                    ", [$jumlahHari, $pegawaiId]);

                    self::db()->query("
                        INSERT INTO `cuti_log`
                        (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by`, `created_by_name`)
                        VALUES (?, ?, 'Cuti Khusus (Tanpa Potong Tahunan)', 'penyesuaian', 0, ?, ?, ?, ?, ?, ?)
                    ", [
                        $pegawaiId,
                        $pengajuanId,
                        $saldoSekarang,
                        $saldoSekarang,
                        date('Y-m'),
                        "Disetujui {$pengajuan['nama_jenis']} selama {$jumlahHari} hari (tidak memotong saldo Cuti Tahunan) [{$pengajuan['nomor_pengajuan']}]",
                        $approverId,
                        $approverName
                    ]);
                }

                self::db()->query("
                    UPDATE `cuti_pengajuan`
                    SET `status` = 'Disetujui',
                        `potong_saldo` = ?,
                        `approved_by` = ?,
                        `approved_by_name` = ?,
                        `approved_at` = NOW(),
                        `catatan_approval` = ?
                    WHERE `id` = ?
                ", [$potong, $approverId, $approverName, $catatan ?: 'Disetujui', $pengajuanId]);
            }
            // KASUS 2: Dari Pending -> Ditolak
            elseif ($statusLama === 'Pending' && $keputusan === 'Ditolak') {
                self::db()->query("
                    UPDATE `cuti_pengajuan`
                    SET `status` = 'Ditolak',
                        `approved_by` = ?,
                        `approved_by_name` = ?,
                        `approved_at` = NOW(),
                        `catatan_approval` = ?
                    WHERE `id` = ?
                ", [$approverId, $approverName, $catatan ?: 'Ditolak', $pengajuanId]);
            }
            // KASUS 3: Pembatalan Pengajuan (Jika tadinya Disetujui -> Dibatalkan, kembalikan saldo!)
            elseif ($keputusan === 'Dibatalkan') {
                if ($statusLama === 'Disetujui') {
                    $potongSebelumnya = (int)$pengajuan['potong_saldo'];
                    if ($potongSebelumnya > 0) {
                        $cfg = self::getConfigTahunan();
                        $saldoBaru = min($cfg['maksimal_akumulasi'], $saldoSekarang + $potongSebelumnya);

                        self::db()->query("
                            UPDATE `cuti_saldo_pegawai`
                            SET `saldo_tahunan` = ?,
                                `total_terpakai_tahunan` = GREATEST(0, `total_terpakai_tahunan` - ?)
                            WHERE `pegawai_id` = ?
                        ", [$saldoBaru, $potongSebelumnya, $pegawaiId]);

                        self::db()->query("
                            INSERT INTO `cuti_log`
                            (`pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`, `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `periode_bulan`, `keterangan`, `created_by`, `created_by_name`)
                            VALUES (?, ?, 'Pengembalian Batal', 'masuk', ?, ?, ?, ?, ?, ?, ?)
                        ", [
                            $pegawaiId,
                            $pengajuanId,
                            $potongSebelumnya,
                            $saldoSekarang,
                            $saldoBaru,
                            date('Y-m'),
                            "Pengembalian saldo cuti karena pembatalan pengajuan [{$pengajuan['nomor_pengajuan']}]",
                            $approverId,
                            $approverName
                        ]);
                    } else {
                        self::db()->query("
                            UPDATE `cuti_saldo_pegawai`
                            SET `total_terpakai_khusus` = GREATEST(0, `total_terpakai_khusus` - ?)
                            WHERE `pegawai_id` = ?
                        ", [$jumlahHari, $pegawaiId]);
                    }
                }

                self::db()->query("
                    UPDATE `cuti_pengajuan`
                    SET `status` = 'Dibatalkan',
                        `approved_by` = ?,
                        `approved_by_name` = ?,
                        `approved_at` = NOW(),
                        `catatan_approval` = ?
                    WHERE `id` = ?
                ", [$approverId, $approverName, $catatan ?: 'Dibatalkan', $pengajuanId]);
            }

            $pdo->commit();

            // Kirim notifikasi hasil akhir (Disetujui / Ditolak) ke pegawai pemohon
            if ($statusLama === 'Pending' && in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
                self::notifyApplicantResult($pengajuanId, $keputusan, $approverName, $catatan);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hapus permanen pengajuan cuti beserta berkas dan step-nya
     */
    public static function deletePengajuan(int $pengajuanId): bool
    {
        self::init();
        $pdo = self::db()->getConnection();
        $pdo->beginTransaction();

        try {
            $row = self::db()->find("SELECT * FROM `cuti_pengajuan` WHERE `id` = ?", [$pengajuanId]);
            if (!$row) {
                $pdo->rollBack();
                return false;
            }

            // Kembalikan saldo jika status pengajuan sempat 'Disetujui' dan memotong saldo tahunan
            if ($row['status'] === 'Disetujui' && (int)($row['potong_saldo'] ?? 0) > 0) {
                $pegawaiId = (int)$row['pegawai_id'];
                $potong = (int)$row['potong_saldo'];
                $saldoRow = self::db()->find("SELECT * FROM `cuti_saldo_pegawai` WHERE `pegawai_id` = ?", [$pegawaiId]);
                if ($saldoRow) {
                    $saldoBaru = (int)$saldoRow['saldo_tahunan'] + $potong;
                    $terpakaiBaru = max(0, (int)$saldoRow['total_terpakai_tahunan'] - $potong);
                    self::db()->query("
                        UPDATE `cuti_saldo_pegawai`
                        SET `saldo_tahunan` = ?,
                            `total_terpakai_tahunan` = ?,
                            `updated_at` = NOW()
                        WHERE `pegawai_id` = ?
                    ", [$saldoBaru, $terpakaiBaru, $pegawaiId]);

                    self::db()->query("
                        INSERT INTO `cuti_log` (
                            `pegawai_id`, `pengajuan_id`, `jenis_mutasi`, `tipe`,
                            `perubahan`, `saldo_sebelum`, `saldo_sesudah`, `keterangan`
                        ) VALUES (?, ?, 'Pengembalian Batal', 'masuk', ?, ?, ?, ?)
                    ", [
                        $pegawaiId,
                        $pengajuanId,
                        $potong,
                        (int)$saldoRow['saldo_tahunan'],
                        $saldoBaru,
                        "Pengembalian saldo {$potong} hari karena pengajuan [{$row['nomor_pengajuan']}] dibatalkan/dihapus"
                    ]);
                }
            }

            // Hapus berkas lampiran jika ada
            if (!empty($row['file_lampiran'])) {
                $f1 = BASE_PATH . '/public/' . ltrim($row['file_lampiran'], '/');
                if (file_exists($f1) && is_file($f1)) {
                    @unlink($f1);
                }
            }
            if (!empty($row['file_lampiran_2'])) {
                $f2 = BASE_PATH . '/public/' . ltrim($row['file_lampiran_2'], '/');
                if (file_exists($f2) && is_file($f2)) {
                    @unlink($f2);
                }
            }

            // Hapus child tables
            self::db()->query("DELETE FROM `cuti_pengajuan_step` WHERE `pengajuan_id` = ?", [$pengajuanId]);
            self::db()->query("DELETE FROM `cuti_log` WHERE `pengajuan_id` = ?", [$pengajuanId]);

            // Hapus record pengajuan utama
            self::db()->query("DELETE FROM `cuti_pengajuan` WHERE `id` = ?", [$pengajuanId]);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Proses Persetujuan / Penolakan Berdasarkan Step Hierarki Tertentu
     */
    public static function approvePengajuanStep(
        int $pengajuanId,
        int $stepOrder,
        string $keputusan,
        string $catatan = '',
        ?int $approverId = null,
        string $approverName = 'Admin',
        bool $approveAll = false
    ): void {
        self::init();

        $pengajuan = self::db()->find("
            SELECT cp.*, j.nama_jenis, p.nama as nama_pegawai
            FROM `cuti_pengajuan` cp
            JOIN `cuti_jenis` j ON j.id = cp.jenis_cuti_id
            JOIN `pegawai` p ON p.id = cp.pegawai_id
            WHERE cp.id = ?
        ", [$pengajuanId]);

        if (!$pengajuan) {
            throw new Exception('Data pengajuan cuti tidak ditemukan.');
        }

        if ($approveAll) {
            // Setujui seluruh tahapan sekaligus (Bypass Langsung)
            self::db()->query("
                UPDATE `cuti_pengajuan_step`
                SET `status` = 'Disetujui',
                    `approved_by_id` = ?,
                    `approved_by_name` = ?,
                    `approved_at` = NOW(),
                    `catatan` = ?
                WHERE `pengajuan_id` = ? AND `status` = 'Pending'
            ", [$approverId, $approverName, $catatan ?: 'Disetujui Langsung Seluruh Tahapan (Bypass)', $pengajuanId]);

            self::approvePengajuan($pengajuanId, 'Disetujui', $catatan ?: 'Disetujui Langsung Seluruh Tahapan', $approverId, $approverName);
            return;
        }

        if ($keputusan === 'Ditolak') {
            // Tandai step ini Ditolak
            self::db()->query("
                UPDATE `cuti_pengajuan_step`
                SET `status` = 'Ditolak',
                    `approved_by_id` = ?,
                    `approved_by_name` = ?,
                    `approved_at` = NOW(),
                    `catatan` = ?
                WHERE `pengajuan_id` = ? AND `step_order` = ?
            ", [$approverId, $approverName, $catatan ?: 'Ditolak', $pengajuanId, $stepOrder]);

            // Status utama pengajuan menjadi Ditolak
            self::approvePengajuan($pengajuanId, 'Ditolak', $catatan ?: "Ditolak pada tahap {$stepOrder} oleh {$approverName}", $approverId, $approverName);
            return;
        }

        if ($keputusan === 'Disetujui') {
            // Ambil info nama step
            $currentStepRow = self::db()->find("
                SELECT * FROM `cuti_pengajuan_step`
                WHERE `pengajuan_id` = ? AND `step_order` = ?
            ", [$pengajuanId, $stepOrder]);
            $stepNama = $currentStepRow['step_nama'] ?? ('Tahap ' . $stepOrder);

            // Setujui step ini
            self::db()->query("
                UPDATE `cuti_pengajuan_step`
                SET `status` = 'Disetujui',
                    `approved_by_id` = ?,
                    `approved_by_name` = ?,
                    `approved_at` = NOW(),
                    `catatan` = ?
                WHERE `pengajuan_id` = ? AND `step_order` = ?
            ", [$approverId, $approverName, $catatan ?: 'Disetujui', $pengajuanId, $stepOrder]);

            // Proses otomatis tahap Mengetahui (For Info) yang berada tepat setelah tahap ini
            $nextStep = self::db()->find("
                SELECT * FROM `cuti_pengajuan_step`
                WHERE `pengajuan_id` = ? AND `status` = 'Pending'
                ORDER BY `step_order` ASC LIMIT 1
            ", [$pengajuanId]);

            while ($nextStep && ($nextStep['tipe_step'] ?? '') === 'Mengetahui') {
                $missingAtasan = empty($nextStep['approver_pegawai_id']) && self::isAtasanLangsungRole($nextStep['approver_role'] ?? '');
                if ($missingAtasan) {
                    self::db()->query("
                        UPDATE `cuti_pengajuan_step`
                        SET `status` = 'Dilewati', `approved_by_name` = 'Sistem', `approved_at` = NOW(),
                            `catatan` = 'Atasan langsung belum diatur pada Penugasan Pegawai.'
                        WHERE `id` = ?
                    ", [(int)$nextStep['id']]);
                } else {
                    self::db()->query("
                        UPDATE `cuti_pengajuan_step`
                        SET `status` = 'Disetujui', `approved_by_name` = 'Info Terkirim', `approved_at` = NOW(),
                            `catatan` = 'Terkirim sebagai informasi (Mengetahui / For Info)'
                        WHERE `id` = ?
                    ", [(int)$nextStep['id']]);
                    self::notifyApproversForStep($pengajuanId, $nextStep);
                }
                $nextStep = self::db()->find("
                    SELECT * FROM `cuti_pengajuan_step`
                    WHERE `pengajuan_id` = ? AND `status` = 'Pending'
                    ORDER BY `step_order` ASC LIMIT 1
                ", [$pengajuanId]);
            }

            if ($nextStep) {
                $nextNama = $nextStep['step_nama'] ?? 'berikutnya';
                self::db()->query("
                    UPDATE `cuti_pengajuan`
                    SET `catatan_approval` = ?
                    WHERE `id` = ?
                ", ["Tahap {$stepOrder} ({$stepNama}) disetujui oleh {$approverName}. Menunggu: {$nextNama}.", $pengajuanId]);

                // Kirim notifikasi ke approver tahap berikutnya (Lonceng + WebPush + WA Link Approve)
                self::notifyApproversForStep($pengajuanId, $nextStep);

                // Informasikan progres ke pemohon cuti
                self::notifyApplicantStepProgress($pengajuanId, $stepOrder, $stepNama, $approverName, $nextNama);
            } else {
                // Semua tahapan dalam hierarki telah selesai disetujui!
                self::approvePengajuan(
                    $pengajuanId,
                    'Disetujui',
                    $catatan ?: "Seluruh tahapan persetujuan selesai (Disetujui terakhir oleh {$approverName})",
                    $approverId,
                    $approverName
                );
            }
        }
    }

    /**
     * Ambil daftar Pengajuan Cuti (bisa difilter untuk tab Pengajuan, tab Data Approve, maupun tab Riwayat Approve)
     */
    public static function getPengajuanList(array $filters = []): array
    {
        self::init();
        $where = ["1=1"];
        $params = [];

        if (empty($filters['bypass_scope']) && class_exists('Auth')) {
            $uCondList = Auth::unitSqlCondition('p.unit_tugas', $params);
            if ($uCondList !== '1=1') {
                $where[] = "({$uCondList})";
            }
            if (Auth::isPersonalScope()) {
                $where[] = Auth::personalPegawaiSqlCondition('cp.pegawai_id', $params);
            }
        }

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
                $where[] = "cp.status IN ($placeholders)";
                foreach ($filters['status'] as $st) {
                    $params[] = $st;
                }
            } else {
                $where[] = "cp.status = ?";
                $params[] = $filters['status'];
            }
        }

        if (!empty($filters['kategori_cuti'])) {
            $where[] = "cp.kategori_cuti = ?";
            $params[] = $filters['kategori_cuti'];
        }

        if (!empty($filters['jenis_cuti_id'])) {
            $where[] = "cp.jenis_cuti_id = ?";
            $params[] = (int)$filters['jenis_cuti_id'];
        }

        if (!empty($filters['pegawai_id'])) {
            $where[] = "cp.pegawai_id = ?";
            $params[] = (int)$filters['pegawai_id'];
        }

        if (!empty($filters['unit_tugas'])) {
            $where[] = "p.unit_tugas = ?";
            $params[] = $filters['unit_tugas'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR cp.nomor_pengajuan LIKE ? OR cp.alasan LIKE ? OR j.nama_jenis LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereSql = implode(' AND ', $where);
        $orderBy = ($filters['order_by'] ?? '') === 'approved_at'
            ? 'cp.approved_at DESC, cp.id DESC'
            : 'cp.id DESC';

        $rows = self::db()->findAll("
            SELECT 
                cp.*,
                p.nama as nama_pegawai, p.gelar, p.niy, p.unit_tugas, p.jabatan, p.foto, p.no_wa,
                j.nama_jenis, j.kode as kode_jenis, j.potong_kuota_tahunan,
                COALESCE(s.saldo_tahunan, 0) as saldo_saat_ini,
                pen.atasan_pegawai_id, pen.sk_jabatan, pen.sk_unit
            FROM `cuti_pengajuan` cp
            JOIN `pegawai` p ON p.id = cp.pegawai_id
            JOIN `cuti_jenis` j ON j.id = cp.jenis_cuti_id
            LEFT JOIN `cuti_saldo_pegawai` s ON s.pegawai_id = cp.pegawai_id
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       MAX(pp.atasan_pegawai_id) AS atasan_pegawai_id,
                       MAX(mj.nama) AS sk_jabatan,
                       MAX(mu.nama) AS sk_unit
                FROM `pegawai_penugasan` pp
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE pp.status = 'Aktif'
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE {$whereSql}
            ORDER BY {$orderBy}
        ", $params);

        if (empty($rows)) {
            return [];
        }

        // Lampirkan informasi tahapan hierarki approval untuk setiap pengajuan secara optimal
        $ids = array_column($rows, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $allSteps = self::db()->findAll("
            SELECT s.*, mj.nama as master_jabatan_nama, mj.kategori as master_jabatan_kategori,
                   ap.nama as approver_pegawai_nama
            FROM `cuti_pengajuan_step` s
            LEFT JOIN `master_jabatan` mj ON mj.id = s.approver_jabatan_id
            LEFT JOIN `pegawai` ap ON ap.id = s.approver_pegawai_id
            WHERE s.`pengajuan_id` IN ($placeholders)
            ORDER BY s.`pengajuan_id` ASC, s.`step_order` ASC
        ", $ids);

        $stepsByPengajuan = [];
        foreach ($allSteps as $st) {
            $stepsByPengajuan[(int)$st['pengajuan_id']][] = $st;
        }

        foreach ($rows as &$r) {
            $pId = (int)$r['id'];
            $r['steps'] = $stepsByPengajuan[$pId] ?? [];
            $r['total_steps'] = count($r['steps']);
            $r['completed_steps'] = 0;
            $r['current_step'] = null;

            foreach ($r['steps'] as $sItem) {
                if ($sItem['status'] === 'Disetujui') {
                    $r['completed_steps']++;
                } elseif ($sItem['status'] === 'Pending' && $r['current_step'] === null) {
                    $r['current_step'] = $sItem;
                }
            }
        }
        unset($r);

        return $rows;
    }

    /**
     * Ambil 1 detail pengajuan untuk Cetak Surat Cuti & Notifikasi
     */
    public static function getPengajuanById(int $id): ?array
    {
        self::init();
        return self::db()->find("
            SELECT 
                cp.*,
                p.nama as nama_pegawai, p.gelar, p.niy, p.nik, p.unit_tugas, p.jabatan, p.status_pegawai, p.foto, p.no_wa, p.email,
                j.nama_jenis, j.kode as kode_jenis, j.potong_kuota_tahunan,
                COALESCE(s.saldo_tahunan, 0) as saldo_saat_ini
            FROM `cuti_pengajuan` cp
            JOIN `pegawai` p ON p.id = cp.pegawai_id
            JOIN `cuti_jenis` j ON j.id = cp.jenis_cuti_id
            LEFT JOIN `cuti_saldo_pegawai` s ON s.pegawai_id = cp.pegawai_id
            WHERE cp.id = ?
        ", [$id]) ?: null;
    }

    /**
     * Cek apakah user yang login saat ini berhak memproses step pending pengajuan cuti
     */
    public static function isCurrentUserTurnForStep(
        ?array $step,
        string $applicantUnit,
        array $viewerContext
    ): bool {
        if (!$step) {
            return false;
        }
        if (!empty($viewerContext['is_admin'])) {
            return true;
        }

        $curPegId = (int)($viewerContext['pegawai_id'] ?? 0);
        $curJabIds = $viewerContext['jabatan_ids'] ?? [];
        $curJabNama = trim((string)($viewerContext['jabatan_nama'] ?? ''));
        $curUnits = $viewerContext['unit_sks'] ?? [];

        $stepPegId = !empty($step['approver_pegawai_id']) ? (int)$step['approver_pegawai_id'] : 0;
        $stepJabId = !empty($step['approver_jabatan_id']) ? (int)$step['approver_jabatan_id'] : 0;
        $stepRole  = trim((string)($step['approver_role'] ?? ''));

        if ($stepPegId > 0) {
            return $curPegId > 0 && $curPegId === $stepPegId;
        }

        $roleMatches = false;
        if ($stepJabId > 0 && in_array($stepJabId, $curJabIds, true)) {
            $roleMatches = true;
        } elseif ($stepRole !== '' && $curJabNama !== '' && (stripos($curJabNama, $stepRole) !== false || stripos($stepRole, $curJabNama) !== false)) {
            $roleMatches = true;
        }

        if (!$roleMatches) {
            return false;
        }

        if (self::isUnitScopedApproverRole($stepRole) && $applicantUnit !== '' && strcasecmp($applicantUnit, 'Yayasan') !== 0 && !empty($curUnits)) {
            foreach ($curUnits as $cu) {
                if (strcasecmp($cu, $applicantUnit) === 0 || strcasecmp($cu, 'Yayasan') === 0) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    /**
     * Ambil klasifikasi Support System / Guru & Atasan Langsung pegawai dari SK Penugasan aktif
     */
    public static function resolvePegawaiSupportAndAtasan(int $pegawaiId): array
    {
        $out = [
            'is_support'        => false,
            'jenis_pegawai'     => 'Guru',
            'atasan_pegawai_id' => 0,
            'jabatan_sk'        => '',
            'unit_sk'           => 'Yayasan',
        ];
        if ($pegawaiId <= 0) {
            return $out;
        }
        try {
            $row = self::db()->find("
                SELECT p.unit_tugas, p.jabatan, p.jenis_pegawai,
                       pp.atasan_pegawai_id, mj.nama AS sk_jabatan, mj.kategori AS sk_kategori, mu.nama AS sk_unit
                FROM `pegawai` p
                LEFT JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE p.id = ?
                ORDER BY pp.id DESC
                LIMIT 1
            ", [$pegawaiId]);
            if (!$row) {
                return $out;
            }
            $skKat = strtolower(trim((string)($row['sk_kategori'] ?? '')));
            $rawJp = strtolower(trim((string)($row['jenis_pegawai'] ?? '')));
            $rawJab = trim((string)($row['sk_jabatan'] ?? '')) !== '' ? trim((string)$row['sk_jabatan']) : trim((string)($row['jabatan'] ?? ''));

            $isSupport = ($skKat === 'support_system')
                || ($skKat === '' && (str_contains($rawJp, 'support') || str_contains($rawJp, 'staff') || str_contains($rawJp, 'staf')));
            $atasanId = !empty($row['atasan_pegawai_id']) ? (int)$row['atasan_pegawai_id'] : 0;
            if ($atasanId === $pegawaiId) {
                $atasanId = 0;
            }

            $out = [
                'is_support'        => $isSupport,
                'jenis_pegawai'     => $isSupport ? 'Support System' : 'Guru',
                'atasan_pegawai_id' => $atasanId,
                'jabatan_sk'        => $rawJab ?: ($isSupport ? 'Support System' : 'Guru'),
                'unit_sk'           => trim((string)($row['sk_unit'] ?? '')) ?: (trim((string)($row['unit_tugas'] ?? '')) ?: 'Yayasan'),
            ];
        } catch (Throwable $e) {}
        return $out;
    }

    /**
     * Ambil antrean & riwayat cuti bawahan untuk halaman Approve Cuti di Mobile GrowOne
     */
    public static function getMobileApprovalQueue(array $viewerContext): array
    {
        self::init();
        $curPegId = (int)($viewerContext['pegawai_id'] ?? 0);
        $isAdmin  = !empty($viewerContext['is_admin']);

        $pendingAll = self::getPengajuanList([
            'status'       => 'Pending',
            'bypass_scope' => true,
        ]);

        $myTurn = [];
        foreach ($pendingAll as $row) {
            if (!$isAdmin && $curPegId > 0 && (int)($row['pegawai_id'] ?? 0) === $curPegId) {
                continue;
            }
            $curStep = $row['current_step'] ?? null;
            $appUnit = trim((string)($row['sk_unit'] ?? ($row['unit_tugas'] ?? 'Yayasan'))) ?: 'Yayasan';
            if (self::isCurrentUserTurnForStep($curStep, $appUnit, $viewerContext)) {
                $myTurn[] = $row;
            }
        }

        $hasSubordinates = false;
        $subordinateRecent = [];
        if ($curPegId > 0) {
            try {
                $subCntRow = self::db()->find(
                    "SELECT COUNT(*) AS c FROM `pegawai_penugasan` WHERE `status` = 'Aktif' AND `atasan_pegawai_id` = ?",
                    [$curPegId]
                );
                $hasSubordinates = ((int)($subCntRow['c'] ?? 0)) > 0;
            } catch (Throwable $e) {}

            $allRows = self::getPengajuanList(['bypass_scope' => true]);
            foreach ($allRows as $r) {
                if ((int)($r['atasan_pegawai_id'] ?? 0) === $curPegId) {
                    $subordinateRecent[] = $r;
                    if (count($subordinateRecent) >= 20) {
                        break;
                    }
                }
            }
        }

        return [
            'my_turn'            => $myTurn,
            'subordinate_recent' => $subordinateRecent,
            'has_subordinates'   => $hasSubordinates || !empty($myTurn),
        ];
    }

    /**
     * Cek apakah role/jabatan penyetuju merupakan level unit (Kepala Sekolah / Waka / Koordinator Unit)
     */
    private static function isUnitScopedApproverRole(?string $roleName): bool
    {
        $r = strtolower(trim((string)$roleName));
        if ($r === '') {
            return false;
        }
        foreach (['yayasan', 'hrd', 'sdm', 'kepegawaian', 'direktur', 'bendahara yayasan', 'ketua yayasan', 'sekretaris yayasan', 'kepala divisi'] as $yk) {
            if (str_contains($r, $yk)) {
                return false;
            }
        }
        foreach (['kepala sekolah', 'kepsek', 'wakil kepala', 'waka', 'kepala unit', 'koordinator unit'] as $uk) {
            if (str_contains($r, $uk)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Cari daftar user_id & pegawai_id yang berwenang menyetujui suatu step pengajuan cuti
     */
    public static function resolveTargetApproversForStep(array $step, string $applicantUnit = ''): array
    {
        $userIds = [];
        $pegawaiIds = [];
        $matchedPegIds = [];

        $appPegId = !empty($step['approver_pegawai_id']) ? (int)$step['approver_pegawai_id'] : 0;
        $appJabId = !empty($step['approver_jabatan_id']) ? (int)$step['approver_jabatan_id'] : 0;
        $appRole  = trim((string)($step['approver_role'] ?? ''));
        $appUnit  = trim($applicantUnit);

        // 1. Jika ditentukan Pegawai Spesifik (termasuk hasil resolusi Atasan Langsung dari SK Penugasan)
        if ($appPegId > 0) {
            $matchedPegIds[] = $appPegId;
        } else {
            $unitScoped = self::isUnitScopedApproverRole($appRole);

            if ($appJabId > 0) {
                try {
                    $rows = self::db()->findAll("
                        SELECT p.id AS pegawai_id,
                               COALESCE(NULLIF(TRIM(CONVERT(mu.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''), CONVERT(p.unit_tugas USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'Yayasan') AS unit_eff
                        FROM `pegawai_penugasan` pp
                        INNER JOIN `pegawai` p ON p.id = pp.pegawai_id AND p.is_active = 1
                        LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                        WHERE pp.status = 'Aktif' AND pp.jabatan_id = ?
                    ", [$appJabId]);
                    foreach ($rows as $r) {
                        $uEff = trim((string)($r['unit_eff'] ?? ''));
                        if (!$unitScoped || $appUnit === '' || stripos($appUnit, 'yayasan') !== false || stripos($uEff, $appUnit) !== false || stripos($appUnit, $uEff) !== false || stripos($uEff, 'yayasan') !== false) {
                            $matchedPegIds[] = (int)$r['pegawai_id'];
                        }
                    }
                } catch (Throwable $e) {}
            }

            if (empty($matchedPegIds) && $appRole !== '') {
                try {
                    $likeRole = '%' . $appRole . '%';
                    $rows = self::db()->findAll("
                        SELECT DISTINCT p.id AS pegawai_id,
                               COALESCE(NULLIF(TRIM(CONVERT(mu.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''), CONVERT(p.unit_tugas USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'Yayasan') AS unit_eff
                        FROM `pegawai` p
                        LEFT JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
                        LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                        LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                        WHERE p.is_active = 1
                          AND (
                              CONVERT(mj.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                              OR CONVERT(p.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                          )
                    ", [$likeRole, $likeRole]);
                    foreach ($rows as $r) {
                        $uEff = trim((string)($r['unit_eff'] ?? ''));
                        if (!$unitScoped || $appUnit === '' || stripos($appUnit, 'yayasan') !== false || stripos($uEff, $appUnit) !== false || stripos($appUnit, $uEff) !== false || stripos($uEff, 'yayasan') !== false) {
                            $matchedPegIds[] = (int)$r['pegawai_id'];
                        }
                    }
                } catch (Throwable $e) {}
            }
        }

        $matchedPegIds = array_values(array_unique(array_filter($matchedPegIds, static fn($v) => $v > 0)));
        $pegawaiIds = $matchedPegIds;

        if (!empty($matchedPegIds)) {
            $ph = implode(',', array_fill(0, count($matchedPegIds), '?'));
            try {
                $uRows = self::db()->findAll("SELECT id FROM `users` WHERE is_active = 1 AND pegawai_id IN ({$ph})", $matchedPegIds);
                foreach ($uRows as $ur) {
                    $userIds[] = (int)$ur['id'];
                }
            } catch (Throwable $e) {}

            try {
                $pDetails = self::db()->findAll("SELECT id, email, nama FROM `pegawai` WHERE id IN ({$ph})", $matchedPegIds);
                foreach ($pDetails as $pd) {
                    $email = trim((string)($pd['email'] ?? ''));
                    $nama  = trim((string)($pd['nama'] ?? ''));
                    if ($email !== '') {
                        $uByEmail = self::db()->find("SELECT id FROM `users` WHERE is_active = 1 AND LOWER(email) = LOWER(?) LIMIT 1", [$email]);
                        if ($uByEmail) {
                            $userIds[] = (int)$uByEmail['id'];
                        }
                    }
                    if ($nama !== '') {
                        $uByName = self::db()->find("SELECT id FROM `users` WHERE is_active = 1 AND LOWER(TRIM(full_name)) = LOWER(?) LIMIT 1", [$nama]);
                        if ($uByName) {
                            $userIds[] = (int)$uByName['id'];
                        }
                    }
                }
            } catch (Throwable $e) {}
        }

        if (empty($userIds)) {
            try {
                $approverUsers = self::db()->findAll("
                    SELECT DISTINCT u.id, u.pegawai_id, u.allowed_jenjang
                    FROM `users` u
                    INNER JOIN `user_roles` ur ON ur.user_id = u.id
                    INNER JOIN `roles` r ON r.id = ur.role_id
                    LEFT JOIN `role_permissions` rp ON rp.role_id = r.id
                    LEFT JOIN `permissions` perm ON perm.id = rp.permission_id
                    WHERE u.is_active = 1
                      AND (r.slug IN ('super_admin', 'admin') OR perm.slug = 'cuti.approve')
                ");
                foreach ($approverUsers as $au) {
                    $allowed = trim((string)($au['allowed_jenjang'] ?? ''));
                    if ($allowed === '' || $appUnit === '' || stripos($appUnit, 'yayasan') !== false || stripos($allowed, $appUnit) !== false) {
                        $userIds[] = (int)$au['id'];
                        if (!empty($au['pegawai_id'])) {
                            $pegawaiIds[] = (int)$au['pegawai_id'];
                        }
                    }
                }
            } catch (Throwable $e) {}
        }

        return [
            'user_ids'              => array_values(array_unique(array_filter($userIds, static fn($v) => $v > 0))),
            'pegawai_ids'           => array_values(array_unique(array_filter($pegawaiIds, static fn($v) => $v > 0))),
            'hierarchy_pegawai_ids' => $matchedPegIds,
        ];
    }

    /**
     * Pastikan tabel cuti_approval_tokens tersedia secara idempoten (cached via schema stamp)
     */
    public static function ensureApprovalTokenTable(): void
    {
        if (self::$tokenTableChecked) {
            return;
        }
        self::$tokenTableChecked = true;
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('cuti_approval_tokens', 'v1')) {
            return;
        }
        try {
            $pdo = self::db()->getConnection();
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `cuti_approval_tokens` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `pengajuan_id` INT(11) NOT NULL,
                    `step_id` INT(11) DEFAULT NULL,
                    `step_order` INT(11) NOT NULL DEFAULT 1,
                    `approver_pegawai_id` INT(11) NOT NULL DEFAULT 0,
                    `approver_nama` VARCHAR(150) DEFAULT NULL,
                    `approver_jabatan` VARCHAR(150) DEFAULT NULL,
                    `token` VARCHAR(64) NOT NULL,
                    `used_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_cuti_tok_val` (`token`),
                    UNIQUE KEY `uk_cuti_tok_step_ap` (`pengajuan_id`, `step_order`, `approver_pegawai_id`),
                    KEY `idx_cuti_tok_peng` (`pengajuan_id`, `step_order`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('cuti_approval_tokens', 'v1');
            }
        } catch (Throwable $e) {
            error_log('CutiModel ensureApprovalTokenTable error: ' . $e->getMessage());
        }
    }

    /**
     * Bangun URL publik lengkap (untuk dikirim via WhatsApp / link approve langsung)
     */
    public static function buildPublicUrl(string $path): string
    {
        $cleanPath = '/' . ltrim($path, '/');
        if (defined('APP_URL') && trim((string)APP_URL) !== '') {
            return rtrim((string)APP_URL, '/') . $cleanPath;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'eportal.binainsanpalu.sch.id';
        return $scheme . '://' . $host . $cleanPath;
    }

    /**
     * Cek cepat apakah WA Gateway aktif dan terhubung
     */
    private static function isWaGatewayReady(): bool
    {
        try {
            if (!class_exists('WaGateway') && is_file(BASE_PATH . '/core/WaGateway.php')) {
                require_once BASE_PATH . '/core/WaGateway.php';
            }
            if (!class_exists('WaGateway') || !WaGateway::isEnabled()) {
                return false;
            }
            $cfg = WaGateway::getSettings();
            $prov = strtolower(trim((string)($cfg['wa_gateway_provider'] ?? 'self_hosted')));
            if ($prov === 'self_hosted' || $prov === 'baileys' || $prov === '') {
                $st = WaGateway::checkLocalServerStatus();
                return !empty($st['connected']);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Buat / ambil token unik Link Approve Cuti via WhatsApp untuk 1 tahap hierarki & 1 approver
     */
    public static function getOrCreateApprovalToken(
        int $pengajuanId,
        array $step,
        int $approverPegawaiId,
        string $approverNama,
        string $approverJabatan = ''
    ): string {
        self::init();
        self::ensureApprovalTokenTable();
        $stepOrder = max(1, (int)($step['step_order'] ?? 1));
        $stepId    = !empty($step['id']) ? (int)$step['id'] : null;

        $existing = self::db()->find(
            "SELECT token FROM `cuti_approval_tokens` WHERE `pengajuan_id` = ? AND `step_order` = ? AND `approver_pegawai_id` = ? LIMIT 1",
            [$pengajuanId, $stepOrder, $approverPegawaiId]
        );
        if ($existing && !empty($existing['token'])) {
            return (string)$existing['token'];
        }

        $tok = bin2hex(random_bytes(16));
        try {
            self::db()->query("
                INSERT IGNORE INTO `cuti_approval_tokens`
                (`pengajuan_id`, `step_id`, `step_order`, `approver_pegawai_id`, `approver_nama`, `approver_jabatan`, `token`)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ", [$pengajuanId, $stepId, $stepOrder, $approverPegawaiId, mb_substr($approverNama, 0, 145), mb_substr($approverJabatan, 0, 145), $tok]);
            $row = self::db()->find(
                "SELECT token FROM `cuti_approval_tokens` WHERE `pengajuan_id` = ? AND `step_order` = ? AND `approver_pegawai_id` = ? LIMIT 1",
                [$pengajuanId, $stepOrder, $approverPegawaiId]
            );
            return (string)($row['token'] ?? $tok);
        } catch (Throwable $e) {
            error_log('CutiModel token create error: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Resolve token Link Approve Cuti (/cuti-approve/{token})
     */
    public static function resolveApprovalToken(string $token): ?array
    {
        self::init();
        self::ensureApprovalTokenTable();
        $clean = trim($token);
        if ($clean === '' || !preg_match('/^[a-f0-9]{16,64}$/i', $clean)) {
            return null;
        }
        $tokRow = self::db()->find("SELECT * FROM `cuti_approval_tokens` WHERE `token` = ? LIMIT 1", [$clean]);
        if (!$tokRow) {
            return null;
        }
        $pengajuanId = (int)$tokRow['pengajuan_id'];
        $cuti = self::getPengajuanById($pengajuanId);
        if (!$cuti) {
            return null;
        }
        $steps = self::getPengajuanSteps($pengajuanId);
        $cuti['steps'] = $steps;

        $targetStep = null;
        $activePendingStep = null;
        foreach ($steps as $st) {
            if ((int)$st['step_order'] === (int)$tokRow['step_order']) {
                $targetStep = $st;
            }
            if ($activePendingStep === null && ($st['status'] ?? '') === 'Pending') {
                $activePendingStep = $st;
            }
        }

        return [
            'token_row'           => $tokRow,
            'cuti'                => $cuti,
            'target_step'         => $targetStep,
            'active_pending_step' => $activePendingStep,
        ];
    }

    /**
     * Kirim antrean WhatsApp yang ditunda setelah fastcgi_finish_request() agar tombol ajukan cuti tetap cepat
     */
    public static function flushDeferredWaQueue(): void
    {
        if (empty(self::$deferredWaQueue)) {
            return;
        }
        $queue = self::$deferredWaQueue;
        self::$deferredWaQueue = [];

        if (!self::isWaGatewayReady()) {
            return;
        }

        foreach ($queue as $job) {
            try {
                $phone = trim((string)($job['phone'] ?? ''));
                $body  = (string)($job['body'] ?? '');
                if ($phone !== '' && $body !== '') {
                    WaGateway::send($phone, $body, ['module' => 'kelola-cuti']);
                }
            } catch (Throwable $e) {
                error_log('CutiModel flushDeferredWaQueue error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Kirim pesan WhatsApp aman ke daftar pegawai_id (non-blocking bila WA offline)
     */
    private static function sendWaNotificationToPegawaiIds(array $pegawaiIds, string $message, int $maxRecipients = 5): void
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
            if (empty($ids) || !self::isWaGatewayReady()) {
                return;
            }
            $ids = array_slice($ids, 0, max(1, $maxRecipients));
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $rows = self::db()->findAll("SELECT id, no_wa FROM `pegawai` WHERE id IN ({$ph}) AND no_wa IS NOT NULL AND TRIM(no_wa) <> ''", $ids);
            $sentPhones = [];
            foreach ($rows as $r) {
                $phone = trim((string)($r['no_wa'] ?? ''));
                if ($phone === '' || isset($sentPhones[$phone])) {
                    continue;
                }
                $sentPhones[$phone] = true;
                WaGateway::send($phone, $message, ['module' => 'kelola-cuti']);
            }
        } catch (Throwable $e) {
            error_log('CutiModel WA notify skipped: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi real-time (Lonceng + WebPush) DAN WhatsApp + Link Approve Langsung
     * secara ketat sesuai Hierarki Approval Cuti untuk tahap aktif.
     */
    public static function notifyApproversForStep(int $pengajuanId, array $step, bool $deferAsync = false, bool $includePortalNotif = true): array
    {
        $summary = ['wa_sent' => 0, 'wa_failed' => 0, 'wa_skipped' => 0, 'wa_queued' => 0, 'recipients' => []];
        try {
            $cuti = self::getPengajuanById($pengajuanId);
            if (!$cuti) {
                return $summary;
            }

            $cutiUnit = (string)($cuti['unit_tugas'] ?? '');
            $targets = self::resolveTargetApproversForStep($step, $cutiUnit);

            $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (file_exists($notifModelPath)) {
                require_once $notifModelPath;
            }

            $stepOrder = (int)($step['step_order'] ?? 1);
            $stepNama  = trim((string)($step['step_nama'] ?? ('Tahap ' . $stepOrder)));
            $stepRole  = trim((string)($step['approver_role'] ?? $stepNama));
            $isInfoOnly = (($step['tipe_step'] ?? '') === 'Mengetahui');
            $tglDisp   = self::formatTanggalCutiDisplay($cuti);
            $noCuti    = trim((string)($cuti['nomor_pengajuan'] ?? ('CT-' . $pengajuanId)));
            $alasanSingkat = mb_strimwidth(trim((string)($cuti['alasan'] ?? '')), 0, 140, '...');
            $applicantPid  = (int)($cuti['pegawai_id'] ?? 0);

            $pegMeta       = self::resolvePegawaiSupportAndAtasan($applicantPid);
            $isSupportCuti = !empty($pegMeta['is_support']);
            $atasanPegId   = !empty($step['approver_pegawai_id'])
                ? (int)$step['approver_pegawai_id']
                : (int)($pegMeta['atasan_pegawai_id'] ?? 0);
            $isAtasanStep  = self::isAtasanLangsungRole($stepRole)
                || ($atasanPegId > 0 && !empty($step['approver_pegawai_id']) && (int)$step['approver_pegawai_id'] === (int)($pegMeta['atasan_pegawai_id'] ?? 0));
            $mobileApproveUrl = self::buildPublicUrl('/mobile/approve-cuti?highlight=' . $pengajuanId);

            if ($includePortalNotif && class_exists('PusatNotifikasiModel')) {
                if ($isSupportCuti && $isAtasanStep && $atasanPegId > 0) {
                    $applicantUids = PusatNotifikasiModel::resolveUserIdsForPegawaiIds([$applicantPid]);
                    $atasanUids = PusatNotifikasiModel::resolveUserIdsForPegawaiIds([$atasanPegId]);
                    if (!empty($applicantUids) && count($atasanUids) > 1) {
                        $filteredAtasan = array_values(array_diff($atasanUids, $applicantUids));
                        if (!empty($filteredAtasan)) {
                            $atasanUids = $filteredAtasan;
                        }
                    }

                    // 1. Notifikasi langsung ke lonceng Mobile GrowOne (dan Push) Atasan Langsung
                    if (!empty($atasanUids) || $atasanPegId !== $applicantPid) {
                        PusatNotifikasiModel::sendPersonalNotification(
                            $atasanUids,
                            [$atasanPegId],
                            [
                                'judul'           => $isInfoOnly
                                    ? "ℹ️ Info Cuti Bawahan: {$cuti['nama_pegawai']}"
                                    : "🏖️ Approve Cuti Bawahan: {$cuti['nama_pegawai']}",
                                'pesan'           => "[{$noCuti}] {$cuti['nama_pegawai']} ({$cuti['unit_tugas']}) mengajukan {$cuti['nama_jenis']} ({$cuti['jumlah_hari']} hari: {$tglDisp}). Alasan: {$alasanSingkat}. "
                                    . ($isInfoOnly ? 'Info untuk diketahui di GrowOne.' : 'Tap untuk langsung Setujui / Tolak di Mobile GrowOne.'),
                                'link_url'        => '/mobile/approve-cuti?highlight=' . $pengajuanId,
                                'link_label'      => $isInfoOnly ? 'Lihat di GrowOne' : 'Approve di GrowOne',
                                'prioritas'       => $isInfoOnly ? 'info' : 'warning',
                                'target_platform' => 'both',
                                'topic'           => 'cuti_support_atasan_mobile',
                                'unit'            => $cutiUnit,
                                'notify_admins'   => false,
                                'defer_web_push'  => $deferAsync,
                                'created_by'      => class_exists('Auth') ? Auth::id() : null,
                                'created_by_name' => $cuti['nama_pegawai'] ?? 'Sistem Cuti Pegawai',
                            ]
                        );
                    }

                    // 2. Notifikasi lonceng Web untuk Admin (kecuali Atasan Langsung agar tidak dobel)
                    $adminTargets = PusatNotifikasiModel::getAdminUserIdsForUnit($cutiUnit, ['cuti.approve']);
                    $adminUids = array_values(array_filter(
                        array_map('intval', $adminTargets['user_ids'] ?? []),
                        static fn($id) => $id > 0 && !in_array($id, $atasanUids, true) && !in_array($id, $applicantUids, true)
                    ));
                    if (!empty($adminUids)) {
                        PusatNotifikasiModel::sendPersonalNotification(
                            $adminUids,
                            [],
                            [
                                'judul'           => $isInfoOnly
                                    ? "Info Pengajuan Cuti (Mengetahui): {$cuti['nama_pegawai']}"
                                    : "Perlu Approval Cuti (Tahap {$stepOrder}): {$cuti['nama_pegawai']}",
                                'pesan'           => $isInfoOnly
                                    ? "[{$noCuti}] {$cuti['nama_pegawai']} ({$cuti['unit_tugas']}) mengajukan {$cuti['nama_jenis']} ({$cuti['jumlah_hari']} hari: {$tglDisp}). Alasan: {$alasanSingkat}. Notifikasi ini hanya untuk diketahui (For Info) oleh Atasan Langsung."
                                    : "[{$noCuti}] {$cuti['nama_pegawai']} ({$cuti['unit_tugas']}) mengajukan {$cuti['nama_jenis']} ({$cuti['jumlah_hari']} hari: {$tglDisp}). Alasan: {$alasanSingkat}. Menunggu: {$stepNama}.",
                                'link_url'        => $isInfoOnly ? '/kelola-cuti?tab=pengajuan' : '/kelola-cuti?tab=approve',
                                'link_label'      => $isInfoOnly ? 'Lihat Detail Cuti' : 'Proses Approval Cuti',
                                'prioritas'       => $isInfoOnly ? 'info' : 'warning',
                                'target_platform' => 'web',
                                'topic'           => $isInfoOnly ? 'cuti_pegawai_info' : 'cuti_pegawai_approval',
                                'unit'            => $cutiUnit,
                                'notify_admins'   => false,
                                'defer_web_push'  => $deferAsync,
                                'created_by'      => class_exists('Auth') ? Auth::id() : null,
                                'created_by_name' => $cuti['nama_pegawai'] ?? 'Sistem Cuti Pegawai',
                            ]
                        );
                    }
                } else {
                    PusatNotifikasiModel::sendPersonalNotification(
                        $targets['user_ids'],
                        $targets['pegawai_ids'],
                        [
                            'judul'            => $isInfoOnly
                                ? "Info Pengajuan Cuti (Mengetahui): {$cuti['nama_pegawai']}"
                                : "Perlu Approval Cuti (Tahap {$stepOrder}): {$cuti['nama_pegawai']}",
                            'pesan'            => $isInfoOnly
                                ? "[{$noCuti}] {$cuti['nama_pegawai']} ({$cuti['unit_tugas']}) mengajukan {$cuti['nama_jenis']} ({$cuti['jumlah_hari']} hari: {$tglDisp}). Alasan: {$alasanSingkat}. Notifikasi ini hanya untuk diketahui (For Info) oleh Atasan Langsung."
                                : "[{$noCuti}] {$cuti['nama_pegawai']} ({$cuti['unit_tugas']}) mengajukan {$cuti['nama_jenis']} ({$cuti['jumlah_hari']} hari: {$tglDisp}). Alasan: {$alasanSingkat}. Menunggu: {$stepNama}.",
                            'link_url'         => $isInfoOnly ? '/kelola-cuti?tab=pengajuan' : '/kelola-cuti?tab=approve',
                            'link_label'       => $isInfoOnly ? 'Lihat Detail Cuti' : 'Proses Approval Cuti',
                            'prioritas'        => $isInfoOnly ? 'info' : 'warning',
                            'target_platform'  => 'both',
                            'topic'            => $isInfoOnly ? 'cuti_pegawai_info' : 'cuti_pegawai_approval',
                            'unit'             => $cutiUnit,
                            'notify_admins'    => true,
                            'admin_perm_slugs' => ['cuti.approve'],
                            'defer_web_push'   => $deferAsync,
                            'created_by'       => class_exists('Auth') ? Auth::id() : null,
                            'created_by_name'  => $cuti['nama_pegawai'] ?? 'Sistem Cuti Pegawai',
                        ]
                    );
                }
            }

            // Pilih penerima WhatsApp SECARA KETAT mengikuti Hierarki Approval Cuti tahap ini!
            $waPegIds = $targets['hierarchy_pegawai_ids'] ?? [];
            if ($applicantPid > 0 && count($waPegIds) > 1) {
                $waPegIds = array_values(array_filter($waPegIds, static fn($pid) => (int)$pid !== $applicantPid));
            }
            if (empty($waPegIds) && !$isInfoOnly) {
                $waPegIds = array_values(array_filter($targets['pegawai_ids'] ?? [], static fn($pid) => (int)$pid !== $applicantPid));
            }
            if (empty($waPegIds)) {
                return $summary;
            }

            $waPegIds = array_slice(array_values(array_unique(array_map('intval', $waPegIds))), 0, 5);
            $ph = implode(',', array_fill(0, count($waPegIds), '?'));
            $pegRows = self::db()->findAll(
                "SELECT id, nama, gelar, jabatan, no_wa FROM `pegawai` WHERE id IN ({$ph})",
                $waPegIds
            );

            $hasAnyWa = false;
            foreach ($pegRows as $pr) {
                if (trim((string)($pr['no_wa'] ?? '')) !== '') {
                    $hasAnyWa = true;
                    break;
                }
            }
            if (!$hasAnyWa && !$isInfoOnly && !empty($targets['pegawai_ids'])) {
                $fallbackIds = array_slice(array_values(array_unique(array_filter(
                    array_map('intval', $targets['pegawai_ids']),
                    static fn($pid) => $pid > 0 && $pid !== $applicantPid
                ))), 0, 3);
                if (!empty($fallbackIds)) {
                    $ph2 = implode(',', array_fill(0, count($fallbackIds), '?'));
                    $pegRows = self::db()->findAll(
                        "SELECT id, nama, gelar, jabatan, no_wa FROM `pegawai` WHERE id IN ({$ph2})",
                        $fallbackIds
                    );
                }
            }

            $waReady = $deferAsync ? true : self::isWaGatewayReady();
            $sentPhones = [];
            $pelimpahan = trim((string)($cuti['pelimpahan_tugas'] ?? ''));

            foreach ($pegRows as $pr) {
                $apPid  = (int)$pr['id'];
                $gelar  = trim((string)($pr['gelar'] ?? ''));
                $apNama = trim((string)$pr['nama'] . ($gelar !== '' && stripos((string)$pr['nama'], $gelar) === false ? ', ' . $gelar : ''));
                $apJab  = trim((string)($pr['jabatan'] ?? '')) ?: $stepRole;
                $phone  = trim((string)($pr['no_wa'] ?? ''));

                $approveUrl = '';
                if (!$isInfoOnly) {
                    $tok = self::getOrCreateApprovalToken($pengajuanId, $step, $apPid, $apNama, $apJab);
                    if ($tok !== '') {
                        $approveUrl = self::buildPublicUrl('/cuti-approve/' . rawurlencode($tok));
                    }
                }
                $portalDetailUrl = self::buildPublicUrl('/kelola-cuti?tab=' . ($isInfoOnly ? 'pengajuan' : 'approve'));

                if ($phone === '') {
                    $summary['wa_skipped']++;
                    continue;
                }
                if (isset($sentPhones[$phone])) {
                    continue;
                }
                $sentPhones[$phone] = true;
                $summary['recipients'][] = $apNama;

                if ($isInfoOnly) {
                    $waBody = "*ℹ️ INFO PENGAJUAN CUTI (MENGETAHUI)*\n\n"
                        . "Yth. *{$apNama}*\n"
                        . "No. Cuti : {$noCuti}\n"
                        . "Pemohon  : *{$cuti['nama_pegawai']}*\n"
                        . "Unit     : {$cuti['unit_tugas']}\n"
                        . "Jenis    : {$cuti['nama_jenis']}\n"
                        . "Tanggal  : {$tglDisp} ({$cuti['jumlah_hari']} hari)\n"
                        . ($pelimpahan !== '' ? "Pengganti: {$pelimpahan}\n" : '')
                        . "Alasan   : {$alasanSingkat}\n\n"
                        . "Detail di Portal:\n{$portalDetailUrl}\n\n"
                        . "_Pemberitahuan otomatis sesuai Hierarki Cuti (Mengetahui / For Info — tidak memerlukan klik persetujuan)._";
                } else {
                    $growOneLine = ($isSupportCuti && $isAtasanStep)
                        ? "\n\nAtau approve langsung di Mobile GrowOne:\n{$mobileApproveUrl}"
                        : '';
                    $waBody = "*🏖️ PERMOHONAN APPROVAL CUTI (TAHAP {$stepOrder})*\n\n"
                        . "Yth. *{$apNama}* ({$stepRole})\n"
                        . "No. Cuti : {$noCuti}\n"
                        . "Pemohon  : *{$cuti['nama_pegawai']}*\n"
                        . "Unit     : {$cuti['unit_tugas']}\n"
                        . "Jenis    : {$cuti['nama_jenis']}\n"
                        . "Tanggal  : {$tglDisp} ({$cuti['jumlah_hari']} hari)\n"
                        . ($pelimpahan !== '' ? "Pengganti: {$pelimpahan}\n" : '')
                        . "Alasan   : {$alasanSingkat}\n"
                        . "Tahap    : *Tahap {$stepOrder} — {$stepNama}*\n\n"
                        . "Klik *Link Approve Langsung* di bawah ini untuk menyetujui atau menolak pengajuan:\n"
                        . ($approveUrl !== '' ? $approveUrl : $portalDetailUrl)
                        . $growOneLine . "\n\n"
                        . "_Tautan ini khusus untuk giliran approval Anda sesuai Hierarki Cuti Portal BIP._";
                }

                if ($deferAsync) {
                    self::$deferredWaQueue[] = ['phone' => $phone, 'body' => $waBody];
                    $summary['wa_queued']++;
                } elseif (!$waReady) {
                    $summary['wa_failed']++;
                } else {
                    $wRes = WaGateway::send($phone, $waBody, ['module' => 'kelola-cuti']);
                    if (!empty($wRes['success'])) {
                        $summary['wa_sent']++;
                    } else {
                        $summary['wa_failed']++;
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('CutiModel notifyApproversForStep error: ' . $e->getMessage());
        }
        return $summary;
    }

    /**
     * Kirim notifikasi progres persetujuan tahap menengah ke pegawai pemohon (Lonceng + WA)
     */
    public static function notifyApplicantStepProgress(int $pengajuanId, int $stepOrder, string $stepNama, string $approverName, string $nextStepNama): void
    {
        try {
            $cuti = self::getPengajuanById($pengajuanId);
            if (!$cuti) {
                return;
            }
            $pegawaiId = (int)$cuti['pegawai_id'];
            $noCuti = trim((string)($cuti['nomor_pengajuan'] ?? ('CT-' . $pengajuanId)));
            $tglDisp = self::formatTanggalCutiDisplay($cuti);

            $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (file_exists($notifModelPath)) {
                require_once $notifModelPath;
                PusatNotifikasiModel::sendPersonalNotification(
                    [],
                    [$pegawaiId],
                    [
                        'judul'           => "Progres Cuti Tahap {$stepOrder} Disetujui",
                        'pesan'           => "[{$noCuti}] Pengajuan {$cuti['nama_jenis']} Anda ({$tglDisp}) telah disetujui pada Tahap {$stepOrder} ({$stepNama}) oleh {$approverName}. Menunggu: {$nextStepNama}.",
                        'link_url'        => '/mobile/cuti',
                        'link_label'      => 'Lihat Status Cuti',
                        'prioritas'       => 'info',
                        'target_platform' => 'both',
                        'topic'           => 'cuti_pegawai_progress',
                        'created_by'      => class_exists('Auth') ? Auth::id() : null,
                        'created_by_name' => $approverName,
                    ]
                );
            }

            $mobileUrl = self::buildPublicUrl('/mobile/cuti');
            $waMsg = "*⏳ PROGRES APPROVAL CUTI PEGAWAI*\n\n"
                . "No. Cuti : {$noCuti}\n"
                . "Pegawai  : *{$cuti['nama_pegawai']}*\n"
                . "Jenis    : {$cuti['nama_jenis']}\n"
                . "Tanggal  : {$tglDisp} ({$cuti['jumlah_hari']} hari)\n"
                . "Status   : ✅ Tahap {$stepOrder} ({$stepNama}) disetujui oleh {$approverName}\n"
                . "Lanjut   : Menunggu *{$nextStepNama}*\n\n"
                . "Pantau status cuti Anda di:\n{$mobileUrl}";
            self::sendWaNotificationToPegawaiIds([$pegawaiId], $waMsg, 1);
        } catch (Throwable $e) {
            error_log('CutiModel notifyApplicantStepProgress error: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi hasil akhir (Disetujui / Ditolak) kembali ke pegawai pemohon cuti (Lonceng + WebPush + WhatsApp)
     */
    public static function notifyApplicantResult(int $pengajuanId, string $keputusan, string $approverName, string $catatan = ''): void
    {
        try {
            $cuti = self::getPengajuanById($pengajuanId);
            if (!$cuti) {
                return;
            }
            $pegawaiId = (int)$cuti['pegawai_id'];
            $userIds = [];

            try {
                $uRow = self::db()->find("SELECT id FROM `users` WHERE is_active = 1 AND pegawai_id = ? LIMIT 1", [$pegawaiId]);
                if ($uRow) {
                    $userIds[] = (int)$uRow['id'];
                } elseif (!empty($cuti['email'])) {
                    $uEmail = self::db()->find("SELECT id FROM `users` WHERE is_active = 1 AND LOWER(email) = LOWER(?) LIMIT 1", [$cuti['email']]);
                    if ($uEmail) {
                        $userIds[] = (int)$uEmail['id'];
                    }
                }
            } catch (Throwable $e) {}

            $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (file_exists($notifModelPath)) {
                require_once $notifModelPath;
            }

            $isApproved = ($keputusan === 'Disetujui');
            $tglDisp = self::formatTanggalCutiDisplay($cuti);
            $noCuti = trim((string)($cuti['nomor_pengajuan'] ?? ('CT-' . $pengajuanId)));
            $judul = $isApproved
                ? "✅ Pengajuan {$cuti['nama_jenis']} Disetujui"
                : "❌ Pengajuan {$cuti['nama_jenis']} Ditolak";
            $pesan = $isApproved
                ? "[{$noCuti}] Pengajuan {$cuti['nama_jenis']} Anda ({$cuti['jumlah_hari']} hari: {$tglDisp}) telah DISETUJUI oleh {$approverName}." . ($catatan !== '' ? " Catatan: {$catatan}" : '')
                : "[{$noCuti}] Pengajuan {$cuti['nama_jenis']} Anda ({$cuti['jumlah_hari']} hari: {$tglDisp}) DITOLAK oleh {$approverName}." . ($catatan !== '' ? " Alasan: {$catatan}" : '');

            if (class_exists('PusatNotifikasiModel')) {
                PusatNotifikasiModel::sendPersonalNotification(
                    $userIds,
                    [$pegawaiId],
                    [
                        'judul'           => $judul,
                        'pesan'           => $pesan,
                        'link_url'        => '/mobile/cuti',
                        'link_label'      => 'Lihat Status Cuti',
                        'prioritas'       => $isApproved ? 'success' : 'urgent',
                        'target_platform' => 'both',
                        'topic'           => 'cuti_pegawai_result',
                        'created_by'      => class_exists('Auth') ? Auth::id() : null,
                        'created_by_name' => $approverName,
                    ]
                );
            }

            // Kirim juga notifikasi WhatsApp hasil akhir ke pegawai pemohon
            $waStatus  = $isApproved ? '✅ *DISETUJUI*' : '❌ *DITOLAK*';
            $mobileUrl = self::buildPublicUrl('/mobile/cuti');
            $saldoInfo = ($isApproved && !empty($cuti['potong_kuota_tahunan']))
                ? "\nSisa Saldo Cuti Tahunan : *" . (int)($cuti['saldo_saat_ini'] ?? 0) . " hari*"
                : '';
            $waMsg = "*STATUS PENGAJUAN CUTI PEGAWAI*\n\n"
                . "Status   : {$waStatus}\n"
                . "No. Cuti : {$noCuti}\n"
                . "Pegawai  : *{$cuti['nama_pegawai']}*\n"
                . "Jenis    : {$cuti['nama_jenis']}\n"
                . "Tanggal  : {$tglDisp} ({$cuti['jumlah_hari']} hari)\n"
                . "Oleh     : {$approverName}"
                . ($catatan !== '' ? "\nCatatan  : {$catatan}" : '')
                . $saldoInfo
                . "\n\nLihat detail & cetak surat cuti di:\n{$mobileUrl}";
            self::sendWaNotificationToPegawaiIds([$pegawaiId], $waMsg, 1);
        } catch (Throwable $e) {
            error_log('CutiModel notifyApplicantResult error: ' . $e->getMessage());
        }
    }

    /**
     * Ambil daftar Log Pengurangan Cuti & Mutasi Saldo Cuti
     */
    public static function getLogList(array $filters = []): array
    {
        self::init();
        $where = ["1=1"];
        $params = [];
        if (Auth::isPersonalScope()) {
            $where[] = Auth::personalPegawaiSqlCondition('l.pegawai_id', $params);
        }

        if (!empty($filters['tipe'])) {
            if ($filters['tipe'] === 'pengurangan') {
                $where[] = "(l.perubahan < 0 OR l.jenis_mutasi LIKE '%Pengurangan%')";
            } elseif ($filters['tipe'] === 'penambahan') {
                $where[] = "l.perubahan > 0";
            } else {
                $where[] = "l.tipe = ?";
                $params[] = $filters['tipe'];
            }
        }

        if (!empty($filters['pegawai_id'])) {
            $where[] = "l.pegawai_id = ?";
            $params[] = (int)$filters['pegawai_id'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR l.keterangan LIKE ? OR l.jenis_mutasi LIKE ? OR cp.nomor_pengajuan LIKE ?)";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereSql = implode(' AND ', $where);

        return self::db()->findAll("
            SELECT 
                l.*,
                p.nama as nama_pegawai, p.gelar, p.niy, p.unit_tugas, p.jabatan,
                cp.nomor_pengajuan, cp.tanggal_mulai, cp.tanggal_selesai, cp.jumlah_hari
            FROM `cuti_log` l
            JOIN `pegawai` p ON p.id = l.pegawai_id
            LEFT JOIN `cuti_pengajuan` cp ON cp.id = l.pengajuan_id
            WHERE {$whereSql}
            ORDER BY l.id DESC
            LIMIT 300
        ", $params);
    }
}

