<?php
/**
 * KeterlambatanSiswaModel - Modul Kelola Keterlambatan Siswa (Group Kesiswaan)
 * Portal BIP
 *
 * Terhubung langsung (dua arah real-time) dengan fitur Catatan Keterlambatan Siswa
 * pada Portal Guru Mobile (/mobile/keterlambatan-siswa) melalui tabel `keterlambatan_siswa`.
 */

class KeterlambatanSiswaModel
{
    private static bool $initialized = false;

    public const STATUS_LIST = [
        'Selesai Dibina',
        'Peringatan',
        'Panggilan Ortu',
    ];

    public const ALASAN_PRESETS = [
        'Macet Lalu Lintas',
        'Bangun Kesiangan',
        'Hujan Deras di Perjalanan',
        'Kendaraan Mogok / Ban Bocor',
        'Urusan Keluarga Mendesak',
        'Antar Jemput Terlambat',
        'Lainnya / Tanpa Alasan Jelas',
    ];

    public const TINDAKAN_PRESETS = [
        'Teguran Lisan & Pembacaan Doa',
        'Pencatatan di Buku Piket',
        'Tugas Tambahan / Piket Kebersihan',
        'Hafalan Surat Pendek (Juz 30)',
        'Pembinaan Guru BK / Wali Kelas',
        'Pemberitahuan / Panggilan Orang Tua',
        'Pencatatan Poin Pelanggaran',
        'Diizinkan Langsung Masuk Kelas',
    ];

