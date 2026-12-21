<?php
/**
 * ProkerModel - Model Modul Program Kerja (Proker) Support System (Group: Administrasi)
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur:
 * - Khusus untuk Pegawai Support System (dan Atasan Langsungnya + Admin)
 * - Input Program Kerja bisa oleh Staff Support System maupun Atasan Langsung
 * - Jika Staff menginput Proker, otomatis masuk ke daftar & Matrix Atasan Langsung (serta notif lonceng/Push)
 * - Matrix realisasi interaktif sesuai Bulan (Jan–Des) dan Tanggal (1–31):
 *   - Hijau  (terlaksana)       : Centang Hijau ✓
 *   - Kuning (on_progress)      : On Progress ◔
 *   - Merah  (tidak_terlaksana) : Tidak Terlaksana ✕
 * - Granular RBAC + dukungan Akun Personal Support System
 */

class ProkerModel
{
    private static bool $initialized = false;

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
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_proker', 'v1')) {
            $needsSchema = false;
        }

        if ($needsSchema) {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `proker_program` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `tahun` SMALLINT(4) NOT NULL DEFAULT 2026,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `atasan_pegawai_id` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `unit` VARCHAR(80) NOT NULL DEFAULT 'Yayasan',
                    `jabatan` VARCHAR(150) DEFAULT NULL,
                    `bidang` VARCHAR(120) DEFAULT NULL,
                    `nama_program` VARCHAR(220) NOT NULL,
                    `kegiatan` TEXT DEFAULT NULL,
                    `indikator` VARCHAR(255) DEFAULT NULL,
                    `anggaran` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `tanggal_mulai` DATE NOT NULL,
                    `tanggal_selesai` DATE NOT NULL,
                    `status_program` ENUM('rencana','on_progress','terlaksana','tidak_terlaksana') NOT NULL DEFAULT 'rencana',
                    `catatan` TEXT DEFAULT NULL,
                    `input_by_pegawai_id` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `input_by_nama` VARCHAR(150) DEFAULT NULL,
                    `input_role` ENUM('staff','atasan','admin') NOT NULL DEFAULT 'staff',
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pp_tahun_peg` (`tahun`, `pegawai_id`),
                    KEY `idx_pp_atasan` (`atasan_pegawai_id`, `tahun`),
                    KEY `idx_pp_dates` (`tanggal_mulai`, `tanggal_selesai`),
                    KEY `idx_pp_unit` (`unit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `proker_matrix_log` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `program_id` INT(11) NOT NULL,
                    `mode_periode` ENUM('tanggal','bulan') NOT NULL DEFAULT 'tanggal',
                    `tanggal` DATE NOT NULL,
                    `tahun` SMALLINT(4) NOT NULL,
                    `bulan` TINYINT(2) NOT NULL,
                    `status` ENUM('terlaksana','on_progress','tidak_terlaksana') NOT NULL,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `updated_by_pegawai_id` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `updated_by_nama` VARCHAR(150) DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pml_prog_mode_tgl` (`program_id`, `mode_periode`, `tanggal`),
                    KEY `idx_pml_prog_ym` (`program_id`, `tahun`, `bulan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Pastikan kolom atasan_pegawai_id tersedia pada pegawai_penugasan
            try {
                $colAtasan = $pdo->query("SHOW COLUMNS FROM `pegawai_penugasan` LIKE 'atasan_pegawai_id'")->fetch();
                if (!$colAtasan) {
                    $pdo->exec("ALTER TABLE `pegawai_penugasan` ADD COLUMN `atasan_pegawai_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `jabatan_id`, ADD INDEX `idx_penugasan_atasan` (`atasan_pegawai_id`)");
                }
            } catch (Throwable $e) {}

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_proker', 'v1');
            }
        }

        self::ensureModuleAndPermissions();
    }

    /**
     * Daftarkan modul Proker Support System pada Group Administrasi + granular RBAC permissions
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_proker_rbac', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" /></svg>';
            $desc = 'Program Kerja (Proker) khusus Support System: input oleh Staff maupun Atasan Langsung, sinkron otomatis ke Atasan Langsung, dan Matrix bulanan & harian (Terlaksana / On Progress / Tidak Terlaksana).';

            $mod = self::db()->find("SELECT id FROM `modules` WHERE `slug` = 'kelola-proker' LIMIT 1");
            if (!$mod) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Proker Support System', 'kelola-proker', ?, 'Administrasi', ?, '#059669', '/kelola-proker', 37, 1, NOW(), NOW())
                ", [$desc, $iconSvg]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$mod['id'];
                self::db()->query("
                    UPDATE `modules`
                    SET `name` = 'Proker Support System', `description` = ?, `module_group` = 'Administrasi', `route` = '/kelola-proker', `is_active` = 1, `updated_at` = NOW()
                    WHERE `id` = ?
                ", [$desc, $modId]);
            }

            $perms = [
                ['proker.dashboard',       'Dashboard Proker Support System',   'Melihat persentase keterlaksanaan proker per bulan & tahun'],
                ['proker.matrix.view',     'Lihat Matrix Proker (Tgl & Bulan)', 'Melihat matrix progres proker per tanggal (1-31) & per bulan (Jan-Des)'],
                ['proker.matrix.update',   'Update Status Matrix Proker',       'Mengubah status centang hijau, on progress kuning, atau merah pada matrix'],
                ['proker.matrix.export',   'Cetak & Export Matrix Proker',      'Mencetak Matrix Proker (F4) dan mengunduh laporan Excel'],
                ['proker.program.view',    'Lihat Daftar Program Kerja',        'Melihat daftar program kerja staff & atasan langsung'],
                ['proker.program.create',  'Input Program Kerja Baru',          'Menambahkan program kerja baru untuk diri sendiri maupun bawahan'],
                ['proker.program.update',  'Edit Program Kerja',                'Mengubah rincian target, jadwal & penanggung jawab program kerja'],
                ['proker.program.delete',  'Hapus Program Kerja',               'Menghapus program kerja dari daftar & matrix'],
                ['proker.program.approve', 'Verifikasi & Evaluasi Proker',      'Memverifikasi keterlaksanaan program kerja oleh Atasan Langsung/Admin'],
            ];

            $permMap = [];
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
                $permMap[$slug] = $pid;
                $link = self::db()->find("SELECT module_id FROM `module_permissions` WHERE `module_id` = ? AND `permission_id` = ? LIMIT 1", [$modId, $pid]);
                if (!$link) {
                    self::db()->query("INSERT INTO `module_permissions` (`module_id`, `permission_id`) VALUES (?, ?)", [$modId, $pid]);
                }
            }

            // Grant penuh untuk Admin / Super Admin / Operator
            $adminRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) IN ('super_admin','super-admin','admin','operator')")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($adminRoles as $rid) {
                foreach ($permMap as $pid) {
                    $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)")->execute([(int)$rid, (int)$pid]);
                }
            }

            // Grant akses operasional untuk role staff / support_system / pegawai / personal
            $staffRoles = $pdo->query("SELECT id FROM `roles` WHERE LOWER(slug) LIKE '%staff%' OR LOWER(slug) LIKE '%support%' OR LOWER(slug) LIKE '%pegawai%' OR LOWER(slug) LIKE '%personal%'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($staffRoles as $rid) {
                foreach (['proker.dashboard', 'proker.matrix.view', 'proker.matrix.update', 'proker.matrix.export', 'proker.program.view', 'proker.program.create', 'proker.program.update'] as $sl) {
                    if (!empty($permMap[$sl])) {
                        $pdo->prepare("INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)")->execute([(int)$rid, (int)$permMap[$sl]]);
                    }
                }
            }

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_proker_rbac', 'v1');
            }
        } catch (Throwable $e) {
            error_log('ProkerModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    public static function bulanIndo(int $m): string
    {
        $map = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        return $map[$m] ?? (string)$m;
    }

    public static function bulanShort(int $m): string
    {
        $map = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
        return $map[$m] ?? (string)$m;
    }

    public static function formatTanggalIndo(?string $dateStr): string
    {
        if (empty($dateStr) || $dateStr === '0000-00-00') return '-';
        $ts = strtotime($dateStr);
        if (!$ts) return (string)$dateStr;
        return (int)date('j', $ts) . ' ' . self::bulanShort((int)date('n', $ts)) . ' ' . date('Y', $ts);
    }

    public static function parseNominal($raw): float
    {
        $s = trim((string)$raw);
        if ($s === '') return 0.0;
        $s = preg_replace('/[^\d,.-]/', '', $s);
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        } else {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }
        return max(0.0, round((float)$s, 2));
    }

    /**
     * Ambil daftar seluruh Pegawai Support System aktif (berdasarkan Penugasan Aktif / master_jabatan.kategori = 'support_system' atau jenis_pegawai)
     * lengkap dengan info Unit, Jabatan, dan Atasan Langsung (`atasan_pegawai_id`).
     */
    public static function getSupportSystemPegawaiList(?array $onlyPegawaiIds = null): array
    {
        self::init();
        $params = [];
        $extraWhere = '';
        if ($onlyPegawaiIds !== null) {
            $clean = array_values(array_unique(array_filter(array_map('intval', $onlyPegawaiIds), static fn($v) => $v > 0)));
            if (empty($clean)) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($clean), '?'));
            $extraWhere = " AND p.id IN ({$ph})";
            $params = $clean;
        }

        $rows = self::db()->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy, p.jenis_pegawai, p.jabatan AS peg_jabatan, p.unit_tugas AS peg_unit,
                   pen.sk_unit, pen.sk_jabatan, pen.sk_kategori, pen.atasan_pegawai_id,
                   atasan.nama AS atasan_nama, atasan.gelar AS atasan_gelar
            FROM `pegawai` p
            LEFT JOIN (
                SELECT pp.pegawai_id,
                       SUBSTRING_INDEX(GROUP_CONCAT(mu.nama ORDER BY (pg.is_active = 1) DESC, pp.id DESC SEPARATOR '||'), '||', 1) AS sk_unit,
                       SUBSTRING_INDEX(GROUP_CONCAT(mj.nama ORDER BY (pg.is_active = 1) DESC, pp.id DESC SEPARATOR '||'), '||', 1) AS sk_jabatan,
                       SUBSTRING_INDEX(GROUP_CONCAT(mj.kategori ORDER BY (pg.is_active = 1) DESC, pp.id DESC SEPARATOR '||'), '||', 1) AS sk_kategori,
                       MAX(CASE WHEN pp.atasan_pegawai_id IS NOT NULL AND pp.atasan_pegawai_id > 0 THEN pp.atasan_pegawai_id ELSE NULL END) AS atasan_pegawai_id
                FROM `pegawai_penugasan` pp
                LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                LEFT JOIN `master_unit_tugas` mu ON mu.id = pp.unit_tugas_id
                LEFT JOIN `master_jabatan` mj ON mj.id = pp.jabatan_id
                WHERE pp.status = 'Aktif' AND COALESCE(pg.is_active, 1) = 1
                GROUP BY pp.pegawai_id
            ) pen ON pen.pegawai_id = p.id
            LEFT JOIN `pegawai` atasan ON atasan.id = pen.atasan_pegawai_id
            WHERE p.is_active = 1
              {$extraWhere}
            ORDER BY p.nama ASC
        ", $params);

        $out = [];
        foreach ($rows as $r) {
            $skKat = strtolower(trim((string)($r['sk_kategori'] ?? '')));
            $rawJp = strtolower(trim((string)($r['jenis_pegawai'] ?? '')));
            $jab   = trim((string)($r['sk_jabatan'] ?? '')) ?: trim((string)($r['peg_jabatan'] ?? ''));

            $isSupport = ($skKat === 'support_system')
                || str_contains($rawJp, 'support')
                || str_contains($rawJp, 'staff')
                || str_contains($rawJp, 'staf')
                || str_contains($rawJp, 'tendik')
                || ($skKat === '' && $rawJp !== 'guru' && stripos($jab, 'guru') === false && stripos($jab, 'wali kelas') === false);

            // Jika dipanggil dengan daftar spesifik (misal atasan langsung sendiri), tetap sertakan meski jabatannya struktural
            if (!$isSupport && $onlyPegawaiIds === null) {
                continue;
            }

            $g = trim((string)($r['gelar'] ?? ''));
            $ag = trim((string)($r['atasan_gelar'] ?? ''));
            $r['nama_tampil'] = trim((string)$r['nama'] . ($g !== '' && stripos((string)$r['nama'], $g) === false ? ', ' . $g : ''));
            $r['atasan_nama_tampil'] = !empty($r['atasan_nama'])
                ? trim((string)$r['atasan_nama'] . ($ag !== '' && stripos((string)$r['atasan_nama'], $ag) === false ? ', ' . $ag : ''))
                : '';
            $r['unit_efektif'] = trim((string)($r['sk_unit'] ?? '')) ?: (trim((string)($r['peg_unit'] ?? '')) ?: 'Yayasan');
            $r['jabatan_efektif'] = $jab ?: 'Support System';
            $r['is_support_system'] = $isSupport;
            $out[] = $r;
        }
        return $out;
    }

    /**
     * Cari semua ID staff bawahan yang menunjuk $atasanPegawaiId sebagai atasan_pegawai_id pada Penugasan aktif
     */
    public static function getSubordinatePegawaiIds(int $atasanPegawaiId): array
    {
        if ($atasanPegawaiId <= 0) {
            return [];
        }
        try {
            $rows = self::db()->findAll("
                SELECT DISTINCT pp.pegawai_id
                FROM `pegawai_penugasan` pp
                INNER JOIN `pegawai` p ON p.id = pp.pegawai_id AND p.is_active = 1
                LEFT JOIN `penugasan_grup` pg ON pg.id = pp.grup_id
                WHERE pp.status = 'Aktif'
                  AND COALESCE(pg.is_active, 1) = 1
                  AND pp.atasan_pegawai_id = ?
            ", [$atasanPegawaiId]);
            return array_values(array_unique(array_map(static fn($r) => (int)$r['pegawai_id'], $rows)));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Resolve profil & scope akses Proker untuk user yang login:
     * - Admin (non-personal & punya permission/admin role): bisa melihat & input seluruh Support System (hormat unit RBAC)
     * - Atasan Langsung: bisa melihat & input Proker miliknya SENDIRI + seluruh Staff bawahannya
     * - Staff Support System: bisa melihat & input Proker miliknya SENDIRI (otomatis terlihat di Atasan Langsung)
     */
    public static function resolveViewerScope(): array
    {
        self::init();
        $isSuper    = class_exists('Auth') && Auth::isSuperAdmin();
        $isPersonal = class_exists('Auth') && Auth::isPersonalScope();
        $isAdminRole = !$isPersonal && ($isSuper || (class_exists('Auth') && Auth::hasRole('admin')) || RBAC::hasAnyPermission(['proker.delete']));

        $myPid = 0;
        if (class_exists('Auth')) {
            $myPid = $isPersonal ? (int)Auth::personalPegawaiId() : 0;
            if ($myPid <= 0) {
                $linked = Auth::findLinkedPegawai(Auth::user());
                if ($linked && !empty($linked['id'])) {
                    $myPid = (int)$linked['id'];
                }
            }
        }

        $subordinateIds = $myPid > 0 ? self::getSubordinatePegawaiIds($myPid) : [];
        $isAtasan = !empty($subordinateIds);

        $myInfo = null;
        if ($myPid > 0) {
            $mList = self::getSupportSystemPegawaiList([$myPid]);
            $myInfo = $mList[0] ?? null;
        }
        $isSupportPeg = $myInfo ? !empty($myInfo['is_support_system']) : false;

        // Apakah punya akses penuh sebagai Admin (non-personal)
        $isFullAdmin = $isSuper || (!$isPersonal && ($isAdminRole || RBAC::hasPermission('proker.view')));

        // Jika personal scope (atau pejabat atasan langsung yang bukan admin penuh):
        // Hanya Support System atau Atasan Langsung dari staff Support System yang diizinkan masuk!
        $canView = $isFullAdmin || $isSupportPeg || $isAtasan;
        $canCreate = $isSuper || $isFullAdmin || $isSupportPeg || $isAtasan || RBAC::hasPermission('proker.create');
        $canUpdate = $isSuper || $isFullAdmin || $isSupportPeg || $isAtasan || RBAC::hasPermission('proker.update');
        $canDelete = $isSuper || (!$isPersonal && RBAC::hasPermission('proker.delete')) || $isAtasan || $isSupportPeg;
        $canExport = $canView;

        // Tentukan daftar pegawai_id yang boleh dilihat & dikelola oleh user ini
        // null = semua Support System (admin penuh)
        $visiblePegawaiIds = null;
        $roleMode = 'admin';
        if ($isPersonal || (!$isSuper && !$isAdminRole && ($isSupportPeg || $isAtasan))) {
            $visiblePegawaiIds = array_values(array_unique(array_filter(array_merge([$myPid], $subordinateIds), static fn($v) => $v > 0)));
            $roleMode = $isAtasan ? 'atasan' : 'staff';
        }

        $unitRestricted = false;
        $allowedUnits = [];
        if ($visiblePegawaiIds === null && class_exists('Auth') && Auth::isJenjangRestricted() && !$isSuper) {
            $allowedUnits = array_values(array_unique(array_filter(array_map('trim', Auth::getAllowedJenjang()))));
            $unitRestricted = !empty($allowedUnits);
        }

        return [
            'is_super'            => $isSuper,
            'is_personal'         => $isPersonal,
            'is_full_admin'       => ($visiblePegawaiIds === null),
            'role_mode'           => $roleMode, // 'admin' | 'atasan' | 'staff'
            'my_pegawai_id'       => $myPid,
            'my_info'             => $myInfo,
            'is_support_system'   => $isSupportPeg,
            'is_atasan'           => $isAtasan,
            'subordinate_ids'     => $subordinateIds,
            'visible_pegawai_ids' => $visiblePegawaiIds,
            'unit_restricted'     => $unitRestricted,
            'allowed_units'       => $allowedUnits,
            'can_view'            => $canView,
            'can_create'          => $canCreate,
            'can_update'          => $canUpdate,
            'can_delete'          => $canDelete,
            'can_export'          => $canExport,
        ];
    }

    /**
     * Daftar pegawai Support System yang bisa dipilih user saat input Proker / filter
     */
    public static function getSelectablePegawaiForViewer(array $scope): array
    {
        if ($scope['visible_pegawai_ids'] !== null) {
            return self::getSupportSystemPegawaiList($scope['visible_pegawai_ids']);
        }
        $all = self::getSupportSystemPegawaiList(null);
        if (!empty($scope['unit_restricted']) && !empty($scope['allowed_units'])) {
            $alLow = array_map(static fn($u) => strtolower(trim((string)$u)), $scope['allowed_units']);
            return array_values(array_filter($all, static fn($p) => in_array(strtolower(trim((string)$p['unit_efektif'])), $alLow, true)));
        }
        return $all;
    }

    /**
     * Ambil daftar Program Kerja beserta realisasi Matrix-nya
     */
    public static function getProgramsWithMatrix(array $scope, array $filters = []): array
    {
        self::init();
        $tahun = !empty($filters['tahun']) ? (int)$filters['tahun'] : (int)date('Y');
        $bulan = !empty($filters['bulan']) ? max(1, min(12, (int)$filters['bulan'])) : (int)date('n');

        $where = ["pr.tahun = ?"];
        $params = [$tahun];

        // Scope Atasan Langsung / Staff:
        // Atasan melihat Proker miliknya + Proker staff bawahannya (baik via pegawai_id bawahan maupun pr.atasan_pegawai_id = myPid!)
        if ($scope['visible_pegawai_ids'] !== null) {
            $visIds = $scope['visible_pegawai_ids'];
            $myPid = (int)$scope['my_pegawai_id'];
            if (!empty($visIds)) {
                $ph = implode(',', array_fill(0, count($visIds), '?'));
                $where[] = "(pr.pegawai_id IN ({$ph}) OR pr.atasan_pegawai_id = ?)";
                foreach ($visIds as $vid) {
                    $params[] = (int)$vid;
                }
                $params[] = $myPid;
            } else {
                $where[] = "1=0";
            }
        } elseif (!empty($scope['unit_restricted']) && !empty($scope['allowed_units'])) {
            $phU = implode(',', array_fill(0, count($scope['allowed_units']), '?'));
            $where[] = "LOWER(TRIM(pr.unit)) IN ({$phU})";
            foreach ($scope['allowed_units'] as $au) {
                $params[] = strtolower(trim((string)$au));
            }
        }

        if (!empty($filters['pegawai_id'])) {
            $where[] = "pr.pegawai_id = ?";
            $params[] = (int)$filters['pegawai_id'];
        }
        if (!empty($filters['unit']) && $filters['unit'] !== 'semua') {
            $where[] = "LOWER(TRIM(pr.unit)) = LOWER(TRIM(?))";
            $params[] = trim((string)$filters['unit']);
        }
        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $where[] = "pr.status_program = ?";
            $params[] = trim((string)$filters['status']);
        }
        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(pr.nama_program LIKE ? OR pr.kegiatan LIKE ? OR pr.bidang LIKE ? OR p.nama LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $rows = self::db()->findAll("
            SELECT pr.*,
                   p.nama AS peg_nama, p.gelar AS peg_gelar, p.niy AS peg_niy,
                   at.nama AS atasan_nama, at.gelar AS atasan_gelar
            FROM `proker_program` pr
            INNER JOIN `pegawai` p ON p.id = pr.pegawai_id
            LEFT JOIN `pegawai` at ON at.id = pr.atasan_pegawai_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY pr.tanggal_mulai ASC, pr.id DESC
        ", $params);

        if (empty($rows)) {
            return [];
        }

        $progIds = array_map(static fn($r) => (int)$r['id'], $rows);
        $ph = implode(',', array_fill(0, count($progIds), '?'));

        // Ambil seluruh matrix log tahun tersebut untuk semua program ini (batch, 0 N+1!)
        $logs = self::db()->findAll("
            SELECT * FROM `proker_matrix_log`
            WHERE program_id IN ({$ph}) AND tahun = ?
            ORDER BY tanggal ASC
        ", array_merge($progIds, [$tahun]));

        $dailyByProg = [];   // [program_id]['YYYY-MM-DD'] = logRow
        $monthlyByProg = []; // [program_id][1..12] = logRow
        $monthRollup = [];   // [program_id][1..12] = counts from daily logs

        foreach ($logs as $lg) {
            $pid = (int)$lg['program_id'];
            $m   = (int)$lg['bulan'];
            if ($lg['mode_periode'] === 'tanggal') {
                $dailyByProg[$pid][(string)$lg['tanggal']] = $lg;
                if (!isset($monthRollup[$pid][$m])) {
                    $monthRollup[$pid][$m] = ['terlaksana' => 0, 'on_progress' => 0, 'tidak_terlaksana' => 0];
                }
                if (isset($monthRollup[$pid][$m][$lg['status']])) {
                    $monthRollup[$pid][$m][$lg['status']]++;
                }
            } else {
                $monthlyByProg[$pid][$m] = $lg;
            }
        }

        foreach ($rows as &$r) {
            $id = (int)$r['id'];
            $g = trim((string)($r['peg_gelar'] ?? ''));
            $ag = trim((string)($r['atasan_gelar'] ?? ''));
            $r['peg_nama_tampil'] = trim((string)$r['peg_nama'] . ($g !== '' && stripos((string)$r['peg_nama'], $g) === false ? ', ' . $g : ''));
            $r['atasan_nama_tampil'] = !empty($r['atasan_nama'])
                ? trim((string)$r['atasan_nama'] . ($ag !== '' && stripos((string)$r['atasan_nama'], $ag) === false ? ', ' . $ag : ''))
                : '-';
            $r['daily_matrix'] = $dailyByProg[$id] ?? [];
            $r['monthly_matrix'] = $monthlyByProg[$id] ?? [];
            $r['month_rollup'] = $monthRollup[$id] ?? [];

            // Hitung ringkasan status sel matrix untuk bulan aktif
            $cTer = 0; $cProg = 0; $cTdk = 0;
            foreach ($r['daily_matrix'] as $dtStr => $cell) {
                if ((int)($cell['bulan'] ?? 0) === $bulan) {
                    if ($cell['status'] === 'terlaksana') $cTer++;
                    elseif ($cell['status'] === 'on_progress') $cProg++;
                    elseif ($cell['status'] === 'tidak_terlaksana') $cTdk++;
                }
            }
            $r['bulan_counts'] = ['terlaksana' => $cTer, 'on_progress' => $cProg, 'tidak_terlaksana' => $cTdk];

            // Evaluasi status & persentase progres khusus untuk bulan aktif ($bulan)
            $evalBulan = self::evaluateProgramMonthStatus($r, $tahun, $bulan);
            $r['bulan_eval'] = $evalBulan;

            // Evaluasi progres tahunan (seluruh sel matrix atau status_program)
            $r['tahun_pct'] = self::computeProgramYearProgressPct($r);
        }
        unset($r);

        // Jika diminta filter khusus program yang relevan pada bulan tertentu (misal Filter Bulan = Juli)
        $filterByBulan = !empty($filters['filter_by_bulan']) && !empty($filters['bulan']);
        if ($filterByBulan) {
            $rows = array_values(array_filter($rows, static fn($r) => !empty($r['bulan_eval']['relevant'])));
        }

        return $rows;
    }

    /**
     * Evaluasi apakah sebuah Program Kerja relevan pada bulan tertentu (sesuai jadwal mulai-selesai ATAU memiliki log matrix di bulan tsb)
     * serta hitung status efektif dan persentase terlaksananya pada bulan tersebut.
     */
    public static function evaluateProgramMonthStatus(array $program, int $tahun, int $bulan): array
    {
        $bulan = max(1, min(12, $bulan));
        $monthStart = sprintf('%04d-%02d-01', $tahun, $bulan);
        $daysInMonth = (int)date('t', mktime(0, 0, 0, $bulan, 1, $tahun));
        $monthEnd = sprintf('%04d-%02d-%02d', $tahun, $bulan, $daysInMonth);

        $tglMulai = (string)($program['tanggal_mulai'] ?? '');
        $tglSelesai = (string)($program['tanggal_selesai'] ?? '');
        $inSchedule = ($tglMulai !== '' && $tglSelesai !== '' && $tglMulai <= $monthEnd && $tglSelesai >= $monthStart);

        $bc = $program['bulan_counts'] ?? null;
        if ($bc === null) {
            $cTer = 0; $cProg = 0; $cTdk = 0;
            foreach (($program['daily_matrix'] ?? []) as $cell) {
                if ((int)($cell['bulan'] ?? 0) === $bulan) {
                    if (($cell['status'] ?? '') === 'terlaksana') $cTer++;
                    elseif (($cell['status'] ?? '') === 'on_progress') $cProg++;
                    elseif (($cell['status'] ?? '') === 'tidak_terlaksana') $cTdk++;
                }
            }
        } else {
            // Pastikan hitung ulang khusus bulan $bulan jika $bulan bukan bulan aktif awal
            $cTer = 0; $cProg = 0; $cTdk = 0;
            foreach (($program['daily_matrix'] ?? []) as $cell) {
                if ((int)($cell['bulan'] ?? 0) === $bulan) {
                    if (($cell['status'] ?? '') === 'terlaksana') $cTer++;
                    elseif (($cell['status'] ?? '') === 'on_progress') $cProg++;
                    elseif (($cell['status'] ?? '') === 'tidak_terlaksana') $cTdk++;
                }
            }
        }

        $monthlyCell = $program['monthly_matrix'][$bulan] ?? null;
        $monthlySt = is_array($monthlyCell) ? (string)($monthlyCell['status'] ?? '') : '';
        $totalDaily = $cTer + $cProg + $cTdk;
        $hasLogs = ($totalDaily > 0 || $monthlySt !== '');
        $relevant = ($inSchedule || $hasLogs);

        $effStatus = 'rencana';
        $pct = 0.0;

        if ($monthlySt !== '') {
            $effStatus = $monthlySt;
            if ($monthlySt === 'terlaksana') {
                $pct = 100.0;
            } elseif ($monthlySt === 'on_progress') {
                $pct = $totalDaily > 0 ? round(($cTer / $totalDaily) * 100, 1) : 50.0;
                if ($pct <= 0.0) $pct = 50.0;
            } else {
                $pct = 0.0;
            }
        } elseif ($totalDaily > 0) {
            if ($cProg > 0) {
                $effStatus = 'on_progress';
            } elseif ($cTer > 0 && $cTdk === 0) {
                $effStatus = 'terlaksana';
            } elseif ($cTer > 0 && $cTdk > 0) {
                $effStatus = 'on_progress';
            } elseif ($cTdk > 0) {
                $effStatus = 'tidak_terlaksana';
            }
            $pct = round(($cTer / $totalDaily) * 100, 1);
        } elseif ($inSchedule) {
            $progSt = (string)($program['status_program'] ?? 'rencana');
            $effStatus = $progSt;
            if ($progSt === 'terlaksana') $pct = 100.0;
            elseif ($progSt === 'on_progress') $pct = 50.0;
            else $pct = 0.0;
        }

        return [
            'relevant'    => $relevant,
            'in_schedule' => $inSchedule,
            'has_logs'    => $hasLogs,
            'status'      => $effStatus,
            'pct'         => $pct,
            'counts'      => ['terlaksana' => $cTer, 'on_progress' => $cProg, 'tidak_terlaksana' => $cTdk],
        ];
    }

    /**
     * Hitung persentase terlaksana tahunan untuk satu program
     */
    public static function computeProgramYearProgressPct(array $program): float
    {
        $cTer = 0; $tot = 0;
        foreach (($program['daily_matrix'] ?? []) as $dm) {
            $tot++;
            if (($dm['status'] ?? '') === 'terlaksana') $cTer++;
        }
        if ($tot === 0) {
            foreach (($program['monthly_matrix'] ?? []) as $mm) {
                $tot++;
                if (($mm['status'] ?? '') === 'terlaksana') $cTer++;
            }
        }
        if ($tot > 0) {
            return round(($cTer / $tot) * 100, 1);
        }
        $st = (string)($program['status_program'] ?? 'rencana');
        if ($st === 'terlaksana') return 100.0;
        if ($st === 'on_progress') return 50.0;
        return 0.0;
    }

    public static function getProgramById(int $id): ?array
    {
        self::init();
        if ($id <= 0) return null;
        return self::db()->find("SELECT * FROM `proker_program` WHERE `id` = ? LIMIT 1", [$id]);
    }

    /**
     * Cek apakah viewer boleh mengedit / menghapus / mengubah matrix program tertentu
     */
    public static function canViewerManageProgram(array $scope, array $program): bool
    {
        if ($scope['is_full_admin']) {
            if (!empty($scope['unit_restricted']) && !empty($scope['allowed_units'])) {
                $alLow = array_map(static fn($u) => strtolower(trim((string)$u)), $scope['allowed_units']);
                return in_array(strtolower(trim((string)($program['unit'] ?? ''))), $alLow, true);
            }
            return true;
        }
        $myPid = (int)($scope['my_pegawai_id'] ?? 0);
        if ($myPid <= 0) return false;
        if ((int)$program['pegawai_id'] === $myPid) return true;
        if ((int)($program['atasan_pegawai_id'] ?? 0) === $myPid) return true;
        if (in_array((int)$program['pegawai_id'], $scope['subordinate_ids'] ?? [], true)) return true;
        return false;
    }

    /**
     * Simpan / Edit Program Kerja Support System
     * Jika Staff yang menginput, otomatis isi atasan_pegawai_id dari Penugasan Aktif & kirim notifikasi ke Atasan Langsung!
     */
    public static function saveProgram(array $data, array $scope, string $actorNama): int
    {
        self::init();
        $id           = (int)($data['id'] ?? 0);
        $namaProgram  = trim((string)($data['nama_program'] ?? ''));
        $kegiatan     = trim((string)($data['kegiatan'] ?? '')) ?: null;
        $indikator    = trim((string)($data['indikator'] ?? '')) ?: null;
        $bidang       = trim((string)($data['bidang'] ?? '')) ?: null;
        $anggaran     = self::parseNominal($data['anggaran'] ?? 0);
        $tglMulai     = trim((string)($data['tanggal_mulai'] ?? ''));
        $tglSelesai   = trim((string)($data['tanggal_selesai'] ?? ''));
        $statusProg   = in_array($data['status_program'] ?? 'rencana', ['rencana', 'on_progress', 'terlaksana', 'tidak_terlaksana'], true)
            ? $data['status_program']
            : 'rencana';
        $catatan      = trim((string)($data['catatan'] ?? '')) ?: null;

        if ($namaProgram === '') {
            throw new InvalidArgumentException('Nama Program Kerja wajib diisi.');
        }
        if ($tglMulai === '' || $tglSelesai === '') {
            throw new InvalidArgumentException('Tanggal Mulai dan Tanggal Selesai jadwal Proker wajib diisi.');
        }
        if (strtotime($tglSelesai) < strtotime($tglMulai)) {
            throw new InvalidArgumentException('Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.');
        }
        $tahun = !empty($data['tahun']) ? (int)$data['tahun'] : (int)date('Y', strtotime($tglMulai));

        // Tentukan pegawai pemilik Proker
        $reqPegId = (int)($data['pegawai_id'] ?? 0);
        if (!$scope['is_full_admin']) {
            $allowedPids = $scope['visible_pegawai_ids'] ?? [];
            if ($reqPegId <= 0 || !in_array($reqPegId, $allowedPids, true)) {
                $reqPegId = (int)$scope['my_pegawai_id'];
            }
        }
        if ($reqPegId <= 0) {
            throw new InvalidArgumentException('Pegawai PIC Support System wajib dipilih.');
        }

        // Ambil info Penugasan Aktif pegawai pemilik Proker (Unit, Jabatan, dan Atasan Langsung!)
        $pegList = self::getSupportSystemPegawaiList([$reqPegId]);
        $pegInfo = $pegList[0] ?? null;
        if (!$pegInfo) {
            throw new InvalidArgumentException('Data pegawai tidak ditemukan.');
        }

        $unit    = trim((string)($data['unit'] ?? '')) ?: ($pegInfo['unit_efektif'] ?: 'Yayasan');
        $jabatan = $pegInfo['jabatan_efektif'] ?: 'Support System';
        $atasanPid = !empty($pegInfo['atasan_pegawai_id']) ? (int)$pegInfo['atasan_pegawai_id'] : null;

        // Jika yang menginput adalah Atasan Langsung untuk bawahannya, pastikan atasan_pegawai_id tercatat
        $myPid = (int)($scope['my_pegawai_id'] ?? 0);
        if ($myPid > 0 && $reqPegId !== $myPid && in_array($reqPegId, $scope['subordinate_ids'] ?? [], true)) {
            $atasanPid = $myPid;
            $inputRole = 'atasan';
        } elseif ($scope['is_full_admin'] && $reqPegId !== $myPid) {
            $inputRole = 'admin';
        } else {
            $inputRole = $scope['is_atasan'] ? 'atasan' : 'staff';
        }

        if ($id > 0) {
            $existing = self::getProgramById($id);
            if (!$existing || !self::canViewerManageProgram($scope, $existing)) {
                throw new RuntimeException('Anda tidak memiliki izin mengubah Program Kerja ini.');
            }
            self::db()->query("
                UPDATE `proker_program`
                SET `tahun` = ?, `pegawai_id` = ?, `atasan_pegawai_id` = ?, `unit` = ?, `jabatan` = ?,
                    `bidang` = ?, `nama_program` = ?, `kegiatan` = ?, `indikator` = ?, `anggaran` = ?,
                    `tanggal_mulai` = ?, `tanggal_selesai` = ?, `status_program` = ?, `catatan` = ?, `updated_at` = NOW()
                WHERE `id` = ?
            ", [
                $tahun, $reqPegId, $atasanPid, $unit, $jabatan,
                $bidang, $namaProgram, $kegiatan, $indikator, $anggaran,
                $tglMulai, $tglSelesai, $statusProg, $catatan, $id,
            ]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `proker_program` (
                `tahun`, `pegawai_id`, `atasan_pegawai_id`, `unit`, `jabatan`, `bidang`,
                `nama_program`, `kegiatan`, `indikator`, `anggaran`,
                `tanggal_mulai`, `tanggal_selesai`, `status_program`, `catatan`,
                `input_by_pegawai_id`, `input_by_nama`, `input_role`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $tahun, $reqPegId, $atasanPid, $unit, $jabatan, $bidang,
            $namaProgram, $kegiatan, $indikator, $anggaran,
            $tglMulai, $tglSelesai, $statusProg, $catatan,
            $myPid > 0 ? $myPid : null, $actorNama, $inputRole,
        ]);
        $newId = (int)self::db()->lastInsertId();

        // Jika Staff menginput Proker baru dan punya Atasan Langsung -> kirim notifikasi lonceng + Push ke Atasan Langsung!
        if ($inputRole === 'staff' && $atasanPid && $atasanPid !== $myPid) {
            try {
                if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                    require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                    PusatNotifikasiModel::sendPersonalNotification([], [$atasanPid], [
                        'judul'           => "📋 Proker Baru dari Staff: {$pegInfo['nama_tampil']}",
                        'pesan'           => "{$pegInfo['nama_tampil']} ({$jabatan}) menginput Program Kerja baru: \"{$namaProgram}\" (" . self::formatTanggalIndo($tglMulai) . ' s.d. ' . self::formatTanggalIndo($tglSelesai) . '). Proker otomatis tampil di Matrix Proker Anda.',
                        'link_url'        => "/kelola-proker?tab=matrix&tahun={$tahun}&bulan=" . (int)date('n', strtotime($tglMulai)),
                        'link_label'      => 'Lihat Matrix Proker',
                        'prioritas'       => 'info',
                        'target_platform' => 'both',
                        'topic'           => 'proker_staff_baru',
                        'unit'            => $unit,
                        'created_by'      => class_exists('Auth') ? Auth::id() : null,
                        'created_by_name' => $actorNama,
                    ]);
                }
            } catch (Throwable $e) {
                error_log('ProkerModel notify atasan error: ' . $e->getMessage());
            }
        }

        // Jika Atasan Langsung menginput Proker untuk Staff bawahannya -> kirim notifikasi ke Staff!
        if ($inputRole === 'atasan' && $reqPegId !== $myPid) {
            try {
                if (is_file(MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php')) {
                    require_once MODULES_PATH . '/pusat-notifikasi/models/PusatNotifikasiModel.php';
                    PusatNotifikasiModel::sendPersonalNotification([], [$reqPegId], [
                        'judul'           => "📋 Proker Baru Ditugaskan oleh Atasan",
                        'pesan'           => "{$actorNama} menambahkan Program Kerja untuk Anda: \"{$namaProgram}\" (" . self::formatTanggalIndo($tglMulai) . ' s.d. ' . self::formatTanggalIndo($tglSelesai) . ').',
                        'link_url'        => "/kelola-proker?tab=matrix&tahun={$tahun}&bulan=" . (int)date('n', strtotime($tglMulai)),
                        'link_label'      => 'Buka Matrix Proker',
                        'prioritas'       => 'info',
                        'target_platform' => 'both',
                        'topic'           => 'proker_atasan_baru',
                        'unit'            => $unit,
                        'created_by'      => class_exists('Auth') ? Auth::id() : null,
                        'created_by_name' => $actorNama,
                    ]);
                }
            } catch (Throwable $e) {}
        }

        return $newId;
    }

    public static function deleteProgram(int $id, array $scope): bool
    {
        self::init();
        $existing = self::getProgramById($id);
        if (!$existing || !self::canViewerManageProgram($scope, $existing)) {
            throw new RuntimeException('Anda tidak memiliki izin menghapus Program Kerja ini.');
        }
        self::db()->query("DELETE FROM `proker_matrix_log` WHERE `program_id` = ?", [$id]);
        self::db()->query("DELETE FROM `proker_program` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * Set / Hapus status sel Matrix (Hijau = terlaksana, Kuning = on_progress, Merah = tidak_terlaksana, '' = kosong)
     * Sekaligus menyelaraskan status_program secara cerdas!
     */
    public static function setMatrixCell(
        int $programId,
        string $modePeriode,
        string $tanggal,
        string $status,
        string $catatan,
        array $scope,
        string $actorNama
    ): array {
        self::init();
        $program = self::getProgramById($programId);
        if (!$program || !self::canViewerManageProgram($scope, $program)) {
            throw new RuntimeException('Anda tidak memiliki izin memperbarui Matrix Program Kerja ini.');
        }
        $mode = ($modePeriode === 'bulan') ? 'bulan' : 'tanggal';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            throw new InvalidArgumentException('Format tanggal tidak valid.');
        }
        $tahun = (int)date('Y', strtotime($tanggal));
        $bulan = (int)date('n', strtotime($tanggal));
        $myPid = !empty($scope['my_pegawai_id']) ? (int)$scope['my_pegawai_id'] : null;

        if ($status === '' || $status === 'kosong' || $status === 'none') {
            self::db()->query(
                "DELETE FROM `proker_matrix_log` WHERE `program_id` = ? AND `mode_periode` = ? AND `tanggal` = ?",
                [$programId, $mode, $tanggal]
            );
            $savedStatus = '';
        } else {
            if (!in_array($status, ['terlaksana', 'on_progress', 'tidak_terlaksana'], true)) {
                throw new InvalidArgumentException('Status matrix tidak valid.');
            }
            self::db()->query("
                INSERT INTO `proker_matrix_log`
                    (`program_id`, `mode_periode`, `tanggal`, `tahun`, `bulan`, `status`, `catatan`, `updated_by_pegawai_id`, `updated_by_nama`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `status` = VALUES(`status`),
                    `catatan` = VALUES(`catatan`),
                    `updated_by_pegawai_id` = VALUES(`updated_by_pegawai_id`),
                    `updated_by_nama` = VALUES(`updated_by_nama`),
                    `updated_at` = NOW()
            ", [$programId, $mode, $tanggal, $tahun, $bulan, $status, trim($catatan) ?: null, $myPid, $actorNama]);
            $savedStatus = $status;
        }

        // Hitung ulang status ringkas program dari seluruh sel matrix-nya
        $agg = self::db()->find("
            SELECT
                SUM(CASE WHEN status = 'terlaksana' THEN 1 ELSE 0 END) AS c_ter,
                SUM(CASE WHEN status = 'on_progress' THEN 1 ELSE 0 END) AS c_prog,
                SUM(CASE WHEN status = 'tidak_terlaksana' THEN 1 ELSE 0 END) AS c_tdk
            FROM `proker_matrix_log`
            WHERE `program_id` = ?
        ", [$programId]);
        $cTer = (int)($agg['c_ter'] ?? 0);
        $cProg = (int)($agg['c_prog'] ?? 0);
        $cTdk = (int)($agg['c_tdk'] ?? 0);

        $newProgStatus = 'rencana';
        if ($cProg > 0) {
            $newProgStatus = 'on_progress';
        } elseif ($cTer > 0 && $cTdk === 0) {
            $newProgStatus = 'terlaksana';
        } elseif ($cTer > 0 && $cTdk > 0) {
            $newProgStatus = 'on_progress';
        } elseif ($cTdk > 0) {
            $newProgStatus = 'tidak_terlaksana';
        }
        self::db()->query("UPDATE `proker_program` SET `status_program` = ?, `updated_at` = NOW() WHERE `id` = ?", [$newProgStatus, $programId]);

        return [
            'status'         => $savedStatus,
            'program_status' => $newProgStatus,
            'counts'         => ['terlaksana' => $cTer, 'on_progress' => $cProg, 'tidak_terlaksana' => $cTdk],
        ];
    }

    /**
     * Ringkasan statistik Dashboard & Progres % Terlaksana Proker
     * Mendukung perhitungan khusus Bulan terpilih ($bulanFilter > 0) maupun Tahunan ($bulanFilter = 0),
     * serta ringkasan persentase terlaksana untuk setiap bulan (Jan–Des).
     */
    public static function computeDashboardStats(array $programs, ?int $tahun = null, int $bulanFilter = 0): array
    {
        $tahun = $tahun ?: (int)date('Y');
        $total = 0;
        $terlaksana = 0;
        $onProgress = 0;
        $tidakTerlaksana = 0;
        $rencana = 0;
        $totalAnggaran = 0.0;
        $selTer = 0;
        $selProg = 0;
        $selTdk = 0;
        $sumPct = 0.0;

        // Ringkasan progres per bulan (1..12) untuk tahun tersebut
        $monthlySummary = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlySummary[$m] = [
                'bulan'            => $m,
                'label'            => self::bulanShort($m),
                'label_full'       => self::bulanIndo($m),
                'total'            => 0,
                'terlaksana'       => 0,
                'on_progress'      => 0,
                'tidak_terlaksana' => 0,
                'rencana'          => 0,
                'pct_terlaksana'   => 0.0,
            ];
        }

        foreach ($programs as $p) {
            // Rekap tiap bulan 1..12
            for ($m = 1; $m <= 12; $m++) {
                $evM = self::evaluateProgramMonthStatus($p, $tahun, $m);
                if (!empty($evM['relevant'])) {
                    $monthlySummary[$m]['total']++;
                    $stM = $evM['status'];
                    if ($stM === 'terlaksana') $monthlySummary[$m]['terlaksana']++;
                    elseif ($stM === 'on_progress') $monthlySummary[$m]['on_progress']++;
                    elseif ($stM === 'tidak_terlaksana') $monthlySummary[$m]['tidak_terlaksana']++;
                    else $monthlySummary[$m]['rencana']++;
                }
            }

            if ($bulanFilter > 0) {
                $ev = self::evaluateProgramMonthStatus($p, $tahun, $bulanFilter);
                if (empty($ev['relevant'])) {
                    continue;
                }
                $total++;
                $st = $ev['status'];
                if ($st === 'terlaksana') $terlaksana++;
                elseif ($st === 'on_progress') $onProgress++;
                elseif ($st === 'tidak_terlaksana') $tidakTerlaksana++;
                else $rencana++;
                $sumPct += (float)$ev['pct'];
                $totalAnggaran += (float)($p['anggaran'] ?? 0);

                $selTer  += (int)($ev['counts']['terlaksana'] ?? 0);
                $selProg += (int)($ev['counts']['on_progress'] ?? 0);
                $selTdk  += (int)($ev['counts']['tidak_terlaksana'] ?? 0);
                $mm = $p['monthly_matrix'][$bulanFilter] ?? null;
                if ($mm) {
                    if (($mm['status'] ?? '') === 'terlaksana') $selTer++;
                    elseif (($mm['status'] ?? '') === 'on_progress') $selProg++;
                    elseif (($mm['status'] ?? '') === 'tidak_terlaksana') $selTdk++;
                }
            } else {
                $total++;
                $st = (string)($p['status_program'] ?? 'rencana');
                if ($st === 'terlaksana') $terlaksana++;
                elseif ($st === 'on_progress') $onProgress++;
                elseif ($st === 'tidak_terlaksana') $tidakTerlaksana++;
                else $rencana++;
                $sumPct += self::computeProgramYearProgressPct($p);
                $totalAnggaran += (float)($p['anggaran'] ?? 0);

                foreach (($p['daily_matrix'] ?? []) as $dm) {
                    if ($dm['status'] === 'terlaksana') $selTer++;
                    elseif ($dm['status'] === 'on_progress') $selProg++;
                    elseif ($dm['status'] === 'tidak_terlaksana') $selTdk++;
                }
                foreach (($p['monthly_matrix'] ?? []) as $mm) {
                    if ($mm['status'] === 'terlaksana') $selTer++;
                    elseif ($mm['status'] === 'on_progress') $selProg++;
                    elseif ($mm['status'] === 'tidak_terlaksana') $selTdk++;
                }
            }
        }

        for ($m = 1; $m <= 12; $m++) {
            $mt = $monthlySummary[$m]['total'];
            $monthlySummary[$m]['pct_terlaksana'] = $mt > 0
                ? round(($monthlySummary[$m]['terlaksana'] / $mt) * 100, 1)
                : 0.0;
        }

        // Jika seluruh program periode terpilih sudah terlaksana, pastikan tepat 100%
        $pctTerlaksana = $total > 0 ? round(($terlaksana / $total) * 100, 1) : 0.0;
        $pctRataRata   = $total > 0 ? round($sumPct / $total, 1) : 0.0;

        return [
            'total_program'    => $total,
            'terlaksana'       => $terlaksana,
            'on_progress'      => $onProgress,
            'tidak_terlaksana' => $tidakTerlaksana,
            'rencana'          => $rencana,
            'pct_terlaksana'   => $pctTerlaksana,
            'pct_rata_rata'    => $pctRataRata,
            'total_anggaran'   => $totalAnggaran,
            'sel_terlaksana'   => $selTer,
            'sel_on_progress'  => $selProg,
            'sel_tidak'        => $selTdk,
            'bulan_filter'     => $bulanFilter,
            'periode_label'    => $bulanFilter > 0 ? (self::bulanIndo($bulanFilter) . ' ' . $tahun) : ('Tahun ' . $tahun),
            'monthly_summary'  => $monthlySummary,
        ];
    }
}
