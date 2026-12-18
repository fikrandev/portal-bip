<?php
/**
 * Pegawai Controller
 */

class PegawaiController
{
    private static bool $penugasanTableChecked = false;
    private static bool $pendidikanIjazahChecked = false;
    private static bool $rekeningColumnsChecked = false;

    public const DEFAULT_NAMA_BANK = 'BSI (Bank Syariah Indonesia)';

    /**
     * Pastikan kolom no_rekening & nama_bank (default BSI) tersedia di tabel pegawai
     */
    public static function ensureRekeningColumns(): void
    {
        if (self::$rekeningColumnsChecked) {
            return;
        }
        self::$rekeningColumnsChecked = true;
        try {
            $pdo = Database::getInstance()->getConnection();
            $cols = $pdo->query("SHOW COLUMNS FROM `pegawai`")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('no_rekening', $cols, true)) {
                try {
                    $pdo->exec("ALTER TABLE `pegawai` ADD COLUMN `no_rekening` VARCHAR(50) NULL DEFAULT NULL AFTER `npwp`");
                } catch (Throwable $e1) {
                    $pdo->exec("ALTER TABLE `pegawai` ADD COLUMN `no_rekening` VARCHAR(50) NULL DEFAULT NULL");
                }
            }
            if (!in_array('nama_bank', $cols, true)) {
                try {
                    $pdo->exec("ALTER TABLE `pegawai` ADD COLUMN `nama_bank` VARCHAR(100) NOT NULL DEFAULT 'BSI (Bank Syariah Indonesia)' AFTER `no_rekening`");
                } catch (Throwable $e2) {
                    $pdo->exec("ALTER TABLE `pegawai` ADD COLUMN `nama_bank` VARCHAR(100) NOT NULL DEFAULT 'BSI (Bank Syariah Indonesia)'");
                }
            }
            if (!in_array('golongan', $cols, true)) {
                try {
                    $pdo->exec("ALTER TABLE `pegawai` ADD COLUMN `golongan` VARCHAR(100) NULL DEFAULT NULL AFTER `jenis_pegawai`");
                } catch (Throwable $e3) {
                    $pdo->exec("ALTER TABLE `pegawai` ADD COLUMN `golongan` VARCHAR(100) NULL DEFAULT NULL");
                }
            }
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS `master_golongan` (`id` INT AUTO_INCREMENT PRIMARY KEY, `nama` VARCHAR(100) NOT NULL, `keterangan` VARCHAR(255) DEFAULT NULL, `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP)");
            } catch (Throwable $e4) {}
        } catch (Throwable $e) {}
    }

    /**
     * Bersihkan input nomor rekening (ambil digit angka saja agar konsisten untuk transfer BSI)
     */
    public static function sanitizeNoRekening(?string $raw): string
    {
        $clean = preg_replace('/[^0-9]/', '', trim((string)$raw));
        return substr($clean ?? '', 0, 30);
    }

    /**
     * Pastikan kolom file_ijazah tersedia di tabel pegawai_pendidikan
     */
    private static function ensurePendidikanIjazahColumn(): void
    {
        if (self::$pendidikanIjazahChecked) {
            return;
        }
        self::$pendidikanIjazahChecked = true;
        try {
            $pdo = Database::getInstance()->getConnection();
            $col = $pdo->query("SHOW COLUMNS FROM `pegawai_pendidikan` LIKE 'file_ijazah'")->fetch(PDO::FETCH_ASSOC);
            if (!$col) {
                $pdo->exec("ALTER TABLE `pegawai_pendidikan` ADD COLUMN `file_ijazah` VARCHAR(255) NULL DEFAULT NULL AFTER `tahun_lulus`");
            }
        } catch (Throwable $e) {}
    }

    /**
     * Return master_unit_tugas rows allowed for the current user
     */
    private static function filteredUnitTugasRows(Database $db): array
    {
        $params = [];
        $cond = Auth::unitSqlCondition('nama', $params);
        return $db->findAll("SELECT * FROM master_unit_tugas WHERE {$cond} ORDER BY nama ASC", $params);
    }

    /**
     * Return active pegawai list scoped to user's unit (preserving unassigned staff)
     */
    private static function filteredActivePegawai(Database $db, string $cols = 'id, nama, niy, gelar, foto'): array
    {
        if (Auth::isPersonalScope()) {
            return $db->findAll("SELECT {$cols} FROM pegawai WHERE is_active = 1 AND id = ? ORDER BY nama ASC", [Auth::personalPegawaiId()]);
        }
        if (!Auth::isJenjangRestricted()) {
            return $db->findAll("SELECT {$cols} FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");
        }
        $params = [];
        $cond = Auth::unitSqlCondition('unit_tugas', $params);
        return $db->findAll(
            "SELECT {$cols} FROM pegawai WHERE is_active = 1 AND (unit_tugas IS NULL OR TRIM(unit_tugas) = '' OR ({$cond})) ORDER BY nama ASC",
            $params
        );
    }

    /**
     * Validate and normalize submitted penugasan_grup unit value against user's allowed jenjang
     */
    private static function resolveSubmittedGrupUnit(?string $rawUnit): ?string
    {
        $unit = trim((string)($rawUnit ?? ''));
        if (Auth::isJenjangRestricted()) {
            if ($unit === '' || !Auth::canAccessJenjang($unit)) {
                return Auth::getActiveJenjang();
            }
            return $unit;
        }
        return $unit !== '' ? $unit : null;
    }

    /**
     * Load penugasan_grup and enforce jenjang access, redirecting on failure
     */
    private static function findAccessiblePenugasanGrupOrRedirect(Database $db, string $id, ?string $redirectUrl = null): ?array
    {
        Auth::ensurePenugasanGrupUnitColumn();
        $grup = $db->find("SELECT * FROM penugasan_grup WHERE id = ?", [$id]);
        if (!$grup) {
            Response::withError($redirectUrl ?? url('kelola-pegawai/penugasan'), 'Grup penugasan tidak ditemukan.');
            return null;
        }
        if (!Auth::canAccessPenugasanGrup($grup)) {
            Response::withError($redirectUrl ?? url('kelola-pegawai/penugasan'), 'Anda tidak memiliki akses ke grup penugasan unit lain.');
            return null;
        }
        return $grup;
    }

    /**
     * Check whether a master_unit_tugas ID is permitted for the current user
     */
    private static function canAccessUnitTugasId(Database $db, int $unitTugasId): bool
    {
        if (!Auth::isJenjangRestricted()) {
            return true;
        }
        $row = $db->find("SELECT nama FROM master_unit_tugas WHERE id = ?", [$unitTugasId]);
        return $row ? Auth::canAccessJenjang((string)$row['nama']) : false;
    }

    /**
     * Dashboard & Monitoring Kepegawaian
     */
    public static function statistik(): void
    {
        $db = Database::getInstance();
        $pageTitle = 'Dashboard Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Dashboard']
        ];

        $filterUnit = trim($_GET['unit_tugas'] ?? '');
        $filterStatusKerja = trim($_GET['status_kerja'] ?? '');
        $filterJenisPegawai = trim($_GET['jenis_pegawai'] ?? '');
        $filterDapodik = trim($_GET['status_dapodik'] ?? '');
        $filterMasaKerja = trim($_GET['masa_kerja'] ?? '');

        $where = "is_active = 1";
        $params = [];

        $uCond = Auth::unitSqlCondition('unit_tugas', $params);
        if ($uCond !== '1=1') {
            $where .= " AND ({$uCond})";
        }
        $pCond = Auth::personalPegawaiSqlCondition('id', $params);
        if ($pCond !== '1=1') {
            $where .= " AND ({$pCond})";
        }

        if (!empty($filterUnit)) {
            $where .= " AND unit_tugas = ?";
            $params[] = $filterUnit;
        }
        if (!empty($filterStatusKerja)) {
            $where .= " AND status_kerja = ?";
            $params[] = $filterStatusKerja;
        }
        if (!empty($filterJenisPegawai)) {
            $where .= " AND jenis_pegawai = ?";
            $params[] = $filterJenisPegawai;
        }
        if (!empty($filterDapodik)) {
            if ($filterDapodik === 'Sudah Terdaftar') {
                $where .= " AND (status_dapodik IS NOT NULL AND status_dapodik != '' AND status_dapodik != 'Belum Terdaftar')";
            } else {
                $where .= " AND (status_dapodik IS NULL OR status_dapodik = '' OR status_dapodik = 'Belum Terdaftar')";
            }
        }
        if (!empty($filterMasaKerja)) {
            if ($filterMasaKerja === '<1') {
                $where .= " AND ((tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) < 1) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) < 1) OR (tanggal_masuk IS NULL AND tmt IS NULL))";
            } elseif ($filterMasaKerja === '1-3') {
                $where .= " AND ((tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) >= 1 AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) < 3) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) >= 1 AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) < 3))";
            } elseif ($filterMasaKerja === '3-5') {
                $where .= " AND ((tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) >= 3 AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) < 5) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) >= 3 AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) < 5))";
            } elseif ($filterMasaKerja === '5-10') {
                $where .= " AND ((tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) >= 5 AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) <= 10) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) >= 5 AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) <= 10))";
            } elseif ($filterMasaKerja === '>10') {
                $where .= " AND ((tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) > 10) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) > 10))";
            }
        }

        // 1. Single Fast SQL Aggregation for KPI Numbers and Chart Buckets
        $kpiRow = $db->find("
            SELECT 
                COUNT(1) as total_aktif,
                SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as wanita_aktif,
                SUM(CASE WHEN jenis_kelamin = 'L' OR jenis_kelamin IS NULL THEN 1 ELSE 0 END) as pria_aktif,
                SUM(CASE WHEN jenis_pegawai LIKE '%Guru%' OR jabatan LIKE '%Guru%' THEN 1 ELSE 0 END) as total_guru,
                SUM(CASE WHEN status_dapodik IS NOT NULL AND status_dapodik != '' AND status_dapodik != 'Belum Terdaftar' THEN 1 ELSE 0 END) as dapodik_sudah,
                -- Masa Kerja Ranges
                SUM(CASE WHEN (tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) < 1) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) < 1) OR (tanggal_masuk IS NULL AND tmt IS NULL) THEN 1 ELSE 0 END) as masa_lt_1,
                SUM(CASE WHEN (tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) >= 1 AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) < 3) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) >= 1 AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) < 3) THEN 1 ELSE 0 END) as masa_1_3,
                SUM(CASE WHEN (tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) >= 3 AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) < 5) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) >= 3 AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) < 5) THEN 1 ELSE 0 END) as masa_3_5,
                SUM(CASE WHEN (tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) >= 5 AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) <= 10) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) >= 5 AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) <= 10) THEN 1 ELSE 0 END) as masa_5_10,
                SUM(CASE WHEN (tanggal_masuk IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_masuk, CURDATE()) > 10) OR (tanggal_masuk IS NULL AND tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, tmt, CURDATE()) > 10) THEN 1 ELSE 0 END) as masa_gt_10,
                -- Usia Ranges
                SUM(CASE WHEN tanggal_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) < 25 THEN 1 ELSE 0 END) as usia_lt_25,
                SUM(CASE WHEN tanggal_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) >= 25 AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) <= 35 THEN 1 ELSE 0 END) as usia_25_35,
                SUM(CASE WHEN tanggal_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) >= 36 AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) <= 45 THEN 1 ELSE 0 END) as usia_36_45,
                SUM(CASE WHEN tanggal_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) >= 46 AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) <= 55 THEN 1 ELSE 0 END) as usia_46_55,
                SUM(CASE WHEN tanggal_lahir IS NOT NULL AND TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) > 55 THEN 1 ELSE 0 END) as usia_gt_55
            FROM pegawai
            WHERE {$where}
        ", $params);

        $totalAktif = intval($kpiRow['total_aktif'] ?? 0);
        $priaAktif = intval($kpiRow['pria_aktif'] ?? 0);
        $wanitaAktif = intval($kpiRow['wanita_aktif'] ?? 0);
        $totalGuru = intval($kpiRow['total_guru'] ?? 0);
        $totalTendik = max(0, $totalAktif - $totalGuru);
        $dapodikSudah = intval($kpiRow['dapodik_sudah'] ?? 0);
        $dapodikBelum = max(0, $totalAktif - $dapodikSudah);

        // Penugasan Aktif
        $ditParams = [];
        $ditUCond = Auth::unitSqlCondition('p.unit_tugas', $ditParams) . ' AND (' . Auth::personalPegawaiSqlCondition('p.id', $ditParams) . ')';
        $totalDitugaskan = $db->find("
            SELECT COUNT(DISTINCT pp.pegawai_id) as total
            FROM pegawai_penugasan pp
            JOIN penugasan_grup pg ON pp.grup_id = pg.id
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE pg.is_active = 1 AND pp.status = 'Aktif' AND p.is_active = 1 AND ({$ditUCond})
        ", $ditParams)['total'] ?? 0;
        $totalDitugaskan = intval($totalDitugaskan);
        $totalBelumDitugaskan = max(0, $totalAktif - $totalDitugaskan);

        $presParams = [];
        $presUCond = Auth::unitSqlCondition('p.unit_tugas', $presParams) . ' AND (' . Auth::personalPegawaiSqlCondition('p.id', $presParams) . ')';
        $totalPrestasi = $db->find("SELECT COUNT(1) as c FROM pegawai_prestasi pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE {$presUCond}", $presParams)['c'] ?? 0;

        $pelParams = [];
        $pelUCond = Auth::unitSqlCondition('p.unit_tugas', $pelParams) . ' AND (' . Auth::personalPegawaiSqlCondition('p.id', $pelParams) . ')';
        $pelRow = $db->find("SELECT COUNT(1) as c, COALESCE(SUM(pp.jumlah_jam), 0) as s FROM pegawai_pelatihan pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE {$pelUCond}", $pelParams);
        $totalPelatihan = $pelRow['c'] ?? 0;
        $totalJP = $pelRow['s'] ?? 0;

        $kpi = [
            'total_aktif' => $totalAktif,
            'pria_aktif' => $priaAktif,
            'wanita_aktif' => $wanitaAktif,
            'total_guru' => $totalGuru,
            'total_tendik' => $totalTendik,
            'total_ditugaskan' => $totalDitugaskan,
            'total_belum_ditugaskan' => $totalBelumDitugaskan,
            'dapodik_sudah' => $dapodikSudah,
            'dapodik_belum' => $dapodikBelum,
            'total_prestasi' => intval($totalPrestasi),
            'total_pelatihan' => intval($totalPelatihan),
            'total_jp' => intval($totalJP)
        ];

        // 2. Chart Grouping Calculations directly in SQL
        $unitRows = $db->findAll("
            SELECT COALESCE(NULLIF(unit_tugas, ''), 'Belum Ditentukan') as unit_name, COUNT(1) as total 
            FROM pegawai 
            WHERE {$where} 
            GROUP BY unit_name 
            ORDER BY total DESC
        ", $params);
        $unitCounts = !empty($unitRows) ? array_column($unitRows, 'total', 'unit_name') : [];

        $statusRows = $db->findAll("
            SELECT COALESCE(NULLIF(status_pegawai, ''), NULLIF(status_kerja, ''), 'Lainnya') as status_name, COUNT(1) as total 
            FROM pegawai 
            WHERE {$where} 
            GROUP BY status_name 
            ORDER BY total DESC
        ", $params);
        $statusCounts = !empty($statusRows) ? array_column($statusRows, 'total', 'status_name') : [];

        $masaCounts = [
            intval($kpiRow['masa_lt_1'] ?? 0),
            intval($kpiRow['masa_1_3'] ?? 0),
            intval($kpiRow['masa_3_5'] ?? 0),
            intval($kpiRow['masa_5_10'] ?? 0),
            intval($kpiRow['masa_gt_10'] ?? 0)
        ];

        $usiaCounts = [
            intval($kpiRow['usia_lt_25'] ?? 0),
            intval($kpiRow['usia_25_35'] ?? 0),
            intval($kpiRow['usia_36_45'] ?? 0),
            intval($kpiRow['usia_46_55'] ?? 0),
            intval($kpiRow['usia_gt_55'] ?? 0)
        ];

        // Pendidikan Terakhir
        $pendidikanCounts = ['SMA/SMK' => 0, 'D3' => 0, 'S1' => 0, 'S2' => 0, 'S3' => 0];
        $pendParams = [];
        $pendPCond = Auth::personalPegawaiSqlCondition('p.id', $pendParams);
        $allPendidikan = $db->findAll("
            SELECT pp.jenjang, COUNT(1) as total
            FROM pegawai_pendidikan pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE p.is_active = 1 AND ({$pendPCond})
            GROUP BY pp.jenjang
        ", $pendParams);
        foreach ($allPendidikan as $pend) {
            $j = strtoupper(trim($pend['jenjang']));
            $cnt = intval($pend['total']);
            if (isset($pendidikanCounts[$j])) {
                $pendidikanCounts[$j] += $cnt;
            } elseif (stripos($j, 'S1') !== false || stripos($j, 'Sarjana') !== false) {
                $pendidikanCounts['S1'] += $cnt;
            } elseif (stripos($j, 'S2') !== false || stripos($j, 'Magister') !== false) {
                $pendidikanCounts['S2'] += $cnt;
            } elseif (stripos($j, 'S3') !== false || stripos($j, 'Doktor') !== false) {
                $pendidikanCounts['S3'] += $cnt;
            } elseif (stripos($j, 'D3') !== false || stripos($j, 'Diploma') !== false) {
                $pendidikanCounts['D3'] += $cnt;
            } else {
                $pendidikanCounts['SMA/SMK'] += $cnt;
            }
        }

        $chartData = [
            'unit' => [
                'labels' => array_keys($unitCounts),
                'data' => array_values($unitCounts)
            ],
            'status_kerja' => [
                'labels' => array_keys($statusCounts),
                'data' => array_values($statusCounts)
            ],
            'masa_kerja' => $masaCounts,
            'usia' => $usiaCounts,
            'pendidikan' => [
                'labels' => array_keys($pendidikanCounts),
                'data' => array_values($pendidikanCounts)
            ]
        ];

        // Top 5 Pegawai Berprestasi
        $topPresParams = [];
        $topPresPCond = Auth::personalPegawaiSqlCondition('p.id', $topPresParams);
        $topPrestasi = $db->findAll("
            SELECT p.id, p.nama, p.gelar, p.unit_tugas, p.jabatan, COUNT(pp.id) as total_prestasi
            FROM pegawai p
            JOIN pegawai_prestasi pp ON pp.pegawai_id = p.id
            WHERE p.is_active = 1 AND ({$topPresPCond})
            GROUP BY p.id
            ORDER BY total_prestasi DESC
            LIMIT 5
        ", $topPresParams);

        // Top 5 Pegawai Pelatihan
        $topPelParams = [];
        $topPelPCond = Auth::personalPegawaiSqlCondition('p.id', $topPelParams);
        $topPelatihan = $db->findAll("
            SELECT p.id, p.nama, p.gelar, p.unit_tugas, COUNT(pp.id) as total_pelatihan, COALESCE(SUM(pp.jumlah_jam), 0) as total_jp
            FROM pegawai p
            JOIN pegawai_pelatihan pp ON pp.pegawai_id = p.id
            WHERE p.is_active = 1 AND ({$topPelPCond})
            GROUP BY p.id
            ORDER BY total_jp DESC, total_pelatihan DESC
            LIMIT 5
        ", $topPelParams);

        // Filter Options List (respects jenjang restriction)
        $ulParams = [];
        $ulCond = Auth::unitSqlCondition('nama', $ulParams);
        $unitList = $db->findAll("SELECT DISTINCT nama FROM master_unit_tugas WHERE {$ulCond} ORDER BY nama ASC", $ulParams);
        $statusKerjaList = $db->findAll("SELECT DISTINCT nama FROM master_status_kerja ORDER BY nama ASC");
        $jenisPegawaiList = $db->findAll("SELECT DISTINCT nama FROM master_jenis_pegawai ORDER BY nama ASC");

        // Rekap Jenis Status Pegawai: Training, Kontrak, Tetap
        $statusRekap = [
            'Training' => 0,
            'Kontrak'  => 0,
            'Tetap'    => 0,
            'Lainnya'  => 0,
        ];
        foreach ($statusCounts as $sName => $sCnt) {
            $norm = strtolower(trim((string)$sName));
            if ($norm === 'training') {
                $statusRekap['Training'] += (int)$sCnt;
            } elseif ($norm === 'kontrak') {
                $statusRekap['Kontrak'] += (int)$sCnt;
            } elseif ($norm === 'tetap') {
                $statusRekap['Tetap'] += (int)$sCnt;
            } else {
                $statusRekap['Lainnya'] += (int)$sCnt;
            }
        }

        // Pemberitahuan Kenaikan Status: Training -> Kontrak & Kontrak -> Tetap
        $trainingTargetBulan = 3;
        $kontrakTargetBulan  = 12;
        $promParams = [];
        $promCond = "p.is_active = 1";
        $promUCond = Auth::unitSqlCondition('p.unit_tugas', $promParams);
        if ($promUCond !== '1=1') {
            $promCond .= " AND ({$promUCond})";
        }
        $promPCond = Auth::personalPegawaiSqlCondition('p.id', $promParams);
        if ($promPCond !== '1=1') {
            $promCond .= " AND ({$promPCond})";
        }

        $kandidatRows = $db->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan,
                   COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), '') AS status_sekarang,
                   COALESCE(NULLIF(p.tmt, '0000-00-00'), NULLIF(p.tanggal_masuk, '0000-00-00'), DATE(p.created_at)) AS tmt_efektif,
                   TIMESTAMPDIFF(MONTH, COALESCE(NULLIF(p.tmt, '0000-00-00'), NULLIF(p.tanggal_masuk, '0000-00-00'), DATE(p.created_at)), CURDATE()) AS bulan_berjalan
            FROM pegawai p
            WHERE {$promCond}
              AND LOWER(TRIM(COALESCE(NULLIF(p.status_kerja, ''), NULLIF(p.status_pegawai, ''), ''))) IN ('training', 'kontrak')
            ORDER BY bulan_berjalan DESC, p.nama ASC
        ", $promParams);

        $kenaikanTrainingKeKontrak = [];
        $kenaikanKontrakKeTetap = [];
        foreach ($kandidatRows as $kr) {
            $normSt = strtolower(trim((string)($kr['status_sekarang'] ?? '')));
            $bln = max(0, (int)($kr['bulan_berjalan'] ?? 0));
            if ($normSt === 'training' && $bln >= $trainingTargetBulan) {
                $kr['target_status'] = 'Kontrak';
                $kr['target_bulan']  = $trainingTargetBulan;
                $kr['siap_naik']     = true;
                $kenaikanTrainingKeKontrak[] = $kr;
            } elseif ($normSt === 'kontrak' && $bln >= $kontrakTargetBulan) {
                $kr['target_status'] = 'Tetap';
                $kr['target_bulan']  = $kontrakTargetBulan;
                $kr['siap_naik']     = true;
                $kenaikanKontrakKeTetap[] = $kr;
            }
        }

        // Riwayat SK Kenaikan Status terbaru (untuk langsung Cetak SK setelah update)
        $recentPromosiSk = [];
        try {
            $rSkParams = [];
            $rSkCond = "p.is_active = 1 AND pk.tipe_karir = 'Pengangkatan Status'";
            $rSkUCond = Auth::unitSqlCondition('p.unit_tugas', $rSkParams);
            if ($rSkUCond !== '1=1') {
                $rSkCond .= " AND ({$rSkUCond})";
            }
            $rSkPCond = Auth::personalPegawaiSqlCondition('p.id', $rSkParams);
            if ($rSkPCond !== '1=1') {
                $rSkCond .= " AND ({$rSkPCond})";
            }
            $recentPromosiSk = $db->findAll("
                SELECT pk.id AS karir_id, pk.pegawai_id, pk.no_sk, pk.tanggal_sk, pk.tmt_mulai, pk.keterangan,
                       p.nama, p.gelar, p.niy, p.unit_tugas, p.jabatan, p.status_kerja
                FROM pegawai_karir pk
                JOIN pegawai p ON p.id = pk.pegawai_id
                WHERE {$rSkCond}
                ORDER BY pk.id DESC
                LIMIT 10
            ", $rSkParams);
        } catch (Throwable $e) {}

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/statistik.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Proses Update Kenaikan Status Pegawai (Training -> Kontrak / Kontrak -> Tetap) + Catat SK
     */
    public static function promosiStatus(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        if (!CSRF::validate(false)) {
            if ($isAjax) {
                Response::json(['success' => false, 'message' => 'Token CSRF tidak valid.'], 403);
                return;
            }
            Response::withError(url('kelola-pegawai/statistik'), 'Token CSRF tidak valid.');
            return;
        }

        $pegawaiId = (int)($_POST['pegawai_id'] ?? 0);
        $statusBaru = trim($_POST['status_baru'] ?? '');
        $noSk = trim($_POST['no_sk'] ?? '');
        $tanggalSk = trim($_POST['tanggal_sk'] ?? date('Y-m-d'));
        $tmtMulai = trim($_POST['tmt_mulai'] ?? date('Y-m-d'));
        $penandatangan = trim($_POST['penandatangan_sk'] ?? 'Ketua Yayasan Bina Insan Paripurna');

        if ($pegawaiId <= 0 || !in_array($statusBaru, ['Kontrak', 'Tetap'], true)) {
            if ($isAjax) {
                Response::json(['success' => false, 'message' => 'Data pegawai atau status tujuan tidak valid.'], 400);
                return;
            }
            Response::withError(url('kelola-pegawai/statistik'), 'Data pegawai atau status tujuan tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ? LIMIT 1", [$pegawaiId]);
        if (!$pegawai) {
            if ($isAjax) {
                Response::json(['success' => false, 'message' => 'Pegawai tidak ditemukan.'], 404);
                return;
            }
            Response::withError(url('kelola-pegawai/statistik'), 'Pegawai tidak ditemukan.');
            return;
        }

        $statusLama = $pegawai['status_kerja'] ?: ($pegawai['status_pegawai'] ?: 'Training');
        if ($noSk === '') {
            $noSk = str_pad((string)$pegawaiId, 3, '0', STR_PAD_LEFT) . '/SK-STATUS/YYS/' . date('m/Y');
        }

        // Update status_kerja, status_pegawai, dan tmt di tabel pegawai
        $db->query(
            "UPDATE pegawai SET status_kerja = ?, status_pegawai = ?, tmt = ?, updated_at = NOW() WHERE id = ?",
            [$statusBaru, $statusBaru, $tmtMulai, $pegawaiId]
        );

        // Catat ke pegawai_karir sebagai SK Pengangkatan Status
        $karirId = 0;
        try {
            $db->query("
                INSERT INTO pegawai_karir (pegawai_id, tipe_karir, unit_tugas, jabatan, no_sk, tanggal_sk, tmt_mulai, penandatangan_sk, status, keterangan, is_otomatis)
                VALUES (?, 'Pengangkatan Status', ?, ?, ?, ?, ?, ?, 'Aktif', ?, 1)
            ", [
                $pegawaiId,
                $pegawai['unit_tugas'] ?: null,
                $pegawai['jabatan'] ?: null,
                $noSk,
                $tanggalSk ?: date('Y-m-d'),
                $tmtMulai ?: date('Y-m-d'),
                $penandatangan ?: 'Ketua Yayasan Bina Insan Paripurna',
                "Kenaikan status kepegawaian dari {$statusLama} menjadi {$statusBaru}"
            ]);
            $karirId = (int)$db->lastInsertId();
        } catch (Throwable $e) {}

        $cetakUrl = url('kelola-pegawai/cetak-sk-status/' . $pegawaiId . ($karirId > 0 ? '?karir_id=' . $karirId : ''));
        $msg = "Status kepegawaian {$pegawai['nama']} berhasil diperbarui dari {$statusLama} menjadi {$statusBaru}.";

        if ($isAjax) {
            Response::json([
                'success'   => true,
                'message'   => $msg,
                'cetak_url' => $cetakUrl,
                'karir_id'  => $karirId,
            ]);
            return;
        }

        Response::withSuccess(url('kelola-pegawai/statistik'), $msg);
    }

    /**
     * Cetak SK Pengangkatan / Kenaikan Status Pegawai (Training -> Kontrak / Kontrak -> Tetap)
     */
    public static function cetakSkStatus(int $id): void
    {
        $db = Database::getInstance();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ? LIMIT 1", [$id]);
        if (!$pegawai) {
            Response::withError(url('kelola-pegawai/statistik'), 'Data pegawai tidak ditemukan.');
            return;
        }

        $karirId = (int)($_GET['karir_id'] ?? 0);
        $karir = null;
        if ($karirId > 0) {
            $karir = $db->find("SELECT * FROM pegawai_karir WHERE id = ? AND pegawai_id = ? LIMIT 1", [$karirId, $id]);
        } else {
            $karir = $db->find("SELECT * FROM pegawai_karir WHERE pegawai_id = ? AND tipe_karir = 'Pengangkatan Status' ORDER BY id DESC LIMIT 1", [$id]);
        }

        $statusSekarang = $pegawai['status_kerja'] ?: ($pegawai['status_pegawai'] ?: 'Training');
        $targetParam = trim($_GET['target'] ?? '');
        $statusBaru = in_array($targetParam, ['Kontrak', 'Tetap'], true)
            ? $targetParam
            : ($statusSekarang === 'Training' ? 'Kontrak' : ($statusSekarang === 'Kontrak' ? 'Tetap' : $statusSekarang));
        $statusLama = ($statusBaru === 'Tetap') ? 'Kontrak' : 'Training';

        $skMeta = [
            'status_lama'        => $statusLama,
            'status_baru'        => $statusBaru,
            'no_sk'              => $karir['no_sk'] ?? (str_pad((string)$id, 3, '0', STR_PAD_LEFT) . '/SK-STATUS/YYS/' . date('m/Y')),
            'tanggal_sk'         => $karir['tanggal_sk'] ?? date('Y-m-d'),
            'tmt_mulai'          => $karir['tmt_mulai'] ?? (!empty($pegawai['tmt']) ? $pegawai['tmt'] : date('Y-m-d')),
            'penandatangan_nama' => $karir['penandatangan_sk'] ?? 'Ketua Yayasan Bina Insan Paripurna',
            'penandatangan_jabatan' => 'Ketua Yayasan Bina Insan Paripurna',
        ];

        $settingsRows = $db->findAll("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        foreach ($settingsRows as $sr) {
            $settings[$sr['setting_key']] = $sr['setting_value'];
        }

        include MODULES_PATH . '/kelola-pegawai/views/cetak_sk_status.php';
        exit;
    }

    public static function index(): void
    {
        if (!RBAC::hasPermission('pegawai.data.view')) {
            RBAC::redirectToFirstAllowedOr403([
                'pegawai.dashboard'      => 'kelola-pegawai/statistik',
                'pegawai.penugasan.view' => 'kelola-pegawai/penugasan',
                'pegawai.prestasi.view'  => 'kelola-pegawai/prestasi',
                'pegawai.pelatihan.view' => 'kelola-pegawai/pelatihan',
                'pegawai.karir.view'     => 'kelola-pegawai/karir',
                'pegawai.keluar.view'    => 'kelola-pegawai/keluar',
            ]);
        }

        $pageTitle = 'Data Pegawai';
        $breadcrumbs = [['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')], ['label' => 'Data Pegawai']];
        
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = defined('ITEMS_PER_PAGE') ? ITEMS_PER_PAGE : 10;
        $offset = ($page - 1) * $limit;
        
        $search = trim($_GET['search'] ?? '');
        $filterUnit = trim($_GET['unit_tugas'] ?? '');
        $filterJabatan = trim($_GET['jabatan'] ?? '');
        $filterStatusPegawai = trim($_GET['status_pegawai'] ?? '');
        $filterGolongan = trim($_GET['golongan'] ?? '');
        
        try {
            $where = '1=1';
            $params = [];

            $uCond = Auth::unitSqlCondition('unit_tugas', $params);
            if ($uCond !== '1=1') {
                $where .= " AND ({$uCond})";
            }
            $pCond = Auth::personalPegawaiSqlCondition('id', $params);
            if ($pCond !== '1=1') {
                $where .= " AND ({$pCond})";
            }
            
            if ($search) {
                $where .= " AND (nama LIKE ? OR niy LIKE ? OR no_rekening LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }
            if ($filterUnit) {
                $where .= " AND unit_tugas = ?";
                $params[] = $filterUnit;
            }
            if ($filterJabatan) {
                $where .= " AND jabatan = ?";
                $params[] = $filterJabatan;
            }
            if ($filterStatusPegawai) {
                $where .= " AND (status_pegawai = ? OR status_kerja = ?)";
                $params[] = $filterStatusPegawai;
                $params[] = $filterStatusPegawai;
            }
            if ($filterGolongan) {
                $where .= " AND golongan = ?";
                $params[] = $filterGolongan;
            }
            
            $total = $db->find("SELECT COUNT(1) as total FROM pegawai WHERE {$where}", $params)['total'] ?? 0;
            $pegawai = $db->findAll("SELECT id, foto, niy, nik, npwp, no_rekening, nama_bank, email, no_wa, nama, gelar, jenis_kelamin, status_nikah, tempat_lahir, tanggal_lahir, nama_ibu, unit_tugas, jabatan, status_kerja, status_pegawai, jenis_pegawai, golongan, status_dapodik, tanggal_masuk, tmt, is_active FROM pegawai WHERE {$where} ORDER BY nama ASC LIMIT {$limit} OFFSET {$offset}", $params);
            
            // Fast lookup from master tables with fallback to distinct scan (restricted by allowed jenjang)
            $utParams = [];
            $utCond = Auth::unitSqlCondition('nama', $utParams);
            $unitTugasList = $db->findAll("SELECT nama AS unit_tugas FROM master_unit_tugas WHERE {$utCond} ORDER BY nama ASC", $utParams);
            if (empty($unitTugasList)) {
                $utParams2 = [];
                $utCond2 = Auth::unitSqlCondition('unit_tugas', $utParams2);
                $unitTugasList = $db->findAll("SELECT DISTINCT unit_tugas FROM pegawai WHERE unit_tugas IS NOT NULL AND unit_tugas != '' AND ({$utCond2}) ORDER BY unit_tugas ASC", $utParams2);
            }
            $jabatanList = $db->findAll("SELECT nama AS jabatan FROM master_jabatan ORDER BY nama ASC");
            if (empty($jabatanList)) {
                $jabatanList = $db->findAll("SELECT DISTINCT jabatan FROM pegawai WHERE jabatan IS NOT NULL AND jabatan != '' ORDER BY jabatan ASC");
            }
            $golonganList = [];
            try {
                $golonganList = $db->findAll("SELECT nama, keterangan FROM master_golongan ORDER BY nama ASC");
            } catch (Throwable $eg) {}
            if (empty($golonganList)) {
                try {
                    $golonganList = $db->findAll("SELECT DISTINCT golongan AS nama, NULL AS keterangan FROM pegawai WHERE golongan IS NOT NULL AND golongan != '' ORDER BY golongan ASC");
                } catch (Throwable $eg2) {}
            }
            
        } catch (Exception $e) {
            // Create tables if they don't exist
            $db->getConnection()->exec("
                CREATE TABLE IF NOT EXISTS `pegawai` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `foto` VARCHAR(255) DEFAULT NULL,
                    `niy` VARCHAR(50) DEFAULT NULL,
                    `nik` VARCHAR(50) DEFAULT NULL,
                    `npwp` VARCHAR(50) DEFAULT NULL,
                    `email` VARCHAR(100) DEFAULT NULL,
                    `no_wa` VARCHAR(30) DEFAULT NULL,
                    `nama` VARCHAR(100) NOT NULL,
                    `gelar` VARCHAR(50) DEFAULT NULL,
                    `jenis_kelamin` ENUM('L','P') NOT NULL DEFAULT 'L',
                    `status_nikah` VARCHAR(50) DEFAULT NULL,
                    `tempat_lahir` VARCHAR(100) DEFAULT NULL,
                    `tanggal_lahir` DATE DEFAULT NULL,
                    `nama_ibu` VARCHAR(100) DEFAULT NULL,
                    `unit_tugas` VARCHAR(100) DEFAULT NULL,
                    `jabatan` VARCHAR(100) DEFAULT NULL,
                    `status_kerja` VARCHAR(50) DEFAULT NULL,
                    `jenis_pegawai` VARCHAR(50) DEFAULT NULL,
                    `status_dapodik` VARCHAR(50) DEFAULT NULL,
                    `tanggal_masuk` DATE DEFAULT NULL,
                    `tmt` DATE DEFAULT NULL,
                    `alamat_ktp` TEXT DEFAULT NULL,
                    `kab_kota_ktp` VARCHAR(100) DEFAULT NULL,
                    `kec_ktp` VARCHAR(100) DEFAULT NULL,
                    `kel_ktp` VARCHAR(100) DEFAULT NULL,
                    `alamat_domisili` TEXT DEFAULT NULL,
                    `kab_kota_domisili` VARCHAR(100) DEFAULT NULL,
                    `kec_domisili` VARCHAR(100) DEFAULT NULL,
                    `kel_domisili` VARCHAR(100) DEFAULT NULL,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            $db->getConnection()->exec("
                CREATE TABLE IF NOT EXISTS `pegawai_pendidikan` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `pegawai_id` BIGINT UNSIGNED NOT NULL,
                    `jenjang` VARCHAR(50) NOT NULL,
                    `institusi` VARCHAR(150) NOT NULL,
                    `jurusan` VARCHAR(100) DEFAULT NULL,
                    `tahun_lulus` VARCHAR(4) DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_peg_pend_pegawai` (`pegawai_id`),
                    CONSTRAINT `fk_pegawai_pendidikan` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            $total = 0;
            $pegawai = [];
            $unitTugasList = [];
            $jabatanList = [];
        }
        
        $totalPages = max(1, ceil($total / $limit));
        
        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Data Pegawai Keluar / Non-Aktif
     */
    public static function keluar(): void
    {
        $pageTitle = 'Data Pegawai Keluar / Non-Aktif';
        $breadcrumbs = [['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')], ['label' => 'Pegawai Keluar']];
        
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = defined('ITEMS_PER_PAGE') ? ITEMS_PER_PAGE : 10;
        $offset = ($page - 1) * $limit;
        
        $search = trim($_GET['search'] ?? '');
        $filterUnit = trim($_GET['unit_tugas'] ?? '');
        $filterJabatan = trim($_GET['jabatan'] ?? '');
        $filterStatusPegawai = trim($_GET['status_pegawai'] ?? '');
        
        $where = 'is_active = 0';
        $params = [];
        $kUnitCond = Auth::unitSqlCondition('unit_tugas', $params);
        if ($kUnitCond !== '1=1') {
            $where .= " AND ({$kUnitCond})";
        }
        $kPersonalCond = Auth::personalPegawaiSqlCondition('id', $params);
        if ($kPersonalCond !== '1=1') {
            $where .= " AND ({$kPersonalCond})";
        }
        
        if ($search) {
            $where .= " AND nama LIKE ?";
            $params[] = "%{$search}%";
        }
        if ($filterUnit) {
            $where .= " AND unit_tugas = ?";
            $params[] = $filterUnit;
        }
        if ($filterJabatan) {
            $where .= " AND jabatan = ?";
            $params[] = $filterJabatan;
        }
        if ($filterStatusPegawai) {
            $where .= " AND (status_pegawai = ? OR status_kerja = ?)";
            $params[] = $filterStatusPegawai;
            $params[] = $filterStatusPegawai;
        }
        
        $total = $db->find("SELECT COUNT(*) as total FROM pegawai WHERE {$where}", $params)['total'] ?? 0;
        $pegawai = $db->findAll("SELECT * FROM pegawai WHERE {$where} ORDER BY nama ASC LIMIT {$limit} OFFSET {$offset}", $params);
        $totalPages = max(1, ceil($total / $limit));
        
        $utParams = [];
        $utCond = Auth::unitSqlCondition('unit_tugas', $utParams);
        $unitTugasList = $db->findAll("SELECT DISTINCT unit_tugas FROM pegawai WHERE unit_tugas IS NOT NULL AND unit_tugas != '' AND ({$utCond}) ORDER BY unit_tugas ASC", $utParams);
        $jbParams = [];
        $jbCond = Auth::unitSqlCondition('unit_tugas', $jbParams);
        $jabatanList = $db->findAll("SELECT DISTINCT jabatan FROM pegawai WHERE jabatan IS NOT NULL AND jabatan != '' AND ({$jbCond}) ORDER BY jabatan ASC", $jbParams);

        $isPegawaiKeluarView = true;
        
        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function create(): void
    {
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        $uParams = [];
        $uCond = Auth::unitSqlCondition('nama', $uParams);
        $unitList = $db->findAll("SELECT DISTINCT nama FROM master_unit_tugas WHERE {$uCond} ORDER BY nama ASC", $uParams);
        $jabatanList = $db->findAll("SELECT DISTINCT nama FROM master_jabatan ORDER BY nama ASC");
        $statusKerjaList = $db->findAll("SELECT DISTINCT nama FROM master_status_kerja ORDER BY nama ASC");
        $jenisPegawaiList = $db->findAll("SELECT DISTINCT nama FROM master_jenis_pegawai ORDER BY nama ASC");
        $golonganList = $db->findAll("SELECT nama, keterangan FROM master_golongan ORDER BY nama ASC");

        $pageTitle = 'Tambah Data Pegawai';
        $breadcrumbs = [['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')], ['label' => 'Tambah Pegawai']];
        
        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function store(): void
    {
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai'), 'Token tidak valid.'); return; }
        
        $validator = Validator::make($_POST)
            ->required('nama', 'Nama Lengkap');
            
        if ($validator->fails()) { Response::backWithErrors($validator->errors(), $_POST); return; }
        
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        
        // Handle Foto Upload
        $fotoPath = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/pegawai/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                $filename = 'pegawai_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $filename)) {
                    $fotoPath = '/public/uploads/pegawai/' . $filename;
                }
            }
        }

        try {
            $db->beginTransaction();
            
            $pegawaiId = $db->insert('pegawai', [
                'foto' => $fotoPath,
                'niy' => trim($_POST['niy'] ?? ''),
                'nik' => trim($_POST['nik'] ?? ''),
                'npwp' => trim($_POST['npwp'] ?? ''),
                'no_rekening' => self::sanitizeNoRekening($_POST['no_rekening'] ?? ''),
                'nama_bank' => self::DEFAULT_NAMA_BANK,
                'email' => trim($_POST['email'] ?? ''),
                'no_wa' => trim($_POST['no_wa'] ?? ''),
                'nama' => trim($_POST['nama']),
                'gelar' => trim($_POST['gelar'] ?? ''),
                'jenis_kelamin' => $_POST['jenis_kelamin'] ?? 'L',
                'status_nikah' => trim($_POST['status_nikah'] ?? ''),
                'tempat_lahir' => trim($_POST['tempat_lahir'] ?? ''),
                'tanggal_lahir' => empty($_POST['tanggal_lahir']) ? null : $_POST['tanggal_lahir'],
                'nama_ibu' => trim($_POST['nama_ibu'] ?? ''),
                'unit_tugas' => trim($_POST['unit_tugas'] ?? ''),
                'jabatan' => trim($_POST['jabatan'] ?? ''),
                'status_kerja' => trim($_POST['status_pegawai'] ?? ($_POST['status_kerja'] ?? 'Tetap')),
                'status_pegawai' => trim($_POST['status_pegawai'] ?? ($_POST['status_kerja'] ?? 'Tetap')),
                'jenis_pegawai' => trim($_POST['jenis_pegawai'] ?? ''),
                'golongan' => trim($_POST['golongan'] ?? ''),
                'status_dapodik' => trim($_POST['status_dapodik'] ?? ''),
                'tanggal_masuk' => !empty($_POST['tanggal_masuk']) ? $_POST['tanggal_masuk'] : (!empty($_POST['tmt']) ? $_POST['tmt'] : null),
                'tmt' => !empty($_POST['tanggal_masuk']) ? $_POST['tanggal_masuk'] : (!empty($_POST['tmt']) ? $_POST['tmt'] : null),
                'alamat_ktp' => trim($_POST['alamat_ktp'] ?? ''),
                'kab_kota_ktp' => trim($_POST['kab_kota_ktp'] ?? ''),
                'kec_ktp' => trim($_POST['kec_ktp'] ?? ''),
                'kel_ktp' => trim($_POST['kel_ktp'] ?? ''),
                'alamat_domisili' => trim($_POST['alamat_domisili'] ?? ''),
                'kab_kota_domisili' => trim($_POST['kab_kota_domisili'] ?? ''),
                'kec_domisili' => trim($_POST['kec_domisili'] ?? ''),
                'kel_domisili' => trim($_POST['kel_domisili'] ?? ''),
                'kontak_darurat_1_nama' => trim($_POST['kontak_darurat_1_nama'] ?? ''),
                'kontak_darurat_1_hubungan' => trim($_POST['kontak_darurat_1_hubungan'] ?? ''),
                'kontak_darurat_1_no_hp' => trim($_POST['kontak_darurat_1_no_hp'] ?? ''),
                'kontak_darurat_2_nama' => trim($_POST['kontak_darurat_2_nama'] ?? ''),
                'kontak_darurat_2_hubungan' => trim($_POST['kontak_darurat_2_hubungan'] ?? ''),
                'kontak_darurat_2_no_hp' => trim($_POST['kontak_darurat_2_no_hp'] ?? ''),
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ]);

            // Save Riwayat Pendidikan
            if (!empty($_POST['pendidikan_jenjang']) && is_array($_POST['pendidikan_jenjang'])) {
                foreach ($_POST['pendidikan_jenjang'] as $index => $jenjang) {
                    if (!empty($jenjang)) {
                        $db->insert('pegawai_pendidikan', [
                            'pegawai_id' => $pegawaiId,
                            'jenjang' => $jenjang,
                            'institusi' => trim($_POST['pendidikan_institusi'][$index] ?? ''),
                            'jurusan' => trim($_POST['pendidikan_jurusan'][$index] ?? ''),
                            'tahun_lulus' => trim($_POST['pendidikan_tahun'][$index] ?? '')
                        ]);
                    }
                }
            }

            // Save Anggota Keluarga
            if (!empty($_POST['keluarga_nama']) && is_array($_POST['keluarga_nama'])) {
                foreach ($_POST['keluarga_nama'] as $kIdx => $kNama) {
                    if (!empty(trim($kNama))) {
                        $db->insert('pegawai_keluarga', [
                            'pegawai_id' => $pegawaiId,
                            'hubungan' => trim($_POST['keluarga_hubungan'][$kIdx] ?? 'Keluarga'),
                            'nama' => trim($kNama),
                            'jenis_kelamin' => $_POST['keluarga_jk'][$kIdx] ?? 'L',
                            'tempat_lahir' => trim($_POST['keluarga_tempat_lahir'][$kIdx] ?? ''),
                            'tanggal_lahir' => !empty($_POST['keluarga_tgl_lahir'][$kIdx]) ? $_POST['keluarga_tgl_lahir'][$kIdx] : null,
                            'pendidikan_terakhir' => trim($_POST['keluarga_pendidikan'][$kIdx] ?? ''),
                            'pekerjaan' => trim($_POST['keluarga_pekerjaan'][$kIdx] ?? ''),
                            'no_hp' => trim($_POST['keluarga_no_hp'][$kIdx] ?? '')
                        ]);
                    }
                }
            }

            // Save Keahlian & Skill Pegawai
            if (!empty($_POST['skill_nama']) && is_array($_POST['skill_nama'])) {
                foreach ($_POST['skill_nama'] as $sIdx => $sNama) {
                    if (!empty(trim($sNama))) {
                        $db->insert('pegawai_skill', [
                            'pegawai_id' => $pegawaiId,
                            'nama_skill' => trim($sNama),
                            'kategori' => trim($_POST['skill_kategori'][$sIdx] ?? 'Teknis & IT'),
                            'tingkat_keahlian' => trim($_POST['skill_tingkat'][$sIdx] ?? 'Menengah'),
                            'deskripsi' => trim($_POST['skill_deskripsi'][$sIdx] ?? '')
                        ]);
                    }
                }
            }

            $db->commit();
            Response::withSuccess(url('kelola-pegawai'), 'Data pegawai berhasil ditambahkan.');
        } catch (Exception $e) {
            $db->rollback();
            Response::withError(url('kelola-pegawai'), 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public static function edit(string $id): void
    {
        if (Auth::isPersonalScope() && (int)$id !== Auth::personalPegawaiId()) {
            $ownId = Auth::personalPegawaiId();
            if ($ownId && $ownId > 0) {
                Response::redirect(url('kelola-pegawai/edit/' . $ownId));
            } else {
                Response::withError(url('kelola-pegawai'), 'Anda hanya dapat mengakses data profil pegawai milik Anda sendiri.');
            }
            return;
        }
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);
        if (!$pegawai) { Response::withError(url('kelola-pegawai'), 'Data pegawai tidak ditemukan.'); return; }
        
        $pendidikan = $db->findAll("SELECT * FROM pegawai_pendidikan WHERE pegawai_id = ? ORDER BY id ASC", [$id]);
        $keluargaList = $db->findAll("SELECT * FROM pegawai_keluarga WHERE pegawai_id = ? ORDER BY id ASC", [$id]);
        $skillList = $db->findAll("SELECT * FROM pegawai_skill WHERE pegawai_id = ? ORDER BY id ASC", [$id]);
        $karirList = $db->findAll("SELECT * FROM pegawai_karir WHERE pegawai_id = ? ORDER BY tmt_mulai DESC, id DESC", [$id]);
        $prestasiList = $db->findAll("SELECT * FROM pegawai_prestasi WHERE pegawai_id = ? ORDER BY tahun DESC, id DESC", [$id]);
        $pelatihanList = $db->findAll("SELECT * FROM pegawai_pelatihan WHERE pegawai_id = ? ORDER BY tahun DESC, tanggal_mulai DESC, id DESC", [$id]);
        
        $activePenugasan = $db->find("
            SELECT pp.*, pg.nama_grup, pg.no_sk, pg.tanggal_sk,
                   mut.nama as nama_unit, mj.nama as nama_jabatan
            FROM pegawai_penugasan pp
            JOIN penugasan_grup pg ON pp.grup_id = pg.id
            LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
            LEFT JOIN master_jabatan mj ON pp.jabatan_id = mj.id
            WHERE pp.pegawai_id = ? AND pg.is_active = 1 AND pp.status = 'Aktif'
            ORDER BY pp.id DESC
            LIMIT 1
        ", [$id]);

        $uParams = [];
        $uCond = Auth::unitSqlCondition('nama', $uParams);
        $unitList = $db->findAll("SELECT DISTINCT nama FROM master_unit_tugas WHERE {$uCond} ORDER BY nama ASC", $uParams);
        $jabatanList = $db->findAll("SELECT DISTINCT nama FROM master_jabatan ORDER BY nama ASC");
        $statusKerjaList = $db->findAll("SELECT DISTINCT nama FROM master_status_kerja ORDER BY nama ASC");
        $jenisPegawaiList = $db->findAll("SELECT DISTINCT nama FROM master_jenis_pegawai ORDER BY nama ASC");
        $golonganList = $db->findAll("SELECT nama, keterangan FROM master_golongan ORDER BY nama ASC");

        $pageTitle = 'Edit Data Pegawai';
        $breadcrumbs = [['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')], ['label' => 'Edit Pegawai']];
        
        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function update(string $id): void
    {
        if (Auth::isPersonalScope() && (int)$id !== Auth::personalPegawaiId()) {
            Response::withError(url('kelola-pegawai'), 'Anda hanya dapat memperbarui data profil pegawai milik Anda sendiri.');
            return;
        }
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/edit/' . $id), 'Token tidak valid.'); return; }
        
        $validator = Validator::make($_POST)
            ->required('nama', 'Nama Lengkap');
            
        if ($validator->fails()) { Response::backWithErrors($validator->errors(), $_POST); return; }
        
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);
        if (!$pegawai) { Response::withError(url('kelola-pegawai'), 'Data pegawai tidak ditemukan.'); return; }
        $isPersonalUser = Auth::isPersonalScope();
        
        // Handle Foto Upload
        $fotoPath = $pegawai['foto'];
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/pegawai/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                $filename = 'pegawai_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $filename)) {
                    // Delete old photo
                    if (!empty($pegawai['foto']) && file_exists(BASE_PATH . $pegawai['foto'])) {
                        @unlink(BASE_PATH . $pegawai['foto']);
                    }
                    $fotoPath = '/public/uploads/pegawai/' . $filename;
                }
            }
        }

        try {
            $db->beginTransaction();
            
            $updateData = [
                'foto' => $fotoPath,
                'niy' => trim($_POST['niy'] ?? ''),
                'nik' => trim($_POST['nik'] ?? ''),
                'npwp' => trim($_POST['npwp'] ?? ''),
                'no_rekening' => self::sanitizeNoRekening($_POST['no_rekening'] ?? ''),
                'nama_bank' => self::DEFAULT_NAMA_BANK,
                'email' => trim($_POST['email'] ?? ''),
                'no_wa' => trim($_POST['no_wa'] ?? ''),
                'nama' => trim($_POST['nama']),
                'gelar' => trim($_POST['gelar'] ?? ''),
                'jenis_kelamin' => $_POST['jenis_kelamin'] ?? 'L',
                'status_nikah' => trim($_POST['status_nikah'] ?? ''),
                'tempat_lahir' => trim($_POST['tempat_lahir'] ?? ''),
                'tanggal_lahir' => empty($_POST['tanggal_lahir']) ? null : $_POST['tanggal_lahir'],
                'nama_ibu' => trim($_POST['nama_ibu'] ?? ''),
                'alamat_ktp' => trim($_POST['alamat_ktp'] ?? ''),
                'kab_kota_ktp' => trim($_POST['kab_kota_ktp'] ?? ''),
                'kec_ktp' => trim($_POST['kec_ktp'] ?? ''),
                'kel_ktp' => trim($_POST['kel_ktp'] ?? ''),
                'alamat_domisili' => trim($_POST['alamat_domisili'] ?? ''),
                'kab_kota_domisili' => trim($_POST['kab_kota_domisili'] ?? ''),
                'kec_domisili' => trim($_POST['kec_domisili'] ?? ''),
                'kel_domisili' => trim($_POST['kel_domisili'] ?? ''),
                'kontak_darurat_1_nama' => trim($_POST['kontak_darurat_1_nama'] ?? ''),
                'kontak_darurat_1_hubungan' => trim($_POST['kontak_darurat_1_hubungan'] ?? ''),
                'kontak_darurat_1_no_hp' => trim($_POST['kontak_darurat_1_no_hp'] ?? ''),
                'kontak_darurat_2_nama' => trim($_POST['kontak_darurat_2_nama'] ?? ''),
                'kontak_darurat_2_hubungan' => trim($_POST['kontak_darurat_2_hubungan'] ?? ''),
                'kontak_darurat_2_no_hp' => trim($_POST['kontak_darurat_2_no_hp'] ?? ''),
                'is_active' => $isPersonalUser ? (int)($pegawai['is_active'] ?? 1) : (isset($_POST['is_active']) ? 1 : 0)
            ];

            // Data Kepegawaian, Unit & Penugasan hanya boleh diubah oleh Admin (bukan akun Personal)
            if (!$isPersonalUser) {
                if (isset($_POST['unit_tugas'])) $updateData['unit_tugas'] = trim($_POST['unit_tugas']);
                if (isset($_POST['jabatan'])) $updateData['jabatan'] = trim($_POST['jabatan']);
                if (isset($_POST['status_pegawai'])) {
                    $st = trim($_POST['status_pegawai']);
                    $updateData['status_pegawai'] = $st;
                    $updateData['status_kerja'] = $st;
                } elseif (isset($_POST['status_kerja'])) {
                    $st = trim($_POST['status_kerja']);
                    $updateData['status_pegawai'] = $st;
                    $updateData['status_kerja'] = $st;
                }
                if (isset($_POST['jenis_pegawai'])) $updateData['jenis_pegawai'] = trim($_POST['jenis_pegawai']);
                if (isset($_POST['golongan'])) $updateData['golongan'] = trim($_POST['golongan']);
                if (isset($_POST['status_dapodik'])) $updateData['status_dapodik'] = trim($_POST['status_dapodik']);
                if (isset($_POST['tanggal_masuk'])) {
                    $tglMasuk = !empty($_POST['tanggal_masuk']) ? $_POST['tanggal_masuk'] : null;
                    $updateData['tanggal_masuk'] = $tglMasuk;
                    $updateData['tmt'] = $tglMasuk;
                } elseif (isset($_POST['tmt'])) {
                    $tglMasuk = !empty($_POST['tmt']) ? $_POST['tmt'] : null;
                    $updateData['tanggal_masuk'] = $tglMasuk;
                    $updateData['tmt'] = $tglMasuk;
                }
            }

            $db->update('pegawai', $updateData, 'id = ?', [$id]);

            // Sinkronisasi dengan Penugasan Aktif jika unit_tugas atau jabatan diubah (hanya untuk Admin)
            if (!$isPersonalUser && (!empty($_POST['unit_tugas']) || !empty($_POST['jabatan']))) {
                $activePenugasan = $db->find("
                    SELECT pp.id 
                    FROM pegawai_penugasan pp
                    JOIN penugasan_grup pg ON pp.grup_id = pg.id
                    WHERE pp.pegawai_id = ? AND pg.is_active = 1 AND pp.status = 'Aktif'
                    ORDER BY pp.id DESC LIMIT 1
                ", [$id]);

                if ($activePenugasan) {
                    $updatePp = [];
                    if (!empty($_POST['unit_tugas'])) {
                        $uRow = $db->find("SELECT id FROM master_unit_tugas WHERE nama = ?", [trim($_POST['unit_tugas'])]);
                        if ($uRow) $updatePp['unit_tugas_id'] = $uRow['id'];
                    }
                    if (!empty($_POST['jabatan'])) {
                        $jRow = $db->find("SELECT id FROM master_jabatan WHERE nama = ?", [trim($_POST['jabatan'])]);
                        if ($jRow) $updatePp['jabatan_id'] = $jRow['id'];
                    }
                    if (!empty($updatePp)) {
                        $db->update('pegawai_penugasan', $updatePp, 'id = ?', [$activePenugasan['id']]);
                    }
                }
            }
            $db->delete('pegawai_pendidikan', 'pegawai_id = ?', [$id]);
            
            if (!empty($_POST['pendidikan_jenjang']) && is_array($_POST['pendidikan_jenjang'])) {
                $ijazahUploadDir = BASE_PATH . '/public/uploads/pegawai/ijazah/';
                foreach ($_POST['pendidikan_jenjang'] as $index => $jenjang) {
                    if (!empty($jenjang)) {
                        $fileIjazahPath = trim((string)($_POST['pendidikan_existing_ijazah'][$index] ?? ''));
                        if (
                            isset($_FILES['pendidikan_ijazah']['error'][$index]) &&
                            $_FILES['pendidikan_ijazah']['error'][$index] === UPLOAD_ERR_OK &&
                            !empty($_FILES['pendidikan_ijazah']['name'][$index])
                        ) {
                            $ijzSize = (int)($_FILES['pendidikan_ijazah']['size'][$index] ?? 0);
                            $ijzExt = strtolower(pathinfo($_FILES['pendidikan_ijazah']['name'][$index], PATHINFO_EXTENSION));
                            if (in_array($ijzExt, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true) && $ijzSize <= 5 * 1024 * 1024) {
                                if (!is_dir($ijazahUploadDir)) {
                                    @mkdir($ijazahUploadDir, 0775, true);
                                }
                                $ijzFilename = 'ijazah_' . $id . '_' . $index . '_' . time() . '_' . rand(100, 999) . '.' . $ijzExt;
                                if (move_uploaded_file($_FILES['pendidikan_ijazah']['tmp_name'][$index], $ijazahUploadDir . $ijzFilename)) {
                                    $fileIjazahPath = '/public/uploads/pegawai/ijazah/' . $ijzFilename;
                                }
                            }
                        }

                        $db->insert('pegawai_pendidikan', [
                            'pegawai_id'  => $id,
                            'jenjang'     => $jenjang,
                            'institusi'   => trim($_POST['pendidikan_institusi'][$index] ?? ''),
                            'jurusan'     => trim($_POST['pendidikan_jurusan'][$index] ?? ''),
                            'tahun_lulus' => trim($_POST['pendidikan_tahun'][$index] ?? ''),
                            'file_ijazah' => $fileIjazahPath !== '' ? $fileIjazahPath : null
                        ]);
                    }
                }
            }

            // Recreate Anggota Keluarga
            $db->delete('pegawai_keluarga', 'pegawai_id = ?', [$id]);
            if (!empty($_POST['keluarga_nama']) && is_array($_POST['keluarga_nama'])) {
                foreach ($_POST['keluarga_nama'] as $kIdx => $kNama) {
                    if (!empty(trim($kNama))) {
                        $db->insert('pegawai_keluarga', [
                            'pegawai_id' => $id,
                            'hubungan' => trim($_POST['keluarga_hubungan'][$kIdx] ?? 'Keluarga'),
                            'nama' => trim($kNama),
                            'jenis_kelamin' => $_POST['keluarga_jk'][$kIdx] ?? 'L',
                            'tempat_lahir' => trim($_POST['keluarga_tempat_lahir'][$kIdx] ?? ''),
                            'tanggal_lahir' => !empty($_POST['keluarga_tgl_lahir'][$kIdx]) ? $_POST['keluarga_tgl_lahir'][$kIdx] : null,
                            'pendidikan_terakhir' => trim($_POST['keluarga_pendidikan'][$kIdx] ?? ''),
                            'pekerjaan' => trim($_POST['keluarga_pekerjaan'][$kIdx] ?? ''),
                            'no_hp' => trim($_POST['keluarga_no_hp'][$kIdx] ?? '')
                        ]);
                    }
                }
            }

            // Recreate Keahlian & Skill Pegawai
            $db->delete('pegawai_skill', 'pegawai_id = ?', [$id]);
            if (!empty($_POST['skill_nama']) && is_array($_POST['skill_nama'])) {
                foreach ($_POST['skill_nama'] as $sIdx => $sNama) {
                    if (!empty(trim($sNama))) {
                        $db->insert('pegawai_skill', [
                            'pegawai_id' => $id,
                            'nama_skill' => trim($sNama),
                            'kategori' => trim($_POST['skill_kategori'][$sIdx] ?? 'Teknis & IT'),
                            'tingkat_keahlian' => trim($_POST['skill_tingkat'][$sIdx] ?? 'Menengah'),
                            'deskripsi' => trim($_POST['skill_deskripsi'][$sIdx] ?? '')
                        ]);
                    }
                }
            }

            $db->commit();
            $activeTab = !empty($_POST['active_tab']) ? '?tab=' . urlencode($_POST['active_tab']) : '';
            Response::withSuccess(url('kelola-pegawai/edit/' . $id . $activeTab), 'Data pegawai berhasil diperbarui.');
        } catch (Exception $e) {
            $db->rollback();
            $activeTab = !empty($_POST['active_tab']) ? '?tab=' . urlencode($_POST['active_tab']) : '';
            Response::withError(url('kelola-pegawai/edit/' . $id . $activeTab), 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public static function delete(string $id): void
    {
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai'), 'Token tidak valid.'); return; }
        
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);
        
        if ($pegawai) {
            if (!empty($pegawai['foto']) && file_exists(BASE_PATH . $pegawai['foto'])) {
                @unlink(BASE_PATH . $pegawai['foto']);
            }
            $db->delete('pegawai', 'id = ?', [$id]);
        }
        
        Response::withSuccess(url('kelola-pegawai'), 'Data pegawai berhasil dihapus.');
    }

    // =========================================================================
    // GRUP PENUGASAN (SK PEMBAGIAN TUGAS PERIODE)
    // =========================================================================

    /**
     * Sinkronisasi data penugasan dari SEMUA grup aktif ke tabel pegawai (Multi-Aktif: Yayasan, PAUD, SD, SMP, SMA, dll.)
     */
    private static function syncAllActiveGroupsToPegawai(): void
    {
        $db = Database::getInstance();
        
        // Ambil seluruh penugasan pegawai berstatus 'Aktif' dari SEMUA grup penugasan yang aktif
        $assignments = $db->findAll("
            SELECT pp.pegawai_id, pp.tmt_mulai, mut.nama AS nama_unit, mj.nama AS nama_jabatan, pg.nama_grup, pg.id as grup_id
            FROM pegawai_penugasan pp
            JOIN penugasan_grup pg ON pg.id = pp.grup_id
            LEFT JOIN master_unit_tugas mut ON mut.id = pp.unit_tugas_id
            LEFT JOIN master_jabatan mj ON mj.id = pp.jabatan_id
            WHERE pg.is_active = 1 AND pp.status = 'Aktif'
            ORDER BY pg.id ASC, pp.id ASC
        ");

        // Map penugasan per pegawai ID
        $pegawaiMap = [];
        foreach ($assignments as $a) {
            $pId = (int)$a['pegawai_id'];
            if (!$pId) continue;
            // Jika ada multi penugasan, simpan penugasan yang valid
            $pegawaiMap[$pId] = [
                'unit_tugas' => $a['nama_unit'] ?? null,
                'jabatan' => $a['nama_jabatan'] ?? null,
            ];
        }

        // Terapkan ke tabel pegawai
        $allPegawai = $db->findAll("SELECT id FROM pegawai");
        foreach ($allPegawai as $p) {
            $pId = (int)$p['id'];
            if (isset($pegawaiMap[$pId])) {
                $db->update('pegawai', [
                    'unit_tugas' => $pegawaiMap[$pId]['unit_tugas'],
                    'jabatan' => $pegawaiMap[$pId]['jabatan']
                ], 'id = ?', [$pId]);
            } else {
                $db->update('pegawai', [
                    'unit_tugas' => null,
                    'jabatan' => null
                ], 'id = ?', [$pId]);
            }
        }
    }

    private static function syncGroupToPegawai(int $grupId = 0): void
    {
        self::syncAllActiveGroupsToPegawai();
    }

    /**
     * Daftar Grup Penugasan
     */
    public static function penugasan(): void
    {
        Auth::ensurePenugasanGrupUnitColumn();
        $db = Database::getInstance();
        $pageTitle = 'Grup Penugasan Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Grup Penugasan']
        ];
        
        $search = trim($_GET['search'] ?? '');
        $memberParams = [];
        $memberCond = Auth::unitSqlCondition('mut.nama', $memberParams);
        if (Auth::isPersonalScope()) {
            $memberCond .= ' AND (' . Auth::personalPegawaiSqlCondition('pp.pegawai_id', $memberParams) . ')';
        }
        $grupParams = [];
        $grupCond = Auth::penugasanGrupUnitSqlCondition('pg', $grupParams);
        if (Auth::isPersonalScope()) {
            $grupCond .= ' AND EXISTS (SELECT 1 FROM pegawai_penugasan _pp_p WHERE _pp_p.grup_id = pg.id AND _pp_p.pegawai_id = ?)';
            $grupParams[] = Auth::personalPegawaiId();
        }

        $where = "({$grupCond})";
        $searchParams = [];
        if ($search) {
            $where .= " AND (pg.nama_grup LIKE ? OR pg.no_sk LIKE ?)";
            $searchParams[] = "%{$search}%";
            $searchParams[] = "%{$search}%";
        }

        $sql = "
            SELECT pg.*, 
                   SUM(CASE WHEN pp.id IS NOT NULL AND ({$memberCond}) THEN 1 ELSE 0 END) as total_pegawai,
                   SUM(CASE WHEN pp.id IS NOT NULL AND pp.status = 'Aktif' AND ({$memberCond}) THEN 1 ELSE 0 END) as total_aktif
            FROM penugasan_grup pg
            LEFT JOIN pegawai_penugasan pp ON pp.grup_id = pg.id
            LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
            WHERE {$where}
            GROUP BY pg.id
            ORDER BY pg.is_active DESC, pg.created_at DESC
        ";
        $params = array_merge($memberParams, $memberParams, $grupParams, $searchParams);
        $grupList = $db->findAll($sql, $params);

        $agGrupParams = [];
        $agGrupCond = Auth::penugasanGrupUnitSqlCondition('pg', $agGrupParams);
        if (Auth::isPersonalScope()) {
            $agGrupCond .= ' AND EXISTS (SELECT 1 FROM pegawai_penugasan _pp_p2 WHERE _pp_p2.grup_id = pg.id AND _pp_p2.pegawai_id = ?)';
            $agGrupParams[] = Auth::personalPegawaiId();
        }
        $activeGrups = $db->findAll("
            SELECT pg.*,
                   SUM(CASE WHEN pp.id IS NOT NULL AND ({$memberCond}) THEN 1 ELSE 0 END) as total_pegawai
            FROM penugasan_grup pg
            LEFT JOIN pegawai_penugasan pp ON pp.grup_id = pg.id
            LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
            WHERE pg.is_active = 1 AND ({$agGrupCond})
            GROUP BY pg.id
            ORDER BY pg.nama_grup ASC
        ", array_merge($memberParams, $agGrupParams));

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/penugasan/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function createGrup(): void
    {
        Auth::ensurePenugasanGrupUnitColumn();
        $db = Database::getInstance();
        $unitTugasList = self::filteredUnitTugasRows($db);
        $pageTitle = 'Tambah Grup Penugasan';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Grup Penugasan', 'url' => url('kelola-pegawai/penugasan')],
            ['label' => 'Tambah Grup']
        ];

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/penugasan/grup_create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function storeGrup(): void
    {
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan'), 'Token tidak valid.'); return; }

        $validator = Validator::make($_POST)
            ->required('nama_grup', 'Nama Grup Penugasan');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        $db = Database::getInstance();
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Upload Berkas Kop Surat jika ada
        $file_kop = null;
        if (isset($_FILES['file_kop']) && $_FILES['file_kop']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/kop/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_kop']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $fileName = 'KOP_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_kop']['tmp_name'], $uploadDir . $fileName)) {
                    $file_kop = '/public/uploads/kop/' . $fileName;
                }
            }
        }

        // Upload Berkas Footer Surat jika ada
        $file_footer = null;
        if (isset($_FILES['file_footer']) && $_FILES['file_footer']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/footer/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_footer']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $fileName = 'FOOTER_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_footer']['tmp_name'], $uploadDir . $fileName)) {
                    $file_footer = '/public/uploads/footer/' . $fileName;
                }
            }
        }

        Auth::ensurePenugasanGrupUnitColumn();
        $grupId = $db->insert('penugasan_grup', [
            'nama_grup' => trim($_POST['nama_grup']),
            'unit' => self::resolveSubmittedGrupUnit($_POST['unit'] ?? null),
            'semester' => $_POST['semester'] ?? 'Ganjil',
            'no_sk' => trim($_POST['no_sk'] ?? ''),
            'tanggal_sk' => !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : null,
            'tmt_mulai' => !empty($_POST['tmt_mulai']) ? $_POST['tmt_mulai'] : null,
            'tst_selesai' => !empty($_POST['tst_selesai']) ? $_POST['tst_selesai'] : null,
            'penandatangan_nama' => trim($_POST['penandatangan_nama'] ?? ''),
            'penandatangan_jabatan' => trim($_POST['penandatangan_jabatan'] ?? ''),
            'penandatangan_nip' => trim($_POST['penandatangan_nip'] ?? ''),
            'kota_sk' => trim($_POST['kota_sk'] ?? 'Palu'),
            'file_kop' => $file_kop,
            'file_footer' => $file_footer,
            'menimbang' => trim($_POST['menimbang'] ?? ''),
            'mengingat' => trim($_POST['mengingat'] ?? ''),
            'is_active' => $isActive,
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ]);

        if ($isActive) {
            self::syncGroupToPegawai($grupId);
        }

        Response::withSuccess(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Grup penugasan berhasil dibuat. Silakan tambahkan anggota penugasan pegawai.');
    }

    public static function editGrup(string $id): void
    {
        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        $unitTugasList = self::filteredUnitTugasRows($db);
        $pageTitle = 'Edit Grup Penugasan';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Grup Penugasan', 'url' => url('kelola-pegawai/penugasan')],
            ['label' => 'Edit Grup']
        ];

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/penugasan/grup_edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function updateGrup(string $id): void
    {
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan'), 'Token tidak valid.'); return; }

        $validator = Validator::make($_POST)
            ->required('nama_grup', 'Nama Grup Penugasan');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Upload Berkas Kop Surat jika ada
        $file_kop = $grup['file_kop'];
        if (!empty($_POST['hapus_file_kop']) && $_POST['hapus_file_kop'] == '1') {
            if ($file_kop && file_exists(BASE_PATH . $file_kop)) @unlink(BASE_PATH . $file_kop);
            $file_kop = null;
        }
        if (isset($_FILES['file_kop']) && $_FILES['file_kop']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/kop/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_kop']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $fileName = 'KOP_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_kop']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_kop && file_exists(BASE_PATH . $file_kop)) @unlink(BASE_PATH . $file_kop);
                    $file_kop = '/public/uploads/kop/' . $fileName;
                }
            }
        }

        // Upload Berkas Footer Surat jika ada
        $file_footer = $grup['file_footer'] ?? null;
        if (!empty($_POST['hapus_file_footer']) && $_POST['hapus_file_footer'] == '1') {
            if ($file_footer && file_exists(BASE_PATH . $file_footer)) @unlink(BASE_PATH . $file_footer);
            $file_footer = null;
        }
        if (isset($_FILES['file_footer']) && $_FILES['file_footer']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/footer/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_footer']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $fileName = 'FOOTER_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_footer']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_footer && file_exists(BASE_PATH . $file_footer)) @unlink(BASE_PATH . $file_footer);
                    $file_footer = '/public/uploads/footer/' . $fileName;
                }
            }
        }

        $db->update('penugasan_grup', [
            'nama_grup' => trim($_POST['nama_grup']),
            'unit' => self::resolveSubmittedGrupUnit($_POST['unit'] ?? ($grup['unit'] ?? null)),
            'semester' => $_POST['semester'] ?? 'Ganjil',
            'no_sk' => trim($_POST['no_sk'] ?? ''),
            'tanggal_sk' => !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : null,
            'tmt_mulai' => !empty($_POST['tmt_mulai']) ? $_POST['tmt_mulai'] : null,
            'tst_selesai' => !empty($_POST['tst_selesai']) ? $_POST['tst_selesai'] : null,
            'penandatangan_nama' => trim($_POST['penandatangan_nama'] ?? ''),
            'penandatangan_jabatan' => trim($_POST['penandatangan_jabatan'] ?? ''),
            'penandatangan_nip' => trim($_POST['penandatangan_nip'] ?? ''),
            'kota_sk' => trim($_POST['kota_sk'] ?? 'Palu'),
            'file_kop' => $file_kop,
            'file_footer' => $file_footer,
            'menimbang' => trim($_POST['menimbang'] ?? ''),
            'mengingat' => trim($_POST['mengingat'] ?? ''),
            'is_active' => $isActive,
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ], 'id = ?', [$id]);

        self::syncAllActiveGroupsToPegawai();

        Response::withSuccess(url('kelola-pegawai/penugasan'), 'Grup penugasan berhasil diperbarui.');
    }

    /**
     * Cetak Dokumen SK Penugasan Grup (Kop, Badan SK, Lampiran Anggota, Tanda Tangan)
     */
    public static function cetakSkGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        // Ambil seluruh anggota pegawai yang ditugaskan dalam grup ini (respects jenjang & personal restriction)
        $skParams = [$id];
        $skUnitCond = Auth::unitSqlCondition('mut.nama', $skParams) . ' AND (' . Auth::personalPegawaiSqlCondition('pp.pegawai_id', $skParams) . ')';
        $penugasan = $db->findAll("
            SELECT pp.*, 
                   p.nama AS nama_pegawai, p.niy, p.nik, p.gelar, p.foto,
                   mut.nama AS nama_unit,
                   mj.nama AS nama_jabatan
            FROM pegawai_penugasan pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
            LEFT JOIN master_jabatan mj ON pp.jabatan_id = mj.id
            WHERE pp.grup_id = ? AND ({$skUnitCond})
            ORDER BY mut.nama ASC, mj.nama ASC, p.nama ASC
        ", $skParams);

        // Ambil data rincian tugas mengajar guru (mapel, kelas, JP)
        $teachingRows = $db->findAll("
            SELECT * FROM pegawai_penugasan_mengajar 
            WHERE grup_id = ? 
            ORDER BY nama_kelas ASC, mata_pelajaran ASC
        ", [$id]);

        $tugasMengajarMap = [];
        foreach ($teachingRows as $tr) {
            $tugasMengajarMap[$tr['penugasan_id']][] = $tr;
        }

        // Ambil pengaturan sistem untuk identitas kop surat
        $settingsRows = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
        $settings = [];
        foreach ($settingsRows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $pageTitle = 'Cetak SK Penugasan - ' . ($grup['nama_grup'] ?? 'Grup Penugasan');

        include MODULES_PATH . '/kelola-pegawai/views/penugasan/cetak_sk.php';
    }

    /**
     * Update Cepat Metadata SK & Penandatangan (AJAX / POST dari halaman Cetak SK)
     */
    public static function updateSkMeta(string $id): void
    {
        if (!CSRF::validate()) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
                Response::json(['success' => false, 'message' => 'Token CSRF tidak valid.'], 400);
                return;
            }
            Response::withError(url('kelola-pegawai/penugasan/grup/' . $id . '/cetak'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $grup = $db->find("SELECT * FROM penugasan_grup WHERE id = ?", [$id]);
        if (!$grup) {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
                Response::json(['success' => false, 'message' => 'Grup penugasan tidak ditemukan.'], 404);
                return;
            }
            Response::withError(url('kelola-pegawai/penugasan'), 'Grup penugasan tidak ditemukan.');
            return;
        }

        // Upload Berkas Kop Surat jika ada
        $file_kop = $grup['file_kop'];
        if (!empty($_POST['hapus_file_kop']) && $_POST['hapus_file_kop'] == '1') {
            if ($file_kop && file_exists(BASE_PATH . $file_kop)) @unlink(BASE_PATH . $file_kop);
            $file_kop = null;
        }
        if (isset($_FILES['file_kop']) && $_FILES['file_kop']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/kop/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_kop']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $fileName = 'KOP_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_kop']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_kop && file_exists(BASE_PATH . $file_kop)) @unlink(BASE_PATH . $file_kop);
                    $file_kop = '/public/uploads/kop/' . $fileName;
                }
            }
        }

        // Upload Berkas Footer Surat jika ada
        $file_footer = $grup['file_footer'] ?? null;
        if (!empty($_POST['hapus_file_footer']) && $_POST['hapus_file_footer'] == '1') {
            if ($file_footer && file_exists(BASE_PATH . $file_footer)) @unlink(BASE_PATH . $file_footer);
            $file_footer = null;
        }
        if (isset($_FILES['file_footer']) && $_FILES['file_footer']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/footer/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_footer']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['png', 'jpg', 'jpeg', 'svg', 'webp'])) {
                $fileName = 'FOOTER_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_footer']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_footer && file_exists(BASE_PATH . $file_footer)) @unlink(BASE_PATH . $file_footer);
                    $file_footer = '/public/uploads/footer/' . $fileName;
                }
            }
        }

        $db->update('penugasan_grup', [
            'no_sk' => trim($_POST['no_sk'] ?? ($grup['no_sk'] ?? '')),
            'tanggal_sk' => !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : $grup['tanggal_sk'],
            'penandatangan_nama' => trim($_POST['penandatangan_nama'] ?? ''),
            'penandatangan_jabatan' => trim($_POST['penandatangan_jabatan'] ?? ''),
            'penandatangan_nip' => trim($_POST['penandatangan_nip'] ?? ''),
            'kota_sk' => trim($_POST['kota_sk'] ?? 'Palu'),
            'file_kop' => $file_kop,
            'file_footer' => $file_footer,
            'menimbang' => trim($_POST['menimbang'] ?? ''),
            'mengingat' => trim($_POST['mengingat'] ?? ''),
        ], 'id = ?', [$id]);

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
            Response::json(['success' => true, 'message' => 'Pengaturan SK, kop, dan footer berhasil disimpan.']);
            return;
        }

        Response::withSuccess(url('kelola-pegawai/penugasan/grup/' . $id . '/cetak'), 'Pengaturan SK berhasil diperbarui.');
    }

    public static function toggleAktifGrup(string $id): void
    {
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan'), 'Token tidak valid.'); return; }

        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        $newStatus = $grup['is_active'] ? 0 : 1;
        $db->update('penugasan_grup', ['is_active' => $newStatus], 'id = ?', [$id]);

        self::syncAllActiveGroupsToPegawai();

        $msg = $newStatus 
            ? "Grup '{$grup['nama_grup']}' berhasil diaktifkan! Grup ini kini aktif bersama grup unit lainnya."
            : "Grup '{$grup['nama_grup']}' berhasil dinonaktifkan.";
        Response::withSuccess(url('kelola-pegawai/penugasan'), $msg);
    }

    public static function setAktifGrup(string $id): void
    {
        self::toggleAktifGrup($id);
    }

    public static function ensurePenugasanMengajarTable(): void
    {
        if (self::$penugasanTableChecked) {
            return;
        }
        $stampFile = BASE_PATH . '/storage/logs/.schema_penugasan_mengajar_v3.stamp';
        if (file_exists($stampFile)) {
            self::$penugasanTableChecked = true;
            return;
        }

        $db = Database::getInstance();
        $db->getConnection()->exec("
            CREATE TABLE IF NOT EXISTS `pegawai_penugasan_mengajar` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `penugasan_id` INT NOT NULL,
                `grup_id` INT DEFAULT NULL,
                `pegawai_id` BIGINT UNSIGNED NOT NULL,
                `mata_pelajaran` VARCHAR(150) NOT NULL,
                `kelas_id` BIGINT UNSIGNED DEFAULT NULL,
                `nama_kelas` VARCHAR(100) NOT NULL,
                `jumlah_jp` INT NOT NULL DEFAULT 2,
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX (`penugasan_id`),
                INDEX (`grup_id`),
                INDEX (`pegawai_id`),
                INDEX (`mata_pelajaran`),
                INDEX (`nama_kelas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        try {
            $cols = $db->findAll("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'is_guru'");
            if (empty($cols)) {
                $db->getConnection()->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `is_guru` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`");
            }
            $colsJp = $db->findAll("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'total_jp'");
            if (empty($colsJp)) {
                $db->getConnection()->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `total_jp` INT NOT NULL DEFAULT 0 AFTER `is_guru`");
            }
            $colsSummary = $db->findAll("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'mapel_ajar_summary'");
            if (empty($colsSummary)) {
                $db->getConnection()->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `mapel_ajar_summary` TEXT DEFAULT NULL AFTER `total_jp`");
            }
            $colsWali = $db->findAll("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'wali_kelas_nama'");
            if (empty($colsWali)) {
                $db->getConnection()->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `wali_kelas_nama` VARCHAR(100) DEFAULT NULL AFTER `jabatan_id`");
            }
            $colsAtasan = $db->findAll("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'atasan_pegawai_id'");
            if (empty($colsAtasan)) {
                $db->getConnection()->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `atasan_pegawai_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `jabatan_id`, ADD INDEX `idx_penugasan_atasan` (`atasan_pegawai_id`)");
            }
        } catch (Exception $e) {
            // Silently continue if column already exists
        }

        if (!is_dir(dirname($stampFile))) {
            @mkdir(dirname($stampFile), 0755, true);
        }
        @file_put_contents($stampFile, (string)time());
        self::$penugasanTableChecked = true;
    }

    public static function getMasterMataPelajaran(?string $unit = null): array
    {
        $db = Database::getInstance();
        self::ensurePenugasanMengajarTable();
        if (class_exists('SettingsController')) {
            SettingsController::ensureMasterPembelajaranTable();
        }

        try {
            $where = "is_active = 1";
            $params = [];
            if ($unit && $unit !== 'Semua Unit' && $unit !== 'semua' && $unit !== 'Yayasan') {
                $where .= " AND (unit = ? OR unit = 'Semua Unit')";
                $params[] = $unit;
            } elseif (Auth::isJenjangRestricted()) {
                $mpCond = Auth::unitSqlCondition('unit', $params);
                $where .= " AND (({$mpCond}) OR UPPER(TRIM(unit)) IN ('SEMUA UNIT', 'SEMUA', ''))";
            }
            $rows = $db->findAll("SELECT * FROM master_mata_pelajaran WHERE {$where} ORDER BY urutan ASC, nama_mapel ASC", $params);
            if (!empty($rows)) {
                return $rows;
            }
        } catch (Exception $e) {}

        // Fallback default list
        $defaults = [
            'Al-Qur\'an Hadits', 'Aqidah Akhlak', 'Fiqih', 'Sejarah Kebudayaan Islam (SKI)',
            'Bahasa Arab', 'Tahfidz Al-Qur\'an', 'Pendidikan Agama Islam & Budi Pekerti',
            'Pendidikan Pancasila & Kewarganegaraan (PPKn)', 'Bahasa Indonesia', 'Bahasa Inggris',
            'Matematika', 'Ilmu Pengetahuan Alam (IPA)', 'Ilmu Pengetahuan Sosial (IPS)',
            'Biologi', 'Fisika', 'Kimia', 'Ekonomi', 'Geografi', 'Sosiologi', 'Sejarah',
            'Informatika / TIK', 'Pendidikan Jasmani, Olahraga, & Kesehatan (PJOK)',
            'Seni Budaya & Prakarya (SBdP)', 'Prakarya & Kewirausahaan', 'Bimbingan Konseling (BK)',
            'Tematik / Guru Kelas', 'Muatan Lokal / Bahasa Daerah'
        ];
        return array_map(fn($m) => ['id' => null, 'kode_mapel' => '', 'nama_mapel' => $m, 'unit' => 'Semua Unit', 'kelompok' => 'Umum'], $defaults);
    }

    /**
     * Ambil seluruh daftar kelas yang ada dari data siswa riil dan master kelas,
     * dikelompokkan dengan unit/jenjang masing-masing (SD, SMP, SMA, PAUD)
     */
    public static function getKelasListWithUnit(): array
    {
        $db = Database::getInstance();
        $list = [];
        $addedNames = [];

        // 1. Ambil dari master kelas jika ada
        try {
            $masterKelas = $db->findAll("SELECT id, nama_kelas, tahun_akademik_id FROM kelas WHERE is_active = 1 ORDER BY nama_kelas ASC");
            foreach ($masterKelas as $mk) {
                $nama = trim($mk['nama_kelas']);
                if ($nama && !isset($addedNames[strtolower($nama)])) {
                    $unit = self::detectUnitFromKelasName($nama);
                    $list[] = [
                        'id' => $mk['id'],
                        'nama_kelas' => $nama,
                        'unit' => $unit,
                        'label' => $nama
                    ];
                    $addedNames[strtolower($nama)] = true;
                }
            }
        } catch (Exception $e) {}

        // 2. Ambil dari data siswa yang memiliki penempatan kelas
        try {
            $siswaKelas = $db->findAll("
                SELECT DISTINCT jenjang, kelas 
                FROM siswa 
                WHERE kelas IS NOT NULL AND kelas != '' 
                ORDER BY jenjang ASC, kelas ASC
            ");
            foreach ($siswaKelas as $sk) {
                $rawKelas = trim($sk['kelas']);
                if (!$rawKelas) continue;

                $formattedNama = (stripos($rawKelas, 'kelas') === false && stripos($rawKelas, 'tk') === false && stripos($rawKelas, 'paud') === false && stripos($rawKelas, 'kb') === false)
                    ? 'Kelas ' . $rawKelas 
                    : $rawKelas;

                $jenjang = strtoupper(trim($sk['jenjang'] ?? ''));
                $unit = !empty($jenjang) ? $jenjang : self::detectUnitFromKelasName($formattedNama);

                if (!isset($addedNames[strtolower($formattedNama)])) {
                    $list[] = [
                        'id' => null,
                        'nama_kelas' => $formattedNama,
                        'unit' => $unit,
                        'label' => $formattedNama
                    ];
                    $addedNames[strtolower($formattedNama)] = true;
                }
            }
        } catch (Exception $e) {}

        // 3. Fallback jika data kelas dan siswa masih kosong
        if (empty($list)) {
            $defaults = [
                ['PAUD A', 'PAUD'], ['PAUD B', 'PAUD'], ['TK A', 'PAUD'], ['TK B', 'PAUD'],
                ['Kelas 1A', 'SD'], ['Kelas 1B', 'SD'], ['Kelas 2A', 'SD'], ['Kelas 2B', 'SD'],
                ['Kelas 3A', 'SD'], ['Kelas 3B', 'SD'], ['Kelas 4A', 'SD'], ['Kelas 4B', 'SD'],
                ['Kelas 5A', 'SD'], ['Kelas 5B', 'SD'], ['Kelas 6A', 'SD'], ['Kelas 6B', 'SD'],
                ['Kelas 7A', 'SMP'], ['Kelas 7B', 'SMP'], ['Kelas 7C', 'SMP'],
                ['Kelas 8A', 'SMP'], ['Kelas 8B', 'SMP'], ['Kelas 8C', 'SMP'],
                ['Kelas 9A', 'SMP'], ['Kelas 9B', 'SMP'], ['Kelas 9C', 'SMP'],
                ['Kelas 10 IPA', 'SMA'], ['Kelas 10 IPS', 'SMA'],
                ['Kelas 11 IPA', 'SMA'], ['Kelas 11 IPS', 'SMA'],
                ['Kelas 12 IPA', 'SMA'], ['Kelas 12 IPS', 'SMA']
            ];
            foreach ($defaults as $def) {
                $list[] = [
                    'id' => null,
                    'nama_kelas' => $def[0],
                    'unit' => $def[1],
                    'label' => $def[0]
                ];
            }
        }

        // Urutkan berdasarkan unit dan nama kelas
        usort($list, function($a, $b) {
            $unitOrder = ['PAUD' => 1, 'TK' => 1, 'SD' => 2, 'SMP' => 3, 'SMA' => 4];
            $uA = $unitOrder[$a['unit']] ?? 9;
            $uB = $unitOrder[$b['unit']] ?? 9;
            if ($uA !== $uB) return $uA - $uB;
            return strnatcasecmp($a['nama_kelas'], $b['nama_kelas']);
        });

        if (Auth::isJenjangRestricted()) {
            $list = array_values(array_filter($list, static function ($item) {
                $u = strtoupper(trim((string)($item['unit'] ?? '')));
                return $u === '' || $u === 'SEMUA UNIT' || Auth::canAccessJenjang($u);
            }));
        }

        return $list;
    }

    private static function detectUnitFromKelasName(string $namaKelas): string
    {
        $upper = strtoupper($namaKelas);
        if (strpos($upper, 'TK') !== false || strpos($upper, 'PAUD') !== false || strpos($upper, 'KB') !== false || strpos($upper, 'RA') !== false) {
            return 'PAUD';
        }
        if (preg_match('/\b(10|11|12|X|XI|XII|MIPA|IPS)\b/i', $namaKelas)) {
            return 'SMA';
        }
        if (preg_match('/\b(7|8|9|VII|VIII|IX)\b/i', $namaKelas)) {
            return 'SMP';
        }
        if (preg_match('/\b(1|2|3|4|5|6|I|II|III|IV|V|VI)\b/i', $namaKelas)) {
            return 'SD';
        }
        return 'Semua Unit';
    }

    /**
     * Helper: Ambil seluruh rincian beban tugas mengajar guru (Mapel, Kelas, JP) dari grup penugasan aktif
     * Siap digunakan oleh Jurnal Mengajar Guru & Administrasi Perangkat Pembelajaran
     */
    public static function getGuruTugasMengajar(int $pegawaiId, ?int $grupId = null): array
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        
        if ($grupId) {
            return $db->findAll("
                SELECT ppm.*, pp.no_sk, pp.tmt_mulai, pg.nama_grup, pg.semester
                FROM pegawai_penugasan_mengajar ppm
                JOIN pegawai_penugasan pp ON ppm.penugasan_id = pp.id
                JOIN penugasan_grup pg ON ppm.grup_id = pg.id
                WHERE ppm.pegawai_id = ? AND ppm.grup_id = ? AND pp.status = 'Aktif'
                ORDER BY ppm.nama_kelas ASC, ppm.mata_pelajaran ASC
            ", [$pegawaiId, $grupId]);
        }
        
        return $db->findAll("
            SELECT ppm.*, pp.no_sk, pp.tmt_mulai, pg.nama_grup, pg.semester
            FROM pegawai_penugasan_mengajar ppm
            JOIN pegawai_penugasan pp ON ppm.penugasan_id = pp.id
            JOIN penugasan_grup pg ON ppm.grup_id = pg.id
            WHERE ppm.pegawai_id = ? AND pg.is_active = 1 AND pp.status = 'Aktif'
            ORDER BY pg.nama_grup ASC, ppm.nama_kelas ASC, ppm.mata_pelajaran ASC
        ", [$pegawaiId]);
    }

    public static function salinGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan'), 'Token tidak valid.'); return; }

        $db = Database::getInstance();
        $sourceGrup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$sourceGrup) return;

        $namaBaru = trim($_POST['nama_grup_baru'] ?? ('Salinan ' . $sourceGrup['nama_grup']));

        // Buat grup baru (default tidak aktif)
        $newGrupId = $db->insert('penugasan_grup', [
            'nama_grup' => $namaBaru,
            'unit' => self::resolveSubmittedGrupUnit($sourceGrup['unit'] ?? null),
            'semester' => $sourceGrup['semester'],
            'no_sk' => $sourceGrup['no_sk'],
            'tanggal_sk' => $sourceGrup['tanggal_sk'],
            'tmt_mulai' => $sourceGrup['tmt_mulai'],
            'tst_selesai' => $sourceGrup['tst_selesai'],
            'penandatangan_nama' => $sourceGrup['penandatangan_nama'] ?? null,
            'penandatangan_jabatan' => $sourceGrup['penandatangan_jabatan'] ?? null,
            'penandatangan_nip' => $sourceGrup['penandatangan_nip'] ?? null,
            'kota_sk' => $sourceGrup['kota_sk'] ?? 'Palu',
            'file_kop' => $sourceGrup['file_kop'] ?? null,
            'file_footer' => $sourceGrup['file_footer'] ?? null,
            'menimbang' => $sourceGrup['menimbang'] ?? null,
            'mengingat' => $sourceGrup['mengingat'] ?? null,
            'is_active' => 0,
            'keterangan' => 'Disalin dari ' . $sourceGrup['nama_grup']
        ]);

        // Salin data pegawai_penugasan (sesuai jenjang user bila dibatasi)
        $sgParams = [$id];
        $sgUnitCond = Auth::unitSqlCondition('mut.nama', $sgParams);
        $oldItems = $db->findAll(
            "SELECT pp.* FROM pegawai_penugasan pp
             LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
             WHERE pp.grup_id = ? AND ({$sgUnitCond})",
            $sgParams
        );
        foreach ($oldItems as $item) {
            $insertedPenugasanId = $db->insert('pegawai_penugasan', [
                'grup_id' => $newGrupId,
                'pegawai_id' => $item['pegawai_id'],
                'no_sk' => $item['no_sk'],
                'tanggal_sk' => $item['tanggal_sk'],
                'unit_tugas_id' => $item['unit_tugas_id'],
                'jabatan_id' => $item['jabatan_id'],
                'wali_kelas_nama' => $item['wali_kelas_nama'] ?? null,
                'tmt_mulai' => $item['tmt_mulai'],
                'tst_selesai' => $item['tst_selesai'],
                'file_sk' => $item['file_sk'],
                'status' => $item['status'],
                'is_guru' => $item['is_guru'] ?? 0,
                'total_jp' => $item['total_jp'] ?? 0,
                'mapel_ajar_summary' => $item['mapel_ajar_summary'] ?? null,
                'keterangan' => $item['keterangan']
            ]);

            // Salin rincian tugas mengajar
            $oldTeaching = $db->findAll("SELECT * FROM pegawai_penugasan_mengajar WHERE penugasan_id = ?", [$item['id']]);
            foreach ($oldTeaching as $ot) {
                $db->insert('pegawai_penugasan_mengajar', [
                    'penugasan_id' => $insertedPenugasanId,
                    'grup_id' => $newGrupId,
                    'pegawai_id' => $ot['pegawai_id'],
                    'mata_pelajaran' => $ot['mata_pelajaran'],
                    'kelas_id' => $ot['kelas_id'] ?? null,
                    'nama_kelas' => $ot['nama_kelas'],
                    'jumlah_jp' => $ot['jumlah_jp'],
                    'keterangan' => $ot['keterangan'] ?? null
                ]);
            }

            self::syncPenugasanToKarir((int)$insertedPenugasanId);
        }

        Response::withSuccess(url('kelola-pegawai/penugasan/grup/' . $newGrupId), "Grup baru '{$namaBaru}' berhasil dibuat dengan " . count($oldItems) . " penugasan tersalin.");
    }

    public static function deleteGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan'), 'Token tidak valid.'); return; }

        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;
        if ($grup) {
            // Hapus file SK penugasan di grup ini
            $items = $db->findAll("SELECT file_sk FROM pegawai_penugasan WHERE grup_id = ?", [$id]);
            foreach ($items as $item) {
                if ($item['file_sk'] && file_exists(BASE_PATH . $item['file_sk'])) {
                    @unlink(BASE_PATH . $item['file_sk']);
                }
            }

            $db->query("DELETE FROM pegawai_karir WHERE penugasan_id IN (SELECT id FROM pegawai_penugasan WHERE grup_id = ?) AND is_otomatis = 1", [$id]);
            $db->query("DELETE FROM pegawai_penugasan_mengajar WHERE grup_id = ?", [$id]);
            $db->delete('pegawai_penugasan', 'grup_id = ?', [$id]);
            $db->delete('penugasan_grup', 'id = ?', [$id]);

            // Jika yang dihapus grup aktif, sinkronkan ulang seluruh grup aktif yang tersisa
            if ($grup['is_active']) {
                self::syncAllActiveGroupsToPegawai();
            }
        }

        Response::withSuccess(url('kelola-pegawai/penugasan'), 'Grup penugasan dan seluruh anggotanya berhasil dihapus.');
    }

    // =========================================================================
    // ANGGOTA PENUGASAN PEGAWAI DALAM GRUP
    // =========================================================================

    /**
     * Detail Anggota Penugasan dalam Grup
     */
    public static function detailGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        $search = trim($_GET['search'] ?? '');
        $filterUnit = trim($_GET['unit_tugas'] ?? '');

        $where = "pp.grup_id = ?";
        $params = [$id];
        $dgUnitCond = Auth::unitSqlCondition('mut.nama', $params);
        if ($dgUnitCond !== '1=1') {
            $where .= " AND ({$dgUnitCond})";
        }
        $dgPersonalCond = Auth::personalPegawaiSqlCondition('pp.pegawai_id', $params);
        if ($dgPersonalCond !== '1=1') {
            $where .= " AND ({$dgPersonalCond})";
        }

        if ($search) {
            $where .= " AND (p.nama LIKE ? OR p.niy LIKE ? OR pp.no_sk LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($filterUnit) {
            $where .= " AND pp.unit_tugas_id = ?";
            $params[] = $filterUnit;
        }

        $sql = "
            SELECT pp.*, p.nama as nama_pegawai, p.niy, p.foto, p.gelar,
                   mut.nama as nama_unit, mj.nama as nama_jabatan,
                   atasan.nama as nama_atasan, atasan.gelar as gelar_atasan
            FROM pegawai_penugasan pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
            LEFT JOIN master_jabatan mj ON pp.jabatan_id = mj.id
            LEFT JOIN pegawai atasan ON pp.atasan_pegawai_id = atasan.id
            WHERE {$where}
            ORDER BY mut.nama ASC, mj.nama ASC, p.nama ASC
        ";
        $penugasan = $db->findAll($sql, $params);
        $unitTugasList = self::filteredUnitTugasRows($db);
        $agParams = [$id];
        $agCond = Auth::penugasanGrupUnitSqlCondition('pg', $agParams);
        $allGroups = $db->findAll("SELECT pg.id, pg.nama_grup FROM penugasan_grup pg WHERE pg.id != ? AND ({$agCond}) ORDER BY pg.created_at DESC", $agParams);

        // Ambil data rincian tugas mengajar guru (mapel, kelas, JP)
        $teachingRows = $db->findAll("
            SELECT * FROM pegawai_penugasan_mengajar 
            WHERE grup_id = ? 
            ORDER BY nama_kelas ASC, mata_pelajaran ASC
        ", [$id]);

        $tugasMengajarMap = [];
        foreach ($teachingRows as $tr) {
            $tugasMengajarMap[$tr['penugasan_id']][] = $tr;
        }

        $pageTitle = 'Penugasan: ' . $grup['nama_grup'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Grup Penugasan', 'url' => url('kelola-pegawai/penugasan')],
            ['label' => $grup['nama_grup']]
        ];

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/penugasan/detail_grup.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function createPenugasanGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        $pageTitle = 'Tambah Anggota Penugasan';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Grup Penugasan', 'url' => url('kelola-pegawai/penugasan')],
            ['label' => $grup['nama_grup'], 'url' => url('kelola-pegawai/penugasan/grup/' . $id)],
            ['label' => 'Tambah Anggota']
        ];

        $pegawaiList = self::filteredActivePegawai($db);
        $unitTugasList = self::filteredUnitTugasRows($db);
        $jabatanList = $db->findAll("SELECT * FROM master_jabatan ORDER BY nama ASC");

        $kelasListWithUnit = self::getKelasListWithUnit();
        $masterMapel = self::getMasterMataPelajaran();

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/penugasan/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Parsing daftar beban mengajar guru (mapel, kelas, JP, dan ringkasan) dari input penugasan
     */
    private static function parsePenugasanTeachingItems(array $input): array
    {
        $isGuru = !empty($input['is_guru']) ? 1 : 0;
        $mapelNames = $input['mapel_nama'] ?? [];
        $mapelKelas = $input['mapel_kelas'] ?? [];
        $mapelJp = $input['mapel_jp'] ?? [];
        $mapelKet = $input['mapel_keterangan'] ?? [];

        $teachingItems = [];
        $totalJp = 0;
        $summaryParts = [];

        if ($isGuru && is_array($mapelNames)) {
            foreach ($mapelNames as $idx => $mName) {
                $mName = trim((string)$mName);
                $rawKelas = $mapelKelas[$idx] ?? [];
                $classList = is_array($rawKelas) ? $rawKelas : (!empty($rawKelas) ? explode(',', (string)$rawKelas) : []);
                $classList = array_values(array_filter(array_map('trim', $classList)));
                $mJp = max(1, intval($mapelJp[$idx] ?? 2));
                $mKeterangan = trim((string)($mapelKet[$idx] ?? ''));

                if ($mName !== '' && !empty($classList)) {
                    foreach ($classList as $kName) {
                        $teachingItems[] = [
                            'mata_pelajaran' => $mName,
                            'nama_kelas' => $kName,
                            'jumlah_jp' => $mJp,
                            'keterangan' => $mKeterangan
                        ];
                        $totalJp += $mJp;
                    }
                    $joinedClasses = implode(', ', $classList);
                    $subTotalJp = $mJp * count($classList);
                    $summaryParts[] = "{$mName} ({$joinedClasses}: {$subTotalJp} JP)";
                }
            }
        }

        if (empty($teachingItems)) {
            return [
                'is_guru' => 0,
                'total_jp' => 0,
                'mapel_summary' => null,
                'teaching_items' => []
            ];
        }

        return [
            'is_guru' => 1,
            'total_jp' => $totalJp,
            'mapel_summary' => implode(', ', $summaryParts),
            'teaching_items' => $teachingItems
        ];
    }

    public static function storePenugasanGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan/grup/' . $id), 'Token tidak valid.'); return; }

        $db = Database::getInstance();
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, $id);
        if (!$grup) return;

        // Normalisasi payload: mendukung multi-entry (items[]) maupun single legacy POST
        $rawItems = [];
        if (isset($_POST['items']) && is_array($_POST['items'])) {
            $rawItems = array_values($_POST['items']);
        } elseif (isset($_POST['pegawai_id']) || isset($_POST['unit_tugas_id']) || isset($_POST['jabatan_id'])) {
            $rawItems[] = [
                'pegawai_id' => $_POST['pegawai_id'] ?? '',
                'unit_tugas_id' => $_POST['unit_tugas_id'] ?? '',
                'jabatan_id' => $_POST['jabatan_id'] ?? '',
                'atasan_pegawai_id' => $_POST['atasan_pegawai_id'] ?? '',
                'wali_kelas_nama' => $_POST['wali_kelas_nama'] ?? '',
                'is_guru' => $_POST['is_guru'] ?? 0,
                'mapel_nama' => $_POST['mapel_nama'] ?? [],
                'mapel_kelas' => $_POST['mapel_kelas'] ?? [],
                'mapel_jp' => $_POST['mapel_jp'] ?? [],
                'mapel_keterangan' => $_POST['mapel_keterangan'] ?? []
            ];
        }

        if (empty($rawItems)) {
            Response::backWithErrors(['items' => 'Minimal 1 anggota penugasan harus diisi.'], $_POST);
            return;
        }

        // Validasi all-or-nothing sebelum menulis ke database
        $errors = [];
        $validatedItems = [];
        $isBatch = count($rawItems) > 1;
        $seenTriples = [];

        foreach ($rawItems as $idx => $item) {
            if (!is_array($item)) {
                $errors["items_{$idx}"] = 'Format data anggota #' . ($idx + 1) . ' tidak valid.';
                continue;
            }

            $prefix = $isBatch ? ('Anggota #' . ($idx + 1) . ': ') : '';
            $pegawaiId = (int)($item['pegawai_id'] ?? 0);
            $unitTugasId = (int)($item['unit_tugas_id'] ?? 0);
            $jabatanId = (int)($item['jabatan_id'] ?? 0);

            if ($pegawaiId <= 0) {
                $errors["items_{$idx}_pegawai"] = $prefix . 'Pegawai wajib dipilih.';
            }
            if ($unitTugasId <= 0) {
                $errors["items_{$idx}_unit"] = $prefix . 'Unit Tugas wajib dipilih.';
            } elseif (!self::canAccessUnitTugasId($db, $unitTugasId)) {
                Response::withError(url('kelola-pegawai/penugasan/grup/' . $id), 'Anda tidak memiliki akses menambahkan penugasan untuk unit lain.');
                return;
            }
            if ($jabatanId <= 0) {
                $errors["items_{$idx}_jabatan"] = $prefix . 'Jabatan wajib dipilih.';
            }

            if ($pegawaiId > 0 && $unitTugasId > 0 && $jabatanId > 0) {
                $tripleKey = "{$pegawaiId}|{$unitTugasId}|{$jabatanId}";
                if (isset($seenTriples[$tripleKey])) {
                    $errors["items_{$idx}_dup"] = $prefix . 'Kombinasi Pegawai, Unit Tugas, dan Jabatan duplikat pada daftar.';
                } else {
                    $seenTriples[$tripleKey] = true;
                    $atasanPegId = !empty($item['atasan_pegawai_id']) ? (int)$item['atasan_pegawai_id'] : null;
                    if ($atasanPegId && $atasanPegId === $pegawaiId) {
                        $atasanPegId = null;
                    }
                    $validatedItems[] = [
                        'pegawai_id' => $pegawaiId,
                        'unit_tugas_id' => $unitTugasId,
                        'jabatan_id' => $jabatanId,
                        'atasan_pegawai_id' => $atasanPegId,
                        'wali_kelas_nama' => trim((string)($item['wali_kelas_nama'] ?? '')),
                        'teaching' => self::parsePenugasanTeachingItems($item)
                    ];
                }
            }
        }

        if (!empty($errors)) {
            Response::backWithErrors($errors, $_POST);
            return;
        }

        // Upload SK jika ada (diterapkan ke seluruh item batch)
        $file_sk = null;
        if (isset($_FILES['file_sk']) && $_FILES['file_sk']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/sk/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sk']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SK_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sk']['tmp_name'], $uploadDir . $fileName)) {
                    $file_sk = '/public/uploads/sk/' . $fileName;
                }
            }
        }

        $no_sk = trim((string)($_POST['no_sk'] ?? ($grup['no_sk'] ?? '')));
        $tanggal_sk = !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : ($grup['tanggal_sk'] ?? date('Y-m-d'));
        $tmt_mulai = !empty($_POST['tmt_mulai']) ? $_POST['tmt_mulai'] : ($grup['tmt_mulai'] ?? date('Y-m-d'));
        $tst_selesai = !empty($_POST['tst_selesai']) ? $_POST['tst_selesai'] : ($grup['tst_selesai'] ?? null);
        $status = $_POST['status'] ?? 'Aktif';
        $keterangan = trim((string)($_POST['keterangan'] ?? ''));

        $savedCount = 0;
        try {
            $db->beginTransaction();

            foreach ($validatedItems as $vItem) {
                $teaching = $vItem['teaching'];
                $waliKelasNama = $vItem['wali_kelas_nama'];

                $newPenugasanId = $db->insert('pegawai_penugasan', [
                    'grup_id' => $id,
                    'pegawai_id' => $vItem['pegawai_id'],
                    'no_sk' => $no_sk,
                    'tanggal_sk' => $tanggal_sk,
                    'unit_tugas_id' => $vItem['unit_tugas_id'],
                    'jabatan_id' => $vItem['jabatan_id'],
                    'atasan_pegawai_id' => $vItem['atasan_pegawai_id'] ?? null,
                    'wali_kelas_nama' => $waliKelasNama !== '' ? $waliKelasNama : null,
                    'tmt_mulai' => $tmt_mulai,
                    'tst_selesai' => $tst_selesai,
                    'file_sk' => $file_sk,
                    'status' => $status,
                    'is_guru' => $teaching['is_guru'],
                    'total_jp' => $teaching['total_jp'],
                    'mapel_ajar_summary' => $teaching['mapel_summary'],
                    'keterangan' => $keterangan
                ]);

                // Simpan baris detail tugas mengajar
                foreach ($teaching['teaching_items'] as $ti) {
                    $db->insert('pegawai_penugasan_mengajar', [
                        'penugasan_id' => $newPenugasanId,
                        'grup_id' => $id,
                        'pegawai_id' => $vItem['pegawai_id'],
                        'mata_pelajaran' => $ti['mata_pelajaran'],
                        'nama_kelas' => $ti['nama_kelas'],
                        'jumlah_jp' => $ti['jumlah_jp'],
                        'keterangan' => $ti['keterangan']
                    ]);
                }

                // Sinkronisasi otomatis ke riwayat karir pegawai
                self::syncPenugasanToKarir((int)$newPenugasanId);
                $savedCount++;
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->getConnection()->inTransaction()) {
                $db->rollback();
            }
            if ($file_sk && defined('BASE_PATH') && file_exists(BASE_PATH . $file_sk)) {
                @unlink(BASE_PATH . $file_sk);
            }
            error_log('Batch storePenugasanGrup error: ' . $e->getMessage());
            Response::backWithErrors(['store' => 'Gagal menyimpan data penugasan: ' . $e->getMessage()], $_POST);
            return;
        }

        // Jika grup ini sedang aktif, sinkronkan ke pegawai sekali untuk seluruh batch
        if (!empty($grup['is_active'])) {
            self::syncAllActiveGroupsToPegawai();
        }

        $successMsg = $savedCount === 1
            ? 'Pegawai berhasil ditambahkan ke dalam grup penugasan.'
            : "{$savedCount} pegawai berhasil ditambahkan sekaligus ke dalam grup penugasan.";
        Response::withSuccess(url('kelola-pegawai/penugasan/grup/' . $id), $successMsg);
    }

    public static function editPenugasanGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        $penugasan = $db->find("SELECT * FROM pegawai_penugasan WHERE id = ?", [$id]);
        if (!$penugasan) {
            Response::withError(url('kelola-pegawai/penugasan'), 'Penugasan tidak ditemukan.');
            return;
        }

        $grupId = $penugasan['grup_id'];
        $grup = self::findAccessiblePenugasanGrupOrRedirect($db, (string)$grupId);
        if (!$grup) return;
        if (!self::canAccessUnitTugasId($db, (int)$penugasan['unit_tugas_id'])) {
            Response::withError(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Anda tidak memiliki akses mengedit penugasan unit lain.');
            return;
        }

        $pageTitle = 'Edit Penugasan Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Grup Penugasan', 'url' => url('kelola-pegawai/penugasan')],
            ['label' => $grup['nama_grup'] ?? 'Detail Grup', 'url' => url('kelola-pegawai/penugasan/grup/' . $grupId)],
            ['label' => 'Edit']
        ];

        $pegawaiList = self::filteredActivePegawai($db);
        $unitTugasList = self::filteredUnitTugasRows($db);
        $jabatanList = $db->findAll("SELECT * FROM master_jabatan ORDER BY nama ASC");

        $kelasListWithUnit = self::getKelasListWithUnit();
        $masterMapel = self::getMasterMataPelajaran();

        $rawTugasMengajar = $db->findAll("SELECT * FROM pegawai_penugasan_mengajar WHERE penugasan_id = ? ORDER BY id ASC", [$id]);
        $tugasMengajar = [];
        foreach ($rawTugasMengajar as $tm) {
            $k = $tm['mata_pelajaran'] . '___' . $tm['jumlah_jp'] . '___' . ($tm['keterangan'] ?? '');
            if (!isset($tugasMengajar[$k])) {
                $tugasMengajar[$k] = [
                    'mata_pelajaran' => $tm['mata_pelajaran'],
                    'nama_kelas' => [$tm['nama_kelas']],
                    'jumlah_jp' => (int)$tm['jumlah_jp'],
                    'keterangan' => $tm['keterangan'] ?? ''
                ];
            } else {
                $tugasMengajar[$k]['nama_kelas'][] = $tm['nama_kelas'];
            }
        }
        $tugasMengajar = array_values($tugasMengajar);

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/penugasan/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    public static function updatePenugasanGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        $penugasan = $db->find("SELECT * FROM pegawai_penugasan WHERE id = ?", [$id]);
        if (!$penugasan) {
            Response::withError(url('kelola-pegawai/penugasan'), 'Data tidak ditemukan.');
            return;
        }

        $grupId = $penugasan['grup_id'];
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Token tidak valid.'); return; }
        if (!self::canAccessUnitTugasId($db, (int)$penugasan['unit_tugas_id'])) {
            Response::withError(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Anda tidak memiliki akses mengubah penugasan unit lain.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('unit_tugas_id', 'Unit Tugas')
            ->required('jabatan_id', 'Jabatan');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }
        if (!self::canAccessUnitTugasId($db, (int)$_POST['unit_tugas_id'])) {
            Response::withError(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Unit tugas yang dipilih di luar kewenangan jenjang Anda.');
            return;
        }

        $file_sk = $penugasan['file_sk'];
        if (isset($_FILES['file_sk']) && $_FILES['file_sk']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/sk/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sk']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SK_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sk']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_sk && file_exists(BASE_PATH . $file_sk)) @unlink(BASE_PATH . $file_sk);
                    $file_sk = '/public/uploads/sk/' . $fileName;
                }
            }
        }

        $status = $_POST['status'] ?? 'Aktif';
        $tmt_mulai = !empty($_POST['tmt_mulai']) ? $_POST['tmt_mulai'] : $penugasan['tmt_mulai'];
        $waliKelasNama = trim($_POST['wali_kelas_nama'] ?? '');

        // Proses Beban Tugas Mengajar (Mapel, Kelas, JP)
        $teaching = self::parsePenugasanTeachingItems($_POST);

        $atasanPegId = !empty($_POST['atasan_pegawai_id']) ? (int)$_POST['atasan_pegawai_id'] : null;
        if ($atasanPegId && $atasanPegId === (int)$_POST['pegawai_id']) {
            $atasanPegId = null;
        }

        $db->update('pegawai_penugasan', [
            'pegawai_id' => $_POST['pegawai_id'],
            'no_sk' => trim($_POST['no_sk'] ?? ''),
            'tanggal_sk' => !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : null,
            'unit_tugas_id' => $_POST['unit_tugas_id'],
            'jabatan_id' => $_POST['jabatan_id'],
            'atasan_pegawai_id' => $atasanPegId,
            'wali_kelas_nama' => !empty($waliKelasNama) ? $waliKelasNama : null,
            'tmt_mulai' => $tmt_mulai,
            'tst_selesai' => empty($_POST['tst_selesai']) ? null : $_POST['tst_selesai'],
            'file_sk' => $file_sk,
            'status' => $status,
            'is_guru' => $teaching['is_guru'],
            'total_jp' => $teaching['total_jp'],
            'mapel_ajar_summary' => $teaching['mapel_summary'],
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ], 'id = ?', [$id]);

        // Perbarui baris detail tugas mengajar
        $db->delete('pegawai_penugasan_mengajar', 'penugasan_id = ?', [$id]);
        foreach ($teaching['teaching_items'] as $ti) {
            $db->insert('pegawai_penugasan_mengajar', [
                'penugasan_id' => $id,
                'grup_id' => $grupId,
                'pegawai_id' => $_POST['pegawai_id'],
                'mata_pelajaran' => $ti['mata_pelajaran'],
                'nama_kelas' => $ti['nama_kelas'],
                'jumlah_jp' => $ti['jumlah_jp'],
                'keterangan' => $ti['keterangan']
            ]);
        }

        // Sinkronisasi otomatis ke riwayat karir pegawai
        self::syncPenugasanToKarir((int)$id);

        // Jika grup ini aktif, sinkronkan ke pegawai
        $grup = $db->find("SELECT is_active FROM penugasan_grup WHERE id = ?", [$grupId]);
        if ($grup && $grup['is_active']) {
            self::syncAllActiveGroupsToPegawai();
        }

        Response::withSuccess(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Penugasan pegawai berhasil diperbarui.');
    }

    public static function deletePenugasanGrup(string $id): void
    {
        self::ensurePenugasanMengajarTable();
        $db = Database::getInstance();
        $penugasan = $db->find("SELECT * FROM pegawai_penugasan WHERE id = ?", [$id]);
        if (!$penugasan) {
            Response::withError(url('kelola-pegawai/penugasan'), 'Data tidak ditemukan.');
            return;
        }

        $grupId = $penugasan['grup_id'];
        if (!CSRF::validate()) { Response::withError(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Token tidak valid.'); return; }
        if (!self::canAccessUnitTugasId($db, (int)$penugasan['unit_tugas_id'])) {
            Response::withError(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Anda tidak memiliki akses menghapus penugasan unit lain.');
            return;
        }

        if ($penugasan['file_sk'] && file_exists(BASE_PATH . $penugasan['file_sk'])) {
            @unlink(BASE_PATH . $penugasan['file_sk']);
        }

        // Hapus dari riwayat karir otomatis
        $db->delete('pegawai_karir', 'penugasan_id = ? AND is_otomatis = 1', [$id]);
        $db->delete('pegawai_penugasan_mengajar', 'penugasan_id = ?', [$id]);
        $db->delete('pegawai_penugasan', 'id = ?', [$id]);

        // Jika grup ini aktif, perbarui status pegawai
        $grup = $db->find("SELECT is_active FROM penugasan_grup WHERE id = ?", [$grupId]);
        if ($grup && $grup['is_active']) {
            self::syncAllActiveGroupsToPegawai();
        }

        Response::withSuccess(url('kelola-pegawai/penugasan/grup/' . $grupId), 'Penugasan pegawai berhasil dihapus dari grup.');
    }

    /**
     * Export Pegawai Data to CSV / Excel
     */
    public static function export(): void
    {
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        $search = $_GET['search'] ?? '';
        $unit_tugas = $_GET['unit_tugas'] ?? '';
        $jabatan = $_GET['jabatan'] ?? '';

        $sql = "SELECT * FROM pegawai WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (nama LIKE ? OR niy LIKE ? OR nik LIKE ? OR npwp LIKE ? OR no_rekening LIKE ? OR email LIKE ? OR no_wa LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }

        if (!empty($unit_tugas)) {
            $sql .= " AND unit_tugas = ?";
            $params[] = $unit_tugas;
        }

        if (!empty($jabatan)) {
            $sql .= " AND jabatan = ?";
            $params[] = $jabatan;
        }

        $sql .= " ORDER BY nama ASC";
        $data = $db->findAll($sql, $params);

        $headers = [
            'No',
            'NIY',
            'NIK KTP',
            'NPWP',
            'Bank',
            'No. Rekening BSI',
            'Nama Lengkap',
            'Gelar',
            'Jenis Kelamin',
            'Status Menikah',
            'Status Pegawai',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Nama Ibu Kandung',
            'Email',
            'No WhatsApp',
            'Unit Tugas',
            'Jabatan',
            'Status Kerja',
            'Jenis Pegawai',
            'Golongan',
            'Status Dapodik',
            'Tanggal Masuk Kerja',
            'Masa Kerja',
            'Alamat KTP',
            'Kelurahan KTP',
            'Kecamatan KTP',
            'Kab/Kota KTP',
            'Alamat Domisili',
            'Kelurahan Domisili',
            'Kecamatan Domisili',
            'Kab/Kota Domisili',
            'Status'
        ];

        $rows = [];
        $no = 1;
        foreach ($data as $p) {
            $tglMasuk = !empty($p['tanggal_masuk']) ? $p['tanggal_masuk'] : (!empty($p['tmt']) ? $p['tmt'] : '');
            $masaKerja = '-';
            if (!empty($tglMasuk)) {
                $diff = (new DateTime($tglMasuk))->diff(new DateTime());
                if ($diff->invert == 0) {
                    $parts = [];
                    if ($diff->y > 0) $parts[] = $diff->y . ' Thn';
                    if ($diff->m > 0) $parts[] = $diff->m . ' Bln';
                    $masaKerja = empty($parts) ? '< 1 Bln' : implode(' ', $parts);
                }
            }

            $rows[] = [
                'no' => $no++,
                'niy' => (string)($p['niy'] ?? ''),
                'nik' => (string)($p['nik'] ?? ''),
                'npwp' => (string)($p['npwp'] ?? ''),
                'nama_bank' => !empty($p['nama_bank']) ? $p['nama_bank'] : self::DEFAULT_NAMA_BANK,
                'no_rekening' => (string)($p['no_rekening'] ?? ''),
                'nama' => $p['nama'] ?? '',
                'gelar' => $p['gelar'] ?? '',
                'jenis_kelamin' => ($p['jenis_kelamin'] === 'P') ? 'Perempuan' : 'Laki-laki',
                'status_nikah' => $p['status_nikah'] ?? '',
                'status_pegawai' => $p['status_pegawai'] ?? ($p['status_kerja'] ?? 'Tetap'),
                'tempat_lahir' => $p['tempat_lahir'] ?? '',
                'tanggal_lahir' => $p['tanggal_lahir'] ?? '',
                'nama_ibu' => $p['nama_ibu'] ?? '',
                'email' => $p['email'] ?? '',
                'no_wa' => (string)($p['no_wa'] ?? ''),
                'unit_tugas' => $p['unit_tugas'] ?? '',
                'jabatan' => $p['jabatan'] ?? '',
                'status_kerja' => $p['status_kerja'] ?? ($p['status_pegawai'] ?? 'Tetap'),
                'jenis_pegawai' => $p['jenis_pegawai'] ?? '',
                'golongan' => $p['golongan'] ?? '',
                'status_dapodik' => $p['status_dapodik'] ?? '',
                'tanggal_masuk' => $tglMasuk,
                'masa_kerja' => $masaKerja,
                'alamat_ktp' => $p['alamat_ktp'] ?? '',
                'kel_ktp' => $p['kel_ktp'] ?? '',
                'kec_ktp' => $p['kec_ktp'] ?? '',
                'kab_kota_ktp' => $p['kab_kota_ktp'] ?? '',
                'alamat_domisili' => $p['alamat_domisili'] ?? '',
                'kel_domisili' => $p['kel_domisili'] ?? '',
                'kec_domisili' => $p['kec_domisili'] ?? '',
                'kab_kota_domisili' => $p['kab_kota_domisili'] ?? '',
                'is_active' => (!empty($p['is_active'])) ? 'Aktif' : 'Nonaktif'
            ];
        }

        ExcelHelper::exportExcel('Data_Pegawai_' . date('Ymd_His') . '.xlsx', $headers, $rows, 'Data Pegawai');
    }

    /**
     * Download Excel Import Template for Pegawai (.xls)
     */
    public static function downloadTemplate(): void
    {
        $headers = [
            'Nama Lengkap',
            'Gelar',
            'NIY',
            'NIK',
            'NPWP',
            'Email',
            'No WhatsApp',
            'Jenis Kelamin (L/P)',
            'Status Menikah',
            'Status Pegawai (Tetap/Kontrak/Training)',
            'Tempat Lahir',
            'Tanggal Lahir (YYYY-MM-DD)',
            'Nama Ibu Kandung',
            'Tanggal Masuk Kerja (YYYY-MM-DD)',
            'Unit Tugas',
            'Jabatan',
            'Alamat KTP',
            'Kelurahan KTP',
            'Kecamatan KTP',
            'Kab Kota KTP',
            'Alamat Domisili',
            'Kelurahan Domisili',
            'Kecamatan Domisili',
            'Kab Kota Domisili'
        ];

        $sampleRows = [
            [
                'Ahmad Dahlan',
                'S.Pd',
                'NIY-001',
                '7201011205900001',
                '12.345.678.9-001.000',
                'ahmad.dahlan@example.com',
                '081234567890',
                'L',
                'Menikah',
                'Tetap',
                'Palu',
                '1990-05-12',
                'Siti Aminah',
                '2018-07-15',
                'SMA',
                'Guru Mapel',
                'Jl. Sam Ratulangi No. 10',
                'Besusu Barat',
                'Palu Timur',
                'Kota Palu',
                'Jl. Sam Ratulangi No. 10',
                'Besusu Barat',
                'Palu Timur',
                'Kota Palu'
            ],
            [
                'Nurul Hidayah',
                'M.Pd',
                'NIY-002',
                '7201014508920002',
                '98.765.432.1-002.000',
                'nurul.hidayah@example.com',
                '081298765432',
                'P',
                'Belum Menikah',
                'Kontrak',
                'Donggala',
                '1992-08-15',
                'Fatimah',
                '2021-01-10',
                'SMP',
                'Wali Kelas',
                'Jl. Diponegoro No. 45',
                'Lere',
                'Palu Barat',
                'Kota Palu',
                'Jl. Diponegoro No. 45',
                'Lere',
                'Palu Barat',
                'Kota Palu'
            ],
            [
                'Rizky Pratama',
                'S.Kom',
                'NIY-003',
                '7201012304950003',
                '87.654.321.0-003.000',
                'rizky.pratama@example.com',
                '085241009988',
                'L',
                'Belum Menikah',
                'Training',
                'Palu',
                '1995-04-23',
                'Aisyah',
                '2026-02-01',
                'Yayasan',
                'Staf IT',
                'Jl. Veteran No. 12',
                'Tondo',
                'Mantikulore',
                'Kota Palu',
                'Jl. Veteran No. 12',
                'Tondo',
                'Mantikulore',
                'Kota Palu'
            ]
        ];

        ExcelHelper::downloadTemplate('Template_Import_Pegawai.xls', $headers, $sampleRows, 'Template Import Pegawai');
    }

    /**
     * Import Pegawai Data from uploaded Excel (.xlsx / .xls) or CSV file
     */
    public static function import(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai'), 'Token CSRF tidak valid. Silakan coba lagi.');
            return;
        }

        if (!isset($_FILES['file_import']) || $_FILES['file_import']['error'] !== UPLOAD_ERR_OK) {
            Response::withError(url('kelola-pegawai'), 'Silakan pilih file Excel (.xlsx / .xls) atau CSV yang valid untuk diimport.');
            return;
        }

        try {
            $parsed = ExcelHelper::parseUpload($_FILES['file_import']);
            $rows = $parsed['rows'] ?? [];

            if (empty($rows)) {
                Response::withError(url('kelola-pegawai'), 'File Excel kosong atau format data tidak dapat dibaca.');
                return;
            }

            $db = Database::getInstance();
            $successCount = 0;
            $skippedCount = 0;

            // Helper to parse dates from Excel (numeric serial or text)
            $parseDate = function($rawVal): ?string {
                if (empty($rawVal)) return null;
                $val = trim((string)$rawVal);
                if ($val === '' || $val === '-' || $val === '0') return null;
                // If Excel numeric serial date (e.g. 1000 to 100000)
                if (is_numeric($val) && intval($val) > 1000 && intval($val) < 100000) {
                    $unix = (intval($val) - 25569) * 86400;
                    return gmdate('Y-m-d', $unix);
                }
                // Handle DD/MM/YYYY or DD-MM-YYYY
                if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
                    return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
                }
                $t = strtotime($val);
                return $t ? date('Y-m-d', $t) : null;
            };

            foreach ($rows as $row) {
                // Map columns loosely based on normalized keys
                $mapped = [];
                foreach ($row as $key => $val) {
                    if ($key === '_raw') continue;
                    $cleanKey = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $key)));
                    $mapped[$cleanKey] = trim((string)$val);
                }

                // Identify Nama
                $nama = $mapped['namalengkap'] ?? $mapped['nama'] ?? $mapped['namapegawai'] ?? '';
                if (empty($nama)) {
                    $skippedCount++;
                    continue;
                }

                // Identify fields
                $gelar = $mapped['gelar'] ?? '';
                $niy = $mapped['niy'] ?? $mapped['noinduk'] ?? $mapped['nomorinduk'] ?? '';
                $nik = preg_replace('/[^0-9]/', '', $mapped['nik'] ?? $mapped['nikktp'] ?? $mapped['noktp'] ?? '');
                $npwp = $mapped['npwp'] ?? '';
                $email = filter_var($mapped['email'] ?? '', FILTER_VALIDATE_EMAIL) ? ($mapped['email'] ?? '') : null;
                $no_wa = $mapped['nowhatsapp'] ?? $mapped['nowa'] ?? $mapped['whatsapp'] ?? $mapped['nohp'] ?? $mapped['telepon'] ?? '';
                
                // Jenis Kelamin
                $jkRaw = strtoupper($mapped['jeniskelaminlp'] ?? $mapped['jeniskelamin'] ?? $mapped['jk'] ?? $mapped['gender'] ?? 'L');
                $jenis_kelamin = (str_starts_with($jkRaw, 'P') || str_contains($jkRaw, 'PEREMPUAN')) ? 'P' : 'L';

                // Status Nikah
                $status_nikah = $mapped['statusmenikah'] ?? $mapped['statusnikah'] ?? $mapped['statuspernikahan'] ?? 'Belum Menikah';

                // Status Pegawai
                $statusPegawaiRaw = $mapped['statuspegawaitetapkontraktraining'] ?? $mapped['statuspegawai'] ?? $mapped['statuskerja'] ?? 'Tetap';
                $status_pegawai = 'Tetap';
                if (stripos($statusPegawaiRaw, 'kontrak') !== false) {
                    $status_pegawai = 'Kontrak';
                } elseif (stripos($statusPegawaiRaw, 'train') !== false) {
                    $status_pegawai = 'Training';
                }

                $tempat_lahir = $mapped['tempatlahir'] ?? '';
                $tanggal_lahir = $parseDate($mapped['tanggallahiryyyymmdd'] ?? $mapped['tanggallahir'] ?? $mapped['tgllahir'] ?? null);
                $tanggal_masuk = $parseDate($mapped['tanggalmasukkerjayyyymmdd'] ?? $mapped['tanggalmasukkerja'] ?? $mapped['tanggalmasuk'] ?? $mapped['tmt'] ?? null);

                $unit_tugas = $mapped['unittugas'] ?? $mapped['unit'] ?? null;
                $jabatan = $mapped['jabatan'] ?? $mapped['posisi'] ?? null;

                $nama_ibu = $mapped['namaibukandung'] ?? $mapped['namaibu'] ?? '';
                $alamat_ktp = $mapped['alamatktp'] ?? '';
                $kel_ktp = $mapped['kelurahanktp'] ?? $mapped['kelktp'] ?? '';
                $kec_ktp = $mapped['kecamatanktp'] ?? $mapped['kecktp'] ?? '';
                $kab_kota_ktp = $mapped['kabkotaktp'] ?? $mapped['kabupatenktp'] ?? $mapped['kotaktp'] ?? '';
                $alamat_domisili = $mapped['alamatdomisili'] ?? $alamat_ktp;
                $kel_domisili = $mapped['kelurahandomisili'] ?? $mapped['keldomisili'] ?? $kel_ktp;
                $kec_domisili = $mapped['kecamatandomisili'] ?? $mapped['kecdomisili'] ?? $kec_ktp;
                $kab_kota_domisili = $mapped['kabkotadomisili'] ?? $mapped['kabupatendomisili'] ?? $mapped['kotadomisili'] ?? $kab_kota_ktp;

                // Insert to database
                $db->insert('pegawai', [
                    'nama' => $nama,
                    'gelar' => !empty($gelar) ? $gelar : null,
                    'niy' => !empty($niy) ? $niy : null,
                    'nik' => !empty($nik) ? $nik : null,
                    'npwp' => !empty($npwp) ? $npwp : null,
                    'email' => !empty($email) ? $email : null,
                    'no_wa' => !empty($no_wa) ? $no_wa : null,
                    'jenis_kelamin' => $jenis_kelamin,
                    'status_nikah' => !empty($status_nikah) ? $status_nikah : null,
                    'status_pegawai' => $status_pegawai,
                    'status_kerja' => $status_pegawai,
                    'unit_tugas' => !empty($unit_tugas) ? $unit_tugas : null,
                    'jabatan' => !empty($jabatan) ? $jabatan : null,
                    'tanggal_masuk' => $tanggal_masuk,
                    'tmt' => $tanggal_masuk,
                    'tempat_lahir' => !empty($tempat_lahir) ? $tempat_lahir : null,
                    'tanggal_lahir' => $tanggal_lahir,
                    'nama_ibu' => !empty($nama_ibu) ? $nama_ibu : null,
                    'alamat_ktp' => !empty($alamat_ktp) ? $alamat_ktp : null,
                    'kel_ktp' => !empty($kel_ktp) ? $kel_ktp : null,
                    'kec_ktp' => !empty($kec_ktp) ? $kec_ktp : null,
                    'kab_kota_ktp' => !empty($kab_kota_ktp) ? $kab_kota_ktp : null,
                    'alamat_domisili' => !empty($alamat_domisili) ? $alamat_domisili : null,
                    'kel_domisili' => !empty($kel_domisili) ? $kel_domisili : null,
                    'kec_domisili' => !empty($kec_domisili) ? $kec_domisili : null,
                    'kab_kota_domisili' => !empty($kab_kota_domisili) ? $kab_kota_domisili : null,
                    'is_active' => 1
                ]);

                $successCount++;
            }

            if ($successCount > 0) {
                $msg = "Berhasil mengimport {$successCount} data pegawai dari file Excel.";
                if ($skippedCount > 0) {
                    $msg .= " ({$skippedCount} baris kosong dilewati).";
                }
                Response::withSuccess(url('kelola-pegawai'), $msg);
            } else {
                Response::withError(url('kelola-pegawai'), 'Tidak ada data pegawai yang valid untuk diimport.');
            }

        } catch (Exception $e) {
            Response::withError(url('kelola-pegawai'), 'Gagal mengimport data: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // RIWAYAT KARIR PEGAWAI & GURU (OTOMATIS DARI SK PENUGASAN & MANUAL)
    // =========================================================================

    /**
     * Sinkronisasi data satu penugasan ke tabel pegawai_karir
     */
    public static function syncPenugasanToKarir(int $penugasanId): void
    {
        $db = Database::getInstance();
        $penugasan = $db->find("
            SELECT pp.*, pg.nama_grup, pg.penandatangan_nama, mut.nama AS nama_unit, mj.nama AS nama_jabatan
            FROM pegawai_penugasan pp
            LEFT JOIN penugasan_grup pg ON pp.grup_id = pg.id
            LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
            LEFT JOIN master_jabatan mj ON pp.jabatan_id = mj.id
            WHERE pp.id = ?
        ", [$penugasanId]);

        if (!$penugasan) return;

        $existing = $db->find("SELECT id FROM pegawai_karir WHERE penugasan_id = ?", [$penugasanId]);
        $data = [
            'pegawai_id' => $penugasan['pegawai_id'],
            'penugasan_id' => $penugasan['id'],
            'tipe_karir' => 'Penugasan SK',
            'unit_tugas' => $penugasan['nama_unit'] ?? null,
            'unit_tugas_id' => $penugasan['unit_tugas_id'],
            'jabatan' => $penugasan['nama_jabatan'] ?? 'Staff',
            'jabatan_id' => $penugasan['jabatan_id'],
            'no_sk' => $penugasan['no_sk'] ?? null,
            'tanggal_sk' => $penugasan['tanggal_sk'] ?? null,
            'tmt_mulai' => $penugasan['tmt_mulai'],
            'tst_selesai' => $penugasan['tst_selesai'] ?? null,
            'penandatangan_sk' => $penugasan['penandatangan_nama'] ?? null,
            'file_sk' => $penugasan['file_sk'] ?? null,
            'status' => $penugasan['status'] ?? 'Aktif',
            'keterangan' => !empty($penugasan['nama_grup']) ? 'Otomatis dari penugasan grup: ' . $penugasan['nama_grup'] : 'Otomatis dari penugasan SK',
            'is_otomatis' => 1
        ];

        if ($existing) {
            $db->update('pegawai_karir', $data, 'id = ?', [$existing['id']]);
        } else {
            $db->insert('pegawai_karir', $data);
        }
    }

    /**
     * Halaman Utama Riwayat Karir Seluruh Pegawai
     */
    public static function karir(): void
    {
        // Pastikan data kepanitiaan sudah tersinkron otomatis ke pegawai_karir
        if (is_file(MODULES_PATH . '/kelola-panitia/models/PanitiaModel.php')) {
            require_once MODULES_PATH . '/kelola-panitia/models/PanitiaModel.php';
            if (class_exists('PanitiaModel')) {
                PanitiaModel::init();
            }
        }
        $db = Database::getInstance();
        $pageTitle = 'Riwayat Karir Pegawai & Guru';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Karir']
        ];

        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $search = trim($_GET['search'] ?? '');
        $filterPegawai = trim($_GET['pegawai_id'] ?? '');
        $filterUnit = trim($_GET['unit_tugas'] ?? '');
        $filterSumber = trim($_GET['sumber'] ?? '');

        $where = "1=1";
        $params = [];
        $krCond = Auth::unitSqlCondition('pk.unit_tugas', $params);
        if ($krCond !== '1=1') {
            $where .= " AND ({$krCond})";
        }
        $krPersonalCond = Auth::personalPegawaiSqlCondition('pk.pegawai_id', $params);
        if ($krPersonalCond !== '1=1') {
            $where .= " AND ({$krPersonalCond})";
        }

        if (!empty($search)) {
            $where .= " AND (p.nama LIKE ? OR p.niy LIKE ? OR p.nik LIKE ? OR pk.jabatan LIKE ? OR pk.unit_tugas LIKE ? OR pk.no_sk LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s, $s]);
        }

        if (!empty($filterPegawai)) {
            $where .= " AND pk.pegawai_id = ?";
            $params[] = $filterPegawai;
        }

        if (!empty($filterUnit)) {
            $where .= " AND pk.unit_tugas = ?";
            $params[] = $filterUnit;
        }

        if ($filterSumber === 'otomatis') {
            $where .= " AND pk.is_otomatis = 1";
        } elseif ($filterSumber === 'kepanitiaan') {
            $where .= " AND pk.tipe_karir = 'Kepanitiaan'";
        } elseif ($filterSumber === 'manual') {
            $where .= " AND (pk.is_otomatis = 0 OR pk.is_otomatis IS NULL)";
        }

        // Statistik Ringkas (respects jenjang & personal restriction)
        $ksParams = [];
        $ksCond = Auth::unitSqlCondition('unit_tugas', $ksParams) . ' AND (' . Auth::personalPegawaiSqlCondition('pegawai_id', $ksParams) . ')';
        $stats = [
            'total' => $db->find("SELECT COUNT(*) as c FROM pegawai_karir WHERE ({$ksCond})", $ksParams)['c'] ?? 0,
            'aktif' => $db->find("SELECT COUNT(*) as c FROM pegawai_karir WHERE status = 'Aktif' AND ({$ksCond})", $ksParams)['c'] ?? 0,
            'otomatis' => $db->find("SELECT COUNT(*) as c FROM pegawai_karir WHERE is_otomatis = 1 AND ({$ksCond})", $ksParams)['c'] ?? 0,
            'manual' => $db->find("SELECT COUNT(*) as c FROM pegawai_karir WHERE (is_otomatis = 0 OR is_otomatis IS NULL) AND ({$ksCond})", $ksParams)['c'] ?? 0,
        ];

        $total = $db->find("
            SELECT COUNT(*) as c 
            FROM pegawai_karir pk
            JOIN pegawai p ON pk.pegawai_id = p.id
            WHERE {$where}
        ", $params)['c'] ?? 0;

        $karirList = $db->findAll("
            SELECT pk.*, 
                   p.nama AS nama_pegawai, p.gelar AS gelar_pegawai, p.niy AS niy_pegawai, p.nik AS nik_pegawai, p.foto AS foto_pegawai
            FROM pegawai_karir pk
            JOIN pegawai p ON pk.pegawai_id = p.id
            WHERE {$where}
            ORDER BY pk.tmt_mulai DESC, pk.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        $pegawaiList = self::filteredActivePegawai($db, 'id, nama, gelar, niy, nik');
        $unitTugasList = self::filteredUnitTugasRows($db);

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/karir/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Form Tambah Riwayat Karir Manual
     */
    public static function createKarir(): void
    {
        $db = Database::getInstance();
        $pageTitle = 'Tambah Riwayat Karir Manual';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Karir', 'url' => url('kelola-pegawai/karir')],
            ['label' => 'Tambah Manual']
        ];

        $selectedPegawaiId = $_GET['pegawai_id'] ?? null;
        $pegawaiList = self::filteredActivePegawai($db, 'id, nama, gelar, niy, nik, foto');
        $unitTugasList = self::filteredUnitTugasRows($db);
        $jabatanList = $db->findAll("SELECT * FROM master_jabatan ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/karir/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan Riwayat Karir Manual
     */
    public static function storeKarir(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/karir'), 'Token tidak valid.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('tipe_karir', 'Tipe Karir')
            ->required('tmt_mulai', 'TMT Mulai');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        $db = Database::getInstance();

        // Tentukan Unit Tugas
        $unitTugasNama = '';
        $unitTugasId = null;
        if (!empty($_POST['unit_tugas_id']) && $_POST['unit_tugas_id'] !== 'custom') {
            $unitTugasId = (int)$_POST['unit_tugas_id'];
            $u = $db->find("SELECT nama FROM master_unit_tugas WHERE id = ?", [$unitTugasId]);
            $unitTugasNama = $u['nama'] ?? '';
        } elseif (!empty($_POST['custom_unit_tugas'])) {
            $unitTugasNama = trim($_POST['custom_unit_tugas']);
        }

        // Tentukan Jabatan
        $jabatanNama = '';
        $jabatanId = null;
        if (!empty($_POST['jabatan_id']) && $_POST['jabatan_id'] !== 'custom') {
            $jabatanId = (int)$_POST['jabatan_id'];
            $j = $db->find("SELECT nama FROM master_jabatan WHERE id = ?", [$jabatanId]);
            $jabatanNama = $j['nama'] ?? '';
        } elseif (!empty($_POST['custom_jabatan'])) {
            $jabatanNama = trim($_POST['custom_jabatan']);
        }

        if (empty($jabatanNama)) {
            Response::withError(url('kelola-pegawai/karir/create'), 'Nama jabatan wajib diisi.');
            return;
        }

        // Upload Berkas SK jika ada
        $file_sk = null;
        if (isset($_FILES['file_sk']) && $_FILES['file_sk']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/sk/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sk']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SK_KARIR_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sk']['tmp_name'], $uploadDir . $fileName)) {
                    $file_sk = '/public/uploads/sk/' . $fileName;
                }
            }
        }

        $db->insert('pegawai_karir', [
            'pegawai_id' => $_POST['pegawai_id'],
            'penugasan_id' => null,
            'tipe_karir' => $_POST['tipe_karir'],
            'unit_tugas' => $unitTugasNama,
            'unit_tugas_id' => $unitTugasId,
            'jabatan' => $jabatanNama,
            'jabatan_id' => $jabatanId,
            'no_sk' => trim($_POST['no_sk'] ?? ''),
            'tanggal_sk' => !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : null,
            'tmt_mulai' => $_POST['tmt_mulai'],
            'tst_selesai' => !empty($_POST['tst_selesai']) ? $_POST['tst_selesai'] : null,
            'penandatangan_sk' => trim($_POST['penandatangan_sk'] ?? ''),
            'file_sk' => $file_sk,
            'status' => $_POST['status'] ?? 'Aktif',
            'keterangan' => trim($_POST['keterangan'] ?? ''),
            'is_otomatis' => 0
        ]);

        Response::withSuccess(url('kelola-pegawai/karir'), 'Riwayat karir pegawai berhasil ditambahkan.');
    }

    /**
     * Form Edit Riwayat Karir
     */
    public static function editKarir(string $id): void
    {
        $db = Database::getInstance();
        $karir = $db->find("
            SELECT pk.*, p.nama AS nama_pegawai, p.gelar AS gelar_pegawai
            FROM pegawai_karir pk
            JOIN pegawai p ON pk.pegawai_id = p.id
            WHERE pk.id = ?
        ", [$id]);

        if (!$karir) {
            Response::withError(url('kelola-pegawai/karir'), 'Data riwayat karir tidak ditemukan.');
            return;
        }

        $pageTitle = 'Edit Riwayat Karir - ' . $karir['nama_pegawai'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Karir', 'url' => url('kelola-pegawai/karir')],
            ['label' => 'Edit']
        ];

        $pegawaiList = self::filteredActivePegawai($db, 'id, nama, gelar, niy, nik, foto');
        $unitTugasList = self::filteredUnitTugasRows($db);
        $jabatanList = $db->findAll("SELECT * FROM master_jabatan ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/karir/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Update Riwayat Karir
     */
    public static function updateKarir(string $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/karir'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $karir = $db->find("SELECT * FROM pegawai_karir WHERE id = ?", [$id]);
        if (!$karir) {
            Response::withError(url('kelola-pegawai/karir'), 'Data riwayat karir tidak ditemukan.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('tipe_karir', 'Tipe Karir')
            ->required('tmt_mulai', 'TMT Mulai');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        // Tentukan Unit Tugas
        $unitTugasNama = $karir['unit_tugas'];
        $unitTugasId = $karir['unit_tugas_id'];
        if (!empty($_POST['unit_tugas_id']) && $_POST['unit_tugas_id'] !== 'custom') {
            $unitTugasId = (int)$_POST['unit_tugas_id'];
            $u = $db->find("SELECT nama FROM master_unit_tugas WHERE id = ?", [$unitTugasId]);
            $unitTugasNama = $u['nama'] ?? '';
        } elseif (!empty($_POST['custom_unit_tugas'])) {
            $unitTugasNama = trim($_POST['custom_unit_tugas']);
            $unitTugasId = null;
        }

        // Tentukan Jabatan
        $jabatanNama = $karir['jabatan'];
        $jabatanId = $karir['jabatan_id'];
        if (!empty($_POST['jabatan_id']) && $_POST['jabatan_id'] !== 'custom') {
            $jabatanId = (int)$_POST['jabatan_id'];
            $j = $db->find("SELECT nama FROM master_jabatan WHERE id = ?", [$jabatanId]);
            $jabatanNama = $j['nama'] ?? '';
        } elseif (!empty($_POST['custom_jabatan'])) {
            $jabatanNama = trim($_POST['custom_jabatan']);
            $jabatanId = null;
        }

        // Handle File SK
        $file_sk = $karir['file_sk'];
        if (isset($_FILES['file_sk']) && $_FILES['file_sk']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/sk/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sk']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SK_KARIR_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sk']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_sk && file_exists(BASE_PATH . $file_sk)) @unlink(BASE_PATH . $file_sk);
                    $file_sk = '/public/uploads/sk/' . $fileName;
                }
            }
        }

        $db->update('pegawai_karir', [
            'pegawai_id' => $_POST['pegawai_id'],
            'tipe_karir' => $_POST['tipe_karir'],
            'unit_tugas' => $unitTugasNama,
            'unit_tugas_id' => $unitTugasId,
            'jabatan' => $jabatanNama,
            'jabatan_id' => $jabatanId,
            'no_sk' => trim($_POST['no_sk'] ?? ''),
            'tanggal_sk' => !empty($_POST['tanggal_sk']) ? $_POST['tanggal_sk'] : null,
            'tmt_mulai' => $_POST['tmt_mulai'],
            'tst_selesai' => !empty($_POST['tst_selesai']) ? $_POST['tst_selesai'] : null,
            'penandatangan_sk' => trim($_POST['penandatangan_sk'] ?? ''),
            'file_sk' => $file_sk,
            'status' => $_POST['status'] ?? 'Aktif',
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ], 'id = ?', [$id]);

        Response::withSuccess(url('kelola-pegawai/karir'), 'Riwayat karir pegawai berhasil diperbarui.');
    }

    /**
     * Hapus Riwayat Karir
     */
    public static function deleteKarir(string $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/karir'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $karir = $db->find("SELECT * FROM pegawai_karir WHERE id = ?", [$id]);
        if ($karir) {
            if ($karir['file_sk'] && file_exists(BASE_PATH . $karir['file_sk'])) {
                @unlink(BASE_PATH . $karir['file_sk']);
            }
            $db->delete('pegawai_karir', 'id = ?', [$id]);
        }

        Response::withSuccess(url('kelola-pegawai/karir'), 'Data riwayat karir berhasil dihapus.');
    }

    /**
     * Timeline Perjalanan Karir Seorang Pegawai
     */
    public static function timelinePegawai(string $id): void
    {
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);
        if (!$pegawai) {
            Response::withError(url('kelola-pegawai/karir'), 'Data pegawai tidak ditemukan.');
            return;
        }

        $pageTitle = 'Perjalanan Karir - ' . $pegawai['nama'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Karir', 'url' => url('kelola-pegawai/karir')],
            ['label' => $pegawai['nama']]
        ];

        // Pastikan data kepanitiaan sudah tersinkron otomatis ke pegawai_karir
        if (is_file(MODULES_PATH . '/kelola-panitia/models/PanitiaModel.php')) {
            require_once MODULES_PATH . '/kelola-panitia/models/PanitiaModel.php';
            if (class_exists('PanitiaModel')) {
                PanitiaModel::init();
            }
        }

        $karirList = $db->findAll("
            SELECT * FROM pegawai_karir 
            WHERE pegawai_id = ? 
            ORDER BY tmt_mulai DESC, id DESC
        ", [$id]);

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/karir/timeline.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    // =========================================================================
    // PRESTASI & PENGHARGAAN PEGAWAI / GURU
    // =========================================================================

    /**
     * Halaman Utama Prestasi Pegawai & Guru
     */
    public static function prestasi(): void
    {
        $db = Database::getInstance();
        $pageTitle = 'Prestasi & Penghargaan Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Prestasi Pegawai']
        ];

        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $search = trim($_GET['search'] ?? '');
        $filterPegawai = trim($_GET['pegawai_id'] ?? '');
        $filterTingkat = trim($_GET['tingkat'] ?? '');
        $filterTahun = trim($_GET['tahun'] ?? '');

        $where = "1=1";
        $params = [];
        $prCond = Auth::unitSqlCondition('p.unit_tugas', $params);
        if ($prCond !== '1=1') {
            $where .= " AND ({$prCond})";
        }
        $prPersonalCond = Auth::personalPegawaiSqlCondition('pp.pegawai_id', $params);
        if ($prPersonalCond !== '1=1') {
            $where .= " AND ({$prPersonalCond})";
        }

        if (!empty($search)) {
            $where .= " AND (p.nama LIKE ? OR p.niy LIKE ? OR pp.nama_prestasi LIKE ? OR pp.penyelenggara LIKE ? OR pp.peringkat LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s]);
        }

        if (!empty($filterPegawai)) {
            $where .= " AND pp.pegawai_id = ?";
            $params[] = $filterPegawai;
        }

        if (!empty($filterTingkat)) {
            $where .= " AND pp.tingkat = ?";
            $params[] = $filterTingkat;
        }

        if (!empty($filterTahun)) {
            $where .= " AND pp.tahun = ?";
            $params[] = $filterTahun;
        }

        // Statistik (respects jenjang & personal restriction)
        $psParams = [];
        $psCond = Auth::unitSqlCondition('p.unit_tugas', $psParams) . ' AND (' . Auth::personalPegawaiSqlCondition('pp.pegawai_id', $psParams) . ')';
        $stats = [
            'total' => $db->find("SELECT COUNT(*) as c FROM pegawai_prestasi pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE ({$psCond})", $psParams)['c'] ?? 0,
            'nasional_intl' => $db->find("SELECT COUNT(*) as c FROM pegawai_prestasi pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE pp.tingkat IN ('Nasional', 'Internasional') AND ({$psCond})", $psParams)['c'] ?? 0,
            'provinsi' => $db->find("SELECT COUNT(*) as c FROM pegawai_prestasi pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE pp.tingkat = 'Provinsi' AND ({$psCond})", $psParams)['c'] ?? 0,
            'kota_kab' => $db->find("SELECT COUNT(*) as c FROM pegawai_prestasi pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE pp.tingkat IN ('Kota/Kabupaten', 'Kecamatan', 'Sekolah/Internal') AND ({$psCond})", $psParams)['c'] ?? 0,
        ];

        $total = $db->find("
            SELECT COUNT(*) as c 
            FROM pegawai_prestasi pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE {$where}
        ", $params)['c'] ?? 0;

        $prestasiList = $db->findAll("
            SELECT pp.*, 
                   p.nama AS nama_pegawai, p.gelar AS gelar_pegawai, p.niy AS niy_pegawai, p.nik AS nik_pegawai, p.foto AS foto_pegawai, p.unit_tugas AS unit_pegawai
            FROM pegawai_prestasi pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE {$where}
            ORDER BY pp.tahun DESC, pp.tanggal_peroleh DESC, pp.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        $pegawaiList = $db->findAll("SELECT id, nama, gelar, niy, nik, foto FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/prestasi/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Form Tambah Prestasi Pegawai
     */
    public static function createPrestasi(): void
    {
        $db = Database::getInstance();
        $pageTitle = 'Tambah Prestasi Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Prestasi Pegawai', 'url' => url('kelola-pegawai/prestasi')],
            ['label' => 'Tambah Prestasi']
        ];

        $selectedPegawaiId = $_GET['pegawai_id'] ?? null;
        $pegawaiList = $db->findAll("SELECT id, nama, gelar, niy, nik, foto FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/prestasi/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan Prestasi Pegawai
     */
    public static function storePrestasi(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/prestasi'), 'Token tidak valid.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('nama_prestasi', 'Nama Prestasi')
            ->required('peringkat', 'Peringkat')
            ->required('tingkat', 'Tingkat')
            ->required('kategori', 'Kategori')
            ->required('penyelenggara', 'Penyelenggara')
            ->required('tahun', 'Tahun');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        $db = Database::getInstance();

        // Upload Berkas Sertifikat jika ada
        $file_sertifikat = null;
        if (isset($_FILES['file_sertifikat']) && $_FILES['file_sertifikat']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/prestasi/sertifikat/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sertifikat']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SERTIFIKAT_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sertifikat']['tmp_name'], $uploadDir . $fileName)) {
                    $file_sertifikat = '/public/uploads/prestasi/sertifikat/' . $fileName;
                }
            }
        }

        // Upload Foto Dokumentasi jika ada
        $foto_dokumentasi = null;
        if (isset($_FILES['foto_dokumentasi']) && $_FILES['foto_dokumentasi']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/prestasi/foto/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['foto_dokumentasi']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = 'FOTO_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['foto_dokumentasi']['tmp_name'], $uploadDir . $fileName)) {
                    $foto_dokumentasi = '/public/uploads/prestasi/foto/' . $fileName;
                }
            }
        }

        $db->insert('pegawai_prestasi', [
            'pegawai_id' => $_POST['pegawai_id'],
            'nama_prestasi' => trim($_POST['nama_prestasi']),
            'tingkat' => $_POST['tingkat'],
            'kategori' => $_POST['kategori'],
            'peringkat' => trim($_POST['peringkat']),
            'penyelenggara' => trim($_POST['penyelenggara']),
            'tahun' => trim($_POST['tahun']),
            'tanggal_peroleh' => !empty($_POST['tanggal_peroleh']) ? $_POST['tanggal_peroleh'] : null,
            'nomor_sertifikat' => trim($_POST['nomor_sertifikat'] ?? ''),
            'file_sertifikat' => $file_sertifikat,
            'foto_dokumentasi' => $foto_dokumentasi,
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ]);

        Response::withSuccess(url('kelola-pegawai/prestasi'), 'Prestasi pegawai berhasil ditambahkan.');
    }

    /**
     * Form Edit Prestasi Pegawai
     */
    public static function editPrestasi(string $id): void
    {
        $db = Database::getInstance();
        $prestasi = $db->find("
            SELECT pp.*, p.nama AS nama_pegawai, p.gelar AS gelar_pegawai
            FROM pegawai_prestasi pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE pp.id = ?
        ", [$id]);

        if (!$prestasi) {
            Response::withError(url('kelola-pegawai/prestasi'), 'Data prestasi tidak ditemukan.');
            return;
        }

        $pageTitle = 'Edit Prestasi - ' . $prestasi['nama_prestasi'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Prestasi Pegawai', 'url' => url('kelola-pegawai/prestasi')],
            ['label' => 'Edit']
        ];

        $pegawaiList = $db->findAll("SELECT id, nama, gelar, niy, nik, foto FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/prestasi/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Update Prestasi Pegawai
     */
    public static function updatePrestasi(string $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/prestasi'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $prestasi = $db->find("SELECT * FROM pegawai_prestasi WHERE id = ?", [$id]);
        if (!$prestasi) {
            Response::withError(url('kelola-pegawai/prestasi'), 'Data prestasi tidak ditemukan.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('nama_prestasi', 'Nama Prestasi')
            ->required('peringkat', 'Peringkat')
            ->required('tingkat', 'Tingkat')
            ->required('kategori', 'Kategori')
            ->required('penyelenggara', 'Penyelenggara')
            ->required('tahun', 'Tahun');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        // Upload Berkas Sertifikat jika ada
        $file_sertifikat = $prestasi['file_sertifikat'];
        if (isset($_FILES['file_sertifikat']) && $_FILES['file_sertifikat']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/prestasi/sertifikat/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sertifikat']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SERTIFIKAT_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sertifikat']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_sertifikat && file_exists(BASE_PATH . $file_sertifikat)) @unlink(BASE_PATH . $file_sertifikat);
                    $file_sertifikat = '/public/uploads/prestasi/sertifikat/' . $fileName;
                }
            }
        }

        // Upload Foto Dokumentasi jika ada
        $foto_dokumentasi = $prestasi['foto_dokumentasi'];
        if (isset($_FILES['foto_dokumentasi']) && $_FILES['foto_dokumentasi']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/prestasi/foto/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['foto_dokumentasi']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = 'FOTO_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['foto_dokumentasi']['tmp_name'], $uploadDir . $fileName)) {
                    if ($foto_dokumentasi && file_exists(BASE_PATH . $foto_dokumentasi)) @unlink(BASE_PATH . $foto_dokumentasi);
                    $foto_dokumentasi = '/public/uploads/prestasi/foto/' . $fileName;
                }
            }
        }

        $db->update('pegawai_prestasi', [
            'pegawai_id' => $_POST['pegawai_id'],
            'nama_prestasi' => trim($_POST['nama_prestasi']),
            'tingkat' => $_POST['tingkat'],
            'kategori' => $_POST['kategori'],
            'peringkat' => trim($_POST['peringkat']),
            'penyelenggara' => trim($_POST['penyelenggara']),
            'tahun' => trim($_POST['tahun']),
            'tanggal_peroleh' => !empty($_POST['tanggal_peroleh']) ? $_POST['tanggal_peroleh'] : null,
            'nomor_sertifikat' => trim($_POST['nomor_sertifikat'] ?? ''),
            'file_sertifikat' => $file_sertifikat,
            'foto_dokumentasi' => $foto_dokumentasi,
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ], 'id = ?', [$id]);

        Response::withSuccess(url('kelola-pegawai/prestasi'), 'Data prestasi pegawai berhasil diperbarui.');
    }

    /**
     * Hapus Prestasi Pegawai
     */
    public static function deletePrestasi(string $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/prestasi'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $prestasi = $db->find("SELECT * FROM pegawai_prestasi WHERE id = ?", [$id]);
        if ($prestasi) {
            if ($prestasi['file_sertifikat'] && file_exists(BASE_PATH . $prestasi['file_sertifikat'])) {
                @unlink(BASE_PATH . $prestasi['file_sertifikat']);
            }
            if ($prestasi['foto_dokumentasi'] && file_exists(BASE_PATH . $prestasi['foto_dokumentasi'])) {
                @unlink(BASE_PATH . $prestasi['foto_dokumentasi']);
            }
            $db->delete('pegawai_prestasi', 'id = ?', [$id]);
        }

        Response::withSuccess(url('kelola-pegawai/prestasi'), 'Data prestasi berhasil dihapus.');
    }

    /**
     * Portofolio / Galeri Prestasi Per Pegawai
     */
    public static function prestasiPegawai(string $id): void
    {
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);
        if (!$pegawai) {
            Response::withError(url('kelola-pegawai/prestasi'), 'Data pegawai tidak ditemukan.');
            return;
        }

        $pageTitle = 'Portofolio Prestasi - ' . $pegawai['nama'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Prestasi Pegawai', 'url' => url('kelola-pegawai/prestasi')],
            ['label' => $pegawai['nama']]
        ];

        $prestasiList = $db->findAll("
            SELECT * FROM pegawai_prestasi 
            WHERE pegawai_id = ? 
            ORDER BY tahun DESC, tanggal_peroleh DESC, id DESC
        ", [$id]);

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/prestasi/detail_pegawai.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    // =========================================================================
    // RIWAYAT PELATIHAN, DIKLAT, WORKSHOP & SERTIFIKASI PEGAWAI / GURU
    // =========================================================================

    /**
     * Halaman Utama Riwayat Pelatihan Seluruh Pegawai
     */
    public static function pelatihan(): void
    {
        $db = Database::getInstance();
        $pageTitle = 'Riwayat Pelatihan & Diklat Pegawai';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Pelatihan']
        ];

        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 15;
        $offset = ($page - 1) * $limit;

        $search = trim($_GET['search'] ?? '');
        $filterPegawai = trim($_GET['pegawai_id'] ?? '');
        $filterJenis = trim($_GET['jenis'] ?? '');
        $filterTahun = trim($_GET['tahun'] ?? '');

        $where = "1=1";
        $params = [];
        $plCond = Auth::unitSqlCondition('p.unit_tugas', $params);
        if ($plCond !== '1=1') {
            $where .= " AND ({$plCond})";
        }
        $plPersonalCond = Auth::personalPegawaiSqlCondition('pp.pegawai_id', $params);
        if ($plPersonalCond !== '1=1') {
            $where .= " AND ({$plPersonalCond})";
        }

        if (!empty($search)) {
            $where .= " AND (p.nama LIKE ? OR p.niy LIKE ? OR pp.nama_pelatihan LIKE ? OR pp.penyelenggara LIKE ? OR pp.tempat LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s, $s, $s]);
        }

        if (!empty($filterPegawai)) {
            $where .= " AND pp.pegawai_id = ?";
            $params[] = $filterPegawai;
        }

        if (!empty($filterJenis)) {
            $where .= " AND pp.jenis_pelatihan = ?";
            $params[] = $filterJenis;
        }

        if (!empty($filterTahun)) {
            $where .= " AND pp.tahun = ?";
            $params[] = $filterTahun;
        }

        // Statistik (respects jenjang & personal restriction)
        $plsParams = [];
        $plsCond = Auth::unitSqlCondition('p.unit_tugas', $plsParams) . ' AND (' . Auth::personalPegawaiSqlCondition('pp.pegawai_id', $plsParams) . ')';
        $stats = [
            'total' => $db->find("SELECT COUNT(*) as c FROM pegawai_pelatihan pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE ({$plsCond})", $plsParams)['c'] ?? 0,
            'total_jp' => $db->find("SELECT COALESCE(SUM(pp.jumlah_jam), 0) as s FROM pegawai_pelatihan pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE ({$plsCond})", $plsParams)['s'] ?? 0,
            'sertifikasi' => $db->find("SELECT COUNT(*) as c FROM pegawai_pelatihan pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE pp.jenis_pelatihan = 'Sertifikasi Keahlian / Profesi' AND ({$plsCond})", $plsParams)['c'] ?? 0,
            'diklat_workshop' => $db->find("SELECT COUNT(*) as c FROM pegawai_pelatihan pp JOIN pegawai p ON pp.pegawai_id = p.id WHERE pp.jenis_pelatihan IN ('Diklat Fungsional', 'Bimtek & Workshop') AND ({$plsCond})", $plsParams)['c'] ?? 0,
        ];

        $total = $db->find("
            SELECT COUNT(*) as c 
            FROM pegawai_pelatihan pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE {$where}
        ", $params)['c'] ?? 0;

        $pelatihanList = $db->findAll("
            SELECT pp.*, 
                   p.nama AS nama_pegawai, p.gelar AS gelar_pegawai, p.niy AS niy_pegawai, p.nik AS nik_pegawai, p.foto AS foto_pegawai, p.unit_tugas AS unit_pegawai
            FROM pegawai_pelatihan pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE {$where}
            ORDER BY pp.tahun DESC, pp.tanggal_mulai DESC, pp.id DESC
            LIMIT {$limit} OFFSET {$offset}
        ", $params);

        $pegawaiList = $db->findAll("SELECT id, nama, gelar, niy, nik, foto FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/pelatihan/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Form Tambah Pelatihan Pegawai
     */
    public static function createPelatihan(): void
    {
        $db = Database::getInstance();
        $pageTitle = 'Tambah Riwayat Pelatihan';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Pelatihan', 'url' => url('kelola-pegawai/pelatihan')],
            ['label' => 'Tambah Pelatihan']
        ];

        $selectedPegawaiId = $_GET['pegawai_id'] ?? null;
        $pegawaiList = $db->findAll("SELECT id, nama, gelar, niy, nik, foto FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/pelatihan/create.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan Riwayat Pelatihan Pegawai
     */
    public static function storePelatihan(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/pelatihan'), 'Token tidak valid.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('nama_pelatihan', 'Nama Pelatihan')
            ->required('jenis_pelatihan', 'Jenis Pelatihan')
            ->required('penyelenggara', 'Penyelenggara')
            ->required('tanggal_mulai', 'Tanggal Mulai')
            ->required('tahun', 'Tahun Pelaksanaan');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        $db = Database::getInstance();

        // Upload Berkas Sertifikat jika ada
        $file_sertifikat = null;
        if (isset($_FILES['file_sertifikat']) && $_FILES['file_sertifikat']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/pelatihan/sertifikat/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sertifikat']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SERTIFIKAT_DIKLAT_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sertifikat']['tmp_name'], $uploadDir . $fileName)) {
                    $file_sertifikat = '/public/uploads/pelatihan/sertifikat/' . $fileName;
                }
            }
        }

        // Upload Foto Dokumentasi jika ada
        $foto_dokumentasi = null;
        if (isset($_FILES['foto_dokumentasi']) && $_FILES['foto_dokumentasi']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/pelatihan/foto/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['foto_dokumentasi']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = 'FOTO_DIKLAT_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['foto_dokumentasi']['tmp_name'], $uploadDir . $fileName)) {
                    $foto_dokumentasi = '/public/uploads/pelatihan/foto/' . $fileName;
                }
            }
        }

        $db->insert('pegawai_pelatihan', [
            'pegawai_id' => $_POST['pegawai_id'],
            'nama_pelatihan' => trim($_POST['nama_pelatihan']),
            'jenis_pelatihan' => $_POST['jenis_pelatihan'],
            'penyelenggara' => trim($_POST['penyelenggara']),
            'tempat' => trim($_POST['tempat'] ?? ''),
            'tahun' => trim($_POST['tahun']),
            'tanggal_mulai' => $_POST['tanggal_mulai'],
            'tanggal_selesai' => !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : null,
            'jumlah_jam' => !empty($_POST['jumlah_jam']) ? (int)$_POST['jumlah_jam'] : 0,
            'nomor_sertifikat' => trim($_POST['nomor_sertifikat'] ?? ''),
            'peran' => $_POST['peran'] ?? 'Peserta',
            'file_sertifikat' => $file_sertifikat,
            'foto_dokumentasi' => $foto_dokumentasi,
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ]);

        Response::withSuccess(url('kelola-pegawai/pelatihan'), 'Riwayat pelatihan pegawai berhasil ditambahkan.');
    }

    /**
     * Form Edit Pelatihan Pegawai
     */
    public static function editPelatihan(string $id): void
    {
        $db = Database::getInstance();
        $pelatihan = $db->find("
            SELECT pp.*, p.nama AS nama_pegawai, p.gelar AS gelar_pegawai
            FROM pegawai_pelatihan pp
            JOIN pegawai p ON pp.pegawai_id = p.id
            WHERE pp.id = ?
        ", [$id]);

        if (!$pelatihan) {
            Response::withError(url('kelola-pegawai/pelatihan'), 'Data pelatihan tidak ditemukan.');
            return;
        }

        $pageTitle = 'Edit Pelatihan - ' . $pelatihan['nama_pelatihan'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Pelatihan', 'url' => url('kelola-pegawai/pelatihan')],
            ['label' => 'Edit']
        ];

        $pegawaiList = $db->findAll("SELECT id, nama, gelar, niy, nik, foto FROM pegawai WHERE is_active = 1 ORDER BY nama ASC");

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/pelatihan/edit.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Update Pelatihan Pegawai
     */
    public static function updatePelatihan(string $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/pelatihan'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $pelatihan = $db->find("SELECT * FROM pegawai_pelatihan WHERE id = ?", [$id]);
        if (!$pelatihan) {
            Response::withError(url('kelola-pegawai/pelatihan'), 'Data pelatihan tidak ditemukan.');
            return;
        }

        $validator = Validator::make($_POST)
            ->required('pegawai_id', 'Pegawai')
            ->required('nama_pelatihan', 'Nama Pelatihan')
            ->required('jenis_pelatihan', 'Jenis Pelatihan')
            ->required('penyelenggara', 'Penyelenggara')
            ->required('tanggal_mulai', 'Tanggal Mulai')
            ->required('tahun', 'Tahun Pelaksanaan');

        if ($validator->fails()) {
            Response::backWithErrors($validator->errors(), $_POST);
            return;
        }

        // Upload Berkas Sertifikat jika ada
        $file_sertifikat = $pelatihan['file_sertifikat'];
        if (isset($_FILES['file_sertifikat']) && $_FILES['file_sertifikat']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/pelatihan/sertifikat/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['file_sertifikat']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['pdf', 'jpg', 'jpeg', 'png'])) {
                $fileName = 'SERTIFIKAT_DIKLAT_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['file_sertifikat']['tmp_name'], $uploadDir . $fileName)) {
                    if ($file_sertifikat && file_exists(BASE_PATH . $file_sertifikat)) @unlink(BASE_PATH . $file_sertifikat);
                    $file_sertifikat = '/public/uploads/pelatihan/sertifikat/' . $fileName;
                }
            }
        }

        // Upload Foto Dokumentasi jika ada
        $foto_dokumentasi = $pelatihan['foto_dokumentasi'];
        if (isset($_FILES['foto_dokumentasi']) && $_FILES['foto_dokumentasi']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = BASE_PATH . '/public/uploads/pelatihan/foto/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileExt = strtolower(pathinfo($_FILES['foto_dokumentasi']['name'], PATHINFO_EXTENSION));
            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'webp'])) {
                $fileName = 'FOTO_DIKLAT_' . time() . '_' . rand(100,999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['foto_dokumentasi']['tmp_name'], $uploadDir . $fileName)) {
                    if ($foto_dokumentasi && file_exists(BASE_PATH . $foto_dokumentasi)) @unlink(BASE_PATH . $foto_dokumentasi);
                    $foto_dokumentasi = '/public/uploads/pelatihan/foto/' . $fileName;
                }
            }
        }

        $db->update('pegawai_pelatihan', [
            'pegawai_id' => $_POST['pegawai_id'],
            'nama_pelatihan' => trim($_POST['nama_pelatihan']),
            'jenis_pelatihan' => $_POST['jenis_pelatihan'],
            'penyelenggara' => trim($_POST['penyelenggara']),
            'tempat' => trim($_POST['tempat'] ?? ''),
            'tahun' => trim($_POST['tahun']),
            'tanggal_mulai' => $_POST['tanggal_mulai'],
            'tanggal_selesai' => !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : null,
            'jumlah_jam' => !empty($_POST['jumlah_jam']) ? (int)$_POST['jumlah_jam'] : 0,
            'nomor_sertifikat' => trim($_POST['nomor_sertifikat'] ?? ''),
            'peran' => $_POST['peran'] ?? 'Peserta',
            'file_sertifikat' => $file_sertifikat,
            'foto_dokumentasi' => $foto_dokumentasi,
            'keterangan' => trim($_POST['keterangan'] ?? '')
        ], 'id = ?', [$id]);

        Response::withSuccess(url('kelola-pegawai/pelatihan'), 'Data riwayat pelatihan pegawai berhasil diperbarui.');
    }

    /**
     * Hapus Riwayat Pelatihan Pegawai
     */
    public static function deletePelatihan(string $id): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('kelola-pegawai/pelatihan'), 'Token tidak valid.');
            return;
        }

        $db = Database::getInstance();
        $pelatihan = $db->find("SELECT * FROM pegawai_pelatihan WHERE id = ?", [$id]);
        if ($pelatihan) {
            if ($pelatihan['file_sertifikat'] && file_exists(BASE_PATH . $pelatihan['file_sertifikat'])) {
                @unlink(BASE_PATH . $pelatihan['file_sertifikat']);
            }
            if ($pelatihan['foto_dokumentasi'] && file_exists(BASE_PATH . $pelatihan['foto_dokumentasi'])) {
                @unlink(BASE_PATH . $pelatihan['foto_dokumentasi']);
            }
            $db->delete('pegawai_pelatihan', 'id = ?', [$id]);
        }

        Response::withSuccess(url('kelola-pegawai/pelatihan'), 'Data riwayat pelatihan berhasil dihapus.');
    }

    /**
     * Portofolio Pelatihan & Diklat Per Pegawai
     */
    public static function pelatihanPegawai(string $id): void
    {
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);
        if (!$pegawai) {
            Response::withError(url('kelola-pegawai/pelatihan'), 'Data pegawai tidak ditemukan.');
            return;
        }

        $pageTitle = 'Portofolio Pelatihan - ' . $pegawai['nama'];
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Riwayat Pelatihan', 'url' => url('kelola-pegawai/pelatihan')],
            ['label' => $pegawai['nama']]
        ];

        $pelatihanList = $db->findAll("
            SELECT * FROM pegawai_pelatihan 
            WHERE pegawai_id = ? 
            ORDER BY tahun DESC, tanggal_mulai DESC, id DESC
        ", [$id]);

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/pelatihan/detail_pegawai.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Cetak Curriculum Vitae (CV) Pegawai Format F4
     */
    public static function cetakCv(string $id): void
    {
        $db = Database::getInstance();
        self::ensurePendidikanIjazahColumn();
        self::ensureRekeningColumns();
        $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ?", [$id]);

        if (!$pegawai) {
            Response::withError(url('kelola-pegawai'), 'Data pegawai tidak ditemukan.');
            return;
        }

        $pageTitle = 'Curriculum Vitae - ' . $pegawai['nama'];

        // 1. Pendidikan
        $pendidikan = $db->findAll("SELECT * FROM pegawai_pendidikan WHERE pegawai_id = ? ORDER BY id ASC", [$id]);

        // 2. Susunan Anggota Keluarga
        $keluargaList = $db->findAll("SELECT * FROM pegawai_keluarga WHERE pegawai_id = ? ORDER BY id ASC", [$id]);

        // 3. Keahlian & Keterampilan (Skill)
        $skillList = $db->findAll("SELECT * FROM pegawai_skill WHERE pegawai_id = ? ORDER BY kategori ASC, id ASC", [$id]);

        // 4. Riwayat Karir
        $karirList = $db->findAll("SELECT * FROM pegawai_karir WHERE pegawai_id = ? ORDER BY tmt_mulai DESC, id DESC", [$id]);

        // 5. Riwayat Prestasi
        $prestasiList = $db->findAll("SELECT * FROM pegawai_prestasi WHERE pegawai_id = ? ORDER BY tahun DESC, tanggal_peroleh DESC, id DESC", [$id]);

        // 6. Riwayat Pelatihan
        $pelatihanList = $db->findAll("SELECT * FROM pegawai_pelatihan WHERE pegawai_id = ? ORDER BY tahun DESC, tanggal_mulai DESC, id DESC", [$id]);

        // 5. Penugasan Aktif
        $activePenugasan = $db->find("
            SELECT pp.*, pg.nama_grup, pg.no_sk, pg.tanggal_sk, pg.penandatangan_nama, pg.penandatangan_jabatan
            FROM pegawai_penugasan pp
            JOIN penugasan_grup pg ON pp.grup_id = pg.id
            WHERE pp.pegawai_id = ? AND pg.is_active = 1 AND pp.status = 'Aktif'
            LIMIT 1
        ", [$id]);

        // Settings
        $sysSettings = $db->findAll("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        foreach ($sysSettings as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $penandatanganNama = $activePenugasan['penandatangan_nama'] ?? ($settings['penandatangan_sk_nama'] ?? 'H. Ahmad Dahlan, S.Pd., M.M.');
        $penandatanganJabatan = $activePenugasan['penandatangan_jabatan'] ?? ($settings['penandatangan_sk_jabatan'] ?? 'Ketua Yayasan Bina Insan Paripurna');

        include MODULES_PATH . '/kelola-pegawai/views/cetak_cv.php';
    }

    /**
     * Format data profil pegawai menjadi struktur seragam untuk fitur jurnal personal.
     */
    private static function formatPersonalTeacherRow(array $pegawai, ?array $user, bool $isPreview): array
    {
        $foto = !empty($pegawai['foto']) ? $pegawai['foto'] : ($user['avatar'] ?? null);
        return [
            'id' => (int)$pegawai['id'],
            'pegawai_id' => (int)$pegawai['id'],
            'user_id' => (int)($user['id'] ?? 0),
            'name' => !empty($pegawai['nama']) ? $pegawai['nama'] : ($user['full_name'] ?? 'Guru'),
            'nip' => !empty($pegawai['niy']) ? $pegawai['niy'] : (!empty($pegawai['nik']) ? $pegawai['nik'] : '-'),
            'role' => !empty($pegawai['jabatan']) ? $pegawai['jabatan'] : 'Wali Kelas & Guru Pengajar',
            'unit_tugas' => $pegawai['unit_tugas'] ?? '-',
            'status' => !empty($pegawai['status_pegawai']) ? $pegawai['status_pegawai'] : 'Pegawai Aktif',
            'email' => $pegawai['email'] ?: ($user['email'] ?? '-'),
            'phone' => !empty($pegawai['no_wa']) ? $pegawai['no_wa'] : ($user['phone'] ?? '-'),
            'avatar' => $foto ? Auth::resolvePhotoUrl($foto) : null,
            'academicYear' => defined('SYS_TAHUN_AKADEMIK_NAME') ? SYS_TAHUN_AKADEMIK_NAME : '2026/2027 Ganjil',
            'is_preview' => $isPreview,
        ];
    }

    /**
     * Selesaikan profil pegawai/guru untuk pengguna yang sedang login.
     * Hanya Super Admin yang diizinkan memilih preview guru lain secara eksplisit.
     */
    public static function resolvePersonalTeacher(?int $overrideGuruId = null): array
    {
        $user = Auth::user();
        $db = Database::getInstance();

        if ($overrideGuruId !== null && $overrideGuruId > 0 && Auth::isSuperAdmin()) {
            $previewPegawai = $db->find("SELECT * FROM pegawai WHERE id = ? LIMIT 1", [$overrideGuruId]);
            if ($previewPegawai) {
                return self::formatPersonalTeacherRow($previewPegawai, $user, true);
            }
        }

        if (!$user) {
            return [
                'id' => null,
                'pegawai_id' => null,
                'user_id' => null,
                'name' => 'Guru',
                'nip' => '-',
                'role' => 'Tenaga Pendidik',
                'unit_tugas' => '-',
                'status' => 'Aktif',
                'email' => '-',
                'phone' => '-',
                'avatar' => null,
                'academicYear' => defined('SYS_TAHUN_AKADEMIK_NAME') ? SYS_TAHUN_AKADEMIK_NAME : '2026/2027 Ganjil',
                'is_preview' => false,
            ];
        }

        $uid = (int)($user['id'] ?? 0);
        $pegawai = null;

        if (!empty($user['email'])) {
            $pegawai = $db->find("SELECT * FROM pegawai WHERE email = ? LIMIT 1", [$user['email']]);
        }
        if (!$pegawai && !empty($user['full_name'])) {
            $pegawai = $db->find("SELECT * FROM pegawai WHERE nama = ? LIMIT 1", [$user['full_name']]);
            if (!$pegawai) {
                $pegawai = $db->find("SELECT * FROM pegawai WHERE nama LIKE ? LIMIT 1", ['%' . $user['full_name'] . '%']);
            }
        }
        if (!$pegawai && !empty($user['phone'])) {
            $pegawai = $db->find("SELECT * FROM pegawai WHERE no_wa = ? LIMIT 1", [$user['phone']]);
        }
        if (!$pegawai && !empty($user['username'])) {
            $cleanName = str_replace(['.', '_', '-'], ' ', $user['username']);
            $pegawai = $db->find("SELECT * FROM pegawai WHERE nama LIKE ? LIMIT 1", ['%' . $cleanName . '%']);
        }

        $isPreviewDefault = false;
        if (!$pegawai && (Auth::hasRole('super_admin') || $uid === 1)) {
            $pegawai = $db->find("SELECT * FROM pegawai WHERE id = 17 LIMIT 1");
            if ($pegawai) {
                $isPreviewDefault = true;
            }
        }

        if ($pegawai) {
            return self::formatPersonalTeacherRow($pegawai, $user, $isPreviewDefault);
        }

        return [
            'id' => null,
            'pegawai_id' => null,
            'user_id' => $uid,
            'name' => !empty($user['full_name']) ? $user['full_name'] : 'Guru',
            'nip' => '-',
            'role' => Auth::hasRole('super_admin') ? 'Super Administrator' : 'Guru Pengajar',
            'unit_tugas' => '-',
            'status' => 'Pegawai Aktif',
            'email' => $user['email'] ?? '-',
            'phone' => $user['phone'] ?? '-',
            'avatar' => Auth::avatar(),
            'academicYear' => defined('SYS_TAHUN_AKADEMIK_NAME') ? SYS_TAHUN_AKADEMIK_NAME : '2026/2027 Ganjil',
            'is_preview' => false,
        ];
    }

    /**
     * Kumpulkan seluruh konteks jadwal, kelas, KPI, dan riwayat jurnal personal
     * untuk digunakan oleh modul Kepegawaian (/kelola-pegawai/jurnal) maupun tab Jurnal Saya di Kelola Jurnal Guru.
     */
    public static function buildPersonalJurnalContext(?int $explicitPreviewGuruId = null, array $filters = []): array
    {
        $db = Database::getInstance();
        $pdo = $db->getConnection();

        $myTeacher = self::resolvePersonalTeacher($explicitPreviewGuruId);
        $pegawaiId = !empty($myTeacher['pegawai_id']) ? (int)$myTeacher['pegawai_id'] : null;
        $userId = !empty($myTeacher['user_id']) ? (int)$myTeacher['user_id'] : null;
        $teacherName = trim((string)($myTeacher['name'] ?? 'Guru'));

        $indonesianDays = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $todayName = $indonesianDays[date('l')] ?? 'Senin';
        $todayDate = date('Y-m-d');

        $allSchedules = PortalGuruController::getTeacherSchedules($pegawaiId, $teacherName);
        $todaySchedules = array_values(array_filter(
            $allSchedules,
            static fn($s) => ($s['hari'] ?? '') === $todayName
        ));

        $teacherClasses = PortalGuruController::getTeacherClasses($pegawaiId, $teacherName);
        $classOptions = array_keys($teacherClasses);
        $subjectOptions = [];

        foreach ($teacherClasses as $cInfo) {
            foreach ($cInfo['subjects'] ?? [] as $sb) {
                if (!empty($sb) && !in_array($sb, $subjectOptions, true)) {
                    $subjectOptions[] = $sb;
                }
            }
        }
        foreach ($allSchedules as $sch) {
            if (!empty($sch['class']) && !in_array($sch['class'], $classOptions, true)) {
                $classOptions[] = $sch['class'];
            }
            if (!empty($sch['subject']) && !in_array($sch['subject'], $subjectOptions, true)) {
                $subjectOptions[] = $sch['subject'];
            }
        }

        // Lengkapi opsi kelas & mapel jika guru belum memiliki jadwal/penugasan formal
        if (empty($classOptions)) {
            try {
                $classOptions = $pdo->query("SELECT DISTINCT nama_kelas FROM kelas WHERE nama_kelas IS NOT NULL AND nama_kelas != '' ORDER BY nama_kelas ASC")->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $e) {}
        }
        if (empty($subjectOptions)) {
            try {
                $subjectOptions = $pdo->query("SELECT DISTINCT nama_mapel FROM master_mata_pelajaran WHERE is_active = 1 AND nama_mapel IS NOT NULL AND nama_mapel != '' ORDER BY nama_mapel ASC")->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $e) {}
        }

        // Kepemilikan jurnal milik akun yang login (prioritas pegawai_id, fallback user_id bila tidak terhubung pegawai, serta nama_guru)
        $ownerClauses = [];
        $ownerParams = [];
        $primaryOwnerId = ($pegawaiId && $pegawaiId > 0) ? $pegawaiId : (($userId && $userId > 0 && empty($myTeacher['is_preview'])) ? $userId : 0);
        if ($primaryOwnerId > 0) {
            $ownerClauses[] = "jm.guru_id = ?";
            $ownerParams[] = $primaryOwnerId;
        }
        if ($teacherName !== '') {
            $ownerClauses[] = "LOWER(TRIM(jm.nama_guru)) = LOWER(TRIM(?))";
            $ownerParams[] = $teacherName;
        }
        $ownerSql = !empty($ownerClauses) ? ('(' . implode(' OR ', $ownerClauses) . ')') : '1=0';

        // KPI personal guru (tanpa filter pencarian)
        $myKpiStats = ['total_sesi' => 0, 'total_jp' => 0, 'hari_ini_db' => 0];
        try {
            $stmtKpi = $pdo->prepare("
                SELECT 
                    COUNT(*) AS total_sesi,
                    COALESCE(SUM(jm.jumlah_jp), 0) AS total_jp,
                    SUM(CASE WHEN jm.tanggal = ? THEN 1 ELSE 0 END) AS hari_ini_db
                FROM jurnal_mengajar jm
                WHERE {$ownerSql}
            ");
            $stmtKpi->execute(array_merge([$todayDate], $ownerParams));
            $rowKpi = $stmtKpi->fetch(PDO::FETCH_ASSOC);
            if ($rowKpi) {
                $myKpiStats = [
                    'total_sesi' => (int)($rowKpi['total_sesi'] ?? 0),
                    'total_jp' => (int)($rowKpi['total_jp'] ?? 0),
                    'hari_ini_db' => (int)($rowKpi['hari_ini_db'] ?? 0),
                ];
            }
        } catch (Throwable $e) {}

        // Query riwayat jurnal pribadi sesuai filter
        $filterSearch = trim((string)($filters['search'] ?? ''));
        $filterKelas = trim((string)($filters['kelas'] ?? ''));
        $filterStart = trim((string)($filters['start_date'] ?? ''));
        $filterEnd = trim((string)($filters['end_date'] ?? ''));

        $whereParts = [$ownerSql];
        $queryParams = $ownerParams;

        if ($filterSearch !== '') {
            $whereParts[] = "(jm.kode_jurnal LIKE ? OR jm.materi_pokok LIKE ? OR jm.uraian_kegiatan LIKE ? OR jm.mata_pelajaran LIKE ? OR jm.kelas LIKE ?)";
            $sp = '%' . $filterSearch . '%';
            array_push($queryParams, $sp, $sp, $sp, $sp, $sp);
        }
        if ($filterKelas !== '') {
            $whereParts[] = "jm.kelas = ?";
            $queryParams[] = $filterKelas;
        }
        if ($filterStart !== '') {
            $whereParts[] = "jm.tanggal >= ?";
            $queryParams[] = $filterStart;
        }
        if ($filterEnd !== '') {
            $whereParts[] = "jm.tanggal <= ?";
            $queryParams[] = $filterEnd;
        }

        $myJournalList = [];
        try {
            $whereSql = implode(' AND ', $whereParts);
            $stmtList = $pdo->prepare("
                SELECT jm.*, jp.jam_mulai, jp.jam_selesai, jp.ruangan
                FROM jurnal_mengajar jm
                LEFT JOIN jadwal_pelajaran jp ON jm.jadwal_id = jp.id
                WHERE {$whereSql}
                ORDER BY jm.tanggal DESC, jm.jam_ke ASC, jm.id DESC
                LIMIT 150
            ");
            $stmtList->execute($queryParams);
            $myJournalList = $stmtList->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}

        // Daftar semua guru aktif untuk mode pratinjau Super Admin
        $previewGuruList = [];
        if (Auth::isSuperAdmin()) {
            try {
                $previewGuruList = $pdo->query("
                    SELECT id, nama, niy, nik, jabatan
                    FROM pegawai
                    WHERE (status_pegawai != 'Keluar' OR status_pegawai IS NULL) AND is_active = 1
                    ORDER BY nama ASC
                ")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {}
        }

        $todayScheduleFilled = count(array_filter($todaySchedules, static fn($s) => !empty($s['has_jurnal'])));

        return [
            'myTeacher' => $myTeacher,
            'myTodayName' => $todayName,
            'myTodayDate' => $todayDate,
            'myAllSchedules' => $allSchedules,
            'myTodaySchedules' => $todaySchedules,
            'myTeacherClasses' => $teacherClasses,
            'myClassOptions' => array_values($classOptions),
            'mySubjectOptions' => array_values($subjectOptions),
            'myJournalList' => $myJournalList,
            'myKpi' => [
                'jadwal_hari_ini' => count($todaySchedules),
                'terisi_hari_ini' => max($todayScheduleFilled, (int)$myKpiStats['hari_ini_db']),
                'total_sesi_saya' => (int)$myKpiStats['total_sesi'],
                'total_jp_saya' => (int)$myKpiStats['total_jp'],
                'kelas_diampu' => count($teacherClasses),
            ],
            'myFilters' => [
                'search' => $filterSearch,
                'kelas' => $filterKelas,
                'start_date' => $filterStart,
                'end_date' => $filterEnd,
            ],
            'myPreviewGuruList' => $previewGuruList,
        ];
    }

    /**
     * Halaman Kepegawaian: Isi Jurnal & Data Jurnal Saya (Personal Pegawai/Guru yang Login)
     */
    public static function jurnalSaya(): void
    {
        $pageTitle = 'Isi Jurnal & Data Jurnal Saya';
        $breadcrumbs = [
            ['label' => 'Kelola Pegawai', 'url' => url('kelola-pegawai')],
            ['label' => 'Isi Jurnal & Jurnal Saya']
        ];

        $previewGuruId = (Auth::isSuperAdmin() && !empty($_GET['guru_id'])) ? (int)$_GET['guru_id'] : null;
        $ctx = self::buildPersonalJurnalContext($previewGuruId, [
            'search' => $_GET['search'] ?? '',
            'kelas' => $_GET['kelas'] ?? '',
            'start_date' => $_GET['start_date'] ?? '',
            'end_date' => $_GET['end_date'] ?? '',
        ]);

        extract($ctx);
        $personalFormAction = url('kelola-pegawai/jurnal/store');
        $personalFilterAction = url('kelola-pegawai/jurnal');
        $personalReturnUrl = 'kelola-pegawai/jurnal' . ($previewGuruId ? ('?guru_id=' . $previewGuruId) : '');
        $personalTabMode = false;

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/jurnal/index.php';
        $content = ob_get_clean();
        $customSidebar = MODULES_PATH . '/kelola-pegawai/views/sidebar.php';
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan / Perbarui Jurnal Mengajar Personal (Wajib Hari H) + Presensi Siswa Real-Time
     */
    public static function storeJurnalSaya(): void
    {
        $rawReturn = trim((string)($_POST['return_url'] ?? 'kelola-pegawai/jurnal'));
        $allowedBase = str_starts_with($rawReturn, 'kelola-jurnal-guru') ? 'kelola-jurnal-guru?tab=jurnal_saya' : 'kelola-pegawai/jurnal';

        $previewGuruId = (Auth::isSuperAdmin() && !empty($_POST['preview_guru_id'])) ? (int)$_POST['preview_guru_id'] : null;
        $redirectTarget = url($allowedBase . ($previewGuruId ? ((str_contains($allowedBase, '?') ? '&' : '?') . (str_starts_with($allowedBase, 'kelola-jurnal-guru') ? 'my_guru_id=' : 'guru_id=') . $previewGuruId) : ''));

        if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
            Response::redirect($redirectTarget, 'Token keamanan tidak valid. Silakan muat ulang halaman.', 'error');
            return;
        }

        $teacher = self::resolvePersonalTeacher($previewGuruId);
        $guruId = !empty($teacher['pegawai_id']) ? (int)$teacher['pegawai_id'] : (int)Auth::id();
        $namaGuru = trim((string)($teacher['name'] ?? Auth::name() ?? 'Guru'));

        $jurnalId = !empty($_POST['jurnal_id']) ? (int)$_POST['jurnal_id'] : null;
        $jadwalId = !empty($_POST['jadwal_id']) ? (int)$_POST['jadwal_id'] : null;
        $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
        $kelas = trim($_POST['kelas'] ?? '');
        $mapel = trim($_POST['mata_pelajaran'] ?? '');
        $jamKe = trim($_POST['jam_ke'] ?? '1-2');
        $jumlahJp = max(1, min(12, (int)($_POST['jumlah_jp'] ?? 2)));
        $materi = trim($_POST['materi_pokok'] ?? '');
        $kegiatan = trim($_POST['uraian_kegiatan'] ?? '');
        $catatan = trim($_POST['catatan_kelas'] ?? '');
        $kehadiran = trim($_POST['kehadiran_summary'] ?? 'Semua Siswa Hadir');

        if ($kelas === '' || $mapel === '' || $materi === '') {
            Response::redirect($redirectTarget, 'Kelas, Mata Pelajaran, dan Materi Pokok wajib diisi.', 'error');
            return;
        }

        $indonesianDays = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $todayName = $indonesianDays[date('l')] ?? 'Senin';
        $todayDate = date('Y-m-d');

        // Aturan Hari H: jurnal hanya boleh diisi/diubah untuk tanggal hari ini
        if ($tanggal !== $todayDate) {
            Response::redirect(
                $redirectTarget,
                'Pengisian jurnal KBM hanya diperbolehkan untuk hari ini (' . $todayName . ', ' . date('d/m/Y') . ').',
                'error'
            );
            return;
        }

        $db = Database::getInstance();
        $pdo = $db->getConnection();

        if ($jadwalId) {
            $checkJadwal = $db->find("SELECT hari, nama_kelas FROM jadwal_pelajaran WHERE id = ? LIMIT 1", [$jadwalId]);
            if ($checkJadwal && strcasecmp(trim((string)$checkJadwal['hari']), $todayName) !== 0) {
                Response::redirect(
                    $redirectTarget,
                    'Jadwal ' . ($checkJadwal['nama_kelas'] ?? $kelas) . ' terjadwal pada hari ' . $checkJadwal['hari'] . ', sehingga hanya dapat diisi pada hari tersebut.',
                    'error'
                );
                return;
            }
        }

        $siswaStatuses = $_POST['siswa_status'] ?? [];
        if (!empty($siswaStatuses) && is_array($siswaStatuses)) {
            $h = 0; $s = 0; $i = 0; $a = 0;
            foreach ($siswaStatuses as $stVal) {
                if ($stVal === 'H') $h++;
                elseif ($stVal === 'S') $s++;
                elseif ($stVal === 'I') $i++;
                elseif ($stVal === 'A') $a++;
            }
            $tot = count($siswaStatuses);
            if ($tot > 0) {
                if ($s + $i + $a === 0) {
                    $kehadiran = "{$tot}/{$tot} Hadir Lengkap";
                } else {
                    $parts = ["{$h} Hadir"];
                    if ($s > 0) $parts[] = "{$s} Sakit";
                    if ($i > 0) $parts[] = "{$i} Izin";
                    if ($a > 0) $parts[] = "{$a} Alpa";
                    $kehadiran = "{$tot} Siswa (" . implode(', ', $parts) . ")";
                }
            }
        }

        try {
            $pdo->beginTransaction();

            // Cek apakah update jurnal hari ini milik pengguna yang login
            $existingId = null;
            if ($jurnalId) {
                $ownedRow = $db->find(
                    "SELECT id FROM jurnal_mengajar WHERE id = ? AND tanggal = ? AND (guru_id = ? OR LOWER(TRIM(nama_guru)) = LOWER(TRIM(?))) LIMIT 1",
                    [$jurnalId, $todayDate, $guruId, $namaGuru]
                );
                if ($ownedRow) {
                    $existingId = (int)$ownedRow['id'];
                }
            } elseif ($jadwalId) {
                $sameScheduleRow = $db->find(
                    "SELECT id FROM jurnal_mengajar WHERE jadwal_id = ? AND tanggal = ? AND (guru_id = ? OR LOWER(TRIM(nama_guru)) = LOWER(TRIM(?))) LIMIT 1",
                    [$jadwalId, $todayDate, $guruId, $namaGuru]
                );
                if ($sameScheduleRow) {
                    $existingId = (int)$sameScheduleRow['id'];
                }
            }

            if ($existingId) {
                $db->update('jurnal_mengajar', [
                    'jadwal_id'         => $jadwalId,
                    'kelas'             => $kelas,
                    'mata_pelajaran'    => $mapel,
                    'jam_ke'            => $jamKe,
                    'jumlah_jp'         => $jumlahJp,
                    'materi_pokok'      => $materi,
                    'uraian_kegiatan'   => $kegiatan,
                    'catatan_kelas'     => $catatan,
                    'kehadiran_summary' => $kehadiran,
                    'status'            => 'selesai',
                    'updated_at'        => date('Y-m-d H:i:s'),
                ], 'id = ?', [$existingId]);
                $msg = 'Jurnal mengajar hari ini berhasil diperbarui!';
            } else {
                $kodeJurnal = 'JRN-' . date('Ymd', strtotime($tanggal)) . '-' . strtoupper(substr(uniqid('', true), -4));
                $db->insert('jurnal_mengajar', [
                    'kode_jurnal'       => $kodeJurnal,
                    'jadwal_id'         => $jadwalId,
                    'guru_id'           => $guruId,
                    'nama_guru'         => $namaGuru,
                    'kelas'             => $kelas,
                    'mata_pelajaran'    => $mapel,
                    'tanggal'           => $tanggal,
                    'jam_ke'            => $jamKe,
                    'jumlah_jp'         => $jumlahJp,
                    'materi_pokok'      => $materi,
                    'uraian_kegiatan'   => $kegiatan,
                    'catatan_kelas'     => $catatan,
                    'kehadiran_summary' => $kehadiran,
                    'status'            => 'selesai',
                    'created_at'        => date('Y-m-d H:i:s'),
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
                $msg = 'Jurnal mengajar berhasil disimpan!';
            }

            // Sinkronisasi presensi siswa ke presensi_kelas & presensi_kelas_detail
            if (!empty($siswaStatuses) && is_array($siswaStatuses)) {
                $cleanKls = trim(preg_replace('/^kelas\s+/i', '', $kelas));
                $existingPres = $db->find("
                    SELECT id FROM presensi_kelas
                    WHERE (kelas = ? OR kelas = ? OR REPLACE(kelas, 'Kelas ', '') = ?)
                      AND tanggal = ?
                      AND LOWER(TRIM(mata_pelajaran)) = LOWER(TRIM(?))
                      AND (guru_id = ? OR guru_id = 0)
                    LIMIT 1
                ", [$kelas, $cleanKls, $cleanKls, $tanggal, $mapel, $guruId]);

                if ($existingPres) {
                    $presensiId = (int)$existingPres['id'];
                    $db->update('presensi_kelas', [
                        'guru_id'        => $guruId,
                        'jam_ke'         => $jamKe,
                        'jp'             => $jumlahJp,
                        'catatan'        => $catatan ?: $kehadiran,
                        'waktu_presensi' => date('H:i:s'),
                        'updated_at'     => date('Y-m-d H:i:s'),
                    ], 'id = ?', [$presensiId]);
                    $pdo->prepare("DELETE FROM presensi_kelas_detail WHERE presensi_kelas_id = ?")->execute([$presensiId]);
                } else {
                    $presensiId = $db->insert('presensi_kelas', [
                        'guru_id'        => $guruId,
                        'kelas'          => $kelas,
                        'mata_pelajaran' => $mapel,
                        'tanggal'        => $tanggal,
                        'jam_ke'         => $jamKe,
                        'role_mengajar'  => 'PIC',
                        'jp'             => $jumlahJp,
                        'tipe_presensi'  => 'mapel',
                        'catatan'        => $catatan ?: $kehadiran,
                        'created_by'     => (int)Auth::id() ?: 1,
                        'waktu_presensi' => date('H:i:s'),
                        'created_at'     => date('Y-m-d H:i:s'),
                        'updated_at'     => date('Y-m-d H:i:s'),
                    ]);
                }

                $siswaIds = array_map('intval', array_keys($siswaStatuses));
                $namesMap = [];
                if (!empty($siswaIds)) {
                    $placeholders = implode(',', array_fill(0, count($siswaIds), '?'));
                    $sRows = $db->findAll("SELECT id, COALESCE(nama_lengkap, nama) AS nama FROM siswa WHERE id IN ({$placeholders})", $siswaIds);
                    foreach ($sRows as $sr) {
                        $namesMap[(int)$sr['id']] = $sr['nama'];
                    }
                }

                $nowTs = date('Y-m-d H:i:s');
                $valGroups = [];
                $batchParams = [];
                foreach ($siswaStatuses as $sIdRaw => $stVal) {
                    $sId = (int)$sIdRaw;
                    if ($sId <= 0) continue;
                    $valGroups[] = '(?, ?, ?, ?, ?)';
                    $batchParams[] = $presensiId;
                    $batchParams[] = $sId;
                    $batchParams[] = $namesMap[$sId] ?? "Siswa #{$sId}";
                    $batchParams[] = in_array($stVal, ['H', 'S', 'I', 'A'], true) ? $stVal : 'H';
                    $batchParams[] = $nowTs;
                }
                if (!empty($valGroups)) {
                    $stmtBatch = $pdo->prepare(
                        "INSERT INTO presensi_kelas_detail (presensi_kelas_id, siswa_id, nama_siswa, status, created_at) VALUES " . implode(', ', $valGroups)
                    );
                    $stmtBatch->execute($batchParams);
                }
            }

            $pdo->commit();
            Response::redirect($redirectTarget, $msg, 'success');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('storeJurnalSaya error: ' . $e->getMessage());
            Response::redirect($redirectTarget, 'Gagal menyimpan jurnal: ' . $e->getMessage(), 'error');
        }
    }

    /**
     * API Siswa per Kelas + Status Presensi Hari Ini (untuk Modal Isi Jurnal Saya)
     */
    public static function apiSiswaKelasJurnal(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Content-Type: application/json; charset=utf-8');

        try {
            $db = Database::getInstance();
            $className = trim($_GET['kelas'] ?? '');
            $mapel = trim($_GET['mapel'] ?? '');
            $tanggal = trim($_GET['tanggal'] ?? date('Y-m-d'));

            if ($className === '') {
                echo json_encode(['success' => false, 'message' => 'Kelas tidak ditentukan.']);
                exit;
            }

            $cleanName = trim(preg_replace('/^kelas\s+/i', '', $className));

            $students = $db->findAll("
                SELECT id, nisn, nis, COALESCE(nama_lengkap, nama) AS nama, jenis_kelamin
                FROM siswa
                WHERE (kelas = ? OR kelas = ? OR REPLACE(kelas, 'Kelas ', '') = ?)
                  AND (is_active = 1 OR is_active IS NULL OR status_siswa = 'Aktif')
                ORDER BY COALESCE(nama_lengkap, nama) ASC
            ", [$className, $cleanName, $cleanName]);

            $savedMap = [];
            try {
                $presensiHeader = null;
                if ($mapel !== '') {
                    $presensiHeader = $db->find("
                        SELECT id FROM presensi_kelas
                        WHERE (kelas = ? OR kelas = ? OR REPLACE(kelas, 'Kelas ', '') = ?)
                          AND tanggal = ?
                          AND LOWER(TRIM(mata_pelajaran)) = LOWER(TRIM(?))
                        ORDER BY id DESC LIMIT 1
                    ", [$className, $cleanName, $cleanName, $tanggal, $mapel]);
                }
                if (!$presensiHeader) {
                    $presensiHeader = $db->find("
                        SELECT id FROM presensi_kelas
                        WHERE (kelas = ? OR kelas = ? OR REPLACE(kelas, 'Kelas ', '') = ?)
                          AND tanggal = ?
                        ORDER BY id DESC LIMIT 1
                    ", [$className, $cleanName, $cleanName, $tanggal]);
                }

                if ($presensiHeader) {
                    $detailRows = $db->findAll(
                        "SELECT siswa_id, status FROM presensi_kelas_detail WHERE presensi_kelas_id = ?",
                        [(int)$presensiHeader['id']]
                    );
                    foreach ($detailRows as $dr) {
                        $savedMap[(int)$dr['siswa_id']] = $dr['status'];
                    }
                }
            } catch (Throwable $pe) {}

            foreach ($students as &$st) {
                $stId = (int)$st['id'];
                $st['saved_status'] = $savedMap[$stId] ?? 'H';
            }
            unset($st);

            echo json_encode([
                'success' => true,
                'kelas' => $className,
                'total' => count($students),
                'has_saved_attendance' => !empty($savedMap),
                'data' => $students,
            ]);
            exit;
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    }

    /**
     * Helper bersama untuk menyimpan input / perubahan data pribadi pegawai dari akun e-Portal (Web & Mobile).
     * Hanya memperbarui field data pribadi & rekening BSI (tidak mengubah data kepegawaian/SK/unit/jabatan).
     */
    public static function saveSelfProfileData(int $userId, ?int $existingPegawaiId, array $post, array $files = []): array
    {
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        self::ensurePendidikanIjazahColumn();

        $nama = trim((string)($post['nama'] ?? ''));
        if ($nama === '') {
            throw new Exception('Nama lengkap wajib diisi.');
        }

        $nik = preg_replace('/[^0-9]/', '', trim((string)($post['nik'] ?? '')));
        if ($nik !== '' && strlen($nik) !== 16) {
            throw new Exception('NIK (KTP) harus terdiri dari 16 digit angka (atau kosongkan sementara).');
        }

        $noRekening = self::sanitizeNoRekening($post['no_rekening'] ?? '');
        $jenisKelamin = (($post['jenis_kelamin'] ?? 'L') === 'P') ? 'P' : 'L';
        $tglLahir = trim((string)($post['tanggal_lahir'] ?? ''));
        if ($tglLahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLahir)) {
            $tglLahir = '';
        }

        $pegawai = ($existingPegawaiId && $existingPegawaiId > 0)
            ? $db->find("SELECT * FROM pegawai WHERE id = ? LIMIT 1", [$existingPegawaiId])
            : null;

        // Upload foto profil jika ada
        $fotoPath = $pegawai['foto'] ?? null;
        if (isset($files['foto']) && ($files['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($files['foto']['name'])) {
            $size = (int)($files['foto']['size'] ?? 0);
            $ext = strtolower(pathinfo((string)$files['foto']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                throw new Exception('Format foto profil harus PNG, JPG, JPEG, atau WEBP.');
            }
            if ($size > 4 * 1024 * 1024) {
                throw new Exception('Ukuran foto profil maksimal 4 MB.');
            }
            $uploadDir = BASE_PATH . '/public/uploads/pegawai/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $filename = 'pegawai_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($files['foto']['tmp_name'], $uploadDir . $filename)) {
                if (!empty($pegawai['foto']) && file_exists(BASE_PATH . $pegawai['foto'])) {
                    @unlink(BASE_PATH . $pegawai['foto']);
                }
                $fotoPath = '/public/uploads/pegawai/' . $filename;
            }
        }

        $personalData = [
            'foto'                      => $fotoPath,
            'nama'                      => $nama,
            'gelar'                     => trim((string)($post['gelar'] ?? '')),
            'nik'                       => $nik,
            'npwp'                      => trim((string)($post['npwp'] ?? '')),
            'no_rekening'               => $noRekening,
            'nama_bank'                 => self::DEFAULT_NAMA_BANK,
            'email'                     => trim((string)($post['email'] ?? '')),
            'no_wa'                     => trim((string)($post['no_wa'] ?? '')),
            'jenis_kelamin'             => $jenisKelamin,
            'status_nikah'              => trim((string)($post['status_nikah'] ?? '')),
            'tempat_lahir'              => trim((string)($post['tempat_lahir'] ?? '')),
            'tanggal_lahir'             => $tglLahir !== '' ? $tglLahir : null,
            'nama_ibu'                  => trim((string)($post['nama_ibu'] ?? '')),
            'alamat_ktp'                => trim((string)($post['alamat_ktp'] ?? '')),
            'kel_ktp'                   => trim((string)($post['kel_ktp'] ?? '')),
            'kec_ktp'                   => trim((string)($post['kec_ktp'] ?? '')),
            'kab_kota_ktp'              => trim((string)($post['kab_kota_ktp'] ?? '')),
            'alamat_domisili'           => trim((string)($post['alamat_domisili'] ?? '')),
            'kel_domisili'              => trim((string)($post['kel_domisili'] ?? '')),
            'kec_domisili'              => trim((string)($post['kec_domisili'] ?? '')),
            'kab_kota_domisili'         => trim((string)($post['kab_kota_domisili'] ?? '')),
            'kontak_darurat_1_nama'     => trim((string)($post['kontak_darurat_1_nama'] ?? '')),
            'kontak_darurat_1_hubungan' => trim((string)($post['kontak_darurat_1_hubungan'] ?? '')),
            'kontak_darurat_1_no_hp'    => trim((string)($post['kontak_darurat_1_no_hp'] ?? '')),
            'kontak_darurat_2_nama'     => trim((string)($post['kontak_darurat_2_nama'] ?? '')),
            'kontak_darurat_2_hubungan' => trim((string)($post['kontak_darurat_2_hubungan'] ?? '')),
            'kontak_darurat_2_no_hp'    => trim((string)($post['kontak_darurat_2_no_hp'] ?? '')),
        ];

        $db->beginTransaction();
        try {
            if ($pegawai) {
                $pegawaiId = (int)$pegawai['id'];
                $db->update('pegawai', $personalData, 'id = ?', [$pegawaiId]);
            } else {
                $insertData = array_merge($personalData, [
                    'status_kerja'   => 'Training',
                    'status_pegawai' => 'Training',
                    'is_active'      => 1,
                ]);
                $pegawaiId = (int)$db->insert('pegawai', $insertData);
                if ($userId > 0 && $pegawaiId > 0) {
                    try {
                        $db->query("UPDATE `users` SET `pegawai_id` = ? WHERE `id` = ?", [$pegawaiId, $userId]);
                    } catch (Throwable $eu) {}
                }
            }

            // Sinkronisasi avatar & nomor HP ke tabel users (opsional & aman)
            if ($userId > 0) {
                try {
                    $uPatch = [];
                    $uParams = [];
                    if ($fotoPath) {
                        $uPatch[] = '`avatar` = ?';
                        $uParams[] = $fotoPath;
                    }
                    if (!empty($personalData['no_wa'])) {
                        $uPatch[] = '`phone` = ?';
                        $uParams[] = $personalData['no_wa'];
                    }
                    if (!empty($uPatch)) {
                        $uParams[] = $userId;
                        $db->query("UPDATE `users` SET " . implode(', ', $uPatch) . " WHERE `id` = ?", $uParams);
                    }
                } catch (Throwable $eu2) {}
            }

            // Sinkronisasi Riwayat Pendidikan jika dikirim dari form
            if (!empty($post['sync_pendidikan'])) {
                $db->delete('pegawai_pendidikan', 'pegawai_id = ?', [$pegawaiId]);
                if (!empty($post['pendidikan_jenjang']) && is_array($post['pendidikan_jenjang'])) {
                    $ijazahUploadDir = BASE_PATH . '/public/uploads/pegawai/ijazah/';
                    foreach ($post['pendidikan_jenjang'] as $index => $jenjang) {
                        $jenjang = trim((string)$jenjang);
                        if ($jenjang === '') {
                            continue;
                        }
                        $fileIjazahPath = trim((string)($post['pendidikan_existing_ijazah'][$index] ?? ''));
                        if (
                            isset($files['pendidikan_ijazah']['error'][$index]) &&
                            $files['pendidikan_ijazah']['error'][$index] === UPLOAD_ERR_OK &&
                            !empty($files['pendidikan_ijazah']['name'][$index])
                        ) {
                            $ijzSize = (int)($files['pendidikan_ijazah']['size'][$index] ?? 0);
                            $ijzExt = strtolower(pathinfo((string)$files['pendidikan_ijazah']['name'][$index], PATHINFO_EXTENSION));
                            if (in_array($ijzExt, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true) && $ijzSize <= 5 * 1024 * 1024) {
                                if (!is_dir($ijazahUploadDir)) {
                                    @mkdir($ijazahUploadDir, 0775, true);
                                }
                                $ijzFilename = 'ijazah_' . $pegawaiId . '_' . $index . '_' . time() . '_' . rand(100, 999) . '.' . $ijzExt;
                                if (move_uploaded_file($files['pendidikan_ijazah']['tmp_name'][$index], $ijazahUploadDir . $ijzFilename)) {
                                    $fileIjazahPath = '/public/uploads/pegawai/ijazah/' . $ijzFilename;
                                }
                            }
                        }

                        $db->insert('pegawai_pendidikan', [
                            'pegawai_id'  => $pegawaiId,
                            'jenjang'     => $jenjang,
                            'institusi'   => trim((string)($post['pendidikan_institusi'][$index] ?? '')),
                            'jurusan'     => trim((string)($post['pendidikan_jurusan'][$index] ?? '')),
                            'tahun_lulus' => trim((string)($post['pendidikan_tahun'][$index] ?? '')),
                            'file_ijazah' => $fileIjazahPath !== '' ? $fileIjazahPath : null,
                        ]);
                    }
                }
            }

            // Sinkronisasi Anggota Keluarga jika dikirim dari form
            if (!empty($post['sync_keluarga'])) {
                $db->delete('pegawai_keluarga', 'pegawai_id = ?', [$pegawaiId]);
                if (!empty($post['keluarga_nama']) && is_array($post['keluarga_nama'])) {
                    foreach ($post['keluarga_nama'] as $kIdx => $kNama) {
                        $kNama = trim((string)$kNama);
                        if ($kNama === '') {
                            continue;
                        }
                        $kTgl = trim((string)($post['keluarga_tgl_lahir'][$kIdx] ?? ''));
                        $db->insert('pegawai_keluarga', [
                            'pegawai_id'          => $pegawaiId,
                            'hubungan'            => trim((string)($post['keluarga_hubungan'][$kIdx] ?? 'Keluarga')),
                            'nama'                => $kNama,
                            'jenis_kelamin'       => (($post['keluarga_jk'][$kIdx] ?? 'L') === 'P') ? 'P' : 'L',
                            'tempat_lahir'        => trim((string)($post['keluarga_tempat_lahir'][$kIdx] ?? '')),
                            'tanggal_lahir'       => ($kTgl !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $kTgl)) ? $kTgl : null,
                            'pendidikan_terakhir' => trim((string)($post['keluarga_pendidikan'][$kIdx] ?? '')),
                            'pekerjaan'           => trim((string)($post['keluarga_pekerjaan'][$kIdx] ?? '')),
                            'no_hp'               => trim((string)($post['keluarga_no_hp'][$kIdx] ?? '')),
                        ]);
                    }
                }
            }

            // Sinkronisasi Keahlian / Skill jika dikirim dari form
            if (!empty($post['sync_skill'])) {
                $db->delete('pegawai_skill', 'pegawai_id = ?', [$pegawaiId]);
                if (!empty($post['skill_nama']) && is_array($post['skill_nama'])) {
                    foreach ($post['skill_nama'] as $sIdx => $sNama) {
                        $sNama = trim((string)$sNama);
                        if ($sNama === '') {
                            continue;
                        }
                        $db->insert('pegawai_skill', [
                            'pegawai_id'       => $pegawaiId,
                            'nama_skill'       => $sNama,
                            'kategori'         => trim((string)($post['skill_kategori'][$sIdx] ?? 'Teknis & IT')),
                            'tingkat_keahlian' => trim((string)($post['skill_tingkat'][$sIdx] ?? 'Menengah')),
                            'deskripsi'        => trim((string)($post['skill_deskripsi'][$sIdx] ?? '')),
                        ]);
                    }
                }
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }

        // Segarkan session cache user jika foto / pegawai_id berubah
        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['pegawai_id'] = $pegawaiId;
            if ($fotoPath) {
                $_SESSION['user']['avatar'] = $fotoPath;
            }
        }

        return [
            'pegawai_id'  => $pegawaiId,
            'foto'        => $fotoPath,
            'no_rekening' => $noRekening,
            'nama_bank'   => self::DEFAULT_NAMA_BANK,
        ];
    }

    /**
     * Halaman Self-Service Input & Perubahan Data Pribadi di Akun e-Portal Web (/profil-saya)
     */
    public static function profilSaya(): void
    {
        $db = Database::getInstance();
        self::ensureRekeningColumns();
        self::ensurePendidikanIjazahColumn();

        $user = Auth::user();
        $pegawai = Auth::findLinkedPegawai($user);
        $pegawaiId = !empty($pegawai['id']) ? (int)$pegawai['id'] : 0;

        $pendidikan = [];
        $keluargaList = [];
        $skillList = [];
        $activePenugasan = null;

        if ($pegawaiId > 0) {
            $pegawai = $db->find("SELECT * FROM pegawai WHERE id = ? LIMIT 1", [$pegawaiId]) ?: $pegawai;
            $pendidikan = $db->findAll("SELECT * FROM pegawai_pendidikan WHERE pegawai_id = ? ORDER BY id ASC", [$pegawaiId]);
            $keluargaList = $db->findAll("SELECT * FROM pegawai_keluarga WHERE pegawai_id = ? ORDER BY id ASC", [$pegawaiId]);
            $skillList = $db->findAll("SELECT * FROM pegawai_skill WHERE pegawai_id = ? ORDER BY id ASC", [$pegawaiId]);
            try {
                $activePenugasan = $db->find("
                    SELECT pp.*, pg.nama_grup, pg.no_sk, pg.tanggal_sk,
                           mut.nama AS nama_unit, mj.nama AS nama_jabatan,
                           atasan.nama AS nama_atasan, atasan.gelar AS gelar_atasan
                    FROM pegawai_penugasan pp
                    JOIN penugasan_grup pg ON pp.grup_id = pg.id
                    LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
                    LEFT JOIN master_jabatan mj ON pp.jabatan_id = mj.id
                    LEFT JOIN pegawai atasan ON pp.atasan_pegawai_id = atasan.id
                    WHERE pp.pegawai_id = ? AND pg.is_active = 1 AND pp.status = 'Aktif'
                    ORDER BY pp.id DESC LIMIT 1
                ", [$pegawaiId]);
            } catch (Throwable $e) {
                try {
                    $activePenugasan = $db->find("
                        SELECT pp.*, pg.nama_grup, pg.no_sk, pg.tanggal_sk,
                               mut.nama AS nama_unit, mj.nama AS nama_jabatan
                        FROM pegawai_penugasan pp
                        JOIN penugasan_grup pg ON pp.grup_id = pg.id
                        LEFT JOIN master_unit_tugas mut ON pp.unit_tugas_id = mut.id
                        LEFT JOIN master_jabatan mj ON pp.jabatan_id = mj.id
                        WHERE pp.pegawai_id = ? AND pg.is_active = 1 AND pp.status = 'Aktif'
                        ORDER BY pp.id DESC LIMIT 1
                    ", [$pegawaiId]);
                } catch (Throwable $e2) {}
            }
        } else {
            // Prefill minimal dari akun user yang login agar pegawai baru tinggal melengkapi data pribadinya
            $pegawai = [
                'id'            => 0,
                'nama'          => $user['full_name'] ?? '',
                'email'         => $user['email'] ?? '',
                'no_wa'         => $user['phone'] ?? '',
                'foto'          => $user['avatar'] ?? '',
                'jenis_kelamin' => 'L',
                'no_rekening'   => '',
                'nama_bank'     => self::DEFAULT_NAMA_BANK,
            ];
        }

        $pageTitle = 'Data Pribadi Saya';
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => url('dashboard')],
            ['label' => 'Data Pribadi & Rekening BSI'],
        ];
        $hideSidebar = true;

        ob_start();
        include MODULES_PATH . '/kelola-pegawai/views/profil_saya.php';
        $content = ob_get_clean();
        include TEMPLATES_PATH . '/layouts/app.php';
    }

    /**
     * Simpan Perubahan Data Pribadi Saya dari Akun e-Portal Web (POST /profil-saya/update)
     */
    public static function updateProfilSaya(): void
    {
        if (!CSRF::validate()) {
            Response::withError(url('profil-saya'), 'Token keamanan tidak valid. Silakan coba lagi.');
            return;
        }

        $user = Auth::user();
        $userId = (int)($user['id'] ?? Auth::id() ?? 0);
        $linked = Auth::findLinkedPegawai($user);
        $existingPegawaiId = !empty($linked['id']) ? (int)$linked['id'] : null;

        try {
            self::saveSelfProfileData($userId, $existingPegawaiId, $_POST, $_FILES);
            Response::withSuccess(url('profil-saya'), 'Data pribadi dan nomor rekening BSI Anda berhasil disimpan.');
        } catch (Throwable $e) {
            Response::withError(url('profil-saya'), 'Gagal menyimpan data pribadi: ' . $e->getMessage());
        }
    }
}

