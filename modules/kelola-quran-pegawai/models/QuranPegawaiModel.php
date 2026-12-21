<?php
/**
 * QuranPegawaiModel - Modul Kelola Qur'an Pegawai
 * Portal BIP
 *
 * Fitur:
 * - Target hafalan berbeda per status kepegawaian (Training, Kontrak, Tetap)
 * - Pencatatan progres hafalan pegawai dari masa Training hingga saat ini (Ziyadah & Muraja'ah)
 * - Grafik pertumbuhan hafalan bulanan & kumulatif seluruh pegawai
 * - Laporan ketercapaian target per pegawai, status, dan unit
 * - Sinkronisasi dua arah real-time dengan Portal Guru Mobile (/mobile/hafalan-quran)
 */

class QuranPegawaiModel
{
    private static bool $initialized = false;

    public const STATUS_LIST = ['Training', 'Kontrak', 'Tetap'];
    public const JENIS_LIST  = ['Ziyadah', 'Murajaah'];
    public const PREDIKAT_LIST = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Maqbul', 'Mengulang'];

    public const SURAH_LIST = [
        1 => 'Al-Fatihah', 2 => 'Al-Baqarah', 3 => 'Ali Imran', 4 => 'An-Nisa', 5 => 'Al-Maidah',
        6 => 'Al-An\'am', 7 => 'Al-A\'raf', 8 => 'Al-Anfal', 9 => 'At-Taubah', 10 => 'Yunus',
        11 => 'Hud', 12 => 'Yusuf', 13 => 'Ar-Ra\'d', 14 => 'Ibrahim', 15 => 'Al-Hijr',
        16 => 'An-Nahl', 17 => 'Al-Isra', 18 => 'Al-Kahfi', 19 => 'Maryam', 20 => 'Taha',
        21 => 'Al-Anbiya', 22 => 'Al-Hajj', 23 => 'Al-Mu\'minun', 24 => 'An-Nur', 25 => 'Al-Furqan',
        26 => 'Asy-Syu\'ara', 27 => 'An-Naml', 28 => 'Al-Qasas', 29 => 'Al-Ankabut', 30 => 'Ar-Rum',
        31 => 'Luqman', 32 => 'As-Sajdah', 33 => 'Al-Ahzab', 34 => 'Saba', 35 => 'Fatir',
        36 => 'Yasin', 37 => 'As-Saffat', 38 => 'Sad', 39 => 'Az-Zumar', 40 => 'Ghafir',
        41 => 'Fussilat', 42 => 'Asy-Syura', 43 => 'Az-Zukhruf', 44 => 'Ad-Dukhan', 45 => 'Al-Jasiyah',
        46 => 'Al-Ahqaf', 47 => 'Muhammad', 48 => 'Al-Fath', 49 => 'Al-Hujurat', 50 => 'Qaf',
        51 => 'Az-Zariyat', 52 => 'At-Tur', 53 => 'An-Najm', 54 => 'Al-Qamar', 55 => 'Ar-Rahman',
        56 => 'Al-Waqi\'ah', 57 => 'Al-Hadid', 58 => 'Al-Mujadalah', 59 => 'Al-Hasyr', 60 => 'Al-Mumtahanah',
        61 => 'As-Saff', 62 => 'Al-Jumu\'ah', 63 => 'Al-Munafiqun', 64 => 'At-Tagabun', 65 => 'At-Talaq',
        66 => 'At-Tahrim', 67 => 'Al-Mulk', 68 => 'Al-Qalam', 69 => 'Al-Haqqah', 70 => 'Al-Ma\'arij',
        71 => 'Nuh', 72 => 'Al-Jinn', 73 => 'Al-Muzzammil', 74 => 'Al-Muddassir', 75 => 'Al-Qiyamah',
        76 => 'Al-Insan', 77 => 'Al-Mursalat', 78 => 'An-Naba', 79 => 'An-Nazi\'at', 80 => '\'Abasa',
        81 => 'At-Takwir', 82 => 'Al-Infitar', 83 => 'Al-Mutaffifin', 84 => 'Al-Insyiqaq', 85 => 'Al-Buruj',
        86 => 'At-Tariq', 87 => 'Al-A\'la', 88 => 'Al-Gasyiyah', 89 => 'Al-Fajr', 90 => 'Al-Balad',
        91 => 'Asy-Syams', 92 => 'Al-Lail', 93 => 'Ad-Duha', 94 => 'Asy-Syarh', 95 => 'At-Tin',
        96 => 'Al-\'Alaq', 97 => 'Al-Qadr', 98 => 'Al-Bayyinah', 99 => 'Az-Zalzalah', 100 => 'Al-\'Adiyat',
        101 => 'Al-Qari\'ah', 102 => 'At-Takasur', 103 => 'Al-\'Asr', 104 => 'Al-Humazah', 105 => 'Al-Fil',
        106 => 'Quraisy', 107 => 'Al-Ma\'un', 108 => 'Al-Kausar', 109 => 'Al-Kafirun', 110 => 'An-Nasr',
        111 => 'Al-Lahab', 112 => 'Al-Ikhlas', 113 => 'Al-Falaq', 114 => 'An-Nas',
    ];

    public static function db(): Database
    {
        return Database::getInstance();
    }

