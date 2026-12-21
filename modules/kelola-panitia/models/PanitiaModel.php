<?php
/**
 * PanitiaModel - Model Modul Kelola Panitia & SK Panitia (Group: Administrasi)
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur:
 * - Manajemen Kegiatan Kepanitiaan dengan Masa Berlaku (Tanggal Mulai s.d. Tanggal Selesai)
 * - Pengelolaan SK Panitia (Nomor SK, Tanggal SK, Konsiderans, Penandatangan, Cetak SK F4)
 * - Manajemen Susunan Anggota Panitia, Jabatan Panitia, Seksi, dan Nominal Insentif
 * - Sinkronisasi Otomatis Insentif ke Modul Penggajian selama periode panitia aktif
 * - RBAC granular (panitia.view, panitia.create, panitia.update, panitia.delete, panitia.cetak)
 */

class PanitiaModel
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
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_panitia', 'v4')) {
            $needsSchema = false;
        }

        if ($needsSchema) {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_kegiatan` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_panitia` VARCHAR(200) NOT NULL,
                    `nomor_sk` VARCHAR(120) DEFAULT NULL,
                    `tanggal_sk` DATE DEFAULT NULL,
                    `unit` VARCHAR(80) NOT NULL DEFAULT 'Yayasan',
                    `tanggal_mulai` DATE NOT NULL,
                    `tanggal_selesai` DATE NOT NULL,
                    `status` ENUM('aktif','selesai','nonaktif') NOT NULL DEFAULT 'aktif',
                    `sync_penggajian` TINYINT(1) NOT NULL DEFAULT 1,
                    `min_kehadiran_persen` TINYINT(3) UNSIGNED NOT NULL DEFAULT 80,
                    `menimbang` TEXT DEFAULT NULL,
                    `mengingat` TEXT DEFAULT NULL,
                    `memutuskan` TEXT DEFAULT NULL,
                    `kota_sk` VARCHAR(80) NOT NULL DEFAULT 'Palu',
                    `penandatangan_nama` VARCHAR(150) DEFAULT NULL,
                    `penandatangan_jabatan` VARCHAR(150) DEFAULT NULL,
                    `penandatangan_niy` VARCHAR(80) DEFAULT NULL,
                    `persuratan_surat_id` INT(11) DEFAULT NULL,
                    `persuratan_scope` VARCHAR(20) DEFAULT NULL,
                    `keterangan` TEXT DEFAULT NULL,
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pk_status_dates` (`status`, `tanggal_mulai`, `tanggal_selesai`),
                    KEY `idx_pk_unit` (`unit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_anggota` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `panitia_id` INT(11) NOT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `jabatan_panitia` VARCHAR(120) NOT NULL DEFAULT 'Anggota',
                    `seksi` VARCHAR(120) DEFAULT NULL,
                    `insentif` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `urutan` INT(11) NOT NULL DEFAULT 10,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pa_panitia_pegawai_jab` (`panitia_id`, `pegawai_id`, `jabatan_panitia`),
                    KEY `idx_pa_panitia` (`panitia_id`, `urutan`),
                    KEY `idx_pa_pegawai` (`pegawai_id`, `is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Pastikan kolom link persuratan, min_kehadiran_persen & kolom uraian tugas / peran divisi tersedia
            try {
                $colsPk = $pdo->query("SHOW COLUMNS FROM `panitia_kegiatan`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('persuratan_surat_id', $colsPk, true)) {
                    $pdo->exec("ALTER TABLE `panitia_kegiatan` ADD COLUMN `persuratan_surat_id` INT(11) NULL DEFAULT NULL AFTER `penandatangan_niy`");
                }
                if (!in_array('persuratan_scope', $colsPk, true)) {
                    $pdo->exec("ALTER TABLE `panitia_kegiatan` ADD COLUMN `persuratan_scope` VARCHAR(20) NULL DEFAULT NULL AFTER `persuratan_surat_id`");
                }
                if (!in_array('min_kehadiran_persen', $colsPk, true)) {
                    $pdo->exec("ALTER TABLE `panitia_kegiatan` ADD COLUMN `min_kehadiran_persen` TINYINT(3) UNSIGNED NOT NULL DEFAULT 80 AFTER `sync_penggajian`");
                }
            } catch (Throwable $e) {}

            // Tabel Absensi Panitia: Sesi Rapat/Kegiatan & Detail Kehadiran Anggota
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_absensi_sesi` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `panitia_id` INT(11) NOT NULL,
                    `nama_sesi` VARCHAR(180) NOT NULL,
                    `tanggal` DATE NOT NULL,
                    `waktu_mulai` VARCHAR(10) DEFAULT NULL,
                    `waktu_selesai` VARCHAR(10) DEFAULT NULL,
                    `lokasi` VARCHAR(150) DEFAULT NULL,
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pas_panitia_tgl` (`panitia_id`, `tanggal`, `id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_absensi_detail` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `sesi_id` INT(11) NOT NULL,
                    `panitia_id` INT(11) NOT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `status` ENUM('Hadir','Izin','Sakit','Alpa') NOT NULL DEFAULT 'Hadir',
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `updated_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pad_sesi_peg` (`sesi_id`, `pegawai_id`),
                    KEY `idx_pad_panitia_peg` (`panitia_id`, `pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tambah kolom tautan panitia_anggota_id di tabel pegawai_karir agar kepanitiaan otomatis masuk Riwayat Karir Pegawai
            try {
                $hasKarirTable = $pdo->query("SHOW TABLES LIKE 'pegawai_karir'")->fetchColumn();
                if ($hasKarirTable) {
                    $colsKarir = $pdo->query("SHOW COLUMNS FROM `pegawai_karir`")->fetchAll(PDO::FETCH_COLUMN);
                    if (!in_array('panitia_anggota_id', $colsKarir, true)) {
                        $pdo->exec("ALTER TABLE `pegawai_karir` ADD COLUMN `panitia_anggota_id` INT(11) NULL DEFAULT NULL AFTER `penugasan_id`, ADD KEY `idx_pk_panitia_anggota` (`panitia_anggota_id`)");
                    }
                }
            } catch (Throwable $e) {}

            // Tabel Master Template Divisi & Uraian Tugas (Koordinator & Anggota)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_divisi_template` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_divisi` VARCHAR(120) NOT NULL,
                    `tugas_koordinator` TEXT DEFAULT NULL,
                    `tugas_anggota` TEXT DEFAULT NULL,
                    `urutan` INT(11) NOT NULL DEFAULT 10,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pdt_nama` (`nama_divisi`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tambah kolom peran_divisi & uraian_tugas di panitia_anggota + update unique key agar 1 pegawai bisa punya peran di divisi berbeda
            try {
                $colsPa = $pdo->query("SHOW COLUMNS FROM `panitia_anggota`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('peran_divisi', $colsPa, true)) {
                    $pdo->exec("ALTER TABLE `panitia_anggota` ADD COLUMN `peran_divisi` VARCHAR(30) NOT NULL DEFAULT 'anggota' AFTER `seksi`");
                }
                if (!in_array('uraian_tugas', $colsPa, true)) {
                    $pdo->exec("ALTER TABLE `panitia_anggota` ADD COLUMN `uraian_tugas` TEXT NULL DEFAULT NULL AFTER `peran_divisi`");
                }
                // Perluas unique key bila masih 3 kolom agar divisi berbeda tidak saling menimpa
                $idxRows = $pdo->query("SHOW INDEX FROM `panitia_anggota` WHERE Key_name = 'uk_pa_panitia_pegawai_jab'")->fetchAll(PDO::FETCH_ASSOC);
                if (count($idxRows) === 3) {
                    $pdo->exec("ALTER TABLE `panitia_anggota` DROP INDEX `uk_pa_panitia_pegawai_jab`, ADD UNIQUE KEY `uk_pa_panitia_pegawai_jab` (`panitia_id`, `pegawai_id`, `jabatan_panitia`, `seksi`(80))");
                }
            } catch (Throwable $e) {}

            // Seed template divisi default jika tabel masih kosong
            self::seedDefaultDivisiTemplates();

            // Backfill seluruh data kepanitiaan yang sudah ada ke Riwayat Karir Pegawai (idempoten)
            self::syncAllPanitiaToKarir();

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_panitia', 'v4');
            }
        }

        self::ensureModuleAndPermissions();
    }

    /**
     * Daftarkan modul Kelola Panitia pada Group Administrasi + RBAC permissions secara idempoten
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_panitia_rbac', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>';
            $desc = 'Pengelolaan kepanitiaan kegiatan, penerbitan & cetak SK Panitia, susunan anggota, dan sinkronisasi otomatis insentif panitia ke Penggajian selama masa aktif.';

            $mod = self::db()->find("SELECT id FROM `modules` WHERE `slug` = 'kelola-panitia' LIMIT 1");
            if (!$mod) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola Panitia', 'kelola-panitia', ?, 'Administrasi', ?, '#7c3aed', '/kelola-panitia', 36, 1, NOW(), NOW())
                ", [$desc, $iconSvg]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$mod['id'];
                self::db()->query("
                    UPDATE `modules`
                    SET `name` = 'Kelola Panitia', `description` = ?, `module_group` = 'Administrasi', `route` = '/kelola-panitia', `is_active` = 1, `updated_at` = NOW()
                    WHERE `id` = ?
                ", [$desc, $modId]);
            }

            $perms = [
                ['panitia.dashboard',       'Dashboard Panitia',                  'Melihat ringkasan kepanitiaan aktif & estimasi insentif tersinkron'],
                ['panitia.daftar.view',     'Lihat Daftar & Anggota Panitia',     'Melihat daftar kepanitiaan, masa aktif, divisi & susunan anggota'],
                ['panitia.daftar.create',   'Buat Panitia & Tambah Anggota',      'Membuat kepanitiaan baru dan menambahkan anggota/insentif'],
                ['panitia.daftar.update',   'Edit Panitia, Masa Aktif & Insentif','Mengubah data kepanitiaan, divisi, tugas & nominal insentif'],
                ['panitia.daftar.delete',   'Hapus Panitia & Anggota',            'Menghapus kepanitiaan atau anggota panitia'],
                ['panitia.daftar.approve',  'Pengesahan Kepanitiaan & SK',        'Mengesahkan status aktif/selesai kepanitiaan & SK Panitia'],
                ['panitia.absensi.view',    'Lihat Absensi Panitia',              'Melihat daftar kehadiran rapat/kegiatan panitia'],
                ['panitia.absensi.create',  'Input Absensi Panitia',              'Mencatat kehadiran anggota panitia pada sesi kegiatan'],
                ['panitia.absensi.update',  'Edit Absensi Panitia',               'Memperbarui catatan kehadiran & persentase syarat insentif'],
                ['panitia.absensi.approve', 'Verifikasi Kehadiran Panitia',       'Memverifikasi pemenuhan absensi panitia untuk pencairan insentif 100%'],
                ['panitia.template.view',   'Lihat Template Tugas Divisi',        'Melihat master template tugas koordinator & anggota per divisi'],
                ['panitia.template.create', 'Tambah Template Tugas Divisi',       'Menambahkan template divisi & uraian tugas baru'],
                ['panitia.template.update', 'Ubah Template Tugas Divisi',         'Mengedit uraian tugas koordinator/anggota pada template divisi'],
                ['panitia.template.delete', 'Hapus Template Tugas Divisi',        'Menghapus template tugas divisi'],
                ['panitia.sk.view',         'Lihat SK Panitia',                   'Melihat pratinjau dokumen Surat Keputusan (SK) Panitia'],
                ['panitia.sk.update',       'Edit Redaksi & Nomor SK',            'Mengubah redaksi menimbang/mengingat/memutuskan & nomor SK Panitia'],
                ['panitia.sk.export',       'Cetak SK Panitia & Export Excel',    'Mencetak SK Panitia resmi dan mengunduh rekap Excel'],
                ['panitia.sinkron.view',    'Lihat Sinkron Penggajian',           'Melihat pratinjau insentif panitia yang tersinkron ke Penggajian'],
                ['panitia.sinkron.update',  'Atur Sinkron Penggajian',            'Mengaktifkan/menonaktifkan sinkronisasi insentif panitia ke Penggajian'],
                ['panitia.sinkron.approve', 'Verifikasi Pencairan Insentif',      'Memverifikasi dan menyetujui sinkronisasi insentif panitia ke slip gaji'],
            ];

            $permIds = [];
            foreach ($perms as [$slug, $name, $pDesc]) {
                $pRow = self::db()->find("SELECT id, module_id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if (!$pRow) {
                    self::db()->query("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`) VALUES (?, ?, ?, ?)", [$modId, $name, $slug, $pDesc]);
                    $pid = (int)self::db()->lastInsertId();
                } else {
                    $pid = (int)$pRow['id'];
                    if ((int)($pRow['module_id'] ?? 0) !== $modId) {
                        self::db()->query("UPDATE `permissions` SET `module_id` = ? WHERE `id` = ?", [$modId, $pid]);
                    }
                }
                $permIds[] = $pid;
                $link = self::db()->find("SELECT module_id FROM `module_permissions` WHERE `module_id` = ? AND `permission_id` = ? LIMIT 1", [$modId, $pid]);
                if (!$link) {
                    self::db()->query("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$modId, $pid]);
                }
            }

            // Grant penuh untuk Admin / Super Admin / Operator
            $adminRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('super_admin','super-admin','admin','operator')")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($adminRoles as $rid) {
                foreach ($permIds as $pid) {
                    $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)")->execute([(int)$rid, (int)$pid]);
                }
            }

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_panitia_rbac', 'v1');
            }
        } catch (Throwable $e) {
            error_log('PanitiaModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    /**
     * Format tanggal Indonesia
     */
    public static function formatTanggalIndo(?string $dateStr): string
    {
        if (empty($dateStr) || $dateStr === '0000-00-00') {
            return '-';
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return (string)$dateStr;
        }
        $bln = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        return (int)date('j', $ts) . ' ' . ($bln[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    }

    /**
     * Format angka nominal Rupiah dari input (menghapus titik/koma pemisah ribuan)
     */
    public static function parseNominal($raw): float
    {
        $s = trim((string)$raw);
        if ($s === '') {
            return 0.0;
        }
        $s = preg_replace('/[^\d,.-]/', '', $s);
        // Jika ada titik ribuan seperti 250.000 -> hapus titik
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+$/', $s)) {
            $s = str_replace(',', '', $s);
        } else {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }
        return max(0.0, round((float)$s, 2));
    }

    /**
     * Hitung status efektif suatu kepanitiaan pada tanggal acuan (default: hari ini)
     * Return: ['code' => 'aktif_berjalan'|'belum_mulai'|'berakhir'|'selesai'|'nonaktif', 'label' => ..., 'is_running' => bool, 'sisa_hari' => int]
     */
    public static function evaluateEffectiveStatus(array $panitia, ?string $refDate = null): array
    {
        $today = $refDate ?: date('Y-m-d');
        $rawStatus = strtolower(trim((string)($panitia['status'] ?? 'aktif')));
        $mulai = (string)($panitia['tanggal_mulai'] ?? '');
        $selesai = (string)($panitia['tanggal_selesai'] ?? '');

        if ($rawStatus === 'nonaktif') {
            return ['code' => 'nonaktif', 'label' => 'Nonaktif', 'is_running' => false, 'sisa_hari' => 0];
        }
        if ($rawStatus === 'selesai') {
            return ['code' => 'selesai', 'label' => 'Selesai (Ditutup)', 'is_running' => false, 'sisa_hari' => 0];
        }
        if ($mulai !== '' && $today < $mulai) {
            $days = max(0, (int)round((strtotime($mulai) - strtotime($today)) / 86400));
            return ['code' => 'belum_mulai', 'label' => "Akan Mulai ({$days} hari lagi)", 'is_running' => false, 'sisa_hari' => $days];
        }
        if ($selesai !== '' && $today > $selesai) {
            return ['code' => 'berakhir', 'label' => 'Masa Berlaku Berakhir', 'is_running' => false, 'sisa_hari' => 0];
        }

        $sisa = ($selesai !== '') ? max(0, (int)round((strtotime($selesai) - strtotime($today)) / 86400)) : 0;
        return ['code' => 'aktif_berjalan', 'label' => 'Aktif Berjalan', 'is_running' => true, 'sisa_hari' => $sisa];
    }

    /**
     * Resolve pembatasan Unit RBAC untuk user yang sedang login.
     * - Super Admin / tanpa batasan jenjang -> restricted=false, locked_unit=null
     * - User dibatasi 1 unit (misal SD) -> restricted=true, units=['SD'], locked_unit='SD'
     * - User dibatasi beberapa unit -> restricted=true, units=[...], locked_unit=null
     */
    public static function getUnitRbacScope(): array
    {
        if (!class_exists('Auth') || !Auth::check() || Auth::isSuperAdmin() || !Auth::isJenjangRestricted()) {
            return [
                'restricted'  => false,
                'units'       => [],
                'locked_unit' => null,
            ];
        }
        $allowed = array_values(array_unique(array_filter(array_map(
            static fn($v) => trim((string)$v),
            Auth::getAllowedJenjang()
        ))));
        if (empty($allowed)) {
            return [
                'restricted'  => false,
                'units'       => [],
                'locked_unit' => null,
            ];
        }
        return [
            'restricted'  => true,
            'units'       => $allowed,
            'locked_unit' => count($allowed) === 1 ? $allowed[0] : null,
        ];
    }

    /**
     * Cek apakah user yang login berhak mengakses / mengubah panitia pada unit tertentu
     */
    public static function canAccessUnit(string $unit): bool
    {
        $scope = self::getUnitRbacScope();
        if (!$scope['restricted']) {
            return true;
        }
        $uNorm = strtolower(trim($unit));
        foreach ($scope['units'] as $au) {
            if (strtolower(trim($au)) === $uNorm) {
                return true;
            }
        }
        return false;
    }

    /**
     * Daftar unit resmi (menghormati RBAC unit/jenjang)
     */
    public static function getUnitsList(): array
    {
        $units = ['Yayasan', 'PAUD', 'SD', 'SMP', 'SMA'];
        try {
            $rows = self::db()->findAll("SELECT DISTINCT TRIM(nama) AS nama FROM `master_unit_tugas` WHERE nama IS NOT NULL AND TRIM(nama) != '' ORDER BY id ASC");
            foreach ($rows as $r) {
                $u = trim((string)$r['nama']);
                if ($u !== '' && !in_array($u, $units, true)) {
                    $units[] = $u;
                }
            }
        } catch (Throwable $e) {}

        $scope = self::getUnitRbacScope();
        if ($scope['restricted']) {
            $allowedLow = array_map(static fn($v) => strtolower(trim((string)$v)), $scope['units']);
            $filtered = array_values(array_filter($units, static fn($u) => in_array(strtolower($u), $allowedLow, true)));
            return !empty($filtered) ? $filtered : $scope['units'];
        }
        return $units;
    }

    /**
     * Petakan Unit Panitia -> Scope Persuratan ('sekolah' untuk PAUD/SD/SMP/SMA, 'yayasan' untuk Yayasan/Semua Unit)
     */
    public static function resolvePersuratanTarget(string $unit = 'Yayasan'): array
    {
        $uRaw = trim($unit);
        $uUp  = strtoupper($uRaw);
        if ($uUp === '' || str_contains($uUp, 'YAYASAN') || str_contains($uUp, 'SEMUA') || $uUp === 'UMUM') {
            return [
                'scope'       => 'yayasan',
                'unit_nama'   => 'Yayasan',
                'scope_label' => 'Persuratan Yayasan',
            ];
        }
        if (preg_match('/^(PAUD|TK|KB)\b/', $uUp)) {
            $unitNorm = 'PAUD';
        } elseif (preg_match('/^SD(?:\s*IT|IT)?\b/', $uUp)) {
            $unitNorm = 'SD';
        } elseif (preg_match('/^SMP(?:\s*IT|IT)?\b/', $uUp)) {
            $unitNorm = 'SMP';
        } elseif (preg_match('/^SMA(?:\s*IT|IT)?\b/', $uUp)) {
            $unitNorm = 'SMA';
        } else {
            $unitNorm = $uRaw;
        }
        return [
            'scope'       => 'sekolah',
            'unit_nama'   => $unitNorm,
            'scope_label' => "Persuratan Sekolah ({$unitNorm})",
        ];
    }

    /**
     * Ambil info Nomor SK berikutnya + Penandatangan default langsung dari PersuratanModel
     * (Persuratan Sekolah untuk PAUD/SD/SMP/SMA, Persuratan Yayasan untuk Yayasan/Semua Unit)
     */
    public static function getNextSkInfoFromPersuratan(string $unit = 'Yayasan', ?string $tanggalSk = null): array
    {
        self::init();
        $target = self::resolvePersuratanTarget($unit);
        $scope = $target['scope'];
        $unitNama = $target['unit_nama'];
        $tgl = ($tanggalSk && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSk)) ? $tanggalSk : date('Y-m-d');

        $nomorSk = '';
        $nomorUrut = 1;
        $kodeSurat = 'SK';
        $jenisId = null;
        $formatNomor = '{no}/{kode}/{unit}/{romawi}/{tahun}';
        $kodeUnit = '';
        $lastNomorSurat = '';
        $otherUnitInfo = '';
        $ttdNama = '';
        $ttdJabatan = ($scope === 'yayasan') ? 'Ketua Yayasan Bina Insan Palu' : "Kepala Sekolah {$unitNama}";
        $ttdNiy = '';

        $persuratanPath = MODULES_PATH . '/persuratan/models/PersuratanModel.php';
        if (is_file($persuratanPath)) {
            try {
                require_once $persuratanPath;
                if (class_exists('PersuratanModel')) {
                    PersuratanModel::ensureSchema();
                    // Cari jenis surat SK pada scope terkait
                    $jenisRow = self::db()->find("
                        SELECT id, kode_surat
                        FROM `persuratan_jenis`
                        WHERE scope = ? AND is_active = 1
                          AND (
                              UPPER(TRIM(kode_surat)) IN ('SK', 'SK-PAN', 'SKEP')
                              OR LOWER(nama_jenis) LIKE '%keputusan%'
                              OR LOWER(nama_jenis) LIKE '%sk %'
                              OR LOWER(nama_jenis) = 'sk'
                          )
                        ORDER BY (UPPER(TRIM(kode_surat)) = 'SK') DESC, id ASC
                        LIMIT 1
                    ", [$scope]);
                    if ($jenisRow && !empty($jenisRow['id'])) {
                        $jenisId = (int)$jenisRow['id'];
                    }

                    $gen = PersuratanModel::generateNomorSurat($scope, $unitNama, $jenisId, $tgl);
                    $nomorSk        = (string)($gen['nomor_surat'] ?? '');
                    $nomorUrut      = (int)($gen['nomor_urut'] ?? 1);
                    $kodeSurat      = (string)($gen['kode_surat'] ?? 'SK');
                    $formatNomor    = (string)($gen['format_nomor'] ?? '{no}/{kode}/{unit}/{romawi}/{tahun}');
                    $kodeUnit       = (string)($gen['kode_unit'] ?? '');
                    $lastNomorSurat = (string)($gen['last_nomor_surat'] ?? '');
                    if (!empty($gen['other_unit_last']) && $lastNomorSurat === '') {
                        $otherUnitInfo = "Catatan: nomor {$gen['other_unit_last']} tercatat di unit {$gen['other_unit_nama']}";
                    }

                    // Jika jenis SK belum terdaftar di persuratan_jenis (fallback kode 'SRT'), ganti segmen /SRT/ menjadi /SK/
                    if ($jenisId === null && $kodeSurat === 'SRT' && str_contains($nomorSk, '/SRT/')) {
                        $nomorSk = str_replace('/SRT/', '/SK/', $nomorSk);
                        $kodeSurat = 'SK';
                    }

                    // Cek juga panitia_kegiatan pada unit & tahun yang sama agar SK Panitia sebelumnya yang belum tersinkron ke persuratan tidak bentrok nomor
                    $yearInt = (int)date('Y', strtotime($tgl));
                    $panRows = self::db()->findAll("
                        SELECT unit, nomor_sk
                        FROM `panitia_kegiatan`
                        WHERE (YEAR(COALESCE(tanggal_sk, tanggal_mulai)) = ? OR nomor_sk LIKE ?)
                          AND nomor_sk IS NOT NULL AND TRIM(nomor_sk) != ''
                    ", [$yearInt, '%/' . $yearInt]);
                    $maxPanNo = 0;
                    $maxPanStr = '';
                    $targetKey = PersuratanModel::normalizeUnitKey($unitNama);
                    foreach ($panRows as $pr) {
                        $pTarget = self::resolvePersuratanTarget((string)($pr['unit'] ?? 'Yayasan'));
                        if ($pTarget['scope'] !== $scope) continue;
                        if ($scope === 'sekolah' && PersuratanModel::normalizeUnitKey($pTarget['unit_nama']) !== $targetKey) continue;
                        $pNo = PersuratanModel::extractNomorUrutFromNomor((string)$pr['nomor_sk']);
                        if ($pNo !== null && $pNo > $maxPanNo) {
                            $maxPanNo = $pNo;
                            $maxPanStr = trim((string)$pr['nomor_sk']);
                        }
                    }
                    if ($maxPanNo >= $nomorUrut) {
                        $nomorUrut = $maxPanNo + 1;
                        $lastNomorSurat = $maxPanStr ?: $lastNomorSurat;
                        $ts = strtotime($tgl) ?: time();
                        $romawiMap = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
                        $nomorSk = strtr($formatNomor, [
                            '{no}'     => str_pad((string)$nomorUrut, 3, '0', STR_PAD_LEFT),
                            '{kode}'   => $kodeSurat,
                            '{unit}'   => $kodeUnit ?: strtoupper($unitNama),
                            '{romawi}' => $romawiMap[(int)date('n', $ts)] ?? 'I',
                            '{bulan}'  => date('m', $ts),
                            '{tahun}'  => date('Y', $ts),
                        ]);
                    }

                    // Ambil penandatangan resmi sesuai scope & unit
                    if ($scope === 'sekolah') {
                        $ks = PersuratanModel::getKepalaSekolahFromSettings($unitNama);
                        if (!empty($ks['nama'])) $ttdNama = trim((string)$ks['nama']);
                        if (!empty($ks['jabatan'])) $ttdJabatan = trim((string)$ks['jabatan']);
                        if (!empty($ks['nip'])) $ttdNiy = trim((string)$ks['nip']);
                    } else {
                        $kopY = PersuratanModel::getKopByUnit('yayasan', 'Yayasan');
                        if (!empty($kopY['penandatangan_nama'])) $ttdNama = trim((string)$kopY['penandatangan_nama']);
                        if (!empty($kopY['penandatangan_jabatan'])) $ttdJabatan = trim((string)$kopY['penandatangan_jabatan']);
                        if (!empty($kopY['penandatangan_niy'])) $ttdNiy = trim((string)$kopY['penandatangan_niy']);
                    }
                }
            } catch (Throwable $e) {
                error_log('PanitiaModel getNextSkInfoFromPersuratan error: ' . $e->getMessage());
            }
        }

        if ($nomorSk === '') {
            $year = date('Y', strtotime($tgl));
            $monthRom = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'][(int)date('n', strtotime($tgl))] ?? 'I';
            $cnt = (int)(self::db()->find("SELECT COUNT(*) AS c FROM `panitia_kegiatan` WHERE YEAR(tanggal_sk) = ?", [(int)$year])['c'] ?? 0) + 1;
            $uCode = ($scope === 'yayasan') ? 'YBIP' : strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $unitNama));
            $nomorSk = str_pad((string)$cnt, 3, '0', STR_PAD_LEFT) . "/SK/{$uCode}/{$monthRom}/{$year}";
            $nomorUrut = $cnt;
        }

        return [
            'nomor_sk'              => $nomorSk,
            'nomor_urut'            => $nomorUrut,
            'kode_surat'            => $kodeSurat,
            'jenis_id'              => $jenisId,
            'scope'                 => $scope,
            'unit_nama'             => $unitNama,
            'scope_label'           => $target['scope_label'],
            'last_nomor_surat'      => $lastNomorSurat,
            'other_unit_info'       => $otherUnitInfo,
            'penandatangan_nama'    => $ttdNama,
            'penandatangan_jabatan' => $ttdJabatan,
            'penandatangan_niy'     => $ttdNiy,
        ];
    }

    /**
     * Generate nomor SK default sesuai urutan Surat Keluar Persuratan Sekolah / Yayasan
     */
    public static function generateDefaultNomorSk(string $unit = 'Yayasan', ?string $tanggalSk = null): string
    {
        $info = self::getNextSkInfoFromPersuratan($unit, $tanggalSk);
        return (string)$info['nomor_sk'];
    }

    /**
     * Default teks konsiderans SK Panitia
     */
    public static function defaultSkTexts(string $namaPanitia = '', string $unit = 'Yayasan'): array
    {
        $keg = $namaPanitia !== '' ? $namaPanitia : 'kegiatan lembaga';
        $lembaga = ($unit === 'Yayasan' || $unit === 'Semua Unit')
            ? 'Yayasan Bina Insan Palu'
            : "Unit {$unit} Sekolah Islam Terpadu Bina Insan Palu";
        return [
            'menimbang' => "1. Bahwa dalam rangka kelancaran, ketertiban, dan keberhasilan pelaksanaan {$keg} di lingkungan {$lembaga}, dipandang perlu membentuk susunan kepanitiaan.\n2. Bahwa nama-nama yang tercantum dalam lampiran Surat Keputusan ini dipandang cakap dan mampu melaksanakan amanah kepanitiaan dimaksud.",
            'mengingat' => "1. Anggaran Dasar dan Anggaran Rumah Tangga Yayasan Bina Insan Palu.\n2. Program Kerja Tahunan {$lembaga}.\n3. Hasil rapat koordinasi pimpinan terkait pelaksanaan {$keg}.",
            'memutuskan' => "Menetapkan susunan panitia {$keg} sebagaimana tercantum dalam lampiran Surat Keputusan ini.\nPanitia bertanggung jawab melaksanakan tugas sesuai bidang masing-masing serta melaporkan hasil kegiatan kepada Pimpinan.\nSegala biaya dan insentif yang timbul akibat diterbitkannya Surat Keputusan ini dibebankan pada anggaran yang berlaku selama masa aktif kepanitiaan.\nSurat Keputusan ini berlaku sejak tanggal mulai hingga tanggal selesai kepanitiaan, dan apabila di kemudian hari terdapat kekeliruan akan diperbaiki sebagaimana mestinya.",
        ];
    }

    /**
     * Ambil daftar kepanitiaan lengkap dengan ringkasan anggota & total insentif
     */
    public static function getPanitiaList(array $filters = []): array
    {
        self::init();
        $where = ['1=1'];
        $params = [];

        $rbacScope = self::getUnitRbacScope();
        if ($rbacScope['restricted']) {
            $ph = implode(',', array_fill(0, count($rbacScope['units']), '?'));
            $where[] = "LOWER(TRIM(pk.unit)) IN ({$ph})";
            foreach ($rbacScope['units'] as $au) {
                $params[] = strtolower(trim($au));
            }
        }

        if (!empty($filters['unit']) && $filters['unit'] !== 'semua') {
            $where[] = "pk.unit = ?";
            $params[] = trim((string)$filters['unit']);
        }
        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(pk.nama_panitia LIKE ? OR pk.nomor_sk LIKE ? OR pk.unit LIKE ? OR pk.keterangan LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $rows = self::db()->findAll("
            SELECT pk.*,
                   COALESCE(ag.total_anggota, 0) AS total_anggota,
                   COALESCE(ag.total_insentif, 0) AS total_insentif_dasar,
                   COALESCE(ag.total_insentif, 0) AS total_insentif,
                   COALESCE(ss.total_sesi, 0) AS total_sesi
            FROM `panitia_kegiatan` pk
            LEFT JOIN (
                SELECT panitia_id,
                       COUNT(*) AS total_anggota,
                       COALESCE(SUM(CASE WHEN is_active = 1 THEN insentif ELSE 0 END), 0) AS total_insentif
                FROM `panitia_anggota`
                WHERE is_active = 1
                GROUP BY panitia_id
            ) ag ON ag.panitia_id = pk.id
            LEFT JOIN (
                SELECT panitia_id, COUNT(*) AS total_sesi
                FROM `panitia_absensi_sesi`
                GROUP BY panitia_id
            ) ss ON ss.panitia_id = pk.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY (pk.status = 'aktif' AND CURDATE() BETWEEN pk.tanggal_mulai AND pk.tanggal_selesai) DESC,
                     pk.tanggal_mulai DESC, pk.id DESC
        ", $params);

        // Hitung insentif efektif berbasis absensi untuk panitia yang sudah memiliki sesi absensi
        $panIdsWithSesi = [];
        foreach ($rows as $r) {
            if ((int)($r['total_sesi'] ?? 0) > 0) {
                $panIdsWithSesi[] = (int)$r['id'];
            }
        }
        $effTotalsByPan = [];
        if (!empty($panIdsWithSesi)) {
            $attSummaries = self::getAttendanceSummariesForPanitias($panIdsWithSesi);
            $phPan = implode(',', array_fill(0, count($panIdsWithSesi), '?'));
            $agRows = self::db()->findAll("
                SELECT panitia_id, pegawai_id, insentif
                FROM `panitia_anggota`
                WHERE is_active = 1 AND panitia_id IN ({$phPan})
            ", $panIdsWithSesi);
            foreach ($agRows as $ar) {
                $pId = (int)$ar['panitia_id'];
                $pegId = (int)$ar['pegawai_id'];
                $sum = $attSummaries[$pId] ?? null;
                $calc = self::calculateEffectiveInsentif((float)$ar['insentif'], $sum, $pegId);
                $effTotalsByPan[$pId] = ($effTotalsByPan[$pId] ?? 0.0) + $calc['insentif_efektif'];
            }
        }

        $statusFilter = trim((string)($filters['status'] ?? ''));
        $out = [];
        foreach ($rows as $r) {
            $eff = self::evaluateEffectiveStatus($r);
            $r['eff_code']   = $eff['code'];
            $r['eff_label']  = $eff['label'];
            $r['is_running'] = $eff['is_running'];
            $r['sisa_hari']  = $eff['sisa_hari'];
            $r['min_kehadiran_persen'] = max(1, min(100, (int)($r['min_kehadiran_persen'] ?? 80)));
            $r['total_sesi'] = (int)($r['total_sesi'] ?? 0);
            if ($r['total_sesi'] > 0 && array_key_exists((int)$r['id'], $effTotalsByPan)) {
                $r['total_insentif'] = $effTotalsByPan[(int)$r['id']];
            }

            if ($statusFilter !== '' && $statusFilter !== 'semua') {
                if ($statusFilter === 'berjalan' && !$eff['is_running']) {
                    continue;
                } elseif ($statusFilter === 'berakhir' && !in_array($eff['code'], ['berakhir', 'selesai'], true)) {
                    continue;
                } elseif (in_array($statusFilter, ['aktif', 'selesai', 'nonaktif'], true) && $r['status'] !== $statusFilter) {
                    continue;
                }
            }
            $out[] = $r;
        }
        return $out;
    }

    public static function getPanitiaById(int $id): ?array
    {
        self::init();
        if ($id <= 0) {
            return null;
        }
        $row = self::db()->find("SELECT * FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$id]);
        if (!$row) {
            return null;
        }
        $eff = self::evaluateEffectiveStatus($row);
        $row['eff_code']   = $eff['code'];
        $row['eff_label']  = $eff['label'];
        $row['is_running'] = $eff['is_running'];
        $row['sisa_hari']  = $eff['sisa_hari'];
        $row['min_kehadiran_persen'] = max(1, min(100, (int)($row['min_kehadiran_persen'] ?? 80)));
        $row['anggota']    = self::getAnggotaByPanitia($id);

        $attSummary = self::getAttendanceSummaryByPanitia($id, $row['min_kehadiran_persen']);
        $row['total_sesi'] = (int)$attSummary['total_sesi'];
        $row['attendance_summary'] = $attSummary;

        $totDasar = 0.0;
        $totEff = 0.0;
        $memenuhiCount = 0;
        foreach ($row['anggota'] as &$ag) {
            $baseIns = (float)$ag['insentif'];
            $calc = self::calculateEffectiveInsentif($baseIns, $attSummary, (int)$ag['pegawai_id']);
            $ag['insentif_dasar']       = $baseIns;
            $ag['insentif_efektif']     = $calc['insentif_efektif'];
            $ag['hadir_count']          = $calc['hadir'];
            $ag['izin_count']           = $calc['izin'];
            $ag['sakit_count']          = $calc['sakit'];
            $ag['alpa_count']           = $calc['alpa'];
            $ag['total_sesi']           = $calc['total_sesi'];
            $ag['persen_hadir']         = $calc['persen_hadir'];
            $ag['min_kehadiran_persen'] = $calc['min_kehadiran_persen'];
            $ag['memenuhi_absensi']     = $calc['memenuhi_absensi'];
            $ag['insentif_persen']      = $calc['insentif_persen'];
            if ((int)$ag['is_active'] === 1) {
                $totDasar += $baseIns;
                $totEff += $calc['insentif_efektif'];
                if ($calc['memenuhi_absensi']) {
                    $memenuhiCount++;
                }
            }
        }
        unset($ag);

        $row['total_anggota']        = count($row['anggota']);
        $row['total_insentif_dasar'] = $totDasar;
        $row['total_insentif']       = $totEff;
        $row['memenuhi_count']       = $memenuhiCount;
        return $row;
    }

    public static function getAnggotaByPanitia(int $panitiaId): array
    {
        self::init();
        return self::db()->findAll("
            SELECT pa.*,
                   p.nama AS nama_pegawai, p.gelar, p.niy, p.jabatan AS jabatan_asli, p.unit_tugas AS unit_asli,
                   COALESCE(pen.unit_penugasan, NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_pegawai,
                   COALESCE(pen.jabatan_penugasan, NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS jabatan_pegawai
            FROM `panitia_anggota` pa
            INNER JOIN `pegawai` p ON p.id = pa.pegawai_id
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT mu.nama ORDER BY pp.id SEPARATOR ', ') AS unit_penugasan,
                       GROUP_CONCAT(DISTINCT mj.nama ORDER BY pp.id SEPARATOR ', ') AS jabatan_penugasan
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE pa.panitia_id = ?
            ORDER BY pa.urutan ASC, pa.id ASC
        ", [$panitiaId]);
    }

    /**
     * Daftar pegawai aktif untuk dropdown tambah anggota panitia
     */
    public static function getActivePegawaiOptions(): array
    {
        self::init();
        $rows = self::db()->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy,
                   COALESCE(pen.unit_penugasan, NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_efektif,
                   COALESCE(pen.jabatan_penugasan, NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS jabatan_efektif
            FROM `pegawai` p
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       GROUP_CONCAT(DISTINCT mu.nama ORDER BY pp.id SEPARATOR ', ') AS unit_penugasan,
                       GROUP_CONCAT(DISTINCT mj.nama ORDER BY pp.id SEPARATOR ', ') AS jabatan_penugasan
                FROM `pegawai_penugasan` pp
                INNER JOIN `penugasan_grup` pg ON pg.id = pp.grup_id AND pg.is_active = 1
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE p.is_active = 1
            ORDER BY p.nama ASC
        ");
        foreach ($rows as &$r) {
            $g = trim((string)($r['gelar'] ?? ''));
            $r['nama_tampil'] = trim((string)$r['nama'] . ($g !== '' && stripos((string)$r['nama'], $g) === false ? ', ' . $g : ''));
        }
        unset($r);
        return $rows;
    }

    /**
     * Simpan / Edit Kepanitiaan + Redaksi SK + Tanggal Mulai & Selesai
     */
    public static function savePanitia(array $data, ?int $userId = null): int
    {
        self::init();
        $id          = (int)($data['id'] ?? 0);
        $nama        = trim((string)($data['nama_panitia'] ?? ''));
        $rbacScope   = self::getUnitRbacScope();
        if ($rbacScope['restricted']) {
            if ($rbacScope['locked_unit'] !== null) {
                // Otomatis kunci ke unit RBAC user (misal: SD tidak perlu pilih lagi)
                $unit = $rbacScope['locked_unit'];
            } else {
                $reqUnit = trim((string)($data['unit'] ?? ''));
                if ($reqUnit === '' || !self::canAccessUnit($reqUnit)) {
                    throw new InvalidArgumentException('Unit kepanitiaan tidak sesuai dengan hak akses unit RBAC Anda.');
                }
                $unit = $reqUnit;
            }
        } else {
            $unit = trim((string)($data['unit'] ?? 'Yayasan')) ?: 'Yayasan';
        }
        $tanggalSk   = trim((string)($data['tanggal_sk'] ?? '')) ?: date('Y-m-d');
        $skInfo      = self::getNextSkInfoFromPersuratan($unit, $tanggalSk);
        $nomorSk     = trim((string)($data['nomor_sk'] ?? '')) ?: $skInfo['nomor_sk'];
        $tglMulai    = trim((string)($data['tanggal_mulai'] ?? ''));
        $tglSelesai  = trim((string)($data['tanggal_selesai'] ?? ''));
        $status      = in_array($data['status'] ?? 'aktif', ['aktif', 'selesai', 'nonaktif'], true) ? $data['status'] : 'aktif';
        $syncGaji    = !empty($data['sync_penggajian']) ? 1 : 0;
        $minHadir    = isset($data['min_kehadiran_persen']) && $data['min_kehadiran_persen'] !== ''
            ? max(1, min(100, (int)$data['min_kehadiran_persen']))
            : 80;

        if ($nama === '') {
            throw new InvalidArgumentException('Nama Kepanitiaan wajib diisi.');
        }
        if ($tglMulai === '' || $tglSelesai === '') {
            throw new InvalidArgumentException('Tanggal Mulai dan Tanggal Selesai masa aktif panitia wajib diisi.');
        }
        if (strtotime($tglSelesai) < strtotime($tglMulai)) {
            throw new InvalidArgumentException('Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.');
        }

        $defaults = self::defaultSkTexts($nama, $unit);
        $menimbang   = trim((string)($data['menimbang'] ?? '')) ?: $defaults['menimbang'];
        $mengingat   = trim((string)($data['mengingat'] ?? '')) ?: $defaults['mengingat'];
        $memutuskan  = trim((string)($data['memutuskan'] ?? '')) ?: $defaults['memutuskan'];
        $kotaSk      = trim((string)($data['kota_sk'] ?? 'Palu')) ?: 'Palu';
        $ttdNama     = trim((string)($data['penandatangan_nama'] ?? '')) ?: ($skInfo['penandatangan_nama'] ?: null);
        $ttdJabatan  = trim((string)($data['penandatangan_jabatan'] ?? '')) ?: ($skInfo['penandatangan_jabatan'] ?: 'Ketua Yayasan Bina Insan Palu');
        $ttdNiy      = trim((string)($data['penandatangan_niy'] ?? '')) ?: ($skInfo['penandatangan_niy'] ?: null);
        $keterangan  = trim((string)($data['keterangan'] ?? '')) ?: null;

        if ($id > 0) {
            $existing = self::db()->find("SELECT persuratan_surat_id, persuratan_scope FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$id]);
            self::db()->query("
                UPDATE `panitia_kegiatan`
                SET `nama_panitia` = ?, `nomor_sk` = ?, `tanggal_sk` = ?, `unit` = ?,
                    `tanggal_mulai` = ?, `tanggal_selesai` = ?, `status` = ?, `sync_penggajian` = ?,
                    `min_kehadiran_persen` = ?,
                    `menimbang` = ?, `mengingat` = ?, `memutuskan` = ?, `kota_sk` = ?,
                    `penandatangan_nama` = ?, `penandatangan_jabatan` = ?, `penandatangan_niy` = ?,
                    `keterangan` = ?, `updated_at` = NOW()
                WHERE `id` = ?
            ", [
                $nama, $nomorSk, $tanggalSk, $unit,
                $tglMulai, $tglSelesai, $status, $syncGaji,
                $minHadir,
                $menimbang, $mengingat, $memutuskan, $kotaSk,
                $ttdNama, $ttdJabatan, $ttdNiy, $keterangan, $id,
            ]);

            // Sinkronkan perubahan ke arsip Surat Keluar Persuratan jika sudah tertaut
            self::syncSkToPersuratan(
                $id,
                $skInfo,
                $nomorSk,
                $tanggalSk,
                $nama,
                $tglMulai,
                $tglSelesai,
                (string)$ttdNama,
                (string)$ttdJabatan,
                (string)$ttdNiy,
                !empty($existing['persuratan_surat_id']) ? (int)$existing['persuratan_surat_id'] : null,
                (string)($existing['persuratan_scope'] ?? '')
            );
            // Sinkronkan perubahan panitia (nama, SK, tanggal, status) ke Riwayat Karir Pegawai
            self::syncPanitiaToKarir($id);
            return $id;
        }

        // Catat otomatis ke Surat Keluar Persuratan Sekolah / Yayasan agar urutan nomor surat selalu lanjut & tidak bentrok
        $persuratanId = self::syncSkToPersuratan(
            0,
            $skInfo,
            $nomorSk,
            $tanggalSk,
            $nama,
            $tglMulai,
            $tglSelesai,
            (string)$ttdNama,
            (string)$ttdJabatan,
            (string)$ttdNiy,
            null,
            ''
        );
        // Ambil kembali nomor surat final bila PersuratanModel mendeteksi duplikat dan menggeser nomor urut
        if ($persuratanId && class_exists('PersuratanModel')) {
            $savedSurat = PersuratanModel::getSuratById($persuratanId);
            if ($savedSurat && !empty($savedSurat['nomor_surat'])) {
                $nomorSk = (string)$savedSurat['nomor_surat'];
            }
        }

        self::db()->query("
            INSERT INTO `panitia_kegiatan` (
                `nama_panitia`, `nomor_sk`, `tanggal_sk`, `unit`,
                `tanggal_mulai`, `tanggal_selesai`, `status`, `sync_penggajian`, `min_kehadiran_persen`,
                `menimbang`, `mengingat`, `memutuskan`, `kota_sk`,
                `penandatangan_nama`, `penandatangan_jabatan`, `penandatangan_niy`,
                `persuratan_surat_id`, `persuratan_scope`,
                `keterangan`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $nama, $nomorSk, $tanggalSk, $unit,
            $tglMulai, $tglSelesai, $status, $syncGaji, $minHadir,
            $menimbang, $mengingat, $memutuskan, $kotaSk,
            $ttdNama, $ttdJabatan, $ttdNiy,
            $persuratanId, $skInfo['scope'],
            $keterangan, $userId,
        ]);
        return (int)self::db()->lastInsertId();
    }

    /**
     * Sinkronkan SK Panitia ke arsip Surat Keluar pada Persuratan Sekolah (PAUD/SD/SMP/SMA) atau Persuratan Yayasan
     */
    private static function syncSkToPersuratan(
        int $panitiaId,
        array $skInfo,
        string $nomorSk,
        string $tanggalSk,
        string $namaPanitia,
        string $tglMulai,
        string $tglSelesai,
        string $ttdNama,
        string $ttdJabatan,
        string $ttdNiy,
        ?int $existingSuratId = null,
        string $existingScope = ''
    ): ?int {
        try {
            $persuratanPath = MODULES_PATH . '/persuratan/models/PersuratanModel.php';
            if (!is_file($persuratanPath)) {
                return $existingSuratId;
            }
            require_once $persuratanPath;
            if (!class_exists('PersuratanModel')) {
                return $existingSuratId;
            }
            PersuratanModel::ensureSchema();

            $scope = (string)($skInfo['scope'] ?? 'yayasan');
            $unitNama = (string)($skInfo['unit_nama'] ?? 'Yayasan');
            $jenisId = !empty($skInfo['jenis_id']) ? (int)$skInfo['jenis_id'] : null;

            // Jika saat edit scope berpindah (misal Yayasan <-> Sekolah), hapus arsip lama & buat di scope baru
            if ($existingSuratId && $existingScope !== '' && $existingScope !== $scope) {
                try {
                    PersuratanModel::deleteSurat($existingScope, $existingSuratId);
                } catch (Throwable $e) {}
                $existingSuratId = null;
            }

            $payload = [
                'arah'                  => 'keluar',
                'unit_nama'             => $unitNama,
                'jenis_id'              => $jenisId,
                'kode_surat'            => $skInfo['kode_surat'] ?? 'SK',
                'nomor_surat'           => $nomorSk,
                'tanggal_surat'         => $tanggalSk,
                'perihal'               => 'SK Pembentukan ' . $namaPanitia,
                'tujuan'                => 'Susunan ' . $namaPanitia,
                'sifat_surat'           => 'Penting',
                'status_surat'          => 'Terkirim',
                'ttd_mode'              => 'manual',
                'penandatangan'         => $ttdNama,
                'penandatangan_jabatan' => $ttdJabatan,
                'penandatangan_niy'     => $ttdNiy,
                'isi_ringkas'           => "Surat Keputusan Panitia ({$namaPanitia}) masa aktif " . self::formatTanggalIndo($tglMulai) . ' s.d. ' . self::formatTanggalIndo($tglSelesai) . '. Dibuat otomatis dari modul Kelola Panitia.',
            ];

            $savedId = PersuratanModel::saveSurat($scope, $payload, null, $existingSuratId);
            if ($panitiaId > 0 && $savedId > 0) {
                self::db()->query(
                    "UPDATE `panitia_kegiatan` SET `persuratan_surat_id` = ?, `persuratan_scope` = ? WHERE `id` = ?",
                    [$savedId, $scope, $panitiaId]
                );
            }
            return $savedId > 0 ? $savedId : $existingSuratId;
        } catch (Throwable $e) {
            error_log('PanitiaModel syncSkToPersuratan error: ' . $e->getMessage());
            return $existingSuratId;
        }
    }

    public static function updateStatus(int $id, string $status): bool
    {
        self::init();
        if ($id <= 0 || !in_array($status, ['aktif', 'selesai', 'nonaktif'], true)) {
            return false;
        }
        self::db()->query("UPDATE `panitia_kegiatan` SET `status` = ?, `updated_at` = NOW() WHERE `id` = ?", [$status, $id]);
        self::syncPanitiaToKarir($id);
        return true;
    }

    public static function deletePanitia(int $id): bool
    {
        self::init();
        if ($id <= 0) {
            return false;
        }
        try {
            $row = self::db()->find("SELECT persuratan_surat_id, persuratan_scope FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$id]);
            if ($row && !empty($row['persuratan_surat_id']) && !empty($row['persuratan_scope'])) {
                $persuratanPath = MODULES_PATH . '/persuratan/models/PersuratanModel.php';
                if (is_file($persuratanPath)) {
                    require_once $persuratanPath;
                    if (class_exists('PersuratanModel')) {
                        PersuratanModel::deleteSurat((string)$row['persuratan_scope'], (int)$row['persuratan_surat_id']);
                    }
                }
            }
        } catch (Throwable $e) {}
        self::removePanitiaFromKarir($id);
        self::db()->query("DELETE FROM `panitia_absensi_detail` WHERE `panitia_id` = ?", [$id]);
        self::db()->query("DELETE FROM `panitia_absensi_sesi` WHERE `panitia_id` = ?", [$id]);
        self::db()->query("DELETE FROM `panitia_anggota` WHERE `panitia_id` = ?", [$id]);
        self::db()->query("DELETE FROM `panitia_kegiatan` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * Seed template tugas masing-masing divisi secara otomatis jika belum ada data
     */
    public static function seedDefaultDivisiTemplates(): void
    {
        try {
            $cnt = (int)(self::db()->find("SELECT COUNT(*) AS c FROM `panitia_divisi_template`")['c'] ?? 0);
            if ($cnt > 0) {
                return;
            }
            $defaults = [
                [
                    'nama_divisi'       => 'Pengurus Inti',
                    'tugas_koordinator' => "1. Bertanggung jawab penuh atas perencanaan, pelaksanaan, dan evaluasi keseluruhan kegiatan.\n2. Memimpin rapat koordinasi seluruh koordinator divisi.\n3. Mengambil keputusan strategis dan melaporkan hasil kegiatan kepada Pimpinan.",
                    'tugas_anggota'     => "1. Membantu Ketua dalam pengelolaan administrasi, surat-menyurat, dan notulensi rapat (Sekretaris).\n2. Menyusun RAB, mengelola arus kas, dan menyusun laporan pertanggungjawaban keuangan (Bendahara).\n3. Mendukung kelancaran koordinasi antar divisi panitia.",
                    'urutan'            => 1,
                ],
                [
                    'nama_divisi'       => 'Divisi Acara',
                    'tugas_koordinator' => "1. Menyusun konsep, rundown, dan teknis pelaksanaan acara dari pembukaan hingga penutupan.\n2. Mengkoordinasikan MC, pengisi acara, narasumber, dan seluruh anggota divisi acara.\n3. Memastikan seluruh rangkaian acara berjalan tepat waktu dan sesuai susunan kegiatan.",
                    'tugas_anggota'     => "1. Menyiapkan kebutuhan teknis panggung, properti acara, dan daftar hadir pengisi acara.\n2. Mendampingi pengisi acara/tamu serta mengatur alur mobilisasi peserta selama acara.\n3. Membantu kelancaran transisi antar sesi sesuai arahan Koordinator Acara.",
                    'urutan'            => 2,
                ],
                [
                    'nama_divisi'       => 'Divisi Keamanan',
                    'tugas_koordinator' => "1. Menyusun rencana pengamanan, penempatan pos jaga, dan alur lalu lintas/parkir area kegiatan.\n2. Mengkoordinasikan seluruh anggota keamanan sebelum, selama, dan sesudah kegiatan berlangsung.\n3. Menangani situasi darurat/kendala ketertiban serta berkoordinasi langsung dengan Ketua Panitia.",
                    'tugas_anggota'     => "1. Menjaga ketertiban, kenyamanan, dan keamanan seluruh area kegiatan dan tamu undangan.\n2. Mengatur parkir kendaraan peserta, orang tua, dan tamu agar tertib dan aman.\n3. Memantau pintu masuk/keluar serta segera melapor ke Koordinator bila terjadi kendala di lapangan.",
                    'urutan'            => 3,
                ],
                [
                    'nama_divisi'       => 'Divisi Perlengkapan & Sarpras',
                    'tugas_koordinator' => "1. Menginventarisir seluruh kebutuhan sarana, prasarana, sound system, tenda, kursi, dan dekorasi.\n2. Mengatur pengadaan, peminjaman, penataan lokasi, dan pengembalian seluruh peralatan.\n3. Memastikan kelayakan fasilitas teknis (listrik, audio, LCD/proyektor) sebelum acara dimulai.",
                    'tugas_anggota'     => "1. Menata tempat, meja, kursi, spanduk, dan perlengkapan lain sesuai denah kegiatan.\n2. Membantu operasional teknis sound system, listrik, dan peralatan selama acara berlangsung.\n3. Merapikan, mengecek kelengkapan, dan mengembalikan seluruh perlengkapan setelah acara selesai.",
                    'urutan'            => 4,
                ],
                [
                    'nama_divisi'       => 'Divisi Konsumsi',
                    'tugas_koordinator' => "1. Merencanakan menu, jumlah porsi, anggaran, dan jadwal penyediaan konsumsi panitia, tamu, dan peserta.\n2. Mengkoordinasikan pemesanan/pengolahan serta pembagian konsumsi tepat waktu.\n3. Memastikan kebersihan, kehalalan, dan kecukupan stok konsumsi selama kegiatan.",
                    'tugas_anggota'     => "1. Menyiapkan, mengemas, dan mendistribusikan konsumsi kepada tamu VIP, peserta, dan panitia.\n2. Memastikan ketersediaan air minum dan jamuan di meja tamu/ruang transit.\n3. Membantu menjaga kebersihan area konsumsi serta merapikan peralatan makan.",
                    'urutan'            => 5,
                ],
                [
                    'nama_divisi'       => 'Divisi Humas & Dokumentasi',
                    'tugas_koordinator' => "1. Menyusun strategi publikasi, undangan resmi, dan penyebaran informasi kegiatan.\n2. Mengkoordinasikan tim foto, video, desain grafis, dan publikasi media sosial lembaga.\n3. Menghimpun seluruh arsip dokumentasi kegiatan untuk laporan pertanggungjawaban.",
                    'tugas_anggota'     => "1. Mendistribusikan undangan serta melayani informasi bagi tamu, orang tua, dan peserta.\n2. Mengambil dokumentasi foto dan video seluruh momen penting kegiatan.\n3. Membantu pengeditan materi publikasi (flyer, spanduk, reels) dan pengarsipan foto.",
                    'urutan'            => 6,
                ],
                [
                    'nama_divisi'       => 'Divisi Kesekretariatan & Pendaftaran',
                    'tugas_koordinator' => "1. Mengkoordinasikan pembuatan daftar hadir, formulir pendaftaran, ID card, sertifikat, dan berkas acara.\n2. Mengatur alur registrasi peserta dan tamu undangan agar tertib dan cepat.\n3. Merekap data kehadiran peserta/tamu untuk laporan kegiatan.",
                    'tugas_anggota'     => "1. Melayani registrasi/daftar ulang peserta dan tamu di meja pendaftaran.\n2. Membagikan perlengkapan peserta (kit, nomor urut, sertifikat, atau cenderamata).\n3. Menginput dan merapikan berkas administrasi serta daftar hadir.",
                    'urutan'            => 7,
                ],
                [
                    'nama_divisi'       => 'Divisi P3K & Kesehatan',
                    'tugas_koordinator' => "1. Menyiapkan kotak P3K, obat-obatan dasar, dan ruang/pos kesehatan selama kegiatan.\n2. Mengkoordinasikan penanganan pertama bila ada peserta atau panitia yang memerlukan pertolongan medis.\n3. Menyiapkan kontak/jalur rujukan fasilitas kesehatan terdekat untuk keadaan darurat.",
                    'tugas_anggota'     => "1. Berjaga di pos kesehatan dan memantau kondisi kesehatan peserta selama kegiatan.\n2. Memberikan pertolongan pertama pada keluhan ringan (pusing, luka ringan, kelelahan).\n3. Membantu evakuasi dan pendampingan peserta yang membutuhkan istirahat atau rujukan.",
                    'urutan'            => 8,
                ],
            ];
            foreach ($defaults as $d) {
                self::db()->query("
                    INSERT IGNORE INTO `panitia_divisi_template` (`nama_divisi`, `tugas_koordinator`, `tugas_anggota`, `urutan`, `is_active`)
                    VALUES (?, ?, ?, ?, 1)
                ", [$d['nama_divisi'], $d['tugas_koordinator'], $d['tugas_anggota'], $d['urutan']]);
            }
        } catch (Throwable $e) {
            error_log('PanitiaModel seedDefaultDivisiTemplates error: ' . $e->getMessage());
        }
    }

    /**
     * Ambil daftar seluruh Template Divisi & Tugas
     */
    public static function getDivisiTemplates(bool $onlyActive = false): array
    {
        self::init();
        $where = $onlyActive ? "WHERE `is_active` = 1" : "";
        return self::db()->findAll("
            SELECT * FROM `panitia_divisi_template`
            {$where}
            ORDER BY `urutan` ASC, `nama_divisi` ASC
        ");
    }

    /**
     * Simpan / Edit Template Divisi & Tugas (Koordinator + Anggota)
     */
    public static function saveDivisiTemplate(array $data): int
    {
        self::init();
        $id           = (int)($data['id'] ?? 0);
        $namaDivisi   = trim((string)($data['nama_divisi'] ?? ''));
        $tugasKoor    = trim((string)($data['tugas_koordinator'] ?? '')) ?: null;
        $tugasAnggota = trim((string)($data['tugas_anggota'] ?? '')) ?: null;
        $urutan       = max(1, (int)($data['urutan'] ?? 10));
        $isActive     = isset($data['is_active']) ? ((int)$data['is_active'] === 1 ? 1 : 0) : 1;

        if ($namaDivisi === '') {
            throw new InvalidArgumentException('Nama Divisi wajib diisi.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `panitia_divisi_template`
                SET `nama_divisi` = ?, `tugas_koordinator` = ?, `tugas_anggota` = ?, `urutan` = ?, `is_active` = ?, `updated_at` = NOW()
                WHERE `id` = ?
            ", [$namaDivisi, $tugasKoor, $tugasAnggota, $urutan, $isActive, $id]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `panitia_divisi_template` (`nama_divisi`, `tugas_koordinator`, `tugas_anggota`, `urutan`, `is_active`)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `tugas_koordinator` = VALUES(`tugas_koordinator`),
                `tugas_anggota` = VALUES(`tugas_anggota`),
                `urutan` = VALUES(`urutan`),
                `is_active` = VALUES(`is_active`),
                `updated_at` = NOW()
        ", [$namaDivisi, $tugasKoor, $tugasAnggota, $urutan, $isActive]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteDivisiTemplate(int $id): bool
    {
        self::init();
        if ($id <= 0) {
            return false;
        }
        self::db()->query("DELETE FROM `panitia_divisi_template` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * Resolusi uraian tugas otomatis dari Template Divisi apabila uraian_tugas kosong
     */
    public static function resolveTugasFromTemplate(?string $seksi, string $jabatan, string $peranDivisi = ''): ?string
    {
        $divName = trim((string)$seksi);
        if ($divName === '') {
            return null;
        }
        $tpl = self::db()->find("SELECT * FROM `panitia_divisi_template` WHERE LOWER(TRIM(nama_divisi)) = LOWER(TRIM(?)) LIMIT 1", [$divName]);
        if (!$tpl) {
            return null;
        }
        $pLow = strtolower(trim($peranDivisi !== '' ? $peranDivisi : $jabatan));
        $isKoor = str_contains($pLow, 'koordinator') || str_contains($pLow, 'ketua') || str_contains($pLow, 'penanggung');
        return $isKoor
            ? (trim((string)($tpl['tugas_koordinator'] ?? '')) ?: null)
            : (trim((string)($tpl['tugas_anggota'] ?? '')) ?: null);
    }

    /**
     * Kelompokkan daftar anggota panitia berdasarkan (Divisi + Jabatan + Tugas)
     * agar tampilan Tabel (NO | NAMA | TUGAS) dan Cetak SK rapi ketika 1 jabatan diisi > 1 pegawai!
     */
    public static function groupAnggotaForTable(array $anggotaList): array
    {
        $groups = [];
        foreach ($anggotaList as $ag) {
            $seksi   = trim((string)($ag['seksi'] ?? ''));
            $jabatan = trim((string)($ag['jabatan_panitia'] ?? 'Anggota')) ?: 'Anggota';
            $peran   = trim((string)($ag['peran_divisi'] ?? ''));
            $tugas   = trim((string)($ag['uraian_tugas'] ?? ''));
            if ($tugas === '' && $seksi !== '') {
                $tugas = (string)(self::resolveTugasFromTemplate($seksi, $jabatan, $peran) ?? '');
            }
            $gKey = strtolower($seksi) . '||' . strtolower($jabatan) . '||' . md5($tugas);
            if (!isset($groups[$gKey])) {
                $groups[$gKey] = [
                    'seksi'           => $seksi,
                    'jabatan_panitia' => $jabatan,
                    'peran_divisi'    => $peran,
                    'uraian_tugas'    => $tugas,
                    'urutan'          => (int)($ag['urutan'] ?? 10),
                    'members'         => [],
                    'total_insentif'  => 0.0,
                ];
            }
            $g = trim((string)($ag['gelar'] ?? ''));
            $ag['nama_tampil'] = trim((string)$ag['nama_pegawai'] . ($g !== '' && stripos((string)$ag['nama_pegawai'], $g) === false ? ', ' . $g : ''));
            $groups[$gKey]['members'][] = $ag;
            if ((int)($ag['is_active'] ?? 1) === 1) {
                $effIns = array_key_exists('insentif_efektif', $ag) ? (float)$ag['insentif_efektif'] : (float)($ag['insentif'] ?? 0);
                $groups[$gKey]['total_insentif'] += $effIns;
                $groups[$gKey]['total_insentif_dasar'] = ($groups[$gKey]['total_insentif_dasar'] ?? 0.0) + (float)($ag['insentif'] ?? 0);
            }
        }
        return array_values($groups);
    }

    /**
     * Tambah / Edit Anggota Panitia (mendukung pilih LEBIH DARI 1 PEGAWAI sekaligus dalam 1 jabatan!)
     * beserta Divisi, Peran (Koordinator/Anggota), Uraian Tugas (auto dari template), dan Nominal Insentif.
     */
    public static function saveAnggota(array $data): int
    {
        self::init();
        $id          = (int)($data['id'] ?? 0);
        $panitiaId   = (int)($data['panitia_id'] ?? 0);
        $jabatan     = trim((string)($data['jabatan_panitia'] ?? 'Anggota')) ?: 'Anggota';
        $seksi       = trim((string)($data['seksi'] ?? '')) ?: null;
        $peranDivisi = trim((string)($data['peran_divisi'] ?? ''));
        if ($peranDivisi === '') {
            $jLow = strtolower($jabatan);
            $peranDivisi = (str_contains($jLow, 'koordinator') || str_contains($jLow, 'ketua')) ? 'koordinator' : 'anggota';
        }
        $uraianTugas = trim((string)($data['uraian_tugas'] ?? '')) ?: self::resolveTugasFromTemplate($seksi, $jabatan, $peranDivisi);
        $insentif    = self::parseNominal($data['insentif'] ?? 0);
        $urutan      = max(1, (int)($data['urutan'] ?? 10));
        $isActive    = isset($data['is_active']) ? ((int)$data['is_active'] === 1 ? 1 : 0) : 1;
        $catatan     = trim((string)($data['catatan'] ?? '')) ?: null;

        if ($panitiaId <= 0) {
            throw new InvalidArgumentException('Kepanitiaan tidak valid.');
        }

        // Kumpulkan daftar pegawai_id (dukung multi-select pegawai_ids[] maupun single pegawai_id)
        $pegawaiIds = [];
        if (!empty($data['pegawai_ids']) && is_array($data['pegawai_ids'])) {
            foreach ($data['pegawai_ids'] as $rawPid) {
                $v = (int)$rawPid;
                if ($v > 0) $pegawaiIds[] = $v;
            }
        }
        if (empty($pegawaiIds) && !empty($data['pegawai_id'])) {
            $v = (int)$data['pegawai_id'];
            if ($v > 0) $pegawaiIds[] = $v;
        }
        $pegawaiIds = array_values(array_unique($pegawaiIds));

        if (empty($pegawaiIds)) {
            throw new InvalidArgumentException('Minimal 1 Pegawai wajib dipilih dari daftar pegawai.');
        }

        if ($id > 0) {
            $firstPid = $pegawaiIds[0];
            self::db()->query("
                UPDATE `panitia_anggota`
                SET `pegawai_id` = ?, `jabatan_panitia` = ?, `seksi` = ?, `peran_divisi` = ?, `uraian_tugas` = ?,
                    `insentif` = ?, `urutan` = ?, `is_active` = ?, `catatan` = ?, `updated_at` = NOW()
                WHERE `id` = ? AND `panitia_id` = ?
            ", [$firstPid, $jabatan, $seksi, $peranDivisi, $uraianTugas, $insentif, $urutan, $isActive, $catatan, $id, $panitiaId]);

            // Jika saat edit user juga menambahkan pegawai tambahan untuk jabatan yang sama
            if (count($pegawaiIds) > 1) {
                for ($k = 1; $k < count($pegawaiIds); $k++) {
                    self::db()->query("
                        INSERT INTO `panitia_anggota` (
                            `panitia_id`, `pegawai_id`, `jabatan_panitia`, `seksi`, `peran_divisi`, `uraian_tugas`, `insentif`, `urutan`, `is_active`, `catatan`
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            `peran_divisi` = VALUES(`peran_divisi`),
                            `uraian_tugas` = VALUES(`uraian_tugas`),
                            `insentif` = VALUES(`insentif`),
                            `urutan` = VALUES(`urutan`),
                            `is_active` = VALUES(`is_active`),
                            `catatan` = VALUES(`catatan`),
                            `updated_at` = NOW()
                    ", [$panitiaId, $pegawaiIds[$k], $jabatan, $seksi, $peranDivisi, $uraianTugas, $insentif, $urutan, $isActive, $catatan]);
                }
            }
            self::syncPanitiaToKarir($panitiaId);
            return count($pegawaiIds);
        }

        $savedCount = 0;
        foreach ($pegawaiIds as $pid) {
            self::db()->query("
                INSERT INTO `panitia_anggota` (
                    `panitia_id`, `pegawai_id`, `jabatan_panitia`, `seksi`, `peran_divisi`, `uraian_tugas`, `insentif`, `urutan`, `is_active`, `catatan`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `peran_divisi` = VALUES(`peran_divisi`),
                    `uraian_tugas` = VALUES(`uraian_tugas`),
                    `insentif` = VALUES(`insentif`),
                    `urutan` = VALUES(`urutan`),
                    `is_active` = VALUES(`is_active`),
                    `catatan` = VALUES(`catatan`),
                    `updated_at` = NOW()
            ", [$panitiaId, $pid, $jabatan, $seksi, $peranDivisi, $uraianTugas, $insentif, $urutan, $isActive, $catatan]);
            $savedCount++;
        }
        self::syncPanitiaToKarir($panitiaId);
        return $savedCount;
    }

    public static function deleteAnggota(int $id): bool
    {
        self::init();
        if ($id <= 0) {
            return false;
        }
        self::removeAnggotaFromKarir($id);
        self::db()->query("DELETE FROM `panitia_anggota` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * QUERY INTI SINKRONISASI PENGGAJIAN:
     * Mengambil seluruh Insentif Panitia yang AKTIF dan masa berlakunya (tanggal_mulai s.d. tanggal_selesai)
     * beririsan dengan periode penggajian ($startDate s.d. $endDate).
     * Otomatis berhenti tersinkron ketika tanggal_selesai panitia telah lewat atau status != 'aktif'.
     *
     * @return array<int, array<int, array<string, mixed>>> Map pegawai_id => list item insentif panitia
     */
    public static function getActiveInsentifMapForPeriod(string $startDate, string $endDate, ?array $pegawaiIds = null): array
    {
        self::init();
        $params = [$endDate, $startDate];
        $extraWhere = '';

        if ($pegawaiIds !== null) {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
            if (empty($cleanIds)) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($cleanIds), '?'));
            $extraWhere .= " AND pa.pegawai_id IN ({$ph})";
            $params = array_merge($params, $cleanIds);
        }

        // Jika dipanggil dari tampilan Kelola Panitia oleh user dengan pembatasan unit RBAC, filter sesuai unit RBAC
        if ($pegawaiIds === null) {
            $rbacScope = self::getUnitRbacScope();
            if ($rbacScope['restricted']) {
                $phU = implode(',', array_fill(0, count($rbacScope['units']), '?'));
                $extraWhere .= " AND LOWER(TRIM(pk.unit)) IN ({$phU})";
                foreach ($rbacScope['units'] as $au) {
                    $params[] = strtolower(trim($au));
                }
            }
        }

        try {
            $rows = self::db()->findAll("
                SELECT pa.id AS anggota_id,
                       pa.panitia_id,
                       pa.pegawai_id,
                       pa.jabatan_panitia,
                       pa.seksi,
                       pa.insentif,
                       pk.nama_panitia,
                       pk.nomor_sk,
                       pk.unit,
                       pk.tanggal_mulai,
                       pk.tanggal_selesai,
                       pk.min_kehadiran_persen,
                       p.nama AS nama_pegawai,
                       p.gelar,
                       p.niy
                FROM `panitia_anggota` pa
                INNER JOIN `panitia_kegiatan` pk ON pk.id = pa.panitia_id
                INNER JOIN `pegawai` p ON p.id = pa.pegawai_id AND p.is_active = 1
                WHERE pk.status = 'aktif'
                  AND pk.sync_penggajian = 1
                  AND pk.tanggal_mulai <= ?
                  AND pk.tanggal_selesai >= ?
                  AND pa.is_active = 1
                  AND pa.insentif > 0
                  {$extraWhere}
                ORDER BY pk.tanggal_mulai ASC, pa.urutan ASC, pa.id ASC
            ", $params);
        } catch (Throwable $e) {
            error_log('PanitiaModel getActiveInsentifMapForPeriod error: ' . $e->getMessage());
            return [];
        }

        $panIds = array_values(array_unique(array_map(static fn($r) => (int)$r['panitia_id'], $rows)));
        $attSummaries = !empty($panIds) ? self::getAttendanceSummariesForPanitias($panIds) : [];

        $map = [];
        foreach ($rows as $r) {
            $pid = (int)$r['pegawai_id'];
            $panId = (int)$r['panitia_id'];
            $g = trim((string)($r['gelar'] ?? ''));
            $r['nama_tampil'] = trim((string)$r['nama_pegawai'] . ($g !== '' && stripos((string)$r['nama_pegawai'], $g) === false ? ', ' . $g : ''));
            $baseIns = (float)$r['insentif'];
            $calc = self::calculateEffectiveInsentif($baseIns, $attSummaries[$panId] ?? null, $pid);
            $r['insentif_dasar']       = $baseIns;
            $r['insentif']             = $calc['insentif_efektif'];
            $r['hadir_count']          = $calc['hadir'];
            $r['izin_count']           = $calc['izin'];
            $r['sakit_count']          = $calc['sakit'];
            $r['alpa_count']           = $calc['alpa'];
            $r['total_sesi']           = $calc['total_sesi'];
            $r['persen_hadir']         = $calc['persen_hadir'];
            $r['min_kehadiran_persen'] = $calc['min_kehadiran_persen'];
            $r['memenuhi_absensi']     = $calc['memenuhi_absensi'];
            $r['insentif_persen']      = $calc['insentif_persen'];
            $map[$pid][] = $r;
        }
        return $map;
    }

    // =========================================================================
    // SINKRONISASI KEPANITIAAN -> RIWAYAT KARIR PEGAWAI (pegawai_karir)
    // =========================================================================

    /**
     * Sinkronkan semua data kepanitiaan yang ada ke tabel pegawai_karir (idempoten)
     */
    public static function syncAllPanitiaToKarir(): void
    {
        try {
            $pdo = self::db()->getConnection();
            if (!$pdo->query("SHOW TABLES LIKE 'pegawai_karir'")->fetchColumn()) {
                return;
            }
            $rows = self::db()->findAll("SELECT id FROM `panitia_kegiatan` ORDER BY id ASC");
            foreach ($rows as $r) {
                self::syncPanitiaToKarir((int)$r['id']);
            }
        } catch (Throwable $e) {
            error_log('PanitiaModel syncAllPanitiaToKarir error: ' . $e->getMessage());
        }
    }

    /**
     * Sinkronkan seluruh anggota dari satu kepanitiaan ke tabel pegawai_karir
     */
    public static function syncPanitiaToKarir(int $panitiaId): void
    {
        if ($panitiaId <= 0) {
            return;
        }
        try {
            $pdo = self::db()->getConnection();
            if (!$pdo->query("SHOW TABLES LIKE 'pegawai_karir'")->fetchColumn()) {
                return;
            }
            $cols = $pdo->query("SHOW COLUMNS FROM `pegawai_karir`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('panitia_anggota_id', $cols, true)) {
                $pdo->exec("ALTER TABLE `pegawai_karir` ADD COLUMN `panitia_anggota_id` INT(11) NULL DEFAULT NULL AFTER `penugasan_id`, ADD KEY `idx_pk_panitia_anggota` (`panitia_anggota_id`)");
            }

            $pan = self::db()->find("SELECT * FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$panitiaId]);
            if (!$pan) {
                return;
            }
            $anggotaRows = self::db()->findAll("SELECT * FROM `panitia_anggota` WHERE `panitia_id` = ?", [$panitiaId]);
            $today = date('Y-m-d');
            $namaPan = trim((string)($pan['nama_panitia'] ?? 'Kepanitiaan'));
            $unitPan = trim((string)($pan['unit'] ?? 'Yayasan')) ?: 'Yayasan';
            $noSk    = trim((string)($pan['nomor_sk'] ?? '')) ?: null;
            $tglSk   = !empty($pan['tanggal_sk']) ? $pan['tanggal_sk'] : null;
            $tmt     = !empty($pan['tanggal_mulai']) ? $pan['tanggal_mulai'] : $today;
            $tst     = !empty($pan['tanggal_selesai']) ? $pan['tanggal_selesai'] : null;
            $ttd     = trim((string)($pan['penandatangan_nama'] ?? '')) ?: null;

            foreach ($anggotaRows as $ag) {
                $agId   = (int)$ag['id'];
                $pegId  = (int)$ag['pegawai_id'];
                $jabPan = trim((string)($ag['jabatan_panitia'] ?? 'Anggota')) ?: 'Anggota';
                $seksi  = trim((string)($ag['seksi'] ?? ''));

                $jabLabel = $seksi !== ''
                    ? "{$jabPan} ({$seksi}) — {$namaPan}"
                    : "{$jabPan} — {$namaPan}";
                if (function_exists('mb_substr')) {
                    $jabLabel = mb_substr($jabLabel, 0, 190);
                } else {
                    $jabLabel = substr($jabLabel, 0, 190);
                }

                if ((int)($ag['is_active'] ?? 1) !== 1 || ($pan['status'] ?? '') === 'nonaktif') {
                    $karirStatus = 'Nonaktif';
                } elseif (($pan['status'] ?? '') === 'selesai' || ($tst !== null && $today > $tst)) {
                    $karirStatus = 'Selesai';
                } else {
                    $karirStatus = 'Aktif';
                }

                $ketParts = ["Otomatis dari Kelola Panitia: {$namaPan}"];
                if ($seksi !== '') {
                    $ketParts[] = "Divisi: {$seksi}";
                }
                $ketParts[] = "Jabatan: {$jabPan}";
                $keterangan = implode(' • ', $ketParts);

                $existing = self::db()->find("SELECT id FROM `pegawai_karir` WHERE `panitia_anggota_id` = ? LIMIT 1", [$agId]);
                $payload = [
                    'pegawai_id'         => $pegId,
                    'panitia_anggota_id' => $agId,
                    'tipe_karir'         => 'Kepanitiaan',
                    'unit_tugas'         => $unitPan,
                    'jabatan'            => $jabLabel,
                    'no_sk'              => $noSk,
                    'tanggal_sk'         => $tglSk,
                    'tmt_mulai'          => $tmt,
                    'tst_selesai'        => $tst,
                    'penandatangan_sk'   => $ttd,
                    'status'             => $karirStatus,
                    'keterangan'         => $keterangan,
                    'is_otomatis'        => 1,
                ];
                if ($existing) {
                    self::db()->update('pegawai_karir', $payload, 'id = ?', [(int)$existing['id']]);
                } else {
                    self::db()->insert('pegawai_karir', $payload);
                }
            }
        } catch (Throwable $e) {
            error_log('PanitiaModel syncPanitiaToKarir error: ' . $e->getMessage());
        }
    }

    public static function removeAnggotaFromKarir(int $anggotaId): void
    {
        if ($anggotaId <= 0) {
            return;
        }
        try {
            self::db()->query("DELETE FROM `pegawai_karir` WHERE `panitia_anggota_id` = ?", [$anggotaId]);
        } catch (Throwable $e) {}
    }

    public static function removePanitiaFromKarir(int $panitiaId): void
    {
        if ($panitiaId <= 0) {
            return;
        }
        try {
            self::db()->query("
                DELETE FROM `pegawai_karir`
                WHERE `panitia_anggota_id` IN (
                    SELECT id FROM `panitia_anggota` WHERE `panitia_id` = ?
                )
            ", [$panitiaId]);
        } catch (Throwable $e) {}
    }

    // =========================================================================
    // ABSENSI PANITIA & PERHITUNGAN INSENTIF BERBASIS KEHADIRAN
    // =========================================================================

    /**
     * Hitung insentif efektif seorang anggota panitia berdasarkan rekap kehadirannya.
     * - Jika belum ada sesi absensi (total_sesi = 0) -> 100% insentif penuh.
     * - Jika % kehadiran >= min_kehadiran_persen -> MEMENUHI SYARAT -> 100% insentif penuh!
     * - Jika % kehadiran < min_kehadiran_persen -> proporsional (% hadir x insentif dasar).
     */
    public static function calculateEffectiveInsentif(float $insentifDasar, ?array $attSummary, int $pegawaiId): array
    {
        $totalSesi = (int)($attSummary['total_sesi'] ?? 0);
        $minPersen = max(1, min(100, (int)($attSummary['min_kehadiran_persen'] ?? 80)));

        if ($totalSesi <= 0) {
            return [
                'total_sesi'           => 0,
                'hadir'                => 0,
                'izin'                 => 0,
                'sakit'                => 0,
                'alpa'                 => 0,
                'persen_hadir'         => 100.0,
                'min_kehadiran_persen' => $minPersen,
                'memenuhi_absensi'     => true,
                'insentif_persen'      => 100.0,
                'insentif_efektif'     => round($insentifDasar, 2),
            ];
        }

        $pStat = $attSummary['by_pegawai'][$pegawaiId] ?? ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        $hadir = (int)($pStat['hadir'] ?? 0);
        $izin  = (int)($pStat['izin'] ?? 0);
        $sakit = (int)($pStat['sakit'] ?? 0);
        $alpa  = (int)($pStat['alpa'] ?? 0);

        $persenHadir = round(($hadir / $totalSesi) * 100, 1);
        $memenuhi = ($persenHadir >= $minPersen);
        $insPersen = $memenuhi ? 100.0 : $persenHadir;
        $insEfektif = $memenuhi
            ? round($insentifDasar, 2)
            : round($insentifDasar * ($persenHadir / 100.0), 0);

        return [
            'total_sesi'           => $totalSesi,
            'hadir'                => $hadir,
            'izin'                 => $izin,
            'sakit'                => $sakit,
            'alpa'                 => $alpa,
            'persen_hadir'         => $persenHadir,
            'min_kehadiran_persen' => $minPersen,
            'memenuhi_absensi'     => $memenuhi,
            'insentif_persen'      => $insPersen,
            'insentif_efektif'     => max(0.0, $insEfektif),
        ];
    }

    /**
     * Ambil ringkasan absensi secara batch untuk banyak kepanitiaan sekaligus (tanpa N+1 query)
     */
    public static function getAttendanceSummariesForPanitias(array $panitiaIds): array
    {
        self::init();
        $ids = array_values(array_unique(array_filter(array_map('intval', $panitiaIds), static fn($v) => $v > 0)));
        if (empty($ids)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $out = [];

        $panRows = self::db()->findAll("SELECT id, min_kehadiran_persen FROM `panitia_kegiatan` WHERE `id` IN ({$ph})", $ids);
        foreach ($panRows as $pr) {
            $out[(int)$pr['id']] = [
                'total_sesi'           => 0,
                'min_kehadiran_persen' => max(1, min(100, (int)($pr['min_kehadiran_persen'] ?? 80))),
                'by_pegawai'           => [],
            ];
        }

        $sesiCounts = self::db()->findAll("
            SELECT panitia_id, COUNT(*) AS cnt
            FROM `panitia_absensi_sesi`
            WHERE `panitia_id` IN ({$ph})
            GROUP BY panitia_id
        ", $ids);
        foreach ($sesiCounts as $sc) {
            $pid = (int)$sc['panitia_id'];
            if (isset($out[$pid])) {
                $out[$pid]['total_sesi'] = (int)$sc['cnt'];
            }
        }

        $detRows = self::db()->findAll("
            SELECT d.panitia_id, d.pegawai_id,
                   SUM(CASE WHEN d.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
                   SUM(CASE WHEN d.status = 'Izin'  THEN 1 ELSE 0 END) AS izin,
                   SUM(CASE WHEN d.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
                   SUM(CASE WHEN d.status = 'Alpa'  THEN 1 ELSE 0 END) AS alpa
            FROM `panitia_absensi_detail` d
            INNER JOIN `panitia_absensi_sesi` s ON s.id = d.sesi_id
            WHERE d.panitia_id IN ({$ph})
            GROUP BY d.panitia_id, d.pegawai_id
        ", $ids);
        foreach ($detRows as $dr) {
            $pId = (int)$dr['panitia_id'];
            $pegId = (int)$dr['pegawai_id'];
            if (isset($out[$pId])) {
                $out[$pId]['by_pegawai'][$pegId] = [
                    'hadir' => (int)$dr['hadir'],
                    'izin'  => (int)$dr['izin'],
                    'sakit' => (int)$dr['sakit'],
                    'alpa'  => (int)$dr['alpa'],
                ];
            }
        }
        return $out;
    }

    public static function getAttendanceSummaryByPanitia(int $panitiaId, ?int $minKehadiranOverride = null): array
    {
        $batch = self::getAttendanceSummariesForPanitias([$panitiaId]);
        $res = $batch[$panitiaId] ?? [
            'total_sesi'           => 0,
            'min_kehadiran_persen' => $minKehadiranOverride ?? 80,
            'by_pegawai'           => [],
        ];
        if ($minKehadiranOverride !== null) {
            $res['min_kehadiran_persen'] = max(1, min(100, $minKehadiranOverride));
        }
        return $res;
    }

    public static function getAbsensiSesiList(int $panitiaId): array
    {
        self::init();
        if ($panitiaId <= 0) {
            return [];
        }
        return self::db()->findAll("
            SELECT s.*,
                   COALESCE(d.hadir_cnt, 0) AS hadir_cnt,
                   COALESCE(d.izin_cnt, 0) AS izin_cnt,
                   COALESCE(d.sakit_cnt, 0) AS sakit_cnt,
                   COALESCE(d.alpa_cnt, 0) AS alpa_cnt,
                   COALESCE(d.tercatat_cnt, 0) AS tercatat_cnt
            FROM `panitia_absensi_sesi` s
            LEFT JOIN (
                SELECT sesi_id,
                       COUNT(*) AS tercatat_cnt,
                       SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS hadir_cnt,
                       SUM(CASE WHEN status = 'Izin'  THEN 1 ELSE 0 END) AS izin_cnt,
                       SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS sakit_cnt,
                       SUM(CASE WHEN status = 'Alpa'  THEN 1 ELSE 0 END) AS alpa_cnt
                FROM `panitia_absensi_detail`
                GROUP BY sesi_id
            ) d ON d.sesi_id = s.id
            WHERE s.panitia_id = ?
            ORDER BY s.tanggal DESC, s.id DESC
        ", [$panitiaId]);
    }

    public static function getAbsensiSesiById(int $sesiId): ?array
    {
        self::init();
        if ($sesiId <= 0) {
            return null;
        }
        return self::db()->find("SELECT * FROM `panitia_absensi_sesi` WHERE `id` = ? LIMIT 1", [$sesiId]) ?: null;
    }

    public static function saveAbsensiSesi(array $data, ?int $userId = null): int
    {
        self::init();
        $id           = (int)($data['id'] ?? 0);
        $panitiaId    = (int)($data['panitia_id'] ?? 0);
        $namaSesi     = trim((string)($data['nama_sesi'] ?? ''));
        $tanggal      = trim((string)($data['tanggal'] ?? date('Y-m-d')));
        $waktuMulai   = trim((string)($data['waktu_mulai'] ?? '')) ?: null;
        $waktuSelesai = trim((string)($data['waktu_selesai'] ?? '')) ?: null;
        $lokasi       = trim((string)($data['lokasi'] ?? '')) ?: null;
        $keterangan   = trim((string)($data['keterangan'] ?? '')) ?: null;

        if ($panitiaId <= 0) {
            throw new InvalidArgumentException('Kepanitiaan tidak valid.');
        }
        if ($namaSesi === '') {
            throw new InvalidArgumentException('Nama sesi / agenda absensi panitia wajib diisi.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `panitia_absensi_sesi`
                SET `nama_sesi` = ?, `tanggal` = ?, `waktu_mulai` = ?, `waktu_selesai` = ?,
                    `lokasi` = ?, `keterangan` = ?, `updated_at` = NOW()
                WHERE `id` = ? AND `panitia_id` = ?
            ", [$namaSesi, $tanggal, $waktuMulai, $waktuSelesai, $lokasi, $keterangan, $id, $panitiaId]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `panitia_absensi_sesi` (
                `panitia_id`, `nama_sesi`, `tanggal`, `waktu_mulai`, `waktu_selesai`, `lokasi`, `keterangan`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [$panitiaId, $namaSesi, $tanggal, $waktuMulai, $waktuSelesai, $lokasi, $keterangan, $userId]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteAbsensiSesi(int $sesiId): bool
    {
        self::init();
        if ($sesiId <= 0) {
            return false;
        }
        self::db()->query("DELETE FROM `panitia_absensi_detail` WHERE `sesi_id` = ?", [$sesiId]);
        self::db()->query("DELETE FROM `panitia_absensi_sesi` WHERE `id` = ?", [$sesiId]);
        return true;
    }

    /**
     * Ambil map absensi anggota pada 1 sesi: pegawai_id => ['status' => ..., 'catatan' => ...]
     */
    public static function getAbsensiDetailMapForSesi(int $sesiId): array
    {
        self::init();
        if ($sesiId <= 0) {
            return [];
        }
        $rows = self::db()->findAll("SELECT pegawai_id, status, catatan FROM `panitia_absensi_detail` WHERE `sesi_id` = ?", [$sesiId]);
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['pegawai_id']] = [
                'status'  => (string)$r['status'],
                'catatan' => (string)($r['catatan'] ?? ''),
            ];
        }
        return $map;
    }

    /**
     * Simpan absensi seluruh anggota pada satu sesi sekaligus
     */
    public static function saveAbsensiDetailBulk(int $sesiId, int $panitiaId, array $statusMap, array $catatanMap = [], ?int $userId = null): int
    {
        self::init();
        if ($sesiId <= 0 || $panitiaId <= 0) {
            throw new InvalidArgumentException('Sesi absensi tidak valid.');
        }
        $allowed = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
        $saved = 0;
        foreach ($statusMap as $rawPegId => $rawStatus) {
            $pegId = (int)$rawPegId;
            if ($pegId <= 0) {
                continue;
            }
            $st = in_array((string)$rawStatus, $allowed, true) ? (string)$rawStatus : 'Alpa';
            $cat = trim((string)($catatanMap[$rawPegId] ?? ($catatanMap[$pegId] ?? ''))) ?: null;
            self::db()->query("
                INSERT INTO `panitia_absensi_detail` (`sesi_id`, `panitia_id`, `pegawai_id`, `status`, `catatan`, `updated_by`)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `status` = VALUES(`status`),
                    `catatan` = VALUES(`catatan`),
                    `updated_by` = VALUES(`updated_by`),
                    `updated_at` = NOW()
            ", [$sesiId, $panitiaId, $pegId, $st, $cat, $userId]);
            $saved++;
        }
        return $saved;
    }

    public static function updateMinKehadiranPersen(int $panitiaId, int $minPersen): bool
    {
        self::init();
        if ($panitiaId <= 0) {
            return false;
        }
        $val = max(1, min(100, $minPersen));
        self::db()->query("UPDATE `panitia_kegiatan` SET `min_kehadiran_persen` = ?, `updated_at` = NOW() WHERE `id` = ?", [$val, $panitiaId]);
        return true;
    }

    /**
     * Ringkasan statistik untuk Dashboard Kelola Panitia & Sidebar
     */
    public static function getDashboardStats(): array
    {
        self::init();
        $list = self::getPanitiaList([]);
        $today = date('Y-m-d');
        $totalPanitia = count($list);
        $aktifBerjalan = 0;
        $akanMulai = 0;
        $selesai = 0;
        $totalAnggotaAktif = 0;
        $totalInsentifAktif = 0.0;
        $runningList = [];

        foreach ($list as $p) {
            if ($p['eff_code'] === 'aktif_berjalan') {
                $aktifBerjalan++;
                $totalAnggotaAktif += (int)$p['total_anggota'];
                if ((int)$p['sync_penggajian'] === 1) {
                    $totalInsentifAktif += (float)$p['total_insentif'];
                }
                $runningList[] = $p;
            } elseif ($p['eff_code'] === 'belum_mulai') {
                $akanMulai++;
            } else {
                $selesai++;
            }
        }

        // Ambil grup penggajian draft yang periode tanggalnya sedang aktif / terbaru
        $draftPayrollGroups = [];
        try {
            $draftPayrollGroups = self::db()->findAll("
                SELECT id, kode_grup, nama_grup, periode_awal, periode_akhir, unit_filter, status
                FROM `penggajian_grup`
                WHERE status = 'draft'
                ORDER BY periode_awal DESC, id DESC
                LIMIT 10
            ");
        } catch (Throwable $e) {}

        return [
            'today'                => $today,
            'total_panitia'        => $totalPanitia,
            'aktif_berjalan'       => $aktifBerjalan,
            'akan_mulai'           => $akanMulai,
            'selesai'              => $selesai,
            'total_anggota_aktif'  => $totalAnggotaAktif,
            'total_insentif_aktif' => $totalInsentifAktif,
            'running_list'         => $runningList,
            'draft_payroll_groups' => $draftPayrollGroups,
        ];
    }
}
