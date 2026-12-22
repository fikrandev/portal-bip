<?php
/**
 * BpiGuruModel - Model Modul Kelola BPI Guru (Bina Pribadi Islami / UPA)
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur:
 * - Dashboard analitik kehadiran BPI per kelompok UPA & periode
 * - Pengelolaan Kelompok UPA (Pembina/Murabbi + Anggota via Drag & Drop)
 * - Pencatatan Pertemuan & Data Absensi BPI dengan filter Tanggal Mulai - Tanggal Selesai + Persentase Kehadiran
 * - RBAC granular (bpi_guru.view, bpi_guru.create, bpi_guru.update, bpi_guru.delete, bpi_guru.cetak)
 */

class BpiGuruModel
{
    private static bool $initialized = false;

    public const STATUS_ABSEN = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
    public const HARI_LIST = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Ahad'];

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
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_bpi_guru', 'v1')) {
            $needsSchema = false;
        }

        if ($needsSchema) {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `bpi_kelompok_upa` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_kelompok` VARCHAR(150) NOT NULL,
                    `ketua_pegawai_id` INT(11) DEFAULT NULL,
                    `pembina_pegawai_id` INT(11) DEFAULT NULL,
                    `pembina_nama_manual` VARCHAR(150) DEFAULT NULL,
                    `unit` VARCHAR(60) DEFAULT NULL,
                    `jadwal_hari` VARCHAR(30) DEFAULT NULL,
                    `jadwal_waktu` VARCHAR(30) DEFAULT NULL,
                    `lokasi` VARCHAR(150) DEFAULT NULL,
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_bpi_upa_ketua` (`ketua_pegawai_id`),
                    KEY `idx_bpi_upa_pembina` (`pembina_pegawai_id`),
                    KEY `idx_bpi_upa_active` (`is_active`, `unit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `bpi_kelompok_upa_anggota` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `kelompok_id` INT(11) NOT NULL,
                    `pegawai_id` INT(11) NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_bpi_upa_kel_peg` (`kelompok_id`, `pegawai_id`),
                    KEY `idx_bpi_upa_peg` (`pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `bpi_pertemuan` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `kelompok_id` INT(11) NOT NULL,
                    `tanggal` DATE NOT NULL,
                    `materi` VARCHAR(255) DEFAULT NULL,
                    `pemateri` VARCHAR(150) DEFAULT NULL,
                    `lokasi` VARCHAR(150) DEFAULT NULL,
                    `catatan` TEXT DEFAULT NULL,
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_bpip_kel_tgl` (`kelompok_id`, `tanggal`),
                    KEY `idx_bpip_tgl` (`tanggal`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `bpi_absensi` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `pertemuan_id` INT(11) NOT NULL,
                    `kelompok_id` INT(11) NOT NULL,
                    `pegawai_id` INT(11) NOT NULL,
                    `tanggal` DATE NOT NULL,
                    `status` ENUM('Hadir','Izin','Sakit','Alpa') NOT NULL DEFAULT 'Hadir',
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `updated_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_bpia_pert_peg` (`pertemuan_id`, `pegawai_id`),
                    KEY `idx_bpia_tgl_kel` (`tanggal`, `kelompok_id`),
                    KEY `idx_bpia_peg_tgl` (`pegawai_id`, `tanggal`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_bpi_guru', 'v1');
            }
        }

        // Migrasi v2_ketua: pisahkan Ketua (pegawai) dan Pembina (input manual)
        $needsKetuaCol = true;
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_bpi_guru', 'v2_ketua')) {
            $needsKetuaCol = false;
        }
        if ($needsKetuaCol) {
            $pdo = self::db()->getConnection();
            $colCheck = $pdo->query("SHOW COLUMNS FROM `bpi_kelompok_upa` LIKE 'ketua_pegawai_id'");
            if (!$colCheck || !$colCheck->fetch()) {
                $pdo->exec("
                    ALTER TABLE `bpi_kelompok_upa`
                    ADD COLUMN `ketua_pegawai_id` INT(11) DEFAULT NULL AFTER `nama_kelompok`,
                    ADD KEY `idx_bpi_upa_ketua` (`ketua_pegawai_id`)
                ");
                $pdo->exec("
                    UPDATE `bpi_kelompok_upa`
                    SET `ketua_pegawai_id` = `pembina_pegawai_id`
                    WHERE `ketua_pegawai_id` IS NULL AND `pembina_pegawai_id` IS NOT NULL
                ");
            }
            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_bpi_guru', 'v2_ketua');
            }
        }

        self::ensureModuleAndPermissions();
    }

    /**
     * Daftarkan modul Kelola BPI Guru pada Group Kepegawaian + RBAC permissions secara idempoten
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_bpi_guru_rbac', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>';
            $desc = 'Manajemen pembinaan BPI Guru & Pegawai, pengaturan Kelompok UPA (Drag & Drop), pencatatan absensi pertemuan, serta laporan persentase kehadiran.';

            $mod = self::db()->find("SELECT id FROM `modules` WHERE `slug` = 'kelola-bpi-guru' LIMIT 1");
            if (!$mod) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola BPI Guru', 'kelola-bpi-guru', ?, 'Kepegawaian', ?, '#059669', '/kelola-bpi-guru', 19, 1, NOW(), NOW())
                ", [$desc, $iconSvg]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$mod['id'];
                self::db()->query("
                    UPDATE `modules`
                    SET `name` = 'Kelola BPI Guru', `description` = ?, `module_group` = 'Kepegawaian', `route` = '/kelola-bpi-guru', `is_active` = 1, `updated_at` = NOW()
                    WHERE `id` = ?
                ", [$desc, $modId]);
            }

            $perms = [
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
                SecurityHelper::markSchemaStamp('kelola_bpi_guru_rbac', 'v1');
            }
        } catch (Throwable $e) {
            error_log('BpiGuruModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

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

    public static function formatNamaLengkap(string $nama, ?string $gelar = ''): string
    {
        $n = trim($nama);
        $g = trim((string)$gelar);
        if ($g !== '' && stripos($n, $g) === false) {
            return $n . ', ' . $g;
        }
        return $n;
    }

    /**
     * Daftar unit resmi
     */
    public static function getUnitOptions(): array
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
        return $units;
    }

    /**
     * Ambil seluruh pegawai aktif untuk pool Drag & Drop Kelompok UPA dan dropdown
     */
    public static function getPegawaiList(): array
    {
        self::init();
        $rows = self::db()->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy, p.jenis_kelamin,
                   COALESCE(pen.unit_penugasan, NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_tugas,
                   COALESCE(pen.jabatan_penugasan, NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS jabatan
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
            $r['id'] = (int)$r['id'];
            $r['nama_tampil'] = self::formatNamaLengkap((string)$r['nama'], $r['gelar'] ?? '');
        }
        unset($r);
        return $rows;
    }

    /* =========================================================================
       KELOMPOK UPA (DRAG & DROP KETUA & ANGGOTA, PEMBINA MANUAL)
       ========================================================================= */

    /**
     * Ambil seluruh Kelompok UPA aktif beserta Ketua, Pembina (manual) & daftar Anggotanya
     */
    public static function getKelompokUpaList(): array
    {
        self::init();
        $groups = self::db()->findAll("
            SELECT k.*,
                   kp.nama AS ketua_nama, kp.gelar AS ketua_gelar, kp.niy AS ketua_niy,
                   COALESCE(NULLIF(TRIM(kp.unit_tugas), ''), 'Yayasan') AS ketua_unit,
                   COALESCE(NULLIF(TRIM(kp.jabatan), ''), 'Pegawai') AS ketua_jabatan,
                   p.nama AS pembina_nama, p.gelar AS pembina_gelar, p.niy AS pembina_niy,
                   COALESCE(NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS pembina_unit,
                   COALESCE(NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS pembina_jabatan
            FROM `bpi_kelompok_upa` k
            LEFT JOIN `pegawai` kp ON kp.id = k.ketua_pegawai_id
            LEFT JOIN `pegawai` p ON p.id = k.pembina_pegawai_id
            WHERE k.is_active = 1
            ORDER BY k.id ASC
        ");

        $members = self::db()->findAll("
            SELECT a.kelompok_id, a.pegawai_id, p.nama, p.gelar, p.niy, p.jenis_kelamin,
                   COALESCE(pen.unit_penugasan, NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_tugas,
                   COALESCE(pen.jabatan_penugasan, NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS jabatan
            FROM `bpi_kelompok_upa_anggota` a
            INNER JOIN `pegawai` p ON p.id = a.pegawai_id AND p.is_active = 1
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
            ORDER BY p.nama ASC
        ");

        $byKel = [];
        foreach ($members as $m) {
            $kid = (int)$m['kelompok_id'];
            $byKel[$kid][] = [
                'pegawai_id' => (int)$m['pegawai_id'],
                'nama'       => self::formatNamaLengkap((string)$m['nama'], $m['gelar'] ?? ''),
                'niy'        => (string)($m['niy'] ?? ''),
                'unit_tugas' => (string)($m['unit_tugas'] ?? 'Yayasan'),
                'jabatan'    => (string)($m['jabatan'] ?? 'Pegawai'),
            ];
        }

        $out = [];
        foreach ($groups as $g) {
            $gid = (int)$g['id'];
            $ketua = null;
            if (!empty($g['ketua_pegawai_id']) && !empty($g['ketua_nama'])) {
                $ketua = [
                    'pegawai_id' => (int)$g['ketua_pegawai_id'],
                    'nama'       => self::formatNamaLengkap((string)$g['ketua_nama'], $g['ketua_gelar'] ?? ''),
                    'niy'        => (string)($g['ketua_niy'] ?? ''),
                    'unit_tugas' => (string)($g['ketua_unit'] ?? 'Yayasan'),
                    'jabatan'    => (string)($g['ketua_jabatan'] ?? 'Pegawai'),
                ];
            } elseif (!empty($g['pembina_pegawai_id']) && !empty($g['pembina_nama'])) {
                // Fallback untuk data lama sebelum migrasi terisi
                $ketua = [
                    'pegawai_id' => (int)$g['pembina_pegawai_id'],
                    'nama'       => self::formatNamaLengkap((string)$g['pembina_nama'], $g['pembina_gelar'] ?? ''),
                    'niy'        => (string)($g['pembina_niy'] ?? ''),
                    'unit_tugas' => (string)($g['pembina_unit'] ?? 'Yayasan'),
                    'jabatan'    => (string)($g['pembina_jabatan'] ?? 'Pegawai'),
                ];
            }
            $ketuaDisplay = $ketua ? $ketua['nama'] : 'Belum ditentukan';
            $pembinaManual = trim((string)($g['pembina_nama_manual'] ?? ''));
            $pembinaDisplay = $pembinaManual !== '' ? $pembinaManual : 'Belum ditentukan';

            $out[] = [
                'id'                  => $gid,
                'nama_kelompok'       => (string)$g['nama_kelompok'],
                'ketua_pegawai_id'    => $ketua ? $ketua['pegawai_id'] : null,
                'ketua'               => $ketua,
                'ketua_display'       => $ketuaDisplay,
                'pembina_pegawai_id'  => null,
                'pembina_nama_manual' => $pembinaManual,
                'pembina'             => null,
                'pembina_display'     => $pembinaDisplay,
                'unit'                => (string)($g['unit'] ?? ''),
                'jadwal_hari'         => (string)($g['jadwal_hari'] ?? ''),
                'jadwal_waktu'        => (string)($g['jadwal_waktu'] ?? ''),
                'lokasi'              => (string)($g['lokasi'] ?? ''),
                'keterangan'          => (string)($g['keterangan'] ?? ''),
                'anggota'             => $byKel[$gid] ?? [],
                'jumlah_anggota'      => count($byKel[$gid] ?? []),
            ];
        }
        return $out;
    }

    public static function saveKelompokUpa(array $data, ?int $userId = null): int
    {
        self::init();
        $id            = (int)($data['id'] ?? 0);
        $namaKelompok  = trim((string)($data['nama_kelompok'] ?? ''));
        $ketuaPegId    = !empty($data['ketua_pegawai_id']) ? (int)$data['ketua_pegawai_id'] : null;
        $pembinaManual = trim((string)($data['pembina_nama_manual'] ?? '')) ?: null;
        $unit          = trim((string)($data['unit'] ?? '')) ?: null;
        $hari          = trim((string)($data['jadwal_hari'] ?? '')) ?: null;
        $waktu         = trim((string)($data['jadwal_waktu'] ?? '')) ?: null;
        $lokasi        = trim((string)($data['lokasi'] ?? '')) ?: null;
        $keterangan    = trim((string)($data['keterangan'] ?? '')) ?: null;

        if ($namaKelompok === '') {
            throw new InvalidArgumentException('Nama Kelompok UPA wajib diisi.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `bpi_kelompok_upa`
                SET `nama_kelompok` = ?, `ketua_pegawai_id` = ?, `pembina_pegawai_id` = NULL, `pembina_nama_manual` = ?,
                    `unit` = ?, `jadwal_hari` = ?, `jadwal_waktu` = ?, `lokasi` = ?, `keterangan` = ?,
                    `updated_at` = NOW()
                WHERE `id` = ?
            ", [$namaKelompok, $ketuaPegId, $pembinaManual, $unit, $hari, $waktu, $lokasi, $keterangan, $id]);
            if ($ketuaPegId !== null) {
                self::db()->query("DELETE FROM `bpi_kelompok_upa_anggota` WHERE `kelompok_id` = ? AND `pegawai_id` = ?", [$id, $ketuaPegId]);
            }
            return $id;
        }

        self::db()->query("
            INSERT INTO `bpi_kelompok_upa` (
                `nama_kelompok`, `ketua_pegawai_id`, `pembina_pegawai_id`, `pembina_nama_manual`,
                `unit`, `jadwal_hari`, `jadwal_waktu`, `lokasi`, `keterangan`, `is_active`, `created_by`
            ) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, 1, ?)
        ", [$namaKelompok, $ketuaPegId, $pembinaManual, $unit, $hari, $waktu, $lokasi, $keterangan, $userId]);
        $newId = (int)self::db()->lastInsertId();
        if ($newId > 0 && $ketuaPegId !== null) {
            self::db()->query("DELETE FROM `bpi_kelompok_upa_anggota` WHERE `kelompok_id` = ? AND `pegawai_id` = ?", [$newId, $ketuaPegId]);
        }
        return $newId;
    }

    public static function deleteKelompokUpa(int $id): bool
    {
        self::init();
        if ($id <= 0) {
            return false;
        }
        self::db()->query("DELETE FROM `bpi_kelompok_upa_anggota` WHERE `kelompok_id` = ?", [$id]);
        self::db()->query("DELETE FROM `bpi_absensi` WHERE `kelompok_id` = ?", [$id]);
        self::db()->query("DELETE FROM `bpi_pertemuan` WHERE `kelompok_id` = ?", [$id]);
        self::db()->query("DELETE FROM `bpi_kelompok_upa` WHERE `id` = ?", [$id]);
        return true;
    }

    public static function setKetuaUpa(int $kelompokId, ?int $pegawaiId): bool
    {
        self::init();
        if ($kelompokId <= 0) {
            return false;
        }
        $pid = ($pegawaiId !== null && $pegawaiId > 0) ? $pegawaiId : null;
        self::db()->query("UPDATE `bpi_kelompok_upa` SET `ketua_pegawai_id` = ?, `pembina_pegawai_id` = NULL, `updated_at` = NOW() WHERE `id` = ?", [$pid, $kelompokId]);
        if ($pid !== null) {
            // Keluarkan dari anggota kelompok yang sama agar tidak dobel
            self::db()->query("DELETE FROM `bpi_kelompok_upa_anggota` WHERE `kelompok_id` = ? AND `pegawai_id` = ?", [$kelompokId, $pid]);
        }
        return true;
    }

    public static function setPembinaUpa(int $kelompokId, ?int $pegawaiId): bool
    {
        return self::setKetuaUpa($kelompokId, $pegawaiId);
    }

    public static function addAnggotaUpa(int $kelompokId, int $pegawaiId): bool
    {
        self::init();
        if ($kelompokId <= 0 || $pegawaiId <= 0) {
            return false;
        }
        $k = self::db()->find("SELECT ketua_pegawai_id, pembina_pegawai_id FROM `bpi_kelompok_upa` WHERE `id` = ? LIMIT 1", [$kelompokId]);
        if (!$k) {
            return false;
        }
        if ((int)($k['ketua_pegawai_id'] ?? 0) === $pegawaiId) {
            self::db()->query("UPDATE `bpi_kelompok_upa` SET `ketua_pegawai_id` = NULL WHERE `id` = ?", [$kelompokId]);
        }
        if ((int)($k['pembina_pegawai_id'] ?? 0) === $pegawaiId) {
            self::db()->query("UPDATE `bpi_kelompok_upa` SET `pembina_pegawai_id` = NULL WHERE `id` = ?", [$kelompokId]);
        }
        self::db()->query("INSERT IGNORE INTO `bpi_kelompok_upa_anggota` (`kelompok_id`, `pegawai_id`) VALUES (?, ?)", [$kelompokId, $pegawaiId]);
        return true;
    }

    public static function removeAnggotaUpa(int $kelompokId, int $pegawaiId): bool
    {
        self::init();
        if ($kelompokId <= 0 || $pegawaiId <= 0) {
            return false;
        }
        self::db()->query("DELETE FROM `bpi_kelompok_upa_anggota` WHERE `kelompok_id` = ? AND `pegawai_id` = ?", [$kelompokId, $pegawaiId]);
        return true;
    }

    public static function moveAnggotaUpa(int $fromKelompokId, int $toKelompokId, int $pegawaiId): bool
    {
        self::init();
        if ($fromKelompokId > 0 && $fromKelompokId !== $toKelompokId) {
            self::removeAnggotaUpa($fromKelompokId, $pegawaiId);
        }
        return self::addAnggotaUpa($toKelompokId, $pegawaiId);
    }

    /* =========================================================================
       PERTEMUAN & ABSENSI BPI GURU (FILTER TANGGAL MULAI - SELESAI + PERSENTASE)
       ========================================================================= */

    /**
     * Simpan / Edit Pertemuan BPI sekaligus daftar hadir seluruh anggotanya
     */
    public static function savePertemuanAndAbsensi(array $data, ?int $userId = null): int
    {
        self::init();
        $id          = (int)($data['id'] ?? 0);
        $kelompokId  = (int)($data['kelompok_id'] ?? 0);
        $tanggal     = trim((string)($data['tanggal'] ?? date('Y-m-d')));
        $materi      = trim((string)($data['materi'] ?? '')) ?: null;
        $pemateri    = trim((string)($data['pemateri'] ?? '')) ?: null;
        $lokasi      = trim((string)($data['lokasi'] ?? '')) ?: null;
        $catatan     = trim((string)($data['catatan'] ?? '')) ?: null;
        $statusMap   = isset($data['absen_status']) && is_array($data['absen_status']) ? $data['absen_status'] : [];
        $catatanMap  = isset($data['absen_catatan']) && is_array($data['absen_catatan']) ? $data['absen_catatan'] : [];

        if ($kelompokId <= 0) {
            throw new InvalidArgumentException('Kelompok UPA wajib dipilih.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `bpi_pertemuan`
                SET `kelompok_id` = ?, `tanggal` = ?, `materi` = ?, `pemateri` = ?, `lokasi` = ?, `catatan` = ?, `updated_at` = NOW()
                WHERE `id` = ?
            ", [$kelompokId, $tanggal, $materi, $pemateri, $lokasi, $catatan, $id]);
            $pertemuanId = $id;
        } else {
            self::db()->query("
                INSERT INTO `bpi_pertemuan` (`kelompok_id`, `tanggal`, `materi`, `pemateri`, `lokasi`, `catatan`, `created_by`)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ", [$kelompokId, $tanggal, $materi, $pemateri, $lokasi, $catatan, $userId]);
            $pertemuanId = (int)self::db()->lastInsertId();
        }

        foreach ($statusMap as $rawPegId => $rawSt) {
            $pid = (int)$rawPegId;
            if ($pid <= 0) {
                continue;
            }
            $st = in_array((string)$rawSt, self::STATUS_ABSEN, true) ? (string)$rawSt : 'Alpa';
            $cat = trim((string)($catatanMap[$rawPegId] ?? ($catatanMap[$pid] ?? ''))) ?: null;
            self::db()->query("
                INSERT INTO `bpi_absensi` (`pertemuan_id`, `kelompok_id`, `pegawai_id`, `tanggal`, `status`, `catatan`, `updated_by`)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `kelompok_id` = VALUES(`kelompok_id`),
                    `tanggal` = VALUES(`tanggal`),
                    `status` = VALUES(`status`),
                    `catatan` = VALUES(`catatan`),
                    `updated_by` = VALUES(`updated_by`),
                    `updated_at` = NOW()
            ", [$pertemuanId, $kelompokId, $pid, $tanggal, $st, $cat, $userId]);
        }

        return $pertemuanId;
    }

    public static function deletePertemuan(int $pertemuanId): bool
    {
        self::init();
        if ($pertemuanId <= 0) {
            return false;
        }
        self::db()->query("DELETE FROM `bpi_absensi` WHERE `pertemuan_id` = ?", [$pertemuanId]);
        self::db()->query("DELETE FROM `bpi_pertemuan` WHERE `id` = ?", [$pertemuanId]);
        return true;
    }

    public static function getPertemuanDetail(int $pertemuanId): ?array
    {
        self::init();
        if ($pertemuanId <= 0) {
            return null;
        }
        $p = self::db()->find("SELECT * FROM `bpi_pertemuan` WHERE `id` = ? LIMIT 1", [$pertemuanId]);
        if (!$p) {
            return null;
        }
        $rows = self::db()->findAll("SELECT pegawai_id, status, catatan FROM `bpi_absensi` WHERE `pertemuan_id` = ?", [$pertemuanId]);
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['pegawai_id']] = [
                'status'  => (string)$r['status'],
                'catatan' => (string)($r['catatan'] ?? ''),
            ];
        }
        $p['absensi_map'] = $map;
        return $p;
    }

    /**
     * Ambil daftar pertemuan BPI dalam rentang tanggal mulai - tanggal selesai
     */
    public static function getPertemuanList(string $startDate, string $endDate, int $kelompokId = 0, string $unit = ''): array
    {
        self::init();
        $where = ['p.tanggal BETWEEN ? AND ?'];
        $params = [$startDate, $endDate];

        if ($kelompokId > 0) {
            $where[] = 'p.kelompok_id = ?';
            $params[] = $kelompokId;
        }
        if ($unit !== '') {
            $where[] = 'k.unit = ?';
            $params[] = $unit;
        }

        $rows = self::db()->findAll("
            SELECT p.*,
                   k.nama_kelompok, k.unit AS kelompok_unit, k.pembina_nama_manual,
                   kp.nama AS ketua_nama, kp.gelar AS ketua_gelar,
                   pb.nama AS pembina_nama, pb.gelar AS pembina_gelar,
                   COALESCE(a.total_tercatat, 0) AS total_tercatat,
                   COALESCE(a.hadir_cnt, 0) AS hadir_cnt,
                   COALESCE(a.izin_cnt, 0) AS izin_cnt,
                   COALESCE(a.sakit_cnt, 0) AS sakit_cnt,
                   COALESCE(a.alpa_cnt, 0) AS alpa_cnt
            FROM `bpi_pertemuan` p
            INNER JOIN `bpi_kelompok_upa` k ON k.id = p.kelompok_id
            LEFT JOIN `pegawai` kp ON kp.id = k.ketua_pegawai_id
            LEFT JOIN `pegawai` pb ON pb.id = k.pembina_pegawai_id
            LEFT JOIN (
                SELECT pertemuan_id,
                       COUNT(*) AS total_tercatat,
                       SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS hadir_cnt,
                       SUM(CASE WHEN status = 'Izin'  THEN 1 ELSE 0 END) AS izin_cnt,
                       SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS sakit_cnt,
                       SUM(CASE WHEN status = 'Alpa'  THEN 1 ELSE 0 END) AS alpa_cnt
                FROM `bpi_absensi`
                GROUP BY pertemuan_id
            ) a ON a.pertemuan_id = p.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.tanggal DESC, p.id DESC
        ", $params);

        // Ambil detail map per pertemuan untuk tombol Edit cepat
        $pertIds = array_map(static fn($r) => (int)$r['id'], $rows);
        $detByPert = [];
        if (!empty($pertIds)) {
            $ph = implode(',', array_fill(0, count($pertIds), '?'));
            $dRows = self::db()->findAll("SELECT pertemuan_id, pegawai_id, status, catatan FROM `bpi_absensi` WHERE `pertemuan_id` IN ({$ph})", $pertIds);
            foreach ($dRows as $dr) {
                $detByPert[(int)$dr['pertemuan_id']][(int)$dr['pegawai_id']] = [
                    'status'  => (string)$dr['status'],
                    'catatan' => (string)($dr['catatan'] ?? ''),
                ];
            }
        }

        foreach ($rows as &$r) {
            $tot = (int)$r['total_tercatat'];
            $hadir = (int)$r['hadir_cnt'];
            $r['persen_hadir'] = $tot > 0 ? round(($hadir / $tot) * 100, 1) : 0.0;
            $r['ketua_display'] = !empty($r['ketua_nama'])
                ? self::formatNamaLengkap((string)$r['ketua_nama'], $r['ketua_gelar'] ?? '')
                : (!empty($r['pembina_nama']) ? self::formatNamaLengkap((string)$r['pembina_nama'], $r['pembina_gelar'] ?? '') : '-');
            $r['pembina_display'] = trim((string)($r['pembina_nama_manual'] ?? '')) ?: '-';
            $r['absensi_map'] = $detByPert[(int)$r['id']] ?? [];
        }
        unset($r);
        return $rows;
    }

    /**
     * Rekap Absensi & Persentase Kehadiran per Guru/Pegawai dalam rentang Tanggal Mulai - Tanggal Selesai
     */
    public static function getRekapAbsensiPegawai(string $startDate, string $endDate, int $kelompokId = 0, string $unit = '', string $search = ''): array
    {
        self::init();
        $kelompokList = self::getKelompokUpaList();

        // Hitung jumlah pertemuan per kelompok pada rentang tanggal ini
        $pertWhere = ['tanggal BETWEEN ? AND ?'];
        $pertParams = [$startDate, $endDate];
        if ($kelompokId > 0) {
            $pertWhere[] = 'kelompok_id = ?';
            $pertParams[] = $kelompokId;
        }
        $pertCountsRaw = self::db()->findAll("
            SELECT kelompok_id, COUNT(*) AS cnt
            FROM `bpi_pertemuan`
            WHERE " . implode(' AND ', $pertWhere) . "
            GROUP BY kelompok_id
        ", $pertParams);
        $pertCountByKel = [];
        foreach ($pertCountsRaw as $pc) {
            $pertCountByKel[(int)$pc['kelompok_id']] = (int)$pc['cnt'];
        }

        // Ambil rekap absensi aktual dalam rentang tanggal
        $absWhere = ['a.tanggal BETWEEN ? AND ?'];
        $absParams = [$startDate, $endDate];
        if ($kelompokId > 0) {
            $absWhere[] = 'a.kelompok_id = ?';
            $absParams[] = $kelompokId;
        }
        $absRaw = self::db()->findAll("
            SELECT a.kelompok_id, a.pegawai_id,
                   COUNT(*) AS total_tercatat,
                   SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
                   SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) AS izin,
                   SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
                   SUM(CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END) AS alpa
            FROM `bpi_absensi` a
            WHERE " . implode(' AND ', $absWhere) . "
            GROUP BY a.kelompok_id, a.pegawai_id
        ", $absParams);
        $absMap = [];
        foreach ($absRaw as $ar) {
            $absMap[(int)$ar['kelompok_id'] . '_' . (int)$ar['pegawai_id']] = $ar;
        }

        $rows = [];
        $sumHadir = 0;
        $sumIzin = 0;
        $sumSakit = 0;
        $sumAlpa = 0;
        $sumTercatat = 0;
        $sumSesiWajib = 0;

        $qLow = strtolower(trim($search));
        foreach ($kelompokList as $kel) {
            $kid = (int)$kel['id'];
            if ($kelompokId > 0 && $kid !== $kelompokId) {
                continue;
            }
            if ($unit !== '' && strcasecmp((string)$kel['unit'], $unit) !== 0) {
                // Tetap cek apakah anggotanya ada di unit tersebut jika kelompok lintas unit
                $kelUnitMatch = false;
            } else {
                $kelUnitMatch = true;
            }

            $totSesiKel = $pertCountByKel[$kid] ?? 0;

            foreach ($kel['anggota'] as $ang) {
                $pid = (int)$ang['pegawai_id'];
                if (!$kelUnitMatch && stripos((string)$ang['unit_tugas'], $unit) === false) {
                    continue;
                }
                if ($qLow !== '') {
                    $hay = strtolower($ang['nama'] . ' ' . $ang['niy'] . ' ' . $ang['unit_tugas'] . ' ' . $kel['nama_kelompok'] . ' ' . $kel['ketua_display'] . ' ' . $kel['pembina_display']);
                    if (!str_contains($hay, $qLow)) {
                        continue;
                    }
                }

                $st = $absMap[$kid . '_' . $pid] ?? null;
                $hadir = (int)($st['hadir'] ?? 0);
                $izin  = (int)($st['izin'] ?? 0);
                $sakit = (int)($st['sakit'] ?? 0);
                $alpa  = (int)($st['alpa'] ?? 0);
                $tercatat = (int)($st['total_tercatat'] ?? 0);
                $denom = max($totSesiKel, $tercatat);
                $persen = $denom > 0 ? round(($hadir / $denom) * 100, 1) : 0.0;

                $sumHadir += $hadir;
                $sumIzin += $izin;
                $sumSakit += $sakit;
                $sumAlpa += $alpa;
                $sumTercatat += $tercatat;
                $sumSesiWajib += $denom;

                $rows[] = [
                    'kelompok_id'     => $kid,
                    'nama_kelompok'   => $kel['nama_kelompok'],
                    'ketua_display'   => $kel['ketua_display'],
                    'pembina_display' => $kel['pembina_display'],
                    'kelompok_unit'   => $kel['unit'] ?: 'Lintas Unit',
                    'pegawai_id'      => $pid,
                    'nama'            => $ang['nama'],
                    'niy'             => $ang['niy'],
                    'unit_tugas'      => $ang['unit_tugas'],
                    'jabatan'         => $ang['jabatan'],
                    'total_pertemuan' => $denom,
                    'tercatat'        => $tercatat,
                    'hadir'           => $hadir,
                    'izin'            => $izin,
                    'sakit'           => $sakit,
                    'alpa'            => $alpa,
                    'persen_hadir'    => $persen,
                ];
            }
        }

        // Urutkan berdasarkan persentase kehadiran tertinggi lalu nama
        usort($rows, static function ($a, $b) {
            if ($b['persen_hadir'] !== $a['persen_hadir']) {
                return $b['persen_hadir'] <=> $a['persen_hadir'];
            }
            return strcmp($a['nama'], $b['nama']);
        });

        $overallPersen = $sumSesiWajib > 0 ? round(($sumHadir / $sumSesiWajib) * 100, 1) : 0.0;

        return [
            'rows'    => $rows,
            'summary' => [
                'total_peserta'  => count($rows),
                'hadir'          => $sumHadir,
                'izin'           => $sumIzin,
                'sakit'          => $sumSakit,
                'alpa'           => $sumAlpa,
                'total_tercatat' => $sumTercatat,
                'total_sesi_all' => $sumSesiWajib,
                'persen_hadir'   => $overallPersen,
            ],
        ];
    }

    /**
     * Ringkasan analitik Dashboard BPI Guru berdasarkan rentang tanggal mulai - selesai
     */
    public static function getDashboardData(string $startDate, string $endDate, string $unit = ''): array
    {
        self::init();
        $kelompokList = self::getKelompokUpaList();
        $pegawaiAll = self::getPegawaiList();
        $pertemuanList = self::getPertemuanList($startDate, $endDate, 0, $unit);
        $rekap = self::getRekapAbsensiPegawai($startDate, $endDate, 0, $unit, '');

        // Hitung anggota unik yang sudah masuk UPA vs belum
        $assignedIds = [];
        foreach ($kelompokList as $k) {
            if (!empty($k['ketua_pegawai_id'])) {
                $assignedIds[(int)$k['ketua_pegawai_id']] = true;
            }
            foreach ($k['anggota'] as $a) {
                $assignedIds[(int)$a['pegawai_id']] = true;
            }
        }
        $totalPegawai = count($pegawaiAll);
        $totalMasukUpa = count($assignedIds);
        $belumMasukUpa = max(0, $totalPegawai - $totalMasukUpa);

        // Statistik per Kelompok UPA pada periode ini
        $perKelMap = [];
        foreach ($kelompokList as $k) {
            if ($unit !== '' && strcasecmp((string)$k['unit'], $unit) !== 0) {
                continue;
            }
            $kid = (int)$k['id'];
            $perKelMap[$kid] = [
                'id'              => $kid,
                'nama_kelompok'   => $k['nama_kelompok'],
                'unit'            => $k['unit'] ?: 'Lintas Unit',
                'ketua_display'   => $k['ketua_display'],
                'pembina_display' => $k['pembina_display'],
                'jadwal'          => trim(($k['jadwal_hari'] ? $k['jadwal_hari'] . ' ' : '') . ($k['jadwal_waktu'] ?? '')),
                'jumlah_anggota'  => $k['jumlah_anggota'],
                'total_pertemuan' => 0,
                'hadir'           => 0,
                'izin'            => 0,
                'sakit'           => 0,
                'alpa'            => 0,
                'total_tercatat'  => 0,
                'persen_hadir'    => 0.0,
            ];
        }
        foreach ($pertemuanList as $pt) {
            $kid = (int)$pt['kelompok_id'];
            if (!isset($perKelMap[$kid])) {
                continue;
            }
            $perKelMap[$kid]['total_pertemuan']++;
            $perKelMap[$kid]['hadir'] += (int)$pt['hadir_cnt'];
            $perKelMap[$kid]['izin']  += (int)$pt['izin_cnt'];
            $perKelMap[$kid]['sakit'] += (int)$pt['sakit_cnt'];
            $perKelMap[$kid]['alpa']  += (int)$pt['alpa_cnt'];
            $perKelMap[$kid]['total_tercatat'] += (int)$pt['total_tercatat'];
        }
        foreach ($perKelMap as &$pk) {
            $denom = max($pk['total_tercatat'], $pk['total_pertemuan'] * max(1, $pk['jumlah_anggota']));
            if ($pk['total_pertemuan'] === 0 && $pk['total_tercatat'] === 0) {
                $pk['persen_hadir'] = 0.0;
            } else {
                $pk['persen_hadir'] = $denom > 0 ? round(($pk['hadir'] / $denom) * 100, 1) : 0.0;
            }
        }
        unset($pk);

        $perKelompok = array_values($perKelMap);
        usort($perKelompok, static fn($a, $b) => $b['persen_hadir'] <=> $a['persen_hadir']);

        return [
            'total_kelompok'    => count($perKelompok),
            'total_pegawai'     => $totalPegawai,
            'total_masuk_upa'   => $totalMasukUpa,
            'belum_masuk_upa'   => $belumMasukUpa,
            'total_pertemuan'   => count($pertemuanList),
            'summary_absen'     => $rekap['summary'],
            'per_kelompok'      => $perKelompok,
            'recent_pertemuan'  => array_slice($pertemuanList, 0, 8),
        ];
    }
}