    public static function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Normalisasi kode unit/jenjang secara konsisten (PAUD, SD, SMP, SMA)
     */
    public static function normalizeUnit(?string $raw): string
    {
        $u = strtoupper(trim((string)$raw));
        if ($u === '') {
            return '';
        }
        $u = preg_replace('/\s+/', ' ', $u);
        if (in_array($u, ['PAUD', 'TK', 'KB', 'PAUD IT', 'TK IT', 'PAUD/TK', 'TK/PAUD'], true) || preg_match('/^(PAUD|TK|KB)\b/', $u)) {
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
        return $u;
    }

    /**
     * Deteksi unit dari teks jenjang atau nama kelas (misal "Kelas 7A" -> SMP, "1 Abu Bakar" -> SD, "X IPA" -> SMA)
     */
    public static function detectUnit(?string $unitRaw = '', ?string $kelasRaw = ''): string
    {
        $u = self::normalizeUnit($unitRaw);
        if (in_array($u, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            return $u;
        }
        $k = strtoupper(trim((string)$kelasRaw));
        if ($k === '') {
            return '';
        }
        if (preg_match('/\b(PAUD|TK|KB|PLAYGROUP|TKA|TKB)\b/', $k)) {
            return 'PAUD';
        }
        if (preg_match('/\b(SMA|XII|XI|10|11|12)\b/', $k) || preg_match('/^X(\s|$|[A-Z0-9-])/', $k)) {
            return 'SMA';
        }
        if (preg_match('/\b(SMP|IX|VIII|VII|7|8|9)\b/', $k) || preg_match('/\b(7|8|9)[A-Z]\b/', $k)) {
            return 'SMP';
        }
        if (preg_match('/\b(SD|[1-6])\b/', $k) || preg_match('/\b[1-6][A-Z]\b/', $k)) {
            return 'SD';
        }
        return '';
    }

    /**
     * Inisialisasi skema tabel & migrasi idempoten (dilindungi schema stamp)
     */
    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $hasStamp = class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('keterlambatan_siswa', 'v2');
        if ($hasStamp) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `keterlambatan_siswa` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `kode_keterlambatan` VARCHAR(30) NOT NULL,
                    `siswa_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                    `guru_pencatat_id` INT(11) NOT NULL DEFAULT 1,
                    `guru_pencatat_nama` VARCHAR(150) DEFAULT NULL,
                    `unit` VARCHAR(30) DEFAULT NULL,
                    `nama_siswa` VARCHAR(100) NOT NULL,
                    `nisn` VARCHAR(30) DEFAULT NULL,
                    `kelas` VARCHAR(50) NOT NULL,
                    `tanggal` DATE NOT NULL,
                    `jam_kedatangan` TIME NOT NULL,
                    `menit_terlambat` INT(11) NOT NULL DEFAULT 15,
                    `alasan` VARCHAR(255) NOT NULL,
                    `tindakan_pembinaan` VARCHAR(255) NOT NULL,
                    `catatan` TEXT DEFAULT NULL,
                    `status` ENUM('Selesai Dibina','Peringatan','Panggilan Ortu') DEFAULT 'Selesai Dibina',
                    `sumber` ENUM('portal_guru','web_admin') NOT NULL DEFAULT 'web_admin',
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `kode_keterlambatan` (`kode_keterlambatan`),
                    KEY `guru_pencatat_id` (`guru_pencatat_id`),
                    KEY `tanggal` (`tanggal`),
                    KEY `kelas` (`kelas`),
                    KEY `idx_ks_tanggal_kelas` (`tanggal`, `kelas`),
                    KEY `idx_ks_nisn` (`nisn`),
                    KEY `idx_ks_status` (`status`),
                    KEY `idx_ks_siswa_id` (`siswa_id`),
                    KEY `idx_ks_unit` (`unit`),
                    KEY `idx_ks_sumber` (`sumber`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Migrasi idempoten untuk tabel lama yang sudah ada sebelumnya
            $cols = $pdo->query("SHOW COLUMNS FROM `keterlambatan_siswa`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('siswa_id', $cols, true)) {
                $pdo->exec("ALTER TABLE `keterlambatan_siswa` ADD COLUMN `siswa_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `kode_keterlambatan`, ADD INDEX `idx_ks_siswa_id` (`siswa_id`)");
            }
            if (!in_array('guru_pencatat_nama', $cols, true)) {
                $pdo->exec("ALTER TABLE `keterlambatan_siswa` ADD COLUMN `guru_pencatat_nama` VARCHAR(150) DEFAULT NULL AFTER `guru_pencatat_id`");
            }
            if (!in_array('unit', $cols, true)) {
                $pdo->exec("ALTER TABLE `keterlambatan_siswa` ADD COLUMN `unit` VARCHAR(30) DEFAULT NULL AFTER `guru_pencatat_nama`, ADD INDEX `idx_ks_unit` (`unit`)");
            }
            if (!in_array('sumber', $cols, true)) {
                $pdo->exec("ALTER TABLE `keterlambatan_siswa` ADD COLUMN `sumber` ENUM('portal_guru','web_admin') NOT NULL DEFAULT 'web_admin' AFTER `status`, ADD INDEX `idx_ks_sumber` (`sumber`)");
            }
            if (!in_array('updated_at', $cols, true)) {
                $pdo->exec("ALTER TABLE `keterlambatan_siswa` ADD COLUMN `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`");
            }

            // Bersihkan data dummy lama (TRL-001 s/d TRL-004 tanpa siswa_id real) agar seluruh data 100% real dari tabel siswa
            self::purgeDummyRecords();

            // Backfill unit pada baris lama yang kolom unit-nya masih kosong
            try {
                $emptyUnitRows = self::db()->findAll("SELECT id, siswa_id, nisn, kelas FROM `keterlambatan_siswa` WHERE unit IS NULL OR TRIM(unit) = '' LIMIT 500");
                foreach ($emptyUnitRows as $er) {
                    $detUnit = self::detectUnit('', $er['kelas'] ?? '');
                    if ($detUnit !== '') {
                        self::db()->query("UPDATE `keterlambatan_siswa` SET unit = ? WHERE id = ?", [$detUnit, (int)$er['id']]);
                    }
                }
            } catch (Throwable $e) {}

            self::ensureModuleAndPermissions();

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('keterlambatan_siswa', 'v2');
            }
        } catch (Throwable $e) {
            error_log('KeterlambatanSiswaModel init error: ' . $e->getMessage());
        }
    }

    /**
     * Hapus catatan dummy bawaan versi awal (yang tidak terhubung ke master `siswa`)
     */
    public static function purgeDummyRecords(): int
    {
        try {
            $pdo = self::db()->getConnection();
            $stmt = $pdo->prepare("
                DELETE FROM `keterlambatan_siswa`
                WHERE `siswa_id` IS NULL
                  AND `kode_keterlambatan` IN ('TRL-001', 'TRL-002', 'TRL-003', 'TRL-004')
                  AND `nama_siswa` IN ('Ahmad Fadhil', 'Bima Pratama', 'Chandra Wijaya', 'Dewi Anggraini')
            ");
            $stmt->execute();
            return (int)$stmt->rowCount();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Daftarkan modul Kelola Keterlambatan Siswa ke Group Kesiswaan & permission RBAC secara idempoten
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
            $mod = self::db()->find("SELECT id, name FROM `modules` WHERE slug = 'kelola-keterlambatan-siswa' LIMIT 1");
            if ($mod) {
                $moduleId = (int)$mod['id'];
            } else {
                $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>';
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola Keterlambatan Siswa', 'kelola-keterlambatan-siswa', 'Pencatatan, monitoring, pembinaan, dan rekap keterlambatan siswa yang terhubung langsung dengan Portal Guru Mobile.', 'Kesiswaan', ?, '#E11D48', '/kelola-keterlambatan-siswa', 21, 1, NOW(), NOW())
                ", [$iconSvg]);
                $moduleId = (int)self::db()->lastInsertId();
            }

            $perms = [
                ['keterlambatan_siswa.dashboard',     'Dashboard Keterlambatan Siswa',        'Melihat ringkasan harian, peringatan >=3x terlambat & grafik'],
                ['keterlambatan_siswa.data.view',     'Lihat Data Keterlambatan',             'Melihat riwayat catatan keterlambatan siswa (Web & Portal Guru)'],
                ['keterlambatan_siswa.data.create',   'Catat Keterlambatan Siswa',            'Menginput pencatatan keterlambatan siswa baru'],
                ['keterlambatan_siswa.data.update',   'Edit & Tindak Lanjut Pembinaan',       'Memperbarui keterangan, status pembinaan & tindak lanjut'],
                ['keterlambatan_siswa.data.delete',   'Hapus Data Keterlambatan',             'Menghapus catatan keterlambatan siswa'],
                ['keterlambatan_siswa.data.approve',  'Verifikasi Pembinaan & Panggilan Ortu','Memverifikasi tindak lanjut pembinaan & surat panggilan orang tua'],
                ['keterlambatan_siswa.rekap.view',    'Lihat Rekap & Ranking Siswa',          'Melihat rekap bulanan, ranking keterlambatan & grafik persentase'],
                ['keterlambatan_siswa.rekap.export',  'Cetak Laporan F4 & Export Excel',      'Mencetak laporan bulanan per kelas F4 & export Excel'],
            ];

            $permIds = [];
            foreach ($perms as [$slug, $name, $desc]) {
                $pRow = self::db()->find("SELECT id, module_id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if (!$pRow) {
                    self::db()->query("INSERT INTO `permissions` (`name`, `slug`, `description`, `module_id`, `created_at`) VALUES (?, ?, ?, ?, NOW())", [$name, $slug, $desc, $moduleId]);
                    $pid = (int)self::db()->lastInsertId();
                } else {
                    $pid = (int)$pRow['id'];
                    if ((int)($pRow['module_id'] ?? 0) !== $moduleId) {
                        self::db()->query("UPDATE `permissions` SET `name` = ?, `description` = ?, `module_id` = ? WHERE id = ?", [$name, $desc, $moduleId, $pid]);
                    }
                }
                $permIds[] = $pid;
                $link = self::db()->find("SELECT module_id FROM `module_permissions` WHERE module_id = ? AND permission_id = ? LIMIT 1", [$moduleId, $pid]);
                if (!$link) {
                    self::db()->query("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$moduleId, $pid]);
                }
            }

            try {
                $adminRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('super_admin','super-admin','admin','operator')")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($adminRoles as $rid) {
                    foreach ($permIds as $pid) {
                        $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)")->execute([(int)$rid, (int)$pid]);
                    }
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            error_log('KeterlambatanSiswaModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    /**
     * Kondisi SQL pembatasan RBAC Jenjang/Unit pada kolom `ks.unit`
     */
    private static function buildUnitScopeSql(string $col, array &$params): string
    {
        if (!class_exists('Auth') || !Auth::isJenjangRestricted()) {
            return '1=1';
        }
        $allowed = [];
        foreach (Auth::getAllowedJenjang() as $j) {
            $norm = self::normalizeUnit($j);
            if ($norm !== '' && !in_array($norm, $allowed, true)) {
                $allowed[] = $norm;
            }
        }
        if (empty($allowed)) {
            return '1=1';
        }
        $ph = implode(',', array_fill(0, count($allowed), '?'));
        foreach ($allowed as $a) {
            $params[] = $a;
        }
        return "({$col} IS NULL OR TRIM({$col}) = '' OR UPPER(TRIM({$col})) IN ({$ph}))";
    }

    /**
     * Generate kode unik keterlambatan (misal TRL-20261208-001)
     */
    public static function generateKode(string $tanggal): string
    {
        $ymd = preg_replace('/\D+/', '', $tanggal) ?: date('Ymd');
        $prefix = 'TRL-' . $ymd . '-';
        $row = self::db()->find("SELECT COUNT(*) AS cnt FROM `keterlambatan_siswa` WHERE kode_keterlambatan LIKE ?", [$prefix . '%']);
        $seq = (int)($row['cnt'] ?? 0) + 1;
        for ($i = 0; $i < 20; $i++) {
            $cand = $prefix . str_pad((string)($seq + $i), 3, '0', STR_PAD_LEFT);
            $exists = self::db()->find("SELECT id FROM `keterlambatan_siswa` WHERE kode_keterlambatan = ? LIMIT 1", [$cand]);
            if (!$exists) {
                return $cand;
            }
        }
        return $prefix . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    /**
     * Cari data siswa aktif untuk autocomplete / live search dropdown (dipakai di Web Admin & Portal Guru Mobile)
     */
    public static function searchSiswa(string $query = '', string $unit = '', string $kelas = '', int $limit = 35): array
    {
        $limit = max(10, min(80, $limit));
        $qTrim = trim($query);
        $unitNorm = self::normalizeUnit($unit);
        $kelasTrim = trim($kelas);

        try {
            $taRow = self::db()->find("SELECT id FROM `tahun_akademik` WHERE is_active = 1 LIMIT 1");
            $taId = (int)($taRow['id'] ?? 0);

            $where = ["is_active = 1", "(status_siswa = 'Aktif' OR status_siswa IS NULL)"];
            $params = [];

            if ($taId > 0) {
                $cntTa = self::db()->find("SELECT COUNT(*) AS c FROM `siswa` WHERE is_active = 1 AND tahun_akademik_id = ?", [$taId]);
                if ((int)($cntTa['c'] ?? 0) > 0) {
                    $where[] = "tahun_akademik_id = ?";
                    $params[] = $taId;
                }
            }

            if ($unitNorm !== '' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                if ($unitNorm === 'PAUD') {
                    $where[] = "UPPER(TRIM(jenjang)) IN ('PAUD','TK','KB')";
                } else {
                    $where[] = "UPPER(TRIM(jenjang)) = ?";
                    $params[] = $unitNorm;
                }
            } elseif (class_exists('Auth') && Auth::isJenjangRestricted()) {
                $allowed = [];
                foreach (Auth::getAllowedJenjang() as $j) {
                    $n = self::normalizeUnit($j);
                    if ($n !== '') {
                        $allowed[] = $n;
                        if ($n === 'PAUD') {
                            $allowed[] = 'TK';
                            $allowed[] = 'KB';
                        }
                    }
                }
                if (!empty($allowed)) {
                    $allowed = array_values(array_unique($allowed));
                    $ph = implode(',', array_fill(0, count($allowed), '?'));
                    $where[] = "UPPER(TRIM(jenjang)) IN ({$ph})";
                    foreach ($allowed as $a) {
                        $params[] = $a;
                    }
                }
            }

            if ($kelasTrim !== '' && strtolower($kelasTrim) !== 'all') {
                $where[] = "LOWER(TRIM(kelas)) = LOWER(?)";
                $params[] = $kelasTrim;
            }

            if ($qTrim !== '') {
                $like = '%' . $qTrim . '%';
                $where[] = "(nama_lengkap LIKE ? OR nama LIKE ? OR nis LIKE ? OR nisn LIKE ? OR kelas LIKE ?)";
                array_push($params, $like, $like, $like, $like, $like);
            }

            $rows = self::db()->findAll("
                SELECT id, nis, nisn, nama_lengkap, nama, jenjang, kelas, nama_ayah, nama_ibu, no_hp
                FROM `siswa`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY kelas ASC, COALESCE(NULLIF(TRIM(nama_lengkap), ''), nama) ASC
                LIMIT {$limit}
            ", $params);

            $out = [];
            foreach ($rows as $r) {
                $nama = trim((string)($r['nama_lengkap'] ?: ($r['nama'] ?? '')));
                if ($nama === '') {
                    continue;
                }
                $kls = trim((string)($r['kelas'] ?? ''));
                $uDet = self::detectUnit($r['jenjang'] ?? '', $kls);
                $ayah = trim((string)($r['nama_ayah'] ?? ''));
                $ibu  = trim((string)($r['nama_ibu'] ?? ''));
                $ortu = ($ayah !== '' && $ibu !== '') ? "{$ayah} / {$ibu}" : ($ayah ?: $ibu);

                $out[] = [
                    'id'         => (int)$r['id'],
                    'nama_siswa' => $nama,
                    'nis'        => trim((string)($r['nis'] ?? '')),
                    'nisn'       => trim((string)($r['nisn'] ?? '')),
                    'kelas'      => $kls,
                    'unit'       => $uDet,
                    'nama_ortu'  => $ortu,
                    'no_hp'      => trim((string)($r['no_hp'] ?? '')),
                ];
            }
            return $out;
        } catch (Throwable $e) {
            error_log('KeterlambatanSiswaModel searchSiswa error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Daftar kelas aktif 100% dari tabel master `siswa` (menghormati unit & tahun akademik aktif)
     */
    public static function getKelasOptions(string $unit = ''): array
    {
        $unitNorm = self::normalizeUnit($unit);
        $list = [];
        try {
            $taRow = self::db()->find("SELECT id FROM `tahun_akademik` WHERE is_active = 1 LIMIT 1");
            $taId = (int)($taRow['id'] ?? 0);

            $where = ["is_active = 1", "(status_siswa = 'Aktif' OR status_siswa IS NULL)", "kelas IS NOT NULL", "TRIM(kelas) != ''"];
            $params = [];

            if ($taId > 0) {
                $cntTa = self::db()->find("SELECT COUNT(*) AS c FROM `siswa` WHERE is_active = 1 AND tahun_akademik_id = ?", [$taId]);
                if ((int)($cntTa['c'] ?? 0) > 0) {
                    $where[] = "tahun_akademik_id = ?";
                    $params[] = $taId;
                }
            }

            if ($unitNorm !== '' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                if ($unitNorm === 'PAUD') {
                    $where[] = "UPPER(TRIM(jenjang)) IN ('PAUD','TK','KB')";
                } else {
                    $where[] = "UPPER(TRIM(jenjang)) = ?";
                    $params[] = $unitNorm;
                }
            }
            $rows = self::db()->findAll("
                SELECT DISTINCT TRIM(kelas) AS kelas, UPPER(TRIM(jenjang)) AS jenjang
                FROM `siswa`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY jenjang ASC, kelas ASC
            ", $params);
            foreach ($rows as $r) {
                $k = trim((string)($r['kelas'] ?? ''));
                if ($k !== '' && !in_array($k, $list, true)) {
                    $list[] = $k;
                }
            }
        } catch (Throwable $e) {}

        natcasesort($list);
        return array_values($list);
    }

    /**
     * Simpan catatan keterlambatan baru (dipanggil oleh Web Admin maupun Portal Guru Mobile)
     */
    public static function create(array $data, int $guruPencatatId = 1, string $guruPencatatNama = 'Admin', string $sumber = 'web_admin'): array
    {
        self::init();

        $siswaId = !empty($data['siswa_id']) ? (int)$data['siswa_id'] : null;
        $namaSiswa = trim((string)($data['nama_siswa'] ?? ''));
        $nisn = trim((string)($data['nisn'] ?? ''));
        $kelas = trim((string)($data['kelas'] ?? ''));
        $unit = self::normalizeUnit($data['unit'] ?? '');

        // WAJIB cocok dengan data siswa asli di tabel master `siswa` (tidak menerima data fiktif / dummy)
        $siswaRow = null;
        if ($siswaId && $siswaId > 0) {
            $siswaRow = self::db()->find("SELECT id, nis, nisn, nama_lengkap, nama, jenjang, kelas FROM `siswa` WHERE id = ? LIMIT 1", [$siswaId]);
        }
        if (!$siswaRow && $nisn !== '') {
            $siswaRow = self::db()->find("SELECT id, nis, nisn, nama_lengkap, nama, jenjang, kelas FROM `siswa` WHERE is_active = 1 AND (nisn = ? OR nis = ?) LIMIT 1", [$nisn, $nisn]);
        }
        if (!$siswaRow && $namaSiswa !== '') {
            $siswaRow = self::db()->find("
                SELECT id, nis, nisn, nama_lengkap, nama, jenjang, kelas
                FROM `siswa`
                WHERE is_active = 1 AND (LOWER(TRIM(nama_lengkap)) = LOWER(?) OR LOWER(TRIM(nama)) = LOWER(?))
                LIMIT 1
            ", [$namaSiswa, $namaSiswa]);
        }

        if (!$siswaRow) {
            throw new InvalidArgumentException('Siswa tidak ditemukan pada Data Siswa. Silakan pilih siswa asli dari kolom pencarian siswa.');
        }

        // Selalu gunakan biodata real langsung dari tabel master `siswa`
        $siswaId   = (int)$siswaRow['id'];
        $namaSiswa = trim((string)($siswaRow['nama_lengkap'] ?: ($siswaRow['nama'] ?? '')));
        $nisn      = trim((string)($siswaRow['nisn'] ?: ($siswaRow['nis'] ?? '')));
        $kelas     = trim((string)($siswaRow['kelas'] ?? '')) ?: $kelas;
        $unit      = self::detectUnit($siswaRow['jenjang'] ?? '', $kelas) ?: ($unit ?: 'SD');

        if ($namaSiswa === '') {
            throw new InvalidArgumentException('Biodata nama siswa pada Data Siswa kosong.');
        }
        if ($kelas === '') {
            throw new InvalidArgumentException('Kelas siswa pada Data Siswa belum diatur.');
        }

        $tanggal = trim((string)($data['tanggal'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $jamRaw = trim((string)($data['jam_kedatangan'] ?? ''));
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $jamRaw, $jm)) {
            $jamKedatangan = sprintf('%02d:%02d:%02d', min(23, (int)$jm[1]), min(59, (int)$jm[2]), isset($jm[3]) ? min(59, (int)$jm[3]) : 0);
        } else {
            $jamKedatangan = date('H:i:s');
        }

        $menit = (int)($data['menit_terlambat'] ?? 0);
        if ($menit <= 0) {
            // Hitung estimasi otomatis dari standar jam masuk 07:15
            $tsMasuk = strtotime($tanggal . ' 07:15:00');
            $tsDatang = strtotime($tanggal . ' ' . $jamKedatangan);
            $menit = ($tsDatang !== false && $tsMasuk !== false && $tsDatang > $tsMasuk)
                ? (int)round(($tsDatang - $tsMasuk) / 60)
                : 15;
        }
        $menit = max(1, min(360, $menit));

        $alasan = trim((string)($data['alasan'] ?? ''));
        if ($alasan === '') {
            $alasan = 'Terlambat Datang';
        }
        $tindakan = trim((string)($data['tindakan_pembinaan'] ?? ''));
        if ($tindakan === '') {
            $tindakan = 'Teguran Lisan & Pembacaan Doa';
        }
        $catatan = trim((string)($data['catatan'] ?? ''));

        $status = trim((string)($data['status'] ?? ''));
        if (!in_array($status, self::STATUS_LIST, true)) {
            // Auto-status cerdas berdasarkan tindakan atau akumulasi keterlambatan bulan ini
            if (stripos($tindakan, 'panggilan orang tua') !== false) {
                $status = 'Panggilan Ortu';
            } elseif (stripos($tindakan, 'peringatan') !== false || stripos($tindakan, 'pelanggaran') !== false || $menit >= 30) {
                $status = 'Peringatan';
            } else {
                $status = 'Selesai Dibina';
            }
        }

        $sumberClean = ($sumber === 'portal_guru') ? 'portal_guru' : 'web_admin';
        $kode = self::generateKode($tanggal);

        $newId = (int)self::db()->insert('keterlambatan_siswa', [
            'kode_keterlambatan' => $kode,
            'siswa_id'           => $siswaId,
            'guru_pencatat_id'   => max(1, $guruPencatatId),
            'guru_pencatat_nama' => mb_substr(trim($guruPencatatNama) ?: 'Admin', 0, 150),
            'unit'               => $unit,
            'nama_siswa'         => mb_substr($namaSiswa, 0, 100),
            'nisn'               => $nisn !== '' ? mb_substr($nisn, 0, 30) : null,
            'kelas'              => mb_substr($kelas, 0, 50),
            'tanggal'            => $tanggal,
            'jam_kedatangan'     => $jamKedatangan,
            'menit_terlambat'    => $menit,
            'alasan'             => mb_substr($alasan, 0, 255),
            'tindakan_pembinaan' => mb_substr($tindakan, 0, 255),
            'catatan'            => $catatan !== '' ? $catatan : null,
            'status'             => $status,
            'sumber'             => $sumberClean,
        ]);

        // Jika siswa mencapai >= 3x keterlambatan dalam bulan yang sama, kirim peringatan ke Lonceng Admin
        try {
            $ym = substr($tanggal, 0, 7);
            $cntRow = self::db()->find(
                "SELECT COUNT(*) AS c FROM `keterlambatan_siswa` WHERE DATE_FORMAT(tanggal, '%Y-%m') = ? AND ((siswa_id IS NOT NULL AND siswa_id = ?) OR (siswa_id IS NULL AND LOWER(TRIM(nama_siswa)) = LOWER(TRIM(?)) AND LOWER(TRIM(kelas)) = LOWER(TRIM(?))))",
                [$ym, (int)$siswaId, $namaSiswa, $kelas]
            );
            $cntBulan = (int)($cntRow['c'] ?? 0);
            if ($cntBulan >= 3 && is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                PusatNotifikasiModel::notifyAdmins([
                    'judul'           => "🚨 Peringatan Keterlambatan Siswa ({$cntBulan}x Bulan Ini)",
                    'pesan'           => "{$namaSiswa} ({$kelas}) telah terlambat {$cntBulan} kali pada bulan {$ym}. Perlu tindak lanjut pembinaan / pemanggilan orang tua.",
                    'link_url'        => '/kelola-keterlambatan-siswa',
                    'link_label'      => 'Lihat Keterlambatan Siswa',
                    'prioritas'       => 'urgent',
                    'target_platform' => 'both',
                    'topic'           => 'keterlambatan_siswa_3x',
                    'created_by'      => $guruPencatatId > 0 ? $guruPencatatId : null,
                    'created_by_name' => $guruPencatatNama ?: 'Guru Piket',
                ], $unit, ['keterlambatan_siswa.view', 'keterlambatan_siswa.update']);
            }
        } catch (Throwable $e) {}

        return self::findById($newId) ?? ['id' => $newId, 'kode_keterlambatan' => $kode];
    }

    /**
     * Perbarui data/status pembinaan 1 catatan keterlambatan
     */
    public static function update(int $id, array $data): bool
    {
        self::init();
        $existing = self::findById($id);
        if (!$existing) {
            return false;
        }

        $upd = [];
        if (isset($data['tanggal']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$data['tanggal']))) {
            $upd['tanggal'] = trim((string)$data['tanggal']);
        }
        if (isset($data['jam_kedatangan']) && preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim((string)$data['jam_kedatangan']), $jm)) {
            $upd['jam_kedatangan'] = sprintf('%02d:%02d:%02d', min(23, (int)$jm[1]), min(59, (int)$jm[2]), isset($jm[3]) ? min(59, (int)$jm[3]) : 0);
        }
        if (isset($data['menit_terlambat']) && $data['menit_terlambat'] !== '') {
            $upd['menit_terlambat'] = max(1, min(360, (int)$data['menit_terlambat']));
        }
        if (isset($data['alasan']) && trim((string)$data['alasan']) !== '') {
            $upd['alasan'] = mb_substr(trim((string)$data['alasan']), 0, 255);
        }
        if (isset($data['tindakan_pembinaan']) && trim((string)$data['tindakan_pembinaan']) !== '') {
            $upd['tindakan_pembinaan'] = mb_substr(trim((string)$data['tindakan_pembinaan']), 0, 255);
        }
        if (array_key_exists('catatan', $data)) {
            $c = trim((string)$data['catatan']);
            $upd['catatan'] = $c !== '' ? $c : null;
        }
        if (isset($data['status']) && in_array(trim((string)$data['status']), self::STATUS_LIST, true)) {
            $upd['status'] = trim((string)$data['status']);
        }
        if (isset($data['unit']) && trim((string)$data['unit']) !== '') {
            $upd['unit'] = self::normalizeUnit($data['unit']);
        }
        if (isset($data['kelas']) && trim((string)$data['kelas']) !== '') {
            $upd['kelas'] = mb_substr(trim((string)$data['kelas']), 0, 50);
        }

        if (empty($upd)) {
            return true;
        }
        return self::db()->update('keterlambatan_siswa', $upd, 'id = ?', [$id]) >= 0;
    }

    /**
     * Hapus 1 catatan keterlambatan
     */
    public static function delete(int $id): bool
    {
        self::init();
        $row = self::findById($id);
        if (!$row) {
            return false;
        }
        self::db()->query("DELETE FROM `keterlambatan_siswa` WHERE id = ?", [$id]);
        return true;
    }

    public static function findById(int $id): ?array
    {
        self::init();
        $row = self::db()->find("
            SELECT ks.*,
                   COALESCE(NULLIF(TRIM(ks.guru_pencatat_nama), ''), p.nama, u.full_name, 'Guru / Admin') AS pencatat_label,
                   s.nama_ayah, s.nama_ibu, s.no_hp AS siswa_no_hp
            FROM `keterlambatan_siswa` ks
            LEFT JOIN `pegawai` p ON p.id = ks.guru_pencatat_id
            LEFT JOIN `users` u ON u.id = ks.guru_pencatat_id
            LEFT JOIN `siswa` s ON s.id = ks.siswa_id
            WHERE ks.id = ?
            LIMIT 1
        ", [$id]);
        return $row ?: null;
    }

    /**
     * Daftar catatan keterlambatan dengan filter lengkap
     */
    public static function getList(array $filters = [], int $limit = 300): array
    {
        self::init();
        $limit = max(10, min(1000, $limit));
        $where = ['1=1'];
        $params = [];

        $where[] = self::buildUnitScopeSql('ks.unit', $params);

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(ks.nama_siswa LIKE ? OR ks.nisn LIKE ? OR ks.kelas LIKE ? OR ks.alasan LIKE ? OR ks.tindakan_pembinaan LIKE ? OR ks.kode_keterlambatan LIKE ? OR ks.guru_pencatat_nama LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $unit = self::normalizeUnit($filters['unit'] ?? '');
        if ($unit !== '' && in_array($unit, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $where[] = "UPPER(TRIM(COALESCE(ks.unit, ''))) = ?";
            $params[] = $unit;
        }

        $kelas = trim((string)($filters['kelas'] ?? ''));
        if ($kelas !== '' && strtolower($kelas) !== 'all') {
            $where[] = "LOWER(TRIM(ks.kelas)) = LOWER(?)";
            $params[] = $kelas;
        }

        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUS_LIST, true)) {
            $where[] = "ks.status = ?";
            $params[] = $status;
        }

        $sumber = trim((string)($filters['sumber'] ?? ''));
        if (in_array($sumber, ['portal_guru', 'web_admin'], true)) {
            $where[] = "ks.sumber = ?";
            $params[] = $sumber;
        }

        $dateFrom = trim((string)($filters['date_from'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = "ks.tanggal >= ?";
            $params[] = $dateFrom;
        }

        $dateTo = trim((string)($filters['date_to'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = "ks.tanggal <= ?";
            $params[] = $dateTo;
        }

        if (!empty($filters['guru_pencatat_id'])) {
            $where[] = "ks.guru_pencatat_id = ?";
            $params[] = (int)$filters['guru_pencatat_id'];
        }

        return self::db()->findAll("
            SELECT ks.*,
                   COALESCE(NULLIF(TRIM(s.nama_lengkap), ''), NULLIF(TRIM(s.nama), ''), ks.nama_siswa) AS nama_siswa,
                   COALESCE(NULLIF(TRIM(s.nisn), ''), NULLIF(TRIM(s.nis), ''), ks.nisn) AS nisn,
                   COALESCE(NULLIF(TRIM(s.kelas), ''), ks.kelas) AS kelas,
                   COALESCE(NULLIF(TRIM(ks.guru_pencatat_nama), ''), p.nama, u.full_name, 'Guru / Admin') AS pencatat_label,
                   s.nama_ayah, s.nama_ibu, s.no_hp AS siswa_no_hp
            FROM `keterlambatan_siswa` ks
            LEFT JOIN `pegawai` p ON p.id = ks.guru_pencatat_id
            LEFT JOIN `users` u ON u.id = ks.guru_pencatat_id
            LEFT JOIN `siswa` s ON s.id = ks.siswa_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY ks.tanggal DESC, ks.jam_kedatangan DESC, ks.id DESC
            LIMIT {$limit}
        ", $params);
    }

    /**
     * Rekap & Ranking siswa paling sering terlambat (agregasi per siswa)
     */
    public static function getStudentRanking(array $filters = [], int $limit = 150): array
    {
        self::init();
        $limit = max(5, min(500, $limit));
        $where = ['1=1'];
        $params = [];

        $where[] = self::buildUnitScopeSql('ks.unit', $params);

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(ks.nama_siswa LIKE ? OR ks.nisn LIKE ? OR ks.kelas LIKE ?)";
            array_push($params, $like, $like, $like);
        }

        $unit = self::normalizeUnit($filters['unit'] ?? '');
        if ($unit !== '' && in_array($unit, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $where[] = "UPPER(TRIM(COALESCE(ks.unit, ''))) = ?";
            $params[] = $unit;
        }

        $kelas = trim((string)($filters['kelas'] ?? ''));
        if ($kelas !== '' && strtolower($kelas) !== 'all') {
            $where[] = "LOWER(TRIM(ks.kelas)) = LOWER(?)";
            $params[] = $kelas;
        }

        $dateFrom = trim((string)($filters['date_from'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = "ks.tanggal >= ?";
            $params[] = $dateFrom;
        }

        $dateTo = trim((string)($filters['date_to'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = "ks.tanggal <= ?";
            $params[] = $dateTo;
        }

        return self::db()->findAll("
            SELECT
                MAX(ks.siswa_id) AS siswa_id,
                MAX(COALESCE(NULLIF(TRIM(s.nama_lengkap), ''), NULLIF(TRIM(s.nama), ''), ks.nama_siswa)) AS nama_siswa,
                MAX(COALESCE(NULLIF(TRIM(s.nisn), ''), NULLIF(TRIM(s.nis), ''), ks.nisn)) AS nisn,
                MAX(COALESCE(NULLIF(TRIM(s.kelas), ''), ks.kelas)) AS kelas,
                MAX(ks.unit) AS unit,
                MAX(s.nama_ayah) AS nama_ayah,
                MAX(s.nama_ibu) AS nama_ibu,
                MAX(s.no_hp) AS siswa_no_hp,
                COUNT(*) AS total_terlambat,
                SUM(ks.menit_terlambat) AS total_menit,
                ROUND(AVG(ks.menit_terlambat), 1) AS avg_menit,
                SUM(CASE WHEN ks.status = 'Peringatan' THEN 1 ELSE 0 END) AS cnt_peringatan,
                SUM(CASE WHEN ks.status = 'Panggilan Ortu' THEN 1 ELSE 0 END) AS cnt_panggilan,
                SUM(CASE WHEN ks.sumber = 'portal_guru' THEN 1 ELSE 0 END) AS cnt_mobile,
                MAX(ks.tanggal) AS terakhir_tanggal
            FROM `keterlambatan_siswa` ks
            LEFT JOIN `siswa` s ON s.id = ks.siswa_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY COALESCE(CAST(ks.siswa_id AS CHAR), CONCAT(LOWER(TRIM(ks.nama_siswa)), '|', LOWER(TRIM(ks.kelas))))
            ORDER BY total_terlambat DESC, total_menit DESC, terakhir_tanggal DESC
            LIMIT {$limit}
        ", $params);
    }

    /**
     * Ringkasan statistik untuk Dashboard Web & Portal Guru Mobile
     */
    public static function getDashboardData(?string $unitFilter = null): array
    {
        self::init();
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $params = [];
        $where = [self::buildUnitScopeSql('unit', $params)];

        $unitNorm = self::normalizeUnit($unitFilter);
        if ($unitNorm !== '' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $where[] = "UPPER(TRIM(COALESCE(unit, ''))) = ?";
            $params[] = $unitNorm;
        }
        $whereSql = implode(' AND ', $where);

        $stats = self::db()->find("
            SELECT
                COUNT(*) AS total_all,
                SUM(CASE WHEN tanggal = ? THEN 1 ELSE 0 END) AS total_today,
                SUM(CASE WHEN tanggal >= ? THEN 1 ELSE 0 END) AS total_month,
                ROUND(COALESCE(AVG(menit_terlambat), 0), 0) AS avg_menit,
                SUM(CASE WHEN status = 'Peringatan' THEN 1 ELSE 0 END) AS total_peringatan,
                SUM(CASE WHEN status = 'Panggilan Ortu' THEN 1 ELSE 0 END) AS total_panggilan,
                SUM(CASE WHEN sumber = 'portal_guru' THEN 1 ELSE 0 END) AS total_portal_guru
            FROM `keterlambatan_siswa`
            WHERE {$whereSql}
        ", array_merge([$today, $monthStart], $params)) ?: [];

        $byKelas = self::db()->findAll("
            SELECT kelas, MAX(unit) AS unit, COUNT(*) AS cnt, ROUND(AVG(menit_terlambat), 0) AS avg_menit
            FROM `keterlambatan_siswa`
            WHERE {$whereSql}
            GROUP BY kelas
            ORDER BY cnt DESC, kelas ASC
            LIMIT 8
        ", $params);

        $byAlasan = self::db()->findAll("
            SELECT alasan, COUNT(*) AS cnt
            FROM `keterlambatan_siswa`
            WHERE {$whereSql}
            GROUP BY alasan
            ORDER BY cnt DESC
            LIMIT 6
        ", $params);

        $mostClass = !empty($byKelas[0]['kelas']) ? (string)$byKelas[0]['kelas'] : '-';

        $topStudents = self::getStudentRanking(['unit' => $unitNorm], 10);
        $recentRecords = self::getList(['unit' => $unitNorm], 12);
        $monthlyAlerts3x = self::getMonthlyThresholdAlerts((int)date('n'), (int)date('Y'), 3, $unitNorm ?: null);

        return [
            'total_all'          => (int)($stats['total_all'] ?? 0),
            'total_today'        => (int)($stats['total_today'] ?? 0),
            'total_month'        => (int)($stats['total_month'] ?? 0),
            'avg_menit'          => (int)($stats['avg_menit'] ?? 0),
            'total_peringatan'   => (int)($stats['total_peringatan'] ?? 0),
            'total_panggilan'    => (int)($stats['total_panggilan'] ?? 0),
            'total_portal_guru'  => (int)($stats['total_portal_guru'] ?? 0),
            'most_class'         => $mostClass,
            'by_kelas'           => $byKelas,
            'by_alasan'          => $byAlasan,
            'top_students'       => $topStudents,
            'recent_records'     => $recentRecords,
            'monthly_alerts_3x'  => $monthlyAlerts3x,
            'monthly_alert_cnt'  => count($monthlyAlerts3x),
        ];
    }

    /**
     * Nama bulan Indonesia penuh (1..12)
     */
    public static function getBulanNama(int $month): string
    {
        $names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $names[max(1, min(12, $month))] ?? 'Januari';
    }

    /**
     * Daftar kelas aktif dari tabel `siswa` dikelompokkan per Unit (PAUD/SD/SMP/SMA)
     */
    public static function getKelasGroupedByUnit(): array
    {
        $grouped = ['PAUD' => [], 'SD' => [], 'SMP' => [], 'SMA' => []];
        try {
            $taRow = self::db()->find("SELECT id FROM `tahun_akademik` WHERE is_active = 1 LIMIT 1");
            $taId = (int)($taRow['id'] ?? 0);
            $where = ["is_active = 1", "(status_siswa = 'Aktif' OR status_siswa IS NULL)", "kelas IS NOT NULL", "TRIM(kelas) != ''"];
            $params = [];
            if ($taId > 0) {
                $cntTa = self::db()->find("SELECT COUNT(*) AS c FROM `siswa` WHERE is_active = 1 AND tahun_akademik_id = ?", [$taId]);
                if ((int)($cntTa['c'] ?? 0) > 0) {
                    $where[] = "tahun_akademik_id = ?";
                    $params[] = $taId;
                }
            }
            $rows = self::db()->findAll("
                SELECT DISTINCT TRIM(kelas) AS kelas, UPPER(TRIM(jenjang)) AS jenjang
                FROM `siswa`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY jenjang ASC, kelas ASC
            ", $params);
            foreach ($rows as $r) {
                $k = trim((string)($r['kelas'] ?? ''));
                $u = self::detectUnit($r['jenjang'] ?? '', $k);
                if ($k !== '' && isset($grouped[$u]) && !in_array($k, $grouped[$u], true)) {
                    $grouped[$u][] = $k;
                }
            }
            foreach ($grouped as $u => $arr) {
                natcasesort($arr);
                $grouped[$u] = array_values($arr);
            }
        } catch (Throwable $e) {}
        return $grouped;
    }

    /**
     * Daftar siswa yang sudah terlambat >= $minCount kali (default 3x) dalam 1 bulan tertentu
     */
    public static function getMonthlyThresholdAlerts(
        int $month,
        int $year,
        int $minCount = 3,
        ?string $unitFilter = null,
        string $kelasFilter = ''
    ): array {
        self::init();
        $month = max(1, min(12, $month));
        $year = max(2020, min(2100, $year));
        $minCount = max(1, $minCount);

        $dateFrom = sprintf('%04d-%02d-01', $year, $month);
        $dateTo = date('Y-m-t', strtotime($dateFrom));

        $where = ['ks.tanggal >= ?', 'ks.tanggal <= ?'];
        $params = [$dateFrom, $dateTo];

        $where[] = self::buildUnitScopeSql('ks.unit', $params);

        $unitNorm = self::normalizeUnit($unitFilter);
        if ($unitNorm !== '' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $where[] = "UPPER(TRIM(COALESCE(ks.unit, ''))) = ?";
            $params[] = $unitNorm;
        }
        $kelasTrim = trim($kelasFilter);
        if ($kelasTrim !== '' && strtolower($kelasTrim) !== 'all') {
            $where[] = "LOWER(TRIM(COALESCE(NULLIF(TRIM(s.kelas), ''), ks.kelas))) = LOWER(?)";
            $params[] = $kelasTrim;
        }

        $params[] = $minCount;

        return self::db()->findAll("
            SELECT
                MAX(ks.siswa_id) AS siswa_id,
                MAX(COALESCE(NULLIF(TRIM(s.nama_lengkap), ''), NULLIF(TRIM(s.nama), ''), ks.nama_siswa)) AS nama_siswa,
                MAX(COALESCE(NULLIF(TRIM(s.nisn), ''), NULLIF(TRIM(s.nis), ''), ks.nisn)) AS nisn,
                MAX(COALESCE(NULLIF(TRIM(s.kelas), ''), ks.kelas)) AS kelas,
                MAX(ks.unit) AS unit,
                MAX(s.nama_ayah) AS nama_ayah,
                MAX(s.nama_ibu) AS nama_ibu,
                MAX(s.no_hp) AS siswa_no_hp,
                COUNT(*) AS total_terlambat,
                SUM(ks.menit_terlambat) AS total_menit,
                ROUND(AVG(ks.menit_terlambat), 1) AS avg_menit,
                SUM(CASE WHEN ks.status = 'Peringatan' THEN 1 ELSE 0 END) AS cnt_peringatan,
                SUM(CASE WHEN ks.status = 'Panggilan Ortu' THEN 1 ELSE 0 END) AS cnt_panggilan,
                MAX(ks.tanggal) AS terakhir_tanggal,
                GROUP_CONCAT(DISTINCT DATE_FORMAT(ks.tanggal, '%d/%m') ORDER BY ks.tanggal ASC SEPARATOR ', ') AS daftar_tanggal
            FROM `keterlambatan_siswa` ks
            LEFT JOIN `siswa` s ON s.id = ks.siswa_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY COALESCE(CAST(ks.siswa_id AS CHAR), CONCAT(LOWER(TRIM(ks.nama_siswa)), '|', LOWER(TRIM(ks.kelas))))
            HAVING COUNT(*) >= ?
            ORDER BY total_terlambat DESC, total_menit DESC, terakhir_tanggal DESC
        ", $params);
    }

    /**
     * Data lengkap Laporan Bulanan Per Kelas (untuk Cetak F4 + Grafik Persentase)
     */
    public static function getMonthlyClassReport(int $month, int $year, string $unit = '', string $kelas = ''): array
    {
        self::init();
        $month = max(1, min(12, $month));
        $year = max(2020, min(2100, $year));
        $dateFrom = sprintf('%04d-%02d-01', $year, $month);
        $dateTo = date('Y-m-t', strtotime($dateFrom));
        $unitNorm = self::normalizeUnit($unit);
        $kelasTrim = trim($kelas);

        // Deteksi unit otomatis dari kelas jika unit kosong
        if ($unitNorm === '' && $kelasTrim !== '') {
            try {
                $sKls = self::db()->find("SELECT jenjang FROM `siswa` WHERE is_active = 1 AND LOWER(TRIM(kelas)) = LOWER(?) LIMIT 1", [$kelasTrim]);
                if ($sKls && !empty($sKls['jenjang'])) {
                    $unitNorm = self::normalizeUnit($sKls['jenjang']);
                }
            } catch (Throwable $e) {}
            if ($unitNorm === '') {
                $unitNorm = self::detectUnit('', $kelasTrim);
            }
        }

        // 1. Hitung total siswa aktif real dari tabel `siswa` pada kelas/unit tersebut
        $totalSiswaAktif = 0;
        $siswaPerKelasMap = [];
        try {
            $taRow = self::db()->find("SELECT id FROM `tahun_akademik` WHERE is_active = 1 LIMIT 1");
            $taId = (int)($taRow['id'] ?? 0);
            $sWhere = ["is_active = 1", "(status_siswa = 'Aktif' OR status_siswa IS NULL)"];
            $sParams = [];
            if ($taId > 0) {
                $cntTa = self::db()->find("SELECT COUNT(*) AS c FROM `siswa` WHERE is_active = 1 AND tahun_akademik_id = ?", [$taId]);
                if ((int)($cntTa['c'] ?? 0) > 0) {
                    $sWhere[] = "tahun_akademik_id = ?";
                    $sParams[] = $taId;
                }
            }
            if ($unitNorm !== '' && in_array($unitNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                if ($unitNorm === 'PAUD') {
                    $sWhere[] = "UPPER(TRIM(jenjang)) IN ('PAUD','TK','KB')";
                } else {
                    $sWhere[] = "UPPER(TRIM(jenjang)) = ?";
                    $sParams[] = $unitNorm;
                }
            }
            if ($kelasTrim !== '' && strtolower($kelasTrim) !== 'all') {
                $sWhere[] = "LOWER(TRIM(kelas)) = LOWER(?)";
                $sParams[] = $kelasTrim;
            }
            $sRow = self::db()->find("SELECT COUNT(*) AS c FROM `siswa` WHERE " . implode(' AND ', $sWhere), $sParams);
            $totalSiswaAktif = (int)($sRow['c'] ?? 0);

            $kCounts = self::db()->findAll("SELECT TRIM(kelas) AS kelas, COUNT(*) AS cnt FROM `siswa` WHERE " . implode(' AND ', $sWhere) . " AND kelas IS NOT NULL AND TRIM(kelas) != '' GROUP BY TRIM(kelas)", $sParams);
            foreach ($kCounts as $kc) {
                $siswaPerKelasMap[strtolower(trim((string)$kc['kelas']))] = (int)$kc['cnt'];
            }
        } catch (Throwable $e) {}

        // 2. Ambil catatan & rekap keterlambatan bulan tersebut
        $filters = [
            'unit'      => $unitNorm,
            'kelas'     => $kelasTrim,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ];
        $records = self::getList($filters, 1000);
        $studentsRanking = self::getStudentRanking($filters, 500);
        $alertStudents = [];

        $totalKejadian = count($records);
        $totalMenit = 0;
        $totalPeringatan = 0;
        $totalPanggilan = 0;
        $alasanMap = [];
        $weekBuckets = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $kelasStatsMap = [];

        foreach ($records as $r) {
            $m = (int)($r['menit_terlambat'] ?? 0);
            $totalMenit += $m;
            if (($r['status'] ?? '') === 'Peringatan') $totalPeringatan++;
            if (($r['status'] ?? '') === 'Panggilan Ortu') $totalPanggilan++;

            $al = trim((string)($r['alasan'] ?? '')) ?: 'Lainnya';
            $alasanMap[$al] = ($alasanMap[$al] ?? 0) + 1;

            $dayNum = (int)date('j', strtotime((string)$r['tanggal']));
            $wk = min(5, (int)floor(($dayNum - 1) / 7) + 1);
            $weekBuckets[$wk]++;

            $kLabel = trim((string)($r['kelas'] ?? '-'));
            $kKey = strtolower($kLabel);
            if (!isset($kelasStatsMap[$kKey])) {
                $kelasStatsMap[$kKey] = [
                    'kelas'        => $kLabel,
                    'kejadian'     => 0,
                    'siswa_set'    => [],
                    'total_menit'  => 0,
                    'total_siswa'  => $siswaPerKelasMap[$kKey] ?? 0,
                ];
            }
            $kelasStatsMap[$kKey]['kejadian']++;
            $kelasStatsMap[$kKey]['total_menit'] += $m;
            $sUniq = !empty($r['siswa_id']) ? ('id:' . (int)$r['siswa_id']) : ('nm:' . strtolower(trim((string)$r['nama_siswa'])));
            $kelasStatsMap[$kKey]['siswa_set'][$sUniq] = true;
        }

        $siswa12x = 0;
        $siswa3xPlus = 0;
        foreach ($studentsRanking as &$sr) {
            $freq = (int)$sr['total_terlambat'];
            $sr['pct_kejadian'] = $totalKejadian > 0 ? round(($freq / $totalKejadian) * 100, 1) : 0.0;
            $sr['is_alert_3x'] = ($freq >= 3);
            if ($freq >= 3) {
                $siswa3xPlus++;
                $alertStudents[] = $sr;
            } else {
                $siswa12x++;
            }
        }
        unset($sr);

        $totalSiswaTerlambat = count($studentsRanking);
        $denomSiswa = max($totalSiswaAktif, $totalSiswaTerlambat);
        $totalSiswaTepatWaktu = max(0, $denomSiswa - $totalSiswaTerlambat);

        $pctTepatWaktu = $denomSiswa > 0 ? round(($totalSiswaTepatWaktu / $denomSiswa) * 100, 1) : 100.0;
        $pctTerlambat  = $denomSiswa > 0 ? round(($totalSiswaTerlambat / $denomSiswa) * 100, 1) : 0.0;
        $pct12x        = $denomSiswa > 0 ? round(($siswa12x / $denomSiswa) * 100, 1) : 0.0;
        $pct3xPlus     = $denomSiswa > 0 ? round(($siswa3xPlus / $denomSiswa) * 100, 1) : 0.0;
        $avgMenit      = $totalKejadian > 0 ? round($totalMenit / $totalKejadian, 1) : 0.0;

        // Susun breakdown alasan + persentase
        arsort($alasanMap);
        $byAlasan = [];
        foreach ($alasanMap as $al => $cnt) {
            $byAlasan[] = [
                'alasan' => $al,
                'cnt'    => $cnt,
                'pct'    => $totalKejadian > 0 ? round(($cnt / $totalKejadian) * 100, 1) : 0.0,
            ];
        }

        // Susun breakdown mingguan + persentase
        $byWeek = [];
        $daysInMonth = (int)date('t', strtotime($dateFrom));
        $weekRanges = [
            1 => 'Minggu 1 (Tgl 1–7)',
            2 => 'Minggu 2 (Tgl 8–14)',
            3 => 'Minggu 3 (Tgl 15–21)',
            4 => 'Minggu 4 (Tgl 22–28)',
            5 => $daysInMonth > 28 ? ('Minggu 5 (Tgl 29–' . $daysInMonth . ')') : 'Minggu 5',
        ];
        foreach ($weekBuckets as $wk => $cnt) {
            if ($wk === 5 && $daysInMonth <= 28) continue;
            $byWeek[] = [
                'week'  => $wk,
                'label' => $weekRanges[$wk],
                'cnt'   => $cnt,
                'pct'   => $totalKejadian > 0 ? round(($cnt / $totalKejadian) * 100, 1) : 0.0,
            ];
        }

        // Susun breakdown per kelas + persentase
        $byKelas = [];
        foreach ($kelasStatsMap as $ks) {
            $uniqTelat = count($ks['siswa_set']);
            $totS = max((int)$ks['total_siswa'], $uniqTelat);
            $byKelas[] = [
                'kelas'           => $ks['kelas'],
                'kejadian'        => $ks['kejadian'],
                'siswa_terlambat' => $uniqTelat,
                'total_siswa'     => $totS,
                'pct_terlambat'   => $totS > 0 ? round(($uniqTelat / $totS) * 100, 1) : 0.0,
                'pct_kejadian'    => $totalKejadian > 0 ? round(($ks['kejadian'] / $totalKejadian) * 100, 1) : 0.0,
                'avg_menit'       => $ks['kejadian'] > 0 ? round($ks['total_menit'] / $ks['kejadian'], 1) : 0.0,
            ];
        }
        usort($byKelas, static fn($a, $b) => ($b['kejadian'] <=> $a['kejadian']) ?: strcmp($a['kelas'], $b['kelas']));

        // Cari nama Wali Kelas jika kelas spesifik dipilih
        $waliKelasNama = '';
        if ($kelasTrim !== '' && strtolower($kelasTrim) !== 'all') {
            try {
                $wkRow = self::db()->find("
                    SELECT p.nama, p.gelar
                    FROM `kelas` k
                    JOIN `pegawai` p ON p.id = k.wali_kelas_id
                    WHERE LOWER(TRIM(k.nama_kelas)) = LOWER(?)
                    ORDER BY k.id DESC LIMIT 1
                ", [$kelasTrim]);
                if ($wkRow && !empty($wkRow['nama'])) {
                    $nm = trim((string)$wkRow['nama']);
                    $gl = trim((string)($wkRow['gelar'] ?? ''));
                    $waliKelasNama = ($gl !== '' && stripos($nm, $gl) === false) ? ($nm . ', ' . ltrim($gl, ', ')) : $nm;
                }
            } catch (Throwable $e) {}
        }

        return [
            'month'                   => $month,
            'year'                    => $year,
            'bulan_label'             => self::getBulanNama($month) . ' ' . $year,
            'date_from'               => $dateFrom,
            'date_to'                 => $dateTo,
            'unit'                    => $unitNorm,
            'kelas'                   => $kelasTrim,
            'wali_kelas_nama'         => $waliKelasNama,
            'total_siswa_aktif'       => $denomSiswa,
            'total_siswa_tepat_waktu' => $totalSiswaTepatWaktu,
            'total_siswa_terlambat'   => $totalSiswaTerlambat,
            'siswa_1_2x'              => $siswa12x,
            'siswa_3x_plus'           => $siswa3xPlus,
            'pct_tepat_waktu'         => $pctTepatWaktu,
            'pct_terlambat'           => $pctTerlambat,
            'pct_1_2x'                => $pct12x,
            'pct_3x_plus'             => $pct3xPlus,
            'total_kejadian'          => $totalKejadian,
            'total_menit'             => $totalMenit,
            'avg_menit'               => $avgMenit,
            'total_peringatan'        => $totalPeringatan,
            'total_panggilan'         => $totalPanggilan,
            'alert_students'          => $alertStudents,
            'students_ranking'        => $studentsRanking,
            'by_kelas'                => $byKelas,
            'by_alasan'               => $byAlasan,
            'by_week'                 => $byWeek,
            'records'                 => $records,
        ];
    }

    /**
     * Format tanggal Indonesia singkat (contoh: 08 Des 2026)
     */
    public static function formatTanggalIndo(?string $dateStr): string
    {
        if (empty($dateStr)) {
            return '-';
        }
        $ts = strtotime($dateStr);
        if ($ts === false) {
            return $dateStr;
        }
        $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('d', $ts) . ' ' . $bln[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }

    /**
     * Ambil data siap-pakai untuk tampilan Portal Guru Mobile (/mobile/keterlambatan-siswa)
     */
    public static function getMobileFeed(?string $unitFilter = null, int $limit = 60): array
    {
        self::init();
        $dash = self::getDashboardData($unitFilter);
        $rawList = self::getList(['unit' => $unitFilter ?? ''], $limit);

        $records = [];
        foreach ($rawList as $r) {
            $records[] = [
                'id'           => (int)$r['id'],
                'kode'         => (string)$r['kode_keterlambatan'],
                'siswa_id'     => !empty($r['siswa_id']) ? (int)$r['siswa_id'] : null,
                'studentName'  => (string)$r['nama_siswa'],
                'nisn'         => (string)($r['nisn'] ?: '-'),
                'class'        => (string)$r['kelas'],
                'unit'         => (string)($r['unit'] ?: ''),
                'dateRaw'      => (string)$r['tanggal'],
                'date'         => self::formatTanggalIndo($r['tanggal']),
                'time'         => substr((string)$r['jam_kedatangan'], 0, 5) . ' WITA',
                'minutesLate'  => (int)$r['menit_terlambat'],
                'reason'       => (string)$r['alasan'],
                'action'       => (string)$r['tindakan_pembinaan'],
                'notes'        => (string)($r['catatan'] ?? ''),
                'recordedBy'   => (string)($r['pencatat_label'] ?? 'Guru'),
                'recordedById' => (int)($r['guru_pencatat_id'] ?? 0),
                'status'       => (string)($r['status'] ?: 'Selesai Dibina'),
                'sumber'       => (string)($r['sumber'] ?? 'web_admin'),
            ];
        }

        return [
            'summary' => [
                'todayCount' => $dash['total_today'],
                'monthCount' => $dash['total_month'],
                'avgMinutes' => $dash['avg_menit'],
                'mostClass'  => $dash['most_class'],
            ],
            'records' => $records,
        ];
    }
}
