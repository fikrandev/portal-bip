<?php
/**
 * PelanggaranSiswaModel - Modul Kelola Pelanggaran Siswa (Group Kesiswaan)
 * Portal BIP
 *
 * Terhubung dua arah secara real-time antara Web Admin (/kelola-pelanggaran-siswa)
 * dan Portal Guru Mobile (/mobile/pelanggaran-siswa) melalui tabel `pelanggaran_siswa`.
 * Seluruh data siswa diambil 100% real dari tabel master `siswa`.
 */

class PelanggaranSiswaModel
{
    private static bool $initialized = false;

    public const KATEGORI_LIST = [
        'Ringan',
        'Sedang',
        'Berat',
    ];

    public const STATUS_LIST = [
        'Baru Dicatat',
        'Dalam Pembinaan',
        'Selesai Dibina',
        'Panggilan Ortu',
    ];

    public const JENIS_PRESETS = [
        'Ringan' => [
            ['label' => 'Tidak Memakai Seragam / Atribut Lengkap', 'poin' => 5],
            ['label' => 'Tidak Mengerjakan Tugas / PR', 'poin' => 5],
            ['label' => 'Membuat Gaduh / Mengganggu KBM di Kelas', 'poin' => 5],
            ['label' => 'Membuang Sampah Sembarangan', 'poin' => 5],
            ['label' => 'Keluar Kelas Tanpa Izin Guru', 'poin' => 10],
            ['label' => 'Tidak Mengikuti Shalat Berjamaah / Dhuha', 'poin' => 10],
            ['label' => 'Rambut / Kuku Tidak Rapi Sesuai Tata Tertib', 'poin' => 5],
        ],
        'Sedang' => [
            ['label' => 'Membawa HP / Gadget Tanpa Izin Sekolah', 'poin' => 20],
            ['label' => 'Bolos Pelajaran / Meninggalkan Sekolah Tanpa Izin', 'poin' => 25],
            ['label' => 'Berkata Kasar / Tidak Sopan Kepada Guru atau Teman', 'poin' => 20],
            ['label' => 'Merusak Fasilitas / Inventaris Sekolah', 'poin' => 25],
            ['label' => 'Menyontek Saat Ujian / Penilaian', 'poin' => 15],
            ['label' => 'Mengganggu / Mengejek Teman (Perundungan Ringan)', 'poin' => 25],
        ],
        'Berat' => [
            ['label' => 'Berkelahi / Melakukan Kekerasan Fisik', 'poin' => 50],
            ['label' => 'Perundungan (Bullying) Berat / Intimidasi', 'poin' => 50],
            ['label' => 'Mengambil Barang Milik Orang Lain (Mencuri)', 'poin' => 60],
            ['label' => 'Membawa Barang Terlarang (Rokok/Vape/Senjata Tajam)', 'poin' => 75],
            ['label' => 'Menentang / Melecehkan Guru atau Pegawai Sekolah', 'poin' => 60],
            ['label' => 'Pelanggaran Berat Tata Tertib Sekolah Lainnya', 'poin' => 50],
        ],
    ];

    public const LOKASI_PRESETS = [
        'Ruang Kelas',
        'Halaman / Lapangan Sekolah',
        'Masjid / Musholla Sekolah',
        'Kantin Sekolah',
        'Koridor / Lorong Kelas',
        'Perpustakaan / Lab',
        'Gerbang / Parkiran Sekolah',
        'Lingkungan Luar Sekolah',
    ];

    public const TINDAKAN_PRESETS = [
        'Teguran Lisan, Nasihat & Istighfar',
        'Pencatatan Poin & Refleksi Tertulis',
        'Hafalan Surat Pendek / Murojaah (Juz 30)',
        'Tugas Edukatif / Piket Kebersihan',
        'Pembinaan Khusus Wali Kelas',
        'Pembinaan & Konseling Guru BK',
        'Penyitaan Barang Sementara (Diambil Orang Tua)',
        'Surat Peringatan (SP 1 / SP 2 / SP 3)',
        'Panggilan & Konferensi Kasus Orang Tua',
    ];

