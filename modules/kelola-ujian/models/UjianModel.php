<?php
/**
 * UjianModel - Model Modul Kelola Ujian (Ujian Sekolah, Ujian Qur'an, STS/SAS, CBT & Link Ujian)
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur Utama:
 * 1. Grup Ujian (Ujian Sekolah, Ujian Qur'an, STS/UTS, SAS/UAS, Tryout, Lainnya)
 * 2. Buat & Kelola Ujian di dalam Grup (Bank Soal CBT atau Link Ujian Langsung, Token Ujian, Jadwal & Durasi)
 * 3. Khusus Ujian Qur'an: Penunjukan Multi-Penilai (Pegawai/Guru) -> otomatis muncul tombol Menilai di akun Penilai (Web & Mobile)
 * 4. Peserta Ujian Otomatis dari Data Siswa per Kelas + Reset Password, Reset Login/Sesi, Cetak Kartu Peserta
 * 5. Portal Login & Pengerjaan Ujian Siswa (/ujian/{kode}) dengan validasi NIS/Username + Password + Token
 * 6. Penilaian & Rekap Nilai (Otomatis PG, Esai, Penilaian Qur'an: Kelancaran/Tajwid/Fashahah, Export Excel)
 */

class UjianModel
{
    private static bool $initialized = false;

    public const KATEGORI_LIST = [
        'Ujian Sekolah',
        'Ujian Qur\'an',
        'STS / UTS',
        'SAS / UAS',
        'Tryout / Latihan',
        'Lainnya',
    ];

