<?php
/**
 * BukuNilaiModel - Buku Nilai Per Kelas (Administrasi Pembelajaran)
 * Portal BIP
 *
 * Fitur:
 * - Menampilkan seluruh kelas yang diampu guru dalam bentuk Tab per Kelas (bersumber dari Penugasan Mengajar, Jadwal, & RPP)
 * - Mengambil daftar Tujuan Pembelajaran (TP) otomatis dari setiap RPP/Modul Ajar pada kelas & mapel terkait
 * - Menyimpan nilai per siswa per TP RPP + STS/SAS/Catatan & konfigurasi KKM/KKTP
 */

class BukuNilaiModel
{
    private static bool $schemaChecked = false;

    private static function db(): Database
    {
        return Database::getInstance();
    }

    public static function ensureSchema(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `perangkat_buku_nilai` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `tahun_akademik_id` INT(11) NOT NULL DEFAULT 0,
                    `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                    `guru_id` BIGINT UNSIGNED DEFAULT NULL,
                    `unit` VARCHAR(30) DEFAULT NULL,
                    `nama_kelas` VARCHAR(120) NOT NULL,
                    `nama_kelas_norm` VARCHAR(120) NOT NULL,
                    `mata_pelajaran` VARCHAR(150) NOT NULL,
                    `siswa_id` BIGINT UNSIGNED NOT NULL,
                    `rpp_id` BIGINT UNSIGNED NOT NULL,
                    `tp_index` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                    `tp_kode` VARCHAR(50) DEFAULT NULL,
                    `tp_label` VARCHAR(500) DEFAULT NULL,
                    `nilai` DECIMAL(5,2) DEFAULT NULL,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `updated_by` BIGINT UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pbn_entry` (`tahun_akademik_id`, `semester`, `nama_kelas_norm`, `mata_pelajaran`, `siswa_id`, `rpp_id`, `tp_index`),
                    KEY `idx_pbn_lookup` (`tahun_akademik_id`, `semester`, `nama_kelas_norm`, `mata_pelajaran`),
                    KEY `idx_pbn_siswa` (`siswa_id`),
                    KEY `idx_pbn_rpp` (`rpp_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `perangkat_buku_nilai_config` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `tahun_akademik_id` INT(11) NOT NULL DEFAULT 0,
                    `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                    `nama_kelas_norm` VARCHAR(120) NOT NULL,
                    `mata_pelajaran` VARCHAR(150) NOT NULL,
                    `kkm` INT(11) NOT NULL DEFAULT 75,
                    `updated_by` BIGINT UNSIGNED DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pbnc` (`tahun_akademik_id`, `semester`, `nama_kelas_norm`, `mata_pelajaran`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `perangkat_buku_nilai_rekap` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `tahun_akademik_id` INT(11) NOT NULL DEFAULT 0,
                    `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                    `nama_kelas_norm` VARCHAR(120) NOT NULL,
                    `mata_pelajaran` VARCHAR(150) NOT NULL,
                    `siswa_id` BIGINT UNSIGNED NOT NULL,
                    `nilai_sts` DECIMAL(5,2) DEFAULT NULL,
                    `nilai_sas` DECIMAL(5,2) DEFAULT NULL,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `updated_by` BIGINT UNSIGNED DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pbnr` (`tahun_akademik_id`, `semester`, `nama_kelas_norm`, `mata_pelajaran`, `siswa_id`),
                    KEY `idx_pbnr_lookup` (`tahun_akademik_id`, `semester`, `nama_kelas_norm`, `mata_pelajaran`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            error_log('BukuNilaiModel::ensureSchema error: ' . $e->getMessage());
        }
    }

    /**
     * Normalisasi nama kelas (hapus awalan "Kelas ", rapikan spasi, lowercase)
     */
    public static function normalizeKelasName(?string $raw): string
    {
        $s = trim((string)$raw);
        if ($s === '') {
            return '';
        }
        $s = preg_replace('/^kelas\s+/i', '', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return strtolower(trim($s));
    }

    /**
     * Format label tampil kelas yang rapi (tanpa duplikasi kata "Kelas")
     */
    public static function formatKelasDisplay(?string $raw): string
    {
        $s = trim((string)$raw);
        if ($s === '') {
            return '';
        }
        $s = preg_replace('/^kelas\s+/i', '', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim($s);
    }

    /**
     * Normalisasi nama mata pelajaran
     */
    public static function normalizeMapel(?string $raw): string
    {
        $s = preg_replace('/\s+/', ' ', trim((string)$raw));
        return strtolower($s);
    }

    /**
     * Ekstrak angka tingkat kelas (misal "Kelas 3 Abdurrahman" -> 3, "VII A" -> 7, "10 IPA 1" -> 10)
     */
    public static function extractTingkatAngka(?string $kelas): ?int
    {
        $s = self::normalizeKelasName($kelas);
        if ($s === '') {
            return null;
        }
        if (preg_match('/\b(1[0-2]|[1-9])\b/', $s, $m)) {
            return (int)$m[1];
        }
        $romans = [
            'xii' => 12, 'xi' => 11, 'ix' => 9, 'viii' => 8, 'vii' => 7,
            'vi' => 6, 'iv' => 4, 'iii' => 3, 'ii' => 2, 'x' => 10, 'v' => 5, 'i' => 1
        ];
        foreach ($romans as $rom => $num) {
            if (preg_match('/\b' . $rom . '\b/i', $s)) {
                return $num;
            }
        }
        return null;
    }

    /**
     * Normalisasi unit/jenjang (SD, SMP, SMA, PAUD)
     */
    public static function normalizeUnit(?string $raw): string
    {
        $u = strtoupper(trim((string)$raw));
        if ($u === '') return '';
        if (preg_match('/^(PAUD|TK|KB)\b/', $u)) return 'PAUD';
        if (preg_match('/^(SD|SMP|SMA)\b/', $u, $m)) return $m[1];
        return $u;
    }

    /**
     * Daftar guru yang memiliki penugasan mengajar / RPP (sesuai RBAC unit & personal scope)
     */
    public static function getGuruOptions(): array
    {
        $params = [];
        $uCond = class_exists('Auth') ? Auth::unitSqlCondition('p.unit_tugas', $params) : '1=1';
        $pCond = class_exists('Auth') ? Auth::personalPegawaiSqlCondition('p.id', $params) : '1=1';

        try {
            $rows = self::db()->findAll("
                SELECT p.id, p.nama, p.gelar, p.niy, p.unit_tugas,
                       COUNT(DISTINCT m.nama_kelas) AS jml_kelas_ajar
                FROM `pegawai` p
                LEFT JOIN `pegawai_penugasan_mengajar` m ON m.pegawai_id = p.id
                WHERE p.is_active = 1 AND ({$uCond}) AND ({$pCond})
                GROUP BY p.id, p.nama, p.gelar, p.niy, p.unit_tugas
                ORDER BY (COUNT(DISTINCT m.nama_kelas) > 0) DESC, p.nama ASC
            ", $params);

            foreach ($rows as &$r) {
                $nama = trim((string)($r['nama'] ?? ''));
                $gelar = trim((string)($r['gelar'] ?? ''));
                $r['nama_lengkap'] = ($gelar !== '' && stripos($nama, $gelar) === false) ? ($nama . ', ' . $gelar) : $nama;
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil daftar Tab Kelas yang diampu beserta daftar Mapel di masing-masing kelas.
     * Sumber data digabung dari:
     * 1) pegawai_penugasan_mengajar (Penugasan Mengajar aktif)
     * 2) jadwal_pelajaran (pada grup jadwal aktif)
     * 3) perangkat_pembelajaran (RPP yang sudah dibuat)
     *
     * @return array<int, array{kelas_norm: string, nama_kelas: string, unit: string, siswa_count: int, mapels: array}>
     */
    public static function getKelasDiampuTabs(?int $guruId = null, ?int $tahunAkademikId = null, string $semester = '', string $filterUnit = '', ?int $createdByUserId = null): array
    {
        $entries = []; // [kelas_norm => ['nama_kelas' => ..., 'unit' => ..., 'mapels' => [mapel_norm => [...]]]]
        $normUnitFilter = self::normalizeUnit($filterUnit);

        $addEntry = static function (string $rawKelas, string $rawMapel, string $unit = '', ?int $gId = null, string $guruNama = '', string $source = '') use (&$entries, $normUnitFilter): void {
            $kNorm = self::normalizeKelasName($rawKelas);
            $mLabel = trim(preg_replace('/\s+/', ' ', $rawMapel));
            $mNorm = self::normalizeMapel($mLabel);
            if ($kNorm === '' || $mNorm === '' || $kNorm === 'semua kelas') {
                return;
            }
            $uNorm = self::normalizeUnit($unit);
            if ($normUnitFilter !== '' && $uNorm !== '' && $uNorm !== $normUnitFilter) {
                return;
            }

            if (!isset($entries[$kNorm])) {
                $entries[$kNorm] = [
                    'kelas_norm'  => $kNorm,
                    'nama_kelas'  => self::formatKelasDisplay($rawKelas),
                    'unit'        => $uNorm,
                    'siswa_count' => 0,
                    'mapels'      => [],
                ];
            } elseif ($entries[$kNorm]['unit'] === '' && $uNorm !== '') {
                $entries[$kNorm]['unit'] = $uNorm;
            }

            if (!isset($entries[$kNorm]['mapels'][$mNorm])) {
                $entries[$kNorm]['mapels'][$mNorm] = [
                    'mapel_norm'     => $mNorm,
                    'mata_pelajaran' => $mLabel,
                    'guru_id'        => $gId,
                    'guru_nama'      => $guruNama,
                    'source'         => $source,
                ];
            } elseif (empty($entries[$kNorm]['mapels'][$mNorm]['guru_id']) && !empty($gId)) {
                $entries[$kNorm]['mapels'][$mNorm]['guru_id'] = $gId;
                $entries[$kNorm]['mapels'][$mNorm]['guru_nama'] = $guruNama;
            }
        };

        // Siapkan peta jumlah siswa & unit per nama kelas ternormalisasi
        $siswaStatsByKelas = [];
        try {
            $sRows = self::db()->findAll("
                SELECT jenjang, kelas, COUNT(*) AS cnt
                FROM `siswa`
                WHERE is_active = 1 AND (status_siswa = 'Aktif' OR status_siswa IS NULL)
                  AND kelas IS NOT NULL AND TRIM(kelas) != ''
                GROUP BY jenjang, kelas
            ");
            foreach ($sRows as $sr) {
                $kn = self::normalizeKelasName($sr['kelas']);
                if ($kn === '') continue;
                $siswaStatsByKelas[$kn] = [
                    'nama'  => trim((string)$sr['kelas']),
                    'unit'  => self::normalizeUnit($sr['jenjang'] ?? ''),
                    'count' => (int)$sr['cnt'],
                ];
            }
        } catch (Throwable $e) {}

        $resolveCanonicalKelas = static function (string $rawKelas) use ($siswaStatsByKelas): array {
            $kn = self::normalizeKelasName($rawKelas);
            if (isset($siswaStatsByKelas[$kn])) {
                return [$siswaStatsByKelas[$kn]['nama'], $siswaStatsByKelas[$kn]['unit']];
            }
            // Cek prefix match untuk kasus nama kelas sedikit terpotong di penugasan (misal "5 abdullah bin mas'u")
            if (strlen($kn) >= 6) {
                foreach ($siswaStatsByKelas as $sk => $sv) {
                    if (str_starts_with($sk, $kn) || str_starts_with($kn, $sk)) {
                        return [$sv['nama'], $sv['unit']];
                    }
                }
            }
            return [self::formatKelasDisplay($rawKelas), ''];
        };

        // 1. Sumber Utama: Penugasan Mengajar (pegawai_penugasan_mengajar)
        try {
            $where = ["m.nama_kelas IS NOT NULL", "TRIM(m.nama_kelas) != ''", "m.mata_pelajaran IS NOT NULL", "TRIM(m.mata_pelajaran) != ''"];
            $params = [];
            if ($guruId !== null && $guruId > 0) {
                $where[] = "m.pegawai_id = ?";
                $params[] = $guruId;
            } else {
                $uCond = class_exists('Auth') ? Auth::unitSqlCondition('p.unit_tugas', $params) : '1=1';
                $where[] = "({$uCond})";
            }

            $rows = self::db()->findAll("
                SELECT m.pegawai_id, m.mata_pelajaran, m.nama_kelas,
                       p.nama AS guru_nama, p.unit_tugas
                FROM `pegawai_penugasan_mengajar` m
                LEFT JOIN `pegawai` p ON p.id = m.pegawai_id
                LEFT JOIN `pegawai_penugasan` pp ON pp.id = m.penugasan_id
                WHERE " . implode(' AND ', $where) . "
                  AND (pp.id IS NULL OR pp.status = 'Aktif')
                ORDER BY m.nama_kelas ASC, m.mata_pelajaran ASC
            ", $params);

            foreach ($rows as $r) {
                [$canonKelas, $siswaUnit] = $resolveCanonicalKelas((string)$r['nama_kelas']);
                $u = $siswaUnit ?: self::normalizeUnit($r['unit_tugas'] ?? '');
                $addEntry($canonKelas, (string)$r['mata_pelajaran'], $u, (int)$r['pegawai_id'], (string)($r['guru_nama'] ?? ''), 'penugasan');
            }
        } catch (Throwable $e) {}

        // 2. Sumber Tambahan: Jadwal Pelajaran (pada grup aktif)
        try {
            $where = ["jg.is_active = 1", "jp.nama_kelas IS NOT NULL", "TRIM(jp.nama_kelas) != ''"];
            $params = [];
            if ($guruId !== null && $guruId > 0) {
                $where[] = "jp.pegawai_id = ?";
                $params[] = $guruId;
            } else {
                $jCond = class_exists('Auth') ? Auth::jenjangSqlCondition('jg.jenjang', $params) : '1=1';
                $where[] = "({$jCond})";
            }
            $rows = self::db()->findAll("
                SELECT DISTINCT jp.pegawai_id, jp.nama_guru, jp.mata_pelajaran, jp.nama_kelas, COALESCE(jp.jenjang, jg.jenjang) AS unit
                FROM `jadwal_pelajaran` jp
                INNER JOIN `jadwal_grup` jg ON jg.id = jp.grup_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY jp.nama_kelas ASC, jp.mata_pelajaran ASC
            ", $params);
            foreach ($rows as $r) {
                [$canonKelas, $siswaUnit] = $resolveCanonicalKelas((string)$r['nama_kelas']);
                $u = $siswaUnit ?: self::normalizeUnit($r['unit'] ?? '');
                $addEntry($canonKelas, (string)$r['mata_pelajaran'], $u, (int)$r['pegawai_id'], (string)($r['nama_guru'] ?? ''), 'jadwal');
            }
        } catch (Throwable $e) {}

        // 3. Sumber Tambahan: RPP yang sudah dibuat (perangkat_pembelajaran tipe = 'rpp')
        try {
            $where = ["tipe = 'rpp'", "tingkat_kelas IS NOT NULL", "TRIM(tingkat_kelas) != ''", "mata_pelajaran IS NOT NULL", "TRIM(mata_pelajaran) != ''"];
            $params = [];
            if ($guruId !== null && $guruId > 0) {
                if ($createdByUserId !== null && $createdByUserId > 0) {
                    $where[] = "(guru_id = ? OR created_by = ?)";
                    $params[] = $guruId;
                    $params[] = $createdByUserId;
                } else {
                    $where[] = "guru_id = ?";
                    $params[] = $guruId;
                }
            } else {
                $uCond = class_exists('Auth') ? Auth::unitSqlCondition('unit', $params) : '1=1';
                $where[] = "({$uCond})";
            }
            if ($tahunAkademikId !== null && $tahunAkademikId > 0) {
                $where[] = "tahun_akademik_id = ?";
                $params[] = $tahunAkademikId;
            }
            if ($semester !== '') {
                $where[] = "semester = ?";
                $params[] = $semester;
            }
            $rows = self::db()->findAll("
                SELECT DISTINCT guru_id, guru_nama, mata_pelajaran, tingkat_kelas, unit
                FROM `perangkat_pembelajaran`
                WHERE " . implode(' AND ', $where) . "
                ORDER BY tingkat_kelas ASC, mata_pelajaran ASC
            ", $params);
            foreach ($rows as $r) {
                [$canonKelas, $siswaUnit] = $resolveCanonicalKelas((string)$r['tingkat_kelas']);
                $u = $siswaUnit ?: self::normalizeUnit($r['unit'] ?? '');
                $addEntry($canonKelas, (string)$r['mata_pelajaran'], $u, !empty($r['guru_id']) ? (int)$r['guru_id'] : null, (string)($r['guru_nama'] ?? ''), 'rpp');
            }
        } catch (Throwable $e) {}

        // Lampirkan jumlah siswa & urutkan rapi
        $tabs = [];
        foreach ($entries as $kNorm => $info) {
            $sCount = $siswaStatsByKelas[$kNorm]['count'] ?? 0;
            $info['siswa_count'] = $sCount;
            $mapels = array_values($info['mapels']);
            usort($mapels, static fn($a, $b) => strcasecmp($a['mata_pelajaran'], $b['mata_pelajaran']));
            $info['mapels'] = $mapels;
            $tabs[] = $info;
        }

        usort($tabs, static fn($a, $b) => strnatcasecmp($a['nama_kelas'], $b['nama_kelas']));
        return $tabs;
    }

    /**
     * Ekstrak daftar kolom TP dari setiap RPP untuk kelas & mata pelajaran terpilih.
     * Prioritas pencocokan RPP:
     * 1) Cocok rombel tepat (tingkat_kelas = kelas terpilih) + mapel (+ guru bila ada)
     * 2) Cocok guru + mapel + tingkat angka yang sama (misal RPP dibuat di "Kelas 3 Abdurrahman", dipakai juga di "Kelas 3 Ammar")
     * 3) Cocok mapel + tingkat angka yang sama di unit yang sama
     *
     * @return array{columns: array, match_mode: string, rpp_count: int}
     */
    public static function getTpColumnsFromRpp(
        string $namaKelas,
        string $mataPelajaran,
        ?int $tahunAkademikId = null,
        string $semester = '',
        ?int $guruId = null,
        string $unit = '',
        bool $strictOwnRpp = false,
        ?int $createdByUserId = null
    ): array {
        $kelasNorm = self::normalizeKelasName($namaKelas);
        $mapelNorm = self::normalizeMapel($mataPelajaran);
        $tingkatAngka = self::extractTingkatAngka($namaKelas);
        $unitNorm = self::normalizeUnit($unit);

        if ($kelasNorm === '' || $mapelNorm === '') {
            return ['columns' => [], 'match_mode' => 'none', 'rpp_count' => 0];
        }

        $where = ["tipe = 'rpp'"];
        $params = [];
        if ($tahunAkademikId !== null && $tahunAkademikId > 0) {
            $where[] = "tahun_akademik_id = ?";
            $params[] = $tahunAkademikId;
        }
        if ($semester !== '') {
            $where[] = "semester = ?";
            $params[] = $semester;
        }
        if ($strictOwnRpp && ($guruId !== null && $guruId > 0)) {
            if ($createdByUserId !== null && $createdByUserId > 0) {
                $where[] = "(guru_id = ? OR created_by = ?)";
                $params[] = $guruId;
                $params[] = $createdByUserId;
            } else {
                $where[] = "guru_id = ?";
                $params[] = $guruId;
            }
        }

        $allRpps = self::db()->findAll("
            SELECT id, judul, mata_pelajaran, unit, tingkat_kelas, fase, semester, guru_id, guru_nama, created_by, status, konten_json, created_at
            FROM `perangkat_pembelajaran`
            WHERE " . implode(' AND ', $where) . "
            ORDER BY id ASC
        ", $params);

        $tierExact = [];
        $tierSameGuruGrade = [];
        $tierSameMapelGrade = [];

        foreach ($allRpps as $rpp) {
            $rMapelNorm = self::normalizeMapel($rpp['mata_pelajaran'] ?? '');
            $mapelMatch = ($rMapelNorm === $mapelNorm)
                || ($rMapelNorm !== '' && (str_contains($rMapelNorm, $mapelNorm) || str_contains($mapelNorm, $rMapelNorm)));
            if (!$mapelMatch) {
                continue;
            }

            $rKelasNorm = self::normalizeKelasName($rpp['tingkat_kelas'] ?? '');
            $rTingkat = self::extractTingkatAngka($rpp['tingkat_kelas'] ?? '');
            $rUnit = self::normalizeUnit($rpp['unit'] ?? '');
            $rGuruId = !empty($rpp['guru_id']) ? (int)$rpp['guru_id'] : 0;
            $rCreatedBy = !empty($rpp['created_by']) ? (int)$rpp['created_by'] : 0;
            $isOwnRpp = ($guruId === null || $guruId <= 0)
                || ($rGuruId === $guruId)
                || ($createdByUserId !== null && $createdByUserId > 0 && $rCreatedBy === $createdByUserId);

            $isExactKelas = ($rKelasNorm === $kelasNorm)
                || (strlen($kelasNorm) >= 6 && strlen($rKelasNorm) >= 6 && (str_starts_with($rKelasNorm, $kelasNorm) || str_starts_with($kelasNorm, $rKelasNorm)));

            if ($isExactKelas && $isOwnRpp) {
                $tierExact[] = $rpp;
                continue;
            }

            $sameGrade = ($tingkatAngka !== null && $rTingkat !== null && $rTingkat === $tingkatAngka);
            if ($sameGrade && $guruId !== null && $guruId > 0 && $isOwnRpp) {
                $tierSameGuruGrade[] = $rpp;
                continue;
            }

            if (!$strictOwnRpp && ($isExactKelas || $sameGrade) && ($unitNorm === '' || $rUnit === '' || $rUnit === $unitNorm)) {
                $tierSameMapelGrade[] = $rpp;
            }
        }

        $matchMode = 'none';
        $chosenRpps = [];
        if (!empty($tierExact)) {
            $chosenRpps = $tierExact;
            $matchMode = 'exact';
        } elseif (!empty($tierSameGuruGrade)) {
            $chosenRpps = $tierSameGuruGrade;
            $matchMode = 'same_guru_grade';
        } elseif (!empty($tierSameMapelGrade)) {
            $chosenRpps = $tierSameMapelGrade;
            $matchMode = 'same_mapel_grade';
        }

        // Deduplikasi berdasarkan isi TP jika di kelas paralel terdapat RPP kembar dari sumber grade yang sama
        $columns = [];
        $seenTpSignature = [];
        $seq = 1;

        foreach ($chosenRpps as $rpp) {
            $konten = json_decode((string)($rpp['konten_json'] ?? '{}'), true);
            if (!is_array($konten)) {
                $konten = [];
            }

            $rawTp = trim((string)($konten['tujuan_pembelajaran'] ?? ''));
            if ($rawTp === '') {
                $rawTp = trim((string)($konten['tp_knowledge'] ?? ''));
            }
            if ($rawTp === '') {
                $rawTp = trim((string)($konten['penilaian_knowledge_tp'] ?? ''));
            }
            if ($rawTp === '') {
                $rawTp = trim((string)($rpp['judul'] ?? ''));
            }

            // Pecah jika 1 RPP menuliskan beberapa baris TP terpisah
            $lines = preg_split('/\r\n|\r|\n/', $rawTp);
            $tpItems = [];
            foreach ($lines as $ln) {
                $cleanLn = trim($ln);
                if ($cleanLn !== '') {
                    $tpItems[] = $cleanLn;
                }
            }
            if (empty($tpItems)) {
                $tpItems = ['TP RPP #' . $rpp['id']];
            }

            foreach ($tpItems as $idx => $tpText) {
                $tpIndex = $idx + 1;
                if ($matchMode !== 'exact') {
                    $sig = strtolower(preg_replace('/\s+/', ' ', $tpText));
                    if (isset($seenTpSignature[$sig])) {
                        continue;
                    }
                    $seenTpSignature[$sig] = true;
                }

                // Ekstrak kode ringkas jika diawali misal "2.1" atau "TP 1"
                $kode = 'TP ' . $seq;
                if (preg_match('/^(?:TP\s*)?(\d+(?:\.\d+)+)\b/i', $tpText, $km)) {
                    $kode = 'TP ' . $km[1];
                }

                $colKey = $rpp['id'] . '_' . $tpIndex;
                $columns[] = [
                    'col_key'    => $colKey,
                    'rpp_id'     => (int)$rpp['id'],
                    'tp_index'   => $tpIndex,
                    'tp_kode'    => $kode,
                    'tp_label'   => $tpText,
                    'tp_short'   => mb_strlen($tpText) > 95 ? (mb_substr($tpText, 0, 92) . '...') : $tpText,
                    'rpp_judul'  => (string)$rpp['judul'],
                    'rpp_kelas'  => (string)$rpp['tingkat_kelas'],
                    'rpp_status' => (string)$rpp['status'],
                    'guru_nama'  => (string)($rpp['guru_nama'] ?? ''),
                    'tp_skill'   => trim((string)($konten['tp_skill'] ?? '')),
                    'tp_attitude'=> trim((string)($konten['tp_attitude'] ?? '')),
                ];
                $seq++;
            }
        }

        return [
            'columns'    => $columns,
            'match_mode' => $matchMode,
            'rpp_count'  => count($chosenRpps),
        ];
    }

    /**
     * Ambil daftar siswa aktif pada kelas terpilih
     */
    public static function getSiswaByKelas(string $namaKelas, string $unit = ''): array
    {
        $kelasNorm = self::normalizeKelasName($namaKelas);
        if ($kelasNorm === '') {
            return [];
        }
        $unitNorm = self::normalizeUnit($unit);

        try {
            $rows = self::db()->findAll("
                SELECT id, nis, nisn,
                       COALESCE(NULLIF(TRIM(nama_lengkap), ''), TRIM(nama)) AS nama_siswa,
                       jenis_kelamin, jenjang, kelas
                FROM `siswa`
                WHERE is_active = 1 AND (status_siswa = 'Aktif' OR status_siswa IS NULL)
                  AND kelas IS NOT NULL AND TRIM(kelas) != ''
                ORDER BY COALESCE(NULLIF(TRIM(nama_lengkap), ''), TRIM(nama)) ASC
            ");

            $exact = [];
            $prefix = [];
            foreach ($rows as $r) {
                $rNorm = self::normalizeKelasName($r['kelas']);
                $rUnit = self::normalizeUnit($r['jenjang'] ?? '');
                if ($unitNorm !== '' && $rUnit !== '' && $rUnit !== $unitNorm) {
                    continue;
                }
                if ($rNorm === $kelasNorm) {
                    $exact[] = $r;
                } elseif (strlen($kelasNorm) >= 6 && strlen($rNorm) >= 6 && (str_starts_with($rNorm, $kelasNorm) || str_starts_with($kelasNorm, $rNorm))) {
                    $prefix[] = $r;
                }
            }

            return !empty($exact) ? $exact : $prefix;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Muat konfigurasi KKM, nilai TP per siswa, dan rekap STS/SAS/catatan
     */
    public static function getSavedGradesData(int $tahunAkademikId, string $semester, string $namaKelas, string $mataPelajaran): array
    {
        self::ensureSchema();
        $kelasNorm = self::normalizeKelasName($namaKelas);
        $semester = ($semester === 'Genap') ? 'Genap' : 'Ganjil';

        $kkm = 75;
        $cfg = self::db()->find("
            SELECT kkm FROM `perangkat_buku_nilai_config`
            WHERE tahun_akademik_id = ? AND semester = ? AND nama_kelas_norm = ? AND mata_pelajaran = ?
            LIMIT 1
        ", [$tahunAkademikId, $semester, $kelasNorm, $mataPelajaran]);
        if ($cfg && isset($cfg['kkm'])) {
            $kkm = max(1, min(100, (int)$cfg['kkm']));
        }

        $scores = []; // [siswa_id][rpp_id_tp_index] => float
        $rows = self::db()->findAll("
            SELECT siswa_id, rpp_id, tp_index, nilai
            FROM `perangkat_buku_nilai`
            WHERE tahun_akademik_id = ? AND semester = ? AND nama_kelas_norm = ? AND mata_pelajaran = ?
        ", [$tahunAkademikId, $semester, $kelasNorm, $mataPelajaran]);
        foreach ($rows as $r) {
            if ($r['nilai'] !== null) {
                $key = ((int)$r['rpp_id']) . '_' . ((int)$r['tp_index']);
                $scores[(int)$r['siswa_id']][$key] = (float)$r['nilai'];
            }
        }

        $rekap = []; // [siswa_id] => ['nilai_sts' => ..., 'nilai_sas' => ..., 'catatan' => ...]
        $rekapRows = self::db()->findAll("
            SELECT siswa_id, nilai_sts, nilai_sas, catatan
            FROM `perangkat_buku_nilai_rekap`
            WHERE tahun_akademik_id = ? AND semester = ? AND nama_kelas_norm = ? AND mata_pelajaran = ?
        ", [$tahunAkademikId, $semester, $kelasNorm, $mataPelajaran]);
        foreach ($rekapRows as $rr) {
            $rekap[(int)$rr['siswa_id']] = [
                'nilai_sts' => $rr['nilai_sts'] !== null ? (float)$rr['nilai_sts'] : null,
                'nilai_sas' => $rr['nilai_sas'] !== null ? (float)$rr['nilai_sas'] : null,
                'catatan'   => (string)($rr['catatan'] ?? ''),
            ];
        }

        return [
            'kkm'    => $kkm,
            'scores' => $scores,
            'rekap'  => $rekap,
        ];
    }

    /**
     * Hitung nilai akhir, predikat, dan ketuntasan per siswa
     */
    public static function computeStudentSummary(array $tpColumns, array $studentScores, ?float $sts, ?float $sas, int $kkm = 75): array
    {
        $tpVals = [];
        foreach ($tpColumns as $col) {
            $ck = $col['col_key'];
            if (isset($studentScores[$ck]) && $studentScores[$ck] !== null && $studentScores[$ck] !== '') {
                $tpVals[] = (float)$studentScores[$ck];
            }
        }

        $avgTp = !empty($tpVals) ? round(array_sum($tpVals) / count($tpVals), 1) : null;

        $parts = [];
        if ($avgTp !== null) $parts[] = $avgTp;
        if ($sts !== null) $parts[] = $sts;
        if ($sas !== null) $parts[] = $sas;

        $nilaiAkhir = !empty($parts) ? round(array_sum($parts) / count($parts), 1) : null;

        $predikat = '-';
        $tuntas = null;
        if ($nilaiAkhir !== null) {
            $tuntas = ($nilaiAkhir >= $kkm);
            if ($nilaiAkhir >= 90) $predikat = 'A';
            elseif ($nilaiAkhir >= 80) $predikat = 'B';
            elseif ($nilaiAkhir >= $kkm) $predikat = 'C';
            else $predikat = 'D';
        }

        return [
            'filled_tp'   => count($tpVals),
            'total_tp'    => count($tpColumns),
            'avg_tp'      => $avgTp,
            'nilai_akhir' => $nilaiAkhir,
            'predikat'    => $predikat,
            'tuntas'      => $tuntas,
        ];
    }

    /**
     * Simpan batch nilai TP RPP + STS/SAS/Catatan & KKM untuk 1 kelas & 1 mapel
     */
    public static function saveNilaiBatch(array $payload, ?int $userId = null): array
    {
        self::ensureSchema();

        $taId = (int)($payload['tahun_akademik_id'] ?? 0);
        $semester = (($payload['semester'] ?? 'Ganjil') === 'Genap') ? 'Genap' : 'Ganjil';
        $guruId = !empty($payload['guru_id']) ? (int)$payload['guru_id'] : null;
        $unit = self::normalizeUnit($payload['unit'] ?? '');
        $namaKelas = self::formatKelasDisplay($payload['nama_kelas'] ?? '');
        $kelasNorm = self::normalizeKelasName($namaKelas);
        $mataPelajaran = trim(preg_replace('/\s+/', ' ', (string)($payload['mata_pelajaran'] ?? '')));
        $kkm = max(1, min(100, (int)($payload['kkm'] ?? 75)));

        if ($kelasNorm === '' || $mataPelajaran === '') {
            throw new InvalidArgumentException('Kelas dan Mata Pelajaran wajib ditentukan.');
        }

        $tpMeta = isset($payload['tp_meta']) && is_array($payload['tp_meta']) ? $payload['tp_meta'] : [];
        $nilaiGrid = isset($payload['nilai']) && is_array($payload['nilai']) ? $payload['nilai'] : [];
        $stsMap = isset($payload['nilai_sts']) && is_array($payload['nilai_sts']) ? $payload['nilai_sts'] : [];
        $sasMap = isset($payload['nilai_sas']) && is_array($payload['nilai_sas']) ? $payload['nilai_sas'] : [];
        $catatanMap = isset($payload['catatan']) && is_array($payload['catatan']) ? $payload['catatan'] : [];

        $parseScore = static function ($raw): ?float {
            $s = trim((string)$raw);
            if ($s === '') return null;
            $s = str_replace(',', '.', $s);
            if (!is_numeric($s)) return null;
            $v = (float)$s;
            return round(max(0.0, min(100.0, $v)), 2);
        };

        $pdo = self::db()->getConnection();
        $startedTx = false;
        $savedScoreCount = 0;

        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedTx = true;
            }

            // 1. Simpan KKM / KKTP
            $pdo->prepare("
                INSERT INTO `perangkat_buku_nilai_config`
                    (tahun_akademik_id, semester, nama_kelas_norm, mata_pelajaran, kkm, updated_by)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    kkm = VALUES(kkm),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()
            ")->execute([$taId, $semester, $kelasNorm, $mataPelajaran, $kkm, $userId]);

            // 2. Simpan nilai per siswa per TP RPP
            $stmtUpsertScore = $pdo->prepare("
                INSERT INTO `perangkat_buku_nilai`
                    (tahun_akademik_id, semester, guru_id, unit, nama_kelas, nama_kelas_norm, mata_pelajaran,
                     siswa_id, rpp_id, tp_index, tp_kode, tp_label, nilai, updated_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    guru_id = COALESCE(VALUES(guru_id), guru_id),
                    unit = COALESCE(NULLIF(VALUES(unit), ''), unit),
                    nama_kelas = VALUES(nama_kelas),
                    tp_kode = VALUES(tp_kode),
                    tp_label = VALUES(tp_label),
                    nilai = VALUES(nilai),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()
            ");

            $stmtDeleteNullScore = $pdo->prepare("
                DELETE FROM `perangkat_buku_nilai`
                WHERE tahun_akademik_id = ? AND semester = ? AND nama_kelas_norm = ? AND mata_pelajaran = ?
                  AND siswa_id = ? AND rpp_id = ? AND tp_index = ?
            ");

            foreach ($nilaiGrid as $siswaIdRaw => $colMap) {
                $siswaId = (int)$siswaIdRaw;
                if ($siswaId <= 0 || !is_array($colMap)) continue;
                foreach ($colMap as $colKey => $rawVal) {
                    if (!preg_match('/^(\d+)_(\d+)$/', (string)$colKey, $m)) continue;
                    $rppId = (int)$m[1];
                    $tpIndex = (int)$m[2];
                    $val = $parseScore($rawVal);

                    if ($val === null) {
                        $stmtDeleteNullScore->execute([$taId, $semester, $kelasNorm, $mataPelajaran, $siswaId, $rppId, $tpIndex]);
                    } else {
                        $meta = $tpMeta[$colKey] ?? [];
                        $tpKode = mb_substr(trim((string)($meta['kode'] ?? ('TP ' . $tpIndex))), 0, 50);
                        $tpLabel = mb_substr(trim((string)($meta['label'] ?? '')), 0, 500);
                        $stmtUpsertScore->execute([
                            $taId, $semester, $guruId, $unit ?: null, $namaKelas, $kelasNorm, $mataPelajaran,
                            $siswaId, $rppId, $tpIndex, $tpKode, $tpLabel, $val, $userId
                        ]);
                        $savedScoreCount++;
                    }
                }
            }

            // 3. Simpan rekap STS, SAS, & Catatan per siswa
            $allSiswaIds = array_unique(array_merge(
                array_map('intval', array_keys($stsMap)),
                array_map('intval', array_keys($sasMap)),
                array_map('intval', array_keys($catatanMap))
            ));

            $stmtUpsertRekap = $pdo->prepare("
                INSERT INTO `perangkat_buku_nilai_rekap`
                    (tahun_akademik_id, semester, nama_kelas_norm, mata_pelajaran, siswa_id, nilai_sts, nilai_sas, catatan, updated_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    nilai_sts = VALUES(nilai_sts),
                    nilai_sas = VALUES(nilai_sas),
                    catatan = VALUES(catatan),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()
            ");

            foreach ($allSiswaIds as $sid) {
                if ($sid <= 0) continue;
                $vSts = $parseScore($stsMap[$sid] ?? '');
                $vSas = $parseScore($sasMap[$sid] ?? '');
                $cat = trim((string)($catatanMap[$sid] ?? ''));
                $cat = $cat !== '' ? mb_substr($cat, 0, 255) : null;

                $stmtUpsertRekap->execute([
                    $taId, $semester, $kelasNorm, $mataPelajaran, $sid, $vSts, $vSas, $cat, $userId
                ]);
            }

            if ($startedTx) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'saved_scores' => $savedScoreCount,
            'kkm'          => $kkm,
        ];
    }
}
