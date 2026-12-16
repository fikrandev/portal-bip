<?php
/**
 * PanitiaModel - Model Modul Kelola Panitia & SK Panitia (Group: Administrasi)
 * Portal BIP - Yayasan Bina Insan Palu
 *
 * Fitur:
 * - Manajemen Kegiatan Kepanitiaan dengan Masa Berlaku (Tanggal Mulai s.d. Tanggal Selesai)
 * - Pengelolaan SK Panitia (Nomor SK, Tanggal SK, Konsiderans, Penandatangan, Cetak SK F4)
 * - Manajemen Susunan Anggota Panitia, Jabatan Panitia, Seksi, dan Nominal Insentif
 * - Sinkronisasi Otomatis Insentif ke Modul Penggajian selama periode panitia aktif
 * - RBAC granular (panitia.view, panitia.create, panitia.update, panitia.delete, panitia.cetak)
 */

class PanitiaModel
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
        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_panitia', 'v2')) {
            $needsSchema = false;
        }

        if ($needsSchema) {
            $pdo = self::db()->getConnection();

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_kegiatan` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `nama_panitia` VARCHAR(200) NOT NULL,
                    `nomor_sk` VARCHAR(120) DEFAULT NULL,
                    `tanggal_sk` DATE DEFAULT NULL,
                    `unit` VARCHAR(80) NOT NULL DEFAULT 'Yayasan',
                    `tanggal_mulai` DATE NOT NULL,
                    `tanggal_selesai` DATE NOT NULL,
                    `status` ENUM('aktif','selesai','nonaktif') NOT NULL DEFAULT 'aktif',
                    `sync_penggajian` TINYINT(1) NOT NULL DEFAULT 1,
                    `menimbang` TEXT DEFAULT NULL,
                    `mengingat` TEXT DEFAULT NULL,
                    `memutuskan` TEXT DEFAULT NULL,
                    `kota_sk` VARCHAR(80) NOT NULL DEFAULT 'Palu',
                    `penandatangan_nama` VARCHAR(150) DEFAULT NULL,
                    `penandatangan_jabatan` VARCHAR(150) DEFAULT NULL,
                    `penandatangan_niy` VARCHAR(80) DEFAULT NULL,
                    `persuratan_surat_id` INT(11) DEFAULT NULL,
                    `persuratan_scope` VARCHAR(20) DEFAULT NULL,
                    `keterangan` TEXT DEFAULT NULL,
                    `created_by` BIGINT(20) UNSIGNED DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_pk_status_dates` (`status`, `tanggal_mulai`, `tanggal_selesai`),
                    KEY `idx_pk_unit` (`unit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `panitia_anggota` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `panitia_id` INT(11) NOT NULL,
                    `pegawai_id` BIGINT(20) UNSIGNED NOT NULL,
                    `jabatan_panitia` VARCHAR(120) NOT NULL DEFAULT 'Anggota',
                    `seksi` VARCHAR(120) DEFAULT NULL,
                    `insentif` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `urutan` INT(11) NOT NULL DEFAULT 10,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `catatan` VARCHAR(255) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pa_panitia_pegawai_jab` (`panitia_id`, `pegawai_id`, `jabatan_panitia`),
                    KEY `idx_pa_panitia` (`panitia_id`, `urutan`),
                    KEY `idx_pa_pegawai` (`pegawai_id`, `is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Pastikan kolom link persuratan tersedia jika tabel sudah dibuat sebelumnya
            try {
                $colsPk = $pdo->query("SHOW COLUMNS FROM `panitia_kegiatan`")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('persuratan_surat_id', $colsPk, true)) {
                    $pdo->exec("ALTER TABLE `panitia_kegiatan` ADD COLUMN `persuratan_surat_id` INT(11) NULL DEFAULT NULL AFTER `penandatangan_niy`");
                }
                if (!in_array('persuratan_scope', $colsPk, true)) {
                    $pdo->exec("ALTER TABLE `panitia_kegiatan` ADD COLUMN `persuratan_scope` VARCHAR(20) NULL DEFAULT NULL AFTER `persuratan_surat_id`");
                }
            } catch (Throwable $e) {}

            if (class_exists('SecurityHelper')) {
                SecurityHelper::markSchemaStamp('kelola_panitia', 'v2');
            }
        }

        self::ensureModuleAndPermissions();
    }

    /**
     * Daftarkan modul Kelola Panitia pada Group Administrasi + RBAC permissions secara idempoten
     */
    public static function ensureModuleAndPermissions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (class_exists('SecurityHelper') && SecurityHelper::hasSchemaStamp('kelola_panitia_rbac', 'v1')) {
            return;
        }

        try {
            $pdo = self::db()->getConnection();
            $iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" /></svg>';
            $desc = 'Pengelolaan kepanitiaan kegiatan, penerbitan & cetak SK Panitia, susunan anggota, dan sinkronisasi otomatis insentif panitia ke Penggajian selama masa aktif.';

            $mod = self::db()->find("SELECT id FROM `modules` WHERE `slug` = 'kelola-panitia' LIMIT 1");
            if (!$mod) {
                self::db()->query("
                    INSERT INTO `modules` (`name`, `slug`, `description`, `module_group`, `icon_svg`, `color`, `route`, `sort_order`, `is_active`, `created_at`, `updated_at`)
                    VALUES ('Kelola Panitia', 'kelola-panitia', ?, 'Administrasi', ?, '#7c3aed', '/kelola-panitia', 36, 1, NOW(), NOW())
                ", [$desc, $iconSvg]);
                $modId = (int)self::db()->lastInsertId();
            } else {
                $modId = (int)$mod['id'];
                self::db()->query("
                    UPDATE `modules`
                    SET `name` = 'Kelola Panitia', `description` = ?, `module_group` = 'Administrasi', `route` = '/kelola-panitia', `is_active` = 1, `updated_at` = NOW()
                    WHERE `id` = ?
                ", [$desc, $modId]);
            }

            $perms = [
                ['panitia.view',   'Lihat Kelola Panitia & SK',         'Melihat dashboard, daftar kepanitiaan, SK Panitia, dan preview sinkronisasi penggajian'],
                ['panitia.create', 'Buat Panitia & Tambah Anggota',     'Membuat kepanitiaan baru dan menambahkan anggota beserta nominal insentifnya'],
                ['panitia.update', 'Ubah Panitia, SK & Insentif',       'Mengubah data panitia, redaksi SK, masa aktif, insentif, dan sinkronisasi ke penggajian'],
                ['panitia.delete', 'Hapus Panitia & Anggota',           'Menghapus data kepanitiaan atau anggota panitia'],
                ['panitia.cetak',  'Cetak SK Panitia & Export Excel',   'Mencetak Surat Keputusan (SK) Panitia resmi dan mengunduh rekap Excel'],
            ];

            $permIds = [];
            foreach ($perms as [$slug, $name, $pDesc]) {
                $pRow = self::db()->find("SELECT id FROM `permissions` WHERE `slug` = ? LIMIT 1", [$slug]);
                if (!$pRow) {
                    self::db()->query("INSERT INTO `permissions` (`name`, `slug`, `description`) VALUES (?, ?, ?)", [$name, $slug, $pDesc]);
                    $pid = (int)self::db()->lastInsertId();
                } else {
                    $pid = (int)$pRow['id'];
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
                SecurityHelper::markSchemaStamp('kelola_panitia_rbac', 'v1');
            }
        } catch (Throwable $e) {
            error_log('PanitiaModel ensureModuleAndPermissions error: ' . $e->getMessage());
        }
    }

    /**
     * Format tanggal Indonesia
     */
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

    /**
     * Format angka nominal Rupiah dari input (menghapus titik/koma pemisah ribuan)
     */
    public static function parseNominal($raw): float
    {
        $s = trim((string)$raw);
        if ($s === '') {
            return 0.0;
        }
        $s = preg_replace('/[^\d,.-]/', '', $s);
        // Jika ada titik ribuan seperti 250.000 -> hapus titik
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+$/', $s)) {
            $s = str_replace(',', '', $s);
        } else {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }
        return max(0.0, round((float)$s, 2));
    }

    /**
     * Hitung status efektif suatu kepanitiaan pada tanggal acuan (default: hari ini)
     * Return: ['code' => 'aktif_berjalan'|'belum_mulai'|'berakhir'|'selesai'|'nonaktif', 'label' => ..., 'is_running' => bool, 'sisa_hari' => int]
     */
    public static function evaluateEffectiveStatus(array $panitia, ?string $refDate = null): array
    {
        $today = $refDate ?: date('Y-m-d');
        $rawStatus = strtolower(trim((string)($panitia['status'] ?? 'aktif')));
        $mulai = (string)($panitia['tanggal_mulai'] ?? '');
        $selesai = (string)($panitia['tanggal_selesai'] ?? '');

        if ($rawStatus === 'nonaktif') {
            return ['code' => 'nonaktif', 'label' => 'Nonaktif', 'is_running' => false, 'sisa_hari' => 0];
        }
        if ($rawStatus === 'selesai') {
            return ['code' => 'selesai', 'label' => 'Selesai (Ditutup)', 'is_running' => false, 'sisa_hari' => 0];
        }
        if ($mulai !== '' && $today < $mulai) {
            $days = max(0, (int)round((strtotime($mulai) - strtotime($today)) / 86400));
            return ['code' => 'belum_mulai', 'label' => "Akan Mulai ({$days} hari lagi)", 'is_running' => false, 'sisa_hari' => $days];
        }
        if ($selesai !== '' && $today > $selesai) {
            return ['code' => 'berakhir', 'label' => 'Masa Berlaku Berakhir', 'is_running' => false, 'sisa_hari' => 0];
        }

        $sisa = ($selesai !== '') ? max(0, (int)round((strtotime($selesai) - strtotime($today)) / 86400)) : 0;
        return ['code' => 'aktif_berjalan', 'label' => 'Aktif Berjalan', 'is_running' => true, 'sisa_hari' => $sisa];
    }

    /**
     * Resolve pembatasan Unit RBAC untuk user yang sedang login.
     * - Super Admin / tanpa batasan jenjang -> restricted=false, locked_unit=null
     * - User dibatasi 1 unit (misal SD) -> restricted=true, units=['SD'], locked_unit='SD'
     * - User dibatasi beberapa unit -> restricted=true, units=[...], locked_unit=null
     */
    public static function getUnitRbacScope(): array
    {
        if (!class_exists('Auth') || !Auth::check() || Auth::isSuperAdmin() || !Auth::isJenjangRestricted()) {
            return [
                'restricted'  => false,
                'units'       => [],
                'locked_unit' => null,
            ];
        }
        $allowed = array_values(array_unique(array_filter(array_map(
            static fn($v) => trim((string)$v),
            Auth::getAllowedJenjang()
        ))));
        if (empty($allowed)) {
            return [
                'restricted'  => false,
                'units'       => [],
                'locked_unit' => null,
            ];
        }
        return [
            'restricted'  => true,
            'units'       => $allowed,
            'locked_unit' => count($allowed) === 1 ? $allowed[0] : null,
        ];
    }

    /**
     * Cek apakah user yang login berhak mengakses / mengubah panitia pada unit tertentu
     */
    public static function canAccessUnit(string $unit): bool
    {
        $scope = self::getUnitRbacScope();
        if (!$scope['restricted']) {
            return true;
        }
        $uNorm = strtolower(trim($unit));
        foreach ($scope['units'] as $au) {
            if (strtolower(trim($au)) === $uNorm) {
                return true;
            }
        }
        return false;
    }

    /**
     * Daftar unit resmi (menghormati RBAC unit/jenjang)
     */
    public static function getUnitsList(): array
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

        $scope = self::getUnitRbacScope();
        if ($scope['restricted']) {
            $allowedLow = array_map(static fn($v) => strtolower(trim((string)$v)), $scope['units']);
            $filtered = array_values(array_filter($units, static fn($u) => in_array(strtolower($u), $allowedLow, true)));
            return !empty($filtered) ? $filtered : $scope['units'];
        }
        return $units;
    }

    /**
     * Petakan Unit Panitia -> Scope Persuratan ('sekolah' untuk PAUD/SD/SMP/SMA, 'yayasan' untuk Yayasan/Semua Unit)
     */
    public static function resolvePersuratanTarget(string $unit = 'Yayasan'): array
    {
        $uRaw = trim($unit);
        $uUp  = strtoupper($uRaw);
        if ($uUp === '' || str_contains($uUp, 'YAYASAN') || str_contains($uUp, 'SEMUA') || $uUp === 'UMUM') {
            return [
                'scope'       => 'yayasan',
                'unit_nama'   => 'Yayasan',
                'scope_label' => 'Persuratan Yayasan',
            ];
        }
        if (preg_match('/^(PAUD|TK|KB)\b/', $uUp)) {
            $unitNorm = 'PAUD';
        } elseif (preg_match('/^SD(?:\s*IT|IT)?\b/', $uUp)) {
            $unitNorm = 'SD';
        } elseif (preg_match('/^SMP(?:\s*IT|IT)?\b/', $uUp)) {
            $unitNorm = 'SMP';
        } elseif (preg_match('/^SMA(?:\s*IT|IT)?\b/', $uUp)) {
            $unitNorm = 'SMA';
        } else {
            $unitNorm = $uRaw;
        }
        return [
            'scope'       => 'sekolah',
            'unit_nama'   => $unitNorm,
            'scope_label' => "Persuratan Sekolah ({$unitNorm})",
        ];
    }

    /**
     * Ambil info Nomor SK berikutnya + Penandatangan default langsung dari PersuratanModel
     * (Persuratan Sekolah untuk PAUD/SD/SMP/SMA, Persuratan Yayasan untuk Yayasan/Semua Unit)
     */
    public static function getNextSkInfoFromPersuratan(string $unit = 'Yayasan', ?string $tanggalSk = null): array
    {
        self::init();
        $target = self::resolvePersuratanTarget($unit);
        $scope = $target['scope'];
        $unitNama = $target['unit_nama'];
        $tgl = ($tanggalSk && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSk)) ? $tanggalSk : date('Y-m-d');

        $nomorSk = '';
        $nomorUrut = 1;
        $kodeSurat = 'SK';
        $jenisId = null;
        $ttdNama = '';
        $ttdJabatan = ($scope === 'yayasan') ? 'Ketua Yayasan Bina Insan Palu' : "Kepala Sekolah {$unitNama}";
        $ttdNiy = '';

        $persuratanPath = MODULES_PATH . '/persuratan/models/PersuratanModel.php';
        if (is_file($persuratanPath)) {
            try {
                require_once $persuratanPath;
                if (class_exists('PersuratanModel')) {
                    PersuratanModel::ensureSchema();
                    // Cari jenis surat SK pada scope terkait
                    $jenisRow = self::db()->find("
                        SELECT id, kode_surat
                        FROM `persuratan_jenis`
                        WHERE scope = ? AND is_active = 1
                          AND (
                              UPPER(TRIM(kode_surat)) IN ('SK', 'SK-PAN', 'SKEP')
                              OR LOWER(nama_jenis) LIKE '%keputusan%'
                              OR LOWER(nama_jenis) LIKE '%sk %'
                              OR LOWER(nama_jenis) = 'sk'
                          )
                        ORDER BY (UPPER(TRIM(kode_surat)) = 'SK') DESC, id ASC
                        LIMIT 1
                    ", [$scope]);
                    if ($jenisRow && !empty($jenisRow['id'])) {
                        $jenisId = (int)$jenisRow['id'];
                    }

                    $gen = PersuratanModel::generateNomorSurat($scope, $unitNama, $jenisId, $tgl);
                    $nomorSk   = (string)($gen['nomor_surat'] ?? '');
                    $nomorUrut = (int)($gen['nomor_urut'] ?? 1);
                    $kodeSurat = (string)($gen['kode_surat'] ?? 'SK');

                    // Jika jenis SK belum terdaftar di persuratan_jenis (fallback kode 'SRT'), ganti segmen /SRT/ menjadi /SK/
                    if ($jenisId === null && $kodeSurat === 'SRT' && str_contains($nomorSk, '/SRT/')) {
                        $nomorSk = str_replace('/SRT/', '/SK/', $nomorSk);
                        $kodeSurat = 'SK';
                    }

                    // Ambil penandatangan resmi sesuai scope & unit
                    if ($scope === 'sekolah') {
                        $ks = PersuratanModel::getKepalaSekolahFromSettings($unitNama);
                        if (!empty($ks['nama'])) $ttdNama = trim((string)$ks['nama']);
                        if (!empty($ks['jabatan'])) $ttdJabatan = trim((string)$ks['jabatan']);
                        if (!empty($ks['nip'])) $ttdNiy = trim((string)$ks['nip']);
                    } else {
                        $kopY = PersuratanModel::getKopByUnit('yayasan', 'Yayasan');
                        if (!empty($kopY['penandatangan_nama'])) $ttdNama = trim((string)$kopY['penandatangan_nama']);
                        if (!empty($kopY['penandatangan_jabatan'])) $ttdJabatan = trim((string)$kopY['penandatangan_jabatan']);
                        if (!empty($kopY['penandatangan_niy'])) $ttdNiy = trim((string)$kopY['penandatangan_niy']);
                    }
                }
            } catch (Throwable $e) {
                error_log('PanitiaModel getNextSkInfoFromPersuratan error: ' . $e->getMessage());
            }
        }

        if ($nomorSk === '') {
            $year = date('Y', strtotime($tgl));
            $monthRom = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'][(int)date('n', strtotime($tgl))] ?? 'I';
            $cnt = (int)(self::db()->find("SELECT COUNT(*) AS c FROM `panitia_kegiatan` WHERE YEAR(tanggal_sk) = ?", [(int)$year])['c'] ?? 0) + 1;
            $uCode = ($scope === 'yayasan') ? 'YBIP' : strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $unitNama));
            $nomorSk = str_pad((string)$cnt, 3, '0', STR_PAD_LEFT) . "/SK/{$uCode}/{$monthRom}/{$year}";
            $nomorUrut = $cnt;
        }

        return [
            'nomor_sk'              => $nomorSk,
            'nomor_urut'            => $nomorUrut,
            'kode_surat'            => $kodeSurat,
            'jenis_id'              => $jenisId,
            'scope'                 => $scope,
            'unit_nama'             => $unitNama,
            'scope_label'           => $target['scope_label'],
            'penandatangan_nama'    => $ttdNama,
            'penandatangan_jabatan' => $ttdJabatan,
            'penandatangan_niy'     => $ttdNiy,
        ];
    }

    /**
     * Generate nomor SK default sesuai urutan Surat Keluar Persuratan Sekolah / Yayasan
     */
    public static function generateDefaultNomorSk(string $unit = 'Yayasan', ?string $tanggalSk = null): string
    {
        $info = self::getNextSkInfoFromPersuratan($unit, $tanggalSk);
        return (string)$info['nomor_sk'];
    }

    /**
     * Default teks konsiderans SK Panitia
     */
    public static function defaultSkTexts(string $namaPanitia = '', string $unit = 'Yayasan'): array
    {
        $keg = $namaPanitia !== '' ? $namaPanitia : 'kegiatan lembaga';
        $lembaga = ($unit === 'Yayasan' || $unit === 'Semua Unit')
            ? 'Yayasan Bina Insan Palu'
            : "Unit {$unit} Sekolah Islam Terpadu Bina Insan Palu";
        return [
            'menimbang' => "1. Bahwa dalam rangka kelancaran, ketertiban, dan keberhasilan pelaksanaan {$keg} di lingkungan {$lembaga}, dipandang perlu membentuk susunan kepanitiaan.\n2. Bahwa nama-nama yang tercantum dalam lampiran Surat Keputusan ini dipandang cakap dan mampu melaksanakan amanah kepanitiaan dimaksud.",
            'mengingat' => "1. Anggaran Dasar dan Anggaran Rumah Tangga Yayasan Bina Insan Palu.\n2. Program Kerja Tahunan {$lembaga}.\n3. Hasil rapat koordinasi pimpinan terkait pelaksanaan {$keg}.",
            'memutuskan' => "Menetapkan susunan panitia {$keg} sebagaimana tercantum dalam lampiran Surat Keputusan ini.\nPanitia bertanggung jawab melaksanakan tugas sesuai bidang masing-masing serta melaporkan hasil kegiatan kepada Pimpinan.\nSegala biaya dan insentif yang timbul akibat diterbitkannya Surat Keputusan ini dibebankan pada anggaran yang berlaku selama masa aktif kepanitiaan.\nSurat Keputusan ini berlaku sejak tanggal mulai hingga tanggal selesai kepanitiaan, dan apabila di kemudian hari terdapat kekeliruan akan diperbaiki sebagaimana mestinya.",
        ];
    }

    /**
     * Ambil daftar kepanitiaan lengkap dengan ringkasan anggota & total insentif
     */
    public static function getPanitiaList(array $filters = []): array
    {
        self::init();
        $where = ['1=1'];
        $params = [];

        $rbacScope = self::getUnitRbacScope();
        if ($rbacScope['restricted']) {
            $ph = implode(',', array_fill(0, count($rbacScope['units']), '?'));
            $where[] = "LOWER(TRIM(pk.unit)) IN ({$ph})";
            foreach ($rbacScope['units'] as $au) {
                $params[] = strtolower(trim($au));
            }
        }

        if (!empty($filters['unit']) && $filters['unit'] !== 'semua') {
            $where[] = "pk.unit = ?";
            $params[] = trim((string)$filters['unit']);
        }
        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(pk.nama_panitia LIKE ? OR pk.nomor_sk LIKE ? OR pk.unit LIKE ? OR pk.keterangan LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $rows = self::db()->findAll("
            SELECT pk.*,
                   COALESCE(ag.total_anggota, 0) AS total_anggota,
                   COALESCE(ag.total_insentif, 0) AS total_insentif
            FROM `panitia_kegiatan` pk
            LEFT JOIN (
                SELECT panitia_id,
                       COUNT(*) AS total_anggota,
                       COALESCE(SUM(CASE WHEN is_active = 1 THEN insentif ELSE 0 END), 0) AS total_insentif
                FROM `panitia_anggota`
                WHERE is_active = 1
                GROUP BY panitia_id
            ) ag ON ag.panitia_id = pk.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY (pk.status = 'aktif' AND CURDATE() BETWEEN pk.tanggal_mulai AND pk.tanggal_selesai) DESC,
                     pk.tanggal_mulai DESC, pk.id DESC
        ", $params);

        $statusFilter = trim((string)($filters['status'] ?? ''));
        $out = [];
        foreach ($rows as $r) {
            $eff = self::evaluateEffectiveStatus($r);
            $r['eff_code']   = $eff['code'];
            $r['eff_label']  = $eff['label'];
            $r['is_running'] = $eff['is_running'];
            $r['sisa_hari']  = $eff['sisa_hari'];

            if ($statusFilter !== '' && $statusFilter !== 'semua') {
                if ($statusFilter === 'berjalan' && !$eff['is_running']) {
                    continue;
                } elseif ($statusFilter === 'berakhir' && !in_array($eff['code'], ['berakhir', 'selesai'], true)) {
                    continue;
                } elseif (in_array($statusFilter, ['aktif', 'selesai', 'nonaktif'], true) && $r['status'] !== $statusFilter) {
                    continue;
                }
            }
            $out[] = $r;
        }
        return $out;
    }

    public static function getPanitiaById(int $id): ?array
    {
        self::init();
        if ($id <= 0) {
            return null;
        }
        $row = self::db()->find("SELECT * FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$id]);
        if (!$row) {
            return null;
        }
        $eff = self::evaluateEffectiveStatus($row);
        $row['eff_code']   = $eff['code'];
        $row['eff_label']  = $eff['label'];
        $row['is_running'] = $eff['is_running'];
        $row['sisa_hari']  = $eff['sisa_hari'];
        $row['anggota']    = self::getAnggotaByPanitia($id);
        $totIns = 0.0;
        foreach ($row['anggota'] as $ag) {
            if ((int)$ag['is_active'] === 1) {
                $totIns += (float)$ag['insentif'];
            }
        }
        $row['total_anggota']  = count($row['anggota']);
        $row['total_insentif'] = $totIns;
        return $row;
    }

    public static function getAnggotaByPanitia(int $panitiaId): array
    {
        self::init();
        return self::db()->findAll("
            SELECT pa.*,
                   p.nama AS nama_pegawai, p.gelar, p.niy, p.jabatan AS jabatan_asli, p.unit_tugas AS unit_asli,
                   COALESCE(pen.unit_penugasan, NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_pegawai,
                   COALESCE(pen.jabatan_penugasan, NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS jabatan_pegawai
            FROM `panitia_anggota` pa
            INNER JOIN `pegawai` p ON p.id = pa.pegawai_id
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
            WHERE pa.panitia_id = ?
            ORDER BY pa.urutan ASC, pa.id ASC
        ", [$panitiaId]);
    }

    /**
     * Daftar pegawai aktif untuk dropdown tambah anggota panitia
     */
    public static function getActivePegawaiOptions(): array
    {
        self::init();
        $rows = self::db()->findAll("
            SELECT p.id, p.nama, p.gelar, p.niy,
                   COALESCE(pen.unit_penugasan, NULLIF(TRIM(p.unit_tugas), ''), 'Yayasan') AS unit_efektif,
                   COALESCE(pen.jabatan_penugasan, NULLIF(TRIM(p.jabatan), ''), 'Pegawai') AS jabatan_efektif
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
            $g = trim((string)($r['gelar'] ?? ''));
            $r['nama_tampil'] = trim((string)$r['nama'] . ($g !== '' && stripos((string)$r['nama'], $g) === false ? ', ' . $g : ''));
        }
        unset($r);
        return $rows;
    }

    /**
     * Simpan / Edit Kepanitiaan + Redaksi SK + Tanggal Mulai & Selesai
     */
    public static function savePanitia(array $data, ?int $userId = null): int
    {
        self::init();
        $id          = (int)($data['id'] ?? 0);
        $nama        = trim((string)($data['nama_panitia'] ?? ''));
        $rbacScope   = self::getUnitRbacScope();
        if ($rbacScope['restricted']) {
            if ($rbacScope['locked_unit'] !== null) {
                // Otomatis kunci ke unit RBAC user (misal: SD tidak perlu pilih lagi)
                $unit = $rbacScope['locked_unit'];
            } else {
                $reqUnit = trim((string)($data['unit'] ?? ''));
                if ($reqUnit === '' || !self::canAccessUnit($reqUnit)) {
                    throw new InvalidArgumentException('Unit kepanitiaan tidak sesuai dengan hak akses unit RBAC Anda.');
                }
                $unit = $reqUnit;
            }
        } else {
            $unit = trim((string)($data['unit'] ?? 'Yayasan')) ?: 'Yayasan';
        }
        $tanggalSk   = trim((string)($data['tanggal_sk'] ?? '')) ?: date('Y-m-d');
        $skInfo      = self::getNextSkInfoFromPersuratan($unit, $tanggalSk);
        $nomorSk     = trim((string)($data['nomor_sk'] ?? '')) ?: $skInfo['nomor_sk'];
        $tglMulai    = trim((string)($data['tanggal_mulai'] ?? ''));
        $tglSelesai  = trim((string)($data['tanggal_selesai'] ?? ''));
        $status      = in_array($data['status'] ?? 'aktif', ['aktif', 'selesai', 'nonaktif'], true) ? $data['status'] : 'aktif';
        $syncGaji    = !empty($data['sync_penggajian']) ? 1 : 0;

        if ($nama === '') {
            throw new InvalidArgumentException('Nama Kepanitiaan wajib diisi.');
        }
        if ($tglMulai === '' || $tglSelesai === '') {
            throw new InvalidArgumentException('Tanggal Mulai dan Tanggal Selesai masa aktif panitia wajib diisi.');
        }
        if (strtotime($tglSelesai) < strtotime($tglMulai)) {
            throw new InvalidArgumentException('Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.');
        }

        $defaults = self::defaultSkTexts($nama, $unit);
        $menimbang   = trim((string)($data['menimbang'] ?? '')) ?: $defaults['menimbang'];
        $mengingat   = trim((string)($data['mengingat'] ?? '')) ?: $defaults['mengingat'];
        $memutuskan  = trim((string)($data['memutuskan'] ?? '')) ?: $defaults['memutuskan'];
        $kotaSk      = trim((string)($data['kota_sk'] ?? 'Palu')) ?: 'Palu';
        $ttdNama     = trim((string)($data['penandatangan_nama'] ?? '')) ?: ($skInfo['penandatangan_nama'] ?: null);
        $ttdJabatan  = trim((string)($data['penandatangan_jabatan'] ?? '')) ?: ($skInfo['penandatangan_jabatan'] ?: 'Ketua Yayasan Bina Insan Palu');
        $ttdNiy      = trim((string)($data['penandatangan_niy'] ?? '')) ?: ($skInfo['penandatangan_niy'] ?: null);
        $keterangan  = trim((string)($data['keterangan'] ?? '')) ?: null;

        if ($id > 0) {
            $existing = self::db()->find("SELECT persuratan_surat_id, persuratan_scope FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$id]);
            self::db()->query("
                UPDATE `panitia_kegiatan`
                SET `nama_panitia` = ?, `nomor_sk` = ?, `tanggal_sk` = ?, `unit` = ?,
                    `tanggal_mulai` = ?, `tanggal_selesai` = ?, `status` = ?, `sync_penggajian` = ?,
                    `menimbang` = ?, `mengingat` = ?, `memutuskan` = ?, `kota_sk` = ?,
                    `penandatangan_nama` = ?, `penandatangan_jabatan` = ?, `penandatangan_niy` = ?,
                    `keterangan` = ?, `updated_at` = NOW()
                WHERE `id` = ?
            ", [
                $nama, $nomorSk, $tanggalSk, $unit,
                $tglMulai, $tglSelesai, $status, $syncGaji,
                $menimbang, $mengingat, $memutuskan, $kotaSk,
                $ttdNama, $ttdJabatan, $ttdNiy, $keterangan, $id,
            ]);

            // Sinkronkan perubahan ke arsip Surat Keluar Persuratan jika sudah tertaut
            self::syncSkToPersuratan(
                $id,
                $skInfo,
                $nomorSk,
                $tanggalSk,
                $nama,
                $tglMulai,
                $tglSelesai,
                (string)$ttdNama,
                (string)$ttdJabatan,
                (string)$ttdNiy,
                !empty($existing['persuratan_surat_id']) ? (int)$existing['persuratan_surat_id'] : null,
                (string)($existing['persuratan_scope'] ?? '')
            );
            return $id;
        }

        // Catat otomatis ke Surat Keluar Persuratan Sekolah / Yayasan agar urutan nomor surat selalu lanjut & tidak bentrok
        $persuratanId = self::syncSkToPersuratan(
            0,
            $skInfo,
            $nomorSk,
            $tanggalSk,
            $nama,
            $tglMulai,
            $tglSelesai,
            (string)$ttdNama,
            (string)$ttdJabatan,
            (string)$ttdNiy,
            null,
            ''
        );
        // Ambil kembali nomor surat final bila PersuratanModel mendeteksi duplikat dan menggeser nomor urut
        if ($persuratanId && class_exists('PersuratanModel')) {
            $savedSurat = PersuratanModel::getSuratById($persuratanId);
            if ($savedSurat && !empty($savedSurat['nomor_surat'])) {
                $nomorSk = (string)$savedSurat['nomor_surat'];
            }
        }

        self::db()->query("
            INSERT INTO `panitia_kegiatan` (
                `nama_panitia`, `nomor_sk`, `tanggal_sk`, `unit`,
                `tanggal_mulai`, `tanggal_selesai`, `status`, `sync_penggajian`,
                `menimbang`, `mengingat`, `memutuskan`, `kota_sk`,
                `penandatangan_nama`, `penandatangan_jabatan`, `penandatangan_niy`,
                `persuratan_surat_id`, `persuratan_scope`,
                `keterangan`, `created_by`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $nama, $nomorSk, $tanggalSk, $unit,
            $tglMulai, $tglSelesai, $status, $syncGaji,
            $menimbang, $mengingat, $memutuskan, $kotaSk,
            $ttdNama, $ttdJabatan, $ttdNiy,
            $persuratanId, $skInfo['scope'],
            $keterangan, $userId,
        ]);
        return (int)self::db()->lastInsertId();
    }

    /**
     * Sinkronkan SK Panitia ke arsip Surat Keluar pada Persuratan Sekolah (PAUD/SD/SMP/SMA) atau Persuratan Yayasan
     */
    private static function syncSkToPersuratan(
        int $panitiaId,
        array $skInfo,
        string $nomorSk,
        string $tanggalSk,
        string $namaPanitia,
        string $tglMulai,
        string $tglSelesai,
        string $ttdNama,
        string $ttdJabatan,
        string $ttdNiy,
        ?int $existingSuratId = null,
        string $existingScope = ''
    ): ?int {
        try {
            $persuratanPath = MODULES_PATH . '/persuratan/models/PersuratanModel.php';
            if (!is_file($persuratanPath)) {
                return $existingSuratId;
            }
            require_once $persuratanPath;
            if (!class_exists('PersuratanModel')) {
                return $existingSuratId;
            }
            PersuratanModel::ensureSchema();

            $scope = (string)($skInfo['scope'] ?? 'yayasan');
            $unitNama = (string)($skInfo['unit_nama'] ?? 'Yayasan');
            $jenisId = !empty($skInfo['jenis_id']) ? (int)$skInfo['jenis_id'] : null;

            // Jika saat edit scope berpindah (misal Yayasan <-> Sekolah), hapus arsip lama & buat di scope baru
            if ($existingSuratId && $existingScope !== '' && $existingScope !== $scope) {
                try {
                    PersuratanModel::deleteSurat($existingScope, $existingSuratId);
                } catch (Throwable $e) {}
                $existingSuratId = null;
            }

            $payload = [
                'arah'                  => 'keluar',
                'unit_nama'             => $unitNama,
                'jenis_id'              => $jenisId,
                'kode_surat'            => $skInfo['kode_surat'] ?? 'SK',
                'nomor_surat'           => $nomorSk,
                'tanggal_surat'         => $tanggalSk,
                'perihal'               => 'SK Pembentukan ' . $namaPanitia,
                'tujuan_surat'          => 'Susunan ' . $namaPanitia,
                'sifat_surat'           => 'Penting',
                'status_surat'          => 'Terkirim',
                'ttd_mode'              => 'manual',
                'penandatangan'         => $ttdNama,
                'penandatangan_jabatan' => $ttdJabatan,
                'penandatangan_niy'     => $ttdNiy,
                'ringkasan'             => "Surat Keputusan Panitia ({$namaPanitia}) masa aktif " . self::formatTanggalIndo($tglMulai) . ' s.d. ' . self::formatTanggalIndo($tglSelesai) . '. Dibuat otomatis dari modul Kelola Panitia.',
            ];

            $savedId = PersuratanModel::saveSurat($scope, $payload, null, $existingSuratId);
            if ($panitiaId > 0 && $savedId > 0) {
                self::db()->query(
                    "UPDATE `panitia_kegiatan` SET `persuratan_surat_id` = ?, `persuratan_scope` = ? WHERE `id` = ?",
                    [$savedId, $scope, $panitiaId]
                );
            }
            return $savedId > 0 ? $savedId : $existingSuratId;
        } catch (Throwable $e) {
            error_log('PanitiaModel syncSkToPersuratan error: ' . $e->getMessage());
            return $existingSuratId;
        }
    }

    public static function updateStatus(int $id, string $status): bool
    {
        self::init();
        if ($id <= 0 || !in_array($status, ['aktif', 'selesai', 'nonaktif'], true)) {
            return false;
        }
        self::db()->query("UPDATE `panitia_kegiatan` SET `status` = ?, `updated_at` = NOW() WHERE `id` = ?", [$status, $id]);
        return true;
    }

    public static function deletePanitia(int $id): bool
    {
        self::init();
        if ($id <= 0) {
            return false;
        }
        try {
            $row = self::db()->find("SELECT persuratan_surat_id, persuratan_scope FROM `panitia_kegiatan` WHERE `id` = ? LIMIT 1", [$id]);
            if ($row && !empty($row['persuratan_surat_id']) && !empty($row['persuratan_scope'])) {
                $persuratanPath = MODULES_PATH . '/persuratan/models/PersuratanModel.php';
                if (is_file($persuratanPath)) {
                    require_once $persuratanPath;
                    if (class_exists('PersuratanModel')) {
                        PersuratanModel::deleteSurat((string)$row['persuratan_scope'], (int)$row['persuratan_surat_id']);
                    }
                }
            }
        } catch (Throwable $e) {}
        self::db()->query("DELETE FROM `panitia_anggota` WHERE `panitia_id` = ?", [$id]);
        self::db()->query("DELETE FROM `panitia_kegiatan` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * Tambah / Edit Anggota Panitia beserta Nominal Insentif
     */
    public static function saveAnggota(array $data): int
    {
        self::init();
        $id          = (int)($data['id'] ?? 0);
        $panitiaId   = (int)($data['panitia_id'] ?? 0);
        $pegawaiId   = (int)($data['pegawai_id'] ?? 0);
        $jabatan     = trim((string)($data['jabatan_panitia'] ?? 'Anggota')) ?: 'Anggota';
        $seksi       = trim((string)($data['seksi'] ?? '')) ?: null;
        $insentif    = self::parseNominal($data['insentif'] ?? 0);
        $urutan      = max(1, (int)($data['urutan'] ?? 10));
        $isActive    = isset($data['is_active']) ? ((int)$data['is_active'] === 1 ? 1 : 0) : 1;
        $catatan     = trim((string)($data['catatan'] ?? '')) ?: null;

        if ($panitiaId <= 0) {
            throw new InvalidArgumentException('Kepanitiaan tidak valid.');
        }
        if ($pegawaiId <= 0) {
            throw new InvalidArgumentException('Pegawai wajib dipilih.');
        }

        if ($id > 0) {
            self::db()->query("
                UPDATE `panitia_anggota`
                SET `pegawai_id` = ?, `jabatan_panitia` = ?, `seksi` = ?, `insentif` = ?,
                    `urutan` = ?, `is_active` = ?, `catatan` = ?, `updated_at` = NOW()
                WHERE `id` = ? AND `panitia_id` = ?
            ", [$pegawaiId, $jabatan, $seksi, $insentif, $urutan, $isActive, $catatan, $id, $panitiaId]);
            return $id;
        }

        self::db()->query("
            INSERT INTO `panitia_anggota` (
                `panitia_id`, `pegawai_id`, `jabatan_panitia`, `seksi`, `insentif`, `urutan`, `is_active`, `catatan`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `seksi` = VALUES(`seksi`),
                `insentif` = VALUES(`insentif`),
                `urutan` = VALUES(`urutan`),
                `is_active` = VALUES(`is_active`),
                `catatan` = VALUES(`catatan`),
                `updated_at` = NOW()
        ", [$panitiaId, $pegawaiId, $jabatan, $seksi, $insentif, $urutan, $isActive, $catatan]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteAnggota(int $id): bool
    {
        self::init();
        if ($id <= 0) {
            return false;
        }
        self::db()->query("DELETE FROM `panitia_anggota` WHERE `id` = ?", [$id]);
        return true;
    }

    /**
     * QUERY INTI SINKRONISASI PENGGAJIAN:
     * Mengambil seluruh Insentif Panitia yang AKTIF dan masa berlakunya (tanggal_mulai s.d. tanggal_selesai)
     * beririsan dengan periode penggajian ($startDate s.d. $endDate).
     * Otomatis berhenti tersinkron ketika tanggal_selesai panitia telah lewat atau status != 'aktif'.
     *
     * @return array<int, array<int, array<string, mixed>>> Map pegawai_id => list item insentif panitia
     */
    public static function getActiveInsentifMapForPeriod(string $startDate, string $endDate, ?array $pegawaiIds = null): array
    {
        self::init();
        $params = [$endDate, $startDate];
        $extraWhere = '';

        if ($pegawaiIds !== null) {
            $cleanIds = array_values(array_unique(array_filter(array_map('intval', $pegawaiIds), static fn($v) => $v > 0)));
            if (empty($cleanIds)) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($cleanIds), '?'));
            $extraWhere .= " AND pa.pegawai_id IN ({$ph})";
            $params = array_merge($params, $cleanIds);
        }

        // Jika dipanggil dari tampilan Kelola Panitia oleh user dengan pembatasan unit RBAC, filter sesuai unit RBAC
        if ($pegawaiIds === null) {
            $rbacScope = self::getUnitRbacScope();
            if ($rbacScope['restricted']) {
                $phU = implode(',', array_fill(0, count($rbacScope['units']), '?'));
                $extraWhere .= " AND LOWER(TRIM(pk.unit)) IN ({$phU})";
                foreach ($rbacScope['units'] as $au) {
                    $params[] = strtolower(trim($au));
                }
            }
        }

        try {
            $rows = self::db()->findAll("
                SELECT pa.id AS anggota_id,
                       pa.panitia_id,
                       pa.pegawai_id,
                       pa.jabatan_panitia,
                       pa.seksi,
                       pa.insentif,
                       pk.nama_panitia,
                       pk.nomor_sk,
                       pk.unit,
                       pk.tanggal_mulai,
                       pk.tanggal_selesai,
                       p.nama AS nama_pegawai,
                       p.gelar,
                       p.niy
                FROM `panitia_anggota` pa
                INNER JOIN `panitia_kegiatan` pk ON pk.id = pa.panitia_id
                INNER JOIN `pegawai` p ON p.id = pa.pegawai_id AND p.is_active = 1
                WHERE pk.status = 'aktif'
                  AND pk.sync_penggajian = 1
                  AND pk.tanggal_mulai <= ?
                  AND pk.tanggal_selesai >= ?
                  AND pa.is_active = 1
                  AND pa.insentif > 0
                  {$extraWhere}
                ORDER BY pk.tanggal_mulai ASC, pa.urutan ASC, pa.id ASC
            ", $params);
        } catch (Throwable $e) {
            error_log('PanitiaModel getActiveInsentifMapForPeriod error: ' . $e->getMessage());
            return [];
        }

        $map = [];
        foreach ($rows as $r) {
            $pid = (int)$r['pegawai_id'];
            $g = trim((string)($r['gelar'] ?? ''));
            $r['nama_tampil'] = trim((string)$r['nama_pegawai'] . ($g !== '' && stripos((string)$r['nama_pegawai'], $g) === false ? ', ' . $g : ''));
            $r['insentif'] = (float)$r['insentif'];
            $map[$pid][] = $r;
        }
        return $map;
    }

    /**
     * Ringkasan statistik untuk Dashboard Kelola Panitia & Sidebar
     */
    public static function getDashboardStats(): array
    {
        self::init();
        $list = self::getPanitiaList([]);
        $today = date('Y-m-d');
        $totalPanitia = count($list);
        $aktifBerjalan = 0;
        $akanMulai = 0;
        $selesai = 0;
        $totalAnggotaAktif = 0;
        $totalInsentifAktif = 0.0;
        $runningList = [];

        foreach ($list as $p) {
            if ($p['eff_code'] === 'aktif_berjalan') {
                $aktifBerjalan++;
                $totalAnggotaAktif += (int)$p['total_anggota'];
                if ((int)$p['sync_penggajian'] === 1) {
                    $totalInsentifAktif += (float)$p['total_insentif'];
                }
                $runningList[] = $p;
            } elseif ($p['eff_code'] === 'belum_mulai') {
                $akanMulai++;
            } else {
                $selesai++;
            }
        }

        // Ambil grup penggajian draft yang periode tanggalnya sedang aktif / terbaru
        $draftPayrollGroups = [];
        try {
            $draftPayrollGroups = self::db()->findAll("
                SELECT id, kode_grup, nama_grup, periode_awal, periode_akhir, unit_filter, status
                FROM `penggajian_grup`
                WHERE status = 'draft'
                ORDER BY periode_awal DESC, id DESC
                LIMIT 10
            ");
        } catch (Throwable $e) {}

        return [
            'today'                => $today,
            'total_panitia'        => $totalPanitia,
            'aktif_berjalan'       => $aktifBerjalan,
            'akan_mulai'           => $akanMulai,
            'selesai'              => $selesai,
            'total_anggota_aktif'  => $totalAnggotaAktif,
            'total_insentif_aktif' => $totalInsentifAktif,
            'running_list'         => $runningList,
            'draft_payroll_groups' => $draftPayrollGroups,
        ];
    }
}
