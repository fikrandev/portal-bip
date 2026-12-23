<?php
/**
 * IzinPegawaiModel - Model untuk Modul Kelola Izin Pegawai
 * Portal BIP
 *
 * Fitur:
 * 1. Dashboard Harian Pegawai Izin (Izin Tidak Masuk & Izin Keluar Kelas / Tidak Mengajar)
 * 2. Klasifikasi Pegawai berdasarkan SK Penugasan (`pegawai_penugasan`):
 *    - Jenis Pegawai SK: Guru (PAUD, SD, SMP, SMA, Yayasan) vs Support System / Staff
 *    - Unit/Jenjang SK & Nomor SK
 * 3. Hierarki Approval Berjenjang Custom (`izin_approval_hierarchy` & `izin_pengajuan_step`)
 * 4. Notifikasi real-time ke masing-masing Approver di tiap tahap (Web Topbar + Portal Mobile + Web Push)
 *    serta notifikasi hasil akhir ke pemohon via PusatNotifikasiModel
 */

class IzinPegawaiModel
{
    private static bool $initialized = false;

    public static function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Normalisasi nama unit / jenjang secara konsisten (PAUD, SD, SMP, SMA, Yayasan)
     */
    public static function normalizeUnit(?string $raw): string
    {
        $u = strtoupper(trim((string)$raw));
        if ($u === '') {
            return 'Yayasan';
        }
        $u = preg_replace('/\s+/', ' ', $u);
        if (in_array($u, ['PAUD', 'TK', 'KB', 'PAUD IT', 'TK IT', 'PAUD/TK', 'TK/PAUD', 'PAUD / TK'], true) || preg_match('/^(PAUD|TK|KB)\b/', $u)) {
            return 'PAUD';
        }
        if (preg_match('/^SD(?:\s*IT|IT)?\b/', $u)) {
            return 'SD';
        }
        if (preg_match('/^SMP(?:\s*IT|IT)?\b/', $u)) {
            return 'SMP';
        }
        if (preg_match('/^SMA(?:\s*IT|IT)?\b/', $u)) {
            return 'SMA';
        }
        if (str_contains($u, 'YAYASAN') || str_contains($u, 'UMUM')) {
            return 'Yayasan';
        }
        return trim((string)$raw);
    }

    /**
     * Inisialisasi skema tabel & migrasi idempoten
     */
    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $pdo = self::db()->getConnection();

