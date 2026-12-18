<?php
/**
 * PenggajianModel - Model Modul Penggajian (Group Keuangan)
 * Portal BIP
 *
 * Fitur Utama:
 * 1. Referensi Gaji Default (penggajian_jenis) & Komponen Per Pegawai (penggajian_pegawai_komponen)
 * 2. Grup Penggajian (penggajian_grup) berdasarkan periode tanggal
 * 3. Tarik Data Absen Pegawai + Data Jurnal (dibedakan: Jurnal Guru vs Jurnal Staff)
 * 4. Kalkulasi otomatis Pendapatan, Potongan, Gaji Bersih, Slip & Rekapitulasi
 */

class PenggajianModel
{
    private static bool $initialized = false;

    public static function db(): Database
    {
        return Database::getInstance();
    }

    public static function basisOptions(): array
    {
        return [
            'tetap'               => 'Tetap / Bulanan (1x)',
            'per_hadir'           => 'Per Hari Hadir (Absen Kehadiran)',
            'per_hadir_tepat'     => 'Per Hari Hadir Tepat Waktu',
            'per_terlambat'       => 'Per Kejadian Terlambat (Absen)',
            'per_alpa'            => 'Per Hari Alpa (Absen)',
            'per_sesi_guru'       => 'Per Jumlah Jurnal PIC / Sesi (Jurnal Guru)',
            'per_pic_guru'        => 'Per Jumlah Kelas/Mapel PIC (Penugasan Guru)',
            'per_jp_guru'         => 'Per JP (Jurnal Guru)',
            'per_sesi_staff'      => 'Per Sesi / Aktivitas (Jurnal Support System)',
            'persen_jurnal_staff' => 'Persentase Ketuntasan Jurnal (Jurnal Support System %)',
        ];
    }

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $pdo = self::db()->getConnection();

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `penggajian_jenis` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(40) NOT NULL,
                `nama` VARCHAR(150) NOT NULL,
                `kategori` ENUM('pendapatan','potongan') NOT NULL DEFAULT 'pendapatan',
                `basis_hitung` ENUM('tetap','per_hadir','per_hadir_tepat','per_terlambat','per_alpa','per_jp_guru','per_sesi_guru','per_pic_guru','per_sesi_staff','persen_jurnal_staff') NOT NULL DEFAULT 'tetap',
                `nominal_default` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `target_kategori` ENUM('semua','guru','staff') NOT NULL DEFAULT 'semua',
                `is_default_aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `urutan` INT(11) NOT NULL DEFAULT 10,
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_penggajian_jenis_kode` (`kode`),
                KEY `idx_pj_kategori` (`kategori`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `penggajian_default_aturan` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `jenis_pegawai` VARCHAR(60) NOT NULL DEFAULT 'semua',
                `jabatan` VARCHAR(120) NOT NULL DEFAULT '',
                `jenis_gaji_id` INT(11) NOT NULL,
                `nominal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_pda_rule` (`jenis_pegawai`, `jabatan`, `jenis_gaji_id`),
                KEY `idx_pda_jenis_gaji` (`jenis_gaji_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `penggajian_pegawai_komponen` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                `jenis_gaji_id` INT(11) NOT NULL,
                `nominal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `catatan` VARCHAR(255) DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_ppk_peg_jenis` (`pegawai_id`, `jenis_gaji_id`),
                KEY `idx_ppk_pegawai` (`pegawai_id`),
                KEY `idx_ppk_jenis` (`jenis_gaji_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `penggajian_grup` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_grup` VARCHAR(60) NOT NULL,
                `nama_grup` VARCHAR(180) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `periode_awal` DATE NOT NULL,
                `periode_akhir` DATE NOT NULL,
                `unit_filter` VARCHAR(80) DEFAULT NULL,
                `kategori_filter` ENUM('semua','guru','staff') NOT NULL DEFAULT 'semua',
                `status` ENUM('draft','final','dibayar') NOT NULL DEFAULT 'draft',
                `catatan` VARCHAR(255) DEFAULT NULL,
                `last_pulled_at` DATETIME DEFAULT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_pg_kode` (`kode_grup`),
                KEY `idx_pg_periode` (`tahun`, `bulan`),
                KEY `idx_pg_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `penggajian_detail` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `grup_id` INT(11) NOT NULL,
                `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                `nama_pegawai` VARCHAR(160) NOT NULL,
                `niy` VARCHAR(60) DEFAULT NULL,
                `jabatan` VARCHAR(120) DEFAULT NULL,
                `unit_tugas` VARCHAR(100) DEFAULT NULL,
                `kategori_pegawai` ENUM('guru','staff') NOT NULL DEFAULT 'guru',
                `hari_kerja` INT(11) NOT NULL DEFAULT 0,
                `hadir` INT(11) NOT NULL DEFAULT 0,
                `hadir_tepat_waktu` INT(11) NOT NULL DEFAULT 0,
                `terlambat` INT(11) NOT NULL DEFAULT 0,
                `izin` INT(11) NOT NULL DEFAULT 0,
                `sakit` INT(11) NOT NULL DEFAULT 0,
                `cuti` INT(11) NOT NULL DEFAULT 0,
                `tugas_luar` INT(11) NOT NULL DEFAULT 0,
                `alpa` INT(11) NOT NULL DEFAULT 0,
                `jurnal_guru_sesi` INT(11) NOT NULL DEFAULT 0,
                `jurnal_guru_pic` INT(11) NOT NULL DEFAULT 0,
                `jurnal_guru_jp` INT(11) NOT NULL DEFAULT 0,
                `jurnal_staff_sesi` INT(11) NOT NULL DEFAULT 0,
                `jurnal_staff_selesai` INT(11) NOT NULL DEFAULT 0,
                `jurnal_staff_persen` DECIMAL(5,1) NOT NULL DEFAULT 0.0,
                `rincian_json` LONGTEXT DEFAULT NULL,
                `total_pendapatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `total_potongan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `penyesuaian_lain` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `gaji_bersih` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `catatan` VARCHAR(255) DEFAULT NULL,
                `status_bayar` ENUM('belum','sudah') NOT NULL DEFAULT 'belum',
                `paid_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_pd_grup_peg` (`grup_id`, `pegawai_id`),
                KEY `idx_pd_grup_kat` (`grup_id`, `kategori_pegawai`),
                KEY `idx_pd_pegawai` (`pegawai_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Migrasi kolom tambahan idempoten (jurnal_guru_pic, jurnal_staff_persen & enum basis_hitung)
        try {
            $chkPic = $pdo->query("SHOW COLUMNS FROM `penggajian_detail` LIKE 'jurnal_guru_pic'")->fetchAll();
            if (empty($chkPic)) {
                $pdo->exec("ALTER TABLE `penggajian_detail` ADD COLUMN `jurnal_guru_pic` INT(11) NOT NULL DEFAULT 0 AFTER `jurnal_guru_sesi`");
            }
            $chkPersen = $pdo->query("SHOW COLUMNS FROM `penggajian_detail` LIKE 'jurnal_staff_persen'")->fetchAll();
            if (empty($chkPersen)) {
                $pdo->exec("ALTER TABLE `penggajian_detail` ADD COLUMN `jurnal_staff_persen` DECIMAL(5,1) NOT NULL DEFAULT 0.0 AFTER `jurnal_staff_selesai`");
            }
            $chkRiwJab = $pdo->query("SHOW COLUMNS FROM `penggajian_detail` LIKE 'riwayat_jabatan_json'")->fetchAll();
            if (empty($chkRiwJab)) {
                $pdo->exec("ALTER TABLE `penggajian_detail` ADD COLUMN `riwayat_jabatan_json` LONGTEXT DEFAULT NULL AFTER `rincian_json`");
            }
            $colBasis = $pdo->query("SHOW COLUMNS FROM `penggajian_jenis` LIKE 'basis_hitung'")->fetch(PDO::FETCH_ASSOC);
            if ($colBasis && (stripos((string)($colBasis['Type'] ?? ''), 'per_pic_guru') === false || stripos((string)($colBasis['Type'] ?? ''), 'persen_jurnal_staff') === false)) {
                $pdo->exec("ALTER TABLE `penggajian_jenis` MODIFY COLUMN `basis_hitung` ENUM('tetap','per_hadir','per_hadir_tepat','per_terlambat','per_alpa','per_jp_guru','per_sesi_guru','per_pic_guru','per_sesi_staff','persen_jurnal_staff') NOT NULL DEFAULT 'tetap'");
            }
        } catch (Throwable $e) {}

        self::seedDefaultJenis();
        self::ensureModuleAndPermissions();
    }

    private static function seedDefaultJenis(): void
    {
        $pdo = self::db()->getConnection();

        // Jalankan seed default hanya sekali saat instalasi awal,
        // agar komponen gaji yang sengaja dihapus admin tidak muncul kembali saat refresh.
        $alreadySeeded = false;
        try {
            $seedFlag = self::db()->find("SELECT setting_value FROM `settings` WHERE setting_key = 'penggajian_default_jenis_seeded' LIMIT 1");
            if ($seedFlag && (string)($seedFlag['setting_value'] ?? '') === '1') {
                $alreadySeeded = true;
            }
        } catch (Throwable $e) {
            $cnt = (int)(self::db()->find("SELECT COUNT(*) AS c FROM `penggajian_jenis`")['c'] ?? 0);
            if ($cnt > 0) {
                $alreadySeeded = true;
            }
        }

        if ($alreadySeeded) {
            return;
        }

        $defaults = [
            ['GAPOK', 'Gaji Pokok', 'pendapatan', 'tetap', 1500000, 'semua', 1, 1, 'Gaji pokok bulanan sesuai jenis pegawai / jabatan'],
            ['TUNJ_JABATAN', 'Tunjangan Jabatan', 'pendapatan', 'tetap', 300000, 'semua', 1, 2, 'Tunjangan jabatan / amanah pegawai'],
            ['TUNJ_HADIR', 'Kehadiran', 'pendapatan', 'per_hadir', 25000, 'semua', 1, 3, 'Tunjangan kehadiran dihitung dari jumlah hari hadir absen'],
            ['TUNJ_KINERJA_GURU', 'Tunjangan Kinerja (Jurnal Guru / PIC)', 'pendapatan', 'per_sesi_guru', 10000, 'guru', 1, 4, 'Dihitung dari jumlah PIC / sesi jurnal guru terisi (misal 300 x Rp 10.000)'],
            ['INS_JURNAL_STAFF', 'Tunjangan Kinerja (Jurnal Support System)', 'pendapatan', 'per_sesi_staff', 5000, 'staff', 1, 5, 'Dihitung dari sesi terisi pada Jurnal Staff / Support System'],
            ['POT_BPJS_TK', 'Potongan BPJS Ketenagakerjaan', 'potongan', 'tetap', 0, 'semua', 1, 6, 'Iuran potongan BPJS Ketenagakerjaan per bulan'],
            ['POT_BPJS_KES', 'Potongan BPJS Kesehatan', 'potongan', 'tetap', 0, 'semua', 1, 7, 'Iuran potongan BPJS Kesehatan per bulan'],
            ['POT_TELAT', 'Potongan Keterlambatan', 'potongan', 'per_terlambat', 10000, 'semua', 1, 8, 'Potongan per keterlambatan absen'],
            ['POT_ALPA', 'Potongan Alpa', 'potongan', 'per_alpa', 50000, 'semua', 1, 9, 'Potongan per hari alpa absen'],
            ['POT_LAIN', 'Potongan Lainnya', 'potongan', 'tetap', 0, 'semua', 1, 10, 'Potongan koperasi / infaq / pinjaman / lainnya'],
        ];

        $stmt = $pdo->prepare("
            INSERT IGNORE INTO `penggajian_jenis`
            (`kode`, `nama`, `kategori`, `basis_hitung`, `nominal_default`, `target_kategori`, `is_default_aktif`, `urutan`, `keterangan`, `is_active`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");

        // Upgrade baris INS_JP_GURU versi awal jika ada & belum dikustom, ke Tunjangan Kinerja (Jurnal Guru / PIC)
        try {
            $oldGuru = self::db()->find("SELECT id FROM `penggajian_jenis` WHERE kode = 'INS_JP_GURU' LIMIT 1");
            $newGuru = self::db()->find("SELECT id FROM `penggajian_jenis` WHERE kode = 'TUNJ_KINERJA_GURU' LIMIT 1");
            if ($oldGuru && !$newGuru) {
                $pdo->prepare("
                    UPDATE `penggajian_jenis`
                    SET kode = 'TUNJ_KINERJA_GURU', nama = 'Tunjangan Kinerja (Jurnal Guru / PIC)', basis_hitung = 'per_sesi_guru', nominal_default = 10000,
                        keterangan = 'Dihitung dari jumlah PIC / sesi jurnal guru terisi (misal 300 x Rp 10.000)'
                    WHERE id = ?
                ")->execute([(int)$oldGuru['id']]);
            }
            $pdo->exec("UPDATE `penggajian_jenis` SET nama = 'Tunjangan Kinerja (Jurnal Support System)' WHERE kode = 'INS_JURNAL_STAFF' AND nama = 'Insentif Jurnal Aktivitas Staff'");
            $pdo->exec("UPDATE `penggajian_jenis` SET nama = 'Kehadiran' WHERE kode = 'TUNJ_HADIR' AND nama = 'Uang Transport & Kehadiran'");
            $pdo->exec("UPDATE `penggajian_jenis` SET nama = 'Tunjangan Jabatan' WHERE kode = 'TUNJ_JABATAN' AND nama = 'Tunjangan Jabatan / Amanah'");
            $pdo->exec("UPDATE `penggajian_jenis` SET nama = 'Potongan Lainnya', is_default_aktif = 1 WHERE kode = 'POT_LAIN' AND nama LIKE 'Potongan BPJS%'");
        } catch (Throwable $e) {}

        foreach ($defaults as $d) {
            $stmt->execute($d);
        }

        try {
            $pdo->prepare("
                INSERT INTO `settings` (`setting_key`, `setting_value`)
                VALUES ('penggajian_default_jenis_seeded', '1')
                ON DUPLICATE KEY UPDATE `setting_value` = '1'
            ")->execute();
        } catch (Throwable $e) {}
    }

    public static function ensureModuleAndPermissions(): void
    {
        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" /></svg>';

            $modRow = self::db()->find("SELECT id, module_group, route, is_active FROM `modules` WHERE slug = 'penggajian' LIMIT 1");
            if (!$modRow) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
                ", [
                    'Penggajian',
                    'penggajian',
                    'Kelola penggajian guru dan staff berbasis referensi komponen gaji, rekap absen, jurnal mengajar guru, dan jurnal aktivitas staff.',
                    'Keuangan',
                    $iconSvg,
                    '#059669',
                    '/penggajian',
                    65,
                ]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$modRow['id'];
                if (($modRow['module_group'] ?? '') !== 'Keuangan' || ($modRow['route'] ?? '') !== '/penggajian' || (int)($modRow['is_active'] ?? 0) !== 1) {
                    self::db()->query("UPDATE `modules` SET `module_group` = 'Keuangan', `route` = '/penggajian', `is_active` = 1, `updated_at` = NOW() WHERE id = ?", [$modId]);
                }
            }

            $perms = [
                ['penggajian.dashboard',        'Dashboard Penggajian',            'Melihat ringkasan statistik, total penggajian, dan grafik remunerasi'],
                ['penggajian.data.view',        'Lihat Data Gaji & Slip',          'Melihat daftar grup penggajian, rincian gaji guru/staff, dan pratinjau slip'],
                ['penggajian.data.create',      'Buat Grup Penggajian',            'Membuat grup periode penggajian baru dan inisialisasi daftar pegawai'],
                ['penggajian.data.update',      'Tarik Absen/Jurnal & Ubah Gaji',  'Menarik data absen dan jurnal guru/staff, hitung ulang, dan ubah rincian gaji'],
                ['penggajian.data.delete',      'Hapus Grup Penggajian',           'Menghapus grup periode penggajian beserta rinciannya'],
                ['penggajian.data.approve',     'Finalisasi & Pembayaran Gaji',    'Memfinalisasi grup gaji dan menandai status pembayaran gaji pegawai'],
                ['penggajian.data.export',      'Cetak Slip, Rekap & Ekspor CSV',  'Mencetak slip gaji, rekapitulasi grup gaji, dan ekspor CSV'],
                ['penggajian.referensi.view',   'Lihat Referensi Gaji',            'Melihat master jenis komponen gaji, aturan default jabatan, dan gaji per pegawai'],
                ['penggajian.referensi.create', 'Tambah Jenis & Aturan Gaji',      'Menambahkan master jenis komponen gaji dan aturan default jabatan/unit'],
                ['penggajian.referensi.update', 'Ubah Referensi & Gaji Pegawai',   'Mengubah nominal default, komponen khusus per pegawai, dan terapkan massal'],
                ['penggajian.referensi.delete', 'Hapus Jenis & Aturan Gaji',       'Menghapus komponen jenis gaji atau aturan default jabatan'],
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

            // Migrasi role_permissions dari slug legacy 2-bagian ke granular 3-bagian agar role existing tidak kehilangan akses
            $legacyMap = [
                'penggajian.view'    => ['penggajian.dashboard', 'penggajian.data.view', 'penggajian.data.export', 'penggajian.referensi.view'],
                'penggajian.create'  => ['penggajian.data.create', 'penggajian.referensi.create'],
                'penggajian.update'  => ['penggajian.data.update', 'penggajian.referensi.update'],
                'penggajian.delete'  => ['penggajian.data.delete', 'penggajian.referensi.delete'],
                'penggajian.approve' => ['penggajian.data.approve'],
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

            // Pastikan role Admin/Keuangan/Bendahara memiliki seluruh permission Penggajian
            foreach ($adminRoleIds as $rid) {
                foreach ($slugToId as $permId) {
                    $stmtGrantRp->execute([(int)$rid, (int)$permId]);
                }
            }

            if (class_exists('RBAC')) {
                RBAC::clearCache();
            }
        } catch (Throwable $e) {
            error_log('PenggajianModel::ensureModuleAndPermissions warning: ' . $e->getMessage());
        }
    }

    /**
     * Klasifikasi apakah pegawai termasuk Guru atau Support System (staff)
     */
    public static function classifyPegawaiKategori(array $pegawai, array $guruJournalIds = []): string
    {
        $pid = (int)($pegawai['id'] ?? $pegawai['pegawai_id'] ?? 0);
        $jenis = trim((string)($pegawai['jenis_pegawai'] ?? ''));
        $jabatan = trim((string)($pegawai['jabatan_efektif'] ?? ($pegawai['jabatan'] ?? '')));
        $jabKat = trim((string)($pegawai['jabatan_kategori'] ?? ''));

        if (strcasecmp($jenis, 'Guru') === 0) {
            return 'guru';
        }
        if (strcasecmp($jenis, 'Support System') === 0 || stripos($jenis, 'staff') !== false || stripos($jenis, 'staf') !== false) {
            return 'staff';
        }
        if ($jabKat === 'guru') {
            return 'guru';
        }
        if ($jabKat === 'support_system') {
            return 'staff';
        }
        if (stripos($jabatan, 'guru') !== false || stripos($jabatan, 'wali kelas') !== false || stripos($jabatan, 'ustadz') !== false) {
            return 'guru';
        }
        if ($pid > 0 && isset($guruJournalIds[$pid])) {
            return 'guru';
        }
        return 'staff';
    }

    public static function normalizeJenisPegawaiLabel(array $pegawai, string $kategoriSlug = ''): string
    {
        $raw = trim((string)($pegawai['jenis_pegawai'] ?? ''));
        if ($raw !== '') {
            if (strcasecmp($raw, 'Guru') === 0) return 'Guru';
            if (strcasecmp($raw, 'Support System') === 0 || stripos($raw, 'staff') !== false || stripos($raw, 'staf') !== false) {
                return 'Support System';
            }
            return $raw;
        }
        $kat = $kategoriSlug ?: self::classifyPegawaiKategori($pegawai);
        return $kat === 'guru' ? 'Guru' : 'Support System';
    }

    /**
     * Ambil seluruh jabatan aktif yang melekat pada pegawai dari Penugasan Pegawai (master_jabatan)
     * Termasuk deteksi otomatis jabatan "Wali Kelas" apabila wali_kelas_nama terisi pada penugasan aktif.
     *
     * @return array<int, array{jabatans: string[], kategori: string, unit: string}>
     */
    public static function getPegawaiAttachedJabatansMap(?array $pegawaiIds = null): array
    {
        $map = [];
        try {
            $where = ["pp.status = 'Aktif'"];
            $params = [];
            if ($pegawaiIds !== null) {
                $cleanIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
                if (empty($cleanIds)) {
                    return [];
                }
                $ph = implode(',', array_fill(0, count($cleanIds), '?'));
                $where[] = "pp.pegawai_id IN ({$ph})";
                $params = $cleanIds;
            }

            $rows = self::db()->findAll("
                SELECT pp.pegawai_id,
                       TRIM(COALESCE(mj.nama, '')) AS jabatan_nama,
                       LOWER(TRIM(COALESCE(mj.kategori, ''))) AS jabatan_kategori,
                       TRIM(COALESCE(mu.nama, '')) AS unit_nama,
                       TRIM(COALESCE(pp.wali_kelas_nama, '')) AS wali_kelas_nama
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pp.pegawai_id ASC, pp.id ASC
            ", $params);

            foreach ($rows as $r) {
                $pid = (int)$r['pegawai_id'];
                if ($pid <= 0) continue;
                if (!isset($map[$pid])) {
                    $map[$pid] = [
                        'jabatans' => [],
                        'seen'     => [],
                        'kategori' => '',
                        'unit'     => '',
                    ];
                }

                $jabNama = trim((string)($r['jabatan_nama'] ?? ''));
                if ($jabNama !== '') {
                    $k = strtolower($jabNama);
                    if (!isset($map[$pid]['seen'][$k])) {
                        $map[$pid]['seen'][$k] = true;
                        $map[$pid]['jabatans'][] = $jabNama;
                    }
                }

                // Jika pegawai diberi amanah Wali Kelas di kolom wali_kelas_nama, ikut sertakan "Wali Kelas"
                $waliKelas = trim((string)($r['wali_kelas_nama'] ?? ''));
                if ($waliKelas !== '' && !isset($map[$pid]['seen']['wali kelas'])) {
                    $map[$pid]['seen']['wali kelas'] = true;
                    $map[$pid]['jabatans'][] = 'Wali Kelas';
                }

                $kat = trim((string)($r['jabatan_kategori'] ?? ''));
                if ($kat !== '' && ($map[$pid]['kategori'] === '' || $kat === 'guru')) {
                    $map[$pid]['kategori'] = $kat;
                }
                $uNama = trim((string)($r['unit_nama'] ?? ''));
                if ($uNama !== '' && $map[$pid]['unit'] === '') {
                    $map[$pid]['unit'] = $uNama;
                }
            }
        } catch (Throwable $e) {}

        foreach ($map as $pid => $info) {
            unset($map[$pid]['seen']);
        }
        return $map;
    }

    private static function cleanIsoDate(mixed $val): ?string
    {
        $s = trim((string)($val ?? ''));
        if ($s === '' || $s === '0000-00-00' || str_starts_with($s, '0000-00-00')) {
            return null;
        }
        $ts = strtotime($s);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    /**
     * Ambil seluruh riwayat penugasan jabatan pegawai yang beririsan dengan rentang periode gaji ($startDate s/d $endDate).
     * Mendeteksi otomatis perubahan jabatan di tengah periode (jabatan lama selesai pada tst_selesai, jabatan baru mulai pada tmt_mulai,
     * maupun penambahan/berakhirnya amanah tambahan di tengah bulan) lengkap dengan proporsi hari (prorata).
     *
     * @return array<int, array{has_mid_change: bool, total_hari: int, segments: array<int, array>, jabatan_ringkas: string, unit_ringkas: string}>
     */
    public static function getPegawaiPeriodPenugasanMap(string $startDate, string $endDate, ?array $pegawaiIds = null): array
    {
        $startClean = self::cleanIsoDate($startDate) ?? date('Y-m-01');
        $endClean   = self::cleanIsoDate($endDate) ?? date('Y-m-t');
        if ($startClean > $endClean) {
            [$startClean, $endClean] = [$endClean, $startClean];
        }
        $totalDays = max(1, (int)round((strtotime($endClean) - strtotime($startClean)) / 86400) + 1);

        $where = ["LOWER(COALESCE(pp.status, '')) NOT IN ('batal', 'dibatalkan', 'cancel')"];
        $params = [];
        if ($pegawaiIds !== null) {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
            if (empty($cleanIds)) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($cleanIds), '?'));
            $where[] = "pp.pegawai_id IN ({$ph})";
            $params = $cleanIds;
        }

        try {
            $rows = self::db()->findAll("
                SELECT pp.id AS penugasan_id,
                       pp.pegawai_id,
                       pp.status AS penugasan_status,
                       pp.tmt_mulai,
                       pp.tst_selesai,
                       TRIM(COALESCE(pp.wali_kelas_nama, '')) AS wali_kelas_nama,
                       pg.is_active AS grup_is_active,
                       pg.nama_grup AS penugasan_grup_nama,
                       pg.tmt_mulai AS grup_tmt_mulai,
                       pg.tst_selesai AS grup_tst_selesai,
                       TRIM(COALESCE(mj.nama, '')) AS jabatan_nama,
                       LOWER(TRIM(COALESCE(mj.kategori, ''))) AS jabatan_kategori,
                       TRIM(COALESCE(mu.nama, '')) AS unit_nama
                FROM `pegawai_penugasan` pp
                LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pp.pegawai_id ASC, COALESCE(pp.tmt_mulai, pg.tmt_mulai, '1970-01-01') ASC, pp.id ASC
            ", $params);
        } catch (Throwable $e) {
            return [];
        }

        $grouped = [];
        foreach ($rows as $r) {
            $pid = (int)$r['pegawai_id'];
            if ($pid <= 0) {
                continue;
            }
            $stRaw = trim((string)($r['penugasan_status'] ?? 'Aktif'));
            $isAktifRow = (strcasecmp($stRaw, 'Aktif') === 0) && ((int)($r['grup_is_active'] ?? 0) === 1);

            $rawStart = self::cleanIsoDate($r['tmt_mulai'] ?? null) ?? self::cleanIsoDate($r['grup_tmt_mulai'] ?? null);
            $rawEnd   = self::cleanIsoDate($r['tst_selesai'] ?? null);

            if ($rawEnd === null && !$isAktifRow) {
                $rawEnd = self::cleanIsoDate($r['grup_tst_selesai'] ?? null);
                if ($rawEnd === null) {
                    continue;
                }
            }

            if ($rawStart !== null && $rawStart > $endClean) {
                continue;
            }
            if ($rawEnd !== null && $rawEnd < $startClean) {
                continue;
            }

            $effStart = ($rawStart !== null && $rawStart > $startClean) ? $rawStart : $startClean;
            $effEnd   = ($rawEnd !== null && $rawEnd < $endClean) ? $rawEnd : $endClean;
            if ($effStart > $effEnd) {
                continue;
            }

            $segDays = max(1, (int)round((strtotime($effEnd) - strtotime($effStart)) / 86400) + 1);
            $isProrata = ($segDays < $totalDays);

            $jabsOnRow = [];
            $jabNama = trim((string)($r['jabatan_nama'] ?? ''));
            if ($jabNama !== '') {
                $jabsOnRow[] = $jabNama;
            }
            $waliKelas = trim((string)($r['wali_kelas_nama'] ?? ''));
            if ($waliKelas !== '' && strcasecmp($jabNama, 'Wali Kelas') !== 0) {
                $jabsOnRow[] = 'Wali Kelas';
            }
            if (empty($jabsOnRow)) {
                continue;
            }

            $uNama = trim((string)($r['unit_nama'] ?? ''));
            $statusLabel = ($rawEnd !== null && $rawEnd <= $endClean && !$isAktifRow)
                ? ($stRaw !== '' ? $stRaw : 'Selesai')
                : (($rawEnd !== null && $rawEnd < $endClean) ? 'Berakhir' : ($isAktifRow ? 'Aktif' : $stRaw));

            foreach ($jabsOnRow as $jName) {
                $dedupKey = strtolower($jName) . '|' . $effStart . '|' . $effEnd;
                if (isset($grouped[$pid]['seen'][$dedupKey])) {
                    continue;
                }
                $grouped[$pid]['seen'][$dedupKey] = true;
                $grouped[$pid]['segments'][] = [
                    'penugasan_id' => (int)$r['penugasan_id'],
                    'jabatan'      => $jName,
                    'unit'         => $uNama,
                    'kategori'     => trim((string)($r['jabatan_kategori'] ?? '')),
                    'status'       => $statusLabel,
                    'tmt_mulai'    => $rawStart,
                    'tst_selesai'  => $rawEnd,
                    'eff_start'    => $effStart,
                    'eff_end'      => $effEnd,
                    'hari'         => $segDays,
                    'total_hari'   => $totalDays,
                    'rasio'        => round($segDays / $totalDays, 6),
                    'is_prorata'   => $isProrata,
                ];
            }
        }

        $result = [];
        foreach ($grouped as $pid => $info) {
            $segs = $info['segments'] ?? [];
            usort($segs, static function (array $a, array $b): int {
                $c1 = strcmp($a['eff_start'], $b['eff_start']);
                if ($c1 !== 0) return $c1;
                $c2 = strcmp($a['eff_end'], $b['eff_end']);
                if ($c2 !== 0) return $c2;
                return strcasecmp($a['jabatan'], $b['jabatan']);
            });

            $hasMidChange = false;
            $unitSeen = [];
            $unitsArr = [];
            foreach ($segs as $sg) {
                if (!empty($sg['is_prorata'])) {
                    $hasMidChange = true;
                }
                if ($sg['unit'] !== '' && !isset($unitSeen[strtolower($sg['unit'])])) {
                    $unitSeen[strtolower($sg['unit'])] = true;
                    $unitsArr[] = $sg['unit'];
                }
            }

            if ($hasMidChange) {
                $parts = [];
                foreach ($segs as $sg) {
                    $d1 = date('d/m', strtotime($sg['eff_start']));
                    $d2 = date('d/m', strtotime($sg['eff_end']));
                    $parts[] = $sg['is_prorata']
                        ? ($sg['jabatan'] . " ({$d1}–{$d2})")
                        : $sg['jabatan'];
                }
                $jabRingkas = implode(' → ', $parts);
            } else {
                $jSeen = [];
                $jArr = [];
                foreach ($segs as $sg) {
                    $k = strtolower($sg['jabatan']);
                    if (!isset($jSeen[$k])) {
                        $jSeen[$k] = true;
                        $jArr[] = $sg['jabatan'];
                    }
                }
                $jabRingkas = implode(', ', $jArr);
            }

            $result[$pid] = [
                'has_mid_change'  => $hasMidChange,
                'total_hari'      => $totalDays,
                'segments'        => $segs,
                'jabatan_ringkas' => $jabRingkas,
                'unit_ringkas'    => implode(', ', $unitsArr),
            ];
        }

        return $result;
    }

    /**
     * Ambil daftar pegawai yang berhak masuk ke grup penggajian pada rentang periode tertentu:
     * mencakup pegawai yang punya penugasan aktif saat ini MAUPUN yang penugasannya selesai di dalam periode gaji.
     */
    public static function getPegawaiForPayrollPeriod(string $startDate, string $endDate, ?string $unitFilter = null): array
    {
        $startClean = self::cleanIsoDate($startDate) ?? date('Y-m-01');
        $endClean   = self::cleanIsoDate($endDate) ?? date('Y-m-t');
        if ($startClean > $endClean) {
            [$startClean, $endClean] = [$endClean, $startClean];
        }

        $where = ["p.is_active = 1"];
        $params = [$endClean, $startClean, $startClean, $endClean, $startClean, $endClean];
        $paramExpr = "CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci";

        if ($unitFilter !== null && trim($unitFilter) !== '') {
            $where[] = "EXISTS (
                SELECT 1
                FROM `pegawai_penugasan` ppf
                LEFT JOIN `penugasan_grup` pgf ON pgf.id = ppf.grup_id
                INNER JOIN `master_unit_tugas` muf ON muf.id = ppf.unit_tugas_id
                WHERE ppf.pegawai_id = p.id
                  AND LOWER(COALESCE(ppf.status, '')) NOT IN ('batal', 'dibatalkan', 'cancel')
                  AND (
                      (ppf.status = 'Aktif' AND pgf.is_active = 1 AND (ppf.tmt_mulai IS NULL OR ppf.tmt_mulai <= ?) AND (ppf.tst_selesai IS NULL OR ppf.tst_selesai >= ?))
                      OR (ppf.tst_selesai IS NOT NULL AND ppf.tst_selesai BETWEEN ? AND ?)
                  )
                  AND LOWER(TRIM(CONVERT(muf.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) = LOWER({$paramExpr})
            )";
            array_push($params, $endClean, $startClean, $startClean, $endClean, trim($unitFilter));
        }

        $sql = "
            SELECT p.id, p.nama, p.gelar, p.niy, p.jabatan, p.jenis_pegawai, p.status_kerja,
                   COALESCE(
                       NULLIF(TRIM(CONVERT(pen.jabatan_all USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       NULLIF(TRIM(CONVERT(p.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       (_utf8mb4'' COLLATE utf8mb4_unicode_ci)
                   ) AS jabatan_efektif,
                   COALESCE(pen.jabatan_kategori, '') AS jabatan_kategori,
                   TRIM(CONVERT(pen.unit_all USING utf8mb4) COLLATE utf8mb4_unicode_ci) AS unit_tugas_efektif
            FROM `pegawai` p
            INNER JOIN (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT mj.nama ORDER BY pp.id ASC SEPARATOR ', ') AS jabatan_all,
                       MAX(mj.kategori) AS jabatan_kategori,
                       GROUP_CONCAT(DISTINCT TRIM(mu.nama) ORDER BY pp.id ASC SEPARATOR ', ') AS unit_all
                FROM `pegawai_penugasan` pp
                LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE LOWER(COALESCE(pp.status, '')) NOT IN ('batal', 'dibatalkan', 'cancel')
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
                  AND (
                      (pp.status = 'Aktif' AND pg.is_active = 1 AND (pp.tmt_mulai IS NULL OR pp.tmt_mulai <= ?) AND (pp.tst_selesai IS NULL OR pp.tst_selesai >= ?))
                      OR (pp.tst_selesai IS NOT NULL AND pp.tst_selesai BETWEEN ? AND ?)
                      OR (pg.is_active = 0 AND pg.tst_selesai IS NOT NULL AND pg.tst_selesai BETWEEN ? AND ?)
                  )
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.nama ASC
        ";

        $rows = self::db()->findAll($sql, $params);
        if (empty($rows)) {
            return [];
        }

        $ids = array_map(static fn($r) => (int)$r['id'], $rows);
        $attachedMap = self::getPegawaiAttachedJabatansMap($ids);
        foreach ($rows as &$r) {
            $pid = (int)$r['id'];
            $att = $attachedMap[$pid] ?? null;
            $jabList = self::extractPegawaiJabatanList($r, $att);
            $r['jabatan_list'] = $jabList;
            if (!empty($jabList)) {
                $r['jabatan_efektif'] = implode(', ', $jabList);
            }
            if ($att && !empty($att['kategori'])) {
                $r['jabatan_kategori'] = $att['kategori'];
            }
        }
        unset($r);
        return $rows;
    }

    /**
     * Ambil statistik variabel (kehadiran & jurnal) khusus untuk sub-rentang tanggal jabatan tertentu
     * ketika pegawai mengalami perubahan jabatan di tengah periode.
     */
    private static function getPegawaiSegmentVariableStats(
        int $pegawaiId,
        string $pegawaiNama,
        string $segStart,
        string $segEnd,
        string $kategoriPegawai
    ): array {
        $st = [
            'hadir'             => 0,
            'hadir_tepat_waktu' => 0,
            'terlambat'         => 0,
            'alpa'              => 0,
            'jurnal_guru_sesi'  => 0,
            'jurnal_guru_jp'    => 0,
            'jurnal_staff_sesi' => 0,
        ];

        try {
            $ab = self::db()->find("
                SELECT
                    SUM(CASE WHEN LOWER(COALESCE(status,'')) IN ('hadir','terlambat','tepat waktu','dinas luar','tugas luar') THEN 1 ELSE 0 END) AS hadir,
                    SUM(CASE WHEN LOWER(COALESCE(status,'')) IN ('hadir','tepat waktu') THEN 1 ELSE 0 END) AS tepat,
                    SUM(CASE WHEN LOWER(COALESCE(status,'')) = 'terlambat' THEN 1 ELSE 0 END) AS telat,
                    SUM(CASE WHEN LOWER(COALESCE(status,'')) IN ('alpa','alpha','tanpa keterangan') THEN 1 ELSE 0 END) AS alpa
                FROM `absen_pegawai_log`
                WHERE pegawai_id = ? AND tanggal BETWEEN ? AND ?
            ", [$pegawaiId, $segStart, $segEnd]);
            if ($ab) {
                $st['hadir']             = (int)($ab['hadir'] ?? 0);
                $st['hadir_tepat_waktu'] = (int)($ab['tepat'] ?? 0);
                $st['terlambat']         = (int)($ab['telat'] ?? 0);
                $st['alpa']              = (int)($ab['alpa'] ?? 0);
            }
        } catch (Throwable $e) {}

        if ($kategoriPegawai === 'guru') {
            try {
                $jg = self::db()->find("
                    SELECT COUNT(*) AS sesi,
                           COALESCE(SUM(CASE WHEN jumlah_jp IS NULL OR jumlah_jp <= 0 THEN 1 ELSE jumlah_jp END), 0) AS jp
                    FROM `jurnal_mengajar`
                    WHERE tanggal BETWEEN ? AND ?
                      AND (guru_id = ? OR (guru_id IS NULL AND LOWER(TRIM(nama_guru)) = LOWER(TRIM(?))))
                ", [$segStart, $segEnd, $pegawaiId, $pegawaiNama]);
                if ($jg) {
                    $st['jurnal_guru_sesi'] = (int)($jg['sesi'] ?? 0);
                    $st['jurnal_guru_jp']   = (int)($jg['jp'] ?? 0);
                }
            } catch (Throwable $e) {}
        } else {
            try {
                $js = self::db()->find("
                    SELECT COUNT(*) AS sesi
                    FROM `jurnal_staff`
                    WHERE pegawai_id = ? AND tanggal BETWEEN ? AND ?
                ", [$pegawaiId, $segStart, $segEnd]);
                if ($js) {
                    $st['jurnal_staff_sesi'] = (int)($js['sesi'] ?? 0);
                }
            } catch (Throwable $e) {}
        }

        return $st;
    }

    /**
     * Gabungkan daftar jabatan melekat (Penugasan Pegawai aktif, fallback kolom pegawai.jabatan)
     *
     * @return string[]
     */
    private static function extractPegawaiJabatanList(array $peg, ?array $attachedInfo = null): array
    {
        if (!empty($peg['jabatan_list']) && is_array($peg['jabatan_list'])) {
            return array_values(array_filter(array_map(static fn($v) => trim((string)$v), $peg['jabatan_list'])));
        }
        $list = [];
        $seen = [];
        if ($attachedInfo && !empty($attachedInfo['jabatans'])) {
            foreach ($attachedInfo['jabatans'] as $j) {
                $j = trim((string)$j);
                if ($j !== '' && !isset($seen[strtolower($j)])) {
                    $seen[strtolower($j)] = true;
                    $list[] = $j;
                }
            }
        }
        if (empty($list)) {
            $rawJab = trim((string)($peg['jabatan_efektif'] ?? ($peg['jabatan'] ?? '')));
            if ($rawJab !== '') {
                $parts = preg_split('/\s*[,;\/\+]\s*/', $rawJab) ?: [$rawJab];
                foreach ($parts as $pt) {
                    $pt = trim((string)$pt);
                    if ($pt !== '' && !isset($seen[strtolower($pt)])) {
                        $seen[strtolower($pt)] = true;
                        $list[] = $pt;
                    }
                }
            }
        }
        return $list;
    }

    public static function getPegawaiActiveList(?string $unitFilter = null, ?string $search = null): array
    {
        $where = ["p.is_active = 1"];
        $params = [];

        $unitExpr  = "TRIM(CONVERT(pen.unit_all USING utf8mb4) COLLATE utf8mb4_unicode_ci)";
        $paramExpr = "CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci";

        if ($unitFilter !== null && trim($unitFilter) !== '') {
            $where[] = "EXISTS (
                SELECT 1
                FROM `pegawai_penugasan` ppf
                INNER JOIN `penugasan_grup` pgf ON pgf.id = ppf.grup_id AND pgf.is_active = 1
                INNER JOIN `master_unit_tugas` muf ON muf.id = ppf.unit_tugas_id
                WHERE ppf.pegawai_id = p.id
                  AND ppf.status = 'Aktif'
                  AND LOWER(TRIM(CONVERT(muf.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) = LOWER({$paramExpr})
            )";
            $params[] = trim($unitFilter);
        }
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = "(
                CONVERT(p.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(p.niy USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(p.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(pen.jabatan_all USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR {$unitExpr} LIKE {$paramExpr}
            )";
            array_push($params, $like, $like, $like, $like, $like);
        }
        $sql = "
            SELECT p.id, p.nama, p.gelar, p.niy, p.jabatan, p.jenis_pegawai, p.status_kerja,
                   COALESCE(
                       NULLIF(TRIM(CONVERT(pen.jabatan_all USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       NULLIF(TRIM(CONVERT(p.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''),
                       (_utf8mb4'' COLLATE utf8mb4_unicode_ci)
                   ) AS jabatan_efektif,
                   COALESCE(pen.jabatan_kategori, '') AS jabatan_kategori,
                   {$unitExpr} AS unit_tugas_efektif
            FROM `pegawai` p
            INNER JOIN (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT mj.nama ORDER BY pp.id ASC SEPARATOR ', ') AS jabatan_all,
                       MAX(mj.kategori) AS jabatan_kategori,
                       GROUP_CONCAT(DISTINCT TRIM(mu.nama) ORDER BY pp.id ASC SEPARATOR ', ') AS unit_all
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.nama ASC
        ";
        $rows = self::db()->findAll($sql, $params);
        if (empty($rows)) {
            return [];
        }

        $ids = array_map(static fn($r) => (int)$r['id'], $rows);
        $attachedMap = self::getPegawaiAttachedJabatansMap($ids);
        foreach ($rows as &$r) {
            $pid = (int)$r['id'];
            $att = $attachedMap[$pid] ?? null;
            $jabList = self::extractPegawaiJabatanList($r, $att);
            $r['jabatan_list'] = $jabList;
            if (!empty($jabList)) {
                $r['jabatan_efektif'] = implode(', ', $jabList);
            }
            if ($att && !empty($att['kategori'])) {
                $r['jabatan_kategori'] = $att['kategori'];
            }
        }
        unset($r);
        return $rows;
    }

    public static function getJenisPegawaiOptions(): array
    {
        $list = ['Guru', 'Support System'];
        $seen = ['guru' => true, 'support system' => true];
        try {
            $rows = self::db()->findAll("SELECT DISTINCT TRIM(nama) AS jp FROM `master_jenis_pegawai` WHERE nama IS NOT NULL AND TRIM(nama) != '' ORDER BY jp ASC");
            foreach ($rows as $r) {
                $v = trim((string)$r['jp']);
                $k = strtolower($v);
                if ($v !== '' && !isset($seen[$k])) {
                    $seen[$k] = true;
                    $list[] = $v;
                }
            }
        } catch (Throwable $e) {}
        try {
            $rows = self::db()->findAll("SELECT DISTINCT TRIM(jenis_pegawai) AS jp FROM `pegawai` WHERE is_active = 1 AND jenis_pegawai IS NOT NULL AND TRIM(jenis_pegawai) != '' ORDER BY jp ASC");
            foreach ($rows as $r) {
                $v = trim((string)$r['jp']);
                $k = strtolower($v);
                if ($v !== '' && !isset($seen[$k])) {
                    $seen[$k] = true;
                    $list[] = $v;
                }
            }
        } catch (Throwable $e) {}
        return $list;
    }

    /**
     * Ambil daftar jabatan dikelompokkan berdasarkan kategori dari Pengaturan Referensi Pegawai (master_jabatan.kategori: 'guru' vs 'support_system')
     */
    public static function getJabatanOptionsGrouped(): array
    {
        $guru = [];
        $support = [];
        $foundMaster = false;

        try {
            $rows = self::db()->findAll("SELECT nama, kategori FROM `master_jabatan` WHERE nama IS NOT NULL AND TRIM(nama) != '' ORDER BY nama ASC");
            foreach ($rows as $r) {
                $nama = trim((string)($r['nama'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $foundMaster = true;
                $kat = strtolower(trim((string)($r['kategori'] ?? '')));
                if ($kat === 'guru') {
                    $guru[$nama] = true;
                } else {
                    $support[$nama] = true;
                }
            }
        } catch (Throwable $e) {
            // Fallback jika kolom kategori belum ada di master_jabatan
            try {
                $rows = self::db()->findAll("SELECT nama FROM `master_jabatan` WHERE nama IS NOT NULL AND TRIM(nama) != '' ORDER BY nama ASC");
                foreach ($rows as $r) {
                    $nama = trim((string)($r['nama'] ?? ''));
                    if ($nama === '') {
                        continue;
                    }
                    $foundMaster = true;
                    $kat = self::detectKategoriPegawai(['jabatan' => $nama, 'jenis_pegawai' => '']);
                    if ($kat === 'guru') {
                        $guru[$nama] = true;
                    } else {
                        $support[$nama] = true;
                    }
                }
            } catch (Throwable $e2) {}
        }

        // Fallback jika master_jabatan masih kosong: baca dari tabel pegawai aktif
        if (!$foundMaster) {
            try {
                $rows = self::db()->findAll("SELECT DISTINCT TRIM(jabatan) AS jabatan, jenis_pegawai FROM `pegawai` WHERE is_active = 1 AND jabatan IS NOT NULL AND TRIM(jabatan) != ''");
                foreach ($rows as $r) {
                    $nama = trim((string)($r['jabatan'] ?? ''));
                    if ($nama === '') {
                        continue;
                    }
                    $kat = self::detectKategoriPegawai(['jabatan' => $nama, 'jenis_pegawai' => $r['jenis_pegawai'] ?? '']);
                    if ($kat === 'guru') {
                        $guru[$nama] = true;
                    } else {
                        $support[$nama] = true;
                    }
                }
            } catch (Throwable $e) {}
        }

        $guruList = array_keys($guru);
        $supportList = array_keys($support);
        natcasesort($guruList);
        natcasesort($supportList);
        $guruList = array_values($guruList);
        $supportList = array_values($supportList);

        $all = [];
        foreach ($guruList as $g) {
            $all[] = ['nama' => $g, 'kategori' => 'guru'];
        }
        foreach ($supportList as $s) {
            $all[] = ['nama' => $s, 'kategori' => 'support_system'];
        }

        return [
            'guru'           => $guruList,
            'support_system' => $supportList,
            'all'            => $all,
        ];
    }

    public static function getJabatanList(): array
    {
        $grouped = self::getJabatanOptionsGrouped();
        $set = [];
        foreach ($grouped['all'] as $it) {
            $set[$it['nama']] = true;
        }
        $list = array_keys($set);
        natcasesort($list);
        return array_values($list);
    }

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
            $masterRows = self::db()->findAll("
                SELECT TRIM(nama) AS unit_nama
                FROM `master_unit_tugas`
                WHERE nama IS NOT NULL AND TRIM(nama) != ''
                ORDER BY id ASC, nama ASC
            ");
            foreach ($masterRows as $r) {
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
        return $units;
    }

    // ══════════ REFERENSI GAJI (JENIS DEFAULT & PER PEGAWAI) ══════════

    public static function getJenisList(bool $onlyActive = false): array
    {
        self::init();
        $sql = "SELECT * FROM `penggajian_jenis`" . ($onlyActive ? " WHERE is_active = 1" : "") . " ORDER BY kategori ASC, urutan ASC, id ASC";
        return self::db()->findAll($sql);
    }

    public static function saveJenis(array $data, ?int $id = null): int
    {
        self::init();
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string)($data['kode'] ?? ''))));
        $nama = trim((string)($data['nama'] ?? ''));
        if ($kode === '' || $nama === '') {
            throw new InvalidArgumentException('Kode dan nama komponen gaji wajib diisi.');
        }

        $kategori = ($data['kategori'] ?? 'pendapatan') === 'potongan' ? 'potongan' : 'pendapatan';
        $validBasis = array_keys(self::basisOptions());
        $basis = in_array($data['basis_hitung'] ?? '', $validBasis, true) ? $data['basis_hitung'] : 'tetap';
        $nominal = self::parseRupiahInput($data['nominal_default'] ?? 0);
        $target = in_array($data['target_kategori'] ?? '', ['semua', 'guru', 'staff'], true) ? $data['target_kategori'] : 'semua';
        $isDefAktif = !empty($data['is_default_aktif']) ? 1 : 0;
        $urutan = max(1, (int)($data['urutan'] ?? 10));
        $ket = trim((string)($data['keterangan'] ?? '')) ?: null;
        $isActive = isset($data['is_active']) ? 1 : 0;

        if ($id && $id > 0) {
            self::db()->query("
                UPDATE `penggajian_jenis`
                SET kode = ?, nama = ?, kategori = ?, basis_hitung = ?, nominal_default = ?,
                    target_kategori = ?, is_default_aktif = ?, urutan = ?, keterangan = ?, is_active = ?
                WHERE id = ?
            ", [$kode, $nama, $kategori, $basis, $nominal, $target, $isDefAktif, $urutan, $ket, $isActive, $id]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `penggajian_jenis`
            (`kode`, `nama`, `kategori`, `basis_hitung`, `nominal_default`, `target_kategori`, `is_default_aktif`, `urutan`, `keterangan`, `is_active`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [$kode, $nama, $kategori, $basis, $nominal, $target, $isDefAktif, $urutan, $ket, $isActive]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteJenis(int $id): bool
    {
        self::init();
        self::db()->query("DELETE FROM `penggajian_default_aturan` WHERE jenis_gaji_id = ?", [$id]);
        self::db()->query("DELETE FROM `penggajian_pegawai_komponen` WHERE jenis_gaji_id = ?", [$id]);
        self::db()->query("DELETE FROM `penggajian_jenis` WHERE id = ?", [$id]);
        return true;
    }

    // ══════════ ATURAN DEFAULT BERDASARKAN JENIS PEGAWAI & JABATAN ══════════

    public static function getDefaultAturanList(): array
    {
        self::init();
        return self::db()->findAll("
            SELECT a.*, j.kode AS jenis_kode, j.nama AS jenis_nama, j.kategori AS jenis_kategori, j.basis_hitung
            FROM `penggajian_default_aturan` a
            INNER JOIN `penggajian_jenis` j ON j.id = a.jenis_gaji_id
            ORDER BY a.jenis_pegawai ASC, a.jabatan ASC, j.kategori ASC, j.urutan ASC
        ");
    }

    public static function saveDefaultAturan(array $data, ?int $id = null): int
    {
        self::init();
        $jenisPegawai = trim((string)($data['jenis_pegawai'] ?? 'semua')) ?: 'semua';
        $jabatan = trim((string)($data['jabatan'] ?? ''));
        $jenisGajiId = (int)($data['jenis_gaji_id'] ?? 0);
        if ($jenisGajiId <= 0) {
            throw new InvalidArgumentException('Jenis komponen gaji wajib dipilih.');
        }
        $nominal = self::parseRupiahInput($data['nominal'] ?? 0);
        $isActive = isset($data['is_active']) ? 1 : 0;
        $ket = trim((string)($data['keterangan'] ?? '')) ?: null;

        if ($id && $id > 0) {
            self::db()->query("
                UPDATE `penggajian_default_aturan`
                SET jenis_pegawai = ?, jabatan = ?, jenis_gaji_id = ?, nominal = ?, is_active = ?, keterangan = ?, updated_at = NOW()
                WHERE id = ?
            ", [$jenisPegawai, $jabatan, $jenisGajiId, $nominal, $isActive, $ket, $id]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `penggajian_default_aturan` (`jenis_pegawai`, `jabatan`, `jenis_gaji_id`, `nominal`, `is_active`, `keterangan`)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `nominal` = VALUES(`nominal`),
                `is_active` = VALUES(`is_active`),
                `keterangan` = VALUES(`keterangan`),
                `updated_at` = NOW()
        ", [$jenisPegawai, $jabatan, $jenisGajiId, $nominal, $isActive, $ket]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteDefaultAturan(int $id): bool
    {
        self::init();
        self::db()->query("DELETE FROM `penggajian_default_aturan` WHERE id = ?", [$id]);
        return true;
    }

    /**
     * Simpan tarif beberapa komponen sekaligus untuk 1 Jabatan (Referensi Pegawai)
     * Komponen yang dicentang aktif (atau nominal > 0) disimpan; yang tidak dicentang & nominal 0 dihapus aturannya agar bersih.
     */
    public static function saveBatchAturanJabatan(string $jabatan, string $jenisPegawai, array $komponenMap): int
    {
        self::init();
        $jabatan = trim($jabatan);
        $jenisPegawai = trim($jenisPegawai) ?: 'semua';
        $saved = 0;

        foreach ($komponenMap as $jidRaw => $cfg) {
            $jid = (int)$jidRaw;
            if ($jid <= 0 || !is_array($cfg)) {
                continue;
            }
            $isActive = !empty($cfg['is_active']);
            $nominal = self::parseRupiahInput($cfg['nominal'] ?? 0);

            if ($isActive || $nominal > 0) {
                self::saveDefaultAturan([
                    'jenis_pegawai' => $jenisPegawai,
                    'jabatan'       => $jabatan,
                    'jenis_gaji_id' => $jid,
                    'nominal'       => $nominal,
                    'is_active'     => $isActive ? 1 : 0,
                    'keterangan'    => trim((string)($cfg['keterangan'] ?? '')) ?: null,
                ]);
                $saved++;
            } else {
                // Hapus aturan jika tidak dicentang & nominal 0
                self::db()->query("
                    DELETE FROM `penggajian_default_aturan`
                    WHERE LOWER(TRIM(jenis_pegawai)) = LOWER(?)
                      AND LOWER(TRIM(jabatan)) = LOWER(?)
                      AND jenis_gaji_id = ?
                ", [$jenisPegawai, $jabatan, $jid]);
            }
        }
        return $saved;
    }

    public static function deleteAturanByJabatan(string $jenisPegawai, string $jabatan): bool
    {
        self::init();
        self::db()->query("
            DELETE FROM `penggajian_default_aturan`
            WHERE LOWER(TRIM(jenis_pegawai)) = LOWER(?)
              AND LOWER(TRIM(jabatan)) = LOWER(?)
        ", [trim($jenisPegawai) ?: 'semua', trim($jabatan)]);
        return true;
    }

    public static function resetPegawaiKomponenToDefault(int $pegawaiId): void
    {
        self::init();
        self::db()->query("DELETE FROM `penggajian_pegawai_komponen` WHERE pegawai_id = ?", [$pegawaiId]);
    }

    private static function buildDefaultAturanIndex(): array
    {
        $rows = self::db()->findAll("SELECT * FROM `penggajian_default_aturan`");
        $idx = [];
        foreach ($rows as $r) {
            $jpKey = strtolower(trim((string)$r['jenis_pegawai']));
            $jabKey = strtolower(trim((string)$r['jabatan']));
            $jid = (int)$r['jenis_gaji_id'];
            $idx[$jid][$jpKey][$jabKey] = $r;
        }
        return $idx;
    }

    /**
     * Resolve tarif & status aktif default komponen untuk pegawai berdasarkan Jenis Pegawai & SELURUH Jabatan Melekat!
     * Jika pegawai memiliki beberapa jabatan aktif di Penugasan Pegawai (misal: Wali Kelas + Pendamping + Koordinator),
     * seluruh nominal aktif dari jabatan-jabatan tersebut otomatis diakumulasikan (dijumlahkan) dan dicatat rinciannya.
     *
     * Prioritas:
     * 1) Akumulasi semua jabatan melekat yang punya aturan (exact Jenis Pegawai+Jabatan atau 'semua'+Jabatan)
     * 2) Cocok Jenis Pegawai spesifik + Jabatan='' (semua jabatan)
     * 3) Cocok Jenis Pegawai='semua' + Jabatan=''
     * 4) Fallback global dari penggajian_jenis
     */
    private static function resolveDefaultKomponenForPegawai(array $peg, string $kategoriSlug, array $jenisRow, array $aturanIndex): array
    {
        $jid = (int)$jenisRow['id'];
        $targetMatch = ($jenisRow['target_kategori'] === 'semua' || $jenisRow['target_kategori'] === $kategoriSlug);
        $fallbackActive = $targetMatch && ((int)$jenisRow['is_default_aktif'] === 1);
        $fallbackNominal = (float)$jenisRow['nominal_default'];

        if (empty($aturanIndex[$jid])) {
            return [
                'nominal'          => $fallbackNominal,
                'is_active'        => $fallbackActive,
                'source'           => 'global',
                'matched_jabatans' => [],
            ];
        }

        $jpLabel = strtolower(self::normalizeJenisPegawaiLabel($peg, $kategoriSlug));
        $jabList = self::extractPegawaiJabatanList($peg);

        // 1. Cek SELURUH jabatan yang melekat pada pegawai — akumulasikan semua jabatan yang memiliki tarif!
        $matchedJabatans = [];
        $totalJabNominal = 0.0;
        $hadInactiveJabRule = false;
        $seenJabKey = [];

        foreach ($jabList as $jabRaw) {
            $jabKey = strtolower(trim((string)$jabRaw));
            if ($jabKey === '' || isset($seenJabKey[$jabKey])) {
                continue;
            }
            $seenJabKey[$jabKey] = true;

            $rule = null;
            if ($jpLabel !== '' && isset($aturanIndex[$jid][$jpLabel][$jabKey])) {
                $rule = $aturanIndex[$jid][$jpLabel][$jabKey];
            } elseif (isset($aturanIndex[$jid]['semua'][$jabKey])) {
                $rule = $aturanIndex[$jid]['semua'][$jabKey];
            }

            if ($rule !== null) {
                if ((int)$rule['is_active'] === 1) {
                    $nom = (float)$rule['nominal'];
                    $totalJabNominal += $nom;
                    $matchedJabatans[] = [
                        'jabatan' => trim((string)$jabRaw),
                        'nominal' => $nom,
                    ];
                } else {
                    $hadInactiveJabRule = true;
                }
            }
        }

        if (!empty($matchedJabatans)) {
            return [
                'nominal'          => round($totalJabNominal, 2),
                'is_active'        => true,
                'source'           => 'jabatan',
                'matched_jabatans' => $matchedJabatans,
            ];
        }

        if ($hadInactiveJabRule) {
            return [
                'nominal'          => 0.0,
                'is_active'        => false,
                'source'           => 'jabatan',
                'matched_jabatans' => [],
            ];
        }

        // 2. Fallback: aturan umum per Jenis Pegawai (tanpa jabatan spesifik) atau global ('semua' + '')
        $fallbackCandidates = [];
        if ($jpLabel !== '') {
            $fallbackCandidates[] = [$jpLabel, ''];
        }
        $fallbackCandidates[] = ['semua', ''];

        foreach ($fallbackCandidates as [$cJp, $cJab]) {
            if (isset($aturanIndex[$jid][$cJp][$cJab])) {
                $rule = $aturanIndex[$jid][$cJp][$cJab];
                return [
                    'nominal'          => (float)$rule['nominal'],
                    'is_active'        => ((int)$rule['is_active'] === 1),
                    'source'           => 'jenis_pegawai',
                    'matched_jabatans' => [],
                ];
            }
        }

        return [
            'nominal'          => $fallbackNominal,
            'is_active'        => $fallbackActive,
            'source'           => 'global',
            'matched_jabatans' => [],
        ];
    }

    public static function parseRupiahInput(mixed $raw): float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float)$raw;
        }
        $s = trim((string)$raw);
        if ($s === '') return 0.0;
        // Format Indonesia misal "1.500.000" atau "Rp 1.500.000"
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', str_replace(['Rp', ' '], '', $s))) {
            $clean = str_replace(['Rp', ' ', '.'], '', $s);
            $clean = str_replace(',', '.', $clean);
            return (float)$clean;
        }
        $clean = preg_replace('/[^\d\-.,]/', '', $s);
        $clean = str_replace(',', '', $clean);
        return is_numeric($clean) ? (float)$clean : 0.0;
    }

    public static function getPegawaiKomponenDetail(int $pegawaiId): array
    {
        self::init();
        $peg = self::db()->find("
            SELECT p.id, p.nama, p.gelar, p.niy, p.jabatan, p.jenis_pegawai,
                   COALESCE(NULLIF(TRIM(pen.jabatan_all), ''), NULLIF(TRIM(p.jabatan), ''), '') AS jabatan_efektif,
                   COALESCE(pen.jabatan_kategori, '') AS jabatan_kategori,
                   COALESCE(NULLIF(TRIM(pen.unit_all), ''), 'Belum Ditugaskan') AS unit_tugas_efektif
            FROM `pegawai` p
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT mj.nama ORDER BY pp.id ASC SEPARATOR ', ') AS jabatan_all,
                       MAX(mj.kategori) AS jabatan_kategori,
                       GROUP_CONCAT(DISTINCT TRIM(mu.nama) ORDER BY pp.id ASC SEPARATOR ', ') AS unit_all
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE p.id = ? LIMIT 1
        ", [$pegawaiId]);
        if (!$peg) {
            return [];
        }

        $attachedMap = self::getPegawaiAttachedJabatansMap([$pegawaiId]);
        $att = $attachedMap[$pegawaiId] ?? null;
        $jabList = self::extractPegawaiJabatanList($peg, $att);
        $peg['jabatan_list'] = $jabList;
        if (!empty($jabList)) {
            $peg['jabatan_efektif'] = implode(', ', $jabList);
        }
        if ($att && !empty($att['kategori'])) {
            $peg['jabatan_kategori'] = $att['kategori'];
        }

        $kat = self::classifyPegawaiKategori($peg);
        $jenisPegawaiLabel = self::normalizeJenisPegawaiLabel($peg, $kat);
        $jenisList = self::getJenisList(true);
        $aturanIndex = self::buildDefaultAturanIndex();
        $savedRows = self::db()->findAll("SELECT * FROM `penggajian_pegawai_komponen` WHERE pegawai_id = ?", [$pegawaiId]);
        $savedMap = [];
        foreach ($savedRows as $sr) {
            $savedMap[(int)$sr['jenis_gaji_id']] = $sr;
        }

        $items = [];
        foreach ($jenisList as $j) {
            $jid = (int)$j['id'];
            $hasCustom = isset($savedMap[$jid]);
            $defRule = self::resolveDefaultKomponenForPegawai($peg, $kat, $j, $aturanIndex);
            $isActive = $hasCustom ? ((int)$savedMap[$jid]['is_active'] === 1) : $defRule['is_active'];
            $nominal = $hasCustom ? (float)$savedMap[$jid]['nominal'] : $defRule['nominal'];

            $items[] = [
                'jenis_gaji_id'    => $jid,
                'kode'             => $j['kode'],
                'nama'             => $j['nama'],
                'kategori'         => $j['kategori'],
                'basis_hitung'     => $j['basis_hitung'],
                'target_kategori'  => $j['target_kategori'],
                'nominal_default'  => $defRule['nominal'],
                'default_source'   => $defRule['source'],
                'matched_jabatans' => $defRule['matched_jabatans'] ?? [],
                'nominal'          => $nominal,
                'is_active'        => $isActive,
                'is_custom'        => $hasCustom,
                'catatan'          => $hasCustom ? ($savedMap[$jid]['catatan'] ?? '') : '',
            ];
        }

        return [
            'pegawai'       => $peg,
            'jabatan_list'  => $jabList,
            'jenis_pegawai' => $jenisPegawaiLabel,
            'kategori'      => $kat,
            'has_custom'    => !empty($savedRows),
            'items'         => $items,
        ];
    }

    public static function savePegawaiKomponen(int $pegawaiId, array $items): void
    {
        self::init();
        $userId = class_exists('Auth') ? (int)(Auth::id() ?? 0) : null;
        $pdo = self::db()->getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO `penggajian_pegawai_komponen` (`pegawai_id`, `jenis_gaji_id`, `nominal`, `is_active`, `catatan`, `updated_by`)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `nominal` = VALUES(`nominal`),
                `is_active` = VALUES(`is_active`),
                `catatan` = VALUES(`catatan`),
                `updated_by` = VALUES(`updated_by`),
                `updated_at` = NOW()
        ");
        foreach ($items as $jenisId => $cfg) {
            $jid = (int)$jenisId;
            if ($jid <= 0) continue;
            $nominal = self::parseRupiahInput($cfg['nominal'] ?? 0);
            $isActive = !empty($cfg['is_active']) ? 1 : 0;
            $catatan = trim((string)($cfg['catatan'] ?? '')) ?: null;
            $stmt->execute([$pegawaiId, $jid, $nominal, $isActive, $catatan, $userId ?: null]);
        }
    }

    /**
     * Terapkan komponen gaji default ke pegawai yang dipilih / semua pegawai (opsional timpa custom)
     */
    public static function applyDefaultKomponenBulk(?string $unitFilter = null, string $katFilter = 'semua', bool $overwriteExisting = false): int
    {
        self::init();
        $pegList = self::getPegawaiActiveList($unitFilter);
        $jenisList = self::getJenisList(true);
        $userId = class_exists('Auth') ? (int)(Auth::id() ?? 0) : null;
        $pdo = self::db()->getConnection();

        $guruIdsWithJurnal = [];
        try {
            foreach (self::db()->findAll("SELECT DISTINCT guru_id FROM `jurnal_mengajar` WHERE guru_id IS NOT NULL") as $gr) {
                $guruIdsWithJurnal[(int)$gr['guru_id']] = true;
            }
        } catch (Throwable $e) {}

        $sql = $overwriteExisting
            ? "INSERT INTO `penggajian_pegawai_komponen` (`pegawai_id`, `jenis_gaji_id`, `nominal`, `is_active`, `updated_by`)
               VALUES (?, ?, ?, ?, ?)
               ON DUPLICATE KEY UPDATE `nominal` = VALUES(`nominal`), `is_active` = VALUES(`is_active`), `updated_by` = VALUES(`updated_by`), `updated_at` = NOW()"
            : "INSERT IGNORE INTO `penggajian_pegawai_komponen` (`pegawai_id`, `jenis_gaji_id`, `nominal`, `is_active`, `updated_by`)
               VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);

        $aturanIndex = self::buildDefaultAturanIndex();
        $affectedPegawai = 0;
        foreach ($pegList as $peg) {
            $pid = (int)$peg['id'];
            $kat = self::classifyPegawaiKategori($peg, $guruIdsWithJurnal);
            if ($katFilter !== 'semua' && $kat !== $katFilter) {
                continue;
            }
            foreach ($jenisList as $j) {
                $defRule = self::resolveDefaultKomponenForPegawai($peg, $kat, $j, $aturanIndex);
                $stmt->execute([$pid, (int)$j['id'], $defRule['nominal'], $defRule['is_active'] ? 1 : 0, $userId ?: null]);
            }
            $affectedPegawai++;
        }
        return $affectedPegawai;
    }

    public static function getReferensiPegawaiSummary(?string $unit = null, ?string $katFilter = null, ?string $search = null): array
    {
        self::init();
        $pegList = self::getPegawaiActiveList($unit, $search);
        $jenisList = self::getJenisList(true);
        $aturanIndex = self::buildDefaultAturanIndex();

        $guruIdsWithJurnal = [];
        try {
            foreach (self::db()->findAll("SELECT DISTINCT guru_id FROM `jurnal_mengajar` WHERE guru_id IS NOT NULL") as $gr) {
                $guruIdsWithJurnal[(int)$gr['guru_id']] = true;
            }
        } catch (Throwable $e) {}

        $allSaved = self::db()->findAll("SELECT * FROM `penggajian_pegawai_komponen`");
        $savedByPeg = [];
        foreach ($allSaved as $sr) {
            $savedByPeg[(int)$sr['pegawai_id']][(int)$sr['jenis_gaji_id']] = $sr;
        }

        $result = [];
        foreach ($pegList as $peg) {
            $pid = (int)$peg['id'];
            $kat = self::classifyPegawaiKategori($peg, $guruIdsWithJurnal);
            if ($katFilter && $katFilter !== 'semua' && $kat !== $katFilter) {
                continue;
            }
            $pegSaved = $savedByPeg[$pid] ?? [];
            $hasCustom = !empty($pegSaved);
            $tetapPendapatan = 0.0;
            $tetapPotongan = 0.0;
            $activeKomponenCount = 0;
            $hasRuleMatch = false;

            foreach ($jenisList as $j) {
                $jid = (int)$j['id'];
                $defRule = self::resolveDefaultKomponenForPegawai($peg, $kat, $j, $aturanIndex);
                if ($defRule['source'] !== 'global') {
                    $hasRuleMatch = true;
                }
                $isAct = isset($pegSaved[$jid]) ? ((int)$pegSaved[$jid]['is_active'] === 1) : $defRule['is_active'];
                if (!$isAct) continue;

                $activeKomponenCount++;
                $nom = isset($pegSaved[$jid]) ? (float)$pegSaved[$jid]['nominal'] : $defRule['nominal'];
                if ($j['basis_hitung'] === 'tetap') {
                    if ($j['kategori'] === 'potongan') {
                        $tetapPotongan += $nom;
                    } else {
                        $tetapPendapatan += $nom;
                    }
                }
            }

            $gelar = trim((string)($peg['gelar'] ?? ''));
            $namaFull = trim($peg['nama'] . ($gelar !== '' && stripos($peg['nama'], $gelar) === false ? ', ' . $gelar : ''));
            $jabList = self::extractPegawaiJabatanList($peg);
            $jabEff = !empty($jabList) ? implode(', ', $jabList) : trim((string)($peg['jabatan_efektif'] ?? ($peg['jabatan'] ?? '')));
            $result[] = [
                'pegawai_id'           => $pid,
                'nama'                 => $namaFull,
                'niy'                  => $peg['niy'] ?: '-',
                'jabatan'              => $jabEff ?: ($kat === 'guru' ? 'Guru' : 'Support System'),
                'jabatan_list'         => $jabList,
                'jenis_pegawai'        => self::normalizeJenisPegawaiLabel($peg, $kat),
                'unit_tugas'           => $peg['unit_tugas_efektif'] ?: 'Belum Ditugaskan',
                'kategori'             => $kat,
                'has_custom'           => $hasCustom,
                'has_rule_match'       => $hasRuleMatch,
                'active_count'         => $activeKomponenCount,
                'estimasi_tetap_bersih'=> $tetapPendapatan - $tetapPotongan,
                'tetap_pendapatan'     => $tetapPendapatan,
                'tetap_potongan'       => $tetapPotongan,
            ];
        }
        return $result;
    }

    // ══════════ GRUP PENGGAJIAN & TARIK DATA ABSEN / JURNAL ══════════

    public static function getGrupList(): array
    {
        self::init();
        return self::db()->findAll("
            SELECT g.*,
                   COUNT(d.id) AS total_pegawai,
                   SUM(CASE WHEN d.kategori_pegawai = 'guru' THEN 1 ELSE 0 END) AS total_guru,
                   SUM(CASE WHEN d.kategori_pegawai = 'staff' THEN 1 ELSE 0 END) AS total_staff,
                   COALESCE(SUM(d.gaji_bersih), 0) AS total_gaji_bersih,
                   SUM(CASE WHEN d.status_bayar = 'sudah' THEN 1 ELSE 0 END) AS total_dibayar
            FROM `penggajian_grup` g
            LEFT JOIN `penggajian_detail` d ON d.grup_id = g.id
            GROUP BY g.id
            ORDER BY g.tahun DESC, g.bulan DESC, g.id DESC
        ");
    }

    public static function getGrupById(int $id): ?array
    {
        self::init();
        return self::db()->find("SELECT * FROM `penggajian_grup` WHERE id = ? LIMIT 1", [$id]) ?: null;
    }

    public static function createGrup(array $data): int
    {
        self::init();
        $bulan = max(1, min(12, (int)($data['bulan'] ?? date('n'))));
        $tahun = max(2020, min(2100, (int)($data['tahun'] ?? date('Y'))));
        $periodeAwal = trim((string)($data['periode_awal'] ?? sprintf('%04d-%02d-01', $tahun, $bulan)));
        $periodeAkhir = trim((string)($data['periode_akhir'] ?? date('Y-m-t', strtotime($periodeAwal))));
        if (strtotime($periodeAwal) > strtotime($periodeAkhir)) {
            [$periodeAwal, $periodeAkhir] = [$periodeAkhir, $periodeAwal];
        }

        $unitFilter = trim((string)($data['unit_filter'] ?? ''));
        $katFilter = in_array($data['kategori_filter'] ?? '', ['semua', 'guru', 'staff'], true) ? $data['kategori_filter'] : 'semua';

        $bulanMap = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $namaDefault = 'Penggajian ' . ($bulanMap[$bulan] ?? $bulan) . ' ' . $tahun . ($unitFilter ? " ({$unitFilter})" : ' (Semua Unit)');
        $namaGrup = trim((string)($data['nama_grup'] ?? '')) ?: $namaDefault;
        $catatan = trim((string)($data['catatan'] ?? '')) ?: null;

        $kodeUnitPart = $unitFilter !== '' ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $unitFilter)) : 'ALL';
        $kodeBase = sprintf('GAJI-%04d%02d-%s-%s', $tahun, $bulan, $kodeUnitPart, strtoupper($katFilter));
        $kodeGrup = $kodeBase;
        $seq = 2;
        while (self::db()->find("SELECT id FROM `penggajian_grup` WHERE kode_grup = ? LIMIT 1", [$kodeGrup])) {
            $kodeGrup = $kodeBase . '-' . $seq++;
        }

        $userId = class_exists('Auth') ? (int)(Auth::id() ?? 0) : null;
        self::db()->query("
            INSERT INTO `penggajian_grup`
            (`kode_grup`, `nama_grup`, `bulan`, `tahun`, `periode_awal`, `periode_akhir`, `unit_filter`, `kategori_filter`, `status`, `catatan`, `created_by`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?, ?)
        ", [$kodeGrup, $namaGrup, $bulan, $tahun, $periodeAwal, $periodeAkhir, $unitFilter ?: null, $katFilter, $catatan, $userId ?: null]);

        return (int)self::db()->lastInsertId();
    }

    public static function updateGrupStatus(int $grupId, string $status): bool
    {
        self::init();
        if (!in_array($status, ['draft', 'final', 'dibayar'], true)) {
            return false;
        }
        self::db()->query("UPDATE `penggajian_grup` SET status = ?, updated_at = NOW() WHERE id = ?", [$status, $grupId]);
        if ($status === 'dibayar') {
            self::db()->query("UPDATE `penggajian_detail` SET status_bayar = 'sudah', paid_at = COALESCE(paid_at, NOW()) WHERE grup_id = ?", [$grupId]);
        }
        return true;
    }

    public static function deleteGrup(int $grupId): bool
    {
        self::init();
        $grup = self::getGrupById($grupId);
        if (!$grup) {
            return false;
        }
        if (($grup['status'] ?? 'draft') !== 'draft') {
            throw new RuntimeException('Grup penggajian berstatus ' . strtoupper($grup['status']) . ' tidak dapat dihapus.');
        }
        self::db()->query("DELETE FROM `penggajian_detail` WHERE grup_id = ?", [$grupId]);
        self::db()->query("DELETE FROM `penggajian_grup` WHERE id = ?", [$grupId]);
        return true;
    }

    /**
     * Hitung komponen gaji pegawai dari statistik absen + jurnal sesuai referensi pegawai / aturan jenis+jabatan / default global.
     * Mendukung perhitungan otomatis PRORATA & rincian terpisah apabila terjadi perubahan jabatan di tengah periode (berdasarkan Penugasan Pegawai).
     */
    private static function computePegawaiRincian(
        array $peg,
        string $kategoriPegawai,
        array $stats,
        array $jenisList,
        array $savedMap,
        array $aturanIndex = [],
        float $penyesuaian = 0.0,
        ?array $periodPenugasan = null,
        array $panitiaInsentifList = []
    ): array {
        $items = [];
        $totPendapatan = 0.0;
        $totPotongan = 0.0;

        $hasMidChange = !empty($periodPenugasan['has_mid_change']) && !empty($periodPenugasan['segments']);
        $periodSegs   = $hasMidChange ? $periodPenugasan['segments'] : [];
        $jpLabel      = strtolower(self::normalizeJenisPegawaiLabel($peg, $kategoriPegawai));
        $segStatsCache = [];

        foreach ($jenisList as $j) {
            $jid = (int)$j['id'];
            $targetMatch = ($j['target_kategori'] === 'semua' || $j['target_kategori'] === $kategoriPegawai);
            $hasCustom = isset($savedMap[$jid]);
            $basis = $j['basis_hitung'];
            $isPercentBasis = ($basis === 'persen_jurnal_staff');

            // Mode khusus Perubahan Jabatan di Tengah Periode (berbasis aturan jabatan & tanggal tmt_mulai / tst_selesai)
            if (!$hasCustom && $hasMidChange && !empty($aturanIndex[$jid])) {
                $segMatched = [];
                $hadInactiveSegRule = false;
                foreach ($periodSegs as $sg) {
                    $jabKey = strtolower(trim((string)$sg['jabatan']));
                    if ($jabKey === '') continue;
                    $rule = null;
                    if ($jpLabel !== '' && isset($aturanIndex[$jid][$jpLabel][$jabKey])) {
                        $rule = $aturanIndex[$jid][$jpLabel][$jabKey];
                    } elseif (isset($aturanIndex[$jid]['semua'][$jabKey])) {
                        $rule = $aturanIndex[$jid]['semua'][$jabKey];
                    }
                    if ($rule !== null) {
                        if ((int)$rule['is_active'] === 1) {
                            $segMatched[] = [
                                'seg'     => $sg,
                                'nominal' => (float)$rule['nominal'],
                            ];
                        } else {
                            $hadInactiveSegRule = true;
                        }
                    }
                }

                if (!empty($segMatched)) {
                    foreach ($segMatched as $sm) {
                        $sg = $sm['seg'];
                        $jabTarif = (float)$sm['nominal'];
                        $dStart = date('d/m/Y', strtotime($sg['eff_start']));
                        $dEnd   = date('d/m/Y', strtotime($sg['eff_end']));
                        $periodeStr = "{$dStart} - {$dEnd}";

                        if ($basis === 'tetap') {
                            $isPro = !empty($sg['is_prorata']);
                            $totHari = max(1, (int)$sg['total_hari']);
                            $hariPro = max(1, (int)$sg['hari']);
                            $qtyVal  = $isPro ? $hariPro : 1;
                            $subtotal = $isPro
                                ? round($jabTarif * ($hariPro / $totHari), 0)
                                : round($jabTarif, 2);

                            if ($j['kategori'] === 'potongan') {
                                $totPotongan += $subtotal;
                            } else {
                                $totPendapatan += $subtotal;
                            }
                            $items[] = [
                                'jenis_gaji_id'   => $jid,
                                'kode'            => $j['kode'],
                                'nama'            => $j['nama'] . ' (' . $sg['jabatan'] . ')',
                                'jabatan'         => $sg['jabatan'],
                                'periode_jabatan' => $periodeStr,
                                'is_prorata'      => $isPro,
                                'hari_prorata'    => $hariPro,
                                'total_hari'      => $totHari,
                                'kategori'        => $j['kategori'],
                                'basis_hitung'    => $basis,
                                'qty'             => $qtyVal,
                                'tarif'           => $jabTarif,
                                'subtotal'        => $subtotal,
                            ];
                        } else {
                            // Variabel (hadir / telat / alpa / jurnal) dipisah per rentang tanggal jabatan jika prorata
                            $segQty = 0;
                            if (!empty($sg['is_prorata']) && in_array($basis, ['per_hadir', 'per_hadir_tepat', 'per_terlambat', 'per_alpa', 'per_sesi_guru', 'per_jp_guru', 'per_sesi_staff'], true)) {
                                $cKey = $sg['eff_start'] . '|' . $sg['eff_end'];
                                if (!isset($segStatsCache[$cKey])) {
                                    $segStatsCache[$cKey] = self::getPegawaiSegmentVariableStats(
                                        (int)($peg['id'] ?? $peg['pegawai_id'] ?? 0),
                                        (string)($peg['nama'] ?? ''),
                                        $sg['eff_start'],
                                        $sg['eff_end'],
                                        $kategoriPegawai
                                    );
                                }
                                $sSt = $segStatsCache[$cKey];
                                $segQty = match ($basis) {
                                    'per_hadir'       => (int)$sSt['hadir'],
                                    'per_hadir_tepat' => (int)$sSt['hadir_tepat_waktu'],
                                    'per_terlambat'   => (int)$sSt['terlambat'],
                                    'per_alpa'        => (int)$sSt['alpa'],
                                    'per_sesi_guru'   => (int)$sSt['jurnal_guru_sesi'],
                                    'per_jp_guru'     => (int)$sSt['jurnal_guru_jp'],
                                    'per_sesi_staff'  => (int)$sSt['jurnal_staff_sesi'],
                                    default           => 0,
                                };
                            } else {
                                $segQty = match ($basis) {
                                    'per_hadir'           => (int)($stats['hadir'] ?? 0),
                                    'per_hadir_tepat'     => (int)($stats['hadir_tepat_waktu'] ?? 0),
                                    'per_terlambat'       => (int)($stats['terlambat'] ?? 0),
                                    'per_alpa'            => (int)($stats['alpa'] ?? 0),
                                    'per_jp_guru'         => ($kategoriPegawai === 'guru') ? (int)($stats['jurnal_guru_jp'] ?? 0) : 0,
                                    'per_sesi_guru'       => ($kategoriPegawai === 'guru') ? (int)($stats['jurnal_guru_sesi'] ?? 0) : 0,
                                    'per_pic_guru'        => ($kategoriPegawai === 'guru') ? (int)($stats['jurnal_guru_pic'] ?? 0) : 0,
                                    'per_sesi_staff'      => ($kategoriPegawai === 'staff') ? (int)($stats['jurnal_staff_sesi'] ?? 0) : 0,
                                    'persen_jurnal_staff' => ($kategoriPegawai === 'staff') ? round(min(100.0, max(0.0, (float)($stats['jurnal_staff_persen'] ?? 0))), 1) : 0.0,
                                    default               => 1,
                                };
                            }

                            $subtotal = $isPercentBasis
                                ? round($jabTarif * ($segQty / 100.0), 2)
                                : round($segQty * $jabTarif, 2);
                            if ($j['kategori'] === 'potongan') {
                                $totPotongan += $subtotal;
                            } else {
                                $totPendapatan += $subtotal;
                            }
                            $items[] = [
                                'jenis_gaji_id'   => $jid,
                                'kode'            => $j['kode'],
                                'nama'            => $j['nama'] . ' (' . $sg['jabatan'] . ')',
                                'jabatan'         => $sg['jabatan'],
                                'periode_jabatan' => $periodeStr,
                                'is_prorata'      => false,
                                'kategori'        => $j['kategori'],
                                'basis_hitung'    => $basis,
                                'qty'             => $segQty,
                                'tarif'           => $jabTarif,
                                'subtotal'        => $subtotal,
                            ];
                        }
                    }
                    continue;
                }
                if ($hadInactiveSegRule) {
                    continue;
                }
            }

            $defRule = self::resolveDefaultKomponenForPegawai($peg, $kategoriPegawai, $j, $aturanIndex);

            $isActive = $hasCustom ? ((int)$savedMap[$jid]['is_active'] === 1) : $defRule['is_active'];
            if (!$isActive) {
                continue;
            }
            if (!$hasCustom && !$targetMatch && $defRule['source'] === 'global') {
                continue;
            }

            $qty = match ($basis) {
                'tetap'               => 1,
                'per_hadir'           => (int)($stats['hadir'] ?? 0),
                'per_hadir_tepat'     => (int)($stats['hadir_tepat_waktu'] ?? 0),
                'per_terlambat'       => (int)($stats['terlambat'] ?? 0),
                'per_alpa'            => (int)($stats['alpa'] ?? 0),
                'per_jp_guru'         => ($kategoriPegawai === 'guru') ? (int)($stats['jurnal_guru_jp'] ?? 0) : 0,
                'per_sesi_guru'       => ($kategoriPegawai === 'guru') ? (int)($stats['jurnal_guru_sesi'] ?? 0) : 0,
                'per_pic_guru'        => ($kategoriPegawai === 'guru') ? (int)($stats['jurnal_guru_pic'] ?? 0) : 0,
                'per_sesi_staff'      => ($kategoriPegawai === 'staff') ? (int)($stats['jurnal_staff_sesi'] ?? 0) : 0,
                'persen_jurnal_staff' => ($kategoriPegawai === 'staff') ? round(min(100.0, max(0.0, (float)($stats['jurnal_staff_persen'] ?? 0))), 1) : 0.0,
                default               => 1,
            };

            // Jika mengikuti tarif jabatan melekat (bukan custom override), tampilkan rincian per jabatan agar jelas di slip gaji!
            $matchedJabs = (!$hasCustom && $defRule['source'] === 'jabatan' && !empty($defRule['matched_jabatans']))
                ? $defRule['matched_jabatans']
                : [];

            if (!empty($matchedJabs)) {
                foreach ($matchedJabs as $mj) {
                    $jabTarif = (float)$mj['nominal'];
                    $subtotal = $isPercentBasis
                        ? round($jabTarif * ($qty / 100.0), 2)
                        : round($qty * $jabTarif, 2);
                    if ($j['kategori'] === 'potongan') {
                        $totPotongan += $subtotal;
                    } else {
                        $totPendapatan += $subtotal;
                    }
                    $items[] = [
                        'jenis_gaji_id' => $jid,
                        'kode'          => $j['kode'],
                        'nama'          => $j['nama'] . ' (' . $mj['jabatan'] . ')',
                        'jabatan'       => $mj['jabatan'],
                        'kategori'      => $j['kategori'],
                        'basis_hitung'  => $basis,
                        'qty'           => $qty,
                        'tarif'         => $jabTarif,
                        'subtotal'      => $subtotal,
                    ];
                }
            } else {
                $tarif = $hasCustom ? (float)$savedMap[$jid]['nominal'] : $defRule['nominal'];
                $subtotal = $isPercentBasis
                    ? round($tarif * ($qty / 100.0), 2)
                    : round($qty * $tarif, 2);
                if ($j['kategori'] === 'potongan') {
                    $totPotongan += $subtotal;
                } else {
                    $totPendapatan += $subtotal;
                }
                $items[] = [
                    'jenis_gaji_id' => $jid,
                    'kode'          => $j['kode'],
                    'nama'          => $j['nama'],
                    'kategori'      => $j['kategori'],
                    'basis_hitung'  => $basis,
                    'qty'           => $qty,
                    'tarif'         => $tarif,
                    'subtotal'      => $subtotal,
                ];
            }
        }

        // Sinkronisasi otomatis Insentif Panitia yang AKTIF selama periode penggajian
        foreach ($panitiaInsentifList as $pan) {
            $nomPan = round((float)($pan['insentif'] ?? 0), 2);
            if ($nomPan <= 0) {
                continue;
            }
            $totPendapatan += $nomPan;
            $pMulai = !empty($pan['tanggal_mulai']) ? date('d/m/Y', strtotime((string)$pan['tanggal_mulai'])) : '-';
            $pSelesai = !empty($pan['tanggal_selesai']) ? date('d/m/Y', strtotime((string)$pan['tanggal_selesai'])) : '-';
            $jabPan = trim((string)($pan['jabatan_panitia'] ?? 'Anggota'));
            $seksiPan = trim((string)($pan['seksi'] ?? ''));
            $jabDispPan = $jabPan . ($seksiPan !== '' ? " - {$seksiPan}" : '');
            $absNote = '';
            if ((int)($pan['total_sesi'] ?? 0) > 0) {
                $hadirCnt = (int)($pan['hadir_count'] ?? 0);
                $totSesi  = (int)($pan['total_sesi'] ?? 0);
                $pHadir   = (float)($pan['persen_hadir'] ?? 0);
                $insPct   = (float)($pan['insentif_persen'] ?? 100);
                $absNote  = !empty($pan['memenuhi_absensi'])
                    ? " • Absensi {$hadirCnt}/{$totSesi} ({$pHadir}% → Insentif 100%)"
                    : " • Absensi {$hadirCnt}/{$totSesi} (Proporsional {$insPct}%)";
            }
            $items[] = [
                'jenis_gaji_id'   => 0,
                'kode'            => 'INS_PANITIA',
                'nama'            => 'Insentif Panitia: ' . ($pan['nama_panitia'] ?? 'Panitia') . ' (' . $jabDispPan . ')',
                'jabatan'         => $jabDispPan,
                'periode_jabatan' => "{$pMulai} - {$pSelesai}" . (!empty($pan['nomor_sk']) ? " • SK: {$pan['nomor_sk']}" : '') . $absNote,
                'panitia_id'      => (int)($pan['panitia_id'] ?? 0),
                'nomor_sk'        => (string)($pan['nomor_sk'] ?? ''),
                'is_panitia'      => true,
                'kategori'        => 'pendapatan',
                'basis_hitung'    => 'tetap',
                'qty'             => 1,
                'tarif'           => $nomPan,
                'subtotal'        => $nomPan,
            ];
        }

        $gajiBersih = round($totPendapatan - $totPotongan + $penyesuaian, 2);
        return [
            'rincian'          => $items,
            'total_pendapatan' => round($totPendapatan, 2),
            'total_potongan'   => round($totPotongan, 2),
            'gaji_bersih'      => $gajiBersih,
        ];
    }

    /**
     * Ambil map Insentif Panitia aktif yang masa berlakunya beririsan dengan periode penggajian
     */
    private static function loadPanitiaInsentifMapForPeriod(string $startDate, string $endDate, array $pegawaiIds = []): array
    {
        try {
            $panModelPath = MODULES_PATH . '/kelola-panitia/models/PanitiaModel.php';
            if (!is_file($panModelPath)) {
                return [];
            }
            require_once $panModelPath;
            if (!class_exists('PanitiaModel')) {
                return [];
            }
            return PanitiaModel::getActiveInsentifMapForPeriod($startDate, $endDate, !empty($pegawaiIds) ? $pegawaiIds : null);
        } catch (Throwable $e) {
            error_log('PenggajianModel loadPanitiaInsentifMapForPeriod error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Tarik Data Absen Pegawai + Jurnal Guru (jurnal_mengajar) + Jurnal Staff (jurnal_staff) ke dalam Grup Penggajian
     */
    public static function pullAbsenAndJurnalIntoGrup(int $grupId): array
    {
        self::init();
        $grup = self::getGrupById($grupId);
        if (!$grup) {
            throw new RuntimeException('Grup penggajian tidak ditemukan.');
        }

        $startDate = $grup['periode_awal'];
        $endDate = $grup['periode_akhir'];
        $unitFilter = trim((string)($grup['unit_filter'] ?? ''));
        $katFilter = $grup['kategori_filter'] ?? 'semua';

        // 1. Tarik Data Absen Pegawai dari modul Kelola Absen Pegawai
        $absenByPegawai = [];
        $absenRekapPath = BASE_PATH . '/modules/kelola-absen-pegawai/models/AbsenPegawaiModel.php';
        if (file_exists($absenRekapPath)) {
            require_once $absenRekapPath;
            $rekapAbsen = AbsenPegawaiModel::getRekapPeriode($startDate, $endDate, $unitFilter !== '' ? $unitFilter : null, null);
            foreach (($rekapAbsen['rows'] ?? []) as $ar) {
                $absenByPegawai[(int)$ar['pegawai_id']] = $ar;
            }
        }

        // 2. Tarik Data Jurnal Guru (jurnal_mengajar)
        $jurnalGuruById = [];
        $jurnalGuruByName = [];
        try {
            $jgRows = self::db()->findAll("
                SELECT guru_id,
                       LOWER(TRIM(nama_guru)) AS nama_key,
                       COUNT(*) AS total_sesi,
                       COALESCE(SUM(CASE WHEN jumlah_jp IS NULL OR jumlah_jp <= 0 THEN 1 ELSE jumlah_jp END), 0) AS total_jp
                FROM `jurnal_mengajar`
                WHERE tanggal BETWEEN ? AND ?
                GROUP BY guru_id, LOWER(TRIM(nama_guru))
            ", [$startDate, $endDate]);
            foreach ($jgRows as $jg) {
                $gid = !empty($jg['guru_id']) ? (int)$jg['guru_id'] : 0;
                $sesi = (int)($jg['total_sesi'] ?? 0);
                $jp = (int)($jg['total_jp'] ?? 0);
                if ($gid > 0) {
                    if (!isset($jurnalGuruById[$gid])) {
                        $jurnalGuruById[$gid] = ['sesi' => 0, 'jp' => 0];
                    }
                    $jurnalGuruById[$gid]['sesi'] += $sesi;
                    $jurnalGuruById[$gid]['jp'] += $jp;
                } elseif (!empty($jg['nama_key'])) {
                    if (!isset($jurnalGuruByName[$jg['nama_key']])) {
                        $jurnalGuruByName[$jg['nama_key']] = ['sesi' => 0, 'jp' => 0];
                    }
                    $jurnalGuruByName[$jg['nama_key']]['sesi'] += $sesi;
                    $jurnalGuruByName[$jg['nama_key']]['jp'] += $jp;
                }
            }
        } catch (Throwable $e) {}

        // 2b. Tarik Jumlah PIC Mengajar Guru (pegawai_penugasan_mengajar)
        $picGuruById = [];
        try {
            $picRows = self::db()->findAll("
                SELECT pegawai_id, COUNT(*) AS total_pic
                FROM `pegawai_penugasan_mengajar`
                GROUP BY pegawai_id
            ");
            foreach ($picRows as $pr) {
                $picGuruById[(int)$pr['pegawai_id']] = (int)($pr['total_pic'] ?? 0);
            }
        } catch (Throwable $e) {}

        // 3. Tarik Data Jurnal Support System / Staff (jurnal_staff) & Persentase Ketuntasan
        $jurnalStaffById = [];
        $jurnalStaffPersenById = [];
        try {
            $jsRows = self::db()->findAll("
                SELECT pegawai_id,
                       COUNT(*) AS total_sesi,
                       SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS total_selesai
                FROM `jurnal_staff`
                WHERE tanggal BETWEEN ? AND ?
                GROUP BY pegawai_id
            ", [$startDate, $endDate]);
            foreach ($jsRows as $js) {
                $pid = (int)($js['pegawai_id'] ?? 0);
                if ($pid > 0) {
                    $jurnalStaffById[$pid] = [
                        'sesi'    => (int)($js['total_sesi'] ?? 0),
                        'selesai' => (int)($js['total_selesai'] ?? 0),
                    ];
                }
            }
        } catch (Throwable $e) {}

        try {
            $jsModelPath = MODULES_PATH . '/kelola-jurnal-staff/models/JurnalStaffModel.php';
            if (is_file($jsModelPath)) {
                require_once $jsModelPath;
                if (class_exists('JurnalStaffModel') && method_exists('JurnalStaffModel', 'getRekapAndMatrixData')) {
                    $rekapJs = JurnalStaffModel::getRekapAndMatrixData([
                        'start_date' => $startDate,
                        'end_date'   => $endDate,
                    ]);
                    foreach (($rekapJs['rekap_staff_list'] ?? []) as $rs) {
                        $pid = (int)($rs['pegawai_id'] ?? 0);
                        if ($pid > 0) {
                            $jurnalStaffPersenById[$pid] = round(min(100.0, max(0.0, (float)($rs['persentase'] ?? 0))), 1);
                        }
                    }
                }
            }
        } catch (Throwable $e) {}

        // 4. Ambil Daftar Pegawai (termasuk yang selesai penugasan di tengah periode) & Riwayat Penugasan Periode
        $pegList = self::getPegawaiForPayrollPeriod($startDate, $endDate, $unitFilter !== '' ? $unitFilter : null);
        $pegIdsAll = array_map(static fn($p) => (int)$p['id'], $pegList);
        $periodPenMap = !empty($pegIdsAll) ? self::getPegawaiPeriodPenugasanMap($startDate, $endDate, $pegIdsAll) : [];
        $panitiaInsentifMap = !empty($pegIdsAll) ? self::loadPanitiaInsentifMapForPeriod($startDate, $endDate, $pegIdsAll) : [];
        $jenisList = self::getJenisList(true);
        $aturanIndex = self::buildDefaultAturanIndex();
        $allSaved = self::db()->findAll("SELECT * FROM `penggajian_pegawai_komponen`");
        $savedByPeg = [];
        foreach ($allSaved as $sr) {
            $savedByPeg[(int)$sr['pegawai_id']][(int)$sr['jenis_gaji_id']] = $sr;
        }

        // Preserve penyesuaian / catatan / status_bayar jika sudah ada di grup
        $existingMap = [];
        foreach (self::db()->findAll("SELECT pegawai_id, penyesuaian_lain, catatan, status_bayar, paid_at FROM `penggajian_detail` WHERE grup_id = ?", [$grupId]) as $ex) {
            $existingMap[(int)$ex['pegawai_id']] = $ex;
        }

        $pdo = self::db()->getConnection();
        $stmtUpsert = $pdo->prepare("
            INSERT INTO `penggajian_detail` (
                `grup_id`, `pegawai_id`, `nama_pegawai`, `niy`, `jabatan`, `unit_tugas`, `kategori_pegawai`,
                `hari_kerja`, `hadir`, `hadir_tepat_waktu`, `terlambat`, `izin`, `sakit`, `cuti`, `tugas_luar`, `alpa`,
                `jurnal_guru_sesi`, `jurnal_guru_pic`, `jurnal_guru_jp`, `jurnal_staff_sesi`, `jurnal_staff_selesai`, `jurnal_staff_persen`,
                `rincian_json`, `riwayat_jabatan_json`, `total_pendapatan`, `total_potongan`, `penyesuaian_lain`, `gaji_bersih`,
                `catatan`, `status_bayar`, `paid_at`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `nama_pegawai` = VALUES(`nama_pegawai`),
                `niy` = VALUES(`niy`),
                `jabatan` = VALUES(`jabatan`),
                `unit_tugas` = VALUES(`unit_tugas`),
                `kategori_pegawai` = VALUES(`kategori_pegawai`),
                `hari_kerja` = VALUES(`hari_kerja`),
                `hadir` = VALUES(`hadir`),
                `hadir_tepat_waktu` = VALUES(`hadir_tepat_waktu`),
                `terlambat` = VALUES(`terlambat`),
                `izin` = VALUES(`izin`),
                `sakit` = VALUES(`sakit`),
                `cuti` = VALUES(`cuti`),
                `tugas_luar` = VALUES(`tugas_luar`),
                `alpa` = VALUES(`alpa`),
                `jurnal_guru_sesi` = VALUES(`jurnal_guru_sesi`),
                `jurnal_guru_pic` = VALUES(`jurnal_guru_pic`),
                `jurnal_guru_jp` = VALUES(`jurnal_guru_jp`),
                `jurnal_staff_sesi` = VALUES(`jurnal_staff_sesi`),
                `jurnal_staff_selesai` = VALUES(`jurnal_staff_selesai`),
                `jurnal_staff_persen` = VALUES(`jurnal_staff_persen`),
                `rincian_json` = VALUES(`rincian_json`),
                `riwayat_jabatan_json` = VALUES(`riwayat_jabatan_json`),
                `total_pendapatan` = VALUES(`total_pendapatan`),
                `total_potongan` = VALUES(`total_potongan`),
                `gaji_bersih` = VALUES(`gaji_bersih`),
                `updated_at` = NOW()
        ");

        $countTotal = 0;
        $countGuru = 0;
        $countStaff = 0;
        $pulledPegawaiIds = [];

        foreach ($pegList as $peg) {
            $pid = (int)$peg['id'];
            $kat = self::classifyPegawaiKategori($peg, $jurnalGuruById);
            if ($katFilter !== 'semua' && $kat !== $katFilter) {
                continue;
            }
            $pulledPegawaiIds[] = $pid;

            $ab = $absenByPegawai[$pid] ?? [];
            $namaPlainKey = strtolower(trim((string)($peg['nama'] ?? '')));
            $jg = $jurnalGuruById[$pid] ?? ($jurnalGuruByName[$namaPlainKey] ?? ['sesi' => 0, 'jp' => 0]);
            $js = $jurnalStaffById[$pid] ?? ['sesi' => 0, 'selesai' => 0];

            // Pastikan terpisah jelas: jurnal guru hanya diisi untuk kategori guru, jurnal staff untuk kategori support system
            $jgSesi = ($kat === 'guru') ? (int)$jg['sesi'] : 0;
            $jgPic  = ($kat === 'guru') ? (int)($picGuruById[$pid] ?? ($jgSesi > 0 ? 1 : 0)) : 0;
            $jgJp   = ($kat === 'guru') ? (int)$jg['jp'] : 0;
            $jsSesi = ($kat === 'staff') ? (int)$js['sesi'] : 0;
            $jsSelesai = ($kat === 'staff') ? (int)$js['selesai'] : 0;
            $jsPersen = ($kat === 'staff') ? round((float)($jurnalStaffPersenById[$pid] ?? 0.0), 1) : 0.0;

            $stats = [
                'hari_kerja'           => (int)($ab['jumlah_hari_kerja'] ?? 0),
                'hadir'                => (int)($ab['jumlah_hadir'] ?? 0),
                'hadir_tepat_waktu'    => (int)($ab['hadir_tanpa_terlambat'] ?? 0),
                'terlambat'            => (int)($ab['terlambat'] ?? 0),
                'izin'                 => (int)($ab['izin'] ?? 0) + (int)($ab['izin_khusus'] ?? 0),
                'sakit'                => (int)($ab['sakit'] ?? 0),
                'cuti'                 => (int)($ab['cuti'] ?? 0),
                'tugas_luar'           => (int)($ab['tugas'] ?? 0),
                'alpa'                 => (int)($ab['alpa'] ?? 0),
                'jurnal_guru_sesi'     => $jgSesi,
                'jurnal_guru_pic'      => $jgPic,
                'jurnal_guru_jp'       => $jgJp,
                'jurnal_staff_sesi'    => $jsSesi,
                'jurnal_staff_selesai' => $jsSelesai,
                'jurnal_staff_persen'  => $jsPersen,
            ];

            $ex = $existingMap[$pid] ?? null;
            $penyesuaian = $ex ? (float)$ex['penyesuaian_lain'] : 0.0;
            $perPen = $periodPenMap[$pid] ?? null;
            $calc = self::computePegawaiRincian($peg, $kat, $stats, $jenisList, $savedByPeg[$pid] ?? [], $aturanIndex, $penyesuaian, $perPen, $panitiaInsentifMap[$pid] ?? []);

            $gelar = trim((string)($peg['gelar'] ?? ''));
            $namaFull = trim($peg['nama'] . ($gelar !== '' && stripos($peg['nama'], $gelar) === false ? ', ' . $gelar : ''));
            $jabEff = ($perPen && !empty($perPen['jabatan_ringkas']))
                ? $perPen['jabatan_ringkas']
                : trim((string)($peg['jabatan_efektif'] ?? ($peg['jabatan'] ?? '')));
            $unitEff = ($perPen && !empty($perPen['unit_ringkas']))
                ? $perPen['unit_ringkas']
                : ($peg['unit_tugas_efektif'] ?: 'Belum Ditugaskan');
            $riwayatJabJson = ($perPen && !empty($perPen['segments']))
                ? json_encode($perPen['segments'], JSON_UNESCAPED_UNICODE)
                : null;

            $stmtUpsert->execute([
                $grupId,
                $pid,
                $namaFull,
                $peg['niy'] ?: null,
                mb_substr($jabEff ?: ($kat === 'guru' ? 'Guru' : 'Support System'), 0, 120),
                mb_substr($unitEff, 0, 100),
                $kat,
                $stats['hari_kerja'],
                $stats['hadir'],
                $stats['hadir_tepat_waktu'],
                $stats['terlambat'],
                $stats['izin'],
                $stats['sakit'],
                $stats['cuti'],
                $stats['tugas_luar'],
                $stats['alpa'],
                $jgSesi,
                $jgPic,
                $jgJp,
                $jsSesi,
                $jsSelesai,
                $jsPersen,
                json_encode($calc['rincian'], JSON_UNESCAPED_UNICODE),
                $riwayatJabJson,
                $calc['total_pendapatan'],
                $calc['total_potongan'],
                $penyesuaian,
                $calc['gaji_bersih'],
                $ex['catatan'] ?? null,
                $ex['status_bayar'] ?? 'belum',
                $ex['paid_at'] ?? null,
            ]);

            $countTotal++;
            if ($kat === 'guru') $countGuru++;
            else $countStaff++;
        }

        // Bersihkan baris draft (belum dibayar) untuk pegawai yang tidak lagi memiliki penugasan aktif sesuai filter grup
        if (!empty($pulledPegawaiIds)) {
            $phKeep = implode(',', array_fill(0, count($pulledPegawaiIds), '?'));
            self::db()->query(
                "DELETE FROM `penggajian_detail` WHERE grup_id = ? AND status_bayar = 'belum' AND pegawai_id NOT IN ({$phKeep})",
                array_merge([$grupId], $pulledPegawaiIds)
            );
        } else {
            self::db()->query(
                "DELETE FROM `penggajian_detail` WHERE grup_id = ? AND status_bayar = 'belum'",
                [$grupId]
            );
        }

        self::db()->query("UPDATE `penggajian_grup` SET last_pulled_at = NOW(), updated_at = NOW() WHERE id = ?", [$grupId]);

        return [
            'total' => $countTotal,
            'guru'  => $countGuru,
            'staff' => $countStaff,
        ];
    }

    public static function recalculateGrup(int $grupId): int
    {
        self::init();
        $grup = self::getGrupById($grupId);
        $startDate = $grup['periode_awal'] ?? date('Y-m-01');
        $endDate   = $grup['periode_akhir'] ?? date('Y-m-t');
        $rows = self::db()->findAll("SELECT * FROM `penggajian_detail` WHERE grup_id = ?", [$grupId]);
        $jenisList = self::getJenisList(true);
        $aturanIndex = self::buildDefaultAturanIndex();
        $pegMap = [];
        foreach (self::getPegawaiForPayrollPeriod($startDate, $endDate) as $p) {
            $pegMap[(int)$p['id']] = $p;
        }
        $rowPegIds = array_map(static fn($r) => (int)$r['pegawai_id'], $rows);
        $periodPenMap = !empty($rowPegIds) ? self::getPegawaiPeriodPenugasanMap($startDate, $endDate, $rowPegIds) : [];
        $panitiaInsentifMap = !empty($rowPegIds) ? self::loadPanitiaInsentifMapForPeriod($startDate, $endDate, $rowPegIds) : [];

        $allSaved = self::db()->findAll("SELECT * FROM `penggajian_pegawai_komponen`");
        $savedByPeg = [];
        foreach ($allSaved as $sr) {
            $savedByPeg[(int)$sr['pegawai_id']][(int)$sr['jenis_gaji_id']] = $sr;
        }

        $upd = self::db()->getConnection()->prepare("
            UPDATE `penggajian_detail`
            SET jabatan = ?, unit_tugas = ?, rincian_json = ?, riwayat_jabatan_json = ?, total_pendapatan = ?, total_potongan = ?, gaji_bersih = ?, updated_at = NOW()
            WHERE id = ?
        ");

        $updated = 0;
        foreach ($rows as $r) {
            $pid = (int)$r['pegawai_id'];
            $peg = $pegMap[$pid] ?? ['id' => $pid, 'nama' => $r['nama_pegawai'], 'jabatan' => $r['jabatan'], 'jenis_pegawai' => $r['kategori_pegawai'] === 'guru' ? 'Guru' : 'Support System', 'unit_tugas_efektif' => 'Belum Ditugaskan'];
            $perPen = $periodPenMap[$pid] ?? null;
            $calc = self::computePegawaiRincian($peg, $r['kategori_pegawai'], $r, $jenisList, $savedByPeg[$pid] ?? [], $aturanIndex, (float)$r['penyesuaian_lain'], $perPen, $panitiaInsentifMap[$pid] ?? []);
            $jabList = self::extractPegawaiJabatanList($peg);
            $jabDisp = ($perPen && !empty($perPen['jabatan_ringkas']))
                ? $perPen['jabatan_ringkas']
                : (!empty($jabList) ? implode(', ', $jabList) : ($r['jabatan'] ?: ($r['kategori_pegawai'] === 'guru' ? 'Guru' : 'Support System')));
            $unitDisp = ($perPen && !empty($perPen['unit_ringkas']))
                ? $perPen['unit_ringkas']
                : (trim((string)($peg['unit_tugas_efektif'] ?? '')) ?: 'Belum Ditugaskan');
            $riwayatJabJson = ($perPen && !empty($perPen['segments']))
                ? json_encode($perPen['segments'], JSON_UNESCAPED_UNICODE)
                : null;
            $upd->execute([
                mb_substr($jabDisp, 0, 120),
                mb_substr($unitDisp, 0, 100),
                json_encode($calc['rincian'], JSON_UNESCAPED_UNICODE),
                $riwayatJabJson,
                $calc['total_pendapatan'],
                $calc['total_potongan'],
                $calc['gaji_bersih'],
                (int)$r['id'],
            ]);
            $updated++;
        }
        return $updated;
    }

    public static function getDetailListForGrup(int $grupId, array $filters = []): array
    {
        self::init();
        $grup = self::getGrupById($grupId);
        $startDate = self::cleanIsoDate($grup['periode_awal'] ?? null) ?? date('Y-m-01');
        $endDate   = self::cleanIsoDate($grup['periode_akhir'] ?? null) ?? date('Y-m-t');
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $joinParams = [$endDate, $startDate, $startDate, $endDate];
        $where = ["d.grup_id = ?"];
        $whereParams = [$grupId];
        $paramExpr = "CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci";

        // Hanya tampilkan pegawai yang memiliki penugasan aktif / beririsan dengan periode gaji (kecuali baris yang sudah terlanjur dibayar)
        $where[] = "(pen.unit_all IS NOT NULL OR d.status_bayar = 'sudah')";

        if (!empty($filters['kategori']) && in_array($filters['kategori'], ['guru', 'staff'], true)) {
            $where[] = "d.kategori_pegawai = ?";
            $whereParams[] = $filters['kategori'];
        }
        if (!empty($filters['unit_nama'])) {
            $where[] = "EXISTS (
                SELECT 1
                FROM `pegawai_penugasan` ppf
                LEFT JOIN `penugasan_grup` pgf ON pgf.id = ppf.grup_id
                INNER JOIN `master_unit_tugas` muf ON muf.id = ppf.unit_tugas_id
                WHERE ppf.pegawai_id = d.pegawai_id
                  AND LOWER(COALESCE(ppf.status, '')) NOT IN ('batal', 'dibatalkan', 'cancel')
                  AND (
                      (ppf.status = 'Aktif' AND pgf.is_active = 1 AND (ppf.tmt_mulai IS NULL OR ppf.tmt_mulai <= ?) AND (ppf.tst_selesai IS NULL OR ppf.tst_selesai >= ?))
                      OR (ppf.tst_selesai IS NOT NULL AND ppf.tst_selesai BETWEEN ? AND ?)
                  )
                  AND LOWER(TRIM(CONVERT(muf.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci)) = LOWER({$paramExpr})
            )";
            array_push($whereParams, $endDate, $startDate, $startDate, $endDate, trim((string)$filters['unit_nama']));
        }
        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(
                CONVERT(d.nama_pegawai USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(d.niy USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR CONVERT(d.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$paramExpr}
                OR COALESCE(NULLIF(TRIM(CONVERT(pen.unit_all USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''), (_utf8mb4'Belum Ditugaskan' COLLATE utf8mb4_unicode_ci)) LIKE {$paramExpr}
            )";
            array_push($whereParams, $like, $like, $like, $like);
        }

        $penJoin = "
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT TRIM(mu.nama) ORDER BY pp.id ASC SEPARATOR ', ') AS unit_all
                FROM `pegawai_penugasan` pp
                LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                INNER JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE LOWER(COALESCE(pp.status, '')) NOT IN ('batal', 'dibatalkan', 'cancel')
                  AND mu.nama IS NOT NULL AND TRIM(mu.nama) != ''
                  AND (
                      (pp.status = 'Aktif' AND pg.is_active = 1 AND (pp.tmt_mulai IS NULL OR pp.tmt_mulai <= ?) AND (pp.tst_selesai IS NULL OR pp.tst_selesai >= ?))
                      OR (pp.tst_selesai IS NOT NULL AND pp.tst_selesai BETWEEN ? AND ?)
                  )
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = d.pegawai_id
        ";
        $unitLiveExpr = "COALESCE(NULLIF(TRIM(CONVERT(pen.unit_all USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''), (_utf8mb4'Belum Ditugaskan' COLLATE utf8mb4_unicode_ci))";
        $params = array_merge($joinParams, $whereParams);

        try {
            $rows = self::db()->findAll("
                SELECT d.*,
                       {$unitLiveExpr} AS unit_tugas,
                       p.no_rekening,
                       COALESCE(NULLIF(TRIM(p.nama_bank), ''), 'BSI (Bank Syariah Indonesia)') AS nama_bank
                FROM `penggajian_detail` d
                {$penJoin}
                LEFT JOIN `pegawai` p ON p.id = d.pegawai_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY d.kategori_pegawai ASC, {$unitLiveExpr} ASC, d.nama_pegawai ASC
            ", $params);
        } catch (Throwable $e) {
            $rows = self::db()->findAll("
                SELECT d.*,
                       {$unitLiveExpr} AS unit_tugas,
                       NULL AS no_rekening,
                       'BSI (Bank Syariah Indonesia)' AS nama_bank
                FROM `penggajian_detail` d
                {$penJoin}
                WHERE " . implode(' AND ', $where) . "
                ORDER BY d.kategori_pegawai ASC, {$unitLiveExpr} ASC, d.nama_pegawai ASC
            ", $params);
        }

        foreach ($rows as &$r) {
            $dec = json_decode((string)($r['rincian_json'] ?? '[]'), true);
            $r['rincian'] = is_array($dec) ? $dec : [];
            $decRiw = json_decode((string)($r['riwayat_jabatan_json'] ?? '[]'), true);
            $r['riwayat_jabatan'] = is_array($decRiw) ? $decRiw : [];
            $r['has_mid_change'] = false;
            foreach ($r['riwayat_jabatan'] as $sg) {
                if (!empty($sg['is_prorata'])) {
                    $r['has_mid_change'] = true;
                    break;
                }
            }
        }
        unset($r);
        return $rows;
    }

    public static function getDetailById(int $detailId): ?array
    {
        self::init();
        try {
            $row = self::db()->find("
                SELECT d.*, p.no_rekening, COALESCE(NULLIF(TRIM(p.nama_bank), ''), 'BSI (Bank Syariah Indonesia)') AS nama_bank,
                       g.kode_grup, g.nama_grup, g.bulan, g.tahun, g.periode_awal, g.periode_akhir, g.status AS grup_status
                FROM `penggajian_detail` d
                LEFT JOIN `pegawai` p ON p.id = d.pegawai_id
                INNER JOIN `penggajian_grup` g ON g.id = d.grup_id
                WHERE d.id = ? LIMIT 1
            ", [$detailId]);
        } catch (Throwable $e) {
            $row = self::db()->find("
                SELECT d.*, NULL AS no_rekening, 'BSI (Bank Syariah Indonesia)' AS nama_bank,
                       g.kode_grup, g.nama_grup, g.bulan, g.tahun, g.periode_awal, g.periode_akhir, g.status AS grup_status
                FROM `penggajian_detail` d
                INNER JOIN `penggajian_grup` g ON g.id = d.grup_id
                WHERE d.id = ? LIMIT 1
            ", [$detailId]);
        }
        if (!$row) return null;
        $dec = json_decode((string)($row['rincian_json'] ?? '[]'), true);
        $row['rincian'] = is_array($dec) ? $dec : [];
        $decRiw = json_decode((string)($row['riwayat_jabatan_json'] ?? '[]'), true);
        $row['riwayat_jabatan'] = is_array($decRiw) ? $decRiw : [];
        if (empty($row['riwayat_jabatan']) && !empty($row['periode_awal']) && !empty($row['periode_akhir'])) {
            $perMap = self::getPegawaiPeriodPenugasanMap($row['periode_awal'], $row['periode_akhir'], [(int)$row['pegawai_id']]);
            if (!empty($perMap[(int)$row['pegawai_id']]['segments'])) {
                $row['riwayat_jabatan'] = $perMap[(int)$row['pegawai_id']]['segments'];
            }
        }
        $row['has_mid_change'] = false;
        foreach ($row['riwayat_jabatan'] as $sg) {
            if (!empty($sg['is_prorata'])) {
                $row['has_mid_change'] = true;
                break;
            }
        }
        return $row;
    }

    public static function saveDetailManual(int $detailId, array $data): bool
    {
        self::init();
        $detail = self::getDetailById($detailId);
        if (!$detail) return false;

        $itemsInput = $data['items'] ?? [];
        $newRincian = [];
        $totPend = 0.0;
        $totPot = 0.0;

        if (is_array($itemsInput) && !empty($itemsInput)) {
            foreach ($itemsInput as $it) {
                $nama = trim((string)($it['nama'] ?? ''));
                if ($nama === '') continue;
                $kat = (($it['kategori'] ?? 'pendapatan') === 'potongan') ? 'potongan' : 'pendapatan';
                $basisHitung = trim((string)($it['basis_hitung'] ?? 'tetap'));
                $qty = max(0, (float)($it['qty'] ?? 1));
                $tarif = self::parseRupiahInput($it['tarif'] ?? 0);
                $isProrata = !empty($it['is_prorata']) && (int)($it['total_hari'] ?? 0) > 0;
                $totalHari = (int)($it['total_hari'] ?? 0);
                if ($isProrata && $totalHari > 0) {
                    $sub = round($tarif * ($qty / $totalHari), 0);
                } elseif ($basisHitung === 'persen_jurnal_staff') {
                    $sub = round($tarif * ($qty / 100.0), 2);
                } else {
                    $sub = round($qty * $tarif, 2);
                }
                if ($kat === 'potongan') $totPot += $sub;
                else $totPend += $sub;

                $itemRow = [
                    'jenis_gaji_id' => (int)($it['jenis_gaji_id'] ?? 0),
                    'kode'          => trim((string)($it['kode'] ?? 'CUSTOM')),
                    'nama'          => $nama,
                    'kategori'      => $kat,
                    'basis_hitung'  => $basisHitung,
                    'qty'           => $qty,
                    'tarif'         => $tarif,
                    'subtotal'      => $sub,
                ];
                if (!empty($it['jabatan'])) {
                    $itemRow['jabatan'] = trim((string)$it['jabatan']);
                }
                if (!empty($it['periode_jabatan'])) {
                    $itemRow['periode_jabatan'] = trim((string)$it['periode_jabatan']);
                }
                if ($isProrata && $totalHari > 0) {
                    $itemRow['is_prorata']   = true;
                    $itemRow['hari_prorata'] = (int)round($qty);
                    $itemRow['total_hari']   = $totalHari;
                }
                $newRincian[] = $itemRow;
            }
        } else {
            $newRincian = $detail['rincian'];
            $totPend = (float)$detail['total_pendapatan'];
            $totPot = (float)$detail['total_potongan'];
        }

        $penyesuaian = self::parseRupiahInput($data['penyesuaian_lain'] ?? 0);
        $gajiBersih = round($totPend - $totPot + $penyesuaian, 2);
        $catatan = trim((string)($data['catatan'] ?? '')) ?: null;
        $statusBayar = (($data['status_bayar'] ?? $detail['status_bayar']) === 'sudah') ? 'sudah' : 'belum';
        $paidAt = $statusBayar === 'sudah' ? ($detail['paid_at'] ?: date('Y-m-d H:i:s')) : null;

        self::db()->query("
            UPDATE `penggajian_detail`
            SET rincian_json = ?, total_pendapatan = ?, total_potongan = ?, penyesuaian_lain = ?,
                gaji_bersih = ?, catatan = ?, status_bayar = ?, paid_at = ?, updated_at = NOW()
            WHERE id = ?
        ", [
            json_encode($newRincian, JSON_UNESCAPED_UNICODE),
            round($totPend, 2),
            round($totPot, 2),
            $penyesuaian,
            $gajiBersih,
            $catatan,
            $statusBayar,
            $paidAt,
            $detailId,
        ]);

        return true;
    }

    public static function toggleDetailPayStatus(int $detailId): ?string
    {
        self::init();
        $row = self::db()->find("SELECT id, status_bayar FROM `penggajian_detail` WHERE id = ? LIMIT 1", [$detailId]);
        if (!$row) return null;
        $next = ($row['status_bayar'] === 'sudah') ? 'belum' : 'sudah';
        $paidAt = ($next === 'sudah') ? date('Y-m-d H:i:s') : null;
        self::db()->query("UPDATE `penggajian_detail` SET status_bayar = ?, paid_at = ?, updated_at = NOW() WHERE id = ?", [$next, $paidAt, $detailId]);
        return $next;
    }

    /**
     * Cari pejabat Bendahara Yayasan aktif berdasarkan Penugasan Pegawai (master_jabatan)
     * untuk otomatis ditampilkan pada tanda tangan Slip Gaji saat dicetak.
     *
     * @return array{pegawai_id: int, nama: string, niy: string, jabatan: string}
     */
    public static function getBendaharaYayasan(): array
    {
        $result = [
            'pegawai_id' => 0,
            'nama'       => '',
            'niy'        => '',
            'jabatan'    => 'Bendahara Yayasan',
        ];

        $formatNama = static function (string $nama, string $gelar): string {
            $nama = trim($nama);
            $gelar = trim($gelar);
            if ($nama === '') return '';
            if ($gelar !== '' && stripos($nama, $gelar) === false) {
                return $nama . ', ' . $gelar;
            }
            return $nama;
        };

        try {
            $row = self::db()->find("
                SELECT p.id AS pegawai_id,
                       p.nama,
                       p.gelar,
                       p.niy,
                       TRIM(COALESCE(mj.nama, '')) AS jabatan_nama,
                       TRIM(COALESCE(mu.nama, p.unit_tugas, '')) AS unit_nama,
                       CASE
                           WHEN LOWER(TRIM(mj.nama)) = 'bendahara yayasan' THEN 1
                           WHEN LOWER(mj.nama) LIKE '%bendahara%' AND LOWER(mj.nama) LIKE '%yayasan%' THEN 2
                           WHEN LOWER(mj.nama) LIKE '%bendahara%' AND LOWER(COALESCE(mu.nama, p.unit_tugas, '')) LIKE '%yayasan%' THEN 3
                           ELSE 4
                       END AS prio
                FROM `pegawai_penugasan` pp
                INNER JOIN `pegawai` p ON p.id = pp.pegawai_id AND p.is_active = 1
                INNER JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                WHERE pp.status = 'Aktif'
                  AND LOWER(mj.nama) LIKE '%bendahara%'
                ORDER BY prio ASC, pp.id ASC
                LIMIT 1
            ");
            if ($row && !empty($row['nama'])) {
                $jab = trim((string)($row['jabatan_nama'] ?? ''));
                return [
                    'pegawai_id' => (int)$row['pegawai_id'],
                    'nama'       => $formatNama((string)$row['nama'], (string)($row['gelar'] ?? '')),
                    'niy'        => trim((string)($row['niy'] ?? '')),
                    'jabatan'    => $jab !== '' ? $jab : 'Bendahara Yayasan',
                ];
            }
        } catch (Throwable $e) {}

        // Fallback dari kolom pegawai.jabatan jika belum tercatat di pegawai_penugasan
        try {
            $row = self::db()->find("
                SELECT id AS pegawai_id,
                       nama,
                       gelar,
                       niy,
                       jabatan,
                       CASE
                           WHEN LOWER(TRIM(jabatan)) = 'bendahara yayasan' THEN 1
                           WHEN LOWER(jabatan) LIKE '%bendahara%' AND LOWER(jabatan) LIKE '%yayasan%' THEN 2
                           WHEN LOWER(jabatan) LIKE '%bendahara%' AND LOWER(COALESCE(unit_tugas, '')) LIKE '%yayasan%' THEN 3
                           ELSE 4
                       END AS prio
                FROM `pegawai`
                WHERE is_active = 1
                  AND LOWER(COALESCE(jabatan, '')) LIKE '%bendahara%'
                ORDER BY prio ASC, id ASC
                LIMIT 1
            ");
            if ($row && !empty($row['nama'])) {
                $jab = trim((string)($row['jabatan'] ?? ''));
                return [
                    'pegawai_id' => (int)$row['pegawai_id'],
                    'nama'       => $formatNama((string)$row['nama'], (string)($row['gelar'] ?? '')),
                    'niy'        => trim((string)($row['niy'] ?? '')),
                    'jabatan'    => $jab !== '' ? $jab : 'Bendahara Yayasan',
                ];
            }
        } catch (Throwable $e) {}

        return $result;
    }

    public static function getDashboardData(): array
    {
        self::init();
        $pegList = self::getPegawaiActiveList();
        $guruIds = [];
        try {
            foreach (self::db()->findAll("SELECT DISTINCT guru_id FROM `jurnal_mengajar` WHERE guru_id IS NOT NULL") as $gr) {
                $guruIds[(int)$gr['guru_id']] = true;
            }
        } catch (Throwable $e) {}

        $totGuru = 0;
        $totStaff = 0;
        foreach ($pegList as $p) {
            if (self::classifyPegawaiKategori($p, $guruIds) === 'guru') $totGuru++;
            else $totStaff++;
        }

        $grups = self::getGrupList();
        $latestGrup = $grups[0] ?? null;

        $byUnit = [];
        $byKat = ['guru' => ['count' => 0, 'total' => 0.0], 'staff' => ['count' => 0, 'total' => 0.0]];
        if ($latestGrup) {
            $rows = self::getDetailListForGrup((int)$latestGrup['id']);
            foreach ($rows as $r) {
                $u = $r['unit_tugas'] ?: 'Belum Ditugaskan';
                $k = $r['kategori_pegawai'] === 'guru' ? 'guru' : 'staff';
                if (!isset($byUnit[$u])) $byUnit[$u] = ['unit' => $u, 'count' => 0, 'total' => 0.0];
                $byUnit[$u]['count']++;
                $byUnit[$u]['total'] += (float)$r['gaji_bersih'];
                $byKat[$k]['count']++;
                $byKat[$k]['total'] += (float)$r['gaji_bersih'];
            }
        }

        $jenisCount = (int)(self::db()->find("SELECT COUNT(*) c FROM `penggajian_jenis` WHERE is_active = 1")['c'] ?? 0);
        $customPegCount = (int)(self::db()->find("SELECT COUNT(DISTINCT pegawai_id) c FROM `penggajian_pegawai_komponen`")['c'] ?? 0);

        return [
            'total_pegawai'     => count($pegList),
            'total_guru'        => $totGuru,
            'total_staff'       => $totStaff,
            'total_grup'        => count($grups),
            'latest_grup'       => $latestGrup,
            'recent_grups'      => array_slice($grups, 0, 5),
            'by_unit'           => array_values($byUnit),
            'by_kategori'       => $byKat,
            'jenis_aktif_count' => $jenisCount,
            'custom_peg_count'  => $customPegCount,
        ];
    }
}