    public static function normalizeStatus(?string $raw): string
    {
        $s = strtolower(trim((string)$raw));
        if (strpos($s, 'train') !== false || strpos($s, 'magang') !== false || strpos($s, 'percobaan') !== false) {
            return 'Training';
        }
        if (strpos($s, 'kontrak') !== false || strpos($s, 'honorer') !== false || strpos($s, 'gtt') !== false || strpos($s, 'ptt') !== false) {
            return 'Kontrak';
        }
        return 'Tetap';
    }

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $hasStamp = class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('quran_pegawai', 'v3');
        if ($hasStamp) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `quran_pegawai_target` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `status_kepegawaian` ENUM('Training','Kontrak','Tetap') NOT NULL,
                    `target_halaman_per_bulan` DECIMAL(6,2) NOT NULL DEFAULT 2.00,
                    `target_total_juz` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
                    `target_total_halaman` DECIMAL(7,2) NOT NULL DEFAULT 20.00,
                    `minimal_setoran_per_bulan` INT(11) NOT NULL DEFAULT 4,
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `updated_by` INT(11) DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_qpt_status` (`status_kepegawaian`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `quran_pegawai_hafalan` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `pegawai_id` INT(11) NOT NULL,
                    `tanggal` DATE NOT NULL,
                    `tahap_status` ENUM('Training','Kontrak','Tetap') NOT NULL DEFAULT 'Tetap',
                    `jenis_setoran` ENUM('Ziyadah','Murajaah') NOT NULL DEFAULT 'Ziyadah',
                    `juz` TINYINT UNSIGNED NOT NULL DEFAULT 30,
                    `surah` VARCHAR(100) NOT NULL,
                    `ayat_mulai` INT(11) NOT NULL DEFAULT 1,
                    `ayat_selesai` INT(11) NOT NULL DEFAULT 10,
                    `jumlah_baris` INT(11) NOT NULL DEFAULT 15,
                    `jumlah_halaman` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
                    `nilai_predikat` ENUM('Mumtaz','Jayyid Jiddan','Jayyid','Maqbul','Mengulang') NOT NULL DEFAULT 'Jayyid Jiddan',
                    `penyimak` VARCHAR(120) DEFAULT NULL,
                    `catatan` TEXT DEFAULT NULL,
                    `sumber` ENUM('portal_guru','web_admin') NOT NULL DEFAULT 'web_admin',
                    `created_by` INT(11) DEFAULT NULL,
                    `diinput_oleh_nama` VARCHAR(150) DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_qph_pegawai` (`pegawai_id`),
                    KEY `idx_qph_tanggal` (`tanggal`),
                    KEY `idx_qph_tahap` (`tahap_status`),
                    KEY `idx_qph_jenis` (`jenis_setoran`),
                    KEY `idx_qph_sumber` (`sumber`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tabel Grup Qur'an Pegawai (Ketua + Anggota)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `quran_pegawai_grup` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_grup` VARCHAR(120) NOT NULL,
                    `ketua_pegawai_id` INT(11) DEFAULT NULL,
                    `unit` VARCHAR(40) DEFAULT NULL,
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_by` INT(11) DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_qpg_ketua` (`ketua_pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `quran_pegawai_grup_anggota` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `grup_id` INT(11) NOT NULL,
                    `pegawai_id` INT(11) NOT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_qpga_grup_peg` (`grup_id`, `pegawai_id`),
                    KEY `idx_qpga_pegawai` (`pegawai_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Migrasi idempoten kolom diinput_oleh_nama pada tabel yang sudah ada
            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `quran_pegawai_hafalan`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('diinput_oleh_nama', $cols, true)) {
                    $pdo->exec("ALTER TABLE `quran_pegawai_hafalan` ADD COLUMN `diinput_oleh_nama` VARCHAR(150) DEFAULT NULL AFTER `created_by`");
                }
            } catch (Throwable $e) {}

            // Seed default target hafalan berbeda untuk Training, Kontrak, Tetap
            $defaults = [
                ['Training', 4.00, 1.00, 20.00, 4, 'Target masa Training (3 bulan): menuntaskan hafalan minimal Juz 30 / 1 Juz'],
                ['Kontrak',  3.00, 2.00, 40.00, 4, 'Target pegawai Kontrak: peningkatan hafalan berkelanjutan minimal 2 Juz'],
                ['Tetap',    2.00, 5.00, 100.00, 4, 'Target pegawai Tetap: penguatan & penambahan hafalan berkelanjutan minimal 5 Juz'],
            ];
            foreach ($defaults as $d) {
                self::db()->query("
                    INSERT IGNORE INTO `quran_pegawai_target`
                    (`status_kepegawaian`, `target_halaman_per_bulan`, `target_total_juz`, `target_total_halaman`, `minimal_setoran_per_bulan`, `keterangan`)
                    VALUES (?, ?, ?, ?, ?, ?)
                ", $d);
            }

            self::ensurePermissions();

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('quran_pegawai', 'v3');
            }
        } catch (Throwable $e) {
            error_log('QuranPegawaiModel init error: ' . $e->getMessage());
        }
    }

    public static function ensurePermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $mod = self::db()->find("SELECT id FROM `modules` WHERE slug = 'kelola-quran-pegawai' LIMIT 1");
            if (!$mod) {
                return;
            }
            $moduleId = (int)$mod['id'];
            $perms = [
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
            ];
            $permIds = [];
            foreach ($perms as [$slug, $name, $desc]) {
                $p = self::db()->find("SELECT id, module_id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if ($p) {
                    $pid = (int)$p['id'];
                    if ((int)($p['module_id'] ?? 0) !== $moduleId) {
                        self::db()->query("UPDATE `permissions` SET `module_id` = ? WHERE `id` = ?", [$moduleId, $pid]);
                    }
                } else {
                    self::db()->query("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`, `created_at`) VALUES (?, ?, ?, ?, NOW())", [$moduleId, $name, $slug, $desc]);
                    $pid = (int)self::db()->lastInsertId();
                }
                if ($pid > 0) {
                    $permIds[] = $pid;
                    try {
                        self::db()->query("INSERT IGNORE INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$moduleId, $pid]);
                    } catch (Throwable $e) {}
                }
            }
            if (!empty($permIds)) {
                $viewRow = self::db()->find("SELECT id FROM `permissions` WHERE `slug` = 'quran_pegawai.data.view' LIMIT 1");
                $viewId = (int)($viewRow['id'] ?? 0);
                $roleIds = [];
                $adminRoles = self::db()->findAll("SELECT id FROM `roles` WHERE slug IN ('super_admin','super-admin','admin','sdm','hrd','tahfidz')");
                foreach ($adminRoles as $ar) {
                    $roleIds[(int)$ar['id']] = (int)$ar['id'];
                }
                if ($viewId > 0) {
                    $hasView = self::db()->findAll("SELECT role_id FROM `role_permissions` WHERE permission_id = ?", [$viewId]);
                    foreach ($hasView as $hv) {
                        $roleIds[(int)$hv['role_id']] = (int)$hv['role_id'];
                    }
                }
                foreach ($roleIds as $rid) {
                    foreach ($permIds as $pid) {
                        self::db()->query("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)", [$rid, $pid]);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('QuranPegawaiModel ensurePermissions error: ' . $e->getMessage());
        }
    }

    /**
     * Ambil seluruh target hafalan berdasarkan status (Training, Kontrak, Tetap)
     */
    public static function getTargets(): array
    {
        self::init();
        $rows = self::db()->findAll("SELECT * FROM `quran_pegawai_target` ORDER BY FIELD(status_kepegawaian, 'Training', 'Kontrak', 'Tetap')");
        $map = [];
        foreach ($rows as $r) {
            $map[$r['status_kepegawaian']] = [
                'id' => (int)$r['id'],
                'status_kepegawaian' => (string)$r['status_kepegawaian'],
                'target_halaman_per_bulan' => (float)$r['target_halaman_per_bulan'],
                'target_total_juz' => (float)$r['target_total_juz'],
                'target_total_halaman' => (float)$r['target_total_halaman'],
                'minimal_setoran_per_bulan' => (int)$r['minimal_setoran_per_bulan'],
                'keterangan' => (string)($r['keterangan'] ?? ''),
                'updated_at' => $r['updated_at'] ?? null,
            ];
        }
        foreach (self::STATUS_LIST as $st) {
            if (!isset($map[$st])) {
                $map[$st] = [
                    'id' => 0,
                    'status_kepegawaian' => $st,
                    'target_halaman_per_bulan' => $st === 'Training' ? 4.0 : ($st === 'Kontrak' ? 3.0 : 2.0),
                    'target_total_juz' => $st === 'Training' ? 1.0 : ($st === 'Kontrak' ? 2.0 : 5.0),
                    'target_total_halaman' => $st === 'Training' ? 20.0 : ($st === 'Kontrak' ? 40.0 : 100.0),
                    'minimal_setoran_per_bulan' => 4,
                    'keterangan' => '',
                    'updated_at' => null,
                ];
            }
        }
        return $map;
    }

    public static function saveTarget(string $status, array $post, int $userId = 1): void
    {
        self::init();
        if (!in_array($status, self::STATUS_LIST, true)) {
            throw new InvalidArgumentException('Status kepegawaian tidak valid.');
        }
        $halPerBulan = max(0.5, min(60, (float)($post['target_halaman_per_bulan'] ?? 2)));
        $totalJuz    = max(0.5, min(30, (float)($post['target_total_juz'] ?? 1)));
        $totalHal    = isset($post['target_total_halaman']) && (float)$post['target_total_halaman'] > 0
            ? (float)$post['target_total_halaman']
            : round($totalJuz * 20, 2);
        $minSetoran  = max(1, min(31, (int)($post['minimal_setoran_per_bulan'] ?? 4)));
        $ket         = trim((string)($post['keterangan'] ?? ''));

        self::db()->query("
            INSERT INTO `quran_pegawai_target`
            (`status_kepegawaian`, `target_halaman_per_bulan`, `target_total_juz`, `target_total_halaman`, `minimal_setoran_per_bulan`, `keterangan`, `updated_by`)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `target_halaman_per_bulan` = VALUES(`target_halaman_per_bulan`),
                `target_total_juz` = VALUES(`target_total_juz`),
                `target_total_halaman` = VALUES(`target_total_halaman`),
                `minimal_setoran_per_bulan` = VALUES(`minimal_setoran_per_bulan`),
                `keterangan` = VALUES(`keterangan`),
                `updated_by` = VALUES(`updated_by`)
        ", [$status, $halPerBulan, $totalJuz, $totalHal, $minSetoran, $ket ?: null, $userId]);
    }

    /**
     * Daftar pegawai aktif dari tabel `pegawai` (menghormati unit & status)
     */
    public static function getPegawaiList(string $unit = '', string $statusFilter = '', string $q = ''): array
    {
        self::init();
        $where = ["p.is_active = 1"];
        $params = [];

        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $uCond = Auth::unitSqlCondition('p.unit_tugas', $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
        }

        if ($unit !== '') {
            $where[] = "UPPER(TRIM(COALESCE(p.unit_tugas, ''))) LIKE ?";
            $params[] = '%' . strtoupper(trim($unit)) . '%';
        }

        if ($q !== '') {
            $like = '%' . trim($q) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR p.jabatan LIKE ? OR p.unit_tugas LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $rows = self::db()->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan,
                   COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), 'Tetap') AS status_raw,
                   COALESCE(NULLIF(p.tmt, '0000-00-00'), NULLIF(p.tanggal_masuk, '0000-00-00'), DATE(p.created_at)) AS tmt_efektif
            FROM `pegawai` p
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.nama ASC
        ", $params);

        $out = [];
        foreach ($rows as $r) {
            $stNorm = self::normalizeStatus($r['status_raw'] ?? 'Tetap');
            if ($statusFilter !== '' && $stNorm !== $statusFilter) {
                continue;
            }
            $r['status_norm'] = $stNorm;
            $r['nama_tampil'] = trim((string)$r['nama'] . (!empty($r['gelar']) ? ', ' . $r['gelar'] : ''));
            $out[] = $r;
        }
        return $out;
    }

    public static function getUnitOptions(): array
    {
        try {
            $rows = self::db()->findAll("
                SELECT DISTINCT TRIM(unit_tugas) AS u
                FROM `pegawai`
                WHERE is_active = 1 AND unit_tugas IS NOT NULL AND TRIM(unit_tugas) != ''
                ORDER BY u ASC
            ");
            return array_values(array_filter(array_map(fn($r) => trim((string)$r['u']), $rows)));
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function createSetoran(array $data, int $userId = 1, string $sumber = 'web_admin', string $diinputOlehNama = ''): array
    {
        self::init();
        $pegawaiId = (int)($data['pegawai_id'] ?? 0);
        if ($pegawaiId <= 0) {
            throw new InvalidArgumentException('Pegawai wajib dipilih.');
        }

        $peg = self::db()->find("
            SELECT id, nama, COALESCE(NULLIF(status_kerja, ''), NULLIF(status_pegawai, ''), 'Tetap') AS status_raw
            FROM `pegawai` WHERE id = ? LIMIT 1
        ", [$pegawaiId]);
        if (!$peg) {
            throw new InvalidArgumentException('Data pegawai tidak ditemukan.');
        }

        $tanggal = trim((string)($data['tanggal'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $tahap = trim((string)($data['tahap_status'] ?? ''));
        if (!in_array($tahap, self::STATUS_LIST, true)) {
            $tahap = self::normalizeStatus($peg['status_raw'] ?? 'Tetap');
        }

        $jenis = trim((string)($data['jenis_setoran'] ?? 'Ziyadah'));
        if (!in_array($jenis, self::JENIS_LIST, true)) {
            $jenis = 'Ziyadah';
        }

        $juz = max(1, min(30, (int)($data['juz'] ?? 30)));
        $surah = trim((string)($data['surah'] ?? ''));
        if ($surah === '') {
            throw new InvalidArgumentException('Nama Surah wajib diisi.');
        }

        $ayatMulai = max(1, (int)($data['ayat_mulai'] ?? 1));
        $ayatSelesai = max($ayatMulai, (int)($data['ayat_selesai'] ?? $ayatMulai));

        $baris = isset($data['jumlah_baris']) && $data['jumlah_baris'] !== '' ? max(1, (int)$data['jumlah_baris']) : 15;
        if (isset($data['jumlah_halaman']) && $data['jumlah_halaman'] !== '' && (float)$data['jumlah_halaman'] > 0) {
            $halaman = round(min(20, (float)$data['jumlah_halaman']), 2);
            if (!isset($data['jumlah_baris']) || $data['jumlah_baris'] === '') {
                $baris = max(1, (int)round($halaman * 15));
            }
        } else {
            $halaman = round(max(0.05, $baris / 15), 2);
        }

        $predikat = trim((string)($data['nilai_predikat'] ?? 'Jayyid Jiddan'));
        if (!in_array($predikat, self::PREDIKAT_LIST, true)) {
            $predikat = 'Jayyid Jiddan';
        }

        $penyimak = trim((string)($data['penyimak'] ?? ''));
        $catatan = trim((string)($data['catatan'] ?? ''));
        $sumberNorm = ($sumber === 'portal_guru') ? 'portal_guru' : 'web_admin';
        $penginputNama = trim($diinputOlehNama);
        if ($penginputNama === '') {
            if ($sumberNorm === 'portal_guru') {
                $penginputNama = trim((string)($peg['nama'] ?? 'Guru'));
            } elseif (class_exists('Auth') && Auth::name() && Auth::name() !== 'Guest') {
                $penginputNama = trim((string)Auth::name());
            } else {
                $penginputNama = 'Admin Web';
            }
        }

        self::db()->query("
            INSERT INTO `quran_pegawai_hafalan` (
                `pegawai_id`, `tanggal`, `tahap_status`, `jenis_setoran`, `juz`, `surah`,
                `ayat_mulai`, `ayat_selesai`, `jumlah_baris`, `jumlah_halaman`,
                `nilai_predikat`, `penyimak`, `catatan`, `sumber`, `created_by`, `diinput_oleh_nama`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $pegawaiId, $tanggal, $tahap, $jenis, $juz, $surah,
            $ayatMulai, $ayatSelesai, $baris, $halaman,
            $predikat, $penyimak ?: null, $catatan ?: null, $sumberNorm, $userId > 0 ? $userId : 1, $penginputNama,
        ]);

        $newId = (int)self::db()->lastInsertId();
        return self::findSetoranById($newId) ?: ['id' => $newId, 'pegawai_id' => $pegawaiId];
    }

    public static function updateSetoran(int $id, array $data): bool
    {
        self::init();
        $old = self::findSetoranById($id);
        if (!$old) {
            return false;
        }

        $tanggal = trim((string)($data['tanggal'] ?? $old['tanggal']));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = $old['tanggal'];
        }
        $tahap = trim((string)($data['tahap_status'] ?? $old['tahap_status']));
        if (!in_array($tahap, self::STATUS_LIST, true)) {
            $tahap = $old['tahap_status'];
        }
        $jenis = trim((string)($data['jenis_setoran'] ?? $old['jenis_setoran']));
        if (!in_array($jenis, self::JENIS_LIST, true)) {
            $jenis = $old['jenis_setoran'];
        }
        $juz = max(1, min(30, (int)($data['juz'] ?? $old['juz'])));
        $surah = trim((string)($data['surah'] ?? $old['surah'])) ?: $old['surah'];
        $ayatMulai = max(1, (int)($data['ayat_mulai'] ?? $old['ayat_mulai']));
        $ayatSelesai = max($ayatMulai, (int)($data['ayat_selesai'] ?? $old['ayat_selesai']));
        $baris = max(1, (int)($data['jumlah_baris'] ?? $old['jumlah_baris']));
        $halaman = (isset($data['jumlah_halaman']) && (float)$data['jumlah_halaman'] > 0)
            ? round(min(20, (float)$data['jumlah_halaman']), 2)
            : round(max(0.05, $baris / 15), 2);
        $predikat = trim((string)($data['nilai_predikat'] ?? $old['nilai_predikat']));
        if (!in_array($predikat, self::PREDIKAT_LIST, true)) {
            $predikat = $old['nilai_predikat'];
        }
        $penyimak = trim((string)($data['penyimak'] ?? ($old['penyimak'] ?? '')));
        $catatan = trim((string)($data['catatan'] ?? ($old['catatan'] ?? '')));

        self::db()->query("
            UPDATE `quran_pegawai_hafalan`
            SET `tanggal` = ?, `tahap_status` = ?, `jenis_setoran` = ?, `juz` = ?, `surah` = ?,
                `ayat_mulai` = ?, `ayat_selesai` = ?, `jumlah_baris` = ?, `jumlah_halaman` = ?,
                `nilai_predikat` = ?, `penyimak` = ?, `catatan` = ?
            WHERE `id` = ?
        ", [$tanggal, $tahap, $jenis, $juz, $surah, $ayatMulai, $ayatSelesai, $baris, $halaman, $predikat, $penyimak ?: null, $catatan ?: null, $id]);

        return true;
    }

    public static function deleteSetoran(int $id): bool
    {
        self::init();
        $row = self::findSetoranById($id);
        if (!$row) {
            return false;
        }
        self::db()->query("DELETE FROM `quran_pegawai_hafalan` WHERE id = ?", [$id]);
        return true;
    }

    public static function findSetoranById(int $id): ?array
    {
        self::init();
        $row = self::db()->find("
            SELECT h.*, p.nama AS pegawai_nama, p.niy AS pegawai_niy, p.unit_tugas, p.jabatan,
                   COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), 'Tetap') AS pegawai_status_raw,
                   COALESCE(NULLIF(TRIM(h.diinput_oleh_nama), ''), u.full_name, CASE WHEN h.sumber = 'portal_guru' THEN p.nama ELSE 'Admin Web' END) AS penginput_label
            FROM `quran_pegawai_hafalan` h
            JOIN `pegawai` p ON p.id = h.pegawai_id
            LEFT JOIN `users` u ON u.id = h.created_by
            WHERE h.id = ?
            LIMIT 1
        ", [$id]);
        return $row ?: null;
    }

    /**
     * Ambil daftar riwayat setoran hafalan lengkap beserta siapa yang menginput
     */
    public static function getSetoranList(array $filters = [], int $limit = 500): array
    {
        self::init();
        $where = ["p.is_active = 1"];
        $params = [];

        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $uCond = Auth::unitSqlCondition('p.unit_tugas', $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
        }

        if (!empty($filters['pegawai_id'])) {
            $where[] = "h.pegawai_id = ?";
            $params[] = (int)$filters['pegawai_id'];
        }
        if (!empty($filters['unit'])) {
            $where[] = "UPPER(TRIM(COALESCE(p.unit_tugas, ''))) LIKE ?";
            $params[] = '%' . strtoupper(trim((string)$filters['unit'])) . '%';
        }
        if (!empty($filters['tahap_status']) && in_array($filters['tahap_status'], self::STATUS_LIST, true)) {
            $where[] = "h.tahap_status = ?";
            $params[] = $filters['tahap_status'];
        }
        if (!empty($filters['jenis_setoran']) && in_array($filters['jenis_setoran'], self::JENIS_LIST, true)) {
            $where[] = "h.jenis_setoran = ?";
            $params[] = $filters['jenis_setoran'];
        }
        if (!empty($filters['sumber']) && in_array($filters['sumber'], ['portal_guru', 'web_admin'], true)) {
            $where[] = "h.sumber = ?";
            $params[] = $filters['sumber'];
        }
        if (!empty($filters['bulan']) && preg_match('/^\d{4}-\d{2}$/', (string)$filters['bulan'])) {
            $where[] = "DATE_FORMAT(h.tanggal, '%Y-%m') = ?";
            $params[] = $filters['bulan'];
        }
        if (!empty($filters['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['start_date'])) {
            $where[] = "h.tanggal >= ?";
            $params[] = $filters['start_date'];
        }
        if (!empty($filters['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filters['end_date'])) {
            $where[] = "h.tanggal <= ?";
            $params[] = $filters['end_date'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim((string)$filters['q']) . '%';
            $where[] = "(p.nama LIKE ? OR p.niy LIKE ? OR h.surah LIKE ? OR h.penyimak LIKE ? OR COALESCE(h.diinput_oleh_nama, '') LIKE ? OR COALESCE(u.full_name, '') LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $limit = max(1, min(1000, $limit));
        $rows = self::db()->findAll("
            SELECT h.*, p.nama AS pegawai_nama, p.gelar AS pegawai_gelar, p.niy AS pegawai_niy,
                   p.unit_tugas, p.jabatan,
                   COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), 'Tetap') AS pegawai_status_raw,
                   COALESCE(NULLIF(TRIM(h.diinput_oleh_nama), ''), u.full_name, CASE WHEN h.sumber = 'portal_guru' THEN p.nama ELSE 'Admin Web' END) AS penginput_label
            FROM `quran_pegawai_hafalan` h
            JOIN `pegawai` p ON p.id = h.pegawai_id
            LEFT JOIN `users` u ON u.id = h.created_by
            WHERE " . implode(' AND ', $where) . "
            ORDER BY h.tanggal DESC, h.id DESC
            LIMIT {$limit}
        ", $params);

        foreach ($rows as &$r) {
            $r['pegawai_status_norm'] = self::normalizeStatus($r['pegawai_status_raw'] ?? 'Tetap');
        }
        unset($r);
        return $rows;
    }

    /**
     * Ringkasan KPI untuk halaman Riwayat Setoran Hafalan
     */
    public static function getRiwayatSummary(array $setoranRows): array
    {
        $total = count($setoranRows);
        $ziyadah = 0;
        $murajaah = 0;
        $dariMobile = 0;
        $dariWeb = 0;
        $totalHal = 0.0;
        foreach ($setoranRows as $r) {
            if (($r['jenis_setoran'] ?? '') === 'Ziyadah') {
                $ziyadah++;
                $totalHal += (float)($r['jumlah_halaman'] ?? 0);
            } else {
                $murajaah++;
            }
            if (($r['sumber'] ?? '') === 'portal_guru') {
                $dariMobile++;
            } else {
                $dariWeb++;
            }
        }
        return [
            'total'       => $total,
            'ziyadah'     => $ziyadah,
            'murajaah'    => $murajaah,
            'dari_mobile' => $dariMobile,
            'dari_web'    => $dariWeb,
            'total_hal'   => round($totalHal, 2),
        ];
    }

    /**
     * Hitung rekap progres setiap pegawai dari masa Training s.d. saat ini + perbandingan vs Target Status
     */
    public static function getLaporanTargetPegawai(string $unit = '', string $statusFilter = '', string $bulan = '', string $q = ''): array
    {
        self::init();
        $bulan = preg_match('/^\d{4}-\d{2}$/', $bulan) ? $bulan : date('Y-m');
        $targets = self::getTargets();
        $pegawaiList = self::getPegawaiList($unit, $statusFilter, $q);

        if (empty($pegawaiList)) {
            return [
                'rows' => [],
                'summary' => [
                    'total_pegawai' => 0,
                    'tercapai_bulanan' => 0,
                    'tercapai_total' => 0,
                    'total_halaman_ziyadah' => 0.0,
                    'total_juz_ziyadah' => 0.0,
                    'halaman_bulan_ini' => 0.0,
                    'setoran_bulan_ini' => 0,
                    'dari_mobile' => 0,
                    'by_status' => [
                        'Training' => ['pegawai' => 0, 'halaman' => 0.0, 'tercapai' => 0],
                        'Kontrak'  => ['pegawai' => 0, 'halaman' => 0.0, 'tercapai' => 0],
                        'Tetap'    => ['pegawai' => 0, 'halaman' => 0.0, 'tercapai' => 0],
                    ],
                ],
            ];
        }

        $pIds = array_map(fn($p) => (int)$p['id'], $pegawaiList);
        $ph = implode(',', array_fill(0, count($pIds), '?'));

        // Agregasi kumulatif dari Training s.d. saat ini per pegawai
        $aggRows = self::db()->findAll("
            SELECT
                h.pegawai_id,
                COUNT(*) AS total_setoran,
                SUM(CASE WHEN h.jenis_setoran = 'Ziyadah' THEN h.jumlah_halaman ELSE 0 END) AS total_hal_ziyadah,
                SUM(CASE WHEN h.jenis_setoran = 'Murajaah' THEN h.jumlah_halaman ELSE 0 END) AS total_hal_murajaah,
                SUM(CASE WHEN h.jenis_setoran = 'Ziyadah' AND h.tahap_status = 'Training' THEN h.jumlah_halaman ELSE 0 END) AS hal_training,
                SUM(CASE WHEN h.jenis_setoran = 'Ziyadah' AND h.tahap_status = 'Kontrak'  THEN h.jumlah_halaman ELSE 0 END) AS hal_kontrak,
                SUM(CASE WHEN h.jenis_setoran = 'Ziyadah' AND h.tahap_status = 'Tetap'    THEN h.jumlah_halaman ELSE 0 END) AS hal_tetap,
                SUM(CASE WHEN DATE_FORMAT(h.tanggal, '%Y-%m') = ? AND h.jenis_setoran = 'Ziyadah' THEN h.jumlah_halaman ELSE 0 END) AS hal_bulan_ini,
                SUM(CASE WHEN DATE_FORMAT(h.tanggal, '%Y-%m') = ? THEN 1 ELSE 0 END) AS setoran_bulan_ini,
                SUM(CASE WHEN h.sumber = 'portal_guru' THEN 1 ELSE 0 END) AS setoran_mobile,
                MAX(h.tanggal) AS terakhir_setor
            FROM `quran_pegawai_hafalan` h
            WHERE h.pegawai_id IN ({$ph})
            GROUP BY h.pegawai_id
        ", array_merge([$bulan, $bulan], $pIds));

        $aggMap = [];
        foreach ($aggRows as $ar) {
            $aggMap[(int)$ar['pegawai_id']] = $ar;
        }

        // Ambil posisi hafalan Ziyadah terakhir setiap pegawai (Juz, Surah, Ayat)
        $latestRows = self::db()->findAll("
            SELECT h1.pegawai_id, h1.juz, h1.surah, h1.ayat_mulai, h1.ayat_selesai, h1.tanggal, h1.tahap_status, h1.nilai_predikat
            FROM `quran_pegawai_hafalan` h1
            INNER JOIN (
                SELECT pegawai_id, MAX(id) AS max_id
                FROM `quran_pegawai_hafalan`
                WHERE pegawai_id IN ({$ph}) AND jenis_setoran = 'Ziyadah'
                GROUP BY pegawai_id
            ) latest ON latest.max_id = h1.id
        ", $pIds);

        $latestMap = [];
        foreach ($latestRows as $lr) {
            $latestMap[(int)$lr['pegawai_id']] = $lr;
        }

        $outRows = [];
        $summary = [
            'total_pegawai' => count($pegawaiList),
            'tercapai_bulanan' => 0,
            'tercapai_total' => 0,
            'total_halaman_ziyadah' => 0.0,
            'total_juz_ziyadah' => 0.0,
            'halaman_bulan_ini' => 0.0,
            'setoran_bulan_ini' => 0,
            'dari_mobile' => 0,
            'by_status' => [
                'Training' => ['pegawai' => 0, 'halaman' => 0.0, 'tercapai' => 0],
                'Kontrak'  => ['pegawai' => 0, 'halaman' => 0.0, 'tercapai' => 0],
                'Tetap'    => ['pegawai' => 0, 'halaman' => 0.0, 'tercapai' => 0],
            ],
        ];

        foreach ($pegawaiList as $p) {
            $pid = (int)$p['id'];
            $st  = $p['status_norm'];
            $tgt = $targets[$st] ?? $targets['Tetap'];
            $ag  = $aggMap[$pid] ?? [];
            $lt  = $latestMap[$pid] ?? null;

            $halTotal   = round((float)($ag['total_hal_ziyadah'] ?? 0), 2);
            $juzTotal   = round($halTotal / 20, 2);
            $halBulan   = round((float)($ag['hal_bulan_ini'] ?? 0), 2);
            $setorBulan = (int)($ag['setoran_bulan_ini'] ?? 0);
            $halMurajaah = round((float)($ag['total_hal_murajaah'] ?? 0), 2);

            $tgtBulan = max(0.5, (float)$tgt['target_halaman_per_bulan']);
            $tgtTotalHal = max(1.0, (float)$tgt['target_total_halaman']);

            $pctBulan = min(100, round(($halBulan / $tgtBulan) * 100, 1));
            $pctTotal = min(100, round(($halTotal / $tgtTotalHal) * 100, 1));

            $capaiBulan = ($halBulan >= $tgtBulan);
            $capaiTotal = ($halTotal >= $tgtTotalHal);

            if ($capaiBulan) {
                $statusCapaian = 'Tercapai';
            } elseif ($pctBulan >= 50) {
                $statusCapaian = 'Dalam Proses';
            } elseif ($halBulan > 0) {
                $statusCapaian = 'Perlu Percepatan';
            } else {
                $statusCapaian = 'Belum Setor';
            }

            $posisiStr = $lt
                ? ('Juz ' . (int)$lt['juz'] . ' • QS. ' . $lt['surah'] . ' : ' . (int)$lt['ayat_mulai'] . '-' . (int)$lt['ayat_selesai'])
                : 'Belum ada setoran Ziyadah';

            $summary['total_halaman_ziyadah'] += $halTotal;
            $summary['halaman_bulan_ini']     += $halBulan;
            $summary['setoran_bulan_ini']     += $setorBulan;
            $summary['dari_mobile']           += (int)($ag['setoran_mobile'] ?? 0);
            if ($capaiBulan) $summary['tercapai_bulanan']++;
            if ($capaiTotal) $summary['tercapai_total']++;

            if (isset($summary['by_status'][$st])) {
                $summary['by_status'][$st]['pegawai']++;
                $summary['by_status'][$st]['halaman'] += $halTotal;
                if ($capaiBulan) $summary['by_status'][$st]['tercapai']++;
            }

            $outRows[] = [
                'pegawai_id'         => $pid,
                'nama'               => $p['nama_tampil'],
                'niy'                => (string)($p['niy'] ?? '-'),
                'unit_tugas'         => (string)($p['unit_tugas'] ?? '-'),
                'jabatan'            => (string)($p['jabatan'] ?? '-'),
                'status'             => $st,
                'tmt_efektif'        => $p['tmt_efektif'] ?? null,
                'target_bulan_hal'   => $tgtBulan,
                'target_total_juz'   => (float)$tgt['target_total_juz'],
                'target_total_hal'   => $tgtTotalHal,
                'min_setoran_bulan'  => (int)$tgt['minimal_setoran_per_bulan'],
                'hal_training'       => round((float)($ag['hal_training'] ?? 0), 2),
                'hal_kontrak'        => round((float)($ag['hal_kontrak'] ?? 0), 2),
                'hal_tetap'          => round((float)($ag['hal_tetap'] ?? 0), 2),
                'total_hal_ziyadah'  => $halTotal,
                'total_juz_ziyadah'  => $juzTotal,
                'total_hal_murajaah' => $halMurajaah,
                'hal_bulan_ini'      => $halBulan,
                'setoran_bulan_ini'  => $setorBulan,
                'total_setoran'      => (int)($ag['total_setoran'] ?? 0),
                'pct_bulan'          => $pctBulan,
                'pct_total'          => $pctTotal,
                'capai_bulan'        => $capaiBulan,
                'capai_total'        => $capaiTotal,
                'status_capaian'     => $statusCapaian,
                'posisi_terakhir'    => $posisiStr,
                'terakhir_setor'     => $ag['terakhir_setor'] ?? null,
                'latest_detail'      => $lt,
            ];
        }

        $summary['total_halaman_ziyadah'] = round($summary['total_halaman_ziyadah'], 2);
        $summary['total_juz_ziyadah']     = round($summary['total_halaman_ziyadah'] / 20, 2);
        $summary['halaman_bulan_ini']     = round($summary['halaman_bulan_ini'], 2);

        usort($outRows, function ($a, $b) {
            if ($b['total_hal_ziyadah'] != $a['total_hal_ziyadah']) {
                return ($b['total_hal_ziyadah'] <=> $a['total_hal_ziyadah']);
            }
            return strcasecmp($a['nama'], $b['nama']);
        });

        return [
            'rows'    => $outRows,
            'summary' => $summary,
        ];
    }

    /**
     * Data Grafik Pertumbuhan Hafalan Guru (12 bulan terakhir: tambahan bulanan & kumulatif halaman)
     */
    public static function getGrowthChartData(string $unit = '', int $months = 12): array
    {
        self::init();
        $months = max(6, min(24, $months));
        $monthKeys = [];
        $bulanIndo = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];

        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -{$i} months");
            $ym = date('Y-m', $ts);
            $monthKeys[$ym] = [
                'ym' => $ym,
                'label' => ($bulanIndo[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('y', $ts),
                'ziyadah_hal' => 0.0,
                'murajaah_hal' => 0.0,
                'jumlah_setoran' => 0,
                'kumulatif_hal' => 0.0,
            ];
        }

        $firstYm = array_key_first($monthKeys);
        $firstDate = $firstYm . '-01';

        $whereUnit = "p.is_active = 1";
        $paramsBase = [];
        if ($unit !== '') {
            $whereUnit .= " AND UPPER(TRIM(COALESCE(p.unit_tugas, ''))) LIKE ?";
            $paramsBase[] = '%' . strtoupper(trim($unit)) . '%';
        } elseif (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $uCond = Auth::unitSqlCondition('p.unit_tugas', $paramsBase);
            if ($uCond !== '1=1') {
                $whereUnit .= " AND ({$uCond})";
            }
        }

        // Baseline kumulatif sebelum periode 12 bulan
        $baseRow = self::db()->find("
            SELECT COALESCE(SUM(CASE WHEN h.jenis_setoran = 'Ziyadah' THEN h.jumlah_halaman ELSE 0 END), 0) AS base_hal
            FROM `quran_pegawai_hafalan` h
            JOIN `pegawai` p ON p.id = h.pegawai_id
            WHERE {$whereUnit} AND h.tanggal < ?
        ", array_merge($paramsBase, [$firstDate]));
        $runningTotal = (float)($baseRow['base_hal'] ?? 0);

        $rows = self::db()->findAll("
            SELECT
                DATE_FORMAT(h.tanggal, '%Y-%m') AS ym,
                SUM(CASE WHEN h.jenis_setoran = 'Ziyadah' THEN h.jumlah_halaman ELSE 0 END) AS ziyadah_hal,
                SUM(CASE WHEN h.jenis_setoran = 'Murajaah' THEN h.jumlah_halaman ELSE 0 END) AS murajaah_hal,
                COUNT(*) AS jumlah_setoran
            FROM `quran_pegawai_hafalan` h
            JOIN `pegawai` p ON p.id = h.pegawai_id
            WHERE {$whereUnit} AND h.tanggal >= ?
            GROUP BY ym
            ORDER BY ym ASC
        ", array_merge($paramsBase, [$firstDate]));

        foreach ($rows as $r) {
            $ym = (string)$r['ym'];
            if (isset($monthKeys[$ym])) {
                $monthKeys[$ym]['ziyadah_hal']    = round((float)$r['ziyadah_hal'], 2);
                $monthKeys[$ym]['murajaah_hal']   = round((float)$r['murajaah_hal'], 2);
                $monthKeys[$ym]['jumlah_setoran'] = (int)$r['jumlah_setoran'];
            }
        }

        foreach ($monthKeys as &$mk) {
            $runningTotal += $mk['ziyadah_hal'];
            $mk['kumulatif_hal'] = round($runningTotal, 2);
        }
        unset($mk);

        return array_values($monthKeys);
    }

    /**
     * Data ringkasan & riwayat pribadi untuk Portal Guru Mobile (/mobile/hafalan-quran)
     */
    public static function getMobilePersonalData(int $pegawaiId): array
    {
        self::init();
        $targets = self::getTargets();
        $peg = self::db()->find("
            SELECT id, nama, gelar, niy, unit_tugas, jabatan,
                   COALESCE(NULLIF(status_kerja, ''), NULLIF(status_pegawai, ''), 'Tetap') AS status_raw
            FROM `pegawai` WHERE id = ? LIMIT 1
        ", [$pegawaiId]);

        $status = self::normalizeStatus($peg['status_raw'] ?? 'Tetap');
        $tgt = $targets[$status] ?? $targets['Tetap'];
        $bulanIni = date('Y-m');

        $agg = self::db()->find("
            SELECT
                COUNT(*) AS total_setoran,
                COALESCE(SUM(CASE WHEN jenis_setoran = 'Ziyadah' THEN jumlah_halaman ELSE 0 END), 0) AS total_hal_ziyadah,
                COALESCE(SUM(CASE WHEN jenis_setoran = 'Murajaah' THEN jumlah_halaman ELSE 0 END), 0) AS total_hal_murajaah,
                COALESCE(SUM(CASE WHEN jenis_setoran = 'Ziyadah' AND tahap_status = 'Training' THEN jumlah_halaman ELSE 0 END), 0) AS hal_training,
                COALESCE(SUM(CASE WHEN jenis_setoran = 'Ziyadah' AND tahap_status = 'Kontrak'  THEN jumlah_halaman ELSE 0 END), 0) AS hal_kontrak,
                COALESCE(SUM(CASE WHEN jenis_setoran = 'Ziyadah' AND tahap_status = 'Tetap'    THEN jumlah_halaman ELSE 0 END), 0) AS hal_tetap,
                COALESCE(SUM(CASE WHEN DATE_FORMAT(tanggal, '%Y-%m') = ? AND jenis_setoran = 'Ziyadah' THEN jumlah_halaman ELSE 0 END), 0) AS hal_bulan_ini,
                COALESCE(SUM(CASE WHEN DATE_FORMAT(tanggal, '%Y-%m') = ? THEN 1 ELSE 0 END), 0) AS setoran_bulan_ini
            FROM `quran_pegawai_hafalan`
            WHERE pegawai_id = ?
        ", [$bulanIni, $bulanIni, $pegawaiId]) ?: [];

        $latest = self::db()->find("
            SELECT * FROM `quran_pegawai_hafalan`
            WHERE pegawai_id = ? AND jenis_setoran = 'Ziyadah'
            ORDER BY tanggal DESC, id DESC
            LIMIT 1
        ", [$pegawaiId]);

        $records = self::db()->findAll("
            SELECT h.*,
                   COALESCE(NULLIF(TRIM(h.diinput_oleh_nama), ''), u.full_name, CASE WHEN h.sumber = 'portal_guru' THEN p.nama ELSE 'Admin Web' END) AS penginput_label
            FROM `quran_pegawai_hafalan` h
            JOIN `pegawai` p ON p.id = h.pegawai_id
            LEFT JOIN `users` u ON u.id = h.created_by
            WHERE h.pegawai_id = ?
            ORDER BY h.tanggal DESC, h.id DESC
            LIMIT 80
        ", [$pegawaiId]);

        $halTotal = round((float)($agg['total_hal_ziyadah'] ?? 0), 2);
        $halBulan = round((float)($agg['hal_bulan_ini'] ?? 0), 2);
        $tgtBulan = max(0.5, (float)$tgt['target_halaman_per_bulan']);
        $tgtTotal = max(1.0, (float)$tgt['target_total_halaman']);

        return [
            'pegawai' => $peg,
            'status'  => $status,
            'target'  => $tgt,
            'summary' => [
                'total_hal_ziyadah'  => $halTotal,
                'total_juz_ziyadah'  => round($halTotal / 20, 2),
                'total_hal_murajaah' => round((float)($agg['total_hal_murajaah'] ?? 0), 2),
                'hal_training'       => round((float)($agg['hal_training'] ?? 0), 2),
                'hal_kontrak'        => round((float)($agg['hal_kontrak'] ?? 0), 2),
                'hal_tetap'          => round((float)($agg['hal_tetap'] ?? 0), 2),
                'hal_bulan_ini'      => $halBulan,
                'setoran_bulan_ini'  => (int)($agg['setoran_bulan_ini'] ?? 0),
                'total_setoran'      => (int)($agg['total_setoran'] ?? 0),
                'pct_bulan'          => min(100, round(($halBulan / $tgtBulan) * 100, 1)),
                'pct_total'          => min(100, round(($halTotal / $tgtTotal) * 100, 1)),
                'posisi_terakhir'    => $latest
                    ? ('Juz ' . (int)$latest['juz'] . ' • QS. ' . $latest['surah'] . ' : ' . (int)$latest['ayat_mulai'] . '-' . (int)$latest['ayat_selesai'])
                    : 'Belum ada setoran Ziyadah',
            ],
            'records' => $records,
        ];
    }

    public static function formatTanggalIndo(?string $dateStr): string
    {
        if (!$dateStr) {
            return '-';
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return (string)$dateStr;
        }
        $bln = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
        return date('d', $ts) . ' ' . ($bln[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    }

    /* =========================================================================
       PENGATURAN GRUP QUR'AN PEGAWAI (KETUA & ANGGOTA — DRAG & DROP)
       ========================================================================= */

    /**
     * Ambil seluruh Grup Qur'an beserta data Ketua dan daftar Anggotanya
     */
    public static function getGrupList(): array
    {
        self::init();
        $groups = self::db()->findAll("
            SELECT g.*,
                   pk.nama AS ketua_nama, pk.gelar AS ketua_gelar, pk.unit_tugas AS ketua_unit, pk.jabatan AS ketua_jabatan,
                   COALESCE(NULLIF(pk.status_kerja, ''), NULLIF(pk.status_pegawai, ''), 'Tetap') AS ketua_status_raw
            FROM `quran_pegawai_grup` g
            LEFT JOIN `pegawai` pk ON pk.id = g.ketua_pegawai_id
            WHERE g.is_active = 1
            ORDER BY g.id ASC
        ");

        if (empty($groups)) {
            return [];
        }

        $gIds = array_map(fn($g) => (int)$g['id'], $groups);
        $ph = implode(',', array_fill(0, count($gIds), '?'));
        $members = self::db()->findAll("
            SELECT a.grup_id, a.pegawai_id, p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan,
                   COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), 'Tetap') AS status_raw
            FROM `quran_pegawai_grup_anggota` a
            JOIN `pegawai` p ON p.id = a.pegawai_id
            WHERE a.grup_id IN ({$ph}) AND p.is_active = 1
            ORDER BY p.nama ASC
        ", $gIds);

        $membersByGrup = [];
        foreach ($members as $m) {
            $gid = (int)$m['grup_id'];
            $membersByGrup[$gid][] = [
                'pegawai_id'  => (int)$m['pegawai_id'],
                'nama'        => trim((string)$m['nama'] . (!empty($m['gelar']) ? ', ' . $m['gelar'] : '')),
                'niy'         => (string)($m['niy'] ?? '-'),
                'unit_tugas'  => (string)($m['unit_tugas'] ?? '-'),
                'jabatan'     => (string)($m['jabatan'] ?? '-'),
                'status_norm' => self::normalizeStatus($m['status_raw'] ?? 'Tetap'),
            ];
        }

        $out = [];
        foreach ($groups as $g) {
            $gid = (int)$g['id'];
            $ketuaId = !empty($g['ketua_pegawai_id']) ? (int)$g['ketua_pegawai_id'] : 0;
            $out[] = [
                'id'         => $gid,
                'nama_grup'  => (string)$g['nama_grup'],
                'unit'       => (string)($g['unit'] ?? ''),
                'keterangan' => (string)($g['keterangan'] ?? ''),
                'ketua'      => $ketuaId > 0 && !empty($g['ketua_nama']) ? [
                    'pegawai_id'  => $ketuaId,
                    'nama'        => trim((string)$g['ketua_nama'] . (!empty($g['ketua_gelar']) ? ', ' . $g['ketua_gelar'] : '')),
                    'unit_tugas'  => (string)($g['ketua_unit'] ?? '-'),
                    'jabatan'     => (string)($g['ketua_jabatan'] ?? '-'),
                    'status_norm' => self::normalizeStatus($g['ketua_status_raw'] ?? 'Tetap'),
                ] : null,
                'anggota'    => $membersByGrup[$gid] ?? [],
            ];
        }
        return $out;
    }

    public static function saveGrup(array $post, int $userId = 1): int
    {
        self::init();
        $id = (int)($post['id'] ?? 0);
        $nama = trim((string)($post['nama_grup'] ?? ''));
        if ($nama === '') {
            throw new InvalidArgumentException('Nama Grup Qur\'an wajib diisi.');
        }
        $ketuaId = (int)($post['ketua_pegawai_id'] ?? 0);
        if ($ketuaId <= 0) {
            throw new InvalidArgumentException('Ketua Grup wajib dipilih agar dapat menginput setoran hafalan anggota di Portal Mobile.');
        }
        $unit = trim((string)($post['unit'] ?? ''));
        $ket  = trim((string)($post['keterangan'] ?? ''));

        if ($id > 0) {
            self::db()->query("
                UPDATE `quran_pegawai_grup`
                SET `nama_grup` = ?, `unit` = ?, `keterangan` = ?
                WHERE `id` = ?
            ", [$nama, $unit ?: null, $ket ?: null, $id]);
            self::setGrupKetua($id, $ketuaId);
            return $id;
        }

        self::db()->query("
            INSERT INTO `quran_pegawai_grup` (`nama_grup`, `ketua_pegawai_id`, `unit`, `keterangan`, `is_active`, `created_by`)
            VALUES (?, ?, ?, ?, 1, ?)
        ", [$nama, $ketuaId, $unit ?: null, $ket ?: null, $userId > 0 ? $userId : 1]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteGrup(int $grupId): bool
    {
        self::init();
        self::db()->query("DELETE FROM `quran_pegawai_grup_anggota` WHERE grup_id = ?", [$grupId]);
        self::db()->query("DELETE FROM `quran_pegawai_grup` WHERE id = ?", [$grupId]);
        return true;
    }

    public static function setGrupKetua(int $grupId, ?int $pegawaiId): bool
    {
        self::init();
        if ($grupId <= 0) {
            return false;
        }
        $pid = ($pegawaiId !== null && $pegawaiId > 0) ? $pegawaiId : null;
        self::db()->query("UPDATE `quran_pegawai_grup` SET `ketua_pegawai_id` = ? WHERE `id` = ?", [$pid, $grupId]);
        // Jika pegawai tersebut sebelumnya anggota di grup yang sama, keluarkan dari daftar anggota agar tidak ganda
        if ($pid !== null) {
            self::db()->query("DELETE FROM `quran_pegawai_grup_anggota` WHERE `grup_id` = ? AND `pegawai_id` = ?", [$grupId, $pid]);
        }
        return true;
    }

    public static function addGrupAnggota(int $grupId, int $pegawaiId): bool
    {
        self::init();
        if ($grupId <= 0 || $pegawaiId <= 0) {
            return false;
        }
        // Jangan masukkan jika dia sudah jadi Ketua di grup yang sama
        $g = self::db()->find("SELECT ketua_pegawai_id FROM `quran_pegawai_grup` WHERE id = ? LIMIT 1", [$grupId]);
        if (!$g) {
            return false;
        }
        if ((int)($g['ketua_pegawai_id'] ?? 0) === $pegawaiId) {
            // Jika di-drag dari Ketua ke Anggota, kosongkan posisi ketua lalu jadikan anggota
            self::db()->query("UPDATE `quran_pegawai_grup` SET `ketua_pegawai_id` = NULL WHERE `id` = ?", [$grupId]);
        }
        self::db()->query("INSERT IGNORE INTO `quran_pegawai_grup_anggota` (`grup_id`, `pegawai_id`) VALUES (?, ?)", [$grupId, $pegawaiId]);
        return true;
    }

    public static function removeGrupAnggota(int $grupId, int $pegawaiId): bool
    {
        self::init();
        self::db()->query("DELETE FROM `quran_pegawai_grup_anggota` WHERE `grup_id` = ? AND `pegawai_id` = ?", [$grupId, $pegawaiId]);
        return true;
    }

    public static function moveGrupAnggota(int $fromGrupId, int $toGrupId, int $pegawaiId): bool
    {
        self::init();
        if ($fromGrupId > 0 && $fromGrupId !== $toGrupId) {
            self::removeGrupAnggota($fromGrupId, $pegawaiId);
        }
        return self::addGrupAnggota($toGrupId, $pegawaiId);
    }

    /**
     * Ambil daftar grup & anggota yang dipimpin oleh seorang Ketua Grup (untuk Portal Guru Mobile)
     */
    public static function getKetuaManagedData(int $ketuaPegawaiId): array
    {
        self::init();
        if ($ketuaPegawaiId <= 0) {
            return ['is_ketua' => false, 'groups' => [], 'members' => [], 'member_records' => []];
        }

        $groups = self::db()->findAll("
            SELECT id, nama_grup, unit, keterangan
            FROM `quran_pegawai_grup`
            WHERE is_active = 1 AND ketua_pegawai_id = ?
            ORDER BY id ASC
        ", [$ketuaPegawaiId]);

        if (empty($groups)) {
            return ['is_ketua' => false, 'groups' => [], 'members' => [], 'member_records' => []];
        }

        $gIds = array_map(fn($g) => (int)$g['id'], $groups);
        $ph = implode(',', array_fill(0, count($gIds), '?'));

        $memberRows = self::db()->findAll("
            SELECT DISTINCT p.id AS pegawai_id, p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan,
                   COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), 'Tetap') AS status_raw,
                   g.nama_grup
            FROM `quran_pegawai_grup_anggota` a
            JOIN `quran_pegawai_grup` g ON g.id = a.grup_id
            JOIN `pegawai` p ON p.id = a.pegawai_id
            WHERE a.grup_id IN ({$ph}) AND p.is_active = 1
            ORDER BY p.nama ASC
        ", $gIds);

        $members = [];
        $memberIds = [];
        $targets = self::getTargets();
        $bulanIni = date('Y-m');

        foreach ($memberRows as $mr) {
            $pid = (int)$mr['pegawai_id'];
            if (isset($members[$pid])) {
                continue;
            }
            $memberIds[] = $pid;
            $st = self::normalizeStatus($mr['status_raw'] ?? 'Tetap');
            $tgt = $targets[$st] ?? $targets['Tetap'];
            $members[$pid] = [
                'pegawai_id'       => $pid,
                'nama'             => trim((string)$mr['nama'] . (!empty($mr['gelar']) ? ', ' . $mr['gelar'] : '')),
                'unit_tugas'       => (string)($mr['unit_tugas'] ?? '-'),
                'status'           => $st,
                'nama_grup'        => (string)$mr['nama_grup'],
                'target_bulan_hal' => (float)$tgt['target_halaman_per_bulan'],
                'target_total_juz' => (float)$tgt['target_total_juz'],
                'total_hal'        => 0.0,
                'total_juz'        => 0.0,
                'hal_bulan_ini'    => 0.0,
                'posisi_terakhir'  => 'Belum ada setoran Ziyadah',
            ];
        }

        $memberRecords = [];
        if (!empty($memberIds)) {
            $mph = implode(',', array_fill(0, count($memberIds), '?'));
            $aggs = self::db()->findAll("
                SELECT pegawai_id,
                       COALESCE(SUM(CASE WHEN jenis_setoran = 'Ziyadah' THEN jumlah_halaman ELSE 0 END), 0) AS total_hal,
                       COALESCE(SUM(CASE WHEN DATE_FORMAT(tanggal, '%Y-%m') = ? AND jenis_setoran = 'Ziyadah' THEN jumlah_halaman ELSE 0 END), 0) AS hal_bulan
                FROM `quran_pegawai_hafalan`
                WHERE pegawai_id IN ({$mph})
                GROUP BY pegawai_id
            ", array_merge([$bulanIni], $memberIds));
            foreach ($aggs as $ag) {
                $pid = (int)$ag['pegawai_id'];
                if (isset($members[$pid])) {
                    $members[$pid]['total_hal']     = round((float)$ag['total_hal'], 2);
                    $members[$pid]['total_juz']     = round((float)$ag['total_hal'] / 20, 2);
                    $members[$pid]['hal_bulan_ini'] = round((float)$ag['hal_bulan'], 2);
                }
            }

            $latests = self::db()->findAll("
                SELECT h1.pegawai_id, h1.juz, h1.surah, h1.ayat_mulai, h1.ayat_selesai
                FROM `quran_pegawai_hafalan` h1
                INNER JOIN (
                    SELECT pegawai_id, MAX(id) AS max_id
                    FROM `quran_pegawai_hafalan`
                    WHERE pegawai_id IN ({$mph}) AND jenis_setoran = 'Ziyadah'
                    GROUP BY pegawai_id
                ) x ON x.max_id = h1.id
            ", $memberIds);
            foreach ($latests as $lt) {
                $pid = (int)$lt['pegawai_id'];
                if (isset($members[$pid])) {
                    $members[$pid]['posisi_terakhir'] = 'Juz ' . (int)$lt['juz'] . ' • QS. ' . $lt['surah'] . ' : ' . (int)$lt['ayat_mulai'] . '-' . (int)$lt['ayat_selesai'];
                }
            }

            $memberRecords = self::db()->findAll("
                SELECT h.*, p.nama AS pegawai_nama,
                       COALESCE(NULLIF(TRIM(h.diinput_oleh_nama), ''), u.full_name, CASE WHEN h.sumber = 'portal_guru' THEN p.nama ELSE 'Admin Web' END) AS penginput_label
                FROM `quran_pegawai_hafalan` h
                JOIN `pegawai` p ON p.id = h.pegawai_id
                LEFT JOIN `users` u ON u.id = h.created_by
                WHERE h.pegawai_id IN ({$mph})
                ORDER BY h.tanggal DESC, h.id DESC
                LIMIT 100
            ", $memberIds);
        }

        return [
            'is_ketua'       => true,
            'groups'         => $groups,
            'members'        => array_values($members),
            'member_records' => $memberRecords,
        ];
    }

    /**
     * Cek keanggotaan grup milik pegawai biasa (siapa Ketuanya)
     */
    public static function getMemberGroupInfo(int $pegawaiId): ?array
    {
        self::init();
        if ($pegawaiId <= 0) {
            return null;
        }
        $row = self::db()->find("
            SELECT g.id, g.nama_grup, g.ketua_pegawai_id, pk.nama AS ketua_nama, pk.gelar AS ketua_gelar
            FROM `quran_pegawai_grup_anggota` a
            JOIN `quran_pegawai_grup` g ON g.id = a.grup_id
            LEFT JOIN `pegawai` pk ON pk.id = g.ketua_pegawai_id
            WHERE a.pegawai_id = ? AND g.is_active = 1
            LIMIT 1
        ", [$pegawaiId]);
        if (!$row) {
            return null;
        }
        return [
            'grup_id'    => (int)$row['id'],
            'nama_grup'  => (string)$row['nama_grup'],
            'ketua_id'   => (int)($row['ketua_pegawai_id'] ?? 0),
            'ketua_nama' => !empty($row['ketua_nama'])
                ? trim((string)$row['ketua_nama'] . (!empty($row['ketua_gelar']) ? ', ' . $row['ketua_gelar'] : ''))
                : 'Belum ditentukan',
        ];
    }

    /**
     * Validasi apakah Ketua Grup berwenang menginput hafalan untuk $targetPegawaiId
     */
    public static function canKetuaInputForPegawai(int $ketuaPegawaiId, int $targetPegawaiId): bool
    {
        self::init();
        if ($ketuaPegawaiId <= 0 || $targetPegawaiId <= 0) {
            return false;
        }
        $row = self::db()->find("
            SELECT 1
            FROM `quran_pegawai_grup` g
            JOIN `quran_pegawai_grup_anggota` a ON a.grup_id = g.id
            WHERE g.is_active = 1
              AND g.ketua_pegawai_id = ?
              AND a.pegawai_id = ?
            LIMIT 1
        ", [$ketuaPegawaiId, $targetPegawaiId]);
        return (bool)$row;
    }
}
