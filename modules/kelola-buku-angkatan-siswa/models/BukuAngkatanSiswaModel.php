<?php
/**
 * BukuAngkatanSiswaModel - Modul Kelola Buku Angkatan Siswa (Group Kesiswaan)
 * Portal BIP
 *
 * Fitur:
 * - Biodata lengkap peserta didik (2 lembar resmi + Pas Foto sudut kanan bawah)
 * - Riwayat Pendidikan lintas tahun akademik (kelas apa saja & siapa semua wali kelasnya)
 *   digabung otomatis dari tabel `siswa` + `kelas` + `tahun_akademik` dan arsip manual
 * - Riwayat Rekap Nilai setiap mata pelajaran lintas kelas/semester
 *   digabung otomatis dari `nilai_detail` (`kelola-nilai`), `perangkat_buku_nilai` (`BukuNilaiModel`),
 *   dan arsip manual nilai raport
 */

class BukuAngkatanSiswaModel
{
    private static bool $initialized = false;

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
        if (in_array($u, ['PAUD', 'TK', 'KB', 'PAUD IT', 'TK IT'], true) || preg_match('/^(PAUD|TK|KB)\b/', $u)) {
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

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;

        $hasStamp = class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('buku_angkatan_siswa', 'v1');
        if ($hasStamp) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();

            // 1. Data tambahan profil Buku Angkatan (pas foto, tahun angkatan, wali, kelulusan, dll.)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `buku_angkatan_profil` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `siswa_id` BIGINT UNSIGNED NOT NULL,
                    `no_buku_induk` VARCHAR(50) DEFAULT NULL,
                    `tahun_angkatan` VARCHAR(30) DEFAULT NULL,
                    `tanggal_diterima` DATE DEFAULT NULL,
                    `diterima_di_kelas` VARCHAR(60) DEFAULT NULL,
                    `golongan_darah` VARCHAR(10) DEFAULT NULL,
                    `agama` VARCHAR(40) DEFAULT 'Islam',
                    `kewarganegaraan` VARCHAR(40) DEFAULT 'Indonesia',
                    `bahasa_sehari_hari` VARCHAR(80) DEFAULT 'Bahasa Indonesia',
                    `hobi_bakat` VARCHAR(200) DEFAULT NULL,
                    `cita_cita` VARCHAR(150) DEFAULT NULL,
                    `riwayat_penyakit` VARCHAR(255) DEFAULT NULL,
                    `nama_wali` VARCHAR(120) DEFAULT NULL,
                    `hubungan_wali` VARCHAR(60) DEFAULT NULL,
                    `pekerjaan_wali` VARCHAR(120) DEFAULT NULL,
                    `no_hp_wali` VARCHAR(30) DEFAULT NULL,
                    `alamat_wali` TEXT DEFAULT NULL,
                    `status_akhir` VARCHAR(60) DEFAULT 'Aktif',
                    `tanggal_lulus` DATE DEFAULT NULL,
                    `no_ijazah` VARCHAR(100) DEFAULT NULL,
                    `melanjutkan_ke` VARCHAR(150) DEFAULT NULL,
                    `catatan_perkembangan` TEXT DEFAULT NULL,
                    `foto_path` VARCHAR(255) DEFAULT NULL,
                    `updated_by` INT(11) DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_bap_siswa` (`siswa_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 2. Riwayat pendidikan manual/arsip (melengkapi otomatis dari tabel siswa & kelas)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `buku_angkatan_riwayat_pendidikan` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `siswa_id` BIGINT UNSIGNED NOT NULL,
                    `tahun_ajaran` VARCHAR(30) NOT NULL,
                    `semester` VARCHAR(20) DEFAULT 'Ganjil & Genap',
                    `unit` VARCHAR(30) DEFAULT NULL,
                    `tingkat` VARCHAR(30) DEFAULT NULL,
                    `nama_kelas` VARCHAR(100) NOT NULL,
                    `wali_kelas` VARCHAR(150) DEFAULT NULL,
                    `status_kenaikan` VARCHAR(80) DEFAULT 'Naik Kelas',
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `urutan` INT(11) NOT NULL DEFAULT 1,
                    `created_by` INT(11) DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_barp_siswa` (`siswa_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 3. Riwayat rekap nilai per mapel manual/arsip (melengkapi otomatis dari nilai_detail & perangkat_buku_nilai)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `buku_angkatan_riwayat_nilai` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `siswa_id` BIGINT UNSIGNED NOT NULL,
                    `tahun_ajaran` VARCHAR(30) NOT NULL,
                    `semester` VARCHAR(20) NOT NULL DEFAULT 'Ganjil',
                    `nama_kelas` VARCHAR(100) NOT NULL,
                    `mata_pelajaran` VARCHAR(150) NOT NULL,
                    `kkm` INT(11) NOT NULL DEFAULT 75,
                    `nilai_akhir` DECIMAL(5,2) NOT NULL,
                    `predikat` VARCHAR(5) DEFAULT NULL,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `created_by` INT(11) DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_barn_siswa` (`siswa_id`),
                    KEY `idx_barn_periode` (`tahun_ajaran`, `semester`, `nama_kelas`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            self::ensurePermissions();

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('buku_angkatan_siswa', 'v1');
            }
        } catch (Throwable $e) {
            error_log('BukuAngkatanSiswaModel init error: ' . $e->getMessage());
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
            $mod = self::db()->find("SELECT id FROM `modules` WHERE slug = 'kelola-buku-angkatan-siswa' LIMIT 1");
            if (!$mod) {
                return;
            }
            $moduleId = (int)$mod['id'];
            $perms = [
                ['buku_angkatan.view',   'Lihat Buku Angkatan Siswa', 'Melihat biodata, riwayat pendidikan, dan rekap nilai buku angkatan siswa'],
                ['buku_angkatan.update', 'Kelola & Lengkapi Buku Angkatan', 'Melengkapi biodata, foto, riwayat kelas, wali kelas, dan rekap nilai siswa'],
                ['buku_angkatan.cetak',  'Cetak Buku Angkatan Siswa', 'Mencetak dokumen resmi Buku Angkatan Siswa (Biodata 2 Lembar, Riwayat, Nilai)'],
            ];
            $permIds = [];
            foreach ($perms as [$slug, $name, $desc]) {
                $pRow = self::db()->find("SELECT id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if ($pRow) {
                    $pid = (int)$pRow['id'];
                } else {
                    self::db()->query("INSERT INTO `permissions` (`module_id`, `name`, `slug`, `description`, `created_at`) VALUES (?, ?, ?, ?, NOW())", [$moduleId, $name, $slug, $desc]);
                    $pid = (int)self::db()->lastInsertId();
                }
                if ($pid > 0) {
                    $permIds[] = $pid;
                }
            }
            if (!empty($permIds)) {
                $viewRow = self::db()->find("SELECT id FROM `permissions` WHERE `slug` = 'buku_angkatan.view' LIMIT 1");
                $viewId = (int)($viewRow['id'] ?? 0);
                $roleIds = [];
                $adminRoles = self::db()->findAll("SELECT id FROM `roles` WHERE slug IN ('super_admin','super-admin','admin','kesiswaan','kurikulum','tu')");
                foreach ($adminRoles as $r) {
                    $roleIds[(int)$r['id']] = (int)$r['id'];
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
            error_log('BukuAngkatanSiswaModel ensurePermissions error: ' . $e->getMessage());
        }
    }

    /**
     * Resolve URL pas foto siswa dengan prioritas:
     * 1) Foto khusus Buku Angkatan (`buku_angkatan_profil.foto_path`)
     * 2) Kolom `siswa.foto` di `public/uploads/siswa/`
     * 3) Konvensi `{nisn}.jpg` atau `{id}.jpg` di `public/uploads/siswa/`
     */
    public static function resolveFotoUrl(array $siswa, ?array $profil = null): ?string
    {
        if (!empty($profil['foto_path'])) {
            $rel = ltrim((string)$profil['foto_path'], '/');
            if (is_file(BASE_PATH . '/' . $rel)) {
                return url($rel);
            }
        }

        $fotoCol = trim((string)($siswa['foto'] ?? ''));
        if ($fotoCol !== '') {
            if (strpos($fotoCol, 'public/uploads/') === 0 && is_file(BASE_PATH . '/' . $fotoCol)) {
                return url($fotoCol);
            }
            if (strpos($fotoCol, 'uploads/') === 0 && is_file(BASE_PATH . '/public/' . $fotoCol)) {
                return url('public/' . $fotoCol);
            }
            if (is_file(BASE_PATH . '/public/uploads/siswa/' . $fotoCol)) {
                return url('public/uploads/siswa/' . $fotoCol);
            }
        }

        $candidates = [];
        if (!empty($siswa['nisn'])) {
            $n = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$siswa['nisn']);
            if ($n !== '') {
                $candidates[] = $n . '.jpg';
                $candidates[] = $n . '.jpeg';
                $candidates[] = $n . '.png';
            }
        }
        if (!empty($siswa['id'])) {
            $id = (int)$siswa['id'];
            $candidates[] = $id . '.jpg';
            $candidates[] = $id . '.png';
        }
        foreach ($candidates as $cand) {
            if (is_file(BASE_PATH . '/public/uploads/siswa/' . $cand)) {
                return url('public/uploads/siswa/' . $cand);
            }
        }

        return null;
    }

    public static function uploadFotoPas(?array $file, int $siswaId): ?string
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
        $info = @getimagesize($tmp);
        if (!$info || empty($info['mime']) || !in_array(strtolower($info['mime']), $allowedMime, true)) {
            return null;
        }

        $dir = BASE_PATH . '/public/uploads/buku-angkatan';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $safeExt = ($ext === 'jpeg') ? 'jpg' : $ext;
        $fname = 'foto_siswa_' . $siswaId . '_' . date('Ymd_His') . '.' . $safeExt;
        if (@move_uploaded_file($tmp, $dir . '/' . $fname)) {
            return 'public/uploads/buku-angkatan/' . $fname;
        }
        return null;
    }

    /**
     * Daftar siswa untuk indeks Buku Angkatan (mendukung filter unit, tahun akademik, kelas, status, search)
     */
    public static function getStudentList(array $filters, int $page = 1, int $perPage = 25): array
    {
        self::init();
        $where = ["s.is_active = 1"];
        $params = [];

        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            $jCond = Auth::jenjangSqlCondition('s.jenjang', $params);
            if ($jCond !== '1=1') {
                $where[] = "({$jCond})";
            }
        }

        $unit = self::normalizeUnit($filters['unit'] ?? '');
        if ($unit !== '' && in_array($unit, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
            if ($unit === 'PAUD') {
                $where[] = "UPPER(TRIM(s.jenjang)) IN ('PAUD','TK','KB')";
            } else {
                $where[] = "UPPER(TRIM(s.jenjang)) = ?";
                $params[] = $unit;
            }
        }

        $taId = (int)($filters['tahun_akademik_id'] ?? 0);
        if ($taId > 0) {
            $where[] = "s.tahun_akademik_id = ?";
            $params[] = $taId;
        }

        $kelas = trim((string)($filters['kelas'] ?? ''));
        if ($kelas !== '') {
            $where[] = "LOWER(TRIM(s.kelas)) = LOWER(?)";
            $params[] = $kelas;
        }

        $status = trim((string)($filters['status_siswa'] ?? ''));
        if ($status !== '') {
            $where[] = "s.status_siswa = ?";
            $params[] = $status;
        }

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(s.nama_lengkap LIKE ? OR s.nama LIKE ? OR s.nis LIKE ? OR s.nisn LIKE ? OR s.no_nik LIKE ? OR s.kelas LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $where);
        $totalRow = self::db()->find("SELECT COUNT(*) AS cnt FROM `siswa` s WHERE {$whereSql}", $params);
        $total = (int)($totalRow['cnt'] ?? 0);

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $rows = self::db()->findAll("
            SELECT s.*,
                   ta.nama_tahun AS ta_nama,
                   bap.no_buku_induk,
                   bap.tahun_angkatan,
                   bap.foto_path AS ba_foto_path,
                   bap.status_akhir AS ba_status_akhir,
                   (SELECT COUNT(*) FROM `buku_angkatan_riwayat_pendidikan` rp WHERE rp.siswa_id = s.id) AS manual_riwayat_cnt,
                   (SELECT COUNT(*) FROM `buku_angkatan_riwayat_nilai` rn WHERE rn.siswa_id = s.id) AS manual_nilai_cnt
            FROM `siswa` s
            LEFT JOIN `tahun_akademik` ta ON ta.id = s.tahun_akademik_id
            LEFT JOIN `buku_angkatan_profil` bap ON bap.siswa_id = s.id
            WHERE {$whereSql}
            ORDER BY s.jenjang ASC, s.kelas ASC, COALESCE(NULLIF(TRIM(s.nama_lengkap), ''), s.nama) ASC
            LIMIT {$perPage} OFFSET {$offset}
        ", $params);

        foreach ($rows as &$r) {
            $r['foto_url'] = self::resolveFotoUrl($r, ['foto_path' => $r['ba_foto_path'] ?? null]);
            $r['display_nama'] = trim((string)($r['nama_lengkap'] ?: ($r['nama'] ?? '-')));
            $r['unit_norm'] = self::normalizeUnit($r['jenjang'] ?? '');
        }
        unset($r);

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function getFilterOptions(int $taId = 0, string $unit = ''): array
    {
        self::init();
        $taList = [];
        $activeTaId = 0;
        try {
            $taList = self::db()->findAll("SELECT id, nama_tahun, is_active FROM `tahun_akademik` ORDER BY tanggal_mulai DESC, id DESC");
            foreach ($taList as $ta) {
                if (!empty($ta['is_active'])) {
                    $activeTaId = (int)$ta['id'];
                    break;
                }
            }
        } catch (Throwable $e) {}

        $kelasList = [];
        try {
            $w = ["is_active = 1", "kelas IS NOT NULL", "TRIM(kelas) != ''"];
            $p = [];
            if ($taId > 0) {
                $w[] = "tahun_akademik_id = ?";
                $p[] = $taId;
            }
            $uNorm = self::normalizeUnit($unit);
            if ($uNorm !== '' && in_array($uNorm, ['PAUD', 'SD', 'SMP', 'SMA'], true)) {
                if ($uNorm === 'PAUD') {
                    $w[] = "UPPER(TRIM(jenjang)) IN ('PAUD','TK','KB')";
                } else {
                    $w[] = "UPPER(TRIM(jenjang)) = ?";
                    $p[] = $uNorm;
                }
            }
            $kRows = self::db()->findAll("SELECT DISTINCT TRIM(kelas) AS kelas FROM `siswa` WHERE " . implode(' AND ', $w) . " ORDER BY kelas ASC", $p);
            foreach ($kRows as $kr) {
                $kelasList[] = $kr['kelas'];
            }
            natcasesort($kelasList);
            $kelasList = array_values($kelasList);
        } catch (Throwable $e) {}

        return [
            'ta_list' => $taList,
            'active_ta_id' => $activeTaId,
            'kelas_list' => $kelasList,
        ];
    }

    /**
     * Ambil semua record `siswa` yang merujuk ke siswa yang sama (lintas tahun akademik)
     * menggunakan kecocokan `id`, `nisn`, `nis`, atau `no_nik` (dan fallback nama+tgl_lahir).
     */
    public static function findRelatedSiswaRecords(array $siswa): array
    {
        $id = (int)($siswa['id'] ?? 0);
        if ($id <= 0) {
            return [];
        }

        $conds = ["s.id = ?"];
        $params = [$id];

        $nisn = trim((string)($siswa['nisn'] ?? ''));
        if ($nisn !== '' && $nisn !== '-' && strlen($nisn) >= 5) {
            $conds[] = "TRIM(s.nisn) = ?";
            $params[] = $nisn;
        }

        $nik = trim((string)($siswa['no_nik'] ?? ''));
        if ($nik !== '' && $nik !== '-' && strlen($nik) >= 8) {
            $conds[] = "TRIM(s.no_nik) = ?";
            $params[] = $nik;
        }

        $nis = trim((string)($siswa['nis'] ?? ''));
        if ($nis !== '' && $nis !== '-' && strlen($nis) >= 3) {
            $conds[] = "(TRIM(s.nis) = ? AND UPPER(TRIM(COALESCE(s.jenjang,''))) = UPPER(TRIM(?)))";
            $params[] = $nis;
            $params[] = (string)($siswa['jenjang'] ?? '');
        }

        $nama = trim((string)($siswa['nama_lengkap'] ?: ($siswa['nama'] ?? '')));
        $tglLahir = trim((string)($siswa['tgl_lahir'] ?? ''));
        if ($nama !== '' && $tglLahir !== '' && $tglLahir !== '0000-00-00') {
            $conds[] = "(LOWER(TRIM(COALESCE(NULLIF(s.nama_lengkap,''), s.nama))) = LOWER(?) AND s.tgl_lahir = ?)";
            $params[] = $nama;
            $params[] = $tglLahir;
        }

        try {
            $rows = self::db()->findAll("
                SELECT s.id, s.tahun_akademik_id, s.tahun_ajaran, s.semester, s.jenjang, s.kelas, s.status_siswa,
                       ta.nama_tahun AS ta_nama, ta.tanggal_mulai AS ta_mulai
                FROM `siswa` s
                LEFT JOIN `tahun_akademik` ta ON ta.id = s.tahun_akademik_id
                WHERE " . implode(' OR ', $conds) . "
                ORDER BY COALESCE(ta.tanggal_mulai, '1900-01-01') ASC, s.id ASC
            ", $params);
            return $rows ?: [];
        } catch (Throwable $e) {
            return [[
                'id' => $id,
                'tahun_akademik_id' => $siswa['tahun_akademik_id'] ?? 0,
                'tahun_ajaran' => $siswa['tahun_ajaran'] ?? '',
                'semester' => $siswa['semester'] ?? '',
                'jenjang' => $siswa['jenjang'] ?? '',
                'kelas' => $siswa['kelas'] ?? '',
                'status_siswa' => $siswa['status_siswa'] ?? 'Aktif',
                'ta_nama' => $siswa['ta_nama'] ?? ($siswa['tahun_ajaran'] ?? ''),
            ]];
        }
    }

    /**
     * Cari nama Wali Kelas dari tabel master `kelas` untuk kombinasi (nama_kelas, tahun_akademik_id)
     */
    private static function lookupWaliKelas(string $namaKelas, int $taId = 0): string
    {
        $kRaw = trim($namaKelas);
        if ($kRaw === '') {
            return '-';
        }
        $kStrip = trim(preg_replace('/^kelas\s+/i', '', $kRaw));
        $kWith = 'Kelas ' . $kStrip;

        try {
            if ($taId > 0) {
                $row = self::db()->find("
                    SELECT wali_kelas FROM `kelas`
                    WHERE tahun_akademik_id = ?
                      AND (LOWER(TRIM(nama_kelas)) = LOWER(?) OR LOWER(TRIM(nama_kelas)) = LOWER(?) OR LOWER(TRIM(nama_kelas)) = LOWER(?))
                      AND wali_kelas IS NOT NULL AND TRIM(wali_kelas) != ''
                    LIMIT 1
                ", [$taId, $kRaw, $kStrip, $kWith]);
                if ($row && trim((string)$row['wali_kelas']) !== '') {
                    return trim((string)$row['wali_kelas']);
                }
            }

            $rowAny = self::db()->find("
                SELECT wali_kelas FROM `kelas`
                WHERE (LOWER(TRIM(nama_kelas)) = LOWER(?) OR LOWER(TRIM(nama_kelas)) = LOWER(?) OR LOWER(TRIM(nama_kelas)) = LOWER(?))
                  AND wali_kelas IS NOT NULL AND TRIM(wali_kelas) != ''
                ORDER BY tahun_akademik_id DESC, id DESC
                LIMIT 1
            ", [$kRaw, $kStrip, $kWith]);
            if ($rowAny && trim((string)$rowAny['wali_kelas']) !== '') {
                return trim((string)$rowAny['wali_kelas']);
            }
        } catch (Throwable $e) {}

        return '-';
    }

    /**
     * Riwayat Pendidikan Lengkap (Kelas berapa semua & siapa semua wali kelasnya)
     * Menggabungkan otomatis data lintas Tahun Akademik dari `siswa` + `kelas`
     * dengan riwayat manual di `buku_angkatan_riwayat_pendidikan`.
     */
    public static function getRiwayatPendidikan(array $siswa, array $relatedRecords = []): array
    {
        self::init();
        $siswaId = (int)($siswa['id'] ?? 0);
        if (empty($relatedRecords)) {
            $relatedRecords = self::findRelatedSiswaRecords($siswa);
        }

        $items = [];
        $seenKeys = [];

        // 1. Dari catatan manual `buku_angkatan_riwayat_pendidikan` (diprioritaskan jika sama persis)
        $manualRows = [];
        try {
            $manualRows = self::db()->findAll("
                SELECT * FROM `buku_angkatan_riwayat_pendidikan`
                WHERE siswa_id = ?
                ORDER BY urutan ASC, tahun_ajaran ASC, id ASC
            ", [$siswaId]);
        } catch (Throwable $e) {}

        foreach ($manualRows as $mr) {
            $ta = trim((string)($mr['tahun_ajaran'] ?? ''));
            $kls = trim((string)($mr['nama_kelas'] ?? ''));
            $key = strtolower($ta . '|' . preg_replace('/^kelas\s+/i', '', $kls));
            $seenKeys[$key] = true;
            $items[] = [
                'id' => (int)$mr['id'],
                'source' => 'manual',
                'tahun_ajaran' => $ta ?: '-',
                'semester' => trim((string)($mr['semester'] ?? 'Ganjil & Genap')),
                'unit' => self::normalizeUnit($mr['unit'] ?? ($siswa['jenjang'] ?? '')),
                'tingkat' => trim((string)($mr['tingkat'] ?? self::extractTingkatFromKelas($kls))),
                'nama_kelas' => $kls ?: '-',
                'wali_kelas' => trim((string)($mr['wali_kelas'] ?? '')) ?: self::lookupWaliKelas($kls, 0),
                'status_kenaikan' => trim((string)($mr['status_kenaikan'] ?? 'Naik Kelas')),
                'keterangan' => trim((string)($mr['keterangan'] ?? '')),
                'sort_key' => sprintf('%04d_%s', (int)($mr['urutan'] ?? 10), $ta),
            ];
        }

        // 2. Otomatis dari tabel `siswa` lintas tahun akademik + lookup `kelas.wali_kelas`
        foreach ($relatedRecords as $rr) {
            $ta = trim((string)($rr['ta_nama'] ?: ($rr['tahun_ajaran'] ?? '')));
            $kls = trim((string)($rr['kelas'] ?? ''));
            if ($kls === '') {
                continue;
            }
            $key = strtolower($ta . '|' . preg_replace('/^kelas\s+/i', '', $kls));
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;

            $wali = self::lookupWaliKelas($kls, (int)($rr['tahun_akademik_id'] ?? 0));
            $statusSiswa = trim((string)($rr['status_siswa'] ?? 'Aktif'));
            $items[] = [
                'id' => 0,
                'source' => 'otomatis',
                'tahun_ajaran' => $ta ?: '-',
                'semester' => trim((string)($rr['semester'] ?? 'Ganjil & Genap')) ?: 'Ganjil & Genap',
                'unit' => self::normalizeUnit($rr['jenjang'] ?? ($siswa['jenjang'] ?? '')),
                'tingkat' => self::extractTingkatFromKelas($kls),
                'nama_kelas' => $kls,
                'wali_kelas' => $wali,
                'status_kenaikan' => $statusSiswa,
                'keterangan' => 'Tercatat otomatis dari Master Siswa & Kelas',
                'sort_key' => '5000_' . ($ta ?: '9999'),
            ];
        }

        usort($items, function ($a, $b) {
            $taCmp = strcmp((string)$a['tahun_ajaran'], (string)$b['tahun_ajaran']);
            if ($taCmp !== 0) {
                return $taCmp;
            }
            return strnatcasecmp((string)$a['nama_kelas'], (string)$b['nama_kelas']);
        });

        return $items;
    }

    private static function extractTingkatFromKelas(string $kelas): string
    {
        if (preg_match('/\b(10|11|12|XII|XI|X|IX|VIII|VII|[1-9])\b/i', $kelas, $m)) {
            return 'Kelas ' . strtoupper($m[1]);
        }
        return $kelas !== '' ? $kelas : '-';
    }

    public static function predikatDariNilai(float $nilai): string
    {
        if ($nilai >= 90) return 'A';
        if ($nilai >= 80) return 'B';
        if ($nilai >= 70) return 'C';
        return 'D';
    }

    /**
     * Riwayat Rekap Nilai Setiap Mapel (lintas tahun ajaran, kelas, semester)
     * Menggabungkan otomatis dari:
     * 1) `nilai_detail` + `nilai_group` + `perangkat_pembelajaran` (Modul Kelola Nilai)
     * 2) `perangkat_buku_nilai` + `perangkat_buku_nilai_rekap` (Buku Nilai Perangkat Pembelajaran)
     * 3) `buku_angkatan_riwayat_nilai` (Arsip Nilai Manual di Buku Angkatan)
     */
    public static function getRiwayatNilai(array $siswa, array $relatedRecords = []): array
    {
        self::init();
        $siswaId = (int)($siswa['id'] ?? 0);
        if (empty($relatedRecords)) {
            $relatedRecords = self::findRelatedSiswaRecords($siswa);
        }

        $allSiswaIds = [$siswaId];
        $siswaMapMeta = [];
        foreach ($relatedRecords as $rr) {
            $rid = (int)($rr['id'] ?? 0);
            if ($rid > 0) {
                $allSiswaIds[$rid] = $rid;
                $siswaMapMeta[$rid] = [
                    'tahun_ajaran' => trim((string)($rr['ta_nama'] ?: ($rr['tahun_ajaran'] ?? ''))),
                    'kelas' => trim((string)($rr['kelas'] ?? '')),
                ];
            }
        }
        $idList = array_values($allSiswaIds);
        $inPh = implode(',', array_fill(0, count($idList), '?'));

        $entries = [];
        $seenKey = [];

        // 1. Arsip Manual (`buku_angkatan_riwayat_nilai`) — diprioritaskan jika ada
        try {
            $manRows = self::db()->findAll("
                SELECT * FROM `buku_angkatan_riwayat_nilai`
                WHERE siswa_id IN ({$inPh})
                ORDER BY tahun_ajaran ASC, FIELD(semester, 'Ganjil', 'Genap', '1', '2'), mata_pelajaran ASC
            ", $idList);
            foreach ($manRows as $mr) {
                $nilai = (float)$mr['nilai_akhir'];
                $ta = trim((string)$mr['tahun_ajaran']);
                $sem = trim((string)$mr['semester']);
                $kls = trim((string)$mr['nama_kelas']);
                $mp = trim((string)$mr['mata_pelajaran']);
                $dedup = strtolower("{$ta}|{$sem}|{$mp}");
                $seenKey[$dedup] = true;
                $entries[] = [
                    'id' => (int)$mr['id'],
                    'source' => 'manual',
                    'tahun_ajaran' => $ta,
                    'semester' => $sem,
                    'nama_kelas' => $kls,
                    'mata_pelajaran' => $mp,
                    'kkm' => (int)($mr['kkm'] ?: 75),
                    'nilai_akhir' => round($nilai, 1),
                    'predikat' => trim((string)($mr['predikat'] ?? '')) ?: self::predikatDariNilai($nilai),
                    'catatan' => trim((string)($mr['catatan'] ?? '')),
                ];
            }
        } catch (Throwable $e) {}

        // 2. Dari Modul Kelola Nilai (`nilai_detail` + `nilai_group` + `perangkat_pembelajaran`)
        try {
            $ndRows = self::db()->findAll("
                SELECT
                    COALESCE(ta.nama_tahun, '') AS ta_nama,
                    COALESCE(g.semester, pp.semester, 'Ganjil') AS semester,
                    COALESCE(NULLIF(TRIM(pp.tingkat_kelas), ''), '') AS pp_kelas,
                    TRIM(pp.mata_pelajaran) AS mata_pelajaran,
                    ROUND(AVG(nd.nilai), 1) AS avg_nilai,
                    COUNT(nd.id) AS jml_asesmen,
                    nd.siswa_id
                FROM `nilai_detail` nd
                LEFT JOIN `nilai_group` g ON g.id = nd.group_id
                LEFT JOIN `tahun_akademik` ta ON ta.id = g.tahun_akademik_id
                JOIN `perangkat_pembelajaran` pp ON FLOOR(nd.cpatp_row_index / 100000) = pp.id
                WHERE nd.siswa_id IN ({$inPh})
                  AND nd.nilai > 0
                  AND pp.mata_pelajaran IS NOT NULL
                  AND TRIM(pp.mata_pelajaran) != ''
                GROUP BY ta_nama, semester, pp_kelas, mata_pelajaran, nd.siswa_id
                ORDER BY ta_nama ASC, semester ASC, mata_pelajaran ASC
            ", $idList);

            foreach ($ndRows as $nr) {
                $sid = (int)$nr['siswa_id'];
                $ta = trim((string)$nr['ta_nama']) ?: ($siswaMapMeta[$sid]['tahun_ajaran'] ?? ($siswa['tahun_ajaran'] ?? '-'));
                $sem = trim((string)$nr['semester']);
                if ($sem === '1') $sem = 'Ganjil';
                elseif ($sem === '2') $sem = 'Genap';
                $kls = trim((string)$nr['pp_kelas']) ?: ($siswaMapMeta[$sid]['kelas'] ?? ($siswa['kelas'] ?? '-'));
                $mp = trim((string)$nr['mata_pelajaran']);
                $nilai = (float)$nr['avg_nilai'];
                $dedup = strtolower("{$ta}|{$sem}|{$mp}");
                if (isset($seenKey[$dedup])) {
                    continue;
                }
                $seenKey[$dedup] = true;
                $entries[] = [
                    'id' => 0,
                    'source' => 'kelola_nilai',
                    'tahun_ajaran' => $ta,
                    'semester' => $sem,
                    'nama_kelas' => $kls,
                    'mata_pelajaran' => $mp,
                    'kkm' => 75,
                    'nilai_akhir' => round($nilai, 1),
                    'predikat' => self::predikatDariNilai($nilai),
                    'catatan' => 'Rata-rata ' . (int)$nr['jml_asesmen'] . ' asesmen (Kelola Nilai)',
                ];
            }
        } catch (Throwable $e) {}

        // 3. Dari Buku Nilai Perangkat Pembelajaran (`perangkat_buku_nilai` & `perangkat_buku_nilai_rekap`)
        try {
            $pbnRows = self::db()->findAll("
                SELECT
                    COALESCE(ta.nama_tahun, '') AS ta_nama,
                    pbn.semester,
                    MAX(pbn.nama_kelas) AS nama_kelas,
                    TRIM(pbn.mata_pelajaran) AS mata_pelajaran,
                    ROUND(AVG(pbn.nilai), 1) AS avg_tp,
                    MAX(r.nilai_sts) AS nilai_sts,
                    MAX(r.nilai_sas) AS nilai_sas,
                    COALESCE(MAX(cfg.kkm), 75) AS kkm,
                    pbn.siswa_id
                FROM `perangkat_buku_nilai` pbn
                LEFT JOIN `tahun_akademik` ta ON ta.id = pbn.tahun_akademik_id
                LEFT JOIN `perangkat_buku_nilai_rekap` r
                       ON r.tahun_akademik_id = pbn.tahun_akademik_id
                      AND r.semester = pbn.semester
                      AND r.nama_kelas_norm = pbn.nama_kelas_norm
                      AND r.mata_pelajaran = pbn.mata_pelajaran
                      AND r.siswa_id = pbn.siswa_id
                LEFT JOIN `perangkat_buku_nilai_config` cfg
                       ON cfg.tahun_akademik_id = pbn.tahun_akademik_id
                      AND cfg.semester = pbn.semester
                      AND cfg.nama_kelas_norm = pbn.nama_kelas_norm
                      AND cfg.mata_pelajaran = pbn.mata_pelajaran
                WHERE pbn.siswa_id IN ({$inPh})
                  AND pbn.nilai IS NOT NULL
                GROUP BY pbn.tahun_akademik_id, pbn.semester, pbn.nama_kelas_norm, pbn.mata_pelajaran, pbn.siswa_id
                ORDER BY ta_nama ASC, pbn.semester ASC, pbn.mata_pelajaran ASC
            ", $idList);

            foreach ($pbnRows as $pr) {
                $sid = (int)$pr['siswa_id'];
                $ta = trim((string)$pr['ta_nama']) ?: ($siswaMapMeta[$sid]['tahun_ajaran'] ?? ($siswa['tahun_ajaran'] ?? '-'));
                $sem = trim((string)$pr['semester']) ?: 'Ganjil';
                $kls = trim((string)$pr['nama_kelas']) ?: ($siswaMapMeta[$sid]['kelas'] ?? ($siswa['kelas'] ?? '-'));
                $mp = trim((string)$pr['mata_pelajaran']);
                $dedup = strtolower("{$ta}|{$sem}|{$mp}");
                if (isset($seenKey[$dedup])) {
                    continue;
                }
                $seenKey[$dedup] = true;

                $parts = [];
                if ($pr['avg_tp'] !== null) $parts[] = (float)$pr['avg_tp'];
                if ($pr['nilai_sts'] !== null) $parts[] = (float)$pr['nilai_sts'];
                if ($pr['nilai_sas'] !== null) $parts[] = (float)$pr['nilai_sas'];
                $nilai = !empty($parts) ? round(array_sum($parts) / count($parts), 1) : 0.0;

                $entries[] = [
                    'id' => 0,
                    'source' => 'buku_nilai',
                    'tahun_ajaran' => $ta,
                    'semester' => $sem,
                    'nama_kelas' => $kls,
                    'mata_pelajaran' => $mp,
                    'kkm' => (int)($pr['kkm'] ?: 75),
                    'nilai_akhir' => $nilai,
                    'predikat' => self::predikatDariNilai($nilai),
                    'catatan' => 'Sinkron otomatis Buku Nilai Guru',
                ];
            }
        } catch (Throwable $e) {}

        // Bangun 2 struktur tampilan: (a) per Periode (TA + Kelas + Semester) dan (b) Matriks per Mata Pelajaran
        $byPeriode = [];
        $matrixPeriods = [];
        $matrixMapel = [];

        foreach ($entries as $e) {
            $pKey = $e['tahun_ajaran'] . '||' . $e['nama_kelas'] . '||' . $e['semester'];
            if (!isset($byPeriode[$pKey])) {
                $byPeriode[$pKey] = [
                    'key' => $pKey,
                    'tahun_ajaran' => $e['tahun_ajaran'],
                    'nama_kelas' => $e['nama_kelas'],
                    'semester' => $e['semester'],
                    'label_short' => trim($e['nama_kelas']) . ' (' . ($e['semester'] === 'Genap' ? 'Smt 2' : 'Smt 1') . ' ' . $e['tahun_ajaran'] . ')',
                    'items' => [],
                    'avg' => 0.0,
                ];
                $matrixPeriods[$pKey] = $byPeriode[$pKey]['label_short'];
            }
            $byPeriode[$pKey]['items'][] = $e;

            $mp = $e['mata_pelajaran'];
            if (!isset($matrixMapel[$mp])) {
                $matrixMapel[$mp] = [
                    'mata_pelajaran' => $mp,
                    'scores' => [],
                    'avg' => 0.0,
                ];
            }
            $matrixMapel[$mp]['scores'][$pKey] = $e['nilai_akhir'];
        }

        foreach ($byPeriode as &$bp) {
            $sum = 0.0;
            foreach ($bp['items'] as $it) {
                $sum += (float)$it['nilai_akhir'];
            }
            $bp['avg'] = count($bp['items']) > 0 ? round($sum / count($bp['items']), 1) : 0.0;
        }
        unset($bp);

        ksort($matrixMapel);
        foreach ($matrixMapel as &$mm) {
            $vals = array_values($mm['scores']);
            $mm['avg'] = count($vals) > 0 ? round(array_sum($vals) / count($vals), 1) : 0.0;
            $mm['predikat'] = self::predikatDariNilai($mm['avg']);
        }
        unset($mm);

        return [
            'entries'        => $entries,
            'by_periode'     => array_values($byPeriode),
            'matrix_periods' => $matrixPeriods,
            'matrix_mapel'   => array_values($matrixMapel),
        ];
    }

    /**
     * Ambil prestasi siswa dari tabel `siswa_prestasi` (jika tersedia)
     */
    public static function getPrestasi(int $siswaId): array
    {
        try {
            return self::db()->findAll("
                SELECT * FROM `siswa_prestasi`
                WHERE siswa_id = ?
                ORDER BY tanggal DESC, id DESC
                LIMIT 30
            ", [$siswaId]);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil paket lengkap Buku Angkatan 1 siswa (biodata + profil tambahan + foto + riwayat pendidikan + rekap nilai + prestasi + unit profile)
     */
    public static function getFullStudentBook(int $siswaId): ?array
    {
        self::init();
        $siswa = self::db()->find("
            SELECT s.*, ta.nama_tahun AS ta_nama
            FROM `siswa` s
            LEFT JOIN `tahun_akademik` ta ON ta.id = s.tahun_akademik_id
            WHERE s.id = ?
            LIMIT 1
        ", [$siswaId]);
        if (!$siswa) {
            return null;
        }

        $profil = self::db()->find("SELECT * FROM `buku_angkatan_profil` WHERE siswa_id = ? LIMIT 1", [$siswaId]) ?: [];
        $related = self::findRelatedSiswaRecords($siswa);
        $riwayatPendidikan = self::getRiwayatPendidikan($siswa, $related);
        $riwayatNilai = self::getRiwayatNilai($siswa, $related);
        $prestasi = self::getPrestasi($siswaId);
        $fotoUrl = self::resolveFotoUrl($siswa, $profil);

        $unit = self::normalizeUnit($siswa['jenjang'] ?? 'SD') ?: 'SD';
        $unitProfile = [
            'nama_lembaga' => strtoupper($unit) . ' ISLAM TERPADU BINA INSAN PALU',
            'logo_url' => 'public/assets/images/logo.png',
            'kepala_sekolah' => ['nama' => 'Kepala Sekolah', 'nip' => '-'],
        ];
        try {
            $engineFile = BASE_PATH . '/modules/kelola-perangkat-pembelajaran/models/HariEfektifEngine.php';
            if (is_file($engineFile)) {
                require_once $engineFile;
                $eng = new HariEfektifEngine();
                $up = $eng->getUnitProfile($unit);
                if (is_array($up)) {
                    $unitProfile = array_merge($unitProfile, $up);
                }
            }
        } catch (Throwable $e) {}

        return [
            'siswa'              => $siswa,
            'profil'             => $profil,
            'foto_url'           => $fotoUrl,
            'unit'               => $unit,
            'unit_profile'       => $unitProfile,
            'riwayat_pendidikan' => $riwayatPendidikan,
            'riwayat_nilai'      => $riwayatNilai,
            'prestasi'           => $prestasi,
        ];
    }

    public static function saveProfilTambahan(int $siswaId, array $post, ?array $fotoFile = null, int $userId = 1): void
    {
        self::init();
        $existing = self::db()->find("SELECT * FROM `buku_angkatan_profil` WHERE siswa_id = ? LIMIT 1", [$siswaId]);
        $fotoPath = $existing['foto_path'] ?? null;

        $uploaded = self::uploadFotoPas($fotoFile, $siswaId);
        if ($uploaded) {
            if (!empty($fotoPath) && strpos((string)$fotoPath, 'public/uploads/buku-angkatan/') === 0) {
                $abs = BASE_PATH . '/' . ltrim((string)$fotoPath, '/');
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            $fotoPath = $uploaded;
        }

        $tglDiterima = trim((string)($post['tanggal_diterima'] ?? ''));
        $tglDiterima = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDiterima) ? $tglDiterima : null;
        $tglLulus = trim((string)($post['tanggal_lulus'] ?? ''));
        $tglLulus = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLulus) ? $tglLulus : null;

        $params = [
            trim((string)($post['no_buku_induk'] ?? '')) ?: null,
            trim((string)($post['tahun_angkatan'] ?? '')) ?: null,
            $tglDiterima,
            trim((string)($post['diterima_di_kelas'] ?? '')) ?: null,
            trim((string)($post['golongan_darah'] ?? '')) ?: null,
            trim((string)($post['agama'] ?? 'Islam')) ?: 'Islam',
            trim((string)($post['kewarganegaraan'] ?? 'Indonesia')) ?: 'Indonesia',
            trim((string)($post['bahasa_sehari_hari'] ?? 'Bahasa Indonesia')) ?: 'Bahasa Indonesia',
            trim((string)($post['hobi_bakat'] ?? '')) ?: null,
            trim((string)($post['cita_cita'] ?? '')) ?: null,
            trim((string)($post['riwayat_penyakit'] ?? '')) ?: null,
            trim((string)($post['nama_wali'] ?? '')) ?: null,
            trim((string)($post['hubungan_wali'] ?? '')) ?: null,
            trim((string)($post['pekerjaan_wali'] ?? '')) ?: null,
            trim((string)($post['no_hp_wali'] ?? '')) ?: null,
            trim((string)($post['alamat_wali'] ?? '')) ?: null,
            trim((string)($post['status_akhir'] ?? 'Aktif')) ?: 'Aktif',
            $tglLulus,
            trim((string)($post['no_ijazah'] ?? '')) ?: null,
            trim((string)($post['melanjutkan_ke'] ?? '')) ?: null,
            trim((string)($post['catatan_perkembangan'] ?? '')) ?: null,
            $fotoPath,
            $userId,
            $siswaId,
        ];

        if ($existing) {
            self::db()->query("
                UPDATE `buku_angkatan_profil` SET
                    no_buku_induk = ?, tahun_angkatan = ?, tanggal_diterima = ?, diterima_di_kelas = ?,
                    golongan_darah = ?, agama = ?, kewarganegaraan = ?, bahasa_sehari_hari = ?,
                    hobi_bakat = ?, cita_cita = ?, riwayat_penyakit = ?,
                    nama_wali = ?, hubungan_wali = ?, pekerjaan_wali = ?, no_hp_wali = ?, alamat_wali = ?,
                    status_akhir = ?, tanggal_lulus = ?, no_ijazah = ?, melanjutkan_ke = ?, catatan_perkembangan = ?,
                    foto_path = ?, updated_by = ?
                WHERE siswa_id = ?
            ", $params);
        } else {
            self::db()->query("
                INSERT INTO `buku_angkatan_profil` (
                    no_buku_induk, tahun_angkatan, tanggal_diterima, diterima_di_kelas,
                    golongan_darah, agama, kewarganegaraan, bahasa_sehari_hari,
                    hobi_bakat, cita_cita, riwayat_penyakit,
                    nama_wali, hubungan_wali, pekerjaan_wali, no_hp_wali, alamat_wali,
                    status_akhir, tanggal_lulus, no_ijazah, melanjutkan_ke, catatan_perkembangan,
                    foto_path, updated_by, siswa_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", $params);
        }
    }

    public static function addRiwayatPendidikan(int $siswaId, array $post, int $userId = 1): void
    {
        self::init();
        $ta = trim((string)($post['tahun_ajaran'] ?? ''));
        $kelas = trim((string)($post['nama_kelas'] ?? ''));
        if ($ta === '' || $kelas === '') {
            throw new InvalidArgumentException('Tahun Ajaran dan Nama Kelas wajib diisi.');
        }
        self::db()->query("
            INSERT INTO `buku_angkatan_riwayat_pendidikan`
            (siswa_id, tahun_ajaran, semester, unit, tingkat, nama_kelas, wali_kelas, status_kenaikan, keterangan, urutan, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $siswaId,
            $ta,
            trim((string)($post['semester'] ?? 'Ganjil & Genap')) ?: 'Ganjil & Genap',
            self::normalizeUnit($post['unit'] ?? ''),
            trim((string)($post['tingkat'] ?? self::extractTingkatFromKelas($kelas))),
            $kelas,
            trim((string)($post['wali_kelas'] ?? '')) ?: null,
            trim((string)($post['status_kenaikan'] ?? 'Naik Kelas')) ?: 'Naik Kelas',
            trim((string)($post['keterangan'] ?? '')) ?: null,
            max(1, (int)($post['urutan'] ?? 1)),
            $userId,
        ]);
    }

    public static function deleteRiwayatPendidikan(int $id, int $siswaId): void
    {
        self::init();
        self::db()->query("DELETE FROM `buku_angkatan_riwayat_pendidikan` WHERE id = ? AND siswa_id = ?", [$id, $siswaId]);
    }

    public static function addRiwayatNilai(int $siswaId, array $post, int $userId = 1): void
    {
        self::init();
        $ta = trim((string)($post['tahun_ajaran'] ?? ''));
        $sem = trim((string)($post['semester'] ?? 'Ganjil'));
        $kelas = trim((string)($post['nama_kelas'] ?? ''));
        $mapel = trim((string)($post['mata_pelajaran'] ?? ''));
        $nilai = isset($post['nilai_akhir']) && $post['nilai_akhir'] !== '' ? (float)$post['nilai_akhir'] : -1;

        if ($ta === '' || $kelas === '' || $mapel === '' || $nilai < 0 || $nilai > 100) {
            throw new InvalidArgumentException('Tahun Ajaran, Kelas, Mata Pelajaran, dan Nilai (0-100) wajib diisi dengan benar.');
        }

        $kkm = max(1, min(100, (int)($post['kkm'] ?? 75)));
        $pred = trim((string)($post['predikat'] ?? '')) ?: self::predikatDariNilai($nilai);

        self::db()->query("
            INSERT INTO `buku_angkatan_riwayat_nilai`
            (siswa_id, tahun_ajaran, semester, nama_kelas, mata_pelajaran, kkm, nilai_akhir, predikat, catatan, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $siswaId,
            $ta,
            in_array($sem, ['Ganjil', 'Genap'], true) ? $sem : 'Ganjil',
            $kelas,
            $mapel,
            $kkm,
            round($nilai, 2),
            $pred,
            trim((string)($post['catatan'] ?? '')) ?: null,
            $userId,
        ]);
    }

    public static function deleteRiwayatNilai(int $id, int $siswaId): void
    {
        self::init();
        self::db()->query("DELETE FROM `buku_angkatan_riwayat_nilai` WHERE id = ? AND siswa_id = ?", [$id, $siswaId]);
    }

    public static function formatTanggalIndo(?string $dateStr): string
    {
        if (!$dateStr || $dateStr === '0000-00-00') {
            return '-';
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return (string)$dateStr;
        }
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return date('d', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
    }
}
