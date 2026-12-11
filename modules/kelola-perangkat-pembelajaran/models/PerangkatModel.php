<?php
/**
 * Perangkat Pembelajaran Model
 * 
 * Handles all database operations for Perangkat Pembelajaran:
 * - Kalender Pendidikan (Kaldik)
 * - Hari Efektif Sekolah (HES)
 * - Hari Efektif Belajar (HEB)
 * - Program Tahunan (Prota)
 * - Program Semester (Prosem)
 * - RPP / Modul Ajar
 * - Approval & Verification Logs
 */

class PerangkatModel
{
    private static bool $tablesVerified = false;

    private static function ensureTables(): void
    {
        if (self::$tablesVerified) {
            return;
        }
        $stampFile = BASE_PATH . '/storage/logs/.schema_perangkat_v4.stamp';
        if (file_exists($stampFile)) {
            self::$tablesVerified = true;
            return;
        }

        $db = Database::getInstance();
        $db->getConnection()->exec("
            CREATE TABLE IF NOT EXISTS `perangkat_pembelajaran` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tahun_akademik_id` INT NOT NULL,
                `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
                `unit` VARCHAR(20) NOT NULL DEFAULT 'SD',
                `kaldik_id` BIGINT UNSIGNED DEFAULT NULL,
                `guru_id` BIGINT UNSIGNED DEFAULT NULL,
                `guru_nama` VARCHAR(150) NOT NULL,
                `guru_nip` VARCHAR(50) DEFAULT NULL,
                `tipe` ENUM('kaldik','hes','heb','prota','prosem','rpp') NOT NULL,
                `judul` VARCHAR(255) NOT NULL,
                `mata_pelajaran` VARCHAR(100) DEFAULT NULL,
                `tingkat_kelas` VARCHAR(50) DEFAULT NULL,
                `fase` VARCHAR(20) DEFAULT NULL,
                `alokasi_waktu` VARCHAR(100) DEFAULT NULL,
                `konten_json` LONGTEXT DEFAULT NULL,
                `file_lampiran` VARCHAR(255) DEFAULT NULL,
                `status` ENUM('draft','diajukan','disetujui','ditolak') NOT NULL DEFAULT 'draft',
                `catatan_revisi` TEXT DEFAULT NULL,
                `approved_by` BIGINT UNSIGNED DEFAULT NULL,
                `approved_at` DATETIME DEFAULT NULL,
                `created_by` BIGINT UNSIGNED NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_perangkat_tipe` (`tipe`),
                KEY `idx_perangkat_unit` (`unit`),
                KEY `idx_perangkat_kaldik_id` (`kaldik_id`),
                KEY `idx_perangkat_status` (`status`),
                KEY `idx_perangkat_ta_smt` (`tahun_akademik_id`, `semester`),
                KEY `idx_perangkat_guru` (`guru_id`),
                KEY `idx_perangkat_created_by` (`created_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Schema migration guard
        try {
            $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` MODIFY COLUMN `tipe` VARCHAR(30) NOT NULL");
            $cols = $db->findAll("SHOW COLUMNS FROM `perangkat_pembelajaran` LIKE 'unit'");
            if (empty($cols)) {
                $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` ADD COLUMN `unit` VARCHAR(20) NOT NULL DEFAULT 'SD' AFTER `semester`");
                $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` ADD INDEX `idx_perangkat_unit` (`unit`)");
            }
            $colsKaldik = $db->findAll("SHOW COLUMNS FROM `perangkat_pembelajaran` LIKE 'kaldik_id'");
            if (empty($colsKaldik)) {
                $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` ADD COLUMN `kaldik_id` BIGINT UNSIGNED DEFAULT NULL AFTER `unit`");
                $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` ADD INDEX `idx_perangkat_kaldik_id` (`kaldik_id`)");
            }
            $colsActive = $db->findAll("SHOW COLUMNS FROM `perangkat_pembelajaran` LIKE 'is_active'");
            if (empty($colsActive)) {
                $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `unit`");
                $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` ADD INDEX `idx_perangkat_is_active` (`is_active`)");
            }
            $deadlineCols = [
                'tanggal_buka'        => "ADD COLUMN `tanggal_buka` DATETIME DEFAULT NULL AFTER `is_active`",
                'tanggal_tutup'       => "ADD COLUMN `tanggal_tutup` DATETIME DEFAULT NULL AFTER `tanggal_buka`",
                'buka_paksa'          => "ADD COLUMN `buka_paksa` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tanggal_tutup`",
                'deadline_updated_by' => "ADD COLUMN `deadline_updated_by` BIGINT UNSIGNED DEFAULT NULL AFTER `buka_paksa`",
                'deadline_updated_at' => "ADD COLUMN `deadline_updated_at` DATETIME DEFAULT NULL AFTER `deadline_updated_by`",
                'created_by_admin'    => "ADD COLUMN `created_by_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `deadline_updated_at`",
                'submitted_at'        => "ADD COLUMN `submitted_at` DATETIME DEFAULT NULL AFTER `created_by_admin`",
                'ketepatan_waktu'     => "ADD COLUMN `ketepatan_waktu` VARCHAR(20) DEFAULT NULL AFTER `submitted_at`",
                'terlambat_menit'     => "ADD COLUMN `terlambat_menit` INT DEFAULT NULL AFTER `ketepatan_waktu`",
            ];
            foreach ($deadlineCols as $colName => $alterSql) {
                $chk = $db->findAll("SHOW COLUMNS FROM `perangkat_pembelajaran` LIKE '{$colName}'");
                if (empty($chk)) {
                    $db->getConnection()->exec("ALTER TABLE `perangkat_pembelajaran` {$alterSql}");
                }
            }
        } catch (Exception $e) {
            // Silently continue if alter fails
        }

        $db->getConnection()->exec("
            CREATE TABLE IF NOT EXISTS `perangkat_approval_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `perangkat_id` BIGINT UNSIGNED NOT NULL,
                `user_id` BIGINT UNSIGNED NOT NULL,
                `user_nama` VARCHAR(150) NOT NULL,
                `aksi` ENUM('ajukan','setujui','tolak','revisi','draft') NOT NULL,
                `catatan` TEXT DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pal_perangkat` (`perangkat_id`),
                KEY `idx_pal_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (!is_dir(dirname($stampFile))) {
            @mkdir(dirname($stampFile), 0755, true);
        }
        @file_put_contents($stampFile, (string)time());
        self::$tablesVerified = true;
    }

    /**
     * Get 4 Standard Units with visual metadata
     */
    public static function getUnitList(): array
    {
        $units = [
            'PAUD' => [
                'name' => 'PAUD / TK',
                'alias' => 'PAUD',
                'desc' => 'Pendidikan Anak Usia Dini & TK',
                'icon' => '🧸',
                'badge' => 'bg-pink-100 text-pink-800 border-pink-300',
                'accent' => 'pink',
                'bg' => 'bg-pink-50',
                'bg_soft' => 'bg-pink-100 text-pink-700',
                'border' => 'border-pink-200'
            ],
            'SD' => [
                'name' => 'SD (Sekolah Dasar)',
                'alias' => 'SD',
                'desc' => 'Fase A (Kls 1-2), B (Kls 3-4), C (Kls 5-6)',
                'icon' => '🎒',
                'badge' => 'bg-primary-100 text-primary-800 border-primary-300',
                'accent' => 'emerald',
                'bg' => 'bg-primary-50',
                'bg_soft' => 'bg-primary-100 text-primary-700',
                'border' => 'border-primary-200'
            ],
            'SMP' => [
                'name' => 'SMP (Sekolah Menengah Pertama)',
                'alias' => 'SMP',
                'desc' => 'Fase D (Kelas VII, VIII, IX)',
                'icon' => '📚',
                'badge' => 'bg-primary-100 text-primary-800 border-primary-300',
                'accent' => 'blue',
                'bg' => 'bg-primary-50',
                'bg_soft' => 'bg-primary-100 text-primary-700',
                'border' => 'border-primary-200'
            ],
            'SMA' => [
                'name' => 'SMA / SMK',
                'alias' => 'SMA',
                'desc' => 'Fase E (Kelas X), Fase F (Kelas XI-XII)',
                'icon' => '🎓',
                'badge' => 'bg-purple-100 text-purple-800 border-purple-300',
                'accent' => 'purple',
                'bg' => 'bg-purple-50',
                'bg_soft' => 'bg-purple-100 text-purple-700',
                'border' => 'border-purple-200'
            ]
        ];
        if (class_exists('Auth') && Auth::isJenjangRestricted()) {
            return array_filter($units, fn($k) => Auth::canAccessJenjang($k), ARRAY_FILTER_USE_KEY);
        }
        return $units;
    }

    /**
     * Get Kaldik List by Unit (Sorted with Active first)
     */
    public static function getKaldikListByUnit(?string $unit = null, ?int $taId = null, ?string $semester = null, bool $onlyActive = false): array
    {
        self::ensureTables();
        $db = Database::getInstance();
        $where = ["tipe = 'kaldik'"];
        $params = [];

        if (!empty($unit)) {
            $where[] = "unit = ?";
            $params[] = $unit;
        } elseif (class_exists('Auth')) {
            $uCond = Auth::unitSqlCondition('unit', $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
        }
        if (!empty($taId)) {
            $where[] = "tahun_akademik_id = ?";
            $params[] = (int) $taId;
        }
        if (!empty($semester)) {
            $where[] = "semester = ?";
            $params[] = $semester;
        }
        if ($onlyActive) {
            $where[] = "is_active = 1";
        }

        $whereClause = implode(' AND ', $where);
        return $db->findAll("SELECT id, judul, unit, semester, tahun_akademik_id, is_active, status, konten_json FROM perangkat_pembelajaran WHERE {$whereClause} ORDER BY is_active DESC, created_at DESC", $params);
    }

    /**
     * Toggle Active State of Kaldik Group
     */
    public static function toggleActive(int $id): bool
    {
        self::ensureTables();
        $db = Database::getInstance();
        $item = self::getById($id);
        if (!$item) return false;

        $newActive = empty($item['is_active']) ? 1 : 0;
        $db->update('perangkat_pembelajaran', ['is_active' => $newActive], 'id = ?', [$id]);
        return (bool)$newActive;
    }

    /**
     * Set a Kaldik as the only active one for a given unit
     */
    public static function setActiveOnly(int $id, string $unit, ?int $taId = null): void
    {
        self::ensureTables();
        $db = Database::getInstance();
        
        // Deactivate other kaldiks of the same unit
        $sql = "UPDATE perangkat_pembelajaran SET is_active = 0 WHERE tipe = 'kaldik' AND unit = ?";
        $params = [$unit];
        if (!empty($taId)) {
            $sql .= " AND tahun_akademik_id = ?";
            $params[] = (int)$taId;
        }
        $db->getConnection()->prepare($sql)->execute($params);

        // Activate the selected kaldik
        $db->update('perangkat_pembelajaran', ['is_active' => 1], 'id = ?', [$id]);
    }

    /**
     * Add an agenda item directly to a Kaldik's konten_json
     */
    public static function addAgenda(int $kaldikId, array $agendaData): bool
    {
        self::ensureTables();
        $db = Database::getInstance();
        $item = self::getById($kaldikId);
        if (!$item) return false;

        $konten = !empty($item['konten_json']) ? json_decode($item['konten_json'], true) : [];
        if (!isset($konten['agendas']) || !is_array($konten['agendas'])) {
            $konten['agendas'] = [];
        }

        $konten['agendas'][] = [
            'tanggal_mulai' => $agendaData['tanggal_mulai'] ?? '',
            'tanggal_selesai' => $agendaData['tanggal_selesai'] ?? '',
            'kegiatan' => $agendaData['kegiatan'] ?? '',
            'kategori' => $agendaData['kategori'] ?? 'kbm',
            'semester' => $agendaData['semester'] ?? 'Ganjil',
            'keterangan' => $agendaData['keterangan'] ?? ''
        ];

        return self::update($kaldikId, ['konten_json' => $konten]);
    }

    /**
     * Delete an agenda item by index from Kaldik's konten_json
     */
    public static function deleteAgenda(int $kaldikId, int $agendaIndex): bool
    {
        self::ensureTables();
        $db = Database::getInstance();
        $item = self::getById($kaldikId);
        if (!$item) return false;

        $konten = !empty($item['konten_json']) ? json_decode($item['konten_json'], true) : [];
        if (!isset($konten['agendas']) || !is_array($konten['agendas']) || !isset($konten['agendas'][$agendaIndex])) {
            return false;
        }

        array_splice($konten['agendas'], $agendaIndex, 1);
        return self::update($kaldikId, ['konten_json' => $konten]);
    }

    /**
     * Get paginated perangkat by filters
     */
    public static function getAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        self::ensureTables();
        $db = Database::getInstance();
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['tipe']) && $filters['tipe'] !== 'semua') {
            $where[] = 'p.tipe = ?';
            $params[] = $filters['tipe'];
        }

        if (!empty($filters['unit'])) {
            $where[] = 'p.unit = ?';
            $params[] = $filters['unit'];
        } elseif (class_exists('Auth')) {
            $uCond = Auth::unitSqlCondition('p.unit', $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'p.is_active = ?';
            $params[] = (int) $filters['is_active'];
        }

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
                $where[] = "p.status IN ($placeholders)";
                foreach ($filters['status'] as $st) {
                    $params[] = $st;
                }
            } else {
                $where[] = 'p.status = ?';
                $params[] = $filters['status'];
            }
        }

        if (!empty($filters['tahun_akademik_id'])) {
            $where[] = 'p.tahun_akademik_id = ?';
            $params[] = (int) $filters['tahun_akademik_id'];
        }

        if (!empty($filters['semester'])) {
            $where[] = 'p.semester = ?';
            $params[] = $filters['semester'];
        }

        $isGroupOrCalendarTipe = in_array(($filters['tipe'] ?? ''), ['kaldik', 'hes', 'cpatp_group', 'prosem_group', 'prota_group', 'rpp_group'], true);
        if (class_exists('Auth') && Auth::isPersonalScope() && !$isGroupOrCalendarTipe) {
            unset($filters['guru_id']);
        }

        if (!empty($filters['guru_id'])) {
            $where[] = 'p.guru_id = ?';
            $params[] = (int) $filters['guru_id'];
        }

        if (!empty($filters['mata_pelajaran'])) {
            $where[] = 'p.mata_pelajaran = ?';
            $params[] = $filters['mata_pelajaran'];
        }

        if (!empty($filters['tingkat_kelas'])) {
            $where[] = 'p.tingkat_kelas = ?';
            $params[] = $filters['tingkat_kelas'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(p.judul LIKE ? OR p.guru_nama LIKE ? OR p.mata_pelajaran LIKE ? OR p.tingkat_kelas LIKE ?)';
            $s = '%' . trim($filters['search']) . '%';
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
        }

        // Filter by user role if not verifier/admin
        if (!empty($filters['my_only']) && !empty($filters['user_id'])) {
            $where[] = '(p.created_by = ? OR p.guru_id = ?)';
            $params[] = (int) $filters['user_id'];
            $params[] = (int) $filters['user_id'];
        } elseif (class_exists('Auth') && Auth::isPersonalScope() && !$isGroupOrCalendarTipe) {
            if (empty($filters['tipe']) || $filters['tipe'] === 'semua') {
                $where[] = "p.tipe IN ('hes', 'heb', 'cpatp', 'prota', 'prosem', 'rpp')";
            }
            $where[] = '(' . Auth::personalPerangkatSqlCondition('p', $params) . ')';
        } elseif (class_exists('Auth') && !Auth::isPersonalScope()) {
            // Draft buatan akun personal (HEB, HES, CP/ATP, Prosem, Prota, RPP) tidak muncul di Admin sebelum dikirim
            $visSql = self::adminDraftVisibilitySql('p', $params);
            if ($visSql !== '1=1') {
                $where[] = $visSql;
            }
        }

        $whereClause = implode(' AND ', $where);
        $orderBy = !empty($filters['tipe']) && $filters['tipe'] === 'kaldik' 
            ? 'p.is_active DESC, p.updated_at DESC' 
            : 'p.updated_at DESC';

        $sql = "
            SELECT p.*, 
                   ta.nama_tahun,
                   u.full_name AS approver_name
            FROM perangkat_pembelajaran p
            LEFT JOIN tahun_akademik ta ON p.tahun_akademik_id = ta.id
            LEFT JOIN users u ON p.approved_by = u.id
            WHERE {$whereClause}
            ORDER BY {$orderBy}
            LIMIT {$limit} OFFSET {$offset}
        ";

        return $db->findAll($sql, $params);
    }

    /**
     * Count records for pagination
     */
    public static function countAll(array $filters = []): int
    {
        self::ensureTables();
        $db = Database::getInstance();
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['tipe']) && $filters['tipe'] !== 'semua') {
            $where[] = 'p.tipe = ?';
            $params[] = $filters['tipe'];
        }

        if (!empty($filters['unit'])) {
            $where[] = 'p.unit = ?';
            $params[] = $filters['unit'];
        } elseif (class_exists('Auth')) {
            $uCond = Auth::unitSqlCondition('p.unit', $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $where[] = 'p.is_active = ?';
            $params[] = (int) $filters['is_active'];
        }

        if (!empty($filters['status'])) {
            if (is_array($filters['status'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
                $where[] = "p.status IN ($placeholders)";
                foreach ($filters['status'] as $st) {
                    $params[] = $st;
                }
            } else {
                $where[] = 'p.status = ?';
                $params[] = $filters['status'];
            }
        }

        if (!empty($filters['tahun_akademik_id'])) {
            $where[] = 'p.tahun_akademik_id = ?';
            $params[] = (int) $filters['tahun_akademik_id'];
        }

        if (!empty($filters['semester'])) {
            $where[] = 'p.semester = ?';
            $params[] = $filters['semester'];
        }

        $isGroupOrCalendarTipe = in_array(($filters['tipe'] ?? ''), ['kaldik', 'hes', 'cpatp_group', 'prosem_group', 'prota_group', 'rpp_group'], true);
        if (class_exists('Auth') && Auth::isPersonalScope() && !$isGroupOrCalendarTipe) {
            unset($filters['guru_id']);
        }

        if (!empty($filters['guru_id'])) {
            $where[] = 'p.guru_id = ?';
            $params[] = (int) $filters['guru_id'];
        }

        if (!empty($filters['mata_pelajaran'])) {
            $where[] = 'p.mata_pelajaran = ?';
            $params[] = $filters['mata_pelajaran'];
        }

        if (!empty($filters['tingkat_kelas'])) {
            $where[] = 'p.tingkat_kelas = ?';
            $params[] = $filters['tingkat_kelas'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(p.judul LIKE ? OR p.guru_nama LIKE ? OR p.mata_pelajaran LIKE ? OR p.tingkat_kelas LIKE ?)';
            $s = '%' . trim($filters['search']) . '%';
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
            $params[] = $s;
        }

        if (!empty($filters['my_only']) && !empty($filters['user_id'])) {
            $where[] = '(p.created_by = ? OR p.guru_id = ?)';
            $params[] = (int) $filters['user_id'];
            $params[] = (int) $filters['user_id'];
        } elseif (class_exists('Auth') && Auth::isPersonalScope() && !$isGroupOrCalendarTipe) {
            if (empty($filters['tipe']) || $filters['tipe'] === 'semua') {
                $where[] = "p.tipe IN ('hes', 'heb', 'cpatp', 'prota', 'prosem', 'rpp')";
            }
            $where[] = '(' . Auth::personalPerangkatSqlCondition('p', $params) . ')';
        } elseif (class_exists('Auth') && !Auth::isPersonalScope()) {
            $visSql = self::adminDraftVisibilitySql('p', $params);
            if ($visSql !== '1=1') {
                $where[] = $visSql;
            }
        }

        $whereClause = implode(' AND ', $where);
        $res = $db->find("SELECT COUNT(*) AS total FROM perangkat_pembelajaran p WHERE {$whereClause}", $params);
        return (int) ($res['total'] ?? 0);
    }

    /**
     * Get single record by ID
     */
    public static function getById(int $id): ?array
    {
        self::ensureTables();
        $db = Database::getInstance();
        $sql = "
            SELECT p.*, 
                   ta.nama_tahun,
                   u.full_name AS approver_name,
                   c.full_name AS creator_name
            FROM perangkat_pembelajaran p
            LEFT JOIN tahun_akademik ta ON p.tahun_akademik_id = ta.id
            LEFT JOIN users u ON p.approved_by = u.id
            LEFT JOIN users c ON p.created_by = c.id
            WHERE p.id = ?
            LIMIT 1
        ";
        return $db->find($sql, [$id]);
    }

    /**
     * Create new perangkat
     */
    public static function create(array $data): int
    {
        self::ensureTables();
        $db = Database::getInstance();

        $userId = (int) ($data['created_by'] ?? ((class_exists('Auth') && Auth::id()) ? Auth::id() : 1));
        if ($userId <= 0) {
            $userId = 1;
        }
        $userName = (class_exists('Auth') && Auth::name()) ? (string) Auth::name() : 'Tim Kurikulum';

        // Ensure strict-mode NOT NULL columns without DB defaults always have safe values
        if (!isset($data['guru_nama']) || $data['guru_nama'] === null) {
            $data['guru_nama'] = $userName;
        }
        if (empty($data['created_by'])) {
            $data['created_by'] = $userId;
        }
        if (!isset($data['judul']) || $data['judul'] === null) {
            $data['judul'] = '';
        }
        if (empty($data['unit'])) {
            $data['unit'] = 'SD';
        }
        if (empty($data['semester']) || !in_array($data['semester'], ['Ganjil', 'Genap'], true)) {
            $data['semester'] = 'Ganjil';
        }

        if (!array_key_exists('created_by_admin', $data)) {
            $data['created_by_admin'] = (class_exists('Auth') && Auth::isPersonalScope()) ? 0 : 1;
        }

        if (isset($data['konten_json']) && is_array($data['konten_json'])) {
            $data['konten_json'] = json_encode($data['konten_json'], JSON_UNESCAPED_UNICODE);
        }

        $id = (int) $db->insert('perangkat_pembelajaran', $data);

        // Initial creation log
        self::addLog($id, $userId, $userName, 'draft', 'Dokumen dibuat sebagai draft.');

        return $id;
    }

    /**
     * Update existing perangkat
     */
    public static function update(int $id, array $data): bool
    {
        self::ensureTables();
        $db = Database::getInstance();

        if (!array_key_exists('created_by_admin', $data)) {
            $data['created_by_admin'] = (class_exists('Auth') && Auth::isPersonalScope()) ? 0 : 1;
        }

        if (isset($data['konten_json']) && is_array($data['konten_json'])) {
            $data['konten_json'] = json_encode($data['konten_json'], JSON_UNESCAPED_UNICODE);
        }

        $affected = $db->update('perangkat_pembelajaran', $data, 'id = ?', [$id]);
        return $affected >= 0;
    }

    /**
     * Delete perangkat
     */
    public static function delete(int $id): bool
    {
        self::ensureTables();
        $db = Database::getInstance();
        
        // Remove file if exists
        $item = self::getById($id);
        if ($item && !empty($item['file_lampiran'])) {
            $filePath = BASE_PATH . '/' . ltrim($item['file_lampiran'], '/');
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        $db->delete('perangkat_approval_logs', 'perangkat_id = ?', [$id]);
        return $db->delete('perangkat_pembelajaran', 'id = ?', [$id]) > 0;
    }

    /**
     * Update status (Approval / Reject / Submit / Draft)
     */
    public static function updateStatus(int $id, string $status, ?string $catatan = null, ?int $userId = null, ?string $userNama = null, ?string $aksiOverride = null): bool
    {
        self::ensureTables();
        $db = Database::getInstance();
        $userId = $userId ?? (class_exists('Auth') ? Auth::id() : null) ?? 1;
        $userNama = $userNama ?? (class_exists('Auth') ? Auth::name() : null) ?? 'Pengguna';

        $data = [
            'status' => $status,
            'catatan_revisi' => ($status === 'ditolak') ? $catatan : null
        ];

        if ($status === 'disetujui') {
            $data['approved_by'] = $userId;
            $data['approved_at'] = date('Y-m-d H:i:s');
        } elseif ($status === 'draft' || $status === 'diajukan') {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }

        $db->update('perangkat_pembelajaran', $data, 'id = ?', [$id]);

        $aksiMap = [
            'draft' => 'draft',
            'diajukan' => 'ajukan',
            'disetujui' => 'setujui',
            'ditolak' => 'tolak'
        ];
        $aksi = $aksiOverride ?: ($aksiMap[$status] ?? 'revisi');

        self::addLog($id, $userId, $userNama, $aksi, $catatan);
        return true;
    }

    /**
     * Add log for approval workflow
     */
    public static function addLog(int $perangkatId, int $userId, string $userNama, string $aksi, ?string $catatan = null): void
    {
        self::ensureTables();
        $db = Database::getInstance();
        $db->insert('perangkat_approval_logs', [
            'perangkat_id' => $perangkatId,
            'user_id' => $userId,
            'user_nama' => $userNama,
            'aksi' => $aksi,
            'catatan' => $catatan
        ]);
    }

    /**
     * Get logs for a perangkat
     */
    public static function getLogs(int $perangkatId): array
    {
        self::ensureTables();
        $db = Database::getInstance();
        return $db->findAll("
            SELECT * FROM perangkat_approval_logs
            WHERE perangkat_id = ?
            ORDER BY created_at DESC
        ", [$perangkatId]);
    }

    /**
     * Get Dashboard Stats
     */
    public static function getDashboardStats(?int $tahunAkademikId = null, ?string $semester = null, ?string $unit = null): array
    {
        self::ensureTables();
        $db = Database::getInstance();
        
        $where = ['1=1'];
        $params = [];

        if ($tahunAkademikId) {
            $where[] = 'tahun_akademik_id = ?';
            $params[] = $tahunAkademikId;
        }
        if ($semester) {
            $where[] = 'semester = ?';
            $params[] = $semester;
        }
        if ($unit) {
            $where[] = 'unit = ?';
            $params[] = $unit;
        } elseif (class_exists('Auth')) {
            $uCond = Auth::unitSqlCondition('unit', $params);
            if ($uCond !== '1=1') {
                $where[] = "({$uCond})";
            }
        }

        if (class_exists('Auth') && Auth::isPersonalScope()) {
            $where[] = "tipe IN ('hes', 'heb', 'cpatp', 'prota', 'prosem', 'rpp')";
            $where[] = '(' . Auth::personalPerangkatSqlCondition('', $params) . ')';
        } elseif (class_exists('Auth') && !Auth::isPersonalScope()) {
            $visSql = self::adminDraftVisibilitySql('', $params);
            if ($visSql !== '1=1') {
                $where[] = $visSql;
            }
        }

        $whereClause = implode(' AND ', $where);

        $totalAll = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE {$whereClause}", $params)['cnt'] ?? 0;
        $totalDraft = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE status = 'draft' AND {$whereClause}", $params)['cnt'] ?? 0;
        $totalDiajukan = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE status = 'diajukan' AND {$whereClause}", $params)['cnt'] ?? 0;
        $totalDisetujui = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE status = 'disetujui' AND {$whereClause}", $params)['cnt'] ?? 0;
        $totalDitolak = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE status = 'ditolak' AND {$whereClause}", $params)['cnt'] ?? 0;

        // Breakdown by type
        $types = ['kaldik', 'hes', 'heb', 'prota', 'prosem', 'rpp'];
        $typeCounts = [];
        foreach ($types as $t) {
            $typeCounts[$t] = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE tipe = ? AND {$whereClause}", array_merge([$t], $params))['cnt'] ?? 0;
        }

        // Breakdown by unit
        $units = ['PAUD', 'SD', 'SMP', 'SMA'];
        $unitCounts = [];
        foreach ($units as $u) {
            $unitCounts[$u] = $db->find("SELECT COUNT(*) as cnt FROM perangkat_pembelajaran WHERE unit = ? AND {$whereClause}", array_merge([$u], $params))['cnt'] ?? 0;
        }

        return [
            'total' => (int) $totalAll,
            'draft' => (int) $totalDraft,
            'diajukan' => (int) $totalDiajukan,
            'disetujui' => (int) $totalDisetujui,
            'ditolak' => (int) $totalDitolak,
            'by_type' => $typeCounts,
            'by_unit' => $unitCounts
        ];
    }

    /**
     * Check if user can approve/reject (Controlled via 'perangkat.approve' in Kelola Peran)
     */
    public static function canApprove(): bool
    {
        if (!class_exists('Auth') || !Auth::check()) {
            return false;
        }

        if (Auth::isSuperAdmin()) {
            return true;
        }

        if (class_exists('RBAC') && RBAC::hasPermission('perangkat.approve')) {
            return true;
        }
        
        return false;
    }

    /**
     * Cek wewenang RBAC mengatur tanggal buka & batas waktu folder ('cpatp' atau 'rpp')
     */
    public static function canManageDeadline(string $moduleType): bool
    {
        if (!class_exists('Auth') || !Auth::check()) {
            return false;
        }
        if (Auth::isSuperAdmin()) {
            return true;
        }
        $mod = strtolower(trim($moduleType));
        if (!in_array($mod, ['cpatp', 'rpp'], true)) {
            return false;
        }
        return class_exists('RBAC') && RBAC::hasPermission("perangkat.{$mod}.deadline");
    }

    /**
     * Cek wewenang RBAC bypass batas waktu folder (tetap dapat membuat/mengubah saat folder tutup)
     */
    public static function canBypassDeadline(): bool
    {
        if (!class_exists('Auth') || !Auth::check()) {
            return false;
        }
        if (Auth::isSuperAdmin()) {
            return true;
        }
        return class_exists('RBAC') && RBAC::hasPermission('perangkat.deadline.bypass');
    }

    /**
     * Normalisasi input tanggal/waktu form (<input type="datetime-local"> atau YYYY-MM-DD) ke format MySQL DATETIME
     */
    public static function parseDeadlineInput(?string $raw, bool $endOfDayIfDateOnly = false): ?string
    {
        $val = trim((string)($raw ?? ''));
        if ($val === '') {
            return null;
        }
        $val = str_replace('T', ' ', $val);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            $val .= $endOfDayIfDateOnly ? ' 23:59:59' : ' 00:00:00';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $val)) {
            $val .= $endOfDayIfDateOnly ? ':59' : ':00';
        }
        $ts = strtotime($val);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d H:i:s', $ts);
    }

    /**
     * Format MySQL DATETIME ke value input datetime-local (YYYY-MM-DDTHH:MM)
     */
    public static function formatDeadlineInput(?string $dt): string
    {
        if (empty($dt)) {
            return '';
        }
        $ts = strtotime($dt);
        return $ts ? date('Y-m-d\TH:i', $ts) : '';
    }

    /**
     * Format MySQL DATETIME ke label bahasa Indonesia (contoh: 15 Des 2026, 23:59 WITA)
     */
    public static function formatDeadlineIndo(?string $dt): string
    {
        if (empty($dt)) {
            return '-';
        }
        $ts = strtotime($dt);
        if (!$ts) {
            return '-';
        }
        $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('d', $ts) . ' ' . $bln[(int)date('n', $ts)] . ' ' . date('Y, H:i', $ts) . ' WITA';
    }

    /**
     * Format selisih detik menjadi teks singkat (misal: "2 hari 4 jam", "5 jam 20 menit")
     */
    public static function formatDurationShort(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return $hours > 0 ? "{$days} hari {$hours} jam" : "{$days} hari";
        }
        if ($hours > 0) {
            return $mins > 0 ? "{$hours} jam {$mins} menit" : "{$hours} jam";
        }
        return max(1, $mins) . ' menit';
    }

    /**
     * Hitung status buka/tutup batas waktu untuk suatu Folder Grup (cpatp_group / rpp_group)
     */
    public static function getFolderDeadlineState(?array $group): array
    {
        $bukaRaw   = !empty($group['tanggal_buka']) ? (string)$group['tanggal_buka'] : null;
        $tutupRaw  = !empty($group['tanggal_tutup']) ? (string)$group['tanggal_tutup'] : null;
        $bukaPaksa = !empty($group['buka_paksa']) && (int)$group['buka_paksa'] === 1;

        $bukaTs  = $bukaRaw ? strtotime($bukaRaw) : false;
        $tutupTs = $tutupRaw ? strtotime($tutupRaw) : false;
        $now     = time();

        $bukaLabel  = $bukaTs ? self::formatDeadlineIndo($bukaRaw) : 'Langsung Dibuka';
        $tutupLabel = $tutupTs ? self::formatDeadlineIndo($tutupRaw) : 'Tanpa Batas Akhir';

        $state = 'unlimited';
        $isOpen = true;
        $badgeText = '🟢 Terbuka (Tanpa Batas)';
        $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        $summaryText = 'Tidak ada pembatasan tanggal pengumpulan.';
        $countdownText = '';
        $blockMessage = '';

        if ($bukaPaksa) {
            $state = 'force_open';
            $isOpen = true;
            $badgeText = '🔓 Dibuka Kembali (Override)';
            $badgeClass = 'bg-teal-50 text-teal-700 border-teal-300';
            $summaryText = $tutupTs
                ? "Folder dibuka kembali secara manual (batas sebelumnya: {$tutupLabel})."
                : 'Folder dibuka kembali secara manual oleh pengelola.';
            $countdownText = 'Akses pengumpulan sedang dibuka oleh pengelola';
        } elseif ($bukaTs && $now < $bukaTs) {
            $state = 'not_opened';
            $isOpen = false;
            $diff = self::formatDurationShort($bukaTs - $now);
            $badgeText = '⏳ Belum Dibuka';
            $badgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
            $summaryText = "Pengumpulan dibuka mulai {$bukaLabel}.";
            $countdownText = "Dibuka dalam {$diff}";
            $blockMessage = "Folder ini belum dibuka. Pengumpulan / pembuatan dokumen baru dibuka mulai {$bukaLabel}.";
        } elseif ($tutupTs && $now > $tutupTs) {
            $state = 'closed';
            $isOpen = false;
            $diff = self::formatDurationShort($now - $tutupTs);
            $badgeText = '🔒 Batas Waktu Berakhir';
            $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
            $summaryText = "Batas waktu berakhir pada {$tutupLabel}.";
            $countdownText = "Terlewat {$diff} lalu";
            $blockMessage = "Batas waktu pengumpulan / pembuatan pada folder ini telah berakhir pada {$tutupLabel}. Hubungi pengelola kurikulum untuk membuka kembali tanggal batas waktu.";
        } elseif ($tutupTs) {
            $rem = $tutupTs - $now;
            $diff = self::formatDurationShort($rem);
            $isOpen = true;
            if ($rem <= 172800) { // <= 48 jam
                $state = 'closing_soon';
                $badgeText = '⚠️ Segera Berakhir';
                $badgeClass = 'bg-amber-50 text-amber-800 border-amber-300';
            } else {
                $state = 'open_deadline';
                $badgeText = '🟢 Sedang Dibuka';
                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            }
            $summaryText = "Batas akhir pengumpulan: {$tutupLabel}.";
            $countdownText = "Sisa waktu {$diff}";
        } elseif ($bukaTs) {
            $state = 'open_deadline';
            $isOpen = true;
            $badgeText = '🟢 Sedang Dibuka';
            $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            $summaryText = "Dibuka sejak {$bukaLabel} (tanpa batas akhir).";
            $countdownText = 'Terbuka tanpa batas akhir';
        }

        $canBypass = self::canBypassDeadline();

        return [
            'has_schedule'        => (bool)($bukaTs || $tutupTs || $bukaPaksa),
            'tanggal_buka'        => $bukaRaw,
            'tanggal_tutup'       => $tutupRaw,
            'tanggal_buka_label'  => $bukaLabel,
            'tanggal_tutup_label' => $tutupLabel,
            'tanggal_buka_input'  => self::formatDeadlineInput($bukaRaw),
            'tanggal_tutup_input' => self::formatDeadlineInput($tutupRaw),
            'buka_paksa'          => $bukaPaksa,
            'state'               => $state,
            'is_open'             => $isOpen,
            'can_bypass'          => $canBypass,
            'can_submit'          => $isOpen || $canBypass,
            'is_bypassed'         => !$isOpen && $canBypass,
            'badge_text'          => $badgeText,
            'badge_class'         => $badgeClass,
            'summary_text'        => $summaryText,
            'countdown_text'      => $countdownText,
            'block_message'       => $blockMessage,
        ];
    }

    /**
     * Cari Folder Grup induk (cpatp_group / rpp_group) untuk sebuah dokumen CP/ATP atau RPP
     */
    public static function findParentGroupForDocument(array $item): ?array
    {
        self::ensureTables();
        $tipe = (string)($item['tipe'] ?? '');
        if (!in_array($tipe, ['cpatp', 'rpp'], true)) {
            return null;
        }

        $groupType = ($tipe === 'cpatp') ? 'cpatp_group' : 'rpp_group';
        $jsonKey   = ($tipe === 'cpatp') ? 'cpatp_group_id' : 'rpp_group_id';
        $konten    = !empty($item['konten_json']) ? json_decode((string)$item['konten_json'], true) : [];

        if (is_array($konten) && !empty($konten[$jsonKey])) {
            $g = self::getById((int)$konten[$jsonKey]);
            if ($g && ($g['tipe'] ?? '') === $groupType) {
                return $g;
            }
        }

        $db = Database::getInstance();
        $g = $db->find("
            SELECT p.*, ta.nama_tahun
            FROM perangkat_pembelajaran p
            LEFT JOIN tahun_akademik ta ON ta.id = p.tahun_akademik_id
            WHERE p.tipe = ? AND p.unit = ? AND p.tahun_akademik_id = ? AND p.semester = ?
            ORDER BY p.id DESC
            LIMIT 1
        ", [$groupType, $item['unit'] ?? 'SD', (int)($item['tahun_akademik_id'] ?? 0), $item['semester'] ?? 'Ganjil']);

        return $g ?: null;
    }

    /**
     * Perbarui jadwal tanggal buka, batas waktu, dan status buka_paksa pada folder grup
     */
    public static function updateFolderDeadline(
        int $groupId,
        ?string $tanggalBuka,
        ?string $tanggalTutup,
        int $bukaPaksa = 0,
        ?int $userId = null,
        ?string $userNama = null
    ): bool {
        self::ensureTables();
        $uid = $userId ?? ((class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1);
        $uname = $userNama ?? ((class_exists('Auth') && Auth::name()) ? (string)Auth::name() : 'Administrator');

        $ok = self::update($groupId, [
            'tanggal_buka'        => $tanggalBuka,
            'tanggal_tutup'       => $tanggalTutup,
            'buka_paksa'          => $bukaPaksa ? 1 : 0,
            'deadline_updated_by' => $uid,
            'deadline_updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($ok) {
            $note = 'Pengaturan batas waktu folder diperbarui — Buka: '
                . ($tanggalBuka ? self::formatDeadlineIndo($tanggalBuka) : 'Langsung')
                . ', Tutup: '
                . ($tanggalTutup ? self::formatDeadlineIndo($tanggalTutup) : 'Tanpa Batas')
                . ($bukaPaksa ? ' [Buka Paksa Aktif]' : '');
            self::addLog($groupId, $uid, $uname, 'revisi', $note);
        }

        return $ok;
    }

    /**
     * Filter visibilitas untuk Admin / Non-Personal:
     * Draft yang dibuat oleh akun personal (HEB, HES, CP/ATP, Prosem, Prota, RPP)
     * TIDAK tampil di Admin sebelum guru klik Kirim / Kumpulkan.
     * Kecuali dokumen dibuat oleh Admin (created_by_admin = 1) atau oleh user itu sendiri.
     */
    public static function adminDraftVisibilitySql(string $alias = 'p', array &$params = []): string
    {
        if (class_exists('Auth') && Auth::isPersonalScope()) {
            return '1=1';
        }
        $prefix = $alias !== '' ? "{$alias}." : '';
        $uid = (class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 0;
        $params[] = $uid;
        return "({$prefix}tipe NOT IN ('hes','heb','cpatp','prota','prosem','rpp') OR {$prefix}status <> 'draft' OR {$prefix}created_by_admin = 1 OR {$prefix}created_by = ?)";
    }

    /**
     * Rekam pengiriman / pengumpulan dokumen oleh guru (Kirim / Kumpulkan):
     * - Ubah status menjadi 'diajukan'
     * - Catat waktu kirim (submitted_at) & status ketepatan (tepat_waktu / terlambat + menit)
     * - Kirim notifikasi real-time ke Admin / Verifikator Perangkat (Web Lonceng + Push + Mobile)
     */
    public static function recordSubmission(
        int $id,
        ?string $catatan = null,
        ?int $userId = null,
        ?string $userNama = null
    ): array {
        self::ensureTables();
        $item = self::getById($id);
        if (!$item) {
            return ['success' => false, 'ketepatan_waktu' => null, 'terlambat_menit' => 0, 'label' => '-'];
        }

        $uid = $userId ?? ((class_exists('Auth') && Auth::id()) ? (int)Auth::id() : 1);
        $uname = $userNama ?? ((class_exists('Auth') && Auth::name()) ? (string)Auth::name() : 'Guru');

        $nowTs = time();
        $nowStr = date('Y-m-d H:i:s', $nowTs);
        $ketepatan = 'tepat_waktu';
        $terlambatMenit = 0;

        $parentGroup = self::findParentGroupForDocument($item);
        if ($parentGroup && !empty($parentGroup['tanggal_tutup'])) {
            $tutupTs = strtotime((string)$parentGroup['tanggal_tutup']);
            if ($tutupTs !== false && $nowTs > $tutupTs) {
                $ketepatan = 'terlambat';
                $terlambatMenit = max(1, (int)ceil(($nowTs - $tutupTs) / 60));
            }
        }

        $db = Database::getInstance();
        $db->update('perangkat_pembelajaran', [
            'status'          => 'diajukan',
            'catatan_revisi'  => null,
            'approved_by'     => null,
            'approved_at'     => null,
            'submitted_at'    => $nowStr,
            'ketepatan_waktu' => $ketepatan,
            'terlambat_menit' => $terlambatMenit,
        ], 'id = ?', [$id]);

        $ketLabel = ($ketepatan === 'terlambat')
            ? ('Terlambat ' . self::formatDurationShort($terlambatMenit * 60))
            : 'Tepat Waktu';
        $logNote = trim(($catatan ?: 'Dokumen dikirim / dikumpulkan untuk verifikasi.') . " [{$ketLabel}]");
        self::addLog($id, $uid, $uname, 'ajukan', $logNote);

        // Kirim notifikasi ke Admin / Verifikator Perangkat
        self::notifyAdminsOnSubmission($id, $ketepatan, $terlambatMenit, $uid, $uname);

        return [
            'success'         => true,
            'submitted_at'    => $nowStr,
            'ketepatan_waktu' => $ketepatan,
            'terlambat_menit' => $terlambatMenit,
            'label'           => $ketLabel,
        ];
    }

    /**
     * Kirim notifikasi real-time ke Admin & Verifikator (perangkat.approve) saat guru mengirim/mengumpulkan perangkat
     */
    public static function notifyAdminsOnSubmission(
        int $perangkatId,
        string $ketepatan = 'tepat_waktu',
        int $terlambatMenit = 0,
        ?int $senderId = null,
        ?string $senderName = null
    ): void {
        try {
            $item = self::getById($perangkatId);
            if (!$item) {
                return;
            }
            if (!is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                return;
            }
            require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';

            $db = Database::getInstance();
            $unitNorm = strtoupper(trim((string)($item['unit'] ?? '')));

            $approverRows = $db->findAll("
                SELECT DISTINCT u.id, u.pegawai_id, u.allowed_jenjang,
                       r.slug AS role_slug, r.allowed_jenjang AS role_allowed_jenjang
                FROM `users` u
                INNER JOIN `user_roles` ur ON ur.user_id = u.id
                INNER JOIN `roles` r ON r.id = ur.role_id
                LEFT JOIN `role_permissions` rp ON rp.role_id = ur.role_id
                LEFT JOIN `permissions` p ON p.id = rp.permission_id
                WHERE u.is_active = 1
                  AND (
                      LOWER(r.slug) IN ('super_admin', 'super-admin', 'admin')
                      OR p.slug IN ('perangkat.approve')
                  )
                  AND (u.jenis_otorisasi IS NULL OR u.jenis_otorisasi <> 'personal')
            ");

            $allApproverIds = [];
            $otherApproverIds = [];
            $approverPegawaiIds = [];

            foreach ($approverRows as $ar) {
                $uid = (int)($ar['id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                $rSlug = strtolower(trim((string)($ar['role_slug'] ?? '')));
                $isSuper = in_array($rSlug, ['super_admin', 'super-admin'], true);

                if (!$isSuper && $unitNorm !== '') {
                    $allowedStr = trim((string)($ar['allowed_jenjang'] ?? ''));
                    if ($allowedStr === '') {
                        $allowedStr = trim((string)($ar['role_allowed_jenjang'] ?? ''));
                    }
                    if ($allowedStr !== '' && strtoupper($allowedStr) !== 'ALL') {
                        $allowedUnits = PusatNotifikasiModel::parseUnitsList($allowedStr);
                        if (!empty($allowedUnits) && !in_array('ALL', $allowedUnits, true) && !in_array($unitNorm, $allowedUnits, true)) {
                            continue;
                        }
                    }
                }

                $allApproverIds[$uid] = true;
                if ($uid !== (int)($senderId ?? 0)) {
                    $otherApproverIds[$uid] = true;
                }
                if (!empty($ar['pegawai_id'])) {
                    $approverPegawaiIds[(int)$ar['pegawai_id']] = true;
                }
            }

            $targetUserIds = !empty($otherApproverIds) ? array_keys($otherApproverIds) : array_keys($allApproverIds);
            if (empty($targetUserIds)) {
                return;
            }

            $tipeMap = [
                'hes'    => 'HES',
                'heb'    => 'HEB',
                'cpatp'  => 'CP & ATP',
                'prota'  => 'Prota',
                'prosem' => 'Prosem',
                'rpp'    => 'RPP / Modul Ajar',
            ];
            $tipeLabel = $tipeMap[$item['tipe'] ?? ''] ?? strtoupper((string)($item['tipe'] ?? 'Perangkat'));
            $guruNama = trim((string)($item['guru_nama'] ?: ($senderName ?: 'Guru')));
            $judulDoc = trim((string)($item['judul'] ?: 'Dokumen'));
            $ketInfo = ($ketepatan === 'terlambat')
                ? ('⏰ Terlambat ' . self::formatDurationShort($terlambatMenit * 60))
                : '✅ Tepat Waktu';

            $pesan = "{$guruNama}" . ($unitNorm !== '' ? " (Unit {$unitNorm})" : '')
                . " mengirimkan {$tipeLabel}: \"{$judulDoc}\".\n"
                . "Status Pengumpulan: {$ketInfo}.";

            PusatNotifikasiModel::sendPersonalNotification($targetUserIds, array_keys($approverPegawaiIds), [
                'judul'            => "📥 Pengumpulan {$tipeLabel} Baru",
                'pesan'            => $pesan,
                'link_url'         => '/kelola-perangkat-pembelajaran/verifikasi?tab=pending&tipe=' . urlencode((string)($item['tipe'] ?? 'semua')),
                'link_label'       => 'Periksa & Verifikasi',
                'prioritas'        => ($ketepatan === 'terlambat') ? 'warning' : 'info',
                'target_platform'  => 'both',
                'topic'            => 'perangkat_submit_' . ($item['tipe'] ?? 'doc'),
                'unit'             => $unitNorm,
                'notify_admins'    => true,
                'admin_perm_slugs' => ['perangkat.approve'],
                'created_by'       => $senderId,
                'created_by_name'  => $guruNama,
            ]);
        } catch (Throwable $e) {
            error_log('notifyAdminsOnSubmission error: ' . $e->getMessage());
        }
    }

    /**
     * Format badge ketepatan waktu pengumpulan untuk ditampilkan di tabel & detail
     */
    public static function formatKetepatanBadge(array $row): array
    {
        $status = (string)($row['status'] ?? 'draft');
        $ket    = (string)($row['ketepatan_waktu'] ?? '');
        $menit  = (int)($row['terlambat_menit'] ?? 0);
        $subAt  = !empty($row['submitted_at']) ? self::formatDeadlineIndo((string)$row['submitted_at']) : '';

        if ($ket === 'terlambat') {
            $dur = $menit > 0 ? (' (+' . self::formatDurationShort($menit * 60) . ')') : '';
            return [
                'has_badge' => true,
                'text'      => '⏰ Terlambat' . $dur,
                'class'     => 'bg-rose-50 text-rose-700 border-rose-200',
                'sub'       => $subAt !== '' ? ('Dikirim: ' . $subAt) : '',
            ];
        }
        if ($ket === 'tepat_waktu') {
            return [
                'has_badge' => true,
                'text'      => '✅ Tepat Waktu',
                'class'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'sub'       => $subAt !== '' ? ('Dikirim: ' . $subAt) : '',
            ];
        }
        if ($status === 'draft') {
            return [
                'has_badge' => true,
                'text'      => '📝 Belum Dikirim',
                'class'     => 'bg-slate-100 text-slate-500 border-slate-200',
                'sub'       => 'Masih draft pengeditan',
            ];
        }
        return [
            'has_badge' => false,
            'text'      => '',
            'class'     => '',
            'sub'       => $subAt !== '' ? ('Dikirim: ' . $subAt) : '',
        ];
    }

    /**
     * Get active teachers/pegawai list
     */
    public static function getGuruList(): array
    {
        $db = Database::getInstance();
        try {
            $params = [];
            $uCond = class_exists('Auth') ? Auth::unitSqlCondition('unit_tugas', $params) : '1=1';
            $pCond = class_exists('Auth') ? Auth::personalPegawaiSqlCondition('id', $params) : '1=1';
            return $db->findAll("
                SELECT id, nama, niy AS nip, jabatan, unit_tugas, email, no_wa
                FROM pegawai
                WHERE is_active = 1 AND ({$uCond}) AND ({$pCond})
                ORDER BY nama ASC
            ", $params);
        } catch (Exception $e) {
            return $db->findAll("
                SELECT id, full_name AS nama, '' AS nip, 'Guru' AS jabatan, 'Sekolah' AS unit_tugas, email, phone AS no_wa
                FROM users
                WHERE is_active = 1
                ORDER BY full_name ASC
            ");
        }
    }

    /**
     * Detect matching teacher for the current logged-in user
     */
    public static function getLoggedInGuru(): ?array
    {
        if (!class_exists('Auth') || !Auth::check()) {
            return null;
        }

        $linked = Auth::findLinkedPegawai();
        if ($linked && !empty($linked['id'])) {
            return [
                'id'         => $linked['id'],
                'nama'       => $linked['nama'] ?? '',
                'nip'        => $linked['niy'] ?? ($linked['nik'] ?? ''),
                'jabatan'    => $linked['jabatan'] ?? '',
                'unit_tugas' => $linked['unit_tugas'] ?? '',
            ];
        }

        $userId = Auth::id();
        $userName = trim(Auth::name() ?? '');
        $userObj = Auth::user();
        $userEmail = trim($userObj['email'] ?? '');
        $userPhone = trim($userObj['phone'] ?? '');

        $db = Database::getInstance();

        try {
            // 1. Match by email in pegawai
            if (!empty($userEmail)) {
                $p = $db->find("SELECT id, nama, niy AS nip, jabatan, unit_tugas FROM pegawai WHERE is_active = 1 AND email = ? LIMIT 1", [$userEmail]);
                if ($p) return $p;
            }

            // 2. Match by exact or partial name in pegawai
            if (!empty($userName) && strtolower($userName) !== 'super admin' && strtolower($userName) !== 'administrator') {
                $p = $db->find("SELECT id, nama, niy AS nip, jabatan, unit_tugas FROM pegawai WHERE is_active = 1 AND (nama = ? OR nama LIKE ?) LIMIT 1", [$userName, "%{$userName}%"]);
                if ($p) return $p;
            }

            // 3. Match by phone/no_wa
            if (!empty($userPhone)) {
                $p = $db->find("SELECT id, nama, niy AS nip, jabatan, unit_tugas FROM pegawai WHERE is_active = 1 AND (no_wa = ? OR kontak_darurat_1_no_hp = ?) LIMIT 1", [$userPhone, $userPhone]);
                if ($p) return $p;
            }
        } catch (Exception $e) {
            // Ignore DB error
        }

        // Return user info if not in pegawai table (e.g. Admin / Super Admin)
        return [
            'id' => null,
            'nama' => $userName ?: 'Administrator',
            'nip' => '',
            'jabatan' => 'Administrator',
            'unit_tugas' => 'Semua Unit',
            'is_admin' => true
        ];
    }

    /**
     * Normalize teacher's unit_tugas string into PAUD, SD, SMP, or SMA
     */
    public static function normalizeUnit(?string $unit): string
    {
        if (empty($unit)) return 'SD';
        $u = strtoupper(trim($unit));
        if (strpos($u, 'PAUD') !== false || strpos($u, 'TK') !== false || strpos($u, 'KB') !== false || strpos($u, 'RA') !== false) return 'PAUD';
        if (strpos($u, 'SD') !== false || strpos($u, 'MI') !== false) return 'SD';
        if (strpos($u, 'SMP') !== false || strpos($u, 'MTS') !== false) return 'SMP';
        if (strpos($u, 'SMA') !== false || strpos($u, 'SMK') !== false || strpos($u, 'MA') !== false) return 'SMA';
        return in_array($u, ['PAUD', 'SD', 'SMP', 'SMA']) ? $u : 'SD';
    }

    /**
     * Get Academic Years
     */
    public static function getTahunAkademikList(): array
    {
        $db = Database::getInstance();
        try {
            return $db->findAll("
                SELECT id, nama_tahun, is_active
                FROM tahun_akademik
                ORDER BY is_active DESC, nama_tahun DESC
            ");
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get Classes list
     */
    public static function getKelasList(?int $tahunAkademikId = null): array
    {
        $db = Database::getInstance();
        try {
            $sql = "SELECT id, nama_kelas, wali_kelas FROM kelas WHERE is_active = 1";
            $params = [];
            if ($tahunAkademikId) {
                $sql .= " AND tahun_akademik_id = ?";
                $params[] = $tahunAkademikId;
            }
            if (class_exists('Auth')) {
                $kCond = Auth::kelasSqlCondition('nama_kelas', $params);
                if ($kCond !== '1=1') {
                    $sql .= " AND ({$kCond})";
                }
            }
            $sql .= " ORDER BY nama_kelas ASC";
            return $db->findAll($sql, $params);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Handle File Upload
     */
    public static function uploadFile(array $file, string $subfolder = 'perangkat'): ?string
    {
        if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt)) {
            return null;
        }

        $uploadDir = BASE_PATH . '/storage/uploads/' . $subfolder;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = 'doc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $uploadDir . '/' . $fileName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return 'storage/uploads/' . $subfolder . '/' . $fileName;
        }

        return null;
    }

    /**
     * Sanitasi URL eksternal (hanya izinkan http/https).
     */
    public static function sanitizeExternalUrl(string $rawUrl): ?string
    {
        $url = trim($rawUrl);
        if ($url === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $url)) {
            // Tolak skema berbahaya seperti javascript:, data:, vbscript:
            if (preg_match('#^[a-zA-Z][a-zA-Z0-9+\-.]*:#', $url)) {
                return null;
            }
            $url = 'https://' . ltrim($url, '/');
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        return $url;
    }

    /**
     * Ekstrak Video ID YouTube (11 karakter) dari berbagai format URL YouTube.
     */
    public static function extractYoutubeId(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        $patterns = [
            '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                return $m[1];
            }
        }
        return null;
    }

    /**
     * Upload banyak gambar media pembelajaran RPP ke public/uploads/rpp-media/.
     */
    public static function uploadRppMediaImages(array $files, array $captions = []): array
    {
        $uploaded = [];
        if (empty($files) || empty($files['name'])) {
            return $uploaded;
        }

        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmpNames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $errors = is_array($files['error']) ? $files['error'] : [$files['error']];
        $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $maxBytes = 5 * 1024 * 1024; // 5 MB per gambar

        $uploadDir = BASE_PATH . '/public/uploads/rpp-media';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        foreach ($names as $idx => $origName) {
            $err = $errors[$idx] ?? UPLOAD_ERR_NO_FILE;
            $tmp = $tmpNames[$idx] ?? '';
            $size = (int)($sizes[$idx] ?? 0);
            if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
                continue;
            }
            if ($size <= 0 || $size > $maxBytes) {
                continue;
            }

            $ext = strtolower(pathinfo((string)$origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }

            $imgInfo = @getimagesize($tmp);
            if (!$imgInfo || empty($imgInfo['mime']) || !in_array(strtolower($imgInfo['mime']), $allowedMime, true)) {
                continue;
            }

            $safeExt = ($ext === 'jpeg') ? 'jpg' : $ext;
            $fileName = 'rpp_img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
            $targetPath = $uploadDir . '/' . $fileName;

            if (@move_uploaded_file($tmp, $targetPath)) {
                $caption = trim((string)($captions[$idx] ?? ''));
                $uploaded[] = [
                    'path' => 'public/uploads/rpp-media/' . $fileName,
                    'caption' => $caption,
                    'original_name' => basename((string)$origName)
                ];
            }
        }

        return $uploaded;
    }

    /**
     * Kumpulkan & normalisasi lampiran media digital RPP:
     * - media_youtube: [{judul, url, video_id}]
     * - media_images:  [{path, caption, original_name}]
     * - media_links:   [{judul, url}]
     */
    public static function collectRppMediaAttachments(array $post, array $files, array $oldKonten = []): array
    {
        // 1. Link YouTube
        $youtubeList = [];
        $ytUrls = isset($post['media_youtube_url']) && is_array($post['media_youtube_url']) ? $post['media_youtube_url'] : [];
        $ytTitles = isset($post['media_youtube_judul']) && is_array($post['media_youtube_judul']) ? $post['media_youtube_judul'] : [];
        foreach ($ytUrls as $idx => $rawUrl) {
            $cleanUrl = self::sanitizeExternalUrl((string)$rawUrl);
            if (!$cleanUrl) {
                continue;
            }
            $videoId = self::extractYoutubeId($cleanUrl);
            $judul = trim((string)($ytTitles[$idx] ?? ''));
            $youtubeList[] = [
                'judul' => $judul,
                'url' => $cleanUrl,
                'video_id' => $videoId ?: ''
            ];
        }

        // 2. Gambar Media (Existing yang dipertahankan + Upload baru)
        $oldImages = isset($oldKonten['media_images']) && is_array($oldKonten['media_images']) ? $oldKonten['media_images'] : [];
        $oldByPath = [];
        foreach ($oldImages as $img) {
            if (!empty($img['path']) && is_string($img['path'])) {
                $oldByPath[$img['path']] = $img;
            }
        }

        $finalImages = [];
        $keptPaths = [];
        $existingPaths = isset($post['media_existing_image_path']) && is_array($post['media_existing_image_path']) ? $post['media_existing_image_path'] : [];
        $existingCaptions = isset($post['media_existing_image_caption']) && is_array($post['media_existing_image_caption']) ? $post['media_existing_image_caption'] : [];

        foreach ($existingPaths as $idx => $path) {
            $path = trim((string)$path);
            // Hanya izinkan path lama yang valid dari data sebelumnya
            if ($path === '' || !isset($oldByPath[$path])) {
                continue;
            }
            $keptPaths[$path] = true;
            $finalImages[] = [
                'path' => $path,
                'caption' => trim((string)($existingCaptions[$idx] ?? ($oldByPath[$path]['caption'] ?? ''))),
                'original_name' => (string)($oldByPath[$path]['original_name'] ?? basename($path))
            ];
        }

        // Hapus file fisik gambar yang dihapus user (hanya jika berada di public/uploads/rpp-media/)
        foreach ($oldByPath as $oldPath => $_img) {
            if (!isset($keptPaths[$oldPath]) && strpos($oldPath, 'public/uploads/rpp-media/') === 0) {
                $absPath = BASE_PATH . '/' . ltrim($oldPath, '/');
                if (is_file($absPath)) {
                    @unlink($absPath);
                }
            }
        }

        // Upload gambar baru (mendukung input berulang per baris maupun multi-file)
        if (!empty($files['media_images'])) {
            $newCaptions = isset($post['media_image_caption']) && is_array($post['media_image_caption']) ? $post['media_image_caption'] : [];
            $newlyUploaded = self::uploadRppMediaImages($files['media_images'], $newCaptions);
            foreach ($newlyUploaded as $newImg) {
                $finalImages[] = $newImg;
            }
        }

        // 3. Link / Tautan Lainnya
        $linksList = [];
        $linkUrls = isset($post['media_link_url']) && is_array($post['media_link_url']) ? $post['media_link_url'] : [];
        $linkTitles = isset($post['media_link_judul']) && is_array($post['media_link_judul']) ? $post['media_link_judul'] : [];
        foreach ($linkUrls as $idx => $rawUrl) {
            $cleanUrl = self::sanitizeExternalUrl((string)$rawUrl);
            if (!$cleanUrl) {
                continue;
            }
            $judul = trim((string)($linkTitles[$idx] ?? ''));
            $linksList[] = [
                'judul' => $judul,
                'url' => $cleanUrl
            ];
        }

        return [
            'media_youtube' => $youtubeList,
            'media_images' => $finalImages,
            'media_links' => $linksList
        ];
    }

    /**
     * Render teks biasa dengan auto-link URL yang aman dari XSS.
     */
    public static function renderTextWithLinks(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $linked = preg_replace_callback(
            '~(https?://[^\s<>"\']+)~i',
            function (array $m): string {
                $url = $m[1];
                $trailing = '';
                while ($url !== '' && in_array(substr($url, -1), ['.', ',', ';', ')', ']', '!'], true)) {
                    $trailing = substr($url, -1) . $trailing;
                    $url = substr($url, 0, -1);
                }
                return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" class="text-primary-600 hover:text-primary-800 underline break-all">' . $url . '</a>' . $trailing;
            },
            $escaped
        );
        return nl2br($linked ?? $escaped);
    }

    /**
     * Daftar resmi 10 tahap Pelaksanaan Pembelajaran Pendekatan TERPADU (JSIT).
     */
    public static function getTerpaduStepsMeta(): array
    {
        return [
            'opener'        => 'Pembukaan (Opener)',
            'telaah'        => 'Telaah',
            'eksplorasi'    => 'Eksplorasi',
            'rumuskan'      => 'Rumuskan',
            'presentasikan' => 'Presentasikan',
            'aplikasikan'   => 'Aplikasikan',
            'kaitkan'       => 'Kaitkan dan Simpulkan',
            'duniawi'       => 'Duniawi',
            'ukhrowi'       => 'Ukhrowi',
            'closure'       => 'Closure / Penutup',
        ];
    }

    /**
     * Normalisasi daftar key tahap TERPADU yang dinonaktifkan (di-X oleh guru).
     */
    public static function normalizeTerpaduHiddenSteps($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $allowed = array_keys(self::getTerpaduStepsMeta());
        $clean = [];
        foreach ($raw as $val) {
            $k = trim((string)$val);
            if ($k !== '' && in_array($k, $allowed, true)) {
                $clean[$k] = $k;
            }
        }
        return array_values($clean);
    }

    /**
     * Daftar kolom penilaian yang bisa di-X (AfL, AaL, AoL).
     */
    public static function getPenilaianColsMeta(): array
    {
        return [
            'afl' => 'Assessment for Learning (AfL)',
            'aal' => 'Assessment as Learning (AaL)',
            'aol' => 'Assessment of Learning (AoL)',
        ];
    }

    /**
     * Daftar baris ranah penilaian yang bisa di-X (Sikap, Keterampilan, Pengetahuan).
     */
    public static function getPenilaianRowsMeta(): array
    {
        return [
            'sikap'     => 'Sikap / Attitude',
            'skill'     => 'Keterampilan / Skill',
            'knowledge' => 'Pengetahuan / Knowledge',
        ];
    }

    /**
     * Normalisasi daftar kolom penilaian (afl/aal/aol) yang disembunyikan.
     */
    public static function normalizePenilaianHiddenCols($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $allowed = array_keys(self::getPenilaianColsMeta());
        $clean = [];
        foreach ($raw as $val) {
            $k = trim((string)$val);
            if ($k !== '' && in_array($k, $allowed, true)) {
                $clean[$k] = $k;
            }
        }
        return array_values($clean);
    }

    /**
     * Normalisasi daftar baris ranah penilaian (sikap/skill/knowledge) yang disembunyikan.
     */
    public static function normalizePenilaianHiddenRows($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $allowed = array_keys(self::getPenilaianRowsMeta());
        $clean = [];
        foreach ($raw as $val) {
            $k = trim((string)$val);
            if ($k !== '' && in_array($k, $allowed, true)) {
                $clean[$k] = $k;
            }
        }
        return array_values($clean);
    }
}