        // 1. Pastikan tabel utama izin_guru tersedia dengan skema kompatibel Portal Mobile
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `izin_guru` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nomor_izin` VARCHAR(50) DEFAULT NULL,
                    `guru_id` INT(11) NOT NULL,
                    `jenis_izin` ENUM('tidak_masuk','keluar_mengajar') NOT NULL DEFAULT 'tidak_masuk',
                    `kategori` VARCHAR(60) NOT NULL DEFAULT 'Sakit',
                    `tanggal_mulai` DATE NOT NULL,
                    `tanggal_selesai` DATE NOT NULL,
                    `jam_keluar` TIME DEFAULT NULL,
                    `jam_kembali` TIME DEFAULT NULL,
                    `kelas_terdampak` VARCHAR(255) DEFAULT NULL,
                    `tugas_siswa` TEXT DEFAULT NULL,
                    `guru_pengganti` VARCHAR(100) DEFAULT NULL,
                    `alasan` TEXT NOT NULL,
                    `lampiran_dokumen` VARCHAR(255) DEFAULT NULL,
                    `status` ENUM('Menunggu Persetujuan','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu Persetujuan',
                    `catatan_pimpinan` TEXT DEFAULT NULL,
                    `disetujui_oleh` VARCHAR(150) DEFAULT NULL,
                    `disetujui_oleh_id` INT(11) DEFAULT NULL,
                    `disetujui_pada` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_izin_guru_id` (`guru_id`),
                    KEY `idx_izin_status` (`status`),
                    KEY `idx_izin_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
                    KEY `idx_izin_jenis` (`jenis_izin`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel create izin_guru error: ' . $e->getMessage());
        }

        // Tambah kolom baru pada izin_guru jika tabel versi lama sudah ada
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM `izin_guru`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('user_id', $cols, true)) {
                $pdo->exec("ALTER TABLE `izin_guru` ADD COLUMN `user_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `guru_id`, ADD INDEX `idx_izin_user_id` (`user_id`)");
            }
            if (!in_array('disetujui_oleh_id', $cols, true)) {
                $pdo->exec("ALTER TABLE `izin_guru` ADD COLUMN `disetujui_oleh_id` INT(11) NULL AFTER `disetujui_oleh`");
            }
            if (!in_array('disetujui_pada', $cols, true)) {
                $pdo->exec("ALTER TABLE `izin_guru` ADD COLUMN `disetujui_pada` DATETIME NULL AFTER `disetujui_oleh_id`");
            }
            if (!in_array('updated_at', $cols, true)) {
                $pdo->exec("ALTER TABLE `izin_guru` ADD COLUMN `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            }
        } catch (Throwable $e) {}

        // 2. Tabel Hierarki Approval Izin Pegawai (Custom Workflow per Unit SK, Jenis Pegawai SK & Jenis Izin)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `izin_approval_hierarchy` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `unit` VARCHAR(50) NOT NULL DEFAULT 'Semua' COMMENT 'PAUD, SD, SMP, SMA, Yayasan, Semua',
                `jenis_pegawai` VARCHAR(50) NOT NULL DEFAULT 'Semua' COMMENT 'Guru, Support System, Semua',
                `jenis_izin` VARCHAR(30) NOT NULL DEFAULT 'Semua' COMMENT 'Semua, tidak_masuk, keluar_mengajar',
                `step_order` INT(11) NOT NULL DEFAULT 1,
                `tipe_step` VARCHAR(30) NOT NULL DEFAULT 'Verifikasi',
                `step_nama` VARCHAR(140) NOT NULL,
                `approver_role` VARCHAR(120) DEFAULT NULL,
                `approver_jabatan_id` INT(11) DEFAULT NULL,
                `approver_pegawai_id` INT(11) DEFAULT NULL,
                `keterangan` TEXT DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_izh_scope` (`unit`, `jenis_pegawai`, `jenis_izin`, `step_order`),
                KEY `idx_izh_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 3. Tabel Tahapan Approval Riil Per Pengajuan Izin (Multi-Step Tracking)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `izin_pengajuan_step` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `izin_id` INT(11) NOT NULL,
                `step_order` INT(11) NOT NULL DEFAULT 1,
                `tipe_step` VARCHAR(30) NOT NULL DEFAULT 'Verifikasi',
                `step_nama` VARCHAR(140) NOT NULL,
                `approver_role` VARCHAR(120) DEFAULT NULL,
                `approver_jabatan_id` INT(11) DEFAULT NULL,
                `approver_pegawai_id` INT(11) DEFAULT NULL,
                `status` ENUM('Pending','Disetujui','Ditolak','Dilewati') NOT NULL DEFAULT 'Pending',
                `approved_by_id` INT(11) DEFAULT NULL,
                `approved_by_name` VARCHAR(150) DEFAULT NULL,
                `approved_at` DATETIME DEFAULT NULL,
                `catatan` TEXT DEFAULT NULL,
                `notified_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_izs_izin` (`izin_id`),
                KEY `idx_izs_status` (`status`, `step_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // 3b. Tabel Token Link Approval Langsung via WhatsApp (Per Tahap Hierarki & Per Approver)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `izin_approval_tokens` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `izin_id` INT(11) NOT NULL,
                `step_id` INT(11) DEFAULT NULL,
                `step_order` INT(11) NOT NULL DEFAULT 1,
                `approver_pegawai_id` INT(11) NOT NULL DEFAULT 0,
                `approver_nama` VARCHAR(150) DEFAULT NULL,
                `approver_jabatan` VARCHAR(150) DEFAULT NULL,
                `token` VARCHAR(64) NOT NULL,
                `used_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_iat_token` (`token`),
                UNIQUE KEY `uk_iat_izin_step_peg` (`izin_id`, `step_order`, `approver_pegawai_id`),
                KEY `idx_iat_izin` (`izin_id`, `step_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Pastikan kolom atasan_pegawai_id pada pegawai_penugasan tersedia untuk routing Atasan Langsung
        try {
            $colAtasan = $pdo->query("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'atasan_pegawai_id'")->fetch();
            if (!$colAtasan) {
                $pdo->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `atasan_pegawai_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `jabatan_id`, ADD INDEX `idx_penugasan_atasan` (`atasan_pegawai_id`)");
            }
        } catch (Throwable $e) {}

        self::seedDefaultHierarki();

        // Migrasi v1: ubah default tahap 1 Support System dari "Mengetahui" ke "Approval Atasan Langsung"
        if (!class_exists('SecurityHelper') || !SecurityHelper::hasSchemaStamp('izin_support_atasan_approve', 'v1')) {
            try {
                $pdo->exec("
                    UPDATE `izin_approval_hierarchy`
                    SET `tipe_step` = 'Approval',
                        `step_nama` = 'Approval Atasan Langsung',
                        `keterangan` = 'Persetujuan tahap 1 oleh Atasan Langsung (otomatis masuk notifikasi & menu Approve di Mobile GrowOne).',
                        `updated_at` = NOW()
                    WHERE `jenis_pegawai` = 'Support System'
                      AND `tipe_step` = 'Mengetahui'
                      AND `approver_role` = 'Atasan Langsung'
                      AND `step_nama` = 'Mengetahui Atasan Langsung'
                ");
                if (class_exists('SecurityHelper')) {
                    SecurityHelper::markSchemaStamp('izin_support_atasan_approve', 'v1');
                }
            } catch (Throwable $e) {
                error_log('IzinPegawaiModel migrate izin_support_atasan_approve error: ' . $e->getMessage());
            }
        }

        self::backfillUnsteppedIzin();
        self::ensureModuleAndPermissions();
    }

    /**
     * Perbarui nama modul menjadi "Kelola Izin Pegawai" dan pastikan permission lengkap
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        try {
            $pdo = self::db()->getConnection();
            $mod = self::db()->find("SELECT id, name FROM `modules` WHERE slug = 'kelola-izin-guru' LIMIT 1");
            if ($mod) {
                $moduleId = (int)$mod['id'];
                if (trim((string)$mod['name']) !== 'Kelola Izin Pegawai') {
                    self::db()->query("
                        UPDATE `modules`
                        SET `name` = 'Kelola Izin Pegawai',
                            `description` = 'Dashboard harian izin pegawai, manajemen izin tidak masuk & keluar kelas (Guru PAUD-SMA & Support System), serta approval berhierarki.',
                            `updated_at` = NOW()
                        WHERE `id` = ?
                    ", [$moduleId]);
                }
            } else {
                $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>';
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola Izin Pegawai', 'kelola-izin-guru', 'Dashboard harian izin pegawai, manajemen izin tidak masuk & keluar kelas (Guru PAUD-SMA & Support System), serta approval berhierarki.', 'Kepegawaian', ?, '#0284C7', '/kelola-izin-guru', 21, 1, NOW(), NOW())
                ", [$iconSvg]);
                $moduleId = (int)self::db()->lastInsertId();
            }

            $perms = [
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
            ];

            $permIds = [];
            foreach ($perms as [$slug, $name, $desc]) {
                $pRow = self::db()->find("SELECT id, module_id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if (!$pRow) {
                    self::db()->query("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`) VALUES (?, ?, ?, ?)", [$moduleId, $name, $slug, $desc]);
                    $pid = (int)self::db()->lastInsertId();
                } else {
                    $pid = (int)$pRow['id'];
                    if ((int)($pRow['module_id'] ?? 0) !== $moduleId) {
                        self::db()->query("UPDATE `permissions` SET `module_id` = ? WHERE `id` = ?", [$moduleId, $pid]);
                    }
                }
                $permIds[] = $pid;
                $link = self::db()->find("SELECT module_id FROM `module_permissions` WHERE module_id = ? AND permission_id = ? LIMIT 1", [$moduleId, $pid]);
                if (!$link) {
                    self::db()->query("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$moduleId, $pid]);
                }
            }

            // Pastikan role Admin/Super Admin memiliki seluruh permission izin_guru
            try {
                $adminRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('super_admin','super-admin','admin')")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($adminRoles as $rid) {
                    foreach ($permIds as $pid) {
                        $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)")->execute([(int)$rid, (int)$pid]);
                    }
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    /**
     * Seed template default hierarki approval (hanya sekali jika tabel masih kosong)
     */
    private static function seedDefaultHierarki(): void
    {
        $cnt = (int)(self::db()->find("SELECT COUNT(*) AS c FROM `izin_approval_hierarchy`")['c'] ?? 0);
        if ($cnt > 0) {
            return;
        }

        // Cari ID & nama master_jabatan yang cocok secara dinamis (jika ada di DB)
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
            // Alur Guru (Default: Guru -> Kepala Sekolah, dapat dikustomisasi)
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Guru',
                'jenis_izin' => 'Semua',
                'step_order' => 1,
                'tipe_step' => 'Approval',
                'step_nama' => 'Approval ' . $jabKepsek['nama'],
                'approver_role' => $jabKepsek['nama'],
                'approver_jabatan_id' => $jabKepsek['id'],
                'keterangan' => 'Persetujuan izin guru oleh Kepala Sekolah unit jenjang (PAUD/SD/SMP/SMA).'
            ],
            // Alur Support System / Staff (Default 3 Tahap: Approval Atasan Langsung -> Verifikasi HRD -> Approval Sekretaris Yayasan)
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Support System',
                'jenis_izin' => 'Semua',
                'step_order' => 1,
                'tipe_step' => 'Approval',
                'step_nama' => 'Approval Atasan Langsung',
                'approver_role' => 'Atasan Langsung',
                'approver_jabatan_id' => null,
                'keterangan' => 'Persetujuan tahap 1 oleh Atasan Langsung (otomatis masuk notifikasi & menu Approve di Mobile GrowOne).'
            ],
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Support System',
                'jenis_izin' => 'Semua',
                'step_order' => 2,
                'tipe_step' => 'Verifikasi',
                'step_nama' => 'Verifikasi ' . $jabHrd['nama'],
                'approver_role' => $jabHrd['nama'],
                'approver_jabatan_id' => $jabHrd['id'],
                'keterangan' => 'Verifikasi kelengkapan pengajuan izin pegawai Support System oleh HRD.'
            ],
            [
                'unit' => 'Semua',
                'jenis_pegawai' => 'Support System',
                'jenis_izin' => 'Semua',
                'step_order' => 3,
                'tipe_step' => 'Approval',
                'step_nama' => 'Approval ' . $jabSekretaris['nama'],
                'approver_role' => $jabSekretaris['nama'],
                'approver_jabatan_id' => $jabSekretaris['id'],
                'keterangan' => 'Persetujuan akhir izin Support System / Staff dan sinkronisasi rekap presensi.'
            ],
        ];

        foreach ($defaults as $d) {
            self::db()->query("
                INSERT INTO `izin_approval_hierarchy`
                (`unit`, `jenis_pegawai`, `jenis_izin`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `keterangan`, `is_active`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ", [
                $d['unit'],
                $d['jenis_pegawai'],
                $d['jenis_izin'],
                $d['step_order'],
                $d['tipe_step'],
                $d['step_nama'],
                $d['approver_role'],
                $d['approver_jabatan_id'],
                $d['keterangan']
            ]);
        }
    }

    /**
     * Backfill pengajuan izin lama yang belum memiliki baris tahapan di izin_pengajuan_step
     */
    private static function backfillUnsteppedIzin(): void
    {
        try {
            $unstepped = self::db()->findAll("
                SELECT ig.id, ig.guru_id, ig.jenis_izin, ig.status, ig.disetujui_oleh, ig.disetujui_oleh_id, ig.disetujui_pada, ig.catatan_pimpinan
                FROM `izin_guru` ig
                LEFT JOIN `izin_pengajuan_step` s ON s.izin_id = ig.id
                WHERE s.id IS NULL
            ");
            foreach ($unstepped as $un) {
                self::generateIzinSteps(
                    (int)$un['id'],
                    (int)$un['guru_id'],
                    (string)($un['jenis_izin'] ?? 'tidak_masuk'),
                    (string)($un['status'] ?? 'Menunggu Persetujuan'),
                    $un,
                    false
                );
            }
        } catch (Throwable $e) {}
    }

    /**
     * Resolve profil SK penugasan pegawai (Unit/Jenjang SK PAUD..SMA/Yayasan, Jenis Pegawai Guru vs Support System, Jabatan SK, No SK)
     */
    public static function resolvePegawaiSkInfo(int $pegawaiId): array
    {
        $peg = self::db()->find("
            SELECT p.id, p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan, p.jenis_pegawai, p.email, p.no_wa, p.foto
            FROM `pegawai` p
            WHERE p.id = ? LIMIT 1
        ", [$pegawaiId]);

        $assign = null;
        try {
            $assign = self::db()->find("
                SELECT pp.id AS penugasan_id, pp.no_sk, pp.status AS sk_status, pp.jabatan_id, pp.unit_tugas_id,
                       pp.atasan_pegawai_id,
                       mj.nama AS sk_jabatan, mj.kategori AS sk_kategori,
                       mu.nama AS sk_unit,
                       atasan.nama AS atasan_nama, atasan.gelar AS atasan_gelar
                FROM `pegawai_penugasan` pp
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `pegawai` atasan ON atasan.id = pp.atasan_pegawai_id
                WHERE pp.pegawai_id = ? AND pp.status = 'Aktif'
                ORDER BY pp.id DESC LIMIT 1
            ", [$pegawaiId]);
            if (!$assign) {
                $assign = self::db()->find("
                    SELECT pp.id AS penugasan_id, pp.no_sk, pp.status AS sk_status, pp.jabatan_id, pp.unit_tugas_id,
                           pp.atasan_pegawai_id,
                           mj.nama AS sk_jabatan, mj.kategori AS sk_kategori,
                           mu.nama AS sk_unit,
                           atasan.nama AS atasan_nama, atasan.gelar AS atasan_gelar
                    FROM `pegawai_penugasan` pp
                    LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                    LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                    LEFT JOIN `pegawai` atasan ON atasan.id = pp.atasan_pegawai_id
                    WHERE pp.pegawai_id = ?
                    ORDER BY pp.id DESC LIMIT 1
                ", [$pegawaiId]);
            }
        } catch (Throwable $e) {
            try {
                $assign = self::db()->find("
                    SELECT pp.id AS penugasan_id, pp.no_sk, pp.status AS sk_status, pp.jabatan_id, pp.unit_tugas_id,
                           mj.nama AS sk_jabatan, mj.kategori AS sk_kategori,
                           mu.nama AS sk_unit
                    FROM `pegawai_penugasan` pp
                    LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                    LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                    WHERE pp.pegawai_id = ?
                    ORDER BY (pp.status = 'Aktif') DESC, pp.id DESC LIMIT 1
                ", [$pegawaiId]);
            } catch (Throwable $e2) {}
        }

        $rawUnit = trim((string)($assign['sk_unit'] ?? '')) !== ''
            ? trim((string)$assign['sk_unit'])
            : trim((string)($peg['unit_tugas'] ?? 'Yayasan'));
        $unitNorm = self::normalizeUnit($rawUnit);

        $skKat = strtolower(trim((string)($assign['sk_kategori'] ?? '')));
        $rawJp = strtolower(trim((string)($peg['jenis_pegawai'] ?? '')));
        $rawJab = trim((string)($assign['sk_jabatan'] ?? '')) !== ''
            ? trim((string)$assign['sk_jabatan'])
            : trim((string)($peg['jabatan'] ?? ''));

        if ($skKat === 'support_system') {
            $jenisPegawai = 'Support System';
        } elseif ($skKat === 'guru') {
            $jenisPegawai = 'Guru';
        } elseif (str_contains($rawJp, 'support') || str_contains($rawJp, 'staff') || str_contains($rawJp, 'staf')) {
            $jenisPegawai = 'Support System';
        } elseif ($rawJp === 'guru' || stripos($rawJab, 'guru') !== false || stripos($rawJab, 'wali kelas') !== false || stripos($rawJab, 'kepala sekolah') !== false) {
            $jenisPegawai = 'Guru';
        } else {
            $jenisPegawai = 'Support System';
        }

        $unitLabel = ($jenisPegawai === 'Guru' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true))
            ? ('Guru ' . $unitNorm)
            : ($jenisPegawai === 'Support System' ? ('Support System (' . $unitNorm . ')') : ($jenisPegawai . ' (' . $unitNorm . ')'));

        $atasanId = !empty($assign['atasan_pegawai_id']) ? (int)$assign['atasan_pegawai_id'] : null;
        if ($atasanId !== null && ($atasanId <= 0 || $atasanId === $pegawaiId)) {
            $atasanId = null;
        }
        $atasanNama = '';
        if ($atasanId !== null && !empty($assign['atasan_nama'])) {
            $atasanNama = trim((string)$assign['atasan_nama'] . (!empty($assign['atasan_gelar']) ? ', ' . trim((string)$assign['atasan_gelar']) : ''));
        }

        return [
            'pegawai_id'        => $pegawaiId,
            'nama'              => $peg['nama'] ?? 'Pegawai',
            'gelar'             => $peg['gelar'] ?? '',
            'niy'               => $peg['niy'] ?? '',
            'email'             => $peg['email'] ?? '',
            'no_wa'             => $peg['no_wa'] ?? '',
            'foto'              => $peg['foto'] ?? '',
            'unit_raw'          => $rawUnit ?: 'Yayasan',
            'unit_sk'           => $unitNorm,
            'jenis_pegawai'     => $jenisPegawai, // 'Guru' | 'Support System'
            'jabatan_sk'        => $rawJab ?: $jenisPegawai,
            'jabatan_id'        => !empty($assign['jabatan_id']) ? (int)$assign['jabatan_id'] : null,
            'atasan_pegawai_id' => $atasanId,
            'atasan_nama'       => $atasanNama,
            'no_sk'             => trim((string)($assign['no_sk'] ?? '')),
            'has_sk'            => !empty($assign['penugasan_id']),
            'label_sk'          => $unitLabel,
        ];
    }

    /**
     * Cek apakah label approver_role merupakan preset dinamis "Atasan Langsung"
     */
    public static function isAtasanLangsungRole(?string $role): bool
    {
        return stripos(trim((string)$role), 'Atasan Langsung') !== false;
    }

    /**
     * Ambil daftar pilihan unit / jenjang dari master_unit_tugas + default PAUD..SMA + Yayasan
     */
    public static function getAvailableUnits(): array
    {
        $units = ['PAUD', 'SD', 'SMP', 'SMA', 'Yayasan'];
        try {
            $rows = self::db()->findAll("SELECT nama FROM `master_unit_tugas` ORDER BY id ASC");
            foreach ($rows as $r) {
                $n = self::normalizeUnit($r['nama'] ?? '');
                if ($n !== '' && !in_array($n, $units, true)) {
                    $units[] = $n;
                }
            }
        } catch (Throwable $e) {}
        return $units;
    }

    /**
     * Generate langkah-langkah approval (izin_pengajuan_step) sesuai SK Unit, Jenis Pegawai, & Jenis Izin
     */
    public static function generateIzinSteps(
        int $izinId,
        int $pegawaiId,
        string $jenisIzin = 'tidak_masuk',
        string $initialStatus = 'Menunggu Persetujuan',
        array $overrideInfo = [],
        bool $sendNotification = true
    ): array {
        self::init();

        $sk = self::resolvePegawaiSkInfo($pegawaiId);
        $unit = $sk['unit_sk'];
        $jenisPeg = $sk['jenis_pegawai'];
        $jIzin = in_array($jenisIzin, ['tidak_masuk', 'keluar_mengajar'], true) ? $jenisIzin : 'tidak_masuk';

        // Cari aturan hierarki paling spesifik
        $queries = [
            [$unit, $jenisPeg, $jIzin],
            [$unit, $jenisPeg, 'Semua'],
            [$unit, 'Semua', $jIzin],
            [$unit, 'Semua', 'Semua'],
            ['Semua', $jenisPeg, $jIzin],
            ['Semua', $jenisPeg, 'Semua'],
            ['Semua', 'Semua', $jIzin],
            ['Semua', 'Semua', 'Semua'],
        ];

        $steps = [];
        foreach ($queries as [$qUnit, $qJp, $qJi]) {
            $found = self::db()->findAll("
                SELECT * FROM `izin_approval_hierarchy`
                WHERE is_active = 1 AND unit = ? AND jenis_pegawai = ? AND jenis_izin = ?
                ORDER BY step_order ASC, id ASC
            ", [$qUnit, $qJp, $qJi]);
            if (!empty($found)) {
                $steps = $found;
                break;
            }
        }

        if (empty($steps)) {
            $steps = [
                [
                    'step_order' => 1,
                    'tipe_step' => 'Verifikasi',
                    'step_nama' => $jenisPeg === 'Guru' ? 'Verifikasi Kepala Sekolah Unit' : 'Verifikasi Kepala Divisi / Atasan',
                    'approver_role' => $jenisPeg === 'Guru' ? 'Kepala Sekolah' : 'Kepala Divisi',
                    'approver_jabatan_id' => null,
                    'approver_pegawai_id' => null,
                ],
                [
                    'step_order' => 2,
                    'tipe_step' => 'Approval',
                    'step_nama' => 'Approval HRD / Yayasan',
                    'approver_role' => 'HRD',
                    'approver_jabatan_id' => null,
                    'approver_pegawai_id' => null,
                ],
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

        $createdSteps = [];
        $infoStepsToNotify = [];
        $firstActionableStep = null;
        $seenActionableYet = false;

        foreach ($steps as $idx => $st) {
            $order = $idx + 1;
            $tipeStep = !empty($st['tipe_step']) ? trim((string)$st['tipe_step']) : (($order === $totalSteps) ? 'Approval' : 'Verifikasi');
            $isInfoStep = ($tipeStep === 'Mengetahui');
            $missingAtasanForInfo = false;

            $nama = $st['step_nama'];
            $role = $st['approver_role'] ?? null;
            $appJabId = !empty($st['approver_jabatan_id']) ? (int)$st['approver_jabatan_id'] : null;
            $appPegId = !empty($st['approver_pegawai_id']) ? (int)$st['approver_pegawai_id'] : null;

            // Resolusi otomatis "Atasan Langsung" dari SK Penugasan pegawai (pegawai_penugasan.atasan_pegawai_id)
            if ($appPegId === null && self::isAtasanLangsungRole($role)) {
                $skAtasanId = !empty($sk['atasan_pegawai_id']) ? (int)$sk['atasan_pegawai_id'] : 0;
                if ($skAtasanId > 0 && $skAtasanId !== $pegawaiId) {
                    $appPegId = $skAtasanId;
                    $appJabId = null;
                    $role = 'Atasan Langsung' . (!empty($sk['atasan_nama']) ? (' (' . $sk['atasan_nama'] . ')') : '');
                } elseif ($isInfoStep) {
                    $appPegId = null;
                    $appJabId = null;
                    $role = 'Atasan Langsung (Belum diatur di Penugasan)';
                    $missingAtasanForInfo = true;
                } else {
                    // Fallback aman agar alur tidak macet jika pegawai belum diset Atasan Langsung di SK
                    $appPegId = null;
                    $appJabId = null;
                    $role = ($jenisPeg === 'Guru') ? 'Kepala Sekolah' : 'HRD';
                }
            }

            $stepStatus = 'Pending';
            $approvedById = null;
            $approvedByName = null;
            $approvedAt = null;
            $catatan = null;

            if ($initialStatus === 'Disetujui') {
                $stepStatus = 'Disetujui';
                $approvedById = !empty($overrideInfo['disetujui_oleh_id']) ? (int)$overrideInfo['disetujui_oleh_id'] : null;
                $approvedByName = $overrideInfo['disetujui_oleh'] ?? 'Penyetuju';
                $approvedAt = $overrideInfo['disetujui_pada'] ?? date('Y-m-d H:i:s');
                $catatan = $overrideInfo['catatan_pimpinan'] ?? 'Disetujui';
            } elseif ($initialStatus === 'Ditolak' && ($idx === $totalSteps - 1 || $totalSteps === 1)) {
                $stepStatus = 'Ditolak';
                $approvedById = !empty($overrideInfo['disetujui_oleh_id']) ? (int)$overrideInfo['disetujui_oleh_id'] : null;
                $approvedByName = $overrideInfo['disetujui_oleh'] ?? 'Penyetuju';
                $approvedAt = $overrideInfo['disetujui_pada'] ?? date('Y-m-d H:i:s');
                $catatan = $overrideInfo['catatan_pimpinan'] ?? 'Ditolak';
            } elseif ($isInfoStep && !$seenActionableYet && $hasActionableStep) {
                // Tahap Mengetahui (For Info) di awal alur: otomatis kirim info tanpa memblokir tahap berikutnya
                if ($missingAtasanForInfo) {
                    $stepStatus = 'Dilewati';
                    $approvedByName = 'Sistem';
                    $approvedAt = date('Y-m-d H:i:s');
                    $catatan = 'Atasan langsung belum diatur pada Penugasan Pegawai.';
                } else {
                    $stepStatus = 'Disetujui';
                    $approvedByName = 'Info Terkirim' . (!empty($sk['atasan_nama']) && self::isAtasanLangsungRole($role) ? (' → ' . $sk['atasan_nama']) : '');
                    $approvedAt = date('Y-m-d H:i:s');
                    $catatan = 'Terkirim sebagai informasi (Mengetahui / For Info)';
                }
            }

            if (!$isInfoStep) {
                $seenActionableYet = true;
            }

            self::db()->query("
                INSERT INTO `izin_pengajuan_step`
                (`izin_id`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `approver_pegawai_id`, `status`, `approved_by_id`, `approved_by_name`, `approved_at`, `catatan`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [$izinId, $order, $tipeStep, $nama, $role, $appJabId, $appPegId, $stepStatus, $approvedById, $approvedByName, $approvedAt, $catatan]);

            $stepId = (int)self::db()->lastInsertId();
            $stepItem = [
                'id'                  => $stepId,
                'izin_id'             => $izinId,
                'step_order'          => $order,
                'tipe_step'           => $tipeStep,
                'step_nama'           => $nama,
                'approver_role'       => $role,
                'approver_jabatan_id' => $appJabId,
                'approver_pegawai_id' => $appPegId,
                'status'              => $stepStatus,
            ];
            $createdSteps[] = $stepItem;

            if ($isInfoStep && $stepStatus === 'Disetujui' && !$missingAtasanForInfo && $initialStatus === 'Menunggu Persetujuan') {
                $infoStepsToNotify[] = $stepItem;
            } elseif ($firstActionableStep === null && $stepStatus === 'Pending') {
                $firstActionableStep = $stepItem;
            }
        }

        if ($sendNotification && $initialStatus === 'Menunggu Persetujuan') {
            foreach ($infoStepsToNotify as $infoStep) {
                self::notifyApproversForStep($izinId, $infoStep);
            }
            if ($firstActionableStep !== null) {
                self::notifyApproversForStep($izinId, $firstActionableStep);
            }
        }

        return $createdSteps;
    }

    /**
     * Hook dipanggil otomatis saat pegawai mengirim izin dari Portal Mobile (/mobile/izin)
     */
    public static function onMobileIzinSubmitted(int $izinId, int $pegawaiId, string $jenisIzin = 'tidak_masuk', ?int $submitterUserId = null): void
    {
        try {
            self::init();
            if ($submitterUserId !== null && $submitterUserId > 0) {
                try {
                    self::db()->query("UPDATE `izin_guru` SET `user_id` = ? WHERE `id` = ? AND (`user_id` IS NULL OR `user_id` = 0)", [$submitterUserId, $izinId]);
                } catch (Throwable $e) {}
            }
            $existing = self::db()->find("SELECT id FROM `izin_pengajuan_step` WHERE `izin_id` = ? LIMIT 1", [$izinId]);
            if (!$existing) {
                self::generateIzinSteps($izinId, $pegawaiId, $jenisIzin, 'Menunggu Persetujuan', [], true);
            }
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel onMobileIzinSubmitted error: ' . $e->getMessage());
        }
    }

    /**
     * Apakah jabatan/role merupakan approver tingkat unit (Kepala Sekolah / Waka / Koordinator Unit)?
     * Jabatan tingkat Yayasan/HRD/Direktur tidak dibatasi unit pemohon.
     */
    public static function isUnitScopedApproverRole(?string $roleName): bool
    {
        $r = strtolower(trim((string)$roleName));
        if ($r === '') {
            return false;
        }
        $yayasanKeywords = ['yayasan', 'hrd', 'sdm', 'kepegawaian', 'direktur', 'bendahara yayasan', 'ketua yayasan', 'sekretaris yayasan', 'manajer operasional', 'kepala divisi'];
        foreach ($yayasanKeywords as $yk) {
            if (str_contains($r, $yk)) {
                return false;
            }
        }
        $unitKeywords = ['kepala sekolah', 'kepsek', 'wakil kepala', 'waka', 'kepala unit', 'koordinator unit', 'admin unit', 'tata usaha'];
        foreach ($unitKeywords as $uk) {
            if (str_contains($r, $uk)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Cari daftar user_id dan pegawai_id yang berwenang menyetujui suatu step izin
     */
    public static function resolveTargetApproversForStep(array $step, string $applicantUnitSk): array
    {
        $userIds = [];
        $pegawaiIds = [];
        $matchedPegIds = [];

        $appPegId = !empty($step['approver_pegawai_id']) ? (int)$step['approver_pegawai_id'] : 0;
        $appJabId = !empty($step['approver_jabatan_id']) ? (int)$step['approver_jabatan_id'] : 0;
        $appRole  = trim((string)($step['approver_role'] ?? ''));

        // 1. Jika ditentukan Pegawai Spesifik
        if ($appPegId > 0) {
            $matchedPegIds[] = $appPegId;
        } else {
            // 2. Cari berdasarkan SK Penugasan (pegawai_penugasan -> master_jabatan + master_unit_tugas)
            $unitScoped = self::isUnitScopedApproverRole($appRole);

            if ($appJabId > 0) {
                try {
                    $rows = self::db()->findAll("
                        SELECT p.id AS pegawai_id,
                               COALESCE(NULLIF(TRIM(CONVERT(mu.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''), CONVERT(p.unit_tugas USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'Yayasan') AS unit_eff,
                               COALESCE(pg.is_active, 1) AS grup_aktif
                        FROM `pegawai_penugasan` pp
                        INNER JOIN `pegawai` p ON p.id = pp.pegawai_id AND p.is_active = 1
                        LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                        LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                        WHERE pp.status = 'Aktif' AND pp.jabatan_id = ?
                        ORDER BY COALESCE(pg.is_active, 1) DESC, pp.id DESC
                    ", [$appJabId]);
                    $activeOnly = array_values(array_filter($rows, static fn($x) => (int)($x['grup_aktif'] ?? 1) === 1));
                    $useRows = !empty($activeOnly) ? $activeOnly : $rows;
                    foreach ($useRows as $r) {
                        $uNorm = self::normalizeUnit($r['unit_eff'] ?? '');
                        if (!$unitScoped || $applicantUnitSk === '' || $applicantUnitSk === 'Yayasan' || strcasecmp($uNorm, $applicantUnitSk) === 0 || $uNorm === 'Yayasan') {
                            $matchedPegIds[] = (int)$r['pegawai_id'];
                        }
                    }
                } catch (Throwable $e) {}
            }

            // 3. Fallback pencocokan nama jabatan (master_jabatan / pegawai.jabatan) jika approver_jabatan_id kosong atau tidak menemukan hasil
            if (empty($matchedPegIds) && $appRole !== '') {
                try {
                    $likeRole = '%' . $appRole . '%';
                    $rows = self::db()->findAll("
                        SELECT DISTINCT p.id AS pegawai_id,
                               COALESCE(NULLIF(TRIM(CONVERT(mu.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci), ''), CONVERT(p.unit_tugas USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'Yayasan') AS unit_eff,
                               COALESCE(pg.is_active, 1) AS grup_aktif
                        FROM `pegawai` p
                        LEFT JOIN `pegawai_penugasan` pp ON pp.pegawai_id = p.id AND pp.status = 'Aktif'
                        LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                        LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                        LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                        WHERE p.is_active = 1
                          AND (
                              CONVERT(mj.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                              OR CONVERT(p.jabatan USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                          )
                        ORDER BY COALESCE(pg.is_active, 1) DESC, pp.id DESC
                    ", [$likeRole, $likeRole]);
                    $activeOnly = array_values(array_filter($rows, static fn($x) => (int)($x['grup_aktif'] ?? 1) === 1));
                    $useRows = !empty($activeOnly) ? $activeOnly : $rows;
                    foreach ($useRows as $r) {
                        $uNorm = self::normalizeUnit($r['unit_eff'] ?? '');
                        if (!$unitScoped || $applicantUnitSk === '' || $applicantUnitSk === 'Yayasan' || strcasecmp($uNorm, $applicantUnitSk) === 0 || $uNorm === 'Yayasan') {
                            $matchedPegIds[] = (int)$r['pegawai_id'];
                        }
                    }
                } catch (Throwable $e) {}
            }
        }

        $matchedPegIds = array_values(array_unique(array_filter($matchedPegIds, static fn($v) => $v > 0)));
        $hierarchyPegIds = $matchedPegIds;
        $pegawaiIds = $matchedPegIds;

        $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
        if (file_exists($notifModelPath)) {
            require_once $notifModelPath;
        }

        // Petakan pegawai_id -> users.id secara menyeluruh (pegawai_id, email, username/NIY, nama lengkap, no_wa)
        if (!empty($matchedPegIds) && class_exists('PusatNotifikasiModel')) {
            $resolvedFromPeg = PusatNotifikasiModel::resolveUserIdsForPegawaiIds($matchedPegIds);
            foreach ($resolvedFromPeg as $uid) {
                $userIds[] = (int)$uid;
            }
        }

        // 4. Untuk tahap persetujuan aktif (bukan sekadar Mengetahui) atau jika belum ada akun user yang cocok,
        // ikutkan juga Admin / Super Admin / pemegang izin `izin_guru.approve` sesuai unit agar selalu tersimpan di lonceng mereka
        $isInfoOnly = (($step['tipe_step'] ?? '') === 'Mengetahui');
        if (!$isInfoOnly || empty($userIds)) {
            try {
                $applicantUnitNorm = class_exists('PusatNotifikasiModel')
                    ? PusatNotifikasiModel::normalizeUnit($applicantUnitSk)
                    : strtoupper(trim($applicantUnitSk));

                $approverUsers = self::db()->findAll("
                    SELECT DISTINCT u.id, u.pegawai_id, u.allowed_jenjang,
                           r.slug AS role_slug, r.allowed_jenjang AS role_allowed_jenjang
                    FROM `users` u
                    INNER JOIN `user_roles` ur ON ur.user_id = u.id
                    INNER JOIN `roles` r ON r.id = ur.role_id
                    LEFT JOIN `role_permissions` rp ON rp.role_id = r.id
                    LEFT JOIN `permissions` perm ON perm.id = rp.permission_id
                    WHERE u.is_active = 1
                      AND (LOWER(r.slug) IN ('super_admin', 'super-admin', 'admin') OR perm.slug = 'izin_guru.approve')
                      AND (u.jenis_otorisasi IS NULL OR u.jenis_otorisasi <> 'personal')
                ");
                foreach ($approverUsers as $au) {
                    $rSlug = strtolower(trim((string)($au['role_slug'] ?? '')));
                    $isSuper = in_array($rSlug, ['super_admin', 'super-admin'], true);
                    if (!$isSuper && $applicantUnitNorm !== '' && $applicantUnitNorm !== 'YAYASAN') {
                        $allowed = trim((string)($au['allowed_jenjang'] ?? ''));
                        if ($allowed === '') {
                            $allowed = trim((string)($au['role_allowed_jenjang'] ?? ''));
                        }
                        if ($allowed !== '' && strtoupper($allowed) !== 'ALL' && class_exists('PusatNotifikasiModel')) {
                            $allowedUnits = PusatNotifikasiModel::parseUnitsList($allowed);
                            if (!empty($allowedUnits) && !in_array('ALL', $allowedUnits, true) && !in_array($applicantUnitNorm, $allowedUnits, true)) {
                                continue;
                            }
                        }
                    }
                    $userIds[] = (int)$au['id'];
                    if (!empty($au['pegawai_id'])) {
                        $pegawaiIds[] = (int)$au['pegawai_id'];
                    }
                }
            } catch (Throwable $e) {}
        }

        return [
            'user_ids'              => array_values(array_unique(array_filter($userIds, static fn($v) => $v > 0))),
            'pegawai_ids'           => array_values(array_unique(array_filter($pegawaiIds, static fn($v) => $v > 0))),
            'hierarchy_pegawai_ids' => $hierarchyPegIds,
        ];
    }

    /**
     * Bangun URL publik lengkap (untuk dikirim via WhatsApp / link langsung)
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
     * Buat / ambil token unik Link Approve Izin via WhatsApp untuk 1 tahap hierarki & 1 approver
     */
    public static function getOrCreateApprovalToken(
        int $izinId,
        array $step,
        int $approverPegawaiId,
        string $approverNama,
        string $approverJabatan = ''
    ): string {
        self::init();
        $stepOrder = max(1, (int)($step['step_order'] ?? 1));
        $stepId    = !empty($step['id']) ? (int)$step['id'] : null;

        $existing = self::db()->find(
            "SELECT token FROM `izin_approval_tokens` WHERE `izin_id` = ? AND `step_order` = ? AND `approver_pegawai_id` = ? LIMIT 1",
            [$izinId, $stepOrder, $approverPegawaiId]
        );
        if ($existing && !empty($existing['token'])) {
            return (string)$existing['token'];
        }

        $tok = bin2hex(random_bytes(16));
        try {
            self::db()->query("
                INSERT IGNORE INTO `izin_approval_tokens`
                (`izin_id`, `step_id`, `step_order`, `approver_pegawai_id`, `approver_nama`, `approver_jabatan`, `token`)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ", [$izinId, $stepId, $stepOrder, $approverPegawaiId, mb_substr($approverNama, 0, 145), mb_substr($approverJabatan, 0, 145), $tok]);
            $row = self::db()->find(
                "SELECT token FROM `izin_approval_tokens` WHERE `izin_id` = ? AND `step_order` = ? AND `approver_pegawai_id` = ? LIMIT 1",
                [$izinId, $stepOrder, $approverPegawaiId]
            );
            return (string)($row['token'] ?? $tok);
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel token create error: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Resolve token Link Approve Izin (/izin-approve/{token})
     */
    public static function resolveApprovalToken(string $token): ?array
    {
        self::init();
        $clean = trim($token);
        if ($clean === '' || !preg_match('/^[a-f0-9]{16,64}$/i', $clean)) {
            return null;
        }
        $tokRow = self::db()->find("SELECT * FROM `izin_approval_tokens` WHERE `token` = ? LIMIT 1", [$clean]);
        if (!$tokRow) {
            return null;
        }
        $izin = self::getIzinById((int)$tokRow['izin_id']);
        if (!$izin) {
            return null;
        }
        $targetStep = null;
        $activePendingStep = null;
        foreach (($izin['steps'] ?? []) as $st) {
            if ((int)$st['step_order'] === (int)$tokRow['step_order']) {
                $targetStep = $st;
            }
            if ($activePendingStep === null && ($st['status'] ?? '') === 'Pending') {
                $activePendingStep = $st;
            }
        }

        return [
            'token_row'           => $tokRow,
            'izin'                => $izin,
            'target_step'         => $targetStep,
            'active_pending_step' => $activePendingStep,
        ];
    }

    /**
     * Kirim notifikasi real-time (Inbox Web + Portal Mobile + Web Push) DAN WhatsApp + Link Approve Langsung
     * secara ketat sesuai Hierarki Approval Izin untuk tahap aktif.
     */
    public static function notifyApproversForStep(int $izinId, array $step, bool $includePortalNotif = true): array
    {
        $summary = ['wa_sent' => 0, 'wa_failed' => 0, 'wa_skipped' => 0, 'recipients' => []];
        try {
            $izin = self::getIzinById($izinId);
            if (!$izin) {
                return $summary;
            }

            $izinUnit = (string)($izin['unit_sk'] ?? 'Yayasan');
            $targets = self::resolveTargetApproversForStep($step, $izinUnit);

            $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (file_exists($notifModelPath)) {
                require_once $notifModelPath;
            }

            $jenisLabel = ($izin['jenis_izin'] === 'keluar_mengajar')
                ? 'Izin Keluar Kelas'
                : ('Izin Tidak Masuk (' . ($izin['kategori'] ?: 'Izin') . ')');

            $tglDisplay = self::formatTanggalDisplay($izin);
            $jamInfo = ($izin['jenis_izin'] === 'keluar_mengajar' && !empty($izin['jam_keluar']))
                ? (' • Pukul ' . substr((string)$izin['jam_keluar'], 0, 5) . (!empty($izin['jam_kembali']) ? ' - ' . substr((string)$izin['jam_kembali'], 0, 5) : ''))
                : '';

            $stepOrder = (int)($step['step_order'] ?? 1);
            $stepNama  = trim((string)($step['step_nama'] ?? ('Tahap ' . $stepOrder)));
            $stepRole  = trim((string)($step['approver_role'] ?? $stepNama));
            $isInfoOnly = (($step['tipe_step'] ?? '') === 'Mengetahui');
            $alasanSingkat = mb_strimwidth(trim((string)($izin['alasan'] ?? '')), 0, 150, '...');
            $nomorIzin = trim((string)($izin['nomor_izin'] ?? ('IZN-' . str_pad((string)$izinId, 4, '0', STR_PAD_LEFT))));

            $applicantUid = !empty($izin['user_id']) ? (int)$izin['user_id'] : 0;
            $applicantPid = (int)($izin['guru_id'] ?? 0);
            $targetUids = $targets['user_ids'];
            if ($applicantUid > 0 && count($targetUids) > 1) {
                $filtered = array_values(array_filter($targetUids, static fn($id) => (int)$id !== $applicantUid));
                if (!empty($filtered)) {
                    $targetUids = $filtered;
                }
            }

            $isSupportIzin = strcasecmp((string)($izin['jenis_pegawai'] ?? ''), 'Support System') === 0;
            $atasanPegId   = !empty($step['approver_pegawai_id'])
                ? (int)$step['approver_pegawai_id']
                : (!empty($izin['atasan_pegawai_id']) ? (int)$izin['atasan_pegawai_id'] : 0);
            $isAtasanStep  = self::isAtasanLangsungRole($stepRole)
                || ($atasanPegId > 0 && !empty($step['approver_pegawai_id']) && (int)$step['approver_pegawai_id'] === (int)($izin['atasan_pegawai_id'] ?? 0));
            $mobileApproveUrl = self::buildPublicUrl('/mobile/approve-izin?highlight=' . $izinId);

            if ($includePortalNotif && class_exists('PusatNotifikasiModel')) {
                if ($isSupportIzin && $isAtasanStep && $atasanPegId > 0) {
                    // 1. Notifikasi langsung ke Mobile GrowOne Atasan Langsung
                    $atasanUids = PusatNotifikasiModel::resolveUserIdsForPegawaiIds([$atasanPegId]);
                    if ($applicantUid > 0 && count($atasanUids) > 1) {
                        $filteredAtasan = array_values(array_filter($atasanUids, static fn($id) => (int)$id !== $applicantUid));
                        if (!empty($filteredAtasan)) {
                            $atasanUids = $filteredAtasan;
                        }
                    }
                    if (!empty($atasanUids) || $atasanPegId !== $applicantPid) {
                        PusatNotifikasiModel::sendPersonalNotification(
                            $atasanUids,
                            [$atasanPegId],
                            [
                                'judul'           => $isInfoOnly
                                    ? "ℹ️ Info Izin Bawahan: {$izin['nama_pegawai']}"
                                    : "📋 Approve Izin Bawahan: {$izin['nama_pegawai']}",
                                'pesan'           => "{$izin['nama_pegawai']} ({$izin['jabatan_sk']} • {$izin['unit_sk']}) mengajukan {$jenisLabel} pada {$tglDisplay}{$jamInfo}. Alasan: {$alasanSingkat}. "
                                    . ($isInfoOnly ? 'Info untuk diketahui di GrowOne.' : 'Tap untuk langsung Setujui / Tolak di Mobile GrowOne.'),
                                'link_url'        => '/mobile/approve-izin?highlight=' . $izinId,
                                'link_label'      => $isInfoOnly ? 'Lihat di GrowOne' : 'Approve di GrowOne',
                                'prioritas'       => $isInfoOnly ? 'info' : 'warning',
                                'target_platform' => 'both',
                                'topic'           => 'izin_support_atasan_mobile',
                                'unit'            => $izinUnit,
                                'notify_admins'   => false,
                                'created_by'      => class_exists('Auth') ? Auth::id() : null,
                                'created_by_name' => $izin['nama_pegawai'] ?? 'Sistem Izin Pegawai',
                            ]
                        );
                    }

                    // 2. Notifikasi lonceng Web untuk Admin (kecuali Atasan Langsung agar tidak dobel)
                    $adminTargets = PusatNotifikasiModel::getAdminUserIdsForUnit($izinUnit, ['izin_guru.approve']);
                    $adminUids = array_values(array_filter(
                        array_map('intval', $adminTargets['user_ids'] ?? []),
                        static fn($id) => $id > 0 && !in_array($id, $atasanUids, true) && $id !== $applicantUid
                    ));
                    if (!empty($adminUids)) {
                        PusatNotifikasiModel::sendPersonalNotification(
                            $adminUids,
                            [],
                            [
                                'judul'           => $isInfoOnly
                                    ? "Info Pengajuan Izin (Mengetahui): {$izin['nama_pegawai']}"
                                    : "📋 Pengajuan Izin Baru (Tahap {$stepOrder}): {$izin['nama_pegawai']}",
                                'pesan'           => $isInfoOnly
                                    ? "{$izin['nama_pegawai']} ({$izin['label_sk']}) mengajukan {$jenisLabel} pada {$tglDisplay}{$jamInfo}. Alasan: {$alasanSingkat}. Notifikasi ini hanya untuk diketahui (For Info) oleh Atasan Langsung."
                                    : "{$izin['nama_pegawai']} ({$izin['label_sk']}) mengajukan {$jenisLabel} pada {$tglDisplay}{$jamInfo}. Alasan: {$alasanSingkat}. Menunggu: {$stepNama}.",
                                'link_url'        => ($isInfoOnly ? '/kelola-izin-guru?tab=pengajuan&highlight=' : '/kelola-izin-guru?tab=approve&highlight=') . $izinId,
                                'link_label'      => $isInfoOnly ? 'Lihat Detail Izin' : 'Proses Approval Izin',
                                'prioritas'       => $isInfoOnly ? 'info' : 'warning',
                                'target_platform' => 'web',
                                'topic'           => $isInfoOnly ? 'izin_pegawai_info' : 'izin_pegawai_approval',
                                'unit'            => $izinUnit,
                                'notify_admins'   => false,
                                'created_by'      => class_exists('Auth') ? Auth::id() : null,
                                'created_by_name' => $izin['nama_pegawai'] ?? 'Sistem Izin Pegawai',
                            ]
                        );
                    }
                } else {
                    PusatNotifikasiModel::sendPersonalNotification(
                        $targetUids,
                        $targets['pegawai_ids'],
                        [
                            'judul'            => $isInfoOnly
                                ? "Info Pengajuan Izin (Mengetahui): {$izin['nama_pegawai']}"
                                : "📋 Pengajuan Izin Baru (Tahap {$stepOrder}): {$izin['nama_pegawai']}",
                            'pesan'            => $isInfoOnly
                                ? "{$izin['nama_pegawai']} ({$izin['label_sk']}) mengajukan {$jenisLabel} pada {$tglDisplay}{$jamInfo}. Alasan: {$alasanSingkat}. Notifikasi ini hanya untuk diketahui (For Info) oleh Atasan Langsung."
                                : "{$izin['nama_pegawai']} ({$izin['label_sk']}) mengajukan {$jenisLabel} pada {$tglDisplay}{$jamInfo}. Alasan: {$alasanSingkat}. Menunggu: {$stepNama}.",
                            'link_url'         => ($isInfoOnly ? '/kelola-izin-guru?tab=pengajuan&highlight=' : '/kelola-izin-guru?tab=approve&highlight=') . $izinId,
                            'link_label'       => $isInfoOnly ? 'Lihat Detail Izin' : 'Proses Approval Izin',
                            'prioritas'        => $isInfoOnly ? 'info' : 'warning',
                            'target_platform'  => 'both',
                            'topic'            => $isInfoOnly ? 'izin_pegawai_info' : 'izin_pegawai_approval',
                            'unit'             => $izinUnit,
                            'notify_admins'    => true,
                            'admin_perm_slugs' => ['izin_guru.approve'],
                            'created_by'       => class_exists('Auth') ? Auth::id() : null,
                            'created_by_name'  => $izin['nama_pegawai'] ?? 'Sistem Izin Pegawai',
                        ]
                    );
                }
            }

            if (!empty($step['id'])) {
                self::db()->query("UPDATE `izin_pengajuan_step` SET `notified_at` = NOW() WHERE `id` = ?", [(int)$step['id']]);
            }

            // Pilih penerima WhatsApp SECARA KETAT mengikuti Hierarki Approval Izin tahap ini!
            // Hanya fallback ke Admin pemegang izin_guru.approve apabila di hierarki tahap ini belum ada pegawai yang cocok / punya No WA.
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

            // Ambil detail nama, jabatan, dan nomor WA penerima
            $waPegIds = array_slice(array_values(array_unique(array_map('intval', $waPegIds))), 0, 5);
            $ph = implode(',', array_fill(0, count($waPegIds), '?'));
            $pegRows = self::db()->findAll(
                "SELECT id, nama, gelar, jabatan, no_wa FROM `pegawai` WHERE id IN ({$ph})",
                $waPegIds
            );

            // Jika ternyata penerima hierarki belum punya No WA sama sekali dan ini tahap Approval/Verifikasi, fallback ke Admin unit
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

            $extraDetail = '';
            if ($izin['jenis_izin'] === 'keluar_mengajar') {
                if (!empty($izin['kelas_terdampak'])) {
                    $extraDetail .= "Kelas   : {$izin['kelas_terdampak']}\n";
                }
                if (!empty($izin['guru_pengganti'])) {
                    $extraDetail .= "Pengganti: {$izin['guru_pengganti']}\n";
                }
            }

            // Kirim WA + Link Approve Pribadi ke masing-masing approver tahap hierarki ini
            $waReady = self::isWaGatewayReady();
            $sentPhones = [];
            foreach ($pegRows as $pr) {
                $apPid = (int)$pr['id'];
                $gelar = trim((string)($pr['gelar'] ?? ''));
                $apNama = trim((string)$pr['nama'] . ($gelar !== '' && stripos((string)$pr['nama'], $gelar) === false ? ', ' . $gelar : ''));
                $apJab  = trim((string)($pr['jabatan'] ?? '')) ?: $stepRole;
                $phone  = trim((string)($pr['no_wa'] ?? ''));

                // Tetap buatkan token agar link tersedia di sistem
                $approveUrl = '';
                if (!$isInfoOnly) {
                    $tok = self::getOrCreateApprovalToken($izinId, $step, $apPid, $apNama, $apJab);
                    if ($tok !== '') {
                        $approveUrl = self::buildPublicUrl('/izin-approve/' . rawurlencode($tok));
                    }
                }
                $portalDetailUrl = self::buildPublicUrl('/kelola-izin-guru?tab=' . ($isInfoOnly ? 'pengajuan' : 'approve') . '&highlight=' . $izinId);

                if ($phone === '') {
                    $summary['wa_skipped']++;
                    continue;
                }
                if (isset($sentPhones[$phone])) {
                    continue;
                }
                $sentPhones[$phone] = true;
                $summary['recipients'][] = $apNama;

                if (!$waReady) {
                    $summary['wa_failed']++;
                    continue;
                }

                if ($isInfoOnly) {
                    $waBody = "*ℹ️ INFO PENGAJUAN IZIN (MENGETAHUI)*\n\n"
                        . "Yth. *{$apNama}*\n"
                        . "No. Izin : {$nomorIzin}\n"
                        . "Pemohon  : *{$izin['nama_pegawai']}*\n"
                        . "Unit/SK  : {$izin['label_sk']}\n"
                        . "Jenis    : {$jenisLabel}\n"
                        . "Tanggal  : {$tglDisplay}{$jamInfo}\n"
                        . $extraDetail
                        . "Alasan   : {$alasanSingkat}\n\n"
                        . "Detail di Portal:\n{$portalDetailUrl}\n\n"
                        . "_Pemberitahuan otomatis sesuai Hierarki Izin (Mengetahui / For Info — tidak memerlukan klik persetujuan)._";
                } else {
                    $growOneLine = ($isSupportIzin && $isAtasanStep)
                        ? "\n\nAtau approve langsung di Mobile GrowOne:\n{$mobileApproveUrl}"
                        : '';
                    $waBody = "*📋 PERMOHONAN APPROVAL IZIN (TAHAP {$stepOrder})*\n\n"
                        . "Yth. *{$apNama}* ({$stepRole})\n"
                        . "No. Izin : {$nomorIzin}\n"
                        . "Pemohon  : *{$izin['nama_pegawai']}*\n"
                        . "Unit/SK  : {$izin['label_sk']}\n"
                        . "Jenis    : {$jenisLabel}\n"
                        . "Tanggal  : {$tglDisplay}{$jamInfo}\n"
                        . $extraDetail
                        . "Alasan   : {$alasanSingkat}\n"
                        . "Tahap    : *Tahap {$stepOrder} — {$stepNama}*\n\n"
                        . "Klik *Link Approve Langsung* di bawah ini untuk menyetujui atau menolak pengajuan:\n"
                        . ($approveUrl !== '' ? $approveUrl : $portalDetailUrl)
                        . $growOneLine . "\n\n"
                        . "_Tautan ini khusus untuk giliran approval Anda sesuai Hierarki Izin Portal BIP._";
                }

                $wRes = WaGateway::send($phone, $waBody, ['module' => 'kelola-izin-guru']);
                if (!empty($wRes['success'])) {
                    $summary['wa_sent']++;
                } else {
                    $summary['wa_failed']++;
                }
            }
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel notifyApproversForStep error: ' . $e->getMessage());
        }
        return $summary;
    }

    /**
     * Cek cepat apakah WA Gateway aktif dan siap kirim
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
     * Kumpulkan seluruh user_id milik pegawai pemohon izin (dari kolom izin_guru.user_id + pemetaan lengkap pegawai->users)
     */
    private static function resolveApplicantUserIds(array $izin): array
    {
        $userIds = [];
        if (!empty($izin['user_id'])) {
            $userIds[] = (int)$izin['user_id'];
        }
        $pegawaiId = (int)($izin['guru_id'] ?? 0);
        if ($pegawaiId > 0 && class_exists('PusatNotifikasiModel')) {
            foreach (PusatNotifikasiModel::resolveUserIdsForPegawaiIds([$pegawaiId]) as $uid) {
                if ($uid > 0 && !in_array($uid, $userIds, true)) {
                    $userIds[] = $uid;
                }
            }
        }
        return $userIds;
    }

    /**
     * Kirim notifikasi progres persetujuan tahap menengah ke pemohon (masuk Lonceng Web & Portal Mobile)
     */
    public static function notifyApplicantStepProgress(int $izinId, int $stepOrder, string $stepNama, string $approverName, string $nextStepNama): void
    {
        try {
            $izin = self::getIzinById($izinId);
            if (!$izin) {
                return;
            }
            $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (!file_exists($notifModelPath)) {
                return;
            }
            require_once $notifModelPath;

            $pegawaiId = (int)$izin['guru_id'];
            $userIds = self::resolveApplicantUserIds($izin);
            $jenisLabel = ($izin['jenis_izin'] === 'keluar_mengajar') ? 'Izin Keluar Kelas' : 'Izin Tidak Masuk';
            $tglDisplay = self::formatTanggalDisplay($izin);

            PusatNotifikasiModel::sendPersonalNotification(
                $userIds,
                [$pegawaiId],
                [
                    'judul'           => "✅ {$jenisLabel} Disetujui Tahap {$stepOrder}",
                    'pesan'           => "Pengajuan {$jenisLabel} Anda ({$tglDisplay}) telah disetujui pada {$stepNama} oleh {$approverName}. Selanjutnya menunggu persetujuan: {$nextStepNama}.",
                    'link_url'        => '/mobile/izin',
                    'link_label'      => 'Lihat Status Izin',
                    'prioritas'       => 'info',
                    'target_platform' => 'both',
                    'topic'           => 'izin_pegawai_progress',
                    'created_by'      => class_exists('Auth') ? Auth::id() : null,
                    'created_by_name' => $approverName,
                ]
            );

            // Kirim update progres tahap via WhatsApp ke pemohon
            $waProg = "*⏳ PROGRES APPROVAL IZIN (TAHAP {$stepOrder} DISETUJUI)*\n\n"
                . "Pegawai : *{$izin['nama_pegawai']}*\n"
                . "Jenis   : {$jenisLabel}\n"
                . "Tanggal : {$tglDisplay}\n"
                . "Tahap {$stepOrder} : ✅ *{$stepNama}* (oleh {$approverName})\n"
                . "Lanjut  : Menunggu *{$nextStepNama}*\n\n"
                . "Pantau status izin di:\n" . self::buildPublicUrl('/mobile/izin');
            self::sendWaNotificationToPegawaiIds([$pegawaiId], $waProg, 1);
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel notifyApplicantStepProgress error: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi hasil akhir (Disetujui / Ditolak) kembali ke pegawai pemohon (masuk Lonceng Web & Portal Mobile)
     */
    public static function notifyApplicantResult(int $izinId, string $keputusan, string $approverName, string $catatan = ''): void
    {
        try {
            $izin = self::getIzinById($izinId);
            if (!$izin) {
                return;
            }
            $notifModelPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (!file_exists($notifModelPath)) {
                return;
            }
            require_once $notifModelPath;

            $pegawaiId = (int)$izin['guru_id'];
            $userIds = self::resolveApplicantUserIds($izin);

            $jenisLabel = ($izin['jenis_izin'] === 'keluar_mengajar') ? 'Izin Keluar Kelas' : 'Izin Tidak Masuk';
            $isApproved = ($keputusan === 'Disetujui');
            $judul = $isApproved
                ? "✅ Pengajuan {$jenisLabel} Disetujui"
                : "❌ Pengajuan {$jenisLabel} Ditolak";
            $tglDisplay = self::formatTanggalDisplay($izin);
            $syncNote = ($isApproved && ($izin['jenis_izin'] ?? 'tidak_masuk') !== 'keluar_mengajar')
                ? "\nData absensi Anda untuk tanggal {$tglDisplay} telah otomatis disinkronkan."
                : '';
            $pesan = $isApproved
                ? "Pengajuan {$jenisLabel} Anda ({$tglDisplay}) telah DISETUJUI oleh {$approverName}.{$syncNote}" . ($catatan !== '' ? "\nCatatan: {$catatan}" : '')
                : "Pengajuan {$jenisLabel} Anda ({$tglDisplay}) DITOLAK oleh {$approverName}." . ($catatan !== '' ? "\nAlasan: {$catatan}" : '');

            PusatNotifikasiModel::sendPersonalNotification(
                $userIds,
                [$pegawaiId],
                [
                    'judul'           => $judul,
                    'pesan'           => $pesan,
                    'link_url'        => '/mobile/izin',
                    'link_label'      => 'Lihat Status Izin',
                    'prioritas'       => $isApproved ? 'success' : 'urgent',
                    'target_platform' => 'both',
                    'topic'           => 'izin_pegawai_result',
                    'created_by'      => class_exists('Auth') ? Auth::id() : null,
                    'created_by_name' => $approverName,
                ]
            );

            // Kirim juga notifikasi WhatsApp hasil persetujuan ke pegawai pemohon
            $waStatus = $isApproved ? '✅ *DISETUJUI*' : '❌ *DITOLAK*';
            $mobileUrl = self::buildPublicUrl('/mobile/izin');
            $waMsg = "*STATUS PENGAJUAN IZIN PEGAWAI*\n\n"
                . "Status  : {$waStatus}\n"
                . "Pegawai : *{$izin['nama_pegawai']}*\n"
                . "Jenis   : {$jenisLabel}\n"
                . "Tanggal : {$tglDisplay}\n"
                . "Oleh    : {$approverName}"
                . ($catatan !== '' ? "\nCatatan : {$catatan}" : '')
                . ($syncNote !== '' ? "\n\n{$syncNote}" : '')
                . "\n\nLihat detail status izin di:\n{$mobileUrl}";
            self::sendWaNotificationToPegawaiIds([$pegawaiId], $waMsg, 1);
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel notifyApplicantResult error: ' . $e->getMessage());
        }
    }

    /**
     * Kirim pesan WhatsApp secara aman (non-blocking jika WA Gateway sedang nonaktif/terputus)
     */
    private static function sendWaNotificationToPegawaiIds(array $pegawaiIds, string $message, int $maxRecipients = 5): void
    {
        try {
            $ids = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
            if (empty($ids)) {
                return;
            }
            if (!class_exists('WaGateway') && is_file(BASE_PATH . '/core/WaGateway.php')) {
                require_once BASE_PATH . '/core/WaGateway.php';
            }
            if (!class_exists('WaGateway') || !WaGateway::isEnabled()) {
                return;
            }

            // Cek cepat koneksi WA lokal (timeout 2 detik) agar tidak memperlambat approval bila WA offline
            $cfg = WaGateway::getSettings();
            $prov = strtolower(trim((string)($cfg['wa_gateway_provider'] ?? 'self_hosted')));
            if ($prov === 'self_hosted' || $prov === 'baileys' || $prov === '') {
                $st = WaGateway::checkLocalServerStatus();
                if (empty($st['connected'])) {
                    return;
                }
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
                WaGateway::send($phone, $message, ['module' => 'kelola-izin-guru']);
            }
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel WA notify skipped: ' . $e->getMessage());
        }
    }

    /**
     * Sinkronisasi otomatis pengajuan izin yang sudah DISETUJUI ke tabel `absen_pegawai_log`
     * untuk seluruh rentang tanggal (tanggal_mulai s.d. tanggal_selesai),
     * termasuk izin yang disetujui lewat hari / mundur tanggal!
     */
    public static function syncApprovedIzinToAbsensi(int $izinId): int
    {
        try {
            $izin = self::db()->find("SELECT * FROM `izin_guru` WHERE `id` = ? LIMIT 1", [$izinId]);
            if (!$izin || ($izin['status'] ?? '') !== 'Disetujui') {
                return 0;
            }

            $pegawaiId = (int)($izin['guru_id'] ?? 0);
            $tglMulai  = trim((string)($izin['tanggal_mulai'] ?? ''));
            $tglSelesai = trim((string)($izin['tanggal_selesai'] ?? $tglMulai));
            if ($pegawaiId <= 0 || $tglMulai === '') {
                return 0;
            }
            if ($tglSelesai === '' || strtotime($tglSelesai) < strtotime($tglMulai)) {
                $tglSelesai = $tglMulai;
            }

            // Pastikan tabel absen_pegawai_log tersedia
            if (!class_exists('AbsenPegawaiModel') && is_file(BASE_PATH . '/modules/kelola-absen-pegawai/models/AbsenPegawaiModel.php')) {
                require_once BASE_PATH . '/modules/kelola-absen-pegawai/models/AbsenPegawaiModel.php';
            }
            if (class_exists('AbsenPegawaiModel')) {
                AbsenPegawaiModel::init();
            }

            $jenisIzin = (string)($izin['jenis_izin'] ?? 'tidak_masuk');
            $kategori  = trim((string)($izin['kategori'] ?? 'Izin'));
            $nomorIzin = trim((string)($izin['nomor_izin'] ?? ('IZN-' . $izinId)));
            $alasan    = trim((string)($izin['alasan'] ?? ''));
            $approver  = trim((string)($izin['disetujui_oleh'] ?? 'Pimpinan'));

            // Untuk Izin Keluar Kelas (keluar_mengajar): pegawai tetap masuk sekolah,
            // jadi cukup tambahkan catatan di keterangan log jika sudah ada tanpa menimpa status Hadir/Terlambat.
            if ($jenisIzin === 'keluar_mengajar') {
                $existing = self::db()->find(
                    "SELECT id, keterangan FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? LIMIT 1",
                    [$pegawaiId, $tglMulai]
                );
                if ($existing) {
                    $jamInfo = !empty($izin['jam_keluar'])
                        ? (substr((string)$izin['jam_keluar'], 0, 5) . (!empty($izin['jam_kembali']) ? '-' . substr((string)$izin['jam_kembali'], 0, 5) : ''))
                        : '';
                    $tag = "[Izin Keluar {$nomorIzin}" . ($jamInfo !== '' ? " {$jamInfo}" : '') . ']';
                    $curKet = trim((string)($existing['keterangan'] ?? ''));
                    if (stripos($curKet, $nomorIzin) === false) {
                        $newKet = mb_strimwidth(trim($curKet !== '' ? ($curKet . ' | ' . $tag . ' ' . $alasan) : ($tag . ' ' . $alasan)), 0, 250, '...');
                        self::db()->query(
                            "UPDATE `absen_pegawai_log` SET `keterangan` = ?, `updated_at` = NOW() WHERE `id` = ?",
                            [$newKet, (int)$existing['id']]
                        );
                    }
                    return 1;
                }
                return 0;
            }

            // Map kategori izin tidak masuk -> ENUM status pada absen_pegawai_log
            $katLower = strtolower($kategori);
            if (str_contains($katLower, 'sakit')) {
                $absenStatus = 'Sakit';
            } elseif (str_contains($katLower, 'dinas') || str_contains($katLower, 'tugas')) {
                $absenStatus = 'Dinas Luar';
            } elseif (str_contains($katLower, 'cuti')) {
                $absenStatus = 'Cuti';
            } else {
                $absenStatus = 'Izin';
            }

            $ketText = "[Izin Disetujui {$nomorIzin}] {$kategori}"
                . ($alasan !== '' ? " - {$alasan}" : '')
                . " (Acc: {$approver})";
            $ketText = mb_strimwidth($ketText, 0, 250, '...');

            $startDt = new DateTime($tglMulai);
            $endDt   = new DateTime($tglSelesai);
            $isMultiDay = ($tglMulai !== $tglSelesai);

            // Ambil hari libur pada rentang tsb agar tidak menulis izin di hari libur resmi pada izin multi-hari
            $liburDates = [];
            if ($isMultiDay) {
                try {
                    $libRows = self::db()->findAll(
                        "SELECT tanggal FROM `absen_pegawai_libur` WHERE tanggal BETWEEN ? AND ?",
                        [$tglMulai, $tglSelesai]
                    );
                    foreach ($libRows as $lr) {
                        $liburDates[(string)$lr['tanggal']] = true;
                    }
                } catch (Throwable $e) {}
            }

            $syncedDays = 0;
            $cursor = clone $startDt;
            $guard = 0;

            while ($cursor <= $endDt && $guard < 60) {
                $guard++;
                $tglStr = $cursor->format('Y-m-d');
                $dayOfWeek = (int)$cursor->format('N'); // 7 = Minggu

                if ($isMultiDay && ($dayOfWeek === 7 || isset($liburDates[$tglStr]))) {
                    $cursor->modify('+1 day');
                    continue;
                }

                $existing = self::db()->find(
                    "SELECT id, status FROM `absen_pegawai_log` WHERE `pegawai_id` = ? AND `tanggal` = ? LIMIT 1",
                    [$pegawaiId, $tglStr]
                );

                if ($existing) {
                    // Timpa status lama (misal Alpha / Belum Absen / lewat hari) menjadi status Izin/Sakit/Dinas Luar
                    self::db()->query("
                        UPDATE `absen_pegawai_log`
                        SET `status` = ?,
                            `keterangan` = ?,
                            `updated_at` = NOW()
                        WHERE `id` = ?
                    ", [$absenStatus, $ketText, (int)$existing['id']]);
                } else {
                    self::db()->query("
                        INSERT INTO `absen_pegawai_log`
                        (`pegawai_id`, `tanggal`, `status`, `keterangan`, `created_at`, `updated_at`)
                        VALUES (?, ?, ?, ?, NOW(), NOW())
                    ", [$pegawaiId, $tglStr, $absenStatus, $ketText]);
                }

                $syncedDays++;
                $cursor->modify('+1 day');
            }

            return $syncedDays;
        } catch (Throwable $e) {
            error_log('IzinPegawaiModel syncApprovedIzinToAbsensi error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Format ringkas tanggal izin
     */
    public static function formatTanggalDisplay(array $row, string $fmt = 'd/m/Y'): string
    {
        $m = !empty($row['tanggal_mulai']) ? date($fmt, strtotime((string)$row['tanggal_mulai'])) : '-';
        $s = !empty($row['tanggal_selesai']) ? date($fmt, strtotime((string)$row['tanggal_selesai'])) : $m;
        return ($m === $s) ? $m : ($m . ' s.d. ' . $s);
    }

    /**
     * Buat pengajuan izin baru (dari Portal Web oleh Admin / Pegawai)
     */
    public static function createPengajuan(array $data, ?int $userId = null, string $userName = 'Admin'): int
    {
        self::init();

        $pegawaiId = (int)($data['pegawai_id'] ?? ($data['guru_id'] ?? 0));
        if ($pegawaiId <= 0) {
            throw new Exception('Pegawai pemohon wajib dipilih.');
        }

        $jenisIzin = trim((string)($data['jenis_izin'] ?? 'tidak_masuk'));
        if (!in_array($jenisIzin, ['tidak_masuk', 'keluar_mengajar'], true)) {
            $jenisIzin = 'tidak_masuk';
        }

        $kategori = trim((string)($data['kategori'] ?? 'Keperluan Keluarga')) ?: 'Lainnya';
        $tglMulai = trim((string)($data['tanggal_mulai'] ?? date('Y-m-d')));
        $tglSelesai = trim((string)($data['tanggal_selesai'] ?? $tglMulai)) ?: $tglMulai;
        if ($jenisIzin === 'keluar_mengajar' || strtotime($tglSelesai) < strtotime($tglMulai)) {
            $tglSelesai = $tglMulai;
        }

        $alasan = trim((string)($data['alasan'] ?? ''));
        if ($alasan === '') {
            throw new Exception('Alasan izin wajib diisi.');
        }

        $jamKeluar = ($jenisIzin === 'keluar_mengajar' && !empty($data['jam_keluar'])) ? trim((string)$data['jam_keluar']) : null;
        $jamKembali = ($jenisIzin === 'keluar_mengajar' && !empty($data['jam_kembali'])) ? trim((string)$data['jam_kembali']) : null;
        $kelasTerdampak = trim((string)($data['kelas_terdampak'] ?? '')) ?: null;
        $tugasSiswa = trim((string)($data['tugas_siswa'] ?? '')) ?: null;
        $guruPengganti = trim((string)($data['guru_pengganti'] ?? '')) ?: null;
        $lampiran = !empty($data['lampiran_dokumen']) ? trim((string)$data['lampiran_dokumen']) : null;

        $nomorIzin = 'IZN-' . date('Ymd') . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $langsungApprove = !empty($data['langsung_approve']);

        self::db()->query("
            INSERT INTO `izin_guru` (
                `nomor_izin`, `guru_id`, `user_id`, `jenis_izin`, `kategori`,
                `tanggal_mulai`, `tanggal_selesai`, `jam_keluar`, `jam_kembali`,
                `kelas_terdampak`, `tugas_siswa`, `guru_pengganti`,
                `alasan`, `lampiran_dokumen`, `status`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Persetujuan')
        ", [
            $nomorIzin,
            $pegawaiId,
            $userId,
            $jenisIzin,
            $kategori,
            $tglMulai,
            $tglSelesai,
            $jamKeluar,
            $jamKembali,
            $kelasTerdampak,
            $tugasSiswa,
            $guruPengganti,
            $alasan,
            $lampiran
        ]);

        $newId = (int)self::db()->lastInsertId();

        if ($langsungApprove) {
            self::generateIzinSteps($newId, $pegawaiId, $jenisIzin, 'Menunggu Persetujuan', [], false);
            self::approveIzinStep($newId, 1, 'Disetujui', 'Disetujui langsung saat input oleh ' . $userName, $userId, $userName, true);
        } else {
            self::generateIzinSteps($newId, $pegawaiId, $jenisIzin, 'Menunggu Persetujuan', [], true);
        }

        return $newId;
    }

    /**
     * Proses verifikasi / approval / penolakan tahapan izin berhierarki
     */
    public static function approveIzinStep(
        int $izinId,
        int $stepOrder,
        string $keputusan,
        string $catatan = '',
        ?int $approverId = null,
        string $approverName = 'Admin',
        bool $approveAll = false
    ): void {
        self::init();

        if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
            throw new Exception('Keputusan approval tidak valid.');
        }

        $izin = self::db()->find("SELECT * FROM `izin_guru` WHERE `id` = ? LIMIT 1", [$izinId]);
        if (!$izin) {
            throw new Exception('Data pengajuan izin tidak ditemukan.');
        }

        // Pastikan step sudah ter-generate
        $stepsCheck = self::db()->findAll("SELECT * FROM `izin_pengajuan_step` WHERE `izin_id` = ? ORDER BY `step_order` ASC", [$izinId]);
        if (empty($stepsCheck)) {
            self::generateIzinSteps($izinId, (int)$izin['guru_id'], (string)$izin['jenis_izin'], 'Menunggu Persetujuan', [], false);
        }

        if ($approveAll && $keputusan === 'Disetujui') {
            self::db()->query("
                UPDATE `izin_pengajuan_step`
                SET `status` = 'Disetujui',
                    `approved_by_id` = ?,
                    `approved_by_name` = ?,
                    `approved_at` = NOW(),
                    `catatan` = ?
                WHERE `izin_id` = ? AND `status` = 'Pending'
            ", [$approverId, $approverName, $catatan ?: 'Disetujui Langsung Seluruh Tahapan', $izinId]);

            self::db()->query("
                UPDATE `izin_guru`
                SET `status` = 'Disetujui',
                    `disetujui_oleh` = ?,
                    `disetujui_oleh_id` = ?,
                    `disetujui_pada` = NOW(),
                    `catatan_pimpinan` = ?
                WHERE `id` = ?
            ", [$approverName, $approverId, $catatan ?: 'Disetujui langsung seluruh tahapan oleh ' . $approverName, $izinId]);

            self::syncApprovedIzinToAbsensi($izinId);
            self::notifyApplicantResult($izinId, 'Disetujui', $approverName, $catatan);
            return;
        }

        if ($keputusan === 'Ditolak') {
            self::db()->query("
                UPDATE `izin_pengajuan_step`
                SET `status` = 'Ditolak',
                    `approved_by_id` = ?,
                    `approved_by_name` = ?,
                    `approved_at` = NOW(),
                    `catatan` = ?
                WHERE `izin_id` = ? AND `step_order` = ?
            ", [$approverId, $approverName, $catatan ?: 'Ditolak', $izinId, $stepOrder]);

            // Tahapan setelahnya ditandai Dilewati
            self::db()->query("
                UPDATE `izin_pengajuan_step`
                SET `status` = 'Dilewati'
                WHERE `izin_id` = ? AND `step_order` > ? AND `status` = 'Pending'
            ", [$izinId, $stepOrder]);

            $catFinal = $catatan !== '' ? $catatan : "Ditolak pada Tahap {$stepOrder} oleh {$approverName}";
            self::db()->query("
                UPDATE `izin_guru`
                SET `status` = 'Ditolak',
                    `disetujui_oleh` = ?,
                    `disetujui_oleh_id` = ?,
                    `disetujui_pada` = NOW(),
                    `catatan_pimpinan` = ?
                WHERE `id` = ?
            ", [$approverName, $approverId, $catFinal, $izinId]);

            self::notifyApplicantResult($izinId, 'Ditolak', $approverName, $catFinal);
            return;
        }

        // Keputusan: Disetujui pada tahap $stepOrder
        $curStep = self::db()->find("SELECT * FROM `izin_pengajuan_step` WHERE `izin_id` = ? AND `step_order` = ? LIMIT 1", [$izinId, $stepOrder]);
        $stepNama = $curStep['step_nama'] ?? ('Tahap ' . $stepOrder);

        self::db()->query("
            UPDATE `izin_pengajuan_step`
            SET `status` = 'Disetujui',
                `approved_by_id` = ?,
                `approved_by_name` = ?,
                `approved_at` = NOW(),
                `catatan` = ?
            WHERE `izin_id` = ? AND `step_order` = ?
        ", [$approverId, $approverName, $catatan ?: 'Disetujui', $izinId, $stepOrder]);

        // Cek tahapan Pending berikutnya (proses otomatis jika ada tahap Mengetahui / For Info di tengah atau akhir)
        $nextStep = self::db()->find("
            SELECT * FROM `izin_pengajuan_step`
            WHERE `izin_id` = ? AND `status` = 'Pending'
            ORDER BY `step_order` ASC LIMIT 1
        ", [$izinId]);

        while ($nextStep && ($nextStep['tipe_step'] ?? '') === 'Mengetahui') {
            $missingAtasan = empty($nextStep['approver_pegawai_id']) && self::isAtasanLangsungRole($nextStep['approver_role'] ?? '');
            if ($missingAtasan) {
                self::db()->query("
                    UPDATE `izin_pengajuan_step`
                    SET `status` = 'Dilewati', `approved_by_name` = 'Sistem', `approved_at` = NOW(),
                        `catatan` = 'Atasan langsung belum diatur pada Penugasan Pegawai.'
                    WHERE `id` = ?
                ", [(int)$nextStep['id']]);
            } else {
                self::db()->query("
                    UPDATE `izin_pengajuan_step`
                    SET `status` = 'Disetujui', `approved_by_name` = 'Info Terkirim', `approved_at` = NOW(),
                        `catatan` = 'Terkirim sebagai informasi (Mengetahui / For Info)'
                    WHERE `id` = ?
                ", [(int)$nextStep['id']]);
                self::notifyApproversForStep($izinId, $nextStep);
            }
            $nextStep = self::db()->find("
                SELECT * FROM `izin_pengajuan_step`
                WHERE `izin_id` = ? AND `status` = 'Pending'
                ORDER BY `step_order` ASC LIMIT 1
            ", [$izinId]);
        }

        if ($nextStep) {
            $progressNote = "Tahap {$stepOrder} ({$stepNama}) disetujui oleh {$approverName}. Menunggu: {$nextStep['step_nama']}.";
            self::db()->query("UPDATE `izin_guru` SET `catatan_pimpinan` = ? WHERE `id` = ?", [$progressNote, $izinId]);

            // Kirim notifikasi ke approver tahap berikutnya DAN info progres ke pemohon!
            self::notifyApproversForStep($izinId, $nextStep);
            self::notifyApplicantStepProgress($izinId, $stepOrder, $stepNama, $approverName, (string)$nextStep['step_nama']);
        } else {
            // Seluruh tahapan selesai -> Final Disetujui
            $finalNote = $catatan !== '' ? $catatan : "Seluruh tahapan disetujui (terakhir oleh {$approverName})";
            self::db()->query("
                UPDATE `izin_guru`
                SET `status` = 'Disetujui',
                    `disetujui_oleh` = ?,
                    `disetujui_oleh_id` = ?,
                    `disetujui_pada` = NOW(),
                    `catatan_pimpinan` = ?
                WHERE `id` = ?
            ", [$approverName, $approverId, $finalNote, $izinId]);

            self::syncApprovedIzinToAbsensi($izinId);
            self::notifyApplicantResult($izinId, 'Disetujui', $approverName, $finalNote);
        }
    }

    /**
     * Ambil antrean & riwayat izin bawahan untuk halaman Approve Izin di Mobile GrowOne
     */
    public static function getMobileApprovalQueue(array $viewerContext): array
    {
        self::init();
        $curPegId = (int)($viewerContext['pegawai_id'] ?? 0);
        $isAdmin  = !empty($viewerContext['is_admin']);

        $pendingAll = self::getIzinList([
            'status'       => 'Menunggu Persetujuan',
            'bypass_scope' => true,
        ]);

        $myTurn = [];
        foreach ($pendingAll as $row) {
            if (!$isAdmin && $curPegId > 0 && (int)($row['guru_id'] ?? 0) === $curPegId) {
                continue;
            }
            $curStep = $row['current_step'] ?? null;
            if (self::isCurrentUserTurnForStep($curStep, (string)($row['unit_sk'] ?? 'Yayasan'), $viewerContext)) {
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

            $allRows = self::getIzinList(['bypass_scope' => true]);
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
     * Ambil daftar pengajuan izin pending yang relevan dengan viewerContext (untuk banner Dashboard Utama)
     */
    public static function getPendingForDashboard(array $viewerContext, int $limit = 10): array
    {
        self::init();
        $pending = self::getIzinList(['status' => 'Menunggu Persetujuan']);
        if (empty($pending)) {
            return [];
        }
        $filtered = [];
        foreach ($pending as $row) {
            $curStep = $row['current_step'] ?? null;
            if (!empty($viewerContext['is_admin']) || self::isCurrentUserTurnForStep($curStep, (string)($row['unit_sk'] ?? 'Yayasan'), $viewerContext)) {
                $filtered[] = $row;
                if (count($filtered) >= $limit) {
                    break;
                }
            }
        }
        return $filtered;
    }

    /**
     * Hapus permanen data izin beserta langkah-langkahnya
     */
    public static function deleteIzin(int $izinId): bool
    {
        self::init();
        $row = self::db()->find("SELECT id, lampiran_dokumen FROM `izin_guru` WHERE `id` = ? LIMIT 1", [$izinId]);
        if (!$row) {
            return false;
        }
        if (!empty($row['lampiran_dokumen'])) {
            $cand1 = BASE_PATH . '/' . ltrim((string)$row['lampiran_dokumen'], '/');
            if (is_file($cand1)) {
                @unlink($cand1);
            }
        }
        self::db()->query("DELETE FROM `izin_approval_tokens` WHERE `izin_id` = ?", [$izinId]);
        self::db()->query("DELETE FROM `izin_pengajuan_step` WHERE `izin_id` = ?", [$izinId]);
        self::db()->query("DELETE FROM `izin_guru` WHERE `id` = ?", [$izinId]);
        return true;
    }

    /**
     * Ambil daftar izin pegawai lengkap dengan info SK penugasan + tahapan approval
     */
    public static function getIzinList(array $filters = []): array
    {
        self::init();

        $where = ["1=1"];
        $params = [];

        $colPUnit   = "NULLIF(TRIM(CONVERT(p.unit_tugas USING utf8mb4) COLLATE utf8mb4_unicode_ci), '')";
        $colPenUnit = "NULLIF(TRIM(CONVERT(pen.sk_unit USING utf8mb4) COLLATE utf8mb4_unicode_ci), '')";
        $unitExpr   = "COALESCE({$colPenUnit}, {$colPUnit}, (_utf8mb4'Yayasan' COLLATE utf8mb4_unicode_ci))";

        // Hormati pembatasan jenjang akun login (jika dibatasi)
        if (empty($filters['bypass_scope']) && class_exists('Auth')) {
            $uCond = Auth::unitSqlCondition($unitExpr, $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
            if (Auth::isPersonalScope()) {
                $where[] = Auth::personalPegawaiSqlCondition('ig.guru_id', $params);
            }
        }

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $ph = implode(',', array_fill(0, count($filters['status']), '?'));
                $where[] = "ig.status IN ({$ph})";
                foreach ($filters['status'] as $st) {
                    $params[] = $st;
                }
            } else {
                $where[] = "ig.status = ?";
                $params[] = $filters['status'];
            }
        }

        if (!empty($filters['jenis_izin']) && in_array($filters['jenis_izin'], ['tidak_masuk', 'keluar_mengajar'], true)) {
            $where[] = "ig.jenis_izin = ?";
            $params[] = $filters['jenis_izin'];
        }

        if (!empty($filters['tanggal'])) {
            $where[] = "(ig.tanggal_mulai <= ? AND ig.tanggal_selesai >= ?)";
            $params[] = $filters['tanggal'];
            $params[] = $filters['tanggal'];
        }

        if (!empty($filters['bulan']) && !empty($filters['tahun'])) {
            $ymStart = sprintf('%04d-%02d-01', (int)$filters['tahun'], (int)$filters['bulan']);
            $ymEnd   = date('Y-m-t', strtotime($ymStart));
            $where[] = "(ig.tanggal_mulai <= ? AND ig.tanggal_selesai >= ?)";
            $params[] = $ymEnd;
            $params[] = $ymStart;
        }

        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $pCast = "CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci";
            $where[] = "(
                CONVERT(p.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$pCast}
                OR CONVERT(p.niy USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$pCast}
                OR CONVERT(ig.nomor_izin USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$pCast}
                OR CONVERT(ig.alasan USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$pCast}
                OR CONVERT(ig.kategori USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$pCast}
                OR {$unitExpr} LIKE {$pCast}
            )";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $orderBy = ($filters['order_by'] ?? '') === 'disetujui_pada'
            ? 'COALESCE(ig.disetujui_pada, ig.updated_at, ig.created_at) DESC, ig.id DESC'
            : 'ig.tanggal_mulai DESC, ig.id DESC';

        $rows = self::db()->findAll("
            SELECT ig.*,
                   p.nama AS nama_pegawai, p.gelar, p.niy, p.email, p.no_wa, p.foto,
                   p.unit_tugas AS pegawai_unit, p.jabatan AS pegawai_jabatan, p.jenis_pegawai AS pegawai_jenis,
                   pen.sk_unit, pen.sk_jabatan, pen.sk_kategori, pen.no_sk, pen.atasan_pegawai_id,
                   atasan.nama AS atasan_nama, atasan.gelar AS atasan_gelar,
                   {$unitExpr} AS unit_tugas_efektif
            FROM `izin_guru` ig
            INNER JOIN `pegawai` p ON p.id = ig.guru_id
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       MAX(mu.nama) AS sk_unit,
                       MAX(mj.nama) AS sk_jabatan,
                       MAX(mj.kategori) AS sk_kategori,
                       MAX(pp.no_sk) AS no_sk,
                       MAX(pp.atasan_pegawai_id) AS atasan_pegawai_id
                FROM `pegawai_penugasan` pp
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            LEFT JOIN `pegawai` atasan ON atasan.id = pen.atasan_pegawai_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderBy}
        ", $params);

        if (empty($rows)) {
            return [];
        }

        // Ambil seluruh step secara batch
        $ids = array_column($rows, 'id');
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $allSteps = self::db()->findAll("
            SELECT s.*, mj.nama AS master_jabatan_nama, ap.nama AS approver_pegawai_nama
            FROM `izin_pengajuan_step` s
            LEFT JOIN `master_jabatan` mj ON mj.id = s.approver_jabatan_id
            LEFT JOIN `pegawai` ap ON ap.id = s.approver_pegawai_id
            WHERE s.`izin_id` IN ({$ph})
            ORDER BY s.`izin_id` ASC, s.`step_order` ASC, s.`id` ASC
        ", $ids);

        $stepsByIzin = [];
        foreach ($allSteps as $st) {
            $stepsByIzin[(int)$st['izin_id']][] = $st;
        }

        $filterUnit = trim((string)($filters['unit_sk'] ?? ''));
        $filterJp   = trim((string)($filters['jenis_pegawai'] ?? ''));

        $result = [];
        foreach ($rows as $r) {
            $unitNorm = self::normalizeUnit($r['unit_tugas_efektif'] ?? 'Yayasan');
            $skKat = strtolower(trim((string)($r['sk_kategori'] ?? '')));
            $rawJp = strtolower(trim((string)($r['pegawai_jenis'] ?? '')));
            $jabEff = trim((string)($r['sk_jabatan'] ?? '')) !== '' ? trim((string)$r['sk_jabatan']) : trim((string)($r['pegawai_jabatan'] ?? ''));

            if ($skKat === 'support_system') {
                $jenisPegawai = 'Support System';
            } elseif ($skKat === 'guru') {
                $jenisPegawai = 'Guru';
            } elseif (str_contains($rawJp, 'support') || str_contains($rawJp, 'staff') || str_contains($rawJp, 'staf')) {
                $jenisPegawai = 'Support System';
            } elseif ($rawJp === 'guru' || stripos($jabEff, 'guru') !== false || stripos($jabEff, 'wali kelas') !== false || stripos($jabEff, 'kepala sekolah') !== false) {
                $jenisPegawai = 'Guru';
            } else {
                $jenisPegawai = 'Support System';
            }

            if ($filterUnit !== '' && strcasecmp($unitNorm, $filterUnit) !== 0) {
                continue;
            }
            if ($filterJp !== '' && strcasecmp($jenisPegawai, $filterJp) !== 0) {
                continue;
            }

            $r['unit_sk']       = $unitNorm;
            $r['jenis_pegawai'] = $jenisPegawai;
            $r['jabatan_sk']    = $jabEff ?: $jenisPegawai;
            $r['label_sk']      = ($jenisPegawai === 'Guru' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true))
                ? ('Guru ' . $unitNorm)
                : ($jenisPegawai . ' (' . $unitNorm . ')');

            // Hitung durasi hari
            $durasiHari = 1;
            if (!empty($r['tanggal_mulai']) && !empty($r['tanggal_selesai'])) {
                try {
                    $d1 = new DateTime($r['tanggal_mulai']);
                    $d2 = new DateTime($r['tanggal_selesai']);
                    $durasiHari = max(1, (int)$d1->diff($d2)->days + 1);
                } catch (Throwable $e) {}
            }
            $r['jumlah_hari'] = $durasiHari;

            $izinId = (int)$r['id'];
            $r['steps'] = $stepsByIzin[$izinId] ?? [];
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

            $result[] = $r;
        }

        return $result;
    }

    /**
     * Ambil detail 1 pengajuan izin (untuk cetak surat & notifikasi)
     */
    public static function getIzinById(int $id): ?array
    {
        self::init();
        $row = self::db()->find("SELECT * FROM `izin_guru` WHERE `id` = ? LIMIT 1", [$id]);
        if (!$row) {
            return null;
        }
        $sk = self::resolvePegawaiSkInfo((int)$row['guru_id']);
        $steps = self::db()->findAll("
            SELECT s.*, mj.nama AS master_jabatan_nama, ap.nama AS approver_pegawai_nama
            FROM `izin_pengajuan_step` s
            LEFT JOIN `master_jabatan` mj ON mj.id = s.approver_jabatan_id
            LEFT JOIN `pegawai` ap ON ap.id = s.approver_pegawai_id
            WHERE s.`izin_id` = ?
            ORDER BY s.`step_order` ASC, s.`id` ASC
        ", [$id]);

        $durasiHari = 1;
        if (!empty($row['tanggal_mulai']) && !empty($row['tanggal_selesai'])) {
            try {
                $d1 = new DateTime($row['tanggal_mulai']);
                $d2 = new DateTime($row['tanggal_selesai']);
                $durasiHari = max(1, (int)$d1->diff($d2)->days + 1);
            } catch (Throwable $e) {}
        }

        return array_merge($row, [
            'nama_pegawai'      => $sk['nama'],
            'gelar'             => $sk['gelar'],
            'niy'               => $sk['niy'],
            'email'             => $sk['email'],
            'no_wa'             => $sk['no_wa'],
            'foto'              => $sk['foto'],
            'unit_sk'           => $sk['unit_sk'],
            'jenis_pegawai'     => $sk['jenis_pegawai'],
            'jabatan_sk'        => $sk['jabatan_sk'],
            'atasan_pegawai_id' => $sk['atasan_pegawai_id'],
            'atasan_nama'       => $sk['atasan_nama'],
            'no_sk'             => $sk['no_sk'],
            'label_sk'          => $sk['label_sk'],
            'jumlah_hari'       => $durasiHari,
            'steps'             => $steps,
        ]);
    }

    /**
     * Cek apakah user yang login saat ini berhak memproses step pending tertentu
     */
    public static function isCurrentUserTurnForStep(
        ?array $step,
        string $applicantUnitSk,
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

        // Jika jabatan tingkat unit (misal Kepala Sekolah), pastikan unit SK approver cocok dengan unit SK pemohon
        if (self::isUnitScopedApproverRole($stepRole) && $applicantUnitSk !== '' && $applicantUnitSk !== 'Yayasan' && !empty($curUnits)) {
            foreach ($curUnits as $cu) {
                if (strcasecmp($cu, $applicantUnitSk) === 0 || strcasecmp($cu, 'Yayasan') === 0) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    /**
     * Statistik ringkas & data dashboard harian pegawai yang izin pada tanggal terpilih
     */
    public static function getDashboardData(string $tanggal, array $filters = [], array $viewerContext = []): array
    {
        self::init();

        $dailyList = self::getIzinList([
            'tanggal'       => $tanggal,
            'unit_sk'       => $filters['unit_sk'] ?? '',
            'jenis_pegawai' => $filters['jenis_pegawai'] ?? '',
            'jenis_izin'    => $filters['jenis_izin'] ?? '',
        ]);

        $pendingList = self::getIzinList(['status' => 'Menunggu Persetujuan']);

        $bulanIni = (int)date('n', strtotime($tanggal));
        $tahunIni = (int)date('Y', strtotime($tanggal));
        $monthList = self::getIzinList(['bulan' => $bulanIni, 'tahun' => $tahunIni]);

        $dailyTidakMasuk = 0;
        $dailyKeluarKelas = 0;
        $dailyGuru = 0;
        $dailySupport = 0;
        $dailyByUnit = [];
        foreach (self::getAvailableUnits() as $u) {
            $dailyByUnit[$u] = ['unit' => $u, 'total' => 0, 'guru' => 0, 'support' => 0, 'tidak_masuk' => 0, 'keluar_kelas' => 0];
        }

        foreach ($dailyList as $row) {
            if ($row['jenis_izin'] === 'keluar_mengajar') {
                $dailyKeluarKelas++;
            } else {
                $dailyTidakMasuk++;
            }
            if ($row['jenis_pegawai'] === 'Guru') {
                $dailyGuru++;
            } else {
                $dailySupport++;
            }
            $uKey = $row['unit_sk'] ?: 'Yayasan';
            if (!isset($dailyByUnit[$uKey])) {
                $dailyByUnit[$uKey] = ['unit' => $uKey, 'total' => 0, 'guru' => 0, 'support' => 0, 'tidak_masuk' => 0, 'keluar_kelas' => 0];
            }
            $dailyByUnit[$uKey]['total']++;
            if ($row['jenis_pegawai'] === 'Guru') $dailyByUnit[$uKey]['guru']++;
            else $dailyByUnit[$uKey]['support']++;
            if ($row['jenis_izin'] === 'keluar_mengajar') $dailyByUnit[$uKey]['keluar_kelas']++;
            else $dailyByUnit[$uKey]['tidak_masuk']++;
        }

        $myTurnCount = 0;
        foreach ($pendingList as $p) {
            if (self::isCurrentUserTurnForStep($p['current_step'] ?? null, (string)($p['unit_sk'] ?? 'Yayasan'), $viewerContext)) {
                $myTurnCount++;
            }
        }

        $monthApproved = 0;
        $monthRejected = 0;
        foreach ($monthList as $m) {
            if ($m['status'] === 'Disetujui') $monthApproved++;
            elseif ($m['status'] === 'Ditolak') $monthRejected++;
        }

        return [
            'tanggal'            => $tanggal,
            'daily_list'         => $dailyList,
            'daily_total'        => count($dailyList),
            'daily_tidak_masuk'  => $dailyTidakMasuk,
            'daily_keluar_kelas' => $dailyKeluarKelas,
            'daily_guru'         => $dailyGuru,
            'daily_support'      => $dailySupport,
            'daily_by_unit'      => array_values($dailyByUnit),
            'total_pending'      => count($pendingList),
            'my_turn_pending'    => $myTurnCount,
            'month_total'        => count($monthList),
            'month_approved'     => $monthApproved,
            'month_rejected'     => $monthRejected,
        ];
    }

    /**
     * Ambil seluruh aturan hierarki approval izin
     */
    public static function getAllHierarki(array $filters = []): array
    {
        self::init();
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
        if (!empty($filters['jenis_izin'])) {
            $where[] = "h.jenis_izin = ?";
            $params[] = $filters['jenis_izin'];
        }

        return self::db()->findAll("
            SELECT h.*, mj.nama AS master_jabatan_nama, mj.kategori AS master_jabatan_kategori,
                   ap.nama AS approver_pegawai_nama, ap.niy AS approver_pegawai_niy
            FROM `izin_approval_hierarchy` h
            LEFT JOIN `master_jabatan` mj ON mj.id = h.approver_jabatan_id
            LEFT JOIN `pegawai` ap ON ap.id = h.approver_pegawai_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(h.jenis_pegawai, 'Guru', 'Support System', 'Semua'),
                     FIELD(h.unit, 'Semua', 'PAUD', 'SD', 'SMP', 'SMA', 'Yayasan'),
                     h.jenis_izin ASC, h.step_order ASC, h.id ASC
        ", $params);
    }

    /**
     * Simpan / update 1 step hierarki approval izin
     */
    public static function saveHierarkiStep(array $data): int
    {
        self::init();
        $id = (int)($data['id'] ?? 0);
        $unit = trim((string)($data['unit'] ?? 'Semua')) ?: 'Semua';
        $jenisPegawai = trim((string)($data['jenis_pegawai'] ?? 'Semua')) ?: 'Semua';
        $jenisIzin = trim((string)($data['jenis_izin'] ?? 'Semua')) ?: 'Semua';
        if (!in_array($jenisIzin, ['Semua', 'tidak_masuk', 'keluar_mengajar'], true)) {
            $jenisIzin = 'Semua';
        }
        $stepOrder = max(1, (int)($data['step_order'] ?? 1));
        $tipeStep = in_array($data['tipe_step'] ?? '', ['Mengetahui', 'Verifikasi', 'Approval'], true) ? $data['tipe_step'] : 'Verifikasi';
        $stepNama = trim((string)($data['step_nama'] ?? ''));
        $approverMode = trim((string)($data['approver_mode'] ?? ''));
        $approverRole = trim((string)($data['approver_role'] ?? '')) ?: null;
        $rawJabId = $data['approver_jabatan_id'] ?? '';
        $isAtasanPreset = ($jenisPegawai === 'Support System') && (
            $approverMode === 'atasan_langsung'
            || $rawJabId === '__ATASAN__'
            || self::isAtasanLangsungRole($approverRole)
        );
        $approverJabatanId = (!$isAtasanPreset && !empty($rawJabId)) ? (int)$rawJabId : null;
        $approverPegawaiId = (!$isAtasanPreset && !empty($data['approver_pegawai_id'])) ? (int)$data['approver_pegawai_id'] : null;
        if ($isAtasanPreset) {
            $approverRole = 'Atasan Langsung';
            $approverJabatanId = null;
            $approverPegawaiId = null;
        }
        $keterangan = trim((string)($data['keterangan'] ?? '')) ?: null;
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;

        if ($approverJabatanId && empty($approverRole)) {
            $jab = self::db()->find("SELECT nama FROM `master_jabatan` WHERE `id` = ? LIMIT 1", [$approverJabatanId]);
            if ($jab) {
                $approverRole = $jab['nama'];
            }
        }
        if ($stepNama === '') {
            throw new Exception('Nama tahapan approval wajib diisi.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `izin_approval_hierarchy`
                SET `unit` = ?, `jenis_pegawai` = ?, `jenis_izin` = ?, `step_order` = ?, `tipe_step` = ?,
                    `step_nama` = ?, `approver_role` = ?, `approver_jabatan_id` = ?, `approver_pegawai_id` = ?,
                    `keterangan` = ?, `is_active` = ?, `updated_at` = NOW()
                WHERE `id` = ?
            ", [$unit, $jenisPegawai, $jenisIzin, $stepOrder, $tipeStep, $stepNama, $approverRole, $approverJabatanId, $approverPegawaiId, $keterangan, $isActive, $id]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `izin_approval_hierarchy`
            (`unit`, `jenis_pegawai`, `jenis_izin`, `step_order`, `tipe_step`, `step_nama`, `approver_role`, `approver_jabatan_id`, `approver_pegawai_id`, `keterangan`, `is_active`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [$unit, $jenisPegawai, $jenisIzin, $stepOrder, $tipeStep, $stepNama, $approverRole, $approverJabatanId, $approverPegawaiId, $keterangan, $isActive]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteHierarkiStep(int $id): bool
    {
        self::init();
        self::db()->query("DELETE FROM `izin_approval_hierarchy` WHERE `id` = ?", [$id]);
        return true;
    }

    public static function resetHierarkiDefault(): void
    {
        self::init();
        self::db()->query("DELETE FROM `izin_approval_hierarchy`");
        self::seedDefaultHierarki();
    }

    /**
     * Daftar pegawai aktif beserta unit SK dan jenis pegawai SK untuk dropdown form
     */
    public static function getPegawaiDropdownList(): array
    {
        $rows = self::db()->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan, p.jenis_pegawai,
                   pen.sk_unit, pen.sk_jabatan, pen.sk_kategori, pen.no_sk
            FROM `pegawai` p
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       MAX(mu.nama) AS sk_unit,
                       MAX(mj.nama) AS sk_jabatan,
                       MAX(mj.kategori) AS sk_kategori,
                       MAX(pp.no_sk) AS no_sk
                FROM `pegawai_penugasan` pp
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif'
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            WHERE p.is_active = 1
            ORDER BY p.nama ASC
        ");

        foreach ($rows as &$r) {
            $unitRaw = trim((string)($r['sk_unit'] ?? '')) !== '' ? trim((string)$r['sk_unit']) : trim((string)($r['unit_tugas'] ?? 'Yayasan'));
            $r['unit_sk'] = self::normalizeUnit($unitRaw);
            $skKat = strtolower(trim((string)($r['sk_kategori'] ?? '')));
            $rawJp = strtolower(trim((string)($r['jenis_pegawai'] ?? '')));
            $jab = trim((string)($r['sk_jabatan'] ?? '')) !== '' ? trim((string)$r['sk_jabatan']) : trim((string)($r['jabatan'] ?? ''));
            if ($skKat === 'support_system') $r['jenis_pegawai_sk'] = 'Support System';
            elseif ($skKat === 'guru') $r['jenis_pegawai_sk'] = 'Guru';
            elseif (str_contains($rawJp, 'support') || str_contains($rawJp, 'staff')) $r['jenis_pegawai_sk'] = 'Support System';
            elseif ($rawJp === 'guru' || stripos($jab, 'guru') !== false || stripos($jab, 'wali kelas') !== false) $r['jenis_pegawai_sk'] = 'Guru';
            else $r['jenis_pegawai_sk'] = 'Support System';
            $r['jabatan_sk'] = $jab ?: $r['jenis_pegawai_sk'];
        }
        unset($r);
        return $rows;
    }
}