    public const MODE_LIST = [
        'cbt'   => 'Bank Soal Online (CBT Portal BIP)',
        'link'  => 'Link Ujian Langsung (Google Form / CBT Eksternal)',
        'quran' => 'Penilaian Ujian Qur\'an (Oleh Guru Penilai)',
    ];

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
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_ujian', 'v1')) {
            $needsSchema = false;
        }

        if ($needsSchema) {
            $pdo = self::db()->getConnection();

            // 1. Grup Ujian
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_grup` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_grup` VARCHAR(160) NOT NULL,
                    `kategori` VARCHAR(60) NOT NULL DEFAULT 'Ujian Sekolah',
                    `unit` VARCHAR(60) NOT NULL DEFAULT 'Semua Unit',
                    `tahun_akademik_id` INT(11) DEFAULT NULL,
                    `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                    `tanggal_mulai` DATE DEFAULT NULL,
                    `tanggal_selesai` DATE DEFAULT NULL,
                    `deskripsi` TEXT DEFAULT NULL,
                    `status` ENUM('Aktif','Draft','Selesai') NOT NULL DEFAULT 'Aktif',
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_ug_kat_unit` (`kategori`, `unit`, `status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 2. Sesi / Item Ujian di dalam Grup
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_sesi` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `grup_id` INT(11) NOT NULL,
                    `kode_ujian` VARCHAR(40) NOT NULL,
                    `judul` VARCHAR(180) NOT NULL,
                    `mata_pelajaran` VARCHAR(120) DEFAULT NULL,
                    `mode_ujian` ENUM('cbt','link','quran') NOT NULL DEFAULT 'cbt',
                    `link_eksternal` VARCHAR(500) DEFAULT NULL,
                    `target_kelas_json` TEXT DEFAULT NULL,
                    `tanggal_ujian` DATE DEFAULT NULL,
                    `waktu_mulai` TIME DEFAULT NULL,
                    `waktu_selesai` TIME DEFAULT NULL,
                    `durasi_menit` INT(11) NOT NULL DEFAULT 60,
                    `token_ujian` VARCHAR(16) NOT NULL,
                    `wajib_token` TINYINT(1) NOT NULL DEFAULT 1,
                    `acak_soal` TINYINT(1) NOT NULL DEFAULT 0,
                    `tampilkan_nilai` TINYINT(1) NOT NULL DEFAULT 1,
                    `kkm` DECIMAL(5,2) NOT NULL DEFAULT 75.00,
                    `materi_quran` VARCHAR(255) DEFAULT NULL,
                    `status` ENUM('Aktif','Draft','Selesai') NOT NULL DEFAULT 'Aktif',
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_us_kode` (`kode_ujian`),
                    KEY `idx_us_grup` (`grup_id`, `status`),
                    KEY `idx_us_mode` (`mode_ujian`, `status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 3. Penilai Khusus Ujian Qur'an (Multi-Penilai per Sesi Ujian)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_penilai` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `ujian_id` INT(11) NOT NULL,
                    `pegawai_id` INT(11) NOT NULL,
                    `peran` VARCHAR(60) NOT NULL DEFAULT 'Penguji',
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_up_ujian_peg` (`ujian_id`, `pegawai_id`),
                    KEY `idx_up_peg` (`pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 4. Bank Soal Ujian (Mode CBT Built-in)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_soal` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `ujian_id` INT(11) NOT NULL,
                    `nomor_urut` INT(11) NOT NULL DEFAULT 1,
                    `tipe` ENUM('pg','esai') NOT NULL DEFAULT 'pg',
                    `pertanyaan` TEXT NOT NULL,
                    `opsi_a` TEXT DEFAULT NULL,
                    `opsi_b` TEXT DEFAULT NULL,
                    `opsi_c` TEXT DEFAULT NULL,
                    `opsi_d` TEXT DEFAULT NULL,
                    `opsi_e` TEXT DEFAULT NULL,
                    `kunci_jawaban` VARCHAR(10) DEFAULT NULL,
                    `bobot` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_usoal_ujian` (`ujian_id`, `nomor_urut`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 5. Peserta Ujian (Akun Login Siswa, Password, Reset Login, Status Pengerjaan)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_peserta` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `ujian_id` INT(11) NOT NULL,
                    `siswa_id` INT(11) NOT NULL,
                    `username` VARCHAR(60) NOT NULL,
                    `password_plain` VARCHAR(60) NOT NULL,
                    `password_hash` VARCHAR(255) NOT NULL,
                    `session_token` VARCHAR(64) DEFAULT NULL,
                    `status_ujian` ENUM('Belum Mulai','Sedang Mengerjakan','Selesai') NOT NULL DEFAULT 'Belum Mulai',
                    `mulai_at` DATETIME DEFAULT NULL,
                    `selesai_at` DATETIME DEFAULT NULL,
                    `login_count` INT(11) NOT NULL DEFAULT 0,
                    `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
                    `last_activity_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_upes_ujian_siswa` (`ujian_id`, `siswa_id`),
                    KEY `idx_upes_user` (`ujian_id`, `username`),
                    KEY `idx_upes_status` (`ujian_id`, `status_ujian`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 6. Jawaban Siswa (Mode CBT)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_jawaban` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `ujian_id` INT(11) NOT NULL,
                    `peserta_id` INT(11) NOT NULL,
                    `soal_id` INT(11) NOT NULL,
                    `jawaban` TEXT DEFAULT NULL,
                    `is_benar` TINYINT(1) DEFAULT NULL,
                    `skor_soal` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_uj_pes_soal` (`peserta_id`, `soal_id`),
                    KEY `idx_uj_ujian` (`ujian_id`, `peserta_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 7. Nilai Ujian (CBT, Link/Manual, dan Ujian Qur'an)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ujian_nilai` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `ujian_id` INT(11) NOT NULL,
                    `siswa_id` INT(11) NOT NULL,
                    `peserta_id` INT(11) DEFAULT NULL,
                    `nilai_pg` DECIMAL(6,2) DEFAULT NULL,
                    `nilai_esai` DECIMAL(6,2) DEFAULT NULL,
                    `quran_materi` VARCHAR(180) DEFAULT NULL,
                    `quran_kelancaran` DECIMAL(6,2) DEFAULT NULL,
                    `quran_tajwid` DECIMAL(6,2) DEFAULT NULL,
                    `quran_fashahah` DECIMAL(6,2) DEFAULT NULL,
                    `nilai_akhir` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                    `predikat` VARCHAR(30) DEFAULT NULL,
                    `status_kelulusan` ENUM('Lulus','Mengulang','Belum Dinilai') NOT NULL DEFAULT 'Belum Dinilai',
                    `catatan` TEXT DEFAULT NULL,
                    `penilai_pegawai_id` INT(11) DEFAULT NULL,
                    `penilai_nama` VARCHAR(150) DEFAULT NULL,
                    `dinilai_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_un_ujian_siswa` (`ujian_id`, `siswa_id`),
                    KEY `idx_un_ujian` (`ujian_id`),
                    KEY `idx_un_penilai` (`penilai_pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_ujian', 'v1');
            }
        }

        self::ensureModuleAndPermissions();
    }

    /**
     * Pastikan izin RBAC Kelola Ujian tersedia lengkap & terikat ke modul `kelola-ujian`
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_ujian_rbac', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $mod = self::db()->find("SELECT id FROM `modules` WHERE `slug` = 'kelola-ujian' LIMIT 1");
            $desc = 'Manajemen Grup Ujian (Ujian Sekolah, Ujian Qur\'an, STS/SAS), Link Ujian & Token Login Siswa, Reset Password, Penunjukan Penilai Qur\'an, serta Rekap Nilai.';
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" /></svg>';

            if (!$mod) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola Ujian', 'kelola-ujian', ?, 'Akademik', ?, '#4f46e5', '/kelola-ujian', 14, 1, NOW(), NOW())
                ", [$desc, $iconSvg]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$mod['id'];
                self::db()->query("UPDATE `modules` SET `description` = ?, `is_active` = 1, `updated_at` = NOW() WHERE `id` = ?", [$desc, $modId]);
            }

            $perms = [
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

            $adminRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('super_admin','super-admin','admin','operator')")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($adminRoles as $rid) {
                foreach ($permIds as $pid) {
                    $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)")->execute([(int)$rid, (int)$pid]);
                }
            }

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_ujian_rbac', 'v1');
            }
        } catch (Throwable $e) {
            error_log('UjianModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    public static function generateToken(int $len = 6): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < $len; $i++) {
            $out .= $chars[random_int(0, $max)];
        }
        return $out;
    }

    public static function generateKodeUjian(string $judul = ''): string
    {
        $slug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', $judul));
        $prefix = substr($slug !== '' ? $slug : 'UJN', 0, 5);
        return $prefix . '-' . self::generateToken(5);
    }

    public static function hitungPredikat(float $nilai, bool $isQuran = false): string
    {
        if ($isQuran) {
            if ($nilai >= 90) return 'Mumtaz (A)';
            if ($nilai >= 80) return 'Jayyid Jiddan (B)';
            if ($nilai >= 70) return 'Jayyid (C)';
            return 'Maqbul / Perlu Bimbingan (D)';
        }
        if ($nilai >= 85) return 'A (Sangat Baik)';
        if ($nilai >= 75) return 'B (Baik)';
        if ($nilai >= 65) return 'C (Cukup)';
        return 'D (Perlu Bimbingan)';
    }

    /* =========================================================================
       MASTER OPTIONS (UNIT, KELAS, PEGAWAI, TAHUN AKADEMIK)
       ========================================================================= */

    public static function normalizeUnitLabel(?string $raw): string
    {
        $u = strtoupper(trim((string)$raw));
        if ($u === '' || $u === 'SEMUA UNIT' || $u === 'ALL') {
            return 'Semua Unit';
        }
        if (str_contains($u, 'PAUD') || str_contains($u, 'TK') || str_contains($u, 'KB') || str_contains($u, 'RA')) {
            return 'PAUD';
        }
        if (preg_match('/\bSMA\b|^SMA/i', $u)) {
            return 'SMA';
        }
        if (preg_match('/\bSMP\b|^SMP/i', $u)) {
            return 'SMP';
        }
        if (preg_match('/\bSD\b|^SD/i', $u)) {
            return 'SD';
        }
        return trim((string)$raw);
    }

    public static function detectKelasJenjang(?string $rawJenjang, string $namaKelas): string
    {
        $kl = strtoupper(trim($namaKelas));
        // Deteksi pasti dari pola nama kelas terlebih dahulu (agar TKA/TKB tidak pernah nyasar ke SD)
        if ($kl !== '') {
            if (preg_match('/^(TK|TKA|TKB|KB|PAUD|PG|PLAYGROUP|RA)\b/i', $kl)) {
                return 'PAUD';
            }
            if (preg_match('/^(10|11|12|X|XI|XII)\b/i', $kl)) {
                return 'SMA';
            }
            if (preg_match('/^(7|8|9|VII|VIII|IX)\b/i', $kl)) {
                return 'SMP';
            }
            if (preg_match('/^(1|2|3|4|5|6|I|II|III|IV|V|VI)\b/i', $kl)) {
                return 'SD';
            }
        }
        $norm = self::normalizeUnitLabel($rawJenjang);
        return $norm === 'Semua Unit' ? 'SD' : $norm;
    }

    public static function getUnitOptions(): array
    {
        $all = ['Semua Unit', 'PAUD', 'SD', 'SMP', 'SMA'];
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $allowed = array_values(array_unique(array_filter(
                array_map(static fn($j) => self::normalizeUnitLabel((string)$j), Auth::getAllowedJenjang()),
                static fn($v) => $v !== '' && $v !== 'Semua Unit'
            )));
            if (!empty($allowed)) {
                return count($allowed) === 1 ? $allowed : array_merge(['Semua Unit'], $allowed);
            }
        }
        return $all;
    }

    public static function getActiveTahunAkademik(): ?array
    {
        try {
            $row = self::db()->find("SELECT id, nama_tahun, is_active FROM `tahun_akademik` WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
            if (!$row) {
                $row = self::db()->find("SELECT id, nama_tahun, is_active FROM `tahun_akademik` ORDER BY id DESC LIMIT 1");
            }
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getTahunAkademikList(): array
    {
        $active = self::getActiveTahunAkademik();
        return $active ? [$active] : [];
    }

    public static function getKelasList(?string $unit = null): array
    {
        $merged = [];
        try {
            $rows = self::db()->findAll("
                SELECT TRIM(kelas) AS nama_kelas, COALESCE(TRIM(jenjang), '') AS raw_jenjang, COUNT(*) AS jumlah_siswa
                FROM `siswa`
                WHERE is_active = 1 AND kelas IS NOT NULL AND TRIM(kelas) <> ''
                GROUP BY TRIM(kelas), COALESCE(TRIM(jenjang), '')
            ");
            foreach ($rows as $r) {
                $nama = trim((string)($r['nama_kelas'] ?? ''));
                if ($nama === '') continue;
                $jen = self::detectKelasJenjang((string)($r['raw_jenjang'] ?? ''), $nama);
                $key = strtoupper($jen . '||' . $nama);
                if (!isset($merged[$key])) {
                    $merged[$key] = [
                        'nama_kelas'   => $nama,
                        'jenjang'      => $jen,
                        'jumlah_siswa' => 0,
                    ];
                }
                $merged[$key]['jumlah_siswa'] += (int)($r['jumlah_siswa'] ?? 0);
            }
        } catch (Throwable $e) {}

        if (empty($merged)) {
            try {
                $kRows = self::db()->findAll("SELECT nama_kelas FROM `kelas` WHERE is_active = 1 ORDER BY nama_kelas ASC");
                foreach ($kRows as $kr) {
                    $nama = trim((string)($kr['nama_kelas'] ?? ''));
                    if ($nama === '') continue;
                    $jen = self::detectKelasJenjang('', $nama);
                    $key = strtoupper($jen . '||' . $nama);
                    $merged[$key] = ['nama_kelas' => $nama, 'jenjang' => $jen, 'jumlah_siswa' => 0];
                }
            } catch (Throwable $e) {}
        }

        $classes = array_values($merged);

        // Terapkan filter RBAC jenjang user jika dibatasi
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $allowed = array_map(static fn($j) => strtoupper(self::normalizeUnitLabel((string)$j)), Auth::getAllowedJenjang());
            if (!empty($allowed)) {
                $classes = array_values(array_filter($classes, static fn($c) => in_array(strtoupper($c['jenjang']), $allowed, true)));
            }
        }

        // Terapkan filter unit eksplisit bila diminta
        if ($unit && self::normalizeUnitLabel($unit) !== 'Semua Unit') {
            $targetUnit = strtoupper(self::normalizeUnitLabel($unit));
            $classes = array_values(array_filter($classes, static fn($c) => strtoupper($c['jenjang']) === $targetUnit));
        }

        $orderMap = ['PAUD' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
        usort($classes, static function ($a, $b) use ($orderMap) {
            $oa = $orderMap[strtoupper($a['jenjang'])] ?? 99;
            $ob = $orderMap[strtoupper($b['jenjang'])] ?? 99;
            if ($oa !== $ob) return $oa <=> $ob;
            return strnatcasecmp($a['nama_kelas'], $b['nama_kelas']);
        });

        return $classes;
    }

    public static function getPegawaiOptions(): array
    {
        try {
            $rows = self::db()->findAll("
                SELECT id, nama, gelar, niy,
                       COALESCE(NULLIF(TRIM(unit_tugas), ''), 'Yayasan') AS unit_tugas,
                       COALESCE(NULLIF(TRIM(jabatan), ''), 'Guru') AS jabatan
                FROM `pegawai`
                WHERE is_active = 1
                ORDER BY nama ASC
            ");
            foreach ($rows as &$r) {
                $n = trim((string)$r['nama']);
                $g = trim((string)($r['gelar'] ?? ''));
                $r['nama_tampil'] = ($g !== '' && stripos($n, $g) === false) ? ($n . ', ' . $g) : $n;
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function resolveLoggedInPegawaiId(): int
    {
        if (!class_exists('Auth') || !Auth::check()) {
            return 0;
        }
        try {
            $peg = Auth::findLinkedPegawai(Auth::user());
            return (int)($peg['id'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    /* =========================================================================
       GRUP UJIAN CRUD
       ========================================================================= */

    public static function getGrupList(array $filters = []): array
    {
        self::init();
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['kategori'])) {
            $where[] = "g.kategori = ?";
            $params[] = trim((string)$filters['kategori']);
        }
        if (!empty($filters['unit']) && $filters['unit'] !== 'Semua Unit') {
            $where[] = "(g.unit = ? OR g.unit = 'Semua Unit')";
            $params[] = trim((string)$filters['unit']);
        }
        if (!empty($filters['status'])) {
            $where[] = "g.status = ?";
            $params[] = trim((string)$filters['status']);
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string)$filters['q']) . '%';
            $where[] = "(g.nama_grup LIKE ? OR g.kategori LIKE ? OR g.deskripsi LIKE ?)";
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        // Scope jenjang admin unit
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $allowed = Auth::getAllowedJenjang();
            if (!empty($allowed)) {
                $ph = implode(',', array_fill(0, count($allowed), '?'));
                $where[] = "(g.unit IN ({$ph}) OR g.unit = 'Semua Unit')";
                $params = array_merge($params, $allowed);
            }
        }

        $wSql = implode(' AND ', $where);
        return self::db()->findAll("
            SELECT g.*,
                   ta.nama_tahun,
                   (SELECT COUNT(*) FROM `ujian_sesi` us WHERE us.grup_id = g.id) AS total_ujian,
                   (SELECT COUNT(*) FROM `ujian_sesi` us WHERE us.grup_id = g.id AND us.status = 'Aktif') AS ujian_aktif,
                   (SELECT COUNT(*) FROM `ujian_peserta` up INNER JOIN `ujian_sesi` us ON us.id = up.ujian_id WHERE us.grup_id = g.id) AS total_peserta,
                   (SELECT COUNT(*) FROM `ujian_nilai` un INNER JOIN `ujian_sesi` us ON us.id = un.ujian_id WHERE us.grup_id = g.id AND un.status_kelulusan <> 'Belum Dinilai') AS total_dinilai
            FROM `ujian_grup` g
            LEFT JOIN `tahun_akademik` ta ON ta.id = g.tahun_akademik_id
            WHERE {$wSql}
            ORDER BY FIELD(g.status, 'Aktif', 'Draft', 'Selesai'), g.id DESC
        ", $params);
    }

    public static function saveGrup(array $data, ?int $userId = null): int
    {
        self::init();
        $id       = (int)($data['id'] ?? 0);
        $nama     = trim((string)($data['nama_grup'] ?? ''));
        $kategori = trim((string)($data['kategori'] ?? 'Ujian Sekolah'));
        $unit     = trim((string)($data['unit'] ?? 'Semua Unit')) ?: 'Semua Unit';
        $activeTa = self::getActiveTahunAkademik();
        $taId     = !empty($data['tahun_akademik_id'])
            ? (int)$data['tahun_akademik_id']
            : (!empty($activeTa['id']) ? (int)$activeTa['id'] : null);

        $namaTahun = '';
        if ($taId) {
            try {
                $taRow = self::db()->find("SELECT nama_tahun FROM `tahun_akademik` WHERE id = ? LIMIT 1", [$taId]);
                $namaTahun = (string)($taRow['nama_tahun'] ?? '');
            } catch (Throwable $e) {}
        }
        $semester = (stripos($namaTahun, 'genap') !== false) ? 'Genap' : 'Ganjil';
        $tglMulai = !empty($data['tanggal_mulai']) ? trim((string)$data['tanggal_mulai']) : null;
        $tglSel   = !empty($data['tanggal_selesai']) ? trim((string)$data['tanggal_selesai']) : null;
        $desk     = trim((string)($data['deskripsi'] ?? '')) ?: null;
        $status   = in_array($data['status'] ?? 'Aktif', ['Aktif', 'Draft', 'Selesai'], true) ? $data['status'] : 'Aktif';

        if ($nama === '') {
            throw new Exception('Nama Grup Ujian wajib diisi.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `ujian_grup`
                SET `nama_grup` = ?, `kategori` = ?, `unit` = ?, `tahun_akademik_id` = ?, `semester` = ?,
                    `tanggal_mulai` = ?, `tanggal_selesai` = ?, `deskripsi` = ?, `status` = ?
                WHERE `id` = ?
            ", [$nama, $kategori, $unit, $taId, $semester, $tglMulai, $tglSel, $desk, $status, $id]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `ujian_grup`
            (`nama_grup`, `kategori`, `unit`, `tahun_akademik_id`, `semester`, `tanggal_mulai`, `tanggal_selesai`, `deskripsi`, `status`, `created_by`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [$nama, $kategori, $unit, $taId, $semester, $tglMulai, $tglSel, $desk, $status, $userId]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteGrup(int $grupId): void
    {
        self::init();
        if ($grupId <= 0) return;
        $sesiIds = self::db()->findAll("SELECT id FROM `ujian_sesi` WHERE `grup_id` = ?", [$grupId]);
        foreach ($sesiIds as $s) {
            self::deleteUjian((int)$s['id']);
        }
        self::db()->query("DELETE FROM `ujian_grup` WHERE `id` = ?", [$grupId]);
    }

    /* =========================================================================
       SESI UJIAN, PENILAI QUR'AN, & SYNC PESERTA OTOMATIS
       ========================================================================= */

    public static function getUjianList(array $filters = []): array
    {
        self::init();
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['grup_id'])) {
            $where[] = "u.grup_id = ?";
            $params[] = (int)$filters['grup_id'];
        }
        if (!empty($filters['mode_ujian'])) {
            $where[] = "u.mode_ujian = ?";
            $params[] = trim((string)$filters['mode_ujian']);
        }
        if (!empty($filters['kategori'])) {
            $where[] = "g.kategori = ?";
            $params[] = trim((string)$filters['kategori']);
        }
        if (!empty($filters['status'])) {
            $where[] = "u.status = ?";
            $params[] = trim((string)$filters['status']);
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string)$filters['q']) . '%';
            $where[] = "(u.judul LIKE ? OR u.mata_pelajaran LIKE ? OR u.kode_ujian LIKE ? OR g.nama_grup LIKE ?)";
            $params[] = $q; $params[] = $q; $params[] = $q; $params[] = $q;
        }
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $allowed = Auth::getAllowedJenjang();
            if (!empty($allowed)) {
                $ph = implode(',', array_fill(0, count($allowed), '?'));
                $where[] = "(g.unit IN ({$ph}) OR g.unit = 'Semua Unit')";
                $params = array_merge($params, $allowed);
            }
        }

        $wSql = implode(' AND ', $where);
        $rows = self::db()->findAll("
            SELECT u.*,
                   g.nama_grup, g.kategori AS grup_kategori, g.unit AS grup_unit, g.semester,
                   (SELECT COUNT(*) FROM `ujian_soal` so WHERE so.ujian_id = u.id) AS total_soal,
                   (SELECT COUNT(*) FROM `ujian_peserta` up WHERE up.ujian_id = u.id) AS total_peserta,
                   (SELECT COUNT(*) FROM `ujian_peserta` up WHERE up.ujian_id = u.id AND up.status_ujian = 'Selesai') AS peserta_selesai,
                   (SELECT COUNT(*) FROM `ujian_nilai` un WHERE un.ujian_id = u.id AND un.status_kelulusan <> 'Belum Dinilai') AS total_dinilai,
                   (SELECT COALESCE(ROUND(AVG(un.nilai_akhir), 1), 0) FROM `ujian_nilai` un WHERE un.ujian_id = u.id AND un.status_kelulusan <> 'Belum Dinilai') AS rata_nilai
            FROM `ujian_sesi` u
            INNER JOIN `ujian_grup` g ON g.id = u.grup_id
            WHERE {$wSql}
            ORDER BY FIELD(u.status, 'Aktif', 'Draft', 'Selesai'), u.id DESC
        ", $params);

        // Attach penilai list
        if (!empty($rows)) {
            $ids = array_column($rows, 'id');
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $penRows = self::db()->findAll("
                SELECT up.ujian_id, up.pegawai_id, p.nama, p.gelar
                FROM `ujian_penilai` up
                INNER JOIN `pegawai` p ON p.id = up.pegawai_id
                WHERE up.ujian_id IN ({$ph})
                ORDER BY p.nama ASC
            ", $ids);
            $byUjian = [];
            foreach ($penRows as $pr) {
                $n = trim((string)$pr['nama']);
                $g = trim((string)($pr['gelar'] ?? ''));
                $byUjian[(int)$pr['ujian_id']][] = [
                    'pegawai_id' => (int)$pr['pegawai_id'],
                    'nama'       => ($g !== '' && stripos($n, $g) === false) ? ($n . ', ' . $g) : $n,
                ];
            }
            foreach ($rows as &$r) {
                $r['penilai_list'] = $byUjian[(int)$r['id']] ?? [];
                $r['target_kelas'] = json_decode((string)($r['target_kelas_json'] ?? '[]'), true) ?: [];
            }
            unset($r);
        }

        return $rows;
    }

    public static function getUjianById(int $ujianId): ?array
    {
        self::init();
        $row = self::db()->find("
            SELECT u.*, g.nama_grup, g.kategori AS grup_kategori, g.unit AS grup_unit, g.semester
            FROM `ujian_sesi` u
            INNER JOIN `ujian_grup` g ON g.id = u.grup_id
            WHERE u.id = ?
            LIMIT 1
        ", [$ujianId]);
        if (!$row) return null;

        $row['target_kelas'] = json_decode((string)($row['target_kelas_json'] ?? '[]'), true) ?: [];
        $penRows = self::db()->findAll("
            SELECT up.pegawai_id, p.nama, p.gelar, p.jabatan
            FROM `ujian_penilai` up
            INNER JOIN `pegawai` p ON p.id = up.pegawai_id
            WHERE up.ujian_id = ?
            ORDER BY p.nama ASC
        ", [$ujianId]);
        $row['penilai_list'] = [];
        $row['penilai_ids']  = [];
        foreach ($penRows as $pr) {
            $n = trim((string)$pr['nama']);
            $g = trim((string)($pr['gelar'] ?? ''));
            $row['penilai_ids'][] = (int)$pr['pegawai_id'];
            $row['penilai_list'][] = [
                'pegawai_id' => (int)$pr['pegawai_id'],
                'nama'       => ($g !== '' && stripos($n, $g) === false) ? ($n . ', ' . $g) : $n,
                'jabatan'    => (string)($pr['jabatan'] ?? 'Guru'),
            ];
        }
        return $row;
    }

    public static function getUjianByKode(string $kode): ?array
    {
        self::init();
        $clean = trim($kode);
        if ($clean === '') return null;
        $row = self::db()->find("SELECT id FROM `ujian_sesi` WHERE UPPER(kode_ujian) = UPPER(?) LIMIT 1", [$clean]);
        return $row ? self::getUjianById((int)$row['id']) : null;
    }

    /**
     * Buat atau Edit Ujian (Wajib di dalam Grup Ujian) + sinkronisasi penilai Qur'an + sinkronisasi peserta siswa
     */
    public static function saveUjian(array $data, ?int $userId = null): int
    {
        self::init();
        $id      = (int)($data['id'] ?? 0);
        $grupId  = (int)($data['grup_id'] ?? 0);
        $judul   = trim((string)($data['judul'] ?? ''));
        $mapel   = trim((string)($data['mata_pelajaran'] ?? ''));
        $mode    = trim((string)($data['mode_ujian'] ?? 'cbt'));
        $linkEks = trim((string)($data['link_eksternal'] ?? '')) ?: null;
        $tgl     = !empty($data['tanggal_ujian']) ? trim((string)$data['tanggal_ujian']) : date('Y-m-d');
        $wMulai  = !empty($data['waktu_mulai']) ? trim((string)$data['waktu_mulai']) : '07:30';
        $wSel    = !empty($data['waktu_selesai']) ? trim((string)$data['waktu_selesai']) : '12:00';
        $durasi  = max(5, min(480, (int)($data['durasi_menit'] ?? 60)));
        $wajibTk = !empty($data['wajib_token']) ? 1 : 0;
        $acak    = !empty($data['acak_soal']) ? 1 : 0;
        $tampNil = !empty($data['tampilkan_nilai']) ? 1 : 0;
        $kkm     = max(0, min(100, (float)($data['kkm'] ?? 75)));
        $matQur  = trim((string)($data['materi_quran'] ?? '')) ?: null;
        $status  = in_array($data['status'] ?? 'Aktif', ['Aktif', 'Draft', 'Selesai'], true) ? $data['status'] : 'Aktif';

        if ($grupId <= 0) {
            throw new Exception('Pilih Grup Ujian terlebih dahulu (buat Grup Ujian jika belum ada).');
        }
        $grup = self::db()->find("SELECT * FROM `ujian_grup` WHERE `id` = ? LIMIT 1", [$grupId]);
        if (!$grup) {
            throw new Exception('Grup Ujian tidak ditemukan.');
        }
        if ($judul === '') {
            throw new Exception('Judul Ujian wajib diisi.');
        }

        // Otomatis arahkan mode 'quran' jika kategori grup adalah Ujian Qur'an dan mode tidak dipaksa
        if (stripos((string)$grup['kategori'], 'qur') !== false && !in_array($mode, ['cbt', 'link', 'quran'], true)) {
            $mode = 'quran';
        }
        if (!in_array($mode, ['cbt', 'link', 'quran'], true)) {
            $mode = 'cbt';
        }
        if ($mode === 'link' && empty($linkEks)) {
            throw new Exception('URL Link Ujian wajib diisi untuk mode Link Ujian Langsung.');
        }
        if ($mode === 'quran' && $mapel === '') {
            $mapel = 'Al-Qur\'an / Tahfidz';
        }

        $targetKelas = $data['target_kelas'] ?? [];
        if (is_string($targetKelas)) {
            $targetKelas = array_values(array_filter(array_map('trim', explode(',', $targetKelas))));
        }
        $targetKelas = array_values(array_unique(array_filter(array_map('trim', (array)$targetKelas))));
        $targetKelasJson = json_encode($targetKelas, JSON_UNESCAPED_UNICODE);

        $penilaiIds = array_values(array_unique(array_filter(array_map('intval', (array)($data['penilai_ids'] ?? [])), static fn($v) => $v > 0)));

        $isNew = ($id <= 0);
        if ($id > 0) {
            self::db()->query("
                UPDATE `ujian_sesi`
                SET `grup_id` = ?, `judul` = ?, `mata_pelajaran` = ?, `mode_ujian` = ?, `link_eksternal` = ?,
                    `target_kelas_json` = ?, `tanggal_ujian` = ?, `waktu_mulai` = ?, `waktu_selesai` = ?,
                    `durasi_menit` = ?, `wajib_token` = ?, `acak_soal` = ?, `tampilkan_nilai` = ?,
                    `kkm` = ?, `materi_quran` = ?, `status` = ?
                WHERE `id` = ?
            ", [
                $grupId, $judul, $mapel ?: null, $mode, $linkEks,
                $targetKelasJson, $tgl, $wMulai, $wSel,
                $durasi, $wajibTk, $acak, $tampNil,
                $kkm, $matQur, $status, $id
            ]);
        } else {
            $kode  = self::generateKodeUjian($judul);
            $token = self::generateToken(6);
            self::db()->query("
                INSERT INTO `ujian_sesi`
                (`grup_id`, `kode_ujian`, `judul`, `mata_pelajaran`, `mode_ujian`, `link_eksternal`,
                 `target_kelas_json`, `tanggal_ujian`, `waktu_mulai`, `waktu_selesai`,
                 `durasi_menit`, `token_ujian`, `wajib_token`, `acak_soal`, `tampilkan_nilai`,
                 `kkm`, `materi_quran`, `status`, `created_by`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $grupId, $kode, $judul, $mapel ?: null, $mode, $linkEks,
                $targetKelasJson, $tgl, $wMulai, $wSel,
                $durasi, $token, $wajibTk, $acak, $tampNil,
                $kkm, $matQur, $status, $userId
            ]);
            $id = (int)self::db()->lastInsertId();
        }

        // Sinkronisasi Penilai (Khusus Ujian Qur'an atau jika dipilih)
        $oldPenilai = self::db()->findAll("SELECT pegawai_id FROM `ujian_penilai` WHERE `ujian_id` = ?", [$id]);
        $oldPenIds  = array_map(static fn($r) => (int)$r['pegawai_id'], $oldPenilai);

        self::db()->query("DELETE FROM `ujian_penilai` WHERE `ujian_id` = ?", [$id]);
        foreach ($penilaiIds as $pid) {
            self::db()->query("INSERT IGNORE INTO `ujian_penilai` (`ujian_id`, `pegawai_id`, `peran`) VALUES (?, ?, 'Penguji Qur''an')", [$id, $pid]);
        }

        // Kirim notifikasi lonceng ke Penilai Qur'an baru yang ditunjuk
        $newlyAssigned = array_values(array_diff($penilaiIds, $oldPenIds));
        if ($mode === 'quran' && !empty($newlyAssigned)) {
            self::notifyQuranEvaluators($id, $judul, (string)$grup['nama_grup'], $newlyAssigned, $userId);
        }

        // Otomatis sinkronisasi peserta siswa dari target kelas yang dipilih
        if (!empty($targetKelas)) {
            self::syncPesertaFromKelas($id, $targetKelas);
        }

        return $id;
    }

    private static function notifyQuranEvaluators(int $ujianId, string $judul, string $namaGrup, array $pegawaiIds, ?int $createdBy): void
    {
        try {
            $notifPath = BASE_PATH . '/modules/pusat-notifikasi/models/PusatNotifikasiModel.php';
            if (!file_exists($notifPath)) return;
            require_once $notifPath;
            PusatNotifikasiModel::sendPersonalNotification(
                [],
                $pegawaiIds,
                [
                    'judul'           => "📖 Tugas Penilai Ujian Qur'an: {$judul}",
                    'pesan'           => "Anda ditunjuk sebagai Penilai Ujian Qur'an \"{$judul}\" (Grup: {$namaGrup}). Klik untuk langsung membuka lembar penilaian siswa.",
                    'link_url'        => '/kelola-ujian/nilai-quran/' . $ujianId,
                    'link_label'      => 'Mulai Menilai Sekarang',
                    'prioritas'       => 'info',
                    'target_platform' => 'both',
                    'topic'           => 'ujian_quran_penilai',
                    'created_by'      => $createdBy,
                    'created_by_name' => class_exists('Auth') ? (Auth::name() ?: 'Admin Ujian') : 'Admin Ujian',
                ]
            );
        } catch (Throwable $e) {
            error_log('UjianModel notifyQuranEvaluators error: ' . $e->getMessage());
        }
    }

    public static function deleteUjian(int $ujianId): void
    {
        self::init();
        if ($ujianId <= 0) return;
        self::db()->query("DELETE FROM `ujian_jawaban` WHERE `ujian_id` = ?", [$ujianId]);
        self::db()->query("DELETE FROM `ujian_nilai` WHERE `ujian_id` = ?", [$ujianId]);
        self::db()->query("DELETE FROM `ujian_peserta` WHERE `ujian_id` = ?", [$ujianId]);
        self::db()->query("DELETE FROM `ujian_soal` WHERE `ujian_id` = ?", [$ujianId]);
        self::db()->query("DELETE FROM `ujian_penilai` WHERE `ujian_id` = ?", [$ujianId]);
        self::db()->query("DELETE FROM `ujian_sesi` WHERE `id` = ?", [$ujianId]);
    }

    public static function refreshToken(int $ujianId): string
    {
        self::init();
        $newTok = self::generateToken(6);
        self::db()->query("UPDATE `ujian_sesi` SET `token_ujian` = ? WHERE `id` = ?", [$newTok, $ujianId]);
        return $newTok;
    }

    /**
     * Sinkronisasi peserta ujian dari tabel `siswa` berdasarkan daftar kelas terpilih
     */
    public static function syncPesertaFromKelas(int $ujianId, array $kelasList): int
    {
        self::init();
        $cleanKelas = array_values(array_unique(array_filter(array_map('trim', $kelasList))));
        if (empty($cleanKelas)) return 0;

        $ph = implode(',', array_fill(0, count($cleanKelas), '?'));
        $students = self::db()->findAll("
            SELECT id, nis, nisn, nama, kelas
            FROM `siswa`
            WHERE is_active = 1 AND TRIM(kelas) IN ({$ph})
            ORDER BY kelas ASC, nama ASC
        ", $cleanKelas);

        $added = 0;
        foreach ($students as $s) {
            $sid = (int)$s['id'];
            $exists = self::db()->find("SELECT id FROM `ujian_peserta` WHERE `ujian_id` = ? AND `siswa_id` = ? LIMIT 1", [$ujianId, $sid]);
            if ($exists) continue;

            $rawUser = trim((string)($s['nis'] ?? ''));
            if ($rawUser === '') {
                $rawUser = trim((string)($s['nisn'] ?? ''));
            }
            if ($rawUser === '') {
                $rawUser = 'SISWA' . str_pad((string)$sid, 4, '0', STR_PAD_LEFT);
            }
            // Pastikan unik di ujian ini
            $dupU = self::db()->find("SELECT id FROM `ujian_peserta` WHERE `ujian_id` = ? AND `username` = ? LIMIT 1", [$ujianId, $rawUser]);
            if ($dupU) {
                $rawUser .= '_' . $sid;
            }
            $plainPass = self::generateToken(6);
            $hashPass  = password_hash($plainPass, PASSWORD_BCRYPT);

            self::db()->query("
                INSERT INTO `ujian_peserta` (`ujian_id`, `siswa_id`, `username`, `password_plain`, `password_hash`)
                VALUES (?, ?, ?, ?, ?)
            ", [$ujianId, $sid, $rawUser, $plainPass, $hashPass]);
            $added++;
        }
        return $added;
    }

    /* =========================================================================
       PESERTA UJIAN, RESET PASSWORD & RESET LOGIN / SESI
       ========================================================================= */

    public static function getPesertaList(int $ujianId, string $search = ''): array
    {
        self::init();
        $where = ["up.ujian_id = ?"];
        $params = [$ujianId];
        if ($search !== '') {
            $q = '%' . $search . '%';
            $where[] = "(s.nama LIKE ? OR s.nis LIKE ? OR s.kelas LIKE ? OR up.username LIKE ?)";
            $params[] = $q; $params[] = $q; $params[] = $q; $params[] = $q;
        }
        $wSql = implode(' AND ', $where);

        return self::db()->findAll("
            SELECT up.*,
                   s.nama AS nama_siswa, s.nis, s.nisn, s.kelas, s.jenjang,
                   un.nilai_akhir, un.predikat, un.status_kelulusan,
                   un.quran_materi, un.quran_kelancaran, un.quran_tajwid, un.quran_fashahah,
                   un.catatan AS catatan_nilai, un.penilai_nama, un.dinilai_at
            FROM `ujian_peserta` up
            INNER JOIN `siswa` s ON s.id = up.siswa_id
            LEFT JOIN `ujian_nilai` un ON un.ujian_id = up.ujian_id AND un.siswa_id = up.siswa_id
            WHERE {$wSql}
            ORDER BY s.kelas ASC, s.nama ASC
        ", $params);
    }

    public static function resetPasswordPeserta(int $pesertaId, ?string $customPassword = null): string
    {
        self::init();
        $newPass = ($customPassword !== null && trim($customPassword) !== '')
            ? trim($customPassword)
            : self::generateToken(6);
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        self::db()->query(
            "UPDATE `ujian_peserta` SET `password_plain` = ?, `password_hash` = ?, `is_locked` = 0 WHERE `id` = ?",
            [$newPass, $hash, $pesertaId]
        );
        return $newPass;
    }

    public static function resetPasswordMassal(int $ujianId): int
    {
        self::init();
        $rows = self::db()->findAll("SELECT id FROM `ujian_peserta` WHERE `ujian_id` = ?", [$ujianId]);
        $cnt = 0;
        foreach ($rows as $r) {
            self::resetPasswordPeserta((int)$r['id']);
            $cnt++;
        }
        return $cnt;
    }

    public static function resetLoginPeserta(int $pesertaId, bool $resetToBelumMulai = false): void
    {
        self::init();
        if ($resetToBelumMulai) {
            self::db()->query("
                UPDATE `ujian_peserta`
                SET `session_token` = NULL, `is_locked` = 0, `status_ujian` = 'Belum Mulai', `mulai_at` = NULL, `selesai_at` = NULL
                WHERE `id` = ?
            ", [$pesertaId]);
        } else {
            self::db()->query("
                UPDATE `ujian_peserta`
                SET `session_token` = NULL, `is_locked` = 0
                WHERE `id` = ?
            ", [$pesertaId]);
        }
    }

    /* =========================================================================
       BANK SOAL CBT (CRUD)
       ========================================================================= */

    public static function getSoalList(int $ujianId): array
    {
        self::init();
        return self::db()->findAll(
            "SELECT * FROM `ujian_soal` WHERE `ujian_id` = ? ORDER BY `nomor_urut` ASC, `id` ASC",
            [$ujianId]
        );
    }

    public static function saveSoal(int $ujianId, array $data): int
    {
        self::init();
        $id    = (int)($data['id'] ?? 0);
        $tipe  = in_array($data['tipe'] ?? 'pg', ['pg', 'esai'], true) ? $data['tipe'] : 'pg';
        $tanya = trim((string)($data['pertanyaan'] ?? ''));
        $a     = trim((string)($data['opsi_a'] ?? '')) ?: null;
        $b     = trim((string)($data['opsi_b'] ?? '')) ?: null;
        $c     = trim((string)($data['opsi_c'] ?? '')) ?: null;
        $d     = trim((string)($data['opsi_d'] ?? '')) ?: null;
        $e     = trim((string)($data['opsi_e'] ?? '')) ?: null;
        $kunci = $tipe === 'pg' ? strtoupper(trim((string)($data['kunci_jawaban'] ?? 'A'))) : null;
        $bobot = max(0.5, (float)($data['bobot'] ?? 1));

        if ($tanya === '') {
            throw new Exception('Teks pertanyaan soal wajib diisi.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `ujian_soal`
                SET `tipe` = ?, `pertanyaan` = ?, `opsi_a` = ?, `opsi_b` = ?, `opsi_c` = ?, `opsi_d` = ?, `opsi_e` = ?, `kunci_jawaban` = ?, `bobot` = ?
                WHERE `id` = ? AND `ujian_id` = ?
            ", [$tipe, $tanya, $a, $b, $c, $d, $e, $kunci, $bobot, $id, $ujianId]);
            return $id;
        }

        $maxRow = self::db()->find("SELECT COALESCE(MAX(nomor_urut), 0) AS m FROM `ujian_soal` WHERE `ujian_id` = ?", [$ujianId]);
        $nextNo = (int)($maxRow['m'] ?? 0) + 1;

        self::db()->query("
            INSERT INTO `ujian_soal` (`ujian_id`, `nomor_urut`, `tipe`, `pertanyaan`, `opsi_a`, `opsi_b`, `opsi_c`, `opsi_d`, `opsi_e`, `kunci_jawaban`, `bobot`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [$ujianId, $nextNo, $tipe, $tanya, $a, $b, $c, $d, $e, $kunci, $bobot]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteSoal(int $ujianId, int $soalId): void
    {
        self::init();
        self::db()->query("DELETE FROM `ujian_jawaban` WHERE `soal_id` = ?", [$soalId]);
        self::db()->query("DELETE FROM `ujian_soal` WHERE `id` = ? AND `ujian_id` = ?", [$soalId, $ujianId]);
    }

    /* =========================================================================
       PORTAL LOGIN & PENGERJAAN UJIAN SISWA (/ujian/{kode})
       ========================================================================= */

    public static function authenticateSiswa(string $kodeUjian, string $username, string $password, string $tokenInput): array
    {
        self::init();
        $ujian = self::getUjianByKode($kodeUjian);
        if (!$ujian) {
            throw new Exception('Kode ujian tidak ditemukan.');
        }
        if ($ujian['status'] !== 'Aktif') {
            throw new Exception('Ujian ini sedang tidak aktif (' . $ujian['status'] . ').');
        }
        if (!empty($ujian['wajib_token'])) {
            if (strtoupper(trim($tokenInput)) !== strtoupper(trim((string)$ujian['token_ujian']))) {
                throw new Exception('Token Ujian tidak sesuai! Silakan minta token terbaru kepada Pengawas/Guru.');
            }
        }

        $peserta = self::db()->find("
            SELECT up.*, s.nama AS nama_siswa, s.nis, s.kelas
            FROM `ujian_peserta` up
            INNER JOIN `siswa` s ON s.id = up.siswa_id
            WHERE up.ujian_id = ? AND (LOWER(up.username) = LOWER(?) OR LOWER(s.nis) = LOWER(?))
            LIMIT 1
        ", [(int)$ujian['id'], trim($username), trim($username)]);

        if (!$peserta) {
            throw new Exception('Username / NIS tidak terdaftar sebagai peserta pada ujian ini.');
        }

        $passOk = password_verify($password, (string)$peserta['password_hash'])
               || hash_equals((string)$peserta['password_plain'], trim($password));
        if (!$passOk) {
            throw new Exception('Password salah. Jika lupa, minta Admin/Pengawas untuk Reset Password Anda.');
        }
        if ($peserta['status_ujian'] === 'Selesai') {
            throw new Exception('Anda sudah menyelesaikan dan mengumpulkan ujian ini.');
        }
        if (!empty($peserta['is_locked']) && !empty($peserta['session_token'])) {
            throw new Exception('Akun ujian Anda sedang terkunci di perangkat lain. Minta Pengawas untuk klik Reset Login.');
        }

        $sessTok = bin2hex(random_bytes(24));
        $now = date('Y-m-d H:i:s');
        $mulaiAt = $peserta['mulai_at'] ?: $now;

        self::db()->query("
            UPDATE `ujian_peserta`
            SET `session_token` = ?, `status_ujian` = 'Sedang Mengerjakan', `mulai_at` = ?,
                `login_count` = `login_count` + 1, `is_locked` = 1, `last_activity_at` = ?
            WHERE `id` = ?
        ", [$sessTok, $mulaiAt, $now, (int)$peserta['id']]);

        $peserta['session_token'] = $sessTok;
        $peserta['mulai_at']      = $mulaiAt;
        $peserta['status_ujian']  = 'Sedang Mengerjakan';

        return ['ujian' => $ujian, 'peserta' => $peserta];
    }

    public static function saveJawabanSiswa(int $ujianId, int $pesertaId, int $soalId, string $jawaban): void
    {
        self::init();
        $soal = self::db()->find("SELECT id, tipe, kunci_jawaban, bobot FROM `ujian_soal` WHERE `id` = ? AND `ujian_id` = ? LIMIT 1", [$soalId, $ujianId]);
        if (!$soal) return;

        $isBenar = null;
        $skor = 0.0;
        if ($soal['tipe'] === 'pg') {
            $isBenar = (strtoupper(trim($jawaban)) === strtoupper(trim((string)$soal['kunci_jawaban']))) ? 1 : 0;
            $skor = $isBenar ? (float)$soal['bobot'] : 0.0;
        }

        self::db()->query("
            INSERT INTO `ujian_jawaban` (`ujian_id`, `peserta_id`, `soal_id`, `jawaban`, `is_benar`, `skor_soal`)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `jawaban` = VALUES(`jawaban`), `is_benar` = VALUES(`is_benar`), `skor_soal` = VALUES(`skor_soal`)
        ", [$ujianId, $pesertaId, $soalId, trim($jawaban), $isBenar, $skor]);

        self::db()->query("UPDATE `ujian_peserta` SET `last_activity_at` = NOW() WHERE `id` = ?", [$pesertaId]);
    }

    public static function finishUjianSiswa(int $ujianId, int $pesertaId): array
    {
        self::init();
        $ujian = self::getUjianById($ujianId);
        $peserta = self::db()->find("SELECT * FROM `ujian_peserta` WHERE `id` = ? AND `ujian_id` = ? LIMIT 1", [$pesertaId, $ujianId]);
        if (!$ujian || !$peserta) {
            throw new Exception('Data peserta ujian tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        self::db()->query("
            UPDATE `ujian_peserta`
            SET `status_ujian` = 'Selesai', `selesai_at` = ?, `is_locked` = 0, `last_activity_at` = ?
            WHERE `id` = ?
        ", [$now, $now, $pesertaId]);

        $nilaiAkhir = 0.0;
        $nilaiPg = null;
        if ($ujian['mode_ujian'] === 'cbt') {
            $totRow = self::db()->find("SELECT COALESCE(SUM(bobot), 0) AS max_bobot FROM `ujian_soal` WHERE `ujian_id` = ? AND `tipe` = 'pg'", [$ujianId]);
            $maxBobot = (float)($totRow['max_bobot'] ?? 0);
            $gotRow = self::db()->find("
                SELECT COALESCE(SUM(j.skor_soal), 0) AS got_bobot
                FROM `ujian_jawaban` j
                INNER JOIN `ujian_soal` s ON s.id = j.soal_id AND s.tipe = 'pg'
                WHERE j.peserta_id = ? AND j.ujian_id = ?
            ", [$pesertaId, $ujianId]);
            $gotBobot = (float)($gotRow['got_bobot'] ?? 0);
            if ($maxBobot > 0) {
                $nilaiPg = round(($gotBobot / $maxBobot) * 100, 2);
                $nilaiAkhir = $nilaiPg;
            }
        }

        $kkm = (float)($ujian['kkm'] ?? 75);
        $statusKel = ($ujian['mode_ujian'] === 'cbt' && $nilaiPg !== null)
            ? ($nilaiAkhir >= $kkm ? 'Lulus' : 'Mengulang')
            : 'Belum Dinilai';
        $predikat = ($statusKel !== 'Belum Dinilai') ? self::hitungPredikat($nilaiAkhir, false) : null;

        self::db()->query("
            INSERT INTO `ujian_nilai`
            (`ujian_id`, `siswa_id`, `peserta_id`, `nilai_pg`, `nilai_akhir`, `predikat`, `status_kelulusan`, `dinilai_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `peserta_id` = VALUES(`peserta_id`),
                `nilai_pg` = VALUES(`nilai_pg`),
                `nilai_akhir` = VALUES(`nilai_akhir`),
                `predikat` = VALUES(`predikat`),
                `status_kelulusan` = VALUES(`status_kelulusan`),
                `dinilai_at` = VALUES(`dinilai_at`)
        ", [$ujianId, (int)$peserta['siswa_id'], $pesertaId, $nilaiPg, $nilaiAkhir, $predikat, $statusKel, $now]);

        return [
            'nilai_akhir'      => $nilaiAkhir,
            'predikat'         => $predikat,
            'status_kelulusan' => $statusKel,
            'tampilkan_nilai'  => !empty($ujian['tampilkan_nilai']),
        ];
    }

    /* =========================================================================
       KHUSUS UJIAN QUR'AN: TUGAS PENILAI DI AKUN PERSONAL / MOBILE & INPUT NILAI
       ========================================================================= */

    /**
     * Ambil daftar Ujian Qur'an aktif yang menugaskan pegawai ini sebagai Penilai
     * (Digunakan untuk menampilkan tombol "Menilai Ujian Qur'an" di Akun Personal Web & Portal Mobile!)
     */
    public static function getAssignedQuranExamsForPegawai(int $pegawaiId): array
    {
        if ($pegawaiId <= 0) return [];
        self::init();
        try {
            return self::db()->findAll("
                SELECT u.id, u.judul, u.kode_ujian, u.tanggal_ujian, u.materi_quran, u.kkm, u.status,
                       g.nama_grup, g.unit AS grup_unit,
                       (SELECT COUNT(*) FROM `ujian_peserta` up WHERE up.ujian_id = u.id) AS total_peserta,
                       (SELECT COUNT(*) FROM `ujian_nilai` un WHERE un.ujian_id = u.id AND un.status_kelulusan <> 'Belum Dinilai') AS total_dinilai
                FROM `ujian_penilai` pn
                INNER JOIN `ujian_sesi` u ON u.id = pn.ujian_id
                INNER JOIN `ujian_grup` g ON g.id = u.grup_id
                WHERE pn.pegawai_id = ? AND u.mode_ujian = 'quran' AND u.status = 'Aktif'
                ORDER BY u.tanggal_ujian DESC, u.id DESC
            ", [$pegawaiId]);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function isPegawaiAssignedPenilai(int $ujianId, int $pegawaiId): bool
    {
        if ($ujianId <= 0 || $pegawaiId <= 0) return false;
        self::init();
        $row = self::db()->find(
            "SELECT 1 FROM `ujian_penilai` WHERE `ujian_id` = ? AND `pegawai_id` = ? LIMIT 1",
            [$ujianId, $pegawaiId]
        );
        return (bool)$row;
    }

    /**
     * Simpan Nilai Ujian Qur'an untuk 1 siswa (Kelancaran, Tajwid, Fashahah -> Nilai Akhir & Predikat otomatis)
     */
    public static function saveNilaiQuran(int $ujianId, array $data, int $penilaiPegawaiId, string $penilaiNama): array
    {
        self::init();
        $ujian = self::getUjianById($ujianId);
        if (!$ujian) {
            throw new Exception('Data ujian tidak ditemukan.');
        }
        $siswaId     = (int)($data['siswa_id'] ?? 0);
        if ($siswaId <= 0) {
            throw new Exception('Siswa tidak valid.');
        }

        $materi      = trim((string)($data['quran_materi'] ?? ($ujian['materi_quran'] ?? ''))) ?: null;
        $kelancaran  = max(0, min(100, (float)($data['quran_kelancaran'] ?? 0)));
        $tajwid      = max(0, min(100, (float)($data['quran_tajwid'] ?? 0)));
        $fashahah    = max(0, min(100, (float)($data['quran_fashahah'] ?? 0)));
        $nilaiAkhir  = round(($kelancaran + $tajwid + $fashahah) / 3, 2);
        $kkm         = (float)($ujian['kkm'] ?? 75);
        $statusKel   = in_array($data['status_kelulusan'] ?? '', ['Lulus', 'Mengulang'], true)
            ? $data['status_kelulusan']
            : ($nilaiAkhir >= $kkm ? 'Lulus' : 'Mengulang');
        $predikat    = self::hitungPredikat($nilaiAkhir, true);
        $catatan     = trim((string)($data['catatan'] ?? '')) ?: null;
        $now         = date('Y-m-d H:i:s');

        $pesRow = self::db()->find("SELECT id FROM `ujian_peserta` WHERE `ujian_id` = ? AND `siswa_id` = ? LIMIT 1", [$ujianId, $siswaId]);
        $pesertaId = $pesRow ? (int)$pesRow['id'] : null;

        self::db()->query("
            INSERT INTO `ujian_nilai`
            (`ujian_id`, `siswa_id`, `peserta_id`, `quran_materi`, `quran_kelancaran`, `quran_tajwid`, `quran_fashahah`,
             `nilai_akhir`, `predikat`, `status_kelulusan`, `catatan`, `penilai_pegawai_id`, `penilai_nama`, `dinilai_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `quran_materi` = VALUES(`quran_materi`),
                `quran_kelancaran` = VALUES(`quran_kelancaran`),
                `quran_tajwid` = VALUES(`quran_tajwid`),
                `quran_fashahah` = VALUES(`quran_fashahah`),
                `nilai_akhir` = VALUES(`nilai_akhir`),
                `predikat` = VALUES(`predikat`),
                `status_kelulusan` = VALUES(`status_kelulusan`),
                `catatan` = VALUES(`catatan`),
                `penilai_pegawai_id` = VALUES(`penilai_pegawai_id`),
                `penilai_nama` = VALUES(`penilai_nama`),
                `dinilai_at` = VALUES(`dinilai_at`)
        ", [
            $ujianId, $siswaId, $pesertaId, $materi, $kelancaran, $tajwid, $fashahah,
            $nilaiAkhir, $predikat, $statusKel, $catatan, $penilaiPegawaiId ?: null, $penilaiNama, $now
        ]);

        if ($pesertaId) {
            self::db()->query("UPDATE `ujian_peserta` SET `status_ujian` = 'Selesai', `selesai_at` = COALESCE(`selesai_at`, ?) WHERE `id` = ?", [$now, $pesertaId]);
        }

        return [
            'nilai_akhir'      => $nilaiAkhir,
            'predikat'         => $predikat,
            'status_kelulusan' => $statusKel,
            'penilai_nama'     => $penilaiNama,
        ];
    }

    /**
     * Simpan / Edit Nilai Manual (untuk Ujian Link Eksternal atau koreksi Esai)
     */
    public static function saveNilaiManual(int $ujianId, int $siswaId, float $nilaiAkhir, ?string $catatan, int $penilaiPegawaiId, string $penilaiNama): void
    {
        self::init();
        $ujian = self::getUjianById($ujianId);
        if (!$ujian) throw new Exception('Ujian tidak ditemukan.');

        $nilaiAkhir = max(0, min(100, round($nilaiAkhir, 2)));
        $kkm = (float)($ujian['kkm'] ?? 75);
        $isQuran = ($ujian['mode_ujian'] === 'quran');
        $statusKel = $nilaiAkhir >= $kkm ? 'Lulus' : 'Mengulang';
        $predikat  = self::hitungPredikat($nilaiAkhir, $isQuran);
        $now = date('Y-m-d H:i:s');

        $pesRow = self::db()->find("SELECT id FROM `ujian_peserta` WHERE `ujian_id` = ? AND `siswa_id` = ? LIMIT 1", [$ujianId, $siswaId]);
        $pesertaId = $pesRow ? (int)$pesRow['id'] : null;

        self::db()->query("
            INSERT INTO `ujian_nilai`
            (`ujian_id`, `siswa_id`, `peserta_id`, `nilai_akhir`, `predikat`, `status_kelulusan`, `catatan`, `penilai_pegawai_id`, `penilai_nama`, `dinilai_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `nilai_akhir` = VALUES(`nilai_akhir`),
                `predikat` = VALUES(`predikat`),
                `status_kelulusan` = VALUES(`status_kelulusan`),
                `catatan` = VALUES(`catatan`),
                `penilai_pegawai_id` = VALUES(`penilai_pegawai_id`),
                `penilai_nama` = VALUES(`penilai_nama`),
                `dinilai_at` = VALUES(`dinilai_at`)
        ", [$ujianId, $siswaId, $pesertaId, $nilaiAkhir, $predikat, $statusKel, $catatan ?: null, $penilaiPegawaiId ?: null, $penilaiNama, $now]);

        if ($pesertaId) {
            self::db()->query("UPDATE `ujian_peserta` SET `status_ujian` = 'Selesai', `selesai_at` = COALESCE(`selesai_at`, ?) WHERE `id` = ?", [$now, $pesertaId]);
        }
    }

    /* =========================================================================
       DASHBOARD & REKAP NILAI
       ========================================================================= */

    public static function getDashboardStats(): array
    {
        self::init();
        $stats = [
            'total_grup'     => 0,
            'grup_aktif'     => 0,
            'total_ujian'    => 0,
            'ujian_aktif'    => 0,
            'ujian_quran'    => 0,
            'total_peserta'  => 0,
            'total_dinilai'  => 0,
            'rata_nilai'     => 0.0,
            'lulus_count'    => 0,
            'by_kategori'    => [],
        ];
        try {
            $g = self::db()->find("SELECT COUNT(*) AS tot, SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) AS akt FROM `ujian_grup`");
            $stats['total_grup'] = (int)($g['tot'] ?? 0);
            $stats['grup_aktif'] = (int)($g['akt'] ?? 0);

            $u = self::db()->find("
                SELECT COUNT(*) AS tot,
                       SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) AS akt,
                       SUM(CASE WHEN mode_ujian = 'quran' THEN 1 ELSE 0 END) AS quran
                FROM `ujian_sesi`
            ");
            $stats['total_ujian'] = (int)($u['tot'] ?? 0);
            $stats['ujian_aktif'] = (int)($u['akt'] ?? 0);
            $stats['ujian_quran'] = (int)($u['quran'] ?? 0);

            $p = self::db()->find("SELECT COUNT(*) AS tot FROM `ujian_peserta`");
            $stats['total_peserta'] = (int)($p['tot'] ?? 0);

            $n = self::db()->find("
                SELECT COUNT(*) AS tot,
                       COALESCE(ROUND(AVG(nilai_akhir), 1), 0) AS avg_n,
                       SUM(CASE WHEN status_kelulusan = 'Lulus' THEN 1 ELSE 0 END) AS lulus
                FROM `ujian_nilai`
                WHERE status_kelulusan <> 'Belum Dinilai'
            ");
            $stats['total_dinilai'] = (int)($n['tot'] ?? 0);
            $stats['rata_nilai']    = (float)($n['avg_n'] ?? 0);
            $stats['lulus_count']   = (int)($n['lulus'] ?? 0);

            $stats['by_kategori'] = self::db()->findAll("
                SELECT g.kategori, COUNT(DISTINCT g.id) AS jml_grup, COUNT(DISTINCT u.id) AS jml_ujian
                FROM `ujian_grup` g
                LEFT JOIN `ujian_sesi` u ON u.grup_id = g.id
                GROUP BY g.kategori
                ORDER BY jml_ujian DESC, jml_grup DESC
            ");
        } catch (Throwable $e) {}

        return $stats;
    }

    public static function getRekapNilaiList(array $filters = []): array
    {
        self::init();
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['grup_id'])) {
            $where[] = "u.grup_id = ?";
            $params[] = (int)$filters['grup_id'];
        }
        if (!empty($filters['ujian_id'])) {
            $where[] = "up.ujian_id = ?";
            $params[] = (int)$filters['ujian_id'];
        }
        if (!empty($filters['kelas'])) {
            $where[] = "TRIM(s.kelas) = ?";
            $params[] = trim((string)$filters['kelas']);
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string)$filters['q']) . '%';
            $where[] = "(s.nama LIKE ? OR s.nis LIKE ? OR u.judul LIKE ? OR g.nama_grup LIKE ?)";
            $params[] = $q; $params[] = $q; $params[] = $q; $params[] = $q;
        }

        $wSql = implode(' AND ', $where);
        return self::db()->findAll("
            SELECT up.id AS peserta_id, up.ujian_id, up.siswa_id, up.username, up.status_ujian, up.mulai_at, up.selesai_at,
                   s.nama AS nama_siswa, s.nis, s.kelas, s.jenjang,
                   u.judul AS judul_ujian, u.kode_ujian, u.mata_pelajaran, u.mode_ujian, u.kkm,
                   g.nama_grup, g.kategori AS grup_kategori,
                   un.nilai_pg, un.nilai_esai, un.quran_materi, un.quran_kelancaran, un.quran_tajwid, un.quran_fashahah,
                   un.nilai_akhir, un.predikat, COALESCE(un.status_kelulusan, 'Belum Dinilai') AS status_kelulusan,
                   un.catatan, un.penilai_nama, un.dinilai_at
            FROM `ujian_peserta` up
            INNER JOIN `siswa` s ON s.id = up.siswa_id
            INNER JOIN `ujian_sesi` u ON u.id = up.ujian_id
            INNER JOIN `ujian_grup` g ON g.id = u.grup_id
            LEFT JOIN `ujian_nilai` un ON un.ujian_id = up.ujian_id AND un.siswa_id = up.siswa_id
            WHERE {$wSql}
            ORDER BY u.id DESC, s.kelas ASC, s.nama ASC
            LIMIT 500
        ", $params);
    }
}