    public static function db(): Database
    {
        return Database::getInstance();
    }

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

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $hasStamp = class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('pelanggaran_siswa', 'v1');
        if ($hasStamp) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `pelanggaran_siswa` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `kode_pelanggaran` VARCHAR(30) NOT NULL,
                    `siswa_id` BIGINT UNSIGNED NULL DEFAULT NULL,
                    `guru_pencatat_id` INT(11) NOT NULL DEFAULT 1,
                    `guru_pencatat_nama` VARCHAR(150) DEFAULT NULL,
                    `unit` VARCHAR(30) DEFAULT NULL,
                    `nama_siswa` VARCHAR(100) NOT NULL,
                    `nisn` VARCHAR(30) DEFAULT NULL,
                    `kelas` VARCHAR(50) NOT NULL,
                    `tanggal` DATE NOT NULL,
                    `waktu` TIME NOT NULL,
                    `kategori` ENUM('Ringan','Sedang','Berat') NOT NULL DEFAULT 'Ringan',
                    `jenis_pelanggaran` VARCHAR(255) NOT NULL,
                    `poin` INT(11) NOT NULL DEFAULT 5,
                    `lokasi` VARCHAR(120) DEFAULT NULL,
                    `kronologi` TEXT DEFAULT NULL,
                    `tindakan_pembinaan` VARCHAR(255) NOT NULL,
                    `status` ENUM('Baru Dicatat','Dalam Pembinaan','Selesai Dibina','Panggilan Ortu') NOT NULL DEFAULT 'Dalam Pembinaan',
                    `foto_bukti` VARCHAR(255) DEFAULT NULL,
                    `sumber` ENUM('portal_guru','web_admin') NOT NULL DEFAULT 'web_admin',
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `kode_pelanggaran` (`kode_pelanggaran`),
                    KEY `idx_ps_siswa_id` (`siswa_id`),
                    KEY `idx_ps_guru` (`guru_pencatat_id`),
                    KEY `idx_ps_tanggal` (`tanggal`),
                    KEY `idx_ps_kelas` (`kelas`),
                    KEY `idx_ps_unit` (`unit`),
                    KEY `idx_ps_kategori` (`kategori`),
                    KEY `idx_ps_status` (`status`),
                    KEY `idx_ps_sumber` (`sumber`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            self::ensureModuleAndPermissions();

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('pelanggaran_siswa', 'v1');
            }
        } catch (Throwable $e) {
            error_log('PelanggaranSiswaModel init error: ' . $e->getMessage());
        }
    }

    public static function ensureModuleAndPermissions(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        try {
            $mod = self::db()->find("SELECT id FROM `modules` WHERE slug = 'kelola-pelanggaran-siswa' LIMIT 1");
            if ($mod) {
                $moduleId = (int)$mod['id'];
            } else {
                $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>';
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola Pelanggaran Siswa', 'kelola-pelanggaran-siswa', 'Pencatatan pelanggaran tata tertib siswa, poin pembinaan, dan sinkronisasi real-time dengan Portal Guru Mobile.', 'Kesiswaan', ?, '#D97706', '/kelola-pelanggaran-siswa', 22, 1, NOW(), NOW())
                ", [$iconSvg]);
                $moduleId = (int)self::db()->lastInsertId();
            }

            $perms = [
                ['pelanggaran_siswa.dashboard',       'Dashboard & Statistik Pelanggaran',    'Melihat statistik & sebaran kategori pelanggaran siswa'],
                ['pelanggaran_siswa.riwayat.view',    'Lihat Riwayat Pelanggaran',            'Melihat daftar catatan pelanggaran tata tertib siswa'],
                ['pelanggaran_siswa.riwayat.create',  'Catat Pelanggaran Siswa',              'Menginput pelanggaran siswa baru beserta poin'],
                ['pelanggaran_siswa.riwayat.update',  'Edit & Tindak Lanjut Pelanggaran',     'Memperbarui sanksi, pembinaan & catatan pelanggaran'],
                ['pelanggaran_siswa.riwayat.delete',  'Hapus Catatan Pelanggaran',            'Menghapus catatan pelanggaran siswa'],
                ['pelanggaran_siswa.riwayat.approve', 'Verifikasi Pembinaan & Sanksi',        'Memverifikasi penyelesaian pembinaan & tindak lanjut pelanggaran'],
                ['pelanggaran_siswa.rekap.view',      'Lihat Rekap & Poin Siswa',             'Melihat akumulasi poin kedisiplinan per siswa & kelas'],
                ['pelanggaran_siswa.rekap.export',    'Cetak & Export Laporan Pelanggaran',   'Mencetak laporan resmi & export Excel pelanggaran siswa'],
            ];

            $permIds = [];
            foreach ($perms as [$slug, $name, $desc]) {
                $pRow = self::db()->find("SELECT id, module_id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if ($pRow) {
                    $pid = (int)$pRow['id'];
                    if ((int)($pRow['module_id'] ?? 0) !== $moduleId) {
                        self::db()->query("UPDATE `permissions` SET module_id = ? WHERE id = ?", [$moduleId, $pid]);
                    }
                } else {
                    self::db()->query("
                        INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`, `created_at`)
                        VALUES (?, ?, ?, ?, NOW())
                    ", [$moduleId, $name, $slug, $desc]);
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
                $viewPermRow = self::db()->find("SELECT id FROM `permissions` WHERE `slug` = 'pelanggaran_siswa.riwayat.view' LIMIT 1");
                $viewPermId = (int)($viewPermRow['id'] ?? 0);

                $adminRoles = self::db()->findAll("SELECT id FROM `roles` WHERE slug IN ('super_admin','super-admin','admin','kesiswaan','bk')");
                $roleIds = [];
                foreach ($adminRoles as $ar) {
                    $roleIds[(int)$ar['id']] = (int)$ar['id'];
                }
                if ($viewPermId > 0) {
                    $existingViewRoles = self::db()->findAll("SELECT role_id FROM `role_permissions` WHERE permission_id = ?", [$viewPermId]);
                    foreach ($existingViewRoles as $evr) {
                        $roleIds[(int)$evr['role_id']] = (int)$evr['role_id'];
                    }
                }
                foreach ($roleIds as $rid) {
                    foreach ($permIds as $pid) {
                        $exists = self::db()->find("SELECT 1 FROM `role_permissions` WHERE role_id = ? AND permission_id = ? LIMIT 1", [$rid, $pid]);
                        if (!$exists) {
                            self::db()->query("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)", [$rid, $pid]);
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('PelanggaranSiswaModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    public static function buildJenjangScopeSql(string $col, array &$params): string
    {
        if (!class_exists('Auth') || !Auth::isJenjangRestricted()) {
            return '';
        }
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
        if (empty($allowed)) {
            return '';
        }
        $allowed = array_values(array_unique($allowed));
        $ph = implode(',', array_fill(0, count($allowed), '?'));
        foreach ($allowed as $a) {
            $params[] = $a;
        }
        return "({$col} IS NULL OR TRIM({$col}) = '' OR UPPER(TRIM({$col})) IN ({$ph}))";
    }

    public static function generateKode(string $tanggal): string
    {
        $ymd = preg_replace('/\D+/', '', $tanggal) ?: date('Ymd');
        $prefix = 'PLG-' . $ymd . '-';
        $row = self::db()->find("SELECT COUNT(*) AS cnt FROM `pelanggaran_siswa` WHERE kode_pelanggaran LIKE ?", [$prefix . '%']);
        $seq = (int)($row['cnt'] ?? 0) + 1;
        for ($i = 0; $i < 20; $i++) {
            $cand = $prefix . str_pad((string)($seq + $i), 3, '0', STR_PAD_LEFT);
            $exists = self::db()->find("SELECT id FROM `pelanggaran_siswa` WHERE kode_pelanggaran = ? LIMIT 1", [$cand]);
            if (!$exists) {
                return $cand;
            }
        }
        return $prefix . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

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
            error_log('PelanggaranSiswaModel searchSiswa error: ' . $e->getMessage());
            return [];
        }
    }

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
                SELECT DISTINCT TRIM(kelas) AS kelas
                FROM `siswa`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY kelas ASC
            ", $params);
            foreach ($rows as $r) {
                $k = trim((string)($r['kelas'] ?? ''));
                if ($k !== '') {
                    $list[$k] = $k;
                }
            }
        } catch (Throwable $e) {}

        $values = array_values($list);
        natcasesort($values);
        return array_values($values);
    }

    public static function uploadFotoBukti(?array $file): ?string
    {
        if (empty($file) || empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0 || $size > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($ext, $allowedExt, true)) {
            return null;
        }
        $imgInfo = @getimagesize($tmp);
        if (!$imgInfo || empty($imgInfo['mime']) || !in_array(strtolower($imgInfo['mime']), $allowedMime, true)) {
            return null;
        }
        $uploadDir = BASE_PATH . '/public/uploads/pelanggaran-siswa';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        $safeExt = ($ext === 'jpeg') ? 'jpg' : $ext;
        $filename = 'plg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
        if (@move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
            return 'public/uploads/pelanggaran-siswa/' . $filename;
        }
        return null;
    }

    public static function create(array $data, int $pencatatId, string $pencatatNama, string $sumber = 'web_admin', ?array $fotoFile = null): array
    {
        self::init();

        $siswaId = !empty($data['siswa_id']) ? (int)$data['siswa_id'] : 0;
        $namaSiswa = trim((string)($data['nama_siswa'] ?? ''));
        $nisn = trim((string)($data['nisn'] ?? ''));
        $kelas = trim((string)($data['kelas'] ?? ''));
        $unit = self::normalizeUnit($data['unit'] ?? '');

        if ($siswaId > 0) {
            $sRow = self::db()->find("SELECT id, nis, nisn, nama_lengkap, nama, jenjang, kelas FROM `siswa` WHERE id = ? LIMIT 1", [$siswaId]);
            if ($sRow) {
                $namaSiswa = trim((string)($sRow['nama_lengkap'] ?: ($sRow['nama'] ?? $namaSiswa)));
                $nisn = trim((string)($sRow['nisn'] ?: ($sRow['nis'] ?? $nisn)));
                $kelas = trim((string)($sRow['kelas'] ?: $kelas));
                $unit = self::detectUnit($sRow['jenjang'] ?? $unit, $kelas);
            }
        }

        if ($siswaId <= 0 || $namaSiswa === '') {
            throw new InvalidArgumentException('Pilih siswa terlebih dahulu dari daftar data siswa.');
        }
        if ($kelas === '') {
            throw new InvalidArgumentException('Kelas siswa tidak ditemukan.');
        }

        $unit = self::detectUnit($unit, $kelas);
        $tanggal = trim((string)($data['tanggal'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }
        $waktu = trim((string)($data['waktu'] ?? date('H:i:s')));
        if (preg_match('/^\d{2}:\d{2}$/', $waktu)) {
            $waktu .= ':00';
        } elseif (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $waktu)) {
            $waktu = date('H:i:s');
        }

        $kategori = trim((string)($data['kategori'] ?? 'Ringan'));
        if (!in_array($kategori, self::KATEGORI_LIST, true)) {
            $kategori = 'Ringan';
        }

        $jenis = trim((string)($data['jenis_pelanggaran'] ?? ''));
        if ($jenis === '') {
            throw new InvalidArgumentException('Jenis pelanggaran wajib diisi.');
        }

        $defaultPoin = ($kategori === 'Berat') ? 50 : (($kategori === 'Sedang') ? 20 : 5);
        $poin = isset($data['poin']) && $data['poin'] !== '' ? (int)$data['poin'] : $defaultPoin;
        $poin = max(1, min(200, $poin));

        $lokasi = trim((string)($data['lokasi'] ?? ''));
        $kronologi = trim((string)($data['kronologi'] ?? ''));
        $tindakan = trim((string)($data['tindakan_pembinaan'] ?? 'Teguran Lisan, Nasihat & Istighfar'));
        if ($tindakan === '') {
            $tindakan = 'Teguran Lisan, Nasihat & Istighfar';
        }

        $status = trim((string)($data['status'] ?? 'Dalam Pembinaan'));
        if (!in_array($status, self::STATUS_LIST, true)) {
            $status = 'Dalam Pembinaan';
        }

        $sumberNorm = ($sumber === 'portal_guru') ? 'portal_guru' : 'web_admin';
        $fotoPath = self::uploadFotoBukti($fotoFile);
        $kode = self::generateKode($tanggal);

        self::db()->query("
            INSERT INTO `pelanggaran_siswa` (
                `kode_pelanggaran`, `siswa_id`, `guru_pencatat_id`, `guru_pencatat_nama`,
                `unit`, `nama_siswa`, `nisn`, `kelas`, `tanggal`, `waktu`,
                `kategori`, `jenis_pelanggaran`, `poin`, `lokasi`, `kronologi`,
                `tindakan_pembinaan`, `status`, `foto_bukti`, `sumber`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $kode,
            $siswaId ?: null,
            $pencatatId > 0 ? $pencatatId : 1,
            $pencatatNama ?: 'Guru',
            $unit ?: null,
            $namaSiswa,
            $nisn ?: null,
            $kelas,
            $tanggal,
            $waktu,
            $kategori,
            $jenis,
            $poin,
            $lokasi ?: null,
            $kronologi ?: null,
            $tindakan,
            $status,
            $fotoPath,
            $sumberNorm,
        ]);

        $newId = (int)self::db()->lastInsertId();

        // Kirim notifikasi ke lonceng Admin saat dicatat dari Portal Mobile atau kategori Berat/Sedang
        if ($sumberNorm === 'portal_guru' || in_array($kategori, ['Berat', 'Sedang'], true)) {
            try {
                if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                    require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                    PusatNotifikasiModel::notifyAdmins([
                        'judul'           => "⚠️ Pelanggaran Siswa ({$kategori}): {$namaSiswa}",
                        'pesan'           => "{$namaSiswa} ({$kelas}) — {$jenis} (+{$poin} poin). Dicatat oleh {$pencatatNama}.",
                        'link_url'        => '/kelola-pelanggaran-siswa',
                        'link_label'      => 'Lihat Pelanggaran Siswa',
                        'prioritas'       => ($kategori === 'Berat') ? 'urgent' : 'warning',
                        'target_platform' => 'both',
                        'topic'           => 'pelanggaran_siswa_baru',
                        'created_by'      => $pencatatId > 0 ? $pencatatId : null,
                        'created_by_name' => $pencatatNama ?: 'Guru',
                    ], $unit, ['pelanggaran_siswa.view', 'pelanggaran_siswa.update']);
                }
            } catch (Throwable $e) {}
        }

        return self::findById($newId) ?: [
            'id' => $newId,
            'kode_pelanggaran' => $kode,
            'siswa_id' => $siswaId,
            'guru_pencatat_id' => $pencatatId,
            'guru_pencatat_nama' => $pencatatNama,
            'unit' => $unit,
            'nama_siswa' => $namaSiswa,
            'nisn' => $nisn,
            'kelas' => $kelas,
            'tanggal' => $tanggal,
            'waktu' => $waktu,
            'kategori' => $kategori,
            'jenis_pelanggaran' => $jenis,
            'poin' => $poin,
            'lokasi' => $lokasi,
            'kronologi' => $kronologi,
            'tindakan_pembinaan' => $tindakan,
            'status' => $status,
            'foto_bukti' => $fotoPath,
            'sumber' => $sumberNorm,
            'pencatat_label' => $pencatatNama,
        ];
    }

    public static function update(int $id, array $data, ?array $fotoFile = null): bool
    {
        self::init();
        $existing = self::findById($id);
        if (!$existing) {
            return false;
        }

        $kategori = trim((string)($data['kategori'] ?? $existing['kategori']));
        if (!in_array($kategori, self::KATEGORI_LIST, true)) {
            $kategori = $existing['kategori'];
        }
        $jenis = trim((string)($data['jenis_pelanggaran'] ?? $existing['jenis_pelanggaran']));
        if ($jenis === '') {
            $jenis = $existing['jenis_pelanggaran'];
        }
        $poin = isset($data['poin']) && $data['poin'] !== '' ? max(1, min(200, (int)$data['poin'])) : (int)$existing['poin'];
        $lokasi = trim((string)($data['lokasi'] ?? ($existing['lokasi'] ?? '')));
        $kronologi = trim((string)($data['kronologi'] ?? ($existing['kronologi'] ?? '')));
        $tindakan = trim((string)($data['tindakan_pembinaan'] ?? $existing['tindakan_pembinaan']));
        if ($tindakan === '') {
            $tindakan = $existing['tindakan_pembinaan'];
        }
        $status = trim((string)($data['status'] ?? $existing['status']));
        if (!in_array($status, self::STATUS_LIST, true)) {
            $status = $existing['status'];
        }
        $tanggal = trim((string)($data['tanggal'] ?? $existing['tanggal']));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = $existing['tanggal'];
        }
        $waktu = trim((string)($data['waktu'] ?? $existing['waktu']));
        if (preg_match('/^\d{2}:\d{2}$/', $waktu)) {
            $waktu .= ':00';
        } elseif (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $waktu)) {
            $waktu = $existing['waktu'];
        }

        $fotoPath = $existing['foto_bukti'] ?? null;
        $newFoto = self::uploadFotoBukti($fotoFile);
        if ($newFoto) {
            if (!empty($fotoPath) && strpos((string)$fotoPath, 'public/uploads/pelanggaran-siswa/') === 0) {
                $absOld = BASE_PATH . '/' . ltrim((string)$fotoPath, '/');
                if (is_file($absOld)) {
                    @unlink($absOld);
                }
            }
            $fotoPath = $newFoto;
        } elseif (!empty($data['hapus_foto_bukti'])) {
            if (!empty($fotoPath) && strpos((string)$fotoPath, 'public/uploads/pelanggaran-siswa/') === 0) {
                $absOld = BASE_PATH . '/' . ltrim((string)$fotoPath, '/');
                if (is_file($absOld)) {
                    @unlink($absOld);
                }
            }
            $fotoPath = null;
        }

        self::db()->query("
            UPDATE `pelanggaran_siswa`
            SET `tanggal` = ?, `waktu` = ?, `kategori` = ?, `jenis_pelanggaran` = ?, `poin` = ?,
                `lokasi` = ?, `kronologi` = ?, `tindakan_pembinaan` = ?, `status` = ?, `foto_bukti` = ?
            WHERE `id` = ?
        ", [
            $tanggal,
            $waktu,
            $kategori,
            $jenis,
            $poin,
            $lokasi ?: null,
            $kronologi ?: null,
            $tindakan,
            $status,
            $fotoPath,
            $id,
        ]);

        return true;
    }

    public static function delete(int $id): bool
    {
        self::init();
        $row = self::findById($id);
        if (!$row) {
            return false;
        }
        if (!empty($row['foto_bukti']) && strpos((string)$row['foto_bukti'], 'public/uploads/pelanggaran-siswa/') === 0) {
            $abs = BASE_PATH . '/' . ltrim((string)$row['foto_bukti'], '/');
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
        self::db()->query("DELETE FROM `pelanggaran_siswa` WHERE id = ?", [$id]);
        return true;
    }

    public static function findById(int $id): ?array
    {
        self::init();
        $row = self::db()->find("
            SELECT p.*,
                   COALESCE(NULLIF(TRIM(p.guru_pencatat_nama), ''), pg.nama, u.full_name, 'Guru / Admin') AS pencatat_label
            FROM `pelanggaran_siswa` p
            LEFT JOIN `pegawai` pg ON pg.id = p.guru_pencatat_id
            LEFT JOIN `users` u ON u.id = p.guru_pencatat_id
            WHERE p.id = ?
            LIMIT 1
        ", [$id]);
        return $row ?: null;
    }

    private static function buildFilterWhere(array $filters, array &$params): string
    {
        $where = ["1=1"];

        $scopeSql = self::buildJenjangScopeSql('p.unit', $params);
        if ($scopeSql !== '') {
            $where[] = $scopeSql;
        }

        $unit = self::normalizeUnit($filters['unit'] ?? '');
        if ($unit !== '' && in_array($unit, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            $where[] = "UPPER(TRIM(COALESCE(p.unit, ''))) = ?";
            $params[] = $unit;
        }

        $kelas = trim((string)($filters['kelas'] ?? ''));
        if ($kelas !== '' && strtolower($kelas) !== 'all') {
            $where[] = "LOWER(TRIM(p.kelas)) = LOWER(?)";
            $params[] = $kelas;
        }

        $kategori = trim((string)($filters['kategori'] ?? ''));
        if ($kategori !== '' && in_array($kategori, self::KATEGORI_LIST, true)) {
            $where[] = "p.kategori = ?";
            $params[] = $kategori;
        }

        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUS_LIST, true)) {
            $where[] = "p.status = ?";
            $params[] = $status;
        }

        $sumber = trim((string)($filters['sumber'] ?? ''));
        if (in_array($sumber, ['portal_guru', 'web_admin'], true)) {
            $where[] = "p.sumber = ?";
            $params[] = $sumber;
        }

        $startDate = trim((string)($filters['start_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $where[] = "p.tanggal >= ?";
            $params[] = $startDate;
        }

        $endDate = trim((string)($filters['end_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $where[] = "p.tanggal <= ?";
            $params[] = $endDate;
        }

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(p.nama_siswa LIKE ? OR p.nisn LIKE ? OR p.kelas LIKE ? OR p.jenis_pelanggaran LIKE ? OR p.kode_pelanggaran LIKE ? OR p.tindakan_pembinaan LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        return implode(' AND ', $where);
    }

    public static function getList(array $filters = [], int $limit = 300): array
    {
        self::init();
        $params = [];
        $whereSql = self::buildFilterWhere($filters, $params);
        $limit = max(1, min(1000, $limit));

        return self::db()->findAll("
            SELECT p.*,
                   COALESCE(NULLIF(TRIM(p.guru_pencatat_nama), ''), pg.nama, u.full_name, 'Guru / Admin') AS pencatat_label
            FROM `pelanggaran_siswa` p
            LEFT JOIN `pegawai` pg ON pg.id = p.guru_pencatat_id
            LEFT JOIN `users` u ON u.id = p.guru_pencatat_id
            WHERE {$whereSql}
            ORDER BY p.tanggal DESC, p.waktu DESC, p.id DESC
            LIMIT {$limit}
        ", $params);
    }

    public static function getSummary(array $filters = []): array
    {
        self::init();
        $params = [];
        $whereSql = self::buildFilterWhere($filters, $params);
        $today = date('Y-m-d');

        $row = self::db()->find("
            SELECT
                COUNT(*) AS total_kasus,
                COALESCE(SUM(p.poin), 0) AS total_poin,
                SUM(CASE WHEN p.tanggal = ? THEN 1 ELSE 0 END) AS hari_ini,
                SUM(CASE WHEN p.kategori = 'Ringan' THEN 1 ELSE 0 END) AS total_ringan,
                SUM(CASE WHEN p.kategori = 'Sedang' THEN 1 ELSE 0 END) AS total_sedang,
                SUM(CASE WHEN p.kategori = 'Berat' THEN 1 ELSE 0 END) AS total_berat,
                SUM(CASE WHEN p.status = 'Panggilan Ortu' THEN 1 ELSE 0 END) AS panggilan_ortu,
                SUM(CASE WHEN p.status = 'Selesai Dibina' THEN 1 ELSE 0 END) AS selesai_dibina,
                SUM(CASE WHEN p.sumber = 'portal_guru' THEN 1 ELSE 0 END) AS dari_mobile,
                COUNT(DISTINCT COALESCE(CAST(p.siswa_id AS CHAR), CONCAT(p.nama_siswa, '|', p.kelas))) AS total_siswa_unik
            FROM `pelanggaran_siswa` p
            WHERE {$whereSql}
        ", array_merge([$today], $params));

        return [
            'total_kasus'      => (int)($row['total_kasus'] ?? 0),
            'total_poin'       => (int)($row['total_poin'] ?? 0),
            'hari_ini'         => (int)($row['hari_ini'] ?? 0),
            'total_ringan'     => (int)($row['total_ringan'] ?? 0),
            'total_sedang'     => (int)($row['total_sedang'] ?? 0),
            'total_berat'      => (int)($row['total_berat'] ?? 0),
            'panggilan_ortu'   => (int)($row['panggilan_ortu'] ?? 0),
            'selesai_dibina'   => (int)($row['selesai_dibina'] ?? 0),
            'dari_mobile'      => (int)($row['dari_mobile'] ?? 0),
            'total_siswa_unik' => (int)($row['total_siswa_unik'] ?? 0),
        ];
    }

    public static function getRekapSiswa(array $filters = [], int $limit = 100): array
    {
        self::init();
        $params = [];
        $whereSql = self::buildFilterWhere($filters, $params);
        $limit = max(1, min(500, $limit));

        return self::db()->findAll("
            SELECT
                p.siswa_id,
                p.nama_siswa,
                COALESCE(MAX(p.nisn), '-') AS nisn,
                p.kelas,
                COALESCE(MAX(p.unit), '') AS unit,
                COUNT(*) AS jumlah_kasus,
                COALESCE(SUM(p.poin), 0) AS total_poin,
                SUM(CASE WHEN p.kategori = 'Ringan' THEN 1 ELSE 0 END) AS jml_ringan,
                SUM(CASE WHEN p.kategori = 'Sedang' THEN 1 ELSE 0 END) AS jml_sedang,
                SUM(CASE WHEN p.kategori = 'Berat' THEN 1 ELSE 0 END) AS jml_berat,
                MAX(p.tanggal) AS terakhir_tanggal
            FROM `pelanggaran_siswa` p
            WHERE {$whereSql}
            GROUP BY p.siswa_id, p.nama_siswa, p.kelas
            ORDER BY total_poin DESC, jumlah_kasus DESC, p.nama_siswa ASC
            LIMIT {$limit}
        ", $params);
    }

    public static function getStatistikBreakdown(array $filters = []): array
    {
        self::init();
        $params1 = [];
        $where1 = self::buildFilterWhere($filters, $params1);
        $byKelas = self::db()->findAll("
            SELECT p.kelas, COUNT(*) AS jumlah, COALESCE(SUM(p.poin), 0) AS total_poin
            FROM `pelanggaran_siswa` p
            WHERE {$where1}
            GROUP BY p.kelas
            ORDER BY jumlah DESC, total_poin DESC
            LIMIT 12
        ", $params1);

        $params2 = [];
        $where2 = self::buildFilterWhere($filters, $params2);
        $byJenis = self::db()->findAll("
            SELECT p.jenis_pelanggaran, p.kategori, COUNT(*) AS jumlah, COALESCE(SUM(p.poin), 0) AS total_poin
            FROM `pelanggaran_siswa` p
            WHERE {$where2}
            GROUP BY p.jenis_pelanggaran, p.kategori
            ORDER BY jumlah DESC, total_poin DESC
            LIMIT 12
        ", $params2);

        return [
            'by_kelas' => $byKelas,
            'by_jenis' => $byJenis,
        ];
    }

    public static function getMobileFeed(?string $unit = null, int $limit = 80): array
    {
        self::init();
        $filters = [];
        if ($unit) {
            $u = self::normalizeUnit($unit);
            if (in_array($u, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                $filters['unit'] = $u;
            }
        }

        $rows = self::getList($filters, $limit);
        $monthFilters = array_merge($filters, [
            'start_date' => date('Y-m-01'),
            'end_date'   => date('Y-m-t'),
        ]);
        $monthSummary = self::getSummary($monthFilters);

        $records = [];
        foreach ($rows as $r) {
            $records[] = [
                'id'           => (int)$r['id'],
                'kode'         => (string)$r['kode_pelanggaran'],
                'studentName'  => (string)$r['nama_siswa'],
                'nisn'         => (string)($r['nisn'] ?: '-'),
                'class'        => (string)$r['kelas'],
                'unit'         => (string)($r['unit'] ?: ''),
                'date'         => self::formatTanggalIndo($r['tanggal']),
                'time'         => substr((string)$r['waktu'], 0, 5) . ' WITA',
                'kategori'     => (string)$r['kategori'],
                'jenis'        => (string)$r['jenis_pelanggaran'],
                'poin'         => (int)$r['poin'],
                'lokasi'       => (string)($r['lokasi'] ?? ''),
                'kronologi'    => (string)($r['kronologi'] ?? ''),
                'tindakan'     => (string)$r['tindakan_pembinaan'],
                'status'       => (string)$r['status'],
                'fotoBukti'    => !empty($r['foto_bukti']) ? url($r['foto_bukti']) : '',
                'recordedBy'   => (string)($r['pencatat_label'] ?? ($r['guru_pencatat_nama'] ?: 'Guru')),
                'recordedById' => (int)($r['guru_pencatat_id'] ?? 0),
                'sumber'       => (string)($r['sumber'] ?? 'web_admin'),
            ];
        }

        return [
            'summary' => [
                'todayCount' => (int)$monthSummary['hari_ini'],
                'monthCount' => (int)$monthSummary['total_kasus'],
                'monthPoin'  => (int)$monthSummary['total_poin'],
                'beratCount' => (int)$monthSummary['total_berat'],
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
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        return date('d', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    }
}
